@extends('layouts.app')

@section('content')
<div class="p-4 lg:p-6 max-w-7xl mx-auto space-y-5">
    {{-- Header --}}
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm flex flex-wrap items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-slate-100 text-slate-700 border border-slate-300">
                    Akuntabilitas Tata Kelola Pemerintahan
                </span>
                <span class="text-xs text-slate-500">Jejak Audit Permanen (Immutable Log)</span>
            </div>
            <h1 class="text-xl font-bold text-slate-900 mt-1">Log Audit Keputusan Resmi & Verifikasi Lapangan</h1>
            <p class="text-xs text-slate-500 mt-0.5">
                Rekam jejak seluruh penetapan status resmi desa oleh BPBD, verifikasi laporan warga oleh Operator Desa, dan pembaruan posko pengungsian.
            </p>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('bpbd.rekap.csv') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-[#1B5E37] hover:bg-[#14492A] text-white text-xs font-semibold">
                Unduh Rekap CSV
            </a>
        </div>
    </div>

    {{-- Audit Table --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead class="bg-slate-100 text-slate-600 uppercase text-[10px] font-bold tracking-wider">
                    <tr>
                        <th class="py-3 px-4 border-b border-slate-200">Waktu (WIB)</th>
                        <th class="py-3 px-4 border-b border-slate-200">Pelaksana & Peran</th>
                        <th class="py-3 px-4 border-b border-slate-200">Jenis Tindakan</th>
                        <th class="py-3 px-4 border-b border-slate-200">Entitas / Wilayah</th>
                        <th class="py-3 px-4 border-b border-slate-200">Keterangan & Detail</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse($logs as $log)
                        @php
                            $actionBadge = match($log->action) {
                                'update_official_alert' => 'bg-rose-50 text-rose-800 border-rose-200',
                                'verify_report'         => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                                default                 => 'bg-slate-100 text-slate-700 border-slate-200',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/80">
                            <td class="py-3 px-4 font-mono-num text-[11px] text-slate-600 whitespace-nowrap">
                                {{ $log->created_at?->format('d M Y, H:i:s') }}
                            </td>
                            <td class="py-3 px-4">
                                <p class="font-bold text-slate-900">{{ $log->user?->name ?? 'Sistem Otomatis' }}</p>
                                <p class="text-[10px] uppercase tracking-wider text-slate-500">{{ $log->user?->roleLabel() ?? 'System' }}</p>
                            </td>
                            <td class="py-3 px-4">
                                <span class="px-2 py-0.5 rounded border text-[11px] font-mono-num font-semibold {{ $actionBadge }}">
                                    {{ $log->action }}
                                </span>
                            </td>
                            <td class="py-3 px-4 font-mono-num text-[11px] text-slate-700">
                                {{ $log->target_type }} #{{ $log->target_id }}
                            </td>
                            <td class="py-3 px-4 text-slate-700">
                                <p class="font-medium text-slate-900">{{ $log->description }}</p>
                                @if(!empty($log->meta_json))
                                    <p class="text-[11px] font-mono-num text-slate-500 mt-0.5">
                                        Meta: {{ json_encode($log->meta_json, JSON_UNESCAPED_UNICODE) }}
                                    </p>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8 text-center text-slate-500">Belum ada catatan pada Audit Log.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
