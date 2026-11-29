@extends('layouts.app')

@section('title', 'Peta Publik JageSambas — Kab. Sambas')

@push('head')
<link href="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.css" rel="stylesheet" />
<script src="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.js"></script>
@endpush

@section('content')
<div class="flex-1 flex flex-col">
    <!-- Single-Line 56px Top Toolbar (Tidak turun jadi 2 baris berantakan di layar laptop) -->
    <header class="bg-white border-b border-slate-200 px-3 sm:px-4 h-14 flex items-center justify-between gap-2 z-20 overflow-x-auto no-scrollbar">
        <!-- Kiri: Brand + Pemilih Desa & Kecamatan Terpadu -->
        <form method="GET" action="{{ route('public.map') }}" class="flex items-center gap-2 shrink-0">
            <a href="{{ route('public.map') }}" class="flex items-center gap-2 pr-1">
                <img src="{{ asset('images/logo-jagesambas.png') }}" alt="JageSambas" class="w-7 h-7 object-contain">
                <span class="font-bold text-sm text-slate-900 tracking-tight">JageSambas</span>
            </a>

            <div class="flex items-center rounded-lg border border-slate-200 bg-slate-50 divide-x divide-slate-200">
                <div class="relative flex items-center">
                    <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <select name="village_id" onchange="this.form.submit()" aria-label="Pilih Desa"
                            class="pl-7 pr-2 py-1.5 bg-transparent text-xs font-medium text-slate-700 focus:outline-none max-w-[190px] truncate">
                        @foreach($villages as $village)
                            <option value="{{ $village->id }}" @selected($selectedVillage && $selectedVillage->id === $village->id)>
                                Desa {{ $village->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <select name="district_id" onchange="this.form.submit()" aria-label="Pilih Kecamatan"
                        class="px-2.5 py-1.5 bg-transparent text-xs font-medium text-slate-600 focus:outline-none max-w-[155px] truncate">
                    <option value="">Semua Kec. (19)</option>
                    @foreach($districts as $district)
                        <option value="{{ $district->id }}" @selected(request('district_id') == $district->id)>
                            Kec. {{ $district->name }}
                        </option>
                    @endforeach
                </select>
            </div>
        </form>

        <!-- Tengah: Segmented Layer Control Rapi (1 Baris) -->
        <div class="flex items-center gap-1 bg-slate-100 p-1 rounded-lg border border-slate-200/80 text-[11px] font-semibold shrink-0">
            <label class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md cursor-pointer select-none transition has-[:checked]:bg-white has-[:checked]:text-slate-900 has-[:checked]:shadow-sm text-slate-600">
                <input type="checkbox" id="toggle-kerawanan" checked class="sr-only">
                <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                <span>Kerawanan ML</span>
            </label>
            <label class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md cursor-pointer select-none transition has-[:checked]:bg-white has-[:checked]:text-slate-900 has-[:checked]:shadow-sm text-slate-600">
                <input type="checkbox" id="toggle-raster" checked class="sr-only">
                <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                <span>Raster ~120m</span>
            </label>
            <label class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md cursor-pointer select-none transition has-[:checked]:bg-white has-[:checked]:text-slate-900 has-[:checked]:shadow-sm text-slate-600">
                <input type="checkbox" id="toggle-aktual" checked class="sr-only">
                <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
                <span>Banjir Aktual</span>
            </label>
            <label class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md cursor-pointer select-none transition has-[:checked]:bg-white has-[:checked]:text-slate-900 has-[:checked]:shadow-sm text-slate-600">
                <input type="checkbox" id="toggle-posko" checked class="sr-only">
                <span class="w-2 h-2 rounded-full bg-sky-600"></span>
                <span>Posko</span>
            </label>
            <label class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md cursor-pointer select-none transition has-[:checked]:bg-white has-[:checked]:text-slate-900 has-[:checked]:shadow-sm text-slate-600">
                <input type="checkbox" id="toggle-sungai" checked class="sr-only">
                <span class="w-2 h-2 rounded-full bg-cyan-500"></span>
                <span>Sungai</span>
            </label>
            <label class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md cursor-pointer select-none transition has-[:checked]:bg-white has-[:checked]:text-slate-900 has-[:checked]:shadow-sm text-slate-600">
                <input type="checkbox" id="toggle-historis" class="sr-only">
                <span class="w-2 h-2 rounded-full bg-slate-700"></span>
                <span>Historis</span>
            </label>
        </div>

        <!-- Kanan: Tombol Lapor Banjir & Masuk -->
        <div class="flex items-center gap-1.5 shrink-0">
            <a href="{{ auth()->check() && auth()->user()->isWarga() ? route('warga.lapor') : route('login') }}"
               class="px-3 py-1.5 rounded-lg bg-[#1B6B3A] text-white text-xs font-semibold hover:bg-[#14532D] transition">
                Lapor Banjir
            </a>
            @auth
                @if(auth()->user()->isAdminBpbd())
                    <a href="{{ route('bpbd.dashboard') }}" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50">
                        Panel BPBD
                    </a>
                @elseif(auth()->user()->isOperatorDesa())
                    <a href="{{ route('desa.verifikasi') }}" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50">
                        Panel Desa
                    </a>
                @else
                    <a href="{{ route('warga.laporan-saya') }}" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50">
                        Laporan Saya
                    </a>
                @endif
            @else
                <a href="{{ route('login') }}" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50">
                    Masuk
                </a>
            @endauth
        </div>
    </header>

    <!-- Kanvas Peta Penuh dengan Floating Legend & Inspector Panel -->
    <div class="relative flex-1 w-full bg-slate-100 overflow-hidden" style="min-height: 580px; height: calc(100vh - 96px);">
        <div id="public-map" class="w-full h-full" style="width: 100%; height: calc(100vh - 96px); min-height: 580px;"></div>

        <!-- Floating Legend (Kiri Bawah) -->
        <div class="hidden sm:block absolute bottom-4 left-4 z-10 bg-white/95 backdrop-blur-sm border border-slate-200 rounded-xl p-3.5 shadow-md max-w-md">
            <div class="grid grid-cols-2 gap-4 text-[11px]">
                <div class="space-y-1.5">
                    <p class="font-bold text-slate-800">Zona Kerawanan (ML)</p>
                    <div class="flex items-center gap-2 text-slate-600">
                        <span class="w-3 h-3 rounded-sm bg-emerald-500/80 inline-block"></span>
                        <span>Rendah (Kuantil Bawah)</span>
                    </div>
                    <div class="flex items-center gap-2 text-slate-600">
                        <span class="w-3 h-3 rounded-sm bg-amber-400/90 inline-block"></span>
                        <span>Sedang (Kuantil Tengah)</span>
                    </div>
                    <div class="flex items-center gap-2 text-slate-600">
                        <span class="w-3 h-3 rounded-sm bg-red-500/85 inline-block"></span>
                        <span>Tinggi (Kuantil Atas)</span>
                    </div>
                    <div class="flex items-center gap-2 text-slate-500">
                        <span class="w-3 h-3 rounded-sm bg-slate-400/70 inline-block"></span>
                        <span>Belum dianalisis</span>
                    </div>
                </div>

                <div class="space-y-1.5 border-l border-slate-200 pl-3.5">
                    <p class="font-bold text-slate-800">Banjir Aktual (Terverifikasi)</p>
                    <div class="flex items-center gap-2 text-slate-600">
                        <span class="w-3 h-3 rounded-full bg-red-600 inline-block"></span>
                        <span>Titik Banjir (~1 km)</span>
                    </div>
                    <div class="flex items-center gap-2 text-slate-600">
                        <span class="w-3 h-3 rounded-full bg-sky-600 inline-block"></span>
                        <span>Posko Evakuasi</span>
                    </div>
                    <div class="flex items-center gap-2 text-slate-600">
                        <span class="w-3 h-0.5 bg-sky-600 inline-block"></span>
                        <span>Sungai HydroRIVERS</span>
                    </div>
                    @if($publishedModel)
                        <p class="text-[10px] font-mono-num text-slate-500 pt-0.5">
                            Layer: {{ $publishedModel->version }}
                        </p>
                    @endif
                </div>
            </div>
        </div>

        <!-- Floating Village Inspector Panel (Kanan) -->
        @if($selectedVillage)
        @php
            $lvl = $selectedVillage->susceptibility_level;
            $lvlBadge = match($lvl) {
                'tinggi' => 'bg-rose-50 text-rose-700 border-rose-200',
                'sedang' => 'bg-amber-50 text-amber-800 border-amber-200',
                'rendah' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                default => 'bg-slate-100 text-slate-600 border-slate-200',
            };
            $effectiveWeather = $selectedVillage->relationLoaded('latestWeather') ? $selectedVillage->latestWeather : $selectedVillage->effectiveWeather();
            $offStatus = $selectedVillage->official_alert_status;
            $offBadge = match($offStatus) {
                'awas' => 'bg-red-600 text-white',
                'siaga' => 'bg-orange-500 text-white',
                'waspada' => 'bg-amber-400 text-slate-900',
                default => 'bg-emerald-50 text-[#1B6B3A] border border-emerald-200',
            };
        @endphp
        <aside id="village-detail-panel"
               class="lg:absolute lg:top-3.5 lg:right-3.5 lg:bottom-3.5 lg:w-[320px] z-10 bg-white/95 backdrop-blur-sm border border-slate-200 lg:rounded-xl p-3.5 shadow-lg overflow-y-auto space-y-2.5">
            <div class="flex items-start justify-between gap-2 pb-2 border-b border-slate-100">
                <div>
                    <h1 class="text-base font-bold text-slate-900 leading-tight">Desa {{ $selectedVillage->name }}</h1>
                    <p class="text-[11px] text-slate-500 mt-0.5">Kecamatan {{ $selectedVillage->district?->name }} · Kab. Sambas</p>
                </div>
                <button type="button" onclick="document.getElementById('village-detail-panel').classList.toggle('hidden')"
                        class="hidden lg:inline-flex w-6 h-6 rounded-md hover:bg-slate-100 items-center justify-center text-slate-400 hover:text-slate-700"
                        title="Tutup panel">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <!-- 1. Kerawanan Spasial ML -->
            <div class="p-3 rounded-lg border border-slate-200 bg-white space-y-1.5">
                <div class="flex items-center justify-between">
                    <p class="text-[11px] font-semibold text-slate-500">Kerawanan Spasial ML</p>
                    @if($selectedVillage->susceptibility_score !== null)
                        <span class="text-[11px] font-mono-num text-slate-500">Skor {{ number_format($selectedVillage->susceptibility_score, 2) }}</span>
                    @endif
                </div>
                <div class="flex items-center justify-between gap-2">
                    <span class="px-2.5 py-0.5 rounded-md text-xs font-semibold border capitalize {{ $lvlBadge }}">
                        {{ $lvl ? ucfirst($lvl) : 'Belum dianalisis' }}
                    </span>
                    @if($selectedVillage->high_risk_area_pct !== null)
                        <span class="text-[11px] font-mono-num text-slate-500">{{ number_format($selectedVillage->high_risk_area_pct, 1) }}% area tinggi</span>
                    @endif
                </div>
                <p class="text-[11px] text-slate-500 tabular-nums">
                    Elevasi {{ $selectedVillage->elevasi_m !== null ? $selectedVillage->elevasi_m . ' mdpl' : '-' }}
                    · {{ $selectedVillage->jarak_sungai_m !== null ? number_format($selectedVillage->jarak_sungai_m, 0) . ' m dari sungai' : '-' }}
                </p>
            </div>

            <!-- 2. Kondisi Harian (BMKG & Pasut BIG) -->
            <div class="p-3 rounded-lg border border-slate-200 bg-white space-y-1.5">
                <p class="text-[11px] font-semibold text-slate-500">Kondisi Harian</p>
                <div class="flex items-center gap-2 text-xs font-semibold text-slate-800">
                    <svg class="w-4 h-4 text-sky-600 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 15a4 4 0 004 4h9a5 5 0 10-.1-9.999 5.002 5.002 0 10-9.78 2.096A4.001 4.001 0 003 15z"/></svg>
                    @if($effectiveWeather)
                        <span>{{ $effectiveWeather->weather_condition }} · {{ $effectiveWeather->rainfall_mm }} mm (BMKG)</span>
                    @else
                        <span class="text-slate-500">Informasi cuaca belum tersedia</span>
                    @endif
                </div>
                <div class="flex items-center gap-2 text-[11px] text-slate-600">
                    <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 17c3-2 6-2 9 0s6 2 9 0M3 12c3-2 6-2 9 0s6 2 9 0"/></svg>
                    <span>{{ $selectedVillage->is_coastal ? 'Pesisir/Muara (Pantau Pasut BIG)' : 'Daratan/Hulu (Non-pesisir)' }}</span>
                </div>
            </div>

            <!-- 3. Kejadian Terverifikasi & Indikator Sistem (Bab 3.3) -->
            <div class="p-3 rounded-lg border border-slate-200 bg-white space-y-1.5">
                <p class="text-[11px] font-semibold text-slate-500">Kejadian Terverifikasi</p>
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4 text-[#1B6B3A] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span class="text-xs font-bold text-slate-900 tabular-nums">{{ $verifiedReportsCount }} Laporan Aktif</span>
                </div>
                <div class="pt-1.5 border-t border-slate-100">
                    <p class="text-[11px] font-semibold text-slate-700">Indikator Sistem: <span class="text-amber-800">{{ $systemAlert['label'] ?? 'Informasi Belum Tersedia' }}</span></p>
                    <p class="text-[11px] text-slate-500 leading-snug mt-0.5">{{ $systemAlert['reason'] ?? '' }}</p>
                </div>
            </div>

            <!-- 4. Status Resmi BPBD -->
            <div class="p-3 rounded-lg border border-slate-200 bg-white space-y-1.5">
                <div class="flex items-center justify-between">
                    <p class="text-[11px] font-semibold text-slate-500">Status Resmi BPBD</p>
                    <span class="inline-block px-2.5 py-0.5 rounded-md text-xs font-bold capitalize {{ $offBadge }}">
                        {{ $offStatus }}
                    </span>
                </div>
                <p class="text-[11px] text-slate-500">Wewenang manual Pusdalops BPBD Kab. Sambas.</p>
            </div>

            <!-- Posko Evakuasi -->
            <div class="p-3 rounded-lg bg-slate-50 border border-slate-200 space-y-1">
                <p class="text-[11px] font-semibold text-slate-700">Posko Evakuasi Desa</p>
                @forelse($activePosts as $post)
                    <p class="text-xs font-semibold text-slate-900">{{ $post->name }} <span class="text-[11px] font-normal text-slate-500">({{ ucfirst($post->status) }} · {{ $post->occupancy }}/{{ $post->capacity }} jiwa)</span></p>
                @empty
                    <p class="text-[11px] text-slate-500">Belum ada posko aktif di desa ini.</p>
                @endforelse
            </div>
        </aside>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
function createSafePopupNode(title, lines) {
    const wrap = document.createElement('div');
    wrap.className = 'text-xs space-y-1 max-w-[230px] p-0.5';

    const strong = document.createElement('strong');
    strong.className = 'block text-slate-900 font-bold';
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
        map.resize();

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
                'raster-opacity': 0.80,
                'raster-resampling': 'nearest'
            }
        });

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
                'circle-radius': 5,
                'circle-color': '#0F172A',
                'circle-stroke-width': 2,
                'circle-stroke-color': '#FFFFFF'
            }
        });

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
                `Catatan: ${p.jumlah_kejadian} kejadian (${p.tgl_pertama} s.d. ${p.tgl_terakhir})`,
                `Sumber: ${p.sumber}`
            ]);
            new maplibregl.Popup().setLngLat(e.lngLat).setDOMContent(node).addTo(map);
        });

        map.on('mouseenter', 'desa-fill', () => map.getCanvas().style.cursor = 'pointer');
        map.on('mouseleave', 'desa-fill', () => map.getCanvas().style.cursor = '');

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

        try {
            const res = await fetch("{{ route('public.map-data') }}");
            const data = await res.json();

            data.verified_reports.forEach(r => {
                const node = createSafePopupNode(`Banjir Terverifikasi · ${r.village_name}`, [
                    `Tinggi air: ${r.water_level_label}`,
                    `Kode: ${r.report_code} (koordinat dibulatkan ~1 km)`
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
