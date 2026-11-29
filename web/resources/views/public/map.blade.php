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
                <div class="relative inline-block text-left shrink-0" id="profile-container">
                    <button type="button" 
                            onclick="toggleProfileDropdown(event)" 
                            class="flex items-center gap-2 pl-1 pr-2.5 py-1 rounded-xl bg-[#F8FAF9] hover:bg-[#E3EED4]/60 border border-[#AEC3B0]/60 transition-all duration-300 hover:scale-[1.02] hover:shadow-[0_0_12px_rgba(174,195,176,0.35)] cursor-pointer outline-none">
                        
                        <!-- Avatar Inisial / Foto Profil (PP) -->
                        <div id="header-avatar-badge" 
                             class="w-7 h-7 rounded-lg bg-[#0F2A1D] text-[#E3EED4] flex items-center justify-center text-xs font-bold shadow-xs overflow-hidden shrink-0 transition-all duration-300">
                            <img id="header-avatar-img" class="w-full h-full object-cover hidden" src="" alt="PP">
                            <span id="header-avatar-initial">{{ strtoupper(substr(auth()->user()->name, 0, 2)) }}</span>
                        </div>
                        
                        <div class="text-left hidden sm:block">
                            <p class="text-xs font-extrabold text-[#0F2A1D] leading-tight">{{ auth()->user()->name }}</p>
                            <span class="text-[8px] uppercase font-bold text-[#6B9071] tracking-wider">{{ auth()->user()->role }}</span>
                        </div>
                        <svg class="w-3 h-3 text-[#6B9071] transition-transform duration-200" id="profile-chevron" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <!-- Dropdown Menu Mengambang dengan Opsi Pengaturan Profil & Logout -->
                    <div id="profile-menu" 
                         class="hidden absolute right-0 mt-2 w-64 bg-white border border-[#AEC3B0]/60 rounded-2xl shadow-xl py-2 z-50 transition-all duration-200">
                        <!-- Info Ringkas Akun -->
                        <div class="px-4 py-3 border-b border-[#AEC3B0]/20 bg-[#F8FAF9] rounded-t-xl flex items-center gap-3">
                            <div id="menu-avatar-badge" class="w-10 h-10 rounded-xl bg-[#0F2A1D] text-[#E3EED4] flex items-center justify-center text-xs font-bold shadow-xs overflow-hidden shrink-0">
                                <img id="menu-avatar-img" class="w-full h-full object-cover hidden" src="" alt="PP">
                                <span id="menu-avatar-initial">{{ strtoupper(substr(auth()->user()->name, 0, 2)) }}</span>
                            </div>
                            <div class="overflow-hidden">
                                <p class="text-xs font-bold text-[#0F2A1D] truncate">{{ auth()->user()->name }}</p>
                                <p class="text-[10px] text-[#6B9071] truncate">{{ auth()->user()->email }}</p>
                                <span class="inline-block mt-0.5 px-2 py-0.5 rounded-full bg-[#E3EED4] text-[#0F2A1D] text-[9px] font-extrabold uppercase border border-[#AEC3B0]/40">
                                    {{ strtoupper(auth()->user()->role) }}
                                </span>
                            </div>
                        </div>

                        <!-- Opsi 1: Pengaturan Profil (Buka Modal Ganti PP & Warna Bebas) -->
                        <div class="py-1">
                            <button type="button" 
                                    onclick="openProfileModal()"
                                    class="w-full text-left px-4 py-2 text-xs font-semibold text-[#0F2A1D] hover:bg-[#E3EED4]/50 flex items-center gap-2.5 transition-colors cursor-pointer">
                                <svg class="w-4 h-4 text-[#6B9071]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                                <span>Pengaturan Profil & Foto (PP)</span>
                            </button>
                        </div>

                        <!-- Opsi 2: Keluar (Logout) -->
                        <div class="border-t border-[#AEC3B0]/20 pt-1">
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" 
                                        class="w-full text-left px-4 py-2 text-xs font-bold text-red-600 hover:bg-red-50 flex items-center gap-2.5 transition-colors cursor-pointer">
                                    <svg class="w-4 h-4 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                                    </svg>
                                    <span>Keluar (Logout)</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @else
                <div class="flex items-center gap-2">
                    <span class="px-2.5 py-1 rounded-xl bg-[#E7D8C3] border border-[#C6B7A2] text-[#531B24] text-[11px] font-extrabold flex items-center gap-1.5 shadow-xs">
                        <span class="w-2 h-2 rounded-full bg-[#531B24] animate-pulse"></span>
                        <span>Mode Publik (Tamu)</span>
                    </span>
                    <a href="{{ route('login') }}" 
                       class="px-3 py-1 rounded-xl border border-[#C6B7A2] text-xs font-bold shadow-xs hover:bg-[#E7D8C3] transition-all text-[#531B24]">
                        Masuk Warga
                    </a>
                </div>
            @endauth
        </div>

        <!-- BARIS BAWAH: FILTER WILAYAH & TOMBOL LAPOR BANJIR (MERAPAT TANPA JEDA JAUH) -->
        <div class="flex flex-wrap items-center gap-2 pt-1 border-t border-[#AEC3B0]/20">
            <!-- Filter Dropdown Form -->
            <form method="GET" action="{{ route('public.map') }}" class="flex flex-wrap items-center gap-2">
                <select name="district_id" onchange="this.form.submit()" 
                        class="pl-3 pr-7 py-1.5 rounded-xl border border-[#AEC3B0]/60 text-xs font-semibold bg-[#F8FAF9] text-[#0F2A1D] hover:border-[#6B9071] focus:ring-2 focus:ring-[#6B9071]/30 transition-all cursor-pointer">
                    <option value="">Semua Kecamatan</option>
                    @foreach($districts as $district)
                        <option value="{{ $district->id }}" @selected(request('district_id') == $district->id)>
                            Kec. {{ $district->name }}
                        </option>
                    @endforeach
                </select>

                <select name="village_id" onchange="this.form.submit()" 
                        class="pl-3 pr-7 py-1.5 rounded-xl border border-[#AEC3B0]/60 text-xs font-semibold bg-[#F8FAF9] text-[#0F2A1D] hover:border-[#6B9071] focus:ring-2 focus:ring-[#6B9071]/30 transition-all cursor-pointer">
                    @foreach($villages as $village)
                        <option value="{{ $village->id }}" @selected($selectedVillage && $selectedVillage->id === $village->id)>
                            Desa {{ $village->name }}
                        </option>
                    @endforeach
                </select>
            </form>

            <!-- Tombol Lapor Banjir CTA Utama Desktop -->
            @auth
                <a href="{{ auth()->user()->isWarga() ? route('warga.lapor') : '#' }}"
                   class="px-3.5 py-1.5 rounded-xl bg-[#0F2A1D] text-[#E3EED4] text-xs font-bold shadow-xs hover:bg-[#375534] hover:shadow-[0_0_12px_rgba(227,238,212,0.6)] transition-all duration-300 transform hover:scale-[1.02] hidden md:flex items-center gap-1.5 shrink-0">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>+ Lapor Banjir</span>
                </a>
            @else
                <button type="button" 
                        onclick="bukaModalGuest()" 
                        class="px-3.5 py-1.5 rounded-xl text-xs font-bold shadow-xs transition-all duration-300 transform hover:scale-[1.02] hidden md:flex items-center gap-1.5 shrink-0 cursor-pointer text-[#F3ECE2]"
                        style="background: linear-gradient(135deg, #531B24 0%, #6A2931 100%);">
                    <svg class="w-3.5 h-3.5 text-[#E7D8C3]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>+ Lapor Banjir</span>
                </button>
            @endauth
        </div>
    </header>

    <!-- MODAL PENGATURAN PROFIL & BEBAS GANTI PP (FOTO PROFIL / PILIHAN WARNA BEBAS) -->
    @auth
    <div id="profile-modal" style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/40 backdrop-blur-xs transition-opacity duration-300">
        <div class="bg-white border border-[#AEC3B0]/60 rounded-3xl p-6 shadow-2xl max-w-md w-full space-y-5 animate-in fade-in zoom-in-95">
            <!-- Header Modal -->
            <div class="flex items-center justify-between pb-3 border-b border-[#AEC3B0]/30">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-xl bg-[#E3EED4] text-[#0F2A1D] flex items-center justify-center font-bold">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                        </svg>
                    </div>
                    <h3 class="text-base font-extrabold text-[#0F2A1D]">Pengaturan Profil & Foto (PP)</h3>
                </div>
                <button type="button" onclick="closeProfileModal()" class="w-8 h-8 rounded-xl bg-[#F8FAF9] hover:bg-slate-200 text-slate-500 flex items-center justify-center text-lg font-bold transition-colors">
                    &times;
                </button>
            </div>

            <!-- Bagian 1: Preview Avatar & Upload PP -->
            <div class="flex flex-col items-center gap-3 py-2 bg-[#F8FAF9] rounded-2xl p-4 border border-[#AEC3B0]/30">
                <div id="modal-preview-avatar" 
                     class="w-20 h-20 rounded-3xl bg-[#0F2A1D] text-[#E3EED4] flex items-center justify-center text-2xl font-black shadow-md overflow-hidden relative group border-2 border-white ring-2 ring-[#AEC3B0]/50 transition-all duration-300">
                    <img id="modal-preview-img" class="w-full h-full object-cover hidden" src="" alt="Preview PP">
                    <span id="modal-preview-initial">{{ strtoupper(substr(auth()->user()->name, 0, 2)) }}</span>
                </div>

                <div class="flex flex-wrap items-center justify-center gap-2">
                    <!-- Tombol Unggah Foto Baru -->
                    <label class="px-3.5 py-1.5 rounded-xl bg-[#0F2A1D] hover:bg-[#375534] text-[#E3EED4] text-xs font-bold shadow-xs cursor-pointer transition-all flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                        <span>Ganti Foto (PP)</span>
                        <input type="file" id="pp-file-input" accept="image/*" class="hidden" onchange="handlePpFileSelect(event)">
                    </label>

                    <!-- Tombol Hapus Foto / Gunakan Inisial -->
                    <button type="button" onclick="removePpPhoto()" class="px-3 py-1.5 rounded-xl border border-red-200 text-red-600 hover:bg-red-50 text-xs font-semibold transition-all">
                        Hapus Foto
                    </button>
                </div>
                <p class="text-[10px] text-slate-500 text-center">Bebas unggah foto profil (PNG/JPG/WEBP). Disimpan di browser Anda.</p>
            </div>

            <!-- Bagian 2: Pilihan Warna Bebas untuk Avatar -->
            <div class="space-y-2">
                <label class="block text-xs font-bold text-[#0F2A1D]">Pilihan Warna Bebas Avatar</label>
                <div class="flex items-center gap-2 flex-wrap">
                    <button type="button" onclick="setAvatarBgColor('#0F2A1D')" class="w-7 h-7 rounded-full bg-[#0F2A1D] border-2 border-white shadow-xs hover:scale-110 transition-transform" title="Hijau Gelap JageSambas"></button>
                    <button type="button" onclick="setAvatarBgColor('#375534')" class="w-7 h-7 rounded-full bg-[#375534] border-2 border-white shadow-xs hover:scale-110 transition-transform" title="Hijau Hutan"></button>
                    <button type="button" onclick="setAvatarBgColor('#6B9071')" class="w-7 h-7 rounded-full bg-[#6B9071] border-2 border-white shadow-xs hover:scale-110 transition-transform" title="Sage Green"></button>
                    <button type="button" onclick="setAvatarBgColor('#AEC3B0')" class="w-7 h-7 rounded-full bg-[#AEC3B0] border-2 border-white shadow-xs hover:scale-110 transition-transform" title="Celadon"></button>
                    <button type="button" onclick="setAvatarBgColor('#1E3A8A')" class="w-7 h-7 rounded-full bg-[#1E3A8A] border-2 border-white shadow-xs hover:scale-110 transition-transform" title="Navy Blue"></button>
                    <button type="button" onclick="setAvatarBgColor('#D97706')" class="w-7 h-7 rounded-full bg-[#D97706] border-2 border-white shadow-xs hover:scale-110 transition-transform" title="Amber"></button>
                    <button type="button" onclick="setAvatarBgColor('#BE123C')" class="w-7 h-7 rounded-full bg-[#BE123C] border-2 border-white shadow-xs hover:scale-110 transition-transform" title="Crimson"></button>
                    <button type="button" onclick="setAvatarBgColor('#6D28D9')" class="w-7 h-7 rounded-full bg-[#6D28D9] border-2 border-white shadow-xs hover:scale-110 transition-transform" title="Purple"></button>
                    
                    <!-- Custom Color Picker Bebas -->
                    <label class="relative flex items-center justify-center w-7 h-7 rounded-full bg-gradient-to-tr from-pink-500 via-amber-400 to-blue-500 cursor-pointer shadow-xs border-2 border-white hover:scale-110 transition-transform" title="Pilih Warna Custom Bebas">
                        <input type="color" id="custom-avatar-color" class="opacity-0 absolute inset-0 w-full h-full cursor-pointer" onchange="setAvatarBgColor(this.value)">
                        <span class="text-[9px] font-black text-white drop-shadow">+</span>
                    </label>
                </div>
            </div>

            <!-- Bagian 3: Data Identitas Pengguna -->
            <div class="space-y-2 pt-2 border-t border-[#AEC3B0]/30 text-xs">
                <div class="flex justify-between items-center py-1">
                    <span class="text-slate-500">Nama Lengkap:</span>
                    <span class="font-bold text-[#0F2A1D]">{{ auth()->user()->name }}</span>
                </div>
                <div class="flex justify-between items-center py-1">
                    <span class="text-slate-500">Email:</span>
                    <span class="font-bold text-[#0F2A1D]">{{ auth()->user()->email }}</span>
                </div>
                <div class="flex justify-between items-center py-1">
                    <span class="text-slate-500">Peran Akun:</span>
                    <span class="px-2 py-0.5 rounded-full bg-[#E3EED4] text-[#0F2A1D] text-[10px] font-extrabold uppercase border border-[#AEC3B0]/40">
                        {{ strtoupper(auth()->user()->role) }}
                    </span>
                </div>
            </div>

            <!-- Tombol Aksi Simpan & Batal -->
            <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-[#AEC3B0]/30">
                <button type="button" onclick="closeProfileModal()" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-bold text-slate-700 hover:bg-slate-100 transition-colors">
                    Batal
                </button>
                <button type="button" onclick="saveProfileSettings()" class="px-4 py-2 rounded-xl bg-[#0F2A1D] text-[#E3EED4] text-xs font-bold shadow-md hover:bg-[#375534] hover:shadow-[0_0_15px_rgba(227,238,212,0.6)] transition-all">
                    Simpan Pengaturan
                </button>
            </div>
        </div>
    </div>
    @endauth

    <!-- GRID UTAMA: MAPS HERO + SIDE CARDS (MENUMPUK RAPI DI MOBILE, SIDE-BY-SIDE DI DESKTOP) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
        
        <!-- KOLOM KIRI (PETA UTAMA LEBAR / HERO MAP CARD - 8 KOLOM) -->
        <div class="lg:col-span-8 bg-white border border-[#AEC3B0]/40 rounded-3xl p-4 shadow-sm flex flex-col justify-between relative overflow-hidden">
            
            <!-- Header Mini di Atas Peta -->
            <div class="flex items-center justify-between gap-2 mb-3">
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-[#E3EED4] text-[#0F2A1D] border border-[#AEC3B0]/40">
                        @if($publishedModel)
                            Model Aktif: {{ $publishedModel->version }} ({{ $publishedModel->algorithm }})
                        @else
                            Model Aktif: Random Forest v1.2
                        @endif
                    </span>
                    <span class="text-xs text-[#6B9071] hidden sm:inline">• Live Koordinat Sambas</span>
                </div>
                <div class="text-xs font-semibold text-[#0F2A1D] bg-[#F8FAF9] px-3 py-1 rounded-xl border border-[#AEC3B0]/30">
                    MapLibre OSM
                </div>
            </div>

            <!-- Kontainer Peta Responsif & Lapang -->
            <div class="rounded-2xl overflow-hidden border border-[#AEC3B0]/30 relative shadow-inner">
                <div id="public-map" class="w-full h-[380px] md:h-[520px]"></div>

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
                        <span class="w-3 h-3 rounded-md bg-[#E3EED4] border border-[#6B9071]"></span> Zona Kerawanan
                    </span>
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
                        <p class="text-xs text-[#0F2A1D] font-bold">
                            Cuaca Hari Ini: <span class="text-[#375534] font-extrabold">{{ $selectedVillage->weather_summary ?? 'Cerah Berawan' }}</span>
                        </p>
                        <p class="text-[11px] text-[#6B9071]">
                            Pasang Surut: {{ $selectedVillage->is_coastal ? ($selectedVillage->tide_summary ?? 'Pasang Aman') : 'Wilayah Pedalaman (Tidak Terdampak Pasut Laut Langsung)' }}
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
                </div>
            @endif
        </aside>
    </div>
</div>
@endsection

@push('scripts')
<script>
// State Avatar Foto Profil (PP) & Pilihan Warna Bebas
let currentAvatarPhoto = localStorage.getItem('jagesambas_user_pp') || '';
let currentAvatarColor = localStorage.getItem('jagesambas_avatar_color') || '#0F2A1D';
let tempAvatarPhoto = currentAvatarPhoto;
let tempAvatarColor = currentAvatarColor;

function applyAvatarToElement(imgId, initialId, badgeId, photo, color) {
    const imgEl = document.getElementById(imgId);
    const initialEl = document.getElementById(initialId);
    const badgeEl = document.getElementById(badgeId);
    if (!badgeEl) return;

    if (color) {
        badgeEl.style.backgroundColor = color;
    }
    if (photo && photo.trim() !== '') {
        if (imgEl) {
            imgEl.src = photo;
            imgEl.classList.remove('hidden');
        }
        if (initialEl) initialEl.classList.add('hidden');
    } else {
        if (imgEl) {
            imgEl.src = '';
            imgEl.classList.add('hidden');
        }
        if (initialEl) initialEl.classList.remove('hidden');
    }
}

function refreshAllAvatars() {
    applyAvatarToElement('header-avatar-img', 'header-avatar-initial', 'header-avatar-badge', currentAvatarPhoto, currentAvatarColor);
    applyAvatarToElement('menu-avatar-img', 'menu-avatar-initial', 'menu-avatar-badge', currentAvatarPhoto, currentAvatarColor);
    applyAvatarToElement('modal-preview-img', 'modal-preview-initial', 'modal-preview-avatar', tempAvatarPhoto, tempAvatarColor);
}

function openProfileModal() {
    // Tutup dropdown menu saat buka modal
    const menu = document.getElementById('profile-menu');
    const chevron = document.getElementById('profile-chevron');
    if (menu) menu.classList.add('hidden');
    if (chevron) chevron.style.transform = 'rotate(0deg)';

    tempAvatarPhoto = currentAvatarPhoto;
    tempAvatarColor = currentAvatarColor;
    applyAvatarToElement('modal-preview-img', 'modal-preview-initial', 'modal-preview-avatar', tempAvatarPhoto, tempAvatarColor);

    const modal = document.getElementById('profile-modal');
    if (modal) {
        modal.style.display = 'flex';
    }
}

function closeProfileModal() {
    const modal = document.getElementById('profile-modal');
    if (modal) {
        modal.style.display = 'none';
    }
}

function handlePpFileSelect(e) {
    const file = e.target.files[0];
    if (!file) return;

    if (!file.type.startsWith('image/')) {
        alert('Harap pilih file gambar (JPG, PNG, atau WEBP).');
        return;
    }

    const reader = new FileReader();
    reader.onload = function(event) {
        tempAvatarPhoto = event.target.result;
        applyAvatarToElement('modal-preview-img', 'modal-preview-initial', 'modal-preview-avatar', tempAvatarPhoto, tempAvatarColor);
    };
    reader.readAsDataURL(file);
}

function removePpPhoto() {
    tempAvatarPhoto = '';
    applyAvatarToElement('modal-preview-img', 'modal-preview-initial', 'modal-preview-avatar', '', tempAvatarColor);
}

function setAvatarBgColor(color) {
    tempAvatarColor = color;
    applyAvatarToElement('modal-preview-img', 'modal-preview-initial', 'modal-preview-avatar', tempAvatarPhoto, tempAvatarColor);
}

function saveProfileSettings() {
    currentAvatarPhoto = tempAvatarPhoto;
    currentAvatarColor = tempAvatarColor;
    localStorage.setItem('jagesambas_user_pp', currentAvatarPhoto);
    localStorage.setItem('jagesambas_avatar_color', currentAvatarColor);
    refreshAllAvatars();
    closeProfileModal();
    alert('Pengaturan profil dan foto PP berhasil disimpan!');
}

// Fungsi Toggle Dropdown Profil di Pojok Kanan Atas
function toggleProfileDropdown(e) {
    e.stopPropagation();
    const menu = document.getElementById('profile-menu');
    const chevron = document.getElementById('profile-chevron');
    if (!menu) return;

    if (menu.classList.contains('hidden')) {
        menu.classList.remove('hidden');
        if (chevron) chevron.style.transform = 'rotate(180deg)';
    } else {
        menu.classList.add('hidden');
        if (chevron) chevron.style.transform = 'rotate(0deg)';
    }
}

// Tutup dropdown jika klik di luar
document.addEventListener('click', (e) => {
    const container = document.getElementById('profile-container');
    const menu = document.getElementById('profile-menu');
    const chevron = document.getElementById('profile-chevron');
    if (container && !container.contains(e.target) && menu && !menu.classList.contains('hidden')) {
        menu.classList.add('hidden');
        if (chevron) chevron.style.transform = 'rotate(0deg)';
    }
});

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
                }
            },
            layers: [{ id: 'osm', type: 'raster', source: 'osm' }]
        },
        center: center,
        zoom: 11
    });

    // Simpan referensi peta global untuk navigasi GPS
    window.jageMap = map;

    map.addControl(new maplibregl.NavigationControl(), 'top-right');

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

        data.evacuation_posts.forEach(p => {
            new maplibregl.Marker({ color: '#0284C7' })
                .setLngLat([p.longitude, p.latitude])
                .setPopup(new maplibregl.Popup({ offset: 25 }).setHTML(
                    `<div style="font-size:12px;">
                        <strong style="color:#0F2A1D;font-size:13px;">Posko: ${p.name}</strong><br>
                        <span style="color:#0284C7;font-weight:700;">Kapasitas: ${p.occupancy}/${p.capacity} Jiwa</span><br>
                        <small style="color:#6B9071;">Status: ${p.status}</small>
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
