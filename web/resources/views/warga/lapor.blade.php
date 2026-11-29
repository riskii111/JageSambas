@extends('layouts.app')

@section('title', 'Form Lapor Banjir Cepat — JageSambas')

@push('head')
<link href="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.css" rel="stylesheet" />
<script src="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.js"></script>
<style>
    .maplibregl-popup-content {
        border-radius: 14px !important;
        padding: 10px 14px !important;
        font-family: 'Plus Jakarta Sans', sans-serif !important;
    }
</style>
@endpush

@section('content')
<div class="space-y-4 w-full">

    <!-- 1. TOP HEADER BAR: SEJAJAR DENGAN PUNCAK SIDEBAR -->
    <header class="bg-white border border-[#AEC3B0]/40 rounded-3xl p-3 md:py-2.5 md:px-4 shadow-sm flex items-center justify-between gap-2">
        <!-- Sisi Kiri: Judul & Subjudul -->
        <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-xl bg-[#E3EED4] text-[#0F2A1D] flex items-center justify-center font-extrabold shadow-inner shrink-0">
                <svg class="w-4 h-4 text-[#0F2A1D]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                </svg>
            </div>
            <div>
                <h1 class="text-sm md:text-base font-extrabold text-[#0F2A1D] tracking-tight leading-tight">Form Lapor Banjir Cepat</h1>
                <p class="text-[10px] md:text-[11px] text-[#6B9071] font-medium leading-none">Laporan Anda akan diperiksa Operator Desa sebelum ditampilkan di peta publik</p>
            </div>
        </div>

        <!-- Sisi Kanan: Badge Profil Pelapor -->
        <div class="flex items-center gap-2 pl-2 pr-3 py-1 rounded-xl bg-[#F8FAF9] border border-[#AEC3B0]/60 shrink-0">
            <div id="header-avatar-badge" class="w-7 h-7 rounded-lg bg-[#0F2A1D] text-[#E3EED4] flex items-center justify-center text-xs font-bold shadow-xs shrink-0 overflow-hidden">
                <img id="header-avatar-img" class="w-full h-full object-cover hidden" src="" alt="PP">
                <span id="header-avatar-initial">{{ strtoupper(substr(auth()->user()->name ?? 'AF', 0, 2)) }}</span>
            </div>
            <div class="text-left hidden sm:block">
                <p class="text-xs font-extrabold text-[#0F2A1D] leading-tight">{{ auth()->user()->name ?? 'Ahmad Fauzan' }}</p>
                <span class="text-[8px] uppercase font-bold text-[#6B9071] tracking-wider">{{ auth()->user()->role ?? 'WARGA' }}</span>
            </div>
        </div>
    </header>

    <!-- 2. LAYOUT GRID 2 KOLOM (Desktop lg:grid-cols-12, gap-6) -->
    <form method="POST" action="{{ route('warga.lapor.store') }}" enctype="multipart/form-data" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        @csrf

        <!-- ========================================== -->
        <!-- KOLOM KIRI (lg:col-span-7): KARTU FORM UTAMA -->
        <!-- ========================================== -->
        <div class="lg:col-span-7 bg-white border border-[#AEC3B0]/40 rounded-3xl p-5 md:p-6 shadow-sm space-y-4">
            
            <!-- Desa Lokasi Kejadian -->
            <div>
                <label for="village-select" class="block text-xs font-bold text-[#0F2A1D] mb-1.5 flex items-center justify-between">
                    <span>Desa Lokasi Kejadian</span>
                    <span class="text-[10px] text-red-600 font-bold">* Wajib</span>
                </label>
                <select name="village_id" id="village-select" required 
                        class="w-full rounded-xl border border-[#AEC3B0]/60 px-3.5 py-2.5 text-xs font-semibold bg-[#F8FAF9] text-[#0F2A1D] hover:border-[#6B9071] focus:ring-2 focus:ring-[#6B9071]/30 transition-all cursor-pointer outline-none">
                    @foreach($districts as $district)
                        <optgroup label="Kecamatan {{ $district->name }}">
                            @foreach($district->villages as $village)
                                <option value="{{ $village->id }}" 
                                        data-lat="{{ $village->latitude ?? 1.2195 }}" 
                                        data-lng="{{ $village->longitude ?? 109.1705 }}" 
                                        @selected((old('village_id') ?? $defaultVillageId) == $village->id)>
                                    Desa {{ $village->name }}
                                </option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
            </div>

            <!-- Blok Lokasi Ringkas: Input Koordinat GPS & Tombol Otomatis -->
            <div class="bg-[#F8FAF9] border border-[#AEC3B0]/40 rounded-2xl p-4 space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-[#0F2A1D] flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-[#375534]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                        <span>Koordinat Titik Kejadian (GPS)</span>
                    </span>
                    <span class="text-[10px] text-[#6B9071] font-semibold">Presisi Desimal 6 Angka</span>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="lat-input" class="block text-[11px] font-bold text-slate-700 mb-1">Latitude GPS</label>
                        <input id="lat-input" type="text" name="latitude" value="{{ old('latitude', '1.219500') }}" required 
                               class="w-full rounded-xl border border-[#AEC3B0]/60 px-3 py-2 text-xs font-mono font-semibold bg-white text-[#0F2A1D] hover:border-[#6B9071] focus:ring-2 focus:ring-[#6B9071]/30 transition-all outline-none">
                    </div>
                    <div>
                        <label for="lng-input" class="block text-[11px] font-bold text-slate-700 mb-1">Longitude GPS</label>
                        <input id="lng-input" type="text" name="longitude" value="{{ old('longitude', '109.170500') }}" required 
                               class="w-full rounded-xl border border-[#AEC3B0]/60 px-3 py-2 text-xs font-mono font-semibold bg-white text-[#0F2A1D] hover:border-[#6B9071] focus:ring-2 focus:ring-[#6B9071]/30 transition-all outline-none">
                    </div>
                </div>

                <div class="flex items-center justify-between gap-2 pt-1 flex-wrap">
                    <button type="button" 
                            onclick="ambilGps()" 
                            id="btn-gps" 
                            class="px-3.5 py-2 rounded-xl bg-[#0F2A1D] hover:bg-[#375534] text-[#E3EED4] text-xs font-bold transition-all shadow-xs flex items-center justify-center gap-1.5 cursor-pointer hover:scale-[1.01] active:scale-95">
                        <svg class="w-3.5 h-3.5 text-[#AEC3B0]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-2.21 0-4 1.79-4 4s1.79 4 4 4 4-1.79 4-4-1.79-4-4-4zm8.94 3A8.994 8.994 0 0013 3.06V1h-2v2.06A8.994 8.994 0 003.06 11H1v2h2.06A8.994 8.994 0 0011 20.94V23h2v-2.06A8.994 8.994 0 0020.94 13H23v-2h-2.06zM12 19c-3.87 0-7-3.13-7-7s3.13-7 7-7 7 3.13 7 7-3.13 7-7 7z"/>
                        </svg>
                        <span>Ambil Lokasi GPS Otomatis</span>
                    </button>
                    <span class="text-[10px] text-slate-500">Gunakan GPS akurat perangkat Anda</span>
                </div>

                <!-- Slot Penempatan Peta Mini di Mobile (< 1024px / < 768px) -->
                <div id="mobile-map-slot" class="pt-2 empty:hidden"></div>
            </div>

            <!-- Perkiraan Tinggi Air (Grid Kartu Padat & Rapi) -->
            <div>
                <label class="block text-xs font-bold text-[#0F2A1D] mb-1.5 flex items-center justify-between">
                    <span>Perkiraan Tinggi Air</span>
                    <span class="text-[10px] text-red-600 font-bold">* Wajib</span>
                </label>
                @php
                    $waterIcons = [
                        'mata_kaki'   => ['icon' => '💧', 'sub' => '~15 cm'],
                        'selutut'     => ['icon' => '🌊', 'sub' => '~45 cm'],
                        'sepinggang'  => ['icon' => '⚠️', 'sub' => '~80 cm'],
                        'sedada_plus' => ['icon' => '🚨', 'sub' => '>110 cm'],
                        'tidak_yakin' => ['icon' => '❓', 'sub' => 'Estimasi'],
                    ];
                @endphp
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
                    @foreach($waterLevels as $key => $label)
                        @php $info = $waterIcons[$key] ?? ['icon' => '💧', 'sub' => '']; @endphp
                        <label class="relative flex items-center gap-2 p-2.5 rounded-xl border border-[#AEC3B0]/60 bg-[#F8FAF9] hover:bg-[#E3EED4]/40 cursor-pointer transition-all has-[:checked]:bg-[#E3EED4] has-[:checked]:border-[#0F2A1D] has-[:checked]:ring-2 has-[:checked]:ring-[#0F2A1D]/20 group h-14">
                            <input type="radio" name="water_level" value="{{ $key }}" @checked(old('water_level', 'selutut') === $key) class="sr-only">
                            <span class="text-base shrink-0">{{ $info['icon'] }}</span>
                            <div class="overflow-hidden">
                                <span class="block text-[11px] font-extrabold text-[#0F2A1D] truncate leading-tight">{{ $label }}</span>
                                @if($info['sub'])
                                    <span class="block text-[9px] font-semibold text-[#6B9071] leading-tight mt-0.5">{{ $info['sub'] }}</span>
                                @endif
                            </div>
                        </label>
                    @endforeach
                </div>
            </div>

            <!-- Dropzone Foto Kondisi Lapangan (Kotak Garis Putus-putus) -->
            <div>
                <label class="block text-xs font-bold text-[#0F2A1D] mb-1.5 flex items-center justify-between">
                    <span>Foto Kondisi Lapangan (Opsional)</span>
                    <span class="text-[10px] text-[#6B9071]">Maks. 4MB (JPG, PNG, WEBP)</span>
                </label>
                
                <div id="dropzone-container" 
                     class="border-2 border-dashed border-[#AEC3B0] rounded-2xl p-4 bg-[#F8FAF9] hover:bg-[#E3EED4]/20 hover:border-[#6B9071] transition-all text-center relative group min-h-[100px] flex flex-col items-center justify-center">
                    
                    <input type="file" 
                           name="photo" 
                           id="photo-input" 
                           accept="image/*" 
                           onchange="handlePhotoPreview(event)"
                           class="absolute inset-0 opacity-0 cursor-pointer w-full h-full z-10">

                    <!-- Prompt Awal Saat Belum Ada Foto -->
                    <div id="photo-upload-prompt" class="space-y-1 pointer-events-none">
                        <div class="w-8 h-8 rounded-xl bg-[#E3EED4] text-[#0F2A1D] mx-auto flex items-center justify-center shadow-xs group-hover:scale-105 transition-transform">
                            <svg class="w-4 h-4 text-[#375534]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                        </div>
                        <p class="text-xs font-bold text-[#0F2A1D]">Klik atau seret foto kondisi banjir ke sini</p>
                        <p class="text-[10px] text-[#6B9071]">Foto mempermudah validasi cepat oleh Operator Desa</p>
                    </div>

                    <!-- Thumbnail Preview Saat File Dipilih -->
                    <div id="photo-preview-container" class="hidden flex items-center gap-3 w-full bg-white p-2 rounded-xl border border-[#AEC3B0]/50 relative z-20">
                        <img id="photo-preview-img" src="" alt="Preview Foto" class="w-14 h-14 rounded-lg object-cover border border-[#AEC3B0]/40 shrink-0">
                        <div class="text-left overflow-hidden flex-1">
                            <p id="photo-file-name" class="text-xs font-bold text-[#0F2A1D] truncate">nama_foto.jpg</p>
                            <p class="text-[10px] text-emerald-700 font-semibold mt-0.5">✓ Foto siap diunggah</p>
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
                <label for="description-input" class="block text-xs font-bold text-[#0F2A1D] mb-1.5 flex items-center justify-between">
                    <span>Cerita Kondisi di Lapangan</span>
                    <span class="text-[10px] text-red-600 font-bold">* Wajib</span>
                </label>
                <textarea id="description-input" 
                          name="description" 
                          rows="3" 
                          required 
                          placeholder="Contoh: Depan SDN 02 Dusun Mekar Jaya air sudah selutut sejak pukul 06.00, arus deras dan mulai masuk pekarangan rumah..." 
                          class="w-full rounded-xl border border-[#AEC3B0]/60 px-3.5 py-2.5 text-xs text-[#0F2A1D] bg-[#F8FAF9] focus:bg-white hover:border-[#6B9071] focus:ring-2 focus:ring-[#6B9071]/30 transition-all outline-none leading-relaxed">{{ old('description') }}</textarea>
                <div class="flex items-center gap-1.5 mt-1 text-[11px] text-[#6B9071]">
                    <svg class="w-3.5 h-3.5 shrink-0 text-[#375534]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>Narasi dapat dirapikan otomatis oleh asisten cerdas JageSambas tanpa mengubah fakta kejadian.</span>
                </div>
            </div>

            <!-- Tombol Kirim Laporan -->
            <button type="submit" 
                    class="w-full py-3.5 rounded-xl bg-[#0F2A1D] hover:bg-[#375534] text-[#E3EED4] font-extrabold text-sm shadow-md hover:shadow-[0_0_15px_rgba(227,238,212,0.6)] transition-all duration-300 transform hover:scale-[1.01] active:scale-95 flex items-center justify-center gap-2 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
                </svg>
                <span>Kirim Laporan Banjir</span>
            </button>
        </div>

        <!-- ============================================== -->
        <!-- KOLOM KANAN (lg:col-span-5): PANEL PENDAMPING  -->
        <!-- ============================================== -->
        <div id="desktop-map-slot" class="lg:col-span-5 space-y-4 lg:sticky lg:top-4">
            
            <!-- Kartu 1: Pratinjau Titik Koordinat (Secara default di Desktop) -->
            <div id="card-pratinjau-map" class="bg-white border border-[#AEC3B0]/40 rounded-3xl p-4 shadow-sm space-y-3">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <div class="w-7 h-7 rounded-lg bg-[#E3EED4] text-[#0F2A1D] flex items-center justify-center font-bold text-xs">
                            📍
                        </div>
                        <div>
                            <h3 class="text-xs font-extrabold text-[#0F2A1D]">Pratinjau Titik Koordinat</h3>
                            <p class="text-[10px] text-[#6B9071]">Live marker sesuai koordinat form</p>
                        </div>
                    </div>
                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-md bg-[#F8FAF9] text-[#375534] border border-[#AEC3B0]/30">
                        MapLibre OSM
                    </span>
                </div>

                <!-- Kotak Peta Mini (Tinggi 220px, rounded-2xl) -->
                <div class="rounded-2xl overflow-hidden border border-[#AEC3B0]/40 shadow-inner relative h-[220px]">
                    <div id="mini-map" class="w-full h-full"></div>
                    
                    <!-- Floating Coordinates Overlay -->
                    <div class="absolute bottom-2 left-2 right-2 bg-white/95 backdrop-blur-xs border border-[#AEC3B0]/60 rounded-xl px-2.5 py-1.5 shadow-sm flex items-center justify-between text-[10px] font-mono font-bold text-[#0F2A1D] z-10 pointer-events-none">
                        <span>Lat: <span id="preview-lat" class="text-[#375534]">{{ old('latitude', '1.219500') }}</span></span>
                        <span>Lng: <span id="preview-lng" class="text-[#375534]">{{ old('longitude', '109.170500') }}</span></span>
                    </div>
                </div>

                <p class="text-[10px] text-slate-500 leading-relaxed flex items-center gap-1.5">
                    <span class="shrink-0">💡</span> 
                    <span>Geser pin merah atau klik pada peta untuk mengatur koordinat lokasi secara presisi.</span>
                </p>
            </div>

            <!-- Kartu 2: Alur Verifikasi & Panduan Singkat -->
            <div class="bg-white border border-[#AEC3B0]/40 rounded-3xl p-5 shadow-sm space-y-3.5">
                <div class="flex items-center gap-2 pb-2.5 border-b border-[#AEC3B0]/30">
                    <div class="w-7 h-7 rounded-lg bg-[#E3EED4] text-[#0F2A1D] flex items-center justify-center font-bold text-xs">
                        📋
                    </div>
                    <div>
                        <h3 class="text-xs font-extrabold text-[#0F2A1D]">Alur Verifikasi Laporan</h3>
                        <p class="text-[10px] text-[#6B9071]">3 Tahap Validasi Siaga Bencana</p>
                    </div>
                </div>

                <!-- 3 Tahap Status Laporan -->
                <div class="space-y-2.5 text-xs">
                    <div class="flex items-start gap-2.5 p-2.5 rounded-2xl bg-[#F8FAF9] border border-[#AEC3B0]/30">
                        <div class="w-6 h-6 rounded-full bg-[#0F2A1D] text-[#E3EED4] font-black text-[11px] flex items-center justify-center shrink-0 mt-0.5 shadow-xs">
                            1
                        </div>
                        <div>
                            <h4 class="font-extrabold text-[#0F2A1D]">Laporan Dikirim</h4>
                            <p class="text-[11px] text-slate-600 mt-0.5 leading-relaxed">
                                Laporan tersimpan di database sistem dengan status <strong>Menunggu</strong> verifikasi.
                            </p>
                        </div>
                    </div>

                    <div class="flex items-start gap-2.5 p-2.5 rounded-2xl bg-amber-50/70 border border-amber-200/60">
                        <div class="w-6 h-6 rounded-full bg-amber-600 text-white font-black text-[11px] flex items-center justify-center shrink-0 mt-0.5 shadow-xs">
                            2
                        </div>
                        <div>
                            <h4 class="font-extrabold text-amber-900">Pemeriksaan Operator Desa</h4>
                            <p class="text-[11px] text-amber-800 mt-0.5 leading-relaxed">
                                Perangkat desa setempat mengecek kebenaran data dan foto lapangan untuk mencegah laporan palsu.
                            </p>
                        </div>
                    </div>

                    <div class="flex items-start gap-2.5 p-2.5 rounded-2xl bg-emerald-50/70 border border-emerald-200/60">
                        <div class="w-6 h-6 rounded-full bg-[#375534] text-[#E3EED4] font-black text-[11px] flex items-center justify-center shrink-0 mt-0.5 shadow-xs">
                            3
                        </div>
                        <div>
                            <h4 class="font-extrabold text-emerald-900">Tayang di Peta Publik</h4>
                            <p class="text-[11px] text-emerald-800 mt-0.5 leading-relaxed">
                                Titik banjir diverifikasi dan langsung tampil di peta kewaspadaan kabupaten & diteruskan ke BPBD.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Tips Foto Lapangan yang Jelas -->
                <div class="p-3.5 rounded-2xl bg-[#E3EED4] border border-[#AEC3B0]/60 space-y-1.5 text-xs text-[#0F2A1D]">
                    <h4 class="font-extrabold text-[#0F2A1D] flex items-center gap-1.5">
                        <span>📸</span> Panduan Singkat Foto Lapangan
                    </h4>
                    <ul class="text-[11px] text-[#375534] space-y-1 list-disc pl-4 leading-relaxed font-medium">
                        <li>Sertakan patokan tinggi air (misal: pagar rumah, tiang listrik, atau ban kendaraan).</li>
                        <li>Hindari memotret melawan cahaya matahari langsung atau tanpa senter di malam hari.</li>
                        <li><strong>Utamakan keselamatan</strong>, jangan membahayakan diri di arus banjir deras.</li>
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

// Sinkronisasi Avatar Pengguna
function syncUserAvatar() {
    const savedPhoto = localStorage.getItem('jagesambas_user_pp');
    const savedColor = localStorage.getItem('jagesambas_avatar_color');
    const avatarBadge = document.getElementById('header-avatar-badge');
    const avatarImg = document.getElementById('header-avatar-img');
    const avatarInitial = document.getElementById('header-avatar-initial');

    if (savedColor && avatarBadge) {
        avatarBadge.style.backgroundColor = savedColor;
    }
    if (savedPhoto && savedPhoto.trim() !== '') {
        if (avatarImg) {
            avatarImg.src = savedPhoto;
            avatarImg.classList.remove('hidden');
        }
        if (avatarInitial) avatarInitial.classList.add('hidden');
    }
}

// Update Nilai Koordinat di Input & Tampilan Preview
function updateCoords(lat, lng, fly = false) {
    const numLat = Number(lat);
    const numLng = Number(lng);
    const latFormatted = numLat.toFixed(6);
    const lngFormatted = numLng.toFixed(6);

    const latInput = document.getElementById('lat-input');
    const lngInput = document.getElementById('lng-input');
    const pLat = document.getElementById('preview-lat');
    const pLng = document.getElementById('preview-lng');

    if (latInput) latInput.value = latFormatted;
    if (lngInput) lngInput.value = lngFormatted;
    if (pLat) pLat.textContent = latFormatted;
    if (pLng) pLng.textContent = lngFormatted;

    if (reportMarker) {
        reportMarker.setLngLat([numLng, numLat]);
    }
    if (miniMap && fly) {
        miniMap.flyTo({ center: [numLng, numLat], zoom: 14, speed: 1.2 });
    }
}

// Ambil Lokasi GPS Otomatis
function ambilGps() {
    const btn = document.getElementById('btn-gps');
    if (!navigator.geolocation) {
        alert('Perangkat tidak mendukung geolokasi GPS otomatis.');
        return;
    }

    if (btn) btn.classList.add('animate-pulse');

    navigator.geolocation.getCurrentPosition(
        pos => {
            if (btn) btn.classList.remove('animate-pulse');
            updateCoords(pos.coords.latitude, pos.coords.longitude, true);
        },
        err => {
            if (btn) btn.classList.remove('animate-pulse');
            alert('Gagal mendeteksi lokasi GPS. Pastikan izin lokasi aktif pada peramban.');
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

// Preview Upload Foto
function handlePhotoPreview(e) {
    const file = e.target.files[0];
    const previewContainer = document.getElementById('photo-preview-container');
    const previewImg = document.getElementById('photo-preview-img');
    const uploadPrompt = document.getElementById('photo-upload-prompt');
    const fileNameSpan = document.getElementById('photo-file-name');

    if (file && file.type.startsWith('image/')) {
        const reader = new FileReader();
        reader.onload = function(event) {
            if (previewImg) previewImg.src = event.target.result;
            if (previewContainer) previewContainer.classList.remove('hidden');
            if (uploadPrompt) uploadPrompt.classList.add('hidden');
            if (fileNameSpan) fileNameSpan.textContent = file.name;
        };
        reader.readAsDataURL(file);
    }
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

    const latInput = document.getElementById('lat-input');
    const lngInput = document.getElementById('lng-input');
    let initLat = parseFloat(latInput?.value) || 1.2195;
    let initLng = parseFloat(lngInput?.value) || 109.1705;

    // Inisialisasi Peta Mini MapLibre
    if (typeof maplibregl !== 'undefined') {
        miniMap = new maplibregl.Map({
            container: 'mini-map',
            style: {
                version: 8,
                sources: {
                    osm: {
                        type: 'raster',
                        tiles: ['https://tile.openstreetmap.org/{z}/{x}/{y}.png'],
                        tileSize: 256,
                        attribution: '&copy; OpenStreetMap contributors'
                    }
                },
                layers: [{ id: 'osm', type: 'raster', source: 'osm' }]
            },
            center: [initLng, initLat],
            zoom: 13
        });

        miniMap.addControl(new maplibregl.NavigationControl({ showCompass: false }), 'top-right');

        // Pin Marker Merah Draggable
        reportMarker = new maplibregl.Marker({ color: '#DC2626', draggable: true })
            .setLngLat([initLng, initLat])
            .addTo(miniMap);

        reportMarker.on('dragend', () => {
            const lngLat = reportMarker.getLngLat();
            updateCoords(lngLat.lat, lngLat.lng, false);
        });

        miniMap.on('click', (e) => {
            updateCoords(e.lngLat.lat, e.lngLat.lng, false);
        });
    }

    // Input manual koordinat
    const handleManualInput = () => {
        const lat = parseFloat(latInput.value);
        const lng = parseFloat(lngInput.value);
        if (!isNaN(lat) && !isNaN(lng)) {
            updateCoords(lat, lng, false);
            if (miniMap) miniMap.panTo([lng, lat]);
        }
    };
    if (latInput) latInput.addEventListener('input', handleManualInput);
    if (lngInput) lngInput.addEventListener('input', handleManualInput);

    // Saat ganti desa, pusatkan peta ke koordinat desa terpilih
    const villageSelect = document.getElementById('village-select');
    if (villageSelect) {
        villageSelect.addEventListener('change', function() {
            const opt = this.options[this.selectedIndex];
            if (opt && opt.dataset.lat && opt.dataset.lng) {
                const vLat = parseFloat(opt.dataset.lat);
                const vLng = parseFloat(opt.dataset.lng);
                if (!isNaN(vLat) && !isNaN(vLng)) {
                    updateCoords(vLat, vLng, true);
                }
            }
        });
    }

    // Penempatan responsif slot peta
    placeMapCard();
    window.addEventListener('resize', placeMapCard);
});
</script>
@endpush
