<?php

namespace App\Http\Controllers;

use App\Models\District;
use App\Models\EvacuationPost;
use App\Models\FloodReport;
use App\Models\SusceptibilityModel;
use App\Models\Village;
use App\Services\BpbdKnowledgeAssistantService;
use App\Services\SpatialVillageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class PublicMapController extends Controller
{
    public function __construct(private readonly SpatialVillageService $spatial) {}

    public function index(Request $request): View
    {
        $districts = Cache::remember('public_map_districts_v1', 120, function () {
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

        $selectedVillage = $request->filled('village_id')
            ? ($allVillages->firstWhere('id', $request->integer('village_id'))
                ?? Village::select(Village::LIST_COLUMNS)->with('district')->find($request->integer('village_id')))
            : ($villages->firstWhere('name', 'Tebas Kuala') ?? $villages->first());

        $districtWeatherMap = Cache::remember('district_latest_weather_map_v3', 120, function () {
            $rows = \App\Models\WeatherObservation::join('villages', 'villages.id', '=', 'weather_observations.village_id')
                ->select([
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
                ])
                ->orderByDesc('weather_observations.forecast_time')
                ->get();
            $map = [];
            foreach ($rows as $w) {
                $did = $w->district_id;
                if ($did && ! isset($map[$did])) {
                    $map[$did] = [
                        'weather_condition' => $w->weather_condition,
                        'rainfall_mm' => $w->rainfall_mm,
                        'forecast_time' => $w->forecast_time?->toIso8601String(),
                        'source' => $w->source,
                        'fetched_at' => $w->fetched_at?->toIso8601String(),
                    ];
                }
            }
            return $map;
        });

        if ($selectedVillage) {
            $wArr = $districtWeatherMap[$selectedVillage->district_id] ?? null;
            $selectedVillage->setRelation('latestWeather', $wArr ? new \App\Models\WeatherObservation($wArr) : null);
        }

        $upstreamHeavySummary = $this->resolveUpstreamHeavySummary($districts, $districtWeatherMap);

        $verifiedReportsQuery = $selectedVillage
            ? FloodReport::where('village_id', $selectedVillage->id)
                ->where('status', FloodReport::STATUS_TERVERIFIKASI)
            : null;
        $verifiedReportsCount = $verifiedReportsQuery ? (clone $verifiedReportsQuery)->count() : 0;
        $maxWaterLevel = ($verifiedReportsQuery && $verifiedReportsCount > 0)
            ? (clone $verifiedReportsQuery)->latest('verified_at')->value('water_level')
            : null;

        $systemAlert = $selectedVillage
            ? $selectedVillage->computedSystemAlert($verifiedReportsCount, $upstreamHeavySummary, $maxWaterLevel)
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

        $villageCollection = Cache::remember("public_map_villages_v2_{$villageId}", 60, function () use ($villageId) {
            return Village::select(Village::LIST_COLUMNS)
                ->with('district')
                ->withCount(['floodReports as verified_reports_count' => fn ($q) => $q->where('status', FloodReport::STATUS_TERVERIFIKASI)])
                ->when($villageId, fn ($q) => $q->where('id', $villageId))
                ->get();
        });

        $districtWeather = Cache::remember('district_latest_weather_map_v3', 120, function () {
            $rows = \App\Models\WeatherObservation::join('villages', 'villages.id', '=', 'weather_observations.village_id')
                ->select([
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
                ])
                ->orderByDesc('weather_observations.forecast_time')
                ->get();
            $map = [];
            foreach ($rows as $w) {
                $did = $w->district_id;
                if ($did && ! isset($map[$did])) {
                    $map[$did] = [
                        'weather_condition' => $w->weather_condition,
                        'rainfall_mm' => $w->rainfall_mm,
                        'forecast_time' => $w->forecast_time?->toIso8601String(),
                        'source' => $w->source,
                        'fetched_at' => $w->fetched_at?->toIso8601String(),
                    ];
                }
            }
            return $map;
        });

        $allDistricts = District::select(['id', 'name'])->get();
        $upstreamHeavySummary = $this->resolveUpstreamHeavySummary($allDistricts, $districtWeather);

        $villages = $villageCollection->map(function (Village $v) use ($districtWeather, $upstreamHeavySummary) {
                $wArr = $districtWeather[$v->district_id] ?? null;
                $weather = $wArr ? (object) $wArr : null;
                $sysAlert = Village::evaluateAlertMatrix($v, $weather, (int) $v->verified_reports_count, $upstreamHeavySummary);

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
     * Halaman Publik: Info Posko & Evakuasi Kabupaten Sambas
     */
    public function poskoIndex(Request $request): View
    {
        $districts = District::with(['villages' => fn ($q) => $q->select(Village::LIST_COLUMNS)->orderBy('name')])
            ->orderBy('name')
            ->get();

        $dbPosts = EvacuationPost::with(['village' => fn ($q) => $q->select(Village::LIST_COLUMNS)->with('district')])->get();

        $poskoList = collect([
            [
                'id' => 101,
                'name' => 'Gedung Serbaguna Kantor Camat Sambas',
                'district_name' => 'Sambas',
                'village_name' => 'Dalam Kaum',
                'address' => 'Jl. Pembangunan No. 12, Sambas',
                'distance' => '0.4 km dari Pusat Kecamatan',
                'capacity' => 250,
                'occupancy' => 85,
                'status' => 'Buka',
                'facilities' => ['Dapur Umum', 'Pos Kesehatan', 'MCK', 'Listrik Genset', 'Tenda Logistik'],
                'phone' => '0562-392112',
                'latitude' => 1.3640,
                'longitude' => 109.3080,
            ],
            [
                'id' => 102,
                'name' => 'Aula Pertemuan Kantor Desa Dalam Kaum',
                'district_name' => 'Sambas',
                'village_name' => 'Dalam Kaum',
                'address' => 'Jl. Istana No. 04, Desa Dalam Kaum',
                'distance' => '0.8 km dari Dermaga Sambas',
                'capacity' => 150,
                'occupancy' => 30,
                'status' => 'Siaga',
                'facilities' => ['Dapur Umum', 'MCK', 'Ruang Ramah Anak', 'Tikar & Selimut'],
                'phone' => '0812-5678-9011',
                'latitude' => 1.3625,
                'longitude' => 109.3042,
            ],
            [
                'id' => 103,
                'name' => 'Gedung Serbaguna Tebas Kuala',
                'district_name' => 'Tebas',
                'village_name' => 'Tebas Kuala',
                'address' => 'Jl. Raya Tebas No. 45, Tebas Kuala',
                'distance' => '0.6 km dari Pasar Tebas',
                'capacity' => 200,
                'occupancy' => 45,
                'status' => 'Buka',
                'facilities' => ['Dapur Umum', 'Pos Kesehatan', 'MCK', 'Ambulans Siaga'],
                'phone' => '0562-371089',
                'latitude' => 1.2210,
                'longitude' => 109.1670,
            ],
            [
                'id' => 104,
                'name' => 'GOR Pemangkat Kota',
                'district_name' => 'Pemangkat',
                'village_name' => 'Pemangkat Kota',
                'address' => 'Jl. Sejahtera No. 88, Pemangkat Kota',
                'distance' => '1.2 km dari Pelabuhan Pemangkat',
                'capacity' => 300,
                'occupancy' => 110,
                'status' => 'Buka',
                'facilities' => ['Dapur Umum', 'Pos Kesehatan', 'MCK', 'Gudang Logistik BPBD'],
                'phone' => '0562-241012',
                'latitude' => 1.1790,
                'longitude' => 108.9750,
            ],
            [
                'id' => 105,
                'name' => 'Gedung Pertemuan Serbaguna Teluk Keramat',
                'district_name' => 'Teluk Keramat',
                'village_name' => 'Sekura',
                'address' => 'Jl. Raya Sekura No. 15, Teluk Keramat',
                'distance' => '0.5 km dari Kantor Camat Teluk Keramat',
                'capacity' => 180,
                'occupancy' => 20,
                'status' => 'Siaga',
                'facilities' => ['Dapur Umum', 'MCK', 'Pos Kesehatan', 'Air Bersih'],
                'phone' => '0852-4567-8901',
                'latitude' => 1.4850,
                'longitude' => 109.2150,
            ],
            [
                'id' => 106,
                'name' => 'Balai Pertemuan Warga Semparuk',
                'district_name' => 'Semparuk',
                'village_name' => 'Semparuk',
                'address' => 'Jl. Pendidikan No. 02, Semparuk',
                'distance' => '0.3 km dari Simpang Empat Semparuk',
                'capacity' => 140,
                'occupancy' => 0,
                'status' => 'Siaga',
                'facilities' => ['MCK', 'Listrik Genset', 'Pos Kesehatan'],
                'phone' => '0813-9876-5432',
                'latitude' => 1.2134,
                'longitude' => 109.0888,
            ],
        ]);

        foreach ($dbPosts as $dbPost) {
            if (! $poskoList->contains('name', $dbPost->name)) {
                $poskoList->prepend([
                    'id' => $dbPost->id,
                    'name' => $dbPost->name,
                    'district_name' => $dbPost->village?->district?->name ?? 'Sambas',
                    'village_name' => $dbPost->village?->name ?? 'Sambas',
                    'address' => 'Desa ' . ($dbPost->village?->name ?? 'Sambas'),
                    'distance' => 'Wilayah Evakuasi Desa',
                    'capacity' => $dbPost->capacity ?? 100,
                    'occupancy' => $dbPost->occupancy ?? 0,
                    'status' => ucfirst($dbPost->status ?? 'Siaga'),
                    'facilities' => ['Posko Evakuasi', 'MCK', 'Dapur Umum'],
                    'phone' => '0821-4930-0028',
                    'latitude' => $dbPost->latitude ?? 1.3625,
                    'longitude' => $dbPost->longitude ?? 109.3042,
                ]);
            }
        }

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
