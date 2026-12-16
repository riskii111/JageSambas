<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class HealthCheckController extends Controller
{
    /**
     * Endpoint pemeriksaan kesehatan layanan (DB, Cache, antrean gagal, dan kesegaran BMKG) tanpa PII.
     */
    public function __invoke(): JsonResponse
    {
        $dbOk = false;
        try {
            DB::select('SELECT 1');
            $dbOk = true;
        } catch (\Throwable) {
            $dbOk = false;
        }

        $cacheOk = false;
        $probeKey = 'health_probe_' . Str::uuid();
        $probeValue = 'ok';
        try {
            Cache::put($probeKey, $probeValue, 10);
            $cacheOk = Cache::get($probeKey) === $probeValue;
            Cache::forget($probeKey);
        } catch (\Throwable) {
            $cacheOk = false;
        }

        $failedJobs = 0;
        $latestWeatherAt = null;
        $bmkgStale = true;

        if ($dbOk) {
            try {
                $failedJobs = Schema::hasTable('failed_jobs')
                    ? (int) DB::table('failed_jobs')->count()
                    : 0;
            } catch (\Throwable) {
                $failedJobs = 0;
            }

            try {
                $maxFetchedAt = Schema::hasTable('weather_observations')
                    ? DB::table('weather_observations')->max('fetched_at')
                    : null;

                if ($maxFetchedAt !== null) {
                    $fetchedAt = Carbon::parse((string) $maxFetchedAt);
                    $latestWeatherAt = $fetchedAt->toIso8601String();
                    $bmkgStale = $fetchedAt->lt(now()->subHours(3));
                }
            } catch (\Throwable) {
                $latestWeatherAt = null;
                $bmkgStale = true;
            }
        }

        $isHealthy = $dbOk && $cacheOk;
        $status = ! $isHealthy
            ? 'error'
            : (($failedJobs > 0 || $bmkgStale) ? 'degraded' : 'ok');

        return response()->json([
            'status' => $status,
            'timestamp' => now()->toIso8601String(),
            'checks' => [
                'database' => $dbOk,
                'cache' => $cacheOk,
                'failed_jobs' => $failedJobs,
                'bmkg_last_fetched_at' => $latestWeatherAt,
                'bmkg_stale' => $bmkgStale,
            ],
        ], $isHealthy ? 200 : 503);
    }
}
