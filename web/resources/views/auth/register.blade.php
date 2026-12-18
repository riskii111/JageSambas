@extends('layouts.app')

@section('content')
@php
    $allowedRoles = ['warga', 'operator_desa', 'admin_bpbd'];
    $activeRole = old('role', $initialRole ?? 'warga');
    if (! in_array($activeRole, $allowedRoles, true)) {
        $activeRole = 'warga';
    }
    $isOfficerRole = in_array($activeRole, ['operator_desa', 'admin_bpbd'], true);
    $isAdminRole = $activeRole === 'admin_bpbd';
@endphp

<style>
    @keyframes jageFloatSlow {
        0%, 100% { transform: translateY(0px); }
        50% { transform: translateY(-7px); }
    }
    @keyframes jageFloatBadge {
        0%, 100% { transform: translateY(0px); }
        50% { transform: translateY(-5px); }
    }
    .animate-jage-float {
        animation: jageFloatSlow 4.8s ease-in-out infinite;
    }
    .animate-jage-badge-1 {
        animation: jageFloatBadge 5.4s ease-in-out 0.4s infinite;
    }
    .jage-soft-mask {
        -webkit-mask-image: radial-gradient(ellipse 86% 84% at 50% 50%, #000 72%, transparent 100%);
        mask-image: radial-gradient(ellipse 86% 84% at 50% 50%, #000 72%, transparent 100%);
    }
    @media (prefers-reduced-motion: reduce) {
        .animate-jage-float, .animate-jage-badge-1 { animation: none; }
    }
</style>

<div class="flex items-start justify-center px-2 sm:px-4 pt-2 pb-4">
    <div class="relative z-10 w-full max-w-5xl bg-white rounded-2xl border border-[#E5E9F0] shadow-[0_18px_45px_-16px_rgba(22,42,69,0.12)] grid grid-cols-1 lg:grid-cols-12">

        {{-- Left Visual & Registration Flow Panel (Airy Off-White + Soft Warm Orange Tint) --}}
        <div class="order-2 lg:order-1 lg:col-span-5 relative bg-gradient-to-br from-[#F8F9FB] via-[#F5F7FA] to-[#FFF4EC] lg:border-r lg:border-[#E5E9F0] px-6 py-5 lg:px-7 lg:py-6 flex flex-col gap-3.5 overflow-hidden rounded-b-2xl lg:rounded-br-none lg:rounded-l-2xl">
            {{-- Subtle Geospatial Topographic Contour Lines & Soft Ambient Circles --}}
            <svg class="pointer-events-none absolute inset-0 w-full h-full text-[#162A45]/[0.07]" viewBox="0 0 520 620" fill="none" preserveAspectRatio="xMidYMid slice">
                <path d="M-40 160 C 90 120, 180 210, 310 170 C 410 140, 470 185, 560 150" stroke="currentColor" stroke-width="1.2" stroke-dasharray="4 5"/>
                <path d="M-50 250 C 70 215, 195 295, 330 245 C 430 210, 480 265, 570 230" stroke="currentColor" stroke-width="1.2"/>
                <path d="M-40 345 C 85 305, 175 390, 315 340 C 415 305, 485 355, 565 320" stroke="currentColor" stroke-width="1.2"/>
                <path d="M-30 435 C 95 400, 210 470, 340 425 C 435 395, 495 440, 570 410" stroke="currentColor" stroke-width="1.2" stroke-dasharray="3 5"/>
                <circle cx="435" cy="95" r="56" stroke="currentColor" stroke-width="1" stroke-dasharray="3 4"/>
                <circle cx="435" cy="95" r="34" stroke="currentColor" stroke-width="1"/>
                <circle cx="72" cy="485" r="78" fill="#FDBA74" fill-opacity="0.16"/>
            </svg>
            {{-- Soft bottom-left circle accent --}}
            <div class="pointer-events-none absolute -bottom-16 -left-16 w-48 h-48 rounded-full bg-[#FDBA74]/20"></div>

            <div class="relative z-10 text-center lg:text-left">
                <div class="inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-widest text-[#EA580C] bg-[#FFF3E8] border border-[#FDBA74]/70 px-2.5 py-0.5 rounded-full mb-2 shadow-2xs">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#F26513]"></span>
                    <span>BPBD Kabupaten Sambas · Kalbar</span>
                </div>

                <h1 class="text-lg lg:text-[21px] font-extrabold text-[#162A45] leading-snug tracking-tight max-w-md mx-auto lg:mx-0">
                    Gabung dan pantau banjir
                    <span class="text-[#F26513]">Kabupaten Sambas</span> bersama
                    <span class="text-[#1D3557]">Warga &amp; BPBD</span>!
                </h1>
                <p class="text-[11.5px] text-[#5A6B82] mt-1.5 leading-relaxed max-w-md mx-auto lg:mx-0">
                    Kirim laporan genangan banjir dari lapangan dan pantau status verifikasi Operator Desa secara transparan.
                </p>

                {{-- 3D Animated Illustration Stage (Framed Clean Card — Rapat & Proporsional) --}}
                <div class="relative mt-3.5 mb-3 flex items-center justify-center">
                    <div class="pointer-events-none absolute w-56 h-40 rounded-full bg-[#FDBA74]/20 blur-2xl"></div>

                    <div class="hidden sm:inline-flex items-center gap-1.5 absolute -top-2 left-1 z-20 px-2.5 py-1 rounded-xl bg-white/95 backdrop-blur-xs border border-[#E5E9F0] shadow-md text-[11px] font-bold text-[#162A45] animate-jage-badge-1">
                        <span class="w-2 h-2 rounded-full bg-[#F26513]"></span>
                        <span>193 Desa Terpantau</span>
                    </div>

                    <div class="relative z-10 w-full max-w-[305px] rounded-3xl bg-white p-2 border border-[#E5E9F0] shadow-[0_14px_32px_-14px_rgba(22,42,69,0.16)] animate-jage-float">
                        <div class="rounded-2xl overflow-hidden bg-[#DEF2FD]">
                            <img
                                src="{{ asset('images/login-ilustrasi-lapor.jpg') }}"
                                alt="Ilustrasi Warga Melapor Banjir ke Petugas BPBD JageSambas"
                                class="w-full h-auto object-cover select-none block"
                            >
                        </div>
                    </div>

                    <div class="hidden sm:inline-flex items-center gap-1.5 absolute -bottom-2 right-1 z-20 px-2.5 py-1 rounded-xl bg-[#162A45] text-white shadow-md text-[11px] font-bold">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                        <span>Verifikasi 2-Tahap BPBD</span>
                    </div>
                </div>

                {{-- Compact Platform Trust Metrics Strip --}}
                <div class="grid grid-cols-3 gap-1.5 pt-1 text-center">
                    <div class="rounded-xl bg-white/90 border border-[#E5E9F0] px-2 py-1.5 shadow-2xs">
                        <p class="text-[11px] font-extrabold text-[#162A45] leading-tight">19 Kec</p>
                        <p class="text-[11px] font-medium text-[#5A6B82]">193 Desa</p>
                    </div>
                    <div class="rounded-xl bg-white/90 border border-[#E5E9F0] px-2 py-1.5 shadow-2xs">
                        <p class="text-[11px] font-extrabold text-[#EA580C] leading-tight">BMKG · BIG</p>
                        <p class="text-[11px] font-medium text-[#5A6B82]">Data Live</p>
                    </div>
                    <div class="rounded-xl bg-white/90 border border-[#E5E9F0] px-2 py-1.5 shadow-2xs">
                        <p class="text-[11px] font-extrabold text-[#162A45] leading-tight">24 Jam</p>
                        <p class="text-[11px] font-medium text-[#5A6B82]">Siaga BPBD</p>
                    </div>
                </div>
            </div>

            {{-- Compact Registration Flow Steps --}}
            <div class="relative z-10 mt-auto pt-3 border-t border-[#E5E9F0] text-[11px]">
                <p id="reg-steps-heading" class="font-bold text-[#5A6B82] mb-1.5 uppercase tracking-wider text-[11px]">
                    {{ $activeRole === 'admin_bpbd' ? 'Alur Pendaftaran Admin BPBD' : ($activeRole === 'operator_desa' ? 'Alur Pendaftaran Operator Desa' : 'Alur Pendaftaran Akun Warga') }}
                </p>
                <div class="grid grid-cols-1 gap-1.5">
                    <div class="px-3 py-1.5 rounded-xl bg-white border border-[#E5E9F0] flex flex-wrap items-center justify-between gap-x-2 gap-y-1 shadow-2xs">
                        <span id="reg-step-1-title" class="text-[#162A45] font-semibold min-w-0">
                            {{ $activeRole === 'admin_bpbd' ? '1. Isi Data & Kode BPBD' : ($activeRole === 'operator_desa' ? '1. Isi Data, Desa Tugas & Kode' : '1. Isi Data & Domisili Desa') }}
                        </span>
                        <span id="reg-step-1-badge" class="text-[11px] font-bold text-[#EA580C] bg-[#FFF3E8] px-2 py-0.5 rounded-md shrink-0">
                            {{ $activeRole === 'admin_bpbd' ? 'Kode Pusdalops' : ($activeRole === 'operator_desa' ? 'Kode Undangan' : '19 Kec · 193 Desa') }}
                        </span>
                    </div>
                    <div class="px-3 py-1.5 rounded-xl bg-white border border-[#E5E9F0] flex flex-wrap items-center justify-between gap-x-2 gap-y-1 shadow-2xs">
                        <span id="reg-step-2-title" class="text-[#162A45] font-semibold min-w-0">
                            {{ $isOfficerRole ? '2. Verifikasi OTP & Terbit ID' : '2. Verifikasi OTP 6 Digit' }}
                        </span>
                        <span id="reg-step-2-badge" class="text-[11px] font-bold text-[#EA580C] bg-[#FFF3E8] px-2 py-0.5 rounded-md shrink-0">
                            {{ $isOfficerRole ? 'ID Petugas Otomatis' : 'Via Email Resmi' }}
                        </span>
                    </div>
                    <div class="px-3 py-1.5 rounded-xl bg-white border border-[#E5E9F0] flex flex-wrap items-center justify-between gap-x-2 gap-y-1 shadow-2xs">
                        <span id="reg-step-3-title" class="text-[#162A45] font-semibold min-w-0">
                            {{ $activeRole === 'admin_bpbd' ? '3. Kelola Operasi & KRB Sambas' : ($activeRole === 'operator_desa' ? '3. Verifikasi Laporan Warga Desa' : '3. Akses Lapor & Pantau Banjir') }}
                        </span>
                        <span id="reg-step-3-badge" class="text-[11px] font-bold text-[#EA580C] bg-[#FFF3E8] px-2 py-0.5 rounded-md shrink-0">
                            {{ $activeRole === 'admin_bpbd' ? 'Panel Pusdalops' : ($activeRole === 'operator_desa' ? 'Panel Operator' : 'Real-Time') }}
                        </span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Right Clean White Form Panel --}}
        <div class="order-1 lg:order-2 lg:col-span-7 relative bg-white px-4 py-5 sm:px-6 lg:px-8 lg:py-6 flex flex-col justify-center rounded-t-2xl lg:rounded-tl-none lg:rounded-r-2xl">
            {{-- Subtle Top-Right Diagonal Hatch Lines --}}
            <div class="pointer-events-none absolute top-0 right-0 w-24 h-12 overflow-hidden rounded-tr-2xl">
                <svg class="w-full h-full text-[#FDBA74]/50" viewBox="0 0 120 60" fill="none">
                    <line x1="25" y1="0" x2="55" y2="35" stroke="currentColor" stroke-width="1.5"/>
                    <line x1="40" y1="0" x2="70" y2="35" stroke="currentColor" stroke-width="1.5"/>
                    <line x1="55" y1="0" x2="85" y2="35" stroke="currentColor" stroke-width="1.5"/>
                    <line x1="70" y1="0" x2="100" y2="35" stroke="currentColor" stroke-width="1.5"/>
                    <line x1="85" y1="0" x2="115" y2="35" stroke="currentColor" stroke-width="1.5"/>
                    <line x1="100" y1="0" x2="130" y2="35" stroke="currentColor" stroke-width="1.5"/>
                </svg>
            </div>

            <div class="max-w-lg mx-auto w-full relative z-10">
                {{-- Centered Brand Header --}}
                <div class="text-center mb-4">
                    <div class="inline-flex items-center justify-center gap-2 mb-1.5">
                        <div class="w-8 h-8 rounded-xl bg-[#FFF3E8] p-1 border border-[#FDBA74]/60 shadow-2xs flex items-center justify-center">
                            <img src="{{ asset('images/logo.png') }}" alt="Logo JageSambas" class="w-full h-full object-contain">
                        </div>
                        <span class="text-sm font-extrabold text-[#162A45] tracking-tight">JageSambas</span>
                    </div>
                    <span class="sr-only">Registrasi Akun JageSambas</span>
                    <h2 id="reg-heading" class="text-xl font-extrabold text-[#162A45] tracking-tight">
                        {{ $activeRole === 'admin_bpbd' ? 'Daftar Akun Admin BPBD' : ($activeRole === 'operator_desa' ? 'Daftar Akun Operator Desa' : 'Daftar Akun Warga JageSambas') }}
                    </h2>
                    <p class="text-xs text-[#5A6B82] mt-0.5">
                        Sudah punya akun?
                        <a href="{{ route('login') }}" class="font-bold text-[#EA580C] hover:text-[#162A45] underline underline-offset-2 ml-0.5">Masuk</a>
                    </p>
                </div>

                {{-- 3-Tab Role Switcher --}}
                <div class="grid grid-cols-[minmax(0,0.82fr)_minmax(0,1.26fr)_minmax(0,1.08fr)] sm:grid-cols-3 gap-1 p-1 bg-[#F5F7FA] border border-[#E5E9F0] rounded-xl mb-3.5 text-[11px] sm:text-xs font-semibold w-full">
                    <button type="button" id="reg-tab-warga" onclick="setRegisterRole('warga')" class="w-full py-1.5 px-1 sm:px-2 rounded-lg transition flex items-center justify-center gap-1 cursor-pointer whitespace-nowrap {{ $activeRole === 'warga' ? 'bg-[#162A45] text-white shadow-xs' : 'text-[#5A6B82] hover:text-[#162A45]' }}">
                        <span>Warga</span>
                    </button>
                    <button type="button" id="reg-tab-operator_desa" onclick="setRegisterRole('operator_desa')" class="w-full py-1.5 px-1 sm:px-2 rounded-lg transition flex items-center justify-center gap-1 cursor-pointer whitespace-nowrap {{ $activeRole === 'operator_desa' ? 'bg-[#162A45] text-white shadow-xs' : 'text-[#5A6B82] hover:text-[#162A45]' }}">
                        <span>Operator Desa</span>
                    </button>
                    <button type="button" id="reg-tab-admin_bpbd" onclick="setRegisterRole('admin_bpbd')" class="w-full py-1.5 px-1 sm:px-2 rounded-lg transition flex items-center justify-center gap-1 cursor-pointer whitespace-nowrap {{ $activeRole === 'admin_bpbd' ? 'bg-[#162A45] text-white shadow-xs' : 'text-[#5A6B82] hover:text-[#162A45]' }}">
                        <span>Admin BPBD</span>
                    </button>
                </div>

                <form action="{{ route('register') }}" method="POST" class="space-y-2.5">
                    @csrf
                    <input type="hidden" name="role" id="reg-role-input" value="{{ $activeRole }}">

                    {{-- Invitation Code Field (Only visible on Operator Desa / Admin BPBD tabs) --}}
                    <div id="reg-code-wrap" class="{{ $isOfficerRole ? '' : 'hidden' }} bg-[#F8F9FB] border border-[#E5E9F0] rounded-xl p-3">
                        <div class="flex flex-wrap items-center justify-between gap-x-2 gap-y-1 mb-1.5">
                            <label for="reg-code" class="block text-[11.5px] sm:text-xs font-bold text-[#162A45] leading-tight">
                                Kode Undangan Resmi <span class="text-rose-500">*</span>
                            </label>
                            <span id="reg-code-badge" class="text-[9.5px] sm:text-[10.5px] font-bold uppercase tracking-normal sm:tracking-wider text-[#EA580C] bg-[#FFF3E8] px-1.5 sm:px-2 py-0.5 rounded border border-[#FDBA74]/60 max-w-full leading-tight">
                                {{ $isAdminRole ? 'Khusus Admin BPBD' : 'Khusus Operator Desa' }}
                            </span>
                        </div>
                        <div class="relative">
                            <input
                                type="password"
                                id="reg-code"
                                name="registration_code"
                                {{ $isOfficerRole ? 'required' : '' }}
                                autocomplete="off"
                                placeholder="Masukkan kode undangan"
                                class="w-full h-[42px] rounded-xl border border-[#DCE3EC] text-sm font-mono-num pl-3.5 pr-10 bg-white text-[#162A45] placeholder:text-slate-400 hover:border-[#94A3B8] focus:border-[#F26513] focus:ring-4 focus:ring-[#F26513]/12 focus:outline-none transition"
                            >
                            <button type="button" onclick="togglePassword('reg-code', this)" aria-label="Lihat Kode Undangan" class="absolute inset-y-0 right-0 px-3 flex items-center text-slate-400 hover:text-[#EA580C] transition cursor-pointer">
                                <svg class="w-4 h-4 eye-open" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                <svg class="w-4 h-4 eye-closed hidden" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                            </button>
                        </div>
                        <p id="reg-code-help" class="text-[11px] text-[#5A6B82] mt-1 leading-snug">
                            {{ $isAdminRole ? 'Diperlukan kode undangan khusus Admin BPBD Kab. Sambas.' : 'Diperlukan kode undangan khusus Operator Desa dari Admin BPBD.' }}
                        </p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="reg-name" class="block text-xs font-semibold text-[#162A45] mb-1">Nama Lengkap <span class="text-rose-500">*</span></label>
                            <input id="reg-name" type="text" name="name" value="{{ old('name') }}" required autocomplete="name" enterkeyhint="next" placeholder="Contoh: Hendra Wijaya" class="w-full h-[42px] rounded-xl border border-[#DCE3EC] bg-[#F8F9FB] hover:bg-white focus:bg-white text-sm px-3.5 text-[#162A45] placeholder:text-slate-400 hover:border-[#94A3B8] focus:border-[#F26513] focus:ring-4 focus:ring-[#F26513]/12 focus:outline-none transition">
                        </div>
                        <div>
                            <label for="reg-phone" class="block text-xs font-semibold text-[#162A45] mb-1">Nomor HP / WhatsApp <span class="text-rose-500">*</span></label>
                            <input id="reg-phone" type="tel" inputmode="tel" name="phone" value="{{ old('phone') }}" required autocomplete="tel" enterkeyhint="next" placeholder="0812xxxxxxxx" class="w-full h-[42px] rounded-xl border border-[#DCE3EC] bg-[#F8F9FB] hover:bg-white focus:bg-white text-sm px-3.5 text-[#162A45] placeholder:text-slate-400 hover:border-[#94A3B8] focus:border-[#F26513] focus:ring-4 focus:ring-[#F26513]/12 focus:outline-none transition">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div id="reg-email-wrap" class="{{ $isAdminRole ? 'sm:col-span-2' : '' }}">
                            <label for="reg-email" class="block text-xs font-semibold text-[#162A45] mb-1">Alamat Email (Untuk Kode OTP) <span class="text-rose-500">*</span></label>
                            <input id="reg-email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" autocapitalize="none" autocorrect="off" enterkeyhint="next" placeholder="nama@gmail.com" class="w-full h-[42px] rounded-xl border border-[#DCE3EC] bg-[#F8F9FB] hover:bg-white focus:bg-white text-sm px-3.5 text-[#162A45] placeholder:text-slate-400 hover:border-[#94A3B8] focus:border-[#F26513] focus:ring-4 focus:ring-[#F26513]/12 focus:outline-none transition">
                        </div>
                        <div id="reg-village-wrap" class="{{ $isAdminRole ? 'hidden' : '' }}">
                            <label id="reg-village-label" for="reg-village-select_search" class="block text-xs font-semibold text-[#162A45] mb-1">
                                {{ $activeRole === 'operator_desa' ? 'Desa Tugas di Kab. Sambas' : 'Desa Domisili di Kab. Sambas' }} <span class="text-rose-500">*</span>
                            </label>
                            @include('components.village-search', [
                                'id' => 'reg-village-select',
                                'name' => 'village_id',
                                'districts' => $districts,
                                'selected' => old('village_id'),
                                'required' => ! $isAdminRole,
                                'showCode' => true,
                                'theme' => 'guest',
                                'inputClass' => '!h-[42px] !py-0 !text-sm !font-normal !rounded-xl placeholder:!text-slate-400 hover:!border-[#94A3B8] focus:!ring-4 focus:!ring-[#F26513]/12',
                                'placeholder' => 'Cari desa di Kab. Sambas...',
                            ])
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="reg-password" class="block text-xs font-semibold text-[#162A45] mb-1">Kata Sandi <span class="text-rose-500">*</span></label>
                            <div class="relative">
                                <input type="password" id="reg-password" name="password" required minlength="8" autocomplete="new-password" enterkeyhint="next" placeholder="Minimal 8 karakter" class="w-full h-[42px] rounded-xl border border-[#DCE3EC] bg-[#F8F9FB] hover:bg-white focus:bg-white text-sm pl-3.5 pr-10 text-[#162A45] placeholder:text-slate-400 hover:border-[#94A3B8] focus:border-[#F26513] focus:ring-4 focus:ring-[#F26513]/12 focus:outline-none transition">
                                <button type="button" onclick="togglePassword('reg-password', this)" aria-label="Lihat Kata Sandi" class="absolute inset-y-0 right-0 px-3 flex items-center text-slate-400 hover:text-[#EA580C] transition cursor-pointer">
                                    <svg class="w-4 h-4 eye-open" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                    <svg class="w-4 h-4 eye-closed hidden" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                                </button>
                            </div>
                        </div>
                        <div>
                            <label for="reg-password-confirm" class="block text-xs font-semibold text-[#162A45] mb-1">Konfirmasi Kata Sandi <span class="text-rose-500">*</span></label>
                            <div class="relative">
                                <input type="password" id="reg-password-confirm" name="password_confirmation" required minlength="8" autocomplete="new-password" enterkeyhint="done" placeholder="Ulangi kata sandi" class="w-full h-[42px] rounded-xl border border-[#DCE3EC] bg-[#F8F9FB] hover:bg-white focus:bg-white text-sm pl-3.5 pr-10 text-[#162A45] placeholder:text-slate-400 hover:border-[#94A3B8] focus:border-[#F26513] focus:ring-4 focus:ring-[#F26513]/12 focus:outline-none transition">
                                <button type="button" onclick="togglePassword('reg-password-confirm', this)" aria-label="Lihat Konfirmasi Kata Sandi" class="absolute inset-y-0 right-0 px-3 flex items-center text-slate-400 hover:text-[#EA580C] transition cursor-pointer">
                                    <svg class="w-4 h-4 eye-open" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                    <svg class="w-4 h-4 eye-closed hidden" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-start gap-2 bg-[#FFF7F2] border border-[#FED7AA]/70 rounded-xl p-2.5 text-[11px] text-[#5A6B82] leading-relaxed">
                        <svg class="w-4 h-4 text-[#F26513] shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                        <span id="reg-info-text">
                            @if($activeRole === 'admin_bpbd')
                                Sistem akan mengirimkan <strong class="text-[#162A45]">6 digit kode OTP</strong> ke email Anda. Setelah verifikasi berhasil, akun <strong class="text-[#162A45]">Admin BPBD</strong> aktif dan <strong class="text-[#162A45]">ID Petugas Resmi (PUSDALOPS-...)</strong> diterbitkan otomatis.
                            @elseif($activeRole === 'operator_desa')
                                Sistem akan mengirimkan <strong class="text-[#162A45]">6 digit kode OTP</strong> ke email Anda. Setelah verifikasi berhasil, akun <strong class="text-[#162A45]">Operator Desa</strong> aktif dan <strong class="text-[#162A45]">ID Petugas Resmi (OPD-...)</strong> diterbitkan otomatis.
                            @else
                                Sistem akan mengirimkan <strong class="text-[#162A45]">6 digit kode OTP</strong> ke alamat email yang Anda masukkan untuk mengaktifkan akun Warga.
                            @endif
                        </span>
                    </div>

                    <button type="submit" id="reg-submit-btn" class="w-full py-2.5 px-4 rounded-xl bg-[#162A45] hover:bg-[#1E3A5F] text-white font-bold text-sm shadow-sm transition cursor-pointer">
                        {{ $activeRole === 'admin_bpbd' ? 'Kirim Kode OTP & Daftar Admin BPBD' : ($activeRole === 'operator_desa' ? 'Kirim Kode OTP & Daftar Operator Desa' : 'Kirim Kode OTP & Daftar') }}
                    </button>

                    <div class="flex items-center justify-end text-xs text-[#5A6B82] pt-0.5">
                        <a href="{{ route('public.map') }}" class="text-[#162A45] hover:text-[#EA580C] font-semibold hover:underline transition">
                            Kembali ke Peta
                        </a>
                    </div>
                </form>

                <div class="mt-4 pt-3 border-t border-slate-100 text-center text-[11px] text-[#5A6B82] leading-relaxed">
                    Portal Resmi Kewaspadaan Banjir Kabupaten Sambas.<br>
                    Data pelaporan terverifikasi berjenjang bersama <span class="font-semibold text-[#162A45]">BPBD Kab. Sambas</span>.
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    const REGISTER_ROLE_CONFIG = {
        warga: {
            heading: 'Daftar Akun Warga JageSambas',
            stepsHeading: 'Alur Pendaftaran Akun Warga',
            step1Title: '1. Isi Data & Domisili Desa',
            step1Badge: '19 Kec · 193 Desa',
            step2Title: '2. Verifikasi OTP 6 Digit',
            step2Badge: 'Via Email Resmi',
            step3Title: '3. Akses Lapor & Pantau Banjir',
            step3Badge: 'Real-Time',
            villageLabel: 'Desa Domisili di Kab. Sambas <span class="text-rose-500">*</span>',
            infoHtml: 'Sistem akan mengirimkan <strong class="text-[#162A45]">6 digit kode OTP</strong> ke alamat email yang Anda masukkan untuk mengaktifkan akun Warga.',
            submitText: 'Kirim Kode OTP & Daftar',
            submitClass: 'w-full py-2.5 px-4 rounded-xl bg-[#162A45] hover:bg-[#1E3A5F] text-white font-bold text-sm shadow-sm transition cursor-pointer',
            tabClass: 'bg-[#162A45] text-white shadow-xs',
        },
        operator_desa: {
            heading: 'Daftar Akun Operator Desa',
            stepsHeading: 'Alur Pendaftaran Operator Desa',
            step1Title: '1. Isi Data, Desa Tugas & Kode',
            step1Badge: 'Kode Undangan',
            step2Title: '2. Verifikasi OTP & Terbit ID',
            step2Badge: 'ID Petugas Otomatis',
            step3Title: '3. Verifikasi Laporan Warga Desa',
            step3Badge: 'Panel Operator',
            villageLabel: 'Desa Tugas di Kab. Sambas <span class="text-rose-500">*</span>',
            codeBadge: 'Khusus Operator Desa',
            codeHelp: 'Diperlukan kode undangan khusus Operator Desa dari Admin BPBD.',
            infoHtml: 'Sistem akan mengirimkan <strong class="text-[#162A45]">6 digit kode OTP</strong> ke email Anda. Setelah verifikasi berhasil, akun <strong class="text-[#162A45]">Operator Desa</strong> aktif dan <strong class="text-[#162A45]">ID Petugas Resmi (OPD-...)</strong> diterbitkan otomatis.',
            submitText: 'Kirim Kode OTP & Daftar Operator Desa',
            submitClass: 'w-full py-2.5 px-4 rounded-xl bg-[#162A45] hover:bg-[#1E3A5F] text-white font-bold text-sm shadow-sm transition cursor-pointer',
            tabClass: 'bg-[#162A45] text-white shadow-xs',
        },
        admin_bpbd: {
            heading: 'Daftar Akun Admin BPBD',
            stepsHeading: 'Alur Pendaftaran Admin BPBD',
            step1Title: '1. Isi Data & Kode BPBD',
            step1Badge: 'Kode Pusdalops',
            step2Title: '2. Verifikasi OTP & Terbit ID',
            step2Badge: 'ID Petugas Otomatis',
            step3Title: '3. Kelola Operasi & KRB Sambas',
            step3Badge: 'Panel Pusdalops',
            codeBadge: 'Khusus Admin BPBD',
            codeHelp: 'Diperlukan kode undangan khusus Admin BPBD Kab. Sambas.',
            infoHtml: 'Sistem akan mengirimkan <strong class="text-[#162A45]">6 digit kode OTP</strong> ke email Anda. Setelah verifikasi berhasil, akun <strong class="text-[#162A45]">Admin BPBD</strong> aktif dan <strong class="text-[#162A45]">ID Petugas Resmi (PUSDALOPS-...)</strong> diterbitkan otomatis.',
            submitText: 'Kirim Kode OTP & Daftar Admin BPBD',
            submitClass: 'w-full py-2.5 px-4 rounded-xl bg-[#162A45] hover:bg-[#1E3A5F] text-white font-bold text-sm shadow-sm transition cursor-pointer',
            tabClass: 'bg-[#162A45] text-white shadow-xs',
        },
    };

    function setRegisterRole(role) {
        const cfg = REGISTER_ROLE_CONFIG[role] || REGISTER_ROLE_CONFIG.warga;
        const normalizedRole = REGISTER_ROLE_CONFIG[role] ? role : 'warga';
        const isOfficer = normalizedRole === 'operator_desa' || normalizedRole === 'admin_bpbd';
        const isAdmin = normalizedRole === 'admin_bpbd';

        document.getElementById('reg-role-input').value = normalizedRole;

        ['warga', 'operator_desa', 'admin_bpbd'].forEach((key) => {
            const btn = document.getElementById('reg-tab-' + key);
            if (!btn) return;
            const activeCls = key === normalizedRole
                ? REGISTER_ROLE_CONFIG[key].tabClass
                : 'text-[#5A6B82] hover:text-[#162A45]';
            btn.className = 'w-full py-1.5 px-1 sm:px-2 rounded-lg transition flex items-center justify-center gap-1 cursor-pointer whitespace-nowrap ' + activeCls;
        });

        const codeWrap = document.getElementById('reg-code-wrap');
        const codeInput = document.getElementById('reg-code');
        const codeBadge = document.getElementById('reg-code-badge');
        const codeHelp = document.getElementById('reg-code-help');
        if (isOfficer) {
            codeWrap.classList.remove('hidden');
            codeInput.required = true;
            codeInput.setAttribute('required', 'required');
            if (codeBadge && cfg.codeBadge) codeBadge.textContent = cfg.codeBadge;
            if (codeHelp && cfg.codeHelp) codeHelp.textContent = cfg.codeHelp;
        } else {
            codeWrap.classList.add('hidden');
            codeInput.required = false;
            codeInput.removeAttribute('required');
            codeInput.value = '';
        }

        const emailWrap = document.getElementById('reg-email-wrap');
        const villageWrap = document.getElementById('reg-village-wrap');
        const villageLabel = document.getElementById('reg-village-label');
        const villageSearch = document.getElementById('reg-village-select_search');
        const villageHidden = document.getElementById('reg-village-select');

        if (isAdmin) {
            villageWrap.classList.add('hidden');
            emailWrap.classList.add('sm:col-span-2');
            if (villageSearch) {
                villageSearch.required = false;
                villageSearch.removeAttribute('required');
                villageSearch.setCustomValidity('');
                villageSearch.value = '';
            }
            if (villageHidden) villageHidden.value = '';
        } else {
            villageWrap.classList.remove('hidden');
            emailWrap.classList.remove('sm:col-span-2');
            if (villageLabel && cfg.villageLabel) villageLabel.innerHTML = cfg.villageLabel;
            if (villageSearch) {
                villageSearch.required = true;
                villageSearch.setAttribute('required', 'required');
                villageSearch.setCustomValidity('');
            }
        }

        document.getElementById('reg-heading').textContent = cfg.heading;
        document.getElementById('reg-steps-heading').textContent = cfg.stepsHeading;
        document.getElementById('reg-step-1-title').textContent = cfg.step1Title;
        document.getElementById('reg-step-1-badge').textContent = cfg.step1Badge;
        document.getElementById('reg-step-2-title').textContent = cfg.step2Title;
        document.getElementById('reg-step-2-badge').textContent = cfg.step2Badge;
        document.getElementById('reg-step-3-title').textContent = cfg.step3Title;
        document.getElementById('reg-step-3-badge').textContent = cfg.step3Badge;
        document.getElementById('reg-info-text').innerHTML = cfg.infoHtml;

        const submitBtn = document.getElementById('reg-submit-btn');
        submitBtn.textContent = cfg.submitText;
        submitBtn.className = cfg.submitClass;
    }

    function togglePassword(inputId, btn) {
        const input = document.getElementById(inputId);
        const isHidden = input.type === 'password';
        input.type = isHidden ? 'text' : 'password';
        btn.querySelector('.eye-open').classList.toggle('hidden', isHidden);
        btn.querySelector('.eye-closed').classList.toggle('hidden', !isHidden);
    }

    document.addEventListener('DOMContentLoaded', function () {
        setRegisterRole('{{ $activeRole }}');
    });
</script>
@endsection
