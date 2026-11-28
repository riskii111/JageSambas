@extends('layouts.app')

@section('title', 'Peta Komando — Admin BPBD')

@section('content')
<div class="max-w-7xl mx-auto px-4 py-6 space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <p class="text-xs font-bold uppercase text-[#1B6B3A]">Pusdalops BPBD Kabupaten Sambas</p>
            <h1 class="text-2xl font-extrabold text-slate-900">Dashboard Komando Kabupaten</h1>
        </div>
        <a href="{{ route('bpbd.rekap.csv') }}" class="px-4 py-2 rounded-xl bg-[#1B6B3A] text-white text-xs font-bold">
            Unduh Rekap CSV
        </a>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="bg-white border border-slate-200 rounded-2xl p-4">
            <p class="text-xs font-bold text-slate-500">Total Laporan</p>
            <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $kpis['total_reports'] }}</p>
        </div>
        <div class="bg-white border border-slate-200 rounded-2xl p-4">
            <p class="text-xs font-bold text-slate-500">Banjir Terverifikasi</p>
            <p class="text-2xl font-extrabold text-red-700 mt-1">{{ $kpis['verified_reports'] }}</p>
        </div>
        <div class="bg-white border border-slate-200 rounded-2xl p-4">
            <p class="text-xs font-bold text-slate-500">Desa Status Siaga/Waspada</p>
            <p class="text-2xl font-extrabold text-amber-600 mt-1">{{ $kpis['alert_villages'] }}</p>
        </div>
        <div class="bg-white border border-slate-200 rounded-2xl p-4">
            <p class="text-xs font-bold text-slate-500">Model Aktif</p>
            <p class="text-lg font-extrabold text-[#1B6B3A] mt-1">{{ $publishedModel?->version ?? 'Belum ada' }}</p>
        </div>
    </div>

    <div class="bg-white border border-slate-200 rounded-2xl p-5 space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-base font-extrabold text-slate-900">Kontrol Status Siaga Resmi Desa (Kewenangan Manual BPBD)</h2>
            <span class="text-xs text-slate-500">Indikator sistem (Bab 3.3) dipisahkan dari Status Resmi BPBD</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs text-slate-500 border-b border-slate-200">
                        <th class="py-2 pr-4">Desa</th>
                        <th class="py-2 pr-4">Kecamatan</th>
                        <th class="py-2 pr-4">Kerawanan ML</th>
                        <th class="py-2 pr-4">Indikator Sistem (Bab 3.3)</th>
                        <th class="py-2 pr-4">Status Resmi BPBD</th>
                        <th class="py-2">Ubah Status Resmi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($villages as $village)
                        @php($sys = $village->computedSystemAlert($village->verified_reports_count))
                        <tr>
                            <td class="py-2.5 pr-4 font-bold text-slate-900">{{ $village->name }}</td>
                            <td class="py-2.5 pr-4 text-slate-600">{{ $village->district?->name }}</td>
                            <td class="py-2.5 pr-4 capitalize">{{ $village->susceptibility_level ?? 'Belum dianalisis' }}</td>
                            <td class="py-2.5 pr-4 text-xs font-semibold text-amber-800">{{ $sys['label'] }}</td>
                            <td class="py-2.5 pr-4 uppercase font-bold text-xs">{{ $village->official_alert_status }}</td>
                            <td class="py-2.5">
                                <form method="POST" action="{{ route('bpbd.status-siaga.update', $village) }}" class="flex items-center gap-2">
                                    @csrf
                                    @method('PATCH')
                                    <select name="official_alert_status" class="rounded-lg border border-slate-300 px-2.5 py-1 text-xs">
                                        @foreach(\App\Models\Village::alertStatuses() as $k => $lbl)
                                            <option value="{{ $k }}" @selected($village->official_alert_status === $k)>{{ $lbl }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="px-3 py-1 rounded-lg bg-[#1B6B3A] text-white text-xs font-bold">Simpan</button>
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
