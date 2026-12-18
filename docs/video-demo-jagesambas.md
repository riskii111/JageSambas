# Alur & Naskah Video Demo Website JageSambas

Dokumen ini berisi storyboard, alur adegan, dan naskah *voiceover* (VO) untuk video demo menyeluruh **JageSambas — WebGIS & Sistem Peringatan Dini Banjir Kabupaten Sambas**.

---

## 1. Ringkasan Produksi Video

| Aspek | Rekomendasi |
| :--- | :--- |
| **Total Durasi** | ±4 menit 30 detik (versi ringkas ±3 menit dengan mempercepat guliran tabel/daftar) |
| **Resolusi & Rasio** | Desktop `1920 × 1080` (16:9), ditambah sisipan singkat tampilan *responsive mobile* / PWA di penutup |
| **Alur Cerita** | Permasalahan lapangan → Fitur Publik → Pelaporan Warga (*offline-ready*) → Verifikasi Operator Desa → Komando Pusdalops Admin BPBD |
| **Akun Pengujian** | Gunakan akun lokal dari `php artisan migrate --seed` (atau `php artisan jagesambas:seed-demo`) |

---

## 2. Peta Alur Video (Storyboard Timeline)

| Babak | Durasi | Peran / Rute Utama | Fokus Fitur yang Ditampilkan |
| :--- | :--- | :--- | :--- |
| **1. Pembuka & Hook** | `00:00 – 00:25` | Peta Publik (`/`) | Konteks banjir 19 kec. / 193 desa di Kab. Sambas & pengenalan 4 peran JageSambas |
| **2. Peran Publik** | `00:25 – 01:30` | `/`, `/posko-evakuasi`, `/panduan-siaga` | Peta MapLibre multi-layer, cuaca BMKG/Open-Meteo, Ina-Tide BIG, LSTM GloFAS, Satelit Himawari & Windy, Rute Posko OSRM, Asisten Siaga BPBD |
| **3. Autentikasi & Warga** | `01:30 – 02:25` | `/register`, `/login`, `/lapor`, `/laporan-saya` | Registrasi 3 peran + OTP 6 digit, Login 2 tab + ID Petugas, Form Lapor Cepat 3 langkah, deteksi desa otomatis, **auto-simpan draft offline**, pantau status |
| **4. Operator Desa** | `02:25 – 03:20` | `/desa/dashboard`, `/desa/verifikasi`, `/desa/kesiapsiagaan`, `/desa/posko`, `/desa/riwayat-rekap` | Dashboard terkunci 1 desa, antrean verifikasi & notifikasi tindakan, update akses jalan/rentan Non-PII/dampak per tanggal, kelola posko, Cetak Kop Resmi & Ekspor Excel 2 sheet |
| **5. Admin BPBD** | `03:20 – 04:15` | `/bpbd/dashboard`, `/bpbd/kontrol-desa`, `/bpbd/peta`, `/bpbd/laporan`, `/bpbd/model-ai`, `/bpbd/operator`, `/bpbd/audit-log`, `/notifikasi` | Dashboard komando, Sinkron BMKG & LSTM, Grafik Historis 2017–2025, Kontrol Siaga 193 desa, Publikasi Model AI, Manajemen Akun & Audit Log, Broadcast Peringatan Dini (Email + Web Push) |
| **6. Penutup** | `04:15 – 04:30` | `/profil`, Tampilan Mobile PWA | Pengaturan profil & keamanan sandi, tombol Web Push HP, tampilan responsif PWA, ajakan penutup |

---

## 3. Naskah Lengkap Per Babak

### Babak 1 — Pembuka & Hook (`00:00 – 00:25`)

- **Rute:** `/` (`public.map`)
- **Aksi Layar / Visual:**
  - Tampilkan layar penuh **Peta Kerawanan Kab. Sambas** dengan poligon warna kerawanan di seluruh wilayah.
  - Lakukan zoom perlahan ke wilayah Kabupaten Sambas (Tebas / Sambas), lalu tampilkan teks pembuka.
- **Narasi (VO):**
  > "Kabupaten Sambas memiliki 19 kecamatan dan 193 desa dengan karakteristik banjir luapan sungai hingga pasang surut pesisir. Untuk menjembatani informasi lapangan dari warga ke pengambil keputusan secara cepat dan terverifikasi, kami membangun **JageSambas**—platform WebGIS peringatan dini dan pelaporan banjir berbasis 4 peran untuk Kabupaten Sambas."
- **Teks Layar / Callout:**
  `19 Kecamatan · 193 Desa · 4 Peran Terintegrasi`

---

### Babak 2 — Peran Publik: Peta Multi-Layer, Cuaca, Rute Posko & Asisten AI (`00:25 – 01:30`)

- **Rute:** `/`, `/posko-evakuasi`, `/panduan-siaga`
- **Aksi Layar / Visual:**
  1. Pada header `/`, cari desa di kolom pencarian (mis. *Tebas Kuala* atau *Sebayan*), lalu klik tombol **Deteksi Lokasi Saya (GPS)** (gunakan simulasi GPS Kab. Sambas).
  2. Ubah basemap **Default / Satelit**, buka dropdown **Layer Analisis**, lalu aktifkan bergantian overlay **Raster ML**, **KRB BPBD**, dan **Riwayat Banjir**, diikuti layer pendukung **Sungai** dan **Layer DAS**.
  3. Aktifkan toggle **Desa Banjir**, **Banjir**, dan **Posko**, lalu klik **Rute Posko Terdekat** hingga jalur rute jalan nyata (OSRM) dan info status akses jalan tampil di bawah peta.
  4. Arahkan kursor ke panel kanan: sorot **Ramalan Cuaca Real-Time**, **Pasang Surut · Ina-Tide BIG (PMKT Pemangkat)**, dan **Banjir Kiriman 3 Hari (LSTM · GloFAS)**.
  5. Klik **Satelit Himawari** untuk membuka modal pantauan: tunjukkan tab **Prakiraan Angin & Hujan Live** (Windy ECMWF), lalu pindah ke tab **Satelit Himawari-9 BMKG** beserta panduan warna awan kanal EH.
  6. Buka halaman **Info Posko & Evakuasi** (`/posko-evakuasi`), pilih filter kecamatan untuk menampilkan kapasitas & okupansi posko. Pindah sekilas ke **Panduan Siaga Banjir** (`/panduan-siaga`) menampilkan 3 fase mitigasi dan **Tas Siaga 72 Jam**.
  7. Klik tombol mengambang **Asisten Siaga BPBD**, tekan salah satu *quick chip* (mis. *"Posko Tebas & Sejangkung"* atau *"Ambang hujan Waspada–Awas?"*), dan tampilkan respons AI berbasis dokumen resmi.
- **Narasi (VO):**
  > "Tanpa perlu login, masyarakat dapat langsung mengakses Peta Publik JageSambas. Warga bisa mencari desa atau mendeteksi posisi GPS secara *real-time*, lalu menumpangkan layer kerawanan *Machine Learning*, KRB resmi BPBD 2024–2028, riwayat banjir sejak 2017, jaringan sungai, hingga batas DAS.
  >
  > Saat darurat, tombol **Rute Posko Terdekat** langsung menghitung jalur evakuasi jalan nyata melalui OSRM, lengkap dengan status akses darat atau kebutuhan perahu.
  >
  > Di panel kanan, sistem memadukan ramalan cuaca BMKG dengan cadangan Open-Meteo, pasang surut BIG Ina-Tide Pemangkat, prediksi banjir kiriman 3 hari ke depan berbasis LSTM dan Copernicus GloFAS v4, serta modal prakiraan angin Windy dan citra satelit Himawari-9 BMKG. Tersedia juga direktori **Info Posko & Evakuasi**, **Panduan Siaga Banjir**, dan **Asisten Siaga BPBD** yang merujuk dokumen KRB dan Renkon resmi."
- **Teks Layar / Callout:**
  `RF-v2.0 · KRB BPBD 2024–2028 · LSTM GloFAS t+1..t+3 · BIG Ina-Tide · Rute OSRM`

---

### Babak 3 — Autentikasi & Peran Warga Pelapor (`01:30 – 02:25`)

- **Rute:** `/register`, `/login`, `/lapor`, `/laporan-saya`
- **Aksi Layar / Visual:**
  1. Buka `/register` sekilas untuk memperlihatkan 3 tab peran (**Warga**, **Operator Desa**, **Admin BPBD**) beserta mekanisme **Verifikasi OTP 6 Digit** via email.
  2. Pindah ke `/login`, tunjukkan 2 tab: **Warga Pelapor** dan **Petugas Desa / BPBD** (sorot kolom wajib **ID Petugas Resmi** pada tab petugas). Masuk menggunakan akun **Warga Pelapor** (`warga@jagesambas.test`).
  3. Masuk ke menu **+ Lapor Banjir** (`/lapor`). Sorot strip **Panduan 3 Langkah Pelaporan**.
  4. Klik satu titik di dalam wilayah Kab. Sambas pada pratinjau peta interaktif (`#mini-map`) → tunjukkan nama desa terdeteksi otomatis dan koordinat GPS terisi. Isi Dusun/RT (opsional), pilih ketinggian air, unggah 1–3 foto genangan, lalu isi cerita/deskripsi.
  5. **Demo fitur unggulan:** Tekan **Refresh (`F5`)** browser sebelum menekan tombol kirim → tunjukkan banner biru **"Draft lokal tersimpan otomatis di perangkat ini"** dengan seluruh data formulir tetap utuh. Setelah itu, klik **Kirim Laporan**.
  6. Pindah ke **Riwayat Laporan** (`/laporan-saya`), buka detail salah satu laporan untuk memperlihatkan status verifikasi serta opsi perbaikan bila operator meminta revisi.
- **Narasi (VO):**
  > "Untuk menjaga integritas akses, JageSambas memisahkan jalur registrasi dan login warga serta petugas. Pendaftaran dilindungi verifikasi OTP 6 digit melalui email, sementara login petugas mewajibkan **ID Petugas Resmi**.
  >
  > Setelah masuk sebagai **Warga Pelapor**, pengguna menuju **Form Lapor Banjir Cepat**. Cukup ketuk lokasi di peta atau gunakan GPS, desa tujuan terdeteksi otomatis, lalu lengkapi tinggi air dan 1 hingga 3 foto lapangan.
  >
  > Keunggulan di kondisi sinyal lapangan yang tidak stabil adalah fitur **auto-simpan draft offline** via `localStorage`. Saat halaman dimuat ulang sebelum dikirim, draf laporan tetap aman tersimpan. Warga juga dapat memantau progres penanganan di halaman **Riwayat Laporan**."
- **Teks Layar / Callout:**
  `Verifikasi OTP 6 Digit · Deteksi Desa Otomatis · Auto-Simpan Draft Offline`

---

### Babak 4 — Peran Operator Desa (`02:25 – 03:20`)

- **Rute:** `/desa/dashboard`, `/desa/verifikasi`, `/desa/kesiapsiagaan`, `/desa/posko`, `/desa/riwayat-rekap`
- **Aksi Layar / Visual:**
  1. Keluar lalu masuk sebagai **Operator Desa Tebas Kuala** (`operator.tebas@jagesambas.test`, ID Petugas: `OPD-61.01.04.2001`).
  2. Tampilkan **Peta & Pantauan Desa** (`/desa/dashboard`): tunjukkan bahwa tampilan terkunci pada 1 desa tugas (*Desa Tebas Kuala*), sorot 4 kartu KPI klikable, peta spasial desa, dan tabel laporan terbaru.
  3. Buka **Verifikasi Laporan** (`/desa/verifikasi`): buka drawer detail laporan warga yang masuk, periksa foto dan kedalaman terukur, ubah status menjadi *Terverifikasi* atau kirim notifikasi tindakan ke warga. Tunjukkan juga bar cepat **Catat / Perbarui Dampak** serta tombol **Tandai Surut / Selesai**.
  4. Buka **Kesiapsiagaan Desa** (`/desa/kesiapsiagaan`): ubah **Status Akses Jalan Desa** (*Darat Lancar* / *Terbatas* / *Wajib Perahu*), perbarui jumlah **Profil Kelompok Rentan (Agregat Non-PII)** (*Lansia, Balita, Ibu Hamil, Disabilitas*—sorot bahwa formulir tanpa NIK), serta catat **Rekap Dampak Banjir Desa Per Tanggal** (`Rumah`, `KK`, `Jiwa`, `Pengungsi`).
  5. Tampilkan sekilas **Kelola Posko** (`/desa/posko`) untuk menambah/memperbarui posko dan okupansi.
  6. Buka **Riwayat & Rekap** (`/desa/riwayat-rekap`): terapkan filter periode/tanggal, klik **Cetak** untuk menampilkan pratinjau **Kop Surat Resmi Kantor Kepala Desa**, lalu klik **Ekspor Excel (.xlsx)**.
- **Narasi (VO):**
  > "Laporan warga diverifikasi terlebih dahulu oleh **Operator Desa** yang hak aksesnya terkunci pada satu desa tugasnya.
  >
  > Di **Dashboard Desa**, operator memantau KPI antrean, peta spasial desa, serta cuaca lokal. Melalui **Verifikasi Laporan**, petugas memeriksa bukti foto, kedalaman air, mengubah status laporan, dan mengirim notifikasi tindak lanjut ke warga.
  >
  > Pada menu **Kesiapsiagaan Desa**, operator memperbarui **Status Akses Jalan**—apakah darat lancar, terbatas, atau wajib perahu—serta menginput data **Kelompok Rentan** dan **Dampak Banjir per tanggal** secara agregat dan **Non-PII** tanpa menampung NIK di area publik.
  >
  > Operator juga mengelola **Posko Desa** dan mencetak laporan ber-**Kop Surat Resmi Desa** maupun mengekspor data ke **CSV** dan **Excel 2 sheet** melalui menu **Riwayat & Rekap**."
- **Teks Layar / Callout:**
  `Terkunci 1 Desa Tugas · Data Agregat Non-PII · Kop Surat Resmi & Excel 2 Sheet`

---

### Babak 5 — Peran Admin BPBD Kabupaten Sambas (`03:20 – 04:15`)

- **Rute:** `/bpbd/dashboard`, `/bpbd/kontrol-desa`, `/bpbd/peta`, `/bpbd/laporan`, `/bpbd/posko`, `/bpbd/model-ai`, `/bpbd/operator`, `/bpbd/audit-log`, `/notifikasi`
- **Aksi Layar / Visual:**
  1. Keluar lalu masuk sebagai **Admin BPBD** (`bpbd@jagesambas.test`, ID Petugas: `PUSDALOPS-6101-001`).
  2. Di **Dashboard Kabupaten** (`/bpbd/dashboard`): sorot 4 KPI kabupaten, 3 kartu ringkasan operasional (**Status Akses Jalan Desa Se-Kabupaten**, **Kelompok Rentan Terdata**, **Rekap Dampak Banjir Kabupaten**), tombol **Sinkronkan BMKG (19 Kec.)**, status Ina-Tide BIG & slot BWSK I, serta panel **Prakiraan Banjir Kiriman 3 Hari (Model LSTM)** dan tombol **Perbarui LSTM**.
  3. Klik buka bagian **Tren Historis Banjir Kab. Sambas (2017–2025)**: perlihatkan grafik batang Chart.js (*Rumah Terendam* vs *Jumlah Kejadian*) dan **Top 10 Desa Langganan Banjir**.
  4. Buka **Kontrol Siaga Desa** (`/bpbd/kontrol-desa`): ubah status siaga resmi salah satu desa (*Normal / Waspada / Siaga / Awas*) atau perbarui catatan dampak/akses jalan, lalu sorot tombol unduh CSV/Excel kabupaten.
  5. Tunjukkan sekilas **Peta Sebaran** (`/bpbd/peta`), **Semua Laporan** (`/bpbd/laporan`) termasuk fitur *override* verifikasi, dan **Data Posko** (`/bpbd/posko`).
  6. Buka **Analisis AI & Publikasi Layer Kerawanan** (`/bpbd/model-ai`): sorot metrik **AUC-ROC**, **F1-Score**, **Validasi Spasial Anti-Leakage**, peringkat **Feature Importance**, form unggah draf GeoJSON baru, dan tombol **Review & Publikasikan**.
  7. Buka **Manajemen Operator** (`/bpbd/operator`) & **Audit Log** (`/bpbd/audit-log`) untuk menunjukkan pengelolaan akun/kode undangan serta rekam jejak aktivitas petugas.
  8. Tutup babak BPBD di **Pusat Notifikasi** (`/notifikasi`): tunjukkan fitur **Broadcast Peringatan Dini** (pilih target wilayah & isi pesan siaran untuk dikirim melalui Email dan Web Push VAPID).
- **Narasi (VO):**
  > "Di tingkat kabupaten, **Pusdalops BPBD** memegang kendali penuh lewat **Dashboard Komando**. Admin memantau status akses jalan 193 desa, kelompok rentan prioritas evakuasi, dan dampak banjir kabupaten, serta memicu sinkronisasi cuaca **BMKG 19 kecamatan** dan model **LSTM GloFAS**.
  >
  > Tersedia pula **Tren Historis Banjir 2017–2025** dan **Top 10 Desa Langganan Banjir**. Melalui **Kontrol Siaga Desa**, BPBD menetapkan status resmi **Normal, Waspada, Siaga, hingga Awas**, serta memantau seluruh laporan dan posko se-Kabupaten Sambas.
  >
  > Di modul **Analisis AI**, Admin BPBD memeriksa metrik validasi spasial dan faktor penyebab kerawanan sebelum mempublikasikan layer terbaru ke Peta Publik. Seluruh perubahan tercatat rapi di **Audit Log**, dilengkapi manajemen akun petugas serta **Broadcast Peringatan Dini Massal** melalui Email dan **Web Push**."
- **Teks Layar / Callout:**
  `Komando Pusdalops · Evaluasi & Publikasi ML · Audit Log · Broadcast Email & Web Push`

---

### Babak 6 — Penutup: Profil, Web Push & Mode Mobile PWA (`04:15 – 04:30`)

- **Rute:** `/profil`, `/` (tampilan mobile)
- **Aksi Layar / Visual:**
  1. Buka **Pengaturan Profil & Akun** (`/profil`) sekilas untuk memperlihatkan ubah foto profil, informasi akun, dan pembaruan kata sandi.
  2. Tampilkan *resize* viewport browser ke ukuran ponsel (atau rekaman dari HP): tunjukkan header mobile, *bottom navigation*, dan tombol **Aktifkan Notif HP** di `/notifikasi`.
  3. Akhiri dengan kembali ke Peta Publik `/` dan tampilkan logo **JageSambas** beserta tagline penutup.
- **Narasi (VO):**
  > "Dilengkapi pengaturan profil, dukungan **Progressive Web App (PWA)** agar ringan dibuka dari ponsel warga, serta halaman cadangan saat *offline*, **JageSambas** menyatukan data sains, pelaporan partisipatif, dan komando cepat BPBD dalam satu ekosistem terpadu. **JageSambas — Siaga Bersama, Lindungi Sambas.**"
- **Teks Layar / Callout:**
  `JageSambas · Siaga Bersama, Lindungi Sambas`

---

## 4. Referensi Akun & Persiapan Teknis Sebelum Rekam

### Akun Pengujian Lokal (`APP_ENV=local`)

| Peran | Email | ID Petugas *(Wajib untuk Petugas)* | Kata Sandi |
| :--- | :--- | :--- | :--- |
| **Publik** | Tanpa login (`/`) | — | — |
| **Warga Pelapor** | `warga@jagesambas.test` | — | `password` |
| **Operator Desa** *(Tebas Kuala)* | `operator.tebas@jagesambas.test` | `OPD-61.01.04.2001` | `password` |
| **Admin BPBD** *(Kab. Sambas)* | `bpbd@jagesambas.test` | `PUSDALOPS-6101-001` | `password` |

### Checklist Persiapan Rekam
1. **Seed Data Lengkap:** Jalankan `php artisan migrate --seed` (atau `php artisan jagesambas:seed-demo --with-samples`) di folder `web/` agar grafik 2017–2025, posko, dan laporan awal tampil penuh.
2. **Simulasi Lokasi GPS Kabupaten Sambas:** Pada Chrome/Edge DevTools (`F12` → `⋮` → **More tools** → **Sensors** → **Location: Other...**), isi koordinat wilayah Sambas, misalnya **Desa Tebas Kuala (`1.227875, 109.142292`)** atau **Poltesa (`1.382326, 109.317657`)**, agar fitur **Deteksi Lokasi Saya (GPS)** dan **Rute Posko Terdekat** berjalan mulus saat direkam.
3. **Siapkan 1–3 Foto Contoh Banjir** di folder mudah diakses untuk demo unggah cepat pada halaman `/lapor`.
4. **Siapkan Mode Offline Draft:** Isi beberapa kolom di `/lapor` terlebih dahulu atau langsung isi saat rekam lalu tekan `F5` untuk mendemonstrasikan ketahanan draft `localStorage`.
