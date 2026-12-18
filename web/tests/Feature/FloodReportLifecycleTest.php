<?php

namespace Tests\Feature;

use App\Jobs\ExtractCitizenReportJob;
use App\Models\District;
use App\Models\FloodReport;
use App\Models\User;
use App\Models\Village;
use App\Models\WeatherObservation;
use App\Notifications\FloodReportStatusChangedNotification;
use App\Notifications\FloodReportSubmittedNotification;
use App\Services\CitizenReportExtractorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FloodReportLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private Village $tebasKuala;
    private Village $pemangkatKota;
    private User $warga;
    private User $otherWarga;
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

        $this->tebasKuala = Village::create([
            'district_id' => $kecTebas->id,
            'code_adm4' => '61.01.02.2001',
            'name' => 'Tebas Kuala',
            'susceptibility_level' => 'tinggi',
            'latitude' => 1.22,
            'longitude' => 109.17,
            'boundary_geojson' => $tebasPoly,
        ]);

        $this->pemangkatKota = Village::create([
            'district_id' => $kecPemangkat->id,
            'code_adm4' => '61.01.05.2001',
            'name' => 'Pemangkat Kota',
            'susceptibility_level' => 'sedang',
            'latitude' => 1.17,
            'longitude' => 108.97,
        ]);

        WeatherObservation::create([
            'village_id' => $this->tebasKuala->id,
            'forecast_time' => now(),
            'weather_condition' => 'Berawan',
            'rainfall_mm' => 0.0,
            'source' => 'BMKG',
            'fetched_at' => now(),
        ]);

        $this->warga = User::create([
            'name' => 'Warga Pelapor',
            'email' => 'warga.pelapor@test.local',
            'phone' => '081211112222',
            'role' => User::ROLE_WARGA,
            'village_id' => $this->tebasKuala->id,
            'password' => 'password123',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $this->otherWarga = User::create([
            'name' => 'Warga Lain',
            'email' => 'warga.lain@test.local',
            'phone' => '081233334444',
            'role' => User::ROLE_WARGA,
            'village_id' => $this->tebasKuala->id,
            'password' => 'password123',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $this->operatorTebas = User::create([
            'name' => 'Operator Tebas',
            'email' => 'op.tebas@test.local',
            'role' => User::ROLE_OPERATOR_DESA,
            'officer_id' => 'OPD-61.01.02.2001',
            'village_id' => $this->tebasKuala->id,
            'password' => 'password123',
            'is_active' => true,
        ]);

        $this->adminBpbd = User::create([
            'name' => 'Admin BPBD',
            'email' => 'bpbd@test.local',
            'role' => User::ROLE_ADMIN_BPBD,
            'officer_id' => 'PUSDALOPS-6101-001',
            'password' => 'password123',
            'is_active' => true,
        ]);
    }

    public function test_sedada_plus_triggers_awas_and_public_map_html_matches_json(): void
    {
        FloodReport::create([
            'report_code' => 'JS-LOW-001',
            'user_id' => $this->warga->id,
            'village_id' => $this->tebasKuala->id,
            'latitude' => 1.221,
            'longitude' => 109.171,
            'water_level' => 'mata_kaki',
            'description' => 'Air semata kaki di jalan masuk.',
            'status' => FloodReport::STATUS_TERVERIFIKASI,
            'verified_by' => $this->operatorTebas->id,
            'verified_at' => now(),
        ]);

        FloodReport::create([
            'report_code' => 'JS-HIGH-002',
            'user_id' => $this->otherWarga->id,
            'village_id' => $this->tebasKuala->id,
            'latitude' => 1.222,
            'longitude' => 109.172,
            'water_level' => 'sedada_plus',
            'description' => 'Air sudah sedada orang dewasa di pemukiman.',
            'status' => FloodReport::STATUS_TERVERIFIKASI,
            'verified_by' => $this->operatorTebas->id,
            'verified_at' => now(),
        ]);

        $directAwas = Village::evaluateAlertMatrix(
            $this->tebasKuala,
            null,
            2,
            null,
            FloodReport::maxWaterLevel(['mata_kaki', 'sedada_plus'])
        );
        $this->assertSame('awas', $directAwas['ampd_level']);

        $directSiaga = Village::evaluateAlertMatrix($this->tebasKuala, null, 1, null, 'selutut');
        $this->assertSame('siaga', $directSiaga['ampd_level']);

        $htmlResponse = $this->get('/peta?village_id=' . $this->tebasKuala->id)->assertOk();
        $htmlResponse->assertViewHas('verifiedReportsCount', 2);
        $htmlSystemAlert = $htmlResponse->viewData('systemAlert');
        $this->assertSame('awas', $htmlSystemAlert['ampd_level']);

        $jsonResponse = $this->getJson('/api/public/map-data?village_id=' . $this->tebasKuala->id)->assertOk();
        $jsonAlert = $jsonResponse->json('villages.0.system_alert');

        $this->assertSame($htmlSystemAlert['code'], $jsonAlert['code']);
        $this->assertSame($htmlSystemAlert['ampd_level'], $jsonAlert['ampd_level']);
        $this->assertSame('awas', $jsonAlert['ampd_level']);
    }

    public function test_warga_can_revise_report_only_when_memerlukan_perbaikan(): void
    {
        Notification::fake();
        Queue::fake();

        $report = FloodReport::create([
            'report_code' => 'JS-REV-001',
            'user_id' => $this->warga->id,
            'village_id' => $this->tebasKuala->id,
            'latitude' => 1.221,
            'longitude' => 109.171,
            'water_level' => 'selutut',
            'description' => 'Air di jalan raya.',
            'status' => FloodReport::STATUS_MENUNGGU,
        ]);

        // Cannot revise while menunggu_verifikasi
        $this->actingAs($this->warga)
            ->get("/laporan-saya/{$report->id}/edit")
            ->assertForbidden();

        // Operator requests revision with note
        $this->actingAs($this->operatorTebas)
            ->patch("/desa/verifikasi/{$report->id}", [
                'status' => FloodReport::STATUS_PERBAIKAN,
                'verifier_note' => 'Mohon sebutkan nama dusun dan RT/RW.',
            ])
            ->assertRedirect();

        Notification::assertSentTo($this->warga, FloodReportStatusChangedNotification::class);

        // Other warga cannot revise someone else's report
        $this->actingAs($this->otherWarga)
            ->get("/laporan-saya/{$report->id}/edit")
            ->assertForbidden();
        $this->actingAs($this->otherWarga)
            ->patch("/laporan-saya/{$report->id}", [
                'village_id' => $this->tebasKuala->id,
                'latitude' => 1.221,
                'longitude' => 109.171,
                'water_level' => 'sepinggang',
                'description' => 'Coba ubah laporan orang lain.',
            ])
            ->assertForbidden();

        // Owner can open edit form and submit revision
        $this->actingAs($this->warga)
            ->get("/laporan-saya/{$report->id}/edit")
            ->assertOk();

        $this->actingAs($this->warga)
            ->patch("/laporan-saya/{$report->id}", [
                'village_id' => $this->tebasKuala->id,
                'latitude' => 1.222,
                'longitude' => 109.172,
                'water_level' => 'sepinggang',
                'description' => 'Air setinggi pinggang di Dusun Mawar RT 02/RW 01.',
                'photos' => [$this->fakeJpgUpload('revisi-1.jpg')],
            ])
            ->assertRedirect('/laporan-saya');

        $report->refresh();
        $this->assertSame(FloodReport::STATUS_MENUNGGU, $report->status);
        $this->assertNull($report->verifier_note);
        $this->assertSame('Mohon sebutkan nama dusun dan RT/RW.', $report->ai_extracted_json['previous_verifier_note'] ?? null);
        $this->assertSame('Dusun Mawar', $report->ai_extracted_json['dusun'] ?? null);

        Queue::assertPushed(ExtractCitizenReportJob::class, fn ($job) => $job->floodReportId === $report->id);
        Notification::assertSentTo($this->operatorTebas, FloodReportSubmittedNotification::class);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $this->warga->id,
            'action' => 'revise_report',
        ]);
    }

    public function test_selesai_status_and_72h_auto_resolve_command_archive_stale_reports(): void
    {
        Notification::fake();

        $freshReport = FloodReport::create([
            'report_code' => 'JS-ACT-001',
            'user_id' => $this->warga->id,
            'village_id' => $this->tebasKuala->id,
            'latitude' => 1.221,
            'longitude' => 109.171,
            'water_level' => 'selutut',
            'description' => 'Banjir baru terverifikasi.',
            'status' => FloodReport::STATUS_TERVERIFIKASI,
            'verified_by' => $this->operatorTebas->id,
            'verified_at' => now()->subHours(5),
        ]);

        $staleReport = FloodReport::create([
            'report_code' => 'JS-OLD-002',
            'user_id' => $this->warga->id,
            'village_id' => $this->tebasKuala->id,
            'latitude' => 1.223,
            'longitude' => 109.173,
            'water_level' => 'sedada_plus',
            'description' => 'Banjir lama lebih dari 72 jam.',
            'status' => FloodReport::STATUS_TERVERIFIKASI,
            'verified_by' => $this->operatorTebas->id,
            'verified_at' => now()->subHours(80),
        ]);
        // Force updated_at > 72 hours ago via query builder
        FloodReport::where('id', $staleReport->id)->update(['updated_at' => now()->subHours(75)]);

        // ActiveOnMap excludes >72h report immediately
        $activeCodes = FloodReport::activeOnMap()->pluck('report_code')->all();
        $this->assertContains('JS-ACT-001', $activeCodes);
        $this->assertNotContains('JS-OLD-002', $activeCodes);

        // Run auto-resolve command
        $this->artisan('jagesambas:auto-resolve-reports')->assertSuccessful();

        $staleReport->refresh();
        $this->assertSame(FloodReport::STATUS_SELESAI, $staleReport->status);
        $this->assertNotNull($staleReport->resolved_at);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'auto_resolve_report',
        ]);

        // Fresh report remains active until operator marks it selesai
        $this->assertSame(FloodReport::STATUS_TERVERIFIKASI, $freshReport->fresh()->status);

        $this->actingAs($this->operatorTebas)
            ->patch("/desa/verifikasi/{$freshReport->id}", [
                'status' => FloodReport::STATUS_SELESAI,
                'verifier_note' => 'Air sudah surut sepenuhnya.',
            ])
            ->assertRedirect();

        $freshReport->refresh();
        $this->assertSame(FloodReport::STATUS_SELESAI, $freshReport->status);
        $this->assertNotNull($freshReport->resolved_at);
        $this->assertSame($this->operatorTebas->id, $freshReport->resolved_by);
        $this->assertSame(0, FloodReport::activeOnMap()->count());

        $this->getJson('/api/public/map-data?village_id=' . $this->tebasKuala->id)
            ->assertOk()
            ->assertJsonCount(0, 'verified_reports');
    }

    public function test_bpbd_verify_override_updates_status_records_audit_log_and_notifies_reporter(): void
    {
        Notification::fake();

        $report = FloodReport::create([
            'report_code' => 'JS-OVR-001',
            'user_id' => $this->warga->id,
            'village_id' => $this->tebasKuala->id,
            'latitude' => 1.221,
            'longitude' => 109.171,
            'water_level' => 'sepinggang',
            'description' => 'Laporan menunggu eskalasi BPBD.',
            'status' => FloodReport::STATUS_MENUNGGU,
        ]);

        $this->actingAs($this->adminBpbd)
            ->patch("/bpbd/laporan/{$report->id}/verifikasi", [
                'status' => FloodReport::STATUS_TERVERIFIKASI,
                'water_level' => 'sedada_plus',
                'verifier_note' => 'Dikonfirmasi tim Pusdalops lapangan.',
            ])
            ->assertRedirect();

        $report->refresh();
        $this->assertSame(FloodReport::STATUS_TERVERIFIKASI, $report->status);
        $this->assertSame('sedada_plus', $report->water_level);
        $this->assertSame($this->adminBpbd->id, $report->verified_by);
        $this->assertNotNull($report->verified_at);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $this->adminBpbd->id,
            'action' => 'bpbd_verify_override',
        ]);

        Notification::assertSentTo($this->warga, FloodReportStatusChangedNotification::class);
    }

    public function test_async_extract_citizen_report_job_dispatches_and_preserves_manual_edits(): void
    {
        Queue::fake();
        Notification::fake();

        $this->actingAs($this->warga)->post('/lapor', [
            'village_id' => $this->tebasKuala->id,
            'latitude' => 1.221,
            'longitude' => 109.171,
            'water_level' => 'selutut',
            'description' => 'Air menggenangi halaman di Dusun Melati RT 04/RW 02.',
            'photos' => [$this->fakeJpgUpload('melati.jpg')],
        ])->assertRedirect('/laporan-saya');

        $report = FloodReport::latest('id')->firstOrFail();
        Queue::assertPushed(ExtractCitizenReportJob::class, fn ($job) => $job->floodReportId === $report->id);

        // Execute job directly when unreviewed -> updates ai_extracted_json
        $extractor = app(CitizenReportExtractorService::class);
        (new ExtractCitizenReportJob($report->id))->handle($extractor);
        $this->assertSame('Dusun Melati', $report->fresh()->ai_extracted_json['dusun']);

        // Simulate manual operator review changing dusun/rt_rw
        $report->update([
            'status' => FloodReport::STATUS_TERVERIFIKASI,
            'verified_by' => $this->operatorTebas->id,
            'verified_at' => now(),
            'ai_extracted_json' => [
                'dusun' => 'Dusun Koreksi Operator',
                'rt_rw' => 'RT 09 / RW 03',
                'tinggi_genangan' => 'Selutut (~45 cm)',
                'dampak_utama' => 'Permukiman/rumah warga',
            ],
        ]);

        // Re-running job must NOT overwrite operator-corrected dusun/rt_rw
        (new ExtractCitizenReportJob($report->id))->handle($extractor);

        $freshJson = $report->fresh()->ai_extracted_json;
        $this->assertSame('Dusun Koreksi Operator', $freshJson['dusun']);
        $this->assertSame('RT 09 / RW 03', $freshJson['rt_rw']);
    }

    public function test_bpbd_laporan_search_query_filters_by_code_and_reporter(): void
    {
        FloodReport::create([
            'report_code' => 'JS-CARI-101',
            'user_id' => $this->warga->id,
            'village_id' => $this->tebasKuala->id,
            'latitude' => 1.221,
            'longitude' => 109.171,
            'water_level' => 'selutut',
            'description' => 'Genangan jalan poros pasar tebas.',
            'status' => FloodReport::STATUS_MENUNGGU,
        ]);

        FloodReport::create([
            'report_code' => 'JS-LAIN-202',
            'user_id' => $this->operatorTebas->id,
            'village_id' => $this->tebasKuala->id,
            'latitude' => 1.222,
            'longitude' => 109.172,
            'water_level' => 'mata_kaki',
            'description' => 'Drainase tersumbat di gang melati.',
            'status' => FloodReport::STATUS_TERVERIFIKASI,
        ]);

        $this->actingAs($this->adminBpbd)
            ->get('/bpbd/laporan?q=JS-CARI-101')
            ->assertOk()
            ->assertSee('JS-CARI-101')
            ->assertDontSee('JS-LAIN-202');

        $this->actingAs($this->adminBpbd)
            ->get('/bpbd/laporan?q=' . urlencode('Drainase tersumbat'))
            ->assertOk()
            ->assertSee('JS-LAIN-202')
            ->assertDontSee('JS-CARI-101');
    }

    public function test_report_photo_can_be_viewed_and_downloaded_by_authorized_roles(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('reports/sample-flood.jpg', 'fake-jpeg-binary');

        $report = FloodReport::create([
            'report_code' => 'JS-PHOTO-01',
            'user_id' => $this->warga->id,
            'village_id' => $this->tebasKuala->id,
            'latitude' => 1.221,
            'longitude' => 109.171,
            'water_level' => 'selutut',
            'description' => 'Foto genangan di jalan desa.',
            'photo_path' => 'reports/sample-flood.jpg',
            'status' => FloodReport::STATUS_MENUNGGU,
        ]);

        $photoUrl = route('reports.photo', $report);
        $downloadUrl = route('reports.photo', [$report, 'download' => 1]);

        // Guest & other warga blocked while unverified
        $this->get($downloadUrl)->assertForbidden();
        $this->actingAs($this->otherWarga)->get($downloadUrl)->assertForbidden();

        // Owner warga, village operator, and admin BPBD can view and download
        foreach ([$this->warga, $this->operatorTebas, $this->adminBpbd] as $authorized) {
            $this->actingAs($authorized)
                ->get($photoUrl)
                ->assertOk();

            $dl = $this->actingAs($authorized)
                ->get($downloadUrl)
                ->assertOk();
            $this->assertStringContainsString('attachment', (string) $dl->headers->get('Content-Disposition'));
            $this->assertStringContainsString('foto-laporan-JS-PHOTO-01.jpg', (string) $dl->headers->get('Content-Disposition'));
        }

        // Operator dashboard & verification render lightbox and download controls
        $this->actingAs($this->operatorTebas)
            ->get('/desa/verifikasi')
            ->assertOk()
            ->assertSee('openPhotoLightbox')
            ->assertSee('Unduh Foto');

        $this->actingAs($this->operatorTebas)
            ->get('/desa/dashboard')
            ->assertOk()
            ->assertSee('openPhotoLightbox')
            ->assertSee('download=1');
    }

    public function test_warga_can_delete_own_report_and_operator_only_sees_own_village_reports(): void
    {
        Storage::fake('local');
        config()->set('filesystems.reports_disk', 'local');
        Storage::disk('local')->put('reports/delete-me.jpg', 'fake-jpeg-binary');

        $otherVillage = Village::create([
            'district_id' => $this->tebasKuala->district_id,
            'code_adm4' => '61.01.04.2099',
            'name' => 'Matang Labung',
            'susceptibility_score' => 0.45,
            'susceptibility_level' => 'sedang',
            'latitude' => 1.24,
            'longitude' => 109.19,
        ]);

        $ownReport = FloodReport::create([
            'report_code' => 'JS-DEL-001',
            'user_id' => $this->warga->id,
            'village_id' => $this->tebasKuala->id,
            'latitude' => 1.221,
            'longitude' => 109.171,
            'water_level' => 'selutut',
            'description' => 'Salah pin lokasi, harus dihapus oleh pelapor.',
            'photo_path' => 'reports/delete-me.jpg',
            'status' => FloodReport::STATUS_MENUNGGU,
        ]);

        $otherVillageReport = FloodReport::create([
            'report_code' => 'JS-OTHER-VILLAGE-99',
            'user_id' => $this->warga->id,
            'village_id' => $otherVillage->id,
            'latitude' => 1.241,
            'longitude' => 109.191,
            'water_level' => 'sepinggang',
            'description' => 'Laporan khusus Matang Labung.',
            'status' => FloodReport::STATUS_MENUNGGU,
        ]);

        $archivedReport = FloodReport::create([
            'report_code' => 'JS-ARCHIVED-01',
            'user_id' => $this->warga->id,
            'village_id' => $this->tebasKuala->id,
            'latitude' => 1.222,
            'longitude' => 109.172,
            'water_level' => 'semata_kaki',
            'description' => 'Laporan arsip selesai.',
            'status' => FloodReport::STATUS_SELESAI,
        ]);

        // Operator Tebas Kuala hanya melihat laporan desanya sendiri (tidak melihat Matang Labung)
        $this->actingAs($this->operatorTebas)
            ->get('/desa/verifikasi')
            ->assertOk()
            ->assertSee('JS-DEL-001')
            ->assertDontSee('JS-OTHER-VILLAGE-99');

        $this->actingAs($this->operatorTebas)
            ->get('/desa/dashboard')
            ->assertOk()
            ->assertSee('JS-DEL-001')
            ->assertDontSee('JS-OTHER-VILLAGE-99')
            ->assertSee('Number(r.village_id) === operatorVillageId', false);

        // Warga lain tidak boleh menghapus laporan milik pelapor
        $this->actingAs($this->otherWarga)
            ->delete(route('warga.laporan.destroy', $ownReport))
            ->assertForbidden();

        // Laporan arsip (selesai) tidak boleh dihapus
        $this->actingAs($this->warga)
            ->delete(route('warga.laporan.destroy', $archivedReport))
            ->assertForbidden();

        // Halaman Laporan Saya memuat tombol Hapus Laporan
        $this->actingAs($this->warga)
            ->get('/laporan-saya')
            ->assertOk()
            ->assertSee('Hapus Laporan')
            ->assertSee(route('warga.laporan.destroy', $ownReport), false);

        // Pemilik laporan dapat menghapus laporannya beserta file foto & tercatat di audit log
        $this->actingAs($this->warga)
            ->delete(route('warga.laporan.destroy', $ownReport))
            ->assertRedirect(route('warga.laporan-saya'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('flood_reports', ['id' => $ownReport->id]);
        Storage::disk('local')->assertMissing('reports/delete-me.jpg');
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $this->warga->id,
            'action' => 'delete_report',
        ]);
    }

    public function test_warga_dusun_rtrw_saved_and_operator_pending_alerts_scoped_to_own_village(): void
    {
        Queue::fake();

        $otherVillage = Village::create([
            'district_id' => $this->tebasKuala->district_id,
            'code_adm4' => '61.01.04.2098',
            'name' => 'Bekut',
            'susceptibility_score' => 0.40,
            'susceptibility_level' => 'sedang',
            'latitude' => 1.25,
            'longitude' => 109.20,
        ]);

        // 1. Warga mengisi Dusun & RT/RW di /lapor
        $this->actingAs($this->warga)
            ->post('/lapor', [
                'village_id' => $this->tebasKuala->id,
                'dusun' => 'Dusun Mekar Jaya',
                'rt_rw' => 'RT 03 / RW 02',
                'latitude' => 1.221,
                'longitude' => 109.171,
                'water_level' => 'selutut',
                'description' => 'Air sudah menggenangi jalan utama depan rumah warga.',
                'photos' => [$this->fakeJpgUpload('mekar.jpg')],
            ])
            ->assertRedirect(route('warga.laporan-saya'));

        $report = FloodReport::latest('id')->firstOrFail();
        $this->assertSame('Dusun Mekar Jaya', $report->ai_extracted_json['dusun'] ?? null);
        $this->assertSame('RT 03 / RW 02', $report->ai_extracted_json['rt_rw'] ?? null);
        $this->assertSame('citizen_input', $report->ai_extracted_json['dusun_source'] ?? null);

        // Laporan desa lain tidak boleh muncul di pending-alerts operator Tebas Kuala
        FloodReport::create([
            'report_code' => 'JS-BEKUT-01',
            'user_id' => $this->otherWarga->id,
            'village_id' => $otherVillage->id,
            'latitude' => 1.251,
            'longitude' => 109.201,
            'water_level' => 'sepinggang',
            'description' => 'Genangan di Desa Bekut.',
            'status' => FloodReport::STATUS_MENUNGGU,
        ]);

        // 2. Endpoint notifikasi masuk operator hanya menghitung laporan desanya sendiri
        $this->actingAs($this->operatorTebas)
            ->getJson(route('desa.pending-alerts'))
            ->assertOk()
            ->assertJsonPath('village_id', $this->tebasKuala->id)
            ->assertJsonPath('pending_count', 1)
            ->assertJsonPath('latest_pending.report_code', $report->report_code);

        // 3. UI Operator memuat opsi notifikasi masuk & penjelasan status Terverifikasi vs Selesai
        $this->actingAs($this->operatorTebas)
            ->get('/desa/dashboard')
            ->assertOk()
            ->assertDontSee('btn-operator-alert-toggle')
            ->assertSee('operator-pending-badge-icon');

        $this->actingAs($this->operatorTebas)
            ->get('/desa/verifikasi')
            ->assertOk()
            ->assertDontSee('btn-operator-alert-toggle')
            ->assertSee('drawer-status-hint');
    }

    public function test_expired_csrf_and_get_logout_redirect_cleanly_without_raw_error_page(): void
    {
        // GET /logout tidak boleh 405 Method Not Allowed
        $this->get('/logout')->assertRedirect(route('public.map'));
        $this->actingAs($this->warga)->get('/logout')->assertRedirect(route('dashboard'));

        // Endpoint refresh token CSRF mengembalikan token valid
        $refresh = $this->getJson(route('csrf.refresh'))->assertOk();
        $this->assertNotEmpty($refresh->json('token'));

        // Simulasikan TokenMismatchException nyata (melewati prepareException -> HttpException 419)
        \Illuminate\Support\Facades\Route::middleware('web')->post('/_test-csrf-expired', function () {
            throw new \Illuminate\Session\TokenMismatchException('CSRF token mismatch.');
        });

        $this->from('/login')
            ->post('/_test-csrf-expired')
            ->assertRedirect('/login')
            ->assertSessionHas('error');

        // Permintaan JSON tetap mendapat respons JSON 419 yang rapi
        $this->postJson('/_test-csrf-expired')
            ->assertStatus(419)
            ->assertJsonStructure(['message']);
    }

    public function test_warga_must_upload_between_1_and_3_photos_and_all_roles_render_gallery(): void
    {
        Storage::fake('local');
        config(['filesystems.reports_disk' => 'local']);
        Notification::fake();
        Queue::fake();

        // 1. 0 foto ditolak (bukti foto minimal 1 wajib)
        $this->actingAs($this->warga)
            ->post('/lapor', [
                'village_id' => $this->tebasKuala->id,
                'latitude' => 1.221,
                'longitude' => 109.171,
                'water_level' => 'selutut',
                'description' => 'Air meluap ke jalan utama tanpa lampiran foto.',
            ])
            ->assertSessionHasErrors('photos');

        // 2. 4 foto ditolak (maksimal 3 foto)
        $this->actingAs($this->warga)
            ->post('/lapor', [
                'village_id' => $this->tebasKuala->id,
                'latitude' => 1.221,
                'longitude' => 109.171,
                'water_level' => 'selutut',
                'description' => 'Air meluap ke jalan utama dengan 4 foto sekaligus.',
                'photos' => [
                    $this->fakeJpgUpload('f1.jpg'),
                    $this->fakeJpgUpload('f2.jpg'),
                    $this->fakeJpgUpload('f3.jpg'),
                    $this->fakeJpgUpload('f4.jpg'),
                ],
            ])
            ->assertSessionHasErrors('photos');

        // 3. 3 foto berhasil tersimpan dan seluruh indeks dapat dilihat + diunduh
        $this->actingAs($this->warga)
            ->post('/lapor', [
                'village_id' => $this->tebasKuala->id,
                'latitude' => 1.221,
                'longitude' => 109.171,
                'water_level' => 'sepinggang',
                'description' => 'Air sudah setinggi pinggang di 3 titik Dusun Jaya.',
                'photos' => [
                    $this->fakeJpgUpload('banjir-1.jpg'),
                    $this->fakeJpgUpload('banjir-2.jpg'),
                    $this->fakeJpgUpload('banjir-3.jpg'),
                ],
            ])
            ->assertRedirect(route('warga.laporan-saya'));

        $report = FloodReport::latest('id')->firstOrFail();
        $paths = $report->photoPaths();
        $this->assertCount(3, $paths);
        $this->assertSame($paths[0], $report->photo_path);
        foreach ($paths as $path) {
            Storage::disk('local')->assertExists($path);
        }

        // Akses foto index 0, 1, 2 oleh Warga, Operator Desa, & Admin BPBD
        foreach ([$this->warga, $this->operatorTebas, $this->adminBpbd] as $actor) {
            $this->actingAs($actor)->get(route('reports.photo', $report))->assertOk();
            $this->actingAs($actor)->get(route('reports.photo', [$report, 'index' => 1]))->assertOk();
            $dl3 = $this->actingAs($actor)->get(route('reports.photo', [$report, 'index' => 2, 'download' => 1]))->assertOk();
            $this->assertStringContainsString('-3.', (string) $dl3->headers->get('Content-Disposition'));
        }

        // Indeks di luar batas (index=3) -> 404
        $this->actingAs($this->warga)->get(route('reports.photo', [$report, 'index' => 3]))->assertNotFound();

        // Tampilan galeri rapi untuk Warga, Operator Desa, & Admin BPBD
        $this->actingAs($this->warga)->get('/laporan-saya')->assertOk()->assertSee('+2');
        $this->actingAs($this->operatorTebas)->get('/desa/verifikasi')->assertOk()->assertSee('+2');
        $this->actingAs($this->operatorTebas)->get('/desa/dashboard')->assertOk()->assertSee('Lihat (3)');
        $this->actingAs($this->adminBpbd)->get('/bpbd/laporan')->assertOk()->assertSee('Galeri (3)');

        // Hapus laporan menghapus seluruh 3 file foto dari storage
        $this->actingAs($this->warga)->delete(route('warga.laporan.destroy', $report))->assertRedirect(route('warga.laporan-saya'));
        foreach ($paths as $path) {
            Storage::disk('local')->assertMissing($path);
        }
    }

    private function fakeJpgUpload(string $name = 'banjir.jpg'): UploadedFile
    {
        $fakeJpg = base64_decode('/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA=');

        return UploadedFile::fake()->createWithContent($name, $fakeJpg);
    }
}
