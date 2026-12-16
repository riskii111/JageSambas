<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\PushSubscription;
use App\Models\User;
use App\Models\Village;
use App\Notifications\LstmFloodWarningNotification;
use App\Services\LstmFloodForecastService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PaketOneHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_villages_seed_moved_out_of_public_data_and_intact_in_database_seeders(): void
    {
        $this->assertFileDoesNotExist(public_path('data/villages_seed.json'));

        $seederDataPath = database_path('seeders/data/villages_seed.json');
        $this->assertFileExists($seederDataPath);

        $decoded = json_decode((string) file_get_contents($seederDataPath), true);
        $this->assertIsArray($decoded);
        $this->assertCount(193, $decoded);
    }

    public function test_village_geojson_is_compressed_under_1mb_with_valid_193_features(): void
    {
        $geojsonPath = public_path('data/batas_desa_kerawanan_sambas.geojson');
        $this->assertFileExists($geojsonPath);
        $this->assertLessThan(1_000_000, filesize($geojsonPath));

        $decoded = json_decode((string) file_get_contents($geojsonPath), true);
        $this->assertIsArray($decoded);
        $this->assertSame('FeatureCollection', $decoded['type'] ?? null);
        $this->assertCount(193, $decoded['features'] ?? []);

        foreach ($decoded['features'] as $feature) {
            $geom = $feature['geometry'] ?? [];
            $this->assertContains($geom['type'] ?? '', ['Polygon', 'MultiPolygon']);
            $this->assertNotEmpty($geom['coordinates'] ?? []);
        }
    }

    public function test_lstm_v11_model_is_loaded_with_19_inputs_and_passes_parity(): void
    {
        /** @var LstmFloodForecastService $svc */
        $svc = app(LstmFloodForecastService::class);
        $model = $svc->loadModel();

        $this->assertIsArray($model);
        $this->assertStringContainsString('v1.1', (string) ($model['model_info']['version'] ?? ''));
        $this->assertSame(19, (int) ($model['weights']['input_dim'] ?? 0));

        $vectors = (array) ($model['parity_test_vectors'] ?? []);
        $this->assertNotEmpty($vectors);

        foreach ($vectors as $pv) {
            $result = $svc->predictFromDailyWindow(
                $pv['window_days'],
                $pv['future_tides_m'],
                $model,
                [
                    'seed_api_085' => $pv['seed_api_085'] ?? 0.0,
                    'seed_prior_rain_mm' => $pv['seed_prior_rain_mm'] ?? [],
                    'seed_subah_api_085' => $pv['seed_subah_api_085'] ?? 0.0,
                    'seed_sajingan_api_085' => $pv['seed_sajingan_api_085'] ?? 0.0,
                    'seed_prev_discharges' => $pv['seed_prev_discharges'] ?? null,
                ]
            );

            foreach ([0, 1, 2] as $hIdx) {
                foreach (LstmFloodForecastService::TARGET_STATIONS as $sid) {
                    $exp = (float) $pv['expected_horizons'][$hIdx]['stations'][$sid]['predicted_m3s'];
                    $act = (float) $result['horizons'][$hIdx]['stations'][$sid]['predicted_m3s'];
                    $this->assertLessThan(1.0e-2, abs($exp - $act));
                }
            }
        }
    }

    public function test_web_push_subscribe_and_unsubscribe_enforce_auth_validation_upsert_and_isolation(): void
    {
        $payload = [
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/example-token-12345',
            'keys' => [
                'p256dh' => 'BNcRdreALRFXTkOOUHK1EtK2wtaz5Ry4YfYCA_0QTpQtUbVlUls0VJXg7A8u-Ts1XbjhazAkj7I99e8QcYP7DkM',
                'auth' => 'tBHItJI5svbpez7KI4CCXg',
            ],
            'content_encoding' => 'aes128gcm',
        ];

        $this->postJson(route('notifications.push.subscribe'), $payload)
            ->assertStatus(401);

        $this->deleteJson(route('notifications.push.unsubscribe'), ['endpoint' => $payload['endpoint']])
            ->assertStatus(401);

        $userA = User::factory()->create(['role' => User::ROLE_WARGA, 'is_active' => true]);
        $userB = User::factory()->create(['role' => User::ROLE_WARGA, 'is_active' => true]);

        // Validasi payload ditolak bila keys tidak lengkap
        $this->actingAs($userA)
            ->postJson(route('notifications.push.subscribe'), ['endpoint' => 'not-a-url'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['endpoint', 'keys']);

        // Subscribe pertama
        $this->actingAs($userA)
            ->postJson(route('notifications.push.subscribe'), $payload)
            ->assertOk()
            ->assertJson(['ok' => true, 'subscribed' => true]);

        $this->assertDatabaseCount('push_subscriptions', 1);

        // Re-subscribe endpoint sama melakukan upsert tanpa duplikasi
        $updatedPayload = $payload;
        $updatedPayload['keys']['auth'] = 'updatedAuthSecretKeyValue123';
        $this->actingAs($userA)
            ->postJson(route('notifications.push.subscribe'), $updatedPayload)
            ->assertOk();

        $this->assertDatabaseCount('push_subscriptions', 1);
        $this->assertDatabaseHas('push_subscriptions', [
            'user_id' => $userA->id,
            'endpoint_hash' => hash('sha256', $payload['endpoint']),
            'auth_token' => 'updatedAuthSecretKeyValue123',
        ]);

        // User lain tidak dapat menghapus subscription milik userA
        $this->actingAs($userB)
            ->deleteJson(route('notifications.push.unsubscribe'), ['endpoint' => $payload['endpoint']])
            ->assertOk()
            ->assertJson(['ok' => true, 'deleted' => 0]);

        $this->assertDatabaseCount('push_subscriptions', 1);

        // Pemilik subscription dapat unsubscribe
        $this->actingAs($userA)
            ->deleteJson(route('notifications.push.unsubscribe'), ['endpoint' => $payload['endpoint']])
            ->assertOk()
            ->assertJson(['ok' => true, 'subscribed' => false, 'deleted' => 1]);

        $this->assertDatabaseCount('push_subscriptions', 0);
    }

    public function test_lstm_escalation_dispatches_hybrid_notifications_with_cooldown_and_severity_gate(): void
    {
        Notification::fake();
        Cache::flush();
        config(['services.webpush.vapid_public_key' => '', 'services.webpush.vapid_private_key' => '']);

        $tebasDist = District::create(['code' => '61.01.02', 'name' => 'Tebas', 'das_zone' => 'Hilir DAS Sambas']);
        $selakauDist = District::create(['code' => '61.01.07', 'name' => 'Selakau', 'das_zone' => 'DAS Selakau']);

        $tebasVillage = Village::create([
            'district_id' => $tebasDist->id,
            'code_adm4' => '61.01.02.2001',
            'name' => 'Tebas Kuala',
            'susceptibility_level' => 'tinggi',
            'susceptibility_score' => 0.85,
            'latitude' => 1.227,
            'longitude' => 109.142,
        ]);
        $selakauVillage = Village::create([
            'district_id' => $selakauDist->id,
            'code_adm4' => '61.01.07.2001',
            'name' => 'Sungai Nyirih',
            'susceptibility_level' => 'sedang',
            'susceptibility_score' => 0.55,
            'latitude' => 1.071,
            'longitude' => 108.972,
        ]);

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN_BPBD, 'is_active' => true]);
        $opTebas = User::factory()->create(['role' => User::ROLE_OPERATOR_DESA, 'village_id' => $tebasVillage->id, 'is_active' => true]);
        $opSelakau = User::factory()->create(['role' => User::ROLE_OPERATOR_DESA, 'village_id' => $selakauVillage->id, 'is_active' => true]);
        $warga = User::factory()->create(['role' => User::ROLE_WARGA, 'village_id' => $tebasVillage->id, 'is_active' => true]);

        /** @var LstmFloodForecastService $svc */
        $svc = app(LstmFloodForecastService::class);

        // 1. Status normal/waspada tidak mengirim peringatan
        $waspadaCount = $svc->dispatchEscalationAlerts([
            'overall_status_code' => 'waspada',
            'overall_risk_pct' => 54.0,
            'origin_date' => '2026-12-16',
            'headline_advisory' => 'Debit meningkat ringan.',
            'horizons' => [['dominant_station' => 'hilir_sambas_besar']],
        ]);
        $this->assertSame(0, $waspadaCount);
        Notification::assertNothingSent();

        // 2. Status SIAGA pada Hilir Sambas mengirim ke admin_bpbd + operator koridor Tebas (database + mail), tanpa mail ke warga
        $siagaBundle = [
            'overall_status_code' => 'siaga',
            'overall_risk_pct' => 76.5,
            'origin_date' => '2026-12-16',
            'headline_advisory' => 'Debit hilir melewati ambang P90.',
            'horizons' => [
                [
                    'horizon_label' => 'H+1',
                    'target_date_label' => '17 Des 2026',
                    'status_code' => 'siaga',
                    'risk_score_pct' => 76.5,
                    'dominant_station' => 'hilir_sambas_besar',
                    'stations' => [
                        'hilir_sambas_besar' => ['predicted_m3s' => 980.4],
                        'das_selakau' => ['predicted_m3s' => 112.0],
                    ],
                ],
            ],
        ];

        $sentCount = $svc->dispatchEscalationAlerts($siagaBundle);
        $this->assertSame(2, $sentCount);

        Notification::assertSentTo($admin, LstmFloodWarningNotification::class, function (LstmFloodWarningNotification $notif, array $channels) use ($admin, $warga): bool {
            $this->assertSame(['database', 'mail'], $channels);
            $this->assertSame(['database'], $notif->via($warga));
            $this->assertSame(['database', 'mail'], $notif->via($admin));

            return true;
        });
        Notification::assertSentTo($opTebas, LstmFloodWarningNotification::class, function (LstmFloodWarningNotification $notif, array $channels): bool {
            return $channels === ['database', 'mail'];
        });
        Notification::assertNotSentTo($opSelakau, LstmFloodWarningNotification::class);
        Notification::assertNotSentTo($warga, LstmFloodWarningNotification::class);

        // 3. Pemanggilan ulang segera ditahan oleh cooldown cache 12 jam (0 duplikasi)
        $repeatCount = $svc->dispatchEscalationAlerts($siagaBundle);
        $this->assertSame(0, $repeatCount);
        Notification::assertCount(2);
    }

    public function test_notification_center_filters_lstm_early_warning_and_renders_push_toggle(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN_BPBD, 'is_active' => true]);

        $admin->notifyNow(new LstmFloodWarningNotification([
            'overall_status_code' => 'siaga',
            'overall_risk_pct' => 78.2,
            'origin_date' => '2026-12-16',
            'headline_advisory' => 'Simulasi peringatan dini LSTM hilir Sambas.',
            'horizons' => [],
        ]), ['database']);

        config([
            'services.webpush.vapid_public_key' => 'BNWGBxoezOzdrwMnI3epy5Ppcw_7rkvbeJC_3Uc6qAhvTTdWv61MNnZl42973eGEq1VOZIVKW2D4Au6pocmsUbk',
            'services.webpush.vapid_private_key' => 'p3vzP-k9Ftg6PRiorrz1sWBi1RKQQTup3NFSXNMcGKE',
        ]);

        $this->actingAs($admin)
            ->get(route('notifications.index', ['filter' => 'early_warning']))
            ->assertOk()
            ->assertSee('Peringatan Dini LSTM SIAGA (78,2%)', false)
            ->assertSee('btn-toggle-push', false)
            ->assertSee('Aktifkan Notif HP', false);
    }

    public function test_service_worker_precaches_emergency_pages_and_handles_push_events(): void
    {
        $swPath = public_path('sw.js');
        $this->assertFileExists($swPath);

        $sw = (string) file_get_contents($swPath);
        $this->assertStringContainsString('/panduan-siaga', $sw);
        $this->assertStringContainsString('/posko-evakuasi', $sw);
        $this->assertStringContainsString("addEventListener('push'", $sw);
        $this->assertStringContainsString("addEventListener('notificationclick'", $sw);
    }
}
