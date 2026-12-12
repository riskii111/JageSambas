<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class BigTideService
{
    private const DEFAULT_DATA_FILE = 'data/big_inatide_pemangkat.json';
    private const STORAGE_DATA_FILE = 'app/private/data/big_inatide_pemangkat.json';
    private const J2000_UNIX = 946728000;

    public function resolveReadPath(?string $customPath = null): ?string
    {
        if ($customPath !== null) {
            return is_file($customPath) ? $customPath : null;
        }

        $storagePath = storage_path(self::STORAGE_DATA_FILE);
        if (is_file($storagePath)) {
            return $storagePath;
        }

        $publicPath = public_path(self::DEFAULT_DATA_FILE);

        return is_file($publicPath) ? $publicPath : null;
    }

    public function loadHarmonicData(?string $customPath = null): ?array
    {
        $path = $this->resolveReadPath($customPath);
        if ($path === null) {
            return null;
        }

        $mtime = (int) (@filemtime($path) ?: 0);

        return Cache::remember('big_inatide_harmonic:' . md5($path . ':' . $mtime), 900, static function () use ($path): ?array {
            $decoded = json_decode((string) file_get_contents($path), true);
            if (! is_array($decoded) || empty($decoded['constituents']) || empty($decoded['datum'])) {
                return null;
            }

            return $decoded;
        });
    }

    /**
     * Prediksi tinggi muka air laut (meter terhadap Chart Datum BIG) menggunakan sintesis harmonik 9 konstituen.
     */
    public function predictHeightMeters(Carbon $utcTime, array $harmonicData): float
    {
        $utc = $utcTime->copy()->utc();
        $d = ($utc->timestamp - self::J2000_UNIX) / 86400.0;
        $utHours = $utc->hour + ($utc->minute / 60.0) + ($utc->second / 3600.0);

        $s = 218.3164477 + 13.17639648 * $d;
        $h = 280.46646 + 0.98564736 * $d;
        $p = 83.3532465 + 0.11140353 * $d;
        $tau = 15.0 * $utHours + $h - $s;

        $vDeg = [
            'M2' => 2.0 * $tau,
            'S2' => 2.0 * $tau + 2.0 * $s - 2.0 * $h,
            'N2' => 2.0 * $tau - $s + $p,
            'K2' => 2.0 * $tau + 2.0 * $s,
            'K1' => $tau + $s + 90.0,
            'O1' => $tau - $s - 90.0,
            'P1' => $tau + $s - 2.0 * $h - 90.0,
            'M4' => 4.0 * $tau,
            'MS4' => 4.0 * $tau + 2.0 * $s - 2.0 * $h,
        ];

        $msl = (float) ($harmonicData['datum']['msl_m'] ?? 1.4184);
        $constituents = $harmonicData['constituents'] ?? [];
        $sum = 0.0;

        foreach ($vDeg as $key => $vk) {
            if (! isset($constituents[$key]) || ! is_array($constituents[$key])) {
                continue;
            }
            $c = $constituents[$key];
            $ampM = isset($c['amplitude_m'])
                ? (float) $c['amplitude_m']
                : ((float) ($c['amplitude_cm'] ?? 0.0) / 100.0);
            $phaseGreenwich = (float) ($c['phase_deg_greenwich'] ?? 0.0);

            $sum += $ampM * cos(deg2rad($vk - $phaseGreenwich));
        }

        return round($msl + $sum, 2);
    }

    public function getCurrentSummary(?Carbon $referenceTime = null, ?string $customPath = null): ?array
    {
        if ($referenceTime === null && $customPath === null) {
            $resolvedPath = $this->resolveReadPath();
            if ($resolvedPath === null) {
                return null;
            }

            $mtime = (int) (@filemtime($resolvedPath) ?: 0);
            $bucket = (int) floor(now()->timestamp / 300);
            $cacheKey = 'big_inatide_summary:' . md5($resolvedPath . ':' . $mtime . ':' . $bucket);

            return Cache::remember($cacheKey, 300, fn () => $this->computeSummary(now('Asia/Jakarta'), $resolvedPath));
        }

        return $this->computeSummary($referenceTime, $customPath);
    }

    private function computeSummary(?Carbon $referenceTime = null, ?string $customPath = null): ?array
    {
        $data = $this->loadHarmonicData($customPath);
        if (! $data) {
            return null;
        }

        $refWib = ($referenceTime ?? now('Asia/Jakarta'))->copy()->timezone('Asia/Jakarta');
        $dayStartWib = $refWib->copy()->startOfDay();
        $currentHour = (int) $refWib->hour;

        $hourly = [];
        $peakHigh = ['height_m' => -INF, 'time_wib' => '00:00 WIB', 'index' => 0];
        $peakLow = ['height_m' => INF, 'time_wib' => '00:00 WIB'];

        for ($hr = 0; $hr < 24; $hr++) {
            $slotWib = $dayStartWib->copy()->addHours($hr);
            $heightM = $this->predictHeightMeters($slotWib->copy()->utc(), $data);
            $hourLabel = sprintf('%02d:00', $hr);

            if ($heightM > $peakHigh['height_m']) {
                $peakHigh = ['height_m' => $heightM, 'time_wib' => "{$hourLabel} WIB", 'index' => $hr];
            }
            if ($heightM < $peakLow['height_m']) {
                $peakLow = ['height_m' => $heightM, 'time_wib' => "{$hourLabel} WIB"];
            }

            $hourly[] = [
                'hour_label' => $hourLabel,
                'height_m' => $heightM,
                'is_current' => $hr === $currentHour,
                'is_peak' => false,
            ];
        }

        if (isset($hourly[$peakHigh['index']])) {
            $hourly[$peakHigh['index']]['is_peak'] = true;
        }

        $currentHeight = $this->predictHeightMeters($refWib->copy()->utc(), $data);
        $nextHeight = $this->predictHeightMeters($refWib->copy()->addHour()->utc(), $data);
        $currentTrend = $nextHeight >= $currentHeight ? 'naik' : 'turun';

        $maxNext3h = $currentHeight;
        for ($hOffset = 1; $hOffset <= 3; $hOffset++) {
            $futureH = $this->predictHeightMeters($refWib->copy()->addHours($hOffset)->utc(), $data);
            if ($futureH > $maxNext3h) {
                $maxNext3h = $futureH;
            }
        }

        if ($currentHeight >= 2.05 || $maxNext3h >= 2.10) {
            $statusCode = 'tinggi';
            $statusLabel = 'Pasang Tinggi — Waspada Rob';
        } elseif ($currentHeight >= 1.65) {
            $statusCode = 'menengah';
            $statusLabel = 'Pasang Menengah';
        } else {
            $statusCode = 'normal';
            $statusLabel = 'Surut / Normal';
        }

        $station = $data['station'] ?? [];
        $datum = $data['datum'] ?? [];
        $classification = $data['classification'] ?? [];

        return [
            'is_simulated' => (bool) ($data['is_simulated'] ?? false),
            'station_code' => (string) ($station['code'] ?? 'PMKT'),
            'station_name' => (string) ($station['name'] ?? 'Pemangkat'),
            'station_lat' => isset($station['latitude']) ? (float) $station['latitude'] : 1.17983,
            'station_lng' => isset($station['longitude']) ? (float) $station['longitude'] : 108.9682,
            'source' => (string) ($data['source'] ?? 'BIG SRGI Ina-Tide'),
            'source_url' => (string) ($data['source_url'] ?? 'https://srgi.big.go.id/tides'),
            'datum' => [
                'msl_m' => round((float) ($datum['msl_m'] ?? 1.4184), 4),
                'hat_m' => round((float) ($datum['hat_m'] ?? 2.4404), 4),
                'lat_m' => round((float) ($datum['lat_m'] ?? 0.6154), 4),
                'tidal_range_m' => round((float) ($datum['tidal_range_m'] ?? 1.825), 4),
            ],
            'classification' => [
                'formzahl' => round((float) ($classification['formzahl'] ?? 0.72), 3),
                'tide_type' => (string) ($classification['tide_type'] ?? 'Campuran Condong Harian Ganda'),
            ],
            'current_time_wib' => $refWib->translatedFormat('d M Y, H:i') . ' WIB',
            'current_height_m' => $currentHeight,
            'current_trend' => $currentTrend,
            'status_code' => $statusCode,
            'status_label' => $statusLabel,
            'peak_high' => [
                'height_m' => round((float) $peakHigh['height_m'], 2),
                'time_wib' => $peakHigh['time_wib'],
            ],
            'peak_low' => [
                'height_m' => round((float) $peakLow['height_m'], 2),
                'time_wib' => $peakLow['time_wib'],
            ],
            'hourly_24h' => $hourly,
        ];
    }

    /**
     * Sinkronisasi ulang parameter stasiun PMKT dan 21 raster konstanta harmonik 2024 langsung dari server BIG SRGI.
     * File lokal tidak akan ditimpa bila salah satu kueri gagal/tidak valid.
     */
    public function refreshFromBigWms(?string $targetPath = null): array
    {
        $stationUrl = (string) config('services.jagesambas.big_station_url', 'https://srgi.big.go.id/api/pasut/stations/single/PMKT');
        $wmsUrl = (string) config('services.jagesambas.big_wms_url', 'https://srgi.big.go.id/spatial_service/pasut_raster/wms');

        $stationResp = Http::connectTimeout(15)->timeout(20)->withHeaders(['User-Agent' => 'JageSambas/1.0'])->get($stationUrl);
        if (! $stationResp->successful()) {
            throw new \RuntimeException("Gagal mengambil metadata stasiun PMKT BIG: HTTP {$stationResp->status()}");
        }

        $stationJson = $stationResp->json();
        $feature = $stationJson['features'][0] ?? null;
        $coords = $feature['geometry']['coordinates'] ?? null;
        $props = $feature['properties'] ?? [];
        if (! is_array($coords) || count($coords) < 2) {
            throw new \RuntimeException('Respons metadata stasiun PMKT BIG tidak memuat koordinat yang valid.');
        }

        $stationLng = (float) $coords[0];
        $stationLat = (float) $coords[1];

        $sampleLon = 108.90;
        $sampleLat = 1.18;
        $delta = 0.01;
        $bbox = sprintf('%s,%s,%s,%s', $sampleLon - $delta, $sampleLat - $delta, $sampleLon + $delta, $sampleLat + $delta);

        $layerNames = [
            'msl', 'hat', 'lat',
            'm2_amplitude_2024', 'm2_phase_2024',
            's2_amplitude_2024', 's2_phase_2024',
            'n2_amplitude_2024', 'n2_phase_2024',
            'k2_amplitude_2024', 'k2_phase_2024',
            'k1_amplitude_2024', 'k1_phase_2024',
            'o1_amplitude_2024', 'o1_phase_2024',
            'p1_amplitude_2024', 'p1_phase_2024',
            'm4_amplitude_2024', 'm4_phase_2024',
            'ms4_amplitude_2024', 'ms4_phase_2024',
        ];

        $values = [];
        foreach ($layerNames as $lyr) {
            $resp = Http::connectTimeout(15)->timeout(20)->withHeaders(['User-Agent' => 'JageSambas/1.0'])->get($wmsUrl, [
                'SERVICE' => 'WMS',
                'VERSION' => '1.1.1',
                'REQUEST' => 'GetFeatureInfo',
                'LAYERS' => "pasut_raster:{$lyr}",
                'QUERY_LAYERS' => "pasut_raster:{$lyr}",
                'SRS' => 'EPSG:4326',
                'BBOX' => $bbox,
                'WIDTH' => 101,
                'HEIGHT' => 101,
                'X' => 50,
                'Y' => 50,
                'INFO_FORMAT' => 'application/json',
            ]);

            if (! $resp->successful()) {
                throw new \RuntimeException("Gagal GetFeatureInfo layer BIG {$lyr}: HTTP {$resp->status()}");
            }

            $json = $resp->json();
            $rawVal = $json['features'][0]['properties']['GRAY_INDEX'] ?? null;
            if (! is_numeric($rawVal)) {
                throw new \RuntimeException("Nilai layer BIG {$lyr} tidak numerik atau kosong.");
            }
            $values[$lyr] = (float) $rawVal;
        }

        $mslM = round($values['msl'], 4);
        $hatM = round($values['hat'], 4);
        $latM = round($values['lat'], 4);
        $tidalRangeM = round($hatM - $latM, 4);

        $constituents = [];
        foreach (['M2', 'S2', 'N2', 'K2', 'K1', 'O1', 'P1', 'M4', 'MS4'] as $constName) {
            $lower = strtolower($constName);
            $ampCm = round($values["{$lower}_amplitude_2024"], 6);
            $ampM = round($ampCm / 100.0, 6);
            $phaseRaw = round($values["{$lower}_phase_2024"], 6);
            $phaseGreenwich = round(fmod(fmod($phaseRaw, 360.0) + 360.0, 360.0), 6);

            $constituents[$constName] = [
                'amplitude_cm' => $ampCm,
                'amplitude_m' => $ampM,
                'phase_deg_raw' => $phaseRaw,
                'phase_deg_greenwich' => $phaseGreenwich,
            ];
        }

        $denom = $constituents['M2']['amplitude_cm'] + $constituents['S2']['amplitude_cm'];
        $formzahl = $denom > 0.0
            ? round(($constituents['K1']['amplitude_cm'] + $constituents['O1']['amplitude_cm']) / $denom, 3)
            : 0.720;

        if ($formzahl <= 0.25) {
            $tideType = 'Harian Ganda (Semidiurnal)';
        } elseif ($formzahl <= 1.50) {
            $tideType = 'Campuran Condong Harian Ganda (Mixed, Mainly Semidiurnal)';
        } elseif ($formzahl <= 3.0) {
            $tideType = 'Campuran Condong Harian Tunggal (Mixed, Mainly Diurnal)';
        } else {
            $tideType = 'Harian Tunggal (Diurnal)';
        }

        $payload = [
            'is_simulated' => false,
            'source' => 'Badan Informasi Geospasial (BIG) — SRGI Ina-Tide Model Pasut 2024 (OGC WMS pasut_raster)',
            'source_url' => 'https://srgi.big.go.id/tides',
            'fetched_at' => now('UTC')->toIso8601String(),
            'station' => [
                'code' => (string) ($props['KODE_STS'] ?? 'PMKT'),
                'name' => (string) ($props['NAMA_STS'] ?? 'Pemangkat'),
                'latitude' => $stationLat,
                'longitude' => $stationLng,
                'model_sample_latitude' => $sampleLat,
                'model_sample_longitude' => $sampleLon,
                'note' => 'Koordinat stasiun dari BIG SRGI (/api/pasut/stations/single/PMKT); konstanta harmonik 2024 dari raster lepas pantai Perairan Pemangkat (pasut_raster WMS).',
            ],
            'datum' => [
                'msl_m' => $mslM,
                'hat_m' => $hatM,
                'lat_m' => $latM,
                'tidal_range_m' => $tidalRangeM,
                'unit' => 'meter',
            ],
            'classification' => [
                'formzahl' => $formzahl,
                'tide_type' => $tideType,
                'explanation' => 'Dua kali pasang dan dua kali surut per hari dengan tinggi berbeda (0,25 < F <= 1,50).',
            ],
            'constituents' => $constituents,
        ];

        $dest = $targetPath ?? storage_path(self::STORAGE_DATA_FILE);
        $dir = dirname($dest);
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $tmpDest = $dest . '.tmp';
        $encoded = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n";
        if (file_put_contents($tmpDest, $encoded) === false) {
            throw new \RuntimeException("Gagal menulis file sementara BIG: {$tmpDest}");
        }
        if (! rename($tmpDest, $dest)) {
            @unlink($tmpDest);
            throw new \RuntimeException("Gagal memperbarui file resmi BIG: {$dest}");
        }

        return $payload;
    }
}
