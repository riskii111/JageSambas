<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\FloodReport;
use App\Models\SusceptibilityModel;
use App\Models\User;
use App\Models\Village;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JageSambasRbacTest extends TestCase
{
    use RefreshDatabase;

    private Village $tebasKuala;
    private Village $pemangkatKota;
    private User $warga;
    private User $operatorTebas;
    private User $adminBpbd;

    protected function setUp(): void
    {
        parent::setUp();

        $kecTebas = District::create(['code' => '61.01.02', 'name' => 'Tebas']);
        $kecPemangkat = District::create(['code' => '61.01.05', 'name' => 'Pemangkat']);

        $this->tebasKuala = Village::create([
            'district_id' => $kecTebas->id,
            'code_adm4' => '61.01.02.2001',
            'name' => 'Tebas Kuala',
            'latitude' => 1.2189,
            'longitude' => 109.1695,
        ]);

        $this->pemangkatKota = Village::create([
            'district_id' => $kecPemangkat->id,
            'code_adm4' => '61.01.05.2001',
            'name' => 'Pemangkat Kota',
            'is_coastal' => true,
            'latitude' => 1.1764,
            'longitude' => 108.9725,
        ]);

        $this->warga = User::create([
            'name' => 'Warga Rahasia',
            'email' => 'warga.rahasia@test.local',
            'phone' => '081234567890',
            'role' => User::ROLE_WARGA,
            'village_id' => $this->tebasKuala->id,
            'password' => 'password',
            'is_active' => true,
        ]);

        $this->operatorTebas = User::create([
            'name' => 'Operator Tebas',
            'email' => 'op.tebas@test.local',
            'role' => User::ROLE_OPERATOR_DESA,
            'village_id' => $this->tebasKuala->id,
            'password' => 'password',
            'is_active' => true,
        ]);

        $this->adminBpbd = User::create([
            'name' => 'Admin BPBD',
            'email' => 'bpbd@test.local',
            'role' => User::ROLE_ADMIN_BPBD,
            'password' => 'password',
            'is_active' => true,
        ]);

        SusceptibilityModel::create([
            'version' => 'RF-v1.0',
            'algorithm' => 'Random Forest',
            'metrics_json' => ['note' => 'test'],
            'feature_importance_json' => ['Elevasi' => 50],
            'status' => 'draft',
        ]);
    }

    public function test_public_map_is_accessible_and_hides_reporter_pii(): void
    {
        FloodReport::create([
            'report_code' => 'JS-TEST-001',
            'user_id' => $this->warga->id,
            'village_id' => $this->tebasKuala->id,
            'latitude' => 1.2190,
            'longitude' => 109.1700,
            'water_level' => 'selutut',
            'description' => 'Air selutut di jalan utama.',
            'status' => FloodReport::STATUS_TERVERIFIKASI,
            'verified_by' => $this->operatorTebas->id,
            'verified_at' => now(),
        ]);

        $this->get('/')->assertOk();

        $response = $this->getJson('/api/public/map-data')->assertOk();
        $json = $response->getContent();

        $this->assertStringContainsString('JS-TEST-001', $json);
        $this->assertStringNotContainsString('Warga Rahasia', $json);
        $this->assertStringNotContainsString('081234567890', $json);
        $this->assertStringNotContainsString('warga.rahasia@test.local', $json);
    }

    public function test_warga_can_submit_report_and_is_blocked_from_operator_and_bpbd(): void
    {
        $this->actingAs($this->warga);

        $this->get('/lapor')->assertOk();
        $this->get('/laporan-saya')->assertOk();

        $this->post('/lapor', [
            'village_id' => $this->tebasKuala->id,
            'latitude' => 1.2191,
            'longitude' => 109.1701,
            'water_level' => 'selutut',
            'description' => 'Air masuk halaman rumah warga setinggi lutut.',
        ])->assertRedirect('/laporan-saya');

        $this->assertDatabaseHas('flood_reports', [
            'user_id' => $this->warga->id,
            'village_id' => $this->tebasKuala->id,
            'status' => FloodReport::STATUS_MENUNGGU,
        ]);

        $this->get('/desa/dashboard')->assertForbidden();
        $this->get('/bpbd/dashboard')->assertForbidden();
    }

    public function test_operator_desa_is_locked_to_own_village_and_blocked_from_bpbd(): void
    {
        $otherVillageReport = FloodReport::create([
            'report_code' => 'JS-OTHER-002',
            'user_id' => $this->warga->id,
            'village_id' => $this->pemangkatKota->id,
            'latitude' => 1.1765,
            'longitude' => 108.9729,
            'water_level' => 'sepinggang',
            'description' => 'Laporan di Pemangkat Kota.',
            'status' => FloodReport::STATUS_MENUNGGU,
        ]);

        $this->actingAs($this->operatorTebas);

        $this->get('/desa/dashboard')->assertOk();
        $this->get('/bpbd/dashboard')->assertForbidden();

        // Operator Tebas Kuala ditolak (403) jika mencoba memverifikasi laporan Pemangkat Kota
        $this->patch("/desa/verifikasi/{$otherVillageReport->id}", [
            'status' => FloodReport::STATUS_TERVERIFIKASI,
        ])->assertForbidden();
    }

    public function test_admin_bpbd_can_access_command_center_publish_model_and_export_csv(): void
    {
        $model = SusceptibilityModel::firstOrFail();

        $this->actingAs($this->adminBpbd);

        $this->get('/bpbd/dashboard')->assertOk();
        $this->get('/bpbd/model-ai')->assertOk();
        $this->get('/bpbd/audit-log')->assertOk();

        $this->post("/bpbd/model-ai/{$model->id}/publish")
            ->assertRedirect('/bpbd/model-ai');

        $this->assertDatabaseHas('susceptibility_models', [
            'id' => $model->id,
            'status' => 'published',
        ]);

        $this->get('/bpbd/rekap/csv')->assertOk();
    }

    public function test_role_redirection_on_root_and_dashboard(): void
    {
        // 1. Guest pada /dashboard diarahkan ke /login
        $this->get('/dashboard')->assertRedirect('/login');

        // 2. Warga pada /dashboard diarahkan ke public map (/)
        $this->actingAs($this->warga);
        $this->get('/dashboard')->assertRedirect('/');

        // 3. Operator Desa pada / dan /dashboard diarahkan ke /desa/dashboard
        $this->actingAs($this->operatorTebas);
        $this->get('/')->assertRedirect('/desa/dashboard');
        $this->get('/dashboard')->assertRedirect('/desa/dashboard');

        // 4. Admin BPBD pada / dan /dashboard diarahkan ke /bpbd/dashboard
        $this->actingAs($this->adminBpbd);
        $this->get('/')->assertRedirect('/bpbd/dashboard');
        $this->get('/dashboard')->assertRedirect('/bpbd/dashboard');
    }

    public function test_operator_desa_sees_isolated_sidebar_and_verifier_note_displays_for_warga(): void
    {
        // Buat laporan warga di Tebas Kuala
        $report = FloodReport::create([
            'report_code' => 'JS-TK-009',
            'user_id' => $this->warga->id,
            'village_id' => $this->tebasKuala->id,
            'latitude' => 1.2190,
            'longitude' => 109.1700,
            'water_level' => 'selutut',
            'description' => 'Genangan di RT 01 Tebas Kuala.',
            'status' => FloodReport::STATUS_MENUNGGU,
        ]);

        // Login sebagai Operator Desa Tebas Kuala
        $this->actingAs($this->operatorTebas);

        $response = $this->get('/desa/dashboard')->assertOk();
        $response->assertSee('OPERATOR DESA · Tebas Kuala');
        $response->assertSee('Pantauan Desa');
        $response->assertSee('Verifikasi Laporan');
        $response->assertSee('Kelola Posko');
        $response->assertSee('Riwayat & Rekap');
        $response->assertDontSee('Laporan Saya');
        $response->assertDontSee('Pusdalops BPBD');

        // Buka halaman Riwayat & Rekap (/desa/riwayat-rekap)
        $rekapResponse = $this->get('/desa/riwayat-rekap')->assertOk();
        $rekapResponse->assertSee('Riwayat & Rekapitulasi Laporan Banjir Desa');
        $rekapResponse->assertSee('Cetak Rekap Laporan');

        // Operator memverifikasi laporan dengan catatan petugas
        $note = 'Petugas Posko Tebas Kuala telah melakukan pengecekan dan bantuan telah disalurkan.';
        $this->patch("/desa/verifikasi/{$report->id}", [
            'status' => FloodReport::STATUS_TERVERIFIKASI,
            'water_level' => 'selutut',
            'dusun' => 'Dusun Sejahtera',
            'rt_rw' => 'RT 01 / RW 02',
            'verifier_note' => $note,
        ])->assertRedirect("/desa/verifikasi?report_id={$report->id}");

        $report->refresh();
        $this->assertEquals(FloodReport::STATUS_TERVERIFIKASI, $report->status);
        $this->assertEquals($note, $report->verifier_note);

        // Login kembali sebagai Warga: Catatan petugas harus tampil di Riwayat Laporan (/laporan-saya)
        $this->actingAs($this->warga);
        $wargaResponse = $this->get('/laporan-saya')->assertOk();
        $wargaResponse->assertSee('JS-TK-009');
        $wargaResponse->assertSee($note);
    }

    public function test_admin_bpbd_sees_isolated_sidebar_and_can_access_peta_and_posko(): void
    {
        $this->actingAs($this->adminBpbd);

        $dashboardResponse = $this->get('/bpbd/dashboard')->assertOk();
        $dashboardResponse->assertSee('ADMINISTRATOR · BPBD KAB. SAMBAS');
        $dashboardResponse->assertSee('Dashboard Kabupaten');
        $dashboardResponse->assertSee('Peta Sebaran');
        $dashboardResponse->assertSee('Semua Laporan');
        $dashboardResponse->assertSee('Data Posko');
        $dashboardResponse->assertSee('Manajemen Operator');
        $dashboardResponse->assertDontSee('Laporan Saya');

        // Akses menu Peta Sebaran Kabupaten
        $this->get('/bpbd/peta')->assertOk();

        // Akses menu Data Posko & Wilayah
        $this->get('/bpbd/posko')->assertOk();

        // Admin dapat menambah titik posko evakuasi kabupaten
        $this->post('/bpbd/posko', [
            'village_id' => $this->tebasKuala->id,
            'name' => 'Posko Induk Tebas Kuala BPBD',
            'latitude' => 1.2195,
            'longitude' => 109.1705,
            'capacity' => 300,
            'occupancy' => 45,
            'status' => 'aktif',
        ])->assertRedirect('/bpbd/posko');

        $this->assertDatabaseHas('evacuation_posts', [
            'name' => 'Posko Induk Tebas Kuala BPBD',
            'village_id' => $this->tebasKuala->id,
            'capacity' => 300,
        ]);
    }
}
