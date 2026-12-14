@extends('layouts.app')

@section('title', 'Audit Log — Admin BPBD')

@section('content')
<div class="space-y-5 w-full">

    <!-- 1. TOP HEADER BAR: KONSISTEN DENGAN IDENTITAS VISUAL JAGESAMBAS -->
    <header class="bg-white border border-[#E5E9F0] rounded-3xl p-3 md:py-2.5 md:px-4 shadow-sm flex items-center justify-between gap-2">
        <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-xl bg-[#162A45] text-white flex items-center justify-center font-extrabold shadow-inner shrink-0 border border-[#1D3557]/40">
                <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
            </div>
            <div>
                <h1 class="text-sm md:text-base font-extrabold text-[#162A45] tracking-tight leading-tight">Audit Log Aktivitas Sistem</h1>
                <p class="text-[10px] md:text-[11px] text-[#5A6B82] font-medium leading-none">Mencatat pembuatan laporan, verifikasi, perubahan posko, status siaga, dan publikasi layer</p>
            </div>
        </div>

        @include('components.profile-badge')
    </header>

    <div class="bg-white border border-[#E5E9F0] rounded-3xl p-5 shadow-xs space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-[#F5F7FA]">
            <div>
                <h2 class="text-sm font-extrabold text-[#162A45]">Riwayat Jejak Audit BPBD</h2>
                <p class="text-[11px] text-[#5A6B82]">Total {{ $logs->total() }} catatan aktivitas di sistem</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs text-[#5A6B82] bg-[#F8F9FB] border-b border-[#E5E9F0]">
                        <th class="p-3 font-bold rounded-tl-xl">Waktu</th>
                        <th class="p-3 font-bold">Pengguna</th>
                        <th class="p-3 font-bold">Aksi</th>
                        <th class="p-3 font-bold rounded-tr-xl">Keterangan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#F5F7FA]">
                    @foreach($logs as $log)
                        <tr class="hover:bg-[#F8F9FB] transition-colors">
                            <td class="p-3 text-xs text-[#5A6B82] whitespace-nowrap">{{ $log->created_at?->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB</td>
                            <td class="p-3 font-bold text-xs text-[#162A45] whitespace-nowrap">
                                <div class="flex items-center gap-2">
                                    @include('components.user-avatar', [
                                        'userId' => $log->user_id,
                                        'name' => $log->user?->name ?? 'Sistem',
                                        'sizeClass' => 'w-6 h-6 rounded-lg text-[9px]',
                                        'bgClass' => $log->user_id ? 'bg-[#162A45] text-[#FDBA74] border border-[#F26513]/40' : 'bg-[#F5F7FA] text-[#5A6B82] border border-[#E5E9F0]',
                                    ])
                                    <span>{{ $log->user?->name ?? 'Sistem' }}</span>
                                </div>
                            </td>
                            <td class="p-3 text-xs font-mono font-bold text-[#1D3557]">{{ $log->action }}</td>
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
