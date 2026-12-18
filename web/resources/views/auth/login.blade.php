@extends('layouts.app')

@section('content')
@php
    $initialMode = old('login_mode', $errors->has('officer_id') || old('officer_id') ? 'petugas' : 'warga');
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
    <div class="relative z-10 w-full max-w-5xl bg-white rounded-2xl border border-[#E5E9F0] shadow-[0_18px_45px_-16px_rgba(22,42,69,0.12)] overflow-hidden grid grid-cols-1 lg:grid-cols-12">

        {{-- Left Visual & Demo Panel (Airy Off-White + Soft Warm Orange Tint) --}}
        <div class="order-2 lg:order-1 lg:col-span-6 relative bg-gradient-to-br from-[#F8F9FB] via-[#F5F7FA] to-[#FFF4EC] lg:border-r lg:border-[#E5E9F0] px-6 py-5 lg:px-8 lg:py-6 flex flex-col gap-3.5 overflow-hidden">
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
                    Permudah pelaporan banjir antara
                    <span class="text-[#F26513]">Warga</span> dan
                    <span class="text-[#1D3557]">Petugas BPBD</span>
                    secara terverifikasi!
                </h1>
                <p class="text-[11.5px] text-[#5A6B82] mt-1.5 leading-relaxed max-w-md mx-auto lg:mx-0">
                    Kirim bukti foto &amp; koordinat GPS langsung dari lapangan, diverifikasi berjenjang oleh Operator Desa dan Pusdalops BPBD.
                </p>

                {{-- 3D Animated Illustration Stage (Framed Clean Card — Seamless on Warm White) --}}
                <div class="relative my-3 py-1 flex items-center justify-center">
                    {{-- Soft radial halo behind illustration --}}
                    <div class="pointer-events-none absolute w-60 h-44 rounded-full bg-[#FDBA74]/20 blur-2xl"></div>

                    {{-- Floating Micro-Badge 1 (Top-Left) --}}
                    <div class="hidden sm:inline-flex items-center gap-1.5 absolute -top-1 left-2 lg:left-0 z-20 px-2.5 py-1 rounded-xl bg-white/95 backdrop-blur-xs border border-[#E5E9F0] shadow-md text-[11px] font-bold text-[#162A45] animate-jage-badge-1">
                        <span class="w-2 h-2 rounded-full bg-[#F26513]"></span>
                        <span>193 Desa Terpantau</span>
                    </div>

                    {{-- Framed Product Showcase Card --}}
                    <div class="relative z-10 w-full max-w-[285px] rounded-3xl bg-white p-2 border border-[#E5E9F0] shadow-[0_16px_36px_-14px_rgba(22,42,69,0.16)] animate-jage-float">
                        <div class="rounded-2xl overflow-hidden bg-[#DEF2FD]">
                            <img
                                src="{{ asset('images/login-ilustrasi-lapor.jpg') }}"
                                alt="Ilustrasi Warga Melapor Banjir ke Petugas BPBD JageSambas"
                                class="w-full h-auto object-cover select-none block"
                            >
                        </div>
                    </div>

                    {{-- Floating Micro-Badge 2 (Bottom-Right) --}}
                    <div class="hidden sm:inline-flex items-center gap-1.5 absolute -bottom-1 right-2 lg:right-0 z-20 px-2.5 py-1 rounded-xl bg-[#162A45] text-white shadow-md text-[11px] font-bold">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                        <span>Verifikasi 2-Tahap BPBD</span>
                    </div>
                </div>
            </div>

            @if(! app()->isProduction())
            {{-- Quick Demo Credentials Box (hanya tampil di luar lingkungan produksi) --}}
            <div class="relative z-10 mt-auto pt-2.5 border-t border-[#E5E9F0] text-[11px]">
                <p class="font-bold text-[#5A6B82] mb-1.5 uppercase tracking-wider text-[11px]">
                    Akun Pengujian Cepat (Klik untuk Isi Otomatis)
                </p>
                <div class="grid grid-cols-1 gap-1.5">
                    <button type="button" onclick="fillDemo('petugas', 'bpbd@jagesambas.test', 'password', 'PUSDALOPS-6101-001')" class="text-left px-3 py-1.5 rounded-xl bg-white hover:bg-[#FFF7F2] border border-[#E5E9F0] hover:border-[#FDBA74] transition flex items-center justify-between gap-2 shadow-2xs cursor-pointer">
                        <span class="text-[#162A45] font-semibold">Admin BPBD Kab. Sambas</span>
                        <span class="font-mono-num text-[11px] font-bold text-[#EA580C] bg-[#FFF3E8] px-2 py-0.5 rounded-md">PUSDALOPS-6101-001</span>
                    </button>
                    <button type="button" onclick="fillDemo('petugas', 'operator.tebas@jagesambas.test', 'password', 'OPD-61.01.04.2001')" class="text-left px-3 py-1.5 rounded-xl bg-white hover:bg-[#FFF7F2] border border-[#E5E9F0] hover:border-[#FDBA74] transition flex items-center justify-between gap-2 shadow-2xs cursor-pointer">
                        <span class="text-[#162A45] font-semibold">Operator Desa Tebas Kuala</span>
                        <span class="font-mono-num text-[11px] font-bold text-[#EA580C] bg-[#FFF3E8] px-2 py-0.5 rounded-md">OPD-61.01.04.2001</span>
                    </button>
                    <button type="button" onclick="fillDemo('warga', 'warga@jagesambas.test', 'password', '')" class="text-left px-3 py-1.5 rounded-xl bg-white hover:bg-[#FFF7F2] border border-[#E5E9F0] hover:border-[#FDBA74] transition flex items-center justify-between gap-2 shadow-2xs cursor-pointer">
                        <span class="text-[#162A45] font-semibold">Warga Pelapor</span>
                        <span class="font-mono-num text-[11px] font-bold text-[#EA580C] bg-[#FFF3E8] px-2 py-0.5 rounded-md">warga@jagesambas.test</span>
                    </button>
                </div>
            </div>
            @endif
        </div>

        {{-- Right Clean White Form Panel --}}
        <div class="order-1 lg:order-2 lg:col-span-6 relative bg-white px-6 py-6 lg:px-10 lg:py-7 flex flex-col justify-center">
            {{-- Subtle Top-Right Diagonal Hatch Lines (matching reference) --}}
            <svg class="pointer-events-none absolute top-0 right-0 w-24 h-12 text-[#FDBA74]/50" viewBox="0 0 120 60" fill="none">
                <line x1="25" y1="0" x2="55" y2="35" stroke="currentColor" stroke-width="1.5"/>
                <line x1="40" y1="0" x2="70" y2="35" stroke="currentColor" stroke-width="1.5"/>
                <line x1="55" y1="0" x2="85" y2="35" stroke="currentColor" stroke-width="1.5"/>
                <line x1="70" y1="0" x2="100" y2="35" stroke="currentColor" stroke-width="1.5"/>
                <line x1="85" y1="0" x2="115" y2="35" stroke="currentColor" stroke-width="1.5"/>
                <line x1="100" y1="0" x2="130" y2="35" stroke="currentColor" stroke-width="1.5"/>
            </svg>

            <div class="max-w-sm mx-auto w-full relative z-10">
                {{-- Centered Brand Header --}}
                <div class="text-center mb-4">
                    <div class="inline-flex items-center justify-center gap-2 mb-2">
                        <div class="w-8 h-8 rounded-xl bg-[#FFF3E8] p-1 border border-[#FDBA74]/60 shadow-2xs flex items-center justify-center">
                            <img src="{{ asset('images/logo.png') }}" alt="Logo JageSambas" class="w-full h-full object-contain">
                        </div>
                        <span class="text-sm font-extrabold text-[#162A45] tracking-tight">JageSambas</span>
                    </div>
                    <h2 class="text-xl font-extrabold text-[#162A45] tracking-tight">Hai, selamat datang kembali</h2>
                    <p id="login-register-warga" class="text-xs text-[#5A6B82] mt-0.5 {{ $initialMode === 'petugas' ? 'hidden' : '' }}">
                        Belum punya akun?
                        <a href="{{ route('register', ['role' => 'warga']) }}" class="font-bold text-[#EA580C] hover:text-[#162A45] underline underline-offset-2 ml-0.5">Daftar Akun Warga</a>
                    </p>
                    <p id="login-register-petugas" class="text-xs text-[#5A6B82] mt-1 {{ $initialMode === 'petugas' ? '' : 'hidden' }}">
                        Belum punya akun petugas?
                        <span class="inline-flex flex-wrap items-center justify-center gap-x-2 gap-y-0.5 ml-0.5">
                            <a href="{{ route('register', ['role' => 'operator_desa']) }}" class="font-bold text-[#EA580C] hover:text-[#162A45] underline underline-offset-2">Daftar Operator Desa</a>
                            <span class="text-slate-300">·</span>
                            <a href="{{ route('register', ['role' => 'admin_bpbd']) }}" class="font-bold text-[#162A45] hover:text-[#EA580C] underline underline-offset-2">Daftar Admin BPBD</a>
                        </span>
                    </p>
                </div>

                {{-- 2-Tab Role Switcher --}}
                <div class="grid grid-cols-[minmax(0,0.88fr)_minmax(0,1.12fr)] sm:grid-cols-2 gap-1 p-1 bg-[#F5F7FA] border border-[#E5E9F0] rounded-xl mb-3.5 text-[11px] sm:text-xs font-semibold w-full">
                    <button type="button" id="tab-btn-warga" onclick="setLoginMode('warga')" class="w-full py-2 sm:py-1.5 px-2 sm:px-3 rounded-lg transition flex items-center justify-center gap-1 sm:gap-1.5 cursor-pointer whitespace-nowrap {{ $initialMode !== 'petugas' ? 'bg-[#162A45] text-white shadow-xs' : 'text-[#5A6B82] hover:text-[#162A45]' }}">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        <span>Warga Pelapor</span>
                    </button>
                    <button type="button" id="tab-btn-petugas" onclick="setLoginMode('petugas')" class="w-full py-2 sm:py-1.5 px-2 sm:px-3 rounded-lg transition flex items-center justify-center gap-1 sm:gap-1.5 cursor-pointer whitespace-nowrap {{ $initialMode === 'petugas' ? 'bg-[#162A45] text-white shadow-xs' : 'text-[#5A6B82] hover:text-[#162A45]' }}">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 2L4 5v6.09c0 5.05 3.41 9.76 8 10.91 4.59-1.15 8-5.86 8-10.91V5l-8-3z"/></svg>
                        <span>Petugas Desa / BPBD</span>
                    </button>
                </div>

                <form action="{{ route('login') }}" method="POST" class="space-y-3">
                    @csrf
                    <input type="hidden" name="login_mode" id="login-mode-input" value="{{ $initialMode }}">

                    {{-- Officer ID Field (Only visible on Petugas tab) --}}
                    <div id="officer-id-wrap" class="{{ $initialMode === 'petugas' ? '' : 'hidden' }} bg-[#F8F9FB] border border-[#E5E9F0] rounded-xl p-3">
                        <div class="flex items-center justify-between gap-2 mb-1">
                            <label for="login-officer-id" class="block text-xs font-bold text-[#162A45]">
                                ID Petugas Resmi <span class="text-rose-500">*</span>
                            </label>
                            <span class="text-[11px] font-bold uppercase tracking-wider text-[#EA580C] bg-[#FFF3E8] px-2 py-0.5 rounded border border-[#FDBA74]/60">Wajib Petugas</span>
                        </div>
                        <input
                            type="text"
                            id="login-officer-id"
                            name="officer_id"
                            value="{{ old('officer_id') }}"
                            autocapitalize="characters"
                            autocorrect="off"
                            enterkeyhint="next"
                            placeholder="Contoh: PUSDALOPS-6101-001"
                            class="w-full h-[42px] rounded-xl border border-[#DCE3EC] text-sm font-mono-num uppercase px-3.5 bg-white text-[#162A45] placeholder:text-slate-400 hover:border-[#94A3B8] focus:border-[#F26513] focus:ring-4 focus:ring-[#F26513]/12 focus:outline-none transition"
                        >
                        <div class="mt-2 grid grid-cols-1 gap-1.5 text-[11px] text-[#5A6B82]">
                            <div class="flex items-center justify-between gap-2 bg-white border border-[#E5E9F0] rounded-lg px-2.5 py-1">
                                <span class="font-medium whitespace-nowrap">Admin BPBD</span>
                                <strong class="font-mono-num text-[#162A45] whitespace-nowrap">PUSDALOPS-6101-XXX</strong>
                            </div>
                            <div class="flex items-center justify-between gap-2 bg-white border border-[#E5E9F0] rounded-lg px-2.5 py-1">
                                <span class="font-medium whitespace-nowrap">Operator Desa</span>
                                <strong class="font-mono-num text-[#162A45] whitespace-nowrap">OPD-61.01.XX.XXXX</strong>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label id="login-email-label" class="block text-xs font-semibold text-[#162A45] mb-1">
                            {{ $initialMode === 'petugas' ? 'Email Dinas / Nomor HP Petugas' : 'Alamat Email atau Nomor HP Warga' }}
                        </label>
                        <input type="text" id="login-email" name="email" value="{{ old('email') }}" required autocomplete="username" autocapitalize="none" autocorrect="off" enterkeyhint="next" placeholder="Contoh: nama@email.com atau 0812xxxx" class="w-full rounded-xl border border-[#DCE3EC] bg-[#F8F9FB] hover:bg-white focus:bg-white text-sm px-3.5 py-2.5 text-[#162A45] placeholder:text-slate-400 hover:border-[#94A3B8] focus:border-[#F26513] focus:ring-4 focus:ring-[#F26513]/12 focus:outline-none transition">
                    </div>

                    <div>
                        <div class="flex items-center justify-between gap-2 mb-1">
                            <label for="login-password" class="block text-xs font-semibold text-[#162A45]">Kata Sandi</label>
                            <a href="{{ route('password.request') }}" class="text-[11px] font-semibold text-[#EA580C] hover:text-[#162A45] hover:underline transition">
                                Lupa Kata Sandi?
                            </a>
                        </div>
                        <div class="relative">
                            <input type="password" id="login-password" name="password" required autocomplete="current-password" enterkeyhint="go" placeholder="Masukkan kata sandi kamu" class="w-full rounded-xl border border-[#DCE3EC] bg-[#F8F9FB] hover:bg-white focus:bg-white text-sm pl-3.5 pr-10 py-2.5 text-[#162A45] placeholder:text-slate-400 hover:border-[#94A3B8] focus:border-[#F26513] focus:ring-4 focus:ring-[#F26513]/12 focus:outline-none transition">
                            <button type="button" onclick="togglePassword('login-password', this)" aria-label="Lihat Kata Sandi" class="absolute inset-y-0 right-0 px-3 flex items-center text-slate-400 hover:text-[#EA580C] transition cursor-pointer">
                                <svg class="w-4 h-4 eye-open" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                <svg class="w-4 h-4 eye-closed hidden" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                            </button>
                        </div>
                    </div>

                    <button type="submit" id="login-submit-btn" class="w-full py-2.5 px-4 rounded-xl bg-[#162A45] hover:bg-[#1E3A5F] text-white font-bold text-sm shadow-sm transition cursor-pointer">
                        {{ $initialMode === 'petugas' ? 'Masuk sebagai Petugas Resmi' : 'Masuk' }}
                    </button>

                    <div class="flex items-center justify-between text-xs text-[#5A6B82] pt-0.5">
                        <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                            <input type="checkbox" name="remember" class="rounded border-[#CBD5E1] text-[#F26513] focus:ring-[#F26513]/40">
                            <span>Ingat perangkat ini</span>
                        </label>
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
    function setLoginMode(mode) {
        const isPetugas = mode === 'petugas';
        document.getElementById('login-mode-input').value = mode;
        const wrap = document.getElementById('officer-id-wrap');
        const officerInput = document.getElementById('login-officer-id');
        const btnWarga = document.getElementById('tab-btn-warga');
        const btnPetugas = document.getElementById('tab-btn-petugas');
        const emailLabel = document.getElementById('login-email-label');
        const submitBtn = document.getElementById('login-submit-btn');
        const regWarga = document.getElementById('login-register-warga');
        const regPetugas = document.getElementById('login-register-petugas');

        if (isPetugas) {
            wrap.classList.remove('hidden');
            officerInput.required = true;
            btnPetugas.className = 'w-full py-2 sm:py-1.5 px-2 sm:px-3 rounded-lg transition flex items-center justify-center gap-1 sm:gap-1.5 whitespace-nowrap bg-[#162A45] text-white shadow-xs cursor-pointer';
            btnWarga.className = 'w-full py-2 sm:py-1.5 px-2 sm:px-3 rounded-lg transition flex items-center justify-center gap-1 sm:gap-1.5 whitespace-nowrap text-[#5A6B82] hover:text-[#162A45] cursor-pointer';
            emailLabel.textContent = 'Email Dinas / Nomor HP Petugas';
            submitBtn.textContent = 'Masuk sebagai Petugas Resmi';
            submitBtn.className = 'w-full py-2.5 px-4 rounded-xl bg-[#162A45] hover:bg-[#1E3A5F] text-white font-bold text-sm shadow-sm transition cursor-pointer';
            if (regWarga) regWarga.classList.add('hidden');
            if (regPetugas) regPetugas.classList.remove('hidden');
        } else {
            wrap.classList.add('hidden');
            officerInput.required = false;
            officerInput.value = '';
            btnWarga.className = 'w-full py-2 sm:py-1.5 px-2 sm:px-3 rounded-lg transition flex items-center justify-center gap-1 sm:gap-1.5 whitespace-nowrap bg-[#162A45] text-white shadow-xs cursor-pointer';
            btnPetugas.className = 'w-full py-2 sm:py-1.5 px-2 sm:px-3 rounded-lg transition flex items-center justify-center gap-1 sm:gap-1.5 whitespace-nowrap text-[#5A6B82] hover:text-[#162A45] cursor-pointer';
            emailLabel.textContent = 'Alamat Email atau Nomor HP Warga';
            submitBtn.textContent = 'Masuk';
            submitBtn.className = 'w-full py-2.5 px-4 rounded-xl bg-[#162A45] hover:bg-[#1E3A5F] text-white font-bold text-sm shadow-sm transition cursor-pointer';
            if (regWarga) regWarga.classList.remove('hidden');
            if (regPetugas) regPetugas.classList.add('hidden');
        }
    }

    @if(! app()->isProduction())
    function fillDemo(mode, email, password, officerId) {
        setLoginMode(mode);
        document.getElementById('login-email').value = email;
        document.getElementById('login-password').value = password;
        document.getElementById('login-officer-id').value = officerId || '';
    }
    @endif

    function togglePassword(inputId, btn) {
        const input = document.getElementById(inputId);
        const isHidden = input.type === 'password';
        input.type = isHidden ? 'text' : 'password';
        btn.querySelector('.eye-open').classList.toggle('hidden', isHidden);
        btn.querySelector('.eye-closed').classList.toggle('hidden', !isHidden);
    }

    document.addEventListener('DOMContentLoaded', function () {
        setLoginMode('{{ $initialMode }}');
    });
</script>
@endsection
