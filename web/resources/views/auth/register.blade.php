@extends('layouts.app')

@section('title', 'Daftar Warga Sambas — JageSambas')

@section('content')
<!-- Halaman Daftar Warga sesuai Mockup #7 (07_login_dan_daftar_warga.png) -->
<div class="flex-1 flex items-center justify-center px-4 py-8 bg-[radial-gradient(#cbd5e1_1px,transparent_1px)] [background-size:20px_20px]">
    <div class="w-full max-w-md bg-white border border-slate-200/90 rounded-3xl p-7 shadow-xl space-y-4">
        <div class="flex items-center gap-3 pb-2 border-b border-slate-100">
            <a href="{{ route('login') }}" class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 flex items-center justify-center text-slate-700 font-bold text-sm">
                ←
            </a>
            <h1 class="text-lg font-extrabold text-slate-900">Daftar Warga Sambas</h1>
        </div>

        <div class="px-3.5 py-2.5 rounded-2xl bg-[#E4F0E7] text-[#1B6B3A] text-xs font-extrabold text-center">
            Gratis untuk kirim laporan &amp; pantau desa Anda
        </div>

        <form method="POST" action="{{ route('register') }}" class="space-y-3.5">
            @csrf
            <div>
                <label class="block text-xs font-extrabold text-slate-700 mb-1">Nama Lengkap</label>
                <input type="text" name="name" value="{{ old('name') }}" required placeholder="Contoh: Ahmad Fauzan"
                       class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm bg-slate-50/70 focus:bg-white focus:outline-none focus:border-[#1B6B3A]">
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-extrabold text-slate-700 mb-1">Nomor HP (WhatsApp)</label>
                    <input type="text" name="phone" value="{{ old('phone') }}" required placeholder="0852-xxxx-xxxx"
                           class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm bg-slate-50/70 focus:bg-white focus:outline-none focus:border-[#1B6B3A]">
                </div>
                <div>
                    <label class="block text-xs font-extrabold text-slate-700 mb-1">Email</label>
                    <input type="email" name="email" value="{{ old('email') }}" required placeholder="nama@email.com"
                           class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm bg-slate-50/70 focus:bg-white focus:outline-none focus:border-[#1B6B3A]">
                </div>
            </div>
            <div>
                <label class="block text-xs font-extrabold text-slate-700 mb-1">Desa Tempat Tinggal (19 Kecamatan · 193 Desa)</label>
                <select name="village_id" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm bg-slate-50/70 font-semibold text-slate-800 focus:bg-white focus:outline-none focus:border-[#1B6B3A]">
                    @foreach($districts as $district)
                        <optgroup label="Kec. {{ $district->name }}">
                            @foreach($district->villages as $village)
                                <option value="{{ $village->id }}" @selected(old('village_id') == $village->id)>Desa {{ $village->name }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
                <p class="text-[11px] font-semibold text-sky-700 mt-1">Untuk info kewaspadaan wilayah pilihan Anda</p>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-extrabold text-slate-700 mb-1">Kata Sandi</label>
                    <input type="password" name="password" required placeholder="Minimal 8 karakter"
                           class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm bg-slate-50/70 focus:bg-white focus:outline-none focus:border-[#1B6B3A]">
                </div>
                <div>
                    <label class="block text-xs font-extrabold text-slate-700 mb-1">Konfirmasi Sandi</label>
                    <input type="password" name="password_confirmation" required placeholder="Ulangi kata sandi"
                           class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm bg-slate-50/70 focus:bg-white focus:outline-none focus:border-[#1B6B3A]">
                </div>
            </div>
            <button type="submit" class="w-full py-3 rounded-xl bg-[#1B6B3A] text-white font-extrabold text-sm shadow-sm hover:bg-[#14532D] transition">
                Daftar Sekarang
            </button>
        </form>

        <p class="text-center text-xs font-bold text-[#1B6B3A] pt-1">
            <a href="{{ route('login') }}" class="hover:underline">Sudah punya akun? Masuk di sini</a>
        </p>
    </div>
</div>
@endsection
