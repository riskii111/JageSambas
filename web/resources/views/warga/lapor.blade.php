@extends('layouts.app')

@section('title', 'Form Lapor Banjir Cepat — JageSambas')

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
    .lapor-hover-popup,
    .lapor-hover-popup * {
        pointer-events: none !important;
    }
    #mini-map .maplibregl-canvas {
        cursor: crosshair;
    }
    #mini-map.is-dragging .maplibregl-canvas {
        cursor: grabbing;
    }
    @keyframes coordFlash {
        0% { box-shadow: 0 0 0 3px rgba(242, 101, 19, 0.35); border-color: #162A45; background-color: #FFF7F2; }
        100% { box-shadow: 0 0 0 0 rgba(242, 101, 19, 0); }
    }
    .coord-updated-flash {
        animation: coordFlash 0.65s ease-out;
    }
    @keyframes laporLivePulse {
        0% { transform: scale(0.95); opacity: 0.75; }
        70% { transform: scale(2.1); opacity: 0; }
        100% { transform: scale(2.1); opacity: 0; }
    }
    .lapor-live-marker {
        position: relative;
        width: 16px;
        height: 16px;
        pointer-events: none;
    }
    .lapor-live-marker::before {
        content: '';
        position: absolute;
        inset: -3px;
        border-radius: 9999px;
        background: rgba(14, 165, 233, 0.35);
        animation: laporLivePulse 2s cubic-bezier(0.24, 0, 0.38, 1) infinite;
    }
    .lapor-live-marker::after {
        content: '';
        position: absolute;
        inset: 1px;
        border-radius: 9999px;
        background: #0284C7;
        border: 2.5px solid #FFFFFF;
        box-shadow: 0 2px 6px rgba(2, 132, 199, 0.45);
    }
    @media (prefers-reduced-motion: reduce) {
        .lapor-live-marker::before {
            animation: none;
        }
    }
</style>
@endpush

@section('content')
<div class="space-y-4 w-full">

    <!-- 1. TOP HEADER BAR: SEJAJAR DENGAN PUNCAK SIDEBAR -->
    <header class="bg-white border border-[#5A6B82]/25 rounded-2xl px-4 py-3 shadow-2xs flex items-center justify-between gap-3">
        <!-- Sisi Kiri: Judul & Subjudul -->
        <div class="flex items-center gap-3 min-w-0">
            <div class="w-9 h-9 rounded-xl bg-[#FFF3E8] text-[#EA580C] border border-[#FDBA74]/60 flex items-center justify-center shadow-xs shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                </svg>
            </div>
            <div class="min-w-0">
                <h1 class="text-sm md:text-base font-extrabold text-[#162A45] tracking-tight leading-tight truncate">Form Lapor Banjir Cepat</h1>
                <p class="text-[11px] text-[#5A6B82] font-medium leading-snug mt-0.5 truncate">Laporan Anda akan diperiksa Operator Desa sebelum ditampilkan di peta publik</p>
            </div>
        </div>

        <!-- Sisi Kanan: Badge Profil Pelapor -->
        @include('components.profile-badge')
    </header>

    <!-- 2. LAYOUT GRID 2 KOLOM SEJAJAR PENUH (Desktop lg:grid-cols-12, kolom kanan menyamai tinggi kiri lewat peta fleksibel) -->
    <form method="POST" action="{{ route('warga.lapor.store') }}" enctype="multipart/form-data" class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start lg:items-stretch">
        @csrf

        <!-- ========================================== -->
        <!-- KOLOM KIRI (lg:col-span-7): KARTU FORM UTAMA -->
        <!-- ========================================== -->
        <div class="lg:col-span-7 bg-white border border-[#E5E9F0] rounded-3xl p-5 md:p-6 shadow-2xs space-y-4">

            <!-- Strip Orientasi 3 Langkah Pelaporan -->
            <div class="rounded-2xl bg-[#F8F9FB] border border-[#E5E9F0] p-3 space-y-2" aria-label="Alur pengisian formulir laporan">
                <div class="flex flex-wrap items-center justify-between gap-2 text-[11px]">
                    <span class="font-extrabold text-[#162A45]">Panduan 3 Langkah Pelaporan</span>
                    <div class="flex items-center gap-2 font-semibold text-[#5A6B82]">
                        <span class="inline-flex items-center gap-1">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#F26513]"></span>
                            <span class="text-[#162A45] font-bold">Wajib</span>
                        </span>
                        <span aria-hidden="true">·</span>
                        <span>Opsional</span>
                    </div>
                </div>
                <ol class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                    <li class="rounded-xl bg-white border border-[#162A45]/20 px-3 py-2 shadow-2xs">
                        <span class="block text-xs font-extrabold text-[#162A45] leading-snug">1. Lokasi Kejadian</span>
                        <span class="block text-[11px] text-[#5A6B82] mt-0.5 leading-snug"><strong class="text-[#EA580C]">Wajib</strong> Desa &amp; GPS · Opsional Dusun/RT</span>
                    </li>
                    <li class="rounded-xl bg-white border border-[#E5E9F0] px-3 py-2 shadow-2xs">
                        <span class="block text-xs font-extrabold text-[#162A45] leading-snug">2. Kondisi &amp; Tinggi Air</span>
                        <span class="block text-[11px] text-[#5A6B82] mt-0.5 leading-snug"><strong class="text-[#EA580C]">Wajib</strong> Pilih tinggi genangan</span>
                    </li>
                    <li class="rounded-xl bg-white border border-[#F26513]/35 px-3 py-2 shadow-2xs">
                        <span class="block text-xs font-extrabold text-[#162A45] leading-snug">3. Foto &amp; Kirim</span>
                        <span class="block text-[11px] text-[#5A6B82] mt-0.5 leading-snug"><strong class="text-[#EA580C]">Wajib</strong> 1–3 foto &amp; cerita</span>
                    </li>
                </ol>
            </div>

            <!-- Indikator Auto-Simpan Draft Offline -->
            <div id="lapor-draft-banner"
                 class="hidden rounded-2xl bg-sky-50 border border-sky-200 px-3.5 py-2 flex flex-wrap items-center justify-between gap-2 text-[11px]">
                <span id="lapor-draft-status" class="font-bold text-sky-900">Draft lokal tersimpan otomatis di perangkat ini.</span>
                <button type="button" onclick="clearLaporDraft(true)"
                        class="text-[11px] font-extrabold text-sky-800 hover:text-red-700 underline cursor-pointer">
                    Hapus Draft
                </button>
            </div>
            
            <!-- Desa Lokasi Kejadian (Pencarian Desa Khusus Kab. Sambas) -->
            <div>
                <label for="village-select_search" class="block text-xs font-bold text-[#162A45] mb-1.5 flex items-center justify-between">
                    <span>Desa Lokasi Kejadian (Kab. Sambas)</span>
                    <span class="text-[11px] text-red-600 font-bold">* Wajib</span>
                </label>
                @include('components.village-search', [
                    'id' => 'village-select',
                    'name' => 'village_id',
                    'districts' => $districts,
                    'selected' => old('village_id'),
                    'required' => true,
                    'theme' => 'warga',
                    'onSelect' => 'onLaporVillageSelected',
                    'placeholder' => 'Cari nama desa di Kabupaten Sambas...',
                ])
            </div>

            <!-- Dusun & RT/RW -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="dusun-input" class="block text-xs font-bold text-[#162A45] mb-1.5">Dusun <span class="text-[11px] font-medium text-[#5A6B82]">(Opsional)</span></label>
                    <input id="dusun-input"
                           type="text"
                           name="dusun"
                           maxlength="120"
                           value="{{ old('dusun') }}"
                           placeholder="Contoh: Dusun Mekar Jaya"
                           class="w-full rounded-xl border border-[#5A6B82]/35 px-3 py-2 text-xs text-[#162A45] bg-[#F5F7FA]/60 focus:bg-white hover:border-[#F26513] focus:border-[#162A45] focus:ring-2 focus:ring-[#F26513]/30 transition-all outline-none">
                </div>
                <div>
                    <label for="rtrw-input" class="block text-xs font-bold text-[#162A45] mb-1.5">RT / RW <span class="text-[11px] font-medium text-[#5A6B82]">(Opsional)</span></label>
                    <input id="rtrw-input"
                           type="text"
                           name="rt_rw"
                           maxlength="40"
                           value="{{ old('rt_rw') }}"
                           placeholder="Contoh: RT 02 / RW 01"
                           class="w-full rounded-xl border border-[#5A6B82]/35 px-3 py-2 text-xs text-[#162A45] bg-[#F5F7FA]/60 focus:bg-white hover:border-[#F26513] focus:border-[#162A45] focus:ring-2 focus:ring-[#F26513]/30 transition-all outline-none">
                </div>
            </div>

            <!-- Blok Lokasi Ringkas: Input Koordinat GPS & Tombol Otomatis -->
            <div class="bg-[#F5F7FA]/70 border border-[#5A6B82]/25 rounded-2xl p-4 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-bold text-[#162A45] flex items-center gap-1.5 min-w-0">
                        <svg class="w-4 h-4 text-[#5A6B82] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                        <span class="truncate">Koordinat (GPS)</span>
                    </span>
                    <span class="text-[10.5px] text-[#5A6B82] font-semibold bg-white border border-[#DCE3EC] px-2 py-0.5 rounded-md whitespace-nowrap shrink-0">Presisi 6 Desimal</span>
                </div>

                @php
                    $defaultLatStr = number_format((float) ($defaultLat ?? 1.219500), 6, '.', '');
                    $defaultLngStr = number_format((float) ($defaultLng ?? 109.170500), 6, '.', '');
                @endphp
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="lat-input" class="block text-[11px] font-bold text-[#5A6B82] mb-1">Latitude GPS</label>
                        <input id="lat-input" type="text" inputmode="decimal" name="latitude" value="{{ old('latitude', $defaultLatStr) }}" required placeholder="Contoh: 1.419448"
                               class="w-full rounded-xl border border-[#5A6B82]/35 px-3 py-2 text-xs font-mono font-semibold bg-white text-[#162A45] hover:border-[#F26513] focus:border-[#162A45] focus:ring-2 focus:ring-[#F26513]/30 transition-all outline-none">
                    </div>
                    <div>
                        <label for="lng-input" class="block text-[11px] font-bold text-[#5A6B82] mb-1">Longitude GPS</label>
                        <input id="lng-input" type="text" inputmode="decimal" name="longitude" value="{{ old('longitude', $defaultLngStr) }}" required placeholder="Contoh: 109.306989"
                               class="w-full rounded-xl border border-[#5A6B82]/35 px-3 py-2 text-xs font-mono font-semibold bg-white text-[#162A45] hover:border-[#F26513] focus:border-[#162A45] focus:ring-2 focus:ring-[#F26513]/30 transition-all outline-none">
                    </div>
                </div>

                <p class="text-[11px] text-[#5A6B82] leading-relaxed">
                    Klik titik pada peta, geser pin merah, gunakan GPS otomatis, atau ketik/tempel koordinat manual (mis. dari Google Maps).
                </p>

                <div class="grid grid-cols-2 sm:flex sm:items-center sm:justify-between gap-1.5 sm:gap-2 pt-1">
                    <button type="button" 
                            onclick="ambilGps()" 
                            id="btn-gps" 
                            class="w-full sm:w-auto px-2.5 sm:px-3.5 py-2 rounded-xl bg-[#162A45] hover:bg-[#1E3A5F] text-white text-[11px] sm:text-xs font-bold transition-all shadow-xs flex items-center justify-center gap-1.5 cursor-pointer hover:scale-[1.01] active:scale-95 whitespace-nowrap">
                        <svg class="w-3.5 h-3.5 text-[#FDBA74] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-2.21 0-4 1.79-4 4s1.79 4 4 4 4-1.79 4-4-1.79-4-4-4zm8.94 3A8.994 8.994 0 0013 3.06V1h-2v2.06A8.994 8.994 0 003.06 11H1v2h2.06A8.994 8.994 0 0011 20.94V23h2v-2.06A8.994 8.994 0 0020.94 13H23v-2h-2.06zM12 19c-3.87 0-7-3.13-7-7s3.13-7 7-7 7 3.13 7 7-3.13 7-7 7z"/>
                        </svg>
                        <span class="sm:hidden">Lokasi Live</span>
                        <span class="hidden sm:inline">Gunakan Lokasi Live</span>
                    </button>
                    <span id="lapor-live-gps-badge" class="w-full sm:w-auto min-w-0 inline-flex items-center justify-center gap-1.5 px-2 sm:px-2.5 py-1.5 sm:py-1 rounded-xl sm:rounded-full bg-white border border-[#DCE3EC] text-[10.5px] sm:text-[11px] font-bold text-[#5A6B82]">
                        <span id="lapor-live-gps-dot" class="w-2 h-2 rounded-full bg-sky-500 shrink-0"></span>
                        <span id="lapor-live-gps-text" class="truncate">Mendeteksi lokasi live...</span>
                    </span>
                </div>
                <p id="gps-detect-status" class="hidden text-[11px] font-bold rounded-xl px-3 py-2 border"></p>

                <!-- Slot Penempatan Peta Mini di Mobile (< 1024px / < 768px) -->
                <div id="mobile-map-slot" class="pt-2 empty:hidden"></div>
            </div>

            <!-- Perkiraan Tinggi Air (Grid Kartu Padat & Rapi) -->
            <div>
                <label class="block text-xs font-bold text-[#162A45] mb-1.5 flex items-center justify-between">
                    <span>Perkiraan Tinggi Air</span>
                    <span class="text-[11px] text-red-600 font-bold">* Wajib</span>
                </label>
                @php
                    $waterIcons = [
                        'mata_kaki'   => ['sub' => '~15 cm'],
                        'selutut'     => ['sub' => '~45 cm'],
                        'sepinggang'  => ['sub' => '~80 cm'],
                        'sedada_plus' => ['sub' => '>110 cm'],
                        'tidak_yakin' => ['sub' => 'Estimasi'],
                    ];
                @endphp
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
                    @foreach($waterLevels as $key => $label)
                        @php $info = $waterIcons[$key] ?? ['sub' => '']; @endphp
                        <label class="relative flex items-center gap-2.5 p-2.5 rounded-xl border border-[#DCE3EC] bg-[#F8F9FB] hover:bg-[#FFF7F2] cursor-pointer transition-all has-[:checked]:bg-[#FFF3E8] has-[:checked]:border-[#F26513] has-[:checked]:ring-2 has-[:checked]:ring-[#F26513]/25 group min-h-14 {{ $key === 'tidak_yakin' ? 'col-span-2 sm:col-span-2' : '' }}">
                            <input type="radio" name="water_level" value="{{ $key }}" @checked(old('water_level', 'selutut') === $key) class="sr-only">
                            <span class="w-7 h-7 rounded-lg bg-white border border-[#E5E9F0] text-[#162A45] flex items-center justify-center shrink-0">
                                <svg class="w-3.5 h-3.5 text-[#5A6B82]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 2.69l5.66 5.66a8 8 0 11-11.31 0z"/>
                                </svg>
                            </span>
                            <div class="overflow-hidden">
                                <span class="block text-[11px] font-extrabold text-[#162A45] truncate leading-tight">{{ $label }}</span>
                                @if($info['sub'])
                                    <span class="block text-[11px] font-semibold text-[#5A6B82] leading-tight mt-0.5">{{ $key === 'tidak_yakin' ? 'Estimasi diverifikasi petugas desa' : $info['sub'] }}</span>
                                @endif
                            </div>
                        </label>
                    @endforeach
                </div>
            </div>

            <!-- Dropzone Multi-Foto Kondisi Lapangan (Wajib Min. 1, Maks. 3 Foto) -->
            <div>
                <label for="photo-input" class="block text-xs font-bold text-[#162A45] mb-1.5 flex items-center justify-between gap-2">
                    <span>Foto Kondisi Lapangan</span>
                    <span class="flex items-center gap-2">
                        <span class="text-[11px] text-[#5A6B82] font-medium">1–3 foto · Maks. 4MB/foto</span>
                        <span class="text-[11px] text-red-600 font-bold">* Wajib</span>
                    </span>
                </label>

                <div id="dropzone-container"
                     class="border-2 border-dashed border-[#5A6B82]/40 rounded-2xl p-3.5 bg-[#F5F7FA]/60 hover:border-[#F26513] transition-all relative group min-h-[108px] flex flex-col justify-center">

                    <input type="file"
                           name="photos[]"
                           id="photo-input"
                           accept="image/jpeg,image/png,image/webp,image/*"
                           multiple
                           onchange="handlePhotoPreview(event)"
                           class="sr-only">

                    <!-- Prompt Awal Saat Belum Ada Foto -->
                    <button type="button"
                            id="photo-upload-prompt"
                            onclick="triggerLaporPhotoPicker()"
                            class="w-full py-2 flex flex-col items-center justify-center gap-1 text-center cursor-pointer">
                        <div class="w-8 h-8 rounded-xl bg-white border border-[#5A6B82]/25 text-[#162A45] mx-auto flex items-center justify-center shadow-xs group-hover:scale-105 transition-transform">
                            <svg class="w-4 h-4 text-[#5A6B82]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                        </div>
                        <p class="text-xs font-bold text-[#162A45]">Klik atau seret 1–3 foto kondisi banjir ke sini</p>
                        <p class="text-[11px] text-[#5A6B82]">Minimal 1 foto bukti wajib · Maksimal 3 foto (JPG, PNG, WEBP)</p>
                    </button>

                    <!-- Grid Preview Multi-Foto (1-3 Slot Rapi) -->
                    <div id="photo-preview-container" class="hidden space-y-2">
                        <div id="photo-preview-grid" class="grid grid-cols-3 gap-2.5"></div>
                        <div class="flex items-center justify-between text-[11px] pt-0.5">
                            <span id="photo-count-status" class="font-semibold text-emerald-700">1 dari 3 foto terpilih</span>
                            <button type="button"
                                    onclick="clearAllSelectedPhotos()"
                                    class="text-[#64748B] hover:text-red-600 font-semibold transition-colors cursor-pointer">
                                Hapus semua
                            </button>
                        </div>
                    </div>
                </div>

                <p id="photo-client-error" class="hidden mt-1.5 text-[11px] font-semibold text-red-600"></p>
                @error('photos')
                    <p class="mt-1.5 text-[11px] font-semibold text-red-600">{{ $message }}</p>
                @enderror
                @error('photos.*')
                    <p class="mt-1.5 text-[11px] font-semibold text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Cerita Kondisi di Lapangan -->
            <div>
                <label for="description-input" class="block text-xs font-bold text-[#162A45] mb-1.5 flex items-center justify-between">
                    <span>Cerita Kondisi di Lapangan</span>
                    <span class="text-[11px] text-red-600 font-bold">* Wajib</span>
                </label>
                <textarea id="description-input" 
                          name="description" 
                          rows="3" 
                          minlength="8"
                          required 
                          placeholder="Contoh: Depan SDN 02 Dusun Mekar Jaya air sudah selutut sejak pukul 06.00, arus deras dan mulai masuk pekarangan rumah..." 
                          class="w-full rounded-xl border border-[#5A6B82]/35 px-3.5 py-2.5 text-xs text-[#162A45] bg-[#F5F7FA]/60 focus:bg-white hover:border-[#F26513] focus:border-[#162A45] focus:ring-2 focus:ring-[#F26513]/30 transition-all outline-none leading-relaxed">{{ old('description') }}</textarea>
                <div class="flex items-center gap-1.5 mt-1 text-[11px] text-[#5A6B82]">
                    <svg class="w-3.5 h-3.5 shrink-0 text-[#5A6B82]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>Narasi dapat dirapikan otomatis oleh asisten cerdas JageSambas tanpa mengubah fakta kejadian.</span>
                </div>
            </div>

            <!-- Tombol Kirim Laporan (CTA Oranye Aksi Lapangan Warga) -->
            <button type="submit" 
                    id="lapor-submit-btn"
                    class="w-full py-3.5 rounded-xl bg-[#F26513] hover:bg-[#D9530A] text-white font-extrabold text-sm shadow-md transition-all duration-200 transform hover:scale-[1.01] active:scale-95 flex items-center justify-center gap-2 cursor-pointer disabled:opacity-75 disabled:cursor-not-allowed disabled:transform-none">
                <svg id="lapor-submit-icon" class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
                </svg>
                <svg id="lapor-submit-spinner" class="hidden w-4 h-4 text-white animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <span id="lapor-submit-label">Kirim Laporan Banjir</span>
            </button>
        </div>

        <!-- ============================================== -->
        <!-- KOLOM KANAN (lg:col-span-5): PETA PRATINJAU + ALUR VERIFIKASI -->
        <!-- ============================================== -->
        <div id="desktop-map-slot" class="lg:col-span-5 flex flex-col gap-3.5">
            <!-- Kartu 1: Pratinjau Titik Koordinat (Tinggi Fleksibel Menyamai Kolom Form Kiri) -->
            <div id="card-pratinjau-map" class="lg:flex-1 bg-white border border-[#E5E9F0] rounded-3xl p-4 shadow-2xs flex flex-col gap-2.5">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-xl bg-[#FFF3E8] text-[#EA580C] border border-[#FDBA74]/60 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a2 2 0 01-2.828 0l-4.243-4.243a8 8 0 1111.314 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <h3 class="text-xs font-extrabold text-[#162A45]">Pratinjau Titik Koordinat</h3>
                        <p class="text-[11px] text-[#5A6B82] truncate">Kerawanan ML, titik banjir &amp; posko terdekat</p>
                    </div>
                </div>

                <!-- Kontrol Toggle Basemap & Overlay Mini Map (Rapi 2-Baris Mobile, Inline Desktop) -->
                <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-1.5 text-[11px] font-bold w-full">
                    <div class="grid grid-cols-2 sm:inline-flex rounded-xl border border-[#5A6B82]/25 bg-[#F5F7FA] p-0.5 text-[11px] font-bold w-full sm:w-auto">
                        <button type="button" data-lapor-basemap="osm" onclick="setLaporBasemap('osm')"
                                class="lapor-basemap-btn w-full sm:w-auto text-center px-2 py-1 sm:py-0.5 rounded-lg bg-[#162A45] text-white cursor-pointer transition-colors">
                            Default
                        </button>
                        <button type="button" data-lapor-basemap="satelit" onclick="setLaporBasemap('satelit')"
                                class="lapor-basemap-btn w-full sm:w-auto text-center px-2 py-1 sm:py-0.5 rounded-lg text-[#162A45] hover:bg-white cursor-pointer transition-colors">
                            Satelit
                        </button>
                    </div>
                    <button type="button" id="btn-lapor-kerawanan" onclick="toggleLaporKerawanan()"
                            class="w-full sm:w-auto text-center px-2 py-1.5 sm:py-1 rounded-xl sm:rounded-lg border border-[#5A6B82]/30 bg-[#F5F7FA] text-[#162A45] transition-colors cursor-pointer truncate">
                        Kerawanan ML
                    </button>
                    <div class="col-span-2 grid grid-cols-3 gap-1.5 sm:contents">
                        <button type="button" id="btn-lapor-villages" onclick="toggleLaporVillages()"
                                class="w-full sm:w-auto text-center px-2 py-1.5 sm:py-1 rounded-xl sm:rounded-lg border border-[#162A45]/30 bg-[#162A45] text-white transition-colors cursor-pointer truncate">
                            Desa Banjir
                        </button>
                        <button type="button" id="btn-lapor-floods" onclick="toggleLaporFloods()"
                                class="w-full sm:w-auto text-center px-2 py-1.5 sm:py-1 rounded-xl sm:rounded-lg border border-purple-700/30 bg-purple-600 text-white transition-colors cursor-pointer truncate">
                            Banjir
                        </button>
                        <button type="button" id="btn-lapor-posko" onclick="toggleLaporPosko()"
                                class="w-full sm:w-auto text-center px-2 py-1.5 sm:py-1 rounded-xl sm:rounded-lg border border-sky-700/30 bg-sky-600 text-white transition-colors cursor-pointer truncate">
                            Posko
                        </button>
                    </div>
                </div>

                <!-- Kotak Peta (Tinggi Responsif Berbasis dvh agar Proporsional di Mobile & Desktop) -->
                <div class="rounded-2xl overflow-hidden border border-[#E5E9F0] shadow-inner relative h-[42dvh] min-h-[260px] sm:h-[280px] lg:h-auto lg:flex-1 lg:min-h-[360px]">
                    <div id="mini-map" class="w-full h-full lg:absolute lg:inset-0"></div>
                </div>

                <!-- Bar Koordinat Presisi di Bawah Peta (Bebas Halangan Peta) -->
                <div class="bg-[#F5F7FA]/80 border border-[#5A6B82]/25 rounded-xl px-2.5 py-1.5 flex items-center justify-between text-[11px] font-mono font-bold text-[#162A45]">
                    <span>Lat: <span id="preview-lat" class="text-[#5A6B82]">{{ old('latitude', $defaultLatStr) }}</span></span>
                    <span>Lng: <span id="preview-lng" class="text-[#5A6B82]">{{ old('longitude', $defaultLngStr) }}</span></span>
                </div>

                <!-- Aksi Cek Lokasi Terpilih (Google Maps & 360° + Rute Google Maps) -->
                <div class="grid grid-cols-2 gap-2">
                    <a id="lapor-place-link"
                       href="https://www.google.com/maps/search/?api=1&query={{ old('latitude', $defaultLatStr) }},{{ old('longitude', $defaultLngStr) }}"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="w-full inline-flex items-center justify-center whitespace-nowrap px-2 sm:px-3 py-2 rounded-xl bg-[#162A45] hover:bg-[#1E3A5F] text-white text-[11px] font-bold transition-colors leading-none">
                        <span class="sm:hidden">Lokasi &amp; 360° ↗</span>
                        <span class="hidden sm:inline">Cek Lokasi &amp; 360° ↗</span>
                    </a>
                    <a id="lapor-gmaps-link"
                       href="https://www.google.com/maps/dir/?api=1&destination={{ old('latitude', $defaultLatStr) }},{{ old('longitude', $defaultLngStr) }}&travelmode=driving"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="w-full inline-flex items-center justify-center whitespace-nowrap px-2 sm:px-3 py-2 rounded-xl bg-[#FFF3E8] hover:bg-[#FFE6CE] text-[#EA580C] border border-[#FDBA74]/70 text-[11px] font-bold transition-colors leading-none">
                        <span class="sm:hidden">Rute Maps ↗</span>
                        <span class="hidden sm:inline">Rute Google Maps ↗</span>
                    </a>
                </div>

                <!-- Legenda Ringkas -->
                <div class="bg-[#F8F9FB] border border-[#E5E9F0] rounded-2xl p-2.5 sm:p-3 space-y-2">
                    <div class="flex flex-wrap items-center gap-1.5 text-[11px] font-semibold text-[#162A45]">
                        <span class="flex-auto sm:flex-initial inline-flex items-center justify-center sm:justify-start gap-1.5 px-2.5 py-1 rounded-lg bg-white border border-[#E5E9F0] whitespace-nowrap">
                            <span class="w-2.5 h-2.5 rounded-full bg-red-600 shrink-0"></span>
                            <span>Pin Laporan Anda</span>
                        </span>
                        <span class="w-full sm:w-auto flex flex-wrap items-center justify-between sm:justify-start gap-x-1 sm:gap-x-2 gap-y-1 px-1.5 sm:px-2.5 py-1.5 rounded-lg bg-white border border-[#E5E9F0] text-[9.5px] sm:text-[11px]" title="Penanda desa terdampak banjir BPBD 2017–2025">
                            <span>Pin Banjir (<span id="lapor-legend-flood-villages">124</span>):</span>
                            <span class="inline-flex items-center gap-1 sm:gap-2">
                                <span class="inline-flex items-center gap-0.5 sm:gap-1"><span class="w-2 h-2 rounded-full bg-red-600 inline-block"></span>&ge;5th</span>
                                <span class="inline-flex items-center gap-0.5 sm:gap-1"><span class="w-2 h-2 rounded-full bg-orange-600 inline-block"></span>3–4th</span>
                                <span class="inline-flex items-center gap-0.5 sm:gap-1"><span class="w-2 h-2 rounded-full bg-yellow-500 inline-block"></span>1–2th</span>
                            </span>
                        </span>
                        <span class="flex-auto sm:flex-initial inline-flex items-center justify-center sm:justify-start gap-1.5 px-2.5 py-1 rounded-lg bg-white border border-[#E5E9F0] whitespace-nowrap">
                            <span class="w-2.5 h-2.5 rounded-full bg-purple-600 shrink-0"></span>
                            <span>Banjir (<span id="lapor-legend-flood-count">0</span>)</span>
                        </span>
                        <span class="flex-auto sm:flex-initial inline-flex items-center justify-center sm:justify-start gap-1.5 px-2.5 py-1 rounded-lg bg-white border border-[#E5E9F0] whitespace-nowrap">
                            <span class="w-2.5 h-2.5 rounded-full bg-sky-600 shrink-0"></span>
                            <span>Posko (<span id="lapor-legend-posko-count">0</span>)</span>
                        </span>
                        <span class="flex-auto sm:flex-initial inline-flex items-center justify-center sm:justify-start gap-2 px-2.5 py-1 rounded-lg bg-white border border-[#E5E9F0] text-[#5A6B82] whitespace-nowrap">
                            <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-xs bg-red-500/80"></span> Tinggi</span>
                            <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-xs bg-amber-400/85"></span> Sedang</span>
                            <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-xs bg-emerald-500/80"></span> Rendah</span>
                        </span>
                    </div>

                    <p class="text-[11px] text-[#5A6B82] leading-snug flex items-start gap-1.5">
                        <svg class="w-3.5 h-3.5 shrink-0 text-[#FDBA74] mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>Geser pin merah atau klik pada peta untuk mengatur koordinat lokasi secara presisi.</span>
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

            <!-- Kartu 2: Alur Verifikasi & Panduan Singkat Foto -->
            <div class="bg-white border border-[#E5E9F0] rounded-3xl p-4 shadow-2xs space-y-2.5">
                <div class="flex items-center gap-2.5 pb-2 border-b border-[#E5E9F0]">
                    <div class="w-7 h-7 rounded-lg bg-[#FFF3E8] text-[#EA580C] border border-[#FDBA74]/60 flex items-center justify-center shrink-0">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2"/>
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-xs font-extrabold text-[#162A45]">Alur Verifikasi Laporan</h3>
                        <p class="text-[11px] text-[#5A6B82]">3 tahap validasi sebelum tayang di peta publik</p>
                    </div>
                </div>

                <!-- 3 Tahap Status Laporan (Ringkas & Rapi) -->
                <ol class="divide-y divide-[#E5E9F0] text-xs">
                    <li class="flex items-start gap-2.5 pb-2">
                        <span class="w-5 h-5 rounded-full bg-[#162A45] text-white font-extrabold text-[11px] flex items-center justify-center shrink-0 mt-0.5">1</span>
                        <p class="text-[11px] text-[#5A6B82] leading-snug"><strong class="text-[#162A45]">Laporan Dikirim:</strong> tersimpan dengan status <strong class="text-[#162A45]">Menunggu</strong> verifikasi.</p>
                    </li>
                    <li class="flex items-start gap-2.5 py-2">
                        <span class="w-5 h-5 rounded-full bg-[#F26513] text-white font-extrabold text-[11px] flex items-center justify-center shrink-0 mt-0.5">2</span>
                        <p class="text-[11px] text-[#5A6B82] leading-snug"><strong class="text-[#162A45]">Pemeriksaan Operator Desa:</strong> cek data, lokasi, dan foto lapangan.</p>
                    </li>
                    <li class="flex items-start gap-2.5 pt-2">
                        <span class="w-5 h-5 rounded-full bg-emerald-600 text-white font-extrabold text-[11px] flex items-center justify-center shrink-0 mt-0.5">3</span>
                        <p class="text-[11px] text-[#5A6B82] leading-snug"><strong class="text-[#162A45]">Tayang di Peta Publik:</strong> tampil di peta kewaspadaan &amp; diteruskan ke BPBD.</p>
                    </li>
                </ol>

                <!-- Tips Foto Lapangan -->
                <div class="pt-2.5 border-t border-[#E5E9F0] space-y-1 text-[11px] text-[#5A6B82]">
                    <p class="font-extrabold text-[#162A45] text-[11px]">Panduan Singkat Foto Lapangan</p>
                    <p class="leading-snug">Sertakan patokan tinggi air (pagar/tiang/ban), hindari cahaya berlawanan, dan <strong class="text-[#162A45]">utamakan keselamatan</strong> saat memotret.</p>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
let miniMap = null;
let reportMarker = null;
let laporLiveMarker = null;
let laporLiveWatchId = null;
let laporManualLocationLocked = {{ (old('latitude') || old('longitude') || old('village_id')) ? 'true' : 'false' }};
let laporHasFirstLiveFix = false;
let lastLiveCoords = null;
let gpsStatusHideTimer = null;
let lastValidLat = 1.2195;
let lastValidLng = 109.1705;
let laporDetectSeq = 0;
let lastMapPickAt = 0;
let lastVillageSelectionKey = '';
let laporDesaGeoJson = null;
let laporSelectedAdm4 = '';
const laporFloodMarkers = [];
const laporPoskoMarkers = [];
const laporRasterBounds = @json($rasterBounds);
let laporKerawananVisible = false;
let laporVillagesVisible = true;
let laporFloodsVisible = true;
let laporPoskoVisible = true;

const escLaporHtml = (s) => String(s ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;');

function syncLaporMarkerGroup(markers, visible) {
    markers.forEach(m => {
        const el = m.getElement();
        if (el) el.style.display = visible ? '' : 'none';
        if (!visible && m.getPopup()?.isOpen()) m.togglePopup();
    });
}

function setLaporToggleVisual(id, isActive, activeBg, activeBorder) {
    const btn = document.getElementById(id);
    if (!btn) return;
    btn.classList.toggle(activeBg, isActive);
    btn.classList.toggle(activeBorder, isActive);
    btn.classList.toggle('text-white', isActive);
    btn.classList.toggle('bg-[#F5F7FA]', !isActive);
    btn.classList.toggle('text-[#162A45]', !isActive);
    btn.classList.toggle('border-[#5A6B82]/30', !isActive);
}

function setLaporBasemap(mode) {
    if (!miniMap) return;
    ['osm', 'satelit'].forEach(id => {
        if (miniMap.getLayer(id)) {
            miniMap.setLayoutProperty(id, 'visibility', id === mode ? 'visible' : 'none');
        }
    });
    document.querySelectorAll('.lapor-basemap-btn').forEach(btn => {
        const active = btn.dataset.laporBasemap === mode;
        btn.classList.toggle('bg-[#162A45]', active);
        btn.classList.toggle('text-white', active);
        btn.classList.toggle('text-[#162A45]', !active);
    });
}

function toggleLaporKerawanan() {
    if (!miniMap || !miniMap.getLayer('lapor-kerawanan-raster-layer')) return;
    laporKerawananVisible = !laporKerawananVisible;
    miniMap.setLayoutProperty('lapor-kerawanan-raster-layer', 'visibility', laporKerawananVisible ? 'visible' : 'none');
    setLaporToggleVisual('btn-lapor-kerawanan', laporKerawananVisible, 'bg-[#162A45]', 'border-[#162A45]/30');
}

function toggleLaporVillages() {
    if (!miniMap || !miniMap.getLayer('lapor-village-points-circle')) return;
    laporVillagesVisible = !laporVillagesVisible;
    miniMap.setLayoutProperty('lapor-village-points-circle', 'visibility', laporVillagesVisible ? 'visible' : 'none');
    setLaporToggleVisual('btn-lapor-villages', laporVillagesVisible, 'bg-[#162A45]', 'border-[#162A45]/30');
}

function toggleLaporFloods() {
    laporFloodsVisible = !laporFloodsVisible;
    syncLaporMarkerGroup(laporFloodMarkers, laporFloodsVisible);
    setLaporToggleVisual('btn-lapor-floods', laporFloodsVisible, 'bg-purple-600', 'border-purple-700/30');
}

function toggleLaporPosko() {
    laporPoskoVisible = !laporPoskoVisible;
    syncLaporMarkerGroup(laporPoskoMarkers, laporPoskoVisible);
    setLaporToggleVisual('btn-lapor-posko', laporPoskoVisible, 'bg-sky-600', 'border-sky-700/30');
}

// Sinkronisasi Avatar Pengguna
function syncUserAvatar() {
    if (typeof refreshAllAvatars === 'function') {
        refreshAllAvatars();
        return;
    }
    const savedPhoto = localStorage.getItem('jagesambas_pp_{{ auth()->id() }}');
    const avatarImg = document.getElementById('header-avatar-img');
    const avatarInitial = document.getElementById('header-avatar-initial');

    if (savedPhoto && savedPhoto.trim() !== '') {
        if (avatarImg) {
            avatarImg.src = savedPhoto;
            avatarImg.classList.remove('hidden');
        }
        if (avatarInitial) avatarInitial.classList.add('hidden');
    } else {
        if (avatarImg) {
            avatarImg.src = '';
            avatarImg.classList.add('hidden');
        }
        if (avatarInitial) avatarInitial.classList.remove('hidden');
    }
}

function parseCoordValue(raw) {
    if (raw === null || raw === undefined) return NaN;
    const cleaned = String(raw).trim().replace(',', '.');
    if (cleaned === '' || !/^-?\d+(\.\d+)?$/.test(cleaned)) return NaN;
    const num = Number(cleaned);
    return Number.isFinite(num) ? num : NaN;
}

function flashCoordInputs() {
    ['lat-input', 'lng-input'].forEach(id => {
        const el = document.getElementById(id);
        if (!el) return;
        el.classList.remove('coord-updated-flash');
        void el.offsetWidth;
        el.classList.add('coord-updated-flash');
    });
}

function highlightSelectedVillageOnMap(adm4Code, villageName) {
    laporSelectedAdm4 = String(adm4Code || '').trim();
    if (!miniMap || !miniMap.getLayer('lapor-selected-desa-outline')) return;

    if (laporSelectedAdm4) {
        miniMap.setFilter('lapor-selected-desa-outline', ['==', ['get', 'code_adm4'], laporSelectedAdm4]);
        if (miniMap.getLayer('lapor-selected-desa-fill')) {
            miniMap.setFilter('lapor-selected-desa-fill', ['==', ['get', 'code_adm4'], laporSelectedAdm4]);
        }
    } else if (villageName) {
        miniMap.setFilter('lapor-selected-desa-outline', ['==', ['get', 'desa'], String(villageName)]);
        if (miniMap.getLayer('lapor-selected-desa-fill')) {
            miniMap.setFilter('lapor-selected-desa-fill', ['==', ['get', 'desa'], String(villageName)]);
        }
    } else {
        miniMap.setFilter('lapor-selected-desa-outline', ['==', ['get', 'code_adm4'], '__none__']);
        if (miniMap.getLayer('lapor-selected-desa-fill')) {
            miniMap.setFilter('lapor-selected-desa-fill', ['==', ['get', 'code_adm4'], '__none__']);
        }
    }
}

// Update Nilai Koordinat di Input & Tampilan Preview
function updateCoords(lat, lng, fly = false, opts = {}) {
    const numLat = Number(lat);
    const numLng = Number(lng);
    const preserveInput = Boolean(opts.preserveInput);
    const silentOutside = Boolean(opts.silentOutside);
    const shouldFlash = Boolean(opts.flash);
    const latInput = document.getElementById('lat-input');
    const lngInput = document.getElementById('lng-input');
    const pLat = document.getElementById('preview-lat');
    const pLng = document.getElementById('preview-lng');

    if (!Number.isFinite(numLat) || !Number.isFinite(numLng) || !SambasMapGuard.isPointInSambas(numLng, numLat)) {
        if (!preserveInput) {
            const fallbackLat = Number(lastValidLat).toFixed(6);
            const fallbackLng = Number(lastValidLng).toFixed(6);
            if (latInput) latInput.value = fallbackLat;
            if (lngInput) lngInput.value = fallbackLng;
            if (pLat) pLat.textContent = fallbackLat;
            if (pLng) pLng.textContent = fallbackLng;
            if (reportMarker) reportMarker.setLngLat([lastValidLng, lastValidLat]);
        }
        if (!silentOutside) {
            SambasMapGuard.notifyOutsideSambas('Titik lokasi harus berada di dalam wilayah Kabupaten Sambas.');
            setGpsDetectStatus('Titik koordinat berada di luar wilayah Kabupaten Sambas. Pilih titik di dalam peta atau masukkan koordinat wilayah Kab. Sambas.', false);
        }
        return false;
    }

    lastValidLat = numLat;
    lastValidLng = numLng;
    const latFormatted = numLat.toFixed(6);
    const lngFormatted = numLng.toFixed(6);

    if (!preserveInput) {
        if (latInput) latInput.value = latFormatted;
        if (lngInput) lngInput.value = lngFormatted;
    }
    if (pLat) pLat.textContent = latFormatted;
    if (pLng) pLng.textContent = lngFormatted;

    const placeLink = document.getElementById('lapor-place-link');
    if (placeLink && window.jageGoogleMapsPlaceUrl) {
        placeLink.href = window.jageGoogleMapsPlaceUrl(numLat, numLng);
    }
    const gmapsLink = document.getElementById('lapor-gmaps-link');
    if (gmapsLink && window.jageGoogleMapsDirUrl) {
        gmapsLink.href = window.jageGoogleMapsDirUrl(numLat, numLng);
    }

    if (reportMarker) {
        reportMarker.setLngLat([numLng, numLat]);
    }
    if (miniMap && fly) {
        miniMap.flyTo({ center: [numLng, numLat], zoom: Math.max(miniMap.getZoom(), 14), speed: 1.25 });
    }
    if (shouldFlash) {
        flashCoordInputs();
    }
    return true;
}

function setLiveGpsBadge(mode, text) {
    const badge = document.getElementById('lapor-live-gps-badge');
    const dot = document.getElementById('lapor-live-gps-dot');
    const label = document.getElementById('lapor-live-gps-text');
    if (!badge || !dot || !label) return;
    label.textContent = text;
    const baseBadge = 'w-full sm:w-auto min-w-0 inline-flex items-center justify-center gap-1.5 px-2 sm:px-2.5 py-1.5 sm:py-1 rounded-xl sm:rounded-full border text-[10.5px] sm:text-[11px] font-bold ';
    if (mode === 'live') {
        badge.className = baseBadge + 'bg-emerald-50 border-emerald-200 text-emerald-800';
        dot.className = 'w-2 h-2 rounded-full bg-emerald-500 shrink-0';
    } else if (mode === 'manual') {
        badge.className = baseBadge + 'bg-[#FFF3E8] border-[#FDBA74]/70 text-[#C2410C]';
        dot.className = 'w-2 h-2 rounded-full bg-[#F26513] shrink-0';
    } else if (mode === 'loading') {
        badge.className = baseBadge + 'bg-sky-50 border-sky-200 text-sky-800';
        dot.className = 'w-2 h-2 rounded-full bg-sky-500 animate-pulse shrink-0';
    } else {
        badge.className = baseBadge + 'bg-white border-[#DCE3EC] text-[#5A6B82]';
        dot.className = 'w-2 h-2 rounded-full bg-slate-400 shrink-0';
    }
}

function lockManualLocation(reasonLabel) {
    laporManualLocationLocked = true;
    setLiveGpsBadge('manual', reasonLabel || 'Lokasi Pilihan Manual');
}

function renderLiveUserDot(lat, lng) {
    if (!miniMap || typeof maplibregl === 'undefined') return;
    if (!laporLiveMarker) {
        const el = document.createElement('div');
        el.className = 'lapor-live-marker';
        el.title = 'Posisi Anda Saat Ini (GPS Live)';
        laporLiveMarker = new maplibregl.Marker({ element: el, anchor: 'center' })
            .setLngLat([lng, lat])
            .addTo(miniMap);
    } else {
        laporLiveMarker.setLngLat([lng, lat]);
    }
}

function setGpsDetectStatus(msg, isOk) {
    const statusEl = document.getElementById('gps-detect-status');
    if (!statusEl) return;
    if (gpsStatusHideTimer) {
        clearTimeout(gpsStatusHideTimer);
        gpsStatusHideTimer = null;
    }
    statusEl.textContent = msg;
    statusEl.className = 'text-[11px] font-bold rounded-xl px-3 py-2 border transition-opacity duration-300 ' + (
        isOk
            ? 'bg-emerald-50 border-emerald-200 text-emerald-800'
            : 'bg-amber-50 border-amber-200 text-amber-900'
    );
    statusEl.style.opacity = '1';
    statusEl.classList.remove('hidden');

    if (isOk) {
        gpsStatusHideTimer = setTimeout(() => {
            statusEl.style.opacity = '0';
            setTimeout(() => {
                if (statusEl.style.opacity === '0') statusEl.classList.add('hidden');
            }, 300);
        }, 4000);
    }
}

async function detectAndSyncVillage(lat, lng, sourceLabel = 'titik koordinat') {
    const seq = ++laporDetectSeq;
    try {
        const res = await fetch(`/api/spatial/detect-village?lat=${encodeURIComponent(lat)}&lng=${encodeURIComponent(lng)}`);
        const data = await res.json();
        if (seq !== laporDetectSeq) return;
        if (res.ok && data.found && data.village_id) {
            const vsRoot = document.querySelector('.jage-village-search[data-vs-id="village-select"]');
            if (vsRoot && typeof vsRoot._setVillageById === 'function') {
                vsRoot._setVillageById(data.village_id);
            }
            const hiddenEl = document.getElementById('village-select');
            highlightSelectedVillageOnMap(hiddenEl?.dataset?.adm4 || '', data.village_name);
            setGpsDetectStatus(`✓ Koordinat diperbarui (${Number(lat).toFixed(6)}, ${Number(lng).toFixed(6)}) · Desa ${data.village_name}, Kec. ${data.district_name}`, true);
        } else {
            highlightSelectedVillageOnMap('', '');
            setGpsDetectStatus(data.message || `Koordinat ${sourceLabel} berada di luar poligon desa Kabupaten Sambas.`, false);
        }
    } catch (_) {
        // Biarkan pilihan desa manual jika jaringan pemeriksaan sedang offline
    }
}

window.onLaporVillageSelected = function(v, hiddenEl) {
    if (!v) {
        highlightSelectedVillageOnMap('', '');
        return;
    }
    // Lindungi titik yang baru saja diklik warga di peta dari blur auto-resolve pencarian desa
    if (Date.now() - lastMapPickAt < 450) {
        return;
    }
    const selKey = `${v.id}:${v.lat}:${v.lng}:${Math.floor(Date.now() / 150)}`;
    if (selKey === lastVillageSelectionKey) return;
    lastVillageSelectionKey = selKey;

    ++laporDetectSeq;
    const vLat = parseCoordValue(v.lat ?? hiddenEl?.dataset?.lat);
    const vLng = parseCoordValue(v.lng ?? hiddenEl?.dataset?.lng);
    if (!isNaN(vLat) && !isNaN(vLng)) {
        lockManualLocation('Lokasi Pilihan Manual');
        updateCoords(vLat, vLng, true, { flash: true });
        highlightSelectedVillageOnMap(v.code_adm4 || hiddenEl?.dataset?.adm4 || '', v.name);
        setGpsDetectStatus(`✓ Titik awal dipusatkan ke Desa ${v.name}${v.district ? ', Kec. ' + v.district : ''}. Klik peta, geser pin merah, atau ubah angka koordinat secara manual bila perlu.`, true);
    }
};

function approxDistanceMeters(lat1, lng1, lat2, lng2) {
    const dLat = (lat2 - lat1) * 111320;
    const dLng = (lng2 - lng1) * 111320 * Math.cos(((lat1 + lat2) / 2) * Math.PI / 180);
    return Math.hypot(dLat, dLng);
}

async function applyLivePosition(pos, forceSnap = false) {
    const lat = pos.coords.latitude;
    const lng = pos.coords.longitude;
    const acc = Math.round(pos.coords.accuracy || 0);
    const prevLive = lastLiveCoords;
    lastLiveCoords = { lat, lng, accuracy: acc };

    const insideSambas = await SambasMapGuard.isPointInSambasAsync(lng, lat);
    if (!insideSambas) {
        if (forceSnap) {
            if (typeof window.showJageToast === 'function') {
                window.showJageToast('warning', 'Di Luar Wilayah Sambas', 'Lokasi perangkat Anda saat ini di luar Kabupaten Sambas. Silakan pilih titik kejadian manual pada peta.', 5000);
            }
            setGpsDetectStatus('Lokasi perangkat di luar Kabupaten Sambas. Pilih titik kejadian manual di peta.', false);
        }
        if (!laporManualLocationLocked) {
            setLiveGpsBadge('idle', 'GPS di luar Sambas · Pilih Manual');
        }
        return;
    }

    renderLiveUserDot(lat, lng);

    if (forceSnap || !laporManualLocationLocked) {
        const movedEnough = !prevLive || approxDistanceMeters(prevLive.lat, prevLive.lng, lat, lng) >= 20;
        const shouldSync = forceSnap || !laporHasFirstLiveFix || movedEnough;
        const shouldFly = forceSnap || !laporHasFirstLiveFix;
        laporHasFirstLiveFix = true;

        setLiveGpsBadge('live', acc > 0 && acc <= 500 ? `Lokasi Live Aktif (±${acc}m)` : 'Lokasi Live Aktif');

        if (shouldSync && updateCoords(lat, lng, shouldFly, { flash: forceSnap, silentOutside: true })) {
            await detectAndSyncVillage(lat, lng, 'GPS live');
            if (forceSnap && typeof window.showJageToast === 'function') {
                window.showJageToast('success', 'Lokasi Live Aktif', 'Pin laporan disinkronkan ke posisi Anda saat ini. Anda tetap bebas menggeser pin jika lokasi banjir berbeda.', 3800);
            }
        }
    }
}

function startLaporLiveLocation() {
    if (!window.isSecureContext && !['localhost', '127.0.0.1'].includes(location.hostname)) {
        setLiveGpsBadge('idle', 'Mode Pilih Manual (Butuh HTTPS)');
        return;
    }
    if (!navigator.geolocation) {
        setLiveGpsBadge('idle', 'Mode Pilih Manual');
        return;
    }

    if (laporManualLocationLocked) {
        setLiveGpsBadge('manual', 'Lokasi Pilihan Manual');
    } else {
        setLiveGpsBadge('loading', 'Mendeteksi lokasi live...');
    }

    if (laporLiveWatchId !== null) {
        navigator.geolocation.clearWatch(laporLiveWatchId);
    }

    laporLiveWatchId = navigator.geolocation.watchPosition(
        (pos) => {
            applyLivePosition(pos, false);
        },
        () => {
            if (!laporManualLocationLocked) {
                setLiveGpsBadge('idle', 'Mode Pilih Manual');
            }
        },
        { enableHighAccuracy: true, timeout: 10000, maximumAge: 3000 }
    );
}

let laporGpsInFlight = false;

// Kembali / Sinkronkan ke Lokasi GPS Live Perangkat
async function ambilGps() {
    if (laporGpsInFlight) return;
    const btn = document.getElementById('btn-gps');
    if (!window.isSecureContext && !['localhost', '127.0.0.1'].includes(location.hostname)) {
        if (typeof window.showJageToast === 'function') {
            window.showJageToast('warning', 'GPS Butuh HTTPS', 'Akses lokasi otomatis di HP membutuhkan HTTPS atau localhost. Anda dapat memilih titik manual di peta.', 4500);
        }
        setGpsDetectStatus('GPS di HP butuh HTTPS (alamat HTTP IP LAN diblokir browser). Gunakan pin peta di bawah atau buka via HTTPS/localhost.', false);
        return;
    }
    if (!navigator.geolocation) {
        if (typeof window.showJageToast === 'function') {
            window.showJageToast('warning', 'GPS Tidak Didukung', 'Perangkat tidak mendukung geolokasi GPS otomatis. Silakan klik titik lokasi langsung di peta.', 4500);
        }
        setGpsDetectStatus('Perangkat tidak mendukung geolokasi GPS otomatis.', false);
        return;
    }

    laporGpsInFlight = true;
    laporManualLocationLocked = false;
    setLiveGpsBadge('loading', 'Menyelaraskan lokasi live...');
    if (btn) btn.classList.add('animate-pulse');

    try {
        const pos = typeof window.jageRequestAccurateGeo === 'function'
            ? await window.jageRequestAccurateGeo()
            : await new Promise((resolve, reject) => {
                navigator.geolocation.getCurrentPosition(resolve, reject, { enableHighAccuracy: true, timeout: 10000, maximumAge: 3000 });
            });
        await applyLivePosition(pos, true);
        if (laporLiveWatchId === null) {
            startLaporLiveLocation();
        }
    } catch (err) {
        const msg = typeof window.jageFormatGeoError === 'function'
            ? window.jageFormatGeoError(err)
            : 'Gagal mendeteksi lokasi GPS. Pastikan izin lokasi aktif pada peramban Anda.';
        setLiveGpsBadge('idle', 'Mode Pilih Manual');
        if (typeof window.showJageToast === 'function') {
            window.showJageToast('warning', 'Lokasi Live Tidak Aktif', msg, 4800);
        }
        setGpsDetectStatus(msg, false);
    } finally {
        laporGpsInFlight = false;
        if (btn) btn.classList.remove('animate-pulse');
    }
}

// Penempatan Responsif: di Desktop pada kolom kanan, di Mobile tepat di bawah input koordinat
function placeMapCard() {
    const mapCard = document.getElementById('card-pratinjau-map');
    const mobileSlot = document.getElementById('mobile-map-slot');
    const desktopSlot = document.getElementById('desktop-map-slot');

    if (!mapCard || !mobileSlot || !desktopSlot) return;

    if (window.innerWidth < 1024) {
        if (mapCard.parentElement !== mobileSlot) {
            mobileSlot.appendChild(mapCard);
            if (miniMap) setTimeout(() => miniMap.resize(), 150);
        }
    } else {
        if (mapCard.parentElement !== desktopSlot) {
            desktopSlot.insertBefore(mapCard, desktopSlot.firstChild);
            if (miniMap) setTimeout(() => miniMap.resize(), 150);
        }
    }
}

// Multi-Foto (Wajib 1, Maks. 3) + Kompresi Otomatis per Foto
const MAX_LAPOR_PHOTOS = 3;
let laporSelectedPhotos = []; // [{ file, dataUrl, compressed }]

function formatPhotoSize(bytes) {
    return bytes >= 1024 * 1024
        ? (bytes / (1024 * 1024)).toFixed(2) + ' MB'
        : Math.max(1, Math.round(bytes / 1024)) + ' KB';
}

function setLaporPhotoError(message) {
    const errEl = document.getElementById('photo-client-error');
    if (!errEl) return;
    if (message) {
        errEl.textContent = message;
        errEl.classList.remove('hidden');
    } else {
        errEl.textContent = '';
        errEl.classList.add('hidden');
    }
}

function triggerLaporPhotoPicker() {
    const input = document.getElementById('photo-input');
    if (!input) return;
    input.value = '';
    input.click();
}

function syncLaporPhotoInput() {
    const input = document.getElementById('photo-input');
    if (!input || typeof DataTransfer === 'undefined') return;
    const dt = new DataTransfer();
    laporSelectedPhotos.forEach((item) => dt.items.add(item.file));
    input.files = dt.files;
}

function renderLaporPhotoGrid() {
    const prompt = document.getElementById('photo-upload-prompt');
    const container = document.getElementById('photo-preview-container');
    const grid = document.getElementById('photo-preview-grid');
    const status = document.getElementById('photo-count-status');
    const dropzone = document.getElementById('dropzone-container');
    if (!grid || !container || !prompt) return;

    if (laporSelectedPhotos.length === 0) {
        container.classList.add('hidden');
        prompt.classList.remove('hidden');
        grid.innerHTML = '';
        if (dropzone) dropzone.classList.remove('border-emerald-400/70');
        return;
    }

    prompt.classList.add('hidden');
    container.classList.remove('hidden');
    if (dropzone) dropzone.classList.add('border-emerald-400/70');

    grid.innerHTML = '';
    laporSelectedPhotos.forEach((item, idx) => {
        const card = document.createElement('div');
        card.className = 'relative rounded-xl overflow-hidden border border-[#DCE3EC] bg-white shadow-2xs group/thumb';
        card.innerHTML = `
            <div class="aspect-[4/3] w-full bg-slate-100 overflow-hidden">
                <img src="${item.dataUrl}" alt="Foto ${idx + 1}" class="w-full h-full object-cover">
            </div>
            <span class="absolute top-1.5 left-1.5 px-1.5 py-0.5 rounded-md text-[11px] font-bold ${idx === 0 ? 'bg-[#162A45]/90 text-white' : 'bg-white/90 text-[#162A45] border border-[#DCE3EC]'}">
                ${idx === 0 ? 'Utama' : 'Foto ' + (idx + 1)}
            </span>
            <button type="button"
                    onclick="removeSelectedPhoto(${idx})"
                    title="Hapus foto ${idx + 1}"
                    aria-label="Hapus foto ${idx + 1}"
                    class="absolute top-1.5 right-1.5 w-6 h-6 rounded-full bg-slate-950/70 hover:bg-red-600 text-white flex items-center justify-center transition cursor-pointer">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
            <div class="px-2 py-1 text-[11px] text-[#5A6B82] font-medium truncate bg-white border-t border-[#EEF2F6]">
                ${formatPhotoSize(item.file.size)}${item.compressed ? ' · Kompres' : ''}
            </div>
        `;
        grid.appendChild(card);
    });

    if (laporSelectedPhotos.length < MAX_LAPOR_PHOTOS) {
        const addBtn = document.createElement('button');
        addBtn.type = 'button';
        addBtn.onclick = triggerLaporPhotoPicker;
        addBtn.className = 'aspect-[4/3] w-full h-full min-h-[86px] rounded-xl border-2 border-dashed border-[#CBD5E1] hover:border-[#F26513] bg-white/80 hover:bg-[#FFF7F2] text-[#5A6B82] hover:text-[#EA580C] flex flex-col items-center justify-center gap-1 transition cursor-pointer p-2';
        addBtn.innerHTML = `
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
            </svg>
            <span class="text-[11px] font-bold">Tambah Foto</span>
            <span class="text-[11px] opacity-80">(${laporSelectedPhotos.length}/${MAX_LAPOR_PHOTOS})</span>
        `;
        grid.appendChild(addBtn);
    }

    if (status) {
        status.textContent = `✓ ${laporSelectedPhotos.length} dari ${MAX_LAPOR_PHOTOS} foto bukti siap diunggah`;
    }
}

function processSingleLaporPhoto(file) {
    return new Promise((resolve) => {
        const reader = new FileReader();
        reader.onload = function(event) {
            const rawDataUrl = event.target.result;
            if (file.size <= 1400 * 1024 || typeof DataTransfer === 'undefined') {
                resolve({ file, dataUrl: rawDataUrl, compressed: false });
                return;
            }
            const img = new Image();
            img.onload = function() {
                try {
                    const maxDim = 1600;
                    const scale = Math.min(1, maxDim / Math.max(img.width || 1, img.height || 1));
                    const w = Math.max(1, Math.round(img.width * scale));
                    const h = Math.max(1, Math.round(img.height * scale));
                    const canvas = document.createElement('canvas');
                    canvas.width = w;
                    canvas.height = h;
                    const ctx = canvas.getContext('2d');
                    ctx.fillStyle = '#FFFFFF';
                    ctx.fillRect(0, 0, w, h);
                    ctx.drawImage(img, 0, 0, w, h);
                    canvas.toBlob((blob) => {
                        if (!blob || blob.size >= file.size) {
                            resolve({ file, dataUrl: rawDataUrl, compressed: false });
                            return;
                        }
                        const baseName = file.name.replace(/\.[^.]+$/, '') || 'foto-banjir';
                        const compressedFile = new File([blob], baseName + '.jpg', { type: 'image/jpeg', lastModified: Date.now() });
                        resolve({ file: compressedFile, dataUrl: canvas.toDataURL('image/jpeg', 0.82), compressed: true });
                    }, 'image/jpeg', 0.82);
                } catch (_) {
                    resolve({ file, dataUrl: rawDataUrl, compressed: false });
                }
            };
            img.onerror = () => resolve({ file, dataUrl: rawDataUrl, compressed: false });
            img.src = rawDataUrl;
        };
        reader.onerror = () => resolve(null);
        reader.readAsDataURL(file);
    });
}

async function addLaporPhotoFiles(fileList) {
    const incoming = Array.from(fileList || []).filter((f) => f && f.type && f.type.startsWith('image/'));
    if (!incoming.length) {
        setLaporPhotoError('Pilih file gambar yang valid (JPG, PNG, atau WEBP).');
        return;
    }

    const remaining = MAX_LAPOR_PHOTOS - laporSelectedPhotos.length;
    if (remaining <= 0) {
        setLaporPhotoError('Maksimal 3 foto bukti lapangan sudah terpenuhi.');
        return;
    }

    const toProcess = incoming.slice(0, remaining);
    if (incoming.length > remaining) {
        setLaporPhotoError(`Maksimal ${MAX_LAPOR_PHOTOS} foto per laporan. Hanya ${remaining} foto tambahan yang dimasukkan.`);
    } else {
        setLaporPhotoError('');
    }

    for (const file of toProcess) {
        const processed = await processSingleLaporPhoto(file);
        if (processed) {
            laporSelectedPhotos.push(processed);
        }
    }
    syncLaporPhotoInput();
    renderLaporPhotoGrid();
}

function handlePhotoPreview(e) {
    const files = e.target && e.target.files ? e.target.files : [];
    if (!files.length) return;
    addLaporPhotoFiles(files);
}

function removeSelectedPhoto(index) {
    laporSelectedPhotos.splice(index, 1);
    syncLaporPhotoInput();
    renderLaporPhotoGrid();
    if (laporSelectedPhotos.length === 0) {
        setLaporPhotoError('Minimal 1 foto kondisi lapangan wajib diunggah sebagai bukti.');
    } else {
        setLaporPhotoError('');
    }
}

function clearAllSelectedPhotos() {
    laporSelectedPhotos = [];
    syncLaporPhotoInput();
    renderLaporPhotoGrid();
    setLaporPhotoError('Minimal 1 foto kondisi lapangan wajib diunggah sebagai bukti.');
}

document.addEventListener('DOMContentLoaded', () => {
    syncUserAvatar();
    // Posisikan kontainer peta sesuai viewport mobile/desktop SEBELUM inisialisasi WebGL
    placeMapCard();
    SambasMapGuard.loadBoundary();

    const latInput = document.getElementById('lat-input');
    const lngInput = document.getElementById('lng-input');
    let initLat = parseFloat(latInput?.value) || {{ (float) ($defaultLat ?? 1.2195) }};
    let initLng = parseFloat(lngInput?.value) || {{ (float) ($defaultLng ?? 109.1705) }};
    lastValidLat = initLat;
    lastValidLng = initLng;
    const initPlaceLink = document.getElementById('lapor-place-link');
    if (initPlaceLink && window.jageGoogleMapsPlaceUrl) {
        initPlaceLink.href = window.jageGoogleMapsPlaceUrl(initLat, initLng);
    }
    const initGmapsLink = document.getElementById('lapor-gmaps-link');
    if (initGmapsLink && window.jageGoogleMapsDirUrl) {
        initGmapsLink.href = window.jageGoogleMapsDirUrl(initLat, initLng);
    }

    // Inisialisasi Peta Mini MapLibre Multi-Layer
    if (typeof maplibregl !== 'undefined') {
        miniMap = new maplibregl.Map(SambasMapGuard.getMapOptions({
            container: 'mini-map',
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
            center: [initLng, initLat],
            zoom: 13,
            maxZoom: 20
        }));
        SambasMapGuard.applyMask(miniMap);

        miniMap.addControl(new maplibregl.NavigationControl({ showCompass: false }), 'top-right');

        // Pin Marker Merah Draggable (Lokasi Laporan Anda)
        reportMarker = new maplibregl.Marker({ color: '#DC2626', draggable: true })
            .setLngLat([initLng, initLat])
            .addTo(miniMap);

        const miniMapEl = document.getElementById('mini-map');
        miniMap.on('dragstart', () => miniMapEl?.classList.add('is-dragging'));
        miniMap.on('dragend', () => miniMapEl?.classList.remove('is-dragging'));

        reportMarker.on('dragend', () => {
            lastMapPickAt = Date.now();
            lockManualLocation('Lokasi Pilihan Manual');
            const lngLat = reportMarker.getLngLat();
            if (updateCoords(lngLat.lat, lngLat.lng, false, { flash: true })) {
                detectAndSyncVillage(lngLat.lat, lngLat.lng, 'pin peta');
            }
        });

        miniMap.on('click', (e) => {
            // Jangan pindahkan pin laporan bila pengguna mengklik marker info (Posko/Banjir/Kecamatan) atau popup kliknya
            const target = e.originalEvent && e.originalEvent.target;
            if (target && target.closest('.lapor-info-marker, .maplibregl-popup:not(.lapor-hover-popup)')) {
                return;
            }
            lastMapPickAt = Date.now();
            lockManualLocation('Lokasi Pilihan Manual');
            const searchInput = document.getElementById('village-select_search');
            if (searchInput && document.activeElement === searchInput) {
                searchInput.blur();
            }
            if (updateCoords(e.lngLat.lat, e.lngLat.lng, false, { flash: true })) {
                detectAndSyncVillage(e.lngLat.lat, e.lngLat.lng, 'klik peta');
            }
        });

        const laporHoverPopup = new maplibregl.Popup({
            closeButton: false,
            closeOnClick: false,
            offset: 10,
            className: 'lapor-hover-popup'
        });

        miniMap.on('load', async () => {
            miniMap.resize();
            window.registerJageFloodPinIcons(miniMap);
            startLaporLiveLocation();

            if (Array.isArray(laporRasterBounds) && laporRasterBounds.length === 4) {
                miniMap.addSource('lapor-kerawanan-raster', {
                    type: 'image',
                    url: '/data/kerawanan_raster_sambas.png',
                    coordinates: laporRasterBounds
                });
                miniMap.addLayer({
                    id: 'lapor-kerawanan-raster-layer',
                    type: 'raster',
                    source: 'lapor-kerawanan-raster',
                    layout: { visibility: 'none' },
                    paint: { 'raster-opacity': 0.38, 'raster-resampling': 'nearest' }
                });
            }

            try {
                const polyRes = await fetch('/data/batas_desa_kerawanan_sambas.geojson');
                const desaGj = await polyRes.json();
                laporDesaGeoJson = desaGj;
                miniMap.addSource('lapor-batas-desa', { type: 'geojson', data: desaGj });
                miniMap.addLayer({
                    id: 'lapor-batas-desa-outline',
                    type: 'line',
                    source: 'lapor-batas-desa',
                    paint: { 'line-color': '#162A45', 'line-width': 0.7, 'line-opacity': 0.24 }
                });
                miniMap.addLayer({
                    id: 'lapor-selected-desa-fill',
                    type: 'fill',
                    source: 'lapor-batas-desa',
                    filter: ['==', ['get', 'code_adm4'], laporSelectedAdm4 || '__none__'],
                    paint: { 'fill-color': '#0EA5E9', 'fill-opacity': 0.14 }
                });
                miniMap.addLayer({
                    id: 'lapor-selected-desa-outline',
                    type: 'line',
                    source: 'lapor-batas-desa',
                    filter: ['==', ['get', 'code_adm4'], laporSelectedAdm4 || '__none__'],
                    paint: { 'line-color': '#162A45', 'line-width': 2.2, 'line-opacity': 0.88 }
                });
            } catch (err) {
                console.warn('Gagal memuat batas desa di peta lapor:', err);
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
                            name: v.name,
                            district: v.district || '-',
                            ml: String(v.susceptibility_level || 'belum').toLowerCase(),
                            hist_count: Number(v.bpbd_flood_years_count || 0)
                        }
                    }));

                const laporFloodVillCntEl = document.getElementById('lapor-legend-flood-villages');
                if (laporFloodVillCntEl) laporFloodVillCntEl.textContent = String(features.length);

                if (features.length && !miniMap.getSource('lapor-village-points')) {
                    miniMap.addSource('lapor-village-points', {
                        type: 'geojson',
                        data: { type: 'FeatureCollection', features }
                    });
                    miniMap.addLayer(window.jageFloodPinLayerSpec('lapor-village-points-circle', 'lapor-village-points', laporVillagesVisible));

                    // Hover saja (tanpa click popup) agar klik di atas peta selalu bebas menempatkan pin laporan
                    miniMap.on('mouseenter', 'lapor-village-points-circle', (e) => {
                        const f = e.features && e.features[0];
                        if (!f) return;
                        const p = f.properties;
                        laporHoverPopup
                            .setLngLat(f.geometry.coordinates)
                            .setHTML(`<div style="font-size:11px;font-weight:700;color:#162A45;">Desa ${escLaporHtml(p.name)}<br><span style="font-weight:500;color:#5A6B82;">Kec. ${escLaporHtml(p.district)} · ${window.jageFloodCategoryLabel(p.hist_count)}</span></div>`)
                            .addTo(miniMap);
                    });
                    miniMap.on('mouseleave', 'lapor-village-points-circle', () => {
                        laporHoverPopup.remove();
                    });
                }

                if (miniMap.getLayer('lapor-village-points-circle')) {
                    miniMap.moveLayer('lapor-village-points-circle');
                }

                const verifiedReports = data.verified_reports || [];
                const floodCntEl = document.getElementById('lapor-legend-flood-count');
                if (floodCntEl) floodCntEl.textContent = String(verifiedReports.length);
                verifiedReports.forEach(r => {
                    const m = new maplibregl.Marker({ color: '#9333EA' })
                        .setLngLat([r.longitude, r.latitude])
                        .setPopup(new maplibregl.Popup({ offset: 18 }).setHTML(`
                            <div style="font-size:11.5px;line-height:1.45;">
                                <strong style="color:#162A45;">Desa ${escLaporHtml(r.village_name)}</strong><br>
                                <span style="color:#9333EA;font-weight:700;">Banjir Terverifikasi · ${escLaporHtml(r.water_level_label)}</span><br>
                                <small style="color:#5A6B82;">Kode: ${escLaporHtml(r.report_code ?? '-')}</small>
                            </div>
                        `))
                        .addTo(miniMap);
                    m.getElement()?.classList.add('lapor-info-marker');
                    laporFloodMarkers.push(m);
                });

                const posts = data.evacuation_posts || [];
                const poskoCntEl = document.getElementById('lapor-legend-posko-count');
                if (poskoCntEl) poskoCntEl.textContent = String(posts.length);
                posts.forEach(p => {
                    const gmDirHref = window.jageGoogleMapsDirUrl(p.latitude, p.longitude);
                    const gmPlaceHref = window.jageGoogleMapsPlaceUrl(p.latitude, p.longitude);
                    const occ = Number(p.occupancy || 0);
                    const cap = Math.max(1, Number(p.capacity || 0));
                    const pct = Math.min(100, Math.round((occ / cap) * 100));
                    const m = new maplibregl.Marker({ color: '#0284C7' })
                        .setLngLat([p.longitude, p.latitude])
                        .setPopup(new maplibregl.Popup({ offset: 18 }).setHTML(`
                            <div class="jage-pop">
                                <div class="jage-pop-head">
                                    <p class="jage-pop-title">${escLaporHtml(p.name)}</p>
                                </div>
                                <div class="jage-pop-stat">
                                    <div class="jage-pop-stat-row">
                                        <span style="color:#64748B;font-weight:600;">Kapasitas</span>
                                        <span style="color:#0284C7;font-weight:800;">${occ}/${p.capacity} Jiwa</span>
                                    </div>
                                    <div class="jage-pop-bar"><span style="width:${pct}%;"></span></div>
                                </div>
                                <div class="jage-pop-actions">
                                    <a href="${gmDirHref}" target="_blank" rel="noopener noreferrer" class="jage-pop-btn jage-pop-btn--gmaps"><svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/></svg><span>Rute Maps ↗</span></a>
                                    <a href="${gmPlaceHref}" target="_blank" rel="noopener noreferrer" class="jage-pop-btn jage-pop-btn--sv"><svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.828 0l-4.243-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg><span>Google Maps &amp; 360° ↗</span></a>
                                </div>
                            </div>
                        `))
                        .addTo(miniMap);
                    m.getElement()?.classList.add('lapor-info-marker');
                    laporPoskoMarkers.push(m);
                });
            } catch (err) {
                console.warn('Gagal memuat overlay konteks pada peta lapor:', err);
            }
        });
    }

    // Input manual koordinat (mendukung ketik langsung, koma desimal, & tempel "lat, lng" dari Google Maps)
    let manualDebounce = null;
    const applyManualCoords = async (commitFormat) => {
        const lat = parseCoordValue(latInput?.value);
        const lng = parseCoordValue(lngInput?.value);
        if (isNaN(lat) || isNaN(lng)) {
            if (commitFormat) {
                setGpsDetectStatus('Format koordinat belum valid. Contoh: Latitude 1.419448 dan Longitude 109.306989.', false);
            }
            return;
        }
        await SambasMapGuard.loadBoundary();
        const ok = updateCoords(lat, lng, false, {
            preserveInput: !commitFormat,
            silentOutside: !commitFormat,
            flash: false,
        });
        if (ok) {
            lockManualLocation('Lokasi Pilihan Manual');
            if (miniMap) {
                miniMap.flyTo({ center: [lng, lat], zoom: Math.max(miniMap.getZoom(), 14), speed: 1.25 });
            }
            await detectAndSyncVillage(lat, lng, 'input manual');
        }
    };

    const handleManualPaste = (e) => {
        const text = (e.clipboardData || window.clipboardData)?.getData('text') || '';
        const match = text.trim().match(/^(-?\d+(?:[.,]\d+)?)\s*[,;\s]+\s*(-?\d+(?:[.,]\d+)?)$/);
        if (match && latInput && lngInput) {
            e.preventDefault();
            latInput.value = match[1].replace(',', '.');
            lngInput.value = match[2].replace(',', '.');
            applyManualCoords(true);
        }
    };

    const handleManualTyping = () => {
        clearTimeout(manualDebounce);
        manualDebounce = setTimeout(() => applyManualCoords(false), 420);
    };

    [latInput, lngInput].forEach(el => {
        if (!el) return;
        el.addEventListener('paste', handleManualPaste);
        el.addEventListener('input', handleManualTyping);
        el.addEventListener('change', () => {
            clearTimeout(manualDebounce);
            applyManualCoords(true);
        });
        el.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                clearTimeout(manualDebounce);
                applyManualCoords(true);
            }
        });
    });

    // Saat ganti desa lewat pencarian desa Kab. Sambas, pusatkan peta ke koordinat desa terpilih
    const villageSelect = document.getElementById('village-select');
    if (villageSelect) {
        villageSelect.addEventListener('change', function() {
            if (Date.now() - lastMapPickAt < 450) return;
            const vLat = parseCoordValue(this.dataset.lat);
            const vLng = parseCoordValue(this.dataset.lng);
            if (!isNaN(vLat) && !isNaN(vLng)) {
                window.onLaporVillageSelected({
                    id: this.value,
                    name: this.dataset.name || '',
                    district: this.dataset.district || '',
                    code_adm4: this.dataset.adm4 || '',
                    lat: vLat,
                    lng: vLng,
                }, this);
            }
        });
    }

    window.addEventListener('resize', () => {
        placeMapCard();
        if (miniMap) setTimeout(() => miniMap.resize(), 150);
    });
    window.addEventListener('orientationchange', () => {
        setTimeout(() => {
            placeMapCard();
            if (miniMap) miniMap.resize();
        }, 200);
    });
    const miniMapBox = document.getElementById('mini-map')?.parentElement;
    if (miniMapBox && typeof ResizeObserver !== 'undefined') {
        new ResizeObserver(() => {
            if (miniMap) miniMap.resize();
        }).observe(miniMapBox);
    }

    const dropzone = document.getElementById('dropzone-container');
    if (dropzone) {
        ['dragenter', 'dragover'].forEach((evt) => {
            dropzone.addEventListener(evt, (e) => {
                e.preventDefault();
                dropzone.classList.add('border-[#F26513]', 'bg-[#FFF7F2]');
            });
        });
        ['dragleave', 'drop'].forEach((evt) => {
            dropzone.addEventListener(evt, (e) => {
                e.preventDefault();
                dropzone.classList.remove('border-[#F26513]', 'bg-[#FFF7F2]');
            });
        });
        dropzone.addEventListener('drop', (e) => {
            const files = e.dataTransfer && e.dataTransfer.files ? e.dataTransfer.files : [];
            if (files.length) addLaporPhotoFiles(files);
        });
    }

    let laporSubmitting = false;
    const resetLaporSubmitState = () => {
        laporSubmitting = false;
        const submitBtn = document.getElementById('lapor-submit-btn');
        const submitIcon = document.getElementById('lapor-submit-icon');
        const submitSpinner = document.getElementById('lapor-submit-spinner');
        const submitLabel = document.getElementById('lapor-submit-label');
        if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.removeAttribute('aria-busy');
        }
        if (submitIcon) submitIcon.classList.remove('hidden');
        if (submitSpinner) submitSpinner.classList.add('hidden');
        if (submitLabel) submitLabel.textContent = 'Kirim Laporan Banjir';
    };
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) resetLaporSubmitState();
    });

    const laporForm = document.querySelector('form[action*="lapor"]');
    if (laporForm) {
        initLaporOfflineDraft(laporForm);
        laporForm.addEventListener('submit', (e) => {
            if (e.defaultPrevented) return;
            if (laporSubmitting) {
                e.preventDefault();
                return;
            }
            if (!laporForm.checkValidity()) {
                e.preventDefault();
                laporForm.reportValidity();
                return;
            }
            if (laporSelectedPhotos.length < 1) {
                e.preventDefault();
                setLaporPhotoError('Minimal 1 foto kondisi lapangan wajib diunggah sebagai bukti kejadian.');
                dropzone?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                return;
            }
            syncLaporPhotoInput();
            laporSubmitting = true;
            const submitBtn = document.getElementById('lapor-submit-btn');
            const submitIcon = document.getElementById('lapor-submit-icon');
            const submitSpinner = document.getElementById('lapor-submit-spinner');
            const submitLabel = document.getElementById('lapor-submit-label');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.setAttribute('aria-busy', 'true');
            }
            if (submitIcon) submitIcon.classList.add('hidden');
            if (submitSpinner) submitSpinner.classList.remove('hidden');
            if (submitLabel) submitLabel.textContent = 'Mengirim laporan...';
        });
    }
});

const LAPOR_DRAFT_STORAGE_KEY = 'jagesambas_lapor_draft_{{ auth()->id() }}';
let laporDraftTimer = null;

function clearLaporDraft(resetFields = false) {
    try {
        localStorage.removeItem(LAPOR_DRAFT_STORAGE_KEY);
    } catch (_) {}
    const banner = document.getElementById('lapor-draft-banner');
    if (banner) banner.classList.add('hidden');

    if (resetFields) {
        const dusunEl = document.getElementById('dusun-input');
        const rtRwEl = document.getElementById('rtrw-input');
        const descEl = document.getElementById('description-input');
        if (dusunEl) dusunEl.value = '';
        if (rtRwEl) rtRwEl.value = '';
        if (descEl) descEl.value = '';
    }
}

function saveLaporDraft(form) {
    try {
        const dusun = document.getElementById('dusun-input')?.value || '';
        const rtRw = document.getElementById('rtrw-input')?.value || '';
        const description = document.getElementById('description-input')?.value || '';
        const checkedWater = form.querySelector('input[name="water_level"]:checked');
        const waterLevel = checkedWater ? checkedWater.value : '';

        if (!dusun.trim() && !rtRw.trim() && !description.trim()) {
            localStorage.removeItem(LAPOR_DRAFT_STORAGE_KEY);
            document.getElementById('lapor-draft-banner')?.classList.add('hidden');
            return;
        }

        const now = new Date();
        const hh = String(now.getHours()).padStart(2, '0');
        const mm = String(now.getMinutes()).padStart(2, '0');

        localStorage.setItem(LAPOR_DRAFT_STORAGE_KEY, JSON.stringify({
            dusun,
            rt_rw: rtRw,
            water_level: waterLevel,
            description,
            saved_at: Date.now(),
            saved_hhmm: `${hh}:${mm}`,
        }));

        const banner = document.getElementById('lapor-draft-banner');
        const statusEl = document.getElementById('lapor-draft-status');
        if (banner && statusEl) {
            statusEl.textContent = `Draft lokal tersimpan (${hh}:${mm}) — isian teks aman jika sinyal terputus.`;
            banner.classList.remove('hidden');
        }
    } catch (_) {}
}

function initLaporOfflineDraft(form) {
    const hasValidationErrors = {{ $errors->any() ? 'true' : 'false' }};
    if (!hasValidationErrors) {
        try {
            const raw = localStorage.getItem(LAPOR_DRAFT_STORAGE_KEY);
            if (raw) {
                const parsed = JSON.parse(raw);
                const ageMs = Date.now() - Number(parsed.saved_at || 0);
                if (ageMs >= 0 && ageMs <= 86400000) {
                    const dusunEl = document.getElementById('dusun-input');
                    const rtRwEl = document.getElementById('rtrw-input');
                    const descEl = document.getElementById('description-input');

                    if (dusunEl && !dusunEl.value && parsed.dusun) dusunEl.value = parsed.dusun;
                    if (rtRwEl && !rtRwEl.value && parsed.rt_rw) rtRwEl.value = parsed.rt_rw;
                    if (descEl && !descEl.value && parsed.description) descEl.value = parsed.description;
                    if (parsed.water_level) {
                        const radio = form.querySelector(`input[name="water_level"][value="${CSS.escape(String(parsed.water_level))}"]`);
                        if (radio) radio.checked = true;
                    }

                    if (parsed.dusun || parsed.rt_rw || parsed.description) {
                        const banner = document.getElementById('lapor-draft-banner');
                        const statusEl = document.getElementById('lapor-draft-status');
                        if (banner && statusEl) {
                            statusEl.textContent = `Draft offline dipulihkan (${parsed.saved_hhmm || 'baru saja'}) — silakan lengkapi foto bukti sebelum mengirim.`;
                            banner.classList.remove('hidden');
                        }
                    }
                } else {
                    localStorage.removeItem(LAPOR_DRAFT_STORAGE_KEY);
                }
            }
        } catch (_) {}
    }

    ['dusun-input', 'rtrw-input', 'description-input'].forEach((id) => {
        document.getElementById(id)?.addEventListener('input', () => {
            clearTimeout(laporDraftTimer);
            laporDraftTimer = setTimeout(() => saveLaporDraft(form), 300);
        });
    });

    form.querySelectorAll('input[name="water_level"]').forEach((radio) => {
        radio.addEventListener('change', () => saveLaporDraft(form));
    });
}
</script>
@endpush
