@extends('layouts.app')

@section('title', 'Verifikasi Laporan Masuk — Operator Desa')

@section('content')
@php
    $counts = $statusCounts ?? collect();
    $totalAll = $totalAllReports ?? $reports->total();
    $activeStatus = request('status');

    $filterTabs = [
        ['key' => null, 'label' => 'Semua', 'count' => $totalAll, 'active' => 'bg-[#162A45] text-white border-[#162A45] shadow-xs'],
        ['key' => 'menunggu_verifikasi', 'label' => 'Menunggu', 'count' => (int) ($counts['menunggu_verifikasi'] ?? 0), 'active' => 'bg-amber-600 text-white border-amber-600 shadow-xs'],
        ['key' => 'sedang_ditinjau', 'label' => 'Ditinjau', 'count' => (int) ($counts['sedang_ditinjau'] ?? 0), 'active' => 'bg-sky-700 text-white border-sky-700 shadow-xs'],
        ['key' => 'memerlukan_perbaikan', 'label' => 'Perlu Perbaikan', 'count' => (int) ($counts['memerlukan_perbaikan'] ?? 0), 'active' => 'bg-orange-600 text-white border-orange-600 shadow-xs'],
        ['key' => 'terverifikasi', 'label' => 'Terverifikasi', 'count' => (int) ($counts['terverifikasi'] ?? 0), 'active' => 'bg-[#1D3557] text-white border-[#1D3557] shadow-xs'],
        ['key' => 'selesai', 'label' => 'Selesai', 'count' => (int) ($counts['selesai'] ?? 0), 'active' => 'bg-slate-700 text-white border-slate-700 shadow-xs'],
        ['key' => 'ditolak', 'label' => 'Ditolak', 'count' => (int) ($counts['ditolak'] ?? 0), 'active' => 'bg-rose-600 text-white border-rose-600 shadow-xs'],
    ];

    $statusBadgeClass = function (?string $status): string {
        return match ($status) {
            'terverifikasi' => 'bg-emerald-50 text-emerald-700 border border-emerald-200',
            'selesai' => 'bg-slate-100 text-slate-700 border border-slate-200',
            'sedang_ditinjau' => 'bg-sky-50 text-sky-700 border border-sky-200',
            'memerlukan_perbaikan' => 'bg-orange-50 text-orange-700 border border-orange-200',
            'ditolak' => 'bg-rose-50 text-rose-700 border-rose-200',
            default => 'bg-amber-50 text-amber-700 border border-amber-200',
        };
    };

    $waterBadgeClass = function (?string $level): string {
        return match ($level) {
            'sedada_plus' => 'bg-rose-50 text-rose-700 border-rose-200',
            'sepinggang' => 'bg-orange-50 text-orange-700 border-orange-200',
            'selutut' => 'bg-amber-50 text-amber-800 border-amber-200',
            default => 'bg-sky-50 text-sky-700 border-sky-200',
        };
    };

    $drawerSource = $reports->getCollection();
    if ($selectedReport && !$drawerSource->contains('id', $selectedReport->id)) {
        $drawerSource = $drawerSource->push($selectedReport);
    }

    $drawerReports = $drawerSource->mapWithKeys(function ($r) use ($statusLabels, $statusBadgeClass, $waterBadgeClass) {
        return [
            $r->id => [
                'id' => $r->id,
                'update_url' => route('desa.verifikasi.update', $r),
                'action_notify_url' => route('desa.verifikasi.action-notify', $r),
                'report_code' => $r->report_code,
                'reporter_id' => $r->user_id,
                'reporter_avatar_url' => \App\Http\Controllers\ProfileController::avatarUrlFor($r->user_id ? (int) $r->user_id : null),
                'reporter_name' => $r->reporter?->name ?? 'Warga Sambas',
                'created_at_wib' => $r->created_at->copy()->timezone('Asia/Jakarta')->translatedFormat('d F Y, H:i') . ' WIB',
                'status' => $r->status,
                'status_label' => $statusLabels[$r->status] ?? $r->status,
                'status_badge_class' => $statusBadgeClass($r->status),
                'water_level' => $r->water_level,
                'water_level_label' => $r->waterLevelLabel(),
                'water_badge_class' => $waterBadgeClass($r->water_level),
                'verified_depth_cm' => $r->verified_depth_cm,
                'depth_reference' => $r->depth_reference,
                'verified_depth_label' => $r->verifiedDepthLabel(),
                'description' => (string) $r->description,
                'photos' => $r->photoItems('Foto Laporan ' . $r->report_code . ' · ' . ($r->reporter?->name ?? 'Warga Sambas')),
                'photo_url' => $r->photo_path ? route('reports.photo', $r) : null,
                'photo_download_url' => $r->photo_path ? route('reports.photo', [$r, 'download' => 1]) : null,
                'latitude' => (string) $r->latitude,
                'longitude' => (string) $r->longitude,
                'dusun' => (string) ($r->ai_extracted_json['dusun'] ?? 'Belum diketahui'),
                'rt_rw' => (string) ($r->ai_extracted_json['rt_rw'] ?? 'Belum diketahui'),
                'dampak_utama' => (string) ($r->ai_extracted_json['dampak_utama'] ?? 'Belum diketahui'),
                'catatan_ai' => (string) ($r->ai_extracted_json['catatan_ai'] ?? 'Belum diekstrak'),
                'is_duplicate_suspected' => (bool) $r->is_duplicate_suspected,
                'verifier_note' => (string) ($r->verifier_note ?? ''),
            ],
        ];
    });

    $initialDrawerId = null;
    $initialOpenAction = false;
    if ($errors->any() && old('_report_id') && isset($drawerReports[(int) old('_report_id')])) {
        $initialDrawerId = (int) old('_report_id');
    } elseif (session()->has('open_action_report_id') && isset($drawerReports[(int) session('open_action_report_id')])) {
        $initialDrawerId = (int) session('open_action_report_id');
        $initialOpenAction = true;
    } elseif (request()->filled('report_id') && $selectedReport && isset($drawerReports[$selectedReport->id])) {
        $initialDrawerId = $selectedReport->id;
        $initialOpenAction = request()->boolean('open_action');
    }

    $oldFormInputs = $errors->any() ? [
        'report_id' => old('_report_id'),
        'form_type' => old('_form_type'),
        'dusun' => old('dusun'),
        'rt_rw' => old('rt_rw'),
        'water_level' => old('water_level'),
        'verified_depth_cm' => old('verified_depth_cm'),
        'depth_reference' => old('depth_reference'),
        'status' => old('status'),
        'verifier_note' => old('verifier_note'),
        'action_title' => old('action_title'),
        'action_note' => old('action_note'),
        'escalate_bpbd' => (bool) old('escalate_bpbd'),
    ] : null;
@endphp

@php
    $kpiMenunggu = (int) ($counts['menunggu_verifikasi'] ?? 0) + (int) ($counts['sedang_ditinjau'] ?? 0);
    $kpiPerbaikan = (int) ($counts['memerlukan_perbaikan'] ?? 0);
    $kpiTerverifikasi = (int) ($counts['terverifikasi'] ?? 0);
    $kpiSelesai = (int) ($counts['selesai'] ?? 0);
@endphp

<div class="space-y-4 w-full max-w-full">

    <!-- HEADER UTAMA -->
    <header class="bg-white border border-[#E5E9F0] rounded-2xl px-4 py-3 shadow-2xs flex items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
            <div class="w-9 h-9 rounded-xl bg-[#FFF3E8] text-[#EA580C] border border-[#FDBA74]/60 flex items-center justify-center shrink-0 shadow-2xs">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <div class="min-w-0">
                <h1 class="text-sm md:text-base font-extrabold text-[#162A45] tracking-tight leading-tight truncate">
                    Verifikasi Laporan Masuk · Desa {{ $village->name }}
                </h1>
                <p class="text-[11px] text-[#5A6B82] font-medium leading-snug mt-0.5 truncate">
                    Kec. {{ $village->district?->name ?? 'Sambas' }} · Khusus antrean laporan wilayah Desa {{ $village->name }}
                </p>
            </div>
        </div>

        <div class="hidden md:flex items-center gap-2 shrink-0">
            @include('components.profile-badge')
        </div>
    </header>

    <!-- BAR CATAT CEPAT DAMPAK DESA SAAT MENINJAU LAPORAN WARGA -->
    <div class="bg-white border border-[#E5E9F0] rounded-2xl p-3.5 shadow-2xs space-y-3">
        <div class="flex flex-col sm:flex-row sm:flex-wrap sm:items-center sm:justify-between gap-2.5 sm:gap-2">
            <div class="w-full sm:w-auto flex flex-col sm:flex-row sm:flex-wrap sm:items-center gap-1.5 sm:gap-2 text-xs">
                <span class="font-extrabold text-[#162A45]">Dampak Banjir Desa Aktif:</span>
                @if($activeImpact)
                    <span class="w-full sm:w-auto text-center px-2.5 py-1 sm:py-0.5 rounded-full bg-[#FFF3E8] border border-[#FDBA74]/70 text-[#EA580C] font-extrabold font-mono-num">
                        {{ number_format($activeImpact->affected_houses_count, 0, ',', '.') }} Rmh · {{ number_format($activeImpact->affected_kk_count, 0, ',', '.') }} KK · {{ number_format($activeImpact->affected_people_count, 0, ',', '.') }} Jiwa
                        @if($activeImpact->evacuees_count > 0) · {{ number_format($activeImpact->evacuees_count, 0, ',', '.') }} Pengungsi @endif
                    </span>
                    <span class="text-[11px] text-[#5A6B82]">Tanggal {{ $activeImpact->impact_date?->translatedFormat('d M Y') }}</span>
                @else
                    <span class="w-full sm:w-auto text-center px-2.5 py-1 sm:py-0.5 rounded-full bg-[#F8F9FB] border border-[#E5E9F0] text-[#5A6B82] font-bold">Belum ada kejadian aktif tercatat</span>
                @endif
            </div>
            <div class="w-full sm:w-auto grid {{ $activeImpact ? 'grid-cols-2' : 'grid-cols-1' }} sm:flex sm:flex-wrap items-center gap-2">
                @if($activeImpact)
                    <form method="POST" action="{{ route('desa.dampak.resolve', $activeImpact) }}" class="w-full sm:w-auto">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="w-full sm:w-auto h-9 sm:h-8 px-3 rounded-xl border border-emerald-300 bg-emerald-50 hover:bg-emerald-700 text-emerald-800 hover:text-white text-[11px] font-extrabold inline-flex items-center justify-center transition-colors cursor-pointer whitespace-nowrap">
                            Tandai Surut / Selesai
                        </button>
                    </form>
                @endif
                <button type="button"
                        onclick="document.getElementById('verifikasi-quick-impact-form')?.classList.toggle('hidden')"
                        class="w-full sm:w-auto h-9 sm:h-8 px-3 rounded-xl bg-[#162A45] hover:bg-[#F26513] text-white text-[11px] font-extrabold inline-flex items-center justify-center transition-colors cursor-pointer whitespace-nowrap">
                    Catat / Perbarui Dampak
                </button>
            </div>
        </div>

        <form id="verifikasi-quick-impact-form" method="POST" action="{{ route('desa.dampak.store') }}"
              class="hidden pt-3 border-t border-[#F1F5F9] grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2 items-end">
            @csrf
            <div>
                <label for="vq-date" class="block text-[10.5px] font-bold text-[#162A45] mb-1">Tanggal</label>
                <input type="date" id="vq-date" name="impact_date" value="{{ $activeImpact?->impact_date?->format('Y-m-d') ?? now('Asia/Jakarta')->toDateString() }}"
                       class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-[#F8F9FB] focus:bg-white px-2.5 text-xs font-semibold text-[#162A45] focus:border-[#F26513] outline-none">
            </div>
            <div>
                <label for="vq-houses" class="block text-[10.5px] font-bold text-[#162A45] mb-1">Rumah</label>
                <input type="number" id="vq-houses" name="affected_houses_count" min="0" max="500000" step="1" inputmode="numeric" onfocus="this.select()"
                       value="{{ (int) ($activeImpact?->affected_houses_count ?? $village->affected_houses_count ?? 0) }}"
                       class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-[#F8F9FB] focus:bg-white px-2.5 text-xs font-bold font-mono-num text-[#162A45] focus:border-[#F26513] outline-none">
            </div>
            <div>
                <label for="vq-kk" class="block text-[10.5px] font-bold text-[#162A45] mb-1">KK</label>
                <input type="number" id="vq-kk" name="affected_kk_count" min="0" max="500000" step="1" inputmode="numeric" onfocus="this.select()"
                       value="{{ (int) ($activeImpact?->affected_kk_count ?? $village->affected_kk_count ?? 0) }}"
                       class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-[#F8F9FB] focus:bg-white px-2.5 text-xs font-bold font-mono-num text-[#162A45] focus:border-[#F26513] outline-none">
            </div>
            <div>
                <label for="vq-people" class="block text-[10.5px] font-bold text-[#162A45] mb-1">Jiwa</label>
                <input type="number" id="vq-people" name="affected_people_count" min="0" max="500000" step="1" inputmode="numeric" onfocus="this.select()"
                       value="{{ (int) ($activeImpact?->affected_people_count ?? $village->affected_people_count ?? 0) }}"
                       class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-[#F8F9FB] focus:bg-white px-2.5 text-xs font-bold font-mono-num text-[#162A45] focus:border-[#F26513] outline-none">
            </div>
            <div>
                <label for="vq-evacuees" class="block text-[10.5px] font-bold text-[#162A45] mb-1">Pengungsi</label>
                <input type="number" id="vq-evacuees" name="evacuees_count" min="0" max="500000" step="1" inputmode="numeric" onfocus="this.select()"
                       value="{{ (int) ($activeImpact?->evacuees_count ?? 0) }}"
                       class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-[#F8F9FB] focus:bg-white px-2.5 text-xs font-bold font-mono-num text-[#162A45] focus:border-[#F26513] outline-none">
            </div>
            <button type="submit" class="h-9 px-3.5 rounded-xl bg-[#F26513] hover:bg-[#D9530A] text-white text-xs font-extrabold transition-colors cursor-pointer">
                Simpan Dampak
            </button>
        </form>
    </div>

    <!-- 4 KARTU KPI RINGKASAN ANTREAN -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 items-stretch">
        <a href="{{ route('desa.verifikasi') }}"
           class="bg-white border border-[#E5E9F0] hover:border-[#162A45]/40 rounded-2xl px-4 py-3.5 shadow-2xs transition-all flex items-center justify-between gap-2">
            <div>
                <span class="text-[10px] uppercase font-bold text-[#5A6B82] tracking-wider block">Total Laporan</span>
                <span class="text-2xl font-black text-[#162A45] font-mono-num mt-0.5 block">{{ $totalAll }}</span>
                <span class="text-[10.5px] text-[#5A6B82] font-medium">Desa {{ $village->name }}</span>
            </div>
            <div class="w-9 h-9 rounded-xl bg-[#F8F9FB] border border-[#E5E9F0] text-[#162A45] flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 7a2 2 0 012-2h4l2 2h8a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V7z"/>
                </svg>
            </div>
        </a>

        <a href="{{ route('desa.verifikasi', ['status' => 'menunggu_verifikasi']) }}"
           class="bg-white border border-[#E5E9F0] hover:border-amber-400 rounded-2xl px-4 py-3.5 shadow-2xs transition-all flex items-center justify-between gap-2">
            <div>
                <span class="text-[10px] uppercase font-bold text-[#5A6B82] tracking-wider block">Antrean Periksa</span>
                <span class="text-2xl font-black text-amber-600 font-mono-num mt-0.5 block">{{ $kpiMenunggu }}</span>
                <span class="text-[10.5px] text-[#5A6B82] font-medium">Menunggu / Ditinjau</span>
            </div>
            <div class="w-9 h-9 rounded-xl bg-amber-50 border border-amber-200/80 text-amber-700 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
        </a>

        <a href="{{ route('desa.verifikasi', ['status' => 'memerlukan_perbaikan']) }}"
           class="bg-white border border-[#E5E9F0] hover:border-[#F26513] rounded-2xl px-4 py-3.5 shadow-2xs transition-all flex items-center justify-between gap-2">
            <div>
                <span class="text-[10px] uppercase font-bold text-[#5A6B82] tracking-wider block">Perlu Perbaikan</span>
                <span class="text-2xl font-black text-[#EA580C] font-mono-num mt-0.5 block">{{ $kpiPerbaikan }}</span>
                <span class="text-[10.5px] text-[#5A6B82] font-medium">Menunggu revisi warga</span>
            </div>
            <div class="w-9 h-9 rounded-xl bg-[#FFF3E8] border border-[#FDBA74]/60 text-[#EA580C] flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                </svg>
            </div>
        </a>

        <a href="{{ route('desa.verifikasi', ['status' => 'terverifikasi']) }}"
           class="bg-white border border-[#E5E9F0] hover:border-emerald-400 rounded-2xl px-4 py-3.5 shadow-2xs transition-all flex items-center justify-between gap-2">
            <div>
                <span class="text-[10px] uppercase font-bold text-[#5A6B82] tracking-wider block">Terverifikasi / Selesai</span>
                <span class="text-2xl font-black text-emerald-700 font-mono-num mt-0.5 block">{{ $kpiTerverifikasi + $kpiSelesai }}</span>
                <span class="text-[10.5px] text-[#5A6B82] font-medium">{{ $kpiTerverifikasi }} aktif · {{ $kpiSelesai }} selesai</span>
            </div>
            <div class="w-9 h-9 rounded-xl bg-emerald-50 border border-emerald-200/80 text-emerald-700 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
        </a>
    </div>

    <!-- PANEL TERPADU: TOOLBAR FILTER + PENCARIAN + DAFTAR LAPORAN -->
    <div class="bg-white border border-[#E5E9F0] rounded-3xl shadow-2xs overflow-hidden">
        <!-- Bar Filter Status & Pencarian Cepat -->
        <div class="px-4 md:px-5 py-3 bg-[#F8F9FB]/70 border-b border-[#E5E9F0] flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar sm:flex-wrap sm:overflow-visible text-xs font-bold [&>*]:shrink-0">
                @foreach($filterTabs as $tab)
                    @php
                        $isActive = $tab['key'] === null ? !$activeStatus : $activeStatus === $tab['key'];
                        $href = $tab['key'] ? route('desa.verifikasi', ['status' => $tab['key']]) : route('desa.verifikasi');
                    @endphp
                    <a href="{{ $href }}"
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border transition-all {{ $isActive ? $tab['active'] : 'border-transparent text-[#5A6B82] hover:bg-white hover:text-[#162A45]' }}">
                        <span>{{ $tab['label'] }}</span>
                        <span class="px-1.5 py-0.5 rounded-md text-[10px] font-mono-num {{ $isActive ? 'bg-white/20 text-white' : 'bg-[#EEF2F6] text-[#162A45]' }}">
                            {{ $tab['count'] }}
                        </span>
                    </a>
                @endforeach
            </div>

            <div class="relative w-full lg:w-64 shrink-0">
                <svg class="w-3.5 h-3.5 text-[#5A6B82] absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/>
                </svg>
                <input type="search"
                       id="verifikasi-search"
                       oninput="filterVerifikasiRows()"
                       placeholder="Cari kode, pelapor, dusun..."
                       aria-label="Cari laporan warga"
                       class="w-full h-9 pl-8 pr-3 rounded-xl bg-white border border-[#DCE3EC] text-xs font-medium text-[#162A45] placeholder:text-[#5A6B82]/75 focus:border-[#F26513] focus:ring-2 focus:ring-[#F26513]/15 outline-none transition">
            </div>
        </div>

        <!-- Sub-header Daftar -->
        <div class="px-4 md:px-5 py-2.5 border-b border-[#E5E9F0] flex flex-wrap items-center justify-between gap-2 text-xs">
            <div class="flex items-center gap-2 font-extrabold text-[#162A45]">
                <span>Daftar Laporan Warga</span>
                <span id="verifikasi-visible-count" class="px-2 py-0.5 rounded-full bg-[#F8F9FB] border border-[#DCE3EC] text-[#162A45] text-[10px] font-mono-num">{{ $reports->total() }}</span>
            </div>
            <span class="text-[11px] text-[#5A6B82]">Klik baris laporan untuk membuka detail, foto bukti &amp; formulir verifikasi</span>
        </div>

        <!-- Header Kolom Desktop (Sejajar & Seragam dengan Daftar Laporan Warga) -->
        <div class="hidden lg:flex items-center justify-between gap-5 px-5 py-2 bg-[#F8F9FB]/85 border-b border-[#E5E9F0] text-[10.5px] font-bold uppercase tracking-wider text-[#64748B]">
            <div class="flex-1 min-w-0">Laporan</div>
            <div class="w-[300px] shrink-0 border-l border-[#E5E9F0] pl-5 flex items-center justify-between gap-3">
                <span>Status</span>
                <span>Aksi</span>
            </div>
        </div>

        <div class="divide-y divide-[#E5E9F0]">
            @forelse($reports as $report)
                @php
                    $dusunName = trim((string) ($report->ai_extracted_json['dusun'] ?? ''));
                    $hasDusun = $dusunName !== '' && strtolower($dusunName) !== 'belum diketahui' && $dusunName !== '-';
                    $dusunDisplay = $hasDusun
                        ? (\Illuminate\Support\Str::startsWith(strtolower($dusunName), 'dusun')
                            ? ucwords(strtolower($dusunName))
                            : ('Dusun ' . $dusunName))
                        : '';
                    $statusText = match ($report->status) {
                        'terverifikasi' => 'text-emerald-700',
                        'selesai' => 'text-slate-600',
                        'sedang_ditinjau' => 'text-sky-700',
                        'memerlukan_perbaikan' => 'text-[#C2410C]',
                        'ditolak' => 'text-rose-700',
                        default => 'text-amber-700',
                    };
                    $statusDot = match ($report->status) {
                        'terverifikasi' => 'bg-emerald-500',
                        'selesai' => 'bg-slate-400',
                        'sedang_ditinjau' => 'bg-sky-500',
                        'memerlukan_perbaikan' => 'bg-[#F26513]',
                        'ditolak' => 'bg-rose-500',
                        default => 'bg-amber-500',
                    };
                    $rowSearch = strtolower(trim(implode(' ', [
                        $report->report_code,
                        $report->reporter?->name ?? '',
                        $hasDusun ? $dusunName : '',
                        $report->description ?? '',
                        $report->waterLevelLabel(),
                        $statusLabels[$report->status] ?? $report->status,
                    ])));
                @endphp
                <div role="button"
                     tabindex="0"
                     data-report-row="{{ $report->id }}"
                     data-search="{{ $rowSearch }}"
                     onclick="openReportDrawer({{ $report->id }})"
                     onkeydown="if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); openReportDrawer({{ $report->id }}); }"
                     class="verifikasi-row w-full text-left px-4 md:px-5 py-4 hover:bg-[#F8F9FB] transition-colors flex flex-col lg:flex-row lg:items-stretch justify-between gap-3.5 lg:gap-5 cursor-pointer group">

                    <div class="flex items-start gap-3.5 min-w-0 flex-1">
                        <!-- Thumbnail Foto / Placeholder (+Badge Jumlah jika > 1 Foto) -->
                        @php $verifPhotoCount = $report->photoCount(); @endphp
                        @if($verifPhotoCount > 0)
                            <div class="relative w-14 h-14 rounded-xl overflow-hidden border border-[#E5E9F0] bg-[#F8F9FB] shrink-0">
                                <img src="{{ route('reports.photo', $report) }}" alt="Foto {{ $report->report_code }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-200">
                                @if($verifPhotoCount > 1)
                                    <span class="absolute bottom-1 right-1 px-1.5 py-0.5 rounded-md bg-[#162A45]/90 text-white text-[9.5px] font-bold leading-none shadow-xs">
                                        +{{ $verifPhotoCount - 1 }}
                                    </span>
                                @endif
                            </div>
                        @else
                            <div class="w-14 h-14 rounded-xl border border-[#E5E9F0] bg-[#F8F9FB] text-[#94A3B8] flex items-center justify-center shrink-0" title="Tanpa lampiran foto">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                            </div>
                        @endif

                        <!-- Ringkasan Laporan -->
                        <div class="min-w-0 flex-1 space-y-1.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-xs font-mono font-extrabold text-[#162A45] group-hover:text-[#F26513] transition-colors">
                                    {{ $report->report_code }}
                                </span>
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md border text-[10.5px] font-bold {{ $waterBadgeClass($report->water_level) }}">
                                    {{ $report->waterLevelLabel() }}
                                </span>
                                @if($report->verified_depth_cm !== null)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-teal-50 border border-teal-200 text-teal-800 text-[10.5px] font-bold font-mono-num">
                                        {{ $report->verifiedDepthLabel() }}
                                    </span>
                                @endif
                                @if($hasDusun)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-[#F8F9FB] border border-[#E5E9F0] text-[#162A45] text-[10.5px] font-semibold">
                                        {{ $dusunDisplay }}
                                    </span>
                                @endif
                                @if($report->is_duplicate_suspected)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-amber-50 border border-amber-200 text-amber-800 text-[10px] font-bold">
                                        <svg class="w-3 h-3 text-amber-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                        </svg>
                                        <span>Potensi Duplikat</span>
                                    </span>
                                @endif
                            </div>

                            <p class="text-xs sm:text-[13px] text-[#334155] leading-snug line-clamp-2">
                                {{ $report->description }}
                            </p>

                            <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[11px] text-[#5A6B82]">
                                <span class="inline-flex items-center gap-1.5 font-semibold text-[#162A45]">
                                    @include('components.user-avatar', [
                                        'userId' => $report->user_id,
                                        'name' => $report->reporter?->name ?? 'Warga Sambas',
                                        'sizeClass' => 'w-5 h-5 rounded-md text-[9px]',
                                        'bgClass' => 'bg-[#FFF3E8] text-[#EA580C] border border-[#FDBA74]/70',
                                    ])
                                    <span>{{ $report->reporter?->name ?? 'Warga Sambas' }}</span>
                                </span>
                                <span class="text-[#CBD5E1]">·</span>
                                <span class="font-mono-num">{{ $report->created_at->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB</span>
                                <span class="hidden md:inline text-[#94A3B8]">({{ $report->created_at->diffForHumans() }})</span>
                            </div>
                        </div>
                    </div>

                    <!-- Kolom Status & Aksi Terjangkar Garis Pemisah Halus, Tepat di Tengah Vertikal -->
                    <div class="flex items-center justify-between gap-3 shrink-0 pl-0 pt-2.5 border-t border-[#E5E9F0]/80 lg:pt-0 lg:border-t-0 lg:pl-5 lg:w-[300px] lg:border-l lg:border-[#E5E9F0]">
                        <span class="inline-flex items-center justify-start gap-2 text-xs font-bold whitespace-nowrap {{ $statusText }}">
                            <span class="w-2 h-2 rounded-full shrink-0 {{ $statusDot }}"></span>
                            <span>{{ $statusLabels[$report->status] ?? $report->status }}</span>
                        </span>
                        <div class="flex items-center justify-end gap-2 shrink-0">
                            @if($report->status === \App\Models\FloodReport::STATUS_TERVERIFIKASI)
                                <button type="button"
                                        data-quick-action-btn="{{ $report->id }}"
                                        onclick="event.stopPropagation(); openReportDrawer({{ $report->id }}, false, true);"
                                        title="Langsung buka panel kirim notifikasi tindakan lapangan"
                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-[#FDBA74] bg-[#FFF3E8] hover:bg-[#FFE4CC] hover:border-[#F26513] text-[#C2410C] hover:text-[#9A3412] text-[11px] font-bold transition-colors whitespace-nowrap shrink-0 cursor-pointer">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                                    <span>Tindakan</span>
                                </button>
                            @endif
                            <span class="inline-flex items-center justify-end gap-1 text-xs font-semibold text-[#64748B] group-hover:text-[#162A45] transition-colors whitespace-nowrap shrink-0">
                                <span>Periksa</span>
                                <svg class="w-3.5 h-3.5 transition-transform duration-150 group-hover:translate-x-0.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                                </svg>
                            </span>
                        </div>
                    </div>
                </div>
            @empty
                <div class="p-10 text-center text-[#5A6B82] text-xs space-y-1">
                    <p class="font-extrabold text-[#162A45]">Belum ada laporan pada filter ini</p>
                    <p>Pilih tab status lain di atas untuk melihat daftar laporan warga.</p>
                </div>
            @endforelse
        </div>

        <div id="verifikasi-search-empty" class="hidden p-10 text-center text-[#5A6B82] text-xs space-y-1">
            <p class="font-extrabold text-[#162A45]">Tidak ada laporan yang cocok</p>
            <p>Coba ubah kata kunci pencarian atau pilih tab status lain.</p>
        </div>
    </div>

    @if($reports->hasPages())
        <div>
            {{ $reports->links() }}
        </div>
    @endif
</div>

<!-- MODAL TENGAH DETAIL & VERIFIKASI LAPORAN -->
<div id="report-detail-drawer"
     class="native-sheet-backdrop fixed inset-0 z-[80] hidden flex items-center justify-center p-3 sm:p-6"
     role="dialog"
     aria-modal="true"
     aria-labelledby="drawer-report-code">

    <!-- Backdrop Gelap -->
    <div id="drawer-backdrop"
         onclick="closeReportDrawer()"
         class="fixed inset-0 bg-slate-950/55 opacity-0 transition-opacity duration-200"></div>

    <!-- Panel Modal di Tengah -->
    <div id="drawer-panel"
         class="native-sheet-card native-sheet-card--flex relative z-10 w-full max-w-2xl max-h-[90dvh] bg-white rounded-2xl shadow-xl border border-slate-200 flex flex-col overflow-clip opacity-0 scale-95 translate-y-2 transition-all duration-200 ease-out">
        <div class="sm:hidden w-10 h-1 rounded-full bg-slate-300 mx-auto mt-2.5 shrink-0"></div>
        <!-- Header Modal (Shared Across Tabs) -->
        <div class="px-4 py-3 sm:px-6 sm:py-4 border-b border-slate-200 bg-white flex items-start justify-between gap-3 shrink-0">
            <div class="flex items-center gap-3 min-w-0">
                <div id="drawer-avatar-box"
                     class="w-10 h-10 rounded-xl bg-[#162A45] text-white border border-slate-200 font-bold text-xs flex items-center justify-center shrink-0 overflow-hidden">
                    <img id="drawer-avatar-img" src="" alt="Foto profil pelapor" onerror="this.classList.add('hidden'); document.getElementById('drawer-avatar-initial')?.classList.remove('hidden');" class="w-full h-full object-cover hidden">
                    <span id="drawer-avatar-initial">W</span>
                </div>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 id="drawer-report-code" class="text-base font-extrabold text-[#162A45] font-mono tracking-tight">-</h2>
                        <span id="drawer-water-badge" class="px-2 py-0.5 rounded-md border text-[11px] font-bold"></span>
                        <span id="drawer-status-badge" class="px-2 py-0.5 rounded-md text-[11px] font-bold"></span>
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5 truncate">
                        <span id="drawer-reporter-name" class="font-semibold text-slate-700">-</span>
                        <span class="mx-1.5 text-slate-300">·</span>
                        <span id="drawer-created-at" class="text-slate-500">-</span>
                    </p>
                </div>
            </div>

            <button type="button"
                    onclick="closeReportDrawer()"
                    aria-label="Tutup panel detail"
                    class="w-8 h-8 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 text-slate-500 hover:text-[#162A45] flex items-center justify-center transition cursor-pointer shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <!-- Bar Navigasi Tab Modal -->
        <div role="tablist" aria-label="Panel laporan warga"
             class="px-3 sm:px-6 border-b border-slate-200 bg-[#F8F9FB] flex flex-wrap items-center justify-between gap-2 shrink-0">
            <div class="grid grid-cols-2 w-full sm:w-auto sm:flex items-center gap-1 -mb-px">
                <button type="button"
                        id="drawer-tab-verify-btn"
                        role="tab"
                        aria-selected="true"
                        aria-controls="drawer-verify-form"
                        onclick="switchDrawerTab('verify')"
                        class="inline-flex items-center justify-center gap-1.5 px-2.5 sm:px-3.5 py-2.5 text-[11.5px] sm:text-xs font-extrabold border-b-2 border-[#162A45] text-[#162A45] bg-white rounded-t-lg transition-colors cursor-pointer whitespace-nowrap">
                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>Detail &amp; Verifikasi</span>
                </button>
                <button type="button"
                        id="drawer-tab-action-btn"
                        role="tab"
                        aria-selected="false"
                        aria-controls="drawer-action-notify-form"
                        onclick="switchDrawerTab('action')"
                        class="inline-flex items-center justify-center gap-1.5 px-2.5 sm:px-3.5 py-2.5 text-[11.5px] sm:text-xs font-bold border-b-2 border-transparent text-slate-600 hover:text-[#162A45] disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:text-slate-600 rounded-t-lg transition-colors cursor-pointer whitespace-nowrap">
                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
                    </svg>
                    <span>Notifikasi Tindakan</span>
                    <span id="drawer-tab-action-lock-badge" class="hidden px-1.5 py-0.5 rounded bg-slate-200/80 text-slate-500 text-[9.5px] font-bold shrink-0">
                        Terkunci
                    </span>
                </button>
            </div>
            <span id="drawer-action-notify-lock-hint" class="hidden text-[10.5px] font-medium text-slate-500 py-1">
                Simpan Terverifikasi dulu untuk membuka tab ini
            </span>
        </div>

        <form id="drawer-verify-form" method="POST" action="" class="flex flex-col flex-1 min-h-0">
            @csrf
            @method('PATCH')
            <input type="hidden" name="_report_id" id="drawer-hidden-report-id" value="">

            <!-- Isi Modal (Scrollable) -->
            <div class="flex-1 min-h-0 overflow-y-auto px-4 py-3.5 sm:px-6 sm:py-5 space-y-5">

                <!-- 1. Bukti Foto & Laporan Pelapor -->
                <div class="grid grid-cols-1 md:grid-cols-12 gap-4 items-stretch">
                    <div class="md:col-span-5 flex flex-col">
                        <span class="text-[11px] font-bold uppercase tracking-wide text-slate-500 mb-2 flex items-center justify-between">
                            <span>Foto Bukti Lapangan</span>
                            <span id="drawer-photo-count-pill" class="hidden px-2 py-0.5 rounded-md bg-[#FFF3E8] text-[#EA580C] border border-[#FDBA74]/60 text-[10px] font-bold normal-case">1 foto</span>
                        </span>
                        <div id="drawer-photo-container" class="hidden flex flex-col gap-2">
                            <button type="button"
                                    id="drawer-photo-preview-btn"
                                    onclick="openDrawerPhotoLightbox()"
                                    class="group relative w-full h-40 rounded-xl overflow-hidden border border-slate-200 bg-slate-100 cursor-pointer text-left">
                                <img id="drawer-photo-img" src="" alt="Foto bukti banjir" class="w-full h-full object-cover group-hover:scale-[1.02] transition-transform duration-200">
                                <span id="drawer-photo-index-badge" class="hidden absolute top-2 left-2 px-2 py-0.5 rounded-md bg-[#162A45]/85 text-white text-[10px] font-bold">
                                    1 / 1
                                </span>
                                <span class="absolute bottom-2 right-2 px-2 py-0.5 rounded-md bg-slate-950/75 text-white text-[10px] font-semibold">
                                    Perbesar
                                </span>
                            </button>
                            <div id="drawer-photo-thumbs" class="hidden grid grid-cols-3 gap-1.5"></div>
                            <div class="grid grid-cols-2 gap-1.5">
                                <button type="button"
                                        id="drawer-photo-view-btn"
                                        onclick="openDrawerPhotoLightbox()"
                                        class="inline-flex items-center justify-center gap-1.5 px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-[#162A45] text-[11px] font-bold transition cursor-pointer">
                                    <svg class="w-3.5 h-3.5 text-slate-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    </svg>
                                    <span id="drawer-photo-view-label">Lihat Foto</span>
                                </button>
                                <a id="drawer-photo-download-link"
                                   href="#"
                                   download
                                   class="inline-flex items-center justify-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-[#162A45] hover:bg-[#1E3A5F] text-white text-[11px] font-bold transition">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5m0 0l5-5m-5 5V4"/>
                                    </svg>
                                    <span>Unduh Foto</span>
                                </a>
                            </div>
                        </div>
                        <div id="drawer-photo-empty"
                             class="w-full min-h-[140px] flex-1 rounded-xl bg-slate-50 border border-dashed border-slate-200 flex flex-col items-center justify-center text-slate-400 px-3 py-4 text-center gap-1">
                            <svg class="w-5 h-5 text-slate-300 mb-0.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                            <span class="text-xs font-semibold text-slate-500">Tanpa lampiran foto</span>
                            <span class="text-[11px] text-slate-400">Hanya narasi &amp; titik GPS</span>
                        </div>
                    </div>

                    <div class="md:col-span-7 flex flex-col justify-between gap-3">
                        <div class="rounded-xl bg-slate-50 border border-slate-200/80 px-4 py-3.5 flex-1">
                            <span class="block text-[11px] font-bold uppercase tracking-wide text-slate-500 mb-1.5">
                                Laporan Pelapor
                            </span>
                            <p id="drawer-description" class="text-[13px] text-slate-800 leading-relaxed">-</p>
                        </div>

                        <div class="rounded-xl bg-white border border-slate-200 px-3.5 py-2.5 flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <span class="text-[11px] font-semibold text-slate-500 block">Koordinat GPS</span>
                                <span id="drawer-coords-text" class="font-mono text-xs font-bold text-[#162A45]">-</span>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <button type="button"
                                        id="drawer-copy-btn"
                                        onclick="copyReportCoords(this.dataset.coords || '', this)"
                                        class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-[11px] font-bold text-slate-700 transition cursor-pointer">
                                    <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <rect x="9" y="9" width="13" height="13" rx="2" ry="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>
                                    </svg>
                                    <span>Salin</span>
                                </button>
                                <a id="drawer-gmaps-link"
                                   href="#"
                                   target="_blank" rel="noopener noreferrer"
                                   class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-[#162A45] hover:bg-[#1E3A5F] text-white text-[11px] font-bold transition">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    </svg>
                                    <span>Buka Maps</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="border-t border-slate-200/80"></div>

                <!-- 2. Data Wilayah & Tinggi Air (Hanya Baca — Diisi Pelapor) -->
                <div class="space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-xs font-extrabold text-[#162A45]">Data Wilayah &amp; Tinggi Air</h3>
                        <span class="text-[11px] text-slate-500">Data isian pelapor (hanya baca)</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                        <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2">
                            <span class="block text-[11px] font-semibold text-slate-500">Dusun</span>
                            <p id="drawer-view-dusun" class="text-xs font-bold text-[#162A45] mt-0.5 break-words">-</p>
                        </div>
                        <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2">
                            <span class="block text-[11px] font-semibold text-slate-500">RT / RW</span>
                            <p id="drawer-view-rtrw" class="text-xs font-bold text-[#162A45] mt-0.5 break-words">-</p>
                        </div>
                        <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2">
                            <span class="block text-[11px] font-semibold text-slate-500">Ketinggian Air</span>
                            <p id="drawer-view-water" class="text-xs font-bold text-[#162A45] mt-0.5 break-words">-</p>
                        </div>
                    </div>

                    <div id="drawer-impact-box" class="hidden rounded-xl bg-slate-50 border border-slate-200 px-3.5 py-2.5 space-y-1 text-xs">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="text-[11px] font-bold uppercase tracking-wide text-slate-600">Dampak Lapangan</span>
                            <span id="drawer-duplicate-badge" class="hidden inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-amber-100 border border-amber-200 text-amber-800 text-[10px] font-bold">
                                <svg class="w-3 h-3 text-amber-700" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                </svg>
                                <span>Potensi Duplikat (~250m / 3 jam)</span>
                            </span>
                        </div>
                        <p id="drawer-ai-dampak" class="text-slate-700 font-medium">-</p>
                        <p id="drawer-ai-catatan-row" class="hidden text-[11px] text-slate-500">
                            <span id="drawer-ai-catatan"></span>
                        </p>
                    </div>
                </div>

                <div class="border-t border-slate-200/80"></div>

                <!-- 3. Keputusan Verifikasi & Catatan -->
                <div class="space-y-3.5">
                    <div class="space-y-2">
                        <label class="block text-xs font-extrabold text-[#162A45]">Keputusan Verifikasi</label>
                        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-2">
                            <label class="relative block cursor-pointer">
                                <input type="radio" name="status" value="sedang_ditinjau" onchange="updateStatusHint(this.value)" class="peer sr-only drawer-status-radio">
                                <div class="px-3 py-2 rounded-lg border border-slate-200 bg-[#F8F9FB] text-center text-xs font-bold text-slate-700 hover:bg-sky-50 hover:border-sky-300 peer-checked:bg-sky-600 peer-checked:hover:bg-sky-700 peer-checked:text-white peer-checked:border-sky-600 peer-checked:hover:border-sky-700 peer-checked:shadow-xs transition-colors">
                                    Ditinjau
                                </div>
                            </label>
                            <label class="relative block cursor-pointer">
                                <input type="radio" name="status" value="memerlukan_perbaikan" onchange="updateStatusHint(this.value)" class="peer sr-only drawer-status-radio">
                                <div class="px-3 py-2 rounded-lg border border-slate-200 bg-[#F8F9FB] text-center text-xs font-bold text-[#C2410C] hover:bg-[#FFF3E8] hover:border-[#FDBA74] peer-checked:bg-[#F26513] peer-checked:hover:bg-[#D9530A] peer-checked:text-white peer-checked:border-[#F26513] peer-checked:hover:border-[#D9530A] peer-checked:shadow-xs transition-colors">
                                    Perbaikan
                                </div>
                            </label>
                            <label class="relative block cursor-pointer">
                                <input type="radio" name="status" value="terverifikasi" onchange="updateStatusHint(this.value)" class="peer sr-only drawer-status-radio">
                                <div class="px-3 py-2 rounded-lg border border-slate-200 bg-[#F8F9FB] text-center text-xs font-bold text-emerald-700 hover:bg-emerald-50 hover:border-emerald-300 peer-checked:bg-emerald-600 peer-checked:hover:bg-emerald-700 peer-checked:text-white peer-checked:border-emerald-600 peer-checked:hover:border-emerald-700 peer-checked:shadow-xs transition-colors">
                                    Terverifikasi
                                </div>
                            </label>
                            <label class="relative block cursor-pointer">
                                <input type="radio" name="status" value="selesai" onchange="updateStatusHint(this.value)" class="peer sr-only drawer-status-radio">
                                <div class="px-3 py-2 rounded-lg border border-slate-200 bg-[#F8F9FB] text-center text-xs font-bold text-slate-700 hover:bg-slate-100 hover:border-slate-300 peer-checked:bg-[#162A45] peer-checked:hover:bg-[#1E3A5F] peer-checked:text-white peer-checked:border-[#162A45] peer-checked:hover:border-[#1E3A5F] peer-checked:shadow-xs transition-colors">
                                    Selesai
                                </div>
                            </label>
                            <label class="relative block cursor-pointer col-span-2 sm:col-span-1">
                                <input type="radio" name="status" value="ditolak" onchange="updateStatusHint(this.value)" class="peer sr-only drawer-status-radio">
                                <div class="px-3 py-2 rounded-lg border border-slate-200 bg-[#F8F9FB] text-center text-xs font-bold text-rose-700 hover:bg-rose-50 hover:border-rose-300 peer-checked:bg-rose-600 peer-checked:hover:bg-rose-700 peer-checked:text-white peer-checked:border-rose-600 peer-checked:hover:border-rose-700 peer-checked:shadow-xs transition-colors">
                                    Ditolak
                                </div>
                            </label>
                        </div>
                        <p id="drawer-status-hint" class="text-[11px] text-slate-600 bg-slate-50 border border-slate-200 rounded-lg px-3 py-2 leading-relaxed">
                            Pilih status keputusan untuk melihat efeknya pada peta publik &amp; arsip desa.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="space-y-1">
                            <label for="drawer-verified-depth-cm" class="block text-xs font-semibold text-slate-700">Estimasi Kedalaman Terukur (cm) <span class="font-normal text-slate-400">(Opsional)</span></label>
                            <input type="number" id="drawer-verified-depth-cm" name="verified_depth_cm" min="0" max="500"
                                   placeholder="Contoh: 45"
                                   class="w-full h-9 rounded-lg border border-slate-200 px-3 text-xs font-mono-num font-bold text-[#162A45] bg-white placeholder:text-slate-400 focus:border-[#1D3557] focus:ring-2 focus:ring-[#1D3557]/15 outline-none transition">
                        </div>
                        <div class="space-y-1">
                            <label for="drawer-depth-reference" class="block text-xs font-semibold text-slate-700">Patokan Ukur Lapangan <span class="font-normal text-slate-400">(Opsional)</span></label>
                            <select id="drawer-depth-reference" name="depth_reference"
                                    class="w-full h-9 rounded-lg border border-slate-200 px-3 text-xs font-semibold text-[#162A45] bg-white focus:border-[#1D3557] focus:ring-2 focus:ring-[#1D3557]/15 outline-none transition">
                                <option value="">-- Pilih patokan ukur --</option>
                                @foreach(($depthReferences ?? \App\Models\FloodReport::depthReferences()) as $dRefKey => $dRefLabel)
                                    <option value="{{ $dRefKey }}">{{ $dRefLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-0.5 sm:gap-2">
                            <label for="drawer-verifier-note" class="block text-xs font-semibold text-slate-700">Catatan untuk Pelapor</label>
                            <span class="text-[11px] text-slate-500 font-medium">Tampil di riwayat warga · perubahan status otomatis kirim notifikasi</span>
                        </div>
                        <textarea id="drawer-verifier-note" name="verifier_note" rows="2"
                                  placeholder="Contoh: Laporan terverifikasi valid. Tim posko desa sedang menuju lokasi."
                                  class="w-full rounded-lg border border-slate-200 px-3 py-2 text-xs text-slate-800 bg-white placeholder:text-slate-400 focus:border-[#1D3557] focus:ring-2 focus:ring-[#1D3557]/15 outline-none transition"></textarea>
                    </div>
                </div>
            </div>

            <!-- Footer Tab 1 -->
            <div class="px-4 py-3 sm:px-6 sm:py-3.5 border-t border-slate-200 bg-slate-50 flex items-center justify-end gap-2 shrink-0">
                <button type="button"
                        id="drawer-action-notify-btn"
                        onclick="switchDrawerTab('action')"
                        class="hidden inline-flex items-center justify-center gap-1 px-2.5 sm:px-3 py-2 rounded-lg border border-[#FDBA74] bg-[#FFF3E8] hover:bg-[#FFE4CC] hover:border-[#F26513] text-[#C2410C] hover:text-[#9A3412] text-[11.5px] sm:text-xs font-bold transition-colors cursor-pointer whitespace-nowrap">
                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                    <span id="drawer-action-notify-btn-label"><span class="hidden sm:inline">Notifikasi </span>Tindakan &rarr;</span>
                </button>
                <button type="button"
                        onclick="closeReportDrawer()"
                        class="px-3 sm:px-4 py-2 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 text-[11.5px] sm:text-xs font-bold text-slate-700 transition cursor-pointer whitespace-nowrap">
                    Tutup
                </button>
                <button type="submit"
                        class="px-3.5 sm:px-5 py-2 rounded-lg bg-[#162A45] hover:bg-[#1E3A5F] text-white text-[11.5px] sm:text-xs font-extrabold transition-colors inline-flex items-center justify-center gap-1.5 cursor-pointer whitespace-nowrap">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                    </svg>
                    <span>Simpan<span class="hidden sm:inline"> Verifikasi</span></span>
                </button>
            </div>
        </form>

        <!-- Tab 2: Kirim Notifikasi Tindakan Lapangan ke Pelapor (+ Opsional Eskalasi BPBD) -->
        <form id="drawer-action-notify-form" method="POST" action="" class="hidden flex flex-col flex-1 min-h-0 bg-white">
            @csrf
            <input type="hidden" name="_report_id" id="drawer-action-hidden-report-id" value="">
            <input type="hidden" name="_form_type" value="action_notify">

            <div class="flex-1 min-h-0 overflow-y-auto px-4 py-3.5 sm:px-6 sm:py-5 space-y-4">
                @if ($errors->hasAny(['action_notify', 'action_title', 'action_note']))
                    <div id="drawer-action-notify-errors" class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-[11px] font-semibold text-rose-700 space-y-0.5">
                        @foreach (['action_notify', 'action_title', 'action_note'] as $errKey)
                            @error($errKey)
                                <p>{{ $message }}</p>
                            @enderror
                        @endforeach
                    </div>
                @endif
                @if (session('open_action_report_id') && session('success'))
                    <div id="drawer-action-verified-banner" class="hidden rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-xs font-semibold text-emerald-800 flex items-center gap-2">
                        <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        <span>Laporan sudah <strong>Terverifikasi</strong>! Pilih template di bawah untuk langsung mengabari warga/BPBD, atau klik <strong>Tutup</strong>.</span>
                    </div>
                @endif

                <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 flex flex-wrap items-center justify-between gap-2 text-xs">
                    <div>
                        <span class="block text-[10.5px] font-bold uppercase tracking-wide text-slate-500">Tujuan Utama (Warga Pelapor)</span>
                        <span id="drawer-action-recipient-name" class="font-extrabold text-[#162A45]">-</span>
                    </div>
                    <div class="sm:text-right">
                        <span class="block text-[10.5px] font-bold uppercase tracking-wide text-slate-500">Wilayah / Dusun</span>
                        <span id="drawer-action-recipient-dusun" class="font-bold text-slate-700">-</span>
                    </div>
                </div>

                <div class="space-y-2">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-0.5 sm:gap-2">
                        <span class="text-xs font-extrabold text-[#162A45]">Template Cepat Lapangan</span>
                        <span class="text-[11px] text-slate-500">Klik untuk mengisi otomatis</span>
                    </div>
                    <div class="grid grid-cols-2 sm:flex sm:flex-wrap gap-2">
                        @foreach([
                            ['Tim Menuju Lokasi', 'Tim relawan desa sedang menuju titik genangan untuk pengecekan dan bantuan awal.'],
                            ['Evakuasi ke Posko', 'Proses evakuasi warga terdampak menuju posko aman desa sedang berlangsung.'],
                            ['Logistik & Perahu Dikerahkan', 'Bantuan perahu lokal dan paket logistik darurat sedang dikerahkan ke lokasi.'],
                        ] as $tIdx => [$tTitle, $tNote])
                            <button type="button" onclick="fillDrawerActionTemplate({{ json_encode($tTitle) }}, {{ json_encode($tNote) }})"
                                    class="{{ $tIdx === 2 ? 'col-span-2 sm:col-span-1' : '' }} inline-flex items-center justify-center text-center px-3 py-2 sm:py-1.5 rounded-lg bg-[#FFF7F2] border border-[#FDBA74] text-[#C2410C] hover:bg-[#FFE4CC] hover:border-[#F26513] hover:text-[#9A3412] text-[11.5px] sm:text-xs font-bold transition-colors cursor-pointer">
                                {{ $tTitle }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label for="drawer-action-title" class="block text-xs font-bold text-[#162A45]">Judul Tindakan</label>
                    <input type="text" id="drawer-action-title" name="action_title" required maxlength="120"
                           placeholder="Contoh: Tim Menuju Lokasi"
                           class="w-full h-10 rounded-xl border border-slate-200 bg-white px-3.5 text-xs font-semibold text-[#162A45] placeholder:text-slate-400 focus:border-[#F26513] focus:ring-2 focus:ring-[#F26513]/15 outline-none transition">
                </div>

                <div class="space-y-1.5">
                    <label for="drawer-action-note" class="block text-xs font-bold text-[#162A45]">Detail Tindakan Lapangan</label>
                    <textarea id="drawer-action-note" name="action_note" rows="3" required maxlength="600"
                              placeholder="Jelaskan progres penanganan lapangan, lokasi posko evakuasi, atau jenis bantuan yang sedang dikerahkan..."
                              class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs text-[#162A45] placeholder:text-slate-400 focus:border-[#F26513] focus:ring-2 focus:ring-[#F26513]/15 outline-none transition"></textarea>
                </div>

                <label class="flex items-start gap-2.5 rounded-xl border border-[#FDBA74]/80 bg-[#FFF7F2] px-3.5 py-3 cursor-pointer hover:border-[#F26513] transition-colors">
                    <input type="checkbox" id="drawer-action-escalate" name="escalate_bpbd" value="1" class="mt-0.5 rounded border-[#DCE3EC] text-[#F26513] focus:ring-[#F26513]/20">
                    <span class="text-xs leading-snug">
                        <span class="block font-extrabold text-[#162A45]">Eskalasi / teruskan juga ke Admin BPBD</span>
                        <span class="block text-[11px] text-slate-600 mt-0.5">Admin BPBD kabupaten langsung menerima notifikasi level Siaga untuk dukungan perahu, logistik, atau evakuasi lanjutan.</span>
                    </span>
                </label>
            </div>

            <!-- Footer Tab 2 -->
            <div class="px-4 py-3 sm:px-6 sm:py-3.5 border-t border-slate-200 bg-slate-50 flex items-center justify-end gap-2 shrink-0">
                <button type="button"
                        onclick="switchDrawerTab('verify')"
                        class="inline-flex items-center justify-center gap-1 px-2.5 sm:px-3 py-2 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 text-[11.5px] sm:text-xs font-bold text-slate-700 transition cursor-pointer whitespace-nowrap">
                    <span>&larr; <span class="hidden sm:inline">Kembali ke </span>Detail</span>
                </button>
                <button type="button"
                        onclick="closeReportDrawer()"
                        class="px-3 sm:px-4 py-2 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 text-[11.5px] sm:text-xs font-bold text-slate-700 transition cursor-pointer whitespace-nowrap">
                    Tutup
                </button>
                <button type="submit"
                        class="inline-flex items-center justify-center gap-1.5 px-3.5 sm:px-5 py-2 rounded-lg bg-[#F26513] hover:bg-[#D9530A] text-white text-[11.5px] sm:text-xs font-extrabold transition-colors cursor-pointer whitespace-nowrap">
                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                    <span>Kirim<span class="hidden sm:inline"> Notifikasi</span></span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    const jageDrawerReports = @json($drawerReports);
    const jageOldInputs = @json($oldFormInputs);
    const jageInitialDrawerId = @json($initialDrawerId);
    const jageInitialOpenAction = @json($initialOpenAction);
    let jageVerifiedBannerReportId = @json(session('open_action_report_id'));
    let jageDrawerCloseTimer = null;

    function switchDrawerTab(tab) {
        const verifyForm = document.getElementById('drawer-verify-form');
        const actionForm = document.getElementById('drawer-action-notify-form');
        const verifyTabBtn = document.getElementById('drawer-tab-verify-btn');
        const actionTabBtn = document.getElementById('drawer-tab-action-btn');
        if (!verifyForm || !actionForm || !verifyTabBtn || !actionTabBtn) return;

        const targetTab = (tab === 'action' && !actionTabBtn.disabled) ? 'action' : 'verify';
        const isAction = targetTab === 'action';

        verifyForm.classList.toggle('hidden', isAction);
        actionForm.classList.toggle('hidden', !isAction);

        verifyTabBtn.setAttribute('aria-selected', isAction ? 'false' : 'true');
        actionTabBtn.setAttribute('aria-selected', isAction ? 'true' : 'false');

        verifyTabBtn.className = 'inline-flex items-center justify-center gap-1.5 px-2.5 sm:px-3.5 py-2.5 text-[11.5px] sm:text-xs border-b-2 rounded-t-lg transition-colors cursor-pointer whitespace-nowrap '
            + (isAction
                ? 'border-transparent text-slate-600 hover:text-[#162A45] font-bold'
                : 'border-[#162A45] text-[#162A45] bg-white font-extrabold');

        actionTabBtn.className = 'inline-flex items-center justify-center gap-1.5 px-2.5 sm:px-3.5 py-2.5 text-[11.5px] sm:text-xs border-b-2 rounded-t-lg transition-colors cursor-pointer whitespace-nowrap disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:text-slate-600 '
            + (isAction
                ? 'border-[#F26513] text-[#EA580C] bg-white font-extrabold'
                : 'border-transparent text-slate-600 hover:text-[#162A45] font-bold');

        if (isAction) {
            setTimeout(function () {
                document.getElementById('drawer-action-title')?.focus();
            }, 20);
        }
    }

    function toggleDrawerActionNotify(forceState) {
        if (forceState === false) {
            switchDrawerTab('verify');
        } else if (forceState === true) {
            switchDrawerTab('action');
        } else {
            const actionForm = document.getElementById('drawer-action-notify-form');
            const isCurrentlyAction = actionForm && !actionForm.classList.contains('hidden');
            switchDrawerTab(isCurrentlyAction ? 'verify' : 'action');
        }
    }

    function fillDrawerActionTemplate(title, note) {
        const t = document.getElementById('drawer-action-title');
        const n = document.getElementById('drawer-action-note');
        if (t) t.value = title;
        if (n) n.value = note;
    }

    function openReportDrawer(reportId, useOldInputs, autoOpenAction) {
        const data = jageDrawerReports[reportId];
        if (!data) return;

        if (jageDrawerCloseTimer) {
            clearTimeout(jageDrawerCloseTimer);
            jageDrawerCloseTimer = null;
        }

        const drawer = document.getElementById('report-detail-drawer');
        const backdrop = document.getElementById('drawer-backdrop');
        const panel = document.getElementById('drawer-panel');
        const form = document.getElementById('drawer-verify-form');

        form.action = data.update_url;
        const applyOld = Boolean(useOldInputs && jageOldInputs && String(jageOldInputs.report_id) === String(data.id));
        const canSendActionNotify = data.status === 'terverifikasi';
        const actionNotifyBtn = document.getElementById('drawer-action-notify-btn');
        const actionTabBtn = document.getElementById('drawer-tab-action-btn');
        const actionTabLockBadge = document.getElementById('drawer-tab-action-lock-badge');
        const actionNotifyLockHint = document.getElementById('drawer-action-notify-lock-hint');
        const actionNotifyForm = document.getElementById('drawer-action-notify-form');
        const actionHiddenReportId = document.getElementById('drawer-action-hidden-report-id');
        const actionTitleEl = document.getElementById('drawer-action-title');
        const actionNoteEl = document.getElementById('drawer-action-note');
        const actionEscalateEl = document.getElementById('drawer-action-escalate');
        const actionErrorsEl = document.getElementById('drawer-action-notify-errors');
        const actionVerifiedBannerEl = document.getElementById('drawer-action-verified-banner');
        const actionRecipientNameEl = document.getElementById('drawer-action-recipient-name');
        const actionRecipientDusunEl = document.getElementById('drawer-action-recipient-dusun');

        if (actionHiddenReportId) {
            actionHiddenReportId.value = data.id;
        }
        if (actionRecipientNameEl) {
            actionRecipientNameEl.textContent = data.reporter_name || 'Warga Sambas';
        }
        if (actionRecipientDusunEl) {
            actionRecipientDusunEl.textContent = data.dusun || 'Belum diketahui';
        }
        if (actionTabBtn) {
            actionTabBtn.disabled = !canSendActionNotify;
            actionTabBtn.title = canSendActionNotify
                ? 'Kirim update tindakan lapangan ke pelapor (+ opsional eskalasi BPBD)'
                : 'Simpan status menjadi Terverifikasi terlebih dahulu untuk mengirim notifikasi tindakan lapangan';
        }
        if (actionTabLockBadge) {
            actionTabLockBadge.classList.toggle('hidden', canSendActionNotify);
        }
        if (actionNotifyBtn) {
            actionNotifyBtn.classList.toggle('hidden', !canSendActionNotify);
            actionNotifyBtn.disabled = !canSendActionNotify;
        }
        if (actionNotifyLockHint) {
            actionNotifyLockHint.classList.toggle('hidden', canSendActionNotify);
            if (!canSendActionNotify) {
                actionNotifyLockHint.textContent = (data.status === 'selesai' || data.status === 'ditolak')
                    ? 'Terkunci — laporan sudah selesai/ditolak'
                    : 'Simpan Terverifikasi dulu untuk membuka tab ini';
            }
        }
        if (actionNotifyForm) {
            actionNotifyForm.action = data.action_notify_url || '';
        }
        if (actionTitleEl) actionTitleEl.value = '';
        if (actionNoteEl) actionNoteEl.value = '';
        if (actionEscalateEl) actionEscalateEl.checked = false;
        if (actionErrorsEl) {
            actionErrorsEl.classList.toggle('hidden', !(applyOld && jageOldInputs.form_type === 'action_notify'));
        }
        if (actionVerifiedBannerEl) {
            const showVerifiedBanner = Boolean(autoOpenAction && jageVerifiedBannerReportId && String(jageVerifiedBannerReportId) === String(data.id));
            actionVerifiedBannerEl.classList.toggle('hidden', !showVerifiedBanner);
            if (showVerifiedBanner) {
                jageVerifiedBannerReportId = null;
            }
        }
        if (applyOld && jageOldInputs.form_type === 'action_notify' && canSendActionNotify) {
            if (actionTitleEl && jageOldInputs.action_title !== null) actionTitleEl.value = jageOldInputs.action_title || '';
            if (actionNoteEl && jageOldInputs.action_note !== null) actionNoteEl.value = jageOldInputs.action_note || '';
            if (actionEscalateEl) actionEscalateEl.checked = Boolean(jageOldInputs.escalate_bpbd);
            switchDrawerTab('action');
        } else if (autoOpenAction && canSendActionNotify) {
            switchDrawerTab('action');
        } else {
            switchDrawerTab('verify');
        }
        document.getElementById('drawer-hidden-report-id').value = data.id;

        const initialChars = (data.reporter_name || 'W').trim().substring(0, 2).toUpperCase() || 'W';
        const avatarImg = document.getElementById('drawer-avatar-img');
        const avatarInitial = document.getElementById('drawer-avatar-initial');
        const savedReporterPp = data.reporter_avatar_url || (data.reporter_id ? (localStorage.getItem('jagesambas_pp_' + data.reporter_id) || '') : '');
        if (avatarImg && avatarInitial) {
            if (savedReporterPp && savedReporterPp.trim() !== '') {
                avatarImg.setAttribute('src', savedReporterPp);
                avatarImg.classList.remove('hidden');
                avatarInitial.classList.add('hidden');
            } else {
                avatarImg.removeAttribute('src');
                avatarImg.classList.add('hidden');
                avatarInitial.textContent = initialChars;
                avatarInitial.classList.remove('hidden');
            }
        }
        document.getElementById('drawer-report-code').textContent = data.report_code;
        document.getElementById('drawer-reporter-name').textContent = data.reporter_name;
        document.getElementById('drawer-created-at').textContent = data.created_at_wib;

        const waterBadge = document.getElementById('drawer-water-badge');
        waterBadge.textContent = data.water_level_label;
        waterBadge.className = 'px-2 py-0.5 rounded-md border text-[11px] font-bold ' + data.water_badge_class;

        const statusBadge = document.getElementById('drawer-status-badge');
        statusBadge.textContent = data.status_label;
        statusBadge.className = 'px-2 py-0.5 rounded-md text-[11px] font-bold ' + data.status_badge_class;

        const photoContainer = document.getElementById('drawer-photo-container');
        const photoEmpty = document.getElementById('drawer-photo-empty');
        const photoCountPill = document.getElementById('drawer-photo-count-pill');
        window.__drawerActivePhotos = Array.isArray(data.photos) && data.photos.length
            ? data.photos
            : (data.photo_url ? [{ url: data.photo_url, download_url: data.photo_download_url || (data.photo_url + '?download=1'), caption: 'Foto Laporan ' + data.report_code + ' · ' + data.reporter_name }] : []);
        window.__drawerActivePhotoIndex = 0;

        if (window.__drawerActivePhotos.length > 0) {
            if (photoCountPill) {
                photoCountPill.textContent = `${window.__drawerActivePhotos.length} Foto`;
                photoCountPill.classList.toggle('hidden', window.__drawerActivePhotos.length <= 1);
            }
            renderDrawerPhotoGallery();
            photoContainer.classList.remove('hidden');
            photoEmpty.classList.add('hidden');
        } else {
            const photoImg = document.getElementById('drawer-photo-img');
            const photoDownloadLink = document.getElementById('drawer-photo-download-link');
            if (photoImg) photoImg.src = '';
            if (photoDownloadLink) photoDownloadLink.href = '#';
            if (photoCountPill) photoCountPill.classList.add('hidden');
            photoContainer.classList.add('hidden');
            photoEmpty.classList.remove('hidden');
        }

        document.getElementById('drawer-description').textContent = data.description;
        const coordsStr = data.latitude + ', ' + data.longitude;
        document.getElementById('drawer-coords-text').textContent = coordsStr;
        document.getElementById('drawer-copy-btn').dataset.coords = coordsStr;
        document.getElementById('drawer-gmaps-link').href = 'https://www.google.com/maps?q=' + encodeURIComponent(data.latitude + ',' + data.longitude);

        document.getElementById('drawer-view-dusun').textContent = data.dusun || 'Belum diketahui';
        document.getElementById('drawer-view-rtrw').textContent = data.rt_rw || 'Belum diketahui';
        document.getElementById('drawer-view-water').textContent = data.water_level_label || '-';
        const depthCmEl = document.getElementById('drawer-verified-depth-cm');
        const depthRefEl = document.getElementById('drawer-depth-reference');
        if (depthCmEl) {
            depthCmEl.value = applyOld && jageOldInputs.verified_depth_cm !== null
                ? jageOldInputs.verified_depth_cm
                : (data.verified_depth_cm !== null && data.verified_depth_cm !== undefined ? data.verified_depth_cm : '');
        }
        if (depthRefEl) {
            depthRefEl.value = applyOld && jageOldInputs.depth_reference !== null
                ? (jageOldInputs.depth_reference || '')
                : (data.depth_reference || '');
        }
        document.getElementById('drawer-verifier-note').value = applyOld && jageOldInputs.verifier_note !== null ? jageOldInputs.verifier_note : data.verifier_note;

        const targetStatus = applyOld && jageOldInputs.status ? jageOldInputs.status : data.status;
        document.querySelectorAll('.drawer-status-radio').forEach(function (radio) {
            radio.checked = radio.value === targetStatus;
        });
        updateStatusHint(targetStatus);

        const dampakRaw = (data.dampak_utama || '').trim();
        const hasRealDampak = dampakRaw !== '' && dampakRaw.toLowerCase() !== 'belum diketahui';
        const catatanRaw = (data.catatan_ai || '').trim();
        const isDebugNote = catatanRaw === '' || /belum diekstrak|deterministik|anti-halusinasi/i.test(catatanRaw);
        const impactBox = document.getElementById('drawer-impact-box');
        const catatanRow = document.getElementById('drawer-ai-catatan-row');
        document.getElementById('drawer-ai-dampak').textContent = hasRealDampak ? dampakRaw : 'Belum dirinci pelapor';
        document.getElementById('drawer-duplicate-badge').classList.toggle('hidden', !data.is_duplicate_suspected);
        if (catatanRow) {
            document.getElementById('drawer-ai-catatan').textContent = isDebugNote ? '' : catatanRaw;
            catatanRow.classList.toggle('hidden', isDebugNote);
        }
        if (impactBox) {
            impactBox.classList.toggle('hidden', !hasRealDampak && !data.is_duplicate_suspected && isDebugNote);
        }

        document.querySelectorAll('[data-report-row]').forEach(function (row) {
            const match = String(row.dataset.reportRow) === String(reportId);
            row.classList.toggle('bg-slate-50', match);
        });

        drawer.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');

        if (panel) panel.scrollTop = 0;
        const verifyScrollEl = form?.querySelector('.overflow-y-auto');
        if (verifyScrollEl) verifyScrollEl.scrollTop = 0;
        const actionScrollEl = actionNotifyForm?.querySelector('.overflow-y-auto');
        if (actionScrollEl) actionScrollEl.scrollTop = 0;

        requestAnimationFrame(function () {
            backdrop.classList.remove('opacity-0');
            panel.classList.remove('opacity-0', 'scale-95', 'translate-y-2');
        });
    }

    function closeReportDrawer() {
        const drawer = document.getElementById('report-detail-drawer');
        const backdrop = document.getElementById('drawer-backdrop');
        const panel = document.getElementById('drawer-panel');
        if (!drawer || drawer.classList.contains('hidden')) return;

        backdrop.classList.add('opacity-0');
        panel.classList.add('opacity-0', 'scale-95', 'translate-y-2');
        document.body.classList.remove('overflow-hidden');

        if (window.history && window.location.search.includes('report_id=')) {
            const url = new URL(window.location.href);
            url.searchParams.delete('report_id');
            window.history.replaceState({}, '', url.toString());
        }

        jageDrawerCloseTimer = setTimeout(function () {
            drawer.classList.add('hidden');
        }, 180);
    }

    function updateStatusHint(status) {
        const hintEl = document.getElementById('drawer-status-hint');
        if (!hintEl) return;
        const map = {
            sedang_ditinjau: 'Ditinjau: Laporan sedang diperiksa lapangan oleh operator desa dan belum tayang di peta publik.',
            memerlukan_perbaikan: 'Perbaikan: Pelapor diminta melengkapi/memperbaiki data atau foto sebelum diverifikasi ulang.',
            terverifikasi: 'Terverifikasi: Banjir valid & masih berlangsung — titik banjir langsung TAYANG AKTIF di peta publik sebagai peringatan warga.',
            selesai: 'Selesai: Banjir sudah surut / penanganan tuntas — titik banjir ditarik dari peta aktif dan masuk arsip riwayat desa.',
            ditolak: 'Ditolak: Laporan tidak valid, duplikat, atau bukan kejadian banjir — tidak ditayangkan ke peta publik.'
        };
        hintEl.textContent = map[status] || 'Pilih status keputusan untuk melihat efeknya pada peta publik & arsip desa.';
    }

    function renderDrawerPhotoGallery() {
        const photos = Array.isArray(window.__drawerActivePhotos) ? window.__drawerActivePhotos : [];
        const idx = Math.max(0, Math.min(window.__drawerActivePhotoIndex || 0, photos.length - 1));
        const current = photos[idx];
        if (!current) return;

        const photoImg = document.getElementById('drawer-photo-img');
        const photoDownloadLink = document.getElementById('drawer-photo-download-link');
        const idxBadge = document.getElementById('drawer-photo-index-badge');
        const viewLabel = document.getElementById('drawer-photo-view-label');
        const thumbsWrap = document.getElementById('drawer-photo-thumbs');

        if (photoImg) photoImg.src = current.url;
        if (photoDownloadLink) photoDownloadLink.href = current.download_url || current.url;

        const multi = photos.length > 1;
        if (idxBadge) {
            idxBadge.textContent = `${idx + 1} / ${photos.length}`;
            idxBadge.classList.toggle('hidden', !multi);
        }
        if (viewLabel) {
            viewLabel.textContent = multi ? `Galeri (${photos.length})` : 'Lihat Foto';
        }
        if (thumbsWrap) {
            thumbsWrap.innerHTML = '';
            thumbsWrap.classList.toggle('hidden', !multi);
            if (multi) {
                photos.forEach(function (item, i) {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.onclick = function () {
                        window.__drawerActivePhotoIndex = i;
                        renderDrawerPhotoGallery();
                    };
                    btn.className = 'relative h-12 rounded-lg overflow-hidden border-2 transition cursor-pointer bg-slate-100 ' + (i === idx ? 'border-[#F26513] ring-2 ring-[#F26513]/20' : 'border-slate-200 opacity-75 hover:opacity-100');
                    btn.innerHTML = `<img src="${item.url}" alt="Foto ${i + 1}" class="w-full h-full object-cover"><span class="absolute bottom-0.5 right-0.5 px-1 rounded bg-[#162A45]/80 text-white text-[8.5px] font-bold leading-none">${i + 1}</span>`;
                    thumbsWrap.appendChild(btn);
                });
            }
        }
    }

    function openDrawerPhotoLightbox() {
        const photos = Array.isArray(window.__drawerActivePhotos) ? window.__drawerActivePhotos : [];
        if (!photos.length) return;
        openPhotoLightbox(photos, window.__drawerActivePhotoIndex || 0);
    }

    function copyReportCoords(text, btn) {
        if (!navigator.clipboard || !text) return;
        navigator.clipboard.writeText(text).then(function () {
            const label = btn.querySelector('span');
            if (!label) return;
            const prev = label.textContent;
            label.textContent = 'Tersalin';
            setTimeout(function () { label.textContent = prev; }, 1600);
        });
    }

    function filterVerifikasiRows() {
        const q = (document.getElementById('verifikasi-search')?.value || '').trim().toLowerCase();
        const rows = document.querySelectorAll('.verifikasi-row');
        let visible = 0;
        rows.forEach(function (row) {
            const match = !q || (row.dataset.search || '').includes(q);
            row.classList.toggle('hidden', !match);
            if (match) visible++;
        });
        const countEl = document.getElementById('verifikasi-visible-count');
        if (countEl) countEl.textContent = String(visible);
        const emptyEl = document.getElementById('verifikasi-search-empty');
        if (emptyEl) emptyEl.classList.toggle('hidden', !(rows.length > 0 && visible === 0));
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeReportDrawer();
        }
    });

    document.addEventListener('DOMContentLoaded', function () {
        if (jageInitialDrawerId) {
            openReportDrawer(jageInitialDrawerId, true, Boolean(jageInitialOpenAction));
        }
    });
</script>
@endsection
