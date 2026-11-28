@extends('layouts.app')

@section('title', 'Posko Evakuasi & Kondisi Lapangan — Operator Desa')

@push('head')
<link href="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.css" rel="stylesheet" />
<script src="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.js"></script>
@endpush

@section('content')
<!-- Posko Evakuasi & Kondisi Lapangan Desa sesuai Mockup #8 (08_desktop_posko_dan_evakuasi_desa.png) -->
<div class="p-6 max-w-7xl mx-auto space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900">Posko Evakuasi &amp; Kondisi Lapangan Desa</h1>
            <p class="text-xs font-medium text-slate-500">Kelola titik pengungsian, jalur evakuasi aman, dan pantauan kondisi air di Desa {{ $village->name }}</p>
        </div>
        <div class="flex items-center gap-2">
            <span class="px-3.5 py-1.5 rounded-full bg-sky-50 border border-sky-200 text-sky-800 text-xs font-extrabold">
                {{ $posts->count() }} Posko Terdaftar · Desa {{ $village->name }}
            </span>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Kolom Kiri (7/12): Peta Posko & Jalur Evakuasi + Daftar Posko Aktif -->
        <div class="lg:col-span-7 space-y-4">
            <div class="bg-white border border-slate-200 rounded-3xl p-4 shadow-xs space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-extrabold text-slate-900">Peta Posko &amp; Jalur Evakuasi — Desa {{ $village->name }}</h2>
                    <div class="flex items-center gap-1.5 text-[11px] font-bold">
                        <span class="px-2.5 py-1 rounded-full bg-sky-100 text-sky-800">Posko Aktif</span>
                        <span class="px-2.5 py-1 rounded-full bg-rose-100 text-rose-800">Zona Kerawanan</span>
                    </div>
                </div>

                <div id="posko-desa-map" class="w-full h-[380px] rounded-2xl border border-slate-200 overflow-hidden" style="width: 100%; height: 380px;"></div>

                <div class="flex flex-wrap items-center gap-4 px-2 pt-1 text-xs font-bold text-slate-600">
                    <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-sky-600 inline-block"></span> Posko Aktif</span>
                    <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-amber-500 inline-block"></span> Posko Penuh</span>
                    <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-red-600 inline-block"></span> Titik Pantau Desa</span>
                </div>
            </div>

            <!-- Daftar Posko Desa -->
            <div class="bg-white border border-slate-200 rounded-3xl p-5 shadow-xs space-y-3">
                <h3 class="text-sm font-extrabold text-slate-900">Daftar Posko Evakuasi di Desa {{ $village->name }}</h3>
                <div class="space-y-2.5">
                    @forelse($posts as $post)
                        <div class="p-3.5 rounded-2xl border border-slate-200 bg-slate-50/70 flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <p class="font-extrabold text-sm text-slate-900">{{ $post->name }}</p>
                                <p class="text-xs text-slate-500 font-medium">
                                    Terisi <strong>{{ $post->occupancy }} / {{ $post->capacity }} jiwa</strong> · GPS: {{ $post->latitude }}, {{ $post->longitude }}
                                </p>
                            </div>
                            <span class="px-3 py-1 rounded-full text-xs font-extrabold {{ $post->status === 'aktif' ? 'bg-[#E4F0E7] text-[#1B6B3A]' : ($post->status === 'penuh' ? 'bg-amber-100 text-amber-800' : 'bg-slate-200 text-slate-600') }}">
                                {{ ucfirst($post->status) }}
                            </span>
                        </div>
                    @empty
                        <p class="text-xs text-slate-500">Belum ada posko terdaftar di Desa {{ $village->name }}.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Kolom Kanan (5/12): Form Kelola Posko Evakuasi & Update Kondisi Genangan (Persis Mockup #8) -->
        <div class="lg:col-span-5 space-y-5">
            <!-- Kartu 1: Kelola / Tambah Posko Evakuasi -->
            <div class="bg-white border border-slate-200 rounded-3xl p-5 shadow-xs space-y-4">
                <h2 class="text-base font-extrabold text-slate-900">Kelola Posko Evakuasi</h2>
                <form method="POST" action="{{ route('desa.posko.store') }}" class="space-y-3.5">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold text-slate-600 mb-1">Nama Posko</label>
                            <input type="text" name="name" required placeholder="Balai Desa {{ $village->name }}"
                                   class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm font-semibold bg-slate-50/70">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Kapasitas (Jiwa)</label>
                            <input type="number" name="capacity" value="120" min="1" required
                                   class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm font-semibold bg-slate-50/70">
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-2.5">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Terisi (Jiwa)</label>
                            <input type="number" name="occupancy" value="0" min="0" required
                                   class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm font-semibold bg-slate-50/70">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Latitude</label>
                            <input type="text" name="latitude" value="{{ $village->latitude }}" required
                                   class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs font-mono bg-slate-50/70">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Longitude</label>
                            <input type="text" name="longitude" value="{{ $village->longitude }}" required
                                   class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs font-mono bg-slate-50/70">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1.5">Status Ketersediaan Posko</label>
                        <div class="grid grid-cols-3 gap-2">
                            <label class="text-center py-2 rounded-full border border-slate-200 text-xs font-extrabold cursor-pointer has-[:checked]:bg-[#1B6B3A] has-[:checked]:text-white has-[:checked]:border-[#1B6B3A]">
                                <input type="radio" name="status" value="aktif" checked class="sr-only"> Aktif
                            </label>
                            <label class="text-center py-2 rounded-full border border-slate-200 text-xs font-extrabold cursor-pointer has-[:checked]:bg-amber-500 has-[:checked]:text-white has-[:checked]:border-amber-500">
                                <input type="radio" name="status" value="penuh" class="sr-only"> Penuh
                            </label>
                            <label class="text-center py-2 rounded-full border border-slate-200 text-xs font-extrabold cursor-pointer has-[:checked]:bg-slate-700 has-[:checked]:text-white has-[:checked]:border-slate-700">
                                <input type="radio" name="status" value="nonaktif" class="sr-only"> Tutup
                            </label>
                        </div>
                    </div>

                    <button type="submit" class="w-full py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-sm font-extrabold shadow-xs transition">
                        Perbarui / Simpan Info Posko
                    </button>
                </form>
            </div>

            <!-- Kartu 2: Ringkasan Kondisi Lapangan Desa (Persis Mockup #8) -->
            <div class="bg-white border border-slate-200 rounded-3xl p-5 shadow-xs space-y-3.5">
                <h2 class="text-base font-extrabold text-slate-900">Status &amp; Kondisi Genangan Desa</h2>
                <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200 space-y-2 text-xs">
                    <div class="flex justify-between">
                        <span class="text-slate-500 font-semibold">Kerawanan Spasial (ML):</span>
                        <span class="font-extrabold text-slate-900 capitalize">{{ $village->susceptibility_level ? 'Relatif ' . $village->susceptibility_level : 'Belum dianalisis' }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500 font-semibold">Luas Area Kelas Tinggi:</span>
                        <span class="font-extrabold text-slate-900">{{ $village->high_risk_area_pct !== null ? $village->high_risk_area_pct . '%' : '-' }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500 font-semibold">Status Siaga Resmi BPBD:</span>
                        <span class="font-extrabold uppercase text-[#1B6B3A]">{{ $village->official_alert_status }}</span>
                    </div>
                </div>
                <a href="{{ route('desa.verifikasi') }}" class="block w-full text-center py-2.5 rounded-xl bg-[#1B6B3A] hover:bg-[#14532D] text-white text-xs font-extrabold">
                    Buka Antrean Verifikasi Laporan Warga
                </a>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    if (typeof maplibregl === 'undefined' || !document.getElementById('posko-desa-map')) return;
    const center = [{{ (float) $village->longitude }}, {{ (float) $village->latitude }}];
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
        center: center,
        zoom: 12.8
    });

    new maplibregl.Marker({ color: '#DC2626' }).setLngLat(center).addTo(map);

    const posts = {!! json_encode($posts->map(fn($p) => ['name' => $p->name, 'lat' => (float)$p->latitude, 'lng' => (float)$p->longitude, 'status' => $p->status, 'occ' => $p->occupancy, 'cap' => $p->capacity])->values()) !!};
    posts.forEach(p => {
        const col = p.status === 'aktif' ? '#0284C7' : '#D97706';
        new maplibregl.Marker({ color: col }).setLngLat([p.lng, p.lat]).addTo(map);
    });
});
</script>
@endpush
