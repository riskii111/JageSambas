@extends('layouts.app')

@section('title', 'Semua Laporan Banjir | Admin BPBD')

@section('content')
<div class="space-y-5 w-full">

    <header class="bg-white border border-[#E5E9F0] rounded-2xl px-4 py-3 shadow-2xs flex items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
            <div class="w-9 h-9 rounded-xl bg-[#162A45] text-[#FDBA74] flex items-center justify-center font-extrabold shadow-inner shrink-0 border border-[#F26513]/40">
                <svg class="w-4 h-4 text-[#FDBA74]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                </svg>
            </div>
            <div class="min-w-0">
                <h1 class="text-sm md:text-base font-extrabold text-[#162A45] tracking-tight leading-tight truncate">Semua Laporan Banjir Se-Kabupaten Sambas</h1>
                <p class="text-[11px] text-[#5A6B82] font-medium leading-snug mt-0.5 truncate">Rekap, pengawasan, dan override verifikasi laporan warga lintas kecamatan</p>
            </div>
        </div>

        @include('components.profile-badge')
    </header>

    <!-- 2. KARTU PENGAWASAN, FILTER & TABEL LAPORAN -->
    <div class="bg-white border border-[#E5E9F0] rounded-3xl p-4 sm:p-5 shadow-xs space-y-4">
        <!-- Header Kartu + Aksi Ekspor -->
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <div>
                    <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                        <h2 class="text-sm font-extrabold text-[#162A45] leading-snug">Daftar Pengawasan Laporan Masuk</h2>
                        <span class="px-2.5 py-0.5 rounded-full bg-[#FFF3E8] text-[#C2410C] border border-[#FDBA74]/60 text-[11px] font-extrabold whitespace-nowrap shrink-0">
                            {{ $reports->total() }} Laporan
                        </span>
                    </div>
                    <p class="text-[11px] text-[#5A6B82] mt-0.5">Filter lintas kecamatan, pantau foto bukti, atau lakukan override status resmi BPBD</p>
                </div>
            </div>
            <div class="w-full sm:w-auto grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2">
                @if(request('q') || request('district_id') || request('village_id') || request('status') || request('period') || request('start_date') || request('end_date'))
                    <a href="{{ route('bpbd.laporan') }}" class="col-span-2 sm:col-span-1 inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl border border-[#DCE3EC] bg-white hover:bg-[#F5F7FA] text-xs font-bold text-[#162A45] transition-all whitespace-nowrap">
                        <span>↺ Reset Filter</span>
                    </a>
                @endif
                <a href="{{ route('bpbd.rekap.csv', request()->query()) }}" class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#162A45] hover:bg-[#1E3A5F] text-white text-xs font-extrabold transition-all shadow-xs whitespace-nowrap">
                    <svg class="w-3.5 h-3.5 text-[#FDBA74] shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/>
                    </svg>
                    <span>Ekspor CSV</span>
                </a>
                <a href="{{ route('bpbd.rekap.excel', request()->query()) }}" class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-extrabold transition-all shadow-xs whitespace-nowrap">
                    <svg class="w-3.5 h-3.5 text-white shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    <span>Ekspor Excel (.xlsx)</span>
                </a>
            </div>
        </div>

        <!-- Toolbar Filter Terpadu -->
        <div class="bg-[#F8F9FB] border border-[#E5E9F0] rounded-2xl p-3 space-y-2.5">
            <form method="GET" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-12 gap-2 items-center">
                <div class="xl:col-span-2">
                    <select name="district_id" onchange="this.form.submit()" class="w-full h-9 rounded-xl border border-[#DCE3EC] px-3 text-xs font-semibold bg-white text-[#162A45] hover:border-[#94A3B8] focus:border-[#F26513] focus:ring-2 focus:ring-[#F26513]/15 outline-none transition">
                        <option value="">Semua Kecamatan</option>
                        @foreach($districts as $dist)
                            <option value="{{ $dist->id }}" @selected((string) request('district_id') === (string) $dist->id)>Kec. {{ $dist->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="xl:col-span-4">
                    @include('components.village-search', [
                        'id' => 'bpbd-laporan-village',
                        'name' => 'village_id',
                        'villages' => $villages,
                        'selected' => request('village_id'),
                        'compact' => true,
                        'allowEmpty' => true,
                        'autoSubmit' => true,
                        'theme' => 'bpbd',
                        'wrapperClass' => 'w-full',
                        'inputClass' => 'h-9 !bg-white',
                        'placeholder' => 'Cari 1 desa spesifik...',
                    ])
                </div>
                <div class="xl:col-span-2">
                    <select name="status" onchange="this.form.submit()" class="w-full h-9 rounded-xl border border-[#DCE3EC] px-3 text-xs font-semibold bg-white text-[#162A45] hover:border-[#94A3B8] focus:border-[#F26513] focus:ring-2 focus:ring-[#F26513]/15 outline-none transition">
                        <option value="">Semua Status</option>
                        @foreach($statusLabels as $k => $lbl)
                            <option value="{{ $k }}" @selected(request('status') === $k)>{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2 xl:col-span-4 flex items-center gap-1.5">
                    <input type="date" name="start_date" value="{{ $startDate ?? request('start_date') }}" onchange="this.form.submit()" title="Tanggal mulai" class="flex-1 min-w-0 h-9 rounded-xl border border-[#DCE3EC] px-2.5 text-xs font-medium bg-white text-[#162A45] hover:border-[#94A3B8] focus:border-[#F26513] focus:ring-2 focus:ring-[#F26513]/15 outline-none transition">
                    <span class="text-[11px] font-bold text-[#5A6B82] shrink-0">–</span>
                    <input type="date" name="end_date" value="{{ $endDate ?? request('end_date') }}" onchange="this.form.submit()" title="Tanggal akhir" class="flex-1 min-w-0 h-9 rounded-xl border border-[#DCE3EC] px-2.5 text-xs font-medium bg-white text-[#162A45] hover:border-[#94A3B8] focus:border-[#F26513] focus:ring-2 focus:ring-[#F26513]/15 outline-none transition">
                </div>
            </form>

            @php
                $periodPresets = [
                    'today' => 'Hari Ini',
                    'week' => '7 Hari',
                    'month' => 'Bulan Ini',
                    'year' => 'Tahun Ini',
                    'all' => 'Semua Periode',
                ];
                $periodQueryBase = request()->except('period', 'start_date', 'end_date', 'page');
                $curPeriod = $activePeriod ?? 'all';
            @endphp
            <div class="flex flex-col sm:flex-row sm:flex-wrap sm:items-center sm:justify-between gap-2 pt-2 border-t border-[#E5E9F0]/80 text-[11px] font-bold">
                <div class="flex sm:hidden items-center justify-between gap-2">
                    <span class="text-[10.5px] uppercase tracking-wider text-[#5A6B82]">Periode Rekap</span>
                    <span class="text-[10.5px] font-semibold text-[#5A6B82]">{{ $periodLabel ?? 'Seluruh Periode' }}</span>
                </div>
                <div class="w-full sm:w-auto grid grid-cols-3 sm:flex sm:flex-wrap sm:items-center gap-1.5">
                    <span class="hidden sm:inline text-[11px] uppercase tracking-wider text-[#5A6B82] mr-1">Periode Rekap &amp; Laporan:</span>
                    @foreach($periodPresets as $pKey => $pLbl)
                        @php
                            $isPActive = $curPeriod === $pKey;
                            $pUrl = route('bpbd.laporan', $pKey === 'all' ? $periodQueryBase : array_merge($periodQueryBase, ['period' => $pKey]));
                        @endphp
                        <a href="{{ $pUrl }}"
                           class="px-2.5 py-1.5 sm:py-1 rounded-lg border text-center whitespace-nowrap transition-colors {{ $pKey === 'all' ? 'col-span-2 sm:col-span-1' : '' }} {{ $isPActive ? 'bg-[#C2410C] text-white border-[#C2410C] shadow-2xs' : 'bg-white text-[#5A6B82] border-[#E5E9F0] hover:text-[#162A45] hover:border-[#CBD5E1]' }}">
                            {{ $pLbl }}
                        </a>
                    @endforeach
                </div>
                <span class="hidden sm:inline text-[11px] font-semibold text-[#5A6B82]">{{ $periodLabel ?? 'Seluruh Periode' }}</span>
            </div>
        </div>

        <!-- Rekap Dampak Wilayah Per Tanggal (Periode Terpilih) -->
        <div class="rounded-2xl border border-[#E5E9F0] bg-[#F8F9FB] p-3.5 space-y-3">
            <div class="flex flex-col sm:flex-row sm:flex-wrap sm:items-center sm:justify-between gap-2.5 sm:gap-2">
                <div>
                    <h3 class="text-xs font-extrabold text-[#162A45]">Rekap Dampak Banjir Wilayah Per Tanggal ({{ $periodLabel ?? 'Seluruh Periode' }})</h3>
                    <p class="text-[11px] text-[#5A6B82]">Riwayat harian rumah, KK, jiwa terdampak &amp; pengungsi tingkat desa (otomatis masuk Sheet 1 Ekspor Excel)</p>
                </div>
                <div class="w-full sm:w-auto grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-1.5 text-[10.5px] font-bold">
                    <span class="px-2 py-1 sm:py-0.5 rounded-lg bg-white border border-[#E5E9F0] text-[#162A45] text-center">{{ number_format((int) ($impactTotals['houses'] ?? 0), 0, ',', '.') }} Rumah</span>
                    <span class="px-2 py-1 sm:py-0.5 rounded-lg bg-white border border-[#E5E9F0] text-[#162A45] text-center">{{ number_format((int) ($impactTotals['kk'] ?? 0), 0, ',', '.') }} KK</span>
                    <span class="px-2 py-1 sm:py-0.5 rounded-lg bg-[#FFF3E8] border border-[#FDBA74]/70 text-[#C2410C] text-center">{{ number_format((int) ($impactTotals['people'] ?? 0), 0, ',', '.') }} Jiwa</span>
                    <span class="px-2 py-1 sm:py-0.5 rounded-lg bg-white border border-[#E5E9F0] text-[#162A45] text-center">{{ number_format((int) ($impactTotals['evacuees'] ?? 0), 0, ',', '.') }} Pengungsi</span>
                </div>
            </div>
            <div class="flex flex-col sm:flex-row sm:flex-wrap sm:items-center gap-2 sm:gap-1.5 rounded-xl border border-[#E5E9F0] bg-white px-3 py-2.5 sm:py-2 text-[10.5px]">
                <span class="font-extrabold text-[#162A45] sm:mr-1">
                    Kelompok Rentan Wilayah ({{ number_format((int) ($vulnerableTotals['total'] ?? 0), 0, ',', '.') }} Jiwa):
                </span>
                <div class="grid grid-cols-2 sm:flex sm:flex-wrap gap-1.5 w-full sm:w-auto">
                    <span class="px-2 py-1 sm:py-0.5 rounded-lg bg-[#F8F9FB] border border-[#E5E9F0] font-bold text-[#162A45] text-center">
                        Lansia: <span class="font-mono-num font-black">{{ number_format((int) ($vulnerableTotals['elderly'] ?? 0), 0, ',', '.') }}</span>
                    </span>
                    <span class="px-2 py-1 sm:py-0.5 rounded-lg bg-[#F8F9FB] border border-[#E5E9F0] font-bold text-[#162A45] text-center">
                        Balita: <span class="font-mono-num font-black">{{ number_format((int) ($vulnerableTotals['toddlers'] ?? 0), 0, ',', '.') }}</span>
                    </span>
                    <span class="px-2 py-1 sm:py-0.5 rounded-lg bg-[#F8F9FB] border border-[#E5E9F0] font-bold text-[#162A45] text-center">
                        Ibu Hamil: <span class="font-mono-num font-black">{{ number_format((int) ($vulnerableTotals['pregnant'] ?? 0), 0, ',', '.') }}</span>
                    </span>
                    <span class="px-2 py-1 sm:py-0.5 rounded-lg bg-[#F8F9FB] border border-[#E5E9F0] font-bold text-[#162A45] text-center">
                        Disabilitas: <span class="font-mono-num font-black">{{ number_format((int) ($vulnerableTotals['disabled'] ?? 0), 0, ',', '.') }}</span>
                    </span>
                </div>
            </div>
            @if(($impactRecords ?? collect())->isNotEmpty())
                <p class="md:hidden text-[11px] text-[#5A6B82] flex items-center gap-1">Geser tabel dampak ke samping untuk melihat semua kolom &rarr;</p>
                <div class="native-table-scroll max-h-52 overflow-y-auto rounded-xl border border-[#E5E9F0] bg-white">
                    <table class="w-full text-left text-[11px] border-collapse">
                        <thead class="sticky top-0 z-10">
                            <tr class="bg-[#F5F7FA] text-[#5A6B82] border-b border-[#E5E9F0] text-[11px] uppercase tracking-wider">
                                <th class="bg-[#F5F7FA] py-2 px-2 font-extrabold whitespace-nowrap">Tanggal</th>
                                <th class="py-2 px-2 font-extrabold whitespace-nowrap">Desa / Kec.</th>
                                <th class="py-2 px-2 font-extrabold text-center whitespace-nowrap">Rumah</th>
                                <th class="py-2 px-2 font-extrabold text-center whitespace-nowrap">KK</th>
                                <th class="py-2 px-2 font-extrabold text-center whitespace-nowrap">Jiwa</th>
                                <th class="py-2 px-2 font-extrabold text-center whitespace-nowrap">Pengungsi</th>
                                <th class="py-2 px-2 font-extrabold text-center whitespace-nowrap">Kelompok Rentan</th>
                                <th class="py-2 px-2 font-extrabold text-center">Status</th>
                                <th class="py-2 px-2 font-extrabold text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#F1F5F9]">
                            @foreach($impactRecords as $imp)
                                @php
                                    $impVillage = $imp->village;
                                    $impVulnParts = [];
                                    if ($impVillage) {
                                        if ((int) $impVillage->vulnerable_elderly_count > 0) $impVulnParts[] = 'Lansia ' . (int) $impVillage->vulnerable_elderly_count;
                                        if ((int) $impVillage->vulnerable_toddlers_count > 0) $impVulnParts[] = 'Balita ' . (int) $impVillage->vulnerable_toddlers_count;
                                        if ((int) $impVillage->vulnerable_pregnant_count > 0) $impVulnParts[] = 'Bumil ' . (int) $impVillage->vulnerable_pregnant_count;
                                        if ((int) $impVillage->vulnerable_disabled_count > 0) $impVulnParts[] = 'Disabilitas ' . (int) $impVillage->vulnerable_disabled_count;
                                    }
                                    $impUpdatedWib = $imp->updated_at?->copy()->timezone('Asia/Jakarta')->format('H:i');
                                    $impActorFull = $imp->recorder
                                        ? ($imp->recorder->role === \App\Models\User::ROLE_ADMIN_BPBD ? 'Admin BPBD' : 'Operator Desa')
                                        : null;
                                    $impActorLabel = $imp->recorder
                                        ? ($imp->recorder->role === \App\Models\User::ROLE_ADMIN_BPBD ? 'BPBD' : 'Op. Desa')
                                        : null;
                                @endphp
                                <tr class="hover:bg-[#F8F9FB]">
                                    <td class="py-2 px-2 whitespace-nowrap">
                                        <span class="block font-bold text-[#162A45]">{{ $imp->impact_date?->translatedFormat('d M Y') }}</span>
                                        @if($impUpdatedWib)
                                            <span @if($impActorFull) title="Diperbarui oleh {{ $impActorFull }}" @endif class="block text-[9.5px] font-medium text-[#5A6B82]">{{ $impUpdatedWib }} WIB{{ $impActorLabel ? ' · ' . $impActorLabel : '' }}</span>
                                        @endif
                                    </td>
                                    <td class="py-2 px-2 whitespace-nowrap">
                                        <span class="block font-bold text-[#162A45]">Desa {{ $imp->village?->name }}</span>
                                        <span class="block text-[10px] font-medium text-[#5A6B82]">Kec. {{ $imp->village?->district?->name }}</span>
                                    </td>
                                    <td class="py-2 px-2 text-center whitespace-nowrap font-mono-num font-bold text-[#162A45]">{{ number_format($imp->affected_houses_count, 0, ',', '.') }}</td>
                                    <td class="py-2 px-2 text-center whitespace-nowrap font-mono-num font-bold text-[#162A45]">{{ number_format($imp->affected_kk_count, 0, ',', '.') }}</td>
                                    <td class="py-2 px-2 text-center whitespace-nowrap font-mono-num font-black text-[#C2410C]">{{ number_format($imp->affected_people_count, 0, ',', '.') }}</td>
                                    <td class="py-2 px-2 text-center whitespace-nowrap font-mono-num font-bold text-[#162A45]">{{ number_format($imp->evacuees_count, 0, ',', '.') }}</td>
                                    <td @if($impVulnParts !== []) title="{{ implode(' · ', $impVulnParts) }}" @endif class="py-2 px-2.5 text-center text-[10.5px] font-semibold text-[#5A6B82] leading-relaxed">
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
                                    <td class="py-2 px-2 text-center whitespace-nowrap">
                                        @if($imp->status === \App\Models\VillageFloodImpact::STATUS_SELESAI)
                                            <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[11px] font-bold">Selesai / Surut</span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-full bg-red-50 text-red-700 border border-red-200 text-[11px] font-bold">Aktif</span>
                                        @endif
                                    </td>
                                    <td class="py-2 px-2 text-center whitespace-nowrap">
                                        @if($imp->status === \App\Models\VillageFloodImpact::STATUS_AKTIF)
                                            <form method="POST" action="{{ route('bpbd.dampak-banjir.resolve', $imp) }}" class="inline">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="px-2 py-0.5 rounded-lg border border-emerald-300 bg-emerald-50 hover:bg-emerald-700 text-emerald-800 hover:text-white text-[11px] font-bold transition-colors cursor-pointer">
                                                    Tandai Surut
                                                </button>
                                            </form>
                                        @else
                                            <span class="text-[11px] text-[#5A6B82]">Arsip</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="text-[11px] text-[#5A6B82]">Belum ada catatan dampak per tanggal pada periode ini. Klik <strong>Input Dampak</strong> pada tabel desa di Dashboard atau tunggu input Operator Desa.</p>
            @endif
        </div>

        <!-- Daftar Laporan Terstruktur (Mobile Stacked Cards + Desktop Tabel) -->
        <div class="rounded-2xl border border-[#E5E9F0] overflow-hidden bg-white">
            <!-- Stacked Card Mobile (<768px) -->
            <div class="md:hidden divide-y divide-[#E5E9F0]">
                @forelse($reports as $r)
                    @php
                        $bpbdPhotoItemsMobile = $r->photoItems('Foto Laporan ' . $r->report_code . ' · Desa ' . ($r->village?->name ?? 'Sambas'));
                        $bpbdPhotoCountMobile = count($bpbdPhotoItemsMobile);
                    @endphp
                    <div class="p-4 space-y-3">
                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between gap-1.5">
                                <span class="px-2 py-0.5 rounded-lg bg-[#F5F7FA] border border-[#E5E9F0] font-mono text-[10.5px] font-extrabold text-[#162A45] whitespace-nowrap shrink-0">
                                    {{ $r->report_code }}
                                </span>
                                <span class="text-[10.5px] text-[#5A6B82] font-medium truncate text-center flex-1 min-w-0">
                                    {{ $r->created_at->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }}
                                </span>
                                <div class="shrink-0">
                                    @if($r->status === 'terverifikasi')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wide whitespace-nowrap bg-emerald-50 text-emerald-700 border border-emerald-200">Terverifikasi</span>
                                    @elseif($r->status === 'selesai')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wide whitespace-nowrap bg-slate-100 text-slate-600 border border-slate-200">Selesai</span>
                                    @elseif($r->status === 'sedang_ditinjau')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wide whitespace-nowrap bg-sky-50 text-sky-700 border border-sky-200">Sedang Ditinjau</span>
                                    @elseif($r->status === 'memerlukan_perbaikan')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wide whitespace-nowrap bg-[#FFF3E8] text-[#C2410C] border border-[#FDBA74]/80">Perlu Perbaikan</span>
                                    @elseif($r->status === 'ditolak')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wide whitespace-nowrap bg-red-50 text-red-700 border border-red-200">Ditolak</span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wide whitespace-nowrap bg-amber-50 text-amber-800 border border-amber-200">Menunggu</span>
                                    @endif
                                </div>
                            </div>
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-[#F8F9FB] border border-[#E5E9F0] font-bold text-[10.5px] text-[#162A45]">
                                    {{ $r->waterLevelLabel() }}
                                </span>
                                @if($r->verified_depth_cm !== null)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-teal-50 border border-teal-200 text-teal-800 text-[10.5px] font-bold font-mono-num">
                                        {{ $r->verifiedDepthLabel() }}
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="flex items-center justify-between gap-2 bg-[#F8F9FB] border border-[#E5E9F0] rounded-xl px-3 py-2">
                            <div class="flex items-center gap-2 min-w-0">
                                @include('components.user-avatar', [
                                    'userId' => $r->user_id,
                                    'name' => $r->reporter?->name ?? 'Anonim',
                                    'sizeClass' => 'w-7 h-7 rounded-lg text-[11px] shrink-0',
                                    'bgClass' => 'bg-[#FFF3E8] text-[#C2410C] border border-[#FDBA74]/70',
                                ])
                                <div class="min-w-0">
                                    <p class="font-bold text-xs text-[#162A45] truncate">{{ $r->reporter?->name ?? 'Anonim' }}</p>
                                    <p class="text-[11px] text-[#5A6B82] truncate">Desa {{ $r->village?->name }} · Kec. {{ $r->village?->district?->name }}</p>
                                </div>
                            </div>
                            <span class="text-[11px] text-[#5A6B82] font-mono shrink-0">{{ $r->latitude }}, {{ $r->longitude }}</span>
                        </div>

                        <p class="text-xs text-slate-600 leading-relaxed">{{ $r->description }}</p>

                        @if($bpbdPhotoCountMobile > 0)
                            <div class="flex flex-wrap items-center gap-2">
                                <div class="flex items-center gap-1.5">
                                    @foreach($bpbdPhotoItemsMobile as $pIdx => $pItem)
                                        <button type="button"
                                                onclick="openPhotoLightbox({{ json_encode($bpbdPhotoItemsMobile) }}, {{ $pIdx }})"
                                                title="Lihat foto {{ $pIdx + 1 }} dari {{ $bpbdPhotoCountMobile }}"
                                                class="relative w-12 h-10 rounded-lg overflow-hidden border border-[#DCE3EC] bg-slate-100 hover:ring-2 hover:ring-[#F26513] transition cursor-pointer shrink-0">
                                            <img src="{{ $pItem['url'] }}" alt="Foto {{ $r->report_code }} #{{ $pIdx + 1 }}" class="w-full h-full object-cover">
                                        </button>
                                    @endforeach
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <button type="button"
                                            onclick="openPhotoLightbox({{ json_encode($bpbdPhotoItemsMobile) }}, 0)"
                                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-[#FFF3E8] hover:bg-[#C2410C] text-[#C2410C] hover:text-white border border-[#FDBA74]/60 text-[11px] font-bold transition cursor-pointer">
                                        <span>{{ $bpbdPhotoCountMobile > 1 ? "Galeri ({$bpbdPhotoCountMobile})" : 'Lihat Foto' }}</span>
                                    </button>
                                    <a href="{{ $bpbdPhotoItemsMobile[0]['download_url'] }}"
                                       download
                                       class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-[#DCE3EC] bg-white hover:bg-[#162A45] text-[#162A45] hover:text-white text-[11px] font-bold transition">
                                        <span>Unduh</span>
                                    </a>
                                </div>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('bpbd.laporan.verify', $r) }}" class="pt-2 border-t border-[#F1F5F9] space-y-2">
                            @csrf
                            @method('PATCH')
                            <select name="status" class="w-full h-9 rounded-xl border border-[#DCE3EC] px-2.5 text-xs font-bold bg-[#F8F9FB] focus:bg-white text-[#162A45] focus:border-[#F26513] focus:ring-2 focus:ring-[#F26513]/15 outline-none transition">
                                @foreach($statusLabels as $k => $lbl)
                                    <option value="{{ $k }}" @selected($r->status === $k)>{{ $lbl }}</option>
                                @endforeach
                            </select>
                            <div class="grid grid-cols-2 gap-2">
                                <input type="number" name="verified_depth_cm" min="0" max="500" value="{{ $r->verified_depth_cm }}" placeholder="Cm (0-500)"
                                       class="h-9 rounded-xl border border-[#DCE3EC] bg-white px-2.5 text-xs font-mono-num text-[#162A45] placeholder:text-slate-400 focus:border-[#F26513] outline-none">
                                <select name="depth_reference"
                                        class="h-9 rounded-xl border border-[#DCE3EC] bg-white px-2 text-xs text-[#162A45] focus:border-[#F26513] outline-none">
                                    <option value="">Patokan...</option>
                                    @foreach(($depthReferences ?? \App\Models\FloodReport::depthReferences()) as $dRefKey => $dRefLabel)
                                        <option value="{{ $dRefKey }}" @selected($r->depth_reference === $dRefKey)>{{ $dRefLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="flex items-center gap-2">
                                <input type="text" name="verifier_note" value="{{ $r->verifier_note }}" placeholder="Catatan BPBD..."
                                       class="flex-1 min-w-0 h-9 rounded-xl border border-[#DCE3EC] bg-white px-3 text-xs text-[#162A45] placeholder:text-slate-400 focus:border-[#F26513] focus:ring-2 focus:ring-[#F26513]/15 outline-none transition">
                                <button type="submit" class="h-9 px-4 rounded-xl bg-[#162A45] hover:bg-[#C2410C] text-white text-xs font-extrabold transition-colors cursor-pointer shrink-0">
                                    Simpan
                                </button>
                            </div>
                        </form>
                    </div>
                @empty
                    <div class="py-10 px-4 text-center text-[#5A6B82] text-xs">
                        Tidak ada data laporan yang sesuai dengan filter pencarian.
                    </div>
                @endforelse
            </div>

            <!-- Tabel Desktop (>=768px) -->
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="bg-[#F5F7FA] text-[#5A6B82] border-b border-[#E5E9F0] text-[11px] uppercase tracking-wider">
                            <th class="py-3 pl-4 pr-3 font-extrabold whitespace-nowrap">Kode &amp; Waktu</th>
                            <th class="py-3 px-3 font-extrabold whitespace-nowrap">Desa &amp; Kecamatan</th>
                            <th class="py-3 px-3 font-extrabold whitespace-nowrap">Tinggi Air</th>
                            <th class="py-3 px-3 font-extrabold">Pelapor &amp; Ringkasan</th>
                            <th class="py-3 px-3 font-extrabold whitespace-nowrap text-center">Status</th>
                            <th class="py-3 pl-3 pr-4 font-extrabold whitespace-nowrap w-[228px]">Verifikasi / Override BPBD</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E5E9F0]/80 bg-white">
                        @forelse($reports as $r)
                            <tr class="hover:bg-[#F8F9FB] transition-colors align-top">
                                <td class="py-3.5 pl-4 pr-3 whitespace-nowrap">
                                    <span class="inline-block px-2 py-0.5 rounded-lg bg-[#F5F7FA] border border-[#E5E9F0] font-mono text-[11px] font-extrabold text-[#162A45]">
                                        {{ $r->report_code }}
                                    </span>
                                    <p class="text-[11px] text-[#5A6B82] mt-1.5 font-medium">
                                        {{ $r->created_at->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB
                                    </p>
                                </td>
                                <td class="py-3.5 px-3 whitespace-nowrap">
                                    <p class="font-extrabold text-[#162A45]">Desa {{ $r->village?->name }}</p>
                                    <p class="text-[11px] text-[#5A6B82] mt-0.5">Kec. {{ $r->village?->district?->name }}</p>
                                </td>
                                <td class="py-3.5 px-3 whitespace-nowrap">
                                    <div class="flex flex-col items-start gap-1">
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-[#F8F9FB] border border-[#E5E9F0] font-bold text-[11px] text-[#162A45]">
                                            {{ $r->waterLevelLabel() }}
                                        </span>
                                        @if($r->verified_depth_cm !== null)
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-teal-50 border border-teal-200 text-teal-800 text-[11px] font-bold font-mono-num">
                                                Terukur: {{ $r->verifiedDepthLabel() }}
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="py-3.5 px-3 min-w-[180px] max-w-[300px]">
                                    <div class="flex items-center gap-2">
                                        @include('components.user-avatar', [
                                            'userId' => $r->user_id,
                                            'name' => $r->reporter?->name ?? 'Anonim',
                                            'sizeClass' => 'w-7 h-7 rounded-lg text-[11px]',
                                            'bgClass' => 'bg-[#FFF3E8] text-[#C2410C] border border-[#FDBA74]/70',
                                        ])
                                        <div class="min-w-0">
                                            <p class="font-bold text-[#162A45] leading-tight truncate">{{ $r->reporter?->name ?? 'Anonim' }}</p>
                                            <span class="text-[11px] text-[#5A6B82] font-mono block leading-tight mt-0.5">{{ $r->latitude }}, {{ $r->longitude }}</span>
                                        </div>
                                    </div>
                                    <p class="text-[11px] text-slate-600 line-clamp-2 mt-1.5 leading-relaxed" title="{{ $r->description }}">{{ $r->description }}</p>
                                    @php
                                        $bpbdPhotoItems = $r->photoItems('Foto Laporan ' . $r->report_code . ' · Desa ' . ($r->village?->name ?? 'Sambas'));
                                        $bpbdPhotoCount = count($bpbdPhotoItems);
                                    @endphp
                                    @if($bpbdPhotoCount > 0)
                                        <div class="mt-2 flex flex-wrap items-center gap-2">
                                            <div class="flex items-center gap-1.5">
                                                @foreach($bpbdPhotoItems as $pIdx => $pItem)
                                                    <button type="button"
                                                            onclick="openPhotoLightbox({{ json_encode($bpbdPhotoItems) }}, {{ $pIdx }})"
                                                            title="Lihat foto {{ $pIdx + 1 }} dari {{ $bpbdPhotoCount }}"
                                                            class="relative w-10 h-8 rounded-lg overflow-hidden border border-[#DCE3EC] bg-slate-100 hover:ring-2 hover:ring-[#F26513] transition cursor-pointer shrink-0">
                                                        <img src="{{ $pItem['url'] }}" alt="Foto {{ $r->report_code }} #{{ $pIdx + 1 }}" class="w-full h-full object-cover">
                                                    </button>
                                                @endforeach
                                            </div>
                                            <div class="flex items-center gap-1.5">
                                                <button type="button"
                                                        onclick="openPhotoLightbox({{ json_encode($bpbdPhotoItems) }}, 0)"
                                                        class="inline-flex items-center gap-1 h-10 sm:h-8 px-2.5 rounded-lg bg-[#FFF3E8] hover:bg-[#C2410C] text-[#C2410C] hover:text-white border border-[#FDBA74]/60 text-[11px] font-bold transition cursor-pointer whitespace-nowrap">
                                                    <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                                    </svg>
                                                    <span>{{ $bpbdPhotoCount > 1 ? "Galeri ({$bpbdPhotoCount})" : 'Lihat Foto' }}</span>
                                                </button>
                                                <a href="{{ $bpbdPhotoItems[0]['download_url'] }}"
                                                   download
                                                   class="inline-flex items-center gap-1 h-8 px-2.5 rounded-lg border border-[#DCE3EC] bg-white hover:bg-[#162A45] text-[#162A45] hover:text-white text-[11px] font-bold transition whitespace-nowrap">
                                                    <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/>
                                                    </svg>
                                                    <span>Unduh</span>
                                                </a>
                                            </div>
                                        </div>
                                    @endif
                                </td>
                                <td class="py-3.5 px-3 whitespace-nowrap text-center">
                                    @if($r->status === 'terverifikasi')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-extrabold uppercase tracking-wide bg-emerald-50 text-emerald-700 border border-emerald-200">Terverifikasi</span>
                                    @elseif($r->status === 'selesai')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-extrabold uppercase tracking-wide bg-slate-100 text-slate-600 border border-slate-200">Selesai</span>
                                    @elseif($r->status === 'sedang_ditinjau')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-extrabold uppercase tracking-wide bg-sky-50 text-sky-700 border border-sky-200">Sedang Ditinjau</span>
                                    @elseif($r->status === 'memerlukan_perbaikan')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-extrabold uppercase tracking-wide bg-[#FFF3E8] text-[#C2410C] border border-[#FDBA74]/80">Perlu Perbaikan</span>
                                    @elseif($r->status === 'ditolak')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-extrabold uppercase tracking-wide bg-red-50 text-red-700 border border-red-200">Ditolak</span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-extrabold uppercase tracking-wide bg-amber-50 text-amber-800 border border-amber-200">Menunggu</span>
                                    @endif
                                </td>
                                <td class="py-3.5 pl-3 pr-4">
                                    <form method="POST" action="{{ route('bpbd.laporan.verify', $r) }}" data-bpbd-override-form class="w-[252px] space-y-1.5">
                                        @csrf
                                        @method('PATCH')
                                        <select name="status"
                                                data-initial="{{ $r->status }}"
                                                onchange="syncBpbdOverrideForm(this)"
                                                aria-label="Status verifikasi {{ $r->report_code }}"
                                                class="w-full h-8 rounded-lg border border-[#DCE3EC] px-2.5 text-[11px] font-bold bg-white text-[#162A45] focus:border-[#F26513] focus:ring-2 focus:ring-[#F26513]/15 outline-none transition">
                                            @foreach($statusLabels as $k => $lbl)
                                                <option value="{{ $k }}" @selected($r->status === $k)>{{ $lbl }}</option>
                                            @endforeach
                                        </select>
                                        <div class="grid grid-cols-12 gap-1.5">
                                            <div class="col-span-5 relative">
                                                <input type="number"
                                                       name="verified_depth_cm"
                                                       min="0"
                                                       max="500"
                                                       value="{{ $r->verified_depth_cm }}"
                                                       data-initial="{{ $r->verified_depth_cm ?? '' }}"
                                                       oninput="syncBpbdOverrideForm(this)"
                                                       placeholder="Tinggi"
                                                       title="Estimasi kedalaman air terukur (cm)"
                                                       class="w-full h-7 rounded-lg border border-[#DCE3EC] bg-white pl-2 pr-7 text-[11px] font-mono-num text-[#162A45] placeholder:text-slate-400 focus:border-[#F26513] outline-none transition [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none">
                                                <span class="pointer-events-none absolute right-2 top-1/2 -translate-y-1/2 text-[11px] font-bold text-[#5A6B82]">cm</span>
                                            </div>
                                            <select name="depth_reference"
                                                    data-initial="{{ $r->depth_reference ?? '' }}"
                                                    onchange="syncBpbdOverrideForm(this)"
                                                    title="Patokan ukur kedalaman lapangan"
                                                    class="col-span-7 h-7 rounded-lg border border-[#DCE3EC] bg-white px-2 text-[11px] text-[#162A45] focus:border-[#F26513] outline-none transition">
                                                <option value="">Patokan ukur...</option>
                                                @foreach(($depthReferences ?? \App\Models\FloodReport::depthReferences()) as $dRefKey => $dRefLabel)
                                                    <option value="{{ $dRefKey }}" @selected($r->depth_reference === $dRefKey)>{{ $dRefLabel }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="flex items-center gap-1.5">
                                            <input type="text"
                                                   name="verifier_note"
                                                   value="{{ $r->verifier_note }}"
                                                   data-initial="{{ $r->verifier_note ?? '' }}"
                                                   oninput="syncBpbdOverrideForm(this)"
                                                   title="{{ $r->verifier_note }}"
                                                   placeholder="Catatan BPBD..."
                                                   class="flex-1 min-w-0 h-8 rounded-lg border border-[#DCE3EC] bg-white px-2.5 text-[11px] text-[#162A45] placeholder:text-slate-400 focus:border-[#F26513] focus:ring-2 focus:ring-[#F26513]/15 outline-none transition">
                                            <button type="submit"
                                                    data-bpbd-override-save
                                                    disabled
                                                    title="Ubah status, kedalaman, patokan, atau catatan untuk mengaktifkan Simpan"
                                                    class="h-8 px-3 rounded-lg border text-[11px] font-extrabold transition-all shrink-0 bg-white border-[#DCE3EC] text-[#94A3B8] cursor-not-allowed">
                                                Simpan
                                            </button>
                                        </div>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-10 text-center text-[#5A6B82] text-xs">
                                    Tidak ada data laporan yang sesuai dengan filter pencarian.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="pt-1">
            {{ $reports->links() }}
        </div>
    </div>

</div>

<script>
    function syncBpbdOverrideForm(el) {
        const form = el?.closest('form[data-bpbd-override-form]');
        if (!form) return;

        const saveBtn = form.querySelector('[data-bpbd-override-save]');
        if (!saveBtn) return;

        const fields = form.querySelectorAll('[data-initial]');
        let isDirty = false;

        fields.forEach((field) => {
            const changed = String(field.value ?? '').trim() !== String(field.dataset.initial ?? '').trim();
            if (changed) isDirty = true;
            field.classList.toggle('border-[#F26513]', changed);
            field.classList.toggle('border-[#DCE3EC]', !changed);
        });

        saveBtn.disabled = !isDirty;
        saveBtn.classList.remove(
            'bg-white', 'border-[#DCE3EC]', 'text-[#94A3B8]', 'cursor-not-allowed',
            'bg-[#162A45]', 'hover:bg-[#1E3A5F]', 'border-[#162A45]', 'text-white', 'cursor-pointer', 'shadow-xs'
        );

        if (isDirty) {
            saveBtn.classList.add('bg-[#162A45]', 'hover:bg-[#1E3A5F]', 'border-[#162A45]', 'text-white', 'cursor-pointer', 'shadow-xs');
            saveBtn.title = 'Simpan perubahan verifikasi / override BPBD';
        } else {
            saveBtn.classList.add('bg-white', 'border-[#DCE3EC]', 'text-[#94A3B8]', 'cursor-not-allowed');
            saveBtn.title = 'Ubah status, kedalaman, patokan, atau catatan untuk mengaktifkan Simpan';
        }
    }
</script>
@endsection
