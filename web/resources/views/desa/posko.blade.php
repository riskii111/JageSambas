@extends('layouts.app')

@section('content')
@php
    $totalCap = $posts->sum('capacity');
    $totalOcc = $posts->sum('occupancy');
    $occPct = $totalCap > 0 ? round(($totalOcc / $totalCap) * 100) : 0;
@endphp

<div class="p-4 lg:p-6 max-w-7xl mx-auto space-y-5">
    {{-- Header --}}
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm flex flex-wrap items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-emerald-50 text-[#1B5E37] border border-emerald-200">
                    Manajemen Posko & Rute Evakuasi
                </span>
                <span class="text-xs text-slate-500">
                    Desa {{ $village->name }} · Kec. {{ $village->district?->name ?? '-' }} ({{ $village->code_adm4 }})
                </span>
            </div>
            <h1 class="text-xl font-bold text-slate-900 mt-1">Kapasitas Posko Pengungsian & Titik Evakuasi Desa</h1>
            <p class="text-xs text-slate-500 mt-0.5">
                Perbarui jumlah pengungsi aktual, status operasional posko, dan titik koordinat posko Desa {{ $village->name }}.
            </p>
        </div>

        <div class="flex items-center gap-3 text-xs">
            <div class="px-3.5 py-2 rounded-lg bg-slate-50 border border-slate-200">
                <span class="text-[10px] uppercase font-bold text-slate-400 block">Posko Terdaftar</span>
                <span class="text-base font-bold font-mono-num text-slate-900">{{ $posts->count() }} Unit</span>
            </div>
            <div class="px-3.5 py-2 rounded-lg bg-emerald-50 border border-emerald-200">
                <span class="text-[10px] uppercase font-bold text-emerald-700 block">Terisi / Kapasitas</span>
                <span class="text-base font-bold font-mono-num text-[#1B5E37]">{{ $totalOcc }} / {{ $totalCap }} Jiwa ({{ $occPct }}%)</span>
            </div>
        </div>
    </div>

    {{-- Main Grid: Left Map + Add Form, Right Active Posts List --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        {{-- Left Column: Interactive Map & Create Post Form --}}
        <div class="lg:col-span-5 space-y-5">
            {{-- Map Card --}}
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-700">Peta Sebaran Posko Desa {{ $village->name }}</span>
                    <span class="text-[11px] text-slate-500">Klik peta untuk isi koordinat</span>
                </div>
                <div id="posko-desa-map" style="width: 100%; height: 320px;"></div>
            </div>

            {{-- Form Tambah Posko Baru --}}
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
                <h2 class="text-sm font-bold text-slate-900 mb-1">Tambah Titik Posko Evakuasi Baru</h2>
                <p class="text-xs text-slate-500 mb-4">Daftarkan balai desa, gedung sekolah, atau rumah ibadah yang dijadikan posko darurat banjir di Desa {{ $village->name }}.</p>

                <form action="{{ route('desa.posko.store') }}" method="POST" class="space-y-3.5 text-xs">
                    @csrf
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Nama Posko / Gedung Evakuasi <span class="text-rose-500">*</span></label>
                        <input type="text" name="name" required placeholder="Contoh: Posko Balai Desa {{ $village->name }}" class="w-full rounded-lg border-slate-300 px-3 py-2 border">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Latitude <span class="text-rose-500">*</span></label>
                            <input type="text" id="new-posko-lat" name="latitude" value="{{ $village->latitude ?? '1.2245' }}" required class="w-full rounded-lg border-slate-300 font-mono-num px-3 py-2 border">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Longitude <span class="text-rose-500">*</span></label>
                            <input type="text" id="new-posko-lng" name="longitude" value="{{ $village->longitude ?? '109.1720' }}" required class="w-full rounded-lg border-slate-300 font-mono-num px-3 py-2 border">
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Kapasitas (Jiwa) <span class="text-rose-500">*</span></label>
                            <input type="number" name="capacity" value="120" min="1" required class="w-full rounded-lg border-slate-300 font-mono-num px-3 py-2 border">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Terisi (Jiwa) <span class="text-rose-500">*</span></label>
                            <input type="number" name="occupancy" value="0" min="0" required class="w-full rounded-lg border-slate-300 font-mono-num px-3 py-2 border">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Status <span class="text-rose-500">*</span></label>
                            <select name="status" class="w-full rounded-lg border-slate-300 px-2.5 py-2 border bg-white">
                                <option value="aktif">Aktif</option>
                                <option value="penuh">Penuh</option>
                                <option value="nonaktif">Nonaktif</option>
                            </select>
                        </div>
                    </div>

                    <button type="submit" class="w-full py-2.5 px-4 rounded-lg bg-[#1B5E37] hover:bg-[#14492A] text-white font-semibold shadow-sm transition">
                        Simpan Posko Evakuasi Baru
                    </button>
                </form>
            </div>
        </div>

        {{-- Right Column: List Existing Posts --}}
        <div class="lg:col-span-7 space-y-3.5">
            @forelse($posts as $post)
                @php
                    $pct = $post->capacity > 0 ? min(100, round(($post->occupancy / $post->capacity) * 100)) : 0;
                    $barColor = $pct >= 85 ? 'bg-rose-500' : ($pct >= 60 ? 'bg-amber-500' : 'bg-emerald-600');
                @endphp
                <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
                    <div class="flex flex-wrap items-start justify-between gap-2 pb-3 border-b border-slate-200">
                        <div>
                            <div class="flex items-center gap-2">
                                <h3 class="text-sm font-bold text-slate-900">{{ $post->name }}</h3>
                                <span class="px-2 py-0.5 rounded text-[10px] font-semibold uppercase {{ $post->status === 'aktif' ? 'bg-emerald-100 text-emerald-800' : ($post->status === 'penuh' ? 'bg-rose-100 text-rose-800' : 'bg-slate-100 text-slate-600') }}">
                                    {{ $post->status }}
                                </span>
                            </div>
                            <p class="text-xs text-slate-500 mt-0.5">
                                Desa {{ $village->name }} · Koordinat: <span class="font-mono-num">{{ number_format((float)$post->latitude, 4) }}, {{ number_format((float)$post->longitude, 4) }}</span>
                            </p>
                        </div>
                        <div class="text-right">
                            <span class="font-mono-num text-sm font-bold text-slate-900">{{ $post->occupancy }} / {{ $post->capacity }} Jiwa</span>
                            <span class="block text-[11px] text-slate-500">Keterisian {{ $pct }}%</span>
                        </div>
                    </div>

                    <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden mt-3">
                        <div class="h-full {{ $barColor }}" style="width: {{ $pct }}%"></div>
                    </div>
                </div>
            @empty
                <div class="bg-white rounded-xl border border-slate-200 p-8 text-center text-xs text-slate-500">
                    Belum ada posko pengungsian terdaftar di Desa {{ $village->name }}.
                </div>
            @endforelse
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const posts = @json($posts);
    const defaultLat = {{ (float) ($village->latitude ?? 1.2245) }};
    const defaultLng = {{ (float) ($village->longitude ?? 109.1720) }};

    const map = new maplibregl.Map({
        container: 'posko-desa-map',
        style: {
            version: 8,
            sources: {
                osm: {
                    type: 'raster',
                    tiles: ['https://tile.openstreetmap.org/{z}/{x}/{y}.png'],
                    tileSize: 256
                }
            },
            layers: [{ id: 'osm', type: 'raster', source: 'osm' }]
        },
        center: [defaultLng, defaultLat],
        zoom: 12
    });

    map.on('load', function() { map.resize(); });

    posts.forEach(function(p) {
        if (!p.latitude || !p.longitude) return;
        new maplibregl.Marker({ color: '#0284c7' })
            .setLngLat([parseFloat(p.longitude), parseFloat(p.latitude)])
            .setPopup(new maplibregl.Popup({ offset: 14 }).setHTML(
                `<div class="text-xs"><p class="font-bold">${p.name}</p><p class="text-slate-600">Terisi: ${p.occupancy}/${p.capacity} jiwa</p></div>`
            ))
            .addTo(map);
    });

    map.on('click', function(e) {
        document.getElementById('new-posko-lat').value = e.lngLat.lat.toFixed(5);
        document.getElementById('new-posko-lng').value = e.lngLat.lng.toFixed(5);
    });
});
</script>
@endsection
