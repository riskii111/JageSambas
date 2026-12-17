@extends('layouts.app')

@section('title', 'Pengaturan Profil & Akun — JageSambas')

@section('content')
@php
    $isOperator = $user->isOperatorDesa();
    $isAdmin = $user->isAdminBpbd() || $user->role === 'admin';
    $villageTheme = $isAdmin ? 'bpbd' : ($user->isWarga() ? 'warga' : 'guest');
    $profileUnreadNotifCount = auth()->user()->unreadNotifications()->count();

    $initials = collect(preg_split('/\s+/', trim((string) $user->name)) ?: [$user->name])
        ->filter()
        ->take(2)
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
    if ($initials === '') {
        $initials = strtoupper(substr((string) $user->name, 0, 2));
    }

    $summaryMeta = $user->officer_id
        ? 'ID Petugas: ' . $user->officer_id
        : ($isAdmin ? 'Lingkup: Kabupaten Sambas (19 Kecamatan)' : 'Akun Warga Kabupaten Sambas');
@endphp

<div class="w-full space-y-4">

    {{-- 1. HEADER HALAMAN RINGKAS --}}
    <header class="bg-white border border-[#E5E9F0] rounded-2xl md:rounded-3xl p-3 md:py-2.5 md:px-4 shadow-sm flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
            <div class="w-9 h-9 rounded-lg bg-[#FFF3E8] text-[#EA580C] border border-[#FDBA74]/60 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                </svg>
            </div>
            <div class="min-w-0">
                <h1 class="text-sm sm:text-base font-extrabold text-[#162A45] tracking-tight leading-tight truncate">
                    Pengaturan Profil &amp; Akun
                </h1>
                <p class="text-xs text-[#64748B] mt-0.5 truncate">
                    Kelola foto profil, informasi pribadi, dan keamanan kata sandi akun Anda.
                </p>
            </div>
        </div>

        <div class="flex items-center gap-2 shrink-0">
            <a href="{{ $user->isWarga() ? route('public.map') : route($user->homeRouteName()) }}"
               class="h-9 px-3 rounded-lg border border-[#CBD5E1] bg-white hover:bg-[#F5F7FA] text-[#162A45] text-xs font-semibold inline-flex items-center gap-1.5 transition-colors focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#162A45]">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                <span>{{ $user->isWarga() ? 'Kembali ke Peta' : 'Kembali ke Dashboard' }}</span>
            </a>

            <a href="{{ route('notifications.index') }}"
               data-notif-link
               class="hidden md:inline-flex relative w-9 h-9 rounded-lg border border-[#CBD5E1] bg-white hover:bg-[#FFF3E8] hover:border-[#FDBA74] text-[#162A45] items-center justify-center transition-colors focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#162A45]"
               title="Notifikasi{{ $profileUnreadNotifCount > 0 ? " ({$profileUnreadNotifCount})" : '' }}"
               aria-label="Notifikasi">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                </svg>
                <span data-notif-badge class="{{ $profileUnreadNotifCount > 0 ? '' : 'hidden ' }}absolute -top-1 -right-1 min-w-[16px] h-4 px-1 rounded-full bg-[#DC2626] text-white text-[9px] font-bold flex items-center justify-center leading-none">
                    {{ $profileUnreadNotifCount > 99 ? '99+' : $profileUnreadNotifCount }}
                </span>
            </a>

            <form method="POST" action="{{ route('logout') }}" class="inline">
                @csrf
                <button type="submit"
                        class="h-9 px-3 rounded-lg border border-[#E2E8F0] bg-white hover:bg-red-50 hover:border-red-200 text-[#DC2626] text-xs font-semibold inline-flex items-center gap-1.5 transition-colors cursor-pointer focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#DC2626]">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                    </svg>
                    <span>Keluar</span>
                </button>
            </form>
        </div>
    </header>

    {{-- Inline Status Feedback Non-Blocking (setelah simpan/hapus foto profil) --}}
    <div id="pp-page-feedback"
         role="status"
         aria-live="polite"
         class="hidden rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs sm:text-sm font-semibold text-[#047857] flex items-center justify-between gap-3">
        <div class="flex items-center gap-2 min-w-0">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
            </svg>
            <span id="pp-page-feedback-text">Foto profil berhasil diperbarui.</span>
        </div>
        <button type="button"
                onclick="document.getElementById('pp-page-feedback')?.classList.add('hidden')"
                aria-label="Tutup pemberitahuan"
                class="text-[#047857] hover:text-[#065F46] font-bold px-1 cursor-pointer rounded focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#047857]">
            &times;
        </button>
    </div>

    {{-- 2. RINGKASAN PROFIL HORIZONTAL DEEP NAVY (KOMPAK, BERKARAKTER, 1 AVATAR FOKAL) --}}
    <section aria-label="Ringkasan Profil" class="bg-[#162A45] border border-[#162A45] rounded-2xl md:rounded-3xl px-5 py-4 sm:px-6 sm:py-5 text-white shadow-sm">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-4 min-w-0">
                @php
                    $profileServerAvatarUrl = \App\Http\Controllers\ProfileController::avatarUrlFor((int) $user->id);
                @endphp
                <button type="button"
                        onclick="openProfileModal()"
                        title="Ganti Foto Profil"
                        aria-label="Ganti Foto Profil"
                        class="w-16 h-16 rounded-full bg-[#F26513] text-white ring-2 ring-[#FDBA74]/85 flex items-center justify-center text-lg font-extrabold overflow-hidden relative group shrink-0 cursor-pointer header-avatar-badge focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                    <img class="w-full h-full object-cover object-center bg-[#F5F7FA] {{ $profileServerAvatarUrl ? '' : 'hidden' }} header-avatar-img"
                         @if($profileServerAvatarUrl) src="{{ $profileServerAvatarUrl }}" @endif
                         alt="Foto profil {{ $user->name }}"
                         onerror="if(this.getAttribute('src')){this.classList.add('hidden'); this.nextElementSibling?.classList.remove('hidden');}">
                    <span class="header-avatar-initial leading-none select-none {{ $profileServerAvatarUrl ? 'hidden' : '' }}">{{ $initials }}</span>
                    <span class="absolute inset-0 bg-[#0F1E33]/70 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center text-[11px] font-semibold text-white">
                        Ubah
                    </span>
                </button>

                <div class="min-w-0 space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-base sm:text-lg font-bold text-white leading-snug truncate">
                            {{ $user->name }}
                        </h2>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-[#F26513]/20 border border-[#FDBA74]/50 text-[#FDBA74] text-xs font-semibold">
                            {{ $user->roleLabel() }}
                        </span>
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-emerald-500/20 border border-emerald-400/40 text-emerald-200 text-xs font-semibold">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                            </svg>
                            <span>Terverifikasi</span>
                        </span>
                    </div>
                    <p class="text-xs sm:text-sm text-slate-300 font-medium {{ $user->officer_id ? 'font-mono text-xs' : '' }}">
                        {{ $summaryMeta }}
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <button type="button"
                        id="btn-open-pp-modal"
                        onclick="openProfileModal()"
                        class="h-9 px-4 rounded-lg bg-white hover:bg-[#FFF3E8] text-[#162A45] text-xs font-bold inline-flex items-center justify-center gap-2 transition-colors cursor-pointer focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                    <svg class="w-4 h-4 text-[#F26513] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                        <circle cx="12" cy="13" r="3"/>
                    </svg>
                    <span>Ganti Foto</span>
                </button>
            </div>
        </div>
    </section>

    {{-- 3. DUA PANEL SEJAJAR: INFORMASI PRIBADI (KIRI) & KEAMANAN / GANTI KATA SANDI (KANAN) --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-stretch">

        {{-- KOLOM KIRI (7 KOL): INFORMASI PRIBADI & WILAYAH --}}
        <section aria-labelledby="heading-info-pribadi" class="lg:col-span-7 bg-white border border-[#E5E9F0] rounded-2xl md:rounded-3xl shadow-2xs flex flex-col overflow-hidden">
            <div class="px-5 py-4 border-b border-[#E2E8F0] flex items-center gap-3">
                <div class="w-8 h-8 rounded-lg bg-[#FFF3E8] text-[#EA580C] border border-[#FDBA74]/60 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                    </svg>
                </div>
                <div class="min-w-0">
                    <h3 id="heading-info-pribadi" class="text-sm sm:text-base font-bold text-[#162A45] leading-snug">Informasi Pribadi</h3>
                    <p class="text-xs text-[#64748B]">
                        @if($user->isWarga())
                            Perbarui nama lengkap, kontak WhatsApp, dan desa domisili Anda.
                        @else
                            Perbarui nama lengkap dan kontak WhatsApp resmi akun petugas Anda.
                        @endif
                    </p>
                </div>
            </div>

            <form action="{{ route('profile.update') }}"
                  method="POST"
                  onsubmit="setProfileFormSubmitting(this, 'Menyimpan...')"
                  class="flex-1 flex flex-col">
                @csrf
                @method('PATCH')

                <div class="p-5 flex-1 grid grid-cols-1 sm:grid-cols-2 gap-4 content-start">
                    {{-- Nama Lengkap (Editable) --}}
                    <div class="sm:col-span-2">
                        <label for="profile-name" class="block text-xs font-semibold text-[#162A45] mb-1.5">
                            Nama Lengkap <span class="text-[#DC2626]" aria-hidden="true">*</span>
                        </label>
                        <input
                            id="profile-name"
                            type="text"
                            name="name"
                            value="{{ old('name', $user->name) }}"
                            maxlength="120"
                            required
                            autocomplete="name"
                            aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}"
                            class="w-full h-10 rounded-lg border {{ $errors->has('name') ? 'border-[#DC2626]' : 'border-[#CBD5E1]' }} bg-white px-3 text-sm text-[#162A45] font-medium placeholder:text-[#64748B] focus:border-[#F26513] focus:ring-2 focus:ring-[#F26513]/15 focus:outline-none transition-colors"
                        >
                        @error('name')
                            <p class="mt-1.5 text-xs font-medium text-[#DC2626]" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Alamat Email (Read-only) --}}
                    <div>
                        <label for="profile-email" class="block text-xs font-semibold text-[#162A45] mb-1.5">
                            Alamat Email
                        </label>
                        <input
                            id="profile-email"
                            type="email"
                            value="{{ $user->email }}"
                            disabled
                            readonly
                            class="w-full h-10 rounded-lg border border-[#E2E8F0] bg-[#F5F7FA] px-3 text-sm text-[#475569] cursor-not-allowed"
                        >
                        <p class="mt-1.5 text-xs text-[#64748B]">Email terdaftar tidak dapat diubah.</p>
                    </div>

                    {{-- Nomor HP / WhatsApp (Editable) --}}
                    <div>
                        <label for="profile-phone" class="block text-xs font-semibold text-[#162A45] mb-1.5">
                            Nomor HP / WhatsApp
                        </label>
                        <input
                            id="profile-phone"
                            type="tel"
                            inputmode="tel"
                            name="phone"
                            value="{{ old('phone', $user->phone) }}"
                            maxlength="30"
                            autocomplete="tel"
                            placeholder="Contoh: 0812xxxxxxxx"
                            aria-invalid="{{ $errors->has('phone') ? 'true' : 'false' }}"
                            class="w-full h-10 rounded-lg border {{ $errors->has('phone') ? 'border-[#DC2626]' : 'border-[#CBD5E1]' }} bg-white px-3 text-sm text-[#162A45] font-medium placeholder:text-[#64748B] focus:border-[#F26513] focus:ring-2 focus:ring-[#F26513]/15 focus:outline-none transition-colors"
                        >
                        @error('phone')
                            <p class="mt-1.5 text-xs font-medium text-[#DC2626]" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Field Wilayah / Lingkup Sesuai Hak Akses Role --}}
                    @if($user->isWarga())
                        <div class="sm:col-span-2">
                            <label for="profile-village-select_search" class="block text-xs font-semibold text-[#162A45] mb-1.5">
                                Desa Domisili (Kab. Sambas) <span class="text-[#DC2626]" aria-hidden="true">*</span>
                            </label>
                            @include('components.village-search', [
                                'id' => 'profile-village-select',
                                'name' => 'village_id',
                                'districts' => $districts,
                                'selected' => old('village_id', $user->village_id),
                                'required' => true,
                                'showCode' => true,
                                'theme' => $villageTheme,
                                'inputClass' => 'h-10 !rounded-lg !border-[#CBD5E1] !bg-white !text-sm !text-[#162A45]',
                                'placeholder' => 'Cari desa di Kab. Sambas...',
                            ])
                            @error('village_id')
                                <p class="mt-1.5 text-xs font-medium text-[#DC2626]" role="alert">{{ $message }}</p>
                            @else
                                <p class="mt-1.5 text-xs text-[#64748B]">Peta utama otomatis fokus ke desa domisili Anda.</p>
                            @enderror
                        </div>
                    @elseif($user->village)
                        <div class="sm:col-span-2">
                            <label for="profile-work-area" class="block text-xs font-semibold text-[#162A45] mb-1.5">
                                Wilayah Desa Tugas
                            </label>
                            <input
                                id="profile-work-area"
                                type="text"
                                value="Desa {{ $user->village->name }}{{ $user->village->district ? ', Kec. ' . $user->village->district->name : '' }}"
                                disabled
                                readonly
                                class="w-full h-10 rounded-lg border border-[#E2E8F0] bg-[#F5F7FA] px-3 text-sm font-medium text-[#475569] cursor-not-allowed"
                            >
                            <p class="mt-1.5 text-xs text-[#64748B]">Wilayah tugas petugas dikelola oleh Admin BPBD Kab. Sambas.</p>
                        </div>
                    @elseif($isAdmin)
                        <div class="sm:col-span-2">
                            <label for="profile-scope-area" class="block text-xs font-semibold text-[#162A45] mb-1.5">
                                Lingkup Penugasan
                            </label>
                            <input
                                id="profile-scope-area"
                                type="text"
                                value="Pusdalops BPBD · Kabupaten Sambas (19 Kecamatan)"
                                disabled
                                readonly
                                class="w-full h-10 rounded-lg border border-[#E2E8F0] bg-[#F5F7FA] px-3 text-sm font-medium text-[#475569] cursor-not-allowed"
                            >
                            <p class="mt-1.5 text-xs text-[#64748B]">Akses komando lintas kecamatan Kabupaten Sambas.</p>
                        </div>
                    @endif
                </div>

                <div class="px-5 py-3.5 bg-[#F5F7FA] border-t border-[#E2E8F0] flex flex-col-reverse sm:flex-row sm:items-center justify-between gap-3">
                    <p class="text-xs text-[#475569]">Perubahan biodata langsung aktif pada akun Anda.</p>
                    <button type="submit"
                            class="w-full sm:w-auto h-10 px-5 rounded-xl bg-[#F26513] hover:bg-[#D9530A] disabled:opacity-60 disabled:cursor-not-allowed text-white text-sm font-semibold transition-colors cursor-pointer shrink-0 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#162A45]">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </section>

        {{-- KOLOM KANAN (5 KOL): KEAMANAN & GANTI KATA SANDI (LANGSUNG TERLIHAT) --}}
        <section aria-labelledby="heading-keamanan-akun" class="lg:col-span-5 bg-white border border-[#E5E9F0] rounded-2xl md:rounded-3xl shadow-2xs flex flex-col overflow-hidden">
            <div class="px-5 py-4 border-b border-[#E2E8F0] flex items-center gap-3">
                <div class="w-8 h-8 rounded-lg bg-[#162A45] text-[#FDBA74] flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                    </svg>
                </div>
                <div class="min-w-0">
                    <h3 id="heading-keamanan-akun" class="text-sm sm:text-base font-bold text-[#162A45] leading-snug">Ganti Kata Sandi</h3>
                    <p class="text-xs text-[#64748B]">Gunakan kata sandi kuat minimal 8 karakter.</p>
                </div>
            </div>

            <form action="{{ route('profile.password.update') }}"
                  method="POST"
                  onsubmit="setProfileFormSubmitting(this, 'Memperbarui...')"
                  class="flex-1 flex flex-col">
                @csrf
                @method('PATCH')

                <div class="p-5 flex-1 space-y-4">
                    {{-- Kata Sandi Saat Ini --}}
                    <div>
                        <label for="current-password" class="block text-xs font-semibold text-[#162A45] mb-1.5">
                            Kata Sandi Saat Ini <span class="text-[#DC2626]" aria-hidden="true">*</span>
                        </label>
                        <div class="relative">
                            <input
                                id="current-password"
                                type="password"
                                name="current_password"
                                required
                                autocomplete="current-password"
                                placeholder="Masukkan kata sandi saat ini"
                                aria-invalid="{{ $errors->has('current_password') ? 'true' : 'false' }}"
                                class="w-full h-10 rounded-lg border {{ $errors->has('current_password') ? 'border-[#DC2626]' : 'border-[#CBD5E1]' }} bg-white pl-3 pr-10 text-sm text-[#162A45] placeholder:text-[#64748B] focus:border-[#162A45] focus:ring-2 focus:ring-[#162A45]/15 focus:outline-none transition-colors"
                            >
                            <button type="button"
                                    onclick="toggleProfilePassword('current-password', this)"
                                    aria-label="Tampilkan atau sembunyikan kata sandi saat ini"
                                    class="absolute inset-y-0 right-0 px-3 flex items-center text-[#64748B] hover:text-[#162A45] transition-colors cursor-pointer rounded-r-lg focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#162A45]">
                                <svg class="w-4 h-4 eye-open" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                <svg class="w-4 h-4 eye-closed hidden" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                            </button>
                        </div>
                        @error('current_password')
                            <p class="mt-1.5 text-xs font-medium text-[#DC2626]" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Kata Sandi Baru --}}
                    <div>
                        <label for="new-password" class="block text-xs font-semibold text-[#162A45] mb-1.5">
                            Kata Sandi Baru <span class="text-[#DC2626]" aria-hidden="true">*</span>
                        </label>
                        <div class="relative">
                            <input
                                id="new-password"
                                type="password"
                                name="password"
                                required
                                minlength="8"
                                autocomplete="new-password"
                                placeholder="Minimal 8 karakter"
                                aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                                class="w-full h-10 rounded-lg border {{ $errors->has('password') ? 'border-[#DC2626]' : 'border-[#CBD5E1]' }} bg-white pl-3 pr-10 text-sm text-[#162A45] placeholder:text-[#64748B] focus:border-[#162A45] focus:ring-2 focus:ring-[#162A45]/15 focus:outline-none transition-colors"
                            >
                            <button type="button"
                                    onclick="toggleProfilePassword('new-password', this)"
                                    aria-label="Tampilkan atau sembunyikan kata sandi baru"
                                    class="absolute inset-y-0 right-0 px-3 flex items-center text-[#64748B] hover:text-[#162A45] transition-colors cursor-pointer rounded-r-lg focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#162A45]">
                                <svg class="w-4 h-4 eye-open" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                <svg class="w-4 h-4 eye-closed hidden" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                            </button>
                        </div>
                        @error('password')
                            <p class="mt-1.5 text-xs font-medium text-[#DC2626]" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Konfirmasi Kata Sandi Baru --}}
                    <div>
                        <label for="new-password-confirm" class="block text-xs font-semibold text-[#162A45] mb-1.5">
                            Konfirmasi Kata Sandi Baru <span class="text-[#DC2626]" aria-hidden="true">*</span>
                        </label>
                        <div class="relative">
                            <input
                                id="new-password-confirm"
                                type="password"
                                name="password_confirmation"
                                required
                                minlength="8"
                                autocomplete="new-password"
                                placeholder="Ulangi kata sandi baru"
                                class="w-full h-10 rounded-lg border border-[#CBD5E1] bg-white pl-3 pr-10 text-sm text-[#162A45] placeholder:text-[#64748B] focus:border-[#162A45] focus:ring-2 focus:ring-[#162A45]/15 focus:outline-none transition-colors"
                            >
                            <button type="button"
                                    onclick="toggleProfilePassword('new-password-confirm', this)"
                                    aria-label="Tampilkan atau sembunyikan konfirmasi kata sandi baru"
                                    class="absolute inset-y-0 right-0 px-3 flex items-center text-[#64748B] hover:text-[#162A45] transition-colors cursor-pointer rounded-r-lg focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#162A45]">
                                <svg class="w-4 h-4 eye-open" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                <svg class="w-4 h-4 eye-closed hidden" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="px-5 py-3.5 bg-[#F5F7FA] border-t border-[#E2E8F0] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <button type="submit"
                            class="w-full sm:w-auto h-10 px-5 rounded-xl bg-[#162A45] hover:bg-[#1E3A5F] disabled:opacity-60 disabled:cursor-not-allowed text-white text-sm font-semibold transition-colors cursor-pointer shrink-0 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#162A45]">
                        Perbarui Kata Sandi
                    </button>
                    <p class="text-xs text-[#475569]">Sesi tetap aman setelah diubah.</p>
                </div>
            </form>
        </section>

    </div>
</div>

<script>
    function toggleProfilePassword(inputId, btn) {
        const input = document.getElementById(inputId);
        if (!input || !btn) return;
        const isHidden = input.type === 'password';
        input.type = isHidden ? 'text' : 'password';
        btn.querySelector('.eye-open')?.classList.toggle('hidden', isHidden);
        btn.querySelector('.eye-closed')?.classList.toggle('hidden', !isHidden);
    }

    function setProfileFormSubmitting(form, label) {
        const btn = form ? form.querySelector('button[type="submit"]') : null;
        if (!btn) return;
        btn.disabled = true;
        btn.textContent = label || 'Memproses...';
    }
</script>
@endsection
