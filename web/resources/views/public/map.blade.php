@extends('layouts.app')

@section('title', 'Peta Publik JageSambas — Kab. Sambas')

@push('head')
<link href="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.css" rel="stylesheet" />
<script src="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.js"></script>
<style>
    .maplibregl-popup-content {
        border-radius: 16px !important;
        padding: 14px 16px !important;
        box-shadow: 0 10px 25px -5px rgba(15, 42, 29, 0.15) !important;
        border: 1px solid #AEC3B0 !important;
        font-family: 'Plus Jakarta Sans', sans-serif !important;
    }
    /* Posisi kontrol zoom (+ / -) tepat di bawah tombol GPS Lokasi Saya (40px + margin) */
    .maplibregl-ctrl-top-right {
        top: 58px !important;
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
                    'selected' => $selectedVillage?->id,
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
        <div class="lg:col-span-8 bg-white border border-[#AEC3B0]/40 rounded-3xl p-4 shadow-sm flex flex-col justify-start gap-3 relative overflow-hidden">
            
            <!-- Header Mini di Atas Peta -->
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-[#E3EED4] text-[#0F2A1D] border border-[#AEC3B0]/40 whitespace-nowrap">
                        @if($publishedModel)
                            Model Aktif: {{ $publishedModel->version }} · AUC {{ $publishedModel->metrics_json['auc_roc'] ?? '0.814' }}
                        @else
                            Model Aktif: RF-v2.0-FABDEM120m
                        @endif
                    </span>
                    <span class="text-xs text-[#6B9071] hidden sm:inline">• Live Koordinat Sambas</span>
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
                        <button type="button" data-basemap="medan" onclick="setBasemap('medan')"
                                class="basemap-btn px-2 py-0.5 rounded-lg text-[#0F2A1D] hover:bg-[#E3EED4] cursor-pointer transition-colors">
                            Medan
                        </button>
                    </div>
                    <button type="button" id="btn-toggle-kerawanan" onclick="toggleKerawananLayer()"
                            class="px-2.5 py-1 rounded-xl text-xs font-bold border border-[#375534]/30 bg-[#375534] text-white hover:bg-[#0F2A1D] transition-colors cursor-pointer">
                        Zona Kerawanan
                    </button>
                    <button type="button" id="btn-toggle-das" onclick="toggleDasLayer()"
                            class="px-2.5 py-1 rounded-xl text-xs font-bold border border-[#AEC3B0]/50 bg-[#F8FAF9] text-[#0F2A1D] hover:bg-[#E3EED4] transition-colors cursor-pointer">
                        Layer DAS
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

                <!-- Floating Legenda di Atas Peta (Pojok Kiri Bawah) -->
                <div class="absolute bottom-3 left-3 bg-white/95 backdrop-blur-md border border-[#AEC3B0]/50 rounded-2xl p-2.5 shadow-lg flex flex-wrap items-center gap-3 text-xs font-semibold text-[#0F2A1D] z-10">
                    <span class="flex items-center gap-1.5">
                        <span class="w-3 h-3 rounded-full bg-red-600 shadow-sm animate-pulse"></span> Titik Banjir Terverifikasi
                    </span>
                    <span class="flex items-center gap-1.5">
                        <span class="w-3 h-3 rounded-full bg-sky-600 shadow-sm"></span> Posko Evakuasi
                    </span>
                    <span class="flex items-center gap-1.5">
                        <span class="w-3 h-3 rounded-sm bg-red-500/80 border border-red-700/40"></span> Tinggi
                    </span>
                    <span class="flex items-center gap-1.5">
                        <span class="w-3 h-3 rounded-sm bg-amber-400/85 border border-amber-600/40"></span> Sedang
                    </span>
                    <span class="flex items-center gap-1.5">
                        <span class="w-3 h-3 rounded-sm bg-emerald-500/80 border border-emerald-700/40"></span> Rendah
                    </span>
                </div>

                <!-- Floating Panel Info Rute Evakuasi (Muncul saat Rute Aktif) -->
                <div id="evac-route-panel" class="hidden absolute top-3 left-3 max-w-xs bg-white/95 backdrop-blur-md border border-sky-300 rounded-2xl p-3 shadow-lg z-10 text-xs space-y-1.5">
                    <div class="flex items-start justify-between gap-2">
                        <span class="text-[10px] font-extrabold uppercase tracking-wider text-sky-700">Rute Evakuasi Jalan Nyata</span>
                        <button type="button" onclick="clearEvacRoute()" class="text-slate-400 hover:text-slate-700 font-bold cursor-pointer">✕</button>
                    </div>
                    <p id="evac-route-target" class="font-extrabold text-[#0F2A1D] leading-snug"></p>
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
                    </div>
                </div>
            </div>
        </div>

        <!-- KOLOM KANAN: PANEL KARTU INFORMASI DESA (MENUMPUK RAPI DI MOBILE, 4 KOLOM DI DESKTOP) -->
        <aside class="lg:col-span-4 space-y-3.5">
            @if($selectedVillage)
                <!-- Kartu 1: Profil Desa Terpilih -->
                <div class="bg-white border border-[#AEC3B0]/40 rounded-3xl p-4 shadow-sm relative overflow-hidden">
                    <div class="flex items-start justify-between">
                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-[#6B9071] bg-[#E3EED4] px-2.5 py-1 rounded-lg inline-block mb-1.5">
                                Wilayah Terpilih
                            </span>
                            <h2 class="text-xl font-extrabold text-[#0F2A1D]">Desa {{ $selectedVillage->name }}</h2>
                            <p class="text-xs text-[#6B9071] mt-0.5">Kec. {{ $selectedVillage->district?->name }}, Kabupaten Sambas</p>
                        </div>
                        <div class="w-9 h-9 rounded-xl bg-[#F8FAF9] border border-[#AEC3B0]/40 flex items-center justify-center text-[#0F2A1D] shadow-xs">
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
                        Tingkat kerawanan historis wilayah berbasis tutupan lahan, kemiringan lereng, dan jarak aliran sungai Sambas.
                    </p>

                    @php
                        $histCount = (int) ($selectedVillage->bpbd_flood_years_count ?? 0);
                        $histYears = is_array($selectedVillage->bpbd_flood_years_json) ? $selectedVillage->bpbd_flood_years_json : [];
                        $histTypes = $selectedVillage->bpbd_flood_types;
                        $histBadge = $histCount >= 5
                            ? 'bg-red-100 text-red-800 border-red-200'
                            : ($histCount >= 3 ? 'bg-amber-100 text-amber-800 border-amber-200' : 'bg-sky-50 text-sky-800 border-sky-200');
                    @endphp
                    <div class="pt-2.5 mt-1 border-t border-[#AEC3B0]/30 space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-bold text-[#375534]">Riwayat Banjir BPBD (2017–2025)</span>
                            @if($histCount > 0)
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold border {{ $histBadge }}">
                                    {{ $histCount }} Tahun Terdampak @if($histCount >= 4) · Langganan Banjir @endif
                                </span>
                            @else
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border bg-[#F8FAF9] text-[#6B9071] border-[#AEC3B0]/50">
                                    0 Tahun Tercatat
                                </span>
                            @endif
                        </div>

                        @if($histCount > 0)
                            <p class="text-[11px] text-[#0F2A1D]/80">
                                <span class="font-semibold">{{ $histTypes ?: 'Banjir' }}</span> pada tahun:
                                <span class="font-bold text-[#0F2A1D]">{{ implode(', ', $histYears) }}</span>
                            </p>
                            @if($level === 'rendah')
                                <div class="bg-amber-50 border border-amber-200 text-amber-900 rounded-xl p-2 text-[11px] leading-snug">
                                    <strong>Catatan Wilayah Hulu/Perbukitan:</strong> Meski skor topografi rata-rata desa Rendah, rekap BPBD mencatat riwayat {{ strtolower($histTypes ?: 'banjir') }} pada {{ implode(', ', $histYears) }}. Tetap waspada limpasan/banjir kiriman saat hujan lebat.
                                </div>
                            @endif
                        @else
                            <p class="text-[11px] text-[#6B9071] leading-snug">
                                Belum tercatat pada rekap banjir tingkat kabupaten BPBD 2017–2025 (tetap pantau kerawanan fisik &amp; cuaca harian).
                            </p>
                        @endif
                    </div>
                </div>

                <!-- Kartu 3: Kondisi Cuaca BMKG & Pasut BIG (Highlight Cream #E3EED4) -->
                <div class="bg-[#F8FAF9] border border-[#AEC3B0]/50 rounded-3xl p-4 shadow-sm space-y-2.5">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-[#375534] flex items-center gap-1.5">
                            <span>🌦️</span> 2. Kondisi Harian (BMKG &amp; BIG)
                        </span>
                        <span class="text-[10px] font-semibold text-[#6B9071] bg-white px-2 py-0.5 rounded-md border border-[#AEC3B0]/30">Live Sync</span>
                    </div>
                    <div class="bg-white rounded-2xl p-3 border border-[#AEC3B0]/30 space-y-1.5">
                        @php $lw = $selectedVillage->latestWeather; @endphp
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
                        <p class="text-[11px] text-[#6B9071]">
                            Pasang Surut: {{ $selectedVillage->is_coastal ? 'Wilayah Pesisir / Zona III Rob (pantau BIG Pemangkat)' : 'Wilayah Pedalaman (Tidak Terdampak Pasut Laut Langsung)' }}
                        </p>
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
                            <p class="text-xs font-bold text-white mt-1 flex items-center gap-1.5">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                                {{ $post->name }} ({{ $post->occupancy }}/{{ $post->capacity }} Jiwa)
                            </p>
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
            @endif
        </aside>
    </div>
</div>
@endsection

@push('scripts')
<script>
// Variabel & Fungsi Geolokasi GPS (Tombol Lokasi Saya)
let userGpsMarker = null;

function geolocateMe() {
    const btn = document.getElementById('btn-lokasi-saya');
    if (!navigator.geolocation) {
        alert('Browser Anda tidak mendukung layanan geolokasi GPS.');
        return;
    }

    if (btn) {
        btn.classList.add('animate-pulse');
    }

    navigator.geolocation.getCurrentPosition(
        (position) => {
            if (btn) btn.classList.remove('animate-pulse');
            const { latitude, longitude } = position.coords;
            if (window.jageMap) {
                window.jageMap.flyTo({
                    center: [longitude, latitude],
                    zoom: 14,
                    speed: 1.2
                });

                if (userGpsMarker) {
                    userGpsMarker.setLngLat([longitude, latitude]);
                } else {
                    // Marker khusus lokasi pengguna dengan style Forest Green
                    const el = document.createElement('div');
                    el.className = 'w-7 h-7 rounded-full bg-[#0F2A1D] border-2 border-[#E3EED4] shadow-xl flex items-center justify-center animate-bounce';
                    el.innerHTML = '<div class="w-2.5 h-2.5 rounded-full bg-[#E3EED4]"></div>';

                    userGpsMarker = new maplibregl.Marker({ element: el })
                        .setLngLat([longitude, latitude])
                        .setPopup(new maplibregl.Popup({ offset: 15 }).setHTML(
                            '<div style="font-size:12px;font-weight:700;color:#0F2A1D;">📍 Lokasi Anda Saat Ini</div>'
                        ))
                        .addTo(window.jageMap);
                }
            }
        },
        (error) => {
            if (btn) btn.classList.remove('animate-pulse');
            let pesan = 'Tidak dapat mendeteksi lokasi GPS.';
            if (error.code === error.PERMISSION_DENIED) {
                pesan = 'Izin akses lokasi ditolak oleh peramban.';
            } else if (error.code === error.POSITION_UNAVAILABLE) {
                pesan = 'Informasi lokasi perangkat tidak tersedia saat ini.';
            } else if (error.code === error.TIMEOUT) {
                pesan = 'Waktu permintaan deteksi lokasi habis.';
            }
            alert(pesan);
        },
        { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
    );
}

document.addEventListener('DOMContentLoaded', async () => {
    // Inisialisasi tampilan Avatar / PP
    refreshAllAvatars();
    const center = [{{ $selectedVillage?->longitude ?? 109.304 }}, {{ $selectedVillage?->latitude ?? 1.362 }}];
    if (typeof maplibregl === 'undefined') return;

    const map = new maplibregl.Map({
        container: 'public-map',
        style: {
            version: 8,
            sources: {
                osm: {
                    type: 'raster',
                    tiles: ['https://tile.openstreetmap.org/{z}/{x}/{y}.png'],
                    tileSize: 256,
                    attribution: '&copy; OpenStreetMap contributors'
                },
                satelit: {
                    type: 'raster',
                    tiles: ['https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}'],
                    tileSize: 256,
                    attribution: 'Tiles &copy; Esri World Imagery'
                },
                medan: {
                    type: 'raster',
                    tiles: ['https://tile.opentopomap.org/{z}/{x}/{y}.png'],
                    tileSize: 256,
                    attribution: '&copy; OpenTopoMap'
                }
            },
            layers: [
                { id: 'osm', type: 'raster', source: 'osm' },
                { id: 'satelit', type: 'raster', source: 'satelit', layout: { visibility: 'none' } },
                { id: 'medan', type: 'raster', source: 'medan', layout: { visibility: 'none' } }
            ]
        },
        center: center,
        zoom: 11
    });

    // Simpan referensi peta global untuk navigasi GPS & Rute Evakuasi
    window.jageMap = map;
    window.jagePosts = [];
    window.kerawananVisible = true;
    const rasterBounds = @json($rasterBounds);

    window.setBasemap = function (mode) {
        if (!window.jageMap) return;
        ['osm', 'satelit', 'medan'].forEach(id => {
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

    map.on('load', () => {
        map.resize();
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
                paint: {
                    'raster-opacity': 0.48,
                    'raster-resampling': 'nearest'
                }
            });
        }
    });

    window.toggleKerawananLayer = function () {
        if (!window.jageMap || !window.jageMap.getLayer('kerawanan-raster-layer')) return;
        window.kerawananVisible = !window.kerawananVisible;
        window.jageMap.setLayoutProperty('kerawanan-raster-layer', 'visibility', window.kerawananVisible ? 'visible' : 'none');
        const btn = document.getElementById('btn-toggle-kerawanan');
        if (btn) {
            btn.classList.toggle('bg-[#375534]', window.kerawananVisible);
            btn.classList.toggle('text-white', window.kerawananVisible);
            btn.classList.toggle('bg-[#F8FAF9]', !window.kerawananVisible);
            btn.classList.toggle('text-[#0F2A1D]', !window.kerawananVisible);
        }
    };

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
                if (window.jageMap) {
                    if (userGpsMarker) {
                        userGpsMarker.setLngLat([longitude, latitude]);
                    } else {
                        const el = document.createElement('div');
                        el.className = 'w-7 h-7 rounded-full bg-[#0F2A1D] border-2 border-[#E3EED4] shadow-xl flex items-center justify-center animate-bounce';
                        el.innerHTML = '<div class="w-2.5 h-2.5 rounded-full bg-[#E3EED4]"></div>';
                        userGpsMarker = new maplibregl.Marker({ element: el }).setLngLat([longitude, latitude]).addTo(window.jageMap);
                    }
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

    window.clearEvacRoute = function () {
        window.stopEvacSimulation();
        window.activeEvacRoute = null;
        if (window.jageMap && window.jageMap.getSource('evac-route')) {
            window.jageMap.getSource('evac-route').setData({ type: 'FeatureCollection', features: [] });
        }
        document.getElementById('evac-route-panel')?.classList.add('hidden');
    };

    window.drawEvacRouteTo = async function (destLng, destLat, destName) {
        if (!window.jageMap) return;
        window.stopEvacSimulation();
        let startLng = {{ $selectedVillage?->longitude ?? 109.304 }};
        let startLat = {{ $selectedVillage?->latitude ?? 1.362 }};
        if (userGpsMarker) {
            const ll = userGpsMarker.getLngLat();
            startLng = ll.lng;
            startLat = ll.lat;
        }

        let routeGeom = { type: 'LineString', coordinates: [[startLng, startLat], [destLng, destLat]] };
        let distKm = 0;
        let etaMin = 0;
        let modeNote = 'Estimasi garis lurus';

        try {
            const url = `https://router.project-osrm.org/route/v1/driving/${startLng},${startLat};${destLng},${destLat}?overview=full&geometries=geojson`;
            const res = await fetch(url);
            const json = await res.json();
            if (json.code === 'Ok' && json.routes?.length) {
                routeGeom = json.routes[0].geometry;
                distKm = (json.routes[0].distance / 1000).toFixed(2);
                etaMin = Math.max(1, Math.round(json.routes[0].duration / 60));
                modeNote = 'Jaringan jalan OSRM';
            }
        } catch (err) {
            const dx = (destLng - startLng) * 111.32 * Math.cos(startLat * Math.PI / 180);
            const dy = (destLat - startLat) * 111.32;
            distKm = Math.sqrt(dx * dx + dy * dy).toFixed(2);
            etaMin = Math.max(1, Math.round((distKm / 30) * 60));
        }

        if (!distKm || Number(distKm) === 0) {
            const dx = (destLng - startLng) * 111.32 * Math.cos(startLat * Math.PI / 180);
            const dy = (destLat - startLat) * 111.32;
            distKm = Math.sqrt(dx * dx + dy * dy).toFixed(2);
            etaMin = Math.max(1, Math.round((distKm / 30) * 60));
        }

        const fc = { type: 'FeatureCollection', features: [{ type: 'Feature', geometry: routeGeom }] };
        if (window.jageMap.getSource('evac-route')) {
            window.jageMap.getSource('evac-route').setData(fc);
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
                paint: { 'line-color': '#0284C7', 'line-width': 4 }
            });
        }

        const coords = routeGeom.coordinates;
        window.activeEvacRoute = { coords, distKm, etaMin, modeNote, destName, destLng, destLat };
        const bounds = coords.reduce((b, c) => b.extend(c), new maplibregl.LngLatBounds(coords[0], coords[0]));
        window.jageMap.fitBounds(bounds, { padding: 60, maxZoom: 14 });

        const panel = document.getElementById('evac-route-panel');
        document.getElementById('evac-route-target').textContent = destName;
        document.getElementById('evac-route-meta').textContent = `${distKm} km · ~${etaMin} menit (${modeNote})`;
        panel?.classList.remove('hidden');
    };

    window.routeToNearestPost = function () {
        if (!window.jagePosts.length) return;
        let refLng = {{ $selectedVillage?->longitude ?? 109.304 }};
        let refLat = {{ $selectedVillage?->latitude ?? 1.362 }};
        if (userGpsMarker) {
            const ll = userGpsMarker.getLngLat();
            refLng = ll.lng;
            refLat = ll.lat;
        }
        let best = window.jagePosts[0];
        let bestD2 = Infinity;
        window.jagePosts.forEach(p => {
            const d2 = Math.pow(p.longitude - refLng, 2) + Math.pow(p.latitude - refLat, 2);
            if (d2 < bestD2) {
                bestD2 = d2;
                best = p;
            }
        });
        window.drawEvacRouteTo(best.longitude, best.latitude, best.name);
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
    };

    try {
        const res = await fetch("{{ route('public.map-data') }}");
        const data = await res.json();

        data.verified_reports.forEach(r => {
            new maplibregl.Marker({ color: '#DC2626' })
                .setLngLat([r.longitude, r.latitude])
                .setPopup(new maplibregl.Popup({ offset: 25 }).setHTML(
                    `<div style="font-size:12px;">
                        <strong style="color:#0F2A1D;font-size:13px;">${r.village_name}</strong><br>
                        <span style="color:#DC2626;font-weight:700;">${r.water_level_label}</span><br>
                        <small style="color:#6B9071;">Kode: ${r.report_code ?? '-'}</small>
                    </div>`
                ))
                .addTo(map);
        });

        window.jagePosts = data.evacuation_posts || [];
        window.jagePosts.forEach(p => {
            const safeName = String(p.name || '').replace(/'/g, "\\'");
            new maplibregl.Marker({ color: '#0284C7' })
                .setLngLat([p.longitude, p.latitude])
                .setPopup(new maplibregl.Popup({ offset: 25 }).setHTML(
                    `<div style="font-size:12px;space-y:4px;">
                        <strong style="color:#0F2A1D;font-size:13px;">Posko: ${p.name}</strong><br>
                        <span style="color:#0284C7;font-weight:700;">Kapasitas: ${p.occupancy}/${p.capacity} Jiwa</span><br>
                        <small style="color:#6B9071;">Status: ${p.status}</small><br>
                        <button type="button" onclick="drawEvacRouteTo(${p.longitude}, ${p.latitude}, '${safeName}')" style="margin-top:6px;padding:4px 8px;border-radius:8px;background:#0284C7;color:#fff;font-weight:700;font-size:11px;border:none;cursor:pointer;">Rute ke Posko Ini</button>
                    </div>`
                ))
                .addTo(map);
        });
    } catch (e) {
        console.warn('Gagal memuat data peta publik:', e);
    }
});
</script>
@endpush
