<?php

namespace App\Http\Controllers\Bpbd;

use App\Http\Controllers\Concerns\ManagesEvacuationPosts;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\District;
use App\Models\FloodReport;
use App\Models\User;
use App\Models\Village;
use App\Notifications\FloodReportStatusChangedNotification;
use App\Notifications\VillageAlertEscalatedNotification;
use App\Services\MapCacheService;
use App\Services\WebPushService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BpbdReportController extends Controller
{
    use ManagesEvacuationPosts;

    public function __construct(private readonly MapCacheService $mapCache) {}

    public function laporan(Request $request): View
    {
        $districts = District::orderBy('name')->get();
        $villages = Village::select(['id', 'district_id', 'code_adm4', 'name'])
            ->with('district')
            ->when($request->filled('district_id'), fn ($q) => $q->where('district_id', $request->integer('district_id')))
            ->orderBy('name')
            ->get();

        $searchQuery = trim((string) $request->input('q', ''));

        $reports = FloodReport::with(['village.district', 'reporter'])
            ->when($searchQuery !== '', function ($q) use ($searchQuery) {
                $like = '%' . mb_strtolower($searchQuery) . '%';
                $q->where(function ($sub) use ($like) {
                    $sub->whereRaw('LOWER(report_code) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(description) LIKE ?', [$like])
                        ->orWhereRaw("LOWER(COALESCE(verifier_note, '')) LIKE ?", [$like])
                        ->orWhereHas('reporter', fn ($rq) => $rq->whereRaw('LOWER(name) LIKE ?', [$like]))
                        ->orWhereHas('village', fn ($vq) => $vq->whereRaw('LOWER(name) LIKE ?', [$like]));
                });
            })
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('district_id'), function ($q) use ($request) {
                $q->whereHas('village', fn ($vq) => $vq->where('district_id', $request->integer('district_id')));
            })
            ->when($request->filled('village_id'), fn ($q) => $q->where('village_id', $request->integer('village_id')))
            ->when($request->filled('start_date'), fn ($q) => $q->whereDate('created_at', '>=', $request->string('start_date')))
            ->when($request->filled('end_date'), fn ($q) => $q->whereDate('created_at', '<=', $request->string('end_date')))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('bpbd.laporan', [
            'districts' => $districts,
            'villages' => $villages,
            'reports' => $reports,
            'statusLabels' => FloodReport::statusLabels(),
            'waterLevels' => FloodReport::waterLevelLabels(),
            'depthReferences' => FloodReport::depthReferences(),
        ]);
    }

    public function verifyOverride(Request $request, FloodReport $floodReport): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:' . implode(',', array_keys(FloodReport::statusLabels()))],
            'water_level' => ['nullable', 'in:' . implode(',', array_keys(FloodReport::waterLevelLabels()))],
            'verifier_note' => ['nullable', 'string', 'max:1000'],
            'verified_depth_cm' => ['nullable', 'integer', 'min:0', 'max:500'],
            'depth_reference' => ['nullable', 'in:' . implode(',', array_keys(FloodReport::depthReferences()))],
        ]);

        $previousStatus = $floodReport->status;
        $newStatus = $data['status'];

        DB::transaction(function () use ($request, $floodReport, $data, $previousStatus, $newStatus): void {
            $payload = [
                'status' => $newStatus,
                'water_level' => $data['water_level'] ?? $floodReport->water_level,
                'verifier_note' => $data['verifier_note'] ?? $floodReport->verifier_note,
                'verified_by' => $request->user()->id,
            ];

            if ($request->has('verified_depth_cm')) {
                $rawCm = $data['verified_depth_cm'] ?? null;
                $payload['verified_depth_cm'] = ($rawCm !== null && $rawCm !== '') ? (int) $rawCm : null;
            }
            if ($request->has('depth_reference')) {
                $payload['depth_reference'] = ! empty($data['depth_reference']) ? (string) $data['depth_reference'] : null;
            }

            if ($newStatus === FloodReport::STATUS_TERVERIFIKASI) {
                $payload['verified_at'] = $floodReport->verified_at ?? now();
                $payload['resolved_at'] = null;
                $payload['resolved_by'] = null;
            } elseif ($newStatus === FloodReport::STATUS_DITOLAK) {
                $payload['verified_at'] = now();
            } elseif ($newStatus === FloodReport::STATUS_SELESAI) {
                $payload['verified_at'] = $floodReport->verified_at ?? now();
                $payload['resolved_at'] = now();
                $payload['resolved_by'] = $request->user()->id;
            }

            $floodReport->update($payload);

            AuditLog::record(
                $request->user()->id,
                'bpbd_verify_override',
                "Admin BPBD mengubah status laporan {$floodReport->report_code} ({$previousStatus} -> {$newStatus})",
                $floodReport,
                [
                    'village_id' => $floodReport->village_id,
                    'previous_status' => $previousStatus,
                    'new_status' => $newStatus,
                    'verified_depth_cm' => $floodReport->verified_depth_cm,
                    'depth_reference' => $floodReport->depth_reference,
                ]
            );
        });

        $this->mapCache->flushPublicMapCache();
        FloodReport::flushPublicCaches($floodReport->village_id);

        $floodReport->load('reporter');
        if ($floodReport->reporter && $previousStatus !== $newStatus) {
            $floodReport->reporter->notify(new FloodReportStatusChangedNotification($floodReport, $previousStatus, $newStatus));
        }

        return back()->with('success', "Status laporan {$floodReport->report_code} berhasil diperbarui oleh Admin BPBD.");
    }

    public function updateAlertStatus(Request $request, Village $village, WebPushService $webPush): RedirectResponse
    {
        $data = $request->validate([
            'official_alert_status' => ['required', 'in:' . implode(',', array_keys(Village::alertStatuses()))],
        ]);

        $previousStatus = (string) $village->official_alert_status;
        $newStatus = $data['official_alert_status'];

        $village->update(['official_alert_status' => $newStatus]);

        AuditLog::record(
            $request->user()->id,
            'update_official_alert',
            "Menetapkan status siaga resmi {$village->name} menjadi {$newStatus}",
            $village,
            ['previous_status' => $previousStatus, 'new_status' => $newStatus]
        );

        $this->mapCache->flushPublicMapCache();

        if (in_array($newStatus, ['siaga', 'awas'], true) && $previousStatus !== $newStatus) {
            $recipients = User::where('village_id', $village->id)
                ->where('is_active', true)
                ->whereIn('role', [User::ROLE_OPERATOR_DESA, User::ROLE_WARGA])
                ->get();

            if ($recipients->isNotEmpty()) {
                Notification::send($recipients, new VillageAlertEscalatedNotification($village->fresh('district'), $previousStatus, $newStatus));
                $webPush->sendToUsers($recipients, [
                    'title' => 'Status Siaga ' . strtoupper($newStatus) . " · Desa {$village->name}",
                    'body' => "BPBD menetapkan status siaga resmi Desa {$village->name} menjadi " . strtoupper($newStatus) . '.',
                    'url' => route('public.map', ['village_id' => $village->id], false),
                    'tag' => "village-alert-{$village->id}",
                    'severity' => $newStatus,
                ]);
            }
        }

        return back()->with('success', "Status siaga resmi {$village->name} diperbarui.");
    }

    public function updateRoadAccess(Request $request, Village $village): RedirectResponse
    {
        $data = $request->validate([
            'road_access_status' => ['required', 'in:' . implode(',', array_keys(Village::roadAccessStatuses()))],
            'road_access_note' => ['nullable', 'string', 'max:300'],
        ]);

        $previous = (string) ($village->road_access_status ?: Village::ROAD_ACCESS_LANCAR);
        $next = (string) $data['road_access_status'];

        $village->update([
            'road_access_status' => $next,
            'road_access_note' => $request->has('road_access_note')
                ? (filled($data['road_access_note'] ?? null) ? trim((string) $data['road_access_note']) : null)
                : $village->road_access_note,
            'road_access_updated_at' => now(),
        ]);

        AuditLog::record(
            $request->user()->id,
            'bpbd_update_road_access',
            "Admin BPBD menetapkan akses jalan Desa {$village->name} menjadi {$village->roadAccessLabel()}",
            $village,
            [
                'previous_road_access' => $previous,
                'new_road_access' => $next,
            ]
        );

        $this->mapCache->flushPublicMapCache();
        FloodReport::flushPublicCaches($village->id);

        return back()->with('success', "Status akses jalan Desa {$village->name} diperbarui menjadi {$village->roadAccessLabel()}.");
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $query = FloodReport::with(['village.district', 'reporter', 'verifier'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('district_id'), function ($q) use ($request) {
                $q->whereHas('village', fn ($vq) => $vq->where('district_id', $request->integer('district_id')));
            })
            ->when($request->filled('village_id'), fn ($q) => $q->where('village_id', $request->integer('village_id')))
            ->when($request->filled('start_date'), fn ($q) => $q->whereDate('created_at', '>=', $request->string('start_date')))
            ->when($request->filled('end_date'), fn ($q) => $q->whereDate('created_at', '<=', $request->string('end_date')))
            ->orderBy('id');

        return response()->streamDownload(function () use ($query): void {
            $handle = fopen('php://output', 'w');
            // Instruksi pemisah kolom untuk Microsoft Excel (kompatibel regional Indonesia & Inggris)
            fwrite($handle, "sep=;\r\n");

            fputcsv($handle, [
                'Kode Laporan',
                'Kecamatan',
                'Desa',
                'Pelapor',
                'Status',
                'Tinggi Air',
                'Estimasi Kedalaman (cm)',
                'Patokan Ukur',
                'Latitude',
                'Longitude',
                'Deskripsi',
                'Catatan Verifikasi',
                'Waktu Lapor (WIB)',
                'Waktu Verifikasi (WIB)',
            ], ';', '"', '\\', "\r\n");

            $query->chunk(200, function ($reports) use ($handle): void {
                foreach ($reports as $r) {
                    $reportedWib = $r->created_at
                        ? $r->created_at->copy()->timezone('Asia/Jakarta')->format('Y-m-d H:i:s') . ' WIB'
                        : '';
                    $verifiedWib = $r->verified_at
                        ? $r->verified_at->copy()->timezone('Asia/Jakarta')->format('Y-m-d H:i:s') . ' WIB'
                        : 'Belum Diverifikasi';

                    fputcsv($handle, [
                        $this->sanitizeCsvCell($r->report_code),
                        $this->sanitizeCsvCell($r->village?->district?->name),
                        $this->sanitizeCsvCell($r->village?->name),
                        $this->sanitizeCsvCell($r->reporter?->name ?? 'Warga Sambas'),
                        $this->sanitizeCsvCell($r->statusLabel()),
                        $this->sanitizeCsvCell($r->waterLevelLabel()),
                        $this->sanitizeCsvCell($r->verified_depth_cm !== null ? (string) $r->verified_depth_cm : '-'),
                        $this->sanitizeCsvCell($r->depthReferenceLabel() ?: '-'),
                        $this->sanitizeCsvCell(number_format((float) $r->latitude, 6, '.', '')),
                        $this->sanitizeCsvCell(number_format((float) $r->longitude, 6, '.', '')),
                        $this->sanitizeCsvCell($r->description),
                        $this->sanitizeCsvCell($r->verifier_note ?: 'Tidak ada'),
                        $this->sanitizeCsvCell($reportedWib),
                        $this->sanitizeCsvCell($verifiedWib),
                    ], ';', '"', '\\', "\r\n");
                }
            });

            fclose($handle);
        }, 'rekap_banjir_jagesambas.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
