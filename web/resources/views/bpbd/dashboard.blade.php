@extends('layouts.app')

@section('content')
@php
    $daruratCount = $villages->where('official_alert_status', 'awas')->count();
    $siagaCount   = $villages->where('official_alert_status', 'siaga')->count();
    $waspadaCount = $villages->where('official_alert_status', 'waspada')->count();
    $tinggiCount  = $villages->where('susceptibility_level', 'tinggi')->count();
    $sedangCount  = $villages->where('susceptibility_level', 'sedang')->count();
    $rendahCount  = $villages->where('susceptibility_level', 'rendah')->count();
    $cv = $publishedModel?->metrics_json['cv_5fold'] ?? [];
@endphp

<div class="p-4 lg:p-6 max-w-7xl mx-auto space-y-5">
    {{-- Command Center Header --}}
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm flex flex-wrap items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-[#14492A] text-emerald-200">
                    Pusdalops BPBD Kab. Sambas
                </span>
                <span class="text-xs text-slate-500">19 Kecamatan · 193 Desa Resmi Kemendagri</span>
            </div>
            <h1 class="text-xl font-bold text-slate-900 mt-1">Command Center Kesiapsiagaan & Keputusan Resmi Banjir</h1>
            <p class="text-xs text-slate-500 mt-0.5">
                Pemisahan tegas antara Indikator Sistem (kerawanan ML + prakiraan BMKG + laporan warga) dan Status Resmi Pemerintah yang ditetapkan manual oleh BPBD.
            </p>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('bpbd.rekap.csv') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-[#1B5E37] hover:bg-[#14492A] text-white text-xs font-semibold shadow-sm transition">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"/></svg>
                Ekspor Rekap CSV
            </a>
        </div>
    </div>

    {{-- Top KPI Cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Status Resmi BPBD</span>
                <span class="w-2 h-2 rounded-full bg-rose-500"></span>
            </div>
            <p class="text-2xl font-bold font-mono-num text-slate-900 mt-1.5">{{ $kpis['alert_villages'] ?? ($daruratCount + $siagaCount + $waspadaCount) }} <span class="text-xs font-normal text-slate-500">/ 193 Desa</span></p>
            <p class="text-[11px] text-slate-500 mt-1 font-mono-num">
                Awas: <strong class="text-rose-700">{{ $daruratCount }}</strong> · Siaga: <strong class="text-orange-700">{{ $siagaCount }}</strong> · Waspada: <strong class="text-amber-700">{{ $waspadaCount }}</strong>
            </p>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Kerawanan Relatif ML</span>
                <span class="text-[10px] font-mono-num text-slate-400">Kuantil ~120m</span>
            </div>
            <p class="text-2xl font-bold font-mono-num text-rose-700 mt-1.5">{{ $tinggiCount }} <span class="text-xs font-normal text-slate-500">Desa Tinggi</span></p>
            <p class="text-[11px] text-slate-500 mt-1 font-mono-num">
                Sedang: <strong class="text-amber-700">{{ $sedangCount }}</strong> · Rendah: <strong class="text-emerald-700">{{ $rendahCount }}</strong>
            </p>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Laporan Warga</span>
                <a href="{{ route('bpbd.laporan') }}" class="text-[11px] font-semibold text-[#1B5E37] hover:underline">Detail →</a>
            </div>
            <p class="text-2xl font-bold font-mono-num text-slate-900 mt-1.5">{{ $kpis['verified_reports'] ?? 0 }} <span class="text-xs font-normal text-slate-500">Terverifikasi</span></p>
            <p class="text-[11px] text-slate-500 mt-1 font-mono-num">
                Total laporan masuk: {{ $kpis['total_reports'] ?? 0 }}
            </p>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Model Spasial Aktif</span>
                <a href="{{ route('bpbd.model-ai') }}" class="text-[11px] font-semibold text-[#1B5E37] hover:underline">Metrik CV →</a>
            </div>
            <p class="text-base font-bold font-mono-num text-[#1B5E37] mt-2 truncate">{{ $publishedModel?->version ?? 'RF-v1.2-Relatif120m' }}</p>
            <p class="text-[11px] text-slate-500 mt-1 font-mono-num">
                AUC: <strong class="text-slate-800">{{ number_format((float)($publishedModel?->metrics_json['auc_roc'] ?? 0.727), 3) }}</strong> ± {{ number_format((float)($cv['roc_auc_std'] ?? 0.055), 3) }}
            </p>
        </div>
    </div>

    {{-- Command Map + Manual Table --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-700">Peta Komando Kabupaten Sambas (193 Poligon Desa)</h2>
                <p class="text-[11px] text-slate-500">Visualisasi poligon kerawanan relatif ML dan laporan warga terverifikasi.</p>
            </div>
            <span class="text-[11px] font-mono-num text-slate-500">PostGIS 3.3 · SRID 4326</span>
        </div>
        <div id="bpbd-command-map" style="width: 100%; height: 360px;"></div>
    </div>

    {{-- Village Table with Inline Official Alert Override --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Matriks Kesiapsiagaan 193 Desa & Penetapan Status Resmi BPBD</h2>
                <p class="text-xs text-slate-500">Ubah Status Resmi BPBD langsung pada baris desa yang bersangkutan (tercatat otomatis di Audit Log).</p>
            </div>
            <div class="flex items-center gap-2">
                <input type="text" id="table-village-search" onkeyup="filterVillageTable()" placeholder="Cari nama desa / kecamatan..." class="rounded-lg border-slate-300 text-xs px-3 py-1.5 border bg-white w-60">
            </div>
        </div>

        <div class="overflow-x-auto max-h-[540px]">
            <table id="bpbd-village-table" class="w-full text-left border-collapse text-xs">
                <thead class="bg-slate-100 text-slate-600 uppercase text-[10px] font-bold tracking-wider sticky top-0 z-10">
                    <tr>
                        <th class="py-3 px-4 border-b border-slate-200">Kode & Nama Desa</th>
                        <th class="py-3 px-3 border-b border-slate-200">Kecamatan</th>
                        <th class="py-3 px-3 border-b border-slate-200">Kerawanan ML (~120m)</th>
                        <th class="py-3 px-3 border-b border-slate-200">Cuaca BMKG & Pasut</th>
                        <th class="py-3 px-3 border-b border-slate-200 text-center">Laporan Aktif</th>
                        <th class="py-3 px-3 border-b border-slate-200">Indikator Sistem</th>
                        <th class="py-3 px-4 border-b border-slate-200">Penetapan Status Resmi BPBD</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach($villages as $v)
                        @php
                            $w = $v->latestWeather;
                            $ind = $v->computedSystemAlert($v->verified_reports_count);
                            $riskBadge = match($v->susceptibility_level) {
                                'tinggi' => 'bg-rose-50 text-rose-700 border-rose-200',
                                'sedang' => 'bg-amber-50 text-amber-700 border-amber-200',
                                'rendah' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                default  => 'bg-slate-100 text-slate-600 border-slate-200',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/80">
                            <td class="py-2.5 px-4">
                                <p class="font-bold text-slate-900">{{ $v->name }}</p>
                                <p class="text-[10px] font-mono-num text-slate-400">{{ $v->code_adm4 }}</p>
                            </td>
                            <td class="py-2.5 px-3 text-slate-600">{{ $v->district?->name ?? '-' }}</td>
                            <td class="py-2.5 px-3">
                                <span class="px-2 py-0.5 rounded border text-[11px] font-semibold {{ $riskBadge }}">
                                    Relatif {{ ucfirst($v->susceptibility_level ?? 'Belum dianalisis') }}
                                </span>
                                @if($v->susceptibility_score !== null)
                                    <span class="font-mono-num text-[11px] text-slate-500 ml-1">{{ number_format($v->susceptibility_score, 2) }}</span>
                                @endif
                            </td>
                            <td class="py-2.5 px-3 text-[11px] text-slate-600">
                                @if($w)
                                    <span>{{ $w->weather_condition }} ({{ $w->rainfall_mm }} mm)</span>
                                @else
                                    <span class="text-slate-400">Belum tersedia</span>
                                @endif
                                @if($v->is_coastal)
                                    <span class="block text-[10px] text-sky-700 font-semibold">Pesisir / Pasut BIG</span>
                                @endif
                            </td>
                            <td class="py-2.5 px-3 text-center font-mono-num font-bold {{ $v->verified_reports_count > 0 ? 'text-rose-700' : 'text-slate-400' }}">
                                {{ $v->verified_reports_count }}
                            </td>
                            <td class="py-2.5 px-3">
                                <span class="text-[11px] font-semibold text-slate-800">{{ $ind['label'] }}</span>
                            </td>
                            <td class="py-2.5 px-4">
                                <form action="{{ route('bpbd.status-siaga.update', $v) }}" method="POST" class="flex items-center gap-1.5">
                                    @csrf
                                    @method('PATCH')
                                    <select name="official_alert_status" class="rounded border-slate-300 text-[11px] px-2 py-1 border bg-white font-semibold">
                                        @foreach(\App\Models\Village::alertStatuses() as $stKey => $stLabel)
                                            <option value="{{ $stKey }}" {{ $v->official_alert_status === $stKey ? 'selected' : '' }}>{{ strtoupper($stKey) }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="px-2.5 py-1 rounded bg-[#1B5E37] hover:bg-[#14492A] text-white text-[11px] font-semibold">
                                        Tetapkan
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function filterVillageTable() {
    const q = (document.getElementById('table-village-search').value || '').toLowerCase();
    const rows = document.querySelectorAll('#bpbd-village-table tbody tr');
    rows.forEach(function(row) {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(q) ? '' : 'none';
    });
}

document.addEventListener('DOMContentLoaded', function () {
    const map = new maplibregl.Map({
        container: 'bpbd-command-map',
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
        center: [109.25, 1.36],
        zoom: 8.7
    });

    map.on('load', function () {
        map.resize();
        fetch("/data/batas_desa_kerawanan_sambas.geojson")
            .then(r => r.json())
            .then(data => {
                map.addSource('villages', { type: 'geojson', data: data });
                map.addLayer({
                    id: 'villages-fill',
                    type: 'fill',
                    source: 'villages',
                    paint: {
                        'fill-color': [
                            'match',
                            ['get', 'susceptibility_level'],
                            'rendah', '#10b981',
                            'sedang', '#f59e0b',
                            'tinggi', '#ef4444',
                            '#94a3b8'
                        ],
                        'fill-opacity': 0.55
                    }
                });
                map.addLayer({
                    id: 'villages-line',
                    type: 'line',
                    source: 'villages',
                    paint: { 'line-color': '#334155', 'line-width': 0.9 }
                });
            });
    });
});
</script>
@endsection
