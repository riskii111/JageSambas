<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\District;
use App\Models\EvacuationPost;
use App\Models\FloodReport;
use App\Models\SusceptibilityModel;
use App\Models\User;
use App\Models\Village;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $locations = [
            [
                'district' => ['code' => '61.01.02', 'name' => 'Tebas'],
                'village' => [
                    'code_adm4' => '61.01.02.2001',
                    'name' => 'Tebas Kuala',
                    'is_coastal' => false,
                    'susceptibility_level' => 'tinggi',
                    'official_alert_status' => 'waspada',
                    'weather_summary' => 'Hujan Sedang (Contoh Data BMKG)',
                    'tide_summary' => null,
                    'latitude' => 1.2189,
                    'longitude' => 109.1695,
                ],
            ],
            [
                'district' => ['code' => '61.01.05', 'name' => 'Pemangkat'],
                'village' => [
                    'code_adm4' => '61.01.05.2001',
                    'name' => 'Pemangkat Kota',
                    'is_coastal' => true,
                    'susceptibility_level' => 'tinggi',
                    'official_alert_status' => 'siaga',
                    'weather_summary' => 'Hujan Lebat (Contoh Data BMKG)',
                    'tide_summary' => 'Pasang Naik (Contoh BIG — Pesisir)',
                    'latitude' => 1.1764,
                    'longitude' => 108.9725,
                ],
            ],
            [
                'district' => ['code' => '61.01.01', 'name' => 'Sambas'],
                'village' => [
                    'code_adm4' => '61.01.01.2002',
                    'name' => 'Dalam Kaum',
                    'is_coastal' => false,
                    'susceptibility_level' => 'sedang',
                    'official_alert_status' => 'normal',
                    'weather_summary' => 'Berawan',
                    'tide_summary' => null,
                    'latitude' => 1.3625,
                    'longitude' => 109.3042,
                ],
            ],
            [
                'district' => ['code' => '61.01.14', 'name' => 'Jawai Selatan'],
                'village' => [
                    'code_adm4' => '61.01.14.2001',
                    'name' => 'Matang Terap',
                    'is_coastal' => true,
                    'susceptibility_level' => 'tinggi',
                    'official_alert_status' => 'waspada',
                    'weather_summary' => null, // Uji tampilan fallback "Informasi belum tersedia"
                    'tide_summary' => null,
                    'latitude' => 1.4882,
                    'longitude' => 109.0641,
                ],
            ],
            [
                'district' => ['code' => '61.01.11', 'name' => 'Semparuk'],
                'village' => [
                    'code_adm4' => '61.01.11.2001',
                    'name' => 'Semparuk',
                    'is_coastal' => false,
                    'susceptibility_level' => 'sedang',
                    'official_alert_status' => 'normal',
                    'weather_summary' => 'Hujan Ringan',
                    'tide_summary' => null,
                    'latitude' => 1.2134,
                    'longitude' => 109.0888,
                ],
            ],
        ];

        $villagesByName = [];
        foreach ($locations as $row) {
            $district = District::firstOrCreate(
                ['code' => $row['district']['code']],
                ['name' => $row['district']['name']]
            );
            $village = Village::firstOrCreate(
                ['code_adm4' => $row['village']['code_adm4']],
                array_merge($row['village'], [
                    'district_id' => $district->id,
                    'weather_fetched_at' => $row['village']['weather_summary'] ? now() : null,
                ])
            );
            $villagesByName[$village->name] = $village;
        }

        $tebasKuala = $villagesByName['Tebas Kuala'];
        $pemangkatKota = $villagesByName['Pemangkat Kota'];

        // 3 Akun Demo (password semua akun: "password")
        $warga = User::firstOrCreate(
            ['email' => 'warga@jagesambas.test'],
            [
                'name' => 'Ahmad Fauzan (Warga)',
                'phone' => '085245108821',
                'role' => User::ROLE_WARGA,
                'village_id' => $tebasKuala->id,
                'password' => 'password',
                'is_active' => true,
            ]
        );

        $operatorTebas = User::firstOrCreate(
            ['email' => 'operator.tebas@jagesambas.test'],
            [
                'name' => 'Hendra Saputra (Operator Tebas Kuala)',
                'phone' => '085211112222',
                'role' => User::ROLE_OPERATOR_DESA,
                'village_id' => $tebasKuala->id,
                'password' => 'password',
                'is_active' => true,
            ]
        );

        $bpbd = User::firstOrCreate(
            ['email' => 'bpbd@jagesambas.test'],
            [
                'name' => 'Rina Mariana (Pusdalops BPBD)',
                'phone' => '085233334444',
                'role' => User::ROLE_ADMIN_BPBD,
                'village_id' => null,
                'password' => 'password',
                'is_active' => true,
            ]
        );

        // 3 Contoh Laporan
        FloodReport::firstOrCreate(
            ['report_code' => 'JS-2026-0140'],
            [
                'user_id' => $warga->id,
                'village_id' => $tebasKuala->id,
                'latitude' => 1.2194,
                'longitude' => 109.1702,
                'water_level' => 'selutut',
                'description' => 'Air menggenangi ruas jalan utama depan SDN 02 Dusun Mekar Jaya sejak subuh.',
                'ai_extracted_json' => [
                    'dusun' => 'Mekar Jaya',
                    'rt_rw' => '03/01',
                    'tinggi_genangan' => 'Selutut (~45 cm)',
                ],
                'is_duplicate_suspected' => false,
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
                'latitude' => 1.2196,
                'longitude' => 109.1704,
                'water_level' => 'selutut',
                'description' => 'Genangan di sekitar pertigaan Dusun Mekar Jaya masih setinggi lutut orang dewasa.',
                'ai_extracted_json' => [
                    'dusun' => 'Mekar Jaya',
                    'rt_rw' => 'Belum diketahui',
                    'tinggi_genangan' => 'Selutut (~45 cm)',
                ],
                'is_duplicate_suspected' => true,
                'status' => FloodReport::STATUS_MENUNGGU,
            ]
        );

        FloodReport::firstOrCreate(
            ['report_code' => 'JS-2026-0143'],
            [
                'user_id' => $warga->id,
                'village_id' => $pemangkatKota->id,
                'latitude' => 1.1768,
                'longitude' => 108.9731,
                'water_level' => 'sepinggang',
                'description' => 'Air pasang laut bersamaan hujan deras masuk ke halaman rumah warga.',
                'ai_extracted_json' => [
                    'dusun' => 'Belum diketahui',
                    'rt_rw' => 'Belum diketahui',
                    'tinggi_genangan' => 'Sepinggang (~80 cm)',
                ],
                'is_duplicate_suspected' => false,
                'status' => FloodReport::STATUS_DITINJAU,
            ]
        );

        // 2 Posko Evakuasi
        EvacuationPost::firstOrCreate(
            ['name' => 'Balai Desa Tebas Kuala', 'village_id' => $tebasKuala->id],
            [
                'latitude' => 1.2210,
                'longitude' => 109.1670,
                'capacity' => 120,
                'occupancy' => 45,
                'status' => 'aktif',
                'updated_by' => $operatorTebas->id,
            ]
        );

        EvacuationPost::firstOrCreate(
            ['name' => 'GOR Pemangkat Kota', 'village_id' => $pemangkatKota->id],
            [
                'latitude' => 1.1790,
                'longitude' => 108.9750,
                'capacity' => 200,
                'occupancy' => 80,
                'status' => 'aktif',
                'updated_by' => $bpbd->id,
            ]
        );

        // 2 Versi Model ML (Data Contoh Placeholder hingga training data dosen selesai)
        SusceptibilityModel::firstOrCreate(
            ['version' => 'RF-v1.2'],
            [
                'algorithm' => 'Random Forest Classifier',
                'metrics_json' => [
                    'note' => 'Data placeholder pengembangan — nilai evaluasi asli akan diisi setelah training dataset dosen.',
                    'status_validasi' => 'Menunggu dataset final',
                ],
                'feature_importance_json' => [
                    'Jarak Sungai' => 34,
                    'Elevasi (DEM)' => 28,
                    'Tutupan Lahan' => 18,
                    'Kemiringan Lereng' => 12,
                    'Curah Hujan Historis' => 8,
                ],
                'status' => 'published',
                'published_by' => $bpbd->id,
                'published_at' => now()->subDay(),
            ]
        );

        SusceptibilityModel::firstOrCreate(
            ['version' => 'RF-v1.3-draft'],
            [
                'algorithm' => 'Random Forest vs XGBoost (Kandidat)',
                'metrics_json' => [
                    'note' => 'Draft kandidat layer baru siap ditinjau BPBD sebelum dipublikasikan.',
                    'status_validasi' => 'Draft prapublikasi',
                ],
                'feature_importance_json' => [
                    'Jarak Sungai' => 35,
                    'Elevasi (DEM)' => 27,
                    'Tutupan Lahan' => 19,
                    'Kemiringan Lereng' => 11,
                    'Curah Hujan Historis' => 8,
                ],
                'status' => 'draft',
            ]
        );

        AuditLog::firstOrCreate(
            ['action' => 'seed_initial_data', 'description' => 'Inisialisasi data awal kerangka JageSambas'],
            ['user_id' => $bpbd->id]
        );
    }
}
