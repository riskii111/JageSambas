@extends('layouts.app')

@section('title', 'Peta Publik JageSambas — Kab. Sambas')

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
    /* Posisi kontrol zoom (+ / -) tepat sejajar di bawah tombol GPS Lokasi Saya (40px + jarak 8px) */
    .maplibregl-ctrl-top-right {
        top: 60px !important;
        right: 12px !important;
    }
    .maplibregl-ctrl-group {
        border-radius: 12px !important;
        border: 1px solid rgba(220, 227, 236, 0.9) !important;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1) !important;
    }
</style>
@endpush

@section('content')
<div class="space-y-3">
    @php
        $level = $selectedVillage ? strtolower((string) $selectedVillage->susceptibility_level) : 'rendah';
        $badgeColor = match($level) {
            'tinggi' => 'bg-red-100 text-red-800 border-red-200',
            'sedang' => 'bg-amber-100 text-amber-800 border-amber-200',
            default => 'bg-emerald-50 text-emerald-700 border-emerald-200'
        };
        $vh = $selectedFloodHistory ?? ($selectedVillage ? $selectedVillage->combinedFloodHistory() : null);
        $histCount = (int) ($vh['count'] ?? ($selectedVillage?->bpbd_flood_years_count ?? 0));
        $histYears = is_array($vh['years'] ?? null) ? $vh['years'] : ($selectedVillage && is_array($selectedVillage->bpbd_flood_years_json) ? $selectedVillage->bpbd_flood_years_json : []);
        $histTypes = $selectedVillage?->bpbd_flood_types;
        $histBadge = $histCount >= 5
            ? 'bg-red-50 text-red-700 border-red-200'
            : ($histCount >= 3 ? 'bg-amber-50 text-amber-800 border-amber-200' : 'bg-sky-50 text-sky-700 border-sky-200');
        $headerOfficialStatus = strtolower((string) ($selectedVillage?->official_alert_status ?? 'normal'));
        $headerOfficialBadge = match ($headerOfficialStatus) {
            'awas' => 'bg-red-50 text-red-700 border-red-200',
            'siaga' => 'bg-orange-50 text-orange-700 border-orange-200',
            'waspada' => 'bg-amber-50 text-amber-800 border-amber-200',
            default => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        };
        $kabSummaryHeader = $kabupatenSummary ?? [
            'districts_count' => $districts->count(),
            'villages_count' => $villages->count(),
            'flooded_villages_count' => 0,
            'high_risk_villages_count' => 0,
        ];
    @endphp

    <!-- 1. HEADER TERPADU: BAR PENCARIAN + STRIP KONTEKS WILAYAH (SATU KARTU PADAT TANPA RONGGA) -->
    <header class="bg-white border border-[#E5E9F0] rounded-2xl shadow-xs">
        <!-- Baris 1: Judul, Pencarian Desa, Profil/Mode -->
        <div class="px-3.5 py-2.5 md:px-4 flex flex-wrap lg:flex-nowrap items-center justify-between gap-2.5 lg:gap-4">
            <div class="flex items-center gap-2.5 min-w-0 shrink-0 order-1">
                <div class="w-8 h-8 rounded-xl bg-[#FFF3E8] border border-[#FDBA74]/70 text-[#EA580C] flex items-center justify-center font-extrabold shadow-inner shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                </div>
                <div class="min-w-0">
                    <h1 class="text-sm font-extrabold text-[#162A45] tracking-tight leading-tight truncate">Kewaspadaan Geospasial Sambas</h1>
                    <p class="text-[11px] text-[#5A6B82] font-medium leading-none mt-0.5 truncate">Kabupaten Sambas · Kalbar · Peta Multi-Layer</p>
                </div>
            </div>

            <form method="GET" action="{{ route('public.map') }}" class="order-3 lg:order-2 w-full lg:flex-1 lg:max-w-xl lg:mx-auto min-w-0">
                @include('components.village-search', [
                    'id' => 'public-map-village',
                    'name' => 'village_id',
                    'villages' => $villages,
                    'selected' => ($isManualVillageSelection ?? false) ? $selectedVillage?->id : null,
                    'allowEmpty' => true,
                    'compact' => true,
                    'autoSubmit' => true,
                    'theme' => auth()->check() && auth()->user()->isWarga() ? 'warga' : (auth()->check() && auth()->user()->isAdminBpbd() ? 'bpbd' : 'guest'),
                    'wrapperClass' => 'w-full',
                    'placeholder' => 'Cari desa atau kecamatan di Sambas (misal: Sepantai, Tebas)...',
                ])
            </form>

            <div class="flex items-center shrink-0 order-2 lg:order-3">
                @auth
                    @include('components.profile-badge')
                @else
                    <span class="px-2.5 py-1.5 rounded-xl bg-[#FFF3E8] border border-[#FDBA74]/70 text-[#162A45] text-[11px] font-extrabold inline-flex items-center gap-1.5 shadow-2xs">
                        <span class="w-2 h-2 rounded-full bg-[#F26513]"></span>
                        <span>Mode Publik (Tamu)</span>
                    </span>
                @endauth
            </div>
        </div>

        <!-- Baris 2: Strip Ringkas Wilayah Terpilih / Ringkasan Kabupaten -->
        @if($selectedVillage)
            <div class="px-3.5 py-2 md:px-4 bg-[#F8F9FB]/85 border-t border-[#E5E9F0] rounded-b-2xl flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1 min-w-0">
                    <div class="w-7 h-7 rounded-lg bg-white border border-[#DCE3EC] flex items-center justify-center text-[#162A45] shrink-0">
                        <svg class="w-4 h-4 text-[#1D3557]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6"/>
                        </svg>
                    </div>
                    <h2 class="text-sm font-extrabold text-[#162A45] leading-tight">Desa {{ $selectedVillage->name }}</h2>
                    <span class="text-[11px] font-bold uppercase tracking-wider {{ ($isFromGps ?? false) ? 'text-sky-800 bg-sky-100 border border-sky-200/80' : 'text-[#162A45] bg-[#F5F7FA] border border-[#DCE3EC]' }} px-2 py-0.5 rounded-md inline-flex items-center gap-1">
                        @if($isFromGps ?? false)
                            <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                            <span>Lokasi Anda Saat Ini</span>
                        @elseif($isUserDomisili ?? false)
                            {{ auth()->user()?->isOperatorDesa() ? 'Wilayah Tugas Anda' : 'Desa Domisili Anda' }}
                        @elseif($isManualVillageSelection ?? false)
                            Wilayah Terpilih
                        @else
                            Ringkasan Wilayah · Kab. Sambas
                        @endif
                    </span>
                    <span class="hidden sm:inline text-slate-300">·</span>
                    <p class="text-[11.5px] text-[#5A6B82] font-medium truncate">
                        Kec. {{ $selectedVillage->district?->name }}, Kabupaten Sambas
                        @if($isFromGps ?? false)
                            <span class="hidden xl:inline text-[11px] text-[#5A6B82]"> · Batas resmi: BIG Skala 1:10.000 (Edisi 2026)</span>
                        @endif
                    </p>
                </div>

                <div class="w-full lg:w-auto flex flex-col sm:flex-row sm:flex-wrap sm:items-center gap-1.5 lg:justify-end min-w-0 max-w-full">
                    <div class="grid {{ $histCount > 0 ? 'grid-cols-3' : 'grid-cols-2' }} sm:flex sm:flex-wrap items-center gap-1.5 w-full sm:w-auto">
                        <span class="px-2 sm:px-2.5 py-1 sm:py-0.5 rounded-full text-[10.5px] sm:text-[11px] font-bold border text-center truncate {{ $badgeColor }}">
                            Rawan: {{ ucfirst($level) }}
                        </span>
                        @if($histCount > 0)
                            <span class="px-2 sm:px-2.5 py-1 sm:py-0.5 rounded-full text-[10.5px] sm:text-[11px] font-bold border text-center truncate {{ $histBadge }}">
                                Riwayat: {{ $histCount }} Thn
                            </span>
                        @endif
                        <span class="px-2 sm:px-2.5 py-1 sm:py-0.5 rounded-full text-[10.5px] sm:text-[11px] font-bold border text-center truncate {{ $headerOfficialBadge }}">
                            BPBD: {{ ucfirst($headerOfficialStatus) }}
                        </span>
                    </div>
                    <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-1.5 w-full sm:w-auto">
                        <button type="button"
                                onclick="focusSelectedVillage()"
                                title="Kembali fokus peta ke poligon Desa {{ $selectedVillage->name }}"
                                class="w-full sm:w-auto inline-flex items-center justify-center gap-1 px-2.5 py-1.5 sm:py-0.5 rounded-full text-[11px] font-bold text-[#9A3412] bg-[#FFF3E8] hover:bg-[#FDBA74]/40 border border-[#FDBA74]/60 transition-colors cursor-pointer min-w-0">
                            <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                            </svg>
                            <span class="truncate">Fokus {{ $selectedVillage->name }}</span>
                        </button>
                        <a href="{{ route('public.map', ['reset' => 1]) }}"
                           title="Kembali ke ringkasan seluruh Kabupaten Sambas"
                           class="w-full sm:w-auto inline-flex items-center justify-center gap-1 px-2.5 py-1.5 sm:py-0.5 rounded-full text-[11px] font-bold text-[#162A45] hover:text-[#EA580C] bg-white hover:bg-[#FFF3E8] border border-[#DCE3EC] hover:border-[#FDBA74]/70 transition-colors min-w-0">
                            <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 15L3 9m0 0l6-6M3 9h12a6 6 0 010 12h-3"/>
                            </svg>
                            <span class="truncate">Ringkasan Kab. Sambas</span>
                        </a>
                        <button type="button"
                                onclick="geolocateMe()"
                                title="Deteksi lokasi GPS live Anda saat ini"
                                class="col-span-2 sm:col-span-1 w-full sm:w-auto inline-flex items-center justify-center gap-1 px-2.5 py-1.5 sm:py-0.5 rounded-full text-[11px] font-bold bg-[#162A45] hover:bg-[#1E3A5F] text-white transition-colors cursor-pointer shadow-2xs">
                            <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                            <span>Deteksi Lokasi Saya (GPS)</span>
                        </button>
                    </div>
                </div>
            </div>
        @else
            <div class="px-3.5 py-2 md:px-4 bg-[#F8F9FB]/85 border-t border-[#E5E9F0] rounded-b-2xl flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1 min-w-0">
                    <div class="w-7 h-7 rounded-lg bg-white border border-[#DCE3EC] flex items-center justify-center text-[#162A45] shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 21h18M4 10h16M5 6l7-3 7 3M4 10v11M8 10v11M12 10v11M16 10v11M20 10v11"/>
                        </svg>
                    </div>
                    <h2 class="text-sm font-extrabold text-[#162A45] leading-tight">Kabupaten Sambas</h2>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#5A6B82] bg-[#F5F7FA] border border-[#DCE3EC] px-2 py-0.5 rounded-md inline-block">
                        Ringkasan Wilayah · Kab. Sambas
                    </span>
                    <span class="text-[11.5px] text-[#5A6B82] font-medium"><span class="hidden sm:inline">· </span>{{ $kabSummaryHeader['districts_count'] }} Kecamatan · {{ $kabSummaryHeader['villages_count'] }} Desa</span>
                </div>

                <div class="w-full lg:w-auto flex flex-col sm:flex-row sm:flex-wrap sm:items-center gap-1.5 lg:justify-end min-w-0 max-w-full">
                    <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-1.5 w-full sm:w-auto">
                        <span class="px-2 sm:px-2.5 py-1 sm:py-0.5 rounded-full text-[11px] font-bold bg-white text-[#162A45] border border-[#DCE3EC] text-center truncate">
                            Pernah Banjir: {{ $kabSummaryHeader['flooded_villages_count'] }} Desa
                        </span>
                        <span class="px-2 sm:px-2.5 py-1 sm:py-0.5 rounded-full text-[11px] font-bold bg-red-50 text-red-700 border border-red-200 text-center truncate">
                            ML Tinggi: {{ $kabSummaryHeader['high_risk_villages_count'] }} Desa
                        </span>
                    </div>
                    <div class="grid {{ !empty($userDomisiliVillage) ? 'grid-cols-2' : 'grid-cols-1' }} sm:flex sm:flex-wrap items-center gap-1.5 w-full sm:w-auto">
                        @if(!empty($userDomisiliVillage))
                            <a href="{{ route('public.map', ['village_id' => $userDomisiliVillage->id]) }}"
                               title="Buka detail desa domisili terdaftar Anda"
                               class="w-full sm:w-auto px-2.5 py-1.5 sm:py-1 rounded-lg bg-[#FFF3E8] hover:bg-[#FDBA74]/40 text-[#9A3412] border border-[#FDBA74]/60 text-[11px] font-bold transition-colors inline-flex items-center justify-center gap-1 shadow-2xs min-w-0">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                                </svg>
                                <span class="truncate">Desa Saya ({{ $userDomisiliVillage->name }})</span>
                            </a>
                        @endif
                        <button type="button"
                                onclick="geolocateMe()"
                                class="w-full sm:w-auto px-2.5 py-1.5 sm:py-1 rounded-lg bg-[#162A45] hover:bg-[#1E3A5F] text-white text-[11px] font-bold transition-colors cursor-pointer inline-flex items-center justify-center gap-1.5 shadow-2xs">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                            <span>Deteksi Lokasi Saya (GPS)</span>
                        </button>
                    </div>
                </div>
            </div>
        @endif
    </header>

    <!-- 2. PETA UTAMA (3/4 KIRI) + RAMALAN CUACA REAL-TIME PER DESA (1/4 KANAN) -->
    <section class="grid grid-cols-1 lg:grid-cols-12 gap-3 items-stretch">
        <!-- Kiri (3/4): Peta Kerawanan Kab. Sambas -->
        <div class="lg:col-span-8 xl:col-span-9 bg-white border border-[#E5E9F0] rounded-2xl p-3.5 shadow-xs flex flex-col justify-between gap-2.5 relative overflow-visible">

        <!-- Header Mini di Atas Peta -->
        <div class="flex flex-col sm:flex-row sm:flex-wrap sm:items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-[#162A45] shrink-0"></span>
                <h2 class="text-sm font-extrabold text-[#162A45]">Peta Kerawanan Kab. Sambas</h2>
            </div>
            <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-1.5 w-full sm:w-auto">
                <div class="grid grid-cols-2 sm:inline-flex rounded-xl border border-[#DCE3EC] bg-[#F8F9FB] p-0.5 text-[11px] font-bold w-full sm:w-auto">
                    <button type="button" data-basemap="osm" onclick="setBasemap('osm')"
                            class="basemap-btn w-full sm:w-auto text-center px-2 py-1 sm:py-0.5 rounded-lg bg-[#162A45] text-white cursor-pointer transition-colors">
                        Default
                    </button>
                    <button type="button" data-basemap="satelit" onclick="setBasemap('satelit')"
                            class="basemap-btn w-full sm:w-auto text-center px-2 py-1 sm:py-0.5 rounded-lg text-[#162A45] hover:bg-[#FFF3E8] cursor-pointer transition-colors">
                        Satelit
                    </button>
                </div>
                <div class="relative block sm:inline-block w-full sm:w-auto">
                    <button type="button"
                            id="btn-public-analysis-menu"
                            data-jage-dropdown-trigger
                            aria-expanded="false"
                            onclick="jageToggleDropdown('public-analysis-menu', this)"
                            class="w-full sm:w-auto justify-center whitespace-nowrap px-2.5 py-1.5 sm:py-1 rounded-xl text-xs font-bold border border-[#DCE3EC] bg-[#F8F9FB] text-[#162A45] hover:bg-[#FFF3E8] transition-colors cursor-pointer inline-flex items-center gap-1">
                        <span id="public-analysis-label">Layer Analisis</span>
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>
                    <div id="public-analysis-menu"
                         data-jage-dropdown-menu
                         class="hidden absolute left-0 sm:left-auto sm:right-0 mt-1.5 w-60 max-w-[calc(100vw-2rem)] rounded-2xl bg-white border border-[#DCE3EC] shadow-xl p-2.5 z-30 space-y-2">
                        <div class="space-y-1">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-[#5A6B82] px-1">Overlay Tematik</p>
                            <div class="grid grid-cols-1 gap-1">
                                <button type="button" data-thematic="raster" onclick="setThematicLayer('raster')"
                                        class="thematic-btn w-full text-left px-2.5 py-1.5 rounded-lg text-[11px] font-bold text-[#162A45] hover:bg-[#FFF3E8] cursor-pointer transition-colors">
                                    Raster ML
                                </button>
                                <button type="button" data-thematic="krb" onclick="setThematicLayer('krb')"
                                        class="thematic-btn w-full text-left px-2.5 py-1.5 rounded-lg text-[11px] font-bold text-[#162A45] hover:bg-[#FFF3E8] cursor-pointer transition-colors">
                                    KRB BPBD
                                </button>
                                <button type="button" data-thematic="history" onclick="setThematicLayer('history')"
                                        title="Riwayat Banjir 2017–Sekarang (Arsip BPBD 2017–2025 + Kejadian Terverifikasi JageSambas)"
                                        class="thematic-btn w-full text-left px-2.5 py-1.5 rounded-lg text-[11px] font-bold text-[#162A45] hover:bg-[#FFF3E8] cursor-pointer transition-colors">
                                    Riwayat Banjir
                                </button>
                            </div>
                        </div>
                        <div class="border-t border-[#E5E9F0] pt-2 space-y-1">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-[#5A6B82] px-1">Layer Pendukung</p>
                            <div class="flex flex-wrap gap-1.5 pt-0.5">
                                <button type="button" id="btn-toggle-river" onclick="toggleRiverLayer()"
                                        class="px-2.5 py-1 rounded-xl text-xs font-bold border border-[#DCE3EC] bg-[#F8F9FB] text-[#162A45] hover:bg-[#FFF3E8] transition-colors cursor-pointer">
                                    Sungai
                                </button>
                                <button type="button" id="btn-toggle-das" onclick="toggleDasLayer()"
                                        class="px-2.5 py-1 rounded-xl text-xs font-bold border border-[#DCE3EC] bg-[#F8F9FB] text-[#162A45] hover:bg-[#FFF3E8] transition-colors cursor-pointer">
                                    Layer DAS
                                </button>
                                @if(!empty($bwskHydrology['enabled']) && !empty($bwskHydrology['stations']))
                                    <button type="button" id="btn-toggle-pda" onclick="togglePdaMarkers()"
                                            class="px-2.5 py-1 rounded-xl text-xs font-bold border border-teal-700/30 bg-teal-600 text-white hover:bg-teal-700 transition-colors cursor-pointer">
                                        Pos Duga Air ({{ count($bwskHydrology['stations']) }})
                                    </button>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-span-2 grid grid-cols-3 gap-1.5 sm:contents">
                    <button type="button" id="btn-toggle-villages" onclick="toggleVillagePointsLayer()"
                            class="w-full sm:w-auto text-center px-2 sm:px-2.5 py-1.5 sm:py-1 rounded-xl text-xs font-bold border border-[#162A45]/30 bg-[#162A45] text-white hover:bg-[#1E3A5F] transition-colors cursor-pointer truncate">
                        Desa Banjir
                    </button>
                    <button type="button" id="btn-toggle-floods" onclick="toggleFloodMarkers()"
                            class="w-full sm:w-auto text-center px-2 sm:px-2.5 py-1.5 sm:py-1 rounded-xl text-xs font-bold border border-purple-700/30 bg-purple-600 text-white hover:bg-purple-700 transition-colors cursor-pointer truncate">
                        Banjir
                    </button>
                    <button type="button" id="btn-toggle-posko" onclick="togglePoskoMarkers()"
                            class="w-full sm:w-auto text-center px-2 sm:px-2.5 py-1.5 sm:py-1 rounded-xl text-xs font-bold border border-sky-700/30 bg-sky-600 text-white hover:bg-sky-700 transition-colors cursor-pointer truncate">
                        Posko
                    </button>
                </div>
                <button type="button" id="btn-route-nearest" onclick="toggleNearestPostRoute()" aria-pressed="false"
                        class="col-span-2 sm:col-span-1 w-full sm:w-auto text-center px-2.5 py-1.5 sm:py-1 rounded-xl text-xs font-bold border border-[#DCE3EC] bg-[#F8F9FB] text-[#162A45] hover:bg-[#FFF3E8] transition-colors cursor-pointer">
                    Rute Posko Terdekat
                </button>
            </div>
        </div>

        <!-- Kontainer Peta Proporsional (3/4 Lebar Desktop, Menyesuaikan Tinggi Panel Kanan) -->
        <div class="rounded-2xl overflow-hidden border border-[#E5E9F0] relative shadow-inner w-full h-[46dvh] min-h-[320px] md:h-[420px] lg:flex-1 lg:min-h-[400px]">
            <div id="public-map" class="w-full h-full"></div>

            <!-- Tombol Deteksi Lokasi Saya (GPS) 40px x 40px Tepat di Atas Kontrol Zoom (+ / -) -->
            <div class="absolute top-3 right-3 z-10 flex flex-col items-end pointer-events-auto">
                <button type="button" 
                        onclick="geolocateMe()" 
                        id="btn-lokasi-saya"
                        class="w-10 h-10 bg-white hover:bg-[#FFF3E8] text-[#162A45] border border-[#DCE3EC] rounded-xl shadow-md flex items-center justify-center transition-all duration-200 hover:scale-105 active:scale-95 cursor-pointer group outline-none"
                        title="Deteksi Lokasi Saya (GPS)">
                    <svg class="w-5 h-5 text-[#5A6B82] group-hover:text-[#162A45] transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-2.21 0-4 1.79-4 4s1.79 4 4 4 4-1.79 4-4-1.79-4-4-4zm8.94 3A8.994 8.994 0 0013 3.06V1h-2v2.06A8.994 8.994 0 003.06 11H1v2h2.06A8.994 8.994 0 0011 20.94V23h2v-2.06A8.994 8.994 0 0020.94 13H23v-2h-2.06zM12 19c-3.87 0-7-3.13-7-7s3.13-7 7-7 7 3.13 7 7-3.13 7-7 7z"/>
                    </svg>
                </button>
            </div>

            <!-- Banner Status Live GPS Melayang di Pojok Kiri Atas Peta (Seragam dengan Operator & BPBD) -->
            <div id="gps-auto-banner" class="hidden absolute top-3 left-3 right-16 max-w-md bg-white/95 backdrop-blur-md border border-[#DCE3EC] rounded-2xl px-3 py-2 shadow-md z-10 text-[11px] text-[#162A45] flex flex-wrap items-center gap-1.5">
                <svg class="w-3.5 h-3.5 text-[#F26513] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
                <span id="gps-auto-banner-text" class="flex-1 min-w-[140px] leading-snug font-semibold"></span>
                <a id="gps-auto-village-link" href="#" class="hidden px-2 py-1 rounded-lg bg-[#F26513] hover:bg-[#D9530A] text-white text-[11px] font-bold shrink-0 transition-colors">
                    Buka Info Desa →
                </a>
                <button type="button" id="btn-public-gps-watch" onclick="toggleLiveGpsTracking()"
                        title="Ikuti pergerakan posisi GPS secara otomatis saat bergerak"
                        class="px-2 py-1 rounded-lg bg-sky-100 hover:bg-sky-200 text-sky-800 text-[11px] font-bold shrink-0 cursor-pointer transition-colors inline-flex items-center gap-1">
                    <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.111 16.404a5.5 5.5 0 017.778 0M12 20h.01m-7.08-7.071c3.904-3.905 10.236-3.905 14.141 0M1.394 9.393c5.857-5.857 15.355-5.857 21.213 0"/>
                    </svg>
                    <span data-gps-watch-label>Ikuti Posisi</span>
                </button>
                <button type="button" onclick="stopPublicGpsAndHide()" aria-label="Tutup banner GPS" class="text-slate-400 hover:text-slate-700 p-0.5 rounded cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        </div>

        <!-- Panel Info Rute Evakuasi (Di Bawah Peta saat Rute Aktif) -->
        <div id="evac-route-panel" class="hidden w-full bg-sky-50/70 border border-sky-200 rounded-2xl p-3 text-xs space-y-1.5">
            <div class="flex items-start justify-between gap-2">
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-sky-700">Rute Evakuasi Jalan Nyata</span>
                <button type="button" onclick="clearEvacRoute()" aria-label="Tutup panel rute" class="text-slate-400 hover:text-slate-700 p-0.5 rounded cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <p id="evac-route-target" class="font-extrabold text-[#162A45] leading-snug"></p>
            <p id="evac-route-origin" class="hidden text-[11px] font-semibold text-slate-600"></p>
            <p id="evac-route-meta" class="font-semibold text-sky-700"></p>
            <div id="evac-route-sikon" class="hidden rounded-xl border px-2.5 py-1.5 text-[11px] font-semibold leading-snug"></div>
            <div id="evac-route-choices" class="hidden rounded-xl bg-white/90 border border-sky-200/80 px-2.5 py-2 space-y-1.5">
                <p class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500">Pilihan Posko Terdekat (Jarak Jalan)</p>
                <div id="evac-route-choices-list" class="flex flex-wrap gap-1.5"></div>
            </div>
            <div class="flex flex-wrap items-center gap-1.5 pt-1 border-t border-sky-200/70">
                <button type="button" id="btn-sim-evac" onclick="toggleEvacSimulation()"
                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-[#162A45] hover:bg-[#1E3A5F] text-white text-[11px] font-bold transition-colors cursor-pointer">
                    <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5.25 5.653c0-.856.917-1.398 1.667-.986l11.54 6.348a1.125 1.125 0 010 1.971l-11.54 6.347a1.125 1.125 0 01-1.667-.985V5.653z"/></svg>
                    <span data-sim-label>Simulasi Gerak</span>
                </button>
                <button type="button" id="btn-live-gps" onclick="toggleLiveGpsTracking()"
                        class="px-2.5 py-1 rounded-lg bg-sky-100 hover:bg-sky-200 text-sky-800 text-[11px] font-bold transition-colors cursor-pointer inline-flex items-center gap-1">
                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.111 16.404a5.5 5.5 0 017.778 0M12 20h.01m-7.08-7.071c3.904-3.905 10.236-3.905 14.141 0M1.394 9.393c5.857-5.857 15.355-5.857 21.213 0"/>
                    </svg>
                    <span data-gps-watch-label>Ikuti Posisi</span>
                </button>
                <a id="evac-gmaps-link"
                   href="https://www.google.com/maps/dir/?api=1&destination=1.363290,109.325049&travelmode=driving&dir_action=navigate"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold transition-colors inline-flex items-center gap-1 whitespace-nowrap">
                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                    </svg>
                    <span>Rute Google Maps ↗</span>
                </a>
                <a id="evac-streetview-link"
                   href="https://www.google.com/maps/search/?api=1&query=1.363290,109.325049"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="px-2.5 py-1 rounded-lg bg-[#0F766E] hover:bg-[#0D9488] text-white text-[11px] font-bold transition-colors inline-flex items-center gap-1 whitespace-nowrap">
                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                    <span>Google Maps &amp; 360° ↗</span>
                </a>
            </div>
        </div>

        <!-- Legenda & Keterangan Peta (Di Bawah Peta, Bebas Halangan Popup) -->
        <div id="map-legend" class="w-full bg-[#F8F9FB] border border-[#E5E9F0] rounded-2xl p-2.5 sm:p-3 space-y-2 text-[11px] font-semibold text-[#162A45]">
            <div class="flex flex-wrap items-center gap-1.5">
                <span class="w-full sm:w-auto sm:flex-auto flex flex-wrap items-center justify-between gap-x-1.5 sm:gap-x-2 gap-y-1 px-2 sm:px-2.5 py-1.5 rounded-lg bg-white border border-[#E5E9F0] text-[10px] sm:text-[11px]" title="Penanda desa yang pernah terdampak banjir (Rekap BPBD 2017–Sekarang)">
                    <span>Pin Desa Banjir (<span id="legend-village-count">124</span>):</span>
                    <span class="inline-flex items-center gap-1.5 sm:gap-2">
                        <span class="inline-flex items-center gap-0.5 sm:gap-1"><span class="w-2 h-2 sm:w-2.5 sm:h-2.5 rounded-full bg-red-600 border border-white ring-1 ring-red-700/40 inline-block"></span>&ge;5th</span>
                        <span class="inline-flex items-center gap-0.5 sm:gap-1"><span class="w-2 h-2 sm:w-2.5 sm:h-2.5 rounded-full bg-orange-600 border border-white ring-1 ring-orange-700/40 inline-block"></span>3–4th</span>
                        <span class="inline-flex items-center gap-0.5 sm:gap-1"><span class="w-2 h-2 sm:w-2.5 sm:h-2.5 rounded-full bg-yellow-500 border border-white ring-1 ring-yellow-700/40 inline-block"></span>1–2th</span>
                    </span>
                </span>
                <span class="flex-auto inline-flex items-center justify-center gap-1.5 px-2.5 py-1 rounded-lg bg-white border border-[#E5E9F0] whitespace-nowrap">
                    <span class="w-2.5 h-2.5 rounded-full bg-purple-600 ring-2 ring-purple-300 shadow-sm shrink-0"></span>
                    <span>Banjir Terverifikasi (<span id="legend-flood-count">0</span>)</span>
                </span>
                <span class="flex-auto inline-flex items-center justify-center gap-1.5 px-2.5 py-1 rounded-lg bg-white border border-[#E5E9F0] whitespace-nowrap">
                    <span class="w-2.5 h-2.5 rounded-full bg-sky-600 shadow-sm shrink-0"></span>
                    <span>Posko (<span id="legend-posko-count">0</span>)</span>
                </span>
                @if(!empty($bwskHydrology['enabled']) && !empty($bwskHydrology['stations']))
                    <span class="flex-auto inline-flex items-center justify-center gap-1.5 px-2.5 py-1 rounded-lg bg-white border border-[#E5E9F0] whitespace-nowrap">
                        <span class="w-2.5 h-2.5 rounded-full bg-teal-600 border border-white shadow-sm shrink-0"></span>
                        <span>Pos Duga Air ({{ count($bwskHydrology['stations']) }})</span>
                    </span>
                @endif
                <span id="legend-scale-items" class="flex-auto inline-flex flex-wrap items-center justify-center gap-1.5">
                    <span class="w-full inline-flex items-center justify-center px-2.5 py-1 rounded-lg bg-white border border-[#E5E9F0] text-[10.5px] font-semibold text-[#5A6B82]">Layer kerawanan nonaktif</span>
                </span>
            </div>
            <p id="legend-note" class="text-[11px] font-normal text-[#5A6B82] leading-snug">
                Aktifkan Raster ML, KRB BPBD, atau Riwayat Banjir melalui menu Layer Analisis. Klik titik atau wilayah desa untuk detail.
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

        <!-- Kanan (1/4): Panel Ramalan Cuaca Real-Time + Ringkasan Kerawanan & Laporan Desa -->
        <aside class="lg:col-span-4 xl:col-span-3 flex flex-col gap-3">
            @php
                $nowcastStatus = $kalbarNowcast['status'] ?? 'kondusif';
            @endphp
            @if($selectedVillage)
                @php
                    $lw = $selectedVillage->latestWeather;
                    $isLiveWeather = ! empty($realtimeForecast['is_live']);
                    $isWeatherStale = ! $isLiveWeather && ! empty($weatherMeta['is_stale']);
                    $forecastWib = $weatherMeta['forecast_time_wib'] ?? null;
                    $fetchedWib = $weatherMeta['fetched_at_wib'] ?? null;
                    $displayWeatherText = \App\Services\BmkgWeatherService::friendlyConditionLabel($lw->weather_condition ?? null);
                    $tempC = $lw && $lw->temperature_c !== null ? round((float) $lw->temperature_c) : null;
                    $humPct = $lw && $lw->humidity_pct !== null ? (int) $lw->humidity_pct : null;
                    $todaySlots = $realtimeForecast['today_slots'] ?? [];

                    $vh = $selectedFloodHistory ?? $selectedVillage->combinedFloodHistory();
                    $histCount = (int) ($vh['count'] ?? 0);
                    $histYears = is_array($vh['years'] ?? null) ? $vh['years'] : [];
                    $histLatest = $vh['latest_year'] ?? null;
                    $histSource = (string) ($vh['source_label'] ?? 'Arsip BPBD 2017–2025');
                    $histTypes = $selectedVillage->bpbd_flood_types;
                    $histCatSuffix = $histCount >= 5
                        ? 'Langganan Banjir'
                        : ($histCount >= 3 ? 'Sering Banjir' : ($histCount >= 1 ? 'Pernah Banjir' : ''));
                    $histBadge = $histCount >= 5
                        ? 'bg-red-100 text-red-800 border-red-200'
                        : ($histCount >= 3 ? 'bg-amber-100 text-amber-800 border-amber-200' : 'bg-sky-50 text-sky-800 border-sky-200');
                @endphp

                <!-- Panel Kanan 1: Ramalan Cuaca Real-Time Per Desa (BMKG) -->
                @php
                    $weatherProvider = $realtimeForecast['provider'] ?? null;
                @endphp
                <div id="sidebar-weather-card"
                     data-weather-village-id="{{ $weatherReferenceVillageId ?? $selectedVillage->id }}"
                     data-weather-is-live="{{ $isLiveWeather ? '1' : '0' }}"
                     class="bg-white border border-[#E5E9F0] rounded-2xl p-3.5 shadow-xs space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-1.5 min-w-0">
                            <span class="w-2 h-2 rounded-full bg-sky-500 shrink-0"></span>
                            <h2 class="text-xs font-extrabold text-[#162A45] truncate">Ramalan Cuaca Real-Time</h2>
                        </div>
                        @if($isLiveWeather && $weatherProvider === 'open_meteo')
                            <span id="sidebar-weather-badge" class="inline-flex items-center gap-1 text-[11px] font-extrabold px-2 py-0.5 rounded-full border bg-sky-50 text-sky-700 border-sky-200 shrink-0">
                                <span class="w-1.5 h-1.5 rounded-full bg-sky-500"></span>
                                <span>Live Open-Meteo</span>
                            </span>
                        @elseif($isLiveWeather)
                            <span id="sidebar-weather-badge" class="inline-flex items-center gap-1 text-[11px] font-extrabold px-2 py-0.5 rounded-full border bg-emerald-50 text-emerald-700 border-emerald-200 shrink-0">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                <span>Live BMKG</span>
                            </span>
                        @else
                            <span id="sidebar-weather-badge" class="text-[11px] font-bold px-2 py-0.5 rounded-full border shrink-0 {{ $isWeatherStale ? 'bg-amber-50 text-amber-800 border-amber-200' : 'bg-[#F8F9FB] text-[#162A45] border-[#DCE3EC]' }}">
                                {{ $isWeatherStale ? 'Arsip Lokal' : 'BMKG' }}
                            </span>
                        @endif
                    </div>

                    <div class="rounded-2xl bg-[#F8F9FB] border border-[#E5E9F0] p-2.5 space-y-1">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <span class="text-[11px] font-semibold text-[#5A6B82] block truncate">Desa {{ $selectedVillage->name }}</span>
                                <p id="sidebar-weather-cond" class="text-sm font-extrabold text-[#162A45] leading-snug">
                                    @if($lw)
                                        {{ $displayWeatherText }}
                                    @else
                                        Data cuaca belum tersedia
                                    @endif
                                </p>
                            </div>
                            <span id="sidebar-weather-temp" class="text-xl font-black text-[#162A45] leading-none shrink-0">{{ $tempC !== null ? $tempC . '°C' : '' }}</span>
                        </div>
                        <div id="sidebar-weather-metrics" class="flex flex-wrap items-center gap-x-2.5 gap-y-0.5 text-[11px] font-semibold text-[#5A6B82] {{ $lw ? '' : 'hidden' }}">
                            <span>Hujan: <strong id="sidebar-weather-rain" class="text-[#162A45]">{{ $lw ? number_format((float) $lw->rainfall_mm, 1) . ' mm' : '-' }}</strong></span>
                            <span id="sidebar-weather-hum-wrap" class="{{ $humPct !== null ? '' : 'hidden' }}">Kelembapan: <strong id="sidebar-weather-hum" class="text-[#162A45]">{{ $humPct !== null ? $humPct . '%' : '-' }}</strong></span>
                        </div>
                        <p id="sidebar-weather-time" class="text-[11px] text-[#5A6B82] {{ ($fetchedWib || $forecastWib) ? '' : 'hidden' }}">
                            {{ $fetchedWib ? 'Diperbarui ' . $fetchedWib : ($forecastWib ? 'Slot ' . $forecastWib : '') }}
                        </p>
                    </div>

                    <div id="sidebar-weather-slots-wrap" class="space-y-1 {{ !empty($todaySlots) ? '' : 'hidden' }}">
                        <span class="text-[11px] font-bold text-[#5A6B82] block px-0.5">Prakiraan Hari Ini (Per 3 Jam)</span>
                        <div id="sidebar-weather-slots" class="grid grid-cols-2 gap-1.5">
                            @foreach($todaySlots as $slot)
                                <div class="rounded-xl px-2 py-1.5 border text-center {{ !empty($slot['is_current']) ? 'bg-sky-50/80 border-sky-200' : 'bg-[#F8F9FB] border-[#E5E9F0]' }}">
                                    <span class="block text-[11px] font-extrabold {{ !empty($slot['is_current']) ? 'text-sky-700' : 'text-[#162A45]' }}">
                                        {{ $slot['time_wib'] }}
                                    </span>
                                    <span class="block text-[11px] font-semibold text-[#162A45]/85 truncate" title="{{ $slot['friendly_condition'] }}">
                                        {{ $slot['friendly_condition'] }}
                                    </span>
                                    <span class="block text-[11px] text-[#5A6B82] font-medium">
                                        {{ $slot['temperature_c'] !== null ? round((float) $slot['temperature_c']) . '°' : '-' }} · {{ number_format((float) $slot['rainfall_mm'], 1) }}mm
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    @if($selectedVillage->is_coastal && !empty($coastalTide))
                        @php
                            $tideBadgeCls = match($coastalTide['status_code'] ?? 'normal') {
                                'tinggi' => 'bg-red-50 text-red-700 border-red-200',
                                'menengah' => 'bg-sky-50 text-sky-700 border-sky-200',
                                default => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                            };
                            $tideMinH = max(0.0, (float) ($coastalTide['datum']['lat_m'] ?? 0.4) - 0.1);
                            $tideMaxH = max($tideMinH + 0.5, (float) ($coastalTide['datum']['hat_m'] ?? 2.5));
                        @endphp
                        <div class="rounded-2xl bg-[#F8F9FB] border border-[#E5E9F0] p-2.5 space-y-1">
                            <div class="flex items-center justify-between gap-1.5 text-[11px]">
                                <span class="font-bold text-[#162A45] truncate">Pasang Surut · Ina-Tide BIG ({{ $coastalTide['station_code'] }})</span>
                                <span class="px-1.5 py-0.5 rounded-full text-[11px] font-extrabold border shrink-0 {{ $tideBadgeCls }}">
                                    {{ $coastalTide['status_label'] }}
                                </span>
                            </div>
                            <p class="text-[11px] text-[#162A45]/85">
                                Air: <strong>{{ number_format((float) $coastalTide['current_height_m'], 2, ',', '.') }} m</strong>
                                @if(!empty($coastalTide['peak_high']['time_wib']))
                                    · Puncak {{ $coastalTide['peak_high']['time_wib'] }}
                                @endif
                            </p>
                            <div class="flex items-center gap-1.5 pt-0.5">
                                <button type="button"
                                        onclick="document.getElementById('big-tide-24h-box')?.classList.toggle('hidden')"
                                        class="px-2 py-0.5 rounded-lg bg-white hover:bg-[#FFF3E8] border border-[#DCE3EC] text-[#162A45] text-[11px] font-bold transition-colors cursor-pointer">
                                    Kurva 24 Jam
                                </button>
                                <a href="{{ $coastalTide['source_url'] ?? 'https://srgi.big.go.id/tides' }}"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="px-2 py-0.5 rounded-lg bg-white hover:bg-sky-50 border border-sky-200 text-sky-700 text-[11px] font-bold transition-colors">
                                    BIG ↗
                                </a>
                            </div>
                            <div id="big-tide-24h-box" class="hidden pt-1 space-y-1">
                                <div class="bg-white border border-[#E5E9F0] rounded-xl p-2">
                                    <div class="h-11 flex items-end gap-[2px]">
                                        @foreach(($coastalTide['hourly_24h'] ?? []) as $slot)
                                            @php
                                                $hVal = (float) ($slot['height_m'] ?? 0);
                                                $pct = max(12, min(100, (int) round((($hVal - $tideMinH) / ($tideMaxH - $tideMinH)) * 100)));
                                                $barCls = ! empty($slot['is_current'])
                                                    ? 'bg-[#162A45]'
                                                    : (! empty($slot['is_peak']) ? 'bg-amber-500' : 'bg-sky-500/80');
                                            @endphp
                                            <div title="{{ $slot['hour_label'] }} WIB: {{ number_format($hVal, 2, ',', '.') }} m"
                                                 class="flex-1 rounded-t-xs {{ $barCls }}"
                                                 style="height: {{ $pct }}%"></div>
                                        @endforeach
                                    </div>
                                    <div class="flex justify-between text-[11px] text-[#5A6B82] font-semibold mt-1 whitespace-nowrap">
                                        <span>00</span><span>06</span><span>12</span><span>18</span><span>23 WIB</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @elseif($selectedVillage->is_coastal)
                        <p class="text-[11px] text-[#5A6B82] px-0.5 leading-snug">
                            Wilayah pesisir — pantau pasang surut laut saat hujan lebat.
                        </p>
                    @endif

                    @if(!empty($lstmForecast['horizons']))
                        @php
                            $lfPubCode = strtolower((string) ($lstmForecast['overall_status_code'] ?? 'normal'));
                            $lfPubBadge = match($lfPubCode) {
                                'awas' => 'bg-red-50 text-red-700 border-red-200',
                                'siaga' => 'bg-orange-50 text-orange-700 border-orange-200',
                                'waspada' => 'bg-amber-50 text-amber-800 border-amber-200',
                                default => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                            };
                        @endphp
                        <div class="rounded-2xl bg-[#F8F9FB] border border-[#E5E9F0] p-2.5 space-y-1.5">
                            <div class="flex items-center justify-between gap-1.5 text-[11px]">
                                <span class="font-bold text-[#162A45] truncate">Banjir Kiriman 3 Hari (LSTM · GloFAS)</span>
                                <span class="px-1.5 py-0.5 rounded-full text-[11px] font-extrabold border uppercase shrink-0 {{ $lfPubBadge }}">
                                    {{ strtoupper($lfPubCode) }}
                                </span>
                            </div>
                            <div class="grid grid-cols-3 gap-1 text-center text-[11px]">
                                @foreach($lstmForecast['horizons'] as $hz)
                                    @php
                                        $hCls = match(strtolower((string) ($hz['status_code'] ?? 'normal'))) {
                                            'awas' => 'bg-red-50 border-red-200 text-red-700',
                                            'siaga' => 'bg-orange-50 border-orange-200 text-orange-700',
                                            'waspada' => 'bg-amber-50 border-amber-200 text-amber-800',
                                            default => 'bg-white border-[#E5E9F0] text-[#162A45]',
                                        };
                                    @endphp
                                    <div class="rounded-lg border px-1 py-1 {{ $hCls }}">
                                        <span class="font-extrabold block">{{ $hz['horizon_label'] }}</span>
                                        <span class="font-bold uppercase">{{ $hz['status_code'] }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div class="pt-2 border-t border-[#E5E9F0] space-y-1.5">
                        <div class="flex items-center justify-between gap-2 text-[11px]">
                            <span class="text-[#5A6B82] font-bold">Peringatan Dini Kalbar</span>
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-extrabold border shrink-0 {{ $nowcastStatus === 'peringatan' ? 'bg-red-50 text-red-700 border-red-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200' }}">
                                {{ $nowcastStatus === 'peringatan' ? 'Peringatan Dini' : ($nowcastStatus === 'offline' ? 'Rujuk BMKG' : 'Kondusif') }}
                            </span>
                        </div>
                        <div class="grid grid-cols-2 gap-2 text-[11px]">
                            <a href="https://stamet-singkawang.bmkg.go.id/#prakiraan-cuaca"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="w-full min-h-[38px] px-2.5 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-bold shadow-xs hover:shadow-md hover:-translate-y-[1px] active:translate-y-0 transition-all inline-flex items-center justify-center gap-1 text-center leading-tight">
                                <span>Stamet BMKG</span>
                                <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                                </svg>
                            </a>
                            <button type="button"
                                    onclick="openHimawariModal()"
                                    class="w-full min-h-[38px] px-2.5 py-2 rounded-xl bg-[#162A45] hover:bg-[#1E3A5F] text-white font-bold shadow-xs hover:shadow-md hover:-translate-y-[1px] active:translate-y-0 transition-all cursor-pointer inline-flex items-center justify-center gap-1 text-center leading-tight">
                                <span>Satelit Himawari</span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Panel Kanan 2: Laporan Warga Aktif & KRB Resmi BPBD (Ringkas agar Tinggi Peta Proporsional) -->
                <div class="bg-white border border-[#E5E9F0] rounded-3xl p-3.5 shadow-sm flex-1 flex flex-col justify-between gap-2.5">
                    <div class="space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <span class="text-[11px] font-extrabold text-[#162A45] block">Laporan Warga Aktif</span>
                                <span class="text-[11px] text-[#5A6B82] block truncate">Diverifikasi perangkat desa</span>
                            </div>
                            <span class="px-2.5 py-1 rounded-xl bg-red-50 border border-red-100 text-red-600 text-xs font-extrabold shrink-0">
                                {{ $verifiedReportsCount }} Laporan
                            </span>
                        </div>

                        @if($selectedVillage->krb_bahaya_kelas)
                            <div class="rounded-xl bg-[#F8F9FB] border border-[#E5E9F0] px-2.5 py-2 space-y-0.5 text-[11px]">
                                <span class="font-bold text-[#5A6B82] block">KRB Resmi BPBD 2024–2028</span>
                                <p class="font-bold text-[#162A45] uppercase leading-snug">
                                    Bahaya {{ $selectedVillage->krb_bahaya_kelas }} · Kapasitas {{ $selectedVillage->krb_kapasitas_kelas ?? '-' }} · Risiko {{ $selectedVillage->krb_risiko_kelas ?? '-' }}
                                </p>
                            </div>
                        @endif
                    </div>

                    <div class="pt-2 border-t border-[#E5E9F0] grid grid-cols-2 gap-1.5 text-[11px]">
                        <a href="{{ route('panduan.index') }}"
                           class="inline-flex items-center justify-center px-2 py-1.5 rounded-xl bg-[#F8F9FB] hover:bg-[#FFF3E8] text-[#162A45] hover:text-[#EA580C] border border-[#DCE3EC] hover:border-[#FDBA74]/70 font-bold transition-colors text-center">
                            Panduan Siaga →
                        </a>
                        <a href="{{ route('posko.index') }}"
                           class="inline-flex items-center justify-center px-2 py-1.5 rounded-xl bg-[#F8F9FB] hover:bg-sky-50 text-sky-700 border border-sky-200/80 font-bold transition-colors text-center">
                            Semua Posko →
                        </a>
                    </div>
                </div>
            @else
                @php
                    $kabSummary = $kabupatenSummary ?? [
                        'districts_count' => $districts->count(),
                        'villages_count' => $villages->count(),
                        'flooded_villages_count' => 0,
                        'high_risk_villages_count' => 0,
                        'active_reports_count' => 0,
                        'active_posts_count' => 0,
                        'latest_weather' => null,
                    ];
                    $genWeather = $kabSummary['latest_weather'] ?? null;
                    $isKabLiveWeather = ! empty($realtimeForecast['is_live']);
                    $kabTodaySlots = $realtimeForecast['today_slots'] ?? [];
                    $kabConditionText = \App\Services\BmkgWeatherService::friendlyConditionLabel($genWeather['weather_condition'] ?? null);
                    $kabTempC = isset($genWeather['temperature_c']) && $genWeather['temperature_c'] !== null ? round((float) $genWeather['temperature_c']) : null;
                    $kabHumPct = isset($genWeather['humidity_pct']) && $genWeather['humidity_pct'] !== null ? (int) $genWeather['humidity_pct'] : null;
                    $kabFetchedWib = $genWeather['fetched_at_wib'] ?? null;
                    $kabForecastWib = $genWeather['forecast_time_wib'] ?? null;
                @endphp

                <!-- Panel Kanan 1 (Overview Kab. Sambas): Ramalan Cuaca Real-Time (BMKG) -->
                @php
                    $kabWeatherProvider = $realtimeForecast['provider'] ?? null;
                @endphp
                <div id="sidebar-weather-card"
                     data-weather-village-id="{{ $weatherReferenceVillageId ?? '' }}"
                     data-weather-is-live="{{ $isKabLiveWeather ? '1' : '0' }}"
                     class="bg-white border border-[#E5E9F0] rounded-3xl p-3.5 shadow-sm space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-1.5 min-w-0">
                            <span class="w-2 h-2 rounded-full bg-sky-500 shrink-0"></span>
                            <h2 class="text-xs font-extrabold text-[#162A45] truncate">Ramalan Cuaca Real-Time</h2>
                        </div>
                        @if($isKabLiveWeather && $kabWeatherProvider === 'open_meteo')
                            <span id="sidebar-weather-badge" class="inline-flex items-center gap-1 text-[11px] font-extrabold px-2 py-0.5 rounded-full border bg-sky-50 text-sky-700 border-sky-200 shrink-0">
                                <span class="w-1.5 h-1.5 rounded-full bg-sky-500"></span>
                                <span>Live Open-Meteo</span>
                            </span>
                        @elseif($isKabLiveWeather)
                            <span id="sidebar-weather-badge" class="inline-flex items-center gap-1 text-[11px] font-extrabold px-2 py-0.5 rounded-full border bg-emerald-50 text-emerald-700 border-emerald-200 shrink-0">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                <span>Live BMKG</span>
                            </span>
                        @else
                            <span id="sidebar-weather-badge" class="px-2 py-0.5 rounded-full text-[11px] font-extrabold border shrink-0 {{ $nowcastStatus === 'peringatan' ? 'bg-red-50 text-red-700 border-red-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200' }}">
                                {{ $nowcastStatus === 'peringatan' ? 'Peringatan Dini' : ($nowcastStatus === 'offline' ? 'Rujuk BMKG' : 'Kondusif') }}
                            </span>
                        @endif
                    </div>

                    <div class="rounded-2xl bg-[#F8F9FB] border border-[#E5E9F0] p-2.5 space-y-1">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <span class="text-[11px] font-semibold text-[#5A6B82] block truncate">Pusat Kab. Sambas</span>
                                <p id="sidebar-weather-cond" class="text-sm font-extrabold text-[#162A45] leading-snug">
                                    @if(!empty($genWeather))
                                        {{ $kabConditionText }}
                                    @else
                                        Pemantauan regional aktif
                                    @endif
                                </p>
                            </div>
                            <span id="sidebar-weather-temp" class="text-xl font-black text-[#162A45] leading-none shrink-0">{{ $kabTempC !== null ? $kabTempC . '°C' : '' }}</span>
                        </div>
                        <div id="sidebar-weather-metrics" class="flex flex-wrap items-center gap-x-2.5 gap-y-0.5 text-[11px] font-semibold text-[#5A6B82] {{ !empty($genWeather) ? '' : 'hidden' }}">
                            <span>Hujan: <strong id="sidebar-weather-rain" class="text-[#162A45]">{{ !empty($genWeather) ? number_format((float) ($genWeather['rainfall_mm'] ?? 0), 1) . ' mm' : '-' }}</strong></span>
                            <span id="sidebar-weather-hum-wrap" class="{{ $kabHumPct !== null ? '' : 'hidden' }}">Kelembapan: <strong id="sidebar-weather-hum" class="text-[#162A45]">{{ $kabHumPct !== null ? $kabHumPct . '%' : '-' }}</strong></span>
                        </div>
                        <p id="sidebar-weather-time" class="text-[11px] text-[#5A6B82] {{ ($kabFetchedWib || $kabForecastWib) ? '' : 'hidden' }}">
                            {{ $kabFetchedWib ? 'Diperbarui ' . $kabFetchedWib : ($kabForecastWib ? 'Slot ' . $kabForecastWib : '') }}
                        </p>
                    </div>

                    <div id="sidebar-weather-slots-wrap" class="space-y-1 {{ !empty($kabTodaySlots) ? '' : 'hidden' }}">
                        <span class="text-[11px] font-bold text-[#5A6B82] block px-0.5">Prakiraan Hari Ini (Per 3 Jam)</span>
                        <div id="sidebar-weather-slots" class="grid grid-cols-2 gap-1.5">
                            @foreach($kabTodaySlots as $slot)
                                <div class="rounded-xl px-2 py-1.5 border text-center {{ !empty($slot['is_current']) ? 'bg-sky-50/80 border-sky-200' : 'bg-[#F8F9FB] border-[#E5E9F0]' }}">
                                    <span class="block text-[11px] font-extrabold {{ !empty($slot['is_current']) ? 'text-sky-700' : 'text-[#162A45]' }}">
                                        {{ $slot['time_wib'] }}
                                    </span>
                                    <span class="block text-[11px] font-semibold text-[#162A45]/85 truncate" title="{{ $slot['friendly_condition'] }}">
                                        {{ $slot['friendly_condition'] }}
                                    </span>
                                    <span class="block text-[11px] text-[#5A6B82] font-medium">
                                        {{ $slot['temperature_c'] !== null ? round((float) $slot['temperature_c']) . '°' : '-' }} · {{ number_format((float) $slot['rainfall_mm'], 1) }}mm
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    @if(!empty($coastalTide))
                        <div class="rounded-2xl bg-[#F8F9FB] border border-[#E5E9F0] p-2.5 space-y-0.5">
                            <span class="text-[11px] font-bold text-[#5A6B82] block">Pasang Surut Muara Pemangkat (Ina-Tide BIG {{ $coastalTide['station_code'] }})</span>
                            <p class="text-xs font-extrabold text-[#0A3C55]">
                                {{ number_format((float) $coastalTide['current_height_m'], 2, ',', '.') }} m
                                <span class="text-[11px] font-semibold text-[#5A6B82]">· {{ $coastalTide['status_label'] }}</span>
                            </p>
                        </div>
                    @endif

                    @if(!empty($lstmForecast['horizons']))
                        @php
                            $lfPubCode = strtolower((string) ($lstmForecast['overall_status_code'] ?? 'normal'));
                            $lfPubBadge = match($lfPubCode) {
                                'awas' => 'bg-red-50 text-red-700 border-red-200',
                                'siaga' => 'bg-orange-50 text-orange-700 border-orange-200',
                                'waspada' => 'bg-amber-50 text-amber-800 border-amber-200',
                                default => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                            };
                        @endphp
                        <div class="rounded-2xl bg-[#F8F9FB] border border-[#E5E9F0] p-2.5 space-y-1.5">
                            <div class="flex items-center justify-between gap-1.5 text-[11px]">
                                <span class="font-bold text-[#162A45] truncate">Banjir Kiriman 3 Hari (LSTM · GloFAS)</span>
                                <span class="px-1.5 py-0.5 rounded-full text-[11px] font-extrabold border uppercase shrink-0 {{ $lfPubBadge }}">
                                    {{ strtoupper($lfPubCode) }}
                                </span>
                            </div>
                            <div class="grid grid-cols-3 gap-1 text-center text-[11px]">
                                @foreach($lstmForecast['horizons'] as $hz)
                                    @php
                                        $hCls = match(strtolower((string) ($hz['status_code'] ?? 'normal'))) {
                                            'awas' => 'bg-red-50 border-red-200 text-red-700',
                                            'siaga' => 'bg-orange-50 border-orange-200 text-orange-700',
                                            'waspada' => 'bg-amber-50 border-amber-200 text-amber-800',
                                            default => 'bg-white border-[#E5E9F0] text-[#162A45]',
                                        };
                                    @endphp
                                    <div class="rounded-lg border px-1 py-1 {{ $hCls }}">
                                        <span class="font-extrabold block">{{ $hz['horizon_label'] }}</span>
                                        <span class="font-bold uppercase">{{ $hz['status_code'] }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div class="pt-2 border-t border-[#E5E9F0] space-y-1.5">
                        <div class="flex items-center justify-between gap-2 text-[11px]">
                            <span class="text-[#5A6B82] font-bold">Peringatan Dini Kalbar</span>
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-extrabold border shrink-0 {{ $nowcastStatus === 'peringatan' ? 'bg-red-50 text-red-700 border-red-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200' }}">
                                {{ $nowcastStatus === 'peringatan' ? 'Peringatan Dini' : ($nowcastStatus === 'offline' ? 'Rujuk BMKG' : 'Kondusif') }}
                            </span>
                        </div>
                        <div class="grid grid-cols-2 gap-2 text-[11px]">
                            <a href="https://stamet-singkawang.bmkg.go.id/#prakiraan-cuaca"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="w-full min-h-[38px] px-2.5 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-bold shadow-xs hover:shadow-md hover:-translate-y-[1px] active:translate-y-0 transition-all inline-flex items-center justify-center gap-1 text-center leading-tight">
                                <span>Stamet BMKG</span>
                                <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                                </svg>
                            </a>
                            <button type="button"
                                    onclick="openHimawariModal()"
                                    class="w-full min-h-[38px] px-2.5 py-2 rounded-xl bg-[#162A45] hover:bg-[#1E3A5F] text-white font-bold shadow-xs hover:shadow-md hover:-translate-y-[1px] active:translate-y-0 transition-all cursor-pointer inline-flex items-center justify-center gap-1 text-center leading-tight">
                                <span>Satelit Himawari</span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Panel Kanan 2 (Overview Kab. Sambas): Ringkasan Siaga Kabupaten (Kartu Putih Seragam) -->
                <div class="bg-white border border-[#E5E9F0] rounded-3xl p-3.5 shadow-sm flex-1 flex flex-col justify-between gap-2.5">
                    <div class="space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-extrabold text-[#162A45]">Siaga Kab. Sambas</span>
                            <span class="text-[11px] text-[#5A6B82] font-semibold">{{ $kabSummary['districts_count'] }} Kec · {{ $kabSummary['villages_count'] }} Desa</span>
                        </div>
                        <div class="grid grid-cols-2 gap-1.5">
                            <div class="rounded-xl bg-[#F8F9FB] p-2 border border-[#E5E9F0]">
                                <span class="text-[11px] text-[#5A6B82] block">Pernah Banjir</span>
                                <span class="text-sm font-extrabold text-[#162A45]">{{ $kabSummary['flooded_villages_count'] }} Desa</span>
                            </div>
                            <div class="rounded-xl bg-red-50/70 p-2 border border-red-200/70">
                                <span class="text-[11px] text-red-700 block">ML Tinggi</span>
                                <span class="text-sm font-extrabold text-red-700">{{ $kabSummary['high_risk_villages_count'] }} Desa</span>
                            </div>
                            <div class="rounded-xl bg-[#F8F9FB] p-2 border border-[#E5E9F0]">
                                <span class="text-[11px] text-[#5A6B82] block">Laporan Aktif</span>
                                <span class="text-sm font-extrabold text-red-600">{{ $kabSummary['active_reports_count'] }} Laporan</span>
                            </div>
                            <div class="rounded-xl bg-sky-50/70 p-2 border border-sky-200/70">
                                <span class="text-[11px] text-sky-700 block">Posko Aktif</span>
                                <span class="text-sm font-extrabold text-sky-700">{{ $kabSummary['active_posts_count'] }} Posko</span>
                            </div>
                        </div>
                    </div>
                    <div class="pt-2 border-t border-[#E5E9F0] text-[11px] text-[#5A6B82] space-y-2">
                        <div>
                            <p class="font-bold text-[#162A45]">Pusdalops BPBD Kab. Sambas</p>
                            <p>WA/Telp: <span class="font-mono font-bold text-[#162A45]">0821-4930-0028</span> · VHF <span class="font-mono font-semibold text-[#162A45]">145,100</span></p>
                        </div>
                        <div class="grid grid-cols-2 gap-1.5 text-[11px]">
                            <a href="{{ route('panduan.index') }}" class="inline-flex items-center justify-center px-2 py-1.5 rounded-xl bg-[#F8F9FB] hover:bg-[#FFF3E8] text-[#162A45] hover:text-[#EA580C] border border-[#DCE3EC] hover:border-[#FDBA74]/70 font-bold transition-colors">
                                Panduan Siaga →
                            </a>
                            <a href="{{ route('posko.index') }}" class="inline-flex items-center justify-center px-2 py-1.5 rounded-xl bg-[#F8F9FB] hover:bg-sky-50 text-sky-700 border border-sky-200/80 font-bold transition-colors">
                                Semua Posko →
                            </a>
                        </div>
                    </div>
                </div>
            @endif
        </aside>
    </section>

    <!-- 3. PANEL DETAIL KERAWANAN, PANDUAN KEWASPADAAN & POSKO DI BAWAH PETA -->
    @if($selectedVillage)
        <section class="space-y-4">
            <!-- Baris 1: 1. Kerawanan Spasial (ML) & Riwayat Banjir (Seimbang Kiri-Kanan) -->
            <div class="bg-white border border-[#E5E9F0] rounded-3xl p-4 sm:p-5 shadow-2xs grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-0 lg:divide-x lg:divide-[#E5E9F0] items-stretch">
                <div class="lg:col-span-7 lg:pr-6 flex flex-col justify-between gap-3">
                    <div class="space-y-1.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="inline-flex items-center gap-2 text-xs font-extrabold text-[#162A45]">
                                <span class="w-5 h-5 rounded-md bg-[#162A45] text-white text-[11px] font-extrabold inline-flex items-center justify-center shrink-0">1</span>
                                <span>Kerawanan Spasial (ML)</span>
                            </span>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold border {{ $badgeColor }} uppercase shrink-0">
                                {{ $selectedVillage->susceptibility_level }}
                            </span>
                        </div>
                        <p class="text-[11px] text-[#5A6B82] leading-snug">
                            Indeks kerawanan relatif berbasis topografi, curah hujan, tutupan lahan, &amp; jarak sungai.
                        </p>
                    </div>

                    <div class="grid grid-cols-3 divide-x divide-[#E5E9F0] border-t border-[#E5E9F0] pt-3">
                        <div class="pr-3">
                            <span class="text-[#5A6B82] block text-[11px] font-semibold">Skor ML</span>
                            <span class="text-sm font-black text-[#162A45] font-mono leading-tight mt-0.5 block">
                                {{ $selectedVillage->susceptibility_score !== null ? number_format((float) $selectedVillage->susceptibility_score, 3) : '-' }}
                            </span>
                        </div>
                        <div class="px-3">
                            <span class="text-[#5A6B82] block text-[11px] font-semibold">Zona Merah</span>
                            <span class="text-sm font-black text-[#162A45] font-mono leading-tight mt-0.5 block">
                                {{ $selectedVillage->high_risk_area_pct !== null ? number_format((float) $selectedVillage->high_risk_area_pct, 1) . '%' : '-' }}
                            </span>
                        </div>
                        <div class="pl-3">
                            <span class="text-[#5A6B82] block text-[11px] font-semibold">Elevasi · Sungai</span>
                            <span class="text-sm font-black text-[#162A45] font-mono leading-tight mt-0.5 block">
                                {{ $selectedVillage->elevasi_m !== null ? number_format((float) $selectedVillage->elevasi_m, 1) . ' m' : '-' }}
                                <span class="text-[#5A6B82] font-semibold">·</span>
                                {{ $selectedVillage->jarak_sungai_m !== null ? number_format((float) $selectedVillage->jarak_sungai_m, 0) . ' m' : '-' }}
                            </span>
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-5 lg:pl-6 pt-4 lg:pt-0 border-t lg:border-t-0 border-[#E5E9F0] flex flex-col justify-between gap-2.5">
                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between gap-2 flex-wrap">
                            <span class="text-xs font-extrabold text-[#162A45]">Riwayat Banjir (2017–Sekarang)</span>
                            @if($histCount > 0)
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold border {{ $histBadge }}">
                                    {{ $histCount }} Tahun Terdampak · {{ $histCatSuffix }}
                                </span>
                            @else
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold border bg-[#F8F9FB] text-[#5A6B82] border-[#DCE3EC]">
                                    Belum tercatat
                                </span>
                            @endif
                        </div>
                        @if($histCount > 0)
                            <p class="text-xs text-[#162A45]/90 leading-snug">
                                <span class="font-semibold">{{ $histTypes ?: 'Banjir' }}</span> tahun
                                <span class="font-extrabold text-[#162A45]">{{ implode(', ', $histYears) }}</span>
                                @if($histLatest)
                                    <span class="text-[#5A6B82]"> · Terakhir {{ $histLatest }}</span>
                                @endif
                            </p>
                            @if(!empty($selectedVillageDepth['max_depth_cm']))
                                <p class="text-[11px] font-semibold text-[#162A45] bg-[#F8F9FB] border border-[#E5E9F0] rounded-xl px-2.5 py-1.5">
                                    Rekor Genangan BPBD 2024–2025: <strong>{{ $selectedVillageDepth['depth_label'] }}</strong>
                                    <span class="text-[#5A6B82] font-normal">({{ $selectedVillageDepth['waves_count'] }} gelombang · maks {{ number_format((float) ($selectedVillageDepth['peak_houses_flooded'] ?? 0), 0, ',', '.') }} rumah)</span>
                                </p>
                            @endif
                        @else
                            <p class="text-[11.5px] text-[#5A6B82] leading-relaxed">
                                Belum ada kejadian banjir tercatat pada arsip BPBD 2017–2025 maupun laporan terverifikasi untuk desa ini.
                            </p>
                        @endif
                        @php
                            $expEv26 = $selectedVillageExposure['event_2026'] ?? null;
                            $expPot = $selectedVillageExposure['potential'] ?? null;
                            $hasExpPot = $expPot && (((int) ($expPot['kk'] ?? 0)) > 0 || ((int) ($expPot['houses'] ?? 0)) > 0 || ((int) ($expPot['schools'] ?? 0)) > 0 || ((int) ($expPot['worship_places'] ?? 0)) > 0);
                        @endphp
                        @if(!empty($expEv26))
                            <p class="text-[11px] font-semibold text-[#9A3412] bg-[#FFF7ED] border border-[#FDBA74]/55 rounded-xl px-2.5 py-1.5">
                                Rekap BPBD Nov 2026 ({{ $expEv26['event_date_label'] }}):
                                <strong>{{ number_format((int) $expEv26['kk_affected'], 0, ',', '.') }} KK</strong> ·
                                <strong>{{ number_format((int) $expEv26['houses_flooded'], 0, ',', '.') }} rumah</strong> terendam
                            </p>
                        @endif
                        @if($hasExpPot)
                            <div class="text-[11px] font-semibold text-[#162A45] bg-[#F4F7FB] border border-[#CBD5E1]/70 rounded-xl px-2.5 py-1.5 space-y-0.5">
                                <p>
                                    Potensi Terdampak BPBD:
                                    <strong>{{ number_format((int) $expPot['kk'], 0, ',', '.') }} KK</strong> ·
                                    <strong>{{ number_format((int) $expPot['people'], 0, ',', '.') }} jiwa</strong> ·
                                    <strong>{{ number_format((int) $expPot['houses'], 0, ',', '.') }} rumah</strong>
                                </p>
                                @if(((int) ($expPot['schools'] ?? 0)) > 0 || ((int) ($expPot['worship_places'] ?? 0)) > 0)
                                    <p class="text-[11px] font-medium text-[#475569]">
                                        Fasilitas berpotensi terendam: {{ number_format((int) ($expPot['schools'] ?? 0), 0, ',', '.') }} sekolah · {{ number_format((int) ($expPot['worship_places'] ?? 0), 0, ',', '.') }} sarana ibadah
                                    </p>
                                @endif
                            </div>
                        @endif
                    </div>

                    @if($histCount > 0)
                        <div class="space-y-1.5">
                            <p class="text-[11px] text-[#5A6B82] pt-2 border-t border-[#E5E9F0]">Sumber: {{ $histSource }}</p>
                            @if($level === 'rendah')
                                <div class="bg-amber-50 border border-amber-200 text-amber-900 rounded-xl px-2.5 py-2 text-[11px] leading-snug">
                                    <strong>Catatan Wilayah Hulu/Perbukitan:</strong> Meski skor topografi Rendah, arsip mencatat {{ strtolower($histTypes ?: 'banjir') }} ({{ implode(', ', $histYears) }}). Tetap waspada banjir kiriman.
                                </div>
                            @endif
                        </div>
                    @else
                        <p class="text-[11px] text-[#5A6B82] pt-2 border-t border-[#E5E9F0]">
                            Sumber: Arsip BPBD Kab. Sambas · Tetap pantau indeks kerawanan ML &amp; curah hujan BMKG.
                        </p>
                    @endif
                </div>
            </div>

            <!-- Baris 2: Panduan Kewaspadaan & Status Resmi BPBD + Posko -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-stretch">
                <!-- Kiri (7 kol): 2. Indikator Kewaspadaan, DAS & Panduan Evakuasi -->
                <div class="lg:col-span-7 bg-white border border-[#E5E9F0] rounded-3xl p-4 sm:p-5 shadow-2xs flex flex-col gap-4">
                    @if(!empty($systemAlert))
                        @php
                            $isAlertRaised = ($systemAlert['is_banjir_kiriman'] ?? false) || in_array($systemAlert['code'], ['waspada','siaga','awas','kejadian_terlaporkan']);
                        @endphp
                        <div class="space-y-1.5 pb-3.5 border-b border-[#E5E9F0]">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="inline-flex items-center gap-2 text-xs font-extrabold text-[#162A45]">
                                    <span class="w-5 h-5 rounded-md bg-[#162A45] text-white text-[11px] font-extrabold inline-flex items-center justify-center shrink-0">2</span>
                                    <span>Indikator Kewaspadaan &amp; Panduan Evakuasi Desa</span>
                                </span>
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold uppercase border {{ $isAlertRaised ? 'bg-amber-50 text-amber-800 border-amber-300' : 'bg-emerald-50 text-emerald-800 border-emerald-200' }}">
                                    {{ $systemAlert['label'] }}
                                </span>
                            </div>
                            <p class="text-xs text-[#5A6B82] leading-relaxed">{{ $systemAlert['reason'] }}</p>
                        </div>
                    @endif

                    @if(!empty($evacuationGuidance))
                        <div class="flex-1 flex flex-col justify-between gap-4">
                            <div class="space-y-3">
                                <div class="border-l-2 border-[#F26513] pl-3.5 space-y-1">
                                    <span class="inline-flex items-center gap-1.5 text-[11px] font-extrabold uppercase tracking-wider text-[#EA580C]">
                                        <svg class="w-3.5 h-3.5 text-[#F26513]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                                        </svg>
                                        <span>Moda Evakuasi · {{ $evacuationGuidance['zone_label'] }}</span>
                                    </span>
                                    <p class="text-xs sm:text-[13px] font-extrabold text-[#162A45] leading-snug">{{ $evacuationGuidance['evacuation_mode'] }}</p>
                                </div>

                                <ul class="space-y-1.5 text-xs text-[#334155]">
                                    @foreach($evacuationGuidance['ampd_actions'] as $act)
                                        <li class="flex items-start gap-2 leading-relaxed">
                                            <span class="w-1.5 h-1.5 rounded-full bg-[#162A45] mt-1.5 shrink-0"></span>
                                            <span>{{ $act }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>

                            <div class="pt-3 border-t border-[#E5E9F0] text-[11px] leading-relaxed text-[#5A6B82]">
                                <span class="font-extrabold text-[#162A45] block mb-0.5">Patokan Tinggi Air di Rumah</span>
                                <span>{{ $evacuationGuidance['para_para_rule'] }}</span>
                            </div>
                        </div>
                    @endif
                </div>

                <!-- Kanan (5 kol): 3. Status Resmi BPBD Sambas & Posko Evakuasi Desa -->
                @php
                    $officialStatus = strtolower((string) ($selectedVillage->official_alert_status ?? 'normal'));
                    $officialBadgeCls = match ($officialStatus) {
                        'awas' => 'bg-red-50 text-red-700 border-red-200',
                        'siaga' => 'bg-orange-50 text-orange-700 border-orange-200',
                        'waspada' => 'bg-amber-50 text-amber-800 border-amber-200',
                        default => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                    };
                @endphp
                <div class="lg:col-span-5 bg-white border border-[#E5E9F0] rounded-3xl p-4 sm:p-5 shadow-2xs flex flex-col gap-3.5">
                    <div class="flex items-center justify-between gap-2 pb-3 border-b border-[#E5E9F0]">
                        <span class="inline-flex items-center gap-2 text-xs font-extrabold text-[#162A45]">
                            <span class="w-5 h-5 rounded-md bg-[#162A45] text-white text-[11px] font-extrabold inline-flex items-center justify-center shrink-0">3</span>
                            <span>Status Resmi BPBD Sambas</span>
                        </span>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold border uppercase {{ $officialBadgeCls }}">
                            {{ $selectedVillage->official_alert_status ?? 'NORMAL' }}
                        </span>
                    </div>

                    @php
                        $pubRoadStatus = (string) ($selectedVillage->road_access_status ?: \App\Models\Village::ROAD_ACCESS_LANCAR);
                    @endphp
                    @if($pubRoadStatus === \App\Models\Village::ROAD_ACCESS_WAJIB_PERAHU)
                        <div class="rounded-2xl bg-red-50 border border-red-200 p-3 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[11px] font-extrabold text-red-800 uppercase tracking-wide">Akses Darat Terputus — Wajib Perahu</span>
                                <span class="px-2 py-0.5 rounded-full bg-red-600 text-white text-[11px] font-extrabold shrink-0">Perairan</span>
                            </div>
                            <p class="text-[11px] text-red-900/90 leading-snug">
                                {{ $selectedVillage->road_access_note ?: 'Jalur kendaraan darat pada Google Maps berisiko tergenang/terputus. Gunakan perahu lokal dan tuju Dermaga / Pos Perahu terdekat.' }}
                            </p>
                            @if(!empty($nearestWaterPost['post']))
                                @php $wPost = $nearestWaterPost['post']; @endphp
                                <div class="rounded-xl bg-white border border-red-200/80 p-2.5 space-y-1.5">
                                    <div class="flex items-center justify-between gap-2 text-[11px]">
                                        <span class="font-extrabold text-[#162A45] truncate">Rekomendasi Dermaga / Pos Perahu: {{ $wPost->name }}</span>
                                        <span class="font-mono font-bold text-red-700 shrink-0">&plusmn; {{ number_format((float) ($nearestWaterPost['distance_km'] ?? 0), 1, ',', '.') }} km</span>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <button type="button"
                                                onclick="drawEvacRouteTo({{ (float) $wPost->longitude }}, {{ (float) $wPost->latitude }}, '{{ addslashes($wPost->name) }}')"
                                                class="px-2.5 py-1 rounded-lg bg-[#162A45] hover:bg-[#1E3A5F] text-white text-[11px] font-bold transition-colors cursor-pointer">
                                            Arahkan ke Dermaga
                                        </button>
                                        <a href="https://www.google.com/maps/dir/?api=1&destination={{ number_format((float) $wPost->latitude, 6, '.', '') }},{{ number_format((float) $wPost->longitude, 6, '.', '') }}&travelmode=driving&dir_action=navigate"
                                           target="_blank"
                                           rel="noopener noreferrer"
                                           class="px-2.5 py-1 rounded-lg bg-[#FFF3E8] hover:bg-[#FFE6CE] text-[#EA580C] border border-[#FDBA74]/70 text-[11px] font-bold transition-colors">
                                            Rute Maps Dermaga ↗
                                        </a>
                                    </div>
                                </div>
                            @endif
                        </div>
                    @elseif($pubRoadStatus === \App\Models\Village::ROAD_ACCESS_TERBATAS)
                        <div class="rounded-2xl bg-amber-50 border border-amber-200 p-3 space-y-1">
                            <span class="text-[11px] font-extrabold text-amber-900 block">Akses Jalan Desa Terbatas</span>
                            <p class="text-[11px] text-amber-900/90 leading-snug">
                                {{ $selectedVillage->road_access_note ?: 'Sebagian jalur darat tergenang. Waspadai rute jalan rendah sebelum menuju posko.' }}
                            </p>
                        </div>
                    @endif

                    <div class="space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-[11.5px] font-extrabold text-[#162A45]">Posko Evakuasi di Desa Ini</p>
                            <a href="{{ route('posko.index') }}"
                               class="px-2.5 py-1 rounded-lg bg-[#F8F9FB] hover:bg-[#FFF3E8] text-[#162A45] hover:text-[#EA580C] border border-[#DCE3EC] text-[11px] font-bold transition-colors shrink-0">
                                Info Posko →
                            </a>
                        </div>
                        @forelse($activePosts as $post)
                            @php
                                $postCap = max(1, (int) ($post->capacity ?? 0));
                                $postOcc = (int) ($post->occupancy ?? 0);
                                $postPct = min(100, (int) round(($postOcc / $postCap) * 100));
                            @endphp
                            <div class="rounded-2xl bg-[#F8F9FB] border border-[#E5E9F0] p-3.5 space-y-2.5">
                                <div class="flex items-start justify-between gap-2">
                                    <p class="text-xs font-extrabold text-[#162A45] leading-snug flex items-center gap-1.5">
                                        <span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0"></span>
                                        <span>{{ $post->name }}</span>
                                    </p>
                                    <span class="text-[11px] font-extrabold text-[#162A45] font-mono whitespace-nowrap shrink-0">
                                        {{ $postOcc }}/{{ $post->capacity }} Jiwa
                                    </span>
                                </div>
                                <div class="h-1.5 w-full rounded-full bg-[#E5E9F0] overflow-hidden">
                                    <div class="h-full rounded-full bg-[#162A45]" style="width: {{ $postPct }}%"></div>
                                </div>
                                <div class="grid grid-cols-2 gap-1.5 pt-0.5">
                                    <button type="button"
                                            onclick="drawEvacRouteTo({{ (float) $post->longitude }}, {{ (float) $post->latitude }}, '{{ addslashes($post->name) }}')"
                                            class="col-span-2 w-full inline-flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#162A45] hover:bg-[#1E3A5F] text-white text-[11px] font-bold transition-colors cursor-pointer whitespace-nowrap">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 17l6-6 4 4 8-8m0 0h-6m6 0v6"/>
                                        </svg>
                                        <span>Arahkan ke Posko</span>
                                    </button>
                                    <a href="https://www.google.com/maps/dir/?api=1&destination={{ number_format((float) $post->latitude, 6, '.', '') }},{{ number_format((float) $post->longitude, 6, '.', '') }}&travelmode=driving&dir_action=navigate"
                                       target="_blank"
                                       rel="noopener noreferrer"
                                       class="w-full inline-flex items-center justify-center gap-1 px-2.5 py-1.5 rounded-xl bg-[#FFF3E8] hover:bg-[#FFE6CE] text-[#EA580C] border border-[#FDBA74]/70 text-[11px] font-bold transition-colors whitespace-nowrap">
                                        <span>Rute Maps ↗</span>
                                    </a>
                                    <a href="https://www.google.com/maps/search/?api=1&query={{ number_format((float) $post->latitude, 6, '.', '') }},{{ number_format((float) $post->longitude, 6, '.', '') }}"
                                       target="_blank"
                                       rel="noopener noreferrer"
                                       class="w-full inline-flex items-center justify-center gap-1 px-2.5 py-1.5 rounded-xl bg-white hover:bg-[#F5F7FA] text-[#162A45] border border-[#DCE3EC] text-[11px] font-bold transition-colors whitespace-nowrap">
                                        <span>Google Maps &amp; 360° ↗</span>
                                    </a>
                                </div>
                            </div>
                        @empty
                            @if(!empty($nearestPosts) && $nearestPosts->isNotEmpty())
                                <p class="text-[11px] text-[#5A6B82] leading-snug">
                                    Belum ada posko di Desa {{ $selectedVillage->name }}. Berikut <strong class="text-[#162A45]">posko aktif terdekat</strong>:
                                </p>
                                @foreach($nearestPosts as $nearItem)
                                    @php
                                        $nearPost = $nearItem['post'];
                                        $nearDistKm = (float) ($nearItem['distance_km'] ?? 0);
                                        $nearCap = max(1, (int) ($nearPost->capacity ?? 0));
                                        $nearOcc = (int) ($nearPost->occupancy ?? 0);
                                        $nearPct = min(100, (int) round(($nearOcc / $nearCap) * 100));
                                        $nearLocParts = array_filter([
                                            $nearPost->village?->name ? 'Desa ' . $nearPost->village->name : null,
                                            $nearPost->village?->district?->name ? 'Kec. ' . $nearPost->village->district->name : null,
                                        ]);
                                    @endphp
                                    <div class="rounded-2xl bg-[#F8F9FB] border border-[#E5E9F0] p-3.5 space-y-2.5">
                                        <div class="flex items-start justify-between gap-2">
                                            <div class="min-w-0 space-y-0.5">
                                                <p class="text-xs font-extrabold text-[#162A45] leading-snug flex items-center gap-1.5">
                                                    <span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0"></span>
                                                    <span class="truncate">{{ $nearPost->name }}</span>
                                                </p>
                                                <p class="text-[11px] text-[#5A6B82] truncate">
                                                    {{ !empty($nearLocParts) ? implode(', ', $nearLocParts) . ' · ' : '' }}<strong class="text-[#162A45]">± {{ number_format($nearDistKm, 1, ',', '.') }} km</strong>
                                                </p>
                                            </div>
                                            <span class="text-[11px] font-extrabold text-[#162A45] font-mono whitespace-nowrap shrink-0">
                                                {{ $nearOcc }}/{{ $nearPost->capacity }} Jiwa
                                            </span>
                                        </div>
                                        <div class="h-1.5 w-full rounded-full bg-[#E5E9F0] overflow-hidden">
                                            <div class="h-full rounded-full bg-[#162A45]" style="width: {{ $nearPct }}%"></div>
                                        </div>
                                        <div class="grid grid-cols-2 gap-1.5 pt-0.5">
                                            <button type="button"
                                                    onclick="drawEvacRouteTo({{ (float) $nearPost->longitude }}, {{ (float) $nearPost->latitude }}, '{{ addslashes($nearPost->name) }}')"
                                                    class="col-span-2 w-full inline-flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#162A45] hover:bg-[#1E3A5F] text-white text-[11px] font-bold transition-colors cursor-pointer whitespace-nowrap">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 17l6-6 4 4 8-8m0 0h-6m6 0v6"/>
                                                </svg>
                                                <span>Arahkan ke Posko</span>
                                            </button>
                                            <a href="https://www.google.com/maps/dir/?api=1&destination={{ number_format((float) $nearPost->latitude, 6, '.', '') }},{{ number_format((float) $nearPost->longitude, 6, '.', '') }}&travelmode=driving&dir_action=navigate"
                                               target="_blank"
                                               rel="noopener noreferrer"
                                               class="w-full inline-flex items-center justify-center gap-1 px-2.5 py-1.5 rounded-xl bg-[#FFF3E8] hover:bg-[#FFE6CE] text-[#EA580C] border border-[#FDBA74]/70 text-[11px] font-bold transition-colors whitespace-nowrap">
                                                <span>Rute Maps ↗</span>
                                            </a>
                                            <a href="https://www.google.com/maps/search/?api=1&query={{ number_format((float) $nearPost->latitude, 6, '.', '') }},{{ number_format((float) $nearPost->longitude, 6, '.', '') }}"
                                               target="_blank"
                                               rel="noopener noreferrer"
                                               class="w-full inline-flex items-center justify-center gap-1 px-2.5 py-1.5 rounded-xl bg-white hover:bg-[#F5F7FA] text-[#162A45] border border-[#DCE3EC] text-[11px] font-bold transition-colors whitespace-nowrap">
                                                <span>Google Maps &amp; 360° ↗</span>
                                            </a>
                                        </div>
                                    </div>
                                @endforeach
                            @else
                                <div class="rounded-2xl bg-[#F8F9FB] border border-dashed border-[#DCE3EC] p-3.5 space-y-2 text-xs text-[#5A6B82]">
                                    <p>Belum ada posko aktif terdaftar di desa ini. Gunakan tombol di bawah untuk mencari rute posko terdekat.</p>
                                    <button type="button"
                                            onclick="routeToNearestPost()"
                                            class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#162A45] hover:bg-[#1E3A5F] text-white text-[11px] font-bold transition-colors cursor-pointer">
                                        <span>Rute Posko Terdekat</span>
                                    </button>
                                </div>
                            @endif
                        @endforelse
                    </div>

                    <div class="mt-auto pt-3 border-t border-[#E5E9F0] flex flex-wrap items-center justify-between gap-2 text-[11px]">
                        <div class="space-y-0.5">
                            <p class="font-extrabold text-[#162A45]">Pusdalops BPBD Kab. Sambas</p>
                            <p class="text-[#5A6B82]">
                                WA/Telp: <a href="tel:082149300028" class="font-mono font-bold text-[#162A45] hover:text-[#F26513]">0821-4930-0028</a> · VHF <span class="font-mono font-semibold text-[#162A45]">145,100 MHz</span>
                            </p>
                        </div>
                        <a href="tel:082149300028"
                           class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl bg-[#F8F9FB] hover:bg-[#162A45] text-[#162A45] hover:text-white border border-[#DCE3EC] text-[11px] font-bold transition-colors shrink-0">
                            Hubungi
                        </a>
                    </div>
                </div>
            </div>
        </section>
    @endif

    <!-- Modal Pantauan Angin, Radar & Satelit Khusus Kab. Sambas -->
    <x-himawari-weather-modal
        prefix="himawari"
        theme="public"
        open-fn="openHimawariModal"
        close-fn="closeHimawariModal"
        refresh-fn="refreshHimawariModal" />
</div>
@endsection

@push('scripts')
@php
    $villageIdByAdm4Map = $villageIdByAdm4 ?? $villages->pluck('id', 'code_adm4')->all();
    $initManualSel = (bool) ($isManualVillageSelection ?? false);
    $initUserDomisili = (bool) ($isUserDomisili ?? false);
    $initFromGps = (bool) ($isFromGps ?? false);
    $initReset = (bool) ($isReset ?? false);
    $initGpsLat = $gpsLat ?? null;
    $initGpsLng = $gpsLng ?? null;
    if ($initFromGps && $initGpsLat !== null && $initGpsLng !== null) {
        $initCenter = [(float) $initGpsLng, (float) $initGpsLat];
        $initZoom = 14;
    } elseif (($initManualSel || $initUserDomisili) && $selectedVillage) {
        $initCenter = [(float) ($selectedVillage->longitude ?? 109.30), (float) ($selectedVillage->latitude ?? 1.33)];
        $initZoom = 13;
    } else {
        $initCenter = [109.30, 1.33];
        $initZoom = 10;
    }
@endphp
<script>
// Variabel & Fungsi Geolokasi GPS (Tombol Lokasi Saya & Auto-GPS Saat Buka Peta)
let userGpsMarker = null;
const villageIdByAdm4 = @json($villageIdByAdm4Map);
const isManualSelection = @json($initManualSel);
const isUserDomisili = @json($initUserDomisili);
const isAuthenticatedWarga = @json(auth()->check() && auth()->user()?->isWarga());
const isFromGps = @json($initFromGps);
const isResetMode = @json($initReset);
const initialGpsCoords = @json($initGpsLat !== null && $initGpsLng !== null ? [(float) $initGpsLng, (float) $initGpsLat] : null);
const initialMapCenter = @json($initCenter);
const initialMapZoom = @json($initZoom);

const PIN_POPUP_OFFSET = {
    top: [0, 12],
    'top-left': [0, 12],
    'top-right': [0, 12],
    bottom: [0, -44],
    'bottom-left': [0, -44],
    'bottom-right': [0, -44],
    left: [22, -20],
    right: [-22, -20],
};

const GPS_POPUP_OFFSET = {
    top: [0, 20],
    'top-left': [0, 20],
    'top-right': [0, 20],
    bottom: [0, -48],
    'bottom-left': [0, -48],
    'bottom-right': [0, -48],
    left: [62, -6],
    right: [-62, -6],
};

function placeOrUpdateUserGpsMarker(lng, lat, popupHtml) {
    if (isFinite(Number(lat)) && isFinite(Number(lng))) {
        window.jageLastKnownGps = { lat: Number(lat), lng: Number(lng), ts: Date.now() };
    }
    if (!window.jageMap) return;
    if (userGpsMarker) {
        userGpsMarker.setLngLat([lng, lat]);
        if (popupHtml) {
            const existingPopup = userGpsMarker.getPopup();
            if (existingPopup) {
                existingPopup.setHTML(popupHtml);
            } else {
                const gpsPopup = new maplibregl.Popup({ offset: GPS_POPUP_OFFSET }).setHTML(popupHtml);
                gpsPopup.on('open', () => {
                    if (typeof window.closeAllMapPopups === 'function') window.closeAllMapPopups(true, gpsPopup);
                });
                userGpsMarker.setPopup(gpsPopup);
            }
        }
    } else {
        let el;
        if (typeof window.jageCreateGpsMarkerElement === 'function') {
            el = window.jageCreateGpsMarkerElement({
                color: '#2563EB',
                ringColor: '#38BDF8',
                label: 'Lokasi Anda'
            });
        } else {
            el = document.createElement('div');
            el.className = 'jage-gps-marker-root';
            el.style.width = '28px';
            el.style.height = '28px';
            el.style.cursor = 'pointer';
            el.innerHTML = '<div style="position:relative;width:100%;height:100%;display:flex;align-items:center;justify-content:center;"><span class="animate-ping" style="position:absolute;inset:0;border-radius:9999px;background:#38BDF8;opacity:0.55;"></span><span style="position:relative;width:16px;height:16px;border-radius:9999px;background:#2563EB;border:3px solid #FFFFFF;box-shadow:0 2px 8px rgba(15,23,42,0.55);"></span></div>';
        }
        const gpsPopup = new maplibregl.Popup({ offset: GPS_POPUP_OFFSET }).setHTML(
            popupHtml || '<div style="font-size:12px;font-weight:700;color:#162A45;">Lokasi Anda Saat Ini</div>'
        );
        gpsPopup.on('open', () => {
            if (typeof window.closeAllMapPopups === 'function') window.closeAllMapPopups(true, gpsPopup);
        });
        userGpsMarker = new maplibregl.Marker({ element: el, anchor: 'center' })
            .setLngLat([lng, lat])
            .setPopup(gpsPopup)
            .addTo(window.jageMap);
    }
}

function showGpsBanner(msg, showZoomCoords = null, villageLinkUrl = null) {
    const banner = document.getElementById('gps-auto-banner');
    const txtEl = document.getElementById('gps-auto-banner-text');
    const villageLink = document.getElementById('gps-auto-village-link');
    if (!banner || !txtEl) return;
    txtEl.textContent = msg;
    if (villageLink) {
        if (villageLinkUrl) {
            villageLink.href = villageLinkUrl;
            villageLink.classList.remove('hidden');
        } else {
            villageLink.href = '#';
            villageLink.classList.add('hidden');
        }
    }
    banner.classList.remove('hidden');
}

function buildGoogleMapsDirUrl(destLat, destLng, originOverride = null) {
    let originLat = null;
    let originLng = null;
    if (originOverride && isFinite(Number(originOverride.lat)) && isFinite(Number(originOverride.lng))) {
        originLat = Number(originOverride.lat);
        originLng = Number(originOverride.lng);
    } else if (window.clickedOriginPoint && isFinite(Number(window.clickedOriginPoint.lat)) && isFinite(Number(window.clickedOriginPoint.lng))) {
        originLat = Number(window.clickedOriginPoint.lat);
        originLng = Number(window.clickedOriginPoint.lng);
    } else if (userGpsMarker) {
        const ll = userGpsMarker.getLngLat();
        originLat = ll.lat;
        originLng = ll.lng;
    } else if (window.jageLastKnownGps && isFinite(Number(window.jageLastKnownGps.lat)) && isFinite(Number(window.jageLastKnownGps.lng))) {
        originLat = Number(window.jageLastKnownGps.lat);
        originLng = Number(window.jageLastKnownGps.lng);
    }
    return window.jageGoogleMapsDirUrl(destLat, destLng, originLat, originLng);
}

function escapeMapPopup(v) {
    return String(v ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

let geolocateInFlight = false;

function requestCurrentGeoFastFirst() {
    if (typeof window.jageRequestAccurateGeo === 'function') {
        return window.jageRequestAccurateGeo();
    }
    return new Promise((resolve, reject) => {
        navigator.geolocation.getCurrentPosition(
            resolve,
            (err) => {
                if (err && err.code === err.PERMISSION_DENIED) {
                    reject(err);
                    return;
                }
                navigator.geolocation.getCurrentPosition(
                    resolve,
                    reject,
                    { enableHighAccuracy: false, timeout: 5000, maximumAge: 30000 }
                );
            },
            { enableHighAccuracy: true, timeout: 6000, maximumAge: 5000 }
        );
    });
}

async function geolocateMe() {
    if (geolocateInFlight) return;
    const btn = document.getElementById('btn-lokasi-saya');
    if (!window.isSecureContext && !['localhost', '127.0.0.1'].includes(location.hostname)) {
        const httpsMsg = 'GPS browser HP membutuhkan HTTPS atau localhost. Pilih desa di kotak pencarian untuk simulasi.';
        showGpsBanner(httpsMsg, null, null);
        if (typeof window.showJageToast === 'function') {
            window.showJageToast('warning', 'GPS Butuh HTTPS', httpsMsg, 4500);
        }
        return;
    }
    if (!navigator.geolocation) {
        const unsupportedMsg = 'Browser Anda tidak mendukung layanan geolokasi GPS.';
        showGpsBanner(unsupportedMsg, null, null);
        if (typeof window.showJageToast === 'function') {
            window.showJageToast('warning', 'GPS Tidak Didukung', unsupportedMsg, 4500);
        }
        return;
    }

    geolocateInFlight = true;
    if (btn) btn.classList.add('animate-pulse');
    showGpsBanner('Mendeteksi lokasi GPS Anda...');

    try {
        const position = await requestCurrentGeoFastFirst();
        const { latitude, longitude, accuracy } = position.coords;
        window.jageLastKnownGps = { lat: latitude, lng: longitude, ts: Date.now() };
        const accNote = (isFinite(accuracy) && accuracy > 0 && accuracy <= 500) ? ` (±${Math.round(accuracy)}m)` : '';

        const insideSambas = await SambasMapGuard.isPointInSambasAsync(longitude, latitude);
        if (!insideSambas) {
            SambasMapGuard.notifyOutsideSambas('Lokasi GPS Anda terdeteksi di luar wilayah Kabupaten Sambas. Peta hanya menampilkan area Kabupaten Sambas.');
            showGpsBanner(`Lokasi GPS Anda di luar Kab. Sambas (${latitude.toFixed(5)}, ${longitude.toFixed(5)}) — peta tetap menampilkan Kab. Sambas.`, null, null);
            return;
        }

        const quickPopupHtml = `<div style="font-size:12px;color:#162A45;"><strong>Lokasi GPS Anda</strong><br><span style="font-family:monospace;font-size:11px;">${latitude.toFixed(5)}, ${longitude.toFixed(5)}</span></div>`;
        if (window.jageMap) {
            window.jageMap.flyTo({
                center: [longitude, latitude],
                zoom: 14,
                speed: 1.4
            });
            placeOrUpdateUserGpsMarker(longitude, latitude, quickPopupHtml);
        }

        if (window.activeEvacRoute && isFinite(Number(window.activeEvacRoute.destLat)) && isFinite(Number(window.activeEvacRoute.destLng))) {
            window.clearClickedOriginPoint();
            window.drawEvacRouteTo(
                window.activeEvacRoute.destLng,
                window.activeEvacRoute.destLat,
                window.activeEvacRoute.destName,
                {
                    startLng: longitude,
                    startLat: latitude,
                    originLabel: 'Lokasi GPS Anda',
                    skipFitBounds: true,
                }
            );
        }

        (async () => {
            try {
                const res = await fetch(`/api/spatial/detect-village?lat=${encodeURIComponent(latitude)}&lng=${encodeURIComponent(longitude)}`);
                const info = await res.json();
                if (res.ok && info.found) {
                    const gpsUrl = `{{ route('public.map') }}?village_id=${info.village_id}&from_gps=1&gps_lat=${latitude.toFixed(6)}&gps_lng=${longitude.toFixed(6)}`;
                    const richPopupHtml = `
                        <div style="font-size:12px;color:#162A45;line-height:1.45;">
                            <strong>Lokasi Anda Saat Ini</strong><br>
                            <span>Desa <strong>${escapeMapPopup(info.village_name)}</strong>, Kec. ${escapeMapPopup(info.district_name)}</span><br>
                            <a href="${gpsUrl}" style="display:inline-block;margin-top:6px;padding:4px 8px;border-radius:8px;background:#162A45;color:#FFFFFF;font-weight:700;font-size:11px;text-decoration:none;">Buka Info Desa Ini →</a>
                        </div>
                    `;
                    if (userGpsMarker) {
                        userGpsMarker.getPopup()?.setHTML(richPopupHtml);
                    }
                    showGpsBanner(`Lokasi Live: Desa ${info.village_name}, Kec. ${info.district_name} (${latitude.toFixed(5)}, ${longitude.toFixed(5)})${accNote}`, [longitude, latitude], gpsUrl);
                } else {
                    showGpsBanner(`Lokasi Live: ${latitude.toFixed(5)}, ${longitude.toFixed(5)}${accNote} (di luar poligon desa Sambas)`, [longitude, latitude], null);
                }
            } catch (_) {
                showGpsBanner(`Lokasi Live: ${latitude.toFixed(5)}, ${longitude.toFixed(5)}${accNote}`, [longitude, latitude], null);
            }
        })();
    } catch (error) {
        let pesan = typeof window.jageFormatGeoError === 'function'
            ? window.jageFormatGeoError(error)
            : 'Tidak dapat mendeteksi lokasi GPS.';
        showGpsBanner(pesan, null, null);
        if (typeof window.showJageToast === 'function') {
            window.showJageToast('warning', 'Lokasi GPS Tidak Aktif', pesan, 4500);
        }
    } finally {
        geolocateInFlight = false;
        if (btn) btn.classList.remove('animate-pulse');
    }
}

function autoLocateOnLoad() {
    // Tampilan awal Publik (tamu) selalu overview Kabupaten Sambas (tanpa auto-GPS).
    // Untuk Warga yang sudah login (seperti Operator Desa): tampilkan pin & banner Lokasi Live di posisi nyata
    // tanpa memindahkan fokus peta dari desa domisilinya.
    if (!isAuthenticatedWarga || isFromGps || isResetMode) return;
    if (!navigator.geolocation) return;
    if (!window.isSecureContext && !['localhost', '127.0.0.1'].includes(location.hostname)) return;

    requestCurrentGeoFastFirst().then(
        async (position) => {
            const { latitude, longitude, accuracy } = position.coords;
            const accNote = (isFinite(accuracy) && accuracy > 0 && accuracy <= 500) ? ` (±${Math.round(accuracy)}m)` : '';

            let insideSambas = true;
            if (typeof SambasMapGuard !== 'undefined' && typeof SambasMapGuard.isPointInSambasAsync === 'function') {
                try {
                    insideSambas = await SambasMapGuard.isPointInSambasAsync(longitude, latitude);
                } catch (_) {
                    insideSambas = true;
                }
            }
            if (!insideSambas) {
                return;
            }

            window.jageLastKnownGps = { lat: latitude, lng: longitude, ts: Date.now() };
            const quickPopupHtml = `<div style="font-size:12px;color:#162A45;"><strong>Lokasi GPS Anda</strong><br><span style="font-family:monospace;font-size:11px;">${latitude.toFixed(5)}, ${longitude.toFixed(5)}</span></div>`;
            placeOrUpdateUserGpsMarker(longitude, latitude, quickPopupHtml);

            try {
                const res = await fetch(`/api/spatial/detect-village?lat=${encodeURIComponent(latitude)}&lng=${encodeURIComponent(longitude)}`);
                const info = await res.json();
                if (res.ok && info.found) {
                    const gpsUrl = `{{ route('public.map') }}?village_id=${info.village_id}&from_gps=1&gps_lat=${latitude.toFixed(6)}&gps_lng=${longitude.toFixed(6)}`;
                    const richPopupHtml = `
                        <div style="font-size:12px;color:#162A45;line-height:1.45;">
                            <strong>Lokasi Anda Saat Ini</strong><br>
                            <span>Desa <strong>${escapeMapPopup(info.village_name)}</strong>, Kec. ${escapeMapPopup(info.district_name)}</span><br>
                            <a href="${gpsUrl}" style="display:inline-block;margin-top:6px;padding:4px 8px;border-radius:8px;background:#162A45;color:#FFFFFF;font-weight:700;font-size:11px;text-decoration:none;">Buka Info Desa Ini →</a>
                        </div>
                    `;
                    if (userGpsMarker) {
                        userGpsMarker.getPopup()?.setHTML(richPopupHtml);
                    }
                }
            } catch (_) {
                // Pertahankan popup dasar jika jaringan gagal
            }
        },
        () => {}
    );
}

document.addEventListener('DOMContentLoaded', async () => {
    // Inisialisasi tampilan Avatar / PP
    refreshAllAvatars();
    if (typeof maplibregl === 'undefined') return;

    const map = new maplibregl.Map(SambasMapGuard.getMapOptions({
        container: 'public-map',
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
        center: initialMapCenter,
        zoom: initialMapZoom,
        maxZoom: 20
    }));
    SambasMapGuard.applyMask(map);

    // Simpan referensi peta global untuk navigasi GPS & Rute Evakuasi
    window.jageMap = map;
    window.jagePosts = [];
    window.jageVillages = [];
    window.jageFloodMarkers = [];
    window.jagePoskoMarkers = [];
    window.jagePdaMarkers = [];
    window.jageActivePopup = null;
    let suppressPopupCloseOriginClear = false;
    window.closeAllMapPopups = function (preserveClickedOrigin = false, exceptPopup = null) {
        if (preserveClickedOrigin) suppressPopupCloseOriginClear = true;
        try {
            if (window.jageActivePopup && window.jageActivePopup !== exceptPopup) {
                const prev = window.jageActivePopup;
                window.jageActivePopup = null;
                try { prev.remove(); } catch (_) {}
            }
            const markerGroups = [
                userGpsMarker ? [userGpsMarker] : [],
                window.jagePoskoMarkers || [],
                window.jageFloodMarkers || [],
                window.jagePdaMarkers || [],
            ];
            markerGroups.forEach(group => {
                group.forEach(m => {
                    if (m && typeof m.getPopup === 'function') {
                        const pop = m.getPopup();
                        if (pop && pop !== exceptPopup && typeof pop.isOpen === 'function' && pop.isOpen()) {
                            m.togglePopup();
                        }
                    }
                });
            });
        } finally {
            suppressPopupCloseOriginClear = false;
        }
    };
    window.kerawananVisible = false;
    window.villagePointsVisible = true;
    window.floodMarkersVisible = true;
    window.poskoMarkersVisible = true;
    window.pdaMarkersVisible = true;
    let mapLoaded = false;
    const rasterBounds = @json($rasterBounds);

    if (isFromGps && Array.isArray(initialGpsCoords)) {
        const currentVillagePopup = `<div style="font-size:11.5px;color:#162A45;line-height:1.4;"><strong>Lokasi Anda Saat Ini</strong><br><span>Desa {{ addslashes($selectedVillage?->name ?? '-') }}, Kec. {{ addslashes($selectedVillage?->district?->name ?? '-') }}</span></div>`;
        placeOrUpdateUserGpsMarker(initialGpsCoords[0], initialGpsCoords[1], currentVillagePopup);
    }

    autoLocateOnLoad();

    window.setBasemap = function (mode) {
        if (!window.jageMap) return;
        ['osm', 'satelit'].forEach(id => {
            if (window.jageMap.getLayer(id)) {
                window.jageMap.setLayoutProperty(id, 'visibility', id === mode ? 'visible' : 'none');
            }
        });
        document.querySelectorAll('.basemap-btn').forEach(btn => {
            const active = btn.dataset.basemap === mode;
            btn.classList.toggle('bg-[#162A45]', active);
            btn.classList.toggle('text-white', active);
            btn.classList.toggle('text-[#162A45]', !active);
        });
    };

    map.addControl(new maplibregl.NavigationControl(), 'top-right');

    window.activeThematicMode = 'none';
    function updatePublicAnalysisMenuLabel() {
        const btn = document.getElementById('btn-public-analysis-menu');
        const lbl = document.getElementById('public-analysis-label');
        if (!btn || !lbl) return;
        const thematicLabels = { raster: 'Raster ML', krb: 'KRB BPBD', history: 'Riwayat Banjir' };
        const activeTheme = thematicLabels[window.activeThematicMode] || null;
        const supportLabels = [];
        if (window.riverLayerVisible) supportLabels.push('Sungai');
        if (window.dasLayerVisible) supportLabels.push('Layer DAS');
        const supportCount = supportLabels.length;
        let text = 'Layer Analisis';
        if (activeTheme && supportCount > 0) {
            const shortTheme = window.activeThematicMode === 'history' ? 'Riwayat' : activeTheme;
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
        btn.classList.toggle('bg-[#162A45]', hasAny);
        btn.classList.toggle('text-white', hasAny);
        btn.classList.toggle('border-[#162A45]', hasAny);
        btn.classList.toggle('bg-[#F8F9FB]', !hasAny);
        btn.classList.toggle('text-[#162A45]', !hasAny);
        btn.classList.toggle('border-[#DCE3EC]', !hasAny);
    }

    window.setThematicLayer = function (mode) {
        if (!window.jageMap) return;
        const nextMode = window.activeThematicMode === mode ? 'none' : mode;
        window.activeThematicMode = nextMode;
        window.kerawananVisible = nextMode === 'raster';

        const vis = (id, show) => {
            if (window.jageMap.getLayer(id)) {
                window.jageMap.setLayoutProperty(id, 'visibility', show ? 'visible' : 'none');
            }
        };

        vis('kerawanan-raster-layer', nextMode === 'raster');
        vis('batas-desa-krb-fill', nextMode === 'krb');
        vis('batas-desa-hist-fill', nextMode === 'history');
        vis('batas-desa-outline', nextMode !== 'none');

        document.querySelectorAll('.thematic-btn').forEach(btn => {
            const active = btn.dataset.thematic === nextMode;
            btn.classList.toggle('bg-[#162A45]', active);
            btn.classList.toggle('text-white', active);
            btn.classList.toggle('text-[#162A45]', !active);
        });

        updatePublicAnalysisMenuLabel();

        const scaleEl = document.getElementById('legend-scale-items');
        const noteEl = document.getElementById('legend-note');
        if (scaleEl && noteEl) {
            if (nextMode === 'history') {
                scaleEl.innerHTML = `
                    <span class="flex items-center gap-1"><span class="w-3 h-3 rounded-sm bg-red-800/80"></span> Langganan (&ge;5 Thn)</span>
                    <span class="flex items-center gap-1"><span class="w-3 h-3 rounded-sm bg-orange-600/80"></span> Sering (3–4 Thn)</span>
                    <span class="flex items-center gap-1"><span class="w-3 h-3 rounded-sm bg-sky-600/80"></span> Pernah (1–2 Thn)</span>
                `;
                noteEl.textContent = 'Riwayat Banjir (2017–Sekarang · Arsip BPBD 2017–2025 + Kejadian Terverifikasi JageSambas) per desa. Klik desa di peta.';
            } else if (nextMode === 'krb') {
                scaleEl.innerHTML = `
                    <span class="flex items-center gap-1"><span class="w-3 h-3 rounded-sm bg-red-600/80"></span> Bahaya Tinggi</span>
                    <span class="flex items-center gap-1"><span class="w-3 h-3 rounded-sm bg-amber-500/80"></span> Sedang</span>
                    <span class="flex items-center gap-1"><span class="w-3 h-3 rounded-sm bg-emerald-500/80"></span> Rendah</span>
                `;
                noteEl.textContent = 'Kelas Indeks Bahaya KRB Kab. Sambas 2024–2028 per poligon desa. Klik poligon desa untuk detail.';
            } else if (nextMode === 'none') {
                scaleEl.innerHTML = '<span class="inline-flex items-center px-2 py-0.5 rounded-md bg-white border border-[#E5E9F0] text-[10.5px] font-semibold text-[#5A6B82]">Layer kerawanan nonaktif</span>';
                noteEl.textContent = 'Aktifkan Raster ML, KRB BPBD, atau Riwayat Banjir melalui menu Layer Analisis. Klik titik atau wilayah desa untuk detail.';
            } else {
                scaleEl.innerHTML = `
                    <span class="flex items-center gap-1"><span class="w-3 h-3 rounded-sm bg-red-500/80 border border-red-700/40"></span> Tinggi</span>
                    <span class="flex items-center gap-1"><span class="w-3 h-3 rounded-sm bg-amber-400/85 border border-amber-600/40"></span> Sedang</span>
                    <span class="flex items-center gap-1"><span class="w-3 h-3 rounded-sm bg-emerald-500/80 border border-emerald-700/40"></span> Rendah</span>
                `;
                noteEl.textContent = 'Zona warna = kerawanan relatif (~120m/piksel), bukan kejadian aktif. Klik poligon desa di peta untuk detail.';
            }
        }
    };

    map.on('load', async () => {
        mapLoaded = true;
        map.resize();
        window.registerJageFloodPinIcons(map);
        if (Array.isArray(rasterBounds) && rasterBounds.length === 4) {
            map.addSource('kerawanan-raster', {
                type: 'image',
                url: '/data/kerawanan_raster_sambas.png',
                coordinates: rasterBounds
            });
            map.addLayer({
                id: 'kerawanan-raster-layer',
                type: 'raster',
                source: 'kerawanan-raster',
                layout: { visibility: 'none' },
                paint: {
                    'raster-opacity': 0.48,
                    'raster-resampling': 'nearest'
                }
            });
        }

        try {
            const res = await fetch('/data/batas_desa_kerawanan_sambas.geojson');
            const desaGj = await res.json();
            window.jageDesaGeoJson = desaGj;
            map.addSource('batas-desa', { type: 'geojson', data: desaGj });

            map.addLayer({
                id: 'batas-desa-krb-fill',
                type: 'fill',
                source: 'batas-desa',
                layout: { visibility: 'none' },
                paint: {
                    'fill-color': [
                        'match',
                        ['get', 'krb_bahaya_kelas'],
                        'tinggi', '#DC2626',
                        'sedang', '#F59E0B',
                        'rendah', '#10B981',
                        '#94A3B8'
                    ],
                    'fill-opacity': 0.42
                }
            });

            map.addLayer({
                id: 'batas-desa-hist-fill',
                type: 'fill',
                source: 'batas-desa',
                layout: { visibility: 'none' },
                paint: {
                    'fill-color': [
                        'step',
                        ['coalesce', ['get', 'bpbd_flood_years_count'], 0],
                        'rgba(0,0,0,0)',
                        1, '#0284C7',
                        3, '#EA580C',
                        5, '#991B1B'
                    ],
                    'fill-opacity': 0.48
                }
            });

            map.addLayer({
                id: 'batas-desa-hit',
                type: 'fill',
                source: 'batas-desa',
                paint: {
                    'fill-color': '#162A45',
                    'fill-opacity': 0.01
                }
            });

            map.addLayer({
                id: 'batas-desa-outline',
                type: 'line',
                source: 'batas-desa',
                layout: { visibility: 'none' },
                paint: {
                    'line-color': '#162A45',
                    'line-width': 0.8,
                    'line-opacity': 0.28
                }
            });

            map.addLayer({
                id: 'batas-desa-selected-casing',
                type: 'line',
                source: 'batas-desa',
                filter: ['==', ['get', 'code_adm4'], ''],
                layout: {
                    'line-join': 'round',
                    'line-cap': 'round'
                },
                paint: {
                    'line-color': '#FFFFFF',
                    'line-width': 5.5,
                    'line-opacity': 0.9
                }
            });

            map.addLayer({
                id: 'batas-desa-selected-line',
                type: 'line',
                source: 'batas-desa',
                filter: ['==', ['get', 'code_adm4'], ''],
                layout: {
                    'line-join': 'round',
                    'line-cap': 'round'
                },
                paint: {
                    'line-color': '#0EA5E9',
                    'line-width': 3.0,
                    'line-opacity': 1
                }
            });

            const initialHighlightAdm4 = @json(($isManualVillageSelection || $isFromGps || ($isUserDomisili ?? false)) ? ($selectedVillage?->code_adm4 ?? '') : '');
            if (initialHighlightAdm4) {
                window.highlightVillagePolygon(initialHighlightAdm4);
                if (typeof window.jageFitVillagePolygon === 'function') {
                    window.jageFitVillagePolygon(map, desaGj, initialHighlightAdm4, selectedVillageCenter, {
                        padding: 48,
                        maxZoom: 14.5,
                        duration: 500
                    });
                }
            }

            map.on('mouseenter', 'batas-desa-hit', () => {
                map.getCanvas().style.cursor = 'pointer';
            });
            map.on('mouseleave', 'batas-desa-hit', () => {
                map.getCanvas().style.cursor = '';
            });

            map.on('click', 'batas-desa-hit', (e) => {
                if (e.originalEvent && e.originalEvent.target && e.originalEvent.target.closest('.maplibregl-marker, .maplibregl-popup')) {
                    return;
                }
                const vpHits = map.getLayer('village-points-circle')
                    ? map.queryRenderedFeatures(e.point, { layers: ['village-points-circle'] })
                    : [];
                if (vpHits.length > 0) {
                    return;
                }
                const feat = e.features && e.features[0];
                if (!feat || !feat.properties) return;
                const p = feat.properties;
                const adm4 = p.code_adm4 || '';
                const vId = villageIdByAdm4[adm4] || null;
                const clickLat = Number(e.lngLat.lat);
                const clickLng = Number(e.lngLat.lng);
                window.highlightVillagePolygon(adm4);
                window.setClickedOriginPoint(clickLng, clickLat, vId, 'Titik di Desa ' + String(p.desa || '-'));

                let yearsArr = [];
                if (Array.isArray(p.bpbd_flood_years)) {
                    yearsArr = p.bpbd_flood_years;
                } else if (typeof p.bpbd_flood_years === 'string' && p.bpbd_flood_years.startsWith('[')) {
                    try { yearsArr = JSON.parse(p.bpbd_flood_years); } catch (_) {}
                }

                const histCount = Number(p.bpbd_flood_years_count || 0);
                const histLine = histCount > 0
                    ? `${histCount} thn (${yearsArr.join(', ')})`
                    : 'Belum tercatat';
                const histSrc = histCount > 0 && p.flood_history_source
                    ? `<div style="font-size:11px;color:#64748B;">${escapeMapPopup(p.flood_history_source)}</div>`
                    : '';
                const mlLvl = String(p.susceptibility_level || '-').toUpperCase();
                const mlScore = p.susceptibility_score !== undefined && p.susceptibility_score !== null ? Number(p.susceptibility_score).toFixed(3) : '-';
                const pctHigh = p.high_risk_area_pct !== undefined && p.high_risk_area_pct !== null ? Number(p.high_risk_area_pct).toFixed(1) + '%' : '-';
                const huluWarn = (String(p.susceptibility_level || '').toLowerCase() === 'rendah' && histCount > 0)
                    ? `<div style="margin-top:6px;padding:5px 8px;border-radius:8px;background:#FEF3C7;color:#92400E;font-size:11px;font-weight:600;">Wilayah hulu/bandang: tetap waspada meski skor ML Rendah.</div>`
                    : '';
                const gmPlaceClickUrl = window.jageGoogleMapsPlaceUrl(clickLat, clickLng);
                const detailLink = vId
                    ? `<a href="{{ route('public.map') }}?village_id=${vId}" class="jage-pop-btn jage-pop-btn--primary" style="grid-column:auto;">Buka Detail Desa →</a>`
                    : '';

                const weatherSlotId = 'pop-weather-poly-' + (vId || Date.now());
                window.closeAllMapPopups(true);
                const clickPopup = new maplibregl.Popup({ offset: PIN_POPUP_OFFSET })
                    .setLngLat(e.lngLat)
                    .setHTML(`
                        <div class="jage-pop">
                            <div class="jage-pop-head">
                                <p class="jage-pop-title">Desa ${escapeMapPopup(p.desa)}</p>
                                <p class="jage-pop-sub">Kec. ${escapeMapPopup(p.kecamatan)} · Elevasi ${p.elevasi_m ?? '-'} m</p>
                            </div>
                            <div class="jage-pop-stat" style="display:flex;flex-direction:column;gap:3px;">
                                <div class="jage-pop-stat-row">
                                    <span style="color:#64748B;font-weight:600;">Cuaca Hari Ini</span>
                                    <span id="${weatherSlotId}" style="color:#0284C7;font-weight:800;text-align:right;">Memuat...</span>
                                </div>
                                <div class="jage-pop-stat-row">
                                    <span style="color:#64748B;font-weight:600;">ML Relatif</span>
                                    <span style="color:#0F172A;font-weight:800;">${escapeMapPopup(mlLvl)} (${mlScore}, ${pctHigh})</span>
                                </div>
                                <div class="jage-pop-stat-row">
                                    <span style="color:#64748B;font-weight:600;">KRB 2024–28</span>
                                    <span style="color:#0F172A;font-weight:700;">Bahaya ${escapeMapPopup(String(p.krb_bahaya_kelas || '-').toUpperCase())} · Risiko ${escapeMapPopup(String(p.krb_risiko_kelas || '-').toUpperCase())}</span>
                                </div>
                                <div class="jage-pop-stat-row">
                                    <span style="color:#64748B;font-weight:600;">Riwayat Banjir</span>
                                    <span style="color:#0F172A;font-weight:700;">${escapeMapPopup(histLine)}</span>
                                </div>
                            </div>
                            ${histSrc}
                            <p style="font-size:11px;color:#0284C7;font-weight:700;margin-top:4px;">Titik klik: ${clickLat.toFixed(6)}, ${clickLng.toFixed(6)}</p>
                            ${huluWarn}
                            <div class="jage-pop-actions">
                                ${detailLink}
                                <button type="button" onclick="routeFromCurrentClickedPoint()" class="jage-pop-btn jage-pop-btn--gmaps">Rute Posko</button>
                                <a href="${gmPlaceClickUrl}" target="_blank" rel="noopener noreferrer" class="jage-pop-btn jage-pop-btn--sv" style="grid-column:1 / -1;">Google Maps &amp; 360° ↗</a>
                            </div>
                        </div>
                    `)
                    .addTo(map);
                window.jageActivePopup = clickPopup;
                if (vId && typeof window.hydratePopupVillageWeather === 'function') {
                    window.hydratePopupVillageWeather(vId, weatherSlotId);
                }
                clickPopup.on('close', () => {
                    if (window.jageActivePopup === clickPopup) window.jageActivePopup = null;
                    if (!window.activeEvacRoute && !suppressPopupCloseOriginClear) {
                        window.clearClickedOriginPoint();
                    }
                });
            });

            map.on('click', (e) => {
                if (e.originalEvent && e.originalEvent.target && e.originalEvent.target.closest('.maplibregl-marker, .maplibregl-popup')) {
                    return;
                }
                const vpHits = map.getLayer('village-points-circle')
                    ? map.queryRenderedFeatures(e.point, { layers: ['village-points-circle'] })
                    : [];
                if (vpHits.length > 0) return;
                const polyHits = map.getLayer('batas-desa-hit')
                    ? map.queryRenderedFeatures(e.point, { layers: ['batas-desa-hit'] })
                    : [];
                if (polyHits.length > 0) return;

                const clickLat = Number(e.lngLat.lat);
                const clickLng = Number(e.lngLat.lng);
                // Abaikan klik di luar wilayah Kabupaten Sambas (area masking gelap)
                if (!SambasMapGuard.isPointInSambas(clickLng, clickLat)) {
                    if (!window.activeEvacRoute) {
                        window.clearClickedOriginPoint();
                    }
                    return;
                }
                window.setClickedOriginPoint(clickLng, clickLat, null, 'Titik pilihan di peta');
                const gmPlaceClickUrl = window.jageGoogleMapsPlaceUrl(clickLat, clickLng);

                window.closeAllMapPopups(true);
                const freePopup = new maplibregl.Popup({ offset: PIN_POPUP_OFFSET })
                    .setLngLat(e.lngLat)
                    .setHTML(`
                        <div class="jage-pop">
                            <div class="jage-pop-head">
                                <p class="jage-pop-title">Titik Pilihan di Peta</p>
                                <p class="jage-pop-sub" style="font-family:monospace;">${clickLat.toFixed(6)}, ${clickLng.toFixed(6)}</p>
                            </div>
                            <p style="font-size:11px;color:#64748B;margin-top:4px;">Buka Google Maps / 360° atau cari posko terdekat dari titik ini.</p>
                            <div class="jage-pop-actions">
                                <button type="button" onclick="routeFromCurrentClickedPoint()" class="jage-pop-btn jage-pop-btn--primary">Cari Posko Terdekat</button>
                                <a href="${gmPlaceClickUrl}" target="_blank" rel="noopener noreferrer" class="jage-pop-btn jage-pop-btn--sv" style="grid-column:1 / -1;">Google Maps &amp; 360° ↗</a>
                            </div>
                        </div>
                    `)
                    .addTo(map);
                window.jageActivePopup = freePopup;
                freePopup.on('close', () => {
                    if (window.jageActivePopup === freePopup) window.jageActivePopup = null;
                    if (!window.activeEvacRoute && !suppressPopupCloseOriginClear) {
                        window.clearClickedOriginPoint();
                    }
                });
            });
        } catch (err) {
            console.warn('Gagal memuat poligon desa Sambas:', err);
        }

        if (window.jageMap.getLayer('village-points-circle')) {
            window.jageMap.moveLayer('village-points-circle');
        }
        renderVillagePointsLayer();
    });

    window.highlightVillagePolygon = function (codeAdm4) {
        if (!window.jageMap) return;
        const filterExpr = ['==', ['get', 'code_adm4'], String(codeAdm4 || '')];
        ['batas-desa-selected-casing', 'batas-desa-selected-line'].forEach(layerId => {
            if (window.jageMap.getLayer(layerId)) {
                window.jageMap.setFilter(layerId, filterExpr);
            }
        });
        if (window.jageMap.getLayer('village-points-circle')) {
            window.jageMap.moveLayer('village-points-circle');
        }
    };

    const popupWeatherCache = {};
    window.hydratePopupVillageWeather = async function (villageId, elementId) {
        const el = document.getElementById(elementId);
        if (!el || !villageId) return;

        const renderText = (payload) => {
            const target = document.getElementById(elementId);
            if (!target) return;
            const cur = payload && payload.current;
            if (!cur) {
                target.textContent = 'Belum tersedia';
                return;
            }
            const cond = cur.friendly_condition || cur.weather_condition || '-';
            const temp = cur.temperature_c !== null && cur.temperature_c !== undefined ? `${Math.round(Number(cur.temperature_c))}°C` : '';
            const rain = cur.rainfall_mm !== null && cur.rainfall_mm !== undefined ? `${Number(cur.rainfall_mm).toFixed(1)}mm` : '';
            target.textContent = [cond, temp, rain].filter(Boolean).join(' · ');
        };

        if (popupWeatherCache[villageId]) {
            renderText(popupWeatherCache[villageId]);
            return;
        }

        try {
            const res = await fetch(`/api/public/village-weather/${encodeURIComponent(villageId)}`, {
                headers: { 'Accept': 'application/json' },
            });
            if (!res.ok) {
                el.textContent = 'Belum tersedia';
                return;
            }
            const data = await res.json();
            popupWeatherCache[villageId] = data;
            renderText(data);
        } catch (_) {
            const target = document.getElementById(elementId);
            if (target) target.textContent = 'Belum tersedia';
        }
    };

    const villageHoverPopup = new maplibregl.Popup({ closeButton: false, closeOnClick: false, offset: 10 });

    function renderVillagePointsLayer() {
        if (!window.jageMap || !mapLoaded || !window.jageVillages.length || window.jageMap.getSource('village-points')) {
            return;
        }
        window.registerJageFloodPinIcons(window.jageMap);
        const features = window.jageVillages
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
                    hist_count: Number(v.bpbd_flood_years_count || 0),
                    alert_label: v.system_alert?.label || 'Normal'
                }
            }));

        if (!features.length) {
            return;
        }

        window.jageMap.addSource('village-points', {
            type: 'geojson',
            data: { type: 'FeatureCollection', features }
        });

        window.jageMap.addLayer(window.jageFloodPinLayerSpec('village-points-circle', 'village-points', window.villagePointsVisible));

        window.jageMap.on('mouseenter', 'village-points-circle', (e) => {
            window.jageMap.getCanvas().style.cursor = 'pointer';
            const f = e.features && e.features[0];
            if (!f) return;
            const p = f.properties;
            villageHoverPopup
                .setLngLat(f.geometry.coordinates)
                .setHTML(`<div style="font-size:11px;font-weight:700;color:#162A45;">Desa ${escapeMapPopup(p.name)}<br><span style="font-weight:500;color:#5A6B82;">Kec. ${escapeMapPopup(p.district)} · ${window.jageFloodCategoryLabel(p.hist_count)}</span></div>`)
                .addTo(window.jageMap);
        });

        window.jageMap.on('mouseleave', 'village-points-circle', () => {
            window.jageMap.getCanvas().style.cursor = '';
            villageHoverPopup.remove();
        });

        window.jageMap.on('click', 'village-points-circle', (e) => {
            if (e.originalEvent && e.originalEvent.target && e.originalEvent.target.closest('.maplibregl-marker, .maplibregl-popup')) {
                return;
            }
            const f = e.features && e.features[0];
            if (!f) return;
            const p = f.properties;
            const coords = f.geometry.coordinates;
            const gmPlaceUrl = window.jageGoogleMapsPlaceUrl(coords[1], coords[0]);
            window.highlightVillagePolygon(p.code_adm4 || '');
            const pinWeatherId = 'pop-weather-pin-' + (p.id || Date.now());
            window.closeAllMapPopups(true);
            const pinPopup = new maplibregl.Popup({ offset: 16 })
                .setLngLat(coords)
                .setHTML(`
                    <div class="jage-pop">
                        <div class="jage-pop-head">
                            <p class="jage-pop-title">Desa ${escapeMapPopup(p.name)}</p>
                            <p class="jage-pop-sub">Kec. ${escapeMapPopup(p.district)}, Sambas</p>
                        </div>
                        <div class="jage-pop-stat" style="display:flex;flex-direction:column;gap:3px;">
                            <div class="jage-pop-stat-row">
                                <span style="color:#64748B;font-weight:600;">Cuaca Hari Ini</span>
                                <span id="${pinWeatherId}" style="color:#0284C7;font-weight:800;text-align:right;">Memuat...</span>
                            </div>
                            <div class="jage-pop-stat-row">
                                <span style="color:#64748B;font-weight:600;">Kategori Banjir</span>
                                <span style="color:#0F172A;font-weight:700;text-align:right;">${window.jageFloodCategoryLabel(p.hist_count)}</span>
                            </div>
                            <div class="jage-pop-stat-row">
                                <span style="color:#64748B;font-weight:600;">Kerawanan ML</span>
                                <span style="color:#0F172A;font-weight:800;">${escapeMapPopup(String(p.ml).toUpperCase())} (${p.score})</span>
                            </div>
                            <div class="jage-pop-stat-row">
                                <span style="color:#64748B;font-weight:600;">Status</span>
                                <span style="color:#0F172A;font-weight:700;text-align:right;">${escapeMapPopup(p.alert_label)}</span>
                            </div>
                        </div>
                        <div class="jage-pop-actions">
                            <a href="{{ route('public.map') }}?village_id=${p.id}" class="jage-pop-btn jage-pop-btn--primary" style="grid-column:auto;">Detail Desa →</a>
                            <button type="button" onclick="routeFromClickedPoint(${Number(coords[0])}, ${Number(coords[1])}, ${Number(p.id) || 'null'})" class="jage-pop-btn jage-pop-btn--gmaps">Rute Posko</button>
                            <a href="${gmPlaceUrl}" target="_blank" rel="noopener noreferrer" class="jage-pop-btn jage-pop-btn--sv" style="grid-column:1 / -1;">Google Maps &amp; 360° ↗</a>
                        </div>
                    </div>
                `)
                .addTo(window.jageMap);
            window.jageActivePopup = pinPopup;
            pinPopup.on('close', () => {
                if (window.jageActivePopup === pinPopup) window.jageActivePopup = null;
            });
            if (p.id && typeof window.hydratePopupVillageWeather === 'function') {
                window.hydratePopupVillageWeather(p.id, pinWeatherId);
            }
        });
    }

    function setToggleBtnVisual(id, isActive, activeBgClass, activeBorderClass) {
        const btn = document.getElementById(id);
        if (!btn) return;
        btn.classList.toggle(activeBgClass, isActive);
        btn.classList.toggle(activeBorderClass, isActive);
        btn.classList.toggle('text-white', isActive);
        btn.classList.toggle('bg-[#F8F9FB]', !isActive);
        btn.classList.toggle('text-[#162A45]', !isActive);
        btn.classList.toggle('border-[#DCE3EC]', !isActive);
    }

    function syncMarkerVisibility(markers, isVisible) {
        markers.forEach(m => {
            const el = m.getElement();
            if (el) el.style.display = isVisible ? '' : 'none';
            if (!isVisible && m.getPopup()?.isOpen()) m.togglePopup();
        });
    }

    window.toggleVillagePointsLayer = function () {
        if (!window.jageMap) return;
        window.villagePointsVisible = !window.villagePointsVisible;
        if (window.jageMap.getLayer('village-points-circle')) {
            window.jageMap.setLayoutProperty('village-points-circle', 'visibility', window.villagePointsVisible ? 'visible' : 'none');
        }
        setToggleBtnVisual('btn-toggle-villages', window.villagePointsVisible, 'bg-[#162A45]', 'border-[#162A45]/30');
    };

    window.toggleFloodMarkers = function () {
        window.floodMarkersVisible = !window.floodMarkersVisible;
        syncMarkerVisibility(window.jageFloodMarkers, window.floodMarkersVisible);
        setToggleBtnVisual('btn-toggle-floods', window.floodMarkersVisible, 'bg-purple-600', 'border-purple-700/30');
    };

    window.togglePoskoMarkers = function () {
        window.poskoMarkersVisible = !window.poskoMarkersVisible;
        syncMarkerVisibility(window.jagePoskoMarkers, window.poskoMarkersVisible);
        setToggleBtnVisual('btn-toggle-posko', window.poskoMarkersVisible, 'bg-sky-600', 'border-sky-700/30');
    };

    @if(!empty($bwskHydrology['enabled']) && !empty($bwskHydrology['stations']))
    window.togglePdaMarkers = function () {
        window.pdaMarkersVisible = !window.pdaMarkersVisible;
        syncMarkerVisibility(window.jagePdaMarkers, window.pdaMarkersVisible);
        setToggleBtnVisual('btn-toggle-pda', window.pdaMarkersVisible, 'bg-teal-600', 'border-teal-700/30');
    };
    @endif

    window.activeEvacRoute = null;
    let simTimer = null;
    let simMarker = null;
    let gpsWatchId = null;

    function haversineKm(a, b) {
        const toRad = (deg) => (deg * Math.PI) / 180;
        const R = 6371;
        const dLat = toRad(b[1] - a[1]);
        const dLng = toRad(b[0] - a[0]);
        const lat1 = toRad(a[1]);
        const lat2 = toRad(b[1]);
        const h = Math.sin(dLat / 2) ** 2 + Math.cos(lat1) * Math.cos(lat2) * Math.sin(dLng / 2) ** 2;
        return 2 * R * Math.asin(Math.min(1, Math.sqrt(h)));
    }

    function interpolateRouteCoords(coords, totalSteps = 60) {
        if (!Array.isArray(coords) || coords.length < 2) return coords || [];
        const segLengths = [];
        let totalLen = 0;
        for (let i = 0; i < coords.length - 1; i++) {
            const len = Math.hypot(coords[i + 1][0] - coords[i][0], coords[i + 1][1] - coords[i][1]);
            segLengths.push(len);
            totalLen += len;
        }
        if (totalLen <= 0) return coords;

        const out = [coords[0]];
        for (let s = 1; s < totalSteps; s++) {
            const target = (s / totalSteps) * totalLen;
            let acc = 0;
            for (let i = 0; i < segLengths.length; i++) {
                if (acc + segLengths[i] >= target && segLengths[i] > 0) {
                    const t = (target - acc) / segLengths[i];
                    out.push([
                        coords[i][0] + t * (coords[i + 1][0] - coords[i][0]),
                        coords[i][1] + t * (coords[i + 1][1] - coords[i][1]),
                    ]);
                    break;
                }
                acc += segLengths[i];
            }
        }
        out.push(coords[coords.length - 1]);
        return out;
    }

    function setSimBtnVisual(simBtn, mode, labelText) {
        if (!simBtn) return;
        const pathD = mode === 'pause'
            ? 'M15.75 5.25v13.5m-7.5-13.5v13.5'
            : 'M5.25 5.653c0-.856.917-1.398 1.667-.986l11.54 6.348a1.125 1.125 0 010 1.971l-11.54 6.347a1.125 1.125 0 01-1.667-.985V5.653z';
        simBtn.innerHTML = `<svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="${pathD}"/></svg><span data-sim-label>${labelText}</span>`;
    }

    window.stopEvacSimulation = function () {
        if (simTimer) {
            clearInterval(simTimer);
            simTimer = null;
        }
        if (simMarker) {
            simMarker.remove();
            simMarker = null;
        }
        setSimBtnVisual(document.getElementById('btn-sim-evac'), 'play', 'Simulasi Gerak');
    };

    window.toggleEvacSimulation = function () {
        if (!window.jageMap || !window.activeEvacRoute || !window.activeEvacRoute.coords?.length) return;
        const simBtn = document.getElementById('btn-sim-evac');
        const metaEl = document.getElementById('evac-route-meta');

        if (simTimer) {
            window.stopEvacSimulation();
            if (metaEl) {
                const r = window.activeEvacRoute;
                metaEl.textContent = `${r.distKm} km · ~${r.etaMin} menit (${r.modeNote})`;
            }
            return;
        }

        const path = interpolateRouteCoords(window.activeEvacRoute.coords, 60);
        if (path.length < 2) return;

        const el = document.createElement('div');
        el.className = 'w-5 h-5 rounded-full bg-emerald-500 border-2 border-white shadow-lg ring-4 ring-emerald-400/40';
        simMarker = new maplibregl.Marker({ element: el }).setLngLat(path[0]).addTo(window.jageMap);

        let idx = 0;
        const totalDist = Math.max(0.01, parseFloat(window.activeEvacRoute.distKm) || 0.01);
        const totalEta = Math.max(1, parseInt(window.activeEvacRoute.etaMin, 10) || 1);
        setSimBtnVisual(simBtn, 'pause', 'Hentikan Simulasi');

        simTimer = setInterval(() => {
            idx++;
            if (idx >= path.length) {
                clearInterval(simTimer);
                simTimer = null;
                if (metaEl) metaEl.textContent = `Tiba di ${window.activeEvacRoute.destName}!`;
                setSimBtnVisual(simBtn, 'play', 'Ulangi Simulasi');
                return;
            }
            simMarker?.setLngLat(path[idx]);
            const ratioLeft = Math.max(0, 1 - idx / (path.length - 1));
            const remKm = (totalDist * ratioLeft).toFixed(2);
            const remEta = Math.max(0, Math.round(totalEta * ratioLeft));
            if (metaEl) metaEl.textContent = `Sisa ${remKm} km · ~${remEta} menit (Simulasi Gerak)`;
        }, 200);
    };

    let liveGpsOutsideNotified = false;
    let lastLiveVillageLabel = '';
    let liveGpsNeedsZoom = false;

    function syncLiveGpsButtons(isActive) {
        [
            { id: 'btn-live-gps', inactiveText: 'Ikuti Posisi', activeText: 'Mengikuti (Stop)' },
            { id: 'btn-public-gps-watch', inactiveText: 'Ikuti Posisi', activeText: 'Mengikuti (Stop)' },
        ].forEach(cfg => {
            const btn = document.getElementById(cfg.id);
            if (!btn) return;
            const span = btn.querySelector('[data-gps-watch-label]');
            const txt = isActive ? cfg.activeText : cfg.inactiveText;
            if (span) span.textContent = txt;
            else btn.textContent = txt;
            btn.classList.toggle('bg-emerald-600', isActive);
            btn.classList.toggle('text-white', isActive);
            btn.classList.toggle('bg-sky-100', !isActive);
            btn.classList.toggle('text-sky-800', !isActive);
        });
    }

    window.stopPublicGpsAndHide = function () {
        if (gpsWatchId !== null && navigator.geolocation) {
            navigator.geolocation.clearWatch(gpsWatchId);
            gpsWatchId = null;
        }
        liveGpsOutsideNotified = false;
        liveGpsNeedsZoom = false;
        syncLiveGpsButtons(false);
        document.getElementById('gps-auto-banner')?.classList.add('hidden');
    };

    window.toggleLiveGpsTracking = function () {
        if (gpsWatchId !== null) {
            navigator.geolocation.clearWatch(gpsWatchId);
            gpsWatchId = null;
            liveGpsOutsideNotified = false;
            liveGpsNeedsZoom = false;
            syncLiveGpsButtons(false);
            return;
        }
        if (!window.isSecureContext && !['localhost', '127.0.0.1'].includes(location.hostname)) {
            const httpsMsg = 'Pelacakan GPS langsung di HP membutuhkan HTTPS atau localhost.';
            showGpsBanner(httpsMsg, null, null);
            if (typeof window.showJageToast === 'function') {
                window.showJageToast('warning', 'GPS Butuh HTTPS', httpsMsg, 4500);
            }
            return;
        }
        if (!navigator.geolocation) {
            const unsupportedMsg = 'Browser Anda tidak mendukung pelacakan GPS langsung.';
            showGpsBanner(unsupportedMsg, null, null);
            if (typeof window.showJageToast === 'function') {
                window.showJageToast('warning', 'GPS Tidak Didukung', unsupportedMsg, 4500);
            }
            return;
        }
        liveGpsOutsideNotified = false;
        liveGpsNeedsZoom = true;
        syncLiveGpsButtons(true);
        showGpsBanner('Mengaktifkan pelacakan GPS real-time...');
        gpsWatchId = navigator.geolocation.watchPosition(
            async (pos) => {
                const { latitude, longitude, accuracy } = pos.coords;
                const insideSambas = await SambasMapGuard.isPointInSambasAsync(longitude, latitude);
                if (!insideSambas) {
                    if (!liveGpsOutsideNotified) {
                        liveGpsOutsideNotified = true;
                        SambasMapGuard.notifyOutsideSambas('Lokasi GPS Anda terdeteksi di luar wilayah Kabupaten Sambas. Peta tetap berfokus di Kab. Sambas.');
                    }
                    showGpsBanner(`Lokasi GPS Anda di luar Kab. Sambas (${latitude.toFixed(5)}, ${longitude.toFixed(5)}) — peta tetap berfokus di Kab. Sambas.`, null, null);
                    return;
                }
                liveGpsOutsideNotified = false;
                const prevGps = window.jageLastKnownGps;
                window.jageLastKnownGps = { lat: latitude, lng: longitude, ts: Date.now() };
                const movedEnoughForLookup = !prevGps || (haversineKm([prevGps.lng, prevGps.lat], [longitude, latitude]) * 1000) > 50 || !lastLiveVillageLabel;
                let detectedVillageUrl = null;
                if (movedEnoughForLookup) {
                    try {
                        const res = await fetch(`/api/spatial/detect-village?lat=${encodeURIComponent(latitude)}&lng=${encodeURIComponent(longitude)}`);
                        const info = await res.json();
                        if (res.ok && info.found) {
                            lastLiveVillageLabel = `Desa ${info.village_name}, Kec. ${info.district_name}`;
                            detectedVillageUrl = `{{ route('public.map') }}?village_id=${info.village_id}&from_gps=1&gps_lat=${latitude.toFixed(6)}&gps_lng=${longitude.toFixed(6)}`;
                        }
                    } catch (_) {}
                }
                const accNote = (isFinite(accuracy) && accuracy > 0 && accuracy <= 500) ? ` (±${Math.round(accuracy)}m)` : '';
                const bannerTxt = lastLiveVillageLabel
                    ? `Lokasi Live: ${lastLiveVillageLabel} (${latitude.toFixed(5)}, ${longitude.toFixed(5)})${accNote}`
                    : `Lokasi Live: ${latitude.toFixed(5)}, ${longitude.toFixed(5)}${accNote}`;
                showGpsBanner(bannerTxt, [longitude, latitude], detectedVillageUrl);
                if (window.jageMap) {
                    placeOrUpdateUserGpsMarker(longitude, latitude);
                    if (!window.activeEvacRoute && !simTimer) {
                        const curZoom = typeof window.jageMap.getZoom === 'function' ? window.jageMap.getZoom() : 14;
                        if (liveGpsNeedsZoom || curZoom < 13.5) {
                            liveGpsNeedsZoom = false;
                            window.jageMap.flyTo({ center: [longitude, latitude], zoom: Math.max(curZoom, 14), speed: 1.2 });
                        } else {
                            window.jageMap.panTo([longitude, latitude]);
                        }
                    }
                    if (window.activeEvacRoute && !simTimer) {
                        const active = window.activeEvacRoute;
                        const km = haversineKm([longitude, latitude], [active.destLng, active.destLat]).toFixed(2);
                        const eta = Math.max(1, Math.round((parseFloat(km) / 30) * 60));
                        const metaEl = document.getElementById('evac-route-meta');
                        const originEl = document.getElementById('evac-route-origin');
                        const gmapsLink = document.getElementById('evac-gmaps-link');
                        if (originEl) {
                            originEl.textContent = `Dari: Lokasi GPS Anda (${latitude.toFixed(5)}, ${longitude.toFixed(5)})`;
                            originEl.classList.remove('hidden');
                        }
                        if (gmapsLink) {
                            gmapsLink.href = buildGoogleMapsDirUrl(active.destLat, active.destLng, { lat: latitude, lng: longitude });
                        }
                        if (metaEl) metaEl.textContent = `Jarak GPS langsung: ${km} km · ~${eta} menit ke posko`;

                        const movedKm = (isFinite(Number(active.startLat)) && isFinite(Number(active.startLng)))
                            ? haversineKm([active.startLng, active.startLat], [longitude, latitude])
                            : Infinity;
                        if (movedKm >= 0.04 && (Date.now() - lastLiveRouteRedrawTs) >= 4000) {
                            lastLiveRouteRedrawTs = Date.now();
                            window.drawEvacRouteTo(active.destLng, active.destLat, active.destName, {
                                startLng: longitude,
                                startLat: latitude,
                                originLabel: 'Lokasi GPS Anda',
                                skipFitBounds: true,
                            });
                        }
                    }
                }
            },
            (err) => {
                if (gpsWatchId !== null) {
                    navigator.geolocation.clearWatch(gpsWatchId);
                    gpsWatchId = null;
                }
                liveGpsOutsideNotified = false;
                syncLiveGpsButtons(false);
                const errMsg = typeof window.jageFormatGeoError === 'function'
                    ? window.jageFormatGeoError(err)
                    : 'Tidak dapat melacak lokasi GPS.';
                showGpsBanner(errMsg, null, null);
            },
            { enableHighAccuracy: true, maximumAge: 3000, timeout: 10000 }
        );
    };

    const selectedVillageCenter = @json($selectedVillage ? [(float) $selectedVillage->longitude, (float) $selectedVillage->latitude] : null);
    const selectedVillageAdm4 = @json($selectedVillage?->code_adm4 ?? '');
    window.focusSelectedVillage = function () {
        if (!window.jageMap || !Array.isArray(selectedVillageCenter)) return;
        if (gpsWatchId !== null && navigator.geolocation) {
            navigator.geolocation.clearWatch(gpsWatchId);
            gpsWatchId = null;
            liveGpsOutsideNotified = false;
            syncLiveGpsButtons(false);
        }
        if (typeof window.closeAllMapPopups === 'function') {
            window.closeAllMapPopups(true);
        }
        if (typeof window.clearClickedOriginPoint === 'function') {
            window.clearClickedOriginPoint();
        }
        if (selectedVillageAdm4 && typeof window.highlightVillagePolygon === 'function') {
            window.highlightVillagePolygon(selectedVillageAdm4);
        }
        if (typeof window.jageFitVillagePolygon === 'function') {
            window.jageFitVillagePolygon(window.jageMap, window.jageDesaGeoJson, selectedVillageAdm4, selectedVillageCenter, {
                padding: 48,
                maxZoom: 14.5
            });
        } else {
            window.jageMap.flyTo({ center: selectedVillageCenter, zoom: 13, speed: 1.2 });
        }
    };

    window.clickedOriginPoint = null;
    window.clickedPointMarker = null;

    window.setClickedOriginPoint = function (lng, lat, villageId = null, label = 'Titik pilihan di peta') {
        const nLng = Number(lng);
        const nLat = Number(lat);
        if (!isFinite(nLng) || !isFinite(nLat) || !window.jageMap) return;
        if (typeof SambasMapGuard !== 'undefined' && !SambasMapGuard.isPointInSambas(nLng, nLat)) return;
        const vId = villageId !== null && villageId !== undefined && !isNaN(Number(villageId)) ? Number(villageId) : null;
        window.clickedOriginPoint = {
            lng: nLng,
            lat: nLat,
            villageId: vId,
            label: label || 'Titik pilihan di peta',
        };
        if (window.clickedPointMarker) {
            window.clickedPointMarker.setLngLat([nLng, nLat]);
        } else {
            window.clickedPointMarker = new maplibregl.Marker({ color: '#0F766E' })
                .setLngLat([nLng, nLat])
                .addTo(window.jageMap);
        }
    };

    window.clearClickedOriginPoint = function () {
        if (window.clickedPointMarker) {
            window.clickedPointMarker.remove();
            window.clickedPointMarker = null;
        }
        window.clickedOriginPoint = null;
    };

    window.routeFromCurrentClickedPoint = function () {
        if (!window.clickedOriginPoint) return;
        window.closeAllMapPopups(true);
        window.routeToNearestPost({
            startLng: window.clickedOriginPoint.lng,
            startLat: window.clickedOriginPoint.lat,
            villageId: window.clickedOriginPoint.villageId,
            originLabel: window.clickedOriginPoint.label,
        });
    };

    window.routeFromClickedPoint = function (lng, lat, villageId = null) {
        const nLng = Number(lng);
        const nLat = Number(lat);
        const vId = villageId !== null && villageId !== undefined && !isNaN(Number(villageId)) ? Number(villageId) : null;
        const matched = vId !== null ? (window.jageVillages || []).find(v => Number(v.id) === vId) : null;
        const originLabel = matched ? ('Desa ' + matched.name) : 'Titik pilihan di peta';
        window.closeAllMapPopups(true);
        window.setClickedOriginPoint(nLng, nLat, vId, originLabel);
        window.routeToNearestPost({
            startLng: nLng,
            startLat: nLat,
            villageId: vId,
            originLabel,
        });
    };

    let activeRouteFetchCtrl = null;
    let routeRequestSeq = 0;
    let lastLiveRouteRedrawTs = 0;
    const routeOsrmCache = new Map();

    function isDermagaPost(post) {
        const text = `${post?.post_category || ''} ${post?.name || ''}`;
        return /dermaga|pos\s*perahu|pelabuhan/i.test(text);
    }

    function supportsBoatAccess(post) {
        return isDermagaPost(post) || /perahu|speedboat|bandong/i.test(String(post?.access_mode || ''));
    }

    function shortPostChipName(name) {
        return String(name || 'Posko')
            .replace(/^(Pos\s+(?:Komando(?:\s+PDB)?|Pendukung|Pendamping)|Posko(?:\s+Utama)?)\s*[—–-]\s*/i, '')
            .trim() || String(name || 'Posko');
    }

    function resolveOriginRoadStatus(effectiveVillageId, refLng, refLat) {
        const villages = Array.isArray(window.jageVillages) ? window.jageVillages : [];
        let matched = effectiveVillageId !== null && effectiveVillageId !== undefined
            ? villages.find(v => Number(v.id) === Number(effectiveVillageId))
            : null;
        if (!matched && isFinite(refLng) && isFinite(refLat)) {
            let bestKm = 5.0;
            for (const v of villages) {
                if (v.latitude === null || v.latitude === undefined || v.longitude === null || v.longitude === undefined) continue;
                const dKm = haversineKm([refLng, refLat], [Number(v.longitude), Number(v.latitude)]);
                if (dKm <= bestKm) {
                    bestKm = dKm;
                    matched = v;
                }
            }
        }
        if (matched) {
            return {
                status: String(matched.road_access_status || 'lancar'),
                note: String(matched.road_access_note || ''),
                villageName: String(matched.name || ''),
            };
        }
        return {
            status: String(@json($selectedVillage?->road_access_status ?: \App\Models\Village::ROAD_ACCESS_LANCAR)),
            note: String(@json($selectedVillage?->road_access_note ?? '')),
            villageName: String(@json($selectedVillage?->name ?? '')),
        };
    }

    function resolvePostVillageRoadStatus(post) {
        const villages = Array.isArray(window.jageVillages) ? window.jageVillages : [];
        const matched = post?.village_id !== null && post?.village_id !== undefined
            ? villages.find(v => Number(v.id) === Number(post.village_id))
            : null;
        return {
            status: String(matched?.road_access_status || 'lancar'),
            note: String(matched?.road_access_note || ''),
            villageName: String(matched?.name || post?.village_name || ''),
        };
    }

    function roadAccessBadgeText(status) {
        if (status === 'wajib_perahu') return 'Wajib Perahu (Darat Terputus)';
        if (status === 'terbatas') return 'Terbatas (Waspada Genangan)';
        return 'Lancar';
    }

    function buildSikonInfo(originRoad, post, isRecommended) {
        const safeOrigin = originRoad || { status: 'lancar', note: '', villageName: '' };
        const destRoad = resolvePostVillageRoadStatus(post);
        let tone = isRecommended ? 'emerald' : 'sky';
        if (safeOrigin.status === 'wajib_perahu' || destRoad.status === 'wajib_perahu') {
            tone = 'red';
        } else if (safeOrigin.status === 'terbatas' || destRoad.status === 'terbatas') {
            tone = 'amber';
        }
        const originPart = `Asal${safeOrigin.villageName ? ' (' + safeOrigin.villageName + ')' : ''}: ${roadAccessBadgeText(safeOrigin.status)}`;
        const destPart = `Tujuan${destRoad.villageName ? ' (' + destRoad.villageName + ')' : ''}: ${roadAccessBadgeText(destRoad.status)}`;
        const typePart = isDermagaPost(post) ? 'Dermaga / Pos Perairan' : (post?.post_category || 'Posko Darat');
        const extraNote = destRoad.note || safeOrigin.note;
        return {
            tone,
            text: `Kondisi Akses — ${originPart} · ${destPart} · ${typePart}.${extraNote ? ' Catatan: ' + extraNote : ''}`,
        };
    }

    async function rankCandidatesWithOsrmTable(originLng, originLat, candidates, timeoutMs = 3500, signal = null) {
        const coords = [
            [originLng, originLat],
            ...candidates.map(c => [c.p.longitude, c.p.latitude]),
        ].map(pt => `${pt[0]},${pt[1]}`).join(';');
        const url = `https://router.project-osrm.org/table/v1/driving/${coords}?sources=0&annotations=distance,duration`;
        try {
            const json = await fetchJsonWithTimeout(url, timeoutMs, signal);
            if (json && json.code === 'Ok' && Array.isArray(json.distances?.[0])) {
                return candidates.map((c, idx) => {
                    const distM = Number(json.distances[0][idx + 1]);
                    const durS = Number(json.durations?.[0]?.[idx + 1]);
                    if (isFinite(distM) && distM > 0) {
                        const osrmKm = distM / 1000;
                        if (osrmKm <= Math.max(4.0, c.km * 3.0)) {
                            return {
                                ...c,
                                sortKm: osrmKm,
                                estMin: isFinite(durS) ? Math.max(1, Math.round(durS / 60)) : Math.max(2, Math.round((osrmKm / 25) * 60)),
                                usedOsrm: true,
                            };
                        }
                    }
                    return {
                        ...c,
                        sortKm: c.km,
                        estMin: Math.max(2, Math.round((c.km / 20) * 60)),
                        usedOsrm: false,
                    };
                }).sort((a, b) => a.sortKm - b.sortKm);
            }
        } catch (err) {
            // Fallback garis lurus bila OSRM /table/ timeout atau offline
        }
        return candidates
            .map(c => ({ ...c, sortKm: c.km, estMin: Math.max(2, Math.round((c.km / 20) * 60)), usedOsrm: false }))
            .sort((a, b) => a.sortKm - b.sortKm);
    }

    function renderRouteSikonAndChoices(sikonInfo, routeChoices, activePostId) {
        const sikonEl = document.getElementById('evac-route-sikon');
        if (sikonEl) {
            sikonEl.classList.remove(
                'bg-emerald-50', 'border-emerald-200', 'text-emerald-800',
                'bg-amber-50', 'border-amber-200', 'text-amber-900',
                'bg-red-50', 'border-red-200', 'text-red-800',
                'bg-sky-50', 'border-sky-200', 'text-sky-900'
            );
            if (sikonInfo && sikonInfo.text) {
                const toneMap = {
                    emerald: ['bg-emerald-50', 'border-emerald-200', 'text-emerald-800'],
                    amber: ['bg-amber-50', 'border-amber-200', 'text-amber-900'],
                    red: ['bg-red-50', 'border-red-200', 'text-red-800'],
                    sky: ['bg-sky-50', 'border-sky-200', 'text-sky-900'],
                };
                const cls = toneMap[sikonInfo.tone] || toneMap.sky;
                sikonEl.classList.add(...cls);
                sikonEl.textContent = sikonInfo.text;
                sikonEl.classList.remove('hidden');
            } else {
                sikonEl.textContent = '';
                sikonEl.classList.add('hidden');
            }
        }

        const choicesBox = document.getElementById('evac-route-choices');
        const choicesHeading = choicesBox?.querySelector('p');
        const choicesList = document.getElementById('evac-route-choices-list');
        if (choicesBox && choicesList) {
            choicesList.replaceChildren();
            if (choicesHeading) {
                choicesHeading.textContent = routeChoices?.heading || 'Pilihan Posko Terdekat (Jarak Jalan)';
            }
            const items = Array.isArray(routeChoices?.items) ? routeChoices.items : [];
            const minItems = routeChoices?.allowSingleItem ? 1 : 2;
            if (items.length >= minItems) {
                items.forEach((item) => {
                    const isSelected = Number(item.p.id) === Number(activePostId);
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = isSelected
                        ? 'px-2.5 py-1 rounded-lg border text-[11px] font-bold transition-colors cursor-pointer bg-[#162A45] text-white border-[#162A45]'
                        : 'px-2.5 py-1 rounded-lg border text-[11px] font-bold transition-colors cursor-pointer bg-sky-50 hover:bg-sky-100 text-[#162A45] border-sky-200';
                    const suffix = item.isPrimary ? ' · Utama' : (item.isWater ? ' · Dermaga' : '');
                    btn.textContent = item.customLabel || `${shortPostChipName(item.p.name)} (${item.sortKm.toFixed(2)} km${suffix})`;
                    btn.addEventListener('click', () => {
                        if (isSelected) return;
                        const nextChoices = routeChoices.followUpChoices || routeChoices;
                        window.drawEvacRouteTo(item.p.longitude, item.p.latitude, item.p.name, {
                            ...(routeChoices.baseOpts || {}),
                            originRoad: routeChoices.originRoad,
                            sikonInfo: buildSikonInfo(routeChoices.originRoad, item.p, item.isPrimary),
                            routeChoices: nextChoices,
                            activePostId: item.p.id,
                        });
                    });
                    choicesList.appendChild(btn);
                });
                choicesBox.classList.remove('hidden');
            } else {
                choicesBox.classList.add('hidden');
            }
        }
    }

    async function fetchJsonWithTimeout(url, timeoutMs = 3500, signalOverride = null) {
        const ctrl = new AbortController();
        const timer = setTimeout(() => ctrl.abort(), timeoutMs);
        if (signalOverride) {
            if (signalOverride.aborted) {
                ctrl.abort();
            } else {
                signalOverride.addEventListener('abort', () => ctrl.abort(), { once: true });
            }
        }
        try {
            const res = await fetch(url, { signal: ctrl.signal });
            if (!res.ok) throw new Error(`HTTP ${res.status}`);
            return await res.json();
        } finally {
            clearTimeout(timer);
        }
    }

    function syncRouteToggleBtn(isActive, isLoading = false) {
        const btn = document.getElementById('btn-route-nearest');
        if (!btn) return;
        btn.setAttribute('aria-pressed', isActive ? 'true' : 'false');
        btn.textContent = isLoading ? 'Mencari Rute...' : 'Rute Posko Terdekat';
        btn.classList.toggle('bg-[#F26513]', isActive);
        btn.classList.toggle('border-[#F26513]', isActive);
        btn.classList.toggle('hover:bg-[#D9530A]', isActive);
        btn.classList.toggle('text-white', isActive);
        btn.classList.toggle('bg-[#F8F9FB]', !isActive);
        btn.classList.toggle('border-[#DCE3EC]', !isActive);
        btn.classList.toggle('hover:bg-[#FFF3E8]', !isActive);
        btn.classList.toggle('text-[#162A45]', !isActive);
    }

    window.toggleNearestPostRoute = function () {
        const panel = document.getElementById('evac-route-panel');
        const isShowing = Boolean(window.activeEvacRoute) || (panel && !panel.classList.contains('hidden'));
        if (isShowing) {
            window.clearEvacRoute();
            return;
        }
        window.clearClickedOriginPoint();
        window.routeToNearestPost();
    };

    window.clearEvacRoute = function () {
        routeRequestSeq++;
        if (activeRouteFetchCtrl) {
            try { activeRouteFetchCtrl.abort(); } catch (_) {}
            activeRouteFetchCtrl = null;
        }
        window.stopEvacSimulation();
        window.clearClickedOriginPoint();
        window.activeEvacRoute = null;
        if (window.jageMap && window.jageMap.getSource('evac-route')) {
            window.jageMap.getSource('evac-route').setData({ type: 'FeatureCollection', features: [] });
        }
        if (window.jageMap && window.jageMap.getSource('evac-route-connector')) {
            window.jageMap.getSource('evac-route-connector').setData({ type: 'FeatureCollection', features: [] });
        }
        document.getElementById('evac-route-origin')?.classList.add('hidden');
        renderRouteSikonAndChoices(null, null, null);
        document.getElementById('evac-route-panel')?.classList.add('hidden');
        syncRouteToggleBtn(false, false);
    };

    window.drawEvacRouteTo = async function (destLng, destLat, destName, opts = {}) {
        if (!window.jageMap) return;
        window.closeAllMapPopups(true);
        const mySeq = ++routeRequestSeq;
        if (activeRouteFetchCtrl) {
            try { activeRouteFetchCtrl.abort(); } catch (_) {}
        }
        activeRouteFetchCtrl = new AbortController();
        window.stopEvacSimulation();

        let startLng = {{ $selectedVillage?->longitude ?? 109.304 }};
        let startLat = {{ $selectedVillage?->latitude ?? 1.362 }};
        let originLabel = null;
        let customOrigin = null;
        if (opts && opts.startLng != null && opts.startLat != null && isFinite(Number(opts.startLng)) && isFinite(Number(opts.startLat))) {
            startLng = Number(opts.startLng);
            startLat = Number(opts.startLat);
            originLabel = opts.originLabel || 'Titik pilihan di peta';
            customOrigin = { lat: startLat, lng: startLng };
        } else if (window.clickedOriginPoint && isFinite(Number(window.clickedOriginPoint.lng)) && isFinite(Number(window.clickedOriginPoint.lat))) {
            startLng = Number(window.clickedOriginPoint.lng);
            startLat = Number(window.clickedOriginPoint.lat);
            originLabel = window.clickedOriginPoint.label || 'Titik pilihan di peta';
            customOrigin = { lat: startLat, lng: startLng };
        } else if (userGpsMarker) {
            const ll = userGpsMarker.getLngLat();
            startLng = ll.lng;
            startLat = ll.lat;
            originLabel = 'Lokasi GPS Anda';
            customOrigin = { lat: startLat, lng: startLng };
        } else if (window.jageLastKnownGps && isFinite(Number(window.jageLastKnownGps.lat)) && isFinite(Number(window.jageLastKnownGps.lng))) {
            startLng = Number(window.jageLastKnownGps.lng);
            startLat = Number(window.jageLastKnownGps.lat);
            originLabel = 'Lokasi GPS Anda';
            customOrigin = { lat: startLat, lng: startLng };
        }

        const cacheKey = `${startLng.toFixed(4)},${startLat.toFixed(4)}->${Number(destLng).toFixed(4)},${Number(destLat).toFixed(4)}`;
        const cachedRoute = routeOsrmCache.get(cacheKey);
        syncRouteToggleBtn(true, !opts.skipFitBounds && !opts.precomputedRoute && !cachedRoute);

        const straightKm = haversineKm([startLng, startLat], [destLng, destLat]);
        let routeGeom = { type: 'LineString', coordinates: [[startLng, startLat], [destLng, destLat]] };
        let distKm = straightKm.toFixed(2);
        let etaMin = Math.max(2, Math.round((straightKm / 20) * 60));
        let modeNote = 'Estimasi garis lurus';
        let isDirectFallback = true;

        const readyRoute = (opts && opts.precomputedRoute && opts.precomputedRoute.geometry)
            ? opts.precomputedRoute
            : cachedRoute;

        if (readyRoute && readyRoute.geometry) {
            routeGeom = readyRoute.geometry;
            distKm = readyRoute.distKm;
            etaMin = readyRoute.etaMin;
            modeNote = readyRoute.modeNote || 'Jaringan jalan OSRM';
            isDirectFallback = Boolean(readyRoute.isDirectFallback);
        } else {
            try {
                const url = `https://router.project-osrm.org/route/v1/driving/${startLng},${startLat};${destLng},${destLat}?overview=full&geometries=geojson`;
                const json = await fetchJsonWithTimeout(url, 6000, activeRouteFetchCtrl.signal);
                if (mySeq !== routeRequestSeq) return;
                if (json.code === 'Ok' && json.routes?.length) {
                    const osrmKm = json.routes[0].distance / 1000;
                    // Tolak detour OSRM yang tidak wajar akibat jalan lokal/penyeberangan belum tersambung di OSM
                    if (osrmKm <= Math.max(4.0, straightKm * 3.0)) {
                        routeGeom = json.routes[0].geometry;
                        distKm = osrmKm.toFixed(2);
                        etaMin = Math.max(1, Math.round(json.routes[0].duration / 60));
                        modeNote = 'Jaringan jalan OSRM';
                        isDirectFallback = false;
                        if (routeOsrmCache.size >= 40) {
                            const oldestKey = routeOsrmCache.keys().next().value;
                            if (oldestKey) routeOsrmCache.delete(oldestKey);
                        }
                        routeOsrmCache.set(cacheKey, {
                            geometry: routeGeom,
                            distKm,
                            etaMin,
                            modeNote,
                            isDirectFallback: false,
                        });
                    } else {
                        distKm = straightKm.toFixed(2);
                        etaMin = Math.max(2, Math.round((straightKm / 15) * 60));
                        modeNote = 'Jarak lurus — jalan OSM terputus, gunakan akses lokal/perahu';
                        isDirectFallback = true;
                    }
                }
            } catch (err) {
                if (mySeq !== routeRequestSeq) return;
                // Fallback garis lurus bila OSRM timeout (>6 detik) atau offline
            }
        }

        if (!distKm || Number(distKm) === 0) {
            distKm = Math.max(0.05, straightKm).toFixed(2);
            etaMin = Math.max(1, Math.round((parseFloat(distKm) / 20) * 60));
        }

        const fc = { type: 'FeatureCollection', features: [{ type: 'Feature', geometry: routeGeom }] };
        if (window.jageMap.getSource('evac-route')) {
            window.jageMap.getSource('evac-route').setData(fc);
            if (window.jageMap.getLayer('evac-route-line')) {
                window.jageMap.setPaintProperty('evac-route-line', 'line-dasharray', isDirectFallback ? [2, 2] : [1, 0]);
            }
        } else {
            window.jageMap.addSource('evac-route', { type: 'geojson', data: fc });
            window.jageMap.addLayer({
                id: 'evac-route-casing',
                type: 'line',
                source: 'evac-route',
                layout: { 'line-join': 'round', 'line-cap': 'round' },
                paint: { 'line-color': '#FFFFFF', 'line-width': 7.5, 'line-opacity': 0.95 }
            });
            window.jageMap.addLayer({
                id: 'evac-route-line',
                type: 'line',
                source: 'evac-route',
                layout: { 'line-join': 'round', 'line-cap': 'round' },
                paint: {
                    'line-color': '#F26513',
                    'line-width': 4.5,
                    'line-dasharray': isDirectFallback ? [2, 2] : [1, 0]
                }
            });
        }
        const coords = routeGeom.coordinates;
        const startGapKm = (!isDirectFallback && Array.isArray(coords) && coords.length >= 2)
            ? haversineKm([startLng, startLat], coords[0])
            : 0;
        const endGapKm = (!isDirectFallback && Array.isArray(coords) && coords.length >= 2)
            ? haversineKm(coords[coords.length - 1], [destLng, destLat])
            : 0;

        const connectorFeatures = [];
        const simCoords = Array.isArray(coords) ? coords.slice() : [];
        if (startGapKm > 0.025 && startGapKm <= 0.08) {
            connectorFeatures.push({
                type: 'Feature',
                geometry: { type: 'LineString', coordinates: [[startLng, startLat], coords[0]] },
            });
            simCoords.unshift([startLng, startLat]);
        }
        if (endGapKm > 0.025 && endGapKm <= 0.08) {
            connectorFeatures.push({
                type: 'Feature',
                geometry: { type: 'LineString', coordinates: [coords[coords.length - 1], [destLng, destLat]] },
            });
            simCoords.push([destLng, destLat]);
        }
        if (!isDirectFallback && startGapKm > 0.08) {
            const offRoadLabel = startGapKm >= 1
                ? `${startGapKm.toFixed(1)} km`
                : `${Math.round(startGapKm * 1000)} m`;
            modeNote = `${modeNote} · titik asal ~${offRoadLabel} dari jalan OSM, gunakan Rute Google Maps untuk gang/jalan lokal`;
        }
        const connectorFc = { type: 'FeatureCollection', features: connectorFeatures };
        if (window.jageMap.getSource('evac-route-connector')) {
            window.jageMap.getSource('evac-route-connector').setData(connectorFc);
        } else {
            window.jageMap.addSource('evac-route-connector', { type: 'geojson', data: connectorFc });
            window.jageMap.addLayer({
                id: 'evac-route-connector-line',
                type: 'line',
                source: 'evac-route-connector',
                layout: { 'line-join': 'round', 'line-cap': 'round' },
                paint: {
                    'line-color': '#F26513',
                    'line-width': 3,
                    'line-dasharray': [1.5, 2],
                    'line-opacity': 0.9,
                },
            });
        }
        if (window.jageMap.getLayer('evac-route-connector-line')) window.jageMap.moveLayer('evac-route-connector-line');
        if (window.jageMap.getLayer('evac-route-casing')) window.jageMap.moveLayer('evac-route-casing');
        if (window.jageMap.getLayer('evac-route-line')) window.jageMap.moveLayer('evac-route-line');
        if (window.jageMap.getLayer('village-points-circle')) window.jageMap.moveLayer('village-points-circle');

        window.activeEvacRoute = { coords: simCoords, distKm, etaMin, modeNote, destName, destLng, destLat, startLng, startLat, originLabel };
        if (!opts.skipFitBounds) {
            const bounds = coords.reduce((b, c) => b.extend(c), new maplibregl.LngLatBounds(coords[0], coords[0]));
            bounds.extend([startLng, startLat]);
            bounds.extend([destLng, destLat]);
            window.jageMap.fitBounds(bounds, { padding: 60, maxZoom: 15 });
        }

        document.getElementById('btn-sim-evac')?.classList.remove('hidden');
        document.getElementById('btn-live-gps')?.classList.remove('hidden');
        document.getElementById('evac-gmaps-link')?.classList.remove('hidden');
        document.getElementById('evac-streetview-link')?.classList.remove('hidden');

        const panel = document.getElementById('evac-route-panel');
        document.getElementById('evac-route-target').textContent = destName;
        const originEl = document.getElementById('evac-route-origin');
        if (originEl) {
            if (originLabel) {
                originEl.textContent = `Dari: ${originLabel} (${startLat.toFixed(5)}, ${startLng.toFixed(5)})`;
                originEl.classList.remove('hidden');
            } else {
                originEl.textContent = '';
                originEl.classList.add('hidden');
            }
        }
        let rangeWarn = '';
        if (opts && opts.isAutoRecommend) {
            const dVal = Number(distKm);
            if (dVal <= 5.0) {
                rangeWarn = ' · Sangat dekat (≤ 5 km)';
            } else if (dVal <= 10.0) {
                rangeWarn = ' · Terjangkau (5–10 km)';
            } else {
                rangeWarn = ' · Jarak >10 km (pastikan akses aman)';
            }
        } else if (Number(distKm) > 10.0) {
            rangeWarn = ' · Jarak >10 km (pastikan akses aman)';
        }
        document.getElementById('evac-route-meta').textContent = `${distKm} km · ~${etaMin} menit (${modeNote})${rangeWarn}`;
        const matchedDestPost = (window.jagePosts || []).find(p =>
            p.latitude !== null && p.longitude !== null
            && Math.abs(Number(p.longitude) - Number(destLng)) < 1e-4
            && Math.abs(Number(p.latitude) - Number(destLat)) < 1e-4
        ) || null;
        const effectiveSikon = opts?.sikonInfo
            || (matchedDestPost ? buildSikonInfo(opts?.originRoad || resolveOriginRoadStatus(window.clickedOriginPoint?.villageId ?? null, startLng, startLat), matchedDestPost, false) : null);
        renderRouteSikonAndChoices(effectiveSikon, opts?.routeChoices || null, opts?.activePostId ?? matchedDestPost?.id ?? null);
        const gmapsLink = document.getElementById('evac-gmaps-link');
        if (gmapsLink) {
            gmapsLink.href = buildGoogleMapsDirUrl(destLat, destLng, customOrigin);
        }
        const svLink = document.getElementById('evac-streetview-link');
        if (svLink) {
            svLink.href = window.jageGoogleMapsPlaceUrl(destLat, destLng);
        }
        panel?.classList.remove('hidden');
        syncRouteToggleBtn(true, false);
    };

    window.routeToNearestPost = async function (opts = {}) {
        if (!window.jagePosts.length) return;
        window.closeAllMapPopups(true);
        const mySeq = ++routeRequestSeq;
        if (activeRouteFetchCtrl) {
            try { activeRouteFetchCtrl.abort(); } catch (_) {}
        }
        activeRouteFetchCtrl = new AbortController();
        syncRouteToggleBtn(true, true);

        let refLng = {{ $selectedVillage?->longitude ?? 109.304 }};
        let refLat = {{ $selectedVillage?->latitude ?? 1.362 }};
        let effectiveVillageId = {{ $selectedVillage?->id ?? 'null' }};
        let effectiveOriginLabel = null;
        if (opts && opts.startLng != null && opts.startLat != null && isFinite(Number(opts.startLng)) && isFinite(Number(opts.startLat))) {
            refLng = Number(opts.startLng);
            refLat = Number(opts.startLat);
            effectiveVillageId = opts.villageId !== undefined ? opts.villageId : null;
            effectiveOriginLabel = opts.originLabel || 'Titik pilihan di peta';
        } else if (window.clickedOriginPoint && isFinite(Number(window.clickedOriginPoint.lng)) && isFinite(Number(window.clickedOriginPoint.lat))) {
            refLng = Number(window.clickedOriginPoint.lng);
            refLat = Number(window.clickedOriginPoint.lat);
            effectiveVillageId = window.clickedOriginPoint.villageId ?? null;
            effectiveOriginLabel = window.clickedOriginPoint.label || 'Titik pilihan di peta';
        } else if (userGpsMarker) {
            const ll = userGpsMarker.getLngLat();
            refLng = ll.lng;
            refLat = ll.lat;
            effectiveOriginLabel = 'Lokasi GPS Anda';
        } else if (window.jageLastKnownGps && isFinite(Number(window.jageLastKnownGps.lat)) && isFinite(Number(window.jageLastKnownGps.lng))) {
            refLng = Number(window.jageLastKnownGps.lng);
            refLat = Number(window.jageLastKnownGps.lat);
            effectiveOriginLabel = 'Lokasi GPS Anda';
        }

        let refVillageCenter = [{{ $selectedVillage?->longitude ?? 109.304 }}, {{ $selectedVillage?->latitude ?? 1.362 }}];
        if (effectiveVillageId !== null) {
            const matchedV = (window.jageVillages || []).find(v => Number(v.id) === Number(effectiveVillageId));
            if (matchedV && matchedV.longitude !== null && matchedV.latitude !== null) {
                refVillageCenter = [Number(matchedV.longitude), Number(matchedV.latitude)];
            }
        }

        const routeOpts = effectiveOriginLabel
            ? { isAutoRecommend: true, startLng: refLng, startLat: refLat, originLabel: effectiveOriginLabel }
            : { isAutoRecommend: true };

        const allRanked = window.jagePosts
            .filter(p => String(p.status || '').toLowerCase() !== 'nonaktif' && p.latitude !== null && p.longitude !== null)
            .map(p => ({ p, km: haversineKm([refLng, refLat], [p.longitude, p.latitude]) }))
            .sort((a, b) => a.km - b.km);

        if (!allRanked.length) {
            syncRouteToggleBtn(false, false);
            return;
        }

        const withinRadius = allRanked.filter(item => item.km <= 10.0);
        if (!withinRadius.length) {
            window.stopEvacSimulation();
            window.activeEvacRoute = null;
            if (window.jageMap && window.jageMap.getSource('evac-route')) {
                window.jageMap.getSource('evac-route').setData({ type: 'FeatureCollection', features: [] });
            }
            if (window.jageMap && window.jageMap.getSource('evac-route-connector')) {
                window.jageMap.getSource('evac-route-connector').setData({ type: 'FeatureCollection', features: [] });
            }
            const nearest = allRanked[0];
            document.getElementById('evac-route-target').textContent = 'Belum Ada Posko Terdaftar (≤ 10 km)';
            const originEl = document.getElementById('evac-route-origin');
            if (originEl) {
                if (effectiveOriginLabel) {
                    originEl.textContent = `Dari: ${effectiveOriginLabel} (${refLat.toFixed(5)}, ${refLng.toFixed(5)})`;
                    originEl.classList.remove('hidden');
                } else {
                    originEl.textContent = '';
                    originEl.classList.add('hidden');
                }
            }
            document.getElementById('evac-route-meta').textContent =
                `Posko terdekat (${nearest.p.name}) berjarak ${nearest.km.toFixed(1)} km (>10 km). Evakuasi mandiri ke kantor desa / dataran tinggi terdekat, hubungi Pusdalops BPBD (0821-4930-0028), atau klik pin posko biru di peta bila ingin rute manual.`;
            renderRouteSikonAndChoices(null, null, null);
            document.getElementById('btn-sim-evac')?.classList.add('hidden');
            document.getElementById('btn-live-gps')?.classList.add('hidden');
            document.getElementById('evac-gmaps-link')?.classList.add('hidden');
            const placeFallbackLink = document.getElementById('evac-streetview-link');
            if (placeFallbackLink) {
                placeFallbackLink.href = window.jageGoogleMapsPlaceUrl(refLat, refLng);
                placeFallbackLink.classList.remove('hidden');
            }
            document.getElementById('evac-route-panel')?.classList.remove('hidden');
            syncRouteToggleBtn(true, false);
            return;
        }

        const road = resolveOriginRoadStatus(effectiveVillageId, refLng, refLat);
        const dermagaPosts = withinRadius.filter(item => isDermagaPost(item.p));
        const boatPosts = [
            ...dermagaPosts,
            ...withinRadius.filter(item => !isDermagaPost(item.p) && supportsBoatAccess(item.p)),
        ];
        const landPosts = withinRadius.filter(item => !isDermagaPost(item.p));
        const preferWater = road.status === 'wajib_perahu';
        const primaryPool = preferWater
            ? (boatPosts.length ? boatPosts : landPosts)
            : (landPosts.length ? landPosts : dermagaPosts);
        const altPool = preferWater
            ? (boatPosts.length ? landPosts.filter(x => !supportsBoatAccess(x.p)) : [])
            : (landPosts.length ? dermagaPosts : []);

        const distFromSelectedKm = haversineKm([refLng, refLat], refVillageCenter);
        const sameVillagePosts = (effectiveVillageId !== null && distFromSelectedKm <= 10.0)
            ? primaryPool.filter(item => Number(item.p.village_id) === Number(effectiveVillageId))
            : [];
        const otherPrimary = (effectiveVillageId !== null && distFromSelectedKm <= 10.0)
            ? primaryPool.filter(item => Number(item.p.village_id) !== Number(effectiveVillageId))
            : primaryPool;
        const primaryCandidates = [...sameVillagePosts, ...otherPrimary].slice(0, 3);
        const altCandidate = altPool.length > 0 ? altPool[0] : null;

        const uniqueMap = new Map();
        primaryCandidates.forEach(c => uniqueMap.set(String(c.p.id), c));
        if (altCandidate) uniqueMap.set(String(altCandidate.p.id), altCandidate);

        const evaluated = await rankCandidatesWithOsrmTable(
            refLng,
            refLat,
            Array.from(uniqueMap.values()),
            3500,
            activeRouteFetchCtrl.signal
        );
        if (mySeq !== routeRequestSeq) return;

        const evaluatedById = new Map(evaluated.map(item => [String(item.p.id), item]));
        const bestPrimary = primaryCandidates
            .map(c => evaluatedById.get(String(c.p.id)) || { ...c, sortKm: c.km, usedOsrm: false })
            .sort((a, b) => a.sortKm - b.sortKm)[0];

        const remainingOthers = evaluated
            .filter(item => String(item.p.id) !== String(bestPrimary.p.id))
            .slice(0, 2);

        const routeChoices = {
            originRoad: road,
            baseOpts: routeOpts,
            items: [bestPrimary, ...remainingOthers].map((item, idx) => ({
                p: item.p,
                sortKm: item.sortKm,
                isPrimary: idx === 0,
                isWater: isDermagaPost(item.p),
            })),
        };

        const isSameVillageBest = effectiveVillageId !== null && Number(bestPrimary.p.village_id) === Number(effectiveVillageId);
        if (!isSameVillageBest && bestPrimary.sortKm > 6.0) {
            window.stopEvacSimulation();
            window.activeEvacRoute = null;
            if (window.jageMap && window.jageMap.getSource('evac-route')) {
                window.jageMap.getSource('evac-route').setData({ type: 'FeatureCollection', features: [] });
            }
            if (window.jageMap && window.jageMap.getSource('evac-route-connector')) {
                window.jageMap.getSource('evac-route-connector').setData({ type: 'FeatureCollection', features: [] });
            }
            document.getElementById('evac-route-target').textContent = 'Belum Ada Posko Resmi Terdaftar (≤ 6 km)';
            const originEl = document.getElementById('evac-route-origin');
            if (originEl) {
                if (effectiveOriginLabel) {
                    originEl.textContent = `Dari: ${effectiveOriginLabel} (${refLat.toFixed(5)}, ${refLng.toFixed(5)})`;
                    originEl.classList.remove('hidden');
                } else {
                    originEl.textContent = '';
                    originEl.classList.add('hidden');
                }
            }
            document.getElementById('evac-route-meta').textContent =
                `Posko terdaftar terdekat (${bestPrimary.p.name}) berjarak ${bestPrimary.sortKm.toFixed(1)} km di desa lain. Utamakan evakuasi mandiri ke Kantor Desa / sekolah / tempat ibadah di dataran tinggi terdekat, atau hubungi Pusdalops BPBD (0821-4930-0028). Operator Desa dapat mendaftarkan posko desa di Dashboard Operator.`;
            const originTone = road.status === 'wajib_perahu' ? 'red' : (road.status === 'terbatas' ? 'amber' : 'sky');
            renderRouteSikonAndChoices(
                {
                    tone: originTone,
                    text: `Kondisi Akses — Asal${road.villageName ? ' (' + road.villageName + ')' : ''}: ${roadAccessBadgeText(road.status)}.${road.note ? ' Catatan: ' + road.note : ''}`,
                },
                {
                    originRoad: road,
                    baseOpts: routeOpts,
                    heading: 'Opsi Tambahan (Lintas Desa > 6 km)',
                    allowSingleItem: true,
                    followUpChoices: routeChoices,
                    items: [{
                        p: bestPrimary.p,
                        sortKm: bestPrimary.sortKm,
                        isPrimary: true,
                        isWater: isDermagaPost(bestPrimary.p),
                        customLabel: `Tetap Lihat Rute ke ${shortPostChipName(bestPrimary.p.name)} (${bestPrimary.sortKm.toFixed(1)} km)`,
                    }],
                },
                null
            );
            document.getElementById('btn-sim-evac')?.classList.add('hidden');
            document.getElementById('btn-live-gps')?.classList.add('hidden');
            document.getElementById('evac-gmaps-link')?.classList.add('hidden');
            const placeFallbackLink = document.getElementById('evac-streetview-link');
            if (placeFallbackLink) {
                placeFallbackLink.href = window.jageGoogleMapsPlaceUrl(refLat, refLng);
                placeFallbackLink.classList.remove('hidden');
            }
            document.getElementById('evac-route-panel')?.classList.remove('hidden');
            syncRouteToggleBtn(true, false);
            return;
        }

        const sikonInfo = buildSikonInfo(road, bestPrimary.p, true);
        window.drawEvacRouteTo(bestPrimary.p.longitude, bestPrimary.p.latitude, bestPrimary.p.name, {
            ...routeOpts,
            originRoad: road,
            sikonInfo,
            routeChoices,
            activePostId: bestPrimary.p.id,
        });
    };

    window.riverLayerVisible = false;
    window.toggleRiverLayer = async function () {
        if (!window.jageMap) return;
        const btn = document.getElementById('btn-toggle-river');
        if (!window.jageMap.getSource('sungai-osm')) {
            try {
                const res = await fetch('/data/sungai_osm_sambas.geojson');
                const riverGj = await res.json();
                window.jageAddOsmRiverLayers(window.jageMap, 'sungai-osm', 'sungai-osm', riverGj);
                window.riverLayerVisible = true;
                if (window.jageMap.getLayer('village-points-circle')) {
                    window.jageMap.moveLayer('village-points-circle');
                }
            } catch (err) {
                console.warn('Gagal memuat layer sungai Sambas:', err);
                return;
            }
        } else {
            window.riverLayerVisible = !window.riverLayerVisible;
            window.jageSetRiverLayersVisibility(window.jageMap, 'sungai-osm', window.riverLayerVisible);
        }
        if (btn) {
            btn.classList.toggle('bg-sky-600', window.riverLayerVisible);
            btn.classList.toggle('text-white', window.riverLayerVisible);
            btn.classList.toggle('bg-[#F8F9FB]', !window.riverLayerVisible);
            btn.classList.toggle('text-[#162A45]', !window.riverLayerVisible);
        }
        updatePublicAnalysisMenuLabel();
    };

    window.dasLayerVisible = false;
    window.toggleDasLayer = async function () {
        if (!window.jageMap) return;
        const btn = document.getElementById('btn-toggle-das');
        if (!window.jageMap.getSource('batas-das-sambas')) {
            try {
                const res = await fetch('/data/batas_das_sambas.geojson');
                const dasGj = await res.json();
                window.jageMap.addSource('batas-das-sambas', { type: 'geojson', data: dasGj });
                window.jageMap.addLayer({
                    id: 'batas-das-fill',
                    type: 'fill',
                    source: 'batas-das-sambas',
                    paint: { 'fill-color': '#0284C7', 'fill-opacity': 0.10 }
                });
                window.jageMap.addLayer({
                    id: 'batas-das-line',
                    type: 'line',
                    source: 'batas-das-sambas',
                    paint: { 'line-color': '#0369A1', 'line-width': 2.2, 'line-dasharray': [3, 2] }
                });
                window.dasLayerVisible = true;
                if (window.jageMap.getLayer('village-points-circle')) {
                    window.jageMap.moveLayer('village-points-circle');
                }
            } catch (err) {
                console.warn('Gagal memuat layer DAS Sambas:', err);
                return;
            }
        } else {
            window.dasLayerVisible = !window.dasLayerVisible;
            const vis = window.dasLayerVisible ? 'visible' : 'none';
            window.jageMap.setLayoutProperty('batas-das-fill', 'visibility', vis);
            window.jageMap.setLayoutProperty('batas-das-line', 'visibility', vis);
        }
        if (btn) {
            btn.classList.toggle('bg-[#0284C7]', window.dasLayerVisible);
            btn.classList.toggle('text-white', window.dasLayerVisible);
            btn.classList.toggle('bg-[#F8F9FB]', !window.dasLayerVisible);
            btn.classList.toggle('text-[#162A45]', !window.dasLayerVisible);
        }
        updatePublicAnalysisMenuLabel();
    };

    try {
        const res = await fetch("{{ route('public.map-data') }}");
        const data = await res.json();

        window.jageVillages = data.villages || [];
        if (window.jageDesaGeoJson && window.jageMap.getSource('batas-desa')) {
            const byAdm4 = {};
            window.jageVillages.forEach(v => {
                if (v.code_adm4) byAdm4[v.code_adm4] = v;
            });
            (window.jageDesaGeoJson.features || []).forEach(feat => {
                const p = feat.properties || {};
                const liveV = byAdm4[p.code_adm4 || ''];
                if (liveV) {
                    p.bpbd_flood_years_count = Number(liveV.bpbd_flood_years_count || 0);
                    p.bpbd_flood_years = Array.isArray(liveV.bpbd_flood_years) ? liveV.bpbd_flood_years : (p.bpbd_flood_years || []);
                    p.flood_history_source = liveV.flood_history_source || 'Arsip BPBD 2017–2025';
                }
            });
            window.jageMap.getSource('batas-desa').setData(window.jageDesaGeoJson);
        }
        renderVillagePointsLayer();

        const floodedVillagesCount = window.jageVillages.filter(v => Number(v.bpbd_flood_years_count || 0) > 0).length;
        const villageCountEl = document.getElementById('legend-village-count');
        if (villageCountEl) {
            villageCountEl.textContent = String(floodedVillagesCount);
        }

        const verifiedReports = data.verified_reports || [];
        const floodCountEl = document.getElementById('legend-flood-count');
        if (floodCountEl) floodCountEl.textContent = String(verifiedReports.length);

        verifiedReports.forEach(r => {
            const floodPop = new maplibregl.Popup({ offset: PIN_POPUP_OFFSET }).setHTML(
                `<div class="jage-pop">
                    <div class="jage-pop-head">
                        <span class="jage-pop-badge jage-pop-badge--flood">Banjir Terverifikasi</span>
                        <p class="jage-pop-title">Desa ${escapeMapPopup(r.village_name)}</p>
                        <p class="jage-pop-sub">Kode: ${escapeMapPopup(r.report_code ?? '-')}</p>
                    </div>
                    <div class="jage-pop-stat">
                        <div class="jage-pop-stat-row">
                            <span style="color:#64748B;font-weight:600;">Tinggi Air</span>
                            <span style="color:#7C3AED;font-weight:800;">${escapeMapPopup(r.water_level_label)}</span>
                        </div>
                        ${r.verified_depth_label ? `<div class="jage-pop-stat-row" style="margin-top:4px;"><span style="color:#64748B;font-weight:600;">Terukur Lapangan</span><span style="color:#0F766E;font-weight:800;">${escapeMapPopup(r.verified_depth_label)}</span></div>` : ''}
                    </div>
                </div>`
            );
            floodPop.on('open', () => window.closeAllMapPopups(true, floodPop));
            const marker = new maplibregl.Marker({ color: '#9333EA' })
                .setLngLat([r.longitude, r.latitude])
                .setPopup(floodPop)
                .addTo(map);
            window.jageFloodMarkers.push(marker);
        });

        window.jagePosts = data.evacuation_posts || [];
        const poskoCountEl = document.getElementById('legend-posko-count');
        if (poskoCountEl) poskoCountEl.textContent = String(window.jagePosts.length);

        window.jagePosts.forEach(p => {
            const safeName = String(p.name || '').replace(/'/g, "\\'");
            const badgeOfficial = p.is_official
                ? `<span class="jage-pop-badge jage-pop-badge--official">Resmi Renkon BPBD</span>`
                : '';
            const occ = Number(p.occupancy || 0);
            const cap = Math.max(1, Number(p.capacity || 0));
            const pct = Math.min(100, Math.round((occ / cap) * 100));
            const gmapsHref = buildGoogleMapsDirUrl(p.latitude, p.longitude);
            const gmPlaceHref = window.jageGoogleMapsPlaceUrl(p.latitude, p.longitude);
            const poskoPop = new maplibregl.Popup({ offset: PIN_POPUP_OFFSET }).setHTML(
                `<div class="jage-pop">
                    <div class="jage-pop-head">
                        ${badgeOfficial}
                        <p class="jage-pop-title">${escapeMapPopup(p.name)}</p>
                        <p class="jage-pop-sub">${escapeMapPopup(p.post_category || 'Posko Evakuasi')} · Status: ${escapeMapPopup(p.status)}</p>
                    </div>
                    <div class="jage-pop-stat">
                        <div class="jage-pop-stat-row">
                            <span style="color:#64748B;font-weight:600;">Kapasitas</span>
                            <span style="color:#0284C7;font-weight:800;">${occ}/${p.capacity} Jiwa</span>
                        </div>
                        <div class="jage-pop-bar"><span style="width:${pct}%;"></span></div>
                    </div>
                    <div class="jage-pop-actions">
                        <button type="button" onclick="drawEvacRouteTo(${p.longitude}, ${p.latitude}, '${safeName}')" class="jage-pop-btn jage-pop-btn--primary" style="grid-column:auto;">
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><path d="M3 17l6-6 4 4 8-8"/><path d="M14 7h7v7"/></svg>
                            <span>Rute di Peta</span>
                        </button>
                        <a href="${gmapsHref}" target="_blank" rel="noopener noreferrer" class="jage-pop-btn jage-pop-btn--gmaps">Rute Maps ↗</a>
                        <a href="${gmPlaceHref}" target="_blank" rel="noopener noreferrer" class="jage-pop-btn jage-pop-btn--sv" style="grid-column:1 / -1;">Google Maps &amp; 360° ↗</a>
                    </div>
                </div>`
            );
            poskoPop.on('open', () => window.closeAllMapPopups(true, poskoPop));
            const marker = new maplibregl.Marker({ color: '#0284C7' })
                .setLngLat([p.longitude, p.latitude])
                .setPopup(poskoPop)
                .addTo(map);
            window.jagePoskoMarkers.push(marker);
        });

        if (data.bwsk_pda?.enabled && Array.isArray(data.bwsk_pda.stations)) {
            data.bwsk_pda.stations.forEach(st => {
                if (st.latitude === null || st.longitude === null) return;
                const pdaEl = document.createElement('div');
                pdaEl.className = 'w-4 h-4 rounded-full bg-teal-600 border-2 border-white shadow-md cursor-pointer';
                pdaEl.title = `PDA ${st.name}`;
                const th = st.thresholds_cm || {};
                const thText = (th.waspada || th.siaga || th.awas)
                    ? `Waspada ${th.waspada ?? '-'} · Siaga ${th.siaga ?? '-'} · Awas ${th.awas ?? '-'} cm`
                    : 'Ambang TMA belum tersedia';
                const pdaPop = new maplibregl.Popup({ offset: 14 }).setHTML(
                    `<div style="font-size:11px;line-height:1.4;color:#162A45;">
                        <span style="display:inline-block;margin-bottom:2px;padding:1px 6px;border-radius:6px;background:#0D9488;color:#fff;font-size:11px;font-weight:700;">Pos Duga Air BWSK I</span><br>
                        <strong>${escapeMapPopup(st.name)}</strong> (${escapeMapPopup(st.station_code)})<br>
                        <span style="color:#5A6B82;">${escapeMapPopup(st.river)} · Zona ${escapeMapPopup(st.das_zone)}</span>
                        <hr style="margin:4px 0;border-color:#E5E9F0;">
                        <div><strong>Periode:</strong> ${escapeMapPopup(st.observation_period || '-')}</div>
                        <div><strong>TMA Maks/Min:</strong> ${st.max_tma_cm ?? '-'} / ${st.min_tma_cm ?? '-'} cm</div>
                        <div><strong>Ambang:</strong> ${escapeMapPopup(thText)}</div>
                    </div>`
                );
                pdaPop.on('open', () => window.closeAllMapPopups(true, pdaPop));
                const pdaMarker = new maplibregl.Marker({ element: pdaEl })
                    .setLngLat([st.longitude, st.latitude])
                    .setPopup(pdaPop)
                    .addTo(map);
                window.jagePdaMarkers.push(pdaMarker);
            });
        }
    } catch (e) {
        console.warn('Gagal memuat data peta publik:', e);
    }

    (function hydrateSidebarRealtimeWeather() {
        const card = document.getElementById('sidebar-weather-card');
        if (!card) return;
        const villageId = card.dataset.weatherVillageId;
        const isLive = card.dataset.weatherIsLive === '1';
        if (!villageId || isLive) return;

        setTimeout(async () => {
            try {
                const res = await fetch(`/api/public/village-weather/${encodeURIComponent(villageId)}`, {
                    headers: { 'Accept': 'application/json' },
                });
                if (!res.ok) return;
                const data = await res.json();
                if (!data || !data.current) return;

                const cur = data.current;
                const badgeEl = document.getElementById('sidebar-weather-badge');
                if (badgeEl && data.is_live) {
                    const isOpenMeteo = data.provider === 'open_meteo';
                    badgeEl.className = isOpenMeteo
                        ? 'inline-flex items-center gap-1 text-[11px] font-extrabold px-2 py-0.5 rounded-full border bg-sky-50 text-sky-700 border-sky-200 shrink-0'
                        : 'inline-flex items-center gap-1 text-[11px] font-extrabold px-2 py-0.5 rounded-full border bg-emerald-50 text-emerald-700 border-emerald-200 shrink-0';
                    const dot = document.createElement('span');
                    dot.className = isOpenMeteo
                        ? 'w-1.5 h-1.5 rounded-full bg-sky-500'
                        : 'w-1.5 h-1.5 rounded-full bg-emerald-500';
                    const txt = document.createElement('span');
                    txt.textContent = isOpenMeteo ? 'Live Open-Meteo' : 'Live BMKG';
                    badgeEl.replaceChildren(dot, txt);
                }

                const condEl = document.getElementById('sidebar-weather-cond');
                if (condEl) {
                    condEl.textContent = cur.friendly_condition || cur.weather_condition || condEl.textContent;
                }

                const tempEl = document.getElementById('sidebar-weather-temp');
                if (tempEl && cur.temperature_c !== null && cur.temperature_c !== undefined) {
                    tempEl.textContent = `${Math.round(Number(cur.temperature_c))}°C`;
                }

                const metricsEl = document.getElementById('sidebar-weather-metrics');
                if (metricsEl) metricsEl.classList.remove('hidden');

                const rainEl = document.getElementById('sidebar-weather-rain');
                if (rainEl && cur.rainfall_mm !== null && cur.rainfall_mm !== undefined) {
                    rainEl.textContent = `${Number(cur.rainfall_mm).toFixed(1)} mm`;
                }

                const humWrapEl = document.getElementById('sidebar-weather-hum-wrap');
                const humEl = document.getElementById('sidebar-weather-hum');
                if (humWrapEl && humEl && cur.humidity_pct !== null && cur.humidity_pct !== undefined) {
                    humEl.textContent = `${Math.round(Number(cur.humidity_pct))}%`;
                    humWrapEl.classList.remove('hidden');
                }

                const timeEl = document.getElementById('sidebar-weather-time');
                if (timeEl) {
                    if (data.fetched_at_wib) {
                        timeEl.textContent = `Diperbarui ${data.fetched_at_wib}`;
                        timeEl.classList.remove('hidden');
                    } else if (cur.forecast_time_wib) {
                        timeEl.textContent = `Slot ${cur.forecast_time_wib}`;
                        timeEl.classList.remove('hidden');
                    }
                }

                const slotsWrap = document.getElementById('sidebar-weather-slots-wrap');
                const slotsEl = document.getElementById('sidebar-weather-slots');
                if (slotsWrap && slotsEl && Array.isArray(data.today_slots) && data.today_slots.length > 0) {
                    slotsEl.replaceChildren();
                    data.today_slots.forEach(slot => {
                        const isCur = Boolean(slot.is_current);
                        const box = document.createElement('div');
                        box.className = isCur
                            ? 'rounded-xl px-2 py-1.5 border text-center bg-sky-50/80 border-sky-200'
                            : 'rounded-xl px-2 py-1.5 border text-center bg-[#F8F9FB] border-[#E5E9F0]';

                        const tSpan = document.createElement('span');
                        tSpan.className = isCur
                            ? 'block text-[11px] font-extrabold text-sky-700'
                            : 'block text-[11px] font-extrabold text-[#162A45]';
                        tSpan.textContent = slot.time_wib || '-';

                        const cSpan = document.createElement('span');
                        cSpan.className = 'block text-[11px] font-semibold text-[#162A45]/85 truncate';
                        const condText = slot.friendly_condition || slot.weather_condition || '-';
                        cSpan.title = condText;
                        cSpan.textContent = condText;

                        const mSpan = document.createElement('span');
                        mSpan.className = 'block text-[11px] text-[#5A6B82] font-medium';
                        const sTemp = (slot.temperature_c !== null && slot.temperature_c !== undefined)
                            ? `${Math.round(Number(slot.temperature_c))}°`
                            : '-';
                        const sRain = Number(slot.rainfall_mm || 0).toFixed(1);
                        mSpan.textContent = `${sTemp} · ${sRain}mm`;

                        box.append(tSpan, cSpan, mSpan);
                        slotsEl.appendChild(box);
                    });
                    slotsWrap.classList.remove('hidden');
                }
            } catch (_) {
                // Abaikan bila offline; data arsip lokal tetap tampil
            }
        }, 120);
    })();
});
</script>
@endpush
