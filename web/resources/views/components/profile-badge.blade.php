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
    $authServerAvatarUrl = \App\Http\Controllers\ProfileController::avatarUrlFor((int) auth()->id());

    $showAlertPill = ($isOp || auth()->user()->isWarga())
        && ! request()->routeIs('login', 'register', 'otp.show', 'password.request', 'password.reset');
    $alertVillage = $showAlertPill ? auth()->user()->village : null;
    $alertStatus = strtolower((string) ($alertVillage?->official_alert_status ?? 'normal'));
    $showAlertPill = $alertVillage && in_array($alertStatus, ['waspada', 'siaga', 'awas'], true);

    if ($showAlertPill) {
        $alertRoadStatus = (string) ($alertVillage->road_access_status ?: \App\Models\Village::ROAD_ACCESS_LANCAR);
        $alertVulnCount = $isOp ? $alertVillage->totalVulnerableCount() : 0;

        $alertTheme = match ($alertStatus) {
            'awas' => [
                'pill' => 'bg-red-600 hover:bg-red-700 text-white shadow-xs',
                'dot' => 'bg-white animate-pulse',
                'badge' => 'bg-red-600 text-white',
                'short' => 'AWAS',
                'label' => 'STATUS AWAS',
                'primary_btn' => 'bg-red-600 hover:bg-red-700 text-white',
                'secondary_btn' => 'bg-white hover:bg-red-50 text-red-700 border border-red-200',
            ],
            'siaga' => [
                'pill' => 'bg-[#F26513] hover:bg-[#D9530A] text-white shadow-xs',
                'dot' => 'bg-white',
                'badge' => 'bg-[#F26513] text-white',
                'short' => 'SIAGA',
                'label' => 'STATUS SIAGA',
                'primary_btn' => 'bg-[#F26513] hover:bg-[#D9530A] text-white',
                'secondary_btn' => 'bg-white hover:bg-[#FFF7F2] text-[#162A45] border border-[#FDBA74]',
            ],
            default => [
                'pill' => 'bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-300 shadow-2xs',
                'dot' => 'bg-amber-500',
                'badge' => 'bg-amber-500 text-white',
                'short' => 'WASPADA',
                'label' => 'STATUS WASPADA',
                'primary_btn' => 'bg-[#162A45] hover:bg-[#1E3A5F] text-white',
                'secondary_btn' => 'bg-white hover:bg-amber-50 text-[#162A45] border border-amber-300',
            ],
        };

        $alertRoadLabel = match ($alertRoadStatus) {
            'wajib_perahu' => 'Wajib Perahu',
            'terbatas' => 'Akses Terbatas',
            default => null,
        };

        if ($isOp) {
            $alertGuidance = match ($alertStatus) {
                'awas' => 'Prioritaskan evakuasi' . ($alertVulnCount > 0 ? " ({$alertVulnCount} kelompok rentan)" : '') . ', update akses jalan & pengungsi.',
                'siaga' => 'Siapkan posko desa, verifikasi laporan warga & perbarui akses jalan.',
                default => 'Pantau laporan masuk & cek kesiapan posko desa.',
            };
        } else {
            $roadSuffix = match ($alertRoadStatus) {
                'wajib_perahu' => ' (jalur wajib perahu).',
                'terbatas' => ' (akses jalan terbatas).',
                default => '.',
            };
            $alertGuidance = match ($alertStatus) {
                'awas' => 'Segera evakuasi ke posko terdekat' . $roadSuffix,
                'siaga' => 'Amankan barang berharga & siapkan tas siaga' . $roadSuffix,
                default => 'Pantau curah hujan & amankan dokumen penting' . $roadSuffix,
            };
        }
    }
@endphp
<div class="{{ $isMobileHeader ? 'inline-flex' : 'hidden md:inline-flex' }} items-center gap-1.5 sm:gap-2 shrink-0">
    @if($showAlertPill)
    <div class="relative inline-block text-left shrink-0 village-alert-dropdown-container">
        <button type="button"
                onclick="toggleVillageAlertPopover(event, this)"
                aria-haspopup="dialog"
                aria-expanded="false"
                title="Status {{ $alertTheme['short'] }} — Desa {{ $alertVillage->name }}"
                class="h-8 px-1.5 text-[10px] sm:h-10 sm:px-2.5 sm:text-[11px] rounded-xl font-black uppercase tracking-wide inline-flex items-center gap-1 sm:gap-1.5 transition-all duration-200 hover:scale-[1.02] cursor-pointer outline-none shrink-0 {{ $alertTheme['pill'] }}">
            <span class="w-1.5 h-1.5 rounded-full shrink-0 {{ $alertTheme['dot'] }}"></span>
            <span>{{ $alertTheme['short'] }}</span>
            <svg class="w-3 h-3 opacity-80 hidden sm:inline shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/>
            </svg>
        </button>

        <div role="dialog"
             aria-label="{{ $alertTheme['label'] }} Desa {{ $alertVillage->name }}"
             class="hidden fixed inset-x-3 top-14 sm:inset-auto sm:absolute sm:right-0 sm:top-full sm:mt-2 sm:w-80 bg-white border border-[#E5E9F0] rounded-2xl shadow-xl p-3.5 z-50 space-y-2.5 text-left village-alert-popover">
            <div class="flex items-center justify-between gap-2">
                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md text-[10px] font-black uppercase tracking-wider {{ $alertTheme['badge'] }}">
                    <span class="w-1.5 h-1.5 rounded-full bg-white"></span>
                    <span>{{ $alertTheme['label'] }}</span>
                </span>
                @if($alertRoadLabel)
                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200 whitespace-nowrap">
                        {{ $alertRoadLabel }}
                    </span>
                @endif
            </div>

            <div>
                <p class="text-xs font-extrabold text-[#162A45] leading-snug">Desa {{ $alertVillage->name }}</p>
                <p class="text-[11.5px] text-slate-600 leading-relaxed mt-0.5">{{ $alertGuidance }}</p>
            </div>

            <div class="flex flex-wrap items-center gap-1.5 pt-2 border-t border-slate-100">
                @if($isOp)
                    @if($alertStatus === 'waspada')
                        @unless(request()->routeIs('desa.verifikasi'))
                            <a href="{{ route('desa.verifikasi') }}" class="h-8 px-3 rounded-lg text-[11px] font-extrabold inline-flex items-center transition-colors whitespace-nowrap {{ $alertTheme['primary_btn'] }}">
                                Verifikasi
                            </a>
                        @endunless
                        @unless(request()->routeIs('desa.kesiapsiagaan'))
                            <a href="{{ route('desa.kesiapsiagaan') }}" class="h-8 px-3 rounded-lg text-[11px] font-bold inline-flex items-center transition-colors whitespace-nowrap {{ $alertTheme['secondary_btn'] }}">
                                Kesiapsiagaan
                            </a>
                        @endunless
                    @else
                        @unless(request()->routeIs('desa.kesiapsiagaan'))
                            <a href="{{ route('desa.kesiapsiagaan') }}" class="h-8 px-3 rounded-lg text-[11px] font-extrabold inline-flex items-center transition-colors whitespace-nowrap {{ $alertTheme['primary_btn'] }}">
                                Kesiapsiagaan
                            </a>
                        @endunless
                        @unless(request()->routeIs('desa.posko'))
                            <a href="{{ route('desa.posko') }}" class="h-8 px-3 rounded-lg text-[11px] font-bold inline-flex items-center transition-colors whitespace-nowrap {{ $alertTheme['secondary_btn'] }}">
                                Posko
                            </a>
                        @endunless
                        @if(request()->routeIs('desa.kesiapsiagaan', 'desa.posko'))
                            <a href="{{ route('desa.verifikasi') }}" class="h-8 px-3 rounded-lg text-[11px] font-bold inline-flex items-center transition-colors whitespace-nowrap {{ $alertTheme['secondary_btn'] }}">
                                Verifikasi
                            </a>
                        @endif
                    @endif
                @else
                    @if($alertStatus === 'waspada')
                        @unless(request()->routeIs('panduan.index'))
                            <a href="{{ route('panduan.index') }}" class="h-8 px-3 rounded-lg text-[11px] font-extrabold inline-flex items-center transition-colors whitespace-nowrap {{ $alertTheme['primary_btn'] }}">
                                Panduan
                            </a>
                        @endunless
                        @unless(request()->routeIs('warga.lapor'))
                            <a href="{{ route('warga.lapor') }}" class="h-8 px-3 rounded-lg text-[11px] font-bold inline-flex items-center transition-colors whitespace-nowrap {{ $alertTheme['secondary_btn'] }}">
                                Lapor
                            </a>
                        @endunless
                    @else
                        @unless(request()->routeIs('posko.index'))
                            <a href="{{ route('posko.index') }}" class="h-8 px-3 rounded-lg text-[11px] font-extrabold inline-flex items-center transition-colors whitespace-nowrap {{ $alertTheme['primary_btn'] }}">
                                Posko Evakuasi
                            </a>
                        @endunless
                        @if($alertStatus === 'awas')
                            @unless(request()->routeIs('panduan.index'))
                                <a href="{{ route('panduan.index') }}" class="h-8 px-3 rounded-lg text-[11px] font-bold inline-flex items-center transition-colors whitespace-nowrap {{ $alertTheme['secondary_btn'] }}">
                                    Panduan
                                </a>
                            @endunless
                        @else
                            @unless(request()->routeIs('warga.lapor'))
                                <a href="{{ route('warga.lapor') }}" class="h-8 px-3 rounded-lg text-[11px] font-bold inline-flex items-center transition-colors whitespace-nowrap {{ $alertTheme['secondary_btn'] }}">
                                    Lapor
                                </a>
                            @endunless
                        @endif
                    @endif
                @endif
            </div>
        </div>
    </div>
    @endif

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
        <span data-notif-badge class="{{ $profileUnreadNotifCount > 0 ? '' : 'hidden ' }}absolute -top-1 -right-1 min-w-[16px] h-4 px-1 rounded-full bg-red-500 text-white text-[10px] font-black flex items-center justify-center leading-none shadow-sm">{{ $profileUnreadNotifCount > 99 ? '99+' : $profileUnreadNotifCount }}</span>
    </button>

    <div class="relative inline-block text-left shrink-0 profile-dropdown-container">
        <button type="button"
                onclick="toggleProfileDropdown(event, this)"
                class="flex items-center rounded-xl {{ $triggerBtnClass }} transition-all duration-200 hover:scale-[1.01] shadow-2xs cursor-pointer outline-none">

            <!-- Avatar Inisial / Foto Profil (PP) -->
            <div class="{{ $triggerAvatarSizeCls }} rounded-lg {{ $avatarCls }} flex items-center justify-center text-xs font-bold shadow-xs overflow-hidden shrink-0 header-avatar-badge">
                <img class="w-full h-full object-cover object-center bg-slate-100 {{ $authServerAvatarUrl ? '' : 'hidden' }} header-avatar-img"
                     @if($authServerAvatarUrl) src="{{ $authServerAvatarUrl }}" @endif
                     alt="PP"
                     onerror="if(this.getAttribute('src')){this.classList.add('hidden'); this.nextElementSibling?.classList.remove('hidden');}">
                <span class="header-avatar-initial leading-none {{ $authServerAvatarUrl ? 'hidden' : '' }}">{{ strtoupper(substr(auth()->user()->name, 0, 2)) }}</span>
            </div>

            <div class="text-left hidden sm:block leading-tight">
                <p class="text-xs font-extrabold {{ $triggerNameCls }} leading-tight">{{ auth()->user()->name }}</p>
                <span class="block text-[10px] uppercase font-bold {{ $triggerSubCls }} tracking-wider mt-0.5">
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
                    <img class="w-full h-full object-cover object-center bg-slate-100 {{ $authServerAvatarUrl ? '' : 'hidden' }} header-avatar-img"
                         @if($authServerAvatarUrl) src="{{ $authServerAvatarUrl }}" @endif
                         alt="PP"
                         onerror="if(this.getAttribute('src')){this.classList.add('hidden'); this.nextElementSibling?.classList.remove('hidden');}">
                    <span class="header-avatar-initial leading-none {{ $authServerAvatarUrl ? 'hidden' : '' }}">{{ strtoupper(substr(auth()->user()->name, 0, 2)) }}</span>
                </div>
                <div class="overflow-hidden">
                    <p class="text-xs font-bold {{ $nameCls }} truncate">{{ auth()->user()->name }}</p>
                    <p class="text-[11px] {{ $subCls }} truncate">{{ auth()->user()->email }}</p>
                    <span class="inline-flex items-center mt-1 px-2 py-0.5 rounded-full border {{ $roleTagCls }} text-[11px] font-bold tracking-wide leading-tight">
                        {{ auth()->user()->roleLabel() }}
                    </span>
                </div>
            </div>

            <!-- Opsi 1: Alat BPBD & Pengaturan Profil -->
            <div class="py-1">
                @if($isBpbd)
                <a href="{{ route('bpbd.model-ai') }}"
                   class="w-full text-left px-4 py-2 text-xs font-semibold text-slate-800 hover:bg-slate-100 flex items-center gap-2.5 transition-colors">
                    <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 3v1.5M4.5 8.25H3m18 0h-1.5M4.5 12H3m18 0h-1.5m-15 3.75H3m18 0h-1.5M8.25 19.5V21M12 3v1.5m0 15V21m3.75-18v1.5m0 15V21m-9-1.5h10.5a2.25 2.25 0 002.25-2.25V6.75a2.25 2.25 0 00-2.25-2.25H6.75A2.25 2.25 0 004.5 6.75v10.5a2.25 2.25 0 002.25 2.25zm.75-12h9v9h-9v-9z"/>
                    </svg>
                    <span>Model AI</span>
                </a>
                <a href="{{ route('bpbd.audit-log') }}"
                   class="w-full text-left px-4 py-2 text-xs font-semibold text-slate-800 hover:bg-slate-100 flex items-center gap-2.5 transition-colors">
                    <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    <span>Audit Log</span>
                </a>
                @endif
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
