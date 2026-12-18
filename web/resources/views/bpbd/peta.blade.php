@extends('layouts.app')

@section('title', 'Peta Sebaran Kabupaten | Admin BPBD Sambas')

@push('head')
<link href="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.css" rel="stylesheet" />
<script src="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.js"></script>
<script src="{{ asset('js/sambas-map-guard.js') }}"></script>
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
<div class="space-y-5 w-full">

    <!-- 1. TOP HEADER BAR: KONSISTEN DENGAN IDENTITAS VISUAL JAGESAMBAS -->
    <header class="bg-white border border-[#E5E9F0] rounded-2xl px-4 py-3 shadow-2xs flex items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
            <div class="w-9 h-9 rounded-xl bg-[#162A45] text-[#FDBA74] flex items-center justify-center font-extrabold shadow-inner shrink-0 border border-[#162A45]">
                <svg class="w-4 h-4 text-[#FDBA74]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                </svg>
            </div>
            <div class="min-w-0">
                <h1 class="text-sm md:text-base font-extrabold text-[#162A45] tracking-tight leading-tight truncate">Peta Sebaran Multi-Layer Kabupaten Sambas</h1>
                <p class="text-[11px] text-[#5A6B82] font-medium leading-snug mt-0.5 truncate">Pemantauan geospasial real-time seluruh kecamatan, sebaran titik posko, dan laporan valid</p>
            </div>
        </div>

        @include('components.profile-badge')
    </header>

    <!-- 2. RINGKASAN METRIK SEBARAN (4 KARTU SERAGAM) -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 items-stretch">
        <div class="bg-white border border-[#E5E9F0] rounded-2xl px-3 sm:px-4 py-3 sm:py-3.5 shadow-2xs flex items-center justify-between gap-2">
            <div class="min-w-0">
                <p class="text-[10px] sm:text-[11px] uppercase font-bold text-[#5A6B82] tracking-wide sm:tracking-wider leading-tight">Cakupan Wilayah</p>
                <p class="text-2xl font-black text-[#162A45] font-mono-num mt-0.5">{{ $districts->count() }} <span class="text-xs font-bold text-[#5A6B82]">Kec.</span></p>
                <p class="text-[11px] text-[#5A6B82] mt-0.5 truncate">Kabupaten Sambas, Kalbar</p>
            </div>
            <div class="w-9 h-9 rounded-xl bg-[#F8F9FB] border border-[#E5E9F0] text-[#162A45] hidden sm:flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                </svg>
            </div>
        </div>
        <div class="bg-white border border-[#E5E9F0] rounded-2xl px-3 sm:px-4 py-3 sm:py-3.5 shadow-2xs flex items-center justify-between gap-2">
            <div class="min-w-0">
                <p class="text-[10px] sm:text-[11px] uppercase font-bold text-[#5A6B82] tracking-wide sm:tracking-wider leading-tight">Laporan Terverifikasi</p>
                <p class="text-2xl font-black text-emerald-700 font-mono-num mt-0.5">{{ $verifiedReports }} <span class="text-xs font-bold text-[#5A6B82]">Lap.</span></p>
                <p class="text-[11px] text-[#5A6B82] mt-0.5 truncate">Dari total {{ $totalReports }} laporan warga</p>
            </div>
            <div class="w-9 h-9 rounded-xl bg-emerald-50 border border-emerald-200/80 text-emerald-700 hidden sm:flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
        </div>
        <div class="bg-white border border-[#E5E9F0] rounded-2xl px-3 sm:px-4 py-3 sm:py-3.5 shadow-2xs flex items-center justify-between gap-2">
            <div class="min-w-0">
                <p class="text-[10px] sm:text-[11px] uppercase font-bold text-[#5A6B82] tracking-wide sm:tracking-wider leading-tight">Titik Posko Evakuasi</p>
                <p class="text-2xl font-black text-[#C2410C] font-mono-num mt-0.5">{{ $totalPosts }} <span class="text-xs font-bold text-[#5A6B82]">Posko</span></p>
                <p class="text-[11px] text-[#5A6B82] mt-0.5 truncate">Tersebar di wilayah siaga</p>
            </div>
            <div class="w-9 h-9 rounded-xl bg-[#FFF3E8] border border-[#FDBA74]/60 text-[#C2410C] hidden sm:flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                </svg>
            </div>
        </div>
        <div class="bg-white border border-[#E5E9F0] rounded-2xl px-3 sm:px-4 py-3 sm:py-3.5 shadow-2xs flex items-center justify-between gap-2">
            <div class="min-w-0">
                <p class="text-[10px] sm:text-[11px] uppercase font-bold text-[#5A6B82] tracking-wide sm:tracking-wider leading-tight">Model Spasial Aktif</p>
                <p class="text-[13px] sm:text-base font-black text-[#162A45] mt-1 leading-snug break-words sm:truncate">{{ $publishedModel?->version ?? 'RF-v1.2 (Random Forest)' }}</p>
                <p class="text-[11px] text-[#5A6B82] mt-0.5 truncate">Klasifikasi kerawanan desa</p>
            </div>
            <div class="w-9 h-9 rounded-xl bg-[#162A45] text-[#FDBA74] hidden sm:flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                </svg>
            </div>
        </div>
    </div>

    <!-- 3. TATA LETAK 2 KOLOM (grid-cols-12, gap-6) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- KOLOM KIRI (lg:col-span-8): PETA KABUPATEN -->
        <div class="lg:col-span-8 min-w-0 bg-white border border-[#E5E9F0] rounded-3xl p-4 shadow-xs space-y-3">
            <div class="space-y-2.5">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#1D3557] animate-ping shrink-0"></span>
                    <h2 class="text-sm font-extrabold text-[#162A45] truncate">Peta Spasial Kabupaten Sambas</h2>
                </div>
                <div class="w-full grid grid-cols-2 sm:flex sm:flex-wrap sm:items-center sm:justify-between gap-1.5 text-[11px]">
                    <div class="col-span-2 grid grid-cols-2 sm:flex sm:flex-wrap sm:items-center gap-1.5">
                        <div class="grid grid-cols-2 sm:inline-flex rounded-xl border border-[#E5E9F0] bg-[#F8F9FB] p-0.5 font-bold w-full sm:w-auto">
                            <button type="button" data-bpbd-basemap="osm" onclick="setBpbdBasemap('osm')"
                                    class="bpbd-basemap-btn w-full sm:w-auto text-center px-2 py-1 sm:py-0.5 rounded-lg bg-[#162A45] text-white cursor-pointer transition-colors">
                                Default
                            </button>
                            <button type="button" data-bpbd-basemap="satelit" onclick="setBpbdBasemap('satelit')"
                                    class="bpbd-basemap-btn w-full sm:w-auto text-center px-2 py-1 sm:py-0.5 rounded-lg text-[#162A45] hover:bg-[#F5F7FA] cursor-pointer transition-colors">
                                Satelit
                            </button>
                        </div>
                        <div class="relative block sm:inline-block w-full sm:w-auto">
                            <button type="button"
                                    id="btn-bpbd-analysis-menu"
                                    data-jage-dropdown-trigger
                                    aria-expanded="false"
                                    onclick="jageToggleDropdown('bpbd-analysis-menu', this)"
                                    class="w-full sm:w-auto justify-center whitespace-nowrap px-2.5 py-1.5 sm:py-1 rounded-xl font-bold border border-[#E5E9F0] bg-[#F8F9FB] text-[#162A45] hover:bg-[#F5F7FA] transition-colors cursor-pointer inline-flex items-center gap-1">
                                <span id="bpbd-analysis-label">Layer Analisis</span>
                                <span>▾</span>
                            </button>
                            <div id="bpbd-analysis-menu"
                                 data-jage-dropdown-menu
                                 class="hidden absolute right-0 sm:right-auto sm:left-0 mt-1.5 w-60 rounded-2xl bg-white border border-[#E5E9F0] shadow-xl p-2.5 z-30 space-y-2">
                                <div class="space-y-1">
                                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#5A6B82] px-1">Overlay Tematik</p>
                                    <div class="grid grid-cols-1 gap-1">
                                        <button type="button" data-bpbd-thematic="raster" onclick="setBpbdThematicLayer('raster')"
                                                class="bpbd-thematic-btn w-full text-left px-2.5 py-1.5 rounded-lg text-[#162A45] hover:bg-[#F5F7FA] cursor-pointer transition-colors">
                                            Raster ML
                                        </button>
                                        <button type="button" data-bpbd-thematic="krb" onclick="setBpbdThematicLayer('krb')"
                                                class="bpbd-thematic-btn w-full text-left px-2.5 py-1.5 rounded-lg text-[#162A45] hover:bg-[#F5F7FA] cursor-pointer transition-colors">
                                            KRB BPBD
                                        </button>
                                        <button type="button" data-bpbd-thematic="history" onclick="setBpbdThematicLayer('history')"
                                                title="Riwayat Banjir 2017–Sekarang (Arsip BPBD 2017–2025 + Kejadian Terverifikasi JageSambas)"
                                                class="bpbd-thematic-btn w-full text-left px-2.5 py-1.5 rounded-lg text-[#162A45] hover:bg-[#F5F7FA] cursor-pointer transition-colors">
                                            Riwayat Banjir
                                        </button>
                                    </div>
                                </div>
                                <div class="border-t border-[#F5F7FA] pt-2 space-y-1">
                                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#5A6B82] px-1">Layer Pendukung</p>
                                    <div class="flex flex-wrap gap-1.5 pt-0.5">
                                        <button type="button" id="btn-bpbd-river" onclick="toggleBpbdRiver()"
                                                class="px-2.5 py-1 rounded-xl font-bold border border-[#E5E9F0] bg-[#F8F9FB] text-[#162A45] hover:bg-[#F5F7FA] transition-colors cursor-pointer">
                                            Sungai
                                        </button>
                                        <button type="button" id="btn-bpbd-das" onclick="toggleBpbdDas()"
                                                class="px-2.5 py-1 rounded-xl font-bold border border-[#E5E9F0] bg-[#F8F9FB] text-[#162A45] hover:bg-[#F5F7FA] transition-colors cursor-pointer">
                                            Layer DAS
                                        </button>
                                        @if(!empty($bwskHydrology['enabled']) && !empty($bwskHydrology['stations']))
                                            <button type="button" id="btn-bpbd-pda" onclick="toggleBpbdPda()"
                                                    class="px-2.5 py-1 rounded-xl font-bold border border-teal-700/30 bg-teal-600 text-white hover:bg-teal-700 transition-colors cursor-pointer">
                                                Pos Duga Air ({{ count($bwskHydrology['stations']) }})
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-span-2 grid grid-cols-3 gap-1.5 sm:contents">
                            <button type="button" id="btn-bpbd-villages" onclick="toggleBpbdVillages()"
                                    class="w-full sm:w-auto text-center px-2 sm:px-2.5 py-1.5 sm:py-1 rounded-xl font-bold border border-[#162A45]/30 bg-[#162A45] text-white hover:bg-[#1D3557] transition-colors cursor-pointer truncate">
                                Desa Banjir
                            </button>
                            <button type="button" id="btn-bpbd-floods" onclick="toggleBpbdFloods()"
                                    class="w-full sm:w-auto text-center px-2 sm:px-2.5 py-1.5 sm:py-1 rounded-xl font-bold border border-purple-700/30 bg-purple-600 text-white hover:bg-purple-700 transition-colors cursor-pointer truncate">
                                Banjir
                            </button>
                            <button type="button" id="btn-bpbd-posko" onclick="toggleBpbdPosko()"
                                    class="w-full sm:w-auto text-center px-2 sm:px-2.5 py-1.5 sm:py-1 rounded-xl font-bold border border-sky-700/30 bg-sky-600 text-white hover:bg-sky-700 transition-colors cursor-pointer truncate">
                                Posko
                            </button>
                        </div>
                    </div>
                    <div class="col-span-2 grid grid-cols-2 sm:flex sm:items-center gap-1.5 w-full sm:w-auto">
                        <button type="button"
                                onclick="bpbdGpsLocate()"
                                title="Deteksi &amp; tampilkan lokasi GPS live Anda"
                                class="w-full sm:w-auto inline-flex items-center justify-center gap-1 px-2.5 py-1.5 sm:py-1 rounded-xl bg-[#162A45] hover:bg-[#1E3A5F] text-white text-[11px] font-bold transition-colors cursor-pointer whitespace-nowrap">
                            <span>📍 Lokasi Saya</span>
                        </button>
                        <button type="button"
                                onclick="resetBpbdMapOverview()"
                                title="Kembali ke tampilan seluruh Kabupaten Sambas"
                                class="w-full sm:w-auto inline-flex items-center justify-center gap-1 px-2.5 py-1.5 sm:py-1 rounded-xl bg-[#FFF3E8] hover:bg-[#FDBA74]/40 text-[#9A3412] border border-[#FDBA74]/60 text-[11px] font-bold transition-colors cursor-pointer whitespace-nowrap">
                            <span>↺ Seluruh Sambas</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Kontainer Peta MapLibre (Bersih Tanpa Overlay Teks) -->
            <div class="relative w-full h-[52dvh] min-h-[340px] md:h-[480px] rounded-2xl overflow-hidden border border-[#E5E9F0] shadow-inner bg-[#F8F9FB]">
                <div id="bpbd-map" class="w-full h-full"></div>
                <!-- Tombol GPS Lokasi Saya (Real-Time) -->
                <div class="absolute top-3 right-3 z-10 flex flex-col items-end pointer-events-auto">
                    <button type="button"
                            id="btn-bpbd-gps-locate"
                            onclick="bpbdGpsLocate()"
                            class="w-10 h-10 bg-white hover:bg-[#F5F7FA] text-[#162A45] border border-[#E5E9F0] rounded-xl shadow-md flex items-center justify-center transition-all duration-200 hover:scale-105 active:scale-95 cursor-pointer group outline-none"
                            title="Deteksi Lokasi Saya (GPS Real-Time)">
                        <svg class="w-5 h-5 text-[#1D3557] group-hover:text-[#162A45] transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-2.21 0-4 1.79-4 4s1.79 4 4 4 4-1.79 4-4-1.79-4-4-4zm8.94 3A8.994 8.994 0 0013 3.06V1h-2v2.06A8.994 8.994 0 003.06 11H1v2h2.06A8.994 8.994 0 0011 20.94V23h2v-2.06A8.994 8.994 0 0020.94 13H23v-2h-2.06zM12 19c-3.87 0-7-3.13-7-7s3.13-7 7-7 7 3.13 7 7-3.13 7-7 7z"/>
                        </svg>
                    </button>
                </div>
                <!-- Banner Status GPS Real-Time BPBD -->
                <div id="bpbd-gps-banner" class="hidden absolute top-3 left-3 right-16 max-w-md bg-white/95 backdrop-blur-md border border-[#1D3557]/40 rounded-2xl px-3 py-2 shadow-md z-10 text-[11px] text-[#162A45] flex flex-wrap items-center gap-1.5">
                    <span id="bpbd-gps-banner-text" class="flex-1 leading-snug font-semibold"></span>
                    <button type="button" id="btn-bpbd-gps-watch" onclick="bpbdGpsToggleWatch()"
                            title="Ikuti pergerakan posisi GPS secara otomatis saat bergerak di lapangan"
                            class="px-2 py-1 rounded-lg bg-sky-100 text-sky-800 text-[11px] font-bold shrink-0 cursor-pointer transition-colors inline-flex items-center gap-1">
                        <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.111 16.404a5.5 5.5 0 017.778 0M12 20h.01m-7.08-7.071c3.904-3.905 10.236-3.905 14.141 0M1.394 9.393c5.857-5.857 15.355-5.857 21.213 0"/>
                        </svg>
                        <span data-gps-watch-label>Ikuti Posisi</span>
                    </button>
                    <button type="button" onclick="bpbdGpsStopAndHide()" class="text-slate-400 hover:text-slate-700 font-bold cursor-pointer">✕</button>
                </div>
            </div>

            <!-- Keterangan & Legenda Peta (Di Bawah Peta) -->
            <div class="bg-[#F8F9FB] border border-[#E5E9F0] rounded-2xl p-2.5 sm:p-3 space-y-2 text-[11px]">
                <div class="flex flex-wrap items-center justify-between gap-2 pb-1.5 border-b border-[#E5E9F0]">
                    <span class="inline-flex items-center gap-1.5 font-bold text-[#162A45] text-xs">
                        <svg class="w-3.5 h-3.5 text-[#1D3557] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                        </svg>
                        <span>Legenda &amp; Cakupan Wilayah Kabupaten Sambas</span>
                    </span>
                </div>
                <div class="flex flex-wrap items-center gap-1.5 text-[#162A45] font-semibold">
                    <span class="w-full sm:w-auto sm:flex-auto flex flex-wrap items-center justify-between gap-x-1.5 sm:gap-x-2 gap-y-1 px-2 sm:px-2.5 py-1.5 rounded-lg bg-white border border-[#E5E9F0] text-[10px] sm:text-[11px]" title="Penanda desa terdampak banjir BPBD 2017–2025">
                        <span>Pin Desa Banjir (<span id="bpbd-legend-flood-villages">124</span>):</span>
                        <span class="inline-flex items-center gap-1.5 sm:gap-2">
                            <span class="inline-flex items-center gap-0.5 sm:gap-1"><span class="w-2 h-2 sm:w-2.5 sm:h-2.5 rounded-full bg-red-600 inline-block"></span>&ge;5th</span>
                            <span class="inline-flex items-center gap-0.5 sm:gap-1"><span class="w-2 h-2 sm:w-2.5 sm:h-2.5 rounded-full bg-orange-600 inline-block"></span>3–4th</span>
                            <span class="inline-flex items-center gap-0.5 sm:gap-1"><span class="w-2 h-2 sm:w-2.5 sm:h-2.5 rounded-full bg-yellow-500 inline-block"></span>1–2th</span>
                        </span>
                    </span>
                    <span class="flex-auto inline-flex items-center justify-center gap-1.5 px-2.5 py-1 rounded-lg bg-white border border-[#E5E9F0] whitespace-nowrap">
                        <span class="w-2.5 h-2.5 rounded-full bg-purple-600 ring-2 ring-purple-300 inline-block shrink-0"></span>
                        <span>Banjir Terverifikasi ({{ $verifiedReports }})</span>
                    </span>
                    <span class="flex-auto inline-flex items-center justify-center gap-1.5 px-2.5 py-1 rounded-lg bg-white border border-[#E5E9F0] whitespace-nowrap">
                        <span class="w-2.5 h-2.5 rounded-full bg-sky-600 inline-block shrink-0"></span>
                        <span>Posko ({{ $posts->count() }})</span>
                    </span>
                    @if(!empty($bwskHydrology['enabled']) && !empty($bwskHydrology['stations']))
                        <span class="flex-auto inline-flex items-center justify-center gap-1.5 px-2.5 py-1 rounded-lg bg-white border border-[#E5E9F0] whitespace-nowrap">
                            <span class="w-2.5 h-2.5 rounded-full bg-teal-600 inline-block shrink-0"></span>
                            <span>Pos Duga Air ({{ count($bwskHydrology['stations']) }})</span>
                        </span>
                    @endif
                    <span id="bpbd-legend-scale" class="flex-auto inline-flex flex-wrap items-center justify-center gap-1.5 text-[#5A6B82]">
                        <span class="w-full inline-flex items-center justify-center px-2.5 py-1 rounded-lg bg-white border border-[#E5E9F0] text-[10.5px] font-semibold text-[#5A6B82]">Layer kerawanan nonaktif</span>
                    </span>
                </div>
                <p id="bpbd-legend-note" class="text-[11px] font-normal text-[#5A6B82] leading-snug">
                    Aktifkan Raster ML, KRB BPBD, atau Riwayat Banjir melalui menu Layer Analisis. Klik titik atau poligon desa untuk melihat detail.
                </p>
                <div class="border-t border-[#E5E9F0] pt-2 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1 text-[10.5px] sm:text-[11px] font-medium text-[#5A6B82] leading-snug">
                    <span>
                        @if(!empty($publishedModel))
                            Model ML Aktif: {{ $publishedModel->version }} (AUC {{ str_replace('+/-', '±', (string) ($publishedModel->metrics_json['auc_roc'] ?? '0.814')) }})
                        @else
                            Model ML Aktif: RF-v2.0-FABDEM120m
                        @endif
                    </span>
                    <span>Batas Desa: BIG Skala 1:10.000 (Edisi 2026)</span>
                </div>
            </div>
        </div>

        <!-- KOLOM KANAN (lg:col-span-4): DAFTAR KECAMATAN & JENDELA PENGENDALIAN -->
        <div class="lg:col-span-4 min-w-0 space-y-4 lg:sticky lg:top-4">
            <!-- Jendela Kecamatan & Titik Pantau -->
            <div class="bg-white border border-[#E5E9F0] rounded-3xl p-5 shadow-xs space-y-3.5">
                <div class="pb-2 border-b border-[#F5F7FA] flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-extrabold text-[#162A45]">Daftar Wilayah Kecamatan</h3>
                        <p class="text-[11px] text-[#5A6B82]">Cari desa di Kab. Sambas untuk fokus peta</p>
                    </div>
                    <span class="text-xs font-bold text-[#5A6B82]">{{ $districts->count() }} Wilayah</span>
                </div>

                @include('components.village-search', [
                    'id' => 'bpbd-peta-village',
                    'name' => null,
                    'districts' => $districts,
                    'compact' => true,
                    'allowEmpty' => true,
                    'theme' => 'bpbd',
                    'onSelect' => 'focusBpbdVillage',
                    'placeholder' => 'Cari desa di Kab. Sambas...',
                ])

                <div class="space-y-2 max-h-[340px] overflow-y-auto pr-2">
                    @foreach($districts as $district)
                        @php
                            $firstV = $district->villages->first();
                            $distLat = $district->latitude ?? $firstV?->latitude;
                            $distLng = $district->longitude ?? $firstV?->longitude;
                        @endphp
                        <button type="button"
                                onclick="focusBpbdDistrict({{ $district->id }}, {{ $distLat !== null ? (float) $distLat : 'null' }}, {{ $distLng !== null ? (float) $distLng : 'null' }})"
                                class="w-full text-left p-3 rounded-2xl border border-[#E5E9F0]/80 bg-[#F8F9FB] hover:border-[#FDBA74]/60 hover:bg-white transition-all space-y-1 cursor-pointer">
                            <div class="flex items-center justify-between">
                                <h4 class="text-xs font-extrabold text-[#162A45]">Kec. {{ $district->name }}</h4>
                                <span class="text-[11px] font-bold text-[#1D3557]">{{ $district->villages->count() }} Desa</span>
                            </div>
                            <p class="text-[11px] text-[#5A6B82]">Desa: {{ $district->villages->pluck('name')->take(3)->implode(', ') }}...</p>
                        </button>
                    @endforeach
                </div>
            </div>

            <!-- Tautan Tindakan Admin Cepat -->
            <div class="bg-white border border-[#E5E9F0] rounded-3xl p-4 shadow-xs space-y-2">
                <p class="text-xs font-extrabold text-[#162A45]">Aksi Cepat Pengendalian</p>
                <div class="grid grid-cols-2 gap-2 text-xs">
                    <a href="{{ route('bpbd.laporan') }}" class="p-2.5 rounded-xl bg-[#F5F7FA] hover:bg-[#1D3557] text-[#162A45] hover:text-white border border-[#E5E9F0] font-bold text-center transition-all">
                        Rekap Laporan
                    </a>
                    <a href="{{ route('bpbd.posko') }}" class="p-2.5 rounded-xl bg-[#F5F7FA] hover:bg-[#1D3557] text-[#162A45] hover:text-white border border-[#E5E9F0] font-bold text-center transition-all">
                        Kelola Posko
                    </a>
                </div>
            </div>
        </div>
    </div>

</div>

@push('scripts')
<script>
    let bpbdMapInstance = null;
    let bpbdFocusPopup = null;
    let bpbdDesaGeoJson = null;

    function focusBpbdDistrict(districtId, lat, lng) {
        if (!bpbdMapInstance || lat === null || lng === null) return;
        bpbdMapInstance.flyTo({ center: [lng, lat], zoom: 12.2, essential: true });
    }

    function focusBpbdVillage(village) {
        if (!bpbdMapInstance || !village || village.lat === null || village.lng === null) return;
        if (typeof window.highlightBpbdVillage === 'function') {
            window.highlightBpbdVillage(village.code_adm4 || '');
        }
        if (typeof window.jageFitVillagePolygon === 'function') {
            window.jageFitVillagePolygon(
                bpbdMapInstance,
                bpbdDesaGeoJson,
                village.code_adm4 || '',
                [village.lng, village.lat],
                { padding: 52, maxZoom: 14.5, fallbackZoom: 13.5 }
            );
        } else {
            bpbdMapInstance.flyTo({ center: [village.lng, village.lat], zoom: 13.5, speed: 1.2 });
        }
        if (bpbdFocusPopup) bpbdFocusPopup.remove();
        bpbdFocusPopup = new maplibregl.Popup({ offset: 14 })
            .setLngLat([village.lng, village.lat])
            .setHTML(`
                <p class="font-extrabold text-xs text-[#162A45]">Desa ${village.name}</p>
                <p class="text-[11px] text-[#5A6B82]">Pusat Desa · Kec. ${village.district || '-'} · Kab. Sambas</p>
            `)
            .addTo(bpbdMapInstance);
    }

    document.addEventListener('DOMContentLoaded', function () {
        const map = new maplibregl.Map(SambasMapGuard.getMapOptions({
            container: 'bpbd-map',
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
            center: [109.30, 1.36],
            zoom: 10,
            maxZoom: 20
        }));
        SambasMapGuard.applyMask(map);

        bpbdMapInstance = map;
        map.addControl(new maplibregl.NavigationControl(), 'top-right');

        const bpbdGps = window.jageCreateLiveGpsController({
            map,
            btnLocateId: 'btn-bpbd-gps-locate',
            btnWatchId: 'btn-bpbd-gps-watch',
            bannerId: 'bpbd-gps-banner',
            bannerTextId: 'bpbd-gps-banner-text',
            accentColor: '#1D3557',
            watchIdleLabel: 'Ikuti Posisi',
            watchActiveLabel: 'Mengikuti (Stop)',
            showBannerOnSilent: false
        });
        window.bpbdGpsLocate = () => bpbdGps.locateOnce();
        window.bpbdGpsToggleWatch = () => bpbdGps.toggleWatch();
        window.bpbdGpsStopAndHide = () => bpbdGps.stopWatch(true);
        window.resetBpbdMapOverview = () => {
            bpbdGps.stopWatch(false);
            if (bpbdFocusPopup) {
                bpbdFocusPopup.remove();
                bpbdFocusPopup = null;
            }
            if (typeof window.highlightBpbdVillage === 'function') {
                window.highlightBpbdVillage('');
            }
            map.flyTo({ center: [109.30, 1.36], zoom: 10, speed: 1.2 });
        };

        @php
            $bpbdLiveYearsMap = $liveYearsByVillage ?? [];
            $bpbdVillagePointsData = $districts->flatMap(function ($d) use ($bpbdLiveYearsMap) {
                return $d->villages->filter(fn ($v) => $v->latitude !== null && $v->longitude !== null)->map(function ($v) use ($d, $bpbdLiveYearsMap) {
                    $vh = $v->combinedFloodHistory($bpbdLiveYearsMap[$v->id] ?? []);

                    return [
                        'id' => $v->id,
                        'code_adm4' => $v->code_adm4 ?? '',
                        'name' => $v->name,
                        'district' => $d->name,
                        'ml' => strtolower((string) ($v->susceptibility_level ?? 'belum')),
                        'score' => $v->susceptibility_score !== null ? number_format((float) $v->susceptibility_score, 3) : '-',
                        'hist_count' => (int) ($vh['count'] ?? 0),
                        'hist_years' => $vh['years'] ?? [],
                        'hist_source' => $vh['source_label'] ?? 'Arsip BPBD 2017–2025',
                        'official_status' => strtoupper((string) ($v->official_alert_status ?? 'normal')),
                        'lat' => (float) $v->latitude,
                        'lng' => (float) $v->longitude,
                    ];
                });
            })->values()->all();

            $bpbdVillageIdByAdm4 = $districts->flatMap(fn ($d) => $d->villages)->pluck('id', 'code_adm4')->all();
        @endphp
        const bpbdRasterBounds = @json($rasterBounds);
        const bpbdVillagePointsData = @json($bpbdVillagePointsData);
        const bpbdVillageIdByAdm4 = @json($bpbdVillageIdByAdm4);
        let bpbdActiveThematic = 'none';
        let bpbdVillagesVisible = true;
        let bpbdFloodsVisible = true;
        let bpbdPoskoVisible = true;
        let bpbdRiverVisible = false;
        let bpbdDasVisible = false;
        let bpbdPdaVisible = true;
        const bpbdFloodMarkers = [];
        const bpbdPoskoMarkers = [];
        const bpbdPdaMarkers = [];
        const bpbdVillageHoverPopup = new maplibregl.Popup({ closeButton: false, closeOnClick: false, offset: 10 });

        function updateBpbdAnalysisMenuLabel() {
            const btn = document.getElementById('btn-bpbd-analysis-menu');
            const lbl = document.getElementById('bpbd-analysis-label');
            if (!btn || !lbl) return;
            const thematicLabels = { raster: 'Raster ML', krb: 'KRB BPBD', history: 'Riwayat Banjir' };
            const activeTheme = thematicLabels[bpbdActiveThematic] || null;
            const supportLabels = [];
            if (bpbdRiverVisible) supportLabels.push('Sungai');
            if (bpbdDasVisible) supportLabels.push('Layer DAS');
            const supportCount = supportLabels.length;
            let text = 'Layer Analisis';
            if (activeTheme && supportCount > 0) {
                const shortTheme = bpbdActiveThematic === 'history' ? 'Riwayat' : activeTheme;
                text = `${shortTheme} +${supportCount}`;
            } else if (activeTheme) {
                text = activeTheme;
            } else if (supportCount === 1) {
                text = supportLabels[0];
            } else if (supportCount === 2) {
                text = 'Sungai · DAS';
            }
            const hasAny = Boolean(activeTheme || supportCount > 0);
            lbl.textContent = text;
            btn.classList.toggle('bg-[#1D3557]', hasAny);
            btn.classList.toggle('text-white', hasAny);
            btn.classList.toggle('border-[#1D3557]', hasAny);
            btn.classList.toggle('bg-[#F8F9FB]', !hasAny);
            btn.classList.toggle('hover:bg-[#F5F7FA]', !hasAny);
            btn.classList.toggle('text-[#162A45]', !hasAny);
            btn.classList.toggle('border-[#E5E9F0]', !hasAny);
        }

        const escMapHtml = (s) => String(s ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');

        function syncBpbdMarkers(markers, visible) {
            markers.forEach(m => {
                const el = m.getElement();
                if (el) el.style.display = visible ? '' : 'none';
                if (!visible && m.getPopup()?.isOpen()) m.togglePopup();
            });
        }

        function setBpbdBtnVisual(id, isActive, activeBg, activeBorder) {
            const btn = document.getElementById(id);
            if (!btn) return;
            btn.classList.toggle(activeBg, isActive);
            btn.classList.toggle(activeBorder, isActive);
            btn.classList.toggle('text-white', isActive);
            btn.classList.toggle('bg-[#F8F9FB]', !isActive);
            btn.classList.toggle('hover:bg-[#F5F7FA]', !isActive);
            btn.classList.toggle('text-[#162A45]', !isActive);
            btn.classList.toggle('border-[#E5E9F0]', !isActive);
        }

        window.setBpbdBasemap = function (mode) {
            if (!bpbdMapInstance) return;
            ['osm', 'satelit'].forEach(id => {
                if (bpbdMapInstance.getLayer(id)) {
                    bpbdMapInstance.setLayoutProperty(id, 'visibility', id === mode ? 'visible' : 'none');
                }
            });
            document.querySelectorAll('.bpbd-basemap-btn').forEach(btn => {
                const active = btn.dataset.bpbdBasemap === mode;
                btn.classList.toggle('bg-[#162A45]', active);
                btn.classList.toggle('text-white', active);
                btn.classList.toggle('text-[#162A45]', !active);
            });
        };

        window.setBpbdThematicLayer = function (mode) {
            if (!bpbdMapInstance) return;
            const nextMode = bpbdActiveThematic === mode ? 'none' : mode;
            bpbdActiveThematic = nextMode;

            const vis = (id, show) => {
                if (bpbdMapInstance.getLayer(id)) {
                    bpbdMapInstance.setLayoutProperty(id, 'visibility', show ? 'visible' : 'none');
                }
            };
            vis('bpbd-kerawanan-raster-layer', nextMode === 'raster');
            vis('bpbd-batas-desa-krb-fill', nextMode === 'krb');
            vis('bpbd-batas-desa-hist-fill', nextMode === 'history');
            vis('bpbd-batas-desa-outline', nextMode !== 'none');

            document.querySelectorAll('.bpbd-thematic-btn').forEach(btn => {
                const active = btn.dataset.bpbdThematic === nextMode;
                btn.classList.toggle('bg-[#1D3557]', active);
                btn.classList.toggle('text-white', active);
                btn.classList.toggle('text-[#162A45]', !active);
                btn.classList.toggle('hover:bg-[#F5F7FA]', !active);
            });

            updateBpbdAnalysisMenuLabel();

            const scaleEl = document.getElementById('bpbd-legend-scale');
            const noteEl = document.getElementById('bpbd-legend-note');
            if (scaleEl && noteEl) {
                if (nextMode === 'history') {
                    scaleEl.innerHTML = `
                        <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-xs bg-red-800/80"></span> Langganan (&ge;5 Thn)</span>
                        <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-xs bg-orange-600/80"></span> Sering (3–4 Thn)</span>
                        <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-xs bg-sky-600/80"></span> Pernah (1–2 Thn)</span>
                    `;
                    noteEl.textContent = 'Riwayat Banjir 2017–Sekarang (Arsip BPBD 2017–2025 + Kejadian Terverifikasi JageSambas) per poligon desa.';
                } else if (nextMode === 'krb') {
                    scaleEl.innerHTML = `
                        <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-xs bg-red-600/80"></span> Bahaya Tinggi</span>
                        <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-xs bg-amber-500/80"></span> Sedang</span>
                        <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-xs bg-emerald-500/80"></span> Rendah</span>
                    `;
                    noteEl.textContent = 'Kelas Indeks Bahaya KRB Kab. Sambas 2024–2028 per poligon desa.';
                } else if (nextMode === 'none') {
                    scaleEl.innerHTML = '<span class="inline-flex items-center px-2 py-0.5 rounded-md bg-white border border-[#E5E9F0] text-[10.5px] font-semibold text-[#5A6B82]">Layer kerawanan nonaktif</span>';
                    noteEl.textContent = 'Aktifkan Raster ML, KRB BPBD, atau Riwayat Banjir melalui menu Layer Analisis. Klik titik atau poligon desa untuk melihat detail.';
                } else {
                    scaleEl.innerHTML = `
                        <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-xs bg-red-500/80"></span> Tinggi</span>
                        <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-xs bg-amber-400/85"></span> Sedang</span>
                        <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-xs bg-emerald-500/80"></span> Rendah</span>
                    `;
                    noteEl.textContent = 'Klik titik atau poligon desa untuk memeriksa skor ML, kelas KRB, dan riwayat banjir 2017–Sekarang.';
                }
            }
        };

        window.toggleBpbdKerawanan = function () {
            window.setBpbdThematicLayer('raster');
        };

        window.highlightBpbdVillage = function (codeAdm4) {
            if (!bpbdMapInstance) return;
            const filterExpr = ['==', ['get', 'code_adm4'], String(codeAdm4 || '')];
            ['bpbd-batas-desa-selected-casing', 'bpbd-batas-desa-selected-line'].forEach(layerId => {
                if (bpbdMapInstance.getLayer(layerId)) {
                    bpbdMapInstance.setFilter(layerId, filterExpr);
                }
            });
            if (bpbdMapInstance.getLayer('bpbd-village-points-circle')) {
                bpbdMapInstance.moveLayer('bpbd-village-points-circle');
            }
        };

        map.on('load', async () => {
            map.resize();
            window.registerJageFloodPinIcons(map);
            if (Array.isArray(bpbdRasterBounds) && bpbdRasterBounds.length === 4) {
                map.addSource('bpbd-kerawanan-raster', {
                    type: 'image',
                    url: '/data/kerawanan_raster_sambas.png',
                    coordinates: bpbdRasterBounds
                });
                map.addLayer({
                    id: 'bpbd-kerawanan-raster-layer',
                    type: 'raster',
                    source: 'bpbd-kerawanan-raster',
                    layout: { visibility: 'none' },
                    paint: {
                        'raster-opacity': 0.45,
                        'raster-resampling': 'nearest'
                    }
                });
            }

            try {
                const res = await fetch('/data/batas_desa_kerawanan_sambas.geojson');
                const desaGj = await res.json();
                bpbdDesaGeoJson = desaGj;
                const bpbdByAdm4 = {};
                (bpbdVillagePointsData || []).forEach(v => {
                    if (v.code_adm4) bpbdByAdm4[v.code_adm4] = v;
                });
                (desaGj.features || []).forEach(feat => {
                    const p = feat.properties || {};
                    const liveV = bpbdByAdm4[p.code_adm4 || ''];
                    if (liveV) {
                        p.bpbd_flood_years_count = Number(liveV.hist_count || 0);
                        p.bpbd_flood_years = Array.isArray(liveV.hist_years) ? liveV.hist_years : (p.bpbd_flood_years || []);
                        p.flood_history_source = liveV.hist_source || 'Arsip BPBD 2017–2025';
                    }
                });
                map.addSource('bpbd-batas-desa', { type: 'geojson', data: desaGj });

                map.addLayer({
                    id: 'bpbd-batas-desa-krb-fill',
                    type: 'fill',
                    source: 'bpbd-batas-desa',
                    layout: { visibility: 'none' },
                    paint: {
                        'fill-color': ['match', ['get', 'krb_bahaya_kelas'], 'tinggi', '#DC2626', 'sedang', '#F59E0B', 'rendah', '#10B981', '#94A3B8'],
                        'fill-opacity': 0.42
                    }
                });

                map.addLayer({
                    id: 'bpbd-batas-desa-hist-fill',
                    type: 'fill',
                    source: 'bpbd-batas-desa',
                    layout: { visibility: 'none' },
                    paint: {
                        'fill-color': ['step', ['coalesce', ['get', 'bpbd_flood_years_count'], 0], 'rgba(0,0,0,0)', 1, '#0284C7', 3, '#EA580C', 5, '#991B1B'],
                        'fill-opacity': 0.48
                    }
                });

                map.addLayer({
                    id: 'bpbd-batas-desa-hit',
                    type: 'fill',
                    source: 'bpbd-batas-desa',
                    paint: { 'fill-color': '#162A45', 'fill-opacity': 0.01 }
                });

                map.addLayer({
                    id: 'bpbd-batas-desa-outline',
                    type: 'line',
                    source: 'bpbd-batas-desa',
                    layout: { visibility: 'none' },
                    paint: { 'line-color': '#162A45', 'line-width': 0.8, 'line-opacity': 0.28 }
                });

                map.addLayer({
                    id: 'bpbd-batas-desa-selected-casing',
                    type: 'line',
                    source: 'bpbd-batas-desa',
                    filter: ['==', ['get', 'code_adm4'], ''],
                    layout: { 'line-join': 'round', 'line-cap': 'round' },
                    paint: { 'line-color': '#FFFFFF', 'line-width': 5.5, 'line-opacity': 0.9 }
                });

                map.addLayer({
                    id: 'bpbd-batas-desa-selected-line',
                    type: 'line',
                    source: 'bpbd-batas-desa',
                    filter: ['==', ['get', 'code_adm4'], ''],
                    layout: { 'line-join': 'round', 'line-cap': 'round' },
                    paint: { 'line-color': '#1D3557', 'line-width': 3.0, 'line-opacity': 1 }
                });

                map.on('mouseenter', 'bpbd-batas-desa-hit', () => { map.getCanvas().style.cursor = 'pointer'; });
                map.on('mouseleave', 'bpbd-batas-desa-hit', () => { map.getCanvas().style.cursor = ''; });
                map.on('click', 'bpbd-batas-desa-hit', (e) => {
                    if (e.originalEvent && e.originalEvent.target && e.originalEvent.target.closest('.maplibregl-marker, .maplibregl-popup')) return;
                    const circleHits = map.getLayer('bpbd-village-points-circle')
                        ? map.queryRenderedFeatures(e.point, { layers: ['bpbd-village-points-circle'] })
                        : [];
                    if (circleHits.length > 0) return;

                    const feat = e.features && e.features[0];
                    if (!feat || !feat.properties) return;
                    const p = feat.properties;
                    window.highlightBpbdVillage(p.code_adm4 || '');
                    const vId = bpbdVillageIdByAdm4[p.code_adm4 || ''] || null;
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
                    const histSrc = histCount > 0 && p.flood_history_source ? `<div style="font-size:9.5px;color:#64748B;">${escMapHtml(p.flood_history_source)}</div>` : '';
                    const mlScore = p.susceptibility_score !== undefined && p.susceptibility_score !== null ? Number(p.susceptibility_score).toFixed(3) : '-';
                    const detailLink = vId
                        ? `<a href="{{ route('bpbd.laporan') }}?village_id=${vId}" class="jage-pop-btn" style="background:#162A45;color:#FFFFFF;">Laporan Desa &rarr;</a>
                           <a href="{{ route('public.map') }}?village_id=${vId}" target="_blank" rel="noopener noreferrer" class="jage-pop-btn" style="background:#F5F7FA;color:#162A45;border-color:#E5E9F0;">Detail Desa ↗</a>`
                        : '';
                    new maplibregl.Popup({ offset: 14 })
                        .setLngLat(e.lngLat)
                        .setHTML(`
                            <div class="jage-pop">
                                <div class="jage-pop-head">
                                    <p class="jage-pop-title">Desa ${escMapHtml(p.desa)}</p>
                                    <p class="jage-pop-sub">Kec. ${escMapHtml(p.kecamatan)} · Elevasi ${p.elevasi_m ?? '-'} m</p>
                                </div>
                                <div class="jage-pop-stat" style="display:flex;flex-direction:column;gap:4px;">
                                    <div class="jage-pop-stat-row">
                                        <span style="color:#64748B;font-weight:600;">Kerawanan ML</span>
                                        <span style="color:#0F172A;font-weight:800;">${escMapHtml(String(p.susceptibility_level || '-').toUpperCase())} (${mlScore})</span>
                                    </div>
                                    <div class="jage-pop-stat-row">
                                        <span style="color:#64748B;font-weight:600;">KRB 2024–28</span>
                                        <span style="color:#0F172A;font-weight:700;">Bahaya ${escMapHtml(String(p.krb_bahaya_kelas || '-').toUpperCase())}</span>
                                    </div>
                                    <div class="jage-pop-stat-row">
                                        <span style="color:#64748B;font-weight:600;">Riwayat BPBD</span>
                                        <span style="color:#0F172A;font-weight:700;">${escMapHtml(histLine)}</span>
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
                    const circleHits = map.getLayer('bpbd-village-points-circle')
                        ? map.queryRenderedFeatures(e.point, { layers: ['bpbd-village-points-circle'] })
                        : [];
                    if (circleHits.length > 0) return;
                    const polyHits = map.getLayer('bpbd-batas-desa-hit')
                        ? map.queryRenderedFeatures(e.point, { layers: ['bpbd-batas-desa-hit'] })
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

            if (Array.isArray(bpbdVillagePointsData) && bpbdVillagePointsData.length && !map.getSource('bpbd-village-points')) {
                const villageFeatures = bpbdVillagePointsData
                    .filter(v => Number(v.hist_count || 0) > 0)
                    .map(v => ({
                        type: 'Feature',
                        geometry: { type: 'Point', coordinates: [v.lng, v.lat] },
                        properties: v
                    }));
                const bpbdFloodCntEl = document.getElementById('bpbd-legend-flood-villages');
                if (bpbdFloodCntEl) bpbdFloodCntEl.textContent = String(villageFeatures.length);
                if (villageFeatures.length) {
                    map.addSource('bpbd-village-points', {
                        type: 'geojson',
                        data: { type: 'FeatureCollection', features: villageFeatures }
                    });
                    map.addLayer(window.jageFloodPinLayerSpec('bpbd-village-points-circle', 'bpbd-village-points', bpbdVillagesVisible));

                    map.on('mouseenter', 'bpbd-village-points-circle', (e) => {
                        map.getCanvas().style.cursor = 'pointer';
                        const f = e.features && e.features[0];
                        if (!f) return;
                        const p = f.properties;
                        bpbdVillageHoverPopup
                            .setLngLat(f.geometry.coordinates)
                            .setHTML(`<div style="font-size:11px;font-weight:700;color:#162A45;">Desa ${escMapHtml(p.name)}<br><span style="font-weight:500;color:#64748B;">Kec. ${escMapHtml(p.district)} · ${window.jageFloodCategoryLabel(p.hist_count)}</span></div>`)
                            .addTo(map);
                    });
                    map.on('mouseleave', 'bpbd-village-points-circle', () => {
                        map.getCanvas().style.cursor = '';
                        bpbdVillageHoverPopup.remove();
                    });
                    map.on('click', 'bpbd-village-points-circle', (e) => {
                        if (e.originalEvent && e.originalEvent.target && e.originalEvent.target.closest('.maplibregl-marker, .maplibregl-popup')) {
                            return;
                        }
                        const f = e.features && e.features[0];
                        if (!f) return;
                        const p = f.properties;
                        const coords = f.geometry.coordinates;
                        const gmPlaceUrl = window.jageGoogleMapsPlaceUrl(coords[1], coords[0]);
                        const gmDirUrl = window.jageGoogleMapsDirUrl(coords[1], coords[0]);
                        window.highlightBpbdVillage(p.code_adm4 || '');
                        new maplibregl.Popup({ offset: 16 })
                            .setLngLat(coords)
                            .setHTML(`
                                <div class="jage-pop">
                                    <div class="jage-pop-head">
                                        <p class="jage-pop-title">Desa ${escMapHtml(p.name)}</p>
                                        <p class="jage-pop-sub">Kec. ${escMapHtml(p.district)}, Sambas</p>
                                    </div>
                                    <div class="jage-pop-stat" style="display:flex;flex-direction:column;gap:4px;">
                                        <div class="jage-pop-stat-row">
                                            <span style="color:#64748B;font-weight:600;">Riwayat</span>
                                            <span style="color:#0F172A;font-weight:700;text-align:right;">${window.jageFloodCategoryLabel(p.hist_count)}</span>
                                        </div>
                                        <div class="jage-pop-stat-row">
                                            <span style="color:#64748B;font-weight:600;">Kerawanan ML</span>
                                            <span style="color:#0F172A;font-weight:800;">${escMapHtml(String(p.ml).toUpperCase())} (${escMapHtml(p.score)})</span>
                                        </div>
                                        <div class="jage-pop-stat-row">
                                            <span style="color:#64748B;font-weight:600;">Status Resmi</span>
                                            <span style="color:#0F172A;font-weight:700;">${escMapHtml(p.official_status)}</span>
                                        </div>
                                    </div>
                                    <div class="jage-pop-actions">
                                        <a href="{{ route('bpbd.laporan') }}?village_id=${p.id}" class="jage-pop-btn" style="background:#162A45;color:#FFFFFF;">Laporan Desa &rarr;</a>
                                        <a href="{{ route('public.map') }}?village_id=${p.id}" target="_blank" rel="noopener noreferrer" class="jage-pop-btn" style="background:#F5F7FA;color:#162A45;border-color:#E5E9F0;">Detail Desa ↗</a>
                                        <a href="${gmDirUrl}" target="_blank" rel="noopener noreferrer" class="jage-pop-btn jage-pop-btn--gmaps">🗺️ Rute Maps ↗</a>
                                        <a href="${gmPlaceUrl}" target="_blank" rel="noopener noreferrer" class="jage-pop-btn jage-pop-btn--sv">📍 Google Maps &amp; 360° ↗</a>
                                    </div>
                                </div>
                            `)
                            .addTo(map);
                    });
                }
            }

            if (map.getLayer('bpbd-village-points-circle')) {
                map.moveLayer('bpbd-village-points-circle');
            }
        });

        window.toggleBpbdVillages = function () {
            if (!bpbdMapInstance || !bpbdMapInstance.getLayer('bpbd-village-points-circle')) return;
            bpbdVillagesVisible = !bpbdVillagesVisible;
            bpbdMapInstance.setLayoutProperty('bpbd-village-points-circle', 'visibility', bpbdVillagesVisible ? 'visible' : 'none');
            setBpbdBtnVisual('btn-bpbd-villages', bpbdVillagesVisible, 'bg-[#162A45]', 'border-[#162A45]/30');
        };

        window.toggleBpbdFloods = function () {
            bpbdFloodsVisible = !bpbdFloodsVisible;
            syncBpbdMarkers(bpbdFloodMarkers, bpbdFloodsVisible);
            setBpbdBtnVisual('btn-bpbd-floods', bpbdFloodsVisible, 'bg-purple-600', 'border-purple-700/30');
        };

        window.toggleBpbdPosko = function () {
            bpbdPoskoVisible = !bpbdPoskoVisible;
            syncBpbdMarkers(bpbdPoskoMarkers, bpbdPoskoVisible);
            setBpbdBtnVisual('btn-bpbd-posko', bpbdPoskoVisible, 'bg-sky-600', 'border-sky-700/30');
        };

        @if(!empty($bwskHydrology['enabled']) && !empty($bwskHydrology['stations']))
        window.toggleBpbdPda = function () {
            bpbdPdaVisible = !bpbdPdaVisible;
            syncBpbdMarkers(bpbdPdaMarkers, bpbdPdaVisible);
            setBpbdBtnVisual('btn-bpbd-pda', bpbdPdaVisible, 'bg-teal-600', 'border-teal-700/30');
        };
        @endif

        window.toggleBpbdRiver = async function () {
            if (!bpbdMapInstance) return;
            if (!bpbdMapInstance.getSource('bpbd-sungai')) {
                try {
                    const res = await fetch('/data/sungai_osm_sambas.geojson');
                    const gj = await res.json();
                    window.jageAddOsmRiverLayers(bpbdMapInstance, 'bpbd-sungai', 'bpbd-sungai', gj);
                    bpbdRiverVisible = true;
                    if (bpbdMapInstance.getLayer('bpbd-village-points-circle')) bpbdMapInstance.moveLayer('bpbd-village-points-circle');
                } catch (err) {
                    console.warn('Gagal memuat sungai Sambas:', err);
                    return;
                }
            } else {
                bpbdRiverVisible = !bpbdRiverVisible;
                window.jageSetRiverLayersVisibility(bpbdMapInstance, 'bpbd-sungai', bpbdRiverVisible);
            }
            setBpbdBtnVisual('btn-bpbd-river', bpbdRiverVisible, 'bg-sky-600', 'border-sky-700/30');
            updateBpbdAnalysisMenuLabel();
        };

        window.toggleBpbdDas = async function () {
            if (!bpbdMapInstance) return;
            if (!bpbdMapInstance.getSource('bpbd-das')) {
                try {
                    const res = await fetch('/data/batas_das_sambas.geojson');
                    const gj = await res.json();
                    bpbdMapInstance.addSource('bpbd-das', { type: 'geojson', data: gj });
                    bpbdMapInstance.addLayer({ id: 'bpbd-das-fill', type: 'fill', source: 'bpbd-das', paint: { 'fill-color': '#0284C7', 'fill-opacity': 0.10 } });
                    bpbdMapInstance.addLayer({ id: 'bpbd-das-line', type: 'line', source: 'bpbd-das', paint: { 'line-color': '#0369A1', 'line-width': 2.2, 'line-dasharray': [3, 2] } });
                    bpbdDasVisible = true;
                    if (bpbdMapInstance.getLayer('bpbd-village-points-circle')) bpbdMapInstance.moveLayer('bpbd-village-points-circle');
                } catch (err) {
                    console.warn('Gagal memuat batas DAS Sambas:', err);
                    return;
                }
            } else {
                bpbdDasVisible = !bpbdDasVisible;
                const vis = bpbdDasVisible ? 'visible' : 'none';
                bpbdMapInstance.setLayoutProperty('bpbd-das-fill', 'visibility', vis);
                bpbdMapInstance.setLayoutProperty('bpbd-das-line', 'visibility', vis);
            }
            setBpbdBtnVisual('btn-bpbd-das', bpbdDasVisible, 'bg-[#0284C7]', 'border-[#0284C7]');
            updateBpbdAnalysisMenuLabel();
        };

        @php
            $bpbdPostsData = $posts->map(fn ($p) => [
                'name' => $p->name,
                'category' => $p->post_category ?: 'Posko Evakuasi',
                'is_official' => ! empty($p->source_note),
                'village' => $p->village?->name ?? '-',
                'district' => $p->village?->district?->name ?? '-',
                'occupancy' => (int) ($p->occupancy ?? 0),
                'capacity' => (int) ($p->capacity ?? 0),
                'status' => ucfirst((string) ($p->status ?? 'aktif')),
                'lat' => (float) $p->latitude,
                'lng' => (float) $p->longitude,
            ])->values();

            $bpbdReportsData = $verifiedReportMarkers->map(fn ($r) => [
                'code' => $r->report_code,
                'village' => $r->village?->name ?? '-',
                'district' => $r->village?->district?->name ?? '-',
                'water' => $r->waterLevelLabel(),
                'verified_at' => $r->verified_at?->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') ? $r->verified_at->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB' : '-',
                'lat' => (float) $r->latitude,
                'lng' => (float) $r->longitude,
            ])->values();
        @endphp

        // Marker Posko Evakuasi Aktif (#0284C7 - konsisten lintas role)
        const bpbdPosts = @json($bpbdPostsData);

        bpbdPosts.forEach(p => {
            if (!p.lat || !p.lng) return;
            const gmDirHref = window.jageGoogleMapsDirUrl(p.lat, p.lng);
            const gmPlaceHref = window.jageGoogleMapsPlaceUrl(p.lat, p.lng);
            const badgeOfficial = p.is_official
                ? `<span class="jage-pop-badge jage-pop-badge--official">Resmi Renkon BPBD</span>`
                : '';
            const occ = Number(p.occupancy || 0);
            const cap = Math.max(1, Number(p.capacity || 0));
            const pct = Math.min(100, Math.round((occ / cap) * 100));
            const m = new maplibregl.Marker({ color: '#0284C7' })
                .setLngLat([p.lng, p.lat])
                .setPopup(new maplibregl.Popup({ offset: 16 }).setHTML(`
                    <div class="jage-pop">
                        <div class="jage-pop-head">
                            ${badgeOfficial}
                            <p class="jage-pop-title">${escMapHtml(p.name)}</p>
                            <p class="jage-pop-sub">Desa ${escMapHtml(p.village)}, Kec. ${escMapHtml(p.district)} · ${escMapHtml(p.status)}</p>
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
            bpbdPoskoMarkers.push(m);
        });

        // Marker Laporan Banjir Terverifikasi (#9333EA - konsisten lintas role)
        const bpbdReports = @json($bpbdReportsData);

        bpbdReports.forEach(r => {
            if (!r.lat || !r.lng) return;
            const m = new maplibregl.Marker({ color: '#9333EA' })
                .setLngLat([r.lng, r.lat])
                .setPopup(new maplibregl.Popup({ offset: 16 }).setHTML(`
                    <div style="font-size:11.5px;line-height:1.45;">
                        <strong style="color:#162A45;">${escMapHtml(r.code)}</strong><br>
                        <span style="color:#9333EA;font-weight:700;">Banjir Terverifikasi · ${escMapHtml(r.water)}</span><br>
                        <span style="color:#475569;">Desa ${escMapHtml(r.village)}, Kec. ${escMapHtml(r.district)}</span><br>
                        <span style="color:#64748B;font-size:10px;">Waktu: ${escMapHtml(r.verified_at)}</span>
                    </div>
                `))
                .addTo(map);
            bpbdFloodMarkers.push(m);
        });

        @if(!empty($bwskHydrology['enabled']) && !empty($bwskHydrology['stations']))
            const bpbdPdaStations = @json($bwskHydrology['stations']);
            bpbdPdaStations.forEach(st => {
                if (st.latitude === null || st.longitude === null) return;
                const el = document.createElement('div');
                el.className = 'w-4 h-4 rounded-full bg-teal-600 border-2 border-white shadow-md cursor-pointer';
                el.title = `PDA ${st.name}`;
                const th = st.thresholds_cm || {};
                const thLine = (th.waspada || th.siaga || th.awas)
                    ? `Waspada ${th.waspada ?? '-'} · Siaga ${th.siaga ?? '-'} · Awas ${th.awas ?? '-'} cm`
                    : 'Ambang TMA belum tersedia';
                const pdaM = new maplibregl.Marker({ element: el })
                    .setLngLat([st.longitude, st.latitude])
                    .setPopup(new maplibregl.Popup({ offset: 14 }).setHTML(`
                        <div style="font-size:11.5px;line-height:1.45;color:#162A45;">
                            <span style="display:inline-block;margin-bottom:2px;padding:1px 6px;border-radius:6px;background:#0D9488;color:#fff;font-size:10px;font-weight:700;">Pos Duga Air BWSK I</span><br>
                            <strong>${escMapHtml(st.name)}</strong> (${escMapHtml(st.station_code)})<br>
                            <span style="color:#64748B;">${escMapHtml(st.river)} · Zona ${escMapHtml(st.das_zone)}</span>
                            <hr style="margin:4px 0;border-color:#F5F7FA;">
                            <div><strong>Periode:</strong> ${escMapHtml(st.observation_period || '-')}</div>
                            <div><strong>TMA Maks/Min:</strong> ${st.max_tma_cm ?? '-'} / ${st.min_tma_cm ?? '-'} cm</div>
                            <div><strong>Ambang:</strong> ${escMapHtml(thLine)}</div>
                        </div>
                    `))
                    .addTo(map);
                bpbdPdaMarkers.push(pdaM);
            });
        @endif

        bpbdGps.autoLocateSilent();
    });
</script>
@endpush
@endsection