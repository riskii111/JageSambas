@extends('layouts.app')

@section('content')
<div class="p-4 lg:p-6 max-w-7xl mx-auto space-y-5">
    {{-- Header --}}
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm flex flex-wrap items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-emerald-50 text-[#1B5E37] border border-emerald-200">
                    Pemantauan Laporan Lintas Kecamatan
                </span>
                <span class="text-xs text-slate-500">Pusdalops BPBD Kab. Sambas</span>
            </div>
            <h1 class="text-xl font-bold text-slate-900 mt-1">Rekapitulasi Laporan Banjir Warga Se-Kabupaten Sambas</h1>
            <p class="text-xs text-slate-500 mt-0.5">
                Daftar seluruh laporan warga beserta hasil ekstraksi JSON terstruktur dan status verifikasi oleh Operator Desa.
            </p>
        </div>

        <a href="{{ route('bpbd.rekap.csv') }}" class="px-4 py-2 rounded-lg bg-[#1B5E37] hover:bg-[#14492A] text-white text-xs font-semibold shadow-sm transition">
            Ekspor CSV Terverifikasi
        </a>
    </div>

    {{-- Table --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead class="bg-slate-100 text-slate-600 uppercase text-[10px] font-bold tracking-wider">
                    <tr>
                        <th class="py-3 px-4 border-b border-slate-200">Kode & Waktu</th>
                        <th class="py-3 px-4 border-b border-slate-200">Desa & Kecamatan</th>
                        <th class="py-3 px-4 border-b border-slate-200">Pelapor & Deskripsi</th>
                        <th class="py-3 px-4 border-b border-slate-200">Ekstraksi JSON (AI)</th>
                        <th class="py-3 px-4 border-b border-slate-200">Status Verifikasi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse($reports as $r)
                        @php
                            $ext = $r->ai_extracted_json ?? [];
                            $badge = match($r->status) {
                                'terverifikasi' => ['bg-emerald-100 text-emerald-800 border-emerald-300', 'Terverifikasi'],
                                'ditolak'       => ['bg-rose-100 text-rose-800 border-rose-300', 'Ditolak'],
                                default         => ['bg-amber-100 text-amber-800 border-amber-300', $r->statusLabel()],
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/80">
                            <td class="py-3 px-4 whitespace-nowrap">
                                <span class="font-mono-num font-bold text-slate-800 block">{{ $r->report_code }}</span>
                                <span class="font-mono-num text-[11px] text-slate-500">{{ $r->created_at?->format('d M Y, H:i') }}</span>
                            </td>
                            <td class="py-3 px-4">
                                <span class="font-bold text-slate-900 block">Desa {{ $r->village?->name ?? '-' }}</span>
                                <span class="text-[11px] text-slate-500">Kec. {{ $r->village?->district?->name ?? '-' }}</span>
                            </td>
                            <td class="py-3 px-4 max-w-md">
                                <span class="font-semibold text-slate-800 block">{{ $r->reporter?->name ?? 'Warga' }} ({{ $r->waterLevelLabel() }})</span>
                                <p class="text-slate-600 mt-0.5 line-clamp-2">"{{ $r->description }}"</p>
                            </td>
                            <td class="py-3 px-4 text-[11px] text-slate-700">
                                <div>Dusun: <strong>{{ $ext['dusun'] ?? 'Belum diketahui' }}</strong></div>
                                <div>RT/RW: <strong>{{ $ext['rt_rw'] ?? 'Belum diketahui' }}</strong></div>
                                <div>Dampak: <strong>{{ $ext['dampak_utama'] ?? 'Belum diketahui' }}</strong></div>
                            </td>
                            <td class="py-3 px-4">
                                <span class="px-2.5 py-0.5 rounded border text-[11px] font-semibold {{ $badge[0] }}">
                                    {{ $badge[1] }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8 text-center text-slate-500">Belum ada laporan banjir warga.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
