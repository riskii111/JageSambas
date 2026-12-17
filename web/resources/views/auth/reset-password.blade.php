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
                    <span class="text-[10px] font-bold uppercase tracking-widest text-[#FDBA74] block">Keamanan Akun</span>
                    <h1 class="text-base font-extrabold tracking-tight text-white">Atur Ulang Kata Sandi</h1>
                </div>
            </div>
        </div>

        <div class="p-6 lg:p-7 space-y-5">
            <form action="{{ route('password.update') }}" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                <div>
                    <label for="reset-email" class="block text-xs font-semibold text-[#162A45] mb-1.5">Alamat Email <span class="text-rose-500">*</span></label>
                    <input
                        id="reset-email"
                        type="email"
                        name="email"
                        value="{{ old('email', $email) }}"
                        required
                        autocomplete="email"
                        autocapitalize="none"
                        autocorrect="off"
                        enterkeyhint="next"
                        placeholder="nama@email.com"
                        class="w-full rounded-xl border border-[#DCE3EC] bg-[#F8F9FB] hover:bg-white focus:bg-white text-sm px-3.5 py-2.5 text-[#162A45] placeholder:text-slate-400 hover:border-[#94A3B8] focus:border-[#F26513] focus:ring-4 focus:ring-[#F26513]/12 focus:outline-none transition"
                    >
                </div>

                <div>
                    <label for="reset-password" class="block text-xs font-semibold text-[#162A45] mb-1.5">Kata Sandi Baru <span class="text-rose-500">*</span></label>
                    <div class="relative">
                        <input
                            id="reset-password"
                            type="password"
                            name="password"
                            required
                            minlength="8"
                            autocomplete="new-password"
                            enterkeyhint="next"
                            placeholder="Minimal 8 karakter"
                            class="w-full rounded-xl border border-[#DCE3EC] bg-[#F8F9FB] hover:bg-white focus:bg-white text-sm pl-3.5 pr-10 py-2.5 text-[#162A45] placeholder:text-slate-400 hover:border-[#94A3B8] focus:border-[#F26513] focus:ring-4 focus:ring-[#F26513]/12 focus:outline-none transition"
                        >
                        <button type="button" onclick="togglePassword('reset-password', this)" aria-label="Lihat Kata Sandi Baru" class="absolute inset-y-0 right-0 px-3 flex items-center text-slate-400 hover:text-[#EA580C] transition cursor-pointer">
                            <svg class="w-4 h-4 eye-open" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg class="w-4 h-4 eye-closed hidden" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                        </button>
                    </div>
                </div>

                <div>
                    <label for="reset-password-confirm" class="block text-xs font-semibold text-[#162A45] mb-1.5">Konfirmasi Kata Sandi Baru <span class="text-rose-500">*</span></label>
                    <div class="relative">
                        <input
                            id="reset-password-confirm"
                            type="password"
                            name="password_confirmation"
                            required
                            minlength="8"
                            autocomplete="new-password"
                            enterkeyhint="done"
                            placeholder="Ulangi kata sandi baru"
                            class="w-full rounded-xl border border-[#DCE3EC] bg-[#F8F9FB] hover:bg-white focus:bg-white text-sm pl-3.5 pr-10 py-2.5 text-[#162A45] placeholder:text-slate-400 hover:border-[#94A3B8] focus:border-[#F26513] focus:ring-4 focus:ring-[#F26513]/12 focus:outline-none transition"
                        >
                        <button type="button" onclick="togglePassword('reset-password-confirm', this)" aria-label="Lihat Konfirmasi Kata Sandi Baru" class="absolute inset-y-0 right-0 px-3 flex items-center text-slate-400 hover:text-[#EA580C] transition cursor-pointer">
                            <svg class="w-4 h-4 eye-open" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg class="w-4 h-4 eye-closed hidden" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                        </button>
                    </div>
                </div>

                <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-[#162A45] hover:bg-[#1E3A5F] text-white font-bold text-sm shadow-sm transition cursor-pointer">
                    Simpan Kata Sandi Baru
                </button>
            </form>

            <div class="pt-4 border-t border-slate-100 text-center text-xs text-[#5A6B82]">
                <a href="{{ route('login') }}" class="font-semibold text-[#EA580C] hover:text-[#162A45] hover:underline transition">
                    &larr; Kembali ke Halaman Masuk
                </a>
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
