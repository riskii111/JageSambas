@extends('layouts.app')

@section('title', 'Peta & Pantauan Desa — Operator Desa')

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
<div class="space-y-5 w-full">

    <!-- 1. TOP HEADER BAR: KONSISTEN DENGAN IDENTITAS VISUAL JAGESAMBAS -->
    <header class="bg-white border border-[#AEC3B0]/40 rounded-3xl p-3 md:py-2.5 md:px-4 shadow-sm flex items-center justify-between gap-2">
        <!-- Sisi Kiri: Judul & Subjudul -->
        <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-xl bg-[#E3EED4] text-[#0F2A1D] flex items-center justify-center font-extrabold shadow-inner shrink-0">
                <svg class="w-4 h-4 text-[#0F2A1D]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                </svg>
            </div>
            <div>
                <h1 class="text-sm md:text-base font-extrabold text-[#0F2A1D] tracking-tight leading-tight">Peta &amp; Pantauan Desa {{ $village->name }}</h1>
                <p class="text-[10px] md:text-[11px] text-[#6B9071] font-medium leading-none">Kec. {{ $village->district?->name ?? 'Sambas' }} · Pantauan spasial terkunci khusus wilayah desa penugasan Anda</p>
            </div>
        </div>

        <!-- Sisi Kanan: Badge Identitas Operator Desa -->
        <div class="flex items-center gap-2 pl-2 pr-3 py-1 rounded-xl bg-[#F8FAF9] border border-[#AEC3B0]/60 shrink-0">
            <div class="w-7 h-7 rounded-lg bg-[#0F2A1D] text-[#E3EED4] flex items-center justify-center text-xs font-bold shadow-xs shrink-0">
                <span>{{ strtoupper(substr(auth()->user()->name ?? 'OP', 0, 2)) }}</span>
            </div>
            <div class="text-left hidden sm:block">
                <p class="text-xs font-extrabold text-[#0F2A1D] leading-tight">{{ auth()->user()->name }}</p>
                <span class="text-[8px] uppercase font-bold text-[#1B6B3A] tracking-wider">OPERATOR DESA · {{ $village->name }}</span>
            </div>
        </div>
    </header>

    <!-- 2. STATISTIK RINGKASAN DESA (4 KARTU) -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
        <div class="bg-white border-l-4 border-l-amber-500 border border-[#AEC3B0]/40 rounded-2xl p-4 shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-xs font-bold text-slate-500">Menunggu Verifikasi</p>
                <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
            </div>
            <p class="text-2xl font-black text-amber-600 mt-1">{{ $counts['menunggu'] }}</p>
            <p class="text-[10px] text-slate-400 mt-0.5">Perlu tindakan verifikasi segera</p>
        </div>

        <div class="bg-white border-l-4 border-l-sky-500 border border-[#AEC3B0]/40 rounded-2xl p-4 shadow-xs">
            <p class="text-xs font-bold text-slate-500">Sedang Ditinjau</p>
            <p class="text-2xl font-black text-sky-600 mt-1">{{ $counts['ditinjau'] }}</p>
            <p class="text-[10px] text-slate-400 mt-0.5">Dalam pengecekan lapangan</p>
        </div>

        <div class="bg-white border-l-4 border-l-emerald-600 border border-[#AEC3B0]/40 rounded-2xl p-4 shadow-xs">
            <p class="text-xs font-bold text-slate-500">Terverifikasi Publik</p>
            <p class="text-2xl font-black text-[#1B6B3A] mt-1">{{ $counts['terverifikasi'] }}</p>
            <p class="text-[10px] text-slate-400 mt-0.5">Tayang di Peta Publik JageSambas</p>
        </div>

        <div class="bg-white border-l-4 border-l-[#0F2A1D] border border-[#AEC3B0]/40 rounded-2xl p-4 shadow-xs">
            <p class="text-xs font-bold text-slate-500">Posko Evakuasi Aktif</p>
            <p class="text-2xl font-black text-[#0F2A1D] mt-1">{{ $counts['posko_aktif'] }}</p>
            <p class="text-[10px] text-slate-400 mt-0.5">Siaga menampung warga</p>
        </div>
    </div>

    <!-- 3. TATA LETAK 2 KOLOM PROPORSIONAL (grid-cols-12) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        
        <!-- KOLOM KIRI (lg:col-span-7): PETA PANTAUAN TERKUNCI DESA & STATUS KERAWANAN -->
        <div class="lg:col-span-7 space-y-4">
            <!-- Kartu Peta Spasial Terkunci -->
            <div class="bg-white border border-[#AEC3B0]/40 rounded-3xl p-4 shadow-xs space-y-3">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-ping"></span>
                        <h2 class="text-sm font-extrabold text-[#0F2A1D]">Peta Spasial Pantauan Desa {{ $village->name }}</h2>
                    </div>
                    <span class="px-2.5 py-1 rounded-full bg-[#E3EED4] text-[#0F2A1D] text-[10px] font-bold border border-[#AEC3B0]/40">
                        GPS: {{ number_format((float)$village->latitude, 4) }}, {{ number_format((float)$village->longitude, 4) }}
                    </span>
                </div>

                <!-- Kontainer MapLibre OSM -->
                <div class="relative w-full h-[360px] rounded-2xl overflow-hidden border border-[#AEC3B0]/40 shadow-inner bg-slate-100">
                    <div id="desa-map" class="w-full h-full"></div>
                    <div class="absolute top-3 left-3 z-10 px-3 py-1.5 rounded-xl bg-white/95 backdrop-blur-xs border border-[#AEC3B0]/60 shadow-sm text-xs font-bold text-[#0F2A1D]">
                        📍 Fokus: Desa {{ $village->name }}
                    </div>
                </div>

                <div class="flex items-center justify-between text-xs text-slate-500 pt-1">
                    <p class="flex items-center gap-1.5">
                        <span class="inline-block w-2.5 h-2.5 rounded-full bg-[#1B6B3A]"></span>
                        Marker Hijau: Titik Laporan Terverifikasi
                    </p>
                    <a href="{{ route('public.map') }}" target="_blank" class="text-[#1B6B3A] font-bold hover:underline flex items-center gap-1">
                        Buka Peta Publik
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                        </svg>
                    </a>
                </div>
            </div>

            <!-- Kartu Parameter Lingkungan Desa -->
            <div class="bg-white border border-[#AEC3B0]/40 rounded-3xl p-4 shadow-xs space-y-3">
                <h3 class="text-xs font-extrabold uppercase tracking-wider text-[#6B9071]">Faktor Kerawanan Harian Wilayah Desa</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="p-3 rounded-2xl bg-[#F8FAF9] border border-[#AEC3B0]/30 space-y-1">
                        <p class="text-[11px] font-bold text-slate-500">Status Kerawanan (Model RF ML)</p>
                        <p class="text-sm font-extrabold text-amber-700">Zona Rawan Sedang</p>
                        <p class="text-[10px] text-slate-500">Berbasis elevasi, kemiringan lereng, dan jarak ke sungai Sambas.</p>
                    </div>
                    <div class="p-3 rounded-2xl bg-[#F8FAF9] border border-[#AEC3B0]/30 space-y-1">
                        <p class="text-[11px] font-bold text-slate-500">Kondisi Hujan &amp; Pasut Laut (BIG/BMKG)</p>
                        <p class="text-sm font-extrabold text-[#0F2A1D]">Hujan Ringan · Pasut Normal</p>
                        <p class="text-[10px] text-slate-500">Potensi luapan sungai dalam batas kendali aman.</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- KOLOM KANAN (lg:col-span-5): LAPORAN TERBARU & AKSI CEPAT -->
        <div class="lg:col-span-5 space-y-4 lg:sticky lg:top-4">
            
            <!-- Kartu Antrean Laporan Terbaru -->
            <div class="bg-white border border-[#AEC3B0]/40 rounded-3xl p-5 shadow-xs space-y-4">
                <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                    <div>
                        <h2 class="text-sm font-extrabold text-[#0F2A1D]">Laporan Warga Terbaru</h2>
                        <p class="text-[11px] text-slate-500">Desa {{ $village->name }}</p>
                    </div>
                    <a href="{{ route('desa.verifikasi') }}" 
                       class="px-3 py-1.5 rounded-xl bg-[#0F2A1D] hover:bg-[#375534] text-[#E3EED4] text-xs font-bold transition-all shadow-xs">
                        Semua Laporan &rarr;
                    </a>
                </div>

                <div class="space-y-3">
                    @forelse($recentReports as $report)
                        <div class="p-3.5 rounded-2xl border border-slate-200 bg-[#F8FAF9] hover:border-[#1B6B3A]/40 transition-all space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-extrabold text-[#0F2A1D]">{{ $report->report_code }}</span>
                                @if($report->status === 'terverifikasi')
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">Terverifikasi</span>
                                @elseif($report->status === 'sedang_ditinjau')
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-sky-100 text-sky-800">Sedang Ditinjau</span>
                                @elseif($report->status === 'ditolak')
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-red-100 text-red-800">Ditolak</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">Menunggu</span>
                                @endif
                            </div>
                            <div>
                                <p class="text-xs font-bold text-slate-800">{{ $report->waterLevelLabel() }}</p>
                                <p class="text-[11px] text-slate-600 line-clamp-2 mt-0.5">{{ $report->description }}</p>
                            </div>
                            <div class="flex items-center justify-between pt-1 border-t border-slate-200/60 text-[10px] text-slate-400">
                                <span>{{ $report->created_at->diffForHumans() }}</span>
                                <a href="{{ route('desa.verifikasi', ['report_id' => $report->id]) }}" 
                                   class="text-[#1B6B3A] font-bold hover:underline">
                                    Verifikasi &rarr;
                                </a>
                            </div>
                        </div>
                    @empty
                        <div class="p-6 text-center text-slate-400 text-xs">
                            Belum ada laporan masuk dari warga untuk desa ini.
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- Kartu Aksi Posko Evakuasi Desa -->
            <div class="bg-white border border-[#AEC3B0]/40 rounded-3xl p-5 shadow-xs space-y-3">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-extrabold text-[#0F2A1D]">Posko Evakuasi Desa</h3>
                        <p class="text-[11px] text-slate-500">{{ $counts['posko_aktif'] }} titik posko aktif di wilayah Anda</p>
                    </div>
                    <a href="{{ route('desa.posko') }}" class="px-3 py-1.5 rounded-xl border border-[#AEC3B0] text-[#0F2A1D] hover:bg-[#E3EED4] text-xs font-bold transition-all">
                        Kelola Posko
                    </a>
                </div>
            </div>

        </div>

    </div>

</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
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
        el.className = 'w-6 h-6 rounded-full bg-[#1B6B3A] border-2 border-white shadow-lg flex items-center justify-center text-white text-[10px] font-bold';
        el.innerHTML = '📍';

        new maplibregl.Marker({ element: el })
            .setLngLat([villageLng, villageLat])
            .setPopup(new maplibregl.Popup({ offset: 12 }).setHTML(`
                <p class="font-extrabold text-xs text-[#0F2A1D]">Desa {{ $village->name }}</p>
                <p class="text-[10px] text-slate-500">Pusat Administrasi Desa</p>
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
                        <p class="font-extrabold text-xs text-[#0F2A1D]">{{ $rep->report_code }}</p>
                        <p class="text-[10px] text-slate-600">{{ $rep->waterLevelLabel() }}</p>
                        <p class="text-[9px] text-slate-400 mt-1">{{ Str::limit($rep->description, 50) }}</p>
                    `))
                    .addTo(map);
            @endif
        @endforeach
    });
</script>
@endpush
@endsection
