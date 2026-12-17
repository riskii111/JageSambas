@extends('layouts.app')

@section('content')
<div class="min-h-[calc(100dvh-140px)] md:min-h-[calc(100dvh-88px)] flex items-center justify-center px-3 sm:px-4 py-6 lg:py-10 rounded-2xl md:rounded-3xl bg-gradient-to-br from-[#F8F9FB] via-[#FFFFFF] to-[#FFF5EE]/65">
    <div class="w-full max-w-md bg-white rounded-2xl md:rounded-3xl border border-[#E5E9F0] shadow-[0_20px_50px_-16px_rgba(22,42,69,0.12)] overflow-hidden">

        {{-- Institutional Header Banner --}}
        <div class="relative bg-gradient-to-r from-[#162A45] via-[#1D3557] to-[#23416B] text-white px-6 py-5 overflow-hidden">
            <div class="pointer-events-none absolute inset-0 opacity-[0.06]" style="background-image: linear-gradient(to right, #ffffff 1px, transparent 1px), linear-gradient(to bottom, #ffffff 1px, transparent 1px); background-size: 24px 24px;"></div>
            <div class="relative z-10 flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-white p-1.5 shadow-sm flex items-center justify-center shrink-0">
                    <img src="{{ asset('images/logo.png') }}" alt="Logo JageSambas" class="w-full h-full object-contain">
                </div>
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-widest text-[#FDBA74] block">Pemulihan Akun</span>
                    <h1 class="text-base font-extrabold tracking-tight text-white">Lupa Kata Sandi</h1>
                </div>
            </div>
        </div>

        <div class="p-6 lg:p-7 space-y-5">
            <p class="text-xs text-[#5A6B82] leading-relaxed">
                Masukkan alamat email akun JageSambas Anda. Kami akan mengirimkan tautan aman untuk mengatur ulang kata sandi Anda.
            </p>

            <form action="{{ route('password.email') }}" method="POST" class="space-y-4">
                @csrf

                <div>
                    <label for="forgot-email" class="block text-xs font-semibold text-[#162A45] mb-1.5">Alamat Email Terdaftar <span class="text-rose-500">*</span></label>
                    <input
                        id="forgot-email"
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        required
                        autocomplete="email"
                        autocapitalize="none"
                        autocorrect="off"
                        enterkeyhint="send"
                        placeholder="nama@email.com"
                        class="w-full rounded-xl border border-[#DCE3EC] bg-[#F8F9FB] hover:bg-white focus:bg-white text-sm px-3.5 py-2.5 text-[#162A45] placeholder:text-slate-400 hover:border-[#94A3B8] focus:border-[#F26513] focus:ring-4 focus:ring-[#F26513]/12 focus:outline-none transition"
                    >
                </div>

                <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-[#162A45] hover:bg-[#1E3A5F] text-white font-bold text-sm shadow-sm transition cursor-pointer">
                    Kirim Tautan Reset Kata Sandi
                </button>
            </form>

            <div class="pt-4 border-t border-slate-100 flex items-center justify-between text-xs text-[#5A6B82]">
                <a href="{{ route('login') }}" class="font-semibold text-[#EA580C] hover:text-[#162A45] hover:underline transition">
                    &larr; Kembali ke Halaman Masuk
                </a>
                <a href="{{ route('public.map') }}" class="hover:text-[#162A45] font-medium hover:underline transition">
                    Peta Publik
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
