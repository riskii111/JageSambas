<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\District;
use App\Models\EvacuationPost;
use App\Models\FloodReport;
use App\Models\SusceptibilityModel;
use App\Models\User;
use App\Models\Village;
use App\Services\BigTideService;
use App\Services\BmkgWeatherService;
use App\Services\BwskHydrologyService;
use App\Services\ClimatologyDataService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BpbdAdminController extends Controller
{
    public function dashboard(
        BmkgWeatherService $bmkg,
        ClimatologyDataService $climatology,
        BigTideService $bigTide,
        BwskHydrologyService $bwsk,
    ): View {
        $villages = Village::select(Village::LIST_COLUMNS)
            ->with('district')
            ->withCount(['floodReports as verified_reports_count' => fn ($q) => $q->where('status', FloodReport::STATUS_TERVERIFIKASI)])
            ->orderBy('name')
            ->get();

        $districtWeather = $bmkg->resolveCurrentDistrictWeatherMap();
        $latestFetchedWib = collect($districtWeather)
            ->sortByDesc('fetched_at')
            ->first()['fetched_at_wib'] ?? null;
        $staleDistricts = collect($districtWeather)->where('is_stale', true)->count();

        $villages->each(function (Village $v) use ($districtWeather): void {
            $wArr = $districtWeather[$v->district_id] ?? null;
            $v->setRelation('latestWeather', $wArr ? new \App\Models\WeatherObservation($wArr) : null);
        });

        $publishedModel = SusceptibilityModel::where('status', 'published')->latest('published_at')->first();

        $historyPath = public_path('data/bpbd_flood_history_2017_2025.json');
        $floodHistory = is_file($historyPath)
            ? (json_decode((string) file_get_contents($historyPath), true) ?: null)
            : null;

        $kalbarNowcast = $bmkg->fetchKalbarNowcast();
        $bmkgStatus = [
            'districts_covered' => count($districtWeather),
            'latest_fetched_wib' => $latestFetchedWib,
            'stale_districts' => $staleDistricts,
        ];

        $kpis = [
            'total_reports' => FloodReport::count(),
            'verified_reports' => FloodReport::where('status', FloodReport::STATUS_TERVERIFIKASI)->count(),
            'alert_villages' => Village::whereIn('official_alert_status', ['waspada', 'siaga', 'awas'])->count(),
            'active_operators' => User::where('role', User::ROLE_OPERATOR_DESA)->where('is_active', true)->count(),
        ];

        $climatologyBundle = $climatology->getDashboardBundle();
        $coastalTide = $bigTide->getCurrentSummary();
        $bwskHydrology = $bwsk->publicPayload();

        return view('bpbd.dashboard', compact(
            'villages',
            'publishedModel',
            'kpis',
            'floodHistory',
            'bmkgStatus',
            'kalbarNowcast',
            'climatologyBundle',
            'coastalTide',
            'bwskHydrology'
        ));
    }

    public function laporan(Request $request): View
    {
        $districts = District::orderBy('name')->get();
        $villages = Village::select(['id', 'district_id', 'code_adm4', 'name'])
            ->with('district')
            ->when($request->filled('district_id'), fn ($q) => $q->where('district_id', $request->integer('district_id')))
            ->orderBy('name')
            ->get();

        $reports = FloodReport::with(['village.district', 'reporter'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('district_id'), function ($q) use ($request) {
                $q->whereHas('village', fn ($vq) => $vq->where('district_id', $request->integer('district_id')));
            })
            ->when($request->filled('village_id'), fn ($q) => $q->where('village_id', $request->integer('village_id')))
            ->latest()
            ->get();

        return view('bpbd.laporan', [
            'districts' => $districts,
            'villages' => $villages,
            'reports' => $reports,
            'statusLabels' => FloodReport::statusLabels(),
        ]);
    }

    public function verifyReport(Request $request, FloodReport $floodReport): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:' . implode(',', array_keys(FloodReport::statusLabels()))],
            'verifier_note' => ['nullable', 'string', 'max:500'],
        ]);

        $floodReport->update([
            'status' => $data['status'],
            'verifier_note' => $data['verifier_note'] ?? $floodReport->verifier_note,
            'verified_by' => $request->user()->id,
            'verified_at' => in_array($data['status'], [FloodReport::STATUS_TERVERIFIKASI, FloodReport::STATUS_DITOLAK], true)
                ? now()
                : $floodReport->verified_at,
        ]);

        AuditLog::record(
            $request->user()->id,
            'bpbd_verify_report',
            "Admin BPBD memperbarui status laporan {$floodReport->report_code} menjadi {$data['status']}",
            $floodReport,
            ['village_id' => $floodReport->village_id, 'status' => $data['status']]
        );

        FloodReport::flushPublicCaches($floodReport->village_id);

        return back()->with('success', "Status laporan {$floodReport->report_code} diperbarui menjadi " . (FloodReport::statusLabels()[$data['status']] ?? $data['status']) . '.');
    }

    public function syncBmkg(Request $request, BmkgWeatherService $bmkg): RedirectResponse
    {
        $res = $bmkg->syncDistrictForecasts(19);
        BmkgWeatherService::flushWeatherCaches();

        AuditLog::record(
            $request->user()->id,
            'sync_bmkg_weather',
            "Sinkronisasi prakiraan cuaca BMKG {$res['districts_succeeded']}/{$res['districts_attempted']} kecamatan ({$res['slots_saved']} slot)",
            null,
            $res
        );

        return redirect()
            ->route('bpbd.dashboard')
            ->with('success', "Sinkronisasi BMKG selesai: {$res['slots_saved']} slot diperbarui dari {$res['districts_succeeded']}/{$res['districts_attempted']} kecamatan ({$res['synced_at_wib']}).");
    }

    public function updateAlertStatus(Request $request, Village $village): RedirectResponse
    {
        $data = $request->validate([
            'official_alert_status' => ['required', 'in:' . implode(',', array_keys(Village::alertStatuses()))],
        ]);

        $village->update(['official_alert_status' => $data['official_alert_status']]);

        AuditLog::record(
            $request->user()->id,
            'update_official_alert',
            "Menetapkan status siaga resmi {$village->name} menjadi {$data['official_alert_status']}",
            $village
        );

        return back()->with('success', "Status siaga resmi {$village->name} diperbarui.");
    }

    public function modelAi(): View
    {
        $models = SusceptibilityModel::with('publisher')->latest()->get();
        $publishedModel = $models->firstWhere('status', 'published') ?? $models->first();
        $kpis = [
            'total_reports' => FloodReport::count(),
            'verified_reports' => FloodReport::where('status', FloodReport::STATUS_TERVERIFIKASI)->count(),
            'alert_villages' => Village::whereIn('official_alert_status', ['waspada', 'siaga', 'awas'])->count(),
        ];
        $priorityVillages = Village::select(Village::LIST_COLUMNS)
            ->with('district')
            ->orderByRaw("CASE official_alert_status WHEN 'awas' THEN 1 WHEN 'siaga' THEN 2 WHEN 'waspada' THEN 3 ELSE 4 END")
            ->orderBy('name')
            ->limit(12)
            ->get();

        $metaPath = public_path('data/model_metadata_seed.json');
        $metaJson = is_file($metaPath) ? (json_decode((string) file_get_contents($metaPath), true) ?: []) : [];
        $krbValidation = $metaJson['krb_cross_validation'] ?? null;
        $bpbdValidation = $metaJson['bpbd_historical_validation_2017_2025'] ?? null;
        if (! $bpbdValidation) {
            $historyPath = public_path('data/bpbd_flood_history_2017_2025.json');
            $historyJson = is_file($historyPath) ? (json_decode((string) file_get_contents($historyPath), true) ?: []) : [];
            $bpbdValidation = $historyJson['ml_external_validation'] ?? null;
        }

        $krbVillages = Village::select(Village::LIST_COLUMNS)
            ->with('district')
            ->whereNotNull('krb_bahaya_kelas')
            ->orderBy('district_id')
            ->orderBy('name')
            ->get();

        return view('bpbd.model-ai', compact('models', 'publishedModel', 'kpis', 'priorityVillages', 'krbValidation', 'bpbdValidation', 'krbVillages'));
    }

    public function publishModel(Request $request, SusceptibilityModel $model): RedirectResponse
    {
        SusceptibilityModel::where('status', 'published')->update(['status' => 'archived']);

        $model->update([
            'status' => 'published',
            'published_by' => $request->user()->id,
            'published_at' => now(),
        ]);

        AuditLog::record(
            $request->user()->id,
            'publish_susceptibility_model',
            "Mempublikasikan layer kerawanan {$model->version} ({$model->algorithm})",
            $model
        );

        return redirect()->route('bpbd.model-ai')->with('success', "Model {$model->version} berhasil dipublikasikan ke Peta Publik.");
    }

    public function operators(): View
    {
        $operators = User::with(['village' => fn ($q) => $q->select(['id', 'district_id', 'code_adm4', 'name'])->with('district')])
            ->where('role', User::ROLE_OPERATOR_DESA)
            ->orderBy('name')
            ->get();

        $villages = Village::select(['id', 'district_id', 'code_adm4', 'name'])->with('district')->orderBy('name')->get();

        return view('bpbd.operator', compact('operators', 'villages'));
    }

    public function storeOperator(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'village_id' => ['required', 'exists:villages,id'],
            'officer_id' => ['nullable', 'string', 'max:60'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        $village = Village::findOrFail($data['village_id']);
        $officerId = ! empty($data['officer_id'])
            ? strtoupper(trim($data['officer_id']))
            : 'OPD-' . ($village->code_adm4 ?? $village->id);

        $operator = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'village_id' => $data['village_id'],
            'role' => User::ROLE_OPERATOR_DESA,
            'officer_id' => $officerId,
            'password' => $data['password'],
            'is_active' => true,
        ]);

        AuditLog::record(
            $request->user()->id,
            'create_operator_desa',
            "Menambahkan akun Operator Desa {$operator->name} (ID: {$officerId})",
            $operator
        );

        return redirect()->route('bpbd.operator')->with('success', "Akun Operator Desa {$operator->name} berhasil dibuat dengan ID Petugas: {$officerId}.");
    }

    public function auditLog(): View
    {
        $logs = AuditLog::with(['user.village' => fn ($q) => $q->select(['id', 'district_id', 'code_adm4', 'name'])])->latest()->limit(50)->get();

        return view('bpbd.audit-log', compact('logs'));
    }

    public function exportCsv(): StreamedResponse
    {
        $reports = FloodReport::with(['village.district', 'verifier'])
            ->where('status', FloodReport::STATUS_TERVERIFIKASI)
            ->latest('verified_at')
            ->get();

        return response()->streamDownload(function () use ($reports): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Kode Laporan', 'Kecamatan', 'Desa', 'Tinggi Air', 'Latitude', 'Longitude', 'Deskripsi', 'Waktu Verifikasi']);
            foreach ($reports as $r) {
                fputcsv($handle, [
                    $r->report_code,
                    $r->village?->district?->name,
                    $r->village?->name,
                    $r->waterLevelLabel(),
                    $r->latitude,
                    $r->longitude,
                    $r->description,
                    $r->verified_at?->toDateTimeString(),
                ]);
            }
            fclose($handle);
        }, 'rekap_banjir_jagesambas.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Peta Sebaran Multi-Layer Kabupaten Sambas untuk Admin BPBD
     */
    public function peta(BwskHydrologyService $bwsk): View
    {
        $districts = District::with(['villages' => fn ($q) => $q->select(Village::LIST_COLUMNS)->orderBy('name')])
            ->orderBy('name')
            ->get();
        $publishedModel = SusceptibilityModel::where('status', 'published')->latest('published_at')->first();
        $totalReports = FloodReport::count();
        $verifiedReports = FloodReport::where('status', FloodReport::STATUS_TERVERIFIKASI)->count();
        $totalPosts = EvacuationPost::count();

        $posts = EvacuationPost::with(['village' => fn ($q) => $q->select(['id', 'district_id', 'name'])->with('district:id,name')])
            ->where('status', '!=', 'nonaktif')
            ->get();

        $verifiedReportMarkers = FloodReport::with(['village' => fn ($q) => $q->select(['id', 'district_id', 'name'])->with('district:id,name')])
            ->where('status', FloodReport::STATUS_TERVERIFIKASI)
            ->latest('verified_at')
            ->get();

        $rasterBounds = \App\Services\SpatialVillageService::rasterBounds();
        $bwskHydrology = $bwsk->publicPayload();

        return view('bpbd.peta', compact(
            'districts',
            'publishedModel',
            'totalReports',
            'verifiedReports',
            'totalPosts',
            'posts',
            'verifiedReportMarkers',
            'rasterBounds',
            'bwskHydrology'
        ));
    }

    /**
     * Manajemen Posko & Wilayah Se-Kabupaten Sambas
     */
    public function poskoIndex(): View
    {
        $districts = District::with(['villages' => fn ($q) => $q->select(Village::LIST_COLUMNS)->orderBy('name')])
            ->orderBy('name')
            ->get();
        $posts = EvacuationPost::with(['village' => fn ($q) => $q->select(Village::LIST_COLUMNS)->with('district')])
            ->latest()
            ->get();

        return view('bpbd.posko', compact('districts', 'posts'));
    }

    /**
     * Simpan Posko Evakuasi oleh Admin BPBD
     */
    public function poskoStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'village_id' => ['required', 'exists:villages,id'],
            'name' => ['required', 'string', 'max:150'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'capacity' => ['required', 'integer', 'min:1'],
            'occupancy' => ['required', 'integer', 'min:0'],
            'status' => ['required', 'in:aktif,penuh,nonaktif'],
        ]);

        $post = EvacuationPost::create([
            'village_id' => $data['village_id'],
            'name' => $data['name'],
            'latitude' => $data['latitude'],
            'longitude' => $data['longitude'],
            'capacity' => $data['capacity'],
            'occupancy' => $data['occupancy'],
            'status' => $data['status'],
            'updated_by' => $request->user()->id,
        ]);

        AuditLog::record(
            $request->user()->id,
            'create_evacuation_post_bpbd',
            "Admin BPBD menambahkan posko evakuasi {$post->name}",
            $post
        );

        Cache::forget('assistant_ref_villages_v1');
        Cache::forget('assistant_ref_villages_v2');
        Cache::forget('assistant_ref_districts_v1');

        return redirect()->route('bpbd.posko')->with('success', "Posko {$post->name} berhasil disimpan.");
    }

    public function poskoUpdate(Request $request, EvacuationPost $evacuationPost): RedirectResponse
    {
        $data = $request->validate([
            'capacity' => ['required', 'integer', 'min:1'],
            'occupancy' => ['required', 'integer', 'min:0'],
            'status' => ['required', 'in:aktif,penuh,nonaktif'],
        ]);

        $evacuationPost->update([
            'capacity' => $data['capacity'],
            'occupancy' => $data['occupancy'],
            'status' => $data['status'],
            'updated_by' => $request->user()->id,
        ]);

        AuditLog::record(
            $request->user()->id,
            'update_evacuation_post_bpbd',
            "Admin BPBD memperbarui posko evakuasi {$evacuationPost->name}",
            $evacuationPost,
            ['capacity' => $data['capacity'], 'occupancy' => $data['occupancy'], 'status' => $data['status']]
        );

        Cache::forget('assistant_ref_villages_v1');
        Cache::forget('assistant_ref_villages_v2');
        Cache::forget('assistant_ref_districts_v1');

        return redirect()->route('bpbd.posko')->with('success', "Posko {$evacuationPost->name} berhasil diperbarui.");
    }
}
