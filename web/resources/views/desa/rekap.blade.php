@extends('layouts.app')

@section('title', 'Riwayat & Rekap Laporan — Operator Desa')

@push('head')
<style>
    @media print {
        /* Sembunyikan elemen navigasi, filter, dan tombol */
        #main-sidebar, nav, header:not(.print-header), button, .no-print {
            display: none !important;
        }
        /* Mode cetak bersih */
        body {
            background: #ffffff !important;
            color: #000000 !important;
            padding: 0 !important;
            margin: 0 !important;
            font-size: 11pt !important;
        }
        main {
            padding: 0 !important;
            margin: 0 !important;
            width: 100% !important;
            max-width: 100% !important;
        }
        .print-container {
            border: none !important;
            box-shadow: none !important;
            padding: 0 !important;
            margin: 0 !important;
        }
        .print-kop {
            display: block !important;
        }
        .print-signature {
            display: flex !important;
        }
        table {
            width: 100% !important;
            border-collapse: collapse !important;
        }
        th, td {
            border: 1px solid #333333 !important;
            padding: 6px 8px !important;
            color: #000000 !important;
        }
        th {
            background-color: #f0f0f0 !important;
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
    <header class="no-print bg-white border border-[#E2E8F0] rounded-3xl p-3 md:py-3 md:px-5 shadow-xs flex items-center justify-between gap-3">
        <!-- Sisi Kiri: Judul & Subjudul -->
        <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-2xl bg-[#FDBA74]/20 text-[#F26513] flex items-center justify-center font-black shadow-inner shrink-0 border border-[#FDBA74]/40">
                <svg class="w-5 h-5 text-[#F26513]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
            </div>
            <div>
                <h1 class="text-sm md:text-base font-extrabold text-[#162A45] tracking-tight leading-tight">Riwayat &amp; Rekapitulasi Laporan Banjir Desa</h1>
                <p class="text-[11px] text-slate-500 font-medium leading-none mt-0.5">Desa {{ $village->name }} · Kec. {{ $village->district?->name ?? 'Sambas' }} · Arsip data dan cetak laporan resmi</p>
            </div>
        </div>

        <!-- Sisi Kanan: Badge Identitas Operator Desa & Profil Dropdown -->
        @include('components.profile-badge')
    </header>

    <!-- 2. KOP SURAT RESMI CETAK REKAPITULASI (HANYA MUNCUL DI PRINT) -->
    <div class="hidden print-kop mb-6 pb-4 border-b-2 border-black text-center space-y-1">
        <div class="flex items-center justify-center gap-4 mb-2">
            <img src="{{ asset('images/logo.png') }}" alt="Logo" class="w-14 h-14 object-contain">
            <div>
                <h2 class="text-base font-black uppercase tracking-wider text-black">Pemerintah Kabupaten Sambas</h2>
                <h3 class="text-sm font-bold uppercase text-black">Kecamatan {{ $village->district?->name ?? 'Sambas' }}</h3>
                <h1 class="text-lg font-black uppercase text-black">Kantor Kepala Desa {{ $village->name }}</h1>
            </div>
        </div>
        <p class="text-xs text-black">Alamat: Kantor Desa {{ $village->name }}, Kabupaten Sambas, Kalimantan Barat</p>
        <div class="border-t border-black my-1"></div>
        <div class="pt-2">
            <h4 class="text-sm font-black uppercase underline tracking-wide">Rekapitulasi Resmi Data Kejadian Banjir &amp; Laporan Warga</h4>
            <p class="text-xs text-black mt-0.5">
                Periode Rekap: 
                <span class="font-bold">
                    {{ $startDate ? \Carbon\Carbon::parse($startDate)->translatedFormat('d F Y') : 'Awal Pencatatan' }}
                </span> 
                s/d 
                <span class="font-bold">
                    {{ $endDate ? \Carbon\Carbon::parse($endDate)->translatedFormat('d F Y') : \Carbon\Carbon::now()->translatedFormat('d F Y') }}
                </span>
            </p>
        </div>
    </div>

    <!-- 3. FILTER BAR & AKSI CETAK (no-print) -->
    <div class="no-print bg-white border border-[#E2E8F0] rounded-3xl p-5 shadow-xs">
        <form method="GET" action="{{ route('desa.rekap') }}" class="flex flex-wrap items-end justify-between gap-4">
            <div class="flex flex-wrap items-center gap-3">
                <!-- Tanggal Mulai -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Mulai</label>
                    <input type="date" name="start_date" value="{{ $startDate }}" 
                           class="rounded-xl border border-slate-300 px-3 py-2 text-xs bg-white text-slate-800 focus:ring-2 focus:ring-[#F26513] focus:border-[#F26513] outline-none">
                </div>

                <!-- Tanggal Akhir -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Akhir</label>
                    <input type="date" name="end_date" value="{{ $endDate }}" 
                           class="rounded-xl border border-slate-300 px-3 py-2 text-xs bg-white text-slate-800 focus:ring-2 focus:ring-[#F26513] focus:border-[#F26513] outline-none">
                </div>

                <!-- Filter Status -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Status Laporan</label>
                    <select name="status" class="rounded-xl border border-slate-300 px-3 py-2 text-xs bg-white text-slate-800 focus:ring-2 focus:ring-[#F26513] focus:border-[#F26513] outline-none">
                        <option value="">Semua Status</option>
                        @foreach($statusLabels as $k => $lbl)
                            <option value="{{ $k }}" @selected($selectedStatus === $k)>{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Tombol Terapkan Filter -->
                <div class="pt-5">
                    <button type="submit" 
                            class="px-4 py-2 rounded-xl bg-[#162A45] hover:bg-[#F26513] text-white text-xs font-bold transition-all shadow-xs cursor-pointer">
                        Terapkan Filter
                    </button>
                    @if($startDate || $endDate || $selectedStatus)
                        <a href="{{ route('desa.rekap') }}" class="ml-1.5 px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-600 hover:bg-slate-100 transition-all">
                            Reset
                        </a>
                    @endif
                </div>
            </div>

            <!-- Tombol Utama Ekspor CSV & Cetak Rekap Laporan -->
            <div class="flex items-center gap-2">
                <a href="{{ route('desa.rekap.csv', request()->query()) }}"
                   class="px-4 py-2.5 rounded-xl bg-[#162A45] hover:bg-[#F26513] text-white text-xs font-bold shadow-xs transition-all flex items-center gap-2">
                    <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                    </svg>
                    <span>Ekspor CSV</span>
                </a>
                <button type="button" 
                        onclick="window.print()" 
                        class="px-5 py-2.5 rounded-xl bg-[#F26513] hover:bg-[#162A45] text-white text-xs font-black shadow-md hover:shadow-lg transition-all flex items-center gap-2 cursor-pointer">
                    <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                    </svg>
                    <span>Cetak Rekap Laporan</span>
                </button>
            </div>
        </form>
    </div>

    <!-- 4. RINGKASAN REKAP PERIODE TERPILIH (3 KARTU KPI) -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white border-l-4 border-l-[#162A45] border border-[#E2E8F0] rounded-2xl p-4 shadow-xs">
            <p class="text-xs font-bold text-slate-500">Total Laporan Masuk</p>
            <p class="text-2xl font-black text-[#162A45] mt-1">{{ $totalReports }} Laporan</p>
            <p class="text-[11px] text-slate-400 mt-0.5">Pada periode tanggal yang dipilih</p>
        </div>

        <div class="bg-white border-l-4 border-l-[#F26513] border border-[#E2E8F0] rounded-2xl p-4 shadow-xs">
            <p class="text-xs font-bold text-slate-500">Laporan Terverifikasi</p>
            <p class="text-2xl font-black text-[#F26513] mt-1">{{ $verifiedReports }} Laporan</p>
            <p class="text-[11px] text-slate-400 mt-0.5">Divalidasi resmi oleh operator desa</p>
        </div>

        <div class="bg-white border-l-4 border-l-amber-500 border border-[#E2E8F0] rounded-2xl p-4 shadow-xs">
            <p class="text-xs font-bold text-slate-500">Kategori Tinggi Air Terbanyak</p>
            <p class="text-lg font-black text-amber-700 mt-1 truncate">{{ $mostFrequentWaterLevel }}</p>
            <p class="text-[11px] text-slate-400 mt-0.5">Karakteristik genangan paling dominan</p>
        </div>
    </div>

    <!-- 5. TABEL HIMPUNAN LAPORAN WARGA -->
    <div class="bg-white border border-[#E2E8F0] rounded-3xl p-5 md:p-6 shadow-xs space-y-4">
        <div class="no-print flex items-center justify-between pb-3 border-b border-[#E2E8F0]">
            <div>
                <h2 class="text-sm md:text-base font-black text-[#162A45]">Tabel Himpunan Laporan Kejadian Banjir</h2>
                <p class="text-xs text-slate-500">Menampilkan seluruh arsip data laporan warga Desa {{ $village->name }}</p>
            </div>
            <span class="px-3 py-1 rounded-full bg-[#FDBA74]/20 text-[#F26513] border border-[#FDBA74]/40 text-xs font-bold">
                {{ $reports->total() }} Data Ditemukan
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="text-slate-500 font-bold border-b border-[#E2E8F0] bg-[#F9FAFB]">
                        <th class="py-2.5 px-3 w-10 text-center">No</th>
                        <th class="py-2.5 px-3">Kode Laporan</th>
                        <th class="py-2.5 px-3">Tanggal &amp; Waktu</th>
                        <th class="py-2.5 px-3">Nama Pelapor</th>
                        <th class="py-2.5 px-3">Dusun / RT</th>
                        <th class="py-2.5 px-3">Ketinggian Air</th>
                        <th class="py-2.5 px-3">Status</th>
                        <th class="py-2.5 px-3">Catatan Petugas</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E2E8F0]">
                    @forelse($reports as $index => $rep)
                        <tr class="hover:bg-[#F9FAFB] transition-colors">
                            <td class="py-3 px-3 text-center font-bold text-slate-500">
                                {{ ($reports->firstItem() ?? 1) + $index }}
                            </td>
                            <td class="py-3 px-3 font-mono font-black text-[#162A45] whitespace-nowrap">
                                {{ $rep->report_code }}
                            </td>
                            <td class="py-3 px-3 text-slate-600 whitespace-nowrap">
                                {{ $rep->created_at->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB
                            </td>
                            <td class="py-3 px-3 font-bold text-slate-800 whitespace-nowrap">
                                <div class="flex items-center gap-2">
                                    @include('components.user-avatar', [
                                        'userId' => $rep->user_id,
                                        'name' => $rep->reporter?->name ?? 'Warga Sambas',
                                        'sizeClass' => 'w-6 h-6 rounded-lg text-[9px]',
                                        'bgClass' => 'bg-[#FFF3E8] text-[#EA580C] border border-[#FDBA74]/70',
                                        'extraClass' => 'no-print',
                                    ])
                                    <span>{{ $rep->reporter?->name ?? 'Warga Sambas' }}</span>
                                </div>
                            </td>
                            <td class="py-3 px-3 text-slate-700 whitespace-nowrap">
                                {{ $rep->ai_extracted_json['dusun'] ?? '-' }} / {{ $rep->ai_extracted_json['rt_rw'] ?? '-' }}
                            </td>
                            <td class="py-3 px-3 font-semibold text-slate-800 whitespace-nowrap">
                                {{ $rep->waterLevelLabel() }}
                            </td>
                            <td class="py-3 px-3 whitespace-nowrap">
                                @if($rep->status === 'terverifikasi')
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-emerald-100 text-emerald-800 border border-emerald-300">
                                        Terverifikasi
                                    </span>
                                @elseif($rep->status === 'selesai')
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-slate-200 text-slate-700 border border-slate-300">
                                        Selesai
                                    </span>
                                @elseif($rep->status === 'sedang_ditinjau')
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-sky-100 text-sky-800 border border-sky-300">
                                        Ditinjau
                                    </span>
                                @elseif($rep->status === 'memerlukan_perbaikan')
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-orange-100 text-orange-800 border border-orange-300">
                                        Perbaikan
                                    </span>
                                @elseif($rep->status === 'ditolak')
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-red-100 text-red-800 border border-red-300">
                                        Ditolak
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-amber-100 text-amber-800 border border-amber-300">
                                        Menunggu
                                    </span>
                                @endif
                            </td>
                            <td class="py-3 px-3 text-slate-600 max-w-xs italic">
                                {{ $rep->verifier_note ?? '-' }}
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
    <div class="hidden print-signature mt-12 justify-end">
        <div class="text-center w-64 space-y-1 text-xs text-black">
            <p>{{ $village->name }}, {{ \Carbon\Carbon::now()->translatedFormat('d F Y') }}</p>
            <p class="font-bold">Operator Siaga Banjir Desa {{ $village->name }}</p>
            <div class="h-20"></div> <!-- Ruang tanda tangan & cap stempel -->
            <p class="font-black underline text-sm">{{ auth()->user()->name }}</p>
            <p class="text-[10px] text-slate-600">ID Petugas: {{ auth()->user()->email }}</p>
        </div>
    </div>

</div>
@endsection