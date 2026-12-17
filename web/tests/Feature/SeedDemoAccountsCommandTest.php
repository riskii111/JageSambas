<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\FloodReport;
use App\Models\User;
use App\Models\Village;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SeedDemoAccountsCommandTest extends TestCase
{
    use RefreshDatabase;

    private function seedTebasKuala(): Village
    {
        $district = District::create([
            'code' => '61.01.04',
            'name' => 'Tebas',
        ]);

        return Village::create([
            'district_id' => $district->id,
            'code_adm4' => '61.01.04.2001',
            'name' => 'Tebas Kuala',
            'latitude' => 1.227875,
            'longitude' => 109.142292,
            'official_alert_status' => 'normal',
        ]);
    }

    public function test_command_fails_when_villages_table_is_empty(): void
    {
        $this->artisan('jagesambas:seed-demo')
            ->expectsOutputToContain('Tabel desa masih kosong')
            ->assertFailed();
    }

    public function test_command_creates_three_demo_accounts_and_optional_samples(): void
    {
        $village = $this->seedTebasKuala();

        $this->artisan('jagesambas:seed-demo', [
            '--password' => 'JageSambas#2026',
            '--with-samples' => true,
        ])
            ->expectsOutputToContain('3 akun pengujian JageSambas berhasil disiapkan')
            ->assertSuccessful();

        $warga = User::where('email', 'warga@jagesambas.test')->firstOrFail();
        $operator = User::where('email', 'operator.tebas@jagesambas.test')->firstOrFail();
        $bpbd = User::where('email', 'bpbd@jagesambas.test')->firstOrFail();

        $this->assertSame(User::ROLE_WARGA, $warga->role);
        $this->assertNull($warga->officer_id);
        $this->assertTrue($warga->is_active);
        $this->assertTrue(Hash::check('JageSambas#2026', (string) $warga->password));

        $this->assertSame(User::ROLE_OPERATOR_DESA, $operator->role);
        $this->assertSame('OPD-61.01.04.2001', $operator->officer_id);
        $this->assertSame($village->id, $operator->village_id);
        $this->assertTrue($operator->is_active);
        $this->assertTrue(Hash::check('JageSambas#2026', (string) $operator->password));

        $this->assertSame(User::ROLE_ADMIN_BPBD, $bpbd->role);
        $this->assertSame('PUSDALOPS-6101-001', $bpbd->officer_id);
        $this->assertNull($bpbd->village_id);
        $this->assertTrue($bpbd->is_active);
        $this->assertTrue(Hash::check('JageSambas#2026', (string) $bpbd->password));

        $this->assertDatabaseHas('flood_reports', ['report_code' => 'JS-2026-0140']);
        $this->assertDatabaseHas('flood_reports', ['report_code' => 'JS-2026-0142']);
        $this->assertSame('waspada', $village->fresh()->official_alert_status);
        $this->assertSame(2, FloodReport::count());
    }

    public function test_command_rejects_missing_or_short_password_in_production(): void
    {
        $this->seedTebasKuala();

        $this->app->detectEnvironment(fn () => 'production');

        $this->artisan('jagesambas:seed-demo')
            ->expectsOutputToContain('--password wajib diisi minimal 8 karakter')
            ->assertFailed();

        $this->artisan('jagesambas:seed-demo', ['--password' => 'short'])
            ->expectsOutputToContain('--password wajib diisi minimal 8 karakter')
            ->assertFailed();

        $this->artisan('jagesambas:seed-demo', ['--password' => 'JageSambas#2026'])
            ->assertSuccessful();
    }
}
