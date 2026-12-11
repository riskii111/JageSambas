@auth
<div class="relative inline-block text-left shrink-0 profile-dropdown-container">
    <button type="button" 
            onclick="toggleProfileDropdown(event, this)" 
            class="flex items-center gap-2 pl-1.5 pr-2.5 py-1 rounded-xl {{ auth()->user()->isOperatorDesa() ? 'bg-[#F9FAFB] hover:bg-[#7DE2DF]/20 border border-[#E2E8F0]' : (auth()->user()->isAdminBpbd() ? 'bg-[#F7F9FC] hover:bg-[#EEF2F8] border border-[#C2CCDF]' : 'bg-[#EFF0F0] hover:bg-[#69BFEF]/15 border border-[#5A7A9A]/30') }} transition-all duration-200 hover:scale-[1.02] shadow-xs cursor-pointer outline-none">
        
        <!-- Avatar Inisial / Foto Profil (PP) -->
        <div class="w-7 h-7 rounded-lg {{ auth()->user()->isOperatorDesa() ? 'bg-[#35ACBE] text-white' : (auth()->user()->isAdminBpbd() ? 'bg-[#3A539F] text-white' : 'bg-[#151C4B] text-white') }} flex items-center justify-center text-xs font-bold shadow-xs overflow-hidden shrink-0 header-avatar-badge">
            <img class="w-full h-full object-cover hidden header-avatar-img" src="" alt="PP">
            <span class="header-avatar-initial">{{ strtoupper(substr(auth()->user()->name, 0, 2)) }}</span>
        </div>
        
        <div class="text-left hidden sm:block">
            <p class="text-xs font-extrabold {{ auth()->user()->isOperatorDesa() ? 'text-[#1A1D2E]' : (auth()->user()->isAdminBpbd() ? 'text-[#1F2C5D]' : 'text-[#151C4B]') }} leading-tight">{{ auth()->user()->name }}</p>
            <span class="text-[8px] uppercase font-bold {{ auth()->user()->isOperatorDesa() ? 'text-[#35ACBE]' : (auth()->user()->isAdminBpbd() ? 'text-[#829FB6]' : 'text-[#5A7A9A]') }} tracking-wider">
                @if(auth()->user()->isOperatorDesa())
                    OPERATOR DESA · {{ auth()->user()->village?->name }}
                @elseif(auth()->user()->isAdminBpbd() || auth()->user()->role === 'admin')
                    ADMINISTRATOR · BPBD KAB. SAMBAS
                @else
                    WARGA SAMBAS
                @endif
            </span>
        </div>
        <svg class="w-3 h-3 {{ auth()->user()->isOperatorDesa() ? 'text-[#35ACBE]' : (auth()->user()->isAdminBpbd() ? 'text-[#829FB6]' : 'text-[#5A7A9A]') }} transition-transform duration-200 profile-chevron-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
        </svg>
    </button>

    <!-- Dropdown Menu Mengambang dengan Opsi Pengaturan Profil & Logout -->
    <div class="hidden absolute right-0 mt-2 w-64 max-w-[calc(100vw-2rem)] bg-white border {{ auth()->user()->isOperatorDesa() ? 'border-[#E2E8F0]' : (auth()->user()->isAdminBpbd() ? 'border-[#C2CCDF]' : 'border-[#5A7A9A]/30') }} rounded-2xl shadow-xl py-2 z-50 transition-all duration-200 profile-menu-dropdown">
        <!-- Info Ringkas Akun -->
        <div class="px-4 py-3 border-b {{ auth()->user()->isOperatorDesa() ? 'border-[#E2E8F0] bg-[#F9FAFB]' : (auth()->user()->isAdminBpbd() ? 'border-[#C2CCDF] bg-[#F7F9FC]' : 'border-[#5A7A9A]/20 bg-[#EFF0F0]') }} rounded-t-xl flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl {{ auth()->user()->isOperatorDesa() ? 'bg-[#35ACBE] text-white' : (auth()->user()->isAdminBpbd() ? 'bg-[#3A539F] text-white' : 'bg-[#151C4B] text-white') }} flex items-center justify-center text-xs font-bold shadow-xs overflow-hidden shrink-0 header-avatar-badge">
                <img class="w-full h-full object-cover hidden header-avatar-img" src="" alt="PP">
                <span class="header-avatar-initial">{{ strtoupper(substr(auth()->user()->name, 0, 2)) }}</span>
            </div>
            <div class="overflow-hidden">
                <p class="text-xs font-bold {{ auth()->user()->isOperatorDesa() ? 'text-[#1A1D2E]' : (auth()->user()->isAdminBpbd() ? 'text-[#1F2C5D]' : 'text-[#151C4B]') }} truncate">{{ auth()->user()->name }}</p>
                <p class="text-[10px] text-slate-500 truncate">{{ auth()->user()->email }}</p>
                <span class="inline-block mt-0.5 px-2 py-0.5 rounded-full {{ auth()->user()->isOperatorDesa() ? 'bg-[#7DE2DF]/20 text-[#35ACBE] border border-[#7DE2DF]/40' : (auth()->user()->isAdminBpbd() ? 'bg-[#C2CCDF]/45 text-[#1F2C5D] border border-[#C2CCDF]' : 'bg-[#69BFEF]/20 text-[#151C4B] border border-[#69BFEF]/50') }} text-[9px] font-extrabold uppercase">
                    {{ strtoupper(auth()->user()->role) }}
                </span>
            </div>
        </div>

        <!-- Opsi 1: Pengaturan Profil -->
        <div class="py-1">
            <a href="{{ route('profile.edit') }}"
               class="w-full text-left px-4 py-2 text-xs font-semibold text-slate-800 hover:bg-slate-100 flex items-center gap-2.5 transition-colors">
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                </svg>
                <span>Edit Profil &amp; Kata Sandi</span>
            </a>
            <button type="button" 
                    onclick="openProfileModal()"
                    class="w-full text-left px-4 py-2 text-xs font-semibold text-slate-800 hover:bg-slate-100 flex items-center gap-2.5 transition-colors cursor-pointer">
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
                <span>Ganti Foto Profil (PP)</span>
            </button>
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