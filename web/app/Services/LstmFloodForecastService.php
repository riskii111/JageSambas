<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\LstmFloodWarningNotification;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;

class LstmFloodForecastService
{
    public const MODEL_FILE = 'data/lstm_flood_model_v1.json';
    public const LIVE_SNAPSHOT_FILE = 'app/private/data/lstm_live_forecast.json';

    /** @var array<int, string> */
    public const ALL_STATIONS = [
        'hulu_sajingan',
        'hulu_subah',
        'tengah_sambas',
        'hilir_sambas_besar',
        'das_selakau',
    ];

    /** @var array<int, string> */
    public const TARGET_STATIONS = [
        'hilir_sambas_besar',
        'tengah_sambas',
        'das_selakau',
    ];

    /** @var array<int, int> */
    public const HORIZONS = [1, 2, 3];

    public function __construct(private readonly BigTideService $bigTide) {}

    public function loadModel(?string $customPath = null): ?array
    {
        $path = $customPath ?? public_path(self::MODEL_FILE);
        if (! is_file($path)) {
            return null;
        }

        if ($customPath !== null) {
            $decoded = json_decode((string) file_get_contents($path), true);

            return is_array($decoded) && ! empty($decoded['weights']) ? $decoded : null;
        }

        $mtime = (int) (@filemtime($path) ?: 0);

        return Cache::remember("lstm_flood_model_v1:{$mtime}", 900, static function () use ($path): ?array {
            $decoded = json_decode((string) file_get_contents($path), true);

            return is_array($decoded) && ! empty($decoded['weights']) ? $decoded : null;
        });
    }

    /**
     * Jalankan inferensi murni PHP (zero Python runtime) dari deret harian historis (>= 14 hari).
     *
     * @param array<int, array<string, mixed>> $dailyWindow
     * @param array<int, float> $futureTides
     * @param array<string, mixed> $options
     * @return array<string, mixed>
     */
    public function predictFromDailyWindow(
        array $dailyWindow,
        array $futureTides = [],
        ?array $model = null,
        array $options = [],
    ): array {
        $model = $model ?? $this->loadModel();
        if (! $model) {
            throw new \RuntimeException('Berkas bobot model LSTM (lstm_flood_model_v1.json) tidak ditemukan.');
        }

        $weights = $model['weights'] ?? [];
        $scaler = $model['scaler'] ?? [];
        $mean = $scaler['mean'] ?? [];
        $std = $scaler['std'] ?? [];

        $inputDim = (int) ($weights['input_dim'] ?? 15);
        $hiddenDim = (int) ($weights['hidden_dim'] ?? 32);
        $outputDim = (int) ($weights['output_dim'] ?? 9);
        $lookback = (int) ($model['model_info']['architecture']['lookback_days'] ?? 14);

        if (count($dailyWindow) < $lookback) {
            throw new \InvalidArgumentException("Inferensi LSTM membutuhkan minimal {$lookback} hari data berurutan.");
        }
        if (count($mean) !== $inputDim || count($std) !== $inputDim) {
            throw new \RuntimeException('Dimensi scaler model LSTM tidak sesuai.');
        }

        // Ambil 14 hari terakhir sebagai jendela utama; hari sebelumnya dipakai untuk seed API & delta hari ke-0 bila tersedia.
        $countAll = count($dailyWindow);
        $offset = $countAll - $lookback;
        $priorRows = array_slice($dailyWindow, 0, $offset);
        $windowRows = array_slice($dailyWindow, $offset, $lookback);

        $priorRain = isset($options['seed_prior_rain_mm']) && is_array($options['seed_prior_rain_mm'])
            ? array_map('floatval', $options['seed_prior_rain_mm'])
            : [];
        $runningApi = isset($options['seed_api_085']) ? (float) $options['seed_api_085'] : 0.0;
        $runningSubahApi = isset($options['seed_subah_api_085']) ? (float) $options['seed_subah_api_085'] : 0.0;
        $runningSajinganApi = isset($options['seed_sajingan_api_085']) ? (float) $options['seed_sajingan_api_085'] : 0.0;
        $seedPrevDischarges = isset($options['seed_prev_discharges']) && is_array($options['seed_prev_discharges'])
            ? $options['seed_prev_discharges']
            : null;

        if (! empty($priorRows)) {
            $seedPrevDischarges = $priorRows[count($priorRows) - 1]['discharges'] ?? $seedPrevDischarges;
            if (! isset($options['seed_api_085'])) {
                $runningApi = 0.0;
                $runningSubahApi = 0.0;
                $runningSajinganApi = 0.0;
                foreach ($priorRows as $pr) {
                    $rainVal = max(0.0, (float) ($pr['rain_mm'] ?? 0.0));
                    $subVal = max(0.0, (float) ($pr['subah_rain_mm'] ?? $rainVal));
                    $sajVal = max(0.0, (float) ($pr['sajingan_rain_mm'] ?? $rainVal));
                    $priorRain[] = $rainVal;
                    $runningApi = $rainVal + 0.85 * $runningApi;
                    $runningSubahApi = $subVal + 0.85 * $runningSubahApi;
                    $runningSajinganApi = $sajVal + 0.85 * $runningSajinganApi;
                }
            }
        }

        $harmonicData = $this->bigTide->loadHarmonicData();

        $h = array_fill(0, $hiddenDim, 0.0);
        $c = array_fill(0, $hiddenDim, 0.0);

        $Wx = $weights['Wx'];
        $Wh = $weights['Wh'];
        $b = $weights['b'];
        $Wout = $weights['Wout'];
        $bout = $weights['bout'];

        $rainHist = $priorRain;
        $prevDischarges = $seedPrevDischarges;

        foreach ($windowRows as $row) {
            $discharges = $row['discharges'] ?? [];
            $logQ = [];
            foreach (self::ALL_STATIONS as $sid) {
                $logQ[] = log1p(max(0.0, (float) ($discharges[$sid] ?? 0.0)));
            }

            if (is_array($prevDischarges)) {
                $dLogSajingan = $logQ[0] - log1p(max(0.0, (float) ($prevDischarges['hulu_sajingan'] ?? 0.0)));
                $dLogHilir = $logQ[3] - log1p(max(0.0, (float) ($prevDischarges['hilir_sambas_besar'] ?? 0.0)));
                $dLogSelakau = $logQ[4] - log1p(max(0.0, (float) ($prevDischarges['das_selakau'] ?? 0.0)));
            } else {
                $dLogSajingan = 0.0;
                $dLogHilir = 0.0;
                $dLogSelakau = 0.0;
            }
            $prevDischarges = $discharges;

            $rain1d = max(0.0, (float) ($row['rain_mm'] ?? 0.0));
            $rainHist[] = $rain1d;
            $rain3d = array_sum(array_slice($rainHist, -3));
            $rain7d = array_sum(array_slice($rainHist, -7));
            $runningApi = $rain1d + 0.85 * $runningApi;

            $subah1d = max(0.0, (float) ($row['subah_rain_mm'] ?? $rain1d));
            $sajingan1d = max(0.0, (float) ($row['sajingan_rain_mm'] ?? $rain1d));
            $runningSubahApi = $subah1d + 0.85 * $runningSubahApi;
            $runningSajinganApi = $sajingan1d + 0.85 * $runningSajinganApi;

            $dateStr = (string) ($row['date'] ?? now('Asia/Jakarta')->toDateString());
            if (isset($row['tide_max_m']) && is_numeric($row['tide_max_m'])) {
                $tideMaxM = (float) $row['tide_max_m'];
            } else {
                $tideMaxM = $this->dailyMaxTideMeters($dateStr, $harmonicData);
            }

            $doy = Carbon::createFromFormat('Y-m-d', $dateStr, 'Asia/Jakarta')->dayOfYear;
            $ang = 2.0 * M_PI * $doy / 365.25;

            $rawVec = [
                $logQ[0],
                $logQ[1],
                $logQ[2],
                $logQ[3],
                $logQ[4],
                $dLogSajingan,
                $dLogHilir,
                $dLogSelakau,
                log1p($rain1d),
                log1p($rain3d),
                log1p($rain7d),
                log1p($runningApi),
                $tideMaxM,
                sin($ang),
                cos($ang),
            ];
            if ($inputDim >= 19) {
                $rawVec[] = log1p($subah1d);
                $rawVec[] = log1p($runningSubahApi);
                $rawVec[] = log1p($sajingan1d);
                $rawVec[] = log1p($runningSajinganApi);
            }

            $xNorm = [];
            for ($j = 0; $j < $inputDim; $j++) {
                $sd = max((float) $std[$j], 1.0e-6);
                $xNorm[$j] = ($rawVec[$j] - (float) $mean[$j]) / $sd;
            }

            // Satu langkah sel LSTM standar (urutan gate i, f, g, o)
            $z = [];
            $gateRows = 4 * $hiddenDim;
            for ($r = 0; $r < $gateRows; $r++) {
                $sum = (float) $b[$r];
                $wxRow = $Wx[$r];
                $whRow = $Wh[$r];
                for ($j = 0; $j < $inputDim; $j++) {
                    $sum += (float) $wxRow[$j] * $xNorm[$j];
                }
                for ($k = 0; $k < $hiddenDim; $k++) {
                    $sum += (float) $whRow[$k] * $h[$k];
                }
                $z[$r] = $sum;
            }

            $cNew = [];
            $hNew = [];
            for ($k = 0; $k < $hiddenDim; $k++) {
                $iGate = self::sigmoid($z[$k]);
                $fGate = self::sigmoid($z[$hiddenDim + $k]);
                $gGate = tanh($z[2 * $hiddenDim + $k]);
                $oGate = self::sigmoid($z[3 * $hiddenDim + $k]);
                $cVal = $fGate * $c[$k] + $iGate * $gGate;
                $cNew[$k] = $cVal;
                $hNew[$k] = $oGate * tanh($cVal);
            }
            $c = $cNew;
            $h = $hNew;
        }

        // Lapisan linear keluaran (delta log1p debit untuk 3 stasiun × 3 horizon)
        $deltaPred = [];
        for ($r = 0; $r < $outputDim; $r++) {
            $sum = (float) $bout[$r];
            $woRow = $Wout[$r];
            for ($k = 0; $k < $hiddenDim; $k++) {
                $sum += (float) $woRow[$k] * $h[$k];
            }
            $deltaPred[$r] = $sum;
        }

        $p90ByStation = [];
        foreach ((array) ($model['stations'] ?? []) as $stMeta) {
            if (! empty($stMeta['station_id']) && ! empty($stMeta['is_target'])) {
                $p90ByStation[$stMeta['station_id']] = (float) ($stMeta['stats_2016_2023']['p90_m3s'] ?? 1.0);
            }
        }

        $lastRow = $windowRows[count($windowRows) - 1];
        $originDate = (string) ($lastRow['date'] ?? now('Asia/Jakarta')->toDateString());
        $originCarbon = Carbon::createFromFormat('Y-m-d', $originDate, 'Asia/Jakarta');
        $lastDischarges = $lastRow['discharges'] ?? [];

        $horizonsOut = [];
        foreach (self::HORIZONS as $hIdx => $hDay) {
            $targetDate = $originCarbon->copy()->addDays($hDay)->toDateString();
            $targetDateLabel = $originCarbon->copy()->addDays($hDay)->translatedFormat('d M Y');
            $stationsPred = [];
            $maxRatio = 0.0;
            $dominantStation = self::TARGET_STATIONS[0];

            foreach (self::TARGET_STATIONS as $sIdx => $sid) {
                $outIdx = $sIdx * 3 + $hIdx;
                $qCurrent = max(0.0, (float) ($lastDischarges[$sid] ?? 0.0));
                $qPred = max(0.0, expm1(log1p($qCurrent) + $deltaPred[$outIdx]));
                $p90 = max(1.0, (float) ($p90ByStation[$sid] ?? 1.0));
                $ratio = $qPred / $p90;

                $stationsPred[$sid] = [
                    'predicted_m3s' => round($qPred, 2),
                    'ratio_p90' => round($ratio, 4),
                    'pct_of_p90' => round($ratio * 100.0, 1),
                ];

                if ($ratio > $maxRatio) {
                    $maxRatio = $ratio;
                    $dominantStation = $sid;
                }
            }

            $tideM = isset($futureTides[$hIdx]) && is_numeric($futureTides[$hIdx])
                ? (float) $futureTides[$hIdx]
                : $this->dailyMaxTideMeters($targetDate, $harmonicData);
            $compoundTide = $tideM >= 2.05;
            $effectiveRatio = $maxRatio + ($compoundTide ? 0.04 : 0.0);
            [$riskPct, $statusCode, $statusLabel] = $this->classifyRisk($effectiveRatio);

            $horizonsOut[] = [
                'horizon_days' => $hDay,
                'horizon_label' => "H+{$hDay}",
                'target_date' => $targetDate,
                'target_date_label' => $targetDateLabel,
                'basin_ratio_p90' => round($maxRatio, 4),
                'effective_ratio' => round($effectiveRatio, 4),
                'dominant_station' => $dominantStation,
                'dominant_corridor' => $this->corridorLabelForStation($dominantStation),
                'tide_max_m' => round($tideM, 2),
                'compound_tide_risk' => $compoundTide,
                'risk_score_pct' => $riskPct,
                'status_code' => $statusCode,
                'status_label' => $statusLabel,
                'corridor_advisory' => $this->buildHorizonAdvisory($statusCode, $dominantStation, $compoundTide, $tideM),
                'stations' => $stationsPred,
            ];
        }

        return [
            'origin_date' => $originDate,
            'horizons' => $horizonsOut,
        ];
    }

    /**
     * Ambil data live Copernicus GloFAS v4 (past 15 hari + forecast) & Open-Meteo hujan Paloh,
     * jalankan inferensi LSTM pure-PHP, dan simpan snapshot secara atomik ke storage privat.
     */
    public function refreshLiveForecast(?string $targetPath = null): array
    {
        $model = $this->loadModel();
        if (! $model) {
            throw new \RuntimeException('Model LSTM belum tersedia di web/public/data/lstm_flood_model_v1.json.');
        }

        $stations = (array) ($model['stations'] ?? []);
        $latList = implode(',', array_map(static fn (array $s): string => (string) $s['lat'], $stations));
        $lonList = implode(',', array_map(static fn (array $s): string => (string) $s['lon'], $stations));

        $glofasUrl = (string) config('services.jagesambas.glofas_api_url', 'https://flood-api.open-meteo.com/v1/flood');
        $weatherUrl = (string) config('services.jagesambas.open_meteo_weather_url', 'https://api.open-meteo.com/v1/forecast');

        $glofasResp = Http::connectTimeout(15)
            ->timeout(25)
            ->retry(2, 500, throw: false)
            ->withHeaders(['User-Agent' => 'JageSambas/1.0'])
            ->get($glofasUrl, [
                'latitude' => $latList,
                'longitude' => $lonList,
                'daily' => 'river_discharge,river_discharge_max',
                'past_days' => 15,
                'forecast_days' => 7,
            ]);

        if (! $glofasResp->successful()) {
            throw new \RuntimeException("Gagal mengambil debit Copernicus GloFAS v4: HTTP {$glofasResp->status()}");
        }

        $glofasJson = $glofasResp->json();
        $locationPayloads = $this->normalizeMultiCoordinateResponse($glofasJson, count($stations));
        if (count($locationPayloads) !== count($stations)) {
            throw new \RuntimeException('Respons Open-Meteo GloFAS tidak memuat 5 koordinat stasiun DAS Sambas–Selakau.');
        }

        $datesRaw = (array) ($locationPayloads[0]['daily']['time'] ?? []);
        if (empty($datesRaw)) {
            throw new \RuntimeException('Respons Open-Meteo GloFAS tidak memiliki deret tanggal harian.');
        }

        $todayWib = now('Asia/Jakarta')->toDateString();
        $stationDailyByDate = [];
        foreach ($stations as $sIdx => $stMeta) {
            $sid = (string) $stMeta['station_id'];
            $times = (array) ($locationPayloads[$sIdx]['daily']['time'] ?? []);
            $qVals = (array) ($locationPayloads[$sIdx]['daily']['river_discharge'] ?? []);
            foreach ($times as $tIdx => $ds) {
                $val = $qVals[$tIdx] ?? null;
                if (is_numeric($val)) {
                    $stationDailyByDate[$ds][$sid] = round((float) $val, 2);
                }
            }
        }

        // Kumpulkan tanggal historis yang lengkap untuk ke-5 stasiun (<= hari ini WIB; fallback bila belum rollover UTC)
        $completePastDates = [];
        foreach ($datesRaw as $ds) {
            if ($ds > $todayWib) {
                continue;
            }
            if (isset($stationDailyByDate[$ds]) && count($stationDailyByDate[$ds]) === count(self::ALL_STATIONS)) {
                $completePastDates[] = $ds;
            }
        }
        sort($completePastDates);
        if (count($completePastDates) < 14) {
            throw new \RuntimeException('Data historis 14 hari Copernicus GloFAS belum lengkap untuk inferensi LSTM.');
        }

        // Gunakan hingga 15 hari agar hari sebelumnya dapat menghitung dlog_q[0] persis seperti saat training
        $windowDates = array_slice($completePastDates, -15);
        $originDate = $windowDates[count($windowDates) - 1];

        // Ambil curah hujan harian Open-Meteo untuk Paloh, Subah (Hulu), dan Sajingan dalam 1 panggilan HTTP
        $rainByDate = [];
        $subahRainByDate = [];
        $sajinganRainByDate = [];
        $biasFactors = $this->loadUpstreamMonthlyBiasFactors();
        $rainSource = 'Open-Meteo Weather (Paloh + Hulu Subah/Sajingan Bias-Corrected)';
        try {
            $rainResp = Http::connectTimeout(8)
                ->timeout(15)
                ->withHeaders(['User-Agent' => 'JageSambas/1.0'])
                ->get($weatherUrl, [
                    'latitude' => '1.7375,1.206972,1.625004',
                    'longitude' => '109.3220,109.563278,109.475006',
                    'daily' => 'precipitation_sum',
                    'past_days' => 21,
                    'forecast_days' => 3,
                    'timezone' => 'Asia/Jakarta',
                ]);
            if ($rainResp->successful()) {
                $rJson = $rainResp->json();
                $locRainList = (is_array($rJson) && array_is_list($rJson))
                    ? $rJson
                    : (is_array($rJson) && isset($rJson['daily']) ? [$rJson] : []);

                if (! empty($locRainList[0]['daily'])) {
                    $rTimes = (array) ($locRainList[0]['daily']['time'] ?? []);
                    $rVals = (array) ($locRainList[0]['daily']['precipitation_sum'] ?? []);
                    foreach ($rTimes as $ri => $rds) {
                        if (is_numeric($rVals[$ri] ?? null)) {
                            $rainByDate[$rds] = round(max(0.0, (float) $rVals[$ri]), 2);
                        }
                    }
                }
                if (! empty($locRainList[1]['daily'])) {
                    $sTimes = (array) ($locRainList[1]['daily']['time'] ?? []);
                    $sVals = (array) ($locRainList[1]['daily']['precipitation_sum'] ?? []);
                    foreach ($sTimes as $si => $sds) {
                        if (is_numeric($sVals[$si] ?? null)) {
                            $mo = (string) (int) substr((string) $sds, 5, 2);
                            $f = (float) ($biasFactors[$mo] ?? 1.0);
                            $subahRainByDate[$sds] = round(max(0.0, (float) $sVals[$si]) * $f, 2);
                        }
                    }
                }
                if (! empty($locRainList[2]['daily'])) {
                    $sjTimes = (array) ($locRainList[2]['daily']['time'] ?? []);
                    $sjVals = (array) ($locRainList[2]['daily']['precipitation_sum'] ?? []);
                    foreach ($sjTimes as $sji => $sjds) {
                        if (is_numeric($sjVals[$sji] ?? null)) {
                            $mo = (string) (int) substr((string) $sjds, 5, 2);
                            $f = (float) ($biasFactors[$mo] ?? 1.0);
                            $sajinganRainByDate[$sjds] = round(max(0.0, (float) $sjVals[$sji]) * $f, 2);
                        }
                    }
                }
            } else {
                $rainSource = 'Fallback (API hujan harian tidak merespons)';
            }
        } catch (\Throwable) {
            $rainSource = 'Fallback (API hujan harian offline)';
        }

        $harmonicData = $this->bigTide->loadHarmonicData();
        $dailyWindow = [];
        foreach ($windowDates as $ds) {
            $palohRain = $rainByDate[$ds] ?? 0.0;
            $dailyWindow[] = [
                'date' => $ds,
                'discharges' => $stationDailyByDate[$ds],
                'rain_mm' => $palohRain,
                'subah_rain_mm' => $subahRainByDate[$ds] ?? $palohRain,
                'sajingan_rain_mm' => $sajinganRainByDate[$ds] ?? $palohRain,
                'tide_max_m' => $this->dailyMaxTideMeters($ds, $harmonicData),
            ];
        }

        $originCarbon = Carbon::createFromFormat('Y-m-d', $originDate, 'Asia/Jakarta');
        $futureTides = [];
        foreach (self::HORIZONS as $hDay) {
            $futureTides[] = $this->dailyMaxTideMeters($originCarbon->copy()->addDays($hDay)->toDateString(), $harmonicData);
        }

        $inference = $this->predictFromDailyWindow($dailyWindow, $futureTides, $model);

        $stationsCurrent = [];
        $prevDate = count($windowDates) >= 2 ? $windowDates[count($windowDates) - 2] : $originDate;
        foreach ($stations as $stMeta) {
            $sid = (string) $stMeta['station_id'];
            $curVal = (float) ($stationDailyByDate[$originDate][$sid] ?? 0.0);
            $prevVal = (float) ($stationDailyByDate[$prevDate][$sid] ?? $curVal);
            $p50 = (float) ($stMeta['stats_2016_2023']['p50_m3s'] ?? 1.0);
            $p90 = (float) ($stMeta['stats_2016_2023']['p90_m3s'] ?? 1.0);
            $ratioP90 = $p90 > 0 ? $curVal / $p90 : 0.0;
            [, $stCode] = $this->classifyRisk($ratioP90);

            $stationsCurrent[] = [
                'station_id' => $sid,
                'name' => (string) ($stMeta['name'] ?? $sid),
                'river' => (string) ($stMeta['river'] ?? '-'),
                'latest_m3s' => round($curVal, 2),
                'delta_1d_m3s' => round($curVal - $prevVal, 2),
                'p50_m3s' => round($p50, 2),
                'p90_m3s' => round($p90, 2),
                'ratio_p90' => round($ratioP90, 3),
                'status_code' => $stCode,
            ];
        }

        $nowUtc = now('UTC');
        $nowWib = $nowUtc->copy()->timezone('Asia/Jakarta');
        $payload = [
            'forecast_mode' => 'live_glofas',
            'is_live' => true,
            'origin_date' => $originDate,
            'fetched_at' => $nowUtc->toIso8601String(),
            'fetched_at_wib' => $nowWib->translatedFormat('d M Y, H:i') . ' WIB',
            'rain_source' => $rainSource,
            'stations_current' => $stationsCurrent,
            'horizons' => $inference['horizons'],
        ];

        $dest = $targetPath ?? storage_path(self::LIVE_SNAPSHOT_FILE);
        $dir = dirname($dest);
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $tmpDest = $dest . '.tmp';
        $encoded = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n";
        if (file_put_contents($tmpDest, $encoded) === false) {
            throw new \RuntimeException("Gagal menulis snapshot sementara LSTM: {$tmpDest}");
        }
        if (! rename($tmpDest, $dest)) {
            @unlink($tmpDest);
            throw new \RuntimeException("Gagal memperbarui snapshot live LSTM: {$dest}");
        }

        return $this->assembleBundle($model, $payload, false);
    }

    /**
     * Kembalikan paket prakiraan LSTM + evaluasi tanpa melakukan panggilan HTTP keluar.
     *
     * @return array<string, mixed>|null
     */
    public function getForecastBundle(?string $snapshotPath = null): ?array
    {
        $model = $this->loadModel();
        if (! $model) {
            return null;
        }

        $snapFile = $snapshotPath ?? storage_path(self::LIVE_SNAPSHOT_FILE);
        if (is_file($snapFile)) {
            $raw = json_decode((string) file_get_contents($snapFile), true);
            if (is_array($raw) && ! empty($raw['horizons']) && is_array($raw['horizons'])) {
                $fetchedAt = ! empty($raw['fetched_at']) ? Carbon::parse((string) $raw['fetched_at']) : null;
                $isStale = $fetchedAt === null || $fetchedAt->lt(now()->subHours(24));

                return $this->assembleBundle($model, $raw, $isStale);
            }
        }

        // Fallback deterministik ke snapshot arsip terbaru (2025-12-31) bila live snapshot belum disinkronkan
        $archiveSnap = $model['latest_archive_snapshot'] ?? null;
        if (! is_array($archiveSnap) || empty($archiveSnap['window_days'])) {
            return null;
        }

        $archiveWindow = (array) $archiveSnap['window_days'];
        $lastArch = $archiveWindow[count($archiveWindow) - 1];
        $prevArch = count($archiveWindow) >= 2 ? $archiveWindow[count($archiveWindow) - 2] : $lastArch;

        $harmonicData = $this->bigTide->loadHarmonicData();
        $originDate = (string) ($archiveSnap['origin_date'] ?? $lastArch['date'] ?? '2025-12-31');
        $originCarbon = Carbon::createFromFormat('Y-m-d', $originDate, 'Asia/Jakarta');
        $futureTides = [];
        foreach (self::HORIZONS as $hDay) {
            $futureTides[] = $this->dailyMaxTideMeters($originCarbon->copy()->addDays($hDay)->toDateString(), $harmonicData);
        }

        $computed = $this->predictFromDailyWindow($archiveWindow, $futureTides, $model, [
            'seed_api_085' => $archiveSnap['seed_api_085'] ?? 0.0,
            'seed_prior_rain_mm' => $archiveSnap['seed_prior_rain_mm'] ?? [],
            'seed_subah_api_085' => $archiveSnap['seed_subah_api_085'] ?? 0.0,
            'seed_sajingan_api_085' => $archiveSnap['seed_sajingan_api_085'] ?? 0.0,
            'seed_prev_discharges' => $archiveSnap['seed_prev_discharges'] ?? null,
        ]);

        $stationsCurrent = [];
        foreach ((array) ($model['stations'] ?? []) as $stMeta) {
            $sid = (string) ($stMeta['station_id'] ?? '');
            $curVal = (float) ($lastArch['discharges'][$sid] ?? 0.0);
            $prevVal = (float) ($prevArch['discharges'][$sid] ?? $curVal);
            $p50 = (float) ($stMeta['stats_2016_2023']['p50_m3s'] ?? 1.0);
            $p90 = (float) ($stMeta['stats_2016_2023']['p90_m3s'] ?? 1.0);
            $ratioP90 = $p90 > 0 ? $curVal / $p90 : 0.0;
            [, $stCode] = $this->classifyRisk($ratioP90);

            $stationsCurrent[] = [
                'station_id' => $sid,
                'name' => (string) ($stMeta['name'] ?? $sid),
                'river' => (string) ($stMeta['river'] ?? '-'),
                'latest_m3s' => round($curVal, 2),
                'delta_1d_m3s' => round($curVal - $prevVal, 2),
                'p50_m3s' => round($p50, 2),
                'p90_m3s' => round($p90, 2),
                'ratio_p90' => round($ratioP90, 3),
                'status_code' => $stCode,
            ];
        }

        $fallbackRaw = [
            'forecast_mode' => 'archive_baseline',
            'is_live' => false,
            'origin_date' => $originDate,
            'fetched_at' => null,
            'fetched_at_wib' => 'Baseline Arsip (' . $originCarbon->translatedFormat('d M Y') . ')',
            'rain_source' => 'Arsip BMKG PosMet Paloh',
            'stations_current' => $stationsCurrent,
            'horizons' => $computed['horizons'],
        ];

        return $this->assembleBundle($model, $fallbackRaw, true);
    }

    /**
     * Ringkasan aman publik (tanpa matriks bobot) untuk API & panel UI ringkas.
     *
     * @return array<string, mixed>|null
     */
    public function publicSummary(?string $snapshotPath = null): ?array
    {
        $bundle = $this->getForecastBundle($snapshotPath);
        if (! $bundle) {
            return null;
        }

        return [
            'model_version' => $bundle['model_info']['version'] ?? 'LSTM-v1.0-GloFAS-BMKG',
            'forecast_mode' => $bundle['forecast_mode'],
            'is_live' => $bundle['is_live'],
            'is_stale' => $bundle['is_stale'],
            'origin_date' => $bundle['origin_date'],
            'fetched_at_wib' => $bundle['fetched_at_wib'],
            'overall_status_code' => $bundle['overall_status_code'],
            'overall_status_label' => $bundle['overall_status_label'],
            'overall_risk_pct' => $bundle['overall_risk_pct'],
            'headline_advisory' => $bundle['headline_advisory'],
            'proxy_note' => $bundle['model_info']['proxy_disclaimer'] ?? null,
            'horizons' => $bundle['horizons'],
            'stations_current' => $bundle['stations_current'],
        ];
    }

    /**
     * Payload evaluasi & hindcast untuk halaman Admin BPBD Model AI (tanpa bobot mentah).
     *
     * @return array<string, mixed>|null
     */
    public function modelEvaluationPayload(): ?array
    {
        $model = $this->loadModel();
        if (! $model) {
            return null;
        }

        return [
            'model_info' => $model['model_info'] ?? [],
            'stations' => $model['stations'] ?? [],
            'feature_names' => $model['feature_names'] ?? [],
            'metrics_holdout_2024_2025' => $model['metrics_holdout_2024_2025'] ?? [],
        ];
    }

    /**
     * @param array<string, mixed> $model
     * @param array<string, mixed> $raw
     * @return array<string, mixed>
     */
    private function assembleBundle(array $model, array $raw, bool $isStale): array
    {
        $horizons = array_values((array) ($raw['horizons'] ?? []));
        $severityOrder = ['normal' => 0, 'waspada' => 1, 'siaga' => 2, 'awas' => 3];

        $maxSeverity = 0;
        $maxRiskPct = 0.0;
        $peakHorizon = $horizons[0] ?? null;

        foreach ($horizons as $h) {
            $sev = $severityOrder[(string) ($h['status_code'] ?? 'normal')] ?? 0;
            $risk = (float) ($h['risk_score_pct'] ?? 0.0);
            if ($sev > $maxSeverity || ($sev === $maxSeverity && $risk > $maxRiskPct)) {
                $maxSeverity = $sev;
                $maxRiskPct = $risk;
                $peakHorizon = $h;
            } elseif ($risk > $maxRiskPct) {
                $maxRiskPct = $risk;
            }
        }

        $overallCode = (string) ($peakHorizon['status_code'] ?? 'normal');
        $overallLabel = (string) ($peakHorizon['status_label'] ?? 'Normal — Aliran DAS Terkendali');
        $headline = (string) ($peakHorizon['corridor_advisory'] ?? 'Debit DAS Sambas dan DAS Selakau berada pada kisaran normal.');

        return [
            'model_info' => $model['model_info'] ?? [],
            'forecast_mode' => (string) ($raw['forecast_mode'] ?? 'archive_baseline'),
            'is_live' => (bool) ($raw['is_live'] ?? false),
            'is_stale' => $isStale,
            'origin_date' => (string) ($raw['origin_date'] ?? '-'),
            'fetched_at' => $raw['fetched_at'] ?? null,
            'fetched_at_wib' => (string) ($raw['fetched_at_wib'] ?? '-'),
            'rain_source' => (string) ($raw['rain_source'] ?? '-'),
            'overall_status_code' => $overallCode,
            'overall_status_label' => $overallLabel,
            'overall_risk_pct' => round($maxRiskPct, 1),
            'headline_advisory' => $headline,
            'horizons' => $horizons,
            'stations_current' => array_values((array) ($raw['stations_current'] ?? [])),
            'metrics_holdout_2024_2025' => $model['metrics_holdout_2024_2025'] ?? [],
        ];
    }

    /**
     * @param mixed $decoded
     * @return array<int, array<string, mixed>>
     */
    private function normalizeMultiCoordinateResponse(mixed $decoded, int $expectedCount): array
    {
        if (! is_array($decoded)) {
            return [];
        }
        if (array_is_list($decoded)) {
            return $decoded;
        }
        if ($expectedCount === 1 && isset($decoded['daily'])) {
            return [$decoded];
        }

        return [];
    }

    private function dailyMaxTideMeters(string $dateStr, ?array $harmonicData): float
    {
        if (! $harmonicData) {
            return 1.85;
        }

        $dayStartWib = Carbon::createFromFormat('Y-m-d', $dateStr, 'Asia/Jakarta')->startOfDay();
        $maxH = -INF;
        for ($hr = 0; $hr < 24; $hr++) {
            $slotUtc = $dayStartWib->copy()->addHours($hr)->utc();
            $h = $this->bigTide->predictHeightMeters($slotUtc, $harmonicData);
            if ($h > $maxH) {
                $maxH = $h;
            }
        }

        return round((float) $maxH, 2);
    }

    /**
     * @return array{0: float, 1: string, 2: string}
     */
    private function classifyRisk(float $effectiveRatio): array
    {
        $riskPct = round(100.0 / (1.0 + exp(-6.5 * ($effectiveRatio - 0.92))), 1);
        if ($effectiveRatio >= 1.15) {
            return [$riskPct, 'awas', 'Awas — Potensi Luapan Sungai Tinggi'];
        }
        if ($effectiveRatio >= 1.00) {
            return [$riskPct, 'siaga', 'Siaga — Debit Kritis Banjir Kiriman'];
        }
        if ($effectiveRatio >= 0.85) {
            return [$riskPct, 'waspada', 'Waspada — Debit Sungai Meningkat'];
        }

        return [$riskPct, 'normal', 'Normal — Aliran DAS Terkendali'];
    }

    private function corridorLabelForStation(string $stationId): string
    {
        return match ($stationId) {
            'hilir_sambas_besar' => 'Hilir DAS Sambas (Tebas · Pemangkat · Teluk Keramat · Sambas)',
            'tengah_sambas' => 'Tengah DAS Sambas (Sejangkung · Sambas · Sajad · Sebawi)',
            'das_selakau' => 'DAS Selakau (Selakau · Selakau Timur)',
            default => 'DAS Sambas–Selakau',
        };
    }

    private function buildHorizonAdvisory(string $statusCode, string $dominantStation, bool $compoundTide, float $tideM): string
    {
        $corridor = $this->corridorLabelForStation($dominantStation);
        $tideSuffix = $compoundTide
            ? ' Pasang laut Pemangkat tinggi (' . number_format($tideM, 2, ',', '.') . ' m) berpotensi menahan aliran muara.'
            : '';

        return match ($statusCode) {
            'awas' => "Potensi luapan & banjir kiriman tinggi diprakirakan pada {$corridor}. Siagakan posko evakuasi dan pantau tinggi muka air desa.{$tideSuffix}",
            'siaga' => "Debit sungai diprakirakan melewati ambang kritis (P90) pada {$corridor}. Operator desa harap pantau titik rentan dan kesiapan perahu/posko.{$tideSuffix}",
            'waspada' => "Peningkatan debit sungai terpantau mengarah ke {$corridor}. Lanjutkan pemantauan hujan hulu dan laporan lapangan warga.{$tideSuffix}",
            default => "Aliran sungai pada {$corridor} diprakirakan masih berada di bawah ambang waspada P90.{$tideSuffix}",
        };
    }

    private static function sigmoid(float $x): float
    {
        if ($x >= 40.0) {
            return 1.0;
        }
        if ($x <= -40.0) {
            return 0.0;
        }

        return 1.0 / (1.0 + exp(-$x));
    }

    /**
     * Kirim notifikasi otomatis (In-App + Email Petugas + Web Push PWA) bila LSTM mendeteksi SIAGA atau AWAS.
     * Menggunakan cooldown cache 12 jam per (status, origin_date) agar tidak spam.
     *
     * @param array<string, mixed> $bundle
     */
    public function dispatchEscalationAlerts(array $bundle, ?WebPushService $webPush = null): int
    {
        $statusCode = strtolower((string) ($bundle['overall_status_code'] ?? 'normal'));
        if (! in_array($statusCode, ['siaga', 'awas'], true)) {
            return 0;
        }

        $originDate = (string) ($bundle['origin_date'] ?? now('Asia/Jakarta')->toDateString());
        $cooldownKey = "lstm_alert_dispatched:{$statusCode}:{$originDate}";
        if (! Cache::add($cooldownKey, 1, now()->addHours(12))) {
            return 0;
        }

        $dominantStation = (string) ($bundle['horizons'][0]['dominant_station'] ?? 'hilir_sambas_besar');
        $corridorDistricts = match ($dominantStation) {
            'das_selakau' => ['selakau', 'selakau timur'],
            'tengah_sambas' => ['sejangkung', 'sambas', 'sajad', 'sebawi'],
            default => ['tebas', 'pemangkat', 'teluk keramat', 'sambas', 'sejangkung'],
        };

        $officers = User::where('is_active', true)
            ->where(function ($q) use ($statusCode, $corridorDistricts): void {
                $q->where('role', User::ROLE_ADMIN_BPBD);
                if ($statusCode === 'awas') {
                    $q->orWhere('role', User::ROLE_OPERATOR_DESA);
                } else {
                    $q->orWhere(function ($oq) use ($corridorDistricts): void {
                        $oq->where('role', User::ROLE_OPERATOR_DESA)
                            ->whereHas('village.district', function ($dq) use ($corridorDistricts): void {
                                $dq->whereIn(\Illuminate\Support\Facades\DB::raw('LOWER(name)'), $corridorDistricts);
                            });
                    });
                }
            })
            ->get();

        $summaryPayload = [
            'overall_status_code' => $statusCode,
            'overall_risk_pct' => (float) ($bundle['overall_risk_pct'] ?? 0.0),
            'origin_date' => $originDate,
            'headline_advisory' => (string) ($bundle['headline_advisory'] ?? ''),
            'horizons' => (array) ($bundle['horizons'] ?? []),
        ];

        if ($officers->isNotEmpty()) {
            Notification::send($officers, new LstmFloodWarningNotification($summaryPayload));
        }

        try {
            $pushSvc = $webPush ?? app(WebPushService::class);
            if ($pushSvc->isConfigured()) {
                $pushTargets = User::where('is_active', true)->whereHas('pushSubscriptions')->get(['id']);
                if ($pushTargets->isNotEmpty()) {
                    $riskTxt = number_format($summaryPayload['overall_risk_pct'], 1, ',', '.');
                    $pushSvc->sendToUsers($pushTargets, [
                        'title' => 'Peringatan Dini LSTM ' . strtoupper($statusCode) . " ({$riskTxt}%)",
                        'body' => mb_substr($summaryPayload['headline_advisory'], 0, 180),
                        'url' => '/notifikasi?filter=early_warning',
                        'tag' => "lstm-{$statusCode}-{$originDate}",
                        'severity' => $statusCode,
                    ]);
                }
            }
        } catch (\Throwable) {
            // Kegagalan push eksternal tidak boleh memutus sinkronisasi utama
        }

        return $officers->count();
    }

    /**
     * @return array<string, float>
     */
    private function loadUpstreamMonthlyBiasFactors(): array
    {
        $path = public_path('data/upstream_rain_era5_staklim_2016_2025.json');
        if (! is_file($path)) {
            return [];
        }

        $mtime = (int) (@filemtime($path) ?: 0);

        return Cache::remember("lstm_upstream_bias:{$mtime}", 900, static function () use ($path): array {
            $decoded = json_decode((string) file_get_contents($path), true);
            $factors = $decoded['metadata']['monthly_bias_factors'] ?? [];

            return is_array($factors) ? array_map('floatval', $factors) : [];
        });
    }
}
