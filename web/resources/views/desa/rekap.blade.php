@extends('layouts.app')

@section('title', 'Riwayat & Rekap Laporan — Operator Desa')

@push('head')
<style>
    @page {
        size: A4 landscape;
        margin: 10mm 12mm;
    }

    @media print {
        /* Sembunyikan seluruh elemen UI layar, navigasi, modal, toast, dan asisten */
        #main-sidebar,
        nav,
        header:not(.print-header),
        button,
        .no-print,
        #bpbd-assistant-backdrop,
        #bpbd-assistant-toggle,
        #bpbd-assistant-panel,
        #operator-new-report-toast,
        #profile-modal,
        #modal-guest-warning,
        #modal-panduan-banjir {
            display: none !important;
        }

        /* Reset layout flex body agar pagination cetak stabil di semua browser */
        html,
        body {
            display: block !important;
            background: #ffffff !important;
            color: #0f172a !important;
            padding: 0 !important;
            margin: 0 !important;
            min-height: auto !important;
            height: auto !important;
            width: 100% !important;
            gap: 0 !important;
            font-size: 9.5pt !important;
            line-height: 1.35 !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        main {
            display: block !important;
            padding: 0 !important;
            margin: 0 !important;
            width: 100% !important;
            max-width: 100% !important;
        }

        .print-container {
            display: block !important;
            border: none !important;
            box-shadow: none !important;
            padding: 0 !important;
            margin: 0 !important;
            width: 100% !important;
            max-width: 100% !important;
        }

        .print-container > * + * {
            margin-top: 10px !important;
        }

        /* Kop surat kompak dan tegas */
        .print-kop {
            display: block !important;
            margin: 0 0 10px 0 !important;
            padding: 0 0 8px 0 !important;
            border-bottom: 2px solid #0f172a !important;
            break-inside: avoid !important;
            page-break-inside: avoid !important;
        }

        /* Ringkasan KPI versi cetak: satu baris ringkas tanpa ikon dekoratif */
        .print-kpi-grid {
            display: grid !important;
            grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
            gap: 8px !important;
            margin: 0 0 10px 0 !important;
            break-inside: avoid !important;
            page-break-inside: avoid !important;
        }

        .print-kpi-card {
            border: 1px solid #94a3b8 !important;
            border-radius: 6px !important;
            padding: 6px 10px !important;
            box-shadow: none !important;
            background: #f8fafc !important;
        }

        .print-kpi-card .print-kpi-value {
            font-size: 13pt !important;
            line-height: 1.2 !important;
            margin-top: 2px !important;
            color: #0f172a !important;
        }

        .print-kpi-card .print-kpi-sub {
            font-size: 7.5pt !important;
            color: #475569 !important;
        }

        /* Bungkus tabel tanpa border/padding/clipping */
        .print-table-card {
            border: none !important;
            border-radius: 0 !important;
            box-shadow: none !important;
            padding: 0 !important;
            margin: 0 0 10px 0 !important;
            background: #ffffff !important;
        }

        .print-impact-section {
            break-inside: avoid !important;
            page-break-inside: avoid !important;
        }

        .print-table-wrap {
            overflow: visible !important;
            width: 100% !important;
        }

        table.print-table {
            width: 100% !important;
            min-width: 0 !important;
            table-layout: fixed !important;
            border-collapse: collapse !important;
            font-size: 8.5pt !important;
        }

        table.print-table thead {
            display: table-header-group !important;
        }

        table.print-table tr {
            break-inside: avoid !important;
            page-break-inside: avoid !important;
        }

        table.print-table th,
        table.print-table td {
            border: 1px solid #475569 !important;
            padding: 4px 6px !important;
            color: #0f172a !important;
            white-space: normal !important;
            word-wrap: break-word !important;
            overflow-wrap: anywhere !important;
            vertical-align: top !important;
            line-height: 1.3 !important;
        }

        table.print-table th {
            background-color: #f1f5f9 !important;
            font-weight: 800 !important;
            font-size: 8pt !important;
            text-transform: uppercase !important;
            letter-spacing: 0.02em !important;
        }

        table.print-table .print-status-pill {
            display: inline-block !important;
            padding: 1px 5px !important;
            border-radius: 4px !important;
            font-size: 7.5pt !important;
            font-weight: 700 !important;
            border: 1px solid #94a3b8 !important;
            background: #ffffff !important;
            color: #0f172a !important;
            white-space: normal !important;
        }

        table.print-table .print-status-dot {
            display: none !important;
        }

        /* Blok tanda tangan utuh dan tidak terpotong antar halaman */
        .print-signature {
            display: flex !important;
            justify-content: flex-end !important;
            margin-top: 16px !important;
            break-inside: avoid !important;
            page-break-inside: avoid !important;
        }

        .page-break {
            page-break-after: always;
        }
    }
</style>
@endpush

@section('content')
<div class="space-y-6 w-full max-w-full print-container">

    <!-- 1. TOP HEADER BAR (HANYA DITAMPILKAN DI LAYAR, DISEMBUNYIKAN SAAT CETAK) -->
    <header class="no-print bg-white border border-[#E2E8F0] rounded-2xl px-4 py-3 shadow-2xs flex items-center justify-between gap-3">
        <!-- Sisi Kiri: Judul & Subjudul -->
        <div class="flex items-center gap-3 min-w-0">
            <div class="w-9 h-9 rounded-xl bg-[#FDBA74]/20 text-[#F26513] flex items-center justify-center font-black shadow-inner shrink-0 border border-[#FDBA74]/40">
                <svg class="w-5 h-5 text-[#F26513]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
            </div>
            <div class="min-w-0">
                <h1 class="text-sm md:text-base font-extrabold text-[#162A45] tracking-tight leading-tight truncate">Riwayat &amp; Rekapitulasi Laporan Banjir Desa</h1>
                <p class="text-[11px] text-slate-500 font-medium leading-snug mt-0.5 truncate">Desa {{ $village->name }} · Kec. {{ $village->district?->name ?? 'Sambas' }} · Arsip data dan cetak laporan resmi</p>
            </div>
        </div>

        <!-- Sisi Kanan: Badge Identitas Operator Desa & Profil Dropdown -->
        @include('components.profile-badge')
    </header>

    <!-- 2. KOP SURAT RESMI CETAK REKAPITULASI (HANYA MUNCUL DI PRINT) -->
    <div class="hidden print-kop mb-4 pb-3 border-b-2 border-black text-center">
        <div class="flex items-center justify-center gap-3.5 mb-1.5">
            <img src="{{ asset('images/logo.png') }}" alt="Logo" class="w-12 h-12 object-contain shrink-0">
            <div>
                <h2 class="text-sm font-black uppercase tracking-wider text-black leading-tight">Pemerintah Kabupaten Sambas</h2>
                <h3 class="text-xs font-bold uppercase text-black leading-tight">Kecamatan {{ $village->district?->name ?? 'Sambas' }}</h3>
                <h1 class="text-base font-black uppercase text-black leading-tight">Kantor Kepala Desa {{ $village->name }}</h1>
            </div>
        </div>
        <p class="text-[11px] text-black">Alamat: Kantor Desa {{ $village->name }}, Kabupaten Sambas, Kalimantan Barat</p>
        <div class="border-t border-black my-1.5"></div>
        <div class="pt-1">
            <h4 class="text-xs font-black uppercase underline tracking-wide">Rekapitulasi Resmi Data Kejadian Banjir &amp; Laporan Warga</h4>
            <p class="text-[11px] text-black mt-0.5">
                Periode Rekap:
                <span class="font-bold">
                    {{ $startDate ? \Carbon\Carbon::parse($startDate)->translatedFormat('d F Y') : 'Awal Pencatatan' }}
                </span>
                s/d
                <span class="font-bold">
                    {{ $endDate ? \Carbon\Carbon::parse($endDate)->translatedFormat('d F Y') : \Carbon\Carbon::now()->translatedFormat('d F Y') }}
                </span>
                @if($selectedStatus && isset($statusLabels[$selectedStatus]))
                    · Status: <span class="font-bold">{{ $statusLabels[$selectedStatus] }}</span>
                @endif
            </p>
        </div>
    </div>

    <!-- 3. FILTER BAR & AKSI CETAK (no-print) -->
    <div class="no-print bg-white border border-[#E5E9F0] rounded-3xl p-4 shadow-2xs">
        <form method="GET" action="{{ route('desa.rekap') }}" class="flex flex-col xl:flex-row xl:items-end xl:justify-between gap-2.5">
            <div class="w-full xl:w-auto grid grid-cols-2 sm:flex sm:flex-wrap xl:flex-nowrap sm:items-end gap-2">
                <!-- Tanggal Mulai -->
                <div>
                    <label class="block text-[11px] font-bold text-[#162A45] mb-1">Tanggal Mulai</label>
                    <input type="date" name="start_date" value="{{ $startDate }}"
                           class="w-full sm:w-[122px] h-9 box-border py-0 rounded-xl border border-[#DCE3EC] px-2 text-xs bg-[#F8F9FB] focus:bg-white text-[#162A45] focus:ring-2 focus:ring-[#F26513]/15 focus:border-[#F26513] outline-none">
                </div>

                <!-- Tanggal Akhir -->
                <div>
                    <label class="block text-[11px] font-bold text-[#162A45] mb-1">Tanggal Akhir</label>
                    <input type="date" name="end_date" value="{{ $endDate }}"
                           class="w-full sm:w-[122px] h-9 box-border py-0 rounded-xl border border-[#DCE3EC] px-2 text-xs bg-[#F8F9FB] focus:bg-white text-[#162A45] focus:ring-2 focus:ring-[#F26513]/15 focus:border-[#F26513] outline-none">
                </div>

                <!-- Filter Status -->
                <div class="col-span-2 sm:col-span-1 sm:w-auto">
                    <label class="block text-[11px] font-bold text-[#162A45] mb-1">Status Laporan</label>
                    <select name="status" class="w-full sm:w-[138px] h-9 box-border py-0 leading-normal rounded-xl border border-[#DCE3EC] px-2.5 text-xs font-medium bg-[#F8F9FB] focus:bg-white text-[#162A45] focus:ring-2 focus:ring-[#F26513]/15 focus:border-[#F26513] outline-none cursor-pointer">
                        <option value="">Semua Status</option>
                        @foreach($statusLabels as $k => $lbl)
                            <option value="{{ $k }}" @selected($selectedStatus === $k)>{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Tombol Terapkan Filter -->
                <div class="col-span-2 sm:col-span-1 flex items-center gap-1.5">
                    <button type="submit"
                            class="flex-1 sm:flex-none h-9 px-3 rounded-xl bg-[#162A45] hover:bg-[#1E3A5F] text-white text-xs font-bold transition-colors shadow-2xs cursor-pointer whitespace-nowrap">
                        Terapkan Filter
                    </button>
                    @if($startDate || $endDate || $selectedStatus || ($activePeriod ?? 'all') !== 'all')
                        <a href="{{ route('desa.rekap') }}" class="h-9 inline-flex items-center px-2.5 rounded-xl border border-[#DCE3EC] bg-white hover:bg-[#F5F7FA] text-xs font-bold text-[#5A6B82] transition-colors shrink-0">
                            Reset
                        </a>
                    @endif
                </div>
            </div>

            <!-- Tombol Utama Ekspor CSV, Ekspor Excel & Cetak Rekap Laporan -->
            <div class="w-full xl:w-auto grid grid-cols-2 sm:flex sm:flex-wrap xl:flex-nowrap items-center gap-1.5 shrink-0">
                <a href="{{ route('desa.rekap.csv', request()->query()) }}"
                   class="h-9 px-2.5 rounded-xl bg-white hover:bg-[#F5F7FA] text-[#162A45] border border-[#DCE3EC] text-[11.5px] font-bold shadow-2xs transition-colors inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                    <svg class="w-3.5 h-3.5 text-[#162A45] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                    </svg>
                    <span>Ekspor CSV</span>
                </a>
                <a href="{{ route('desa.rekap.excel', request()->query()) }}"
                   class="h-9 px-3 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-[11.5px] font-extrabold shadow-2xs transition-colors inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                    <svg class="w-3.5 h-3.5 text-white shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    <span>Ekspor Excel (.xlsx)</span>
                </a>
                <button type="button"
                        onclick="window.print()"
                        class="col-span-2 sm:col-span-1 h-9 px-3 rounded-xl bg-[#F26513] hover:bg-[#D9530A] text-white text-[11.5px] font-extrabold shadow-2xs transition-colors inline-flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer">
                    <svg class="w-3.5 h-3.5 text-white shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                    </svg>
                    <span>Cetak Rekap</span>
                </button>
            </div>
        </form>

        @php
            $desaPresets = [
                'today' => 'Hari Ini',
                'week' => '7 Hari',
                'month' => 'Bulan Ini',
                'year' => 'Tahun Ini',
                'all' => 'Semua Periode',
            ];
            $desaPresetBase = request()->except('period', 'start_date', 'end_date', 'page');
            $curDesaPeriod = $activePeriod ?? 'all';
        @endphp
        <div class="mt-3 pt-3 border-t border-[#F1F5F9] flex flex-col sm:flex-row sm:flex-wrap sm:items-center sm:justify-between gap-2 text-[11px] font-bold">
            <div class="flex sm:hidden items-center justify-between gap-2">
                <span class="text-[10.5px] uppercase tracking-wider text-[#5A6B82]">Filter Cepat</span>
                <span class="text-[10.5px] font-semibold text-[#5A6B82]">{{ $periodLabel ?? 'Seluruh Periode' }}</span>
            </div>
            <div class="w-full sm:w-auto grid grid-cols-3 sm:flex sm:flex-wrap sm:items-center gap-1.5">
                <span class="hidden sm:inline text-[10.5px] uppercase tracking-wider text-[#5A6B82] mr-1">Filter Cepat:</span>
                @foreach($desaPresets as $pKey => $pLbl)
                    @php
                        $isPActive = $curDesaPeriod === $pKey;
                        $pUrl = route('desa.rekap', $pKey === 'all' ? $desaPresetBase : array_merge($desaPresetBase, ['period' => $pKey]));
                    @endphp
                    <a href="{{ $pUrl }}"
                       class="px-2.5 py-1.5 sm:py-1 rounded-lg border text-center whitespace-nowrap transition-colors {{ $pKey === 'all' ? 'col-span-2 sm:col-span-1' : '' }} {{ $isPActive ? 'bg-[#F26513] text-white border-[#F26513] shadow-2xs' : 'bg-[#F8F9FB] text-[#5A6B82] border-[#E5E9F0] hover:text-[#162A45] hover:border-[#CBD5E1]' }}">
                        {{ $pLbl }}
                    </a>
                @endforeach
            </div>
            <span class="hidden sm:inline text-[10.5px] font-semibold text-[#5A6B82]">Menampilkan: {{ $periodLabel ?? 'Seluruh Periode' }}</span>
        </div>
    </div>

    <!-- 4. RINGKASAN REKAP PERIODE TERPILIH (3 KARTU KPI SERAGAM) -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 print-kpi-grid">
        <div class="bg-white border border-[#E5E9F0] rounded-2xl px-4 py-3.5 shadow-2xs flex items-center justify-between gap-2 print-kpi-card">
            <div class="min-w-0">
                <p class="text-[10px] uppercase font-bold text-[#5A6B82] tracking-wider">Total Laporan Masuk</p>
                <p class="text-2xl font-black text-[#162A45] font-mono-num mt-0.5 print-kpi-value">{{ $totalReports }} <span class="text-xs font-bold text-[#5A6B82]">Laporan</span></p>
                <p class="text-[10.5px] text-[#5A6B82] mt-0.5 print-kpi-sub">Pada periode tanggal terpilih</p>
            </div>
            <div class="no-print w-9 h-9 rounded-xl bg-[#F8F9FB] border border-[#E5E9F0] text-[#162A45] flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
            </div>
        </div>

        <div class="bg-white border border-[#E5E9F0] rounded-2xl px-4 py-3.5 shadow-2xs flex items-center justify-between gap-2 print-kpi-card">
            <div class="min-w-0">
                <p class="text-[10px] uppercase font-bold text-[#5A6B82] tracking-wider">Laporan Terverifikasi</p>
                <p class="text-2xl font-black text-emerald-700 font-mono-num mt-0.5 print-kpi-value">{{ $verifiedReports }} <span class="text-xs font-bold text-[#5A6B82]">Laporan</span></p>
                <p class="text-[10.5px] text-[#5A6B82] mt-0.5 print-kpi-sub">Divalidasi resmi operator desa</p>
            </div>
            <div class="no-print w-9 h-9 rounded-xl bg-emerald-50 border border-emerald-200/80 text-emerald-700 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
        </div>

        <div class="bg-white border border-[#E5E9F0] rounded-2xl px-4 py-3.5 shadow-2xs flex items-center justify-between gap-2 print-kpi-card">
            <div class="min-w-0">
                <p class="text-[10px] uppercase font-bold text-[#5A6B82] tracking-wider">Tinggi Air Dominan</p>
                <p class="text-lg font-black text-[#EA580C] mt-1 truncate print-kpi-value">{{ $mostFrequentWaterLevel }}</p>
                <p class="text-[10.5px] text-[#5A6B82] mt-0.5 print-kpi-sub">Karakteristik genangan terbanyak</p>
            </div>
            <div class="no-print w-9 h-9 rounded-xl bg-[#FFF3E8] border border-[#FDBA74]/60 text-[#EA580C] flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 2.69l5.66 5.66a8 8 0 11-11.31 0z"/>
                </svg>
            </div>
        </div>
    </div>

    <!-- 4B. RIWAYAT & RINGKASAN DAMPAK BANJIR DESA PER TANGGAL (REKAP EXCEL & CETAK) -->
    <div class="bg-white border border-[#E5E9F0] rounded-2xl p-4 shadow-2xs space-y-3 print-table-card print-impact-section">
        <div class="flex flex-col sm:flex-row sm:flex-wrap sm:items-center sm:justify-between gap-2.5 sm:gap-2">
            <div>
                <p class="text-[10px] uppercase font-bold text-[#5A6B82] tracking-wider">Riwayat Dampak Banjir Desa ({{ $periodLabel ?? 'Seluruh Periode' }})</p>
                <p class="text-[11px] text-[#5A6B82]">Tercatat per tanggal kejadian (masuk otomatis ke Sheet 1 <strong class="text-[#162A45]">Ekspor Excel (.xlsx)</strong>)</p>
            </div>
            <div class="w-full sm:w-auto grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-1.5 sm:gap-2 text-xs">
                <span class="px-2.5 py-1 rounded-xl bg-[#F8F9FB] border border-[#E5E9F0] font-bold text-[#162A45] text-center">
                    Rumah: <span class="font-mono-num font-black">{{ number_format((int) (($impactRecords ?? collect())->isNotEmpty() ? ($impactTotals['houses'] ?? 0) : ($village->affected_houses_count ?? 0)), 0, ',', '.') }}</span>
                </span>
                <span class="px-2.5 py-1 rounded-xl bg-[#F8F9FB] border border-[#E5E9F0] font-bold text-[#162A45] text-center">
                    KK: <span class="font-mono-num font-black">{{ number_format((int) (($impactRecords ?? collect())->isNotEmpty() ? ($impactTotals['kk'] ?? 0) : ($village->affected_kk_count ?? 0)), 0, ',', '.') }}</span>
                </span>
                <span class="px-2.5 py-1 rounded-xl bg-[#FFF3E8] border border-[#FDBA74]/60 font-bold text-[#EA580C] text-center">
                    Jiwa: <span class="font-mono-num font-black">{{ number_format((int) (($impactRecords ?? collect())->isNotEmpty() ? ($impactTotals['people'] ?? 0) : ($village->affected_people_count ?? 0)), 0, ',', '.') }}</span>
                </span>
                <span class="px-2.5 py-1 rounded-xl bg-[#F8F9FB] border border-[#E5E9F0] font-bold text-[#162A45] text-center">
                    Pengungsi: <span class="font-mono-num font-black">{{ number_format((int) ($impactTotals['evacuees'] ?? 0), 0, ',', '.') }}</span>
                </span>
                <span class="col-span-2 sm:col-span-1 px-2.5 py-1 rounded-xl bg-[#F8F9FB] border border-[#E5E9F0] font-bold text-[#162A45] text-center">
                    Akses: {{ $village->roadAccessLabel() }}
                </span>
            </div>
        </div>

        <div class="flex flex-col sm:flex-row sm:flex-wrap sm:items-center gap-2 sm:gap-1.5 rounded-xl border border-[#E5E9F0] bg-[#F8F9FB] px-3 py-2.5 sm:py-2 text-[11px]">
            <span class="font-extrabold text-[#162A45] sm:mr-1">
                Kelompok Rentan ({{ number_format($village->totalVulnerableCount(), 0, ',', '.') }} Jiwa):
            </span>
            <div class="grid grid-cols-2 sm:flex sm:flex-wrap gap-1.5 w-full sm:w-auto">
                <span class="px-2 py-1 sm:py-0.5 rounded-lg bg-white border border-[#E5E9F0] font-bold text-[#162A45] text-center">
                    Lansia: <span class="font-mono-num font-black">{{ number_format((int) ($village->vulnerable_elderly_count ?? 0), 0, ',', '.') }}</span>
                </span>
                <span class="px-2 py-1 sm:py-0.5 rounded-lg bg-white border border-[#E5E9F0] font-bold text-[#162A45] text-center">
                    Balita: <span class="font-mono-num font-black">{{ number_format((int) ($village->vulnerable_toddlers_count ?? 0), 0, ',', '.') }}</span>
                </span>
                <span class="px-2 py-1 sm:py-0.5 rounded-lg bg-white border border-[#E5E9F0] font-bold text-[#162A45] text-center">
                    Ibu Hamil: <span class="font-mono-num font-black">{{ number_format((int) ($village->vulnerable_pregnant_count ?? 0), 0, ',', '.') }}</span>
                </span>
                <span class="px-2 py-1 sm:py-0.5 rounded-lg bg-white border border-[#E5E9F0] font-bold text-[#162A45] text-center">
                    Disabilitas: <span class="font-mono-num font-black">{{ number_format((int) ($village->vulnerable_disabled_count ?? 0), 0, ',', '.') }}</span>
                </span>
            </div>
        </div>

        @if(($impactRecords ?? collect())->isNotEmpty())
            <p class="md:hidden no-print text-[11px] text-[#5A6B82]">Geser tabel dampak ke samping untuk melihat semua kolom &rarr;</p>
            <div class="native-table-scroll print-table-wrap rounded-xl border border-[#E5E9F0]">
                <table class="w-full text-left text-xs border-collapse print-table">
                    <thead>
                        <tr class="bg-[#F8F9FB] text-[#475569] border-b border-[#E5E9F0] text-[10.5px] uppercase font-bold">
                            <th class="bg-[#F8F9FB] py-2 px-2.5 whitespace-nowrap">Tanggal</th>
                            <th class="py-2 px-2.5 text-center">Status</th>
                            <th class="py-2 px-2.5 text-center whitespace-nowrap">Rumah</th>
                            <th class="py-2 px-2.5 text-center whitespace-nowrap">KK</th>
                            <th class="py-2 px-2.5 text-center whitespace-nowrap">Jiwa</th>
                            <th class="py-2 px-2.5 text-center whitespace-nowrap">Pengungsi</th>
                            <th class="py-2 px-2.5 text-center whitespace-nowrap">Kelompok Rentan</th>
                            <th class="py-2 px-2.5">Catatan</th>
                            <th class="no-print py-2 px-2.5 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E5E9F0]">
                        @foreach($impactRecords as $imp)
                            @php
                                $impUpdatedWib = $imp->updated_at?->copy()->timezone('Asia/Jakarta')->format('H:i');
                                $impActorFull = $imp->recorder
                                    ? ($imp->recorder->role === \App\Models\User::ROLE_ADMIN_BPBD ? 'Admin BPBD' : 'Operator Desa')
                                    : null;
                                $impActorLabel = $imp->recorder
                                    ? ($imp->recorder->role === \App\Models\User::ROLE_ADMIN_BPBD ? 'BPBD' : 'Op. Desa')
                                    : null;
                                $impVulnParts = [];
                                if ((int) ($village->vulnerable_elderly_count ?? 0) > 0) $impVulnParts[] = 'Lansia ' . (int) $village->vulnerable_elderly_count;
                                if ((int) ($village->vulnerable_toddlers_count ?? 0) > 0) $impVulnParts[] = 'Balita ' . (int) $village->vulnerable_toddlers_count;
                                if ((int) ($village->vulnerable_pregnant_count ?? 0) > 0) $impVulnParts[] = 'Bumil ' . (int) $village->vulnerable_pregnant_count;
                                if ((int) ($village->vulnerable_disabled_count ?? 0) > 0) $impVulnParts[] = 'Disabilitas ' . (int) $village->vulnerable_disabled_count;
                            @endphp
                            <tr class="hover:bg-[#F9FAFB]">
                                <td class="py-2 px-2.5 whitespace-nowrap">
                                    <span class="block font-bold text-[#162A45]">{{ $imp->impact_date?->translatedFormat('d M Y') }}</span>
                                    @if($impUpdatedWib)
                                        <span @if($impActorFull) title="Diperbarui oleh {{ $impActorFull }}" @endif class="block text-[10px] font-medium text-[#5A6B82]">{{ $impUpdatedWib }} WIB{{ $impActorLabel ? ' · ' . $impActorLabel : '' }}</span>
                                    @endif
                                </td>
                                <td class="py-2 px-2.5 text-center whitespace-nowrap">
                                    @if($imp->status === \App\Models\VillageFloodImpact::STATUS_SELESAI)
                                        <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold">Selesai / Surut</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full bg-red-50 text-red-700 border border-red-200 text-[10px] font-bold">Aktif</span>
                                    @endif
                                </td>
                                <td class="py-2 px-2.5 text-center whitespace-nowrap font-mono-num font-bold text-[#162A45]">{{ number_format($imp->affected_houses_count, 0, ',', '.') }}</td>
                                <td class="py-2 px-2.5 text-center whitespace-nowrap font-mono-num font-bold text-[#162A45]">{{ number_format($imp->affected_kk_count, 0, ',', '.') }}</td>
                                <td class="py-2 px-2.5 text-center whitespace-nowrap font-mono-num font-black text-[#EA580C]">{{ number_format($imp->affected_people_count, 0, ',', '.') }}</td>
                                <td class="py-2 px-2.5 text-center whitespace-nowrap font-mono-num font-bold text-[#162A45]">{{ number_format($imp->evacuees_count, 0, ',', '.') }}</td>
                                <td @if($impVulnParts !== []) title="{{ implode(' · ', $impVulnParts) }}" @endif class="py-2 px-2.5 text-center text-[11px] font-semibold text-[#5A6B82] leading-relaxed">
                                    @if($impVulnParts !== [])
                                        <div class="space-y-0.5">
                                            @foreach(array_chunk($impVulnParts, 2) as $vulnPair)
                                                <span class="block whitespace-nowrap">{{ implode(' · ', $vulnPair) }}</span>
                                            @endforeach
                                        </div>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="py-2 px-2.5 text-slate-600">{{ $imp->notes ?: '-' }}</td>
                                <td class="no-print py-2 px-2.5 text-center whitespace-nowrap">
                                    @if($imp->status === \App\Models\VillageFloodImpact::STATUS_AKTIF)
                                        <form method="POST" action="{{ route('desa.dampak.resolve', $imp) }}" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="px-2.5 py-1 rounded-lg border border-emerald-300 bg-emerald-50 hover:bg-emerald-700 text-emerald-800 hover:text-white text-[10.5px] font-bold transition-colors cursor-pointer">
                                                Tandai Surut
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-[10.5px] text-slate-400">Arsip</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <!-- 5. TABEL HIMPUNAN LAPORAN WARGA -->
    <div class="bg-white border border-[#E2E8F0] rounded-3xl p-5 md:p-6 shadow-xs space-y-4 print-table-card">
        <div class="no-print flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pb-3 border-b border-[#E2E8F0]">
            <div class="min-w-0">
                <h2 class="text-sm md:text-base font-black text-[#162A45] leading-snug">Tabel Himpunan Laporan Kejadian Banjir</h2>
                <p class="text-xs text-slate-500 mt-0.5 leading-relaxed">Menampilkan seluruh arsip data laporan warga Desa {{ $village->name }}</p>
            </div>
            <span class="self-start sm:self-auto px-3 py-1 rounded-full bg-[#FFF3E8] text-[#EA580C] border border-[#FDBA74]/60 text-xs font-bold whitespace-nowrap shrink-0">
                {{ $reports->total() }} Data Ditemukan
            </span>
        </div>

        <!-- Stacked Card Mobile (<768px, Disembunyikan Saat Cetak PDF/Print) -->
        <div class="md:hidden print:hidden divide-y divide-[#E2E8F0]">
            @forelse($reports as $index => $rep)
                @php
                    $rawDusunMob = trim((string) ($rep->ai_extracted_json['dusun'] ?? ''));
                    $rawRtRwMob = trim((string) ($rep->ai_extracted_json['rt_rw'] ?? ''));
                    $cleanDusunMob = ($rawDusunMob === '' || strtolower($rawDusunMob) === 'belum diketahui' || $rawDusunMob === '-') ? null : $rawDusunMob;
                    $cleanRtRwMob = ($rawRtRwMob === '' || strtolower($rawRtRwMob) === 'belum diketahui' || $rawRtRwMob === '-') ? null : $rawRtRwMob;
                    $lokasiLabelMob = ($cleanDusunMob && $cleanRtRwMob)
                        ? $cleanDusunMob . ' / ' . $cleanRtRwMob
                        : ($cleanDusunMob ?? $cleanRtRwMob ?? '-');
                @endphp
                <div class="py-3.5 space-y-2">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="flex items-center gap-1.5">
                                <span class="text-[11px] font-bold text-slate-400">#{{ ($reports->firstItem() ?? 1) + $index }}</span>
                                <span class="font-mono font-black text-xs text-[#162A45]">{{ $rep->report_code }}</span>
                            </div>
                            <p class="text-[10.5px] text-slate-500 mt-0.5">{{ $rep->created_at->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB</p>
                        </div>
                        <div class="shrink-0">
                            @if($rep->status === 'terverifikasi')
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200/80 whitespace-nowrap">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Terverifikasi
                                </span>
                            @elseif($rep->status === 'selesai')
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-200 whitespace-nowrap">
                                    <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span> Selesai
                                </span>
                            @elseif($rep->status === 'sedang_ditinjau')
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-sky-50 text-sky-800 border border-sky-200 whitespace-nowrap">
                                    <span class="w-1.5 h-1.5 rounded-full bg-sky-500"></span> Ditinjau
                                </span>
                            @elseif($rep->status === 'memerlukan_perbaikan')
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#FFF3E8] text-[#C2410C] border border-[#FDBA74]/80 whitespace-nowrap">
                                    <span class="w-1.5 h-1.5 rounded-full bg-[#F26513]"></span> Perbaikan
                                </span>
                            @elseif($rep->status === 'ditolak')
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-red-50 text-red-700 border border-red-200 whitespace-nowrap">
                                    <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span> Ditolak
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200 whitespace-nowrap">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> Menunggu
                                </span>
                            @endif
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                        <div class="flex items-center gap-2 min-w-0">
                            @include('components.user-avatar', [
                                'userId' => $rep->user_id,
                                'name' => $rep->reporter?->name ?? 'Warga Sambas',
                                'sizeClass' => 'w-6 h-6 rounded-lg text-[9px] shrink-0',
                                'bgClass' => 'bg-[#FFF3E8] text-[#EA580C] border border-[#FDBA74]/70',
                            ])
                            <span class="font-bold text-[#162A45] truncate">{{ $rep->reporter?->name ?? 'Warga Sambas' }}</span>
                        </div>
                        <span class="font-semibold text-[#162A45] bg-[#F8F9FB] border border-[#E5E9F0] px-2 py-0.5 rounded-lg text-[11px]">{{ $rep->waterLevelLabel() }}</span>
                    </div>

                    <div class="text-[11px] text-slate-600 space-y-1 bg-[#F8F9FB] border border-[#E5E9F0] rounded-xl px-3 py-2">
                        <p><strong class="text-[#162A45]">Dusun / RT:</strong> {{ $lokasiLabelMob }}</p>
                        <p class="italic"><strong class="not-italic text-[#162A45]">Catatan:</strong> {{ $rep->verifier_note ?: '-' }}</p>
                    </div>
                </div>
            @empty
                <div class="py-8 text-center text-slate-400 text-xs">
                    Tidak ada data laporan yang sesuai dengan kriteria filter yang dipilih.
                </div>
            @endforelse
        </div>

        <div class="hidden md:block print:block overflow-x-auto print-table-wrap">
            <table class="w-full min-w-[820px] text-left text-xs print-table">
                <colgroup>
                    <col style="width: 4%;">
                    <col style="width: 11%;">
                    <col style="width: 13%;">
                    <col style="width: 15%;">
                    <col style="width: 14%;">
                    <col style="width: 11%;">
                    <col style="width: 10%;">
                    <col style="width: 22%;">
                </colgroup>
                <thead>
                    <tr class="text-[#475569] font-bold border-b border-[#E2E8F0] bg-[#F8F9FB]">
                        <th class="py-2.5 px-2.5 text-center">No</th>
                        <th class="py-2.5 px-2.5">Kode Laporan</th>
                        <th class="py-2.5 px-2.5">Tanggal &amp; Waktu</th>
                        <th class="py-2.5 px-2.5">Nama Pelapor</th>
                        <th class="py-2.5 px-2.5">Dusun / RT</th>
                        <th class="py-2.5 px-2.5">Ketinggian Air</th>
                        <th class="py-2.5 px-2.5">Status</th>
                        <th class="py-2.5 px-2.5">Catatan Petugas</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E2E8F0]">
                    @forelse($reports as $index => $rep)
                        @php
                            $rawDusun = trim((string) ($rep->ai_extracted_json['dusun'] ?? ''));
                            $rawRtRw = trim((string) ($rep->ai_extracted_json['rt_rw'] ?? ''));
                            $cleanDusun = ($rawDusun === '' || strtolower($rawDusun) === 'belum diketahui' || $rawDusun === '-') ? null : $rawDusun;
                            $cleanRtRw = ($rawRtRw === '' || strtolower($rawRtRw) === 'belum diketahui' || $rawRtRw === '-') ? null : $rawRtRw;
                            $lokasiLabel = ($cleanDusun && $cleanRtRw)
                                ? $cleanDusun . ' / ' . $cleanRtRw
                                : ($cleanDusun ?? $cleanRtRw ?? '-');
                        @endphp
                        <tr class="hover:bg-[#F9FAFB] transition-colors">
                            <td class="py-3 px-2.5 text-center font-bold text-slate-500">
                                {{ ($reports->firstItem() ?? 1) + $index }}
                            </td>
                            <td class="py-3 px-2.5 font-mono font-black text-[#162A45] whitespace-nowrap">
                                {{ $rep->report_code }}
                            </td>
                            <td class="py-3 px-2.5 text-slate-600 whitespace-nowrap">
                                {{ $rep->created_at->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB
                            </td>
                            <td class="py-3 px-2.5 font-bold text-[#162A45]">
                                <div class="flex items-center gap-2">
                                    @include('components.user-avatar', [
                                        'userId' => $rep->user_id,
                                        'name' => $rep->reporter?->name ?? 'Warga Sambas',
                                        'sizeClass' => 'w-6 h-6 rounded-lg text-[9px] shrink-0',
                                        'bgClass' => 'bg-[#FFF3E8] text-[#EA580C] border border-[#FDBA74]/70',
                                        'extraClass' => 'no-print',
                                    ])
                                    <span>{{ $rep->reporter?->name ?? 'Warga Sambas' }}</span>
                                </div>
                            </td>
                            <td class="py-3 px-2.5 text-slate-700">
                                {{ $lokasiLabel }}
                            </td>
                            <td class="py-3 px-2.5 font-semibold text-[#162A45]">
                                {{ $rep->waterLevelLabel() }}
                            </td>
                            <td class="py-3 px-2.5">
                                @if($rep->status === 'terverifikasi')
                                    <span class="print-status-pill inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200/80 whitespace-nowrap">
                                        <span class="print-status-dot w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        Terverifikasi
                                    </span>
                                @elseif($rep->status === 'selesai')
                                    <span class="print-status-pill inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-200 whitespace-nowrap">
                                        <span class="print-status-dot w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                        Selesai
                                    </span>
                                @elseif($rep->status === 'sedang_ditinjau')
                                    <span class="print-status-pill inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-sky-50 text-sky-800 border border-sky-200 whitespace-nowrap">
                                        <span class="print-status-dot w-1.5 h-1.5 rounded-full bg-sky-500"></span>
                                        Ditinjau
                                    </span>
                                @elseif($rep->status === 'memerlukan_perbaikan')
                                    <span class="print-status-pill inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#FFF3E8] text-[#C2410C] border border-[#FDBA74]/80 whitespace-nowrap">
                                        <span class="print-status-dot w-1.5 h-1.5 rounded-full bg-[#F26513]"></span>
                                        Perbaikan
                                    </span>
                                @elseif($rep->status === 'ditolak')
                                    <span class="print-status-pill inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-red-50 text-red-700 border border-red-200 whitespace-nowrap">
                                        <span class="print-status-dot w-1.5 h-1.5 rounded-full bg-red-500"></span>
                                        Ditolak
                                    </span>
                                @else
                                    <span class="print-status-pill inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200 whitespace-nowrap">
                                        <span class="print-status-dot w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                        Menunggu
                                    </span>
                                @endif
                            </td>
                            <td class="py-3 px-2.5 text-slate-600 italic leading-relaxed">
                                {{ $rep->verifier_note ?: '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-8 text-center text-slate-400 text-xs">
                                Tidak ada data laporan yang sesuai dengan kriteria filter yang dipilih.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="no-print pt-2">
            {{ $reports->links() }}
        </div>
    </div>

    <!-- 6. BLOK TANDA TANGAN OPERATOR DESA (MUNCUL DI POJOK KANAN BAWAH SAAT CETAK) -->
    <div class="hidden print-signature mt-6 justify-end">
        <div class="text-center min-w-[260px] max-w-[320px] space-y-0.5 text-xs text-black">
            <p>{{ $village->name }}, {{ \Carbon\Carbon::now()->translatedFormat('d F Y') }}</p>
            <p class="font-bold">Operator Siaga Banjir Desa {{ $village->name }}</p>
            <div class="h-14"></div> <!-- Ruang tanda tangan & cap stempel -->
            <p class="font-black underline text-xs leading-snug">{{ auth()->user()->name }}</p>
            <p class="text-[10px] text-slate-600">ID Petugas: {{ auth()->user()->officer_id ?: auth()->user()->email }}</p>
        </div>
    </div>

</div>
@endsection