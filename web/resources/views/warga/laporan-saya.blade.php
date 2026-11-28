@extends('layouts.app')

@section('title', 'Lacak Laporan Saya — JageSambas')

@section('content')
<!-- Lacak Laporan Saya dengan Timeline Vertikal 4 Tahap sesuai Mockup #5 (05_ios_detail_desa_dan_lacak.png) -->
<div class="max-w-3xl w-full mx-auto px-4 py-6 space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-extrabold text-slate-900">Lacak Laporan Saya</h1>
            <p class="text-xs text-slate-500">Pantau tahapan verifikasi laporan Anda secara transparan dengan privasi terlindungi.</p>
        </div>
        <a href="{{ route('warga.lapor') }}" class="px-4 py-2 rounded-xl bg-[#1B6B3A] text-white text-xs font-extrabold shadow-xs hover:bg-[#14532D]">
            + Lapor Banjir Baru
        </a>
    </div>

    <div class="space-y-4">
        @forelse($reports as $report)
            @php
                $st = $report->status;
                $isVerified = $st === \App\Models\FloodReport::STATUS_TERVERIFIKASI;
                $isRejected = $st === \App\Models\FloodReport::STATUS_DITOLAK;
                $isRevision = $st === \App\Models\FloodReport::STATUS_PERBAIKAN;
                $badgeStyle = match($st) {
                    'terverifikasi' => 'bg-[#E4F0E7] text-[#1B6B3A] border-[#C6DACB]',
                    'ditolak' => 'bg-red-100 text-red-700 border-red-200',
                    'memerlukan_perbaikan' => 'bg-amber-100 text-amber-800 border-amber-200',
                    default => 'bg-amber-50 text-amber-800 border-amber-200',
                };
                $ai = $report->ai_extracted_json ?? [];
            @endphp
            <div class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm space-y-5">
                <!-- Header Kode Laporan & Status -->
                <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100">
                    <div>
                        <span class="text-[11px] font-bold uppercase text-slate-400">Kode Laporan</span>
                        <h2 class="text-lg font-extrabold text-slate-900">#{{ $report->report_code }}</h2>
                    </div>
                    <span class="px-3.5 py-1 rounded-full text-xs font-extrabold border {{ $badgeStyle }}">
                        {{ $statusLabels[$st] ?? $st }}
                    </span>
                </div>

                <!-- Timeline Progres 4 Langkah (Persis Mockup #5) -->
                <div class="space-y-3 pl-1">
                    <!-- Step 1 -->
                    <div class="flex items-start gap-3">
                        <span class="w-6 h-6 rounded-full bg-[#1B6B3A] text-white flex items-center justify-center text-xs font-bold shrink-0">✓</span>
                        <div class="text-xs">
                            <p class="font-extrabold text-slate-900">Laporan &amp; Foto Diterima</p>
                            <p class="text-slate-500">{{ $report->created_at?->format('d M Y · H:i') }} WIB · Lokasi GPS tervalidasi di Desa {{ $report->village?->name }}</p>
                        </div>
                    </div>

                    <!-- Step 2 -->
                    <div class="flex items-start gap-3">
                        <span class="w-6 h-6 rounded-full bg-[#1B6B3A] text-white flex items-center justify-center text-xs font-bold shrink-0">✓</span>
                        <div class="text-xs">
                            <p class="font-extrabold text-slate-900">Dirapikan oleh Layanan AI (Zero-Hallucination)</p>
                            <p class="text-slate-500">
                                Dusun: <strong>{{ $ai['dusun'] ?? 'Belum diketahui' }}</strong> · RT/RW: <strong>{{ $ai['rt_rw'] ?? 'Belum diketahui' }}</strong> · Tinggi Air: <strong>{{ $report->waterLevelLabel() }}</strong>
                            </p>
                        </div>
                    </div>

                    <!-- Step 3 -->
                    <div class="flex items-start gap-3">
                        <span class="w-6 h-6 rounded-full {{ $isVerified ? 'bg-[#1B6B3A] text-white' : ($isRejected ? 'bg-red-600 text-white' : 'bg-amber-400 text-slate-900') }} flex items-center justify-center text-xs font-bold shrink-0">
                            {{ $isVerified ? '✓' : ($isRejected ? '✕' : '⏳') }}
                        </span>
                        <div class="text-xs">
                            <p class="font-extrabold text-slate-900">Pemeriksaan Operator Desa {{ $report->village?->name }}</p>
                            <p class="text-slate-500">
                                @if($isVerified)
                                    Telah diverifikasi petugas desa pada {{ $report->verified_at?->format('d M Y · H:i') }} WIB.
                                @elseif($isRevision)
                                    Petugas meminta perbaikan data laporan.
                                @elseif($isRejected)
                                    Laporan ditolak oleh petugas verifikasi.
                                @else
                                    Petugas desa sedang memeriksa kecocokan lokasi dan foto lapangan.
                                @endif
                            </p>
                            @if($report->verifier_note)
                                <p class="mt-1 px-3 py-1.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 font-semibold">
                                    Catatan Petugas: "{{ $report->verifier_note }}"
                                </p>
                            @endif
                        </div>
                    </div>

                    <!-- Step 4 -->
                    <div class="flex items-start gap-3">
                        <span class="w-6 h-6 rounded-full {{ $isVerified ? 'bg-[#1B6B3A] text-white' : 'bg-slate-200 text-slate-500' }} flex items-center justify-center text-xs font-bold shrink-0">
                            {{ $isVerified ? '✓' : '•' }}
                        </span>
                        <div class="text-xs">
                            <p class="font-extrabold {{ $isVerified ? 'text-slate-900' : 'text-slate-400' }}">Tayang di Peta Publik</p>
                            <p class="text-slate-500">
                                {{ $isVerified ? 'Sudah tampil di Peta Publik (koordinat dibulatkan ~1,1 km demi privasi Anda).' : 'Menunggu persetujuan Operator Desa sebelum ditampilkan ke publik.' }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Ringkasan Laporan Anda -->
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-2 text-xs">
                    <p class="font-extrabold text-slate-800">Ringkasan Laporan Anda</p>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 text-slate-600">
                        <div>Tinggi Air: <strong class="text-slate-900">{{ $report->waterLevelLabel() }}</strong></div>
                        <div>Lokasi: <strong class="text-slate-900">Desa {{ $report->village?->name }}</strong></div>
                        <div>Dusun: <strong class="text-slate-900">{{ $ai['dusun'] ?? 'Belum diketahui' }}</strong></div>
                    </div>
                    <p class="text-slate-700 italic">"{{ $report->description }}"</p>
                </div>

                <!-- Banner Privasi Sesuai Mockup #5 -->
                <div class="px-4 py-2.5 rounded-2xl bg-[#F2F8F4] border border-[#C6DACB] flex items-center gap-2.5 text-xs text-[#1B6B3A]">
                    <span>🔒</span>
                    <span class="font-bold">Identitas Anda Terlindungi — Nama, nomor HP, dan titik persis rumah tidak ditampilkan di peta publik.</span>
                </div>
            </div>
        @empty
            <div class="bg-white border border-slate-200 rounded-3xl p-10 text-center space-y-2">
                <p class="text-base font-extrabold text-slate-800">Belum ada laporan banjir yang Anda kirim</p>
                <p class="text-xs text-slate-500">Jika terjadi genangan di sekitar Anda, kirim laporan cepat agar segera diverifikasi petugas desa.</p>
            </div>
        @endforelse
    </div>
</div>
@endsection
