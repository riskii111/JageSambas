@extends('layouts.app')

@section('title', 'Dashboard Kabupaten — Admin BPBD')

@section('content')
<div class="space-y-5 w-full">

    <!-- 1. TOP HEADER BAR: KONSISTEN DENGAN IDENTITAS VISUAL JAGESAMBAS -->
    <header class="bg-white border border-[#AEC3B0]/40 rounded-3xl p-3 md:py-2.5 md:px-4 shadow-sm flex items-center justify-between gap-2">
        <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-xl bg-[#0F2A1D] text-[#E3EED4] flex items-center justify-center font-extrabold shadow-inner shrink-0">
                <svg class="w-4 h-4 text-[#E3EED4]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                </svg>
            </div>
            <div>
                <h1 class="text-sm md:text-base font-extrabold text-[#0F2A1D] tracking-tight leading-tight">Dashboard Komando Kabupaten Sambas</h1>
                <p class="text-[10px] md:text-[11px] text-[#6B9071] font-medium leading-none">Pusdalops BPBD · Ringkasan statistik kecamatan, status siaga, dan pemantauan bencana</p>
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

    @if(session('success'))
        <div class="p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold flex items-center gap-2 shadow-xs">
            <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
            </svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <!-- 2. STATISTIK KPI KABUPATEN (4 KARTU) -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
        <div class="bg-white border-l-4 border-l-[#0F2A1D] border border-[#AEC3B0]/40 rounded-2xl p-4 shadow-xs">
            <p class="text-xs font-bold text-slate-500">Total Laporan Warga</p>
            <p class="text-2xl font-black text-[#0F2A1D] mt-1">{{ $kpis['total_reports'] }}</p>
            <p class="text-[10px] text-slate-400 mt-0.5">Seluruh kecamatan &amp; desa</p>
        </div>
        <div class="bg-white border-l-4 border-l-emerald-600 border border-[#AEC3B0]/40 rounded-2xl p-4 shadow-xs">
            <p class="text-xs font-bold text-slate-500">Laporan Terverifikasi</p>
            <p class="text-2xl font-black text-emerald-600 mt-1">{{ $kpis['verified_reports'] }}</p>
            <p class="text-[10px] text-slate-400 mt-0.5">Tayang di peta publik</p>
        </div>
        <div class="bg-white border-l-4 border-l-amber-500 border border-[#AEC3B0]/40 rounded-2xl p-4 shadow-xs">
            <p class="text-xs font-bold text-slate-500">Desa Siaga / Waspada</p>
            <p class="text-2xl font-black text-amber-600 mt-1">{{ $kpis['alert_villages'] }} Desa</p>
            <p class="text-[10px] text-slate-400 mt-0.5">Perlu perhatian Pusdalops</p>
        </div>
        <div class="bg-white border-l-4 border-l-sky-600 border border-[#AEC3B0]/40 rounded-2xl p-4 shadow-xs">
            <p class="text-xs font-bold text-slate-500">Operator Desa Aktif</p>
            <p class="text-2xl font-black text-sky-600 mt-1">{{ $kpis['active_operators'] }} Operator</p>
            <p class="text-[10px] text-slate-400 mt-0.5">Siaga melakukan verifikasi</p>
        </div>
    </div>

    <!-- 3. KONTROL STATUS SIAGA RESMI DESA -->
    <div class="bg-white border border-[#AEC3B0]/40 rounded-3xl p-5 shadow-xs space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-slate-100">
            <div>
                <h2 class="text-sm font-extrabold text-[#0F2A1D]">Kontrol Status Siaga Resmi Desa</h2>
                <p class="text-[11px] text-slate-500">Kewenangan manual Administrator BPBD (kebijakan resmi mitigasi bencana)</p>
            </div>
            <a href="{{ route('bpbd.rekap.csv') }}" 
               class="px-3.5 py-2 rounded-xl bg-[#0F2A1D] hover:bg-[#375534] text-[#E3EED4] text-xs font-bold transition-all shadow-xs flex items-center gap-1.5">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                </svg>
                <span>Unduh Rekap Laporan (CSV)</span>
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="text-slate-500 border-b border-slate-200">
                        <th class="py-2.5 pr-4 font-bold">Nama Desa</th>
                        <th class="py-2.5 pr-4 font-bold">Kecamatan</th>
                        <th class="py-2.5 pr-4 font-bold">Model ML Spasial</th>
                        <th class="py-2.5 pr-4 font-bold">Status Resmi BPBD</th>
                        <th class="py-2.5 font-bold">Tindakan Penetapan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($villages as $village)
                        <tr class="hover:bg-slate-50 transition-colors">
                            <td class="py-3 pr-4 font-extrabold text-[#0F2A1D]">{{ $village->name }}</td>
                            <td class="py-3 pr-4 text-slate-600 font-medium">Kec. {{ $village->district?->name }}</td>
                            <td class="py-3 pr-4">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $village->susceptibility_level === 'tinggi' ? 'bg-red-100 text-red-800' : ($village->susceptibility_level === 'sedang' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800') }}">
                                    {{ ucfirst($village->susceptibility_level) }}
                                </span>
                            </td>
                            <td class="py-3 pr-4">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider {{ $village->official_alert_status === 'awas' ? 'bg-red-100 text-red-800 border border-red-300' : ($village->official_alert_status === 'siaga' ? 'bg-amber-100 text-amber-800 border border-amber-300' : ($village->official_alert_status === 'waspada' ? 'bg-yellow-100 text-yellow-800' : 'bg-slate-100 text-slate-700')) }}">
                                    {{ $village->official_alert_status }}
                                </span>
                            </td>
                            <td class="py-3">
                                <form method="POST" action="{{ route('bpbd.status-siaga.update', $village) }}" class="flex items-center gap-2">
                                    @csrf
                                    @method('PATCH')
                                    <select name="official_alert_status" class="rounded-xl border border-slate-300 px-2.5 py-1 text-xs bg-white text-slate-800 focus:ring-2 focus:ring-[#1B6B3A] outline-none">
                                        @foreach(\App\Models\Village::alertStatuses() as $k => $lbl)
                                            <option value="{{ $k }}" @selected($village->official_alert_status === $k)>{{ $lbl }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="px-3 py-1 rounded-xl bg-[#0F2A1D] hover:bg-[#375534] text-[#E3EED4] text-xs font-bold transition-all cursor-pointer">
                                        Simpan
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
