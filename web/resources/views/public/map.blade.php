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

    <!-- TOP HEADER BAR: FILTER WILAYAH & STATUS KABUPATEN (STYLE GAMBAR 2) -->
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

        <!-- Filter Dropdown & Aksi Cepat -->
        <form method="GET" action="{{ route('public.map') }}" class="flex flex-wrap items-center gap-2.5">
            <div class="relative">
                <select name="district_id" onchange="this.form.submit()" 
                        class="pl-3.5 pr-8 py-2 rounded-2xl border border-[#AEC3B0]/60 text-xs md:text-sm font-semibold bg-[#F8FAF9] text-[#0F2A1D] hover:border-[#6B9071] focus:ring-2 focus:ring-[#6B9071]/30 transition-all cursor-pointer">
                    <option value="">Semua Kecamatan</option>
                    @foreach($districts as $district)
                        <option value="{{ $district->id }}" @selected(request('district_id') == $district->id)>
                            Kec. {{ $district->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="relative">
                <select name="village_id" onchange="this.form.submit()" 
                        class="pl-3.5 pr-8 py-2 rounded-2xl border border-[#AEC3B0]/60 text-xs md:text-sm font-semibold bg-[#F8FAF9] text-[#0F2A1D] hover:border-[#6B9071] focus:ring-2 focus:ring-[#6B9071]/30 transition-all cursor-pointer">
                    @foreach($villages as $village)
                        <option value="{{ $village->id }}" @selected($selectedVillage && $selectedVillage->id === $village->id)>
                            Desa {{ $village->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Tombol Lapor Banjir CTA Utama (#0F2A1D) -->
            <a href="{{ auth()->check() && auth()->user()->isWarga() ? route('warga.lapor') : route('login') }}"
               class="px-4 py-2 rounded-2xl bg-[#0F2A1D] text-[#E3EED4] text-xs md:text-sm font-bold shadow-md hover:bg-[#375534] transition-all flex items-center gap-1.5 shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Lapor Banjir</span>
            </a>
        </form>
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
