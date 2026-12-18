<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\Bpbd\BpbdModelAiController;
use App\Http\Controllers\Bpbd\BpbdOperatorController;
use App\Http\Controllers\Bpbd\BpbdPoskoController;
use App\Http\Controllers\Bpbd\BpbdReportController;
use App\Http\Controllers\BpbdAdminController;
use App\Http\Controllers\CitizenReportController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicMapController;
use App\Http\Controllers\VillageOperatorController;
use Illuminate\Support\Facades\Route;

// 1. Role Publik (Tanpa Login)
Route::get('/', [PublicMapController::class, 'landing'])->name('public.landing');
Route::get('/peta', [PublicMapController::class, 'index'])->name('public.map');
Route::get('/api/public/map-data', [PublicMapController::class, 'mapData'])
    ->middleware('throttle:public-api')
    ->name('public.map-data');
Route::get('/api/spatial/detect-village', [PublicMapController::class, 'detectVillage'])
    ->middleware('throttle:spatial-detect')
    ->name('spatial.detect-village');
Route::get('/api/public/village-weather/{village}', [PublicMapController::class, 'villageWeather'])
    ->middleware('throttle:public-api')
    ->name('public.village-weather');
Route::get('/foto-laporan/{floodReport}', [CitizenReportController::class, 'showPhoto'])
    ->middleware('throttle:photo-view')
    ->name('reports.photo');
Route::get('/posko-evakuasi', [PublicMapController::class, 'poskoIndex'])->name('posko.index');
Route::get('/panduan-siaga', [PublicMapController::class, 'panduanIndex'])->name('panduan.index');
Route::post('/api/assistant/ask', [PublicMapController::class, 'askAssistant'])
    ->middleware('throttle:assistant-ask')
    ->name('public.assistant.ask');

// Autentikasi (Masuk, Daftar Warga, Verifikasi OTP Email, & Lupa Kata Sandi)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:auth-login');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:auth-register');
    Route::get('/verify-otp', [AuthController::class, 'showVerifyOtp'])->name('otp.show');
    Route::post('/verify-otp', [AuthController::class, 'verifyOtp'])
        ->middleware('throttle:auth-otp')
        ->name('otp.verify');
    Route::post('/verify-otp/resend', [AuthController::class, 'resendOtp'])
        ->middleware('throttle:auth-otp')
        ->name('otp.resend');

    Route::get('/forgot-password', [PasswordResetController::class, 'showForgotForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])
        ->middleware('throttle:auth-otp')
        ->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])
        ->middleware('throttle:auth-login')
        ->name('password.update');
});

Route::get('/csrf-refresh', function () {
    return response()->json(['token' => csrf_token()]);
})->middleware('throttle:csrf-refresh')->name('csrf.refresh');

Route::get('/logout', function () {
    return redirect()->route(auth()->check() ? 'dashboard' : 'public.map');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/dashboard', function () {
        $user = auth()->user();

        return redirect()->route($user->homeRouteName());
    })->name('dashboard');

    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::patch('/profil/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');
    Route::get('/profil/avatar/{user}', [ProfileController::class, 'showAvatar'])->name('profile.avatar.show');
    Route::post('/profil/avatar', [ProfileController::class, 'updateAvatar'])->name('profile.avatar.update');
    Route::delete('/profil/avatar', [ProfileController::class, 'destroyAvatar'])->name('profile.avatar.destroy');

    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifikasi/{id}/buka', [NotificationController::class, 'open'])->name('notifications.open');
    Route::patch('/notifikasi/{id}/baca', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifikasi/baca-semua', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
    Route::get('/api/notifikasi/ringkasan', [NotificationController::class, 'summary'])
        ->middleware('throttle:auth-api')
        ->name('notifications.summary');
    Route::post('/api/push/subscribe', [NotificationController::class, 'subscribePush'])->name('notifications.push.subscribe');
    Route::delete('/api/push/unsubscribe', [NotificationController::class, 'unsubscribePush'])->name('notifications.push.unsubscribe');
});

// 2. Role Warga Pelapor
Route::middleware(['auth', 'role:warga'])->group(function () {
    Route::get('/lapor', [CitizenReportController::class, 'create'])->name('warga.lapor');
    Route::post('/lapor', [CitizenReportController::class, 'store'])
        ->middleware('throttle:report-submit')
        ->name('warga.lapor.store');
    Route::get('/laporan-saya', [CitizenReportController::class, 'myReports'])->name('warga.laporan-saya');
    Route::get('/laporan-saya/{floodReport}/edit', [CitizenReportController::class, 'edit'])->name('warga.laporan.edit');
    Route::patch('/laporan-saya/{floodReport}', [CitizenReportController::class, 'update'])->name('warga.laporan.update');
    Route::delete('/laporan-saya/{floodReport}', [CitizenReportController::class, 'destroy'])->name('warga.laporan.destroy');
});

// 3. Role Operator Desa (Terkunci 1 Desa)
Route::prefix('desa')->name('desa.')->middleware(['auth', 'role:operator_desa'])->group(function () {
    Route::get('/dashboard', [VillageOperatorController::class, 'dashboard'])->name('dashboard');
    Route::get('/api/pending-alerts', [VillageOperatorController::class, 'pendingAlerts'])
        ->middleware('throttle:auth-api')
        ->name('pending-alerts');
    Route::get('/verifikasi', [VillageOperatorController::class, 'verifikasiIndex'])->name('verifikasi');
    Route::patch('/verifikasi/{floodReport}', [VillageOperatorController::class, 'verifikasiUpdate'])->name('verifikasi.update');
    Route::post('/verifikasi/{floodReport}/tindakan', [VillageOperatorController::class, 'sendActionNotification'])
        ->middleware('throttle:officer-action')
        ->name('verifikasi.action-notify');
    Route::get('/posko', [VillageOperatorController::class, 'poskoIndex'])->name('posko');
    Route::post('/posko', [VillageOperatorController::class, 'poskoStore'])->name('posko.store');
    Route::patch('/posko/{evacuationPost}', [VillageOperatorController::class, 'poskoUpdate'])->name('posko.update');
    Route::delete('/posko/{evacuationPost}', [VillageOperatorController::class, 'poskoDestroy'])->name('posko.destroy');
    Route::get('/riwayat-rekap', [VillageOperatorController::class, 'rekapIndex'])->name('rekap');
    Route::get('/rekap/csv', [VillageOperatorController::class, 'exportCsv'])->name('rekap.csv');
    Route::get('/rekap/excel', [VillageOperatorController::class, 'exportExcel'])->name('rekap.excel');
    Route::post('/dampak-banjir', [VillageOperatorController::class, 'storeImpact'])->name('dampak.store');
    Route::patch('/dampak-banjir/{impact}/selesai', [VillageOperatorController::class, 'resolveImpact'])->name('dampak.resolve');
    Route::get('/kesiapsiagaan', [VillageOperatorController::class, 'preparednessIndex'])->name('kesiapsiagaan');
    Route::patch('/kesiapsiagaan', [VillageOperatorController::class, 'updatePreparedness'])->name('kesiapsiagaan.update');
});

// 4. Role Admin BPBD (Kabupaten Sambas)
Route::prefix('bpbd')->name('bpbd.')->middleware(['auth', 'role:admin_bpbd'])->group(function () {
    Route::get('/dashboard', [BpbdAdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/kontrol-desa', [BpbdAdminController::class, 'kontrolDesa'])->name('kontrol-desa');
    Route::post('/bmkg/sync', [BpbdAdminController::class, 'syncBmkg'])->name('bmkg.sync');
    Route::post('/lstm/sync', [BpbdAdminController::class, 'syncLstm'])->name('lstm.sync');
    Route::get('/peta', [BpbdAdminController::class, 'peta'])->name('peta');
    Route::get('/laporan', [BpbdReportController::class, 'laporan'])->name('laporan');
    Route::patch('/laporan/{floodReport}/verifikasi', [BpbdReportController::class, 'verifyOverride'])->name('laporan.verify');
    Route::get('/posko', [BpbdPoskoController::class, 'poskoIndex'])->name('posko');
    Route::post('/posko', [BpbdPoskoController::class, 'poskoStore'])->name('posko.store');
    Route::patch('/posko/{evacuationPost}', [BpbdPoskoController::class, 'poskoUpdate'])->name('posko.update');
    Route::delete('/posko/{evacuationPost}', [BpbdPoskoController::class, 'poskoDestroy'])->name('posko.destroy');
    Route::patch('/status-siaga/{village}', [BpbdReportController::class, 'updateAlertStatus'])->name('status-siaga.update');
    Route::patch('/akses-jalan/{village}', [BpbdReportController::class, 'updateRoadAccess'])->name('akses-jalan.update');
    Route::patch('/dampak-banjir/{village}', [BpbdReportController::class, 'updateFloodImpact'])->name('dampak-banjir.update');
    Route::patch('/dampak-banjir/catatan/{impact}/selesai', [BpbdReportController::class, 'resolveImpact'])->name('dampak-banjir.resolve');
    Route::get('/model-ai', [BpbdModelAiController::class, 'modelAi'])->name('model-ai');
    Route::post('/model-ai', [BpbdModelAiController::class, 'storeModel'])->name('model-ai.store');
    Route::post('/model-ai/{model}/publish', [BpbdModelAiController::class, 'publishModel'])->name('model-ai.publish');
    Route::get('/operator', [BpbdOperatorController::class, 'operators'])->name('operator');
    Route::get('/operator/tambah', [BpbdOperatorController::class, 'createOperator'])->name('operator.create');
    Route::post('/operator', [BpbdOperatorController::class, 'storeOperator'])->name('operator.store');
    Route::patch('/operator/registration-codes', [BpbdOperatorController::class, 'updateRegistrationCode'])->name('operator.registration-code');
    Route::patch('/operator/{user}', [BpbdOperatorController::class, 'updateOperator'])->name('operator.update');
    Route::patch('/operator/{user}/toggle-active', [BpbdOperatorController::class, 'toggleOperatorActive'])->name('operator.toggle');
    Route::patch('/operator/{user}/reset-password', [BpbdOperatorController::class, 'resetOperatorPassword'])->name('operator.reset-password');
    Route::get('/audit-log', [BpbdAdminController::class, 'auditLog'])->name('audit-log');
    Route::get('/rekap/csv', [BpbdReportController::class, 'exportCsv'])->name('rekap.csv');
    Route::get('/rekap/excel', [BpbdReportController::class, 'exportExcel'])->name('rekap.excel');
    Route::post('/notifikasi/kirim', [BpbdAdminController::class, 'broadcastNotification'])
        ->middleware('throttle:officer-action')
        ->name('notifikasi.broadcast');
});
