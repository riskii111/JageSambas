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
use App\Notifications\BpbdBroadcastNotification;
use App\Services\BigTideService;
use App\Services\BmkgWeatherService;
use App\Services\BwskHydrologyService;
use App\Services\ClimatologyDataService;
use App\Services\MapCacheService;
use App\Services\SpatialVillageService;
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

        $kalbarNowcast = $bmkg->fetchKalbarNowcast();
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

        $liveYearsByVillage = $this->mapCache->getVerifiedFloodYearsByVillage();
        $villageHistories = $villages
            ->mapWithKeys(fn (Village $v) => [$v->id => $v->combinedFloodHistory($liveYearsByVillage[$v->id] ?? [])])
            ->all();
        $allHistoryYears = collect($villageHistories)->flatMap(fn (array $h) => $h['years'])->all();
        $historyEndYear = Village::floodHistoryEndYear($allHistoryYears);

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
            'bwskHydrology'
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
    public function broadcastNotification(Request $request): RedirectResponse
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

            (clone $recipientQuery)
                ->orderBy('id')
                ->chunkById(200, fn ($chunk) => Notification::send($chunk, $notification));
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
