@extends('layouts.app')

@section('title', 'Tambah Petugas & Kode Undangan — Admin BPBD')

@section('content')
@php
    $selectedRole = old('role', \App\Models\User::ROLE_OPERATOR_DESA);
    $codeBlocks = [
        [
            'role' => \App\Models\User::ROLE_OPERATOR_DESA,
            'title' => 'Operator Desa',
            'desc' => 'Dipakai saat mendaftar mandiri sebagai petugas desa',
            'inputId' => 'reg-code-operator',
            'value' => $registrationCodes[\App\Models\User::ROLE_OPERATOR_DESA] ?? '',
        ],
        [
            'role' => \App\Models\User::ROLE_ADMIN_BPBD,
            'title' => 'Admin BPBD',
            'desc' => 'Dipakai saat mendaftar mandiri sebagai admin Pusdalops',
            'inputId' => 'reg-code-bpbd',
            'value' => $registrationCodes[\App\Models\User::ROLE_ADMIN_BPBD] ?? '',
        ],
    ];
@endphp
<div class="space-y-4 w-full">

    <header class="bg-white border border-[#E5E9F0] rounded-2xl px-4 py-3 shadow-2xs flex items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
            <div class="w-9 h-9 rounded-xl bg-[#162A45] text-[#FDBA74] flex items-center justify-center font-extrabold shadow-inner shrink-0 border border-[#F26513]/40">
                <svg class="w-4 h-4 text-[#FDBA74]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
                </svg>
            </div>
            <div class="min-w-0">
                <h1 class="text-sm md:text-base font-extrabold text-[#162A45] tracking-tight leading-tight truncate">Tambah Petugas &amp; Kode Undangan</h1>
                <p class="text-[11px] text-[#5A6B82] font-medium leading-snug mt-0.5 truncate">Buat akun petugas resmi atau kelola kode undangan registrasi mandiri</p>
            </div>
        </div>

        <div class="flex items-center gap-2 shrink-0">
            <a href="{{ route('bpbd.operator') }}"
               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white hover:bg-[#F5F7FA] border border-[#DCE3EC] text-[#162A45] text-xs font-bold transition-colors">
                <span>← Daftar Petugas</span>
            </a>
            @include('components.profile-badge')
        </div>
    </header>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">

        <!-- KOLOM KIRI: FORM BUAT AKUN PETUGAS RESMI -->
        <div class="lg:col-span-7 flex">
            <div class="bg-white border border-[#E5E9F0] rounded-3xl p-5 shadow-xs flex flex-col gap-4 w-full">
                <div class="flex items-center justify-between gap-2 pb-3 border-b border-[#E5E9F0]/80">
                    <div>
                        <h2 class="text-sm font-extrabold text-[#162A45]">Tambah Akun Petugas Resmi</h2>
                        <p class="text-[11px] text-[#5A6B82] mt-0.5">Akun yang dibuat admin langsung aktif dan terverifikasi tanpa OTP</p>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-extrabold shrink-0">
                        Aktif Langsung
                    </span>
                </div>

                <form method="POST" action="{{ route('bpbd.operator.store') }}" class="flex-1 flex flex-col gap-3.5">
                    @csrf

                    <!-- Pilih Peran (Interactive 2-Card Switcher) -->
                    <div>
                        <label class="block text-[11px] font-bold text-[#162A45] mb-1.5">Peran Akun Petugas <span class="text-[#F26513]">*</span></label>
                        <input type="hidden" id="create-op-role" name="role" value="{{ $selectedRole }}">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <button type="button" data-create-role="{{ \App\Models\User::ROLE_OPERATOR_DESA }}" onclick="selectCreateOpRole({{ json_encode(\App\Models\User::ROLE_OPERATOR_DESA) }})"
                                    class="create-role-card p-3 rounded-2xl border text-left transition-all cursor-pointer flex items-start gap-2.5">
                                <span class="create-role-icon w-8 h-8 rounded-xl flex items-center justify-center shrink-0 border">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                                </span>
                                <div class="min-w-0">
                                    <p class="text-xs font-extrabold leading-tight">Operator Desa</p>
                                    <p class="text-[10.5px] opacity-80 mt-0.5 leading-snug">Verifikasi laporan &amp; posko di 1 desa tugas</p>
                                </div>
                            </button>

                            <button type="button" data-create-role="{{ \App\Models\User::ROLE_ADMIN_BPBD }}" onclick="selectCreateOpRole({{ json_encode(\App\Models\User::ROLE_ADMIN_BPBD) }})"
                                    class="create-role-card p-3 rounded-2xl border text-left transition-all cursor-pointer flex items-start gap-2.5">
                                <span class="create-role-icon w-8 h-8 rounded-xl flex items-center justify-center shrink-0 border">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                                </span>
                                <div class="min-w-0">
                                    <p class="text-xs font-extrabold leading-tight">Admin BPBD Kabupaten</p>
                                    <p class="text-[10.5px] opacity-80 mt-0.5 leading-snug">Akses penuh Pusdalops lintas 19 kecamatan</p>
                                </div>
                            </button>
                        </div>
                    </div>

                    <!-- Identitas Utama (2 Kolom Ringkas) -->
                    <div class="rounded-2xl bg-[#F8F9FB] border border-[#E5E9F0] p-3.5 space-y-3">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="create-op-name" class="block text-[11px] font-bold text-[#162A45] mb-1">Nama Lengkap Petugas <span class="text-[#F26513]">*</span></label>
                                <input type="text" id="create-op-name" name="name" value="{{ old('name') }}" required placeholder="Contoh: Hendra Saputra"
                                       class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-white px-3 text-xs font-medium text-[#162A45] placeholder:text-[#5A6B82]/70 hover:border-[#94A3B8] focus:border-[#F26513] focus:ring-2 focus:ring-[#F26513]/15 outline-none transition">
                            </div>
                            <div>
                                <label for="create-op-email" class="block text-[11px] font-bold text-[#162A45] mb-1">Email Resmi / Login <span class="text-[#F26513]">*</span></label>
                                <input type="email" id="create-op-email" name="email" value="{{ old('email') }}" required placeholder="operator.tebas@jagesambas.id"
                                       class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-white px-3 text-xs font-medium text-[#162A45] placeholder:text-[#5A6B82]/70 hover:border-[#94A3B8] focus:border-[#F26513] focus:ring-2 focus:ring-[#F26513]/15 outline-none transition">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="create-op-phone" class="block text-[11px] font-bold text-[#162A45] mb-1">No. WhatsApp / HP</label>
                                <input type="text" id="create-op-phone" name="phone" value="{{ old('phone') }}" placeholder="0812xxxxxxxx"
                                       class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-white px-3 text-xs text-[#162A45] placeholder:text-[#5A6B82]/70 hover:border-[#94A3B8] focus:border-[#F26513] focus:ring-2 focus:ring-[#F26513]/15 outline-none transition">
                            </div>
                            <div>
                                <label for="create-op-officer-id" class="block text-[11px] font-bold text-[#162A45] mb-1">ID Petugas <span class="font-normal text-[#5A6B82]">(Opsional)</span></label>
                                <input type="text" id="create-op-officer-id" name="officer_id" value="{{ old('officer_id') }}" placeholder="Otomatis diterbitkan jika kosong"
                                       class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-white px-3 text-xs font-mono text-[#162A45] placeholder:text-[#5A6B82]/70 hover:border-[#94A3B8] focus:border-[#F26513] focus:ring-2 focus:ring-[#F26513]/15 outline-none transition">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div id="create-op-village-wrapper">
                                <label for="bpbd-op-village_search" class="block text-[11px] font-bold text-[#162A45] mb-1">Desa Wilayah Tugas (Kab. Sambas) <span class="text-[#F26513]">*</span></label>
                                @include('components.village-search', [
                                    'id' => 'bpbd-op-village',
                                    'name' => 'village_id',
                                    'villages' => $villages,
                                    'selected' => old('village_id'),
                                    'required' => false,
                                    'compact' => true,
                                    'theme' => 'bpbd',
                                    'inputClass' => 'h-9 !bg-white',
                                    'placeholder' => 'Cari desa tugas di Kab. Sambas...',
                                ])
                            </div>
                            <div id="create-op-password-col">
                                <label for="create-op-password" class="block text-[11px] font-bold text-[#162A45] mb-1">Kata Sandi Awal <span class="text-[#F26513]">*</span></label>
                                <div class="relative">
                                    <input type="password" id="create-op-password" name="password" required minlength="8" placeholder="Minimal 8 karakter"
                                           class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-white pl-3 pr-9 text-xs text-[#162A45] placeholder:text-[#5A6B82]/70 hover:border-[#94A3B8] focus:border-[#F26513] focus:ring-2 focus:ring-[#F26513]/15 outline-none transition">
                                    <button type="button" onclick="toggleRegCodeVisibility('create-op-password', this)" aria-label="Lihat atau sembunyikan sandi"
                                            class="absolute inset-y-0 right-0 px-2.5 flex items-center text-slate-400 hover:text-[#162A45] cursor-pointer">
                                        <svg class="w-4 h-4 eye-open" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                        <svg class="w-4 h-4 eye-closed hidden" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Ringkasan Alur Akun Baru -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <div class="rounded-2xl bg-[#F8F9FB] border border-[#E5E9F0] px-3 py-2.5 flex items-start gap-2.5">
                            <span class="w-6 h-6 rounded-lg bg-[#162A45] text-[#FDBA74] text-[10px] font-black flex items-center justify-center shrink-0 mt-0.5">1</span>
                            <div class="min-w-0">
                                <p class="text-[11px] font-extrabold text-[#162A45]">ID Petugas Otomatis</p>
                                <p class="text-[10px] text-[#5A6B82] leading-snug mt-0.5">Jika dikosongkan, sistem menerbitkan format <code class="font-mono font-bold text-[#162A45]">OPD-...</code> / <code class="font-mono font-bold text-[#162A45]">PUSDALOPS-...</code></p>
                            </div>
                        </div>
                        <div class="rounded-2xl bg-[#F8F9FB] border border-[#E5E9F0] px-3 py-2.5 flex items-start gap-2.5">
                            <span class="w-6 h-6 rounded-lg bg-[#FFF3E8] text-[#EA580C] border border-[#FDBA74]/70 text-[10px] font-black flex items-center justify-center shrink-0 mt-0.5">2</span>
                            <div class="min-w-0">
                                <p class="text-[11px] font-extrabold text-[#162A45]">Kendali Akses Penuh</p>
                                <p class="text-[10px] text-[#5A6B82] leading-snug mt-0.5">Sandi awal, desa tugas, &amp; status aktif dapat diubah kapan saja di Daftar Petugas.</p>
                            </div>
                        </div>
                    </div>

                    <div class="mt-auto pt-3 border-t border-[#E5E9F0]/80 flex flex-wrap items-center justify-between gap-2">
                        <span class="text-[10.5px] text-[#5A6B82]">Semua kolom bertanda <span class="text-[#F26513] font-bold">*</span> wajib diisi.</span>
                        <div class="flex flex-col-reverse sm:flex-row sm:items-center gap-2 w-full sm:w-auto sm:ml-auto">
                            <a href="{{ route('bpbd.operator') }}"
                               class="w-full sm:w-auto inline-flex items-center justify-center px-4 py-2 rounded-xl border border-[#DCE3EC] bg-white hover:bg-[#F5F7FA] text-xs font-bold text-[#162A45] transition-colors">
                                Batal
                            </a>
                            <button type="submit"
                                    class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-5 py-2 rounded-xl bg-[#F26513] hover:bg-[#D9530A] text-white text-xs font-extrabold shadow-xs transition-all cursor-pointer">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
                                <span>Buat Akun Petugas</span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- KOLOM KANAN: KARTU KONTROL KODE UNDANGAN -->
        <div class="lg:col-span-5 flex">
            <div class="bg-white border border-[#E5E9F0] rounded-3xl p-5 shadow-xs flex flex-col gap-3.5 w-full">
                <div class="flex items-start gap-2.5 pb-3 border-b border-[#E5E9F0]/80">
                    <span class="w-8 h-8 rounded-xl bg-[#FFF3E8] border border-[#FDBA74]/70 text-[#EA580C] flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/></svg>
                    </span>
                    <div>
                        <h2 class="text-sm font-extrabold text-[#162A45]">Kode Undangan Registrasi Mandiri</h2>
                        <p class="text-[11px] text-[#5A6B82] mt-0.5">Atur, acak ulang, atau nonaktifkan kode registrasi petugas di halaman daftar.</p>
                    </div>
                </div>

                <div class="space-y-3">
                    @foreach($codeBlocks as $block)
                        @php $isCodeActive = $block['value'] !== ''; @endphp
                        <form method="POST" action="{{ route('bpbd.operator.registration-code') }}" class="p-3.5 rounded-2xl border border-[#E5E9F0] bg-[#F8F9FB] space-y-2.5">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="role" value="{{ $block['role'] }}">

                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <span class="text-xs font-extrabold text-[#162A45] block">{{ $block['title'] }}</span>
                                    <span class="text-[10.5px] text-[#5A6B82]">{{ $block['desc'] }}</span>
                                </div>
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[9.5px] font-extrabold uppercase tracking-wider shrink-0 border {{ $isCodeActive ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-red-50 text-red-700 border-red-200' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $isCodeActive ? 'bg-emerald-500' : 'bg-red-500' }}"></span>
                                    <span>{{ $isCodeActive ? 'Aktif' : 'Nonaktif' }}</span>
                                </span>
                            </div>

                            <div class="flex items-center gap-1.5">
                                <div class="relative flex-1 min-w-0">
                                    <input
                                        type="password"
                                        id="{{ $block['inputId'] }}"
                                        name="code"
                                        value="{{ $block['value'] }}"
                                        minlength="6"
                                        maxlength="60"
                                        autocomplete="off"
                                        placeholder="Minimal 6 karakter (kosong = nonaktif)"
                                        class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-white pl-3 pr-9 text-xs font-mono font-bold text-[#162A45] placeholder:font-sans placeholder:font-normal placeholder:text-[#5A6B82]/70 focus:border-[#F26513] focus:ring-2 focus:ring-[#F26513]/15 outline-none transition"
                                    >
                                    <button type="button" onclick="toggleRegCodeVisibility('{{ $block['inputId'] }}', this)" aria-label="Lihat atau sembunyikan kode" class="absolute inset-y-0 right-0 px-2.5 flex items-center text-slate-400 hover:text-[#162A45] cursor-pointer">
                                        <svg class="w-4 h-4 eye-open" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                        <svg class="w-4 h-4 eye-closed hidden" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                                    </button>
                                </div>
                                @if($isCodeActive)
                                    <button type="button" onclick="copyRegCode('{{ $block['inputId'] }}', this)" class="h-9 px-3 rounded-xl bg-white border border-[#DCE3EC] hover:border-[#FDBA74] hover:text-[#EA580C] text-[#162A45] text-[11px] font-bold transition-colors cursor-pointer shrink-0">
                                        Salin
                                    </button>
                                @endif
                            </div>

                            <div class="flex flex-wrap items-center gap-1.5">
                                <button type="submit" name="action" value="save" class="px-3 py-1.5 rounded-xl bg-[#162A45] hover:bg-[#1E3A5F] text-white text-[11px] font-bold transition-colors cursor-pointer">
                                    Simpan
                                </button>
                                <button type="submit" name="action" value="rotate" formnovalidate class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-white border border-[#DCE3EC] hover:border-[#FDBA74] hover:text-[#EA580C] text-[#162A45] text-[11px] font-bold transition-colors cursor-pointer">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                    <span>Acak Otomatis</span>
                                </button>
                                @if($isCodeActive)
                                    <button type="submit" name="action" value="disable" formnovalidate class="px-3 py-1.5 rounded-xl bg-red-50/80 border border-red-200 hover:bg-red-600 hover:text-white hover:border-red-600 text-red-700 text-[11px] font-bold transition-colors cursor-pointer">
                                        Nonaktifkan
                                    </button>
                                @endif
                            </div>
                        </form>
                    @endforeach
                </div>

                <div class="mt-auto rounded-2xl bg-[#FFF7F2] border border-[#FED7AA]/70 px-3.5 py-2.5 text-[10.5px] text-[#5A6B82] leading-relaxed">
                    <strong class="text-[#EA580C]">Info Keamanan:</strong> Perubahan langsung berlaku seketika dan menimpa kode di <code class="font-mono font-bold text-[#162A45]">.env</code>. Kode lama otomatis tidak bisa dipakai lagi setelah diganti atau dinonaktifkan.
                </div>
            </div>
        </div>

    </div>

</div>

@push('scripts')
<script>
function selectCreateOpRole(roleVal) {
    const roleInput = document.getElementById('create-op-role');
    if (roleInput) roleInput.value = roleVal;

    document.querySelectorAll('.create-role-card').forEach(card => {
        const active = card.dataset.createRole === roleVal;
        const isBpbd = card.dataset.createRole === 'admin_bpbd';
        card.className = 'create-role-card p-3 rounded-2xl border text-left transition-all cursor-pointer flex items-start gap-2.5 ' +
            (active
                ? (isBpbd
                    ? 'bg-[#162A45] text-white border-[#162A45] shadow-sm'
                    : 'bg-[#FFF3E8] text-[#162A45] border-[#F26513] ring-2 ring-[#F26513]/15 shadow-xs')
                : 'bg-[#F8F9FB] text-[#5A6B82] border-[#E5E9F0] hover:bg-white hover:border-[#CBD5E1] hover:text-[#162A45]');

        const icon = card.querySelector('.create-role-icon');
        if (icon) {
            icon.className = 'create-role-icon w-8 h-8 rounded-xl flex items-center justify-center shrink-0 border ' +
                (active
                    ? (isBpbd
                        ? 'bg-white/10 text-[#FDBA74] border-[#FDBA74]/30'
                        : 'bg-[#F26513] text-white border-[#F26513]')
                    : 'bg-white text-[#5A6B82] border-[#E5E9F0]');
        }
    });

    toggleOperatorVillageField();
}

function toggleOperatorVillageField() {
    const roleInput = document.getElementById('create-op-role');
    const wrapper = document.getElementById('create-op-village-wrapper');
    const pwCol = document.getElementById('create-op-password-col');
    if (!roleInput || !wrapper) return;
    const isBpbd = roleInput.value === 'admin_bpbd';
    wrapper.classList.toggle('hidden', isBpbd);
    if (pwCol) pwCol.classList.toggle('sm:col-span-2', isBpbd);
}

function toggleRegCodeVisibility(inputId, btn) {
    const input = document.getElementById(inputId);
    if (!input) return;
    const isHidden = input.type === 'password';
    input.type = isHidden ? 'text' : 'password';
    btn.querySelector('.eye-open').classList.toggle('hidden', isHidden);
    btn.querySelector('.eye-closed').classList.toggle('hidden', !isHidden);
}

function copyRegCode(inputId, btn) {
    const input = document.getElementById(inputId);
    if (!input || !input.value) return;
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(input.value).then(() => {
            const prev = btn.textContent;
            btn.textContent = 'Tersalin';
            setTimeout(() => { btn.textContent = prev; }, 1500);
        });
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const initialRole = document.getElementById('create-op-role')?.value || 'operator_desa';
    selectCreateOpRole(initialRole);
});
</script>
@endpush
@endsection
