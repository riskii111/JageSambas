@extends('layouts.app')

@section('title', 'Peta Publik JageSambas — Kab. Sambas')

@push('head')
<link href="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.css" rel="stylesheet" />
<script src="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.js"></script>
<script src="{{ asset('js/sambas-map-guard.js') }}"></script>
<style>
    .maplibregl-popup-content {
        border-radius: 16px !important;
        padding: 14px 16px !important;
        box-shadow: 0 10px 25px -5px rgba(15, 42, 29, 0.15) !important;
        border: 1px solid #AEC3B0 !important;
        font-family: 'Plus Jakarta Sans', sans-serif !important;
    }
    /* Posisi kontrol zoom (+ / -) tepat sejajar di bawah tombol GPS Lokasi Saya (40px + jarak 8px) */
    .maplibregl-ctrl-top-right {
        top: 60px !important;
        right: 12px !important;
    }
    .maplibregl-ctrl-group {
        border-radius: 12px !important;
        border: 1px solid rgba(174, 195, 176, 0.6) !important;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1) !important;
    }
</style>
@endpush

@section('content')
<div class="space-y-4">

    <!-- TOP HEADER BAR: COMPACT, RAPAT & ELEGAN (JARAK DIRAPATKAN SESUAI INSTRUKSI KAK DEA) -->
    <header class="bg-white border border-[#AEC3B0]/40 rounded-3xl p-3 md:py-2.5 md:px-4 shadow-sm space-y-2">
        
        <!-- BARIS ATAS: JUDUL DI KIRI & PROFIL PENGGUNA DI POJOK KANAN ATAS -->
        <div class="flex items-center justify-between gap-2">
            <!-- Judul & Konteks Wilayah Ringkas -->
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-xl bg-[#E3EED4] text-[#0F2A1D] flex items-center justify-center font-extrabold shadow-inner shrink-0">
                    <svg class="w-4 h-4 text-[#0F2A1D]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                </div>
                <div>
                    <h1 class="text-sm md:text-base font-extrabold text-[#0F2A1D] tracking-tight leading-tight">Kewaspadaan Geospasial Sambas</h1>
                    <p class="text-[10px] md:text-[11px] text-[#6B9071] font-medium leading-none">Kabupaten Sambas · Kalbar · Peta Multi-Layer Terpadu</p>
                </div>
            </div>

            <!-- PROFIL PENGGUNA TEPAT DI SUDUT KANAN ATAS -->
            @auth
                @include('components.profile-badge')
            @else
                <div class="flex items-center gap-2">
                    <span class="px-2.5 py-1 rounded-xl bg-[#E1F2FA] border border-[#98D5EE]/70 text-[#04202E] text-[11px] font-extrabold flex items-center gap-1.5 shadow-xs">
                        <span class="w-2 h-2 rounded-full bg-[#1786B4] animate-pulse"></span>
                        <span>Mode Publik (Tamu)</span>
                    </span>
                    <a href="{{ route('login') }}" 
                       class="px-3 py-1 rounded-xl bg-[#0A3C55] hover:bg-[#04202E] border border-[#98D5EE]/35 text-xs font-bold shadow-xs transition-all text-[#E1F2FA]">
                        Masuk Warga
                    </a>
                </div>
            @endauth
        </div>

        <!-- BARIS BAWAH: PENCARIAN DESA KAB. SAMBAS & TOMBOL LAPOR BANJIR -->
        <div class="flex flex-wrap sm:flex-nowrap items-center gap-2.5 pt-2 border-t border-[#AEC3B0]/20">
            <!-- Pencarian Tunggal Desa Kab. Sambas (Lebar Penuh & Nyaman) -->
            <form method="GET" action="{{ route('public.map') }}" class="flex-1 min-w-[240px]">
                @include('components.village-search', [
                    'id' => 'public-map-village',
                    'name' => 'village_id',
                    'villages' => $villages,
                    'selected' => ($isManualVillageSelection ?? false) ? $selectedVillage?->id : null,
                    'allowEmpty' => true,
                    'isLarge' => true,
                    'autoSubmit' => true,
                    'theme' => auth()->check() && auth()->user()->isWarga() ? 'warga' : (auth()->check() && auth()->user()->isAdminBpbd() ? 'bpbd' : 'guest'),
                    'wrapperClass' => 'w-full',
                    'placeholder' => 'Cari desa atau kecamatan di Kabupaten Sambas (misal: Sepantai, Tebas, Pemangkat)...',
                ])
            </form>

            <!-- Tombol Lapor Banjir CTA Utama Desktop -->
            @auth
                @if(auth()->user()->isWarga())
                    <a href="{{ route('warga.lapor') }}"
                       class="px-4 py-2.5 rounded-2xl bg-[#0F2A1D] text-[#E3EED4] text-xs font-bold shadow-xs hover:bg-[#375534] hover:shadow-[0_0_12px_rgba(227,238,212,0.6)] transition-all duration-300 transform hover:scale-[1.02] hidden md:flex items-center gap-1.5 shrink-0">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                        </svg>
                        <span>+ Lapor Banjir</span>
                    </a>
                @endif
            @else
                <button type="button" 
                        onclick="bukaModalGuest()" 
                        class="px-4 py-2.5 rounded-2xl text-xs font-bold shadow-xs transition-all duration-300 transform hover:scale-[1.02] hidden md:flex items-center gap-1.5 shrink-0 cursor-pointer text-[#E1F2FA] bg-[#0F5E83] hover:bg-[#04202E] border border-[#98D5EE]/35">
                    <svg class="w-3.5 h-3.5 text-[#E1F2FA]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>+ Lapor Banjir</span>
                </button>
            @endauth
        </div>
    </header>


    <!-- GRID UTAMA: MAPS HERO + SIDE CARDS (MENUMPUK RAPI DI MOBILE, SIDE-BY-SIDE DI DESKTOP) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
        
        <!-- KOLOM KIRI (PETA UTAMA LEBAR / HERO MAP CARD - 8 KOLOM) -->
        <div class="lg:col-span-8 bg-white border border-[#AEC3B0]/40 rounded-3xl p-4 shadow-sm flex flex-col justify-start gap-3 relative overflow-visible">
            
            <!-- Header Mini di Atas Peta -->
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#375534] shrink-0"></span>
                    <h2 class="text-sm font-extrabold text-[#0F2A1D]">Peta Kerawanan Kab. Sambas</h2>
                </div>
                <div class="flex flex-wrap items-center gap-1.5">
                    <div class="inline-flex rounded-xl border border-[#AEC3B0]/60 bg-[#F8FAF9] p-0.5 text-[11px] font-bold">
                        <button type="button" data-basemap="osm" onclick="setBasemap('osm')"
                                class="basemap-btn px-2 py-0.5 rounded-lg bg-[#0F2A1D] text-white cursor-pointer transition-colors">
                            Default
                        </button>
                        <button type="button" data-basemap="satelit" onclick="setBasemap('satelit')"
                                class="basemap-btn px-2 py-0.5 rounded-lg text-[#0F2A1D] hover:bg-[#E3EED4] cursor-pointer transition-colors">
                            Satelit
                        </button>
                    </div>
                    <div class="relative inline-block">
                        <button type="button"
                                id="btn-public-analysis-menu"
                                data-jage-dropdown-trigger
                                aria-expanded="false"
                                onclick="jageToggleDropdown('public-analysis-menu', this)"
                                class="px-2.5 py-1 rounded-xl text-xs font-bold border border-[#AEC3B0]/70 bg-[#F8FAF9] text-[#0F2A1D] hover:bg-[#E3EED4] transition-colors cursor-pointer inline-flex items-center gap-1">
                            <span id="public-analysis-label">Layer Analisis</span>
                            <span>▾</span>
                        </button>
                        <div id="public-analysis-menu"
                             data-jage-dropdown-menu
                             class="hidden absolute right-0 mt-1.5 w-60 rounded-2xl bg-white border border-[#AEC3B0]/70 shadow-xl p-2.5 z-30 space-y-2">
                            <div class="space-y-1">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-[#6B9071] px-1">Overlay Tematik</p>
                                <div class="grid grid-cols-1 gap-1">
                                    <button type="button" data-thematic="raster" onclick="setThematicLayer('raster')"
                                            class="thematic-btn w-full text-left px-2.5 py-1.5 rounded-lg text-[11px] font-bold text-[#0F2A1D] hover:bg-[#E3EED4] cursor-pointer transition-colors">
                                        Raster ML
                                    </button>
                                    <button type="button" data-thematic="krb" onclick="setThematicLayer('krb')"
                                            class="thematic-btn w-full text-left px-2.5 py-1.5 rounded-lg text-[11px] font-bold text-[#0F2A1D] hover:bg-[#E3EED4] cursor-pointer transition-colors">
                                        KRB BPBD
                                    </button>
                                    <button type="button" data-thematic="history" onclick="setThematicLayer('history')"
                                            title="Riwayat Banjir 2017–Sekarang (Arsip BPBD 2017–2025 + Kejadian Terverifikasi JageSambas)"
                                            class="thematic-btn w-full text-left px-2.5 py-1.5 rounded-lg text-[11px] font-bold text-[#0F2A1D] hover:bg-[#E3EED4] cursor-pointer transition-colors">
                                        Riwayat Banjir
                                    </button>
                                </div>
                            </div>
                            <div class="border-t border-[#AEC3B0]/40 pt-2 space-y-1">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-[#6B9071] px-1">Layer Pendukung</p>
                                <div class="flex flex-wrap gap-1.5 pt-0.5">
                                    <button type="button" id="btn-toggle-river" onclick="toggleRiverLayer()"
                                            class="px-2.5 py-1 rounded-xl text-xs font-bold border border-[#AEC3B0]/50 bg-[#F8FAF9] text-[#0F2A1D] hover:bg-[#E3EED4] transition-colors cursor-pointer">
                                        Sungai
                                    </button>
                                    <button type="button" id="btn-toggle-das" onclick="toggleDasLayer()"
                                            class="px-2.5 py-1 rounded-xl text-xs font-bold border border-[#AEC3B0]/50 bg-[#F8FAF9] text-[#0F2A1D] hover:bg-[#E3EED4] transition-colors cursor-pointer">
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
                    <button type="button" id="btn-toggle-villages" onclick="toggleVillagePointsLayer()"
                            class="px-2.5 py-1 rounded-xl text-xs font-bold border border-[#0F2A1D]/30 bg-[#0F2A1D] text-white hover:bg-[#375534] transition-colors cursor-pointer">
                        Desa Banjir
                    </button>
                    <button type="button" id="btn-toggle-floods" onclick="toggleFloodMarkers()"
                            class="px-2.5 py-1 rounded-xl text-xs font-bold border border-purple-700/30 bg-purple-600 text-white hover:bg-purple-700 transition-colors cursor-pointer">
                        Banjir
                    </button>
                    <button type="button" id="btn-toggle-posko" onclick="togglePoskoMarkers()"
                            class="px-2.5 py-1 rounded-xl text-xs font-bold border border-sky-700/30 bg-sky-600 text-white hover:bg-sky-700 transition-colors cursor-pointer">
                        Posko
                    </button>
                    <button type="button" id="btn-route-nearest" onclick="routeToNearestPost()"
                            class="px-2.5 py-1 rounded-xl text-xs font-bold border border-sky-600/30 bg-sky-600 text-white hover:bg-sky-700 transition-colors cursor-pointer">
                        Rute Posko Terdekat
                    </button>
                </div>
            </div>

            <!-- Kontainer Peta Responsif & Lapang -->
            <div class="rounded-2xl overflow-hidden border border-[#AEC3B0]/30 relative shadow-inner flex-1 min-h-[420px] md:min-h-[560px]">
                <div id="public-map" class="w-full h-[420px] md:h-full min-h-[420px] md:min-h-[560px]"></div>

                <!-- Tombol Deteksi Lokasi Saya (GPS) 40px x 40px Tepat di Atas Kontrol Zoom (+ / -) -->
                <div class="absolute top-3 right-3 z-10 flex flex-col items-end pointer-events-auto">
                    <button type="button" 
                            onclick="geolocateMe()" 
                            id="btn-lokasi-saya"
                            class="w-10 h-10 bg-white hover:bg-[#E3EED4] text-[#0F2A1D] border border-[#AEC3B0]/60 rounded-xl shadow-md flex items-center justify-center transition-all duration-200 hover:scale-105 active:scale-95 cursor-pointer group outline-none"
                            title="Deteksi Lokasi Saya (GPS)">
                        <svg class="w-5 h-5 text-[#375534] group-hover:text-[#0F2A1D] transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-2.21 0-4 1.79-4 4s1.79 4 4 4 4-1.79 4-4-1.79-4-4-4zm8.94 3A8.994 8.994 0 0013 3.06V1h-2v2.06A8.994 8.994 0 003.06 11H1v2h2.06A8.994 8.994 0 0011 20.94V23h2v-2.06A8.994 8.994 0 0020.94 13H23v-2h-2.06zM12 19c-3.87 0-7-3.13-7-7s3.13-7 7-7 7 3.13 7 7-3.13 7-7 7z"/>
                        </svg>
                    </button>
                </div>

                <!-- Banner Non-Blocking Status Auto-GPS (Pojok Kiri Atas saat Rute Tidak Aktif) -->
                <div id="gps-auto-banner" class="hidden absolute top-3 left-3 max-w-sm bg-white/95 backdrop-blur-md border border-[#AEC3B0]/70 rounded-2xl px-3 py-2 shadow-md z-10 text-[11px] text-[#0F2A1D] flex items-center gap-2">
                    <span id="gps-auto-banner-text" class="flex-1 leading-snug font-semibold"></span>
                    <button type="button" id="gps-auto-zoom-btn" class="hidden px-2 py-1 rounded-lg bg-[#0F2A1D] text-[#E3EED4] text-[10px] font-bold shrink-0 cursor-pointer">
                        Zoom ke GPS Saya
                    </button>
                    <button type="button" onclick="document.getElementById('gps-auto-banner')?.classList.add('hidden')" class="text-slate-400 hover:text-slate-700 font-bold cursor-pointer">✕</button>
                </div>

                <!-- Floating Panel Info Rute Evakuasi (Muncul saat Rute Aktif) -->
                <div id="evac-route-panel" class="hidden absolute top-3 left-3 max-w-xs bg-white/95 backdrop-blur-md border border-sky-300 rounded-2xl p-3 shadow-lg z-10 text-xs space-y-1.5">
                    <div class="flex items-start justify-between gap-2">
                        <span class="text-[10px] font-extrabold uppercase tracking-wider text-sky-700">Rute Evakuasi Jalan Nyata</span>
                        <button type="button" onclick="clearEvacRoute()" class="text-slate-400 hover:text-slate-700 font-bold cursor-pointer">✕</button>
                    </div>
                    <p id="evac-route-target" class="font-extrabold text-[#0F2A1D] leading-snug"></p>
                    <p id="evac-route-origin" class="hidden text-[10.5px] font-semibold text-slate-600"></p>
                    <p id="evac-route-meta" class="font-semibold text-sky-700"></p>
                    <div class="flex flex-wrap items-center gap-1.5 pt-1 border-t border-sky-100">
                        <button type="button" id="btn-sim-evac" onclick="toggleEvacSimulation()"
                                class="px-2.5 py-1 rounded-lg bg-[#0F2A1D] hover:bg-[#375534] text-white text-[11px] font-bold transition-colors cursor-pointer">
                            ▶ Simulasi Gerak
                        </button>
                        <button type="button" id="btn-live-gps" onclick="toggleLiveGpsTracking()"
                                class="px-2.5 py-1 rounded-lg bg-sky-100 hover:bg-sky-200 text-sky-800 text-[11px] font-bold transition-colors cursor-pointer">
                            📡 Lacak GPS
                        </button>
                        <a id="evac-gmaps-link"
                           href="https://www.google.com/maps/dir/?api=1&destination=1.363290,109.325049&travelmode=driving&dir_action=navigate"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold transition-colors">
                            🗺️ Rute Google Maps ↗
                        </a>
                        <a id="evac-streetview-link"
                           href="https://www.google.com/maps/search/?api=1&query=1.363290,109.325049"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="px-2.5 py-1 rounded-lg bg-[#0F766E] hover:bg-[#0D9488] text-white text-[11px] font-bold transition-colors">
                            📍 Google Maps &amp; 360° ↗
                        </a>
                    </div>
                </div>
            </div>

            <!-- Legenda & Info Model di Bawah Peta (Bebas Halangan Popup) -->
            <div id="map-legend" class="bg-[#F8FAF9] border border-[#AEC3B0]/40 rounded-2xl p-2.5 space-y-1 text-xs font-semibold text-[#0F2A1D]">
                <div class="flex flex-wrap items-center gap-3">
                    <span class="flex items-center gap-1.5" title="Penanda desa yang pernah terdampak banjir (Rekap BPBD 2017–2025)">
                        Pin Desa Banjir (<span id="legend-village-count">124</span>):
                        <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-red-600 border border-white ring-1 ring-red-700/40 inline-block"></span>&ge;5th</span>
                        <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-orange-600 border border-white ring-1 ring-orange-700/40 inline-block"></span>3–4th</span>
                        <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-yellow-500 border border-white ring-1 ring-yellow-700/40 inline-block"></span>1–2th</span>
                    </span>
                    <span class="flex items-center gap-1.5">
                        <span class="w-3 h-3 rounded-full bg-purple-600 ring-2 ring-purple-300 shadow-sm animate-pulse"></span> Banjir Terverifikasi (<span id="legend-flood-count">0</span>)
                    </span>
                    <span class="flex items-center gap-1.5">
                        <span class="w-3 h-3 rounded-full bg-sky-600 shadow-sm"></span> Posko (<span id="legend-posko-count">0</span>)
                    </span>
                    @if(!empty($bwskHydrology['enabled']) && !empty($bwskHydrology['stations']))
                        <span class="flex items-center gap-1.5">
                            <span class="w-3 h-3 rounded-full bg-teal-600 border border-white shadow-sm"></span> Pos Duga Air ({{ count($bwskHydrology['stations']) }})
                        </span>
                    @endif
                    <span id="legend-scale-items" class="flex flex-wrap items-center gap-2.5">
                        <span class="text-[#6B9071]">Layer kerawanan nonaktif</span>
                    </span>
                </div>
                <p id="legend-note" class="text-[10px] font-normal text-[#6B9071] leading-tight">
                    Aktifkan Raster ML, KRB BPBD, atau Riwayat Banjir lewat menu Layer Analisis ▾. Klik titik atau wilayah desa untuk detail.
                </p>
                <p class="text-[10px] font-medium text-[#6B9071] border-t border-[#AEC3B0]/30 pt-1">
                    @if(!empty($publishedModel))
                        Model ML Aktif: {{ $publishedModel->version }} (AUC {{ $publishedModel->metrics_json['auc_roc'] ?? '0.814' }})
                    @else
                        Model ML Aktif: RF-v2.0-FABDEM120m
                    @endif
                    &middot; Batas Desa: BIG Skala 1:10.000 (Edisi 2026)
                </p>
            </div>
        </div>

        <!-- KOLOM KANAN: PANEL KARTU INFORMASI DESA (MENUMPUK RAPI DI MOBILE, 4 KOLOM DI DESKTOP) -->
        <aside class="lg:col-span-4 space-y-3.5">
            @if($selectedVillage)
                <!-- Kartu 1: Profil Desa Terpilih -->
                <div class="bg-white border border-[#AEC3B0]/40 rounded-3xl p-4 shadow-sm relative overflow-hidden">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="flex flex-wrap items-center gap-1.5 mb-1.5">
                                <span class="text-[10px] font-bold uppercase tracking-wider {{ ($isFromGps ?? false) ? 'text-sky-800 bg-sky-100' : 'text-[#6B9071] bg-[#E3EED4]' }} px-2.5 py-1 rounded-lg inline-block">
                                    @if($isFromGps ?? false)
                                        📍 Lokasi Anda Saat Ini
                                    @elseif($isManualVillageSelection ?? false)
                                        Wilayah Terpilih
                                    @else
                                        Ringkasan Wilayah · Kab. Sambas
                                    @endif
                                </span>
                                <a href="{{ route('public.map', ['reset' => 1]) }}"
                                   class="text-[10px] font-bold text-[#375534] hover:text-[#0F2A1D] hover:underline px-1.5 py-0.5 rounded-md bg-[#F8FAF9] border border-[#AEC3B0]/40">
                                    ↺ Ringkasan Kab. Sambas
                                </a>
                            </div>
                            <h2 class="text-xl font-extrabold text-[#0F2A1D]">Desa {{ $selectedVillage->name }}</h2>
                            <p class="text-xs text-[#6B9071] mt-0.5">Kec. {{ $selectedVillage->district?->name }}, Kabupaten Sambas</p>
                            @if($isFromGps ?? false)
                                <p class="text-[10.5px] text-[#6B9071] mt-1">Batas resmi: BIG Skala 1:10.000 (Edisi 2026 · Perbup Definitif)</p>
                                @if(!empty($nearbyBorderVillages))
                                    <div class="mt-2 pt-2 border-t border-[#AEC3B0]/30">
                                        <p class="text-[10.5px] font-semibold text-[#375534] mb-1">Dekat perbatasan desa (≤ 200 m):</p>
                                        <div class="flex flex-wrap gap-1">
                                            @foreach($nearbyBorderVillages as $nb)
                                                <a href="{{ route('public.map', ['village_id' => $nb['id']]) }}"
                                                   class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-sky-50 hover:bg-sky-100 text-sky-800 border border-sky-200 text-[10.5px] font-bold transition-colors">
                                                    Desa {{ $nb['name'] }} (~{{ $nb['distance_m'] }} m) ↗
                                                </a>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            @endif
                        </div>
                        <div class="w-9 h-9 rounded-xl bg-[#F8FAF9] border border-[#AEC3B0]/40 flex items-center justify-center text-[#0F2A1D] shadow-xs shrink-0">
                            🏛️
                        </div>
                    </div>
                </div>

                <!-- Kartu 2: Kerawanan Spasial Machine Learning (Clean Card Style) -->
                <div class="bg-white border border-[#AEC3B0]/40 rounded-3xl p-4 shadow-sm space-y-2 hover:border-[#6B9071] transition-colors">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-[#6B9071]">1. Kerawanan Spasial (ML)</span>
                        @php
                            $level = strtolower($selectedVillage->susceptibility_level);
                            $badgeColor = match($level) {
                                'tinggi' => 'bg-red-100 text-red-800 border-red-200',
                                'sedang' => 'bg-amber-100 text-amber-800 border-amber-200',
                                default => 'bg-[#E3EED4] text-[#0F2A1D] border-[#AEC3B0]'
                            };
                        @endphp
                        <span class="px-3 py-1 rounded-full text-xs font-extrabold border {{ $badgeColor }} uppercase">
                            {{ $selectedVillage->susceptibility_level }}
                        </span>
                    </div>
                    <p class="text-xs text-[#0F2A1D]/80 leading-relaxed">
                        Kerawanan <strong>relatif</strong> antar wilayah Sambas (~120m/piksel) berbasis elevasi bare-earth FABDEM 30m, curah hujan BPBD, tutupan lahan, kemiringan lereng, &amp; jarak sungai.
                    </p>
                    <div class="grid grid-cols-2 gap-1.5 text-[11px] bg-[#F8FAF9] border border-[#AEC3B0]/30 rounded-2xl p-2.5">
                        <div>
                            <span class="text-[#6B9071] block text-[10px]">Skor ML · Zona Merah</span>
                            <span class="font-extrabold text-[#0F2A1D]">
                                {{ $selectedVillage->susceptibility_score !== null ? number_format((float) $selectedVillage->susceptibility_score, 3) : '-' }}
                                ({{ $selectedVillage->high_risk_area_pct !== null ? number_format((float) $selectedVillage->high_risk_area_pct, 1) . '%' : '-' }})
                            </span>
                        </div>
                        <div>
                            <span class="text-[#6B9071] block text-[10px]">Elevasi · Jarak Sungai</span>
                            <span class="font-extrabold text-[#0F2A1D]">
                                {{ $selectedVillage->elevasi_m !== null ? number_format((float) $selectedVillage->elevasi_m, 1) . ' m' : '-' }}
                                · {{ $selectedVillage->jarak_sungai_m !== null ? number_format((float) $selectedVillage->jarak_sungai_m, 0) . ' m' : '-' }}
                            </span>
                        </div>
                    </div>

                    @php
                        $vh = $selectedFloodHistory ?? $selectedVillage->combinedFloodHistory();
                        $histCount = (int) ($vh['count'] ?? 0);
                        $histYears = is_array($vh['years'] ?? null) ? $vh['years'] : [];
                        $histLatest = $vh['latest_year'] ?? null;
                        $histSource = (string) ($vh['source_label'] ?? 'Arsip BPBD 2017–2025');
                        $histEndYearCard = (int) ($historyEndYear ?? ($vh['end_year'] ?? max(2025, (int) now()->year)));
                        $histTypes = $selectedVillage->bpbd_flood_types;
                        $histCatSuffix = $histCount >= 5
                            ? 'Langganan Banjir'
                            : ($histCount >= 3 ? 'Sering Banjir' : ($histCount >= 1 ? 'Pernah Banjir' : ''));
                        $histBadge = $histCount >= 5
                            ? 'bg-red-100 text-red-800 border-red-200'
                            : ($histCount >= 3 ? 'bg-amber-100 text-amber-800 border-amber-200' : 'bg-sky-50 text-sky-800 border-sky-200');
                    @endphp
                    <div class="pt-2.5 mt-1 border-t border-[#AEC3B0]/30 space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-bold text-[#375534]">Riwayat Banjir (2017–Sekarang)</span>
                            @if($histCount > 0)
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold border {{ $histBadge }}">
                                    {{ $histCount }} Tahun Terdampak · {{ $histCatSuffix }}
                                </span>
                            @else
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border bg-slate-100 text-slate-600 border-slate-200">
                                    Belum tercatat
                                </span>
                            @endif
                        </div>

                        @if($histCount > 0)
                            <p class="text-[11px] text-[#0F2A1D]/80">
                                <span class="font-semibold">{{ $histTypes ?: 'Banjir' }}</span> pada tahun:
                                <span class="font-bold text-[#0F2A1D]">{{ implode(', ', $histYears) }}</span>
                                @if($histLatest)
                                    <span class="text-[#6B9071]"> · Terakhir {{ $histLatest }}</span>
                                @endif
                            </p>
                            <p class="text-[10px] text-[#6B9071]">Sumber: {{ $histSource }}</p>
                            @if($level === 'rendah')
                                <div class="bg-amber-50 border border-amber-200 text-amber-900 rounded-xl p-2 text-[11px] leading-snug">
                                    <strong>Catatan Wilayah Hulu/Perbukitan:</strong> Meski skor topografi rata-rata desa Rendah, rekap riwayat mencatat {{ strtolower($histTypes ?: 'banjir') }} pada {{ implode(', ', $histYears) }}. Tetap waspada limpasan/banjir kiriman saat hujan lebat.
                                </div>
                            @endif
                        @else
                            <p class="text-[11px] text-[#6B9071] leading-snug">
                                Belum tercatat pada Arsip BPBD 2017–2025 maupun kejadian terverifikasi JageSambas (tetap pantau kerawanan fisik &amp; cuaca harian).
                            </p>
                        @endif
                    </div>
                </div>

                <!-- Kartu 3: Kondisi Cuaca BMKG, Stamet Singkawang & Pasut BIG -->
                <div class="bg-[#F8FAF9] border border-[#AEC3B0]/50 rounded-3xl p-4 shadow-sm space-y-2.5">
                    @php
                        $lw = $selectedVillage->latestWeather;
                        $isWeatherStale = ! empty($weatherMeta['is_stale']);
                        $forecastWib = $weatherMeta['forecast_time_wib'] ?? null;
                        $fetchedWib = $weatherMeta['fetched_at_wib'] ?? null;
                        $nowcastStatus = $kalbarNowcast['status'] ?? 'kondusif';
                    @endphp
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-bold text-[#375534] flex items-center gap-1.5">
                            <span>🌦️</span> 2. Kondisi Harian (BMKG &amp; BIG)
                        </span>
                        <span class="text-[10px] font-semibold px-2 py-0.5 rounded-md border {{ $isWeatherStale ? 'bg-amber-50 text-amber-800 border-amber-300' : 'bg-white text-[#6B9071] border-[#AEC3B0]/30' }}">
                            {{ $isWeatherStale ? 'Perlu Sinkronisasi' : 'Prakiraan 3-Jam' }}
                        </span>
                    </div>
                    <div class="bg-white rounded-2xl p-3 border border-[#AEC3B0]/30 space-y-1.5">
                        <p class="text-xs text-[#0F2A1D] font-bold">
                            Cuaca BMKG:
                            <span class="text-[#375534] font-extrabold">
                                @if($lw)
                                    {{ $lw->weather_condition }} ({{ number_format((float) $lw->rainfall_mm, 1) }} mm)
                                @else
                                    Data cuaca belum tersedia
                                @endif
                            </span>
                        </p>
                        @if($forecastWib || $fetchedWib)
                            <p class="text-[10px] text-[#6B9071]">
                                @if($forecastWib) Slot: <strong>{{ $forecastWib }}</strong> @endif
                                @if($fetchedWib) · Update: {{ $fetchedWib }} @endif
                            </p>
                        @endif
                        @if($selectedVillage->is_coastal && !empty($coastalTide))
                            @php
                                $tideBadgeCls = match($coastalTide['status_code'] ?? 'normal') {
                                    'tinggi' => 'bg-red-100 text-red-800 border-red-300',
                                    'menengah' => 'bg-sky-100 text-sky-800 border-sky-300',
                                    default => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                                };
                                $tideMinH = max(0.0, (float) ($coastalTide['datum']['lat_m'] ?? 0.4) - 0.1);
                                $tideMaxH = max($tideMinH + 0.5, (float) ($coastalTide['datum']['hat_m'] ?? 2.5));
                            @endphp
                            <div class="pt-1.5 mt-1 border-t border-[#AEC3B0]/25 space-y-1.5">
                                <div class="flex items-center justify-between gap-2 text-[10px]">
                                    <span class="font-bold text-[#0F2A1D]">Pasang Surut Ina-Tide BIG ({{ $coastalTide['station_code'] }}):</span>
                                    <span class="px-2 py-0.5 rounded-full font-extrabold border {{ $tideBadgeCls }}">
                                        {{ $coastalTide['status_label'] }}
                                    </span>
                                </div>
                                <p class="text-[11px] text-[#0F2A1D]">
                                    Tinggi saat ini:
                                    <strong class="text-[#0A3C55]">{{ number_format((float) $coastalTide['current_height_m'], 2, ',', '.') }} m</strong>
                                    <span class="text-[#6B9071]">(tren {{ $coastalTide['current_trend'] }} · {{ $coastalTide['current_time_wib'] }})</span>
                                </p>
                                <p class="text-[10px] text-[#6B9071] leading-snug">
                                    Puncak pasang: <strong class="text-[#0F2A1D]">{{ number_format((float) ($coastalTide['peak_high']['height_m'] ?? 0), 2, ',', '.') }} m</strong> ({{ $coastalTide['peak_high']['time_wib'] ?? '-' }})
                                    · Surut: <strong class="text-[#0F2A1D]">{{ number_format((float) ($coastalTide['peak_low']['height_m'] ?? 0), 2, ',', '.') }} m</strong> ({{ $coastalTide['peak_low']['time_wib'] ?? '-' }})
                                </p>
                                <p class="text-[10px] text-[#6B9071]">
                                    Datum: MSL {{ number_format((float) ($coastalTide['datum']['msl_m'] ?? 1.42), 2, ',', '.') }} m · HAT {{ number_format((float) ($coastalTide['datum']['hat_m'] ?? 2.44), 2, ',', '.') }} m · F = {{ number_format((float) ($coastalTide['classification']['formzahl'] ?? 0.72), 2, ',', '.') }}
                                </p>
                                <div class="flex flex-wrap items-center justify-between gap-2 text-[10px]">
                                    <button type="button"
                                            onclick="document.getElementById('big-tide-24h-box')?.classList.toggle('hidden')"
                                            class="font-bold text-[#375534] hover:underline cursor-pointer">
                                        📊 Kurva Pasut 24 Jam (BIG)
                                    </button>
                                    <a href="{{ $coastalTide['source_url'] ?? 'https://srgi.big.go.id/tides' }}"
                                       target="_blank"
                                       rel="noopener noreferrer"
                                       class="font-bold text-sky-700 hover:underline">
                                        Ina-Tide BIG ↗
                                    </a>
                                </div>
                                <div id="big-tide-24h-box" class="hidden pt-1.5 space-y-1">
                                    <div class="bg-[#F8FAF9] border border-[#AEC3B0]/40 rounded-xl p-2">
                                        <div class="h-16 flex items-end gap-[2px]">
                                            @foreach(($coastalTide['hourly_24h'] ?? []) as $slot)
                                                @php
                                                    $hVal = (float) ($slot['height_m'] ?? 0);
                                                    $pct = max(12, min(100, (int) round((($hVal - $tideMinH) / ($tideMaxH - $tideMinH)) * 100)));
                                                    $barCls = ! empty($slot['is_current'])
                                                        ? 'bg-[#0F2A1D]'
                                                        : (! empty($slot['is_peak']) ? 'bg-amber-500' : 'bg-sky-500/80');
                                                @endphp
                                                <div title="{{ $slot['hour_label'] }} WIB: {{ number_format($hVal, 2, ',', '.') }} m"
                                                     class="flex-1 rounded-t-xs {{ $barCls }}"
                                                     style="height: {{ $pct }}%"></div>
                                            @endforeach
                                        </div>
                                        <div class="flex justify-between text-[9px] text-[#6B9071] font-semibold mt-1">
                                            <span>00:00</span>
                                            <span>06:00</span>
                                            <span>12:00</span>
                                            <span>18:00</span>
                                            <span>23:00 WIB</span>
                                        </div>
                                    </div>
                                    <p class="text-[9px] text-[#6B9071]">Prediksi Harmonik Ina-Tide BIG 2024 (Stasiun {{ $coastalTide['station_code'] }} {{ $coastalTide['station_name'] }}). Batang gelap = jam saat ini, oranye = puncak hari ini.</p>
                                </div>
                            </div>
                        @elseif($selectedVillage->is_coastal)
                            <p class="text-[11px] text-[#6B9071]">
                                Pasang Surut: Wilayah Pesisir / Zona III Rob (pantau BIG Pemangkat)
                            </p>
                        @else
                            <p class="text-[11px] text-[#6B9071]">
                                Pasang Surut: Wilayah Pedalaman (Tidak Terdampak Pasut Laut Langsung)
                            </p>
                            @if(!empty($coastalTide))
                                <p class="text-[10px] text-[#829FB6]">
                                    Ref. Muara Pemangkat (BIG {{ $coastalTide['station_code'] }}): {{ number_format((float) $coastalTide['current_height_m'], 2, ',', '.') }} m · {{ $coastalTide['status_label'] }}
                                </p>
                            @endif
                        @endif

                        <div class="pt-1.5 mt-1 border-t border-[#AEC3B0]/25 space-y-1.5">
                            <div class="flex items-center justify-between gap-2 text-[10px]">
                                <span class="font-bold text-[#0F2A1D]">Peringatan Dini Kalbar (Stamet Singkawang):</span>
                                <span class="px-2 py-0.5 rounded-full font-extrabold border {{ $nowcastStatus === 'peringatan' ? 'bg-red-100 text-red-800 border-red-300' : 'bg-emerald-50 text-emerald-800 border-emerald-200' }}">
                                    {{ $nowcastStatus === 'peringatan' ? 'Peringatan Dini' : ($nowcastStatus === 'offline' ? 'Rujuk BMKG' : 'Kondusif') }}
                                </span>
                            </div>
                            <div class="flex flex-wrap items-center justify-between gap-2 text-[10px]">
                                <a href="https://stamet-singkawang.bmkg.go.id/#prakiraan-cuaca"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="font-bold text-sky-700 hover:underline">
                                    Cek Stamet Singkawang ↗
                                </a>
                                <button type="button"
                                        onclick="document.getElementById('himawari-sat-box')?.classList.toggle('hidden')"
                                        class="font-bold text-[#375534] hover:underline cursor-pointer">
                                    🛰️ Citra Satelit Himawari-9
                                </button>
                            </div>
                            <div id="himawari-sat-box" class="hidden pt-1 space-y-1">
                                <img src="https://inderaja.bmkg.go.id/IMAGE/HIMA/H08_EH_Kalbar.png"
                                     alt="Citra Satelit Awan Himawari-9 Kalimantan Barat (BMKG)"
                                     loading="lazy"
                                     class="w-full rounded-xl border border-[#AEC3B0]/40 bg-slate-900">
                                <p class="text-[9px] text-[#6B9071]">Citra Satelit Himawari-9 Kalbar (inderaja.bmkg.go.id).</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Kartu 4: Laporan Aktual Terverifikasi -->
                <div class="bg-white border border-[#AEC3B0]/40 rounded-3xl p-4 shadow-sm flex items-center justify-between">
                    <div>
                        <span class="text-xs font-bold text-[#6B9071]">3. Laporan Warga Aktif</span>
                        <p class="text-xl font-extrabold text-red-600 mt-0.5">{{ $verifiedReportsCount }} Laporan</p>
                        <p class="text-[10px] text-[#6B9071]">Diverifikasi oleh perangkat desa setempat</p>
                    </div>
                    <div class="w-10 h-10 rounded-2xl bg-red-50 text-red-600 flex items-center justify-center font-bold text-lg border border-red-100 shadow-xs">
                        ⚠️
                    </div>
                </div>

                <!-- Kartu 5: Status Resmi BPBD Sambas & Posko Evakuasi -->
                <div class="bg-[#0F2A1D] text-[#E3EED4] rounded-3xl p-4 shadow-md space-y-2.5">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] uppercase font-bold tracking-wider text-[#AEC3B0]">Status Resmi BPBD</span>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-[#375534] text-white border border-[#AEC3B0]/30 uppercase">
                            {{ $selectedVillage->official_alert_status ?? 'NORMAL' }}
                        </span>
                    </div>
                    <div class="pt-2 border-t border-[#AEC3B0]/20">
                        <p class="text-[11px] text-[#AEC3B0] font-semibold">Posko Evakuasi Desa:</p>
                        @forelse($activePosts as $post)
                            <div class="mt-1.5 space-y-1">
                                <p class="text-xs font-bold text-white flex items-center gap-1.5">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 shrink-0"></span>
                                    <span>{{ $post->name }} ({{ $post->occupancy }}/{{ $post->capacity }} Jiwa)</span>
                                </p>
                                <div class="flex flex-wrap items-center gap-1.5 pl-3">
                                    <button type="button"
                                            onclick="drawEvacRouteTo({{ (float) $post->longitude }}, {{ (float) $post->latitude }}, '{{ addslashes($post->name) }}')"
                                            class="px-2 py-0.5 rounded-lg bg-[#375534] hover:bg-[#6B9071] text-[#E3EED4] text-[10px] font-bold transition-colors cursor-pointer">
                                        🧭 Arahkan
                                    </button>
                                    <a href="https://www.google.com/maps/dir/?api=1&destination={{ number_format((float) $post->latitude, 6, '.', '') }},{{ number_format((float) $post->longitude, 6, '.', '') }}&travelmode=driving&dir_action=navigate"
                                       target="_blank"
                                       rel="noopener noreferrer"
                                       class="px-2 py-0.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[10px] font-bold transition-colors">
                                        🗺️ Rute Maps ↗
                                    </a>
                                    <a href="https://www.google.com/maps/search/?api=1&query={{ number_format((float) $post->latitude, 6, '.', '') }},{{ number_format((float) $post->longitude, 6, '.', '') }}"
                                       target="_blank"
                                       rel="noopener noreferrer"
                                       class="px-2 py-0.5 rounded-lg bg-white/10 hover:bg-white/20 text-[#E3EED4] text-[10px] font-bold transition-colors">
                                        📍 Maps &amp; 360° ↗
                                    </a>
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-[#AEC3B0]/80 mt-0.5">Belum ada posko aktif terdaftar di desa ini.</p>
                        @endforelse
                    </div>
                    <div class="pt-2 border-t border-[#AEC3B0]/20 text-[11px] text-[#AEC3B0] space-y-0.5">
                        <p class="font-bold text-white">Pusdalops BPBD Kab. Sambas</p>
                        <p>WA/Telp: <span class="font-mono text-[#E3EED4]">0821-4930-0028</span> · VHF <span class="font-mono text-[#E3EED4]">145,100 MHz</span></p>
                    </div>
                </div>

                @if(!empty($systemAlert) || !empty($evacuationGuidance))
                    <!-- Kartu 6: Peringatan Dini Renkon, Banjir Kiriman DAS & Aksi AMPD -->
                    <div class="bg-white border border-[#AEC3B0]/40 rounded-3xl p-4 shadow-sm space-y-2.5">
                        @if(!empty($systemAlert))
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-bold text-[#375534]">4. Indikator Kewaspadaan &amp; DAS</span>
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase border {{ ($systemAlert['is_banjir_kiriman'] ?? false) || in_array($systemAlert['code'], ['waspada','siaga','awas','kejadian_terlaporkan']) ? 'bg-amber-100 text-amber-800 border-amber-300' : 'bg-[#E3EED4] text-[#0F2A1D] border-[#AEC3B0]' }}">
                                    {{ $systemAlert['label'] }}
                                </span>
                            </div>
                            <p class="text-xs text-[#0F2A1D]/80 leading-relaxed">{{ $systemAlert['reason'] }}</p>
                        @endif

                        @if(!empty($evacuationGuidance))
                            <div class="bg-[#F8FAF9] border border-[#AEC3B0]/40 rounded-2xl p-3 space-y-1.5">
                                <p class="text-[11px] font-extrabold text-[#0F2A1D]">
                                    Moda Evakuasi ({{ $evacuationGuidance['zone_label'] }}):
                                </p>
                                <p class="text-xs text-[#375534] font-semibold">{{ $evacuationGuidance['evacuation_mode'] }}</p>
                                <ul class="text-[11px] text-[#0F2A1D]/80 list-disc pl-4 space-y-0.5">
                                    @foreach($evacuationGuidance['ampd_actions'] as $act)
                                        <li>{{ $act }}</li>
                                    @endforeach
                                </ul>
                                <p class="text-[10px] text-[#6B9071] pt-1 border-t border-[#AEC3B0]/30">
                                    <strong>Ambang Lokal Para-Para:</strong> {{ $evacuationGuidance['para_para_rule'] }}
                                </p>
                            </div>
                        @endif

                        @if($selectedVillage->krb_bahaya_kelas)
                            <div class="flex items-center justify-between text-[11px] pt-1 border-t border-[#AEC3B0]/30 text-[#0F2A1D]/80">
                                <span>KRB BPBD 2024–2028:</span>
                                <span class="font-bold uppercase">
                                    Bahaya {{ $selectedVillage->krb_bahaya_kelas }} · Kapasitas {{ $selectedVillage->krb_kapasitas_kelas ?? '-' }} · Risiko {{ $selectedVillage->krb_risiko_kelas ?? '-' }}
                                </span>
                            </div>
                        @endif
                    </div>
                @endif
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
                    $nowcastStatus = $kalbarNowcast['status'] ?? 'kondusif';
                @endphp

                <!-- Kartu 1 (Overview Kabupaten): Ringkasan Umum Kabupaten Sambas -->
                <div class="bg-white border border-[#AEC3B0]/40 rounded-3xl p-4 shadow-sm space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-[#6B9071] bg-[#E3EED4] px-2.5 py-1 rounded-lg inline-block mb-1.5">
                                Ringkasan Wilayah · Kab. Sambas
                            </span>
                            <h2 class="text-xl font-extrabold text-[#0F2A1D]">Kabupaten Sambas</h2>
                            <p class="text-xs text-[#6B9071] mt-0.5">{{ $kabSummary['districts_count'] }} Kecamatan · {{ $kabSummary['villages_count'] }} Desa</p>
                        </div>
                        <div class="w-9 h-9 rounded-xl bg-[#F8FAF9] border border-[#AEC3B0]/40 flex items-center justify-center text-[#0F2A1D] shadow-xs shrink-0">
                            🏛️
                        </div>
                    </div>

                    <p class="text-xs text-[#0F2A1D]/80 leading-relaxed">
                        Pilih desa di kotak pencarian atas, klik wilayah desa langsung di peta, atau aktifkan GPS untuk melihat kerawanan &amp; rute posko terdekat Anda.
                    </p>

                    <button type="button"
                            onclick="geolocateMe()"
                            class="w-full py-2 px-3 rounded-2xl bg-[#0F2A1D] hover:bg-[#375534] text-[#E3EED4] text-xs font-bold transition-colors cursor-pointer flex items-center justify-center gap-1.5 shadow-xs">
                        <span>📍 Deteksi Lokasi Saya (GPS)</span>
                    </button>

                    <div class="grid grid-cols-2 gap-2 text-[11px] bg-[#F8FAF9] border border-[#AEC3B0]/30 rounded-2xl p-2.5">
                        <div>
                            <span class="text-[#6B9071] block text-[10px]">Desa Pernah Banjir (2017–Sekarang)</span>
                            <span class="font-extrabold text-[#0F2A1D]">{{ $kabSummary['flooded_villages_count'] }} Desa</span>
                        </div>
                        <div>
                            <span class="text-[#6B9071] block text-[10px]">Kerawanan ML Tinggi</span>
                            <span class="font-extrabold text-red-700">{{ $kabSummary['high_risk_villages_count'] }} Desa</span>
                        </div>
                    </div>
                </div>

                <!-- Kartu 2 (Overview Kabupaten): Kondisi Umum & Peringatan Dini Kalbar -->
                <div class="bg-[#F8FAF9] border border-[#AEC3B0]/40 rounded-3xl p-4 shadow-sm space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-bold text-[#375534] flex items-center gap-1.5">
                            <span>🌦️</span> Kondisi Umum &amp; Peringatan Dini (BMKG &amp; BIG)
                        </span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold border {{ $nowcastStatus === 'peringatan' ? 'bg-red-100 text-red-800 border-red-300' : 'bg-emerald-50 text-emerald-800 border-emerald-200' }}">
                            {{ $nowcastStatus === 'peringatan' ? 'Peringatan Dini' : ($nowcastStatus === 'offline' ? 'Rujuk BMKG' : 'Kondusif') }}
                        </span>
                    </div>

                    <div class="bg-white rounded-2xl p-3 border border-[#AEC3B0]/30 space-y-1.5">
                        <p class="text-xs text-[#0F2A1D] font-bold">
                            Cuaca BMKG Kab. Sambas:
                            <span class="text-[#375534] font-extrabold">
                                @if(!empty($genWeather))
                                    {{ $genWeather['weather_condition'] ?? 'Berawan' }} ({{ number_format((float) ($genWeather['rainfall_mm'] ?? 0), 1) }} mm)
                                @else
                                    Pemantauan regional aktif
                                @endif
                            </span>
                        </p>
                        @if(!empty($genWeather['forecast_time_wib']))
                            <p class="text-[10px] text-[#6B9071]">
                                Slot: <strong>{{ $genWeather['forecast_time_wib'] }}</strong>
                                @if(!empty($genWeather['fetched_at_wib'])) · Update: {{ $genWeather['fetched_at_wib'] }} @endif
                            </p>
                        @endif
                        @if(!empty($coastalTide))
                            <p class="text-[10px] text-[#6B9071]">
                                Pasang Surut Muara Pemangkat (BIG {{ $coastalTide['station_code'] }}):
                                <strong class="text-[#0A3C55]">{{ number_format((float) $coastalTide['current_height_m'], 2, ',', '.') }} m</strong>
                                · {{ $coastalTide['status_label'] }}
                            </p>
                        @endif

                        <div class="pt-1.5 mt-1 border-t border-[#AEC3B0]/25 space-y-1.5">
                            <div class="flex flex-wrap items-center justify-between gap-2 text-[10px]">
                                <a href="https://stamet-singkawang.bmkg.go.id/#prakiraan-cuaca"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="font-bold text-sky-700 hover:underline">
                                    Cek Stamet Singkawang ↗
                                </a>
                                <button type="button"
                                        onclick="document.getElementById('himawari-sat-box')?.classList.toggle('hidden')"
                                        class="font-bold text-[#375534] hover:underline cursor-pointer">
                                    🛰️ Citra Satelit Himawari-9
                                </button>
                            </div>
                            <div id="himawari-sat-box" class="hidden pt-1 space-y-1">
                                <img src="https://inderaja.bmkg.go.id/IMAGE/HIMA/H08_EH_Kalbar.png"
                                     alt="Citra Satelit Awan Himawari-9 Kalimantan Barat (BMKG)"
                                     loading="lazy"
                                     class="w-full rounded-xl border border-[#AEC3B0]/40 bg-slate-900">
                                <p class="text-[9px] text-[#6B9071]">Citra Satelit Himawari-9 Kalbar (inderaja.bmkg.go.id).</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Kartu 3 (Overview Kabupaten): Laporan Aktif & Posko Evakuasi Kab. Sambas -->
                <div class="bg-[#0F2A1D] text-[#E3EED4] rounded-3xl p-4 shadow-md space-y-2.5">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] uppercase font-bold tracking-wider text-[#AEC3B0]">Siaga Bencana Kab. Sambas</span>
                        <a href="{{ route('posko.index') }}" class="text-[11px] font-bold text-[#E3EED4] hover:underline">
                            Lihat Semua Posko →
                        </a>
                    </div>
                    <div class="grid grid-cols-2 gap-2 pt-1">
                        <div class="rounded-2xl bg-white/10 p-2.5 border border-white/10">
                            <span class="text-[10px] text-[#AEC3B0] block">Laporan Banjir Aktif</span>
                            <span class="text-base font-extrabold text-white">{{ $kabSummary['active_reports_count'] }} Laporan</span>
                        </div>
                        <div class="rounded-2xl bg-white/10 p-2.5 border border-white/10">
                            <span class="text-[10px] text-[#AEC3B0] block">Posko Evakuasi Aktif</span>
                            <span class="text-base font-extrabold text-white">{{ $kabSummary['active_posts_count'] }} Posko</span>
                        </div>
                    </div>
                    <div class="pt-2 border-t border-[#AEC3B0]/20 text-[11px] text-[#AEC3B0] space-y-0.5">
                        <p class="font-bold text-white">Pusdalops BPBD Kab. Sambas</p>
                        <p>WA/Telp: <span class="font-mono text-[#E3EED4]">0821-4930-0028</span> · VHF <span class="font-mono text-[#E3EED4]">145,100 MHz</span></p>
                    </div>
                </div>
            @endif
        </aside>
    </div>
</div>
@endsection

@push('scripts')
@php
    $villageIdByAdm4Map = $villageIdByAdm4 ?? $villages->pluck('id', 'code_adm4')->all();
    $initManualSel = (bool) ($isManualVillageSelection ?? false);
    $initFromGps = (bool) ($isFromGps ?? false);
    $initReset = (bool) ($isReset ?? false);
    $initGpsLat = $gpsLat ?? null;
    $initGpsLng = $gpsLng ?? null;
    if ($initFromGps && $initGpsLat !== null && $initGpsLng !== null) {
        $initCenter = [(float) $initGpsLng, (float) $initGpsLat];
        $initZoom = 14;
    } elseif ($initManualSel && $selectedVillage) {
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
const isFromGps = @json($initFromGps);
const isResetMode = @json($initReset);
const initialGpsCoords = @json($initGpsLat !== null && $initGpsLng !== null ? [(float) $initGpsLng, (float) $initGpsLat] : null);
const initialMapCenter = @json($initCenter);
const initialMapZoom = @json($initZoom);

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
                userGpsMarker.setPopup(new maplibregl.Popup({ offset: 15 }).setHTML(popupHtml));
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
        userGpsMarker = new maplibregl.Marker({ element: el, anchor: 'center' })
            .setLngLat([lng, lat])
            .setPopup(new maplibregl.Popup({ offset: 15 }).setHTML(
                popupHtml || '<div style="font-size:12px;font-weight:700;color:#0F2A1D;">📍 Lokasi Anda Saat Ini</div>'
            ))
            .addTo(window.jageMap);
    }
}

function showGpsBanner(msg, showZoomCoords = null) {
    const banner = document.getElementById('gps-auto-banner');
    const txtEl = document.getElementById('gps-auto-banner-text');
    const zoomBtn = document.getElementById('gps-auto-zoom-btn');
    if (!banner || !txtEl) return;
    txtEl.textContent = msg;
    if (zoomBtn) {
        if (showZoomCoords) {
            zoomBtn.classList.remove('hidden');
            zoomBtn.onclick = () => {
                if (window.jageMap) {
                    placeOrUpdateUserGpsMarker(showZoomCoords[0], showZoomCoords[1]);
                    window.jageMap.flyTo({ center: showZoomCoords, zoom: 13, speed: 1.2 });
                }
            };
        } else {
            zoomBtn.classList.add('hidden');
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

function geolocateMe() {
    const btn = document.getElementById('btn-lokasi-saya');
    if (!window.isSecureContext && !['localhost', '127.0.0.1'].includes(location.hostname)) {
        alert('Browser HP memblokir GPS pada alamat HTTP non-HTTPS (misal IP LAN). Buka web melalui HTTPS / localhost, atau pilih desa secara manual di kotak pencarian.');
        return;
    }
    if (!navigator.geolocation) {
        alert('Browser Anda tidak mendukung layanan geolokasi GPS.');
        return;
    }

    if (btn) {
        btn.classList.add('animate-pulse');
    }

    navigator.geolocation.getCurrentPosition(
        async (position) => {
            if (btn) btn.classList.remove('animate-pulse');
            const { latitude, longitude } = position.coords;
            const insideSambas = await SambasMapGuard.isPointInSambasAsync(longitude, latitude);
            if (!insideSambas) {
                SambasMapGuard.notifyOutsideSambas('Lokasi GPS Anda terdeteksi di luar wilayah Kabupaten Sambas. Peta hanya menampilkan area Kabupaten Sambas.');
                showGpsBanner('📍 Lokasi GPS Anda di luar Kab. Sambas — peta tetap menampilkan Kab. Sambas.', [longitude, latitude]);
                return;
            }

            let popupHtml = `<div style="font-size:12px;color:#0F2A1D;"><strong>📍 Lokasi GPS Anda</strong><br><span style="font-family:monospace;font-size:11px;">${latitude.toFixed(5)}, ${longitude.toFixed(5)}</span></div>`;
            let outsideSambas = false;

            try {
                const res = await fetch(`/api/spatial/detect-village?lat=${encodeURIComponent(latitude)}&lng=${encodeURIComponent(longitude)}`);
                const info = await res.json();
                if (res.ok && info.found) {
                    const gpsUrl = `/?village_id=${info.village_id}&from_gps=1&gps_lat=${latitude.toFixed(6)}&gps_lng=${longitude.toFixed(6)}`;
                    popupHtml = `
                        <div style="font-size:12px;color:#0F2A1D;line-height:1.45;">
                            <strong>📍 Lokasi Anda Saat Ini</strong><br>
                            <span>Desa <strong>${escapeMapPopup(info.village_name)}</strong>, Kec. ${escapeMapPopup(info.district_name)}</span><br>
                            <a href="${gpsUrl}" style="display:inline-block;margin-top:6px;padding:4px 8px;border-radius:8px;background:#0F2A1D;color:#E3EED4;font-weight:700;font-size:11px;text-decoration:none;">Buka Info Desa Ini →</a>
                        </div>
                    `;
                } else {
                    outsideSambas = true;
                    showGpsBanner('📍 Lokasi GPS Anda di luar Kab. Sambas — peta tetap menampilkan Kab. Sambas.', [longitude, latitude]);
                }
            } catch (e) {
                // Tetap tampilkan marker koordinat jika gagal cek spasial
            }

            if (window.jageMap && !outsideSambas) {
                window.jageMap.flyTo({
                    center: [longitude, latitude],
                    zoom: 14,
                    speed: 1.2
                });
                placeOrUpdateUserGpsMarker(longitude, latitude, popupHtml);
                userGpsMarker?.togglePopup();
            }
        },
        (error) => {
            if (btn) btn.classList.remove('animate-pulse');
            let pesan = 'Tidak dapat mendeteksi lokasi GPS.';
            if (error.code === error.PERMISSION_DENIED) {
                pesan = 'Izin akses lokasi ditolak oleh peramban. Aktifkan izin lokasi di pengaturan browser HP Anda.';
            } else if (error.code === error.POSITION_UNAVAILABLE) {
                pesan = 'Informasi lokasi perangkat tidak tersedia saat ini (pastikan GPS HP aktif).';
            } else if (error.code === error.TIMEOUT) {
                pesan = 'Waktu permintaan deteksi lokasi habis.';
            }
            alert(pesan);
        },
        { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
    );
}

function autoLocateOnLoad() {
    if (isManualSelection || isFromGps || isResetMode) return;
    if (!navigator.geolocation) return;
    if (!window.isSecureContext && !['localhost', '127.0.0.1'].includes(location.hostname)) {
        showGpsBanner('Tips HP: buka via HTTPS agar GPS otomatis mendeteksi desa Anda.');
        return;
    }

    navigator.geolocation.getCurrentPosition(
        async (position) => {
            const { latitude, longitude } = position.coords;
            try {
                const res = await fetch(`/api/spatial/detect-village?lat=${encodeURIComponent(latitude)}&lng=${encodeURIComponent(longitude)}`);
                const info = await res.json();
                if (res.ok && info.found && info.village_id) {
                    window.jageLastKnownGps = { lat: latitude, lng: longitude, ts: Date.now() };
                    window.location.replace(`/?village_id=${info.village_id}&from_gps=1&gps_lat=${latitude.toFixed(6)}&gps_lng=${longitude.toFixed(6)}`);
                    return;
                } else {
                    showGpsBanner('📍 Lokasi GPS Anda di luar Kab. Sambas — peta tetap menampilkan Kab. Sambas.', [longitude, latitude]);
                }
            } catch (_) {
                // Diam saat gagal memeriksa batas wilayah agar tidak mengganggu peta
            }
        },
        () => {
            // Izin lokasi ditolak / tidak tersedia -> biarkan overview Kab. Sambas tanpa alert
        },
        { enableHighAccuracy: true, timeout: 8000, maximumAge: 60000 }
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
    window.kerawananVisible = false;
    window.villagePointsVisible = true;
    window.floodMarkersVisible = true;
    window.poskoMarkersVisible = true;
    window.pdaMarkersVisible = true;
    let mapLoaded = false;
    const rasterBounds = @json($rasterBounds);

    if (isFromGps && Array.isArray(initialGpsCoords)) {
        const currentVillagePopup = `<div style="font-size:12px;color:#0F2A1D;line-height:1.45;"><strong>📍 Lokasi Anda Saat Ini</strong><br><span>Desa {{ addslashes($selectedVillage?->name ?? '-') }}, Kec. {{ addslashes($selectedVillage?->district?->name ?? '-') }}</span></div>`;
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
            btn.classList.toggle('bg-[#0F2A1D]', active);
            btn.classList.toggle('text-white', active);
            btn.classList.toggle('text-[#0F2A1D]', !active);
        });
    };

    map.addControl(new maplibregl.NavigationControl(), 'top-right');

    window.activeThematicMode = 'none';
    function updatePublicAnalysisMenuLabel() {
        const btn = document.getElementById('btn-public-analysis-menu');
        const lbl = document.getElementById('public-analysis-label');
        if (!btn || !lbl) return;
        const thematicLabels = { raster: 'Raster ML', krb: 'KRB BPBD', history: 'Riwayat' };
        const activeTheme = thematicLabels[window.activeThematicMode] || null;
        const supportCount = (window.riverLayerVisible ? 1 : 0) + (window.dasLayerVisible ? 1 : 0);
        const parts = [];
        if (activeTheme) parts.push(activeTheme);
        if (supportCount > 0) parts.push(`+${supportCount}`);
        const hasAny = parts.length > 0;
        lbl.textContent = hasAny ? `Layer Analisis · ${parts.join(' ')}` : 'Layer Analisis';
        btn.classList.toggle('bg-[#375534]', hasAny);
        btn.classList.toggle('text-white', hasAny);
        btn.classList.toggle('border-[#375534]', hasAny);
        btn.classList.toggle('bg-[#F8FAF9]', !hasAny);
        btn.classList.toggle('text-[#0F2A1D]', !hasAny);
        btn.classList.toggle('border-[#AEC3B0]/70', !hasAny);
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
            btn.classList.toggle('bg-[#375534]', active);
            btn.classList.toggle('text-white', active);
            btn.classList.toggle('text-[#0F2A1D]', !active);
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
                scaleEl.innerHTML = '<span class="text-[#6B9071]">Layer kerawanan nonaktif</span>';
                noteEl.textContent = 'Aktifkan Raster ML, KRB BPBD, atau Riwayat Banjir lewat menu Layer Analisis ▾. Klik titik atau wilayah desa untuk detail.';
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
                    'fill-color': '#0F2A1D',
                    'fill-opacity': 0.01
                }
            });

            map.addLayer({
                id: 'batas-desa-outline',
                type: 'line',
                source: 'batas-desa',
                layout: { visibility: 'none' },
                paint: {
                    'line-color': '#0F2A1D',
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

            const initialHighlightAdm4 = @json(($isManualVillageSelection || $isFromGps) ? ($selectedVillage?->code_adm4 ?? '') : '');
            if (initialHighlightAdm4) {
                window.highlightVillagePolygon(initialHighlightAdm4);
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
                    ? `<div style="font-size:9.5px;color:#64748B;">${escapeMapPopup(p.flood_history_source)}</div>`
                    : '';
                const mlLvl = String(p.susceptibility_level || '-').toUpperCase();
                const mlScore = p.susceptibility_score !== undefined && p.susceptibility_score !== null ? Number(p.susceptibility_score).toFixed(3) : '-';
                const pctHigh = p.high_risk_area_pct !== undefined && p.high_risk_area_pct !== null ? Number(p.high_risk_area_pct).toFixed(1) + '%' : '-';
                const huluWarn = (String(p.susceptibility_level || '').toLowerCase() === 'rendah' && histCount > 0)
                    ? `<div style="margin-top:4px;padding:4px 6px;border-radius:6px;background:#FEF3C7;color:#92400E;font-size:10.5px;">⚠ Wilayah hulu/bandang: tetap waspada meski skor ML Rendah.</div>`
                    : '';
                const gmPlaceClickUrl = window.jageGoogleMapsPlaceUrl(clickLat, clickLng);
                const detailLink = vId
                    ? `<a href="/?village_id=${vId}" style="padding:4px 8px;border-radius:8px;background:#0F2A1D;color:#E3EED4;font-weight:700;font-size:10.5px;text-decoration:none;">Buka Detail Desa →</a>`
                    : '';

                new maplibregl.Popup({ offset: 12 })
                    .setLngLat(e.lngLat)
                    .setHTML(`
                        <div style="font-size:11.5px;line-height:1.45;max-width:265px;color:#0F2A1D;">
                            <strong style="font-size:13px;">Desa ${escapeMapPopup(p.desa)}</strong><br>
                            <span style="color:#6B9071;">Kec. ${escapeMapPopup(p.kecamatan)} · Elev ${p.elevasi_m ?? '-'} m</span>
                            <hr style="margin:5px 0;border-color:#E3EED4;">
                            <div><strong>ML Relatif:</strong> ${escapeMapPopup(mlLvl)} (${mlScore}, ${pctHigh} merah)</div>
                            <div><strong>KRB 2024–28:</strong> Bahaya ${escapeMapPopup(String(p.krb_bahaya_kelas || '-').toUpperCase())} · Risiko ${escapeMapPopup(String(p.krb_risiko_kelas || '-').toUpperCase())}</div>
                            <div><strong>Riwayat Banjir:</strong> ${escapeMapPopup(histLine)}</div>
                            ${histSrc}
                            <div style="font-size:10.5px;color:#0284C7;font-weight:700;margin-top:4px;">📍 Titik klik: ${clickLat.toFixed(6)}, ${clickLng.toFixed(6)}</div>
                            <div style="font-size:9.5px;color:#64748B;margin-top:3px;">Batas desa resmi BIG Skala 1:10.000 (TASWIL 2023 · SRGI 2013).</div>
                            ${huluWarn}
                            <div style="display:flex;gap:5px;flex-wrap:wrap;margin-top:6px;">
                                <button type="button" onclick="routeFromCurrentClickedPoint()" style="padding:4px 8px;border-radius:8px;background:#0369A1;color:#fff;font-weight:700;font-size:10.5px;border:none;cursor:pointer;">🧭 Rute Posko dari Sini</button>
                                <a href="${gmPlaceClickUrl}" target="_blank" rel="noopener noreferrer" style="padding:4px 8px;border-radius:8px;background:#0F766E;color:#fff;font-weight:700;font-size:10.5px;text-decoration:none;">📍 Google Maps &amp; 360° ↗</a>
                                ${detailLink}
                            </div>
                        </div>
                    `)
                    .addTo(map);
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
                window.setClickedOriginPoint(clickLng, clickLat, null, 'Titik pilihan di peta');
                const gmPlaceClickUrl = window.jageGoogleMapsPlaceUrl(clickLat, clickLng);

                new maplibregl.Popup({ offset: 12 })
                    .setLngLat(e.lngLat)
                    .setHTML(`
                        <div style="font-size:11.5px;line-height:1.45;max-width:255px;color:#0F2A1D;">
                            <strong style="font-size:12.5px;">Titik Pilihan di Peta</strong><br>
                            <span style="color:#0284C7;font-weight:700;font-size:10.5px;">📍 ${clickLat.toFixed(6)}, ${clickLng.toFixed(6)}</span>
                            <div style="font-size:10.5px;color:#6B9071;margin-top:3px;">Cek lokasi di Google Maps / 360° atau cari posko terdekat dari titik ini.</div>
                            <div style="display:flex;gap:5px;flex-wrap:wrap;margin-top:6px;">
                                <button type="button" onclick="routeFromCurrentClickedPoint()" style="padding:4px 8px;border-radius:8px;background:#0F2A1D;color:#E3EED4;font-weight:700;font-size:10.5px;border:none;cursor:pointer;">🧭 Cari Posko Terdekat</button>
                                <a href="${gmPlaceClickUrl}" target="_blank" rel="noopener noreferrer" style="padding:4px 8px;border-radius:8px;background:#0F766E;color:#fff;font-weight:700;font-size:10.5px;text-decoration:none;">📍 Google Maps &amp; 360° ↗</a>
                            </div>
                        </div>
                    `)
                    .addTo(map);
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
                .setHTML(`<div style="font-size:11px;font-weight:700;color:#0F2A1D;">Desa ${escapeMapPopup(p.name)}<br><span style="font-weight:500;color:#6B9071;">Kec. ${escapeMapPopup(p.district)} · ${window.jageFloodCategoryLabel(p.hist_count)}</span></div>`)
                .addTo(window.jageMap);
        });

        window.jageMap.on('mouseleave', 'village-points-circle', () => {
            window.jageMap.getCanvas().style.cursor = '';
            villageHoverPopup.remove();
        });

        window.jageMap.on('click', 'village-points-circle', (e) => {
            const f = e.features && e.features[0];
            if (!f) return;
            const p = f.properties;
            const coords = f.geometry.coordinates;
            const gmPlaceUrl = window.jageGoogleMapsPlaceUrl(coords[1], coords[0]);
            window.highlightVillagePolygon(p.code_adm4 || '');
            new maplibregl.Popup({ offset: 16 })
                .setLngLat(coords)
                .setHTML(`
                    <div style="font-size:11.5px;line-height:1.45;max-width:245px;color:#0F2A1D;">
                        <strong style="font-size:13px;">Desa ${escapeMapPopup(p.name)}</strong><br>
                        <span style="color:#6B9071;">Kec. ${escapeMapPopup(p.district)}, Sambas</span>
                        <hr style="margin:5px 0;border-color:#E3EED4;">
                        <div><strong>Kategori Banjir:</strong> ${window.jageFloodCategoryLabel(p.hist_count)}</div>
                        <div><strong>Kerawanan ML:</strong> ${escapeMapPopup(String(p.ml).toUpperCase())} (${p.score})</div>
                        <div><strong>Status:</strong> ${escapeMapPopup(p.alert_label)}</div>
                        <div style="font-size:10px;color:#6B9071;margin-top:3px;">Penanda desa terdampak banjir (Rekap BPBD 2017–2025).</div>
                        <div style="display:flex;gap:5px;flex-wrap:wrap;margin-top:6px;">
                            <a href="/?village_id=${p.id}" style="padding:4px 8px;border-radius:8px;background:#0F2A1D;color:#E3EED4;font-weight:700;font-size:11px;text-decoration:none;">Detail Desa →</a>
                            <a href="${gmPlaceUrl}" target="_blank" rel="noopener noreferrer" style="padding:4px 8px;border-radius:8px;background:#0F766E;color:#fff;font-weight:700;font-size:11px;text-decoration:none;">📍 Google Maps &amp; 360° ↗</a>
                            <button type="button" onclick="routeFromClickedPoint(${Number(coords[0])}, ${Number(coords[1])}, ${Number(p.id) || 'null'})" style="padding:4px 8px;border-radius:8px;background:#0369A1;color:#fff;font-weight:700;font-size:11px;border:none;cursor:pointer;">🧭 Rute Posko</button>
                        </div>
                    </div>
                `)
                .addTo(window.jageMap);
        });
    }

    function setToggleBtnVisual(id, isActive, activeBgClass, activeBorderClass) {
        const btn = document.getElementById(id);
        if (!btn) return;
        btn.classList.toggle(activeBgClass, isActive);
        btn.classList.toggle(activeBorderClass, isActive);
        btn.classList.toggle('text-white', isActive);
        btn.classList.toggle('bg-[#F8FAF9]', !isActive);
        btn.classList.toggle('text-[#0F2A1D]', !isActive);
        btn.classList.toggle('border-[#AEC3B0]/50', !isActive);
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
        setToggleBtnVisual('btn-toggle-villages', window.villagePointsVisible, 'bg-[#0F2A1D]', 'border-[#0F2A1D]/30');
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

    window.stopEvacSimulation = function () {
        if (simTimer) {
            clearInterval(simTimer);
            simTimer = null;
        }
        if (simMarker) {
            simMarker.remove();
            simMarker = null;
        }
        const simBtn = document.getElementById('btn-sim-evac');
        if (simBtn) simBtn.textContent = '▶ Simulasi Gerak';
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
        if (simBtn) simBtn.textContent = '⏸ Hentikan Simulasi';

        simTimer = setInterval(() => {
            idx++;
            if (idx >= path.length) {
                clearInterval(simTimer);
                simTimer = null;
                if (metaEl) metaEl.textContent = `✓ Tiba di ${window.activeEvacRoute.destName}!`;
                if (simBtn) simBtn.textContent = '▶ Ulangi Simulasi';
                return;
            }
            simMarker?.setLngLat(path[idx]);
            const ratioLeft = Math.max(0, 1 - idx / (path.length - 1));
            const remKm = (totalDist * ratioLeft).toFixed(2);
            const remEta = Math.max(0, Math.round(totalEta * ratioLeft));
            if (metaEl) metaEl.textContent = `Sisa ${remKm} km · ~${remEta} menit (Simulasi Gerak)`;
        }, 200);
    };

    window.toggleLiveGpsTracking = function () {
        const gpsBtn = document.getElementById('btn-live-gps');
        if (gpsWatchId !== null) {
            navigator.geolocation.clearWatch(gpsWatchId);
            gpsWatchId = null;
            if (gpsBtn) {
                gpsBtn.textContent = '📡 Lacak GPS';
                gpsBtn.classList.remove('bg-emerald-600', 'text-white');
                gpsBtn.classList.add('bg-sky-100', 'text-sky-800');
            }
            return;
        }
        if (!navigator.geolocation) {
            alert('Browser Anda tidak mendukung pelacakan GPS langsung.');
            return;
        }
        if (gpsBtn) {
            gpsBtn.textContent = '📡 GPS Aktif (Stop)';
            gpsBtn.classList.remove('bg-sky-100', 'text-sky-800');
            gpsBtn.classList.add('bg-emerald-600', 'text-white');
        }
        gpsWatchId = navigator.geolocation.watchPosition(
            (pos) => {
                const { latitude, longitude } = pos.coords;
                window.jageLastKnownGps = { lat: latitude, lng: longitude, ts: Date.now() };
                if (window.jageMap) {
                    placeOrUpdateUserGpsMarker(longitude, latitude);
                    if (window.activeEvacRoute && !simTimer) {
                        const km = haversineKm([longitude, latitude], [window.activeEvacRoute.destLng, window.activeEvacRoute.destLat]).toFixed(2);
                        const eta = Math.max(1, Math.round((parseFloat(km) / 30) * 60));
                        const metaEl = document.getElementById('evac-route-meta');
                        if (metaEl) metaEl.textContent = `Jarak GPS langsung: ${km} km · ~${eta} menit ke posko`;
                    }
                }
            },
            () => {
                if (gpsWatchId !== null) {
                    navigator.geolocation.clearWatch(gpsWatchId);
                    gpsWatchId = null;
                }
                if (gpsBtn) {
                    gpsBtn.textContent = '📡 Lacak GPS';
                    gpsBtn.classList.remove('bg-emerald-600', 'text-white');
                    gpsBtn.classList.add('bg-sky-100', 'text-sky-800');
                }
            },
            { enableHighAccuracy: true, maximumAge: 3000, timeout: 10000 }
        );
    };

    window.clickedOriginPoint = null;
    window.clickedPointMarker = null;

    window.setClickedOriginPoint = function (lng, lat, villageId = null, label = 'Titik pilihan di peta') {
        const nLng = Number(lng);
        const nLat = Number(lat);
        if (!isFinite(nLng) || !isFinite(nLat) || !window.jageMap) return;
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
            window.clickedPointMarker = new maplibregl.Marker({ color: '#0284C7' })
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
        window.setClickedOriginPoint(nLng, nLat, vId, originLabel);
        window.routeToNearestPost({
            startLng: nLng,
            startLat: nLat,
            villageId: vId,
            originLabel,
        });
    };

    window.clearEvacRoute = function () {
        window.stopEvacSimulation();
        window.clearClickedOriginPoint();
        window.activeEvacRoute = null;
        if (window.jageMap && window.jageMap.getSource('evac-route')) {
            window.jageMap.getSource('evac-route').setData({ type: 'FeatureCollection', features: [] });
        }
        document.getElementById('evac-route-origin')?.classList.add('hidden');
        document.getElementById('evac-route-panel')?.classList.add('hidden');
    };

    window.drawEvacRouteTo = async function (destLng, destLat, destName, opts = {}) {
        if (!window.jageMap) return;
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
        }

        const straightKm = haversineKm([startLng, startLat], [destLng, destLat]);
        let routeGeom = { type: 'LineString', coordinates: [[startLng, startLat], [destLng, destLat]] };
        let distKm = straightKm.toFixed(2);
        let etaMin = Math.max(2, Math.round((straightKm / 20) * 60));
        let modeNote = 'Estimasi garis lurus';
        let isDirectFallback = true;

        try {
            const url = `https://router.project-osrm.org/route/v1/driving/${startLng},${startLat};${destLng},${destLat}?overview=full&geometries=geojson`;
            const res = await fetch(url);
            const json = await res.json();
            if (json.code === 'Ok' && json.routes?.length) {
                const osrmKm = json.routes[0].distance / 1000;
                // Tolak detour OSRM yang tidak wajar akibat jalan lokal/penyeberangan belum tersambung di OSM
                if (osrmKm <= Math.max(4.0, straightKm * 3.0)) {
                    routeGeom = json.routes[0].geometry;
                    distKm = osrmKm.toFixed(2);
                    etaMin = Math.max(1, Math.round(json.routes[0].duration / 60));
                    modeNote = 'Jaringan jalan OSRM';
                    isDirectFallback = false;
                } else {
                    distKm = straightKm.toFixed(2);
                    etaMin = Math.max(2, Math.round((straightKm / 15) * 60));
                    modeNote = 'Jarak lurus — jalan OSM terputus, gunakan akses lokal/perahu';
                    isDirectFallback = true;
                }
            }
        } catch (err) {
            // Fallback garis lurus bila OSRM offline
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
                paint: { 'line-color': '#FFFFFF', 'line-width': 7, 'line-opacity': 0.9 }
            });
            window.jageMap.addLayer({
                id: 'evac-route-line',
                type: 'line',
                source: 'evac-route',
                paint: {
                    'line-color': '#0284C7',
                    'line-width': 4,
                    'line-dasharray': isDirectFallback ? [2, 2] : [1, 0]
                }
            });
        }

        const coords = routeGeom.coordinates;
        window.activeEvacRoute = { coords, distKm, etaMin, modeNote, destName, destLng, destLat };
        const bounds = coords.reduce((b, c) => b.extend(c), new maplibregl.LngLatBounds(coords[0], coords[0]));
        window.jageMap.fitBounds(bounds, { padding: 60, maxZoom: 15 });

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
                rangeWarn = ' · ✓ Sangat dekat (≤ 5 km)';
            } else if (dVal <= 10.0) {
                rangeWarn = ' · Terjangkau (5–10 km)';
            } else {
                rangeWarn = ' · ⚠ Jarak >10 km (pastikan akses aman)';
            }
        } else if (Number(distKm) > 10.0) {
            rangeWarn = ' · ⚠ Jarak >10 km (pastikan akses aman)';
        }
        document.getElementById('evac-route-meta').textContent = `${distKm} km · ~${etaMin} menit (${modeNote})${rangeWarn}`;
        const gmapsLink = document.getElementById('evac-gmaps-link');
        if (gmapsLink) {
            gmapsLink.href = buildGoogleMapsDirUrl(destLat, destLng, customOrigin);
        }
        const svLink = document.getElementById('evac-streetview-link');
        if (svLink) {
            svLink.href = window.jageGoogleMapsPlaceUrl(destLat, destLng);
        }
        panel?.classList.remove('hidden');
    };

    window.routeToNearestPost = async function (opts = {}) {
        if (!window.jagePosts.length) return;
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

        // Prioritas #1: Posko aktif di desa yang sama (bila titik acuan masih di sekitar desa tersebut)
        const distFromSelectedKm = haversineKm([refLng, refLat], refVillageCenter);
        const sameVillagePosts = (effectiveVillageId !== null && distFromSelectedKm <= 10.0)
            ? window.jagePosts.filter(p => Number(p.village_id) === Number(effectiveVillageId) && p.latitude !== null && p.longitude !== null)
            : [];

        if (sameVillagePosts.length > 0) {
            const bestSame = sameVillagePosts
                .map(p => ({ p, km: haversineKm([refLng, refLat], [p.longitude, p.latitude]) }))
                .sort((a, b) => a.km - b.km)[0].p;
            window.drawEvacRouteTo(bestSame.longitude, bestSame.latitude, bestSame.name, routeOpts);
            return;
        }

        // Prioritas #2: Cari dari seluruh posko aktif (Resmi + Kandidat OSM) dalam radius <= 10 km
        const allRanked = window.jagePosts
            .filter(p => p.latitude !== null && p.longitude !== null)
            .map(p => ({ p, km: haversineKm([refLng, refLat], [p.longitude, p.latitude]) }))
            .sort((a, b) => a.km - b.km);

        if (!allRanked.length) return;

        const withinRadius = allRanked.filter(item => item.km <= 10.0);
        if (!withinRadius.length) {
            window.stopEvacSimulation();
            window.activeEvacRoute = null;
            if (window.jageMap && window.jageMap.getSource('evac-route')) {
                window.jageMap.getSource('evac-route').setData({ type: 'FeatureCollection', features: [] });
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
            document.getElementById('btn-sim-evac')?.classList.add('hidden');
            document.getElementById('btn-live-gps')?.classList.add('hidden');
            document.getElementById('evac-gmaps-link')?.classList.add('hidden');
            const placeFallbackLink = document.getElementById('evac-streetview-link');
            if (placeFallbackLink) {
                placeFallbackLink.href = window.jageGoogleMapsPlaceUrl(refLat, refLng);
                placeFallbackLink.classList.remove('hidden');
            }
            document.getElementById('evac-route-panel')?.classList.remove('hidden');
            return;
        }

        const topCandidates = withinRadius.slice(0, 3);
        let best = topCandidates[0].p;
        try {
            const results = await Promise.allSettled(
                topCandidates.map(async ({ p, km: straightKm }) => {
                    const url = `https://router.project-osrm.org/route/v1/driving/${refLng},${refLat};${p.longitude},${p.latitude}?overview=false`;
                    const res = await fetch(url);
                    const json = await res.json();
                    if (json.code === 'Ok' && json.routes?.length) {
                        const osrmKm = json.routes[0].distance / 1000;
                        const effectiveKm = osrmKm > Math.max(4.0, straightKm * 3.0) ? straightKm : osrmKm;
                        return { p, effectiveKm };
                    }
                    throw new Error('no route');
                })
            );
            let minKm = Infinity;
            results.forEach(r => {
                if (r.status === 'fulfilled' && r.value.effectiveKm < minKm) {
                    minKm = r.value.effectiveKm;
                    best = r.value.p;
                }
            });
        } catch (_) {
            // Gunakan kandidat Haversine terdekat jika OSRM offline
        }

        window.drawEvacRouteTo(best.longitude, best.latitude, best.name, routeOpts);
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
            btn.classList.toggle('bg-[#F8FAF9]', !window.riverLayerVisible);
            btn.classList.toggle('text-[#0F2A1D]', !window.riverLayerVisible);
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
            btn.classList.toggle('bg-[#F8FAF9]', !window.dasLayerVisible);
            btn.classList.toggle('text-[#0F2A1D]', !window.dasLayerVisible);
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
            const marker = new maplibregl.Marker({ color: '#9333EA' })
                .setLngLat([r.longitude, r.latitude])
                .setPopup(new maplibregl.Popup({ offset: 25 }).setHTML(
                    `<div style="font-size:12px;">
                        <strong style="color:#0F2A1D;font-size:13px;">${escapeMapPopup(r.village_name)}</strong><br>
                        <span style="color:#9333EA;font-weight:700;">Banjir Terverifikasi · ${escapeMapPopup(r.water_level_label)}</span><br>
                        <small style="color:#6B9071;">Kode: ${escapeMapPopup(r.report_code ?? '-')}</small>
                    </div>`
                ))
                .addTo(map);
            window.jageFloodMarkers.push(marker);
        });

        window.jagePosts = data.evacuation_posts || [];
        const poskoCountEl = document.getElementById('legend-posko-count');
        if (poskoCountEl) poskoCountEl.textContent = String(window.jagePosts.length);

        window.jagePosts.forEach(p => {
            const safeName = String(p.name || '').replace(/'/g, "\\'");
            const badgeOfficial = p.is_official
                ? `<span style="display:inline-block;margin-bottom:3px;padding:1px 6px;border-radius:6px;background:#0F2A1D;color:#E3EED4;font-size:10px;font-weight:700;">Resmi Renkon BPBD</span><br>`
                : '';
            const gmapsHref = buildGoogleMapsDirUrl(p.latitude, p.longitude);
            const gmPlaceHref = window.jageGoogleMapsPlaceUrl(p.latitude, p.longitude);
            const marker = new maplibregl.Marker({ color: '#0284C7' })
                .setLngLat([p.longitude, p.latitude])
                .setPopup(new maplibregl.Popup({ offset: 25 }).setHTML(
                    `<div style="font-size:12px;">
                        ${badgeOfficial}
                        <strong style="color:#0F2A1D;font-size:13px;">Posko: ${escapeMapPopup(p.name)}</strong><br>
                        <span style="color:#0284C7;font-weight:700;">Kapasitas: ${p.occupancy}/${p.capacity} Jiwa</span><br>
                        <small style="color:#6B9071;">${escapeMapPopup(p.post_category || 'Posko')} · Status: ${escapeMapPopup(p.status)}</small>
                        <div style="display:flex;gap:5px;flex-wrap:wrap;margin-top:6px;">
                            <button type="button" onclick="drawEvacRouteTo(${p.longitude}, ${p.latitude}, '${safeName}')" style="padding:4px 8px;border-radius:8px;background:#0284C7;color:#fff;font-weight:700;font-size:11px;border:none;cursor:pointer;">Rute di Peta</button>
                            <a href="${gmapsHref}" target="_blank" rel="noopener noreferrer" style="padding:4px 8px;border-radius:8px;background:#059669;color:#fff;font-weight:700;font-size:11px;text-decoration:none;">🗺️ Rute Google Maps ↗</a>
                            <a href="${gmPlaceHref}" target="_blank" rel="noopener noreferrer" style="padding:4px 8px;border-radius:8px;background:#0F766E;color:#fff;font-weight:700;font-size:11px;text-decoration:none;">📍 Google Maps &amp; 360° ↗</a>
                        </div>
                    </div>`
                ))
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
                const pdaMarker = new maplibregl.Marker({ element: pdaEl })
                    .setLngLat([st.longitude, st.latitude])
                    .setPopup(new maplibregl.Popup({ offset: 14 }).setHTML(
                        `<div style="font-size:11.5px;line-height:1.45;color:#0F2A1D;">
                            <span style="display:inline-block;margin-bottom:2px;padding:1px 6px;border-radius:6px;background:#0D9488;color:#fff;font-size:10px;font-weight:700;">Pos Duga Air BWSK I</span><br>
                            <strong>${escapeMapPopup(st.name)}</strong> (${escapeMapPopup(st.station_code)})<br>
                            <span style="color:#6B9071;">${escapeMapPopup(st.river)} · Zona ${escapeMapPopup(st.das_zone)}</span>
                            <hr style="margin:4px 0;border-color:#E3EED4;">
                            <div><strong>Periode:</strong> ${escapeMapPopup(st.observation_period || '-')}</div>
                            <div><strong>TMA Maks/Min:</strong> ${st.max_tma_cm ?? '-'} / ${st.min_tma_cm ?? '-'} cm</div>
                            <div><strong>Ambang:</strong> ${escapeMapPopup(thText)}</div>
                        </div>`
                    ))
                    .addTo(map);
                window.jagePdaMarkers.push(pdaMarker);
            });
        }
    } catch (e) {
        console.warn('Gagal memuat data peta publik:', e);
    }
});
</script>
@endpush
