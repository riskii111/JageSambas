@extends('layouts.app')

@section('title', 'Masuk Akun — JageSambas')

@section('content')
<!-- Latar titik-titik lembut sesuai Mockup #7 (07_login_dan_daftar_warga.png) -->
<div class="flex-1 flex items-center justify-center px-4 py-10 bg-[radial-gradient(#cbd5e1_1px,transparent_1px)] [background-size:20px_20px]">
    <div class="w-full max-w-md bg-white border border-slate-200/90 rounded-3xl p-8 shadow-xl space-y-5">
        <div class="text-center space-y-2">
            <div class="inline-flex items-center justify-center gap-2.5">
                <div class="w-11 h-11 rounded-2xl bg-[#1B6B3A] p-1.5 flex items-center justify-center shadow-sm">
                    <img src="{{ asset('images/logo-jagesambas.png') }}" alt="Logo JageSambas" class="w-full h-full object-contain bg-white rounded-xl p-0.5">
                </div>
                <span class="text-2xl font-extrabold text-slate-900 tracking-tight">JageSambas</span>
            </div>
            <h1 class="text-xl font-extrabold text-slate-900 pt-1">Masuk Akun JageSambas</h1>
            <p class="text-xs font-medium text-slate-500">Portal Mitigasi &amp; Pelaporan Banjir Kab. Sambas</p>
        </div>

        <form method="POST" action="{{ route('login') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-extrabold text-slate-700 mb-1.5">Email atau Nomor HP</label>
                <input id="login-email" type="text" name="email" value="{{ old('email') }}" required
                       placeholder="warga@jagesambas.test"
                       class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm bg-slate-50/80 focus:bg-white focus:outline-none focus:border-[#1B6B3A]">
            </div>
            <div>
                <label class="block text-xs font-extrabold text-slate-700 mb-1.5">Kata Sandi</label>
                <input id="login-password" type="password" name="password" required
                       placeholder="••••••••••••"
                       class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm bg-slate-50/80 focus:bg-white focus:outline-none focus:border-[#1B6B3A]">
            </div>

            <div class="flex items-center justify-between text-xs">
                <label class="flex items-center gap-2 text-slate-500 font-medium cursor-pointer">
                    <input type="checkbox" name="remember" class="rounded accent-[#1B6B3A]"> Ingat saya di perangkat ini
                </label>
                <a href="{{ route('register') }}" class="font-bold text-[#1B6B3A] hover:underline">Daftar Warga Baru</a>
            </div>

            <button type="submit" class="w-full py-3 rounded-xl bg-[#1B6B3A] text-white font-extrabold text-sm shadow-sm hover:bg-[#14532D] transition">
                Masuk
            </button>
        </form>

        <!-- Badge 3 Peran Sesuai Mockup #7 + Tombol Isi Cepat Akun Demo -->
        <div class="p-3 rounded-2xl bg-[#F2F8F4] border border-[#C6DACB] text-center space-y-2">
            <p class="text-xs font-extrabold text-[#1B6B3A]">Mendukung 3 Peran: Warga · Operator Desa · Admin BPBD</p>
            <div class="flex flex-wrap justify-center gap-1.5 pt-0.5">
                <button type="button" onclick="fillDemo('warga@jagesambas.test')"
                        class="px-2.5 py-1 rounded-lg bg-white border border-[#C6DACB] text-[11px] font-bold text-[#1B6B3A] hover:bg-emerald-50">
                    Demo Warga
                </button>
                <button type="button" onclick="fillDemo('operator.tebas@jagesambas.test')"
                        class="px-2.5 py-1 rounded-lg bg-white border border-[#C6DACB] text-[11px] font-bold text-[#1B6B3A] hover:bg-emerald-50">
                    Demo Operator Desa
                </button>
                <button type="button" onclick="fillDemo('bpbd@jagesambas.test')"
                        class="px-2.5 py-1 rounded-lg bg-white border border-[#C6DACB] text-[11px] font-bold text-[#1B6B3A] hover:bg-emerald-50">
                    Demo Admin BPBD
                </button>
            </div>
        </div>

        <div class="text-center pt-1">
            <a href="{{ route('public.map') }}" class="text-xs font-bold text-sky-700 hover:underline">
                ← Kembali ke Peta Publik (Tanpa Login)
            </a>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function fillDemo(email) {
    document.getElementById('login-email').value = email;
    document.getElementById('login-password').value = 'password';
}
</script>
@endpush
