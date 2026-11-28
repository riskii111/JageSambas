# JageSambas

Aplikasi WebGIS mitigasi, pemantauan kerawanan spasial, dan pelaporan kejadian banjir Kabupaten Sambas berbasis **Laravel 12** + **PostgreSQL/PostGIS** (dengan dukungan *fallback* SQLite lokal).

## Struktur Repositori Publik
- `web/` — Aplikasi web responsif Laravel (Desktop & Mobile) dengan 4 role (`Publik`, `Warga`, `Operator Desa`, `Admin BPBD`), migrasi spasial PostGIS, seeder 19 kecamatan & 193 desa, layer peta kerawanan MapLibre, scheduler prakiraan BMKG, serta pengujian RBAC & privasi.

---

## Panduan Setup Tim (Riski, Hanan & Dea)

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

### 2. Aktifkan Driver PostgreSQL di PHP (XAMPP)
Agar Laravel dapat terhubung ke database Cloud PostgreSQL + PostGIS (Supabase):
1. Buka file `C:\xampp\php\php.ini`.
2. Cari dan hapus tanda titik koma (`;`) di depan dua baris berikut:
   ```ini
   extension=pdo_pgsql
   extension=pgsql
   ```
3. Simpan file lalu buka ulang terminal.

### 3. Konfigurasi `.env` (Koneksi Cloud Supabase PostGIS Bersama)
```powershell
cd web
copy .env.example .env
composer install
php artisan key:generate
php artisan storage:link
```
Lalu buka `web/.env` dan sesuaikan bagian database memakai kredensial **Session Pooler (port 5432)** Supabase tim *(minta password database tim di grup)*:
```env
DB_CONNECTION=pgsql
DB_HOST=HOST_SESSION_POOLER_SUPABASE
DB_PORT=5432
DB_DATABASE=postgres
DB_USERNAME=postgres.PROJECT_REF
DB_PASSWORD=[PASSWORD-DATABASE-TIM]
DB_SSLMODE=require
```

> **Penting:** Karena database Supabase dipakai bersama, **jangan** menjalankan `php artisan migrate:fresh --seed` lagi ke database cloud jika migrasi awal sudah terisi (kecuali tim sepakat melakukan reset data bersama). Langsung jalankan aplikasi:
```powershell
php artisan serve
```
Buka di browser: `http://127.0.0.1:8000`

*(Untuk pengembangan offline sepenuhnya, `web/.env` bisa diarahkan sementara ke `DB_CONNECTION=sqlite` dan menjalankan `php artisan migrate:fresh --seed` pada `database/database.sqlite` lokal.)*

### 4. Sinkronisasi Cuaca BMKG & Pengujian Otomatis
- Mengambil prakiraan cuaca 193 desa dari API BMKG (terjadwal otomatis tiap 3 jam):
  ```powershell
  php artisan jagesambas:fetch-bmkg
  ```
- Menjalankan seluruh pengujian (aman memakai SQLite `:memory:` sesuai `phpunit.xml`, tidak mengubah isi Supabase):
  ```powershell
  php artisan test
  ```

### 5. Daftar 3 Akun Demo (Password: `password`)
- **Warga Pelapor:** `warga@jagesambas.test`
- **Operator Desa (Tebas Kuala):** `operator.tebas@jagesambas.test`
- **Admin BPBD (Kab. Sambas):** `bpbd@jagesambas.test`

*(Role **Publik** dapat langsung membuka `http://127.0.0.1:8000` tanpa login.)*
