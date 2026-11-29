@extends('layouts.app')

@section('title', 'Panduan Siaga & Keselamatan Banjir — JageSambas')

@section('content')
<div class="space-y-4 w-full">

    <!-- 1. TOP HEADER BAR: FULL WIDTH & ELEGAN -->
    <header class="bg-white border border-[#AEC3B0]/40 rounded-3xl p-3 md:py-2.5 md:px-4 shadow-sm flex items-center justify-between gap-3">
        <!-- Sisi Kiri: Judul & Subjudul -->
        <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-xl bg-[#E3EED4] text-[#0F2A1D] flex items-center justify-center font-extrabold shadow-inner shrink-0">
                <svg class="w-4 h-4 text-[#0F2A1D]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                </svg>
            </div>
            <div>
                <h1 class="text-sm md:text-base font-extrabold text-[#0F2A1D] tracking-tight leading-tight">Panduan Siaga & Keselamatan Banjir</h1>
                <p class="text-[10px] md:text-[11px] text-[#6B9071] font-medium leading-none">Pedoman Kesiapsiagaan, Tanggap Darurat & Mitigasi Mandiri Warga Kabupaten Sambas</p>
            </div>
        </div>

        <!-- Sisi Kanan: Tombol CTA Lapor Banjir & Profil -->
        <div class="flex items-center gap-2 shrink-0">
            @auth
                <a href="{{ route('warga.lapor') }}" 
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#0F2A1D] hover:bg-[#375534] text-[#E3EED4] text-xs font-bold transition-all shadow-sm shrink-0">
                    <svg class="w-3.5 h-3.5 text-amber-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>Lapor Banjir Cepat</span>
                </a>
                @include('components.profile-badge')
            @else
                <button type="button" 
                        onclick="bukaModalGuest()" 
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold transition-all shadow-sm shrink-0 cursor-pointer text-[#F3ECE2]"
                        style="background: linear-gradient(135deg, #531B24 0%, #6A2931 100%);">
                    <svg class="w-3.5 h-3.5 text-[#E7D8C3]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>Lapor Banjir Cepat</span>
                </button>
            @endauth
        </div>
    </header>

    <!-- 2. LAYOUT GRID 2 KOLOM (Desktop lg:grid-cols-12, gap-6) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <!-- ======================================================== -->
        <!-- KOLOM KIRI (lg:col-span-7): 3 FASE TINDAKAN SIAGA BANJIR  -->
        <!-- ======================================================== -->
        <div class="lg:col-span-7 space-y-4">
            
            <!-- Pengantar Singkat -->
            <div class="bg-gradient-to-r from-[#0F2A1D] to-[#375534] rounded-3xl p-4 text-white shadow-md flex items-center justify-between gap-4">
                <div class="space-y-1">
                    <span class="inline-block px-2.5 py-0.5 rounded-full bg-white/20 text-[#E3EED4] text-[10px] font-black uppercase tracking-wider">Protokol Mitigasi BPBD</span>
                    <h2 class="text-base font-extrabold tracking-tight">Kesiapsiagaan Menyelamatkan Jiwa & Aset</h2>
                    <p class="text-xs text-[#AEC3B0] leading-relaxed">Pahami tindakan cepat sebelum, saat, dan sesudah banjir luapan sungai atau pasang pasut di Kabupaten Sambas.</p>
                </div>
                <div class="w-12 h-12 rounded-2xl bg-white/10 border border-white/20 flex items-center justify-center shrink-0 text-2xl">
                    🛡️
                </div>
            </div>

            <!-- FASE 1: SEBELUM BANJIR (WASPADA) -->
            <div class="bg-white border-l-4 border-l-amber-500 border border-[#AEC3B0]/40 rounded-3xl p-4 md:p-5 shadow-sm space-y-3.5 hover:shadow-md transition-shadow">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <span class="w-7 h-7 rounded-xl bg-amber-100 text-amber-800 flex items-center justify-center font-black text-xs">1</span>
                        <div>
                            <h3 class="text-sm font-extrabold text-[#0F2A1D]">Fase Sebelum Banjir (Kesiapsiagaan & Waspada)</h3>
                            <p class="text-[11px] text-[#6B9071] font-medium">Langkah antisipasi saat curah hujan tinggi & sungai mulai meluap</p>
                        </div>
                    </div>
                    <span class="px-2.5 py-1 rounded-xl bg-amber-100 border border-amber-300 text-amber-800 text-[10px] font-bold">Waspada</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 pt-1 text-xs">
                    <div class="flex items-start gap-2 p-2.5 rounded-xl bg-[#F8FAF9] border border-[#AEC3B0]/30">
                        <span class="text-amber-600 mt-0.5">📌</span>
                        <div>
                            <span class="font-bold text-[#0F2A1D] block">Pantau Peta Kerawanan</span>
                            <span class="text-slate-600 text-[11px]">Cek level kerawanan desa di peta JageSambas secara berkala saat musim hujan.</span>
                        </div>
                    </div>
                    <div class="flex items-start gap-2 p-2.5 rounded-xl bg-[#F8FAF9] border border-[#AEC3B0]/30">
                        <span class="text-amber-600 mt-0.5">📁</span>
                        <div>
                            <span class="font-bold text-[#0F2A1D] block">Amankan Dokumen Penting</span>
                            <span class="text-slate-600 text-[11px]">Bungkus KK, KTP, dan sertifikat dalam kantong plastik kedap air di lantai atas.</span>
                        </div>
                    </div>
                    <div class="flex items-start gap-2 p-2.5 rounded-xl bg-[#F8FAF9] border border-[#AEC3B0]/30">
                        <span class="text-amber-600 mt-0.5">🧹</span>
                        <div>
                            <span class="font-bold text-[#0F2A1D] block">Bersihkan Saluran Air</span>
                            <span class="text-slate-600 text-[11px]">Got dan parit pekarangan harus bebas dari sampah plastik agar aliran lancar.</span>
                        </div>
                    </div>
                    <div class="flex items-start gap-2 p-2.5 rounded-xl bg-[#F8FAF9] border border-[#AEC3B0]/30">
                        <span class="text-amber-600 mt-0.5">🎒</span>
                        <div>
                            <span class="font-bold text-[#0F2A1D] block">Siapkan Tas Siaga Bencana</span>
                            <span class="text-slate-600 text-[11px]">Gunakan tas ransel berisi perbekalan darurat mandiri untuk 3 hari (lihat panel kanan).</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- FASE 2: SAAT BANJIR (SIAGA & DARURAT) -->
            <div class="bg-white border-l-4 border-l-rose-500 border border-[#AEC3B0]/40 rounded-3xl p-4 md:p-5 shadow-sm space-y-3.5 hover:shadow-md transition-shadow">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <span class="w-7 h-7 rounded-xl bg-rose-100 text-rose-800 flex items-center justify-center font-black text-xs">2</span>
                        <div>
                            <h3 class="text-sm font-extrabold text-[#0F2A1D]">Fase Saat Banjir (Siaga / Tanggap Darurat)</h3>
                            <p class="text-[11px] text-[#6B9071] font-medium">Tindakan darurat penyelamatan jiwa saat air masuk rumah</p>
                        </div>
                    </div>
                    <span class="px-2.5 py-1 rounded-xl bg-rose-100 border border-rose-300 text-rose-800 text-[10px] font-bold">Darurat</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 pt-1 text-xs">
                    <div class="flex items-start gap-2 p-2.5 rounded-xl bg-[#F8FAF9] border border-[#AEC3B0]/30">
                        <span class="text-rose-600 mt-0.5">⚡</span>
                        <div>
                            <span class="font-bold text-[#0F2A1D] block">Matikan Listrik & Cabut Gas</span>
                            <span class="text-slate-600 text-[11px]">Segera turunkan saklar MCB utama rumah dan lepaskan regulator tabung gas.</span>
                        </div>
                    </div>
                    <div class="flex items-start gap-2 p-2.5 rounded-xl bg-[#F8FAF9] border border-[#AEC3B0]/30">
                        <span class="text-rose-600 mt-0.5">🚫</span>
                        <div>
                            <span class="font-bold text-[#0F2A1D] block">Hindari Menerobos Arus Deras</span>
                            <span class="text-slate-600 text-[11px]">Air mengalir setinggi 15 cm sudah mampu menjatuhkan orang dan menyeret motor.</span>
                        </div>
                    </div>
                    <div class="flex items-start gap-2 p-2.5 rounded-xl bg-[#F8FAF9] border border-[#AEC3B0]/30">
                        <span class="text-rose-600 mt-0.5">🏃</span>
                        <div>
                            <span class="font-bold text-[#0F2A1D] block">Evakuasi ke Posko Terdekat</span>
                            <span class="text-slate-600 text-[11px]">Prioritaskan lansia, anak-anak, dan ibu hamil menuju posko pengungsian aman.</span>
                        </div>
                    </div>
                    <div class="flex items-start gap-2 p-2.5 rounded-xl bg-[#F8FAF9] border border-[#AEC3B0]/30">
                        <span class="text-rose-600 mt-0.5">📢</span>
                        <div>
                            <span class="font-bold text-[#0F2A1D] block">Lapor Kondisi Terkini</span>
                            <span class="text-slate-600 text-[11px]">Kirim foto dan titik koordinat melalui form pelaporan cepat JageSambas.</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- FASE 3: SETELAH BANJIR (PEMULIHAN) -->
            <div class="bg-white border-l-4 border-l-emerald-600 border border-[#AEC3B0]/40 rounded-3xl p-4 md:p-5 shadow-sm space-y-3.5 hover:shadow-md transition-shadow">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <span class="w-7 h-7 rounded-xl bg-emerald-100 text-emerald-800 flex items-center justify-center font-black text-xs">3</span>
                        <div>
                            <h3 class="text-sm font-extrabold text-[#0F2A1D]">Fase Setelah Banjir (Pemulihan & Sanitasi)</h3>
                            <p class="text-[11px] text-[#6B9071] font-medium">Pembersihan aman, pencegahan penyakit, dan pengecekan utilitas</p>
                        </div>
                    </div>
                    <span class="px-2.5 py-1 rounded-xl bg-emerald-100 border border-emerald-300 text-emerald-800 text-[10px] font-bold">Pemulihan</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 pt-1 text-xs">
                    <div class="flex items-start gap-2 p-2.5 rounded-xl bg-[#F8FAF9] border border-[#AEC3B0]/30">
                        <span class="text-emerald-700 mt-0.5">🔌</span>
                        <div>
                            <span class="font-bold text-[#0F2A1D] block">Uji Kelistrikan Sebelum Dinyalakan</span>
                            <span class="text-slate-600 text-[11px]">Pastikan seluruh colokan dan peralatan elektronik benar-benar kering sebelum dialiri listrik.</span>
                        </div>
                    </div>
                    <div class="flex items-start gap-2 p-2.5 rounded-xl bg-[#F8FAF9] border border-[#AEC3B0]/30">
                        <span class="text-emerald-700 mt-0.5">🐍</span>
                        <div>
                            <span class="font-bold text-[#0F2A1D] block">Waspadai Hewan Berbisa</span>
                            <span class="text-slate-600 text-[11px]">Periksa sudut lemari, kolong kasur, dan tumpukan barang terhadap ular atau kelabang.</span>
                        </div>
                    </div>
                    <div class="flex items-start gap-2 p-2.5 rounded-xl bg-[#F8FAF9] border border-[#AEC3B0]/30">
                        <span class="text-emerald-700 mt-0.5">🧼</span>
                        <div>
                            <span class="font-bold text-[#0F2A1D] block">Disinfeksi Sisa Lumpur</span>
                            <span class="text-slate-600 text-[11px]">Bersihkan lantai dengan desinfektan atau kaporit guna mencegah penyakit kencing tikus (leptospirosis).</span>
                        </div>
                    </div>
                    <div class="flex items-start gap-2 p-2.5 rounded-xl bg-[#F8FAF9] border border-[#AEC3B0]/30">
                        <span class="text-emerald-700 mt-0.5">🚰</span>
                        <div>
                            <span class="font-bold text-[#0F2A1D] block">Pastikan Air Minum Higienis</span>
                            <span class="text-slate-600 text-[11px]">Kuras sumur tercemar dan selalu masak air hingga mendidih sempurna sebelum diminum.</span>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        <!-- ======================================================== -->
        <!-- KOLOM KANAN (lg:col-span-5): CHECKLIST & ESTIMASI AIR   -->
        <!-- ======================================================== -->
        <div class="lg:col-span-5 space-y-4 lg:sticky lg:top-4">

            <!-- KARTU 1: CHECKLIST TAS SIAGA BENCANA (INTERAKTIF & LOCALSTORAGE) -->
            <div class="bg-white border border-[#AEC3B0]/40 rounded-3xl p-4 md:p-5 shadow-sm space-y-3.5">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <div class="w-7 h-7 rounded-lg bg-[#E3EED4] text-[#0F2A1D] flex items-center justify-center font-bold text-xs">
                            🎒
                        </div>
                        <div>
                            <h3 class="text-sm font-extrabold text-[#0F2A1D]">Tas Siaga Bencana (Checklist)</h3>
                            <p class="text-[10px] text-[#6B9071] font-semibold">Tersimpan otomatis di peramban Anda</p>
                        </div>
                    </div>
                    <button type="button" 
                            onclick="resetChecklist()" 
                            class="text-[11px] font-bold text-slate-400 hover:text-red-500 transition-colors cursor-pointer">
                        Reset
                    </button>
                </div>

                <!-- Progress Bar Checklist -->
                <div class="space-y-1.5 bg-[#F8FAF9] p-2.5 rounded-2xl border border-[#AEC3B0]/30">
                    <div class="flex items-center justify-between text-xs font-bold text-[#0F2A1D]">
                        <span id="checklist-counter">0 dari 7 barang siap</span>
                        <span id="checklist-percentage" class="text-emerald-700">0%</span>
                    </div>
                    <div class="w-full h-2 bg-slate-200 rounded-full overflow-hidden">
                        <div id="checklist-progress" class="h-full bg-emerald-600 transition-all duration-300 rounded-full" style="width: 0%"></div>
                    </div>
                </div>

                <!-- Daftar Checkbox -->
                <div class="space-y-2 text-xs font-medium text-[#0F2A1D]" id="checklist-items">
                    <label class="flex items-start gap-2.5 p-2 rounded-xl hover:bg-[#F8FAF9] transition-colors cursor-pointer select-none">
                        <input type="checkbox" onchange="updateChecklist()" data-index="0" class="mt-0.5 rounded text-emerald-700 focus:ring-emerald-500 w-4 h-4 cursor-pointer">
                        <span class="leading-snug">📄 Dokumen penting (KK, KTP, Ijazah dalam plastik kedap air)</span>
                    </label>
                    <label class="flex items-start gap-2.5 p-2 rounded-xl hover:bg-[#F8FAF9] transition-colors cursor-pointer select-none">
                        <input type="checkbox" onchange="updateChecklist()" data-index="1" class="mt-0.5 rounded text-emerald-700 focus:ring-emerald-500 w-4 h-4 cursor-pointer">
                        <span class="leading-snug">💊 Kotak P3K, obat rutin keluarga & minyak kayu putih</span>
                    </label>
                    <label class="flex items-start gap-2.5 p-2 rounded-xl hover:bg-[#F8FAF9] transition-colors cursor-pointer select-none">
                        <input type="checkbox" onchange="updateChecklist()" data-index="2" class="mt-0.5 rounded text-emerald-700 focus:ring-emerald-500 w-4 h-4 cursor-pointer">
                        <span class="leading-snug">🔦 Senter tahan air beserta baterai cadangan</span>
                    </label>
                    <label class="flex items-start gap-2.5 p-2 rounded-xl hover:bg-[#F8FAF9] transition-colors cursor-pointer select-none">
                        <input type="checkbox" onchange="updateChecklist()" data-index="3" class="mt-0.5 rounded text-emerald-700 focus:ring-emerald-500 w-4 h-4 cursor-pointer">
                        <span class="leading-snug">🔋 Powerbank baterai penuh & kabel data ponsel</span>
                    </label>
                    <label class="flex items-start gap-2.5 p-2 rounded-xl hover:bg-[#F8FAF9] transition-colors cursor-pointer select-none">
                        <input type="checkbox" onchange="updateChecklist()" data-index="4" class="mt-0.5 rounded text-emerald-700 focus:ring-emerald-500 w-4 h-4 cursor-pointer">
                        <span class="leading-snug">👕 Pakaian ganti 3 hari, jas hujan & selimut tipis</span>
                    </label>
                    <label class="flex items-start gap-2.5 p-2 rounded-xl hover:bg-[#F8FAF9] transition-colors cursor-pointer select-none">
                        <input type="checkbox" onchange="updateChecklist()" data-index="5" class="mt-0.5 rounded text-emerald-700 focus:ring-emerald-500 w-4 h-4 cursor-pointer">
                        <span class="leading-snug">🍞 Makanan siap saji & air minum botol untuk 3 hari</span>
                    </label>
                    <label class="flex items-start gap-2.5 p-2 rounded-xl hover:bg-[#F8FAF9] transition-colors cursor-pointer select-none">
                        <input type="checkbox" onchange="updateChecklist()" data-index="6" class="mt-0.5 rounded text-emerald-700 focus:ring-emerald-500 w-4 h-4 cursor-pointer">
                        <span class="leading-snug">💵 Uang tunai secukupnya, peluit darurat & masker</span>
                    </label>
                </div>
            </div>

            <!-- KARTU 2: PANDUAN ESTIMASI TINGGI AIR UNTUK PELAPORAN -->
            <div class="bg-white border border-[#AEC3B0]/40 rounded-3xl p-4 md:p-5 shadow-sm space-y-3">
                <div class="flex items-center gap-2">
                    <div class="w-7 h-7 rounded-lg bg-[#E3EED4] text-[#0F2A1D] flex items-center justify-center font-bold text-xs">
                        📏
                    </div>
                    <div>
                        <h3 class="text-sm font-extrabold text-[#0F2A1D]">Panduan Estimasi Tinggi Air</h3>
                        <p class="text-[10px] text-[#6B9071] font-semibold">Tolak ukur visual untuk akurasi laporan warga</p>
                    </div>
                </div>

                <div class="space-y-2 text-xs">
                    <!-- Semata Kaki -->
                    <div class="p-2.5 rounded-xl border border-sky-200 bg-sky-50/60 flex items-start justify-between gap-2">
                        <div>
                            <div class="font-extrabold text-sky-900 flex items-center gap-1.5">
                                <span>💧 Semata Kaki</span>
                                <span class="text-[11px] font-bold text-sky-700">(~10 - 20 cm)</span>
                            </div>
                            <p class="text-[11px] text-slate-600 mt-0.5">Genangan di pekarangan/jalan. Kendaraan masih dapat melintas perlahan.</p>
                        </div>
                        <span class="px-2 py-0.5 rounded-lg bg-sky-200/80 text-sky-800 text-[10px] font-bold shrink-0">Aman</span>
                    </div>

                    <!-- Selutut -->
                    <div class="p-2.5 rounded-xl border border-amber-200 bg-amber-50/60 flex items-start justify-between gap-2">
                        <div>
                            <div class="font-extrabold text-amber-900 flex items-center gap-1.5">
                                <span>🌊 Selutut</span>
                                <span class="text-[11px] font-bold text-amber-700">(~30 - 50 cm)</span>
                            </div>
                            <p class="text-[11px] text-slate-600 mt-0.5">Air masuk teras. Sepeda motor rentan mogok. Pindahkan perabot berharga.</p>
                        </div>
                        <span class="px-2 py-0.5 rounded-lg bg-amber-200/80 text-amber-800 text-[10px] font-bold shrink-0">Waspada</span>
                    </div>

                    <!-- Sepinggang -->
                    <div class="p-2.5 rounded-xl border border-orange-200 bg-orange-50/60 flex items-start justify-between gap-2">
                        <div>
                            <div class="font-extrabold text-orange-900 flex items-center gap-1.5">
                                <span>⚠️ Sepinggang</span>
                                <span class="text-[11px] font-bold text-orange-700">(~60 - 90 cm)</span>
                            </div>
                            <p class="text-[11px] text-slate-600 mt-0.5">Arus deras berbahaya. Interior terendam. Lansia dan anak wajib evakuasi.</p>
                        </div>
                        <span class="px-2 py-0.5 rounded-lg bg-orange-200/80 text-orange-800 text-[10px] font-bold shrink-0">Siaga</span>
                    </div>

                    <!-- Sedada+ -->
                    <div class="p-2.5 rounded-xl border border-rose-200 bg-rose-50/60 flex items-start justify-between gap-2">
                        <div>
                            <div class="font-extrabold text-rose-900 flex items-center gap-1.5">
                                <span>🚨 Sedada+</span>
                                <span class="text-[11px] font-bold text-rose-700">(>100 cm)</span>
                            </div>
                            <p class="text-[11px] text-slate-600 mt-0.5">Akses lumpuh total. Putus listrik segera, mengungsi ke tempat aman atau posko.</p>
                        </div>
                        <span class="px-2 py-0.5 rounded-lg bg-rose-200/80 text-rose-800 text-[10px] font-bold shrink-0">Awas</span>
                    </div>
                </div>
            </div>

        </div>

    </div>

</div>
@endsection

@push('scripts')
<script>
    const STORAGE_KEY = 'jagesambas_tas_siaga';

    function loadChecklist() {
        try {
            const saved = JSON.parse(localStorage.getItem(STORAGE_KEY) || '[]');
            const checkboxes = document.querySelectorAll('#checklist-items input[type="checkbox"]');
            checkboxes.forEach((cb) => {
                const idx = parseInt(cb.dataset.index, 10);
                cb.checked = saved.includes(idx);
            });
            renderProgress();
        } catch (e) {
            console.warn('Gagal memuat checklist dari localStorage', e);
        }
    }

    function updateChecklist() {
        const checkboxes = document.querySelectorAll('#checklist-items input[type="checkbox"]');
        const checkedIndices = [];
        checkboxes.forEach((cb) => {
            if (cb.checked) {
                checkedIndices.push(parseInt(cb.dataset.index, 10));
            }
        });
        localStorage.setItem(STORAGE_KEY, JSON.stringify(checkedIndices));
        renderProgress();
    }

    function renderProgress() {
        const checkboxes = document.querySelectorAll('#checklist-items input[type="checkbox"]');
        const total = checkboxes.length;
        let checkedCount = 0;
        checkboxes.forEach(cb => {
            if (cb.checked) checkedCount++;
        });

        const pct = total > 0 ? Math.round((checkedCount / total) * 100) : 0;
        
        const counterEl = document.getElementById('checklist-counter');
        const pctEl = document.getElementById('checklist-percentage');
        const progressEl = document.getElementById('checklist-progress');

        if (counterEl) counterEl.textContent = `${checkedCount} dari ${total} barang siap`;
        if (pctEl) pctEl.textContent = `${pct}%`;
        if (progressEl) {
            progressEl.style.width = `${pct}%`;
            if (pct === 100) {
                progressEl.className = 'h-full bg-emerald-500 transition-all duration-300 rounded-full';
            } else if (pct >= 50) {
                progressEl.className = 'h-full bg-teal-600 transition-all duration-300 rounded-full';
            } else {
                progressEl.className = 'h-full bg-amber-500 transition-all duration-300 rounded-full';
            }
        }
    }

    function resetChecklist() {
        if (confirm('Atur ulang seluruh checklist Tas Siaga Bencana?')) {
            localStorage.removeItem(STORAGE_KEY);
            const checkboxes = document.querySelectorAll('#checklist-items input[type="checkbox"]');
            checkboxes.forEach(cb => cb.checked = false);
            renderProgress();
        }
    }

    document.addEventListener('DOMContentLoaded', loadChecklist);
</script>
@endpush
