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
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="text-[#829FB6] border-b border-[#C2CCDF]">
                        <th class="py-2.5 pr-4 font-bold">Nama Desa</th>
                        <th class="py-2.5 pr-4 font-bold">Kecamatan</th>
                        <th class="py-2.5 pr-4 font-bold">Model ML Spasial</th>
                        <th class="py-2.5 pr-4 font-bold">Riwayat BPBD (2017–2025)</th>
                        <th class="py-2.5 pr-4 font-bold">Status Resmi BPBD</th>
                        <th class="py-2.5 font-bold">Tindakan Penetapan</th>
                    </tr>
                </thead>
                <tbody id="bpbd-village-tbody" class="divide-y divide-[#EEF2F8]">
                    @foreach($villages as $village)
                        @php
                            $vHistCount = (int) ($village->bpbd_flood_years_count ?? 0);
                            $vHistYears = is_array($village->bpbd_flood_years_json) ? $village->bpbd_flood_years_json : [];
                        @endphp
                        <tr class="bpbd-village-row hover:bg-[#F7F9FC] transition-colors"
                            data-village-id="{{ $village->id }}"
                            data-village-search="{{ strtolower('desa ' . $village->name . ' kec ' . ($village->district?->name ?? '')) }}">
                            <td class="py-3 pr-4 font-extrabold text-[#1F2C5D]">{{ $village->name }}</td>
                            <td class="py-3 pr-4 text-slate-600 font-medium">Kec. {{ $village->district?->name }}</td>
                            <td class="py-3 pr-4">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $village->susceptibility_level === 'tinggi' ? 'bg-red-100 text-red-800' : ($village->susceptibility_level === 'sedang' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800') }}">
                                    {{ ucfirst($village->susceptibility_level) }}
                                </span>
                            </td>
                            <td class="py-3 pr-4">
                                @if($vHistCount > 0)
                                    <span title="{{ implode(', ', $vHistYears) }}"
                                          class="px-2 py-0.5 rounded-full text-[10px] font-extrabold border {{ $vHistCount >= 5 ? 'bg-red-50 text-red-800 border-red-200' : ($vHistCount >= 3 ? 'bg-amber-50 text-amber-800 border-amber-200' : 'bg-[#EEF2F8] text-[#1F2C5D] border-[#C2CCDF]') }}">
                                        {{ $vHistCount }} thn
                                    </span>
                                @else
                                    <span class="text-[#829FB6]">—</span>
                                @endif
                            </td>
                            <td class="py-3 pr-4">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider {{ $village->official_alert_status === 'awas' ? 'bg-red-100 text-red-800 border border-red-300' : ($village->official_alert_status === 'siaga' ? 'bg-amber-100 text-amber-800 border border-amber-300' : ($village->official_alert_status === 'waspada' ? 'bg-yellow-100 text-yellow-800' : 'bg-[#EEF2F8] text-[#1F2C5D] border border-[#C2CCDF]')) }}">
                                    {{ $village->official_alert_status }}
                                </span>
                            </td>
                            <td class="py-3">
                                <form method="POST" action="{{ route('bpbd.status-siaga.update', $village) }}" class="flex items-center gap-2">
                                    @csrf
                                    @method('PATCH')
                                    <select name="official_alert_status" class="rounded-xl border border-[#C2CCDF] px-2.5 py-1 text-xs bg-white text-[#1F2C5D] focus:ring-2 focus:ring-[#3A539F] outline-none">
                                        @foreach(\App\Models\Village::alertStatuses() as $k => $lbl)
                                            <option value="{{ $k }}" @selected($village->official_alert_status === $k)>{{ $lbl }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="px-3 py-1 rounded-xl bg-[#3A539F] hover:bg-[#1F2C5D] text-white text-xs font-bold transition-all cursor-pointer">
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
@endphp
<script>
    const bpbdTrendRows = @json($chartTrendRows);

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
