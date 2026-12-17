<?php

namespace App\Http\Controllers;

use App\Jobs\SendBpbdBroadcastJob;
use App\Jobs\SyncBmkgWeatherJob;
use App\Models\AuditLog;
use App\Models\District;
use App\Models\EvacuationPost;
use App\Models\FloodReport;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageFloodImpact;
use App\Notifications\BpbdBroadcastNotification;
use App\Services\BigTideService;
use App\Services\BmkgWeatherService;
use App\Services\BpbdEventArchiveService;
use App\Services\BwskHydrologyService;
use App\Services\ClimatologyDataService;
use App\Services\LstmFloodForecastService;
use App\Services\MapCacheService;
use App\Services\SpatialVillageService;
use App\Services\WebPushService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BpbdAdminController extends Controller
{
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
        $bpbd2026Summary = $bpbdArchive->summary2026();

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
                'posko_occupancy' => (int) EvacuationPost::where('status', '!=', 'nonaktif')->sum('occupancy'),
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
            'bpbd2026Summary',
            'fieldOpsSummary',
            'activeImpactsByVillage'
        ));
    }

    public function kontrolDesa(): View
    {
        $villages = Village::select(Village::LIST_COLUMNS)
            ->with('district')
            ->withCount(['floodReports as verified_reports_count' => fn ($q) => $q->where('status', FloodReport::STATUS_TERVERIFIKASI)])
            ->orderByRaw("CASE official_alert_status WHEN 'awas' THEN 1 WHEN 'siaga' THEN 2 WHEN 'waspada' THEN 3 ELSE 4 END")
            ->orderBy('name')
            ->get();

        $districts = District::orderBy('name')->get(['id', 'name']);

        $liveYearsByVillage = $this->mapCache->getVerifiedFloodYearsByVillage();
        $villageHistories = $villages
            ->mapWithKeys(fn (Village $v) => [$v->id => $v->combinedFloodHistory($liveYearsByVillage[$v->id] ?? [])])
            ->all();
        $allHistoryYears = collect($villageHistories)->flatMap(fn (array $h) => $h['years'])->all();
        $historyEndYear = Village::floodHistoryEndYear($allHistoryYears);

        $restrictedVillages = $villages->filter(fn (Village $v) => ($v->road_access_status ?: Village::ROAD_ACCESS_LANCAR) !== Village::ROAD_ACCESS_LANCAR)->values();
        $statusCounts = [
            'awas' => $villages->where('official_alert_status', 'awas')->count(),
            'siaga' => $villages->where('official_alert_status', 'siaga')->count(),
            'waspada' => $villages->where('official_alert_status', 'waspada')->count(),
            'attention' => $villages->whereIn('official_alert_status', ['awas', 'siaga', 'waspada'])->count(),
        ];

        $fieldOpsSummary = [
            'wajib_perahu_count' => $restrictedVillages->where('road_access_status', Village::ROAD_ACCESS_WAJIB_PERAHU)->count(),
            'terbatas_count' => $restrictedVillages->where('road_access_status', Village::ROAD_ACCESS_TERBATAS)->count(),
            'restricted_villages' => $restrictedVillages,
            'impact_totals' => [
                'houses' => (int) $villages->sum('affected_houses_count'),
                'kk' => (int) $villages->sum('affected_kk_count'),
                'people' => (int) $villages->sum('affected_people_count'),
                'villages_reported' => $villages->filter(fn (Village $v) => $v->hasReportedFloodImpact())->count(),
            ],
        ];

        $activeImpactsByVillage = VillageFloodImpact::where('status', VillageFloodImpact::STATUS_AKTIF)
            ->orderByDesc('impact_date')
            ->orderByDesc('id')
            ->get()
            ->unique('village_id')
            ->keyBy('village_id');

        return view('bpbd.kontrol-desa', compact(
            'villages',
            'districts',
            'villageHistories',
            'historyEndYear',
            'statusCounts',
            'fieldOpsSummary',
            'activeImpactsByVillage'
        ));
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

    public function auditLog(): View
    {
        $logs = AuditLog::with(['user.village' => fn ($q) => $q->select(['id', 'district_id', 'code_adm4', 'name'])])
            ->latest()
            ->paginate(30);

        return view('bpbd.audit-log', compact('logs'));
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
        $districtId = $scope === 'district' ? (int) $validated['district_id'] : null;
        $villageId = $scope === 'village' ? (int) $validated['village_id'] : null;
        $targetLabel = 'Seluruh Pengguna Aktif';
        $actionUrl = ! empty($validated['action_url']) ? $validated['action_url'] : null;

        $recipientQuery = User::where('is_active', true);

        if ($scope === 'operators') {
            $recipientQuery->where('role', User::ROLE_OPERATOR_DESA);
            $targetLabel = 'Seluruh Operator Desa';
        } elseif ($scope === 'district') {
            $district = District::findOrFail($districtId);
            $villageIds = Village::where('district_id', $district->id)->pluck('id');
            $recipientQuery->where(function ($q) use ($villageIds) {
                $q->whereIn('village_id', $villageIds)
                    ->orWhere('role', User::ROLE_ADMIN_BPBD);
            });
            $targetLabel = 'Kec. ' . $district->name;
        } elseif ($scope === 'village') {
            $village = Village::with('district')->findOrFail($villageId);
            $recipientQuery->where(function ($q) use ($village) {
                $q->where('village_id', $village->id)
                    ->orWhere('role', User::ROLE_ADMIN_BPBD);
            });
            $targetLabel = 'Desa ' . $village->name . ($village->district ? ' (Kec. ' . $village->district->name . ')' : '');
            $actionUrl = $actionUrl ?: route('public.map', ['village_id' => $village->id], false);
        }

        $title = trim($validated['title']);
        $message = trim($validated['message']);
        $recipientCount = (clone $recipientQuery)->count();
        $queued = $recipientCount > 50;

        if ($queued) {
            SendBpbdBroadcastJob::dispatch(
                $validated['severity'],
                $title,
                $message,
                $request->user()->name,
                $targetLabel,
                $actionUrl,
                $scope,
                $districtId,
                $villageId,
            );
        } elseif ($recipientCount > 0) {
            $notification = new BpbdBroadcastNotification(
                severity: $validated['severity'],
                title: $title,
                message: $message,
                senderName: $request->user()->name,
                targetLabel: $targetLabel,
                actionUrl: $actionUrl,
            );
            $sendPush = in_array($validated['severity'], ['waspada', 'siaga', 'awas'], true);
            $pushPayload = $sendPush ? [
                'title' => '[' . strtoupper($validated['severity']) . '] ' . $title,
                'body' => mb_substr($message, 0, 180),
                'url' => $actionUrl ?: '/notifikasi',
                'tag' => 'bpbd-broadcast',
                'severity' => $validated['severity'],
            ] : [];

            (clone $recipientQuery)
                ->orderBy('id')
                ->chunkById(200, function ($chunk) use ($notification, $sendPush, $webPush, $pushPayload): void {
                    Notification::send($chunk, $notification);
                    if ($sendPush) {
                        $webPush->sendToUsers($chunk, $pushPayload);
                    }
                });
        }

        AuditLog::record(
            $request->user()->id,
            'bpbd_broadcast_notification',
            "Kirim notifikasi BPBD [{$validated['severity']}] ke {$targetLabel} ({$recipientCount} penerima): {$title}",
            null,
            [
                'severity' => $validated['severity'],
                'target_scope' => $scope,
                'target_label' => $targetLabel,
                'recipients_count' => $recipientCount,
                'queued' => $queued,
                'title' => $title,
            ]
        );

        $flashMessage = $queued
            ? "Pengiriman notifikasi \"{$title}\" dijadwalkan di latar belakang ke {$recipientCount} akun ({$targetLabel})."
            : "Notifikasi \"{$title}\" berhasil dikirim ke {$recipientCount} akun ({$targetLabel}).";

        return redirect()
            ->route('notifications.index')
            ->with('success', $flashMessage);
    }
}
