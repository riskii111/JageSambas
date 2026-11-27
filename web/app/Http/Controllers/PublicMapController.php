<?php

namespace App\Http\Controllers;

use App\Models\District;
use App\Models\EvacuationPost;
use App\Models\FloodReport;
use App\Models\SusceptibilityModel;
use App\Models\Village;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicMapController extends Controller
{
    public function index(Request $request): View
    {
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
}
