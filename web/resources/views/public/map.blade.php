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
</style>
@endpush

@section('content')
<div class="space-y-4">

    <!-- TOP HEADER BAR: FILTER WILAYAH & PROFIL DI SUDUT KANAN ATAS (SESUAI INSTRUKSI KAK DEA) -->
    <header class="bg-white border border-[#AEC3B0]/40 rounded-3xl p-4 shadow-sm flex flex-wrap items-center justify-between gap-3">
        <!-- Judul & Konteks Wilayah -->
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-2xl bg-[#E3EED4] text-[#0F2A1D] flex items-center justify-center font-extrabold shadow-inner">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
            </div>
            <div>
                <h1 class="text-lg md:text-xl font-extrabold text-[#0F2A1D] tracking-tight">Kewaspadaan Geospasial Sambas</h1>
                <p class="text-xs text-[#6B9071] font-medium">Kabupaten Sambas · Kalbar · Peta Multi-Layer Terpadu</p>
            </div>
        </div>

        <!-- Filter Dropdown, Tombol Lapor & Profil Sudut Kanan Atas -->
        <div class="flex flex-wrap items-center gap-2.5">
            <!-- Filter Dropdown Form -->
            <form method="GET" action="{{ route('public.map') }}" class="flex items-center gap-2">
                <select name="district_id" onchange="this.form.submit()" 
                        class="pl-3.5 pr-8 py-2 rounded-2xl border border-[#AEC3B0]/60 text-xs md:text-sm font-semibold bg-[#F8FAF9] text-[#0F2A1D] hover:border-[#6B9071] focus:ring-2 focus:ring-[#6B9071]/30 transition-all cursor-pointer">
                    <option value="">Semua Kecamatan</option>
                    @foreach($districts as $district)
                        <option value="{{ $district->id }}" @selected(request('district_id') == $district->id)>
                            Kec. {{ $district->name }}
                        </option>
                    @endforeach
                </select>

                <select name="village_id" onchange="this.form.submit()" 
                        class="pl-3.5 pr-8 py-2 rounded-2xl border border-[#AEC3B0]/60 text-xs md:text-sm font-semibold bg-[#F8FAF9] text-[#0F2A1D] hover:border-[#6B9071] focus:ring-2 focus:ring-[#6B9071]/30 transition-all cursor-pointer">
                    @foreach($villages as $village)
                        <option value="{{ $village->id }}" @selected($selectedVillage && $selectedVillage->id === $village->id)>
                            Desa {{ $village->name }}
                        </option>
                    @endforeach
                </select>
            </form>

            <!-- Tombol Lapor Banjir CTA Utama (#0F2A1D) dengan Glow Hover -->
            <a href="{{ auth()->check() && auth()->user()->isWarga() ? route('warga.lapor') : route('login') }}"
               class="px-4 py-2 rounded-2xl bg-[#0F2A1D] text-[#E3EED4] text-xs md:text-sm font-bold shadow-md hover:bg-[#375534] hover:shadow-[0_0_18px_rgba(227,238,212,0.6)] transition-all duration-300 transform hover:scale-[1.02] flex items-center gap-1.5 shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Lapor Banjir</span>
            </a>

            <!-- PROFIL PENGGUNA DI SUDUT KANAN ATAS LENGKAP DENGAN PENGATURAN & LOGOUT -->
            @auth
                <div class="relative inline-block text-left" id="profile-container">
                    <button type="button" 
                            onclick="toggleProfileDropdown(event)" 
                            class="flex items-center gap-2 pl-1.5 pr-3 py-1.5 rounded-2xl bg-[#F8FAF9] hover:bg-[#E3EED4]/60 border border-[#AEC3B0]/60 transition-all duration-300 hover:scale-[1.02] hover:shadow-[0_0_15px_rgba(174,195,176,0.35)] cursor-pointer outline-none">
                        <!-- Inisial Avatar Bulat -->
                        <div class="w-8 h-8 rounded-xl bg-[#0F2A1D] text-[#E3EED4] flex items-center justify-center text-xs font-bold shadow-xs">
                            {{ strtoupper(substr(auth()->user()->name, 0, 2)) }}
                        </div>
                        <div class="text-left hidden sm:block">
                            <p class="text-xs font-extrabold text-[#0F2A1D] leading-tight">{{ auth()->user()->name }}</p>
                            <span class="text-[9px] uppercase font-bold text-[#6B9071] tracking-wider">{{ auth()->user()->role }}</span>
                        </div>
                        <svg class="w-3.5 h-3.5 text-[#6B9071] transition-transform duration-200" id="profile-chevron" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <!-- Dropdown Menu Mengambang dengan Opsi Pengaturan & Logout -->
                    <div id="profile-menu" 
                         class="hidden absolute right-0 mt-2 w-60 bg-white border border-[#AEC3B0]/60 rounded-2xl shadow-xl py-2 z-50 transition-all duration-200">
                        <!-- Info Ringkas Akun -->
                        <div class="px-4 py-2.5 border-b border-[#AEC3B0]/20 bg-[#F8FAF9] rounded-t-xl">
                            <p class="text-xs font-bold text-[#0F2A1D]">{{ auth()->user()->name }}</p>
                            <p class="text-[10px] text-[#6B9071] truncate">{{ auth()->user()->email }}</p>
                            <span class="inline-block mt-1 px-2.5 py-0.5 rounded-full bg-[#E3EED4] text-[#0F2A1D] text-[9px] font-extrabold uppercase border border-[#AEC3B0]/40">
                                Role: {{ strtoupper(auth()->user()->role) }}
                            </span>
                        </div>

                        <!-- Opsi 1: Pengaturan Profil -->
                        <div class="py-1">
                            <button type="button" 
                                    onclick="alert('Pengaturan Profil:\nNama: {{ auth()->user()->name }}\nEmail: {{ auth()->user()->email }}\nRole: {{ auth()->user()->role }}')"
                                    class="w-full text-left px-4 py-2 text-xs font-semibold text-[#0F2A1D] hover:bg-[#E3EED4]/50 flex items-center gap-2.5 transition-colors">
                                <svg class="w-4 h-4 text-[#6B9071]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                                <span>Pengaturan Profil</span>
                            </button>
                        </div>

                        <!-- Opsi 2: Keluar (Logout) -->
                        <div class="border-t border-[#AEC3B0]/20 pt-1">
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" 
                                        class="w-full text-left px-4 py-2 text-xs font-bold text-red-600 hover:bg-red-50 flex items-center gap-2.5 transition-colors">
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
                <a href="{{ route('login') }}" 
                   class="px-4 py-2 rounded-2xl bg-[#E3EED4] text-[#0F2A1D] border border-[#AEC3B0] text-xs md:text-sm font-bold shadow-xs hover:bg-[#0F2A1D] hover:text-[#E3EED4] transition-all">
                    Masuk
                </a>
            @endauth
        </div>
    </header>

    <!-- GRID UTAMA: MAPS HERO + SIDE CARDS (SESUAI GAMBAR 2) -->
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
                <div id="public-map" class="w-full h-[520px]"></div>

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

        <!-- KOLOM KANAN: PANEL KARTU INFORMASI DESA (STYLE GAMBAR 2 - 4 KOLOM) -->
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

document.addEventListener('DOMContentLoaded', async () => {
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
