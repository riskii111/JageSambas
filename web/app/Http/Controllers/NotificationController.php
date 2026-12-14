<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\FloodReport;
use App\Notifications\BmkgEarlyWarningNotification;
use App\Notifications\BpbdBroadcastNotification;
use App\Notifications\FloodReportStatusChangedNotification;
use App\Notifications\FloodReportSubmittedNotification;
use App\Notifications\OperatorFieldActionNotification;
use App\Notifications\VillageAlertEscalatedNotification;
use App\Services\MapCacheService;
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
        ];
        $reportTypes = [
            FloodReportSubmittedNotification::class,
            FloodReportStatusChangedNotification::class,
            OperatorFieldActionNotification::class,
        ];

        $baseQuery = $user->notifications();
        $counts = [
            'all' => (clone $baseQuery)->count(),
            'unread' => $user->unreadNotifications()->count(),
            'early_warning' => (clone $baseQuery)->whereIn('type', $earlyWarningTypes)->count(),
            'report' => (clone $baseQuery)->whereIn('type', $reportTypes)->count(),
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

        return view('notifications.index', compact(
            'notifications',
            'unreadCount',
            'activeFilter',
            'counts',
            'districts',
            'villages',
            'recentBroadcasts',
            'operatorReports'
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
        return response()->json([
            'unread_count' => $request->user()->unreadNotifications()->count(),
        ]);
    }

    public function markAsRead(Request $request, string $id): RedirectResponse
    {
        $notification = $request->user()->notifications()->where('id', $id)->firstOrFail();
        $notification->markAsRead();

        return back()->with('success', 'Notifikasi ditandai sudah dibaca.');
    }

    public function markAllAsRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
