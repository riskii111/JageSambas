<?php

namespace App\Http\Controllers\Bpbd;

use App\Http\Controllers\Concerns\ManagesEvacuationPosts;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\District;
use App\Models\FloodReport;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageFloodImpact;
use App\Notifications\FloodReportStatusChangedNotification;
use App\Notifications\VillageAlertEscalatedNotification;
use App\Services\MapCacheService;
use App\Services\StyledExcelExportService;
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

        $periodRange = VillageFloodImpact::resolvePeriodRange(
            $request->input('period'),
            $request->input('start_date'),
            $request->input('end_date')
        );
        $activePeriod = $periodRange['period'];
        $startDate = $periodRange['start_date'];
        $endDate = $periodRange['end_date'];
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
            ->when($startDate, fn ($q) => $q->whereDate('created_at', '>=', $startDate))
            ->when($endDate, fn ($q) => $q->whereDate('created_at', '<=', $endDate))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        $impactQuery = VillageFloodImpact::with(['village.district', 'recorder'])
            ->when($request->filled('district_id'), function ($q) use ($request) {
                $q->whereHas('village', fn ($vq) => $vq->where('district_id', $request->integer('district_id')));
            })
            ->when($request->filled('village_id'), fn ($q) => $q->where('village_id', $request->integer('village_id')))
            ->when($startDate, fn ($q) => $q->whereDate('impact_date', '>=', $startDate))
            ->when($endDate, fn ($q) => $q->whereDate('impact_date', '<=', $endDate));

        $impactTotals = [
            'count' => (clone $impactQuery)->count(),
            'active_count' => (clone $impactQuery)->where('status', VillageFloodImpact::STATUS_AKTIF)->count(),
            'houses' => (int) (clone $impactQuery)->sum('affected_houses_count'),
            'kk' => (int) (clone $impactQuery)->sum('affected_kk_count'),
            'people' => (int) (clone $impactQuery)->sum('affected_people_count'),
            'evacuees' => (int) (clone $impactQuery)->sum('evacuees_count'),
        ];

        $impactRecords = $impactQuery
            ->orderByDesc('impact_date')
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        $vulnScope = Village::query()
            ->when($request->filled('district_id'), fn ($q) => $q->where('district_id', $request->integer('district_id')))
            ->when($request->filled('village_id'), fn ($q) => $q->where('id', $request->integer('village_id')));

        $vulnerableTotals = [
            'elderly' => (int) (clone $vulnScope)->sum('vulnerable_elderly_count'),
            'toddlers' => (int) (clone $vulnScope)->sum('vulnerable_toddlers_count'),
            'pregnant' => (int) (clone $vulnScope)->sum('vulnerable_pregnant_count'),
            'disabled' => (int) (clone $vulnScope)->sum('vulnerable_disabled_count'),
        ];
        $vulnerableTotals['total'] = $vulnerableTotals['elderly']
            + $vulnerableTotals['toddlers']
            + $vulnerableTotals['pregnant']
            + $vulnerableTotals['disabled'];

        return view('bpbd.laporan', [
            'districts' => $districts,
            'villages' => $villages,
            'reports' => $reports,
            'statusLabels' => FloodReport::statusLabels(),
            'waterLevels' => FloodReport::waterLevelLabels(),
            'depthReferences' => FloodReport::depthReferences(),
            'activePeriod' => $activePeriod,
            'periodLabel' => $periodRange['label'],
            'startDate' => $startDate,
            'endDate' => $endDate,
            'impactRecords' => $impactRecords,
            'impactTotals' => $impactTotals,
            'vulnerableTotals' => $vulnerableTotals,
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

        if ($previousStatus !== $newStatus) {
            $recipients = User::where('village_id', $village->id)
                ->where('is_active', true)
                ->whereIn('role', [User::ROLE_OPERATOR_DESA, User::ROLE_WARGA])
                ->get();

            if ($recipients->isNotEmpty()) {
                $statusUpper = strtoupper($newStatus);
                $prevUpper = strtoupper($previousStatus ?: 'normal');
                $isNormal = $newStatus === 'normal';

                Notification::send($recipients, new VillageAlertEscalatedNotification($village->fresh('district'), $previousStatus, $newStatus));
                $webPush->sendToUsers($recipients, [
                    'title' => $isNormal
                        ? "Status Kembali NORMAL · Desa {$village->name}"
                        : "Status Siaga {$statusUpper} · Desa {$village->name}",
                    'body' => $isNormal
                        ? "BPBD menetapkan status Desa {$village->name} kembali NORMAL (sebelumnya {$prevUpper})."
                        : "BPBD menetapkan status siaga resmi Desa {$village->name} menjadi {$statusUpper}.",
                    'url' => route('public.map', ['village_id' => $village->id], false),
                    'tag' => "village-alert-{$village->id}",
                    'severity' => $isNormal ? 'info' : $newStatus,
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

    public function updateFloodImpact(Request $request, Village $village): RedirectResponse
    {
        $this->normalizeNumericInputs($request, [
            'affected_houses_count',
            'affected_kk_count',
            'affected_people_count',
            'evacuees_count',
            'vulnerable_elderly_count',
            'vulnerable_toddlers_count',
            'vulnerable_pregnant_count',
            'vulnerable_disabled_count',
        ]);

        $data = $request->validate([
            'impact_date' => ['nullable', 'date'],
            'affected_houses_count' => ['required', 'integer', 'min:0', 'max:500000'],
            'affected_kk_count' => ['required', 'integer', 'min:0', 'max:500000'],
            'affected_people_count' => ['required', 'integer', 'min:0', 'max:500000'],
            'evacuees_count' => ['nullable', 'integer', 'min:0', 'max:500000'],
            'vulnerable_elderly_count' => ['nullable', 'integer', 'min:0', 'max:50000'],
            'vulnerable_toddlers_count' => ['nullable', 'integer', 'min:0', 'max:50000'],
            'vulnerable_pregnant_count' => ['nullable', 'integer', 'min:0', 'max:50000'],
            'vulnerable_disabled_count' => ['nullable', 'integer', 'min:0', 'max:50000'],
            'status' => ['nullable', 'in:' . VillageFloodImpact::STATUS_AKTIF . ',' . VillageFloodImpact::STATUS_SELESAI],
            'notes' => ['nullable', 'string', 'max:400'],
        ]);

        $impactDate = filled($data['impact_date'] ?? null)
            ? (string) $data['impact_date']
            : now('Asia/Jakarta')->toDateString();

        $existingOnDate = VillageFloodImpact::where('village_id', $village->id)
            ->whereDate('impact_date', $impactDate)
            ->first();

        $record = VillageFloodImpact::upsertForVillageDate(
            $village,
            $impactDate,
            [
                'houses' => (int) $data['affected_houses_count'],
                'kk' => (int) $data['affected_kk_count'],
                'people' => (int) $data['affected_people_count'],
                'evacuees' => $request->has('evacuees_count')
                    ? (int) ($data['evacuees_count'] ?? 0)
                    : (int) ($existingOnDate?->evacuees_count ?? 0),
            ],
            $request->user()->id,
            (string) ($data['status'] ?? VillageFloodImpact::STATUS_AKTIF),
            $data['notes'] ?? null,
        );

        $vulnFields = [
            'vulnerable_elderly_count',
            'vulnerable_toddlers_count',
            'vulnerable_pregnant_count',
            'vulnerable_disabled_count',
        ];
        if ($request->hasAny($vulnFields)) {
            $vulnPayload = ['vulnerable_updated_at' => now()];
            foreach ($vulnFields as $vField) {
                if ($request->has($vField)) {
                    $vulnPayload[$vField] = (int) ($data[$vField] ?? 0);
                }
            }
            $village->update($vulnPayload);
        }

        $village->refresh();

        AuditLog::record(
            $request->user()->id,
            'bpbd_update_flood_impact',
            "Admin BPBD memperbarui rekap dampak banjir Desa {$village->name} ({$record->impact_date->format('Y-m-d')}): {$record->affected_houses_count} Rumah, {$record->affected_kk_count} KK, {$record->affected_people_count} Jiwa",
            $village,
            [
                'impact_id' => $record->id,
                'impact_date' => $record->impact_date->format('Y-m-d'),
                'status' => $record->status,
                'affected_houses_count' => $record->affected_houses_count,
                'affected_kk_count' => $record->affected_kk_count,
                'affected_people_count' => $record->affected_people_count,
                'evacuees_count' => $record->evacuees_count,
                'vulnerable_elderly_count' => (int) ($village->vulnerable_elderly_count ?? 0),
                'vulnerable_toddlers_count' => (int) ($village->vulnerable_toddlers_count ?? 0),
                'vulnerable_pregnant_count' => (int) ($village->vulnerable_pregnant_count ?? 0),
                'vulnerable_disabled_count' => (int) ($village->vulnerable_disabled_count ?? 0),
            ]
        );

        $this->mapCache->flushPublicMapCache();
        FloodReport::flushPublicCaches($village->id);

        return back()->with('success', "Rekap dampak banjir Desa {$village->name} ({$record->impact_date->translatedFormat('d M Y')}) diperbarui ({$record->affected_houses_count} Rumah · {$record->affected_kk_count} KK · {$record->affected_people_count} Jiwa).");
    }

    public function resolveImpact(Request $request, VillageFloodImpact $impact): RedirectResponse
    {
        $impact->load('village');
        $impact->update([
            'status' => VillageFloodImpact::STATUS_SELESAI,
            'resolved_at' => now(),
            'resolved_by' => $request->user()->id,
        ]);

        if ($impact->village) {
            VillageFloodImpact::syncVillageActiveSnapshot($impact->village);
            $this->mapCache->flushPublicMapCache();
            FloodReport::flushPublicCaches($impact->village->id);
        }

        $villageName = $impact->village?->name ?? ('ID ' . $impact->village_id);
        AuditLog::record(
            $request->user()->id,
            'bpbd_resolve_flood_impact',
            "Admin BPBD menandai dampak banjir Desa {$villageName} tanggal {$impact->impact_date->format('Y-m-d')} selesai / surut",
            $impact->village,
            ['impact_id' => $impact->id, 'impact_date' => $impact->impact_date->format('Y-m-d')]
        );

        return back()->with('success', "Kejadian banjir Desa {$villageName} tanggal {$impact->impact_date->translatedFormat('d M Y')} ditandai Selesai / Surut.");
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $periodRange = VillageFloodImpact::resolvePeriodRange(
            $request->input('period'),
            $request->input('start_date'),
            $request->input('end_date')
        );
        $startDate = $periodRange['start_date'];
        $endDate = $periodRange['end_date'];

        $query = FloodReport::with(['village.district', 'reporter', 'verifier'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('district_id'), function ($q) use ($request) {
                $q->whereHas('village', fn ($vq) => $vq->where('district_id', $request->integer('district_id')));
            })
            ->when($request->filled('village_id'), fn ($q) => $q->where('village_id', $request->integer('village_id')))
            ->when($startDate, fn ($q) => $q->whereDate('created_at', '>=', $startDate))
            ->when($endDate, fn ($q) => $q->whereDate('created_at', '<=', $endDate))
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

    public function exportExcel(Request $request, StyledExcelExportService $excel): StreamedResponse
    {
        $status = $request->input('status');
        $districtId = $request->filled('district_id') ? $request->integer('district_id') : null;
        $villageId = $request->filled('village_id') ? $request->integer('village_id') : null;
        $periodRange = VillageFloodImpact::resolvePeriodRange(
            $request->input('period'),
            $request->input('start_date'),
            $request->input('end_date')
        );
        $startDate = $periodRange['start_date'];
        $endDate = $periodRange['end_date'];

        $reports = FloodReport::with(['village.district', 'reporter', 'verifier'])
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($districtId, fn ($q) => $q->whereHas('village', fn ($vq) => $vq->where('district_id', $districtId)))
            ->when($villageId, fn ($q) => $q->where('village_id', $villageId))
            ->when($startDate, fn ($q) => $q->whereDate('created_at', '>=', (string) $startDate))
            ->when($endDate, fn ($q) => $q->whereDate('created_at', '<=', (string) $endDate))
            ->orderBy('id')
            ->get();

        $reportStats = [];
        foreach ($reports->groupBy('village_id') as $vId => $group) {
            $maxDepth = $group->whereNotNull('verified_depth_cm')->max('verified_depth_cm');
            $reportStats[(int) $vId] = [
                'total' => $group->count(),
                'active' => $group->whereIn('status', [FloodReport::STATUS_TERVERIFIKASI, FloodReport::STATUS_SELESAI])->count(),
                'max_depth_cm' => $maxDepth !== null ? (int) $maxDepth : null,
            ];
        }

        $impactRecords = VillageFloodImpact::with(['village.district'])
            ->when($districtId, fn ($q) => $q->whereHas('village', fn ($vq) => $vq->where('district_id', $districtId)))
            ->when($villageId, fn ($q) => $q->where('village_id', $villageId))
            ->when($startDate, fn ($q) => $q->whereDate('impact_date', '>=', (string) $startDate))
            ->when($endDate, fn ($q) => $q->whereDate('impact_date', '<=', (string) $endDate))
            ->orderByDesc('impact_date')
            ->orderByDesc('id')
            ->get();

        $candidateVillages = Village::select(Village::LIST_COLUMNS)
            ->with('district')
            ->when($districtId, fn ($q) => $q->where('district_id', $districtId))
            ->when($villageId, fn ($q) => $q->where('id', $villageId))
            ->get();

        $severityOrder = ['awas' => 1, 'siaga' => 2, 'waspada' => 3, 'normal' => 4];
        $villagesForSheet = $candidateVillages
            ->filter(function (Village $v) use ($reportStats, $villageId): bool {
                if ($villageId !== null) {
                    return true;
                }

                return isset($reportStats[$v->id])
                    || ((string) $v->official_alert_status !== 'normal')
                    || ((string) ($v->road_access_status ?: Village::ROAD_ACCESS_LANCAR) !== Village::ROAD_ACCESS_LANCAR)
                    || $v->hasReportedFloodImpact()
                    || $v->totalVulnerableCount() > 0;
            })
            ->sort(function (Village $a, Village $b) use ($severityOrder, $reportStats): int {
                $sa = $severityOrder[strtolower((string) $a->official_alert_status)] ?? 4;
                $sb = $severityOrder[strtolower((string) $b->official_alert_status)] ?? 4;
                if ($sa !== $sb) {
                    return $sa <=> $sb;
                }
                $pa = (int) ($a->affected_people_count ?? 0);
                $pb = (int) ($b->affected_people_count ?? 0);
                if ($pa !== $pb) {
                    return $pb <=> $pa;
                }
                $ra = (int) ($reportStats[$a->id]['total'] ?? 0);
                $rb = (int) ($reportStats[$b->id]['total'] ?? 0);
                if ($ra !== $rb) {
                    return $rb <=> $ra;
                }

                return strcmp(($a->district?->name ?? '') . '|' . $a->name, ($b->district?->name ?? '') . '|' . $b->name);
            })
            ->values();

        $filterParts = [];
        if ($districtId) {
            $distName = District::where('id', $districtId)->value('name');
            if ($distName) {
                $filterParts[] = 'Kecamatan: ' . $distName;
            }
        }
        if ($startDate || $endDate) {
            $filterParts[] = 'Periode: ' . $periodRange['label'];
        }
        if ($status && isset(FloodReport::statusLabels()[$status])) {
            $filterParts[] = 'Status Laporan: ' . FloodReport::statusLabels()[$status];
        }
        $filterSummary = $filterParts !== [] ? implode(' · ', $filterParts) : 'Cakupan: Seluruh Kabupaten Sambas (' . $periodRange['label'] . ')';
        $subtitle = "{$filterSummary} · Diunduh: " . now()->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB';

        $sheet1 = ($impactRecords->isNotEmpty() || $startDate !== null || $endDate !== null)
            ? $excel->buildDatedImpactSheet(
                $impactRecords,
                $reportStats,
                'REKAPITULASI DAMPAK BANJIR WILAYAH — BPBD KABUPATEN SAMBAS',
                $subtitle,
            )
            : $excel->buildRegionalImpactSheet(
                $villagesForSheet,
                $reportStats,
                'REKAPITULASI DAMPAK BANJIR WILAYAH — BPBD KABUPATEN SAMBAS',
                $subtitle,
            );

        return $excel->downloadResponse([
            $sheet1,
            $excel->buildReportsDetailSheet(
                $reports,
                'RINCIAN LAPORAN BANJIR WARGA — KABUPATEN SAMBAS',
                $subtitle,
                true,
            ),
        ], 'rekap_banjir_jagesambas.xlsx');
    }
}
