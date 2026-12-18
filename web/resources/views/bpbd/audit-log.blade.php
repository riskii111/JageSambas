@extends('layouts.app')

@section('title', 'Audit Log | Admin BPBD')

@section('content')
<div class="space-y-5 w-full">

    <!-- 1. TOP HEADER BAR: KONSISTEN DENGAN IDENTITAS VISUAL JAGESAMBAS -->
    <header class="bg-white border border-[#E5E9F0] rounded-2xl px-4 py-3 shadow-2xs flex items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
            <div class="w-9 h-9 rounded-xl bg-[#162A45] text-[#FDBA74] flex items-center justify-center font-extrabold shadow-inner shrink-0 border border-[#162A45]">
                <svg class="w-4 h-4 text-[#FDBA74]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
            </div>
            <div class="min-w-0">
                <h1 class="text-sm md:text-base font-extrabold text-[#162A45] tracking-tight leading-tight truncate">Audit Log Aktivitas Sistem</h1>
                <p class="text-[11px] text-[#5A6B82] font-medium leading-snug mt-0.5 truncate">Mencatat pembuatan laporan, verifikasi, perubahan posko, status siaga, dan publikasi layer</p>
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

        <!-- Stacked Card di Mobile (<768px) -->
        <div class="md:hidden divide-y divide-[#E5E9F0] border-t border-[#E5E9F0]">
            @forelse($logs as $log)
                <div class="py-3.5 space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            @include('components.user-avatar', [
                                'userId' => $log->user_id,
                                'name' => $log->user?->name ?? 'Sistem',
                                'sizeClass' => 'w-7 h-7 rounded-lg text-[11px] shrink-0',
                                'bgClass' => $log->user_id ? 'bg-[#162A45] text-[#FDBA74] border border-[#F26513]/40' : 'bg-[#F5F7FA] text-[#5A6B82] border border-[#E5E9F0]',
                            ])
                            <span class="font-bold text-xs text-[#162A45] truncate">{{ $log->user?->name ?? 'Sistem' }}</span>
                        </div>
                        <span class="text-[11px] text-[#5A6B82] shrink-0">{{ $log->created_at?->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB</span>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-[#F8F9FB] border border-[#E5E9F0] text-[11px] font-mono font-bold text-[#1D3557]">{{ $log->action }}</span>
                    </div>
                    <p class="text-xs text-slate-700 leading-relaxed">{{ $log->description }}</p>
                </div>
            @empty
                <div class="py-8 text-center text-xs text-[#5A6B82]">Belum ada catatan aktivitas audit.</div>
            @endforelse
        </div>

        <!-- Tabel di Desktop (>=768px) -->
        <div class="hidden md:block overflow-x-auto">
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
                                        'sizeClass' => 'w-6 h-6 rounded-lg text-[11px]',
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
