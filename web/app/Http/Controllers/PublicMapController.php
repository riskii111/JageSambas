<?php

namespace App\Http\Controllers;

use App\Models\District;
use App\Models\EvacuationPost;
use App\Models\FloodReport;
use App\Models\SusceptibilityModel;
use App\Models\Village;
use App\Services\BigTideService;
use App\Services\BmkgWeatherService;
use App\Services\BpbdKnowledgeAssistantService;
use App\Services\BwskHydrologyService;
use App\Services\SpatialVillageService;
use Illuminate\Http\JsonResponse;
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
    ) {}

    public function index(Request $request): View
    {
        $districts = Cache::remember('public_map_districts_v3', 120, function () {
            return District::with(['villages' => fn ($q) => $q->select(Village::LIST_COLUMNS)->orderBy('name')])
                ->orderBy('name')
                ->get();
        });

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

        $selectedVillage = $request->filled('village_id')
            ? ($allVillages->firstWhere('id', $request->integer('village_id'))
                ?? Village::select(Village::LIST_COLUMNS)->with('district')->find($request->integer('village_id')))
            : ($villages->firstWhere('name', 'Tebas Kuala') ?? $villages->first());

        $districtWeatherMap = $this->bmkg->resolveCurrentDistrictWeatherMap();
        $weatherMeta = $selectedVillage ? ($districtWeatherMap[$selectedVillage->district_id] ?? null) : null;

        if ($selectedVillage) {
            $wArr = $districtWeatherMap[$selectedVillage->district_id] ?? null;
            $selectedVillage->setRelation('latestWeather', $wArr ? new \App\Models\WeatherObservation($wArr) : null);
        }

        $upstreamHeavySummary = $this->resolveUpstreamHeavySummary($districts, $districtWeatherMap);
        $kalbarNowcast = $this->bmkg->fetchKalbarNowcast();
        $coastalTide = $this->bigTide->getCurrentSummary();
        $bwskHydrology = $this->bwsk->publicPayload();

        $verifiedReportsQuery = $selectedVillage
            ? FloodReport::where('village_id', $selectedVillage->id)
                ->where('status', FloodReport::STATUS_TERVERIFIKASI)
            : null;
        $verifiedReportsCount = $verifiedReportsQuery ? (clone $verifiedReportsQuery)->count() : 0;
        $maxWaterLevel = ($verifiedReportsQuery && $verifiedReportsCount > 0)
            ? (clone $verifiedReportsQuery)->latest('verified_at')->value('water_level')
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

        $activePosts = $selectedVillage
            ? EvacuationPost::where('village_id', $selectedVillage->id)->get()
            : collect();

        $publishedModel = Cache::remember('published_susceptibility_model_v1', 300, function () {
            return SusceptibilityModel::where('status', 'published')->latest('published_at')->first();
        });

        $rasterBounds = SpatialVillageService::rasterBounds();
        $villageIdByAdm4 = $allVillages->pluck('id', 'code_adm4')->all();

        return view('public.map', [
            'districts' => $districts,
            'villages' => $villages,
            'villageIdByAdm4' => $villageIdByAdm4,
            'selectedVillage' => $selectedVillage,
            'isManualVillageSelection' => $isManualVillageSelection,
            'isFromGps' => $isFromGps,
            'isReset' => $isReset,
            'gpsLat' => $gpsLat,
            'gpsLng' => $gpsLng,
            'verifiedReportsCount' => $verifiedReportsCount,
            'systemAlert' => $systemAlert,
            'evacuationGuidance' => $evacuationGuidance,
            'upstreamHeavySummary' => $upstreamHeavySummary,
            'weatherMeta' => $weatherMeta,
            'kalbarNowcast' => $kalbarNowcast,
            'coastalTide' => $coastalTide,
            'bwskHydrology' => $bwskHydrology,
            'activePosts' => $activePosts,
            'publishedModel' => $publishedModel,
            'rasterBounds' => $rasterBounds,
        ]);
    }

    /**
     * Endpoint peta publik — menyembunyikan PII pelapor & membulatkan koordinat laporan (UU PDP 27/2022).
     */
    public function mapData(Request $request): JsonResponse
    {
        $villageId = $request->integer('village_id');

        $villageCollection = Cache::remember("public_map_villages_v4_{$villageId}", 60, function () use ($villageId) {
            return Village::select(Village::LIST_COLUMNS)
                ->with('district')
                ->withCount(['floodReports as verified_reports_count' => fn ($q) => $q->where('status', FloodReport::STATUS_TERVERIFIKASI)])
                ->when($villageId, fn ($q) => $q->where('id', $villageId))
                ->get();
        });

        $districtWeather = $this->bmkg->resolveCurrentDistrictWeatherMap();

        $allDistricts = District::select(['id', 'name'])->get();
        $upstreamHeavySummary = $this->resolveUpstreamHeavySummary($allDistricts, $districtWeather);
        $coastalTide = $this->bigTide->getCurrentSummary();
        $bwskHydrology = $this->bwsk->publicPayload();

        $villages = $villageCollection->map(function (Village $v) use ($districtWeather, $upstreamHeavySummary, $coastalTide) {
                $wArr = $districtWeather[$v->district_id] ?? null;
                $weather = $wArr ? (object) $wArr : null;
                $sysAlert = Village::evaluateAlertMatrix(
                    $v,
                    $weather,
                    (int) $v->verified_reports_count,
                    $upstreamHeavySummary,
                    null,
                    $v->is_coastal ? $coastalTide : null
                );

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
                    'bpbd_flood_years_count' => (int) ($v->bpbd_flood_years_count ?? 0),
                    'bpbd_flood_years' => $v->bpbd_flood_years_json ?? [],
                    'bpbd_flood_types' => $v->bpbd_flood_types,
                    'official_alert_status' => $v->official_alert_status,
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
            });

        $verifiedReports = FloodReport::with('village.district')
            ->where('status', FloodReport::STATUS_TERVERIFIKASI)
            ->when($villageId, fn ($q) => $q->where('village_id', $villageId))
            ->latest('verified_at')
            ->get()
            ->map(fn (FloodReport $r) => [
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
                'photo_url' => $r->photo_path ? route('reports.photo', $r) : null,
                'verified_at' => $r->verified_at?->toIso8601String(),
            ]);

        $evacuationPosts = EvacuationPost::with('village')
            ->when($villageId, fn ($q) => $q->where('village_id', $villageId))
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
                'latitude' => $p->latitude,
                'longitude' => $p->longitude,
                'capacity' => $p->capacity,
                'occupancy' => $p->occupancy,
                'status' => $p->status,
            ]);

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

        return response()->json([
            'districts' => $districtSummaries,
            'villages' => $villages,
            'verified_reports' => $verifiedReports,
            'evacuation_posts' => $evacuationPosts,
            'coastal_tide' => $coastalTide,
            'bwsk_pda' => $bwskHydrology,
        ]);
    }

    private function resolveUpstreamHeavySummary(iterable $districts, array $districtWeatherMap): ?string
    {
        $heavyUpstream = [];
        foreach ($districts as $d) {
            if (! in_array(strtolower((string) $d->name), Village::UPSTREAM_DAS_DISTRICTS, true)) {
                continue;
            }
            $w = $districtWeatherMap[$d->id] ?? null;
            if (! $w) {
                continue;
            }
            $rain = (float) ($w['rainfall_mm'] ?? 0.0);
            $cond = strtolower((string) ($w['weather_condition'] ?? ''));
            if ($rain >= 50.0 || str_contains($cond, 'lebat') || str_contains($cond, 'petir')) {
                $heavyUpstream[] = "Kec. {$d->name} ({$rain} mm)";
            }
        }

        return empty($heavyUpstream) ? null : implode(', ', $heavyUpstream);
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
        ]);
    }

    /**
     * Halaman Publik: Info Posko & Evakuasi Kabupaten Sambas (100% data database: Resmi Renkon BPBD + Kandidat)
     */
    public function poskoIndex(Request $request): View
    {
        $districts = District::with(['villages' => fn ($q) => $q->select(Village::LIST_COLUMNS)->orderBy('name')])
            ->orderBy('name')
            ->get();

        $dbPosts = EvacuationPost::with(['village' => fn ($q) => $q->select(Village::LIST_COLUMNS)->with('district')])
            ->orderByRaw('CASE WHEN source_note IS NOT NULL THEN 0 ELSE 1 END')
            ->orderBy('id')
            ->get();

        $poskoList = $dbPosts->map(function (EvacuationPost $dbPost): array {
            $category = $dbPost->post_category ?: 'Posko Desa / Kandidat OSM';
            $catLower = strtolower($category);
            if (str_contains($catLower, 'komando')) {
                $facilities = ['Pusat Komando PDB', 'Radio VHF 145,100 MHz', 'Koordinasi Logistik'];
            } elseif (str_contains($catLower, 'dermaga')) {
                $facilities = ['Dermaga Evakuasi Air', 'Perahu Karet / Speedboat', 'Pos Pendukung'];
            } elseif (str_contains($catLower, 'pendamping')) {
                $facilities = ['Aula Pengungsian', 'Koordinasi Pemkab', 'Akses Darat'];
            } else {
                $facilities = ['Titik Evakuasi', 'Koordinasi Desa/BPBD', 'Dukungan Logistik'];
            }

            $villageName = $dbPost->village?->name ?? 'Sambas';
            $districtName = $dbPost->village?->district?->name ?? 'Sambas';

            return [
                'id' => $dbPost->id,
                'name' => $dbPost->name,
                'post_category' => $category,
                'is_official' => ! empty($dbPost->source_note),
                'district_name' => $districtName,
                'village_name' => $villageName,
                'address' => "Desa {$villageName}, Kec. {$districtName}",
                'access_mode' => $dbPost->access_mode ?: 'Jalur darat / sesuai kondisi genangan desa',
                'source_note' => $dbPost->source_note ?: 'Data Posko Desa / Kandidat OSM',
                'capacity' => $dbPost->capacity ?? 100,
                'occupancy' => $dbPost->occupancy ?? 0,
                'status' => ucfirst($dbPost->status ?? 'aktif'),
                'facilities' => $facilities,
                'phone' => '0821-4930-0028',
                'latitude' => $dbPost->latitude ?? 1.3625,
                'longitude' => $dbPost->longitude ?? 109.3042,
            ];
        })->values();

        $poskoDistricts = $poskoList->pluck('district_name')->unique()->sort()->values();

        return view('public.posko', [
            'districts' => $districts,
            'poskoList' => $poskoList,
            'poskoDistricts' => $poskoDistricts,
            'rasterBounds' => SpatialVillageService::rasterBounds(),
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
     * Endpoint Asisten Siaga BPBD (Gemini Grounded KRB 2024–2028, Renkon 2026–2028, & Data Live Non-PII).
     */
    public function askAssistant(Request $request, BpbdKnowledgeAssistantService $assistant): JsonResponse
    {
        $validated = $request->validate([
            'question' => ['required', 'string', 'min:3', 'max:400'],
            'village_id' => ['nullable', 'integer', 'exists:villages,id'],
        ]);

        $result = $assistant->ask(
            trim($validated['question']),
            isset($validated['village_id']) ? (int) $validated['village_id'] : null
        );

        return response()->json($result);
    }
}
