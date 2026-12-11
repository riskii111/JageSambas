<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\FloodReport;
use App\Services\MapCacheService;
use Illuminate\Console\Command;

class AutoResolveFloodReportsCommand extends Command
{
    protected $signature = 'jagesambas:auto-resolve-reports
        {--hours=72 : Tandai selesai laporan terverifikasi yang tidak diperbarui lebih dari N jam}';

    protected $description = 'Menandai laporan banjir terverifikasi yang sudah lebih dari 72 jam tanpa pembaruan sebagai selesai (surut).';

    public function handle(MapCacheService $mapCache): int
    {
        $hours = max(1, (int) $this->option('hours'));
        $cutoff = now()->subHours($hours);
        $now = now();
        $resolvedCount = 0;

        FloodReport::query()
            ->where('status', FloodReport::STATUS_TERVERIFIKASI)
            ->whereNull('resolved_at')
            ->where('updated_at', '<', $cutoff)
            ->orderBy('id')
            ->chunkById(100, function ($reports) use ($now, $hours, &$resolvedCount): void {
                foreach ($reports as $report) {
                    $report->update([
                        'status' => FloodReport::STATUS_SELESAI,
                        'resolved_at' => $now,
                        'resolved_by' => null,
                    ]);

                    AuditLog::record(
                        null,
                        'auto_resolve_report',
                        "Laporan {$report->report_code} otomatis ditandai selesai (surut >{$hours} jam tanpa pembaruan)",
                        $report,
                        ['hours_threshold' => $hours]
                    );

                    $resolvedCount++;
                }
            });

        if ($resolvedCount > 0) {
            $mapCache->flushPublicMapCache();
        }

        $this->info("Selesai: {$resolvedCount} laporan ditandai selesai (surut).");

        return self::SUCCESS;
    }
}
