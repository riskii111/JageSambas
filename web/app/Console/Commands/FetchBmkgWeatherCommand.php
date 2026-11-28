<?php

namespace App\Console\Commands;

use App\Models\Village;
use App\Models\WeatherObservation;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class FetchBmkgWeatherCommand extends Command
{
    protected $signature = 'jagesambas:fetch-bmkg {--limit=10 : Jumlah desa per sekali jalan (batas 60 req/menit BMKG)}';

    protected $description = 'Mengambil prakiraan cuaca BMKG per kode adm4 desa dan menyimpannya ke weather_observations.';

    public function handle(): int
    {
        $limit = max(1, (int) $this->option('limit'));
        $baseUrl = config('services.bmkg.base_url', env('BMKG_API_BASE_URL', 'https://api.bmkg.go.id/publik/prakiraan-cuaca'));

        $villages = Village::orderBy('id')->limit($limit)->get();
        $saved = 0;

        foreach ($villages as $village) {
            try {
                $response = Http::timeout(8)->get($baseUrl, ['adm4' => $village->code_adm4]);
                if (! $response->successful()) {
                    $this->warn("Gagal mengambil BMKG untuk {$village->name} ({$village->code_adm4}): HTTP {$response->status()}");
                    continue;
                }

                $payload = $response->json();
                $slots = data_get($payload, 'data.0.cuaca', []);
                foreach ($slots as $dayGroup) {
                    foreach ($dayGroup as $item) {
                        if (empty($item['local_datetime'])) {
                            continue;
                        }
                        WeatherObservation::updateOrCreate(
                            [
                                'village_id' => $village->id,
                                'forecast_time' => $item['local_datetime'],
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

        $this->info("Selesai sinkronisasi BMKG: {$saved} slot prakiraan tersimpan.");

        return self::SUCCESS;
    }
}
