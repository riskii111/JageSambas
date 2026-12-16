<?php

namespace Tests\Feature;

use App\Http\Controllers\CitizenReportController;
use App\Models\District;
use App\Models\FloodReport;
use App\Models\User;
use App\Models\Village;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Mockery;
use ReflectionMethod;
use Tests\TestCase;

class AuditSecurityPolicyFixTest extends TestCase
{
    use RefreshDatabase;

    private District $tebas;
    private Village $tebasKuala;
    private Village $pemangkatKota;
    private User $warga;
    private User $adminBpbd;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tebas = District::create(['code' => '61.01.02', 'name' => 'Tebas']);
        $pemangkat = District::create(['code' => '61.01.05', 'name' => 'Pemangkat']);

        $tebasPoly = json_encode([
            'type' => 'Polygon',
            'coordinates' => [[[109.15, 1.20], [109.19, 1.20], [109.19, 1.24], [109.15, 1.24], [109.15, 1.20]]],
        ]);

        $this->tebasKuala = Village::create([
            'district_id' => $this->tebas->id,
            'code_adm4' => '61.01.02.2001',
            'name' => 'Tebas Kuala',
            'latitude' => 1.22,
            'longitude' => 109.17,
            'boundary_geojson' => $tebasPoly,
        ]);

        $this->pemangkatKota = Village::create([
            'district_id' => $pemangkat->id,
            'code_adm4' => '61.01.05.2001',
            'name' => 'Pemangkat Kota',
            'latitude' => 1.17,
            'longitude' => 108.97,
        ]);

        $this->warga = User::create([
            'name' => 'Warga Audit',
            'email' => 'warga.audit@test.local',
            'phone' => '081234567890',
            'role' => User::ROLE_WARGA,
            'village_id' => $this->tebasKuala->id,
            'password' => 'oldpassword123',
            'remember_token' => 'initial-remember-token',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $this->adminBpbd = User::create([
            'name' => 'Admin BPBD Audit',
            'email' => 'bpbd.audit@test.local',
            'role' => User::ROLE_ADMIN_BPBD,
            'officer_id' => 'PUSDALOPS-6101-888',
            'password' => 'password123',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
    }

    public function test_password_reset_revokes_active_sessions_and_rotates_remember_token(): void
    {
        config(['session.driver' => 'database']);

        DB::table('sessions')->insert([
            'id' => 'sess-stolen-reset',
            'user_id' => $this->warga->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'AttackerBrowser',
            'payload' => base64_encode('test'),
            'last_activity' => time(),
        ]);

        $token = Password::broker()->createToken($this->warga);

        $this->post('/reset-password', [
            'token' => $token,
            'email' => $this->warga->email,
            'password' => 'newresetpass123',
            'password_confirmation' => 'newresetpass123',
        ])->assertRedirect('/login');

        $fresh = $this->warga->fresh();
        $this->assertTrue(Hash::check('newresetpass123', $fresh->password));
        $this->assertNotSame('initial-remember-token', $fresh->remember_token);
        $this->assertDatabaseMissing('sessions', ['id' => 'sess-stolen-reset']);
    }

    public function test_profile_password_update_revokes_other_sessions_and_keeps_current_browser_logged_in(): void
    {
        config(['session.driver' => 'database']);
        $sessionCookieName = config('session.cookie');

        $loginResponse = $this->post('/login', [
            'email' => $this->warga->email,
            'password' => 'oldpassword123',
        ])->assertRedirect('/laporan-saya');

        $loginCookie = collect($loginResponse->headers->getCookies())
            ->first(fn ($c) => $c->getName() === $sessionCookieName);
        $this->assertNotNull($loginCookie);

        DB::table('sessions')->insert([
            'id' => 'sess-other-device',
            'user_id' => $this->warga->id,
            'ip_address' => '203.0.113.5',
            'user_agent' => 'OtherDevice',
            'payload' => base64_encode('test'),
            'last_activity' => time(),
        ]);

        $updateResponse = $this->withUnencryptedCookie($sessionCookieName, (string) $loginCookie->getValue())
            ->patch('/profil/password', [
                'current_password' => 'oldpassword123',
                'password' => 'updatedpass123',
                'password_confirmation' => 'updatedpass123',
            ]);
        $updateResponse->assertRedirect('/profil');
        $updateResponse->assertSessionHas('success');

        $fresh = $this->warga->fresh();
        $this->assertTrue(Hash::check('updatedpass123', $fresh->password));
        $this->assertNotSame('initial-remember-token', $fresh->remember_token);
        $this->assertDatabaseMissing('sessions', ['id' => 'sess-other-device']);

        $rotatedCookie = collect($updateResponse->headers->getCookies())
            ->first(fn ($c) => $c->getName() === $sessionCookieName);
        $this->assertNotNull($rotatedCookie);
        $this->assertNotSame($loginCookie->getValue(), $rotatedCookie->getValue());

        // Current browser session stays authenticated using the rotated cookie
        $this->withUnencryptedCookie($sessionCookieName, (string) $rotatedCookie->getValue())
            ->get('/profil')
            ->assertOk();
    }

    public function test_trusted_proxies_reads_config_dynamically(): void
    {
        $this->assertNotNull(config('app.trusted_proxies'));

        config(['app.trusted_proxies' => '10.10.0.5']);

        // Trusted proxy IP: X-Forwarded-For and X-Forwarded-Proto are honored
        $trusted = $this->withServerVariables(['REMOTE_ADDR' => '10.10.0.5'])
            ->withHeaders([
                'X-Forwarded-For' => '203.0.113.99',
                'X-Forwarded-Proto' => 'https',
            ])
            ->get('http://localhost/');
        $trusted->assertOk();
        $trusted->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        $this->assertSame('203.0.113.99', request()->ip());

        // Untrusted proxy IP: forwarded headers are ignored
        $untrusted = $this->withServerVariables(['REMOTE_ADDR' => '192.168.1.50'])
            ->withHeaders([
                'X-Forwarded-For' => '203.0.113.99',
                'X-Forwarded-Proto' => 'https',
            ])
            ->get('http://localhost/');
        $untrusted->assertOk();
        $untrusted->assertHeaderMissing('Strict-Transport-Security');
        $this->assertSame('192.168.1.50', request()->ip());
    }

    public function test_token_mismatch_returns_json_419_and_never_flashes_current_password(): void
    {
        $handler = app(ExceptionHandler::class);

        $jsonRequest = Request::create('/api/assistant/ask', 'POST', ['question' => 'test'], [], [], [
            'HTTP_ACCEPT' => 'application/json',
        ]);
        $jsonResponse = $handler->render($jsonRequest, new TokenMismatchException('CSRF token mismatch.'));
        $this->assertSame(419, $jsonResponse->getStatusCode());
        $this->assertSame('application/json', $jsonResponse->headers->get('Content-Type'));
        $decoded = json_decode((string) $jsonResponse->getContent(), true);
        $this->assertArrayHasKey('message', $decoded);

        $webRequest = Request::create('/profil/password', 'POST', [
            'name' => 'KeepMe',
            'current_password' => 'top-secret-current',
            'password' => 'top-secret-new',
            'password_confirmation' => 'top-secret-new',
        ]);
        $session = app('session')->driver();
        $session->start();
        $webRequest->setLaravelSession($session);

        $webResponse = $handler->render($webRequest, new TokenMismatchException('CSRF token mismatch.'));
        $this->assertSame(302, $webResponse->getStatusCode());

        $oldInput = $session->get('_old_input', []);
        $this->assertSame('KeepMe', $oldInput['name'] ?? null);
        $this->assertArrayNotHasKey('current_password', $oldInput);
        $this->assertArrayNotHasKey('password', $oldInput);
        $this->assertArrayNotHasKey('password_confirmation', $oldInput);
    }

    public function test_warga_delete_policy_blocks_verified_in_review_and_selesai_reports(): void
    {
        $makeReport = function (string $code, string $status): FloodReport {
            return FloodReport::create([
                'report_code' => $code,
                'user_id' => $this->warga->id,
                'village_id' => $this->tebasKuala->id,
                'latitude' => 1.221,
                'longitude' => 109.171,
                'water_level' => 'selutut',
                'description' => "Laporan uji status {$status}.",
                'status' => $status,
            ]);
        };

        $pending = $makeReport('JS-POL-1', FloodReport::STATUS_MENUNGGU);
        $perbaikan = $makeReport('JS-POL-2', FloodReport::STATUS_PERBAIKAN);
        $ditolak = $makeReport('JS-POL-3', FloodReport::STATUS_DITOLAK);
        $ditinjau = $makeReport('JS-POL-4', FloodReport::STATUS_DITINJAU);
        $terverifikasi = $makeReport('JS-POL-5', FloodReport::STATUS_TERVERIFIKASI);
        $selesai = $makeReport('JS-POL-6', FloodReport::STATUS_SELESAI);

        $this->actingAs($this->warga);

        $this->get(route('warga.laporan-saya'))
            ->assertOk()
            ->assertSee(route('warga.laporan.destroy', $pending), false)
            ->assertDontSee(route('warga.laporan.destroy', $ditinjau), false)
            ->assertDontSee(route('warga.laporan.destroy', $terverifikasi), false)
            ->assertDontSee(route('warga.laporan.destroy', $selesai), false);

        $this->delete(route('warga.laporan.destroy', $ditinjau))->assertForbidden();
        $this->delete(route('warga.laporan.destroy', $terverifikasi))->assertForbidden();
        $this->delete(route('warga.laporan.destroy', $selesai))->assertForbidden();

        $this->assertDatabaseHas('flood_reports', ['id' => $ditinjau->id]);
        $this->assertDatabaseHas('flood_reports', ['id' => $terverifikasi->id]);
        $this->assertDatabaseHas('flood_reports', ['id' => $selesai->id]);

        $this->delete(route('warga.laporan.destroy', $pending))->assertRedirect(route('warga.laporan-saya'));
        $this->delete(route('warga.laporan.destroy', $perbaikan))->assertRedirect(route('warga.laporan-saya'));
        $this->delete(route('warga.laporan.destroy', $ditolak))->assertRedirect(route('warga.laporan-saya'));

        $this->assertDatabaseMissing('flood_reports', ['id' => $pending->id]);
        $this->assertDatabaseMissing('flood_reports', ['id' => $perbaikan->id]);
        $this->assertDatabaseMissing('flood_reports', ['id' => $ditolak->id]);
    }

    public function test_login_rate_limiter_normalizes_phone_number_variants(): void
    {
        $variants = [
            '+62 812-3456-7890',
            '6281234567890',
            '0812-3456-7890',
            '0812 3456 7890',
            '(0812) 3456.7890',
            '081234567890',
            '+6281234567890',
            '62 812 3456 7890',
            '0812.3456.7890',
            '0812-34567890',
        ];

        $server = ['REMOTE_ADDR' => '198.51.100.42'];

        foreach ($variants as $phoneInput) {
            $this->withServerVariables($server)
                ->post('/login', [
                    'email' => $phoneInput,
                    'password' => 'wrong-password',
                ])
                ->assertStatus(302);
        }

        // 11th request with yet another formatting of the same phone number must hit 429
        $this->withServerVariables($server)
            ->post('/login', [
                'email' => '+62812-3456-7890',
                'password' => 'wrong-password',
            ])
            ->assertStatus(429);
    }

    public function test_photo_upload_failure_or_empty_file_fails_cleanly_without_saving_report(): void
    {
        Queue::fake();
        config()->set('filesystems.reports_disk', 'local');

        $failingDisk = Mockery::mock(FilesystemAdapter::class);
        $failingDisk->shouldReceive('put')->andReturn(false);
        Storage::shouldReceive('disk')->with('local')->andReturn($failingDisk);

        $fakeJpg = base64_decode('/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA=');

        $this->actingAs($this->warga)
            ->post('/lapor', [
                'village_id' => $this->tebasKuala->id,
                'latitude' => 1.221,
                'longitude' => 109.171,
                'water_level' => 'selutut',
                'description' => 'Uji gagal simpan foto saat storage put returns false.',
                'photo' => UploadedFile::fake()->createWithContent('banjir.jpg', $fakeJpg),
            ])
            ->assertSessionHasErrors('photo');

        $this->assertSame(0, FloodReport::count());

        // Direct check on storeSanitizedPhoto with empty file bytes
        $emptyFile = UploadedFile::fake()->createWithContent('empty.jpg', '');
        $controller = app(CitizenReportController::class);
        $method = new ReflectionMethod(CitizenReportController::class, 'storeSanitizedPhoto');

        $this->expectException(ValidationException::class);
        $method->invoke($controller, $emptyFile);
    }

    public function test_operator_village_or_role_change_revokes_sessions_and_bloat_removed(): void
    {
        config(['session.driver' => 'database']);

        $operator = User::create([
            'name' => 'Operator Mutasi',
            'email' => 'op.mutasi@test.local',
            'phone' => '081255551111',
            'role' => User::ROLE_OPERATOR_DESA,
            'officer_id' => 'OPD-61.01.02.2001',
            'village_id' => $this->tebasKuala->id,
            'password' => 'password123',
            'remember_token' => 'op-token-before',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        DB::table('sessions')->insert([
            'id' => 'sess-op-mutasi',
            'user_id' => $operator->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'OperatorBrowser',
            'payload' => base64_encode('test'),
            'last_activity' => time(),
        ]);

        $this->actingAs($this->adminBpbd)
            ->patch("/bpbd/operator/{$operator->id}", [
                'role' => User::ROLE_OPERATOR_DESA,
                'name' => $operator->name,
                'email' => $operator->email,
                'phone' => $operator->phone,
                'village_id' => $this->pemangkatKota->id,
                'officer_id' => $operator->officer_id,
            ])
            ->assertRedirect('/bpbd/operator');

        $this->assertNotSame('op-token-before', $operator->fresh()->remember_token);
        $this->assertDatabaseMissing('sessions', ['id' => 'sess-op-mutasi']);

        // Shared MapCacheService used for register & profile without legacy slim cache key
        Cache::forget('districts_with_villages_slim_v1');
        auth()->logout();
        $this->get('/register')->assertOk();
        $this->assertFalse(Cache::has('districts_with_villages_slim_v1'));

        $this->actingAs($this->warga)->get('/profil')->assertOk();
        $this->assertFalse(Cache::has('districts_with_villages_slim_v1'));

        // Unused bloat removed
        $this->assertFileDoesNotExist(public_path('data/titik_historis_groundsource.geojson'));
        $pkg = json_decode((string) file_get_contents(base_path('package.json')), true);
        $this->assertArrayNotHasKey('axios', $pkg['devDependencies'] ?? []);
        $this->assertArrayNotHasKey('axios', $pkg['dependencies'] ?? []);
        $this->assertStringNotContainsString('axios', (string) file_get_contents(resource_path('js/bootstrap.js')));
    }
}
