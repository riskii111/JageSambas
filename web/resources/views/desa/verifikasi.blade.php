@extends('layouts.app')

@section('title', 'Antrean Verifikasi — Operator Desa')

@push('head')
<link href="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.css" rel="stylesheet" />
<script src="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.js"></script>
@endpush

@section('content')
<!-- Antrean Verifikasi & Koreksi Hasil AI sesuai Mockup #2 (02_desktop_dashboard_operator_desa.png) -->
<div class="p-6 max-w-7xl mx-auto space-y-5">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Kolom Kiri (5/12): Daftar Laporan Masuk -->
        <div class="lg:col-span-5 space-y-3">
            <div class="flex items-center justify-between">
                <h1 class="text-lg font-extrabold text-slate-900">Daftar Laporan Masuk</h1>
                <span class="px-2.5 py-1 rounded-full bg-slate-200/80 text-slate-700 text-xs font-extrabold">{{ $reports->count() }} Laporan</span>
            </div>

            <div class="space-y-3">
                @forelse($reports as $report)
                    @php
                        $isSelected = $selectedReport && $selectedReport->id === $report->id;
                        $ai = $report->ai_extracted_json ?? [];
                        $dusunTitle = ($ai['dusun'] ?? 'Belum diketahui') !== 'Belum diketahui'
                            ? $ai['dusun']
                            : ('Desa ' . $village->name);
                        $rtTitle = ($ai['rt_rw'] ?? 'Belum diketahui') !== 'Belum diketahui'
                            ? $ai['rt_rw']
                            : $report->report_code;
                    @endphp
                    <a href="{{ route('desa.verifikasi', ['report_id' => $report->id]) }}"
                       class="flex items-start gap-3.5 bg-white border-2 {{ $isSelected ? 'border-[#1B6B3A] ring-4 ring-[#E4F0E7]/70' : 'border-slate-200 hover:border-slate-300' }} rounded-2xl p-3.5 shadow-2xs transition">
                        <!-- Thumbnail Foto Kiri (Persis Mockup #2) -->
                        <div class="w-16 h-16 rounded-xl bg-slate-100 border border-slate-200 overflow-hidden shrink-0 flex items-center justify-center">
                            @if($report->photo_path)
                                <img src="{{ route('reports.photo', $report) }}" alt="Foto" class="w-full h-full object-cover">
                            @else
                                <span class="text-xl">🌊</span>
                            @endif
                        </div>

                        <div class="flex-1 min-w-0 space-y-1">
                            <div class="flex items-center justify-between text-[11px] text-slate-500 font-semibold">
                                <span>{{ $report->created_at?->format('H.i') }} WIB · #{{ $report->report_code }}</span>
                                <span class="font-bold text-[#1B6B3A]">{{ $report->waterLevelLabel() }}</span>
                            </div>
                            <p class="text-sm font-extrabold text-slate-900 truncate">{{ $dusunTitle }} · {{ $rtTitle }}</p>
                            <div class="flex flex-wrap items-center gap-1.5 pt-0.5">
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 text-slate-700">
                                    {{ $statusLabels[$report->status] ?? $report->status }}
                                </span>
                                @if($report->is_duplicate_suspected)
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-amber-400/90 text-slate-900">
                                        ⚠ Potensi Duplikat · &lt;250m
                                    </span>
                                @endif
                            </div>
                        </div>
                    </a>
                @empty
                    <div class="bg-white border border-slate-200 rounded-2xl p-8 text-center text-sm text-slate-500">
                        Belum ada laporan masuk untuk Desa {{ $village->name }}.
                    </div>
                @endforelse
            </div>
        </div>

        <!-- Kolom Kanan (7/12): Detail Pemeriksaan & Hasil Gemini AI (Persis Mockup #2) -->
        <div class="lg:col-span-7">
            @if($selectedReport)
                @php($selAi = $selectedReport->ai_extracted_json ?? [])
                <form method="POST" action="{{ route('desa.verifikasi.update', $selectedReport) }}"
                      class="bg-white border border-slate-200 rounded-3xl p-6 space-y-5 shadow-sm">
                    @csrf
                    @method('PATCH')

                    <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100">
                        <div>
                            <h2 class="text-lg font-extrabold text-slate-900">Detail Pemeriksaan &amp; Hasil Gemini AI</h2>
                            <p class="text-xs text-slate-500">
                                Laporan <strong>#{{ $selectedReport->report_code }}</strong> · Pelapor: {{ $selectedReport->reporter?->name ?? 'Warga' }} ({{ $selectedReport->reporter?->phone ?? '-' }})
                            </p>
                        </div>
                        @if($selectedReport->is_duplicate_suspected)
                            <span class="px-3 py-1 rounded-full bg-amber-100 border border-amber-300 text-amber-900 text-xs font-extrabold">
                                ⚠ Lokasi &amp; Waktu Berdekatan dengan Laporan Lain
                            </span>
                        @endif
                    </div>

                    <!-- Baris Foto Lapangan + Mini-Map Pin Hijau (Persis Mockup #2) -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="h-48 rounded-2xl border border-slate-200 bg-slate-100 overflow-hidden flex items-center justify-center">
                            @if($selectedReport->photo_path)
                                <img src="{{ route('reports.photo', $selectedReport) }}" alt="Foto laporan" class="w-full h-full object-cover">
                            @else
                                <div class="text-center p-4 space-y-1">
                                    <span class="text-3xl">📷</span>
                                    <p class="text-xs font-bold text-slate-600">Pelapor tidak melampirkan foto</p>
                                    <p class="text-[11px] text-slate-400">Narasi: "{{ $selectedReport->description }}"</p>
                                </div>
                            @endif
                        </div>

                        <div class="h-48 rounded-2xl border border-slate-200 overflow-hidden relative bg-slate-100" style="height: 192px;">
                            <div id="verify-mini-map" class="w-full h-full" style="width: 100%; height: 192px;"></div>
                            <div class="absolute bottom-2 left-2 bg-white/90 backdrop-blur-xs px-2.5 py-1 rounded-lg text-[11px] font-bold text-slate-700 border border-slate-200">
                                📍 GPS: {{ number_format($selectedReport->latitude, 5) }}, {{ number_format($selectedReport->longitude, 5) }}
                            </div>
                        </div>
                    </div>

                    <!-- Narasi Asli Pelapor -->
                    <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200 text-xs space-y-1">
                        <p class="font-extrabold text-slate-500 uppercase tracking-wider text-[10px]">Deskripsi Asli Warga:</p>
                        <p class="text-slate-800 font-medium text-sm">"{{ $selectedReport->description }}"</p>
                    </div>

                    <!-- Kartu ✨ Ekstraksi Gemini AI (Bisa Diedit) (Persis Mockup #2) -->
                    <div class="p-4 rounded-2xl bg-slate-50/90 border border-slate-200 space-y-3.5">
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-extrabold text-slate-900">✨ Ekstraksi Gemini AI (Bisa Diedit Petugas)</p>
                            <span class="text-[11px] font-semibold text-[#1B6B3A]">Zero-Hallucination Guard Aktif</span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-slate-600 mb-1">Dusun</label>
                                <input type="text" name="dusun" value="{{ old('dusun', $selAi['dusun'] ?? 'Belum diketahui') }}"
                                       class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm font-semibold bg-white">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-600 mb-1">RT/RW</label>
                                <input type="text" name="rt_rw" value="{{ old('rt_rw', $selAi['rt_rw'] ?? 'Belum diketahui') }}"
                                       class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm font-semibold bg-white">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-slate-600 mb-1">Tinggi Air</label>
                                <select name="water_level" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm font-semibold bg-white">
                                    @foreach($waterLevels as $k => $lbl)
                                        <option value="{{ $k }}" @selected($selectedReport->water_level === $k)>{{ $lbl }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-600 mb-1">Waktu Laporan</label>
                                <input type="text" value="{{ $selectedReport->created_at?->format('H.i') }} WIB" readonly
                                       class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm font-semibold bg-slate-100 text-slate-700">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-600 mb-1">Dampak / Pengungsian</label>
                                <input type="text" value="{{ $selAi['dampak_utama'] ?? 'Belum diketahui' }}" readonly
                                       class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm font-semibold bg-slate-100 text-slate-700">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Catatan Verifikasi Petugas Desa (Opsional)</label>
                            <input type="text" name="verifier_note" value="{{ old('verifier_note', $selectedReport->verifier_note) }}"
                                   placeholder="Contoh: Sudah dicek petugas desa di lokasi, tinggi genangan sesuai..."
                                   class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                        </div>
                    </div>

                    <!-- 3 Tombol Aksi Utama Persis Mockup #2 (+ Sedang Ditinjau) -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-1">
                        <button type="submit" name="status" value="terverifikasi"
                                class="py-3 px-4 rounded-xl bg-[#1B6B3A] hover:bg-[#14532D] text-white text-sm font-extrabold shadow-xs transition">
                            Verifikasi
                        </button>
                        <button type="submit" name="status" value="memerlukan_perbaikan"
                                class="py-3 px-4 rounded-xl bg-amber-400 hover:bg-amber-500 text-slate-900 text-sm font-extrabold shadow-xs transition">
                            Minta Perbaikan
                        </button>
                        <button type="submit" name="status" value="ditolak"
                                class="py-3 px-4 rounded-xl border-2 border-red-300 hover:bg-red-50 text-red-700 text-sm font-extrabold transition">
                            Tolak
                        </button>
                    </div>
                </form>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
@if($selectedReport)
<script>
document.addEventListener('DOMContentLoaded', () => {
    if (typeof maplibregl === 'undefined' || !document.getElementById('verify-mini-map')) return;
    const pos = [{{ (float) $selectedReport->longitude }}, {{ (float) $selectedReport->latitude }}];
    const miniMap = new maplibregl.Map({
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
        center: pos,
        zoom: 13.5
    });
    new maplibregl.Marker({ color: '#1B6B3A' }).setLngLat(pos).addTo(miniMap);
});
</script>
@endif
@endpush
