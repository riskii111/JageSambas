@extends('layouts.app')

@section('content')
@php
    $pendingCount = $reports->where('status', 'menunggu_verifikasi')->count();
    $verifiedCount = $reports->where('status', 'terverifikasi')->count();
    $rejectedCount = $reports->where('status', 'ditolak')->count();
    $currentReport = $selectedReport ?? $reports->first();
    $ext = $currentReport?->ai_extracted_json ?? [];
@endphp

<div class="p-4 lg:p-6 max-w-7xl mx-auto space-y-5">
    {{-- Top Header --}}
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm flex flex-wrap items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-emerald-50 text-[#1B5E37] border border-emerald-200">
                    Panel Verifikasi Operator Desa (Terkunci 1 Desa)
                </span>
                <span class="text-xs text-slate-500">
                    Desa {{ $village->name }} · Kec. {{ $village->district?->name ?? '-' }} ({{ $village->code_adm4 }})
                </span>
            </div>
            <h1 class="text-xl font-bold text-slate-900 mt-1">Antrean Verifikasi Laporan Banjir Warga</h1>
            <p class="text-xs text-slate-500 mt-0.5">
                Periksa bukti foto lapangan, koordinat GPS asli, dan hasil ekstraksi JSON sebelum laporan dipublikasikan ke Peta Publik.
            </p>
        </div>

        {{-- Summary Counters --}}
        <div class="flex items-center gap-2.5 text-xs">
            <div class="px-3.5 py-2 rounded-lg bg-amber-50 border border-amber-200 text-amber-800">
                <span class="text-[10px] uppercase font-bold block text-amber-600">Menunggu</span>
                <span class="text-base font-bold font-mono-num">{{ $pendingCount }}</span>
            </div>
            <div class="px-3.5 py-2 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800">
                <span class="text-[10px] uppercase font-bold block text-emerald-600">Terverifikasi</span>
                <span class="text-base font-bold font-mono-num">{{ $verifiedCount }}</span>
            </div>
            <div class="px-3.5 py-2 rounded-lg bg-rose-50 border border-rose-200 text-rose-800">
                <span class="text-[10px] uppercase font-bold block text-rose-600">Ditolak</span>
                <span class="text-base font-bold font-mono-num">{{ $rejectedCount }}</span>
            </div>
        </div>
    </div>

    {{-- Split View: Left Queue, Right Detail Inspection --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        {{-- Left Column: Queue List --}}
        <div class="lg:col-span-5 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden flex flex-col">
            <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-700">Daftar Laporan Masuk ({{ $reports->count() }})</h2>
                <span class="text-[11px] text-slate-500">Desa {{ $village->name }}</span>
            </div>

            <div class="divide-y divide-slate-200 max-h-[680px] overflow-y-auto">
                @forelse($reports as $item)
                    @php
                        $isSelected = $currentReport && $currentReport->id === $item->id;
                        $stBadge = match($item->status) {
                            'terverifikasi' => 'bg-emerald-100 text-emerald-800 border-emerald-300',
                            'ditolak'       => 'bg-rose-100 text-rose-800 border-rose-300',
                            default         => 'bg-amber-100 text-amber-800 border-amber-300',
                        };
                    @endphp
                    <a href="{{ route('desa.verifikasi', ['report_id' => $item->id]) }}" class="block p-4 hover:bg-slate-50 transition {{ $isSelected ? 'bg-emerald-50/60 border-l-4 border-l-[#1B5E37]' : '' }}">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="font-mono-num text-[11px] font-bold text-slate-700">{{ $item->report_code }}</span>
                                <span class="text-xs font-bold text-slate-900">{{ $item->waterLevelLabel() }}</span>
                            </div>
                            <span class="px-2 py-0.5 rounded border text-[10px] font-semibold {{ $stBadge }}">
                                {{ $item->statusLabel() }}
                            </span>
                        </div>
                        <p class="text-xs text-slate-600 mt-1.5 line-clamp-2">
                            "{{ $item->description }}"
                        </p>
                        <div class="mt-2.5 flex items-center justify-between text-[11px] text-slate-400">
                            <span>Pelapor: <strong class="text-slate-600">{{ $item->reporter?->name ?? 'Warga' }}</strong></span>
                            <span class="font-mono-num">{{ $item->created_at?->format('d M H:i') }}</span>
                        </div>
                    </a>
                @empty
                    <div class="p-8 text-center text-xs text-slate-500">
                        Belum ada laporan banjir warga untuk Desa {{ $village->name }}.
                    </div>
                @endforelse
            </div>
        </div>

        {{-- Right Column: Detailed Inspection Card --}}
        <div class="lg:col-span-7">
            @if($currentReport)
                <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                    <div class="px-5 py-4 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="font-mono-num text-xs font-bold text-[#1B5E37]">{{ $currentReport->report_code }}</span>
                                <span class="text-slate-300">·</span>
                                <span class="text-xs font-semibold text-slate-700">Desa {{ $village->name }} (Kec. {{ $village->district?->name }})</span>
                            </div>
                            <h2 class="text-base font-bold text-slate-900 mt-0.5">Pemeriksaan Bukti & Ekstraksi AI</h2>
                        </div>
                        <span class="text-xs font-mono-num text-slate-500">{{ $currentReport->created_at?->format('d M Y, H:i') }} WIB</span>
                    </div>

                    <div class="p-5 space-y-5">
                        {{-- Photo + Mini Map Grid --}}
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            {{-- Bukti Foto --}}
                            <div class="border border-slate-200 rounded-lg overflow-hidden bg-slate-50 flex flex-col justify-between">
                                <div class="px-3 py-2 bg-white border-b border-slate-200 flex items-center justify-between">
                                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600">Bukti Foto Lapangan</span>
                                    <span class="text-[10px] text-emerald-700 font-semibold">Disk Privat (Non-EXIF)</span>
                                </div>
                                <div class="p-3 flex items-center justify-center min-h-[192px]">
                                    @if($currentReport->photo_path)
                                        <img src="{{ route('reports.photo', $currentReport) }}" alt="Bukti Foto Banjir" class="max-h-44 w-full object-cover rounded border border-slate-200">
                                    @else
                                        <div class="text-center text-xs text-slate-400">Tidak ada lampiran foto</div>
                                    @endif
                                </div>
                            </div>

                            {{-- Mini Map GPS Asli --}}
                            <div class="border border-slate-200 rounded-lg overflow-hidden bg-slate-50 flex flex-col justify-between">
                                <div class="px-3 py-2 bg-white border-b border-slate-200 flex items-center justify-between">
                                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600">Titik GPS Asli (Khusus Petugas)</span>
                                    <span class="font-mono-num text-[11px] font-semibold text-slate-700">{{ number_format((float)$currentReport->latitude, 4) }}, {{ number_format((float)$currentReport->longitude, 4) }}</span>
                                </div>
                                <div id="verify-mini-map" style="width: 100%; height: 192px;"></div>
                            </div>
                        </div>

                        {{-- Raw Text --}}
                        <div class="bg-slate-50 rounded-lg p-3.5 border border-slate-200">
                            <div class="flex items-center justify-between text-xs text-slate-500 mb-1">
                                <span>Pelapor: <strong class="text-slate-800">{{ $currentReport->reporter?->name ?? 'Warga' }}</strong> ({{ $currentReport->reporter?->phone ?? 'Tanpa nomor kontak' }})</span>
                                <span>Publik (~1 km): <strong class="font-mono-num">{{ round($currentReport->latitude, 2) }}, {{ round($currentReport->longitude, 2) }}</strong></span>
                            </div>
                            <p class="text-sm text-slate-900 font-medium leading-relaxed mt-1">
                                "{{ $currentReport->description }}"
                            </p>
                        </div>

                        {{-- Form Update Verifikasi & Koreksi Ekstraksi AI --}}
                        <form action="{{ route('desa.verifikasi.update', $currentReport) }}" method="POST" class="border border-slate-200 rounded-lg overflow-hidden">
                            @csrf
                            @method('PATCH')
                            <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-700">Hasil Ekstraksi JSON & Keputusan Verifikasi Operator Desa</span>
                                <span class="text-[10px] font-mono-num text-emerald-700 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded">temperature = 0.0</span>
                            </div>

                            <div class="p-4 space-y-4 text-xs">
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <div>
                                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Dusun (Ekstraksi AI)</label>
                                        <input type="text" name="dusun" value="{{ $ext['dusun'] ?? 'Belum diketahui' }}" class="w-full rounded-lg border-slate-300 px-3 py-2 border">
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">RT / RW (Ekstraksi AI)</label>
                                        <input type="text" name="rt_rw" value="{{ $ext['rt_rw'] ?? 'Belum diketahui' }}" class="w-full rounded-lg border-slate-300 px-3 py-2 border">
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Koreksi Tinggi Genangan</label>
                                        <select name="water_level" class="w-full rounded-lg border-slate-300 px-2.5 py-2 border bg-white">
                                            @foreach($waterLevels as $wKey => $wLabel)
                                                <option value="{{ $wKey }}" {{ $currentReport->water_level === $wKey ? 'selected' : '' }}>{{ $wLabel }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Keputusan Status Verifikasi <span class="text-rose-500">*</span></label>
                                        <select name="status" required class="w-full rounded-lg border-slate-300 px-3 py-2 border bg-white font-semibold">
                                            @foreach($statusLabels as $sKey => $sLabel)
                                                <option value="{{ $sKey }}" {{ $currentReport->status === $sKey ? 'selected' : '' }}>{{ $sLabel }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Catatan Verifikator Desa</label>
                                        <input type="text" name="verifier_note" value="{{ $currentReport->verifier_note }}" placeholder="Catatan pengecekan lapangan / alasan penolakan..." class="w-full rounded-lg border-slate-300 px-3 py-2 border">
                                    </div>
                                </div>

                                <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-200">
                                    <button type="submit" class="px-5 py-2.5 rounded-lg bg-[#1B5E37] hover:bg-[#14492A] text-white font-semibold shadow-sm transition">
                                        Simpan Keputusan Verifikasi
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            @else
                <div class="bg-white rounded-xl border border-slate-200 p-10 text-center text-xs text-slate-500">
                    Pilih salah satu laporan di panel kiri untuk memeriksa detail foto, lokasi GPS, dan ekstraksi AI.
                </div>
            @endif
        </div>
    </div>
</div>

@if($currentReport)
<script>
document.addEventListener('DOMContentLoaded', function () {
    const lat = {{ (float) $currentReport->latitude }};
    const lng = {{ (float) $currentReport->longitude }};
    const map = new maplibregl.Map({
        container: 'verify-mini-map',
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
        center: [lng, lat],
        zoom: 13
    });
    map.on('load', function() { map.resize(); });
    new maplibregl.Marker({ color: '#dc2626' }).setLngLat([lng, lat]).addTo(map);
});
</script>
@endif
@endsection
