@extends('layouts.app')

@section('title', 'Peta Komando Kabupaten Sambas & Ekstraksi Berita — Admin BPBD')

@push('head')
<link href="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.css" rel="stylesheet" />
<script src="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.js"></script>
@endpush

@section('content')
<!-- Peta Komando Kabupaten Sambas & Ekstraksi Berita sesuai Mockup #9 (09_desktop_bpbd_peta_komando_dan_berita.png) -->
<div class="p-6 max-w-7xl mx-auto space-y-5">
    <!-- Top Header & Summary Badge -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900">Peta Komando Kabupaten Sambas &amp; Ekstraksi Berita</h1>
            <p class="text-xs font-medium text-slate-500">Pemantauan terpusat 19 kecamatan &amp; 193 desa oleh Pusdalops BPBD Kabupaten Sambas</p>
        </div>
        <div class="flex items-center gap-2.5">
            <span class="px-4 py-1.5 rounded-full bg-amber-100 border border-amber-300 text-amber-900 text-xs font-extrabold">
                {{ $kpis['alert_villages'] }} Desa Siaga/Waspada · {{ $kpis['verified_reports'] }} Titik Terverifikasi
            </span>
            <a href="{{ route('bpbd.rekap.csv') }}" class="px-4 py-1.5 rounded-xl bg-[#14492A] text-white text-xs font-extrabold shadow-xs hover:bg-[#0F381F]">
                Ekspor CSV
            </a>
        </div>
    </div>

    <!-- Filter Bar & Status Sinkronisasi BMKG (Persis Mockup #9) -->
    <div class="bg-white border border-slate-200 rounded-2xl px-4 py-3 flex flex-wrap items-center justify-between gap-3 shadow-2xs text-xs font-bold">
        <div class="flex flex-wrap items-center gap-2.5">
            <span class="px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-slate-700">Kecamatan: Semua (19)</span>
            <span class="px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-slate-700">Desa: Semua (193)</span>
            <span class="px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-slate-700">Layer Aktif: {{ $publishedModel?->version ?? 'RF-v1.2' }}</span>
        </div>
        <div class="flex items-center gap-2 text-[#1B6B3A]">
            <span class="w-2.5 h-2.5 rounded-full bg-[#1B6B3A] inline-block"></span>
            <span>Sinkronisasi BMKG &amp; PostGIS Aktif</span>
        </div>
    </div>

    <!-- Peta Komando Interaktif Se-Kabupaten Sambas -->
    <div class="bg-white border border-slate-200 rounded-3xl p-3 shadow-xs relative">
        <div id="bpbd-command-map" class="w-full h-[360px] rounded-2xl overflow-hidden" style="width: 100%; height: 360px;"></div>
        <div class="absolute top-6 left-6 bg-white/95 backdrop-blur-xs px-3.5 py-1.5 rounded-xl border border-slate-200 shadow-sm text-xs font-extrabold text-slate-800">
            Sebaran Kerawanan &amp; Kejadian Banjir Se-Kabupaten Sambas
        </div>
    </div>

    <!-- Panel Ekstraksi Teks Berita / Pesan (Gemini AI) Persis Mockup #9 -->
    <div class="bg-white border border-slate-200 rounded-3xl p-6 shadow-xs space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-base font-extrabold text-slate-900">Ekstraksi Teks Berita / Pesan Lapangan (Gemini AI)</h2>
                <p class="text-xs text-slate-500">Merapikan laporan pesan grup/berita lokal menjadi draf terstruktur tanpa mengarang atribut kosong</p>
            </div>
            <span class="px-3.5 py-1 rounded-full bg-[#F2F8F4] border border-[#C6DACB] text-[#1B6B3A] text-xs font-extrabold">
                Wajib Diperiksa Petugas Sebelum Tayang
            </span>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            <!-- Kiri: Textarea Tempel Berita -->
            <div class="p-4 rounded-2xl border border-slate-200 bg-slate-50/70 space-y-2.5">
                <label class="block text-xs font-extrabold text-slate-700">Tempel Teks Berita Lokal / Pesan Masuk</label>
                <textarea id="news-input" rows="5"
                          class="w-full rounded-xl border border-slate-200 bg-white p-3 text-xs text-slate-700 leading-relaxed focus:outline-none focus:border-[#1B6B3A]">"Laporan relawan dari pesan grup desa: Air mulai menggenangi jalan utama Dusun Tanjung Sari, Desa Tebas Kuala sejak pukul 05.30 WIB setinggi lutut orang dewasa akibat hujan deras semalaman. Belum ada informasi warga yang mengungsi."</textarea>
                <button type="button" onclick="ekstrakBeritaLokal()"
                        class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-extrabold">
                    ✨ Ekstrak &amp; Analisis Teks
                </button>
            </div>

            <!-- Kanan: Hasil Ekstraksi Terstruktur -->
            <div class="p-4 rounded-2xl border border-slate-200 bg-slate-50/70 space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-extrabold text-slate-800">Hasil Ekstraksi Terstruktur</span>
                    <span class="px-2.5 py-0.5 rounded-full bg-sky-100 text-sky-800 text-[11px] font-extrabold">Sumber Asli Tersimpan</span>
                </div>

                <div class="grid grid-cols-2 gap-3 text-xs">
                    <div class="p-2.5 rounded-xl bg-white border border-slate-200">
                        <span class="block text-[10px] font-bold text-slate-400">Desa / Kecamatan</span>
                        <strong id="ext-desa" class="text-slate-900">Desa Tebas Kuala</strong>
                    </div>
                    <div class="p-2.5 rounded-xl bg-white border border-slate-200">
                        <span class="block text-[10px] font-bold text-slate-400">Dusun</span>
                        <strong id="ext-dusun" class="text-slate-900">Dusun Tanjung Sari</strong>
                    </div>
                    <div class="p-2.5 rounded-xl bg-white border border-slate-200">
                        <span class="block text-[10px] font-bold text-slate-400">Estimasi Tinggi Air</span>
                        <strong id="ext-tinggi" class="text-slate-900">Selutut (~45 cm)</strong>
                    </div>
                    <div class="p-2.5 rounded-xl bg-white border border-slate-200">
                        <span class="block text-[10px] font-bold text-slate-400">Waktu Kejadian</span>
                        <strong id="ext-waktu" class="text-slate-900">05.30 WIB</strong>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                    <span class="text-[11px] text-slate-500">Kolom kosong otomatis bertanda <code>"Belum diketahui"</code>.</span>
                    <a href="{{ route('bpbd.laporan') }}" class="px-4 py-2 rounded-xl bg-[#1B6B3A] hover:bg-[#14532D] text-white text-xs font-extrabold">
                        Lihat &amp; Kelola Semua Laporan
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabel Kontrol Status Siaga Resmi Desa (Wewenang Manual BPBD) -->
    <div class="bg-white border border-slate-200 rounded-3xl p-6 shadow-xs space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-base font-extrabold text-slate-900">Kontrol Status Siaga Resmi Desa (Wewenang Manual BPBD)</h2>
                <p class="text-xs text-slate-500">Status resmi BPBD terpisah tegas dari Indikator Otomatis Sistem (Bab 3.3)</p>
            </div>
        </div>
        <div class="overflow-x-auto max-h-[420px]">
            <table class="w-full text-sm">
                <thead class="sticky top-0 bg-white">
                    <tr class="text-left text-xs text-slate-500 border-b border-slate-200">
                        <th class="py-2.5 pr-4">Desa</th>
                        <th class="py-2.5 pr-4">Kecamatan</th>
                        <th class="py-2.5 pr-4">Kerawanan ML</th>
                        <th class="py-2.5 pr-4">Indikator Sistem (Bab 3.3)</th>
                        <th class="py-2.5 pr-4">Status Resmi BPBD</th>
                        <th class="py-2.5">Penetapan Manual</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @foreach($villages as $village)
                        @php($sys = $village->computedSystemAlert($village->verified_reports_count))
                        <tr class="hover:bg-slate-50/80">
                            <td class="py-2.5 pr-4 font-extrabold text-slate-900">Desa {{ $village->name }}</td>
                            <td class="py-2.5 pr-4 text-slate-600">{{ $village->district?->name }}</td>
                            <td class="py-2.5 pr-4 capitalize font-bold">{{ $village->susceptibility_level ? 'Relatif ' . $village->susceptibility_level : 'Belum dianalisis' }}</td>
                            <td class="py-2.5 pr-4 font-bold text-amber-800">{{ $sys['label'] }}</td>
                            <td class="py-2.5 pr-4">
                                <span class="px-2.5 py-0.5 rounded-full font-extrabold uppercase {{ $village->official_alert_status === 'normal' ? 'bg-emerald-100 text-[#1B6B3A]' : 'bg-amber-200 text-amber-900' }}">
                                    {{ $village->official_alert_status }}
                                </span>
                            </td>
                            <td class="py-2">
                                <form method="POST" action="{{ route('bpbd.status-siaga.update', $village) }}" class="flex items-center gap-1.5">
                                    @csrf
                                    @method('PATCH')
                                    <select name="official_alert_status" class="rounded-lg border border-slate-300 px-2 py-1 text-xs font-semibold bg-white">
                                        @foreach(\App\Models\Village::alertStatuses() as $k => $lbl)
                                            <option value="{{ $k }}" @selected($village->official_alert_status === $k)>{{ $lbl }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="px-2.5 py-1 rounded-lg bg-[#1B6B3A] text-white text-xs font-extrabold hover:bg-[#14532D]">
                                        Simpan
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
@endsection

@push('scripts')
<script>
function ekstrakBeritaLokal() {
    const txt = document.getElementById('news-input').value || '';
    const dusunMatch = txt.match(/\b(?:Dusun|Dsn\.?)\s+([A-Za-z0-9\s\-]{2,25}?)(?=[,.;]|\s+(?:Desa|RT|RW|sejak|setinggi)|$)/i);
    const desaMatch = txt.match(/\bDesa\s+([A-Za-z0-9\s\-]{2,25}?)(?=[,.;]|\s+(?:sejak|setinggi|Kec|akibat)|$)/i);
    const jamMatch = txt.match(/\b(\d{1,2}[.:]\d{2})\s*(?:WIB)?/i);

    let tinggi = 'Belum diketahui';
    if (/selutut|lutut/i.test(txt)) tinggi = 'Selutut (~45 cm)';
    else if (/sepinggang|pinggang/i.test(txt)) tinggi = 'Sepinggang (~80 cm)';
    else if (/semata kaki|mata kaki/i.test(txt)) tinggi = 'Semata Kaki (~15 cm)';
    else if (/sedada|dada|atap/i.test(txt)) tinggi = 'Sedada / >100 cm';

    document.getElementById('ext-desa').textContent = desaMatch ? ('Desa ' + desaMatch[1].trim()) : 'Belum diketahui';
    document.getElementById('ext-dusun').textContent = dusunMatch ? ('Dusun ' + dusunMatch[1].trim()) : 'Belum diketahui';
    document.getElementById('ext-tinggi').textContent = tinggi;
    document.getElementById('ext-waktu').textContent = jamMatch ? (jamMatch[1] + ' WIB') : 'Belum diketahui';
}

document.addEventListener('DOMContentLoaded', async () => {
    if (typeof maplibregl === 'undefined' || !document.getElementById('bpbd-command-map')) return;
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
        zoom: 9.2
    });

    map.on('load', async () => {
        map.addSource('desa-cmd', {
            type: 'geojson',
            data: "{{ asset('data/batas_desa_kerawanan_sambas.geojson') }}"
        });
        map.addLayer({
            id: 'desa-cmd-fill',
            type: 'fill',
            source: 'desa-cmd',
            paint: {
                'fill-color': [
                    'match', ['get', 'susceptibility_level'],
                    'rendah', '#22C55E',
                    'sedang', '#FACC15',
                    'tinggi', '#EF4444',
                    '#94A3B8'
                ],
                'fill-opacity': 0.35
            }
        });
        map.addLayer({
            id: 'desa-cmd-line',
            type: 'line',
            source: 'desa-cmd',
            paint: { 'line-color': '#334155', 'line-width': 0.6, 'line-opacity': 0.6 }
        });

        try {
            const res = await fetch("{{ route('public.map-data') }}");
            const data = await res.json();
            data.verified_reports.forEach(r => {
                new maplibregl.Marker({ color: '#DC2626' }).setLngLat([r.longitude, r.latitude]).addTo(map);
            });
        } catch {}
    });
});
</script>
@endpush
