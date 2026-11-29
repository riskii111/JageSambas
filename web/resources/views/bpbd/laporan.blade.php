@extends('layouts.app')

@section('title', 'Semua Laporan Banjir — Admin BPBD')

@section('content')
<div class="space-y-5 w-full">

    <!-- 1. TOP HEADER BAR: KONSISTEN DENGAN IDENTITAS VISUAL JAGESAMBAS -->
    <header class="bg-white border border-[#AEC3B0]/40 rounded-3xl p-3 md:py-2.5 md:px-4 shadow-sm flex items-center justify-between gap-2">
        <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-xl bg-[#0F2A1D] text-[#E3EED4] flex items-center justify-center font-extrabold shadow-inner shrink-0">
                <svg class="w-4 h-4 text-[#E3EED4]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                </svg>
            </div>
            <div>
                <h1 class="text-sm md:text-base font-extrabold text-[#0F2A1D] tracking-tight leading-tight">Semua Laporan Banjir Se-Kabupaten Sambas</h1>
                <p class="text-[10px] md:text-[11px] text-[#6B9071] font-medium leading-none">Rekap, pengawasan, dan riwayat validasi laporan warga lintas kecamatan</p>
            </div>
        </div>

        <div class="flex items-center gap-2 pl-2 pr-3 py-1 rounded-xl bg-[#F8FAF9] border border-[#AEC3B0]/60 shrink-0">
            <div class="w-7 h-7 rounded-lg bg-[#0F2A1D] text-[#E3EED4] flex items-center justify-center text-xs font-bold shadow-xs shrink-0">
                <span>{{ strtoupper(substr(auth()->user()->name ?? 'AD', 0, 2)) }}</span>
            </div>
            <div class="text-left hidden sm:block">
                <p class="text-xs font-extrabold text-[#0F2A1D] leading-tight">{{ auth()->user()->name }}</p>
                <span class="text-[8px] uppercase font-bold text-red-700 tracking-wider">ADMINISTRATOR · BPBD KAB. SAMBAS</span>
            </div>
        </div>
    </header>

    <!-- 2. KARTU FILTER & PENCARIAN -->
    <div class="bg-white border border-[#AEC3B0]/40 rounded-3xl p-5 shadow-xs space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-slate-100">
            <div>
                <h2 class="text-sm font-extrabold text-[#0F2A1D]">Daftar Pengawasan Laporan Masuk</h2>
                <p class="text-[11px] text-slate-500">Ditemukan {{ $reports->count() }} laporan sesuai filter</p>
            </div>
            <form method="GET" class="flex flex-wrap items-center gap-2">
                <select name="district_id" onchange="this.form.submit()" class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs bg-white text-slate-800 focus:ring-2 focus:ring-[#1B6B3A] outline-none">
                    <option value="">Semua Kecamatan</option>
                    @foreach($districts as $d)
                        <option value="{{ $d->id }}" @selected(request('district_id') == $d->id)>Kec. {{ $d->name }}</option>
                    @endforeach
                </select>
                <select name="status" onchange="this.form.submit()" class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs bg-white text-slate-800 focus:ring-2 focus:ring-[#1B6B3A] outline-none">
                    <option value="">Semua Status</option>
                    @foreach($statusLabels as $k => $lbl)
                        <option value="{{ $k }}" @selected(request('status') === $k)>{{ $lbl }}</option>
                    @endforeach
                </select>
                @if(request('district_id') || request('status'))
                    <a href="{{ route('bpbd.laporan') }}" class="px-3 py-1.5 rounded-xl border border-slate-300 text-xs font-bold text-slate-600 hover:bg-slate-100 transition-all">
                        Reset Filter
                    </a>
                @endif
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="text-slate-500 border-b border-slate-200">
                        <th class="py-2.5 pr-3 font-bold">Kode Laporan</th>
                        <th class="py-2.5 pr-3 font-bold">Desa &amp; Kecamatan</th>
                        <th class="py-2.5 pr-3 font-bold">Ketinggian Air</th>
                        <th class="py-2.5 pr-3 font-bold">Pelapor</th>
                        <th class="py-2.5 pr-3 font-bold">Waktu Masuk</th>
                        <th class="py-2.5 font-bold">Status Verifikasi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($reports as $r)
                        <tr class="hover:bg-slate-50 transition-colors">
                            <td class="py-3 pr-3 font-mono font-extrabold text-[#0F2A1D]">{{ $r->report_code }}</td>
                            <td class="py-3 pr-3">
                                <p class="font-bold text-[#0F2A1D]">Desa {{ $r->village?->name }}</p>
                                <p class="text-[10px] text-slate-500">Kec. {{ $r->village?->district?->name }}</p>
                            </td>
                            <td class="py-3 pr-3 font-semibold text-slate-800">{{ $r->waterLevelLabel() }}</td>
                            <td class="py-3 pr-3">
                                <p class="font-medium text-slate-700">{{ $r->reporter?->name ?? 'Anonim' }}</p>
                                <p class="text-[10px] text-slate-400 font-mono">{{ $r->latitude }}, {{ $r->longitude }}</p>
                            </td>
                            <td class="py-3 pr-3 text-slate-500">{{ $r->created_at->translatedFormat('d M Y, H:i') }}</td>
                            <td class="py-3">
                                @if($r->status === 'terverifikasi')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-emerald-100 text-emerald-800 border border-emerald-300">
                                        Terverifikasi
                                    </span>
                                @elseif($r->status === 'sedang_ditinjau')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-sky-100 text-sky-800 border border-sky-300">
                                        Sedang Ditinjau
                                    </span>
                                @elseif($r->status === 'ditolak')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-red-100 text-red-800 border border-red-300">
                                        Ditolak
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-amber-100 text-amber-800 border border-amber-300">
                                        Menunggu
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-slate-400 text-xs">
                                Tidak ada data laporan yang sesuai dengan filter pencarian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
