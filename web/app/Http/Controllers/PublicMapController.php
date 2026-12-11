<?php

namespace App\Http\Controllers;

use App\Models\District;
use App\Models\EvacuationPost;
use App\Models\FloodReport;
use App\Models\Village;
use App\Models\WeatherObservation;
use App\Services\MapCacheService;
use App\Services\SpatialVillageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicMapController extends Controller
{
    public function __construct(
        private readonly SpatialVillageService $spatial,
        private readonly MapCacheService $mapCache,
    ) {}

    public function index(Request $request): View
    {
        $districts = $this->mapCache->getDistrictsWithVillages();

        $allVillages = $districts->flatMap(function (District $d) {
            return $d->villages->each(fn (Village $v) => $v->setRelation('district', $d));
        })->sortBy('name')->values();

        $villages = $request->filled('district_id')
            ? $allVillages->where('district_id', $request->integer('district_id'))->values()
            : $allVillages;

        $selectedVillage = $request->filled('village_id')
            ? ($allVillages->firstWhere('id', $request->integer('village_id'))
                ?? Village::select(Village::LIST_COLUMNS)->with('district')->find($request->integer('village_id')))
            : ($villages->firstWhere('name', 'Tebas Kuala') ?? $villages->first());

        $districtWeatherMap = $this->mapCache->getLatestWeatherByDistrict();
        $villageWeatherMap = $this->mapCache->getLatestWeatherByVillage();

        if ($selectedVillage) {
            $wArr = $villageWeatherMap[$selectedVillage->id] ?? ($districtWeatherMap[$selectedVillage->district_id] ?? null);
            $selectedVillage->setRelation('latestWeather', $wArr ? new WeatherObservation($wArr) : null);
        }

        $upstreamHeavySummary = $this->mapCache->resolveUpstreamHeavySummary($districts, $districtWeatherMap);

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
            ? $selectedVillage->computedSystemAlert($verifiedReportsCount, $upstreamHeavySummary, $maxWaterLevel)
            : null;

        $evacuationGuidance = $selectedVillage
            ? $selectedVillage->evacuationGuidance($systemAlert['ampd_level'] ?? 'normal')
            : null;

        $activePosts = $selectedVillage
            ? EvacuationPost::where('village_id', $selectedVillage->id)
                ->where('status', '!=', 'nonaktif')
                ->get()
            : collect();

        $publishedModel = $this->mapCache->getPublishedModel();

        $metaPath = public_path('data/model_metadata_seed.json');
        $metaJson = is_file($metaPath) ? (json_decode((string) file_get_contents($metaPath), true) ?: []) : [];
        $rasterBounds = $metaJson['raster_bounds'] ?? [
            [108.90309, 2.08087],
            [109.75031, 2.08087],
            [109.75031, 0.96402],
            [108.90309, 0.96402],
        ];

        return view('public.map', [
            'districts' => $districts,
            'villages' => $villages,
            'selectedVillage' => $selectedVillage,
            'verifiedReportsCount' => $verifiedReportsCount,
            'systemAlert' => $systemAlert,
            'evacuationGuidance' => $evacuationGuidance,
            'upstreamHeavySummary' => $upstreamHeavySummary,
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

        $allDistricts = $this->mapCache->getDistrictsWithVillages();
        $villageCollection = $allDistricts->flatMap(function (District $d) {
            return $d->villages->each(fn (Village $v) => $v->setRelation('district', $d));
        });

        if ($villageId > 0) {
            $villageCollection = $villageCollection->where('id', $villageId);
        }

        $districtWeather = $this->mapCache->getLatestWeatherByDistrict();
        $villageWeather = $this->mapCache->getLatestWeatherByVillage();
        $upstreamHeavySummary = $this->mapCache->resolveUpstreamHeavySummary($allDistricts, $districtWeather);

        $activeReports = FloodReport::with('village.district')
            ->activeOnMap()
            ->when($villageId > 0, fn ($q) => $q->where('village_id', $villageId))
            ->latest('verified_at')
            ->get();

        $reportsByVillage = $activeReports->groupBy('village_id');

        $villages = $villageCollection->values()->map(function (Village $v) use ($villageWeather, $districtWeather, $upstreamHeavySummary, $reportsByVillage) {
            $wArr = $villageWeather[$v->id] ?? ($districtWeather[$v->district_id] ?? null);
            $weather = $wArr ? (object) $wArr : null;

            $villageReports = $reportsByVillage->get($v->id, collect());
            $activeCount = $villageReports->count();
            $maxWaterLevel = $activeCount > 0
                ? FloodReport::maxWaterLevel($villageReports->pluck('water_level'))
                : null;

            $sysAlert = Village::evaluateAlertMatrix($v, $weather, $activeCount, $upstreamHeavySummary, $maxWaterLevel);

            return [
                'id' => $v->id,
                'name' => $v->name,
                'district' => $v->district?->name,
                'is_coastal' => $v->is_coastal,
                'elevasi_m' => $v->elevasi_m,
                'jarak_sungai_m' => $v->jarak_sungai_m,
                'susceptibility_score' => $v->susceptibility_score,
                'high_risk_area_pct' => $v->high_risk_area_pct,
                'susceptibility_level' => $v->susceptibility_level, // null = Belum dianalisis
                'official_alert_status' => $v->official_alert_status,
                'system_alert' => $sysAlert,
                'weather' => $wArr ? [
                    'condition' => $wArr['weather_condition'],
                    'rainfall_mm' => $wArr['rainfall_mm'],
                    'forecast_time' => $wArr['forecast_time'],
                    'source' => $wArr['source'],
                    'fetched_at' => $wArr['fetched_at'],
                ] : null,
                'latitude' => $v->latitude,
                'longitude' => $v->longitude,
            ];
        });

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
            'photo_url' => $r->photo_path ? route('reports.photo', $r) : null,
            'verified_at' => $r->verified_at?->toIso8601String(),
        ])->values();

        $evacuationPosts = EvacuationPost::with('village')
            ->when($villageId > 0, fn ($q) => $q->where('village_id', $villageId))
            ->where('status', '!=', 'nonaktif')
            ->get()
            ->map(fn (EvacuationPost $p) => [
                'id' => $p->id,
                'village_id' => $p->village_id,
                'village_name' => $p->village?->name,
                'name' => $p->name,
                'address' => $p->address,
                'phone' => $p->phone,
                'facilities' => is_array($p->facilities_json) ? $p->facilities_json : [],
                'latitude' => $p->latitude,
                'longitude' => $p->longitude,
                'capacity' => $p->capacity,
                'occupancy' => $p->occupancy,
                'status' => $p->status,
            ]);

        return response()->json([
            'villages' => $villages,
            'verified_reports' => $verifiedReports,
            'evacuation_posts' => $evacuationPosts,
        ]);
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
     * Halaman Publik: Info Posko & Evakuasi Kabupaten Sambas (100% dari basis data).
     */
    public function poskoIndex(Request $request): View
    {
        $districts = $this->mapCache->getDistrictsWithVillages();

        $poskoList = EvacuationPost::with(['village' => fn ($q) => $q->select(Village::LIST_COLUMNS)->with('district')])
            ->where('status', '!=', 'nonaktif')
            ->orderBy('name')
            ->get()
            ->map(function (EvacuationPost $post): array {
                $villageName = $post->village?->name ?? 'Sambas';
                $districtName = $post->village?->district?->name ?? 'Sambas';
                $facilities = is_array($post->facilities_json) && $post->facilities_json !== []
                    ? array_values(array_filter(array_map('strval', $post->facilities_json)))
                    : ['Posko Evakuasi', 'MCK', 'Dapur Umum'];

                return [
                    'id' => $post->id,
                    'name' => $post->name,
                    'district_name' => $districtName,
                    'village_name' => $villageName,
                    'address' => $post->address ?: "Desa {$villageName}, Kec. {$districtName}",
                    'distance' => $post->source_note ?: ($post->access_mode ?: 'Posko Resmi Terdaftar'),
                    'capacity' => (int) ($post->capacity ?? 100),
                    'occupancy' => (int) ($post->occupancy ?? 0),
                    'status' => ucfirst((string) ($post->status ?: 'aktif')),
                    'facilities' => $facilities,
                    'phone' => $post->phone ?: '0821-4930-0028',
                    'latitude' => (float) ($post->latitude ?? $post->village?->latitude ?? 1.3625),
                    'longitude' => (float) ($post->longitude ?? $post->village?->longitude ?? 109.3042),
                ];
            });

        return view('public.posko', [
            'districts' => $districts,
            'poskoList' => $poskoList,
        ]);
    }

    /**
     * Halaman Publik: Panduan Siaga & Keselamatan Banjir
     */
    public function panduanIndex(): View
    {
        return view('public.panduan');
    }
}
