@extends('layouts.app')

@section('title', 'Audit Log, Rekapitulasi & Kelola Operator Desa — Admin BPBD')

@section('content')
<!-- Audit Log, Rekapitulasi & Kelola Operator Desa sesuai Mockup #10 (10_desktop_bpbd_audit_log_dan_rekap.png) -->
<div class="p-6 max-w-7xl mx-auto space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900">Audit Log, Rekapitulasi &amp; Kelola Operator Desa</h1>
            <p class="text-xs font-medium text-slate-500">Seluruh aktivitas verifikasi, penetapan status siaga, dan publikasi peta tercatat otomatis</p>
        </div>
        <span class="text-xs font-extrabold text-[#14492A]">Pusdalops BPBD Kab. Sambas</span>
    </div>

    <!-- Banner Atas: Unduh Rekapitulasi Kebencanaan (Persis Mockup #10) -->
    <div class="bg-white border border-slate-200 rounded-3xl p-5 shadow-2xs flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="text-base font-extrabold text-slate-900">Unduh Rekapitulasi Kebencanaan</h2>
            <p class="text-xs text-slate-500">Ekspor laporan kejadian terverifikasi untuk laporan dinas kabupaten</p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 text-xs font-bold">
            <span class="px-4 py-2 rounded-xl border border-slate-200 bg-slate-50 text-slate-700">
                {{ now()->subDays(7)->format('d') }} – {{ now()->format('d M Y') }}
            </span>
            <span class="px-4 py-2 rounded-xl border border-slate-200 bg-slate-50 text-slate-700">
                Semua Kecamatan (19)
            </span>
            <a href="{{ route('bpbd.rekap.csv') }}"
               class="px-4 py-2 rounded-xl border-2 border-[#14492A] text-[#14492A] font-extrabold hover:bg-emerald-50">
                Ekspor CSV
            </a>
            <button type="button" onclick="window.print()"
                    class="px-4 py-2 rounded-xl bg-[#14492A] text-white font-extrabold hover:bg-[#0F381F]">
                Unduh PDF / Cetak
            </button>
        </div>
    </div>

    <!-- Grid 2 Kolom: Audit Log Aktivitas Sistem (8/12) + Akun Operator Desa (4/12) (Persis Mockup #10) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <!-- Kolom Kiri: Audit Log Aktivitas Sistem -->
        <div class="lg:col-span-8 bg-white border border-slate-200 rounded-3xl p-6 shadow-2xs space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-extrabold text-slate-900">Audit Log Aktivitas Sistem</h2>
                <span class="px-3 py-1 rounded-full bg-slate-100 text-slate-600 text-xs font-bold">Tercatat Otomatis</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-xs">
                    <thead>
                        <tr class="text-left text-slate-400 border-b border-slate-200">
                            <th class="py-2.5 pr-3">Waktu</th>
                            <th class="py-2.5 pr-3">Pengguna &amp; Role</th>
                            <th class="py-2.5 pr-3">Aktivitas</th>
                            <th class="py-2.5 pr-3">Wilayah</th>
                            <th class="py-2.5">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($logs as $log)
                            @php
                                $act = $log->action;
                                [$pillText, $pillClass] = match(true) {
                                    str_contains($act, 'publish') => ['Published', 'bg-[#E4F0E7] text-[#1B6B3A]'],
                                    str_contains($act, 'official_alert') => ['Resmi', 'bg-amber-100 text-amber-800'],
                                    str_contains($act, 'posko') => ['Aktif', 'bg-sky-100 text-sky-800'],
                                    default => ['Selesai', 'bg-[#E4F0E7] text-[#1B6B3A]'],
                                };
                                $roleLabel = match($log->user?->role) {
                                    'admin_bpbd' => 'Admin BPBD',
                                    'operator_desa' => 'Operator Desa',
                                    'warga' => 'Warga Pelapor',
                                    default => 'Sistem',
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/70">
                                <td class="py-3 pr-3 font-extrabold text-slate-900 whitespace-nowrap">
                                    {{ $log->created_at?->format('H.i') }} WIB
                                    <span class="block text-[10px] font-medium text-slate-400">{{ $log->created_at?->format('d M Y') }}</span>
                                </td>
                                <td class="py-3 pr-3">
                                    <span class="font-extrabold text-slate-900 block">{{ $log->user?->name ?? 'Sistem' }}</span>
                                    <span class="text-[11px] text-slate-500">{{ $roleLabel }}</span>
                                </td>
                                <td class="py-3 pr-3 text-slate-700 font-medium">{{ $log->description }}</td>
                                <td class="py-3 pr-3 font-semibold text-slate-600">
                                    {{ $log->user?->village?->name ? ('Desa ' . $log->user->village->name) : 'Kab. Sambas' }}
                                </td>
                                <td class="py-3">
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-extrabold {{ $pillClass }}">
                                        {{ $pillText }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Kolom Kanan: Akun Operator Desa (Persis Mockup #10) -->
        <div class="lg:col-span-4 bg-white border border-slate-200 rounded-3xl p-6 shadow-2xs flex flex-col justify-between space-y-4">
            <div class="space-y-3.5">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-extrabold text-slate-900">Akun Operator Desa</h2>
                    <a href="{{ route('bpbd.operator') }}"
                       class="px-3.5 py-1.5 rounded-xl bg-[#14492A] text-white text-xs font-extrabold hover:bg-[#0F381F]">
                        + Tambah
                    </a>
                </div>

                <div class="space-y-2.5">
                    @foreach(($operators ?? collect()) as $op)
                        @php
                            $parts = preg_split('/\s+/', trim($op->name)) ?: ['O'];
                            $initials = strtoupper(substr($parts[0], 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : ''));
                        @endphp
                        <div class="p-3.5 rounded-2xl border border-slate-200 bg-slate-50/60 flex items-center justify-between gap-2.5">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-10 h-10 rounded-full bg-[#E4F0E7] text-[#1B6B3A] flex items-center justify-center text-xs font-extrabold shrink-0">
                                    {{ $initials }}
                                </div>
                                <div class="min-w-0">
                                    <p class="text-xs font-extrabold text-slate-900 truncate">{{ $op->name }}</p>
                                    <p class="text-[11px] text-slate-500 truncate">
                                        Desa {{ $op->village?->name ?? '-' }} · Kec. {{ $op->village?->district?->name ?? '-' }}
                                    </p>
                                </div>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full bg-[#E4F0E7] text-[#1B6B3A] text-[11px] font-extrabold shrink-0">
                                {{ $op->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="p-3.5 rounded-2xl bg-[#F2F8F4] border border-[#C6DACB] text-xs font-bold text-[#1B6B3A]">
                Setiap akun Operator Desa terkunci hanya pada 1 desa tugasnya.
            </div>
        </div>
    </div>
</div>
@endsection
