@extends('layouts.app')

@section('title', 'Verifikasi Laporan Masuk — Operator Desa')

@section('content')
<div class="space-y-5 w-full">

    <!-- 1. TOP HEADER BAR: KONSISTEN DENGAN IDENTITAS VISUAL JAGESAMBAS -->
    <header class="bg-white border border-[#AEC3B0]/40 rounded-3xl p-3 md:py-2.5 md:px-4 shadow-sm flex items-center justify-between gap-2">
        <!-- Sisi Kiri: Judul & Subjudul -->
        <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-xl bg-[#E3EED4] text-[#0F2A1D] flex items-center justify-center font-extrabold shadow-inner shrink-0">
                <svg class="w-4 h-4 text-[#0F2A1D]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <div>
                <h1 class="text-sm md:text-base font-extrabold text-[#0F2A1D] tracking-tight leading-tight">Verifikasi Laporan Masuk · Desa {{ $village->name }}</h1>
                <p class="text-[10px] md:text-[11px] text-[#6B9071] font-medium leading-none">Kec. {{ $village->district?->name ?? 'Sambas' }} · Validasi laporan warga desa Anda sebelum ditayangkan di peta publik</p>
            </div>
        </div>

        <!-- Sisi Kanan: Badge Identitas Operator Desa -->
        <div class="flex items-center gap-2 pl-2 pr-3 py-1 rounded-xl bg-[#F8FAF9] border border-[#AEC3B0]/60 shrink-0">
            <div class="w-7 h-7 rounded-lg bg-[#0F2A1D] text-[#E3EED4] flex items-center justify-center text-xs font-bold shadow-xs shrink-0">
                <span>{{ strtoupper(substr(auth()->user()->name ?? 'OP', 0, 2)) }}</span>
            </div>
            <div class="text-left hidden sm:block">
                <p class="text-xs font-extrabold text-[#0F2A1D] leading-tight">{{ auth()->user()->name }}</p>
                <span class="text-[8px] uppercase font-bold text-[#1B6B3A] tracking-wider">OPERATOR DESA · {{ $village->name }}</span>
            </div>
        </div>
    </header>

    @if(session('success'))
        <div class="p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold flex items-center gap-2 shadow-xs">
            <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
            </svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <!-- 2. TATA LETAK 2 KOLOM (grid-cols-12, gap-6) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        
        <!-- KOLOM KIRI (lg:col-span-5): DAFTAR ANTREAN LAPORAN & FILTER -->
        <div class="lg:col-span-5 space-y-3">
            <!-- Filter Status Tab Cepat -->
            <div class="bg-white border border-[#AEC3B0]/40 rounded-2xl p-2 shadow-xs flex items-center gap-1 overflow-x-auto text-xs font-bold">
                <a href="{{ route('desa.verifikasi') }}" 
                   class="px-3 py-1.5 rounded-xl transition-all {{ !request('status') ? 'bg-[#0F2A1D] text-[#E3EED4]' : 'text-slate-600 hover:bg-slate-100' }}">
                    Semua ({{ $reports->count() }})
                </a>
                <a href="{{ route('desa.verifikasi', ['status' => 'menunggu']) }}" 
                   class="px-2.5 py-1.5 rounded-xl transition-all {{ request('status') === 'menunggu' ? 'bg-amber-500 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
                    Menunggu
                </a>
                <a href="{{ route('desa.verifikasi', ['status' => 'sedang_ditinjau']) }}" 
                   class="px-2.5 py-1.5 rounded-xl transition-all {{ request('status') === 'sedang_ditinjau' ? 'bg-sky-600 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
                    Ditinjau
                </a>
                <a href="{{ route('desa.verifikasi', ['status' => 'terverifikasi']) }}" 
                   class="px-2.5 py-1.5 rounded-xl transition-all {{ request('status') === 'terverifikasi' ? 'bg-[#1B6B3A] text-white' : 'text-slate-600 hover:bg-slate-100' }}">
                    Terverifikasi
                </a>
            </div>

            <!-- List Laporan -->
            <div class="space-y-2.5 max-h-[calc(100vh-220px)] overflow-y-auto pr-1">
                @forelse($reports as $report)
                    <a href="{{ route('desa.verifikasi', array_merge(request()->query(), ['report_id' => $report->id])) }}"
                       class="block bg-white border-2 {{ $selectedReport && $selectedReport->id === $report->id ? 'border-[#1B6B3A] ring-2 ring-[#E3EED4] shadow-md' : 'border-slate-200/80 hover:border-slate-300' }} rounded-2xl p-4 transition-all space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-extrabold text-[#0F2A1D]">{{ $report->report_code }}</span>
                            @if($report->status === 'terverifikasi')
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">Terverifikasi</span>
                            @elseif($report->status === 'sedang_ditinjau')
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-sky-100 text-sky-800">Sedang Ditinjau</span>
                            @elseif($report->status === 'ditolak')
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-red-100 text-red-800">Ditolak</span>
                            @else
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">Menunggu</span>
                            @endif
                        </div>
                        
                        <div>
                            <p class="text-xs font-extrabold text-slate-800">{{ $report->waterLevelLabel() }}</p>
                            <p class="text-[11px] text-slate-600 line-clamp-2 mt-0.5">{{ $report->description }}</p>
                        </div>

                        <div class="flex items-center justify-between pt-1 border-t border-slate-100 text-[10px] text-slate-400">
                            <span>Pelapor: {{ $report->reporter?->name ?? 'Warga Sambas' }}</span>
                            <span>{{ $report->created_at->diffForHumans() }}</span>
                        </div>

                        @if($report->is_duplicate_suspected)
                            <div class="px-2 py-1 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 text-[10px] font-bold flex items-center gap-1.5">
                                <span>⚠️</span>
                                <span>Potensi Duplikat (lokasi &amp; waktu berdekatan)</span>
                            </div>
                        @endif
                    </a>
                @empty
                    <div class="bg-white border border-slate-200 rounded-2xl p-8 text-center text-slate-400 text-xs">
                        Tidak ada laporan warga pada filter ini.
                    </div>
                @endforelse
            </div>
        </div>

        <!-- KOLOM KANAN (lg:col-span-7): PANEL DETAIL & TINDAKAN VERIFIKASI (STICKY) -->
        <div class="lg:col-span-7 lg:sticky lg:top-4 space-y-4">
            @if($selectedReport)
                <form method="POST" action="{{ route('desa.verifikasi.update', $selectedReport) }}"
                      class="bg-white border border-[#AEC3B0]/40 rounded-3xl p-5 md:p-6 space-y-5 shadow-sm">
                    @csrf
                    @method('PATCH')

                    <!-- Header Panel Terpilih -->
                    <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-slate-100">
                        <div>
                            <span class="text-[10px] uppercase font-bold text-[#6B9071] tracking-wider">Pemeriksaan Laporan</span>
                            <h2 class="text-lg font-black text-[#0F2A1D]">{{ $selectedReport->report_code }}</h2>
                            <p class="text-xs text-slate-500">
                                Pelapor: <span class="font-bold text-slate-700">{{ $selectedReport->reporter?->name ?? 'Anonim' }}</span> · 
                                {{ $selectedReport->created_at->translatedFormat('d F Y, H:i') }} WIB
                            </p>
                        </div>
                        <div class="text-right">
                            <span class="px-3 py-1 rounded-full text-xs font-bold {{ $selectedReport->status === 'terverifikasi' ? 'bg-emerald-100 text-emerald-800' : ($selectedReport->status === 'sedang_ditinjau' ? 'bg-sky-100 text-sky-800' : 'bg-amber-100 text-amber-800') }}">
                                Status: {{ $statusLabels[$selectedReport->status] ?? $selectedReport->status }}
                            </span>
                        </div>
                    </div>

                    <!-- Foto Lapangan & Narasi Warga -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <p class="text-xs font-bold text-slate-700 mb-1.5">Foto Bukti Lapangan</p>
                            @if($selectedReport->photo_path)
                                <img src="{{ asset('storage/' . $selectedReport->photo_path) }}" alt="Foto laporan" class="w-full h-48 object-cover rounded-2xl border border-slate-200 shadow-xs">
                            @else
                                <div class="w-full h-48 rounded-2xl bg-slate-100 border border-dashed border-slate-300 flex flex-col items-center justify-center text-slate-400 p-4 text-center">
                                    <svg class="w-8 h-8 text-slate-300 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                    </svg>
                                    <span class="text-xs">Tidak ada lampiran foto</span>
                                </div>
                            @endif
                        </div>

                        <div class="space-y-3">
                            <div class="p-3.5 rounded-2xl bg-[#F8FAF9] border border-slate-200 text-xs text-slate-700 space-y-1">
                                <p class="font-bold text-slate-500">Narasi Laporan Warga:</p>
                                <p class="leading-relaxed font-medium">"{{ $selectedReport->description }}"</p>
                            </div>
                            <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200 text-[11px] text-slate-600 space-y-1">
                                <p class="font-bold text-slate-500">Koordinat GPS Pelapor:</p>
                                <p class="font-mono text-[#0F2A1D]">{{ $selectedReport->latitude }}, {{ $selectedReport->longitude }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Blok Koreksi Lokasi & Parameter Air -->
                    <div class="p-4 rounded-2xl bg-[#F8FAF9] border border-[#AEC3B0]/60 space-y-3">
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-extrabold text-[#0F2A1D]">Koreksi Data &amp; Lokasi Dusun</span>
                            <span class="px-2 py-0.5 rounded-full bg-[#E3EED4] text-[#0F2A1D] text-[9px] font-bold">Validasi Operator</span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Dusun</label>
                                <input type="text" name="dusun" value="{{ old('dusun', $selectedReport->ai_extracted_json['dusun'] ?? 'Belum diketahui') }}"
                                       class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs bg-white focus:ring-2 focus:ring-[#1B6B3A] outline-none">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">RT / RW</label>
                                <input type="text" name="rt_rw" value="{{ old('rt_rw', $selectedReport->ai_extracted_json['rt_rw'] ?? 'Belum diketahui') }}"
                                       class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs bg-white focus:ring-2 focus:ring-[#1B6B3A] outline-none">
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Ketinggian Air Terverifikasi</label>
                            <select name="water_level" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs bg-white focus:ring-2 focus:ring-[#1B6B3A] outline-none">
                                @foreach($waterLevels as $k => $lbl)
                                    <option value="{{ $k }}" @selected($selectedReport->water_level === $k)>{{ $lbl }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <!-- Input Catatan Petugas (Penting: Tampil di Riwayat Laporan Warga) -->
                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between">
                            <label class="block text-xs font-bold text-[#0F2A1D]">
                                Catatan Petugas Verifikasi untuk Pelapor
                            </label>
                            <span class="text-[10px] text-[#6B9071] font-semibold">Tampil di Riwayat Laporan Warga</span>
                        </div>
                        <textarea name="verifier_note" rows="3" 
                                  placeholder="Contoh: Laporan terverifikasi. Tim relawan posko desa telah meluncur ke lokasi RT 02 untuk evakuasi awal." 
                                  class="w-full rounded-2xl border border-slate-300 px-3.5 py-2.5 text-xs text-slate-800 placeholder:text-slate-400 focus:ring-2 focus:ring-[#1B6B3A] focus:border-[#1B6B3A] outline-none transition-all">{{ old('verifier_note', $selectedReport->verifier_note) }}</textarea>
                    </div>

                    <!-- Tombol Aksi Verifikasi -->
                    <div class="pt-2 border-t border-slate-100 flex flex-wrap items-center gap-2.5">
                        <!-- 1. Terverifikasi -->
                        <button type="submit" name="status" value="terverifikasi" 
                                class="px-4 py-2.5 rounded-xl bg-[#1B6B3A] hover:bg-[#14532D] text-white text-xs font-black shadow-sm transition-all flex items-center gap-1.5 cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                            </svg>
                            <span>Terverifikasi (Tayang di Peta)</span>
                        </button>

                        <!-- 2. Sedang Ditinjau -->
                        <button type="submit" name="status" value="sedang_ditinjau" 
                                class="px-4 py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-black shadow-sm transition-all cursor-pointer">
                            Sedang Ditinjau
                        </button>

                        <!-- 3. Minta Perbaikan -->
                        <button type="submit" name="status" value="memerlukan_perbaikan" 
                                class="px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-black shadow-sm transition-all cursor-pointer">
                            Minta Perbaikan
                        </button>

                        <!-- 4. Tolak Laporan -->
                        <button type="submit" name="status" value="ditolak" 
                                class="px-4 py-2.5 rounded-xl border border-red-300 bg-red-50 hover:bg-red-100 text-red-700 text-xs font-black shadow-sm transition-all cursor-pointer">
                            Tolak Laporan
                        </button>
                    </div>
                </form>
            @else
                <div class="bg-white border border-slate-200 rounded-3xl p-12 text-center text-slate-400 text-xs space-y-2">
                    <div class="w-12 h-12 rounded-full bg-slate-100 mx-auto flex items-center justify-center text-xl">📋</div>
                    <p class="font-bold text-slate-600">Pilih laporan di kolom kiri</p>
                    <p class="text-slate-400">Rincian narasi, foto, dan tombol verifikasi akan muncul di panel ini.</p>
                </div>
            @endif
        </div>

    </div>

</div>
@endsection
