<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\District;
use App\Models\FloodReport;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageFloodImpact;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;
use ZipArchive;

class FloodImpactAndExcelExportTest extends TestCase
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
            'latitude' => 1.22,
            'longitude' => 109.17,
            'official_alert_status' => 'waspada',
            'road_access_status' => Village::ROAD_ACCESS_TERBATAS,
        ]);

        $this->pemangkatKota = Village::create([
            'district_id' => $kecPemangkat->id,
            'code_adm4' => '61.01.05.2001',
            'name' => 'Pemangkat Kota',
            'latitude' => 1.17,
            'longitude' => 108.97,
            'official_alert_status' => 'siaga',
            'road_access_status' => Village::ROAD_ACCESS_WAJIB_PERAHU,
        ]);

        $this->warga = User::create([
            'name' => 'Warga Uji',
            'email' => 'warga.impact@example.test',
            'password' => Hash::make('Password123!'),
            'role' => User::ROLE_WARGA,
            'village_id' => $this->tebasKuala->id,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $this->operatorTebas = User::create([
            'name' => 'Operator Tebas',
            'email' => 'op.impact@example.test',
            'password' => Hash::make('Password123!'),
            'role' => User::ROLE_OPERATOR_DESA,
            'village_id' => $this->tebasKuala->id,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $this->adminBpbd = User::create([
            'name' => 'Admin BPBD Uji',
            'email' => 'bpbd.impact@example.test',
            'password' => Hash::make('Password123!'),
            'role' => User::ROLE_ADMIN_BPBD,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
    }

    public function test_operator_desa_can_update_flood_impact_and_omitting_fields_preserves_existing(): void
    {
        $this->actingAs($this->operatorTebas)
            ->patch(route('desa.kesiapsiagaan.update'), [
                'road_access_status' => Village::ROAD_ACCESS_WAJIB_PERAHU,
                'vulnerable_elderly_count' => 12,
                'affected_houses_count' => 45,
                'affected_kk_count' => 52,
                'affected_people_count' => 178,
            ])
            ->assertRedirect(route('desa.dashboard'));

        $this->tebasKuala->refresh();
        $this->assertSame(45, $this->tebasKuala->affected_houses_count);
        $this->assertSame(52, $this->tebasKuala->affected_kk_count);
        $this->assertSame(178, $this->tebasKuala->affected_people_count);
        $this->assertNotNull($this->tebasKuala->impact_updated_at);

        // Mengirim payload lama tanpa field affected_* tidak boleh mereset dampak ke 0
        $this->actingAs($this->operatorTebas)
            ->patch(route('desa.kesiapsiagaan.update'), [
                'road_access_status' => Village::ROAD_ACCESS_LANCAR,
                'vulnerable_elderly_count' => 10,
            ])
            ->assertRedirect(route('desa.dashboard'));

        $this->tebasKuala->refresh();
        $this->assertSame(45, $this->tebasKuala->affected_houses_count);
        $this->assertSame(52, $this->tebasKuala->affected_kk_count);
        $this->assertSame(178, $this->tebasKuala->affected_people_count);

        $this->actingAs($this->operatorTebas)
            ->get(route('desa.rekap'))
            ->assertOk()
            ->assertSee('178')
            ->assertSee('Ekspor Excel (.xlsx)');
    }

    public function test_admin_bpbd_sees_countywide_totals_and_can_override_impact_with_rbac(): void
    {
        $this->tebasKuala->update([
            'affected_houses_count' => 20,
            'affected_kk_count' => 24,
            'affected_people_count' => 88,
            'impact_updated_at' => now(),
        ]);

        // Role warga & operator desa dilarang mengakses endpoint override BPBD
        $this->actingAs($this->warga)
            ->patch(route('bpbd.dampak-banjir.update', $this->pemangkatKota), [
                'affected_houses_count' => 10,
                'affected_kk_count' => 10,
                'affected_people_count' => 30,
            ])
            ->assertForbidden();

        $this->actingAs($this->operatorTebas)
            ->patch(route('bpbd.dampak-banjir.update', $this->pemangkatKota), [
                'affected_houses_count' => 10,
                'affected_kk_count' => 10,
                'affected_people_count' => 30,
            ])
            ->assertForbidden();

        $this->actingAs($this->adminBpbd)
            ->patch(route('bpbd.dampak-banjir.update', $this->pemangkatKota), [
                'affected_houses_count' => 65,
                'affected_kk_count' => 70,
                'affected_people_count' => 240,
            ])
            ->assertRedirect();

        $this->pemangkatKota->refresh();
        $this->assertSame(65, $this->pemangkatKota->affected_houses_count);
        $this->assertSame(70, $this->pemangkatKota->affected_kk_count);
        $this->assertSame(240, $this->pemangkatKota->affected_people_count);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'bpbd_update_flood_impact',
            'user_id' => $this->adminBpbd->id,
        ]);

        // Total kabupaten = 20+65=85 rumah, 24+70=94 KK, 88+240=328 jiwa
        $this->actingAs($this->adminBpbd)
            ->get(route('bpbd.dashboard'))
            ->assertOk()
            ->assertSee('Rekap Dampak Banjir Kabupaten')
            ->assertSee('328')
            ->assertSee('Unduh Excel (.xlsx)');
    }

    public function test_operator_excel_export_contains_two_sheets_village_isolation_and_formula_neutralization(): void
    {
        $this->tebasKuala->update([
            'affected_houses_count' => 33,
            'affected_kk_count' => 40,
            'affected_people_count' => 142,
            'vulnerable_elderly_count' => 9,
            'impact_updated_at' => now(),
        ]);

        FloodReport::create([
            'report_code' => 'JSB-TEBAS-001',
            'user_id' => $this->warga->id,
            'village_id' => $this->tebasKuala->id,
            'latitude' => 1.22,
            'longitude' => 109.17,
            'water_level' => 'selutut',
            'verified_depth_cm' => 42,
            'depth_reference' => 'lantai_rumah',
            'description' => '=SUM(A1:A9) Air naik cepat di Dusun Hilir',
            'status' => FloodReport::STATUS_TERVERIFIKASI,
            'verified_by' => $this->operatorTebas->id,
            'verified_at' => now(),
        ]);

        FloodReport::create([
            'report_code' => 'JSB-PEMANGKAT-999',
            'user_id' => $this->warga->id,
            'village_id' => $this->pemangkatKota->id,
            'latitude' => 1.17,
            'longitude' => 108.97,
            'water_level' => 'sepinggang',
            'description' => 'Laporan desa lain yang tidak boleh bocor ke operator Tebas',
            'status' => FloodReport::STATUS_TERVERIFIKASI,
            'verified_by' => $this->adminBpbd->id,
            'verified_at' => now(),
        ]);

        $response = $this->actingAs($this->operatorTebas)
            ->get(route('desa.rekap.excel'));

        $response->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $response->headers->get('Content-Type')
        );

        $binary = $response->streamedContent();
        $parts = $this->readXlsxArchive($binary);

        $this->assertArrayHasKey('xl/workbook.xml', $parts);
        $this->assertArrayHasKey('xl/styles.xml', $parts);
        $this->assertArrayHasKey('xl/worksheets/sheet1.xml', $parts);
        $this->assertArrayHasKey('xl/worksheets/sheet2.xml', $parts);

        $this->assertStringContainsString('Rekap Dampak Wilayah', $parts['xl/workbook.xml']);
        $this->assertStringContainsString('Rincian Laporan Warga', $parts['xl/workbook.xml']);

        // Sheet 1 harus memuat dampak Desa Tebas Kuala dan tidak membocorkan Pemangkat Kota
        $this->assertStringContainsString('Tebas Kuala', $parts['xl/worksheets/sheet1.xml']);
        $this->assertStringNotContainsString('Pemangkat Kota', $parts['xl/worksheets/sheet1.xml']);
        $this->assertStringContainsString('<v>142</v>', $parts['xl/worksheets/sheet1.xml']);
        $this->assertStringContainsString('<v>42</v>', $parts['xl/worksheets/sheet1.xml']);

        // Sheet 2 harus menetralkan formula injection dan menjaga isolasi desa
        $this->assertStringContainsString('JSB-TEBAS-001', $parts['xl/worksheets/sheet2.xml']);
        $this->assertStringNotContainsString('JSB-PEMANGKAT-999', $parts['xl/worksheets/sheet2.xml']);
        $this->assertStringContainsString("'=SUM(A1:A9)", $parts['xl/worksheets/sheet2.xml']);
    }

    public function test_bpbd_excel_export_honors_filters_and_computes_totals(): void
    {
        $this->tebasKuala->update([
            'affected_houses_count' => 15,
            'affected_kk_count' => 18,
            'affected_people_count' => 60,
            'impact_updated_at' => now(),
        ]);
        $this->pemangkatKota->update([
            'affected_houses_count' => 25,
            'affected_kk_count' => 30,
            'affected_people_count' => 100,
            'impact_updated_at' => now(),
        ]);

        FloodReport::create([
            'report_code' => 'JSB-BPBD-T1',
            'user_id' => $this->warga->id,
            'village_id' => $this->tebasKuala->id,
            'latitude' => 1.22,
            'longitude' => 109.17,
            'water_level' => 'selutut',
            'verified_depth_cm' => 35,
            'description' => 'Laporan Tebas Kuala',
            'status' => FloodReport::STATUS_TERVERIFIKASI,
            'verified_by' => $this->adminBpbd->id,
            'verified_at' => now(),
        ]);

        FloodReport::create([
            'report_code' => 'JSB-BPBD-P1',
            'user_id' => $this->warga->id,
            'village_id' => $this->pemangkatKota->id,
            'latitude' => 1.17,
            'longitude' => 108.97,
            'water_level' => 'sedada',
            'verified_depth_cm' => 85,
            'description' => 'Laporan Pemangkat Kota',
            'status' => FloodReport::STATUS_TERVERIFIKASI,
            'verified_by' => $this->adminBpbd->id,
            'verified_at' => now(),
        ]);

        // 1) Tanpa filter: mencakup kedua desa dengan TOTAL 160 jiwa & 40 rumah
        $allRes = $this->actingAs($this->adminBpbd)->get(route('bpbd.rekap.excel'));
        $allRes->assertOk();
        $allParts = $this->readXlsxArchive($allRes->streamedContent());

        $this->assertStringContainsString('Tebas Kuala', $allParts['xl/worksheets/sheet1.xml']);
        $this->assertStringContainsString('Pemangkat Kota', $allParts['xl/worksheets/sheet1.xml']);
        $this->assertStringContainsString('<v>160</v>', $allParts['xl/worksheets/sheet1.xml']);
        $this->assertStringContainsString('<v>40</v>', $allParts['xl/worksheets/sheet1.xml']);
        $this->assertStringContainsString('JSB-BPBD-T1', $allParts['xl/worksheets/sheet2.xml']);
        $this->assertStringContainsString('JSB-BPBD-P1', $allParts['xl/worksheets/sheet2.xml']);

        // 2) Filter district_id milik Tebas hanya mengekspor Tebas Kuala
        $filteredRes = $this->actingAs($this->adminBpbd)->get(route('bpbd.rekap.excel', [
            'district_id' => $this->tebasKuala->district_id,
            'status' => FloodReport::STATUS_TERVERIFIKASI,
        ]));
        $filteredRes->assertOk();
        $filteredParts = $this->readXlsxArchive($filteredRes->streamedContent());

        $this->assertStringContainsString('Tebas Kuala', $filteredParts['xl/worksheets/sheet1.xml']);
        $this->assertStringNotContainsString('Pemangkat Kota', $filteredParts['xl/worksheets/sheet1.xml']);
        $this->assertStringContainsString('JSB-BPBD-T1', $filteredParts['xl/worksheets/sheet2.xml']);
        $this->assertStringNotContainsString('JSB-BPBD-P1', $filteredParts['xl/worksheets/sheet2.xml']);
    }

    public function test_leading_zero_numeric_inputs_normalize_cleanly_and_invalid_input_shows_indonesian_error(): void
    {
        $this->actingAs($this->operatorTebas)
            ->patch(route('desa.kesiapsiagaan.update'), [
                'road_access_status' => Village::ROAD_ACCESS_LANCAR,
                'vulnerable_elderly_count' => '05',
                'vulnerable_toddlers_count' => '00',
                'vulnerable_pregnant_count' => '000',
                'vulnerable_disabled_count' => '0',
                'affected_houses_count' => '012',
                'affected_kk_count' => '00',
                'affected_people_count' => '0120',
            ])
            ->assertRedirect(route('desa.dashboard'))
            ->assertSessionHasNoErrors();

        $this->tebasKuala->refresh();
        $this->assertSame(5, $this->tebasKuala->vulnerable_elderly_count);
        $this->assertSame(0, $this->tebasKuala->vulnerable_toddlers_count);
        $this->assertSame(0, $this->tebasKuala->vulnerable_pregnant_count);
        $this->assertSame(12, $this->tebasKuala->affected_houses_count);
        $this->assertSame(0, $this->tebasKuala->affected_kk_count);
        $this->assertSame(120, $this->tebasKuala->affected_people_count);

        $this->actingAs($this->adminBpbd)
            ->patch(route('bpbd.dampak-banjir.update', $this->pemangkatKota), [
                'affected_houses_count' => '07',
                'affected_kk_count' => '09',
                'affected_people_count' => '028',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->pemangkatKota->refresh();
        $this->assertSame(7, $this->pemangkatKota->affected_houses_count);
        $this->assertSame(9, $this->pemangkatKota->affected_kk_count);
        $this->assertSame(28, $this->pemangkatKota->affected_people_count);

        // Input non-angka harus memunculkan pesan bahasa Indonesia (bukan "validation.integer")
        $this->actingAs($this->operatorTebas)
            ->from(route('desa.dashboard'))
            ->patch(route('desa.kesiapsiagaan.update'), [
                'road_access_status' => Village::ROAD_ACCESS_LANCAR,
                'affected_houses_count' => 'abc',
            ])
            ->assertRedirect(route('desa.dashboard'))
            ->assertSessionHasErrors(['affected_houses_count']);

        $this->actingAs($this->operatorTebas)
            ->get(route('desa.dashboard'))
            ->assertSee('angka bulat')
            ->assertDontSee('validation.integer');
    }

    public function test_dated_flood_impact_upsert_resolve_lifecycle_and_period_filters(): void
    {
        $today = now('Asia/Jakarta')->toDateString();
        $lastMonth = now('Asia/Jakarta')->subMonthNoOverflow()->toDateString();

        // 1. Operator mencatat dampak bulan lalu & hari ini, serta memperbarui tanggal yang sama (tidak boleh ganda)
        $this->actingAs($this->operatorTebas)
            ->post(route('desa.dampak.store'), [
                'impact_date' => $lastMonth,
                'affected_houses_count' => 10,
                'affected_kk_count' => 12,
                'affected_people_count' => 40,
                'evacuees_count' => 5,
                'status' => VillageFloodImpact::STATUS_SELESAI,
                'notes' => 'Banjir bulan lalu',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->actingAs($this->operatorTebas)
            ->post(route('desa.dampak.store'), [
                'impact_date' => $today,
                'affected_houses_count' => 25,
                'affected_kk_count' => 28,
                'affected_people_count' => 95,
                'evacuees_count' => 15,
            ])
            ->assertRedirect();

        $this->actingAs($this->operatorTebas)
            ->post(route('desa.dampak.store'), [
                'impact_date' => $today,
                'affected_houses_count' => '030',
                'affected_kk_count' => '34',
                'affected_people_count' => '110',
                'evacuees_count' => '20',
            ])
            ->assertRedirect();

        // Hanya 2 baris di database (upsert di tanggal hari ini), snapshot aktif desa = 30 / 34 / 110
        $this->assertSame(2, VillageFloodImpact::where('village_id', $this->tebasKuala->id)->count());
        $this->tebasKuala->refresh();
        $this->assertSame(30, $this->tebasKuala->affected_houses_count);
        $this->assertSame(110, $this->tebasKuala->affected_people_count);

        // 2. Filter period=today pada rekap operator & excel hanya menghitung kejadian hari ini (110 jiwa), bukan 40+110=150
        $this->actingAs($this->operatorTebas)
            ->get(route('desa.rekap', ['period' => 'today']))
            ->assertOk()
            ->assertSee('110');

        $todayExcel = $this->actingAs($this->operatorTebas)
            ->get(route('desa.rekap.excel', ['period' => 'today']));
        $todayExcel->assertOk();
        $todayParts = $this->readXlsxArchive($todayExcel->streamedContent());
        $this->assertStringContainsString('Tanggal Kejadian', $todayParts['xl/worksheets/sheet1.xml']);
        $this->assertStringContainsString('<v>110</v>', $todayParts['xl/worksheets/sheet1.xml']);
        $this->assertStringNotContainsString('Banjir bulan lalu', $todayParts['xl/worksheets/sheet1.xml']);

        // 3. RBAC: Operator Tebas dilarang menandai selesai catatan dampak desa lain
        $pemangkatImpact = VillageFloodImpact::upsertForVillageDate(
            $this->pemangkatKota,
            $today,
            ['houses' => 8, 'kk' => 9, 'people' => 30, 'evacuees' => 0],
            $this->adminBpbd->id,
        );
        $this->actingAs($this->operatorTebas)
            ->patch(route('desa.dampak.resolve', $pemangkatImpact))
            ->assertForbidden();

        // 4. Operator menandai kejadian hari ini Selesai / Surut -> snapshot aktif desa jadi 0, tapi riwayat tetap utuh!
        $tebasTodayImpact = VillageFloodImpact::where('village_id', $this->tebasKuala->id)
            ->whereDate('impact_date', $today)
            ->firstOrFail();

        $this->actingAs($this->operatorTebas)
            ->patch(route('desa.dampak.resolve', $tebasTodayImpact))
            ->assertRedirect();

        $this->tebasKuala->refresh();
        $this->assertSame(0, $this->tebasKuala->affected_houses_count);
        $this->assertSame(0, $this->tebasKuala->affected_people_count);
        $this->assertSame(VillageFloodImpact::STATUS_SELESAI, $tebasTodayImpact->fresh()->status);

        // Riwayat & Excel BPBD tetap menyimpan angka 110 + 30 = 140 jiwa dan menampilkan status SELESAI / SURUT
        $this->actingAs($this->adminBpbd)
            ->get(route('bpbd.laporan', ['period' => 'today']))
            ->assertOk()
            ->assertSee('Selesai / Surut');

        $bpbdTodayExcel = $this->actingAs($this->adminBpbd)
            ->get(route('bpbd.rekap.excel', ['period' => 'today']));
        $bpbdTodayExcel->assertOk();
        $bpbdParts = $this->readXlsxArchive($bpbdTodayExcel->streamedContent());
        $this->assertStringContainsString('SELESAI / SURUT', $bpbdParts['xl/worksheets/sheet1.xml']);
        $this->assertStringContainsString('<v>140</v>', $bpbdParts['xl/worksheets/sheet1.xml']);

        // Admin BPBD juga bisa menandai surut catatan aktif Pemangkat Kota
        $this->actingAs($this->adminBpbd)
            ->patch(route('bpbd.dampak-banjir.resolve', $pemangkatImpact))
            ->assertRedirect();
        $this->assertSame(0, $this->pemangkatKota->fresh()->affected_people_count);
    }

    public function test_csv_exports_honor_period_preset_and_dockerfile_and_lapor_draft_are_ready(): void
    {
        $oldReport = FloodReport::create([
            'report_code' => 'JSB-OLD-001',
            'user_id' => $this->warga->id,
            'village_id' => $this->tebasKuala->id,
            'latitude' => 1.22,
            'longitude' => 109.17,
            'water_level' => 'selutut',
            'description' => 'Laporan 20 hari lalu yang tidak boleh masuk CSV hari ini',
            'status' => FloodReport::STATUS_TERVERIFIKASI,
            'verified_by' => $this->operatorTebas->id,
            'verified_at' => now()->subDays(20),
        ]);
        $oldReport->forceFill([
            'created_at' => now('Asia/Jakarta')->subDays(20),
            'updated_at' => now('Asia/Jakarta')->subDays(20),
        ])->saveQuietly();

        $todayReport = FloodReport::create([
            'report_code' => 'JSB-TODAY-001',
            'user_id' => $this->warga->id,
            'village_id' => $this->tebasKuala->id,
            'latitude' => 1.22,
            'longitude' => 109.17,
            'water_level' => 'sepinggang',
            'description' => 'Laporan hari ini untuk uji filter period CSV',
            'status' => FloodReport::STATUS_TERVERIFIKASI,
            'verified_by' => $this->operatorTebas->id,
            'verified_at' => now(),
        ]);
        $todayReport->forceFill([
            'created_at' => now('Asia/Jakarta'),
            'updated_at' => now('Asia/Jakarta'),
        ])->saveQuietly();

        $desaCsv = $this->actingAs($this->operatorTebas)
            ->get(route('desa.rekap.csv', ['period' => 'today']));
        $desaCsv->assertOk();
        $desaCsvBody = $desaCsv->streamedContent();
        $this->assertStringContainsString('JSB-TODAY-001', $desaCsvBody);
        $this->assertStringNotContainsString('JSB-OLD-001', $desaCsvBody);

        $bpbdCsv = $this->actingAs($this->adminBpbd)
            ->get(route('bpbd.rekap.csv', ['period' => 'today']));
        $bpbdCsv->assertOk();
        $bpbdCsvBody = $bpbdCsv->streamedContent();
        $this->assertStringContainsString('JSB-TODAY-001', $bpbdCsvBody);
        $this->assertStringNotContainsString('JSB-OLD-001', $bpbdCsvBody);

        // Pastikan Dockerfile menyertakan ekstensi zip untuk ZipArchive Excel (.xlsx)
        $dockerfile = file_get_contents(base_path('Dockerfile'));
        $this->assertIsString($dockerfile);
        $this->assertMatchesRegularExpression('/docker-php-ext-install[^\n]*\bzip\b/', $dockerfile);

        // Pastikan halaman lapor warga menyertakan auto-simpan draft offline
        $this->actingAs($this->warga)
            ->get(route('warga.lapor'))
            ->assertOk()
            ->assertSee('lapor-draft-banner', false)
            ->assertSee('jagesambas_lapor_draft_', false);
    }

    public function test_separated_vulnerable_group_breakdown_appears_in_excel_and_operator_bpbd_recaps(): void
    {
        $this->tebasKuala->update([
            'vulnerable_elderly_count' => 12,
            'vulnerable_toddlers_count' => 7,
            'vulnerable_pregnant_count' => 3,
            'vulnerable_disabled_count' => 2,
            'affected_houses_count' => 10,
            'affected_kk_count' => 12,
            'affected_people_count' => 40,
            'impact_updated_at' => now(),
        ]);

        $this->pemangkatKota->update([
            'vulnerable_elderly_count' => 8,
            'vulnerable_toddlers_count' => 4,
            'vulnerable_pregnant_count' => 1,
            'vulnerable_disabled_count' => 5,
            'affected_houses_count' => 5,
            'affected_kk_count' => 6,
            'affected_people_count' => 20,
            'impact_updated_at' => now(),
        ]);

        // 1. Operator desa rekap & summary Excel (5 kolom rentan terpisah)
        $this->actingAs($this->operatorTebas)
            ->get(route('desa.rekap'))
            ->assertOk()
            ->assertSee('Kelompok Rentan (24 Jiwa)')
            ->assertSee('Lansia:')
            ->assertSee('Balita:')
            ->assertSee('Ibu Hamil:')
            ->assertSee('Disabilitas:');

        $summaryXlsx = $this->actingAs($this->operatorTebas)->get(route('desa.rekap.excel'))->assertOk();
        $summaryParts = $this->readXlsxArchive($summaryXlsx->streamedContent());
        $sheet1Summary = $summaryParts['xl/worksheets/sheet1.xml'];
        foreach (['Lansia', 'Balita', 'Ibu Hamil', 'Disabilitas', 'Total Rentan'] as $colLabel) {
            $this->assertStringContainsString($colLabel, $sheet1Summary);
        }
        $this->assertStringNotContainsString('Kelompok Rentan (Jiwa)', $sheet1Summary);
        foreach ([12, 7, 3, 2, 24] as $val) {
            $this->assertStringContainsString("<v>{$val}</v>", $sheet1Summary);
        }

        // 2. Rekap tanggal kejadian ganda untuk desa yang sama: total rentan di dated Excel tidak dijumlah ganda
        $today = now('Asia/Jakarta')->toDateString();
        $yesterday = now('Asia/Jakarta')->subDay()->toDateString();
        VillageFloodImpact::upsertForVillageDate($this->tebasKuala, $yesterday, ['houses' => 4, 'kk' => 5, 'people' => 15, 'evacuees' => 0], $this->operatorTebas->id);
        VillageFloodImpact::upsertForVillageDate($this->tebasKuala, $today, ['houses' => 10, 'kk' => 12, 'people' => 40, 'evacuees' => 2], $this->operatorTebas->id);
        VillageFloodImpact::upsertForVillageDate($this->pemangkatKota, $today, ['houses' => 5, 'kk' => 6, 'people' => 20, 'evacuees' => 1], $this->adminBpbd->id);

        $this->actingAs($this->adminBpbd)
            ->get(route('bpbd.laporan'))
            ->assertOk()
            ->assertSee('Kelompok Rentan Wilayah (42 Jiwa)')
            ->assertSee('Lansia 12 · Balita 7 · Bumil 3 · Disabilitas 2')
            ->assertSee('Lansia 8 · Balita 4 · Bumil 1 · Disabilitas 5');

        $this->actingAs($this->adminBpbd)
            ->get(route('bpbd.kontrol-desa'))
            ->assertOk()
            ->assertSee('"vulnerable_elderly":12', false)
            ->assertSee('"vulnerable_toddlers":7', false)
            ->assertSee('"vulnerable_pregnant":3', false)
            ->assertSee('"vulnerable_disabled":2', false);

        $datedXlsx = $this->actingAs($this->adminBpbd)->get(route('bpbd.rekap.excel'))->assertOk();
        $datedParts = $this->readXlsxArchive($datedXlsx->streamedContent());
        $sheet1Dated = $datedParts['xl/worksheets/sheet1.xml'];
        foreach (['Lansia', 'Balita', 'Ibu Hamil', 'Disabilitas', 'Total Rentan'] as $colLabel) {
            $this->assertStringContainsString($colLabel, $sheet1Dated);
        }
        // Total unik 2 desa: Lansia 20, Balita 11, Bumil 4, Disabilitas 7, Total Rentan 42
        foreach ([20, 11, 4, 7, 42] as $uniqueTotal) {
            $this->assertStringContainsString("<v>{$uniqueTotal}</v>", $sheet1Dated);
        }

        // 3. Admin BPBD dapat memperbarui 4 kategori kelompok rentan langsung dari modal Kontrol Desa (tanpa me-reset jika diabaikan)
        $this->actingAs($this->adminBpbd)
            ->patch(route('bpbd.dampak-banjir.update', $this->pemangkatKota), [
                'affected_houses_count' => 11,
                'affected_kk_count' => 12,
                'affected_people_count' => 45,
                'evacuees_count' => 6,
                'vulnerable_elderly_count' => '015',
                'vulnerable_toddlers_count' => 9,
                'vulnerable_pregnant_count' => 4,
                'vulnerable_disabled_count' => 3,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->pemangkatKota->refresh();
        $this->assertSame(15, $this->pemangkatKota->vulnerable_elderly_count);
        $this->assertSame(9, $this->pemangkatKota->vulnerable_toddlers_count);
        $this->assertSame(4, $this->pemangkatKota->vulnerable_pregnant_count);
        $this->assertSame(3, $this->pemangkatKota->vulnerable_disabled_count);

        // Payload tanpa field vulnerable_* harus mempertahankan angka yang sudah tersimpan
        $this->actingAs($this->adminBpbd)
            ->patch(route('bpbd.dampak-banjir.update', $this->pemangkatKota), [
                'affected_houses_count' => 14,
                'affected_kk_count' => 15,
                'affected_people_count' => 50,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->pemangkatKota->refresh();
        $this->assertSame(15, $this->pemangkatKota->vulnerable_elderly_count);
        $this->assertSame(9, $this->pemangkatKota->vulnerable_toddlers_count);
        $this->assertSame(4, $this->pemangkatKota->vulnerable_pregnant_count);
        $this->assertSame(3, $this->pemangkatKota->vulnerable_disabled_count);
    }

    public function test_operator_preparedness_update_with_zero_impact_skips_phantom_row_and_syncs_actor_labels(): void
    {
        $today = now('Asia/Jakarta')->toDateString();

        // 1. Operator hanya mengubah akses jalan & kelompok rentan dengan kolom dampak tetap 0 -> tidak boleh membuat baris dampak kosong
        $this->actingAs($this->operatorTebas)
            ->patch(route('desa.kesiapsiagaan.update'), [
                '_redirect_to' => 'kesiapsiagaan',
                'road_access_status' => Village::ROAD_ACCESS_TERBATAS,
                'vulnerable_elderly_count' => 6,
                'vulnerable_toddlers_count' => 4,
                'vulnerable_pregnant_count' => 2,
                'vulnerable_disabled_count' => 1,
                'impact_date' => $today,
                'affected_houses_count' => 0,
                'affected_kk_count' => 0,
                'affected_people_count' => 0,
                'evacuees_count' => 0,
                'impact_status' => VillageFloodImpact::STATUS_AKTIF,
            ])
            ->assertRedirect(route('desa.kesiapsiagaan'))
            ->assertSessionHasNoErrors();

        $this->assertSame(0, VillageFloodImpact::where('village_id', $this->tebasKuala->id)->count());

        // 2. Operator mencatat kejadian banjir hari ini -> tercatat Operator Desa di kedua sisi
        $this->actingAs($this->operatorTebas)
            ->patch(route('desa.kesiapsiagaan.update'), [
                '_redirect_to' => 'kesiapsiagaan',
                'road_access_status' => Village::ROAD_ACCESS_TERBATAS,
                'vulnerable_elderly_count' => 6,
                'vulnerable_toddlers_count' => 4,
                'vulnerable_pregnant_count' => 2,
                'vulnerable_disabled_count' => 1,
                'impact_date' => $today,
                'affected_houses_count' => 20,
                'affected_kk_count' => 22,
                'affected_people_count' => 75,
                'evacuees_count' => 10,
                'impact_status' => VillageFloodImpact::STATUS_AKTIF,
            ])
            ->assertRedirect(route('desa.kesiapsiagaan'));

        $this->actingAs($this->adminBpbd)
            ->get(route('bpbd.laporan'))
            ->assertOk()
            ->assertSee('75')
            ->assertSee('Operator Desa');

        // 3. Admin BPBD memperbarui tanggal yang sama & angka rentan -> tetap 1 baris & langsung sinkron ke sisi Operator Desa
        $this->actingAs($this->adminBpbd)
            ->patch(route('bpbd.dampak-banjir.update', $this->tebasKuala), [
                'impact_date' => $today,
                'affected_houses_count' => 28,
                'affected_kk_count' => 30,
                'affected_people_count' => 105,
                'evacuees_count' => 18,
                'vulnerable_elderly_count' => 9,
                'vulnerable_toddlers_count' => 5,
                'vulnerable_pregnant_count' => 3,
                'vulnerable_disabled_count' => 2,
            ])
            ->assertRedirect();

        $this->assertSame(1, VillageFloodImpact::where('village_id', $this->tebasKuala->id)->count());

        $this->actingAs($this->operatorTebas->fresh())
            ->get(route('desa.kesiapsiagaan'))
            ->assertOk()
            ->assertSee('105')
            ->assertSee('Admin BPBD');

        $this->actingAs($this->operatorTebas->fresh())
            ->get(route('desa.rekap'))
            ->assertOk()
            ->assertSee('105')
            ->assertSee('Kelompok Rentan (19 Jiwa)')
            ->assertSee('Admin BPBD');
    }

    /**
     * @return array<string, string>
     */
    private function readXlsxArchive(string $binary): array
    {
        $tmp = tempnam(sys_get_temp_dir(), 'test_xlsx_');
        $this->assertNotFalse($tmp);
        file_put_contents($tmp, $binary);

        $zip = new ZipArchive();
        $opened = $zip->open($tmp);
        $this->assertTrue($opened === true, 'Hasil ekspor Excel harus berupa arsip ZIP/XLSX yang valid.');

        $entries = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if ($name !== false) {
                $entries[$name] = (string) $zip->getFromIndex($i);
            }
        }
        $zip->close();
        @unlink($tmp);

        return $entries;
    }
}
