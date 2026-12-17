@auth
@php
    $isMobileHeader = !empty($mobileHeader);
    $isOp = auth()->user()->isOperatorDesa();
    $isBpbd = auth()->user()->isAdminBpbd() || auth()->user()->role === 'admin';
    $profileUnreadNotifCount = $unreadNotifCount ?? auth()->user()->unreadNotifications()->count();
    $notifActive = request()->routeIs('notifications.*');

    $notifBtnClass = $notifActive
        ? 'bg-[#FFF3E8] border-[#F26513] text-[#EA580C]'
        : 'bg-[#F8F9FB] hover:bg-[#FFF7F2] border-[#E5E9F0] hover:border-[#FDBA74]/80 text-[#162A45]';

    $triggerBtnClass = $isMobileHeader
        ? 'h-9 gap-1.5 pl-1 pr-2 bg-white/10 hover:bg-white/20 border border-white/15 text-white'
        : 'h-10 gap-2.5 pl-1.5 pr-3 bg-[#F8F9FB] hover:bg-[#FFF7F2] border border-[#E5E9F0] hover:border-[#FDBA74]/80';
    $triggerAvatarSizeCls = $isMobileHeader ? 'w-7 h-7' : 'w-8 h-8';

    $avatarCls = $isBpbd
        ? 'bg-[#162A45] text-white ring-1 ring-[#F26513]/60'
        : ($isOp ? 'bg-[#1D3557] text-white' : 'bg-[#F26513] text-white');

    $nameCls = 'text-[#162A45]';
    $subCls = $isBpbd ? 'text-[#EA580C]' : 'text-[#5A6B82]';
    $triggerNameCls = $isMobileHeader ? 'text-white' : $nameCls;
    $triggerSubCls = $isMobileHeader ? 'text-white/75' : $subCls;
    $chevronCls = $isMobileHeader ? 'text-white/75' : $subCls;
    $dropdownBorderCls = 'border-[#E5E9F0]';
    $dropdownHeaderCls = 'border-[#E5E9F0] bg-[#F8F9FB]';

    $roleTagCls = $isBpbd
        ? 'bg-[#FFF3E8] text-[#EA580C] border-[#FDBA74]/70'
        : 'bg-[#F1F5F9] text-[#5A6B82] border-[#CBD5E1]';
@endphp
<div class="{{ $isMobileHeader ? 'inline-flex' : 'hidden md:inline-flex' }} items-center gap-2 shrink-0">
    <button type="button"
            data-notif-link
            onclick="toggleNotifPopover(event, this)"
            aria-haspopup="dialog"
            aria-expanded="false"
            class="hidden md:inline-flex relative w-10 h-10 rounded-xl border {{ $notifBtnClass }} items-center justify-center transition-all duration-200 hover:scale-[1.03] shadow-2xs cursor-pointer outline-none"
            title="Notifikasi{{ $profileUnreadNotifCount > 0 ? " ({$profileUnreadNotifCount})" : '' }}"
            aria-label="Notifikasi">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
        </svg>
        <span data-notif-badge class="{{ $profileUnreadNotifCount > 0 ? '' : 'hidden ' }}absolute -top-1 -right-1 min-w-[16px] h-4 px-1 rounded-full bg-red-500 text-white text-[9px] font-black flex items-center justify-center leading-none shadow-sm">{{ $profileUnreadNotifCount > 99 ? '99+' : $profileUnreadNotifCount }}</span>
    </button>

    <div class="relative inline-block text-left shrink-0 profile-dropdown-container">
        <button type="button"
                onclick="toggleProfileDropdown(event, this)"
                class="flex items-center rounded-xl {{ $triggerBtnClass }} transition-all duration-200 hover:scale-[1.01] shadow-2xs cursor-pointer outline-none">

            <!-- Avatar Inisial / Foto Profil (PP) -->
            <div class="{{ $triggerAvatarSizeCls }} rounded-lg {{ $avatarCls }} flex items-center justify-center text-xs font-bold shadow-xs overflow-hidden shrink-0 header-avatar-badge">
                <img class="w-full h-full object-cover object-center bg-slate-100 hidden header-avatar-img"
                     src=""
                     alt="PP"
                     onerror="this.classList.add('hidden'); this.nextElementSibling?.classList.remove('hidden');">
                <span class="header-avatar-initial leading-none">{{ strtoupper(substr(auth()->user()->name, 0, 2)) }}</span>
            </div>

            <div class="text-left hidden sm:block leading-tight">
                <p class="text-xs font-extrabold {{ $triggerNameCls }} leading-tight">{{ auth()->user()->name }}</p>
                <span class="block text-[8.5px] uppercase font-bold {{ $triggerSubCls }} tracking-wider mt-0.5">
                    @if($isOp)
                        OPERATOR DESA · {{ auth()->user()->village?->name }}
                    @elseif($isBpbd)
                        PUSDALOPS · BPBD KAB. SAMBAS
                    @else
                        WARGA SAMBAS
                    @endif
                </span>
            </div>
            <svg class="w-3.5 h-3.5 {{ $chevronCls }} transition-transform duration-200 profile-chevron-icon shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
            </svg>
        </button>

        <!-- Dropdown Menu Mengambang dengan Opsi Pengaturan Profil & Logout -->
        <div class="hidden absolute right-0 mt-2 w-64 max-w-[calc(100vw-2rem)] bg-white border {{ $dropdownBorderCls }} rounded-2xl shadow-xl py-2 z-50 transition-all duration-200 profile-menu-dropdown">
            <!-- Info Ringkas Akun -->
            <div class="px-4 py-3 border-b {{ $dropdownHeaderCls }} rounded-t-xl flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl {{ $avatarCls }} flex items-center justify-center text-xs font-bold shadow-xs overflow-hidden shrink-0 header-avatar-badge">
                    <img class="w-full h-full object-cover object-center bg-slate-100 hidden header-avatar-img"
                         src=""
                         alt="PP"
                         onerror="this.classList.add('hidden'); this.nextElementSibling?.classList.remove('hidden');">
                    <span class="header-avatar-initial leading-none">{{ strtoupper(substr(auth()->user()->name, 0, 2)) }}</span>
                </div>
                <div class="overflow-hidden">
                    <p class="text-xs font-bold {{ $nameCls }} truncate">{{ auth()->user()->name }}</p>
                    <p class="text-[10px] {{ $subCls }} truncate">{{ auth()->user()->email }}</p>
                    <span class="inline-flex items-center mt-1 px-2 py-0.5 rounded-full border {{ $roleTagCls }} text-[10px] font-bold tracking-wide leading-tight">
                        {{ auth()->user()->roleLabel() }}
                    </span>
                </div>
            </div>

            <!-- Opsi 1: Pengaturan Profil (Foto PP, Biodata, Domisili & Kata Sandi) -->
            <div class="py-1">
                <a href="{{ route('profile.edit') }}"
                   class="w-full text-left px-4 py-2 text-xs font-semibold text-slate-800 hover:bg-slate-100 flex items-center gap-2.5 transition-colors">
                    <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                    <span>Pengaturan Profil</span>
                </a>
            </div>

            <!-- Opsi 2: Keluar (Logout) -->
            <div class="border-t border-slate-100 pt-1">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                            class="w-full text-left px-4 py-2 text-xs font-bold text-red-600 hover:bg-red-50 flex items-center gap-2.5 transition-colors cursor-pointer">
                        <svg class="w-4 h-4 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                        </svg>
                        <span>Keluar (Logout)</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endauth
