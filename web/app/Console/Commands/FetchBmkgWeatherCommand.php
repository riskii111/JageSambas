<?php

namespace App\Console\Commands;

use App\Services\BmkgWeatherService;
use Illuminate\Console\Command;

class FetchBmkgWeatherCommand extends Command
{
    protected $signature = 'jagesambas:fetch-bmkg {--limit=19 : Jumlah desa perwakilan kecamatan per sekali jalan (batas 60 req/menit BMKG)}';

    protected $description = 'Mengambil prakiraan cuaca BMKG merata per kecamatan (kode adm4 desa) ke weather_observations.';

    public function handle(BmkgWeatherService $bmkg): int
    {
        $limit = max(1, (int) $this->option('limit'));
        $result = $bmkg->syncDistrictForecasts($limit, fn (string $msg) => $this->warn($msg));

        $this->info(
            "Selesai sinkronisasi BMKG: {$result['slots_saved']} slot prakiraan tersimpan "
            . "dari {$result['districts_succeeded']}/{$result['districts_attempted']} titik perwakilan kecamatan ({$result['synced_at_wib']})."
        );

        return self::SUCCESS;
    }
}
