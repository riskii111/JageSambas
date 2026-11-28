@extends('layouts.app')

@section('title', 'Semua Laporan Banjir — Admin BPBD')

@section('content')
<div class="p-6 max-w-7xl mx-auto space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900">Monitoring Laporan Se-Kabupaten Sambas</h1>
            <p class="text-xs text-slate-500">Rekap seluruh laporan warga dari 19 kecamatan &amp; 193 desa beserta hasil ekstraksi AI</p>
        </div>
        <form method="GET" class="flex flex-wrap gap-2">
            <select name="district_id" onchange="this.form.submit()" class="rounded-xl border border-slate-200 px-3.5 py-2 text-xs font-bold bg-white">
                <option value="">Semua Kecamatan (19)</option>
                @foreach($districts as $d)
                    <option value="{{ $d->id }}" @selected(request('district_id') == $d->id)>Kec. {{ $d->name }}</option>
                @endforeach
            </select>
            <select name="status" onchange="this.form.submit()" class="rounded-xl border border-slate-200 px-3.5 py-2 text-xs font-bold bg-white">
                <option value="">Semua Status</option>
                @foreach($statusLabels as $k => $lbl)
                    <option value="{{ $k }}" @selected(request('status') === $k)>{{ $lbl }}</option>
                @endforeach
            </select>
            <a href="{{ route('bpbd.rekap.csv') }}" class="px-4 py-2 rounded-xl bg-[#14492A] text-white text-xs font-extrabold">
                Ekspor CSV
            </a>
        </form>
    </div>

    <div class="bg-white border border-slate-200 rounded-3xl overflow-x-auto shadow-2xs">
        <table class="w-full text-xs">
            <thead>
                <tr class="text-left text-slate-500 bg-slate-50 border-b border-slate-200">
                    <th class="p-4">Kode</th>
                    <th class="p-4">Desa / Kecamatan</th>
                    <th class="p-4">Dusun &amp; RT/RW (AI)</th>
                    <th class="p-4">Tinggi Air</th>
                    <th class="p-4">Pelapor</th>
                    <th class="p-4">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($reports as $r)
                    @php($ai = $r->ai_extracted_json ?? [])
                    <tr class="hover:bg-slate-50/70">
                        <td class="p-4 font-extrabold text-slate-900">#{{ $r->report_code }}</td>
                        <td class="p-4 font-bold text-slate-800">
                            Desa {{ $r->village?->name }}
                            <span class="block text-[11px] font-medium text-slate-500">Kec. {{ $r->village?->district?->name }}</span>
                        </td>
                        <td class="p-4 text-slate-600">
                            <span class="font-semibold text-slate-800">{{ $ai['dusun'] ?? 'Belum diketahui' }}</span>
                            <span class="block text-[11px] text-slate-400">{{ $ai['rt_rw'] ?? 'Belum diketahui' }}</span>
                        </td>
                        <td class="p-4 font-bold text-[#1B6B3A]">{{ $r->waterLevelLabel() }}</td>
                        <td class="p-4 text-slate-600">{{ $r->reporter?->name ?? '-' }}</td>
                        <td class="p-4">
                            <span class="px-3 py-1 rounded-full text-[11px] font-extrabold {{ $r->status === 'terverifikasi' ? 'bg-[#E4F0E7] text-[#1B6B3A]' : 'bg-amber-100 text-amber-800' }}">
                                {{ $statusLabels[$r->status] ?? $r->status }}
                            </span>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
