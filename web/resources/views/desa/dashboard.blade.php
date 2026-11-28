@extends('layouts.app')

@section('title', 'Ringkasan Desa — Operator Desa')

@section('content')
<div class="p-6 max-w-7xl mx-auto space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <span class="px-3 py-1 rounded-full bg-[#E4F0E7] text-[#1B6B3A] text-xs font-extrabold">
                📍 Wilayah Tugas Terkunci: Desa {{ $village->name }} · Kec. {{ $village->district?->name }}
            </span>
            <h1 class="text-2xl font-extrabold text-slate-900 mt-2">Ringkasan Kewaspadaan &amp; Laporan Desa</h1>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('desa.verifikasi') }}" class="px-4 py-2.5 rounded-xl bg-[#1B6B3A] text-white text-xs font-extrabold shadow-xs">
                Buka Antrean Verifikasi
            </a>
            <a href="{{ route('desa.posko') }}" class="px-4 py-2.5 rounded-xl border border-slate-300 bg-white text-slate-700 text-xs font-extrabold">
                Kelola Posko Evakuasi
            </a>
        </div>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs">
            <p class="text-xs font-bold text-slate-500">Menunggu Verifikasi</p>
            <p class="text-3xl font-extrabold text-amber-600 mt-1">{{ $counts['menunggu'] }}</p>
        </div>
        <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs">
            <p class="text-xs font-bold text-slate-500">Sedang Ditinjau</p>
            <p class="text-3xl font-extrabold text-sky-600 mt-1">{{ $counts['ditinjau'] }}</p>
        </div>
        <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs">
            <p class="text-xs font-bold text-slate-500">Banjir Terverifikasi</p>
            <p class="text-3xl font-extrabold text-[#1B6B3A] mt-1">{{ $counts['terverifikasi'] }}</p>
        </div>
        <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs">
            <p class="text-xs font-bold text-slate-500">Posko Aktif</p>
            <p class="text-3xl font-extrabold text-slate-900 mt-1">{{ $counts['posko_aktif'] }}</p>
        </div>
    </div>

    <div class="bg-white border border-slate-200 rounded-3xl p-5 shadow-2xs space-y-3">
        <div class="flex items-center justify-between">
            <h2 class="text-base font-extrabold text-slate-900">Laporan Warga Terbaru di Desa {{ $village->name }}</h2>
            <a href="{{ route('desa.verifikasi') }}" class="text-xs font-extrabold text-[#1B6B3A] hover:underline">Lihat Semua Antrean →</a>
        </div>
        <div class="divide-y divide-slate-100">
            @forelse($recentReports as $report)
                <div class="py-3.5 flex flex-wrap items-center justify-between gap-2">
                    <div class="space-y-0.5">
                        <div class="flex items-center gap-2">
                            <span class="text-sm font-extrabold text-slate-900">#{{ $report->report_code }}</span>
                            <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700 text-[11px] font-bold">{{ $report->waterLevelLabel() }}</span>
                            @if($report->is_duplicate_suspected)
                                <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[11px] font-extrabold">⚠ Potensi Duplikat</span>
                            @endif
                        </div>
                        <p class="text-xs text-slate-600">{{ $report->description }}</p>
                    </div>
                    <a href="{{ route('desa.verifikasi', ['report_id' => $report->id]) }}"
                       class="px-3.5 py-2 rounded-xl bg-[#E4F0E7] text-[#1B6B3A] text-xs font-extrabold hover:bg-[#d3e6d8]">
                        Periksa &amp; Verifikasi
                    </a>
                </div>
            @empty
                <p class="text-sm text-slate-500 py-4">Belum ada laporan masuk untuk desa ini.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
