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
            'published_susceptibility_model_v1',
            'assistant_ref_districts_v1',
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

    public function getLatestWeatherByVillage(): array
    {
        $ver = $this->cacheVersion();

        return Cache::remember("public_map_village_weather_v{$ver}", 120, function (): array {
            $now = now();
            $nowTs = $now->timestamp;
            $recentCutoff = $now->copy()->subHours(2);

            $columns = [
                'wo.id',
                'wo.village_id',
                'v.district_id',
                'wo.weather_condition',
                'wo.rainfall_mm',
                'wo.temperature_c',
                'wo.humidity_pct',
                'wo.forecast_time',
                'wo.source',
                'wo.fetched_at',
            ];

            // Utamakan slot saat ini / mendatang (>= now - 2 jam) yang paling dekat dengan now()
            $recentRows = DB::table('weather_observations as wo')
                ->join('villages as v', 'v.id', '=', 'wo.village_id')
                ->select($columns)
                ->where('wo.forecast_time', '>=', $recentCutoff)
                ->orderByDesc('wo.fetched_at')
                ->orderByDesc('wo.id')
                ->get();

            $bestRecent = [];
            foreach ($recentRows as $row) {
                $villageId = (int) $row->village_id;
                $forecastTs = Carbon::parse((string) $row->forecast_time)->timestamp;
                $diff = abs($forecastTs - $nowTs);
                $fetchedTs = $row->fetched_at ? Carbon::parse((string) $row->fetched_at)->timestamp : 0;
                $rowId = (int) $row->id;

                if (! isset($bestRecent[$villageId])) {
                    $bestRecent[$villageId] = ['diff' => $diff, 'fetched' => $fetchedTs, 'id' => $rowId, 'row' => $row];
                    continue;
                }

                $cur = $bestRecent[$villageId];
                if (
                    $diff < $cur['diff']
                    || ($diff === $cur['diff'] && $fetchedTs > $cur['fetched'])
                    || ($diff === $cur['diff'] && $fetchedTs === $cur['fetched'] && $rowId > $cur['id'])
                ) {
                    $bestRecent[$villageId] = ['diff' => $diff, 'fetched' => $fetchedTs, 'id' => $rowId, 'row' => $row];
                }
            }

            $map = [];
            foreach ($bestRecent as $villageId => $picked) {
                $map[$villageId] = $this->formatWeatherRow($picked['row'], $now);
            }

            // Fallback ke slot lampau terbaru bila desa hanya memiliki observasi lebih lama dari 2 jam lalu
            $latestPastSub = DB::table('weather_observations')
                ->selectRaw('village_id, MAX(forecast_time) AS max_forecast_time')
                ->where('forecast_time', '<', $recentCutoff)
                ->groupBy('village_id');

            $pastRows = DB::table('weather_observations as wo')
                ->join('villages as v', 'v.id', '=', 'wo.village_id')
                ->joinSub($latestPastSub, 'latest_past', function ($join): void {
                    $join->on('latest_past.village_id', '=', 'wo.village_id')
                        ->on('latest_past.max_forecast_time', '=', 'wo.forecast_time');
                })
                ->select($columns)
                ->orderByDesc('wo.fetched_at')
                ->orderByDesc('wo.id')
                ->get();

            foreach ($pastRows as $row) {
                $villageId = (int) $row->village_id;
                if (! isset($map[$villageId])) {
                    $map[$villageId] = $this->formatWeatherRow($row, $now);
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

    private function formatWeatherRow(object $row, ?Carbon $now = null): array
    {
        $now ??= now();
        $forecastDt = $row->forecast_time !== null && $row->forecast_time !== ''
            ? Carbon::parse((string) $row->forecast_time)
            : null;
        $fetchedDt = $row->fetched_at !== null && $row->fetched_at !== ''
            ? Carbon::parse((string) $row->fetched_at)
            : null;

        return [
            'village_id' => (int) $row->village_id,
            'district_id' => $row->district_id !== null ? (int) $row->district_id : null,
            'weather_condition' => (string) $row->weather_condition,
            'rainfall_mm' => (float) $row->rainfall_mm,
            'temperature_c' => $row->temperature_c !== null ? (float) $row->temperature_c : null,
            'humidity_pct' => $row->humidity_pct !== null ? (int) $row->humidity_pct : null,
            'forecast_time' => $forecastDt?->toIso8601String(),
            'forecast_time_wib' => $forecastDt
                ? $forecastDt->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB'
                : null,
            'source' => $row->source,
            'fetched_at' => $fetchedDt?->toIso8601String(),
            'fetched_at_wib' => $fetchedDt
                ? $fetchedDt->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB'
                : null,
            'is_stale' => $fetchedDt === null || $fetchedDt->lt($now->copy()->subHours(3)),
        ];
    }
}
