<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\EvacuationPost;
use App\Models\FloodReport;
use App\Models\Village;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class VillageOperatorController extends Controller
{
    public function dashboard(Request $request): View
    {
        $village = $this->operatorVillage($request);

        return view('desa.dashboard', compact('village'));
    }

    public function verifikasiIndex(Request $request): View
    {
        $village = $this->operatorVillage($request);

        $reports = FloodReport::with('reporter')
            ->where('village_id', $village->id)
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->latest()
            ->get();

        $selectedReport = $request->filled('report_id')
            ? $reports->firstWhere('id', $request->integer('report_id'))
            : $reports->first();

        return view('desa.verifikasi', [
            'village' => $village,
            'reports' => $reports,
            'selectedReport' => $selectedReport,
            'statusLabels' => FloodReport::statusLabels(),
            'waterLevels' => FloodReport::waterLevelLabels(),
        ]);
    }

    public function verifikasiUpdate(Request $request, FloodReport $floodReport): RedirectResponse
    {
        $village = $this->operatorVillage($request);

        // Kunci akses hanya untuk laporan di desa tugas Operator Desa
        if ($floodReport->village_id !== $village->id) {
            abort(403, 'Operator Desa tidak diizinkan mengubah laporan desa lain.');
        }

        $data = $request->validate([
            'status' => ['required', 'in:' . implode(',', array_keys(FloodReport::statusLabels()))],
            'water_level' => ['nullable', 'in:' . implode(',', array_keys(FloodReport::waterLevelLabels()))],
            'dusun' => ['nullable', 'string', 'max:120'],
            'rt_rw' => ['nullable', 'string', 'max:40'],
            'verifier_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $aiJson = $floodReport->ai_extracted_json ?? [];
        if (isset($data['dusun'])) {
            $aiJson['dusun'] = $data['dusun'] ?: 'Belum diketahui';
        }
        if (isset($data['rt_rw'])) {
            $aiJson['rt_rw'] = $data['rt_rw'] ?: 'Belum diketahui';
        }

        $floodReport->update([
            'status' => $data['status'],
            'water_level' => $data['water_level'] ?? $floodReport->water_level,
            'ai_extracted_json' => $aiJson,
            'verifier_note' => $data['verifier_note'] ?? null,
            'verified_by' => $request->user()->id,
            'verified_at' => in_array($data['status'], [FloodReport::STATUS_TERVERIFIKASI, FloodReport::STATUS_DITOLAK], true)
                ? now()
                : $floodReport->verified_at,
        ]);

        AuditLog::record(
            $request->user()->id,
            'verify_report',
            "Mengubah status laporan {$floodReport->report_code} menjadi {$data['status']}",
            $floodReport,
            ['village_id' => $village->id, 'status' => $data['status']]
        );

        return redirect()
            ->route('desa.verifikasi', ['report_id' => $floodReport->id])
            ->with('success', "Status laporan {$floodReport->report_code} berhasil diperbarui.");
    }

    public function poskoIndex(Request $request): View
    {
        $village = $this->operatorVillage($request);
        $posts = EvacuationPost::where('village_id', $village->id)->latest()->get();

        return view('desa.posko', compact('village', 'posts'));
    }

    public function poskoStore(Request $request): RedirectResponse
    {
        $village = $this->operatorVillage($request);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'capacity' => ['required', 'integer', 'min:1'],
            'occupancy' => ['required', 'integer', 'min:0'],
            'status' => ['required', 'in:aktif,penuh,nonaktif'],
        ]);

        $post = EvacuationPost::create([
            'village_id' => $village->id,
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
            'update_evacuation_post',
            "Menambah/memperbarui posko evakuasi {$post->name} di {$village->name}",
            $post
        );

        return redirect()->route('desa.posko')->with('success', "Posko {$post->name} berhasil disimpan.");
    }

    private function operatorVillage(Request $request): Village
    {
        $user = $request->user();
        if (! $user || ! $user->village_id) {
            abort(403, 'Akun Operator Desa belum dikaitkan dengan desa tugas.');
        }

        $village = Cache::remember("operator_village_v1_{$user->village_id}", 300, function () use ($user) {
            return Village::select(Village::LIST_COLUMNS)->with('district')->find($user->village_id);
        });

        if (! $village) {
            abort(403, 'Akun Operator Desa belum dikaitkan dengan desa tugas.');
        }

        $user->setRelation('village', $village);

        return $village;
    }
}
