@extends('layouts.app')

@section('content')
<div class="min-h-[calc(100vh-120px)] flex items-center justify-center p-4 lg:p-8">
    <div class="w-full max-w-2xl bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden p-7 lg:p-9">
        <div class="flex items-center justify-between border-b border-slate-200 pb-5 mb-6">
            <div>
                <span class="text-[11px] uppercase tracking-wider font-bold text-[#1B5E37] bg-emerald-50 border border-emerald-200 px-2.5 py-1 rounded">Registrasi Warga Pelapor</span>
                <h1 class="text-xl lg:text-2xl font-bold text-slate-900 mt-2">Daftar Akun Warga JageSambas</h1>
                <p class="text-xs text-slate-500 mt-0.5">Pantau riwayat laporan banjir dan status verifikasi dari Operator Desa secara transparan.</p>
            </div>
            <a href="{{ route('login') }}" class="text-xs font-semibold text-[#1B5E37] hover:underline">Sudah punya akun? Masuk</a>
        </div>

        <form action="{{ route('register') }}" method="POST" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Lengkap <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" value="{{ old('name') }}" required placeholder="Contoh: Hendra Wijaya" class="w-full rounded-lg border-slate-300 text-sm px-3.5 py-2.5 border focus:border-[#1B5E37] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nomor HP / WhatsApp <span class="text-rose-500">*</span></label>
                    <input type="text" name="phone" value="{{ old('phone') }}" required placeholder="0812xxxxxxxx" class="w-full rounded-lg border-slate-300 text-sm px-3.5 py-2.5 border focus:border-[#1B5E37] focus:outline-none">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Alamat Email <span class="text-rose-500">*</span></label>
                    <input type="email" name="email" value="{{ old('email') }}" required placeholder="nama@email.com" class="w-full rounded-lg border-slate-300 text-sm px-3.5 py-2.5 border focus:border-[#1B5E37] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Desa Domisili di Kab. Sambas <span class="text-rose-500">*</span></label>
                    <select name="village_id" required class="w-full rounded-lg border-slate-300 text-sm px-3 py-2.5 border bg-white focus:border-[#1B5E37] focus:outline-none">
                        <option value="">— Pilih Desa Domisili —</option>
                        @foreach($districts as $d)
                            <optgroup label="Kecamatan {{ $d->name }}">
                                @foreach($d->villages as $v)
                                    <option value="{{ $v->id }}" {{ old('village_id') == $v->id ? 'selected' : '' }}>
                                        Desa {{ $v->name }}
                                    </option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Kata Sandi <span class="text-rose-500">*</span></label>
                    <input type="password" name="password" required placeholder="Minimal 8 karakter" class="w-full rounded-lg border-slate-300 text-sm px-3.5 py-2.5 border focus:border-[#1B5E37] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Konfirmasi Kata Sandi <span class="text-rose-500">*</span></label>
                    <input type="password" name="password_confirmation" required placeholder="Ulangi kata sandi" class="w-full rounded-lg border-slate-300 text-sm px-3.5 py-2.5 border focus:border-[#1B5E37] focus:outline-none">
                </div>
            </div>

            <div class="bg-slate-50 border border-slate-200 rounded-lg p-3 text-xs text-slate-600">
                Catatan: Akun Operator Desa dan Admin BPBD tidak didaftarkan melalui formulir publik ini, melainkan dibuat dan dikelola secara resmi oleh Admin Pusdalops BPBD Kabupaten Sambas.
            </div>

            <div class="pt-2 flex items-center justify-end gap-3">
                <a href="{{ route('public.map') }}" class="px-4 py-2.5 rounded-lg border border-slate-300 text-slate-700 text-xs font-semibold hover:bg-slate-50">Batal</a>
                <button type="submit" class="px-6 py-2.5 rounded-lg bg-[#1B5E37] hover:bg-[#14492A] text-white text-sm font-semibold shadow-sm transition">
                    Buat Akun & Masuk
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
