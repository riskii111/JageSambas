@extends('layouts.app')

@section('title', 'Riwayat Laporan Saya — JageSambas')

@section('content')
@php
    $totalReports = $totalReports ?? $reports->total();
    $countsMap = $statusCounts ?? collect();
    $terverifikasiCount = (int) ($countsMap[\App\Models\FloodReport::STATUS_TERVERIFIKASI] ?? 0);
    $ditinjauCount = (int) ($countsMap[\App\Models\FloodReport::STATUS_DITINJAU] ?? 0);
    $menungguCount = (int) ($countsMap[\App\Models\FloodReport::STATUS_MENUNGGU] ?? 0);
    $perbaikanCount = (int) ($countsMap[\App\Models\FloodReport::STATUS_PERBAIKAN] ?? 0);
    $selesaiCount = (int) ($countsMap[\App\Models\FloodReport::STATUS_SELESAI] ?? 0);

    $waterBadgeClass = function (?string $level): string {
        return match ($level) {
            'sedada_plus' => 'bg-rose-50 text-rose-700 border-rose-200',
            'sepinggang' => 'bg-orange-50 text-orange-700 border-orange-200',
            'selutut' => 'bg-amber-50 text-amber-800 border-amber-200',
            default => 'bg-sky-50 text-sky-700 border-sky-200',
        };
    };

    $statusBadgeClass = function (?string $statusKey): string {
        return match($statusKey) {
            'terverifikasi'        => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'selesai'              => 'bg-slate-100 text-slate-700 border-slate-200',
            'sedang_ditinjau'      => 'bg-sky-50 text-sky-800 border-sky-200',
            'menunggu_verifikasi'  => 'bg-amber-50 text-amber-800 border-amber-200',
            'memerlukan_perbaikan' => 'bg-orange-50 text-orange-800 border-orange-200',
            'ditolak'              => 'bg-rose-50 text-rose-700 border-rose-200',
            default                => 'bg-slate-100 text-[#162A45] border-slate-200'
        };
    };
@endphp

<div class="space-y-4 w-full">

    @if(session('success'))
        <script>try { localStorage.removeItem('jagesambas_lapor_draft_{{ auth()->id() }}'); } catch (_) {}</script>
    @endif

    <!-- 1. TOP HEADER BAR -->
    <header class="bg-white border border-[#E5E9F0] rounded-2xl px-4 py-3 shadow-2xs flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0 flex-1">
            <div class="w-9 h-9 rounded-xl bg-[#FFF3E8] text-[#EA580C] border border-[#FDBA74]/60 flex items-center justify-center shadow-2xs shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                </svg>
            </div>
            <div class="min-w-0">
                <h1 class="text-sm md:text-base font-extrabold text-[#162A45] tracking-tight leading-tight truncate">Laporan Saya</h1>
                <p class="text-[11px] text-[#5A6B82] font-medium leading-snug mt-0.5 truncate">Riwayat laporan banjir milik Anda. Identitas pelapor tidak ditampilkan ke publik.</p>
            </div>
        </div>

        <div class="flex items-center gap-2 ml-auto shrink-0">
            @include('components.profile-badge')
        </div>
    </header>

    <!-- 2. 4 KARTU RINGKASAN STATISTIK SERAGAM -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 items-stretch">
        <div class="h-full bg-white border border-[#E5E9F0] rounded-2xl px-4 py-3.5 shadow-2xs flex items-center justify-between gap-2">
            <div>
                <span class="text-[11px] uppercase font-bold text-[#5A6B82] tracking-wider block">Total Laporan</span>
                <span class="text-2xl font-black text-[#162A45] font-mono-num mt-0.5 block">{{ $totalReports }}</span>
                <span class="text-[11px] text-[#5A6B82] font-medium">Seluruh riwayat</span>
            </div>
            <div class="w-9 h-9 rounded-xl bg-[#F8F9FB] border border-[#E5E9F0] text-[#162A45] flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 7a2 2 0 012-2h4l2 2h8a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V7z"/>
                </svg>
            </div>
        </div>

        <div class="h-full bg-white border border-[#E5E9F0] rounded-2xl px-4 py-3.5 shadow-2xs flex items-center justify-between gap-2">
            <div>
                <span class="text-[11px] uppercase font-bold text-[#5A6B82] tracking-wider block">Terverifikasi / Selesai</span>
                <span class="text-2xl font-black text-emerald-700 font-mono-num mt-0.5 block">{{ $terverifikasiCount + $selesaiCount }}</span>
                <span class="text-[11px] text-[#5A6B82] font-medium">{{ $terverifikasiCount }} aktif · {{ $selesaiCount }} selesai</span>
            </div>
            <div class="w-9 h-9 rounded-xl bg-emerald-50 border border-emerald-200/80 text-emerald-700 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
        </div>

        <div class="h-full bg-white border border-[#E5E9F0] rounded-2xl px-4 py-3.5 shadow-2xs flex items-center justify-between gap-2">
            <div>
                <span class="text-[11px] uppercase font-bold text-[#5A6B82] tracking-wider block">Sedang Ditinjau</span>
                <span class="text-2xl font-black text-[#162A45] font-mono-num mt-0.5 block">{{ $ditinjauCount }}</span>
                <span class="text-[11px] text-[#5A6B82] font-medium">Pemeriksaan operator</span>
            </div>
            <div class="w-9 h-9 rounded-xl bg-[#FFF3E8] border border-[#FDBA74]/60 text-[#EA580C] flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/>
                </svg>
            </div>
        </div>

        <div class="h-full bg-white border border-[#E5E9F0] rounded-2xl px-4 py-3.5 shadow-2xs flex items-center justify-between gap-2">
            <div>
                <span class="text-[11px] uppercase font-bold text-[#5A6B82] tracking-wider block">Menunggu / Perbaikan</span>
                <span class="text-2xl font-black text-[#EA580C] font-mono-num mt-0.5 block">{{ $menungguCount + $perbaikanCount }}</span>
                <span class="text-[11px] text-[#5A6B82] font-medium">{{ $perbaikanCount > 0 ? "{$perbaikanCount} perlu perbaikan" : 'Antrean verifikasi' }}</span>
            </div>
            <div class="w-9 h-9 rounded-xl bg-amber-50 border border-amber-200/80 text-amber-700 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
        </div>
    </div>

    <!-- 3. PANEL DAFTAR LAPORAN TERPADU (TOOLBAR FILTER + PENCARIAN + DAFTAR BERSIH) -->
    <section class="bg-white border border-[#E5E9F0] rounded-3xl shadow-2xs overflow-hidden">
        <!-- Toolbar Atas: Tab Status (Kiri) + Cari & Tombol Lapor (Kanan) -->
        <div class="px-4 sm:px-5 py-3.5 border-b border-[#E5E9F0] bg-[#F8F9FB]/70 flex flex-col xl:flex-row xl:items-center justify-between gap-2.5">
            <div class="grid grid-cols-2 sm:flex sm:items-center sm:overflow-x-auto no-scrollbar gap-1 w-full xl:w-auto text-[11.5px] font-bold min-w-0">
                <button type="button" onclick="filterStatus('all')" id="tab-all"
                        class="tab-btn w-full sm:w-auto text-center px-2.5 py-1.5 rounded-xl border border-[#162A45] transition-all whitespace-nowrap bg-[#162A45] text-white shadow-2xs cursor-pointer">
                    Semua ({{ $totalReports }})
                </button>
                <button type="button" onclick="filterStatus('terverifikasi')" id="tab-terverifikasi"
                        class="tab-btn w-full sm:w-auto text-center px-2.5 py-1.5 rounded-xl border border-[#E5E9F0] sm:border-transparent bg-white sm:bg-transparent transition-all whitespace-nowrap text-[#5A6B82] hover:bg-white hover:text-[#162A45] cursor-pointer">
                    Terverifikasi ({{ $terverifikasiCount }})
                </button>
                <button type="button" onclick="filterStatus('sedang_ditinjau')" id="tab-sedang_ditinjau"
                        class="tab-btn w-full sm:w-auto text-center px-2.5 py-1.5 rounded-xl border border-[#E5E9F0] sm:border-transparent bg-white sm:bg-transparent transition-all whitespace-nowrap text-[#5A6B82] hover:bg-white hover:text-[#162A45] cursor-pointer">
                    Ditinjau ({{ $ditinjauCount }})
                </button>
                <button type="button" onclick="filterStatus('menunggu_verifikasi')" id="tab-menunggu_verifikasi"
                        class="tab-btn w-full sm:w-auto text-center px-2.5 py-1.5 rounded-xl border border-[#E5E9F0] sm:border-transparent bg-white sm:bg-transparent transition-all whitespace-nowrap text-[#5A6B82] hover:bg-white hover:text-[#162A45] cursor-pointer">
                    Menunggu ({{ $menungguCount }})
                </button>
                @if($perbaikanCount > 0)
                    <button type="button" onclick="filterStatus('memerlukan_perbaikan')" id="tab-memerlukan_perbaikan"
                            class="tab-btn w-full sm:w-auto text-center px-2.5 py-1.5 rounded-xl border border-[#FDBA74]/70 sm:border-transparent bg-[#FFF3E8] sm:bg-transparent transition-all whitespace-nowrap text-[#EA580C] hover:bg-[#FFF3E8] cursor-pointer">
                        Perlu Perbaikan ({{ $perbaikanCount }})
                    </button>
                @endif
                @if($selesaiCount > 0)
                    <button type="button" onclick="filterStatus('selesai')" id="tab-selesai"
                            class="tab-btn w-full sm:w-auto text-center px-2.5 py-1.5 rounded-xl border border-[#E5E9F0] sm:border-transparent bg-white sm:bg-transparent transition-all whitespace-nowrap text-[#5A6B82] hover:bg-white hover:text-[#162A45] cursor-pointer">
                        Selesai ({{ $selesaiCount }})
                    </button>
                @endif
            </div>

            <div class="flex items-center gap-2 w-full xl:w-auto shrink-0">
                <div class="relative flex-1 xl:w-56">
                    <svg class="w-3.5 h-3.5 text-[#5A6B82] absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/>
                    </svg>
                    <input type="search"
                           id="warga-report-search"
                           oninput="applyWargaReportFilters()"
                           placeholder="Cari kode, desa, deskripsi..."
                           aria-label="Cari laporan saya"
                           class="w-full h-9 pl-8 pr-3 rounded-xl bg-white border border-[#DCE3EC] text-xs font-medium text-[#162A45] placeholder:text-[#5A6B82]/75 focus:border-[#F26513] focus:ring-2 focus:ring-[#F26513]/15 outline-none transition">
                </div>
                <a href="{{ route('warga.lapor') }}"
                   class="h-9 px-3.5 rounded-xl bg-[#F26513] hover:bg-[#D9530A] text-white text-xs font-extrabold inline-flex items-center gap-1.5 shadow-2xs transition-colors whitespace-nowrap shrink-0">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>Lapor Banjir</span>
                </a>
            </div>
        </div>

        <!-- Sub-header Ringkas -->
        <div class="px-4 sm:px-5 py-2.5 border-b border-[#E5E9F0] flex flex-wrap items-center justify-between gap-2 text-xs">
            <div class="flex items-center gap-2 font-extrabold text-[#162A45]">
                <span>Daftar Riwayat Laporan</span>
                <span id="warga-visible-count" class="px-2 py-0.5 rounded-full bg-[#F8F9FB] border border-[#DCE3EC] text-[#162A45] text-[11px] font-mono-num">{{ $totalReports }}</span>
            </div>
            <span class="text-[11px] text-[#5A6B82]">Klik baris laporan untuk melihat rincian &amp; progres verifikasi</span>
        </div>

        <!-- Header Kolom Desktop (Menjangkar Kolom Status & Aksi agar Tidak Menggantung) -->
        <div class="hidden lg:flex items-center justify-between gap-5 px-5 py-2 bg-[#F8F9FB]/85 border-b border-[#E5E9F0] text-[11px] font-bold uppercase tracking-wider text-[#64748B]">
            <div class="flex-1 min-w-0">Laporan</div>
            <div class="w-[300px] shrink-0 border-l border-[#E5E9F0] pl-5 flex items-center justify-between gap-3">
                <span>Status</span>
                <span>Aksi</span>
            </div>
        </div>

        <!-- Daftar Baris Laporan (Clean Hairline Dividers, Tanpa Nested Slop Stripes) -->
        <div id="reports-list" class="divide-y divide-[#E5E9F0]">
            @forelse($reports as $report)
                @php
                    $statusTextClass = match($report->status) {
                        'terverifikasi'        => 'text-emerald-700',
                        'selesai'              => 'text-slate-600',
                        'sedang_ditinjau'      => 'text-sky-700',
                        'menunggu_verifikasi'  => 'text-amber-700',
                        'memerlukan_perbaikan' => 'text-[#C2410C]',
                        'ditolak'              => 'text-rose-700',
                        default                => 'text-[#5A6B82]'
                    };
                    $statusDotClass = match($report->status) {
                        'terverifikasi'        => 'bg-emerald-500',
                        'selesai'              => 'bg-slate-400',
                        'sedang_ditinjau'      => 'bg-sky-500',
                        'menunggu_verifikasi'  => 'bg-amber-500',
                        'memerlukan_perbaikan' => 'bg-[#F26513]',
                        'ditolak'              => 'bg-rose-500',
                        default                => 'bg-[#5A6B82]'
                    };
                    $searchBlob = strtolower(trim(implode(' ', [
                        $report->report_code,
                        $report->village?->name ?? '',
                        $report->description ?? '',
                        $report->waterLevelLabel(),
                        $statusLabels[$report->status] ?? $report->status,
                    ])));
                @endphp
                <div onclick="openWargaReportModal({{ $report->id }})"
                     id="report-card-{{ $report->id }}"
                     data-report-id="{{ $report->id }}"
                     data-status="{{ $report->status }}"
                     data-search="{{ $searchBlob }}"
                     role="button"
                     tabindex="0"
                     onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();openWargaReportModal({{ $report->id }});}"
                     class="report-card px-4 sm:px-5 py-4 hover:bg-[#F8F9FB] transition-colors flex flex-col lg:flex-row lg:items-stretch justify-between gap-3.5 lg:gap-5 cursor-pointer group">

                    <div class="flex items-start gap-3.5 min-w-0 flex-1">
                        <!-- Thumbnail Foto / Placeholder (+Badge Jumlah jika > 1 Foto) -->
                        @php $rowPhotoCount = $report->photoCount(); @endphp
                        @if($rowPhotoCount > 0)
                            <div class="relative w-14 h-14 rounded-xl overflow-hidden border border-[#E5E9F0] bg-[#F8F9FB] shrink-0">
                                <img src="{{ route('reports.photo', $report) }}" alt="Foto {{ $report->report_code }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-200">
                                @if($rowPhotoCount > 1)
                                    <span class="absolute bottom-1 right-1 px-1.5 py-0.5 rounded-md bg-[#162A45]/90 text-white text-[11px] font-bold leading-none shadow-xs">
                                        +{{ $rowPhotoCount - 1 }}
                                    </span>
                                @endif
                            </div>
                        @else
                            <div class="w-14 h-14 rounded-xl border border-[#E5E9F0] bg-[#F8F9FB] text-[#94A3B8] flex items-center justify-center shrink-0" title="Tanpa lampiran foto">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                                    <circle cx="12" cy="13" r="3"/>
                                </svg>
                            </div>
                        @endif

                        <!-- Ringkasan Baris -->
                        <div class="min-w-0 flex-1 space-y-1.5">
                            <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                <span class="text-xs font-mono font-extrabold text-[#162A45] group-hover:text-[#F26513] transition-colors">
                                    {{ $report->report_code }}
                                </span>
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md border text-[11px] font-bold {{ $waterBadgeClass($report->water_level) }}">
                                    {{ $report->waterLevelLabel() }}
                                </span>
                                <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-[#5A6B82]">
                                    <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.828 0l-4.243-4.243a8 8 0 1111.314 0z"/>
                                        <circle cx="12" cy="11" r="3"/>
                                    </svg>
                                    <span>Desa {{ $report->village?->name ?? 'Sambas' }}</span>
                                </span>
                                <span class="text-[11px] text-[#94A3B8]">·</span>
                                <span class="text-[11px] text-[#5A6B82] font-mono-num">{{ $report->created_at?->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y · H:i') }} WIB</span>
                            </div>

                            <p class="text-xs sm:text-[13px] text-[#334155] leading-snug line-clamp-2">
                                {{ $report->description }}
                            </p>

                            @if($report->verifier_note || $report->status === \App\Models\FloodReport::STATUS_PERBAIKAN)
                                @php
                                    $isPerbaikan = $report->status === \App\Models\FloodReport::STATUS_PERBAIKAN;
                                    $noteBorderClass = match($report->status) {
                                        'memerlukan_perbaikan' => 'border-l-[#F26513] bg-[#FFF7F2] border border-[#FDBA74]/50 border-l-2 text-[#162A45]',
                                        'ditolak' => 'border-l-rose-500 bg-rose-50/70 text-rose-950',
                                        'terverifikasi' => 'border-l-emerald-500 bg-emerald-50/60 text-emerald-950',
                                        default => 'border-l-[#162A45] bg-[#F8F9FB] text-[#162A45]',
                                    };
                                @endphp
                                <div class="border-l-2 {{ $noteBorderClass }} rounded-r-xl px-3 py-2 text-[11.5px] leading-snug flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                                    <div class="min-w-0">
                                        @if($report->verifier_note)
                                            <span class="font-extrabold">Catatan Petugas:</span>
                                            <span class="font-medium">{{ $report->verifier_note }}</span>
                                        @else
                                            <span class="font-extrabold">Perlu Revisi:</span>
                                            <span class="font-medium">Lengkapi atau perbarui data laporan sesuai arahan operator desa.</span>
                                        @endif
                                    </div>
                                    @if($isPerbaikan)
                                        <a href="{{ route('warga.laporan.edit', $report) }}"
                                           onclick="event.stopPropagation()"
                                           class="inline-flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#F26513] hover:bg-[#D9530A] text-white text-[11px] font-bold transition-colors whitespace-nowrap shrink-0">
                                            <span>Perbaiki Laporan</span>
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                                            </svg>
                                        </a>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- Kanan: Kolom Status & Aksi Terjangkar Garis Pemisah Halus, Tepat di Tengah Vertikal Card -->
                    <div class="flex items-center justify-between gap-3 shrink-0 pl-0 pt-2.5 border-t border-[#E5E9F0]/80 lg:pt-0 lg:border-t-0 lg:pl-5 lg:w-[300px] lg:border-l lg:border-[#E5E9F0]">
                        <span class="inline-flex items-center justify-start gap-2 text-xs font-bold whitespace-nowrap {{ $statusTextClass }}">
                            <span class="w-2 h-2 rounded-full shrink-0 {{ $statusDotClass }}"></span>
                            <span>{{ $statusLabels[$report->status] ?? $report->status }}</span>
                        </span>

                        <span class="inline-flex items-center justify-end gap-1 text-xs font-semibold text-[#64748B] group-hover:text-[#162A45] transition-colors whitespace-nowrap shrink-0">
                            <span>Detail</span>
                            <svg class="w-3.5 h-3.5 transition-transform duration-150 group-hover:translate-x-0.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                            </svg>
                        </span>
                    </div>
                </div>
            @empty
                <div class="p-10 text-center space-y-3">
                    <div class="w-12 h-12 rounded-2xl bg-[#F8F9FB] border border-[#E5E9F0] text-[#5A6B82] mx-auto flex items-center justify-center">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m3.75 9v6m3-3H9m1.5-12H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/>
                        </svg>
                    </div>
                    <div class="space-y-1">
                        <h3 class="text-sm font-extrabold text-[#162A45]">Belum Ada Laporan Dikirim</h3>
                        <p class="text-xs text-[#5A6B82] max-w-sm mx-auto leading-relaxed">Anda belum pernah mengirim laporan banjir. Gunakan tombol Lapor Banjir untuk melaporkan genangan di sekitar Anda.</p>
                    </div>
                    <a href="{{ route('warga.lapor') }}" class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-[#F26513] text-white text-xs font-extrabold hover:bg-[#D9530A] transition-all shadow-xs">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
                        </svg>
                        <span>Lapor Banjir Sekarang</span>
                    </a>
                </div>
            @endforelse
        </div>

        <div id="tab-empty-state" class="hidden p-10 text-center space-y-3">
            <div class="w-12 h-12 rounded-2xl bg-[#F8F9FB] border border-[#E5E9F0] text-[#5A6B82] mx-auto flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/>
                </svg>
            </div>
            <div class="space-y-1">
                <h3 class="text-sm font-extrabold text-[#162A45]">Tidak Ada Laporan yang Cocok</h3>
                <p class="text-xs text-[#5A6B82] max-w-sm mx-auto leading-relaxed">Coba ubah kategori status atau kata kunci pencarian untuk melihat laporan Anda kembali.</p>
            </div>
            <div class="flex flex-wrap items-center justify-center gap-2 pt-0.5">
                <button type="button"
                        onclick="resetWargaReportFilters()"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#162A45] hover:bg-[#1E3A5F] text-white text-xs font-extrabold transition-all shadow-xs cursor-pointer">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99"/>
                    </svg>
                    <span>Reset Filter</span>
                </button>
                <a href="{{ route('warga.lapor') }}"
                   class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#F26513] hover:bg-[#D9530A] text-white text-xs font-extrabold transition-all shadow-xs">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
                    </svg>
                    <span>Lapor Banjir</span>
                </a>
            </div>
        </div>
    </section>

    @if($reports->hasPages())
        <div>
            {{ $reports->links() }}
        </div>
    @endif
</div>

<!-- MODAL POP-UP TENGAH DETAIL LAPORAN WARGA -->
<div id="warga-report-modal"
     class="native-sheet-backdrop fixed inset-0 z-[80] hidden flex items-center justify-center p-3 sm:p-6"
     role="dialog"
     aria-modal="true"
     aria-labelledby="detail-code">

    <!-- Backdrop Gelap -->
    <div id="warga-modal-backdrop"
         onclick="closeWargaReportModal()"
         class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs opacity-0 transition-opacity duration-200"></div>

    <!-- Panel Modal Tengah -->
    <div id="warga-modal-panel"
         class="native-sheet-card native-sheet-card--flex relative z-10 w-full max-w-xl max-h-[90dvh] bg-white rounded-3xl shadow-[0_24px_70px_-15px_rgba(15,23,42,0.28)] border border-slate-200/75 flex flex-col overflow-clip opacity-0 scale-95 translate-y-2 transition-all duration-200 ease-out">
        <div class="sm:hidden w-10 h-1 rounded-full bg-slate-300 mx-auto mt-2.5 shrink-0"></div>

        <!-- Header Modal -->
        <div class="px-5 py-4 sm:px-6 border-b border-[#E5E9F0] bg-white flex items-start justify-between gap-3 shrink-0">
            <div class="flex items-start gap-3 min-w-0">
                <div class="w-10 h-10 rounded-2xl bg-[#FFF3E8] text-[#EA580C] border border-[#FDBA74]/60 flex items-center justify-center shrink-0 mt-0.5 shadow-2xs">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </div>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 id="detail-code" class="text-base sm:text-lg font-extrabold text-[#162A45] font-mono tracking-tight">-</h2>
                        <span id="detail-badge" class="px-2.5 py-0.5 rounded-full text-[11px] font-bold border">-</span>
                    </div>
                    <p class="text-xs text-[#5A6B82] mt-0.5">
                        <span id="detail-village-header" class="font-semibold text-slate-700">-</span>
                        <span class="mx-1.5 text-slate-300">·</span>
                        <span id="detail-date-header">-</span>
                    </p>
                </div>
            </div>

            <button type="button"
                    onclick="closeWargaReportModal()"
                    aria-label="Tutup detail laporan"
                    class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200/80 text-slate-500 hover:text-[#162A45] flex items-center justify-center transition cursor-pointer shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <!-- Body Modal (Scrollable) -->
        <div class="flex-1 overflow-y-auto px-5 py-4 sm:px-6 sm:py-5 space-y-4">

            <!-- Stepper Progres Verifikasi -->
            <div class="rounded-2xl bg-slate-50/90 border border-slate-200/75 px-4 py-3.5 space-y-2.5">
                <div class="flex items-center justify-between text-[11px] font-bold text-[#5A6B82]">
                    <span>Progres Verifikasi Laporan</span>
                </div>
                <div class="flex items-center justify-between text-[11px] font-bold">
                    <span id="flow-step-1" class="flex items-center gap-1.5 text-[#162A45] shrink-0">
                        <span class="w-5 h-5 rounded-full bg-[#162A45] text-white flex items-center justify-center text-[11px]">✓</span> Terkirim
                    </span>
                    <span id="flow-line-1" class="h-0.5 flex-1 mx-2.5 rounded-full bg-slate-200 transition-colors"></span>
                    <span id="flow-step-2" class="flex items-center gap-1.5 text-slate-400 shrink-0">
                        <span class="w-5 h-5 rounded-full bg-slate-200 text-slate-600 flex items-center justify-center text-[11px]">2</span> Pemeriksaan
                    </span>
                    <span id="flow-line-2" class="h-0.5 flex-1 mx-2.5 rounded-full bg-slate-200 transition-colors"></span>
                    <span id="flow-step-3" class="flex items-center gap-1.5 text-slate-400 shrink-0">
                        <span class="w-5 h-5 rounded-full bg-slate-200 text-slate-600 flex items-center justify-center text-[11px]">3</span> Tayang
                    </span>
                </div>
            </div>

            <!-- Banner Perbaiki Laporan (jika status memerlukan_perbaikan) -->
            <div id="detail-revise-wrapper" class="hidden">
                <a id="detail-revise-link" href="#"
                   class="w-full py-2.5 px-4 rounded-2xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-extrabold flex items-center justify-center gap-2 shadow-xs transition-all">
                    <span>Perbaiki &amp; Kirim Ulang Laporan Ini →</span>
                </a>
            </div>

            <!-- Catatan Verifikator Desa (Ditampilkan Menonjol di Bagian Atas Modal) -->
            <div id="detail-note-wrapper" class="hidden space-y-1.5">
                <span class="text-xs font-extrabold text-[#162A45] flex items-center gap-1.5">
                    <svg class="w-4 h-4 text-orange-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 8h10M7 12h6m-8 8l4-4h9a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                    <span>Catatan Verifikator Desa</span>
                </span>
                <div id="detail-note-box" class="px-4 py-3 rounded-2xl bg-orange-50/90 border border-orange-200 text-[13px] font-semibold text-[#162A45] leading-relaxed space-y-1">
                    <p id="detail-note">-</p>
                    <p id="detail-verified-at" class="text-[11px] text-slate-600 font-medium"></p>
                </div>
            </div>

            <!-- Foto Bukti Lapangan (Mendukung Galeri 1-3 Foto) -->
            <div id="detail-photo-wrapper" class="hidden space-y-2.5">
                <button type="button"
                        id="detail-photo-preview-btn"
                        onclick="openWargaDetailLightbox()"
                        class="w-full rounded-2xl overflow-hidden border border-slate-200/80 shadow-2xs max-h-52 relative group cursor-pointer text-left block">
                    <img id="detail-photo" src="" alt="Dokumentasi Lapangan" class="w-full h-52 object-cover group-hover:scale-[1.02] transition-transform duration-300">
                    <span id="detail-photo-badge" class="hidden absolute top-2.5 left-2.5 px-2.5 py-1 rounded-lg bg-[#162A45]/85 text-white text-[11px] font-bold backdrop-blur-xs">
                        Foto 1 / 1
                    </span>
                    <span class="absolute bottom-2.5 right-2.5 px-3 py-1 rounded-full bg-[#162A45]/80 text-white text-[11px] font-bold backdrop-blur-xs">
                        Klik Perbesar
                    </span>
                </button>
                <div id="detail-photo-thumbs" class="hidden grid grid-cols-3 gap-2"></div>
                <div class="flex items-center justify-end gap-2">
                    <button type="button"
                            id="detail-photo-view-btn"
                            onclick="openWargaDetailLightbox()"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-[#162A45] text-[11px] font-bold transition cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                        </svg>
                        <span id="detail-photo-view-label">Lihat Foto</span>
                    </button>
                    <a id="detail-photo-download"
                       href="#"
                       download
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#162A45] hover:bg-[#1E3A5F] text-white text-[11px] font-bold transition">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5m0 0l5-5m-5 5V4"/>
                        </svg>
                        <span>Unduh Foto</span>
                    </a>
                </div>
            </div>

            <!-- Grid Informasi Ringkas -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs">
                <div class="rounded-2xl bg-slate-50/80 px-3.5 py-2.5">
                    <span class="text-[11px] font-medium text-[#5A6B82] block">Wilayah Kejadian</span>
                    <span id="detail-village" class="font-extrabold text-[#162A45] block mt-0.5">-</span>
                    <span id="detail-district" class="text-[11px] text-slate-500">-</span>
                </div>
                <div class="rounded-2xl bg-slate-50/80 px-3.5 py-2.5">
                    <span class="text-[11px] font-medium text-[#5A6B82] block">Ketinggian Air &amp; Waktu</span>
                    <span id="detail-water" class="font-extrabold text-[#162A45] block mt-0.5">-</span>
                    <span id="detail-date" class="text-[11px] text-slate-500">-</span>
                </div>
            </div>

            <!-- Koordinat GPS + Aksi -->
            <div class="rounded-2xl bg-[#F8F9FB] border border-[#E5E9F0] px-4 py-2.5 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <span class="text-[11px] font-semibold text-[#5A6B82] block">Koordinat GPS Laporan</span>
                    <span id="detail-coords" class="font-mono text-xs font-bold text-[#162A45]">-</span>
                </div>
                <div class="flex items-center gap-1.5">
                    <a id="detail-map-link" href="{{ route('public.map') }}"
                       class="px-3 py-1.5 rounded-full bg-white border border-slate-200 hover:border-[#162A45] text-[11px] font-bold text-[#162A45] transition shadow-2xs">
                        Peta Sambas ↗
                    </a>
                    <a id="detail-gmaps-link" href="#" target="_blank" rel="noopener noreferrer"
                       class="px-3 py-1.5 rounded-full bg-[#162A45] hover:bg-[#1E3A5F] text-white text-[11px] font-bold transition shadow-2xs">
                        Google Maps ↗
                    </a>
                </div>
            </div>

            <!-- Deskripsi Kondisi Lapangan -->
            <div class="space-y-1.5">
                <span class="text-xs font-bold text-[#162A45] block">Deskripsi Kondisi Lapangan</span>
                <div class="px-4 py-3 rounded-2xl bg-slate-50/90 text-xs text-slate-700 leading-relaxed">
                    <p id="detail-description">-</p>
                </div>
            </div>
        </div>

        <!-- Konfirmasi Hapus Inline (Aman, 2 Langkah) -->
        <div id="detail-delete-confirm" class="hidden px-5 py-3 sm:px-6 border-t border-rose-100 bg-rose-50/90 flex flex-wrap items-center justify-between gap-2.5 shrink-0">
            <div class="min-w-0">
                <p class="text-xs font-extrabold text-rose-800">Hapus laporan ini secara permanen?</p>
                <p class="text-[11px] text-rose-700/90">Laporan dan fotonya akan dihapus serta tidak lagi tampil ke operator desa maupun peta.</p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <button type="button"
                        onclick="cancelDeleteWargaReport()"
                        class="px-3.5 py-1.5 rounded-xl bg-white hover:bg-slate-50 border border-rose-200 text-slate-700 text-xs font-bold transition cursor-pointer">
                    Batal
                </button>
                <form id="detail-delete-form" method="POST" action="#">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                            class="px-3.5 py-1.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-extrabold transition cursor-pointer shadow-xs">
                        Ya, Hapus Laporan
                    </button>
                </form>
            </div>
        </div>

        <!-- Footer Modal -->
        <div class="px-5 py-3.5 sm:px-6 border-t border-slate-100 bg-slate-50/60 flex items-center justify-between gap-2 shrink-0">
            <div>
                <button type="button"
                        id="detail-delete-trigger"
                        onclick="showDeleteWargaReportConfirm()"
                        class="hidden inline-flex items-center gap-1.5 px-3.5 py-2 rounded-2xl border border-rose-200 bg-white hover:bg-rose-50 text-rose-600 hover:text-rose-700 text-xs font-bold transition cursor-pointer">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                    <span>Hapus Laporan</span>
                </button>
            </div>
            <button type="button"
                    onclick="closeWargaReportModal()"
                    class="px-5 py-2 rounded-2xl bg-[#162A45] hover:bg-[#1E3A5F] text-white text-xs font-bold transition cursor-pointer shadow-2xs">
                Tutup
            </button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const reportsData = {
    @foreach($reports as $r)
        {{ $r->id }}: {
            id: {{ $r->id }},
            villageId: {{ (int) ($r->village_id ?? 0) }},
            code: {!! json_encode($r->report_code) !!},
            status: {!! json_encode($r->status) !!},
            statusLabel: {!! json_encode($statusLabels[$r->status] ?? $r->status) !!},
            village: {!! json_encode($r->village?->name ?? 'Sambas') !!},
            district: {!! json_encode($r->village?->district?->name ?? 'Sambas') !!},
            waterLevel: {!! json_encode($r->waterLevelLabel()) !!},
            description: {!! json_encode($r->description) !!},
            note: {!! json_encode($r->verifier_note ?? '') !!},
            date: {!! json_encode($r->created_at?->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y · H:i') ?? '-') !!},
            verifiedAt: {!! json_encode($r->verified_at ? $r->verified_at->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y · H:i') : '') !!},
            lat: {!! json_encode((string) $r->latitude) !!},
            lng: {!! json_encode((string) $r->longitude) !!},
            mapUrl: {!! json_encode($r->village_id ? route('public.map', ['village_id' => $r->village_id]) : route('public.map'), JSON_UNESCAPED_SLASHES) !!},
            photos: {!! json_encode($r->photoItems('Foto Laporan ' . $r->report_code . ' · Desa ' . ($r->village?->name ?? 'Sambas')), JSON_UNESCAPED_SLASHES) !!},
            editUrl: {!! json_encode($r->status === \App\Models\FloodReport::STATUS_PERBAIKAN ? route('warga.laporan.edit', $r) : '', JSON_UNESCAPED_SLASHES) !!},
            deleteUrl: {!! json_encode(auth()->user()?->can('delete', $r) ? route('warga.laporan.destroy', $r) : '', JSON_UNESCAPED_SLASHES) !!}
        },
    @endforeach
};

let wargaModalCloseTimer = null;
let wargaActivePhotos = [];
let wargaActivePhotoIndex = 0;

function renderWargaDetailPhotoGallery() {
    const photoImg = document.getElementById('detail-photo');
    const photoBadge = document.getElementById('detail-photo-badge');
    const photoThumbs = document.getElementById('detail-photo-thumbs');
    const photoDownload = document.getElementById('detail-photo-download');
    const photoViewLabel = document.getElementById('detail-photo-view-label');
    const current = wargaActivePhotos[wargaActivePhotoIndex];
    if (!current) return;

    if (photoImg) photoImg.src = current.url;
    if (photoDownload) photoDownload.href = current.download_url || current.url;

    const multi = wargaActivePhotos.length > 1;
    if (photoBadge) {
        photoBadge.textContent = `Foto ${wargaActivePhotoIndex + 1} / ${wargaActivePhotos.length}`;
        photoBadge.classList.toggle('hidden', !multi);
    }
    if (photoViewLabel) {
        photoViewLabel.textContent = multi ? `Lihat Galeri (${wargaActivePhotos.length})` : 'Lihat Foto';
    }
    if (photoThumbs) {
        photoThumbs.innerHTML = '';
        photoThumbs.classList.toggle('hidden', !multi);
        if (multi) {
            wargaActivePhotos.forEach((item, idx) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.onclick = () => {
                    wargaActivePhotoIndex = idx;
                    renderWargaDetailPhotoGallery();
                };
                btn.className = 'relative h-16 rounded-xl overflow-hidden border-2 transition cursor-pointer bg-slate-100 ' + (idx === wargaActivePhotoIndex ? 'border-[#F26513] ring-2 ring-[#F26513]/20' : 'border-[#E5E9F0] opacity-75 hover:opacity-100');
                btn.innerHTML = `<img src="${item.url}" alt="Foto ${idx + 1}" class="w-full h-full object-cover"><span class="absolute bottom-1 right-1 px-1.5 py-0.5 rounded bg-[#162A45]/80 text-white text-[11px] font-bold leading-none">${idx + 1}</span>`;
                photoThumbs.appendChild(btn);
            });
        }
    }
}

function openWargaDetailLightbox() {
    if (!wargaActivePhotos.length) return;
    openPhotoLightbox(wargaActivePhotos, wargaActivePhotoIndex);
}

function openWargaReportModal(id) {
    const data = reportsData[id];
    if (!data) return;

    if (wargaModalCloseTimer) {
        clearTimeout(wargaModalCloseTimer);
        wargaModalCloseTimer = null;
    }

    document.getElementById('detail-code').textContent = data.code;
    document.getElementById('detail-village-header').textContent = `Desa ${data.village}`;
    document.getElementById('detail-date-header').textContent = `${data.date} WIB`;
    document.getElementById('detail-village').textContent = `Desa ${data.village}`;
    document.getElementById('detail-district').textContent = `Kec. ${data.district}, Kab. Sambas`;
    document.getElementById('detail-water').textContent = data.waterLevel;
    document.getElementById('detail-date').textContent = `${data.date} WIB`;
    document.getElementById('detail-coords').textContent = `${data.lat}, ${data.lng}`;
    document.getElementById('detail-description').textContent = data.description;

    const mapLink = document.getElementById('detail-map-link');
    if (mapLink) mapLink.href = data.mapUrl;
    const gmapsLink = document.getElementById('detail-gmaps-link');
    if (gmapsLink) gmapsLink.href = `https://www.google.com/maps?q=${encodeURIComponent(data.lat + ',' + data.lng)}`;

    const photoWrapper = document.getElementById('detail-photo-wrapper');
    wargaActivePhotos = Array.isArray(data.photos) ? data.photos.filter(p => p && p.url) : [];
    wargaActivePhotoIndex = 0;
    if (wargaActivePhotos.length > 0) {
        renderWargaDetailPhotoGallery();
        if (photoWrapper) photoWrapper.classList.remove('hidden');
    } else if (photoWrapper) {
        photoWrapper.classList.add('hidden');
    }

    const reviseWrapper = document.getElementById('detail-revise-wrapper');
    const reviseLink = document.getElementById('detail-revise-link');
    if (data.editUrl) {
        if (reviseLink) reviseLink.href = data.editUrl;
        if (reviseWrapper) reviseWrapper.classList.remove('hidden');
    } else if (reviseWrapper) {
        reviseWrapper.classList.add('hidden');
    }

    const deleteTrigger = document.getElementById('detail-delete-trigger');
    const deleteConfirm = document.getElementById('detail-delete-confirm');
    const deleteForm = document.getElementById('detail-delete-form');
    if (deleteConfirm) deleteConfirm.classList.add('hidden');
    if (data.deleteUrl) {
        if (deleteForm) deleteForm.action = data.deleteUrl;
        if (deleteTrigger) deleteTrigger.classList.remove('hidden');
    } else {
        if (deleteForm) deleteForm.action = '#';
        if (deleteTrigger) deleteTrigger.classList.add('hidden');
    }

    const badge = document.getElementById('detail-badge');
    if (badge) {
        badge.textContent = data.statusLabel;
        badge.className = 'px-2.5 py-0.5 rounded-full text-[11px] font-bold border ';
        if (data.status === 'terverifikasi') {
            badge.className += 'bg-emerald-50 text-emerald-700 border-emerald-200';
        } else if (data.status === 'selesai') {
            badge.className += 'bg-slate-100 text-slate-700 border-slate-200';
        } else if (data.status === 'sedang_ditinjau') {
            badge.className += 'bg-sky-50 text-sky-800 border-sky-200';
        } else if (data.status === 'menunggu_verifikasi') {
            badge.className += 'bg-amber-50 text-amber-800 border-amber-200';
        } else if (data.status === 'memerlukan_perbaikan') {
            badge.className += 'bg-orange-50 text-orange-800 border-orange-200';
        } else if (data.status === 'ditolak') {
            badge.className += 'bg-rose-50 text-rose-700 border-rose-200';
        } else {
            badge.className += 'bg-slate-100 text-[#162A45] border-slate-200';
        }
    }

    const step1 = document.getElementById('flow-step-1');
    const step2 = document.getElementById('flow-step-2');
    const step3 = document.getElementById('flow-step-3');
    const line1 = document.getElementById('flow-line-1');
    const line2 = document.getElementById('flow-line-2');

    if (step1 && step2 && step3) {
        step1.innerHTML = '<span class="w-5 h-5 rounded-full bg-[#162A45] text-white flex items-center justify-center text-[11px]">✓</span> Terkirim';
        step1.className = 'flex items-center gap-1.5 text-[#162A45] font-bold shrink-0';

        if (data.status === 'sedang_ditinjau') {
            if (line1) line1.className = 'h-0.5 flex-1 mx-2.5 rounded-full bg-[#F26513]';
            if (line2) line2.className = 'h-0.5 flex-1 mx-2.5 rounded-full bg-slate-200';
            step2.innerHTML = '<span class="w-5 h-5 rounded-full bg-[#5A6B82] text-white flex items-center justify-center text-[11px]">2</span> Diperiksa';
            step2.className = 'flex items-center gap-1.5 text-[#162A45] font-bold shrink-0';
            step3.innerHTML = '<span class="w-5 h-5 rounded-full bg-slate-200 text-slate-500 flex items-center justify-center text-[11px]">3</span> Tayang';
            step3.className = 'flex items-center gap-1.5 text-slate-400 font-medium shrink-0';
        } else if (data.status === 'memerlukan_perbaikan') {
            if (line1) line1.className = 'h-0.5 flex-1 mx-2.5 rounded-full bg-orange-400';
            if (line2) line2.className = 'h-0.5 flex-1 mx-2.5 rounded-full bg-slate-200';
            step2.innerHTML = '<span class="w-5 h-5 rounded-full bg-orange-600 text-white flex items-center justify-center text-[11px]">!</span> Perbaikan';
            step2.className = 'flex items-center gap-1.5 text-orange-700 font-bold shrink-0';
            step3.innerHTML = '<span class="w-5 h-5 rounded-full bg-slate-200 text-slate-500 flex items-center justify-center text-[11px]">3</span> Tayang';
            step3.className = 'flex items-center gap-1.5 text-slate-400 font-medium shrink-0';
        } else if (data.status === 'terverifikasi') {
            if (line1) line1.className = 'h-0.5 flex-1 mx-2.5 rounded-full bg-emerald-500';
            if (line2) line2.className = 'h-0.5 flex-1 mx-2.5 rounded-full bg-emerald-500';
            step2.innerHTML = '<span class="w-5 h-5 rounded-full bg-emerald-600 text-white flex items-center justify-center text-[11px]">✓</span> Diperiksa';
            step2.className = 'flex items-center gap-1.5 text-emerald-700 font-bold shrink-0';
            step3.innerHTML = '<span class="w-5 h-5 rounded-full bg-emerald-600 text-white flex items-center justify-center text-[11px]">✓</span> Tayang';
            step3.className = 'flex items-center gap-1.5 text-emerald-700 font-bold shrink-0';
        } else if (data.status === 'selesai') {
            if (line1) line1.className = 'h-0.5 flex-1 mx-2.5 rounded-full bg-slate-500';
            if (line2) line2.className = 'h-0.5 flex-1 mx-2.5 rounded-full bg-slate-500';
            step2.innerHTML = '<span class="w-5 h-5 rounded-full bg-slate-600 text-white flex items-center justify-center text-[11px]">✓</span> Diperiksa';
            step2.className = 'flex items-center gap-1.5 text-slate-700 font-bold shrink-0';
            step3.innerHTML = '<span class="w-5 h-5 rounded-full bg-slate-700 text-white flex items-center justify-center text-[11px]">✓</span> Selesai';
            step3.className = 'flex items-center gap-1.5 text-slate-700 font-bold shrink-0';
        } else if (data.status === 'ditolak') {
            if (line1) line1.className = 'h-0.5 flex-1 mx-2.5 rounded-full bg-rose-400';
            if (line2) line2.className = 'h-0.5 flex-1 mx-2.5 rounded-full bg-slate-200';
            step2.innerHTML = '<span class="w-5 h-5 rounded-full bg-rose-600 text-white flex items-center justify-center text-[11px]">✕</span> Ditolak';
            step2.className = 'flex items-center gap-1.5 text-rose-700 font-bold shrink-0';
            step3.innerHTML = '<span class="w-5 h-5 rounded-full bg-slate-200 text-slate-400 flex items-center justify-center text-[11px]">3</span> Tutup';
            step3.className = 'flex items-center gap-1.5 text-slate-400 font-medium shrink-0';
        } else {
            if (line1) line1.className = 'h-0.5 flex-1 mx-2.5 rounded-full bg-amber-400';
            if (line2) line2.className = 'h-0.5 flex-1 mx-2.5 rounded-full bg-slate-200';
            step2.innerHTML = '<span class="w-5 h-5 rounded-full bg-amber-500 text-white flex items-center justify-center text-[11px]">2</span> Menunggu';
            step2.className = 'flex items-center gap-1.5 text-amber-700 font-bold shrink-0';
            step3.innerHTML = '<span class="w-5 h-5 rounded-full bg-slate-200 text-slate-500 flex items-center justify-center text-[11px]">3</span> Tayang';
            step3.className = 'flex items-center gap-1.5 text-slate-400 font-medium shrink-0';
        }
    }

    const noteWrapper = document.getElementById('detail-note-wrapper');
    const noteBox = document.getElementById('detail-note-box');
    const noteEl = document.getElementById('detail-note');
    const verifiedAtEl = document.getElementById('detail-verified-at');
    if (data.note && data.note.trim() !== '') {
        if (noteEl) noteEl.textContent = data.note;
        if (verifiedAtEl) verifiedAtEl.textContent = data.verifiedAt ? `Ditinjau pada: ${data.verifiedAt} WIB` : '';
        if (noteBox) {
            noteBox.className = 'px-4 py-3 rounded-2xl border text-[13px] font-semibold leading-relaxed space-y-1 ' + (
                data.status === 'memerlukan_perbaikan'
                    ? 'bg-orange-50 border-orange-200 text-orange-950'
                    : data.status === 'ditolak'
                        ? 'bg-rose-50 border-rose-200 text-rose-950'
                        : data.status === 'terverifikasi'
                            ? 'bg-emerald-50 border-emerald-200 text-emerald-950'
                            : 'bg-sky-50 border-sky-200 text-[#162A45]'
            );
        }
        if (noteWrapper) noteWrapper.classList.remove('hidden');
    } else if (noteWrapper) {
        noteWrapper.classList.add('hidden');
    }

    const modal = document.getElementById('warga-report-modal');
    const backdrop = document.getElementById('warga-modal-backdrop');
    const panel = document.getElementById('warga-modal-panel');
    modal.classList.remove('hidden');
    document.body.classList.add('overflow-hidden');
    requestAnimationFrame(() => {
        backdrop.classList.remove('opacity-0');
        panel.classList.remove('opacity-0', 'scale-95', 'translate-y-2');
    });
}

function showDeleteWargaReportConfirm() {
    const confirmBox = document.getElementById('detail-delete-confirm');
    if (confirmBox) confirmBox.classList.remove('hidden');
}

function cancelDeleteWargaReport() {
    const confirmBox = document.getElementById('detail-delete-confirm');
    if (confirmBox) confirmBox.classList.add('hidden');
}

function closeWargaReportModal() {
    cancelDeleteWargaReport();
    const modal = document.getElementById('warga-report-modal');
    const backdrop = document.getElementById('warga-modal-backdrop');
    const panel = document.getElementById('warga-modal-panel');
    if (!modal || modal.classList.contains('hidden')) return;

    backdrop.classList.add('opacity-0');
    panel.classList.add('opacity-0', 'scale-95', 'translate-y-2');
    document.body.classList.remove('overflow-hidden');

    wargaModalCloseTimer = setTimeout(() => {
        modal.classList.add('hidden');
    }, 180);
}

let activeWargaStatus = 'all';

function applyWargaReportFilters() {
    const query = (document.getElementById('warga-report-search')?.value || '').trim().toLowerCase();
    const cards = document.querySelectorAll('.report-card');
    let visibleCount = 0;

    cards.forEach(card => {
        const matchStatus = activeWargaStatus === 'all' || card.dataset.status === activeWargaStatus;
        const matchQuery = !query || (card.dataset.search || '').includes(query);
        if (matchStatus && matchQuery) {
            card.classList.remove('hidden');
            visibleCount++;
        } else {
            card.classList.add('hidden');
        }
    });

    const countEl = document.getElementById('warga-visible-count');
    if (countEl) {
        countEl.textContent = String(visibleCount);
    }

    const emptyState = document.getElementById('tab-empty-state');
    if (emptyState) {
        emptyState.classList.toggle('hidden', !(visibleCount === 0 && cards.length > 0));
    }
}

function filterStatus(status) {
    activeWargaStatus = status || 'all';
    document.querySelectorAll('.tab-btn').forEach(btn => {
        const isPerbaikan = btn.id === 'tab-memerlukan_perbaikan';
        btn.className = isPerbaikan
            ? 'tab-btn w-full sm:w-auto text-center px-3 py-1.5 rounded-xl border border-[#FDBA74]/70 sm:border-transparent bg-[#FFF3E8] sm:bg-transparent transition-all whitespace-nowrap text-[#EA580C] hover:bg-[#FFF3E8] cursor-pointer'
            : 'tab-btn w-full sm:w-auto text-center px-3 py-1.5 rounded-xl border border-[#E5E9F0] sm:border-transparent bg-white sm:bg-transparent transition-all whitespace-nowrap text-[#5A6B82] hover:bg-white hover:text-[#162A45] cursor-pointer';
    });
    const activeTab = document.getElementById(`tab-${activeWargaStatus}`);
    if (activeTab) {
        activeTab.className = 'tab-btn w-full sm:w-auto text-center px-3 py-1.5 rounded-xl border border-[#162A45] transition-all whitespace-nowrap bg-[#162A45] text-white shadow-2xs cursor-pointer';
    }

    applyWargaReportFilters();
}

function resetWargaReportFilters() {
    const searchInput = document.getElementById('warga-report-search');
    if (searchInput) searchInput.value = '';
    filterStatus('all');
}

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        closeWargaReportModal();
    }
});
</script>
@endpush
