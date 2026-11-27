# LAPORAN RANCANGAN PENGEMBANGAN SISTEM & METODOLOGI WEBGIS
## **JageSambas: Platform Geospasial Mitigasi & Peringatan Dini Banjir Berbasis Machine Learning dan Citizen Science di Kabupaten Sambas**

**Kategori Lomba:** Smart Governance – Techcomfest  
**Nama Tim:** Tim Pengembang JageSambas  
**Dosen Pembimbing:**  
1. Bapak Usman  
2. Bapak Sahib  

---

## BAB I. PENDAHULUAN

### 1.1 Latar Belakang Masalah
Kabupaten Sambas memiliki karakteristik geografis dataran rendah, daerah aliran sungai (DAS) yang luas, serta wilayah muara pesisir laut. Kondisi ini membuat Sambas rentan terhadap banjir gabungan (*compound flood*) yang dipicu oleh curah hujan lokal serta fenomena pasang surut air laut (*backwater effect*).

Respon penanggulangan bencana di lapangan selama ini sering terkendala lambatnya alur verifikasi informasi antara warga terdampak di pelosok desa dengan Badan Penanggulangan Bencana Daerah (BPBD) di tingkat kabupaten. Laporan masyarakat sering kali tersebar di media sosial tanpa koordinat geospasial yang akurat dan tanpa bukti visual yang terverifikasi. Di sisi lain, potensi riset akademis pemetaan kerawanan banjir masih perlu dihilirisasi menjadi sistem berbasis web yang siap pakai bagi pengambil kebijakan.

### 1.2 Tujuan Proyek
Proyek **JageSambas** dirancang untuk membangun sistem WebGIS terpadu yang menjembatani riset akademis dengan kebutuhan tata kelola kebencanaan daerah (*Smart Governance*), melalui:
1. Menyajikan peta zona kerawanan banjir (*Flood Susceptibility Map*) berbasis algoritma *Machine Learning*.
2. Memfasilitasi partisipasi warga (*Citizen Science*) dalam melaporkan titik genangan secara terverifikasi dengan alur validasi perangkat desa.
3. Memberikan dukungan keputusan peringatan dini tingkat desa (*Early Warning System*) berbasis matriks risiko kontekstual harian.

### 1.3 Nilai Kebaruan (Novelty)
- **Hilirisasi Riset Akademis:** Mengintegrasikan model kerawanan banjir dari penelitian dosen pembimbing ke dalam platform operasional pemerintah daerah.
- **Explainable Spatial AI:** Pemanfaatan *Random Forest* dengan analisis *Feature Importance* (Gini / SHAP) yang dapat dipertanggungjawabkan secara ilmiah, bukan model *black-box*.
- **Smart Report Parsing via LLM:** Pemanfaatan Gemini API untuk mengekstrak entitas lokasi dan tinggi genangan dari narasi laporan warga tanpa memanipulasi data fakta.

---

## BAB II. ARSITEKTUR SISTEM (4-LAYER ARCHITECTURE)

Sistem JageSambas dibangun menggunakan arsitektur modular 4 lapisan untuk menjaga integritas data dan memisahkan proses analitik dengan operasional web:

### 2.1 Layer 1: Data Ingestion (Sumber Data)
- **Data Kejadian Historis:** Dataset Google Groundsource (Zenodo) yang telah difilter poligon batas administrasi Kabupaten Sambas, dikombinasikan dengan data rekapitulasi kejadian banjir dari BPBD Kabupaten Sambas.
- **Data Parameter Spasial:** Digital Elevation Model (DEM SRTM 30m), kemiringan lereng (*slope*), tutupan lahan (ESA WorldCover), dan jarak ke sungai utama (*Euclidean Distance to River*).
- **Data Konteks Harian:** Prakiraan curah hujan harian dari BMKG stasiun terdekat dan tabel kalender pasang surut maritim dari Badan Informasi Geospasial (BIG).
- **Data Partisipatif Warga:** Foto dokumentasi lapangan, koordinat GPS otomatis perangkat, estimasi ketinggian air, dan catatan kondisi lapangan.

### 2.2 Layer 2: AI & Data Processing Pipeline
- **Jalur Metodologi Machine Learning:**
  - *Data Cleaning & Clipping:* Memastikan seluruh titik koordinat berada di dalam batas administrasi Kabupaten Sambas.
  - *Dataset Preparation & Negative Sampling:* Penyiapan pasangan titik banjir dan titik non-banjir (rasio 1:1) yang divalidasi kriteria topografi.
  - *Pelatihan Model:* Random Forest Classifier (dan XGBoost sebagai model komparasi evaluasi).
  - *Evaluasi Model:* Pengujian performa dengan metrik AUC-ROC, F1-Score, dan Confusion Matrix.
  - *Klasifikasi Kerawanan:* Pengelompokan hasil probabilitas ke dalam 3 zona kerawanan: Tinggi (*High*), Sedang (*Moderate*), dan Rendah (*Low Susceptibility*).
  - *Feature Importance:* Interpretasi faktor fisik lingkungan yang paling mendominasi pemicu banjir di Sambas.
- **Jalur Ekstraksi Laporan (Gemini API):**
  - Parsing teks bebas laporan warga untuk mengekstrak informasi: `[Nama Desa/Dusun, RT/RW, Estimasi Tinggi Air (cm), Titik Pengungsian/Urgensi]`.
  - Deteksi dan pengelompokan laporan duplikat (*spatial-temporal deduplication*).
  - Menjaga integritas data: apabila laporan tidak menyebutkan tinggi genangan, sistem tidak membuat estimasi fiktif (*hallucination prevention*).
- **Jalur Konteks Risiko Dinamis (Non-ML):**
  - Pemrosesan matriks bahaya harian yang mengombinasikan prakiraan hujan BMKG dengan jadwal pasang maksimum BIG sebagai *widget* informasi situasi harian di atas peta tanpa melakukan over-claim prediksi waktu banjir.

### 2.3 Layer 3: Backend & Database Spasial
- **Database Spasial:** PostgreSQL dengan ekstensi **PostGIS** untuk menangani penyimpanan geometri batas desa, layer poligon kerawanan, dan sebaran titik koordinat laporan warga.
- **Backend API:** Framework REST API (FastAPI / Laravel) untuk autentikasi pengguna, manajemen hak akses, pemanggilan API Gemini, dan query spasial.
- **Object Storage:** Penyimpanan berkas foto genangan yang diunggah warga untuk keperluan audit visual petugas.

### 2.4 Layer 4: Antarmuka Pengguna (Smart Governance Interface)
- **Peta Publik (WebGIS Responsive):** Tampilan peta interaktif zona kerawanan, titik banjir yang telah terverifikasi, form pelaporan warga ramah ponsel (*mobile-friendly*), dan widget status risiko harian.
- **Dashboard Operasional BPBD & Pemdes:** Pusat kendali untuk memvalidasi laporan warga, memantau sebaran bahaya tingkat desa, serta mengunduh rekapitulasi data kebencanaan.

---

## BAB III. METODOLOGI MACHINE LEARNING & INTEGRASI AI

### 3.1 Penentuan Titik Negatif (Negative Sampling) Ilmiah
Algoritma supervised learning membutuhkan data kelas positif (pernah banjir) dan kelas negatif (tidak pernah banjir). Untuk mencegah bias data, titik non-banjir ditentukan melalui pendekatan spasial ilmiah:
1. Memilih koordinat acak di wilayah Kabupaten Sambas yang memenuhi kriteria:
   - Berada pada elevasi aman (> 40 mdpl).
   - Memiliki kemiringan lereng (*slope*) > 15%.
   - Berjarak > 1,5 km dari sempadan sungai utama.
   - Tidak memiliki riwayat laporan kejadian banjir dalam arsip BPBD Sambas 5 tahun terakhir.
2. Menggunakan rasio sampel seimbang **1:1** antara titik banjir dan titik non-banjir untuk menjaga akurasi evaluasi model.

### 3.2 Unit Analisis Spasial
- **Training Model:** Berbasis titik koordinat (*Point-based Sampling*), di mana setiap titik diekstrak nilai variabel lingkungannya (elevasi, lereng, tutupan lahan, jarak sungai).
- **Mapping Prediksi:** Model yang telah dievaluasi diaplikasikan pada seluruh grid piksel raster Kabupaten Sambas, kemudian dikonversi menjadi poligon vektor tingkat kerawanan (*High, Moderate, Low Susceptibility*) untuk disajikan di WebGIS.

### 3.3 Logika Peringatan Dini Desa (Rule-Based Matrix)
Untuk menghindari klaim berlebihan (*over-claim*) mengenai prediksi banjir secara pasti, status kewaspadaan desa dihitung menggunakan matriks berbasis aturan:
- **Status Aman (Hijau):** Kerawanan Spasial Rendah/Sedang + Cuaca Cerah/Hujan Ringan.
- **Status Waspada (Kuning):** Kerawanan Spasial Tinggi + Prakiraan Hujan Lebat BMKG **ATAU** Jadwal Pasang Tinggi Air Laut BIG.
- **Status Siaga (Merah):** Kerawanan Spasial Tinggi + Prakiraan Hujan Lebat + Pasang Air Laut Maksimum + Terdapat laporan warga terverifikasi dalam kurun waktu 12 jam terakhir.

---

## BAB IV. MANAJEMEN HAK AKSES PENGGUNA (ROLE-BASED ACCESS CONTROL)

Sistem dirancang dengan 3 tingkatan peran resmi (*official roles*) ditambah 1 akses publik untuk memastikan alur birokrasi penanganan bencana berjalan efektif:

| Peran (Role) | Entitas Pemegang Akun | Hak Akses & Tanggung Jawab Utama |
| :--- | :--- | :--- |
| **Admin BPBD** | Tim Pusdalops BPBD Kabupaten Sambas | • Manajemen penuh layer data spasial & hasil model ML.<br>• Menerbitkan status Siaga/Tanggap Darurat tingkat kabupaten.<br>• Membuat dan mengelola akun operator pemerintah desa.<br>• Ekspor rekapitulasi data bencana resmi daerah. |
| **Operator Desa** | Perangkat Desa (Kaur/Kades) / Relawan Siaga Bencana Desa | • **Verifikator Lapangan:** Menyetujui/menolak keabsahan laporan warga di wilayah desanya.<br>• Memperbarui informasi ketersediaan posko evakuasi desa.<br>• Memperbarui status surutnya genangan lokal. |
| **Warga Pelapor** | Masyarakat Kabupaten Sambas (Login Ringkas: Google / No HP) | • Mengirimkan laporan banjir (foto, titik GPS, catatan).<br>• Melacak status verifikasi laporan miliknya secara transparan.<br>• Menerima notifikasi peringatan dini wilayah desanya. |
| **Publik (Guest)** | Masyarakat umum / Perantau / Media (Tanpa Perlu Login) | • Mengakses WebGIS publik untuk melihat peta zona kerawanan.<br>• Memantau titik banjir terverifikasi dan widget risiko harian. |

---

## BAB V. TAHAPAN & PRIORITAS PENGEMBANGAN (ROADMAP)

1. **Prioritas 1 (MVP Lomba):**
   - Integrasi data spasial Sambas dan pelatihan model Random Forest.
   - Peta interaktif WebGIS (Leaflet/MapLibre) menampilkan zona kerawanan.
   - Fitur form pelaporan warga dan dashboard verifikasi oleh petugas desa/BPBD.
2. **Prioritas 2 (Penyempurnaan AI & Audit Trail):**
   - Integrasi Gemini API untuk ekstraksi entitas laporan dan deduplikasi.
   - Visualisasi Feature Importance (Explainable AI) pada dashboard BPBD.
   - Pencatatan metadata model (akurasi AUC-ROC, F1-Score).
3. **Prioritas 3 (Pengembangan Skalabilitas):**
   - Integrasi dinamis widget prakiraan cuaca BMKG dan jadwal pasang surut BIG.
   - Otomasi matriks status kewaspadaan tingkat desa.
