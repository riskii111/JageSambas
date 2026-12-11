<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\District;
use App\Models\EvacuationPost;
use App\Models\FloodReport;
use App\Models\SusceptibilityModel;
use App\Models\User;
use App\Models\Village;
use App\Models\WeatherObservation;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $dataDir = public_path('data');
        $villagesSeed = json_decode((string) file_get_contents($dataDir . '/villages_seed.json'), true) ?: [];
        $districtsSeedPath = $dataDir . '/districts_seed.json';
        $districtsSeedList = is_file($districtsSeedPath)
            ? (json_decode((string) file_get_contents($districtsSeedPath), true) ?: [])
            : [];
        $districtsSeedByCode = collect($districtsSeedList)->keyBy('code');
        $bmkgSeed = json_decode((string) file_get_contents($dataDir . '/bmkg_sample_seed.json'), true) ?: [];
        $osmSeed = json_decode((string) file_get_contents($dataDir . '/osm_facilities_seed.json'), true) ?: [];
        $modelMeta = json_decode((string) file_get_contents($dataDir . '/model_metadata_seed.json'), true) ?: [];

        $isPgsql = DB::connection()->getDriverName() === 'pgsql';
        $villagesByAdm4 = [];
        $villagesByName = [];

        foreach ($villagesSeed as $row) {
            $dSeed = $districtsSeedByCode->get($row['district_code']);
            $district = District::updateOrCreate(
                ['code' => $row['district_code']],
                array_filter([
                    'name' => $row['district_name'],
                    'capital_name' => $dSeed['capital_name'] ?? null,
                    'latitude' => $dSeed['latitude'] ?? null,
                    'longitude' => $dSeed['longitude'] ?? null,
                ], static fn ($v) => $v !== null)
            );

            $geomJson = json_encode($row['boundary_geojson']);
            $village = Village::updateOrCreate(
                ['code_adm4' => $row['code_adm4']],
                [
                    'district_id' => $district->id,
                    'pcode_bps' => $row['pcode_bps'],
                    'name' => $row['name'],
                    'is_coastal' => (bool) $row['is_coastal'],
                    'elevasi_m' => $row['elevasi_m'],
                    'slope_deg' => $row['slope_deg'],
                    'jarak_sungai_m' => $row['jarak_sungai_m'],
                    'susceptibility_score' => $row['susceptibility_score'],
                    'high_risk_area_pct' => $row['high_risk_area_pct'] ?? null,
                    'susceptibility_level' => $row['susceptibility_level'],
                    'krb_bahaya_kelas' => $row['krb_bahaya_kelas'] ?? null,
                    'krb_bahaya_rendah_ha' => $row['krb_bahaya_rendah_ha'] ?? null,
                    'krb_bahaya_sedang_ha' => $row['krb_bahaya_sedang_ha'] ?? null,
                    'krb_bahaya_tinggi_ha' => $row['krb_bahaya_tinggi_ha'] ?? null,
                    'krb_total_luas_ha' => $row['krb_total_luas_ha'] ?? null,
                    'krb_kapasitas_kelas' => $row['krb_kapasitas_kelas'] ?? null,
                    'krb_kapasitas_skor' => $row['krb_kapasitas_skor'] ?? null,
                    'krb_risiko_kelas' => $row['krb_risiko_kelas'] ?? null,
                    'bpbd_flood_years_count' => (int) ($row['bpbd_flood_years_count'] ?? 0),
                    'bpbd_flood_years_json' => $row['bpbd_flood_years'] ?? [],
                    'bpbd_flood_types' => $row['bpbd_flood_types'] ?? null,
                    'latitude' => $row['latitude'],
                    'longitude' => $row['longitude'],
                    'boundary_geojson' => $geomJson,
                ]
            );

            if ($isPgsql && $geomJson) {
                DB::statement(
                    'UPDATE villages SET geom = ST_Multi(ST_SetSRID(ST_GeomFromGeoJSON(?), 4326)) WHERE id = ?',
                    [$geomJson, $village->id]
                );
            }

            $villagesByAdm4[$village->code_adm4] = $village;
            $villagesByName[strtolower($district->name . '|' . $village->name)] = $village;
        }

        // Isi contoh observasi cuaca BMKG ke tabel weather_observations
        // Catatan pemekaran Kec. Subah (Okt 2022): kode desa pemekaran dipetakan ke poligon desa induknya
        $pemekaranFallback = [
            '61.01.10.2012' => '61.01.10.2007', // Arga Pura -> induk Bukit Mulya
            '61.01.10.2013' => '61.01.10.2009', // Sapak Hulu Trans -> induk Sempurna
        ];

        foreach ($bmkgSeed as $w) {
            $adm4Lookup = $pemekaranFallback[$w['code_adm4']] ?? $w['code_adm4'];
            $village = $villagesByAdm4[$adm4Lookup] ?? null;
            if (! $village) {
                continue;
            }
            $sourceNote = isset($pemekaranFallback[$w['code_adm4']])
                ? "BMKG (contoh_prakiraan_bmkg_27nov2026; kode pemekaran {$w['code_adm4']} -> desa induk)"
                : 'BMKG (contoh_prakiraan_bmkg_27nov2026)';
            WeatherObservation::updateOrCreate(
                ['village_id' => $village->id, 'forecast_time' => $w['forecast_time']],
                [
                    'weather_condition' => $w['weather_condition'],
                    'rainfall_mm' => $w['rainfall_mm'],
                    'temperature_c' => $w['temperature_c'],
                    'humidity_pct' => $w['humidity_pct'],
                    'source' => $sourceNote,
                    'fetched_at' => now(),
                ]
            );
        }

        $tebasKuala = $villagesByName['tebas|tebas kuala'] ?? Village::first();
        $pemangkatKota = $villagesByName['pemangkat|pemangkat kota'] ?? $tebasKuala;

        $bpbd = null;

        if (! app()->isProduction()) {
            // 3 Akun Demo (password: "password") — hanya dibuat di luar produksi
            $warga = User::updateOrCreate(
                ['email' => 'warga@jagesambas.test'],
                [
                    'name' => 'Ahmad Fauzan (Warga)',
                    'phone' => '085245108821',
                    'role' => User::ROLE_WARGA,
                    'village_id' => $tebasKuala?->id,
                    'password' => 'password',
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );

            $operatorTebas = User::updateOrCreate(
                ['email' => 'operator.tebas@jagesambas.test'],
                [
                    'name' => 'Hendra Saputra (Operator Tebas Kuala)',
                    'phone' => '085211112222',
                    'role' => User::ROLE_OPERATOR_DESA,
                    'officer_id' => 'OPD-' . ($tebasKuala?->code_adm4 ?? '61.01.02.2001'),
                    'village_id' => $tebasKuala?->id,
                    'password' => 'password',
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );

            $bpbd = User::updateOrCreate(
                ['email' => 'bpbd@jagesambas.test'],
                [
                    'name' => 'Rina Mariana (Pusdalops BPBD)',
                    'phone' => '085233334444',
                    'role' => User::ROLE_ADMIN_BPBD,
                    'officer_id' => 'PUSDALOPS-6101-001',
                    'village_id' => null,
                    'password' => 'password',
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );

            // Contoh laporan awal menggunakan titik nyata di poligon Tebas Kuala & Pemangkat Kota
            if ($tebasKuala) {
                $tebasKuala->update(['official_alert_status' => 'waspada']);
                FloodReport::firstOrCreate(
                    ['report_code' => 'JS-2026-0140'],
                    [
                        'user_id' => $warga->id,
                        'village_id' => $tebasKuala->id,
                        'latitude' => $tebasKuala->latitude,
                        'longitude' => $tebasKuala->longitude,
                        'water_level' => 'selutut',
                        'description' => 'Air menggenangi ruas jalan utama desa sejak subuh.',
                        'ai_extracted_json' => ['dusun' => 'Belum diketahui', 'rt_rw' => 'Belum diketahui'],
                        'status' => FloodReport::STATUS_TERVERIFIKASI,
                        'verifier_note' => 'Terverifikasi petugas desa di lapangan.',
                        'verified_by' => $operatorTebas->id,
                        'verified_at' => now()->subHour(),
                    ]
                );

                FloodReport::firstOrCreate(
                    ['report_code' => 'JS-2026-0142'],
                    [
                        'user_id' => $warga->id,
                        'village_id' => $tebasKuala->id,
                        'latitude' => $tebasKuala->latitude + 0.0005,
                        'longitude' => $tebasKuala->longitude + 0.0005,
                        'water_level' => 'selutut',
                        'description' => 'Genangan di sekitar jalan utama desa masih setinggi lutut.',
                        'ai_extracted_json' => ['dusun' => 'Belum diketahui', 'rt_rw' => 'Belum diketahui'],
                        'is_duplicate_suspected' => true,
                        'status' => FloodReport::STATUS_MENUNGGU,
                    ]
                );
            }
        }

        // 6 Posko Evakuasi Resmi Kabupaten Sambas
        $officialPosts = [
            [
                'name' => 'Gedung Serbaguna Kantor Camat Sambas',
                'kecamatan' => 'Sambas',
                'desa' => 'Dalam Kaum',
                'address' => 'Jl. Pembangunan No. 12, Sambas',
                'phone' => '0562-392112',
                'capacity' => 250,
                'occupancy' => 85,
                'status' => 'aktif',
                'facilities_json' => ['Dapur Umum', 'Pos Kesehatan', 'MCK', 'Listrik Genset', 'Tenda Logistik'],
                'source_note' => '0.4 km dari Pusat Kecamatan',
                'latitude' => 1.3640,
                'longitude' => 109.3080,
            ],
            [
                'name' => 'Aula Pertemuan Kantor Desa Dalam Kaum',
                'kecamatan' => 'Sambas',
                'desa' => 'Dalam Kaum',
                'address' => 'Jl. Istana No. 04, Desa Dalam Kaum',
                'phone' => '0812-5678-9011',
                'capacity' => 150,
                'occupancy' => 30,
                'status' => 'aktif',
                'facilities_json' => ['Dapur Umum', 'MCK', 'Ruang Ramah Anak', 'Tikar & Selimut'],
                'source_note' => '0.8 km dari Dermaga Sambas',
                'latitude' => 1.3625,
                'longitude' => 109.3042,
            ],
            [
                'name' => 'Gedung Serbaguna Tebas Kuala',
                'kecamatan' => 'Tebas',
                'desa' => 'Tebas Kuala',
                'address' => 'Jl. Raya Tebas No. 45, Tebas Kuala',
                'phone' => '0562-371089',
                'capacity' => 200,
                'occupancy' => 45,
                'status' => 'aktif',
                'facilities_json' => ['Dapur Umum', 'Pos Kesehatan', 'MCK', 'Ambulans Siaga'],
                'source_note' => '0.6 km dari Pasar Tebas',
                'latitude' => 1.2210,
                'longitude' => 109.1670,
            ],
            [
                'name' => 'GOR Pemangkat Kota',
                'kecamatan' => 'Pemangkat',
                'desa' => 'Pemangkat Kota',
                'address' => 'Jl. Sejahtera No. 88, Pemangkat Kota',
                'phone' => '0562-241012',
                'capacity' => 300,
                'occupancy' => 110,
                'status' => 'aktif',
                'facilities_json' => ['Dapur Umum', 'Pos Kesehatan', 'MCK', 'Gudang Logistik BPBD'],
                'source_note' => '1.2 km dari Pelabuhan Pemangkat',
                'latitude' => 1.1790,
                'longitude' => 108.9750,
            ],
            [
                'name' => 'Gedung Pertemuan Serbaguna Teluk Keramat',
                'kecamatan' => 'Teluk Keramat',
                'desa' => 'Sekura',
                'address' => 'Jl. Raya Sekura No. 15, Teluk Keramat',
                'phone' => '0852-4567-8901',
                'capacity' => 180,
                'occupancy' => 20,
                'status' => 'aktif',
                'facilities_json' => ['Dapur Umum', 'MCK', 'Pos Kesehatan', 'Air Bersih'],
                'source_note' => '0.5 km dari Kantor Camat Teluk Keramat',
                'latitude' => 1.4850,
                'longitude' => 109.2150,
            ],
            [
                'name' => 'Balai Pertemuan Warga Semparuk',
                'kecamatan' => 'Semparuk',
                'desa' => 'Semparuk',
                'address' => 'Jl. Pendidikan No. 02, Semparuk',
                'phone' => '0813-9876-5432',
                'capacity' => 140,
                'occupancy' => 0,
                'status' => 'aktif',
                'facilities_json' => ['MCK', 'Listrik Genset', 'Pos Kesehatan'],
                'source_note' => '0.3 km dari Simpang Empat Semparuk',
                'latitude' => 1.2134,
                'longitude' => 109.0888,
            ],
        ];

        foreach ($officialPosts as $posko) {
            $v = $villagesByName[strtolower($posko['kecamatan'] . '|' . $posko['desa'])] ?? $pemangkatKota;
            if (! $v) {
                continue;
            }
            EvacuationPost::updateOrCreate(
                ['name' => $posko['name'], 'village_id' => $v->id],
                [
                    'address' => $posko['address'],
                    'phone' => $posko['phone'],
                    'latitude' => $posko['latitude'],
                    'longitude' => $posko['longitude'],
                    'capacity' => $posko['capacity'],
                    'occupancy' => $posko['occupancy'],
                    'status' => $posko['status'],
                    'source_note' => $posko['source_note'],
                    'facilities_json' => $posko['facilities_json'],
                    'updated_by' => $bpbd?->id,
                ]
            );
        }

        // Kandidat fasilitas evakuasi dari OSM paket data
        foreach ($osmSeed as $fac) {
            $v = $villagesByName[strtolower($fac['kecamatan'] . '|' . $fac['desa'])] ?? $pemangkatKota;
            if (! $v) {
                continue;
            }
            EvacuationPost::firstOrCreate(
                ['name' => $fac['name'], 'village_id' => $v->id],
                [
                    'latitude' => $fac['latitude'],
                    'longitude' => $fac['longitude'],
                    'capacity' => $fac['capacity'],
                    'occupancy' => $fac['occupancy'],
                    'status' => $fac['status'],
                    'updated_by' => $bpbd?->id,
                ]
            );
        }

        // Metadata model Random Forest riil dari olahan paket data
        if (! empty($modelMeta['version'])) {
            SusceptibilityModel::updateOrCreate(
                ['version' => $modelMeta['version']],
                [
                    'algorithm' => $modelMeta['algorithm'],
                    'trained_at' => $modelMeta['trained_at'],
                    'dataset_info' => $modelMeta['dataset_info'],
                    'input_variables_json' => $modelMeta['input_variables_json'],
                    'metrics_json' => $modelMeta['metrics_json'],
                    'feature_importance_json' => $modelMeta['feature_importance_json'],
                    'layer_file_path' => $modelMeta['layer_file_path'],
                    'status' => 'published',
                    'published_by' => $bpbd?->id,
                    'published_at' => now(),
                ]
            );
        }

        AuditLog::firstOrCreate(
            ['action' => 'seed_paket_data', 'description' => 'Import 19 kecamatan, 193 desa, observasi BMKG, dan model kerawanan awal'],
            ['user_id' => $bpbd?->id]
        );
    }
}
