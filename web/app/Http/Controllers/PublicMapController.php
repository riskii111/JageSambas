<?php

namespace App\Http\Controllers;

use App\Models\District;
use App\Models\EvacuationPost;
use App\Models\FloodReport;
use App\Models\Village;
use App\Models\WeatherObservation;
use App\Services\BigTideService;
use App\Services\BmkgWeatherService;
use App\Services\BpbdEventArchiveService;
use App\Services\BpbdKnowledgeAssistantService;
use App\Services\BwskHydrologyService;
use App\Services\LstmFloodForecastService;
use App\Services\MapCacheService;
use App\Services\SpatialVillageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class PublicMapController extends Controller
{
    public function __construct(
        private readonly SpatialVillageService $spatial,
        private readonly BmkgWeatherService $bmkg,
        private readonly BigTideService $bigTide,
        private readonly BwskHydrologyService $bwsk,
        private readonly MapCacheService $mapCache,
        private ?LstmFloodForecastService $lstm = null,
        private ?BpbdEventArchiveService $bpbdArchive = null,
    ) {
        $this->lstm ??= app(LstmFloodForecastService::class);
        $this->bpbdArchive ??= app(BpbdEventArchiveService::class);
    }

    public function landing(Request $request): View|RedirectResponse
    {
        if ($request->filled('village_id') || $request->filled('district_id') || $request->filled('reset')) {
            return redirect()->route('public.map', $request->query());
        }

        $districts = $this->mapCache->getDistrictsWithVillages();

        $alertCounts = [
            'normal' => 0,
            'waspada' => 0,
            'siaga' => 0,
            'awas' => 0,
        ];
        foreach ($districts as $district) {
            foreach ($district->villages as $village) {
                $status = strtolower((string) ($village->official_alert_status ?: 'normal'));
                if (! array_key_exists($status, $alertCounts)) {
                    $status = 'normal';
                }
                $alertCounts[$status]++;
            }
        }

        $totalVillages = array_sum($alertCounts);

        $postAggregate = EvacuationPost::where('status', '!=', 'nonaktif')
            ->selectRaw('COUNT(*) as total_posts, COALESCE(SUM(capacity), 0) as total_capacity')
            ->first();

        $verifiedReportsCount = FloodReport::whereIn('status', [
            FloodReport::STATUS_TERVERIFIKASI,
            FloodReport::STATUS_SELESAI,
        ])->count();

        $landingStats = [
            'districts_count' => $districts->count(),
            'villages_count' => $totalVillages,
            'active_posts_count' => (int) ($postAggregate->total_posts ?? 0),
            'active_posts_capacity' => (int) ($postAggregate->total_capacity ?? 0),
            'verified_reports_count' => (int) $verifiedReportsCount,
            'alert_counts' => $alertCounts,
            'elevated_villages_count' => $alertCounts['waspada'] + $alertCounts['siaga'] + $alertCounts['awas'],
        ];

        return view('public.landing', compact('landingStats'));
    }

    public function index(Request $request): View
    {
        $districts = $this->mapCache->getDistrictsWithVillages();

        $allVillages = $districts->flatMap(function (District $d) {
            return $d->villages->each(fn (Village $v) => $v->setRelation('district', $d));
        })->sortBy('name')->values();

        $villages = $request->filled('district_id')
            ? $allVillages->where('district_id', $request->integer('district_id'))->values()
            : $allVillages;

        $isFromGps = $request->boolean('from_gps');
        $isReset = $request->boolean('reset');
        $isManualVillageSelection = $request->filled('village_id') && ! $isFromGps;
        $gpsLat = $request->filled('gps_lat') ? (float) $request->input('gps_lat') : null;
        $gpsLng = $request->filled('gps_lng') ? (float) $request->input('gps_lng') : null;

        $userDomisiliId = $request->user()?->village_id
            ? (int) $request->user()->village_id
            : null;
        $userDomisiliVillage = $userDomisiliId
            ? ($allVillages->firstWhere('id', $userDomisiliId)
                ?? Village::select(Village::LIST_COLUMNS)->with('district')->find($userDomisiliId))
            : null;

        $selectedVillage = $request->filled('village_id')
            ? ($allVillages->firstWhere('id', $request->integer('village_id'))
                ?? Village::select(Village::LIST_COLUMNS)->with('district')->find($request->integer('village_id')))
            : ((! $request->filled('district_id') && ! $isReset && $userDomisiliVillage)
                ? $userDomisiliVillage
                : null);

        $isUserDomisili = $selectedVillage !== null
            && $userDomisiliVillage !== null
            && $selectedVillage->id === $userDomisiliVillage->id
            && ! $isFromGps;

        $districtWeatherMap = $this->bmkg->resolveCurrentDistrictWeatherMap();
        $villageWeatherMap = $this->mapCache->getLatestWeatherByVillage();
        $weatherReferenceVillage = $selectedVillage
            ?? ($allVillages->first(fn (Village $v) => strcasecmp((string) $v->name, 'Dalam Kaum') === 0)
                ?? $allVillages->first(fn (Village $v) => ! empty($v->code_adm4)));
        $targetWeatherVillage = $selectedVillage ?? $weatherReferenceVillage;
        $weatherMeta = $targetWeatherVillage
            ? ($villageWeatherMap[$targetWeatherVillage->id] ?? ($districtWeatherMap[$targetWeatherVillage->district_id] ?? null))
            : null;
        $realtimeForecast = $weatherReferenceVillage ? $this->bmkg->getRealtimeVillageForecast($weatherReferenceVillage, allowNetwork: false) : null;

        if (! empty($realtimeForecast['is_live']) && ! empty($realtimeForecast['current'])) {
            $cur = $realtimeForecast['current'];
            $liveWeatherMeta = [
                'weather_condition' => $cur['weather_condition'],
                'rainfall_mm' => $cur['rainfall_mm'],
                'temperature_c' => $cur['temperature_c'],
                'humidity_pct' => $cur['humidity_pct'],
                'forecast_time_wib' => $cur['forecast_time_wib'],
                'fetched_at_wib' => $realtimeForecast['fetched_at_wib'],
                'source' => $realtimeForecast['source'],
                'is_stale' => false,
            ];
            $weatherMeta = $liveWeatherMeta;

            if ($selectedVillage) {
                $selectedVillage->setRelation('latestWeather', new WeatherObservation([
                    'weather_condition' => $cur['weather_condition'],
                    'rainfall_mm' => $cur['rainfall_mm'],
                    'temperature_c' => $cur['temperature_c'],
                    'humidity_pct' => $cur['humidity_pct'],
                    'source' => $realtimeForecast['source'],
                ]));
            }
        } elseif ($selectedVillage) {
            $wArr = $villageWeatherMap[$selectedVillage->id] ?? ($districtWeatherMap[$selectedVillage->district_id] ?? null);
            $selectedVillage->setRelation('latestWeather', $wArr ? new WeatherObservation($wArr) : null);
        }

        $upstreamHeavySummary = $this->mapCache->resolveUpstreamHeavySummary($districts, $districtWeatherMap);
        $kalbarNowcast = $this->bmkg->fetchKalbarNowcast(allowNetwork: false);
        $coastalTide = $this->bigTide->getCurrentSummary();
        $bwskHydrology = $this->bwsk->publicPayload();
        $lstmForecast = $this->lstm->publicSummary();
        $selectedVillageDepth = $selectedVillage
            ? $this->bpbdArchive->villageProfileByAdm4($selectedVillage->code_adm4)
            : null;
        $selectedVillageExposure = $selectedVillage
            ? $this->bpbdArchive->villageExposureByAdm4($selectedVillage->code_adm4)
            : null;

        $activeWaterLevels = $selectedVillage
            ? FloodReport::activeOnMap()
                ->where('village_id', $selectedVillage->id)
                ->pluck('water_level')
            : collect();
        $verifiedReportsCount = $activeWaterLevels->count();
        $maxWaterLevel = $verifiedReportsCount > 0
            ? FloodReport::maxWaterLevel($activeWaterLevels)
            : null;

        $systemAlert = $selectedVillage
            ? $selectedVillage->computedSystemAlert(
                $verifiedReportsCount,
                $upstreamHeavySummary,
                $maxWaterLevel,
                $selectedVillage->is_coastal ? $coastalTide : null
            )
            : null;

        $evacuationGuidance = $selectedVillage
            ? $selectedVillage->evacuationGuidance($systemAlert['ampd_level'] ?? 'normal')
            : null;

        $allActivePosts = EvacuationPost::with(['village' => fn ($q) => $q->select(Village::LIST_COLUMNS)->with('district')])
            ->where('status', '!=', 'nonaktif')
            ->get();

        $activePosts = $selectedVillage
            ? $allActivePosts->where('village_id', $selectedVillage->id)->values()
            : collect();

        $nearestPosts = collect();
        $nearestWaterPost = null;
        if ($selectedVillage && $allActivePosts->isNotEmpty()) {
            $refLat = ($isFromGps && $gpsLat !== null && $gpsLng !== null)
                ? $gpsLat
                : ($selectedVillage->latitude !== null ? (float) $selectedVillage->latitude : null);
            $refLng = ($isFromGps && $gpsLat !== null && $gpsLng !== null)
                ? $gpsLng
                : ($selectedVillage->longitude !== null ? (float) $selectedVillage->longitude : null);

            if ($refLat !== null && $refLng !== null) {
                if ($activePosts->isEmpty()) {
                    $nearestPosts = $allActivePosts
                        ->filter(fn (EvacuationPost $p) => $p->latitude !== null && $p->longitude !== null)
                        ->map(fn (EvacuationPost $p) => [
                            'post' => $p,
                            'distance_km' => $this->haversineKm($refLat, $refLng, (float) $p->latitude, (float) $p->longitude),
                        ])
                        ->sortBy('distance_km')
                        ->take(1)
                        ->values();
                }

                $waterPosts = $allActivePosts
                    ->filter(function (EvacuationPost $p): bool {
                        if ($p->latitude === null || $p->longitude === null) {
                            return false;
                        }
                        $hay = strtolower(trim(implode(' ', [
                            (string) $p->access_mode,
                            (string) $p->post_category,
                            (string) $p->name,
                        ])));

                        return str_contains($hay, 'perahu')
                            || str_contains($hay, 'dermaga')
                            || str_contains(strtolower((string) $p->access_mode), 'sungai');
                    })
                    ->map(fn (EvacuationPost $p) => [
                        'post' => $p,
                        'distance_km' => $this->haversineKm($refLat, $refLng, (float) $p->latitude, (float) $p->longitude),
                    ])
                    ->sortBy('distance_km')
                    ->values();

                $nearestWaterPost = $waterPosts->first();
            }
        }

        $liveYearsByVillage = $this->mapCache->getVerifiedFloodYearsByVillage();
        $selectedFloodHistory = $selectedVillage
            ? $selectedVillage->combinedFloodHistory($liveYearsByVillage[$selectedVillage->id] ?? [])
            : null;
        $historyEndYear = Village::floodHistoryEndYear($selectedFloodHistory['years'] ?? []);

        $publishedModel = $this->mapCache->getPublishedModel();

        $floodedVillagesCount = $allVillages->filter(function (Village $v) use ($liveYearsByVillage) {
            $hist = $v->combinedFloodHistory($liveYearsByVillage[$v->id] ?? []);

            return count($hist['years'] ?? []) > 0;
        })->count();

        $highRiskVillagesCount = $allVillages->filter(
            fn (Village $v) => strtolower((string) $v->susceptibility_level) === 'tinggi'
        )->count();

        $kabupatenSummary = [
            'districts_count' => $districts->count(),
            'villages_count' => $allVillages->count(),
            'flooded_villages_count' => $floodedVillagesCount,
            'high_risk_villages_count' => $highRiskVillagesCount,
            'active_reports_count' => FloodReport::activeOnMap()->count(),
            'active_posts_count' => $allActivePosts->count(),
            'latest_weather' => (! empty($realtimeForecast['is_live']) ? $weatherMeta : null)
                ?? ($weatherMeta ?? (collect($districtWeatherMap)->first(fn ($w) => ! empty($w)) ?: null)),
        ];

        $rasterBounds = SpatialVillageService::rasterBounds();
        $villageIdByAdm4 = $allVillages->pluck('id', 'code_adm4')->all();
        $nearbyBorderVillages = ($selectedVillage && $isFromGps && $gpsLat !== null && $gpsLng !== null)
            ? $this->spatial->nearbyBorderVillages($gpsLat, $gpsLng, $selectedVillage->id, 200.0, 3)
            : [];

        return view('public.map', [
            'districts' => $districts,
            'villages' => $villages,
            'villageIdByAdm4' => $villageIdByAdm4,
            'selectedVillage' => $selectedVillage,
            'nearbyBorderVillages' => $nearbyBorderVillages,
            'kabupatenSummary' => $kabupatenSummary,
            'selectedFloodHistory' => $selectedFloodHistory,
            'historyEndYear' => $historyEndYear,
            'isManualVillageSelection' => $isManualVillageSelection,
            'isUserDomisili' => $isUserDomisili,
            'userDomisiliVillage' => $userDomisiliVillage,
            'isFromGps' => $isFromGps,
            'isReset' => $isReset,
            'gpsLat' => $gpsLat,
            'gpsLng' => $gpsLng,
            'verifiedReportsCount' => $verifiedReportsCount,
            'systemAlert' => $systemAlert,
            'evacuationGuidance' => $evacuationGuidance,
            'upstreamHeavySummary' => $upstreamHeavySummary,
            'weatherMeta' => $weatherMeta,
            'realtimeForecast' => $realtimeForecast,
            'weatherReferenceVillageId' => $weatherReferenceVillage?->id,
            'kalbarNowcast' => $kalbarNowcast,
            'coastalTide' => $coastalTide,
            'bwskHydrology' => $bwskHydrology,
            'lstmForecast' => $lstmForecast,
            'selectedVillageDepth' => $selectedVillageDepth,
            'selectedVillageExposure' => $selectedVillageExposure,
            'activePosts' => $activePosts,
            'nearestPosts' => $nearestPosts,
            'nearestWaterPost' => $nearestWaterPost,
            'publishedModel' => $publishedModel,
            'rasterBounds' => $rasterBounds,
        ]);
    }

    /**
     * Endpoint peta publik — menyembunyikan PII pelapor & membulatkan koordinat laporan (UU PDP 27/2022).
     */
    public function mapData(Request $request): JsonResponse
    {
        $villageId = max(0, $request->integer('village_id'));
        $ver = $this->mapCache->cacheVersion();

        $payload = Cache::remember("public_map_data_v{$ver}", 60, function (): array {
            $allDistricts = $this->mapCache->getDistrictsWithVillages();
            $villageCollection = $allDistricts->flatMap(function (District $d) {
                return $d->villages->each(fn (Village $v) => $v->setRelation('district', $d));
            });

            $districtWeather = $this->bmkg->resolveCurrentDistrictWeatherMap();
            $villageWeather = $this->mapCache->getLatestWeatherByVillage();
            $liveYearsByVillage = $this->mapCache->getVerifiedFloodYearsByVillage();
            $upstreamHeavySummary = $this->mapCache->resolveUpstreamHeavySummary($allDistricts, $districtWeather);
            $coastalTide = $this->bigTide->getCurrentSummary();
            $bwskHydrology = $this->bwsk->publicPayload();

            $activeReports = FloodReport::with('village.district')
                ->activeOnMap()
                ->latest('verified_at')
                ->get();

            $reportsByVillage = $activeReports->groupBy('village_id');

            $villages = $villageCollection->values()->map(function (Village $v) use ($villageWeather, $districtWeather, $upstreamHeavySummary, $reportsByVillage, $coastalTide, $liveYearsByVillage) {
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

                $hist = $v->combinedFloodHistory($liveYearsByVillage[$v->id] ?? []);

                return [
                    'id' => $v->id,
                    'code_adm4' => $v->code_adm4,
                    'name' => $v->name,
                    'district' => $v->district?->name,
                    'is_coastal' => $v->is_coastal,
                    'elevasi_m' => $v->elevasi_m,
                    'jarak_sungai_m' => $v->jarak_sungai_m,
                    'susceptibility_score' => $v->susceptibility_score,
                    'high_risk_area_pct' => $v->high_risk_area_pct,
                    'susceptibility_level' => $v->susceptibility_level, // null = Belum dianalisis
                    'bpbd_flood_years_count' => $hist['count'],
                    'bpbd_flood_years' => $hist['years'],
                    'flood_history_live_years' => $hist['live_years'],
                    'flood_history_latest_year' => $hist['latest_year'],
                    'flood_history_category' => $hist['category_label'],
                    'flood_history_source' => $hist['source_label'],
                    'bpbd_flood_types' => $v->bpbd_flood_types,
                    'official_alert_status' => $v->official_alert_status,
                    'road_access_status' => $v->road_access_status ?: Village::ROAD_ACCESS_LANCAR,
                    'road_access_label' => $v->roadAccessLabel(),
                    'road_access_note' => $v->road_access_note,
                    'system_alert' => $sysAlert,
                    'weather' => $wArr ? [
                        'condition' => $wArr['weather_condition'],
                        'rainfall_mm' => $wArr['rainfall_mm'],
                        'forecast_time' => $wArr['forecast_time'],
                        'forecast_time_wib' => $wArr['forecast_time_wib'] ?? null,
                        'source' => $wArr['source'],
                        'fetched_at' => $wArr['fetched_at'],
                        'fetched_at_wib' => $wArr['fetched_at_wib'] ?? null,
                        'is_stale' => $wArr['is_stale'] ?? false,
                    ] : null,
                    'latitude' => $v->latitude,
                    'longitude' => $v->longitude,
                ];
            })->all();

            $verifiedReports = $activeReports->map(fn (FloodReport $r) => [
                'id' => $r->id,
                'report_code' => $r->report_code,
                'village_id' => $r->village_id,
                'village_name' => $r->village?->name,
                'district_name' => $r->village?->district?->name,
                // Koordinat dibulatkan ~1.1 km untuk publik agar lokasi persis rumah pelapor tidak terungkap
                'latitude' => $this->spatial->roundForPublic((float) $r->latitude),
                'longitude' => $this->spatial->roundForPublic((float) $r->longitude),
                'water_level' => $r->water_level,
                'water_level_label' => $r->waterLevelLabel(),
                'verified_depth_cm' => $r->verified_depth_cm,
                'verified_depth_label' => $r->verifiedDepthLabel(),
                'photo_url' => $r->photo_path ? route('reports.photo', $r) : null,
                'verified_at' => $r->verified_at?->toIso8601String(),
            ])->values()->all();

            $evacuationPosts = EvacuationPost::with('village')
                ->where('status', '!=', 'nonaktif')
                ->get()
                ->map(fn (EvacuationPost $p) => [
                    'id' => $p->id,
                    'village_id' => $p->village_id,
                    'village_name' => $p->village?->name,
                    'name' => $p->name,
                    'is_official' => ! empty($p->source_note),
                    'post_category' => $p->post_category ?: 'Posko Desa / Kandidat OSM',
                    'access_mode' => $p->access_mode ?: 'Jalur darat',
                    'address' => $p->address,
                    'phone' => $p->phone,
                    'facilities' => is_array($p->facilities_json) ? $p->facilities_json : [],
                    'latitude' => $p->latitude,
                    'longitude' => $p->longitude,
                    'capacity' => $p->capacity,
                    'occupancy' => $p->occupancy,
                    'status' => $p->status,
                ])->values()->all();

            $districtSummaries = Cache::remember('public_map_district_centroids_v2', 300, function () {
                return District::with(['villages' => fn ($q) => $q->select(['id', 'district_id', 'name', 'latitude', 'longitude'])->orderBy('name')])
                    ->orderBy('name')
                    ->get()
                    ->map(function (District $d): ?array {
                        $firstVillage = $d->villages->first(fn (Village $v) => $v->latitude !== null && $v->longitude !== null);
                        $lat = $d->latitude !== null ? (float) $d->latitude : ($firstVillage?->latitude !== null ? (float) $firstVillage->latitude : null);
                        $lng = $d->longitude !== null ? (float) $d->longitude : ($firstVillage?->longitude !== null ? (float) $firstVillage->longitude : null);
                        if ($lat === null || $lng === null) {
                            return null;
                        }

                        return [
                            'id' => $d->id,
                            'name' => $d->name,
                            'capital_name' => $d->capital_name,
                            'villages_count' => $d->villages->count(),
                            'latitude' => $lat,
                            'longitude' => $lng,
                        ];
                    })
                    ->filter()
                    ->values()
                    ->all();
            });

            return [
                'districts' => $districtSummaries,
                'villages' => $villages,
                'verified_reports' => $verifiedReports,
                'evacuation_posts' => $evacuationPosts,
                'coastal_tide' => $coastalTide,
                'bwsk_pda' => $bwskHydrology,
            ];
        });

        if ($villageId > 0) {
            $payload['villages'] = array_values(array_filter(
                $payload['villages'],
                static fn (array $v): bool => (int) ($v['id'] ?? 0) === $villageId
            ));
            $payload['verified_reports'] = array_values(array_filter(
                $payload['verified_reports'],
                static fn (array $r): bool => (int) ($r['village_id'] ?? 0) === $villageId
            ));
            $payload['evacuation_posts'] = array_values(array_filter(
                $payload['evacuation_posts'],
                static fn (array $p): bool => (int) ($p['village_id'] ?? 0) === $villageId
            ));
        }

        return response()->json($payload);
    }

    /**
     * Auto-deteksi desa & kecamatan dari koordinat GPS berdasarkan poligon batas desa.
     */
    public function detectVillage(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'lat' => ['required', 'numeric'],
            'lng' => ['required', 'numeric'],
        ]);

        $lat = (float) $validated['lat'];
        $lng = (float) $validated['lng'];

        if (! $this->spatial->isWithinSambasBounds($lat, $lng)) {
            return response()->json([
                'found' => false,
                'message' => 'Koordinat berada di luar batas wilayah Kabupaten Sambas.',
            ], 422);
        }

        $village = $this->spatial->detectVillage($lat, $lng);
        if (! $village) {
            return response()->json([
                'found' => false,
                'message' => 'Titik berada di dalam kotak batas Sambas, tetapi tidak jatuh di poligon desa.',
            ], 404);
        }

        return response()->json([
            'found' => true,
            'village_id' => $village->id,
            'village_name' => $village->name,
            'district_id' => $village->district_id,
            'district_name' => $village->district?->name,
            'nearby_villages' => $this->spatial->nearbyBorderVillages($lat, $lng, $village->id, 200.0, 3),
        ]);
    }

    /**
     * Prakiraan cuaca real-time hari ini untuk 1 desa (BMKG per ADM4, cached 30 menit).
     */
    public function villageWeather(Village $village): JsonResponse
    {
        $forecast = $this->bmkg->getRealtimeVillageForecast($village);

        return response()->json([
            'village_id' => $village->id,
            'village_name' => $village->name,
            'is_live' => (bool) ($forecast['is_live'] ?? false),
            'provider' => $forecast['provider'] ?? null,
            'source' => $forecast['source'] ?? null,
            'fetched_at_wib' => $forecast['fetched_at_wib'] ?? null,
            'current' => $forecast['current'] ?? null,
            'today_slots' => $forecast['today_slots'] ?? [],
        ]);
    }

    /**
     * Halaman Publik: Info Posko & Evakuasi Kabupaten Sambas (100% dari basis data: Resmi Renkon BPBD + Kandidat).
     */
    public function poskoIndex(Request $request): View
    {
        $districts = $this->mapCache->getDistrictsWithVillages();

        $dbPosts = EvacuationPost::with(['village' => fn ($q) => $q->select(Village::LIST_COLUMNS)->with('district')])
            ->where('status', '!=', 'nonaktif')
            ->orderByRaw('CASE WHEN source_note IS NOT NULL THEN 0 ELSE 1 END')
            ->orderBy('name')
            ->get();

        $poskoList = $dbPosts->map(function (EvacuationPost $post): array {
            $category = $post->post_category ?: 'Posko Desa / Kandidat OSM';
            $catLower = strtolower($category);
            if (is_array($post->facilities_json) && $post->facilities_json !== []) {
                $facilities = array_values(array_filter(array_map('strval', $post->facilities_json)));
            } elseif (str_contains($catLower, 'komando')) {
                $facilities = ['Pusat Komando PDB', 'Radio VHF 145,100 MHz', 'Koordinasi Logistik'];
            } elseif (str_contains($catLower, 'dermaga')) {
                $facilities = ['Dermaga Evakuasi Air', 'Perahu Karet / Speedboat', 'Pos Pendukung'];
            } elseif (str_contains($catLower, 'pendamping')) {
                $facilities = ['Aula Pengungsian', 'Koordinasi Pemkab', 'Akses Darat'];
            } else {
                $facilities = ['Posko Evakuasi', 'MCK', 'Dapur Umum'];
            }

            $villageName = $post->village?->name ?? 'Sambas';
            $districtName = $post->village?->district?->name ?? 'Sambas';

            return [
                'id' => $post->id,
                'name' => $post->name,
                'post_category' => $category,
                'is_official' => ! empty($post->source_note),
                'district_name' => $districtName,
                'village_name' => $villageName,
                'address' => $post->address ?: "Desa {$villageName}, Kec. {$districtName}",
                'access_mode' => $post->access_mode ?: 'Jalur darat / sesuai kondisi genangan desa',
                'source_note' => $post->source_note ?: 'Data Posko Desa / Kandidat OSM',
                'distance' => $post->source_note ?: ($post->access_mode ?: 'Posko Resmi Terdaftar'),
                'capacity' => (int) ($post->capacity ?? 100),
                'occupancy' => (int) ($post->occupancy ?? 0),
                'status' => ucfirst((string) ($post->status ?: 'aktif')),
                'facilities' => $facilities,
                'phone' => $post->phone ?: '0821-4930-0028',
                'latitude' => (float) ($post->latitude ?? $post->village?->latitude ?? 1.3625),
                'longitude' => (float) ($post->longitude ?? $post->village?->longitude ?? 109.3042),
            ];
        })->values();

        $poskoDistricts = $poskoList->pluck('district_name')->filter()->unique()->sort()->values();

        return view('public.posko', [
            'districts' => $districts,
            'poskoList' => $poskoList,
            'poskoDistricts' => $poskoDistricts,
            'rasterBounds' => SpatialVillageService::rasterBounds(),
            'publishedModel' => $this->mapCache->getPublishedModel(),
        ]);
    }

    /**
     * Halaman Publik: Panduan Siaga & Keselamatan Banjir
     */
    public function panduanIndex(): View
    {
        return view('public.panduan');
    }

    /**
     * Endpoint Asisten Siaga BPBD (Gemini Grounded KRB 2024–2028, Renkon 2026–2028, Multi-Turn & Role-Aware Non-PII).
     */
    public function askAssistant(Request $request, BpbdKnowledgeAssistantService $assistant): JsonResponse
    {
        $validated = $request->validate([
            'question' => ['required', 'string', 'min:3', 'max:400'],
            'village_id' => ['nullable', 'integer', 'min:1'],
            'last_village_id' => ['nullable', 'integer', 'min:1'],
            'last_district_id' => ['nullable', 'integer', 'min:1'],
            'history' => ['nullable', 'array', 'max:6'],
            'history.*.role' => ['required_with:history', 'string', 'in:user,assistant'],
            'history.*.text' => ['required_with:history', 'string', 'min:1', 'max:400'],
        ]);

        $result = $assistant->ask(
            trim($validated['question']),
            isset($validated['village_id']) ? (int) $validated['village_id'] : null,
            $request->user(),
            $validated['history'] ?? [],
            isset($validated['last_village_id']) ? (int) $validated['last_village_id'] : null,
            isset($validated['last_district_id']) ? (int) $validated['last_district_id'] : null,
        );

        return response()->json($result);
    }

    private function haversineKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadiusKm = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 2 * $earthRadiusKm * asin(min(1.0, sqrt($a)));
    }
}
