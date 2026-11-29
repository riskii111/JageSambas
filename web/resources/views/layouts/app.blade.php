<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'JageSambas — Kewaspadaan Banjir Kab. Sambas')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        forest: {
                            900: '#0F2A1D',
                            800: '#1D3B2C',
                            700: '#375534',
                            500: '#6B9071',
                            300: '#AEC3B0',
                            100: '#E3EED4',
                            50: '#F5F9F2',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
        }
        .custom-scrollbar::-webkit-scrollbar {
            width: 5px;
            height: 5px;
        }
        .custom-scrollbar::-webkit-scrollbar-thumb {
            background: #AEC3B0;
            border-radius: 10px;
        }
    </style>
    @stack('head')
</head>
<body class="bg-[#F8FAF9] text-[#0F2A1D] min-h-screen antialiased flex flex-col md:flex-row p-3 md:p-5 gap-4 md:gap-5">

    <!-- SIDEBAR MENGAMBANG GAYA FLOATING PILL (SESUAI GAMBAR 3 / 4 DENGAN WARNA #0F2A1D) -->
    <aside class="hidden md:flex flex-col items-center justify-between w-20 bg-[#0F2A1D] text-white rounded-[32px] py-6 px-3 shadow-xl shrink-0 sticky top-5 h-[calc(100vh-2.5rem)] z-40 transition-all duration-300">
        
        <!-- Logo Atas -->
        <div class="flex flex-col items-center gap-2">
            <a href="{{ route('public.map') }}" class="w-12 h-12 rounded-2xl bg-white/10 hover:bg-white/20 p-2 flex items-center justify-center transition-transform hover:scale-105 shadow-inner" title="JageSambas">
                <img src="{{ asset('images/logo.png') }}" alt="Logo JageSambas" class="w-full h-full object-contain">
            </a>
            <div class="w-6 h-0.5 bg-[#AEC3B0]/30 rounded-full mt-2"></div>
        </div>

        <!-- Menu Navigasi Ikon (Tengah) -->
        <nav class="flex flex-col items-center gap-3 w-full">
            <!-- 1. Peta Publik -->
            <a href="{{ route('public.map') }}" 
               class="w-12 h-12 rounded-2xl flex items-center justify-center transition-all group relative {{ request()->routeIs('public.map') ? 'bg-[#375534] text-[#E3EED4] shadow-md ring-2 ring-[#AEC3B0]/40' : 'text-[#AEC3B0] hover:text-white hover:bg-white/10' }}"
               title="Peta Publik">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                </svg>
                <!-- Tooltip Hover -->
                <span class="absolute left-16 px-2.5 py-1 bg-[#0F2A1D] text-white text-xs font-semibold rounded-lg shadow-lg opacity-0 pointer-events-none group-hover:opacity-100 transition-opacity whitespace-nowrap z-50 border border-[#AEC3B0]/20">Peta Publik</span>
            </a>

            @auth
                @if(auth()->user()->isWarga())
                    <!-- Warga: Lapor Banjir -->
                    <a href="{{ route('warga.lapor') }}" 
                       class="w-12 h-12 rounded-2xl flex items-center justify-center transition-all group relative {{ request()->routeIs('warga.lapor') ? 'bg-[#375534] text-[#E3EED4] shadow-md ring-2 ring-[#AEC3B0]/40' : 'text-[#AEC3B0] hover:text-white hover:bg-white/10' }}"
                       title="Lapor Banjir">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                        <span class="absolute left-16 px-2.5 py-1 bg-[#0F2A1D] text-white text-xs font-semibold rounded-lg shadow-lg opacity-0 pointer-events-none group-hover:opacity-100 transition-opacity whitespace-nowrap z-50 border border-[#AEC3B0]/20">+ Lapor Banjir</span>
                    </a>

                    <!-- Warga: Laporan Saya -->
                    <a href="{{ route('warga.laporan-saya') }}" 
                       class="w-12 h-12 rounded-2xl flex items-center justify-center transition-all group relative {{ request()->routeIs('warga.laporan-saya') ? 'bg-[#375534] text-[#E3EED4] shadow-md ring-2 ring-[#AEC3B0]/40' : 'text-[#AEC3B0] hover:text-white hover:bg-white/10' }}"
                       title="Laporan Saya">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                        </svg>
                        <span class="absolute left-16 px-2.5 py-1 bg-[#0F2A1D] text-white text-xs font-semibold rounded-lg shadow-lg opacity-0 pointer-events-none group-hover:opacity-100 transition-opacity whitespace-nowrap z-50 border border-[#AEC3B0]/20">Laporan Saya</span>
                    </a>

                @elseif(auth()->user()->isOperatorDesa())
                    <!-- Desa: Dashboard -->
                    <a href="{{ route('desa.dashboard') }}" 
                       class="w-12 h-12 rounded-2xl flex items-center justify-center transition-all group relative {{ request()->routeIs('desa.dashboard') ? 'bg-[#375534] text-[#E3EED4] shadow-md ring-2 ring-[#AEC3B0]/40' : 'text-[#AEC3B0] hover:text-white hover:bg-white/10' }}"
                       title="Ringkasan Desa">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>
                        </svg>
                        <span class="absolute left-16 px-2.5 py-1 bg-[#0F2A1D] text-white text-xs font-semibold rounded-lg shadow-lg opacity-0 pointer-events-none group-hover:opacity-100 transition-opacity whitespace-nowrap z-50 border border-[#AEC3B0]/20">Ringkasan Desa</span>
                    </a>

                    <!-- Desa: Verifikasi -->
                    <a href="{{ route('desa.verifikasi') }}" 
                       class="w-12 h-12 rounded-2xl flex items-center justify-center transition-all group relative {{ request()->routeIs('desa.verifikasi') ? 'bg-[#375534] text-[#E3EED4] shadow-md ring-2 ring-[#AEC3B0]/40' : 'text-[#AEC3B0] hover:text-white hover:bg-white/10' }}"
                       title="Antrean Verifikasi">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span class="absolute left-16 px-2.5 py-1 bg-[#0F2A1D] text-white text-xs font-semibold rounded-lg shadow-lg opacity-0 pointer-events-none group-hover:opacity-100 transition-opacity whitespace-nowrap z-50 border border-[#AEC3B0]/20">Verifikasi Laporan</span>
                    </a>

                    <!-- Desa: Posko -->
                    <a href="{{ route('desa.posko') }}" 
                       class="w-12 h-12 rounded-2xl flex items-center justify-center transition-all group relative {{ request()->routeIs('desa.posko') ? 'bg-[#375534] text-[#E3EED4] shadow-md ring-2 ring-[#AEC3B0]/40' : 'text-[#AEC3B0] hover:text-white hover:bg-white/10' }}"
                       title="Posko & Evakuasi">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                        </svg>
                        <span class="absolute left-16 px-2.5 py-1 bg-[#0F2A1D] text-white text-xs font-semibold rounded-lg shadow-lg opacity-0 pointer-events-none group-hover:opacity-100 transition-opacity whitespace-nowrap z-50 border border-[#AEC3B0]/20">Posko Desa</span>
                    </a>

                @elseif(auth()->user()->isAdminBpbd())
                    <!-- BPBD: Komando -->
                    <a href="{{ route('bpbd.dashboard') }}" 
                       class="w-12 h-12 rounded-2xl flex items-center justify-center transition-all group relative {{ request()->routeIs('bpbd.dashboard') ? 'bg-[#375534] text-[#E3EED4] shadow-md ring-2 ring-[#AEC3B0]/40' : 'text-[#AEC3B0] hover:text-white hover:bg-white/10' }}"
                       title="Peta Komando BPBD">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                        </svg>
                        <span class="absolute left-16 px-2.5 py-1 bg-[#0F2A1D] text-white text-xs font-semibold rounded-lg shadow-lg opacity-0 pointer-events-none group-hover:opacity-100 transition-opacity whitespace-nowrap z-50 border border-[#AEC3B0]/20">Komando BPBD</span>
                    </a>

                    <!-- BPBD: Semua Laporan -->
                    <a href="{{ route('bpbd.laporan') }}" 
                       class="w-12 h-12 rounded-2xl flex items-center justify-center transition-all group relative {{ request()->routeIs('bpbd.laporan') ? 'bg-[#375534] text-[#E3EED4] shadow-md ring-2 ring-[#AEC3B0]/40' : 'text-[#AEC3B0] hover:text-white hover:bg-white/10' }}"
                       title="Semua Laporan">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                        </svg>
                        <span class="absolute left-16 px-2.5 py-1 bg-[#0F2A1D] text-white text-xs font-semibold rounded-lg shadow-lg opacity-0 pointer-events-none group-hover:opacity-100 transition-opacity whitespace-nowrap z-50 border border-[#AEC3B0]/20">Semua Laporan</span>
                    </a>

                    <!-- BPBD: Model AI -->
                    <a href="{{ route('bpbd.model-ai') }}" 
                       class="w-12 h-12 rounded-2xl flex items-center justify-center transition-all group relative {{ request()->routeIs('bpbd.model-ai') ? 'bg-[#375534] text-[#E3EED4] shadow-md ring-2 ring-[#AEC3B0]/40' : 'text-[#AEC3B0] hover:text-white hover:bg-white/10' }}"
                       title="Analisis AI & Model">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                        </svg>
                        <span class="absolute left-16 px-2.5 py-1 bg-[#0F2A1D] text-white text-xs font-semibold rounded-lg shadow-lg opacity-0 pointer-events-none group-hover:opacity-100 transition-opacity whitespace-nowrap z-50 border border-[#AEC3B0]/20">Model AI & Kerawanan</span>
                    </a>

                    <!-- BPBD: Operator Desa -->
                    <a href="{{ route('bpbd.operator') }}" 
                       class="w-12 h-12 rounded-2xl flex items-center justify-center transition-all group relative {{ request()->routeIs('bpbd.operator') ? 'bg-[#375534] text-[#E3EED4] shadow-md ring-2 ring-[#AEC3B0]/40' : 'text-[#AEC3B0] hover:text-white hover:bg-white/10' }}"
                       title="Akun Operator Desa">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                        </svg>
                        <span class="absolute left-16 px-2.5 py-1 bg-[#0F2A1D] text-white text-xs font-semibold rounded-lg shadow-lg opacity-0 pointer-events-none group-hover:opacity-100 transition-opacity whitespace-nowrap z-50 border border-[#AEC3B0]/20">Operator Desa</span>
                    </a>

                    <!-- BPBD: Audit Log -->
                    <a href="{{ route('bpbd.audit-log') }}" 
                       class="w-12 h-12 rounded-2xl flex items-center justify-center transition-all group relative {{ request()->routeIs('bpbd.audit-log') ? 'bg-[#375534] text-[#E3EED4] shadow-md ring-2 ring-[#AEC3B0]/40' : 'text-[#AEC3B0] hover:text-white hover:bg-white/10' }}"
                       title="Audit Log">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span class="absolute left-16 px-2.5 py-1 bg-[#0F2A1D] text-white text-xs font-semibold rounded-lg shadow-lg opacity-0 pointer-events-none group-hover:opacity-100 transition-opacity whitespace-nowrap z-50 border border-[#AEC3B0]/20">Audit Log</span>
                    </a>
                @endif
            @endauth
        </nav>

        <!-- Profil & Logout Bawah (Sesuai Gambar 4) -->
        <div class="flex flex-col items-center gap-2 pt-2 border-t border-[#AEC3B0]/20 w-full">
            @auth
                <!-- User Avatar Pill -->
                <div class="w-11 h-11 rounded-full bg-[#375534] border border-[#AEC3B0]/40 flex items-center justify-center text-xs font-bold text-[#E3EED4] shadow-sm relative group cursor-pointer"
                     title="{{ auth()->user()->name }}">
                    {{ strtoupper(substr(auth()->user()->name, 0, 2)) }}
                    <span class="absolute left-16 px-2.5 py-1 bg-[#0F2A1D] text-white text-xs font-semibold rounded-lg shadow-lg opacity-0 pointer-events-none group-hover:opacity-100 transition-opacity whitespace-nowrap z-50 border border-[#AEC3B0]/20">
                        {{ auth()->user()->name }} ({{ ucfirst(auth()->user()->role) }})
                    </span>
                </div>

                <!-- Tombol Logout -->
                <form method="POST" action="{{ route('logout') }}" class="w-full">
                    @csrf
                    <button type="submit" 
                            class="w-full h-10 rounded-xl flex items-center justify-center text-[#AEC3B0] hover:text-red-400 hover:bg-red-950/30 transition-colors group relative"
                            title="Keluar">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                        </svg>
                        <span class="absolute left-16 px-2.5 py-1 bg-[#0F2A1D] text-white text-xs font-semibold rounded-lg shadow-lg opacity-0 pointer-events-none group-hover:opacity-100 transition-opacity whitespace-nowrap z-50 border border-[#AEC3B0]/20">Keluar</span>
                    </button>
                </form>
            @else
                <a href="{{ route('login') }}" 
                   class="w-11 h-11 rounded-2xl bg-[#375534] hover:bg-[#6B9071] text-[#E3EED4] flex items-center justify-center transition-colors shadow-sm group relative"
                   title="Masuk Akun">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/>
                    </svg>
                    <span class="absolute left-16 px-2.5 py-1 bg-[#0F2A1D] text-white text-xs font-semibold rounded-lg shadow-lg opacity-0 pointer-events-none group-hover:opacity-100 transition-opacity whitespace-nowrap z-50 border border-[#AEC3B0]/20">Masuk Akun</span>
                </a>
            @endauth
        </div>
    </aside>

    <!-- HEADER MOBILE (Hanya tampil di HP) -->
    <header class="md:hidden bg-white border border-[#AEC3B0]/40 rounded-2xl p-3.5 flex items-center justify-between shadow-sm">
        <a href="{{ route('public.map') }}" class="flex items-center gap-2.5 font-extrabold text-base text-[#0F2A1D]">
            <img src="{{ asset('images/logo.png') }}" alt="Logo JageSambas" class="h-9 w-9 object-contain">
            <span>JageSambas</span>
        </a>
        <div class="flex items-center gap-2">
            @auth
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="px-3 py-1.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-700 bg-slate-50">Keluar</button>
                </form>
            @else
                <a href="{{ route('login') }}" class="px-3.5 py-1.5 rounded-xl bg-[#0F2A1D] text-[#E3EED4] text-xs font-bold">Masuk</a>
            @endauth
        </div>
    </header>

    <!-- AREA KONTEN UTAMA (60% WARNA PUTIH, ELEGAN, BERNAPAS LEGA) -->
    <div class="flex-1 flex flex-col min-w-0 space-y-4">
        
        <!-- Notifikasi Toast -->
        @if(session('success'))
            <div class="rounded-2xl bg-[#E3EED4] border border-[#AEC3B0] text-[#0F2A1D] px-4 py-3 text-sm font-semibold shadow-sm flex items-center justify-between">
                <span>{{ session('success') }}</span>
                <button onclick="this.parentElement.remove()" class="text-[#375534] hover:text-black font-bold">&times;</button>
            </div>
        @endif

        @if($errors->any())
            <div class="rounded-2xl bg-red-50 border border-red-200 text-red-800 px-4 py-3 text-sm shadow-sm">
                <ul class="list-disc pl-5 space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </div>

    @stack('scripts')
</body>
</html>
