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
<div class="flex flex-col gap-4 w-full min-w-0 max-w-full">

    <!-- 1. TOP HEADER BAR OPERATOR DESA -->
    <header class="bg-white border border-slate-200/90 rounded-2xl px-4 py-3 shadow-2xs flex items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
            <div class="w-9 h-9 rounded-xl bg-[#FFF3E8] text-[#EA580C] border border-[#FDBA74]/60 flex items-center justify-center shrink-0 shadow-xs">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                </svg>
            </div>
            <div class="min-w-0">
                <h1 class="text-sm md:text-base font-extrabold text-[#162A45] tracking-tight leading-tight truncate">
                    Dashboard Pantauan · Desa {{ $village->name }}
                </h1>
                <p class="text-[11px] text-slate-500 font-medium leading-snug mt-0.5 truncate">
                    Kec. {{ $village->district?->name ?? 'Sambas' }} · Pantauan peta spasial, verifikasi laporan warga, dan statistik 7 hari
                </p>
            </div>
        </div>

        <div class="hidden md:flex items-center gap-2 shrink-0">
            @include('components.profile-badge')
        </div>
    </header>

    <!-- 2. 4 KARTU KPI RINGKAS SEJAJAR (KLIKABLE LANGSUNG KE ANTREAN / POSKO) -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 w-full items-stretch">
        <a href="{{ route('desa.verifikasi', ['status' => 'menunggu_verifikasi']) }}"
           class="h-full bg-white border border-[#E5E9F0] hover:border-amber-400 rounded-2xl px-4 py-3.5 shadow-2xs transition-all flex items-center justify-between gap-2 group">
            <div class="min-w-0">
                <span class="text-[10px] uppercase font-bold text-[#5A6B82] tracking-wider block">Menunggu Verifikasi</span>
                <span class="text-2xl font-black text-amber-600 font-mono-num mt-0.5 block">{{ $counts['menunggu'] }}</span>
                <span class="text-[10.5px] text-[#5A6B82] font-medium block truncate">Perlu ditinjau segera</span>
            </div>
            <div class="w-9 h-9 rounded-xl bg-amber-50 border border-amber-200/80 text-amber-700 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
        </a>

        <a href="{{ route('desa.verifikasi', ['status' => 'sedang_ditinjau']) }}"
           class="h-full bg-white border border-[#E5E9F0] hover:border-[#F26513] rounded-2xl px-4 py-3.5 shadow-2xs transition-all flex items-center justify-between gap-2 group">
            <div class="min-w-0">
                <span class="text-[10px] uppercase font-bold text-[#5A6B82] tracking-wider block">Sedang Ditinjau</span>
                <span class="text-2xl font-black text-[#162A45] font-mono-num mt-0.5 block">{{ $counts['ditinjau'] }}</span>
                <span class="text-[10.5px] text-[#5A6B82] font-medium block truncate">Dalam cek lapangan</span>
            </div>
            <div class="w-9 h-9 rounded-xl bg-[#FFF3E8] border border-[#FDBA74]/60 text-[#EA580C] flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/>
                </svg>
            </div>
        </a>

        <a href="{{ route('desa.verifikasi', ['status' => 'terverifikasi']) }}"
           class="h-full bg-white border border-[#E5E9F0] hover:border-emerald-400 rounded-2xl px-4 py-3.5 shadow-2xs transition-all flex items-center justify-between gap-2 group">
            <div class="min-w-0">
                <span class="text-[10px] uppercase font-bold text-[#5A6B82] tracking-wider block">Terverifikasi Publik</span>
                <span class="text-2xl font-black text-emerald-700 font-mono-num mt-0.5 block">{{ $counts['terverifikasi'] }}</span>
                <span class="text-[10.5px] text-[#5A6B82] font-medium block truncate">Tayang di peta publik</span>
            </div>
            <div class="w-9 h-9 rounded-xl bg-emerald-50 border border-emerald-200/80 text-emerald-700 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
        </a>

        <a href="{{ route('desa.posko') }}"
           class="h-full bg-white border border-[#E5E9F0] hover:border-[#162A45]/40 rounded-2xl px-4 py-3.5 shadow-2xs transition-all flex items-center justify-between gap-2 group">
            <div class="min-w-0">
                <span class="text-[10px] uppercase font-bold text-[#5A6B82] tracking-wider block">Posko Evakuasi Aktif</span>
                <span class="text-2xl font-black text-[#162A45] font-mono-num mt-0.5 block">{{ $counts['posko_aktif'] }}</span>
                <span class="text-[10.5px] text-[#5A6B82] font-medium block truncate">
                    {{ $counts['posko_aktif'] > 0 ? 'Titik aman di desa ini' : (($counts['posko_kecamatan'] ?? 0) . ' posko aktif di Kec. ' . ($village->district?->name ?? 'sekitar')) }}
                </span>
            </div>
            <div class="w-9 h-9 rounded-xl bg-[#F8F9FB] border border-[#E5E9F0] text-[#162A45] flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                </svg>
            </div>
        </a>
    </div>

    <!-- 3. PETA PANTAUAN DESA (3/4 KIRI) + RAMALAN CUACA REAL-TIME DESA (1/4 KANAN) -->
    <section class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-stretch w-full">
        <!-- Kiri (3/4): Peta Spasial Pantauan Desa -->
        <div class="lg:col-span-8 xl:col-span-9 bg-white border border-slate-200/90 rounded-2xl p-4 md:p-5 shadow-2xs flex flex-col justify-between gap-3 w-full">
        <!-- Baris Judul Peta + Koordinat + Peta Publik -->
        <div class="flex flex-wrap items-center justify-between gap-2.5 pb-3 border-b border-slate-100">
            <div class="flex items-center gap-2.5 min-w-0">
                <span class="relative flex h-2.5 w-2.5 shrink-0">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[#F26513] opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-[#F26513]"></span>
                </span>
                <div class="min-w-0">
                    <h2 class="text-sm font-extrabold text-[#162A45] tracking-tight truncate">Peta Spasial Pantauan Desa {{ $village->name }}</h2>
                    <p class="text-[11px] text-slate-500 truncate">Kerawanan banjir, titik desa, laporan terverifikasi, posko evakuasi &amp; antrean desa</p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-1.5 shrink-0 text-[11px]">
                <span class="hidden xl:inline-flex items-center gap-1 px-2.5 py-1 rounded-xl bg-slate-50 text-slate-700 font-mono font-bold border border-slate-200">
                    {{ number_format((float)$village->latitude, 4) }}, {{ number_format((float)$village->longitude, 4) }}
                </span>
                <button type="button"
                        onclick="focusDesaTugas()"
                        title="Kembali fokus peta ke wilayah Desa {{ $village->name }}"
                        class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl bg-[#FFF3E8] hover:bg-[#FDBA74]/40 text-[#9A3412] font-bold transition-colors border border-[#FDBA74]/60 cursor-pointer">
                    <span>↺ Desa Tugas</span>
                </button>
                <button type="button"
                        onclick="desaGpsLocate()"
                        title="Deteksi &amp; tampilkan lokasi GPS live Anda"
                        class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl bg-[#162A45] hover:bg-[#1E3A5F] text-white font-bold transition-colors cursor-pointer">
                    <span>📍 Lokasi Saya</span>
                </button>
            </div>
        </div>

        <!-- Baris Kontrol Basemap, Layer & Analisis (Rapi Tanpa Bertumpuk) -->
        <div class="flex items-center gap-1.5 flex-wrap text-[11px]">
            <div class="inline-flex rounded-xl border border-slate-200 bg-slate-50 p-0.5 font-bold">
                <button type="button" data-desa-basemap="osm" onclick="setDesaBasemap('osm')"
                        class="desa-basemap-btn px-2.5 py-1 rounded-lg bg-[#162A45] text-white cursor-pointer transition-colors">
                    Default
                </button>
                <button type="button" data-desa-basemap="satelit" onclick="setDesaBasemap('satelit')"
                        class="desa-basemap-btn px-2.5 py-1 rounded-lg text-[#162A45] hover:bg-slate-200/70 cursor-pointer transition-colors">
                    Satelit
                </button>
            </div>

            <span class="hidden md:inline-block w-px h-5 bg-slate-200 mx-0.5"></span>

            <div class="relative inline-block">
                <button type="button"
                        id="btn-desa-analysis-menu"
                        data-jage-dropdown-trigger
                        aria-expanded="false"
                        onclick="jageToggleDropdown('desa-analysis-menu', this)"
                        class="px-2.5 py-1.5 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-200/70 text-[#162A45] font-bold transition-colors cursor-pointer inline-flex items-center gap-1">
                    <span id="desa-analysis-label">Layer Analisis</span>
                    <span>▾</span>
                </button>
                <div id="desa-analysis-menu"
                     data-jage-dropdown-menu
                     class="hidden absolute left-0 mt-1.5 w-60 rounded-2xl bg-white border border-slate-200 shadow-xl p-2.5 z-30 space-y-2">
                    <div class="space-y-1">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400 px-1">Overlay Tematik</p>
                        <div class="grid grid-cols-1 gap-1">
                            <button type="button" data-desa-thematic="raster" onclick="setDesaThematicLayer('raster')"
                                    class="desa-thematic-btn w-full text-left px-2.5 py-1.5 rounded-lg text-[#162A45] hover:bg-slate-200/70 cursor-pointer transition-colors">
                                Raster ML
                            </button>
                            <button type="button" data-desa-thematic="krb" onclick="setDesaThematicLayer('krb')"
                                    class="desa-thematic-btn w-full text-left px-2.5 py-1.5 rounded-lg text-[#162A45] hover:bg-slate-200/70 cursor-pointer transition-colors">
                                KRB BPBD
                            </button>
                            <button type="button" data-desa-thematic="history" onclick="setDesaThematicLayer('history')"
                                    title="Riwayat Banjir 2017–Sekarang (Arsip BPBD 2017–2025 + Kejadian Terverifikasi JageSambas)"
                                    class="desa-thematic-btn w-full text-left px-2.5 py-1.5 rounded-lg text-[#162A45] hover:bg-slate-200/70 cursor-pointer transition-colors">
                                Riwayat Banjir
                            </button>
                        </div>
                    </div>
                    <div class="border-t border-slate-200 pt-2 space-y-1">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400 px-1">Layer Pendukung</p>
                        <div class="flex flex-wrap gap-1.5 pt-0.5">
                            <button type="button" id="btn-desa-river" onclick="toggleDesaRiver()"
                                    class="px-2.5 py-1 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-200/70 text-[#162A45] font-bold transition-colors cursor-pointer">
                                Sungai
                            </button>
                            <button type="button" id="btn-desa-das" onclick="toggleDesaDas()"
                                    class="px-2.5 py-1 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-200/70 text-[#162A45] font-bold transition-colors cursor-pointer">
                                Layer DAS
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <button type="button" id="btn-desa-villages" onclick="toggleDesaVillages()"
                    class="px-2.5 py-1.5 rounded-xl border border-[#162A45]/30 bg-[#162A45] hover:bg-[#F26513] text-white font-bold transition-colors cursor-pointer">
                Desa Banjir
            </button>
            <button type="button" id="btn-desa-floods" onclick="toggleDesaFloods()"
                    class="px-2.5 py-1.5 rounded-xl border border-purple-700/30 bg-purple-600 hover:bg-purple-700 text-white font-bold transition-colors cursor-pointer">
                Banjir
            </button>
            <button type="button" id="btn-desa-posko" onclick="toggleDesaPosko()"
                    class="px-2.5 py-1.5 rounded-xl border border-sky-700/30 bg-sky-600 hover:bg-sky-700 text-white font-bold transition-colors cursor-pointer">
                Posko
            </button>
        </div>

        <!-- Kontainer Peta Responsif (3/4 Lebar Desktop) -->
        <div class="relative w-full h-[46dvh] min-h-[320px] md:h-[400px] lg:flex-1 lg:min-h-[380px] rounded-2xl overflow-hidden border border-slate-200/90 shadow-inner bg-slate-50">
            <div id="desa-map" class="w-full h-full"></div>
            <!-- Tombol GPS Lokasi Saya (Real-Time) -->
            <div class="absolute top-3 right-3 z-10 flex flex-col items-end pointer-events-auto">
                <button type="button"
                        id="btn-desa-gps-locate"
                        onclick="desaGpsLocate()"
                        class="w-10 h-10 bg-white hover:bg-[#FDBA74]/20 text-[#162A45] border border-[#E2E8F0] rounded-xl shadow-md flex items-center justify-center transition-all duration-200 hover:scale-105 active:scale-95 cursor-pointer group outline-none"
                        title="Deteksi Lokasi Saya (GPS Real-Time)">
                    <svg class="w-5 h-5 text-[#F26513] group-hover:text-[#162A45] transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-2.21 0-4 1.79-4 4s1.79 4 4 4 4-1.79 4-4-1.79-4-4-4zm8.94 3A8.994 8.994 0 0013 3.06V1h-2v2.06A8.994 8.994 0 003.06 11H1v2h2.06A8.994 8.994 0 0011 20.94V23h2v-2.06A8.994 8.994 0 0020.94 13H23v-2h-2.06zM12 19c-3.87 0-7-3.13-7-7s3.13-7 7-7 7 3.13 7 7-3.13 7-7 7z"/>
                    </svg>
                </button>
            </div>
            <!-- Banner Status GPS Real-Time Operator -->
            <div id="desa-gps-banner" class="hidden absolute top-3 left-3 right-16 max-w-md bg-white/95 backdrop-blur-md border border-[#F26513]/50 rounded-2xl px-3 py-2 shadow-md z-10 text-[11px] text-[#162A45] flex flex-wrap items-center gap-1.5">
                <span id="desa-gps-banner-text" class="flex-1 min-w-[140px] leading-snug font-semibold"></span>
                <button type="button" id="btn-desa-gps-watch" onclick="desaGpsToggleWatch()"
                        title="Ikuti pergerakan posisi GPS secara otomatis saat bergerak di lapangan"
                        class="px-2 py-1 rounded-lg bg-sky-100 text-sky-800 text-[10px] font-bold shrink-0 cursor-pointer transition-colors inline-flex items-center gap-1">
                    <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.111 16.404a5.5 5.5 0 017.778 0M12 20h.01m-7.08-7.071c3.904-3.905 10.236-3.905 14.141 0M1.394 9.393c5.857-5.857 15.355-5.857 21.213 0"/>
                    </svg>
                    <span data-gps-watch-label>Ikuti Posisi</span>
                </button>
                <button type="button" onclick="desaGpsStopAndHide()" class="text-slate-400 hover:text-slate-700 font-bold cursor-pointer">✕</button>
            </div>
        </div>

        <!-- Legenda Multi-Layer -->
        <div class="bg-slate-50/90 border border-slate-200/80 rounded-xl px-3.5 py-2.5 space-y-2 text-[11px] font-semibold text-[#162A45]">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-1.5 border-b border-slate-200/70">
                <span class="inline-flex items-center gap-2 text-xs font-bold text-[#162A45]">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#F26513] shrink-0"></span>
                    <span>Fokus Wilayah: Desa {{ $village->name }} (Kec. {{ $village->district?->name ?? 'Sambas' }})</span>
                </span>
                <span id="desa-legend-note" class="text-[10px] font-normal text-slate-500">
                    Banjir terverifikasi &amp; antrean difokuskan khusus wilayah Desa {{ $village->name }}.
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
                    <span class="w-2.5 h-2.5 rounded-full bg-purple-600 ring-2 ring-purple-300"></span>
                    Banjir Terverifikasi (<span id="desa-legend-flood-count">0</span>)
                </span>
                <span class="flex items-center gap-1.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-amber-500 border border-white shadow-2xs"></span>
                    Antrean Verifikasi Desa
                </span>
                <span class="flex items-center gap-1.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-sky-600"></span>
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

        <!-- Kanan (1/4): Panel Ramalan Cuaca Real-Time BMKG + Profil Kerawanan Desa -->
        @php
            $lw = $village->latestWeather;
            $isLiveWeather = ! empty($realtimeForecast['is_live']);
            $isWeatherStale = ! $isLiveWeather && ! empty($weatherMeta['is_stale']);
            $forecastWib = $weatherMeta['forecast_time_wib'] ?? null;
            $fetchedWib = $weatherMeta['fetched_at_wib'] ?? null;
            $nowcastStatus = $kalbarNowcast['status'] ?? 'kondusif';
            $displayWeatherText = \App\Services\BmkgWeatherService::friendlyConditionLabel($lw->weather_condition ?? null);
            $tempC = $lw && $lw->temperature_c !== null ? round((float) $lw->temperature_c) : null;
            $humPct = $lw && $lw->humidity_pct !== null ? (int) $lw->humidity_pct : null;
            $todaySlots = $realtimeForecast['today_slots'] ?? [];
            $desaRiskLevel = strtolower((string) ($village->susceptibility_level ?? 'rendah'));
            $desaRiskBadge = match ($desaRiskLevel) {
                'tinggi' => 'bg-red-50 text-red-700 border-red-200',
                'sedang' => 'bg-amber-50 text-amber-800 border-amber-200',
                default => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            };
            $desaHist = $village->combinedFloodHistory();
            $desaHistCount = (int) ($desaHist['count'] ?? 0);
            $desaHistYears = is_array($desaHist['years'] ?? null) ? $desaHist['years'] : [];
            $desaOfficialStatus = strtolower((string) ($village->official_alert_status ?? 'normal'));
            $desaOfficialBadge = match ($desaOfficialStatus) {
                'awas' => 'bg-red-50 text-red-700 border-red-200',
                'siaga' => 'bg-orange-50 text-orange-700 border-orange-200',
                'waspada' => 'bg-amber-50 text-amber-800 border-amber-200',
                default => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            };
        @endphp
        <aside class="lg:col-span-4 xl:col-span-3 flex flex-col gap-3">
            <!-- Kartu Cuaca Real-Time & Profil Risiko Desa (BMKG) -->
            <div class="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-2xs flex-1 flex flex-col justify-between gap-2.5">
                <div class="space-y-2.5">
                    <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-slate-100">
                        <div class="flex items-center gap-1.5 min-w-0">
                            <span class="w-2 h-2 rounded-full bg-[#F26513] shrink-0"></span>
                            <h2 class="text-xs font-extrabold text-[#162A45] truncate">Ramalan Cuaca Real-Time</h2>
                        </div>
                        @if($isLiveWeather)
                            <span class="inline-flex items-center gap-1 text-[10px] font-extrabold px-2 py-0.5 rounded-full border bg-emerald-50 text-emerald-700 border-emerald-200 shrink-0">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                <span>Live BMKG</span>
                            </span>
                        @else
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full border shrink-0 {{ $isWeatherStale ? 'bg-amber-50 text-amber-800 border-amber-200' : 'bg-slate-50 text-slate-700 border-slate-200' }}">
                                {{ $isWeatherStale ? 'Arsip Lokal' : 'BMKG' }}
                            </span>
                        @endif
                    </div>

                    <div class="rounded-xl bg-slate-50/90 border border-slate-200/80 p-3 space-y-1.5">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <span class="text-[10px] font-semibold text-slate-500 block truncate">Desa {{ $village->name }}</span>
                                <p class="text-sm font-extrabold text-[#162A45] mt-0.5 leading-snug">
                                    @if($lw)
                                        {{ $displayWeatherText }}
                                    @else
                                        Data cuaca belum tersedia
                                    @endif
                                </p>
                            </div>
                            @if($tempC !== null)
                                <span class="text-xl font-black text-[#162A45] leading-none shrink-0">{{ $tempC }}°C</span>
                            @endif
                        </div>
                        @if($lw)
                            <div class="flex flex-wrap items-center gap-x-3 gap-y-0.5 text-[10.5px] font-semibold text-slate-600">
                                <span>Hujan: <strong class="text-[#162A45]">{{ number_format((float) $lw->rainfall_mm, 1) }} mm</strong></span>
                                @if($humPct !== null)
                                    <span>Kelembapan: <strong class="text-[#162A45]">{{ $humPct }}%</strong></span>
                                @endif
                            </div>
                        @endif
                        @if($fetchedWib || $forecastWib)
                            <p class="text-[10px] text-slate-400">
                                {{ $fetchedWib ? 'Diperbarui ' . $fetchedWib : 'Slot ' . $forecastWib }}
                            </p>
                        @endif
                    </div>

                    @if(!empty($todaySlots))
                        <div class="space-y-1.5">
                            <span class="text-[10px] font-bold text-slate-500 block px-0.5">Prakiraan Hari Ini (Per 3 Jam)</span>
                            <div class="grid grid-cols-2 gap-1.5">
                                @foreach($todaySlots as $slot)
                                    <div class="rounded-xl px-2 py-1.5 border text-center {{ !empty($slot['is_current']) ? 'bg-[#F26513]/10 border-[#F26513]/40' : 'bg-slate-50/80 border-slate-200/70' }}">
                                        <span class="block text-[10.5px] font-extrabold {{ !empty($slot['is_current']) ? 'text-[#1D3557]' : 'text-[#162A45]' }}">
                                            {{ $slot['time_wib'] }}
                                        </span>
                                        <span class="block text-[10px] font-semibold text-slate-700 truncate mt-0.5" title="{{ $slot['friendly_condition'] }}">
                                            {{ $slot['friendly_condition'] }}
                                        </span>
                                        <span class="block text-[9.5px] text-slate-500 font-medium">
                                            {{ $slot['temperature_c'] !== null ? round((float) $slot['temperature_c']) . '°' : '-' }} · {{ number_format((float) $slot['rainfall_mm'], 1) }}mm
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if($village->is_coastal && !empty($coastalTide))
                        @php
                            $tideBadgeCls = match($coastalTide['status_code'] ?? 'normal') {
                                'tinggi' => 'bg-red-50 text-red-700 border-red-200',
                                'menengah' => 'bg-sky-50 text-sky-700 border-sky-200',
                                default => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                            };
                        @endphp
                        <div class="rounded-xl bg-slate-50/90 border border-slate-200/80 p-2.5 space-y-1">
                            <div class="flex items-center justify-between gap-1.5 text-[10px]">
                                <span class="font-bold text-[#162A45] truncate">Pasang Surut · Ina-Tide BIG ({{ $coastalTide['station_code'] }})</span>
                                <span class="px-1.5 py-0.5 rounded-full text-[9px] font-extrabold border shrink-0 {{ $tideBadgeCls }}">
                                    {{ $coastalTide['status_label'] }}
                                </span>
                            </div>
                            <p class="text-[10.5px] text-slate-600">
                                Air: <strong class="text-[#162A45]">{{ number_format((float) $coastalTide['current_height_m'], 2, ',', '.') }} m</strong>
                                @if(!empty($coastalTide['peak_high']['time_wib']))
                                    · Puncak {{ $coastalTide['peak_high']['time_wib'] }}
                                @endif
                            </p>
                        </div>
                    @elseif($village->is_coastal)
                        <p class="text-[10.5px] text-slate-500 px-0.5 leading-snug">
                            Wilayah pesisir — pantau pasang surut laut saat hujan lebat.
                        </p>
                    @endif

                    <!-- Ringkasan Kerawanan Spasial Desa Tugas -->
                    <div class="rounded-xl bg-slate-50/90 border border-slate-200/80 p-2.5 space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[10.5px] font-bold text-slate-600">Kerawanan Spasial (ML)</span>
                            <span class="px-2 py-0.5 rounded-full text-[9.5px] font-extrabold border uppercase {{ $desaRiskBadge }}">
                                {{ $village->susceptibility_level ?? 'Rendah' }}
                            </span>
                        </div>
                        <div class="grid grid-cols-2 gap-1.5 text-[10px]">
                            <div>
                                <span class="text-slate-400 block">Skor ML · Zona Merah</span>
                                <span class="font-extrabold text-[#162A45]">
                                    {{ $village->susceptibility_score !== null ? number_format((float) $village->susceptibility_score, 3) : '-' }}
                                    ({{ $village->high_risk_area_pct !== null ? number_format((float) $village->high_risk_area_pct, 1) . '%' : '-' }})
                                </span>
                            </div>
                            <div>
                                <span class="text-slate-400 block">Elevasi · Sungai</span>
                                <span class="font-extrabold text-[#162A45]">
                                    {{ $village->elevasi_m !== null ? number_format((float) $village->elevasi_m, 1) . ' m' : '-' }}
                                    · {{ $village->jarak_sungai_m !== null ? number_format((float) $village->jarak_sungai_m, 0) . ' m' : '-' }}
                                </span>
                            </div>
                        </div>
                        @if($village->krb_bahaya_kelas)
                            <p class="text-[9.5px] text-slate-500 pt-1 border-t border-slate-200/70">
                                KRB BPBD: <strong class="text-[#162A45] uppercase">Bahaya {{ $village->krb_bahaya_kelas }} · Risiko {{ $village->krb_risiko_kelas ?? '-' }}</strong>
                            </p>
                        @endif
                    </div>

                    <!-- Riwayat Banjir & Status Resmi BPBD Desa -->
                    <div class="rounded-xl bg-slate-50/90 border border-slate-200/80 p-2.5 space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[10.5px] font-bold text-slate-600">Status Resmi BPBD</span>
                            <span class="px-2 py-0.5 rounded-full text-[9.5px] font-extrabold border uppercase {{ $desaOfficialBadge }}">
                                {{ $village->official_alert_status ?? 'NORMAL' }}
                            </span>
                        </div>
                        <div class="pt-1 border-t border-slate-200/70 space-y-0.5">
                            <div class="flex items-center justify-between gap-1.5 text-[10px]">
                                <span class="font-bold text-slate-600">Riwayat Banjir (2017–Kini)</span>
                                <span class="font-extrabold text-[#162A45]">
                                    {{ $desaHistCount > 0 ? $desaHistCount . ' Tahun' : 'Belum tercatat' }}
                                </span>
                            </div>
                            @if($desaHistCount > 0)
                                <p class="text-[9.5px] text-slate-500 leading-snug">
                                    Tahun terdampak: <strong class="text-[#162A45]">{{ implode(', ', $desaHistYears) }}</strong>
                                </p>
                            @endif
                            @if(!empty($villageDepthProfile['max_depth_cm']))
                                <p class="text-[9.5px] text-[#162A45] leading-snug">
                                    Genangan BPBD 2024–2025: <strong>{{ $villageDepthProfile['depth_label'] }}</strong> (maks {{ $villageDepthProfile['peak_houses_flooded'] }} rumah)
                                </p>
                            @endif
                            @php
                                $desaEv26 = $villageExposureProfile['event_2026'] ?? null;
                                $desaPot = $villageExposureProfile['potential'] ?? null;
                                $hasDesaPot = $desaPot && (((int) ($desaPot['kk'] ?? 0)) > 0 || ((int) ($desaPot['houses'] ?? 0)) > 0 || ((int) ($desaPot['schools'] ?? 0)) > 0 || ((int) ($desaPot['worship_places'] ?? 0)) > 0);
                            @endphp
                            @if(!empty($desaEv26))
                                <p class="text-[9.5px] text-[#9A3412] leading-snug">
                                    BPBD Nov 2026 ({{ $desaEv26['event_date_label'] }}): <strong>{{ number_format((int) $desaEv26['kk_affected'], 0, ',', '.') }} KK</strong> · <strong>{{ number_format((int) $desaEv26['houses_flooded'], 0, ',', '.') }} rumah</strong>
                                </p>
                            @endif
                            @if($hasDesaPot)
                                <p class="text-[9.5px] text-[#162A45] leading-snug">
                                    Potensi BPBD: <strong>{{ number_format((int) $desaPot['kk'], 0, ',', '.') }} KK</strong> · <strong>{{ number_format((int) $desaPot['houses'], 0, ',', '.') }} rumah</strong>@if(((int) ($desaPot['schools'] ?? 0)) > 0 || ((int) ($desaPot['worship_places'] ?? 0)) > 0) ({{ $desaPot['schools'] }} sekolah, {{ $desaPot['worship_places'] }} ibadah)@endif
                                </p>
                            @endif
                        </div>
                    </div>

                    @if(!empty($lstmForecast['horizons']))
                        @php
                            $lfDesaCode = strtolower((string) ($lstmForecast['overall_status_code'] ?? 'normal'));
                            $lfDesaBadge = match($lfDesaCode) {
                                'awas' => 'bg-red-50 text-red-700 border-red-200',
                                'siaga' => 'bg-orange-50 text-orange-700 border-orange-200',
                                'waspada' => 'bg-amber-50 text-amber-800 border-amber-200',
                                default => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                            };
                        @endphp
                        <div class="rounded-xl bg-slate-50/90 border border-slate-200/80 p-2.5 space-y-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[10.5px] font-bold text-slate-600 truncate">Banjir Kiriman 3 Hari (LSTM)</span>
                                <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold border uppercase shrink-0 {{ $lfDesaBadge }}">
                                    {{ strtoupper($lfDesaCode) }} ({{ number_format((float) ($lstmForecast['overall_risk_pct'] ?? 0), 0) }}%)
                                </span>
                            </div>
                            <div class="grid grid-cols-3 gap-1 text-center text-[9.5px]">
                                @foreach($lstmForecast['horizons'] as $hz)
                                    <div class="rounded-lg bg-white border border-slate-200/80 px-1 py-1">
                                        <span class="font-extrabold text-[#162A45] block">{{ $hz['horizon_label'] }}</span>
                                        <span class="font-bold uppercase text-slate-600">{{ $hz['status_code'] }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                <!-- Peringatan Dini & Citra Satelit BMKG (Langsung Terlihat) -->
                <div class="pt-2.5 border-t border-slate-100 space-y-2">
                    <div class="flex items-center justify-between gap-2 text-[10.5px]">
                        <span class="text-slate-500 font-bold">Peringatan Dini Kalbar</span>
                        <span class="px-2 py-0.5 rounded-full text-[9.5px] font-extrabold border shrink-0 {{ $nowcastStatus === 'peringatan' ? 'bg-red-50 text-red-700 border-red-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200' }}">
                            {{ $nowcastStatus === 'peringatan' ? 'Peringatan Dini' : ($nowcastStatus === 'offline' ? 'Rujuk BMKG' : 'Kondusif') }}
                        </span>
                    </div>
                    <div class="grid grid-cols-2 gap-2 text-[10.5px]">
                        <a href="https://stamet-singkawang.bmkg.go.id/#prakiraan-cuaca"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="w-full min-h-[40px] px-2.5 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-bold shadow-xs hover:shadow-md hover:-translate-y-[1px] active:translate-y-0 transition-all inline-flex items-center justify-center gap-1 text-center leading-tight">
                            <span>Stamet BMKG</span>
                            <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                            </svg>
                        </a>
                        <button type="button"
                                onclick="openDesaHimawariModal()"
                                class="w-full min-h-[40px] px-2.5 py-2 rounded-xl bg-[#162A45] hover:bg-[#F26513] text-white font-bold shadow-xs hover:shadow-md hover:-translate-y-[1px] active:translate-y-0 transition-all cursor-pointer inline-flex items-center justify-center gap-1 text-center leading-tight">
                            <span>Satelit Himawari</span>
                        </button>
                    </div>
                </div>
            </div>
        </aside>
    </section>

    <!-- 4. LAPORAN WARGA TERBARU (LANGSUNG DI BAWAH PETA UNTUK TINDAK CEPAT) -->
    <section class="bg-white border border-slate-200/90 rounded-2xl shadow-2xs w-full min-w-0 overflow-hidden">
        <div class="px-4 md:px-5 py-3.5 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-sm md:text-base font-extrabold text-[#162A45]">Laporan Warga Terbaru · Desa {{ $village->name }}</h2>
                <p class="text-[11px] text-slate-500">Laporan terbaru khusus wilayah Desa {{ $village->name }} yang menunggu atau sudah ditangani</p>
            </div>
            <a href="{{ route('desa.verifikasi') }}"
               class="px-3.5 py-2 rounded-xl bg-[#162A45] hover:bg-[#1E3A5F] text-white text-xs font-bold transition-colors shadow-2xs inline-flex items-center gap-1.5 shrink-0">
                <span>Buka Antrean Verifikasi</span>
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                </svg>
            </a>
        </div>

        <!-- Stacked Card di Mobile (<768px) -->
        <div class="md:hidden divide-y divide-slate-100">
            @forelse($recentReports as $report)
                @php
                    $dashPhotoItemsMobile = $report->photoItems('Foto Laporan ' . $report->report_code);
                    $dashPhotoCountMobile = count($dashPhotoItemsMobile);
                @endphp
                <div class="p-4 space-y-2.5">
                    <div class="flex items-start justify-between gap-2.5">
                        <div class="flex items-center gap-2.5 min-w-0">
                            @if($dashPhotoCountMobile > 0)
                                <button type="button"
                                        onclick="openPhotoLightbox({{ json_encode($dashPhotoItemsMobile) }}, 0)"
                                        title="Lihat & Unduh Foto ({{ $dashPhotoCountMobile }})"
                                        class="relative w-11 h-11 rounded-xl overflow-hidden border border-slate-200 bg-slate-100 shrink-0 cursor-pointer">
                                    <img src="{{ $dashPhotoItemsMobile[0]['url'] }}" alt="Foto {{ $report->report_code }}" class="w-full h-full object-cover">
                                    @if($dashPhotoCountMobile > 1)
                                        <span class="absolute bottom-0.5 right-0.5 px-1 py-0.5 rounded bg-[#162A45]/90 text-white text-[8.5px] font-bold leading-none">
                                            +{{ $dashPhotoCountMobile - 1 }}
                                        </span>
                                    @endif
                                </button>
                            @else
                                <div class="w-11 h-11 rounded-xl border border-slate-200/80 bg-slate-50 text-slate-300 flex items-center justify-center shrink-0" title="Tanpa foto">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                                        <circle cx="12" cy="13" r="3"/>
                                    </svg>
                                </div>
                            @endif
                            <div class="min-w-0">
                                <span class="font-mono font-extrabold text-xs text-[#162A45] block">{{ $report->report_code }}</span>
                                <p class="text-[11px] font-semibold text-slate-700 truncate">{{ $report->waterLevelLabel() }}</p>
                            </div>
                        </div>
                        <div class="shrink-0">
                            @if($report->status === 'terverifikasi')
                                <span class="px-2.5 py-1 rounded-full text-[10.5px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Terverifikasi</span>
                            @elseif($report->status === 'sedang_ditinjau')
                                <span class="px-2.5 py-1 rounded-full text-[10.5px] font-bold bg-sky-50 text-sky-700 border border-sky-200">Ditinjau</span>
                            @elseif($report->status === 'memerlukan_perbaikan')
                                <span class="px-2.5 py-1 rounded-full text-[10.5px] font-bold bg-orange-50 text-orange-700 border border-orange-200">Perlu Perbaikan</span>
                            @elseif($report->status === 'selesai')
                                <span class="px-2.5 py-1 rounded-full text-[10.5px] font-bold bg-slate-100 text-slate-700 border border-slate-200">Selesai</span>
                            @elseif($report->status === 'ditolak')
                                <span class="px-2.5 py-1 rounded-full text-[10.5px] font-bold bg-rose-50 text-rose-700 border border-rose-200">Ditolak</span>
                            @else
                                <span class="px-2.5 py-1 rounded-full text-[10.5px] font-bold bg-amber-50 text-amber-700 border border-amber-200">Menunggu</span>
                            @endif
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-2 text-xs">
                        <div class="flex items-center gap-2 min-w-0">
                            @include('components.user-avatar', [
                                'userId' => $report->user_id,
                                'name' => $report->reporter?->name ?? 'Warga',
                                'sizeClass' => 'w-6 h-6 rounded-lg text-[9px] shrink-0',
                                'bgClass' => 'bg-[#FFF3E8] text-[#EA580C] border border-[#FDBA74]/70',
                            ])
                            <span class="font-bold text-slate-800 truncate">{{ $report->reporter?->name ?? 'Warga' }}</span>
                        </div>
                        <span class="text-[10.5px] text-slate-400 shrink-0">{{ $report->created_at->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB</span>
                    </div>

                    <p class="text-xs text-slate-600 line-clamp-2 leading-relaxed">{{ $report->description }}</p>

                    <div class="flex items-center justify-between gap-2 pt-1">
                        @if($dashPhotoCountMobile > 0)
                            <div class="flex items-center gap-2 text-[11px] font-bold">
                                <button type="button"
                                        onclick="openPhotoLightbox({{ json_encode($dashPhotoItemsMobile) }}, 0)"
                                        class="text-[#1D3557] hover:underline cursor-pointer">
                                    {{ $dashPhotoCountMobile > 1 ? "Lihat ({$dashPhotoCountMobile})" : 'Lihat Foto' }}
                                </button>
                                <span class="text-slate-300">·</span>
                                <a href="{{ $dashPhotoItemsMobile[0]['download_url'] }}" download class="text-slate-600 hover:text-[#162A45] hover:underline">
                                    Unduh
                                </a>
                            </div>
                        @else
                            <span></span>
                        @endif
                        <a href="{{ route('desa.verifikasi', ['report_id' => $report->id]) }}"
                           class="inline-flex items-center gap-1 px-3.5 py-2 rounded-xl bg-[#162A45] hover:bg-[#1E3A5F] text-white text-xs font-bold transition-colors shadow-2xs">
                            <span>Proses Verifikasi</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                            </svg>
                        </a>
                    </div>
                </div>
            @empty
                <div class="py-8 px-4 text-center text-slate-400 text-xs">
                    Belum ada laporan masuk dari warga untuk Desa {{ $village->name }}.
                </div>
            @endforelse
        </div>

        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50/70">
                    <tr class="text-slate-500 font-bold border-b border-slate-100">
                        <th class="py-2.5 pl-4 md:pl-5 pr-3">Kode &amp; Foto</th>
                        <th class="py-2.5 px-3">Pelapor &amp; Waktu</th>
                        <th class="py-2.5 px-3">Ketinggian Air</th>
                        <th class="py-2.5 px-3">Deskripsi Singkat</th>
                        <th class="py-2.5 px-3">Status</th>
                        <th class="py-2.5 pl-3 pr-4 md:pr-5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($recentReports as $report)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="py-3 pl-4 md:pl-5 pr-3 whitespace-nowrap">
                                @php
                                    $dashPhotoItems = $report->photoItems('Foto Laporan ' . $report->report_code);
                                    $dashPhotoCount = count($dashPhotoItems);
                                @endphp
                                <div class="flex items-center gap-2.5">
                                    @if($dashPhotoCount > 0)
                                        <button type="button"
                                                onclick="openPhotoLightbox({{ json_encode($dashPhotoItems) }}, 0)"
                                                title="Lihat & Unduh Foto ({{ $dashPhotoCount }})"
                                                class="relative w-10 h-10 rounded-lg overflow-hidden border border-slate-200 bg-slate-100 shrink-0 hover:ring-2 hover:ring-[#F26513] transition cursor-pointer">
                                            <img src="{{ $dashPhotoItems[0]['url'] }}" alt="Foto {{ $report->report_code }}" class="w-full h-full object-cover">
                                            @if($dashPhotoCount > 1)
                                                <span class="absolute bottom-0.5 right-0.5 px-1 py-0.5 rounded bg-[#162A45]/90 text-white text-[8.5px] font-bold leading-none">
                                                    +{{ $dashPhotoCount - 1 }}
                                                </span>
                                            @endif
                                        </button>
                                    @else
                                        <div class="w-10 h-10 rounded-lg border border-slate-200/80 bg-slate-50 text-slate-300 flex items-center justify-center shrink-0" title="Tanpa foto">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                                                <circle cx="12" cy="13" r="3"/>
                                            </svg>
                                        </div>
                                    @endif
                                    <div>
                                        <span class="font-mono font-extrabold text-[#162A45] block">{{ $report->report_code }}</span>
                                        @if($dashPhotoCount > 0)
                                            <div class="flex items-center gap-2 mt-0.5 text-[10px] font-bold">
                                                <button type="button"
                                                        onclick="openPhotoLightbox({{ json_encode($dashPhotoItems) }}, 0)"
                                                        class="text-[#1D3557] hover:underline cursor-pointer">
                                                    {{ $dashPhotoCount > 1 ? "Lihat ({$dashPhotoCount})" : 'Lihat' }}
                                                </button>
                                                <span class="text-slate-300">·</span>
                                                <a href="{{ $dashPhotoItems[0]['download_url'] }}" download class="text-slate-600 hover:text-[#162A45] hover:underline">
                                                    Unduh
                                                </a>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="py-3 px-3 whitespace-nowrap">
                                <div class="flex items-center gap-2">
                                    @include('components.user-avatar', [
                                        'userId' => $report->user_id,
                                        'name' => $report->reporter?->name ?? 'Warga',
                                        'sizeClass' => 'w-7 h-7 rounded-lg text-[10px]',
                                        'bgClass' => 'bg-[#FFF3E8] text-[#EA580C] border border-[#FDBA74]/70',
                                    ])
                                    <div>
                                        <p class="font-bold text-slate-800 leading-tight">{{ $report->reporter?->name ?? 'Warga' }}</p>
                                        <p class="text-[11px] text-slate-400">{{ $report->created_at->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB</p>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3 px-3 font-semibold text-slate-800 whitespace-nowrap">
                                {{ $report->waterLevelLabel() }}
                            </td>
                            <td class="py-3 px-3 text-slate-600 max-w-xs truncate">
                                {{ $report->description }}
                            </td>
                            <td class="py-3 px-3 whitespace-nowrap">
                                @if($report->status === 'terverifikasi')
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Terverifikasi</span>
                                @elseif($report->status === 'sedang_ditinjau')
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-sky-50 text-sky-700 border border-sky-200">Ditinjau</span>
                                @elseif($report->status === 'memerlukan_perbaikan')
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-orange-50 text-orange-700 border border-orange-200">Perlu Perbaikan</span>
                                @elseif($report->status === 'selesai')
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-slate-100 text-slate-700 border border-slate-200">Selesai</span>
                                @elseif($report->status === 'ditolak')
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200">Ditolak</span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200">Menunggu</span>
                                @endif
                            </td>
                            <td class="py-3 pl-3 pr-4 md:pr-5 text-right whitespace-nowrap">
                                <a href="{{ route('desa.verifikasi', ['report_id' => $report->id]) }}"
                                   class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-[#162A45] hover:bg-[#1E3A5F] text-white text-[11px] font-bold transition-colors shadow-2xs">
                                    <span>Proses Verifikasi</span>
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                                    </svg>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-slate-400 text-xs">
                                Belum ada laporan masuk dari warga untuk Desa {{ $village->name }}.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <!-- 4B. KESIAPSIAGAAN AKSES JALAN & PROFIL KELOMPOK RENTAN DESA (AGREGAT NON-PII) -->
    @php
        $desaRoadStatus = (string) ($village->road_access_status ?: \App\Models\Village::ROAD_ACCESS_LANCAR);
        $desaRoadBadge = match ($desaRoadStatus) {
            'wajib_perahu' => 'bg-red-50 text-red-700 border-red-200',
            'terbatas' => 'bg-amber-50 text-amber-800 border-amber-200',
            default => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        };
        $desaVulnTotal = $village->totalVulnerableCount();
        $desaHouses = (int) ($village->affected_houses_count ?? 0);
        $desaKk = (int) ($village->affected_kk_count ?? 0);
        $desaPeople = (int) ($village->affected_people_count ?? 0);
        $desaEvacuees = (int) ($activeImpact?->evacuees_count ?? 0);
        $desaImpactDate = $activeImpact?->impact_date?->format('Y-m-d') ?? now('Asia/Jakarta')->toDateString();
        $desaImpactStatus = (string) ($activeImpact?->status ?? \App\Models\VillageFloodImpact::STATUS_AKTIF);
        $desaImpactNotes = (string) ($activeImpact?->notes ?? '');
    @endphp
    <section class="bg-white border border-slate-200/90 rounded-2xl shadow-2xs p-4 md:p-5 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100">
            <div>
                <h2 class="text-sm md:text-base font-extrabold text-[#162A45]">Kesiapsiagaan Lapangan · Akses Jalan, Kelompok Rentan &amp; Dampak Desa</h2>
                <p class="text-[11px] text-slate-500">Pembaruan jalur darat/perahu, kelompok rentan, serta rekap agregat rumah/KK/jiwa terdampak (tanpa NIK)</p>
            </div>
            <div class="flex flex-wrap items-center gap-1.5 text-[10.5px]">
                <span class="px-2.5 py-1 rounded-full font-extrabold border {{ $desaRoadBadge }}">
                    {{ $village->roadAccessLabel() }}
                </span>
                <span class="px-2.5 py-1 rounded-full font-bold bg-[#F8F9FB] text-[#162A45] border border-[#E5E9F0]">
                    Total Rentan: {{ number_format($desaVulnTotal, 0, ',', '.') }} Jiwa
                </span>
                <span class="px-2.5 py-1 rounded-full font-bold bg-[#FFF3E8] text-[#EA580C] border border-[#FDBA74]/60">
                    Dampak: {{ number_format($desaHouses, 0, ',', '.') }} Rmh · {{ number_format($desaKk, 0, ',', '.') }} KK · {{ number_format($desaPeople, 0, ',', '.') }} Jiwa
                </span>
            </div>
        </div>

        <form method="POST" action="{{ route('desa.kesiapsiagaan.update') }}" class="grid grid-cols-1 lg:grid-cols-2 gap-4 items-start">
            @csrf
            @method('PATCH')

            <div class="rounded-xl bg-[#F8F9FB] border border-[#E5E9F0] p-3.5 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-extrabold text-[#162A45]">Status Akses Jalan Desa</span>
                    @if($village->road_access_updated_at)
                        <span class="text-[10px] text-slate-500 font-medium">Update {{ $village->road_access_updated_at->copy()->timezone('Asia/Jakarta')->translatedFormat('d M, H:i') }} WIB</span>
                    @endif
                </div>
                <div>
                    <label for="desa-road-status" class="block text-[11px] font-bold text-slate-700 mb-1">Kondisi Jalur Darat</label>
                    <select id="desa-road-status" name="road_access_status"
                            class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-white px-3 text-xs font-bold text-[#162A45] focus:border-[#F26513] focus:ring-2 focus:ring-[#F26513]/15 outline-none">
                        @foreach(\App\Models\Village::roadAccessStatuses() as $rKey => $rLbl)
                            <option value="{{ $rKey }}" @selected(old('road_access_status', $desaRoadStatus) === $rKey)>{{ $rLbl }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="desa-road-note" class="block text-[11px] font-bold text-slate-700 mb-1">Catatan Titik Putus / Arah Dermaga <span class="font-normal text-slate-400">(Opsional)</span></label>
                    <input type="text" id="desa-road-note" name="road_access_note" maxlength="300"
                           value="{{ old('road_access_note', $village->road_access_note) }}"
                           placeholder="Contoh: Jalan poros KM 3 terendam; evakuasi via Dermaga Pasar"
                           class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-white px-3 text-xs text-[#162A45] placeholder:text-slate-400 focus:border-[#F26513] focus:ring-2 focus:ring-[#F26513]/15 outline-none">
                </div>
            </div>

            <div class="rounded-xl bg-[#F8F9FB] border border-[#E5E9F0] p-3.5 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-extrabold text-[#162A45]">Profil Kelompok Rentan (Agregat Non-PII)</span>
                    @if($village->vulnerable_updated_at)
                        <span class="text-[10px] text-slate-500 font-medium">Update {{ $village->vulnerable_updated_at->copy()->timezone('Asia/Jakarta')->translatedFormat('d M, H:i') }} WIB</span>
                    @endif
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                    <div>
                        <label for="vuln-elderly" class="block text-[10.5px] font-bold text-slate-700 mb-1">Lansia</label>
                        <input type="number" id="vuln-elderly" name="vulnerable_elderly_count" min="0" max="50000" step="1" inputmode="numeric" onfocus="this.select()"
                               value="{{ old('vulnerable_elderly_count', (int) ($village->vulnerable_elderly_count ?? 0)) }}"
                               class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-white px-2.5 text-xs font-bold font-mono-num text-[#162A45] focus:border-[#F26513] outline-none">
                    </div>
                    <div>
                        <label for="vuln-toddlers" class="block text-[10.5px] font-bold text-slate-700 mb-1">Balita</label>
                        <input type="number" id="vuln-toddlers" name="vulnerable_toddlers_count" min="0" max="50000" step="1" inputmode="numeric" onfocus="this.select()"
                               value="{{ old('vulnerable_toddlers_count', (int) ($village->vulnerable_toddlers_count ?? 0)) }}"
                               class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-white px-2.5 text-xs font-bold font-mono-num text-[#162A45] focus:border-[#F26513] outline-none">
                    </div>
                    <div>
                        <label for="vuln-pregnant" class="block text-[10.5px] font-bold text-slate-700 mb-1">Ibu Hamil</label>
                        <input type="number" id="vuln-pregnant" name="vulnerable_pregnant_count" min="0" max="50000" step="1" inputmode="numeric" onfocus="this.select()"
                               value="{{ old('vulnerable_pregnant_count', (int) ($village->vulnerable_pregnant_count ?? 0)) }}"
                               class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-white px-2.5 text-xs font-bold font-mono-num text-[#162A45] focus:border-[#F26513] outline-none">
                    </div>
                    <div>
                        <label for="vuln-disabled" class="block text-[10.5px] font-bold text-slate-700 mb-1">Disabilitas</label>
                        <input type="number" id="vuln-disabled" name="vulnerable_disabled_count" min="0" max="50000" step="1" inputmode="numeric" onfocus="this.select()"
                               value="{{ old('vulnerable_disabled_count', (int) ($village->vulnerable_disabled_count ?? 0)) }}"
                               class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-white px-2.5 text-xs font-bold font-mono-num text-[#162A45] focus:border-[#F26513] outline-none">
                    </div>
                </div>
                <div>
                    <label for="vuln-notes" class="block text-[11px] font-bold text-slate-700 mb-1">Kebutuhan Evakuasi Khusus <span class="font-normal text-slate-400">(Dusun/RW saja, tanpa NIK)</span></label>
                    <input type="text" id="vuln-notes" name="vulnerable_notes" maxlength="400"
                           value="{{ old('vulnerable_notes', $village->vulnerable_notes) }}"
                           placeholder="Contoh: Dusun Hilir butuh perahu landai & kursi roda"
                           class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-white px-3 text-xs text-[#162A45] placeholder:text-slate-400 focus:border-[#F26513] outline-none">
                </div>
            </div>

            <div class="lg:col-span-2 rounded-xl bg-[#F8F9FB] border border-[#E5E9F0] p-3.5 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <span class="text-xs font-extrabold text-[#162A45]">Rekap Dampak Banjir Desa Per Tanggal (Agregat Resmi BPBD · Non-PII)</span>
                        <p class="text-[10.5px] text-slate-500">Catat per tanggal kejadian (otomatis masuk rekap harian/bulanan/tahunan &amp; tidak ganda per laporan warga)</p>
                    </div>
                    <div class="flex items-center gap-2">
                        @if($activeImpact)
                            <span class="px-2 py-0.5 rounded-full bg-red-50 text-red-700 border border-red-200 text-[10px] font-extrabold">
                                Aktif: {{ $activeImpact->impact_date?->translatedFormat('d M Y') }}
                            </span>
                        @endif
                        @if($village->impact_updated_at)
                            <span class="text-[10px] text-slate-500 font-medium">Update {{ $village->impact_updated_at->copy()->timezone('Asia/Jakarta')->translatedFormat('d M, H:i') }} WIB</span>
                        @endif
                    </div>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5 items-end">
                    <div>
                        <label for="impact-date" class="block text-[10.5px] font-bold text-slate-700 mb-1">Tanggal Kejadian</label>
                        <input type="date" id="impact-date" name="impact_date"
                               value="{{ old('impact_date', $desaImpactDate) }}"
                               class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-white px-2.5 text-xs font-semibold text-[#162A45] focus:border-[#F26513] outline-none">
                    </div>
                    <div>
                        <label for="impact-houses" class="block text-[10.5px] font-bold text-slate-700 mb-1">Rumah Terdampak</label>
                        <input type="number" id="impact-houses" name="affected_houses_count" min="0" max="500000" step="1" inputmode="numeric" onfocus="this.select()"
                               value="{{ old('affected_houses_count', $desaHouses) }}"
                               class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-white px-2.5 text-xs font-bold font-mono-num text-[#162A45] focus:border-[#F26513] outline-none">
                    </div>
                    <div>
                        <label for="impact-kk" class="block text-[10.5px] font-bold text-slate-700 mb-1">KK Terdampak</label>
                        <input type="number" id="impact-kk" name="affected_kk_count" min="0" max="500000" step="1" inputmode="numeric" onfocus="this.select()"
                               value="{{ old('affected_kk_count', $desaKk) }}"
                               class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-white px-2.5 text-xs font-bold font-mono-num text-[#162A45] focus:border-[#F26513] outline-none">
                    </div>
                    <div>
                        <label for="impact-people" class="block text-[10.5px] font-bold text-slate-700 mb-1">Jiwa Terdampak</label>
                        <input type="number" id="impact-people" name="affected_people_count" min="0" max="500000" step="1" inputmode="numeric" onfocus="this.select()"
                               value="{{ old('affected_people_count', $desaPeople) }}"
                               class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-white px-2.5 text-xs font-bold font-mono-num text-[#162A45] focus:border-[#F26513] outline-none">
                    </div>
                    <div>
                        <label for="impact-evacuees" class="block text-[10.5px] font-bold text-slate-700 mb-1">Pengungsi (Jiwa)</label>
                        <input type="number" id="impact-evacuees" name="evacuees_count" min="0" max="500000" step="1" inputmode="numeric" onfocus="this.select()"
                               value="{{ old('evacuees_count', $desaEvacuees) }}"
                               class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-white px-2.5 text-xs font-bold font-mono-num text-[#162A45] focus:border-[#F26513] outline-none">
                    </div>
                    <div>
                        <label for="impact-status" class="block text-[10.5px] font-bold text-slate-700 mb-1">Status Kejadian</label>
                        <select id="impact-status" name="impact_status"
                                class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-white px-2 text-xs font-bold text-[#162A45] focus:border-[#F26513] outline-none">
                            @foreach(\App\Models\VillageFloodImpact::statusLabels() as $stKey => $stLbl)
                                <option value="{{ $stKey }}" @selected(old('impact_status', $desaImpactStatus) === $stKey)>{{ $stLbl }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="flex flex-wrap items-end gap-2.5">
                    <div class="flex-1 min-w-[220px]">
                        <label for="impact-notes" class="block text-[10.5px] font-bold text-slate-700 mb-1">Catatan Dampak Kejadian <span class="font-normal text-slate-400">(Opsional)</span></label>
                        <input type="text" id="impact-notes" name="impact_notes" maxlength="400"
                               value="{{ old('impact_notes', $desaImpactNotes) }}"
                               placeholder="Contoh: Genangan di Dusun Hilir &amp; Pasar Tebas, 20 warga mengungsi ke balai"
                               class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-white px-3 text-xs text-[#162A45] placeholder:text-slate-400 focus:border-[#F26513] outline-none">
                    </div>
                    @if($activeImpact)
                        <button type="submit" form="desa-resolve-impact-form"
                                class="w-full sm:w-auto h-9 px-3.5 rounded-xl border border-emerald-300 bg-emerald-50 hover:bg-emerald-700 text-emerald-800 hover:text-white text-xs font-extrabold transition-colors cursor-pointer shrink-0">
                            Tandai Surut / Selesai
                        </button>
                    @endif
                    <button type="submit"
                            class="w-full sm:w-auto h-9 px-4 rounded-xl bg-[#162A45] hover:bg-[#F26513] text-white text-xs font-extrabold transition-colors cursor-pointer shrink-0">
                        Simpan Kesiapsiagaan Desa
                    </button>
                </div>
            </div>
        </form>
        @if($activeImpact)
            <form id="desa-resolve-impact-form" method="POST" action="{{ route('desa.dampak.resolve', $activeImpact) }}" class="hidden">
                @csrf
                @method('PATCH')
            </form>
        @endif
    </section>

    <!-- 5. GRAFIK STATISTIK 2 KOLOM SEJAJAR -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 w-full items-stretch">
        <!-- Grafik Kiri: Tren Jumlah Laporan (7 Hari) -->
        <section class="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-2xs flex flex-col justify-between space-y-4">
            <div class="flex items-center justify-between gap-2 pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-8 h-8 rounded-xl bg-[#F26513]/10 text-[#1D3557] flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z"/>
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <h2 class="text-xs md:text-sm font-extrabold text-[#162A45] truncate">Tren Laporan Warga (7 Hari)</h2>
                        <p class="text-[11px] text-slate-500 truncate">Frekuensi laporan banjir masuk dalam sepekan terakhir</p>
                    </div>
                </div>
                <span class="px-2.5 py-1 rounded-full bg-[#FFF3E8] text-[#EA580C] text-[10px] font-bold shrink-0 border border-[#FDBA74]/70">
                    {{ array_sum($trendCounts) }} Laporan
                </span>
            </div>

            <div class="relative w-full h-[240px]">
                <canvas id="trendChart"></canvas>
            </div>

            <div class="flex items-center justify-between text-[11px] text-slate-400 pt-2 border-t border-slate-100">
                <span>Wilayah Desa {{ $village->name }}</span>
                <span class="font-bold text-[#1D3557] flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-[#F26513]"></span>
                    Data Terkini
                </span>
            </div>
        </section>

        <!-- Grafik Kanan: Distribusi Ketinggian Genangan -->
        <section class="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-2xs flex flex-col justify-between space-y-4">
            <div class="flex items-center justify-between gap-2 pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-8 h-8 rounded-xl bg-slate-100 text-[#162A45] flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <h2 class="text-xs md:text-sm font-extrabold text-[#162A45] truncate">Distribusi Ketinggian Air</h2>
                        <p class="text-[11px] text-slate-500 truncate">Sebaran kategori kedalaman genangan di desa</p>
                    </div>
                </div>
                <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-700 text-[10px] font-bold shrink-0 border border-slate-200">
                    {{ array_sum($waterCounts) }} Total
                </span>
            </div>

            <div class="relative w-full h-[240px]">
                <canvas id="waterChart"></canvas>
            </div>

            <div class="flex items-center justify-between text-[11px] text-slate-400 pt-2 border-t border-slate-100">
                <span>Berdasarkan seluruh laporan warga desa</span>
                <span class="font-bold text-[#162A45]">4 Kategori Kedalaman</span>
            </div>
        </section>
    </div>

    <!-- Modal Pantauan Angin, Radar & Satelit Khusus Kab. Sambas (Operator Desa) -->
    <x-himawari-weather-modal
        prefix="desa-himawari"
        theme="desa"
        open-fn="openDesaHimawariModal"
        close-fn="closeDesaHimawariModal"
        refresh-fn="refreshDesaHimawariModal" />

</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // 1. Inisialisasi Peta Spasial Desa MapLibre Multi-Layer
        const villageLat = {{ (float)$village->latitude }};
        const villageLng = {{ (float)$village->longitude }};
        const operatorVillageAdm4 = @json($village->code_adm4 ?? '');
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
        el.className = 'w-6 h-6 rounded-full bg-[#F26513] border-2 border-white shadow-lg flex items-center justify-center text-white text-[10px] font-bold';
        el.innerHTML = '📍';

        new maplibregl.Marker({ element: el })
            .setLngLat([villageLng, villageLat])
            .setPopup(new maplibregl.Popup({ offset: 12 }).setHTML(`
                <p class="font-extrabold text-xs text-[#162A45]">Desa {{ addslashes($village->name) }}</p>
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
            accentColor: '#F26513',
            watchIdleLabel: 'Ikuti Posisi',
            watchActiveLabel: 'Mengikuti (Stop)'
        });
        window.desaGpsLocate = () => desaGps.locateOnce();
        window.desaGpsToggleWatch = () => desaGps.toggleWatch();
        window.desaGpsStopAndHide = () => desaGps.stopWatch(true);
        window.focusDesaTugas = () => {
            desaGps.stopWatch(false);
            if (operatorVillageAdm4 && typeof window.highlightDesaVillage === 'function') {
                window.highlightDesaVillage(operatorVillageAdm4);
            }
            if (typeof window.jageFitVillagePolygon === 'function') {
                window.jageFitVillagePolygon(map, desaGeoJsonData, operatorVillageAdm4, [villageLng, villageLat], {
                    padding: 48,
                    maxZoom: 14.5
                });
            } else {
                map.flyTo({ center: [villageLng, villageLat], zoom: 13, speed: 1.2 });
            }
        };

        // Pin laporan desa yang masih dalam antrean/tinjauan (terverifikasi sudah dirender seragam dengan pin ungu se-Sambas)
        @foreach($recentReports as $rep)
            @if($rep->status !== \App\Models\FloodReport::STATUS_TERVERIFIKASI && $rep->latitude && $rep->longitude)
                const marker{{ $rep->id }} = document.createElement('div');
                marker{{ $rep->id }}.className = 'w-5 h-5 rounded-full {{ $rep->status === "sedang_ditinjau" ? "bg-sky-600" : "bg-amber-500" }} border-2 border-white shadow-md flex items-center justify-center text-white text-[9px] font-black cursor-pointer';
                marker{{ $rep->id }}.innerHTML = '!';

                new maplibregl.Marker({ element: marker{{ $rep->id }} })
                    .setLngLat([{{ (float)$rep->longitude }}, {{ (float)$rep->latitude }}])
                    .setPopup(new maplibregl.Popup({ offset: 10 }).setHTML(
                        `<p class="font-extrabold text-xs text-[#162A45]">${escDesaPopup({!! json_encode($rep->report_code) !!})}</p>` +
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
            btn.classList.toggle('bg-[#F26513]', hasAny);
            btn.classList.toggle('text-white', hasAny);
            btn.classList.toggle('border-[#F26513]', hasAny);
            btn.classList.toggle('bg-[#F9FAFB]', !hasAny);
            btn.classList.toggle('text-[#162A45]', !hasAny);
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
            btn.classList.toggle('text-[#162A45]', !isActive);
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
                btn.classList.toggle('bg-[#162A45]', active);
                btn.classList.toggle('text-white', active);
                btn.classList.toggle('text-[#162A45]', !active);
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
                btn.classList.toggle('bg-[#F26513]', active);
                btn.classList.toggle('text-white', active);
                btn.classList.toggle('text-[#162A45]', !active);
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
            setDesaBtnVisual('btn-desa-villages', desaVillagesVisible, 'bg-[#162A45]', 'border-[#162A45]/30');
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
                    paint: { 'fill-color': '#162A45', 'fill-opacity': 0.01 }
                });
                map.addLayer({
                    id: 'desa-batas-desa-outline',
                    type: 'line',
                    source: 'desa-batas-desa',
                    layout: { visibility: 'none' },
                    paint: { 'line-color': '#162A45', 'line-width': 0.8, 'line-opacity': 0.28 }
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

                if (operatorVillageAdm4) {
                    window.highlightDesaVillage(operatorVillageAdm4);
                    if (typeof window.jageFitVillagePolygon === 'function') {
                        window.jageFitVillagePolygon(map, desaGj, operatorVillageAdm4, [villageLng, villageLat], {
                            padding: 48,
                            maxZoom: 14.5,
                            duration: 400
                        });
                    }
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
                            .setHTML(`<div style="font-size:11px;font-weight:700;color:#162A45;">Desa ${escDesaPopup(p.name)}<br><span style="font-weight:500;color:#64748B;">Kec. ${escDesaPopup(p.district)} · ${window.jageFloodCategoryLabel(p.hist_count)}</span></div>`)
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

                // Marker Banjir Terverifikasi (#9333EA) khusus wilayah desa tugas operator
                const operatorVillageId = Number({{ (int) $village->id }});
                const verifiedReports = (data.verified_reports || []).filter(r => Number(r.village_id) === operatorVillageId);
                const floodCntEl = document.getElementById('desa-legend-flood-count');
                if (floodCntEl) floodCntEl.textContent = String(verifiedReports.length);
                verifiedReports.forEach(r => {
                    const m = new maplibregl.Marker({ color: '#9333EA' })
                        .setLngLat([r.longitude, r.latitude])
                        .setPopup(new maplibregl.Popup({ offset: 20 }).setHTML(`
                            <div style="font-size:11.5px;line-height:1.45;">
                                <strong style="color:#162A45;">Desa ${escDesaPopup(r.village_name)}</strong><br>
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

        // 2. Grafik Chart.js 1: Tren Harian (Laguna #F26513 & Dark Knight #162A45)
        const ctxTrend = document.getElementById('trendChart').getContext('2d');
        new Chart(ctxTrend, {
            type: 'line',
            data: {
                labels: {!! json_encode($trendLabels) !!},
                datasets: [{
                    label: 'Jumlah Laporan',
                    data: {!! json_encode($trendCounts) !!},
                    borderColor: '#F26513',
                    backgroundColor: 'rgba(242, 101, 19, 0.15)',
                    borderWidth: 2.5,
                    fill: true,
                    tension: 0.35,
                    pointBackgroundColor: '#162A45',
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
                        backgroundColor: '#162A45',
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

        // 3. Grafik Chart.js 2: Distribusi Ketinggian Air (Laguna #F26513 & Dark Knight #162A45)
        const ctxWater = document.getElementById('waterChart').getContext('2d');
        new Chart(ctxWater, {
            type: 'bar',
            data: {
                labels: {!! json_encode($waterLabels) !!},
                datasets: [{
                    label: 'Laporan',
                    data: {!! json_encode($waterCounts) !!},
                    backgroundColor: [
                        '#F26513',
                        '#162A45',
                        '#FDBA74',
                        '#F26513',
                        '#162A45'
                    ],
                    hoverBackgroundColor: [
                        '#162A45',
                        '#F26513',
                        '#F26513',
                        '#162A45',
                        '#FDBA74'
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
                        backgroundColor: '#162A45',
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
                            color: '#162A45'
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