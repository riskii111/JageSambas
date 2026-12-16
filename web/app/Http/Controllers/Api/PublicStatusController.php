<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\District;
use App\Models\FloodReport;
use App\Models\Village;
use App\Services\BigTideService;
use App\Services\BmkgWeatherService;
use App\Services\BwskHydrologyService;
use App\Services\LstmFloodForecastService;
use App\Services\MapCacheService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class PublicStatusController extends Controller
{
    public function __construct(
        private readonly MapCacheService $mapCache,
        private readonly BmkgWeatherService $bmkg,
        private readonly BigTideService $bigTide,
        private readonly BwskHydrologyService $bwsk,
        private ?LstmFloodForecastService $lstm = null,
    ) {
        $this->lstm ??= app(LstmFloodForecastService::class);
    }

    /**
     * Endpoint terbuka status kewaspadaan banjir seluruh desa di Kabupaten Sambas (tanpa PII).
     */
    public function index(): JsonResponse
    {
        $ver = $this->mapCache->cacheVersion();

        $payload = Cache::remember("api_v1_status_banjir_v{$ver}", 60, function (): array {
            $districts = $this->mapCache->getDistrictsWithVillages();
            $allVillages = $districts->flatMap(function (District $d) {
                return $d->villages->each(fn (Village $v) => $v->setRelation('district', $d));
            })->sortBy('name')->values();

            $districtWeather = $this->bmkg->resolveCurrentDistrictWeatherMap();
            $villageWeather = $this->mapCache->getLatestWeatherByVillage();
            $upstreamHeavySummary = $this->mapCache->resolveUpstreamHeavySummary($districts, $districtWeather);
            $coastalTide = $this->bigTide->getCurrentSummary();
            $bwskHydrology = $this->bwsk->publicPayload();

            $activeReports = FloodReport::activeOnMap()
                ->select(['id', 'village_id', 'water_level'])
                ->get();
            $reportsByVillage = $activeReports->groupBy('village_id');

            $alertCounts = [
                'normal' => 0,
                'waspada' => 0,
                'siaga' => 0,
                'awas' => 0,
            ];

            $villages = $allVillages->map(function (Village $v) use (
                $villageWeather,
                $districtWeather,
                $upstreamHeavySummary,
                $reportsByVillage,
                $coastalTide,
                &$alertCounts
            ): array {
                $wArr = $villageWeather[$v->id] ?? ($districtWeather[$v->district_id] ?? null);
                $weather = $wArr ? (object) $wArr : null;

                $villageReports = $reportsByVillage->get($v->id, collect());
                $activeCount = $villageReports->count();
                $maxWaterLevel = $activeCount > 0
                    ? FloodReport::maxWaterLevel($villageReports->pluck('water_level'))
                    : null;

                $sysAlert = Village::evaluateAlertMatrix(
                    $v,
                    $weather,
                    $activeCount,
                    $upstreamHeavySummary,
                    $maxWaterLevel,
                    $v->is_coastal ? $coastalTide : null
                );
                $level = (string) ($sysAlert['ampd_level'] ?? 'normal');
                $alertCounts[$level] = ($alertCounts[$level] ?? 0) + 1;

                return [
                    'name' => $v->name,
                    'district' => $v->district?->name,
                    'code_adm4' => $v->code_adm4,
                    'susceptibility_level' => $v->susceptibility_level,
                    'official_alert_status' => $v->official_alert_status,
                    'road_access_status' => $v->road_access_status ?: Village::ROAD_ACCESS_LANCAR,
                    'road_access_label' => $v->roadAccessLabel(),
                    'system_alert' => $sysAlert,
                    'latest_weather' => $wArr ? [
                        'condition' => $wArr['weather_condition'],
                        'rainfall_mm' => $wArr['rainfall_mm'],
                        'temperature_c' => $wArr['temperature_c'],
                        'humidity_pct' => $wArr['humidity_pct'],
                        'forecast_time' => $wArr['forecast_time'],
                        'source' => $wArr['source'],
                    ] : null,
                    'active_reports_count' => $activeCount,
                ];
            })->all();

            return [
                'generated_at' => now()->toIso8601String(),
                'source' => 'JageSambas — BPBD Kabupaten Sambas & BMKG',
                'summary' => [
                    'total_villages' => $allVillages->count(),
                    'active_verified_reports' => $activeReports->count(),
                    'alert_counts' => $alertCounts,
                ],
                'coastal_tide' => $coastalTide,
                'bwsk_pda' => $bwskHydrology,
                'lstm_basin_forecast' => $this->lstm->publicSummary(),
                'villages' => $villages,
            ];
        });

        return response()->json($payload);
    }
}
