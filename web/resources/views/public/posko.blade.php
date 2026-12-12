@extends('layouts.app')

@section('title', 'Info Posko & Evakuasi — JageSambas')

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
    @media (min-width: 1024px) {
        .posko-scroll-pane {
            max-height: calc(100vh - 116px);
            overflow-y: auto;
            padding-right: 6px;
            scrollbar-width: thin;
            scrollbar-color: rgba(90, 122, 154, 0.35) transparent;
        }
        .posko-scroll-pane::-webkit-scrollbar {
            width: 6px;
        }
        .posko-scroll-pane::-webkit-scrollbar-track {
            background: transparent;
        }
        .posko-scroll-pane::-webkit-scrollbar-thumb {
            background-color: rgba(90, 122, 154, 0.32);
            border-radius: 9999px;
        }
        .posko-scroll-pane::-webkit-scrollbar-thumb:hover {
            background-color: rgba(21, 28, 75, 0.55);
        }
    }
</style>
@endpush

@section('content')
<div class="space-y-4 w-full">

    <!-- 1. TOP HEADER BAR: FULL WIDTH & ELEGAN -->
    <header class="bg-white border border-[#AEC3B0]/40 rounded-3xl p-3 md:py-2.5 md:px-4 shadow-sm flex items-center justify-between gap-3">
        <!-- Sisi Kiri: Judul & Subjudul -->
        <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-xl bg-[#E3EED4] text-[#0F2A1D] flex items-center justify-center font-extrabold shadow-inner shrink-0">
                <svg class="w-4 h-4 text-[#0F2A1D]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                </svg>
            </div>
            <div>
                <h1 class="text-sm md:text-base font-extrabold text-[#0F2A1D] tracking-tight leading-tight">Info Posko & Evakuasi Kabupaten Sambas</h1>
                <p class="text-[10px] md:text-[11px] text-[#6B9071] font-medium leading-none">Pusat Komando Titik Kumpul Aman & Penampungan Darurat Warga Terdampak Banjir</p>
            </div>
        </div>

        <!-- Sisi Kanan: Status Siaga 24 Jam & Profil -->
        <div class="flex items-center gap-2 shrink-0">
            <div class="flex items-center gap-2 px-3 py-1.5 rounded-xl bg-[#E3EED4] border border-[#AEC3B0]/60 text-[#0F2A1D]">
                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                <span class="text-xs font-black tracking-tight hidden sm:inline">Siaga 24 Jam</span>
            </div>
            @include('components.profile-badge')
        </div>
    </header>

    <!-- 2. LAYOUT GRID 2 KOLOM (Desktop lg:grid-cols-12, gap-6) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">

        <!-- ======================================================== -->
        <!-- KOLOM KIRI (lg:col-span-7): DAFTAR POSKO & FILTER CEPAT  -->
        <!-- ======================================================== -->
        <div id="posko-left-pane" class="lg:col-span-7 space-y-4 posko-scroll-pane pb-4">
            
            <!-- Bilah Pencarian & Filter Cepat Kecamatan -->
            <div class="bg-white border border-[#AEC3B0]/40 rounded-3xl p-3.5 shadow-sm space-y-3">
                <!-- Input Pencarian -->
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-[#6B9071]">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>
                    <input type="text" 
                           id="posko-search" 
                           autocomplete="off"
                           oninput="filterPosko()"
                           placeholder="Cari nama posko, desa, atau fasilitas (misal: Serbaguna, MCK)..." 
                           class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-[#AEC3B0]/60 bg-[#F8FAF9] text-xs font-semibold text-[#0F2A1D] placeholder:text-slate-400 hover:border-[#6B9071] focus:bg-white focus:ring-2 focus:ring-[#6B9071]/30 transition-all outline-none">
                </div>

                <!-- Tombol Filter Cepat Kecamatan (Dinamis dari Posko DB) -->
                @php
                    $poskoDistricts = collect($poskoList)->pluck('district_name')->filter()->unique()->sort()->values();
                @endphp
                <div class="flex items-center gap-1.5 overflow-x-auto pb-1 text-xs font-bold select-none">
                    <button type="button" onclick="setKecamatanFilter('all')" id="kec-all"
                            class="kec-btn px-3 py-1.5 rounded-xl transition-all whitespace-nowrap bg-[#0F2A1D] text-[#E3EED4] shadow-xs cursor-pointer">
                        Semua Kecamatan ({{ count($poskoList) }})
                    </button>
                    @foreach($poskoDistricts as $distName)
                        <button type="button" onclick='setKecamatanFilter(@json($distName))' id="kec-{{ \Illuminate\Support\Str::slug($distName) }}"
                                class="kec-btn px-3 py-1.5 rounded-xl transition-all whitespace-nowrap text-[#375534] hover:bg-[#E3EED4]/50 cursor-pointer">
                            {{ $distName }}
                        </button>
                    @endforeach
                </div>
            </div>

            <!-- Daftar Kartu Posko Evakuasi -->
            <div id="posko-container" class="space-y-3.5">
                @forelse($poskoList as $posko)
                    @php
                        $percentage = $posko['capacity'] > 0 ? round(($posko['occupancy'] / $posko['capacity']) * 100) : 0;
                        $statusLower = strtolower($posko['status']);
                        $isBuka = in_array($statusLower, ['buka', 'aktif'], true);
                        $statusBadgeClass = $isBuka
                            ? 'bg-emerald-100 text-emerald-800 border-emerald-200'
                            : ($statusLower === 'penuh' ? 'bg-red-100 text-red-800 border-red-200' : 'bg-sky-100 text-sky-800 border-sky-200');
                        $barColor = $percentage > 80 ? 'bg-red-500' : ($percentage > 50 ? 'bg-amber-500' : 'bg-emerald-500');
                    @endphp

                    <div class="posko-card bg-white border border-[#AEC3B0]/40 rounded-3xl p-5 shadow-sm hover:shadow-md transition-all space-y-3.5"
                         data-id="{{ $posko['id'] }}"
                         data-name="{{ strtolower($posko['name']) }}"
                         data-district="{{ strtolower($posko['district_name']) }}"
                         data-village="{{ strtolower($posko['village_name']) }}"
                         data-facilities="{{ strtolower(implode(' ', $posko['facilities'])) }}"
                         data-lat="{{ $posko['latitude'] }}"
                         data-lng="{{ $posko['longitude'] }}">
                        
                        <!-- Header Kartu: Nama & Badge Status -->
                        <div class="flex items-start justify-between gap-3">
                            <div class="space-y-1.5">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    @if(!empty($posko['is_official']))
                                        <span class="px-2 py-0.5 rounded-lg bg-[#0F2A1D] text-[#E3EED4] text-[10px] font-extrabold">
                                            Resmi Renkon BPBD
                                        </span>
                                    @endif
                                    <span class="px-2 py-0.5 rounded-lg bg-[#F8FAF9] border border-[#AEC3B0]/50 text-[#375534] text-[10px] font-bold">
                                        {{ $posko['post_category'] }}
                                    </span>
                                </div>
                                <h3 class="text-sm font-extrabold text-[#0F2A1D] leading-snug">{{ $posko['name'] }}</h3>
                                <p class="text-xs text-[#6B9071] flex items-center gap-1.5 flex-wrap font-medium">
                                    <span class="inline-flex items-center gap-1">
                                        <svg class="w-3 h-3 text-[#6B9071] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a2 2 0 01-2.828 0l-4.243-4.243a8 8 0 1111.314 0z"/><circle cx="12" cy="11" r="3"/></svg>
                                        <span>{{ $posko['address'] }}</span>
                                    </span>
                                    <span class="text-slate-300">•</span>
                                    <span class="font-bold text-[#375534]">Moda Akses: {{ $posko['access_mode'] }}</span>
                                </p>
                                <p class="text-[10px] text-slate-500">{{ $posko['source_note'] }}</p>
                            </div>
                            <span class="px-3 py-1 rounded-full text-[11px] font-black uppercase border {{ $statusBadgeClass }} shrink-0">
                                {{ $posko['status'] }}
                            </span>
                        </div>

                        <!-- Kapasitas Tampung & Bar Progress -->
                        <div class="bg-[#F8FAF9] border border-[#AEC3B0]/30 rounded-2xl p-3 space-y-1.5">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-bold text-[#0F2A1D]">Kapasitas Pengungsi:</span>
                                <span class="font-extrabold text-[#0F2A1D]">
                                    <span class="text-[#375534]">{{ $posko['occupancy'] }}</span> / {{ $posko['capacity'] }} Jiwa 
                                    <span class="text-slate-500 text-[11px] font-normal">({{ $percentage }}% Terisi)</span>
                                </span>
                            </div>
                            <!-- Bar Visual -->
                            <div class="w-full bg-slate-200 h-2.5 rounded-full overflow-hidden">
                                <div class="{{ $barColor }} h-full transition-all duration-500 rounded-full" style="width: {{ min(100, $percentage) }}%"></div>
                            </div>
                            <div class="flex items-center justify-between text-[10px] text-slate-500">
                                <span>Tersedia: {{ max(0, $posko['capacity'] - $posko['occupancy']) }} Tempat</span>
                                <span>Maksimal: {{ $posko['capacity'] }} Jiwa</span>
                            </div>
                        </div>

                        <!-- Fasilitas Posko -->
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <span class="text-[11px] font-bold text-[#6B9071] mr-1">Fasilitas:</span>
                            @foreach($posko['facilities'] as $fac)
                                <span class="px-2.5 py-0.5 rounded-lg bg-[#E3EED4] text-[#0F2A1D] border border-[#AEC3B0]/50 text-[10px] font-bold">
                                    ✓ {{ $fac }}
                                </span>
                            @endforeach
                        </div>

                        <!-- Aksi Tombol: Lihat di Peta, Google Maps & Hubungi -->
                        <div class="pt-2 border-t border-[#AEC3B0]/20 flex items-center justify-between gap-2 flex-wrap">
                            <div class="flex items-center gap-2 flex-wrap">
                                <button type="button" 
                                        onclick="focusPoskoMap({{ $posko['id'] }}, {{ $posko['latitude'] }}, {{ $posko['longitude'] }}, '{{ addslashes($posko['name']) }}')"
                                        class="px-3.5 py-1.5 rounded-xl bg-[#0F2A1D] hover:bg-[#375534] text-[#E3EED4] text-xs font-bold transition-all shadow-xs flex items-center gap-1.5 cursor-pointer">
                                    <svg class="w-3.5 h-3.5 text-[#AEC3B0]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                        <circle cx="12" cy="11" r="3"/>
                                    </svg>
                                    <span>Lihat Lokasi di Peta</span>
                                </button>
                                <a href="https://www.google.com/maps/dir/?api=1&destination={{ $posko['latitude'] }},{{ $posko['longitude'] }}&travelmode=driving"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="px-3 py-1.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold transition-all shadow-xs flex items-center gap-1">
                                    <span>🗺️ Rute Google Maps ↗</span>
                                </a>
                                <a href="https://www.google.com/maps/@?api=1&map_action=pano&viewpoint={{ number_format((float) $posko['latitude'], 6, '.', '') }},{{ number_format((float) $posko['longitude'], 6, '.', '') }}"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="px-3 py-1.5 rounded-xl bg-[#375534] hover:bg-[#0F2A1D] text-[#E3EED4] text-xs font-bold transition-all shadow-xs flex items-center gap-1">
                                    <span>👁️ Street View 360° ↗</span>
                                </a>
                            </div>

                            <a href="tel:{{ preg_replace('/[^0-9]/', '', $posko['phone']) }}" 
                               class="px-3 py-1.5 rounded-xl border border-[#AEC3B0]/60 hover:bg-[#E3EED4]/50 text-[#0F2A1D] text-xs font-bold transition-all flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                                </svg>
                                <span>Hubungi: {{ $posko['phone'] }}</span>
                            </a>
                        </div>
                    </div>
                @empty
                    <div class="bg-white border border-[#AEC3B0]/40 rounded-3xl p-8 text-center space-y-2">
                        <h3 class="text-xs font-extrabold text-[#0F2A1D]">Belum Ada Posko Evakuasi Aktif</h3>
                        <p class="text-[11px] text-[#6B9071]">Saat ini belum ada posko evakuasi aktif yang terdaftar di basis data.</p>
                    </div>
                @endforelse

                <!-- State Kosong Jika Pencarian Tidak Ada -->
                <div id="posko-empty" class="hidden bg-white border border-[#AEC3B0]/40 rounded-3xl p-8 text-center space-y-2">
                    <div class="w-10 h-10 rounded-xl bg-[#F8FAF9] text-[#6B9071] mx-auto flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 1010.5 18a7.5 7.5 0 006.15-3.35z"/></svg>
                    </div>
                    <h3 class="text-xs font-extrabold text-[#0F2A1D]">Tidak Ditemukan Posko yang Sesuai</h3>
                    <p class="text-[11px] text-[#6B9071]">Coba gunakan kata kunci pencarian lain atau pilih Semua Kecamatan.</p>
                </div>
            </div>
        </div>

        <!-- ======================================================== -->
        <!-- KOLOM KANAN (lg:col-span-5): KONTAK DARURAT & PETA MINI  -->
        <!-- ======================================================== -->
        <div id="posko-right-pane" class="lg:col-span-5 space-y-4 posko-scroll-pane pb-4">
            
            <!-- Kartu 1: Kontak Darurat 24 Jam Kabupaten Sambas (Nomor Resmi Instansi) -->
            <div class="bg-white border border-[#AEC3B0]/40 rounded-3xl p-5 shadow-sm space-y-3.5">
                <div class="flex items-center justify-between pb-2.5 border-b border-[#AEC3B0]/30">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-xl bg-red-50 border border-red-200 text-red-600 flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-xs font-extrabold text-[#0F2A1D]">Kontak Darurat 24 Jam Sambas</h3>
                            <p class="text-[10px] text-[#6B9071]">Nomor resmi instansi &amp; koordinasi darurat</p>
                        </div>
                    </div>
                    <span class="text-[9px] font-bold px-2.5 py-0.5 rounded-full bg-red-50 text-red-700 border border-red-200">
                        Layanan Resmi
                    </span>
                </div>

                <!-- Daftar Kontak Resmi Instansi -->
                <div class="space-y-2 text-xs">
                    <!-- 1. Pusdalops BPBD Kab. Sambas (Resmi sambas.go.id & Renkon Tabel 6.4) -->
                    <div class="p-3 rounded-2xl bg-[#F8FAF9] border border-[#AEC3B0]/40 flex items-center justify-between gap-2">
                        <div class="space-y-0.5">
                            <span class="font-extrabold text-[#0F2A1D] block">Pusdalops BPBD Kab. Sambas</span>
                            <span class="text-[11px] text-[#375534] font-mono font-bold block">0821-4930-0028 · Darurat 112</span>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <button type="button" onclick="salinNomor('082149300028', this)" class="p-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 transition-colors cursor-pointer" title="Salin Nomor">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1"/></svg>
                            </button>
                            <a href="tel:082149300028" class="px-3 py-2 rounded-xl bg-[#0F2A1D] hover:bg-[#375534] text-[#E3EED4] font-bold text-[11px] transition-all flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                                <span>Panggil</span>
                            </a>
                        </div>
                    </div>

                    <!-- 2. RSUD Sambas (Resmi sambas.go.id) -->
                    <div class="p-3 rounded-2xl bg-[#F8FAF9] border border-[#AEC3B0]/40 flex items-center justify-between gap-2">
                        <div class="space-y-0.5">
                            <span class="font-extrabold text-[#0F2A1D] block">IGD &amp; Informasi RSUD Sambas</span>
                            <span class="text-[11px] text-[#375534] font-mono font-bold block">(0562) 391020</span>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <button type="button" onclick="salinNomor('(0562) 391020', this)" class="p-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 transition-colors cursor-pointer" title="Salin Nomor">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1"/></svg>
                            </button>
                            <a href="tel:0562391020" class="px-3 py-2 rounded-xl bg-[#0F2A1D] hover:bg-[#375534] text-[#E3EED4] font-bold text-[11px] transition-all flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                                <span>Panggil</span>
                            </a>
                        </div>
                    </div>

                    <!-- 3. Pemadam Kebakaran (Damkar / BPKS Sambas) -->
                    <div class="p-3 rounded-2xl bg-[#F8FAF9] border border-[#AEC3B0]/40 flex items-center justify-between gap-2">
                        <div class="space-y-0.5">
                            <span class="font-extrabold text-[#0F2A1D] block">Pemadam Kebakaran (BPKS Sambas)</span>
                            <span class="text-[11px] text-[#375534] font-mono font-bold block">(0562) 391113 · Darurat 113</span>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <button type="button" onclick="salinNomor('(0562) 391113', this)" class="p-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 transition-colors cursor-pointer" title="Salin Nomor">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1"/></svg>
                            </button>
                            <a href="tel:0562391113" class="px-3 py-2 rounded-xl bg-[#0F2A1D] hover:bg-[#375534] text-[#E3EED4] font-bold text-[11px] transition-all flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                                <span>Panggil</span>
                            </a>
                        </div>
                    </div>

                    <!-- 4. Basarnas Pos SAR Sintete (Resmi basarnas.go.id) -->
                    <div class="p-3 rounded-2xl bg-[#F8FAF9] border border-[#AEC3B0]/40 flex items-center justify-between gap-2">
                        <div class="space-y-0.5">
                            <span class="font-extrabold text-[#0F2A1D] block">Basarnas Pos SAR Sintete</span>
                            <span class="text-[11px] text-[#375534] font-mono font-bold block">(0562) 4245906 · SAR 115</span>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <button type="button" onclick="salinNomor('(0562) 4245906', this)" class="p-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 transition-colors cursor-pointer" title="Salin Nomor">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1"/></svg>
                            </button>
                            <a href="tel:05624245906" class="px-3 py-2 rounded-xl bg-[#0F2A1D] hover:bg-[#375534] text-[#E3EED4] font-bold text-[11px] transition-all flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                                <span>Panggil</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Kartu 2: Peta Sebaran Titik Kumpul Aman -->
            <div id="posko-map-card" class="bg-white border border-[#AEC3B0]/40 rounded-3xl p-4 shadow-sm space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-xl bg-[#E3EED4] text-[#0F2A1D] flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/></svg>
                        </div>
                        <div>
                            <h3 class="text-xs font-extrabold text-[#0F2A1D]">Peta Sebaran Multi-Layer &amp; Posko</h3>
                            <p class="text-[10px] text-[#6B9071]">Kerawanan ML, 193 desa, banjir terverifikasi &amp; posko</p>
                        </div>
                    </div>
                    <div class="inline-flex rounded-xl border border-[#AEC3B0]/60 bg-[#F8FAF9] p-0.5 text-[10px] font-bold">
                        <button type="button" data-posko-basemap="osm" onclick="setPoskoBasemap('osm')"
                                class="posko-basemap-btn px-2 py-0.5 rounded-lg bg-[#0F2A1D] text-white cursor-pointer transition-colors">
                            Default
                        </button>
                        <button type="button" data-posko-basemap="satelit" onclick="setPoskoBasemap('satelit')"
                                class="posko-basemap-btn px-2 py-0.5 rounded-lg text-[#0F2A1D] hover:bg-[#E3EED4] cursor-pointer transition-colors">
                            Satelit
                        </button>
                        <button type="button" data-posko-basemap="medan" onclick="setPoskoBasemap('medan')"
                                class="posko-basemap-btn px-2 py-0.5 rounded-lg text-[#0F2A1D] hover:bg-[#E3EED4] cursor-pointer transition-colors">
                            Medan
                        </button>
                    </div>
                </div>

                <!-- Kontrol Toggle Layer -->
                <div class="flex flex-wrap items-center gap-1.5 text-[10px] font-bold">
                    <button type="button" id="btn-posko-kerawanan" onclick="togglePoskoKerawanan()"
                            class="px-2 py-1 rounded-lg border border-[#375534]/30 bg-[#375534] text-white transition-colors cursor-pointer">
                        Kerawanan ML
                    </button>
                    <button type="button" id="btn-posko-villages" onclick="togglePoskoVillages()"
                            class="px-2 py-1 rounded-lg border border-[#0F2A1D]/30 bg-[#0F2A1D] text-white transition-colors cursor-pointer">
                        Desa Banjir
                    </button>
                    <button type="button" id="btn-posko-floods" onclick="togglePoskoFloods()"
                            class="px-2 py-1 rounded-lg border border-purple-700/30 bg-purple-600 text-white transition-colors cursor-pointer">
                        Banjir
                    </button>
                    <button type="button" id="btn-posko-markers" onclick="togglePoskoMarkers()"
                            class="px-2 py-1 rounded-lg border border-sky-700/30 bg-sky-600 text-white transition-colors cursor-pointer">
                        Posko
                    </button>
                    <button type="button" id="btn-posko-districts" onclick="togglePoskoDistricts()"
                            class="px-2 py-1 rounded-lg border border-[#1F2C5D]/30 bg-[#1F2C5D] text-white transition-colors cursor-pointer">
                        Kecamatan
                    </button>
                </div>

                <!-- Kontainer Mini Map (Tinggi 300px) -->
                <div class="rounded-2xl overflow-hidden border border-[#AEC3B0]/40 shadow-inner relative h-[300px]">
                    <div id="posko-map" class="w-full h-full"></div>
                </div>

                <!-- Legenda Ringkas Konsisten -->
                <div class="flex flex-wrap items-center gap-2.5 text-[10px] font-semibold text-[#0F2A1D]">
                    <span class="flex items-center gap-1" title="Penanda desa terdampak banjir BPBD 2017–2025">
                        Pin Banjir (<span id="posko-legend-flood-villages">124</span>):
                        <span class="inline-flex items-center gap-0.5"><span class="w-2 h-2 rounded-full bg-red-600 inline-block"></span>&ge;5th</span>
                        <span class="inline-flex items-center gap-0.5"><span class="w-2 h-2 rounded-full bg-orange-600 inline-block"></span>3–4th</span>
                        <span class="inline-flex items-center gap-0.5"><span class="w-2 h-2 rounded-full bg-yellow-500 inline-block"></span>1–2th</span>
                    </span>
                    <span class="flex items-center gap-1">
                        <span class="w-2.5 h-2.5 rounded-full bg-purple-600 ring-1 ring-purple-300"></span> Banjir (<span id="posko-legend-flood-count">0</span>)
                    </span>
                    <span class="flex items-center gap-1">
                        <span class="w-2.5 h-2.5 rounded-full bg-sky-600"></span> Posko ({{ count($poskoList) }})
                    </span>
                    <span class="flex items-center gap-1">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#1F2C5D]"></span> Kec.
                    </span>
                    <span class="flex items-center gap-1.5 text-[#6B9071]">
                        <span class="inline-flex items-center gap-0.5"><span class="w-2.5 h-2.5 rounded-xs bg-red-500/80"></span> Tinggi</span>
                        <span class="inline-flex items-center gap-0.5"><span class="w-2.5 h-2.5 rounded-xs bg-amber-400/85"></span> Sedang</span>
                        <span class="inline-flex items-center gap-0.5"><span class="w-2.5 h-2.5 rounded-xs bg-emerald-500/80"></span> Rendah</span>
                    </span>
                </div>

                <!-- Info Bar Posko yang Dipilih di Peta -->
                <div id="selected-posko-bar" class="p-2.5 rounded-xl bg-[#E3EED4] border border-[#AEC3B0]/60 text-xs text-[#0F2A1D] flex items-center justify-between">
                    <span id="selected-posko-name" class="font-extrabold truncate">Klik "Lihat di Peta" untuk fokus ke posko</span>
                    <a href="{{ route('public.map') }}" class="text-[10px] font-bold text-[#0F2A1D] hover:underline shrink-0 ml-2">
                        Buka Peta Utama ↗
                    </a>
                </div>
            </div>

        </div>

    </div>

</div>
@endsection

@push('scripts')
<script>
let poskoMap = null;
const poskoMarkers = {};
const poskoFloodMarkers = [];
const poskoDistrictMarkers = [];
const poskoRasterBounds = @json($rasterBounds);
let poskoKerawananVisible = true;
let poskoVillagesVisible = true;
let poskoFloodsVisible = true;
let poskoMarkersVisible = true;
let poskoDistrictsVisible = true;
let currentKecamatan = 'all';

const escPoskoHtml = (s) => String(s ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;');

function syncPoskoMarkerGroup(markers, visible) {
    markers.forEach(m => {
        const el = m.getElement();
        if (el) el.style.display = visible ? '' : 'none';
        if (!visible && m.getPopup()?.isOpen()) m.togglePopup();
    });
}

function setPoskoToggleVisual(id, isActive, activeBg, activeBorder) {
    const btn = document.getElementById(id);
    if (!btn) return;
    btn.classList.toggle(activeBg, isActive);
    btn.classList.toggle(activeBorder, isActive);
    btn.classList.toggle('text-white', isActive);
    btn.classList.toggle('bg-[#F8FAF9]', !isActive);
    btn.classList.toggle('text-[#0F2A1D]', !isActive);
    btn.classList.toggle('border-[#AEC3B0]/50', !isActive);
}

function setPoskoBasemap(mode) {
    if (!poskoMap) return;
    ['osm', 'satelit', 'medan'].forEach(id => {
        if (poskoMap.getLayer(id)) {
            poskoMap.setLayoutProperty(id, 'visibility', id === mode ? 'visible' : 'none');
        }
    });
    document.querySelectorAll('.posko-basemap-btn').forEach(btn => {
        const active = btn.dataset.poskoBasemap === mode;
        btn.classList.toggle('bg-[#0F2A1D]', active);
        btn.classList.toggle('text-white', active);
        btn.classList.toggle('text-[#0F2A1D]', !active);
    });
}

function togglePoskoKerawanan() {
    if (!poskoMap || !poskoMap.getLayer('posko-kerawanan-raster-layer')) return;
    poskoKerawananVisible = !poskoKerawananVisible;
    poskoMap.setLayoutProperty('posko-kerawanan-raster-layer', 'visibility', poskoKerawananVisible ? 'visible' : 'none');
    setPoskoToggleVisual('btn-posko-kerawanan', poskoKerawananVisible, 'bg-[#375534]', 'border-[#375534]/30');
}

function togglePoskoVillages() {
    if (!poskoMap || !poskoMap.getLayer('posko-village-points-circle')) return;
    poskoVillagesVisible = !poskoVillagesVisible;
    poskoMap.setLayoutProperty('posko-village-points-circle', 'visibility', poskoVillagesVisible ? 'visible' : 'none');
    setPoskoToggleVisual('btn-posko-villages', poskoVillagesVisible, 'bg-[#0F2A1D]', 'border-[#0F2A1D]/30');
}

function highlightPoskoVillage(codeAdm4) {
    if (!poskoMap) return;
    const filterExpr = ['==', ['get', 'code_adm4'], String(codeAdm4 || '')];
    ['posko-batas-desa-selected-fill', 'posko-batas-desa-selected-line'].forEach(layerId => {
        if (poskoMap.getLayer(layerId)) {
            poskoMap.setFilter(layerId, filterExpr);
        }
    });
    if (poskoMap.getLayer('posko-village-points-circle')) {
        poskoMap.moveLayer('posko-village-points-circle');
    }
}

function togglePoskoFloods() {
    poskoFloodsVisible = !poskoFloodsVisible;
    syncPoskoMarkerGroup(poskoFloodMarkers, poskoFloodsVisible);
    setPoskoToggleVisual('btn-posko-floods', poskoFloodsVisible, 'bg-purple-600', 'border-purple-700/30');
}

function togglePoskoMarkers() {
    poskoMarkersVisible = !poskoMarkersVisible;
    syncPoskoMarkerGroup(Object.values(poskoMarkers), poskoMarkersVisible);
    setPoskoToggleVisual('btn-posko-markers', poskoMarkersVisible, 'bg-sky-600', 'border-sky-700/30');
}

function togglePoskoDistricts() {
    poskoDistrictsVisible = !poskoDistrictsVisible;
    syncPoskoMarkerGroup(poskoDistrictMarkers, poskoDistrictsVisible);
    setPoskoToggleVisual('btn-posko-districts', poskoDistrictsVisible, 'bg-[#1F2C5D]', 'border-[#1F2C5D]/30');
}

// Data Posko untuk Map
const mapPoskoData = [
    @foreach($poskoList as $p)
        {
            id: {{ $p['id'] }},
            name: {!! json_encode($p['name']) !!},
            lat: {{ $p['latitude'] }},
            lng: {{ $p['longitude'] }},
            capacity: {{ $p['capacity'] }},
            occupancy: {{ $p['occupancy'] }},
            status: "{{ $p['status'] }}",
            address: {!! json_encode($p['address']) !!}
        },
    @endforeach
];

// Salin Nomor Telepon ke Clipboard
function salinNomor(nomor, btn) {
    navigator.clipboard.writeText(nomor).then(() => {
        const originalText = btn.innerHTML;
        btn.innerHTML = '✓';
        btn.classList.add('bg-emerald-100', 'text-emerald-800');
        setTimeout(() => {
            btn.innerHTML = originalText;
            btn.classList.remove('bg-emerald-100', 'text-emerald-800');
        }, 1500);
    });
}

// Inisialisasi Peta Mini Posko Multi-Layer
function initPoskoMap() {
    if (typeof maplibregl === 'undefined') return;

    poskoMap = new maplibregl.Map(SambasMapGuard.getMapOptions({
        container: 'posko-map',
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
                satelit: window.jageSatelliteSourceConfig(),
                medan: {
                    type: 'raster',
                    tiles: ['https://tile.opentopomap.org/{z}/{x}/{y}.png'],
                    tileSize: 256,
                    maxzoom: 17,
                    attribution: '&copy; OpenTopoMap'
                }
            },
            layers: [
                { id: 'osm', type: 'raster', source: 'osm' },
                { id: 'satelit', type: 'raster', source: 'satelit', layout: { visibility: 'none' } },
                { id: 'medan', type: 'raster', source: 'medan', layout: { visibility: 'none' } }
            ]
        },
        center: [109.2500, 1.3000],
        zoom: 9.5,
        maxZoom: 20
    }));
    SambasMapGuard.applyMask(poskoMap);

    poskoMap.addControl(new maplibregl.NavigationControl({ showCompass: false }), 'top-right');

    // Marker Posko Evakuasi (#0284C7 - konsisten lintas role)
    mapPoskoData.forEach(p => {
        const gmapsUrl = `https://www.google.com/maps/dir/?api=1&destination=${p.lat},${p.lng}&travelmode=driving`;
        const svUrl = window.jageStreetViewUrl(p.lat, p.lng);
        const occ = Number(p.occupancy || 0);
        const cap = Math.max(1, Number(p.capacity || 0));
        const pct = Math.min(100, Math.round((occ / cap) * 100));
        const marker = new maplibregl.Marker({ color: '#0284C7' })
            .setLngLat([p.lng, p.lat])
            .setPopup(new maplibregl.Popup({ offset: 22 }).setHTML(
                `<div class="jage-pop">
                    <div class="jage-pop-head">
                        <p class="jage-pop-title">${escPoskoHtml(p.name)}</p>
                        <p class="jage-pop-sub">${escPoskoHtml(p.address)}</p>
                    </div>
                    <div class="jage-pop-stat">
                        <div class="jage-pop-stat-row">
                            <span style="color:#64748B;font-weight:600;">Daya Tampung</span>
                            <span style="color:#0284C7;font-weight:800;">${occ}/${p.capacity} Jiwa</span>
                        </div>
                        <div class="jage-pop-bar"><span style="width:${pct}%;"></span></div>
                    </div>
                    <div class="jage-pop-actions">
                        <a href="${gmapsUrl}" target="_blank" rel="noopener noreferrer" class="jage-pop-btn jage-pop-btn--gmaps">Google Maps ↗</a>
                        <a href="${svUrl}" target="_blank" rel="noopener noreferrer" class="jage-pop-btn jage-pop-btn--sv">Street View ↗</a>
                    </div>
                </div>`
            ))
            .addTo(poskoMap);

        poskoMarkers[p.id] = marker;
    });

    const hoverPopup = new maplibregl.Popup({ closeButton: false, closeOnClick: false, offset: 10 });
    let poskoClickMarker = null;

    poskoMap.on('click', (e) => {
        if (e.originalEvent && e.originalEvent.target && e.originalEvent.target.closest('.maplibregl-marker, .maplibregl-popup')) {
            return;
        }
        const pinHits = poskoMap.getLayer('posko-village-points-circle')
            ? poskoMap.queryRenderedFeatures(e.point, { layers: ['posko-village-points-circle'] })
            : [];
        if (pinHits.length > 0) return;

        const clickLat = Number(e.lngLat.lat);
        const clickLng = Number(e.lngLat.lng);
        if (typeof SambasMapGuard !== 'undefined' && !SambasMapGuard.isPointInSambas(clickLng, clickLat)) {
            if (poskoClickMarker) {
                poskoClickMarker.remove();
                poskoClickMarker = null;
            }
            return;
        }
        if (poskoClickMarker) {
            poskoClickMarker.setLngLat([clickLng, clickLat]);
        } else {
            poskoClickMarker = new maplibregl.Marker({ color: '#0284C7' })
                .setLngLat([clickLng, clickLat])
                .addTo(poskoMap);
        }
        const svUrl = window.jageStreetViewUrl(clickLat, clickLng);
        const gmapsUrl = window.jageGoogleMapsDirUrl(clickLat, clickLng);
        const poskoClickPop = new maplibregl.Popup({ offset: 14 })
            .setLngLat(e.lngLat)
            .setHTML(`
                <div class="jage-pop">
                    <div class="jage-pop-head">
                        <p class="jage-pop-title">Titik Pilihan di Peta</p>
                        <p class="jage-pop-sub" style="font-family:monospace;">${clickLat.toFixed(6)}, ${clickLng.toFixed(6)}</p>
                    </div>
                    <div class="jage-pop-actions">
                        <a href="${gmapsUrl}" target="_blank" rel="noopener noreferrer" class="jage-pop-btn jage-pop-btn--gmaps">Rute Maps ↗</a>
                        <a href="${svUrl}" target="_blank" rel="noopener noreferrer" class="jage-pop-btn jage-pop-btn--sv">Street View ↗</a>
                    </div>
                </div>
            `)
            .addTo(poskoMap);
        poskoClickPop.on('close', () => {
            if (poskoClickMarker) {
                poskoClickMarker.remove();
                poskoClickMarker = null;
            }
        });
    });

    poskoMap.on('load', async () => {
        poskoMap.resize();
        window.registerJageFloodPinIcons(poskoMap);

        if (Array.isArray(poskoRasterBounds) && poskoRasterBounds.length === 4) {
            poskoMap.addSource('posko-kerawanan-raster', {
                type: 'image',
                url: '/data/kerawanan_raster_sambas.png',
                coordinates: poskoRasterBounds
            });
            poskoMap.addLayer({
                id: 'posko-kerawanan-raster-layer',
                type: 'raster',
                source: 'posko-kerawanan-raster',
                paint: { 'raster-opacity': 0.40, 'raster-resampling': 'nearest' }
            });
        }

        try {
            const polyRes = await fetch('/data/batas_desa_kerawanan_sambas.geojson');
            const desaGj = await polyRes.json();
            poskoMap.addSource('posko-batas-desa', { type: 'geojson', data: desaGj });
            poskoMap.addLayer({
                id: 'posko-batas-desa-outline',
                type: 'line',
                source: 'posko-batas-desa',
                paint: { 'line-color': '#0F2A1D', 'line-width': 0.7, 'line-opacity': 0.24 }
            });
            poskoMap.addLayer({
                id: 'posko-batas-desa-selected-fill',
                type: 'fill',
                source: 'posko-batas-desa',
                filter: ['==', ['get', 'code_adm4'], ''],
                paint: { 'fill-color': '#0284C7', 'fill-opacity': 0.14 }
            });
            poskoMap.addLayer({
                id: 'posko-batas-desa-selected-line',
                type: 'line',
                source: 'posko-batas-desa',
                filter: ['==', ['get', 'code_adm4'], ''],
                paint: { 'line-color': '#0EA5E9', 'line-width': 3.0, 'line-opacity': 0.95 }
            });
        } catch (err) {
            console.warn('Gagal memuat batas desa di peta posko:', err);
        }

        try {
            const res = await fetch("{{ route('public.map-data') }}");
            const data = await res.json();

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

            const poskoFloodVillCntEl = document.getElementById('posko-legend-flood-villages');
            if (poskoFloodVillCntEl) poskoFloodVillCntEl.textContent = String(features.length);

            if (features.length && !poskoMap.getSource('posko-village-points')) {
                poskoMap.addSource('posko-village-points', {
                    type: 'geojson',
                    data: { type: 'FeatureCollection', features }
                });
                poskoMap.addLayer(window.jageFloodPinLayerSpec('posko-village-points-circle', 'posko-village-points', poskoVillagesVisible));

                poskoMap.on('mouseenter', 'posko-village-points-circle', (e) => {
                    poskoMap.getCanvas().style.cursor = 'pointer';
                    const f = e.features && e.features[0];
                    if (!f) return;
                    const p = f.properties;
                    hoverPopup
                        .setLngLat(f.geometry.coordinates)
                        .setHTML(`<div style="font-size:11px;font-weight:700;color:#0F2A1D;">Desa ${escPoskoHtml(p.name)}<br><span style="font-weight:500;color:#6B9071;">Kec. ${escPoskoHtml(p.district)} · ${window.jageFloodCategoryLabel(p.hist_count)}</span></div>`)
                        .addTo(poskoMap);
                });
                poskoMap.on('mouseleave', 'posko-village-points-circle', () => {
                    poskoMap.getCanvas().style.cursor = '';
                    hoverPopup.remove();
                });
                poskoMap.on('click', 'posko-village-points-circle', (e) => {
                    if (e.originalEvent && e.originalEvent.target && e.originalEvent.target.closest('.maplibregl-marker, .maplibregl-popup')) {
                        return;
                    }
                    const f = e.features && e.features[0];
                    if (!f) return;
                    const p = f.properties;
                    const coords = f.geometry.coordinates;
                    const svUrl = window.jageStreetViewUrl(coords[1], coords[0]);
                    highlightPoskoVillage(p.code_adm4 || '');
                    new maplibregl.Popup({ offset: 16 })
                        .setLngLat(coords)
                        .setHTML(`
                            <div class="jage-pop">
                                <div class="jage-pop-head">
                                    <p class="jage-pop-title">Desa ${escPoskoHtml(p.name)}</p>
                                    <p class="jage-pop-sub">Kec. ${escPoskoHtml(p.district)}, Sambas</p>
                                </div>
                                <div class="jage-pop-stat" style="display:flex;flex-direction:column;gap:4px;">
                                    <div class="jage-pop-stat-row">
                                        <span style="color:#64748B;font-weight:600;">Riwayat</span>
                                        <span style="color:#0F172A;font-weight:700;text-align:right;">${window.jageFloodCategoryLabel(p.hist_count)}</span>
                                    </div>
                                    <div class="jage-pop-stat-row">
                                        <span style="color:#64748B;font-weight:600;">Kerawanan ML</span>
                                        <span style="color:#0F172A;font-weight:800;">${escPoskoHtml(String(p.ml).toUpperCase())} (${escPoskoHtml(p.score)})</span>
                                    </div>
                                </div>
                                <div class="jage-pop-actions">
                                    <a href="/?village_id=${p.id}" class="jage-pop-btn jage-pop-btn--gmaps">Peta Utama ↗</a>
                                    <a href="${svUrl}" target="_blank" rel="noopener noreferrer" class="jage-pop-btn jage-pop-btn--sv">Street View ↗</a>
                                </div>
                            </div>
                        `)
                        .addTo(poskoMap);
                });
            }

            if (poskoMap.getLayer('posko-village-points-circle')) {
                poskoMap.moveLayer('posko-village-points-circle');
            }

            const verifiedReports = data.verified_reports || [];
            const floodCntEl = document.getElementById('posko-legend-flood-count');
            if (floodCntEl) floodCntEl.textContent = String(verifiedReports.length);
            verifiedReports.forEach(r => {
                const m = new maplibregl.Marker({ color: '#9333EA' })
                    .setLngLat([r.longitude, r.latitude])
                    .setPopup(new maplibregl.Popup({ offset: 20 }).setHTML(`
                        <div style="font-size:11.5px;line-height:1.45;">
                            <strong style="color:#0F2A1D;">Desa ${escPoskoHtml(r.village_name)}</strong><br>
                            <span style="color:#9333EA;font-weight:700;">Banjir Terverifikasi · ${escPoskoHtml(r.water_level_label)}</span><br>
                            <small style="color:#6B9071;">Kode: ${escPoskoHtml(r.report_code ?? '-')}</small>
                        </div>
                    `))
                    .addTo(poskoMap);
                poskoFloodMarkers.push(m);
            });

            (data.districts || []).forEach(d => {
                const distEl = document.createElement('div');
                distEl.className = 'w-5 h-5 rounded-full bg-[#1F2C5D] border-2 border-white shadow-md flex items-center justify-center text-white cursor-pointer';
                distEl.title = `Kec. ${d.name}`;
                distEl.innerHTML = '<svg class="w-3 h-3 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6"/></svg>';
                const capHtml = d.capital_name ? `<div style="color:#375534;font-size:10.5px;font-weight:700;">Ibu Kota: ${escPoskoHtml(d.capital_name)}</div>` : '';
                const m = new maplibregl.Marker({ element: distEl })
                    .setLngLat([d.longitude, d.latitude])
                    .setPopup(new maplibregl.Popup({ offset: 14 }).setHTML(`
                        <div style="font-size:11.5px;">
                            <strong style="color:#1F2C5D;">Kec. ${escPoskoHtml(d.name)}</strong>
                            ${capHtml}
                            <span style="color:#6B9071;font-size:10.5px;">${Number(d.villages_count || 0)} Desa Terdaftar</span>
                        </div>
                    `))
                    .addTo(poskoMap);
                poskoDistrictMarkers.push(m);
            });
        } catch (err) {
            console.warn('Gagal memuat layer peta posko:', err);
        }
    });
}

// Fokus Peta ke Posko Tertentu
function focusPoskoMap(id, lat, lng, name) {
    if (poskoMap) {
        if (!poskoMarkersVisible) {
            togglePoskoMarkers();
        }
        // Tutup popup lain yang masih terbuka
        Object.values(poskoMarkers).forEach(m => {
            if (m.getPopup()?.isOpen()) m.togglePopup();
        });

        poskoMap.flyTo({
            center: [lng, lat],
            zoom: 14,
            speed: 1.2
        });

        if (poskoMarkers[id]) {
            poskoMarkers[id].togglePopup();
        }

        const barName = document.getElementById('selected-posko-name');
        if (barName) barName.textContent = name;

        const rightPane = document.getElementById('posko-right-pane');
        const mapCard = document.getElementById('posko-map-card');
        if (rightPane && mapCard && window.innerWidth >= 1024) {
            rightPane.scrollTo({ top: mapCard.offsetTop - 8, behavior: 'smooth' });
        } else if (mapCard) {
            mapCard.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
    }
}

// Filter Kecamatan
function setKecamatanFilter(kec) {
    currentKecamatan = kec;

    // Update style tab filter
    document.querySelectorAll('.kec-btn').forEach(btn => {
        btn.className = 'kec-btn px-3 py-1.5 rounded-xl transition-all whitespace-nowrap text-[#375534] hover:bg-[#E3EED4]/50 cursor-pointer';
    });

    const slug = kec === 'all' ? 'all' : kec.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
    const activeBtn = document.getElementById(`kec-${slug}`);
    if (activeBtn) {
        activeBtn.className = 'kec-btn px-3 py-1.5 rounded-xl transition-all whitespace-nowrap bg-[#0F2A1D] text-[#E3EED4] shadow-xs cursor-pointer';
    }

    filterPosko();
}

// Filter Gabungan (Kecamatan + Pencarian Teks)
function filterPosko() {
    const searchVal = document.getElementById('posko-search').value.toLowerCase().trim();
    const cards = document.querySelectorAll('.posko-card');
    let visibleCount = 0;

    cards.forEach(card => {
        const name = card.dataset.name;
        const district = card.dataset.district;
        const village = card.dataset.village;
        const facilities = card.dataset.facilities;

        const matchKec = (currentKecamatan === 'all') || (district === currentKecamatan.toLowerCase());
        const matchSearch = !searchVal || name.includes(searchVal) || district.includes(searchVal) || village.includes(searchVal) || facilities.includes(searchVal);

        if (matchKec && matchSearch) {
            card.classList.remove('hidden');
            visibleCount++;
        } else {
            card.classList.add('hidden');
        }
    });

    const emptyBox = document.getElementById('posko-empty');
    if (emptyBox) {
        if (visibleCount === 0) {
            emptyBox.classList.remove('hidden');
        } else {
            emptyBox.classList.add('hidden');
        }
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const poskoSearch = document.getElementById('posko-search');
    if (poskoSearch) poskoSearch.value = '';
    initPoskoMap();
});

window.addEventListener('pageshow', () => {
    const poskoSearch = document.getElementById('posko-search');
    if (poskoSearch && poskoSearch.value !== '') {
        poskoSearch.value = '';
        filterPosko();
    }
});
</script>
@endpush
