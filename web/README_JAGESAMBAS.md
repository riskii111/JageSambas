# JageSambas — Kerangka Projek Web Laravel

Aplikasi web responsif untuk platform **JageSambas** (mitigasi, pelaporan warga, verifikasi desa, dan pusat kendali BPBD Kabupaten Sambas).

## 1. Cara Menjalankan Lokal
Masuk ke folder `e:\JageSambas\web`, lalu jalankan berurutan:

```powershell
composer install
php artisan key:generate
php artisan storage:link
php artisan migrate:fresh --seed
php artisan serve
```

Lalu buka browser di: `http://127.0.0.1:8000`

## 2. Daftar 3 Akun Demo (Password: `password`)
- **Warga Pelapor:** `warga@jagesambas.test`
- **Operator Desa (Tebas Kuala):** `operator.tebas@jagesambas.test`
- **Admin BPBD (Kab. Sambas):** `bpbd@jagesambas.test`

*(Catatan: Untuk role **Publik**, cukup buka `http://127.0.0.1:8000` tanpa login.)*

## 3. Peta File Penting untuk Tim (3 Anggota)
- **Publik & Peta WebGIS:** `app/Http/Controllers/PublicMapController.php`, `resources/views/public/map.blade.php`
- **Auth & Warga Pelapor:** `app/Http/Controllers/AuthController.php`, `CitizenReportController.php`, `resources/views/warga/`
- **Operator Desa (terkunci 1 desa):** `app/Http/Controllers/VillageOperatorController.php`, `resources/views/desa/`
- **Admin BPBD (Kabupaten):** `app/Http/Controllers/BpbdAdminController.php`, `resources/views/bpbd/`
- **RBAC & Database:** `app/Http/Middleware/EnsureUserHasRole.php`, `routes/web.php`, `database/migrations/`, `database/seeders/DatabaseSeeder.php`
- **Pengujian RBAC & Privasi:** `tests/Feature/JageSambasRbacTest.php`
