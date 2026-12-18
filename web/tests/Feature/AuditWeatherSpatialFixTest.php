<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\FloodReport;
use App\Models\User;
use App\Models\Village;
use App\Models\WeatherObservation;
use App\Services\BmkgWeatherService;
use App\Services\MapCacheService;
use App\Services\SpatialVillageService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AuditWeatherSpatialFixTest extends TestCase
{
    use RefreshDatabase;

    private District $tebas;

    private Village $tebasKuala;

    private Village $tebasSungai;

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

        $tebasPoly = json_encode([
            'type' => 'Polygon',
            'coordinates' => [[
                [109.160, 1.210],
                [109.180, 1.210],
                [109.180, 1.230],
                [109.160, 1.230],
                [109.160, 1.210],
            ]],
        ]);

        $sungaiPoly = json_encode([
            'type' => 'Polygon',
            'coordinates' => [[
                [109.180, 1.210],
                [109.200, 1.210],
                [109.200, 1.230],
                [109.180, 1.230],
                [109.180, 1.210],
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

        $this->tebasSungai = Village::create([
            'district_id' => $this->tebas->id,
            'code_adm4' => '61.01.02.2002',
            'name' => 'Tebas Sungai',
            'susceptibility_level' => 'sedang',
            'latitude' => 1.220,
            'longitude' => 109.190,
            'boundary_geojson' => $sungaiPoly,
        ]);
    }

    public function test_audit_1_latest_weather_by_village_picks_closest_to_now_and_endpoints_match(): void
    {
        $now = now()->startOfMinute();
        Carbon::setTestNow($now);

        try {
            // Desa Tebas Kuala: punya slot -1 jam, +30 menit (paling dekat), dan +72 jam (dulu salah diambil oleh MAX)
            WeatherObservation::create([
                'village_id' => $this->tebasKuala->id,
                'forecast_time' => $now->copy()->subHour(),
                'weather_condition' => 'Berawan',
                'rainfall_mm' => 1.0,
                'temperature_c' => 28.0,
                'humidity_pct' => 82,
                'source' => 'BMKG',
                'fetched_at' => $now->copy()->subMinutes(10),
            ]);

            WeatherObservation::create([
                'village_id' => $this->tebasKuala->id,
                'forecast_time' => $now->copy()->addMinutes(30),
                'weather_condition' => 'Hujan Lebat',
                'rainfall_mm' => 65.0,
                'temperature_c' => 26.5,
                'humidity_pct' => 94,
                'source' => 'BMKG',
                'fetched_at' => $now->copy()->subMinutes(10),
            ]);

            WeatherObservation::create([
                'village_id' => $this->tebasKuala->id,
                'forecast_time' => $now->copy()->addHours(72),
                'weather_condition' => 'Cerah',
                'rainfall_mm' => 0.0,
                'temperature_c' => 32.0,
                'humidity_pct' => 65,
                'source' => 'BMKG',
                'fetched_at' => $now,
            ]);

            // Desa Tebas Sungai: berbeda dari Tebas Kuala agar fallback order (desa dulu, baru kecamatan) teruji
            WeatherObservation::create([
                'village_id' => $this->tebasSungai->id,
                'forecast_time' => $now->copy()->addMinutes(20),
                'weather_condition' => 'Cerah Berawan',
                'rainfall_mm' => 0.5,
                'temperature_c' => 30.0,
                'humidity_pct' => 75,
                'source' => 'BMKG',
                'fetched_at' => $now,
            ]);

            // Desa ketiga hanya punya observasi lampau (>2 jam lalu) -> fallback ke slot lampau paling baru
            $pastOnlyVillage = Village::create([
                'district_id' => $this->tebas->id,
                'code_adm4' => '61.01.02.2003',
                'name' => 'Mak Tangguk',
                'susceptibility_level' => 'rendah',
                'latitude' => 1.240,
                'longitude' => 109.170,
            ]);

            WeatherObservation::create([
                'village_id' => $pastOnlyVillage->id,
                'forecast_time' => $now->copy()->subDays(2),
                'weather_condition' => 'Berawan Tebal',
                'rainfall_mm' => 2.0,
                'source' => 'BMKG',
                'fetched_at' => $now->copy()->subDays(2),
            ]);
            WeatherObservation::create([
                'village_id' => $pastOnlyVillage->id,
                'forecast_time' => $now->copy()->subHours(4),
                'weather_condition' => 'Hujan Ringan',
                'rainfall_mm' => 7.5,
                'source' => 'BMKG',
                'fetched_at' => $now->copy()->subHours(4),
            ]);

            Cache::flush();

            $mapCache = app(MapCacheService::class);
            $byVillage = $mapCache->getLatestWeatherByVillage();

            $this->assertSame('Hujan Lebat', $byVillage[$this->tebasKuala->id]['weather_condition'] ?? null);
            $this->assertSame(65.0, $byVillage[$this->tebasKuala->id]['rainfall_mm'] ?? null);
            $this->assertNotEmpty($byVillage[$this->tebasKuala->id]['forecast_time_wib'] ?? null);

            $this->assertSame('Cerah Berawan', $byVillage[$this->tebasSungai->id]['weather_condition'] ?? null);
            $this->assertSame('Hujan Ringan', $byVillage[$pastOnlyVillage->id]['weather_condition'] ?? null);

            // Konsistensi 3 endpoint publik: index HTML, /api/public/map-data, dan /api/v1/status-banjir
            $htmlRes = $this->get('/peta?village_id=' . $this->tebasKuala->id)->assertOk();
            $htmlWeatherMeta = $htmlRes->viewData('weatherMeta');
            $htmlAlert = $htmlRes->viewData('systemAlert');

            $this->assertSame('Hujan Lebat', $htmlWeatherMeta['weather_condition'] ?? null);
            $this->assertSame(65.0, $htmlWeatherMeta['rainfall_mm'] ?? null);
            $this->assertSame('waspada', $htmlAlert['ampd_level'] ?? null);

            $mapDataRes = $this->getJson('/api/public/map-data?village_id=' . $this->tebasKuala->id)->assertOk();
            $this->assertSame('Hujan Lebat', $mapDataRes->json('villages.0.weather.condition'));
            $this->assertSame(65.0, (float) $mapDataRes->json('villages.0.weather.rainfall_mm'));
            $this->assertSame($htmlAlert['ampd_level'], $mapDataRes->json('villages.0.system_alert.ampd_level'));

            $statusRes = $this->getJson('/api/v1/status-banjir')->assertOk();
            $tebasStatus = collect($statusRes->json('villages'))->firstWhere('code_adm4', $this->tebasKuala->code_adm4);
            $this->assertSame('Hujan Lebat', $tebasStatus['latest_weather']['condition'] ?? null);
            $this->assertSame(65.0, (float) ($tebasStatus['latest_weather']['rainfall_mm'] ?? -1));
            $this->assertSame($htmlAlert['ampd_level'], $tebasStatus['system_alert']['ampd_level'] ?? null);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_audit_2_nearby_border_villages_prefilters_and_caches_bounding_boxes(): void
    {
        // Desa ketiga jauh di Paloh — tidak boleh ikut di-load pada GPS query kedua di Tebas
        $palohPoly = json_encode([
            'type' => 'Polygon',
            'coordinates' => [[
                [109.280, 1.720],
                [109.320, 1.720],
                [109.320, 1.760],
                [109.280, 1.760],
                [109.280, 1.720],
            ]],
        ]);
        $farVillage = Village::create([
            'district_id' => $this->tebas->id,
            'code_adm4' => '61.01.08.2001',
            'name' => 'Paloh Jauh',
            'latitude' => 1.740,
            'longitude' => 109.300,
            'boundary_geojson' => $palohPoly,
        ]);

        Cache::flush();
        $spatial = app(SpatialVillageService::class);

        // Titik dekat perbatasan Tebas Kuala -> Tebas Sungai (~111m di sebelah barat batas 109.180)
        $first = $spatial->nearbyBorderVillages(1.220, 109.179, $this->tebasKuala->id, 200.0, 3);
        $this->assertCount(1, $first);
        $this->assertSame($this->tebasSungai->id, $first[0]['id']);
        $this->assertLessThanOrEqual(200, $first[0]['distance_m']);

        // Panggilan kedua memakai bbox cache -> hanya memuat kandidat dekat, bukan seluruh desa termasuk farVillage
        DB::enableQueryLog();
        DB::flushQueryLog();
        $second = $spatial->nearbyBorderVillages(1.220, 109.179, $this->tebasKuala->id, 200.0, 3);
        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $this->assertSame($first, $second);
        $villageModelQueries = array_values(array_filter(
            $queries,
            static fn (array $q): bool => str_contains($q['query'], 'from "villages"') || str_contains($q['query'], 'from villages')
        ));
        $this->assertNotEmpty($villageModelQueries);
        foreach ($villageModelQueries as $q) {
            if (str_contains($q['query'], 'select *')) {
                $this->assertStringContainsString('in (', strtolower($q['query']));
                $this->assertNotContains($farVillage->id, $q['bindings']);
            }
        }
    }

    public function test_audit_4_bmkg_sync_only_deletes_old_weather_for_synced_village(): void
    {
        $oldSynced = now()->subHours(5);

        // Data lama untuk desa target (tebasKuala, id lebih kecil -> representatif kecamatan)
        WeatherObservation::create([
            'village_id' => $this->tebasKuala->id,
            'forecast_time' => now()->subHours(4),
            'weather_condition' => 'Kabut Lama',
            'rainfall_mm' => 0.0,
            'source' => 'BMKG',
            'fetched_at' => $oldSynced,
        ]);

        // Data lama untuk desa LAIN di kecamatan yang SAMA (tebasSungai) — TIDAK BOLEH terhapus!
        $otherObs = WeatherObservation::create([
            'village_id' => $this->tebasSungai->id,
            'forecast_time' => now()->subHours(3),
            'weather_condition' => 'Hujan Desa Tetangga',
            'rainfall_mm' => 14.0,
            'source' => 'BMKG',
            'fetched_at' => $oldSynced,
        ]);

        Http::fake([
            'api.bmkg.go.id/*' => Http::response([
                'data' => [[
                    'cuaca' => [[
                        [
                            'utc_datetime' => now()->addHour()->utc()->format('Y-m-d H:i:s'),
                            'weather_desc' => 'Hujan Ringan',
                            'tp' => 3.5,
                            't' => 29.0,
                            'hu' => 84,
                        ],
                    ]],
                ]],
            ], 200),
        ]);

        $res = app(BmkgWeatherService::class)->syncDistrictForecasts(1);

        $this->assertSame(1, $res['districts_succeeded']);
        $this->assertDatabaseMissing('weather_observations', [
            'village_id' => $this->tebasKuala->id,
            'weather_condition' => 'Kabut Lama',
        ]);
        $this->assertDatabaseHas('weather_observations', [
            'id' => $otherObs->id,
            'village_id' => $this->tebasSungai->id,
            'weather_condition' => 'Hujan Desa Tetangga',
        ]);
    }

    public function test_audit_9_public_map_data_caches_and_invalidates_on_report_and_weather_flush(): void
    {
        Cache::flush();

        $user = User::create([
            'name' => 'Warga Cache Test',
            'email' => 'warga.cache@test.local',
            'phone' => '081255550001',
            'role' => User::ROLE_WARGA,
            'village_id' => $this->tebasKuala->id,
            'password' => 'password123',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        // 1. Hangatkan cache /api/public/map-data
        $this->getJson('/api/public/map-data')
            ->assertOk()
            ->assertJsonCount(0, 'verified_reports');

        // 2. Sisipkan laporan langsung ke DB tanpa flush -> harus tetap menyajikan cache (0 laporan)
        FloodReport::create([
            'report_code' => 'JS-CACHE-001',
            'user_id' => $user->id,
            'village_id' => $this->tebasKuala->id,
            'latitude' => 1.221,
            'longitude' => 109.171,
            'water_level' => 'selutut',
            'description' => 'Uji cache map-data.',
            'status' => FloodReport::STATUS_TERVERIFIKASI,
            'verified_at' => now(),
        ]);

        $this->getJson('/api/public/map-data')
            ->assertOk()
            ->assertJsonCount(0, 'verified_reports');

        // Filter village_id tetap aman memakai payload cache
        $this->getJson('/api/public/map-data?village_id=' . $this->tebasSungai->id)
            ->assertOk()
            ->assertJsonCount(1, 'villages')
            ->assertJsonPath('villages.0.id', $this->tebasSungai->id);

        // 3. Flush laporan publik -> cache ter-invalidasi seketika
        FloodReport::flushPublicCaches($this->tebasKuala->id);

        $this->getJson('/api/public/map-data')
            ->assertOk()
            ->assertJsonCount(1, 'verified_reports')
            ->assertJsonPath('verified_reports.0.report_code', 'JS-CACHE-001');

        // 4. Sisipkan observasi cuaca baru tanpa flush -> cache masih menyimpan kondisi lama (null)
        WeatherObservation::create([
            'village_id' => $this->tebasKuala->id,
            'forecast_time' => now()->addMinutes(15),
            'weather_condition' => 'Hujan Petir',
            'rainfall_mm' => 55.0,
            'source' => 'BMKG',
            'fetched_at' => now(),
        ]);

        $beforeWeatherFlush = $this->getJson('/api/public/map-data?village_id=' . $this->tebasKuala->id)->assertOk();
        $this->assertNull($beforeWeatherFlush->json('villages.0.weather'));

        // 5. Flush cuaca -> cache /api/public/map-data ikut ter-invalidasi
        BmkgWeatherService::flushWeatherCaches();

        $afterWeatherFlush = $this->getJson('/api/public/map-data?village_id=' . $this->tebasKuala->id)->assertOk();
        $this->assertSame('Hujan Petir', $afterWeatherFlush->json('villages.0.weather.condition'));
        $this->assertSame(55.0, (float) $afterWeatherFlush->json('villages.0.weather.rainfall_mm'));
    }

    public function test_audit_12_fetch_bmkg_command_converts_local_datetime_wib_to_utc(): void
    {
        Http::fake([
            'api.bmkg.go.id/*' => Http::response([
                'data' => [[
                    'cuaca' => [[
                        [
                            'local_datetime' => '2026-12-14 15:00:00',
                            'weather_desc' => 'Hujan Sedang',
                            'tp' => 11.2,
                            't' => 27.5,
                            'hu' => 89,
                        ],
                    ]],
                ]],
            ], 200),
        ]);

        $this->artisan('jagesambas:fetch-bmkg --limit=1 --delay-ms=0')
            ->assertSuccessful();

        $obs = WeatherObservation::where('village_id', $this->tebasKuala->id)->firstOrFail();

        // 15:00 WIB (UTC+7) harus tersimpan sebagai 08:00 UTC
        $this->assertSame('2026-12-14 08:00:00', $obs->forecast_time->copy()->utc()->format('Y-m-d H:i:s'));
    }

    public function test_audit_15_raster_bounds_is_cached_and_falls_back_safely_when_missing(): void
    {
        Cache::flush();

        // 1. Path resmi terbaca dan ter-cache
        $bounds = SpatialVillageService::rasterBounds();
        $this->assertCount(4, $bounds);

        // 2. File tidak ada -> fallback aman tanpa error
        $missingPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'missing_meta_' . uniqid('', true) . '.json';
        $fallback = SpatialVillageService::rasterBounds($missingPath);
        $this->assertCount(4, $fallback);
        $this->assertSame([108.90309, 2.08087], $fallback[0]);

        // 3. File sementara -> ter-cache dan otomatis invalid saat mtime & isi berubah
        $tmpPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'raster_meta_' . uniqid('', true) . '.json';
        try {
            file_put_contents($tmpPath, json_encode([
                'raster_bounds' => [[108.91, 2.05], [109.71, 2.05], [109.71, 0.98], [108.91, 0.98]],
            ]));
            $firstRead = SpatialVillageService::rasterBounds($tmpPath);
            $this->assertSame([108.91, 2.05], $firstRead[0]);

            file_put_contents($tmpPath, json_encode([
                'raster_bounds' => [[108.92, 2.06], [109.72, 2.06], [109.72, 0.99], [108.92, 0.99]],
            ]));
            @touch($tmpPath, time() + 10);
            $updatedRead = SpatialVillageService::rasterBounds($tmpPath);
            $this->assertSame([108.92, 2.06], $updatedRead[0]);
        } finally {
            @unlink($tmpPath);
        }
    }
}
