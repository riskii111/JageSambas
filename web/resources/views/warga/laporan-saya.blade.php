@extends('layouts.app')

@section('title', 'Riwayat Laporan Saya — JageSambas')

@section('content')
<div class="space-y-4 w-full">

    <!-- 1. TOP HEADER BAR -->
    <header class="bg-white border border-[#5A7A9A]/25 rounded-3xl p-3 md:py-2.5 md:px-4 shadow-sm flex items-center justify-between gap-3">
        <!-- Sisi Kiri: Judul & Subjudul -->
        <div class="flex items-center gap-2.5">
            <div class="w-9 h-9 rounded-xl bg-[#151C4B] text-[#69BFEF] flex items-center justify-center shadow-xs shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                </svg>
            </div>
            <div>
                <h1 class="text-sm md:text-base font-extrabold text-[#151C4B] tracking-tight leading-tight">Laporan Saya</h1>
                <p class="text-[10px] md:text-[11px] text-[#5A7A9A] font-medium leading-none mt-0.5">Hanya menampilkan riwayat laporan milik Anda sendiri. Identitas Anda tidak ditampilkan ke publik.</p>
            </div>
        </div>

        <!-- Sisi Kanan: Tombol + Lapor Banjir & Profil -->
        <div class="flex items-center gap-2">
            <a href="{{ route('warga.lapor') }}" 
               class="px-3.5 py-2 rounded-xl bg-[#151C4B] hover:bg-[#24306E] text-white text-xs font-bold shadow-xs transition-all duration-200 flex items-center gap-1.5 shrink-0">
                <svg class="w-3.5 h-3.5 text-[#69BFEF]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Lapor Banjir</span>
            </a>
            @include('components.profile-badge')
        </div>
    </header>

    @php
        $totalReports = $reports->count();
        $terverifikasiCount = $reports->where('status', \App\Models\FloodReport::STATUS_TERVERIFIKASI)->count();
        $ditinjauCount = $reports->where('status', \App\Models\FloodReport::STATUS_DITINJAU)->count();
        $menungguCount = $reports->where('status', \App\Models\FloodReport::STATUS_MENUNGGU)->count();
        $perbaikanCount = $reports->where('status', \App\Models\FloodReport::STATUS_PERBAIKAN)->count();
    @endphp

    <!-- 2. 4 KARTU RINGKASAN STATISTIK SEJAJAR (Bersih dengan Ikon SVG) -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- 1. Total Laporan -->
        <div class="bg-white border border-[#5A7A9A]/25 rounded-2xl p-4 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-[10px] uppercase font-bold text-[#5A7A9A] tracking-wider block">Total Laporan</span>
                <span class="text-2xl font-black text-[#151C4B] mt-0.5 block">{{ $totalReports }}</span>
                <span class="text-[10px] text-[#5A7A9A] font-medium">Seluruh Riwayat</span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-[#EFF0F0] border border-[#5A7A9A]/20 text-[#151C4B] flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 7a2 2 0 012-2h4l2 2h8a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V7z"/>
                </svg>
            </div>
        </div>

        <!-- 2. Terverifikasi -->
        <div class="bg-white border border-emerald-200/80 rounded-2xl p-4 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-[10px] uppercase font-bold text-emerald-700 tracking-wider block">Terverifikasi</span>
                <span class="text-2xl font-black text-emerald-800 mt-0.5 block">{{ $terverifikasiCount }}</span>
                <span class="text-[10px] text-emerald-600 font-medium">Tayang di Peta Publik</span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
        </div>

        <!-- 3. Sedang Ditinjau -->
        <div class="bg-white border border-[#69BFEF]/50 rounded-2xl p-4 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-[10px] uppercase font-bold text-[#5A7A9A] tracking-wider block">Sedang Ditinjau</span>
                <span class="text-2xl font-black text-[#151C4B] mt-0.5 block">{{ $ditinjauCount }}</span>
                <span class="text-[10px] text-[#5A7A9A] font-medium">Pemeriksaan Operator</span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-[#69BFEF]/15 border border-[#69BFEF]/40 text-[#151C4B] flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 1010.5 18a7.5 7.5 0 006.15-3.35z"/>
                </svg>
            </div>
        </div>

        <!-- 4. Menunggu Verifikasi -->
        <div class="bg-white border border-amber-200/80 rounded-2xl p-4 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-[10px] uppercase font-bold text-amber-700 tracking-wider block">Menunggu</span>
                <span class="text-2xl font-black text-amber-800 mt-0.5 block">{{ $menungguCount }}</span>
                <span class="text-[10px] text-amber-600 font-medium">Antrean Verifikasi</span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-amber-50 border border-amber-200 text-amber-700 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
        </div>
    </div>

    <!-- 3. LAYOUT GRID 2 KOLOM (Desktop lg:grid-cols-12, gap-6) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <!-- ======================================================== -->
        <!-- KOLOM KIRI (lg:col-span-7): DAFTAR KARTU RIWAYAT LAPORAN -->
        <!-- ======================================================== -->
        <div class="lg:col-span-7 space-y-3.5">
            
            <!-- Filter Tab Cepat Berdasarkan Status -->
            <div class="bg-white border border-[#5A7A9A]/25 rounded-2xl p-1.5 shadow-sm flex items-center gap-1.5 overflow-x-auto text-xs font-bold">
                <button type="button" 
                        onclick="filterStatus('all')" 
                        id="tab-all"
                        class="tab-btn px-3.5 py-1.5 rounded-xl transition-all whitespace-nowrap bg-[#151C4B] text-white shadow-xs cursor-pointer">
                    Semua ({{ $totalReports }})
                </button>
                <button type="button" 
                        onclick="filterStatus('terverifikasi')" 
                        id="tab-terverifikasi"
                        class="tab-btn px-3.5 py-1.5 rounded-xl transition-all whitespace-nowrap text-[#5A7A9A] hover:bg-[#EFF0F0] hover:text-[#151C4B] cursor-pointer">
                    Terverifikasi ({{ $terverifikasiCount }})
                </button>
                <button type="button" 
                        onclick="filterStatus('sedang_ditinjau')" 
                        id="tab-sedang_ditinjau"
                        class="tab-btn px-3.5 py-1.5 rounded-xl transition-all whitespace-nowrap text-[#5A7A9A] hover:bg-[#EFF0F0] hover:text-[#151C4B] cursor-pointer">
                    Sedang Ditinjau ({{ $ditinjauCount }})
                </button>
                <button type="button" 
                        onclick="filterStatus('menunggu_verifikasi')" 
                        id="tab-menunggu_verifikasi"
                        class="tab-btn px-3.5 py-1.5 rounded-xl transition-all whitespace-nowrap text-[#5A7A9A] hover:bg-[#EFF0F0] hover:text-[#151C4B] cursor-pointer">
                    Menunggu ({{ $menungguCount }})
                </button>
                <button type="button" 
                        onclick="filterStatus('memerlukan_perbaikan')" 
                        id="tab-memerlukan_perbaikan"
                        class="tab-btn px-3.5 py-1.5 rounded-xl transition-all whitespace-nowrap text-[#5A7A9A] hover:bg-[#EFF0F0] hover:text-[#151C4B] cursor-pointer">
                    Perlu Perbaikan ({{ $perbaikanCount }})
                </button>
            </div>

            <!-- Daftar Kartu Riwayat -->
            <div id="reports-list" class="space-y-3">
                @forelse($reports as $report)
                    @php
                        $statusKey = $report->status;
                        $borderClass = match($statusKey) {
                            'terverifikasi' => 'border-l-4 border-l-emerald-500',
                            'sedang_ditinjau' => 'border-l-4 border-l-[#69BFEF]',
                            'menunggu_verifikasi' => 'border-l-4 border-l-amber-500',
                            'memerlukan_perbaikan' => 'border-l-4 border-l-orange-500',
                            'ditolak'       => 'border-l-4 border-l-red-500',
                            default         => 'border-l-4 border-l-[#5A7A9A]'
                        };
                        $badgeClass = match($statusKey) {
                            'terverifikasi' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                            'sedang_ditinjau' => 'bg-[#69BFEF]/15 text-[#151C4B] border-[#69BFEF]/50',
                            'menunggu_verifikasi' => 'bg-amber-50 text-amber-800 border-amber-200',
                            'memerlukan_perbaikan' => 'bg-orange-50 text-orange-800 border-orange-200',
                            'ditolak'       => 'bg-red-50 text-red-700 border-red-200',
                            default         => 'bg-[#EFF0F0] text-[#151C4B] border-[#5A7A9A]/30'
                        };
                    @endphp

                    <div onclick="selectReport({{ $report->id }})" 
                         id="report-card-{{ $report->id }}"
                         data-report-id="{{ $report->id }}"
                         data-status="{{ $report->status }}"
                         class="report-card bg-white border border-[#5A7A9A]/25 {{ $borderClass }} rounded-2xl p-4 shadow-xs hover:shadow-md hover:border-[#69BFEF] transition-all cursor-pointer space-y-2.5 group">
                        
                        <!-- Baris Atas: Kode Laporan + Badge Status + Waktu Kirim -->
                        <div class="flex items-center justify-between gap-2 flex-wrap">
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-black text-[#151C4B] group-hover:text-[#5A7A9A] transition-colors font-mono">{{ $report->report_code }}</span>
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase border {{ $badgeClass }}">
                                    {{ $statusLabels[$report->status] ?? $report->status }}
                                </span>
                            </div>
                            <span class="text-[10px] text-[#5A7A9A] font-semibold">{{ $report->created_at?->format('d M Y · H:i') }}</span>
                        </div>

                        <!-- Baris Kedua: Lokasi Desa & Perkiraan Tinggi Air (Ikon SVG Bersih) -->
                        <div class="flex items-center gap-3 text-xs font-bold text-[#151C4B] flex-wrap">
                            <span class="inline-flex items-center gap-1.5 text-[#5A7A9A]">
                                <svg class="w-3.5 h-3.5 text-[#5A7A9A]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a2 2 0 01-2.828 0l-4.243-4.243a8 8 0 1111.314 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                                <span>Desa {{ $report->village?->name ?? 'Sambas' }}</span>
                            </span>
                            <span class="text-slate-300">•</span>
                            <span class="inline-flex items-center gap-1.5 text-[#151C4B]">
                                <svg class="w-3.5 h-3.5 text-[#69BFEF]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 2.69l5.66 5.66a8 8 0 11-11.31 0z"/>
                                </svg>
                                <span>{{ $report->waterLevelLabel() }}</span>
                            </span>
                        </div>

                        <!-- Baris Ketiga: Deskripsi Kejadian -->
                        <p class="text-xs text-slate-600 leading-relaxed line-clamp-2">
                            {{ $report->description }}
                        </p>

                        <!-- Bagian Bawah: Catatan Petugas (Jika Ada) -->
                        @if($report->verifier_note)
                            <div class="bg-[#EFF0F0]/80 border border-[#5A7A9A]/25 rounded-xl p-2.5 text-xs text-[#151C4B] flex items-start gap-2">
                                <svg class="w-4 h-4 text-[#5A7A9A] shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                                </svg>
                                <div>
                                    <span class="font-extrabold block text-[11px] text-[#151C4B]">Catatan Petugas Desa:</span>
                                    <p class="text-[11px] text-[#5A7A9A] leading-tight mt-0.5">{{ $report->verifier_note }}</p>
                                </div>
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="bg-white border border-[#5A7A9A]/25 rounded-3xl p-8 text-center space-y-3">
                        <div class="w-12 h-12 rounded-2xl bg-[#EFF0F0] text-[#5A7A9A] mx-auto flex items-center justify-center">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 7a2 2 0 012-2h4l2 2h8a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V7z"/>
                            </svg>
                        </div>
                        <h3 class="text-sm font-extrabold text-[#151C4B]">Belum Ada Laporan Dikirim</h3>
                        <p class="text-xs text-[#5A7A9A] max-w-sm mx-auto">Anda belum pernah mengirim laporan banjir. Gunakan tombol Lapor Banjir untuk melaporkan genangan di sekitar Anda.</p>
                        <a href="{{ route('warga.lapor') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#151C4B] text-white text-xs font-bold hover:bg-[#24306E] transition-all">
                            <span>+ Lapor Banjir Sekarang</span>
                        </a>
                    </div>
                @endforelse

                <!-- State Kosong untuk Tab Tertentu -->
                <div id="tab-empty-state" class="hidden bg-white border border-[#5A7A9A]/25 rounded-3xl p-8 text-center space-y-2">
                    <div class="w-10 h-10 rounded-xl bg-[#EFF0F0] text-[#5A7A9A] mx-auto flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 1010.5 18a7.5 7.5 0 006.15-3.35z"/>
                        </svg>
                    </div>
                    <h3 class="text-xs font-extrabold text-[#151C4B]">Tidak Ada Laporan di Kategori Ini</h3>
                    <p class="text-[11px] text-[#5A7A9A]">Tidak ditemukan laporan dengan status yang dipilih.</p>
                </div>
            </div>
        </div>

        <!-- ======================================================== -->
        <!-- KOLOM KANAN (lg:col-span-5): PANEL DETAIL LAPORAN TERPILIH-->
        <!-- ======================================================== -->
        <div class="lg:col-span-5 space-y-4 lg:sticky lg:top-4">
            
            <div class="bg-white border border-[#5A7A9A]/25 rounded-3xl p-5 shadow-sm space-y-4">
                
                <!-- Header Panel Detail -->
                <div class="flex items-center justify-between pb-3 border-b border-[#5A7A9A]/20">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-xl bg-[#151C4B] text-[#69BFEF] flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-xs font-extrabold text-[#151C4B]">Detail Laporan Terpilih</h3>
                            <p class="text-[10px] text-[#5A7A9A]">Rincian lengkap dan status verifikasi</p>
                        </div>
                    </div>
                    <span id="detail-code" class="text-xs font-mono font-black text-[#151C4B] bg-[#EFF0F0] px-2.5 py-1 rounded-lg border border-[#5A7A9A]/25">
                        -
                    </span>
                </div>

                <!-- Konten Rincian Detail -->
                <div id="detail-content" class="space-y-4">
                    
                    <!-- Foto Lapangan (Jika Ada) -->
                    <div id="detail-photo-wrapper" class="hidden rounded-2xl overflow-hidden border border-[#5A7A9A]/25 shadow-xs max-h-48 relative group">
                        <img id="detail-photo" src="" alt="Dokumentasi Lapangan" class="w-full h-48 object-cover">
                        <div class="absolute inset-0 bg-[#151C4B]/55 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center">
                            <a id="detail-photo-link" href="#" target="_blank" class="px-3 py-1.5 rounded-xl bg-white text-[#151C4B] text-xs font-bold shadow-md hover:bg-[#EFF0F0] transition-all">
                                Buka Foto Resolusi Penuh ↗
                            </a>
                        </div>
                    </div>

                    <!-- Badge Status & Progress Stepper Jelas -->
                    <div class="p-3.5 rounded-2xl bg-[#EFF0F0]/70 border border-[#5A7A9A]/20 space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-[11px] font-bold text-[#5A7A9A]">Status Saat Ini:</span>
                            <span id="detail-badge" class="px-3 py-1 rounded-full text-[11px] font-black uppercase border">
                                -
                            </span>
                        </div>
                        
                        <!-- Progress Stepper dengan Garis Penghubung Tegas -->
                        <div class="pt-2.5 border-t border-[#5A7A9A]/15">
                            <div class="flex items-center justify-between text-[10px] font-bold">
                                <span id="flow-step-1" class="flex items-center gap-1.5 text-[#151C4B] shrink-0">
                                    <span class="w-4 h-4 rounded-full bg-[#151C4B] text-white flex items-center justify-center text-[9px]">✓</span> Terkirim
                                </span>
                                <span id="flow-line-1" class="h-0.5 flex-1 mx-2 rounded-full bg-[#5A7A9A]/30 transition-colors"></span>
                                <span id="flow-step-2" class="flex items-center gap-1.5 text-slate-400 shrink-0">
                                    <span class="w-4 h-4 rounded-full bg-slate-200 text-slate-600 flex items-center justify-center text-[9px]">2</span> Pemeriksaan
                                </span>
                                <span id="flow-line-2" class="h-0.5 flex-1 mx-2 rounded-full bg-[#5A7A9A]/30 transition-colors"></span>
                                <span id="flow-step-3" class="flex items-center gap-1.5 text-slate-400 shrink-0">
                                    <span class="w-4 h-4 rounded-full bg-slate-200 text-slate-600 flex items-center justify-center text-[9px]">3</span> Tayang
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Rincian Data Parameter -->
                    <div class="space-y-1.5 text-xs">
                        <div class="flex items-center justify-between py-2 border-b border-[#5A7A9A]/15">
                            <span class="text-[#5A7A9A] font-medium">Wilayah Desa</span>
                            <span id="detail-village" class="font-extrabold text-[#151C4B]">-</span>
                        </div>
                        <div class="flex items-center justify-between py-2 border-b border-[#5A7A9A]/15">
                            <span class="text-[#5A7A9A] font-medium">Kecamatan</span>
                            <span id="detail-district" class="font-bold text-[#151C4B]">-</span>
                        </div>
                        <div class="flex items-center justify-between py-2 border-b border-[#5A7A9A]/15">
                            <span class="text-[#5A7A9A] font-medium">Ketinggian Air</span>
                            <span id="detail-water" class="font-bold text-[#151C4B]">-</span>
                        </div>
                        <div class="flex items-center justify-between py-2 border-b border-[#5A7A9A]/15">
                            <span class="text-[#5A7A9A] font-medium">Waktu Dikirim</span>
                            <span id="detail-date" class="font-semibold text-slate-700">-</span>
                        </div>
                        <div class="flex items-center justify-between py-2 border-b border-[#5A7A9A]/15">
                            <span class="text-[#5A7A9A] font-medium">Koordinat GPS</span>
                            <div class="text-right">
                                <span id="detail-coords" class="font-mono text-[11px] font-bold text-[#151C4B] block">-</span>
                                <a id="detail-map-link" href="{{ route('public.map') }}" class="text-[10px] text-[#5A7A9A] hover:text-[#151C4B] font-bold hover:underline">
                                    Lihat di Peta Sambas ↗
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Narasi Lengkap Kejadian -->
                    <div class="space-y-1.5">
                        <span class="text-xs font-bold text-[#151C4B] block">Deskripsi Kondisi Lapangan</span>
                        <div class="p-3.5 rounded-2xl bg-[#EFF0F0]/70 border border-[#5A7A9A]/20 text-xs text-[#151C4B] leading-relaxed">
                            <p id="detail-description">-</p>
                        </div>
                    </div>

                    <!-- Blok Catatan Petugas (Jika Ada) -->
                    <div id="detail-note-wrapper" class="hidden space-y-1.5">
                        <span class="text-xs font-bold text-[#151C4B] block">Catatan Verifikator Desa</span>
                        <div class="p-3.5 rounded-2xl bg-[#69BFEF]/12 border border-[#69BFEF]/45 text-xs text-[#151C4B] leading-relaxed space-y-1">
                            <p id="detail-note">-</p>
                            <p id="detail-verified-at" class="text-[10px] text-[#5A7A9A] font-semibold"></p>
                        </div>
                    </div>

                </div>

                <!-- State Kosong / Belum Ada Laporan Terpilih -->
                <div id="detail-empty" class="hidden py-12 text-center space-y-2">
                    <div class="w-10 h-10 rounded-xl bg-[#EFF0F0] text-[#5A7A9A] mx-auto flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2"/>
                        </svg>
                    </div>
                    <p class="text-xs font-bold text-[#151C4B]">Belum Ada Laporan Terpilih</p>
                    <p class="text-[10px] text-[#5A7A9A]">Klik salah satu kartu laporan untuk melihat detail lengkap</p>
                </div>

            </div>

        </div>

    </div>

</div>
@endsection

@push('scripts')
<script>
// Data JSON Laporan dari Server (menggunakan json_encode agar simbol '>' tidak menjadi &gt;)
const reportsData = {
    @foreach($reports as $r)
        {{ $r->id }}: {
            id: {{ $r->id }},
            code: {!! json_encode($r->report_code) !!},
            status: {!! json_encode($r->status) !!},
            statusLabel: {!! json_encode($statusLabels[$r->status] ?? $r->status) !!},
            village: {!! json_encode($r->village?->name ?? 'Sambas') !!},
            district: {!! json_encode($r->village?->district?->name ?? 'Sambas') !!},
            waterLevel: {!! json_encode($r->waterLevelLabel()) !!},
            description: {!! json_encode($r->description) !!},
            note: {!! json_encode($r->verifier_note ?? '') !!},
            date: {!! json_encode($r->created_at?->format('d M Y · H:i') ?? '-') !!},
            verifiedAt: {!! json_encode($r->verified_at ? $r->verified_at->format('d M Y · H:i') : '') !!},
            lat: {!! json_encode((string) $r->latitude) !!},
            lng: {!! json_encode((string) $r->longitude) !!},
            photoUrl: {!! json_encode($r->photo_path ? route('reports.photo', $r) : '', JSON_UNESCAPED_SLASHES) !!}
        },
    @endforeach
};

let selectedReportId = null;

// Fungsi Pilih & Tampilkan Detail Laporan
function selectReport(id) {
    const data = reportsData[id];
    if (!data) return;

    selectedReportId = id;

    // Highlight Kartu Terpilih (Halus dengan Sky Blue #69BFEF, bukan border hitam tebal)
    document.querySelectorAll('.report-card').forEach(card => {
        card.classList.remove('ring-2', 'ring-[#69BFEF]', 'bg-[#69BFEF]/[0.07]', 'shadow-md');
    });
    const activeCard = document.getElementById(`report-card-${id}`);
    if (activeCard) {
        activeCard.classList.add('ring-2', 'ring-[#69BFEF]', 'bg-[#69BFEF]/[0.07]', 'shadow-md');
    }

    // Tampilkan Konten Detail
    const detailContent = document.getElementById('detail-content');
    const detailEmpty = document.getElementById('detail-empty');
    if (detailContent) detailContent.classList.remove('hidden');
    if (detailEmpty) detailEmpty.classList.add('hidden');

    // Isi Nilai Parameter
    document.getElementById('detail-code').textContent = data.code;
    document.getElementById('detail-village').textContent = `Desa ${data.village}`;
    document.getElementById('detail-district').textContent = `Kec. ${data.district}`;
    document.getElementById('detail-water').textContent = data.waterLevel;
    document.getElementById('detail-date').textContent = data.date;
    document.getElementById('detail-coords').textContent = `${data.lat}, ${data.lng}`;
    document.getElementById('detail-description').textContent = data.description;

    // Foto Lapangan
    const photoWrapper = document.getElementById('detail-photo-wrapper');
    const photoImg = document.getElementById('detail-photo');
    const photoLink = document.getElementById('detail-photo-link');
    if (data.photoUrl && data.photoUrl.trim() !== '') {
        if (photoImg) photoImg.src = data.photoUrl;
        if (photoLink) photoLink.href = data.photoUrl;
        if (photoWrapper) photoWrapper.classList.remove('hidden');
    } else {
        if (photoWrapper) photoWrapper.classList.add('hidden');
    }

    // Badge Status & Kode Warna
    const badge = document.getElementById('detail-badge');
    if (badge) {
        badge.textContent = data.statusLabel;
        badge.className = 'px-3 py-1 rounded-full text-[11px] font-black uppercase border ';
        if (data.status === 'terverifikasi') {
            badge.className += 'bg-emerald-50 text-emerald-700 border-emerald-200';
        } else if (data.status === 'sedang_ditinjau') {
            badge.className += 'bg-[#69BFEF]/20 text-[#151C4B] border-[#69BFEF]/60';
        } else if (data.status === 'menunggu_verifikasi') {
            badge.className += 'bg-amber-50 text-amber-800 border-amber-200';
        } else if (data.status === 'memerlukan_perbaikan') {
            badge.className += 'bg-orange-50 text-orange-800 border-orange-200';
        } else if (data.status === 'ditolak') {
            badge.className += 'bg-red-50 text-red-700 border-red-200';
        } else {
            badge.className += 'bg-[#EFF0F0] text-[#151C4B] border-[#5A7A9A]/30';
        }
    }

    // Update Alur Progress Tracker (3 Tahap + Garis Penghubung Tegas)
    const step1 = document.getElementById('flow-step-1');
    const step2 = document.getElementById('flow-step-2');
    const step3 = document.getElementById('flow-step-3');
    const line1 = document.getElementById('flow-line-1');
    const line2 = document.getElementById('flow-line-2');
    
    if (step1 && step2 && step3) {
        step1.innerHTML = '<span class="w-4 h-4 rounded-full bg-[#151C4B] text-white flex items-center justify-center text-[9px]">✓</span> Terkirim';
        step1.className = 'flex items-center gap-1.5 text-[#151C4B] font-bold shrink-0';

        if (data.status === 'sedang_ditinjau') {
            if (line1) line1.className = 'h-0.5 flex-1 mx-2 rounded-full bg-[#69BFEF]';
            if (line2) line2.className = 'h-0.5 flex-1 mx-2 rounded-full bg-[#5A7A9A]/25';
            step2.innerHTML = '<span class="w-4 h-4 rounded-full bg-[#5A7A9A] text-white flex items-center justify-center text-[9px]">2</span> Diperiksa';
            step2.className = 'flex items-center gap-1.5 text-[#151C4B] font-bold shrink-0';
            step3.innerHTML = '<span class="w-4 h-4 rounded-full bg-slate-200 text-slate-500 flex items-center justify-center text-[9px]">3</span> Tayang';
            step3.className = 'flex items-center gap-1.5 text-slate-400 font-medium shrink-0';
        } else if (data.status === 'memerlukan_perbaikan') {
            if (line1) line1.className = 'h-0.5 flex-1 mx-2 rounded-full bg-orange-400';
            if (line2) line2.className = 'h-0.5 flex-1 mx-2 rounded-full bg-[#5A7A9A]/25';
            step2.innerHTML = '<span class="w-4 h-4 rounded-full bg-orange-500 text-white flex items-center justify-center text-[9px]">!</span> Perbaikan';
            step2.className = 'flex items-center gap-1.5 text-orange-700 font-bold shrink-0';
            step3.innerHTML = '<span class="w-4 h-4 rounded-full bg-slate-200 text-slate-500 flex items-center justify-center text-[9px]">3</span> Tayang';
            step3.className = 'flex items-center gap-1.5 text-slate-400 font-medium shrink-0';
        } else if (data.status === 'terverifikasi') {
            if (line1) line1.className = 'h-0.5 flex-1 mx-2 rounded-full bg-emerald-500';
            if (line2) line2.className = 'h-0.5 flex-1 mx-2 rounded-full bg-emerald-500';
            step2.innerHTML = '<span class="w-4 h-4 rounded-full bg-emerald-600 text-white flex items-center justify-center text-[9px]">✓</span> Diperiksa';
            step2.className = 'flex items-center gap-1.5 text-emerald-700 font-bold shrink-0';
            step3.innerHTML = '<span class="w-4 h-4 rounded-full bg-emerald-600 text-white flex items-center justify-center text-[9px]">✓</span> Tayang';
            step3.className = 'flex items-center gap-1.5 text-emerald-700 font-bold shrink-0';
        } else if (data.status === 'ditolak') {
            if (line1) line1.className = 'h-0.5 flex-1 mx-2 rounded-full bg-red-400';
            if (line2) line2.className = 'h-0.5 flex-1 mx-2 rounded-full bg-slate-200';
            step2.innerHTML = '<span class="w-4 h-4 rounded-full bg-red-600 text-white flex items-center justify-center text-[9px]">✕</span> Ditolak';
            step2.className = 'flex items-center gap-1.5 text-red-700 font-bold shrink-0';
            step3.innerHTML = '<span class="w-4 h-4 rounded-full bg-slate-200 text-slate-400 flex items-center justify-center text-[9px]">3</span> Selesai';
            step3.className = 'flex items-center gap-1.5 text-slate-400 font-medium shrink-0';
        } else {
            if (line1) line1.className = 'h-0.5 flex-1 mx-2 rounded-full bg-amber-400';
            if (line2) line2.className = 'h-0.5 flex-1 mx-2 rounded-full bg-[#5A7A9A]/25';
            step2.innerHTML = '<span class="w-4 h-4 rounded-full bg-amber-500 text-white flex items-center justify-center text-[9px]">2</span> Menunggu';
            step2.className = 'flex items-center gap-1.5 text-amber-700 font-bold shrink-0';
            step3.innerHTML = '<span class="w-4 h-4 rounded-full bg-slate-200 text-slate-500 flex items-center justify-center text-[9px]">3</span> Tayang';
            step3.className = 'flex items-center gap-1.5 text-slate-400 font-medium shrink-0';
        }
    }

    // Catatan Verifikator
    const noteWrapper = document.getElementById('detail-note-wrapper');
    const noteEl = document.getElementById('detail-note');
    const verifiedAtEl = document.getElementById('detail-verified-at');
    if (data.note && data.note.trim() !== '') {
        if (noteEl) noteEl.textContent = data.note;
        if (verifiedAtEl) {
            verifiedAtEl.textContent = data.verifiedAt ? `Ditinjau pada: ${data.verifiedAt}` : '';
        }
        if (noteWrapper) noteWrapper.classList.remove('hidden');
    } else {
        if (noteWrapper) noteWrapper.classList.add('hidden');
    }
}

// Fungsi Filter Tab Status Cepat (Client-Side)
function filterStatus(status) {
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.className = 'tab-btn px-3.5 py-1.5 rounded-xl transition-all whitespace-nowrap text-[#5A7A9A] hover:bg-[#EFF0F0] hover:text-[#151C4B] cursor-pointer';
    });
    const activeTab = document.getElementById(`tab-${status}`);
    if (activeTab) {
        activeTab.className = 'tab-btn px-3.5 py-1.5 rounded-xl transition-all whitespace-nowrap bg-[#151C4B] text-white shadow-xs cursor-pointer';
    }

    const cards = document.querySelectorAll('.report-card');
    let visibleCount = 0;
    let firstVisibleId = null;

    cards.forEach(card => {
        const cardStatus = card.dataset.status;
        if (status === 'all' || cardStatus === status) {
            card.classList.remove('hidden');
            visibleCount++;
            if (!firstVisibleId) firstVisibleId = card.dataset.reportId;
        } else {
            card.classList.add('hidden');
        }
    });

    const emptyState = document.getElementById('tab-empty-state');
    if (emptyState) {
        if (visibleCount === 0 && cards.length > 0) {
            emptyState.classList.remove('hidden');
        } else {
            emptyState.classList.add('hidden');
        }
    }

    if (firstVisibleId) {
        selectReport(Number(firstVisibleId));
    }
}

// Inisialisasi Saat Halaman Selesai Dimuat
document.addEventListener('DOMContentLoaded', () => {
    const firstReportId = Object.keys(reportsData)[0];
    if (firstReportId) {
        selectReport(Number(firstReportId));
    } else {
        const detailContent = document.getElementById('detail-content');
        const detailEmpty = document.getElementById('detail-empty');
        if (detailContent) detailContent.classList.add('hidden');
        if (detailEmpty) detailEmpty.classList.remove('hidden');
    }
});
</script>
@endpush
