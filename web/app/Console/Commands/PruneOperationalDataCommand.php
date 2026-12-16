<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PruneOperationalDataCommand extends Command
{
    protected $signature = 'jagesambas:prune-data
        {--notif-days=90 : Hapus notifikasi terbaca lebih lama dari N hari}
        {--failed-days=30 : Hapus failed_jobs lebih lama dari N hari}
        {--weather-days=14 : Hapus observasi cuaca lebih lama dari N hari}';

    protected $description = 'Membersihkan notifikasi terbaca, failed_jobs, dan observasi cuaca lama secara berkala.';

    public function handle(): int
    {
        $notifDays = max(1, (int) $this->option('notif-days'));
        $failedDays = max(1, (int) $this->option('failed-days'));
        $weatherDays = max(1, (int) $this->option('weather-days'));

        $deletedNotifications = Schema::hasTable('notifications')
            ? DB::table('notifications')
                ->whereNotNull('read_at')
                ->where('read_at', '<', now()->subDays($notifDays))
                ->delete()
            : 0;

        $deletedFailedJobs = Schema::hasTable('failed_jobs')
            ? DB::table('failed_jobs')
                ->where('failed_at', '<', now()->subDays($failedDays))
                ->delete()
            : 0;

        $deletedWeather = Schema::hasTable('weather_observations')
            ? DB::table('weather_observations')
                ->where('fetched_at', '<', now()->subDays($weatherDays))
                ->delete()
            : 0;

        $this->info(
            "Prune selesai: {$deletedNotifications} notifikasi terbaca, {$deletedFailedJobs} failed_jobs, {$deletedWeather} observasi cuaca dihapus."
        );

        return self::SUCCESS;
    }
}
