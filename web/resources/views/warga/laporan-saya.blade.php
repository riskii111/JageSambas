@extends('layouts.app')

@section('content')
<div class="max-w-5xl mx-auto p-4 lg:p-8 space-y-6">
    {{-- Header --}}
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm flex flex-wrap items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <a href="{{ route('public.map') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-[#1B5E37] hover:underline">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
                    Kembali ke Peta Publik
                </a>
                <span class="text-slate-300">·</span>
                <span class="text-xs text-slate-500">Transparansi Verifikasi 2 Tahap</span>
            </div>
            <h1 class="text-xl font-bold text-slate-900 mt-1">Lacak Status Laporan Banjir Saya</h1>
            <p class="text-xs text-slate-500 mt-0.5">
                Pantau progres verifikasi laporan oleh Operator Desa beserta hasil ekstraksi terstruktur.
            </p>
        </div>

        <div class="flex items-center gap-2.5">
            <a href="{{ route('warga.lapor') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-[#1B5E37] hover:bg-[#14492A] text-white text-xs font-semibold shadow-sm transition">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>
                Buat Laporan Baru
            </a>
        </div>
    </div>

    {{-- Report Timeline Cards --}}
    <div class="space-y-4">
        @forelse($reports as $r)
            @php
                $badge = match($r->status) {
                    'terverifikasi' => ['bg-emerald-100 text-emerald-800 border-emerald-300', 'Terverifikasi Desa · Tampil di Peta Publik'],
                    'ditolak'       => ['bg-rose-100 text-rose-800 border-rose-300', 'Ditolak / Tidak Valid'],
                    'sedang_ditinjau' => ['bg-sky-100 text-sky-800 border-sky-300', 'Sedang Ditinjau Operator Desa'],
                    'memerlukan_perbaikan' => ['bg-amber-100 text-amber-800 border-amber-300', 'Memerlukan Perbaikan Data'],
                    default         => ['bg-amber-100 text-amber-800 border-amber-300', 'Menunggu Verifikasi Operator Desa'],
                };
                $ext = $r->ai_extracted_json ?? [];
            @endphp
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                {{-- Top Bar --}}
                <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5">
                        <span class="font-mono-num text-xs font-bold text-slate-800 bg-white border border-slate-200 px-2.5 py-1 rounded">
                            {{ $r->report_code }}
                        </span>
                        <span class="text-xs font-bold text-slate-800">
                            Desa {{ $r->village?->name ?? 'Lokasi Belum Terpetakan' }}
                        </span>
                        @if($r->village?->district)
                            <span class="text-xs text-slate-500">· Kec. {{ $r->village->district->name }}</span>
                        @endif
                    </div>
                    <div class="flex items-center gap-2.5">
                        <span class="text-[11px] font-mono-num text-slate-500">{{ $r->created_at?->format('d M Y, H:i') }} WIB</span>
                        <span class="px-2.5 py-0.5 rounded border text-[11px] font-semibold {{ $badge[0] }}">
                            {{ $badge[1] }}
                        </span>
                    </div>
                </div>

                {{-- Body --}}
                <div class="p-5 grid grid-cols-1 lg:grid-cols-12 gap-5">
                    {{-- Left: Raw Report & Extracted JSON --}}
                    <div class="lg:col-span-7 space-y-3">
                        <div>
                            <p class="text-[10px] uppercase tracking-wider font-bold text-slate-400">Deskripsi Laporan & Estimasi Tinggi Air ({{ $r->waterLevelLabel() }})</p>
                            <p class="text-sm text-slate-800 mt-1 leading-relaxed bg-slate-50 p-3 rounded-lg border border-slate-200/80">
                                "{{ $r->description }}"
                            </p>
                        </div>

                        {{-- Extracted Fields Grid --}}
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 pt-1">
                            <div class="bg-slate-50 rounded-lg p-2.5 border border-slate-200/80">
                                <p class="text-[10px] text-slate-400 uppercase font-semibold">Dusun</p>
                                <p class="text-xs font-bold text-slate-800 mt-0.5">{{ $ext['dusun'] ?? 'Belum diketahui' }}</p>
                            </div>
                            <div class="bg-slate-50 rounded-lg p-2.5 border border-slate-200/80">
                                <p class="text-[10px] text-slate-400 uppercase font-semibold">RT / RW</p>
                                <p class="text-xs font-bold text-slate-800 mt-0.5">{{ $ext['rt_rw'] ?? 'Belum diketahui' }}</p>
                            </div>
                            <div class="bg-slate-50 rounded-lg p-2.5 border border-slate-200/80">
                                <p class="text-[10px] text-slate-400 uppercase font-semibold">Dampak Utama</p>
                                <p class="text-xs font-bold text-slate-800 mt-0.5">{{ $ext['dampak_utama'] ?? ($ext['dampak'] ?? 'Belum diketahui') }}</p>
                            </div>
                            <div class="bg-slate-50 rounded-lg p-2.5 border border-slate-200/80">
                                <p class="text-[10px] text-slate-400 uppercase font-semibold">Kebutuhan</p>
                                <p class="text-xs font-bold text-slate-800 mt-0.5">{{ $ext['kebutuhan_mendesak'] ?? 'Belum diketahui' }}</p>
                            </div>
                        </div>
                    </div>

                    {{-- Right: Verification Stepper --}}
                    <div class="lg:col-span-5 bg-slate-50 rounded-lg p-4 border border-slate-200 flex flex-col justify-between">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-3">Alur Verifikasi Laporan</p>
                            <ol class="space-y-3 text-xs">
                                <li class="flex items-start gap-2.5">
                                    <span class="w-5 h-5 rounded-full bg-emerald-600 text-white flex items-center justify-center text-[10px] font-bold shrink-0 mt-0.5">1</span>
                                    <div>
                                        <p class="font-semibold text-slate-800">Laporan & Foto Diterima Sistem</p>
                                        <p class="text-[11px] text-slate-500">Diekstrak ke format JSON & dipetakan ke poligon desa PostGIS.</p>
                                    </div>
                                </li>
                                <li class="flex items-start gap-2.5">
                                    <span class="w-5 h-5 rounded-full {{ $r->status === 'terverifikasi' ? 'bg-emerald-600 text-white' : ($r->status === 'ditolak' ? 'bg-rose-600 text-white' : 'bg-amber-500 text-white') }} flex items-center justify-center text-[10px] font-bold shrink-0 mt-0.5">2</span>
                                    <div>
                                        <p class="font-semibold text-slate-800">Verifikasi Operator Desa {{ $r->village?->name }}</p>
                                        @if($r->status === 'terverifikasi')
                                            <p class="text-[11px] text-emerald-700">Disetujui ({{ $r->verified_at?->format('d M H:i') }}). {{ $r->verifier_note }}</p>
                                        @elseif($r->status === 'ditolak')
                                            <p class="text-[11px] text-rose-700">Ditolak. Catatan: {{ $r->verifier_note ?? 'Data tidak sesuai kondisi lapangan' }}.</p>
                                        @else
                                            <p class="text-[11px] text-amber-700">Sedang diperiksa oleh petugas piket desa setempat.</p>
                                        @endif
                                    </div>
                                </li>
                            </ol>
                        </div>

                        <div class="mt-4 pt-2.5 border-t border-slate-200 flex items-center justify-between text-[11px] text-slate-500">
                            <span>Koordinat Publik (~1 km): <strong class="font-mono-num">{{ round($r->latitude, 2) }}, {{ round($r->longitude, 2) }}</strong></span>
                            @if($r->village_id)
                                <a href="{{ route('public.map', ['village_id' => $r->village_id]) }}" class="font-semibold text-[#1B5E37] hover:underline">Lihat di Peta →</a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="bg-white rounded-xl border border-slate-200 p-10 text-center">
                <p class="text-sm font-bold text-slate-800">Belum Ada Laporan Banjir</p>
                <p class="text-xs text-slate-500 mt-1">Laporan yang Anda kirimkan akan muncul di halaman ini beserta tahapan verifikasinya.</p>
                <a href="{{ route('warga.lapor') }}" class="inline-block mt-4 px-4 py-2 rounded-lg bg-[#1B5E37] text-white text-xs font-semibold">Kirim Laporan Pertama</a>
            </div>
        @endforelse
    </div>
</div>
@endsection
