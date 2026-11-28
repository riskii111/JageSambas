<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Sinkronisasi prakiraan cuaca BMKG otomatis setiap 3 jam (menghormati batas 60 req/menit)
Schedule::command('jagesambas:fetch-bmkg --limit=25')->everyThreeHours();
