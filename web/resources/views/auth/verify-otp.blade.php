@extends('layouts.app')

@section('content')
<div class="min-h-[calc(100vh-120px)] flex items-center justify-center p-4 lg:p-8">
    <div class="w-full max-w-md bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        {{-- Top Banner --}}
        <div class="bg-[#14492A] text-white px-6 py-5">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-lg bg-white/15 border border-white/20 flex items-center justify-center">
                    <svg class="w-4 h-4 text-emerald-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                </div>
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-200 block">Verifikasi Keamanan Email</span>
                    <h1 class="text-base font-bold tracking-tight">Masukkan 6 Digit Kode OTP</h1>
                </div>
            </div>
        </div>

        <div class="p-6 lg:p-7 space-y-5">
            <div class="text-xs text-slate-600 leading-relaxed">
                Kami telah mengirimkan 6 digit kode verifikasi (OTP) ke alamat email:
                <span class="block mt-1 font-mono-num font-bold text-slate-900 bg-slate-50 border border-slate-200 px-3 py-1.5 rounded-lg">
                    {{ $user->email }}
                </span>
            </div>

            @if($user->officer_id)
                <div class="bg-emerald-50 border border-emerald-200 rounded-lg p-3 text-xs text-emerald-950">
                    <span class="font-bold uppercase tracking-wider text-[10px] text-[#14492A] block">ID Petugas Resmi Anda ({{ $user->roleLabel() }})</span>
                    <span class="font-mono-num text-sm font-bold text-slate-900 mt-1 block">{{ $user->officer_id }}</span>
                    <span class="text-[11px] text-emerald-800 mt-0.5 block">Catat ID Petugas ini untuk digunakan saat masuk melalui Tab Petugas Desa / BPBD.</span>
                </div>
            @endif

            @if($isDevMailer)
                <div class="bg-amber-50 border border-amber-200 rounded-lg p-3 text-xs text-amber-900">
                    <div class="flex items-center justify-between">
                        <span class="font-bold uppercase tracking-wider text-[10px] text-amber-700">Mode Simulasi / Lokal ({{ strtoupper($mailer) }})</span>
                        <button type="button" onclick="fillOtpCode('{{ $user->otp_code }}')" class="text-[11px] font-bold text-[#1B5E37] hover:underline">
                            Isi Otomatis
                        </button>
                    </div>
                    <p class="text-[11px] text-amber-800 mt-1">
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
                    <label class="block text-xs font-semibold text-slate-700 mb-2 text-center">Ketik 6 Angka Kode OTP</label>
                    <div class="grid grid-cols-6 gap-2 max-w-xs mx-auto" id="otp-boxes">
                        @for($i = 0; $i < 6; $i++)
                            <input
                                type="text"
                                inputmode="numeric"
                                maxlength="1"
                                data-idx="{{ $i }}"
                                class="otp-digit w-full h-12 text-center font-mono-num text-lg font-bold rounded-lg border border-slate-300 focus:border-[#1B5E37] focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                            >
                        @endfor
                    </div>
                </div>

                <button type="submit" class="w-full py-2.5 px-4 rounded-lg bg-[#1B5E37] hover:bg-[#14492A] text-white font-semibold text-sm shadow-sm transition">
                    Verifikasi & Aktifkan Akun
                </button>
            </form>

            <div class="pt-4 border-t border-slate-200 flex items-center justify-between text-xs text-slate-500">
                <form action="{{ route('otp.resend') }}" method="POST">
                    @csrf
                    <input type="hidden" name="email" value="{{ $user->email }}">
                    <button type="submit" class="font-semibold text-[#1B5E37] hover:underline">
                        Kirim Ulang Kode OTP
                    </button>
                </form>
                <a href="{{ route('register') }}" class="hover:text-slate-800 underline">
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
