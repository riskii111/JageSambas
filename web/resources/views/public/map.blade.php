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
<script>
    (function () {
        const KEY = 'jagesambas_selected_village_id';
        const params = new URLSearchParams(window.location.search);
        const urlVillageId = params.get('village_id');
        if (urlVillageId) {
            try { sessionStorage.setItem(KEY, urlVillageId); } catch (e) {}
        } else {
            let savedId = null;
            try { savedId = sessionStorage.getItem(KEY); } catch (e) {}
            if (savedId) {
                params.set('village_id', savedId);
                window.location.replace(window.location.pathname + '?' + params.toString());
            }
        }
    })();

    function clearSelectedVillage() {
        try { sessionStorage.removeItem('jagesambas_selected_village_id'); } catch (e) {}
        window.location.href = "{{ route('public.map') }}";
    }
</script>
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
                    'selected' => null,
                    'clearOnLoad' => true,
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


    <!-- BAGIAN 1: KARTU WILAYAH TERPILIH DI ATAS PETA (SELALU TAMPIL; KOSONG SEBELUM INPUT KEYWORD) -->
    @php
        $level = $selectedVillage ? strtolower($selectedVillage->susceptibility_level ?? '') : '';
        $levelBadge = match($level) {
            'tinggi' => 'bg-red-50 text-red-700 border-red-200',
            'sedang' => 'bg-amber-50 text-amber-700 border-amber-200',
            'rendah' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            default => 'bg-slate-100 text-slate-600 border-slate-200'
        };
        $levelDot = match($level) {
            'tinggi' => 'bg-red-500',
            'sedang' => 'bg-amber-500',
            'rendah' => 'bg-emerald-500',
            default => 'bg-slate-400'
        };

        $officialStatus = $selectedVillage ? strtolower($selectedVillage->official_alert_status ?? 'normal') : '';
        $officialBadge = match($officialStatus) {
            'awas' => 'bg-red-600 text-white border-red-700',
            'siaga' => 'bg-orange-500 text-white border-orange-600',
            'waspada' => 'bg-amber-500 text-white border-amber-600',
            'normal' => 'bg-[#0F2A1D] text-[#E3EED4] border-[#0F2A1D]',
            default => 'bg-slate-100 text-slate-500 border-slate-200'
        };

        $lw = $selectedVillage?->latestWeather;
        $waterRules = !empty($evacuationGuidance['para_para_rule'])
            ? array_values(array_filter(array_map('trim', explode('·', $evacuationGuidance['para_para_rule']))))
            : [];
    @endphp

    <section class="w-full bg-white border border-[#AEC3B0]/45 rounded-3xl px-5 py-4 shadow-sm flex flex-wrap items-center justify-between gap-3">
        @if($selectedVillage)
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-10 h-10 rounded-2xl bg-[#E3EED4] border border-[#AEC3B0]/50 flex items-center justify-center text-[#0F2A1D] shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6"/>
                    </svg>
                </div>
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-[#6B9071]">Wilayah Terpilih</span>
                        @if($selectedVillage->krb_bahaya_kelas)
                            <span class="text-[10px] font-semibold text-[#6B9071] px-2 py-0.5 rounded-full bg-[#F8FAF9] border border-[#AEC3B0]/40">
                                KRB BPBD: Bahaya {{ ucfirst($selectedVillage->krb_bahaya_kelas) }} · Kapasitas {{ ucfirst($selectedVillage->krb_kapasitas_kelas ?? '-') }} · Risiko {{ ucfirst($selectedVillage->krb_risiko_kelas ?? '-') }}
                            </span>
                        @endif
                    </div>
                    <h2 class="text-lg md:text-xl font-extrabold text-[#0F2A1D] leading-snug truncate">
                        Desa {{ $selectedVillage->name }}
                        <span class="text-xs md:text-sm font-semibold text-[#6B9071] ml-1">· Kec. {{ $selectedVillage->district?->name }}, Kabupaten Sambas</span>
                    </h2>
                </div>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <span class="text-[11px] font-semibold text-[#6B9071] hidden sm:inline">Status Resmi BPBD:</span>
                <span class="px-3.5 py-1.5 rounded-full text-xs font-extrabold border uppercase tracking-wide shadow-2xs {{ $officialBadge }}">
                    {{ $selectedVillage->official_alert_status ?? 'NORMAL' }}
                </span>
                <button type="button"
                        onclick="clearSelectedVillage()"
                        title="Hapus pilihan desa"
                        class="w-8 h-8 rounded-xl border border-[#AEC3B0]/50 bg-[#F8FAF9] hover:bg-slate-100 text-slate-500 hover:text-[#0F2A1D] flex items-center justify-center transition-colors cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
        @else
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-10 h-10 rounded-2xl bg-[#F8FAF9] border border-[#AEC3B0]/50 flex items-center justify-center text-[#6B9071] shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6"/>
                    </svg>
                </div>
                <div class="min-w-0">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-[#6B9071] block">Wilayah Terpilih</span>
                    <h2 class="text-base md:text-lg font-extrabold text-slate-500 leading-snug">
                        Belum ada desa dipilih
                    </h2>
                    <p class="text-[11px] text-[#6B9071]">Ketik atau pilih nama desa di kolom pencarian di atas untuk menampilkan detail desa.</p>
                </div>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <span class="text-[11px] font-semibold text-[#6B9071] hidden sm:inline">Status Resmi BPBD:</span>
                <span class="px-3.5 py-1.5 rounded-full text-xs font-extrabold border {{ $officialBadge }}">
                    -
                </span>
            </div>
        @endif
    </section>

    <!-- BAGIAN 2: PETA UTAMA FULL-WIDTH (LEBAR PENUH DI TENGAH) -->
    <section class="w-full bg-white border border-[#AEC3B0]/40 rounded-3xl p-4 shadow-sm flex flex-col justify-start gap-3 relative overflow-hidden">
        
        <!-- Header Mini di Atas Peta -->
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2 flex-wrap">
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
                            class="basemap-btn px-2.5 py-1 rounded-lg bg-[#0F2A1D] text-white cursor-pointer transition-colors">
                        Default
                    </button>
                    <button type="button" data-basemap="satelit" onclick="setBasemap('satelit')"
                            class="basemap-btn px-2.5 py-1 rounded-lg text-[#0F2A1D] hover:bg-[#E3EED4] cursor-pointer transition-colors">
                        Satelit
                    </button>
                    <button type="button" data-basemap="medan" onclick="setBasemap('medan')"
                            class="basemap-btn px-2.5 py-1 rounded-lg text-[#0F2A1D] hover:bg-[#E3EED4] cursor-pointer transition-colors">
                        Medan
                    </button>
                </div>
                <button type="button" id="btn-toggle-kerawanan" onclick="toggleKerawananLayer()"
                        class="px-3 py-1 rounded-xl text-xs font-bold border border-[#375534]/30 bg-[#375534] text-white hover:bg-[#0F2A1D] transition-colors cursor-pointer">
                    Zona Kerawanan
                </button>
                <button type="button" id="btn-toggle-das" onclick="toggleDasLayer()"
                        class="px-3 py-1 rounded-xl text-xs font-bold border border-[#AEC3B0]/50 bg-[#F8FAF9] text-[#0F2A1D] hover:bg-[#E3EED4] transition-colors cursor-pointer">
                    Layer DAS
                </button>
                <button type="button" id="btn-route-nearest" onclick="routeToNearestPost()"
                        class="px-3 py-1 rounded-xl text-xs font-bold border border-sky-600/30 bg-sky-600 text-white hover:bg-sky-700 transition-colors cursor-pointer">
                    Rute Posko Terdekat
                </button>
            </div>
        </div>

        <!-- Kontainer Peta Full-Width & Lapang -->
        <div class="rounded-2xl overflow-hidden border border-[#AEC3B0]/30 relative shadow-inner w-full h-[440px] md:h-[540px]">
            <div id="public-map" class="w-full h-full"></div>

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
            <div id="evac-route-panel" class="hidden absolute top-3 left-3 max-w-xs bg-white/95 backdrop-blur-md border border-sky-300 rounded-2xl p-3 shadow-lg z-10 text-xs space-y-1">
                <div class="flex items-start justify-between gap-2">
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-sky-700">Rute Evakuasi Jalan Nyata</span>
                    <button type="button" onclick="clearEvacRoute()" class="text-slate-400 hover:text-slate-700 font-bold cursor-pointer">✕</button>
                </div>
                <p id="evac-route-target" class="font-extrabold text-[#0F2A1D] leading-snug"></p>
                <p id="evac-route-meta" class="font-semibold text-sky-700"></p>
            </div>
        </div>
    </section>

    <!-- BAGIAN 3: PANEL INFORMASI DETAIL DI BAWAH PETA (SELALU TAMPIL) -->
    <section class="w-full bg-white border border-[#AEC3B0]/45 rounded-3xl shadow-sm overflow-hidden">

        <!-- 1. BARIS 3 METRIK RINGKAS SEJAJAR -->
        <div class="grid grid-cols-1 md:grid-cols-3 divide-y md:divide-y-0 md:divide-x divide-[#AEC3B0]/30 border-b border-[#AEC3B0]/30">
            <!-- Metrik 1: Kerawanan Spasial (ML) -->
            <div class="p-4 md:px-5 space-y-1.5">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#6B9071]">1. Kerawanan Spasial (ML)</span>
                    @if($selectedVillage)
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-extrabold border uppercase {{ $levelBadge }}">
                            <span class="w-1.5 h-1.5 rounded-full {{ $levelDot }}"></span>
                            {{ $selectedVillage->susceptibility_level ?? 'Belum Ada' }}
                        </span>
                    @else
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-extrabold border border-slate-200 bg-slate-50 text-slate-400">-</span>
                    @endif
                </div>
                <p class="text-xs text-[#0F2A1D]/75 leading-relaxed">
                    @if($selectedVillage)
                        Tingkat kerawanan historis wilayah berbasis tutupan lahan, kemiringan lereng, dan jarak aliran sungai Sambas.
                    @else
                        Pilih desa di kolom pencarian untuk melihat tingkat kerawanan spasial desa tersebut.
                    @endif
                </p>
            </div>

            <!-- Metrik 2: Kondisi Harian (BMKG & BIG) -->
            <div class="p-4 md:px-5 space-y-1.5">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#6B9071]">2. Kondisi Harian (BMKG &amp; BIG)</span>
                    <span class="inline-flex items-center gap-1 text-[10px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded-full">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        Live Sync
                    </span>
                </div>
                @if($selectedVillage)
                    <p class="text-sm font-extrabold text-[#0F2A1D] leading-snug">
                        @if($lw)
                            {{ $lw->weather_condition }}
                            <span class="text-xs font-bold text-[#6B9071] ml-1">({{ number_format((float) $lw->rainfall_mm, 1) }} mm)</span>
                        @else
                            Data cuaca belum tersedia
                        @endif
                    </p>
                    <p class="text-[11px] text-[#6B9071] leading-snug">
                        Pasang Surut: {{ $selectedVillage->is_coastal ? 'Wilayah Pesisir / Zona III Rob (pantau BIG Pemangkat)' : 'Wilayah Pedalaman (Tidak Terdampak Pasut Laut Langsung)' }}
                    </p>
                @else
                    <p class="text-sm font-extrabold text-slate-400 leading-snug">-</p>
                    <p class="text-[11px] text-[#6B9071] leading-snug">
                        Data cuaca BMKG &amp; pasang surut akan tampil setelah desa dipilih.
                    </p>
                @endif
            </div>

            <!-- Metrik 3: Laporan Warga Aktif -->
            <div class="p-4 md:px-5 flex items-center justify-between gap-3">
                <div class="space-y-1">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#6B9071] block">3. Laporan Warga Aktif</span>
                    @if($selectedVillage)
                        <p class="text-xl font-black {{ $verifiedReportsCount > 0 ? 'text-red-600' : 'text-[#0F2A1D]' }} leading-none">
                            {{ $verifiedReportsCount }} Laporan
                        </p>
                        <p class="text-[11px] text-[#6B9071]">Diverifikasi oleh perangkat desa setempat</p>
                    @else
                        <p class="text-xl font-black text-slate-400 leading-none">-</p>
                        <p class="text-[11px] text-[#6B9071]">Pilih desa untuk melihat laporan warga aktif</p>
                    @endif
                </div>
                <div class="w-10 h-10 rounded-2xl {{ ($selectedVillage && $verifiedReportsCount > 0) ? 'bg-red-50 text-red-600 border-red-100' : 'bg-[#F8FAF9] text-[#6B9071] border-[#AEC3B0]/40' }} flex items-center justify-center border shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                    </svg>
                </div>
            </div>
        </div>

        <!-- 2. BODY BAWAH SEIMBANG: INDIKATOR & EVAKUASI (KIRI) + POSKO & PUSDALOPS (KANAN) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 divide-y lg:divide-y-0 lg:divide-x divide-[#AEC3B0]/30">

            <!-- Kolom Kiri (7/12): Indikator Kewaspadaan, Moda Evakuasi & Patokan Tinggi Air -->
            <div class="lg:col-span-7 p-5 space-y-4">
                @if($selectedVillage && (!empty($systemAlert) || !empty($evacuationGuidance)))
                    @if(!empty($systemAlert))
                        <div class="space-y-1.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h3 class="text-xs font-extrabold uppercase tracking-wider text-[#0F2A1D] flex items-center gap-1.5">
                                    <svg class="w-4 h-4 text-[#375534]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                    <span>4. Indikator Kewaspadaan &amp; DAS</span>
                                </h3>
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase border {{ ($systemAlert['is_banjir_kiriman'] ?? false) || in_array($systemAlert['code'], ['waspada','siaga','awas','kejadian_terlaporkan']) ? 'bg-amber-50 text-amber-800 border-amber-300' : 'bg-[#E3EED4] text-[#0F2A1D] border-[#AEC3B0]' }}">
                                    {{ $systemAlert['label'] }}
                                </span>
                            </div>
                            <p class="text-xs text-[#0F2A1D]/80 leading-relaxed">{{ $systemAlert['reason'] }}</p>
                        </div>
                    @endif

                    @if(!empty($evacuationGuidance))
                        <div class="space-y-3">
                            <!-- Moda Evakuasi -->
                            <div class="rounded-2xl bg-[#F8FAF9] border border-[#AEC3B0]/35 p-3.5 space-y-2">
                                <div class="flex items-start gap-2.5">
                                    <div class="w-7 h-7 rounded-xl bg-white border border-[#AEC3B0]/40 flex items-center justify-center text-[#0F2A1D] shrink-0 mt-0.5">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                                        </svg>
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-[11px] font-bold text-[#6B9071]">Moda Evakuasi ({{ $evacuationGuidance['zone_label'] }})</p>
                                        <p class="text-xs font-extrabold text-[#0F2A1D] mt-0.5 leading-snug">{{ $evacuationGuidance['evacuation_mode'] }}</p>
                                    </div>
                                </div>

                                <ul class="space-y-1.5 pt-2 border-t border-[#AEC3B0]/25">
                                    @foreach($evacuationGuidance['ampd_actions'] as $act)
                                        <li class="flex items-start gap-2 text-xs text-[#0F2A1D]/85 leading-relaxed">
                                            <svg class="w-3.5 h-3.5 text-[#375534] shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                            </svg>
                                            <span>{{ $act }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>

                            <!-- Patokan Tinggi Air di Rumah -->
                            @if(count($waterRules) > 0)
                                <div class="space-y-1.5">
                                    <p class="text-[11px] font-bold text-[#6B9071]">Patokan Tinggi Air di Rumah:</p>
                                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                        @foreach($waterRules as $idx => $rule)
                                            @php
                                                $parts = explode(':', $rule, 2);
                                                $rangeLabel = trim($parts[0] ?? '');
                                                $actionLabel = trim($parts[1] ?? $rule);
                                                $pillAccent = $idx === 2
                                                    ? 'border-red-200 bg-red-50/70 text-red-900'
                                                    : ($idx === 1 ? 'border-amber-200 bg-amber-50/70 text-amber-900' : 'border-sky-200 bg-sky-50/70 text-sky-900');
                                            @endphp
                                            <div class="rounded-xl border px-3 py-2 {{ $pillAccent }}">
                                                @if(count($parts) === 2)
                                                    <span class="text-[11px] font-black block">{{ $rangeLabel }}</span>
                                                    <span class="text-[11px] opacity-85 leading-snug block mt-0.5">{{ ucfirst($actionLabel) }}</span>
                                                @else
                                                    <span class="text-[11px] leading-snug block">{{ $rule }}</span>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endif
                @else
                    <div class="h-full flex flex-col justify-center space-y-2 py-4">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-xs font-extrabold uppercase tracking-wider text-[#0F2A1D] flex items-center gap-1.5">
                                <svg class="w-4 h-4 text-[#6B9071]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                <span>4. Indikator Kewaspadaan &amp; DAS</span>
                            </h3>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold border border-slate-200 bg-slate-50 text-slate-400">-</span>
                        </div>
                        <div class="rounded-2xl bg-[#F8FAF9] border border-dashed border-[#AEC3B0]/60 p-4 text-xs text-[#6B9071] leading-relaxed">
                            Belum ada desa dipilih. Silakan cari nama desa di kolom pencarian di atas untuk menampilkan indikator kewaspadaan DAS, moda evakuasi wilayah, dan patokan tinggi air setempat.
                        </div>
                    </div>
                @endif
            </div>

            <!-- Kolom Kanan (5/12): Posko Evakuasi Desa + Kontak Pusdalops -->
            <div class="lg:col-span-5 bg-[#F8FAF9]/75 p-5 flex flex-col justify-between gap-4">
                <!-- Daftar Posko Evakuasi Desa -->
                <div class="space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-xs font-extrabold uppercase tracking-wider text-[#0F2A1D]">Posko Evakuasi Desa</h3>
                        <a href="{{ route('posko.index') }}" class="text-[11px] font-bold text-[#375534] hover:underline">
                            Semua Posko →
                        </a>
                    </div>

                    @if($selectedVillage)
                        @forelse($activePosts as $post)
                            @php
                                $pct = $post->capacity > 0 ? min(100, (int) round(($post->occupancy / $post->capacity) * 100)) : 0;
                                $barCls = $pct >= 85 ? 'bg-red-500' : ($pct >= 60 ? 'bg-amber-500' : 'bg-emerald-500');
                            @endphp
                            <div class="bg-white border border-[#AEC3B0]/45 rounded-2xl p-3.5 shadow-2xs space-y-2">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="text-xs font-extrabold text-[#0F2A1D] leading-snug">{{ $post->name }}</p>
                                        <p class="text-[11px] text-[#6B9071] mt-0.5">Kapasitas tersedia {{ max(0, $post->capacity - $post->occupancy) }} jiwa</p>
                                    </div>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-emerald-50 text-emerald-700 border border-emerald-200 shrink-0">
                                        {{ $post->status ?? 'Aktif' }}
                                    </span>
                                </div>
                                <div class="space-y-1">
                                    <div class="flex items-center justify-between text-[11px]">
                                        <span class="text-[#6B9071] font-medium">Terisi saat ini</span>
                                        <span class="font-extrabold text-[#0F2A1D]">{{ $post->occupancy }} / {{ $post->capacity }} Jiwa ({{ $pct }}%)</span>
                                    </div>
                                    <div class="w-full h-2 rounded-full bg-slate-200/80 overflow-hidden">
                                        <div class="h-full rounded-full {{ $barCls }}" style="width: {{ $pct }}%"></div>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="bg-white border border-dashed border-[#AEC3B0]/60 rounded-2xl p-4 text-center space-y-1">
                                <p class="text-xs font-bold text-[#0F2A1D]">Belum ada posko aktif terdaftar di desa ini.</p>
                                <p class="text-[11px] text-[#6B9071]">Gunakan tombol <strong>Rute Posko Terdekat</strong> di peta atau buka Info Posko.</p>
                            </div>
                        @endforelse
                    @else
                        <div class="bg-white border border-dashed border-[#AEC3B0]/60 rounded-2xl p-4 text-center space-y-1">
                            <p class="text-xs font-bold text-slate-500">Belum ada desa dipilih</p>
                            <p class="text-[11px] text-[#6B9071]">Daftar posko desa akan tampil setelah memilih desa, atau klik <strong>Semua Posko →</strong>.</p>
                        </div>
                    @endif
                </div>

                <!-- Kontak Pusdalops BPBD Kab. Sambas -->
                <div class="rounded-2xl bg-[#0F2A1D] text-[#E3EED4] p-3.5 flex items-center justify-between gap-3">
                    <div class="min-w-0 space-y-0.5">
                        <p class="text-[10px] uppercase tracking-wider font-bold text-[#AEC3B0]">Kontak Darurat 24 Jam</p>
                        <p class="text-xs font-extrabold text-white truncate">Pusdalops BPBD Kab. Sambas</p>
                        <p class="text-[11px] text-[#E3EED4]/90 font-mono">0821-4930-0028 · VHF 145,100 MHz</p>
                    </div>
                    <a href="tel:082149300028"
                       class="px-3 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold transition-colors flex items-center gap-1.5 shrink-0">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                        </svg>
                        <span>Hubungi</span>
                    </a>
                </div>
            </div>
        </div>
    </section>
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
        async (position) => {
            if (btn) btn.classList.remove('animate-pulse');
            const { latitude, longitude } = position.coords;
            const insideSambas = await SambasMapGuard.isPointInSambasAsync(longitude, latitude);
            if (!insideSambas) {
                SambasMapGuard.notifyOutsideSambas('Lokasi GPS Anda terdeteksi di luar wilayah Kabupaten Sambas. Peta hanya menampilkan area Kabupaten Sambas.');
                return;
            }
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

    const map = new maplibregl.Map(SambasMapGuard.getMapOptions({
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
        zoom: {{ $selectedVillage ? 12 : 10 }}
    }));
    SambasMapGuard.applyMask(map);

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
            const beforeMaskId = map.getLayer('sambas-mask-fill') ? 'sambas-mask-fill' : undefined;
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
            }, beforeMaskId);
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

    window.clearEvacRoute = function () {
        if (window.jageMap && window.jageMap.getSource('evac-route')) {
            window.jageMap.getSource('evac-route').setData({ type: 'FeatureCollection', features: [] });
        }
        document.getElementById('evac-route-panel')?.classList.add('hidden');
    };

    window.drawEvacRouteTo = async function (destLng, destLat, destName) {
        if (!window.jageMap) return;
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
                        <small style="color:#6B9071;">${r.description ?? ''}</small>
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
