@extends('layouts.app')

@section('content')
<div class="min-h-[calc(100vh-120px)] flex items-center justify-center p-4 lg:p-8">
    <div class="w-full max-w-5xl bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden grid grid-cols-1 lg:grid-cols-12">
        {{-- Left Hero Panel --}}
        <div class="lg:col-span-5 bg-[#14492A] text-white p-7 lg:p-9 flex flex-col justify-between">
            <div>
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-lg bg-white/15 border border-white/20 flex items-center justify-center">
                        <svg class="w-5 h-5 text-emerald-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 2L4 5v6.09c0 5.05 3.41 9.76 8 10.91 4.59-1.15 8-5.86 8-10.91V5l-8-3z"/><path d="M9 12l2 2 4-4"/></svg>
                    </div>
                    <div>
                        <p class="font-bold text-lg tracking-tight leading-none">JageSambas</p>
                        <p class="text-[11px] text-emerald-200/80 mt-1">Kabupaten Sambas · Kalimantan Barat</p>
                    </div>
                </div>

                <h1 class="text-xl lg:text-2xl font-bold tracking-tight mt-7 leading-snug">
                    Sistem Informasi Geospasial & Peringatan Dini Banjir
                </h1>
                <p class="text-xs text-emerald-100/80 mt-2.5 leading-relaxed">
                    Akses terpadu untuk pelaporan warga dengan pelacakan status verifikasi, antrean verifikasi operator desa, serta ruang kendali Pusdalops BPBD Kabupaten Sambas.
                </p>

                <div class="mt-6 space-y-2.5 text-xs">
                    <div class="bg-white/10 border border-white/10 rounded-lg p-3">
                        <p class="font-semibold text-emerald-200">1. Warga Pelapor</p>
                        <p class="text-[11px] text-emerald-100/75 mt-0.5">Kirim laporan genangan dengan foto & koordinat GPS, serta pantau status verifikasi desa secara langsung.</p>
                    </div>
                    <div class="bg-white/10 border border-white/10 rounded-lg p-3">
                        <p class="font-semibold text-emerald-200">2. Operator Desa (193 Desa)</p>
                        <p class="text-[11px] text-emerald-100/75 mt-0.5">Verifikasi laporan warga di wilayah desa masing-masing dan perbarui kapasitas posko pengungsian.</p>
                    </div>
                    <div class="bg-white/10 border border-white/10 rounded-lg p-3">
                        <p class="font-semibold text-emerald-200">3. Admin Pusdalops BPBD</p>
                        <p class="text-[11px] text-emerald-100/75 mt-0.5">Tetapkan status siaga resmi desa, kelola akun operator, dan ekspor rekapitulasi resmi.</p>
                    </div>
                </div>
            </div>

            {{-- Quick Demo Credentials Box --}}
            <div class="mt-6 pt-4 border-t border-white/15 text-[11px] text-emerald-100/80">
                <p class="font-semibold text-white mb-1.5 uppercase tracking-wider text-[10px]">Akun Pengujian Cepat (Klik untuk Isi Otomatis)</p>
                <div class="grid grid-cols-1 gap-1.5">
                    <button type="button" onclick="fillDemo('bpbd@jagesambas.test', 'password')" class="text-left px-2.5 py-1.5 rounded bg-white/10 hover:bg-white/20 transition flex items-center justify-between">
                        <span>Admin BPBD Kab. Sambas</span>
                        <span class="font-mono-num text-[10px] text-emerald-200">bpbd@jagesambas.test</span>
                    </button>
                    <button type="button" onclick="fillDemo('operator.tebas@jagesambas.test', 'password')" class="text-left px-2.5 py-1.5 rounded bg-white/10 hover:bg-white/20 transition flex items-center justify-between">
                        <span>Operator Desa Tebas Kuala</span>
                        <span class="font-mono-num text-[10px] text-emerald-200">operator.tebas@jagesambas.test</span>
                    </button>
                    <button type="button" onclick="fillDemo('warga@jagesambas.test', 'password')" class="text-left px-2.5 py-1.5 rounded bg-white/10 hover:bg-white/20 transition flex items-center justify-between">
                        <span>Warga Pelapor</span>
                        <span class="font-mono-num text-[10px] text-emerald-200">warga@jagesambas.test</span>
                    </button>
                </div>
            </div>
        </div>

        {{-- Right Form Panel --}}
        <div class="lg:col-span-7 p-7 lg:p-10 flex flex-col justify-center">
            <div class="max-w-md mx-auto w-full">
                <div class="flex items-center justify-between mb-6">
                    <div>
                        <span class="text-[11px] uppercase tracking-wider font-bold text-[#1B5E37] bg-emerald-50 border border-emerald-200 px-2.5 py-1 rounded">Otentikasi Sistem</span>
                        <h2 class="text-2xl font-bold text-slate-900 mt-2">Masuk ke Akun Anda</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Gunakan email atau nomor HP terdaftar untuk Warga, Operator Desa, atau Admin BPBD.</p>
                    </div>
                </div>

                <form action="{{ route('login') }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Alamat Email atau Nomor HP</label>
                        <input type="text" id="login-email" name="email" value="{{ old('email') }}" required autofocus placeholder="nama@sambas.go.id" class="w-full rounded-lg border-slate-300 text-sm px-3.5 py-2.5 border focus:border-[#1B5E37] focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Kata Sandi</label>
                        <div class="relative">
                            <input type="password" id="login-password" name="password" required placeholder="••••••••" class="w-full rounded-lg border-slate-300 text-sm pl-3.5 pr-10 py-2.5 border focus:border-[#1B5E37] focus:outline-none">
                            <button type="button" onclick="togglePassword('login-password', this)" aria-label="Lihat Kata Sandi" class="absolute inset-y-0 right-0 px-3 flex items-center text-slate-400 hover:text-slate-700 transition">
                                <svg class="w-4 h-4 eye-open" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                <svg class="w-4 h-4 eye-closed hidden" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                            </button>
                        </div>
                    </div>

                    <div class="flex items-center justify-between text-xs text-slate-600">
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="remember" class="rounded border-slate-300 text-[#1B5E37]">
                            <span>Ingat sesi perangkat ini</span>
                        </label>
                    </div>

                    <button type="submit" class="w-full py-2.5 px-4 rounded-lg bg-[#1B5E37] hover:bg-[#14492A] text-white font-semibold text-sm shadow-sm transition">
                        Masuk ke JageSambas
                    </button>
                </form>

                <div class="mt-6 pt-5 border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-600">
                    <div>
                        Belum punya akun warga?
                        <a href="{{ route('register') }}" class="font-bold text-[#1B5E37] hover:underline ml-1">Daftar Akun Warga</a>
                    </div>
                    <a href="{{ route('public.map') }}" class="text-slate-500 hover:text-slate-800 underline">
                        Kembali ke Peta Publik
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function fillDemo(email, password) {
        document.getElementById('login-email').value = email;
        document.getElementById('login-password').value = password;
    }

    function togglePassword(inputId, btn) {
        const input = document.getElementById(inputId);
        const isHidden = input.type === 'password';
        input.type = isHidden ? 'text' : 'password';
        btn.querySelector('.eye-open').classList.toggle('hidden', isHidden);
        btn.querySelector('.eye-closed').classList.toggle('hidden', !isHidden);
    }
</script>
@endsection
