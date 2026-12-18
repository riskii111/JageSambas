@extends('layouts.app')

@section('title', 'Kontrol Status Siaga Resmi Desa — Admin BPBD')

@section('content')
<div class="space-y-4 w-full">

    <!-- 1. TOP HEADER BAR -->
    <header class="bg-white border border-[#E5E9F0] rounded-3xl p-3 md:py-2.5 md:px-4 shadow-sm flex items-center justify-between gap-2">
        <div class="flex items-center gap-2.5 min-w-0">
            <div class="w-8 h-8 rounded-xl bg-[#162A45] text-[#FDBA74] flex items-center justify-center font-extrabold shadow-inner shrink-0 border border-[#F26513]/40">
                <svg class="w-4 h-4 text-[#FDBA74]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                </svg>
            </div>
            <div class="min-w-0">
                <h1 class="text-sm md:text-base font-extrabold text-[#162A45] tracking-tight leading-tight truncate">Kontrol Status Siaga Resmi Desa</h1>
                <p class="text-[10px] md:text-[11px] text-[#5A6B82] font-medium leading-tight truncate">Penetapan siaga resmi, status akses jalan, dan rekap dampak banjir 193 desa Kabupaten Sambas</p>
            </div>
        </div>

        @include('components.profile-badge')
    </header>

    @php
        $foWajibPerahu = (int) ($fieldOpsSummary['wajib_perahu_count'] ?? 0);
        $foTerbatas = (int) ($fieldOpsSummary['terbatas_count'] ?? 0);
        $foImpact = $fieldOpsSummary['impact_totals'] ?? ['houses' => 0, 'kk' => 0, 'people' => 0, 'villages_reported' => 0];
    @endphp

    <!-- 2. RINGKASAN CEPAT 4 KARTU -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 items-stretch">
        <div class="bg-white border border-[#E5E9F0] rounded-2xl px-4 py-3 shadow-2xs flex items-start justify-between gap-2">
            <div class="min-w-0">
                <p class="text-[10px] font-bold uppercase tracking-wider text-[#5A6B82]">Total Wilayah</p>
                <p class="text-xl font-black text-[#162A45] mt-0.5 font-mono-num">{{ number_format($villages->count(), 0, ',', '.') }} <span class="text-xs font-bold text-[#5A6B82]">Desa</span></p>
                <p class="text-[10.5px] text-[#5A6B82] mt-0.5">{{ $districts->count() }} kecamatan terpantau</p>
            </div>
            <div class="w-8 h-8 rounded-xl bg-[#F8F9FB] border border-[#E5E9F0] text-[#162A45] flex items-center justify-center shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 21h18M5 21V7l8-4v18m6 0V11l-6-3"/>
                </svg>
            </div>
        </div>

        <div class="bg-white border border-[#E5E9F0] rounded-2xl px-4 py-3 shadow-2xs flex items-start justify-between gap-2">
            <div class="min-w-0">
                <p class="text-[10px] font-bold uppercase tracking-wider text-[#5A6B82]">Status Siaga Aktif</p>
                <p class="text-xl font-black text-[#EA580C] mt-0.5 font-mono-num">{{ $statusCounts['attention'] ?? 0 }} <span class="text-xs font-bold text-[#5A6B82]">Desa</span></p>
                <p class="text-[10.5px] text-[#5A6B82] mt-0.5">Awas {{ $statusCounts['awas'] ?? 0 }} · Siaga {{ $statusCounts['siaga'] ?? 0 }} · Waspada {{ $statusCounts['waspada'] ?? 0 }}</p>
            </div>
            <div class="w-8 h-8 rounded-xl bg-[#FFF3E8] border border-[#FDBA74]/70 text-[#EA580C] flex items-center justify-center shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
            </div>
        </div>

        <div class="bg-white border border-[#E5E9F0] rounded-2xl px-4 py-3 shadow-2xs flex items-start justify-between gap-2">
            <div class="min-w-0">
                <p class="text-[10px] font-bold uppercase tracking-wider text-[#5A6B82]">Akses Terkendala</p>
                <p class="text-xl font-black text-[#162A45] mt-0.5 font-mono-num">{{ $foWajibPerahu + $foTerbatas }} <span class="text-xs font-bold text-[#5A6B82]">Desa</span></p>
                <p class="text-[10.5px] text-[#5A6B82] mt-0.5">Terbatas {{ $foTerbatas }} · Wajib Perahu {{ $foWajibPerahu }}</p>
            </div>
            <div class="w-8 h-8 rounded-xl bg-amber-50 border border-amber-200 text-amber-700 flex items-center justify-center shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                </svg>
            </div>
        </div>

        <div class="bg-white border border-[#E5E9F0] rounded-2xl px-4 py-3 shadow-2xs flex items-start justify-between gap-2">
            <div class="min-w-0">
                <p class="text-[10px] font-bold uppercase tracking-wider text-[#5A6B82]">Dampak Aktif</p>
                <p class="text-xl font-black text-[#162A45] mt-0.5 font-mono-num">{{ number_format((int) $foImpact['houses'], 0, ',', '.') }} <span class="text-xs font-bold text-[#5A6B82]">Rmh</span></p>
                <p class="text-[10.5px] text-[#5A6B82] mt-0.5">{{ number_format((int) $foImpact['kk'], 0, ',', '.') }} KK · {{ number_format((int) $foImpact['people'], 0, ',', '.') }} Jiwa</p>
            </div>
            <div class="w-8 h-8 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 flex items-center justify-center shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                </svg>
            </div>
        </div>
    </div>

    <!-- 3. TABEL KONTROL STATUS SIAGA RESMI DESA -->
    <div id="bpbd-kontrol-desa" class="bg-white border border-[#E5E9F0] rounded-3xl p-4 sm:p-5 shadow-xs space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-[#EEF2F6]">
            <div>
                <h2 class="text-sm font-extrabold text-[#162A45]">Daftar Kontrol 193 Desa</h2>
                <p class="text-[11px] text-[#5A6B82]">Kewenangan manual Administrator BPBD · ubah dropdown lalu klik Simpan di ujung kanan baris</p>
            </div>
            <div class="w-full sm:w-auto grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2 shrink-0">
                <a href="{{ route('bpbd.rekap.csv') }}"
                   class="h-9 px-3.5 rounded-xl bg-[#162A45] hover:bg-[#1E3A5F] text-white text-xs font-bold transition-all shadow-xs inline-flex items-center justify-center gap-1.5 cursor-pointer whitespace-nowrap">
                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                    </svg>
                    <span>Unduh CSV</span>
                </a>
                <a href="{{ route('bpbd.rekap.excel') }}"
                   class="h-9 px-3.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-extrabold transition-all shadow-xs inline-flex items-center justify-center gap-1.5 cursor-pointer whitespace-nowrap">
                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    <span>Unduh Excel (.xlsx)</span>
                </a>
            </div>
        </div>

        <!-- Toolbar Filter -->
        <div class="bg-[#F8F9FB] border border-[#E5E9F0] rounded-2xl p-2.5 grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2">
            <select id="bpbd-status-filter" onchange="applyBpbdVillageFilters(true)"
                    class="w-full sm:w-auto h-9 rounded-xl border border-[#DCE3EC] px-2.5 sm:px-3 text-xs bg-white text-[#162A45] font-semibold focus:ring-2 focus:ring-[#1E3A5F]/20 focus:border-[#162A45] outline-none">
                <option value="">Semua Status Siaga</option>
                <option value="attention">Perlu Perhatian (Waspada/Siaga/Awas)</option>
                <option value="awas">Awas</option>
                <option value="siaga">Siaga</option>
                <option value="waspada">Waspada</option>
                <option value="normal">Normal</option>
            </select>
            <select id="bpbd-district-filter" onchange="applyBpbdVillageFilters(true)"
                    class="w-full sm:w-auto h-9 rounded-xl border border-[#DCE3EC] px-2.5 sm:px-3 text-xs bg-white text-[#162A45] font-semibold focus:ring-2 focus:ring-[#1E3A5F]/20 focus:border-[#162A45] outline-none">
                <option value="">Semua Kecamatan</option>
                @foreach($districts as $dist)
                    <option value="{{ $dist->id }}">Kec. {{ $dist->name }}</option>
                @endforeach
            </select>
            @include('components.village-search', [
                'id' => 'bpbd-kontrol-village-search',
                'name' => null,
                'villages' => $villages,
                'compact' => true,
                'allowEmpty' => true,
                'theme' => 'bpbd',
                'wrapperClass' => 'col-span-2 sm:col-span-1 flex-1 sm:min-w-[210px] sm:max-w-sm',
                'inputClass' => 'h-9 !bg-white',
                'onSelect' => 'filterBpbdDashboardVillages',
                'placeholder' => 'Cari desa di Kab. Sambas...',
            ])
        </div>

        @php
            $kontrolVillageRows = $villages->map(function ($village) use ($villageHistories, $activeImpactsByVillage) {
                $vHist = $villageHistories[$village->id] ?? $village->combinedFloodHistory();
                $vHistYears = is_array($vHist['years'] ?? null) ? $vHist['years'] : [];
                $vActiveImpact = $activeImpactsByVillage[$village->id] ?? null;
                $distName = (string) ($village->district?->name ?? 'Sambas');

                return [
                    'id' => (int) $village->id,
                    'name' => (string) $village->name,
                    'district_id' => (int) $village->district_id,
                    'district_name' => $distName,
                    'search' => strtolower('desa ' . $village->name . ' kec ' . ($village->district?->name ?? '')),
                    'susceptibility' => (string) ($village->susceptibility_level ?? 'rendah'),
                    'alert_status' => (string) ($village->official_alert_status ?: 'normal'),
                    'road_access' => (string) ($village->road_access_status ?: 'lancar'),
                    'vulnerable_count' => (int) $village->totalVulnerableCount(),
                    'vulnerable_elderly' => (int) ($village->vulnerable_elderly_count ?? 0),
                    'vulnerable_toddlers' => (int) ($village->vulnerable_toddlers_count ?? 0),
                    'vulnerable_pregnant' => (int) ($village->vulnerable_pregnant_count ?? 0),
                    'vulnerable_disabled' => (int) ($village->vulnerable_disabled_count ?? 0),
                    'hist_count' => (int) ($vHist['count'] ?? 0),
                    'hist_cat' => (string) ($vHist['category_label'] ?? 'Belum tercatat'),
                    'hist_latest' => $vHist['latest_year'] ?? null,
                    'hist_source' => (string) ($vHist['source_label'] ?? 'Arsip BPBD 2017–2025'),
                    'hist_years' => implode(', ', $vHistYears),
                    'has_live_reports' => !empty($vHist['has_live_reports']),
                    'has_impact' => $village->hasReportedFloodImpact(),
                    'houses' => (int) ($village->affected_houses_count ?? 0),
                    'kk' => (int) ($village->affected_kk_count ?? 0),
                    'people' => (int) ($village->affected_people_count ?? 0),
                    'evacuees' => (int) ($vActiveImpact?->evacuees_count ?? 0),
                    'impact_date' => $vActiveImpact?->impact_date?->format('Y-m-d') ?? now('Asia/Jakarta')->toDateString(),
                    'impact_notes' => (string) ($vActiveImpact?->notes ?? ''),
                    'alert_url' => route('bpbd.status-siaga.update', $village),
                    'road_url' => route('bpbd.akses-jalan.update', $village),
                    'impact_url' => route('bpbd.dampak-banjir.update', $village),
                ];
            })->values()->all();
        @endphp

        <div class="overflow-x-auto">
            <table class="w-full text-left text-[11px] xl:text-xs border-collapse">
                <thead>
                    <tr class="bg-[#F8F9FB] border-y border-[#E5E9F0] text-[10.5px] uppercase tracking-wider font-bold text-[#5A6B82]">
                        <th class="pl-4 pr-2.5 py-2.5 font-bold whitespace-nowrap">Desa &amp; Kecamatan</th>
                        <th class="px-2.5 py-2.5 font-bold whitespace-nowrap" title="Kerawanan Model ML Spasial + Riwayat Banjir (2017–Sekarang)">ML &amp; Riwayat</th>
                        <th class="px-2.5 py-2.5 font-bold whitespace-nowrap text-center">Status</th>
                        <th class="px-2.5 py-2.5 font-bold whitespace-nowrap w-[164px]">Penetapan Siaga</th>
                        <th class="px-2.5 py-2.5 font-bold whitespace-nowrap w-[156px]">Akses Jalan</th>
                        <th class="pl-2.5 pr-4 py-2.5 font-bold whitespace-nowrap text-left w-[205px]">Dampak &amp; Aksi</th>
                    </tr>
                </thead>
                <tbody id="bpbd-village-tbody" class="divide-y divide-[#EEF2F6]">
                    @foreach($villages->take(15) as $village)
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
                            $vAlertPillClass = match ($village->official_alert_status) {
                                'awas' => 'bg-red-50 text-red-700 border-red-200',
                                'siaga' => 'bg-[#FFF3E8] text-[#C2410C] border-[#FDBA74]/80',
                                'waspada' => 'bg-amber-50 text-amber-800 border-amber-200',
                                default => 'bg-slate-100 text-slate-600 border-slate-200',
                            };
                        @endphp
                        <tr class="bpbd-village-row align-middle hover:bg-[#F8F9FB] transition-colors"
                            data-village-id="{{ $village->id }}"
                            data-village-name="{{ $village->name }}"
                            data-district-id="{{ $village->district_id }}"
                            data-alert-status="{{ $village->official_alert_status }}"
                            data-alert-url="{{ route('bpbd.status-siaga.update', $village) }}"
                            data-road-url="{{ route('bpbd.akses-jalan.update', $village) }}"
                            data-village-search="{{ strtolower('desa ' . $village->name . ' kec ' . ($village->district?->name ?? '')) }}">
                            <td class="pl-4 pr-2.5 py-2.5 text-left">
                                <div class="font-extrabold text-[#162A45] leading-snug">{{ $village->name }}</div>
                                <div class="text-[10.5px] text-[#5A6B82] font-medium leading-tight mt-0.5">Kec. {{ $village->district?->name }}</div>
                                @if(($village->road_access_status ?? 'lancar') !== 'lancar')
                                    <div class="flex flex-wrap items-center gap-1 mt-1">
                                        @if(($village->road_access_status ?? 'lancar') === 'wajib_perahu')
                                            <span class="px-1.5 py-0.5 rounded bg-red-50 border border-red-200 text-red-700 text-[9px] font-extrabold">Wajib Perahu</span>
                                        @elseif(($village->road_access_status ?? 'lancar') === 'terbatas')
                                            <span class="px-1.5 py-0.5 rounded bg-amber-50 border border-amber-200 text-amber-800 text-[9px] font-extrabold">Akses Terbatas</span>
                                        @endif
                                    </div>
                                @endif
                                @if($village->totalVulnerableCount() > 0)
                                    @php
                                        $ssrVulnParts = [];
                                        if ((int) ($village->vulnerable_elderly_count ?? 0) > 0) $ssrVulnParts[] = 'Lansia ' . (int) $village->vulnerable_elderly_count;
                                        if ((int) ($village->vulnerable_toddlers_count ?? 0) > 0) $ssrVulnParts[] = 'Balita ' . (int) $village->vulnerable_toddlers_count;
                                        if ((int) ($village->vulnerable_pregnant_count ?? 0) > 0) $ssrVulnParts[] = 'Bumil ' . (int) $village->vulnerable_pregnant_count;
                                        if ((int) ($village->vulnerable_disabled_count ?? 0) > 0) $ssrVulnParts[] = 'Disabilitas ' . (int) $village->vulnerable_disabled_count;
                                    @endphp
                                    <div class="text-[10px] font-semibold text-[#5A6B82] mt-1 leading-snug">
                                        {{ implode(' · ', $ssrVulnParts) }}
                                    </div>
                                @endif
                            </td>
                            <td class="px-2.5 py-2.5 whitespace-nowrap">
                                <div class="flex items-center gap-1.5 leading-tight">
                                    <span class="font-extrabold {{ $village->susceptibility_level === 'tinggi' ? 'text-red-700' : ($village->susceptibility_level === 'sedang' ? 'text-amber-600' : 'text-emerald-700') }}">
                                        {{ ucfirst($village->susceptibility_level) }}
                                    </span>
                                    <span class="text-slate-300">·</span>
                                    @if($vHistCount > 0)
                                        <span title="{{ $vHistSource }}: {{ implode(', ', $vHistYears) }}" class="font-bold text-slate-800">
                                            {{ $vHistCat }} ({{ $vHistCount }} thn)
                                        </span>
                                    @else
                                        <span title="Belum tercatat pada Arsip BPBD 2017–2025 maupun laporan terverifikasi JageSambas" class="font-medium text-slate-500">
                                            Belum tercatat
                                        </span>
                                    @endif
                                </div>
                                @if($vHistCount > 0 && $vHistLatest)
                                    <div class="text-[10px] text-slate-500 font-medium mt-0.5">
                                        Terakhir {{ $vHistLatest }}@if(!empty($vHist['has_live_reports'])) · <span class="text-emerald-700 font-bold">+Live</span>@endif
                                    </div>
                                @endif
                            </td>
                            <td class="px-2.5 py-2.5 whitespace-nowrap text-center">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md border text-[10px] font-extrabold uppercase tracking-wide {{ $vAlertPillClass }}">
                                    {{ $village->official_alert_status }}
                                </span>
                            </td>
                            <td class="px-2.5 py-2.5 whitespace-nowrap">
                                <select name="official_alert_status"
                                        data-bpbd-alert-select
                                        data-initial="{{ $village->official_alert_status }}"
                                        onchange="syncBpbdVillageRowSave(this)"
                                        aria-label="Penetapan Siaga Desa {{ $village->name }}"
                                        class="w-[144px] h-8 rounded-lg border border-[#DCE3EC] px-2 text-[11px] bg-white text-[#162A45] font-semibold focus:ring-2 focus:ring-[#1E3A5F]/20 focus:border-[#162A45] outline-none transition-colors">
                                    @foreach(\App\Models\Village::alertStatuses() as $k => $lbl)
                                        <option value="{{ $k }}" @selected($village->official_alert_status === $k)>{{ $lbl }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="px-2.5 py-2.5 whitespace-nowrap">
                                <select name="road_access_status"
                                        data-bpbd-road-select
                                        data-initial="{{ $village->road_access_status ?: 'lancar' }}"
                                        onchange="syncBpbdVillageRowSave(this)"
                                        aria-label="Akses Jalan Desa {{ $village->name }}"
                                        class="w-[136px] h-8 rounded-lg border border-[#DCE3EC] px-2 text-[11px] bg-white text-[#162A45] font-semibold focus:ring-2 focus:ring-[#1E3A5F]/20 focus:border-[#162A45] outline-none transition-colors">
                                    @foreach(\App\Models\Village::roadAccessStatuses() as $rKey => $rLbl)
                                        <option value="{{ $rKey }}" @selected(($village->road_access_status ?: 'lancar') === $rKey)>{{ $rLbl }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="pl-2.5 pr-4 py-2.5 whitespace-nowrap text-left">
                                <div class="inline-flex items-center justify-start gap-1.5">
                                    <button type="button"
                                            onclick="openBpbdImpactModalById({{ $village->id }})"
                                            class="h-8 inline-flex items-center justify-center gap-1.5 px-2.5 rounded-lg border text-[11px] font-bold transition-colors cursor-pointer whitespace-nowrap {{ $village->hasReportedFloodImpact() ? 'bg-[#FFF3E8] border-[#FDBA74]/80 text-[#C2410C] hover:bg-[#F26513] hover:text-white' : 'bg-[#F8F9FB] border-[#DCE3EC] text-[#162A45] hover:border-[#F26513] hover:bg-[#FFF7F2] hover:text-[#EA580C]' }}"
                                            aria-label="Edit rekap dampak Desa {{ $village->name }}">
                                        @if($village->hasReportedFloodImpact())
                                            <span>{{ (int) $village->affected_houses_count }} Rmh · {{ (int) $village->affected_kk_count }} KK</span>
                                            <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                            </svg>
                                        @else
                                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-3-3v6m-7 5h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                            </svg>
                                            <span>Input Dampak</span>
                                        @endif
                                    </button>
                                    <button type="button"
                                            data-bpbd-row-save
                                            disabled
                                            onclick="handleBpbdRowSave(this)"
                                            title="Ubah Penetapan Siaga atau Akses Jalan untuk mengaktifkan Simpan"
                                            class="h-8 px-3 rounded-lg border text-[11px] font-bold transition-all shrink-0 bg-white border-[#DCE3EC] text-[#94A3B8] cursor-not-allowed">
                                        Simpan
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pt-2.5 border-t border-[#F5F7FA] text-xs">
            <span id="bpbd-village-pagination-info" class="text-[#5A6B82] font-medium text-center sm:text-left"></span>
            <div class="grid grid-cols-2 sm:flex items-center gap-2 sm:gap-1.5 w-full sm:w-auto">
                <button type="button" id="bpbd-village-prev" onclick="changeBpbdVillagePage(-1)"
                        class="w-full sm:w-auto text-center px-3 py-1.5 sm:py-1 rounded-xl border border-[#E5E9F0] bg-white hover:bg-[#F5F7FA] text-[#162A45] font-bold focus:outline-none focus-visible:ring-2 focus-visible:ring-[#F26513]/40 disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer">
                    Sebelumnya
                </button>
                <button type="button" id="bpbd-village-next" onclick="changeBpbdVillagePage(1)"
                        class="w-full sm:w-auto text-center px-3 py-1.5 sm:py-1 rounded-xl border border-[#E5E9F0] bg-white hover:bg-[#F5F7FA] text-[#162A45] font-bold focus:outline-none focus-visible:ring-2 focus-visible:ring-[#F26513]/40 disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer">
                    Berikutnya
                </button>
            </div>
        </div>
    </div>

</div>

@push('modals')
<!-- MODAL KONFIRMASI ESKALASI SIAGA / AWAS -->
<div id="bpbd-alert-confirm-modal" onclick="if (event.target === this) closeBpbdAlertConfirmModal()"
     style="z-index: 95;"
     class="hidden fixed inset-0 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white border border-[#E5E9F0] rounded-3xl shadow-2xl w-full max-w-md p-5 md:p-6 space-y-4">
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
     style="z-index: 95;"
     class="hidden fixed inset-0 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
    <form id="bpbd-impact-form" method="POST" action=""
          class="bg-white border border-[#E5E9F0] rounded-3xl shadow-2xl w-full max-w-md max-h-[90vh] overflow-y-auto p-5 md:p-6 space-y-4">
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

        @if($errors->any())
            <div class="rounded-2xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs text-red-700 space-y-1">
                <p class="font-extrabold">Gagal menyimpan rekap dampak:</p>
                <ul class="list-disc pl-4 space-y-0.5 font-medium">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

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

        <div class="rounded-2xl border border-[#E5E9F0] bg-[#F8F9FB] p-3 space-y-2">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-extrabold text-[#162A45]">Kelompok Rentan Desa (Non-PII)</span>
                <span class="text-[10px] text-[#5A6B82]">Prioritas evakuasi</span>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                <div>
                    <label for="bpbd-impact-elderly" class="block text-[10.5px] font-bold text-[#162A45] mb-1">Lansia</label>
                    <input type="number" id="bpbd-impact-elderly" name="vulnerable_elderly_count" min="0" max="50000" step="1" inputmode="numeric" onfocus="this.select()" value="0"
                           class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-white px-2.5 text-xs font-bold font-mono-num text-[#162A45] focus:border-[#F26513] outline-none">
                </div>
                <div>
                    <label for="bpbd-impact-toddlers" class="block text-[10.5px] font-bold text-[#162A45] mb-1">Balita</label>
                    <input type="number" id="bpbd-impact-toddlers" name="vulnerable_toddlers_count" min="0" max="50000" step="1" inputmode="numeric" onfocus="this.select()" value="0"
                           class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-white px-2.5 text-xs font-bold font-mono-num text-[#162A45] focus:border-[#F26513] outline-none">
                </div>
                <div>
                    <label for="bpbd-impact-pregnant" class="block text-[10.5px] font-bold text-[#162A45] mb-1">Ibu Hamil</label>
                    <input type="number" id="bpbd-impact-pregnant" name="vulnerable_pregnant_count" min="0" max="50000" step="1" inputmode="numeric" onfocus="this.select()" value="0"
                           class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-white px-2.5 text-xs font-bold font-mono-num text-[#162A45] focus:border-[#F26513] outline-none">
                </div>
                <div>
                    <label for="bpbd-impact-disabled" class="block text-[10.5px] font-bold text-[#162A45] mb-1">Disabilitas</label>
                    <input type="number" id="bpbd-impact-disabled" name="vulnerable_disabled_count" min="0" max="50000" step="1" inputmode="numeric" onfocus="this.select()" value="0"
                           class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-white px-2.5 text-xs font-bold font-mono-num text-[#162A45] focus:border-[#F26513] outline-none">
                </div>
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
<script>
    const bpbdVillageCatalog = @json($kontrolVillageRows);
    const bpbdAlertStatuses = @json(\App\Models\Village::alertStatuses());
    const bpbdRoadStatuses = @json(\App\Models\Village::roadAccessStatuses());
    const bpbdVillageById = new Map(bpbdVillageCatalog.map(v => [Number(v.id), v]));

    let bpbdVillageSearchState = { villageId: null, query: '' };
    let bpbdVillagePage = 1;
    const bpbdVillagePageSize = 15;

    function escBpbdHtml(str) {
        return String(str ?? '').replace(/[&<>"']/g, (ch) => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
        }[ch]));
    }

    function renderBpbdVillageRowHtml(v) {
        const alertPillCls = v.alert_status === 'awas'
            ? 'bg-red-50 text-red-700 border-red-200'
            : (v.alert_status === 'siaga'
                ? 'bg-[#FFF3E8] text-[#C2410C] border-[#FDBA74]/80'
                : (v.alert_status === 'waspada'
                    ? 'bg-amber-50 text-amber-800 border-amber-200'
                    : 'bg-slate-100 text-slate-600 border-slate-200'));

        const suscCls = v.susceptibility === 'tinggi'
            ? 'text-red-700'
            : (v.susceptibility === 'sedang' ? 'text-amber-600' : 'text-emerald-700');
        const suscLabel = v.susceptibility ? (v.susceptibility.charAt(0).toUpperCase() + v.susceptibility.slice(1)) : 'Rendah';

        let accessChips = '';
        if (v.road_access !== 'lancar') {
            let parts = [];
            if (v.road_access === 'wajib_perahu') {
                parts.push('<span class="px-1.5 py-0.5 rounded bg-red-50 border border-red-200 text-red-700 text-[9px] font-extrabold">Wajib Perahu</span>');
            } else if (v.road_access === 'terbatas') {
                parts.push('<span class="px-1.5 py-0.5 rounded bg-amber-50 border border-amber-200 text-amber-800 text-[9px] font-extrabold">Akses Terbatas</span>');
            }
            accessChips += `<div class="flex flex-wrap items-center gap-1 mt-1">${parts.join('')}</div>`;
        }
        if (v.vulnerable_count > 0) {
            const vulnBreakdown = [];
            if (Number(v.vulnerable_elderly) > 0) vulnBreakdown.push(`Lansia ${Number(v.vulnerable_elderly)}`);
            if (Number(v.vulnerable_toddlers) > 0) vulnBreakdown.push(`Balita ${Number(v.vulnerable_toddlers)}`);
            if (Number(v.vulnerable_pregnant) > 0) vulnBreakdown.push(`Bumil ${Number(v.vulnerable_pregnant)}`);
            if (Number(v.vulnerable_disabled) > 0) vulnBreakdown.push(`Disabilitas ${Number(v.vulnerable_disabled)}`);
            if (vulnBreakdown.length > 0) {
                accessChips += `<div class="text-[10px] font-semibold text-[#5A6B82] mt-1 leading-snug">${vulnBreakdown.join(' · ')}</div>`;
            }
        }

        const histTextHtml = v.hist_count > 0
            ? `<span title="${escBpbdHtml(v.hist_source)}: ${escBpbdHtml(v.hist_years)}" class="font-bold text-slate-800">${escBpbdHtml(v.hist_cat)} (${Number(v.hist_count)} thn)</span>`
            : `<span title="Belum tercatat pada Arsip BPBD 2017–2025 maupun laporan terverifikasi JageSambas" class="font-medium text-slate-500">Belum tercatat</span>`;

        const histLatestHtml = (v.hist_count > 0 && v.hist_latest)
            ? `<div class="text-[10px] text-slate-500 font-medium mt-0.5">Terakhir ${escBpbdHtml(v.hist_latest)}${v.has_live_reports ? ' · <span class="text-emerald-700 font-bold">+Live</span>' : ''}</div>`
            : '';

        const alertOptions = Object.entries(bpbdAlertStatuses).map(([k, lbl]) =>
            `<option value="${escBpbdHtml(k)}"${v.alert_status === k ? ' selected' : ''}>${escBpbdHtml(lbl)}</option>`
        ).join('');

        const roadOptions = Object.entries(bpbdRoadStatuses).map(([k, lbl]) =>
            `<option value="${escBpbdHtml(k)}"${v.road_access === k ? ' selected' : ''}>${escBpbdHtml(lbl)}</option>`
        ).join('');

        const impactBtnCls = v.has_impact
            ? 'bg-[#FFF3E8] border-[#FDBA74]/80 text-[#C2410C] hover:bg-[#F26513] hover:text-white'
            : 'bg-[#F8F9FB] border-[#DCE3EC] text-[#162A45] hover:border-[#F26513] hover:bg-[#FFF7F2] hover:text-[#EA580C]';

        const impactBtnInner = v.has_impact
            ? `<span>${Number(v.houses)} Rmh · ${Number(v.kk)} KK</span><svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>`
            : `<svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-3-3v6m-7 5h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg><span>Input Dampak</span>`;

        return `
            <tr class="bpbd-village-row align-middle hover:bg-[#F8F9FB] transition-colors"
                data-village-id="${Number(v.id)}"
                data-village-name="${escBpbdHtml(v.name)}"
                data-district-id="${Number(v.district_id)}"
                data-alert-status="${escBpbdHtml(v.alert_status)}"
                data-alert-url="${escBpbdHtml(v.alert_url)}"
                data-road-url="${escBpbdHtml(v.road_url)}"
                data-village-search="${escBpbdHtml(v.search)}">
                <td class="pl-4 pr-2.5 py-2.5 text-left">
                    <div class="font-extrabold text-[#162A45] leading-snug">${escBpbdHtml(v.name)}</div>
                    <div class="text-[10.5px] text-[#5A6B82] font-medium leading-tight mt-0.5">Kec. ${escBpbdHtml(v.district_name)}</div>
                    ${accessChips}
                </td>
                <td class="px-2.5 py-2.5 whitespace-nowrap">
                    <div class="flex items-center gap-1.5 leading-tight">
                        <span class="font-extrabold ${suscCls}">${escBpbdHtml(suscLabel)}</span>
                        <span class="text-slate-300">·</span>
                        ${histTextHtml}
                    </div>
                    ${histLatestHtml}
                </td>
                <td class="px-2.5 py-2.5 whitespace-nowrap text-center">
                    <span class="inline-flex items-center px-2 py-0.5 rounded-md border text-[10px] font-extrabold uppercase tracking-wide ${alertPillCls}">
                        ${escBpbdHtml(v.alert_status)}
                    </span>
                </td>
                <td class="px-2.5 py-2.5 whitespace-nowrap">
                    <select name="official_alert_status"
                            data-bpbd-alert-select
                            data-initial="${escBpbdHtml(v.alert_status)}"
                            onchange="syncBpbdVillageRowSave(this)"
                            aria-label="Penetapan Siaga Desa ${escBpbdHtml(v.name)}"
                            class="w-[144px] h-8 rounded-lg border border-[#DCE3EC] px-2 text-[11px] bg-white text-[#162A45] font-semibold focus:ring-2 focus:ring-[#1E3A5F]/20 focus:border-[#162A45] outline-none transition-colors">
                        ${alertOptions}
                    </select>
                </td>
                <td class="px-2.5 py-2.5 whitespace-nowrap">
                    <select name="road_access_status"
                            data-bpbd-road-select
                            data-initial="${escBpbdHtml(v.road_access)}"
                            onchange="syncBpbdVillageRowSave(this)"
                            aria-label="Akses Jalan Desa ${escBpbdHtml(v.name)}"
                            class="w-[136px] h-8 rounded-lg border border-[#DCE3EC] px-2 text-[11px] bg-white text-[#162A45] font-semibold focus:ring-2 focus:ring-[#1E3A5F]/20 focus:border-[#162A45] outline-none transition-colors">
                        ${roadOptions}
                    </select>
                </td>
                <td class="pl-2.5 pr-4 py-2.5 whitespace-nowrap text-left">
                    <div class="inline-flex items-center justify-start gap-1.5">
                        <button type="button"
                                onclick="openBpbdImpactModalById(${Number(v.id)})"
                                class="h-8 inline-flex items-center justify-center gap-1.5 px-2.5 rounded-lg border text-[11px] font-bold transition-colors cursor-pointer whitespace-nowrap ${impactBtnCls}"
                                aria-label="Edit rekap dampak Desa ${escBpbdHtml(v.name)}">
                            ${impactBtnInner}
                        </button>
                        <button type="button"
                                data-bpbd-row-save
                                disabled
                                onclick="handleBpbdRowSave(this)"
                                title="Ubah Penetapan Siaga atau Akses Jalan untuk mengaktifkan Simpan"
                                class="h-8 px-3 rounded-lg border text-[11px] font-bold transition-all shrink-0 bg-white border-[#DCE3EC] text-[#94A3B8] cursor-not-allowed">
                            Simpan
                        </button>
                    </div>
                </td>
            </tr>
        `;
    }

    function applyBpbdVillageFilters(resetPage = false) {
        if (resetPage) bpbdVillagePage = 1;
        const tbody = document.getElementById('bpbd-village-tbody');
        const statusFilter = document.getElementById('bpbd-status-filter')?.value || '';
        const districtFilter = document.getElementById('bpbd-district-filter')?.value || '';

        const matched = bpbdVillageCatalog.filter(v => {
            if (bpbdVillageSearchState.villageId !== null) {
                if (Number(v.id) !== Number(bpbdVillageSearchState.villageId)) return false;
            } else if (bpbdVillageSearchState.query) {
                if (!(v.search || '').includes(bpbdVillageSearchState.query)) return false;
            }

            if (districtFilter && String(v.district_id) !== String(districtFilter)) {
                return false;
            }

            const st = v.alert_status || 'normal';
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
        const pageItems = matched.slice(start, end);

        if (tbody) {
            tbody.innerHTML = pageItems.length > 0
                ? pageItems.map(renderBpbdVillageRowHtml).join('')
                : `<tr><td colspan="6" class="px-4 py-8 text-center text-xs font-medium text-[#5A6B82]">Tidak ada desa yang sesuai filter.</td></tr>`;
        }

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

    function openBpbdImpactModalById(villageId) {
        const v = bpbdVillageById.get(Number(villageId));
        if (!v) return;
        openBpbdImpactModal(
            v.impact_url,
            v.name,
            v.district_name || 'Sambas',
            v.houses,
            v.kk,
            v.people,
            v.impact_date,
            v.evacuees,
            'aktif',
            v.impact_notes,
            {
                elderly: v.vulnerable_elderly,
                toddlers: v.vulnerable_toddlers,
                pregnant: v.vulnerable_pregnant,
                disabled: v.vulnerable_disabled,
            }
        );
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

    const BPBD_CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.content || @json(csrf_token());
    let pendingBpbdRowSaveBtn = null;

    function getBpbdRowState(el) {
        const row = el?.closest('tr.bpbd-village-row');
        if (!row) return null;
        const alertSelect = row.querySelector('[data-bpbd-alert-select]');
        const roadSelect = row.querySelector('[data-bpbd-road-select]');
        const saveBtn = row.querySelector('[data-bpbd-row-save]');
        if (!alertSelect || !roadSelect || !saveBtn) return null;

        const initialAlert = (alertSelect.dataset.initial || 'normal').toLowerCase();
        const nextAlert = (alertSelect.value || 'normal').toLowerCase();
        const initialRoad = (roadSelect.dataset.initial || 'lancar').toLowerCase();
        const nextRoad = (roadSelect.value || 'lancar').toLowerCase();

        return {
            row,
            alertSelect,
            roadSelect,
            saveBtn,
            initialAlert,
            nextAlert,
            initialRoad,
            nextRoad,
            alertChanged: nextAlert !== initialAlert,
            roadChanged: nextRoad !== initialRoad,
        };
    }

    function syncBpbdVillageRowSave(el) {
        const state = getBpbdRowState(el);
        if (!state) return;

        const { alertSelect, roadSelect, saveBtn, alertChanged, roadChanged, nextAlert } = state;
        const isDirty = alertChanged || roadChanged;
        const isEscalation = alertChanged && (nextAlert === 'siaga' || nextAlert === 'awas');

        alertSelect.classList.toggle('border-[#F26513]', alertChanged);
        alertSelect.classList.toggle('ring-1', alertChanged);
        alertSelect.classList.toggle('ring-[#F26513]/25', alertChanged);
        alertSelect.classList.toggle('border-[#DCE3EC]', !alertChanged);

        roadSelect.classList.toggle('border-[#F26513]', roadChanged);
        roadSelect.classList.toggle('ring-1', roadChanged);
        roadSelect.classList.toggle('ring-[#F26513]/25', roadChanged);
        roadSelect.classList.toggle('border-[#DCE3EC]', !roadChanged);

        saveBtn.disabled = !isDirty;
        saveBtn.classList.remove(
            'bg-white', 'border-[#DCE3EC]', 'text-[#94A3B8]', 'cursor-not-allowed',
            'bg-[#162A45]', 'hover:bg-[#1E3A5F]', 'border-[#162A45]',
            'bg-[#F26513]', 'hover:bg-[#D9530A]', 'border-[#F26513]',
            'text-white', 'cursor-pointer', 'shadow-xs'
        );

        if (!isDirty) {
            saveBtn.classList.add('bg-white', 'border-[#DCE3EC]', 'text-[#94A3B8]', 'cursor-not-allowed');
            saveBtn.title = 'Ubah Penetapan Siaga atau Akses Jalan untuk mengaktifkan Simpan';
            return;
        }

        if (isEscalation) {
            saveBtn.classList.add('bg-[#F26513]', 'hover:bg-[#D9530A]', 'border-[#F26513]', 'text-white', 'cursor-pointer', 'shadow-xs');
            saveBtn.title = 'Simpan perubahan (memerlukan konfirmasi kenaikan status Siaga/Awas)';
        } else {
            saveBtn.classList.add('bg-[#162A45]', 'hover:bg-[#1E3A5F]', 'border-[#162A45]', 'text-white', 'cursor-pointer', 'shadow-xs');
            saveBtn.title = 'Simpan perubahan Penetapan Siaga / Akses Jalan';
        }
    }

    function submitBpbdHiddenPatchForm(actionUrl, fieldName, fieldValue) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = actionUrl;
        form.className = 'hidden';

        [
            ['_token', BPBD_CSRF_TOKEN],
            ['_method', 'PATCH'],
            [fieldName, fieldValue],
        ].forEach(([name, value]) => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = name;
            input.value = value;
            form.appendChild(input);
        });

        document.body.appendChild(form);
        form.submit();
    }

    async function handleBpbdRowSave(btn, confirmed = false) {
        const state = getBpbdRowState(btn);
        if (!state) return;

        const { row, saveBtn, initialAlert, nextAlert, nextRoad, alertChanged, roadChanged } = state;
        if (!alertChanged && !roadChanged) return;

        if (!confirmed && alertChanged && (nextAlert === 'siaga' || nextAlert === 'awas')) {
            pendingBpbdRowSaveBtn = saveBtn;
            const villageName = row.dataset.villageName || '-';
            const villageEl = document.getElementById('alert-confirm-village');
            const transEl = document.getElementById('alert-confirm-transition');
            if (villageEl) villageEl.textContent = `Desa ${villageName}`;
            if (transEl) transEl.textContent = `${initialAlert.toUpperCase()} → ${nextAlert.toUpperCase()}`;
            document.getElementById('bpbd-alert-confirm-modal')?.classList.remove('hidden');
            return;
        }

        const alertUrl = row.dataset.alertUrl;
        const roadUrl = row.dataset.roadUrl;
        const originalText = saveBtn.textContent;
        saveBtn.disabled = true;
        saveBtn.textContent = '...';

        try {
            if (alertChanged && roadChanged) {
                const fdRoad = new FormData();
                fdRoad.append('_token', BPBD_CSRF_TOKEN);
                fdRoad.append('_method', 'PATCH');
                fdRoad.append('road_access_status', nextRoad);

                const resRoad = await fetch(roadUrl, {
                    method: 'POST',
                    body: fdRoad,
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                });
                if (!resRoad.ok) {
                    throw new Error('Gagal memperbarui status akses jalan.');
                }

                submitBpbdHiddenPatchForm(alertUrl, 'official_alert_status', nextAlert);
                return;
            }

            if (alertChanged) {
                submitBpbdHiddenPatchForm(alertUrl, 'official_alert_status', nextAlert);
                return;
            }

            if (roadChanged) {
                submitBpbdHiddenPatchForm(roadUrl, 'road_access_status', nextRoad);
            }
        } catch (err) {
            saveBtn.textContent = originalText;
            syncBpbdVillageRowSave(saveBtn);
            if (typeof window.showJageToast === 'function') {
                window.showJageToast('error', 'Gagal Menyimpan', err?.message || 'Terjadi kendala saat menyimpan perubahan desa.');
            }
        }
    }

    function confirmBpbdAlertEscalation() {
        if (!pendingBpbdRowSaveBtn) return;
        const btn = pendingBpbdRowSaveBtn;
        pendingBpbdRowSaveBtn = null;
        closeBpbdAlertConfirmModal();
        handleBpbdRowSave(btn, true);
    }

    function closeBpbdAlertConfirmModal() {
        pendingBpbdRowSaveBtn = null;
        document.getElementById('bpbd-alert-confirm-modal')?.classList.add('hidden');
    }

    function openBpbdImpactModal(actionUrl, villageName, districtName, houses, kk, people, impactDate = '', evacuees = 0, status = 'aktif', notes = '', vulnerable = {}) {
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
        const elderlyEl = document.getElementById('bpbd-impact-elderly');
        const toddlersEl = document.getElementById('bpbd-impact-toddlers');
        const pregnantEl = document.getElementById('bpbd-impact-pregnant');
        const disabledEl = document.getElementById('bpbd-impact-disabled');
        if (!modal || !form) return;

        if (modal.parentElement !== document.body) document.body.appendChild(modal);
        if (typeof window.closeNotifPopover === 'function') window.closeNotifPopover();
        const assistantPanel = document.getElementById('bpbd-assistant-panel');
        if (assistantPanel && !assistantPanel.classList.contains('hidden') && typeof window.toggleBpbdAssistant === 'function') {
            window.toggleBpbdAssistant();
        }

        form.action = actionUrl;
        if (label) label.textContent = `Desa ${villageName} · Kec. ${districtName}`;
        if (housesEl) housesEl.value = Number(houses || 0);
        if (kkEl) kkEl.value = Number(kk || 0);
        if (peopleEl) peopleEl.value = Number(people || 0);
        if (dateEl && impactDate) dateEl.value = impactDate;
        if (evacEl) evacEl.value = Number(evacuees || 0);
        if (statusEl) statusEl.value = status || 'aktif';
        if (notesEl) notesEl.value = notes || '';
        if (elderlyEl) elderlyEl.value = Number(vulnerable?.elderly || 0);
        if (toddlersEl) toddlersEl.value = Number(vulnerable?.toddlers || 0);
        if (pregnantEl) pregnantEl.value = Number(vulnerable?.pregnant || 0);
        if (disabledEl) disabledEl.value = Number(vulnerable?.disabled || 0);

        modal.classList.remove('hidden');
        requestAnimationFrame(() => housesEl?.focus());
    }

    function closeBpbdImpactModal() {
        document.getElementById('bpbd-impact-modal')?.classList.add('hidden');
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeBpbdAlertConfirmModal();
            closeBpbdImpactModal();
        }
    });

    document.addEventListener('DOMContentLoaded', () => {
        applyBpbdVillageFilters(true);
    });
</script>
@endpush
@endsection
