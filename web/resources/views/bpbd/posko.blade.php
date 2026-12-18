@extends('layouts.app')

@section('title', 'Data Posko & Wilayah | Admin BPBD Sambas')

@push('head')
<link href="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.css" rel="stylesheet" />
<script src="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.js"></script>
<script src="{{ asset('js/sambas-map-guard.js') }}"></script>
@endpush

@section('content')
@php
    $poskoJson = $posts->map(fn ($p) => [
        'id' => $p->id,
        'village_id' => $p->village_id,
        'name' => $p->name,
        'address' => $p->address ?? '',
        'phone' => $p->phone ?? '',
        'latitude' => (float) $p->latitude,
        'longitude' => (float) $p->longitude,
        'capacity' => (int) $p->capacity,
        'occupancy' => (int) $p->occupancy,
        'status' => $p->status,
        'facilities' => is_array($p->facilities_json) ? implode(', ', $p->facilities_json) : '',
    ])->keyBy('id');

    $totalPosts = $posts->count();
    $aktifCount = $posts->where('status', 'aktif')->count();
    $penuhCount = $posts->where('status', 'penuh')->count();
    $nonaktifCount = $posts->where('status', 'nonaktif')->count();
    $totalCapacity = (int) $posts->sum('capacity');
    $totalOccupancy = (int) $posts->sum('occupancy');
    $totalAvailable = max(0, $totalCapacity - $totalOccupancy);
    $overallPct = $totalCapacity > 0 ? min(100, round(($totalOccupancy / $totalCapacity) * 100)) : 0;

    $districtCounts = $posts
        ->groupBy(fn ($p) => $p->village?->district?->name ?? 'Lainnya')
        ->map->count()
        ->sortKeys();

    $statusDropdownItems = [
        ['value' => '', 'label' => 'Semua Status', 'count' => $totalPosts, 'dot' => 'bg-[#162A45]'],
        ['value' => 'aktif', 'label' => 'Aktif (Siaga)', 'count' => $aktifCount, 'dot' => 'bg-emerald-500'],
        ['value' => 'penuh', 'label' => 'Penuh', 'count' => $penuhCount, 'dot' => 'bg-red-500'],
        ['value' => 'nonaktif', 'label' => 'Nonaktif', 'count' => $nonaktifCount, 'dot' => 'bg-slate-400'],
    ];
@endphp
<div class="space-y-4 w-full">

    <header class="bg-white border border-[#E5E9F0] rounded-2xl px-4 py-3 shadow-2xs flex items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
            <div class="w-9 h-9 rounded-xl bg-[#162A45] text-[#FDBA74] flex items-center justify-center font-extrabold shadow-inner shrink-0 border border-[#F26513]/40">
                <svg class="w-4 h-4 text-[#FDBA74]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                </svg>
            </div>
            <div class="min-w-0">
                <h1 class="text-sm md:text-base font-extrabold text-[#162A45] tracking-tight leading-tight truncate">Data Posko Evakuasi &amp; Wilayah Kabupaten Sambas</h1>
                <p class="text-[11px] text-[#5A6B82] font-medium leading-snug mt-0.5 truncate">Pengelolaan titik kumpul aman dan daya tampung pengungsi lintas kecamatan</p>
            </div>
        </div>

        @include('components.profile-badge')
    </header>

    <!-- RINGKASAN KAPASITAS & STATUS POSKO -->
    <div class="grid grid-cols-2 xl:grid-cols-4 gap-3">
        <div class="bg-white border border-[#E5E9F0] rounded-2xl p-3.5 shadow-2xs flex items-start justify-between gap-2">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-[#5A6B82]">Total Posko</p>
                <p class="text-xl font-black text-[#162A45] mt-1 font-mono-num">{{ $totalPosts }}</p>
                <p class="text-[11px] text-[#5A6B82] mt-0.5">Tersebar di {{ $districtCounts->count() }} kecamatan</p>
            </div>
            <span class="w-9 h-9 rounded-xl bg-[#F5F7FA] border border-[#E5E9F0] text-[#162A45] flex items-center justify-center shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a2 2 0 01-2.828 0l-4.243-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            </span>
        </div>

        <div class="bg-white border border-[#E5E9F0] rounded-2xl p-3.5 shadow-2xs flex items-start justify-between gap-2">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-[#5A6B82]">Siaga Aktif</p>
                <p class="text-xl font-black text-emerald-700 mt-1 font-mono-num">{{ $aktifCount }}</p>
                <p class="text-[11px] text-[#5A6B82] mt-0.5">{{ $penuhCount }} Penuh · {{ $nonaktifCount }} Nonaktif</p>
            </div>
            <span class="w-9 h-9 rounded-xl bg-emerald-50 border border-emerald-200/80 text-emerald-600 flex items-center justify-center shrink-0">
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
            </span>
        </div>

        <div class="bg-white border border-[#E5E9F0] rounded-2xl p-3.5 shadow-2xs flex items-start justify-between gap-2">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-[#5A6B82]">Daya Tampung</p>
                <p class="text-xl font-black text-[#162A45] mt-1 font-mono-num">{{ number_format($totalCapacity, 0, ',', '.') }}</p>
                <p class="text-[11px] text-[#5A6B82] mt-0.5">Tersedia {{ number_format($totalAvailable, 0, ',', '.') }} tempat</p>
            </div>
            <span class="w-9 h-9 rounded-xl bg-[#FFF3E8] border border-[#FDBA74]/60 text-[#C2410C] flex items-center justify-center shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            </span>
        </div>

        <div class="bg-white border border-[#E5E9F0] rounded-2xl p-3.5 shadow-2xs flex flex-col justify-between gap-2">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#5A6B82]">Keterisian Total</p>
                    <p class="text-xl font-black text-[#162A45] mt-1 font-mono-num">{{ $overallPct }}%</p>
                </div>
                <span class="px-2 py-0.5 rounded-full bg-[#F5F7FA] border border-[#E5E9F0] text-[11px] font-extrabold text-[#162A45] font-mono-num whitespace-nowrap shrink-0">{{ number_format($totalOccupancy, 0, ',', '.') }} Jiwa</span>
            </div>
            <div class="w-full h-1.5 bg-[#E5E9F0] rounded-full overflow-hidden">
                <div class="h-full rounded-full {{ $overallPct >= 85 ? 'bg-red-500' : ($overallPct >= 60 ? 'bg-amber-500' : 'bg-[#F26513]') }}" style="width: {{ $overallPct }}%"></div>
            </div>
        </div>
    </div>

    <!-- DAFTAR POSKO EVAKUASI SE-KABUPATEN -->
    <div class="bg-white border border-[#E5E9F0] rounded-3xl p-4 sm:p-5 shadow-xs space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <div class="flex items-center gap-2 flex-wrap">
                    <h2 class="text-sm font-extrabold text-[#162A45]">Daftar Titik Posko Evakuasi</h2>
                    <span id="bpbd-posko-visible-badge" class="px-2.5 py-0.5 rounded-full bg-[#FFF3E8] text-[#C2410C] border border-[#FDBA74]/60 text-[11px] font-extrabold">
                        {{ $totalPosts }} Posko
                    </span>
                </div>
                <p class="text-[11px] text-[#5A6B82] mt-0.5">Kelola titik koordinat, kapasitas pengungsi, fasilitas, dan status kesiapsiagaan posko</p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <button type="button" id="bpbd-posko-reset-btn" onclick="resetBpbdPoskoFilters()"
                        class="hidden inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border border-[#DCE3EC] bg-white hover:bg-[#F5F7FA] text-xs font-bold text-[#162A45] transition-all cursor-pointer">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                    <span>Reset Filter</span>
                </button>
                <button type="button" onclick="openBpbdPoskoModal('create')"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#C2410C] hover:bg-[#9A3412] text-white text-xs font-extrabold shadow-xs transition-all cursor-pointer">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                    <span>Tambah Posko</span>
                </button>
            </div>
        </div>

        <!-- TOOLBAR FILTER TERPADU -->
        <div class="bg-[#F8F9FB] border border-[#E5E9F0] rounded-2xl p-3 space-y-2.5">
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                <!-- Search Box -->
                <div class="relative flex-1 min-w-0">
                    <svg class="w-3.5 h-3.5 text-[#5A6B82] pointer-events-none absolute left-3 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <input type="text" id="bpbd-posko-search" oninput="filterBpbdPoskoList()"
                           placeholder="Cari nama posko, desa, kecamatan, atau fasilitas..."
                           class="w-full h-9 rounded-xl border border-[#DCE3EC] pl-9 pr-8 text-xs font-medium text-[#162A45] bg-white placeholder:text-[#5A6B82]/75 hover:border-[#94A3B8] focus:border-[#F26513] focus:ring-2 focus:ring-[#F26513]/15 outline-none transition">
                    <button type="button" id="bpbd-posko-search-clear" onclick="clearBpbdPoskoSearch()" aria-label="Bersihkan pencarian"
                            class="hidden absolute right-2 top-1/2 -translate-y-1/2 w-5 h-5 rounded-md text-[#5A6B82] hover:text-[#162A45] hover:bg-[#F5F7FA] flex items-center justify-center cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <!-- Custom Interactive Status Dropdown -->
                <div class="relative sm:w-52 shrink-0" id="bpbd-status-dropdown">
                    <input type="hidden" id="bpbd-posko-status-filter" value="">
                    <button type="button" id="bpbd-posko-status-trigger" onclick="toggleBpbdStatusDropdown()" aria-haspopup="listbox" aria-expanded="false"
                            class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-white hover:border-[#162A45]/40 px-3 text-xs font-bold text-[#162A45] flex items-center justify-between gap-2 transition-all cursor-pointer">
                        <span class="flex items-center gap-2 min-w-0">
                            <span id="bpbd-status-trigger-dot" class="w-2 h-2 rounded-full bg-[#162A45] shrink-0"></span>
                            <span id="bpbd-status-trigger-label" class="truncate">Semua Status</span>
                        </span>
                        <span class="flex items-center gap-1.5 shrink-0">
                            <span id="bpbd-status-trigger-count" class="px-1.5 py-0.5 rounded-md bg-[#F5F7FA] text-[#5A6B82] text-[11px] font-extrabold font-mono-num">{{ $totalPosts }}</span>
                            <svg id="bpbd-status-trigger-chevron" class="w-3.5 h-3.5 text-[#5A6B82] transition-transform duration-150" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </span>
                    </button>

                    <div id="bpbd-posko-status-menu" role="listbox"
                         class="hidden absolute right-0 left-0 mt-1.5 z-40 rounded-2xl border border-[#E5E9F0] bg-white shadow-xl p-1.5 space-y-1">
                        @foreach($statusDropdownItems as $opt)
                            <button type="button" role="option"
                                    data-status-opt="{{ $opt['value'] }}"
                                    data-label="{{ $opt['label'] }}"
                                    data-count="{{ $opt['count'] }}"
                                    data-dot="{{ $opt['dot'] }}"
                                    onclick="selectBpbdPoskoStatus({{ json_encode($opt['value']) }})"
                                    class="bpbd-status-opt w-full px-2.5 py-2 rounded-xl text-xs flex items-center justify-between gap-2 transition-all cursor-pointer border {{ $opt['value'] === '' ? 'bg-[#FFF3E8] text-[#C2410C] border-[#FDBA74]/80 font-extrabold' : 'bg-white text-[#162A45] border-transparent hover:bg-[#F5F7FA] font-semibold' }}">
                                <span class="flex items-center gap-2 min-w-0">
                                    <span class="w-2 h-2 rounded-full {{ $opt['dot'] }} shrink-0"></span>
                                    <span class="truncate">{{ $opt['label'] }}</span>
                                </span>
                                <span class="flex items-center gap-1.5 shrink-0">
                                    <span class="bpbd-opt-count px-1.5 py-0.5 rounded-md text-[11px] font-extrabold font-mono-num {{ $opt['value'] === '' ? 'bg-[#C2410C] text-white' : 'bg-[#F5F7FA] text-[#5A6B82]' }}">{{ $opt['count'] }}</span>
                                    <svg class="bpbd-opt-check w-3.5 h-3.5 text-[#C2410C] {{ $opt['value'] === '' ? '' : 'hidden' }}" fill="none" stroke="currentColor" stroke-width="2.6" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                    </svg>
                                </span>
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Filter Cepat Per Kecamatan (Swipeable Mobile, Wrap Desktop) -->
            @if($districtCounts->count() > 1)
                <div class="flex items-center gap-1.5 overflow-x-auto [&::-webkit-scrollbar]:hidden [scrollbar-width:none] sm:flex-wrap sm:overflow-visible pt-2 border-t border-[#E5E9F0]/80 text-[11px] font-bold">
                    <button type="button" data-district-chip="" onclick="selectBpbdPoskoDistrict('')"
                            class="bpbd-district-chip whitespace-nowrap shrink-0 sm:flex-auto text-center px-3 py-1 rounded-lg border transition-colors cursor-pointer bg-[#162A45] text-white border-[#162A45] shadow-2xs">
                        Semua Kecamatan ({{ $totalPosts }})
                    </button>
                    @foreach($districtCounts as $distName => $distCount)
                        <button type="button" data-district-chip="{{ strtolower($distName) }}" onclick="selectBpbdPoskoDistrict({{ json_encode(strtolower($distName)) }})"
                                class="bpbd-district-chip whitespace-nowrap shrink-0 sm:flex-auto text-center px-3 py-1 rounded-lg border transition-colors cursor-pointer bg-white text-[#5A6B82] border-[#E5E9F0] hover:text-[#162A45] hover:border-[#CBD5E1]">
                            {{ $distName }} <span class="opacity-70">({{ $distCount }})</span>
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- GRID KARTU POSKO -->
        <div id="bpbd-posko-grid" class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @forelse($posts as $post)
                @php
                    $percentage = $post->capacity > 0 ? min(100, round(($post->occupancy / $post->capacity) * 100)) : 0;
                    $available = max(0, (int) $post->capacity - (int) $post->occupancy);
                    $barColor = $percentage >= 90 ? 'bg-red-500' : ($percentage >= 70 ? 'bg-amber-500' : 'bg-emerald-500');
                    $facilities = is_array($post->facilities_json) ? $post->facilities_json : [];
                    $distName = $post->village?->district?->name ?? 'Lainnya';
                    $searchText = strtolower(
                        $post->name . ' ' .
                        ($post->post_category ?? '') . ' ' .
                        ($post->village?->name ?? '') . ' ' .
                        $distName . ' ' .
                        ($post->address ?? '') . ' ' .
                        implode(' ', $facilities)
                    );
                    $statusBadgeCls = $post->status === 'aktif'
                        ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                        : ($post->status === 'penuh'
                            ? 'bg-red-50 text-red-700 border-red-200'
                            : 'bg-slate-100 text-slate-600 border-slate-200');
                    $statusDotCls = $post->status === 'aktif'
                        ? 'bg-emerald-500'
                        : ($post->status === 'penuh' ? 'bg-red-500' : 'bg-slate-400');
                @endphp
                <div class="bpbd-posko-card p-4 rounded-2xl border border-[#E5E9F0] bg-white hover:border-[#FDBA74] hover:shadow-md transition-all flex flex-col justify-between gap-3.5 shadow-2xs"
                     data-search="{{ $searchText }}"
                     data-status="{{ $post->status }}"
                     data-district="{{ strtolower($distName) }}">
                    <div class="space-y-2.5">
                        <div class="space-y-1">
                            <div class="flex items-center justify-between gap-2">
                                @if($post->post_category)
                                    <span class="inline-block px-2 py-0.5 rounded-md bg-[#F5F7FA] border border-[#E5E9F0] text-[10.5px] sm:text-[11px] font-bold text-[#5A6B82] whitespace-nowrap">
                                        {{ $post->post_category }}
                                    </span>
                                @else
                                    <span class="inline-block px-2 py-0.5 rounded-md bg-[#F5F7FA] border border-[#E5E9F0] text-[10.5px] sm:text-[11px] font-bold text-[#5A6B82] whitespace-nowrap">
                                        Posko Evakuasi
                                    </span>
                                @endif
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10.5px] sm:text-[11px] font-extrabold uppercase tracking-wider shrink-0 border {{ $statusBadgeCls }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $statusDotCls }}"></span>
                                    <span>{{ $post->status }}</span>
                                </span>
                            </div>
                            <h3 class="font-extrabold text-[14px] text-[#162A45] leading-snug">{{ $post->name }}</h3>
                        </div>

                        <!-- Lokasi Desa Sejajar 1 Baris Dengan Koordinat + Alamat/Kontak -->
                        <div class="space-y-1">
                            <div class="flex items-center justify-between gap-2 flex-nowrap text-[11px] text-[#5A6B82]">
                                <span class="inline-flex items-center gap-1 min-w-0 flex-1">
                                    <svg class="w-3.5 h-3.5 text-[#C2410C] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a2 2 0 01-2.828 0l-4.243-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    </svg>
                                    <span class="truncate"><span class="font-semibold text-[#162A45]">Desa {{ $post->village?->name }}</span> <span>· Kec. {{ $distName }}</span></span>
                                </span>
                                <span class="inline-flex items-center px-1.5 py-0.5 rounded-md bg-[#F8F9FB] border border-[#E5E9F0] font-mono text-[10px] sm:text-[10.5px] text-[#5A6B82] whitespace-nowrap shrink-0">
                                    {{ number_format((float) $post->latitude, 5) }}, {{ number_format((float) $post->longitude, 5) }}
                                </span>
                            </div>
                            @if($post->address || $post->phone)
                                <div class="flex items-center justify-between gap-2 text-[11px] text-[#5A6B82]">
                                    <span class="truncate flex-1 min-w-0">{{ $post->address ?: 'Posko Evakuasi Terdaftar' }}</span>
                                    @if($post->phone)
                                        <span class="inline-flex items-center gap-1 font-semibold text-[#162A45] whitespace-nowrap shrink-0">
                                            <svg class="w-3 h-3 text-[#5A6B82] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                                            <span>{{ $post->phone }}</span>
                                        </span>
                                    @endif
                                </div>
                            @endif
                        </div>

                        <!-- Box Kapasitas -->
                        <div class="rounded-xl bg-[#F8F9FB] border border-[#E5E9F0]/90 p-3 space-y-2">
                            <div class="flex items-center justify-between text-xs gap-2">
                                <span class="font-bold text-[#5A6B82]">Kapasitas Pengungsi</span>
                                <span class="font-extrabold text-[#162A45] font-mono-num">{{ $post->occupancy }} / {{ $post->capacity }} Jiwa <span class="text-[#5A6B82] font-bold">({{ $percentage }}%)</span></span>
                            </div>
                            <div class="w-full h-2 bg-[#E5E9F0] rounded-full overflow-hidden">
                                <div class="h-full {{ $barColor }} rounded-full transition-all duration-300" style="width: {{ $percentage }}%"></div>
                            </div>
                            <div class="flex items-center justify-between text-[11px] text-[#5A6B82] font-medium">
                                <span>Tersedia: <strong class="text-[#162A45]">{{ $available }} Tempat</strong></span>
                                <span>Maksimal: {{ $post->capacity }} Jiwa</span>
                            </div>
                        </div>

                        @if(count($facilities) > 0)
                            <div class="flex flex-wrap items-center gap-1.5 w-full">
                                @foreach($facilities as $fac)
                                    <span class="flex-auto inline-flex items-center justify-center gap-1 px-2.5 py-1 rounded-lg bg-[#FFF7F2] border border-[#FED7AA]/70 text-[10.5px] sm:text-[11px] font-bold text-[#C2410C] whitespace-nowrap">
                                        <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                        </svg>
                                        <span>{{ $fac }}</span>
                                    </span>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="pt-3 border-t border-[#E5E9F0]/80 flex items-center justify-between gap-1.5 flex-wrap">
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <button type="button" onclick="openBpbdPoskoModal('edit', {{ $post->id }})"
                                    class="inline-flex items-center gap-1.5 px-2.5 sm:px-3 py-1.5 rounded-xl bg-[#162A45] hover:bg-[#1E3A5F] text-white text-[11px] sm:text-xs font-bold transition-all cursor-pointer shadow-2xs whitespace-nowrap">
                                <svg class="w-3.5 h-3.5 text-[#FDBA74] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                <span>Edit &amp; Peta Posko</span>
                            </button>
                            <a href="https://www.google.com/maps?q={{ $post->latitude }},{{ $post->longitude }}" target="_blank" rel="noopener noreferrer"
                               class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl bg-white hover:bg-[#FFF3E8] border border-[#DCE3EC] hover:border-[#FDBA74] text-[11px] sm:text-xs font-bold text-[#162A45] hover:text-[#C2410C] transition-all whitespace-nowrap">
                                <span>Maps</span>
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                                </svg>
                            </a>
                        </div>
                        <form method="POST"
                              action="{{ route('bpbd.posko.destroy', $post) }}"
                              data-posko-name="{{ $post->name }}"
                              onsubmit="return confirmDeleteBpbdPosko(event, this)">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl bg-red-50/80 hover:bg-red-600 border border-red-200 hover:border-red-600 text-red-700 hover:text-white text-[11px] sm:text-xs font-bold transition-all cursor-pointer whitespace-nowrap">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                <span>Hapus</span>
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="md:col-span-2 p-10 rounded-2xl border border-dashed border-[#DCE3EC] bg-[#F8F9FB] text-center space-y-2.5">
                    <div class="w-11 h-11 rounded-2xl bg-white border border-[#E5E9F0] text-[#5A6B82] flex items-center justify-center mx-auto shadow-2xs">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5"/>
                        </svg>
                    </div>
                    <p class="text-sm font-extrabold text-[#162A45]">Belum Ada Posko Evakuasi Terdaftar</p>
                    <p class="text-xs text-[#5A6B82] max-w-md mx-auto">Daftarkan posko evakuasi desa beserta kapasitas dan titik GPS agar warga dapat melihat rute evakuasi terdekat.</p>
                    <div class="pt-1">
                        <button type="button" onclick="openBpbdPoskoModal('create')"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#C2410C] hover:bg-[#9A3412] text-white text-xs font-extrabold transition-colors cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                            <span>Tambah Posko</span>
                        </button>
                    </div>
                </div>
            @endforelse
        </div>

        <div id="bpbd-posko-empty-filter" class="hidden py-10 px-4 rounded-2xl border border-dashed border-[#DCE3EC] bg-[#F8F9FB] text-center space-y-2.5">
            <div class="w-11 h-11 rounded-2xl bg-white border border-[#E5E9F0] text-[#5A6B82] flex items-center justify-center mx-auto shadow-2xs">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
            </div>
            <p class="text-sm font-extrabold text-[#162A45]">Tidak ada posko yang sesuai dengan filter aktif.</p>
            <p class="text-xs text-[#5A6B82] max-w-md mx-auto">Coba ubah kata kunci pencarian, status kesiapsiagaan, atau pilih kecamatan lain.</p>
            <div class="pt-1">
                <button type="button" onclick="resetBpbdPoskoFilters()"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#162A45] hover:bg-[#C2410C] text-white text-xs font-bold transition-colors cursor-pointer">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                    <span>Reset Filter</span>
                </button>
            </div>
        </div>
    </div>

</div>

<!-- MODAL BERSAMA TAMBAH & EDIT POSKO + PETA PICKER -->
<div id="bpbd-posko-modal" onclick="if (event.target === this) closeBpbdPoskoModal()" class="native-sheet-backdrop hidden fixed inset-0 z-[70] bg-[#0F1E33]/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-5">
    <div class="native-sheet-card native-sheet-card--flex bg-white border border-[#E5E9F0] rounded-3xl shadow-2xl w-full max-w-5xl max-h-[90dvh] flex flex-col overflow-hidden">
        <div class="sm:hidden w-10 h-1 rounded-full bg-slate-300 mx-auto mt-2.5 shrink-0"></div>
        <!-- Fixed Header -->
        <div class="flex items-center justify-between gap-3 px-5 py-3.5 border-b border-[#E5E9F0] bg-white shrink-0">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-9 h-9 rounded-xl bg-[#162A45] text-[#FDBA74] border border-[#F26513]/40 flex items-center justify-center shrink-0 shadow-xs">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a2 2 0 01-2.828 0l-4.243-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                </div>
                <div class="min-w-0">
                    <h2 id="bpbd-posko-modal-title" class="text-sm sm:text-base font-extrabold text-[#162A45] truncate">Tambah Titik Posko Evakuasi</h2>
                    <p id="bpbd-posko-modal-subtitle" class="text-[11px] text-[#5A6B82] truncate">Lengkapi data posko lalu klik peta atau geser pin untuk mengunci koordinat GPS</p>
                </div>
            </div>
            <button type="button" onclick="closeBpbdPoskoModal()" aria-label="Tutup modal"
                    class="w-8 h-8 rounded-xl bg-[#F8F9FB] hover:bg-[#FFF3E8] border border-[#E5E9F0] hover:border-[#FDBA74] text-[#5A6B82] hover:text-[#C2410C] flex items-center justify-center transition-colors cursor-pointer shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <!-- Form wrapping Body + Sticky Footer -->
        <form id="bpbd-posko-form" method="POST" action="{{ route('bpbd.posko.store') }}" class="flex flex-col flex-1 min-h-0">
            @csrf
            <input type="hidden" name="_method" id="bpbd-posko-method" value="PATCH" disabled>
            <input type="hidden" name="_form_mode" id="bpbd-posko-mode-field" value="{{ old('_form_mode', 'create') }}">
            <input type="hidden" name="_edit_post_id" id="bpbd-posko-edit-id-field" value="{{ old('_edit_post_id', '') }}">

            <!-- Scrollable Body -->
            <div class="flex-1 min-h-0 overflow-y-auto p-4 sm:p-5 bg-[#F8F9FB]">
                @if($errors->any())
                    <div class="mb-3.5 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-xs text-red-700 space-y-1">
                        <p class="font-extrabold">Gagal menyimpan posko:</p>
                        <ul class="list-disc pl-4 space-y-0.5 font-medium">
                            @foreach($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-stretch">
                    <!-- KIRI: IDENTITAS & KAPASITAS -->
                    <div class="lg:col-span-6 bg-white border border-[#E5E9F0] rounded-2xl p-4 space-y-3 shadow-2xs">
                        <div class="flex items-center justify-between border-b border-[#F5F7FA] pb-2">
                            <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#162A45]">1. Identitas &amp; Kapasitas Posko</span>
                            <span class="text-[11px] font-bold text-[#C2410C] bg-[#FFF3E8] px-2 py-0.5 rounded-full whitespace-nowrap shrink-0">Wajib Diisi *</span>
                        </div>

                        <div>
                            <label for="bpbd-posko-village_search" class="block text-[11px] font-bold text-[#162A45] mb-1">Desa / Wilayah Posko (Kab. Sambas) <span class="text-[#C2410C]">*</span></label>
                            @include('components.village-search', [
                                'id' => 'bpbd-posko-village',
                                'name' => 'village_id',
                                'districts' => $districts,
                                'selected' => old('village_id'),
                                'required' => true,
                                'compact' => true,
                                'clearOnLoad' => false,
                                'theme' => 'bpbd',
                                'inputClass' => 'h-9 !bg-white',
                                'onSelect' => 'syncBpbdPoskoCoords',
                                'placeholder' => 'Cari desa di Kabupaten Sambas...',
                            ])
                        </div>

                        <div>
                            <label for="bpbd-posko-name" class="block text-[11px] font-bold text-[#162A45] mb-1">Nama Posko Evakuasi <span class="text-[#C2410C]">*</span></label>
                            <input type="text" id="bpbd-posko-name" name="name" value="{{ old('name') }}" required placeholder="Contoh: Gedung Serbaguna Kantor Camat Sambas"
                                   class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-white px-3 text-xs font-medium text-[#162A45] placeholder:text-[#5A6B82]/70 hover:border-[#94A3B8] focus:border-[#F26513] focus:ring-2 focus:ring-[#F26513]/15 outline-none transition">
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <div>
                                <label for="bpbd-posko-address" class="block text-[11px] font-bold text-[#162A45] mb-1">Alamat Posko</label>
                                <input type="text" id="bpbd-posko-address" name="address" value="{{ old('address') }}" placeholder="Jl. Pembangunan No. 12"
                                       class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-white px-3 text-xs text-[#162A45] placeholder:text-[#5A6B82]/70 hover:border-[#94A3B8] focus:border-[#F26513] focus:ring-2 focus:ring-[#F26513]/15 outline-none transition">
                            </div>
                            <div>
                                <label for="bpbd-posko-phone" class="block text-[11px] font-bold text-[#162A45] mb-1">No. Kontak Posko</label>
                                <input type="text" id="bpbd-posko-phone" name="phone" value="{{ old('phone') }}" placeholder="0562-xxxxxx / 0812xxxx"
                                       class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-white px-3 text-xs text-[#162A45] placeholder:text-[#5A6B82]/70 hover:border-[#94A3B8] focus:border-[#F26513] focus:ring-2 focus:ring-[#F26513]/15 outline-none transition">
                            </div>
                        </div>

                        <!-- Status Kesiapsiagaan (Segmented Pills) -->
                        <div>
                            <label class="block text-[11px] font-bold text-[#162A45] mb-1">Status Kesiapsiagaan</label>
                            <input type="hidden" id="bpbd-posko-status" name="status" value="{{ old('status', 'aktif') }}">
                            <div class="grid grid-cols-3 gap-1.5 p-1 rounded-xl bg-[#F8F9FB] border border-[#E5E9F0]">
                                <button type="button" data-modal-status="aktif" onclick="setBpbdModalStatus('aktif')"
                                        class="bpbd-modal-status-btn h-8 rounded-lg text-[11px] font-bold flex items-center justify-center gap-1.5 border transition-all cursor-pointer">
                                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                    <span>Aktif</span>
                                </button>
                                <button type="button" data-modal-status="penuh" onclick="setBpbdModalStatus('penuh')"
                                        class="bpbd-modal-status-btn h-8 rounded-lg text-[11px] font-bold flex items-center justify-center gap-1.5 border transition-all cursor-pointer">
                                    <span class="w-2 h-2 rounded-full bg-red-500"></span>
                                    <span>Penuh</span>
                                </button>
                                <button type="button" data-modal-status="nonaktif" onclick="setBpbdModalStatus('nonaktif')"
                                        class="bpbd-modal-status-btn h-8 rounded-lg text-[11px] font-bold flex items-center justify-center gap-1.5 border transition-all cursor-pointer">
                                    <span class="w-2 h-2 rounded-full bg-slate-400"></span>
                                    <span>Nonaktif</span>
                                </button>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-2.5">
                            <div>
                                <label for="bpbd-posko-capacity" class="block text-[11px] font-bold text-[#162A45] mb-1">Kapasitas Maksimal <span class="text-[#C2410C]">*</span></label>
                                <div class="relative">
                                    <input type="number" id="bpbd-posko-capacity" name="capacity" value="{{ old('capacity', 200) }}" min="1" required onfocus="this.select()"
                                           class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-white pl-3 pr-11 text-xs font-bold font-mono-num text-[#162A45] hover:border-[#94A3B8] focus:border-[#F26513] focus:ring-2 focus:ring-[#F26513]/15 outline-none transition">
                                    <span class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-[11px] font-semibold text-[#5A6B82]">Jiwa</span>
                                </div>
                            </div>
                            <div>
                                <label for="bpbd-posko-occupancy" class="block text-[11px] font-bold text-[#162A45] mb-1">Jumlah Terisi <span class="text-[#C2410C]">*</span></label>
                                <div class="relative">
                                    <input type="number" id="bpbd-posko-occupancy" name="occupancy" value="{{ old('occupancy', 0) }}" min="0" required onfocus="this.select()"
                                           class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-white pl-3 pr-11 text-xs font-bold font-mono-num text-[#162A45] hover:border-[#94A3B8] focus:border-[#F26513] focus:ring-2 focus:ring-[#F26513]/15 outline-none transition">
                                    <span class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-[11px] font-semibold text-[#5A6B82]">Jiwa</span>
                                </div>
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <label for="bpbd-posko-facilities" class="block text-[11px] font-bold text-[#162A45]">Fasilitas Posko <span class="font-normal text-[#5A6B82]">(pisahkan koma atau klik cepat)</span></label>
                            <input type="text" id="bpbd-posko-facilities" name="facilities" value="{{ old('facilities', 'Dapur Umum, Pos Kesehatan, MCK') }}"
                                   oninput="syncBpbdFacilityChips()"
                                   placeholder="Dapur Umum, Pos Kesehatan, MCK, Genset"
                                   class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-white px-3 text-xs text-[#162A45] placeholder:text-[#5A6B82]/70 hover:border-[#94A3B8] focus:border-[#F26513] focus:ring-2 focus:ring-[#F26513]/15 outline-none transition">
                            <div class="flex flex-wrap gap-1 pt-0.5">
                                @foreach(['Dapur Umum', 'Pos Kesehatan', 'MCK', 'Genset', 'Air Bersih', 'Perahu Karet', 'Ruang Logistik'] as $presetFac)
                                    <button type="button" data-fac-chip="{{ $presetFac }}" onclick="toggleBpbdFacilityChip({{ json_encode($presetFac) }})"
                                            class="bpbd-fac-chip inline-flex items-center gap-1 px-2 py-0.5 rounded-lg border text-[11px] font-bold transition-all cursor-pointer bg-[#F8F9FB] text-[#5A6B82] border-[#E5E9F0] hover:border-[#FDBA74] hover:text-[#C2410C]">
                                        <svg class="bpbd-fac-check hidden w-3 h-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                        </svg>
                                        <span class="bpbd-fac-plus">+</span>
                                        <span>{{ $presetFac }}</span>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <!-- KANAN: PETA PICKER & KOORDINAT GPS -->
                    <div class="lg:col-span-6 bg-white border border-[#E5E9F0] rounded-2xl p-4 flex flex-col gap-3 shadow-2xs">
                        <div class="flex items-center justify-between gap-2 border-b border-[#F5F7FA] pb-2">
                            <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#162A45]">2. Titik Lokasi &amp; Koordinat GPS</span>
                            <div class="inline-flex rounded-xl border border-[#E5E9F0] bg-[#F8F9FB] p-0.5 font-bold text-[11px]">
                                <button type="button" data-posko-basemap="osm" onclick="setPoskoModalBasemap('osm')"
                                        class="posko-basemap-btn px-2.5 py-0.5 rounded-lg bg-[#162A45] text-white cursor-pointer transition-colors">
                                    Default
                                </button>
                                <button type="button" data-posko-basemap="satelit" onclick="setPoskoModalBasemap('satelit')"
                                        class="posko-basemap-btn px-2.5 py-0.5 rounded-lg text-[#162A45] hover:bg-[#F5F7FA] cursor-pointer transition-colors">
                                    Satelit
                                </button>
                            </div>
                        </div>

                        <div class="relative w-full h-[34dvh] min-h-[220px] lg:h-[285px] rounded-xl overflow-hidden border border-[#DCE3EC] bg-[#F8F9FB]">
                            <div id="bpbd-posko-modal-map" class="w-full h-full"></div>
                        </div>

                        <!-- Koordinat GPS terpadu di bawah peta -->
                        <div class="rounded-xl bg-[#F8F9FB] border border-[#E5E9F0] p-2.5 space-y-2">
                            <div class="grid grid-cols-2 gap-2.5">
                                <div>
                                    <label for="bpbd-posko-lat" class="block text-[11px] font-bold text-[#5A6B82] mb-1">Latitude GPS <span class="text-[#C2410C]">*</span></label>
                                    <input type="text" id="bpbd-posko-lat" name="latitude" value="{{ old('latitude', '1.3620') }}" required
                                           onchange="syncPoskoMarkerFromInputs()"
                                           class="w-full h-8 rounded-lg border border-[#DCE3EC] bg-white px-2.5 text-xs font-mono font-bold text-[#162A45] focus:border-[#F26513] focus:ring-2 focus:ring-[#F26513]/15 outline-none transition">
                                </div>
                                <div>
                                    <label for="bpbd-posko-lng" class="block text-[11px] font-bold text-[#5A6B82] mb-1">Longitude GPS <span class="text-[#C2410C]">*</span></label>
                                    <input type="text" id="bpbd-posko-lng" name="longitude" value="{{ old('longitude', '109.3050') }}" required
                                           onchange="syncPoskoMarkerFromInputs()"
                                           class="w-full h-8 rounded-lg border border-[#DCE3EC] bg-white px-2.5 text-xs font-mono font-bold text-[#162A45] focus:border-[#F26513] focus:ring-2 focus:ring-[#F26513]/15 outline-none transition">
                                </div>
                            </div>
                            <p class="text-[11px] text-[#5A6B82] flex items-center gap-1.5">
                                <span class="w-1.5 h-1.5 rounded-full bg-[#F26513] shrink-0"></span>
                                <span>Klik pada peta wilayah Kab. Sambas atau geser pin untuk memperbarui koordinat otomatis.</span>
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Fixed Action Footer -->
            <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-3 border-t border-[#E5E9F0] bg-white shrink-0">
                <p class="hidden sm:block text-[11px] text-[#5A6B82]">
                    Data posko langsung tersinkron ke peta publik &amp; layanan rute evakuasi.
                </p>
                <div class="flex items-center gap-2 ml-auto">
                    <button type="button" onclick="closeBpbdPoskoModal()"
                            class="px-4 py-2 rounded-xl border border-[#DCE3EC] bg-white hover:bg-[#F5F7FA] text-xs font-bold text-[#162A45] transition-colors cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" id="bpbd-posko-submit-btn"
                            class="inline-flex items-center gap-1.5 px-5 py-2 rounded-xl bg-[#C2410C] hover:bg-[#9A3412] text-white text-xs font-extrabold shadow-xs transition-all cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        <span id="bpbd-posko-submit-label">Simpan Posko Evakuasi</span>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    const bpbdPoskoItems = @json($poskoJson);
    const bpbdPoskoStoreUrl = @json(route('bpbd.posko.store'));
    const bpbdPoskoUpdateBaseUrl = @json(url('/bpbd/posko'));

    let poskoModalMap = null;
    let poskoModalMarker = null;
    let poskoLastValidCoords = [109.3050, 1.3620];
    let bpbdSelectedDistrict = '';

    function closeBpbdStatusDropdown() {
        const menu = document.getElementById('bpbd-posko-status-menu');
        const trigger = document.getElementById('bpbd-posko-status-trigger');
        const chevron = document.getElementById('bpbd-status-trigger-chevron');
        const currentVal = document.getElementById('bpbd-posko-status-filter')?.value || '';
        if (menu) menu.classList.add('hidden');
        if (trigger) {
            trigger.setAttribute('aria-expanded', 'false');
            trigger.classList.toggle('border-[#F26513]', currentVal !== '');
            trigger.classList.toggle('ring-2', currentVal !== '');
            trigger.classList.toggle('ring-[#F26513]/15', currentVal !== '');
            trigger.classList.toggle('border-[#DCE3EC]', currentVal === '');
        }
        if (chevron) chevron.classList.remove('rotate-180');
    }

    function toggleBpbdStatusDropdown() {
        const menu = document.getElementById('bpbd-posko-status-menu');
        const trigger = document.getElementById('bpbd-posko-status-trigger');
        const chevron = document.getElementById('bpbd-status-trigger-chevron');
        if (!menu || !trigger) return;
        const willOpen = menu.classList.contains('hidden');
        if (willOpen) {
            menu.classList.remove('hidden');
            trigger.setAttribute('aria-expanded', 'true');
            trigger.classList.add('border-[#F26513]', 'ring-2', 'ring-[#F26513]/15');
            trigger.classList.remove('border-[#DCE3EC]');
            if (chevron) chevron.classList.add('rotate-180');
        } else {
            closeBpbdStatusDropdown();
        }
    }

    function selectBpbdPoskoStatus(val) {
        const hidden = document.getElementById('bpbd-posko-status-filter');
        if (hidden) hidden.value = val || '';

        const opts = document.querySelectorAll('#bpbd-posko-status-menu .bpbd-status-opt');
        opts.forEach(opt => {
            const isSelected = (opt.dataset.statusOpt || '') === (val || '');
            opt.setAttribute('aria-selected', isSelected ? 'true' : 'false');
            opt.className = 'bpbd-status-opt w-full px-2.5 py-2 rounded-xl text-xs flex items-center justify-between gap-2 transition-all cursor-pointer border ' +
                (isSelected
                    ? 'bg-[#FFF3E8] text-[#C2410C] border-[#FDBA74]/80 font-extrabold'
                    : 'bg-white text-[#162A45] border-transparent hover:bg-[#F5F7FA] font-semibold');

            const countBadge = opt.querySelector('.bpbd-opt-count');
            if (countBadge) {
                countBadge.className = 'bpbd-opt-count px-1.5 py-0.5 rounded-md text-[11px] font-extrabold font-mono-num ' +
                    (isSelected ? 'bg-[#C2410C] text-white' : 'bg-[#F5F7FA] text-[#5A6B82]');
            }
            const checkEl = opt.querySelector('.bpbd-opt-check');
            if (checkEl) checkEl.classList.toggle('hidden', !isSelected);

            if (isSelected) {
                const dotEl = document.getElementById('bpbd-status-trigger-dot');
                const labelEl = document.getElementById('bpbd-status-trigger-label');
                const countEl = document.getElementById('bpbd-status-trigger-count');
                if (dotEl) dotEl.className = 'w-2 h-2 rounded-full shrink-0 ' + (opt.dataset.dot || 'bg-[#162A45]');
                if (labelEl) labelEl.textContent = opt.dataset.label || 'Semua Status';
                if (countEl) {
                    countEl.textContent = opt.dataset.count || '0';
                    countEl.className = 'px-1.5 py-0.5 rounded-md text-[11px] font-extrabold font-mono-num ' +
                        (val ? 'bg-[#FFF3E8] text-[#C2410C]' : 'bg-[#F5F7FA] text-[#5A6B82]');
                }
            }
        });

        closeBpbdStatusDropdown();
        filterBpbdPoskoList();
    }

    function selectBpbdPoskoDistrict(distKey) {
        bpbdSelectedDistrict = distKey || '';
        document.querySelectorAll('.bpbd-district-chip').forEach(btn => {
            const active = (btn.dataset.districtChip || '') === bpbdSelectedDistrict;
            btn.className = 'bpbd-district-chip whitespace-nowrap shrink-0 sm:flex-auto text-center px-3 py-1 rounded-lg border transition-colors cursor-pointer ' +
                (active
                    ? 'bg-[#162A45] text-white border-[#162A45] shadow-2xs'
                    : 'bg-white text-[#5A6B82] border-[#E5E9F0] hover:text-[#162A45] hover:border-[#CBD5E1]');
        });
        filterBpbdPoskoList();
    }

    function clearBpbdPoskoSearch() {
        const searchEl = document.getElementById('bpbd-posko-search');
        if (searchEl) {
            searchEl.value = '';
            searchEl.focus();
        }
        filterBpbdPoskoList();
    }

    function resetBpbdPoskoFilters() {
        const searchEl = document.getElementById('bpbd-posko-search');
        if (searchEl) searchEl.value = '';
        bpbdSelectedDistrict = '';
        document.querySelectorAll('.bpbd-district-chip').forEach(btn => {
            const active = (btn.dataset.districtChip || '') === '';
            btn.className = 'bpbd-district-chip whitespace-nowrap shrink-0 sm:flex-auto text-center px-3 py-1 rounded-lg border transition-colors cursor-pointer ' +
                (active
                    ? 'bg-[#162A45] text-white border-[#162A45] shadow-2xs'
                    : 'bg-white text-[#5A6B82] border-[#E5E9F0] hover:text-[#162A45] hover:border-[#CBD5E1]');
        });
        selectBpbdPoskoStatus('');
    }

    function filterBpbdPoskoList() {
        const q = (document.getElementById('bpbd-posko-search')?.value || '').toLowerCase().trim();
        const status = document.getElementById('bpbd-posko-status-filter')?.value || '';
        const cards = document.querySelectorAll('#bpbd-posko-grid .bpbd-posko-card');
        const total = cards.length;
        let visibleCount = 0;

        cards.forEach(card => {
            const matchText = !q || (card.dataset.search || '').includes(q);
            const matchStatus = !status || card.dataset.status === status;
            const matchDistrict = !bpbdSelectedDistrict || card.dataset.district === bpbdSelectedDistrict;
            const show = matchText && matchStatus && matchDistrict;
            card.classList.toggle('hidden', !show);
            if (show) visibleCount++;
        });

        const clearSearchBtn = document.getElementById('bpbd-posko-search-clear');
        if (clearSearchBtn) clearSearchBtn.classList.toggle('hidden', q === '');

        const hasFilter = q !== '' || status !== '' || bpbdSelectedDistrict !== '';
        const resetBtn = document.getElementById('bpbd-posko-reset-btn');
        if (resetBtn) resetBtn.classList.toggle('hidden', !hasFilter);

        const visibleBadge = document.getElementById('bpbd-posko-visible-badge');
        if (visibleBadge) {
            visibleBadge.textContent = hasFilter ? `${visibleCount} dari ${total} Posko` : `${total} Posko`;
        }

        const emptyEl = document.getElementById('bpbd-posko-empty-filter');
        if (emptyEl) emptyEl.classList.toggle('hidden', total === 0 || visibleCount > 0);
    }

    document.addEventListener('click', (e) => {
        if (!e.target.closest('#bpbd-status-dropdown')) {
            closeBpbdStatusDropdown();
        }
    });

    function updatePoskoCoordInputs(lat, lng) {
        const latInput = document.getElementById('bpbd-posko-lat');
        const lngInput = document.getElementById('bpbd-posko-lng');
        if (latInput) latInput.value = Number(lat).toFixed(5);
        if (lngInput) lngInput.value = Number(lng).toFixed(5);
        poskoLastValidCoords = [Number(lng), Number(lat)];
    }

    function movePoskoMarker(lng, lat, fly = false) {
        if (!poskoModalMap || !poskoModalMarker) return;
        poskoModalMarker.setLngLat([lng, lat]);
        poskoLastValidCoords = [lng, lat];
        if (fly) {
            poskoModalMap.flyTo({ center: [lng, lat], zoom: 14, speed: 1.3 });
        }
    }

    function syncPoskoMarkerFromInputs() {
        const lat = parseFloat(document.getElementById('bpbd-posko-lat')?.value);
        const lng = parseFloat(document.getElementById('bpbd-posko-lng')?.value);
        if (!Number.isFinite(lat) || !Number.isFinite(lng)) return;
        if (typeof SambasMapGuard !== 'undefined' && !SambasMapGuard.isPointInSambas(lng, lat)) {
            SambasMapGuard.notifyOutsideSambas('Titik koordinat posko harus berada di wilayah Kabupaten Sambas.');
            return;
        }
        movePoskoMarker(lng, lat, true);
    }

    function syncBpbdPoskoCoords(village) {
        if (!village || village.lat === null || village.lat === undefined || village.lng === null || village.lng === undefined) return;
        updatePoskoCoordInputs(village.lat, village.lng);
        movePoskoMarker(Number(village.lng), Number(village.lat), true);
    }

    function setPoskoModalBasemap(mode) {
        if (!poskoModalMap) return;
        ['osm', 'satelit'].forEach(id => {
            if (poskoModalMap.getLayer(id)) {
                poskoModalMap.setLayoutProperty(id, 'visibility', id === mode ? 'visible' : 'none');
            }
        });
        document.querySelectorAll('.posko-basemap-btn').forEach(btn => {
            const active = btn.dataset.poskoBasemap === mode;
            btn.classList.toggle('bg-[#162A45]', active);
            btn.classList.toggle('text-white', active);
            btn.classList.toggle('text-[#162A45]', !active);
        });
    }

    function ensurePoskoModalMap(lng, lat) {
        if (poskoModalMap) {
            poskoModalMap.resize();
            movePoskoMarker(lng, lat, true);
            return;
        }

        if (typeof SambasMapGuard !== 'undefined') {
            SambasMapGuard.loadBoundary();
        }

        poskoModalMap = new maplibregl.Map(SambasMapGuard.getMapOptions({
            container: 'bpbd-posko-modal-map',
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
            center: [lng, lat],
            zoom: 12.5,
            maxZoom: 20
        }));

        SambasMapGuard.applyMask(poskoModalMap);
        poskoModalMap.addControl(new maplibregl.NavigationControl(), 'top-right');

        poskoModalMarker = new maplibregl.Marker({ draggable: true, color: '#F26513' })
            .setLngLat([lng, lat])
            .addTo(poskoModalMap);
        poskoLastValidCoords = [lng, lat];

        poskoModalMarker.on('dragend', () => {
            const pos = poskoModalMarker.getLngLat();
            if (typeof SambasMapGuard !== 'undefined' && !SambasMapGuard.isPointInSambas(pos.lng, pos.lat)) {
                SambasMapGuard.notifyOutsideSambas('Titik posko harus berada di dalam wilayah Kabupaten Sambas.');
                poskoModalMarker.setLngLat(poskoLastValidCoords);
                return;
            }
            updatePoskoCoordInputs(pos.lat, pos.lng);
        });

        poskoModalMap.on('click', (e) => {
            const clickLng = Number(e.lngLat.lng);
            const clickLat = Number(e.lngLat.lat);
            if (typeof SambasMapGuard !== 'undefined' && !SambasMapGuard.isPointInSambas(clickLng, clickLat)) {
                SambasMapGuard.notifyOutsideSambas('Titik posko harus berada di dalam wilayah Kabupaten Sambas.');
                return;
            }
            poskoModalMarker.setLngLat([clickLng, clickLat]);
            updatePoskoCoordInputs(clickLat, clickLng);
        });

        poskoModalMap.on('load', () => {
            poskoModalMap.resize();
        });
    }

    function setBpbdModalStatus(val) {
        const safeVal = ['aktif', 'penuh', 'nonaktif'].includes(val) ? val : 'aktif';
        const hidden = document.getElementById('bpbd-posko-status');
        if (hidden) hidden.value = safeVal;

        const styles = {
            aktif: 'bg-emerald-50 text-emerald-700 border-emerald-300 shadow-2xs',
            penuh: 'bg-red-50 text-red-700 border-red-300 shadow-2xs',
            nonaktif: 'bg-slate-200/80 text-slate-700 border-slate-300 shadow-2xs',
        };
        document.querySelectorAll('.bpbd-modal-status-btn').forEach(btn => {
            const active = btn.dataset.modalStatus === safeVal;
            btn.className = 'bpbd-modal-status-btn h-8 rounded-lg text-[11px] font-bold flex items-center justify-center gap-1.5 border transition-all cursor-pointer ' +
                (active
                    ? styles[safeVal]
                    : 'bg-transparent text-[#5A6B82] border-transparent hover:bg-white hover:text-[#162A45]');
        });
    }

    function syncBpbdFacilityChips() {
        const input = document.getElementById('bpbd-posko-facilities');
        const currentItems = (input?.value || '')
            .split(',')
            .map(s => s.trim().toLowerCase())
            .filter(Boolean);

        document.querySelectorAll('.bpbd-fac-chip').forEach(btn => {
            const name = btn.dataset.facChip || '';
            const active = currentItems.includes(name.toLowerCase());
            const checkSvg = btn.querySelector('.bpbd-fac-check');
            const plusSpan = btn.querySelector('.bpbd-fac-plus');
            if (checkSvg) checkSvg.classList.toggle('hidden', !active);
            if (plusSpan) plusSpan.classList.toggle('hidden', active);
            btn.className = 'bpbd-fac-chip inline-flex items-center gap-1 px-2 py-0.5 rounded-lg border text-[11px] font-bold transition-all cursor-pointer ' +
                (active
                    ? 'bg-[#FFF3E8] text-[#C2410C] border-[#FDBA74]'
                    : 'bg-[#F8F9FB] text-[#5A6B82] border-[#E5E9F0] hover:border-[#FDBA74] hover:text-[#C2410C]');
        });
    }

    function toggleBpbdFacilityChip(name) {
        const input = document.getElementById('bpbd-posko-facilities');
        if (!input) return;
        const items = input.value.split(',').map(s => s.trim()).filter(Boolean);
        const idx = items.findIndex(item => item.toLowerCase() === name.toLowerCase());
        if (idx >= 0) {
            items.splice(idx, 1);
        } else {
            items.push(name);
        }
        input.value = items.join(', ');
        syncBpbdFacilityChips();
    }

    function openBpbdPoskoModal(mode, postId = null, keepOldInputs = false) {
        const modal = document.getElementById('bpbd-posko-modal');
        const form = document.getElementById('bpbd-posko-form');
        const methodInput = document.getElementById('bpbd-posko-method');
        const modeField = document.getElementById('bpbd-posko-mode-field');
        const editIdField = document.getElementById('bpbd-posko-edit-id-field');
        const titleEl = document.getElementById('bpbd-posko-modal-title');
        const submitLabel = document.getElementById('bpbd-posko-submit-label');
        const vsRoot = document.querySelector('#bpbd-posko-form .jage-village-search');

        if (!modal || !form) return;

        let targetLat = 1.3620;
        let targetLng = 109.3050;

        if (mode === 'edit' && postId && bpbdPoskoItems[postId]) {
            const post = bpbdPoskoItems[postId];
            form.action = `${bpbdPoskoUpdateBaseUrl}/${post.id}`;
            if (methodInput) methodInput.disabled = false;
            if (modeField) modeField.value = 'edit';
            if (editIdField) editIdField.value = String(post.id);
            if (titleEl) titleEl.textContent = `Edit Posko: ${post.name}`;
            if (submitLabel) submitLabel.textContent = 'Simpan Perubahan Posko';

            if (!keepOldInputs) {
                document.getElementById('bpbd-posko-name').value = post.name || '';
                document.getElementById('bpbd-posko-address').value = post.address || '';
                document.getElementById('bpbd-posko-phone').value = post.phone || '';
                setBpbdModalStatus(post.status || 'aktif');
                document.getElementById('bpbd-posko-capacity').value = post.capacity ?? 200;
                document.getElementById('bpbd-posko-occupancy').value = post.occupancy ?? 0;
                document.getElementById('bpbd-posko-facilities').value = post.facilities || '';
                updatePoskoCoordInputs(post.latitude, post.longitude);
                if (vsRoot && typeof vsRoot._setVillageById === 'function' && post.village_id) {
                    vsRoot._setVillageById(post.village_id);
                }
                targetLat = Number(post.latitude);
                targetLng = Number(post.longitude);
            } else {
                setBpbdModalStatus(document.getElementById('bpbd-posko-status')?.value || post.status || 'aktif');
                const hiddenVil = vsRoot?.querySelector('.jage-vs-hidden');
                if (vsRoot && typeof vsRoot._setVillageById === 'function' && (!hiddenVil || !hiddenVil.value) && post.village_id) {
                    vsRoot._setVillageById(post.village_id);
                }
                targetLat = parseFloat(document.getElementById('bpbd-posko-lat').value) || Number(post.latitude);
                targetLng = parseFloat(document.getElementById('bpbd-posko-lng').value) || Number(post.longitude);
            }
        } else {
            form.action = bpbdPoskoStoreUrl;
            if (methodInput) methodInput.disabled = true;
            if (modeField) modeField.value = 'create';
            if (editIdField) editIdField.value = '';
            if (titleEl) titleEl.textContent = 'Tambah Titik Posko Evakuasi';
            if (submitLabel) submitLabel.textContent = 'Simpan Posko Evakuasi';

            if (!keepOldInputs) {
                document.getElementById('bpbd-posko-name').value = '';
                document.getElementById('bpbd-posko-address').value = '';
                document.getElementById('bpbd-posko-phone').value = '';
                setBpbdModalStatus('aktif');
                document.getElementById('bpbd-posko-capacity').value = '200';
                document.getElementById('bpbd-posko-occupancy').value = '0';
                document.getElementById('bpbd-posko-facilities').value = 'Dapur Umum, Pos Kesehatan, MCK';
                updatePoskoCoordInputs(1.3620, 109.3050);
                if (vsRoot) {
                    const vsInput = vsRoot.querySelector('.jage-vs-input');
                    const vsHidden = vsRoot.querySelector('.jage-vs-hidden');
                    const vsClear = vsRoot.querySelector('.jage-vs-clear');
                    if (vsInput) vsInput.value = '';
                    if (vsHidden) vsHidden.value = '';
                    if (vsClear) vsClear.classList.add('hidden');
                }
            } else {
                setBpbdModalStatus(document.getElementById('bpbd-posko-status')?.value || 'aktif');
                targetLat = parseFloat(document.getElementById('bpbd-posko-lat').value) || 1.3620;
                targetLng = parseFloat(document.getElementById('bpbd-posko-lng').value) || 109.3050;
            }
        }

        syncBpbdFacilityChips();
        modal.classList.remove('hidden');
        requestAnimationFrame(() => {
            try {
                ensurePoskoModalMap(targetLng, targetLat);
                setTimeout(() => poskoModalMap && poskoModalMap.resize(), 60);
            } catch (err) {
                console.warn('Gagal inisialisasi peta modal posko:', err);
            }
        });
    }

    function closeBpbdPoskoModal() {
        const modal = document.getElementById('bpbd-posko-modal');
        if (modal) modal.classList.add('hidden');
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeBpbdPoskoModal();
            closeBpbdStatusDropdown();
        }
    });

    @if($errors->any())
    document.addEventListener('DOMContentLoaded', () => {
        const prevMode = @json(old('_form_mode', 'create'));
        const prevEditId = @json(old('_edit_post_id'));
        openBpbdPoskoModal(prevMode === 'edit' && prevEditId ? 'edit' : 'create', prevEditId ? Number(prevEditId) : null, true);
    });
    @endif

    function confirmDeleteBpbdPosko(event, form) {
        if (!form || form.dataset.confirmed === '1') {
            return true;
        }
        const postName = form.dataset.poskoName || 'posko ini';
        const message = `Hapus posko ${postName}? Data titik posko evakuasi akan dihapus permanen.`;
        if (typeof window.jageConfirm === 'function') {
            event.preventDefault();
            window.jageConfirm(message, () => {
                form.dataset.confirmed = '1';
                form.submit();
            }, {
                title: 'Hapus Posko',
                confirmText: 'Ya, Hapus',
                danger: true,
            });
            return false;
        }
        return confirm(message);
    }
</script>
@endpush
@endsection
