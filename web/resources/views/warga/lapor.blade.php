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
        0% { box-shadow: 0 0 0 3px rgba(105, 191, 239, 0.55); border-color: #151C4B; background-color: #F0F9FF; }
        100% { box-shadow: 0 0 0 0 rgba(105, 191, 239, 0); }
    }
    .coord-updated-flash {
        animation: coordFlash 0.65s ease-out;
    }
</style>
@endpush

@section('content')
<div class="space-y-4 w-full">

    <!-- 1. TOP HEADER BAR: SEJAJAR DENGAN PUNCAK SIDEBAR -->
    <header class="bg-white border border-[#5A7A9A]/25 rounded-3xl p-3 md:py-2.5 md:px-4 shadow-sm flex items-center justify-between gap-2">
        <!-- Sisi Kiri: Judul & Subjudul -->
        <div class="flex items-center gap-2.5">
            <div class="w-9 h-9 rounded-xl bg-[#151C4B] text-[#69BFEF] flex items-center justify-center shadow-xs shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                </svg>
            </div>
            <div>
                <h1 class="text-sm md:text-base font-extrabold text-[#151C4B] tracking-tight leading-tight">Form Lapor Banjir Cepat</h1>
                <p class="text-[10px] md:text-[11px] text-[#5A7A9A] font-medium leading-none mt-0.5">Laporan Anda akan diperiksa Operator Desa sebelum ditampilkan di peta publik</p>
            </div>
        </div>

        <!-- Sisi Kanan: Badge Profil Pelapor -->
        @include('components.profile-badge')
    </header>

    <!-- 2. LAYOUT GRID 2 KOLOM (Desktop lg:grid-cols-12, gap-6) -->
    <form method="POST" action="{{ route('warga.lapor.store') }}" enctype="multipart/form-data" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        @csrf

        <!-- ========================================== -->
        <!-- KOLOM KIRI (lg:col-span-7): KARTU FORM UTAMA -->
        <!-- ========================================== -->
        <div class="lg:col-span-7 bg-white border border-[#5A7A9A]/25 rounded-3xl p-5 md:p-6 shadow-sm space-y-4">
            
            <!-- Desa Lokasi Kejadian (Pencarian Desa Khusus Kab. Sambas) -->
            <div>
                <label for="village-select_search" class="block text-xs font-bold text-[#151C4B] mb-1.5 flex items-center justify-between">
                    <span>Desa Lokasi Kejadian (Kab. Sambas)</span>
                    <span class="text-[10px] text-red-600 font-bold">* Wajib</span>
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

            <!-- Blok Lokasi Ringkas: Input Koordinat GPS & Tombol Otomatis -->
            <div class="bg-[#EFF0F0]/70 border border-[#5A7A9A]/25 rounded-2xl p-4 space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-[#151C4B] flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-[#5A7A9A]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                        <span>Koordinat Titik Kejadian (GPS)</span>
                    </span>
                    <span class="text-[10px] text-[#5A7A9A] font-semibold">Presisi Desimal 6 Angka</span>
                </div>

                @php
                    $defaultLatStr = number_format((float) ($defaultLat ?? 1.219500), 6, '.', '');
                    $defaultLngStr = number_format((float) ($defaultLng ?? 109.170500), 6, '.', '');
                @endphp
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="lat-input" class="block text-[11px] font-bold text-[#5A7A9A] mb-1">Latitude GPS</label>
                        <input id="lat-input" type="text" inputmode="decimal" name="latitude" value="{{ old('latitude', $defaultLatStr) }}" required placeholder="Contoh: 1.419448"
                               class="w-full rounded-xl border border-[#5A7A9A]/35 px-3 py-2 text-xs font-mono font-semibold bg-white text-[#151C4B] hover:border-[#69BFEF] focus:border-[#151C4B] focus:ring-2 focus:ring-[#69BFEF]/30 transition-all outline-none">
                    </div>
                    <div>
                        <label for="lng-input" class="block text-[11px] font-bold text-[#5A7A9A] mb-1">Longitude GPS</label>
                        <input id="lng-input" type="text" inputmode="decimal" name="longitude" value="{{ old('longitude', $defaultLngStr) }}" required placeholder="Contoh: 109.306989"
                               class="w-full rounded-xl border border-[#5A7A9A]/35 px-3 py-2 text-xs font-mono font-semibold bg-white text-[#151C4B] hover:border-[#69BFEF] focus:border-[#151C4B] focus:ring-2 focus:ring-[#69BFEF]/30 transition-all outline-none">
                    </div>
                </div>

                <p class="text-[10px] text-[#5A7A9A] leading-relaxed">
                    Klik titik pada peta, geser pin merah, gunakan GPS otomatis, atau ketik/tempel koordinat manual (mis. dari Google Maps).
                </p>

                <div class="flex items-center justify-between gap-2 pt-1 flex-wrap">
                    <button type="button" 
                            onclick="ambilGps()" 
                            id="btn-gps" 
                            class="px-3.5 py-2 rounded-xl bg-[#151C4B] hover:bg-[#24306E] text-white text-xs font-bold transition-all shadow-xs flex items-center justify-center gap-1.5 cursor-pointer hover:scale-[1.01] active:scale-95">
                        <svg class="w-3.5 h-3.5 text-[#69BFEF]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-2.21 0-4 1.79-4 4s1.79 4 4 4 4-1.79 4-4-1.79-4-4-4zm8.94 3A8.994 8.994 0 0013 3.06V1h-2v2.06A8.994 8.994 0 003.06 11H1v2h2.06A8.994 8.994 0 0011 20.94V23h2v-2.06A8.994 8.994 0 0020.94 13H23v-2h-2.06zM12 19c-3.87 0-7-3.13-7-7s3.13-7 7-7 7 3.13 7 7-3.13 7-7 7z"/>
                        </svg>
                        <span>Ambil Lokasi GPS Otomatis</span>
                    </button>
                    <span class="text-[10px] text-[#5A7A9A]">Auto-deteksi desa &amp; pin peta</span>
                </div>
                <p id="gps-detect-status" class="hidden text-[11px] font-bold rounded-xl px-3 py-2 border"></p>

                <!-- Slot Penempatan Peta Mini di Mobile (< 1024px / < 768px) -->
                <div id="mobile-map-slot" class="pt-2 empty:hidden"></div>
            </div>

            <!-- Perkiraan Tinggi Air (Grid Kartu Padat & Rapi) -->
            <div>
                <label class="block text-xs font-bold text-[#151C4B] mb-1.5 flex items-center justify-between">
                    <span>Perkiraan Tinggi Air</span>
                    <span class="text-[10px] text-red-600 font-bold">* Wajib</span>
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
                        <label class="relative flex items-center gap-2.5 p-2.5 rounded-xl border border-[#5A7A9A]/30 bg-[#EFF0F0]/60 hover:bg-[#69BFEF]/10 cursor-pointer transition-all has-[:checked]:bg-[#69BFEF]/15 has-[:checked]:border-[#151C4B] has-[:checked]:ring-2 has-[:checked]:ring-[#69BFEF]/40 group h-14">
                            <input type="radio" name="water_level" value="{{ $key }}" @checked(old('water_level', 'selutut') === $key) class="sr-only">
                            <span class="w-7 h-7 rounded-lg bg-white border border-[#5A7A9A]/25 text-[#151C4B] flex items-center justify-center shrink-0">
                                <svg class="w-3.5 h-3.5 text-[#5A7A9A]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 2.69l5.66 5.66a8 8 0 11-11.31 0z"/>
                                </svg>
                            </span>
                            <div class="overflow-hidden">
                                <span class="block text-[11px] font-extrabold text-[#151C4B] truncate leading-tight">{{ $label }}</span>
                                @if($info['sub'])
                                    <span class="block text-[9px] font-semibold text-[#5A7A9A] leading-tight mt-0.5">{{ $info['sub'] }}</span>
                                @endif
                            </div>
                        </label>
                    @endforeach
                </div>
            </div>

            <!-- Dropzone Foto Kondisi Lapangan (Kotak Garis Putus-putus) -->
            <div>
                <label class="block text-xs font-bold text-[#151C4B] mb-1.5 flex items-center justify-between">
                    <span>Foto Kondisi Lapangan (Opsional)</span>
                    <span class="text-[10px] text-[#5A7A9A]">Maks. 4MB (JPG, PNG, WEBP)</span>
                </label>
                
                <div id="dropzone-container" 
                     class="border-2 border-dashed border-[#5A7A9A]/40 rounded-2xl p-4 bg-[#EFF0F0]/60 hover:bg-[#69BFEF]/10 hover:border-[#69BFEF] transition-all text-center relative group min-h-[100px] flex flex-col items-center justify-center">
                    
                    <input type="file" 
                           name="photo" 
                           id="photo-input" 
                           accept="image/*" 
                           onchange="handlePhotoPreview(event)"
                           class="absolute inset-0 opacity-0 cursor-pointer w-full h-full z-10">

                    <!-- Prompt Awal Saat Belum Ada Foto -->
                    <div id="photo-upload-prompt" class="space-y-1 pointer-events-none">
                        <div class="w-8 h-8 rounded-xl bg-white border border-[#5A7A9A]/25 text-[#151C4B] mx-auto flex items-center justify-center shadow-xs group-hover:scale-105 transition-transform">
                            <svg class="w-4 h-4 text-[#5A7A9A]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                        </div>
                        <p class="text-xs font-bold text-[#151C4B]">Klik atau seret foto kondisi banjir ke sini</p>
                        <p class="text-[10px] text-[#5A7A9A]">Foto mempermudah validasi cepat oleh Operator Desa</p>
                    </div>

                    <!-- Thumbnail Preview Saat File Dipilih -->
                    <div id="photo-preview-container" class="hidden flex items-center gap-3 w-full bg-white p-2 rounded-xl border border-[#5A7A9A]/30 relative z-20">
                        <img id="photo-preview-img" src="" alt="Preview Foto" class="w-14 h-14 rounded-lg object-cover border border-[#5A7A9A]/25 shrink-0">
                        <div class="text-left overflow-hidden flex-1">
                            <p id="photo-file-name" class="text-xs font-bold text-[#151C4B] truncate">nama_foto.jpg</p>
                            <p id="photo-file-status" class="text-[10px] text-emerald-700 font-semibold mt-0.5">✓ Foto siap diunggah</p>
                        </div>
                        <button type="button" 
                                onclick="removeSelectedPhoto(event)"
                                class="p-1.5 rounded-lg bg-red-50 hover:bg-red-100 text-red-600 text-xs font-bold transition-colors cursor-pointer"
                                title="Hapus foto terpilih">
                            ✕
                        </button>
                    </div>
                </div>
            </div>

            <!-- Cerita Kondisi di Lapangan -->
            <div>
                <label for="description-input" class="block text-xs font-bold text-[#151C4B] mb-1.5 flex items-center justify-between">
                    <span>Cerita Kondisi di Lapangan</span>
                    <span class="text-[10px] text-red-600 font-bold">* Wajib</span>
                </label>
                <textarea id="description-input" 
                          name="description" 
                          rows="3" 
                          minlength="8"
                          required 
                          placeholder="Contoh: Depan SDN 02 Dusun Mekar Jaya air sudah selutut sejak pukul 06.00, arus deras dan mulai masuk pekarangan rumah..." 
                          class="w-full rounded-xl border border-[#5A7A9A]/35 px-3.5 py-2.5 text-xs text-[#151C4B] bg-[#EFF0F0]/60 focus:bg-white hover:border-[#69BFEF] focus:border-[#151C4B] focus:ring-2 focus:ring-[#69BFEF]/30 transition-all outline-none leading-relaxed">{{ old('description') }}</textarea>
                <div class="flex items-center gap-1.5 mt-1 text-[11px] text-[#5A7A9A]">
                    <svg class="w-3.5 h-3.5 shrink-0 text-[#5A7A9A]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>Narasi dapat dirapikan otomatis oleh asisten cerdas JageSambas tanpa mengubah fakta kejadian.</span>
                </div>
            </div>

            <!-- Tombol Kirim Laporan -->
            <button type="submit" 
                    class="w-full py-3.5 rounded-xl bg-[#151C4B] hover:bg-[#24306E] text-white font-extrabold text-sm shadow-md transition-all duration-200 transform hover:scale-[1.01] active:scale-95 flex items-center justify-center gap-2 cursor-pointer">
                <svg class="w-4 h-4 text-[#69BFEF]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
                </svg>
                <span>Kirim Laporan Banjir</span>
            </button>
        </div>

        <!-- ============================================== -->
        <!-- KOLOM KANAN (lg:col-span-5): PANEL PENDAMPING  -->
        <!-- ============================================== -->
        <div id="desktop-map-slot" class="lg:col-span-5 space-y-4 lg:sticky lg:top-4">
            
            <!-- Kartu 1: Pratinjau Titik Koordinat -->
            <div id="card-pratinjau-map" class="bg-white border border-[#5A7A9A]/25 rounded-3xl p-4 shadow-sm space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 rounded-xl bg-[#151C4B] text-[#69BFEF] flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a2 2 0 01-2.828 0l-4.243-4.243a8 8 0 1111.314 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-xs font-extrabold text-[#151C4B]">Pratinjau Titik Koordinat</h3>
                            <p class="text-[10px] text-[#5A7A9A]">Kerawanan ML, titik banjir &amp; posko terdekat</p>
                        </div>
                    </div>
                    <div class="inline-flex rounded-xl border border-[#5A7A9A]/25 bg-[#EFF0F0] p-0.5 text-[10px] font-bold">
                        <button type="button" data-lapor-basemap="osm" onclick="setLaporBasemap('osm')"
                                class="lapor-basemap-btn px-2 py-0.5 rounded-lg bg-[#151C4B] text-white cursor-pointer transition-colors">
                            Default
                        </button>
                        <button type="button" data-lapor-basemap="satelit" onclick="setLaporBasemap('satelit')"
                                class="lapor-basemap-btn px-2 py-0.5 rounded-lg text-[#151C4B] hover:bg-white cursor-pointer transition-colors">
                            Satelit
                        </button>
                        <button type="button" data-lapor-basemap="medan" onclick="setLaporBasemap('medan')"
                                class="lapor-basemap-btn px-2 py-0.5 rounded-lg text-[#151C4B] hover:bg-white cursor-pointer transition-colors">
                            Medan
                        </button>
                    </div>
                </div>

                <!-- Kontrol Toggle Overlay Mini Map -->
                <div class="flex flex-wrap items-center gap-1.5 text-[10px] font-bold">
                    <button type="button" id="btn-lapor-kerawanan" onclick="toggleLaporKerawanan()"
                            class="px-2 py-1 rounded-lg border border-[#375534]/30 bg-[#375534] text-white transition-colors cursor-pointer">
                        Kerawanan ML
                    </button>
                    <button type="button" id="btn-lapor-villages" onclick="toggleLaporVillages()"
                            class="px-2 py-1 rounded-lg border border-[#151C4B]/30 bg-[#151C4B] text-white transition-colors cursor-pointer">
                        Desa Banjir
                    </button>
                    <button type="button" id="btn-lapor-floods" onclick="toggleLaporFloods()"
                            class="px-2 py-1 rounded-lg border border-purple-700/30 bg-purple-600 text-white transition-colors cursor-pointer">
                        Banjir
                    </button>
                    <button type="button" id="btn-lapor-posko" onclick="toggleLaporPosko()"
                            class="px-2 py-1 rounded-lg border border-sky-700/30 bg-sky-600 text-white transition-colors cursor-pointer">
                        Posko
                    </button>
                    <button type="button" id="btn-lapor-districts" onclick="toggleLaporDistricts()"
                            class="px-2 py-1 rounded-lg border border-[#5A7A9A]/30 bg-[#EFF0F0] text-[#151C4B] transition-colors cursor-pointer">
                        Kecamatan
                    </button>
                </div>

                <!-- Kotak Peta Mini (Bersih Tanpa Overlay Teks di Dalam Peta) -->
                <div class="rounded-2xl overflow-hidden border border-[#5A7A9A]/25 shadow-inner relative h-[260px]">
                    <div id="mini-map" class="w-full h-full"></div>
                </div>

                <!-- Bar Koordinat Aktif (Di Bawah Peta agar Tidak Menutupi Peta di Mobile) -->
                <div class="bg-[#EFF0F0]/75 border border-[#5A7A9A]/25 rounded-xl px-3 py-1.5 flex items-center justify-between text-[10px] font-mono font-bold text-[#151C4B]">
                    <span>Lat: <span id="preview-lat" class="text-[#5A7A9A]">{{ old('latitude', $defaultLatStr) }}</span></span>
                    <span>Lng: <span id="preview-lng" class="text-[#5A7A9A]">{{ old('longitude', $defaultLngStr) }}</span></span>
                </div>

                <!-- Aksi Cek Lokasi Terpilih (Street View 360° & Rute Google Maps) -->
                <div class="flex flex-wrap items-center gap-1.5">
                    <a id="lapor-streetview-link"
                       href="https://www.google.com/maps/@?api=1&map_action=pano&viewpoint={{ old('latitude', $defaultLatStr) }},{{ old('longitude', $defaultLngStr) }}"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="flex-1 text-center px-2.5 py-1.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-[11px] font-bold transition-colors">
                        👁️ Cek Street View 360° Titik Ini ↗
                    </a>
                    <a id="lapor-gmaps-link"
                       href="https://www.google.com/maps/dir/?api=1&destination={{ old('latitude', $defaultLatStr) }},{{ old('longitude', $defaultLngStr) }}&travelmode=driving"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="px-2.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold transition-colors">
                        🗺️ Rute Google Maps ↗
                    </a>
                </div>

                <!-- Legenda Ringkas -->
                <div class="flex flex-wrap items-center gap-2.5 text-[10px] font-semibold text-[#151C4B]">
                    <span class="flex items-center gap-1">
                        <span class="w-2.5 h-2.5 rounded-full bg-red-600"></span> Pin Laporan Anda
                    </span>
                    <span class="flex items-center gap-1" title="Penanda desa terdampak banjir BPBD 2017–2025">
                        Pin Banjir (<span id="lapor-legend-flood-villages">124</span>):
                        <span class="inline-flex items-center gap-0.5"><span class="w-2 h-2 rounded-full bg-red-600 inline-block"></span>&ge;5th</span>
                        <span class="inline-flex items-center gap-0.5"><span class="w-2 h-2 rounded-full bg-orange-600 inline-block"></span>3–4th</span>
                        <span class="inline-flex items-center gap-0.5"><span class="w-2 h-2 rounded-full bg-yellow-500 inline-block"></span>1–2th</span>
                    </span>
                    <span class="flex items-center gap-1">
                        <span class="w-2.5 h-2.5 rounded-full bg-purple-600"></span> Banjir (<span id="lapor-legend-flood-count">0</span>)
                    </span>
                    <span class="flex items-center gap-1">
                        <span class="w-2.5 h-2.5 rounded-full bg-sky-600"></span> Posko (<span id="lapor-legend-posko-count">0</span>)
                    </span>
                    <span class="flex items-center gap-1.5 text-[#5A7A9A]">
                        <span class="inline-flex items-center gap-0.5"><span class="w-2.5 h-2.5 rounded-xs bg-red-500/80"></span> Tinggi</span>
                        <span class="inline-flex items-center gap-0.5"><span class="w-2.5 h-2.5 rounded-xs bg-amber-400/85"></span> Sedang</span>
                        <span class="inline-flex items-center gap-0.5"><span class="w-2.5 h-2.5 rounded-xs bg-emerald-500/80"></span> Rendah</span>
                    </span>
                </div>

                <p class="text-[10px] text-[#5A7A9A] leading-relaxed flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5 shrink-0 text-[#69BFEF]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>Geser pin merah atau klik pada peta untuk mengatur koordinat lokasi secara presisi.</span>
                </p>
            </div>

            <!-- Kartu 2: Alur Verifikasi & Panduan Singkat -->
            <div class="bg-white border border-[#5A7A9A]/25 rounded-3xl p-5 shadow-sm space-y-3.5">
                <div class="flex items-center gap-2.5 pb-2.5 border-b border-[#5A7A9A]/20">
                    <div class="w-8 h-8 rounded-xl bg-[#151C4B] text-[#69BFEF] flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2"/>
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-xs font-extrabold text-[#151C4B]">Alur Verifikasi Laporan</h3>
                        <p class="text-[10px] text-[#5A7A9A]">3 Tahap Validasi Siaga Bencana</p>
                    </div>
                </div>

                <!-- 3 Tahap Status Laporan -->
                <div class="space-y-2.5 text-xs">
                    <div class="flex items-start gap-2.5 p-2.5 rounded-2xl bg-[#EFF0F0]/70 border border-[#5A7A9A]/20">
                        <div class="w-6 h-6 rounded-full bg-[#151C4B] text-white font-black text-[11px] flex items-center justify-center shrink-0 mt-0.5 shadow-xs">
                            1
                        </div>
                        <div>
                            <h4 class="font-extrabold text-[#151C4B]">Laporan Dikirim</h4>
                            <p class="text-[11px] text-slate-600 mt-0.5 leading-relaxed">
                                Laporan tersimpan di database sistem dengan status <strong>Menunggu</strong> verifikasi.
                            </p>
                        </div>
                    </div>

                    <div class="flex items-start gap-2.5 p-2.5 rounded-2xl bg-[#69BFEF]/10 border border-[#69BFEF]/35">
                        <div class="w-6 h-6 rounded-full bg-[#5A7A9A] text-white font-black text-[11px] flex items-center justify-center shrink-0 mt-0.5 shadow-xs">
                            2
                        </div>
                        <div>
                            <h4 class="font-extrabold text-[#151C4B]">Pemeriksaan Operator Desa</h4>
                            <p class="text-[11px] text-[#5A7A9A] mt-0.5 leading-relaxed">
                                Perangkat desa setempat mengecek kebenaran data dan foto lapangan untuk mencegah laporan palsu.
                            </p>
                        </div>
                    </div>

                    <div class="flex items-start gap-2.5 p-2.5 rounded-2xl bg-emerald-50/70 border border-emerald-200/70">
                        <div class="w-6 h-6 rounded-full bg-emerald-600 text-white font-black text-[11px] flex items-center justify-center shrink-0 mt-0.5 shadow-xs">
                            3
                        </div>
                        <div>
                            <h4 class="font-extrabold text-emerald-900">Tayang di Peta Publik</h4>
                            <p class="text-[11px] text-emerald-800 mt-0.5 leading-relaxed">
                                Titik banjir diverifikasi dan langsung tampil di peta kewaspadaan kabupaten &amp; diteruskan ke BPBD.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Tips Foto Lapangan yang Jelas -->
                <div class="p-3.5 rounded-2xl bg-[#151C4B]/[0.04] border border-[#5A7A9A]/25 space-y-1.5 text-xs text-[#151C4B]">
                    <h4 class="font-extrabold text-[#151C4B] flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-[#5A7A9A]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                            <circle cx="12" cy="13" r="3"/>
                        </svg>
                        <span>Panduan Singkat Foto Lapangan</span>
                    </h4>
                    <ul class="text-[11px] text-[#5A7A9A] space-y-1 list-disc pl-4 leading-relaxed font-medium">
                        <li>Sertakan patokan tinggi air (misal: pagar rumah, tiang listrik, atau ban kendaraan).</li>
                        <li>Hindari memotret melawan cahaya matahari langsung atau tanpa senter di malam hari.</li>
                        <li><strong class="text-[#151C4B]">Utamakan keselamatan</strong>, jangan membahayakan diri di arus banjir deras.</li>
                    </ul>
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
let lastValidLat = 1.2195;
let lastValidLng = 109.1705;
let laporDetectSeq = 0;
let lastMapPickAt = 0;
let lastVillageSelectionKey = '';
let laporDesaGeoJson = null;
let laporSelectedAdm4 = '';
const laporFloodMarkers = [];
const laporPoskoMarkers = [];
const laporDistrictMarkers = [];
const laporRasterBounds = @json($rasterBounds);
let laporKerawananVisible = true;
let laporVillagesVisible = true;
let laporFloodsVisible = true;
let laporPoskoVisible = true;
let laporDistrictsVisible = false;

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
    btn.classList.toggle('bg-[#EFF0F0]', !isActive);
    btn.classList.toggle('text-[#151C4B]', !isActive);
    btn.classList.toggle('border-[#5A7A9A]/30', !isActive);
}

function setLaporBasemap(mode) {
    if (!miniMap) return;
    ['osm', 'satelit', 'medan'].forEach(id => {
        if (miniMap.getLayer(id)) {
            miniMap.setLayoutProperty(id, 'visibility', id === mode ? 'visible' : 'none');
        }
    });
    document.querySelectorAll('.lapor-basemap-btn').forEach(btn => {
        const active = btn.dataset.laporBasemap === mode;
        btn.classList.toggle('bg-[#151C4B]', active);
        btn.classList.toggle('text-white', active);
        btn.classList.toggle('text-[#151C4B]', !active);
    });
}

function toggleLaporKerawanan() {
    if (!miniMap || !miniMap.getLayer('lapor-kerawanan-raster-layer')) return;
    laporKerawananVisible = !laporKerawananVisible;
    miniMap.setLayoutProperty('lapor-kerawanan-raster-layer', 'visibility', laporKerawananVisible ? 'visible' : 'none');
    setLaporToggleVisual('btn-lapor-kerawanan', laporKerawananVisible, 'bg-[#375534]', 'border-[#375534]/30');
}

function toggleLaporVillages() {
    if (!miniMap || !miniMap.getLayer('lapor-village-points-circle')) return;
    laporVillagesVisible = !laporVillagesVisible;
    miniMap.setLayoutProperty('lapor-village-points-circle', 'visibility', laporVillagesVisible ? 'visible' : 'none');
    setLaporToggleVisual('btn-lapor-villages', laporVillagesVisible, 'bg-[#151C4B]', 'border-[#151C4B]/30');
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

function toggleLaporDistricts() {
    laporDistrictsVisible = !laporDistrictsVisible;
    syncLaporMarkerGroup(laporDistrictMarkers, laporDistrictsVisible);
    setLaporToggleVisual('btn-lapor-districts', laporDistrictsVisible, 'bg-[#1F2C5D]', 'border-[#1F2C5D]/30');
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

    const svLink = document.getElementById('lapor-streetview-link');
    if (svLink && window.jageStreetViewUrl) {
        svLink.href = window.jageStreetViewUrl(numLat, numLng);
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

function setGpsDetectStatus(msg, isOk) {
    const statusEl = document.getElementById('gps-detect-status');
    if (!statusEl) return;
    statusEl.textContent = msg;
    statusEl.className = 'text-[11px] font-bold rounded-xl px-3 py-2 border ' + (
        isOk
            ? 'bg-emerald-50 border-emerald-200 text-emerald-800'
            : 'bg-amber-50 border-amber-200 text-amber-900'
    );
    statusEl.classList.remove('hidden');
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
        updateCoords(vLat, vLng, true, { flash: true });
        highlightSelectedVillageOnMap(v.code_adm4 || hiddenEl?.dataset?.adm4 || '', v.name);
        setGpsDetectStatus(`✓ Titik awal dipusatkan ke Desa ${v.name}${v.district ? ', Kec. ' + v.district : ''}. Klik peta, geser pin merah, atau ubah angka koordinat secara manual bila perlu.`, true);
    }
};

// Ambil Lokasi GPS Otomatis
function ambilGps() {
    const btn = document.getElementById('btn-gps');
    if (!window.isSecureContext && !['localhost', '127.0.0.1'].includes(location.hostname)) {
        setGpsDetectStatus('GPS di HP butuh HTTPS (alamat HTTP IP LAN diblokir browser). Gunakan pin peta di bawah atau buka via HTTPS/localhost.', false);
        return;
    }
    if (!navigator.geolocation) {
        setGpsDetectStatus('Perangkat tidak mendukung geolokasi GPS otomatis.', false);
        return;
    }

    if (btn) btn.classList.add('animate-pulse');

    navigator.geolocation.getCurrentPosition(
        async pos => {
            if (btn) btn.classList.remove('animate-pulse');
            const insideSambas = await SambasMapGuard.isPointInSambasAsync(pos.coords.longitude, pos.coords.latitude);
            if (!insideSambas) {
                SambasMapGuard.notifyOutsideSambas('Lokasi GPS Anda berada di luar wilayah Kabupaten Sambas. Silakan pilih titik di dalam peta Kabupaten Sambas.');
                return;
            }
            if (updateCoords(pos.coords.latitude, pos.coords.longitude, true, { flash: true })) {
                await detectAndSyncVillage(pos.coords.latitude, pos.coords.longitude, 'GPS perangkat');
            }
        },
        err => {
            if (btn) btn.classList.remove('animate-pulse');
            let msg = 'Gagal mendeteksi lokasi GPS. Pastikan izin lokasi aktif pada peramban HP Anda.';
            if (err.code === err.PERMISSION_DENIED) {
                msg = 'Izin lokasi ditolak peramban. Aktifkan izin GPS pada browser lalu coba lagi.';
            }
            setGpsDetectStatus(msg, false);
        },
        { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
    );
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

// Preview & Kompresi Otomatis Upload Foto (agar tidak gagal batas upload_max_filesize PHP 2MB)
function handlePhotoPreview(e) {
    const input = e.target;
    const file = input.files && input.files[0];
    const previewContainer = document.getElementById('photo-preview-container');
    const previewImg = document.getElementById('photo-preview-img');
    const uploadPrompt = document.getElementById('photo-upload-prompt');
    const fileNameSpan = document.getElementById('photo-file-name');
    const statusSpan = document.getElementById('photo-file-status');

    if (!file || !file.type.startsWith('image/')) return;

    const formatKb = (bytes) => bytes >= 1024 * 1024
        ? (bytes / (1024 * 1024)).toFixed(2) + ' MB'
        : Math.max(1, Math.round(bytes / 1024)) + ' KB';

    const showPreview = (dataUrl, finalFile, compressed) => {
        if (previewImg) previewImg.src = dataUrl;
        if (previewContainer) previewContainer.classList.remove('hidden');
        if (uploadPrompt) uploadPrompt.classList.add('hidden');
        if (fileNameSpan) fileNameSpan.textContent = finalFile.name;
        if (statusSpan) {
            statusSpan.textContent = compressed
                ? `✓ Foto dikompres otomatis & siap diunggah (${formatKb(finalFile.size)})`
                : `✓ Foto siap diunggah (${formatKb(finalFile.size)})`;
        }
    };

    const reader = new FileReader();
    reader.onload = function(event) {
        const rawDataUrl = event.target.result;
        if (file.size <= 1400 * 1024 || typeof DataTransfer === 'undefined') {
            showPreview(rawDataUrl, file, false);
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
                        showPreview(rawDataUrl, file, false);
                        return;
                    }
                    const baseName = file.name.replace(/\.[^.]+$/, '') || 'foto-banjir';
                    const compressedFile = new File([blob], baseName + '.jpg', { type: 'image/jpeg', lastModified: Date.now() });
                    const dt = new DataTransfer();
                    dt.items.add(compressedFile);
                    input.files = dt.files;
                    showPreview(canvas.toDataURL('image/jpeg', 0.82), compressedFile, true);
                }, 'image/jpeg', 0.82);
            } catch (_) {
                showPreview(rawDataUrl, file, false);
            }
        };
        img.onerror = function() {
            showPreview(rawDataUrl, file, false);
        };
        img.src = rawDataUrl;
    };
    reader.readAsDataURL(file);
}

function removeSelectedPhoto(e) {
    e.stopPropagation();
    e.preventDefault();
    const input = document.getElementById('photo-input');
    const previewContainer = document.getElementById('photo-preview-container');
    const uploadPrompt = document.getElementById('photo-upload-prompt');
    if (input) input.value = '';
    if (previewContainer) previewContainer.classList.add('hidden');
    if (uploadPrompt) uploadPrompt.classList.remove('hidden');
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
    const initSvLink = document.getElementById('lapor-streetview-link');
    if (initSvLink && window.jageStreetViewUrl) {
        initSvLink.href = window.jageStreetViewUrl(initLat, initLng);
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
                    paint: { 'line-color': '#151C4B', 'line-width': 0.7, 'line-opacity': 0.24 }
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
                    paint: { 'line-color': '#151C4B', 'line-width': 2.2, 'line-opacity': 0.88 }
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
                            .setHTML(`<div style="font-size:11px;font-weight:700;color:#151C4B;">Desa ${escLaporHtml(p.name)}<br><span style="font-weight:500;color:#5A7A9A;">Kec. ${escLaporHtml(p.district)} · ${window.jageFloodCategoryLabel(p.hist_count)}</span></div>`)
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
                                <strong style="color:#151C4B;">Desa ${escLaporHtml(r.village_name)}</strong><br>
                                <span style="color:#9333EA;font-weight:700;">Banjir Terverifikasi · ${escLaporHtml(r.water_level_label)}</span><br>
                                <small style="color:#5A7A9A;">Kode: ${escLaporHtml(r.report_code ?? '-')}</small>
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
                    const gmapsHref = `https://www.google.com/maps/dir/?api=1&destination=${p.latitude},${p.longitude}&travelmode=driving`;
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
                                    <a href="${gmapsHref}" target="_blank" rel="noopener noreferrer" class="jage-pop-btn jage-pop-btn--gmaps">Google Maps ↗</a>
                                    <a href="${window.jageStreetViewUrl(p.latitude, p.longitude)}" target="_blank" rel="noopener noreferrer" class="jage-pop-btn jage-pop-btn--sv">Street View ↗</a>
                                </div>
                            </div>
                        `))
                        .addTo(miniMap);
                    m.getElement()?.classList.add('lapor-info-marker');
                    laporPoskoMarkers.push(m);
                });

                (data.districts || []).forEach(d => {
                    const distEl = document.createElement('div');
                    distEl.className = 'lapor-info-marker w-5 h-5 rounded-full bg-[#1F2C5D] border-2 border-white shadow-md flex items-center justify-center text-white cursor-pointer';
                    distEl.style.display = laporDistrictsVisible ? '' : 'none';
                    distEl.title = `Kec. ${d.name}`;
                    distEl.innerHTML = '<svg class="w-3 h-3 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6"/></svg>';
                    const capHtml = d.capital_name ? `<div style="color:#151C4B;font-size:10.5px;font-weight:700;">Ibu Kota: ${escLaporHtml(d.capital_name)}</div>` : '';
                    const m = new maplibregl.Marker({ element: distEl })
                        .setLngLat([d.longitude, d.latitude])
                        .setPopup(new maplibregl.Popup({ offset: 14 }).setHTML(`
                            <div style="font-size:11.5px;">
                                <strong style="color:#1F2C5D;">Kec. ${escLaporHtml(d.name)}</strong>
                                ${capHtml}
                                <span style="color:#5A7A9A;font-size:10.5px;">${Number(d.villages_count || 0)} Desa Terdaftar</span>
                            </div>
                        `))
                        .addTo(miniMap);
                    laporDistrictMarkers.push(m);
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
});
</script>
@endpush
