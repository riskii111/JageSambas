<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\District;
use App\Models\EvacuationPost;
use App\Models\FloodReport;
use App\Models\SusceptibilityModel;
use App\Models\User;
use App\Models\Village;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BpbdAdminController extends Controller
{
    public function dashboard(): View
    {
        $villages = Village::with('district')->orderBy('name')->get();
        $publishedModel = SusceptibilityModel::where('status', 'published')->latest('published_at')->first();

        $kpis = [
            'total_reports' => FloodReport::count(),
            'verified_reports' => FloodReport::where('status', FloodReport::STATUS_TERVERIFIKASI)->count(),
            'alert_villages' => Village::whereIn('official_alert_status', ['waspada', 'siaga', 'awas'])->count(),
            'active_operators' => User::where('role', User::ROLE_OPERATOR_DESA)->where('is_active', true)->count(),
        ];

        return view('bpbd.dashboard', compact('villages', 'publishedModel', 'kpis'));
    }

    public function laporan(Request $request): View
    {
        $districts = District::orderBy('name')->get();
        $reports = FloodReport::with(['village.district', 'reporter'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('district_id'), function ($q) use ($request) {
                $q->whereHas('village', fn ($vq) => $vq->where('district_id', $request->integer('district_id')));
            })
            ->latest()
            ->get();

        return view('bpbd.laporan', [
            'districts' => $districts,
            'reports' => $reports,
            'statusLabels' => FloodReport::statusLabels(),
        ]);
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

        return view('bpbd.model-ai', compact('models'));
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
        $operators = User::with('village.district')
            ->where('role', User::ROLE_OPERATOR_DESA)
            ->orderBy('name')
            ->get();

        $villages = Village::with('district')->orderBy('name')->get();

        return view('bpbd.operator', compact('operators', 'villages'));
    }

    public function storeOperator(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'village_id' => ['required', 'exists:villages,id'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $operator = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'village_id' => $data['village_id'],
            'role' => User::ROLE_OPERATOR_DESA,
            'password' => $data['password'],
            'is_active' => true,
        ]);

        AuditLog::record(
            $request->user()->id,
            'create_operator_desa',
            "Menambahkan akun Operator Desa {$operator->name}",
            $operator
        );

        return redirect()->route('bpbd.operator')->with('success', "Akun Operator Desa {$operator->name} berhasil dibuat.");
    }

    public function auditLog(): View
    {
        $logs = AuditLog::with('user')->latest()->limit(50)->get();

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
    public function peta(): View
    {
        $districts = District::with('villages')->orderBy('name')->get();
        $publishedModel = SusceptibilityModel::where('status', 'published')->latest('published_at')->first();
        $totalReports = FloodReport::count();
        $verifiedReports = FloodReport::where('status', FloodReport::STATUS_TERVERIFIKASI)->count();
        $totalPosts = EvacuationPost::count();

        return view('bpbd.peta', compact('districts', 'publishedModel', 'totalReports', 'verifiedReports', 'totalPosts'));
    }

    /**
     * Manajemen Posko & Wilayah Se-Kabupaten Sambas
     */
    public function poskoIndex(): View
    {
        $districts = District::with('villages')->orderBy('name')->get();
        $posts = EvacuationPost::with('village.district')->latest()->get();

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

        return redirect()->route('bpbd.posko')->with('success', "Posko {$post->name} berhasil disimpan.");
    }
}
