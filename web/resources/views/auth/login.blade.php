@extends('layouts.app')

@section('title', 'Masuk Akun — JageSambas')

@section('content')
<div class="max-w-md mx-auto px-4 py-12">
    <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm space-y-5">
        <div class="text-center">
            <img src="{{ asset('images/logo.png') }}" alt="Logo JageSambas" class="w-20 h-20 mx-auto mb-2 object-contain">
            <h1 class="text-2xl font-extrabold text-slate-900">Masuk Akun JageSambas</h1>
            <p class="text-sm text-slate-500 mt-1">Satu pintu masuk untuk Warga, Operator Desa &amp; Admin BPBD</p>
        </div>

        @if(request('restricted') || session('restricted') || (session('url.intended') && (str_contains(session('url.intended'), 'lapor'))))
            <div class="p-3.5 rounded-2xl border-2 border-[#88E2DD] bg-[#DEF0F2]/60 text-xs text-[#0B263D] font-semibold flex items-start gap-3 shadow-xs">
                <span class="text-xl leading-none">🛡️</span>
                <div class="space-y-0.5">
                    <p class="font-bold text-sm text-[#0B263D]">Fitur Khusus Warga</p>
                    <p class="text-[11px] text-[#1E6A88] leading-relaxed">
                        Fitur pelaporan banjir hanya tersedia untuk akun Warga terverifikasi. Silakan Masuk terlebih dahulu.
                    </p>
                </div>
            </div>
        @endif

        <form method="POST" action="{{ route('login') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Email atau Nomor HP</label>
                <input type="text" name="email" value="{{ old('email') }}" required
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm bg-slate-50">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Kata Sandi</label>
                <input type="password" name="password" required
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm bg-slate-50">
            </div>
            <label class="flex items-center gap-2 text-xs text-slate-600">
                <input type="checkbox" name="remember" class="rounded"> Ingat saya
            </label>
            <button type="submit" class="w-full py-2.5 rounded-xl bg-[#1B6B3A] text-white font-bold text-sm hover:bg-[#14532D]">
                Masuk
            </button>
        </form>

        <div class="p-3 rounded-xl bg-[#F2F8F4] border border-[#C6DACB] text-xs text-[#1B6B3A] space-y-1">
            <p class="font-bold">Akun Demo Lokal (password: <code>password</code>):</p>
            <p>Warga: <code>warga@jagesambas.test</code></p>
            <p>Operator Desa: <code>operator.tebas@jagesambas.test</code></p>
            <p>Admin BPBD: <code>bpbd@jagesambas.test</code></p>
        </div>

        <p class="text-center text-xs text-slate-600">
            Warga baru? <a href="{{ route('register') }}" class="font-bold text-[#1B6B3A]">Daftar di sini</a>
        </p>
    </div>
</div>
@endsection
