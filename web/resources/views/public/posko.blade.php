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
        }
    }
</style>
@endpush

@section('content')
<div class="space-y-4 w-full">

    <!-- 1. TOP HEADER BAR: FULL WIDTH & ELEGAN -->
    <header class="bg-white border border-[#E5E9F0] rounded-2xl px-4 py-3 shadow-2xs flex items-center justify-between gap-3">
        <!-- Sisi Kiri: Judul & Subjudul -->
        <div class="flex items-center gap-3 min-w-0">
            <div class="w-9 h-9 rounded-xl bg-[#FFF3E8] border border-[#FDBA74]/70 text-[#EA580C] flex items-center justify-center font-extrabold shadow-inner shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                </svg>
            </div>
            <div class="min-w-0">
                <h1 class="text-sm md:text-base font-extrabold text-[#162A45] tracking-tight leading-tight truncate">Info Posko & Evakuasi Kabupaten Sambas</h1>
                <p class="text-[11px] text-[#5A6B82] font-medium leading-snug mt-0.5 truncate">Pusat Komando Titik Kumpul Aman & Penampungan Darurat Warga Terdampak Banjir</p>
            </div>
        </div>

        <!-- Sisi Kanan: Status Siaga 24 Jam & Profil -->
        <div class="flex items-center gap-2 shrink-0">
            <div class="flex items-center gap-2 px-3 py-1.5 rounded-xl bg-[#F5F7FA] border border-[#DCE3EC] text-[#162A45]">
                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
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
            @php
                $poskoDistricts = collect($poskoList)->pluck('district_name')->filter()->unique()->sort()->values();
                $poskoCountsByVillage = collect($poskoList)->groupBy(fn ($p) => strtolower((string) ($p['village_name'] ?? '')) . '|' . strtolower((string) ($p['district_name'] ?? '')))->map->count();
                $villageSearchCatalog = collect($districts ?? [])->flatMap(function ($d) use ($poskoCountsByVillage) {
                    $distName = (string) ($d->name ?? '');
                    return collect($d->villages ?? [])->map(function ($v) use ($distName, $poskoCountsByVillage) {
                        $vName = (string) ($v->name ?? '');
                        $key = strtolower($vName) . '|' . strtolower($distName);
                        return [
                            'id' => (int) $v->id,
                            'name' => $vName,
                            'district' => $distName,
                            'lat' => $v->latitude !== null ? (float) $v->latitude : null,
                            'lng' => $v->longitude !== null ? (float) $v->longitude : null,
                            'posko_count' => (int) ($poskoCountsByVillage[$key] ?? 0),
                        ];
                    });
                })->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values();

                $poskoSearchCatalog = collect($poskoList)->map(fn ($p) => [
                    'id' => (int) $p['id'],
                    'name' => (string) $p['name'],
                    'village' => (string) $p['village_name'],
                    'district' => (string) $p['district_name'],
                    'lat' => (float) $p['latitude'],
                    'lng' => (float) $p['longitude'],
                ])->values();
            @endphp
            <div class="bg-white border border-[#E5E9F0] rounded-3xl p-3.5 shadow-sm space-y-3 relative z-30">
                <!-- Input Pencarian + Autocomplete Desa & Posko -->
                <div class="relative" id="posko-search-wrap">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-[#5A6B82]">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>
                    <input type="text"
                           id="posko-search"
                           autocomplete="off"
                           role="combobox"
                           aria-autocomplete="list"
                           aria-expanded="false"
                           aria-controls="posko-search-suggestions"
                           onfocus="openPoskoSuggestions()"
                           oninput="onPoskoSearchInput()"
                           onkeydown="handlePoskoSearchKey(event)"
                           placeholder="Cari desa, kecamatan, nama posko, atau fasilitas..."
                           class="w-full pl-10 pr-9 py-2.5 rounded-xl border border-[#DCE3EC] bg-[#F8F9FB] text-xs font-semibold text-[#162A45] placeholder:text-slate-400 hover:border-[#5A6B82] focus:bg-white focus:ring-2 focus:ring-[#F26513]/30 focus:border-[#F26513] transition-all outline-none">
                    <button type="button"
                            id="posko-search-clear"
                            onclick="clearPoskoSearch()"
                            aria-label="Hapus pencarian"
                            class="hidden absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-[#162A45] cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>

                    <div id="posko-search-suggestions"
                         role="listbox"
                         class="hidden absolute left-0 right-0 top-full mt-1.5 bg-white border border-[#DCE3EC] rounded-2xl shadow-xl overflow-hidden max-h-72 overflow-y-auto z-40 divide-y divide-slate-100"></div>
                </div>

                <!-- Tombol Filter Cepat Kecamatan (Swipeable Horizontal Mobile, Wrap Desktop) -->
                <div class="flex items-center gap-1.5 overflow-x-auto [&::-webkit-scrollbar]:hidden [scrollbar-width:none] pb-0.5 sm:flex-wrap sm:overflow-visible sm:pb-0 text-xs font-bold select-none">
                    <button type="button" onclick="setKecamatanFilter('all')" id="kec-all"
                            class="kec-btn shrink-0 px-3 py-1.5 rounded-xl transition-all whitespace-nowrap bg-[#162A45] text-white shadow-xs cursor-pointer">
                        Semua Kecamatan ({{ count($poskoList) }})
                    </button>
                    @foreach($poskoDistricts as $distName)
                        <button type="button" onclick='setKecamatanFilter(@json($distName))' id="kec-{{ \Illuminate\Support\Str::slug($distName) }}"
                                class="kec-btn shrink-0 px-3 py-1.5 rounded-xl transition-all whitespace-nowrap bg-[#F5F7FA] text-[#5A6B82] hover:bg-[#FFF3E8] hover:text-[#EA580C] cursor-pointer">
                            {{ $distName }}
                        </button>
                    @endforeach
                </div>
            </div>

            <div id="posko-village-context" class="hidden rounded-2xl border border-[#FDBA74]/70 bg-[#FFF7F2] px-4 py-2.5 text-xs text-[#162A45] flex items-center justify-between gap-2">
                <p id="posko-village-context-text" class="leading-snug"></p>
                <button type="button" onclick="clearPoskoSearch()" class="px-2.5 py-1 rounded-lg bg-white border border-[#DCE3EC] hover:bg-[#F5F7FA] text-[11px] font-bold text-[#162A45] shrink-0 cursor-pointer">Reset</button>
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

                    <div class="posko-card bg-white border border-[#E5E9F0] rounded-3xl p-5 shadow-sm hover:shadow-md transition-all space-y-3.5"
                         data-id="{{ $posko['id'] }}"
                         data-name="{{ strtolower($posko['name']) }}"
                         data-district="{{ strtolower($posko['district_name']) }}"
                         data-village="{{ strtolower($posko['village_name']) }}"
                         data-address="{{ strtolower($posko['address']) }}"
                         data-facilities="{{ strtolower(implode(' ', $posko['facilities'])) }}"
                         data-lat="{{ $posko['latitude'] }}"
                         data-lng="{{ $posko['longitude'] }}">
                        <!-- Header Kartu: Baris Badge & Status Full-Width + Identitas Posko -->
                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-1.5 flex-wrap min-w-0">
                                    @if(!empty($posko['is_official']))
                                        <span class="px-2 py-0.5 rounded-lg bg-[#FFF3E8] border border-[#FDBA74]/70 text-[#EA580C] text-[10.5px] sm:text-[11px] font-extrabold whitespace-nowrap">
                                            Resmi Renkon BPBD
                                        </span>
                                    @endif
                                    <span class="px-2 py-0.5 rounded-lg bg-[#F5F7FA] border border-[#DCE3EC] text-[#5A6B82] text-[10.5px] sm:text-[11px] font-bold whitespace-nowrap">
                                        {{ $posko['post_category'] }}
                                    </span>
                                </div>
                                <span class="px-2.5 sm:px-3 py-0.5 sm:py-1 rounded-full text-[10.5px] sm:text-[11px] font-black uppercase border {{ $statusBadgeClass }} shrink-0">
                                    {{ $posko['status'] }}
                                </span>
                            </div>

                            <h3 class="text-sm font-extrabold text-[#162A45] leading-snug">{{ $posko['name'] }}</h3>

                            <div class="text-xs text-[#5A6B82] flex flex-col sm:flex-row sm:items-center sm:flex-wrap gap-y-0.5 sm:gap-x-1.5 font-medium">
                                <span class="inline-flex items-start sm:items-center gap-1 min-w-0">
                                    <svg class="w-3.5 h-3.5 text-[#5A6B82] shrink-0 mt-0.5 sm:mt-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a2 2 0 01-2.828 0l-4.243-4.243a8 8 0 1111.314 0z"/><circle cx="12" cy="11" r="3"/></svg>
                                    <span>
                                        {{ $posko['address'] }}
                                        @if(! \Illuminate\Support\Str::contains(strtolower((string) $posko['address']), strtolower((string) $posko['village_name'])))
                                            <span class="text-[#162A45] font-semibold">· Desa {{ $posko['village_name'] }}, Kec. {{ $posko['district_name'] }}</span>
                                        @endif
                                    </span>
                                </span>
                                <span class="hidden sm:inline text-slate-300">•</span>
                                <span class="text-[11px] sm:text-xs font-bold text-[#162A45]">Moda Akses: <span class="font-semibold text-[#5A6B82] sm:text-[#162A45]">{{ $posko['access_mode'] }}</span></span>
                            </div>
                            @if(!empty($posko['source_note']))
                                <p class="text-[11px] text-[#5A6B82]">{{ $posko['source_note'] }}</p>
                            @endif
                        </div>

                        <!-- Kapasitas Tampung & Bar Progress -->
                        <div class="bg-[#F8F9FB] border border-[#E5E9F0] rounded-2xl p-3 space-y-1.5">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-bold text-[#162A45]">Kapasitas Pengungsi:</span>
                                <span class="font-extrabold text-[#162A45]">
                                    <span class="text-[#162A45]">{{ $posko['occupancy'] }}</span> / {{ $posko['capacity'] }} Jiwa
                                    <span class="text-[#5A6B82] text-[11px] font-normal">({{ $percentage }}% Terisi)</span>
                                </span>
                            </div>
                            <!-- Bar Visual -->
                            <div class="w-full bg-slate-200 h-2.5 rounded-full overflow-hidden">
                                <div class="{{ $barColor }} h-full transition-all duration-500 rounded-full" style="width: {{ min(100, $percentage) }}%"></div>
                            </div>
                            <div class="flex items-center justify-between text-[11px] text-[#5A6B82]">
                                <span>Tersedia: {{ max(0, $posko['capacity'] - $posko['occupancy']) }} Tempat</span>
                                <span>Maksimal: {{ $posko['capacity'] }} Jiwa</span>
                            </div>
                        </div>

                        <!-- Fasilitas Posko -->
                        <div class="space-y-1.5">
                            <span class="block text-[11px] font-bold text-[#5A6B82]">Fasilitas Posko</span>
                            <div class="flex flex-wrap items-center gap-1.5 w-full">
                                @foreach($posko['facilities'] as $fac)
                                    <span class="flex-auto inline-flex items-center justify-center gap-1 px-2.5 py-1 rounded-lg bg-[#F5F7FA] text-[#162A45] border border-[#DCE3EC] text-[10.5px] sm:text-[11px] font-bold whitespace-nowrap">
                                        <svg class="w-3 h-3 text-[#EA580C] shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                        <span>{{ $fac }}</span>
                                    </span>
                                @endforeach
                            </div>
                        </div>

                        <!-- Aksi Tombol: Lihat di Peta, Google Maps & Hubungi -->
                        <div class="pt-2.5 border-t border-[#E5E9F0] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                            <div class="grid grid-cols-2 sm:flex sm:items-center gap-1.5 sm:flex-wrap w-full sm:w-auto">
                                <button type="button" 
                                        onclick="focusPoskoMap({{ $posko['id'] }}, {{ $posko['latitude'] }}, {{ $posko['longitude'] }}, '{{ addslashes($posko['name']) }}')"
                                        class="col-span-2 sm:col-span-1 w-full sm:w-auto px-3 py-1.5 rounded-xl bg-[#162A45] hover:bg-[#1E3A5F] text-white text-[11.5px] font-bold transition-all shadow-2xs flex items-center justify-center gap-1.5 cursor-pointer whitespace-nowrap">
                                    <svg class="w-3.5 h-3.5 text-[#FDBA74] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                        <circle cx="12" cy="11" r="3"/>
                                    </svg>
                                    <span>Lihat Lokasi di Peta</span>
                                </button>
                                <a href="https://www.google.com/maps/dir/?api=1&destination={{ $posko['latitude'] }},{{ $posko['longitude'] }}&travelmode=driving&dir_action=navigate"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="w-full sm:w-auto px-2 sm:px-2.5 py-1.5 rounded-xl bg-[#FFF3E8] hover:bg-[#FFE6CE] text-[#EA580C] border border-[#FDBA74]/70 text-[11px] font-bold transition-all flex items-center justify-center gap-1 whitespace-nowrap">
                                    <span>Rute Google Maps ↗</span>
                                </a>
                                <a href="https://www.google.com/maps/search/?api=1&query={{ number_format((float) $posko['latitude'], 6, '.', '') }},{{ number_format((float) $posko['longitude'], 6, '.', '') }}"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="w-full sm:w-auto px-2 sm:px-2.5 py-1.5 rounded-xl bg-white hover:bg-[#F5F7FA] text-[#162A45] border border-[#DCE3EC] text-[11px] font-bold transition-all flex items-center justify-center gap-1 whitespace-nowrap">
                                    <span>Lokasi &amp; 360° ↗</span>
                                </a>
                            </div>

                            <a href="tel:{{ preg_replace('/[^0-9]/', '', $posko['phone']) }}" 
                               class="w-full sm:w-auto px-2.5 py-1.5 rounded-xl border border-[#DCE3EC] hover:bg-[#F5F7FA] text-[#162A45] text-[11.5px] font-bold transition-all flex items-center justify-center gap-1.5 whitespace-nowrap shrink-0">
                                <svg class="w-3.5 h-3.5 text-emerald-700 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                                </svg>
                                <span>Hubungi: {{ $posko['phone'] }}</span>
                            </a>
                        </div>
                    </div>
                @empty
                    <div class="bg-white border border-[#E5E9F0] rounded-3xl p-8 text-center space-y-2.5">
                        <div class="w-10 h-10 rounded-xl bg-[#F5F7FA] border border-[#DCE3EC] text-[#5A6B82] mx-auto flex items-center justify-center">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                        </div>
                        <h3 class="text-xs font-extrabold text-[#162A45]">Belum Ada Posko Evakuasi Aktif</h3>
                        <p class="text-[11px] text-[#5A6B82]">Saat ini belum ada posko evakuasi aktif yang terdaftar di basis data.</p>
                    </div>
                @endforelse

                <!-- State Kosong Jika Pencarian Tidak Ada -->
                <div id="posko-empty" class="hidden bg-white border border-[#E5E9F0] rounded-3xl p-8 text-center space-y-3">
                    <div class="w-11 h-11 rounded-2xl bg-[#FFF3E8] border border-[#FDBA74]/70 text-[#EA580C] mx-auto flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
                    </div>
                    <div class="space-y-1">
                        <h3 class="text-sm font-extrabold text-[#162A45]">Tidak Ditemukan Posko yang Sesuai</h3>
                        <p class="text-xs text-[#5A6B82]">Coba ubah kata kunci pencarian atau tampilkan kembali posko di semua kecamatan.</p>
                    </div>
                    <button type="button"
                            onclick="resetPoskoFilter()"
                            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#162A45] hover:bg-[#1E3A5F] text-white text-xs font-bold transition-colors shadow-2xs cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                        </svg>
                        <span>Reset Filter</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- ======================================================== -->
        <!-- KOLOM KANAN (lg:col-span-5): KONTAK DARURAT & PETA MINI  -->
        <!-- ======================================================== -->
        <div id="posko-right-pane" class="lg:col-span-5 space-y-4 posko-scroll-pane pb-4">
            
            <!-- Kartu 1: Kontak Darurat 24 Jam Kabupaten Sambas (Nomor Resmi Instansi) -->
            <div class="bg-white border border-[#E5E9F0] rounded-3xl p-5 shadow-sm space-y-3.5">
                <div class="flex items-center justify-between pb-2.5 border-b border-[#E5E9F0]">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-xl bg-red-50 border border-red-200 text-red-600 flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-xs font-extrabold text-[#162A45]">Kontak Darurat 24 Jam Sambas</h3>
                            <p class="text-[11px] text-[#5A6B82]">Nomor resmi instansi &amp; koordinasi darurat</p>
                        </div>
                    </div>
                    <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-red-50 text-red-700 border border-red-200 shrink-0">
                        Layanan Resmi
                    </span>
                </div>

                <!-- Daftar Kontak Resmi Instansi -->
                <div class="space-y-2 text-xs">
                    <!-- 1. Pusdalops BPBD Kab. Sambas (Resmi sambas.go.id & Renkon Tabel 6.4) -->
                    <div class="p-3 rounded-2xl bg-[#F8F9FB] border border-[#E5E9F0] flex items-center justify-between gap-2">
                        <div class="space-y-0.5">
                            <span class="font-extrabold text-[#162A45] block">Pusdalops BPBD Kab. Sambas</span>
                            <span class="text-[11px] text-[#5A6B82] font-mono font-bold block">0821-4930-0028 · Darurat 112</span>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <button type="button" onclick="salinNomor('082149300028', this)" class="p-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 transition-colors cursor-pointer" title="Salin Nomor">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1"/></svg>
                            </button>
                            <a href="tel:082149300028" class="px-3 py-2 rounded-xl bg-[#162A45] hover:bg-[#1E3A5F] text-white font-bold text-[11px] transition-all flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                                <span>Panggil</span>
                            </a>
                        </div>
                    </div>

                    <!-- 2. RSUD Sambas (Resmi sambas.go.id) -->
                    <div class="p-3 rounded-2xl bg-[#F8F9FB] border border-[#E5E9F0] flex items-center justify-between gap-2">
                        <div class="space-y-0.5">
                            <span class="font-extrabold text-[#162A45] block">IGD &amp; Informasi RSUD Sambas</span>
                            <span class="text-[11px] text-[#5A6B82] font-mono font-bold block">(0562) 391020</span>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <button type="button" onclick="salinNomor('(0562) 391020', this)" class="p-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 transition-colors cursor-pointer" title="Salin Nomor">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1"/></svg>
                            </button>
                            <a href="tel:0562391020" class="px-3 py-2 rounded-xl bg-[#162A45] hover:bg-[#1E3A5F] text-white font-bold text-[11px] transition-all flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                                <span>Panggil</span>
                            </a>
                        </div>
                    </div>

                    <!-- 3. Pemadam Kebakaran (Damkar / BPKS Sambas) -->
                    <div class="p-3 rounded-2xl bg-[#F8F9FB] border border-[#E5E9F0] flex items-center justify-between gap-2">
                        <div class="space-y-0.5">
                            <span class="font-extrabold text-[#162A45] block">Pemadam Kebakaran (BPKS Sambas)</span>
                            <span class="text-[11px] text-[#5A6B82] font-mono font-bold block">(0562) 391113 · Darurat 113</span>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <button type="button" onclick="salinNomor('(0562) 391113', this)" class="p-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 transition-colors cursor-pointer" title="Salin Nomor">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1"/></svg>
                            </button>
                            <a href="tel:0562391113" class="px-3 py-2 rounded-xl bg-[#162A45] hover:bg-[#1E3A5F] text-white font-bold text-[11px] transition-all flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                                <span>Panggil</span>
                            </a>
                        </div>
                    </div>

                    <!-- 4. Basarnas Pos SAR Sintete (Resmi basarnas.go.id) -->
                    <div class="p-3 rounded-2xl bg-[#F8F9FB] border border-[#E5E9F0] flex items-center justify-between gap-2">
                        <div class="space-y-0.5">
                            <span class="font-extrabold text-[#162A45] block">Basarnas Pos SAR Sintete</span>
                            <span class="text-[11px] text-[#5A6B82] font-mono font-bold block">(0562) 4245906 · SAR 115</span>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <button type="button" onclick="salinNomor('(0562) 4245906', this)" class="p-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 transition-colors cursor-pointer" title="Salin Nomor">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1"/></svg>
                            </button>
                            <a href="tel:05624245906" class="px-3 py-2 rounded-xl bg-[#162A45] hover:bg-[#1E3A5F] text-white font-bold text-[11px] transition-all flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                                <span>Panggil</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Kartu 2: Peta Sebaran Titik Kumpul Aman -->
            <div id="posko-map-card" class="bg-white border border-[#E5E9F0] rounded-3xl p-4 shadow-sm space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-xl bg-[#FFF3E8] border border-[#FDBA74]/70 text-[#EA580C] flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/></svg>
                        </div>
                        <div>
                            <h3 class="text-xs font-extrabold text-[#162A45]">Peta Kerawanan Banjir &amp; Posko</h3>
                            <p class="text-[11px] text-[#5A6B82]">Kerawanan banjir &amp; sebaran titik posko evakuasi</p>
                        </div>
                    </div>
                    <div class="inline-flex rounded-xl border border-[#DCE3EC] bg-[#F8F9FB] p-0.5 text-[11px] font-bold">
                        <button type="button" data-posko-basemap="osm" onclick="setPoskoBasemap('osm')"
                                class="posko-basemap-btn px-2 py-0.5 rounded-lg bg-[#162A45] text-white cursor-pointer transition-colors">
                            Default
                        </button>
                        <button type="button" data-posko-basemap="satelit" onclick="setPoskoBasemap('satelit')"
                                class="posko-basemap-btn px-2 py-0.5 rounded-lg text-[#162A45] hover:bg-[#FFF3E8] cursor-pointer transition-colors">
                            Satelit
                        </button>
                    </div>
                </div>

                <!-- Kontrol Toggle Layer (Khusus Kerawanan Banjir & Posko) -->
                <div class="flex flex-wrap items-center gap-1.5 text-[11px] font-bold">
                    <button type="button" id="btn-posko-kerawanan" onclick="togglePoskoKerawanan()"
                            class="px-2.5 py-1 rounded-lg border border-[#DCE3EC] bg-[#F8F9FB] text-[#162A45] transition-colors cursor-pointer">
                        Kerawanan Banjir
                    </button>
                    <button type="button" id="btn-posko-markers" onclick="togglePoskoMarkers()"
                            class="px-2.5 py-1 rounded-lg border border-sky-700/30 bg-sky-600 text-white transition-colors cursor-pointer">
                        Posko
                    </button>
                </div>

                <!-- Kontainer Mini Map (Tinggi Responsif Berbasis dvh) -->
                <div class="rounded-2xl overflow-hidden border border-[#E5E9F0] shadow-inner relative h-[42dvh] min-h-[260px] md:h-[340px]">
                    <div id="posko-map" class="w-full h-full"></div>
                </div>

                <!-- Legenda Ringkas Kerawanan Banjir & Posko -->
                <div class="bg-[#F8F9FB] border border-[#E5E9F0] rounded-2xl p-2.5 space-y-2">
                    <div class="flex flex-wrap items-center gap-1.5 text-[11px] font-semibold text-[#162A45]">
                        <span class="flex-auto sm:flex-initial inline-flex items-center justify-center sm:justify-start gap-1.5 px-2.5 py-1 rounded-lg bg-white border border-[#E5E9F0] whitespace-nowrap">
                            <span class="w-2.5 h-2.5 rounded-full bg-sky-600 shrink-0"></span>
                            <span>Posko ({{ count($poskoList) }})</span>
                        </span>
                        <span class="flex-auto sm:flex-initial inline-flex flex-wrap items-center justify-center sm:justify-start gap-1.5 px-2.5 py-1 rounded-lg bg-white border border-[#E5E9F0] text-[#5A6B82]">
                            <span>Kerawanan:</span>
                            <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-xs bg-red-500/80"></span> Tinggi</span>
                            <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-xs bg-amber-400/85"></span> Sedang</span>
                            <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-xs bg-emerald-500/80"></span> Rendah</span>
                        </span>
                    </div>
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

                <!-- Info Bar Posko yang Dipilih di Peta -->
                <div id="selected-posko-bar" class="p-2.5 rounded-xl bg-[#F5F7FA] border border-[#DCE3EC] text-xs text-[#162A45] flex items-center justify-between">
                    <span id="selected-posko-name" class="font-extrabold truncate">Klik "Lihat di Peta" untuk fokus ke posko</span>
                    <a href="{{ route('public.map') }}" class="text-[11px] font-bold text-[#EA580C] hover:underline shrink-0 ml-2">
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
const poskoRasterBounds = @json($rasterBounds);
let poskoKerawananVisible = false;
let poskoMarkersVisible = true;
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
    btn.classList.toggle('bg-[#F8F9FB]', !isActive);
    btn.classList.toggle('text-[#162A45]', !isActive);
    btn.classList.toggle('border-[#DCE3EC]', !isActive);
}

function setPoskoBasemap(mode) {
    if (!poskoMap) return;
    ['osm', 'satelit'].forEach(id => {
        if (poskoMap.getLayer(id)) {
            poskoMap.setLayoutProperty(id, 'visibility', id === mode ? 'visible' : 'none');
        }
    });
    document.querySelectorAll('.posko-basemap-btn').forEach(btn => {
        const active = btn.dataset.poskoBasemap === mode;
        btn.classList.toggle('bg-[#162A45]', active);
        btn.classList.toggle('text-white', active);
        btn.classList.toggle('text-[#162A45]', !active);
    });
}

function togglePoskoKerawanan() {
    if (!poskoMap || !poskoMap.getLayer('posko-kerawanan-raster-layer')) return;
    poskoKerawananVisible = !poskoKerawananVisible;
    poskoMap.setLayoutProperty('posko-kerawanan-raster-layer', 'visibility', poskoKerawananVisible ? 'visible' : 'none');
    setPoskoToggleVisual('btn-posko-kerawanan', poskoKerawananVisible, 'bg-[#162A45]', 'border-[#162A45]/30');
}

function togglePoskoMarkers() {
    poskoMarkersVisible = !poskoMarkersVisible;
    syncPoskoMarkerGroup(Object.values(poskoMarkers), poskoMarkersVisible);
    setPoskoToggleVisual('btn-posko-markers', poskoMarkersVisible, 'bg-sky-600', 'border-sky-700/30');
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
        btn.innerHTML = '<svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>';
        btn.classList.add('bg-emerald-100', 'text-emerald-800');
        if (typeof window.jageToast === 'function') {
            window.jageToast(`Nomor ${nomor} disalin ke papan klip.`, 'success');
        }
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
                satelit: window.jageSatelliteSourceConfig()
            },
            layers: [
                { id: 'osm', type: 'raster', source: 'osm' },
                { id: 'satelit', type: 'raster', source: 'satelit', layout: { visibility: 'none' } }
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
        const gmDirUrl = window.jageGoogleMapsDirUrl(p.lat, p.lng);
        const gmPlaceUrl = window.jageGoogleMapsPlaceUrl(p.lat, p.lng);
        const occ = Number(p.occupancy || 0);
        const cap = Math.max(1, Number(p.capacity || 0));
        const pct = Math.min(100, Math.round((occ / cap) * 100));
        const marker = new maplibregl.Marker({ color: '#0284C7' })
            .setLngLat([p.lng, p.lat])
            .setPopup(new maplibregl.Popup({ offset: 22, maxWidth: '296px' }).setHTML(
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
                    <div class="jage-pop-actions" style="grid-template-columns: auto 1fr;">
                        <a href="${gmDirUrl}" target="_blank" rel="noopener noreferrer" class="jage-pop-btn jage-pop-btn--gmaps"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/></svg><span>Rute Maps ↗</span></a>
                        <a href="${gmPlaceUrl}" target="_blank" rel="noopener noreferrer" class="jage-pop-btn jage-pop-btn--sv"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.657 16.657L13.414 20.9a2 2 0 01-2.828 0l-4.243-4.243a8 8 0 1111.314 0z"/><circle cx="12" cy="11" r="3"/></svg><span>Google Maps &amp; 360° ↗</span></a>
                    </div>
                </div>`
            ))
            .addTo(poskoMap);

        poskoMarkers[p.id] = marker;
    });

    let poskoClickMarker = null;

    poskoMap.on('click', (e) => {
        if (e.originalEvent && e.originalEvent.target && e.originalEvent.target.closest('.maplibregl-marker, .maplibregl-popup')) {
            return;
        }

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
        const gmDirUrl = window.jageGoogleMapsDirUrl(clickLat, clickLng);
        const gmPlaceUrl = window.jageGoogleMapsPlaceUrl(clickLat, clickLng);
        const poskoClickPop = new maplibregl.Popup({ offset: 14, maxWidth: '296px' })
            .setLngLat(e.lngLat)
            .setHTML(`
                <div class="jage-pop">
                    <div class="jage-pop-head">
                        <p class="jage-pop-title">Titik Pilihan di Peta</p>
                        <p class="jage-pop-sub" style="font-family:monospace;">${clickLat.toFixed(6)}, ${clickLng.toFixed(6)}</p>
                    </div>
                    <div class="jage-pop-actions" style="grid-template-columns: auto 1fr;">
                        <a href="${gmDirUrl}" target="_blank" rel="noopener noreferrer" class="jage-pop-btn jage-pop-btn--gmaps"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/></svg><span>Rute Maps ↗</span></a>
                        <a href="${gmPlaceUrl}" target="_blank" rel="noopener noreferrer" class="jage-pop-btn jage-pop-btn--sv"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.657 16.657L13.414 20.9a2 2 0 01-2.828 0l-4.243-4.243a8 8 0 1111.314 0z"/><circle cx="12" cy="11" r="3"/></svg><span>Google Maps &amp; 360° ↗</span></a>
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
                layout: { visibility: 'none' },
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
                paint: { 'line-color': '#162A45', 'line-width': 0.7, 'line-opacity': 0.24 }
            });
            poskoMap.addLayer({
                id: 'posko-batas-desa-selected-casing',
                type: 'line',
                source: 'posko-batas-desa',
                filter: ['==', ['get', 'code_adm4'], ''],
                layout: {
                    'line-join': 'round',
                    'line-cap': 'round'
                },
                paint: { 'line-color': '#FFFFFF', 'line-width': 5.2, 'line-opacity': 0.9 }
            });
            poskoMap.addLayer({
                id: 'posko-batas-desa-selected-line',
                type: 'line',
                source: 'posko-batas-desa',
                filter: ['==', ['get', 'code_adm4'], ''],
                layout: {
                    'line-join': 'round',
                    'line-cap': 'round'
                },
                paint: { 'line-color': '#0EA5E9', 'line-width': 2.8, 'line-opacity': 1 }
            });
        } catch (err) {
            console.warn('Gagal memuat batas desa di peta posko:', err);
        }

        window.jageCreateLiveGpsController({ map: poskoMap, accentColor: '#0284C7' }).autoLocateSilent();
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

const poskoSearchVillages = @json($villageSearchCatalog);
const poskoSearchPosts = @json($poskoSearchCatalog);
let poskoActiveSuggestionIdx = -1;
let poskoCurrentSuggestions = [];

function escapePoskoHtml(str) {
    return String(str ?? '').replace(/[&<>"']/g, (ch) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[ch]));
}

function clearPoskoVillageContext() {
    const box = document.getElementById('posko-village-context');
    if (box) box.classList.add('hidden');
}

function showPoskoVillageContext(htmlText) {
    const box = document.getElementById('posko-village-context');
    const txt = document.getElementById('posko-village-context-text');
    if (txt) txt.innerHTML = htmlText;
    if (box) box.classList.remove('hidden');
}

function openPoskoSuggestions() {
    renderPoskoSuggestions();
}

function closePoskoSuggestions() {
    const box = document.getElementById('posko-search-suggestions');
    const input = document.getElementById('posko-search');
    if (box) box.classList.add('hidden');
    if (input) input.setAttribute('aria-expanded', 'false');
    poskoActiveSuggestionIdx = -1;
}

function onPoskoSearchInput() {
    clearPoskoVillageContext();
    filterPosko();
    renderPoskoSuggestions();
}

function clearPoskoSearch() {
    const input = document.getElementById('posko-search');
    if (input) input.value = '';
    clearPoskoVillageContext();
    closePoskoSuggestions();
    setKecamatanFilter('all');
}

function renderPoskoSuggestions() {
    const input = document.getElementById('posko-search');
    const box = document.getElementById('posko-search-suggestions');
    if (!input || !box) return;

    const q = input.value.toLowerCase().trim();
    if (!q) {
        const popularVillages = poskoSearchVillages
            .filter(v => v.posko_count > 0)
            .slice(0, 6);
        poskoCurrentSuggestions = popularVillages.map(v => ({ type: 'village', item: v }));
        if (poskoCurrentSuggestions.length === 0) {
            closePoskoSuggestions();
            return;
        }
        let html = `<div class="px-3.5 py-1.5 bg-[#F8F9FB] text-[11px] font-extrabold uppercase tracking-wider text-[#5A6B82]">Desa dengan Posko Terdaftar</div>`;
        html += poskoCurrentSuggestions.map((entry, idx) => renderPoskoSuggestionRow(entry, idx, '')).join('');
        box.innerHTML = html;
        box.classList.remove('hidden');
        input.setAttribute('aria-expanded', 'true');
        poskoActiveSuggestionIdx = -1;
        return;
    }

    const matchedVillages = poskoSearchVillages
        .filter(v => v.name.toLowerCase().includes(q) || v.district.toLowerCase().includes(q))
        .sort((a, b) => {
            const aStarts = a.name.toLowerCase().startsWith(q) ? 0 : 1;
            const bStarts = b.name.toLowerCase().startsWith(q) ? 0 : 1;
            if (aStarts !== bStarts) return aStarts - bStarts;
            if ((b.posko_count > 0) !== (a.posko_count > 0)) return (b.posko_count > 0 ? 1 : 0) - (a.posko_count > 0 ? 1 : 0);
            return a.name.localeCompare(b.name, 'id');
        })
        .slice(0, 7);

    const matchedPosts = poskoSearchPosts
        .filter(p => p.name.toLowerCase().includes(q) || p.village.toLowerCase().includes(q) || p.district.toLowerCase().includes(q))
        .slice(0, 4);

    poskoCurrentSuggestions = [
        ...matchedVillages.map(v => ({ type: 'village', item: v })),
        ...matchedPosts.map(p => ({ type: 'posko', item: p })),
    ];
    poskoActiveSuggestionIdx = -1;

    if (poskoCurrentSuggestions.length === 0) {
        box.innerHTML = `<div class="px-4 py-3 text-xs text-slate-500">Tidak ada desa atau posko yang cocok untuk "<strong>${escapePoskoHtml(input.value.trim())}</strong>".</div>`;
        box.classList.remove('hidden');
        input.setAttribute('aria-expanded', 'true');
        return;
    }

    let html = '';
    if (matchedVillages.length > 0) {
        html += `<div class="px-3.5 py-1.5 bg-[#F8F9FB] text-[11px] font-extrabold uppercase tracking-wider text-[#5A6B82]">Desa Relevan di Kab. Sambas</div>`;
        html += matchedVillages.map((v, i) => renderPoskoSuggestionRow({ type: 'village', item: v }, i, q)).join('');
    }
    if (matchedPosts.length > 0) {
        const offset = matchedVillages.length;
        html += `<div class="px-3.5 py-1.5 bg-[#F8F9FB] text-[11px] font-extrabold uppercase tracking-wider text-[#5A6B82]">Posko Evakuasi</div>`;
        html += matchedPosts.map((p, i) => renderPoskoSuggestionRow({ type: 'posko', item: p }, offset + i, q)).join('');
    }

    box.innerHTML = html;
    box.classList.remove('hidden');
    input.setAttribute('aria-expanded', 'true');
}

function renderPoskoSuggestionRow(entry, idx) {
    if (entry.type === 'village') {
        const v = entry.item;
        const badge = v.posko_count > 0
            ? `<span class="px-2 py-0.5 rounded-full text-[11px] font-extrabold bg-emerald-50 text-emerald-700 border border-emerald-200 shrink-0">${v.posko_count} Posko</span>`
            : `<span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 text-slate-600 border border-slate-200 shrink-0">Lihat Kecamatan</span>`;
        return `
            <button type="button"
                    role="option"
                    data-suggestion-idx="${idx}"
                    onclick="pickPoskoSuggestion(${idx})"
                    class="posko-suggestion-item w-full text-left px-3.5 py-2.5 flex items-center justify-between gap-2 hover:bg-[#FFF7F2] transition-colors cursor-pointer">
                <div class="min-w-0">
                    <p class="text-xs font-extrabold text-[#162A45] truncate">Desa ${escapePoskoHtml(v.name)}</p>
                    <p class="text-[11px] text-[#5A6B82] truncate">Kec. ${escapePoskoHtml(v.district)}</p>
                </div>
                ${badge}
            </button>
        `;
    }
    const p = entry.item;
    return `
        <button type="button"
                role="option"
                data-suggestion-idx="${idx}"
                onclick="pickPoskoSuggestion(${idx})"
                class="posko-suggestion-item w-full text-left px-3.5 py-2.5 flex items-center justify-between gap-2 hover:bg-[#FFF7F2] transition-colors cursor-pointer">
            <div class="min-w-0">
                <p class="text-xs font-extrabold text-[#162A45] truncate">${escapePoskoHtml(p.name)}</p>
                <p class="text-[11px] text-[#5A6B82] truncate">Desa ${escapePoskoHtml(p.village)} · Kec. ${escapePoskoHtml(p.district)}</p>
            </div>
            <span class="px-2 py-0.5 rounded-full text-[11px] font-extrabold bg-[#FFF3E8] text-[#EA580C] border border-[#FDBA74]/70 shrink-0">Posko</span>
        </button>
    `;
}

function handlePoskoSearchKey(e) {
    const box = document.getElementById('posko-search-suggestions');
    if (!box || box.classList.contains('hidden')) return;
    const items = box.querySelectorAll('.posko-suggestion-item');
    if (!items.length) {
        if (e.key === 'Escape') closePoskoSuggestions();
        return;
    }

    if (e.key === 'ArrowDown') {
        e.preventDefault();
        poskoActiveSuggestionIdx = (poskoActiveSuggestionIdx + 1) % items.length;
        updatePoskoActiveSuggestion(items);
    } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        poskoActiveSuggestionIdx = poskoActiveSuggestionIdx <= 0 ? items.length - 1 : poskoActiveSuggestionIdx - 1;
        updatePoskoActiveSuggestion(items);
    } else if (e.key === 'Enter' && poskoActiveSuggestionIdx >= 0) {
        e.preventDefault();
        pickPoskoSuggestion(poskoActiveSuggestionIdx);
    } else if (e.key === 'Escape') {
        closePoskoSuggestions();
    }
}

function updatePoskoActiveSuggestion(items) {
    items.forEach((el, idx) => {
        el.classList.toggle('bg-[#FFF3E8]', idx === poskoActiveSuggestionIdx);
        if (idx === poskoActiveSuggestionIdx) {
            el.scrollIntoView({ block: 'nearest' });
        }
    });
}

function pickPoskoSuggestion(idx) {
    const entry = poskoCurrentSuggestions[idx];
    if (!entry) return;
    const input = document.getElementById('posko-search');
    closePoskoSuggestions();

    if (entry.type === 'village') {
        const v = entry.item;
        const distSlug = v.district.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
        const hasDistBtn = !!document.getElementById(`kec-${distSlug}`);

        if (v.posko_count > 0) {
            if (input) input.value = v.name;
            clearPoskoVillageContext();
            setKecamatanFilter(hasDistBtn ? v.district : 'all');
            if (typeof poskoMap !== 'undefined' && poskoMap && v.lat && v.lng) {
                poskoMap.flyTo({ center: [v.lng, v.lat], zoom: 13, speed: 1.2 });
            }
        } else {
            if (input) input.value = '';
            setKecamatanFilter(hasDistBtn ? v.district : 'all');
            showPoskoVillageContext(
                hasDistBtn
                    ? `<strong>Desa ${escapePoskoHtml(v.name)}</strong> belum memiliki posko terdaftar. Menampilkan posko di <strong>Kec. ${escapePoskoHtml(v.district)}</strong>.`
                    : `<strong>Desa ${escapePoskoHtml(v.name)} (Kec. ${escapePoskoHtml(v.district)})</strong> belum memiliki posko terdaftar. Menampilkan semua posko Kab. Sambas.`
            );
            if (typeof poskoMap !== 'undefined' && poskoMap && v.lat && v.lng) {
                poskoMap.flyTo({ center: [v.lng, v.lat], zoom: 12.5, speed: 1.2 });
            }
        }
        return;
    }

    const p = entry.item;
    if (input) input.value = p.name;
    clearPoskoVillageContext();
    setKecamatanFilter('all');
    if (p.id && p.lat && p.lng) {
        focusPoskoMap(p.id, p.lat, p.lng, p.name);
    }
}

// Filter Kecamatan
function setKecamatanFilter(kec) {
    currentKecamatan = kec;

    // Update style tab filter
    document.querySelectorAll('.kec-btn').forEach(btn => {
        btn.className = 'kec-btn shrink-0 px-3 py-1.5 rounded-xl transition-all whitespace-nowrap bg-[#F5F7FA] text-[#5A6B82] hover:bg-[#FFF3E8] hover:text-[#EA580C] cursor-pointer';
    });

    const slug = kec === 'all' ? 'all' : kec.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
    const activeBtn = document.getElementById(`kec-${slug}`);
    if (activeBtn) {
        activeBtn.className = 'kec-btn shrink-0 px-3 py-1.5 rounded-xl transition-all whitespace-nowrap bg-[#162A45] text-white shadow-xs cursor-pointer';
    }

    filterPosko();
}

function resetPoskoFilter() {
    clearPoskoSearch();
}

// Filter Gabungan (Kecamatan + Pencarian Teks)
function filterPosko() {
    const input = document.getElementById('posko-search');
    const clearBtn = document.getElementById('posko-search-clear');
    const searchVal = (input ? input.value : '').toLowerCase().trim();
    if (clearBtn) clearBtn.classList.toggle('hidden', searchVal.length === 0);

    const cards = document.querySelectorAll('.posko-card');
    let visibleCount = 0;

    cards.forEach(card => {
        const name = card.dataset.name || '';
        const district = card.dataset.district || '';
        const village = card.dataset.village || '';
        const address = card.dataset.address || '';
        const facilities = card.dataset.facilities || '';

        const matchKec = (currentKecamatan === 'all') || (district === currentKecamatan.toLowerCase());
        const matchSearch = !searchVal || name.includes(searchVal) || district.includes(searchVal) || village.includes(searchVal) || address.includes(searchVal) || facilities.includes(searchVal);

        if (matchKec && matchSearch) {
            card.classList.remove('hidden');
            visibleCount++;
        } else {
            card.classList.add('hidden');
        }
    });

    const emptyBox = document.getElementById('posko-empty');
    if (emptyBox) {
        if (cards.length > 0 && visibleCount === 0) {
            emptyBox.classList.remove('hidden');
        } else {
            emptyBox.classList.add('hidden');
        }
    }
}

document.addEventListener('click', (e) => {
    if (!e.target.closest('#posko-search-wrap')) {
        closePoskoSuggestions();
    }
});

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
