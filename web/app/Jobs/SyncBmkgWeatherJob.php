<?php

namespace App\Jobs;

use App\Models\AuditLog;
use App\Services\BmkgWeatherService;
use App\Services\MapCacheService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;

class SyncBmkgWeatherJob implements ShouldQueue
{
    use Queueable;

    public const LOCK_KEY = 'bpbd_bmkg_sync_lock';

    public int $tries = 2;

    public int $timeout = 180;

    public function __construct(public readonly ?int $triggeredByUserId = null) {}

    public function handle(BmkgWeatherService $bmkg, MapCacheService $mapCache): void
    {
        try {
            $res = $bmkg->syncDistrictForecasts(19);
            $earlyWarningsSent = $bmkg->dispatchEarlyWarningNotifications();
            $res['early_warnings_sent'] = $earlyWarningsSent;
            BmkgWeatherService::flushWeatherCaches();
            $mapCache->flushPublicMapCache();

            AuditLog::record(
                $this->triggeredByUserId,
                'sync_bmkg_weather',
                "Sinkronisasi prakiraan cuaca BMKG {$res['districts_succeeded']}/{$res['districts_attempted']} kecamatan ({$res['slots_saved']} slot)",
                null,
                $res
            );
        } finally {
            Cache::forget(self::LOCK_KEY);
        }
    }
}
