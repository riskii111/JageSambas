@extends('layouts.app')

@section('title', 'Peta Publik JageSambas — Kab. Sambas')

@push('head')
<link href="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.css" rel="stylesheet" />
<script src="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.js"></script>
@endpush

@section('content')
<div class="flex-1 flex flex-col">
    <!-- Top Integrated Navbar & Map Filter Bar (Persis Mockup #1: 01_desktop_peta_publik.png) -->
    <div class="bg-white border-b border-slate-200 px-4 py-2.5 shadow-xs z-20">
        <div class="max-w-[1440px] mx-auto flex flex-wrap items-center justify-between gap-2.5">
            <!-- Brand + Search/Select Desa & Kecamatan -->
            <form method="GET" action="{{ route('public.map') }}" class="flex flex-wrap items-center gap-2.5 flex-1 min-w-[280px]">
                <a href="{{ route('public.map') }}" class="flex items-center gap-2 pr-2">
                    <div class="w-9 h-9 rounded-xl bg-[#1B6B3A] p-1 flex items-center justify-center shadow-xs">
                        <img src="{{ asset('images/logo-jagesambas.png') }}" alt="JageSambas" class="w-full h-full object-contain bg-white rounded-lg p-0.5">
                    </div>
                    <span class="font-extrabold text-lg text-slate-900 tracking-tight">JageSambas</span>
                </a>

                <!-- Pencarian / Pilih Cepat Desa -->
                <div class="relative flex-1 max-w-xs min-w-[180px]">
                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs">🔍</span>
                    <select name="village_id" onchange="this.form.submit()" aria-label="Pilih Desa"
                            class="w-full pl-8 pr-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50/90 text-xs font-semibold text-slate-700 focus:outline-none focus:border-[#1B6B3A]">
                        @foreach($villages as $village)
                            <option value="{{ $village->id }}" @selected($selectedVillage && $selectedVillage->id === $village->id)>
                                Desa {{ $village->name }} ({{ $village->district?->name }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Filter Kecamatan -->
                <select name="district_id" onchange="this.form.submit()" aria-label="Pilih Kecamatan"
                        class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white text-xs font-bold text-slate-700 focus:outline-none focus:border-[#1B6B3A]">
                    <option value="">Kecamatan: Semua (19)</option>
                    @foreach($districts as $district)
                        <option value="{{ $district->id }}" @selected(request('district_id') == $district->id)>
                            Kecamatan: {{ $district->name }}
                        </option>
                    @endforeach
                </select>
            </form>

            <!-- Layer Pill Toggles (Persis Mockup #1) -->
            <div class="flex flex-wrap items-center gap-1.5 text-xs font-bold">
                <label class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 cursor-pointer shadow-2xs select-none">
                    <input type="checkbox" id="toggle-kerawanan" checked class="sr-only peer">
                    <span class="w-2.5 h-2.5 rounded-full bg-rose-500 peer-checked:ring-2 peer-checked:ring-rose-200"></span>
                    <span>Kerawanan ML</span>
                </label>
                <label class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 cursor-pointer shadow-2xs select-none">
                    <input type="checkbox" id="toggle-raster" checked class="sr-only peer">
                    <span class="w-2.5 h-2.5 rounded-full bg-amber-500 peer-checked:ring-2 peer-checked:ring-amber-200"></span>
                    <span>Raster ~120m</span>
                </label>
                <label class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 cursor-pointer shadow-2xs select-none">
                    <input type="checkbox" id="toggle-aktual" checked class="sr-only peer">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#1B6B3A] peer-checked:ring-2 peer-checked:ring-emerald-200"></span>
                    <span>Banjir Aktual</span>
                </label>
                <label class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 cursor-pointer shadow-2xs select-none">
                    <input type="checkbox" id="toggle-posko" checked class="sr-only peer">
                    <span class="w-2.5 h-2.5 rounded-full bg-sky-600 peer-checked:ring-2 peer-checked:ring-sky-200"></span>
                    <span>Posko</span>
                </label>
                <label class="hidden xl:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 cursor-pointer shadow-2xs select-none">
                    <input type="checkbox" id="toggle-sungai" checked class="sr-only peer">
                    <span class="w-2.5 h-2.5 rounded-full bg-cyan-500"></span>
                    <span>Sungai</span>
                </label>
                <label class="hidden xl:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 cursor-pointer shadow-2xs select-none">
                    <input type="checkbox" id="toggle-historis" class="sr-only peer">
                    <span class="w-2.5 h-2.5 rounded-full bg-slate-500"></span>
                    <span>79 Titik Historis</span>
                </label>
            </div>

            <!-- Action Buttons (Lapor Banjir & Masuk / Dashboard) -->
            <div class="flex items-center gap-2">
                <a href="{{ auth()->check() && auth()->user()->isWarga() ? route('warga.lapor') : route('login') }}"
                   class="px-4 py-1.5 rounded-xl bg-[#1B6B3A] text-white text-xs font-extrabold shadow-xs hover:bg-[#14532D] transition">
                    Lapor Banjir
                </a>
                @auth
                    @if(auth()->user()->isAdminBpbd())
                        <a href="{{ route('bpbd.dashboard') }}" class="px-3.5 py-1.5 rounded-xl border border-slate-300 bg-white text-xs font-bold text-slate-800 hover:bg-slate-50">
                            Dashboard BPBD
                        </a>
                    @elseif(auth()->user()->isOperatorDesa())
                        <a href="{{ route('desa.verifikasi') }}" class="px-3.5 py-1.5 rounded-xl border border-slate-300 bg-white text-xs font-bold text-slate-800 hover:bg-slate-50">
                            Panel Desa
                        </a>
                    @else
                        <a href="{{ route('warga.laporan-saya') }}" class="px-3.5 py-1.5 rounded-xl border border-slate-300 bg-white text-xs font-bold text-slate-800 hover:bg-slate-50">
                            Laporan Saya
                        </a>
                    @endif
                @else
                    <a href="{{ route('login') }}" class="px-4 py-1.5 rounded-xl border border-slate-300 bg-white text-xs font-bold text-slate-800 hover:bg-slate-50">
                        Masuk
                    </a>
                @endauth
            </div>
        </div>
    </div>

    <!-- Full-Canvas Map dengan Floating Legend & Floating Village Card (Persis Mockup #1) -->
    <div class="relative flex-1 w-full bg-slate-100 overflow-hidden" style="min-height: 580px; height: calc(100vh - 108px);">
        <div id="public-map" class="w-full h-full" style="width: 100%; height: calc(100vh - 108px); min-height: 580px;"></div>

        <!-- Floating Bottom-Left Legend Card (Persis Mockup #1) -->
        <div class="hidden sm:block absolute bottom-5 left-5 z-10 bg-white/95 backdrop-blur-md border border-slate-200/90 rounded-2xl p-4 shadow-xl max-w-md">
            <div class="grid grid-cols-2 gap-5 text-xs">
                <div class="space-y-1.5">
                    <p class="font-extrabold text-slate-800">Kerawanan Relatif (Kuantil Piksel)</p>
                    <div class="flex items-center gap-2 text-slate-600 font-semibold">
                        <span class="w-3.5 h-3.5 rounded-md bg-emerald-500/75 inline-block"></span>
                        <span>Relatif Rendah (33% Bawah)</span>
                    </div>
                    <div class="flex items-center gap-2 text-slate-600 font-semibold">
                        <span class="w-3.5 h-3.5 rounded-md bg-amber-400/85 inline-block"></span>
                        <span>Relatif Sedang (33% Tengah)</span>
                    </div>
                    <div class="flex items-center gap-2 text-slate-600 font-semibold">
                        <span class="w-3.5 h-3.5 rounded-md bg-red-500/80 inline-block"></span>
                        <span>Relatif Tinggi (33% Atas)</span>
                    </div>
                    <div class="flex items-center gap-2 text-slate-500 font-semibold">
                        <span class="w-3.5 h-3.5 rounded-md bg-slate-400/70 inline-block"></span>
                        <span>Belum dianalisis</span>
                    </div>
                </div>

                <div class="space-y-2 border-l border-slate-200 pl-4">
                    <p class="font-extrabold text-slate-800">Banjir Aktual (Terverifikasi)</p>
                    <div class="flex items-center gap-2 text-slate-700 font-semibold">
                        <span class="w-4 h-4 rounded-full bg-red-600 text-white flex items-center justify-center text-[9px] font-bold shadow-xs">💧</span>
                        <span>Titik Banjir (~1 km)</span>
                    </div>
                    <div class="flex items-center gap-2 text-slate-700 font-semibold">
                        <span class="w-4 h-4 rounded-full bg-sky-600 text-white flex items-center justify-center text-[9px] font-bold shadow-xs">⛺</span>
                        <span>Posko &amp; Rute Evakuasi</span>
                    </div>
                    @if($publishedModel)
                        <p class="text-[10px] font-bold text-[#1B6B3A] pt-1">
                            Model Aktif: {{ $publishedModel->version }}
                        </p>
                    @endif
                </div>
            </div>
        </div>

        <!-- Floating Right Detail Panel (4 Kartu Terpisah Persis Mockup #1) -->
        @if($selectedVillage)
        <aside id="village-detail-panel"
               class="lg:absolute lg:top-4 lg:right-4 lg:bottom-4 lg:w-[345px] z-10 bg-white/95 backdrop-blur-md border border-slate-200/90 lg:rounded-3xl p-4 shadow-2xl overflow-y-auto space-y-3">
            <div class="flex items-start justify-between gap-2 pb-2 border-b border-slate-100">
                <div>
                    <h1 class="text-lg font-extrabold text-slate-900 leading-snug">Desa {{ $selectedVillage->name }}</h1>
                    <p class="text-xs font-semibold text-slate-500">Kecamatan {{ $selectedVillage->district?->name }} · Kab. Sambas</p>
                </div>
                <button type="button" onclick="document.getElementById('village-detail-panel').classList.toggle('hidden')"
                        class="hidden lg:inline-flex w-7 h-7 rounded-full hover:bg-slate-100 items-center justify-center text-slate-400 hover:text-slate-700 font-bold text-sm"
                        title="Sembunyikan panel">
                    ✕
                </button>
            </div>

            <!-- Kartu 1: Kerawanan Spasial ML -->
            @php
                $lvl = $selectedVillage->susceptibility_level;
                $lvlBadge = match($lvl) {
                    'tinggi' => 'bg-rose-100 text-rose-800 border-rose-200',
                    'sedang' => 'bg-amber-100 text-amber-800 border-amber-200',
                    'rendah' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                    default => 'bg-slate-200 text-slate-700 border-slate-300',
                };
                $effectiveWeather = $selectedVillage->effectiveWeather();
            @endphp
            <div class="p-3.5 rounded-2xl border border-slate-200 bg-white shadow-2xs space-y-1.5">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-extrabold text-slate-700">Kerawanan Spasial ML</p>
                    @if($selectedVillage->susceptibility_score !== null)
                        <span class="text-[11px] font-bold text-slate-400">Skor {{ number_format($selectedVillage->susceptibility_score, 2) }}</span>
                    @endif
                </div>
                <div class="flex items-center gap-2">
                    <span class="px-3 py-0.5 rounded-full text-xs font-extrabold border capitalize {{ $lvlBadge }}">
                        {{ $lvl ? 'Relatif ' . ucfirst($lvl) : 'Belum dianalisis' }}
                    </span>
                    @if($selectedVillage->high_risk_area_pct !== null)
                        <span class="text-[11px] font-bold text-slate-500">{{ number_format($selectedVillage->high_risk_area_pct, 1) }}% area tinggi</span>
                    @endif
                </div>
                <p class="text-xs text-slate-500 font-medium">
                    Elevasi {{ $selectedVillage->elevasi_m !== null ? $selectedVillage->elevasi_m . ' mdpl' : '-' }}
                    · {{ $selectedVillage->jarak_sungai_m !== null ? number_format($selectedVillage->jarak_sungai_m, 0) . ' m dari sungai' : '-' }}
                </p>
            </div>

            <!-- Kartu 2: Kondisi Harian (BMKG & Pasut BIG) -->
            <div class="p-3.5 rounded-2xl border border-slate-200 bg-white shadow-2xs space-y-1.5">
                <p class="text-xs font-extrabold text-slate-700">Kondisi Harian</p>
                <div class="flex items-center gap-2 text-xs font-bold text-slate-800">
                    <span>🌧️</span>
                    @if($effectiveWeather)
                        <span>{{ $effectiveWeather->weather_condition }} · {{ $effectiveWeather->rainfall_mm }} mm (BMKG)</span>
                    @else
                        <span class="text-slate-500">Informasi cuaca belum tersedia</span>
                    @endif
                </div>
                <div class="flex items-center gap-2 text-xs font-semibold text-slate-600">
                    <span>🌊</span>
                    <span>{{ $selectedVillage->is_coastal ? 'Pesisir/Muara (Pantau Pasut BIG Pemangkat)' : 'Daratan/Hulu (Pasut laut tidak relevan)' }}</span>
                </div>
            </div>

            <!-- Kartu 3: Kejadian Terverifikasi & Indikator Sistem (Bab 3.3) -->
            <div class="p-3.5 rounded-2xl border border-slate-200 bg-white shadow-2xs space-y-1.5">
                <p class="text-xs font-extrabold text-slate-700">Kejadian Terverifikasi</p>
                <div class="flex items-center gap-2">
                    <span class="text-sm">✅</span>
                    <span class="text-xs font-extrabold text-slate-900">{{ $verifiedReportsCount }} Laporan Aktif</span>
                </div>
                <div class="pt-1 border-t border-slate-100">
                    <p class="text-[11px] font-bold text-amber-800">Indikator Sistem: {{ $systemAlert['label'] ?? 'Informasi Belum Tersedia' }}</p>
                    <p class="text-[11px] text-slate-500">{{ $systemAlert['reason'] ?? '' }}</p>
                </div>
            </div>

            <!-- Kartu 4: Status Resmi BPBD -->
            @php
                $offStatus = $selectedVillage->official_alert_status;
                $offBadge = match($offStatus) {
                    'awas' => 'bg-red-600 text-white',
                    'siaga' => 'bg-orange-500 text-white',
                    'waspada' => 'bg-amber-400 text-slate-900',
                    default => 'bg-emerald-100 text-[#1B6B3A]',
                };
            @endphp
            <div class="p-3.5 rounded-2xl border border-slate-200 bg-white shadow-2xs space-y-1.5">
                <p class="text-xs font-extrabold text-slate-700">Status Resmi BPBD</p>
                <div>
                    <span class="inline-block px-3.5 py-1 rounded-full text-xs font-extrabold capitalize {{ $offBadge }}">
                        {{ $offStatus }}
                    </span>
                </div>
                <p class="text-[11px] text-slate-500">Ditetapkan manual oleh Pusdalops BPBD Kab. Sambas.</p>
            </div>

            <!-- Posko Evakuasi Terdekat -->
            <div class="p-3.5 rounded-2xl bg-[#F2F8F4] border border-[#C6DACB] space-y-1">
                <p class="text-xs font-extrabold text-[#1B6B3A]">⛺ Posko &amp; Kandidat Evakuasi Desa</p>
                @forelse($activePosts as $post)
                    <p class="text-xs font-bold text-slate-800">{{ $post->name }} <span class="text-[11px] font-semibold text-[#1B6B3A]">({{ ucfirst($post->status) }} · {{ $post->occupancy }}/{{ $post->capacity }} jiwa)</span></p>
                @empty
                    <p class="text-xs text-slate-600">Belum ada posko aktif terdaftar di desa ini.</p>
                @endforelse
            </div>
        </aside>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
// Helper DOM aman untuk mencegah injeksi script XSS pada popup MapLibre
function createSafePopupNode(title, lines) {
    const wrap = document.createElement('div');
    wrap.className = 'text-xs space-y-1 max-w-[230px] p-0.5';

    const strong = document.createElement('strong');
    strong.className = 'block text-slate-900 font-extrabold';
    strong.textContent = title || '-';
    wrap.appendChild(strong);

    (lines || []).forEach(line => {
        if (!line) return;
        const p = document.createElement('p');
        p.className = 'text-slate-600 m-0';
        p.textContent = String(line);
        wrap.appendChild(p);
    });

    return wrap;
}

document.addEventListener('DOMContentLoaded', async () => {
    if (typeof maplibregl === 'undefined') return;
    const center = [{{ $selectedVillage?->longitude ?? 109.25 }}, {{ $selectedVillage?->latitude ?? 1.38 }}];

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
        zoom: {{ $selectedVillage ? 11.3 : 9.4 }}
    });

    map.addControl(new maplibregl.NavigationControl(), 'bottom-right');

    const actualMarkers = [];
    const postMarkers = [];

    map.on('load', async () => {
        // 1A. Layer Raster Grid ~120m (Badan Air WorldCover 80 & Laut di-mask transparan + Majority Filter 5x5)
        map.addSource('kerawanan-raster-src', {
            type: 'image',
            url: "{{ asset('data/kerawanan_raster_sambas.png') }}",
            coordinates: {!! json_encode($rasterBounds ?? [[108.902764, 2.081578], [109.750542, 2.081578], [109.750542, 0.9638], [108.902764, 0.9638]]) !!}
        });

        map.addLayer({
            id: 'kerawanan-raster',
            type: 'raster',
            source: 'kerawanan-raster-src',
            paint: {
                'raster-opacity': 0.82,
                'raster-resampling': 'nearest'
            }
        });

        // 1B. Layer Poligon Agregasi 193 Desa (ML)
        map.addSource('desa-kerawanan', {
            type: 'geojson',
            data: "{{ asset('data/batas_desa_kerawanan_sambas.geojson') }}"
        });

        map.addLayer({
            id: 'desa-fill',
            type: 'fill',
            source: 'desa-kerawanan',
            paint: {
                'fill-color': [
                    'match',
                    ['get', 'susceptibility_level'],
                    'rendah', '#22C55E',
                    'sedang', '#FACC15',
                    'tinggi', '#EF4444',
                    '#94A3B8'
                ],
                'fill-opacity': 0.14
            }
        });

        map.addLayer({
            id: 'desa-outline',
            type: 'line',
            source: 'desa-kerawanan',
            paint: {
                'line-color': '#334155',
                'line-width': 0.8,
                'line-opacity': 0.65
            }
        });

        // 2. Layer Sungai Utama HydroRIVERS (Clipped ke batas Kab. Sambas)
        map.addSource('sungai-sambas', {
            type: 'geojson',
            data: "{{ asset('data/sungai_hydrorivers_sambas.geojson') }}"
        });

        map.addLayer({
            id: 'sungai-line',
            type: 'line',
            source: 'sungai-sambas',
            paint: {
                'line-color': '#0284C7',
                'line-width': ['interpolate', ['linear'], ['get', 'orde'], 1, 0.9, 5, 2.8],
                'line-opacity': 0.8
            }
        });

        // 3. Layer 79 Titik Historis Groundsource
        map.addSource('historis-gs', {
            type: 'geojson',
            data: "{{ asset('data/titik_historis_groundsource.geojson') }}"
        });

        map.addLayer({
            id: 'historis-circle',
            type: 'circle',
            source: 'historis-gs',
            layout: { visibility: 'none' },
            paint: {
                'circle-radius': 5.5,
                'circle-color': '#0F172A',
                'circle-stroke-width': 2,
                'circle-stroke-color': '#FFFFFF'
            }
        });

        // Popup aman saat klik poligon desa
        map.on('click', 'desa-fill', (e) => {
            const p = e.features?.[0]?.properties;
            if (!p) return;
            const levelText = p.susceptibility_level ? ('Relatif ' + p.susceptibility_level.toUpperCase()) : 'Belum dianalisis';
            const node = createSafePopupNode(`Desa ${p.desa} (Kec. ${p.kecamatan})`, [
                `Kerawanan ML: ${levelText}${p.susceptibility_score !== null && p.susceptibility_score !== undefined ? ' (Skor ' + p.susceptibility_score + ')' : ''}`,
                `Area Kelas Tinggi: ${p.high_risk_area_pct !== null && p.high_risk_area_pct !== undefined ? p.high_risk_area_pct + '%' : '-'}`,
                `Elevasi rata-rata: ${p.elevasi_m ?? '-'} mdpl`,
                `Jarak sungai: ${p.jarak_sungai_m ?? '-'} m`
            ]);
            new maplibregl.Popup().setLngLat(e.lngLat).setDOMContent(node).addTo(map);
        });

        map.on('click', 'historis-circle', (e) => {
            const p = e.features?.[0]?.properties;
            if (!p) return;
            const node = createSafePopupNode(`Historis: ${p.desa} (${p.kecamatan})`, [
                `Jumlah catatan: ${p.jumlah_kejadian} kejadian (${p.tgl_pertama} s.d. ${p.tgl_terakhir})`,
                `Sumber: ${p.sumber}`
            ]);
            new maplibregl.Popup().setLngLat(e.lngLat).setDOMContent(node).addTo(map);
        });

        map.on('mouseenter', 'desa-fill', () => map.getCanvas().style.cursor = 'pointer');
        map.on('mouseleave', 'desa-fill', () => map.getCanvas().style.cursor = '');

        // Toggle Layer Controls
        document.getElementById('toggle-raster')?.addEventListener('change', (ev) => {
            const on = ev.target.checked;
            map.setLayoutProperty('kerawanan-raster', 'visibility', on ? 'visible' : 'none');
            map.setPaintProperty('desa-fill', 'fill-opacity', on ? 0.14 : 0.45);
        });
        document.getElementById('toggle-kerawanan')?.addEventListener('change', (ev) => {
            const vis = ev.target.checked ? 'visible' : 'none';
            map.setLayoutProperty('desa-fill', 'visibility', vis);
            map.setLayoutProperty('desa-outline', 'visibility', vis);
        });
        document.getElementById('toggle-sungai')?.addEventListener('change', (ev) => {
            map.setLayoutProperty('sungai-line', 'visibility', ev.target.checked ? 'visible' : 'none');
        });
        document.getElementById('toggle-historis')?.addEventListener('change', (ev) => {
            map.setLayoutProperty('historis-circle', 'visibility', ev.target.checked ? 'visible' : 'none');
        });
        document.getElementById('toggle-aktual')?.addEventListener('change', (ev) => {
            actualMarkers.forEach(m => m.getElement().style.display = ev.target.checked ? 'block' : 'none');
        });
        document.getElementById('toggle-posko')?.addEventListener('change', (ev) => {
            postMarkers.forEach(m => m.getElement().style.display = ev.target.checked ? 'block' : 'none');
        });

        // 4. Marker Banjir Aktual Terverifikasi (Koordinat dibulatkan & bebas XSS) & Posko
        try {
            const res = await fetch("{{ route('public.map-data') }}");
            const data = await res.json();

            data.verified_reports.forEach(r => {
                const node = createSafePopupNode(`Banjir Terverifikasi · ${r.village_name}`, [
                    `Tinggi air: ${r.water_level_label}`,
                    `Kode: ${r.report_code} (titik dibulatkan untuk privasi pelapor)`
                ]);
                const mk = new maplibregl.Marker({ color: '#DC2626' })
                    .setLngLat([r.longitude, r.latitude])
                    .setPopup(new maplibregl.Popup().setDOMContent(node))
                    .addTo(map);
                actualMarkers.push(mk);
            });

            data.evacuation_posts.forEach(p => {
                const node = createSafePopupNode(`Posko: ${p.name}`, [
                    `Desa ${p.village_name}`,
                    `Status: ${p.status} (${p.occupancy}/${p.capacity} jiwa)`
                ]);
                const mk = new maplibregl.Marker({ color: '#0284C7' })
                    .setLngLat([p.longitude, p.latitude])
                    .setPopup(new maplibregl.Popup().setDOMContent(node))
                    .addTo(map);
                postMarkers.push(mk);
            });
        } catch (err) {
            console.warn('Gagal memuat data API peta publik:', err);
        }
    });
});
</script>
@endpush
