@extends('layouts.app')

@section('title', 'Panduan Siaga & Keselamatan Banjir — JageSambas')

@section('content')
<div class="space-y-4 w-full">

    <!-- 1. TOP HEADER BAR: FULL WIDTH & ELEGAN -->
    <header class="bg-white border border-[#E5E9F0] rounded-2xl px-4 py-3 shadow-2xs flex items-center justify-between gap-3">
        <!-- Sisi Kiri: Judul & Subjudul -->
        <div class="flex items-center gap-3 min-w-0">
            <div class="w-9 h-9 rounded-xl bg-[#FFF3E8] border border-[#FDBA74]/70 text-[#EA580C] flex items-center justify-center font-extrabold shadow-inner shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                </svg>
            </div>
            <div class="min-w-0">
                <h1 class="text-sm md:text-base font-extrabold text-[#162A45] tracking-tight leading-tight truncate">Panduan Siaga &amp; Keselamatan Banjir</h1>
                <p class="text-[11px] text-[#5A6B82] font-medium leading-snug mt-0.5 truncate">Pedoman Kesiapsiagaan, Tanggap Darurat &amp; Mitigasi Mandiri Warga Kabupaten Sambas</p>
            </div>
        </div>

        <!-- Sisi Kanan: Profil -->
        @auth
            <div class="flex items-center gap-2 shrink-0">
                @include('components.profile-badge')
            </div>
        @endauth
    </header>

    <!-- 2. LAYOUT GRID 2 KOLOM (Desktop lg:grid-cols-12, gap-6) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <!-- ======================================================== -->
        <!-- KOLOM KIRI (lg:col-span-7): 3 FASE TINDAKAN SIAGA BANJIR  -->
        <!-- ======================================================== -->
        <div class="lg:col-span-7 space-y-4">
            
            <!-- Pengantar Singkat -->
            <div class="bg-gradient-to-r from-[#162A45] to-[#0F1E33] rounded-3xl p-4 sm:p-5 text-white shadow-sm flex items-center justify-between gap-4">
                <div class="space-y-1">
                    <span class="inline-block px-2.5 py-0.5 rounded-full bg-[#F26513]/20 border border-[#FDBA74]/40 text-[#FDBA74] text-[11px] font-black uppercase tracking-wider">Protokol Mitigasi BNPB &amp; BPBD</span>
                    <h2 class="text-base font-extrabold tracking-tight text-white">Kesiapsiagaan Menyelamatkan Jiwa &amp; Aset</h2>
                    <p class="text-xs text-slate-300 leading-relaxed">Pahami tindakan cepat sebelum, saat, dan sesudah banjir luapan sungai maupun pasang surut di Kabupaten Sambas.</p>
                </div>
                <div class="w-12 h-12 rounded-2xl bg-white/10 border border-white/15 flex items-center justify-center shrink-0">
                    <svg class="w-6 h-6 text-[#FDBA74]" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 2L4 5v6.09c0 5.05 3.41 9.76 8 10.91 4.59-1.15 8-5.86 8-10.91V5l-8-3z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4"/>
                    </svg>
                </div>
            </div>

            <!-- KARTU ASISTEN SIAGA BPBD (AI GROUNDED DOKUMEN RESMI) -->
            <div class="bg-white border border-[#E5E9F0] rounded-3xl p-4 shadow-sm space-y-3">
                <div class="flex items-start gap-2.5">
                    <div class="w-8 h-8 rounded-xl bg-[#FFF3E8] border border-[#FDBA74]/70 text-[#EA580C] flex items-center justify-center shrink-0 mt-0.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <h3 class="text-sm font-extrabold text-[#162A45] leading-snug">Asisten Siaga BPBD (AI Berbasis Dokumen Resmi)</h3>
                        <p class="text-[11px] text-[#5A6B82] font-medium leading-snug mt-0.5">Ketuk topik cepat di bawah atau tombol asisten mengambang untuk bertanya seputar KRB, Renkon, SOP BNPB, &amp; posko.</p>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-1.5 sm:gap-2">
                    <button type="button"
                            onclick="openBpbdAssistant('Apa ambang curah hujan Waspada, Siaga, dan Awas menurut Renkon BPBD Sambas?')"
                            class="w-full text-center whitespace-nowrap truncate px-2.5 py-2 rounded-xl bg-[#F5F7FA] hover:bg-[#FFF3E8] border border-[#DCE3EC] hover:border-[#FDBA74]/70 text-[11px] font-bold text-[#162A45] hover:text-[#EA580C] transition-colors cursor-pointer">
                        Ambang Hujan Renkon
                    </button>
                    <button type="button"
                            onclick="openBpbdAssistant('Jelaskan mekanisme Banjir Kiriman Hulu-Hilir DAS Sambas')"
                            class="w-full text-center whitespace-nowrap truncate px-2.5 py-2 rounded-xl bg-[#F5F7FA] hover:bg-[#FFF3E8] border border-[#DCE3EC] hover:border-[#FDBA74]/70 text-[11px] font-bold text-[#162A45] hover:text-[#EA580C] transition-colors cursor-pointer">
                        Banjir Kiriman DAS
                    </button>
                    <button type="button"
                            onclick="openBpbdAssistant('Bagaimana aturan Para-Para & prioritas evakuasi disabilitas di Sambas?')"
                            class="w-full text-center whitespace-nowrap truncate px-2.5 py-2 rounded-xl bg-[#F5F7FA] hover:bg-[#FFF3E8] border border-[#DCE3EC] hover:border-[#FDBA74]/70 text-[11px] font-bold text-[#162A45] hover:text-[#EA580C] transition-colors cursor-pointer">
                        Para-Para &amp; Disabilitas
                    </button>
                    <button type="button"
                            onclick="openBpbdAssistant('Sebutkan daftar posko resmi BPBD di Tebas & Sejangkung dan kontak Pusdalops')"
                            class="w-full text-center whitespace-nowrap truncate px-2.5 py-2 rounded-xl bg-[#F5F7FA] hover:bg-[#FFF3E8] border border-[#DCE3EC] hover:border-[#FDBA74]/70 text-[11px] font-bold text-[#162A45] hover:text-[#EA580C] transition-colors cursor-pointer">
                        14 Posko &amp; Pusdalops
                    </button>
                </div>
            </div>

            <!-- FASE 1: SEBELUM BANJIR (PRABENCANA / KESIAPSIAGAAN) -->
            <div class="bg-white border border-[#E5E9F0] rounded-3xl p-4 md:p-5 shadow-2xs space-y-3.5">
                <div class="space-y-1.5">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="w-6 h-6 rounded-lg bg-amber-100 text-amber-800 flex items-center justify-center font-black text-[11px] shrink-0">1</span>
                            <span class="text-[11px] font-extrabold uppercase tracking-wider text-amber-800">Tahap 1</span>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full bg-amber-100 border border-amber-300 text-amber-800 text-[10.5px] font-bold shrink-0">Prabencana</span>
                    </div>
                    <div>
                        <h3 class="text-[13px] sm:text-sm font-extrabold text-[#162A45] leading-snug">Fase Sebelum Banjir (Kesiapsiagaan)</h3>
                        <p class="text-[11px] text-[#5A6B82] font-medium mt-0.5">Langkah antisipasi saat curah hujan tinggi &amp; potensi sungai meluap</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 pt-1 text-xs">
                    <div class="flex items-start gap-2.5 p-2.5 rounded-xl bg-[#F8F9FB] border border-[#E5E9F0]">
                        <div class="w-6 h-6 rounded-lg bg-amber-100 text-amber-700 flex items-center justify-center shrink-0 mt-0.5">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/></svg>
                        </div>
                        <div>
                            <span class="font-bold text-[#162A45] block">Pantau Peta &amp; Prakiraan Cuaca</span>
                            <span class="text-slate-600 text-[11px]">Cek kerawanan desa di JageSambas dan prakiraan BMKG secara berkala saat musim hujan.</span>
                        </div>
                    </div>
                    <div class="flex items-start gap-2.5 p-2.5 rounded-xl bg-[#F8F9FB] border border-[#E5E9F0]">
                        <div class="w-6 h-6 rounded-lg bg-amber-100 text-amber-700 flex items-center justify-center shrink-0 mt-0.5">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"/></svg>
                        </div>
                        <div>
                            <span class="font-bold text-[#162A45] block">Amankan Dokumen &amp; Elektronik</span>
                            <span class="text-slate-600 text-[11px]">Simpan KK, KTP, sertifikat dalam plastik kedap air, serta naikkan barang elektronik ke tempat tinggi.</span>
                        </div>
                    </div>
                    <div class="flex items-start gap-2.5 p-2.5 rounded-xl bg-[#F8F9FB] border border-[#E5E9F0]">
                        <div class="w-6 h-6 rounded-lg bg-amber-100 text-amber-700 flex items-center justify-center shrink-0 mt-0.5">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a2 2 0 01-2.828 0l-4.243-4.243a8 8 0 1111.314 0z"/><circle cx="12" cy="11" r="3"/></svg>
                        </div>
                        <div>
                            <span class="font-bold text-[#162A45] block">Bersihkan Parit &amp; Tentukan Titik Kumpul</span>
                            <span class="text-slate-600 text-[11px]">Pastikan got bebas sampah dan sepakati rute serta titik kumpul evakuasi bersama seluruh keluarga.</span>
                        </div>
                    </div>
                    <div class="flex items-start gap-2.5 p-2.5 rounded-xl bg-[#F8F9FB] border border-[#E5E9F0]">
                        <div class="w-6 h-6 rounded-lg bg-amber-100 text-amber-700 flex items-center justify-center shrink-0 mt-0.5">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                        </div>
                        <div>
                            <span class="font-bold text-[#162A45] block">Siapkan Tas Siaga Bencana (72 Jam)</span>
                            <span class="text-slate-600 text-[11px]">Siapkan ransel tahan air berisi perbekalan darurat 3 hari di lokasi yang mudah dijangkau (lihat panel kanan).</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- FASE 2: SAAT BANJIR (TANGGAP DARURAT) -->
            <div class="bg-white border border-[#E5E9F0] rounded-3xl p-4 md:p-5 shadow-2xs space-y-3.5">
                <div class="space-y-1.5">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="w-6 h-6 rounded-lg bg-rose-100 text-rose-800 flex items-center justify-center font-black text-[11px] shrink-0">2</span>
                            <span class="text-[11px] font-extrabold uppercase tracking-wider text-rose-800">Tahap 2</span>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full bg-rose-100 border border-rose-300 text-rose-800 text-[10.5px] font-bold shrink-0">Darurat</span>
                    </div>
                    <div>
                        <h3 class="text-[13px] sm:text-sm font-extrabold text-[#162A45] leading-snug">Fase Saat Banjir (Tanggap Darurat)</h3>
                        <p class="text-[11px] text-[#5A6B82] font-medium mt-0.5">Tindakan darurat penyelamatan jiwa saat air mulai masuk rumah</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 pt-1 text-xs">
                    <div class="flex items-start gap-2.5 p-2.5 rounded-xl bg-[#F8F9FB] border border-[#E5E9F0]">
                        <div class="w-6 h-6 rounded-lg bg-rose-100 text-rose-700 flex items-center justify-center shrink-0 mt-0.5">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                        </div>
                        <div>
                            <span class="font-bold text-[#162A45] block">Matikan Listrik &amp; Gas Secara Aman</span>
                            <span class="text-slate-600 text-[11px]">Turunkan saklar MCB utama &amp; lepas regulator gas <strong>hanya saat tangan/kaki kering</strong> (tidak berdiri di genangan).</span>
                        </div>
                    </div>
                    <div class="flex items-start gap-2.5 p-2.5 rounded-xl bg-[#F8F9FB] border border-[#E5E9F0]">
                        <div class="w-6 h-6 rounded-lg bg-rose-100 text-rose-700 flex items-center justify-center shrink-0 mt-0.5">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                        </div>
                        <div>
                            <span class="font-bold text-[#162A45] block">Hindari Arus, Kabel Listrik &amp; Awasi Anak</span>
                            <span class="text-slate-600 text-[11px]">Air mengalir 15 cm mampu menyeret orang/motor. Jauhi tiang/kabel listrik menjuntai dan larang anak bermain di banjir.</span>
                        </div>
                    </div>
                    <div class="flex items-start gap-2.5 p-2.5 rounded-xl bg-[#F8F9FB] border border-[#E5E9F0]">
                        <div class="w-6 h-6 rounded-lg bg-rose-100 text-rose-700 flex items-center justify-center shrink-0 mt-0.5">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        </div>
                        <div>
                            <span class="font-bold text-[#162A45] block">Prioritaskan Kelompok Rentan</span>
                            <span class="text-slate-600 text-[11px]">Dahulukan lansia, balita/anak, ibu hamil/menyusui, penyandang disabilitas, &amp; penderita sakit kronis ke posko aman.</span>
                        </div>
                    </div>
                    <div class="flex items-start gap-2.5 p-2.5 rounded-xl bg-[#F8F9FB] border border-[#E5E9F0]">
                        <div class="w-6 h-6 rounded-lg bg-rose-100 text-rose-700 flex items-center justify-center shrink-0 mt-0.5">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/></svg>
                        </div>
                        <div>
                            <span class="font-bold text-[#162A45] block">Lapor Kondisi Terkini</span>
                            <span class="text-slate-600 text-[11px]">Kirim bukti foto, tinggi air, dan titik GPS lewat JageSambas agar petugas desa dan BPBD cepat merespons.</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- FASE 3: SETELAH BANJIR (PEMULIHAN & SANITASI) -->
            <div class="bg-white border border-[#E5E9F0] rounded-3xl p-4 md:p-5 shadow-2xs space-y-3.5">
                <div class="space-y-1.5">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="w-6 h-6 rounded-lg bg-emerald-100 text-emerald-800 flex items-center justify-center font-black text-[11px] shrink-0">3</span>
                            <span class="text-[11px] font-extrabold uppercase tracking-wider text-emerald-800">Tahap 3</span>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 border border-emerald-300 text-emerald-800 text-[10.5px] font-bold shrink-0">Pemulihan</span>
                    </div>
                    <div>
                        <h3 class="text-[13px] sm:text-sm font-extrabold text-[#162A45] leading-snug">Fase Setelah Banjir (Pemulihan &amp; Sanitasi)</h3>
                        <p class="text-[11px] text-[#5A6B82] font-medium mt-0.5">Kembali secara aman, pembersihan higienis, dan pengecekan utilitas</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 pt-1 text-xs">
                    <div class="flex items-start gap-2.5 p-2.5 rounded-xl bg-[#F8F9FB] border border-[#E5E9F0]">
                        <div class="w-6 h-6 rounded-lg bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0 mt-0.5">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                        </div>
                        <div>
                            <span class="font-bold text-[#162A45] block">Tunggu Aman &amp; Cek Struktur Rumah</span>
                            <span class="text-slate-600 text-[11px]">Tunggu pernyataan aman dari BPBD/aparat desa sebelum pulang. Periksa dinding retak atau fondasi rapuh sebelum masuk.</span>
                        </div>
                    </div>
                    <div class="flex items-start gap-2.5 p-2.5 rounded-xl bg-[#F8F9FB] border border-[#E5E9F0]">
                        <div class="w-6 h-6 rounded-lg bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0 mt-0.5">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                        </div>
                        <div>
                            <span class="font-bold text-[#162A45] block">Uji Kelistrikan Sebelum Dinyalakan</span>
                            <span class="text-slate-600 text-[11px]">Pastikan panel MCB, stopkontak, dan seluruh peralatan elektronik benar-benar kering sebelum dialiri listrik.</span>
                        </div>
                    </div>
                    <div class="flex items-start gap-2.5 p-2.5 rounded-xl bg-[#F8F9FB] border border-[#E5E9F0]">
                        <div class="w-6 h-6 rounded-lg bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0 mt-0.5">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                        </div>
                        <div>
                            <span class="font-bold text-[#162A45] block">Waspada Hewan Berbisa &amp; Disinfeksi</span>
                            <span class="text-slate-600 text-[11px]">Cek kolong/lemari dari ular atau kelabang. Pakai alas kaki tertutup &amp; bersihkan lumpur dengan disinfektan cegah leptospirosis.</span>
                        </div>
                    </div>
                    <div class="flex items-start gap-2.5 p-2.5 rounded-xl bg-[#F8F9FB] border border-[#E5E9F0]">
                        <div class="w-6 h-6 rounded-lg bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0 mt-0.5">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3.1L6.3 11.2A6.5 6.5 0 1017.7 11.2L12 3.1z"/></svg>
                        </div>
                        <div>
                            <span class="font-bold text-[#162A45] block">Air Higienis &amp; Lapor Kerusakan</span>
                            <span class="text-slate-600 text-[11px]">Kuras sumur tercemar, masak air hingga mendidih sebelum diminum, dan laporkan kerusakan/kebutuhan ke aparat desa.</span>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        <!-- ======================================================== -->
        <!-- KOLOM KANAN (lg:col-span-5): CHECKLIST & ESTIMASI AIR   -->
        <!-- ======================================================== -->
        <div class="lg:col-span-5 space-y-4 lg:sticky lg:top-4">

            <!-- KARTU 1: CHECKLIST TAS SIAGA BENCANA (3 TAB WAJIB + 1 TAB KHUSUS OPSIONAL) -->
            <div class="bg-white border border-[#E5E9F0] rounded-3xl p-4 md:p-5 shadow-sm space-y-3">
                <div class="flex items-start justify-between gap-2.5">
                    <div class="flex items-start gap-2.5 min-w-0 flex-1">
                        <div class="w-8 h-8 rounded-xl bg-[#FFF3E8] border border-[#FDBA74]/70 text-[#EA580C] flex items-center justify-center shrink-0 mt-0.5">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                        </div>
                        <div class="min-w-0">
                            <h3 class="text-sm font-extrabold text-[#162A45] leading-snug">Tas Siaga Bencana (Standar BNPB)</h3>
                            <p class="text-[11px] text-[#5A6B82] font-medium leading-snug mt-0.5">3 golongan wajib + 1 khusus opsional · tersimpan otomatis</p>
                        </div>
                    </div>
                    <button type="button"
                            onclick="resetChecklist()"
                            class="shrink-0 inline-flex items-center px-2.5 py-1 rounded-lg border border-[#E5E9F0] bg-[#F8F9FB] hover:bg-red-50 hover:border-red-200 text-[11px] font-bold text-[#5A6B82] hover:text-red-600 transition-colors cursor-pointer whitespace-nowrap">
                        Reset
                    </button>
                </div>

                <!-- Progress Bar Keseluruhan (Hanya Menghitung 9 Barang Wajib Universal) -->
                <div class="space-y-1.5 bg-[#F8F9FB] p-2.5 rounded-2xl border border-[#E5E9F0]">
                    <div class="flex items-center justify-between text-xs font-bold text-[#162A45]">
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <span id="checklist-counter">0 dari 9 barang wajib siap</span>
                            <span id="checklist-optional-pill" class="hidden px-1.5 py-0.5 rounded-md bg-[#FFF3E8] border border-[#FDBA74]/70 text-[#EA580C] text-[11px] font-bold">+0 khusus</span>
                        </div>
                        <span id="checklist-percentage" class="text-emerald-700 shrink-0">0%</span>
                    </div>
                    <div class="w-full h-2 bg-slate-200 rounded-full overflow-hidden">
                        <div id="checklist-progress" class="h-full bg-emerald-600 transition-all duration-300 rounded-full" style="width: 0%"></div>
                    </div>
                </div>

                <!-- Tab Golongan Ringkas (3 Wajib + 1 Khusus Opsional) -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-1 p-1 rounded-xl bg-[#F5F7FA] border border-[#DCE3EC] text-[11px] font-bold select-none">
                    <button type="button" onclick="setChecklistTab('wajib')" id="tab-cl-wajib"
                            class="cl-tab-btn py-1.5 px-1 rounded-lg transition-all text-center bg-[#162A45] text-white shadow-2xs cursor-pointer truncate">
                        Wajib <span id="cl-count-wajib" class="opacity-80">(0/4)</span>
                    </button>
                    <button type="button" onclick="setChecklistTab('logistik')" id="tab-cl-logistik"
                            class="cl-tab-btn py-1.5 px-1 rounded-lg transition-all text-center text-[#5A6B82] hover:text-[#162A45] hover:bg-white/80 cursor-pointer truncate">
                        Logistik <span id="cl-count-logistik" class="opacity-80">(0/3)</span>
                    </button>
                    <button type="button" onclick="setChecklistTab('medis')" id="tab-cl-medis"
                            class="cl-tab-btn py-1.5 px-1 rounded-lg transition-all text-center text-[#5A6B82] hover:text-[#162A45] hover:bg-white/80 cursor-pointer truncate">
                        Medis <span id="cl-count-medis" class="opacity-80">(0/2)</span>
                    </button>
                    <button type="button" onclick="setChecklistTab('khusus')" id="tab-cl-khusus"
                            class="cl-tab-btn py-1.5 px-1 rounded-lg transition-all text-center text-[#5A6B82] hover:text-[#162A45] hover:bg-white/80 cursor-pointer truncate">
                        Khusus <span id="cl-count-khusus" class="opacity-80">(0/3)</span>
                    </button>
                </div>

                <!-- Catatan Opsional Khusus Tab ke-4 -->
                <div id="cl-khusus-note" class="hidden px-3 py-2 rounded-xl bg-[#F8F9FB] border border-[#E5E9F0] text-[11px] text-[#5A6B82] font-medium leading-snug">
                    <strong class="text-[#162A45]">Opsional:</strong> Sesuaikan dengan anggota keluarga di rumah. Item di tab ini tidak memengaruhi persentase kesiapan utama (9 barang wajib).
                </div>

                <!-- Daftar Checkbox per Golongan -->
                <div class="space-y-1.5 text-xs font-medium text-[#162A45]" id="checklist-items">
                    <!-- Golongan 1: Wajib (Dokumen, Uang & Alat Darurat) -->
                    <label data-group="wajib" class="cl-row flex items-start gap-2.5 p-2 rounded-xl hover:bg-[#F5F7FA] transition-colors cursor-pointer select-none">
                        <input type="checkbox" onchange="updateChecklist()" data-index="0" data-group="wajib" class="mt-0.5 rounded text-emerald-700 focus:ring-emerald-500 w-4 h-4 cursor-pointer shrink-0">
                        <span class="leading-snug">Dokumen penting (KK, KTP, akta, ijazah) dalam plastik kedap air</span>
                    </label>
                    <label data-group="wajib" class="cl-row flex items-start gap-2.5 p-2 rounded-xl hover:bg-[#F5F7FA] transition-colors cursor-pointer select-none">
                        <input type="checkbox" onchange="updateChecklist()" data-index="1" data-group="wajib" class="mt-0.5 rounded text-emerald-700 focus:ring-emerald-500 w-4 h-4 cursor-pointer shrink-0">
                        <span class="leading-snug">Uang tunai secukupnya &amp; daftar nomor darurat tercetak</span>
                    </label>
                    <label data-group="wajib" class="cl-row flex items-start gap-2.5 p-2 rounded-xl hover:bg-[#F5F7FA] transition-colors cursor-pointer select-none">
                        <input type="checkbox" onchange="updateChecklist()" data-index="2" data-group="wajib" class="mt-0.5 rounded text-emerald-700 focus:ring-emerald-500 w-4 h-4 cursor-pointer shrink-0">
                        <span class="leading-snug">Senter tahan air, baterai cadangan &amp; peluit darurat</span>
                    </label>
                    <label data-group="wajib" class="cl-row flex items-start gap-2.5 p-2 rounded-xl hover:bg-[#F5F7FA] transition-colors cursor-pointer select-none">
                        <input type="checkbox" onchange="updateChecklist()" data-index="3" data-group="wajib" class="mt-0.5 rounded text-emerald-700 focus:ring-emerald-500 w-4 h-4 cursor-pointer shrink-0">
                        <span class="leading-snug">Powerbank penuh, kabel ponsel &amp; radio portabel cadangan</span>
                    </label>

                    <!-- Golongan 2: Logistik (Pangan, Sandang & Sanitasi 72 Jam) -->
                    <label data-group="logistik" class="cl-row hidden flex items-start gap-2.5 p-2 rounded-xl hover:bg-[#F5F7FA] transition-colors cursor-pointer select-none">
                        <input type="checkbox" onchange="updateChecklist()" data-index="4" data-group="logistik" class="mt-0.5 rounded text-emerald-700 focus:ring-emerald-500 w-4 h-4 cursor-pointer shrink-0">
                        <span class="leading-snug">Makanan siap saji tahan lama &amp; air minum kemasan untuk 3 hari</span>
                    </label>
                    <label data-group="logistik" class="cl-row hidden flex items-start gap-2.5 p-2 rounded-xl hover:bg-[#F5F7FA] transition-colors cursor-pointer select-none">
                        <input type="checkbox" onchange="updateChecklist()" data-index="5" data-group="logistik" class="mt-0.5 rounded text-emerald-700 focus:ring-emerald-500 w-4 h-4 cursor-pointer shrink-0">
                        <span class="leading-snug">Pakaian ganti 3 hari, jas hujan/ponco &amp; selimut tipis</span>
                    </label>
                    <label data-group="logistik" class="cl-row hidden flex items-start gap-2.5 p-2 rounded-xl hover:bg-[#F5F7FA] transition-colors cursor-pointer select-none">
                        <input type="checkbox" onchange="updateChecklist()" data-index="6" data-group="logistik" class="mt-0.5 rounded text-emerald-700 focus:ring-emerald-500 w-4 h-4 cursor-pointer shrink-0">
                        <span class="leading-snug">Alat kebersihan (sabun, hand sanitizer, tisu basah, masker, plastik sampah)</span>
                    </label>

                    <!-- Golongan 3: Medis Umum (Berlaku untuk Semua Rumah Tangga) -->
                    <label data-group="medis" class="cl-row hidden flex items-start gap-2.5 p-2 rounded-xl hover:bg-[#F5F7FA] transition-colors cursor-pointer select-none">
                        <input type="checkbox" onchange="updateChecklist()" data-index="7" data-group="medis" class="mt-0.5 rounded text-emerald-700 focus:ring-emerald-500 w-4 h-4 cursor-pointer shrink-0">
                        <span class="leading-snug">Kotak P3K, antiseptik, perban &amp; minyak kayu putih</span>
                    </label>
                    <label data-group="medis" class="cl-row hidden flex items-start gap-2.5 p-2 rounded-xl hover:bg-[#F5F7FA] transition-colors cursor-pointer select-none">
                        <input type="checkbox" onchange="updateChecklist()" data-index="8" data-group="medis" class="mt-0.5 rounded text-emerald-700 focus:ring-emerald-500 w-4 h-4 cursor-pointer shrink-0">
                        <span class="leading-snug">Obat-obatan dasar keluarga (penurun panas, obat diare, salep luka/gatal)</span>
                    </label>

                    <!-- Golongan 4: Kebutuhan Khusus (Opsional — Tidak Memengaruhi Persen Utama) -->
                    <label data-group="khusus" class="cl-row hidden flex items-start gap-2.5 p-2 rounded-xl hover:bg-[#F5F7FA] transition-colors cursor-pointer select-none">
                        <input type="checkbox" onchange="updateChecklist()" data-index="9" data-group="khusus" data-optional="1" class="mt-0.5 rounded text-emerald-700 focus:ring-emerald-500 w-4 h-4 cursor-pointer shrink-0">
                        <span class="leading-snug">Popok, susu &amp; perlengkapan khusus bayi/balita</span>
                    </label>
                    <label data-group="khusus" class="cl-row hidden flex items-start gap-2.5 p-2 rounded-xl hover:bg-[#F5F7FA] transition-colors cursor-pointer select-none">
                        <input type="checkbox" onchange="updateChecklist()" data-index="10" data-group="khusus" data-optional="1" class="mt-0.5 rounded text-emerald-700 focus:ring-emerald-500 w-4 h-4 cursor-pointer shrink-0">
                        <span class="leading-snug">Obat rutin lansia / penyakit kronis &amp; alat bantu disabilitas</span>
                    </label>
                    <label data-group="khusus" class="cl-row hidden flex items-start gap-2.5 p-2 rounded-xl hover:bg-[#F5F7FA] transition-colors cursor-pointer select-none">
                        <input type="checkbox" onchange="updateChecklist()" data-index="11" data-group="khusus" data-optional="1" class="mt-0.5 rounded text-emerald-700 focus:ring-emerald-500 w-4 h-4 cursor-pointer shrink-0">
                        <span class="leading-snug">Pembalut &amp; kebutuhan khusus ibu hamil/menyusui</span>
                    </label>
                </div>
            </div>

            <!-- KARTU 2: PANDUAN ESTIMASI TINGGI AIR (SINKRON DENGAN FORM LAPOR JAGESAMBAS) -->
            <div class="bg-white border border-[#E5E9F0] rounded-3xl p-4 md:p-5 shadow-sm space-y-3">
                <div class="flex items-center gap-2">
                    <div class="w-7 h-7 rounded-lg bg-[#FFF3E8] border border-[#FDBA74]/70 text-[#EA580C] flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3.1L6.3 11.2A6.5 6.5 0 1017.7 11.2L12 3.1z"/></svg>
                    </div>
                    <div>
                        <h3 class="text-sm font-extrabold text-[#162A45]">Panduan Estimasi Tinggi Air</h3>
                        <p class="text-[11px] text-[#5A6B82] font-semibold">Tolak ukur visual sinkron dengan form pelaporan warga</p>
                    </div>
                </div>

                <div class="space-y-2 text-xs">
                    <!-- Semata Kaki (~15 cm) -->
                    <div class="p-2.5 rounded-xl border border-sky-200 bg-sky-50/60 flex items-start justify-between gap-2">
                        <div>
                            <div class="font-extrabold text-sky-900 flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-sky-500 shrink-0"></span>
                                <span>Semata Kaki</span>
                                <span class="text-[11px] font-bold text-sky-700">(~15 cm)</span>
                            </div>
                            <p class="text-[11px] text-slate-600 mt-0.5">Genangan ringan di pekarangan/jalan. Tetap waspada lubang tertutup air, benda tajam, dan arus.</p>
                        </div>
                        <span class="px-2 py-0.5 rounded-lg bg-sky-200/80 text-sky-900 text-[11px] font-bold shrink-0">Pantau</span>
                    </div>

                    <!-- Selutut (~45 cm) -->
                    <div class="p-2.5 rounded-xl border border-amber-200 bg-amber-50/60 flex items-start justify-between gap-2">
                        <div>
                            <div class="font-extrabold text-amber-900 flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-amber-500 shrink-0"></span>
                                <span>Selutut</span>
                                <span class="text-[11px] font-bold text-amber-700">(~45 cm)</span>
                            </div>
                            <p class="text-[11px] text-slate-600 mt-0.5">Air masuk teras. Sepeda motor rentan mogok. Pindahkan perabot, dokumen &amp; barang elektronik ke tempat tinggi.</p>
                        </div>
                        <span class="px-2 py-0.5 rounded-lg bg-amber-200/80 text-amber-800 text-[11px] font-bold shrink-0">Waspada</span>
                    </div>

                    <!-- Sepinggang (~80 cm) -->
                    <div class="p-2.5 rounded-xl border border-orange-200 bg-orange-50/60 flex items-start justify-between gap-2">
                        <div>
                            <div class="font-extrabold text-orange-900 flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-orange-500 shrink-0"></span>
                                <span>Sepinggang</span>
                                <span class="text-[11px] font-bold text-orange-700">(~80 cm)</span>
                            </div>
                            <p class="text-[11px] text-slate-600 mt-0.5">Arus deras berbahaya dan interior terendam. Prioritaskan evakuasi kelompok rentan ke posko aman.</p>
                        </div>
                        <span class="px-2 py-0.5 rounded-lg bg-orange-200/80 text-orange-800 text-[11px] font-bold shrink-0">Siaga</span>
                    </div>

                    <!-- Sedada+ (>110 cm) -->
                    <div class="p-2.5 rounded-xl border border-rose-200 bg-rose-50/60 flex items-start justify-between gap-2">
                        <div>
                            <div class="font-extrabold text-rose-900 flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-rose-600 shrink-0"></span>
                                <span>Sedada+</span>
                                <span class="text-[11px] font-bold text-rose-700">(&gt;110 cm)</span>
                            </div>
                            <p class="text-[11px] text-slate-600 mt-0.5">Akses lumpuh total. Putus listrik bila posisi kering/aman, segera mengungsi ke tempat tinggi atau posko evakuasi.</p>
                        </div>
                        <span class="px-2 py-0.5 rounded-lg bg-rose-200/80 text-rose-800 text-[11px] font-bold shrink-0">Awas</span>
                    </div>
                </div>
            </div>

        </div>

    </div>

</div>
@endsection

@push('scripts')
<script>
    const STORAGE_KEY = 'jagesambas_tas_siaga_v3';
    let activeChecklistGroup = 'wajib';

    function setChecklistTab(group) {
        activeChecklistGroup = group;

        document.querySelectorAll('.cl-tab-btn').forEach(btn => {
            btn.className = 'cl-tab-btn py-1.5 px-1 rounded-lg transition-all text-center text-[#5A6B82] hover:text-[#162A45] hover:bg-white/80 cursor-pointer truncate';
        });
        const activeBtn = document.getElementById('tab-cl-' + group);
        if (activeBtn) {
            activeBtn.className = 'cl-tab-btn py-1.5 px-1 rounded-lg transition-all text-center bg-[#162A45] text-white shadow-2xs cursor-pointer truncate';
        }

        const khususNote = document.getElementById('cl-khusus-note');
        if (khususNote) {
            khususNote.classList.toggle('hidden', group !== 'khusus');
        }

        document.querySelectorAll('#checklist-items .cl-row').forEach(row => {
            if (row.dataset.group === group) {
                row.classList.remove('hidden');
            } else {
                row.classList.add('hidden');
            }
        });
    }

    function loadChecklist() {
        try {
            const saved = JSON.parse(localStorage.getItem(STORAGE_KEY) || '[]');
            const checkboxes = document.querySelectorAll('#checklist-items input[type="checkbox"]');
            checkboxes.forEach((cb) => {
                const idx = parseInt(cb.dataset.index, 10);
                cb.checked = saved.includes(idx);
            });
            setChecklistTab(activeChecklistGroup);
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
        let mandatoryTotal = 0;
        let mandatoryChecked = 0;
        let optionalChecked = 0;

        const groupStats = {
            wajib: { done: 0, total: 0 },
            logistik: { done: 0, total: 0 },
            medis: { done: 0, total: 0 },
            khusus: { done: 0, total: 0 }
        };

        checkboxes.forEach(cb => {
            const g = cb.dataset.group;
            const isOptional = cb.dataset.optional === '1';

            if (groupStats[g]) groupStats[g].total++;
            if (!isOptional) mandatoryTotal++;

            if (cb.checked) {
                if (groupStats[g]) groupStats[g].done++;
                if (isOptional) {
                    optionalChecked++;
                } else {
                    mandatoryChecked++;
                }
            }
        });

        Object.keys(groupStats).forEach(g => {
            const el = document.getElementById('cl-count-' + g);
            if (el) el.textContent = `(${groupStats[g].done}/${groupStats[g].total})`;
        });

        const pct = mandatoryTotal > 0 ? Math.round((mandatoryChecked / mandatoryTotal) * 100) : 0;

        const counterEl = document.getElementById('checklist-counter');
        const optionalPill = document.getElementById('checklist-optional-pill');
        const pctEl = document.getElementById('checklist-percentage');
        const progressEl = document.getElementById('checklist-progress');

        if (counterEl) counterEl.textContent = `${mandatoryChecked} dari ${mandatoryTotal} barang wajib siap`;
        if (optionalPill) {
            if (optionalChecked > 0) {
                optionalPill.textContent = `+${optionalChecked} khusus`;
                optionalPill.classList.remove('hidden');
            } else {
                optionalPill.classList.add('hidden');
            }
        }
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
        const doReset = () => {
            localStorage.removeItem(STORAGE_KEY);
            const checkboxes = document.querySelectorAll('#checklist-items input[type="checkbox"]');
            checkboxes.forEach(cb => cb.checked = false);
            renderProgress();
            if (typeof window.jageToast === 'function') {
                window.jageToast('Checklist Tas Siaga Bencana telah diatur ulang.', 'info');
            }
        };

        if (typeof window.jageConfirm === 'function') {
            window.jageConfirm(
                'Atur ulang seluruh checklist Tas Siaga Bencana?',
                doReset,
                { title: 'Reset Checklist', confirmText: 'Ya, Atur Ulang', danger: true }
            );
        } else if (confirm('Atur ulang seluruh checklist Tas Siaga Bencana?')) {
            doReset();
        }
    }

    document.addEventListener('DOMContentLoaded', loadChecklist);
</script>
@endpush
