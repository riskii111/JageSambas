@extends('layouts.app')

@section('title', 'Manajemen Akun Petugas | Admin BPBD')

@section('content')
@php
    $totalOps = $operators->count();
    $activeOpsCount = $operators->where('is_active', true)->count();
    $inactiveOpsCount = $totalOps - $activeOpsCount;
    $operatorDesaCount = $operators->where('role', \App\Models\User::ROLE_OPERATOR_DESA)->count();
    $adminBpbdCount = $operators->where('role', \App\Models\User::ROLE_ADMIN_BPBD)->count();
    $coveredVillagesCount = $operators->where('role', \App\Models\User::ROLE_OPERATOR_DESA)->pluck('village_id')->filter()->unique()->count();

    $statusDropdownItems = [
        ['value' => '', 'label' => 'Semua Status', 'count' => $totalOps, 'dot' => 'bg-[#162A45]'],
        ['value' => '1', 'label' => 'Akun Aktif', 'count' => $activeOpsCount, 'dot' => 'bg-emerald-500'],
        ['value' => '0', 'label' => 'Nonaktif', 'count' => $inactiveOpsCount, 'dot' => 'bg-red-500'],
    ];
@endphp
<div class="space-y-4 w-full">

    <header class="bg-white border border-[#E5E9F0] rounded-2xl px-4 py-3 shadow-2xs flex items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
            <div class="w-9 h-9 rounded-xl bg-[#162A45] text-[#FDBA74] flex items-center justify-center font-extrabold shadow-inner shrink-0 border border-[#F26513]/40">
                <svg class="w-4 h-4 text-[#FDBA74]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                </svg>
            </div>
            <div class="min-w-0">
                <h1 class="text-sm md:text-base font-extrabold text-[#162A45] tracking-tight leading-tight truncate">Manajemen Akun Operator Desa &amp; Admin BPBD</h1>
                <p class="text-[11px] text-[#5A6B82] font-medium leading-snug mt-0.5 truncate">Kelola akses, kredensial, status aktif, dan penugasan petugas resmi JageSambas</p>
            </div>
        </div>

        @include('components.profile-badge')
    </header>

    <!-- RINGKASAN AKUN PETUGAS -->
    <div class="grid grid-cols-2 xl:grid-cols-4 gap-3">
        <div class="bg-white border border-[#E5E9F0] rounded-2xl p-3.5 shadow-2xs flex items-start justify-between gap-2">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-[#5A6B82]">Total Petugas</p>
                <p class="text-xl font-black text-[#162A45] mt-1 font-mono-num">{{ $totalOps }}</p>
                <p class="text-[11px] text-[#5A6B82] mt-0.5">Terdaftar di Kab. Sambas</p>
            </div>
            <span class="w-9 h-9 rounded-xl bg-[#F5F7FA] border border-[#E5E9F0] text-[#162A45] flex items-center justify-center shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            </span>
        </div>

        <div class="bg-white border border-[#E5E9F0] rounded-2xl p-3.5 shadow-2xs flex items-start justify-between gap-2">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-[#5A6B82]">Operator Desa</p>
                <p class="text-xl font-black text-[#162A45] mt-1 font-mono-num">{{ $operatorDesaCount }}</p>
                <p class="text-[11px] text-[#5A6B82] mt-0.5">Mencakup {{ $coveredVillagesCount }} desa tugas</p>
            </div>
            <span class="w-9 h-9 rounded-xl bg-[#FFF3E8] border border-[#FDBA74]/60 text-[#C2410C] flex items-center justify-center shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
            </span>
        </div>

        <div class="bg-white border border-[#E5E9F0] rounded-2xl p-3.5 shadow-2xs flex items-start justify-between gap-2">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-[#5A6B82]">Admin BPBD</p>
                <p class="text-xl font-black text-[#162A45] mt-1 font-mono-num">{{ $adminBpbdCount }}</p>
                <p class="text-[11px] text-[#5A6B82] mt-0.5">Pusdalops Kab. Sambas</p>
            </div>
            <span class="w-9 h-9 rounded-xl bg-[#162A45] text-[#FDBA74] border border-[#F26513]/40 flex items-center justify-center shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
            </span>
        </div>

        <div class="bg-white border border-[#E5E9F0] rounded-2xl p-3.5 shadow-2xs flex items-start justify-between gap-2">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-[#5A6B82]">Status Akun</p>
                <p class="text-xl font-black text-emerald-700 mt-1 font-mono-num">{{ $activeOpsCount }} <span class="text-xs font-bold text-[#5A6B82]">Aktif</span></p>
                <p class="text-[11px] text-[#5A6B82] mt-0.5">{{ $inactiveOpsCount }} akun nonaktif</p>
            </div>
            <span class="w-9 h-9 rounded-xl bg-emerald-50 border border-emerald-200/80 text-emerald-600 flex items-center justify-center shrink-0">
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
            </span>
        </div>
    </div>

    <!-- DAFTAR AKUN PETUGAS -->
    <div class="bg-white border border-[#E5E9F0] rounded-3xl p-4 sm:p-5 shadow-xs space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <div class="flex items-center gap-2 flex-wrap">
                    <h2 class="text-sm font-extrabold text-[#162A45]">Daftar Akun Petugas Terdaftar</h2>
                    <span id="bpbd-op-visible-badge" class="px-2.5 py-0.5 rounded-full bg-[#FFF3E8] text-[#C2410C] border border-[#FDBA74]/60 text-[11px] font-extrabold">
                        {{ $totalOps }} Akun
                    </span>
                </div>
                <p class="text-[11px] text-[#5A6B82] mt-0.5">Ubah data penugasan, reset kata sandi, atau atur status aktif petugas secara langsung</p>
            </div>
            <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                <button type="button" id="bpbd-op-reset-btn" onclick="resetBpbdOperatorFilters()"
                        class="hidden inline-flex items-center justify-center gap-1 px-3 py-2 rounded-xl border border-[#DCE3EC] bg-white hover:bg-[#F5F7FA] text-xs font-bold text-[#162A45] transition-all cursor-pointer">
                    <span>↺ Reset Filter</span>
                </button>
                <a href="{{ route('bpbd.operator.create') }}"
                   class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#C2410C] hover:bg-[#9A3412] text-white text-xs font-extrabold shadow-xs transition-all">
                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                    <span>Tambah Petugas &amp; Kode Undangan</span>
                </a>
            </div>
        </div>

        <!-- TOOLBAR FILTER TERPADU -->
        <div class="bg-[#F8F9FB] border border-[#E5E9F0] rounded-2xl p-3 space-y-2.5">
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                <!-- Search Input -->
                <div class="relative flex-1 min-w-0">
                    <svg class="w-3.5 h-3.5 text-[#5A6B82] pointer-events-none absolute left-3 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <input type="text" id="bpbd-op-search" oninput="filterBpbdOperators()"
                           placeholder="Cari nama petugas, email, ID petugas, atau desa..."
                           class="w-full h-9 rounded-xl border border-[#DCE3EC] pl-9 pr-8 text-xs font-medium text-[#162A45] bg-white placeholder:text-[#5A6B82]/75 hover:border-[#94A3B8] focus:border-[#F26513] focus:ring-2 focus:ring-[#F26513]/15 outline-none transition">
                    <button type="button" id="bpbd-op-search-clear" onclick="clearBpbdOpSearch()" aria-label="Bersihkan pencarian"
                            class="hidden absolute right-2 top-1/2 -translate-y-1/2 w-5 h-5 rounded-md text-[#5A6B82] hover:text-[#162A45] hover:bg-[#F5F7FA] flex items-center justify-center text-xs font-bold cursor-pointer">
                        &times;
                    </button>
                </div>

                <!-- Custom Interactive Status Dropdown -->
                <div class="relative sm:w-48 shrink-0" id="bpbd-op-status-dropdown">
                    <input type="hidden" id="bpbd-op-status-filter" value="">
                    <button type="button" id="bpbd-op-status-trigger" onclick="toggleBpbdOpStatusDropdown()" aria-haspopup="listbox" aria-expanded="false"
                            class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-white hover:border-[#162A45]/40 px-3 text-xs font-bold text-[#162A45] flex items-center justify-between gap-2 transition-all cursor-pointer">
                        <span class="flex items-center gap-2 min-w-0">
                            <span id="bpbd-op-status-dot" class="w-2 h-2 rounded-full bg-[#162A45] shrink-0"></span>
                            <span id="bpbd-op-status-label" class="truncate">Semua Status</span>
                        </span>
                        <span class="flex items-center gap-1.5 shrink-0">
                            <span id="bpbd-op-status-count" class="px-1.5 py-0.5 rounded-md bg-[#F5F7FA] text-[#5A6B82] text-[11px] font-extrabold font-mono-num">{{ $totalOps }}</span>
                            <svg id="bpbd-op-status-chevron" class="w-3.5 h-3.5 text-[#5A6B82] transition-transform duration-150" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </span>
                    </button>

                    <div id="bpbd-op-status-menu" role="listbox"
                         class="hidden absolute right-0 left-0 mt-1.5 z-40 rounded-2xl border border-[#E5E9F0] bg-white shadow-xl p-1.5 space-y-1">
                        @foreach($statusDropdownItems as $opt)
                            <button type="button" role="option"
                                    data-op-status-opt="{{ $opt['value'] }}"
                                    data-label="{{ $opt['label'] }}"
                                    data-count="{{ $opt['count'] }}"
                                    data-dot="{{ $opt['dot'] }}"
                                    onclick="selectBpbdOpStatus({{ json_encode($opt['value']) }})"
                                    class="bpbd-op-status-opt w-full px-2.5 py-2 rounded-xl text-xs flex items-center justify-between gap-2 transition-all cursor-pointer border {{ $opt['value'] === '' ? 'bg-[#FFF3E8] text-[#C2410C] border-[#FDBA74]/80 font-extrabold' : 'bg-white text-[#162A45] border-transparent hover:bg-[#F5F7FA] font-semibold' }}">
                                <span class="flex items-center gap-2 min-w-0">
                                    <span class="w-2 h-2 rounded-full {{ $opt['dot'] }} shrink-0"></span>
                                    <span class="truncate">{{ $opt['label'] }}</span>
                                </span>
                                <span class="flex items-center gap-1.5 shrink-0">
                                    <span class="bpbd-op-opt-count px-1.5 py-0.5 rounded-md text-[11px] font-extrabold font-mono-num {{ $opt['value'] === '' ? 'bg-[#C2410C] text-white' : 'bg-[#F5F7FA] text-[#5A6B82]' }}">{{ $opt['count'] }}</span>
                                    <span class="bpbd-op-opt-check text-[11px] font-black text-[#C2410C] {{ $opt['value'] === '' ? '' : 'hidden' }}">✓</span>
                                </span>
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Filter Cepat Peran (1 Baris Proporsional Mobile & Inline Desktop) -->
            <input type="hidden" id="bpbd-op-role-filter" value="">
            <div class="grid grid-cols-[minmax(0,1fr)_minmax(0,1.08fr)_minmax(0,0.96fr)] sm:flex sm:flex-wrap items-center gap-1 sm:gap-1.5 pt-2 border-t border-[#E5E9F0]/80 text-[10.5px] sm:text-[11px] font-bold w-full">
                <button type="button" data-op-role-chip="" onclick="selectBpbdOpRole('')"
                        class="bpbd-op-role-chip w-full sm:w-auto text-center px-1.5 sm:px-3 py-1.5 sm:py-1 rounded-lg border transition-colors cursor-pointer whitespace-nowrap truncate bg-[#162A45] text-white border-[#162A45] shadow-2xs">
                    Semua Peran ({{ $totalOps }})
                </button>
                <button type="button" data-op-role-chip="{{ \App\Models\User::ROLE_OPERATOR_DESA }}" onclick="selectBpbdOpRole({{ json_encode(\App\Models\User::ROLE_OPERATOR_DESA) }})"
                        class="bpbd-op-role-chip w-full sm:w-auto text-center px-1.5 sm:px-3 py-1.5 sm:py-1 rounded-lg border transition-colors cursor-pointer whitespace-nowrap truncate bg-white text-[#5A6B82] border-[#E5E9F0] hover:text-[#162A45] hover:border-[#CBD5E1]">
                    Operator Desa <span class="opacity-70">({{ $operatorDesaCount }})</span>
                </button>
                <button type="button" data-op-role-chip="{{ \App\Models\User::ROLE_ADMIN_BPBD }}" onclick="selectBpbdOpRole({{ json_encode(\App\Models\User::ROLE_ADMIN_BPBD) }})"
                        class="bpbd-op-role-chip w-full sm:w-auto text-center px-1.5 sm:px-3 py-1.5 sm:py-1 rounded-lg border transition-colors cursor-pointer whitespace-nowrap truncate bg-white text-[#5A6B82] border-[#E5E9F0] hover:text-[#162A45] hover:border-[#CBD5E1]">
                    Admin BPBD <span class="opacity-70">({{ $adminBpbdCount }})</span>
                </button>
            </div>
        </div>

        <!-- GRID KARTU PETUGAS -->
        <div id="bpbd-op-list" class="grid grid-cols-1 lg:grid-cols-2 gap-4 items-stretch">
            @forelse($operators as $op)
                @php
                    $opSearchText = strtolower(trim($op->name . ' ' . $op->email . ' ' . ($op->officer_id ?? '') . ' ' . ($op->village?->name ?? '') . ' ' . ($op->village?->district?->name ?? '')));
                    $isAdminRole = $op->isAdminBpbd();
                @endphp
                <div class="bpbd-op-card h-full flex flex-col gap-3 p-4 rounded-2xl border border-[#E5E9F0] bg-white hover:border-[#FDBA74] hover:shadow-md transition-all shadow-2xs"
                     data-search="{{ $opSearchText }}"
                     data-role="{{ $op->role }}"
                     data-active="{{ $op->is_active ? '1' : '0' }}">
                    <div class="flex items-start justify-between gap-2.5">
                        <div class="flex items-start gap-3 flex-1 min-w-0">
                            @include('components.user-avatar', [
                                'userId' => $op->id,
                                'name' => $op->name,
                                'sizeClass' => 'w-10 h-10 rounded-xl text-xs shrink-0',
                                'bgClass' => $isAdminRole
                                    ? 'bg-[#162A45] text-[#FDBA74] border border-[#F26513]/40'
                                    : 'bg-[#FFF3E8] text-[#C2410C] border border-[#FDBA74]/70',
                            ])
                            <div class="flex-1 min-w-0">
                                <h3 title="{{ $op->name }}" class="font-extrabold text-sm text-[#162A45] truncate leading-snug">{{ $op->name }}</h3>
                                <div class="flex items-center gap-1.5 min-w-0 mt-1">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full border text-[10.5px] font-bold tracking-wide leading-tight shrink-0 whitespace-nowrap {{ $isAdminRole ? 'bg-[#FFF3E8] text-[#C2410C] border-[#FDBA74]/70' : 'bg-[#F1F5F9] text-[#5A6B82] border-[#CBD5E1]' }}">
                                        {{ $op->roleLabel() }}
                                    </span>
                                    <p title="{{ $op->email }} · {{ $op->phone ?: 'Belum ada No. HP' }}" class="text-[11px] text-[#5A6B82] font-medium truncate min-w-0">
                                        {{ $op->email }} · {{ $op->phone ?: 'Belum ada No. HP' }}
                                    </p>
                                </div>
                            </div>
                        </div>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-extrabold uppercase tracking-wider shrink-0 border {{ $op->is_active ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-red-50 text-red-700 border-red-200' }}">
                            <span class="w-1.5 h-1.5 rounded-full {{ $op->is_active ? 'bg-emerald-500' : 'bg-red-500' }}"></span>
                            <span>{{ $op->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                        </span>
                    </div>

                    <!-- Box ID Petugas & Wilayah Tugas -->
                    <div class="rounded-xl bg-[#F8F9FB] border border-[#E5E9F0]/90 px-3 py-2 flex flex-wrap items-center justify-between gap-2 text-[11px]">
                        <div class="flex items-center gap-1.5">
                            <span class="text-[#5A6B82] font-semibold">ID Petugas:</span>
                            <span class="px-2 py-0.5 rounded-md bg-white border border-[#E5E9F0] font-mono font-extrabold text-[#162A45] text-[11px]">{{ $op->officer_id ?? '-' }}</span>
                        </div>
                        <div class="text-[#162A45] font-bold">
                            @if($op->village)
                                Desa {{ $op->village->name }} <span class="text-[#5A6B82] font-medium">· Kec. {{ $op->village->district?->name }}</span>
                            @else
                                <span class="text-[#5A6B82] font-semibold">Lingkup: Kabupaten Sambas</span>
                            @endif
                        </div>
                    </div>

                    <!-- Aksi Kartu -->
                    <div class="mt-auto pt-2 border-t border-[#E5E9F0]/80 flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <button type="button" onclick="toggleOpCardPanel({{ $op->id }}, 'edit')"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#162A45] hover:bg-[#1E3A5F] text-white text-[11px] font-bold transition-colors cursor-pointer">
                                <svg class="w-3 h-3 text-[#FDBA74]" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                <span>Edit Data</span>
                            </button>
                            <button type="button" onclick="toggleOpCardPanel({{ $op->id }}, 'reset')"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white hover:bg-[#FFF3E8] border border-[#DCE3EC] hover:border-[#FDBA74] text-[#162A45] hover:text-[#C2410C] text-[11px] font-bold transition-colors cursor-pointer">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/></svg>
                                <span>Reset Sandi</span>
                            </button>
                        </div>
                        @if(auth()->id() !== $op->id)
                            <form method="POST" action="{{ route('bpbd.operator.toggle', $op) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit"
                                        class="px-3 py-1.5 rounded-xl text-[11px] font-bold border transition-colors cursor-pointer {{ $op->is_active ? 'bg-red-50/80 border-red-200 text-red-700 hover:bg-red-600 hover:text-white hover:border-red-600' : 'bg-emerald-50 border-emerald-200 text-emerald-700 hover:bg-emerald-600 hover:text-white hover:border-emerald-600' }}">
                                    {{ $op->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>
                            </form>
                        @else
                            <span class="px-2.5 py-1 rounded-lg bg-[#F5F7FA] border border-[#E5E9F0] text-[11px] text-[#5A6B82] font-bold">Akun Anda</span>
                        @endif
                    </div>

                    <!-- Inline Edit -->
                    <form id="op-edit-{{ $op->id }}" method="POST" action="{{ route('bpbd.operator.update', $op) }}" class="hidden bg-[#F8F9FB] p-3.5 rounded-2xl border border-[#E5E9F0] space-y-2.5">
                        @csrf
                        @method('PATCH')
                        <div class="flex items-center justify-between pb-1.5 border-b border-[#E5E9F0]/80">
                            <span class="text-[11px] font-extrabold text-[#162A45]">Ubah Data Petugas</span>
                            <button type="button" onclick="toggleOpCardPanel({{ $op->id }}, 'close')" class="text-xs font-bold text-[#5A6B82] hover:text-[#162A45] cursor-pointer">&times;</button>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <div>
                                <label class="block text-[11px] font-bold text-[#162A45] mb-0.5">Nama Lengkap</label>
                                <input type="text" name="name" value="{{ $op->name }}" required class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-white px-2.5 text-xs text-[#162A45] focus:border-[#F26513] focus:ring-2 focus:ring-[#F26513]/15 outline-none">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-[#162A45] mb-0.5">Email Resmi</label>
                                <input type="email" name="email" value="{{ $op->email }}" required class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-white px-2.5 text-xs text-[#162A45] focus:border-[#F26513] focus:ring-2 focus:ring-[#F26513]/15 outline-none">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-[#162A45] mb-0.5">No. HP / WhatsApp</label>
                                <input type="text" name="phone" value="{{ $op->phone }}" class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-white px-2.5 text-xs text-[#162A45] focus:border-[#F26513] focus:ring-2 focus:ring-[#F26513]/15 outline-none">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-[#162A45] mb-0.5">ID Petugas</label>
                                <input type="text" name="officer_id" value="{{ $op->officer_id }}" class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-white px-2.5 text-xs font-mono text-[#162A45] focus:border-[#F26513] focus:ring-2 focus:ring-[#F26513]/15 outline-none">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-[#162A45] mb-0.5">Peran</label>
                                <select name="role" class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-white px-2.5 text-xs font-semibold text-[#162A45] focus:border-[#F26513] focus:ring-2 focus:ring-[#F26513]/15 outline-none">
                                    <option value="operator_desa" @selected($op->role === 'operator_desa')>Operator Desa</option>
                                    <option value="admin_bpbd" @selected($op->role === 'admin_bpbd')>Admin BPBD</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-[#162A45] mb-0.5">Desa Tugas (Operator Desa)</label>
                                <select name="village_id" class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-white px-2.5 text-xs text-[#162A45] focus:border-[#F26513] focus:ring-2 focus:ring-[#F26513]/15 outline-none">
                                    <option value="">-- Tidak terkait desa --</option>
                                    @foreach($villages as $v)
                                        <option value="{{ $v->id }}" @selected($op->village_id === $v->id)>{{ $v->name }} (Kec. {{ $v->district?->name }})</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="flex items-center justify-end gap-2 pt-1">
                            <button type="button" onclick="toggleOpCardPanel({{ $op->id }}, 'close')" class="px-3 py-1.5 rounded-xl border border-[#DCE3EC] bg-white hover:bg-[#F5F7FA] text-xs font-bold text-[#162A45] cursor-pointer">
                                Batal
                            </button>
                            <button type="submit" class="px-4 py-1.5 rounded-xl bg-[#C2410C] hover:bg-[#9A3412] text-white text-xs font-extrabold cursor-pointer">
                                Simpan Perubahan
                            </button>
                        </div>
                    </form>

                    <!-- Inline Reset Password -->
                    <form id="op-reset-{{ $op->id }}" method="POST" action="{{ route('bpbd.operator.reset-password', $op) }}" class="hidden bg-[#FFF7F2] p-3.5 rounded-2xl border border-[#FED7AA] space-y-2.5">
                        @csrf
                        @method('PATCH')
                        <div class="flex items-center justify-between pb-1.5 border-b border-[#FED7AA]/70">
                            <span class="text-[11px] font-extrabold text-[#C2410C]">Reset Kata Sandi Petugas</span>
                            <button type="button" onclick="toggleOpCardPanel({{ $op->id }}, 'close')" class="text-xs font-bold text-[#C2410C] hover:text-[#162A45] cursor-pointer">&times;</button>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <div>
                                <label class="block text-[11px] font-bold text-[#162A45] mb-0.5">Kata Sandi Baru (min. 8 karakter)</label>
                                <input type="password" name="password" required minlength="8" placeholder="Minimal 8 karakter" class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-white px-2.5 text-xs text-[#162A45] focus:border-[#F26513] focus:ring-2 focus:ring-[#F26513]/15 outline-none">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-[#162A45] mb-0.5">Konfirmasi Kata Sandi</label>
                                <input type="password" name="password_confirmation" required minlength="8" placeholder="Ulangi kata sandi baru" class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-white px-2.5 text-xs text-[#162A45] focus:border-[#F26513] focus:ring-2 focus:ring-[#F26513]/15 outline-none">
                            </div>
                        </div>
                        <div class="flex items-center justify-end gap-2 pt-1">
                            <button type="button" onclick="toggleOpCardPanel({{ $op->id }}, 'close')" class="px-3 py-1.5 rounded-xl border border-[#DCE3EC] bg-white hover:bg-[#F5F7FA] text-xs font-bold text-[#162A45] cursor-pointer">
                                Batal
                            </button>
                            <button type="submit" class="px-4 py-1.5 rounded-xl bg-[#162A45] hover:bg-[#C2410C] text-white text-xs font-extrabold transition-colors cursor-pointer">
                                Reset Kata Sandi
                            </button>
                        </div>
                    </form>
                </div>
            @empty
                <div class="lg:col-span-2 p-10 rounded-2xl border border-dashed border-[#DCE3EC] bg-[#F8F9FB] text-center text-[#5A6B82] text-xs">
                    Belum ada akun petugas. Klik <strong>+ Tambah Petugas &amp; Kode Undangan</strong> di atas untuk menambahkan.
                </div>
            @endforelse
        </div>

        <div id="bpbd-op-empty-filter" class="hidden py-10 px-4 rounded-2xl border border-dashed border-[#DCE3EC] bg-[#F8F9FB] text-center space-y-2.5">
            <p class="text-xs font-bold text-[#162A45]">Tidak ada akun petugas yang sesuai dengan filter aktif.</p>
            <p class="text-[11px] text-[#5A6B82]">Coba ubah kata kunci pencarian, peran, atau status akun.</p>
            <button type="button" onclick="resetBpbdOperatorFilters()"
                    class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-[#162A45] hover:bg-[#C2410C] text-white text-xs font-bold transition-colors cursor-pointer">
                Tampilkan Semua Petugas
            </button>
        </div>
    </div>

</div>

@push('scripts')
<script>
function toggleOpCardPanel(id, mode) {
    const editForm = document.getElementById('op-edit-' + id);
    const resetForm = document.getElementById('op-reset-' + id);
    if (mode === 'edit') {
        if (resetForm) resetForm.classList.add('hidden');
        if (editForm) editForm.classList.toggle('hidden');
    } else if (mode === 'reset') {
        if (editForm) editForm.classList.add('hidden');
        if (resetForm) resetForm.classList.toggle('hidden');
    } else {
        if (editForm) editForm.classList.add('hidden');
        if (resetForm) resetForm.classList.add('hidden');
    }
}

function closeBpbdOpStatusDropdown() {
    const menu = document.getElementById('bpbd-op-status-menu');
    const trigger = document.getElementById('bpbd-op-status-trigger');
    const chevron = document.getElementById('bpbd-op-status-chevron');
    const currentVal = document.getElementById('bpbd-op-status-filter')?.value || '';
    if (menu) menu.classList.add('hidden');
    if (trigger) {
        trigger.setAttribute('aria-expanded', 'false');
        trigger.classList.toggle('border-[#F26513]', currentVal !== '');
        trigger.classList.toggle('ring-2', currentVal !== '');
        trigger.classList.toggle('ring-[#F26513]/15', currentVal !== '');
        trigger.classList.toggle('border-[#DCE3EC]', currentVal === '');
    }
    if (chevron) chevron.classList.remove('rotate-180');
}

function toggleBpbdOpStatusDropdown() {
    const menu = document.getElementById('bpbd-op-status-menu');
    const trigger = document.getElementById('bpbd-op-status-trigger');
    const chevron = document.getElementById('bpbd-op-status-chevron');
    if (!menu || !trigger) return;
    if (menu.classList.contains('hidden')) {
        menu.classList.remove('hidden');
        trigger.setAttribute('aria-expanded', 'true');
        trigger.classList.add('border-[#F26513]', 'ring-2', 'ring-[#F26513]/15');
        trigger.classList.remove('border-[#DCE3EC]');
        if (chevron) chevron.classList.add('rotate-180');
    } else {
        closeBpbdOpStatusDropdown();
    }
}

function selectBpbdOpStatus(val) {
    const hidden = document.getElementById('bpbd-op-status-filter');
    if (hidden) hidden.value = val ?? '';

    document.querySelectorAll('#bpbd-op-status-menu .bpbd-op-status-opt').forEach(opt => {
        const isSelected = (opt.dataset.opStatusOpt ?? '') === (val ?? '');
        opt.setAttribute('aria-selected', isSelected ? 'true' : 'false');
        opt.className = 'bpbd-op-status-opt w-full px-2.5 py-2 rounded-xl text-xs flex items-center justify-between gap-2 transition-all cursor-pointer border ' +
            (isSelected
                ? 'bg-[#FFF3E8] text-[#C2410C] border-[#FDBA74]/80 font-extrabold'
                : 'bg-white text-[#162A45] border-transparent hover:bg-[#F5F7FA] font-semibold');

        const countBadge = opt.querySelector('.bpbd-op-opt-count');
        if (countBadge) {
            countBadge.className = 'bpbd-op-opt-count px-1.5 py-0.5 rounded-md text-[11px] font-extrabold font-mono-num ' +
                (isSelected ? 'bg-[#C2410C] text-white' : 'bg-[#F5F7FA] text-[#5A6B82]');
        }
        const checkEl = opt.querySelector('.bpbd-op-opt-check');
        if (checkEl) checkEl.classList.toggle('hidden', !isSelected);

        if (isSelected) {
            const dotEl = document.getElementById('bpbd-op-status-dot');
            const labelEl = document.getElementById('bpbd-op-status-label');
            const countEl = document.getElementById('bpbd-op-status-count');
            if (dotEl) dotEl.className = 'w-2 h-2 rounded-full shrink-0 ' + (opt.dataset.dot || 'bg-[#162A45]');
            if (labelEl) labelEl.textContent = opt.dataset.label || 'Semua Status';
            if (countEl) {
                countEl.textContent = opt.dataset.count || '0';
                countEl.className = 'px-1.5 py-0.5 rounded-md text-[11px] font-extrabold font-mono-num ' +
                    (val !== '' ? 'bg-[#FFF3E8] text-[#C2410C]' : 'bg-[#F5F7FA] text-[#5A6B82]');
            }
        }
    });

    closeBpbdOpStatusDropdown();
    filterBpbdOperators();
}

function selectBpbdOpRole(roleVal) {
    const hidden = document.getElementById('bpbd-op-role-filter');
    if (hidden) hidden.value = roleVal || '';

    document.querySelectorAll('.bpbd-op-role-chip').forEach(btn => {
        const active = (btn.dataset.opRoleChip || '') === (roleVal || '');
        btn.className = 'bpbd-op-role-chip w-full sm:w-auto text-center px-1.5 sm:px-3 py-1.5 sm:py-1 rounded-lg border transition-colors cursor-pointer whitespace-nowrap truncate ' +
            (active
                ? 'bg-[#162A45] text-white border-[#162A45] shadow-2xs'
                : 'bg-white text-[#5A6B82] border-[#E5E9F0] hover:text-[#162A45] hover:border-[#CBD5E1]');
    });

    filterBpbdOperators();
}

function clearBpbdOpSearch() {
    const input = document.getElementById('bpbd-op-search');
    if (input) {
        input.value = '';
        input.focus();
    }
    filterBpbdOperators();
}

function resetBpbdOperatorFilters() {
    const input = document.getElementById('bpbd-op-search');
    if (input) input.value = '';
    selectBpbdOpRole('');
    selectBpbdOpStatus('');
}

function filterBpbdOperators() {
    const q = (document.getElementById('bpbd-op-search')?.value || '').toLowerCase().trim();
    const role = document.getElementById('bpbd-op-role-filter')?.value || '';
    const active = document.getElementById('bpbd-op-status-filter')?.value ?? '';
    const cards = document.querySelectorAll('#bpbd-op-list .bpbd-op-card');
    const total = cards.length;
    let visibleCount = 0;

    cards.forEach(card => {
        const matchText = !q || (card.dataset.search || '').includes(q);
        const matchRole = !role || card.dataset.role === role;
        const matchActive = active === '' || card.dataset.active === active;
        const show = matchText && matchRole && matchActive;
        card.classList.toggle('hidden', !show);
        if (show) visibleCount++;
    });

    const clearBtn = document.getElementById('bpbd-op-search-clear');
    if (clearBtn) clearBtn.classList.toggle('hidden', q === '');

    const hasFilter = q !== '' || role !== '' || active !== '';
    const resetBtn = document.getElementById('bpbd-op-reset-btn');
    if (resetBtn) resetBtn.classList.toggle('hidden', !hasFilter);

    const badge = document.getElementById('bpbd-op-visible-badge');
    if (badge) badge.textContent = hasFilter ? `${visibleCount} dari ${total} Akun` : `${total} Akun`;

    const emptyEl = document.getElementById('bpbd-op-empty-filter');
    if (emptyEl) emptyEl.classList.toggle('hidden', total === 0 || visibleCount > 0);
}

document.addEventListener('click', (e) => {
    if (!e.target.closest('#bpbd-op-status-dropdown')) {
        closeBpbdOpStatusDropdown();
    }
});
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') closeBpbdOpStatusDropdown();
});
</script>
@endpush
@endsection
