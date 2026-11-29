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
Route::get('/posko-evakuasi', [PublicMapController::class, 'poskoIndex'])->name('posko.index');
Route::get('/panduan-siaga', [PublicMapController::class, 'panduanIndex'])->name('panduan.index');

// Autentikasi (Masuk & Daftar Warga)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Pengalihan cerdas /dashboard sesuai role pengguna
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
    Route::get('/riwayat-rekap', [VillageOperatorController::class, 'rekapIndex'])->name('rekap');
});

// 4. Role Admin BPBD (Kabupaten Sambas)
Route::prefix('bpbd')->name('bpbd.')->middleware(['auth', 'role:admin_bpbd,admin'])->group(function () {
    Route::get('/dashboard', [BpbdAdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/peta', [BpbdAdminController::class, 'peta'])->name('peta');
    Route::get('/laporan', [BpbdAdminController::class, 'laporan'])->name('laporan');
    Route::get('/posko', [BpbdAdminController::class, 'poskoIndex'])->name('posko');
    Route::post('/posko', [BpbdAdminController::class, 'poskoStore'])->name('posko.store');
    Route::patch('/status-siaga/{village}', [BpbdAdminController::class, 'updateAlertStatus'])->name('status-siaga.update');
    Route::get('/model-ai', [BpbdAdminController::class, 'modelAi'])->name('model-ai');
    Route::post('/model-ai/{model}/publish', [BpbdAdminController::class, 'publishModel'])->name('model-ai.publish');
    Route::get('/operator', [BpbdAdminController::class, 'operators'])->name('operator');
    Route::post('/operator', [BpbdAdminController::class, 'storeOperator'])->name('operator.store');
    Route::get('/audit-log', [BpbdAdminController::class, 'auditLog'])->name('audit-log');
    Route::get('/rekap/csv', [BpbdAdminController::class, 'exportCsv'])->name('rekap.csv');
});
