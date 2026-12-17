<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\FloodReport;
use App\Models\PushSubscription;
use App\Notifications\BmkgEarlyWarningNotification;
use App\Notifications\BpbdBroadcastNotification;
use App\Notifications\FloodReportStatusChangedNotification;
use App\Notifications\FloodReportSubmittedNotification;
use App\Notifications\LstmFloodWarningNotification;
use App\Notifications\OperatorFieldActionNotification;
use App\Notifications\VillageAlertEscalatedNotification;
use App\Services\MapCacheService;
use App\Services\WebPushService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function __construct(private readonly MapCacheService $mapCache) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $activeFilter = (string) $request->query('filter', 'all');
        if (! in_array($activeFilter, ['all', 'unread', 'early_warning', 'report'], true)) {
            $activeFilter = 'all';
        }

        $earlyWarningTypes = [
            VillageAlertEscalatedNotification::class,
            BmkgEarlyWarningNotification::class,
            BpbdBroadcastNotification::class,
            LstmFloodWarningNotification::class,
        ];
        $reportTypes = [
            FloodReportSubmittedNotification::class,
            FloodReportStatusChangedNotification::class,
            OperatorFieldActionNotification::class,
        ];

        $ewPlaceholders = implode(', ', array_fill(0, count($earlyWarningTypes), '?'));
        $reportPlaceholders = implode(', ', array_fill(0, count($reportTypes), '?'));

        $agg = $user->notifications()
            ->reorder()
            ->toBase()
            ->selectRaw(
                "COUNT(*) AS all_count,
                 COALESCE(SUM(CASE WHEN read_at IS NULL THEN 1 ELSE 0 END), 0) AS unread_count,
                 COALESCE(SUM(CASE WHEN type IN ({$ewPlaceholders}) THEN 1 ELSE 0 END), 0) AS early_warning_count,
                 COALESCE(SUM(CASE WHEN type IN ({$reportPlaceholders}) THEN 1 ELSE 0 END), 0) AS report_count",
                [...$earlyWarningTypes, ...$reportTypes]
            )
            ->first();

        $counts = [
            'all' => (int) ($agg->all_count ?? 0),
            'unread' => (int) ($agg->unread_count ?? 0),
            'early_warning' => (int) ($agg->early_warning_count ?? 0),
            'report' => (int) ($agg->report_count ?? 0),
        ];

        $query = $user->notifications()->latest();
        if ($activeFilter === 'unread') {
            $query->whereNull('read_at');
        } elseif ($activeFilter === 'early_warning') {
            $query->whereIn('type', $earlyWarningTypes);
        } elseif ($activeFilter === 'report') {
            $query->whereIn('type', $reportTypes);
        }

        $notifications = $query->paginate(20)->withQueryString();
        $unreadCount = $counts['unread'];

        $districts = collect();
        $villages = collect();
        $recentBroadcasts = collect();
        $operatorReports = collect();

        if ($user->isAdminBpbd()) {
            $districts = $this->mapCache->getDistrictsWithVillages();
            $villages = $districts->flatMap(fn ($d) => $d->villages)->values();
            $recentBroadcasts = AuditLog::with('user')
                ->where('action', 'bpbd_broadcast_notification')
                ->latest('created_at')
                ->limit(5)
                ->get();
        } elseif ($user->isOperatorDesa() && $user->village_id) {
            $operatorReports = FloodReport::with('reporter')
                ->where('village_id', $user->village_id)
                ->whereNotIn('status', [FloodReport::STATUS_DITOLAK])
                ->latest()
                ->limit(25)
                ->get();
        }

        $webPushService = app(WebPushService::class);
        $webPushPublicKey = $webPushService->isConfigured() ? $webPushService->publicKey() : '';
        $hasPushSubscription = $user->pushSubscriptions()->exists();

        return view('notifications.index', compact(
            'notifications',
            'unreadCount',
            'activeFilter',
            'counts',
            'districts',
            'villages',
            'recentBroadcasts',
            'operatorReports',
            'webPushPublicKey',
            'hasPushSubscription'
        ));
    }

    public function open(Request $request, string $id): RedirectResponse
    {
        $notification = $request->user()->notifications()->where('id', $id)->firstOrFail();

        if ($notification->read_at === null) {
            $notification->markAsRead();
        }

        $url = is_array($notification->data) ? ($notification->data['url'] ?? null) : null;
        if (is_string($url) && str_starts_with($url, '/') && ! str_starts_with($url, '//')) {
            return redirect($url);
        }

        return redirect()->route('notifications.index');
    }

    public function summary(Request $request): JsonResponse
    {
        $user = $request->user();
        $unreadCount = $user->unreadNotifications()->count();

        $items = $user->notifications()
            ->latest()
            ->limit(12)
            ->get()
            ->map(function ($n) {
                $data = is_array($n->data) ? $n->data : [];
                $url = is_string($data['url'] ?? null) ? $data['url'] : '';
                $categoryLabel = match ($n->type) {
                    BmkgEarlyWarningNotification::class => 'Peringatan Dini BMKG',
                    LstmFloodWarningNotification::class => 'Peringatan Dini LSTM',
                    VillageAlertEscalatedNotification::class => (($data['new_status'] ?? '') === 'normal' ? 'Status Normal' : 'Eskalasi Siaga'),
                    BpbdBroadcastNotification::class => 'Siaran BPBD',
                    OperatorFieldActionNotification::class => 'Tindakan Lapangan',
                    FloodReportSubmittedNotification::class => 'Laporan Masuk',
                    FloodReportStatusChangedNotification::class => 'Status Laporan',
                    default => 'Notifikasi',
                };
                $targetLabel = match (true) {
                    str_starts_with($url, '/desa/verifikasi') => 'Buka Verifikasi',
                    str_starts_with($url, '/desa/') => 'Buka Pantauan Desa',
                    str_starts_with($url, '/bpbd/laporan') => 'Buka Laporan BPBD',
                    str_starts_with($url, '/bpbd/') => 'Buka Dashboard BPBD',
                    str_starts_with($url, '/laporan-saya') => 'Buka Laporan Saya',
                    str_starts_with($url, '/posko') => 'Buka Info Posko',
                    str_starts_with($url, '/?village_id=') || $url === '/' => 'Buka Peta',
                    default => 'Buka',
                };

                return [
                    'id' => (string) $n->id,
                    'title' => (string) ($data['title'] ?? 'Pemberitahuan Baru'),
                    'message' => (string) ($data['message'] ?? ''),
                    'category_label' => $categoryLabel,
                    'level' => (string) ($data['severity'] ?? $data['level'] ?? 'info'),
                    'is_unread' => $n->read_at === null,
                    'time_ago' => $n->created_at?->diffForHumans() ?? '',
                    'time_wib' => $n->created_at?->copy()->timezone('Asia/Jakarta')->translatedFormat('d M, H:i') . ' WIB',
                    'open_url' => route('notifications.open', $n->id),
                    'target_label' => $targetLabel,
                ];
            })
            ->values();

        return response()->json([
            'unread_count' => $unreadCount,
            'items' => $items,
        ]);
    }

    public function markAsRead(Request $request, string $id): RedirectResponse
    {
        $notification = $request->user()->notifications()->where('id', $id)->firstOrFail();
        $notification->markAsRead();

        return back()->with('success', 'Notifikasi ditandai sudah dibaca.');
    }

    public function markAllAsRead(Request $request): RedirectResponse|JsonResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'unread_count' => 0]);
        }

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }

    public function subscribePush(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'endpoint' => ['required', 'url', 'max:2000'],
            'keys' => ['required', 'array'],
            'keys.p256dh' => ['required', 'string', 'max:512'],
            'keys.auth' => ['required', 'string', 'max:512'],
            'content_encoding' => ['nullable', 'string', 'max:32'],
        ]);

        $endpoint = trim($validated['endpoint']);
        $hash = hash('sha256', $endpoint);

        PushSubscription::updateOrCreate(
            ['endpoint_hash' => $hash],
            [
                'user_id' => $request->user()->id,
                'endpoint' => $endpoint,
                'public_key' => $validated['keys']['p256dh'],
                'auth_token' => $validated['keys']['auth'],
                'content_encoding' => $validated['content_encoding'] ?? 'aes128gcm',
                'user_agent' => mb_substr((string) ($request->userAgent() ?? ''), 0, 250),
            ]
        );

        return response()->json(['ok' => true, 'subscribed' => true]);
    }

    public function unsubscribePush(Request $request): JsonResponse
    {
        $endpoint = trim((string) $request->input('endpoint', ''));
        $query = PushSubscription::where('user_id', $request->user()->id);
        if ($endpoint !== '') {
            $query->where('endpoint_hash', hash('sha256', $endpoint));
        }
        $deleted = $query->delete();

        return response()->json(['ok' => true, 'subscribed' => false, 'deleted' => $deleted]);
    }
}
