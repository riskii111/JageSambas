@extends('layouts.app')

@section('title', 'Info Posko & Evakuasi — JageSambas')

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

    <!-- 1. TOP HEADER BAR: FULL WIDTH & ELEGAN -->
    <header class="bg-white border border-[#AEC3B0]/40 rounded-3xl p-3 md:py-2.5 md:px-4 shadow-sm flex items-center justify-between gap-3">
        <!-- Sisi Kiri: Judul & Subjudul -->
        <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-xl bg-[#E3EED4] text-[#0F2A1D] flex items-center justify-center font-extrabold shadow-inner shrink-0">
                <svg class="w-4 h-4 text-[#0F2A1D]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                </svg>
            </div>
            <div>
                <h1 class="text-sm md:text-base font-extrabold text-[#0F2A1D] tracking-tight leading-tight">Info Posko & Evakuasi Kabupaten Sambas</h1>
                <p class="text-[10px] md:text-[11px] text-[#6B9071] font-medium leading-none">Pusat Komando Titik Kumpul Aman & Penampungan Darurat Warga Terdampak Banjir</p>
            </div>
        </div>

        <!-- Sisi Kanan: Status Siaga 24 Jam & Profil -->
        <div class="flex items-center gap-2 shrink-0">
            <div class="flex items-center gap-2 px-3 py-1.5 rounded-xl bg-[#E3EED4] border border-[#AEC3B0]/60 text-[#0F2A1D]">
                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                <span class="text-xs font-black tracking-tight hidden sm:inline">Siaga 24 Jam BPBD</span>
            </div>
            @include('components.profile-badge')
        </div>
    </header>

    <!-- 2. LAYOUT GRID 2 KOLOM (Desktop lg:grid-cols-12, gap-6) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <!-- ======================================================== -->
        <!-- KOLOM KIRI (lg:col-span-7): DAFTAR POSKO & FILTER CEPAT  -->
        <!-- ======================================================== -->
        <div class="lg:col-span-7 space-y-4">
            
            <!-- Bilah Pencarian & Filter Cepat Kecamatan -->
            <div class="bg-white border border-[#AEC3B0]/40 rounded-3xl p-3.5 shadow-sm space-y-3">
                <!-- Input Pencarian -->
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-[#6B9071]">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>
                    <input type="text" 
                           id="posko-search" 
                           oninput="filterPosko()"
                           placeholder="Cari nama posko, desa, atau fasilitas (misal: Serbaguna, MCK)..." 
                           class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-[#AEC3B0]/60 bg-[#F8FAF9] text-xs font-semibold text-[#0F2A1D] placeholder:text-slate-400 hover:border-[#6B9071] focus:bg-white focus:ring-2 focus:ring-[#6B9071]/30 transition-all outline-none">
                </div>

                <!-- Tombol Filter Cepat Kecamatan -->
                <div class="flex items-center gap-1.5 overflow-x-auto pb-1 text-xs font-bold select-none">
                    <button type="button" onclick="setKecamatanFilter('all')" id="kec-all" 
                            class="kec-btn px-3 py-1.5 rounded-xl transition-all whitespace-nowrap bg-[#0F2A1D] text-[#E3EED4] shadow-xs cursor-pointer">
                        Semua Kecamatan
                    </button>
                    <button type="button" onclick="setKecamatanFilter('Sambas')" id="kec-sambas" 
                            class="kec-btn px-3 py-1.5 rounded-xl transition-all whitespace-nowrap text-[#375534] hover:bg-[#E3EED4]/50 cursor-pointer">
                        Sambas
                    </button>
                    <button type="button" onclick="setKecamatanFilter('Tebas')" id="kec-tebas" 
                            class="kec-btn px-3 py-1.5 rounded-xl transition-all whitespace-nowrap text-[#375534] hover:bg-[#E3EED4]/50 cursor-pointer">
                        Tebas
                    </button>
                    <button type="button" onclick="setKecamatanFilter('Pemangkat')" id="kec-pemangkat" 
                            class="kec-btn px-3 py-1.5 rounded-xl transition-all whitespace-nowrap text-[#375534] hover:bg-[#E3EED4]/50 cursor-pointer">
                        Pemangkat
                    </button>
                    <button type="button" onclick="setKecamatanFilter('Teluk Keramat')" id="kec-teluk-keramat" 
                            class="kec-btn px-3 py-1.5 rounded-xl transition-all whitespace-nowrap text-[#375534] hover:bg-[#E3EED4]/50 cursor-pointer">
                        Teluk Keramat
                    </button>
                </div>
            </div>

            <!-- Daftar Kartu Posko Evakuasi -->
            <div id="posko-container" class="space-y-3.5">
                @foreach($poskoList as $posko)
                    @php
                        $percentage = $posko['capacity'] > 0 ? round(($posko['occupancy'] / $posko['capacity']) * 100) : 0;
                        $isBuka = strtolower($posko['status']) === 'buka' || strtolower($posko['status']) === 'aktif';
                        $statusBadgeClass = $isBuka 
                            ? 'bg-emerald-100 text-emerald-800 border-emerald-200' 
                            : 'bg-sky-100 text-sky-800 border-sky-200';
                        $barColor = $percentage > 80 ? 'bg-red-500' : ($percentage > 50 ? 'bg-amber-500' : 'bg-emerald-500');
                    @endphp

                    <div class="posko-card bg-white border border-[#AEC3B0]/40 rounded-3xl p-5 shadow-sm hover:shadow-md transition-all space-y-3.5"
                         data-id="{{ $posko['id'] }}"
                         data-name="{{ strtolower($posko['name']) }}"
                         data-district="{{ strtolower($posko['district_name']) }}"
                         data-village="{{ strtolower($posko['village_name']) }}"
                         data-facilities="{{ strtolower(implode(' ', $posko['facilities'])) }}"
                         data-lat="{{ $posko['latitude'] }}"
                         data-lng="{{ $posko['longitude'] }}">
                        
                        <!-- Header Kartu: Nama & Badge Status -->
                        <div class="flex items-start justify-between gap-3">
                            <div class="space-y-1">
                                <h3 class="text-sm font-extrabold text-[#0F2A1D] leading-snug">{{ $posko['name'] }}</h3>
                                <p class="text-xs text-[#6B9071] flex items-center gap-1.5 flex-wrap font-medium">
                                    <span>📍 {{ $posko['address'] }}</span>
                                    <span class="text-slate-300">•</span>
                                    <span class="font-bold text-[#375534]">Kec. {{ $posko['district_name'] }}</span>
                                    <span class="text-slate-300">•</span>
                                    <span class="text-[11px] text-slate-500">{{ $posko['distance'] }}</span>
                                </p>
                            </div>
                            <span class="px-3 py-1 rounded-full text-[11px] font-black uppercase border {{ $statusBadgeClass }} shrink-0">
                                {{ $posko['status'] }}
                            </span>
                        </div>

                        <!-- Kapasitas Tampung & Bar Progress -->
                        <div class="bg-[#F8FAF9] border border-[#AEC3B0]/30 rounded-2xl p-3 space-y-1.5">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-bold text-[#0F2A1D]">Kapasitas Pengungsi:</span>
                                <span class="font-extrabold text-[#0F2A1D]">
                                    <span class="text-[#375534]">{{ $posko['occupancy'] }}</span> / {{ $posko['capacity'] }} Jiwa 
                                    <span class="text-slate-500 text-[11px] font-normal">({{ $percentage }}% Terisi)</span>
                                </span>
                            </div>
                            <!-- Bar Visual -->
                            <div class="w-full bg-slate-200 h-2.5 rounded-full overflow-hidden">
                                <div class="{{ $barColor }} h-full transition-all duration-500 rounded-full" style="width: {{ min(100, $percentage) }}%"></div>
                            </div>
                            <div class="flex items-center justify-between text-[10px] text-slate-500">
                                <span>Tersedia: {{ max(0, $posko['capacity'] - $posko['occupancy']) }} Tempat</span>
                                <span>Maksimal: {{ $posko['capacity'] }} Jiwa</span>
                            </div>
                        </div>

                        <!-- Fasilitas Posko -->
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <span class="text-[11px] font-bold text-[#6B9071] mr-1">Fasilitas:</span>
                            @foreach($posko['facilities'] as $fac)
                                <span class="px-2.5 py-0.5 rounded-lg bg-[#E3EED4] text-[#0F2A1D] border border-[#AEC3B0]/50 text-[10px] font-bold">
                                    ✓ {{ $fac }}
                                </span>
                            @endforeach
                        </div>

                        <!-- Aksi Tombol: Lihat di Peta & Hubungi -->
                        <div class="pt-2 border-t border-[#AEC3B0]/20 flex items-center justify-between gap-2 flex-wrap">
                            <button type="button" 
                                    onclick="focusPoskoMap({{ $posko['id'] }}, {{ $posko['latitude'] }}, {{ $posko['longitude'] }}, '{{ addslashes($posko['name']) }}')"
                                    class="px-3.5 py-1.5 rounded-xl bg-[#0F2A1D] hover:bg-[#375534] text-[#E3EED4] text-xs font-bold transition-all shadow-xs flex items-center gap-1.5 cursor-pointer">
                                <svg class="w-3.5 h-3.5 text-[#AEC3B0]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                                <span>Lihat Lokasi di Peta</span>
                            </button>

                            <a href="tel:{{ preg_replace('/[^0-9]/', '', $posko['phone']) }}" 
                               class="px-3 py-1.5 rounded-xl border border-[#AEC3B0]/60 hover:bg-[#E3EED4]/50 text-[#0F2A1D] text-xs font-bold transition-all flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                                </svg>
                                <span>Hubungi: {{ $posko['phone'] }}</span>
                            </a>
                        </div>
                    </div>
                @endforeach

                <!-- State Kosong Jika Pencarian Tidak Ada -->
                <div id="posko-empty" class="hidden bg-white border border-[#AEC3B0]/40 rounded-3xl p-8 text-center space-y-2">
                    <div class="text-3xl">🔍</div>
                    <h3 class="text-xs font-extrabold text-[#0F2A1D]">Tidak Ditemukan Posko yang Sesuai</h3>
                    <p class="text-[11px] text-[#6B9071]">Coba gunakan kata kunci pencarian lain atau pilih Semua Kecamatan.</p>
                </div>
            </div>
        </div>

        <!-- ======================================================== -->
        <!-- KOLOM KANAN (lg:col-span-5): KONTAK DARURAT & PETA MINI  -->
        <!-- ======================================================== -->
        <div class="lg:col-span-5 space-y-4 lg:sticky lg:top-4">
            
            <!-- Kartu 1: Kontak Darurat 24 Jam Kabupaten Sambas -->
            <div class="bg-white border border-[#AEC3B0]/40 rounded-3xl p-5 shadow-sm space-y-3.5">
                <div class="flex items-center justify-between pb-2.5 border-b border-[#AEC3B0]/30">
                    <div class="flex items-center gap-2">
                        <div class="w-7 h-7 rounded-lg bg-red-100 text-red-700 flex items-center justify-center font-bold text-xs">
                            🚨
                        </div>
                        <div>
                            <h3 class="text-xs font-extrabold text-[#0F2A1D]">Kontak Darurat 24 Jam Sambas</h3>
                            <p class="text-[10px] text-[#6B9071]">Panggilan cepat & koordinasi penanganan</p>
                        </div>
                    </div>
                    <span class="text-[9px] font-bold px-2 py-0.5 rounded-full bg-red-50 text-red-700 border border-red-200">
                        Bebas Pulsa / Lokal
                    </span>
                </div>

                <!-- Daftar Kontak Cepat -->
                <div class="space-y-2 text-xs">
                    <!-- BPBD Sambas -->
                    <div class="p-3 rounded-2xl bg-[#F8FAF9] border border-[#AEC3B0]/40 flex items-center justify-between gap-2">
                        <div class="space-y-0.5">
                            <span class="font-extrabold text-[#0F2A1D] block">BPBD Kab. Sambas</span>
                            <span class="text-[11px] text-[#375534] font-mono font-bold block">(0562) 392112 / 112</span>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <button type="button" onclick="salinNomor('(0562) 392112', this)" class="p-2 rounded-xl border border-slate-200 hover:bg-white text-slate-600 transition-colors" title="Salin Nomor">
                                📋
                            </button>
                            <a href="tel:0562392112" class="px-3 py-2 rounded-xl bg-[#0F2A1D] hover:bg-[#375534] text-[#E3EED4] font-bold text-[11px] transition-all flex items-center gap-1">
                                📞 Panggil
                            </a>
                        </div>
                    </div>

                    <!-- Puskesmas & IGD RSUD Sambas -->
                    <div class="p-3 rounded-2xl bg-[#F8FAF9] border border-[#AEC3B0]/40 flex items-center justify-between gap-2">
                        <div class="space-y-0.5">
                            <span class="font-extrabold text-[#0F2A1D] block">IGD RSUD Sambas</span>
                            <span class="text-[11px] text-[#375534] font-mono font-bold block">(0562) 392118</span>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <button type="button" onclick="salinNomor('(0562) 392118', this)" class="p-2 rounded-xl border border-slate-200 hover:bg-white text-slate-600 transition-colors" title="Salin Nomor">
                                📋
                            </button>
                            <a href="tel:0562392118" class="px-3 py-2 rounded-xl bg-[#0F2A1D] hover:bg-[#375534] text-[#E3EED4] font-bold text-[11px] transition-all flex items-center gap-1">
                                📞 Panggil
                            </a>
                        </div>
                    </div>

                    <!-- Damkar Sambas -->
                    <div class="p-3 rounded-2xl bg-[#F8FAF9] border border-[#AEC3B0]/40 flex items-center justify-between gap-2">
                        <div class="space-y-0.5">
                            <span class="font-extrabold text-[#0F2A1D] block">Pemadam Kebakaran (Damkar)</span>
                            <span class="text-[11px] text-[#375534] font-mono font-bold block">(0562) 391113</span>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <button type="button" onclick="salinNomor('(0562) 391113', this)" class="p-2 rounded-xl border border-slate-200 hover:bg-white text-slate-600 transition-colors" title="Salin Nomor">
                                📋
                            </button>
                            <a href="tel:0562391113" class="px-3 py-2 rounded-xl bg-[#0F2A1D] hover:bg-[#375534] text-[#E3EED4] font-bold text-[11px] transition-all flex items-center gap-1">
                                📞 Panggil
                            </a>
                        </div>
                    </div>

                    <!-- Basarnas Pos SAR Sintete -->
                    <div class="p-3 rounded-2xl bg-[#F8FAF9] border border-[#AEC3B0]/40 flex items-center justify-between gap-2">
                        <div class="space-y-0.5">
                            <span class="font-extrabold text-[#0F2A1D] block">Basarnas Pos SAR Sintete</span>
                            <span class="text-[11px] text-[#375534] font-mono font-bold block">(0562) 241115</span>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <button type="button" onclick="salinNomor('(0562) 241115', this)" class="p-2 rounded-xl border border-slate-200 hover:bg-white text-slate-600 transition-colors" title="Salin Nomor">
                                📋
                            </button>
                            <a href="tel:0562241115" class="px-3 py-2 rounded-xl bg-[#0F2A1D] hover:bg-[#375534] text-[#E3EED4] font-bold text-[11px] transition-all flex items-center gap-1">
                                📞 Panggil
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Kartu 2: Peta Sebaran Titik Kumpul Aman -->
            <div class="bg-white border border-[#AEC3B0]/40 rounded-3xl p-4 shadow-sm space-y-3">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <div class="w-7 h-7 rounded-lg bg-[#E3EED4] text-[#0F2A1D] flex items-center justify-center font-bold text-xs">
                            🗺️
                        </div>
                        <div>
                            <h3 class="text-xs font-extrabold text-[#0F2A1D]">Peta Sebaran Titik Kumpul</h3>
                            <p class="text-[10px] text-[#6B9071]">Marker seluruh posko evakuasi Sambas</p>
                        </div>
                    </div>
                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-md bg-[#F8FAF9] text-[#375534] border border-[#AEC3B0]/30">
                        Live Sync
                    </span>
                </div>

                <!-- Kontainer Mini Map (Tinggi 240px) -->
                <div class="rounded-2xl overflow-hidden border border-[#AEC3B0]/40 shadow-inner relative h-[240px]">
                    <div id="posko-map" class="w-full h-full"></div>
                </div>

                <!-- Info Bar Posko yang Dipilih di Peta -->
                <div id="selected-posko-bar" class="p-2.5 rounded-xl bg-[#E3EED4] border border-[#AEC3B0]/60 text-xs text-[#0F2A1D] flex items-center justify-between">
                    <span id="selected-posko-name" class="font-extrabold truncate">Klik "Lihat di Peta" untuk fokus ke posko</span>
                    <a href="{{ route('public.map') }}" class="text-[10px] font-bold text-[#0F2A1D] hover:underline shrink-0 ml-2">
                        Buka Peta Utama ↗
                    </a>
                </div>
            </div>

        </div>

    </div>

</div>
@endsection

@push('scripts')
<script>
let poskoMap = null;
const poskoMarkers = {};
let currentKecamatan = 'all';

// Data Posko untuk Map
const mapPoskoData = [
    @foreach($poskoList as $p)
        {
            id: {{ $p['id'] }},
            name: {!! json_encode($p['name']) !!},
            lat: {{ $p['latitude'] }},
            lng: {{ $p['longitude'] }},
            capacity: {{ $p['capacity'] }},
            occupancy: {{ $p['occupancy'] }},
            status: "{{ $p['status'] }}",
            address: {!! json_encode($p['address']) !!}
        },
    @endforeach
];

// Salin Nomor Telepon ke Clipboard
function salinNomor(nomor, btn) {
    navigator.clipboard.writeText(nomor).then(() => {
        const originalText = btn.innerHTML;
        btn.innerHTML = '✓';
        btn.classList.add('bg-emerald-100', 'text-emerald-800');
        setTimeout(() => {
            btn.innerHTML = originalText;
            btn.classList.remove('bg-emerald-100', 'text-emerald-800');
        }, 1500);
    });
}

// Inisialisasi Peta Mini Posko
function initPoskoMap() {
    if (typeof maplibregl === 'undefined') return;

    poskoMap = new maplibregl.Map({
        container: 'posko-map',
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
        center: [109.2500, 1.3000],
        zoom: 9.5
    });

    poskoMap.addControl(new maplibregl.NavigationControl({ showCompass: false }), 'top-right');

    // Tambahkan Marker untuk Tiap Posko
    mapPoskoData.forEach(p => {
        const marker = new maplibregl.Marker({ color: '#0284C7' })
            .setLngLat([p.lng, p.lat])
            .setPopup(new maplibregl.Popup({ offset: 20 }).setHTML(
                `<div style="font-size:12px;font-family:'Plus Jakarta Sans',sans-serif;">
                    <strong style="color:#0F2A1D;">${p.name}</strong><br>
                    <span style="color:#6B9071;font-size:11px;">${p.address}</span><br>
                    <span style="color:#0284C7;font-weight:700;">Tampung: ${p.occupancy}/${p.capacity} Jiwa</span>
                </div>`
            ))
            .addTo(poskoMap);

        poskoMarkers[p.id] = marker;
    });
}

// Fokus Peta ke Posko Tertentu
function focusPoskoMap(id, lat, lng, name) {
    if (poskoMap) {
        poskoMap.flyTo({
            center: [lng, lat],
            zoom: 14,
            speed: 1.2
        });

        if (poskoMarkers[id]) {
            poskoMarkers[id].togglePopup();
        }

        const barName = document.getElementById('selected-posko-name');
        if (barName) barName.textContent = `📍 ${name}`;
    }
}

// Filter Kecamatan
function setKecamatanFilter(kec) {
    currentKecamatan = kec;

    // Update style tab filter
    document.querySelectorAll('.kec-btn').forEach(btn => {
        btn.className = 'kec-btn px-3 py-1.5 rounded-xl transition-all whitespace-nowrap text-[#375534] hover:bg-[#E3EED4]/50 cursor-pointer';
    });

    const activeBtn = document.getElementById(`kec-${kec.toLowerCase().replace(/\s+/g, '-')}`);
    if (activeBtn) {
        activeBtn.className = 'kec-btn px-3 py-1.5 rounded-xl transition-all whitespace-nowrap bg-[#0F2A1D] text-[#E3EED4] shadow-xs cursor-pointer';
    }

    filterPosko();
}

// Filter Gabungan (Kecamatan + Pencarian Teks)
function filterPosko() {
    const searchVal = document.getElementById('posko-search').value.toLowerCase().trim();
    const cards = document.querySelectorAll('.posko-card');
    let visibleCount = 0;

    cards.forEach(card => {
        const name = card.dataset.name;
        const district = card.dataset.district;
        const village = card.dataset.village;
        const facilities = card.dataset.facilities;

        const matchKec = (currentKecamatan === 'all') || (district === currentKecamatan.toLowerCase());
        const matchSearch = !searchVal || name.includes(searchVal) || district.includes(searchVal) || village.includes(searchVal) || facilities.includes(searchVal);

        if (matchKec && matchSearch) {
            card.classList.remove('hidden');
            visibleCount++;
        } else {
            card.classList.add('hidden');
        }
    });

    const emptyBox = document.getElementById('posko-empty');
    if (emptyBox) {
        if (visibleCount === 0) {
            emptyBox.classList.remove('hidden');
        } else {
            emptyBox.classList.add('hidden');
        }
    }
}

document.addEventListener('DOMContentLoaded', () => {
    initPoskoMap();
});
</script>
@endpush
