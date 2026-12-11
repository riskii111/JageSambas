@extends('layouts.app')

@section('content')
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
    {{-- Subtle Ambient Decorative Shapes (matching login aesthetic) --}}
    <div class="pointer-events-none absolute -bottom-24 -left-24 w-72 h-72 rounded-full bg-[#98D5EE]/35 blur-2xl"></div>
    <div class="pointer-events-none absolute -bottom-16 -right-16 w-64 h-64 rounded-full border border-[#4FB3DA]/40"></div>
    <div class="pointer-events-none absolute bottom-10 right-12 w-3.5 h-3.5 rounded-full bg-[#1786B4]/80 hidden lg:block"></div>

    <div class="relative z-10 w-full max-w-5xl bg-white rounded-2xl border border-[#98D5EE]/50 shadow-[0_18px_45px_-16px_rgba(4,32,46,0.15)] grid grid-cols-1 lg:grid-cols-12">

        {{-- Left Visual & Registration Flow Panel (Airy Ice Blue #DEF2FD matching login) --}}
        <div class="lg:col-span-5 relative bg-[#DEF2FD] px-6 py-5 lg:px-7 lg:py-6 flex flex-col justify-between overflow-hidden rounded-t-2xl lg:rounded-tr-none lg:rounded-l-2xl">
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
                    Gabung dan pantau banjir
                    <span class="text-[#1786B4]">Kabupaten Sambas</span> bersama
                    <span class="text-[#0F5E83]">Warga &amp; BPBD</span>!
                </h1>
                <p class="text-[11.5px] text-[#0A3C55]/80 mt-1.5 leading-relaxed max-w-md">
                    Kirim laporan genangan banjir dari lapangan dan pantau status verifikasi Operator Desa secara transparan.
                </p>

                {{-- 3D Animated Illustration Stage with Soft Halo & Floating Micro-Badge --}}
                <div class="relative my-2.5 py-1 flex items-center justify-center">
                    {{-- Soft radial halo behind illustration --}}
                    <div class="pointer-events-none absolute w-56 h-40 rounded-full bg-white/55 blur-2xl"></div>
                    {{-- Subtle orbit ring --}}
                    <div class="pointer-events-none absolute w-[250px] h-[165px] rounded-[34px] border border-[#98D5EE]/55 bg-white/15"></div>

                    {{-- Floating Micro-Badge (Top-Left) --}}
                    <div class="hidden sm:inline-flex items-center gap-1.5 absolute top-1 left-2 lg:left-0 z-20 px-2.5 py-1 rounded-xl bg-white/90 backdrop-blur-xs border border-[#98D5EE]/70 shadow-sm text-[10px] font-bold text-[#04202E] animate-jage-badge-1">
                        <span class="w-2 h-2 rounded-full bg-[#1786B4] animate-pulse"></span>
                        <span>193 Desa Terpantau</span>
                    </div>

                    {{-- Main 3D Illustration (edge-feathered seamlessly) --}}
                    <img
                        src="{{ asset('images/login-ilustrasi-lapor.jpg') }}"
                        alt="Ilustrasi Warga Melapor Banjir ke Petugas BPBD JageSambas"
                        class="relative z-10 w-full max-w-[245px] h-auto object-contain select-none animate-jage-float jage-soft-mask"
                    >
                </div>
            </div>

            {{-- Compact Registration Flow Steps (matching login bottom card strip) --}}
            <div class="relative z-10 pt-2.5 border-t border-[#98D5EE]/70 text-[11px]">
                <p class="font-bold text-[#0A3C55] mb-1.5 uppercase tracking-wider text-[10px]">
                    Alur Pendaftaran Akun Warga
                </p>
                <div class="grid grid-cols-1 gap-1.5">
                    <div class="px-3 py-1.5 rounded-xl bg-white/85 border border-[#98D5EE]/75 flex items-center justify-between gap-2 shadow-2xs">
                        <span class="text-[#04202E] font-semibold">1. Isi Data &amp; Domisili Desa</span>
                        <span class="text-[10px] font-bold text-[#0F5E83] bg-[#E1F2FA] px-2 py-0.5 rounded-md">19 Kec · 193 Desa</span>
                    </div>
                    <div class="px-3 py-1.5 rounded-xl bg-white/85 border border-[#98D5EE]/75 flex items-center justify-between gap-2 shadow-2xs">
                        <span class="text-[#04202E] font-semibold">2. Verifikasi OTP 6 Digit</span>
                        <span class="text-[10px] font-bold text-[#0F5E83] bg-[#E1F2FA] px-2 py-0.5 rounded-md">Via Email Resmi</span>
                    </div>
                    <div class="px-3 py-1.5 rounded-xl bg-white/85 border border-[#98D5EE]/75 flex items-center justify-between gap-2 shadow-2xs">
                        <span class="text-[#04202E] font-semibold">3. Akses Lapor &amp; Pantau Banjir</span>
                        <span class="text-[10px] font-bold text-[#0F5E83] bg-[#E1F2FA] px-2 py-0.5 rounded-md">Real-Time</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Right Clean White Form Panel --}}
        <div class="lg:col-span-7 relative bg-white px-6 py-5 lg:px-8 lg:py-6 flex flex-col justify-center rounded-b-2xl lg:rounded-bl-none lg:rounded-r-2xl">
            {{-- Subtle Top-Right Diagonal Hatch Lines (matching login) --}}
            <div class="pointer-events-none absolute top-0 right-0 w-24 h-12 overflow-hidden rounded-tr-2xl">
                <svg class="w-full h-full text-[#98D5EE]/65" viewBox="0 0 120 60" fill="none">
                    <line x1="25" y1="0" x2="55" y2="35" stroke="currentColor" stroke-width="1.5"/>
                    <line x1="40" y1="0" x2="70" y2="35" stroke="currentColor" stroke-width="1.5"/>
                    <line x1="55" y1="0" x2="85" y2="35" stroke="currentColor" stroke-width="1.5"/>
                    <line x1="70" y1="0" x2="100" y2="35" stroke="currentColor" stroke-width="1.5"/>
                    <line x1="85" y1="0" x2="115" y2="35" stroke="currentColor" stroke-width="1.5"/>
                    <line x1="100" y1="0" x2="130" y2="35" stroke="currentColor" stroke-width="1.5"/>
                </svg>
            </div>

            <div class="max-w-lg mx-auto w-full relative z-10">
                {{-- Centered Brand Header (matching login) --}}
                <div class="text-center mb-4">
                    <div class="inline-flex items-center justify-center gap-2 mb-1.5">
                        <div class="w-8 h-8 rounded-xl bg-white p-1 border border-[#E1F2FA] shadow-xs flex items-center justify-center">
                            <img src="{{ asset('images/logo.png') }}" alt="Logo JageSambas" class="w-full h-full object-contain">
                        </div>
                        <span class="text-sm font-extrabold text-[#04202E] tracking-tight">JageSambas</span>
                    </div>
                    <span class="sr-only">Registrasi Warga Pelapor</span>
                    <h2 class="text-xl font-extrabold text-[#04202E] tracking-tight">
                        Daftar Akun Warga JageSambas
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Sudah punya akun?
                        <a href="{{ route('login') }}" class="font-bold text-[#0F5E83] hover:text-[#04202E] underline underline-offset-2 ml-0.5">Masuk</a>
                    </p>
                </div>

                <form action="{{ route('register') }}" method="POST" class="space-y-3.5">
                    @csrf

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="reg-name" class="block text-xs font-semibold text-[#0A3C55] mb-1">Nama Lengkap <span class="text-rose-500">*</span></label>
                            <input id="reg-name" type="text" name="name" value="{{ old('name') }}" required placeholder="Contoh: Hendra Wijaya" class="w-full rounded-xl border-slate-300 text-sm px-3.5 py-2 border text-[#04202E] placeholder:text-slate-400 focus:border-[#0F5E83] focus:ring-2 focus:ring-[#1786B4]/20 focus:outline-none transition">
                        </div>
                        <div>
                            <label for="reg-phone" class="block text-xs font-semibold text-[#0A3C55] mb-1">Nomor HP / WhatsApp <span class="text-rose-500">*</span></label>
                            <input id="reg-phone" type="text" name="phone" value="{{ old('phone') }}" required placeholder="0812xxxxxxxx" class="w-full rounded-xl border-slate-300 text-sm px-3.5 py-2 border text-[#04202E] placeholder:text-slate-400 focus:border-[#0F5E83] focus:ring-2 focus:ring-[#1786B4]/20 focus:outline-none transition">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="reg-email" class="block text-xs font-semibold text-[#0A3C55] mb-1">Alamat Email (Untuk Kode OTP) <span class="text-rose-500">*</span></label>
                            <input id="reg-email" type="email" name="email" value="{{ old('email') }}" required placeholder="nama@gmail.com" class="w-full rounded-xl border-slate-300 text-sm px-3.5 py-2 border text-[#04202E] placeholder:text-slate-400 focus:border-[#0F5E83] focus:ring-2 focus:ring-[#1786B4]/20 focus:outline-none transition">
                        </div>
                        <div id="reg-village-wrap">
                            <label for="reg-village-select_search" class="block text-xs font-semibold text-[#0A3C55] mb-1">Desa Domisili di Kab. Sambas <span class="text-rose-500">*</span></label>
                            @include('components.village-search', [
                                'id' => 'reg-village-select',
                                'name' => 'village_id',
                                'districts' => $districts,
                                'selected' => old('village_id'),
                                'required' => true,
                                'showCode' => true,
                                'theme' => 'guest',
                                'placeholder' => 'Cari desa di Kab. Sambas...',
                            ])
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="reg-password" class="block text-xs font-semibold text-[#0A3C55] mb-1">Kata Sandi <span class="text-rose-500">*</span></label>
                            <div class="relative">
                                <input type="password" id="reg-password" name="password" required minlength="8" placeholder="Minimal 8 karakter" class="w-full rounded-xl border-slate-300 text-sm pl-3.5 pr-10 py-2 border text-[#04202E] placeholder:text-slate-400 focus:border-[#0F5E83] focus:ring-2 focus:ring-[#1786B4]/20 focus:outline-none transition">
                                <button type="button" onclick="togglePassword('reg-password', this)" aria-label="Lihat Kata Sandi" class="absolute inset-y-0 right-0 px-3 flex items-center text-slate-400 hover:text-[#0F5E83] transition cursor-pointer">
                                    <svg class="w-4 h-4 eye-open" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                    <svg class="w-4 h-4 eye-closed hidden" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                                </button>
                            </div>
                        </div>
                        <div>
                            <label for="reg-password-confirm" class="block text-xs font-semibold text-[#0A3C55] mb-1">Konfirmasi Kata Sandi <span class="text-rose-500">*</span></label>
                            <div class="relative">
                                <input type="password" id="reg-password-confirm" name="password_confirmation" required minlength="8" placeholder="Ulangi kata sandi" class="w-full rounded-xl border-slate-300 text-sm pl-3.5 pr-10 py-2 border text-[#04202E] placeholder:text-slate-400 focus:border-[#0F5E83] focus:ring-2 focus:ring-[#1786B4]/20 focus:outline-none transition">
                                <button type="button" onclick="togglePassword('reg-password-confirm', this)" aria-label="Lihat Konfirmasi Kata Sandi" class="absolute inset-y-0 right-0 px-3 flex items-center text-slate-400 hover:text-[#0F5E83] transition cursor-pointer">
                                    <svg class="w-4 h-4 eye-open" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                    <svg class="w-4 h-4 eye-closed hidden" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-start gap-2 bg-[#E1F2FA]/45 border border-[#98D5EE]/60 rounded-xl p-2.5 text-[11px] text-[#0A3C55] leading-relaxed">
                        <svg class="w-4 h-4 text-[#0F5E83] shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                        <span>Sistem akan mengirimkan <strong class="text-[#04202E]">6 digit kode OTP</strong> ke alamat email yang Anda masukkan untuk mengaktifkan akun Warga. Akun Petugas Desa / BPBD didaftarkan secara resmi oleh Admin BPBD.</span>
                    </div>

                    <button type="submit" id="reg-submit-btn" class="w-full py-2.5 px-4 rounded-xl bg-[#0F5E83] hover:bg-[#0A3C55] text-white font-bold text-sm shadow-sm transition cursor-pointer">
                        Kirim Kode OTP &amp; Daftar
                    </button>

                    <div class="flex items-center justify-between text-xs text-slate-600 pt-0.5">
                        <a href="{{ route('login') }}" class="text-[#0F5E83] hover:text-[#04202E] font-semibold hover:underline transition">
                            Sudah punya akun? Masuk
                        </a>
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
    function togglePassword(inputId, btn) {
        const input = document.getElementById(inputId);
        const isHidden = input.type === 'password';
        input.type = isHidden ? 'text' : 'password';
        btn.querySelector('.eye-open').classList.toggle('hidden', isHidden);
        btn.querySelector('.eye-closed').classList.toggle('hidden', !isHidden);
    }
</script>
@endsection
