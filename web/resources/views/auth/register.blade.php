@extends('layouts.app')

@section('content')
<div class="min-h-[calc(100vh-88px)] flex items-center justify-center px-4 py-8 lg:py-10 bg-gradient-to-br from-[#EDF5FA] via-[#F4F8FB] to-[#E1F2FA]/70">
    <div class="w-full max-w-3xl bg-white rounded-2xl border border-[#98D5EE]/50 shadow-[0_20px_50px_-16px_rgba(4,32,46,0.15)] overflow-hidden">

        {{-- Institutional Header Banner (Calm Небо Palette) --}}
        <div class="relative bg-gradient-to-r from-[#04202E] via-[#0A3C55] to-[#0F5E83] text-white px-7 py-6 lg:px-9 lg:py-7 overflow-hidden">
            <div class="pointer-events-none absolute inset-0 opacity-[0.06]" style="background-image: linear-gradient(to right, #ffffff 1px, transparent 1px), linear-gradient(to bottom, #ffffff 1px, transparent 1px); background-size: 28px 28px;"></div>
            <div class="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-start gap-3.5">
                    <div class="w-11 h-11 rounded-xl bg-white p-1.5 shadow-sm flex items-center justify-center shrink-0 mt-0.5">
                        <img src="{{ asset('images/logo.png') }}" alt="Logo JageSambas" class="w-full h-full object-contain">
                    </div>
                    <div>
                        <span class="inline-flex items-center gap-1.5 text-[10px] uppercase tracking-widest font-bold text-[#98D5EE]">
                            Registrasi Warga Pelapor
                        </span>
                        <h1 class="text-xl lg:text-2xl font-extrabold text-[#E1F2FA] tracking-tight mt-0.5 leading-snug">
                            Daftar Akun Warga JageSambas
                        </h1>
                        <p class="text-xs text-[#98D5EE]/90 mt-1 leading-relaxed max-w-xl">
                            Kirim laporan genangan banjir dari lapangan dan pantau status verifikasi Operator Desa secara transparan.
                        </p>
                    </div>
                </div>
                <a href="{{ route('login') }}" class="shrink-0 inline-flex items-center justify-center px-3.5 py-2 rounded-xl bg-white/10 hover:bg-white/20 border border-[#98D5EE]/30 text-xs font-semibold text-[#E1F2FA] transition">
                    Sudah punya akun? Masuk
                </a>
            </div>
        </div>

        {{-- Form Container --}}
        <div class="p-7 lg:p-9">
            <form action="{{ route('register') }}" method="POST" class="space-y-4">
                @csrf

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="reg-name" class="block text-xs font-semibold text-[#0A3C55] mb-1.5">Nama Lengkap <span class="text-rose-500">*</span></label>
                        <input id="reg-name" type="text" name="name" value="{{ old('name') }}" required placeholder="Contoh: Hendra Wijaya" class="w-full rounded-xl border-slate-300 text-sm px-3.5 py-2.5 border text-[#04202E] placeholder:text-slate-400 focus:border-[#0F5E83] focus:ring-2 focus:ring-[#1786B4]/20 focus:outline-none transition">
                    </div>
                    <div>
                        <label for="reg-phone" class="block text-xs font-semibold text-[#0A3C55] mb-1.5">Nomor HP / WhatsApp <span class="text-rose-500">*</span></label>
                        <input id="reg-phone" type="text" name="phone" value="{{ old('phone') }}" required placeholder="0812xxxxxxxx" class="w-full rounded-xl border-slate-300 text-sm px-3.5 py-2.5 border text-[#04202E] placeholder:text-slate-400 focus:border-[#0F5E83] focus:ring-2 focus:ring-[#1786B4]/20 focus:outline-none transition">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="reg-email" class="block text-xs font-semibold text-[#0A3C55] mb-1.5">Alamat Email (Untuk Terima Kode OTP) <span class="text-rose-500">*</span></label>
                        <input id="reg-email" type="email" name="email" value="{{ old('email') }}" required placeholder="nama@gmail.com" class="w-full rounded-xl border-slate-300 text-sm px-3.5 py-2.5 border text-[#04202E] placeholder:text-slate-400 focus:border-[#0F5E83] focus:ring-2 focus:ring-[#1786B4]/20 focus:outline-none transition">
                    </div>
                    <div id="reg-village-wrap">
                        <label for="reg-village-select_search" class="block text-xs font-semibold text-[#0A3C55] mb-1.5">Desa Domisili di Kab. Sambas <span class="text-rose-500">*</span></label>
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

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="reg-password" class="block text-xs font-semibold text-[#0A3C55] mb-1.5">Kata Sandi <span class="text-rose-500">*</span></label>
                        <div class="relative">
                            <input type="password" id="reg-password" name="password" required minlength="8" placeholder="Minimal 8 karakter" class="w-full rounded-xl border-slate-300 text-sm pl-3.5 pr-10 py-2.5 border text-[#04202E] placeholder:text-slate-400 focus:border-[#0F5E83] focus:ring-2 focus:ring-[#1786B4]/20 focus:outline-none transition">
                            <button type="button" onclick="togglePassword('reg-password', this)" aria-label="Lihat Kata Sandi" class="absolute inset-y-0 right-0 px-3 flex items-center text-slate-400 hover:text-[#0F5E83] transition cursor-pointer">
                                <svg class="w-4 h-4 eye-open" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                <svg class="w-4 h-4 eye-closed hidden" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                            </button>
                        </div>
                    </div>
                    <div>
                        <label for="reg-password-confirm" class="block text-xs font-semibold text-[#0A3C55] mb-1.5">Konfirmasi Kata Sandi <span class="text-rose-500">*</span></label>
                        <div class="relative">
                            <input type="password" id="reg-password-confirm" name="password_confirmation" required minlength="8" placeholder="Ulangi kata sandi" class="w-full rounded-xl border-slate-300 text-sm pl-3.5 pr-10 py-2.5 border text-[#04202E] placeholder:text-slate-400 focus:border-[#0F5E83] focus:ring-2 focus:ring-[#1786B4]/20 focus:outline-none transition">
                            <button type="button" onclick="togglePassword('reg-password-confirm', this)" aria-label="Lihat Konfirmasi Kata Sandi" class="absolute inset-y-0 right-0 px-3 flex items-center text-slate-400 hover:text-[#0F5E83] transition cursor-pointer">
                                <svg class="w-4 h-4 eye-open" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                <svg class="w-4 h-4 eye-closed hidden" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="flex items-start gap-2.5 bg-[#E1F2FA]/45 border border-[#98D5EE]/60 rounded-xl p-3.5 text-xs text-[#0A3C55]">
                    <svg class="w-4 h-4 text-[#0F5E83] shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                    <span>Sistem akan mengirimkan <strong class="text-[#04202E]">6 digit kode OTP</strong> ke alamat email yang Anda masukkan untuk mengaktifkan akun Warga. Akun Petugas Desa / BPBD didaftarkan secara resmi oleh Admin BPBD.</span>
                </div>

                <div class="pt-2 flex items-center justify-end gap-3">
                    <a href="{{ route('public.map') }}" class="px-4 py-2.5 rounded-xl border border-slate-300 text-[#0A3C55] text-xs font-semibold hover:bg-[#E1F2FA]/40 transition">Batal</a>
                    <button type="submit" id="reg-submit-btn" class="px-6 py-2.5 rounded-xl bg-[#0F5E83] hover:bg-[#0A3C55] text-white text-sm font-bold shadow-sm transition cursor-pointer">
                        Kirim Kode OTP &amp; Daftar
                    </button>
                </div>
            </form>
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
