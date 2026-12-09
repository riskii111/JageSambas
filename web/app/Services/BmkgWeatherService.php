<?php

namespace App\Services;

use App\Models\District;
use App\Models\Village;
use App\Models\WeatherObservation;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class BmkgWeatherService
{
    public const STAMET_SINGKAWANG_URL = 'https://stamet-singkawang.bmkg.go.id/#prakiraan-cuaca';
    public const STAMET_NOWCAST_API = 'https://stamet-singkawang.bmkg.go.id/api_nowcasting.php';
    public const HIMAWARI_KALBAR_IMG = 'https://inderaja.bmkg.go.id/IMAGE/HIMA/H08_EH_Kalbar.png';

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
                $response = Http::timeout(8)->get($baseUrl, ['adm4' => $village->code_adm4]);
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
                $response = Http::timeout(4)->get(self::STAMET_NOWCAST_API);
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

    public static function flushWeatherCaches(): void
    {
        Cache::forget('district_current_weather_map_v1');
        Cache::forget('district_latest_weather_map_v3');
        Cache::forget('bpbd_weather_rows_v3');
        Cache::forget('public_map_villages_v3_0');
        Cache::forget('bmkg_kalbar_nowcast_v1');
    }
}
