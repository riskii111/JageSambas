@extends('layouts.app')

@section('title', 'Peta Publik JageSambas — Kab. Sambas')

@push('head')
<link href="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.css" rel="stylesheet" />
<script src="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.js"></script>
@endpush

@section('content')
<div class="max-w-7xl mx-auto px-4 py-5 space-y-4">
    <!-- Filter Wilayah & Aksi Cepat -->
    <form method="GET" action="{{ route('public.map') }}" class="bg-white border border-slate-200 rounded-2xl p-3.5 flex flex-wrap items-center gap-3 shadow-sm">
        <select name="district_id" onchange="this.form.submit()" class="px-3 py-2 rounded-xl border border-slate-300 text-sm bg-slate-50 font-semibold">
            <option value="">Semua Kecamatan</option>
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

        <div class="ml-auto flex items-center gap-2">
            @if($publishedModel)
                <span class="hidden sm:inline-flex px-3 py-1.5 rounded-full bg-[#F2F8F4] border border-[#C6DACB] text-xs font-bold text-[#1B6B3A]">
                    Layer Aktif: {{ $publishedModel->version }} ({{ $publishedModel->algorithm }})
                </span>
            @endif
            <a href="{{ auth()->check() && auth()->user()->isWarga() ? route('warga.lapor') : route('login') }}"
               class="px-4 py-2 rounded-xl bg-[#1B6B3A] text-white text-sm font-bold shadow-sm hover:bg-[#14532D]">
                + Lapor Banjir
            </a>
        </div>
    </form>

    <!-- Peta Interaktif + Panel 4 Kartu Info Desa Terpisah -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="lg:col-span-2 bg-white border border-slate-200 rounded-2xl overflow-hidden shadow-sm relative min-h-[460px]">
            <div id="public-map" class="w-full h-[480px]"></div>
            <div class="p-3 border-t border-slate-200 bg-slate-50 flex flex-wrap gap-4 text-xs font-semibold text-slate-600">
                <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-red-600 inline-block"></span> Titik Banjir Aktual (Terverifikasi)</span>
                <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-sky-600 inline-block"></span> Posko Evakuasi</span>
                <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-sm bg-amber-300 inline-block"></span> Zona Kerawanan Spasial (ML — terpisah dari kejadian aktual)</span>
            </div>
        </div>

        <aside class="bg-white border border-slate-200 rounded-2xl p-4 shadow-sm space-y-3">
            @if($selectedVillage)
                <div class="border-b border-slate-100 pb-3">
                    <p class="text-xs font-bold uppercase tracking-wide text-slate-400">Detail Wilayah Desa</p>
                    <h1 class="text-xl font-extrabold text-slate-900">Desa {{ $selectedVillage->name }}</h1>
                    <p class="text-xs text-slate-500">Kecamatan {{ $selectedVillage->district?->name }}, Kab. Sambas</p>
                </div>

                <!-- 1. Kerawanan Spasial ML -->
                <div class="p-3 rounded-xl border border-slate-200 bg-slate-50">
                    <p class="text-xs font-bold text-slate-500">1. Kerawanan Spasial (ML)</p>
                    <p class="text-base font-extrabold text-slate-900 mt-1 capitalize">{{ $selectedVillage->susceptibility_level }}</p>
                    <p class="text-xs text-slate-500 mt-0.5">Menunjukkan kerawanan relatif wilayah, bukan kejadian banjir berlangsung.</p>
                </div>

                <!-- 2. Kondisi Harian (BMKG & BIG) -->
                <div class="p-3 rounded-xl border border-slate-200 bg-slate-50">
                    <p class="text-xs font-bold text-slate-500">2. Kondisi Harian (BMKG &amp; BIG)</p>
                    <p class="text-sm font-bold text-slate-800 mt-1">Cuaca: {{ $selectedVillage->weather_summary ?? 'Informasi belum tersedia' }}</p>
                    <p class="text-xs text-slate-600 mt-0.5">
                        Pasang Surut: {{ $selectedVillage->is_coastal ? ($selectedVillage->tide_summary ?? 'Informasi belum tersedia') : 'Tidak relevan (wilayah daratan)' }}
                    </p>
                </div>

                <!-- 3. Kejadian Aktual Terverifikasi -->
                <div class="p-3 rounded-xl border border-slate-200 bg-slate-50">
                    <p class="text-xs font-bold text-slate-500">3. Kejadian Terverifikasi</p>
                    <p class="text-base font-extrabold text-red-700 mt-1">{{ $verifiedReportsCount }} Laporan Aktif</p>
                    <p class="text-xs text-slate-500 mt-0.5">Identitas pelapor disembunyikan dari publik.</p>
                </div>

                <!-- 4. Status Siaga Resmi BPBD -->
                <div class="p-3 rounded-xl border border-[#C6DACB] bg-[#F2F8F4]">
                    <p class="text-xs font-bold text-[#1B6B3A]">4. Status Resmi BPBD</p>
                    <p class="text-base font-extrabold text-slate-900 mt-1 uppercase">{{ $selectedVillage->official_alert_status }}</p>
                    <p class="text-xs text-slate-600 mt-0.5">Ditetapkan manual oleh BPBD Kabupaten Sambas.</p>
                </div>

                <!-- Posko Evakuasi Terdaftar -->
                <div class="p-3 rounded-xl bg-sky-600 text-white">
                    <p class="text-xs font-bold uppercase opacity-90">Posko Evakuasi Desa</p>
                    @forelse($activePosts as $post)
                        <p class="text-sm font-bold mt-1">{{ $post->name }} ({{ ucfirst($post->status) }} · {{ $post->occupancy }}/{{ $post->capacity }})</p>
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

    try {
        const res = await fetch("{{ route('public.map-data') }}");
        const data = await res.json();

        data.verified_reports.forEach(r => {
            new maplibregl.Marker({ color: '#DC2626' })
                .setLngLat([r.longitude, r.latitude])
                .setPopup(new maplibregl.Popup().setHTML(
                    `<strong>${r.village_name}</strong><br>${r.water_level_label}<br><small>${r.description}</small>`
                ))
                .addTo(map);
        });

        data.evacuation_posts.forEach(p => {
            new maplibregl.Marker({ color: '#0284C7' })
                .setLngLat([p.longitude, p.latitude])
                .setPopup(new maplibregl.Popup().setHTML(
                    `<strong>Posko: ${p.name}</strong><br>Status: ${p.status} (${p.occupancy}/${p.capacity})`
                ))
                .addTo(map);
        });
    } catch (e) {
        console.warn('Gagal memuat data peta publik:', e);
    }
});
</script>
@endpush
