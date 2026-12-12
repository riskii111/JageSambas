@extends('layouts.app')

@section('title', 'Peta & Pantauan Desa — Operator Desa')

@push('head')
<link href="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.css" rel="stylesheet" />
<script src="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.js"></script>
<script src="{{ asset('js/sambas-map-guard.js') }}"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
    .maplibregl-popup-content {
        border-radius: 18px !important;
        padding: 14px 16px !important;
        font-family: 'Plus Jakarta Sans', sans-serif !important;
    }
    .maplibregl-ctrl-top-right {
        top: 60px !important;
        right: 12px !important;
    }
</style>
@endpush

@section('content')
<div class="flex flex-col gap-6 w-full min-w-0 max-w-full">

    <!-- TOP HEADER BAR OPERATOR DESA (PALET DR. WHITE, COLD BLUE, LAGUNA & DARK KNIGHT) -->
    <header class="bg-white border border-[#E2E8F0] rounded-3xl p-3 md:py-3 md:px-5 shadow-xs flex items-center justify-between gap-3">
        <!-- Sisi Kiri: Judul & Subjudul -->
        <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-2xl bg-[#7DE2DF]/20 text-[#35ACBE] flex items-center justify-center font-black shadow-inner shrink-0 border border-[#7DE2DF]/40">
                <svg class="w-5 h-5 text-[#35ACBE]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                </svg>
            </div>
            <div>
                <h1 class="text-sm md:text-base font-extrabold text-[#1A1D2E] tracking-tight leading-tight">Peta &amp; Pantauan Desa {{ $village->name }}</h1>
                <p class="text-[11px] text-slate-500 font-medium leading-none mt-0.5">Kec. {{ $village->district?->name ?? 'Sambas' }} · Pantauan spasial, tren harian, dan verifikasi lapangan</p>
            </div>
        </div>

        <!-- Sisi Kanan: Badge Identitas Operator Desa & Profil Dropdown -->
        @include('components.profile-badge')
    </header>

    <!-- BARIS 1 (ATAS): 4 KARTU KPI RINGKAS BERLATAR PUTIH DENGAN AKSEN MODERN -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 w-full">
        <!-- 1. Menunggu Verifikasi -->
        <div class="bg-white border-l-4 border-l-amber-500 border border-[#E2E8F0] rounded-2xl p-4 shadow-xs hover:shadow-sm transition-shadow">
            <div class="flex items-center justify-between">
                <p class="text-xs font-bold text-slate-500">Menunggu Verifikasi</p>
                <span class="w-2.5 h-2.5 rounded-full bg-amber-500 animate-pulse"></span>
            </div>
            <p class="text-2xl font-black text-amber-600 mt-1">{{ $counts['menunggu'] }}</p>
            <p class="text-[11px] text-slate-400 mt-0.5">Laporan perlu ditinjau segera</p>
        </div>

        <!-- 2. Sedang Ditinjau -->
        <div class="bg-white border-l-4 border-l-[#7DE2DF] border border-[#E2E8F0] rounded-2xl p-4 shadow-xs hover:shadow-sm transition-shadow">
            <div class="flex items-center justify-between">
                <p class="text-xs font-bold text-slate-500">Sedang Ditinjau</p>
                <span class="w-2 h-2 rounded-full bg-[#7DE2DF]"></span>
            </div>
            <p class="text-2xl font-black text-[#35ACBE] mt-1">{{ $counts['ditinjau'] }}</p>
            <p class="text-[11px] text-slate-400 mt-0.5">Dalam proses cek lapangan</p>
        </div>

        <!-- 3. Terverifikasi Publik -->
        <div class="bg-white border-l-4 border-l-[#35ACBE] border border-[#E2E8F0] rounded-2xl p-4 shadow-xs hover:shadow-sm transition-shadow">
            <div class="flex items-center justify-between">
                <p class="text-xs font-bold text-slate-500">Terverifikasi Publik</p>
                <span class="w-2 h-2 rounded-full bg-[#35ACBE]"></span>
            </div>
            <p class="text-2xl font-black text-[#35ACBE] mt-1">{{ $counts['terverifikasi'] }}</p>
            <p class="text-[11px] text-slate-400 mt-0.5">Tayang aktif di peta publik</p>
        </div>

        <!-- 4. Posko Evakuasi Aktif -->
        <div class="bg-white border-l-4 border-l-[#1A1D2E] border border-[#E2E8F0] rounded-2xl p-4 shadow-xs hover:shadow-sm transition-shadow">
            <div class="flex items-center justify-between">
                <p class="text-xs font-bold text-slate-500">Posko Evakuasi Aktif</p>
                <span class="w-2 h-2 rounded-full bg-[#1A1D2E]"></span>
            </div>
            <p class="text-2xl font-black text-[#1A1D2E] mt-1">{{ $counts['posko_aktif'] }}</p>
            <p class="text-[11px] text-slate-400 mt-0.5">Titik aman penampungan warga</p>
        </div>
    </div>

    <!-- BARIS 2: PETA PANTAUAN DESA FULL-WIDTH (h-[430px]) -->
    <div class="bg-white border border-[#E2E8F0] rounded-3xl p-5 shadow-xs space-y-3.5 w-full">
        <!-- Header Kartu Peta -->
        <div class="flex flex-wrap items-center justify-between gap-3 pb-2 border-b border-[#E2E8F0]">
            <div class="flex items-center gap-2.5">
                <span class="relative flex h-3 w-3">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[#35ACBE] opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-3 w-3 bg-[#35ACBE]"></span>
                </span>
                <div>
                    <h2 class="text-sm font-black text-[#1A1D2E] uppercase tracking-wider">Peta Spasial Pantauan Desa {{ $village->name }}</h2>
                    <p class="text-xs text-slate-500">Kerawanan ML, 193 titik desa, banjir terverifikasi, posko evakuasi &amp; antrean desa</p>
                </div>
            </div>
            <div class="w-full sm:w-auto flex items-center gap-1.5 overflow-x-auto no-scrollbar pb-0.5 sm:pb-0 sm:flex-wrap sm:overflow-visible [&>*]:shrink-0 text-[11px]">
                <div class="inline-flex rounded-xl border border-[#E2E8F0] bg-[#F9FAFB] p-0.5 font-bold">
                    <button type="button" data-desa-basemap="osm" onclick="setDesaBasemap('osm')"
                            class="desa-basemap-btn px-2 py-0.5 rounded-lg bg-[#1A1D2E] text-white cursor-pointer transition-colors">
                        Default
                    </button>
                    <button type="button" data-desa-basemap="satelit" onclick="setDesaBasemap('satelit')"
                            class="desa-basemap-btn px-2 py-0.5 rounded-lg text-[#1A1D2E] hover:bg-slate-200/70 cursor-pointer transition-colors">
                        Satelit
                    </button>
                </div>
                <button type="button" id="btn-desa-villages" onclick="toggleDesaVillages()"
                        class="px-2.5 py-1 rounded-xl border border-[#1A1D2E]/30 bg-[#1A1D2E] hover:bg-[#35ACBE] text-white font-bold transition-colors cursor-pointer">
                    Desa Banjir
                </button>
                <button type="button" id="btn-desa-floods" onclick="toggleDesaFloods()"
                        class="px-2.5 py-1 rounded-xl border border-purple-700/30 bg-purple-600 hover:bg-purple-700 text-white font-bold transition-colors cursor-pointer">
                    Banjir
                </button>
                <button type="button" id="btn-desa-posko" onclick="toggleDesaPosko()"
                        class="px-2.5 py-1 rounded-xl border border-sky-700/30 bg-sky-600 hover:bg-sky-700 text-white font-bold transition-colors cursor-pointer">
                    Posko
                </button>
                <div class="relative inline-block">
                    <button type="button"
                            id="btn-desa-analysis-menu"
                            data-jage-dropdown-trigger
                            aria-expanded="false"
                            onclick="jageToggleDropdown('desa-analysis-menu', this)"
                            class="px-2.5 py-1 rounded-xl border border-[#E2E8F0] bg-[#F9FAFB] hover:bg-slate-200/70 text-[#1A1D2E] font-bold transition-colors cursor-pointer inline-flex items-center gap-1">
                        <span id="desa-analysis-label">Layer Analisis</span>
                        <span>▾</span>
                    </button>
                    <div id="desa-analysis-menu"
                         data-jage-dropdown-menu
                         class="hidden absolute right-0 mt-1.5 w-60 rounded-2xl bg-white border border-[#E2E8F0] shadow-xl p-2.5 z-30 space-y-2">
                        <div class="space-y-1">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400 px-1">Overlay Tematik</p>
                            <div class="grid grid-cols-1 gap-1">
                                <button type="button" data-desa-thematic="raster" onclick="setDesaThematicLayer('raster')"
                                        class="desa-thematic-btn w-full text-left px-2.5 py-1.5 rounded-lg text-[#1A1D2E] hover:bg-slate-200/70 cursor-pointer transition-colors">
                                    Raster ML
                                </button>
                                <button type="button" data-desa-thematic="krb" onclick="setDesaThematicLayer('krb')"
                                        class="desa-thematic-btn w-full text-left px-2.5 py-1.5 rounded-lg text-[#1A1D2E] hover:bg-slate-200/70 cursor-pointer transition-colors">
                                    KRB BPBD
                                </button>
                                <button type="button" data-desa-thematic="history" onclick="setDesaThematicLayer('history')"
                                        title="Riwayat Banjir 2017–Sekarang (Arsip BPBD 2017–2025 + Kejadian Terverifikasi JageSambas)"
                                        class="desa-thematic-btn w-full text-left px-2.5 py-1.5 rounded-lg text-[#1A1D2E] hover:bg-slate-200/70 cursor-pointer transition-colors">
                                    Riwayat Banjir
                                </button>
                            </div>
                        </div>
                        <div class="border-t border-[#E2E8F0] pt-2 space-y-1">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400 px-1">Layer Pendukung</p>
                            <div class="flex flex-wrap gap-1.5 pt-0.5">
                                <button type="button" id="btn-desa-river" onclick="toggleDesaRiver()"
                                        class="px-2.5 py-1 rounded-xl border border-[#E2E8F0] bg-[#F9FAFB] hover:bg-slate-200/70 text-[#1A1D2E] font-bold transition-colors cursor-pointer">
                                    Sungai
                                </button>
                                <button type="button" id="btn-desa-das" onclick="toggleDesaDas()"
                                        class="px-2.5 py-1 rounded-xl border border-[#E2E8F0] bg-[#F9FAFB] hover:bg-slate-200/70 text-[#1A1D2E] font-bold transition-colors cursor-pointer">
                                    Layer DAS
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <a href="{{ route('public.map') }}" target="_blank" class="px-2.5 py-1 rounded-xl bg-[#35ACBE]/10 hover:bg-[#35ACBE]/20 text-[#35ACBE] font-bold transition-colors flex items-center gap-1">
                    <span>Peta Publik</span>
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                    </svg>
                </a>
            </div>
        </div>

        <!-- Kontainer Peta Responsif Bersih Tanpa Overlay Teks -->
        <div class="relative w-full h-[48dvh] min-h-[320px] md:h-[420px] rounded-2xl overflow-hidden border border-[#E2E8F0] shadow-inner bg-[#F9FAFB]">
            <div id="desa-map" class="w-full h-full"></div>
            <!-- Tombol GPS Lokasi Saya (Real-Time) -->
            <div class="absolute top-3 right-3 z-10 flex flex-col items-end pointer-events-auto">
                <button type="button"
                        id="btn-desa-gps-locate"
                        onclick="desaGpsLocate()"
                        class="w-10 h-10 bg-white hover:bg-[#7DE2DF]/20 text-[#1A1D2E] border border-[#E2E8F0] rounded-xl shadow-md flex items-center justify-center transition-all duration-200 hover:scale-105 active:scale-95 cursor-pointer group outline-none"
                        title="Deteksi Lokasi Saya (GPS Real-Time)">
                    <svg class="w-5 h-5 text-[#35ACBE] group-hover:text-[#1A1D2E] transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-2.21 0-4 1.79-4 4s1.79 4 4 4 4-1.79 4-4-1.79-4-4-4zm8.94 3A8.994 8.994 0 0013 3.06V1h-2v2.06A8.994 8.994 0 003.06 11H1v2h2.06A8.994 8.994 0 0011 20.94V23h2v-2.06A8.994 8.994 0 0020.94 13H23v-2h-2.06zM12 19c-3.87 0-7-3.13-7-7s3.13-7 7-7 7 3.13 7 7-3.13 7-7 7z"/>
                    </svg>
                </button>
            </div>
            <!-- Banner Status GPS Real-Time Operator -->
            <div id="desa-gps-banner" class="hidden absolute top-3 left-3 max-w-sm bg-white/95 backdrop-blur-md border border-[#35ACBE]/50 rounded-2xl px-3 py-2 shadow-md z-10 text-[11px] text-[#1A1D2E] flex items-center gap-2">
                <span id="desa-gps-banner-text" class="flex-1 leading-snug font-semibold"></span>
                <button type="button" id="btn-desa-gps-watch" onclick="desaGpsToggleWatch()"
                        class="px-2 py-1 rounded-lg bg-sky-100 text-sky-800 text-[10px] font-bold shrink-0 cursor-pointer transition-colors">
                    📡 Lacak Live
                </button>
                <button type="button" onclick="desaGpsStopAndHide()" class="text-slate-400 hover:text-slate-700 font-bold cursor-pointer">✕</button>
            </div>
        </div>

        <!-- Keterangan & Legenda Konsisten Multi-Layer (Di Bawah Peta) -->
        <div class="bg-[#F9FAFB] border border-[#E2E8F0] rounded-2xl px-3.5 py-2.5 space-y-2 text-[11px] font-semibold text-[#1A1D2E]">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-1.5 border-b border-[#E2E8F0]/80">
                <span class="inline-flex items-center gap-2 text-xs font-bold text-[#1A1D2E]">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#35ACBE] shrink-0"></span>
                    <span>Fokus Terkunci: Desa {{ $village->name }} (Kec. {{ $village->district?->name ?? 'Sambas' }})</span>
                </span>
                <span id="desa-legend-note" class="text-[10px] font-normal text-slate-500">
                    Geser/zoom keluar untuk melihat pantauan banjir &amp; posko di kecamatan sekitar.
                </span>
            </div>
            <div class="flex flex-wrap items-center gap-x-3.5 gap-y-1.5">
                <span class="flex items-center gap-1.5" title="Penanda desa terdampak banjir BPBD 2017–2025">
                    Pin Desa Banjir (<span id="desa-legend-flood-villages">124</span>):
                    <span class="inline-flex items-center gap-0.5"><span class="w-2.5 h-2.5 rounded-full bg-red-600 inline-block"></span>&ge;5th</span>
                    <span class="inline-flex items-center gap-0.5"><span class="w-2.5 h-2.5 rounded-full bg-orange-600 inline-block"></span>3–4th</span>
                    <span class="inline-flex items-center gap-0.5"><span class="w-2.5 h-2.5 rounded-full bg-yellow-500 inline-block"></span>1–2th</span>
                </span>
                <span class="flex items-center gap-1.5">
                    <span class="w-3 h-3 rounded-full bg-purple-600 ring-2 ring-purple-300"></span>
                    Banjir Terverifikasi (<span id="desa-legend-flood-count">0</span>)
                </span>
                <span class="flex items-center gap-1.5">
                    <span class="w-3 h-3 rounded-full bg-amber-500 border border-white shadow-2xs"></span>
                    Antrean Verifikasi Desa
                </span>
                <span class="flex items-center gap-1.5">
                    <span class="w-3 h-3 rounded-full bg-sky-600"></span>
                    Posko (<span id="desa-legend-posko-count">0</span>)
                </span>
                <span id="desa-legend-scale" class="flex items-center gap-2 text-slate-500">
                    <span>Layer kerawanan nonaktif</span>
                </span>
            </div>
            <div class="border-t border-[#E2E8F0] pt-1.5 mt-1 flex flex-wrap items-center justify-between gap-2 text-[10px] font-medium text-slate-500">
                <span>Aktifkan Raster ML, KRB BPBD, atau Riwayat Banjir lewat menu Layer Analisis ▾.</span>
                <span>
                    @if(!empty($publishedModel))
                        Model ML Aktif: {{ $publishedModel->version }} (AUC {{ $publishedModel->metrics_json['auc_roc'] ?? '0.814' }})
                    @else
                        Model ML Aktif: RF-v2.0-FABDEM120m
                    @endif
                    &middot; Batas Desa: BIG Skala 1:10.000 (Edisi 2026)
                </span>
            </div>
        </div>
    </div>

    <!-- BARIS 3: GRAFIK & CHART DI BAWAH PETA (grid-cols-1 lg:grid-cols-2 gap-6 w-full) -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 w-full items-stretch">
        
        <!-- KARTU KIRI: TREN JUMLAH LAPORAN (7 HARI) -->
        <div class="bg-white border border-[#E2E8F0] rounded-3xl p-5 md:p-6 shadow-xs flex flex-col justify-between space-y-4">
            <div class="flex items-center justify-between gap-2 pb-3 border-b border-[#E2E8F0]">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-xl bg-[#35ACBE]/10 text-[#35ACBE] flex items-center justify-center font-bold shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z"/>
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-xs md:text-sm font-black text-[#1A1D2E] uppercase tracking-wider">Tren Jumlah Laporan (7 Hari)</h2>
                        <p class="text-[11px] text-slate-500">Frekuensi pengiriman laporan banjir warga dalam sepekan terakhir</p>
                    </div>
                </div>
                <span class="px-2.5 py-1 rounded-full bg-[#7DE2DF]/20 text-[#35ACBE] text-[10px] font-extrabold uppercase shrink-0 border border-[#7DE2DF]/30">
                    Laguna #35ACBE
                </span>
            </div>

            <!-- Kontainer Canvas Tinggi 260px -->
            <div class="relative w-full h-[260px]">
                <canvas id="trendChart"></canvas>
            </div>

            <div class="flex items-center justify-between text-[11px] text-slate-400 pt-2 border-t border-[#E2E8F0]">
                <span>Pembaruan otomatis data warga Desa {{ $village->name }}</span>
                <span class="font-bold text-[#35ACBE] flex items-center gap-1">
                    <span class="w-2 h-2 rounded-full bg-[#35ACBE] animate-pulse"></span>
                    Live Sync
                </span>
            </div>
        </div>

        <!-- KARTU KANAN: DISTRIBUSI KETINGGIAN GENANGAN -->
        <div class="bg-white border border-[#E2E8F0] rounded-3xl p-5 md:p-6 shadow-xs flex flex-col justify-between space-y-4">
            <div class="flex items-center justify-between gap-2 pb-3 border-b border-[#E2E8F0]">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-xl bg-[#1A1D2E]/10 text-[#1A1D2E] flex items-center justify-center font-bold shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-xs md:text-sm font-black text-[#1A1D2E] uppercase tracking-wider">Distribusi Ketinggian Genangan</h2>
                        <p class="text-[11px] text-slate-500">Sebaran tingkat kedalaman air banjir berdasarkan laporan masuk</p>
                    </div>
                </div>
                <span class="px-2.5 py-1 rounded-full bg-[#1A1D2E]/10 text-[#1A1D2E] text-[10px] font-extrabold uppercase shrink-0">
                    Dark Knight #1A1D2E
                </span>
            </div>

            <!-- Kontainer Canvas Tinggi 260px -->
            <div class="relative w-full h-[260px]">
                <canvas id="waterChart"></canvas>
            </div>

            <div class="flex items-center justify-between text-[11px] text-slate-400 pt-2 border-t border-[#E2E8F0]">
                <span>Tingkat genangan dikelompokkan mendatar tanpa tumpang-tindih</span>
                <span class="font-bold text-[#1A1D2E]">Kategori Kedalaman</span>
            </div>
        </div>

    </div>

    <!-- BARIS 4: LAPORAN WARGA TERBARU DI PALING BAWAH (w-full) -->
    <div class="bg-white border border-[#E2E8F0] rounded-3xl p-5 md:p-6 shadow-xs space-y-4 w-full min-w-0 overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-[#E2E8F0]">
            <div>
                <h2 class="text-sm md:text-base font-black text-[#1A1D2E]">Laporan Warga Terbaru — Desa {{ $village->name }}</h2>
                <p class="text-xs text-slate-500">Daftar laporan warga yang baru dikirimkan dan menunggu penanganan operator desa</p>
            </div>
            <a href="{{ route('desa.verifikasi') }}" 
               class="px-4 py-2 rounded-xl bg-[#35ACBE] hover:bg-[#1A1D2E] text-white text-xs font-black transition-all shadow-sm flex items-center gap-2 cursor-pointer">
                <span>Buka Seluruh Antrean Verifikasi</span>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                </svg>
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="text-slate-400 font-bold border-b border-[#E2E8F0] pb-2">
                        <th class="py-2.5 pr-4">Kode Laporan</th>
                        <th class="py-2.5 pr-4">Waktu Lapor</th>
                        <th class="py-2.5 pr-4">Pelapor</th>
                        <th class="py-2.5 pr-4">Ketinggian Air</th>
                        <th class="py-2.5 pr-4">Deskripsi Singkat</th>
                        <th class="py-2.5 pr-4">Status</th>
                        <th class="py-2.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E2E8F0]">
                    @forelse($recentReports as $report)
                        <tr class="hover:bg-[#F9FAFB] transition-colors">
                            <td class="py-3.5 pr-4 font-mono font-black text-[#1A1D2E]">
                                {{ $report->report_code }}
                            </td>
                            <td class="py-3.5 pr-4 text-slate-500 whitespace-nowrap">
                                {{ $report->created_at->diffForHumans() }}
                            </td>
                            <td class="py-3.5 pr-4 font-bold text-slate-700 whitespace-nowrap">
                                {{ $report->reporter?->name ?? 'Warga' }}
                            </td>
                            <td class="py-3.5 pr-4 font-semibold text-slate-800 whitespace-nowrap">
                                {{ $report->waterLevelLabel() }}
                            </td>
                            <td class="py-3.5 pr-4 text-slate-600 max-w-xs truncate">
                                {{ $report->description }}
                            </td>
                            <td class="py-3.5 pr-4 whitespace-nowrap">
                                @if($report->status === 'terverifikasi')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-emerald-100 text-emerald-800 border border-emerald-300">
                                        Terverifikasi
                                    </span>
                                @elseif($report->status === 'sedang_ditinjau')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-sky-100 text-sky-800 border border-sky-300">
                                        Ditinjau
                                    </span>
                                @elseif($report->status === 'ditolak')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-red-100 text-red-800 border border-red-300">
                                        Ditolak
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-amber-100 text-amber-800 border border-amber-300">
                                        Menunggu
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 text-right whitespace-nowrap">
                                <a href="{{ route('desa.verifikasi', ['report_id' => $report->id]) }}" 
                                   class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-[#35ACBE] hover:bg-[#1A1D2E] text-white text-xs font-bold transition-all shadow-xs cursor-pointer">
                                    <span>Proses Verifikasi</span>
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                    </svg>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-slate-400 text-xs">
                                Belum ada laporan masuk dari warga untuk Desa {{ $village->name }}.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // 1. Inisialisasi Peta Spasial Desa MapLibre Multi-Layer
        const villageLat = {{ (float)$village->latitude }};
        const villageLng = {{ (float)$village->longitude }};
        const desaRasterBounds = @json($rasterBounds);

        const map = new maplibregl.Map(SambasMapGuard.getMapOptions({
            container: 'desa-map',
            style: {
                version: 8,
                sources: {
                    osm: {
                        type: 'raster',
                        tiles: ['https://tile.openstreetmap.org/{z}/{x}/{y}.png'],
                        tileSize: 256,
                        maxzoom: 19,
                        attribution: '&copy; OpenStreetMap contributors'
                    },
                    satelit: window.jageSatelliteSourceConfig()
                },
                layers: [
                    { id: 'osm', type: 'raster', source: 'osm' },
                    { id: 'satelit', type: 'raster', source: 'satelit', layout: { visibility: 'none' } }
                ]
            },
            center: [villageLng, villageLat],
            zoom: 13,
            maxZoom: 20
        }));
        SambasMapGuard.applyMask(map);

        map.addControl(new maplibregl.NavigationControl(), 'top-right');

        // Marker Pusat Desa Tugas Operator
        const el = document.createElement('div');
        el.className = 'w-6 h-6 rounded-full bg-[#35ACBE] border-2 border-white shadow-lg flex items-center justify-center text-white text-[10px] font-bold';
        el.innerHTML = '📍';

        new maplibregl.Marker({ element: el })
            .setLngLat([villageLng, villageLat])
            .setPopup(new maplibregl.Popup({ offset: 12 }).setHTML(`
                <p class="font-extrabold text-xs text-[#1A1D2E]">Desa {{ addslashes($village->name) }}</p>
                <p class="text-[10px] text-slate-500">Pusat Wilayah Penugasan Operator</p>
            `))
            .addTo(map);

        const escDesaPopup = (s) => String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');

        const desaGps = window.jageCreateLiveGpsController({
            map,
            btnLocateId: 'btn-desa-gps-locate',
            btnWatchId: 'btn-desa-gps-watch',
            bannerId: 'desa-gps-banner',
            bannerTextId: 'desa-gps-banner-text',
            accentColor: '#35ACBE'
        });
        window.desaGpsLocate = () => desaGps.locateOnce();
        window.desaGpsToggleWatch = () => desaGps.toggleWatch();
        window.desaGpsStopAndHide = () => desaGps.stopWatch(true);

        // Pin laporan desa yang masih dalam antrean/tinjauan (terverifikasi sudah dirender seragam dengan pin ungu se-Sambas)
        @foreach($recentReports as $rep)
            @if($rep->status !== \App\Models\FloodReport::STATUS_TERVERIFIKASI && $rep->latitude && $rep->longitude)
                const marker{{ $rep->id }} = document.createElement('div');
                marker{{ $rep->id }}.className = 'w-5 h-5 rounded-full {{ $rep->status === "sedang_ditinjau" ? "bg-sky-600" : "bg-amber-500" }} border-2 border-white shadow-md flex items-center justify-center text-white text-[9px] font-black cursor-pointer';
                marker{{ $rep->id }}.innerHTML = '!';

                new maplibregl.Marker({ element: marker{{ $rep->id }} })
                    .setLngLat([{{ (float)$rep->longitude }}, {{ (float)$rep->latitude }}])
                    .setPopup(new maplibregl.Popup({ offset: 10 }).setHTML(
                        `<p class="font-extrabold text-xs text-[#1A1D2E]">${escDesaPopup({!! json_encode($rep->report_code) !!})}</p>` +
                        `<p class="text-[10px] text-amber-700 font-bold">${escDesaPopup({!! json_encode($rep->statusLabel()) !!})} · ${escDesaPopup({!! json_encode($rep->waterLevelLabel()) !!})}</p>` +
                        `<p class="text-[10px] text-slate-500 mt-1">${escDesaPopup({!! json_encode(Str::limit($rep->description, 60)) !!})}</p>`
                    ))
                    .addTo(map);
            @endif
        @endforeach

        let desaActiveThematic = 'none';
        let desaVillagesVisible = true;
        let desaFloodsVisible = true;
        let desaPoskoVisible = true;
        let desaRiverVisible = false;
        let desaDasVisible = false;
        const desaFloodMarkers = [];
        const desaPoskoMarkers = [];
        const desaVillageIdLookup = {};
        const desaVillageHoverPopup = new maplibregl.Popup({ closeButton: false, closeOnClick: false, offset: 10 });

        function updateDesaAnalysisMenuLabel() {
            const btn = document.getElementById('btn-desa-analysis-menu');
            const lbl = document.getElementById('desa-analysis-label');
            if (!btn || !lbl) return;
            const thematicLabels = { raster: 'Raster ML', krb: 'KRB BPBD', history: 'Riwayat' };
            const activeTheme = thematicLabels[desaActiveThematic] || null;
            const supportCount = (desaRiverVisible ? 1 : 0) + (desaDasVisible ? 1 : 0);
            const parts = [];
            if (activeTheme) parts.push(activeTheme);
            if (supportCount > 0) parts.push(`+${supportCount}`);
            const hasAny = parts.length > 0;
            lbl.textContent = hasAny ? `Layer Analisis · ${parts.join(' ')}` : 'Layer Analisis';
            btn.classList.toggle('bg-[#35ACBE]', hasAny);
            btn.classList.toggle('text-white', hasAny);
            btn.classList.toggle('border-[#35ACBE]', hasAny);
            btn.classList.toggle('bg-[#F9FAFB]', !hasAny);
            btn.classList.toggle('text-[#1A1D2E]', !hasAny);
            btn.classList.toggle('border-[#E2E8F0]', !hasAny);
        }

        function syncDesaMarkers(markers, isVisible) {
            markers.forEach(m => {
                const node = m.getElement();
                if (node) node.style.display = isVisible ? '' : 'none';
                if (!isVisible && m.getPopup()?.isOpen()) m.togglePopup();
            });
        }

        function setDesaBtnVisual(id, isActive, activeBg, activeBorder) {
            const btn = document.getElementById(id);
            if (!btn) return;
            btn.classList.toggle(activeBg, isActive);
            btn.classList.toggle(activeBorder, isActive);
            btn.classList.toggle('text-white', isActive);
            btn.classList.toggle('bg-[#F9FAFB]', !isActive);
            btn.classList.toggle('text-[#1A1D2E]', !isActive);
            btn.classList.toggle('border-[#E2E8F0]', !isActive);
        }

        window.setDesaBasemap = function (mode) {
            ['osm', 'satelit'].forEach(id => {
                if (map.getLayer(id)) {
                    map.setLayoutProperty(id, 'visibility', id === mode ? 'visible' : 'none');
                }
            });
            document.querySelectorAll('.desa-basemap-btn').forEach(btn => {
                const active = btn.dataset.desaBasemap === mode;
                btn.classList.toggle('bg-[#1A1D2E]', active);
                btn.classList.toggle('text-white', active);
                btn.classList.toggle('text-[#1A1D2E]', !active);
            });
        };

        window.setDesaThematicLayer = function (mode) {
            const nextMode = desaActiveThematic === mode ? 'none' : mode;
            desaActiveThematic = nextMode;

            const vis = (id, show) => {
                if (map.getLayer(id)) {
                    map.setLayoutProperty(id, 'visibility', show ? 'visible' : 'none');
                }
            };
            vis('desa-kerawanan-raster-layer', nextMode === 'raster');
            vis('desa-batas-desa-krb-fill', nextMode === 'krb');
            vis('desa-batas-desa-hist-fill', nextMode === 'history');
            vis('desa-batas-desa-outline', nextMode !== 'none');

            document.querySelectorAll('.desa-thematic-btn').forEach(btn => {
                const active = btn.dataset.desaThematic === nextMode;
                btn.classList.toggle('bg-[#35ACBE]', active);
                btn.classList.toggle('text-white', active);
                btn.classList.toggle('text-[#1A1D2E]', !active);
            });

            updateDesaAnalysisMenuLabel();

            const scaleEl = document.getElementById('desa-legend-scale');
            const noteEl = document.getElementById('desa-legend-note');
            if (scaleEl && noteEl) {
                if (nextMode === 'history') {
                    scaleEl.innerHTML = `
                        <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-xs bg-red-800/80"></span> Langganan (&ge;5 Thn)</span>
                        <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-xs bg-orange-600/80"></span> Sering (3–4 Thn)</span>
                        <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-xs bg-sky-600/80"></span> Pernah (1–2 Thn)</span>
                    `;
                    noteEl.textContent = 'Riwayat Banjir (2017–Sekarang · Arsip BPBD 2017–2025 + Kejadian Terverifikasi JageSambas) per poligon desa.';
                } else if (nextMode === 'krb') {
                    scaleEl.innerHTML = `
                        <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-xs bg-red-600/80"></span> Bahaya Tinggi</span>
                        <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-xs bg-amber-500/80"></span> Sedang</span>
                        <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-xs bg-emerald-500/80"></span> Rendah</span>
                    `;
                    noteEl.textContent = 'Kelas Indeks Bahaya KRB Kab. Sambas 2024–2028 per poligon desa.';
                } else if (nextMode === 'none') {
                    scaleEl.innerHTML = '<span>Layer kerawanan nonaktif</span>';
                    noteEl.textContent = 'Aktifkan Raster ML, KRB BPBD, atau Riwayat Banjir lewat menu Layer Analisis ▾.';
                } else {
                    scaleEl.innerHTML = `
                        <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-xs bg-red-500/80"></span> Tinggi</span>
                        <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-xs bg-amber-400/85"></span> Sedang</span>
                        <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-xs bg-emerald-500/80"></span> Rendah</span>
                    `;
                    noteEl.textContent = 'Geser/zoom keluar untuk melihat pantauan banjir & posko di kecamatan sekitar.';
                }
            }
        };

        window.toggleDesaVillages = function () {
            if (!map.getLayer('desa-village-points-circle')) return;
            desaVillagesVisible = !desaVillagesVisible;
            map.setLayoutProperty('desa-village-points-circle', 'visibility', desaVillagesVisible ? 'visible' : 'none');
            setDesaBtnVisual('btn-desa-villages', desaVillagesVisible, 'bg-[#1A1D2E]', 'border-[#1A1D2E]/30');
        };

        window.toggleDesaFloods = function () {
            desaFloodsVisible = !desaFloodsVisible;
            syncDesaMarkers(desaFloodMarkers, desaFloodsVisible);
            setDesaBtnVisual('btn-desa-floods', desaFloodsVisible, 'bg-purple-600', 'border-purple-700/30');
        };

        window.toggleDesaPosko = function () {
            desaPoskoVisible = !desaPoskoVisible;
            syncDesaMarkers(desaPoskoMarkers, desaPoskoVisible);
            setDesaBtnVisual('btn-desa-posko', desaPoskoVisible, 'bg-sky-600', 'border-sky-700/30');
        };

        window.toggleDesaRiver = async function () {
            if (!map.getSource('desa-sungai')) {
                try {
                    const res = await fetch('/data/sungai_osm_sambas.geojson');
                    const gj = await res.json();
                    window.jageAddOsmRiverLayers(map, 'desa-sungai', 'desa-sungai', gj);
                    desaRiverVisible = true;
                    if (map.getLayer('desa-village-points-circle')) map.moveLayer('desa-village-points-circle');
                } catch (err) {
                    console.warn('Gagal memuat layer sungai:', err);
                    return;
                }
            } else {
                desaRiverVisible = !desaRiverVisible;
                window.jageSetRiverLayersVisibility(map, 'desa-sungai', desaRiverVisible);
            }
            setDesaBtnVisual('btn-desa-river', desaRiverVisible, 'bg-sky-600', 'border-sky-700/30');
            updateDesaAnalysisMenuLabel();
        };

        window.toggleDesaDas = async function () {
            if (!map.getSource('desa-das')) {
                try {
                    const res = await fetch('/data/batas_das_sambas.geojson');
                    const gj = await res.json();
                    map.addSource('desa-das', { type: 'geojson', data: gj });
                    map.addLayer({ id: 'desa-das-fill', type: 'fill', source: 'desa-das', paint: { 'fill-color': '#0284C7', 'fill-opacity': 0.10 } });
                    map.addLayer({ id: 'desa-das-line', type: 'line', source: 'desa-das', paint: { 'line-color': '#0369A1', 'line-width': 2.2, 'line-dasharray': [3, 2] } });
                    desaDasVisible = true;
                    if (map.getLayer('desa-village-points-circle')) map.moveLayer('desa-village-points-circle');
                } catch (err) {
                    console.warn('Gagal memuat layer DAS:', err);
                    return;
                }
            } else {
                desaDasVisible = !desaDasVisible;
                const vis = desaDasVisible ? 'visible' : 'none';
                map.setLayoutProperty('desa-das-fill', 'visibility', vis);
                map.setLayoutProperty('desa-das-line', 'visibility', vis);
            }
            setDesaBtnVisual('btn-desa-das', desaDasVisible, 'bg-[#0284C7]', 'border-[#0284C7]');
            updateDesaAnalysisMenuLabel();
        };

        window.highlightDesaVillage = function (codeAdm4) {
            const filterExpr = ['==', ['get', 'code_adm4'], String(codeAdm4 || '')];
            ['desa-batas-desa-selected-casing', 'desa-batas-desa-selected-line'].forEach(layerId => {
                if (map.getLayer(layerId)) {
                    map.setFilter(layerId, filterExpr);
                }
            });
            if (map.getLayer('desa-village-points-circle')) {
                map.moveLayer('desa-village-points-circle');
            }
        };

        let desaGeoJsonData = null;

        // Pastikan map.resize() dipanggil & muat seluruh layer se-Sambas secara seragam
        map.on('load', async function () {
            map.resize();

            if (Array.isArray(desaRasterBounds) && desaRasterBounds.length === 4) {
                map.addSource('desa-kerawanan-raster', {
                    type: 'image',
                    url: '/data/kerawanan_raster_sambas.png',
                    coordinates: desaRasterBounds
                });
                map.addLayer({
                    id: 'desa-kerawanan-raster-layer',
                    type: 'raster',
                    source: 'desa-kerawanan-raster',
                    layout: { visibility: 'none' },
                    paint: { 'raster-opacity': 0.45, 'raster-resampling': 'nearest' }
                });
            }

            try {
                const polyRes = await fetch('/data/batas_desa_kerawanan_sambas.geojson');
                const desaGj = await polyRes.json();
                desaGeoJsonData = desaGj;
                map.addSource('desa-batas-desa', { type: 'geojson', data: desaGj });

                map.addLayer({
                    id: 'desa-batas-desa-krb-fill',
                    type: 'fill',
                    source: 'desa-batas-desa',
                    layout: { visibility: 'none' },
                    paint: {
                        'fill-color': ['match', ['get', 'krb_bahaya_kelas'], 'tinggi', '#DC2626', 'sedang', '#F59E0B', 'rendah', '#10B981', '#94A3B8'],
                        'fill-opacity': 0.42
                    }
                });
                map.addLayer({
                    id: 'desa-batas-desa-hist-fill',
                    type: 'fill',
                    source: 'desa-batas-desa',
                    layout: { visibility: 'none' },
                    paint: {
                        'fill-color': ['step', ['coalesce', ['get', 'bpbd_flood_years_count'], 0], 'rgba(0,0,0,0)', 1, '#0284C7', 3, '#EA580C', 5, '#991B1B'],
                        'fill-opacity': 0.48
                    }
                });
                map.addLayer({
                    id: 'desa-batas-desa-hit',
                    type: 'fill',
                    source: 'desa-batas-desa',
                    paint: { 'fill-color': '#1A1D2E', 'fill-opacity': 0.01 }
                });
                map.addLayer({
                    id: 'desa-batas-desa-outline',
                    type: 'line',
                    source: 'desa-batas-desa',
                    layout: { visibility: 'none' },
                    paint: { 'line-color': '#1A1D2E', 'line-width': 0.8, 'line-opacity': 0.28 }
                });
                map.addLayer({
                    id: 'desa-batas-desa-selected-casing',
                    type: 'line',
                    source: 'desa-batas-desa',
                    filter: ['==', ['get', 'code_adm4'], ''],
                    layout: { 'line-join': 'round', 'line-cap': 'round' },
                    paint: { 'line-color': '#FFFFFF', 'line-width': 5.5, 'line-opacity': 0.9 }
                });
                map.addLayer({
                    id: 'desa-batas-desa-selected-line',
                    type: 'line',
                    source: 'desa-batas-desa',
                    filter: ['==', ['get', 'code_adm4'], ''],
                    layout: { 'line-join': 'round', 'line-cap': 'round' },
                    paint: { 'line-color': '#0EA5E9', 'line-width': 3.0, 'line-opacity': 1 }
                });

                const operatorVillageAdm4 = @json($village->code_adm4 ?? '');
                if (operatorVillageAdm4) {
                    window.highlightDesaVillage(operatorVillageAdm4);
                }

                map.on('mouseenter', 'desa-batas-desa-hit', () => { map.getCanvas().style.cursor = 'pointer'; });
                map.on('mouseleave', 'desa-batas-desa-hit', () => { map.getCanvas().style.cursor = ''; });
                map.on('click', 'desa-batas-desa-hit', (e) => {
                    if (e.originalEvent && e.originalEvent.target && e.originalEvent.target.closest('.maplibregl-marker, .maplibregl-popup')) return;
                    const circleHits = map.getLayer('desa-village-points-circle')
                        ? map.queryRenderedFeatures(e.point, { layers: ['desa-village-points-circle'] })
                        : [];
                    if (circleHits.length > 0) return;

                    const feat = e.features && e.features[0];
                    if (!feat || !feat.properties) return;
                    const p = feat.properties;
                    window.highlightDesaVillage(p.code_adm4 || '');
                    const key = `${String(p.desa || '').toLowerCase()}|${String(p.kecamatan || '').toLowerCase()}`;
                    const vId = desaVillageIdLookup[key] || null;
                    const clickLat = Number(e.lngLat.lat);
                    const clickLng = Number(e.lngLat.lng);
                    if (typeof SambasMapGuard !== 'undefined' && !SambasMapGuard.isPointInSambas(clickLng, clickLat)) return;
                    const gmPlaceUrl = window.jageGoogleMapsPlaceUrl(clickLat, clickLng);
                    const gmapsUrl = window.jageGoogleMapsDirUrl(clickLat, clickLng);
                    let yearsArr = [];
                    if (Array.isArray(p.bpbd_flood_years)) {
                        yearsArr = p.bpbd_flood_years;
                    } else if (typeof p.bpbd_flood_years === 'string' && p.bpbd_flood_years.startsWith('[')) {
                        try { yearsArr = JSON.parse(p.bpbd_flood_years); } catch (_) {}
                    }
                    const histCount = Number(p.bpbd_flood_years_count || 0);
                    const histLine = histCount > 0 ? `${histCount} thn (${yearsArr.join(', ')})` : 'Belum tercatat';
                    const histSrc = histCount > 0 && p.flood_history_source ? `<div style="font-size:9.5px;color:#64748B;">${escDesaPopup(p.flood_history_source)}</div>` : '';
                    const mlScore = p.susceptibility_score !== undefined && p.susceptibility_score !== null ? Number(p.susceptibility_score).toFixed(3) : '-';
                    const detailLink = vId
                        ? `<a href="/?village_id=${vId}" target="_blank" class="jage-pop-btn jage-pop-btn--primary">Buka di Peta Publik ↗</a>`
                        : '';
                    new maplibregl.Popup({ offset: 14 })
                        .setLngLat(e.lngLat)
                        .setHTML(`
                            <div class="jage-pop">
                                <div class="jage-pop-head">
                                    <p class="jage-pop-title">Desa ${escDesaPopup(p.desa)}</p>
                                    <p class="jage-pop-sub">Kec. ${escDesaPopup(p.kecamatan)} · Elevasi ${p.elevasi_m ?? '-'} m</p>
                                </div>
                                <div class="jage-pop-stat" style="display:flex;flex-direction:column;gap:4px;">
                                    <div class="jage-pop-stat-row">
                                        <span style="color:#64748B;font-weight:600;">Kerawanan ML</span>
                                        <span style="color:#0F172A;font-weight:800;">${escDesaPopup(String(p.susceptibility_level || '-').toUpperCase())} (${mlScore})</span>
                                    </div>
                                    <div class="jage-pop-stat-row">
                                        <span style="color:#64748B;font-weight:600;">KRB 2024–28</span>
                                        <span style="color:#0F172A;font-weight:700;">Bahaya ${escDesaPopup(String(p.krb_bahaya_kelas || '-').toUpperCase())}</span>
                                    </div>
                                    <div class="jage-pop-stat-row">
                                        <span style="color:#64748B;font-weight:600;">Riwayat BPBD</span>
                                        <span style="color:#0F172A;font-weight:700;">${escDesaPopup(histLine)}</span>
                                    </div>
                                </div>
                                <p style="font-size:9.5px;color:#64748B;margin-top:5px;">Titik ${clickLat.toFixed(5)}, ${clickLng.toFixed(5)} · BIG Skala 1:10.000</p>
                                <div class="jage-pop-actions">
                                    ${detailLink}
                                    <a href="${gmapsUrl}" target="_blank" rel="noopener noreferrer" class="jage-pop-btn jage-pop-btn--gmaps">🗺️ Rute Maps ↗</a>
                                    <a href="${gmPlaceUrl}" target="_blank" rel="noopener noreferrer" class="jage-pop-btn jage-pop-btn--sv">📍 Google Maps &amp; 360° ↗</a>
                                </div>
                            </div>
                        `)
                        .addTo(map);
                });

                map.on('click', (e) => {
                    if (e.originalEvent && e.originalEvent.target && e.originalEvent.target.closest('.maplibregl-marker, .maplibregl-popup')) return;
                    const circleHits = map.getLayer('desa-village-points-circle')
                        ? map.queryRenderedFeatures(e.point, { layers: ['desa-village-points-circle'] })
                        : [];
                    if (circleHits.length > 0) return;
                    const polyHits = map.getLayer('desa-batas-desa-hit')
                        ? map.queryRenderedFeatures(e.point, { layers: ['desa-batas-desa-hit'] })
                        : [];
                    if (polyHits.length > 0) return;

                    const clickLat = Number(e.lngLat.lat);
                    const clickLng = Number(e.lngLat.lng);
                    if (typeof SambasMapGuard !== 'undefined' && !SambasMapGuard.isPointInSambas(clickLng, clickLat)) return;
                    const gmPlaceUrl = window.jageGoogleMapsPlaceUrl(clickLat, clickLng);
                    const gmapsUrl = window.jageGoogleMapsDirUrl(clickLat, clickLng);
                    new maplibregl.Popup({ offset: 14 })
                        .setLngLat(e.lngLat)
                        .setHTML(`
                            <div class="jage-pop">
                                <div class="jage-pop-head">
                                    <p class="jage-pop-title">Titik Pilihan di Peta</p>
                                    <p class="jage-pop-sub" style="font-family:monospace;">${clickLat.toFixed(6)}, ${clickLng.toFixed(6)}</p>
                                </div>
                                <div class="jage-pop-actions">
                                    <a href="${gmapsUrl}" target="_blank" rel="noopener noreferrer" class="jage-pop-btn jage-pop-btn--gmaps">🗺️ Rute Maps ↗</a>
                                    <a href="${gmPlaceUrl}" target="_blank" rel="noopener noreferrer" class="jage-pop-btn jage-pop-btn--sv">📍 Google Maps &amp; 360° ↗</a>
                                </div>
                            </div>
                        `)
                        .addTo(map);
                });
            } catch (err) {
                console.warn('Gagal memuat poligon desa Sambas:', err);
            }

            try {
                const res = await fetch("{{ route('public.map-data') }}");
                const data = await res.json();

                if (desaGeoJsonData && map.getSource('desa-batas-desa')) {
                    const byAdm4 = {};
                    (data.villages || []).forEach(v => {
                        if (v.code_adm4) byAdm4[v.code_adm4] = v;
                    });
                    (desaGeoJsonData.features || []).forEach(feat => {
                        const p = feat.properties || {};
                        const liveV = byAdm4[p.code_adm4 || ''];
                        if (liveV) {
                            p.bpbd_flood_years_count = Number(liveV.bpbd_flood_years_count || 0);
                            p.bpbd_flood_years = Array.isArray(liveV.bpbd_flood_years) ? liveV.bpbd_flood_years : (p.bpbd_flood_years || []);
                            p.flood_history_source = liveV.flood_history_source || 'Arsip BPBD 2017–2025';
                        }
                    });
                    map.getSource('desa-batas-desa').setData(desaGeoJsonData);
                }

                (data.villages || []).forEach(v => {
                    const key = `${String(v.name || '').toLowerCase()}|${String(v.district || '').toLowerCase()}`;
                    desaVillageIdLookup[key] = v.id;
                });

                window.registerJageFloodPinIcons(map);
                const features = (data.villages || [])
                    .filter(v => v.longitude !== null && v.latitude !== null && Number(v.bpbd_flood_years_count || 0) > 0)
                    .map(v => ({
                        type: 'Feature',
                        geometry: { type: 'Point', coordinates: [Number(v.longitude), Number(v.latitude)] },
                        properties: {
                            id: v.id,
                            code_adm4: v.code_adm4 || '',
                            name: v.name,
                            district: v.district || '-',
                            ml: String(v.susceptibility_level || 'belum').toLowerCase(),
                            score: v.susceptibility_score !== null && v.susceptibility_score !== undefined ? Number(v.susceptibility_score).toFixed(3) : '-',
                            hist_count: Number(v.bpbd_flood_years_count || 0)
                        }
                    }));

                const desaFloodVillCntEl = document.getElementById('desa-legend-flood-villages');
                if (desaFloodVillCntEl) desaFloodVillCntEl.textContent = String(features.length);

                if (features.length && !map.getSource('desa-village-points')) {
                    map.addSource('desa-village-points', {
                        type: 'geojson',
                        data: { type: 'FeatureCollection', features }
                    });
                    map.addLayer(window.jageFloodPinLayerSpec('desa-village-points-circle', 'desa-village-points', desaVillagesVisible));

                    map.on('mouseenter', 'desa-village-points-circle', (e) => {
                        map.getCanvas().style.cursor = 'pointer';
                        const f = e.features && e.features[0];
                        if (!f) return;
                        const p = f.properties;
                        desaVillageHoverPopup
                            .setLngLat(f.geometry.coordinates)
                            .setHTML(`<div style="font-size:11px;font-weight:700;color:#1A1D2E;">Desa ${escDesaPopup(p.name)}<br><span style="font-weight:500;color:#64748B;">Kec. ${escDesaPopup(p.district)} · ${window.jageFloodCategoryLabel(p.hist_count)}</span></div>`)
                            .addTo(map);
                    });
                    map.on('mouseleave', 'desa-village-points-circle', () => {
                        map.getCanvas().style.cursor = '';
                        desaVillageHoverPopup.remove();
                    });
                    map.on('click', 'desa-village-points-circle', (e) => {
                        if (e.originalEvent && e.originalEvent.target && e.originalEvent.target.closest('.maplibregl-marker, .maplibregl-popup')) {
                            return;
                        }
                        const f = e.features && e.features[0];
                        if (!f) return;
                        const p = f.properties;
                        const coords = f.geometry.coordinates;
                        const gmPlaceUrl = window.jageGoogleMapsPlaceUrl(coords[1], coords[0]);
                        const gmDirUrl = window.jageGoogleMapsDirUrl(coords[1], coords[0]);
                        window.highlightDesaVillage(p.code_adm4 || '');
                        new maplibregl.Popup({ offset: 16 })
                            .setLngLat(coords)
                            .setHTML(`
                                <div class="jage-pop">
                                    <div class="jage-pop-head">
                                        <p class="jage-pop-title">Desa ${escDesaPopup(p.name)}</p>
                                        <p class="jage-pop-sub">Kec. ${escDesaPopup(p.district)}, Sambas</p>
                                    </div>
                                    <div class="jage-pop-stat" style="display:flex;flex-direction:column;gap:4px;">
                                        <div class="jage-pop-stat-row">
                                            <span style="color:#64748B;font-weight:600;">Riwayat</span>
                                            <span style="color:#0F172A;font-weight:700;text-align:right;">${window.jageFloodCategoryLabel(p.hist_count)}</span>
                                        </div>
                                        <div class="jage-pop-stat-row">
                                            <span style="color:#64748B;font-weight:600;">Kerawanan ML</span>
                                            <span style="color:#0F172A;font-weight:800;">${escDesaPopup(String(p.ml).toUpperCase())} (${escDesaPopup(p.score)})</span>
                                        </div>
                                    </div>
                                    <div class="jage-pop-actions">
                                        <a href="/?village_id=${p.id}" target="_blank" class="jage-pop-btn jage-pop-btn--primary">Peta Publik ↗</a>
                                        <a href="${gmDirUrl}" target="_blank" rel="noopener noreferrer" class="jage-pop-btn jage-pop-btn--gmaps">🗺️ Rute Maps ↗</a>
                                        <a href="${gmPlaceUrl}" target="_blank" rel="noopener noreferrer" class="jage-pop-btn jage-pop-btn--sv">📍 Google Maps &amp; 360° ↗</a>
                                    </div>
                                </div>
                            `)
                            .addTo(map);
                    });
                }

                if (map.getLayer('desa-village-points-circle')) {
                    map.moveLayer('desa-village-points-circle');
                }

                // Marker Banjir Terverifikasi (#9333EA) se-Kabupaten Sambas
                const verifiedReports = data.verified_reports || [];
                const floodCntEl = document.getElementById('desa-legend-flood-count');
                if (floodCntEl) floodCntEl.textContent = String(verifiedReports.length);
                verifiedReports.forEach(r => {
                    const m = new maplibregl.Marker({ color: '#9333EA' })
                        .setLngLat([r.longitude, r.latitude])
                        .setPopup(new maplibregl.Popup({ offset: 20 }).setHTML(`
                            <div style="font-size:11.5px;line-height:1.45;">
                                <strong style="color:#1A1D2E;">Desa ${escDesaPopup(r.village_name)}</strong><br>
                                <span style="color:#9333EA;font-weight:700;">Banjir Terverifikasi · ${escDesaPopup(r.water_level_label)}</span><br>
                                <small style="color:#64748B;">Kode: ${escDesaPopup(r.report_code ?? '-')}</small>
                            </div>
                        `))
                        .addTo(map);
                    desaFloodMarkers.push(m);
                });

                // Marker Posko Evakuasi Aktif (#0284C7) se-Kabupaten Sambas
                const posts = data.evacuation_posts || [];
                const poskoCntEl = document.getElementById('desa-legend-posko-count');
                if (poskoCntEl) poskoCntEl.textContent = String(posts.length);
                posts.forEach(p => {
                    const gmDirHref = window.jageGoogleMapsDirUrl(p.latitude, p.longitude);
                    const gmPlaceHref = window.jageGoogleMapsPlaceUrl(p.latitude, p.longitude);
                    const badgeOfficial = p.is_official
                        ? `<span class="jage-pop-badge jage-pop-badge--official">Resmi Renkon BPBD</span>`
                        : '';
                    const occ = Number(p.occupancy || 0);
                    const cap = Math.max(1, Number(p.capacity || 0));
                    const pct = Math.min(100, Math.round((occ / cap) * 100));
                    const m = new maplibregl.Marker({ color: '#0284C7' })
                        .setLngLat([p.longitude, p.latitude])
                        .setPopup(new maplibregl.Popup({ offset: 20 }).setHTML(`
                            <div class="jage-pop">
                                <div class="jage-pop-head">
                                    ${badgeOfficial}
                                    <p class="jage-pop-title">${escDesaPopup(p.name)}</p>
                                    <p class="jage-pop-sub">${escDesaPopup(p.post_category || 'Posko Evakuasi')} · ${escDesaPopup(p.status)}</p>
                                </div>
                                <div class="jage-pop-stat">
                                    <div class="jage-pop-stat-row">
                                        <span style="color:#64748B;font-weight:600;">Kapasitas</span>
                                        <span style="color:#0284C7;font-weight:800;">${occ}/${p.capacity} Jiwa</span>
                                    </div>
                                    <div class="jage-pop-bar"><span style="width:${pct}%;"></span></div>
                                </div>
                                <div class="jage-pop-actions">
                                    <a href="${gmDirHref}" target="_blank" rel="noopener noreferrer" class="jage-pop-btn jage-pop-btn--gmaps">🗺️ Rute Maps ↗</a>
                                    <a href="${gmPlaceHref}" target="_blank" rel="noopener noreferrer" class="jage-pop-btn jage-pop-btn--sv">📍 Google Maps &amp; 360° ↗</a>
                                </div>
                            </div>
                        `))
                        .addTo(map);
                    desaPoskoMarkers.push(m);
                });
            } catch (err) {
                console.warn('Gagal memuat data multi-layer Sambas:', err);
            }

            desaGps.autoLocateSilent();
        });

        setTimeout(function () {
            map.resize();
        }, 300);

        window.addEventListener('resize', function () {
            map.resize();
        });

        // 2. Grafik Chart.js 1: Tren Harian (Laguna #35ACBE & Dark Knight #1A1D2E)
        const ctxTrend = document.getElementById('trendChart').getContext('2d');
        new Chart(ctxTrend, {
            type: 'line',
            data: {
                labels: {!! json_encode($trendLabels) !!},
                datasets: [{
                    label: 'Jumlah Laporan',
                    data: {!! json_encode($trendCounts) !!},
                    borderColor: '#35ACBE',
                    backgroundColor: 'rgba(53, 172, 190, 0.15)',
                    borderWidth: 2.5,
                    fill: true,
                    tension: 0.35,
                    pointBackgroundColor: '#1A1D2E',
                    pointBorderColor: '#FFFFFF',
                    pointBorderWidth: 2,
                    pointRadius: 4.5,
                    pointHoverRadius: 6,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#1A1D2E',
                        titleColor: '#FFFFFF',
                        bodyColor: '#F9FAFB',
                        padding: 10,
                        cornerRadius: 10
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { stepSize: 1, font: { size: 11, family: "'Plus Jakarta Sans', sans-serif" } },
                        grid: { color: '#E2E8F0' }
                    },
                    x: {
                        ticks: { maxRotation: 0, minRotation: 0, font: { size: 11, family: "'Plus Jakarta Sans', sans-serif" } },
                        grid: { display: false }
                    }
                }
            }
        });

        // 3. Grafik Chart.js 2: Distribusi Ketinggian Air (Laguna #35ACBE & Dark Knight #1A1D2E)
        const ctxWater = document.getElementById('waterChart').getContext('2d');
        new Chart(ctxWater, {
            type: 'bar',
            data: {
                labels: {!! json_encode($waterLabels) !!},
                datasets: [{
                    label: 'Laporan',
                    data: {!! json_encode($waterCounts) !!},
                    backgroundColor: [
                        '#35ACBE',
                        '#1A1D2E',
                        '#7DE2DF',
                        '#35ACBE',
                        '#1A1D2E'
                    ],
                    hoverBackgroundColor: [
                        '#1A1D2E',
                        '#35ACBE',
                        '#35ACBE',
                        '#1A1D2E',
                        '#7DE2DF'
                    ],
                    borderRadius: 8,
                    maxBarThickness: 48
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#1A1D2E',
                        titleColor: '#FFFFFF',
                        bodyColor: '#F9FAFB',
                        padding: 10,
                        cornerRadius: 10
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { stepSize: 1, font: { size: 11, family: "'Plus Jakarta Sans', sans-serif" } },
                        grid: { color: '#E2E8F0' }
                    },
                    x: {
                        ticks: {
                            maxRotation: 0,
                            minRotation: 0,
                            autoSkip: false,
                            font: { size: 10, weight: 'bold', family: "'Plus Jakarta Sans', sans-serif" },
                            color: '#1A1D2E'
                        },
                        grid: { display: false }
                    }
                }
            }
        });
    });
</script>
@endpush
@endsection