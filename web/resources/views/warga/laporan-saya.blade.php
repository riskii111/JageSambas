@extends('layouts.app')

@section('title', 'Laporan Saya — JageSambas')

@section('content')
<div class="max-w-4xl mx-auto px-4 py-6 space-y-4">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-xl font-extrabold text-slate-900">Laporan Saya</h1>
            <p class="text-xs text-slate-500">Hanya menampilkan riwayat laporan milik Anda sendiri. Identitas Anda tidak ditampilkan ke publik.</p>
        </div>
        <a href="{{ route('warga.lapor') }}" class="px-4 py-2 rounded-xl bg-[#1B6B3A] text-white text-xs font-bold">+ Lapor Banjir</a>
    </div>

    <div class="space-y-3">
        @forelse($reports as $report)
            <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="space-y-1">
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-extrabold text-slate-900">{{ $report->report_code }}</span>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-[#E4F0E7] text-[#1B6B3A]">
                            {{ $statusLabels[$report->status] ?? $report->status }}
                        </span>
                    </div>
                    <p class="text-sm font-bold text-slate-800">Desa {{ $report->village?->name }} · {{ $report->waterLevelLabel() }}</p>
                    <p class="text-xs text-slate-600">{{ $report->description }}</p>
                    @if($report->verifier_note)
                        <p class="text-xs text-amber-700 font-semibold mt-1">Catatan Petugas: {{ $report->verifier_note }}</p>
                    @endif
                </div>
                <span class="text-xs text-slate-400 whitespace-nowrap">{{ $report->created_at?->format('d M Y H:i') }}</span>
            </div>
        @empty
            <div class="bg-white border border-slate-200 rounded-2xl p-8 text-center text-sm text-slate-500">
                Belum ada laporan yang Anda kirim.
            </div>
        @endforelse
    </div>
</div>
@endsection
