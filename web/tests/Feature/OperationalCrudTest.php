<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\EvacuationPost;
use App\Models\FloodReport;
use App\Models\SusceptibilityModel;
use App\Models\User;
use App\Models\Village;
use App\Notifications\FloodReportStatusChangedNotification;
use App\Notifications\VillageAlertEscalatedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OperationalCrudTest extends TestCase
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
        ]);

        $this->pemangkatKota = Village::create([
            'district_id' => $kecPemangkat->id,
            'code_adm4' => '61.01.05.2001',
            'name' => 'Pemangkat Kota',
            'latitude' => 1.17,
            'longitude' => 108.97,
        ]);

        $this->warga = User::create([
            'name' => 'Warga Biasa',
            'email' => 'warga@test.local',
            'phone' => '081200000001',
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
            'email_verified_at' => now(),
        ]);

        $this->adminBpbd = User::create([
            'name' => 'Admin BPBD',
            'email' => 'bpbd@test.local',
            'role' => User::ROLE_ADMIN_BPBD,
            'officer_id' => 'PUSDALOPS-6101-001',
            'password' => 'password123',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
    }

    public function test_operator_and_bpbd_posko_crud_validates_bounds_and_powers_db_only_public_posko(): void
    {
        // Public /posko-evakuasi must NOT return hardcoded dummy data when DB is empty
        $this->get('/posko-evakuasi')
            ->assertOk()
            ->assertDontSee('Aula Kantor Camat Tebas')
            ->assertDontSee('GOR Pemkab Sambas');

        // Operator Desa cannot create new posko (only Admin BPBD may add posko)
        $this->actingAs($this->operatorTebas);
        $this->get('/desa/posko')
            ->assertOk()
            ->assertDontSee('Tambah Posko');

        $this->post('/desa/posko', [
            'name' => 'Posko Ilegal Operator',
            'latitude' => 1.225,
            'longitude' => 109.175,
            'capacity' => 120,
            'occupancy' => 10,
            'status' => 'aktif',
        ])->assertForbidden();

        // Admin BPBD creates posko with Sambas bounds & occupancy validation
        $this->actingAs($this->adminBpbd);

        // Reject out-of-bounds Sambas coordinates
        $this->post('/bpbd/posko', [
            'village_id' => $this->tebasKuala->id,
            'name' => 'Posko Luar Sambas',
            'latitude' => -6.2,
            'longitude' => 106.8,
            'capacity' => 50,
            'occupancy' => 10,
            'status' => 'aktif',
        ])->assertSessionHasErrors(['latitude', 'longitude']);

        // Reject occupancy > capacity
        $this->post('/bpbd/posko', [
            'village_id' => $this->tebasKuala->id,
            'name' => 'Posko Penuh Salah',
            'latitude' => 1.22,
            'longitude' => 109.17,
            'capacity' => 20,
            'occupancy' => 25,
            'status' => 'aktif',
        ])->assertSessionHasErrors('occupancy');

        // Admin BPBD creates valid posko for Tebas Kuala
        $this->post('/bpbd/posko', [
            'village_id' => $this->tebasKuala->id,
            'name' => 'Posko SDN 01 Tebas',
            'address' => 'Jl. Raya Tebas No. 12',
            'phone' => '081255556666',
            'latitude' => 1.225,
            'longitude' => 109.175,
            'capacity' => 120,
            'occupancy' => 35,
            'status' => 'aktif',
            'facilities' => 'Dapur Umum, MCK, P3K',
        ])->assertRedirect('/bpbd/posko');

        $ownPosko = EvacuationPost::where('name', 'Posko SDN 01 Tebas')->firstOrFail();
        $this->assertSame(['Dapur Umum', 'MCK', 'P3K'], $ownPosko->facilities_json);

        // Public /posko-evakuasi shows DB posko
        $this->get('/posko-evakuasi')
            ->assertOk()
            ->assertSee('Posko SDN 01 Tebas')
            ->assertSee('Jl. Raya Tebas No. 12')
            ->assertSee('Dapur Umum');

        // Operator updates own village posko
        $this->actingAs($this->operatorTebas);
        $this->patch("/desa/posko/{$ownPosko->id}", [
            'name' => 'Posko SDN 01 Tebas (Diperbarui)',
            'address' => 'Jl. Raya Tebas No. 14',
            'phone' => '081255557777',
            'latitude' => 1.226,
            'longitude' => 109.176,
            'capacity' => 150,
            'occupancy' => 40,
            'status' => 'aktif',
            'facilities' => 'Dapur Umum, Perahu Karet',
        ])->assertRedirect('/desa/posko');

        $this->assertSame(150, $ownPosko->fresh()->capacity);

        // Operator cannot update or delete another village's posko
        $otherPosko = EvacuationPost::create([
            'village_id' => $this->pemangkatKota->id,
            'name' => 'Posko Pemangkat',
            'latitude' => 1.17,
            'longitude' => 108.97,
            'capacity' => 100,
            'occupancy' => 0,
            'status' => 'aktif',
        ]);

        $this->patch("/desa/posko/{$otherPosko->id}", [
            'name' => 'Hack Pemangkat',
            'latitude' => 1.17,
            'longitude' => 108.97,
            'capacity' => 100,
            'occupancy' => 0,
            'status' => 'aktif',
        ])->assertForbidden();
        $this->delete("/desa/posko/{$otherPosko->id}")->assertForbidden();

        // Operator deletes own posko
        $this->delete("/desa/posko/{$ownPosko->id}")->assertRedirect('/desa/posko');
        $this->assertDatabaseMissing('evacuation_posts', ['id' => $ownPosko->id]);

        // Admin BPBD CRUD on any village posko
        $this->actingAs($this->adminBpbd);
        $this->post('/bpbd/posko', [
            'village_id' => $this->pemangkatKota->id,
            'name' => 'Posko Terpadu Pemangkat',
            'address' => 'Jl. Pelabuhan Pemangkat',
            'phone' => '082149300028',
            'latitude' => 1.172,
            'longitude' => 108.972,
            'capacity' => 200,
            'occupancy' => 50,
            'status' => 'aktif',
            'facilities' => 'Posko Utama, Generator',
        ])->assertRedirect('/bpbd/posko');

        $bpbdPosko = EvacuationPost::where('name', 'Posko Terpadu Pemangkat')->firstOrFail();

        $this->patch("/bpbd/posko/{$bpbdPosko->id}", [
            'village_id' => $this->pemangkatKota->id,
            'name' => 'Posko Terpadu Pemangkat Nonaktif',
            'latitude' => 1.172,
            'longitude' => 108.972,
            'capacity' => 200,
            'occupancy' => 0,
            'status' => 'nonaktif',
        ])->assertRedirect('/bpbd/posko');

        // Nonaktif posko hidden from public /posko-evakuasi
        $this->flushSession();
        $this->get('/posko-evakuasi')
            ->assertOk()
            ->assertViewHas('poskoList', fn ($list) => $list->where('name', 'Posko Terpadu Pemangkat Nonaktif')->isEmpty() && $list->where('name', 'Posko Pemangkat')->isNotEmpty())
            ->assertDontSee('Posko Terpadu Pemangkat Nonaktif')
            ->assertSee('Posko Pemangkat');

        $this->actingAs($this->adminBpbd)
            ->delete("/bpbd/posko/{$bpbdPosko->id}")
            ->assertRedirect('/bpbd/posko');
        $this->assertDatabaseMissing('evacuation_posts', ['id' => $bpbdPosko->id]);
    }

    public function test_bpbd_operator_and_admin_management_lifecycle(): void
    {
        $this->actingAs($this->adminBpbd);

        // Create operator_desa (auto-generates unique officer_id)
        $this->post('/bpbd/operator', [
            'role' => User::ROLE_OPERATOR_DESA,
            'name' => 'Operator Pemangkat',
            'email' => 'op.pemangkat@test.local',
            'phone' => '081277778888',
            'village_id' => $this->pemangkatKota->id,
            'password' => 'strongpass123',
        ])->assertRedirect('/bpbd/operator/tambah');

        $newOperator = User::where('email', 'op.pemangkat@test.local')->firstOrFail();
        $this->assertSame(User::ROLE_OPERATOR_DESA, $newOperator->role);
        $this->assertSame('OPD-61.01.05.2001', $newOperator->officer_id);
        $this->assertNotNull($newOperator->email_verified_at);

        // Create admin_bpbd (village_id = null, PUSDALOPS officer_id)
        $this->post('/bpbd/operator', [
            'role' => User::ROLE_ADMIN_BPBD,
            'name' => 'Admin BPBD Kedua',
            'email' => 'bpbd2@test.local',
            'password' => 'strongpass123',
        ])->assertRedirect('/bpbd/operator/tambah');

        $newAdmin = User::where('email', 'bpbd2@test.local')->firstOrFail();
        $this->assertSame(User::ROLE_ADMIN_BPBD, $newAdmin->role);
        $this->assertNull($newAdmin->village_id);
        $this->assertStringStartsWith('PUSDALOPS-6101-', (string) $newAdmin->officer_id);

        // Edit operator
        $this->patch("/bpbd/operator/{$newOperator->id}", [
            'role' => User::ROLE_OPERATOR_DESA,
            'name' => 'Operator Pemangkat Baru',
            'email' => 'op.pemangkat@test.local',
            'phone' => '081277779999',
            'village_id' => $this->pemangkatKota->id,
            'officer_id' => 'OPD-61.01.05.2001',
        ])->assertRedirect('/bpbd/operator');

        $this->assertSame('Operator Pemangkat Baru', $newOperator->fresh()->name);

        // Toggle active off & on
        $this->patch("/bpbd/operator/{$newOperator->id}/toggle-active")
            ->assertRedirect('/bpbd/operator');
        $this->assertFalse($newOperator->fresh()->is_active);

        $this->patch("/bpbd/operator/{$newOperator->id}/toggle-active")
            ->assertRedirect('/bpbd/operator');
        $this->assertTrue($newOperator->fresh()->is_active);

        // Reset password
        $this->patch("/bpbd/operator/{$newOperator->id}/reset-password", [
            'password' => 'resetpass999',
            'password_confirmation' => 'resetpass999',
        ])->assertRedirect('/bpbd/operator');

        $this->assertTrue(Hash::check('resetpass999', $newOperator->fresh()->password));

        // Cannot disable self
        $this->patch("/bpbd/operator/{$this->adminBpbd->id}/toggle-active")
            ->assertSessionHas('error');
        $this->assertTrue($this->adminBpbd->fresh()->is_active);

        // Cannot demote self
        $this->patch("/bpbd/operator/{$this->adminBpbd->id}", [
            'role' => User::ROLE_OPERATOR_DESA,
            'name' => $this->adminBpbd->name,
            'email' => $this->adminBpbd->email,
            'village_id' => $this->tebasKuala->id,
        ])->assertSessionHas('error');
        $this->assertSame(User::ROLE_ADMIN_BPBD, $this->adminBpbd->fresh()->role);
    }

    public function test_bpbd_model_ai_draft_upload_validation_and_publish(): void
    {
        Storage::fake('local');
        $this->actingAs($this->adminBpbd);

        $existingPublished = SusceptibilityModel::create([
            'version' => 'RF-v1.0',
            'algorithm' => 'Random Forest',
            'trained_at' => now()->subDays(10),
            'dataset_info' => 'Dataset lama',
            'metrics_json' => ['auc_roc' => 0.75],
            'feature_importance_json' => ['Elevasi' => 50],
            'status' => 'published',
        ]);

        // Reject invalid file extension
        $badFile = UploadedFile::fake()->create('malicious.php', 10);
        $this->post('/bpbd/model-ai', [
            'version' => 'XGB-v2.0',
            'algorithm' => 'XGBoost',
            'layer_file' => $badFile,
        ])->assertSessionHasErrors('layer_file');

        // Upload valid GeoJSON draft
        $geojson = json_encode([
            'type' => 'FeatureCollection',
            'features' => [],
        ]);
        $validFile = UploadedFile::fake()->createWithContent('layer.geojson', $geojson);

        $this->post('/bpbd/model-ai', [
            'version' => 'XGB-v2.0',
            'algorithm' => 'XGBoost Spatial',
            'trained_at' => now()->toDateString(),
            'dataset_info' => '193 desa + KRB BNPB',
            'auc_roc' => 0.89,
            'f1_score' => 0.84,
            'layer_file' => $validFile,
        ])->assertRedirect('/bpbd/model-ai');

        $draft = SusceptibilityModel::where('version', 'XGB-v2.0')->firstOrFail();
        $this->assertSame('draft', $draft->status);
        $this->assertSame(0.89, $draft->metrics_json['auc_roc'] ?? null);
        Storage::disk('local')->assertExists($draft->layer_file_path);

        // Publish new model -> archives old published model
        $this->post("/bpbd/model-ai/{$draft->id}/publish")
            ->assertRedirect('/bpbd/model-ai');

        $this->assertSame('archived', $existingPublished->fresh()->status);
        $this->assertSame('published', $draft->fresh()->status);
        $this->assertSame($this->adminBpbd->id, $draft->fresh()->published_by);
    }

    public function test_csv_exports_sanitize_formula_injection_and_respect_scope(): void
    {
        $evilUser = User::create([
            'name' => '=CMD("calc")',
            'email' => 'evil@test.local',
            'phone' => '081200009999',
            'role' => User::ROLE_WARGA,
            'village_id' => $this->tebasKuala->id,
            'password' => 'password123',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        FloodReport::create([
            'report_code' => 'JS-CSV-1',
            'user_id' => $evilUser->id,
            'village_id' => $this->tebasKuala->id,
            'latitude' => 1.221,
            'longitude' => 109.171,
            'water_level' => 'selutut',
            'description' => '+SUM(A1:A2) genangan tinggi',
            'verifier_note' => '@IMPORTXML("http://evil")',
            'status' => FloodReport::STATUS_TERVERIFIKASI,
        ]);

        FloodReport::create([
            'report_code' => 'JS-CSV-OTHER',
            'user_id' => $this->warga->id,
            'village_id' => $this->pemangkatKota->id,
            'latitude' => 1.171,
            'longitude' => 108.971,
            'water_level' => 'mata_kaki',
            'description' => '-1+1 di Pemangkat',
            'status' => FloodReport::STATUS_MENUNGGU,
        ]);

        // Operator CSV: only own village + formula cells prefixed with single quote
        $desaCsv = $this->actingAs($this->operatorTebas)
            ->get('/desa/rekap/csv')
            ->assertOk()
            ->streamedContent();

        $this->assertStringContainsString('JS-CSV-1', $desaCsv);
        $this->assertStringNotContainsString('JS-CSV-OTHER', $desaCsv);
        $this->assertStringContainsString("'=CMD", $desaCsv);
        $this->assertStringContainsString("'+SUM(A1:A2)", $desaCsv);
        $this->assertStringContainsString("'@IMPORTXML", $desaCsv);

        // BPBD CSV: filtered by status & formula sanitized
        $bpbdCsv = $this->actingAs($this->adminBpbd)
            ->get('/bpbd/rekap/csv?status=' . FloodReport::STATUS_MENUNGGU)
            ->assertOk()
            ->streamedContent();

        $this->assertStringContainsString('JS-CSV-OTHER', $bpbdCsv);
        $this->assertStringNotContainsString('JS-CSV-1', $bpbdCsv);
        $this->assertStringContainsString("'-1+1 di Pemangkat", $bpbdCsv);
    }

    public function test_bpbd_alert_escalation_notifies_active_operators_and_warga(): void
    {
        Notification::fake();

        // Escalate Tebas Kuala to 'siaga' -> notifies active operator & warga in Tebas Kuala
        $this->actingAs($this->adminBpbd)
            ->patch("/bpbd/status-siaga/{$this->tebasKuala->id}", [
                'official_alert_status' => 'siaga',
            ])
            ->assertRedirect();

        Notification::assertSentTo([$this->operatorTebas, $this->warga], VillageAlertEscalatedNotification::class);
    }

    public function test_bpbd_alert_status_change_to_waspada_and_normal_notifies_active_operators_and_warga(): void
    {
        $this->actingAs($this->adminBpbd)
            ->patch("/bpbd/status-siaga/{$this->tebasKuala->id}", [
                'official_alert_status' => 'waspada',
            ])
            ->assertRedirect();

        $this->actingAs($this->adminBpbd)
            ->patch("/bpbd/status-siaga/{$this->tebasKuala->id}", [
                'official_alert_status' => 'normal',
            ])
            ->assertRedirect();

        $opNotifs = $this->operatorTebas->fresh()->notifications()->latest()->get();
        $wargaNotifs = $this->warga->fresh()->notifications()->latest()->get();

        $this->assertTrue($opNotifs->contains(fn ($n) => ($n->data['new_status'] ?? null) === 'waspada'));
        $this->assertTrue($opNotifs->contains(fn ($n) => ($n->data['new_status'] ?? null) === 'normal' && str_contains((string) ($n->data['title'] ?? ''), 'NORMAL')));
        $this->assertTrue($wargaNotifs->contains(fn ($n) => ($n->data['new_status'] ?? null) === 'normal'));
    }

    public function test_in_app_notifications_listing_and_mark_as_read(): void
    {
        $report = FloodReport::create([
            'report_code' => 'JS-NOTIF-1',
            'user_id' => $this->warga->id,
            'village_id' => $this->tebasKuala->id,
            'latitude' => 1.221,
            'longitude' => 109.171,
            'water_level' => 'selutut',
            'description' => 'Laporan untuk uji notifikasi.',
            'status' => FloodReport::STATUS_MENUNGGU,
        ]);

        $this->warga->notify(new FloodReportStatusChangedNotification($report, 'menunggu_verifikasi', 'terverifikasi'));
        $this->warga->notify(new FloodReportStatusChangedNotification($report, 'terverifikasi', 'selesai'));

        $this->assertSame(2, $this->warga->unreadNotifications()->count());

        $firstNotif = $this->warga->notifications()->firstOrFail();

        // Another user cannot mark warga's notification read
        $this->actingAs($this->operatorTebas)
            ->patch("/notifikasi/{$firstNotif->id}/baca")
            ->assertNotFound();

        // Owner views /notifikasi and marks one read, then marks all read
        $this->actingAs($this->warga)->get('/notifikasi')
            ->assertOk()
            ->assertSee('JS-NOTIF-1');

        $this->actingAs($this->warga)
            ->patch("/notifikasi/{$firstNotif->id}/baca")
            ->assertRedirect();
        $this->assertSame(1, $this->warga->fresh()->unreadNotifications()->count());

        $this->actingAs($this->warga)
            ->post('/notifikasi/baca-semua')
            ->assertRedirect();
        $this->assertSame(0, $this->warga->fresh()->unreadNotifications()->count());
    }

    public function test_notifications_work_across_all_three_dashboards_with_sync_database_channel(): void
    {
        config(['queue.default' => 'database']);

        // 1. Warga submits flood report -> database notifications written immediately (even with queue=database)
        // for BOTH Operator Desa and Admin BPBD with role-appropriate URLs.
        $fakeJpg = base64_decode('/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA=');
        $this->actingAs($this->warga)
            ->post('/lapor', [
                'village_id' => $this->tebasKuala->id,
                'latitude' => 1.221,
                'longitude' => 109.171,
                'water_level' => 'selutut',
                'description' => 'Air meluap ke jalan utama RT 03.',
                'photos' => [UploadedFile::fake()->createWithContent('rt03.jpg', $fakeJpg)],
            ])
            ->assertRedirect('/laporan-saya');

        $report = FloodReport::latest('id')->firstOrFail();

        $operatorNotif = $this->operatorTebas->fresh()->unreadNotifications()->first();
        $this->assertNotNull($operatorNotif);
        $this->assertStringContainsString($report->report_code, (string) ($operatorNotif->data['title'] ?? ''));
        $this->assertSame("/desa/verifikasi?report_id={$report->id}", $operatorNotif->data['url'] ?? null);

        $bpbdSubmitNotif = $this->adminBpbd->fresh()->unreadNotifications()->first();
        $this->assertNotNull($bpbdSubmitNotif);
        $this->assertStringContainsString($report->report_code, (string) ($bpbdSubmitNotif->data['title'] ?? ''));
        $this->assertSame("/bpbd/laporan?q={$report->report_code}", $bpbdSubmitNotif->data['url'] ?? null);

        // 2. Operator Desa verifies the report -> Warga and Admin BPBD both receive database notifications immediately.
        $this->actingAs($this->operatorTebas)
            ->patch("/desa/verifikasi/{$report->id}", [
                'status' => FloodReport::STATUS_TERVERIFIKASI,
                'verifier_note' => 'Sudah dicek tim desa.',
            ])
            ->assertRedirect();

        $wargaNotif = $this->warga->fresh()->unreadNotifications()->first();
        $this->assertNotNull($wargaNotif);
        $this->assertSame('/laporan-saya', $wargaNotif->data['url'] ?? null);

        $bpbdVerifyNotif = $this->adminBpbd->fresh()->unreadNotifications()->latest()->first();
        $this->assertNotNull($bpbdVerifyNotif);
        $this->assertSame("/bpbd/laporan?q={$report->report_code}", $bpbdVerifyNotif->data['url'] ?? null);
        $this->assertSame(2, $this->adminBpbd->fresh()->unreadNotifications()->count());

        // 3. Summary API reflects unread count per user, and /notifikasi/{id}/buka marks read & redirects.
        $this->actingAs($this->adminBpbd)
            ->getJson('/api/notifikasi/ringkasan')
            ->assertOk()
            ->assertJson(['unread_count' => 2]);

        // Cross-user open is forbidden/not found
        $this->actingAs($this->warga)
            ->get("/notifikasi/{$bpbdSubmitNotif->id}/buka")
            ->assertNotFound();

        $this->actingAs($this->adminBpbd)
            ->get("/notifikasi/{$bpbdSubmitNotif->id}/buka")
            ->assertRedirect("/bpbd/laporan?q={$report->report_code}");
        $this->assertNotNull($bpbdSubmitNotif->fresh()->read_at);

        $this->actingAs($this->adminBpbd)
            ->getJson('/api/notifikasi/ringkasan')
            ->assertOk()
            ->assertJson(['unread_count' => 1]);

        $this->actingAs($this->warga)
            ->get("/notifikasi/{$wargaNotif->id}/buka")
            ->assertRedirect('/laporan-saya');
        $this->assertSame(0, $this->warga->fresh()->unreadNotifications()->count());

        $this->actingAs($this->operatorTebas)
            ->get("/notifikasi/{$operatorNotif->id}/buka")
            ->assertRedirect("/desa/verifikasi?report_id={$report->id}");
        $this->assertSame(0, $this->operatorTebas->fresh()->unreadNotifications()->count());

        // 4. /profil includes the notification bell link for logged-in users
        $this->actingAs($this->adminBpbd)
            ->get('/profil')
            ->assertOk()
            ->assertSee(route('notifications.index'), false);
    }

    public function test_three_pillar_notifications_bmkg_early_warning_bpbd_broadcast_and_operator_field_action(): void
    {
        // 1. Peringatan Dini BMKG otomatis (>= 101 mm -> SIAGA) dengan deduplikasi 6 jam
        \App\Models\WeatherObservation::create([
            'village_id' => $this->tebasKuala->id,
            'forecast_time' => now()->addHour(),
            'rainfall_mm' => 115.5,
            'temperature_c' => 26.0,
            'humidity_pct' => 94,
            'wind_speed_kmh' => 18.0,
            'weather_condition' => 'Hujan Lebat',
            'fetched_at' => now(),
        ]);

        $bmkg = app(\App\Services\BmkgWeatherService::class);
        $this->assertSame(1, $bmkg->dispatchEarlyWarningNotifications());
        // Dedup mencegah spam ulang untuk desa & level sama dalam 6 jam
        $this->assertSame(0, $bmkg->dispatchEarlyWarningNotifications());

        $this->assertGreaterThanOrEqual(1, $this->adminBpbd->fresh()->unreadNotifications()->count());
        $this->assertGreaterThanOrEqual(1, $this->operatorTebas->fresh()->unreadNotifications()->count());
        $this->assertGreaterThanOrEqual(1, $this->warga->fresh()->unreadNotifications()->count());

        // 2. Admin BPBD membuat notifikasi / siaran manual ke desa tertentu
        $this->actingAs($this->adminBpbd)
            ->post('/bpbd/notifikasi/kirim', [
                'severity' => 'siaga',
                'target_scope' => 'village',
                'village_id' => $this->tebasKuala->id,
                'title' => 'Siaga Evakuasi Dini Tebas Kuala',
                'message' => 'Harap siapkan tas siaga dan pantau akses menuju Posko GOR Batu Makjage.',
                'action_url' => '/posko-evakuasi',
            ])
            ->assertRedirect('/notifikasi');

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'bpbd_broadcast_notification',
            'user_id' => $this->adminBpbd->id,
        ]);
        $this->actingAs($this->warga)
            ->get('/notifikasi?filter=early_warning')
            ->assertOk()
            ->assertSee('Siaga Evakuasi Dini Tebas Kuala');

        // 3. Operator Desa mengirim notifikasi tindakan lapangan untuk laporan warganya (+ eskalasi BPBD)
        $report = FloodReport::create([
            'report_code' => 'JS-ACT-901',
            'user_id' => $this->warga->id,
            'village_id' => $this->tebasKuala->id,
            'latitude' => 1.221,
            'longitude' => 109.171,
            'water_level' => 'sepinggang',
            'description' => 'Air mulai masuk pekarangan rumah.',
            'status' => FloodReport::STATUS_TERVERIFIKASI,
        ]);

        $this->actingAs($this->operatorTebas)
            ->post("/desa/verifikasi/{$report->id}/tindakan", [
                'action_title' => 'Tim Menuju Lokasi',
                'action_note' => 'Perahu lokal dan relawan desa sedang menuju lokasi pelapor.',
                'escalate_bpbd' => '1',
            ])
            ->assertRedirect();

        $this->actingAs($this->warga)
            ->get('/notifikasi?filter=report')
            ->assertOk()
            ->assertSee('Tim Menuju Lokasi');

        $this->actingAs($this->adminBpbd)
            ->get('/notifikasi?filter=report')
            ->assertOk()
            ->assertSee('Eskalasi Tindakan Desa (JS-ACT-901)');

        // RBAC: Operator Desa tidak boleh mengirim notifikasi tindakan untuk laporan desa lain
        $otherReport = FloodReport::create([
            'report_code' => 'JS-ACT-OTHER',
            'user_id' => $this->warga->id,
            'village_id' => $this->pemangkatKota->id,
            'latitude' => 1.171,
            'longitude' => 108.971,
            'water_level' => 'selutut',
            'description' => 'Genangan di Pemangkat.',
            'status' => FloodReport::STATUS_MENUNGGU,
        ]);

        $this->actingAs($this->operatorTebas)
            ->post("/desa/verifikasi/{$otherReport->id}/tindakan", [
                'action_title' => 'Coba Lintas Desa',
                'action_note' => 'Harus ditolak oleh RBAC.',
            ])
            ->assertForbidden();
    }
}
