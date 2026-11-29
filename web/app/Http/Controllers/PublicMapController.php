<?php

namespace App\Http\Controllers;

use App\Models\District;
use App\Models\EvacuationPost;
use App\Models\FloodReport;
use App\Models\SusceptibilityModel;
use App\Models\Village;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicMapController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        // Pengalihan otomatis: Operator Desa dan Admin BPBD diarahkan langsung ke dashboard kerja masing-masing
        if (auth()->check() && ! $request->has('public_view')) {
            if (auth()->user()->isOperatorDesa()) {
                return redirect()->route('desa.dashboard');
            }
            if (auth()->user()->isAdminBpbd()) {
                return redirect()->route('bpbd.dashboard');
            }
        }
        $districts = District::with(['villages' => fn ($q) => $q->orderBy('name')])
            ->orderBy('name')
            ->get();

        $villages = Village::with('district')
            ->when($request->filled('district_id'), fn ($q) => $q->where('district_id', $request->integer('district_id')))
            ->orderBy('name')
            ->get();

        $selectedVillage = $request->filled('village_id')
            ? Village::with('district')->find($request->integer('village_id'))
            : $villages->first();

        $verifiedReportsCount = $selectedVillage
            ? FloodReport::where('village_id', $selectedVillage->id)
                ->where('status', FloodReport::STATUS_TERVERIFIKASI)
                ->count()
            : 0;

        $activePosts = $selectedVillage
            ? EvacuationPost::where('village_id', $selectedVillage->id)->get()
            : collect();

        $publishedModel = SusceptibilityModel::where('status', 'published')->latest('published_at')->first();

        return view('public.map', [
            'districts' => $districts,
            'villages' => $villages,
            'selectedVillage' => $selectedVillage,
            'verifiedReportsCount' => $verifiedReportsCount,
            'activePosts' => $activePosts,
            'publishedModel' => $publishedModel,
        ]);
    }

    /**
     * Endpoint peta publik — tidak pernah mengembalikan identitas pribadi pelapor.
     */
    public function mapData(Request $request): JsonResponse
    {
        $villageId = $request->integer('village_id');

        $villages = Village::with('district')
            ->when($villageId, fn ($q) => $q->where('id', $villageId))
            ->get()
            ->map(fn (Village $v) => [
                'id' => $v->id,
                'name' => $v->name,
                'district' => $v->district?->name,
                'is_coastal' => $v->is_coastal,
                'susceptibility_level' => $v->susceptibility_level,
                'official_alert_status' => $v->official_alert_status,
                'weather_summary' => $v->weather_summary ?? 'Informasi belum tersedia',
                'tide_summary' => $v->is_coastal ? ($v->tide_summary ?? 'Informasi belum tersedia') : 'Tidak relevan (wilayah daratan)',
                'weather_fetched_at' => $v->weather_fetched_at?->toIso8601String(),
                'latitude' => $v->latitude,
                'longitude' => $v->longitude,
            ]);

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
                'latitude' => $r->latitude,
                'longitude' => $r->longitude,
                'water_level' => $r->water_level,
                'water_level_label' => $r->waterLevelLabel(),
                'description' => $r->description,
                'photo_url' => $r->photo_path ? asset('storage/' . $r->photo_path) : null,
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
                'route_geojson' => $p->route_geojson,
            ]);

        return response()->json([
            'villages' => $villages,
            'verified_reports' => $verifiedReports,
            'evacuation_posts' => $evacuationPosts,
        ]);
    }

    /**
     * Halaman Publik: Info Posko & Evakuasi Kabupaten Sambas
     */
    public function poskoIndex(Request $request): View
    {
        $districts = District::with(['villages' => fn ($q) => $q->orderBy('name')])->orderBy('name')->get();

        // Data posko dari database
        $dbPosts = EvacuationPost::with('village.district')->get();

        // Posko Evakuasi Realistis Kabupaten Sambas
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

        // Tambahkan posko yang ada di database jika belum tercantum
        foreach ($dbPosts as $dbPost) {
            if (!$poskoList->contains('name', $dbPost->name)) {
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
                    'phone' => '112',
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
}
