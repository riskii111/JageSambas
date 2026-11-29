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
<div class="space-y-6 w-full max-w-full">

    <!-- TOP HEADER BAR OPERATOR DESA (PALET MIST, PLUM & WINE) -->
    <header class="bg-white border border-[#E4E4EC] rounded-3xl p-3 md:py-3 md:px-5 shadow-xs flex items-center justify-between gap-3">
        <!-- Sisi Kiri: Judul & Subjudul -->
        <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-2xl bg-[#E4E4EC] text-[#642444] flex items-center justify-center font-black shadow-inner shrink-0 border border-[#E4E4EC]">
                <svg class="w-5 h-5 text-[#642444]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                </svg>
            </div>
            <div>
                <h1 class="text-sm md:text-base font-extrabold text-[#0C0C14] tracking-tight leading-tight">Peta &amp; Pantauan Desa {{ $village->name }}</h1>
                <p class="text-[11px] text-slate-500 font-medium leading-none mt-0.5">Kec. {{ $village->district?->name ?? 'Sambas' }} · Pantauan spasial, tren harian, dan verifikasi lapangan</p>
            </div>
        </div>

        <!-- Sisi Kanan: Badge Identitas Operator Desa -->
        <div class="flex items-center gap-2.5 pl-2.5 pr-3.5 py-1.5 rounded-2xl bg-[#F4F4F8] border border-[#E4E4EC] shrink-0">
            <div class="w-7 h-7 rounded-xl bg-[#642444] text-white flex items-center justify-center text-xs font-black shadow-xs shrink-0">
                <span>{{ strtoupper(substr(auth()->user()->name ?? 'OP', 0, 2)) }}</span>
            </div>
            <div class="text-left hidden sm:block">
                <p class="text-xs font-black text-[#0C0C14] leading-tight">{{ auth()->user()->name }}</p>
                <span class="text-[9px] uppercase font-extrabold text-[#642444] tracking-wider">OPERATOR DESA · {{ $village->name }}</span>
            </div>
        </div>
    </header>

    <!-- BARIS 1 (ATAS): 4 KARTU KPI RINGKAS BERLATAR PUTIH DENGAN AKSEN #642444 & #44142C -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- 1. Menunggu Verifikasi -->
        <div class="bg-white border-l-4 border-l-amber-500 border border-[#E4E4EC] rounded-2xl p-4 shadow-xs hover:shadow-sm transition-shadow">
            <div class="flex items-center justify-between">
                <p class="text-xs font-bold text-slate-500">Menunggu Verifikasi</p>
                <span class="w-2.5 h-2.5 rounded-full bg-amber-500 animate-pulse"></span>
            </div>
            <p class="text-2xl font-black text-amber-600 mt-1">{{ $counts['menunggu'] }}</p>
            <p class="text-[11px] text-slate-400 mt-0.5">Laporan perlu ditinjau segera</p>
        </div>

        <!-- 2. Sedang Ditinjau -->
        <div class="bg-white border-l-4 border-l-[#44142C] border border-[#E4E4EC] rounded-2xl p-4 shadow-xs hover:shadow-sm transition-shadow">
            <div class="flex items-center justify-between">
                <p class="text-xs font-bold text-slate-500">Sedang Ditinjau</p>
                <span class="w-2 h-2 rounded-full bg-[#44142C]"></span>
            </div>
            <p class="text-2xl font-black text-[#44142C] mt-1">{{ $counts['ditinjau'] }}</p>
            <p class="text-[11px] text-slate-400 mt-0.5">Dalam proses cek lapangan</p>
        </div>

        <!-- 3. Terverifikasi Publik -->
        <div class="bg-white border-l-4 border-l-[#642444] border border-[#E4E4EC] rounded-2xl p-4 shadow-xs hover:shadow-sm transition-shadow">
            <div class="flex items-center justify-between">
                <p class="text-xs font-bold text-slate-500">Terverifikasi Publik</p>
                <span class="w-2 h-2 rounded-full bg-[#642444]"></span>
            </div>
            <p class="text-2xl font-black text-[#642444] mt-1">{{ $counts['terverifikasi'] }}</p>
            <p class="text-[11px] text-slate-400 mt-0.5">Tayang aktif di peta publik</p>
        </div>

        <!-- 4. Posko Evakuasi Aktif -->
        <div class="bg-white border-l-4 border-l-[#0C0C14] border border-[#E4E4EC] rounded-2xl p-4 shadow-xs hover:shadow-sm transition-shadow">
            <div class="flex items-center justify-between">
                <p class="text-xs font-bold text-slate-500">Posko Evakuasi Aktif</p>
                <span class="w-2 h-2 rounded-full bg-[#0C0C14]"></span>
            </div>
            <p class="text-2xl font-black text-[#0C0C14] mt-1">{{ $counts['posko_aktif'] }}</p>
            <p class="text-[11px] text-slate-400 mt-0.5">Titik aman penampungan warga</p>
        </div>
    </div>

    <!-- BARIS 2 (TENGAH - GRID 12 KOLOM): PETA PANTAUAN (5 KOLOM) + GRAFIK STATISTIK (7 KOLOM) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
        
        <!-- KOLOM KIRI (lg:col-span-5): PETA SPASIAL PANTAUAN DESA (TINGGI 320px) -->
        <div class="lg:col-span-5 bg-white border border-[#E4E4EC] rounded-3xl p-4 shadow-xs flex flex-col justify-between space-y-3">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#642444] animate-ping"></span>
                    <h2 class="text-xs font-extrabold text-[#0C0C14] uppercase tracking-wider">Peta Pantauan Desa</h2>
                </div>
                <span class="px-2.5 py-0.5 rounded-full bg-[#E4E4EC] text-[#0C0C14] text-[10px] font-bold">
                    Desa {{ $village->name }}
                </span>
            </div>

            <!-- Kontainer Peta Tinggi Presisi 320px -->
            <div class="relative w-full h-[320px] rounded-2xl overflow-hidden border border-[#E4E4EC] shadow-inner bg-[#F4F4F8]">
                <div id="desa-map" class="w-full h-full"></div>
                <div class="absolute top-2.5 left-2.5 z-10 px-2.5 py-1 rounded-xl bg-white/95 backdrop-blur-xs border border-[#E4E4EC] shadow-xs text-[11px] font-bold text-[#0C0C14]">
                    📍 GPS: {{ number_format((float)$village->latitude, 4) }}, {{ number_format((float)$village->longitude, 4) }}
                </div>
            </div>

            <div class="flex items-center justify-between text-[11px] text-slate-500 pt-1">
                <span class="flex items-center gap-1.5">
                    <span class="inline-block w-2.5 h-2.5 rounded-full bg-[#642444]"></span>
                    Fokus Terkunci Wilayah Desa
                </span>
                <a href="{{ route('public.map') }}" target="_blank" class="text-[#642444] font-bold hover:underline flex items-center gap-1">
                    Peta Publik &rarr;
                </a>
            </div>
        </div>

        <!-- KOLOM KANAN (lg:col-span-7): GRAFIK STATISTIK LAPORAN & KETINGGIAN AIR DESA -->
        <div class="lg:col-span-7 bg-white border border-[#E4E4EC] rounded-3xl p-5 shadow-xs flex flex-col justify-between space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-[#E4E4EC]">
                <div>
                    <h2 class="text-xs font-extrabold text-[#0C0C14] uppercase tracking-wider">Grafik Statistik Laporan &amp; Ketinggian Air Desa</h2>
                    <p class="text-[11px] text-slate-500">Tren laporan 7 hari terakhir dan distribusi kedalaman genangan banjir</p>
                </div>
                <div class="flex items-center gap-1.5 text-[10px] font-bold">
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-[#642444]/10 text-[#642444]">
                        <span class="w-2 h-2 rounded-full bg-[#642444]"></span> Tren Harian
                    </span>
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-[#44142C]/10 text-[#44142C]">
                        <span class="w-2 h-2 rounded-full bg-[#44142C]"></span> Ketinggian Air
                    </span>
                </div>
            </div>

            <!-- Kontainer Dual Chart -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 h-[320px] items-center">
                <!-- Chart 1: Tren Harian (Line/Bar Chart) -->
                <div class="w-full h-full flex flex-col justify-between p-2 rounded-2xl bg-[#F4F4F8]/60 border border-[#E4E4EC]">
                    <p class="text-[11px] font-bold text-[#0C0C14] mb-1">Tren Jumlah Laporan (7 Hari)</p>
                    <div class="relative w-full flex-1">
                        <canvas id="trendChart"></canvas>
                    </div>
                </div>

                <!-- Chart 2: Distribusi Ketinggian Air (Doughnut / Bar Chart) -->
                <div class="w-full h-full flex flex-col justify-between p-2 rounded-2xl bg-[#F4F4F8]/60 border border-[#E4E4EC]">
                    <p class="text-[11px] font-bold text-[#0C0C14] mb-1">Distribusi Ketinggian Genangan</p>
                    <div class="relative w-full flex-1">
                        <canvas id="waterChart"></canvas>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-between text-[11px] text-slate-400 pt-1">
                <span>Diperbarui otomatis berdasarkan data pelaporan warga Desa {{ $village->name }}</span>
                <span class="font-bold text-[#642444]">Real-time Sync</span>
            </div>
        </div>

    </div>

    <!-- BARIS 3 (BAWAH - FULL WIDTH w-full): KARTU DAFTAR LAPORAN WARGA TERBARU -->
    <div class="bg-white border border-[#E4E4EC] rounded-3xl p-5 md:p-6 shadow-xs space-y-4 w-full">
        <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-[#E4E4EC]">
            <div>
                <h2 class="text-sm md:text-base font-black text-[#0C0C14]">Laporan Warga Terbaru — Desa {{ $village->name }}</h2>
                <p class="text-xs text-slate-500">Daftar laporan warga yang baru dikirimkan dan menunggu penanganan operator desa</p>
            </div>
            <a href="{{ route('desa.verifikasi') }}" 
               class="px-4 py-2 rounded-xl bg-[#642444] hover:bg-[#44142C] text-white text-xs font-black transition-all shadow-sm flex items-center gap-2 cursor-pointer">
                <span>Buka Seluruh Antrean Verifikasi</span>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                </svg>
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="text-slate-400 font-bold border-b border-[#E4E4EC] pb-2">
                        <th class="py-2.5 pr-4">Kode Laporan</th>
                        <th class="py-2.5 pr-4">Waktu Lapor</th>
                        <th class="py-2.5 pr-4">Pelapor</th>
                        <th class="py-2.5 pr-4">Ketinggian Air</th>
                        <th class="py-2.5 pr-4">Deskripsi Singkat</th>
                        <th class="py-2.5 pr-4">Status</th>
                        <th class="py-2.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E4E4EC]">
                    @forelse($recentReports as $report)
                        <tr class="hover:bg-[#F4F4F8]/70 transition-colors">
                            <td class="py-3.5 pr-4 font-mono font-black text-[#0C0C14]">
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
                                   class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-[#642444] hover:bg-[#44142C] text-white text-xs font-bold transition-all shadow-xs cursor-pointer">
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
            zoom: 13
        });

        map.addControl(new maplibregl.NavigationControl(), 'top-right');

        // Marker Pusat Desa
        const el = document.createElement('div');
        el.className = 'w-6 h-6 rounded-full bg-[#642444] border-2 border-white shadow-lg flex items-center justify-center text-white text-[10px] font-bold';
        el.innerHTML = '📍';

        new maplibregl.Marker({ element: el })
            .setLngLat([villageLng, villageLat])
            .setPopup(new maplibregl.Popup({ offset: 12 }).setHTML(`
                <p class="font-extrabold text-xs text-[#0C0C14]">Desa {{ $village->name }}</p>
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
                        <p class="font-extrabold text-xs text-[#0C0C14]">{{ $rep->report_code }}</p>
                        <p class="text-[10px] text-slate-600">{{ $rep->waterLevelLabel() }}</p>
                        <p class="text-[9px] text-slate-400 mt-1">{{ Str::limit($rep->description, 50) }}</p>
                    `))
                    .addTo(map);
            @endif
        @endforeach

        // 2. Grafik Chart.js 1: Tren Harian
        const ctxTrend = document.getElementById('trendChart').getContext('2d');
        new Chart(ctxTrend, {
            type: 'line',
            data: {
                labels: {!! json_encode($trendLabels) !!},
                datasets: [{
                    label: 'Jumlah Laporan',
                    data: {!! json_encode($trendCounts) !!},
                    borderColor: '#642444',
                    backgroundColor: 'rgba(100, 36, 68, 0.15)',
                    borderWidth: 2.5,
                    fill: true,
                    tension: 0.35,
                    pointBackgroundColor: '#44142C',
                    pointBorderColor: '#FFFFFF',
                    pointBorderWidth: 1.5,
                    pointRadius: 4,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { stepSize: 1, font: { size: 10 } },
                        grid: { color: '#E4E4EC' }
                    },
                    x: {
                        ticks: { font: { size: 10 } },
                        grid: { display: false }
                    }
                }
            }
        });

        // 3. Grafik Chart.js 2: Distribusi Ketinggian Air
        const ctxWater = document.getElementById('waterChart').getContext('2d');
        new Chart(ctxWater, {
            type: 'bar',
            data: {
                labels: {!! json_encode($waterLabels) !!},
                datasets: [{
                    label: 'Laporan',
                    data: {!! json_encode($waterCounts) !!},
                    backgroundColor: [
                        '#642444',
                        '#44142C',
                        '#8C3843',
                        '#A84A5B',
                        '#C6B7A2'
                    ],
                    borderRadius: 6,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { stepSize: 1, font: { size: 10 } },
                        grid: { color: '#E4E4EC' }
                    },
                    x: {
                        ticks: { font: { size: 9 } },
                        grid: { display: false }
                    }
                }
            }
        });
    });
</script>
@endpush
@endsection