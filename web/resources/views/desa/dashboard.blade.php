@extends('layouts.app')

@section('title', 'Ringkasan Desa — Operator Desa')

@section('content')
<div class="max-w-7xl mx-auto px-4 py-6 space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <span class="px-3 py-1 rounded-full bg-[#E4F0E7] text-[#1B6B3A] text-xs font-bold">
                Wilayah Tugas: Desa {{ $village->name }} · Kec. {{ $village->district?->name }}
            </span>
            <h1 class="text-2xl font-extrabold text-slate-900 mt-2">Dashboard Operator Desa</h1>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('desa.verifikasi') }}" class="px-4 py-2 rounded-xl bg-[#1B6B3A] text-white text-xs font-bold">Buka Antrean Verifikasi</a>
            <a href="{{ route('desa.posko') }}" class="px-4 py-2 rounded-xl border border-slate-300 bg-white text-slate-700 text-xs font-bold">Kelola Posko</a>
        </div>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="bg-white border border-slate-200 rounded-2xl p-4">
            <p class="text-xs font-bold text-slate-500">Menunggu Verifikasi</p>
            <p class="text-2xl font-extrabold text-amber-600 mt-1">{{ $counts['menunggu'] }}</p>
        </div>
        <div class="bg-white border border-slate-200 rounded-2xl p-4">
            <p class="text-xs font-bold text-slate-500">Sedang Ditinjau</p>
            <p class="text-2xl font-extrabold text-sky-600 mt-1">{{ $counts['ditinjau'] }}</p>
        </div>
        <div class="bg-white border border-slate-200 rounded-2xl p-4">
            <p class="text-xs font-bold text-slate-500">Terverifikasi</p>
            <p class="text-2xl font-extrabold text-[#1B6B3A] mt-1">{{ $counts['terverifikasi'] }}</p>
        </div>
        <div class="bg-white border border-slate-200 rounded-2xl p-4">
            <p class="text-xs font-bold text-slate-500">Posko Aktif</p>
            <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $counts['posko_aktif'] }}</p>
        </div>
    </div>

    <div class="bg-white border border-slate-200 rounded-2xl p-5 space-y-3">
        <h2 class="text-base font-extrabold text-slate-900">Laporan Terbaru di Desa {{ $village->name }}</h2>
        <div class="divide-y divide-slate-100">
            @forelse($recentReports as $report)
                <div class="py-3 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <p class="text-sm font-bold text-slate-900">{{ $report->report_code }} · {{ $report->waterLevelLabel() }}</p>
                        <p class="text-xs text-slate-600">{{ $report->description }}</p>
                    </div>
                    <a href="{{ route('desa.verifikasi', ['report_id' => $report->id]) }}" class="px-3 py-1.5 rounded-lg bg-slate-100 text-xs font-bold text-slate-700">
                        Periksa
                    </a>
                </div>
            @empty
                <p class="text-sm text-slate-500 py-4">Belum ada laporan masuk untuk desa ini.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
