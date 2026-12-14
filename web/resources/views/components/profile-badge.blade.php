@auth
@php
    $isOp = auth()->user()->isOperatorDesa();
    $isBpbd = auth()->user()->isAdminBpbd() || auth()->user()->role === 'admin';
    $avatarCls = $isBpbd
        ? 'bg-[#162A45] text-white ring-1 ring-[#F26513]/60'
        : ($isOp ? 'bg-[#1D3557] text-white' : 'bg-[#F26513] text-white');
    $roleTagCls = $isBpbd
        ? 'bg-[#162A45] text-[#FDBA74] border border-[#162A45]'
        : ($isOp ? 'bg-[#F5F7FA] text-[#162A45] border border-[#DCE3EC]' : 'bg-[#FFF3E8] text-[#EA580C] border border-[#FDBA74]/70');
@endphp
<div class="relative inline-block text-left shrink-0 profile-dropdown-container">
    <button type="button" 
            onclick="toggleProfileDropdown(event, this)" 
            class="flex items-center gap-2 pl-1.5 pr-2.5 py-1 rounded-xl bg-[#F8F9FB] hover:bg-[#FFF7F2] border border-[#E5E9F0] hover:border-[#FDBA74]/80 transition-all duration-200 hover:scale-[1.01] shadow-2xs cursor-pointer outline-none">
        
        <!-- Avatar Inisial / Foto Profil (PP) -->
        <div class="w-7 h-7 rounded-lg {{ $avatarCls }} flex items-center justify-center text-xs font-bold shadow-xs overflow-hidden shrink-0 header-avatar-badge">
            <img class="w-full h-full object-cover hidden header-avatar-img" src="" alt="PP">
            <span class="header-avatar-initial">{{ strtoupper(substr(auth()->user()->name, 0, 2)) }}</span>
        </div>
        
        <div class="text-left hidden sm:block">
            <p class="text-xs font-extrabold text-[#162A45] leading-tight">{{ auth()->user()->name }}</p>
            <span class="text-[8.5px] uppercase font-bold {{ $isBpbd ? 'text-[#EA580C]' : 'text-[#5A6B82]' }} tracking-wider">
                @if($isOp)
                    OPERATOR DESA · {{ auth()->user()->village?->name }}
                @elseif($isBpbd)
                    PUSDALOPS · BPBD KAB. SAMBAS
                @else
                    WARGA SAMBAS
                @endif
            </span>
        </div>
        <svg class="w-3 h-3 text-[#5A6B82] transition-transform duration-200 profile-chevron-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
        </svg>
    </button>

    <!-- Dropdown Menu Mengambang dengan Opsi Pengaturan Profil & Logout -->
    <div class="hidden absolute right-0 mt-2 w-64 max-w-[calc(100vw-2rem)] bg-white border border-[#E5E9F0] rounded-2xl shadow-xl py-2 z-50 transition-all duration-200 profile-menu-dropdown">
        <!-- Info Ringkas Akun -->
        <div class="px-4 py-3 border-b border-[#E5E9F0] bg-[#F8F9FB] rounded-t-xl flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl {{ $avatarCls }} flex items-center justify-center text-xs font-bold shadow-xs overflow-hidden shrink-0 header-avatar-badge">
                <img class="w-full h-full object-cover hidden header-avatar-img" src="" alt="PP">
                <span class="header-avatar-initial">{{ strtoupper(substr(auth()->user()->name, 0, 2)) }}</span>
            </div>
            <div class="overflow-hidden">
                <p class="text-xs font-bold text-[#162A45] truncate">{{ auth()->user()->name }}</p>
                <p class="text-[10px] text-[#5A6B82] truncate">{{ auth()->user()->email }}</p>
                <span class="inline-block mt-0.5 px-2 py-0.5 rounded-full {{ $roleTagCls }} text-[9px] font-extrabold uppercase">
                    {{ strtoupper(auth()->user()->role) }}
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
@endauth