@extends('layouts.app')

@section('title', 'Peta & Pantauan Desa — Operator Desa')

@push('head')
<link href="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.css" rel="stylesheet" />
<script src="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
    .maplibregl-popup-content {
        border-radius: 14px !important;
        padding: 10px 14px !important;
        font-family: 'Plus Jakarta Sans', sans-serif !important;
    }
</style>
@endpush

@section('content')
<div class="flex flex-col gap-6 w-full max-w-full">

    <!-- TOP HEADER BAR OPERATOR DESA (PALET DR. WHITE, COLD BLUE, LAGUNA & DARK KNIGHT) -->
    <header class="bg-white border border-[#E2E8F0] rounded-3xl p-3 md:py-3 md:px-5 shadow-xs flex items-center justify-between gap-3">
        <!-- Sisi Kiri: Judul & Subjudul -->
        <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-2xl bg-[#7DE2DF]/20 text-[#35ACBE] flex items-center justify-center font-black shadow-inner shrink-0 border border-[#7DE2DF]/40">
                <svg class="w-5 h-5 text-[#35ACBE]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                </svg>
            </div>
            <div>
                <h1 class="text-sm md:text-base font-extrabold text-[#1A1D2E] tracking-tight leading-tight">Peta &amp; Pantauan Desa {{ $village->name }}</h1>
                <p class="text-[11px] text-slate-500 font-medium leading-none mt-0.5">Kec. {{ $village->district?->name ?? 'Sambas' }} · Pantauan spasial, tren harian, dan verifikasi lapangan</p>
            </div>
        </div>

        <!-- Sisi Kanan: Badge Identitas Operator Desa & Profil Dropdown -->
        @include('components.profile-badge')
    </header>

    <!-- BARIS 1 (ATAS): 4 KARTU KPI RINGKAS BERLATAR PUTIH DENGAN AKSEN MODERN -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 w-full">
        <!-- 1. Menunggu Verifikasi -->
        <div class="bg-white border-l-4 border-l-amber-500 border border-[#E2E8F0] rounded-2xl p-4 shadow-xs hover:shadow-sm transition-shadow">
            <div class="flex items-center justify-between">
                <p class="text-xs font-bold text-slate-500">Menunggu Verifikasi</p>
                <span class="w-2.5 h-2.5 rounded-full bg-amber-500 animate-pulse"></span>
            </div>
            <p class="text-2xl font-black text-amber-600 mt-1">{{ $counts['menunggu'] }}</p>
            <p class="text-[11px] text-slate-400 mt-0.5">Laporan perlu ditinjau segera</p>
        </div>

        <!-- 2. Sedang Ditinjau -->
        <div class="bg-white border-l-4 border-l-[#7DE2DF] border border-[#E2E8F0] rounded-2xl p-4 shadow-xs hover:shadow-sm transition-shadow">
            <div class="flex items-center justify-between">
                <p class="text-xs font-bold text-slate-500">Sedang Ditinjau</p>
                <span class="w-2 h-2 rounded-full bg-[#7DE2DF]"></span>
            </div>
            <p class="text-2xl font-black text-[#35ACBE] mt-1">{{ $counts['ditinjau'] }}</p>
            <p class="text-[11px] text-slate-400 mt-0.5">Dalam proses cek lapangan</p>
        </div>

        <!-- 3. Terverifikasi Publik -->
        <div class="bg-white border-l-4 border-l-[#35ACBE] border border-[#E2E8F0] rounded-2xl p-4 shadow-xs hover:shadow-sm transition-shadow">
            <div class="flex items-center justify-between">
                <p class="text-xs font-bold text-slate-500">Terverifikasi Publik</p>
                <span class="w-2 h-2 rounded-full bg-[#35ACBE]"></span>
            </div>
            <p class="text-2xl font-black text-[#35ACBE] mt-1">{{ $counts['terverifikasi'] }}</p>
            <p class="text-[11px] text-slate-400 mt-0.5">Tayang aktif di peta publik</p>
        </div>

        <!-- 4. Posko Evakuasi Aktif -->
        <div class="bg-white border-l-4 border-l-[#1A1D2E] border border-[#E2E8F0] rounded-2xl p-4 shadow-xs hover:shadow-sm transition-shadow">
            <div class="flex items-center justify-between">
                <p class="text-xs font-bold text-slate-500">Posko Evakuasi Aktif</p>
                <span class="w-2 h-2 rounded-full bg-[#1A1D2E]"></span>
            </div>
            <p class="text-2xl font-black text-[#1A1D2E] mt-1">{{ $counts['posko_aktif'] }}</p>
            <p class="text-[11px] text-slate-400 mt-0.5">Titik aman penampungan warga</p>
        </div>
    </div>

    <!-- BARIS 2: PETA PANTAUAN DESA FULL-WIDTH (h-[360px]) -->
    <div class="bg-white border border-[#E2E8F0] rounded-3xl p-5 shadow-xs space-y-3.5 w-full">
        <!-- Header Kartu Peta -->
        <div class="flex flex-wrap items-center justify-between gap-3 pb-2 border-b border-[#E2E8F0]">
            <div class="flex items-center gap-2.5">
                <span class="relative flex h-3 w-3">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[#35ACBE] opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-3 w-3 bg-[#35ACBE]"></span>
                </span>
                <div>
                    <h2 class="text-sm font-black text-[#1A1D2E] uppercase tracking-wider">Peta Spasial Pantauan Desa {{ $village->name }}</h2>
                    <p class="text-xs text-slate-500">Visualisasi sebaran titik laporan banjir warga dan pusat komando wilayah desa</p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button"
                        id="btn-desa-villages"
                        onclick="toggleDesaVillages()"
                        class="px-3 py-1 rounded-xl bg-[#1A1D2E] hover:bg-[#35ACBE] text-white text-xs font-bold transition-colors cursor-pointer">
                    Titik Desa (193)
                </button>
                <span class="px-3 py-1 rounded-xl bg-[#7DE2DF]/15 text-[#1A1D2E] text-xs font-extrabold flex items-center gap-1.5 shadow-2xs border border-[#7DE2DF]/40">
                    <span>📍 GPS: {{ number_format((float)$village->latitude, 4) }}, {{ number_format((float)$village->longitude, 4) }}</span>
                </span>
                <a href="{{ route('public.map') }}" target="_blank" class="px-3 py-1 rounded-xl bg-[#35ACBE]/10 hover:bg-[#35ACBE]/20 text-[#35ACBE] text-xs font-bold transition-colors flex items-center gap-1">
                    <span>Lihat di Peta Publik</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                    </svg>
                </a>
            </div>
        </div>

        <!-- Kontainer Peta Tinggi 360px -->
        <div class="relative w-full h-[360px] rounded-2xl overflow-hidden border border-[#E2E8F0] shadow-inner bg-[#F9FAFB]">
            <div id="desa-map" class="w-full h-full"></div>
            <!-- Badge Fokus Wilayah -->
            <div class="absolute bottom-3 left-3 z-10 px-3 py-1.5 rounded-xl bg-white/95 backdrop-blur-xs border border-[#E2E8F0] shadow-md flex items-center gap-2 text-xs font-bold text-[#1A1D2E]">
                <span class="w-2.5 h-2.5 rounded-full bg-[#35ACBE]"></span>
                <span>Fokus Terkunci: Desa {{ $village->name }} (Kec. {{ $village->district?->name ?? 'Sambas' }})</span>
            </div>
        </div>
    </div>

    <!-- BARIS 3: GRAFIK & CHART DI BAWAH PETA (grid-cols-1 lg:grid-cols-2 gap-6 w-full) -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 w-full items-stretch">
        
        <!-- KARTU KIRI: TREN JUMLAH LAPORAN (7 HARI) -->
        <div class="bg-white border border-[#E2E8F0] rounded-3xl p-5 md:p-6 shadow-xs flex flex-col justify-between space-y-4">
            <div class="flex items-center justify-between gap-2 pb-3 border-b border-[#E2E8F0]">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-xl bg-[#35ACBE]/10 text-[#35ACBE] flex items-center justify-center font-bold shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z"/>
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-xs md:text-sm font-black text-[#1A1D2E] uppercase tracking-wider">Tren Jumlah Laporan (7 Hari)</h2>
                        <p class="text-[11px] text-slate-500">Frekuensi pengiriman laporan banjir warga dalam sepekan terakhir</p>
                    </div>
                </div>
                <span class="px-2.5 py-1 rounded-full bg-[#7DE2DF]/20 text-[#35ACBE] text-[10px] font-extrabold uppercase shrink-0 border border-[#7DE2DF]/30">
                    Laguna #35ACBE
                </span>
            </div>

            <!-- Kontainer Canvas Tinggi 260px -->
            <div class="relative w-full h-[260px]">
                <canvas id="trendChart"></canvas>
            </div>

            <div class="flex items-center justify-between text-[11px] text-slate-400 pt-2 border-t border-[#E2E8F0]">
                <span>Pembaruan otomatis data warga Desa {{ $village->name }}</span>
                <span class="font-bold text-[#35ACBE] flex items-center gap-1">
                    <span class="w-2 h-2 rounded-full bg-[#35ACBE] animate-pulse"></span>
                    Live Sync
                </span>
            </div>
        </div>

        <!-- KARTU KANAN: DISTRIBUSI KETINGGIAN GENANGAN -->
        <div class="bg-white border border-[#E2E8F0] rounded-3xl p-5 md:p-6 shadow-xs flex flex-col justify-between space-y-4">
            <div class="flex items-center justify-between gap-2 pb-3 border-b border-[#E2E8F0]">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-xl bg-[#1A1D2E]/10 text-[#1A1D2E] flex items-center justify-center font-bold shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-xs md:text-sm font-black text-[#1A1D2E] uppercase tracking-wider">Distribusi Ketinggian Genangan</h2>
                        <p class="text-[11px] text-slate-500">Sebaran tingkat kedalaman air banjir berdasarkan laporan masuk</p>
                    </div>
                </div>
                <span class="px-2.5 py-1 rounded-full bg-[#1A1D2E]/10 text-[#1A1D2E] text-[10px] font-extrabold uppercase shrink-0">
                    Dark Knight #1A1D2E
                </span>
            </div>

            <!-- Kontainer Canvas Tinggi 260px -->
            <div class="relative w-full h-[260px]">
                <canvas id="waterChart"></canvas>
            </div>

            <div class="flex items-center justify-between text-[11px] text-slate-400 pt-2 border-t border-[#E2E8F0]">
                <span>Tingkat genangan dikelompokkan mendatar tanpa tumpang-tindih</span>
                <span class="font-bold text-[#1A1D2E]">Kategori Kedalaman</span>
            </div>
        </div>

    </div>

    <!-- BARIS 4: LAPORAN WARGA TERBARU DI PALING BAWAH (w-full) -->
    <div class="bg-white border border-[#E2E8F0] rounded-3xl p-5 md:p-6 shadow-xs space-y-4 w-full">
        <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-[#E2E8F0]">
            <div>
                <h2 class="text-sm md:text-base font-black text-[#1A1D2E]">Laporan Warga Terbaru — Desa {{ $village->name }}</h2>
                <p class="text-xs text-slate-500">Daftar laporan warga yang baru dikirimkan dan menunggu penanganan operator desa</p>
            </div>
            <a href="{{ route('desa.verifikasi') }}" 
               class="px-4 py-2 rounded-xl bg-[#35ACBE] hover:bg-[#1A1D2E] text-white text-xs font-black transition-all shadow-sm flex items-center gap-2 cursor-pointer">
                <span>Buka Seluruh Antrean Verifikasi</span>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                </svg>
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="text-slate-400 font-bold border-b border-[#E2E8F0] pb-2">
                        <th class="py-2.5 pr-4">Kode Laporan</th>
                        <th class="py-2.5 pr-4">Waktu Lapor</th>
                        <th class="py-2.5 pr-4">Pelapor</th>
                        <th class="py-2.5 pr-4">Ketinggian Air</th>
                        <th class="py-2.5 pr-4">Deskripsi Singkat</th>
                        <th class="py-2.5 pr-4">Status</th>
                        <th class="py-2.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E2E8F0]">
                    @forelse($recentReports as $report)
                        <tr class="hover:bg-[#F9FAFB] transition-colors">
                            <td class="py-3.5 pr-4 font-mono font-black text-[#1A1D2E]">
                                {{ $report->report_code }}
                            </td>
                            <td class="py-3.5 pr-4 text-slate-500 whitespace-nowrap">
                                {{ $report->created_at->diffForHumans() }}
                            </td>
                            <td class="py-3.5 pr-4 font-bold text-slate-700 whitespace-nowrap">
                                {{ $report->reporter?->name ?? 'Warga' }}
                            </td>
                            <td class="py-3.5 pr-4 font-semibold text-slate-800 whitespace-nowrap">
                                {{ $report->waterLevelLabel() }}
                            </td>
                            <td class="py-3.5 pr-4 text-slate-600 max-w-xs truncate">
                                {{ $report->description }}
                            </td>
                            <td class="py-3.5 pr-4 whitespace-nowrap">
                                @if($report->status === 'terverifikasi')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-emerald-100 text-emerald-800 border border-emerald-300">
                                        Terverifikasi
                                    </span>
                                @elseif($report->status === 'sedang_ditinjau')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-sky-100 text-sky-800 border border-sky-300">
                                        Ditinjau
                                    </span>
                                @elseif($report->status === 'ditolak')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-red-100 text-red-800 border border-red-300">
                                        Ditolak
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-amber-100 text-amber-800 border border-amber-300">
                                        Menunggu
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 text-right whitespace-nowrap">
                                <a href="{{ route('desa.verifikasi', ['report_id' => $report->id]) }}" 
                                   class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-[#35ACBE] hover:bg-[#1A1D2E] text-white text-xs font-bold transition-all shadow-xs cursor-pointer">
                                    <span>Proses Verifikasi</span>
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                    </svg>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-slate-400 text-xs">
                                Belum ada laporan masuk dari warga untuk Desa {{ $village->name }}.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // 1. Inisialisasi Peta Spasial Desa MapLibre
        const villageLat = {{ (float)$village->latitude }};
        const villageLng = {{ (float)$village->longitude }};

        const map = new maplibregl.Map({
            container: 'desa-map',
            style: {
                version: 8,
                sources: {
                    'osm-tiles': {
                        type: 'raster',
                        tiles: ['https://tile.openstreetmap.org/{z}/{x}/{y}.png'],
                        tileSize: 256,
                        maxzoom: 19,
                        attribution: '&copy; OpenStreetMap'
                    }
                },
                layers: [{
                    id: 'osm-tiles-layer',
                    type: 'raster',
                    source: 'osm-tiles',
                    minzoom: 0,
                    maxzoom: 19
                }]
            },
            center: [villageLng, villageLat],
            zoom: 13,
            maxZoom: 19
        });

        map.addControl(new maplibregl.NavigationControl(), 'top-right');

        // Marker Pusat Desa
        const el = document.createElement('div');
        el.className = 'w-6 h-6 rounded-full bg-[#35ACBE] border-2 border-white shadow-lg flex items-center justify-center text-white text-[10px] font-bold';
        el.innerHTML = '📍';

        new maplibregl.Marker({ element: el })
            .setLngLat([villageLng, villageLat])
            .setPopup(new maplibregl.Popup({ offset: 12 }).setHTML(`
                <p class="font-extrabold text-xs text-[#1A1D2E]">Desa {{ $village->name }}</p>
                <p class="text-[10px] text-slate-500">Pusat Wilayah Penugasan Operator</p>
            `))
            .addTo(map);

        @foreach($recentReports as $rep)
            @if($rep->latitude && $rep->longitude)
                const marker{{ $rep->id }} = document.createElement('div');
                marker{{ $rep->id }}.className = 'w-5 h-5 rounded-full {{ $rep->status === "terverifikasi" ? "bg-emerald-600" : ($rep->status === "sedang_ditinjau" ? "bg-sky-600" : "bg-amber-500") }} border-2 border-white shadow-md flex items-center justify-center text-white text-[9px] font-black';
                marker{{ $rep->id }}.innerHTML = '!';

                new maplibregl.Marker({ element: marker{{ $rep->id }} })
                    .setLngLat([{{ (float)$rep->longitude }}, {{ (float)$rep->latitude }}])
                    .setPopup(new maplibregl.Popup({ offset: 10 }).setHTML(`
                        <p class="font-extrabold text-xs text-[#1A1D2E]">{{ $rep->report_code }}</p>
                        <p class="text-[10px] text-slate-600">{{ $rep->waterLevelLabel() }}</p>
                        <p class="text-[9px] text-slate-400 mt-1">{{ Str::limit($rep->description, 50) }}</p>
                    `))
                    .addTo(map);
            @endif
        @endforeach

        let desaVillagesVisible = true;
        const desaVillageHoverPopup = new maplibregl.Popup({ closeButton: false, closeOnClick: false, offset: 10 });
        const escDesaPopup = (s) => String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');

        window.toggleDesaVillages = function () {
            if (!map.getLayer('desa-village-points-circle')) return;
            desaVillagesVisible = !desaVillagesVisible;
            map.setLayoutProperty('desa-village-points-circle', 'visibility', desaVillagesVisible ? 'visible' : 'none');
            const btn = document.getElementById('btn-desa-villages');
            if (btn) {
                btn.classList.toggle('bg-[#1A1D2E]', desaVillagesVisible);
                btn.classList.toggle('text-white', desaVillagesVisible);
                btn.classList.toggle('bg-slate-100', !desaVillagesVisible);
                btn.classList.toggle('text-[#1A1D2E]', !desaVillagesVisible);
            }
        };

        // Pastikan map.resize() dipanggil & muat titik 193 desa se-Sambas
        map.on('load', async function () {
            map.resize();
            try {
                const res = await fetch("{{ route('public.map-data') }}");
                const data = await res.json();
                const features = (data.villages || [])
                    .filter(v => v.longitude !== null && v.latitude !== null)
                    .map(v => ({
                        type: 'Feature',
                        geometry: { type: 'Point', coordinates: [Number(v.longitude), Number(v.latitude)] },
                        properties: {
                            id: v.id,
                            name: v.name,
                            district: v.district || '-',
                            ml: String(v.susceptibility_level || 'belum').toLowerCase(),
                            score: v.susceptibility_score !== null && v.susceptibility_score !== undefined ? Number(v.susceptibility_score).toFixed(3) : '-',
                            hist_count: Number(v.bpbd_flood_years_count || 0)
                        }
                    }));

                if (features.length && !map.getSource('desa-village-points')) {
                    map.addSource('desa-village-points', {
                        type: 'geojson',
                        data: { type: 'FeatureCollection', features }
                    });
                    map.addLayer({
                        id: 'desa-village-points-circle',
                        type: 'circle',
                        source: 'desa-village-points',
                        paint: {
                            'circle-radius': ['interpolate', ['linear'], ['zoom'], 9, 4, 12, 6, 15, 7.5],
                            'circle-color': [
                                'match',
                                ['get', 'ml'],
                                'tinggi', '#DC2626',
                                'sedang', '#D97706',
                                'rendah', '#059669',
                                '#1A1D2E'
                            ],
                            'circle-stroke-color': '#FFFFFF',
                            'circle-stroke-width': 1.5,
                            'circle-opacity': 0.90
                        }
                    });

                    map.on('mouseenter', 'desa-village-points-circle', (e) => {
                        map.getCanvas().style.cursor = 'pointer';
                        const f = e.features && e.features[0];
                        if (!f) return;
                        const p = f.properties;
                        desaVillageHoverPopup
                            .setLngLat(f.geometry.coordinates)
                            .setHTML(`<div style="font-size:11px;font-weight:700;color:#1A1D2E;">Desa ${escDesaPopup(p.name)}<br><span style="font-weight:500;color:#64748B;">Kec. ${escDesaPopup(p.district)} · ML ${escDesaPopup(String(p.ml).toUpperCase())}</span></div>`)
                            .addTo(map);
                    });
                    map.on('mouseleave', 'desa-village-points-circle', () => {
                        map.getCanvas().style.cursor = '';
                        desaVillageHoverPopup.remove();
                    });
                    map.on('click', 'desa-village-points-circle', (e) => {
                        const f = e.features && e.features[0];
                        if (!f) return;
                        const p = f.properties;
                        new maplibregl.Popup({ offset: 12 })
                            .setLngLat(f.geometry.coordinates)
                            .setHTML(`
                                <div style="font-size:11.5px;line-height:1.45;color:#1A1D2E;">
                                    <strong style="font-size:13px;">Desa ${escDesaPopup(p.name)}</strong><br>
                                    <span style="color:#64748B;">Kec. ${escDesaPopup(p.district)}, Sambas</span>
                                    <hr style="margin:5px 0;border-color:#E2E8F0;">
                                    <div><strong>Kerawanan ML:</strong> ${escDesaPopup(String(p.ml).toUpperCase())} (${escDesaPopup(p.score)})</div>
                                    <div><strong>Riwayat BPBD:</strong> ${Number(p.hist_count) > 0 ? p.hist_count + ' thn banjir' : '0 thn tercatat'}</div>
                                    <a href="/?village_id=${p.id}" target="_blank" style="display:inline-block;margin-top:5px;padding:3px 8px;border-radius:8px;background:#35ACBE;color:#fff;font-weight:700;font-size:10.5px;text-decoration:none;">Buka di Peta Publik ↗</a>
                                </div>
                            `)
                            .addTo(map);
                    });
                }
            } catch (err) {
                console.warn('Gagal memuat titik desa Sambas:', err);
            }
        });

        setTimeout(function () {
            map.resize();
        }, 300);

        window.addEventListener('resize', function () {
            map.resize();
        });

        // 2. Grafik Chart.js 1: Tren Harian (Laguna #35ACBE & Dark Knight #1A1D2E)
        const ctxTrend = document.getElementById('trendChart').getContext('2d');
        new Chart(ctxTrend, {
            type: 'line',
            data: {
                labels: {!! json_encode($trendLabels) !!},
                datasets: [{
                    label: 'Jumlah Laporan',
                    data: {!! json_encode($trendCounts) !!},
                    borderColor: '#35ACBE',
                    backgroundColor: 'rgba(53, 172, 190, 0.15)',
                    borderWidth: 2.5,
                    fill: true,
                    tension: 0.35,
                    pointBackgroundColor: '#1A1D2E',
                    pointBorderColor: '#FFFFFF',
                    pointBorderWidth: 2,
                    pointRadius: 4.5,
                    pointHoverRadius: 6,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#1A1D2E',
                        titleColor: '#FFFFFF',
                        bodyColor: '#F9FAFB',
                        padding: 10,
                        cornerRadius: 10
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { stepSize: 1, font: { size: 11, family: "'Plus Jakarta Sans', sans-serif" } },
                        grid: { color: '#E2E8F0' }
                    },
                    x: {
                        ticks: { maxRotation: 0, minRotation: 0, font: { size: 11, family: "'Plus Jakarta Sans', sans-serif" } },
                        grid: { display: false }
                    }
                }
            }
        });

        // 3. Grafik Chart.js 2: Distribusi Ketinggian Air (Laguna #35ACBE & Dark Knight #1A1D2E)
        const ctxWater = document.getElementById('waterChart').getContext('2d');
        new Chart(ctxWater, {
            type: 'bar',
            data: {
                labels: {!! json_encode($waterLabels) !!},
                datasets: [{
                    label: 'Laporan',
                    data: {!! json_encode($waterCounts) !!},
                    backgroundColor: [
                        '#35ACBE',
                        '#1A1D2E',
                        '#7DE2DF',
                        '#35ACBE',
                        '#1A1D2E'
                    ],
                    hoverBackgroundColor: [
                        '#1A1D2E',
                        '#35ACBE',
                        '#35ACBE',
                        '#1A1D2E',
                        '#7DE2DF'
                    ],
                    borderRadius: 8,
                    maxBarThickness: 48
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#1A1D2E',
                        titleColor: '#FFFFFF',
                        bodyColor: '#F9FAFB',
                        padding: 10,
                        cornerRadius: 10
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { stepSize: 1, font: { size: 11, family: "'Plus Jakarta Sans', sans-serif" } },
                        grid: { color: '#E2E8F0' }
                    },
                    x: {
                        ticks: {
                            maxRotation: 0,
                            minRotation: 0,
                            autoSkip: false,
                            font: { size: 10, weight: 'bold', family: "'Plus Jakarta Sans', sans-serif" },
                            color: '#1A1D2E'
                        },
                        grid: { display: false }
                    }
                }
            }
        });
    });
</script>
@endpush
@endsection