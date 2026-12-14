@extends('layouts.app')

@section('title', 'Pengaturan Profil & Akun — JageSambas')

@section('content')
@php
    $isOperator = $user->isOperatorDesa();
    $isAdmin = $user->isAdminBpbd() || $user->role === 'admin';
    $villageTheme = $isAdmin ? 'bpbd' : ($user->isWarga() ? 'warga' : 'guest');

    $cardBorder = $isOperator
        ? 'border-[#E2E8F0]'
        : ($isAdmin ? 'border-[#C2CCDF]' : 'border-[#5A7A9A]/25');
    $softSurface = $isOperator
        ? 'bg-[#F8FAFC] border-[#E2E8F0]'
        : ($isAdmin ? 'bg-[#F7F9FC] border-[#C2CCDF]/80' : 'bg-[#EFF0F0]/70 border-[#5A7A9A]/20');
    $primaryText = $isOperator
        ? 'text-[#1A1D2E]'
        : ($isAdmin ? 'text-[#1F2C5D]' : 'text-[#151C4B]');
    $mutedText = $isOperator
        ? 'text-slate-500'
        : ($isAdmin ? 'text-[#64748B]' : 'text-[#5A7A9A]');
    $avatarBg = $isOperator
        ? 'bg-[#35ACBE]'
        : ($isAdmin ? 'bg-[#3A539F]' : 'bg-[#151C4B]');
    $iconBadge = $isOperator
        ? 'bg-[#7DE2DF]/20 text-[#258B9B] border-[#7DE2DF]/45'
        : ($isAdmin
            ? 'bg-[#EEF2F8] text-[#3A539F] border-[#C2CCDF]'
            : 'bg-[#69BFEF]/15 text-[#151C4B] border-[#69BFEF]/40');
    $rolePill = $isOperator
        ? 'bg-[#7DE2DF]/20 text-[#207D8C] border-[#7DE2DF]/50'
        : ($isAdmin
            ? 'bg-[#EEF2F8] text-[#1F2C5D] border-[#C2CCDF]'
            : 'bg-[#E6F3FB] text-[#151C4B] border-[#69BFEF]/50');
    $inputFocus = $isOperator
        ? 'focus:border-[#35ACBE] focus:ring-[#7DE2DF]/30'
        : ($isAdmin
            ? 'focus:border-[#3A539F] focus:ring-[#3A539F]/20'
            : 'focus:border-[#151C4B] focus:ring-[#69BFEF]/30');
    $primaryBtn = $isOperator
        ? 'bg-[#35ACBE] hover:bg-[#1A1D2E] text-white'
        : ($isAdmin
            ? 'bg-[#3A539F] hover:bg-[#1F2C5D] text-white'
            : 'bg-[#151C4B] hover:bg-[#24306E] text-white');
@endphp

<div class="w-full space-y-4 pb-20 md:pb-16">
    {{-- 1. KARTU PROFIL & PP (PUTIH BERSIH, FULL-WIDTH, SEJAJAR SIDEBAR) --}}
    <section class="bg-white border {{ $cardBorder }} rounded-3xl p-5 sm:p-6 shadow-sm">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex items-center gap-4 min-w-0">
                <div class="relative shrink-0">
                    <button type="button"
                            onclick="openProfileModal()"
                            title="Ganti Foto Profil"
                            aria-label="Ganti Foto Profil"
                            class="w-16 h-16 sm:w-[72px] sm:h-[72px] rounded-2xl {{ $avatarBg }} text-white flex items-center justify-center text-xl font-extrabold shadow-sm ring-2 ring-slate-100 overflow-hidden relative group cursor-pointer header-avatar-badge">
                        <img class="w-full h-full object-cover hidden header-avatar-img" src="" alt="Foto Profil">
                        <span class="header-avatar-initial">{{ strtoupper(substr($user->name, 0, 2)) }}</span>
                        <span class="absolute inset-0 bg-black/45 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center text-[10px] font-bold text-white">
                            Ubah Foto
                        </span>
                    </button>
                    <button type="button"
                            onclick="openProfileModal()"
                            title="Ubah Foto Profil"
                            aria-label="Ubah Foto Profil"
                            class="absolute -bottom-1 -right-1 w-6 h-6 rounded-lg bg-white border border-slate-200 shadow-sm flex items-center justify-center {{ $primaryText }} hover:bg-slate-50 transition cursor-pointer">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                            <circle cx="12" cy="13" r="3"/>
                        </svg>
                    </button>
                </div>

                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-lg sm:text-xl font-extrabold {{ $primaryText }} tracking-tight leading-tight">{{ $user->name }}</h1>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold border {{ $rolePill }}">
                            {{ $user->roleLabel() }}
                        </span>
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-extrabold">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                            Terverifikasi
                        </span>
                    </div>
                    <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1 text-xs {{ $mutedText }} mt-1">
                        <span>{{ $user->email }}</span>
                        @if($user->village)
                            <span class="text-slate-300">•</span>
                            <span class="font-semibold {{ $primaryText }}">
                                {{ $user->isWarga() ? 'Domisili:' : 'Wilayah:' }} Desa {{ $user->village->name }}{{ $user->village->district ? ', Kec. ' . $user->village->district->name : '' }}
                            </span>
                        @endif
                        @if($user->officer_id)
                            <span class="text-slate-300">•</span>
                            <span class="font-mono font-bold {{ $primaryText }}">ID: {{ $user->officer_id }}</span>
                        @endif
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <button type="button"
                        onclick="openProfileModal()"
                        class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 text-xs font-bold {{ $primaryText }} transition cursor-pointer">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                    <span>Ganti Foto</span>
                </button>
                <a href="{{ $user->isWarga() ? route('public.map') : route($user->homeRouteName()) }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-bold {{ $primaryText }} transition">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                    <span>{{ $user->isWarga() ? 'Kembali ke Peta' : 'Kembali ke Dashboard' }}</span>
                </a>
                @include('components.profile-badge')
            </div>
        </div>
    </section>

    {{-- 2. DUA KARTU FORM SEJAJAR DENGAN TINGGI SAMA PERSIS (ITEMS-STRETCH) --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 items-stretch">

        {{-- Card Kiri: Informasi Profil & Domisili --}}
        <section class="bg-white border {{ $cardBorder }} rounded-3xl p-5 sm:p-6 shadow-sm flex flex-col h-full">
            <div class="flex items-start gap-3 pb-4 mb-4 border-b border-slate-100">
                <div class="w-9 h-9 rounded-xl border {{ $iconBadge }} flex items-center justify-center shrink-0 mt-0.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                    </svg>
                </div>
                <div>
                    <h2 class="text-sm sm:text-base font-extrabold {{ $primaryText }}">Informasi Profil &amp; Domisili</h2>
                    <p class="text-xs {{ $mutedText }} mt-0.5">Perbarui nama lengkap, kontak WhatsApp, dan desa domisili Anda.</p>
                </div>
            </div>

            <form action="{{ route('profile.update') }}" method="POST" class="flex-1 flex flex-col">
                @csrf
                @method('PATCH')

                <div class="space-y-4 flex-1">
                    <div>
                        <label for="profile-name" class="block text-xs font-bold {{ $primaryText }} mb-1.5">
                            Nama Lengkap <span class="text-rose-500">*</span>
                        </label>
                        <input
                            id="profile-name"
                            type="text"
                            name="name"
                            value="{{ old('name', $user->name) }}"
                            required
                            class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm {{ $primaryText }} font-medium focus:ring-2 {{ $inputFocus }} focus:outline-none transition"
                        >
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="profile-email" class="block text-xs font-bold {{ $primaryText }}">Alamat Email</label>
                                <span class="text-[10px] font-semibold text-slate-400">Tetap</span>
                            </div>
                            <input
                                id="profile-email"
                                type="email"
                                value="{{ $user->email }}"
                                disabled
                                class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-500 cursor-not-allowed"
                            >
                        </div>

                        <div>
                            <label for="profile-phone" class="block text-xs font-bold {{ $primaryText }} mb-1.5">Nomor HP / WhatsApp</label>
                            <input
                                id="profile-phone"
                                type="text"
                                name="phone"
                                value="{{ old('phone', $user->phone) }}"
                                placeholder="0812xxxxxxxx"
                                class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm {{ $primaryText }} font-medium focus:ring-2 {{ $inputFocus }} focus:outline-none transition"
                            >
                        </div>
                    </div>

                    @if($user->isWarga())
                        <div>
                            <label for="profile-village-select_search" class="block text-xs font-bold {{ $primaryText }} mb-1.5">
                                Desa Domisili di Kab. Sambas <span class="text-rose-500">*</span>
                            </label>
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
                            <label class="block text-xs font-bold {{ $primaryText }} mb-1.5">Wilayah Desa Tugas</label>
                            <div class="rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-xs font-semibold text-slate-700">
                                Desa {{ $user->village->name }}{{ $user->village->district ? ', Kec. ' . $user->village->district->name : '' }}
                            </div>
                            <p class="text-[11px] text-slate-500 mt-1">Wilayah tugas petugas dikelola oleh Admin BPBD Kab. Sambas.</p>
                        </div>
                    @endif
                </div>

                <div class="pt-4 mt-5 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <p class="text-[11px] {{ $mutedText }}">
                        @if($user->isWarga())
                            Peta utama otomatis fokus ke desa domisili Anda.
                        @else
                            Data akun langsung diperbarui setelah disimpan.
                        @endif
                    </p>
                    <button type="submit" class="px-5 py-2.5 rounded-xl {{ $primaryBtn }} text-xs font-bold shadow-sm transition cursor-pointer shrink-0">
                        Simpan Perubahan Profil
                    </button>
                </div>
            </form>
        </section>

        {{-- Card Kanan: Keamanan & Kata Sandi --}}
        <section class="bg-white border {{ $cardBorder }} rounded-3xl p-5 sm:p-6 shadow-sm flex flex-col h-full">
            <div class="flex items-start gap-3 pb-4 mb-4 border-b border-slate-100">
                <div class="w-9 h-9 rounded-xl border {{ $iconBadge }} flex items-center justify-center shrink-0 mt-0.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                    </svg>
                </div>
                <div>
                    <h2 class="text-sm sm:text-base font-extrabold {{ $primaryText }}">Keamanan &amp; Kata Sandi</h2>
                    <p class="text-xs {{ $mutedText }} mt-0.5">Gunakan kata sandi kuat minimal 8 karakter untuk melindungi akun Anda.</p>
                </div>
            </div>

            <form action="{{ route('profile.password.update') }}" method="POST" class="flex-1 flex flex-col">
                @csrf
                @method('PATCH')

                <div class="space-y-4 flex-1">
                    <div>
                        <label for="current-password" class="block text-xs font-bold {{ $primaryText }} mb-1.5">
                            Kata Sandi Saat Ini <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <input
                                id="current-password"
                                type="password"
                                name="current_password"
                                required
                                placeholder="Masukkan kata sandi saat ini"
                                class="w-full rounded-xl border border-slate-300 bg-white pl-3.5 pr-10 py-2.5 text-sm {{ $primaryText }} focus:ring-2 {{ $inputFocus }} focus:outline-none transition"
                            >
                            <button type="button" onclick="toggleProfilePassword('current-password', this)" aria-label="Lihat Kata Sandi Saat Ini" class="absolute inset-y-0 right-0 px-3 flex items-center text-slate-400 hover:text-slate-700 transition cursor-pointer">
                                <svg class="w-4 h-4 eye-open" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                <svg class="w-4 h-4 eye-closed hidden" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                            </button>
                        </div>
                    </div>

                    <div>
                        <label for="new-password" class="block text-xs font-bold {{ $primaryText }} mb-1.5">
                            Kata Sandi Baru <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <input
                                id="new-password"
                                type="password"
                                name="password"
                                required
                                minlength="8"
                                placeholder="Minimal 8 karakter"
                                class="w-full rounded-xl border border-slate-300 bg-white pl-3.5 pr-10 py-2.5 text-sm {{ $primaryText }} focus:ring-2 {{ $inputFocus }} focus:outline-none transition"
                            >
                            <button type="button" onclick="toggleProfilePassword('new-password', this)" aria-label="Lihat Kata Sandi Baru" class="absolute inset-y-0 right-0 px-3 flex items-center text-slate-400 hover:text-slate-700 transition cursor-pointer">
                                <svg class="w-4 h-4 eye-open" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                <svg class="w-4 h-4 eye-closed hidden" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                            </button>
                        </div>
                    </div>

                    <div>
                        <label for="new-password-confirm" class="block text-xs font-bold {{ $primaryText }} mb-1.5">
                            Konfirmasi Kata Sandi Baru <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <input
                                id="new-password-confirm"
                                type="password"
                                name="password_confirmation"
                                required
                                minlength="8"
                                placeholder="Ulangi kata sandi baru"
                                class="w-full rounded-xl border border-slate-300 bg-white pl-3.5 pr-10 py-2.5 text-sm {{ $primaryText }} focus:ring-2 {{ $inputFocus }} focus:outline-none transition"
                            >
                            <button type="button" onclick="toggleProfilePassword('new-password-confirm', this)" aria-label="Lihat Konfirmasi Kata Sandi Baru" class="absolute inset-y-0 right-0 px-3 flex items-center text-slate-400 hover:text-slate-700 transition cursor-pointer">
                                <svg class="w-4 h-4 eye-open" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                <svg class="w-4 h-4 eye-closed hidden" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="pt-4 mt-5 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <p class="text-[11px] {{ $mutedText }}">Disarankan gabungan huruf &amp; angka minimal 8 karakter.</p>
                    <button type="submit" class="px-5 py-2.5 rounded-xl {{ $primaryBtn }} text-xs font-bold shadow-sm transition cursor-pointer shrink-0">
                        Perbarui Kata Sandi
                    </button>
                </div>
            </form>
        </section>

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
