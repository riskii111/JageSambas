@extends('layouts.app')

@section('title', 'Semua Laporan — Admin BPBD')

@section('content')
<div class="max-w-7xl mx-auto px-4 py-6 space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-xl font-extrabold text-slate-900">Monitoring Laporan Se-Kabupaten Sambas</h1>
        <form method="GET" class="flex flex-wrap gap-2">
            <select name="district_id" onchange="this.form.submit()" class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs bg-white">
                <option value="">Semua Kecamatan</option>
                @foreach($districts as $d)
                    <option value="{{ $d->id }}" @selected(request('district_id') == $d->id)>{{ $d->name }}</option>
                @endforeach
            </select>
            <select name="status" onchange="this.form.submit()" class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs bg-white">
                <option value="">Semua Status</option>
                @foreach($statusLabels as $k => $lbl)
                    <option value="{{ $k }}" @selected(request('status') === $k)>{{ $lbl }}</option>
                @endforeach
            </select>
        </form>
    </div>

    <div class="bg-white border border-slate-200 rounded-2xl overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-xs text-slate-500 bg-slate-50 border-b border-slate-200">
                    <th class="p-3">Kode</th>
                    <th class="p-3">Desa / Kecamatan</th>
                    <th class="p-3">Tinggi Air</th>
                    <th class="p-3">Pelapor</th>
                    <th class="p-3">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($reports as $r)
                    <tr>
                        <td class="p-3 font-bold">{{ $r->report_code }}</td>
                        <td class="p-3">{{ $r->village?->name }} <span class="text-xs text-slate-500">({{ $r->village?->district?->name }})</span></td>
                        <td class="p-3">{{ $r->waterLevelLabel() }}</td>
                        <td class="p-3 text-xs">{{ $r->reporter?->name ?? '-' }}</td>
                        <td class="p-3"><span class="px-2.5 py-1 rounded-full text-xs font-bold bg-slate-100">{{ $statusLabels[$r->status] ?? $r->status }}</span></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
