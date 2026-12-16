<?php

use App\Http\Controllers\Api\HealthCheckController;
use App\Http\Controllers\Api\PublicStatusController;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthCheckController::class)
    ->middleware('throttle:public-api')
    ->name('api.health');

Route::prefix('v1')->middleware('throttle:public-api')->group(function () {
    Route::get('/status-banjir', [PublicStatusController::class, 'index'])->name('api.v1.status-banjir');
});
