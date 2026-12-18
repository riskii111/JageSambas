<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\EvacuationPost;
use App\Models\FloodReport;
use App\Models\SusceptibilityModel;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\Village;
use App\Models\WeatherObservation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use App\Notifications\OtpVerificationNotification;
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

        $tebasPoly = json_encode([
            'type' => 'Polygon',
            'coordinates' => [[[109.15, 1.20], [109.19, 1.20], [109.19, 1.24], [109.15, 1.24], [109.15, 1.20]]],
        ]);
        $pemangkatPoly = json_encode([
            'type' => 'Polygon',
            'coordinates' => [[[108.95, 1.15], [108.99, 1.15], [108.99, 1.19], [108.95, 1.19], [108.95, 1.15]]],
        ]);

        // Tanpa mengisi susceptibility_level -> harus bernilai NULL ("Belum dianalisis"), bukan default 'sedang'
        $this->tebasKuala = Village::create([
            'district_id' => $kecTebas->id,
            'code_adm4' => '61.01.02.2001',
            'name' => 'Tebas Kuala',
            'latitude' => 1.22,
            'longitude' => 109.17,
            'boundary_geojson' => $tebasPoly,
        ]);

        $this->pemangkatKota = Village::create([
            'district_id' => $kecPemangkat->id,
            'code_adm4' => '61.01.05.2001',
            'name' => 'Pemangkat Kota',
            'is_coastal' => true,
            'susceptibility_level' => 'tinggi',
            'latitude' => 1.17,
            'longitude' => 108.97,
            'boundary_geojson' => $pemangkatPoly,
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
            'officer_id' => 'OPD-61.01.02.2001',
            'village_id' => $this->tebasKuala->id,
            'password' => 'password',
            'is_active' => true,
        ]);

        $this->adminBpbd = User::create([
            'name' => 'Admin BPBD',
            'email' => 'bpbd@test.local',
            'role' => User::ROLE_ADMIN_BPBD,
            'officer_id' => 'PUSDALOPS-6101-001',
            'password' => 'password',
            'is_active' => true,
        ]);

        SusceptibilityModel::create([
            'version' => 'RF-v1.0',
            'algorithm' => 'Random Forest',
            'trained_at' => now(),
            'dataset_info' => 'Groundsource 78 pos : 78 neg',
            'input_variables_json' => ['elevasi_m', 'slope_deg'],
            'metrics_json' => ['auc_roc' => 0.767],
            'feature_importance_json' => ['Elevasi' => 50],
            'layer_file_path' => 'data/batas_desa_kerawanan_sambas.geojson',
            'status' => 'draft',
        ]);
    }

    public function test_un_analyzed_village_defaults_to_null_and_missing_weather_is_not_normal(): void
    {
        $this->assertNull($this->tebasKuala->fresh()->susceptibility_level);

        // Tanpa analisis kerawanan & tanpa data cuaca -> tidak boleh menyatakan "Normal"
        $alert = $this->pemangkatKota->computedSystemAlert(0);
        $this->assertSame('belum_tersedia', $alert['code']);

        // Tambah cuaca hujan lebat -> matriks sistem berubah Waspada meski official_alert_status masih 'normal'
        WeatherObservation::create([
            'village_id' => $this->pemangkatKota->id,
            'forecast_time' => now(),
            'weather_condition' => 'Hujan Lebat',
            'rainfall_mm' => 20.5,
            'source' => 'BMKG',
            'fetched_at' => now(),
        ]);

        $waspadaAlert = $this->pemangkatKota->fresh()->computedSystemAlert(0);
        $this->assertSame('waspada', $waspadaAlert['code']);
        $this->assertSame('normal', $this->pemangkatKota->fresh()->official_alert_status);
    }

    public function test_public_map_hides_pii_and_rounds_report_coordinates(): void
    {
        FloodReport::create([
            'report_code' => 'JS-TEST-001',
            'user_id' => $this->warga->id,
            'village_id' => $this->tebasKuala->id,
            'latitude' => 1.2248123,
            'longitude' => 109.1749321,
            'water_level' => 'selutut',
            'description' => '<script>alert("xss")</script> Air selutut di depan rumah.',
            'status' => FloodReport::STATUS_TERVERIFIKASI,
            'verified_by' => $this->operatorTebas->id,
            'verified_at' => now(),
        ]);

        $this->get('/')->assertOk();
        $this->get('/peta')->assertOk();
        $this->get('/posko-evakuasi')->assertOk();
        $this->get('/panduan-siaga')->assertOk();

        $response = $this->getJson('/api/public/map-data')->assertOk();
        $json = $response->getContent();

        $this->assertStringContainsString('JS-TEST-001', $json);
        $this->assertStringNotContainsString('Warga Rahasia', $json);
        $this->assertStringNotContainsString('081234567890', $json);
        $this->assertStringNotContainsString('1.2248123', $json);
        $this->assertStringNotContainsString('<script>', $json);
        $this->assertSame(1.22, $response->json('verified_reports.0.latitude'));
        $this->assertSame(109.17, $response->json('verified_reports.0.longitude'));
    }

    public function test_spatial_detection_and_report_validation_within_sambas_polygon(): void
    {
        $this->getJson('/api/spatial/detect-village?lat=1.22&lng=109.17')
            ->assertOk()
            ->assertJsonPath('found', true)
            ->assertJsonPath('village_name', 'Tebas Kuala');

        Storage::fake('local');
        $this->actingAs($this->warga);

        $this->get('/lapor')->assertOk();
        $this->get('/laporan-saya')->assertOk();

        // Tolak koordinat di luar Kab. Sambas (mis. Jakarta)
        $this->post('/lapor', [
            'village_id' => $this->tebasKuala->id,
            'latitude' => -6.2,
            'longitude' => 106.8,
            'water_level' => 'selutut',
            'description' => 'Tes di luar batas wilayah Kabupaten Sambas.',
        ])->assertSessionHasErrors('latitude');

        // Tolak jika pilih Tebas Kuala tapi koordinat jatuh di Pemangkat Kota
        $this->post('/lapor', [
            'village_id' => $this->tebasKuala->id,
            'latitude' => 1.17,
            'longitude' => 108.97,
            'water_level' => 'selutut',
            'description' => 'Koordinat berada di Pemangkat tetapi memilih Tebas Kuala.',
        ])->assertSessionHasErrors('village_id');

        // Berhasil jika koordinat benar-benar di dalam poligon Tebas Kuala + unggah foto ke disk privat
        $fakeJpg = base64_decode('/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA=');
        $this->post('/lapor', [
            'village_id' => $this->tebasKuala->id,
            'latitude' => 1.221,
            'longitude' => 109.171,
            'water_level' => 'selutut',
            'description' => 'Air masuk halaman rumah warga setinggi lutut.',
            'photo' => UploadedFile::fake()->createWithContent('banjir.jpg', $fakeJpg),
        ])->assertRedirect('/laporan-saya');

        $report = FloodReport::latest('id')->firstOrFail();
        Storage::disk('local')->assertExists($report->photo_path);

        // Sebelum diverifikasi, tamu publik ditolak (403) melihat foto
        auth()->logout();
        $this->get("/foto-laporan/{$report->id}")->assertForbidden();
    }

    public function test_big_2026_poltesa_detects_sebayan_and_nearby_border_villages(): void
    {
        $kecSambas = District::create(['code' => '61.01.01', 'name' => 'Sambas']);
        $seedVillages = collect(json_decode((string) file_get_contents(database_path('seeders/data/villages_seed.json')), true) ?: []);

        $created = [];
        foreach (['61.01.01.2011', '61.01.01.2010', '61.01.01.2024'] as $adm4) {
            $row = $seedVillages->firstWhere('code_adm4', $adm4);
            $this->assertNotNull($row, "Data seed desa {$adm4} harus tersedia di villages_seed.json.");
            $created[$adm4] = Village::create([
                'district_id' => $kecSambas->id,
                'code_adm4' => $adm4,
                'name' => $row['name'],
                'latitude' => $row['latitude'],
                'longitude' => $row['longitude'],
                'susceptibility_level' => $row['susceptibility_level'] ?? null,
                'susceptibility_score' => $row['susceptibility_score'] ?? null,
                'high_risk_area_pct' => $row['high_risk_area_pct'] ?? null,
                'elevasi_m' => $row['elevasi_m'] ?? null,
                'jarak_sungai_m' => $row['jarak_sungai_m'] ?? null,
                'boundary_geojson' => json_encode($row['boundary_geojson']),
            ]);
        }

        cache()->flush();

        // Titik GPS pengguna di Lab Terpadu / Jurusan MI POLTESA -> harus terdeteksi Desa Sebayan (Perbup 17/2023)
        $resLab = $this->getJson('/api/spatial/detect-village?lat=1.380454&lng=109.319453')
            ->assertOk()
            ->assertJsonPath('found', true)
            ->assertJsonPath('village_name', 'Sebayan');

        $nearby = $resLab->json('nearby_villages');
        $this->assertIsArray($nearby);
        $this->assertNotEmpty($nearby, 'Titik perbatasan POLTESA harus menampilkan desa tetangga dalam radius <= 200 m.');
        foreach ($nearby as $nb) {
            $this->assertLessThanOrEqual(200, (int) ($nb['distance_m'] ?? 999));
        }
        $nearbyNames = collect($nearby)->pluck('name')->all();
        $this->assertContains('Tanjung Mekar', $nearbyNames);

        // Titik Gedung Kuliah Terpadu III POLTESA -> juga harus masuk Desa Sebayan
        $this->getJson('/api/spatial/detect-village?lat=1.380300&lng=109.320100')
            ->assertOk()
            ->assertJsonPath('found', true)
            ->assertJsonPath('village_name', 'Sebayan');

        $sebayanId = $created['61.01.01.2011']->id;
        $html = $this->get("/peta?village_id={$sebayanId}&from_gps=1&gps_lat=1.380454&gps_lng=109.319453")
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('Desa Sebayan', $html);
        $this->assertStringContainsString('Batas resmi: BIG Skala 1:10.000 (Edisi 2026', $html);
        $this->assertStringNotContainsString('Dekat perbatasan desa', $html);
    }

    public function test_operator_desa_is_locked_to_own_village_and_blocked_from_bpbd(): void
    {
        $otherVillageReport = FloodReport::create([
            'report_code' => 'JS-OTHER-002',
            'user_id' => $this->warga->id,
            'village_id' => $this->pemangkatKota->id,
            'latitude' => 1.17,
            'longitude' => 108.97,
            'water_level' => 'sepinggang',
            'description' => 'Laporan di Pemangkat Kota.',
            'status' => FloodReport::STATUS_MENUNGGU,
        ]);

        $this->actingAs($this->operatorTebas);

        $this->get('/desa/dashboard')->assertOk();
        $this->get('/desa/verifikasi')->assertOk();
        $this->get('/desa/posko')->assertOk();
        $this->get('/desa/riwayat-rekap')->assertOk();
        $this->get('/bpbd/dashboard')->assertForbidden();
        $this->patch("/desa/verifikasi/{$otherVillageReport->id}", [
            'status' => FloodReport::STATUS_TERVERIFIKASI,
        ])->assertForbidden();
    }

    public function test_admin_bpbd_can_publish_model_with_metadata_and_export_csv(): void
    {
        $model = SusceptibilityModel::firstOrFail();
        $this->assertNotNull($model->trained_at);
        $this->assertNotNull($model->layer_file_path);

        $this->actingAs($this->adminBpbd);

        $this->get('/bpbd/dashboard')->assertOk();
        $this->get('/bpbd/peta')->assertOk();
        $this->get('/bpbd/laporan')->assertOk();
        $this->get('/bpbd/posko')->assertOk();
        $this->get('/bpbd/model-ai')->assertOk();
        $this->get('/bpbd/operator')->assertOk();
        $this->get('/bpbd/audit-log')->assertOk();
        $this->post("/bpbd/model-ai/{$model->id}/publish")->assertRedirect('/bpbd/model-ai');
        $this->assertDatabaseHas('susceptibility_models', ['id' => $model->id, 'status' => 'published']);
        $this->get('/bpbd/rekap/csv')->assertOk();
    }

    public function test_all_193_village_polygons_have_unique_adm4_codes_and_verified_mapping(): void
    {
        $mapping = json_decode((string) file_get_contents(public_path('data/pemetaan_kode_desa_sambas.json')), true);
        $villages = json_decode((string) file_get_contents(database_path('seeders/data/villages_seed.json')), true);

        $this->assertIsArray($mapping);
        $this->assertIsArray($villages);
        $this->assertSame(193, $mapping['total_poligon_desa']);
        $this->assertCount(193, $mapping['pemetaan']);
        $this->assertCount(193, $villages);

        $codes = array_column($villages, 'code_adm4');
        foreach ($codes as $code) {
            $this->assertMatchesRegularExpression('/^61\.01\.\d{2}\.\d{4}$/', (string) $code);
        }
        $this->assertCount(193, array_unique($codes), 'Setiap poligon dari 193 desa harus punya tepat 1 code_adm4 unik.');

        $byPcode = collect($mapping['pemetaan'])->keyBy('pcode_bps');
        $this->assertSame('61.01.09.2001', $byPcode['ID6101080002']['code_adm4'] ?? null); // Kaliau' (Sajingan Besar)
        $this->assertSame('61.01.10.2002', $byPcode['ID6101041003']['code_adm4'] ?? null); // Sei Sapak (Subah)
        $this->assertSame('61.01.15.2001', $byPcode['ID6101042007']['code_adm4'] ?? null); // Semanjang -> Rantau Panjang (Sebawi)
        $this->assertNotEmpty($byPcode['ID6101042007']['keterangan'] ?? null);
        $this->assertNotEmpty($byPcode['ID6101042007']['sumber'] ?? null);
    }

    public function test_citizen_report_extractor_never_hallucinates_missing_fields(): void
    {
        $extractor = app(\App\Services\CitizenReportExtractorService::class);

        $explicit = $extractor->extractDeterministic(
            'Air merendam jalan dan halaman rumah di Dusun Mekar Sari RT 03/RW 02 setinggi lutut.',
            'selutut'
        );
        $this->assertSame('Dusun Mekar Sari', $explicit['dusun']);
        $this->assertSame('RT 03 / RW 02', $explicit['rt_rw']);

        $unmentioned = $extractor->extractDeterministic(
            'Air naik cepat sejak subuh di sekitar jembatan desa.',
            'sepinggang'
        );
        $this->assertSame('Belum diketahui', $unmentioned['dusun']);
        $this->assertSame('Belum diketahui', $unmentioned['rt_rw']);
    }

    public function test_warga_registration_requires_6_digit_email_otp_verification(): void
    {
        Notification::fake();

        $this->post('/register', [
            'name' => 'Budi Santoso',
            'email' => 'budi.otp@test.local',
            'phone' => '081299998888',
            'village_id' => $this->tebasKuala->id,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect('/verify-otp');

        $this->assertGuest();

        $user = User::where('email', 'budi.otp@test.local')->firstOrFail();
        $this->assertFalse($user->is_active);
        $this->assertNotNull($user->otp_code);
        $this->assertNotSame(6, strlen($user->otp_code));

        $capturedOtp = null;
        Notification::assertSentTo($user, OtpVerificationNotification::class, function (OtpVerificationNotification $notification) use (&$capturedOtp): bool {
            $capturedOtp = $notification->otp;

            return strlen($notification->otp) === 6;
        });

        $this->assertNotNull($capturedOtp);
        $this->assertTrue(Hash::check($capturedOtp, $user->otp_code));

        // Kode OTP salah -> ditolak dan tetap guest
        $this->post('/verify-otp', ['otp_code' => $capturedOtp === '000000' ? '111111' : '000000'])
            ->assertSessionHasErrors('otp_code');
        $this->assertGuest();

        // Kode OTP benar -> akun aktif, email_verified_at terisi, dan langsung login ke /laporan-saya
        $this->post('/verify-otp', ['otp_code' => $capturedOtp])
            ->assertRedirect('/laporan-saya');

        $this->assertAuthenticatedAs($user->fresh());
        $this->assertTrue($user->fresh()->is_active);
        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->assertNull($user->fresh()->otp_code);
        $this->assertSame(0, $user->fresh()->otp_attempts);
    }

    public function test_officer_login_requires_matching_official_officer_id(): void
    {
        // Petugas login tanpa officer_id -> ditolak
        $this->post('/login', [
            'email' => 'bpbd@test.local',
            'password' => 'password',
        ])->assertSessionHasErrors('officer_id');
        $this->assertGuest();

        // Petugas login dengan officer_id salah -> ditolak
        $this->post('/login', [
            'email' => 'bpbd@test.local',
            'password' => 'password',
            'officer_id' => 'NIP-SEMBARANG-999',
        ])->assertSessionHasErrors('officer_id');
        $this->assertGuest();

        // Petugas login dengan officer_id resmi yang sesuai -> berhasil
        $this->post('/login', [
            'email' => 'bpbd@test.local',
            'password' => 'password',
            'officer_id' => 'PUSDALOPS-6101-001',
        ])->assertRedirect('/bpbd/dashboard');
        $this->assertAuthenticatedAs($this->adminBpbd);
    }

    public function test_officer_registration_requires_valid_role_invitation_code_and_config(): void
    {
        Notification::fake();
        config()->set('auth.registration_codes.operator_desa', 'OPD-SAMBAS-2026');
        config()->set('auth.registration_codes.admin_bpbd', 'BPBD-SAMBAS-2026');

        // Login & register pages render role-specific links and tabs
        $this->get('/login')
            ->assertOk()
            ->assertSee('Daftar Operator Desa')
            ->assertSee('Daftar Admin BPBD');

        $this->get('/register?role=admin_bpbd')
            ->assertOk()
            ->assertSee('Daftar Akun Admin BPBD');

        // Daftar admin_bpbd tanpa kode undangan -> ditolak
        $this->post('/register', [
            'role' => User::ROLE_ADMIN_BPBD,
            'name' => 'Penipu Ngaku BPBD',
            'email' => 'penipu@test.local',
            'phone' => '081200001111',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('registration_code');

        // Kode Operator tidak berlaku untuk Admin BPBD
        $this->post('/register', [
            'role' => User::ROLE_ADMIN_BPBD,
            'registration_code' => 'OPD-SAMBAS-2026',
            'name' => 'Salah Kode BPBD',
            'email' => 'salah.bpbd@test.local',
            'phone' => '081200001112',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('registration_code');

        // Kode Admin BPBD tidak berlaku untuk Operator Desa
        $this->post('/register', [
            'role' => User::ROLE_OPERATOR_DESA,
            'registration_code' => 'BPBD-SAMBAS-2026',
            'village_id' => $this->tebasKuala->id,
            'name' => 'Salah Kode Operator',
            'email' => 'salah.op@test.local',
            'phone' => '081200001113',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('registration_code');

        // Config kosong -> pendaftaran mandiri petugas otomatis ditolak
        config()->set('auth.registration_codes.admin_bpbd', '');
        $this->post('/register', [
            'role' => User::ROLE_ADMIN_BPBD,
            'registration_code' => 'BPBD-SAMBAS-2026',
            'name' => 'Nonaktif Config BPBD',
            'email' => 'nonaktif.bpbd@test.local',
            'phone' => '081200001114',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('registration_code');

        $this->assertDatabaseMissing('users', ['email' => 'penipu@test.local']);
        $this->assertDatabaseMissing('users', ['email' => 'salah.bpbd@test.local']);
        $this->assertDatabaseMissing('users', ['email' => 'salah.op@test.local']);
        $this->assertDatabaseMissing('users', ['email' => 'nonaktif.bpbd@test.local']);
    }

    public function test_operator_desa_registration_with_valid_code_and_otp_issues_officer_id(): void
    {
        Notification::fake();
        config()->set('auth.registration_codes.operator_desa', 'OPD-SAMBAS-2026');

        // Operator Desa wajib memilih desa tugas
        $this->post('/register', [
            'role' => User::ROLE_OPERATOR_DESA,
            'registration_code' => 'OPD-SAMBAS-2026',
            'name' => 'Operator Tanpa Desa',
            'email' => 'op.nodesa@test.local',
            'phone' => '081200003331',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('village_id');

        $this->post('/register', [
            'role' => User::ROLE_OPERATOR_DESA,
            'registration_code' => 'OPD-SAMBAS-2026',
            'village_id' => $this->tebasKuala->id,
            'name' => 'Rina Operator Baru',
            'email' => 'rina.op@test.local',
            'phone' => '081200003332',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect('/verify-otp');

        $this->assertGuest();

        $user = User::where('email', 'rina.op@test.local')->firstOrFail();
        $this->assertSame(User::ROLE_OPERATOR_DESA, $user->role);
        $this->assertSame($this->tebasKuala->id, $user->village_id);
        $this->assertNull($user->officer_id);
        $this->assertFalse($user->is_active);

        $capturedOtp = null;
        Notification::assertSentTo($user, OtpVerificationNotification::class, function (OtpVerificationNotification $notification) use (&$capturedOtp): bool {
            $capturedOtp = $notification->otp;

            return strlen($notification->otp) === 6;
        });

        $response = $this->post('/verify-otp', ['otp_code' => $capturedOtp])
            ->assertRedirect('/desa/dashboard');

        $fresh = $user->fresh();
        $this->assertAuthenticatedAs($fresh);
        $this->assertTrue($fresh->is_active);
        $this->assertNotNull($fresh->email_verified_at);
        $this->assertNotNull($fresh->officer_id);
        $this->assertStringStartsWith('OPD-', $fresh->officer_id);
        $response->assertSessionHas('success', function (string $msg) use ($fresh): bool {
            return str_contains($msg, $fresh->officer_id);
        });
    }

    public function test_admin_bpbd_registration_with_valid_code_and_otp_without_village_issues_officer_id(): void
    {
        Notification::fake();
        config()->set('auth.registration_codes.admin_bpbd', 'BPBD-SAMBAS-2026');

        $this->post('/register', [
            'role' => User::ROLE_ADMIN_BPBD,
            'registration_code' => 'BPBD-SAMBAS-2026',
            'name' => 'Dedi Pusdalops Baru',
            'email' => 'dedi.bpbd@test.local',
            'phone' => '081200004441',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect('/verify-otp');

        $this->assertGuest();

        $user = User::where('email', 'dedi.bpbd@test.local')->firstOrFail();
        $this->assertSame(User::ROLE_ADMIN_BPBD, $user->role);
        $this->assertNull($user->village_id);
        $this->assertNull($user->officer_id);
        $this->assertFalse($user->is_active);

        $capturedOtp = null;
        Notification::assertSentTo($user, OtpVerificationNotification::class, function (OtpVerificationNotification $notification) use (&$capturedOtp): bool {
            $capturedOtp = $notification->otp;

            return strlen($notification->otp) === 6;
        });

        $response = $this->post('/verify-otp', ['otp_code' => $capturedOtp])
            ->assertRedirect('/bpbd/dashboard');

        $fresh = $user->fresh();
        $this->assertAuthenticatedAs($fresh);
        $this->assertTrue($fresh->is_active);
        $this->assertNotNull($fresh->email_verified_at);
        $this->assertNull($fresh->village_id);
        $this->assertNotNull($fresh->officer_id);
        $this->assertStringStartsWith('PUSDALOPS-6101-', $fresh->officer_id);
        $response->assertSessionHas('success', function (string $msg) use ($fresh): bool {
            return str_contains($msg, $fresh->officer_id);
        });
    }

    public function test_admin_bpbd_can_save_rotate_and_disable_officer_registration_codes(): void
    {
        Notification::fake();
        config()->set('auth.registration_codes.operator_desa', 'OPD-ENV-2026');
        config()->set('auth.registration_codes.admin_bpbd', 'BPBD-ENV-2026');

        // Non-admin ditolak (403)
        $this->actingAs($this->warga)
            ->patch('/bpbd/operator/registration-codes', [
                'role' => User::ROLE_OPERATOR_DESA,
                'action' => 'rotate',
            ])->assertForbidden();

        $this->actingAs($this->operatorTebas)
            ->patch('/bpbd/operator/registration-codes', [
                'role' => User::ROLE_ADMIN_BPBD,
                'action' => 'rotate',
            ])->assertForbidden();

        // Halaman /bpbd/operator/tambah merender kartu kontrol kode undangan
        $this->actingAs($this->adminBpbd)
            ->get('/bpbd/operator/tambah')
            ->assertOk()
            ->assertSee('Kode Undangan Registrasi Mandiri');

        // Admin BPBD menyimpan kode kustom untuk Operator Desa
        $this->actingAs($this->adminBpbd)
            ->patch('/bpbd/operator/registration-codes', [
                'role' => User::ROLE_OPERATOR_DESA,
                'action' => 'save',
                'code' => 'OPD-BARU-999',
            ])->assertRedirect('/bpbd/operator/tambah')
            ->assertSessionHas('success');

        $this->post('/logout');

        // Kode .env lama ditolak setelah diganti
        $this->post('/register', [
            'role' => User::ROLE_OPERATOR_DESA,
            'registration_code' => 'OPD-ENV-2026',
            'village_id' => $this->tebasKuala->id,
            'name' => 'Op Pakai Kode Lama',
            'email' => 'op.lama@test.local',
            'phone' => '081200005551',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('registration_code');

        // Kode kustom baru diterima
        $this->post('/register', [
            'role' => User::ROLE_OPERATOR_DESA,
            'registration_code' => 'OPD-BARU-999',
            'village_id' => $this->tebasKuala->id,
            'name' => 'Op Pakai Kode Baru',
            'email' => 'op.baru@test.local',
            'phone' => '081200005552',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect('/verify-otp');

        // Admin BPBD acak ulang kode Admin BPBD
        $this->actingAs($this->adminBpbd)
            ->patch('/bpbd/operator/registration-codes', [
                'role' => User::ROLE_ADMIN_BPBD,
                'action' => 'rotate',
            ])->assertRedirect('/bpbd/operator/tambah')
            ->assertSessionHas('success');

        $rotatedBpbdCode = SystemSetting::registrationCodeForRole(User::ROLE_ADMIN_BPBD);
        $this->assertStringStartsWith('BPBD-', $rotatedBpbdCode);
        $this->assertNotSame('BPBD-ENV-2026', $rotatedBpbdCode);

        // Admin BPBD menonaktifkan sementara pendaftaran Operator Desa -> menimpa fallback .env
        $this->actingAs($this->adminBpbd)
            ->patch('/bpbd/operator/registration-codes', [
                'role' => User::ROLE_OPERATOR_DESA,
                'action' => 'disable',
            ])->assertRedirect('/bpbd/operator/tambah')
            ->assertSessionHas('success');

        $this->post('/logout');

        // Kode acak baru untuk Admin BPBD diterima, kode .env lama ditolak
        $this->post('/register', [
            'role' => User::ROLE_ADMIN_BPBD,
            'registration_code' => 'BPBD-ENV-2026',
            'name' => 'Admin Kode Lama',
            'email' => 'bpbd.lama@test.local',
            'phone' => '081200005553',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('registration_code');

        $this->post('/register', [
            'role' => User::ROLE_ADMIN_BPBD,
            'registration_code' => $rotatedBpbdCode,
            'name' => 'Admin Kode Acak',
            'email' => 'bpbd.acak@test.local',
            'phone' => '081200005554',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect('/verify-otp');

        // Operator Desa tetap ditolak saat dinonaktifkan walaupun mengirim kode .env lama atau kode lama
        $this->post('/register', [
            'role' => User::ROLE_OPERATOR_DESA,
            'registration_code' => 'OPD-ENV-2026',
            'village_id' => $this->tebasKuala->id,
            'name' => 'Op Saat Nonaktif',
            'email' => 'op.nonaktif@test.local',
            'phone' => '081200005555',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('registration_code');
    }

    public function test_renkon_thresholds_and_upstream_downstream_das_banjir_kiriman(): void
    {
        $kecSubah = District::create(['code' => '61.01.10', 'name' => 'Subah', 'das_zone' => 'hulu']);
        $kecSambas = District::create(['code' => '61.01.01', 'name' => 'Sambas', 'das_zone' => 'tengah_hilir']);

        $desaSubah = Village::create([
            'district_id' => $kecSubah->id,
            'code_adm4' => '61.01.10.2004',
            'name' => 'Tebuah Elok',
            'susceptibility_level' => 'tinggi',
            'latitude' => 1.10,
            'longitude' => 109.52,
        ]);

        $desaSambas = Village::create([
            'district_id' => $kecSambas->id,
            'code_adm4' => '61.01.01.2001',
            'name' => 'Dalam Kaum',
            'susceptibility_level' => 'tinggi',
            'latitude' => 1.36,
            'longitude' => 109.32,
        ]);

        // Hulu (Subah) hujan lebat 85 mm (ambang Siaga 1 Renkon), Hilir (Sambas) cerah 0 mm
        WeatherObservation::create([
            'village_id' => $desaSubah->id,
            'forecast_time' => now(),
            'weather_condition' => 'Hujan Lebat',
            'rainfall_mm' => 85.0,
            'source' => 'BMKG',
            'fetched_at' => now(),
        ]);
        WeatherObservation::create([
            'village_id' => $desaSambas->id,
            'forecast_time' => now(),
            'weather_condition' => 'Cerah Berawan',
            'rainfall_mm' => 0.0,
            'source' => 'BMKG',
            'fetched_at' => now(),
        ]);

        // Di hilir (Sambas), tanpa hujan lokal tetap muncul Waspada Banjir Kiriman bila hulu hujan lebat
        $kirimanAlert = $desaSambas->fresh('district')->computedSystemAlert(0, 'Kec. Subah (85 mm)');
        $this->assertSame('waspada', $kirimanAlert['code']);
        $this->assertTrue($kirimanAlert['is_banjir_kiriman']);

        // Ambang Siaga 2 (101-150 mm) & Siaga 3 (>150 mm)
        $siagaAlert = Village::evaluateAlertMatrix($desaSubah, (object) ['rainfall_mm' => 120.0, 'weather_condition' => 'Hujan Sangat Lebat'], 0);
        $this->assertSame('siaga', $siagaAlert['code']);

        $awasAlert = Village::evaluateAlertMatrix($desaSubah, (object) ['rainfall_mm' => 165.0, 'weather_condition' => 'Hujan Ekstrem'], 0);
        $this->assertSame('awas', $awasAlert['code']);

        // Moda evakuasi sesuai karakteristik wilayah Renkon
        $this->assertStringContainsString('Truk', $desaSubah->evacuationGuidance('waspada')['evacuation_mode']);
        $this->assertStringContainsString('Perahu', $desaSambas->evacuationGuidance('waspada')['evacuation_mode']);
    }

    public function test_citizen_report_extractor_recovers_explicit_rt_rw_when_gemini_returns_unknown(): void
    {
        config(['services.gemini.key' => 'fake-test-gemini-key']);
        config(['services.gemini.model' => 'gemini-3.5-flash-lite']);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode([
                                'dusun' => 'Dusun Suka Maju',
                                'rt_rw' => 'Belum diketahui',
                                'dampak_utama' => 'Permukiman/rumah warga',
                            ]),
                        ]],
                    ],
                ]],
            ], 200),
        ]);

        $extractor = app(\App\Services\CitizenReportExtractorService::class);
        $result = $extractor->extract(
            'Air setinggi lutut merendam rumah di Dusun Suka Maju RT 02/RW 01.',
            'selutut'
        );

        $this->assertSame('Dusun Suka Maju', $result['dusun']);
        $this->assertSame('RT 02 / RW 01', $result['rt_rw']);
        $this->assertStringContainsString('Gemini AI', $result['catatan_ai']);
    }

    public function test_bpbd_knowledge_assistant_returns_grounded_gemini_and_fallback_answers_without_pii(): void
    {
        EvacuationPost::create([
            'village_id' => $this->pemangkatKota->id,
            'name' => 'GOR Pemangkat Kota',
            'post_category' => 'Pos Lapangan',
            'latitude' => 1.1790,
            'longitude' => 108.9750,
            'capacity' => 300,
            'occupancy' => 0,
            'status' => 'aktif',
            'access_mode' => 'Evakuasi Darat Menjauhi Pantai & Muara',
        ]);

        WeatherObservation::create([
            'village_id' => $this->pemangkatKota->id,
            'forecast_time' => now(),
            'weather_condition' => 'Hujan Sedang',
            'rainfall_mm' => 25.0,
            'source' => 'BMKG',
            'fetched_at' => now(),
        ]);

        FloodReport::create([
            'report_code' => 'JS-PII-TEST-99',
            'user_id' => $this->warga->id,
            'village_id' => $this->pemangkatKota->id,
            'latitude' => 1.171234,
            'longitude' => 108.971234,
            'water_level' => 'selutut',
            'description' => 'Pelapor Warga Rahasia 081234567890 melaporkan genangan.',
            'status' => FloodReport::STATUS_TERVERIFIKASI,
            'verified_by' => $this->operatorTebas->id,
            'verified_at' => now(),
        ]);

        Cache::flush();

        // 1. Validasi pertanyaan terlalu pendek ditolak 422
        $this->postJson('/api/assistant/ask', ['question' => 'hi'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('question');

        // 2. Uji respons Gemini Grounded (mocked 200 OK) & pastikan nol PII dikirim keluar
        config(['services.gemini.key' => 'fake-test-gemini-key']);
        config(['services.gemini.model' => 'gemini-3.5-flash-lite']);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::sequence()
                ->push([
                    'candidates' => [[
                        'content' => [
                            'parts' => [[
                                'text' => 'Desa Pemangkat Kota memiliki kerawanan Tinggi dengan curah hujan 25 mm. Posko terdekat: GOR Pemangkat Kota. Ambang Renkon BPBD: 50–100 mm Waspada, 101–150 mm Siaga, >150 mm Awas.',
                            ]],
                        ],
                    ]],
                ], 200)
                ->push('Server Error', 500),
        ]);

        $resGemini = $this->postJson('/api/assistant/ask', [
            'question' => 'Bagaimana kondisi Pemangkat Kota dan ambang hujan Renkon?',
            'village_id' => $this->pemangkatKota->id,
        ])->assertOk();

        $resGemini->assertJsonPath('mode', 'gemini_grounded');
        $this->assertStringContainsString('Pemangkat Kota', (string) $resGemini->json('answer'));
        $this->assertContains('Desa Pemangkat Kota (Kec. Pemangkat)', $resGemini->json('matched_locations') ?? []);
        $this->assertNotEmpty($resGemini->json('sources'));

        Http::assertSent(function ($request) {
            $body = json_encode($request->data());

            return str_contains($request->url(), 'generativelanguage.googleapis.com')
                && ! str_contains($request->url(), '?key=')
                && $request->hasHeader('x-goog-api-key', 'fake-test-gemini-key')
                && ! str_contains((string) $body, 'Warga Rahasia')
                && ! str_contains((string) $body, '081234567890')
                && ! str_contains((string) $body, '1.171234');
        });

        // 3. Uji fallback deterministik saat API Gemini mengembalikan 500
        Cache::flush();
        $resFallback = $this->postJson('/api/assistant/ask', [
            'question' => 'Bagaimana kondisi Pemangkat Kota dan ambang hujan Renkon?',
            'village_id' => $this->pemangkatKota->id,
        ])->assertOk();

        $resFallback->assertJsonPath('mode', 'fallback_grounded');
        $fallbackAnswer = (string) $resFallback->json('answer');
        $this->assertStringContainsString('50–100 mm', $fallbackAnswer);
        $this->assertStringContainsString('0821-4930-0028', $fallbackAnswer);
        $this->assertStringNotContainsString('Warga Rahasia', $fallbackAnswer);
        $this->assertStringNotContainsString('081234567890', $fallbackAnswer);
    }

    public function test_sedada_plus_escalates_alert_and_posko_update_rbac_and_views_work_cleanly(): void
    {
        // 1. Pastikan tinggi air sedada_plus (>110 cm) terverifikasi naik ke status AMPD awas
        FloodReport::create([
            'report_code' => 'JS-AWAS-110',
            'user_id' => $this->warga->id,
            'village_id' => $this->pemangkatKota->id,
            'latitude' => 1.1705,
            'longitude' => 108.9705,
            'water_level' => 'sedada_plus',
            'description' => 'Air mencapai dada orang dewasa di Dusun Pantai.',
            'status' => FloodReport::STATUS_TERVERIFIKASI,
            'verified_by' => $this->operatorTebas->id,
            'verified_at' => now(),
        ]);

        $alertAwas = $this->pemangkatKota->fresh()->computedSystemAlert(1, null, 'sedada_plus');
        $this->assertSame('kejadian_terlaporkan', $alertAwas['code']);
        $this->assertSame('awas', $alertAwas['ampd_level']);
        $this->assertStringContainsString('>60 cm', $alertAwas['reason']);

        // 2. Uji update kapasitas/status posko oleh Operator Desa (hanya milik desa tugasnya) & Admin BPBD
        $postTebas = EvacuationPost::create([
            'village_id' => $this->tebasKuala->id,
            'name' => 'Posko Resmi Tebas Kuala',
            'post_category' => 'Pos Lapangan',
            'latitude' => 1.2210,
            'longitude' => 109.1670,
            'capacity' => 200,
            'occupancy' => 10,
            'status' => 'aktif',
        ]);
        $postPemangkat = EvacuationPost::create([
            'village_id' => $this->pemangkatKota->id,
            'name' => 'Posko Resmi Pemangkat Kota',
            'post_category' => 'Pos Lapangan',
            'latitude' => 1.1790,
            'longitude' => 108.9750,
            'capacity' => 300,
            'occupancy' => 25,
            'status' => 'aktif',
        ]);

        // Operator Tebas berhasil memperbarui posko Tebas Kuala
        $this->actingAs($this->operatorTebas)
            ->patch("/desa/posko/{$postTebas->id}", [
                'capacity' => 220,
                'occupancy' => 55,
                'status' => 'aktif',
            ])
            ->assertRedirect('/desa/posko');

        $this->assertDatabaseHas('evacuation_posts', [
            'id' => $postTebas->id,
            'capacity' => 220,
            'occupancy' => 55,
            'status' => 'aktif',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $this->operatorTebas->id,
            'action' => 'update_evacuation_post',
        ]);

        // Operator Tebas ditolak (403) memperbarui posko Pemangkat Kota
        $this->actingAs($this->operatorTebas)
            ->patch("/desa/posko/{$postPemangkat->id}", [
                'capacity' => 300,
                'occupancy' => 100,
                'status' => 'penuh',
            ])
            ->assertForbidden();

        // Admin BPBD dapat memperbarui posko lintas desa
        $this->actingAs($this->adminBpbd)
            ->patch("/bpbd/posko/{$postPemangkat->id}", [
                'capacity' => 320,
                'occupancy' => 120,
                'status' => 'penuh',
            ])
            ->assertRedirect('/bpbd/posko');

        $this->assertDatabaseHas('evacuation_posts', [
            'id' => $postPemangkat->id,
            'capacity' => 320,
            'occupancy' => 120,
            'status' => 'penuh',
        ]);

        // 3. Verifikasi halaman publik /posko-evakuasi bebas dummy hardcoded & peta publik punya simulasi gerak
        auth()->logout();
        $poskoPage = $this->get('/posko-evakuasi')->assertOk()->getContent();
        $this->assertStringContainsString('Posko Resmi Tebas Kuala', $poskoPage);
        $this->assertStringNotContainsString('0812-5678-9011', $poskoPage);

        $publicMapPage = $this->get('/peta')->assertOk()->getContent();
        $this->assertStringContainsString('toggleEvacSimulation', $publicMapPage);

        // 4. Verifikasi foto laporan di /laporan-saya & /desa/verifikasi memakai /foto-laporan/, bukan storage/reports/
        $reportWithPhoto = FloodReport::create([
            'report_code' => 'JS-FOTO-01',
            'user_id' => $this->warga->id,
            'village_id' => $this->tebasKuala->id,
            'latitude' => 1.221,
            'longitude' => 109.171,
            'water_level' => 'selutut',
            'description' => 'Air selutut depan pasar Tebas.',
            'photo_path' => 'reports/sample.jpg',
            'status' => FloodReport::STATUS_MENUNGGU,
        ]);

        $laporanSayaHtml = $this->actingAs($this->warga)->get('/laporan-saya')->assertOk()->getContent();
        $this->assertStringContainsString('/foto-laporan/' . $reportWithPhoto->id, $laporanSayaHtml);
        $this->assertStringNotContainsString('storage/reports/', $laporanSayaHtml);

        $verifikasiHtml = $this->actingAs($this->operatorTebas)->get('/desa/verifikasi')->assertOk()->getContent();
        $this->assertStringContainsString('/foto-laporan/' . $reportWithPhoto->id, $verifikasiHtml);
        $this->assertStringNotContainsString('storage/reports/', $verifikasiHtml);
        $this->assertStringContainsString('memerlukan_perbaikan', $verifikasiHtml);

        // 5. Verifikasi peta admin BPBD (/bpbd/peta) memuat layer kerawanan & posko
        $bpbdPetaHtml = $this->actingAs($this->adminBpbd)->get('/bpbd/peta')->assertOk()->getContent();
        $this->assertStringContainsString('kerawanan_raster_sambas.png', $bpbdPetaHtml);
        $this->assertStringContainsString('Posko Resmi Tebas Kuala', $bpbdPetaHtml);
    }

    public function test_bpbd_historical_flood_recap_2017_2025_is_integrated_across_map_dashboard_model_ai_and_assistant(): void
    {
        $history = json_decode((string) file_get_contents(public_path('data/bpbd_flood_history_2017_2025.json')), true);
        $this->assertIsArray($history);
        $this->assertSame(124, $history['summary']['villages_affected'] ?? null);
        $this->assertSame(69, $history['summary']['total_flood_events'] ?? null);
        $this->assertSame(62392, $history['summary']['total_houses_flooded'] ?? null);
        $this->assertSame(91.1, $history['ml_external_validation']['ml_recall_pct'] ?? null);

        $meta = json_decode((string) file_get_contents(public_path('data/model_metadata_seed.json')), true);
        $this->assertSame(113, $meta['bpbd_historical_validation_2017_2025']['ml_tinggi_sedang_count'] ?? null);

        $kecSubah = District::create(['code' => '61.01.10', 'name' => 'Subah', 'das_zone' => 'hulu']);
        $sabung = Village::create([
            'district_id' => $kecSubah->id,
            'code_adm4' => '61.01.10.2004',
            'name' => 'Sabung',
            'susceptibility_score' => 0.242,
            'susceptibility_level' => 'rendah',
            'krb_bahaya_kelas' => 'sedang',
            'krb_kapasitas_kelas' => 'sedang',
            'krb_risiko_kelas' => 'sedang',
            'bpbd_flood_years_count' => 5,
            'bpbd_flood_years_json' => [2020, 2021, 2023, 2024, 2025],
            'bpbd_flood_types' => 'Banjir',
            'latitude' => 1.15,
            'longitude' => 109.45,
        ]);

        Cache::flush();

        // 1. Peta publik & API memuat riwayat banjir BPBD dan catatan titik buta hulu
        $mapHtml = $this->get('/peta?village_id=' . $sabung->id)->assertOk()->getContent();
        $this->assertStringContainsString('5 Tahun Terdampak', $mapHtml);
        $this->assertStringContainsString('Langganan Banjir', $mapHtml);
        $this->assertStringContainsString('Catatan Wilayah Hulu/Perbukitan', $mapHtml);

        $mapData = $this->getJson('/api/public/map-data?village_id=' . $sabung->id)->assertOk();
        $mapData->assertJsonPath('villages.0.bpbd_flood_years_count', 5);
        $mapData->assertJsonPath('villages.0.bpbd_flood_types', 'Banjir');
        $this->assertStringNotContainsString('Warga Rahasia', $mapData->getContent());

        // 2. Dashboard Admin BPBD menampilkan grafik tren 2017-2025 & kolom riwayat desa
        $dashboardHtml = $this->actingAs($this->adminBpbd)->get('/bpbd/dashboard')->assertOk()->getContent();
        $this->assertStringContainsString('Tren Historis Banjir Kab. Sambas', $dashboardHtml);
        $this->assertStringContainsString('62.392', $dashboardHtml);
        $this->assertStringContainsString('Tempapan Hulu', $dashboardHtml);
        $this->assertStringContainsString('Bukit Segoler', $dashboardHtml);
        $this->assertStringContainsString('5 thn', $dashboardHtml);

        // 3. Halaman Model AI Admin BPBD menampilkan validasi eksternal BPBD 91,1% & kolom riwayat
        $modelAiHtml = $this->actingAs($this->adminBpbd)->get('/bpbd/model-ai')->assertOk()->getContent();
        $this->assertStringContainsString('Validasi Eksternal Historis', $modelAiHtml);
        $this->assertStringContainsString('113 / 124 Desa (91,1%)', $modelAiHtml);
        $this->assertStringContainsString('Riwayat BPBD', $modelAiHtml);

        // 4. Asisten AI BPBD (mode fallback) menyertakan data historis 2017-2025 & sumber rekap BPBD
        config(['services.gemini.key' => '']);
        $resAssistant = $this->postJson('/api/assistant/ask', [
            'question' => 'Bagaimana riwayat banjir 2017-2025 di Desa Sabung dan desa langganan Sambas?',
            'village_id' => $sabung->id,
        ])->assertOk();

        $resAssistant->assertJsonPath('mode', 'fallback_grounded');
        $answer = (string) $resAssistant->json('answer');
        $this->assertStringContainsString('5 tahun', $answer);
        $this->assertStringContainsString('62.392', $answer);
        $this->assertStringContainsString('Tempapan Hulu', $answer);
        $this->assertStringContainsString('91,1%', $answer);
        $this->assertContains('Rekap Kejadian Bencana BPBD 2017–2025', $resAssistant->json('sources') ?? []);
    }

    public function test_bmkg_service_selects_nearest_current_slot_and_bpbd_can_sync_and_verify_reports_with_instant_cache_clear(): void
    {
        // 1. Pastikan slot cuaca 3-jaman yang PALING DEKAT waktu sekarang terpilih (bukan 2 hari ke depan)
        WeatherObservation::create([
            'village_id' => $this->pemangkatKota->id,
            'forecast_time' => now()->addHours(1),
            'weather_condition' => 'Hujan Sedang',
            'rainfall_mm' => 18.0,
            'source' => 'BMKG (api.bmkg.go.id)',
            'fetched_at' => now(),
        ]);
        WeatherObservation::create([
            'village_id' => $this->pemangkatKota->id,
            'forecast_time' => now()->addDays(2),
            'weather_condition' => 'Cerah Berawan',
            'rainfall_mm' => 0.0,
            'source' => 'BMKG (api.bmkg.go.id)',
            'fetched_at' => now(),
        ]);

        Cache::flush();
        $bmkg = app(\App\Services\BmkgWeatherService::class);
        $weatherMap = $bmkg->resolveCurrentDistrictWeatherMap();
        $pemangkatWeather = $weatherMap[$this->pemangkatKota->district_id] ?? null;

        $this->assertNotNull($pemangkatWeather);
        $this->assertSame('Hujan Sedang', $pemangkatWeather['weather_condition']);
        $this->assertSame(18.0, $pemangkatWeather['rainfall_mm']);
        $this->assertFalse($pemangkatWeather['is_stale']);

        // 2. Laporan warga di desa tanpa Operator Desa (Pemangkat Kota) dapat diverifikasi Admin BPBD & langsung tembus cache
        $this->getJson('/api/public/map-data')->assertOk(); // hangatkan cache peta

        $pendingReport = FloodReport::create([
            'report_code' => 'JS-BPBD-VER-01',
            'user_id' => $this->warga->id,
            'village_id' => $this->pemangkatKota->id,
            'latitude' => 1.1705,
            'longitude' => 108.9705,
            'water_level' => 'sepinggang',
            'description' => 'Air setinggi pinggang di jalan utama Pemangkat Kota.',
            'status' => FloodReport::STATUS_MENUNGGU,
        ]);

        // Warga & Operator Tebas tidak boleh memverifikasi lewat rute BPBD
        $this->actingAs($this->warga)
            ->patch("/bpbd/laporan/{$pendingReport->id}/verifikasi", ['status' => FloodReport::STATUS_TERVERIFIKASI])
            ->assertForbidden();
        $this->actingAs($this->operatorTebas)
            ->patch("/bpbd/laporan/{$pendingReport->id}/verifikasi", ['status' => FloodReport::STATUS_TERVERIFIKASI])
            ->assertForbidden();

        // Admin BPBD memverifikasi laporan -> audit log & cache terhapus seketika
        $this->actingAs($this->adminBpbd)
            ->patch("/bpbd/laporan/{$pendingReport->id}/verifikasi", [
                'status' => FloodReport::STATUS_TERVERIFIKASI,
                'verifier_note' => 'Terverifikasi eskalasi BPBD.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('flood_reports', [
            'id' => $pendingReport->id,
            'status' => FloodReport::STATUS_TERVERIFIKASI,
            'verified_by' => $this->adminBpbd->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $this->adminBpbd->id,
            'action' => 'bpbd_verify_override',
        ]);

        // Segera terlihat pada /api/public/map-data tanpa menunggu TTL cache
        $mapAfterVerify = $this->getJson('/api/public/map-data')->assertOk()->getContent();
        $this->assertStringContainsString('JS-BPBD-VER-01', $mapAfterVerify);

        // 3. RBAC & sinkronisasi manual BMKG oleh Admin BPBD
        $this->actingAs($this->operatorTebas)->post('/bpbd/bmkg/sync')->assertForbidden();

        Http::fake([
            'api.bmkg.go.id/*' => Http::response([
                'data' => [[
                    'cuaca' => [[
                        [
                            'local_datetime' => now('Asia/Jakarta')->addHour()->format('Y-m-d H:i:s'),
                            'weather_desc' => 'Hujan Ringan',
                            'tp' => 4.2,
                            't' => 28,
                            'hu' => 86,
                        ],
                    ]],
                ]],
            ], 200),
        ]);

        $this->actingAs($this->adminBpbd)
            ->post('/bpbd/bmkg/sync')
            ->assertRedirect('/bpbd/dashboard');

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $this->adminBpbd->id,
            'action' => 'sync_bmkg_weather',
        ]);
    }

    public function test_public_map_and_forms_include_maxzoom_clickable_villages_gmaps_backup_and_gps_autodetect(): void
    {
        EvacuationPost::create([
            'village_id' => $this->pemangkatKota->id,
            'name' => 'Pos Lapangan Pemangkat Kota',
            'post_category' => 'Pos Lapangan',
            'latitude' => 1.1790,
            'longitude' => 108.9750,
            'capacity' => 250,
            'occupancy' => 0,
            'status' => 'aktif',
            'source_note' => 'Renkon Banjir BPBD Kab. Sambas 2026–2028',
        ]);

        Cache::flush();

        // 1. Peta publik: maxzoom basemap, poligon klik desa, sungai, Google Maps backup, & Stamet Singkawang
        $publicHtml = $this->get('/peta')->assertOk()->getContent();
        $this->assertStringContainsString('maxzoom: 19', $publicHtml);
        $this->assertStringContainsString('maxZoom: 20', $publicHtml);
        $this->assertStringNotContainsString('tile.opentopomap.org', $publicHtml);
        $this->assertStringContainsString('batas_desa_kerawanan_sambas.geojson', $publicHtml);
        $this->assertStringContainsString('sungai_osm_sambas.geojson', $publicHtml);
        $this->assertStringContainsString('google.com/maps/dir', $publicHtml);
        $this->assertStringContainsString('stamet-singkawang.bmkg.go.id', $publicHtml);
        $this->assertStringContainsString('H08_EH_Kalbar.png', $publicHtml);
        $this->assertStringContainsString('embed.windy.com/embed2.html', $publicHtml);
        $this->assertStringContainsString('zoom=7', $publicHtml);
        $this->assertStringContainsString('lat=-0.250&lon=110.900', html_entity_decode($publicHtml, ENT_QUOTES, 'UTF-8'));
        $this->assertStringContainsString('himawari-refresh-status', $publicHtml);
        $this->assertStringContainsString('https://satellite.bmkg.go.id/#7.2/1.40/109.32', $publicHtml);
        $this->assertStringContainsString('himawari-tab-windy', $publicHtml);
        $this->assertStringContainsString('himawari-tab-bmkg', $publicHtml);
        $this->assertStringNotContainsString('cartocdn.com', $publicHtml);

        // 2. Halaman Posko: maxzoom + tombol Google Maps
        $poskoHtml = $this->get('/posko-evakuasi')->assertOk()->getContent();
        $this->assertStringContainsString('maxzoom: 19', $poskoHtml);
        $this->assertStringContainsString('google.com/maps/dir', $poskoHtml);

        // 3. Form Lapor Warga: maxzoom + auto-deteksi desa dari GPS
        $laporHtml = $this->actingAs($this->warga)->get('/lapor')->assertOk()->getContent();
        $this->assertStringContainsString('maxzoom: 19', $laporHtml);
        $this->assertStringContainsString('detectAndSyncVillage', $laporHtml);

        // 4. Peta Admin BPBD & Dashboard Operator Desa: source maxzoom 19
        $bpbdPetaHtml = $this->actingAs($this->adminBpbd)->get('/bpbd/peta')->assertOk()->getContent();
        $this->assertStringContainsString('maxzoom: 19', $bpbdPetaHtml);

        $desaDashHtml = $this->actingAs($this->operatorTebas)->get('/desa/dashboard')->assertOk()->getContent();
        $this->assertStringContainsString('maxzoom: 19', $desaDashHtml);
        $this->assertStringContainsString('H08_EH_Kalbar.png', $desaDashHtml);
        $this->assertStringContainsString('embed.windy.com/embed2.html', $desaDashHtml);
        $this->assertStringContainsString('zoom=7', $desaDashHtml);
        $this->assertStringContainsString('lat=-0.250&lon=110.900', html_entity_decode($desaDashHtml, ENT_QUOTES, 'UTF-8'));
        $this->assertStringContainsString('desa-himawari-refresh-status', $desaDashHtml);
        $this->assertStringContainsString('https://satellite.bmkg.go.id/#7.2/1.40/109.32', $desaDashHtml);
        $this->assertStringContainsString('desa-himawari-tab-windy', $desaDashHtml);
        $this->assertStringContainsString('desa-himawari-tab-bmkg', $desaDashHtml);
        $this->assertStringNotContainsString('cartocdn.com', $desaDashHtml);
    }

    public function test_maps_render_193_village_points_empty_initial_search_and_gps_auto_zoom(): void
    {
        Cache::flush();

        // 1. Buka '/peta' tanpa village_id -> kotak pencarian awal kosong (allowEmpty=1), sidebar tampilkan Ringkasan Kab. Sambas (bukan hardcode Tebas Kuala), render titik 193 desa & autoLocateOnLoad
        $initialHtml = $this->get('/peta')->assertOk()->getContent();
        $this->assertStringContainsString('data-vs-allowempty="1"', $initialHtml);
        $this->assertMatchesRegularExpression('/id="public-map-village_search"\s+value=""/', $initialHtml);
        $this->assertMatchesRegularExpression('/<h2\b[^>]*>\s*Kabupaten Sambas\s*<\/h2>/', $initialHtml);
        $this->assertDoesNotMatchRegularExpression('/<h2\b[^>]*>\s*Desa Tebas Kuala\s*<\/h2>/', $initialHtml);
        $this->assertStringContainsString('village-points-circle', $initialHtml);
        $this->assertStringContainsString('toggleVillagePointsLayer', $initialHtml);
        $this->assertStringContainsString('autoLocateOnLoad', $initialHtml);

        // 2. Buka '/peta' dari hasil auto-GPS (?village_id=...&from_gps=1&...) -> sidebar tampilkan "Lokasi Anda Saat Ini", kotak pencarian tetap kosong
        $gpsHtml = $this->get('/peta?village_id=' . $this->pemangkatKota->id . '&from_gps=1&gps_lat=1.17&gps_lng=108.97')
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('Lokasi Anda Saat Ini', $gpsHtml);
        $this->assertStringContainsString('Desa Pemangkat Kota', $gpsHtml);
        $this->assertMatchesRegularExpression('/id="public-map-village_search"\s+value=""/', $gpsHtml);

        // 3. Buka '/peta' dari pencarian manual (?village_id=...) -> kotak pencarian terisi nama desa yang dicari
        $manualHtml = $this->get('/peta?village_id=' . $this->pemangkatKota->id)->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/id="public-map-village_search"\s+value="Desa Pemangkat Kota, Kec\. Pemangkat"/', $manualHtml);

        // 4. Peta Admin BPBD & Operator Desa memuat titik desa Sambas
        $bpbdPetaHtml = $this->actingAs($this->adminBpbd)->get('/bpbd/peta')->assertOk()->getContent();
        $this->assertStringContainsString('bpbd-village-points-circle', $bpbdPetaHtml);
        $this->assertStringContainsString('toggleBpbdVillages', $bpbdPetaHtml);

        $desaDashHtml = $this->actingAs($this->operatorTebas)->get('/desa/dashboard')->assertOk()->getContent();
        $this->assertStringContainsString('desa-village-points-circle', $desaDashHtml);
        $this->assertStringContainsString('toggleDesaVillages', $desaDashHtml);
    }

    public function test_all_five_maps_have_full_layer_parity_and_no_is_style_loaded_bug(): void
    {
        Cache::flush();

        // 1. Endpoint publik menyediakan array districts + villages + verified_reports + evacuation_posts tanpa PII
        $mapDataRes = $this->getJson('/api/public/map-data')->assertOk();
        $mapDataRes->assertJsonStructure([
            'districts' => [['id', 'name', 'villages_count', 'latitude', 'longitude']],
            'villages',
            'verified_reports',
            'evacuation_posts',
        ]);
        $this->assertGreaterThanOrEqual(2, count($mapDataRes->json('districts') ?? []));

        // 2. Peta Publik (/peta): punya raster, 193 titik desa, toggle banjir/posko, dropdown Layer Analisis, bebas Medan/Kecamatan & isStyleLoaded()
        $publicHtml = $this->get('/peta')->assertOk()->getContent();
        $this->assertStringContainsString('kerawanan_raster_sambas.png', $publicHtml);
        $this->assertStringContainsString('village-points-circle', $publicHtml);
        $this->assertStringContainsString('toggleFloodMarkers', $publicHtml);
        $this->assertStringContainsString('togglePoskoMarkers', $publicHtml);
        $this->assertStringContainsString('public-analysis-menu', $publicHtml);
        $this->assertStringContainsString('Layer Analisis', $publicHtml);
        $this->assertStringNotContainsString('tile.opentopomap.org', $publicHtml);
        $this->assertStringNotContainsString('toggleDistrictMarkers', $publicHtml);
        $this->assertStringContainsString('mapLoaded', $publicHtml);
        $this->assertStringNotContainsString('isStyleLoaded()', $publicHtml);

        // 3. Peta Admin BPBD (/bpbd/peta): parity basemap, tematik, poligon, sungai, dropdown Layer Analisis, GPS live, & bebas Medan/Kecamatan
        $bpbdPetaHtml = $this->actingAs($this->adminBpbd)->get('/bpbd/peta')->assertOk()->getContent();
        $this->assertStringContainsString('kerawanan_raster_sambas.png', $bpbdPetaHtml);
        $this->assertStringContainsString('bpbd-village-points-circle', $bpbdPetaHtml);
        $this->assertStringContainsString('batas_desa_kerawanan_sambas.geojson', $bpbdPetaHtml);
        $this->assertStringContainsString('sungai_osm_sambas.geojson', $bpbdPetaHtml);
        $this->assertStringContainsString('setBpbdBasemap', $bpbdPetaHtml);
        $this->assertStringContainsString('setBpbdThematicLayer', $bpbdPetaHtml);
        $this->assertStringContainsString('toggleBpbdFloods', $bpbdPetaHtml);
        $this->assertStringContainsString('toggleBpbdPosko', $bpbdPetaHtml);
        $this->assertStringContainsString('bpbd-analysis-menu', $bpbdPetaHtml);
        $this->assertStringContainsString('btn-bpbd-gps-locate', $bpbdPetaHtml);
        $this->assertStringContainsString('bpbdGpsLocate', $bpbdPetaHtml);
        $this->assertStringNotContainsString('tile.opentopomap.org', $bpbdPetaHtml);
        $this->assertStringNotContainsString('toggleBpbdDistricts', $bpbdPetaHtml);

        // 4. Peta Operator Desa (/desa/dashboard): parity penuh kerawanan, 193 desa, banjir, posko, dropdown Layer Analisis, GPS live, & bebas chip koordinat statis/Medan/Kecamatan
        $desaDashHtml = $this->actingAs($this->operatorTebas)->get('/desa/dashboard')->assertOk()->getContent();
        $staticDesaCoord = '📍 ' . number_format((float) $this->tebasKuala->latitude, 4) . ', ' . number_format((float) $this->tebasKuala->longitude, 4);
        $this->assertStringContainsString('kerawanan_raster_sambas.png', $desaDashHtml);
        $this->assertStringContainsString('desa-village-points-circle', $desaDashHtml);
        $this->assertStringContainsString('batas_desa_kerawanan_sambas.geojson', $desaDashHtml);
        $this->assertStringContainsString('sungai_osm_sambas.geojson', $desaDashHtml);
        $this->assertStringContainsString('setDesaBasemap', $desaDashHtml);
        $this->assertStringContainsString('setDesaThematicLayer', $desaDashHtml);
        $this->assertStringContainsString('toggleDesaFloods', $desaDashHtml);
        $this->assertStringContainsString('toggleDesaPosko', $desaDashHtml);
        $this->assertStringContainsString('desa-analysis-menu', $desaDashHtml);
        $this->assertStringContainsString('btn-desa-gps-locate', $desaDashHtml);
        $this->assertStringContainsString('desaGpsLocate', $desaDashHtml);
        $this->assertStringNotContainsString($staticDesaCoord, $desaDashHtml);
        $this->assertStringNotContainsString('tile.opentopomap.org', $desaDashHtml);
        $this->assertStringNotContainsString('toggleDesaDistricts', $desaDashHtml);
        $this->assertStringContainsString('verified_reports', $desaDashHtml);
        $this->assertStringContainsString('evacuation_posts', $desaDashHtml);

        // 5. Peta Posko Evakuasi (/posko-evakuasi): fokus kerawanan banjir + posko & bebas Medan/Kecamatan
        $poskoHtml = $this->get('/posko-evakuasi')->assertOk()->getContent();
        $this->assertStringContainsString('kerawanan_raster_sambas.png', $poskoHtml);
        $this->assertStringContainsString('setPoskoBasemap', $poskoHtml);
        $this->assertStringContainsString('togglePoskoKerawanan', $poskoHtml);
        $this->assertStringContainsString('togglePoskoMarkers', $poskoHtml);
        $this->assertStringNotContainsString('btn-posko-villages', $poskoHtml);
        $this->assertStringNotContainsString('btn-posko-floods', $poskoHtml);
        $this->assertStringNotContainsString('btn-posko-districts', $poskoHtml);
        $this->assertStringNotContainsString('tile.opentopomap.org', $poskoHtml);
        $this->assertStringNotContainsString('togglePoskoDistricts', $poskoHtml);

        // 6. Peta Form Lapor Warga (/lapor): kerawanan ML, 193 titik desa, banjir terverifikasi, posko, & bebas Medan/Kecamatan
        $laporHtml = $this->actingAs($this->warga)->get('/lapor')->assertOk()->getContent();
        $this->assertStringContainsString('kerawanan_raster_sambas.png', $laporHtml);
        $this->assertStringContainsString('lapor-village-points-circle', $laporHtml);
        $this->assertStringContainsString('setLaporBasemap', $laporHtml);
        $this->assertStringContainsString('verified_reports', $laporHtml);
        $this->assertStringContainsString('evacuation_posts', $laporHtml);
        $this->assertStringContainsString('toggleLaporFloods', $laporHtml);
        $this->assertStringContainsString('toggleLaporPosko', $laporHtml);
        $this->assertStringContainsString('toggleLaporVillages', $laporHtml);
        $this->assertStringNotContainsString('tile.opentopomap.org', $laporHtml);
        $this->assertStringNotContainsString('toggleLaporDistricts', $laporHtml);
    }

    public function test_precise_osm_village_and_district_coordinates_and_polygon_highlight(): void
    {
        $villages = json_decode((string) file_get_contents(database_path('seeders/data/villages_seed.json')), true);
        $districts = json_decode((string) file_get_contents(public_path('data/districts_seed.json')), true);

        $this->assertCount(193, $villages);
        $this->assertCount(19, $districts);

        $tumuk = collect($villages)->firstWhere('name', 'Tumuk Manggis');
        $this->assertNotNull($tumuk);
        $this->assertLessThan(1.375, (float) $tumuk['latitude']);
        $this->assertSame('osm_place_village', $tumuk['coord_source'] ?? null);

        $osmResolved = collect($villages)->filter(fn ($v) => ($v['coord_source'] ?? '') !== 'polygon_centroid')->count();
        $this->assertGreaterThan(100, $osmResolved);

        foreach ($districts as $d) {
            $this->assertNotEmpty($d['capital_name'] ?? null);
            $this->assertGreaterThan(0.95, (float) $d['latitude']);
            $this->assertLessThan(2.12, (float) $d['latitude']);
        }

        // Endpoint /api/public/map-data mengembalikan code_adm4 desa serta koordinat resmi & capital_name kecamatan
        $tebasDist = District::where('name', 'Tebas')->firstOrFail();
        $tebasDist->update([
            'capital_name' => 'Tebas',
            'latitude' => 1.222093,
            'longitude' => 109.138413,
        ]);
        Cache::flush();

        $mapDataRes = $this->getJson('/api/public/map-data')->assertOk();
        $mapDataRes->assertJsonStructure([
            'districts' => [['id', 'name', 'capital_name', 'villages_count', 'latitude', 'longitude']],
            'villages' => [['id', 'code_adm4', 'name', 'latitude', 'longitude']],
        ]);
        $tebasApiDist = collect($mapDataRes->json('districts'))->firstWhere('name', 'Tebas');
        $this->assertSame('Tebas', $tebasApiDist['capital_name'] ?? null);
        $this->assertEqualsWithDelta(1.222093, (float) ($tebasApiDist['latitude'] ?? 0), 0.0001);

        // Peta multi-desa utama menyertakan highlight poligon batas desa terpilih, dan peta posko menyertakan outline batas desa
        $this->assertStringContainsString('batas-desa-selected-line', $this->get('/peta')->assertOk()->getContent());
        $this->assertStringContainsString('bpbd-batas-desa-selected-line', $this->actingAs($this->adminBpbd)->get('/bpbd/peta')->assertOk()->getContent());
        $this->assertStringContainsString('desa-batas-desa-selected-line', $this->actingAs($this->operatorTebas)->get('/desa/dashboard')->assertOk()->getContent());
        $this->assertStringContainsString('posko-batas-desa-outline', $this->get('/posko-evakuasi')->assertOk()->getContent());
    }

    public function test_big_inatide_pemangkat_service_computes_real_harmonic_tide_and_renders_for_coastal_villages(): void
    {
        $raw = json_decode((string) file_get_contents(public_path('data/big_inatide_pemangkat.json')), true);
        $this->assertIsArray($raw);
        $this->assertFalse($raw['is_simulated'] ?? true);
        $this->assertSame('PMKT', $raw['station']['code'] ?? null);

        $formzahl = (float) ($raw['classification']['formzahl'] ?? 0.0);
        $this->assertGreaterThanOrEqual(0.25, $formzahl);
        $this->assertLessThanOrEqual(1.50, $formzahl);

        $tideService = app(\App\Services\BigTideService::class);
        $summary = $tideService->getCurrentSummary();
        $this->assertIsArray($summary);
        $this->assertFalse($summary['is_simulated']);
        $this->assertSame('PMKT', $summary['station_code']);
        $this->assertCount(24, $summary['hourly_24h']);
        $this->assertGreaterThanOrEqual(0.45, $summary['current_height_m']);
        $this->assertLessThanOrEqual(2.55, $summary['current_height_m']);
        $this->assertGreaterThanOrEqual($summary['peak_low']['height_m'], $summary['peak_high']['height_m']);

        foreach ($summary['hourly_24h'] as $slot) {
            $this->assertGreaterThanOrEqual(0.40, $slot['height_m']);
            $this->assertLessThanOrEqual(2.55, $slot['height_m']);
        }

        // Validasi compound flood / rob note pada Village::evaluateAlertMatrix saat pasang tinggi
        $highTideMock = [
            'status_code' => 'tinggi',
            'status_label' => 'Pasang Tinggi — Waspada Rob',
            'current_height_m' => 2.18,
            'peak_high' => ['height_m' => 2.24, 'time_wib' => '14:00 WIB'],
        ];
        $compoundAlert = Village::evaluateAlertMatrix(
            $this->pemangkatKota,
            (object) ['rainfall_mm' => 18.5, 'weather_condition' => 'Hujan Lebat'],
            0,
            null,
            null,
            $highTideMock
        );
        $this->assertSame('waspada', $compoundAlert['code']);
        $this->assertStringContainsString('compound flood', strtolower($compoundAlert['reason']));
        $this->assertStringContainsString('BIG PMKT Pemangkat', $compoundAlert['reason']);

        $normalHighTideAlert = Village::evaluateAlertMatrix(
            $this->pemangkatKota,
            (object) ['rainfall_mm' => 0.0, 'weather_condition' => 'Cerah Berawan'],
            0,
            null,
            null,
            $highTideMock
        );
        $this->assertSame('normal_indikator', $normalHighTideAlert['code']);
        $this->assertStringContainsString('BIG PMKT Pemangkat', $normalHighTideAlert['reason']);

        Cache::flush();
        $coastalHtml = $this->get('/peta?village_id=' . $this->pemangkatKota->id)->assertOk()->getContent();
        $this->assertStringContainsString('Ina-Tide BIG', $coastalHtml);
        $this->assertStringContainsString('PMKT', $coastalHtml);

        $mapJson = $this->getJson('/api/public/map-data')->assertOk();
        $mapJson->assertJsonPath('coastal_tide.station_code', 'PMKT');
        $mapJson->assertJsonPath('coastal_tide.is_simulated', false);
    }

    public function test_bmkg_paloh_and_staklim_simulated_modules_render_clear_banners_and_respect_disable_flag(): void
    {
        $staklimPath = public_path(\App\Services\ClimatologyDataService::STAKLIM_OFFICIAL_REL);
        $this->assertFileExists($staklimPath);
        $staklimRaw = json_decode((string) file_get_contents($staklimPath), true);
        $this->assertIsArray($staklimRaw);
        $this->assertFalse($staklimRaw['is_simulated'] ?? true);
        $this->assertSame('e.T/KL.00.01/024/KKBR/XII/2026', $staklimRaw['official_letter_no'] ?? null);
        $this->assertCount(3, $staklimRaw['stations'] ?? []);
        $recordCount = 0;
        foreach (['subah', 'tebas', 'selakau'] as $sk) {
            foreach (['2021', '2022', '2023', '2024', '2025'] as $yr) {
                $rows = $staklimRaw['yearly_monthly'][$sk][$yr] ?? [];
                $this->assertCount(12, $rows);
                $recordCount += count($rows);
            }
        }
        $this->assertSame(180, $recordCount);
        $this->assertSame(714, $staklimRaw['yearly_monthly']['subah']['2025'][0]['mm'] ?? null);
        $this->assertSame('AN', $staklimRaw['yearly_monthly']['subah']['2025'][0]['sifat'] ?? null);
        $this->assertSame(668, $staklimRaw['yearly_monthly']['subah']['2024'][10]['mm'] ?? null);
        $this->assertSame(463, $staklimRaw['yearly_monthly']['tebas']['2025'][0]['mm'] ?? null);
        $this->assertSame(581, $staklimRaw['yearly_monthly']['selakau']['2025'][0]['mm'] ?? null);
        $this->assertSame(590, $staklimRaw['yearly_monthly']['selakau']['2024'][11]['mm'] ?? null);

        $palohPath = public_path(\App\Services\ClimatologyDataService::PALOH_OFFICIAL_REL);
        $this->assertFileExists($palohPath);
        $palohRaw = json_decode((string) file_get_contents($palohPath), true);
        $this->assertIsArray($palohRaw);
        $this->assertFalse($palohRaw['is_simulated'] ?? true);
        $this->assertSame('e.B/ME.02.04/027/KSKJ/XII/2026', $palohRaw['official_letter_no'] ?? null);
        $this->assertSame('WIOH / WMO 96535', $palohRaw['station']['code'] ?? null);
        $this->assertSame('WIOH', $palohRaw['station']['icao'] ?? null);
        $this->assertSame('96535', $palohRaw['station']['wmo_id'] ?? null);
        $this->assertSame(1.737531, $palohRaw['station']['latitude'] ?? null);
        $this->assertSame(109.322032, $palohRaw['station']['longitude'] ?? null);
        $this->assertCount(10, $palohRaw['annual_extremes'] ?? []);
        $this->assertSame(3653, $palohRaw['data_coverage']['daily_records'] ?? null);
        $this->assertSame(29224, $palohRaw['data_coverage']['hourly3_slots'] ?? null);
        $this->assertSame(327.5, $palohRaw['extreme_summary']['rx1day_max_mm'] ?? null);
        $this->assertSame(616.8, $palohRaw['extreme_summary']['rx3day_max_mm'] ?? null);
        $this->assertSame(143, $palohRaw['extreme_summary']['total_days_ge_50'] ?? null);
        $this->assertSame(34, $palohRaw['extreme_summary']['total_days_gt_100'] ?? null);
        $this->assertSame(10, $palohRaw['extreme_summary']['total_days_gt_150'] ?? null);
        $this->assertSame(5.1, $palohRaw['extreme_summary']['wet_3h_p75_mm'] ?? null);
        $this->assertSame(15.5, $palohRaw['extreme_summary']['wet_3h_p90_mm'] ?? null);
        $paloh2025 = collect($palohRaw['annual_extremes'])->firstWhere('year', 2025);
        $this->assertSame(3548.2, $paloh2025['annual_total_mm'] ?? null);

        $climatology = app(\App\Services\ClimatologyDataService::class);

        foreach ([true, false] as $allowSimFlag) {
            config(['services.jagesambas.allow_simulated_climatology' => $allowSimFlag]);
            $bundle = $climatology->getDashboardBundle();
            $this->assertTrue($bundle['has_any']);
            $this->assertFalse($bundle['any_simulated']);
            $this->assertSame('official', $bundle['paloh']['resolved_mode'] ?? null);
            $this->assertSame('official', $bundle['staklim']['resolved_mode'] ?? null);
        }

        config(['services.jagesambas.allow_simulated_climatology' => true]);

        $dashboardHtml = $this->actingAs($this->adminBpbd)->get('/bpbd/dashboard')->assertOk()->getContent();
        $this->assertStringContainsString('Analitik Curah Hujan', $dashboardHtml);
        $this->assertStringContainsString('DATA RESMI BMKG', $dashboardHtml);
        $this->assertStringContainsString('RESMI', $dashboardHtml);
        $this->assertStringContainsString('RESMI BLENDING', $dashboardHtml);
        $this->assertStringContainsString('e.B/ME.02.04/027/KSKJ/XII/2026', $dashboardHtml);
        $this->assertStringContainsString('e.T/KL.00.01/024/KKBR/XII/2026', $dashboardHtml);
        $this->assertStringContainsString('Pos Meteorologi Paloh', $dashboardHtml);
        $this->assertStringContainsString('WIOH / WMO 96535', $dashboardHtml);
        $this->assertStringContainsString("1° 44' LU, 109° 19' BT", html_entity_decode($dashboardHtml, ENT_QUOTES, 'UTF-8'));
        $this->assertStringContainsString('Stasiun Klimatologi Kelas I Kalimantan Barat', $dashboardHtml);
        $this->assertStringContainsString('327,5 mm', $dashboardHtml);
        $this->assertStringContainsString('616,8 mm', $dashboardHtml);
        $this->assertStringContainsString('Subah', $dashboardHtml);
        $this->assertStringContainsString('Tebas', $dashboardHtml);
        $this->assertStringContainsString('Selakau', $dashboardHtml);
        $this->assertStringNotContainsString('DATA SIMULASI PENGEMBANGAN', $dashboardHtml);

        // Peta publik warga TIDAK boleh menampilkan modul simulasi pengembangan
        auth()->logout();
        $publicHtml = $this->get('/peta')->assertOk()->getContent();
        $this->assertStringNotContainsString('DATA SIMULASI PENGEMBANGAN', $publicHtml);

        // Pada direktori terisolasi yang hanya berisi file simulasi, verifikasi toggle allow_simulated_climatology
        $simDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'jage_sim_clim_' . uniqid();
        $simSubDir = $simDir . DIRECTORY_SEPARATOR . 'simulated';
        @mkdir($simSubDir, 0777, true);
        @copy(
            public_path(\App\Services\ClimatologyDataService::PALOH_SIMULATED_REL),
            $simSubDir . DIRECTORY_SEPARATOR . 'bmkg_paloh_simulated.json'
        );
        @copy(
            public_path(\App\Services\ClimatologyDataService::STAKLIM_SIMULATED_REL),
            $simSubDir . DIRECTORY_SEPARATOR . 'bmkg_staklim_simulated.json'
        );
        try {
            config(['services.jagesambas.allow_simulated_climatology' => true]);
            $simBundle = $climatology->getDashboardBundle($simDir);
            $this->assertTrue($simBundle['has_any']);
            $this->assertTrue($simBundle['any_simulated']);
            $this->assertSame('simulated', $simBundle['paloh']['resolved_mode'] ?? null);
            $this->assertSame('simulated', $simBundle['staklim']['resolved_mode'] ?? null);

            config(['services.jagesambas.allow_simulated_climatology' => false]);
            $disabledBundle = $climatology->getDashboardBundle($simDir);
            $this->assertFalse($disabledBundle['has_any']);
            $this->assertNull($disabledBundle['paloh']);
            $this->assertNull($disabledBundle['staklim']);
        } finally {
            @unlink($simSubDir . DIRECTORY_SEPARATOR . 'bmkg_paloh_simulated.json');
            @unlink($simSubDir . DIRECTORY_SEPARATOR . 'bmkg_staklim_simulated.json');
            @rmdir($simSubDir);
            @rmdir($simDir);
        }

        // Pada direktori kosong tanpa file resmi dan allow_simulated = false, bundle harus kosong
        $emptyDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'jage_empty_clim_' . uniqid();
        @mkdir($emptyDir, 0777, true);
        try {
            $emptyBundle = $climatology->getDashboardBundle($emptyDir);
            $this->assertFalse($emptyBundle['has_any']);
        } finally {
            @rmdir($emptyDir);
        }

        // Saat file resmi disediakan, data resmi harus memprioritaskan diri di atas simulasi meski flag aktif
        config(['services.jagesambas.allow_simulated_climatology' => true]);
        $tmpOfficial = tempnam(sys_get_temp_dir(), 'paloh_off_');
        file_put_contents($tmpOfficial, json_encode([
            'is_simulated' => false,
            'station' => ['code' => '61010801a', 'name' => 'Pos Meteorologi Paloh Resmi'],
            'annual_extremes' => [['year' => 2024, 'rx1day_mm' => 150.0]],
        ]));

        try {
            $resolved = $climatology->loadPalohDataset($tmpOfficial, public_path(\App\Services\ClimatologyDataService::PALOH_SIMULATED_REL));
            $this->assertIsArray($resolved);
            $this->assertFalse($resolved['is_simulated']);
            $this->assertSame('official', $resolved['resolved_mode']);
            $this->assertSame('Pos Meteorologi Paloh Resmi', $resolved['station']['name']);
        } finally {
            @unlink($tmpOfficial);
        }

        // Uji fallback Asisten AI BPBD memuat data resmi Paloh 2016–2025 & nomor suratnya
        config(['services.gemini.key' => '']);
        Cache::flush();
        $resAssistant = $this->postJson('/api/assistant/ask', [
            'question' => 'kalibrasi 3 jam paloh rx1day',
        ])->assertOk();
        $resAssistant->assertJsonPath('mode', 'fallback_grounded');
        $palohAssistantAnswer = (string) $resAssistant->json('answer');
        $this->assertStringContainsString('WIOH / WMO 96535', $palohAssistantAnswer);
        $this->assertStringContainsString('327,5', $palohAssistantAnswer);
        $this->assertStringContainsString('e.B/ME.02.04/027/KSKJ/XII/2026', $palohAssistantAnswer);
    }

    public function test_bwsk_pda_feature_flag_hides_empty_layer_and_activates_when_official_data_provided(): void
    {
        $bwsk = app(\App\Services\BwskHydrologyService::class);
        $defaultPayload = $bwsk->publicPayload();
        $this->assertFalse($defaultPayload['enabled']);
        $this->assertSame([], $defaultPayload['stations']);

        Cache::flush();
        $mapData = $this->getJson('/api/public/map-data')->assertOk();
        $mapData->assertJsonPath('bwsk_pda.enabled', false);
        $mapData->assertJsonCount(0, 'bwsk_pda.stations');

        $publicHtml = $this->get('/peta')->assertOk()->getContent();
        $this->assertStringNotContainsString('btn-toggle-pda', $publicHtml);

        $bpbdPetaHtml = $this->actingAs($this->adminBpbd)->get('/bpbd/peta')->assertOk()->getContent();
        $this->assertStringNotContainsString('btn-bpbd-pda', $bpbdPetaHtml);

        // Uji aktivasi otomatis saat JSON resmi BWSK I dengan stasiun valid tersedia
        $tmpBwsk = tempnam(sys_get_temp_dir(), 'bwsk_off_');
        file_put_contents($tmpBwsk, json_encode([
            'enabled' => true,
            'is_simulated' => false,
            'agency' => 'Balai Wilayah Sungai Kalimantan I',
            'stations' => [[
                'station_code' => 'PDA-TEST-01',
                'name' => 'PDA Sungai Sambas',
                'river' => 'Sungai Sambas Besar',
                'das_zone' => 'tengah_hilir',
                'latitude' => 1.362,
                'longitude' => 109.304,
                'observation_period' => '2016-2025',
                'max_tma_cm' => 340,
                'min_tma_cm' => 95,
            ]],
        ]));

        try {
            $activePayload = $bwsk->publicPayload($tmpBwsk);
            $this->assertTrue($activePayload['enabled']);
            $this->assertSame(1, $activePayload['stations_count']);
            $this->assertSame('PDA-TEST-01', $activePayload['stations'][0]['station_code']);
        } finally {
            @unlink($tmpBwsk);
        }
    }

    public function test_flood_village_pins_smart_routing_hd_satellite_and_street_view_across_all_maps(): void
    {
        $villages = json_decode((string) file_get_contents(database_path('seeders/data/villages_seed.json')), true);
        $this->assertCount(193, $villages);

        $tumuk = collect($villages)->firstWhere('name', 'Tumuk Manggis');
        $this->assertSame('osm_place_village', $tumuk['coord_source'] ?? null);

        $tanjungMekar = collect($villages)->firstWhere('name', 'Tanjung Mekar');
        $this->assertNotNull($tanjungMekar);
        $this->assertLessThan(1.382, (float) $tanjungMekar['latitude'], 'Koordinat Tanjung Mekar harus mengikuti poligon resmi BIG 1:10.000.');

        $floodedVillages = collect($villages)->filter(fn ($v) => (int) ($v['bpbd_flood_years_count'] ?? 0) > 0);
        $this->assertCount(124, $floodedVillages);
        $floodedCentroids = $floodedVillages->filter(fn ($v) => ($v['coord_source'] ?? '') === 'polygon_centroid')->count();
        $this->assertSame(0, $floodedCentroids, 'Tidak boleh ada desa banjir yang masih memakai polygon_centroid.');

        $this->assertFileExists(public_path('data/sungai_osm_sambas.geojson'));
        $this->assertFileExists(public_path('data/sungai_hydrorivers_sambas.geojson'));

        $helperJsPath = public_path('js/jagesambas-map-helpers.js');
        $this->assertFileExists($helperJsPath);
        $helperJs = (string) file_get_contents($helperJsPath);
        $this->assertStringContainsString('registerJageFloodPinIcons', $helperJs);
        $this->assertStringContainsString('jageFloodPinLayerSpec', $helperJs);
        $this->assertStringContainsString('jageSatelliteSourceConfig', $helperJs);
        $this->assertStringContainsString('jageStreetViewUrl', $helperJs);
        $this->assertStringContainsString('jageGoogleMapsPlaceUrl', $helperJs);
        $this->assertStringContainsString('jageOpenSmartStreetView', $helperJs);
        $this->assertStringContainsString('router.project-osrm.org/nearest', $helperJs);
        $this->assertStringContainsString('jageToggleDropdown', $helperJs);
        $this->assertStringContainsString('jageCreateGpsMarkerElement', $helperJs);
        $this->assertStringContainsString('jageCreateLiveGpsController', $helperJs);
        $this->assertStringContainsString('autoLocateSilent', $helperJs);
        $this->assertStringContainsString('jageGoogleMapsDirUrl', $helperJs);
        $this->assertStringContainsString('jageOpenGoogleMapsDirections', $helperJs);
        $this->assertStringContainsString('dir_action=navigate', $helperJs);
        $this->assertStringContainsString('jageAddOsmRiverLayers', $helperJs);
        $this->assertStringContainsString('jageSetRiverLayersVisibility', $helperJs);

        $pages = [
            'public' => $this->get('/peta')->assertOk()->getContent(),
            'posko' => $this->get('/posko-evakuasi')->assertOk()->getContent(),
            'lapor' => $this->actingAs($this->warga)->get('/lapor')->assertOk()->getContent(),
            'desa' => $this->actingAs($this->operatorTebas)->get('/desa/dashboard')->assertOk()->getContent(),
            'bpbd' => $this->actingAs($this->adminBpbd)->get('/bpbd/peta')->assertOk()->getContent(),
        ];

        foreach ($pages as $key => $html) {
            $this->assertStringContainsString('jagesambas-map-helpers.js', $html);
            if ($key !== 'posko') {
                $this->assertStringContainsString('registerJageFloodPinIcons', $html);
            }
            $this->assertStringContainsString('jageSatelliteSourceConfig', $html);
            $this->assertStringContainsString('maxZoom: 20', $html);
            $this->assertStringContainsString('jageGoogleMapsPlaceUrl', $html);
            $this->assertStringContainsString('Google Maps &amp; 360°', $html);
            $this->assertStringContainsString('z-index: 35 !important;', $html);
            $this->assertStringContainsString('Model ML Aktif:', $html);
            $this->assertStringContainsString('BIG Skala 1:10.000 (Edisi 2026)', $html);
            $this->assertStringNotContainsString('isStyleLoaded()', $html);
        }

        // Validasi logika perbaikan rute posko (≤10 km), Raster ML default OFF, & tombol terpadu Google Maps & 360°
        $publicHtml = $pages['public'];
        $this->assertStringContainsString('sameVillagePosts', $publicHtml);
        $this->assertStringContainsString('<= 10.0', $publicHtml);
        $this->assertStringContainsString('straightKm * 3.0', $publicHtml);
        $this->assertStringContainsString('evac-streetview-link', $publicHtml);
        $this->assertStringContainsString('evac-gmaps-link', $publicHtml);
        $this->assertStringContainsString('dir_action=navigate', $publicHtml);
        $this->assertStringContainsString("window.activeThematicMode = 'none'", $publicHtml);
        $this->assertStringContainsString('updatePublicAnalysisMenuLabel', $publicHtml);
        $this->assertStringContainsString('routeFromCurrentClickedPoint', $publicHtml);
        $this->assertStringContainsString('setClickedOriginPoint', $publicHtml);
        $this->assertStringContainsString('evac-route-origin', $publicHtml);
        $this->assertStringNotContainsString('evac-origin-streetview-link', $publicHtml);
        $this->assertStringContainsString('jageAddOsmRiverLayers', $publicHtml);
        $this->assertStringContainsString('BIG Skala 1:10.000', $publicHtml);
        $this->assertStringContainsString('jageCreateGpsMarkerElement', $publicHtml);
        $this->assertStringContainsString('batas-desa-selected-casing', $publicHtml);
        $this->assertStringContainsString('Peta Kerawanan Kab. Sambas', $publicHtml);
        $this->assertStringNotContainsString('id="map-legend" class="absolute', $publicHtml);
        $this->assertStringNotContainsString('Live Koordinat Sambas', $publicHtml);
        $this->assertStringNotContainsString('batas-desa-selected-fill', $publicHtml);
        $this->assertStringNotContainsString('animate-bounce', $publicHtml);

        $poskoHtml = $pages['posko'];
        $this->assertStringContainsString('poskoClickMarker', $poskoHtml);
        $this->assertStringContainsString('let poskoKerawananVisible = false;', $poskoHtml);
        $this->assertStringContainsString('jageGoogleMapsDirUrl', $poskoHtml);
        $this->assertStringContainsString('autoLocateSilent', $poskoHtml);
        $this->assertStringContainsString('posko-batas-desa-selected-casing', $poskoHtml);
        $this->assertStringNotContainsString('posko-batas-desa-selected-fill', $poskoHtml);

        $laporHtml = $pages['lapor'];
        $this->assertStringContainsString('lapor-place-link', $laporHtml);
        $this->assertStringContainsString('lapor-gmaps-link', $laporHtml);
        $this->assertStringNotContainsString('lapor-streetview-link', $laporHtml);
        $this->assertStringContainsString('let laporKerawananVisible = false;', $laporHtml);

        $desaHtml = $pages['desa'];
        $this->assertStringContainsString('Titik Pilihan di Peta', $desaHtml);
        $this->assertStringContainsString("let desaActiveThematic = 'none';", $desaHtml);
        $this->assertStringContainsString('updateDesaAnalysisMenuLabel', $desaHtml);
        $this->assertStringContainsString('autoLocateSilent', $desaHtml);
        $this->assertStringContainsString('jageAddOsmRiverLayers', $desaHtml);
        $this->assertStringContainsString('BIG Skala 1:10.000', $desaHtml);
        $this->assertStringContainsString('desa-batas-desa-selected-casing', $desaHtml);
        $this->assertStringNotContainsString('desa-batas-desa-selected-fill', $desaHtml);
        $escDeclPos = strpos($desaHtml, 'const escDesaPopup');
        $escCallPos = strpos($desaHtml, 'escDesaPopup(');
        $this->assertNotFalse($escDeclPos);
        $this->assertNotFalse($escCallPos);
        $this->assertLessThan($escCallPos, $escDeclPos, 'Deklarasi const escDesaPopup harus berada sebelum pemanggilannya agar tombol Operator Desa tidak crash (TDZ).');

        $districtsSeed = json_decode((string) file_get_contents(public_path('data/districts_seed.json')), true) ?: [];
        $this->assertCount(19, $districtsSeed);
        foreach ($districtsSeed as $dRow) {
            $this->assertNotEmpty($dRow['das_zone'] ?? null);
            $this->assertGreaterThan(0, (int) ($dRow['population_total'] ?? 0));
            $this->assertGreaterThan(0, (int) ($dRow['disability_total'] ?? 0));
        }

        $bpbdHtml = $pages['bpbd'];
        $this->assertStringContainsString('Titik Pilihan di Peta', $bpbdHtml);
        $this->assertStringContainsString("let bpbdActiveThematic = 'none';", $bpbdHtml);
        $this->assertStringContainsString('updateBpbdAnalysisMenuLabel', $bpbdHtml);
        $this->assertStringContainsString('autoLocateSilent', $bpbdHtml);
        $this->assertStringContainsString('jageAddOsmRiverLayers', $bpbdHtml);
        $this->assertStringContainsString('BIG Skala 1:10.000', $bpbdHtml);
        $this->assertStringContainsString('bpbd-batas-desa-selected-casing', $bpbdHtml);
        $this->assertStringNotContainsString('01.30° N, 109.30° E', $bpbdHtml);
        $this->assertStringNotContainsString('bpbd-batas-desa-selected-fill', $bpbdHtml);
    }

    public function test_hybrid_flood_history_combines_bpbd_baseline_with_verified_reports_and_formats_badges(): void
    {
        $this->tebasKuala->update([
            'bpbd_flood_years_count' => 2,
            'bpbd_flood_years_json' => [2020, 2023],
            'bpbd_flood_types' => 'Banjir',
        ]);

        $this->pemangkatKota->update([
            'bpbd_flood_years_count' => 0,
            'bpbd_flood_years_json' => [],
            'bpbd_flood_types' => null,
        ]);

        // Laporan terverifikasi tahun 2026 + laporan selesai di tahun yang sama -> terakumulasi tanpa duplikat menjadi 3 tahun
        FloodReport::create([
            'report_code' => 'JS-HYB-2026-1',
            'user_id' => $this->warga->id,
            'village_id' => $this->tebasKuala->id,
            'latitude' => 1.221,
            'longitude' => 109.171,
            'water_level' => 'selutut',
            'description' => 'Banjir di halaman warga tahun 2026.',
            'status' => FloodReport::STATUS_TERVERIFIKASI,
            'verified_by' => $this->operatorTebas->id,
            'verified_at' => \Carbon\Carbon::create(2026, 5, 10, 10, 0, 0),
        ]);

        FloodReport::create([
            'report_code' => 'JS-HYB-2026-2',
            'user_id' => $this->warga->id,
            'village_id' => $this->tebasKuala->id,
            'latitude' => 1.222,
            'longitude' => 109.172,
            'water_level' => 'semata_kaki',
            'description' => 'Laporan selesai di tahun 2026 (tidak menduplikasi hitungan tahun).',
            'status' => FloodReport::STATUS_SELESAI,
            'verified_by' => $this->operatorTebas->id,
            'verified_at' => \Carbon\Carbon::create(2026, 11, 2, 12, 0, 0),
            'resolved_at' => \Carbon\Carbon::create(2026, 11, 5, 12, 0, 0),
        ]);

        // Laporan ditolak di desa lain tahun 2027 TIDAK boleh menambah riwayat desa
        FloodReport::create([
            'report_code' => 'JS-HYB-2027-X',
            'user_id' => $this->warga->id,
            'village_id' => $this->pemangkatKota->id,
            'latitude' => 1.171,
            'longitude' => 108.971,
            'water_level' => 'selutut',
            'description' => 'Laporan tidak valid yang ditolak.',
            'status' => FloodReport::STATUS_DITOLAK,
            'verified_by' => $this->adminBpbd->id,
            'verified_at' => \Carbon\Carbon::create(2027, 6, 15, 10, 0, 0),
        ]);

        Cache::flush();

        // 1. Endpoint API publik mengembalikan tahun hybrid [2020, 2023, 2026] (3 thn) untuk Tebas Kuala, 0 untuk Pemangkat Kota
        $apiData = $this->getJson('/api/public/map-data')->assertOk();
        $villagesPayload = collect($apiData->json('villages'));
        $tebasJson = $villagesPayload->firstWhere('id', $this->tebasKuala->id);
        $pemangkatJson = $villagesPayload->firstWhere('id', $this->pemangkatKota->id);

        $this->assertSame(3, $tebasJson['bpbd_flood_years_count'] ?? null);
        $this->assertSame([2020, 2023, 2026], $tebasJson['bpbd_flood_years'] ?? null);
        $this->assertSame(2026, $tebasJson['flood_history_latest_year'] ?? null);
        $this->assertSame('Sering', $tebasJson['flood_history_category'] ?? null);
        $this->assertSame('Arsip BPBD 2017–2025 + Kejadian Terverifikasi JageSambas', $tebasJson['flood_history_source'] ?? null);

        $this->assertSame(0, $pemangkatJson['bpbd_flood_years_count'] ?? null);
        $this->assertSame('Belum tercatat', $pemangkatJson['flood_history_category'] ?? null);

        // 2. Halaman Kontrol Siaga Desa BPBD menampilkan header dinamis, badge kategori + Terakhir YYYY, & "Belum tercatat" untuk nilai 0
        $dashHtml = $this->actingAs($this->adminBpbd)->get('/bpbd/kontrol-desa')->assertOk()->getContent();
        $this->assertStringContainsString('Riwayat Banjir (2017–Sekarang)', $dashHtml);
        $this->assertStringContainsString('Sering (3 thn)', $dashHtml);
        $this->assertStringContainsString('Terakhir 2026', $dashHtml);
        $this->assertStringContainsString('Belum tercatat', $dashHtml);

        // 3. Kartu detail Peta Publik menampilkan sumber hybrid & status "Belum tercatat" secara akurat
        $tebasMapHtml = $this->get('/peta?village_id=' . $this->tebasKuala->id)->assertOk()->getContent();
        $this->assertStringContainsString('Riwayat Banjir (2017–Sekarang)', $tebasMapHtml);
        $this->assertStringContainsString('Arsip BPBD 2017–2025 + Kejadian Terverifikasi JageSambas', $tebasMapHtml);
        $this->assertStringContainsString('Terakhir 2026', $tebasMapHtml);
        $this->assertStringContainsString('3 Tahun Terdampak', $tebasMapHtml);

        $pemangkatMapHtml = $this->get('/peta?village_id=' . $this->pemangkatKota->id)->assertOk()->getContent();
        $this->assertStringContainsString('Belum tercatat', $pemangkatMapHtml);
    }
}
