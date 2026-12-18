# JageSambas

**Situs Produksi Live:** **https://jagesambas.id**

Aplikasi **WebGIS & Sistem Peringatan Dini Banjir Kabupaten Sambas** berbasis **Laravel 12**, **PostgreSQL 16 + PostGIS** (dengan *fallback* SQLite lokal), **Tailwind CSS v4 (Vite)**, **MapLibre GL JS**, serta dukungan **PWA** (*Progressive Web App*) yang responsif di perangkat *mobile* maupun *desktop*.

Dirancang untuk mendigitalisasi alur kesiapsiagaan, pelaporan cepat warga, verifikasi perangkat desa, rute evakuasi berbasis kondisi jalan, hingga rekapitulasi dampak resmi **BPBD Kabupaten Sambas** secara transparan dan aman terhadap privasi (*non-PII* di area publik).

---

## Fitur Utama

1. **4 Peran & Kontrol Akses (RBAC Ketat):**
   - **Publik:** Landing page terpadu (`/`), peta kerawanan spasial 193 desa (`/peta`), direktori posko evakuasi (`/posko-evakuasi`), panduan keselamatan & kalkulator tas siaga (`/panduan-siaga`), overlay KRB resmi BPBD 2024–2028, riwayat kejadian banjir (2017–sekarang), prakiraan cuaca *real-time* non-blocking, pasang surut BIG Ina-Tide PMKT Pemangkat, banjir kiriman 3 hari ke depan, rute evakuasi jalan nyata (OSRM + penanda akses darat/perahu), & Asisten Siaga BPBD berbasis AI.
   - **Warga:** Lapor banjir cepat 1–3 foto (`/lapor`) dengan deteksi desa otomatis, pratinjau peta interaktif, **auto-simpan draft offline** (`localStorage`) jika sinyal lapangan terputus, pelacakan status laporan (`/laporan-saya`), serta pusat notifikasi + Web Push (`/notifikasi`).
   - **Operator Desa (Terkunci 1 Desa Tugas):** Antrean verifikasi laporan warga (termasuk estimasi kedalaman terukur), manajemen posko evakuasi desa, pembaruan **Status Akses Jalan** (`Darat Lancar` / `Akses Terbatas` / `Wajib Perahu`), **Profil Kelompok Rentan Non-PII**, catatan **Dampak Banjir Per Tanggal** (`Rumah`, `KK`, `Jiwa`, `Pengungsi`, `Aktif` / `Selesai Surut`), filter periode (`Hari Ini`, `7 Hari`, `Bulan Ini`, `Tahun Ini`, `Semua`), Cetak Kop Resmi (`/desa/riwayat-rekap`), & Ekspor **CSV / Excel (`.xlsx`) 2 sheet**.
   - **Admin BPBD (Kabupaten Sambas):** Dashboard komando Pusdalops, peta pemantauan kabupaten, penetapan status siaga resmi (`Normal`, `Waspada`, `Siaga`, `Awas`), broadcast peringatan dini massal (Email + Web Push VAPID + Queue Worker), manajemen akun petugas & audit log, manajemen model AI, koreksi dampak per desa/tanggal, filter periode, & Ekspor **CSV / Excel (`.xlsx`) 2 sheet** tingkat kabupaten.

2. **Mesin Prediksi & Cuaca Berlapis:**
   - **Spasial Kerawanan:** Model Machine Learning (`RF-v2.0-FABDEM120m`) + overlay KRB BPBD 2024–2028 di 19 kecamatan & 193 desa.
   - **Banjir Kiriman (`t+1..t+3`):** Inferensi murni PHP dari model **LSTM-v1.1** menggunakan data debit sungai **Copernicus GloFAS v4** & curah hujan hulu DAS Sambas (dengan fallback baseline lokal otomatis jika offline).
   - **Ketahanan Cuaca:** Cache SWR lokal + **Live API BMKG** sebagai sumber utama + **Live Open-Meteo** otomatis sebagai cadangan (*Tier-2 Backup*) saat BMKG mengalami gangguan.
   - **Hidrologi & Pasang Surut:** Konstanta harmonik **BIG Ina-Tide PMKT Pemangkat** aktif dan slot **Pos Duga Air BWSK I** (siap diaktifkan via *feature flag* begitu data TMA resmi tersedia).

---

## Prasyarat Sistem

- **PHP 8.4+** dengan ekstensi aktif: `pdo_pgsql` / `pgsql` (untuk PostgreSQL/PostGIS) atau `pdo_sqlite` / `sqlite3` (lokal), `zip` (wajib untuk **Ekspor Excel `.xlsx`**), `gd`, `exif`, `mbstring`, `bcmath`, `openssl`.
- **Composer 2+**
- **Node.js 20+ & npm** (untuk build Vite + Tailwind CSS v4)

---

## Panduan Setup Lokal (Tim Pengembang: Riski, Hanan & Dea)

### 1. Clone & Buat Branch Kerja
```powershell
git clone https://github.com/riskii111/JageSambas.git
cd JageSambas

# Buat branch kerja masing-masing sebelum mengedit
git checkout -b feat/nama-fitur
```

### 2. Aktifkan Ekstensi PHP di `php.ini` (Windows / XAMPP)
Pastikan baris berikut tidak bertanda `;` di `C:\xampp\php\php.ini`:
```ini
extension=zip
extension=gd
extension=exif
extension=pdo_pgsql
extension=pgsql
extension=pdo_sqlite
extension=sqlite3
```

### 3. Instal Dependensi, Build Frontend & Konfigurasi `.env`
```powershell
cd web
copy .env.example .env
composer install
npm install
npm run build
php artisan key:generate
php artisan storage:link
php artisan jagesambas:generate-vapid-keys --write
```

### 4. Konfigurasi Database & Migrasi
- **Mode SQLite Lokal (Cepat / Offline):**
  Pastikan `DB_CONNECTION=sqlite` di `web/.env`, lalu jalankan:
  ```powershell
  php artisan migrate --seed
  ```
- **Mode PostgreSQL + PostGIS (Produksi / Docker):**
  Isi `DB_CONNECTION=pgsql`, `DB_HOST`, `DB_PORT=5432`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `DB_SSLMODE` pada `web/.env`.
  > **Penting:** Untuk database produksi atau bersama, jalankan **`php artisan migrate --force`** (jangan `migrate:fresh` kecuali sepakat reset data).

### 5. Jalankan Aplikasi & Pengetesan
```powershell
php artisan optimize:clear
php artisan serve
```
Buka di browser: `http://127.0.0.1:8000`

Jalankan seluruh rangkaian test otomatis (aman karena menggunakan SQLite `:memory:` di `phpunit.xml` — terverifikasi **147 passed / 3.377 assertions**):
```powershell
php artisan test
```

---

## Deployment Produksi (Docker 5 Kontainer + PostGIS)

Repositori sudah menyediakan `web/Dockerfile` dan [`docker-compose.yml`](./docker-compose.yml) untuk menjalankan stack produksi secara terpisah (`web`, `worker`, `scheduler`, `redis`, dan `db` PostGIS internal via profil `local-db`) di balik reverse proxy HTTPS (Caddy pada VPS `https://jagesambas.id`):

- **`web`:** Nginx + PHP-FPM 8.4 (otomatis menjalankan `storage:link`, cache konfigurasi/route/view, dan migrasi saat `RUN_MIGRATIONS=true`).
- **`worker`:** Menjalankan `php artisan queue:work` untuk sinkronisasi cuaca BMKG, pengiriman email OTP, dan broadcast BPBD massal.
- **`scheduler`:** Menjalankan `php artisan schedule:work` untuk 5 jadwal di [`web/routes/console.php`](./web/routes/console.php) (sinkron BMKG per 30 menit, LSTM GloFAS per 6 jam, auto-resolve laporan >72 jam per jam, BIG Tide mingguan, prune data harian).
- **`redis`:** Cache SWR, rate limiter, dan driver antrean `queue` / `session`.
- **`db` (`postgis/postgis:16-3.4`):** Basis data spasial PostGIS terisolasi di jaringan internal Docker (aktif dengan `--profile local-db`).

```bash
# Produksi VPS dengan PostGIS internal Docker (5 kontainer: web, worker, scheduler, redis, db)
docker compose --profile local-db up -d --build

# Atau jika menggunakan PostgreSQL + PostGIS eksternal terpisah
docker compose up -d --build
```

---

## Panduan Pengujian untuk Juri & Panitia

### A. Akun Pengujian 4 Peran
Login petugas (`Operator Desa` & `Admin BPBD`) **mewajibkan `ID Petugas`** selain email dan kata sandi.

| Peran | Email | ID Petugas *(Wajib untuk Petugas)* | Kata Sandi *(Lokal)* | Cakupan Uji |
| :--- | :--- | :--- | :--- | :--- |
| **Publik** | Tanpa login (`/` & `/peta`) | — | — | Landing page, peta kerawanan 193 desa (`/peta`), posko (`/posko-evakuasi`), panduan (`/panduan-siaga`) |
| **Warga Pelapor** | `warga@jagesambas.test` | — | `password` | Lapor banjir 1–3 foto, auto-simpan draft offline, pantau status |
| **Operator Desa** *(Tebas Kuala)* | `operator.tebas@jagesambas.test` | `OPD-61.01.04.2001` | `password` | Verifikasi laporan, update akses jalan/rentan/dampak, ekspor Excel (`.xlsx`) desa |
| **Admin BPBD** *(Kab. Sambas)* | `bpbd@jagesambas.test` | `PUSDALOPS-6101-001` | `password` | Dashboard komando, status siaga resmi, broadcast, ekspor Excel (`.xlsx`) kabupaten |

- **Pengujian Lokal (`APP_ENV=local`):** Ketiga akun dibuat otomatis oleh `php artisan migrate --seed`, dan tombol isi otomatis tersedia di halaman `/login`.
- **Server VPS Produksi (`APP_ENV=production`):** Tombol isi otomatis di `/login` disembunyikan demi keamanan. Administrator server cukup menjalankan 1 perintah untuk membuat/memperbarui 3 akun pengujian dengan kata sandi khusus:
  ```bash
  php artisan jagesambas:seed-demo --password="KataSandiAman#2026" --with-samples
  ```
  *(Kata sandi resmi untuk situs online disampaikan melalui dokumen pengumpulan lomba.)*

### B. Arahan Uji Lokasi / GPS untuk Penguji di Luar Kabupaten Sambas (mis. Semarang)
Peta, rute evakuasi jalan nyata, dan deteksi desa pada JageSambas dikhususkan untuk wilayah **Kabupaten Sambas, Kalimantan Barat**. Jika menguji dari luar Kab. Sambas:
1. **Cara Langsung di Peta (Tanpa Pengaturan Browser):** Klik langsung titik mana saja di area peta Kabupaten Sambas atau pilih desa melalui kolom pencarian (misalnya *Sebayan* atau *Tebas Kuala*), lalu tekan **Rute Posko** atau **Buka Detail Desa**.
2. **Simulasi GPS Browser (Untuk Menguji Tombol *"Lacak Lokasi Saya"*):** Di Google Chrome / Microsoft Edge tekan `F12` → menu `⋮` → **More tools** → **Sensors** → bagian **Location** pilih **Other...**, lalu arahkan koordinat ke wilayah Kabupaten Sambas dan sekitarnya (contoh titik: **Politeknik Negeri Sambas / Poltesa `1.382326, 109.317657`** atau **Desa Tebas Kuala `1.227875, 109.142292`**).

### C. Alur Uji Singkat (±3 Menit)
- **Publik (`/` & `/peta`):** Jelajahi ringkasan sistem di `/`, lalu buka `/peta` untuk cek layer kerawanan + KRB BPBD, klik salah satu desa untuk melihat cuaca *real-time*, pasang surut PMKT Pemangkat, banjir kiriman 3 hari (LSTM GloFAS), dan rute posko terdekat.
- **Warga (`/lapor`):** Kirim laporan banjir dengan foto + pratinjau titik desa otomatis (coba refresh halaman sebelum kirim untuk menguji fitur auto-simpan draft *offline*).
- **Operator Desa (`/desa/dashboard`):** Verifikasi laporan warga (`/desa/verifikasi`), perbarui Status Akses Jalan, Kelompok Rentan, dan Dampak Banjir Per Tanggal, lalu unduh laporan **Ekspor Excel (`.xlsx`)** di `/desa/riwayat-rekap`.
- **Admin BPBD (`/bpbd/dashboard`):** Tinjau ringkasan kabupaten, tetapkan status siaga resmi desa, uji pengiriman peringatan dini, dan unduh **Ekspor Excel (`.xlsx`)** tingkat kabupaten.
