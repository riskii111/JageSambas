<?php

namespace App\Console\Commands;

use App\Services\BigTideService;
use Illuminate\Console\Command;

class FetchBigTideCommand extends Command
{
    protected $signature = 'jagesambas:fetch-big-tide';

    protected $description = 'Mengambil metadata stasiun PMKT Pemangkat dan 21 konstanta harmonik 2024 langsung dari BIG SRGI Ina-Tide WMS.';

    public function handle(BigTideService $bigTide): int
    {
        try {
            $payload = $bigTide->refreshFromBigWms();
            $st = $payload['station'];
            $dt = $payload['datum'];
            $cl = $payload['classification'];

            $this->info(
                "Sinkronisasi BIG Ina-Tide berhasil: Stasiun {$st['code']} ({$st['name']}) "
                . "[{$st['latitude']}, {$st['longitude']}] | "
                . "MSL={$dt['msl_m']} m, HAT={$dt['hat_m']} m, LAT={$dt['lat_m']} m, "
                . "Formzahl={$cl['formzahl']} ({$cl['tide_type']})."
            );

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->warn("Sinkronisasi live BIG gagal (data lokal eksisting tetap dipertahankan): {$e->getMessage()}");

            return self::FAILURE;
        }
    }
}
