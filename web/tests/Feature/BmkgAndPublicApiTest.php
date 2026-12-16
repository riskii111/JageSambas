<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\FloodReport;
use App\Models\User;
use App\Models\Village;
use App\Models\WeatherObservation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BmkgAndPublicApiTest extends TestCase
{
    use RefreshDatabase;

    private District $kecTebas;
    private Village $neverFetched;
    private Village $oldestFetched;
    private Village $recentFetched;

    protected function setUp(): void
    {
        parent::setUp();

        $this->kecTebas = District::create(['code' => '61.01.02', 'name' => 'Tebas']);

        $this->recentFetched = Village::create([
            'district_id' => $this->kecTebas->id,
            'code_adm4' => '61.01.02.2001',
            'name' => 'Tebas Kuala',
            'susceptibility_level' => 'tinggi',
            'latitude' => 1.22,
            'longitude' => 109.17,
        ]);

        $this->oldestFetched = Village::create([
            'district_id' => $this->kecTebas->id,
            'code_adm4' => '61.01.02.2002',
            'name' => 'Tebas Sungai',
            'susceptibility_level' => 'sedang',
            'latitude' => 1.23,
            'longitude' => 109.18,
        ]);

        $this->neverFetched = Village::create([
            'district_id' => $this->kecTebas->id,
            'code_adm4' => '61.01.02.2003',
            'name' => 'Mak Tangguk',
            'susceptibility_level' => 'rendah',
            'latitude' => 1.24,
            'longitude' => 109.19,
        ]);

        // Recent observation (1 hour ago)
        WeatherObservation::create([
            'village_id' => $this->recentFetched->id,
            'forecast_time' => now()->addHours(3),
            'weather_condition' => 'Cerah Berawan',
            'rainfall_mm' => 1.2,
            'temperature_c' => 30.0,
            'humidity_pct' => 80,
            'source' => 'BMKG',
            'fetched_at' => now()->subHour(),
        ]);

        // Old observation (5 days ago) on oldestFetched
        WeatherObservation::create([
            'village_id' => $this->oldestFetched->id,
            'forecast_time' => now()->subDays(5),
            'weather_condition' => 'Hujan Ringan',
            'rainfall_mm' => 4.5,
            'source' => 'BMKG',
            'fetched_at' => now()->subDays(5),
        ]);

        // Very stale observation (20 days ago) that should be pruned
        WeatherObservation::create([
            'village_id' => $this->recentFetched->id,
            'forecast_time' => now()->subDays(20),
            'weather_condition' => 'Hujan Lebat',
            'rainfall_mm' => 25.0,
            'source' => 'BMKG',
            'fetched_at' => now()->subDays(20),
        ]);
    }

    public function test_bmkg_command_rotates_villages_fairly_and_prunes_stale_observations(): void
    {
        $requestedAdm4 = [];

        Http::fake(function ($request) use (&$requestedAdm4) {
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);
            if (! empty($query['adm4'])) {
                $requestedAdm4[] = $query['adm4'];
            }

            return Http::response([
                'data' => [[
                    'cuaca' => [[
                        [
                            'local_datetime' => now()->addHours(6)->format('Y-m-d H:i:s'),
                            'weather_desc' => 'Hujan Sedang',
                            'tp' => 12.5,
                            't' => 28.4,
                            'hu' => 88,
                        ],
                    ]],
                ]],
            ], 200);
        });

        $this->artisan('jagesambas:fetch-bmkg --limit=2 --prune-days=14')
            ->assertSuccessful();

        // Fair rotation: neverFetched first, then oldestFetched; recentFetched skipped this batch
        $this->assertSame([
            $this->neverFetched->code_adm4,
            $this->oldestFetched->code_adm4,
        ], $requestedAdm4);

        // Old >14 day observation pruned, 1-hour-ago observation preserved
        $this->assertSame(0, WeatherObservation::where('fetched_at', '<', now()->subDays(14))->count());
        $this->assertDatabaseHas('weather_observations', [
            'village_id' => $this->recentFetched->id,
            'weather_condition' => 'Cerah Berawan',
        ]);

        // New BMKG slots persisted for rotated villages
        $this->assertDatabaseHas('weather_observations', [
            'village_id' => $this->neverFetched->id,
            'weather_condition' => 'Hujan Sedang',
            'rainfall_mm' => 12.5,
        ]);
        $this->assertDatabaseHas('weather_observations', [
            'village_id' => $this->oldestFetched->id,
            'weather_condition' => 'Hujan Sedang',
        ]);
    }

    public function test_public_status_v1_api_returns_expected_schema_and_zero_pii(): void
    {
        $warga = User::create([
            'name' => 'Pelapor Rahasia PII',
            'email' => 'pii.rahasia@test.local',
            'phone' => '089876543210',
            'role' => User::ROLE_WARGA,
            'village_id' => $this->recentFetched->id,
            'password' => 'password123',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        FloodReport::create([
            'report_code' => 'JS-API-001',
            'user_id' => $warga->id,
            'village_id' => $this->recentFetched->id,
            'latitude' => 1.2248123,
            'longitude' => 109.1749321,
            'water_level' => 'sedada_plus',
            'description' => 'Air tinggi di rumah Ibu Siti 089876543210.',
            'status' => FloodReport::STATUS_TERVERIFIKASI,
            'verified_at' => now(),
        ]);

        $response = $this->getJson('/api/v1/status-banjir')->assertOk();

        $response->assertJsonStructure([
            'generated_at',
            'source',
            'summary' => [
                'total_villages',
                'active_verified_reports',
                'alert_counts' => ['normal', 'waspada', 'siaga', 'awas'],
            ],
            'villages' => [[
                'name',
                'district',
                'code_adm4',
                'susceptibility_level',
                'official_alert_status',
                'system_alert' => ['code', 'label', 'ampd_level', 'is_banjir_kiriman', 'reason'],
                'latest_weather',
                'active_reports_count',
            ]],
        ]);

        $response->assertJsonPath('summary.total_villages', 3);
        $response->assertJsonPath('summary.active_verified_reports', 1);
        $response->assertJsonPath('summary.alert_counts.awas', 1);

        $rawJson = $response->getContent();
        $this->assertStringNotContainsString('Pelapor Rahasia PII', $rawJson);
        $this->assertStringNotContainsString('pii.rahasia@test.local', $rawJson);
        $this->assertStringNotContainsString('089876543210', $rawJson);
        $this->assertStringNotContainsString('1.2248123', $rawJson);
        $this->assertStringNotContainsString('Ibu Siti', $rawJson);
    }

    public function test_realtime_forecast_always_returns_four_slots_on_stale_db_and_live_cache_fallback(): void
    {
        WeatherObservation::where('village_id', $this->oldestFetched->id)->delete();
        for ($h = 0; $h < 6; $h++) {
            WeatherObservation::create([
                'village_id' => $this->oldestFetched->id,
                'forecast_time' => now('Asia/Jakarta')->subDays(5)->startOfDay()->addHours($h * 3),
                'weather_condition' => 'Cerah Berawan',
                'rainfall_mm' => 0.5,
                'temperature_c' => 27.0,
                'humidity_pct' => 86,
                'source' => 'BMKG',
                'fetched_at' => now()->subDays(5),
            ]);
        }

        $service = app(\App\Services\BmkgWeatherService::class);
        $fallback = $service->getRealtimeVillageForecast($this->oldestFetched);

        $this->assertFalse($fallback['is_live']);
        $this->assertCount(4, $fallback['today_slots']);

        config(['services.bmkg.allow_live_village_in_tests' => true]);
        \Illuminate\Support\Facades\Cache::flush();

        $baseHour = now('Asia/Jakarta')->startOfHour();
        $cuacaSlots = [];
        for ($i = 0; $i < 6; $i++) {
            $cuacaSlots[] = [
                'local_datetime' => $baseHour->copy()->addHours($i * 3)->format('Y-m-d H:i:s'),
                'weather_desc' => 'Hujan Ringan',
                'tp' => 1.5,
                't' => 26 + ($i % 3),
                'hu' => 90,
            ];
        }

        $shouldFail = false;
        Http::fake(function () use (&$shouldFail, $cuacaSlots) {
            if ($shouldFail) {
                return Http::response(['error' => 'timeout'], 503);
            }

            return Http::response([
                'data' => [[
                    'cuaca' => [$cuacaSlots],
                ]],
            ], 200);
        });

        $live = $service->getRealtimeVillageForecast($this->oldestFetched);
        $this->assertTrue($live['is_live']);
        $this->assertCount(4, $live['today_slots']);

        // Simulate short 30m cache expiring while 6h stale cache remains available and BMKG fails
        \Illuminate\Support\Facades\Cache::forget('bmkg_village_live_v1_' . $this->oldestFetched->code_adm4);
        $shouldFail = true;

        $staleLive = $service->getRealtimeVillageForecast($this->oldestFetched);
        $this->assertFalse($staleLive['is_live']);
        $this->assertSame('Cache BMKG Hari Ini', $staleLive['source']);
        $this->assertCount(4, $staleLive['today_slots']);
    }

    public function test_open_meteo_backup_activates_when_bmkg_has_prolonged_outage(): void
    {
        config(['services.bmkg.allow_live_village_in_tests' => true]);
        \Illuminate\Support\Facades\Cache::flush();

        $baseHour = now('Asia/Jakarta')->startOfDay();
        $times = [];
        $temps = [];
        $hums = [];
        $precips = [];
        $codes = [];
        for ($h = 0; $h < 24; $h++) {
            $times[] = $baseHour->copy()->addHours($h)->format('Y-m-d\TH:i');
            $temps[] = 26.0 + ($h % 4);
            $hums[] = 85;
            $precips[] = ($h % 3 === 0) ? 1.2 : 0.0;
            $codes[] = 61;
        }

        Http::fake(function ($request) use ($times, $temps, $hums, $precips, $codes) {
            if (str_contains($request->url(), 'api.open-meteo.com')) {
                return Http::response([
                    'hourly' => [
                        'time' => $times,
                        'temperature_2m' => $temps,
                        'relative_humidity_2m' => $hums,
                        'precipitation' => $precips,
                        'weather_code' => $codes,
                    ],
                ], 200);
            }

            return Http::response(['error' => 'bmkg down'], 503);
        });

        $service = app(\App\Services\BmkgWeatherService::class);
        $backup = $service->getRealtimeVillageForecast($this->oldestFetched);

        $this->assertTrue($backup['is_live']);
        $this->assertSame('open_meteo', $backup['provider']);
        $this->assertCount(4, $backup['today_slots']);
        $this->assertSame('Hujan Ringan', $backup['current']['friendly_condition']);
    }
}
