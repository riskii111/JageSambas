# JageSambas

Aplikasi web WebGIS mitigasi dan informasi kewaspadaan banjir untuk Kabupaten Sambas (dibangun menggunakan **Laravel 12**).

## Struktur Repositori
- `web/` — Aplikasi web responsif Laravel (mendukung tampilan Desktop, Android, dan iOS) lengkap dengan pembagian 4 role (`Publik`, `Warga`, `Operator Desa`, `Admin BPBD`), migrasi database, seeder data awal, dan pengujian RBAC.

---

## Panduan Tim (Riski, Hanan & Dea)

### 1. Clone & Buat Branch Sendiri
Jangan langsung edit di branch `main`. Clone repo lalu buat branch kerja masing-masing:

```powershell
git clone https://github.com/riskii111/JageSambas.git
cd JageSambas

# Contoh untuk Hanan:
git checkout -b feat/hanan-fitur

# Contoh untuk Dea:
git checkout -b feat/dea-fitur
```

### 2. Jalankan Projek Laravel Lokal
```powershell
cd web
copy .env.example .env
composer install
New-Item -ItemType File -Path database/database.sqlite -Force
php artisan key:generate
php artisan storage:link
php artisan migrate:fresh --seed
php artisan serve
```
Buka di browser: `http://127.0.0.1:8000`

### 3. Daftar 3 Akun Demo (Password: `password`)
- **Warga Pelapor:** `warga@jagesambas.test`
- **Operator Desa (Tebas Kuala):** `operator.tebas@jagesambas.test`
- **Admin BPBD (Kab. Sambas):** `bpbd@jagesambas.test`

*(Role **Publik** dapat langsung membuka `http://127.0.0.1:8000` tanpa login.)*
