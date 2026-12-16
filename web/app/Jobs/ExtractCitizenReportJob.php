<?php

namespace App\Jobs;

use App\Models\FloodReport;
use App\Services\CitizenReportExtractorService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ExtractCitizenReportJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $backoff = 10;

    public function __construct(public int $floodReportId) {}

    public function handle(CitizenReportExtractorService $extractor): void
    {
        $report = FloodReport::find($this->floodReportId);
        if (! $report) {
            return;
        }

        $extracted = $extractor->extract((string) $report->description, (string) $report->water_level);
        $existing = is_array($report->ai_extracted_json) ? $report->ai_extracted_json : [];

        $merged = array_merge($existing, $extracted);

        if (isset($existing['photo_paths']) && is_array($existing['photo_paths'])) {
            $merged['photo_paths'] = $existing['photo_paths'];
        }

        $isManuallyReviewed = $report->verified_by !== null
            || $report->verified_at !== null
            || in_array($report->status, [
                FloodReport::STATUS_TERVERIFIKASI,
                FloodReport::STATUS_DITOLAK,
                FloodReport::STATUS_SELESAI,
            ], true);

        if ($isManuallyReviewed) {
            if (array_key_exists('dusun', $existing)) {
                $merged['dusun'] = $existing['dusun'];
            }
            if (array_key_exists('rt_rw', $existing)) {
                $merged['rt_rw'] = $existing['rt_rw'];
            }
        } else {
            if (($existing['dusun_source'] ?? null) === 'citizen_input' && ! empty($existing['dusun'])) {
                $merged['dusun'] = $existing['dusun'];
                $merged['dusun_source'] = 'citizen_input';
            }
            if (($existing['rt_rw_source'] ?? null) === 'citizen_input' && ! empty($existing['rt_rw'])) {
                $merged['rt_rw'] = $existing['rt_rw'];
                $merged['rt_rw_source'] = 'citizen_input';
            }
        }

        $report->update([
            'ai_extracted_json' => $merged,
        ]);
    }
}
