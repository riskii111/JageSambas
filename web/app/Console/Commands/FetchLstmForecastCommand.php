<?php

namespace App\Console\Commands;

use App\Services\LstmFloodForecastService;
use Illuminate\Console\Command;

class FetchLstmForecastCommand extends Command
{
    protected $signature = 'jagesambas:fetch-lstm-forecast';

    protected $description = 'Mengambil deret debit harian Copernicus GloFAS v4 (past 15 hari), curah hujan Paloh, dan menjalankan inferensi LSTM t+1..t+3.';

    public function handle(LstmFloodForecastService $lstm): int
    {
        try {
            $bundle = $lstm->refreshLiveForecast();
            $notifiedOfficers = $lstm->dispatchEscalationAlerts($bundle);
            $h1 = $bundle['horizons'][0] ?? null;
            $h1Hilir = $h1['stations']['hilir_sambas_besar']['predicted_m3s'] ?? '-';
            $h1Selakau = $h1['stations']['das_selakau']['predicted_m3s'] ?? '-';

            $this->info(
                "Prakiraan LSTM t+1..t+3 berhasil disinkronkan: origin={$bundle['origin_date']} | "
                . "Status={$bundle['overall_status_code']} ({$bundle['overall_risk_pct']}%) | "
                . "t+1 Hilir={$h1Hilir} m3/s, Selakau={$h1Selakau} m3/s | Alert terkirim={$notifiedOfficers}."
            );

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->warn("Sinkronisasi live LSTM/GloFAS gagal (baseline lokal tetap dipertahankan): {$e->getMessage()}");

            return self::FAILURE;
        }
    }
}
