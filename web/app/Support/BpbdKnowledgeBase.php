<?php

namespace App\Support;

class BpbdKnowledgeBase
{
    public const PUSDALOPS_PHONE = '0821-4930-0028';
    public const PUSDALOPS_WA_INTL = '6282149300028';
    public const PUSDALOPS_TEL_INTL = '+6282149300028';
    public const PUSDALOPS_VHF = '145,100 MHz';

    /**
     * Daftar modul pengetahuan resmi BPBD/BNPB/BMKG & SOP operasional role (single source of truth).
     *
     * @return array<int, array{
     *     id: string,
     *     source_label: string,
     *     default: bool,
     *     technical: bool,
     *     roles: ?array<int, string>,
     *     keywords: string,
     *     prompt_text: string,
     *     fallback_text: string
     * }>
     */
    public static function sections(): array
    {
        return [
            [
                'id' => 'core_darurat',
                'source_label' => 'Renkon Banjir BPBD 2026–2028',
                'default' => true,
                'technical' => false,
                'roles' => null,
                'keywords' => '/(kontak|pusdalops|radio|vhf|telepon|telp|wa|whatsapp|alamat|kewenangan|darurat|resmi|real[\-\s]?time|realtime|jagesambas)/iu',
                'prompt_text' => "1. KEWENANGAN, SIFAT NEAR REAL-TIME & KONTAK DARURAT:\n"
                    . "- JageSambas adalah sistem pendukung informasi & kewaspadaan; penetapan status darurat resmi adalah kewenangan BPBD dan Bupati Sambas.\n"
                    . "- Cakupan real-time sistem bersifat HYBRID (Near Real-Time Operational + Grounded Dokumen Resmi): laporan warga terverifikasi, status siaga resmi BPBD, & okupansi posko diperbarui seketika dari database, sedangkan cuaca BMKG (Stamet Singkawang / api.bmkg.go.id) berupa prakiraan interval 3-jaman dan sensor IoT Tinggi Muka Air (TMA) sungai per menit belum terpasang.\n"
                    . '- Pusdalops PB BPBD Kabupaten Sambas: Telp/WA ' . self::PUSDALOPS_PHONE . ', Radio Komunikasi VHF ' . self::PUSDALOPS_VHF . ', alamat Jl. Pembangunan No. 82, Desa Dalam Kaum, Kec. Sambas.',
                'fallback_text' => '',
            ],
            [
                'id' => 'ambang_hujan',
                'source_label' => 'Renkon Banjir BPBD 2026–2028',
                'default' => false,
                'technical' => false,
                'roles' => null,
                'keywords' => '/(ambang|curah\s*hujan|hujan|waspada|siaga|awas|renkon|krb|status\s+hujan|mm)/iu',
                'prompt_text' => "2. AMBANG BATAS CURAH HUJAN RENKON BANJIR BPBD 2026–2028 (HAL. 22):\n"
                    . "- Siaga 1 / Waspada (50–100 mm): Hujan lebat, potensi genangan lokal — sampaikan peringatan ke RT/dusun, siagakan posko, periksa perahu/pompa.\n"
                    . "- Siaga 2 / Siaga (101–150 mm): Hujan sangat lebat, potensi banjir meluas — aktifkan AMPD penuh, siapkan posko pengungsian, mulai evakuasi kelompok rentan.\n"
                    . '- Siaga 3 / Awas (>150 mm): Hujan ekstrem, risiko banjir besar/longsor — tanggap darurat, evakuasi segera warga terdampak, aktifkan dapur umum & layanan medis.',
                'fallback_text' => "**Ambang Curah Hujan Resmi Renkon BPBD 2026–2028:**\n"
                    . "• **50–100 mm (Siaga 1 / Waspada):** Hujan lebat, potensi genangan lokal; sampaikan peringatan & periksa kesiapan posko.\n"
                    . "• **101–150 mm (Siaga 2 / Siaga):** Hujan sangat lebat, potensi banjir meluas; aktifkan posko & evakuasi kelompok rentan.\n"
                    . '• **>150 mm (Siaga 3 / Awas):** Hujan ekstrem, risiko banjir besar; lakukan evakuasi segera & aktifkan layanan darurat.',
            ],
            [
                'id' => 'banjir_kiriman',
                'source_label' => 'Renkon Banjir BPBD 2026–2028',
                'default' => false,
                'technical' => false,
                'roles' => null,
                'keywords' => '/(kiriman|hulu|hilir|das|subah|sajingan|sejangkung|sambas|tebas|sebawi|sajad|teluk\s*keramat)/iu',
                'prompt_text' => "3. BANJIR KIRIMAN HULU–HILIR DAS SAMBAS (RENKON HAL. 21):\n"
                    . '- Jika terjadi hujan lebat di kecamatan hulu DAS (Subah atau Sajingan Besar), sistem otomatis memicu status Waspada Potensi Banjir Kiriman untuk desa rawan sedang/tinggi di wilayah tengah–hilir (Sejangkung, Sambas, Teluk Keramat, Tebas, Sebawi, dan Sajad) meski cuaca lokal tidak sedang hujan lebat.',
                'fallback_text' => "**Banjir Kiriman Hulu–Hilir DAS Sambas:**\n"
                    . 'Hujan lebat di wilayah hulu (**Subah**, **Sajingan Besar**) otomatis memicu status *Waspada Potensi Banjir Kiriman* bagi desa rawan sedang/tinggi di wilayah tengah–hilir (**Sejangkung, Sambas, Teluk Keramat, Tebas, Sebawi, Sajad**).',
            ],
            [
                'id' => 'para_para_ampd',
                'source_label' => 'Renkon Banjir BPBD 2026–2028',
                'default' => false,
                'technical' => false,
                'roles' => null,
                'keywords' => '/(para[\-\s]?para|tinggi\s*air|ketinggian|cm|lutut|selutut|pinggang|sepinggang|dada|sedada|mata\s*kaki|ampd|mengungsi)/iu',
                'prompt_text' => "4. KEARIFAN LOKAL PARA-PARA & AKSI MERESPON PERINGATAN DINI / AMPD (RENKON 2026–2028):\n"
                    . "- Tinggi air 10–30 cm dari lantai rumah: siapkan para-para/panggung darurat dan amankan barang berharga.\n"
                    . "- Tinggi air 30–60 cm (Siaga 2): tinggikan para-para/panggung darurat dan evakuasi kelompok rentan.\n"
                    . '- Tinggi air >60 cm (Siaga 3 / Awas): segera tinggalkan rumah dan mengungsi ke posko evakuasi resmi.',
                'fallback_text' => "**Aturan Para-Para & AMPD Lokal (Renkon BPBD):**\n"
                    . "• **10–30 cm dari lantai:** Siapkan para-para/panggung darurat.\n"
                    . "• **30–60 cm (Siaga 2):** Tinggikan para-para & mulai evakuasi kelompok rentan.\n"
                    . '• **>60 cm (Siaga 3 / Awas):** Tinggalkan rumah dan mengungsi ke posko evakuasi resmi.',
            ],
            [
                'id' => 'kelompok_rentan',
                'source_label' => 'Renkon Banjir BPBD 2026–2028',
                'default' => false,
                'technical' => false,
                'roles' => null,
                'keywords' => '/(disabilitas|rentan|lansia|balita|anak|bayi|hamil|menyusui|penduduk|disdukcapil|prioritas)/iu',
                'prompt_text' => "5. DATA KELOMPOK RENTAN & DISABILITAS (DISDUKCAPIL 2025 / RENKON HAL. 74):\n"
                    . "- Total penduduk Kabupaten Sambas: 653.502 jiwa; total penyandang disabilitas: 772 jiwa.\n"
                    . "- Sebaran tertinggi penyandang disabilitas: Kec. Sambas (136 jiwa), Kec. Tebas (94 jiwa), Kec. Galing (64 jiwa), Kec. Teluk Keramat (58 jiwa), dan Kec. Pemangkat (56 jiwa).\n"
                    . '- Prioritas evakuasi AMPD: lansia, balita/anak-anak, ibu hamil/menyusui, penyandang disabilitas, serta penderita sakit kronis.',
                'fallback_text' => "**Kelompok Rentan & Disabilitas (Disdukcapil 2025 / Renkon):**\n"
                    . 'Dari total **653.502 jiwa** penduduk Kab. Sambas, tercatat **772 penyandang disabilitas** (terbanyak di Kec. Sambas 136, Tebas 94, Galing 64, Teluk Keramat 58, Pemangkat 56). Lansia, balita, ibu hamil/menyusui, & disabilitas diprioritaskan evakuasi lebih awal sejak status Siaga.',
            ],
            [
                'id' => 'posko_moda',
                'source_label' => 'Renkon Banjir BPBD 2026–2028',
                'default' => false,
                'technical' => false,
                'roles' => null,
                'keywords' => '/(posko|evakuasi|pengungsian|dermaga|moda|perahu|truk|tenda|rute|kapasitas|okupansi|terdekat|lokasi\s*aman)/iu',
                'prompt_text' => "6. MODA EVAKUASI & 14 POSKO RESMI RENKON BPBD (HAL. 68–69):\n"
                    . "- Wilayah Hulu/Perbukitan (Subah, Sajingan Besar): evakuasi jalur darat ke dataran lebih tinggi memakai Truk, Pick Up, atau Motor Trail (waspada limpasan cepat & arus deras).\n"
                    . "- Wilayah Bantaran Sungai Tengah–Hilir (Sambas, Tebas, Sejangkung, Teluk Keramat, Sebawi, Sajad, Galing, Tekarang, Semparuk, Salatiga): perahu lokal, perahu karet BPBD, bandong, atau speedboat sesuai kondisi jalan.\n"
                    . "- Wilayah Pesisir/Muara Zona III Rob (Pemangkat, Selakau, Selakau Timur, Jawai, Jawai Selatan, Tangaran, Paloh): evakuasi darat menjauhi kawasan pantai/muara sambil memantau pasang surut air laut.\n"
                    . "- 7 Desa Fokus (historis terdampak 14.673 jiwa / 4.487 KK, 234 jiwa mengungsi, 2.005 rumah terendam): Tebuah Elok (Subah), Gayung Bersambut (Selakau), Sepantai & Semanga' (Sejangkung), Bukit Segoler, Batu Makjage, dan Sungai Kelambu (Tebas).\n"
                    . "- 14 Titik Posko Resmi BPBD:\n"
                    . "  * Pos Komando PDB: Kantor BPBD Kab. Sambas (Dalam Kaum, Kec. Sambas).\n"
                    . "  * Pos Pendamping: Aula Kantor Bupati Sambas (Dalam Kaum, Kec. Sambas).\n"
                    . "  * 2 Pos Pendukung (Dermaga Air): Dermaga Sejangkung (Parit Raja, Sejangkung) & Dermaga Wisata Sambas (Dalam Kaum, Sambas).\n"
                    . "  * 10 Pos Lapangan: Gereja Katolik Stasi Santo Benediktus Tebuah Seraub (Tebuah Elok, Subah); GOR Sungai Kelambu & SDN 9 Sungai Kelambu (Tebas); GOR Batu Makjage & MIN 3 Sebebal (Batu Makjage, Tebas); SDN 14 Pelanjau & Rumah Adat Dayak Pelanjau (Bukit Segoler, Tebas); Kantor Desa Sepantai (Sejangkung); SDN 12 Semakuan (Semanga', Sejangkung); IP2TP Selakau (Gayung Bersambut, Selakau).",
                'fallback_text' => "**Posko Resmi & Moda Evakuasi Renkon BPBD (14 Titik GPS):**\n"
                    . "• **Pos Komando & Pendamping:** Kantor BPBD Kab. Sambas & Aula Kantor Bupati Sambas.\n"
                    . "• **2 Dermaga Air:** Dermaga Sejangkung & Dermaga Wisata Sambas.\n"
                    . "• **10 Pos Lapangan:** tersebar di 7 desa fokus (Tebuah Elok, Sungai Kelambu, Batu Makjage, Bukit Segoler, Sepantai, Semanga', Gayung Bersambut).\n"
                    . '• **Moda:** Truk/Pick Up/Trail (Hulu), Perahu Lokal/Karet/Speedboat (Bantaran Sungai), Evakuasi Darat menjauhi pantai/muara (Pesisir/Rob).',
            ],
            [
                'id' => 'tas_siaga_sop',
                'source_label' => 'Panduan Siaga BNPB',
                'default' => false,
                'technical' => false,
                'roles' => null,
                'keywords' => '/(tas\s*siaga|sop|keselamatan|listrik|mcb|gas|regulator|setelah|sebelum|pasca|pulang|sanitasi|leptospirosis|bnpb|dokumen|72\s*jam|persiapan)/iu',
                'prompt_text' => "7. SOP KESELAMATAN BNPB & TAS SIAGA BENCANA (72 JAM):\n"
                    . "- 9 Barang Wajib Tas Siaga: dokumen penting dalam plastik kedap air (KK, KTP, akta, ijazah), uang tunai & nomor darurat, senter tahan air + peluit, powerbank + kabel + radio portabel, makanan siap saji & air minum 3 hari, pakaian ganti + jas hujan + selimut, alat kebersihan/sanitasi, kotak P3K, dan obat dasar keluarga (+ 3 kelompok khusus opsional: perlengkapan bayi/balita, obat lansia/alat bantu disabilitas, kebutuhan ibu hamil/menyusui).\n"
                    . "- Saat banjir: matikan saklar MCB listrik & lepas regulator gas HANYA saat tangan dan kaki kering; jauhi kabel listrik menjuntai; air mengalir >=15 cm berisiko menyeret orang/motor.\n"
                    . '- Setelah banjir: tunggu pernyataan aman aparat sebelum pulang, periksa retakan bangunan & keringkan instalasi listrik sebelum dinyalakan, waspada hewan berbisa, pakai disinfektan cegah leptospirosis, dan masak air minum hingga mendidih.',
                'fallback_text' => "**Panduan Keselamatan & Tas Siaga BNPB:**\n"
                    . "• Siapkan **9 barang wajib** Tas Siaga (dokumen kedap air, uang tunai, senter/peluit, powerbank/radio, makanan & air 3 hari, pakaian/jas hujan, sanitasi, P3K, obat dasar).\n"
                    . '• Saat air naik: matikan MCB & gas hanya dengan tangan/kaki kering, jauhi arus >=15 cm & kabel listrik. Pasca banjir: tunggu status aman, keringkan instalasi listrik, pakai disinfektan, dan masak air minum.',
            ],
            [
                'id' => 'historis_2017_2025',
                'source_label' => 'Rekap Kejadian Bencana BPBD 2017–2025',
                'default' => false,
                'technical' => false,
                'roles' => null,
                'keywords' => '/\b(riwayat|historis|rekap|langganan|sering|parah|tren|2017|2018|2019|2020|2021|2022|2023|2024|2025)\b/iu',
                'prompt_text' => "8. REKAP HISTORIS BANJIR BPBD KAB. SAMBAS 2017–2025:\n"
                    . "- Total 9 tahun tercatat 785 bencana (580 Karhutla; 69 kejadian banjir = 62 Banjir + 7 Banjir Bandang) yang merendam 62.392 rumah dan mengungsikan 965 jiwa di seluruh 19/19 kecamatan (100%) dan 124/193 desa (64,2%). (Dokumen berupa rekap tahunan, tidak memuat TMA harian).\n"
                    . "- Sorotan tahunan: 2018 nihil banjir; 2021 (12.790 rumah terendam; penyebab curah hujan tinggi, air pasang laut, & banjir kiriman Bengkayang); 2023 puncak rumah terendam (26.163 rumah di 16 kec./84 desa); 2024 lonjakan frekuensi (17 banjir + 1 banjir bandang Sajingan Besar = 18 kejadian; 12.697 KK / 45.256 jiwa); 2025 (14 banjir; 18.577 KK / 64.846 jiwa, 12.400 rumah, 234 mengungsi di 11 kec./46 desa akibat hujan tinggi, banjir limpasan, & pasang surut air laut).\n"
                    . "- Kecamatan paling sering terdampak: Tebas & Subah (8 tahun), Galing/Paloh/Sajad/Selakau Timur (6 tahun), Sajingan Besar/Sambas/Sejangkung/Tangaran (5 tahun).\n"
                    . "- Desa paling langganan banjir: 6 tahun = Tempapan Hulu (Galing), Beringin (Sajad), Bukit Segoler (Tebas); 5 tahun = Selakau Tua (Selakau Timur), Sabung (Subah), Serindang & Tebas Sungai (Tebas), serta 6 desa di Kec. Tangaran (Merabuan, Merpati, Pancur, Semata, Simpang Empat, Tangaran).\n"
                    . '- Validasi Eksternal ML: 113/124 desa (91,1%) yang pernah banjir terdeteksi di kelas ML Tinggi/Sedang (termasuk 12/13 atau 92,3% desa langganan >=5 tahun); 11 desa hulu/perbukitan (Sajingan Besar, Subah, & Temajuk Paloh) yang bernilai ML Rendah diperkuat lapisan historis BPBD.',
                'fallback_text' => "**Rekap Historis Banjir BPBD Kab. Sambas (2017–2025):**\n"
                    . "• **Skala 9 Tahun:** **69 kejadian** (**62** Banjir + **7** Banjir Bandang) di **19/19 kecamatan** & **124/193 desa** (`64,2%`), merendam **62.392 rumah** (puncak 2023: **26.163 rumah**) dan mengungsikan **965 jiwa**. Tahun **2025** mencatat **64.846 jiwa / 18.577 KK** terdampak di 46 desa akibat curah hujan tinggi, banjir limpasan, & pasang surut air laut.\n"
                    . "• **Kecamatan & Desa Langganan:** **Tebas** & **Subah** (8 tahun), **Galing/Paloh/Sajad/Selakau Timur** (6 tahun); desa tersering **Tempapan Hulu**, **Beringin**, & **Bukit Segoler** (6 tahun), serta **Selakau Tua**, **Sabung**, **Serindang**, **Tebas Sungai**, & 6 desa **Tangaran** (5 tahun).\n"
                    . '• **Validasi Model ML:** **113/124 desa (`91,1%`)** terdeteksi ML Tinggi/Sedang; rekap ini melengkapi **11 desa hulu** (*Sajingan Besar, Subah, Temajuk*) dan tidak memuat log TMA harian.',
            ],
            [
                'id' => 'ml_teknis',
                'source_label' => 'Model ML RF-v2.0-FABDEM120m',
                'default' => false,
                'technical' => true,
                'roles' => null,
                'keywords' => '/\b(model|ml|machine\s+learning|random\s+forest|roc[\-\s]?auc|auc|f1|akurasi|prediktor|fitur|fabdem|worldcover|hydrorivers|slope|spatial\s+block|groundsource|krb\s+2024|validasi\s+eksternal|metodologi)\b/iu',
                'prompt_text' => "9. KRB KAB. SAMBAS 2024–2028 & MODEL MACHINE LEARNING (RF-v2.0-FABDEM120m):\n"
                    . "- Cakupan: 19 Kecamatan dan 193 Desa resmi di Kabupaten Sambas.\n"
                    . "- Model spasial Random Forest Classifier (RF-v2.0-FABDEM120m) memakai 5 prediktor: Elevasi Bare-Earth FABDEM 30m (26,3%), Curah Hujan Spasial BPBD (24,9%), Tutupan Lahan ESA WorldCover (19,3%), Kemiringan Lereng/Slope FABDEM 30m (16,8%), dan Jarak dari Sungai HydroRIVERS (12,7%).\n"
                    . "- Validasi Spatial Block CV: ROC-AUC = 0,814 ± 0,034; F1 = 0,742 ± 0,030; Akurasi = 0,745 ± 0,028; 93,6% (73/78 titik Groundsource daratan) berada di zona kerawanan Tinggi; cross-check KRB 2024–2028 cocok 193/193 desa (82,4% selaras ±1 kelas).\n"
                    . '- Validasi Eksternal Historis BPBD (2017–2025): 113/124 desa (91,1%) yang pernah banjir terdeteksi di kelas ML Tinggi/Sedang (termasuk 12/13 atau 92,3% desa langganan >=5 tahun); 11 desa hulu/perbukitan (Sajingan Besar, Subah, & Temajuk Paloh) yang bernilai ML Rendah diperkuat lapisan historis BPBD.',
                'fallback_text' => "**Model Machine Learning JageSambas (RF-v2.0-FABDEM120m):**\n"
                    . "• **Evaluasi 5-Fold Spatial Block CV:** ROC-AUC **0,814**, F1 **0,742**, Akurasi **0,745**, serta **93,6%** (73/78) titik banjir Groundsource berada di zona Tinggi.\n"
                    . "• **Validasi Eksternal BPBD (2017–2025):** **91,1%** (**113/124** desa pernah banjir) terdeteksi ML Tinggi/Sedang (**92,3%** pada desa langganan >=5 tahun); **11** desa hulu/perbukitan bertipe banjir bandang/kiriman diperkuat rekap historis BPBD.\n"
                    . '• **5 Prediktor Utama:** Elevasi Bare-Earth FABDEM 30m (26,3%), Curah Hujan BPBD (24,9%), Tutupan Lahan WorldCover (19,3%), Slope (16,8%), Jarak Sungai HydroRIVERS (12,7%).',
            ],
            [
                'id' => 'bmkg_staklim',
                'source_label' => 'BMKG Stasiun Klimatologi Kelas I Kalbar (2021–2025)',
                'default' => false,
                'technical' => true,
                'roles' => null,
                'keywords' => '/\b(staklim|klimatologi|sifat\s+hujan|atas\s+normal|bawah\s+normal|blending|surat\s+bmkg|pos\s+hujan|normal\s+bmkg)\b/iu',
                'prompt_text' => "10. DATA RESMI CURAH HUJAN & SIFAT HUJAN BMKG STAKLIM KALBAR (2021–2025):\n"
                    . "- Sumber resmi: Surat BMKG Stasiun Klimatologi Kelas I Kalbar No. e.T/KL.00.01/024/KKBR/XII/2026 tanggal 14 Desember 2026 (bertanda tangan elektronik BSrE BSSN), mencakup 3 pos hujan (2021–2025): Pos Hujan Subah (Hulu DAS, 01°12'25.1\" LU 109°33'47.8\" BT), Pos Hujan Tebas (Tengah–Hilir DAS, 01°12'04.9\" LU 109°09'59.1\" BT), dan Pos Hujan Selakau (Pesisir Selatan, 01°04'37.7\" LU 108°58'09.8\" BT).\n"
                    . '- Fakta klimatologi utama: Sifat Hujan Atas Normal (AN = >115% normal BMKG) di hulu Subah selaras dengan puncak banjir Sambas — Jan 2025 ketiga zona serentak AN (Subah 714 mm, Selakau 581 mm, Tebas 463 mm); Nov–Des 2024 hulu Subah 668 mm & 510 mm AN + Selakau Des 2024 590 mm AN; serta Nov 2022–Mar 2023 Subah 5 bulan beruntun AN (635, 583, 603, 492, 528 mm) dan Tebas Mar 2023 406 mm AN.',
                'fallback_text' => "**Data Resmi Curah Hujan & Sifat Hujan BMKG Staklim Kalbar (2021–2025):**\n"
                    . "• **Sumber Resmi:** Surat Staklim Kelas I Kalbar No. `e.T/KL.00.01/024/KKBR/XII/2026` (14 Des 2026) untuk **Subah (Hulu)**, **Tebas (Tengah–Hilir)**, & **Selakau (Pesisir Selatan)**.\n"
                    . "• **Temuan Kunci Puncak Banjir:** Pada **Jan 2025**, ketiganya serentak berstatus **Atas Normal (AN)** — **Subah 714 mm**, **Selakau 581 mm**, dan **Tebas 463 mm**; periode puncak **2023** juga didahului hulu Subah **5 bulan berturut-turut AN** (**Nov 2022–Mar 2023: 635, 583, 603, 492, 528 mm**).",
            ],
            [
                'id' => 'bmkg_paloh',
                'source_label' => 'BMKG Stamet Kelas III Singkawang — PosMet Paloh (2016–2025)',
                'default' => false,
                'technical' => true,
                'roles' => null,
                'keywords' => '/\b(paloh|posmet|stamet|singkawang|rx1day|rx3day|kalibrasi|empiris|persentil|p75|p90|wioh|96535|ekstrem\s+10\s+tahun|29\.?224|3\.?653|rekor\s+hujan|3.?jam)\b/iu',
                'prompt_text' => "11. DATA RESMI CURAH HUJAN HARIAN & 3-JAMAN BMKG STAMET SINGKAWANG — POS METEOROLOGI PALOH (WIOH / WMO 96535, 2016–2025):\n"
                    . "- Sumber resmi: Surat BMKG Stasiun Meteorologi Kelas III Singkawang No. e.B/ME.02.04/027/KSKJ/XII/2026 tanggal 14 Desember 2026 (BSrE BSSN) untuk Pos Meteorologi Paloh (kode WIOH / WMO 96535; koordinat 1,737531° LU, 109,322032° BT / 1° 44' LU, 109° 19' BT), mencakup 3.653 hari lengkap & 29.224 slot 3-jaman tanpa data kosong (rata-rata 3.086,7 mm/tahun; tahun terbasah 2025 sebesar 3.548,2 mm).\n"
                    . "- Rekor ekstrem 10 tahun: Rx1day tertinggi 327,5 mm/hari (7 Des 2019; puncak 3-jam 142,0 mm), Rx3day 616,8 mm (6–8 Des 2019), serta kejadian banjir besar 26 Jan 2023 (247,2 mm), 19–21 Des 2024 (373,4 mm/3 hari), dan 19 Jan 2025 (183,8 mm).\n"
                    . '- Frekuensi Renkon & kalibrasi empiris 3-jaman Village.php: tercatat 143 hari >=50 mm (109 Waspada 50–100 mm, 24 Siaga 101–150 mm, 10 Awas >150 mm); dari 5.507 slot hujan 3-jaman basah diperoleh P75 = 5,1 mm (selaras >=5,0 mm sedang) & P90 = 15,5 mm (selaras >=15,0 mm lebat yang menangkap 143/143 atau 100% hari >=50 mm).',
                'fallback_text' => "**Data Resmi BMKG Stamet Singkawang — PosMet Paloh (WIOH / WMO 96535, 2016–2025):**\n"
                    . "• **Sumber & Stasiun Resmi:** Surat `e.B/ME.02.04/027/KSKJ/XII/2026` (14 Des 2026) dari Pos Meteorologi Paloh (**WIOH / WMO 96535**, koordinat **1,737531° LU, 109,322032° BT** / **1° 44' LU, 109° 19' BT**), mencakup **3.653 hari** & **29.224 slot 3-jaman** (0 data kosong; rata-rata **3.086,7 mm/thn**; tahun terbasah **2025: 3.548,2 mm**).\n"
                    . "• **Rekor Ekstrem 10 Tahun:** **Rx1day 327,5 mm/hari** (**7 Des 2019**), **Rx3day 616,8 mm** (**6–8 Des 2019**), serta **143 hari >=50 mm** (**109** Waspada, **24** Siaga, **10** Awas >150 mm).\n"
                    . '• **Kalibrasi Empiris 3-Jaman (`Village.php`):** Persentil **P75 = 5,1 mm** (selaras sedang >=5,0 mm) dan **P90 = 15,5 mm** (selaras lebat >=15,0 mm; menangkap **143/143 = 100%** hari hujan >=50 mm).',
            ],
            [
                'id' => 'sop_operator_desa',
                'source_label' => 'SOP Operasional Operator Desa JageSambas',
                'default' => false,
                'technical' => false,
                'roles' => ['operator_desa'],
                'keywords' => '/(verifikasi|antrean|laporan|tindak\s*lanjut|okupansi|posko|eskalasi|desa\s*saya|operator|status\s*laporan|pending|surut|selesai)/iu',
                'prompt_text' => "12. SOP OPERASIONAL OPERATOR DESA JAGESAMBAS:\n"
                    . "- Alur verifikasi laporan warga: menunggu_verifikasi -> sedang_ditinjau -> terverifikasi / memerlukan_perbaikan / ditolak / selesai (surut).\n"
                    . "- Operator Desa wajib mengecek foto & lokasi laporan sebelum mengubah status menjadi terverifikasi, lalu memutakhirkan okupansi/status posko di halaman Kelola Posko Desa.\n"
                    . '- Jika tinggi air lapangan terkonfirmasi >60 cm (Siaga 3 / Awas) atau kapasitas posko hampir penuh, segera eskalasikan ke Pusdalops PB BPBD (' . self::PUSDALOPS_PHONE . ' / VHF ' . self::PUSDALOPS_VHF . ').',
                'fallback_text' => "**SOP Operasional Operator Desa:**\n"
                    . "• **Alur Verifikasi:** `menunggu_verifikasi` -> `sedang_ditinjau` -> `terverifikasi` / `memerlukan_perbaikan` / `ditolak` / `selesai` (surut).\n"
                    . '• **Posko & Eskalasi:** Perbarui okupansi posko secara berkala dan laporkan segera ke Pusdalops (' . self::PUSDALOPS_PHONE . ') bila genangan >60 cm atau posko hampir penuh.',
            ],
            [
                'id' => 'sop_admin_bpbd',
                'source_label' => 'SOP Operasional Admin BPBD JageSambas',
                'default' => false,
                'technical' => false,
                'roles' => ['admin_bpbd'],
                'keywords' => '/(admin|bpbd|sinkron|bmkg|stale|override|status\s*siaga|penetapan|antrean|pending|operator|publikasi\s*model|audit|kabupaten|rekap)/iu',
                'prompt_text' => "13. SOP OPERASIONAL ADMIN BPBD KABUPATEN SAMBAS:\n"
                    . "- Admin BPBD dapat melakukan override verifikasi laporan lintas desa, menetapkan status siaga resmi desa, menyinkronkan prakiraan cuaca BMKG 3-jaman apabila ada kecamatan stale (>3 jam), mengelola data posko & akun operator desa, serta mempublikasikan model kerawanan AI.\n"
                    . '- Penetapan status darurat kabupaten tetap merujuk koordinasi pimpinan BPBD dan Bupati Sambas.',
                'fallback_text' => "**SOP Operasional Admin BPBD:**\n"
                    . '• Admin BPBD berwenang melakukan override verifikasi laporan, sinkronisasi ulang cuaca BMKG jika data >3 jam (*stale*), pembaruan status siaga resmi desa, dan pengelolaan posko/operator kabupaten.',
            ],
            [
                'id' => 'lstm_glofas_tma',
                'source_label' => 'Model LSTM Temporal & Copernicus GloFAS v4 + BPBD 2024–2025',
                'default' => false,
                'technical' => false,
                'roles' => null,
                'keywords' => '/\b(lstm|glofas|debit|banjir\s+kiriman|3\s*hari|t\+1|t\+2|t\+3|prediksi|prakiraan\s+sungai|ketinggian\s+genangan|tma|sepantai|gayung\s+bersambut|sijang|bwsk)\b/iu',
                'prompt_text' => "14. MODEL 2 TEMPORAL LSTM (t+1..t+3), DEBIT GLOFAS & GENANGAN BPBD 2024–2025:\n"
                    . "- JageSambas memadukan dua model saling melengkapi: Model 1 Random Forest Spasial (RF-v2.0-FABDEM120m = DI MANA kerawanan fisik) dan Model 2 LSTM Temporal (LSTM-v1.0-GloFAS-BMKG = KAPAN & SEBERAPA BESAR potensi banjir kiriman 1–3 hari ke depan).\n"
                    . "- Input Model LSTM: 14 hari deret historis debit sungai Copernicus GloFAS v4 pada 5 node DAS Sambas & DAS Selakau (proksi ilmiah sambil menanti Pos Duga Air resmi BWS Kalimantan I), curah hujan harian BMKG PosMet Paloh (termasuk API k=0,85), dan pasang surut harmonik BIG Ina-Tide Pemangkat.\n"
                    . "- Evaluasi Holdout 2024–2025 (zero leakage): NSE Hilir Sambas Besar t+1 = 0,977 (t+2 = 0,934; t+3 = 0,896) dan ROC-AUC terhadap kejadian banjir harian BPBD 2024–2025 sebesar 0,890 (t+1); mampu memberi peringatan dini 5–14 hari sebelum eskalasi 4 gelombang banjir besar 2024–2025.\n"
                    . "- Catatan Genangan Lapangan BPBD 2024–2025 (event-based pada permukiman/lantai rumah warga, bukan TMA sungai harian BWSK I): tercatat 72 desa terdampak dengan 51 desa memiliki angka kedalaman (maksimal Sepantai Sejangkung 221 cm, Gayung Bersambut Selakau 214 cm, Sijang Galing 165 cm, Bukit Segoler Tebas 155 cm, Semanga' Sejangkung 150 cm).",
                'fallback_text' => "**Model 2 LSTM (t+1..t+3) & Catatan Genangan BPBD 2024–2025:**\n"
                    . "• **Peringatan Dini Banjir Kiriman (`LSTM-v1.0-GloFAS-BMKG`):** Memprakirakan debit sungai 1–3 hari ke depan pada **Hilir Sambas Besar**, **Tengah Sambas**, dan **DAS Selakau** memakai **Copernicus GloFAS v4** (proksi ilmiah sambil menanti PDA resmi **BWSK I**), hujan **PosMet Paloh**, & pasut **BIG Pemangkat**.\n"
                    . "• **Kinerja Holdout 2024–2025:** NSE Hilir `t+1` **0,977** (`t+3` **0,896**) dan **ROC-AUC 0,890** terhadap hari banjir BPBD 2024–2025.\n"
                    . "• **Rekor Genangan BPBD 2024–2025 (51 desa berangka cm):** Tertinggi **Sepantai** (**221 cm**), **Gayung Bersambut** (**214 cm**), **Sijang** (**165 cm**), **Bukit Segoler** (**155 cm**), & **Semanga'** (**150 cm**).",
            ],
        ];
    }

    /**
     * Pilih modul pengetahuan yang paling relevan dengan pertanyaan dan role pengguna.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function selectRelevantSections(string $question, string $role = 'public', bool $hasLocationMatch = false): array
    {
        $selected = [];
        $matchedNonDefault = [];

        foreach (self::sections() as $section) {
            if (is_array($section['roles']) && ! in_array($role, $section['roles'], true)) {
                continue;
            }

            if ($section['default']) {
                $selected[$section['id']] = $section;

                continue;
            }

            $matched = (bool) preg_match($section['keywords'], $question);
            if ($section['technical'] && ! $matched) {
                continue;
            }

            if ($matched) {
                $matchedNonDefault[$section['id']] = $section;
            }
        }

        // Untuk role petugas yang bertanya kondisi umum/lokasi tanpa menyebut topik khusus, sertakan SOP role-nya
        if (empty($matchedNonDefault) && in_array($role, ['operator_desa', 'admin_bpbd'], true) && ! self::matchesOffTopicKeywords($question)) {
            $sopId = $role === 'operator_desa' ? 'sop_operator_desa' : 'sop_admin_bpbd';
            foreach (self::sections() as $section) {
                if ($section['id'] === $sopId) {
                    $matchedNonDefault[$sopId] = $section;
                    break;
                }
            }
        }

        // Jika pengguna menanyakan kondisi lokasi tanpa topik spesifik, sertakan ambang hujan & posko/moda ringkas
        if (empty($matchedNonDefault) && $hasLocationMatch) {
            foreach (self::sections() as $section) {
                if (in_array($section['id'], ['ambang_hujan', 'posko_moda'], true)) {
                    $matchedNonDefault[$section['id']] = $section;
                }
            }
        }

        foreach (array_slice($matchedNonDefault, 0, 4, true) as $id => $section) {
            $selected[$id] = $section;
        }

        return array_values($selected);
    }

    /**
     * Deteksi konservatif untuk pertanyaan yang jelas di luar domain kebencanaan JageSambas.
     *
     * @param array<int, string> $matchedSectionIds
     */
    public static function isClearlyOffTopic(
        string $question,
        bool $hasLocationMatch,
        array $matchedSectionIds,
        bool $hasFollowUpContext = false,
    ): bool {
        if ($hasLocationMatch) {
            return false;
        }

        $nonDefaultIds = array_values(array_filter(
            $matchedSectionIds,
            static fn (string $id): bool => $id !== 'core_darurat'
        ));
        if (! empty($nonDefaultIds)) {
            return false;
        }

        if (preg_match('/\b(banjir|hujan|cuaca|air|sungai|pasang|surut|rob|posko|evakuasi|siaga|waspada|awas|desa|kecamatan|sambas|bpbd|bnpb|bmkg|lapor|verifikasi|bencana|darurat|status|bantu|halo|hai|selamat|fitur|jagesambas|peta|krb|renkon|model|ml|disabilitas|lansia|listrik|tas|pusdalops|radio|kontak|aman|rawan|tinggi|kapasitas|okupansi|terdekat|terbaru|hari\s+ini|sekarang|mana\s+saja|tma|das|big|bwsk|paloh|staklim|stamet|para[\-\s]?para|pengungsian|korban|genangan|dusun|rt|rw|angin|petir|longsor|bandang)\b/iu', $question)) {
            return false;
        }

        return self::matchesOffTopicKeywords($question);
    }

    public static function matchesOffTopicKeywords(string $question): bool
    {
        return (bool) preg_match('/\b(resep|cara\s+masak(?!\s+air)|memasak(?!\s+air)|coding|koding|python|javascript|php|html|css|java|golang|sql|puisi|pantun|cerpen|lirik|lagu|film|sepak\s*bola|skor\s*bola|saham|crypto|bitcoin|matematika|integral|turunan|terjemahkan|translate|pacar|cinta|horoskop|zodiak|game|minecraft|mobile\s*legends|tugas\s*kuliah|skripsi\s+di\s+luar|sorting\s+array)\b/iu', $question);
    }
}
