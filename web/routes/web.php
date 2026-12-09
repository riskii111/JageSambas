<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BpbdAdminController;
use App\Http\Controllers\CitizenReportController;
use App\Http\Controllers\PublicMapController;
use App\Http\Controllers\VillageOperatorController;
use Illuminate\Support\Facades\Route;

// 1. Role Publik (Tanpa Login)
Route::get('/', [PublicMapController::class, 'index'])->name('public.map');
Route::get('/api/public/map-data', [PublicMapController::class, 'mapData'])->name('public.map-data');
Route::get('/api/spatial/detect-village', [PublicMapController::class, 'detectVillage'])->name('spatial.detect-village');
Route::get('/foto-laporan/{floodReport}', [CitizenReportController::class, 'showPhoto'])->name('reports.photo');
Route::get('/posko-evakuasi', [PublicMapController::class, 'poskoIndex'])->name('posko.index');
Route::get('/panduan-siaga', [PublicMapController::class, 'panduanIndex'])->name('panduan.index');
Route::post('/api/assistant/ask', [PublicMapController::class, 'askAssistant'])
    ->middleware('throttle:25,1')
    ->name('public.assistant.ask');

// Autentikasi (Masuk, Daftar Warga, & Verifikasi OTP Email)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
    Route::get('/verify-otp', [AuthController::class, 'showVerifyOtp'])->name('otp.show');
    Route::post('/verify-otp', [AuthController::class, 'verifyOtp'])->name('otp.verify');
    Route::post('/verify-otp/resend', [AuthController::class, 'resendOtp'])->name('otp.resend');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::get('/dashboard', function () {
    $user = auth()->user();
    if (! $user) {
        return redirect()->route('login');
    }
    return redirect()->route($user->homeRouteName());
})->middleware('auth')->name('dashboard');

// 2. Role Warga Pelapor
Route::middleware(['auth', 'role:warga'])->group(function () {
    Route::get('/lapor', [CitizenReportController::class, 'create'])->name('warga.lapor');
    Route::post('/lapor', [CitizenReportController::class, 'store'])->name('warga.lapor.store');
    Route::get('/laporan-saya', [CitizenReportController::class, 'myReports'])->name('warga.laporan-saya');
});

// 3. Role Operator Desa (Terkunci 1 Desa)
Route::prefix('desa')->name('desa.')->middleware(['auth', 'role:operator_desa'])->group(function () {
    Route::get('/dashboard', [VillageOperatorController::class, 'dashboard'])->name('dashboard');
    Route::get('/verifikasi', [VillageOperatorController::class, 'verifikasiIndex'])->name('verifikasi');
    Route::patch('/verifikasi/{floodReport}', [VillageOperatorController::class, 'verifikasiUpdate'])->name('verifikasi.update');
    Route::get('/posko', [VillageOperatorController::class, 'poskoIndex'])->name('posko');
    Route::post('/posko', [VillageOperatorController::class, 'poskoStore'])->name('posko.store');
    Route::patch('/posko/{evacuationPost}', [VillageOperatorController::class, 'poskoUpdate'])->name('posko.update');
    Route::get('/riwayat-rekap', [VillageOperatorController::class, 'rekapIndex'])->name('rekap');
});

// 4. Role Admin BPBD (Kabupaten Sambas)
Route::prefix('bpbd')->name('bpbd.')->middleware(['auth', 'role:admin_bpbd'])->group(function () {
    Route::get('/dashboard', [BpbdAdminController::class, 'dashboard'])->name('dashboard');
    Route::post('/bmkg/sync', [BpbdAdminController::class, 'syncBmkg'])->name('bmkg.sync');
    Route::get('/peta', [BpbdAdminController::class, 'peta'])->name('peta');
    Route::get('/laporan', [BpbdAdminController::class, 'laporan'])->name('laporan');
    Route::patch('/laporan/{floodReport}/verifikasi', [BpbdAdminController::class, 'verifyReport'])->name('laporan.verify');
    Route::get('/posko', [BpbdAdminController::class, 'poskoIndex'])->name('posko');
    Route::post('/posko', [BpbdAdminController::class, 'poskoStore'])->name('posko.store');
    Route::patch('/posko/{evacuationPost}', [BpbdAdminController::class, 'poskoUpdate'])->name('posko.update');
    Route::patch('/status-siaga/{village}', [BpbdAdminController::class, 'updateAlertStatus'])->name('status-siaga.update');
    Route::get('/model-ai', [BpbdAdminController::class, 'modelAi'])->name('model-ai');
    Route::post('/model-ai/{model}/publish', [BpbdAdminController::class, 'publishModel'])->name('model-ai.publish');
    Route::get('/operator', [BpbdAdminController::class, 'operators'])->name('operator');
    Route::post('/operator', [BpbdAdminController::class, 'storeOperator'])->name('operator.store');
    Route::get('/audit-log', [BpbdAdminController::class, 'auditLog'])->name('audit-log');
    Route::get('/rekap/csv', [BpbdAdminController::class, 'exportCsv'])->name('rekap.csv');
});
