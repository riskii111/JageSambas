@extends('layouts.app')

@section('content')
<div class="min-h-[calc(100dvh-140px)] md:min-h-[calc(100dvh-88px)] flex items-center justify-center px-3 sm:px-4 py-6 lg:py-10 rounded-2xl md:rounded-3xl bg-gradient-to-br from-[#F8F9FB] via-[#FFFFFF] to-[#FFF5EE]/65">
    <div class="w-full max-w-md bg-white rounded-2xl md:rounded-3xl border border-[#E5E9F0] shadow-[0_20px_50px_-16px_rgba(22,42,69,0.12)] overflow-hidden">

        {{-- Top Institutional Banner --}}
        <div class="relative bg-gradient-to-r from-[#162A45] via-[#1D3557] to-[#23416B] text-white px-6 py-5 overflow-hidden">
            <div class="pointer-events-none absolute inset-0 opacity-[0.06]" style="background-image: linear-gradient(to right, #ffffff 1px, transparent 1px), linear-gradient(to bottom, #ffffff 1px, transparent 1px); background-size: 24px 24px;"></div>
            <div class="relative z-10 flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-white p-1.5 shadow-sm flex items-center justify-center shrink-0">
                    <img src="{{ asset('images/logo.png') }}" alt="Logo JageSambas" class="w-full h-full object-contain">
                </div>
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-widest text-[#FDBA74] block">Verifikasi Keamanan Email</span>
                    <h1 class="text-base font-extrabold tracking-tight text-white">Masukkan 6 Digit Kode OTP</h1>
                </div>
            </div>
        </div>

        <div class="p-6 lg:p-7 space-y-5">
            <div class="text-xs text-[#5A6B82] leading-relaxed">
                Kami telah mengirimkan 6 digit kode verifikasi (OTP) untuk aktivasi akun
                <strong class="text-[#162A45]">{{ $user->roleLabel() }}</strong>
                ke alamat email terdaftar:
                <span class="block mt-1.5 font-mono-num font-bold text-[#162A45] bg-[#FFF7F2] border border-[#FED7AA]/70 px-3 py-2 rounded-xl">
                    {{ $user->email }}
                </span>
            </div>

            @if(app()->isLocal() && session('dev_otp_preview'))
                <div class="bg-[#FFF3E8] border border-[#FDBA74]/70 rounded-xl p-3.5 text-xs text-[#162A45]">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-bold uppercase tracking-wider text-[10px] text-[#EA580C]">Pratinjau OTP Lokal ({{ strtoupper((string) config('mail.default')) }})</span>
                        <button type="button" onclick="fillOtpCode('{{ session('dev_otp_preview') }}')" class="text-[11px] font-bold text-[#EA580C] hover:text-[#162A45] hover:underline cursor-pointer">
                            Isi Otomatis
                        </button>
                    </div>
                    <p class="text-[11px] text-[#5A6B82] mt-1.5 leading-relaxed">
                        Mode pengembangan lokal aktif. Kode OTP saat ini:
                        <strong class="font-mono-num text-sm tracking-widest text-[#162A45] bg-white px-2 py-0.5 rounded border border-[#FDBA74] ml-1">{{ session('dev_otp_preview') }}</strong>
                    </p>
                </div>
            @endif

            <form action="{{ route('otp.verify') }}" method="POST" id="otp-form" class="space-y-4">
                @csrf
                <input type="hidden" name="otp_code" id="otp-hidden-input" value="{{ old('otp_code') }}">

                <div>
                    <label class="block text-xs font-semibold text-[#162A45] mb-2.5 text-center">Ketik 6 Angka Kode OTP</label>
                    <div class="grid grid-cols-6 gap-2 max-w-xs mx-auto" id="otp-boxes">
                        @for($i = 0; $i < 6; $i++)
                            <input
                                type="text"
                                inputmode="numeric"
                                maxlength="1"
                                @if($i === 0) autocomplete="one-time-code" @endif
                                enterkeyhint="{{ $i === 5 ? 'done' : 'next' }}"
                                data-idx="{{ $i }}"
                                class="otp-digit w-full h-12 text-center font-mono-num text-lg font-bold text-[#162A45] rounded-xl border border-[#DCE3EC] bg-[#F8F9FB] focus:bg-white focus:border-[#F26513] focus:ring-4 focus:ring-[#F26513]/12 focus:outline-none transition"
                            >
                        @endfor
                    </div>
                </div>

                <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-[#162A45] hover:bg-[#1E3A5F] text-white font-bold text-sm shadow-sm transition cursor-pointer">
                    Verifikasi &amp; Aktifkan Akun
                </button>
            </form>

            <div class="pt-4 border-t border-slate-100 flex items-center justify-between text-xs text-[#5A6B82]">
                <form action="{{ route('otp.resend') }}" method="POST">
                    @csrf
                    <button type="submit" class="font-semibold text-[#EA580C] hover:text-[#162A45] hover:underline transition cursor-pointer">
                        Kirim Ulang Kode OTP
                    </button>
                </form>
                <a href="{{ route('register', ['role' => $user->role]) }}" class="hover:text-[#162A45] font-medium underline transition">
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
