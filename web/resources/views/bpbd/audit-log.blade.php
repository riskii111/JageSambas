@extends('layouts.app')

@section('title', 'Audit Log — Admin BPBD')

@section('content')
<div class="space-y-5 w-full">

    <!-- 1. TOP HEADER BAR: KONSISTEN DENGAN IDENTITAS VISUAL JAGESAMBAS -->
    <header class="bg-white border border-[#C2CCDF] rounded-3xl p-3 md:py-2.5 md:px-4 shadow-sm flex items-center justify-between gap-2">
        <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-xl bg-[#1F2C5D] text-white flex items-center justify-center font-extrabold shadow-inner shrink-0 border border-[#3A539F]/40">
                <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
            </div>
            <div>
                <h1 class="text-sm md:text-base font-extrabold text-[#1F2C5D] tracking-tight leading-tight">Audit Log Aktivitas Sistem</h1>
                <p class="text-[10px] md:text-[11px] text-[#829FB6] font-medium leading-none">Mencatat pembuatan laporan, verifikasi, perubahan posko, status siaga, dan publikasi layer</p>
            </div>
        </div>

        @include('components.profile-badge')
    </header>

    <div class="bg-white border border-[#C2CCDF] rounded-3xl p-5 shadow-xs space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-[#EEF2F8]">
            <div>
                <h2 class="text-sm font-extrabold text-[#1F2C5D]">Riwayat Jejak Audit BPBD</h2>
                <p class="text-[11px] text-[#829FB6]">Total {{ $logs->total() }} catatan aktivitas di sistem</p>
            </div>
            <a href="{{ route('bpbd.rekap.csv') }}" class="px-3.5 py-2 rounded-xl bg-[#3A539F] hover:bg-[#1F2C5D] text-white text-xs font-bold transition-all shadow-xs flex items-center gap-1.5">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                </svg>
                <span>Ekspor Rekap CSV</span>
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs text-[#829FB6] bg-[#F7F9FC] border-b border-[#C2CCDF]">
                        <th class="p-3 font-bold rounded-tl-xl">Waktu</th>
                        <th class="p-3 font-bold">Pengguna</th>
                        <th class="p-3 font-bold">Aksi</th>
                        <th class="p-3 font-bold rounded-tr-xl">Keterangan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#EEF2F8]">
                    @foreach($logs as $log)
                        <tr class="hover:bg-[#F7F9FC] transition-colors">
                            <td class="p-3 text-xs text-[#829FB6] whitespace-nowrap">{{ $log->created_at?->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB</td>
                            <td class="p-3 font-bold text-xs text-[#1F2C5D]">{{ $log->user?->name ?? 'Sistem' }}</td>
                            <td class="p-3 text-xs font-mono font-bold text-[#3A539F]">{{ $log->action }}</td>
                            <td class="p-3 text-xs text-slate-700">{{ $log->description }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="pt-2">
            {{ $logs->links() }}
        </div>
    </div>
</div>
@endsection
