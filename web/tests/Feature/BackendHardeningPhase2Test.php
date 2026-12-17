<?php

namespace Tests\Feature;

use App\Jobs\SendBpbdBroadcastJob;
use App\Models\AuditLog;
use App\Models\District;
use App\Models\FloodReport;
use App\Models\User;
use App\Models\Village;
use App\Models\WeatherObservation;
use App\Notifications\BmkgEarlyWarningNotification;
use App\Notifications\BpbdBroadcastNotification;
use App\Notifications\FloodReportStatusChangedNotification;
use App\Notifications\FloodReportSubmittedNotification;
use App\Notifications\OperatorFieldActionNotification;
use App\Services\BmkgWeatherService;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Mockery;
use Tests\TestCase;

class BackendHardeningPhase2Test extends TestCase
{
    use RefreshDatabase;

    private District $tebas;

    private District $pemangkat;

    private Village $tebasKuala;

    private Village $pemangkatKota;

    private User $warga;

    private User $operatorTebas;

    private User $adminBpbd;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tebas = District::create([
            'code' => '61.01.02',
            'name' => 'Tebas',
            'capital_name' => 'Tebas',
            'latitude' => 1.222,
            'longitude' => 109.138,
        ]);

        $this->pemangkat = District::create([
            'code' => '61.01.05',
            'name' => 'Pemangkat',
            'capital_name' => 'Pemangkat',
            'latitude' => 1.170,
            'longitude' => 108.970,
        ]);

        $tebasPoly = json_encode([
            'type' => 'Polygon',
            'coordinates' => [[
                [109.150, 1.200],
                [109.190, 1.200],
                [109.190, 1.240],
                [109.150, 1.240],
                [109.150, 1.200],
            ]],
        ]);

        $this->tebasKuala = Village::create([
            'district_id' => $this->tebas->id,
            'code_adm4' => '61.01.02.2001',
            'name' => 'Tebas Kuala',
            'susceptibility_level' => 'tinggi',
            'latitude' => 1.220,
            'longitude' => 109.170,
            'boundary_geojson' => $tebasPoly,
        ]);

        $this->pemangkatKota = Village::create([
            'district_id' => $this->pemangkat->id,
            'code_adm4' => '61.01.05.2001',
            'name' => 'Pemangkat Kota',
            'susceptibility_level' => 'sedang',
            'latitude' => 1.170,
            'longitude' => 108.970,
        ]);

        $this->warga = User::create([
            'name' => 'Warga Phase2',
            'email' => 'warga.p2@test.local',
            'phone' => '081200001001',
            'role' => User::ROLE_WARGA,
            'village_id' => $this->tebasKuala->id,
            'password' => 'password123',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $this->operatorTebas = User::create([
            'name' => 'Operator Phase2',
            'email' => 'op.p2@test.local',
            'phone' => '081200001002',
            'role' => User::ROLE_OPERATOR_DESA,
            'officer_id' => 'OPD-61.01.02.2001',
            'village_id' => $this->tebasKuala->id,
            'password' => 'password123',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $this->adminBpbd = User::create([
            'name' => 'Admin BPBD Phase2',
            'email' => 'bpbd.p2@test.local',
            'phone' => '081200001003',
            'role' => User::ROLE_ADMIN_BPBD,
            'officer_id' => 'PUSDALOPS-6101-202',
            'password' => 'password123',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
    }

    public function test_1_notification_summary_exposes_severity_and_index_counts_match_tabs(): void
    {
        $report = FloodReport::create([
            'report_code' => 'JS-NTF-001',
            'user_id' => $this->warga->id,
            'village_id' => $this->tebasKuala->id,
            'latitude' => 1.221,
            'longitude' => 109.171,
            'water_level' => 'selutut',
            'description' => 'Genangan di jalan poros desa.',
            'status' => FloodReport::STATUS_TERVERIFIKASI,
            'verified_by' => $this->operatorTebas->id,
            'verified_at' => now(),
        ]);

        $this->warga->notify(new BmkgEarlyWarningNotification(
            village: $this->tebasKuala,
            severity: 'awas',
            rainfallMm: 165.0,
            weatherCondition: 'Hujan Disertai Petir',
        ));
        $this->warga->notify(new BpbdBroadcastNotification(
            severity: 'waspada',
            title: 'Siaran Peringatan Waspada',
            message: 'Mohon pantau debit sungai malam ini.',
            senderName: $this->adminBpbd->name,
            targetLabel: 'Desa Tebas Kuala',
            actionUrl: '/',
        ));
        $this->warga->notify(new OperatorFieldActionNotification(
            report: $report,
            actionTitle: 'Buka Jalur Alternatif',
            actionNote: 'Petugas menuju lokasi dengan perahu karet.',
            operatorName: $this->operatorTebas->name,
            escalatedToBpbd: true,
        ));
        $this->warga->notify(new FloodReportStatusChangedNotification(
            report: $report,
            previousStatus: FloodReport::STATUS_MENUNGGU,
            newStatus: FloodReport::STATUS_TERVERIFIKASI,
        ));

        // Tandai 1 notifikasi report sebagai sudah dibaca
        $this->warga->notifications()
            ->where('type', FloodReportStatusChangedNotification::class)
            ->firstOrFail()
            ->markAsRead();

        $this->actingAs($this->warga);

        $summaryRes = $this->getJson(route('notifications.summary'))->assertOk();
        $summaryRes->assertJsonPath('unread_count', 3);

        $levelsByCategory = collect($summaryRes->json('items'))
            ->pluck('level', 'category_label')
            ->all();

        $this->assertSame('awas', $levelsByCategory['Peringatan Dini BMKG'] ?? null);
        $this->assertSame('waspada', $levelsByCategory['Siaran BPBD'] ?? null);
        $this->assertSame('siaga', $levelsByCategory['Tindakan Lapangan'] ?? null);
        $this->assertSame('info', $levelsByCategory['Status Laporan'] ?? null);

        $indexRes = $this->get(route('notifications.index'))->assertOk();
        $counts = $indexRes->viewData('counts');
        $this->assertSame([
            'all' => 4,
            'unread' => 3,
            'early_warning' => 2,
            'report' => 2,
        ], $counts);

        $this->assertCount(3, $this->get(route('notifications.index', ['filter' => 'unread']))->assertOk()->viewData('notifications'));
        $this->assertCount(2, $this->get(route('notifications.index', ['filter' => 'early_warning']))->assertOk()->viewData('notifications'));
        $this->assertCount(2, $this->get(route('notifications.index', ['filter' => 'report']))->assertOk()->viewData('notifications'));
    }

    public function test_2_bmkg_early_warning_skips_beyond_24h_preloads_users_and_deduplicates(): void
    {
        Notification::fake();
        Cache::flush();

        $sambasDalam = Village::create([
            'district_id' => $this->tebas->id,
            'code_adm4' => '61.01.02.2002',
            'name' => 'Tebas Sungai',
            'latitude' => 1.225,
            'longitude' => 109.180,
        ]);

        $wargaPemangkat = User::create([
            'name' => 'Warga Pemangkat',
            'email' => 'warga.pmk@test.local',
            'phone' => '081200001099',
            'role' => User::ROLE_WARGA,
            'village_id' => $this->pemangkatKota->id,
            'password' => 'password123',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $wargaSambasDalam = User::create([
            'name' => 'Warga Tebas Sungai',
            'email' => 'warga.tsg@test.local',
            'phone' => '081200001098',
            'role' => User::ROLE_WARGA,
            'village_id' => $sambasDalam->id,
            'password' => 'password123',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        // Desa Tebas Kuala hanya punya hujan >24 jam ke depan -> harus dilewati
        WeatherObservation::create([
            'village_id' => $this->tebasKuala->id,
            'forecast_time' => now()->addHours(36),
            'weather_condition' => 'Hujan Petir',
            'rainfall_mm' => 170.0,
            'source' => 'BMKG',
            'fetched_at' => now(),
        ]);

        // Dua desa lain punya prakiraan <=24 jam
        WeatherObservation::create([
            'village_id' => $this->pemangkatKota->id,
            'forecast_time' => now()->addHours(6),
            'weather_condition' => 'Hujan Lebat',
            'rainfall_mm' => 120.0,
            'source' => 'BMKG',
            'fetched_at' => now(),
        ]);
        WeatherObservation::create([
            'village_id' => $sambasDalam->id,
            'forecast_time' => now()->addHours(12),
            'weather_condition' => 'Hujan Sedang',
            'rainfall_mm' => 75.0,
            'source' => 'BMKG',
            'fetched_at' => now(),
        ]);

        $service = app(BmkgWeatherService::class);

        DB::enableQueryLog();
        DB::flushQueryLog();
        $firstCount = $service->dispatchEarlyWarningNotifications();
        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $this->assertSame(2, $firstCount);

        $userTableQueries = array_filter(
            $queries,
            static fn (array $q): bool => str_contains($q['query'], 'from "users"') || str_contains($q['query'], 'from users')
        );
        // 1 query admin_bpbd + 1 query preload localUsersByVillage (tidak ada N+1 di loop desa)
        $this->assertLessThanOrEqual(2, count($userTableQueries));

        Notification::assertSentTo($wargaPemangkat, BmkgEarlyWarningNotification::class, fn ($n) => $n->severity === 'siaga');
        Notification::assertSentTo($wargaSambasDalam, BmkgEarlyWarningNotification::class, fn ($n) => $n->severity === 'waspada');
        Notification::assertSentTo($this->adminBpbd, BmkgEarlyWarningNotification::class, 2);
        Notification::assertNotSentTo($this->warga, BmkgEarlyWarningNotification::class);
        Notification::assertNotSentTo($this->operatorTebas, BmkgEarlyWarningNotification::class);

        // Pemanggilan kedua dalam jendela dedup 6 jam tidak mengirim ulang
        $secondCount = $service->dispatchEarlyWarningNotifications();
        $this->assertSame(0, $secondCount);
        Notification::assertSentTo($this->adminBpbd, BmkgEarlyWarningNotification::class, 2);
    }

    public function test_3_citizen_report_cleans_orphan_photos_uses_proper_error_keys_supports_multiphoto_and_scopes_destroy_cleanup(): void
    {
        Queue::fake();
        config()->set('filesystems.reports_disk', 'local');

        // A. Exception saat DB::transaction pada store() membersihkan semua foto baru (tanpa orphan)
        Storage::fake('local');
        FloodReport::creating(static function (): void {
            throw new \RuntimeException('Simulated DB store failure');
        });
        try {
            $this->actingAs($this->warga)
                ->post(route('warga.lapor.store'), [
                    'village_id' => $this->tebasKuala->id,
                    'latitude' => 1.221,
                    'longitude' => 109.171,
                    'water_level' => 'selutut',
                    'description' => 'Laporan gagal DB harus hapus foto orphan.',
                    'photos' => [
                        UploadedFile::fake()->image('foto1.jpg', 120, 120),
                        UploadedFile::fake()->image('foto2.jpg', 120, 120),
                    ],
                ])
                ->assertStatus(500);
        } finally {
            FloodReport::flushEventListeners();
        }

        $this->assertSame([], Storage::disk('local')->allFiles('reports'));
        $this->assertSame(0, FloodReport::count());

        // B. Upload multi-foto berhasil & dapat ditampilkan per index via /foto-laporan/{report}
        Storage::fake('local');
        $this->actingAs($this->warga)
            ->post(route('warga.lapor.store'), [
                'village_id' => $this->tebasKuala->id,
                'latitude' => 1.221,
                'longitude' => 109.171,
                'water_level' => 'sepinggang',
                'description' => 'Dua foto bukti genangan di depan rumah.',
                'photos' => [
                    UploadedFile::fake()->image('depan.jpg', 120, 120),
                    UploadedFile::fake()->image('samping.jpg', 120, 120),
                ],
            ])
            ->assertRedirect(route('warga.laporan-saya'));

        $report = FloodReport::firstOrFail();
        $savedPaths = $report->photoPaths();
        $this->assertCount(2, $savedPaths);
        $this->assertSame($savedPaths[0], $report->photo_path);
        Storage::disk('local')->assertExists($savedPaths[0]);
        Storage::disk('local')->assertExists($savedPaths[1]);

        $this->get(route('reports.photo', $report))->assertOk();
        $this->get(route('reports.photo', [$report, 'index' => 1]))->assertOk();
        $this->get(route('reports.photo', [$report, 'index' => 2]))->assertNotFound();

        // C. Exception saat DB::transaction pada update() membersihkan foto baru saja & menjaga foto lama
        $report->update(['status' => FloodReport::STATUS_PERBAIKAN]);
        FloodReport::updating(static function (): void {
            throw new \RuntimeException('Simulated DB update failure');
        });
        try {
            $this->actingAs($this->warga)
                ->patch(route('warga.laporan.update', $report), [
                    'village_id' => $this->tebasKuala->id,
                    'latitude' => 1.222,
                    'longitude' => 109.172,
                    'water_level' => 'sepinggang',
                    'description' => 'Revisi gagal DB harus hapus foto baru namun jaga foto lama.',
                    'keep_photos_submitted' => 1,
                    'keep_photos' => [$savedPaths[0]],
                    'photos' => [
                        UploadedFile::fake()->image('revisi-baru.jpg', 120, 120),
                    ],
                ])
                ->assertStatus(500);
        } finally {
            FloodReport::flushEventListeners();
        }

        $this->assertCount(2, Storage::disk('local')->allFiles('reports'));
        Storage::disk('local')->assertExists($savedPaths[0]);
        Storage::disk('local')->assertExists($savedPaths[1]);

        // D. Scoped notification cleanup saat destroy() hanya menghapus 3 tipe notifikasi laporan
        $report->update(['status' => FloodReport::STATUS_MENUNGGU]);
        $code = $report->report_code;

        $insertNotif = function (string $type, string $reportCode): string {
            $id = (string) Str::uuid();
            DB::table('notifications')->insert([
                'id' => $id,
                'type' => $type,
                'notifiable_type' => User::class,
                'notifiable_id' => $this->operatorTebas->id,
                'data' => json_encode(['report_code' => $reportCode, 'title' => "Notif {$reportCode}"]),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return $id;
        };

        $subId = $insertNotif(FloodReportSubmittedNotification::class, $code);
        $chgId = $insertNotif(FloodReportStatusChangedNotification::class, $code);
        $actId = $insertNotif(OperatorFieldActionNotification::class, $code);
        $broadcastId = $insertNotif(BpbdBroadcastNotification::class, $code);
        $otherReportId = $insertNotif(FloodReportSubmittedNotification::class, 'JS-OTHER-999');

        $this->actingAs($this->warga)
            ->delete(route('warga.laporan.destroy', $report))
            ->assertRedirect(route('warga.laporan-saya'));

        $this->assertDatabaseMissing('flood_reports', ['id' => $report->id]);
        $this->assertDatabaseMissing('notifications', ['id' => $subId]);
        $this->assertDatabaseMissing('notifications', ['id' => $chgId]);
        $this->assertDatabaseMissing('notifications', ['id' => $actId]);
        $this->assertDatabaseHas('notifications', ['id' => $broadcastId]);
        $this->assertDatabaseHas('notifications', ['id' => $otherReportId]);
        Storage::disk('local')->assertMissing($savedPaths[0]);
        Storage::disk('local')->assertMissing($savedPaths[1]);
    }

    public function test_3b_citizen_report_dynamic_error_keys_and_partial_photo_cleanup(): void
    {
        Queue::fake();
        config()->set('filesystems.reports_disk', 'local');

        $report = FloodReport::create([
            'report_code' => 'JS-REV-KEY',
            'user_id' => $this->warga->id,
            'village_id' => $this->tebasKuala->id,
            'latitude' => 1.221,
            'longitude' => 109.171,
            'water_level' => 'selutut',
            'description' => 'Laporan awal untuk uji key error saat revisi.',
            'photo_path' => 'reports/initial.jpg',
            'ai_extracted_json' => ['photo_paths' => ['reports/initial.jpg']],
            'status' => FloodReport::STATUS_PERBAIKAN,
        ]);

        // Foto ke-1 berhasil disimpan, foto ke-2 gagal put() -> foto ke-1 wajib dihapus + error di key `photos`
        $failingDisk = Mockery::mock(FilesystemAdapter::class);
        $failingDisk->shouldReceive('put')->once()->andReturn(true);
        $failingDisk->shouldReceive('put')->andReturn(false);
        $failingDisk->shouldReceive('exists')->once()->andReturn(true);
        $failingDisk->shouldReceive('delete')->once()->andReturn(true);
        Storage::shouldReceive('disk')->with('local')->andReturn($failingDisk);

        $this->actingAs($this->warga)
            ->post(route('warga.lapor.store'), [
                'village_id' => $this->tebasKuala->id,
                'latitude' => 1.221,
                'longitude' => 109.171,
                'water_level' => 'selutut',
                'description' => 'Uji key error photos & cleanup foto ke-1 saat foto ke-2 gagal.',
                'photos' => [
                    UploadedFile::fake()->image('err-multi-1.jpg', 100, 100),
                    UploadedFile::fake()->image('err-multi-2.jpg', 100, 100),
                ],
            ])
            ->assertSessionHasErrors('photos');

        // Input tunggal legacy `photo` -> error di key `photo`
        $this->actingAs($this->warga)
            ->post(route('warga.lapor.store'), [
                'village_id' => $this->tebasKuala->id,
                'latitude' => 1.221,
                'longitude' => 109.171,
                'water_level' => 'selutut',
                'description' => 'Uji key error photo legacy saat storage gagal.',
                'photo' => UploadedFile::fake()->image('err-single.jpg', 100, 100),
            ])
            ->assertSessionHasErrors('photo');

        // Update via `photos[]` -> error di key `photos`; via `photo` -> error di key `photo`
        $this->actingAs($this->warga)
            ->patch(route('warga.laporan.update', $report), [
                'village_id' => $this->tebasKuala->id,
                'latitude' => 1.221,
                'longitude' => 109.171,
                'water_level' => 'selutut',
                'description' => 'Uji key error photos saat revisi storage gagal.',
                'keep_photos_submitted' => 1,
                'keep_photos' => ['reports/initial.jpg'],
                'photos' => [UploadedFile::fake()->image('err-upd-multi.jpg', 100, 100)],
            ])
            ->assertSessionHasErrors('photos');

        $this->actingAs($this->warga)
            ->patch(route('warga.laporan.update', $report), [
                'village_id' => $this->tebasKuala->id,
                'latitude' => 1.221,
                'longitude' => 109.171,
                'water_level' => 'selutut',
                'description' => 'Uji key error photo legacy saat revisi storage gagal.',
                'photo' => UploadedFile::fake()->image('err-upd-single.jpg', 100, 100),
            ])
            ->assertSessionHasErrors('photo');
    }

    public function test_4_bpbd_broadcast_sync_and_queued_job_execution(): void
    {
        // A. Jalur sinkron (<= 50 akun aktif)
        Queue::fake();

        $this->actingAs($this->adminBpbd)
            ->post(route('bpbd.notifikasi.broadcast'), [
                'severity' => 'waspada',
                'target_scope' => 'all',
                'title' => 'Siaga Debit Naik',
                'message' => 'Harap warga bersiap menghadapi potensi pasang tinggi.',
                'action_url' => '/posko-evakuasi',
            ])
            ->assertRedirect(route('notifications.index'));

        Queue::assertNotPushed(SendBpbdBroadcastJob::class);
        $this->assertSame(1, $this->warga->notifications()->where('type', BpbdBroadcastNotification::class)->count());
        $this->assertSame(1, $this->operatorTebas->notifications()->where('type', BpbdBroadcastNotification::class)->count());

        $syncLog = AuditLog::where('action', 'bpbd_broadcast_notification')->latest('id')->firstOrFail();
        $this->assertFalse((bool) ($syncLog->meta_json['queued'] ?? true));
        $this->assertSame(3, (int) ($syncLog->meta_json['recipients_count'] ?? 0));

        // B. Jalur queue (> 50 akun aktif) + verifikasi eksekusi SendBpbdBroadcastJob::handle()
        $bulkWargaTebas = [];
        for ($i = 1; $i <= 50; $i++) {
            $bulkWargaTebas[] = User::create([
                'name' => "Warga Bulk {$i}",
                'email' => "bulk.warga{$i}@test.local",
                'phone' => sprintf('08128888%04d', $i),
                'role' => User::ROLE_WARGA,
                'village_id' => $this->tebasKuala->id,
                'password' => 'password123',
                'is_active' => true,
                'email_verified_at' => now(),
            ]);
        }

        $wargaPemangkat = User::create([
            'name' => 'Warga Pemangkat Luar Scope',
            'email' => 'warga.pmk.out@test.local',
            'phone' => '081299990001',
            'role' => User::ROLE_WARGA,
            'village_id' => $this->pemangkatKota->id,
            'password' => 'password123',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        Queue::fake();

        $this->actingAs($this->adminBpbd)
            ->post(route('bpbd.notifikasi.broadcast'), [
                'severity' => 'awas',
                'target_scope' => 'district',
                'district_id' => $this->tebas->id,
                'title' => 'Siaran Darurat Kecamatan Tebas',
                'message' => 'Evakuasi segera warga terdampak di Kecamatan Tebas.',
                'action_url' => '/',
            ])
            ->assertRedirect(route('notifications.index'));

        Queue::assertPushed(SendBpbdBroadcastJob::class, function (SendBpbdBroadcastJob $job): bool {
            return $job->severity === 'awas'
                && $job->targetScope === 'district'
                && $job->districtId === $this->tebas->id
                && $job->villageId === null
                && $job->title === 'Siaran Darurat Kecamatan Tebas';
        });

        $queuedLog = AuditLog::where('action', 'bpbd_broadcast_notification')->latest('id')->firstOrFail();
        $this->assertTrue((bool) ($queuedLog->meta_json['queued'] ?? false));
        $this->assertSame(53, (int) ($queuedLog->meta_json['recipients_count'] ?? 0));

        // Eksekusi job langsung dan pastikan hanya user Kecamatan Tebas + Admin BPBD yang menerima
        $job = new SendBpbdBroadcastJob(
            severity: 'awas',
            title: 'Siaran Darurat Kecamatan Tebas',
            message: 'Evakuasi segera warga terdampak di Kecamatan Tebas.',
            senderName: $this->adminBpbd->name,
            targetLabel: 'Kec. Tebas',
            actionUrl: '/',
            targetScope: 'district',
            districtId: $this->tebas->id,
            villageId: null,
        );
        $job->handle();

        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $bulkWargaTebas[49]->id,
            'type' => BpbdBroadcastNotification::class,
        ]);
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $this->adminBpbd->id,
            'type' => BpbdBroadcastNotification::class,
        ]);
        $this->assertDatabaseMissing('notifications', [
            'notifiable_id' => $wargaPemangkat->id,
            'type' => BpbdBroadcastNotification::class,
        ]);
    }

    public function test_5_auto_resolve_command_marks_stale_reports_selesai_and_flushes_public_map_cache(): void
    {
        Cache::flush();

        $staleReport = FloodReport::create([
            'report_code' => 'JS-OLD-73H',
            'user_id' => $this->warga->id,
            'village_id' => $this->tebasKuala->id,
            'latitude' => 1.221,
            'longitude' => 109.171,
            'water_level' => 'selutut',
            'description' => 'Laporan lama lebih dari 72 jam.',
            'status' => FloodReport::STATUS_TERVERIFIKASI,
            'verified_by' => $this->operatorTebas->id,
            'verified_at' => now()->subHours(75),
        ]);
        // Query builder update timestamps agar tidak tertutup auto-timestamp Eloquent
        DB::table('flood_reports')->where('id', $staleReport->id)->update([
            'updated_at' => now()->subHours(73),
        ]);
        // Pastikan di-test agar stale masih terlihat atau flush lewat 72h?
        // activeOnMap memfilter updated_at >= now()-72h; buat laporan fresh yang masih aktif agar cache hit lalu kita cek cache version naik & report stale status selesai
        $freshReport = FloodReport::create([
            'report_code' => 'JS-FRESH-2H',
            'user_id' => $this->warga->id,
            'village_id' => $this->tebasKuala->id,
            'latitude' => 1.222,
            'longitude' => 109.172,
            'water_level' => 'mata_kaki',
            'description' => 'Laporan baru 2 jam lalu.',
            'status' => FloodReport::STATUS_TERVERIFIKASI,
            'verified_by' => $this->operatorTebas->id,
            'verified_at' => now()->subHours(2),
        ]);

        // Hangatkan cache public map
        $this->getJson(route('public.map-data'))
            ->assertOk()
            ->assertJsonCount(1, 'verified_reports');
        $verBefore = (int) Cache::get('public_map_cache_ver', 1);

        // Sisipkan data laporan baru langsung via DB (bypass controller) untuk membuktikan cache ter-flush oleh command
        FloodReport::create([
            'report_code' => 'JS-BYPASS-1H',
            'user_id' => $this->warga->id,
            'village_id' => $this->tebasKuala->id,
            'latitude' => 1.223,
            'longitude' => 109.173,
            'water_level' => 'selutut',
            'description' => 'Laporan bypass cache sebelum auto-resolve.',
            'status' => FloodReport::STATUS_TERVERIFIKASI,
            'verified_by' => $this->operatorTebas->id,
            'verified_at' => now()->subHour(),
        ]);

        $this->artisan('jagesambas:auto-resolve-reports')->assertSuccessful();

        $staleFresh = $staleReport->fresh();
        $this->assertSame(FloodReport::STATUS_SELESAI, $staleFresh->status);
        $this->assertNotNull($staleFresh->resolved_at);
        $this->assertSame(FloodReport::STATUS_TERVERIFIKASI, $freshReport->fresh()->status);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'auto_resolve_report',
            'target_type' => 'FloodReport',
            'target_id' => $staleReport->id,
        ]);

        $verAfter = (int) Cache::get('public_map_cache_ver', 1);
        $this->assertGreaterThan($verBefore, $verAfter);

        $this->getJson(route('public.map-data'))
            ->assertOk()
            ->assertJsonCount(2, 'verified_reports');
    }

    public function test_6_health_endpoint_returns_expected_json_and_zero_secrets_or_pii(): void
    {
        WeatherObservation::create([
            'village_id' => $this->tebasKuala->id,
            'forecast_time' => now(),
            'weather_condition' => 'Berawan',
            'rainfall_mm' => 0.0,
            'source' => 'BMKG',
            'fetched_at' => now()->subMinutes(15),
        ]);

        $okRes = $this->getJson(route('api.health'))->assertOk();
        $okRes->assertJsonStructure([
            'status',
            'timestamp',
            'checks' => [
                'database',
                'cache',
                'failed_jobs',
                'bmkg_last_fetched_at',
                'bmkg_stale',
            ],
        ]);
        $okRes->assertJsonPath('status', 'ok');
        $okRes->assertJsonPath('checks.database', true);
        $okRes->assertJsonPath('checks.cache', true);
        $okRes->assertJsonPath('checks.failed_jobs', 0);
        $okRes->assertJsonPath('checks.bmkg_stale', false);

        $rawBody = (string) $okRes->getContent();
        foreach (['password', 'APP_KEY', 'DB_PASSWORD', $this->warga->email, $this->adminBpbd->email, 'Stack trace', 'vendor/'] as $forbidden) {
            $this->assertStringNotContainsStringIgnoringCase($forbidden, $rawBody);
        }

        // Saat BMKG basi (>3 jam) atau ada failed_jobs -> HTTP 200 dengan status 'degraded'
        DB::table('weather_observations')->update(['fetched_at' => now()->subHours(5)]);
        $degradedRes = $this->getJson(route('api.health'))->assertOk();
        $degradedRes->assertJsonPath('status', 'degraded');
        $degradedRes->assertJsonPath('checks.bmkg_stale', true);
    }

    public function test_7_prune_operational_data_command_respects_retention_and_keeps_unread_or_recent(): void
    {
        $oldReadId = (string) Str::uuid();
        $recentReadId = (string) Str::uuid();
        $oldUnreadId = (string) Str::uuid();

        DB::table('notifications')->insert([
            [
                'id' => $oldReadId,
                'type' => BpbdBroadcastNotification::class,
                'notifiable_type' => User::class,
                'notifiable_id' => $this->warga->id,
                'data' => json_encode(['title' => 'Old Read']),
                'read_at' => now()->subDays(91),
                'created_at' => now()->subDays(95),
                'updated_at' => now()->subDays(91),
            ],
            [
                'id' => $recentReadId,
                'type' => BpbdBroadcastNotification::class,
                'notifiable_type' => User::class,
                'notifiable_id' => $this->warga->id,
                'data' => json_encode(['title' => 'Recent Read']),
                'read_at' => now()->subDays(10),
                'created_at' => now()->subDays(12),
                'updated_at' => now()->subDays(10),
            ],
            [
                'id' => $oldUnreadId,
                'type' => BpbdBroadcastNotification::class,
                'notifiable_type' => User::class,
                'notifiable_id' => $this->warga->id,
                'data' => json_encode(['title' => 'Old Unread']),
                'read_at' => null,
                'created_at' => now()->subDays(120),
                'updated_at' => now()->subDays(120),
            ],
        ]);

        $this->assertTrue(Schema::hasTable('failed_jobs'));
        $oldFailedId = DB::table('failed_jobs')->insertGetId([
            'uuid' => (string) Str::uuid(),
            'connection' => 'database',
            'queue' => 'default',
            'payload' => '{}',
            'exception' => 'OldException',
            'failed_at' => now()->subDays(31),
        ]);
        $recentFailedId = DB::table('failed_jobs')->insertGetId([
            'uuid' => (string) Str::uuid(),
            'connection' => 'database',
            'queue' => 'default',
            'payload' => '{}',
            'exception' => 'RecentException',
            'failed_at' => now()->subDays(5),
        ]);

        $oldWeather = WeatherObservation::create([
            'village_id' => $this->tebasKuala->id,
            'forecast_time' => now()->subDays(15),
            'weather_condition' => 'Cerah',
            'rainfall_mm' => 0.0,
            'source' => 'BMKG',
            'fetched_at' => now()->subDays(15),
        ]);
        $recentWeather = WeatherObservation::create([
            'village_id' => $this->tebasKuala->id,
            'forecast_time' => now()->subDays(2),
            'weather_condition' => 'Berawan',
            'rainfall_mm' => 1.0,
            'source' => 'BMKG',
            'fetched_at' => now()->subDays(2),
        ]);

        $this->artisan('jagesambas:prune-data')->assertSuccessful();

        $this->assertDatabaseMissing('notifications', ['id' => $oldReadId]);
        $this->assertDatabaseHas('notifications', ['id' => $recentReadId]);
        $this->assertDatabaseHas('notifications', ['id' => $oldUnreadId]);

        $this->assertDatabaseMissing('failed_jobs', ['id' => $oldFailedId]);
        $this->assertDatabaseHas('failed_jobs', ['id' => $recentFailedId]);

        $this->assertDatabaseMissing('weather_observations', ['id' => $oldWeather->id]);
        $this->assertDatabaseHas('weather_observations', ['id' => $recentWeather->id]);
    }

    public function test_8_new_rate_limiters_return_429_when_exceeded(): void
    {
        // 1. csrf-refresh: 30/menit per IP
        $csrfServer = ['REMOTE_ADDR' => '198.51.100.77'];
        for ($i = 0; $i < 30; $i++) {
            $this->withServerVariables($csrfServer)->getJson(route('csrf.refresh'))->assertOk();
        }
        $this->withServerVariables($csrfServer)->getJson(route('csrf.refresh'))->assertStatus(429);

        // 2. auth-api: 60/menit per user
        $this->actingAs($this->warga);
        for ($i = 0; $i < 60; $i++) {
            $this->getJson(route('notifications.summary'))->assertOk();
        }
        $this->getJson(route('notifications.summary'))->assertStatus(429);

        // 3. officer-action: 30/menit per user
        $report = FloodReport::create([
            'report_code' => 'JS-RL-001',
            'user_id' => $this->warga->id,
            'village_id' => $this->tebasKuala->id,
            'latitude' => 1.221,
            'longitude' => 109.171,
            'water_level' => 'selutut',
            'description' => 'Laporan uji rate limit tindakan petugas.',
            'status' => FloodReport::STATUS_MENUNGGU,
        ]);
        $this->actingAs($this->operatorTebas);
        for ($i = 0; $i < 30; $i++) {
            $this->post(route('desa.verifikasi.action-notify', $report), [
                'action_title' => 'Pantauan Lapangan',
                'action_note' => 'Petugas melakukan pemantauan tinggi air.',
            ])->assertRedirect();
        }
        $this->post(route('desa.verifikasi.action-notify', $report), [
            'action_title' => 'Pantauan Lapangan',
            'action_note' => 'Petugas melakukan pemantauan tinggi air.',
        ])->assertStatus(429);

        // 4. photo-view: 120/menit per user/IP
        Storage::fake('local');
        config()->set('filesystems.reports_disk', 'local');
        Storage::disk('local')->put('reports/rl-photo.jpg', 'fake-image-bytes');
        $verifiedReport = FloodReport::create([
            'report_code' => 'JS-RL-PHOTO',
            'user_id' => $this->warga->id,
            'village_id' => $this->tebasKuala->id,
            'latitude' => 1.221,
            'longitude' => 109.171,
            'water_level' => 'selutut',
            'description' => 'Laporan terverifikasi uji rate limit foto.',
            'photo_path' => 'reports/rl-photo.jpg',
            'status' => FloodReport::STATUS_TERVERIFIKASI,
            'verified_by' => $this->operatorTebas->id,
            'verified_at' => now(),
        ]);

        $photoServer = ['REMOTE_ADDR' => '198.51.100.88'];
        auth()->logout();
        for ($i = 0; $i < 120; $i++) {
            $this->withServerVariables($photoServer)
                ->get(route('reports.photo', $verifiedReport))
                ->assertOk();
        }
        $this->withServerVariables($photoServer)
            ->get(route('reports.photo', $verifiedReport))
            ->assertStatus(429);
    }

    public function test_9_operator_action_notify_requires_terverifikasi_status_and_delivers_with_escalation(): void
    {
        $this->actingAs($this->operatorTebas);

        foreach ([FloodReport::STATUS_MENUNGGU, FloodReport::STATUS_SELESAI, FloodReport::STATUS_DITOLAK] as $blockedStatus) {
            $blockedReport = FloodReport::create([
                'report_code' => 'JS-BLK-' . strtoupper(substr($blockedStatus, 0, 4)) . '-' . Str::random(3),
                'user_id' => $this->warga->id,
                'village_id' => $this->tebasKuala->id,
                'latitude' => 1.221,
                'longitude' => 109.171,
                'water_level' => 'selutut',
                'description' => "Laporan status {$blockedStatus} tidak boleh kirim tindakan.",
                'status' => $blockedStatus,
            ]);

            $this->post(route('desa.verifikasi.action-notify', $blockedReport), [
                'action_title' => 'Tim Menuju Lokasi',
                'action_note' => 'Relawan berangkat menuju titik banjir.',
                'escalate_bpbd' => 1,
            ])->assertRedirect()->assertSessionHasErrors('action_notify');
        }

        $this->assertDatabaseCount('notifications', 0);
        $this->assertDatabaseMissing('audit_logs', [
            'action' => 'operator_action_notification',
        ]);

        $verifiedReport = FloodReport::create([
            'report_code' => 'JS-ACT-OK1',
            'user_id' => $this->warga->id,
            'village_id' => $this->tebasKuala->id,
            'latitude' => 1.222,
            'longitude' => 109.172,
            'water_level' => 'sepinggang',
            'description' => 'Laporan terverifikasi siap dikirim notifikasi tindakan.',
            'status' => FloodReport::STATUS_TERVERIFIKASI,
            'verified_by' => $this->operatorTebas->id,
            'verified_at' => now(),
        ]);

        $this->post(route('desa.verifikasi.action-notify', $verifiedReport), [
            'action_title' => 'Logistik & Perahu Dikerahkan',
            'action_note' => 'Perahu karet dan logistik sedang menuju lokasi terdampak.',
            'escalate_bpbd' => 1,
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $this->warga->id,
            'type' => OperatorFieldActionNotification::class,
        ]);
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $this->adminBpbd->id,
            'type' => OperatorFieldActionNotification::class,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'operator_action_notification',
            'target_type' => 'FloodReport',
            'target_id' => $verifiedReport->id,
        ]);

        // Menyimpan verifikasi menjadi Terverifikasi otomatis memberi session flash agar panel tindakan langsung terbuka
        $pendingReport = FloodReport::create([
            'report_code' => 'JS-AUTO-OPEN1',
            'user_id' => $this->warga->id,
            'village_id' => $this->tebasKuala->id,
            'latitude' => 1.223,
            'longitude' => 109.173,
            'water_level' => 'selutut',
            'description' => 'Laporan baru diverifikasi.',
            'status' => FloodReport::STATUS_MENUNGGU,
        ]);

        $this->patch(route('desa.verifikasi.update', $pendingReport), [
            'status' => FloodReport::STATUS_TERVERIFIKASI,
            'verifier_note' => 'Terverifikasi di lapangan.',
        ])
            ->assertRedirect(route('desa.verifikasi'))
            ->assertSessionHas('open_action_report_id', $pendingReport->id);

        // Menyimpan status Selesai tidak memicu auto-open panel tindakan
        $this->patch(route('desa.verifikasi.update', $pendingReport), [
            'status' => FloodReport::STATUS_SELESAI,
            'verifier_note' => 'Air sudah surut.',
        ])
            ->assertRedirect(route('desa.verifikasi'))
            ->assertSessionMissing('open_action_report_id');
    }
}
