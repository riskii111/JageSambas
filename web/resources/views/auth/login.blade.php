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

<div class="relative flex items-start justify-center px-2 sm:px-4 pt-1 pb-4 rounded-2xl overflow-hidden bg-gradient-to-br from-[#EDF5FA] via-[#F4F8FB] to-[#E1F2FA]/70">
    {{-- Subtle Ambient Decorative Shapes (matching reference aesthetic) --}}
    <div class="pointer-events-none absolute -bottom-24 -left-24 w-72 h-72 rounded-full bg-[#98D5EE]/35 blur-2xl"></div>
    <div class="pointer-events-none absolute -bottom-16 -right-16 w-64 h-64 rounded-full border border-[#4FB3DA]/40"></div>
    <div class="pointer-events-none absolute bottom-10 right-12 w-3.5 h-3.5 rounded-full bg-[#1786B4]/80 hidden lg:block"></div>

    <div class="relative z-10 w-full max-w-5xl bg-white rounded-2xl border border-[#98D5EE]/50 shadow-[0_18px_45px_-16px_rgba(4,32,46,0.15)] overflow-hidden grid grid-cols-1 lg:grid-cols-12">

        {{-- Left Visual & Demo Panel (Airy Ice Blue #DEF2FD seamless with 3D illustration) --}}
        <div class="lg:col-span-6 relative bg-[#DEF2FD] px-6 py-5 lg:px-8 lg:py-6 flex flex-col justify-between overflow-hidden">
            {{-- Subtle Geospatial Topographic Contour Lines & Soft Ambient Circles --}}
            <svg class="pointer-events-none absolute inset-0 w-full h-full text-[#4FB3DA]/25" viewBox="0 0 520 620" fill="none" preserveAspectRatio="xMidYMid slice">
                <path d="M-40 160 C 90 120, 180 210, 310 170 C 410 140, 470 185, 560 150" stroke="currentColor" stroke-width="1.2" stroke-dasharray="4 5"/>
                <path d="M-50 250 C 70 215, 195 295, 330 245 C 430 210, 480 265, 570 230" stroke="currentColor" stroke-width="1.2"/>
                <path d="M-40 345 C 85 305, 175 390, 315 340 C 415 305, 485 355, 565 320" stroke="currentColor" stroke-width="1.2"/>
                <path d="M-30 435 C 95 400, 210 470, 340 425 C 435 395, 495 440, 570 410" stroke="currentColor" stroke-width="1.2" stroke-dasharray="3 5"/>
                <circle cx="435" cy="95" r="56" stroke="currentColor" stroke-width="1" stroke-dasharray="3 4"/>
                <circle cx="435" cy="95" r="34" stroke="currentColor" stroke-width="1"/>
                <circle cx="72" cy="485" r="78" fill="#98D5EE" fill-opacity="0.22"/>
            </svg>
            {{-- Soft bottom-left circle accent --}}
            <div class="pointer-events-none absolute -bottom-16 -left-16 w-48 h-48 rounded-full bg-[#98D5EE]/35"></div>

            <div class="relative z-10">
                <div class="inline-flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-widest text-[#0F5E83] bg-white/85 border border-[#98D5EE]/75 px-2.5 py-0.5 rounded-full mb-2 shadow-2xs">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#1786B4]"></span>
                    <span>BPBD Kabupaten Sambas · Kalbar</span>
                </div>

                <h1 class="text-lg lg:text-[21px] font-extrabold text-[#04202E] leading-snug tracking-tight max-w-md">
                    Permudah pelaporan banjir antara
                    <span class="text-[#1786B4]">Warga</span> dan
                    <span class="text-[#0F5E83]">Petugas BPBD</span>
                    secara terverifikasi!
                </h1>
                <p class="text-[11.5px] text-[#0A3C55]/80 mt-1.5 leading-relaxed max-w-md">
                    Kirim bukti foto &amp; koordinat GPS langsung dari lapangan, diverifikasi berjenjang oleh Operator Desa dan Pusdalops BPBD.
                </p>

                {{-- 3D Animated Illustration Stage with Soft Halo & Floating Micro-Badges --}}
                <div class="relative my-2 py-1 flex items-center justify-center">
                    {{-- Soft radial halo behind illustration --}}
                    <div class="pointer-events-none absolute w-56 h-40 rounded-full bg-white/55 blur-2xl"></div>
                    {{-- Subtle dashed orbit ring --}}
                    <div class="pointer-events-none absolute w-[265px] h-[175px] rounded-[34px] border border-[#98D5EE]/55 bg-white/15"></div>

                    {{-- Floating Micro-Badge 1 (Top-Left) --}}
                    <div class="hidden sm:inline-flex items-center gap-1.5 absolute top-1 left-2 lg:left-1 z-20 px-2.5 py-1 rounded-xl bg-white/90 backdrop-blur-xs border border-[#98D5EE]/70 shadow-sm text-[10px] font-bold text-[#04202E] animate-jage-badge-1">
                        <span class="w-2 h-2 rounded-full bg-[#1786B4] animate-pulse"></span>
                        <span>193 Desa Terpantau</span>
                    </div>

                    {{-- Main 3D Illustration (edge-feathered seamlessly) --}}
                    <img
                        src="{{ asset('images/login-ilustrasi-lapor.jpg') }}"
                        alt="Ilustrasi Warga Melapor Banjir ke Petugas BPBD JageSambas"
                        class="relative z-10 w-full max-w-[265px] h-auto object-contain select-none animate-jage-float jage-soft-mask"
                    >
                </div>
            </div>

            @if(! app()->isProduction())
            {{-- Quick Demo Credentials Box (hanya tampil di luar lingkungan produksi) --}}
            <div class="relative z-10 pt-2.5 border-t border-[#98D5EE]/70 text-[11px]">
                <p class="font-bold text-[#0A3C55] mb-1.5 uppercase tracking-wider text-[10px]">
                    Akun Pengujian Cepat (Klik untuk Isi Otomatis)
                </p>
                <div class="grid grid-cols-1 gap-1.5">
                    <button type="button" onclick="fillDemo('petugas', 'bpbd@jagesambas.test', 'password', 'PUSDALOPS-6101-001')" class="text-left px-3 py-1.5 rounded-xl bg-white/85 hover:bg-white border border-[#98D5EE]/75 hover:border-[#1786B4] transition flex items-center justify-between gap-2 shadow-2xs cursor-pointer">
                        <span class="text-[#04202E] font-semibold">Admin BPBD Kab. Sambas</span>
                        <span class="font-mono-num text-[10px] font-bold text-[#0F5E83] bg-[#E1F2FA] px-2 py-0.5 rounded-md">PUSDALOPS-6101-001</span>
                    </button>
                    <button type="button" onclick="fillDemo('petugas', 'operator.tebas@jagesambas.test', 'password', 'OPD-61.01.04.2001')" class="text-left px-3 py-1.5 rounded-xl bg-white/85 hover:bg-white border border-[#98D5EE]/75 hover:border-[#1786B4] transition flex items-center justify-between gap-2 shadow-2xs cursor-pointer">
                        <span class="text-[#04202E] font-semibold">Operator Desa Tebas Kuala</span>
                        <span class="font-mono-num text-[10px] font-bold text-[#0F5E83] bg-[#E1F2FA] px-2 py-0.5 rounded-md">OPD-61.01.04.2001</span>
                    </button>
                    <button type="button" onclick="fillDemo('warga', 'warga@jagesambas.test', 'password', '')" class="text-left px-3 py-1.5 rounded-xl bg-white/85 hover:bg-white border border-[#98D5EE]/75 hover:border-[#1786B4] transition flex items-center justify-between gap-2 shadow-2xs cursor-pointer">
                        <span class="text-[#04202E] font-semibold">Warga Pelapor</span>
                        <span class="font-mono-num text-[10px] font-bold text-[#0F5E83] bg-[#E1F2FA] px-2 py-0.5 rounded-md">warga@jagesambas.test</span>
                    </button>
                </div>
            </div>
            @endif
        </div>

        {{-- Right Clean White Form Panel --}}
        <div class="lg:col-span-6 relative bg-white px-6 py-6 lg:px-10 lg:py-7 flex flex-col justify-center">
            {{-- Subtle Top-Right Diagonal Hatch Lines (matching reference) --}}
            <svg class="pointer-events-none absolute top-0 right-0 w-24 h-12 text-[#98D5EE]/65" viewBox="0 0 120 60" fill="none">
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
                        <div class="w-8 h-8 rounded-xl bg-white p-1 border border-[#E1F2FA] shadow-xs flex items-center justify-center">
                            <img src="{{ asset('images/logo.png') }}" alt="Logo JageSambas" class="w-full h-full object-contain">
                        </div>
                        <span class="text-sm font-extrabold text-[#04202E] tracking-tight">JageSambas</span>
                    </div>
                    <h2 class="text-xl font-extrabold text-[#04202E] tracking-tight">Hai, selamat datang kembali</h2>
                    <p id="login-register-warga" class="text-xs text-slate-500 mt-0.5 {{ $initialMode === 'petugas' ? 'hidden' : '' }}">
                        Belum punya akun?
                        <a href="{{ route('register', ['role' => 'warga']) }}" class="font-bold text-[#0F5E83] hover:text-[#04202E] underline underline-offset-2 ml-0.5">Daftar Akun Warga</a>
                    </p>
                    <p id="login-register-petugas" class="text-xs text-slate-500 mt-1 {{ $initialMode === 'petugas' ? '' : 'hidden' }}">
                        Belum punya akun petugas?
                        <span class="inline-flex flex-wrap items-center justify-center gap-x-2 gap-y-0.5 ml-0.5">
                            <a href="{{ route('register', ['role' => 'operator_desa']) }}" class="font-bold text-[#0F5E83] hover:text-[#04202E] underline underline-offset-2">Daftar Operator Desa</a>
                            <span class="text-slate-300">·</span>
                            <a href="{{ route('register', ['role' => 'admin_bpbd']) }}" class="font-bold text-[#0A3C55] hover:text-[#04202E] underline underline-offset-2">Daftar Admin BPBD</a>
                        </span>
                    </p>
                </div>

                {{-- 2-Tab Role Switcher --}}
                <div class="grid grid-cols-2 gap-1.5 p-1 bg-[#E1F2FA]/75 border border-[#98D5EE]/60 rounded-xl mb-3.5 text-xs font-semibold">
                    <button type="button" id="tab-btn-warga" onclick="setLoginMode('warga')" class="py-1.5 px-3 rounded-lg transition flex items-center justify-center gap-1.5 cursor-pointer {{ $initialMode !== 'petugas' ? 'bg-[#0F5E83] text-white shadow-sm' : 'text-[#0A3C55] hover:text-[#04202E]' }}">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        <span>Warga Pelapor</span>
                    </button>
                    <button type="button" id="tab-btn-petugas" onclick="setLoginMode('petugas')" class="py-1.5 px-3 rounded-lg transition flex items-center justify-center gap-1.5 cursor-pointer {{ $initialMode === 'petugas' ? 'bg-[#0A3C55] text-white shadow-sm' : 'text-[#0A3C55] hover:text-[#04202E]' }}">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 2L4 5v6.09c0 5.05 3.41 9.76 8 10.91 4.59-1.15 8-5.86 8-10.91V5l-8-3z"/></svg>
                        <span>Petugas Desa / BPBD</span>
                    </button>
                </div>

                <form action="{{ route('login') }}" method="POST" class="space-y-3">
                    @csrf
                    <input type="hidden" name="login_mode" id="login-mode-input" value="{{ $initialMode }}">

                    {{-- Officer ID Field (Only visible on Petugas tab) --}}
                    <div id="officer-id-wrap" class="{{ $initialMode === 'petugas' ? '' : 'hidden' }} bg-[#E1F2FA]/60 border border-[#98D5EE] rounded-xl p-3">
                        <div class="flex items-center justify-between gap-2 mb-1">
                            <label for="login-officer-id" class="block text-xs font-bold text-[#04202E]">
                                ID Petugas Resmi <span class="text-rose-500">*</span>
                            </label>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-[#0F5E83] bg-white px-2 py-0.5 rounded border border-[#98D5EE]/70">Wajib Petugas</span>
                        </div>
                        <input
                            type="text"
                            id="login-officer-id"
                            name="officer_id"
                            value="{{ old('officer_id') }}"
                            autocapitalize="characters"
                            autocorrect="off"
                            enterkeyhint="next"
                            placeholder="PUSDALOPS-6101-001 / OPD-61.01.02.2001"
                            class="w-full rounded-lg border-slate-300 text-xs font-mono-num uppercase px-3 py-2 border bg-white text-[#04202E] focus:border-[#0F5E83] focus:ring-2 focus:ring-[#1786B4]/20 focus:outline-none transition"
                        >
                        <p class="text-[10px] text-[#0A3C55]/85 mt-1 leading-snug">
                            • Admin BPBD: <strong class="font-mono-num text-[#04202E]">PUSDALOPS-6101-XXX</strong> &nbsp;·&nbsp; Operator: <strong class="font-mono-num text-[#04202E]">OPD-61.01.XX.XXXX</strong>
                        </p>
                    </div>

                    <div>
                        <label id="login-email-label" class="block text-xs font-semibold text-[#0A3C55] mb-1">
                            {{ $initialMode === 'petugas' ? 'Email Dinas / Nomor HP Petugas' : 'Alamat Email atau Nomor HP Warga' }}
                        </label>
                        <input type="text" id="login-email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" autocapitalize="none" autocorrect="off" enterkeyhint="next" placeholder="Contoh: nama@email.com atau 0812xxxx" class="w-full rounded-xl border-slate-300 text-sm px-3.5 py-2 border text-[#04202E] placeholder:text-slate-400 focus:border-[#0F5E83] focus:ring-2 focus:ring-[#1786B4]/20 focus:outline-none transition">
                    </div>

                    <div>
                        <div class="flex items-center justify-between gap-2 mb-1">
                            <label for="login-password" class="block text-xs font-semibold text-[#0A3C55]">Kata Sandi</label>
                            <a href="{{ route('password.request') }}" class="text-[11px] font-semibold text-[#0F5E83] hover:text-[#04202E] hover:underline transition">
                                Lupa Kata Sandi?
                            </a>
                        </div>
                        <div class="relative">
                            <input type="password" id="login-password" name="password" required autocomplete="current-password" enterkeyhint="go" placeholder="Masukkan kata sandi kamu" class="w-full rounded-xl border-slate-300 text-sm pl-3.5 pr-10 py-2 border text-[#04202E] placeholder:text-slate-400 focus:border-[#0F5E83] focus:ring-2 focus:ring-[#1786B4]/20 focus:outline-none transition">
                            <button type="button" onclick="togglePassword('login-password', this)" aria-label="Lihat Kata Sandi" class="absolute inset-y-0 right-0 px-3 flex items-center text-slate-400 hover:text-[#0F5E83] transition cursor-pointer">
                                <svg class="w-4 h-4 eye-open" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                <svg class="w-4 h-4 eye-closed hidden" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                            </button>
                        </div>
                    </div>

                    <button type="submit" id="login-submit-btn" class="w-full py-2.5 px-4 rounded-xl bg-[#0F5E83] hover:bg-[#0A3C55] text-white font-bold text-sm shadow-sm transition cursor-pointer">
                        {{ $initialMode === 'petugas' ? 'Masuk sebagai Petugas Resmi' : 'Masuk' }}
                    </button>

                    <div class="flex items-center justify-between text-xs text-slate-600 pt-0.5">
                        <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                            <input type="checkbox" name="remember" class="rounded border-slate-300 text-[#0F5E83] focus:ring-[#1786B4]">
                            <span>Ingat perangkat ini</span>
                        </label>
                        <a href="{{ route('public.map') }}" class="text-[#0F5E83] hover:text-[#04202E] font-semibold hover:underline transition">
                            Kembali ke Peta
                        </a>
                    </div>
                </form>

                <div class="mt-4 pt-3 border-t border-slate-100 text-center text-[11px] text-slate-400 leading-relaxed">
                    Portal Resmi Kewaspadaan Banjir Kabupaten Sambas.<br>
                    Data pelaporan terverifikasi berjenjang bersama <span class="font-semibold text-[#0A3C55]">BPBD Kab. Sambas</span>.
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
            btnPetugas.className = 'py-1.5 px-3 rounded-lg transition flex items-center justify-center gap-1.5 bg-[#0A3C55] text-white shadow-sm cursor-pointer';
            btnWarga.className = 'py-1.5 px-3 rounded-lg transition flex items-center justify-center gap-1.5 text-[#0A3C55] hover:text-[#04202E] cursor-pointer';
            emailLabel.textContent = 'Email Dinas / Nomor HP Petugas';
            submitBtn.textContent = 'Masuk sebagai Petugas Resmi';
            submitBtn.className = 'w-full py-2.5 px-4 rounded-xl bg-[#0A3C55] hover:bg-[#04202E] text-white font-bold text-sm shadow-sm transition cursor-pointer';
            if (regWarga) regWarga.classList.add('hidden');
            if (regPetugas) regPetugas.classList.remove('hidden');
        } else {
            wrap.classList.add('hidden');
            officerInput.required = false;
            officerInput.value = '';
            btnWarga.className = 'py-1.5 px-3 rounded-lg transition flex items-center justify-center gap-1.5 bg-[#0F5E83] text-white shadow-sm cursor-pointer';
            btnPetugas.className = 'py-1.5 px-3 rounded-lg transition flex items-center justify-center gap-1.5 text-[#0A3C55] hover:text-[#04202E] cursor-pointer';
            emailLabel.textContent = 'Alamat Email atau Nomor HP Warga';
            submitBtn.textContent = 'Masuk';
            submitBtn.className = 'w-full py-2.5 px-4 rounded-xl bg-[#0F5E83] hover:bg-[#0A3C55] text-white font-bold text-sm shadow-sm transition cursor-pointer';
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
