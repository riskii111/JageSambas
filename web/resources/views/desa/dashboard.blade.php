@extends('layouts.app')

@section('content')
<div class="p-4 lg:p-6 max-w-6xl mx-auto space-y-5">
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm flex flex-wrap items-center justify-between gap-4">
        <div>
            <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-emerald-50 text-[#1B5E37] border border-emerald-200">
                Ringkasan Operasional Desa
            </span>
            <h1 class="text-xl font-bold text-slate-900 mt-1">
                Dashboard Operator {{ $village ? 'Desa ' . $village->name : 'Wilayah Sambas' }}
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">
                Akses cepat ke antrean verifikasi laporan warga dan pembaruan kapasitas posko pengungsian.
            </p>
        </div>
        <div class="flex items-center gap-2.5">
            <a href="{{ route('desa.verifikasi') }}" class="px-4 py-2 rounded-lg bg-[#1B5E37] text-white text-xs font-semibold">Antrean Verifikasi</a>
            <a href="{{ route('desa.posko') }}" class="px-4 py-2 rounded-lg border border-slate-300 text-slate-700 text-xs font-semibold">Posko & Evakuasi</a>
        </div>
    </div>
</div>
@endsection
