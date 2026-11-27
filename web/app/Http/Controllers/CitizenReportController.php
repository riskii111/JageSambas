<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\District;
use App\Models\FloodReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CitizenReportController extends Controller
{
    public function create(Request $request): View
    {
        $districts = District::with(['villages' => fn ($q) => $q->orderBy('name')])
            ->orderBy('name')
            ->get();

        return view('warga.lapor', [
            'districts' => $districts,
            'defaultVillageId' => $request->user()->village_id,
            'waterLevels' => FloodReport::waterLevelLabels(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'village_id' => ['required', 'exists:villages,id'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'water_level' => ['required', 'in:' . implode(',', array_keys(FloodReport::waterLevelLabels()))],
            'description' => ['required', 'string', 'min:8', 'max:1500'],
            'photo' => ['nullable', 'image', 'max:4096'],
        ]);

        $photoPath = $request->hasFile('photo')
            ? $request->file('photo')->store('reports', 'public')
            : null;

        // Deteksi awal potensi duplikat (~250m & 3 jam terakhir di desa yang sama)
        $isDuplicateSuspected = FloodReport::where('village_id', $data['village_id'])
            ->where('status', '!=', FloodReport::STATUS_DITOLAK)
            ->where('created_at', '>=', now()->subHours(3))
            ->whereRaw('ABS(latitude - ?) < 0.0025 AND ABS(longitude - ?) < 0.0025', [
                $data['latitude'],
                $data['longitude'],
            ])
            ->exists();

        $reportCode = 'JS-' . now()->format('Y') . '-' . strtoupper(Str::random(5));

        $report = FloodReport::create([
            'report_code' => $reportCode,
            'user_id' => $request->user()->id,
            'village_id' => $data['village_id'],
            'latitude' => $data['latitude'],
            'longitude' => $data['longitude'],
            'water_level' => $data['water_level'],
            'description' => $data['description'],
            'photo_path' => $photoPath,
            'ai_extracted_json' => [
                'dusun' => 'Belum diketahui',
                'rt_rw' => 'Belum diketahui',
                'tinggi_genangan' => FloodReport::waterLevelLabels()[$data['water_level']] ?? 'Belum diketahui',
                'catatan_ai' => 'Menunggu pemrosesan Gemini API (fallback manual aktif)',
            ],
            'is_duplicate_suspected' => $isDuplicateSuspected,
            'status' => FloodReport::STATUS_MENUNGGU,
        ]);

        AuditLog::record(
            $request->user()->id,
            'create_report',
            "Mengirim laporan banjir {$report->report_code}",
            $report,
            ['village_id' => $report->village_id, 'duplicate_suspected' => $isDuplicateSuspected]
        );

        return redirect()
            ->route('warga.laporan-saya')
            ->with('success', "Laporan {$report->report_code} berhasil dikirim dan menunggu verifikasi Operator Desa.");
    }

    public function myReports(Request $request): View
    {
        $reports = FloodReport::with('village.district')
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get();

        return view('warga.laporan-saya', [
            'reports' => $reports,
            'statusLabels' => FloodReport::statusLabels(),
        ]);
    }
}
