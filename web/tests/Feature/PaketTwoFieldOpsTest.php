<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\District;
use App\Models\EvacuationPost;
use App\Models\FloodReport;
use App\Models\User;
use App\Models\Village;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaketTwoFieldOpsTest extends TestCase
{
    use RefreshDatabase;

    public function test_operator_desa_updates_road_access_and_non_pii_vulnerable_profile_with_rbac_isolation(): void
    {
        $district = District::create(['code' => '61.01.02', 'name' => 'Tebas', 'das_zone' => 'Hilir DAS Sambas']);
        $village = Village::create([
            'district_id' => $district->id,
            'code_adm4' => '61.01.02.2001',
            'name' => 'Tebas Kuala',
            'susceptibility_level' => 'tinggi',
            'susceptibility_score' => 0.88,
            'latitude' => 1.227,
            'longitude' => 109.142,
        ]);

        $operator = User::factory()->create([
            'role' => User::ROLE_OPERATOR_DESA,
            'village_id' => $village->id,
            'is_active' => true,
        ]);
        $warga = User::factory()->create([
            'role' => User::ROLE_WARGA,
            'village_id' => $village->id,
            'is_active' => true,
        ]);

        $payload = [
            'road_access_status' => Village::ROAD_ACCESS_WAJIB_PERAHU,
            'road_access_note' => 'Jalan poros terendam 80 cm; evakuasi lewat Dermaga Pasar',
            'vulnerable_elderly_count' => 14,
            'vulnerable_toddlers_count' => 9,
            'vulnerable_pregnant_count' => 3,
            'vulnerable_disabled_count' => 2,
            'vulnerable_notes' => 'Dusun Hilir prioritas perahu landai',
        ];

        $this->actingAs($warga)
            ->patch(route('desa.kesiapsiagaan.update'), $payload)
            ->assertStatus(403);

        $this->actingAs($operator)
            ->patch(route('desa.kesiapsiagaan.update'), $payload)
            ->assertRedirect(route('desa.dashboard'))
            ->assertSessionHas('success');

        $village->refresh();
        $this->assertSame(Village::ROAD_ACCESS_WAJIB_PERAHU, $village->road_access_status);
        $this->assertSame('Jalan poros terendam 80 cm; evakuasi lewat Dermaga Pasar', $village->road_access_note);
        $this->assertNotNull($village->road_access_updated_at);
        $this->assertSame(14, $village->vulnerable_elderly_count);
        $this->assertSame(9, $village->vulnerable_toddlers_count);
        $this->assertSame(3, $village->vulnerable_pregnant_count);
        $this->assertSame(2, $village->vulnerable_disabled_count);
        $this->assertSame(28, $village->totalVulnerableCount());
        $this->assertNotNull($village->vulnerable_updated_at);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $operator->id,
            'action' => 'update_village_preparedness',
        ]);

        $this->actingAs($operator)
            ->get(route('desa.dashboard'))
            ->assertOk()
            ->assertSee('Kesiapsiagaan Lapangan', false)
            ->assertSee('Total Rentan: 28 Jiwa', false);
    }

    public function test_admin_bpbd_can_override_road_access_and_dashboard_shows_field_ops_summary(): void
    {
        $district = District::create(['code' => '61.01.06', 'name' => 'Sejangkung', 'das_zone' => 'Tengah DAS Sambas']);
        $village = Village::create([
            'district_id' => $district->id,
            'code_adm4' => '61.01.06.2012',
            'name' => 'Sepantai',
            'susceptibility_level' => 'sedang',
            'susceptibility_score' => 0.61,
            'official_alert_status' => 'siaga',
            'vulnerable_elderly_count' => 10,
            'vulnerable_toddlers_count' => 5,
            'vulnerable_pregnant_count' => 2,
            'vulnerable_disabled_count' => 3,
            'latitude' => 1.385,
            'longitude' => 109.412,
        ]);

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN_BPBD, 'is_active' => true]);
        $operator = User::factory()->create(['role' => User::ROLE_OPERATOR_DESA, 'village_id' => $village->id, 'is_active' => true]);

        $this->actingAs($operator)
            ->patch(route('bpbd.akses-jalan.update', $village), [
                'road_access_status' => Village::ROAD_ACCESS_TERBATAS,
            ])
            ->assertStatus(403);

        $this->actingAs($admin)
            ->patch(route('bpbd.akses-jalan.update', $village), [
                'road_access_status' => Village::ROAD_ACCESS_WAJIB_PERAHU,
                'road_access_note' => 'Jembatan kayu desa terendam penuh',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $village->refresh();
        $this->assertSame(Village::ROAD_ACCESS_WAJIB_PERAHU, $village->road_access_status);
        $this->assertSame('Jembatan kayu desa terendam penuh', $village->road_access_note);
        $this->assertGreaterThanOrEqual(1, AuditLog::where('action', 'bpbd_update_road_access')->count());

        $this->actingAs($admin)
            ->get(route('bpbd.dashboard'))
            ->assertOk()
            ->assertSee('Status Akses Jalan Desa Se-Kabupaten', false)
            ->assertSee('Kelompok Rentan Terdata (Prioritas Evakuasi)', false)
            ->assertSee('Desa Sepantai (Wajib Perahu (Darat Putus))', false)
            ->assertSee('20 jiwa rentan berada di desa berstatus Waspada/Siaga/Awas', false);
    }

    public function test_verified_depth_cm_and_reference_saved_by_operator_and_bpbd_and_exported_to_csv_and_map(): void
    {
        $district = District::create(['code' => '61.01.01', 'name' => 'Sambas', 'das_zone' => 'Tengah DAS Sambas']);
        $village = Village::create([
            'district_id' => $district->id,
            'code_adm4' => '61.01.01.2001',
            'name' => 'Dalam Kaum',
            'susceptibility_level' => 'tinggi',
            'susceptibility_score' => 0.79,
            'latitude' => 1.362,
            'longitude' => 109.317,
        ]);

        $operator = User::factory()->create(['role' => User::ROLE_OPERATOR_DESA, 'village_id' => $village->id, 'is_active' => true]);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN_BPBD, 'is_active' => true]);
        $warga = User::factory()->create(['role' => User::ROLE_WARGA, 'village_id' => $village->id, 'is_active' => true]);

        $report = FloodReport::create([
            'report_code' => 'LPR-PKT2-001',
            'user_id' => $warga->id,
            'village_id' => $village->id,
            'latitude' => 1.3621,
            'longitude' => 109.3172,
            'water_level' => 'selutut',
            'description' => 'Air naik di jalan poros depan balai desa.',
            'status' => FloodReport::STATUS_MENUNGGU,
        ]);

        // Validasi menolak nilai di luar rentang atau patokan tidak dikenal
        $this->actingAs($operator)
            ->patch(route('desa.verifikasi.update', $report), [
                'status' => FloodReport::STATUS_TERVERIFIKASI,
                'verified_depth_cm' => 999,
                'depth_reference' => 'asal_asalan',
            ])
            ->assertSessionHasErrors(['verified_depth_cm', 'depth_reference']);

        // Operator menyimpan estimasi 55 cm · Jalan Poros / Utama
        $this->actingAs($operator)
            ->patch(route('desa.verifikasi.update', $report), [
                'status' => FloodReport::STATUS_TERVERIFIKASI,
                'verified_depth_cm' => 55,
                'depth_reference' => 'jalan_poros',
                'verifier_note' => 'Terukur langsung tim desa.',
            ])
            ->assertRedirect(route('desa.verifikasi'));

        $report->refresh();
        $this->assertSame(55, $report->verified_depth_cm);
        $this->assertSame('jalan_poros', $report->depth_reference);
        $this->assertSame('55 cm · Jalan Poros / Utama', $report->verifiedDepthLabel());

        // Ekspor CSV Operator Desa memuat kolom Estimasi Kedalaman & Patokan Ukur
        $desaCsv = $this->actingAs($operator)->get(route('desa.rekap.csv'));
        $desaCsv->assertOk();
        $desaContent = $desaCsv->streamedContent();
        $this->assertStringContainsString('"Estimasi Kedalaman (cm)";"Patokan Ukur"', $desaContent);
        $this->assertStringContainsString(';55;"Jalan Poros / Utama"', $desaContent);

        // Admin BPBD dapat mengoreksi via override
        $this->actingAs($admin)
            ->patch(route('bpbd.laporan.verify', $report), [
                'status' => FloodReport::STATUS_TERVERIFIKASI,
                'verified_depth_cm' => 68,
                'depth_reference' => 'tiang_ukur',
                'verifier_note' => 'Pembaruan dari posko BPBD.',
            ])
            ->assertRedirect();

        $report->refresh();
        $this->assertSame(68, $report->verified_depth_cm);
        $this->assertSame('tiang_ukur', $report->depth_reference);

        $bpbdCsv = $this->actingAs($admin)->get(route('bpbd.rekap.csv'));
        $bpbdCsv->assertOk();
        $bpbdContent = $bpbdCsv->streamedContent();
        $this->assertStringContainsString('"Estimasi Kedalaman (cm)";"Patokan Ukur"', $bpbdContent);
        $this->assertStringContainsString(';68;"Tiang Ukur / Patok"', $bpbdContent);

        // Endpoint map-data menampilkan verified_depth_cm & verified_depth_label
        $mapData = $this->getJson(route('public.map-data'))->assertOk();
        $this->assertSame(68, $mapData->json('verified_reports.0.verified_depth_cm'));
        $this->assertSame('68 cm · Tiang Ukur / Patok', $mapData->json('verified_reports.0.verified_depth_label'));
    }

    public function test_public_map_api_and_assistant_show_wajib_perahu_dermaga_without_leaking_vulnerable_counts(): void
    {
        $district = District::create(['code' => '61.01.02', 'name' => 'Tebas', 'das_zone' => 'Hilir DAS Sambas']);
        $village = Village::create([
            'district_id' => $district->id,
            'code_adm4' => '61.01.02.2005',
            'name' => 'Sungai Kelambu',
            'susceptibility_level' => 'tinggi',
            'susceptibility_score' => 0.91,
            'road_access_status' => Village::ROAD_ACCESS_WAJIB_PERAHU,
            'road_access_note' => 'Akses darat terputus, gunakan perahu melalui Dermaga Tebas.',
            'vulnerable_elderly_count' => 19,
            'vulnerable_toddlers_count' => 11,
            'vulnerable_pregnant_count' => 4,
            'vulnerable_disabled_count' => 2,
            'vulnerable_notes' => 'Rahasia Internal Petugas',
            'latitude' => 1.241,
            'longitude' => 109.165,
        ]);

        EvacuationPost::create([
            'village_id' => $village->id,
            'name' => 'Posko Dermaga Perahu Tebas',
            'post_category' => 'Dermaga Evakuasi',
            'latitude' => 1.245,
            'longitude' => 109.169,
            'capacity' => 80,
            'occupancy' => 10,
            'status' => 'aktif',
            'access_mode' => 'sungai_dan_darat',
        ]);

        // 1. Peta publik memperingatkan Akses Darat Terputus & menyarankan Dermaga terdekat
        $this->get(route('public.map', ['village_id' => $village->id]))
            ->assertOk()
            ->assertSee('Akses Darat Terputus — Wajib Perahu', false)
            ->assertSee('Akses darat terputus, gunakan perahu melalui Dermaga Tebas.', false)
            ->assertSee('Posko Dermaga Perahu Tebas', false)
            ->assertSee('Rute Maps Dermaga', false)
            ->assertDontSee('Rahasia Internal Petugas', false);

        // 2. /api/public/map-data & /api/v1/status-banjir expose road_access_status, TANPA data vulnerable_*
        $mapData = $this->getJson(route('public.map-data'))->assertOk();
        $vMap = $mapData->json('villages.0');
        $this->assertSame('wajib_perahu', $vMap['road_access_status']);
        $this->assertArrayNotHasKey('vulnerable_elderly_count', $vMap);
        $this->assertArrayNotHasKey('vulnerable_notes', $vMap);

        $statusApi = $this->getJson(route('api.v1.status-banjir'))->assertOk();
        $vApi = $statusApi->json('villages.0');
        $this->assertSame('wajib_perahu', $vApi['road_access_status']);
        $this->assertArrayNotHasKey('vulnerable_elderly_count', $vApi);
        $this->assertArrayNotHasKey('vulnerable_notes', $vApi);

        // 3. Asisten BPBD menyebutkan peringatan Wajib Perahu untuk warga tanpa membocorkan catatan rentan internal
        config(['services.gemini.key' => '', 'services.openrouter.key' => '']);
        $reply = $this->postJson(route('public.assistant.ask'), [
            'question' => 'Bagaimana kondisi banjir dan akses jalan Desa Sungai Kelambu sekarang?',
            'village_id' => $village->id,
        ])->assertOk();
        $answer = (string) $reply->json('answer');
        $this->assertStringContainsString('Wajib Perahu', $answer);
        $this->assertStringNotContainsString('Rahasia Internal Petugas', $answer);
    }
}
