@extends('layouts.app')

@section('title', 'Daftar Warga — JageSambas')

@section('content')
<div class="max-w-md mx-auto px-4 py-10">
    <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm space-y-5">
        <div class="text-center">
            <img src="{{ asset('images/logo.png') }}" alt="Logo JageSambas" class="w-24 h-24 mx-auto mb-3 object-contain drop-shadow-md transition-transform duration-300 hover:scale-105">
            <h1 class="text-xl font-extrabold text-slate-900">Daftar Warga Sambas</h1>
            <p class="text-xs text-slate-500 mt-1">Untuk mengirim laporan banjir &amp; memantau desa tempat tinggal</p>
        </div>

        <form method="POST" action="{{ route('register') }}" class="space-y-3.5">
            @csrf
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Nama Lengkap</label>
                <input type="text" name="name" value="{{ old('name') }}" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Email</label>
                <input type="email" name="email" value="{{ old('email') }}" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Nomor HP (WhatsApp)</label>
                <input type="text" name="phone" value="{{ old('phone') }}" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Desa Tempat Tinggal</label>
                <select name="village_id" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm bg-slate-50">
                    @foreach($districts as $district)
                        <optgroup label="Kec. {{ $district->name }}">
                            @foreach($district->villages as $village)
                                <option value="{{ $village->id }}" @selected(old('village_id') == $village->id)>{{ $village->name }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Kata Sandi (min. 8 karakter)</label>
                <input type="password" name="password" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Konfirmasi Kata Sandi</label>
                <input type="password" name="password_confirmation" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
            </div>
            <button type="submit" class="w-full py-2.5 rounded-xl bg-[#1B6B3A] text-white font-bold text-sm hover:bg-[#14532D]">
                Daftar Sekarang
            </button>
        </form>
    </div>
</div>
@endsection
