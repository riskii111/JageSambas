<?php

namespace App\Http\Controllers;

use App\Models\District;
use App\Models\EvacuationPost;
use App\Models\FloodReport;
use App\Models\SusceptibilityModel;
use App\Models\Village;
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

        $selectedVillageId = $selectedVillage?->id ?? 0;
        $verifiedReportsCount = $selectedVillage
            ? Cache::remember("village_verified_cnt_{$selectedVillageId}", 20, fn () => FloodReport::where('village_id', $selectedVillageId)
                ->where('status', FloodReport::STATUS_TERVERIFIKASI)
                ->count())
            : 0;

        $systemAlert = $selectedVillage
            ? $selectedVillage->computedSystemAlert($verifiedReportsCount)
            : null;

        $activePosts = $selectedVillage
            ? Cache::remember("village_posts_{$selectedVillageId}", 30, fn () => EvacuationPost::where('village_id', $selectedVillageId)->get())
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

        $villages = $villageCollection->map(function (Village $v) use ($districtWeather) {
                $wArr = $districtWeather[$v->district_id] ?? null;
                $weather = $wArr ? (object) $wArr : null;
                $sysAlert = $this->fastSystemAlert($v, $weather, (int) $v->verified_reports_count);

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

        $verifiedReports = Cache::remember("public_map_reports_v2_{$villageId}", 20, function () use ($villageId) {
            return FloodReport::with(['village' => fn ($q) => $q->select(Village::LIST_COLUMNS)->with('district')])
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
                    'latitude' => $this->spatial->roundForPublic((float) $r->latitude),
                    'longitude' => $this->spatial->roundForPublic((float) $r->longitude),
                    'water_level' => $r->water_level,
                    'water_level_label' => $r->waterLevelLabel(),
                    'photo_url' => $r->photo_path ? route('reports.photo', $r) : null,
                    'verified_at' => $r->verified_at?->toIso8601String(),
                ]);
        });

        $evacuationPosts = Cache::remember("public_map_posts_v2_{$villageId}", 30, function () use ($villageId) {
            return EvacuationPost::with(['village' => fn ($q) => $q->select(Village::LIST_COLUMNS)])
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
        });

        return response()->json([
            'villages' => $villages,
            'verified_reports' => $verifiedReports,
            'evacuation_posts' => $evacuationPosts,
        ]);
    }

    private function fastSystemAlert(Village $v, mixed $weather, int $verifiedCount): array
    {
        if ($verifiedCount > 0) {
            return [
                'code' => 'kejadian_terlaporkan',
                'label' => 'Kejadian Terlaporkan',
                'reason' => "{$verifiedCount} laporan kejadian terverifikasi aktif di desa ini.",
            ];
        }

        if ($v->susceptibility_level === null || $weather === null) {
            return [
                'code' => 'belum_tersedia',
                'label' => 'Informasi Belum Tersedia',
                'reason' => 'Data kerawanan model atau observasi cuaca BMKG belum tersedia/diperbarui.',
            ];
        }

        $rain = (float) $weather->rainfall_mm;
        $cond = strtolower((string) $weather->weather_condition);
        $isHeavyRain = $rain >= 15.0 || str_contains($cond, 'lebat') || str_contains($cond, 'petir');
        $isModerateRain = $rain >= 5.0 || str_contains($cond, 'sedang');

        if (($v->susceptibility_level === 'tinggi' && $isModerateRain) || ($v->susceptibility_level === 'sedang' && $isHeavyRain)) {
            return [
                'code' => 'waspada',
                'label' => 'Waspada (Indikator Sistem)',
                'reason' => "Kombinasi kerawanan {$v->susceptibility_level} dengan prakiraan {$weather->weather_condition} ({$rain} mm).",
            ];
        }

        return [
            'code' => 'normal_indikator',
            'label' => 'Normal Berdasarkan Indikator Tersedia',
            'reason' => 'Belum terdeteksi peningkatan indikator kewaspadaan (bukan jaminan bebas banjir).',
        ];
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
}
