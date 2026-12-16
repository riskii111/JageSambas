<?php

namespace App\Services;

use App\Models\District;
use App\Models\User;
use App\Models\Village;
use App\Models\WeatherObservation;
use App\Notifications\BmkgEarlyWarningNotification;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;

class BmkgWeatherService
{
    public const STAMET_SINGKAWANG_URL = 'https://stamet-singkawang.bmkg.go.id/#prakiraan-cuaca';
    public const STAMET_NOWCAST_API = 'https://stamet-singkawang.bmkg.go.id/api_nowcasting.php';
    public const HIMAWARI_KALBAR_IMG = 'https://inderaja.bmkg.go.id/IMAGE/HIMA/H08_EH_Kalbar.png';
    public const HIMAWARI_INTERACTIVE_URL = 'https://satellite.bmkg.go.id/#7.2/1.40/109.32';
    public const WINDY_SAMBAS_EMBED_URL = 'https://embed.windy.com/embed2.html?lat=-0.250&lon=110.900&detailLat=1.360&detailLon=109.300&zoom=7&level=surface&overlay=rain&product=ecmwf&menu=&message=true&marker=true&calendar=now&pressure=&type=map&location=coordinates&detail=&metricWind=km%2Fh&metricTemp=%C2%B0C&radarRange=-1';

    /**
     * Buat klien HTTP dengan verifikasi TLS penuh (mendukung XAMPP Windows yang belum mengatur curl.cainfo).
     */
    private function bmkgHttp(int $timeout = 5): \Illuminate\Http\Client\PendingRequest
    {
        $client = Http::connectTimeout(min(3, $timeout))->timeout($timeout);

        $configured = trim((string) ini_get('curl.cainfo')) ?: trim((string) ini_get('openssl.cafile'));
        if ($configured !== '' && is_file($configured)) {
            return $client;
        }

        if (PHP_OS_FAMILY === 'Windows') {
            foreach ([
                'C:\\xampp\\apache\\bin\\curl-ca-bundle.crt',
                'C:\\xampp\\php\\extras\\ssl\\cacert.pem',
                'C:\\xampp\\perl\\vendor\\lib\\Mozilla\\CA\\cacert.pem',
            ] as $caPath) {
                if (is_file($caPath)) {
                    return $client->withOptions(['verify' => $caPath]);
                }
            }
        }

        return $client;
    }

    /**
     * Terjemahkan istilah teknis BMKG ke ungkapan sehari-hari yang mudah dipahami warga.
     */
    public static function friendlyConditionLabel(?string $raw): string
    {
        $clean = trim((string) $raw);
        if ($clean === '') {
            return 'Belum tersedia';
        }

        $map = [
            'udara kabur' => 'Berkabut Tipis',
            'kabut' => 'Berkabut',
            'asap' => 'Berasap',
            'berawan tebal' => 'Mendung',
            'hujan petir' => 'Hujan Disertai Petir',
            'petir' => 'Berpotensi Petir',
        ];

        return $map[mb_strtolower($clean)] ?? $clean;
    }

    /**
     * Pilih 1 slot terdekat dengan waktu sekarang serta jendela maksimal 4 kotak berurutan.
     *
     * @param  array<int, array<string, mixed>>  $slots
     * @return array{0: ?array<string, mixed>, 1: array<int, array<string, mixed>>}
     */
    private function selectFourForecastWindow(array $slots, int $nowTs): array
    {
        if ($slots === []) {
            return [null, []];
        }

        $bestIdx = 0;
        $bestDiff = PHP_INT_MAX;
        foreach ($slots as $idx => $slot) {
            $diff = abs(((int) ($slot['timestamp'] ?? 0)) - $nowTs);
            if ($diff < $bestDiff) {
                $bestDiff = $diff;
                $bestIdx = $idx;
            }
        }

        $current = $slots[$bestIdx];
        $current['is_current'] = true;

        $sliceStart = max(0, min($bestIdx, count($slots) - 4));
        $window = array_slice($slots, $sliceStart, 4);
        foreach ($window as $i => &$slot) {
            $slot['is_current'] = ($i === ($bestIdx - $sliceStart));
        }
        unset($slot);

        return [$current, $window];
    }

    /**
     * Ambil prakiraan cuaca real-time hari ini langsung dari API BMKG untuk 1 desa (cached 30 menit).
     * Otomatis memakai cache hari ini (6 jam) atau fallback arsip observasi lokal (tetap 4 kotak) bila offline.
     */
    public function getRealtimeVillageForecast(Village $village): array
    {
        $adm4 = trim((string) ($village->code_adm4 ?? ''));
        $nowWib = now('Asia/Jakarta');
        $allowLive = $adm4 !== '' && (! app()->runningUnitTests() || config('services.bmkg.allow_live_village_in_tests', false));
        $staleCacheKey = 'bmkg_village_live_stale_v1_' . $adm4;

        if ($allowLive) {
            $cacheKey = 'bmkg_village_live_v1_' . $adm4;
            $cached = Cache::get($cacheKey);
            if (is_array($cached) && ! empty($cached['current'])) {
                return $cached;
            }

            $failKey = 'bmkg_village_live_fail_v1_' . $adm4;
            if (! Cache::has($failKey)) {
                try {
                    $baseUrl = trim((string) config('services.bmkg.base_url', 'https://api.bmkg.go.id/publik/prakiraan-cuaca'));
                    $response = $this->bmkgHttp(5)->get($baseUrl, ['adm4' => $adm4]);

                    if ($response->successful()) {
                        $payload = $response->json();
                        $rawDays = data_get($payload, 'data.0.cuaca', []);
                        $parsed = [];

                        foreach ((array) $rawDays as $dayGroup) {
                            foreach ((array) $dayGroup as $item) {
                                if (empty($item['utc_datetime']) && empty($item['local_datetime'])) {
                                    continue;
                                }
                                try {
                                    $dtWib = ! empty($item['local_datetime'])
                                        ? Carbon::parse((string) $item['local_datetime'], 'Asia/Jakarta')
                                        : Carbon::parse((string) $item['utc_datetime'], 'UTC')->timezone('Asia/Jakarta');
                                } catch (\Throwable) {
                                    continue;
                                }

                                $rawDesc = (string) ($item['weather_desc'] ?? 'Tidak diketahui');
                                $parsed[] = [
                                    'timestamp' => $dtWib->timestamp,
                                    'time_wib' => $dtWib->format('H:i'),
                                    'forecast_time_wib' => $dtWib->translatedFormat('d M Y, H:i') . ' WIB',
                                    'day_label' => $dtWib->isSameDay($nowWib)
                                        ? 'Hari Ini'
                                        : ($dtWib->isSameDay($nowWib->copy()->addDay()) ? 'Besok' : $dtWib->translatedFormat('D, d M')),
                                    'weather_condition' => $rawDesc,
                                    'friendly_condition' => self::friendlyConditionLabel($rawDesc),
                                    'rainfall_mm' => round((float) ($item['tp'] ?? 0.0), 1),
                                    'temperature_c' => isset($item['t']) ? (float) $item['t'] : null,
                                    'humidity_pct' => isset($item['hu']) ? (int) $item['hu'] : null,
                                ];
                            }
                        }

                        if ($parsed !== []) {
                            usort($parsed, fn (array $a, array $b) => $a['timestamp'] <=> $b['timestamp']);

                            [$current, $upcoming] = $this->selectFourForecastWindow($parsed, $nowWib->timestamp);
                            $fetchedAtWib = $nowWib->translatedFormat('d M Y, H:i') . ' WIB';

                            $result = [
                                'is_live' => true,
                                'is_stale' => false,
                                'source' => 'BMKG Real-Time (api.bmkg.go.id)',
                                'fetched_at_wib' => $fetchedAtWib,
                                'current' => $current,
                                'today_slots' => $upcoming,
                            ];

                            Cache::put($cacheKey, $result, 1800);
                            Cache::put($staleCacheKey, [
                                'parsed' => $parsed,
                                'fetched_at_wib' => $fetchedAtWib,
                            ], 21600);

                            return $result;
                        }
                    }

                    Cache::put($failKey, true, 60);
                } catch (\Throwable) {
                    Cache::put($failKey, true, 60);
                }
            }

            $staleLive = Cache::get($staleCacheKey);
            if (is_array($staleLive) && ! empty($staleLive['parsed']) && is_array($staleLive['parsed'])) {
                [$staleCurrent, $staleUpcoming] = $this->selectFourForecastWindow($staleLive['parsed'], $nowWib->timestamp);
                if ($staleCurrent !== null) {
                    return [
                        'is_live' => false,
                        'is_stale' => true,
                        'source' => 'Cache BMKG Hari Ini',
                        'fetched_at_wib' => $staleLive['fetched_at_wib'] ?? null,
                        'current' => $staleCurrent,
                        'today_slots' => $staleUpcoming,
                    ];
                }
            }
        }

        // Fallback lokal dari basis data observasi terbaru desa/kecamatan
        $dbSlots = WeatherObservation::where('village_id', $village->id)
            ->orderBy('forecast_time')
            ->limit(8)
            ->get();

        if ($dbSlots->isEmpty() && $village->district_id) {
            $dbSlots = WeatherObservation::join('villages', 'villages.id', '=', 'weather_observations.village_id')
                ->where('villages.district_id', $village->district_id)
                ->orderByDesc('weather_observations.fetched_at')
                ->limit(8)
                ->get(['weather_observations.*'])
                ->sortBy('forecast_time')
                ->values();
        }

        $fallbackSlots = $dbSlots->map(function (WeatherObservation $obs) use ($nowWib): array {
            $dtWib = ($obs->forecast_time ?? now())->copy()->timezone('Asia/Jakarta');
            $rawDesc = (string) ($obs->weather_condition ?? 'Tidak diketahui');

            return [
                'timestamp' => $dtWib->timestamp,
                'time_wib' => $dtWib->format('H:i'),
                'forecast_time_wib' => $dtWib->translatedFormat('d M Y, H:i') . ' WIB',
                'day_label' => $dtWib->isSameDay($nowWib) ? 'Hari Ini' : $dtWib->translatedFormat('d M'),
                'weather_condition' => $rawDesc,
                'friendly_condition' => self::friendlyConditionLabel($rawDesc),
                'rainfall_mm' => round((float) ($obs->rainfall_mm ?? 0.0), 1),
                'temperature_c' => $obs->temperature_c !== null ? (float) $obs->temperature_c : null,
                'humidity_pct' => $obs->humidity_pct !== null ? (int) $obs->humidity_pct : null,
                'is_current' => false,
            ];
        })->values()->all();

        [$currentFallback, $fallbackWindow] = $this->selectFourForecastWindow($fallbackSlots, $nowWib->timestamp);

        return [
            'is_live' => false,
            'is_stale' => true,
            'source' => 'Arsip Lokal BMKG',
            'fetched_at_wib' => null,
            'current' => $currentFallback,
            'today_slots' => $fallbackWindow,
        ];
    }

    /**
     * Ambil prakiraan cuaca per kecamatan dengan memilih slot 3-jaman yang PALING DEKAT
     * dengan waktu sekarang (bukan slot terjauh 2-3 hari ke depan).
     */
    public function resolveCurrentDistrictWeatherMap(): array
    {
        return Cache::remember('district_current_weather_map_v1', 120, function (): array {
            $now = now();
            $rows = WeatherObservation::join('villages', 'villages.id', '=', 'weather_observations.village_id')
                ->where('weather_observations.forecast_time', '>=', $now->copy()->subDays(2))
                ->orderByDesc('weather_observations.fetched_at')
                ->get([
                    'weather_observations.id',
                    'weather_observations.village_id',
                    'weather_observations.forecast_time',
                    'weather_observations.weather_condition',
                    'weather_observations.rainfall_mm',
                    'weather_observations.temperature_c',
                    'weather_observations.humidity_pct',
                    'weather_observations.source',
                    'weather_observations.fetched_at',
                    'villages.district_id',
                ]);

            if ($rows->isEmpty()) {
                $rows = WeatherObservation::join('villages', 'villages.id', '=', 'weather_observations.village_id')
                    ->orderByDesc('weather_observations.fetched_at')
                    ->get([
                        'weather_observations.id',
                        'weather_observations.village_id',
                        'weather_observations.forecast_time',
                        'weather_observations.weather_condition',
                        'weather_observations.rainfall_mm',
                        'weather_observations.temperature_c',
                        'weather_observations.humidity_pct',
                        'weather_observations.source',
                        'weather_observations.fetched_at',
                        'villages.district_id',
                    ]);
            }

            $bestByDistrict = [];
            foreach ($rows->groupBy('district_id') as $districtId => $group) {
                if (! $districtId) {
                    continue;
                }

                // Utamakan batch sinkronisasi terbaru untuk kecamatan ini agar data usang tidak menutupi data baru
                $latestFetched = $group->max('fetched_at');
                $candidates = $latestFetched
                    ? $group->filter(fn ($obs) => $obs->fetched_at && $obs->fetched_at->gte($latestFetched->copy()->subMinutes(15)))
                    : $group;
                if ($candidates->isEmpty()) {
                    $candidates = $group;
                }

                $best = null;
                $bestScore = null;

                foreach ($candidates as $obs) {
                    if (! $obs->forecast_time) {
                        continue;
                    }
                    $diffSec = abs($obs->forecast_time->diffInSeconds($now, false));
                    $fetchedTs = $obs->fetched_at?->timestamp ?? 0;

                    if ($best === null || $diffSec < $bestScore['diff'] || ($diffSec === $bestScore['diff'] && $fetchedTs > $bestScore['fetched'])) {
                        $best = $obs;
                        $bestScore = ['diff' => $diffSec, 'fetched' => $fetchedTs];
                    }
                }

                if ($best !== null) {
                    $fetchedAt = $best->fetched_at;
                    $isStale = $fetchedAt === null || $fetchedAt->lt($now->copy()->subHours(3));

                    $bestByDistrict[(int) $districtId] = [
                        'weather_condition' => $best->weather_condition,
                        'rainfall_mm' => (float) ($best->rainfall_mm ?? 0.0),
                        'temperature_c' => $best->temperature_c !== null ? (float) $best->temperature_c : null,
                        'humidity_pct' => $best->humidity_pct !== null ? (int) $best->humidity_pct : null,
                        'forecast_time' => $best->forecast_time?->toIso8601String(),
                        'forecast_time_wib' => $best->forecast_time
                            ? $best->forecast_time->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB'
                            : null,
                        'source' => $best->source,
                        'fetched_at' => $fetchedAt?->toIso8601String(),
                        'fetched_at_wib' => $fetchedAt
                            ? $fetchedAt->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB'
                            : null,
                        'is_stale' => $isStale,
                    ];
                }
            }

            return $bestByDistrict;
        });
    }

    /**
     * Sinkronkan prakiraan cuaca BMKG merata ke 19 kecamatan Sambas (1 desa perwakilan per kecamatan dulu).
     */
    public function syncDistrictForecasts(int $limit = 19, ?callable $onWarning = null): array
    {
        $limit = max(1, $limit);
        $syncStartedAt = now();
        $baseUrl = trim((string) config('services.bmkg.base_url', 'https://api.bmkg.go.id/publik/prakiraan-cuaca'));

        // Hitung fetched_at terbaru per kecamatan agar yang paling lama / kosong diprioritaskan
        $lastFetchByDistrict = WeatherObservation::join('villages', 'villages.id', '=', 'weather_observations.village_id')
            ->selectRaw('villages.district_id, MAX(weather_observations.fetched_at) as last_fetch')
            ->groupBy('villages.district_id')
            ->pluck('last_fetch', 'district_id');

        $districts = District::with(['villages' => fn ($q) => $q->select(['id', 'district_id', 'code_adm4', 'name'])->orderBy('id')])
            ->get()
            ->sortBy(fn (District $d) => $lastFetchByDistrict[$d->id] ?? '1970-01-01 00:00:00')
            ->values();

        $targets = collect();
        foreach ($districts as $district) {
            if ($targets->count() >= $limit) {
                break;
            }
            $rep = $district->villages->firstWhere('code_adm4', '!=', null) ?? $district->villages->first();
            if ($rep && $rep->code_adm4) {
                $targets->push($rep);
            }
        }

        if ($targets->count() < $limit) {
            $selectedIds = $targets->pluck('id')->all();
            $extras = Village::whereNotNull('code_adm4')
                ->whereNotIn('id', $selectedIds)
                ->orderBy('id')
                ->limit($limit - $targets->count())
                ->get(['id', 'district_id', 'code_adm4', 'name']);
            $targets = $targets->concat($extras);
        }

        $saved = 0;
        $succeeded = 0;

        foreach ($targets as $village) {
            try {
                $response = $this->bmkgHttp(8)->get($baseUrl, ['adm4' => $village->code_adm4]);
                if (! $response->successful()) {
                    if ($onWarning) {
                        $onWarning("Gagal mengambil BMKG untuk {$village->name} ({$village->code_adm4}): HTTP {$response->status()}");
                    }
                    continue;
                }

                $payload = $response->json();
                $slots = data_get($payload, 'data.0.cuaca', []);
                $villageSaved = 0;
                $batchTime = now();

                foreach ((array) $slots as $dayGroup) {
                    foreach ((array) $dayGroup as $item) {
                        if (empty($item['utc_datetime']) && empty($item['local_datetime'])) {
                            continue;
                        }
                        try {
                            $forecastTime = ! empty($item['utc_datetime'])
                                ? Carbon::parse((string) $item['utc_datetime'], 'UTC')->utc()
                                : Carbon::parse((string) $item['local_datetime'], 'Asia/Jakarta')->utc();
                        } catch (\Throwable) {
                            continue;
                        }

                        WeatherObservation::updateOrCreate(
                            [
                                'village_id' => $village->id,
                                'forecast_time' => $forecastTime,
                            ],
                            [
                                'weather_condition' => (string) ($item['weather_desc'] ?? 'Tidak diketahui'),
                                'rainfall_mm' => (float) ($item['tp'] ?? 0),
                                'temperature_c' => isset($item['t']) ? (float) $item['t'] : null,
                                'humidity_pct' => isset($item['hu']) ? (int) $item['hu'] : null,
                                'source' => 'BMKG (api.bmkg.go.id)',
                                'fetched_at' => $batchTime,
                            ]
                        );
                        $saved++;
                        $villageSaved++;
                    }
                }

                if ($villageSaved > 0) {
                    $succeeded++;
                    if ($village->district_id) {
                        WeatherObservation::whereHas('village', fn ($q) => $q->where('district_id', $village->district_id))
                            ->where('fetched_at', '<', $syncStartedAt)
                            ->delete();
                    }
                }
            } catch (\Throwable $e) {
                if ($onWarning) {
                    $onWarning("Error koneksi BMKG untuk {$village->name} ({$village->code_adm4}): {$e->getMessage()}");
                }
            }
        }

        self::flushWeatherCaches();

        return [
            'districts_attempted' => $targets->count(),
            'districts_succeeded' => $succeeded,
            'slots_saved' => $saved,
            'synced_at_wib' => now('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB',
        ];
    }

    /**
     * Pantau Peringatan Dini Cuaca Ekstrem Kalbar (Nowcasting) dari BMKG Stamet Singkawang.
     */
    public function fetchKalbarNowcast(): array
    {
        $checkedAtWib = now('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB';

        if (app()->runningUnitTests() && ! config('services.bmkg.allow_live_nowcast_in_tests', false)) {
            return [
                'status' => 'kondusif',
                'headline' => 'Pantauan Stamet Singkawang BMKG aktif (mode uji lokal).',
                'details' => '',
                'mentions_sambas' => false,
                'mentions_bengkayang' => false,
                'checked_at_wib' => $checkedAtWib,
                'source_url' => self::STAMET_SINGKAWANG_URL,
                'satellite_url' => self::HIMAWARI_KALBAR_IMG,
            ];
        }

        return Cache::remember('bmkg_kalbar_nowcast_v1', 900, function () use ($checkedAtWib): array {
            try {
                $response = $this->bmkgHttp(4)->get(self::STAMET_NOWCAST_API);
                if (! $response->successful()) {
                    throw new \RuntimeException('HTTP ' . $response->status());
                }

                $body = trim($response->body());
                $json = $response->json();
                $plain = '';

                if (is_array($json)) {
                    $parts = [];
                    array_walk_recursive($json, function ($val) use (&$parts): void {
                        if (is_string($val) && trim($val) !== '') {
                            $parts[] = trim(strip_tags($val));
                        }
                    });
                    $plain = trim(implode(' — ', array_unique($parts)));
                } else {
                    $plain = trim(preg_replace('/\s+/', ' ', strip_tags($body)) ?? '');
                }

                $lower = mb_strtolower($plain);
                $isKondusif = $plain === ''
                    || str_contains($lower, 'kondusif')
                    || str_contains($lower, 'tidak ada peringatan')
                    || str_contains($lower, 'nihil');

                $mentionsSambas = str_contains($lower, 'sambas');
                $mentionsBengkayang = str_contains($lower, 'bengkayang');

                return [
                    'status' => $isKondusif ? 'kondusif' : 'peringatan',
                    'headline' => $isKondusif
                        ? 'Kondusif — Tidak ada peringatan dini cuaca ekstrem Kalbar dari Stamet Singkawang.'
                        : 'Peringatan Dini Cuaca Kalbar aktif — periksa wilayah terdampak pada panel detail.',
                    'details' => mb_substr($plain, 0, 260),
                    'mentions_sambas' => $mentionsSambas,
                    'mentions_bengkayang' => $mentionsBengkayang,
                    'checked_at_wib' => $checkedAtWib,
                    'source_url' => self::STAMET_SINGKAWANG_URL,
                    'satellite_url' => self::HIMAWARI_KALBAR_IMG,
                ];
            } catch (\Throwable) {
                return [
                    'status' => 'offline',
                    'headline' => 'Pantauan nowcast Stamet Singkawang belum tersinkron (rujuk situs resmi BMKG Singkawang).',
                    'details' => '',
                    'mentions_sambas' => false,
                    'mentions_bengkayang' => false,
                    'checked_at_wib' => $checkedAtWib,
                    'source_url' => self::STAMET_SINGKAWANG_URL,
                    'satellite_url' => self::HIMAWARI_KALBAR_IMG,
                ];
            }
        });
    }

    /**
     * Kirim peringatan dini otomatis saat curah hujan BMKG melampaui ambang Renkon BPBD
     * (>= 50 mm Waspada, >= 101 mm Siaga, > 150 mm Awas) dengan deduplikasi 6 jam per desa & level.
     */
    public function dispatchEarlyWarningNotifications(): int
    {
        $cutoff = now()->subHours(6);
        $heavyRows = WeatherObservation::with('village.district')
            ->where('fetched_at', '>=', $cutoff)
            ->where('rainfall_mm', '>=', 50)
            ->orderByDesc('rainfall_mm')
            ->get()
            ->unique('village_id');

        if ($heavyRows->isEmpty()) {
            return 0;
        }

        $bpbdAdmins = User::where('role', User::ROLE_ADMIN_BPBD)
            ->where('is_active', true)
            ->get();

        $sentVillages = 0;

        foreach ($heavyRows as $obs) {
            $village = $obs->village;
            if (! $village) {
                continue;
            }

            $rain = (float) $obs->rainfall_mm;
            $level = $rain > 150 ? 'awas' : ($rain >= 101 ? 'siaga' : 'waspada');
            $dedupKey = "bmkg_early_warn_sent_{$village->id}_{$level}";

            if (! Cache::add($dedupKey, true, now()->addHours(6))) {
                continue;
            }

            $localUsers = User::where('is_active', true)
                ->where('village_id', $village->id)
                ->whereIn('role', [User::ROLE_OPERATOR_DESA, User::ROLE_WARGA])
                ->get();

            $recipients = $bpbdAdmins->merge($localUsers)->unique('id');
            if ($recipients->isEmpty()) {
                continue;
            }

            Notification::send($recipients, new BmkgEarlyWarningNotification(
                village: $village,
                severity: $level,
                rainfallMm: $rain,
                weatherCondition: self::friendlyConditionLabel($obs->weather_condition),
            ));

            $sentVillages++;
        }

        return $sentVillages;
    }

    public static function flushWeatherCaches(): void
    {
        Cache::forget('district_current_weather_map_v1');
        Cache::forget('district_latest_weather_map_v3');
        Cache::forget('bpbd_weather_rows_v3');
        Cache::forget('public_map_villages_v3_0');
        Cache::forget('bmkg_kalbar_nowcast_v1');
    }
}
