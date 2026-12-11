@extends('layouts.app')

@section('content')
<div class="min-h-[calc(100vh-88px)] flex items-center justify-center px-4 py-8 lg:py-10 bg-gradient-to-br from-[#EDF5FA] via-[#F4F8FB] to-[#E1F2FA]/70">
    <div class="w-full max-w-md bg-white rounded-2xl border border-[#98D5EE]/50 shadow-[0_20px_50px_-16px_rgba(4,32,46,0.15)] overflow-hidden">

        {{-- Institutional Header Banner --}}
        <div class="relative bg-gradient-to-r from-[#04202E] via-[#0A3C55] to-[#0F5E83] text-white px-6 py-5 overflow-hidden">
            <div class="pointer-events-none absolute inset-0 opacity-[0.06]" style="background-image: linear-gradient(to right, #ffffff 1px, transparent 1px), linear-gradient(to bottom, #ffffff 1px, transparent 1px); background-size: 24px 24px;"></div>
            <div class="relative z-10 flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-white p-1.5 shadow-sm flex items-center justify-center shrink-0">
                    <img src="{{ asset('images/logo.png') }}" alt="Logo JageSambas" class="w-full h-full object-contain">
                </div>
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-widest text-[#98D5EE] block">Pemulihan Akun</span>
                    <h1 class="text-base font-extrabold tracking-tight text-[#E1F2FA]">Lupa Kata Sandi</h1>
                </div>
            </div>
        </div>

        <div class="p-6 lg:p-7 space-y-5">
            <p class="text-xs text-[#0A3C55] leading-relaxed">
                Masukkan alamat email akun JageSambas Anda. Kami akan mengirimkan tautan aman untuk mengatur ulang kata sandi Anda.
            </p>

            <form action="{{ route('password.email') }}" method="POST" class="space-y-4">
                @csrf

                <div>
                    <label for="forgot-email" class="block text-xs font-semibold text-[#0A3C55] mb-1.5">Alamat Email Terdaftar <span class="text-rose-500">*</span></label>
                    <input
                        id="forgot-email"
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        required
                        autofocus
                        placeholder="nama@email.com"
                        class="w-full rounded-xl border-slate-300 text-sm px-3.5 py-2.5 border text-[#04202E] placeholder:text-slate-400 focus:border-[#0F5E83] focus:ring-2 focus:ring-[#1786B4]/20 focus:outline-none transition"
                    >
                </div>

                <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-[#0F5E83] hover:bg-[#0A3C55] text-white font-bold text-sm shadow-sm transition cursor-pointer">
                    Kirim Tautan Reset Kata Sandi
                </button>
            </form>

            <div class="pt-4 border-t border-slate-200 flex items-center justify-between text-xs text-slate-500">
                <a href="{{ route('login') }}" class="font-semibold text-[#0F5E83] hover:text-[#04202E] hover:underline transition">
                    &larr; Kembali ke Halaman Masuk
                </a>
                <a href="{{ route('public.map') }}" class="hover:text-[#04202E] font-medium hover:underline transition">
                    Peta Publik
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
