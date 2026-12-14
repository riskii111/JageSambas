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
                'reporter_name' => $r->reporter?->name ?? 'Warga Sambas',
                'created_at_wib' => $r->created_at->copy()->timezone('Asia/Jakarta')->translatedFormat('d F Y, H:i') . ' WIB',
                'status' => $r->status,
                'status_label' => $statusLabels[$r->status] ?? $r->status,
                'status_badge_class' => $statusBadgeClass($r->status),
                'water_level' => $r->water_level,
                'water_level_label' => $r->waterLevelLabel(),
                'water_badge_class' => $waterBadgeClass($r->water_level),
                'description' => (string) $r->description,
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
    if ($errors->any() && old('_report_id') && isset($drawerReports[(int) old('_report_id')])) {
        $initialDrawerId = (int) old('_report_id');
    } elseif (request()->filled('report_id') && $selectedReport && isset($drawerReports[$selectedReport->id])) {
        $initialDrawerId = $selectedReport->id;
    }

    $oldFormInputs = $errors->any() ? [
        'report_id' => old('_report_id'),
        'dusun' => old('dusun'),
        'rt_rw' => old('rt_rw'),
        'water_level' => old('water_level'),
        'status' => old('status'),
        'verifier_note' => old('verifier_note'),
    ] : null;
@endphp

<div class="space-y-4 w-full max-w-full pb-20">

    <!-- HEADER UTAMA -->
    <header class="bg-white border border-slate-200/90 rounded-2xl px-4 py-3 shadow-2xs flex items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
            <div class="w-9 h-9 rounded-xl bg-[#FFF3E8] text-[#EA580C] border border-[#FDBA74]/60 flex items-center justify-center shrink-0 shadow-xs">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <div class="min-w-0">
                <h1 class="text-sm md:text-base font-extrabold text-[#162A45] tracking-tight leading-tight truncate">
                    Verifikasi Laporan Masuk · Desa {{ $village->name }}
                </h1>
                <p class="text-[11px] text-slate-500 font-medium leading-snug mt-0.5 truncate">
                    Kec. {{ $village->district?->name ?? 'Sambas' }} · Menampilkan khusus laporan wilayah Desa {{ $village->name }} (laporan desa lain ditangani operator desa terkait / Admin BPBD)
                </p>
            </div>
        </div>

        <div class="flex items-center gap-2 shrink-0">
            <button type="button"
                    id="btn-operator-alert-toggle"
                    onclick="toggleOperatorAlertPreference()"
                    title="Aktifkan/matikan notifikasi pop-up & suara saat laporan baru masuk"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 hover:bg-[#F26513]/10 text-[#162A45] text-[11px] font-bold transition-colors cursor-pointer">
                <svg class="w-3.5 h-3.5 text-[#F26513]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                </svg>
                <span id="operator-alert-toggle-label" class="hidden sm:inline">Notifikasi Masuk: Aktif</span>
            </button>
            @include('components.profile-badge')
        </div>
    </header>

    <!-- FILTER STATUS FULL-WIDTH -->
    <div class="bg-white border border-slate-200/90 rounded-2xl p-2 shadow-2xs flex items-center gap-1.5 overflow-x-auto no-scrollbar sm:flex-wrap sm:overflow-visible text-xs font-bold [&>*]:shrink-0">
        @foreach($filterTabs as $tab)
            @php
                $isActive = $tab['key'] === null ? !$activeStatus : $activeStatus === $tab['key'];
                $href = $tab['key'] ? route('desa.verifikasi', ['status' => $tab['key']]) : route('desa.verifikasi');
            @endphp
            <a href="{{ $href }}"
               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border transition-all {{ $isActive ? $tab['active'] : 'border-transparent text-slate-600 hover:bg-slate-100/80 hover:text-[#162A45]' }}">
                <span>{{ $tab['label'] }}</span>
                <span class="px-1.5 py-0.5 rounded-md text-[10px] font-mono-num {{ $isActive ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' }}">
                    {{ $tab['count'] }}
                </span>
            </a>
        @endforeach
    </div>

    <!-- DAFTAR LIST LAPORAN FULL-WIDTH -->
    <div class="bg-white border border-slate-200/90 rounded-2xl shadow-2xs overflow-hidden">
        <div class="px-4 md:px-5 py-3 bg-slate-50/70 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2 text-xs">
            <div class="flex items-center gap-2 font-extrabold text-[#162A45]">
                <span>Daftar Laporan Warga</span>
                <span class="px-2 py-0.5 rounded-md bg-slate-200/70 text-slate-700 text-[10px] font-mono-num">{{ $reports->total() }}</span>
            </div>
            <span class="text-[11px] text-slate-500">Klik baris laporan untuk membuka detail &amp; formulir verifikasi</span>
        </div>

        <div class="divide-y divide-slate-100">
            @forelse($reports as $report)
                @php
                    $dusunName = $report->ai_extracted_json['dusun'] ?? null;
                    $hasDusun = $dusunName && strtolower(trim((string) $dusunName)) !== 'belum diketahui';
                @endphp
                <button type="button"
                        data-report-row="{{ $report->id }}"
                        onclick="openReportDrawer({{ $report->id }})"
                        class="w-full text-left px-4 md:px-5 py-3.5 hover:bg-slate-50/90 transition-colors flex flex-col sm:flex-row sm:items-center justify-between gap-3 cursor-pointer group">

                    <div class="flex items-start sm:items-center gap-3.5 min-w-0 flex-1">
                        <!-- Thumbnail Foto / Ikon -->
                        @if($report->photo_path)
                            <div class="w-12 h-12 rounded-xl overflow-hidden border border-slate-200 bg-slate-100 shrink-0">
                                <img src="{{ route('reports.photo', $report) }}" alt="Foto {{ $report->report_code }}" class="w-full h-full object-cover">
                            </div>
                        @else
                            <div class="w-12 h-12 rounded-xl border border-slate-200/80 bg-slate-50 text-slate-300 flex items-center justify-center shrink-0" title="Tanpa lampiran foto">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                            </div>
                        @endif

                        <!-- Ringkasan Laporan -->
                        <div class="min-w-0 flex-1 space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-xs font-mono font-extrabold text-[#162A45] group-hover:text-[#1D3557] transition-colors">
                                    {{ $report->report_code }}
                                </span>
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md border text-[11px] font-bold {{ $waterBadgeClass($report->water_level) }}">
                                    {{ $report->waterLevelLabel() }}
                                </span>
                                @if($hasDusun)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 text-[10px] font-semibold">
                                        Dusun {{ $dusunName }}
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

                            <p class="text-xs text-slate-600 line-clamp-1">
                                {{ $report->description }}
                            </p>

                            <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[11px] text-slate-400">
                                <span class="inline-flex items-center gap-1.5 font-medium text-slate-600">
                                    @include('components.user-avatar', [
                                        'userId' => $report->user_id,
                                        'name' => $report->reporter?->name ?? 'Warga Sambas',
                                        'sizeClass' => 'w-5 h-5 rounded-md text-[9px]',
                                        'bgClass' => 'bg-[#FFF3E8] text-[#EA580C] border border-[#FDBA74]/70',
                                    ])
                                    <span>{{ $report->reporter?->name ?? 'Warga Sambas' }}</span>
                                </span>
                                <span>·</span>
                                <span>{{ $report->created_at->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB</span>
                                <span class="hidden md:inline">({{ $report->created_at->diffForHumans() }})</span>
                            </div>
                        </div>
                    </div>

                    <!-- Status & Tombol Periksa -->
                    <div class="flex items-center justify-between sm:justify-end gap-2.5 shrink-0 pl-16 sm:pl-0">
                        <span class="px-2.5 py-1 rounded-md text-[11px] font-bold {{ $statusBadgeClass($report->status) }}">
                            {{ $statusLabels[$report->status] ?? $report->status }}
                        </span>
                        <span class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white group-hover:bg-[#162A45] group-hover:border-[#162A45] text-slate-700 group-hover:text-white text-[11px] font-bold transition-colors">
                            <span>Periksa</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                            </svg>
                        </span>
                    </div>
                </button>
            @empty
                <div class="p-10 text-center text-slate-400 text-xs space-y-1">
                    <p class="font-bold text-slate-600">Belum ada laporan pada filter ini</p>
                    <p>Pilih tab status lain di atas untuk melihat daftar laporan warga.</p>
                </div>
            @endforelse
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
     class="fixed inset-0 z-[70] hidden flex items-center justify-center p-3 sm:p-6"
     role="dialog"
     aria-modal="true"
     aria-labelledby="drawer-report-code">

    <!-- Backdrop Gelap -->
    <div id="drawer-backdrop"
         onclick="closeReportDrawer()"
         class="fixed inset-0 bg-slate-950/55 opacity-0 transition-opacity duration-200"></div>

    <!-- Panel Modal di Tengah -->
    <div id="drawer-panel"
         class="relative z-10 w-full max-w-2xl max-h-[90vh] bg-white rounded-2xl shadow-xl border border-slate-200 flex flex-col overflow-hidden opacity-0 scale-95 translate-y-2 transition-all duration-200 ease-out">
        <form id="drawer-verify-form" method="POST" action="" class="flex flex-col max-h-[90vh]">
            @csrf
            @method('PATCH')
            <input type="hidden" name="_report_id" id="drawer-hidden-report-id" value="">

            <!-- Header Modal -->
            <div class="px-5 py-4 sm:px-6 border-b border-slate-200 bg-white flex items-start justify-between gap-3 shrink-0">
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

            <!-- Isi Modal (Scrollable) -->
            <div class="flex-1 overflow-y-auto px-5 py-4 sm:px-6 sm:py-5 space-y-5">

                <!-- 1. Bukti Foto & Laporan Pelapor -->
                <div class="grid grid-cols-1 md:grid-cols-12 gap-4 items-stretch">
                    <div class="md:col-span-5 flex flex-col">
                        <span class="text-[11px] font-bold uppercase tracking-wide text-slate-500 mb-2">
                            Foto Bukti Lapangan
                        </span>
                        <div id="drawer-photo-container" class="hidden flex flex-col gap-2">
                            <button type="button"
                                    id="drawer-photo-preview-btn"
                                    onclick="openPhotoLightbox(this.dataset.photoUrl || '', this.dataset.downloadUrl || '', this.dataset.caption || 'Foto Bukti Lapangan')"
                                    class="group relative w-full h-40 rounded-xl overflow-hidden border border-slate-200 bg-slate-100 cursor-pointer text-left">
                                <img id="drawer-photo-img" src="" alt="Foto bukti banjir" class="w-full h-full object-cover group-hover:scale-[1.02] transition-transform duration-200">
                                <span class="absolute bottom-2 right-2 px-2 py-0.5 rounded-md bg-slate-950/75 text-white text-[10px] font-semibold">
                                    Perbesar
                                </span>
                            </button>
                            <div class="grid grid-cols-2 gap-1.5">
                                <button type="button"
                                        id="drawer-photo-view-btn"
                                        onclick="openPhotoLightbox(this.dataset.photoUrl || '', this.dataset.downloadUrl || '', this.dataset.caption || 'Foto Bukti Lapangan')"
                                        class="inline-flex items-center justify-center gap-1.5 px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-[#162A45] text-[11px] font-bold transition cursor-pointer">
                                    <svg class="w-3.5 h-3.5 text-slate-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    </svg>
                                    <span>Lihat Foto</span>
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
                            <label class="cursor-pointer">
                                <input type="radio" name="status" value="sedang_ditinjau" onchange="updateStatusHint(this.value)" class="peer sr-only drawer-status-radio">
                                <div class="px-3 py-2 rounded-lg border border-slate-200 bg-white text-center text-xs font-bold text-slate-700 hover:bg-slate-50 hover:border-sky-300 peer-checked:bg-sky-600 peer-checked:text-white peer-checked:border-sky-600 transition-colors">
                                    Ditinjau
                                </div>
                            </label>
                            <label class="cursor-pointer">
                                <input type="radio" name="status" value="memerlukan_perbaikan" onchange="updateStatusHint(this.value)" class="peer sr-only drawer-status-radio">
                                <div class="px-3 py-2 rounded-lg border border-slate-200 bg-white text-center text-xs font-bold text-orange-700 hover:bg-orange-50/40 hover:border-orange-300 peer-checked:bg-orange-600 peer-checked:text-white peer-checked:border-orange-600 transition-colors">
                                    Perbaikan
                                </div>
                            </label>
                            <label class="cursor-pointer">
                                <input type="radio" name="status" value="terverifikasi" onchange="updateStatusHint(this.value)" class="peer sr-only drawer-status-radio">
                                <div class="px-3 py-2 rounded-lg border border-slate-200 bg-white text-center text-xs font-bold text-emerald-700 hover:bg-emerald-50/40 hover:border-emerald-400 peer-checked:bg-[#1D3557] peer-checked:text-white peer-checked:border-[#1D3557] transition-colors">
                                    Terverifikasi
                                </div>
                            </label>
                            <label class="cursor-pointer">
                                <input type="radio" name="status" value="selesai" onchange="updateStatusHint(this.value)" class="peer sr-only drawer-status-radio">
                                <div class="px-3 py-2 rounded-lg border border-slate-200 bg-white text-center text-xs font-bold text-slate-700 hover:bg-slate-50 hover:border-slate-400 peer-checked:bg-slate-700 peer-checked:text-white peer-checked:border-slate-700 transition-colors">
                                    Selesai
                                </div>
                            </label>
                            <label class="cursor-pointer col-span-2 sm:col-span-1">
                                <input type="radio" name="status" value="ditolak" onchange="updateStatusHint(this.value)" class="peer sr-only drawer-status-radio">
                                <div class="px-3 py-2 rounded-lg border border-slate-200 bg-white text-center text-xs font-bold text-rose-700 hover:bg-rose-50/40 hover:border-rose-300 peer-checked:bg-rose-600 peer-checked:text-white peer-checked:border-rose-600 transition-colors">
                                    Ditolak
                                </div>
                            </label>
                        </div>
                        <p id="drawer-status-hint" class="text-[11px] text-slate-600 bg-slate-50 border border-slate-200 rounded-lg px-3 py-2 leading-relaxed">
                            Pilih status keputusan untuk melihat efeknya pada peta publik &amp; arsip desa.
                        </p>
                    </div>

                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <label for="drawer-verifier-note" class="block text-xs font-semibold text-slate-700">Catatan untuk Pelapor</label>
                            <span class="text-[11px] text-slate-500 font-medium">Tampil di riwayat laporan warga</span>
                        </div>
                        <textarea id="drawer-verifier-note" name="verifier_note" rows="2"
                                  placeholder="Contoh: Laporan terverifikasi valid. Tim posko desa sedang menuju lokasi."
                                  class="w-full rounded-lg border border-slate-200 px-3 py-2 text-xs text-slate-800 bg-white placeholder:text-slate-400 focus:border-[#1D3557] focus:ring-2 focus:ring-[#1D3557]/15 outline-none transition"></textarea>
                    </div>
                </div>
            </div>

            <!-- Footer Modal -->
            <div class="px-5 py-3.5 sm:px-6 border-t border-slate-200 bg-slate-50 flex flex-wrap items-center justify-between gap-2.5 shrink-0">
                <button type="button"
                        onclick="toggleDrawerActionNotify()"
                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-[#FDBA74] bg-[#FFF3E8] hover:bg-[#F26513] text-[#EA580C] hover:text-white text-xs font-bold transition-colors cursor-pointer">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                    <span>Kirim Notifikasi Tindakan</span>
                </button>
                <div class="flex items-center gap-2 ml-auto">
                    <button type="button"
                            onclick="closeReportDrawer()"
                            class="px-4 py-2 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 text-xs font-bold text-slate-700 transition cursor-pointer">
                        Tutup
                    </button>
                    <button type="submit"
                            class="px-5 py-2 rounded-lg bg-[#162A45] hover:bg-[#1E3A5F] text-white text-xs font-extrabold transition-colors flex items-center justify-center gap-2 cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                        </svg>
                        <span>Simpan Verifikasi</span>
                    </button>
                </div>
            </div>
        </form>

        <!-- Panel Terpisah: Kirim Notifikasi Tindakan Lapangan ke Pelapor (+ Opsional Eskalasi BPBD) -->
        <form id="drawer-action-notify-form" method="POST" action="" class="hidden px-5 py-4 sm:px-6 border-t border-[#FDBA74]/80 bg-[#FFF7F2] space-y-2.5 shrink-0">
            @csrf
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-extrabold text-[#162A45]">Kirim Notifikasi Tindakan Lapangan</span>
                <button type="button" onclick="toggleDrawerActionNotify(false)" class="text-xs font-bold text-[#5A6B82] hover:text-[#162A45] cursor-pointer">&times;</button>
            </div>
            <div class="flex flex-wrap gap-1.5">
                @foreach([
                    ['Tim Menuju Lokasi', 'Tim relawan desa sedang menuju titik genangan untuk pengecekan dan bantuan awal.'],
                    ['Evakuasi ke Posko', 'Proses evakuasi warga terdampak menuju posko aman desa sedang berlangsung.'],
                    ['Logistik & Perahu Dikerahkan', 'Bantuan perahu lokal dan paket logistik darurat sedang dikerahkan ke lokasi.'],
                ] as [$tTitle, $tNote])
                    <button type="button" onclick="fillDrawerActionTemplate({{ json_encode($tTitle) }}, {{ json_encode($tNote) }})"
                            class="px-2 py-0.5 rounded-md bg-white border border-[#FDBA74] text-[#EA580C] hover:bg-[#F26513] hover:text-white text-[10px] font-bold transition-colors cursor-pointer">
                        {{ $tTitle }}
                    </button>
                @endforeach
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                <input type="text" id="drawer-action-title" name="action_title" required maxlength="120" placeholder="Judul tindakan (mis. Tim Menuju Lokasi)"
                       class="h-8 rounded-lg border border-[#DCE3EC] bg-white px-2.5 text-xs text-[#162A45] focus:border-[#F26513] outline-none">
                <input type="text" id="drawer-action-note" name="action_note" required maxlength="600" placeholder="Detail singkat tindakan lapangan..."
                       class="h-8 rounded-lg border border-[#DCE3EC] bg-white px-2.5 text-xs text-[#162A45] focus:border-[#F26513] outline-none">
            </div>
            <div class="flex flex-wrap items-center justify-between gap-2">
                <label class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-[#162A45] cursor-pointer">
                    <input type="checkbox" name="escalate_bpbd" value="1" class="rounded border-[#DCE3EC] text-[#F26513]">
                    <span>Eskalasi / teruskan juga ke Admin BPBD</span>
                </label>
                <button type="submit" class="px-4 py-1.5 rounded-lg bg-[#F26513] hover:bg-[#D9530A] text-white text-xs font-extrabold cursor-pointer">
                    Kirim Notifikasi
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    const jageDrawerReports = @json($drawerReports);
    const jageOldInputs = @json($oldFormInputs);
    const jageInitialDrawerId = @json($initialDrawerId);
    let jageDrawerCloseTimer = null;

    function toggleDrawerActionNotify(forceState) {
        const panel = document.getElementById('drawer-action-notify-form');
        if (!panel) return;
        if (typeof forceState === 'boolean') {
            panel.classList.toggle('hidden', !forceState);
        } else {
            panel.classList.toggle('hidden');
        }
    }

    function fillDrawerActionTemplate(title, note) {
        const t = document.getElementById('drawer-action-title');
        const n = document.getElementById('drawer-action-note');
        if (t) t.value = title;
        if (n) n.value = note;
    }

    function openReportDrawer(reportId, useOldInputs) {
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
        const actionNotifyForm = document.getElementById('drawer-action-notify-form');
        if (actionNotifyForm) {
            actionNotifyForm.action = data.action_notify_url || '';
            actionNotifyForm.classList.add('hidden');
        }
        document.getElementById('drawer-hidden-report-id').value = data.id;

        const initialChars = (data.reporter_name || 'W').trim().substring(0, 2).toUpperCase() || 'W';
        const avatarImg = document.getElementById('drawer-avatar-img');
        const avatarInitial = document.getElementById('drawer-avatar-initial');
        const savedReporterPp = data.reporter_id ? (localStorage.getItem('jagesambas_pp_' + data.reporter_id) || '') : '';
        if (avatarImg && avatarInitial) {
            if (savedReporterPp && savedReporterPp.trim() !== '') {
                avatarImg.src = savedReporterPp;
                avatarImg.classList.remove('hidden');
                avatarInitial.classList.add('hidden');
            } else {
                avatarImg.src = '';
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
        const photoPreviewBtn = document.getElementById('drawer-photo-preview-btn');
        const photoViewBtn = document.getElementById('drawer-photo-view-btn');
        const photoDownloadLink = document.getElementById('drawer-photo-download-link');
        const photoImg = document.getElementById('drawer-photo-img');
        const photoEmpty = document.getElementById('drawer-photo-empty');
        if (data.photo_url) {
            const caption = 'Foto Laporan ' + data.report_code + ' · ' + data.reporter_name;
            const dlUrl = data.photo_download_url || (data.photo_url + '?download=1');
            photoImg.src = data.photo_url;
            if (photoPreviewBtn) {
                photoPreviewBtn.dataset.photoUrl = data.photo_url;
                photoPreviewBtn.dataset.downloadUrl = dlUrl;
                photoPreviewBtn.dataset.caption = caption;
            }
            if (photoViewBtn) {
                photoViewBtn.dataset.photoUrl = data.photo_url;
                photoViewBtn.dataset.downloadUrl = dlUrl;
                photoViewBtn.dataset.caption = caption;
            }
            if (photoDownloadLink) photoDownloadLink.href = dlUrl;
            photoContainer.classList.remove('hidden');
            photoEmpty.classList.add('hidden');
        } else {
            photoImg.src = '';
            if (photoDownloadLink) photoDownloadLink.href = '#';
            photoContainer.classList.add('hidden');
            photoEmpty.classList.remove('hidden');
        }

        document.getElementById('drawer-description').textContent = data.description;
        const coordsStr = data.latitude + ', ' + data.longitude;
        document.getElementById('drawer-coords-text').textContent = coordsStr;
        document.getElementById('drawer-copy-btn').dataset.coords = coordsStr;
        document.getElementById('drawer-gmaps-link').href = 'https://www.google.com/maps?q=' + encodeURIComponent(data.latitude + ',' + data.longitude);

        const applyOld = Boolean(useOldInputs && jageOldInputs && String(jageOldInputs.report_id) === String(data.id));
        document.getElementById('drawer-view-dusun').textContent = data.dusun || 'Belum diketahui';
        document.getElementById('drawer-view-rtrw').textContent = data.rt_rw || 'Belum diketahui';
        document.getElementById('drawer-view-water').textContent = data.water_level_label || '-';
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

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeReportDrawer();
        }
    });

    document.addEventListener('DOMContentLoaded', function () {
        if (jageInitialDrawerId) {
            openReportDrawer(jageInitialDrawerId, true);
        }
    });
</script>
@endsection
