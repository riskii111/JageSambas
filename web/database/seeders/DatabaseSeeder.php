<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\District;
use App\Models\EvacuationPost;
use App\Models\FloodReport;
use App\Models\SusceptibilityModel;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageFloodImpact;
use App\Models\WeatherObservation;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $dataDir = public_path('data');
        $villagesSeedPath = is_file(database_path('seeders/data/villages_seed.json'))
            ? database_path('seeders/data/villages_seed.json')
            : $dataDir . '/villages_seed.json';
        $villagesSeed = json_decode((string) file_get_contents($villagesSeedPath), true) ?: [];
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
                    'population_total' => $dSeed['population_total'] ?? null,
                    'disability_total' => $dSeed['disability_total'] ?? null,
                    'das_zone' => $dSeed['das_zone'] ?? null,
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

        // Bersihkan posko placeholder demo lama agar database tim seragam memakai posko resmi Renkon + OSM
        EvacuationPost::whereIn('name', [
            'Gedung Serbaguna Kantor Camat Sambas',
            'Aula Pertemuan Kantor Desa Dalam Kaum',
            'Gedung Serbaguna Tebas Kuala',
            'GOR Pemangkat Kota',
            'Gedung Pertemuan Serbaguna Teluk Keramat',
            'Balai Pertemuan Warga Semparuk',
            'Balai Desa Tebas Kuala',
        ])->delete();

        // 14 Titik GPS Posko Resmi Renkon Banjir BPBD Kab. Sambas 2026-2028 (Hal. 68-69)
        $officialPosts = [
            [
                'code_adm4' => '61.01.01.2001',
                'name' => 'Pos Komando PDB — Kantor BPBD Kabupaten Sambas',
                'post_category' => 'Pos Komando',
                'latitude' => 1.363290,
                'longitude' => 109.325049,
                'capacity' => 200,
                'access_mode' => 'Pusat Komando Darat & Radio VHF 145,100 MHz',
                'facilities_json' => ['Pusat Komando PDB', 'Radio VHF 145,100 MHz', 'Koordinasi Pusdalops'],
            ],
            [
                'code_adm4' => '61.01.01.2001',
                'name' => 'Pos Pendamping — Aula Kantor Bupati Sambas',
                'post_category' => 'Pos Pendamping',
                'latitude' => 1.360281,
                'longitude' => 109.328706,
                'capacity' => 250,
                'access_mode' => 'Kendaraan Darat (Jalan Pembangunan No. 82)',
                'facilities_json' => ['Pos Pendamping', 'Koordinasi Lintas Sektor', 'Ruang Logistik'],
            ],
            [
                'code_adm4' => '61.01.06.2005',
                'name' => 'Pos Pendukung — Dermaga Sejangkung',
                'post_category' => 'Pos Pendukung (Dermaga Air)',
                'latitude' => 1.436245,
                'longitude' => 109.316441,
                'capacity' => 120,
                'access_mode' => 'Perahu Karet / Bandong / Speedboat',
                'facilities_json' => ['Dermaga Evakuasi Air', 'Perahu Karet / Speedboat', 'Area Sandar'],
            ],
            [
                'code_adm4' => '61.01.01.2001',
                'name' => 'Pos Pendukung — Dermaga Wisata Sambas',
                'post_category' => 'Pos Pendukung (Dermaga Air)',
                'latitude' => 1.362765,
                'longitude' => 109.314489,
                'capacity' => 120,
                'access_mode' => 'Perahu Karet / Bandong / Speedboat',
                'facilities_json' => ['Dermaga Evakuasi Air', 'Perahu Karet / Speedboat', 'Area Sandar'],
            ],
            [
                'code_adm4' => '61.01.10.2005',
                'name' => 'Gereja Katolik Stasi Santo Benediktus, Tebuah Seraub',
                'post_category' => 'Pos Lapangan',
                'latitude' => 1.104023,
                'longitude' => 109.520398,
                'capacity' => 150,
                'access_mode' => 'Kendaraan Darat (Truk / Pick Up / Motor Trail)',
                'facilities_json' => ['Pos Lapangan', 'Penampungan Sementara', 'Akses Darat'],
            ],
            [
                'code_adm4' => '61.01.04.2012',
                'name' => 'Gedung Olahraga Sungai Kelambu',
                'post_category' => 'Pos Lapangan',
                'latitude' => 1.175074,
                'longitude' => 109.124792,
                'capacity' => 180,
                'access_mode' => 'Perahu Lokal / Perahu Karet / Kendaraan Darat',
                'facilities_json' => ['Pos Lapangan', 'Penampungan Sementara', 'Koordinasi Evakuasi'],
            ],
            [
                'code_adm4' => '61.01.04.2012',
                'name' => 'SD Negeri 9 Sungai Kelambu',
                'post_category' => 'Pos Lapangan',
                'latitude' => 1.186299,
                'longitude' => 109.129730,
                'capacity' => 140,
                'access_mode' => 'Perahu Lokal / Perahu Karet / Kendaraan Darat',
                'facilities_json' => ['Pos Lapangan', 'Penampungan Sementara', 'Koordinasi Evakuasi'],
            ],
            [
                'code_adm4' => '61.01.04.2016',
                'name' => 'Gedung Olahraga Batu Makjage',
                'post_category' => 'Pos Lapangan',
                'latitude' => 1.163353,
                'longitude' => 109.158960,
                'capacity' => 160,
                'access_mode' => 'Perahu Lokal / Perahu Karet / Kendaraan Darat',
                'facilities_json' => ['Pos Lapangan', 'Penampungan Sementara', 'Koordinasi Evakuasi'],
            ],
            [
                'code_adm4' => '61.01.04.2016',
                'name' => 'MIN 3 Sebebal (Batu Makjage)',
                'post_category' => 'Pos Lapangan',
                'latitude' => 1.167503,
                'longitude' => 109.164231,
                'capacity' => 130,
                'access_mode' => 'Perahu Lokal / Perahu Karet / Kendaraan Darat',
                'facilities_json' => ['Pos Lapangan', 'Penampungan Sementara', 'Koordinasi Evakuasi'],
            ],
            [
                'code_adm4' => '61.01.04.2018',
                'name' => 'SD Negeri 14 Pelanjau (Bukit Segoler)',
                'post_category' => 'Pos Lapangan',
                'latitude' => 1.137395,
                'longitude' => 109.149720,
                'capacity' => 140,
                'access_mode' => 'Perahu Lokal / Perahu Karet / Kendaraan Darat',
                'facilities_json' => ['Pos Lapangan', 'Penampungan Sementara', 'Koordinasi Evakuasi'],
            ],
            [
                'code_adm4' => '61.01.04.2018',
                'name' => 'Rumah Adat Dayak Pelanjau (Bukit Segoler)',
                'post_category' => 'Pos Lapangan',
                'latitude' => 1.133231,
                'longitude' => 109.151912,
                'capacity' => 120,
                'access_mode' => 'Perahu Lokal / Perahu Karet / Kendaraan Darat',
                'facilities_json' => ['Pos Lapangan', 'Penampungan Sementara', 'Koordinasi Evakuasi'],
            ],
            [
                'code_adm4' => '61.01.06.2012',
                'name' => 'Kantor Desa Sepantai',
                'post_category' => 'Pos Lapangan',
                'latitude' => 1.301344,
                'longitude' => 109.554703,
                'capacity' => 150,
                'access_mode' => 'Perahu Lokal / Perahu Karet / Speedboat',
                'facilities_json' => ['Pos Lapangan', 'Penampungan Sementara', 'Akses Sungai'],
            ],
            [
                'code_adm4' => '61.01.06.2011',
                'name' => "SDN 12 Semakuan (Semanga')",
                'post_category' => 'Pos Lapangan',
                'latitude' => 1.405655,
                'longitude' => 109.474434,
                'capacity' => 160,
                'access_mode' => 'Perahu Lokal / Perahu Karet / Speedboat',
                'facilities_json' => ['Pos Lapangan', 'Penampungan Sementara', 'Akses Sungai'],
            ],
            [
                'code_adm4' => '61.01.07.2015',
                'name' => 'IP2TP Selakau (Gayung Bersambut)',
                'post_category' => 'Pos Lapangan',
                'latitude' => 1.013362,
                'longitude' => 108.983505,
                'capacity' => 180,
                'access_mode' => 'Evakuasi Darat Menjauhi Pantai & Muara',
                'facilities_json' => ['Pos Lapangan', 'Penampungan Sementara', 'Zona Pesisir'],
            ],
        ];

        foreach ($officialPosts as $posko) {
            $v = $villagesByAdm4[$posko['code_adm4']] ?? $pemangkatKota;
            if (! $v) {
                continue;
            }
            EvacuationPost::updateOrCreate(
                ['name' => $posko['name']],
                [
                    'village_id' => $v->id,
                    'post_category' => $posko['post_category'],
                    'latitude' => $posko['latitude'],
                    'longitude' => $posko['longitude'],
                    'capacity' => $posko['capacity'],
                    'occupancy' => 0,
                    'status' => 'aktif',
                    'access_mode' => $posko['access_mode'],
                    'source_note' => 'Renkon Banjir BPBD Kab. Sambas 2026–2028 (Hal. 68–69)',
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
            SusceptibilityModel::where('version', '!=', $modelMeta['version'])
                ->where('status', 'published')
                ->update(['status' => 'archived']);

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

        // Seed 8 kejadian resmi banjir BPBD Kab. Sambas (November 2026, status selesai/arsip)
        $exposurePath = $dataDir . '/bpbd_2026_exposure_and_events.json';
        if (is_file($exposurePath)) {
            $exposureData = json_decode((string) file_get_contents($exposurePath), true) ?: [];
            foreach ((array) ($exposureData['events_2026'] ?? []) as $ev) {
                $adm4 = trim((string) ($ev['code_adm4'] ?? ''));
                $evDate = trim((string) ($ev['event_date'] ?? ''));
                $v = $villagesByAdm4[$adm4] ?? null;
                if (! $v || $evDate === '') {
                    continue;
                }

                $alreadyExists = VillageFloodImpact::where('village_id', $v->id)
                    ->whereDate('impact_date', $evDate)
                    ->exists();

                if (! $alreadyExists) {
                    VillageFloodImpact::create([
                        'village_id' => $v->id,
                        'impact_date' => $evDate,
                        'affected_houses_count' => (int) ($ev['houses_flooded'] ?? 0),
                        'affected_kk_count' => (int) ($ev['kk_affected'] ?? 0),
                        'affected_people_count' => 0,
                        'evacuees_count' => 0,
                        'status' => VillageFloodImpact::STATUS_SELESAI,
                        'notes' => 'Rekap resmi kejadian banjir BPBD Kab. Sambas (per 27 Nov 2026)',
                        'recorded_by' => $bpbd?->id,
                        'resolved_at' => '2026-11-27 17:00:00',
                        'resolved_by' => $bpbd?->id,
                    ]);
                }
            }
        }

        AuditLog::firstOrCreate(
            ['action' => 'seed_paket_data', 'description' => 'Import 19 kecamatan, 193 desa, observasi BMKG, dan model kerawanan awal'],
            ['user_id' => $bpbd?->id]
        );

        Cache::flush();
    }
}
