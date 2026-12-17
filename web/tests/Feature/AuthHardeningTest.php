<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\District;
use App\Models\User;
use App\Models\Village;
use App\Notifications\OtpVerificationNotification;
use App\Notifications\PasswordResetNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuthHardeningTest extends TestCase
{
    use RefreshDatabase;

    private Village $tebasKuala;
    private Village $pemangkatKota;

    protected function setUp(): void
    {
        parent::setUp();

        $tebas = District::create(['code' => '61.01.02', 'name' => 'Tebas']);
        $pemangkat = District::create(['code' => '61.01.05', 'name' => 'Pemangkat']);

        $this->tebasKuala = Village::create([
            'district_id' => $tebas->id,
            'code_adm4' => '61.01.02.2001',
            'name' => 'Tebas Kuala',
            'latitude' => 1.22,
            'longitude' => 109.17,
        ]);

        $this->pemangkatKota = Village::create([
            'district_id' => $pemangkat->id,
            'code_adm4' => '61.01.05.2001',
            'name' => 'Pemangkat Kota',
            'latitude' => 1.17,
            'longitude' => 108.97,
        ]);
    }

    public function test_account_takeover_via_reregister_is_blocked_for_active_verified_and_officer_accounts(): void
    {
        Notification::fake();

        $activeWarga = User::create([
            'name' => 'Warga Aktif',
            'email' => 'warga.aktif@test.local',
            'phone' => '081111111111',
            'role' => User::ROLE_WARGA,
            'village_id' => $this->tebasKuala->id,
            'password' => 'secret1234',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $officer = User::create([
            'name' => 'Petugas Resmi',
            'email' => 'petugas.resmi@test.local',
            'phone' => '081222222222',
            'role' => User::ROLE_OPERATOR_DESA,
            'officer_id' => 'OPD-61.01.02.2001',
            'village_id' => $this->tebasKuala->id,
            'password' => 'secret1234',
            'is_active' => false,
        ]);

        // Re-register active verified warga -> rejected
        $this->post('/register', [
            'name' => 'Attacker',
            'email' => 'WARGA.AKTIF@test.local',
            'phone' => '089999999999',
            'village_id' => $this->tebasKuala->id,
            'password' => 'hacked1234',
            'password_confirmation' => 'hacked1234',
        ])->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('secret1234', $activeWarga->fresh()->password));

        // Re-register officer email -> rejected
        $this->post('/register', [
            'name' => 'Attacker',
            'email' => 'petugas.resmi@test.local',
            'phone' => '089999999999',
            'village_id' => $this->tebasKuala->id,
            'password' => 'hacked1234',
            'password_confirmation' => 'hacked1234',
        ])->assertSessionHasErrors('email');

        $this->assertSame(User::ROLE_OPERATOR_DESA, $officer->fresh()->role);

        // Unverified pending warga -> allowed to re-register and get fresh OTP
        $pendingWarga = User::create([
            'name' => 'Pending Lama',
            'email' => 'pending@test.local',
            'phone' => '081333333333',
            'role' => User::ROLE_WARGA,
            'village_id' => $this->tebasKuala->id,
            'password' => 'oldpass123',
            'is_active' => false,
            'email_verified_at' => null,
        ]);

        $this->post('/register', [
            'name' => 'Pending Baru',
            'email' => 'pending@test.local',
            'phone' => '081333333334',
            'village_id' => $this->tebasKuala->id,
            'password' => 'newpass123',
            'password_confirmation' => 'newpass123',
        ])->assertRedirect('/verify-otp');

        $this->assertSame('Pending Baru', $pendingWarga->fresh()->name);
        $this->assertTrue(Hash::check('newpass123', $pendingWarga->fresh()->password));
    }

    public function test_hashed_otp_5_attempt_lockout_and_resend_recovery(): void
    {
        Notification::fake();

        $response = $this->post('/register', [
            'name' => 'Siti Aminah',
            'email' => 'siti.otp@test.local',
            'phone' => '081234560001',
            'village_id' => $this->tebasKuala->id,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);
        $response->assertRedirect('/verify-otp');
        $response->assertSessionMissing('dev_otp_preview');

        $user = User::where('email', 'siti.otp@test.local')->firstOrFail();

        $firstOtp = null;
        Notification::assertSentTo($user, OtpVerificationNotification::class, function (OtpVerificationNotification $n) use (&$firstOtp): bool {
            $firstOtp = $n->otp;

            return true;
        });

        $this->assertNotNull($firstOtp);
        $this->assertNotSame($firstOtp, $user->otp_code);
        $this->assertTrue(Hash::check($firstOtp, $user->otp_code));

        $wrongOtp = $firstOtp === '999999' ? '888888' : '999999';

        // 4 failed attempts increment counter
        for ($i = 1; $i <= 4; $i++) {
            $this->post('/verify-otp', ['otp_code' => $wrongOtp])
                ->assertSessionHasErrors('otp_code');
            $this->assertSame($i, $user->fresh()->otp_attempts);
            $this->assertNotNull($user->fresh()->otp_code);
        }

        // 5th failed attempt invalidates OTP and records audit log
        $this->post('/verify-otp', ['otp_code' => $wrongOtp])
            ->assertSessionHasErrors('otp_code');

        $user->refresh();
        $this->assertSame(5, $user->otp_attempts);
        $this->assertNull($user->otp_code);
        $this->assertNull($user->otp_expires_at);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'action' => 'otp_lockout',
        ]);

        // Previously valid OTP is now rejected
        $this->post('/verify-otp', ['otp_code' => $firstOtp])
            ->assertSessionHasErrors('otp_code');
        $this->assertGuest();

        // Advance past auth-otp 1-min throttle window, then resend and verify new OTP
        $this->travel(65)->seconds();

        Notification::fake();
        $this->post('/verify-otp/resend')->assertSessionHas('success');

        $secondOtp = null;
        Notification::assertSentTo($user, OtpVerificationNotification::class, function (OtpVerificationNotification $n) use (&$secondOtp): bool {
            $secondOtp = $n->otp;

            return true;
        });
        $this->assertNotNull($secondOtp);
        $this->assertSame(0, $user->fresh()->otp_attempts);

        $this->post('/verify-otp', ['otp_code' => $secondOtp])
            ->assertRedirect('/laporan-saya');
        $this->assertAuthenticatedAs($user->fresh());
    }

    public function test_cross_user_otp_session_isolation_prevents_verifying_another_user(): void
    {
        Notification::fake();

        // Without otp_user_id in session, /verify-otp redirects to /register
        $this->get('/verify-otp')->assertRedirect('/register');

        $userB = User::create([
            'name' => 'User B',
            'email' => 'userb@test.local',
            'phone' => '081234560002',
            'role' => User::ROLE_WARGA,
            'village_id' => $this->tebasKuala->id,
            'password' => 'password123',
            'is_active' => false,
            'otp_code' => Hash::make('123456'),
            'otp_expires_at' => now()->addMinutes(10),
        ]);

        // Register User A so session['otp_user_id'] belongs strictly to User A
        $this->post('/register', [
            'name' => 'User A',
            'email' => 'usera@test.local',
            'phone' => '081234560003',
            'village_id' => $this->tebasKuala->id,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect('/verify-otp');

        // Attempting to pass email=userb@test.local with User B's OTP must fail & leave User B unverified
        $this->post('/verify-otp', [
            'email' => $userB->email,
            'otp_code' => '123456',
        ])->assertSessionHasErrors('otp_code');

        $this->assertFalse($userB->fresh()->is_active);
        $this->assertNull($userB->fresh()->email_verified_at);
        $this->assertGuest();
    }

    public function test_password_reset_flow_works_and_logs_audit_events(): void
    {
        Notification::fake();

        $user = User::create([
            'name' => 'Warga Lupa Sandi',
            'email' => 'lupa@test.local',
            'phone' => '081234560004',
            'role' => User::ROLE_WARGA,
            'village_id' => $this->tebasKuala->id,
            'password' => 'oldpassword123',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $this->get('/forgot-password')->assertOk();

        // Unknown email still returns generic success (no enumeration)
        $this->post('/forgot-password', ['email' => 'tidakada@test.local'])
            ->assertSessionHas('success');

        $this->post('/forgot-password', ['email' => 'lupa@test.local'])
            ->assertSessionHas('success');

        $capturedToken = null;
        Notification::assertSentTo($user, PasswordResetNotification::class, function (PasswordResetNotification $n) use (&$capturedToken): bool {
            $capturedToken = $n->token;

            return $n->token !== '';
        });
        $this->assertNotNull($capturedToken);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'action' => 'password_reset_requested',
        ]);

        $this->get('/reset-password/' . $capturedToken . '?email=lupa@test.local')->assertOk();

        // Invalid token fails
        $this->post('/reset-password', [
            'token' => 'invalid-token-xyz',
            'email' => 'lupa@test.local',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ])->assertSessionHasErrors('email');

        // Valid token succeeds
        $this->post('/reset-password', [
            'token' => $capturedToken,
            'email' => 'lupa@test.local',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ])->assertRedirect('/login');

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'action' => 'password_reset_completed',
        ]);

        $this->post('/login', [
            'email' => 'lupa@test.local',
            'password' => 'newpassword123',
        ])->assertRedirect('/laporan-saya');
    }

    public function test_authenticated_user_can_update_profile_and_password_with_current_password_check(): void
    {
        $warga = User::create([
            'name' => 'Warga Profil',
            'email' => 'profil@test.local',
            'phone' => '081200001111',
            'role' => User::ROLE_WARGA,
            'village_id' => $this->tebasKuala->id,
            'password' => 'oldpassword123',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $this->actingAs($warga);
        $this->get('/profil')
            ->assertOk()
            ->assertSee('header-avatar-badge', false)
            ->assertSee('header-avatar-img', false);

        $this->patch('/profil', [
            'name' => 'Warga Profil Baru',
            'phone' => '081299990000',
            'village_id' => $this->pemangkatKota->id,
        ])->assertRedirect('/profil');

        $warga->refresh();
        $this->assertSame('Warga Profil Baru', $warga->name);
        $this->assertSame('081299990000', $warga->phone);
        $this->assertSame($this->pemangkatKota->id, $warga->village_id);

        Http::fake(['*' => Http::response([], 503)]);
        $this->actingAs($warga)
            ->get('/')
            ->assertOk()
            ->assertViewHas('selectedVillage', null)
            ->assertViewHas('isUserDomisili', false)
            ->assertSee('Desa Saya (Pemangkat Kota)');

        $this->actingAs($warga)
            ->get('/?village_id=' . $this->pemangkatKota->id)
            ->assertOk()
            ->assertViewHas('selectedVillage', fn ($v) => $v && $v->id === $this->pemangkatKota->id)
            ->assertViewHas('isUserDomisili', true)
            ->assertSee('Desa Domisili Anda')
            ->assertSee('Desa Pemangkat Kota');

        $this->actingAs($warga)
            ->get('/?reset=1')
            ->assertOk()
            ->assertViewHas('isUserDomisili', false);

        // Wrong current_password rejected
        $this->patch('/profil/password', [
            'current_password' => 'wrongpass',
            'password' => 'newstrongpass123',
            'password_confirmation' => 'newstrongpass123',
        ])->assertSessionHasErrors('current_password');

        // Correct current_password updates password
        $this->patch('/profil/password', [
            'current_password' => 'oldpassword123',
            'password' => 'newstrongpass123',
            'password_confirmation' => 'newstrongpass123',
        ])->assertRedirect('/profil');

        $this->assertTrue(Hash::check('newstrongpass123', $warga->fresh()->password));
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $warga->id,
            'action' => 'password_updated',
        ]);

        // Operator Desa cannot switch their own village_id via profile update
        $operator = User::create([
            'name' => 'Operator Locked',
            'email' => 'op.locked@test.local',
            'role' => User::ROLE_OPERATOR_DESA,
            'officer_id' => 'OPD-61.01.02.2001',
            'village_id' => $this->tebasKuala->id,
            'password' => 'password123',
            'is_active' => true,
        ]);

        $this->actingAs($operator)->patch('/profil', [
            'name' => 'Operator Renamed',
            'phone' => '081288887777',
            'village_id' => $this->pemangkatKota->id,
        ])->assertRedirect('/profil');

        $this->assertSame($this->tebasKuala->id, $operator->fresh()->village_id);
    }

    public function test_auth_rate_limits_return_429_when_exceeded(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/register', [
                'email' => "invalid-{$i}",
            ])->assertStatus(302);
        }

        $this->post('/register', [
            'email' => 'invalid-6',
        ])->assertStatus(429);

        for ($i = 0; $i < 10; $i++) {
            $this->post('/login', [
                'email' => 'brute@test.local',
                'password' => 'wrongpass',
            ])->assertStatus(302);
        }

        $this->post('/login', [
            'email' => 'brute@test.local',
            'password' => 'wrongpass',
        ])->assertStatus(429);
    }

    public function test_security_headers_and_conditional_hsts_are_applied(): void
    {
        $httpResponse = $this->get('/');
        $httpResponse->assertOk();
        $httpResponse->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $httpResponse->assertHeader('X-Content-Type-Options', 'nosniff');
        $httpResponse->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $httpResponse->assertHeader('Permissions-Policy', 'geolocation=(self), camera=(self)');
        $httpResponse->assertHeaderMissing('Strict-Transport-Security');

        $httpsResponse = $this->get('https://localhost/');
        $httpsResponse->assertOk();
        $httpsResponse->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    }

    public function test_officer_login_hardening_rejects_empty_officer_id_and_prevents_role_enumeration(): void
    {
        Notification::fake();

        $officerNoId = User::create([
            'name' => 'Operator Tanpa ID',
            'email' => 'noid@test.local',
            'role' => User::ROLE_OPERATOR_DESA,
            'officer_id' => null,
            'village_id' => $this->tebasKuala->id,
            'password' => 'password123',
            'is_active' => true,
        ]);

        // Wrong password returns generic 'email' error, NOT 'officer_id' (no role enumeration)
        $this->post('/login', [
            'email' => 'noid@test.local',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email')
            ->assertSessionDoesntHaveErrors('officer_id');

        // Correct password but DB officer_id is empty -> rejected
        $this->post('/login', [
            'email' => 'noid@test.local',
            'password' => 'password123',
            'officer_id' => '',
        ])->assertSessionHasErrors('officer_id');
        $this->assertGuest();

        // Unverified warga logging in with valid password triggers OTP resend & redirect
        $unverifiedWarga = User::create([
            'name' => 'Warga Belum OTP',
            'email' => 'belumotp@test.local',
            'phone' => '081234560099',
            'role' => User::ROLE_WARGA,
            'village_id' => $this->tebasKuala->id,
            'password' => 'password123',
            'is_active' => false,
            'email_verified_at' => null,
        ]);

        $this->post('/login', [
            'email' => 'belumotp@test.local',
            'password' => 'password123',
        ])->assertRedirect('/verify-otp');

        Notification::assertSentTo($unverifiedWarga, OtpVerificationNotification::class);
    }

    public function test_login_page_hides_demo_credentials_in_production_mode(): void
    {
        $nonProdHtml = $this->get('/login')->assertOk()->getContent();
        $this->assertStringContainsString('Akun Pengujian Cepat', $nonProdHtml);
        $this->assertStringContainsString('bpbd@jagesambas.test', $nonProdHtml);

        $originalEnv = app()->environment();
        app()->detectEnvironment(static fn (): string => 'production');
        try {
            $prodHtml = $this->get('/login')->assertOk()->getContent();
            $this->assertStringNotContainsString('Akun Pengujian Cepat', $prodHtml);
            $this->assertStringNotContainsString('bpbd@jagesambas.test', $prodHtml);
            $this->assertStringNotContainsString('operator.tebas@jagesambas.test', $prodHtml);
            $this->assertStringNotContainsString('fillDemo(', $prodHtml);
        } finally {
            app()->detectEnvironment(static fn (): string => $originalEnv);
        }
    }
}
