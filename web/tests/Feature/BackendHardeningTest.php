<?php

namespace Tests\Feature;

use App\Jobs\SyncBmkgWeatherJob;
use App\Models\District;
use App\Models\FloodReport;
use App\Models\User;
use App\Models\Village;
use App\Models\WeatherObservation;
use App\Services\BigTideService;
use App\Services\MapCacheService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class BackendHardeningTest extends TestCase
{
    use RefreshDatabase;

    private District $pemangkat;
    private Village $pemangkatKota;
    private User $bpbdAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pemangkat = District::create(['code' => '61.01.03', 'name' => 'Pemangkat']);
        $this->pemangkatKota = Village::create([
            'district_id' => $this->pemangkat->id,
            'code_adm4' => '61.01.03.2001',
            'name' => 'Pemangkat Kota',
            'is_coastal' => true,
            'susceptibility_level' => 'tinggi',
            'latitude' => 1.17,
            'longitude' => 108.97,
        ]);

        $this->bpbdAdmin = User::create([
            'name' => 'Admin BPBD Test',
            'email' => 'admin.hardening@test.local',
            'phone' => '081111000011',
            'role' => User::ROLE_ADMIN_BPBD,
            'officer_id' => 'PUSDALOPS-6101-901',
            'password' => 'password123',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
    }

    public function test_bmkg_manual_sync_dispatches_job_and_guards_double_click_with_lock(): void
    {
        Queue::fake();

        $this->actingAs($this->bpbdAdmin)
            ->post('/bpbd/bmkg/sync')
            ->assertRedirect('/bpbd/dashboard')
            ->assertSessionHas('success');

        Queue::assertPushed(SyncBmkgWeatherJob::class, function (SyncBmkgWeatherJob $job): bool {
            return $job->triggeredByUserId === $this->bpbdAdmin->id;
        });

        // Saat lock masih aktif, klik ganda ditolak tanpa menduplikasi job
        $this->actingAs($this->bpbdAdmin)
            ->post('/bpbd/bmkg/sync')
            ->assertRedirect('/bpbd/dashboard')
            ->assertSessionHas('info');

        Queue::assertPushed(SyncBmkgWeatherJob::class, 1);
        Cache::forget(SyncBmkgWeatherJob::LOCK_KEY);
    }

    public function test_api_v1_status_banjir_includes_coastal_tide_and_bwsk_payload(): void
    {
        WeatherObservation::create([
            'village_id' => $this->pemangkatKota->id,
            'forecast_time' => now()->addHour(),
            'weather_condition' => 'Cerah Berawan',
            'rainfall_mm' => 2.0,
            'temperature_c' => 30.0,
            'humidity_pct' => 78,
            'source' => 'BMKG',
            'fetched_at' => now(),
        ]);

        Cache::flush();
        $res = $this->getJson('/api/v1/status-banjir')->assertOk();

        $res->assertJsonStructure([
            'generated_at',
            'source',
            'summary' => ['total_villages', 'active_verified_reports', 'alert_counts'],
            'coastal_tide' => ['station_code', 'current_height_m', 'hourly_24h'],
            'bwsk_pda' => ['enabled', 'status', 'stations_count', 'stations'],
            'villages' => [['name', 'district', 'code_adm4', 'system_alert', 'latest_weather', 'active_reports_count']],
        ]);

        $res->assertJsonPath('coastal_tide.station_code', 'PMKT');
        $res->assertJsonPath('bwsk_pda.enabled', false);
    }

    public function test_ai_assistant_uses_header_key_caches_gemini_and_flushes_on_map_cache_flush(): void
    {
        config(['services.gemini.key' => 'test-secret-key']);
        config(['services.gemini.model' => 'gemini-3.5-flash-lite']);
        Cache::flush();

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => 'Pemangkat Kota terpantau aman dengan pantauan pasut BIG PMKT.',
                        ]],
                    ],
                ]],
            ], 200),
        ]);

        $first = $this->postJson('/api/assistant/ask', [
            'question' => 'Bagaimana kondisi pasang surut Pemangkat Kota?',
            'village_id' => $this->pemangkatKota->id,
        ])->assertOk();

        $first->assertJsonPath('mode', 'gemini_grounded');
        $this->assertContains('BIG SRGI Ina-Tide (Stasiun PMKT Pemangkat)', $first->json('sources') ?? []);

        // Permintaan identik kedua memakai cache (tidak memukul API Gemini lagi)
        $this->postJson('/api/assistant/ask', [
            'question' => 'Bagaimana kondisi pasang surut   Pemangkat Kota?',
            'village_id' => $this->pemangkatKota->id,
        ])->assertOk()->assertJsonPath('mode', 'gemini_grounded');

        Http::assertSentCount(1);
        Http::assertSent(function ($request): bool {
            return $request->hasHeader('x-goog-api-key', 'test-secret-key')
                && ! str_contains($request->url(), '?key=')
                && str_contains((string) json_encode($request->data()), 'BIG Ina-Tide');
        });

        // Flush cache peta juga menginvalidasi versi cache asisten
        app(MapCacheService::class)->flushPublicMapCache();

        $this->postJson('/api/assistant/ask', [
            'question' => 'Bagaimana kondisi pasang surut Pemangkat Kota?',
            'village_id' => $this->pemangkatKota->id,
        ])->assertOk();

        Http::assertSentCount(2);
    }

    public function test_big_tide_prefers_private_storage_file_and_falls_back_to_public(): void
    {
        $tideService = app(BigTideService::class);
        $storageFile = storage_path('app/private/data/big_inatide_pemangkat.json');
        $backupContent = null;

        if (is_file($storageFile)) {
            $backupContent = file_get_contents($storageFile);
            @unlink($storageFile);
        }

        try {
            $this->assertSame(public_path('data/big_inatide_pemangkat.json'), $tideService->resolveReadPath());

            if (! is_dir(dirname($storageFile))) {
                mkdir(dirname($storageFile), 0755, true);
            }
            copy(public_path('data/big_inatide_pemangkat.json'), $storageFile);

            $this->assertSame($storageFile, $tideService->resolveReadPath());
        } finally {
            @unlink($storageFile);
            if ($backupContent !== null) {
                file_put_contents($storageFile, $backupContent);
            }
        }
    }

    public function test_inactive_user_blocked_everywhere_and_sessions_revoked_on_deactivate_or_reset(): void
    {
        $operator = User::create([
            'name' => 'Operator Nonaktif',
            'email' => 'op.session@test.local',
            'phone' => '081200112233',
            'role' => User::ROLE_OPERATOR_DESA,
            'officer_id' => 'OPD-61.01.03.2001',
            'village_id' => $this->pemangkatKota->id,
            'password' => 'password123',
            'remember_token' => 'initial-token-value',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        // Simulasikan sesi database aktif
        config(['session.driver' => 'database']);
        DB::table('sessions')->insert([
            'id' => 'sess-op-123',
            'user_id' => $operator->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'payload' => base64_encode('test'),
            'last_activity' => time(),
        ]);

        $this->actingAs($this->bpbdAdmin)
            ->patch("/bpbd/operator/{$operator->id}/toggle-active")
            ->assertRedirect('/bpbd/operator');

        $operator->refresh();
        $this->assertFalse($operator->is_active);
        $this->assertNotSame('initial-token-value', $operator->remember_token);
        $this->assertDatabaseMissing('sessions', ['id' => 'sess-op-123']);

        // Policy viewPhoto menolak operator nonaktif untuk laporan belum terverifikasi
        $warga = User::create([
            'name' => 'Warga Pelapor',
            'email' => 'warga.photo@test.local',
            'phone' => '081200445566',
            'role' => User::ROLE_WARGA,
            'village_id' => $this->pemangkatKota->id,
            'password' => 'password123',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $pendingReport = FloodReport::create([
            'report_code' => 'JS-HARD-001',
            'user_id' => $warga->id,
            'village_id' => $this->pemangkatKota->id,
            'latitude' => 1.1702,
            'longitude' => 108.9702,
            'water_level' => 'selutut',
            'description' => 'Laporan uji tanpa foto untuk cek 403 vs 404.',
            'status' => FloodReport::STATUS_MENUNGGU,
            'photo_path' => null,
        ]);

        $this->assertFalse(Gate::forUser($operator)->allows('viewPhoto', $pendingReport));

        // Pengguna tidak terotorisasi (tamu maupun operator nonaktif) harus menerima 403 (bukan 404) meski photo_path null
        $this->actingAs($operator)->get("/foto-laporan/{$pendingReport->id}")->assertForbidden();
        auth()->logout();
        $this->get("/foto-laporan/{$pendingReport->id}")->assertForbidden();

        // Akun nonaktif ditendang dari rute profil/notifikasi/dashboard
        $this->actingAs($operator)->get('/profil')->assertRedirect('/login');
        $this->actingAs($operator)->get('/notifikasi')->assertRedirect('/login');
        $this->actingAs($operator)->get('/dashboard')->assertRedirect('/login');

        // Reset password petugas juga mencabut remember_token dan DB sessions
        $operator->update(['is_active' => true]);
        $tokenBeforeReset = $operator->remember_token;
        DB::table('sessions')->insert([
            'id' => 'sess-op-456',
            'user_id' => $operator->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'payload' => base64_encode('test'),
            'last_activity' => time(),
        ]);

        $this->actingAs($this->bpbdAdmin)
            ->patch("/bpbd/operator/{$operator->id}/reset-password", [
                'password' => 'newpass1234',
                'password_confirmation' => 'newpass1234',
            ])
            ->assertRedirect('/bpbd/operator');

        $operator->refresh();
        $this->assertNotSame($tokenBeforeReset, $operator->remember_token);
        $this->assertDatabaseMissing('sessions', ['id' => 'sess-op-456']);
    }

    public function test_phone_normalization_uniqueness_and_operator_email_lowercasing(): void
    {
        Notification::fake();

        $this->actingAs($this->bpbdAdmin)
            ->post('/bpbd/operator', [
                'role' => User::ROLE_OPERATOR_DESA,
                'name' => 'Petugas Huruf Besar',
                'email' => 'PETUGAS.MIXED@Test.Local ',
                'phone' => '+62 812-7777-1111',
                'village_id' => $this->pemangkatKota->id,
                'password' => 'password123',
            ])
            ->assertRedirect('/bpbd/operator/tambah');

        $this->assertDatabaseHas('users', [
            'email' => 'petugas.mixed@test.local',
            'phone' => '081277771111',
        ]);

        // Pendaftaran warga memakai format nomor HP yang sama (62812...) ditolak karena duplikat setelah normalisasi
        auth()->logout();
        $this->post('/register', [
            'name' => 'Warga Duplikat HP',
            'email' => 'warga.dup.hp@test.local',
            'phone' => '62812-7777-1111',
            'village_id' => $this->pemangkatKota->id,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('phone');
    }

    public function test_desa_dashboard_declares_escDesaPopup_before_pending_report_markers(): void
    {
        $operator = User::create([
            'name' => 'Operator Tebas Test',
            'email' => 'op.esc@test.local',
            'phone' => '081277770099',
            'role' => User::ROLE_OPERATOR_DESA,
            'officer_id' => 'OPD-61.01.03.2009',
            'village_id' => $this->pemangkatKota->id,
            'password' => 'password123',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $warga = User::create([
            'name' => 'Warga Esc Test',
            'email' => 'warga.esc@test.local',
            'phone' => '081277770088',
            'role' => User::ROLE_WARGA,
            'village_id' => $this->pemangkatKota->id,
            'password' => 'password123',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        FloodReport::create([
            'report_code' => 'JS-ESC-001',
            'user_id' => $warga->id,
            'village_id' => $this->pemangkatKota->id,
            'latitude' => 1.171,
            'longitude' => 108.971,
            'water_level' => 'selutut',
            'description' => 'Genangan jalan untuk uji urutan deklarasi escDesaPopup.',
            'status' => FloodReport::STATUS_MENUNGGU,
        ]);

        $html = $this->actingAs($operator)->get('/desa/dashboard')->assertOk()->getContent();
        $declPos = strpos($html, 'const escDesaPopup =');
        $callPos = strpos($html, 'escDesaPopup("JS-ESC-001")');

        $this->assertNotFalse($declPos);
        $this->assertNotFalse($callPos);
        $this->assertLessThan($callPos, $declPos, 'escDesaPopup harus dideklarasikan sebelum dipakai di loop marker.');
    }
}
