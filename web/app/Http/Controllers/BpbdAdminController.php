<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ManagesEvacuationPosts;
use App\Jobs\SyncBmkgWeatherJob;
use App\Models\AuditLog;
use App\Models\District;
use App\Models\EvacuationPost;
use App\Models\FloodReport;
use App\Models\SusceptibilityModel;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageFloodImpact;
use App\Notifications\BpbdBroadcastNotification;
use App\Notifications\FloodReportStatusChangedNotification;
use App\Notifications\VillageAlertEscalatedNotification;
use App\Services\BigTideService;
use App\Services\BmkgWeatherService;
use App\Services\BpbdEventArchiveService;
use App\Services\BwskHydrologyService;
use App\Services\ClimatologyDataService;
use App\Services\LstmFloodForecastService;
use App\Services\MapCacheService;
use App\Services\SpatialVillageService;
use App\Services\StyledExcelExportService;
use App\Services\WebPushService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BpbdAdminController extends Controller
{
    use ManagesEvacuationPosts;

    public function __construct(private readonly MapCacheService $mapCache) {}

    public function dashboard(
        BmkgWeatherService $bmkg,
        ClimatologyDataService $climatology,
        BigTideService $bigTide,
        BwskHydrologyService $bwsk,
        LstmFloodForecastService $lstm,
        BpbdEventArchiveService $bpbdArchive,
    ): View {
        $villages = Village::select(Village::LIST_COLUMNS)
            ->with('district')
            ->withCount(['floodReports as verified_reports_count' => fn ($q) => $q->where('status', FloodReport::STATUS_TERVERIFIKASI)])
            ->orderByRaw("CASE official_alert_status WHEN 'awas' THEN 1 WHEN 'siaga' THEN 2 WHEN 'waspada' THEN 3 ELSE 4 END")
            ->orderBy('name')
            ->get();

        $districts = District::orderBy('name')->get(['id', 'name']);

        $districtWeather = $bmkg->resolveCurrentDistrictWeatherMap();
        $latestFetchedWib = collect($districtWeather)
            ->sortByDesc('fetched_at')
            ->first()['fetched_at_wib'] ?? null;
        $staleDistricts = collect($districtWeather)->where('is_stale', true)->count();

        $historyPath = public_path('data/bpbd_flood_history_2017_2025.json');
        $historyMtime = is_file($historyPath) ? (string) (@filemtime($historyPath) ?: 0) : '0';
        $floodHistory = is_file($historyPath)
            ? Cache::remember("bpbd_flood_history_2017_2025:{$historyMtime}", 900, static fn () => json_decode((string) file_get_contents($historyPath), true) ?: null)
            : null;

        $kalbarNowcast = $bmkg->fetchKalbarNowcast(allowNetwork: false);
        $bmkgStatus = [
            'districts_covered' => count($districtWeather),
            'latest_fetched_wib' => $latestFetchedWib,
            'stale_districts' => $staleDistricts,
        ];

        $kpis = [
            'total_reports' => FloodReport::count(),
            'pending_reports' => FloodReport::where('status', FloodReport::STATUS_MENUNGGU)->count(),
            'verified_reports' => FloodReport::where('status', FloodReport::STATUS_TERVERIFIKASI)->count(),
            'alert_villages' => Village::whereIn('official_alert_status', ['waspada', 'siaga', 'awas'])->count(),
            'active_operators' => User::where('role', User::ROLE_OPERATOR_DESA)->where('is_active', true)->count(),
        ];

        $climatologyBundle = $climatology->getDashboardBundle();
        $coastalTide = $bigTide->getCurrentSummary();
        $bwskHydrology = $bwsk->publicPayload();
        $lstmForecast = $lstm->getForecastBundle();
        $bpbdDepthSummary = $bpbdArchive->summary();

        $liveYearsByVillage = $this->mapCache->getVerifiedFloodYearsByVillage();
        $villageHistories = $villages
            ->mapWithKeys(fn (Village $v) => [$v->id => $v->combinedFloodHistory($liveYearsByVillage[$v->id] ?? [])])
            ->all();
        $allHistoryYears = collect($villageHistories)->flatMap(fn (array $h) => $h['years'])->all();
        $historyEndYear = Village::floodHistoryEndYear($allHistoryYears);

        $restrictedVillages = $villages->filter(fn (Village $v) => ($v->road_access_status ?: Village::ROAD_ACCESS_LANCAR) !== Village::ROAD_ACCESS_LANCAR)->values();
        $alertVulnerableTotal = $villages
            ->filter(fn (Village $v) => in_array((string) $v->official_alert_status, ['waspada', 'siaga', 'awas'], true))
            ->sum(fn (Village $v) => $v->totalVulnerableCount());
        $vulnerableTotals = [
            'elderly' => (int) $villages->sum('vulnerable_elderly_count'),
            'toddlers' => (int) $villages->sum('vulnerable_toddlers_count'),
            'pregnant' => (int) $villages->sum('vulnerable_pregnant_count'),
            'disabled' => (int) $villages->sum('vulnerable_disabled_count'),
            'grand_total' => (int) $villages->sum(fn (Village $v) => $v->totalVulnerableCount()),
            'villages_reported' => $villages->filter(fn (Village $v) => $v->totalVulnerableCount() > 0 || $v->vulnerable_updated_at !== null)->count(),
            'alert_vulnerable_total' => (int) $alertVulnerableTotal,
        ];
        $fieldOpsSummary = [
            'wajib_perahu_count' => $restrictedVillages->where('road_access_status', Village::ROAD_ACCESS_WAJIB_PERAHU)->count(),
            'terbatas_count' => $restrictedVillages->where('road_access_status', Village::ROAD_ACCESS_TERBATAS)->count(),
            'restricted_villages' => $restrictedVillages,
            'vulnerable_totals' => $vulnerableTotals,
            'impact_totals' => [
                'houses' => (int) $villages->sum('affected_houses_count'),
                'kk' => (int) $villages->sum('affected_kk_count'),
                'people' => (int) $villages->sum('affected_people_count'),
                'villages_reported' => $villages->filter(fn (Village $v) => $v->hasReportedFloodImpact())->count(),
                'history_impacts_count' => VillageFloodImpact::count(),
            ],
        ];

        $activeImpactsByVillage = VillageFloodImpact::where('status', VillageFloodImpact::STATUS_AKTIF)
            ->orderByDesc('impact_date')
            ->orderByDesc('id')
            ->get()
            ->unique('village_id')
            ->keyBy('village_id');

        return view('bpbd.dashboard', compact(
            'villages',
            'districts',
            'kpis',
            'floodHistory',
            'villageHistories',
            'historyEndYear',
            'bmkgStatus',
            'kalbarNowcast',
            'climatologyBundle',
            'coastalTide',
            'bwskHydrology',
            'lstmForecast',
            'bpbdDepthSummary',
            'fieldOpsSummary',
            'activeImpactsByVillage'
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
        ]);
    }

    public function syncBmkg(Request $request): RedirectResponse
    {
        if (! Cache::add(SyncBmkgWeatherJob::LOCK_KEY, $request->user()->id, 300)) {
            return redirect()
                ->route('bpbd.dashboard')
                ->with('info', 'Sinkronisasi cuaca BMKG sedang berjalan di latar belakang. Mohon tunggu beberapa saat.');
        }

        SyncBmkgWeatherJob::dispatch($request->user()->id);

        return redirect()
            ->route('bpbd.dashboard')
            ->with('success', 'Sinkronisasi cuaca BMKG dijadwalkan di latar belakang dan akan memperbarui data 19 kecamatan.');
    }

    public function syncLstm(Request $request, LstmFloodForecastService $lstm): RedirectResponse
    {
        try {
            $bundle = $lstm->refreshLiveForecast();
            $notifiedCount = $lstm->dispatchEscalationAlerts($bundle);
            AuditLog::record(
                $request->user()->id,
                'bpbd_sync_lstm_forecast',
                "Admin BPBD memperbarui prakiraan banjir kiriman LSTM t+1..t+3 (origin {$bundle['origin_date']}, status {$bundle['overall_status_code']})",
                null,
                [
                    'origin_date' => $bundle['origin_date'],
                    'overall_status_code' => $bundle['overall_status_code'],
                    'overall_risk_pct' => $bundle['overall_risk_pct'],
                    'officers_notified' => $notifiedCount,
                ]
            );
            $this->mapCache->flushPublicMapCache();

            return redirect()
                ->route('bpbd.dashboard')
                ->with('success', "Prakiraan LSTM banjir kiriman 3 hari diperbarui (Origin {$bundle['origin_date']} · Status " . strtoupper($bundle['overall_status_code']) . ').');
        } catch (\Throwable $e) {
            return redirect()
                ->route('bpbd.dashboard')
                ->with('info', 'Sinkronisasi live Copernicus GloFAS belum berhasil; sistem tetap memakai baseline lokal (' . $e->getMessage() . ').');
        }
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

    public function updateFloodImpact(Request $request, Village $village): RedirectResponse
    {
        $this->normalizeNumericInputs($request, [
            'affected_houses_count',
            'affected_kk_count',
            'affected_people_count',
            'evacuees_count',
        ]);

        $data = $request->validate([
            'impact_date' => ['nullable', 'date'],
            'affected_houses_count' => ['required', 'integer', 'min:0', 'max:500000'],
            'affected_kk_count' => ['required', 'integer', 'min:0', 'max:500000'],
            'affected_people_count' => ['required', 'integer', 'min:0', 'max:500000'],
            'evacuees_count' => ['nullable', 'integer', 'min:0', 'max:500000'],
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

    public function modelAi(
        LstmFloodForecastService $lstm,
        BpbdEventArchiveService $bpbdArchive,
    ): View {
        $models = SusceptibilityModel::with('publisher')->latest()->get();
        $publishedModel = $models->firstWhere('status', 'published') ?? $models->first();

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

        $lstmModel = $lstm->modelEvaluationPayload();
        $lstmForecast = $lstm->getForecastBundle();
        $bpbdEventsSummary = $bpbdArchive->summary();

        return view('bpbd.model-ai', compact(
            'models',
            'publishedModel',
            'krbValidation',
            'bpbdValidation',
            'krbVillages',
            'lstmModel',
            'lstmForecast',
            'bpbdEventsSummary'
        ));
    }

    public function storeModel(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'version' => ['required', 'string', 'max:60', 'unique:susceptibility_models,version'],
            'algorithm' => ['required', 'string', 'max:120'],
            'trained_at' => ['nullable', 'date'],
            'dataset_info' => ['nullable', 'string', 'max:2000'],
            'auc_roc' => ['nullable', 'numeric', 'between:0,1'],
            'f1_score' => ['nullable', 'numeric', 'between:0,1'],
            'accuracy' => ['nullable', 'numeric', 'between:0,1'],
            'note' => ['nullable', 'string', 'max:500'],
            'metrics_json' => ['nullable', 'string'],
            'feature_importance_json' => ['nullable', 'string'],
            'layer_file' => ['nullable', 'file', 'max:20480'],
        ]);

        $metrics = [];
        if (! empty($data['metrics_json'])) {
            $decodedMetrics = json_decode($data['metrics_json'], true);
            if (! is_array($decodedMetrics)) {
                return back()->withInput()->withErrors(['metrics_json' => 'Format JSON metrik tidak valid.']);
            }
            $metrics = $decodedMetrics;
        }
        foreach (['auc_roc', 'f1_score', 'accuracy'] as $metricKey) {
            if (isset($data[$metricKey]) && $data[$metricKey] !== '') {
                $metrics[$metricKey] = (float) $data[$metricKey];
            }
        }
        if (! empty($data['note'])) {
            $metrics['note'] = $data['note'];
        }

        $featureImportance = [];
        if (! empty($data['feature_importance_json'])) {
            $decodedFeatures = json_decode($data['feature_importance_json'], true);
            if (! is_array($decodedFeatures)) {
                return back()->withInput()->withErrors(['feature_importance_json' => 'Format JSON feature importance tidak valid.']);
            }
            $featureImportance = $decodedFeatures;
        }

        $layerFilePath = null;
        if ($request->hasFile('layer_file')) {
            $file = $request->file('layer_file');
            $ext = strtolower((string) $file->getClientOriginalExtension());
            if (! in_array($ext, ['geojson', 'json'], true)) {
                return back()->withInput()->withErrors(['layer_file' => 'Berkas layer harus berekstensi .geojson atau .json.']);
            }

            $raw = (string) @file_get_contents($file->getRealPath());
            $decodedGeo = json_decode($raw, true);
            if (! is_array($decodedGeo) || json_last_error() !== JSON_ERROR_NONE) {
                return back()->withInput()->withErrors(['layer_file' => 'Isi berkas GeoJSON tidak valid.']);
            }

            $safeName = Str::slug($data['version']) . '-' . Str::random(6) . '.geojson';
            Storage::disk('local')->put("models/{$safeName}", $raw);
            $layerFilePath = "models/{$safeName}";
        }

        $model = SusceptibilityModel::create([
            'version' => $data['version'],
            'algorithm' => $data['algorithm'],
            'trained_at' => $data['trained_at'] ?? now(),
            'dataset_info' => $data['dataset_info'] ?? null,
            'metrics_json' => $metrics,
            'feature_importance_json' => $featureImportance,
            'layer_file_path' => $layerFilePath,
            'status' => 'draft',
        ]);

        AuditLog::record(
            $request->user()->id,
            'create_susceptibility_model',
            "Menambahkan draf model kerawanan {$model->version} ({$model->algorithm})",
            $model
        );

        return redirect()->route('bpbd.model-ai')->with('success', "Draf model {$model->version} berhasil disimpan.");
    }

    public function publishModel(Request $request, SusceptibilityModel $model): RedirectResponse
    {
        DB::transaction(function () use ($request, $model): void {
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
        });

        $this->mapCache->flushPublicMapCache();

        return redirect()->route('bpbd.model-ai')->with('success', "Model {$model->version} berhasil dipublikasikan ke Peta Publik.");
    }

    public function operators(): View
    {
        $operators = User::with(['village' => fn ($q) => $q->select(['id', 'district_id', 'code_adm4', 'name'])->with('district')])
            ->whereIn('role', [User::ROLE_OPERATOR_DESA, User::ROLE_ADMIN_BPBD])
            ->orderBy('role')
            ->orderBy('name')
            ->get();

        $villages = Village::select(['id', 'district_id', 'code_adm4', 'name'])->with('district')->orderBy('name')->get();

        return view('bpbd.operator', compact('operators', 'villages'));
    }

    public function createOperator(): View
    {
        $villages = Village::select(['id', 'district_id', 'code_adm4', 'name'])->with('district')->orderBy('name')->get();

        $registrationCodes = [
            User::ROLE_OPERATOR_DESA => SystemSetting::registrationCodeForRole(User::ROLE_OPERATOR_DESA),
            User::ROLE_ADMIN_BPBD => SystemSetting::registrationCodeForRole(User::ROLE_ADMIN_BPBD),
        ];

        return view('bpbd.operator-create', compact('villages', 'registrationCodes'));
    }

    public function storeOperator(Request $request): RedirectResponse
    {
        $role = (string) $request->input('role', User::ROLE_OPERATOR_DESA);

        $request->merge([
            'email' => strtolower(trim((string) $request->input('email', ''))),
            'phone' => User::normalizePhone($request->input('phone')),
        ]);

        $data = $request->validate([
            'role' => ['nullable', 'in:' . User::ROLE_OPERATOR_DESA . ',' . User::ROLE_ADMIN_BPBD],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30', 'unique:users,phone'],
            'village_id' => $role === User::ROLE_OPERATOR_DESA ? ['required', 'exists:villages,id'] : ['nullable', 'exists:villages,id'],
            'officer_id' => ['nullable', 'string', 'max:60', 'unique:users,officer_id'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $targetRole = $data['role'] ?? User::ROLE_OPERATOR_DESA;
        $village = $targetRole === User::ROLE_OPERATOR_DESA
            ? Village::findOrFail($data['village_id'])
            : null;

        $officerId = ! empty($data['officer_id'])
            ? strtoupper(trim($data['officer_id']))
            : User::generateUniqueOfficerId($targetRole, $village);

        $operator = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'email_verified_at' => now(),
            'phone' => $data['phone'] ?? null,
            'village_id' => $targetRole === User::ROLE_OPERATOR_DESA ? $village?->id : null,
            'role' => $targetRole,
            'officer_id' => $officerId,
            'password' => $data['password'],
            'is_active' => true,
        ]);

        AuditLog::record(
            $request->user()->id,
            $targetRole === User::ROLE_ADMIN_BPBD ? 'create_admin_bpbd' : 'create_operator_desa',
            "Menambahkan akun {$operator->roleLabel()} {$operator->name} (ID: {$officerId})",
            $operator
        );

        return redirect()->route('bpbd.operator.create')->with('success', "Akun {$operator->roleLabel()} {$operator->name} berhasil dibuat dengan ID Petugas: {$officerId}.");
    }

    public function updateOperator(Request $request, User $user): RedirectResponse
    {
        $this->ensureOfficerUser($user);

        $targetRole = (string) $request->input('role', $user->role);

        $request->merge([
            'email' => strtolower(trim((string) $request->input('email', ''))),
            'phone' => User::normalizePhone($request->input('phone')),
        ]);

        $data = $request->validate([
            'role' => ['nullable', 'in:' . User::ROLE_OPERATOR_DESA . ',' . User::ROLE_ADMIN_BPBD],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30', Rule::unique('users', 'phone')->ignore($user->id)],
            'village_id' => $targetRole === User::ROLE_OPERATOR_DESA ? ['required', 'exists:villages,id'] : ['nullable', 'exists:villages,id'],
            'officer_id' => ['nullable', 'string', 'max:60', Rule::unique('users', 'officer_id')->ignore($user->id)],
        ]);

        $previousRole = $user->role;
        $previousVillageId = $user->village_id;
        $finalRole = $data['role'] ?? $user->role;
        if ((int) $user->id === (int) $request->user()->id && $finalRole !== User::ROLE_ADMIN_BPBD) {
            return back()->with('error', 'Anda tidak dapat menurunkan peran akun Anda sendiri.');
        }

        $villageId = $finalRole === User::ROLE_OPERATOR_DESA ? $data['village_id'] : null;
        $officerId = ! empty($data['officer_id'])
            ? strtoupper(trim($data['officer_id']))
            : $user->officer_id;

        $user->update([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'role' => $finalRole,
            'village_id' => $villageId,
            'officer_id' => $officerId,
        ]);

        $roleChanged = $previousRole !== $finalRole;
        $villageChanged = ($previousVillageId !== null ? (int) $previousVillageId : null) !== ($villageId !== null ? (int) $villageId : null);
        if ($roleChanged || $villageChanged) {
            $user->revokeActiveSessions();
        }

        AuditLog::record(
            $request->user()->id,
            'update_operator',
            "Memperbarui data petugas {$user->name} ({$user->roleLabel()})",
            $user
        );

        return redirect()->route('bpbd.operator')->with('success', "Data petugas {$user->name} berhasil diperbarui.");
    }

    public function toggleOperatorActive(Request $request, User $user): RedirectResponse
    {
        $this->ensureOfficerUser($user);

        if ((int) $user->id === (int) $request->user()->id) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $user->update(['is_active' => ! $user->is_active]);
        if (! $user->is_active) {
            $user->revokeActiveSessions();
        }
        $stateText = $user->is_active ? 'mengaktifkan' : 'menonaktifkan';

        AuditLog::record(
            $request->user()->id,
            'toggle_operator_active',
            "Admin BPBD {$stateText} akun petugas {$user->name}",
            $user,
            ['is_active' => $user->is_active]
        );

        return redirect()->route('bpbd.operator')->with('success', "Status akun {$user->name} berhasil diubah menjadi " . ($user->is_active ? 'Aktif' : 'Nonaktif') . '.');
    }

    public function resetOperatorPassword(Request $request, User $user): RedirectResponse
    {
        $this->ensureOfficerUser($user);

        $rules = ['required', 'string', 'min:8'];
        if ($request->has('password_confirmation')) {
            $rules[] = 'confirmed';
        }

        $data = $request->validate([
            'password' => $rules,
        ]);

        $user->update(['password' => $data['password']]);
        $user->revokeActiveSessions();

        AuditLog::record(
            $request->user()->id,
            'reset_operator_password',
            "Mereset kata sandi akun petugas {$user->name}",
            $user
        );

        return redirect()->route('bpbd.operator')->with('success', "Kata sandi untuk {$user->name} berhasil direset.");
    }

    public function updateRegistrationCode(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'role' => ['required', 'in:' . User::ROLE_OPERATOR_DESA . ',' . User::ROLE_ADMIN_BPBD],
            'action' => ['required', 'in:save,rotate,disable'],
            'code' => ['required_if:action,save', 'nullable', 'string', 'min:6', 'max:60'],
        ], [
            'code.required_if' => 'Kode undangan wajib diisi jika memilih Simpan.',
            'code.min' => 'Kode undangan minimal terdiri dari 6 karakter.',
        ]);

        $role = $data['role'];
        $action = $data['action'];
        $roleLabel = $role === User::ROLE_ADMIN_BPBD ? 'Admin BPBD' : 'Operator Desa';
        $actorId = $request->user()->id;

        if ($action === 'save') {
            SystemSetting::setRegistrationCodeForRole($role, (string) $data['code'], $actorId);
            AuditLog::record($actorId, 'update_registration_code', "Admin BPBD memperbarui kode undangan registrasi {$roleLabel}.");

            return redirect()->route('bpbd.operator.create')->with('success', "Kode undangan {$roleLabel} berhasil diperbarui.");
        }

        if ($action === 'rotate') {
            $newCode = SystemSetting::generateRandomRegistrationCode($role);
            SystemSetting::setRegistrationCodeForRole($role, $newCode, $actorId);
            AuditLog::record($actorId, 'rotate_registration_code', "Admin BPBD mengacak ulang kode undangan registrasi {$roleLabel}.");

            return redirect()->route('bpbd.operator.create')->with('success', "Kode undangan {$roleLabel} berhasil diacak ulang: {$newCode}");
        }

        SystemSetting::setRegistrationCodeForRole($role, '', $actorId);
        AuditLog::record($actorId, 'disable_registration_code', "Admin BPBD menonaktifkan sementara pendaftaran mandiri {$roleLabel}.");

        return redirect()->route('bpbd.operator.create')->with('success', "Pendaftaran mandiri {$roleLabel} telah dinonaktifkan sementara.");
    }

    public function auditLog(): View
    {
        $logs = AuditLog::with(['user.village' => fn ($q) => $q->select(['id', 'district_id', 'code_adm4', 'name'])])
            ->latest()
            ->paginate(30);

        return view('bpbd.audit-log', compact('logs'));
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

    /**
     * Peta Sebaran Multi-Layer Kabupaten Sambas untuk Admin BPBD
     */
    public function peta(BwskHydrologyService $bwsk): View
    {
        $districts = $this->mapCache->getDistrictsWithVillages();
        $publishedModel = $this->mapCache->getPublishedModel();
        $totalReports = FloodReport::count();
        $verifiedReports = FloodReport::where('status', FloodReport::STATUS_TERVERIFIKASI)->count();
        $totalPosts = EvacuationPost::count();

        $posts = EvacuationPost::with(['village' => fn ($q) => $q->select(['id', 'district_id', 'name'])->with('district:id,name')])
            ->where('status', '!=', 'nonaktif')
            ->get();

        $verifiedReportMarkers = FloodReport::with(['village' => fn ($q) => $q->select(['id', 'district_id', 'name'])->with('district:id,name')])
            ->activeOnMap()
            ->latest('verified_at')
            ->get();

        $rasterBounds = SpatialVillageService::rasterBounds();
        $bwskHydrology = $bwsk->publicPayload();
        $liveYearsByVillage = $this->mapCache->getVerifiedFloodYearsByVillage();
        $historyEndYear = Village::floodHistoryEndYear();

        return view('bpbd.peta', compact(
            'districts',
            'publishedModel',
            'totalReports',
            'verifiedReports',
            'totalPosts',
            'posts',
            'verifiedReportMarkers',
            'rasterBounds',
            'bwskHydrology',
            'liveYearsByVillage',
            'historyEndYear'
        ));
    }

    /**
     * Manajemen Posko & Wilayah Se-Kabupaten Sambas
     */
    public function poskoIndex(): View
    {
        $districts = $this->mapCache->getDistrictsWithVillages();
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
        $data = $this->validatePosko($request);

        $post = EvacuationPost::create([
            'village_id' => $data['village_id'],
            'name' => $data['name'],
            'address' => $data['address'] ?? null,
            'phone' => $data['phone'] ?? null,
            'latitude' => $data['latitude'],
            'longitude' => $data['longitude'],
            'capacity' => $data['capacity'],
            'occupancy' => $data['occupancy'],
            'status' => $data['status'],
            'facilities_json' => $this->parseFacilities($request->input('facilities')),
            'updated_by' => $request->user()->id,
        ]);

        AuditLog::record(
            $request->user()->id,
            'create_evacuation_post_bpbd',
            "Admin BPBD menambahkan posko evakuasi {$post->name}",
            $post
        );

        $this->mapCache->flushPublicMapCache();
        FloodReport::flushPublicCaches($post->village_id);

        return redirect()->route('bpbd.posko')->with('success', "Posko {$post->name} berhasil disimpan.");
    }

    public function poskoUpdate(Request $request, EvacuationPost $evacuationPost): RedirectResponse
    {
        $data = $this->validatePosko($request, requireVillage: false, isUpdate: true);

        $evacuationPost->update([
            'village_id' => $data['village_id'] ?? $evacuationPost->village_id,
            'name' => $data['name'] ?? $evacuationPost->name,
            'address' => array_key_exists('address', $data) ? $data['address'] : $evacuationPost->address,
            'phone' => array_key_exists('phone', $data) ? $data['phone'] : $evacuationPost->phone,
            'latitude' => $data['latitude'] ?? $evacuationPost->latitude,
            'longitude' => $data['longitude'] ?? $evacuationPost->longitude,
            'capacity' => $data['capacity'],
            'occupancy' => $data['occupancy'],
            'status' => $data['status'],
            'facilities_json' => $request->has('facilities')
                ? $this->parseFacilities($request->input('facilities'))
                : $evacuationPost->facilities_json,
            'updated_by' => $request->user()->id,
        ]);

        AuditLog::record(
            $request->user()->id,
            'update_evacuation_post_bpbd',
            "Admin BPBD memperbarui posko evakuasi {$evacuationPost->name}",
            $evacuationPost
        );

        $this->mapCache->flushPublicMapCache();
        FloodReport::flushPublicCaches($evacuationPost->village_id);

        return redirect()->route('bpbd.posko')->with('success', "Posko {$evacuationPost->name} berhasil diperbarui.");
    }

    public function poskoDestroy(Request $request, EvacuationPost $evacuationPost): RedirectResponse
    {
        $name = $evacuationPost->name;
        $postId = $evacuationPost->id;
        $villageId = $evacuationPost->village_id;
        $evacuationPost->delete();

        AuditLog::record(
            $request->user()->id,
            'delete_evacuation_post_bpbd',
            "Admin BPBD menghapus posko evakuasi {$name} (ID: {$postId})",
            null,
            ['evacuation_post_id' => $postId]
        );

        $this->mapCache->flushPublicMapCache();
        FloodReport::flushPublicCaches($villageId);

        return redirect()->route('bpbd.posko')->with('success', "Posko {$name} berhasil dihapus.");
    }

    private function ensureOfficerUser(User $user): void
    {
        if (! in_array($user->role, [User::ROLE_OPERATOR_DESA, User::ROLE_ADMIN_BPBD], true)) {
            abort(404);
        }
    }

    /**
     * Kirim notifikasi / peringatan dini manual oleh Admin BPBD.
     */
    public function broadcastNotification(Request $request, WebPushService $webPush): RedirectResponse
    {
        $validated = $request->validate([
            'severity' => ['required', Rule::in(['info', 'waspada', 'siaga', 'awas'])],
            'target_scope' => ['required', Rule::in(['all', 'operators', 'district', 'village'])],
            'district_id' => ['nullable', 'integer', 'exists:districts,id', 'required_if:target_scope,district'],
            'village_id' => ['nullable', 'integer', 'exists:villages,id', 'required_if:target_scope,village'],
            'title' => ['required', 'string', 'min:4', 'max:140'],
            'message' => ['required', 'string', 'min:8', 'max:1000'],
            'action_url' => ['nullable', 'string', Rule::in(['', '/', '/posko-evakuasi', '/panduan-siaga'])],
        ]);

        $scope = $validated['target_scope'];
        $targetLabel = 'Seluruh Pengguna Aktif';
        $actionUrl = ! empty($validated['action_url']) ? $validated['action_url'] : null;

        $recipientQuery = User::where('is_active', true);

        if ($scope === 'operators') {
            $recipientQuery->where('role', User::ROLE_OPERATOR_DESA);
            $targetLabel = 'Seluruh Operator Desa';
        } elseif ($scope === 'district') {
            $district = District::findOrFail((int) $validated['district_id']);
            $villageIds = Village::where('district_id', $district->id)->pluck('id');
            $recipientQuery->where(function ($q) use ($villageIds) {
                $q->whereIn('village_id', $villageIds)
                    ->orWhere('role', User::ROLE_ADMIN_BPBD);
            });
            $targetLabel = 'Kec. ' . $district->name;
        } elseif ($scope === 'village') {
            $village = Village::with('district')->findOrFail((int) $validated['village_id']);
            $recipientQuery->where(function ($q) use ($village) {
                $q->where('village_id', $village->id)
                    ->orWhere('role', User::ROLE_ADMIN_BPBD);
            });
            $targetLabel = 'Desa ' . $village->name . ($village->district ? ' (Kec. ' . $village->district->name . ')' : '');
            $actionUrl = $actionUrl ?: route('public.map', ['village_id' => $village->id], false);
        }

        $recipients = $recipientQuery->get();

        if ($recipients->isNotEmpty()) {
            Notification::send($recipients, new BpbdBroadcastNotification(
                severity: $validated['severity'],
                title: trim($validated['title']),
                message: trim($validated['message']),
                senderName: $request->user()->name,
                targetLabel: $targetLabel,
                actionUrl: $actionUrl,
            ));
            if (in_array($validated['severity'], ['waspada', 'siaga', 'awas'], true)) {
                $webPush->sendToUsers($recipients, [
                    'title' => '[' . strtoupper($validated['severity']) . '] ' . trim($validated['title']),
                    'body' => mb_substr(trim($validated['message']), 0, 180),
                    'url' => $actionUrl ?: '/notifikasi',
                    'tag' => 'bpbd-broadcast',
                    'severity' => $validated['severity'],
                ]);
            }
        }

        AuditLog::record(
            $request->user()->id,
            'bpbd_broadcast_notification',
            "Kirim notifikasi BPBD [{$validated['severity']}] ke {$targetLabel} ({$recipients->count()} penerima): {$validated['title']}",
            null,
            [
                'severity' => $validated['severity'],
                'target_scope' => $scope,
                'target_label' => $targetLabel,
                'recipients_count' => $recipients->count(),
                'title' => trim($validated['title']),
            ]
        );

        return redirect()
            ->route('notifications.index')
            ->with('success', "Notifikasi \"{$validated['title']}\" berhasil dikirim ke {$recipients->count()} akun ({$targetLabel}).");
    }
}
