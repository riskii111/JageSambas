@extends('layouts.app')

@section('title', 'Kelola Posko Desa — Operator Desa')

@section('content')
@php
    $totalPosko = $posts->count();
    $activePosko = $posts->where('status', 'aktif')->count();
    $totalCapacity = (int) $posts->sum('capacity');
    $totalOccupancy = (int) $posts->sum('occupancy');
    $remainingSlots = max(0, $totalCapacity - $totalOccupancy);
    $overallPct = $totalCapacity > 0 ? min(100, round(($totalOccupancy / $totalCapacity) * 100)) : 0;

    $modalPosts = $posts->mapWithKeys(function ($p) {
        $fac = is_array($p->facilities_json) ? implode(', ', $p->facilities_json) : '';
        return [
            $p->id => [
                'id' => $p->id,
                'update_url' => route('desa.posko.update', $p),
                'name' => (string) $p->name,
                'address' => (string) ($p->address ?? ''),
                'phone' => (string) ($p->phone ?? ''),
                'status' => (string) ($p->status ?? 'aktif'),
                'latitude' => (string) $p->latitude,
                'longitude' => (string) $p->longitude,
                'capacity' => (int) $p->capacity,
                'occupancy' => (int) $p->occupancy,
                'facilities' => $fac,
            ],
        ];
    });

    $hasPoskoError = $errors->any() && old('_posko_mode');
    $oldPoskoPayload = $hasPoskoError ? [
        'mode' => old('_posko_mode'),
        'id' => old('_posko_id'),
        'name' => old('name'),
        'address' => old('address'),
        'phone' => old('phone'),
        'status' => old('status', 'aktif'),
        'latitude' => old('latitude'),
        'longitude' => old('longitude'),
        'capacity' => old('capacity', 150),
        'occupancy' => old('occupancy', 0),
        'facilities' => old('facilities', ''),
    ] : null;
@endphp

<div class="space-y-4 w-full max-w-full">

    <!-- HEADER UTAMA -->
    <header class="bg-white border border-slate-200/90 rounded-2xl px-4 py-3 shadow-2xs flex items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
            <div class="w-9 h-9 rounded-xl bg-[#FFF3E8] text-[#EA580C] border border-[#FDBA74]/60 flex items-center justify-center shrink-0 shadow-xs">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                </svg>
            </div>
            <div class="min-w-0">
                <h1 class="text-sm md:text-base font-extrabold text-[#162A45] tracking-tight leading-tight truncate">
                    Kelola Posko Evakuasi · Desa {{ $village->name }}
                </h1>
                <p class="text-[11px] text-slate-500 font-medium leading-snug mt-0.5 truncate">
                    Kec. {{ $village->district?->name ?? 'Sambas' }} · Pembaruan titik aman, fasilitas, dan daya tampung pengungsi desa
                </p>
            </div>
        </div>

        @include('components.profile-badge')
    </header>

    <!-- 3 RINGKASAN KPI POSKO -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <div class="bg-white border border-slate-200/90 rounded-2xl px-4 py-3.5 shadow-2xs flex items-center justify-between gap-3">
            <div>
                <p class="text-[11px] font-semibold text-slate-500">Posko Siaga Aktif</p>
                <div class="flex items-baseline gap-1.5 mt-0.5">
                    <span class="text-xl font-black text-[#162A45] font-mono-num">{{ $activePosko }}</span>
                    <span class="text-xs font-semibold text-slate-400">/ {{ $totalPosko }} titik terdaftar</span>
                </div>
            </div>
            <div class="w-10 h-10 rounded-2xl bg-[#FFF7F2] border border-[#FDBA74]/50 text-[#EA580C] flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
        </div>

        <div class="bg-white border border-slate-200/90 rounded-2xl px-4 py-3.5 shadow-2xs flex items-center justify-between gap-3">
            <div>
                <p class="text-[11px] font-semibold text-slate-500">Pengungsi Tercatat</p>
                <div class="flex items-baseline gap-1.5 mt-0.5">
                    <span class="text-xl font-black text-[#162A45] font-mono-num">{{ number_format($totalOccupancy) }}</span>
                    <span class="text-xs font-semibold text-slate-400">jiwa di posko</span>
                </div>
            </div>
            <div class="w-10 h-10 rounded-2xl bg-sky-50 border border-sky-200/70 text-sky-700 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
            </div>
        </div>

        <div class="bg-white border border-slate-200/90 rounded-2xl px-4 py-3.5 shadow-2xs flex items-center justify-between gap-3">
            <div>
                <p class="text-[11px] font-semibold text-slate-500">Sisa Daya Tampung</p>
                <div class="flex items-baseline gap-1.5 mt-0.5">
                    <span class="text-xl font-black text-[#162A45] font-mono-num">{{ number_format($remainingSlots) }}</span>
                    <span class="text-xs font-semibold text-slate-400">jiwa ({{ $overallPct }}% terisi)</span>
                </div>
            </div>
            <div class="w-10 h-10 rounded-2xl bg-emerald-50 border border-emerald-200/70 text-emerald-700 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                </svg>
            </div>
        </div>
    </div>

    <!-- DAFTAR TITIK POSKO FULL-WIDTH -->
    <div class="bg-white border border-[#E5E9F0] rounded-3xl shadow-2xs overflow-hidden">
        <div class="px-4 md:px-6 py-3.5 bg-[#F8F9FB]/70 border-b border-[#E5E9F0] flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-extrabold text-[#162A45]">Daftar Titik Posko Evakuasi Desa</h2>
                <p class="text-[11px] text-[#5A6B82]">Pantau kesiapan bangunan evakuasi dan perbarui jumlah pengungsi sewaktu-waktu</p>
            </div>
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white border border-[#DCE3EC] text-[#5A6B82] text-[11px] font-semibold">
                Penambahan titik posko dikelola Admin BPBD
            </span>
        </div>

        @if($posts->isNotEmpty())
            <div class="px-4 md:px-6 py-3 bg-[#F8F9FB] border-b border-[#E5E9F0] flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                <div class="relative flex-1 min-w-0">
                    <svg class="w-3.5 h-3.5 text-[#5A6B82] pointer-events-none absolute left-3 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <input type="text" id="desa-posko-search" oninput="filterDesaPoskoList()"
                           placeholder="Cari nama posko, alamat, atau fasilitas..."
                           class="w-full h-9 rounded-xl border border-[#DCE3EC] pl-9 pr-3 text-xs font-medium text-[#162A45] bg-white placeholder:text-[#5A6B82]/75 focus:border-[#F26513] focus:ring-2 focus:ring-[#F26513]/15 outline-none transition">
                </div>
                <select id="desa-posko-status-filter" onchange="filterDesaPoskoList()"
                        aria-label="Filter status posko"
                        class="h-9 rounded-xl border border-[#DCE3EC] bg-white px-3 text-xs font-bold text-[#162A45] focus:border-[#F26513] focus:ring-2 focus:ring-[#F26513]/15 outline-none cursor-pointer sm:w-44">
                    <option value="">Semua Status</option>
                    <option value="aktif">Aktif · Siaga</option>
                    <option value="penuh">Penuh</option>
                    <option value="nonaktif">Nonaktif</option>
                </select>
                <button type="button" id="desa-posko-reset-btn" onclick="resetDesaPoskoFilters()"
                        class="hidden inline-flex items-center justify-center gap-1.5 h-9 px-3 rounded-xl border border-[#DCE3EC] bg-white hover:bg-[#F5F7FA] text-xs font-bold text-[#162A45] transition-colors cursor-pointer shrink-0">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                    <span>Reset Filter</span>
                </button>
            </div>

            <div id="desa-posko-list" class="divide-y divide-slate-100">
                @foreach($posts as $post)
                    @php
                        $percentage = $post->capacity > 0 ? min(100, round(($post->occupancy / $post->capacity) * 100)) : 0;
                        $remaining = max(0, (int) $post->capacity - (int) $post->occupancy);
                        $barColor = $percentage >= 90 ? 'bg-rose-500' : ($percentage >= 70 ? 'bg-amber-500' : 'bg-[#162A45]');
                        $facilities = is_array($post->facilities_json) ? $post->facilities_json : [];
                        $desaSearchText = strtolower($post->name . ' ' . ($post->address ?? '') . ' ' . implode(' ', $facilities));
                        $statusChip = match ($post->status) {
                            'aktif' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                            'penuh' => 'bg-rose-50 text-rose-700 border-rose-200',
                            default => 'bg-slate-100 text-slate-600 border-slate-200',
                        };
                        $statusLabel = match ($post->status) {
                            'aktif' => 'Aktif · Siaga',
                            'penuh' => 'Penuh',
                            default => 'Nonaktif',
                        };
                    @endphp
                    <div class="desa-posko-item px-4 md:px-6 py-4 hover:bg-[#FFF7F2]/45 transition-colors grid grid-cols-1 lg:grid-cols-12 gap-4 items-center"
                         data-search="{{ $desaSearchText }}"
                         data-status="{{ $post->status }}">
                        <!-- Kiri: Identitas Posko, Lokasi & Fasilitas -->
                        <div class="lg:col-span-5 flex items-start gap-3.5 min-w-0">
                            <div class="w-11 h-11 rounded-2xl bg-[#FFF7F2] border border-[#FDBA74]/50 text-[#EA580C] flex items-center justify-center shrink-0 mt-0.5">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                                </svg>
                            </div>
                            <div class="min-w-0 flex-1 space-y-1.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="font-extrabold text-sm text-[#162A45] leading-snug">{{ $post->name }}</h3>
                                    <span class="px-2.5 py-0.5 rounded-full border text-[11px] font-bold shrink-0 {{ $statusChip }}">
                                        {{ $statusLabel }}
                                    </span>
                                </div>

                                @if($post->address)
                                    <p class="text-xs text-slate-500 leading-relaxed">{{ $post->address }}</p>
                                @endif

                                <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1 text-[11px] text-slate-500">
                                    <span class="font-mono font-semibold text-[#162A45]">{{ $post->latitude }}, {{ $post->longitude }}</span>
                                    <a href="https://www.google.com/maps?q={{ $post->latitude }},{{ $post->longitude }}"
                                       target="_blank" rel="noopener noreferrer"
                                       class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-[#FFF7F2] border border-[#FDBA74]/60 font-bold text-[#EA580C] hover:bg-[#162A45] hover:border-[#162A45] hover:text-white transition">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        </svg>
                                        <span>Buka Maps</span>
                                    </a>
                                    @if($post->phone)
                                        <span class="text-slate-300">·</span>
                                        <span class="font-medium text-slate-600">{{ $post->phone }}</span>
                                    @endif
                                </div>

                                @if(count($facilities) > 0)
                                    <div class="flex flex-wrap items-center gap-1.5 pt-1 w-full">
                                        @foreach($facilities as $fac)
                                            <span class="flex-auto inline-flex items-center justify-center gap-1 px-2.5 py-1 rounded-lg bg-[#F5F7FA] border border-[#DCE3EC] text-[10.5px] sm:text-[11px] font-bold text-[#162A45] whitespace-nowrap">
                                                <svg class="w-3 h-3 text-[#162A45] shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                                </svg>
                                                <span>{{ $fac }}</span>
                                            </span>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </div>

                        <!-- Tengah: Progress Bar Kapasitas -->
                        <div class="lg:col-span-4 space-y-1.5">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-semibold text-slate-500">Daya Tampung</span>
                                <span class="font-extrabold text-[#162A45] font-mono-num">
                                    {{ $post->occupancy }} / {{ $post->capacity }} Jiwa
                                    <span class="text-slate-400 font-semibold">({{ $percentage }}%)</span>
                                </span>
                            </div>
                            <div class="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden">
                                <div class="h-full {{ $barColor }} rounded-full transition-all duration-300" style="width: {{ $percentage }}%"></div>
                            </div>
                            <p class="text-[11px] text-slate-400">Tersedia {{ $remaining }} tempat lagi</p>
                        </div>

                        <!-- Kanan: Tombol Aksi -->
                        <div class="lg:col-span-3 grid grid-cols-2 sm:flex items-center lg:justify-end gap-2">
                            <button type="button"
                                    onclick="openEditPoskoModal({{ $post->id }})"
                                    class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-[#162A45] text-[#162A45] hover:text-white text-xs font-bold transition-all cursor-pointer">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                </svg>
                                <span>Edit Posko</span>
                            </button>

                            <form method="POST"
                                  action="{{ route('desa.posko.destroy', $post) }}"
                                  data-posko-name="{{ $post->name }}"
                                  onsubmit="return confirmDeleteDesaPosko(event, this)"
                                  class="w-full sm:w-auto">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        class="w-full sm:w-auto inline-flex items-center justify-center gap-1 px-3 py-2 rounded-xl bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white border border-rose-200/80 hover:border-rose-600 text-xs font-bold transition-all cursor-pointer">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                    </svg>
                                    <span>Hapus</span>
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>

            <div id="desa-posko-empty-filter" class="hidden p-10 text-center space-y-3">
                <div class="w-11 h-11 rounded-2xl bg-[#F8F9FB] border border-[#E5E9F0] text-[#5A6B82] flex items-center justify-center mx-auto shadow-2xs">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>
                <div class="space-y-1 max-w-md mx-auto">
                    <p class="text-sm font-extrabold text-[#162A45]">Tidak ada posko yang sesuai dengan filter aktif.</p>
                    <p class="text-xs text-[#5A6B82]">Coba ubah kata kunci pencarian atau pilih status kesiapsiagaan lainnya.</p>
                </div>
                <div>
                    <button type="button" onclick="resetDesaPoskoFilters()"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#162A45] hover:bg-[#F26513] text-white text-xs font-bold transition-colors cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                        </svg>
                        <span>Reset Filter</span>
                    </button>
                </div>
            </div>
        @else
            <div class="p-10 text-center space-y-3">
                <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5"/>
                    </svg>
                </div>
                <div class="space-y-1 max-w-md mx-auto">
                    <p class="text-sm font-bold text-[#162A45]">Belum ada posko terdaftar di Desa {{ $village->name }}</p>
                    <p class="text-xs text-slate-500">
                        Penambahan titik posko resmi dikelola oleh Admin BPBD Kab. Sambas. Sementara itu, warga dapat diarahkan ke posko resmi terdekat di Kec. {{ $village->district?->name ?? 'Sambas' }} di bawah.
                    </p>
                </div>
            </div>
        @endif
    </div>

    <!-- REFERENSI POSKO RESMI & TERDEKAT DI KECAMATAN YANG SAMA (SINKRON DATA BPBD / PUBLIK) -->
    @if(isset($districtPosts) && $districtPosts->isNotEmpty())
        <div class="bg-white border border-slate-200/90 rounded-2xl shadow-2xs overflow-hidden">
            <div class="px-4 md:px-6 py-3.5 bg-slate-50/70 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-sm font-extrabold text-[#162A45]">
                            Posko Resmi &amp; Terdekat di Kec. {{ $village->district?->name ?? 'Sambas' }}
                        </h2>
                        <span class="px-2 py-0.5 rounded-full bg-[#FFF7F2] border border-[#FDBA74]/60 text-[#EA580C] text-[11px] font-extrabold">
                            {{ $districtPosts->count() }} Posko di Kecamatan
                        </span>
                    </div>
                    <p class="text-[11px] text-slate-500 mt-0.5">
                        Data sinkron dengan Info Posko Publik &amp; BPBD ({{ $kabupatenPostsCount ?? $districtPosts->count() }} posko aktif se-Kab. Sambas · hanya baca untuk rujukan evakuasi)
                    </p>
                </div>
                <a href="{{ route('posko.index') }}"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-[#162A45] text-xs font-bold transition shrink-0 whitespace-nowrap">
                    <span>Lihat Semua Posko Kab. Sambas</span>
                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                    </svg>
                </a>
            </div>

            <div class="divide-y divide-slate-100">
                @foreach($districtPosts as $dp)
                    @php
                        $dpPct = $dp->capacity > 0 ? min(100, round(($dp->occupancy / $dp->capacity) * 100)) : 0;
                        $dpRem = max(0, (int) $dp->capacity - (int) $dp->occupancy);
                        $dpBar = $dpPct >= 90 ? 'bg-rose-500' : ($dpPct >= 70 ? 'bg-amber-500' : 'bg-[#162A45]');
                        $dpFac = is_array($dp->facilities_json) ? $dp->facilities_json : [];
                    @endphp
                    <div class="px-4 md:px-6 py-4 hover:bg-slate-50/60 transition-colors grid grid-cols-1 lg:grid-cols-12 gap-4 items-center">
                        <div class="lg:col-span-6 space-y-1.5 min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                @if($dp->source_note)
                                    <span class="px-2 py-0.5 rounded-md bg-[#162A45] text-white text-[11px] font-bold">Resmi Renkon BPBD</span>
                                @endif
                                <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[11px] font-bold">
                                    {{ ucfirst((string) ($dp->status ?: 'aktif')) }}
                                </span>
                                <span class="text-[11px] font-semibold text-[#162A45]">Desa {{ $dp->village?->name }}</span>
                            </div>
                            <h3 class="font-extrabold text-sm text-[#162A45] leading-snug">{{ $dp->name }}</h3>
                            @if($dp->address || $dp->access_mode)
                                <p class="text-xs text-slate-500">
                                    {{ $dp->address ?: 'Desa ' . ($dp->village?->name ?? '-') }}
                                    @if($dp->access_mode)
                                        <span class="text-slate-300 mx-1">·</span>
                                        <span class="font-medium text-slate-600">{{ $dp->access_mode }}</span>
                                    @endif
                                </p>
                            @endif
                            @if(count($dpFac) > 0)
                                <div class="flex flex-wrap items-center gap-1.5 pt-1 w-full">
                                    @foreach($dpFac as $fac)
                                        <span class="flex-auto inline-flex items-center justify-center gap-1 px-2.5 py-1 rounded-lg bg-[#F5F7FA] border border-[#DCE3EC] text-[10.5px] sm:text-[11px] font-bold text-[#162A45] whitespace-nowrap">
                                            <svg class="w-3 h-3 text-[#162A45] shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                            </svg>
                                            <span>{{ $fac }}</span>
                                        </span>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        <div class="lg:col-span-4 space-y-1.5">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-semibold text-slate-500">Daya Tampung</span>
                                <span class="font-extrabold text-[#162A45] font-mono-num">
                                    {{ $dp->occupancy }} / {{ $dp->capacity }} Jiwa
                                    <span class="text-slate-400 font-semibold">({{ $dpPct }}%)</span>
                                </span>
                            </div>
                            <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
                                <div class="h-full {{ $dpBar }} rounded-full" style="width: {{ $dpPct }}%"></div>
                            </div>
                            <p class="text-[11px] text-slate-400">Tersedia {{ $dpRem }} tempat · {{ $dp->phone ?: '0821-4930-0028' }}</p>
                        </div>

                        <div class="lg:col-span-2 flex items-center lg:justify-end">
                            <a href="https://www.google.com/maps/dir/?api=1&destination={{ $dp->latitude }},{{ $dp->longitude }}&travelmode=driving"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-[#FFF7F2] hover:bg-[#162A45] border border-[#FDBA74]/60 hover:border-[#162A45] text-[#EA580C] hover:text-white text-xs font-bold transition whitespace-nowrap">
                                <span>Rute Maps</span>
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                                </svg>
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>

<!-- MODAL TENGAH EDIT POSKO DESA -->
<div id="posko-modal"
     class="native-sheet-backdrop fixed inset-0 z-[70] hidden flex items-center justify-center p-3 sm:p-6"
     role="dialog"
     aria-modal="true"
     aria-labelledby="posko-modal-title">

    <!-- Backdrop Gelap -->
    <div id="posko-modal-backdrop"
         onclick="closePoskoModal()"
         class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs opacity-0 transition-opacity duration-200"></div>

    <!-- Panel Modal di Tengah -->
    <div id="posko-modal-panel"
         class="native-sheet-card native-sheet-card--flex relative z-10 w-full max-w-xl max-h-[90dvh] bg-white rounded-3xl shadow-[0_24px_70px_-15px_rgba(15,23,42,0.28)] border border-slate-200/70 flex flex-col overflow-hidden opacity-0 scale-95 translate-y-2 transition-all duration-200 ease-out">
        <div class="sm:hidden w-10 h-1 rounded-full bg-slate-300 mx-auto mt-2.5 shrink-0"></div>
        <form id="posko-modal-form" method="POST" action="" class="flex flex-col flex-1 min-h-0">
            @csrf
            <input type="hidden" name="_method" id="posko-form-method" value="PATCH">
            <input type="hidden" name="_posko_mode" id="posko-form-mode" value="edit">
            <input type="hidden" name="_posko_id" id="posko-form-id" value="">

            <!-- Header Modal -->
            <div class="px-5 py-4 sm:px-6 border-b border-slate-100 bg-gradient-to-r from-[#FFF7F2]/90 via-white to-[#F8FAFC] flex items-start justify-between gap-3 shrink-0">
                <div class="flex items-start gap-3 min-w-0">
                    <div class="w-10 h-10 rounded-2xl bg-[#1D3557]/10 text-[#1D3557] flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5"/>
                        </svg>
                    </div>
                    <div>
                        <h2 id="posko-modal-title" class="text-base font-extrabold text-[#162A45]">Edit Data Posko</h2>
                        <p id="posko-modal-subtitle" class="text-xs text-slate-500 mt-0.5">Perbarui kapasitas, jumlah pengungsi, atau status siaga posko</p>
                    </div>
                </div>

                <button type="button"
                        onclick="closePoskoModal()"
                        aria-label="Tutup modal posko"
                        class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200/80 text-slate-500 hover:text-[#162A45] flex items-center justify-center transition cursor-pointer shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <!-- Body Modal -->
            <div class="flex-1 overflow-y-auto px-5 py-4 sm:px-6 sm:py-5 space-y-3.5">
                @if($hasPoskoError)
                    <div class="rounded-2xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs text-red-700 space-y-1">
                        <p class="font-extrabold">Periksa kembali data posko:</p>
                        <ul class="list-disc pl-4 space-y-0.5 font-medium">
                            @foreach($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                <div>
                    <label for="posko-input-name" class="block text-xs font-semibold text-slate-700 mb-1">Nama Posko / Gedung Evakuasi <span class="text-rose-500">*</span></label>
                    <input type="text" id="posko-input-name" name="name" required
                           placeholder="Contoh: Gedung Serbaguna Desa {{ $village->name }}"
                           class="w-full rounded-2xl border border-slate-200 px-3.5 py-2 text-xs text-slate-800 bg-slate-50/75 focus:bg-white placeholder:text-slate-400 focus:border-[#1D3557] focus:ring-2 focus:ring-[#1D3557]/15 outline-none transition">
                </div>

                <div>
                    <label for="posko-input-address" class="block text-xs font-semibold text-slate-700 mb-1">Alamat Lengkap Posko</label>
                    <input type="text" id="posko-input-address" name="address"
                           placeholder="Contoh: Jl. Raya Desa {{ $village->name }} No. 10"
                           class="w-full rounded-2xl border border-slate-200 px-3.5 py-2 text-xs text-slate-800 bg-slate-50/75 focus:bg-white placeholder:text-slate-400 focus:border-[#1D3557] focus:ring-2 focus:ring-[#1D3557]/15 outline-none transition">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="posko-input-phone" class="block text-xs font-semibold text-slate-700 mb-1">No. Kontak Posko</label>
                        <input type="text" id="posko-input-phone" name="phone"
                               placeholder="0812xxxxxxxx"
                               class="w-full rounded-2xl border border-slate-200 px-3.5 py-2 text-xs text-slate-800 bg-slate-50/75 focus:bg-white placeholder:text-slate-400 focus:border-[#1D3557] focus:ring-2 focus:ring-[#1D3557]/15 outline-none transition">
                    </div>
                    <div>
                        <label for="posko-select-status" class="block text-xs font-semibold text-slate-700 mb-1">Status Kesiapsiagaan</label>
                        <select id="posko-select-status" name="status"
                                class="w-full rounded-2xl border border-slate-200 px-3.5 py-2 text-xs text-slate-800 bg-slate-50/75 focus:bg-white focus:border-[#1D3557] focus:ring-2 focus:ring-[#1D3557]/15 outline-none transition">
                            <option value="aktif">Aktif (Siaga)</option>
                            <option value="penuh">Penuh</option>
                            <option value="nonaktif">Nonaktif</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="posko-input-lat" class="block text-xs font-semibold text-slate-700 mb-1">Latitude GPS <span class="text-rose-500">*</span></label>
                        <input type="text" id="posko-input-lat" name="latitude" required
                               class="w-full rounded-2xl border border-slate-200 px-3.5 py-2 text-xs font-mono text-slate-800 bg-slate-50/75 focus:bg-white focus:border-[#1D3557] focus:ring-2 focus:ring-[#1D3557]/15 outline-none transition">
                    </div>
                    <div>
                        <label for="posko-input-lng" class="block text-xs font-semibold text-slate-700 mb-1">Longitude GPS <span class="text-rose-500">*</span></label>
                        <input type="text" id="posko-input-lng" name="longitude" required
                               class="w-full rounded-2xl border border-slate-200 px-3.5 py-2 text-xs font-mono text-slate-800 bg-slate-50/75 focus:bg-white focus:border-[#1D3557] focus:ring-2 focus:ring-[#1D3557]/15 outline-none transition">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="posko-input-capacity" class="block text-xs font-semibold text-slate-700 mb-1">Kapasitas Maksimal (Jiwa) <span class="text-rose-500">*</span></label>
                        <input type="number" id="posko-input-capacity" name="capacity" min="1" required onfocus="this.select()"
                               class="w-full rounded-2xl border border-slate-200 px-3.5 py-2 text-xs text-slate-800 bg-slate-50/75 focus:bg-white focus:border-[#1D3557] focus:ring-2 focus:ring-[#1D3557]/15 outline-none transition">
                    </div>
                    <div>
                        <label for="posko-input-occupancy" class="block text-xs font-semibold text-slate-700 mb-1">Jumlah Terisi (Jiwa) <span class="text-rose-500">*</span></label>
                        <input type="number" id="posko-input-occupancy" name="occupancy" min="0" required onfocus="this.select()"
                               class="w-full rounded-2xl border border-slate-200 px-3.5 py-2 text-xs text-slate-800 bg-slate-50/75 focus:bg-white focus:border-[#1D3557] focus:ring-2 focus:ring-[#1D3557]/15 outline-none transition">
                    </div>
                </div>

                <div>
                    <label for="posko-input-facilities" class="block text-xs font-semibold text-slate-700 mb-1">Fasilitas Posko (pisahkan dengan koma)</label>
                    <input type="text" id="posko-input-facilities" name="facilities"
                           placeholder="Dapur Umum, Pos Kesehatan, MCK, Listrik Genset"
                           class="w-full rounded-2xl border border-slate-200 px-3.5 py-2 text-xs text-slate-800 bg-slate-50/75 focus:bg-white placeholder:text-slate-400 focus:border-[#1D3557] focus:ring-2 focus:ring-[#1D3557]/15 outline-none transition">
                </div>
            </div>

            <!-- Footer Modal -->
            <div class="px-5 py-3.5 sm:px-6 border-t border-slate-100 bg-slate-50/60 flex items-center justify-end gap-2.5 shrink-0">
                <button type="button"
                        onclick="closePoskoModal()"
                        class="px-4 py-2.5 rounded-2xl border border-slate-200 bg-white hover:bg-slate-100 text-xs font-bold text-slate-600 transition cursor-pointer">
                    Batal
                </button>
                <button type="submit"
                        id="posko-submit-btn"
                        class="flex-1 sm:flex-none px-6 py-2.5 rounded-2xl bg-[#162A45] hover:bg-[#1E3A5F] text-white text-xs font-extrabold shadow-sm transition-all flex items-center justify-center gap-2 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                    </svg>
                    <span id="posko-submit-label">Simpan Data Posko</span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    const jageModalPosts = @json($modalPosts);
    const jageOldPosko = @json($oldPoskoPayload);
    let jagePoskoCloseTimer = null;

    function showPoskoModalShell() {
        if (jagePoskoCloseTimer) {
            clearTimeout(jagePoskoCloseTimer);
            jagePoskoCloseTimer = null;
        }
        const modal = document.getElementById('posko-modal');
        const backdrop = document.getElementById('posko-modal-backdrop');
        const panel = document.getElementById('posko-modal-panel');
        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
        requestAnimationFrame(function () {
            backdrop.classList.remove('opacity-0');
            panel.classList.remove('opacity-0', 'scale-95', 'translate-y-2');
        });
    }

    function openEditPoskoModal(postId, useOld) {
        const data = jageModalPosts[postId];
        if (!data) return;

        const form = document.getElementById('posko-modal-form');
        form.action = data.update_url;
        document.getElementById('posko-form-method').value = 'PATCH';
        document.getElementById('posko-form-mode').value = 'edit';
        document.getElementById('posko-form-id').value = data.id;

        document.getElementById('posko-modal-title').textContent = 'Edit Data Posko';
        document.getElementById('posko-modal-subtitle').textContent = 'Perbarui kapasitas, jumlah pengungsi, atau status siaga posko';
        document.getElementById('posko-submit-label').textContent = 'Simpan Perubahan';

        const src = (useOld && jageOldPosko && String(jageOldPosko.id) === String(data.id)) ? jageOldPosko : data;
        document.getElementById('posko-input-name').value = src.name || '';
        document.getElementById('posko-input-address').value = src.address || '';
        document.getElementById('posko-input-phone').value = src.phone || '';
        document.getElementById('posko-select-status').value = src.status || 'aktif';
        document.getElementById('posko-input-lat').value = src.latitude || '';
        document.getElementById('posko-input-lng').value = src.longitude || '';
        document.getElementById('posko-input-capacity').value = src.capacity ?? 0;
        document.getElementById('posko-input-occupancy').value = src.occupancy ?? 0;
        document.getElementById('posko-input-facilities').value = src.facilities || '';

        showPoskoModalShell();
    }

    function closePoskoModal() {
        const modal = document.getElementById('posko-modal');
        const backdrop = document.getElementById('posko-modal-backdrop');
        const panel = document.getElementById('posko-modal-panel');
        if (!modal || modal.classList.contains('hidden')) return;

        backdrop.classList.add('opacity-0');
        panel.classList.add('opacity-0', 'scale-95', 'translate-y-2');
        document.body.classList.remove('overflow-hidden');

        jagePoskoCloseTimer = setTimeout(function () {
            modal.classList.add('hidden');
        }, 180);
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closePoskoModal();
        }
    });

    document.addEventListener('DOMContentLoaded', function () {
        if (jageOldPosko && jageOldPosko.mode === 'edit' && jageOldPosko.id) {
            openEditPoskoModal(jageOldPosko.id, true);
        }
    });

    function confirmDeleteDesaPosko(event, form) {
        if (!form || form.dataset.confirmed === '1') {
            return true;
        }
        const postName = form.dataset.poskoName || 'posko ini';
        const message = `Hapus posko ${postName}? Data titik posko evakuasi akan dihapus permanen.`;
        if (typeof window.jageConfirm === 'function') {
            event.preventDefault();
            window.jageConfirm(message, function () {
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

    function filterDesaPoskoList() {
        const q = (document.getElementById('desa-posko-search')?.value || '').toLowerCase().trim();
        const status = document.getElementById('desa-posko-status-filter')?.value || '';
        const items = document.querySelectorAll('#desa-posko-list .desa-posko-item');
        const total = items.length;
        let visibleCount = 0;

        items.forEach(function (item) {
            const matchText = !q || (item.dataset.search || '').includes(q);
            const matchStatus = !status || item.dataset.status === status;
            const show = matchText && matchStatus;
            item.classList.toggle('hidden', !show);
            if (show) visibleCount++;
        });

        const hasFilter = q !== '' || status !== '';
        const resetBtn = document.getElementById('desa-posko-reset-btn');
        if (resetBtn) resetBtn.classList.toggle('hidden', !hasFilter);

        const emptyEl = document.getElementById('desa-posko-empty-filter');
        if (emptyEl) emptyEl.classList.toggle('hidden', total === 0 || visibleCount > 0);
    }

    function resetDesaPoskoFilters() {
        const searchEl = document.getElementById('desa-posko-search');
        const statusEl = document.getElementById('desa-posko-status-filter');
        if (searchEl) searchEl.value = '';
        if (statusEl) statusEl.value = '';
        filterDesaPoskoList();
    }
</script>
@endsection
