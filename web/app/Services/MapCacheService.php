<?php

namespace App\Services;

use App\Models\District;
use App\Models\FloodReport;
use App\Models\SusceptibilityModel;
use App\Models\Village;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class MapCacheService
{
    private const VERSION_KEY = 'public_map_cache_ver';

    public function cacheVersion(): int
    {
        return (int) Cache::rememberForever(self::VERSION_KEY, static fn (): int => 1);
    }

    public function flushPublicMapCache(): void
    {
        $nextVersion = $this->cacheVersion() + 1;
        Cache::forever(self::VERSION_KEY, $nextVersion);

        foreach ([
            'public_map_districts_v1',
            'district_latest_weather_map_v3',
            'published_susceptibility_model_v1',
            'bpbd_weather_rows_v3',
            'assistant_ref_districts_v1',
            'assistant_ref_villages_v2',
            'public_map_district_centroids_v2',
        ] as $legacyKey) {
            Cache::forget($legacyKey);
        }
    }

    public function getDistrictsWithVillages(): Collection
    {
        $ver = $this->cacheVersion();

        return Cache::remember("public_map_districts_v{$ver}", 120, static function (): Collection {
            return District::with(['villages' => fn ($q) => $q->select(Village::LIST_COLUMNS)->orderBy('name')])
                ->orderBy('name')
                ->get();
        });
    }

    public function getLatestWeatherByDistrict(): array
    {
        $ver = $this->cacheVersion();

        return Cache::remember("public_map_district_weather_v{$ver}", 120, function (): array {
            $driver = DB::connection()->getDriverName();

            if ($driver === 'pgsql') {
                $rows = DB::select(
                    'SELECT DISTINCT ON (v.district_id)
                        wo.village_id,
                        v.district_id,
                        wo.weather_condition,
                        wo.rainfall_mm,
                        wo.temperature_c,
                        wo.humidity_pct,
                        wo.forecast_time,
                        wo.source,
                        wo.fetched_at
                    FROM weather_observations wo
                    INNER JOIN villages v ON v.id = wo.village_id
                    WHERE v.district_id IS NOT NULL
                    ORDER BY v.district_id, wo.forecast_time DESC, wo.id DESC'
                );
            } else {
                $rows = DB::select(
                    'SELECT
                        wo.village_id,
                        v.district_id,
                        wo.weather_condition,
                        wo.rainfall_mm,
                        wo.temperature_c,
                        wo.humidity_pct,
                        wo.forecast_time,
                        wo.source,
                        wo.fetched_at
                    FROM weather_observations wo
                    INNER JOIN villages v ON v.id = wo.village_id
                    INNER JOIN (
                        SELECT v2.district_id, MAX(wo2.forecast_time) AS max_forecast_time
                        FROM weather_observations wo2
                        INNER JOIN villages v2 ON v2.id = wo2.village_id
                        WHERE v2.district_id IS NOT NULL
                        GROUP BY v2.district_id
                    ) latest ON latest.district_id = v.district_id AND latest.max_forecast_time = wo.forecast_time
                    ORDER BY wo.id DESC'
                );
            }

            $map = [];
            foreach ($rows as $row) {
                $districtId = $row->district_id !== null ? (int) $row->district_id : null;
                if ($districtId !== null && ! isset($map[$districtId])) {
                    $map[$districtId] = $this->formatWeatherRow($row);
                }
            }

            return $map;
        });
    }

    public function getLatestWeatherByVillage(): array
    {
        $ver = $this->cacheVersion();

        return Cache::remember("public_map_village_weather_v{$ver}", 120, function (): array {
            $driver = DB::connection()->getDriverName();

            if ($driver === 'pgsql') {
                $rows = DB::select(
                    'SELECT DISTINCT ON (wo.village_id)
                        wo.village_id,
                        v.district_id,
                        wo.weather_condition,
                        wo.rainfall_mm,
                        wo.temperature_c,
                        wo.humidity_pct,
                        wo.forecast_time,
                        wo.source,
                        wo.fetched_at
                    FROM weather_observations wo
                    INNER JOIN villages v ON v.id = wo.village_id
                    ORDER BY wo.village_id, wo.forecast_time DESC, wo.id DESC'
                );
            } else {
                $rows = DB::select(
                    'SELECT
                        wo.village_id,
                        v.district_id,
                        wo.weather_condition,
                        wo.rainfall_mm,
                        wo.temperature_c,
                        wo.humidity_pct,
                        wo.forecast_time,
                        wo.source,
                        wo.fetched_at
                    FROM weather_observations wo
                    INNER JOIN (
                        SELECT village_id, MAX(forecast_time) AS max_forecast_time
                        FROM weather_observations
                        GROUP BY village_id
                    ) latest ON latest.village_id = wo.village_id AND latest.max_forecast_time = wo.forecast_time
                    INNER JOIN villages v ON v.id = wo.village_id
                    ORDER BY wo.id DESC'
                );
            }

            $map = [];
            foreach ($rows as $row) {
                $villageId = (int) $row->village_id;
                if (! isset($map[$villageId])) {
                    $map[$villageId] = $this->formatWeatherRow($row);
                }
            }

            return $map;
        });
    }

    public function getPublishedModel(): ?SusceptibilityModel
    {
        $ver = $this->cacheVersion();

        return Cache::remember("public_map_published_model_v{$ver}", 300, static function (): ?SusceptibilityModel {
            return SusceptibilityModel::where('status', 'published')->latest('published_at')->first();
        });
    }

    public function resolveUpstreamHeavySummary(iterable $districts, array $districtWeatherMap): ?string
    {
        $heavyUpstream = [];
        foreach ($districts as $district) {
            if (! in_array(strtolower((string) $district->name), Village::UPSTREAM_DAS_DISTRICTS, true)) {
                continue;
            }
            $w = $districtWeatherMap[$district->id] ?? null;
            if (! $w) {
                continue;
            }
            $rain = (float) ($w['rainfall_mm'] ?? 0.0);
            $cond = strtolower((string) ($w['weather_condition'] ?? ''));
            if ($rain >= 50.0 || str_contains($cond, 'lebat') || str_contains($cond, 'petir')) {
                $heavyUpstream[] = "Kec. {$district->name} ({$rain} mm)";
            }
        }

        return empty($heavyUpstream) ? null : implode(', ', $heavyUpstream);
    }

    public function getVerifiedFloodYearsByVillage(): array
    {
        $ver = $this->cacheVersion();

        return Cache::remember("public_map_verified_flood_years_v{$ver}", 120, static function (): array {
            $reports = FloodReport::whereIn('status', [
                FloodReport::STATUS_TERVERIFIKASI,
                FloodReport::STATUS_SELESAI,
            ])->get(['village_id', 'verified_at', 'created_at']);

            $yearsByVillage = [];
            foreach ($reports as $report) {
                if (! $report->village_id) {
                    continue;
                }
                $dt = $report->verified_at ?? $report->created_at;
                if (! $dt) {
                    continue;
                }
                $year = (int) $dt->year;
                if ($year < 2000) {
                    continue;
                }
                $vid = (int) $report->village_id;
                $yearsByVillage[$vid][$year] = $year;
            }

            foreach ($yearsByVillage as $vid => $map) {
                ksort($map);
                $yearsByVillage[$vid] = array_values($map);
            }

            return $yearsByVillage;
        });
    }

    private function formatWeatherRow(object $row): array
    {
        return [
            'village_id' => (int) $row->village_id,
            'district_id' => $row->district_id !== null ? (int) $row->district_id : null,
            'weather_condition' => (string) $row->weather_condition,
            'rainfall_mm' => (float) $row->rainfall_mm,
            'temperature_c' => $row->temperature_c !== null ? (float) $row->temperature_c : null,
            'humidity_pct' => $row->humidity_pct !== null ? (int) $row->humidity_pct : null,
            'forecast_time' => $this->toIso8601($row->forecast_time),
            'source' => $row->source,
            'fetched_at' => $this->toIso8601($row->fetched_at),
        ];
    }

    private function toIso8601(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return Carbon::parse((string) $value)->toIso8601String();
    }
}
