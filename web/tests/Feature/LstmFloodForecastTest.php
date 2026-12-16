<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\District;
use App\Models\User;
use App\Models\Village;
use App\Services\BpbdEventArchiveService;
use App\Services\LstmFloodForecastService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LstmFloodForecastTest extends TestCase
{
    use RefreshDatabase;

    private ?string $originalSnapshotContent = null;
    private bool $hadOriginalSnapshot = false;

    protected function setUp(): void
    {
        parent::setUp();

        $snapPath = storage_path(LstmFloodForecastService::LIVE_SNAPSHOT_FILE);
        $this->hadOriginalSnapshot = is_file($snapPath);
        if ($this->hadOriginalSnapshot) {
            $this->originalSnapshotContent = (string) file_get_contents($snapPath);
        }
    }

    protected function tearDown(): void
    {
        $snapPath = storage_path(LstmFloodForecastService::LIVE_SNAPSHOT_FILE);
        if ($this->hadOriginalSnapshot && $this->originalSnapshotContent !== null) {
            $dir = dirname($snapPath);
            if (! is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            file_put_contents($snapPath, $this->originalSnapshotContent);
        } elseif (is_file($snapPath)) {
            @unlink($snapPath);
        }

        parent::tearDown();
    }

    public function test_php_lstm_inference_matches_python_parity_vectors(): void
    {
        /** @var LstmFloodForecastService $svc */
        $svc = app(LstmFloodForecastService::class);
        $model = $svc->loadModel();

        $this->assertIsArray($model);
        $this->assertNotEmpty($model['parity_test_vectors'] ?? []);

        foreach ($model['parity_test_vectors'] as $pv) {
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

            $this->assertSame($pv['origin_date'], $result['origin_date']);
            $this->assertCount(3, $result['horizons']);

            foreach ([0, 1, 2] as $hIdx) {
                $actualH = $result['horizons'][$hIdx];
                $expectedH = $pv['expected_horizons'][$hIdx];

                $this->assertSame($expectedH['status_code'], $actualH['status_code'], "Status mismatch on {$pv['name']} H+" . ($hIdx + 1));
                $this->assertEqualsWithDelta($expectedH['risk_score_pct'], $actualH['risk_score_pct'], 0.3, "Risk mismatch on {$pv['name']}");

                foreach (LstmFloodForecastService::TARGET_STATIONS as $sid) {
                    $expM3s = (float) $expectedH['stations'][$sid]['predicted_m3s'];
                    $actM3s = (float) $actualH['stations'][$sid]['predicted_m3s'];
                    $tol = max(0.5, $expM3s * 0.005);
                    $this->assertEqualsWithDelta($expM3s, $actM3s, $tol, "Discharge mismatch on {$pv['name']} {$sid} H+" . ($hIdx + 1));
                }
            }
        }
    }

    public function test_refresh_live_forecast_fetches_glofas_and_excludes_weights_from_public_summary(): void
    {
        $this->fakeOpenMeteoEndpoints();

        /** @var LstmFloodForecastService $svc */
        $svc = app(LstmFloodForecastService::class);
        $tmpSnap = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'jagesambas_lstm_test_' . uniqid() . '.json';

        try {
            $bundle = $svc->refreshLiveForecast($tmpSnap);

            $this->assertTrue($bundle['is_live']);
            $this->assertSame('live_glofas', $bundle['forecast_mode']);
            $this->assertCount(3, $bundle['horizons']);
            $this->assertCount(5, $bundle['stations_current']);
            $this->assertFileExists($tmpSnap);

            $publicSummary = $svc->publicSummary($tmpSnap);
            $this->assertIsArray($publicSummary);
            $this->assertArrayNotHasKey('weights', $publicSummary);
            $this->assertArrayNotHasKey('scaler', $publicSummary);
            $this->assertCount(3, $publicSummary['horizons']);
        } finally {
            @unlink($tmpSnap);
        }
    }

    public function test_offline_graceful_fallback_returns_archive_baseline_without_http(): void
    {
        Http::fake();

        /** @var LstmFloodForecastService $svc */
        $svc = app(LstmFloodForecastService::class);
        $missingSnap = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'nonexistent_lstm_' . uniqid() . '.json';

        $bundle = $svc->getForecastBundle($missingSnap);

        $this->assertIsArray($bundle);
        $this->assertSame('archive_baseline', $bundle['forecast_mode']);
        $this->assertFalse($bundle['is_live']);
        $this->assertCount(3, $bundle['horizons']);
        Http::assertNothingSent();
    }

    public function test_bpbd_event_archive_service_resolves_sepantai_and_top_villages(): void
    {
        /** @var BpbdEventArchiveService $archive */
        $archive = app(BpbdEventArchiveService::class);

        $sepantai = $archive->villageProfileByAdm4('61.01.06.2012');
        $this->assertIsArray($sepantai);
        $this->assertSame('Sepantai', $sepantai['name']);
        $this->assertSame(221.0, $sepantai['max_depth_cm']);
        $this->assertSame(3, $sepantai['waves_count']);

        $summary = $archive->summary();
        $this->assertTrue($summary['available']);
        $this->assertSame(51, $summary['summary']['villages_with_depth_readings']);
        $this->assertNotEmpty($summary['top_deepest_villages']);
    }

    public function test_admin_bpbd_dashboard_model_ai_and_manual_lstm_sync_work(): void
    {
        $this->fakeOpenMeteoEndpoints();

        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN_BPBD,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('bpbd.dashboard'))
            ->assertOk()
            ->assertSee('Prakiraan Banjir Kiriman 3 Hari (Model LSTM t+1..t+3)', false)
            ->assertSee('Sepantai', false);

        $this->actingAs($admin)
            ->get(route('bpbd.model-ai'))
            ->assertOk()
            ->assertSee('LSTM-v1.1-GloFAS-BMKG-ERA5', false)
            ->assertSee('Uji Hindcast Gelombang Banjir BPBD 2024–2025', false);

        $this->fakeOpenMeteoEndpoints();

        $this->actingAs($admin)
            ->post(route('bpbd.lstm.sync'))
            ->assertRedirect(route('bpbd.dashboard'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'bpbd_sync_lstm_forecast',
        ]);
        $this->assertGreaterThanOrEqual(1, AuditLog::where('action', 'bpbd_sync_lstm_forecast')->count());
    }

    public function test_public_api_public_map_operator_dashboard_and_assistant_integrate_lstm_and_bpbd_depth(): void
    {
        Http::fake([
            'stamet-singkawang.bmkg.go.id/*' => Http::response('', 500),
            'api.bmkg.go.id/*' => Http::response([], 500),
        ]);

        $district = District::create([
            'code' => '61.01.06',
            'name' => 'Sejangkung',
            'das_zone' => 'Tengah DAS Sambas',
        ]);

        $sepantai = Village::create([
            'district_id' => $district->id,
            'code_adm4' => '61.01.06.2012',
            'name' => 'Sepantai',
            'susceptibility_level' => 'sedang',
            'susceptibility_score' => 0.62,
            'bpbd_flood_years_count' => 3,
            'bpbd_flood_years_json' => [2023, 2024, 2025],
            'bpbd_flood_types' => 'Banjir',
            'latitude' => 1.385,
            'longitude' => 109.412,
        ]);

        $operator = User::factory()->create([
            'role' => User::ROLE_OPERATOR_DESA,
            'village_id' => $sepantai->id,
            'is_active' => true,
        ]);

        $this->getJson(route('api.v1.status-banjir'))
            ->assertOk()
            ->assertJsonStructure([
                'lstm_basin_forecast' => [
                    'model_version',
                    'overall_status_code',
                    'overall_risk_pct',
                    'horizons' => [
                        '*' => ['horizon_label', 'target_date', 'status_code', 'risk_score_pct'],
                    ],
                ],
            ]);

        $this->get(route('public.map', ['village_id' => $sepantai->id]))
            ->assertOk()
            ->assertSee('Rekor Genangan BPBD 2024–2025', false)
            ->assertSee('221 cm', false)
            ->assertSee('Banjir Kiriman 3 Hari (LSTM', false);

        $this->actingAs($operator)
            ->get(route('desa.dashboard'))
            ->assertOk()
            ->assertSee('Banjir Kiriman 3 Hari (LSTM)', false)
            ->assertSee('Genangan BPBD 2024–2025', false);

        config(['services.gemini.key' => '', 'services.openrouter.key' => '']);

        $res = $this->postJson(route('public.assistant.ask'), [
            'question' => 'Bagaimana prediksi banjir kiriman LSTM 3 hari ke depan dan catatan genangan Sepantai?',
            'village_id' => $sepantai->id,
        ])->assertOk();

        $answer = (string) $res->json('answer');
        $this->assertStringContainsString('LSTM', $answer);
        $this->assertStringContainsString('221', $answer);
    }

    private function fakeOpenMeteoEndpoints(): void
    {
        $today = now('Asia/Jakarta')->startOfDay();
        $dates = [];
        for ($i = 15; $i >= -6; $i--) {
            $dates[] = $today->copy()->subDays($i)->toDateString();
        }

        $qStations = [
            array_fill(0, count($dates), 22.5),
            array_fill(0, count($dates), 10.2),
            array_fill(0, count($dates), 19.8),
            array_fill(0, count($dates), 620.0),
            array_fill(0, count($dates), 78.0),
        ];

        $glofasResponse = [];
        foreach ($qStations as $series) {
            $glofasResponse[] = [
                'daily' => [
                    'time' => $dates,
                    'river_discharge' => $series,
                    'river_discharge_max' => $series,
                ],
            ];
        }

        $rainDates = [];
        for ($i = 21; $i >= -2; $i--) {
            $rainDates[] = $today->copy()->subDays($i)->toDateString();
        }

        Http::fake([
            'flood-api.open-meteo.com/*' => Http::response($glofasResponse, 200),
            'api.open-meteo.com/*' => Http::response([
                'daily' => [
                    'time' => $rainDates,
                    'precipitation_sum' => array_fill(0, count($rainDates), 14.2),
                ],
            ], 200),
        ]);
    }
}
