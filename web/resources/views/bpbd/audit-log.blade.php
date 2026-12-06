@extends('layouts.app')

@section('title', 'Audit Log — Admin BPBD')

@section('content')
<div class="max-w-7xl mx-auto px-4 py-6 space-y-4">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-xl font-extrabold text-slate-900">Audit Log Aktivitas Sistem</h1>
            <p class="text-xs text-slate-500">Mencatat pembuatan laporan, verifikasi, perubahan posko, status siaga, dan publikasi layer.</p>
        </div>
        <a href="{{ route('bpbd.rekap.csv') }}" class="px-4 py-2 rounded-xl bg-[#1786B4] hover:bg-[#0A3C55] text-white text-xs font-bold transition-all">Ekspor Rekap CSV</a>
    </div>

    <div class="bg-white border border-slate-200 rounded-2xl overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-xs text-slate-500 bg-slate-50 border-b border-slate-200">
                    <th class="p-3">Waktu</th>
                    <th class="p-3">Pengguna</th>
                    <th class="p-3">Aksi</th>
                    <th class="p-3">Keterangan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($logs as $log)
                    <tr>
                        <td class="p-3 text-xs text-slate-500 whitespace-nowrap">{{ $log->created_at?->format('d M Y H:i') }}</td>
                        <td class="p-3 font-semibold text-xs">{{ $log->user?->name ?? 'Sistem' }}</td>
                        <td class="p-3 text-xs font-mono text-[#1786B4]">{{ $log->action }}</td>
                        <td class="p-3 text-xs text-slate-700">{{ $log->description }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
