@extends('layouts.app')

@section('title', 'Dashboard Kabupaten — Admin BPBD')

@push('head')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
@endpush

@section('content')
<div class="space-y-5 w-full">

    <!-- 1. TOP HEADER BAR: KONSISTEN DENGAN IDENTITAS VISUAL JAGESAMBAS -->
    <header class="bg-white border border-[#E5E9F0] rounded-2xl px-4 py-3 shadow-2xs flex items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
            <div class="w-9 h-9 rounded-xl bg-[#162A45] text-[#FDBA74] flex items-center justify-center font-extrabold shadow-inner shrink-0 border border-[#162A45]">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                </svg>
            </div>
            <div class="min-w-0">
                <h1 class="text-sm md:text-base font-extrabold text-[#162A45] tracking-tight leading-tight truncate">Dashboard Komando Kabupaten Sambas</h1>
                <p class="text-[11px] text-[#5A6B82] font-medium leading-snug mt-0.5 truncate">Pusdalops BPBD · Ringkasan statistik kecamatan, status siaga, dan pemantauan bencana</p>
            </div>
        </div>

        @include('components.profile-badge')
    </header>

    <!-- 2. STATISTIK KPI KABUPATEN (4 KARTU SERAGAM) -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 items-stretch">
        <div class="bg-white border border-[#E5E9F0] rounded-2xl px-4 py-3.5 shadow-2xs flex items-start justify-between gap-2">
            <div class="min-w-0">
                <p class="text-[10px] uppercase font-bold text-[#5A6B82] tracking-wider">Total Laporan Warga</p>
                <p class="text-2xl font-black text-[#162A45] font-mono-num mt-0.5">{{ $kpis['total_reports'] }}</p>
                <p class="text-[10.5px] text-[#5A6B82] mt-0.5">Seluruh kecamatan &amp; desa</p>
                @if(($kpis['pending_reports'] ?? 0) > 0)
                    <a href="{{ route('bpbd.laporan', ['status' => \App\Models\FloodReport::STATUS_MENUNGGU]) }}"
                       class="inline-flex items-center gap-1 mt-1.5 px-2 py-0.5 rounded-full bg-[#FFF3E8] text-[#EA580C] border border-[#FDBA74]/70 text-[10px] font-bold hover:bg-[#FFE6CE] transition-colors">
                        {{ $kpis['pending_reports'] }} Menunggu Verifikasi &rarr;
                    </a>
                @endif
            </div>
            <div class="w-9 h-9 rounded-xl bg-[#F8F9FB] border border-[#E5E9F0] text-[#162A45] flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 7a2 2 0 012-2h4l2 2h8a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V7z"/>
                </svg>
            </div>
        </div>
        <div class="bg-white border border-[#E5E9F0] rounded-2xl px-4 py-3.5 shadow-2xs flex items-start justify-between gap-2">
            <div class="min-w-0">
                <p class="text-[10px] uppercase font-bold text-[#5A6B82] tracking-wider">Laporan Terverifikasi</p>
                <p class="text-2xl font-black text-emerald-700 font-mono-num mt-0.5">{{ $kpis['verified_reports'] }}</p>
                <p class="text-[10.5px] text-[#5A6B82] mt-0.5">Tayang di peta publik</p>
            </div>
            <div class="w-9 h-9 rounded-xl bg-emerald-50 border border-emerald-200/80 text-emerald-700 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
        </div>
        <div class="bg-white border border-[#E5E9F0] rounded-2xl px-4 py-3.5 shadow-2xs flex items-start justify-between gap-2">
            <div class="min-w-0">
                <p class="text-[10px] uppercase font-bold text-[#5A6B82] tracking-wider">Desa Siaga / Waspada</p>
                <p class="text-2xl font-black text-[#EA580C] font-mono-num mt-0.5">{{ $kpis['alert_villages'] }} <span class="text-xs font-bold text-[#5A6B82]">Desa</span></p>
                <p class="text-[10.5px] text-[#5A6B82] mt-0.5">Perlu perhatian Pusdalops</p>
            </div>
            <div class="w-9 h-9 rounded-xl bg-[#FFF3E8] border border-[#FDBA74]/60 text-[#EA580C] flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
            </div>
        </div>
        <div class="bg-white border border-[#E5E9F0] rounded-2xl px-4 py-3.5 shadow-2xs flex items-start justify-between gap-2">
            <div class="min-w-0">
                <p class="text-[10px] uppercase font-bold text-[#5A6B82] tracking-wider">Operator Desa Aktif</p>
                <p class="text-2xl font-black text-[#162A45] font-mono-num mt-0.5">{{ $kpis['active_operators'] }} <span class="text-xs font-bold text-[#5A6B82]">Petugas</span></p>
                <p class="text-[10.5px] text-[#5A6B82] mt-0.5">Siaga melakukan verifikasi</p>
            </div>
            <div class="w-9 h-9 rounded-xl bg-[#162A45] text-[#FDBA74] flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
            </div>
        </div>
    </div>

    @php
        $foRestricted = $fieldOpsSummary['restricted_villages'] ?? collect();
        $foWajibPerahu = (int) ($fieldOpsSummary['wajib_perahu_count'] ?? 0);
        $foTerbatas = (int) ($fieldOpsSummary['terbatas_count'] ?? 0);
        $foLancar = max(0, $villages->count() - $foWajibPerahu - $foTerbatas);
        $foVuln = $fieldOpsSummary['vulnerable_totals'] ?? ['elderly' => 0, 'toddlers' => 0, 'pregnant' => 0, 'disabled' => 0, 'grand_total' => 0, 'villages_reported' => 0, 'alert_vulnerable_total' => 0];
        $foImpact = $fieldOpsSummary['impact_totals'] ?? ['houses' => 0, 'kk' => 0, 'people' => 0, 'villages_reported' => 0];
    @endphp
    <!-- 2.5 RINGKASAN AKSES JALAN, KELOMPOK RENTAN & DAMPAK BANJIR KABUPATEN (AGREGAT NON-PII) -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-3 items-stretch">
        <div class="bg-white border border-[#E5E9F0] rounded-2xl p-4 shadow-2xs flex flex-col justify-between gap-3">
            <div class="space-y-1.5">
                <div class="flex items-start justify-between gap-2">
                    <h2 class="text-[13px] font-extrabold text-[#162A45] leading-snug">Status Akses Jalan Desa Se-Kabupaten</h2>
                </div>
                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#F8F9FB] text-[#5A6B82] border border-[#E5E9F0] whitespace-nowrap">
                    {{ number_format($villages->count(), 0, ',', '.') }} Desa Terpantau
                </span>
            </div>
            <div class="grid grid-cols-3 gap-2 text-center">
                <div class="rounded-xl bg-emerald-50/70 border border-emerald-200/80 py-2 px-1.5">
                    <span class="text-[9px] sm:text-[9.5px] leading-tight font-bold text-emerald-700 block sm:whitespace-nowrap">Darat Lancar</span>
                    <strong class="text-sm font-black text-emerald-800 font-mono-num">{{ number_format($foLancar, 0, ',', '.') }}</strong>
                </div>
                <div class="rounded-xl bg-amber-50/70 border border-amber-200/80 py-2 px-1.5">
                    <span class="text-[9px] sm:text-[9.5px] leading-tight font-bold text-amber-800 block sm:whitespace-nowrap">Terbatas</span>
                    <strong class="text-sm font-black text-amber-900 font-mono-num">{{ number_format($foTerbatas, 0, ',', '.') }}</strong>
                </div>
                <div class="rounded-xl bg-red-50/70 border border-red-200/80 py-2 px-1.5">
                    <span class="text-[9px] sm:text-[9.5px] leading-tight font-bold text-red-700 block sm:whitespace-nowrap">Wajib Perahu</span>
                    <strong class="text-sm font-black text-red-800 font-mono-num">{{ number_format($foWajibPerahu, 0, ',', '.') }}</strong>
                </div>
            </div>
            <div class="pt-2 border-t border-[#F1F5F9]">
                @if($foRestricted->isNotEmpty())
                    <div class="flex flex-wrap gap-1">
                        @foreach($foRestricted->take(6) as $rv)
                            <span class="px-2 py-0.5 rounded-lg text-[10px] font-bold border whitespace-nowrap {{ $rv->road_access_status === 'wajib_perahu' ? 'bg-red-50 text-red-700 border-red-200' : 'bg-amber-50 text-amber-800 border-amber-200' }}">
                                Desa {{ $rv->name }} ({{ $rv->roadAccessLabel() }})
                            </span>
                        @endforeach
                    </div>
                @else
                    <p class="text-[10.5px] text-[#5A6B82]">Seluruh {{ number_format($villages->count(), 0, ',', '.') }} desa saat ini berstatus <strong class="text-emerald-700">Darat Lancar</strong>.</p>
                @endif
            </div>
        </div>

        <div class="bg-white border border-[#E5E9F0] rounded-2xl p-4 shadow-2xs flex flex-col justify-between gap-3">
            <div class="space-y-1.5">
                <div class="flex items-start justify-between gap-2">
                    <h2 class="text-[13px] font-extrabold text-[#162A45] leading-snug">Kelompok Rentan Terdata (Prioritas Evakuasi)</h2>
                </div>
                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-[#FFF3E8] text-[#EA580C] border border-[#FDBA74]/60 whitespace-nowrap">
                    {{ number_format((int) $foVuln['grand_total'], 0, ',', '.') }} Jiwa · {{ $foVuln['villages_reported'] }} Desa
                </span>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-1.5 text-center">
                <div class="rounded-xl bg-[#F8F9FB] border border-[#E5E9F0] py-2 px-1">
                    <span class="text-[9.5px] font-bold text-[#5A6B82] block whitespace-nowrap">Lansia</span>
                    <strong class="text-sm font-black text-[#162A45] font-mono-num">{{ number_format((int) $foVuln['elderly'], 0, ',', '.') }}</strong>
                </div>
                <div class="rounded-xl bg-[#F8F9FB] border border-[#E5E9F0] py-2 px-1">
                    <span class="text-[9.5px] font-bold text-[#5A6B82] block whitespace-nowrap">Balita</span>
                    <strong class="text-sm font-black text-[#162A45] font-mono-num">{{ number_format((int) $foVuln['toddlers'], 0, ',', '.') }}</strong>
                </div>
                <div class="rounded-xl bg-[#F8F9FB] border border-[#E5E9F0] py-2 px-1">
                    <span class="text-[9.5px] font-bold text-[#5A6B82] block whitespace-nowrap">Ibu Hamil</span>
                    <strong class="text-sm font-black text-[#162A45] font-mono-num">{{ number_format((int) $foVuln['pregnant'], 0, ',', '.') }}</strong>
                </div>
                <div class="rounded-xl bg-[#F8F9FB] border border-[#E5E9F0] py-2 px-1">
                    <span class="text-[9.5px] font-bold text-[#5A6B82] block whitespace-nowrap">Disabilitas</span>
                    <strong class="text-sm font-black text-[#162A45] font-mono-num">{{ number_format((int) $foVuln['disabled'], 0, ',', '.') }}</strong>
                </div>
            </div>
            <div class="pt-2 border-t border-[#F1F5F9]">
                @if(($foVuln['alert_vulnerable_total'] ?? 0) > 0)
                    <p class="text-[10.5px] text-red-700 font-bold">{{ number_format((int) $foVuln['alert_vulnerable_total'], 0, ',', '.') }} jiwa rentan berada di desa berstatus Waspada/Siaga/Awas.</p>
                @else
                    <p class="text-[10.5px] text-[#5A6B82]">Agregat non-PII desa prioritas evakuasi lapangan.</p>
                @endif
            </div>
        </div>

        <div class="bg-white border border-[#E5E9F0] rounded-2xl p-4 shadow-2xs flex flex-col justify-between gap-3">
            <div class="space-y-1.5">
                <div class="flex items-start justify-between gap-2">
                    <h2 class="text-[13px] font-extrabold text-[#162A45] leading-snug">Rekap Dampak Banjir Kabupaten</h2>
                </div>
                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-[#F8F9FB] text-[#162A45] border border-[#E5E9F0] whitespace-nowrap">
                    {{ $foImpact['villages_reported'] }} Desa Terdata
                </span>
            </div>
            <div class="grid grid-cols-3 gap-2 text-center">
                <div class="rounded-xl bg-[#F8F9FB] border border-[#E5E9F0] py-2 px-2">
                    <span class="text-[9.5px] font-bold text-[#5A6B82] block whitespace-nowrap">Rumah</span>
                    <strong class="text-sm font-black text-[#162A45] font-mono-num">{{ number_format((int) $foImpact['houses'], 0, ',', '.') }}</strong>
                </div>
                <div class="rounded-xl bg-[#F8F9FB] border border-[#E5E9F0] py-2 px-2">
                    <span class="text-[9.5px] font-bold text-[#5A6B82] block whitespace-nowrap">KK</span>
                    <strong class="text-sm font-black text-[#162A45] font-mono-num">{{ number_format((int) $foImpact['kk'], 0, ',', '.') }}</strong>
                </div>
                <div class="rounded-xl bg-[#FFF3E8] border border-[#FDBA74]/55 py-2 px-2">
                    <span class="text-[9.5px] font-bold text-[#EA580C] block whitespace-nowrap">Jiwa</span>
                    <strong class="text-sm font-black text-[#162A45] font-mono-num">{{ number_format((int) $foImpact['people'], 0, ',', '.') }}</strong>
                </div>
            </div>
            <div class="pt-2 border-t border-[#F1F5F9] flex flex-wrap items-center justify-between gap-2">
                <span class="text-[10.5px] text-[#5A6B82] truncate">Agregat aktif (masuk Sheet 1 Excel)</span>
                <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                    <a href="{{ route('bpbd.laporan') }}" class="text-[10.5px] font-extrabold text-[#162A45] hover:text-[#EA580C] hover:underline whitespace-nowrap">Rekap Tanggal →</a>
                    <a href="#bpbd-kontrol-desa" class="text-[10.5px] font-extrabold text-[#EA580C] hover:underline whitespace-nowrap">Edit per Desa ↓</a>
                </div>
            </div>
        </div>
    </div>

    <!-- 2A. PANEL SINKRONISASI BMKG & PANTAUAN STAMET SINGKAWANG -->
    <div class="bg-[#F8F9FB] border border-[#E5E9F0] rounded-3xl p-4 shadow-xs flex flex-wrap items-center justify-between gap-3 text-xs">
        <div class="space-y-1">
            <div class="flex flex-wrap items-center gap-2">
                <span class="font-extrabold text-[#162A45]">Pantauan Cuaca BMKG (19 Kecamatan)</span>
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border {{ ($bmkgStatus['stale_districts'] ?? 0) > 0 ? 'bg-amber-50 text-amber-800 border-amber-300' : 'bg-emerald-50 text-emerald-800 border-emerald-200' }}">
                    {{ $bmkgStatus['districts_covered'] ?? 0 }}/19 Kec. Tersinkron
                    @if(!empty($bmkgStatus['latest_fetched_wib'])) · Update: {{ $bmkgStatus['latest_fetched_wib'] }} @endif
                </span>
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border {{ ($kalbarNowcast['status'] ?? 'kondusif') === 'peringatan' ? 'bg-red-100 text-red-800 border-red-300' : 'bg-white text-[#162A45] border-[#E5E9F0]' }}">
                    Nowcast Kalbar (Stamet Singkawang): {{ ucfirst($kalbarNowcast['status'] ?? 'kondusif') }}
                </span>
                @if(!empty($coastalTide))
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border {{ ($coastalTide['status_code'] ?? 'normal') === 'tinggi' ? 'bg-red-50 text-red-800 border-red-300' : 'bg-sky-50 text-sky-900 border-sky-200' }}">
                        Ina-Tide BIG {{ $coastalTide['station_code'] }}: {{ number_format((float) $coastalTide['current_height_m'], 2, ',', '.') }} m ({{ $coastalTide['status_label'] }})
                    </span>
                @endif
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border {{ !empty($bwskHydrology['enabled']) ? 'bg-teal-50 text-teal-800 border-teal-300' : 'bg-white text-[#64748B] border-[#E5E9F0]' }}">
                    @if(!empty($bwskHydrology['enabled']))
                        Pos Duga Air BWSK I: {{ $bwskHydrology['stations_count'] ?? 0 }} Pos Aktif
                    @else
                        BWSK I: Menunggu Data Resmi (Slot Siap)
                    @endif
                </span>
            </div>
            <p class="text-[11px] text-[#64748B]">
                Slot prakiraan 3-jaman terdekat waktu sekarang (<a href="https://stamet-singkawang.bmkg.go.id/#prakiraan-cuaca" target="_blank" rel="noopener noreferrer" class="font-bold text-[#1E3A5F] hover:underline">BMKG Stamet Singkawang ↗</a>).
            </p>
        </div>
        <form method="POST" action="{{ route('bpbd.bmkg.sync') }}">
            @csrf
            <button type="submit" class="px-3.5 py-2 rounded-xl bg-[#162A45] hover:bg-[#162A45] text-white text-xs font-bold transition-all shadow-xs cursor-pointer inline-flex items-center gap-1.5">
                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                </svg>
                <span>Sinkronkan BMKG (19 Kec.)</span>
            </button>
        </form>
    </div>

    @if(!empty($lstmForecast))
        @php
            $lfCode = strtolower((string) ($lstmForecast['overall_status_code'] ?? 'normal'));
            $lfBadge = match($lfCode) {
                'awas' => 'bg-red-100 text-red-800 border-red-300',
                'siaga' => 'bg-orange-100 text-orange-800 border-orange-300',
                'waspada' => 'bg-amber-100 text-amber-800 border-amber-300',
                default => 'bg-emerald-50 text-emerald-800 border-emerald-200',
            };
            $lfIsLive = !empty($lstmForecast['is_live']);
            $topDepthVillages = array_slice($bpbdDepthSummary['top_deepest_villages'] ?? [], 0, 5);
        @endphp
        <!-- 2D. PRAKIRAAN BANJIR KIRIMAN 3 HARI (MODEL LSTM + COPERNICUS GLOFAS V4) -->
        <div class="bg-white border border-[#E5E9F0] rounded-3xl p-5 shadow-xs space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-[#F5F7FA]">
                <div class="space-y-0.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-sm font-extrabold text-[#162A45]">Prakiraan Banjir Kiriman 3 Hari (Model LSTM t+1..t+3)</h2>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold border {{ $lfIsLive ? 'bg-sky-50 text-sky-800 border-sky-200' : 'bg-amber-50 text-amber-900 border-amber-200' }}">
                            {{ $lfIsLive ? 'Live Copernicus GloFAS v4' : 'Baseline Arsip 2025' }}
                        </span>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase border {{ $lfBadge }}">
                            {{ strtoupper($lfCode) }} · Indeks {{ number_format((float) ($lstmForecast['overall_risk_pct'] ?? 0), 1, ',', '.') }}%
                        </span>
                    </div>
                    <p class="text-[11px] text-[#5A6B82]">
                        Origin data: <strong>{{ $lstmForecast['origin_date'] ?? '-' }}</strong> · Sinkron: {{ $lstmForecast['fetched_at_wib'] ?? '-' }} · {{ $lstmForecast['headline_advisory'] ?? '' }}
                    </p>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <a href="{{ route('bpbd.model-ai') }}"
                       class="px-3 py-2 rounded-xl border border-[#E5E9F0] bg-[#F8F9FB] hover:bg-[#F5F7FA] text-[#162A45] text-xs font-bold transition-colors">
                        Detail Evaluasi &amp; Hindcast
                    </a>
                    <form method="POST" action="{{ route('bpbd.lstm.sync') }}">
                        @csrf
                        <button type="submit" class="px-3.5 py-2 rounded-xl bg-[#162A45] hover:bg-[#1E3A5F] text-white text-xs font-bold transition-all shadow-xs cursor-pointer">
                            Perbarui LSTM
                        </button>
                    </form>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                @foreach(($lstmForecast['horizons'] ?? []) as $hz)
                    @php
                        $hzCode = strtolower((string) ($hz['status_code'] ?? 'normal'));
                        $hzPill = match($hzCode) {
                            'awas' => 'bg-red-100 text-red-800 border-red-300',
                            'siaga' => 'bg-orange-100 text-orange-800 border-orange-300',
                            'waspada' => 'bg-amber-100 text-amber-800 border-amber-300',
                            default => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                        };
                        $hilir = $hz['stations']['hilir_sambas_besar'] ?? [];
                        $selakau = $hz['stations']['das_selakau'] ?? [];
                    @endphp
                    <div class="rounded-2xl bg-[#F8F9FB] border border-[#E5E9F0] p-3.5 space-y-2 text-xs">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#5A6B82]">{{ $hz['horizon_label'] }} · {{ $hz['target_date_label'] ?? $hz['target_date'] }}</span>
                                <p class="font-extrabold text-[#162A45] text-[13px] mt-0.5">{{ strtoupper($hzCode) }} ({{ number_format((float) ($hz['risk_score_pct'] ?? 0), 1, ',', '.') }}%)</p>
                            </div>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold border uppercase {{ $hzPill }}">
                                {{ number_format((float) ($hz['effective_ratio'] ?? 0) * 100, 0) }}% P90
                            </span>
                        </div>
                        <div class="grid grid-cols-2 gap-2 pt-2 border-t border-[#E5E9F0] text-[11px]">
                            <div>
                                <span class="text-[#5A6B82] block text-[10px]">Hilir Sambas Besar</span>
                                <strong class="text-[#162A45] font-mono">{{ number_format((float) ($hilir['predicted_m3s'] ?? 0), 1, ',', '.') }} m&sup3;/s</strong>
                            </div>
                            <div>
                                <span class="text-[#5A6B82] block text-[10px]">DAS Selakau</span>
                                <strong class="text-[#162A45] font-mono">{{ number_format((float) ($selakau['predicted_m3s'] ?? 0), 1, ',', '.') }} m&sup3;/s</strong>
                            </div>
                        </div>
                        <p class="text-[10.5px] text-[#5A6B82]">
                            Pasut Pemangkat maks <strong class="text-[#162A45]">{{ number_format((float) ($hz['tide_max_m'] ?? 0), 2, ',', '.') }} m</strong>
                            @if(!empty($hz['compound_tide_risk'])) · <span class="text-amber-800 font-bold">Risiko tahanan muara</span> @endif
                        </p>
                    </div>
                @endforeach
            </div>

            @if(!empty($lstmForecast['stations_current']))
                <div class="grid grid-cols-2 sm:grid-cols-5 gap-2 text-[11px]">
                    @foreach($lstmForecast['stations_current'] as $stCur)
                        <div class="rounded-xl bg-white border border-[#E5E9F0] px-2.5 py-2">
                            <span class="text-[10px] text-[#5A6B82] font-semibold block truncate">{{ $stCur['name'] }}</span>
                            <span class="font-extrabold text-[#162A45] font-mono">{{ number_format((float) ($stCur['latest_m3s'] ?? 0), 1, ',', '.') }} m&sup3;/s</span>
                            <span class="text-[10px] text-[#64748B] block">{{ number_format((float) ($stCur['ratio_p90'] ?? 0) * 100, 0) }}% P90 ({{ number_format((float) ($stCur['p90_m3s'] ?? 0), 0, ',', '.') }})</span>
                        </div>
                    @endforeach
                </div>
            @endif

            @if(!empty($topDepthVillages))
                <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-[#F5F7FA] text-[11px] text-[#5A6B82]">
                    <span>
                        <strong class="text-[#162A45]">Referensi Genangan BPBD 2024–2025 ({{ $bpbdDepthSummary['summary']['villages_with_depth_readings'] ?? 51 }} desa berangka cm):</strong>
                        @foreach($topDepthVillages as $tdv)
                            {{ $tdv['name'] }} (<strong class="text-[#162A45]">{{ number_format((float) $tdv['max_depth_cm'], 0) }} cm</strong>)@if(!$loop->last), @endif
                        @endforeach
                    </span>
                    <span class="text-[10.5px]">Proksi GloFAS v4 · Pos Duga Air BWSK I tetap siap plug-and-play</span>
                </div>
            @endif
        </div>
    @endif

    @if(!empty($floodHistory))
        @php
            $histSummary = $floodHistory['summary'] ?? [];
            $trendRows = $floodHistory['yearly_trend'] ?? [];
            $topFloodVillages = array_slice($floodHistory['top_villages'] ?? [], 0, 10);
        @endphp
        <!-- 2B. TREN HISTORIS BANJIR KAB. SAMBAS (REKAP BPBD 2017–2025) -->
        <div class="bg-white border border-[#E5E9F0] rounded-3xl p-5 shadow-xs space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-[#F5F7FA]">
                <div>
                    <h2 class="text-sm font-extrabold text-[#162A45]">Tren Historis Banjir Kab. Sambas (Rekap BPBD 2017–2025)</h2>
                    <p class="text-[11px] text-[#5A6B82]">Data agregat tahunan kejadian banjir &amp; banjir bandang seluruh kecamatan (tidak memuat log TMA harian)</p>
                </div>
                <span class="px-3 py-1 rounded-full text-[11px] font-bold bg-[#FFF3E8] text-[#162A45] border border-[#FDBA74]/45">
                    Rekap BPBD 2017–2025 · {{ $histSummary['districts_affected'] ?? 19 }}/19 Kec. · {{ $histSummary['villages_affected'] ?? 124 }}/193 Desa
                </span>
            </div>

            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
                <div class="p-3 rounded-2xl bg-[#F8F9FB] border border-[#E5E9F0]">
                    <p class="text-[11px] font-bold text-[#5A6B82]">Total Kejadian Banjir</p>
                    <p class="text-lg font-black text-[#162A45] mt-0.5">{{ $histSummary['total_flood_events'] ?? 69 }} Kejadian</p>
                    <p class="text-[10px] text-[#64748B]">{{ $histSummary['total_banjir_events'] ?? 62 }} Banjir + {{ $histSummary['total_banjir_bandang_events'] ?? 7 }} Banjir Bandang</p>
                </div>
                <div class="p-3 rounded-2xl bg-[#F8F9FB] border border-[#E5E9F0]">
                    <p class="text-[11px] font-bold text-[#5A6B82]">Total Rumah Terendam</p>
                    <p class="text-lg font-black text-[#162A45] mt-0.5">{{ number_format((int) ($histSummary['total_houses_flooded'] ?? 62392), 0, ',', '.') }} Unit</p>
                    <p class="text-[10px] text-[#64748B]">Puncak 2023 ({{ number_format((int) ($histSummary['peak_houses_flooded'] ?? 26163), 0, ',', '.') }} unit / 84 desa)</p>
                </div>
                <div class="p-3 rounded-2xl bg-[#F8F9FB] border border-[#E5E9F0]">
                    <p class="text-[11px] font-bold text-[#5A6B82]">Total Mengungsi (2017–2025)</p>
                    <p class="text-lg font-black text-[#F26513] mt-0.5">{{ number_format((int) ($histSummary['total_evacuees'] ?? 965), 0, ',', '.') }} Jiwa</p>
                    <p class="text-[10px] text-[#64748B]">Terbanyak di 2017 (267) &amp; 2025 (234)</p>
                </div>
                <div class="p-3 rounded-2xl bg-[#F8F9FB] border border-[#E5E9F0]">
                    <p class="text-[11px] font-bold text-[#5A6B82]">Terdampak Tahun 2025</p>
                    <p class="text-lg font-black text-red-700 mt-0.5">{{ number_format((int) ($histSummary['latest_2025_people'] ?? 64846), 0, ',', '.') }} Jiwa</p>
                    <p class="text-[10px] text-[#64748B]">{{ number_format((int) ($histSummary['latest_2025_kk'] ?? 18577), 0, ',', '.') }} KK · Hujan, Limpasan, Pasut</p>
                </div>
            </div>

            @if(!empty($bpbd2026Summary['available']))
                @php
                    $ev26Sum = $bpbd2026Summary['events_2026_summary'] ?? [];
                    $potSum = $bpbd2026Summary['potential_summary'] ?? [];
                    $topPotDistricts = array_slice($bpbd2026Summary['top_potential_districts'] ?? [], 0, 3);
                @endphp
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                    <div class="p-3.5 rounded-2xl bg-[#FFF8F3] border border-[#FDBA74]/50 space-y-1">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="text-[11px] font-extrabold text-[#9A3412]">Update Kejadian BPBD Nov 2026 (Per 27 Nov 2026)</p>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-white text-[#9A3412] border border-[#FDBA74]/60">
                                {{ $ev26Sum['villages_count'] ?? 8 }} Desa · {{ $ev26Sum['districts_count'] ?? 4 }} Kec.
                            </span>
                        </div>
                        <p class="text-sm font-black text-[#162A45]">
                            {{ number_format((int) ($ev26Sum['total_kk'] ?? 351), 0, ',', '.') }} KK ·
                            {{ number_format((int) ($ev26Sum['total_houses'] ?? 351), 0, ',', '.') }} Rumah Terendam
                        </p>
                        <p class="text-[10.5px] text-[#5A6B82]">
                            Otomatis dimuat ke Riwayat Dampak Per Tanggal (filter Tahun Ini &amp; Ekspor Excel 2-sheet).
                        </p>
                    </div>
                    <div class="p-3.5 rounded-2xl bg-[#F4F7FB] border border-[#CBD5E1]/75 space-y-1">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="text-[11px] font-extrabold text-[#162A45]">Potensi Terdampak BPBD Mendatang</p>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-white text-[#162A45] border border-[#CBD5E1]">
                                {{ $potSum['villages_count'] ?? 45 }} Desa · {{ $potSum['districts_count'] ?? 11 }} Kec.
                            </span>
                        </div>
                        <p class="text-sm font-black text-[#162A45]">
                            {{ number_format((int) ($potSum['total_kk'] ?? 13811), 0, ',', '.') }} KK ·
                            {{ number_format((int) ($potSum['total_people'] ?? 48939), 0, ',', '.') }} Jiwa ·
                            {{ number_format((int) ($potSum['total_houses'] ?? 10246), 0, ',', '.') }} Rumah
                        </p>
                        <p class="text-[10.5px] text-[#5A6B82]">
                            Fasilitas: <strong>{{ number_format((int) ($potSum['total_schools'] ?? 42), 0, ',', '.') }} Sekolah</strong> &amp; <strong>{{ number_format((int) ($potSum['total_worship_places'] ?? 36), 0, ',', '.') }} Sarana Ibadah</strong>
                            @if(!empty($topPotDistricts))
                                · Tertinggi: {{ implode(', ', array_map(static fn (array $d): string => $d['district_name'] . ' (' . number_format((int) $d['houses'], 0, ',', '.') . ')', $topPotDistricts)) }}
                            @endif
                        </p>
                    </div>
                </div>
            @endif

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-stretch">
                <!-- Kiri (7 kol): Grafik Batang Interaktif 9 Tahun -->
                <div class="lg:col-span-7 bg-[#F8F9FB] border border-[#E5E9F0] rounded-2xl p-4 h-full flex flex-col gap-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-xs font-extrabold text-[#162A45]">Grafik Tahunan Banjir (2017–2025)</p>
                        <div class="inline-flex rounded-xl border border-[#E5E9F0] bg-white p-0.5 text-[11px] font-bold">
                            <button type="button" id="btn-hist-houses" onclick="renderFloodHistoryChart('houses')"
                                    class="px-2.5 py-1 rounded-lg bg-[#162A45] text-white cursor-pointer transition-colors">
                                Rumah Terendam
                            </button>
                            <button type="button" id="btn-hist-events" onclick="renderFloodHistoryChart('events')"
                                    class="px-2.5 py-1 rounded-lg text-[#162A45] hover:bg-[#F5F7FA] cursor-pointer transition-colors">
                                Jumlah Kejadian
                            </button>
                        </div>
                    </div>

                    <div id="bpbd-history-chart" class="relative h-56 w-full pt-2">
                        <canvas id="bpbd-history-canvas"></canvas>
                    </div>
                    <p id="bpbd-history-detail" class="mt-auto text-[11px] text-[#475569] leading-relaxed">
                        Sorot atau klik titik tahun pada grafik untuk melihat detail penyebab &amp; cakupan desa. Tahun 2018 nihil banjir (seluruh 35 kejadian adalah Karhutla), 2023 puncak rumah terendam (26.163 unit), dan 2024–2025 frekuensi melonjak (18 &amp; 14 kejadian).
                    </p>
                </div>

                <!-- Kanan (5 kol): Top 10 Desa Langganan Banjir -->
                <div class="lg:col-span-5 bg-[#F8F9FB] border border-[#E5E9F0] rounded-2xl p-4 h-full flex flex-col gap-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-xs font-extrabold text-[#162A45]">Top 10 Desa Langganan Banjir</p>
                        <span class="text-[10px] font-semibold text-[#5A6B82]">Vs Kelas ML Spasial</span>
                    </div>
                    <div class="space-y-1.5 flex-1 max-h-[285px] overflow-y-auto pr-1">
                        @foreach($topFloodVillages as $idx => $tv)
                            @php
                                $mlCls = strtolower((string) ($tv['susceptibility_level'] ?? 'rendah'));
                                $mlPill = $mlCls === 'tinggi'
                                    ? 'bg-red-100 text-red-800 border-red-200'
                                    : ($mlCls === 'sedang' ? 'bg-amber-100 text-amber-800 border-amber-200' : 'bg-emerald-100 text-emerald-800 border-emerald-200');
                            @endphp
                            <div class="flex items-center justify-between gap-2 bg-white border border-[#E5E9F0] rounded-xl px-2.5 py-1.5 text-[11px]">
                                <div class="min-w-0">
                                    <p class="font-bold text-[#162A45] truncate">
                                        {{ $idx + 1 }}. {{ $tv['name'] }}
                                        <span class="font-normal text-[#64748B]">({{ $tv['district_name'] }})</span>
                                    </p>
                                    @if($mlCls === 'rendah')
                                        <p class="text-[10px] text-amber-700 font-semibold">Titik buta hulu ML Rendah — diperkuat data BPBD</p>
                                    @endif
                                </div>
                                <div class="flex items-center gap-1.5 shrink-0">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-[#FFF3E8] text-[#162A45] border border-[#FDBA74]/40">
                                        {{ $tv['years_count'] }} thn
                                    </span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border uppercase {{ $mlPill }}">
                                        ML {{ $mlCls }}
                                    </span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    @endif

    @if(!empty($climatologyBundle['has_any']))
        @php
            $palohData = $climatologyBundle['paloh'] ?? null;
            $staklimData = $climatologyBundle['staklim'] ?? null;
            $anySim = !empty($climatologyBundle['any_simulated']);
            $hasAnyOfficial = (!empty($palohData) && empty($palohData['is_simulated']))
                || (!empty($staklimData) && empty($staklimData['is_simulated']));
            $panel2cCollapsed = $anySim && ! $hasAnyOfficial;
        @endphp
        <!-- 2C. ANALITIK CURAH HUJAN & KALIBRASI AMBANG (BMKG PALOH & STAKLIM KALBAR) -->
        <div class="bg-white border border-[#E5E9F0] rounded-3xl p-5 shadow-xs space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-extrabold text-[#162A45]">
                        2C. Analitik Curah Hujan &amp; Kalibrasi Ambang ({{ !empty($palohData) && !empty($staklimData) ? 'BMKG Paloh & Staklim Kalbar' : (!empty($palohData) ? 'BMKG Paloh' : 'BMKG Staklim Kalbar') }})
                    </h2>
                    <p class="text-[11px] text-[#5A6B82]">Modul kalibrasi ambang waktu &amp; profil klimatologi 3 zona DAS (bukan fitur spasial model ML 193 desa)</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    @if($hasAnyOfficial && $anySim)
                        <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-emerald-50 text-emerald-800 border border-emerald-300 uppercase tracking-wide">
                            ✓ STAKLIM RESMI BMKG
                        </span>
                        <span class="px-2.5 py-1 rounded-full text-[10px] font-black bg-amber-100 text-amber-900 border border-amber-300 uppercase tracking-wide">
                            ⚠ PALOH: DATA SIMULASI PENGEMBANGAN
                        </span>
                    @elseif($anySim)
                        <span class="px-2.5 py-1 rounded-full text-[10px] font-black bg-amber-100 text-amber-900 border border-amber-300 uppercase tracking-wide">
                            ⚠ DATA SIMULASI PENGEMBANGAN
                        </span>
                    @else
                        <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-emerald-50 text-emerald-800 border border-emerald-300 uppercase tracking-wide">
                            ✓ DATA RESMI BMKG
                        </span>
                    @endif
                    <button type="button" id="btn-toggle-panel-2c" onclick="togglePanel2c()"
                            class="px-3 py-1.5 rounded-xl border border-[#E5E9F0] bg-[#F8F9FB] hover:bg-[#F5F7FA] text-[#162A45] text-xs font-bold cursor-pointer transition-colors">
                        {{ $panel2cCollapsed ? 'Tampilkan Grafik' : 'Sembunyikan' }}
                    </button>
                </div>
            </div>

            @if($hasAnyOfficial && $anySim)
                <p class="text-[11px] text-[#162A45] bg-[#FFF3E8] border border-[#FDBA74]/45 rounded-xl px-3 py-2">
                    <strong>Staklim Kalbar sudah memakai data resmi</strong> ({{ $staklimData['official_letter_no'] ?? 'BMKG' }}), sedangkan <strong>Pos Meteorologi Paloh</strong> masih memakai data simulasi pengembangan sementara menunggu data Stamet Singkawang.
                </p>
            @elseif($anySim)
                <p class="text-[11px] text-[#162A45] bg-[#FFF3E8] border border-[#FDBA74]/45 rounded-xl px-3 py-2">
                    <strong>Data simulasi terstruktur</strong> (bukan pengamatan lapangan) — sistem otomatis beralih ke data resmi saat <code>bmkg_paloh_official.json</code> / <code>bmkg_staklim_official.json</code> tersedia.
                </p>
            @endif

            <div id="panel-2c-body" class="{{ $panel2cCollapsed ? 'hidden' : '' }} pt-4 border-t border-[#E5E9F0]">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-0 lg:divide-x lg:divide-[#E5E9F0] items-stretch">
                @if(!empty($palohData))
                    <!-- Kiri (6 kol): BMKG Stamet Singkawang / Pos Meteorologi Paloh -->
                    @php $pSum = $palohData['extreme_summary'] ?? []; @endphp
                    <div class="lg:col-span-6 lg:pr-6 h-full flex flex-col gap-4">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div class="space-y-0.5">
                                <p class="text-[13px] font-extrabold text-[#162A45] tracking-tight">
                                    {{ $palohData['station']['name'] ?? 'Pos Meteorologi Paloh' }} ({{ $palohData['station']['code'] ?? 'Stamet SKW' }})
                                </p>
                                <p class="text-[11px] text-[#5A6B82]">
                                    {{ $palohData['station']['agency'] ?? 'BMKG Stamet Kelas III Singkawang' }}@if(!empty($palohData['station']['dms'])) · {{ $palohData['station']['dms'] }}@endif · {{ $palohData['period'] ?? '2016-2025' }}@if(!empty($palohData['official_letter_no'])) · Surat {{ $palohData['official_letter_no'] }}@endif
                                </p>
                            </div>
                            <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold tracking-wide {{ !empty($palohData['is_simulated']) ? 'bg-amber-50 text-amber-900 border border-amber-300' : 'bg-emerald-50 text-emerald-800 border border-emerald-200' }}">
                                {{ !empty($palohData['is_simulated']) ? 'SIMULASI' : 'RESMI' }}
                            </span>
                        </div>

                        <!-- Editorial Metric Strip (tanpa nested boxes) -->
                        <div class="grid grid-cols-3 divide-x divide-[#E5E9F0] border-y border-[#E5E9F0] py-2.5">
                            <div class="pr-3">
                                <p class="text-[10.5px] font-semibold text-[#5A6B82]">Rx1day Maks</p>
                                <p class="text-base font-black text-[#162A45] font-mono-num tracking-tight mt-0.5">{{ number_format((float) ($pSum['rx1day_max_mm'] ?? 0), 1, ',', '.') }} mm</p>
                                <p class="text-[10px] text-[#5A6B82]">{{ $pSum['rx1day_max_date_label'] ?? ('Tahun ' . ($pSum['rx1day_max_year'] ?? '-')) }}</p>
                            </div>
                            <div class="px-3">
                                <p class="text-[10.5px] font-semibold text-[#5A6B82]">Rx3day Maks</p>
                                <p class="text-base font-black text-[#162A45] font-mono-num tracking-tight mt-0.5">{{ number_format((float) ($pSum['rx3day_max_mm'] ?? 0), 1, ',', '.') }} mm</p>
                                <p class="text-[10px] text-[#5A6B82]">{{ $pSum['rx3day_max_date_label'] ?? 'Akumulasi 3 hari' }}</p>
                            </div>
                            <div class="pl-3">
                                <p class="text-[10.5px] font-semibold text-[#5A6B82]">Ambang 3-Jam</p>
                                <p class="text-base font-black text-[#EA580C] font-mono-num tracking-tight mt-0.5">&ge;{{ number_format((float) ($pSum['recommended_3h_heavy_mm'] ?? 15), 1, ',', '.') }} mm</p>
                                <p class="text-[10px] text-[#5A6B82]">
                                    @if(isset($pSum['wet_3h_p75_mm'], $pSum['wet_3h_p90_mm']))
                                        P75 {{ number_format((float) $pSum['wet_3h_p75_mm'], 1, ',', '.') }} · P90 {{ number_format((float) $pSum['wet_3h_p90_mm'], 1, ',', '.') }} mm
                                    @else
                                        Kalibrasi Village.php
                                    @endif
                                </p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <p class="text-xs font-extrabold text-[#162A45]">Tahun mana yang menembus ambang Awas (&gt;150 mm)?</p>
                                <p class="text-[10.5px] text-[#5A6B82]">Profil ekstrem tahunan PosMet Paloh 2016-2025 (klik batang untuk rincian)</p>
                            </div>
                            <div class="inline-flex rounded-lg border border-[#DCE3EC] bg-[#F8F9FB] p-0.5 text-[10.5px] font-bold">
                                <button type="button" id="btn-paloh-rx1" onclick="renderPalohChart('rx1day')"
                                        class="px-2.5 py-1 rounded-md bg-[#162A45] text-white cursor-pointer transition-colors">
                                    Rx1day (mm)
                                </button>
                                <button type="button" id="btn-paloh-d50" onclick="renderPalohChart('days50')"
                                        class="px-2.5 py-1 rounded-md text-[#162A45] hover:bg-white cursor-pointer transition-colors">
                                    Hari &ge;50 mm
                                </button>
                            </div>
                        </div>

                        <div id="bmkg-paloh-chart" class="relative h-52 w-full">
                            <canvas id="bmkg-paloh-canvas" aria-label="Grafik curah hujan ekstrem Pos Meteorologi Paloh 2016 sampai 2025"></canvas>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2 text-[10.5px] text-[#475569]">
                            <div class="flex items-center gap-3 font-semibold">
                                <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-[3px] bg-[#F26513]"></span> <span id="bmkg-paloh-legend-accent">Tembus Awas (&ge;150 mm)</span></span>
                                <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-[3px] bg-[#162A45]"></span> Tahun Lainnya</span>
                            </div>
                            <span id="bmkg-paloh-threshold-note" class="text-[10px] font-mono text-[#5A6B82]">Garis putus: ambang 150 mm</span>
                        </div>

                        <p id="bmkg-paloh-detail" class="mt-auto text-[11px] text-[#475569] leading-relaxed">
                            {{ $palohData['role_note'] ?? '' }}
                        </p>

                        @if(!empty($palohData['threshold_calibration']))
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2.5 border-t border-[#E5E9F0]">
                                @foreach($palohData['threshold_calibration'] as $tc)
                                    @php $tcHits = $tc['official_hits_10y'] ?? ($tc['simulated_hits_10y'] ?? 0); @endphp
                                    <div class="text-[10.5px] leading-snug">
                                        <p class="font-extrabold text-[#162A45]">{{ $tc['short_label'] ?? ($tc['daily_threshold_mm'] ?? '-') }} · <span class="font-mono-num">{{ $tcHits }} hr</span></p>
                                        <p class="text-[#5A6B82] mt-0.5">{{ $tc['calibrated_3h_trigger_mm'] ?? '' }}</p>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endif

                <!-- Kanan ({{ empty($palohData) ? '12' : '6' }} kol): BMKG Stasiun Klimatologi Kalbar (Data Resmi 3 Titik) -->
                @if(!empty($staklimData))
                    <div class="{{ empty($palohData) ? 'lg:col-span-12' : 'lg:col-span-6 lg:pl-6' }} h-full flex flex-col gap-4">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div class="space-y-0.5">
                                <p class="text-[13px] font-extrabold text-[#162A45] tracking-tight">
                                    {{ $staklimData['agency'] ?? 'BMKG Stasiun Klimatologi Kalbar' }}
                                </p>
                                <p class="text-[11px] text-[#5A6B82]">
                                    {{ $staklimData['data_type'] ?? 'Data Blending Bulanan & Sifat Hujan' }} · {{ $staklimData['period'] ?? '2021-2025' }}
                                    @if(!empty($staklimData['official_letter_no']))
                                        · Surat {{ $staklimData['official_letter_no'] }}
                                    @endif
                                </p>
                            </div>
                            <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold tracking-wide {{ !empty($staklimData['is_simulated']) ? 'bg-amber-50 text-amber-900 border border-amber-300' : 'bg-emerald-50 text-emerald-800 border border-emerald-200' }}">
                                {{ !empty($staklimData['is_simulated']) ? 'SIMULASI BLENDING' : 'RESMI BLENDING' }}
                            </span>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2 pb-2.5 border-b border-[#E5E9F0] text-[10.5px] font-bold">
                            <div class="flex flex-wrap items-center gap-1.5">
                                @foreach(($staklimData['stations'] ?? []) as $st)
                                    <button type="button"
                                            data-staklim-station="{{ $st['key'] }}"
                                            onclick="renderStaklimChart('{{ $st['key'] }}')"
                                            class="staklim-tab-btn px-2.5 py-1 rounded-lg border border-[#DCE3EC] cursor-pointer transition-colors {{ $loop->first ? 'bg-[#162A45] text-white border-[#162A45]' : 'bg-white text-[#162A45] hover:bg-[#F5F7FA]' }}">
                                        {{ str_replace('Pos Hujan ', '', $st['name']) }} ({{ $st['zone_label'] }})
                                    </button>
                                @endforeach
                            </div>
                            @if(!empty($staklimData['yearly_monthly']))
                                <select id="staklim-year-select"
                                        aria-label="Pilih periode tahun Staklim Kalbar"
                                        onchange="renderStaklimChart(activeStaklimStation, this.value)"
                                        class="h-7 rounded-lg border border-[#DCE3EC] bg-white px-2.5 text-[10.5px] font-bold text-[#162A45] focus:border-[#F26513] focus:ring-2 focus:ring-[#F26513]/15 outline-none cursor-pointer">
                                    <option value="avg">Rata-rata 2021-2025</option>
                                    @foreach(['2025', '2024', '2023', '2022', '2021'] as $yrOpt)
                                        <option value="{{ $yrOpt }}">Tahun {{ $yrOpt }}</option>
                                    @endforeach
                                </select>
                            @endif
                        </div>

                        <div>
                            <p class="text-xs font-extrabold text-[#162A45]">Bulan mana yang paling sering memicu anomali Atas Normal (AN)?</p>
                            <p class="text-[10.5px] text-[#5A6B82]">Pola curah hujan bulanan 3 zona DAS (garis putus menandai batas hujan sangat tinggi 300 mm)</p>
                        </div>

                        <div id="bmkg-staklim-chart" class="relative flex-1 min-h-[13rem] w-full">
                            <canvas id="bmkg-staklim-canvas" aria-label="Grafik curah hujan bulanan Stasiun Klimatologi Kalbar"></canvas>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2 text-[10.5px] text-[#475569]">
                            <div class="flex items-center gap-3 font-semibold">
                                <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-[3px] bg-[#DC2626]"></span> AN (Atas Normal)</span>
                                <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-[3px] bg-[#162A45]"></span> N (Normal)</span>
                                <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-[3px] bg-[#94A3B8]"></span> BN (Bawah Normal)</span>
                            </div>
                            <span id="bmkg-staklim-station-code" class="font-mono text-[10px] text-[#5A6B82]"></span>
                        </div>

                        <p id="bmkg-staklim-detail" class="mt-auto text-[11px] text-[#475569] leading-relaxed">
                            {{ $staklimData['role_note'] ?? '' }}
                        </p>

                        @if(!empty($staklimData['flood_month_overlay']))
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2.5 border-t border-[#E5E9F0]">
                                @foreach($staklimData['flood_month_overlay'] as $ov)
                                    <div class="text-[10.5px] leading-snug">
                                        <p class="font-extrabold text-[#162A45]">{{ $ov['period_label'] ?? '-' }} · <span class="text-[#DC2626]">{{ $ov['official_sifat'] ?? ($ov['simulated_sifat'] ?? 'AN') }}</span></p>
                                        <p class="text-[#5A6B82] mt-0.5">{{ $ov['trigger_zone'] ?? '' }}</p>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endif
            </div>
            </div>
        </div>
    @endif

    <!-- 3. KONTROL STATUS SIAGA RESMI DESA -->
    <div id="bpbd-kontrol-desa" class="bg-white border border-[#E5E9F0] rounded-3xl p-5 shadow-xs space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-[#F5F7FA]">
            <div>
                <h2 class="text-sm font-extrabold text-[#162A45]">Kontrol Status Siaga Resmi Desa</h2>
                <p class="text-[11px] text-[#5A6B82]">Kewenangan manual Administrator BPBD (kebijakan resmi mitigasi bencana)</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <select id="bpbd-status-filter" onchange="applyBpbdVillageFilters(true)"
                        class="rounded-xl border border-[#E5E9F0] px-2.5 py-1.5 text-xs bg-white text-[#162A45] font-semibold focus:ring-2 focus:ring-[#1E3A5F] outline-none">
                    <option value="">Semua Status Siaga</option>
                    <option value="attention">Perlu Perhatian (Waspada/Siaga/Awas)</option>
                    <option value="awas">Awas</option>
                    <option value="siaga">Siaga</option>
                    <option value="waspada">Waspada</option>
                    <option value="normal">Normal</option>
                </select>
                <select id="bpbd-district-filter" onchange="applyBpbdVillageFilters(true)"
                        class="rounded-xl border border-[#E5E9F0] px-2.5 py-1.5 text-xs bg-white text-[#162A45] font-semibold focus:ring-2 focus:ring-[#1E3A5F] outline-none">
                    <option value="">Semua Kecamatan</option>
                    @foreach($districts as $dist)
                        <option value="{{ $dist->id }}">Kec. {{ $dist->name }}</option>
                    @endforeach
                </select>
                @include('components.village-search', [
                    'id' => 'bpbd-dashboard-village-search',
                    'name' => null,
                    'villages' => $villages,
                    'compact' => true,
                    'allowEmpty' => true,
                    'theme' => 'bpbd',
                    'wrapperClass' => 'w-52 sm:w-60',
                    'onSelect' => 'filterBpbdDashboardVillages',
                    'placeholder' => 'Cari desa di Kab. Sambas...',
                ])
                <a href="{{ route('bpbd.rekap.csv') }}" 
                   class="px-3.5 py-2 rounded-xl bg-[#162A45] hover:bg-[#1E3A5F] text-white text-xs font-bold transition-all shadow-xs flex items-center gap-1.5 cursor-pointer">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                    </svg>
                    <span>Unduh CSV</span>
                </a>
                <a href="{{ route('bpbd.rekap.excel') }}"
                   class="px-3.5 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-extrabold transition-all shadow-xs flex items-center gap-1.5 cursor-pointer">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    <span>Unduh Excel (.xlsx)</span>
                </a>
            </div>
        </div>

        <p class="lg:hidden text-[11px] text-[#5A6B82] mb-1.5 flex items-center gap-1">Geser tabel ke samping untuk melihat semua kolom &rarr;</p>

        <div class="overflow-x-auto native-table-scroll">
            <table class="w-full text-center text-[11px] xl:text-xs border-collapse">
                <thead>
                    <tr class="bg-[#F8F9FB] border-y border-[#E5E9F0] text-[11px] font-bold text-[#5A6B82] text-center">
                        <th class="native-sticky-col bg-[#F8F9FB] pl-4 pr-2 xl:pr-3 py-2.5 font-bold whitespace-nowrap text-left">Nama Desa</th>
                        <th class="px-2 xl:px-3 py-2.5 font-bold whitespace-nowrap text-center">Kecamatan</th>
                        <th class="px-2 xl:px-3 py-2.5 font-bold whitespace-nowrap text-center">Model ML Spasial</th>
                        <th class="px-2 xl:px-3 py-2.5 font-bold whitespace-nowrap text-center" title="Arsip BPBD 2017–2025 + Kejadian Terverifikasi JageSambas">Riwayat Banjir (2017–Sekarang)</th>
                        <th class="px-2 xl:px-3 py-2.5 font-bold whitespace-nowrap text-center">Status Resmi BPBD</th>
                        <th class="px-2 xl:px-3 py-2.5 font-bold whitespace-nowrap text-center">Tindakan Penetapan</th>
                        <th class="px-2 xl:px-3 py-2.5 font-bold whitespace-nowrap text-center">Akses Jalan</th>
                    </tr>
                </thead>
                <tbody id="bpbd-village-tbody" class="text-center divide-y divide-[#F5F7FA]">
                    @foreach($villages as $village)
                        @php
                            $vHist = $villageHistories[$village->id] ?? $village->combinedFloodHistory();
                            $vHistCount = (int) ($vHist['count'] ?? 0);
                            $vHistYears = is_array($vHist['years'] ?? null) ? $vHist['years'] : [];
                            $vHistLatest = $vHist['latest_year'] ?? null;
                            $vHistCat = (string) ($vHist['category_label'] ?? 'Belum tercatat');
                            $vHistSource = (string) ($vHist['source_label'] ?? 'Arsip BPBD 2017–2025');
                            $vActiveImpact = $activeImpactsByVillage[$village->id] ?? null;
                            $vImpactDate = $vActiveImpact?->impact_date?->format('Y-m-d') ?? now('Asia/Jakarta')->toDateString();
                            $vEvacuees = (int) ($vActiveImpact?->evacuees_count ?? 0);
                            $vImpactNotes = (string) ($vActiveImpact?->notes ?? '');
                        @endphp
                        <tr class="bpbd-village-row align-middle hover:bg-[#F8F9FB] transition-colors"
                            data-village-id="{{ $village->id }}"
                            data-district-id="{{ $village->district_id }}"
                            data-alert-status="{{ $village->official_alert_status }}"
                            data-village-search="{{ strtolower('desa ' . $village->name . ' kec ' . ($village->district?->name ?? '')) }}">
                            <td class="native-sticky-col bg-white pl-4 pr-2 xl:pr-3 py-2.5 font-extrabold text-[#162A45] text-left">
                                <span>{{ $village->name }}</span>
                                <div class="flex flex-wrap items-center gap-1 mt-1">
                                    @if(($village->road_access_status ?? 'lancar') === 'wajib_perahu')
                                        <span class="px-1.5 py-0.5 rounded bg-red-50 border border-red-200 text-red-700 text-[9px] font-extrabold">Wajib Perahu</span>
                                    @elseif(($village->road_access_status ?? 'lancar') === 'terbatas')
                                        <span class="px-1.5 py-0.5 rounded bg-amber-50 border border-amber-200 text-amber-800 text-[9px] font-extrabold">Akses Terbatas</span>
                                    @endif
                                    @if($village->totalVulnerableCount() > 0)
                                        <span class="px-1.5 py-0.5 rounded bg-slate-100 border border-slate-200 text-slate-600 text-[9px] font-bold">{{ $village->totalVulnerableCount() }} rentan</span>
                                    @endif
                                    <button type="button"
                                            onclick='openBpbdImpactModal(@json(route("bpbd.dampak-banjir.update", $village)), @json($village->name), @json($village->district?->name ?? "Sambas"), {{ (int) ($village->affected_houses_count ?? 0) }}, {{ (int) ($village->affected_kk_count ?? 0) }}, {{ (int) ($village->affected_people_count ?? 0) }}, @json($vImpactDate), {{ $vEvacuees }}, "aktif", @json($vImpactNotes))'
                                            class="px-1.5 py-0.5 rounded border text-[9px] font-extrabold transition-colors cursor-pointer {{ $village->hasReportedFloodImpact() ? 'bg-[#FFF3E8] border-[#FDBA74]/80 text-[#EA580C] hover:bg-[#F26513] hover:text-white' : 'bg-white border-slate-200 text-[#5A6B82] hover:border-[#F26513] hover:text-[#EA580C]' }}"
                                            title="Catat atau ubah rekap Rumah, KK &amp; Jiwa Terdampak Desa {{ $village->name }}">
                                        @if($village->hasReportedFloodImpact())
                                            {{ (int) $village->affected_houses_count }} Rmh · {{ (int) $village->affected_kk_count }} KK · {{ (int) $village->affected_people_count }} Jiwa ✎
                                        @else
                                            + Catat Dampak
                                        @endif
                                    </button>
                                </div>
                            </td>
                            <td class="px-2 xl:px-3 py-2.5 whitespace-nowrap text-slate-600 font-medium">Kec. {{ $village->district?->name }}</td>
                            <td class="px-2 xl:px-3 py-2.5 whitespace-nowrap">
                                <span class="font-bold {{ $village->susceptibility_level === 'tinggi' ? 'text-red-700' : ($village->susceptibility_level === 'sedang' ? 'text-amber-600' : 'text-emerald-700') }}">
                                    {{ ucfirst($village->susceptibility_level) }}
                                </span>
                            </td>
                            <td class="px-2 xl:px-3 py-2.5 whitespace-nowrap">
                                @if($vHistCount > 0)
                                    <div class="flex flex-col items-center leading-tight">
                                        <span title="{{ $vHistSource }}: {{ implode(', ', $vHistYears) }}"
                                              class="font-bold text-slate-800">
                                            {{ $vHistCat }} ({{ $vHistCount }} thn)
                                        </span>
                                        @if($vHistLatest)
                                            <span class="text-[10px] xl:text-[11px] text-slate-500 font-medium mt-0.5">
                                                Terakhir {{ $vHistLatest }}@if(!empty($vHist['has_live_reports'])) · <span class="text-emerald-700 font-bold">+Live</span>@endif
                                            </span>
                                        @endif
                                    </div>
                                @else
                                    <span title="Belum tercatat pada Arsip BPBD 2017–2025 maupun laporan terverifikasi JageSambas"
                                          class="font-bold text-slate-500">
                                        Belum tercatat
                                    </span>
                                @endif
                            </td>
                            <td class="px-2 xl:px-3 py-2.5 whitespace-nowrap">
                                <span class="font-bold uppercase tracking-wide {{ $village->official_alert_status === 'normal' ? 'text-slate-700' : 'text-slate-900' }}">
                                    {{ $village->official_alert_status }}
                                </span>
                            </td>
                            <td class="px-2 xl:px-3 py-2.5 whitespace-nowrap">
                                <form method="POST" action="{{ route('bpbd.status-siaga.update', $village) }}"
                                      data-village-name="{{ $village->name }}"
                                      data-current-status="{{ $village->official_alert_status }}"
                                      onsubmit="return handleBpbdAlertSubmit(event, this)"
                                      class="flex items-center justify-center gap-1.5">
                                    @csrf
                                    @method('PATCH')
                                    <select name="official_alert_status" class="max-w-[140px] xl:max-w-none rounded-xl border border-[#E5E9F0] px-2 py-1 text-[11px] xl:text-xs bg-white text-[#162A45] focus:ring-2 focus:ring-[#1E3A5F] outline-none">
                                        @foreach(\App\Models\Village::alertStatuses() as $k => $lbl)
                                            <option value="{{ $k }}" @selected($village->official_alert_status === $k)>{{ $lbl }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="px-2.5 py-1 rounded-xl bg-[#162A45] hover:bg-[#162A45] text-white text-[11px] xl:text-xs font-bold transition-all cursor-pointer shrink-0">
                                        Simpan
                                    </button>
                                </form>
                            </td>
                            <td class="px-2 xl:px-3 py-2.5 whitespace-nowrap">
                                <form method="POST" action="{{ route('bpbd.akses-jalan.update', $village) }}"
                                      class="flex items-center justify-center gap-1.5">
                                    @csrf
                                    @method('PATCH')
                                    <select name="road_access_status" class="max-w-[130px] xl:max-w-none rounded-xl border border-[#E5E9F0] px-2 py-1 text-[11px] xl:text-xs bg-white text-[#162A45] focus:ring-2 focus:ring-[#1E3A5F] outline-none">
                                        @foreach(\App\Models\Village::roadAccessStatuses() as $rKey => $rLbl)
                                            <option value="{{ $rKey }}" @selected(($village->road_access_status ?: 'lancar') === $rKey)>{{ $rLbl }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="px-2.5 py-1 rounded-xl bg-[#162A45] hover:bg-[#F26513] text-white text-[11px] xl:text-xs font-bold transition-all cursor-pointer shrink-0">
                                        Ubah
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-[#F5F7FA] text-xs">
            <span id="bpbd-village-pagination-info" class="text-[#5A6B82] font-medium"></span>
            <div class="flex items-center gap-1.5">
                <button type="button" id="bpbd-village-prev" onclick="changeBpbdVillagePage(-1)"
                        class="px-3 py-1 rounded-xl border border-[#E5E9F0] bg-white hover:bg-[#F5F7FA] text-[#162A45] font-bold disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer">
                    Sebelumnya
                </button>
                <button type="button" id="bpbd-village-next" onclick="changeBpbdVillagePage(1)"
                        class="px-3 py-1 rounded-xl border border-[#E5E9F0] bg-white hover:bg-[#F5F7FA] text-[#162A45] font-bold disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer">
                    Berikutnya
                </button>
            </div>
        </div>
    </div>

</div>

@push('modals')
<!-- MODAL KONFIRMASI ESKALASI SIAGA / AWAS -->
<div id="bpbd-alert-confirm-modal" onclick="if (event.target === this) closeBpbdAlertConfirmModal()"
     style="z-index: 80;"
     class="native-sheet-backdrop hidden fixed inset-0 z-[80] bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="native-sheet-card bg-white border border-[#E5E9F0] rounded-3xl shadow-2xl w-full max-w-md p-5 md:p-6 space-y-4">
        <div class="sm:hidden w-10 h-1 rounded-full bg-slate-300 mx-auto -mt-1.5 mb-1"></div>
        <div class="flex items-start justify-between gap-3 pb-3 border-b border-[#F5F7FA]">
            <div class="flex items-center gap-2.5">
                <span class="w-9 h-9 rounded-2xl bg-red-100 text-red-700 border border-red-200 flex items-center justify-center font-black shrink-0">!</span>
                <div>
                    <h3 class="text-sm font-extrabold text-[#162A45]">Konfirmasi Eskalasi Status Resmi</h3>
                    <p id="alert-confirm-village" class="text-xs font-bold text-[#162A45]"></p>
                </div>
            </div>
            <button type="button" onclick="closeBpbdAlertConfirmModal()" aria-label="Tutup konfirmasi"
                    class="w-8 h-8 rounded-xl bg-[#F5F7FA] hover:bg-[#E5E9F0] text-[#162A45] font-bold flex items-center justify-center cursor-pointer shrink-0">
                ✕
            </button>
        </div>

        <div class="space-y-2.5 text-xs">
            <div class="flex items-center justify-between bg-[#F8F9FB] border border-[#E5E9F0] rounded-2xl px-3.5 py-2.5">
                <span class="font-semibold text-[#5A6B82]">Perubahan Status:</span>
                <span id="alert-confirm-transition" class="font-black uppercase text-red-700"></span>
            </div>
            <p class="text-[#162A45] leading-relaxed bg-[#FFF3E8] border border-[#FDBA74]/45 rounded-2xl p-3">
                Menetapkan status <strong class="text-red-700">SIAGA / AWAS</strong> akan langsung mengirimkan notifikasi massal ke seluruh <strong>Operator Desa</strong> dan <strong>Warga aktif</strong> terdaftar di desa ini.
            </p>
        </div>

        <div class="flex items-center justify-end gap-2 pt-2">
            <button type="button" onclick="closeBpbdAlertConfirmModal()"
                    class="px-4 py-2 rounded-xl border border-[#E5E9F0] bg-white hover:bg-[#F5F7FA] text-[#162A45] text-xs font-bold cursor-pointer">
                Batal
            </button>
            <button type="button" onclick="confirmBpbdAlertEscalation()"
                    class="px-4 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-extrabold shadow-xs cursor-pointer">
                Ya, Eskalasi &amp; Kirim Notifikasi
            </button>
        </div>
    </div>
</div>

<!-- MODAL INPUT / OVERRIDE REKAP DAMPAK BANJIR DESA (RUMAH, KK, JIWA) -->
<div id="bpbd-impact-modal" onclick="if (event.target === this) closeBpbdImpactModal()"
     style="z-index: 80;"
     class="native-sheet-backdrop hidden fixed inset-0 z-[80] bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
    <form id="bpbd-impact-form" method="POST" action=""
          class="native-sheet-card bg-white border border-[#E5E9F0] rounded-3xl shadow-2xl w-full max-w-md p-5 md:p-6 space-y-4">
        <div class="sm:hidden w-10 h-1 rounded-full bg-slate-300 mx-auto -mt-1.5 mb-1"></div>
        @csrf
        @method('PATCH')
        <div class="flex items-start justify-between gap-3 pb-3 border-b border-[#F5F7FA]">
            <div>
                <h3 class="text-sm font-extrabold text-[#162A45]">Rekap Dampak Banjir Wilayah (Non-PII)</h3>
                <p id="bpbd-impact-village-label" class="text-xs font-bold text-[#EA580C]"></p>
            </div>
            <button type="button" onclick="closeBpbdImpactModal()" aria-label="Tutup modal dampak"
                    class="w-8 h-8 rounded-xl bg-[#F5F7FA] hover:bg-[#E5E9F0] text-[#162A45] font-bold flex items-center justify-center cursor-pointer shrink-0">
                ✕
            </button>
        </div>

        <p class="text-[11px] text-[#5A6B82] leading-relaxed">
            Catat atau koreksi angka agregat desa per tanggal kejadian (masuk ke kartu aktif, riwayat per periode, dan <strong>Ekspor Excel .xlsx</strong>).
        </p>

        <div class="grid grid-cols-2 gap-2.5">
            <div>
                <label for="bpbd-impact-date" class="block text-[11px] font-bold text-[#162A45] mb-1">Tanggal Kejadian</label>
                <input type="date" id="bpbd-impact-date" name="impact_date" value="{{ now('Asia/Jakarta')->toDateString() }}"
                       class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-[#F8F9FB] focus:bg-white px-2.5 text-xs font-semibold text-[#162A45] focus:border-[#F26513] outline-none">
            </div>
            <div>
                <label for="bpbd-impact-status" class="block text-[11px] font-bold text-[#162A45] mb-1">Status Kejadian</label>
                <select id="bpbd-impact-status" name="status"
                        class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-[#F8F9FB] focus:bg-white px-2.5 text-xs font-bold text-[#162A45] focus:border-[#F26513] outline-none">
                    @foreach(\App\Models\VillageFloodImpact::statusLabels() as $stKey => $stLbl)
                        <option value="{{ $stKey }}">{{ $stLbl }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
            <div>
                <label for="bpbd-impact-houses" class="block text-[11px] font-bold text-[#162A45] mb-1">Rumah</label>
                <input type="number" id="bpbd-impact-houses" name="affected_houses_count" min="0" max="500000" step="1" inputmode="numeric" onfocus="this.select()" required
                       class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-[#F8F9FB] focus:bg-white px-2.5 text-xs font-bold font-mono-num text-[#162A45] focus:border-[#F26513] outline-none">
            </div>
            <div>
                <label for="bpbd-impact-kk" class="block text-[11px] font-bold text-[#162A45] mb-1">KK</label>
                <input type="number" id="bpbd-impact-kk" name="affected_kk_count" min="0" max="500000" step="1" inputmode="numeric" onfocus="this.select()" required
                       class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-[#F8F9FB] focus:bg-white px-2.5 text-xs font-bold font-mono-num text-[#162A45] focus:border-[#F26513] outline-none">
            </div>
            <div>
                <label for="bpbd-impact-people" class="block text-[11px] font-bold text-[#162A45] mb-1">Jiwa</label>
                <input type="number" id="bpbd-impact-people" name="affected_people_count" min="0" max="500000" step="1" inputmode="numeric" onfocus="this.select()" required
                       class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-[#F8F9FB] focus:bg-white px-2.5 text-xs font-bold font-mono-num text-[#162A45] focus:border-[#F26513] outline-none">
            </div>
            <div>
                <label for="bpbd-impact-evacuees" class="block text-[11px] font-bold text-[#162A45] mb-1">Pengungsi</label>
                <input type="number" id="bpbd-impact-evacuees" name="evacuees_count" min="0" max="500000" step="1" inputmode="numeric" onfocus="this.select()" value="0"
                       class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-[#F8F9FB] focus:bg-white px-2.5 text-xs font-bold font-mono-num text-[#162A45] focus:border-[#F26513] outline-none">
            </div>
        </div>

        <div>
            <label for="bpbd-impact-notes" class="block text-[11px] font-bold text-[#162A45] mb-1">Catatan Kejadian <span class="font-normal text-[#5A6B82]">(Opsional)</span></label>
            <input type="text" id="bpbd-impact-notes" name="notes" maxlength="400"
                   placeholder="Contoh: Dusun Hilir terendam 40 cm, sebagian warga mengungsi ke balai desa"
                   class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-[#F8F9FB] focus:bg-white px-3 text-xs text-[#162A45] focus:border-[#F26513] outline-none">
        </div>

        <div class="flex items-center justify-end gap-2 pt-2">
            <button type="button" onclick="closeBpbdImpactModal()"
                    class="px-4 py-2 rounded-xl border border-[#E5E9F0] bg-white hover:bg-[#F5F7FA] text-[#162A45] text-xs font-bold cursor-pointer">
                Batal
            </button>
            <button type="submit"
                    class="px-4 py-2 rounded-xl bg-[#162A45] hover:bg-[#F26513] text-white text-xs font-extrabold shadow-xs cursor-pointer transition-colors">
                Simpan Rekap Dampak
            </button>
        </div>
    </form>
</div>
@endpush

@push('scripts')
@php
    $chartTrendRows = !empty($floodHistory['yearly_trend']) ? $floodHistory['yearly_trend'] : [];
    $palohChartRows = !empty($climatologyBundle['paloh']['annual_extremes']) ? $climatologyBundle['paloh']['annual_extremes'] : [];
    $staklimStations = !empty($climatologyBundle['staklim']['stations']) ? $climatologyBundle['staklim']['stations'] : [];
    $staklimProfiles = !empty($climatologyBundle['staklim']['monthly_profile']) ? $climatologyBundle['staklim']['monthly_profile'] : [];
    $staklimYearlyMonthly = !empty($climatologyBundle['staklim']['yearly_monthly']) ? $climatologyBundle['staklim']['yearly_monthly'] : [];
@endphp
<script>
    const bpbdTrendRows = @json($chartTrendRows);
    const palohChartRows = @json($palohChartRows);
    const staklimStations = @json($staklimStations);
    const staklimProfiles = @json($staklimProfiles);
    const staklimYearlyMonthly = @json($staklimYearlyMonthly);
    let activeHistoryMode = 'houses';
    let activePalohMode = 'rx1day';
    let activeStaklimStation = Array.isArray(staklimStations) && staklimStations.length ? staklimStations[0].key : 'subah';
    let activeStaklimYear = 'avg';

    let bpbdHistoryChartInstance = null;
    let palohChartInstance = null;
    let staklimChartInstance = null;

    const jageChartFont = "'Plus Jakarta Sans', system-ui, -apple-system, sans-serif";
    const jageReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function makeRiseAnimation(staggerMs = 45, durationMs = 680) {
        if (jageReducedMotion) return false;
        return {
            duration: durationMs,
            easing: 'easeOutQuart',
            delay(ctx) {
                if (ctx.type !== 'data' || ctx.mode !== 'default') return 0;
                return ctx.dataIndex * staggerMs;
            },
        };
    }

    function makeLineRiseAnimations() {
        if (jageReducedMotion) return {};
        return {
            y: {
                from(ctx) {
                    if (ctx.type === 'data' && ctx.mode === 'default') {
                        const yScale = ctx.chart.scales?.y;
                        return yScale ? yScale.getPixelForValue(0) : (ctx.chart.chartArea?.bottom || 0);
                    }
                    return undefined;
                }
            }
        };
    }

    function createVerticalGradient(ctx, topColor, bottomColor, height) {
        const g = ctx.createLinearGradient(0, 0, 0, height || 220);
        g.addColorStop(0, topColor);
        g.addColorStop(1, bottomColor);
        return g;
    }

    // Plugin Chart.js ringan: garis referensi ambang + label puncak langsung di atas batang tertinggi
    function makeEditorialBarPlugin(thresholdValue, thresholdLabel, unitSuffix) {
        return {
            id: 'editorialBarOverlay',
            afterDatasetsDraw(chart) {
                const { ctx, chartArea, scales } = chart;
                if (!chartArea || !scales.y) return;

                ctx.save();
                // 1. Garis referensi ambang (hanya bila berada dalam rentang sumbu Y)
                if (thresholdValue !== null && thresholdValue <= scales.y.max && thresholdValue >= scales.y.min) {
                    const yPos = scales.y.getPixelForValue(thresholdValue);
                    ctx.beginPath();
                    ctx.setLineDash([4, 4]);
                    ctx.lineWidth = 1.25;
                    ctx.strokeStyle = 'rgba(220, 38, 38, 0.55)';
                    ctx.moveTo(chartArea.left, yPos);
                    ctx.lineTo(chartArea.right, yPos);
                    ctx.stroke();
                    ctx.setLineDash([]);

                    if (thresholdLabel) {
                        ctx.font = `700 9.5px ${jageChartFont}`;
                        ctx.fillStyle = '#B91C1C';
                        ctx.textAlign = 'right';
                        ctx.textBaseline = 'bottom';
                        ctx.fillText(thresholdLabel, chartArea.right - 2, yPos - 3);
                    }
                }

                // 2. Label angka puncak tepat di atas batang tertinggi
                const meta = chart.getDatasetMeta(0);
                const rawData = chart.data.datasets[0]?.data || [];
                if (meta && meta.data && rawData.length) {
                    let maxIdx = 0;
                    for (let i = 1; i < rawData.length; i++) {
                        if (Number(rawData[i]) > Number(rawData[maxIdx])) maxIdx = i;
                    }
                    const peakVal = Number(rawData[maxIdx]);
                    const bar = meta.data[maxIdx];
                    const barHeight = bar && typeof bar.base === 'number' ? (bar.base - bar.y) : 10;
                    if (bar && peakVal > 0 && barHeight > 6) {
                        const txt = peakVal.toLocaleString('id-ID', { maximumFractionDigits: 1 }) + (unitSuffix ? ` ${unitSuffix}` : '');
                        ctx.font = `800 10px ${jageChartFont}`;
                        ctx.fillStyle = '#162A45';
                        ctx.textAlign = 'center';
                        ctx.textBaseline = 'bottom';
                        ctx.fillText(txt, bar.x, Math.max(12, bar.y - 5));
                    }
                }
                ctx.restore();
            }
        };
    }

    function renderPalohChart(mode) {
        activePalohMode = mode || activePalohMode;
        const canvas = document.getElementById('bmkg-paloh-canvas');
        const detailEl = document.getElementById('bmkg-paloh-detail');
        const legendAccentEl = document.getElementById('bmkg-paloh-legend-accent');
        const thresholdNoteEl = document.getElementById('bmkg-paloh-threshold-note');
        const btnRx1 = document.getElementById('btn-paloh-rx1');
        const btnD50 = document.getElementById('btn-paloh-d50');
        if (!canvas || typeof Chart === 'undefined' || !Array.isArray(palohChartRows) || !palohChartRows.length) return;

        const isRx1 = mode === 'rx1day';
        if (legendAccentEl) {
            legendAccentEl.textContent = isRx1 ? 'Tembus Awas (>=150 mm)' : 'Tahun Puncak';
        }
        if (thresholdNoteEl) {
            thresholdNoteEl.textContent = isRx1 ? 'Garis putus: ambang 150 mm' : 'Menyorot tahun dengan hari hujan lebat terbanyak';
        }
        if (btnRx1 && btnD50) {
            btnRx1.classList.toggle('bg-[#162A45]', isRx1);
            btnRx1.classList.toggle('text-white', isRx1);
            btnRx1.classList.toggle('text-[#162A45]', !isRx1);
            btnRx1.classList.toggle('hover:bg-white', !isRx1);
            btnD50.classList.toggle('bg-[#162A45]', !isRx1);
            btnD50.classList.toggle('text-white', !isRx1);
            btnD50.classList.toggle('text-[#162A45]', isRx1);
            btnD50.classList.toggle('hover:bg-white', isRx1);
        }

        if (palohChartInstance) {
            palohChartInstance.destroy();
        }

        const ctx = canvas.getContext('2d');
        const labels = palohChartRows.map(r => String(r.year));
        const values = palohChartRows.map(r => isRx1 ? (Number(r.rx1day_mm) || 0) : (Number(r.days_gt_50) || 0));
        const maxVal = Math.max(...values, 0);

        // Flat editorial palette: highlight tahun puncak / tembus ambang Awas (>150 mm) dengan Oranye #F26513, lainnya Navy #162A45
        const bgColors = values.map(v => {
            if (isRx1) {
                return v >= 150 ? '#F26513' : '#162A45';
            }
            return v === maxVal && v > 0 ? '#F26513' : '#162A45';
        });
        const hoverColors = values.map(v => {
            if (isRx1) {
                return v >= 150 ? '#D9530A' : '#0F1E33';
            }
            return v === maxVal && v > 0 ? '#D9530A' : '#0F1E33';
        });

        palohChartInstance = new Chart(ctx, {
            type: 'bar',
            data: {
                labels,
                datasets: [{
                    label: isRx1 ? 'Rx1day (mm)' : 'Hari >=50 mm',
                    data: values,
                    backgroundColor: bgColors,
                    hoverBackgroundColor: hoverColors,
                    borderRadius: { topLeft: 4, topRight: 4, bottomLeft: 0, bottomRight: 0 },
                    borderSkipped: 'bottom',
                    maxBarThickness: 26,
                }]
            },
            plugins: [
                makeEditorialBarPlugin(
                    isRx1 ? 150 : null,
                    isRx1 ? 'Ambang Awas 150 mm' : null,
                    isRx1 ? 'mm' : 'hr'
                )
            ],
            options: {
                responsive: true,
                maintainAspectRatio: false,
                layout: { padding: { top: 18 } },
                animation: makeRiseAnimation(45, 680),
                onClick: (_, elements) => {
                    if (!elements.length || !detailEl) return;
                    const row = palohChartRows[elements[0].index];
                    if (!row) return;
                    const rx1Date = row.rx1day_date ? ` (${row.rx1day_date})` : '';
                    const max3h = row.max_3h_mm !== undefined ? `, Puncak 3-jam ${row.max_3h_mm} mm` : '';
                    const annualTot = row.annual_total_mm !== undefined ? `, Total tahunan ${Number(row.annual_total_mm).toLocaleString('id-ID')} mm` : '';
                    detailEl.textContent = `Tahun ${row.year}: Rx1day ${row.rx1day_mm} mm${rx1Date}, Rx3day ${row.rx3day_mm} mm${max3h}, hari >=50 mm sebanyak ${row.days_gt_50} hari (>100 mm: ${row.days_gt_100} hari, >150 mm: ${row.days_gt_150} hari)${annualTot}.`;
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#162A45',
                        titleFont: { family: jageChartFont, size: 11, weight: 'bold' },
                        bodyFont: { family: jageChartFont, size: 11 },
                        padding: 10,
                        cornerRadius: 8,
                        displayColors: false,
                        callbacks: {
                            title: items => `PosMet Paloh · Tahun ${items[0].label}`,
                            label: ctxItem => {
                                const row = palohChartRows[ctxItem.dataIndex];
                                if (!row) return '';
                                const rx1Date = row.rx1day_date ? ` (${row.rx1day_date})` : '';
                                const lines = [
                                    `Rx1day: ${row.rx1day_mm} mm${rx1Date} · Rx3day: ${row.rx3day_mm} mm`,
                                    `Hari >=50 mm: ${row.days_gt_50} hr (>100 mm: ${row.days_gt_100} · >150 mm: ${row.days_gt_150})`,
                                ];
                                if (row.max_3h_mm !== undefined || row.annual_total_mm !== undefined) {
                                    const p3 = row.max_3h_mm !== undefined ? `Puncak 3-jam: ${row.max_3h_mm} mm` : '';
                                    const tot = row.annual_total_mm !== undefined ? `Total: ${Number(row.annual_total_mm).toLocaleString('id-ID')} mm` : '';
                                    lines.push([p3, tot].filter(Boolean).join(' · '));
                                }
                                return lines;
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        border: { display: true, color: '#CBD5E1' },
                        ticks: { color: '#334155', font: { family: jageChartFont, size: 10.5, weight: '600' } }
                    },
                    y: {
                        beginAtZero: true,
                        border: { display: false },
                        grid: { color: 'rgba(203, 213, 225, 0.45)' },
                        ticks: {
                            color: '#475569',
                            maxTicksLimit: 5,
                            font: { family: jageChartFont, size: 10 },
                            callback: v => isRx1 ? `${v} mm` : `${v} hr`
                        }
                    }
                }
            }
        });
    }

    function renderStaklimChart(stationKey, yearKey = null) {
        const canvas = document.getElementById('bmkg-staklim-canvas');
        const detailEl = document.getElementById('bmkg-staklim-detail');
        const codeEl = document.getElementById('bmkg-staklim-station-code');
        activeStaklimStation = stationKey || activeStaklimStation;
        if (yearKey !== null) {
            activeStaklimYear = String(yearKey);
        }
        const series = activeStaklimYear === 'avg'
            ? (staklimProfiles[activeStaklimStation] || [])
            : ((staklimYearlyMonthly[activeStaklimStation] || {})[activeStaklimYear] || staklimProfiles[activeStaklimStation] || []);
        if (!canvas || typeof Chart === 'undefined' || !Array.isArray(series) || !series.length) return;

        document.querySelectorAll('.staklim-tab-btn').forEach(btn => {
            const active = btn.dataset.staklimStation === activeStaklimStation;
            btn.classList.toggle('bg-[#162A45]', active);
            btn.classList.toggle('text-white', active);
            btn.classList.toggle('border-[#162A45]', active);
            btn.classList.toggle('bg-white', !active);
            btn.classList.toggle('text-[#162A45]', !active);
            btn.classList.toggle('border-[#DCE3EC]', !active);
            btn.classList.toggle('hover:bg-[#F5F7FA]', !active);
        });

        const stMeta = staklimStations.find(s => s.key === activeStaklimStation);
        const periodTag = activeStaklimYear === 'avg' ? 'Rata-rata 2021-2025' : `Tahun ${activeStaklimYear}`;
        if (codeEl && stMeta) {
            codeEl.textContent = `${stMeta.name} (${stMeta.code}) · ${stMeta.zone_label} · ${periodTag}`;
        }

        if (staklimChartInstance) {
            staklimChartInstance.destroy();
        }

        const ctx = canvas.getContext('2d');
        const labels = series.map(m => m.month);
        const values = series.map(m => Number(m.mm) || 0);
        // Konsisten dengan legenda: AN = Merah #DC2626, N = Navy #162A45, BN = Slate #94A3B8
        const bgColors = series.map(m => {
            const sifat = String(m.sifat || 'N').toUpperCase();
            if (sifat === 'AN') return '#DC2626';
            if (sifat === 'BN') return '#94A3B8';
            return '#162A45';
        });
        const hoverColors = series.map(m => {
            const sifat = String(m.sifat || 'N').toUpperCase();
            if (sifat === 'AN') return '#B91C1C';
            if (sifat === 'BN') return '#64748B';
            return '#0F1E33';
        });

        staklimChartInstance = new Chart(ctx, {
            type: 'bar',
            data: {
                labels,
                datasets: [{
                    label: 'Curah Hujan (mm)',
                    data: values,
                    backgroundColor: bgColors,
                    hoverBackgroundColor: hoverColors,
                    borderRadius: { topLeft: 4, topRight: 4, bottomLeft: 0, bottomRight: 0 },
                    borderSkipped: 'bottom',
                    maxBarThickness: 22,
                }]
            },
            plugins: [
                makeEditorialBarPlugin(300, 'Sangat Tinggi 300 mm', 'mm')
            ],
            options: {
                responsive: true,
                maintainAspectRatio: false,
                layout: { padding: { top: 18 } },
                animation: makeRiseAnimation(45, 680),
                onClick: (_, elements) => {
                    if (!elements.length || !detailEl) return;
                    const m = series[elements[0].index];
                    if (!m) return;
                    const sifat = String(m.sifat || 'N').toUpperCase();
                    const extra = m.an_count !== undefined
                        ? ` (AN ${m.an_count}/5 thn, N ${m.n_count}/5 thn, BN ${m.bn_count}/5 thn · Puncak ${m.max_mm} mm thn ${m.max_year})`
                        : '';
                    detailEl.textContent = `${stMeta ? stMeta.name : activeStaklimStation}, ${m.month} (${periodTag}): ${m.mm} mm · Sifat Hujan ${sifat}${extra}.`;
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#162A45',
                        titleFont: { family: jageChartFont, size: 11, weight: 'bold' },
                        bodyFont: { family: jageChartFont, size: 11 },
                        padding: 10,
                        cornerRadius: 8,
                        displayColors: false,
                        callbacks: {
                            title: items => `${stMeta ? stMeta.name : activeStaklimStation} · ${items[0].label} (${periodTag})`,
                            label: ctxItem => {
                                const m = series[ctxItem.dataIndex];
                                if (!m) return '';
                                const sifat = String(m.sifat || 'N').toUpperCase();
                                const lines = [`Curah Hujan: ${m.mm} mm`, `Sifat Hujan: ${sifat}`];
                                if (m.an_count !== undefined) {
                                    lines.push(`Frekuensi: AN ${m.an_count}x · N ${m.n_count}x · BN ${m.bn_count}x (Maks ${m.max_mm} mm thn ${m.max_year})`);
                                }
                                return lines;
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        border: { display: true, color: '#CBD5E1' },
                        ticks: { color: '#334155', font: { family: jageChartFont, size: 10.5, weight: '600' } }
                    },
                    y: {
                        beginAtZero: true,
                        border: { display: false },
                        grid: { color: 'rgba(203, 213, 225, 0.45)' },
                        ticks: {
                            color: '#475569',
                            maxTicksLimit: 5,
                            font: { family: jageChartFont, size: 10 },
                            callback: v => `${v} mm`
                        }
                    }
                }
            }
        });
    }

    function renderFloodHistoryChart(mode) {
        activeHistoryMode = mode || activeHistoryMode;
        const canvas = document.getElementById('bpbd-history-canvas');
        const detailEl = document.getElementById('bpbd-history-detail');
        const btnHouses = document.getElementById('btn-hist-houses');
        const btnEvents = document.getElementById('btn-hist-events');
        if (!canvas || typeof Chart === 'undefined' || !Array.isArray(bpbdTrendRows) || !bpbdTrendRows.length) return;

        const isHouses = mode === 'houses';
        if (btnHouses && btnEvents) {
            btnHouses.classList.toggle('bg-[#162A45]', isHouses);
            btnHouses.classList.toggle('text-white', isHouses);
            btnHouses.classList.toggle('text-[#162A45]', !isHouses);
            btnHouses.classList.toggle('hover:bg-[#F5F7FA]', !isHouses);
            btnEvents.classList.toggle('bg-[#162A45]', !isHouses);
            btnEvents.classList.toggle('text-white', !isHouses);
            btnEvents.classList.toggle('text-[#162A45]', isHouses);
            btnEvents.classList.toggle('hover:bg-[#F5F7FA]', isHouses);
        }

        if (bpbdHistoryChartInstance) {
            bpbdHistoryChartInstance.destroy();
        }

        const ctx = canvas.getContext('2d');
        const labels = bpbdTrendRows.map(r => String(r.year));
        const values = bpbdTrendRows.map(r => isHouses ? (Number(r.houses_flooded) || 0) : (Number(r.total_flood_events) || 0));

        const strokeColor = isHouses ? '#162A45' : '#F26513';
        const areaGrad = isHouses
            ? createVerticalGradient(ctx, 'rgba(22, 42, 69, 0.14)', 'rgba(22, 42, 69, 0.0)', 210)
            : createVerticalGradient(ctx, 'rgba(242, 101, 19, 0.16)', 'rgba(242, 101, 19, 0.0)', 210);

        const updateDetailText = (row) => {
            if (!detailEl || !row) return;
            const extra = row.affected_people ? ` · ${Number(row.affected_people).toLocaleString('id-ID')} jiwa terdampak` : '';
            detailEl.textContent = `Tahun ${row.year}: ${row.total_flood_events} kejadian banjir/bandang di ${row.districts_count} kec. (${row.villages_count} desa), ${Number(row.houses_flooded || 0).toLocaleString('id-ID')} rumah terendam, ${row.evacuees || 0} pengungsi${extra}. Penyebab: ${row.causes}.`;
        };

        bpbdHistoryChartInstance = new Chart(ctx, {
            type: 'line',
            data: {
                labels,
                datasets: [{
                    label: isHouses ? 'Rumah Terendam (Unit)' : 'Jumlah Kejadian Banjir',
                    data: values,
                    borderColor: strokeColor,
                    backgroundColor: areaGrad,
                    fill: true,
                    tension: 0.38,
                    borderWidth: 2.75,
                    pointBackgroundColor: '#ffffff',
                    pointBorderColor: strokeColor,
                    pointBorderWidth: 2.5,
                    pointRadius: 4.5,
                    pointHoverRadius: 7,
                    pointHoverBackgroundColor: strokeColor,
                    pointHoverBorderColor: '#ffffff',
                    pointHoverBorderWidth: 2.5,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                animation: makeRiseAnimation(55, 720),
                animations: makeLineRiseAnimations(),
                onClick: (_, elements) => {
                    if (!elements.length) return;
                    updateDetailText(bpbdTrendRows[elements[0].index]);
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#162A45',
                        titleFont: { family: jageChartFont, size: 12, weight: 'bold' },
                        bodyFont: { family: jageChartFont, size: 11 },
                        padding: 12,
                        cornerRadius: 14,
                        displayColors: false,
                        callbacks: {
                            title: items => `Rekap Banjir Tahun ${items[0].label}`,
                            label: ctxItem => {
                                const row = bpbdTrendRows[ctxItem.dataIndex];
                                if (!row) return '';
                                const lines = [
                                    `Rumah Terendam: ${Number(row.houses_flooded || 0).toLocaleString('id-ID')} unit`,
                                    `Kejadian: ${row.total_flood_events}x (${row.districts_count} kec · ${row.villages_count} desa)`,
                                    `Pengungsi: ${Number(row.evacuees || 0).toLocaleString('id-ID')} jiwa`,
                                ];
                                if (row.affected_people) {
                                    lines.push(`Terdampak: ${Number(row.affected_people).toLocaleString('id-ID')} jiwa`);
                                }
                                return lines;
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        border: { display: true, color: '#CBD5E1' },
                        ticks: { color: '#334155', font: { family: jageChartFont, size: 11, weight: '700' } }
                    },
                    y: {
                        beginAtZero: true,
                        border: { display: false },
                        grid: { color: 'rgba(203, 213, 225, 0.45)' },
                        ticks: {
                            color: '#475569',
                            maxTicksLimit: 5,
                            font: { family: jageChartFont, size: 10 },
                            callback: v => {
                                if (!isHouses) return `${v}x`;
                                if (v >= 1000) return `${(v / 1000).toLocaleString('id-ID', { maximumFractionDigits: 1 })} rb`;
                                return v.toLocaleString('id-ID');
                            }
                        }
                    }
                }
            }
        });
    }

    let panel2cChartsRendered = false;
    let panel2cInView = false;
    let historyChartInView = false;

    function initPanel2cCharts(force = false) {
        if (panel2cChartsRendered && !force) return;
        panel2cChartsRendered = true;
        renderPalohChart(activePalohMode);
        if (Array.isArray(staklimStations) && staklimStations.length) {
            renderStaklimChart(activeStaklimStation, activeStaklimYear);
        }
    }

    function togglePanel2c() {
        const body = document.getElementById('panel-2c-body');
        const btn = document.getElementById('btn-toggle-panel-2c');
        if (!body || !btn) return;
        const willOpen = body.classList.contains('hidden');
        body.classList.toggle('hidden', !willOpen);
        btn.textContent = willOpen ? 'Sembunyikan' : 'Tampilkan Grafik';
        if (willOpen) {
            panel2cInView = true;
            requestAnimationFrame(() => initPanel2cCharts(true));
        } else {
            panel2cInView = false;
        }
    }

    let bpbdVillageSearchState = { villageId: null, query: '' };
    let bpbdVillagePage = 1;
    const bpbdVillagePageSize = 15;

    function applyBpbdVillageFilters(resetPage = false) {
        if (resetPage) bpbdVillagePage = 1;
        const rows = Array.from(document.querySelectorAll('#bpbd-village-tbody .bpbd-village-row'));
        const statusFilter = document.getElementById('bpbd-status-filter')?.value || '';
        const districtFilter = document.getElementById('bpbd-district-filter')?.value || '';

        const matched = rows.filter(row => {
            if (bpbdVillageSearchState.villageId !== null) {
                if (parseInt(row.dataset.villageId, 10) !== bpbdVillageSearchState.villageId) return false;
            } else if (bpbdVillageSearchState.query) {
                if (!(row.dataset.villageSearch || '').includes(bpbdVillageSearchState.query)) return false;
            }

            if (districtFilter && String(row.dataset.districtId) !== String(districtFilter)) {
                return false;
            }

            const st = row.dataset.alertStatus || 'normal';
            if (statusFilter === 'attention') {
                if (!['waspada', 'siaga', 'awas'].includes(st)) return false;
            } else if (statusFilter && st !== statusFilter) {
                return false;
            }

            return true;
        });

        const total = matched.length;
        const totalPages = Math.max(1, Math.ceil(total / bpbdVillagePageSize));
        if (bpbdVillagePage > totalPages) bpbdVillagePage = totalPages;
        const start = (bpbdVillagePage - 1) * bpbdVillagePageSize;
        const end = start + bpbdVillagePageSize;
        const visibleSet = new Set(matched.slice(start, end));

        rows.forEach(row => {
            row.classList.toggle('hidden', !visibleSet.has(row));
        });

        const infoEl = document.getElementById('bpbd-village-pagination-info');
        const prevBtn = document.getElementById('bpbd-village-prev');
        const nextBtn = document.getElementById('bpbd-village-next');
        if (infoEl) {
            infoEl.textContent = total === 0
                ? 'Tidak ada desa yang sesuai filter.'
                : `Menampilkan ${start + 1}–${Math.min(end, total)} dari ${total} desa (Hal. ${bpbdVillagePage}/${totalPages})`;
        }
        if (prevBtn) prevBtn.disabled = bpbdVillagePage <= 1;
        if (nextBtn) nextBtn.disabled = bpbdVillagePage >= totalPages;
    }

    function changeBpbdVillagePage(delta) {
        bpbdVillagePage += delta;
        applyBpbdVillageFilters(false);
    }

    function filterBpbdDashboardVillages(village, hidden, root, typedText) {
        bpbdVillageSearchState = {
            villageId: village ? village.id : null,
            query: (typedText || '').toLowerCase().trim(),
        };
        applyBpbdVillageFilters(true);
    }

    let pendingBpbdAlertForm = null;

    function handleBpbdAlertSubmit(event, form) {
        if (!form || form.dataset.alertConfirmed === '1') {
            return true;
        }
        const current = (form.dataset.currentStatus || 'normal').toLowerCase();
        const next = (form.querySelector('select[name="official_alert_status"]')?.value || 'normal').toLowerCase();
        if (next !== current && (next === 'siaga' || next === 'awas')) {
            event.preventDefault();
            pendingBpbdAlertForm = form;
            const villageName = form.dataset.villageName || '-';
            const villageEl = document.getElementById('alert-confirm-village');
            const transEl = document.getElementById('alert-confirm-transition');
            if (villageEl) villageEl.textContent = `Desa ${villageName}`;
            if (transEl) transEl.textContent = `${current.toUpperCase()} → ${next.toUpperCase()}`;
            document.getElementById('bpbd-alert-confirm-modal')?.classList.remove('hidden');
            return false;
        }
        return true;
    }

    function confirmBpbdAlertEscalation() {
        if (!pendingBpbdAlertForm) return;
        const form = pendingBpbdAlertForm;
        pendingBpbdAlertForm = null;
        form.dataset.alertConfirmed = '1';
        closeBpbdAlertConfirmModal();
        form.submit();
    }

    function closeBpbdAlertConfirmModal() {
        document.getElementById('bpbd-alert-confirm-modal')?.classList.add('hidden');
    }

    function openBpbdImpactModal(actionUrl, villageName, districtName, houses, kk, people, impactDate = '', evacuees = 0, status = 'aktif', notes = '') {
        const modal = document.getElementById('bpbd-impact-modal');
        const form = document.getElementById('bpbd-impact-form');
        const label = document.getElementById('bpbd-impact-village-label');
        const housesEl = document.getElementById('bpbd-impact-houses');
        const kkEl = document.getElementById('bpbd-impact-kk');
        const peopleEl = document.getElementById('bpbd-impact-people');
        const dateEl = document.getElementById('bpbd-impact-date');
        const evacEl = document.getElementById('bpbd-impact-evacuees');
        const statusEl = document.getElementById('bpbd-impact-status');
        const notesEl = document.getElementById('bpbd-impact-notes');
        if (!modal || !form) return;

        form.action = actionUrl;
        if (label) label.textContent = `Desa ${villageName} · Kec. ${districtName}`;
        if (housesEl) housesEl.value = Number(houses || 0);
        if (kkEl) kkEl.value = Number(kk || 0);
        if (peopleEl) peopleEl.value = Number(people || 0);
        if (dateEl && impactDate) dateEl.value = impactDate;
        if (evacEl) evacEl.value = Number(evacuees || 0);
        if (statusEl) statusEl.value = status || 'aktif';
        if (notesEl) notesEl.value = notes || '';

        modal.classList.remove('hidden');
        housesEl?.focus();
    }

    function closeBpbdImpactModal() {
        document.getElementById('bpbd-impact-modal')?.classList.add('hidden');
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            pendingBpbdAlertForm = null;
            closeBpbdAlertConfirmModal();
            closeBpbdImpactModal();
        }
    });

    function setupChartRevealObservers() {
        const historyWrap = document.getElementById('bpbd-history-chart');
        const panel2cBody = document.getElementById('panel-2c-body');

        if (!('IntersectionObserver' in window) || jageReducedMotion) {
            renderFloodHistoryChart(activeHistoryMode);
            if (panel2cBody && !panel2cBody.classList.contains('hidden')) {
                initPanel2cCharts(true);
            }
            return;
        }

        if (historyWrap) {
            const histObserver = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting && entry.intersectionRatio >= 0.15 && !historyChartInView) {
                        historyChartInView = true;
                        renderFloodHistoryChart(activeHistoryMode);
                    } else if (!entry.isIntersecting) {
                        historyChartInView = false;
                    }
                });
            }, { threshold: [0, 0.15] });
            histObserver.observe(historyWrap);
        } else {
            renderFloodHistoryChart(activeHistoryMode);
        }

        if (panel2cBody) {
            const p2cObserver = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    const isHidden = panel2cBody.classList.contains('hidden');
                    if (entry.isIntersecting && entry.intersectionRatio >= 0.15 && !isHidden && !panel2cInView) {
                        panel2cInView = true;
                        initPanel2cCharts(true);
                    } else if (!entry.isIntersecting) {
                        panel2cInView = false;
                    }
                });
            }, { threshold: [0, 0.15] });
            p2cObserver.observe(panel2cBody);
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        setupChartRevealObservers();
        applyBpbdVillageFilters(true);
    });
</script>
@endpush
@endsection
