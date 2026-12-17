<?php

namespace App\Console\Commands;

use App\Models\FloodReport;
use App\Models\User;
use App\Models\Village;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class SeedDemoAccountsCommand extends Command
{
    protected $signature = 'jagesambas:seed-demo
                            {--password= : Kata sandi akun pengujian (wajib >= 8 karakter saat APP_ENV=production)}
                            {--with-samples : Sertakan 2 contoh laporan banjir awal di Desa Tebas Kuala}';

    protected $description = 'Membuat atau memperbarui 3 akun pengujian (Warga, Operator Desa, Admin BPBD) untuk pengujian lokal maupun VPS produksi.';

    public function handle(): int
    {
        $tebasKuala = Village::where('code_adm4', '61.01.04.2001')->first()
            ?? Village::whereRaw('LOWER(name) = ?', ['tebas kuala'])->first()
            ?? Village::first();

        if (! $tebasKuala) {
            $this->error('Tabel desa masih kosong. Jalankan "php artisan db:seed --force" terlebih dahulu.');

            return self::FAILURE;
        }

        $password = trim((string) ($this->option('password') ?? ''));

        if (app()->isProduction()) {
            if ($password === '' || strlen($password) < 8) {
                $this->error('Di mode produksi (APP_ENV=production), opsi --password wajib diisi minimal 8 karakter.');

                return self::FAILURE;
            }
        } elseif ($password === '') {
            $password = 'password';
        }

        $operatorOfficerId = 'OPD-' . ($tebasKuala->code_adm4 ?: '61.01.04.2001');
        $bpbdOfficerId = 'PUSDALOPS-6101-001';

        $warga = User::updateOrCreate(
            ['email' => 'warga@jagesambas.test'],
            [
                'name' => 'Ahmad Fauzan (Warga)',
                'phone' => '085245108821',
                'role' => User::ROLE_WARGA,
                'officer_id' => null,
                'village_id' => $tebasKuala->id,
                'password' => $password,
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
                'officer_id' => $operatorOfficerId,
                'village_id' => $tebasKuala->id,
                'password' => $password,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'bpbd@jagesambas.test'],
            [
                'name' => 'Rina Mariana (Pusdalops BPBD)',
                'phone' => '085233334444',
                'role' => User::ROLE_ADMIN_BPBD,
                'officer_id' => $bpbdOfficerId,
                'village_id' => null,
                'password' => $password,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        if ($this->option('with-samples')) {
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
                    'latitude' => (float) $tebasKuala->latitude + 0.0005,
                    'longitude' => (float) $tebasKuala->longitude + 0.0005,
                    'water_level' => 'selutut',
                    'description' => 'Genangan di sekitar jalan utama desa masih setinggi lutut.',
                    'ai_extracted_json' => ['dusun' => 'Belum diketahui', 'rt_rw' => 'Belum diketahui'],
                    'is_duplicate_suspected' => true,
                    'status' => FloodReport::STATUS_MENUNGGU,
                ]
            );
        }

        Cache::flush();

        $this->info('3 akun pengujian JageSambas berhasil disiapkan:');
        $this->table(
            ['Peran', 'Email', 'ID Petugas', 'Desa Tugas'],
            [
                ['Warga Pelapor', 'warga@jagesambas.test', '-', $tebasKuala->name],
                ['Operator Desa', 'operator.tebas@jagesambas.test', $operatorOfficerId, $tebasKuala->name],
                ['Admin BPBD', 'bpbd@jagesambas.test', $bpbdOfficerId, 'Kabupaten Sambas'],
            ]
        );

        return self::SUCCESS;
    }
}
