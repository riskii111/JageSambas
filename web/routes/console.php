<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Sinkronisasi prakiraan cuaca BMKG otomatis setiap 30 menit (rotasi 40 desa/siklus, jeda 1.1s menghormati batas 60 req/menit)
Schedule::command('jagesambas:fetch-bmkg --limit=40 --delay-ms=1100')
    ->everyThirtyMinutes()
    ->withoutOverlapping();

// Arsipkan otomatis laporan terverifikasi yang tidak diperbarui >72 jam menjadi selesai (surut)
Schedule::command('jagesambas:auto-resolve-reports')
    ->hourly()
    ->withoutOverlapping();

// Sinkronisasi berkala konstanta pasang surut BIG SRGI Ina-Tide PMKT Pemangkat setiap pekan
Schedule::command('jagesambas:fetch-big-tide')
    ->weeklyOn(1, '02:00')
    ->withoutOverlapping();

// Sinkronisasi berkala debit sungai Copernicus GloFAS v4 + inferensi LSTM banjir kiriman t+1..t+3
Schedule::command('jagesambas:fetch-lstm-forecast')
    ->everySixHours()
    ->withoutOverlapping();
