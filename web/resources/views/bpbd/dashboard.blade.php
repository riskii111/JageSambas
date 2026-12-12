@extends('layouts.app')

@section('title', 'Dashboard Kabupaten — Admin BPBD')

@section('content')
<div class="space-y-5 w-full">

    <!-- 1. TOP HEADER BAR: KONSISTEN DENGAN IDENTITAS VISUAL JAGESAMBAS -->
    <header class="bg-white border border-[#C2CCDF] rounded-3xl p-3 md:py-2.5 md:px-4 shadow-sm flex items-center justify-between gap-2">
        <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-xl bg-[#1F2C5D] text-white flex items-center justify-center font-extrabold shadow-inner shrink-0 border border-[#3A539F]/40">
                <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                </svg>
            </div>
            <div>
                <h1 class="text-sm md:text-base font-extrabold text-[#1F2C5D] tracking-tight leading-tight">Dashboard Komando Kabupaten Sambas</h1>
                <p class="text-[10px] md:text-[11px] text-[#829FB6] font-medium leading-none">Pusdalops BPBD · Ringkasan statistik kecamatan, status siaga, dan pemantauan bencana</p>
            </div>
        </div>

        @include('components.profile-badge')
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
        <div class="bg-white border-l-4 border-l-[#1F2C5D] border border-[#C2CCDF] rounded-2xl p-4 shadow-xs">
            <p class="text-xs font-bold text-[#829FB6]">Total Laporan Warga</p>
            <p class="text-2xl font-black text-[#1F2C5D] mt-1">{{ $kpis['total_reports'] }}</p>
            <p class="text-[10px] text-[#829FB6] mt-0.5">Seluruh kecamatan &amp; desa</p>
        </div>
        <div class="bg-white border-l-4 border-l-[#3A539F] border border-[#C2CCDF] rounded-2xl p-4 shadow-xs">
            <p class="text-xs font-bold text-[#829FB6]">Laporan Terverifikasi</p>
            <p class="text-2xl font-black text-[#3A539F] mt-1">{{ $kpis['verified_reports'] }}</p>
            <p class="text-[10px] text-[#829FB6] mt-0.5">Tayang di peta publik</p>
        </div>
        <div class="bg-white border-l-4 border-l-amber-500 border border-[#C2CCDF] rounded-2xl p-4 shadow-xs">
            <p class="text-xs font-bold text-[#829FB6]">Desa Siaga / Waspada</p>
            <p class="text-2xl font-black text-amber-600 mt-1">{{ $kpis['alert_villages'] }} Desa</p>
            <p class="text-[10px] text-[#829FB6] mt-0.5">Perlu perhatian Pusdalops</p>
        </div>
        <div class="bg-white border-l-4 border-l-[#829FB6] border border-[#C2CCDF] rounded-2xl p-4 shadow-xs">
            <p class="text-xs font-bold text-[#829FB6]">Operator Desa Aktif</p>
            <p class="text-2xl font-black text-[#1F2C5D] mt-1">{{ $kpis['active_operators'] }} Operator</p>
            <p class="text-[10px] text-[#829FB6] mt-0.5">Siaga melakukan verifikasi</p>
        </div>
    </div>

    <!-- 2A. PANEL SINKRONISASI BMKG & PANTAUAN STAMET SINGKAWANG -->
    <div class="bg-[#F7F9FC] border border-[#C2CCDF] rounded-3xl p-4 shadow-xs flex flex-wrap items-center justify-between gap-3 text-xs">
        <div class="space-y-1">
            <div class="flex flex-wrap items-center gap-2">
                <span class="font-extrabold text-[#1F2C5D]">Pantauan Cuaca BMKG (19 Kecamatan)</span>
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border {{ ($bmkgStatus['stale_districts'] ?? 0) > 0 ? 'bg-amber-50 text-amber-800 border-amber-300' : 'bg-emerald-50 text-emerald-800 border-emerald-200' }}">
                    {{ $bmkgStatus['districts_covered'] ?? 0 }}/19 Kec. Tersinkron
                    @if(!empty($bmkgStatus['latest_fetched_wib'])) · Update: {{ $bmkgStatus['latest_fetched_wib'] }} @endif
                </span>
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border {{ ($kalbarNowcast['status'] ?? 'kondusif') === 'peringatan' ? 'bg-red-100 text-red-800 border-red-300' : 'bg-white text-[#1F2C5D] border-[#C2CCDF]' }}">
                    Nowcast Kalbar (Stamet Singkawang): {{ ucfirst($kalbarNowcast['status'] ?? 'kondusif') }}
                </span>
                @if(!empty($coastalTide))
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border {{ ($coastalTide['status_code'] ?? 'normal') === 'tinggi' ? 'bg-red-50 text-red-800 border-red-300' : 'bg-sky-50 text-sky-900 border-sky-200' }}">
                        Ina-Tide BIG {{ $coastalTide['station_code'] }}: {{ number_format((float) $coastalTide['current_height_m'], 2, ',', '.') }} m ({{ $coastalTide['status_label'] }})
                    </span>
                @endif
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border {{ !empty($bwskHydrology['enabled']) ? 'bg-teal-50 text-teal-800 border-teal-300' : 'bg-white text-[#64748B] border-[#C2CCDF]' }}">
                    @if(!empty($bwskHydrology['enabled']))
                        Pos Duga Air BWSK I: {{ $bwskHydrology['stations_count'] ?? 0 }} Pos Aktif
                    @else
                        BWSK I: Menunggu Data Resmi (Slot Siap)
                    @endif
                </span>
            </div>
            <p class="text-[11px] text-[#64748B]">
                Slot prakiraan 3-jaman terdekat waktu sekarang (<a href="https://stamet-singkawang.bmkg.go.id/#prakiraan-cuaca" target="_blank" rel="noopener noreferrer" class="font-bold text-[#3A539F] hover:underline">BMKG Stamet Singkawang ↗</a>).
            </p>
        </div>
        <form method="POST" action="{{ route('bpbd.bmkg.sync') }}">
            @csrf
            <button type="submit" class="px-3.5 py-2 rounded-xl bg-[#1F2C5D] hover:bg-[#3A539F] text-white text-xs font-bold transition-all shadow-xs cursor-pointer">
                🔄 Sinkronkan BMKG (19 Kec.)
            </button>
        </form>
    </div>

    @if(!empty($floodHistory))
        @php
            $histSummary = $floodHistory['summary'] ?? [];
            $trendRows = $floodHistory['yearly_trend'] ?? [];
            $topFloodVillages = array_slice($floodHistory['top_villages'] ?? [], 0, 10);
        @endphp
        <!-- 2B. TREN HISTORIS BANJIR KAB. SAMBAS (REKAP BPBD 2017–2025) -->
        <div class="bg-white border border-[#C2CCDF] rounded-3xl p-5 shadow-xs space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-[#EEF2F8]">
                <div>
                    <h2 class="text-sm font-extrabold text-[#1F2C5D]">Tren Historis Banjir Kab. Sambas (Rekap BPBD 2017–2025)</h2>
                    <p class="text-[11px] text-[#829FB6]">Data agregat tahunan kejadian banjir &amp; banjir bandang seluruh kecamatan (tidak memuat log TMA harian)</p>
                </div>
                <span class="px-3 py-1 rounded-full text-[11px] font-bold bg-[#EEF2F8] text-[#1F2C5D] border border-[#C2CCDF]">
                    Rekap BPBD 2017–2025 · {{ $histSummary['districts_affected'] ?? 19 }}/19 Kec. · {{ $histSummary['villages_affected'] ?? 124 }}/193 Desa
                </span>
            </div>

            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
                <div class="p-3 rounded-2xl bg-[#F7F9FC] border border-[#C2CCDF]/70">
                    <p class="text-[11px] font-bold text-[#829FB6]">Total Kejadian Banjir</p>
                    <p class="text-lg font-black text-[#1F2C5D] mt-0.5">{{ $histSummary['total_flood_events'] ?? 69 }} Kejadian</p>
                    <p class="text-[10px] text-[#64748B]">{{ $histSummary['total_banjir_events'] ?? 62 }} Banjir + {{ $histSummary['total_banjir_bandang_events'] ?? 7 }} Banjir Bandang</p>
                </div>
                <div class="p-3 rounded-2xl bg-[#F7F9FC] border border-[#C2CCDF]/70">
                    <p class="text-[11px] font-bold text-[#829FB6]">Total Rumah Terendam</p>
                    <p class="text-lg font-black text-[#3A539F] mt-0.5">{{ number_format((int) ($histSummary['total_houses_flooded'] ?? 62392), 0, ',', '.') }} Unit</p>
                    <p class="text-[10px] text-[#64748B]">Puncak 2023 ({{ number_format((int) ($histSummary['peak_houses_flooded'] ?? 26163), 0, ',', '.') }} unit / 84 desa)</p>
                </div>
                <div class="p-3 rounded-2xl bg-[#F7F9FC] border border-[#C2CCDF]/70">
                    <p class="text-[11px] font-bold text-[#829FB6]">Total Mengungsi (2017–2025)</p>
                    <p class="text-lg font-black text-amber-600 mt-0.5">{{ number_format((int) ($histSummary['total_evacuees'] ?? 965), 0, ',', '.') }} Jiwa</p>
                    <p class="text-[10px] text-[#64748B]">Terbanyak di 2017 (267) &amp; 2025 (234)</p>
                </div>
                <div class="p-3 rounded-2xl bg-[#F7F9FC] border border-[#C2CCDF]/70">
                    <p class="text-[11px] font-bold text-[#829FB6]">Terdampak Tahun 2025</p>
                    <p class="text-lg font-black text-red-700 mt-0.5">{{ number_format((int) ($histSummary['latest_2025_people'] ?? 64846), 0, ',', '.') }} Jiwa</p>
                    <p class="text-[10px] text-[#64748B]">{{ number_format((int) ($histSummary['latest_2025_kk'] ?? 18577), 0, ',', '.') }} KK · Hujan, Limpasan, Pasut</p>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
                <!-- Kiri (7 kol): Grafik Batang Interaktif 9 Tahun -->
                <div class="lg:col-span-7 bg-[#F7F9FC] border border-[#C2CCDF]/80 rounded-2xl p-4 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-xs font-extrabold text-[#1F2C5D]">Grafik Tahunan Banjir (2017–2025)</p>
                        <div class="inline-flex rounded-xl border border-[#C2CCDF] bg-white p-0.5 text-[11px] font-bold">
                            <button type="button" id="btn-hist-houses" onclick="renderFloodHistoryChart('houses')"
                                    class="px-2.5 py-1 rounded-lg bg-[#1F2C5D] text-white cursor-pointer transition-colors">
                                Rumah Terendam
                            </button>
                            <button type="button" id="btn-hist-events" onclick="renderFloodHistoryChart('events')"
                                    class="px-2.5 py-1 rounded-lg text-[#1F2C5D] hover:bg-[#EEF2F8] cursor-pointer transition-colors">
                                Jumlah Kejadian
                            </button>
                        </div>
                    </div>

                    <div id="bpbd-history-chart" class="h-48 pt-6 px-2 pb-1 flex items-end justify-between gap-2 border-b border-[#C2CCDF]/80"></div>
                    <p id="bpbd-history-detail" class="text-[11px] text-[#475569] leading-relaxed">
                        Sorot atau klik batang tahun untuk melihat detail penyebab &amp; cakupan desa. Tahun 2018 nihil banjir (seluruh 35 kejadian adalah Karhutla), 2023 puncak rumah terendam (26.163 unit), dan 2024–2025 frekuensi melonjak (18 &amp; 14 kejadian).
                    </p>
                </div>

                <!-- Kanan (5 kol): Top 10 Desa Langganan Banjir -->
                <div class="lg:col-span-5 bg-[#F7F9FC] border border-[#C2CCDF]/80 rounded-2xl p-4 space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-xs font-extrabold text-[#1F2C5D]">Top 10 Desa Langganan Banjir</p>
                        <span class="text-[10px] font-semibold text-[#829FB6]">Vs Kelas ML Spasial</span>
                    </div>
                    <div class="space-y-1.5 max-h-60 overflow-y-auto pr-1">
                        @foreach($topFloodVillages as $idx => $tv)
                            @php
                                $mlCls = strtolower((string) ($tv['susceptibility_level'] ?? 'rendah'));
                                $mlPill = $mlCls === 'tinggi'
                                    ? 'bg-red-100 text-red-800 border-red-200'
                                    : ($mlCls === 'sedang' ? 'bg-amber-100 text-amber-800 border-amber-200' : 'bg-emerald-100 text-emerald-800 border-emerald-200');
                            @endphp
                            <div class="flex items-center justify-between gap-2 bg-white border border-[#C2CCDF]/60 rounded-xl px-2.5 py-1.5 text-[11px]">
                                <div class="min-w-0">
                                    <p class="font-bold text-[#1F2C5D] truncate">
                                        {{ $idx + 1 }}. {{ $tv['name'] }}
                                        <span class="font-normal text-[#64748B]">({{ $tv['district_name'] }})</span>
                                    </p>
                                    @if($mlCls === 'rendah')
                                        <p class="text-[10px] text-amber-700 font-semibold">Titik buta hulu ML Rendah — diperkuat data BPBD</p>
                                    @endif
                                </div>
                                <div class="flex items-center gap-1.5 shrink-0">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-[#EEF2F8] text-[#1F2C5D] border border-[#C2CCDF]">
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
        @endphp
        <!-- 2C. ANALITIK CURAH HUJAN & KALIBRASI AMBANG (BMKG PALOH & STAKLIM KALBAR) -->
        <div class="bg-white border border-[#C2CCDF] rounded-3xl p-5 shadow-xs space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-[#EEF2F8]">
                <div>
                    <h2 class="text-sm font-extrabold text-[#1F2C5D]">2C. Analitik Curah Hujan &amp; Kalibrasi Ambang (BMKG Paloh &amp; Staklim Kalbar)</h2>
                    <p class="text-[11px] text-[#829FB6]">Modul kalibrasi ambang waktu &amp; profil klimatologi 4 zona DAS (bukan fitur spasial model ML 193 desa)</p>
                </div>
                @if($anySim)
                    <span class="px-3 py-1 rounded-full text-[11px] font-black bg-amber-100 text-amber-900 border border-amber-400 uppercase tracking-wide">
                        ⚠ DATA SIMULASI PENGEMBANGAN
                    </span>
                @else
                    <span class="px-3 py-1 rounded-full text-[11px] font-extrabold bg-emerald-50 text-emerald-800 border border-emerald-300 uppercase tracking-wide">
                        ✓ DATA RESMI TERVERIFIKASI BMKG
                    </span>
                @endif
            </div>

            @if($anySim)
                <div class="rounded-2xl bg-amber-50 border-2 border-amber-300 p-3.5 text-xs text-amber-950 space-y-1">
                    <p class="font-black text-amber-900 uppercase tracking-wide">
                        ⚠ DATA SIMULASI PENGEMBANGAN (BUKAN PENGAMATAN ASLI)
                    </p>
                    <p class="text-[11px] leading-relaxed">
                        Grafik pada panel 2C di bawah ini masih menggunakan <em>fixture</em> simulasi terstruktur berisolasi sambil menunggu pengiriman data resmi BMKG Paloh &amp; Staklim Kalbar.
                        Sistem otomatis beralih ke data resmi saat file <code>bmkg_paloh_official.json</code> / <code>bmkg_staklim_official.json</code> tersedia, dan dilarang mengklaim angka simulasi ini sebagai pengamatan lapangan.
                    </p>
                </div>
            @endif

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
                <!-- Kiri (6 kol): BMKG Stamet Singkawang / Pos Meteorologi Paloh -->
                @if(!empty($palohData))
                    @php $pSum = $palohData['extreme_summary'] ?? []; @endphp
                    <div class="lg:col-span-6 bg-[#F7F9FC] border border-[#C2CCDF]/80 rounded-2xl p-4 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <p class="text-xs font-extrabold text-[#1F2C5D]">
                                    {{ $palohData['station']['name'] ?? 'Pos Meteorologi Paloh' }} ({{ $palohData['station']['code'] ?? '61010801a' }})
                                </p>
                                <p class="text-[10px] text-[#64748B]">
                                    {{ $palohData['station']['agency'] ?? 'BMKG Stamet Kelas III Singkawang' }} · {{ $palohData['period'] ?? '2016-2025' }}
                                </p>
                            </div>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ !empty($palohData['is_simulated']) ? 'bg-amber-100 text-amber-900 border border-amber-300' : 'bg-emerald-100 text-emerald-800 border border-emerald-200' }}">
                                {{ !empty($palohData['is_simulated']) ? 'SIMULASI' : 'RESMI' }}
                            </span>
                        </div>

                        <div class="grid grid-cols-3 gap-2 text-xs">
                            <div class="bg-white border border-[#C2CCDF]/70 rounded-xl p-2.5">
                                <p class="text-[10px] font-bold text-[#829FB6]">Rx1day Maks</p>
                                <p class="text-sm font-black text-[#1F2C5D]">{{ number_format((float) ($pSum['rx1day_max_mm'] ?? 0), 1, ',', '.') }} mm</p>
                                <p class="text-[9px] text-[#64748B]">Tahun {{ $pSum['rx1day_max_year'] ?? '-' }}</p>
                            </div>
                            <div class="bg-white border border-[#C2CCDF]/70 rounded-xl p-2.5">
                                <p class="text-[10px] font-bold text-[#829FB6]">Rx3day Maks</p>
                                <p class="text-sm font-black text-[#3A539F]">{{ number_format((float) ($pSum['rx3day_max_mm'] ?? 0), 1, ',', '.') }} mm</p>
                                <p class="text-[9px] text-[#64748B]">Akumulasi 3 hari</p>
                            </div>
                            <div class="bg-white border border-[#C2CCDF]/70 rounded-xl p-2.5">
                                <p class="text-[10px] font-bold text-[#829FB6]">Ambang 3-Jam</p>
                                <p class="text-sm font-black text-amber-700">&ge;{{ number_format((float) ($pSum['recommended_3h_heavy_mm'] ?? 15), 1, ',', '.') }} mm</p>
                                <p class="text-[9px] text-[#64748B]">Kalibrasi Village.php</p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                            <p class="text-[11px] font-bold text-[#1F2C5D]">Profil Ekstrem 10 Tahun (2016–2025)</p>
                            <div class="inline-flex rounded-xl border border-[#C2CCDF] bg-white p-0.5 text-[10px] font-bold">
                                <button type="button" id="btn-paloh-rx1" onclick="renderPalohChart('rx1day')"
                                        class="px-2 py-0.5 rounded-lg bg-[#1F2C5D] text-white cursor-pointer transition-colors">
                                    Rx1day Harian (mm)
                                </button>
                                <button type="button" id="btn-paloh-d50" onclick="renderPalohChart('days50')"
                                        class="px-2 py-0.5 rounded-lg text-[#1F2C5D] hover:bg-[#EEF2F8] cursor-pointer transition-colors">
                                    Hari &gt;50 mm
                                </button>
                            </div>
                        </div>

                        <div id="bmkg-paloh-chart" class="h-36 pt-5 px-1 pb-1 flex items-end justify-between gap-1.5 border-b border-[#C2CCDF]/80"></div>
                        <p id="bmkg-paloh-detail" class="text-[10px] text-[#475569] leading-relaxed">
                            {{ $palohData['role_note'] ?? '' }}
                        </p>
                    </div>
                @endif

                <!-- Kanan (6 kol): BMKG Stasiun Klimatologi Kalbar (Data Blending 3 Titik) -->
                @if(!empty($staklimData))
                    <div class="lg:col-span-6 bg-[#F7F9FC] border border-[#C2CCDF]/80 rounded-2xl p-4 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <p class="text-xs font-extrabold text-[#1F2C5D]">
                                    {{ $staklimData['agency'] ?? 'BMKG Stasiun Klimatologi Kalbar' }}
                                </p>
                                <p class="text-[10px] text-[#64748B]">
                                    {{ $staklimData['data_type'] ?? 'Data Blending Bulanan & Sifat Hujan' }} · {{ $staklimData['period'] ?? '2021-2025' }}
                                </p>
                            </div>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ !empty($staklimData['is_simulated']) ? 'bg-amber-100 text-amber-900 border border-amber-300' : 'bg-emerald-100 text-emerald-800 border border-emerald-200' }}">
                                {{ !empty($staklimData['is_simulated']) ? 'SIMULASI BLENDING' : 'RESMI BLENDING' }}
                            </span>
                        </div>

                        <div class="flex flex-wrap items-center gap-1.5 text-[10px] font-bold">
                            @foreach(($staklimData['stations'] ?? []) as $st)
                                <button type="button"
                                        data-staklim-station="{{ $st['key'] }}"
                                        onclick="renderStaklimChart('{{ $st['key'] }}')"
                                        class="staklim-tab-btn px-2.5 py-1 rounded-xl border border-[#C2CCDF] cursor-pointer transition-colors {{ $loop->first ? 'bg-[#1F2C5D] text-white' : 'bg-white text-[#1F2C5D] hover:bg-[#EEF2F8]' }}">
                                    {{ str_replace('Pos Hujan ', '', $st['name']) }} ({{ $st['zone_label'] }})
                                </button>
                            @endforeach
                        </div>

                        <div id="bmkg-staklim-chart" class="h-36 pt-5 px-1 pb-1 flex items-end justify-between gap-1 border-b border-[#C2CCDF]/80"></div>

                        <div class="flex flex-wrap items-center justify-between gap-2 text-[10px] text-[#475569]">
                            <div class="flex items-center gap-2.5 font-semibold">
                                <span class="flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-xs bg-red-500"></span> AN (Atas Normal)</span>
                                <span class="flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-xs bg-[#3A539F]"></span> N (Normal)</span>
                                <span class="flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-xs bg-amber-400"></span> BN (Bawah Normal)</span>
                            </div>
                            <span id="bmkg-staklim-station-code" class="font-mono text-[10px] text-[#64748B]"></span>
                        </div>

                        <p id="bmkg-staklim-detail" class="text-[10px] text-[#475569] leading-relaxed">
                            {{ $staklimData['role_note'] ?? '' }}
                        </p>
                    </div>
                @endif
            </div>
        </div>
    @endif

    <!-- 3. KONTROL STATUS SIAGA RESMI DESA -->
    <div class="bg-white border border-[#C2CCDF] rounded-3xl p-5 shadow-xs space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-[#EEF2F8]">
            <div>
                <h2 class="text-sm font-extrabold text-[#1F2C5D]">Kontrol Status Siaga Resmi Desa</h2>
                <p class="text-[11px] text-[#829FB6]">Kewenangan manual Administrator BPBD (kebijakan resmi mitigasi bencana)</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @include('components.village-search', [
                    'id' => 'bpbd-dashboard-village-search',
                    'name' => null,
                    'villages' => $villages,
                    'compact' => true,
                    'allowEmpty' => true,
                    'theme' => 'bpbd',
                    'wrapperClass' => 'w-56 sm:w-64',
                    'onSelect' => 'filterBpbdDashboardVillages',
                    'placeholder' => 'Cari desa di Kab. Sambas...',
                ])
                <a href="{{ route('bpbd.rekap.csv') }}" 
                   class="px-3.5 py-2 rounded-xl bg-[#3A539F] hover:bg-[#1F2C5D] text-white text-xs font-bold transition-all shadow-xs flex items-center gap-1.5 cursor-pointer">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                    </svg>
                    <span>Unduh Rekap Laporan (CSV)</span>
                </a>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-center text-xs border-collapse">
                <thead>
                    <tr class="bg-[#F7F9FC] border-y border-[#E2E8F0] text-[11px] font-bold text-[#64748B] text-center">
                        <th class="px-3 py-3 font-bold whitespace-nowrap text-center">Nama Desa</th>
                        <th class="px-3 py-3 font-bold whitespace-nowrap text-center">Kecamatan</th>
                        <th class="px-3 py-3 font-bold whitespace-nowrap text-center">Model ML Spasial</th>
                        <th class="px-3 py-3 font-bold whitespace-nowrap text-center" title="Arsip BPBD 2017–2025 + Kejadian Terverifikasi JageSambas">Riwayat Banjir (2017–Sekarang)</th>
                        <th class="px-3 py-3 font-bold whitespace-nowrap text-center">Status Resmi BPBD</th>
                        <th class="px-3 py-3 font-bold whitespace-nowrap text-center">Tindakan Penetapan</th>
                    </tr>
                </thead>
                <tbody id="bpbd-village-tbody" class="text-center divide-y divide-[#EEF2F8]">
                    @foreach($villages as $village)
                        @php
                            $vHist = $villageHistories[$village->id] ?? $village->combinedFloodHistory();
                            $vHistCount = (int) ($vHist['count'] ?? 0);
                            $vHistYears = is_array($vHist['years'] ?? null) ? $vHist['years'] : [];
                            $vHistLatest = $vHist['latest_year'] ?? null;
                            $vHistCat = (string) ($vHist['category_label'] ?? 'Belum tercatat');
                            $vHistSource = (string) ($vHist['source_label'] ?? 'Arsip BPBD 2017–2025');
                        @endphp
                        <tr class="bpbd-village-row align-middle hover:bg-[#F7F9FC] transition-colors"
                            data-village-id="{{ $village->id }}"
                            data-village-search="{{ strtolower('desa ' . $village->name . ' kec ' . ($village->district?->name ?? '')) }}">
                            <td class="px-3 py-3 whitespace-nowrap font-extrabold text-[#1F2C5D]">{{ $village->name }}</td>
                            <td class="px-3 py-3 whitespace-nowrap text-slate-600 font-medium">Kec. {{ $village->district?->name }}</td>
                            <td class="px-3 py-3 whitespace-nowrap">
                                <span class="text-xs font-bold {{ $village->susceptibility_level === 'tinggi' ? 'text-red-700' : ($village->susceptibility_level === 'sedang' ? 'text-amber-600' : 'text-emerald-700') }}">
                                    {{ ucfirst($village->susceptibility_level) }}
                                </span>
                            </td>
                            <td class="px-3 py-3 whitespace-nowrap">
                                @if($vHistCount > 0)
                                    <div class="flex flex-col items-center leading-tight">
                                        <span title="{{ $vHistSource }}: {{ implode(', ', $vHistYears) }}"
                                              class="text-xs font-bold text-slate-800">
                                            {{ $vHistCat }} ({{ $vHistCount }} thn)
                                        </span>
                                        @if($vHistLatest)
                                            <span class="text-[11px] text-slate-500 font-medium mt-0.5">
                                                Terakhir {{ $vHistLatest }}@if(!empty($vHist['has_live_reports'])) · <span class="text-emerald-700 font-bold">+Live</span>@endif
                                            </span>
                                        @endif
                                    </div>
                                @else
                                    <span title="Belum tercatat pada Arsip BPBD 2017–2025 maupun laporan terverifikasi JageSambas"
                                          class="text-xs font-bold text-slate-500">
                                        Belum tercatat
                                    </span>
                                @endif
                            </td>
                            <td class="px-3 py-3 whitespace-nowrap">
                                <span class="text-xs font-bold uppercase tracking-wide {{ $village->official_alert_status === 'normal' ? 'text-slate-700' : 'text-slate-900' }}">
                                    {{ $village->official_alert_status }}
                                </span>
                            </td>
                            <td class="px-3 py-3 whitespace-nowrap">
                                <form method="POST" action="{{ route('bpbd.status-siaga.update', $village) }}" class="flex items-center justify-center gap-2">
                                    @csrf
                                    @method('PATCH')
                                    <select name="official_alert_status" class="rounded-xl border border-[#C2CCDF] px-2.5 py-1.5 text-xs bg-white text-[#1F2C5D] focus:ring-2 focus:ring-[#3A539F] outline-none">
                                        @foreach(\App\Models\Village::alertStatuses() as $k => $lbl)
                                            <option value="{{ $k }}" @selected($village->official_alert_status === $k)>{{ $lbl }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="px-3 py-1.5 rounded-xl bg-[#3A539F] hover:bg-[#1F2C5D] text-white text-xs font-bold transition-all cursor-pointer">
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

@push('scripts')
@php
    $chartTrendRows = !empty($floodHistory['yearly_trend']) ? $floodHistory['yearly_trend'] : [];
    $palohChartRows = !empty($climatologyBundle['paloh']['annual_extremes']) ? $climatologyBundle['paloh']['annual_extremes'] : [];
    $staklimStations = !empty($climatologyBundle['staklim']['stations']) ? $climatologyBundle['staklim']['stations'] : [];
    $staklimProfiles = !empty($climatologyBundle['staklim']['monthly_profile']) ? $climatologyBundle['staklim']['monthly_profile'] : [];
@endphp
<script>
    const bpbdTrendRows = @json($chartTrendRows);
    const palohChartRows = @json($palohChartRows);
    const staklimStations = @json($staklimStations);
    const staklimProfiles = @json($staklimProfiles);

    function renderPalohChart(mode) {
        const container = document.getElementById('bmkg-paloh-chart');
        const detailEl = document.getElementById('bmkg-paloh-detail');
        const btnRx1 = document.getElementById('btn-paloh-rx1');
        const btnD50 = document.getElementById('btn-paloh-d50');
        if (!container || !Array.isArray(palohChartRows) || !palohChartRows.length) return;

        const isRx1 = mode === 'rx1day';
        if (btnRx1 && btnD50) {
            btnRx1.classList.toggle('bg-[#1F2C5D]', isRx1);
            btnRx1.classList.toggle('text-white', isRx1);
            btnRx1.classList.toggle('text-[#1F2C5D]', !isRx1);
            btnD50.classList.toggle('bg-[#1F2C5D]', !isRx1);
            btnD50.classList.toggle('text-white', !isRx1);
            btnD50.classList.toggle('text-[#1F2C5D]', isRx1);
        }

        const values = palohChartRows.map(r => isRx1 ? (r.rx1day_mm || 0) : (r.days_gt_50 || 0));
        const maxVal = Math.max(1, ...values);
        container.innerHTML = '';

        palohChartRows.forEach(row => {
            const val = isRx1 ? (row.rx1day_mm || 0) : (row.days_gt_50 || 0);
            const pct = val > 0 ? Math.max(10, Math.round((val / maxVal) * 100)) : 4;
            const barColor = isRx1 ? 'bg-[#3A539F] hover:bg-[#1F2C5D]' : 'bg-amber-500 hover:bg-amber-600';
            const labelVal = isRx1 ? Math.round(val) : `${val}h`;

            const col = document.createElement('button');
            col.type = 'button';
            col.className = 'flex-1 h-full flex flex-col items-center justify-end gap-1 group cursor-pointer focus:outline-none';
            col.innerHTML = `
                <span class="text-[9px] font-extrabold text-[#1F2C5D] leading-none">${labelVal}</span>
                <div class="w-full max-w-[26px] ${barColor} rounded-t-md transition-all duration-300" style="height:${pct}%"></div>
                <span class="text-[9px] font-bold text-[#64748B]">${row.year}</span>
            `;
            col.addEventListener('click', () => {
                if (!detailEl) return;
                detailEl.textContent = `Tahun ${row.year}: Rx1day ${row.rx1day_mm} mm, Rx3day ${row.rx3day_mm} mm, hari >50 mm sebanyak ${row.days_gt_50} hari (>100 mm: ${row.days_gt_100} hari, >150 mm: ${row.days_gt_150} hari).`;
            });
            container.appendChild(col);
        });
    }

    function renderStaklimChart(stationKey) {
        const container = document.getElementById('bmkg-staklim-chart');
        const detailEl = document.getElementById('bmkg-staklim-detail');
        const codeEl = document.getElementById('bmkg-staklim-station-code');
        const series = staklimProfiles[stationKey] || [];
        if (!container || !Array.isArray(series) || !series.length) return;

        document.querySelectorAll('.staklim-tab-btn').forEach(btn => {
            const active = btn.dataset.staklimStation === stationKey;
            btn.classList.toggle('bg-[#1F2C5D]', active);
            btn.classList.toggle('text-white', active);
            btn.classList.toggle('bg-white', !active);
            btn.classList.toggle('text-[#1F2C5D]', !active);
        });

        const stMeta = staklimStations.find(s => s.key === stationKey);
        if (codeEl && stMeta) {
            codeEl.textContent = `${stMeta.name} (${stMeta.code}) · ${stMeta.zone_label}`;
        }

        const maxVal = Math.max(1, ...series.map(m => m.mm || 0));
        container.innerHTML = '';

        series.forEach(m => {
            const val = m.mm || 0;
            const pct = val > 0 ? Math.max(10, Math.round((val / maxVal) * 100)) : 4;
            const sifat = String(m.sifat || 'N').toUpperCase();
            const barColor = sifat === 'AN'
                ? 'bg-red-500 hover:bg-red-600'
                : (sifat === 'BN' ? 'bg-amber-400 hover:bg-amber-500' : 'bg-[#3A539F] hover:bg-[#1F2C5D]');

            const col = document.createElement('button');
            col.type = 'button';
            col.className = 'flex-1 h-full flex flex-col items-center justify-end gap-0.5 group cursor-pointer focus:outline-none';
            col.innerHTML = `
                <span class="text-[8px] font-extrabold text-[#1F2C5D] leading-none">${Math.round(val)}</span>
                <div class="w-full max-w-[20px] ${barColor} rounded-t-md transition-all duration-300" style="height:${pct}%"></div>
                <span class="text-[9px] font-bold text-[#64748B]">${m.month}</span>
            `;
            col.addEventListener('click', () => {
                if (!detailEl) return;
                detailEl.textContent = `${stMeta ? stMeta.name : stationKey} — ${m.month}: ${val} mm · Sifat Hujan ${sifat} (BN <85%, N 85–115%, AN >115% normal BMKG).`;
            });
            container.appendChild(col);
        });
    }

    function renderFloodHistoryChart(mode) {
        const container = document.getElementById('bpbd-history-chart');
        const detailEl = document.getElementById('bpbd-history-detail');
        const btnHouses = document.getElementById('btn-hist-houses');
        const btnEvents = document.getElementById('btn-hist-events');
        if (!container || !Array.isArray(bpbdTrendRows) || !bpbdTrendRows.length) return;

        const isHouses = mode === 'houses';
        if (btnHouses && btnEvents) {
            btnHouses.classList.toggle('bg-[#1F2C5D]', isHouses);
            btnHouses.classList.toggle('text-white', isHouses);
            btnHouses.classList.toggle('text-[#1F2C5D]', !isHouses);
            btnEvents.classList.toggle('bg-[#1F2C5D]', !isHouses);
            btnEvents.classList.toggle('text-white', !isHouses);
            btnEvents.classList.toggle('text-[#1F2C5D]', isHouses);
        }

        const values = bpbdTrendRows.map(r => isHouses ? (r.houses_flooded || 0) : (r.total_flood_events || 0));
        const maxVal = Math.max(1, ...values);

        container.innerHTML = '';
        bpbdTrendRows.forEach((row) => {
            const val = isHouses ? (row.houses_flooded || 0) : (row.total_flood_events || 0);
            const pct = val > 0 ? Math.max(8, Math.round((val / maxVal) * 100)) : 2;
            const barColor = val === 0 ? 'bg-slate-200' : (isHouses ? 'bg-[#3A539F] hover:bg-[#1F2C5D]' : 'bg-amber-500 hover:bg-amber-600');
            const labelVal = isHouses ? val.toLocaleString('id-ID') : `${val}x`;

            const col = document.createElement('button');
            col.type = 'button';
            col.className = 'flex-1 h-full flex flex-col items-center justify-end gap-1 group cursor-pointer focus:outline-none';
            col.innerHTML = `
                <span class="text-[10px] font-extrabold text-[#1F2C5D] leading-none">${labelVal}</span>
                <div class="w-full max-w-[36px] ${barColor} rounded-t-lg transition-all duration-300" style="height:${pct}%"></div>
                <span class="text-[10px] font-bold text-[#64748B] group-hover:text-[#1F2C5D]">${row.year}</span>
            `;
            col.addEventListener('click', () => {
                if (!detailEl) return;
                const extra = row.affected_people ? ` · ${Number(row.affected_people).toLocaleString('id-ID')} jiwa terdampak` : '';
                detailEl.textContent = `Tahun ${row.year}: ${row.total_flood_events} kejadian banjir/bandang di ${row.districts_count} kec. (${row.villages_count} desa), ${Number(row.houses_flooded || 0).toLocaleString('id-ID')} rumah terendam, ${row.evacuees || 0} pengungsi${extra}. Penyebab: ${row.causes}.`;
            });
            container.appendChild(col);
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        renderFloodHistoryChart('houses');
        renderPalohChart('rx1day');
        if (Array.isArray(staklimStations) && staklimStations.length) {
            renderStaklimChart(staklimStations[0].key);
        }
    });

    function filterBpbdDashboardVillages(village, hidden, root, typedText) {
        const rows = document.querySelectorAll('#bpbd-village-tbody .bpbd-village-row');
        const q = (typedText || '').toLowerCase().trim();
        rows.forEach(row => {
            if (village) {
                row.classList.toggle('hidden', parseInt(row.dataset.villageId, 10) !== village.id);
            } else if (q) {
                row.classList.toggle('hidden', !(row.dataset.villageSearch || '').includes(q));
            } else {
                row.classList.remove('hidden');
            }
        });
    }
</script>
@endpush
@endsection
