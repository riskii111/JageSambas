@extends('layouts.app')

@section('title', 'Peta Publik JageSambas — Kab. Sambas')

@push('head')
<link href="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.css" rel="stylesheet" />
<script src="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.js"></script>
@endpush

@section('content')
<div class="max-w-7xl mx-auto px-4 py-5 space-y-4">
    <!-- Filter Wilayah & Layer Toggle -->
    <div class="bg-white border border-slate-200 rounded-2xl p-3.5 shadow-sm space-y-3">
        <form method="GET" action="{{ route('public.map') }}" class="flex flex-wrap items-center gap-3">
            <select name="district_id" onchange="this.form.submit()" class="px-3 py-2 rounded-xl border border-slate-300 text-sm bg-slate-50 font-semibold">
                <option value="">Semua Kecamatan (19)</option>
                @foreach($districts as $district)
                    <option value="{{ $district->id }}" @selected(request('district_id') == $district->id)>
                        Kec. {{ $district->name }}
                    </option>
                @endforeach
            </select>

            <select name="village_id" onchange="this.form.submit()" class="px-3 py-2 rounded-xl border border-slate-300 text-sm bg-slate-50 font-semibold">
                @foreach($villages as $village)
                    <option value="{{ $village->id }}" @selected($selectedVillage && $selectedVillage->id === $village->id)>
                        Desa {{ $village->name }}
                    </option>
                @endforeach
            </select>

            <div class="ml-auto flex flex-wrap items-center gap-2">
                @if($publishedModel)
                    <span class="hidden sm:inline-flex px-3 py-1.5 rounded-full bg-[#F2F8F4] border border-[#C6DACB] text-xs font-bold text-[#1B6B3A]">
                        Layer Aktif: {{ $publishedModel->version }}
                    </span>
                @endif
                <a href="{{ auth()->check() && auth()->user()->isWarga() ? route('warga.lapor') : route('login') }}"
                   class="px-4 py-2 rounded-xl bg-[#1B6B3A] text-white text-sm font-bold shadow-sm hover:bg-[#14532D]">
                    + Lapor Banjir
                </a>
            </div>
        </form>

        <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-slate-100 text-xs font-bold">
            <span class="text-slate-500 mr-1">Lapisan Peta:</span>
            <label class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-rose-50 text-rose-800 cursor-pointer">
                <input type="checkbox" id="toggle-raster" checked class="accent-rose-600"> Raster ~120m (Air Di-mask)
            </label>
            <label class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#E4F0E7] text-[#1B6B3A] cursor-pointer">
                <input type="checkbox" id="toggle-kerawanan" checked class="accent-[#1B6B3A]"> Poligon 193 Desa
            </label>
            <label class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-slate-100 text-slate-700 cursor-pointer">
                <input type="checkbox" id="toggle-sungai" checked class="accent-sky-600"> Jaringan Sungai
            </label>
            <label class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-50 text-amber-800 cursor-pointer">
                <input type="checkbox" id="toggle-historis" class="accent-amber-600"> Titik Historis Groundsource
            </label>
            <label class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-red-50 text-red-700 cursor-pointer">
                <input type="checkbox" id="toggle-aktual" checked class="accent-red-600"> Banjir Aktual (Terverifikasi)
            </label>
            <label class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-sky-50 text-sky-700 cursor-pointer">
                <input type="checkbox" id="toggle-posko" checked class="accent-sky-600"> Posko Evakuasi
            </label>
        </div>
    </div>

    <!-- Peta Interaktif + Panel 4 Kartu Info Desa Terpisah -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="lg:col-span-2 bg-white border border-slate-200 rounded-2xl overflow-hidden shadow-sm flex flex-col">
            <div id="public-map" class="w-full h-[520px]"></div>
            <div class="p-3 border-t border-slate-200 bg-slate-50 flex flex-wrap gap-x-4 gap-y-1.5 text-xs font-semibold text-slate-600">
                <span class="font-bold text-slate-800">Kerawanan Relatif (Kuantil Piksel):</span>
                <span class="flex items-center gap-1"><span class="w-3 h-3 rounded-sm bg-emerald-500/70 inline-block"></span> Relatif Rendah (33% Bawah)</span>
                <span class="flex items-center gap-1"><span class="w-3 h-3 rounded-sm bg-amber-400/80 inline-block"></span> Relatif Sedang (33% Tengah)</span>
                <span class="flex items-center gap-1"><span class="w-3 h-3 rounded-sm bg-red-500/75 inline-block"></span> Relatif Tinggi (33% Atas)</span>
                <span class="flex items-center gap-1"><span class="w-3 h-3 rounded-sm bg-slate-400/70 inline-block"></span> Belum dianalisis</span>
                <span class="text-slate-300">|</span>
                <span class="flex items-center gap-1"><span class="w-3 h-3 rounded-full bg-red-600 inline-block"></span> Kejadian Aktual (~1 km)</span>
                <span class="flex items-center gap-1"><span class="w-3 h-3 rounded-full bg-sky-600 inline-block"></span> Posko</span>
            </div>
        </div>

        <aside class="bg-white border border-slate-200 rounded-2xl p-4 shadow-sm space-y-3">
            @if($selectedVillage)
                <div class="border-b border-slate-100 pb-3">
                    <p class="text-xs font-bold uppercase tracking-wide text-slate-400">Detail Wilayah Desa</p>
                    <h1 class="text-xl font-extrabold text-[#042F4F]">Desa {{ $selectedVillage->name }}</h1>
                    <p class="text-xs text-slate-500">Kecamatan {{ $selectedVillage->district?->name }}, Kab. Sambas</p>
                </div>

                <!-- 1. Kerawanan Spasial ML -->
                <div class="p-3 rounded-xl border border-slate-200 bg-slate-50">
                    <p class="text-xs font-bold text-slate-500">1. Kerawanan Spasial (ML)</p>
                    <p class="text-base font-extrabold text-slate-900 mt-1 capitalize">
                        {{ $selectedVillage->susceptibility_level ?? 'Belum dianalisis' }}
                        @if($selectedVillage->susceptibility_score !== null)
                            <span class="text-xs font-semibold text-slate-500">(Skor {{ number_format($selectedVillage->susceptibility_score, 2) }})</span>
                        @endif
                    </p>
                    <p class="text-xs text-slate-600 mt-0.5">
                        Area Kelas Tinggi: {{ $selectedVillage->high_risk_area_pct !== null ? number_format($selectedVillage->high_risk_area_pct, 1) . '%' : '-' }}
                        · Elevasi: {{ $selectedVillage->elevasi_m !== null ? $selectedVillage->elevasi_m . ' mdpl' : '-' }}
                        · Sungai: {{ $selectedVillage->jarak_sungai_m !== null ? number_format($selectedVillage->jarak_sungai_m, 0) . ' m' : '-' }}
                    </p>
                </div>

                <!-- 2. Kondisi Harian (BMKG & Pasut) -->
                <div class="p-3 rounded-xl border border-slate-200 bg-slate-50">
                    <p class="text-xs font-bold text-slate-500">2. Kondisi Harian (BMKG &amp; Pesisir)</p>
                    @if($selectedVillage->latestWeather)
                        <p class="text-sm font-bold text-slate-800 mt-1">
                            {{ $selectedVillage->latestWeather->weather_condition }} · Hujan {{ $selectedVillage->latestWeather->rainfall_mm }} mm
                        </p>
                        <p class="text-[11px] text-slate-500 mt-0.5">
                            Sumber: {{ $selectedVillage->latestWeather->source }} · Diambil {{ $selectedVillage->latestWeather->fetched_at?->format('d M H:i') }}
                        </p>
                    @else
                        <p class="text-sm font-bold text-slate-600 mt-1">Informasi cuaca belum tersedia</p>
                    @endif
                    <p class="text-xs text-slate-600 mt-1">
                        Pasut: {{ $selectedVillage->is_coastal ? 'Wilayah pesisir/muara (pantau Ina-Tide BIG Pemangkat)' : 'Tidak relevan (wilayah daratan/hulu)' }}
                    </p>
                </div>

                <!-- 3. Matriks Kewaspadaan Sistem (Bab 3.3) & Kejadian Aktual -->
                <div class="p-3 rounded-xl border border-amber-200 bg-amber-50/70">
                    <p class="text-xs font-bold text-amber-800">3. Indikator Sistem (Bab 3.3) &amp; Kejadian Aktual</p>
                    <p class="text-sm font-extrabold text-slate-900 mt-1">{{ $systemAlert['label'] ?? 'Informasi Belum Tersedia' }}</p>
                    <p class="text-xs text-slate-600 mt-0.5">{{ $systemAlert['reason'] ?? '' }}</p>
                    <p class="text-xs font-bold text-red-700 mt-1">Laporan Terverifikasi Aktif: {{ $verifiedReportsCount }}</p>
                </div>

                <!-- 4. Status Siaga Resmi BPBD -->
                <div class="p-3 rounded-xl border border-[#C6DACB] bg-[#F2F8F4]">
                    <p class="text-xs font-bold text-[#1B6B3A]">4. Status Resmi BPBD</p>
                    <p class="text-base font-extrabold text-slate-900 mt-1 uppercase">{{ $selectedVillage->official_alert_status }}</p>
                    <p class="text-xs text-slate-600 mt-0.5">Kewenangan manual BPBD (terpisah dari indikator otomatis sistem).</p>
                </div>

                <!-- Posko Evakuasi Terdaftar -->
                <div class="p-3 rounded-xl bg-sky-600 text-white">
                    <p class="text-xs font-bold uppercase opacity-90">Posko / Kandidat Evakuasi Desa</p>
                    @forelse($activePosts as $post)
                        <p class="text-xs font-bold mt-1">{{ $post->name }} ({{ ucfirst($post->status) }})</p>
                    @empty
                        <p class="text-xs mt-1 opacity-90">Belum ada posko terdaftar di desa ini.</p>
                    @endforelse
                </div>
            @endif
        </aside>
    </div>
</div>
@endsection

@push('scripts')
<script>
// Helper DOM aman untuk mencegah injeksi script XSS pada popup MapLibre
function createSafePopupNode(title, lines) {
    const wrap = document.createElement('div');
    wrap.className = 'text-xs space-y-1 max-w-[230px]';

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
        zoom: {{ $selectedVillage ? 11.2 : 9.3 }}
    });

    map.addControl(new maplibregl.NavigationControl(), 'top-right');

    const actualMarkers = [];
    const postMarkers = [];

    map.on('load', async () => {
        // 1A. Layer Raster Grid 30m (Badan Air WorldCover 80 & Laut di-mask transparan)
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
                'raster-opacity': 0.85,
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
                'line-width': 0.7,
                'line-opacity': 0.65
            }
        });

        // 2. Layer Sungai Utama HydroRIVERS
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
                'line-width': ['interpolate', ['linear'], ['get', 'orde'], 1, 0.8, 5, 2.8],
                'line-opacity': 0.75
            }
        });

        // 3. Layer Titik Historis Groundsource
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
                'circle-color': '#D97706',
                'circle-stroke-width': 1.5,
                'circle-stroke-color': '#FFFFFF'
            }
        });

        // Popup aman saat klik poligon desa
        map.on('click', 'desa-fill', (e) => {
            const p = e.features?.[0]?.properties;
            if (!p) return;
            const levelText = p.susceptibility_level ? p.susceptibility_level.toUpperCase() : 'Belum dianalisis';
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
            map.setPaintProperty('desa-fill', 'fill-opacity', on ? 0.14 : 0.42);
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
