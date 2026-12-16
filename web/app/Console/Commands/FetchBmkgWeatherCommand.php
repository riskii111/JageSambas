<?php

namespace App\Console\Commands;

use App\Models\Village;
use App\Models\WeatherObservation;
use App\Services\BmkgWeatherService;
use App\Services\MapCacheService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class FetchBmkgWeatherCommand extends Command
{
    protected $signature = 'jagesambas:fetch-bmkg
        {--limit=40 : Jumlah desa per sekali jalan (batas 60 req/menit BMKG)}
        {--delay-ms=1100 : Jeda antar permintaan ke API BMKG dalam milidetik}
        {--prune-days=14 : Hapus observasi cuaca lebih lama dari N hari}';

    protected $description = 'Mengambil prakiraan cuaca BMKG per kode adm4 desa secara rotasi adil dan menyimpannya ke weather_observations.';

    public function handle(MapCacheService $mapCache): int
    {
        $limit = max(1, (int) $this->option('limit'));
        $delayMs = max(0, (int) $this->option('delay-ms'));
        $pruneDays = max(1, (int) $this->option('prune-days'));
        $baseUrl = (string) config('services.bmkg.base_url', 'https://api.bmkg.go.id/publik/prakiraan-cuaca');

        $villages = Village::query()
            ->orderByRaw(
                "COALESCE((SELECT MAX(fetched_at) FROM weather_observations WHERE weather_observations.village_id = villages.id), '1970-01-01 00:00:00') ASC, villages.id ASC"
            )
            ->limit($limit)
            ->get();

        $saved = 0;

        foreach ($villages as $index => $village) {
            if ($index > 0 && $delayMs > 0 && ! app()->runningUnitTests()) {
                usleep($delayMs * 1000);
            }

            try {
                $response = Http::timeout(8)->get($baseUrl, ['adm4' => $village->code_adm4]);
                if (! $response->successful()) {
                    $this->warn("Gagal mengambil BMKG untuk {$village->name} ({$village->code_adm4}): HTTP {$response->status()}");
                    continue;
                }

                $payload = $response->json();
                $slots = data_get($payload, 'data.0.cuaca', []);
                foreach ((array) $slots as $dayGroup) {
                    if (! is_array($dayGroup)) {
                        continue;
                    }
                    foreach ($dayGroup as $item) {
                        if (empty($item['utc_datetime']) && empty($item['local_datetime'])) {
                            continue;
                        }
                        try {
                            $forecastTime = ! empty($item['utc_datetime'])
                                ? Carbon::parse((string) $item['utc_datetime'], 'UTC')->utc()
                                : Carbon::parse((string) $item['local_datetime'], 'Asia/Jakarta')->utc();
                        } catch (\Throwable) {
                            continue;
                        }
                        WeatherObservation::updateOrCreate(
                            [
                                'village_id' => $village->id,
                                'forecast_time' => $forecastTime,
                            ],
                            [
                                'weather_condition' => (string) ($item['weather_desc'] ?? 'Tidak diketahui'),
                                'rainfall_mm' => (float) ($item['tp'] ?? 0),
                                'temperature_c' => isset($item['t']) ? (float) $item['t'] : null,
                                'humidity_pct' => isset($item['hu']) ? (int) $item['hu'] : null,
                                'source' => 'BMKG (api.bmkg.go.id)',
                                'fetched_at' => now(),
                            ]
                        );
                        $saved++;
                    }
                }
            } catch (\Throwable $e) {
                $this->warn("Error koneksi BMKG untuk {$village->name}: {$e->getMessage()}");
            }
        }

        $pruned = WeatherObservation::where('fetched_at', '<', now()->subDays($pruneDays))->delete();

        $mapCache->flushPublicMapCache();
        BmkgWeatherService::flushWeatherCaches();

        $this->info("Selesai sinkronisasi BMKG: {$saved} slot prakiraan tersimpan, {$pruned} observasi lama dibersihkan.");

        return self::SUCCESS;
    }
}
