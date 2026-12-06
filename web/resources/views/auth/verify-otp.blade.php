@extends('layouts.app')

@section('content')
<div class="min-h-[calc(100vh-88px)] flex items-center justify-center px-4 py-8 lg:py-10 bg-gradient-to-br from-[#EDF5FA] via-[#F4F8FB] to-[#E1F2FA]/70">
    <div class="w-full max-w-md bg-white rounded-2xl border border-[#98D5EE]/50 shadow-[0_20px_50px_-16px_rgba(4,32,46,0.15)] overflow-hidden">

        {{-- Top Institutional Banner (Calm Небо Palette) --}}
        <div class="relative bg-gradient-to-r from-[#04202E] via-[#0A3C55] to-[#0F5E83] text-white px-6 py-5 overflow-hidden">
            <div class="pointer-events-none absolute inset-0 opacity-[0.06]" style="background-image: linear-gradient(to right, #ffffff 1px, transparent 1px), linear-gradient(to bottom, #ffffff 1px, transparent 1px); background-size: 24px 24px;"></div>
            <div class="relative z-10 flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-white p-1.5 shadow-sm flex items-center justify-center shrink-0">
                    <img src="{{ asset('images/logo.png') }}" alt="Logo JageSambas" class="w-full h-full object-contain">
                </div>
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-widest text-[#98D5EE] block">Verifikasi Keamanan Email</span>
                    <h1 class="text-base font-extrabold tracking-tight text-[#E1F2FA]">Masukkan 6 Digit Kode OTP</h1>
                </div>
            </div>
        </div>

        <div class="p-6 lg:p-7 space-y-5">
            <div class="text-xs text-[#0A3C55] leading-relaxed">
                Kami telah mengirimkan 6 digit kode verifikasi (OTP) ke alamat email terdaftar:
                <span class="block mt-1.5 font-mono-num font-bold text-[#04202E] bg-[#E1F2FA]/65 border border-[#98D5EE] px-3 py-2 rounded-xl">
                    {{ $user->email }}
                </span>
            </div>

            @if($user->officer_id)
                <div class="bg-[#E1F2FA]/65 border border-[#98D5EE] rounded-xl p-3.5 text-xs text-[#04202E]">
                    <span class="font-bold uppercase tracking-wider text-[10px] text-[#0F5E83] block">ID Petugas Resmi Anda ({{ $user->roleLabel() }})</span>
                    <span class="font-mono-num text-sm font-extrabold text-[#04202E] mt-1 block">{{ $user->officer_id }}</span>
                    <span class="text-[11px] text-[#0A3C55] mt-0.5 block">Catat ID Petugas ini untuk digunakan saat masuk melalui Tab Petugas Desa / BPBD.</span>
                </div>
            @endif

            @if($isDevMailer)
                <div class="bg-amber-50 border border-amber-200 rounded-xl p-3.5 text-xs text-amber-900">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-bold uppercase tracking-wider text-[10px] text-amber-700">Mode Simulasi / Lokal ({{ strtoupper($mailer) }})</span>
                        <button type="button" onclick="fillOtpCode('{{ $user->otp_code }}')" class="text-[11px] font-bold text-[#0F5E83] hover:text-[#04202E] hover:underline cursor-pointer">
                            Isi Otomatis
                        </button>
                    </div>
                    <p class="text-[11px] text-amber-800 mt-1.5 leading-relaxed">
                        Karena <code>MAIL_MAILER={{ $mailer }}</code> belum diarahkan ke SMTP Gmail, kode OTP untuk pengujian saat ini adalah:
                        <strong class="font-mono-num text-sm tracking-widest text-slate-900 bg-white px-2 py-0.5 rounded border border-amber-300 ml-1">{{ $user->otp_code }}</strong>
                    </p>
                </div>
            @endif

            <form action="{{ route('otp.verify') }}" method="POST" id="otp-form" class="space-y-4">
                @csrf
                <input type="hidden" name="email" value="{{ $user->email }}">
                <input type="hidden" name="otp_code" id="otp-hidden-input" value="{{ old('otp_code') }}">

                <div>
                    <label class="block text-xs font-semibold text-[#0A3C55] mb-2.5 text-center">Ketik 6 Angka Kode OTP</label>
                    <div class="grid grid-cols-6 gap-2 max-w-xs mx-auto" id="otp-boxes">
                        @for($i = 0; $i < 6; $i++)
                            <input
                                type="text"
                                inputmode="numeric"
                                maxlength="1"
                                data-idx="{{ $i }}"
                                class="otp-digit w-full h-12 text-center font-mono-num text-lg font-bold text-[#04202E] rounded-xl border border-slate-300 focus:border-[#0F5E83] focus:ring-2 focus:ring-[#1786B4]/20 focus:outline-none transition"
                            >
                        @endfor
                    </div>
                </div>

                <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-[#0F5E83] hover:bg-[#0A3C55] text-white font-bold text-sm shadow-sm transition cursor-pointer">
                    Verifikasi &amp; Aktifkan Akun
                </button>
            </form>

            <div class="pt-4 border-t border-slate-200 flex items-center justify-between text-xs text-slate-500">
                <form action="{{ route('otp.resend') }}" method="POST">
                    @csrf
                    <input type="hidden" name="email" value="{{ $user->email }}">
                    <button type="submit" class="font-semibold text-[#0F5E83] hover:text-[#04202E] hover:underline transition cursor-pointer">
                        Kirim Ulang Kode OTP
                    </button>
                </form>
                <a href="{{ route('register') }}" class="hover:text-[#04202E] font-medium underline transition">
                    Ganti Email Pendaftaran
                </a>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const inputs = Array.from(document.querySelectorAll('.otp-digit'));
    const hidden = document.getElementById('otp-hidden-input');

    function syncHidden() {
        hidden.value = inputs.map(el => el.value.replace(/\D/g, '')).join('');
    }

    inputs.forEach((input, idx) => {
        input.addEventListener('input', function (e) {
            const val = e.target.value.replace(/\D/g, '');
            e.target.value = val.slice(-1);
            syncHidden();
            if (val && idx < inputs.length - 1) {
                inputs[idx + 1].focus();
            }
        });

        input.addEventListener('keydown', function (e) {
            if (e.key === 'Backspace' && !e.target.value && idx > 0) {
                inputs[idx - 1].focus();
            }
        });

        input.addEventListener('paste', function (e) {
            e.preventDefault();
            const pasted = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '').slice(0, 6);
            pasted.split('').forEach((ch, i) => {
                if (inputs[i]) inputs[i].value = ch;
            });
            syncHidden();
            if (inputs[Math.min(pasted.length, 5)]) {
                inputs[Math.min(pasted.length, 5)].focus();
            }
        });
    });

    if (inputs[0]) inputs[0].focus();
});

function fillOtpCode(code) {
    const inputs = Array.from(document.querySelectorAll('.otp-digit'));
    const hidden = document.getElementById('otp-hidden-input');
    String(code).split('').forEach((ch, i) => {
        if (inputs[i]) inputs[i].value = ch;
    });
    hidden.value = String(code);
}
</script>
@endsection
