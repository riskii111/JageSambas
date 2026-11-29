@extends('layouts.app')

@section('title', 'Verifikasi Laporan Masuk — Operator Desa')

@section('content')
<div class="space-y-6 w-full max-w-full">

    <!-- TOP HEADER BAR: PALET OPERATOR DESA (MIST, PLUM & WINE) -->
    <header class="bg-white border border-[#E4E4EC] rounded-3xl p-3 md:py-3 md:px-5 shadow-xs flex items-center justify-between gap-3">
        <!-- Sisi Kiri: Judul & Subjudul -->
        <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-2xl bg-[#E4E4EC] text-[#642444] flex items-center justify-center font-black shadow-inner shrink-0 border border-[#E4E4EC]">
                <svg class="w-5 h-5 text-[#642444]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <div>
                <h1 class="text-sm md:text-base font-extrabold text-[#0C0C14] tracking-tight leading-tight">Verifikasi Laporan Masuk · Desa {{ $village->name }}</h1>
                <p class="text-[11px] text-slate-500 font-medium leading-none mt-0.5">Kec. {{ $village->district?->name ?? 'Sambas' }} · Validasi laporan banjir warga sebelum ditayangkan di peta publik</p>
            </div>
        </div>

        <!-- Sisi Kanan: Badge Identitas Operator Desa -->
        <div class="flex items-center gap-2.5 pl-2.5 pr-3.5 py-1.5 rounded-2xl bg-[#F4F4F8] border border-[#E4E4EC] shrink-0">
            <div class="w-7 h-7 rounded-xl bg-[#642444] text-white flex items-center justify-center text-xs font-black shadow-xs shrink-0">
                <span>{{ strtoupper(substr(auth()->user()->name ?? 'OP', 0, 2)) }}</span>
            </div>
            <div class="text-left hidden sm:block">
                <p class="text-xs font-black text-[#0C0C14] leading-tight">{{ auth()->user()->name }}</p>
                <span class="text-[9px] uppercase font-extrabold text-[#642444] tracking-wider">OPERATOR DESA · {{ $village->name }}</span>
            </div>
        </div>
    </header>

    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs font-bold flex items-center gap-2.5 shadow-xs">
            <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
            </svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <!-- SPLIT LAYOUT (DAFTAR KIRI lg:col-span-4, DETAIL PEMERIKSAAN KANAN lg:col-span-8) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        
        <!-- KOLOM KIRI (lg:col-span-4): DAFTAR ANTREAN LAPORAN & FILTER CEPAT -->
        <div class="lg:col-span-4 space-y-3">
            <!-- Filter Status Tab Cepat -->
            <div class="bg-white border border-[#E4E4EC] rounded-2xl p-1.5 shadow-xs flex items-center gap-1 overflow-x-auto text-xs font-bold">
                <a href="{{ route('desa.verifikasi') }}" 
                   class="px-3 py-1.5 rounded-xl transition-all whitespace-nowrap {{ !request('status') ? 'bg-[#642444] text-white shadow-xs' : 'text-slate-600 hover:bg-[#F4F4F8]' }}">
                    Semua ({{ $reports->count() }})
                </a>
                <a href="{{ route('desa.verifikasi', ['status' => 'menunggu_verifikasi']) }}" 
                   class="px-2.5 py-1.5 rounded-xl transition-all whitespace-nowrap {{ request('status') === 'menunggu_verifikasi' ? 'bg-amber-500 text-white shadow-xs' : 'text-slate-600 hover:bg-[#F4F4F8]' }}">
                    Menunggu
                </a>
                <a href="{{ route('desa.verifikasi', ['status' => 'sedang_ditinjau']) }}" 
                   class="px-2.5 py-1.5 rounded-xl transition-all whitespace-nowrap {{ request('status') === 'sedang_ditinjau' ? 'bg-[#44142C] text-white shadow-xs' : 'text-slate-600 hover:bg-[#F4F4F8]' }}">
                    Ditinjau
                </a>
                <a href="{{ route('desa.verifikasi', ['status' => 'terverifikasi']) }}" 
                   class="px-2.5 py-1.5 rounded-xl transition-all whitespace-nowrap {{ request('status') === 'terverifikasi' ? 'bg-emerald-600 text-white shadow-xs' : 'text-slate-600 hover:bg-[#F4F4F8]' }}">
                    Valid
                </a>
            </div>

            <!-- List Laporan -->
            <div class="space-y-2.5 max-h-[calc(100vh-210px)] overflow-y-auto pr-1">
                @forelse($reports as $report)
                    <a href="{{ route('desa.verifikasi', array_merge(request()->query(), ['report_id' => $report->id])) }}"
                       class="block bg-white border-2 {{ $selectedReport && $selectedReport->id === $report->id ? 'border-[#642444] ring-2 ring-[#642444]/20 shadow-md' : 'border-[#E4E4EC] hover:border-slate-300' }} rounded-2xl p-4 transition-all space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-mono font-black text-[#0C0C14]">{{ $report->report_code }}</span>
                            @if($report->status === 'terverifikasi')
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-800">Terverifikasi</span>
                            @elseif($report->status === 'sedang_ditinjau')
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-sky-100 text-sky-800">Ditinjau</span>
                            @elseif($report->status === 'ditolak')
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-red-100 text-red-800">Ditolak</span>
                            @else
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-amber-100 text-amber-800">Menunggu</span>
                            @endif
                        </div>
                        
                        <div>
                            <p class="text-xs font-black text-slate-800">{{ $report->waterLevelLabel() }}</p>
                            <p class="text-[11px] text-slate-600 line-clamp-2 mt-0.5">{{ $report->description }}</p>
                        </div>

                        <div class="flex items-center justify-between pt-1 border-t border-[#E4E4EC] text-[10px] text-slate-400">
                            <span>{{ $report->reporter?->name ?? 'Warga Sambas' }}</span>
                            <span>{{ $report->created_at->diffForHumans() }}</span>
                        </div>

                        @if($report->is_duplicate_suspected)
                            <div class="px-2 py-1 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 text-[10px] font-bold flex items-center gap-1.5">
                                <span>⚠️</span>
                                <span>Potensi Duplikat Lapangan</span>
                            </div>
                        @endif
                    </a>
                @empty
                    <div class="bg-white border border-[#E4E4EC] rounded-2xl p-8 text-center text-slate-400 text-xs">
                        Tidak ada laporan warga pada filter ini.
                    </div>
                @endforelse
            </div>
        </div>

        <!-- KOLOM KANAN (lg:col-span-8): DETAIL PEMERIKSAAN RAPI & TIDAK TERPOTONG -->
        <div class="lg:col-span-8 lg:sticky lg:top-4 space-y-4">
            @if($selectedReport)
                <form method="POST" action="{{ route('desa.verifikasi.update', $selectedReport) }}"
                      class="bg-white border border-[#E4E4EC] rounded-3xl p-5 md:p-6 space-y-5 shadow-xs">
                    @csrf
                    @method('PATCH')

                    <!-- 1. HEADER KARTU: KODE LAPORAN, NAMA PELAPOR, WAKTU KIRIM, & BADGE STATUS -->
                    <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-[#E4E4EC]">
                        <div>
                            <span class="text-[10px] uppercase font-extrabold text-[#642444] tracking-wider">Detail Pemeriksaan Laporan</span>
                            <h2 class="text-lg md:text-xl font-black text-[#0C0C14]">{{ $selectedReport->report_code }}</h2>
                            <p class="text-xs text-slate-500 mt-0.5">
                                Pelapor: <span class="font-bold text-slate-800">{{ $selectedReport->reporter?->name ?? 'Warga Sambas' }}</span> · 
                                Waktu Kirim: <span class="font-semibold text-slate-700">{{ $selectedReport->created_at->translatedFormat('d F Y, H:i') }} WIB</span>
                            </p>
                        </div>
                        <div class="text-right">
                            @if($selectedReport->status === 'terverifikasi')
                                <span class="px-3.5 py-1 rounded-full text-xs font-black uppercase tracking-wider bg-emerald-100 text-emerald-800 border border-emerald-300">
                                    Terverifikasi Publik
                                </span>
                            @elseif($selectedReport->status === 'sedang_ditinjau')
                                <span class="px-3.5 py-1 rounded-full text-xs font-black uppercase tracking-wider bg-sky-100 text-sky-800 border border-sky-300">
                                    Sedang Ditinjau
                                </span>
                            @elseif($selectedReport->status === 'ditolak')
                                <span class="px-3.5 py-1 rounded-full text-xs font-black uppercase tracking-wider bg-red-100 text-red-800 border border-red-300">
                                    Ditolak
                                </span>
                            @else
                                <span class="px-3.5 py-1 rounded-full text-xs font-black uppercase tracking-wider bg-amber-100 text-amber-800 border border-amber-300">
                                    Menunggu Verifikasi
                                </span>
                            @endif
                        </div>
                    </div>

                    <!-- 2. BAGIAN TENGAH (GRID 2 KOLOM): FOTO BUKTI LAPANGAN & NARASI + GPS -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-stretch">
                        <!-- Sisi Kiri: Foto Bukti Lapangan (aspect-video, bg-[#E4E4EC]) -->
                        <div class="space-y-1.5 flex flex-col justify-between">
                            <p class="text-xs font-bold text-slate-700">Foto Bukti Lapangan</p>
                            @if($selectedReport->photo_path)
                                <div class="w-full aspect-video rounded-2xl overflow-hidden border border-[#E4E4EC] bg-[#E4E4EC] shadow-inner">
                                    <img src="{{ asset('storage/' . $selectedReport->photo_path) }}" alt="Foto bukti banjir" class="w-full h-full object-cover">
                                </div>
                            @else
                                <div class="w-full aspect-video rounded-2xl bg-[#E4E4EC] border border-dashed border-slate-300 flex flex-col items-center justify-center text-slate-400 p-4 text-center">
                                    <svg class="w-8 h-8 text-slate-300 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                    </svg>
                                    <span class="text-xs font-semibold">Tidak ada lampiran foto</span>
                                </div>
                            @endif
                        </div>

                        <!-- Sisi Kanan: Narasi Laporan Warga & Koordinat GPS -->
                        <div class="space-y-3 flex flex-col justify-between">
                            <div class="p-3.5 rounded-2xl bg-[#F4F4F8] border border-[#E4E4EC] text-xs text-slate-700 space-y-1 flex-1">
                                <p class="font-extrabold text-[#0C0C14] mb-1">Narasi Deskripsi Warga:</p>
                                <p class="leading-relaxed font-medium italic">"{{ $selectedReport->description }}"</p>
                            </div>
                            <div class="p-3 rounded-2xl bg-white border border-[#E4E4EC] text-[11px] text-slate-600 space-y-1">
                                <p class="font-extrabold text-[#0C0C14]">Koordinat Lokasi GPS Pelapor:</p>
                                <p class="font-mono text-[#642444] font-bold">{{ $selectedReport->latitude }}, {{ $selectedReport->longitude }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- 3. BAGIAN BAWAH: FORM TINDAKAN OPERATOR -->
                    <div class="space-y-4 pt-1">
                        <!-- Koreksi Dusun & RT/RW -->
                        <div class="p-4 rounded-2xl bg-[#F4F4F8] border border-[#E4E4EC] space-y-3">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-extrabold text-[#0C0C14]">Koreksi Wilayah &amp; Ketinggian Genangan</span>
                                <span class="text-[10px] text-slate-500 font-semibold">Validasi Resmi Operator</span>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Dusun</label>
                                    <input type="text" name="dusun" value="{{ old('dusun', $selectedReport->ai_extracted_json['dusun'] ?? 'Belum diketahui') }}"
                                           class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs bg-white text-slate-800 focus:ring-2 focus:ring-[#642444] focus:border-[#642444] outline-none">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">RT / RW</label>
                                    <input type="text" name="rt_rw" value="{{ old('rt_rw', $selectedReport->ai_extracted_json['rt_rw'] ?? 'Belum diketahui') }}"
                                           class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs bg-white text-slate-800 focus:ring-2 focus:ring-[#642444] focus:border-[#642444] outline-none">
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Ketinggian Air Terverifikasi</label>
                                <select name="water_level" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs bg-white text-slate-800 focus:ring-2 focus:ring-[#642444] focus:border-[#642444] outline-none">
                                    @foreach($waterLevels as $k => $lbl)
                                        <option value="{{ $k }}" @selected($selectedReport->water_level === $k)>{{ $lbl }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <!-- Blok Keputusan Verifikasi (#E4E4EC/40) -->
                        <div class="p-4 rounded-2xl bg-[#E4E4EC]/40 border border-[#E4E4EC] space-y-3.5">
                            <label class="block text-xs font-extrabold text-[#0C0C14]">Keputusan Verifikasi Status Laporan:</label>
                            
                            <!-- Radio Pilihan Status -->
                            <div class="grid grid-cols-3 gap-2.5">
                                <label class="flex items-center gap-2 p-2.5 rounded-xl border border-[#E4E4EC] bg-white cursor-pointer hover:border-[#44142C] transition-all">
                                    <input type="radio" name="status" value="sedang_ditinjau" @checked($selectedReport->status === 'sedang_ditinjau') class="text-[#44142C] focus:ring-[#44142C]">
                                    <span class="text-xs font-bold text-slate-800">Sedang Ditinjau</span>
                                </label>
                                <label class="flex items-center gap-2 p-2.5 rounded-xl border border-[#E4E4EC] bg-white cursor-pointer hover:border-emerald-600 transition-all">
                                    <input type="radio" name="status" value="terverifikasi" @checked($selectedReport->status === 'terverifikasi') class="text-emerald-600 focus:ring-emerald-600">
                                    <span class="text-xs font-bold text-emerald-800">Terverifikasi</span>
                                </label>
                                <label class="flex items-center gap-2 p-2.5 rounded-xl border border-[#E4E4EC] bg-white cursor-pointer hover:border-red-600 transition-all">
                                    <input type="radio" name="status" value="ditolak" @checked($selectedReport->status === 'ditolak') class="text-red-600 focus:ring-red-600">
                                    <span class="text-xs font-bold text-red-800">Ditolak</span>
                                </label>
                            </div>

                            <!-- Textarea Catatan Petugas -->
                            <div class="space-y-1">
                                <div class="flex items-center justify-between">
                                    <label class="block text-xs font-bold text-[#0C0C14]">
                                        Catatan Petugas Verifikator untuk Pelapor
                                    </label>
                                    <span class="text-[10px] text-[#642444] font-semibold">Tampil di Riwayat Laporan Warga</span>
                                </div>
                                <textarea name="verifier_note" rows="2" 
                                          placeholder="Contoh: Laporan terverifikasi valid. Tim relawan posko desa telah meluncur ke lokasi." 
                                          class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-xs text-slate-800 bg-white placeholder:text-slate-400 focus:ring-2 focus:ring-[#642444] focus:border-[#642444] outline-none transition-all">{{ old('verifier_note', $selectedReport->verifier_note) }}</textarea>
                            </div>

                            <!-- Tombol Simpan Utama Berwarna #642444 -->
                            <div class="pt-1">
                                <button type="submit" 
                                        class="w-full py-3 rounded-xl bg-[#642444] hover:bg-[#44142C] text-white text-xs font-black shadow-md transition-all flex items-center justify-center gap-2 cursor-pointer">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                    </svg>
                                    <span>Simpan Perubahan Verifikasi Laporan</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            @else
                <div class="bg-white border border-[#E4E4EC] rounded-3xl p-12 text-center text-slate-400 text-xs space-y-2">
                    <div class="w-12 h-12 rounded-2xl bg-[#E4E4EC] text-[#642444] mx-auto flex items-center justify-center text-xl font-black">📋</div>
                    <p class="font-bold text-[#0C0C14]">Pilih laporan pada daftar antrean sebelah kiri</p>
                    <p class="text-slate-400">Rincian narasi, foto bukti lapangan, dan formulir verifikasi akan ditampilkan pada panel ini.</p>
                </div>
            @endif
        </div>

    </div>

</div>
@endsection