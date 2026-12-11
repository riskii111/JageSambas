@extends('layouts.app')

@section('title', 'Profil & Keamanan Akun — JageSambas')

@section('content')
@php
    $villageTheme = $user->isAdminBpbd() ? 'bpbd' : ($user->isWarga() ? 'warga' : 'guest');
@endphp

<div class="max-w-5xl mx-auto w-full space-y-5">
    {{-- Header Profil --}}
    <div class="bg-white border border-[#AEC3B0]/40 rounded-2xl p-5 sm:p-6 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex items-center gap-4">
            <div class="w-14 h-14 rounded-2xl bg-[#0F2A1D] text-white flex items-center justify-center text-lg font-extrabold shadow-sm shrink-0">
                {{ strtoupper(substr($user->name, 0, 2)) }}
            </div>
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-lg sm:text-xl font-extrabold text-[#0F2A1D] tracking-tight">{{ $user->name }}</h1>
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#E3EED4] text-[#0F2A1D] border border-[#AEC3B0]/50">
                        {{ $user->roleLabel() }}
                    </span>
                </div>
                <p class="text-xs text-slate-500 mt-0.5">{{ $user->email }}</p>
                @if($user->officer_id)
                    <p class="text-[11px] font-mono font-bold text-[#375534] mt-1">ID Petugas: {{ $user->officer_id }}</p>
                @endif
            </div>
        </div>

        <a href="{{ route($user->homeRouteName()) }}" class="inline-flex items-center justify-center px-4 py-2 rounded-xl border border-slate-300 text-xs font-bold text-[#0F2A1D] hover:bg-[#F8FAF9] transition shrink-0">
            &larr; Kembali ke Beranda
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        {{-- Card 1: Informasi Akun & Domisili --}}
        <div class="bg-white border border-[#AEC3B0]/40 rounded-2xl p-5 sm:p-6 shadow-sm">
            <div class="pb-3 mb-4 border-b border-[#AEC3B0]/30">
                <h2 class="text-base font-extrabold text-[#0F2A1D]">Informasi Profil</h2>
                <p class="text-xs text-slate-500 mt-0.5">Perbarui nama lengkap, nomor HP/WhatsApp, dan domisili Anda.</p>
            </div>

            <form action="{{ route('profile.update') }}" method="POST" class="space-y-4">
                @csrf
                @method('PATCH')

                <div>
                    <label for="profile-name" class="block text-xs font-bold text-[#0F2A1D] mb-1.5">Nama Lengkap <span class="text-rose-500">*</span></label>
                    <input
                        id="profile-name"
                        type="text"
                        name="name"
                        value="{{ old('name', $user->name) }}"
                        required
                        class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-[#0F2A1D] focus:border-[#375534] focus:ring-2 focus:ring-[#6B9071]/25 focus:outline-none transition"
                    >
                </div>

                <div>
                    <label for="profile-email" class="block text-xs font-bold text-[#0F2A1D] mb-1.5">Alamat Email</label>
                    <input
                        id="profile-email"
                        type="email"
                        value="{{ $user->email }}"
                        disabled
                        class="w-full rounded-xl border border-slate-200 bg-slate-100 px-3.5 py-2.5 text-sm text-slate-500 cursor-not-allowed"
                    >
                </div>

                <div>
                    <label for="profile-phone" class="block text-xs font-bold text-[#0F2A1D] mb-1.5">Nomor HP / WhatsApp</label>
                    <input
                        id="profile-phone"
                        type="text"
                        name="phone"
                        value="{{ old('phone', $user->phone) }}"
                        placeholder="0812xxxxxxxx"
                        class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-[#0F2A1D] focus:border-[#375534] focus:ring-2 focus:ring-[#6B9071]/25 focus:outline-none transition"
                    >
                </div>

                @if($user->isWarga())
                    <div>
                        <label for="profile-village-select_search" class="block text-xs font-bold text-[#0F2A1D] mb-1.5">Desa Domisili di Kab. Sambas <span class="text-rose-500">*</span></label>
                        @include('components.village-search', [
                            'id' => 'profile-village-select',
                            'name' => 'village_id',
                            'districts' => $districts,
                            'selected' => old('village_id', $user->village_id),
                            'required' => true,
                            'showCode' => true,
                            'theme' => $villageTheme,
                            'placeholder' => 'Cari desa di Kab. Sambas...',
                        ])
                    </div>
                @elseif($user->village)
                    <div>
                        <label class="block text-xs font-bold text-[#0F2A1D] mb-1.5">Wilayah Desa Tugas</label>
                        <div class="rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-xs font-semibold text-slate-700">
                            Desa {{ $user->village->name }}{{ $user->village->district ? ', Kec. ' . $user->village->district->name : '' }}
                        </div>
                        <p class="text-[11px] text-slate-500 mt-1">Wilayah tugas petugas dikelola oleh Admin BPBD Kab. Sambas.</p>
                    </div>
                @endif

                <div class="pt-2 flex justify-end">
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#0F2A1D] hover:bg-[#375534] text-white text-xs font-bold shadow-sm transition cursor-pointer">
                        Simpan Perubahan Profil
                    </button>
                </div>
            </form>
        </div>

        {{-- Card 2: Ubah Kata Sandi --}}
        <div class="bg-white border border-[#AEC3B0]/40 rounded-2xl p-5 sm:p-6 shadow-sm">
            <div class="pb-3 mb-4 border-b border-[#AEC3B0]/30">
                <h2 class="text-base font-extrabold text-[#0F2A1D]">Keamanan &amp; Kata Sandi</h2>
                <p class="text-xs text-slate-500 mt-0.5">Gunakan kata sandi kuat minimal 8 karakter untuk melindungi akun Anda.</p>
            </div>

            <form action="{{ route('profile.password.update') }}" method="POST" class="space-y-4">
                @csrf
                @method('PATCH')

                <div>
                    <label for="current-password" class="block text-xs font-bold text-[#0F2A1D] mb-1.5">Kata Sandi Saat Ini <span class="text-rose-500">*</span></label>
                    <div class="relative">
                        <input
                            id="current-password"
                            type="password"
                            name="current_password"
                            required
                            placeholder="Masukkan kata sandi saat ini"
                            class="w-full rounded-xl border border-slate-300 bg-white pl-3.5 pr-10 py-2.5 text-sm text-[#0F2A1D] focus:border-[#375534] focus:ring-2 focus:ring-[#6B9071]/25 focus:outline-none transition"
                        >
                        <button type="button" onclick="toggleProfilePassword('current-password', this)" aria-label="Lihat Kata Sandi Saat Ini" class="absolute inset-y-0 right-0 px-3 flex items-center text-slate-400 hover:text-[#0F2A1D] transition cursor-pointer">
                            <svg class="w-4 h-4 eye-open" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg class="w-4 h-4 eye-closed hidden" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                        </button>
                    </div>
                </div>

                <div>
                    <label for="new-password" class="block text-xs font-bold text-[#0F2A1D] mb-1.5">Kata Sandi Baru <span class="text-rose-500">*</span></label>
                    <div class="relative">
                        <input
                            id="new-password"
                            type="password"
                            name="password"
                            required
                            minlength="8"
                            placeholder="Minimal 8 karakter"
                            class="w-full rounded-xl border border-slate-300 bg-white pl-3.5 pr-10 py-2.5 text-sm text-[#0F2A1D] focus:border-[#375534] focus:ring-2 focus:ring-[#6B9071]/25 focus:outline-none transition"
                        >
                        <button type="button" onclick="toggleProfilePassword('new-password', this)" aria-label="Lihat Kata Sandi Baru" class="absolute inset-y-0 right-0 px-3 flex items-center text-slate-400 hover:text-[#0F2A1D] transition cursor-pointer">
                            <svg class="w-4 h-4 eye-open" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg class="w-4 h-4 eye-closed hidden" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                        </button>
                    </div>
                </div>

                <div>
                    <label for="new-password-confirm" class="block text-xs font-bold text-[#0F2A1D] mb-1.5">Konfirmasi Kata Sandi Baru <span class="text-rose-500">*</span></label>
                    <div class="relative">
                        <input
                            id="new-password-confirm"
                            type="password"
                            name="password_confirmation"
                            required
                            minlength="8"
                            placeholder="Ulangi kata sandi baru"
                            class="w-full rounded-xl border border-slate-300 bg-white pl-3.5 pr-10 py-2.5 text-sm text-[#0F2A1D] focus:border-[#375534] focus:ring-2 focus:ring-[#6B9071]/25 focus:outline-none transition"
                        >
                        <button type="button" onclick="toggleProfilePassword('new-password-confirm', this)" aria-label="Lihat Konfirmasi Kata Sandi Baru" class="absolute inset-y-0 right-0 px-3 flex items-center text-slate-400 hover:text-[#0F2A1D] transition cursor-pointer">
                            <svg class="w-4 h-4 eye-open" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg class="w-4 h-4 eye-closed hidden" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                        </button>
                    </div>
                </div>

                <div class="pt-2 flex justify-end">
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#0F2A1D] hover:bg-[#375534] text-white text-xs font-bold shadow-sm transition cursor-pointer">
                        Perbarui Kata Sandi
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function toggleProfilePassword(inputId, btn) {
        const input = document.getElementById(inputId);
        const isHidden = input.type === 'password';
        input.type = isHidden ? 'text' : 'password';
        btn.querySelector('.eye-open').classList.toggle('hidden', isHidden);
        btn.querySelector('.eye-closed').classList.toggle('hidden', !isHidden);
    }
</script>
@endsection
