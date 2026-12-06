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
                        },
                        ocean: {
                            900: '#0B263D', // Midnight Blue
                            700: '#1E6A88', // Steel Blue
                            500: '#37CACF', // Turquoise
                            300: '#88E2DD', // Seafoam
                            100: '#DEF0F2', // Ice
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
        /* Transisi halus sidebar & Dimensi Presisi Sesuai Permintaan Kak Dea */
        #main-sidebar {
            transition: width 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            height: calc(100vh - 24px) !important;
            border-radius: 16px !important;
        }
        #main-sidebar.is-expanded {
            width: 240px !important;
        }
        #main-sidebar.is-collapsed {
            width: 72px !important;
        }
        .sidebar-text {
            transition: opacity 0.2s ease, transform 0.2s ease;
        }
        #main-sidebar.is-collapsed .sidebar-text {
            display: none;
            opacity: 0;
            transform: translateX(-8px);
        }
        #main-sidebar.is-expanded .sidebar-text {
            display: block;
            opacity: 1;
            transform: translateX(0);
        }

        /* Saat collapsed (72px), kotak item menu rata tengah simetris 44px x 44px */
        #main-sidebar.is-collapsed .sidebar-nav-item {
            width: 44px !important;
            height: 44px !important;
            padding: 0 !important;
            margin-left: auto !important;
            margin-right: auto !important;
            justify-content: center !important;
            border-radius: 12px !important;
        }
        #main-sidebar.is-collapsed .sidebar-icon-box {
            width: 44px !important;
            height: 44px !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
        }

        /* Saat expanded (240px), item menu melebar w-full */
        #main-sidebar.is-expanded .sidebar-nav-item {
            width: 100% !important;
            padding: 0.5rem 0.75rem !important;
            border-radius: 12px !important;
            justify-content: flex-start !important;
            gap: 0.75rem !important;
        }

        /* Animasi Glow */
        .glow-hover {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .glow-hover:hover {
            box-shadow: 0 0 16px rgba(227, 238, 212, 0.35);
            transform: scale(1.02);
        }
        .active-glow {
            box-shadow: 0 0 14px rgba(107, 144, 113, 0.4);
        }

        /* Pop-up kecil khusus saat sidebar collapsed (hanya icon saja) */
        .sidebar-popup {
            display: none;
        }
        #main-sidebar.is-collapsed .group:hover .sidebar-popup,
        #main-sidebar.is-collapsed .group:focus .sidebar-popup,
        #main-sidebar.is-collapsed .group.popup-active .sidebar-popup {
            display: flex;
            align-items: center;
            position: absolute;
            left: 100%;
            top: 50%;
            transform: translateY(-50%);
            margin-left: 0.75rem;
            z-index: 9999;
            white-space: nowrap;
            animation: popupSlideIn 0.2s cubic-bezier(0.16, 1, 0.3, 1) forwards;
            pointer-events: none;
        }
        /* Saat sidebar expanded (ada tulisannya), pop-up TIDAK muncul sama sekali, dan hover glow tetap seperti biasa */
        #main-sidebar.is-expanded .sidebar-popup {
            display: none !important;
        }

        @keyframes popupSlideIn {
            from {
                opacity: 0;
                transform: translateY(-50%) translateX(-6px) scale(0.95);
            }
            to {
                opacity: 1;
                transform: translateY(-50%) translateX(0) scale(1);
            }
        }

        /* ======================================================== */
        /* PALET WARNA KHUSUS PENGGUNA GUEST (OCEAN: MIDNIGHT BLUE, STEEL BLUE, TURQUOISE, SEAFOAM, ICE) */
        /* ======================================================== */
        body.guest-mode {
            background-color: #F4F9FA !important;
            color: #0B263D !important;
        }

        /* Card Backgrounds & Borders */
        body.guest-mode .bg-white {
            background-color: #FFFFFF !important;
            border-color: #DEF0F2 !important;
        }
        body.guest-mode .border-\[\#AEC3B0\]\/40,
        body.guest-mode .border-\[\#AEC3B0\]\/60,
        body.guest-mode .border-\[\#AEC3B0\]\/30,
        body.guest-mode .border-\[\#AEC3B0\]\/20,
        body.guest-mode .border-\[\#AEC3B0\],
        body.guest-mode .border-\[\#C6B7A2\] {
            border-color: #DEF0F2 !important;
        }

        /* Text Accents Khusus Guest */
        body.guest-mode .text-\[\#0F2A1D\],
        body.guest-mode .text-\[\#531B24\] {
            color: #0B263D !important;
        }
        body.guest-mode .text-\[\#375534\],
        body.guest-mode .text-\[\#6A2931\] {
            color: #1E6A88 !important;
        }
        body.guest-mode .text-\[\#6B9071\],
        body.guest-mode .text-\[\#8C535B\] {
            color: #37CACF !important;
        }

        /* Surface Backgrounds Khusus Guest */
        body.guest-mode .bg-\[\#E3EED4\],
        body.guest-mode .bg-\[\#E7D8C3\] {
            background: linear-gradient(135deg, #DEF0F2 0%, #88E2DD 100%) !important;
            color: #0B263D !important;
        }
        body.guest-mode .bg-\[\#F8FAF9\],
        body.guest-mode .bg-\[\#FAF6F0\] {
            background-color: #F4F9FA !important;
        }
        body.guest-mode .bg-\[\#0F2A1D\],
        body.guest-mode .bg-\[\#531B24\] {
            background: #1E6A88 !important;
            color: #DEF0F2 !important;
        }
        body.guest-mode .hover\:bg-\[\#375534\]:hover,
        body.guest-mode .hover\:bg-\[\#6A2931\]:hover {
            background: #0B263D !important;
        }

        /* Gradient Grids & Popups Khusus Guest */
        body.guest-mode .from-\[\#0F2A1D\] {
            --tw-gradient-from: #0B263D var(--tw-gradient-from-position) !important;
        }
        body.guest-mode .to-\[\#375534\] {
            --tw-gradient-to: #1E6A88 var(--tw-gradient-to-position) !important;
        }
        body.guest-mode .maplibregl-popup-content {
            border: 1px solid #88E2DD !important;
            box-shadow: 0 10px 25px -5px rgba(11, 38, 61, 0.15) !important;
        }
        body.guest-mode .maplibregl-ctrl-group {
            border: 1px solid rgba(136, 226, 221, 0.8) !important;
        }
        /* ======================================================== */
        /* PALET WARNA KHUSUS PENGGUNA OPERATOR DESA (60% DR. WHITE, COLD BLUE, LAGUNA & DARK KNIGHT) */
        /* ======================================================== */
        body.operator-mode {
            background-color: #F9FAFB !important;
            background-image: linear-gradient(180deg, #F9FAFB 0%, #EEF2F6 100%) !important;
            background-attachment: fixed !important;
            color: #1A1D2E !important;
        }
        body.operator-mode .bg-white {
            background-color: #FFFFFF !important;
            border-color: #E2E8F0 !important;
        }

        /* ======================================================== */
        /* PALET WARNA KHUSUS PENGGUNA ADMIN BPBD (НЕБО / SKY BLUE) */
        /* ======================================================== */
        body.admin-mode {
            background-color: #F0F8FC !important;
            background-image: linear-gradient(180deg, #F0F8FC 0%, #E1F2FA 100%) !important;
            background-attachment: fixed !important;
            color: #04202E !important;
        }
        body.admin-mode .bg-white {
            background-color: #FFFFFF !important;
            border-color: #C8E4F2 !important;
        }
        body.admin-mode .border-\[\#AEC3B0\]\/40,
        body.admin-mode .border-\[\#AEC3B0\]\/60,
        body.admin-mode .border-\[\#AEC3B0\]\/30,
        body.admin-mode .border-\[\#AEC3B0\]\/20,
        body.admin-mode .border-\[\#AEC3B0\],
        body.admin-mode .border-\[\#C6B7A2\] {
            border-color: #C8E4F2 !important;
        }
        body.admin-mode .text-\[\#0F2A1D\] {
            color: #04202E !important;
        }
        body.admin-mode .text-\[\#375534\] {
            color: #0A3C55 !important;
        }
        body.admin-mode .text-\[\#6B9071\] {
            color: #1786B4 !important;
        }
        body.admin-mode .bg-\[\#E3EED4\] {
            background: #E1F2FA !important;
            color: #0F5E83 !important;
        }
        body.admin-mode .bg-\[\#F8FAF9\] {
            background-color: #F0F8FC !important;
        }
        body.admin-mode .bg-\[\#0F2A1D\] {
            background: #1786B4 !important;
            color: #FFFFFF !important;
        }
        body.admin-mode .hover\:bg-\[\#375534\]:hover {
            background: #0A3C55 !important;
        }
        @media print {
            #main-sidebar, nav, header:not(.print-header), button, .no-print {
                display: none !important;
            }
            body {
                background: white !important;
                color: black !important;
                padding: 0 !important;
                margin: 0 !important;
            }
            main {
                padding: 0 !important;
                margin: 0 !important;
                width: 100% !important;
            }
        }
    </style>
    @stack('head')
</head>
<body class="{{ auth()->check() ? (auth()->user()->isOperatorDesa() ? 'operator-mode bg-[#F9FAFB] text-[#1A1D2E] min-h-screen antialiased flex flex-col md:flex-row p-3 gap-3' : (auth()->user()->isAdminBpbd() ? 'admin-mode bg-[#F0F8FC] text-[#04202E] min-h-screen antialiased flex flex-col md:flex-row p-3 gap-3' : 'bg-[#F8FAF9] text-[#0F2A1D] min-h-screen antialiased flex flex-col md:flex-row p-3 gap-3')) : 'guest-mode bg-[#F4F9FA] text-[#0B263D] min-h-screen antialiased flex flex-col' }}">

    @guest
    <!-- ======================================================== -->
    <!-- TOP NAVIGATION BAR PENUH KHUSUS MODE GUEST (OCEAN PALETTE) -->
    <!-- ======================================================== -->
    <header class="w-full sticky top-0 z-50 shadow-md border-b border-[#88E2DD]/30" style="background: linear-gradient(135deg, #0B263D 0%, #1E6A88 100%);">
        <div class="w-full px-4 md:px-6 h-16 flex items-center justify-between gap-4">
            
            <!-- Sisi Kiri: Logo JageSambas + Subjudul -->
            <a href="{{ route('public.map') }}" class="flex items-center gap-3 shrink-0 group outline-none">
                <div class="w-10 h-10 rounded-xl bg-white p-1.5 flex items-center justify-center border border-white/60 shadow-sm transition-transform duration-200 group-hover:scale-105">
                    <img src="{{ asset('images/logo.png') }}" alt="Logo JageSambas" class="w-full h-full object-contain">
                </div>
                <div>
                    <h1 class="text-sm md:text-base font-extrabold text-[#DEF0F2] leading-tight tracking-tight">JageSambas</h1>
                    <p class="text-[10px] md:text-[11px] text-[#88E2DD] font-semibold leading-none mt-0.5">Portal Siaga Banjir Sambas</p>
                </div>
            </a>

            <!-- Sisi Tengah (Desktop - Menu Publik Terbatas) -->
            <nav class="hidden md:flex items-center gap-1.5 font-bold text-xs">
                <!-- 1. Peta Kerawanan (Aktif) -->
                <a href="{{ route('public.map') }}" 
                   class="px-3.5 py-2 rounded-xl transition-all flex items-center gap-2 {{ request()->routeIs('public.map') ? 'bg-[#1E6A88] text-white shadow-xs font-black ring-1 ring-[#88E2DD]/60' : 'text-[#DEF0F2]/90 hover:bg-white/10 hover:text-white' }}">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                    </svg>
                    <span>Peta Kerawanan</span>
                </a>

                <!-- 2. Info Posko & Evakuasi -->
                <a href="{{ route('posko.index') }}" 
                   class="px-3.5 py-2 rounded-xl transition-all flex items-center gap-2 {{ request()->routeIs('posko.index') ? 'bg-[#1E6A88] text-white shadow-xs font-black ring-1 ring-[#88E2DD]/60' : 'text-[#DEF0F2]/90 hover:bg-white/10 hover:text-white' }}">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                    </svg>
                    <span>Info Posko & Evakuasi</span>
                </a>

                <!-- 3. Panduan Siaga Banjir -->
                <a href="{{ route('panduan.index') }}" 
                   class="px-3.5 py-2 rounded-xl transition-all flex items-center gap-2 {{ request()->routeIs('panduan.index') ? 'bg-[#1E6A88] text-white shadow-xs font-black ring-1 ring-[#88E2DD]/60' : 'text-[#DEF0F2]/90 hover:bg-white/10 hover:text-white' }}">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                    </svg>
                    <span>Panduan Siaga Banjir</span>
                </a>
            </nav>

            <!-- Sisi Kanan: Tombol CTA "+ Lapor Banjir" & "Masuk" / "Daftar" -->
            <div class="flex items-center gap-2 sm:gap-2.5 shrink-0">
                <!-- CTA "+ Lapor Banjir" -->
                <button type="button" 
                        onclick="bukaModalGuest()" 
                        class="hidden sm:inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#1E6A88] hover:bg-[#0B263D] text-[#DEF0F2] font-black text-xs shadow-sm transition-all cursor-pointer border border-[#88E2DD]/40">
                    <svg class="w-4 h-4 text-[#DEF0F2]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>+ Lapor Banjir</span>
                </button>

                <!-- Tombol Masuk -->
                <a href="{{ route('login') }}" 
                   class="px-3.5 py-2 rounded-xl bg-[#1E6A88] hover:bg-[#0B263D] text-[#DEF0F2] text-xs font-extrabold transition-all border border-[#88E2DD]/40">
                    Masuk
                </a>

                <!-- Tombol Daftar -->
                <a href="{{ route('register') }}" 
                   class="hidden sm:inline-block px-3.5 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-[#DEF0F2] border border-white/20 text-xs font-bold transition-all">
                    Daftar
                </a>
            </div>

        </div>
    </header>
    @endguest

    @auth
    <!-- SIDEBAR MENGAMBANG PRESISI DESKTOP (KHUSUS WARGA / ADMIN LOGIN) -->
    <aside id="main-sidebar" 
           class="relative is-collapsed hidden md:flex flex-col text-white py-4 px-2.5 shadow-xl shrink-0 sticky top-3 z-40 select-none overflow-visible no-print"
           @if(auth()->user()->isOperatorDesa()) 
               style="background: linear-gradient(180deg, #1A1D2E 0%, #111320 100%); border: 1px solid rgba(125, 226, 223, 0.2);" 
           @elseif(auth()->user()->isAdminBpbd())
               style="background: linear-gradient(180deg, #04202E 0%, #0A3C55 100%); border: 1px solid rgba(79, 179, 218, 0.25);"
           @else
               style="background-color: #0F2A1D;"
           @endif>
        
        <!-- Tombol Toggle Collapse (< / >) Menempel Tepat di Garis Tepi Kanan Sidebar (-right-3.5 top-6, Ukuran 28px x 28px) -->
        <button type="button" 
                onclick="toggleSidebar()"
                class="absolute -right-3.5 top-6 w-7 h-7 rounded-full {{ auth()->user()->isOperatorDesa() ? 'bg-[#1A1D2E] hover:bg-[#35ACBE] border border-[#7DE2DF]/40 text-[#F9FAFB]' : (auth()->user()->isAdminBpbd() ? 'bg-[#04202E] hover:bg-[#1786B4] border border-[#4FB3DA]/40 text-[#E1F2FA]' : 'bg-[#0F2A1D] hover:bg-[#375534] border border-[#AEC3B0]/60 text-[#E3EED4]') }} flex items-center justify-center transition-all duration-200 hover:scale-110 shadow-md z-50 cursor-pointer outline-none no-print"
                title="Buka / Tutup Sidebar">
            <svg id="toggle-icon" class="w-3.5 h-3.5 transition-transform duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/>
            </svg>
        </button>

        <!-- BAGIAN ATAS: LOGO -->
        <div class="flex flex-col gap-2">
            <div class="flex items-center gap-2.5 px-1 overflow-hidden">
                <a href="{{ route('public.map') }}" class="flex items-center gap-2.5 overflow-hidden shrink-0 group outline-none">
                    <!-- Logo dengan Background Putih Bersih & Animasi Glow -->
                    <div class="w-10 h-10 rounded-xl {{ auth()->user()->isOperatorDesa() ? 'bg-white border border-[#7DE2DF]/50 shadow-md' : (auth()->user()->isAdminBpbd() ? 'bg-white border border-[#4FB3DA]/50 shadow-md' : 'bg-[#E3EED4] border border-[#AEC3B0]/60') }} p-1.5 flex items-center justify-center transition-all duration-300 group-hover:scale-105 group-hover:shadow-[0_0_18px_rgba(79,179,218,0.5)] shadow-sm shrink-0">
                        <img src="{{ asset('images/logo.png') }}" alt="Logo JageSambas" class="w-full h-full object-contain">
                    </div>
                    <!-- Teks Judul (Muncul Saat Melebar) -->
                    <div class="sidebar-text whitespace-nowrap overflow-hidden">
                        <h2 class="font-extrabold text-sm {{ auth()->user()->isOperatorDesa() ? 'text-[#F9FAFB]' : (auth()->user()->isAdminBpbd() ? 'text-[#E1F2FA]' : 'text-[#E3EED4]') }} leading-tight tracking-tight">JageSambas</h2>
                        <p class="text-[10px] {{ auth()->user()->isOperatorDesa() ? 'text-[#7DE2DF]' : (auth()->user()->isAdminBpbd() ? 'text-[#4FB3DA]' : 'text-[#AEC3B0]') }} font-medium">Siaga Banjir Sambas</p>
                    </div>
                </a>
            </div>

            <div class="w-full h-px {{ auth()->user()->isOperatorDesa() ? 'bg-[#7DE2DF]/20' : (auth()->user()->isAdminBpbd() ? 'bg-[#4FB3DA]/20' : 'bg-[#AEC3B0]/20') }} my-1"></div>
        </div>

        <!-- BAGIAN FITUR/NAVIGASI BERDASARKAN ROLE PENGGUNA -->
        <nav class="flex flex-col gap-2 w-full mt-2 overflow-visible relative">
            
            @if(auth()->user()->isWarga())
                <!-- ======================================================== -->
                <!-- 1. SUSUNAN MENU KHUSUS WARGA (TERISOLASI & TIDAK BERUBAH)-->
                <!-- ======================================================== -->
                <!-- 1. Peta Kerawanan (Aktif) -->
                <a href="{{ route('public.map') }}" 
                   class="sidebar-nav-item relative flex items-center glow-hover group {{ request()->routeIs('public.map') ? 'bg-[#375534] text-[#E3EED4] ring-1 ring-[#AEC3B0]/60 active-glow font-bold' : 'text-[#AEC3B0] hover:text-white hover:bg-white/10' }}"
                   title="Peta Kerawanan">
                    <div class="sidebar-icon-box shrink-0">
                        <svg class="w-5 h-5 transition-transform duration-300 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                        </svg>
                    </div>
                    <div class="sidebar-text text-xs whitespace-nowrap overflow-hidden">
                        <span>Peta Kerawanan</span>
                    </div>
                    <div class="sidebar-popup">
                        <div class="bg-[#0F2A1D] text-[#E3EED4] text-xs font-bold px-3 py-1.5 rounded-xl shadow-2xl border border-[#AEC3B0]/50 flex items-center gap-1.5 backdrop-blur-md relative">
                            <span class="absolute -left-1.5 top-1/2 -translate-y-1/2 w-0 h-0 border-solid border-r-[#0F2A1D] border-r-[6px] border-y-transparent border-y-[4px] border-l-0"></span>
                            <span>Peta Kerawanan</span>
                        </div>
                    </div>
                </a>

                <!-- 2. + Lapor Banjir (Fitur Buat Laporan) -->
                <a href="{{ route('warga.lapor') }}" 
                   class="sidebar-nav-item relative flex items-center glow-hover group {{ request()->routeIs('warga.lapor') ? 'bg-[#375534] text-[#E3EED4] ring-1 ring-[#AEC3B0]/60 active-glow font-bold' : 'text-[#AEC3B0] hover:text-white hover:bg-white/10' }}"
                   title="Lapor Banjir">
                    <div class="sidebar-icon-box shrink-0 text-amber-300">
                        <svg class="w-5 h-5 transition-transform duration-300 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                    </div>
                    <div class="sidebar-text text-xs whitespace-nowrap overflow-hidden">
                        <span>+ Lapor Banjir</span>
                    </div>
                    <div class="sidebar-popup">
                        <div class="bg-[#0F2A1D] text-[#E3EED4] text-xs font-bold px-3 py-1.5 rounded-xl shadow-2xl border border-[#AEC3B0]/50 flex items-center gap-1.5 backdrop-blur-md relative">
                            <span class="absolute -left-1.5 top-1/2 -translate-y-1/2 w-0 h-0 border-solid border-r-[#0F2A1D] border-r-[6px] border-y-transparent border-y-[4px] border-l-0"></span>
                            <span>+ Lapor Banjir</span>
                        </div>
                    </div>
                </a>

                <!-- 3. Riwayat Laporan -->
                <a href="{{ route('warga.laporan-saya') }}" 
                   class="sidebar-nav-item relative flex items-center glow-hover group {{ request()->routeIs('warga.laporan-saya') ? 'bg-[#375534] text-[#E3EED4] ring-1 ring-[#AEC3B0]/60 active-glow font-bold' : 'text-[#AEC3B0] hover:text-white hover:bg-white/10' }}"
                   title="Riwayat Laporan">
                    <div class="sidebar-icon-box shrink-0">
                        <svg class="w-5 h-5 transition-transform duration-300 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                        </svg>
                    </div>
                    <div class="sidebar-text text-xs whitespace-nowrap overflow-hidden">
                        <span>Riwayat Laporan</span>
                    </div>
                    <div class="sidebar-popup">
                        <div class="bg-[#0F2A1D] text-[#E3EED4] text-xs font-bold px-3 py-1.5 rounded-xl shadow-2xl border border-[#AEC3B0]/50 flex items-center gap-1.5 backdrop-blur-md relative">
                            <span class="absolute -left-1.5 top-1/2 -translate-y-1/2 w-0 h-0 border-solid border-r-[#0F2A1D] border-r-[6px] border-y-transparent border-y-[4px] border-l-0"></span>
                            <span>Riwayat Laporan</span>
                        </div>
                    </div>
                </a>

                <!-- 4. Info Posko & Evakuasi -->
                <a href="{{ route('posko.index') }}" 
                   class="sidebar-nav-item relative flex items-center glow-hover group {{ request()->routeIs('posko.index') ? 'bg-[#375534] text-[#E3EED4] ring-1 ring-[#AEC3B0]/60 active-glow font-bold' : 'text-[#AEC3B0] hover:text-white hover:bg-white/10' }}"
                   title="Info Posko & Evakuasi">
                    <div class="sidebar-icon-box shrink-0">
                        <svg class="w-5 h-5 transition-transform duration-300 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                        </svg>
                    </div>
                    <div class="sidebar-text text-xs whitespace-nowrap overflow-hidden">
                        <span>Info Posko & Evakuasi</span>
                    </div>
                    <div class="sidebar-popup">
                        <div class="bg-[#0F2A1D] text-[#E3EED4] text-xs font-bold px-3 py-1.5 rounded-xl shadow-2xl border border-[#AEC3B0]/50 flex items-center gap-1.5 backdrop-blur-md relative">
                            <span class="absolute -left-1.5 top-1/2 -translate-y-1/2 w-0 h-0 border-solid border-r-[#0F2A1D] border-r-[6px] border-y-transparent border-y-[4px] border-l-0"></span>
                            <span>Info Posko & Evakuasi</span>
                        </div>
                    </div>
                </a>

                <!-- 5. Panduan Siaga Banjir -->
                <a href="{{ route('panduan.index') }}" 
                   class="sidebar-nav-item relative flex items-center glow-hover group {{ request()->routeIs('panduan.index') ? 'bg-[#375534] text-[#E3EED4] ring-1 ring-[#AEC3B0]/60 active-glow font-bold' : 'text-[#AEC3B0] hover:text-white hover:bg-white/10' }}"
                   title="Panduan Siaga Banjir">
                    <div class="sidebar-icon-box shrink-0">
                        <svg class="w-5 h-5 transition-transform duration-300 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                        </svg>
                    </div>
                    <div class="sidebar-text text-xs whitespace-nowrap overflow-hidden">
                        <span>Panduan Siaga Banjir</span>
                    </div>
                    <div class="sidebar-popup">
                        <div class="bg-[#0F2A1D] text-[#E3EED4] text-xs font-bold px-3 py-1.5 rounded-xl shadow-2xl border border-[#AEC3B0]/50 flex items-center gap-1.5 backdrop-blur-md relative">
                            <span class="absolute -left-1.5 top-1/2 -translate-y-1/2 w-0 h-0 border-solid border-r-[#0F2A1D] border-r-[6px] border-y-transparent border-y-[4px] border-l-0"></span>
                            <span>Panduan Siaga Banjir</span>
                        </div>
                    </div>
                </a>

            @elseif(auth()->user()->isOperatorDesa())
                <!-- ======================================================== -->
                <!-- 2. SUSUNAN MENU KHUSUS OPERATOR DESA (FOKUS VERIFIKASI) -->
                <!-- ======================================================== -->
                <!-- 1. Peta & Pantauan Desa -->
                <a href="{{ route('desa.dashboard') }}" 
                   class="sidebar-nav-item relative flex items-center glow-hover group {{ request()->routeIs('desa.dashboard') ? 'bg-gradient-to-r from-[#35ACBE] to-[#258B9B] text-white ring-1 ring-[#7DE2DF]/50 active-glow font-bold shadow-md' : 'text-slate-300 hover:text-white hover:bg-white/10' }}"
                   title="Peta & Pantauan Desa">
                    <div class="sidebar-icon-box shrink-0">
                        <svg class="w-5 h-5 transition-transform duration-300 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                        </svg>
                    </div>
                    <div class="sidebar-text text-xs whitespace-nowrap overflow-hidden">
                        <span>Peta &amp; Pantauan Desa</span>
                    </div>
                    <div class="sidebar-popup">
                        <div class="bg-[#1A1D2E] text-[#F9FAFB] text-xs font-bold px-3 py-1.5 rounded-xl shadow-2xl border border-[#7DE2DF]/40 relative">
                            <span class="absolute -left-1.5 top-1/2 -translate-y-1/2 w-0 h-0 border-solid border-r-[#1A1D2E] border-r-[6px] border-y-transparent border-y-[4px] border-l-0"></span>
                            <span>Peta &amp; Pantauan Desa</span>
                        </div>
                    </div>
                </a>

                <!-- 2. Verifikasi Laporan Masuk -->
                <a href="{{ route('desa.verifikasi') }}" 
                   class="sidebar-nav-item relative flex items-center glow-hover group {{ request()->routeIs('desa.verifikasi') ? 'bg-gradient-to-r from-[#35ACBE] to-[#258B9B] text-white ring-1 ring-[#7DE2DF]/50 active-glow font-bold shadow-md' : 'text-slate-300 hover:text-white hover:bg-white/10' }}"
                   title="Verifikasi Laporan Masuk">
                    <div class="sidebar-icon-box shrink-0 text-[#7DE2DF]">
                        <svg class="w-5 h-5 transition-transform duration-300 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <div class="sidebar-text text-xs whitespace-nowrap overflow-hidden">
                        <span>Verifikasi Laporan</span>
                    </div>
                    <div class="sidebar-popup">
                        <div class="bg-[#1A1D2E] text-[#F9FAFB] text-xs font-bold px-3 py-1.5 rounded-xl shadow-2xl border border-[#7DE2DF]/40 relative">
                            <span class="absolute -left-1.5 top-1/2 -translate-y-1/2 w-0 h-0 border-solid border-r-[#1A1D2E] border-r-[6px] border-y-transparent border-y-[4px] border-l-0"></span>
                            <span>Verifikasi Laporan</span>
                        </div>
                    </div>
                </a>

                <!-- 3. Kelola Posko Desa -->
                <a href="{{ route('desa.posko') }}" 
                   class="sidebar-nav-item relative flex items-center glow-hover group {{ request()->routeIs('desa.posko') ? 'bg-gradient-to-r from-[#35ACBE] to-[#258B9B] text-white ring-1 ring-[#7DE2DF]/50 active-glow font-bold shadow-md' : 'text-slate-300 hover:text-white hover:bg-white/10' }}"
                   title="Kelola Posko Desa">
                    <div class="sidebar-icon-box shrink-0">
                        <svg class="w-5 h-5 transition-transform duration-300 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                        </svg>
                    </div>
                    <div class="sidebar-text text-xs whitespace-nowrap overflow-hidden">
                        <span>Kelola Posko</span>
                    </div>
                    <div class="sidebar-popup">
                        <div class="bg-[#1A1D2E] text-[#F9FAFB] text-xs font-bold px-3 py-1.5 rounded-xl shadow-2xl border border-[#7DE2DF]/40 relative">
                            <span class="absolute -left-1.5 top-1/2 -translate-y-1/2 w-0 h-0 border-solid border-r-[#1A1D2E] border-r-[6px] border-y-transparent border-y-[4px] border-l-0"></span>
                            <span>Kelola Posko</span>
                        </div>
                    </div>
                </a>

                <!-- 4. Riwayat & Rekap Laporan -->
                <a href="{{ route('desa.rekap') }}" 
                   class="sidebar-nav-item relative flex items-center glow-hover group {{ request()->routeIs('desa.rekap') ? 'bg-gradient-to-r from-[#35ACBE] to-[#258B9B] text-white ring-1 ring-[#7DE2DF]/50 active-glow font-bold shadow-md' : 'text-slate-300 hover:text-white hover:bg-white/10' }}"
                   title="Riwayat & Rekap Laporan">
                    <div class="sidebar-icon-box shrink-0">
                        <svg class="w-5 h-5 transition-transform duration-300 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                    </div>
                    <div class="sidebar-text text-xs whitespace-nowrap overflow-hidden">
                        <span>Riwayat &amp; Rekap</span>
                    </div>
                    <div class="sidebar-popup">
                        <div class="bg-[#1A1D2E] text-[#F9FAFB] text-xs font-bold px-3 py-1.5 rounded-xl shadow-2xl border border-[#7DE2DF]/40 relative">
                            <span class="absolute -left-1.5 top-1/2 -translate-y-1/2 w-0 h-0 border-solid border-r-[#1A1D2E] border-r-[6px] border-y-transparent border-y-[4px] border-l-0"></span>
                            <span>Riwayat &amp; Rekap</span>
                        </div>
                    </div>
                </a>

            @elseif(auth()->user()->isAdminBpbd() || auth()->user()->role === 'admin')
                <!-- ======================================================== -->
                <!-- 3. SUSUNAN MENU KHUSUS ADMIN KABUPATEN (PUSDALOPS BPBD) -->
                <!-- ======================================================== -->
                <!-- 1. Dashboard Kabupaten -->
                <a href="{{ route('bpbd.dashboard') }}" 
                   class="sidebar-nav-item relative flex items-center glow-hover group {{ request()->routeIs('bpbd.dashboard') ? 'bg-gradient-to-r from-[#1786B4] to-[#0F5E83] text-white ring-1 ring-[#4FB3DA]/60 active-glow font-bold shadow-md' : 'text-[#98D5EE] hover:text-white hover:bg-white/10' }}"
                   title="Dashboard Kabupaten">
                    <div class="sidebar-icon-box shrink-0">
                        <svg class="w-5 h-5 transition-transform duration-300 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                        </svg>
                    </div>
                    <div class="sidebar-text text-xs whitespace-nowrap overflow-hidden">
                        <span>Dashboard Kabupaten</span>
                    </div>
                    <div class="sidebar-popup">
                        <div class="bg-[#04202E] text-[#E1F2FA] text-xs font-bold px-3 py-1.5 rounded-xl shadow-2xl border border-[#4FB3DA]/50 relative">
                            <span class="absolute -left-1.5 top-1/2 -translate-y-1/2 w-0 h-0 border-solid border-r-[#04202E] border-r-[6px] border-y-transparent border-y-[4px] border-l-0"></span>
                            <span>Dashboard Kabupaten</span>
                        </div>
                    </div>
                </a>

                <!-- 2. Peta Sebaran Kabupaten -->
                <a href="{{ route('bpbd.peta') }}" 
                   class="sidebar-nav-item relative flex items-center glow-hover group {{ request()->routeIs('bpbd.peta') ? 'bg-gradient-to-r from-[#1786B4] to-[#0F5E83] text-white ring-1 ring-[#4FB3DA]/60 active-glow font-bold shadow-md' : 'text-[#98D5EE] hover:text-white hover:bg-white/10' }}"
                   title="Peta Sebaran Kabupaten">
                    <div class="sidebar-icon-box shrink-0">
                        <svg class="w-5 h-5 transition-transform duration-300 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                        </svg>
                    </div>
                    <div class="sidebar-text text-xs whitespace-nowrap overflow-hidden">
                        <span>Peta Sebaran</span>
                    </div>
                    <div class="sidebar-popup">
                        <div class="bg-[#04202E] text-[#E1F2FA] text-xs font-bold px-3 py-1.5 rounded-xl shadow-2xl border border-[#4FB3DA]/50 relative">
                            <span class="absolute -left-1.5 top-1/2 -translate-y-1/2 w-0 h-0 border-solid border-r-[#04202E] border-r-[6px] border-y-transparent border-y-[4px] border-l-0"></span>
                            <span>Peta Sebaran</span>
                        </div>
                    </div>
                </a>

                <!-- 3. Semua Laporan Banjir -->
                <a href="{{ route('bpbd.laporan') }}" 
                   class="sidebar-nav-item relative flex items-center glow-hover group {{ request()->routeIs('bpbd.laporan') ? 'bg-gradient-to-r from-[#1786B4] to-[#0F5E83] text-white ring-1 ring-[#4FB3DA]/60 active-glow font-bold shadow-md' : 'text-[#98D5EE] hover:text-white hover:bg-white/10' }}"
                   title="Semua Laporan Banjir">
                    <div class="sidebar-icon-box shrink-0">
                        <svg class="w-5 h-5 transition-transform duration-300 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                        </svg>
                    </div>
                    <div class="sidebar-text text-xs whitespace-nowrap overflow-hidden">
                        <span>Semua Laporan</span>
                    </div>
                    <div class="sidebar-popup">
                        <div class="bg-[#04202E] text-[#E1F2FA] text-xs font-bold px-3 py-1.5 rounded-xl shadow-2xl border border-[#4FB3DA]/50 relative">
                            <span class="absolute -left-1.5 top-1/2 -translate-y-1/2 w-0 h-0 border-solid border-r-[#04202E] border-r-[6px] border-y-transparent border-y-[4px] border-l-0"></span>
                            <span>Semua Laporan</span>
                        </div>
                    </div>
                </a>

                <!-- 4. Data Posko & Wilayah -->
                <a href="{{ route('bpbd.posko') }}" 
                   class="sidebar-nav-item relative flex items-center glow-hover group {{ request()->routeIs('bpbd.posko') ? 'bg-gradient-to-r from-[#1786B4] to-[#0F5E83] text-white ring-1 ring-[#4FB3DA]/60 active-glow font-bold shadow-md' : 'text-[#98D5EE] hover:text-white hover:bg-white/10' }}"
                   title="Data Posko & Wilayah">
                    <div class="sidebar-icon-box shrink-0">
                        <svg class="w-5 h-5 transition-transform duration-300 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                        </svg>
                    </div>
                    <div class="sidebar-text text-xs whitespace-nowrap overflow-hidden">
                        <span>Data Posko</span>
                    </div>
                    <div class="sidebar-popup">
                        <div class="bg-[#04202E] text-[#E1F2FA] text-xs font-bold px-3 py-1.5 rounded-xl shadow-2xl border border-[#4FB3DA]/50 relative">
                            <span class="absolute -left-1.5 top-1/2 -translate-y-1/2 w-0 h-0 border-solid border-r-[#04202E] border-r-[6px] border-y-transparent border-y-[4px] border-l-0"></span>
                            <span>Data Posko</span>
                        </div>
                    </div>
                </a>

                <!-- 5. Manajemen Akun & Operator -->
                <a href="{{ route('bpbd.operator') }}" 
                   class="sidebar-nav-item relative flex items-center glow-hover group {{ request()->routeIs('bpbd.operator') ? 'bg-gradient-to-r from-[#1786B4] to-[#0F5E83] text-white ring-1 ring-[#4FB3DA]/60 active-glow font-bold shadow-md' : 'text-[#98D5EE] hover:text-white hover:bg-white/10' }}"
                   title="Manajemen Akun & Operator">
                    <div class="sidebar-icon-box shrink-0">
                        <svg class="w-5 h-5 transition-transform duration-300 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                        </svg>
                    </div>
                    <div class="sidebar-text text-xs whitespace-nowrap overflow-hidden">
                        <span>Manajemen Operator</span>
                    </div>
                    <div class="sidebar-popup">
                        <div class="bg-[#04202E] text-[#E1F2FA] text-xs font-bold px-3 py-1.5 rounded-xl shadow-2xl border border-[#4FB3DA]/50 relative">
                            <span class="absolute -left-1.5 top-1/2 -translate-y-1/2 w-0 h-0 border-solid border-r-[#04202E] border-r-[6px] border-y-transparent border-y-[4px] border-l-0"></span>
                            <span>Manajemen Operator</span>
                        </div>
                    </div>
                </a>
            @endif
        </nav>

        <!-- BAGIAN BAWAH: STATUS & PROFIL AKUN INTERAKTIF -->
        <div class="mt-auto pt-3 pb-3 border-t {{ auth()->user()->isOperatorDesa() ? 'border-[#7DE2DF]/20' : (auth()->user()->isAdminBpbd() ? 'border-[#4FB3DA]/20' : 'border-[#AEC3B0]/20') }} flex flex-col items-center gap-2 w-full select-none">
            <!-- Profil Card di Sidebar -->
            <div class="w-full flex items-center justify-between p-1.5 rounded-2xl bg-white/5 border border-white/10 hover:border-white/20 transition-all group relative">
                <button type="button" 
                        onclick="openProfileModal()" 
                        class="flex items-center gap-2 overflow-hidden text-left cursor-pointer outline-none flex-1 min-w-0"
                        title="Klik untuk Pengaturan Profil">
                    <div class="w-8 h-8 rounded-xl {{ auth()->user()->isOperatorDesa() ? 'bg-[#35ACBE] text-white' : (auth()->user()->isAdminBpbd() ? 'bg-[#1786B4] text-white' : 'bg-[#E3EED4] text-[#0F2A1D]') }} flex items-center justify-center text-xs font-bold shrink-0 overflow-hidden shadow-xs header-avatar-badge">
                        <img class="w-full h-full object-cover hidden header-avatar-img" src="" alt="PP">
                        <span class="header-avatar-initial">{{ strtoupper(substr(auth()->user()->name, 0, 2)) }}</span>
                    </div>
                    <div class="sidebar-text whitespace-nowrap overflow-hidden">
                        <p class="text-xs font-extrabold text-white truncate max-w-[110px]">{{ auth()->user()->name }}</p>
                        <p class="text-[9px] {{ auth()->user()->isOperatorDesa() ? 'text-[#7DE2DF]' : (auth()->user()->isAdminBpbd() ? 'text-[#4FB3DA]' : 'text-[#AEC3B0]') }} truncate font-semibold uppercase tracking-wider">
                            @if(auth()->user()->isOperatorDesa())
                                Operator Desa
                            @elseif(auth()->user()->isAdminBpbd() || auth()->user()->role === 'admin')
                                Admin BPBD
                            @else
                                Warga
                            @endif
                        </p>
                    </div>
                </button>
                
                <!-- Aksi Cepat: Pengaturan & Logout (Muncul saat Sidebar Expanded) -->
                <div class="sidebar-text flex items-center gap-1 shrink-0">
                    <button type="button" 
                            onclick="openProfileModal()" 
                            class="p-1.5 rounded-lg text-slate-300 hover:text-white hover:bg-white/10 transition-colors cursor-pointer"
                            title="Pengaturan Profil">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                    </button>
                    <form method="POST" action="{{ route('logout') }}" class="inline m-0 p-0">
                        @csrf
                        <button type="submit" 
                                class="p-1.5 rounded-lg text-red-300 hover:text-white hover:bg-red-600/40 transition-colors cursor-pointer"
                                title="Keluar (Logout)">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                            </svg>
                        </button>
                    </form>
                </div>
            </div>

            <!-- Pop-up khusus saat Sidebar Collapsed (Hover pada Profil) -->
            <div class="sidebar-popup">
                <div class="bg-[#0C0C14] text-[#E4E4EC] text-xs font-bold p-3 rounded-2xl shadow-2xl border border-white/20 space-y-2 relative pointer-events-auto">
                    <span class="absolute -left-1.5 top-1/2 -translate-y-1/2 w-0 h-0 border-solid border-r-[#0C0C14] border-r-[6px] border-y-transparent border-y-[4px] border-l-0"></span>
                    <div>
                        <p class="font-extrabold text-white">{{ auth()->user()->name }}</p>
                        <p class="text-[10px] text-slate-400">{{ auth()->user()->email }}</p>
                    </div>
                    <div class="flex items-center gap-2 pt-1 border-t border-white/10 text-xs">
                        <button type="button" onclick="openProfileModal()" class="px-2.5 py-1 rounded-lg bg-white/10 hover:bg-white/20 text-white font-bold cursor-pointer">
                            Pengaturan Profil
                        </button>
                        <form method="POST" action="{{ route('logout') }}" class="inline m-0 p-0">
                            @csrf
                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-red-600 hover:bg-red-700 text-white font-bold cursor-pointer">
                                Logout
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </aside>
    @endauth

    <!-- AREA KONTEN UTAMA: MELEBAR PENUH DI DESKTOP PADA MODE GUEST (TANPA SIDEBAR) -->
    <main class="{{ auth()->check() ? 'flex-1 flex flex-col min-w-0 space-y-4 pb-20 md:pb-0' : 'flex-1 flex flex-col min-w-0 px-3 md:px-5 py-4 space-y-4 pb-20 md:pb-6 w-full' }}">
        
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
    </main>

    <!-- FIXED BOTTOM NAVIGATION BAR KHUSUS MOBILE / HP (Breakpoint < 768px / md) -->
    @auth
        @if(auth()->user()->isWarga())
        <!-- MODE WARGA: PALET DARK FOREST GREEN -->
        <nav class="md:hidden fixed bottom-0 inset-x-0 h-16 bg-[#0F2A1D] border-t border-[#AEC3B0]/30 shadow-2xl z-50 flex items-center justify-around px-2 select-none">
            <!-- 1. Peta -->
            <a href="{{ route('public.map') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ request()->routeIs('public.map') ? 'text-[#E3EED4] font-bold' : 'text-[#AEC3B0] hover:text-[#E3EED4]' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                </svg>
                <span class="text-[10px] mt-0.5">Peta</span>
            </a>

            <!-- 2. + Lapor (Tombol Tengah Menonjol & Terapung) -->
            <a href="{{ route('warga.lapor') }}" 
               class="-mt-5 flex flex-col items-center group relative z-10 px-2">
                <div class="w-12 h-12 rounded-full bg-[#375534] border-2 border-[#E3EED4] text-[#E3EED4] shadow-xl flex items-center justify-center transition-all duration-200 group-hover:scale-105 group-hover:shadow-[0_0_16px_rgba(227,238,212,0.6)] active:scale-95">
                    <svg class="w-6 h-6 text-[#E3EED4]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                    </svg>
                </div>
                <span class="text-[10px] font-extrabold text-[#E3EED4] mt-0.5 tracking-tight">+ Lapor</span>
            </a>

            <!-- 3. Riwayat -->
            <a href="{{ route('warga.laporan-saya') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ request()->routeIs('warga.laporan-saya') ? 'text-[#E3EED4] font-bold' : 'text-[#AEC3B0] hover:text-[#E3EED4]' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                </svg>
                <span class="text-[10px] mt-0.5">Riwayat</span>
            </a>

            <!-- 4. Posko -->
            <a href="{{ route('posko.index') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ request()->routeIs('posko.index') ? 'text-[#E3EED4] font-bold' : 'text-[#AEC3B0] hover:text-[#E3EED4]' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                </svg>
                <span class="text-[10px] mt-0.5">Posko</span>
            </a>
        </nav>
        @elseif(auth()->user()->isOperatorDesa())
        <!-- MODE OPERATOR DESA -->
        <nav class="md:hidden fixed bottom-0 inset-x-0 h-16 border-t border-[#7DE2DF]/30 shadow-2xl z-50 flex items-center justify-around px-2 select-none no-print"
             style="background: linear-gradient(180deg, #1A1D2E 0%, #111320 100%);">
            <!-- 1. Pantauan Desa -->
            <a href="{{ route('desa.dashboard') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ request()->routeIs('desa.dashboard') ? 'text-[#7DE2DF] font-black' : 'text-slate-400 hover:text-white' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                </svg>
                <span class="text-[10px] mt-0.5">Pantauan</span>
            </a>

            <!-- 2. Verifikasi Laporan -->
            <a href="{{ route('desa.verifikasi') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ request()->routeIs('desa.verifikasi') ? 'text-[#7DE2DF] font-black' : 'text-slate-400 hover:text-white' }}">
                <div class="relative">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <span class="text-[10px] mt-0.5">Verifikasi</span>
            </a>

            <!-- 3. Kelola Posko Desa -->
            <a href="{{ route('desa.posko') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ request()->routeIs('desa.posko') ? 'text-[#7DE2DF] font-black' : 'text-slate-400 hover:text-white' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                </svg>
                <span class="text-[10px] mt-0.5">Posko</span>
            </a>

            <!-- 4. Riwayat & Rekap -->
            <a href="{{ route('desa.rekap') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ request()->routeIs('desa.rekap') ? 'text-[#7DE2DF] font-black' : 'text-slate-400 hover:text-white' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span class="text-[10px] mt-0.5">Rekap</span>
            </a>
        </nav>
        @elseif(auth()->user()->isAdminBpbd() || auth()->user()->role === 'admin')
        <!-- MODE ADMIN BPBD (НЕБО / SKY BLUE) -->
        <nav class="md:hidden fixed bottom-0 inset-x-0 h-16 border-t border-[#4FB3DA]/30 shadow-2xl z-50 flex items-center justify-around px-2 select-none"
             style="background: linear-gradient(180deg, #04202E 0%, #0A3C55 100%);">
            <!-- 1. Komando -->
            <a href="{{ route('bpbd.dashboard') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ request()->routeIs('bpbd.dashboard') ? 'text-[#4FB3DA] font-bold' : 'text-[#98D5EE] hover:text-[#E1F2FA]' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                </svg>
                <span class="text-[10px] mt-0.5">Dashboard</span>
            </a>

            <!-- 2. Peta Sebaran -->
            <a href="{{ route('bpbd.peta') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ request()->routeIs('bpbd.peta') ? 'text-[#4FB3DA] font-bold' : 'text-[#98D5EE] hover:text-[#E1F2FA]' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                </svg>
                <span class="text-[10px] mt-0.5">Peta</span>
            </a>

            <!-- 3. Laporan -->
            <a href="{{ route('bpbd.laporan') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ request()->routeIs('bpbd.laporan') ? 'text-[#4FB3DA] font-bold' : 'text-[#98D5EE] hover:text-[#E1F2FA]' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                </svg>
                <span class="text-[10px] mt-0.5">Laporan</span>
            </a>

            <!-- 4. Posko -->
            <a href="{{ route('bpbd.posko') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ request()->routeIs('bpbd.posko') ? 'text-[#4FB3DA] font-bold' : 'text-[#98D5EE] hover:text-[#E1F2FA]' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                </svg>
                <span class="text-[10px] mt-0.5">Posko</span>
            </a>

            <!-- 5. Operator -->
            <a href="{{ route('bpbd.operator') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ request()->routeIs('bpbd.operator') ? 'text-[#4FB3DA] font-bold' : 'text-[#98D5EE] hover:text-[#E1F2FA]' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                </svg>
                <span class="text-[10px] mt-0.5">Operator</span>
            </a>
        </nav>
        @endif
    @else
    <!-- MODE GUEST: PALET OCEAN (PETA, POSKO, PANDUAN, + LAPOR) -->
    <nav class="md:hidden fixed bottom-0 inset-x-0 h-16 border-t border-[#88E2DD]/30 shadow-2xl z-50 flex items-center justify-around px-2 select-none"
         style="background: linear-gradient(135deg, #0B263D 0%, #1E6A88 100%);">
        <!-- 1. Peta -->
        <a href="{{ route('public.map') }}" 
           class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ request()->routeIs('public.map') ? 'text-[#37CACF] font-bold' : 'text-[#88E2DD] hover:text-[#DEF0F2]' }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
            </svg>
            <span class="text-[10px] mt-0.5">Peta</span>
        </a>

        <!-- 2. Posko -->
        <a href="{{ route('posko.index') }}" 
           class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ request()->routeIs('posko.index') ? 'text-[#37CACF] font-bold' : 'text-[#88E2DD] hover:text-[#DEF0F2]' }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
            </svg>
            <span class="text-[10px] mt-0.5">Posko</span>
        </a>

        <!-- 3. Panduan -->
        <a href="{{ route('panduan.index') }}" 
           class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ request()->routeIs('panduan.index') ? 'text-[#37CACF] font-bold' : 'text-[#88E2DD] hover:text-[#DEF0F2]' }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
            </svg>
            <span class="text-[10px] mt-0.5">Panduan</span>
        </a>

        <!-- 4. + Lapor (Memicu Modal Peringatan Tamu) -->
        <button type="button" 
                onclick="bukaModalGuest()" 
                class="flex flex-col items-center justify-center flex-1 py-1 transition-colors text-[#DEF0F2] hover:text-white cursor-pointer">
            <div class="w-8 h-8 rounded-full bg-[#1E6A88] text-[#DEF0F2] flex items-center justify-center shadow-md border border-[#88E2DD]/40">
                <svg class="w-4 h-4 font-bold" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                </svg>
            </div>
            <span class="text-[10px] font-bold text-[#DEF0F2] mt-0.5">+ Lapor</span>
        </button>
    </nav>
    @endauth

    <!-- MODAL PERINGATAN FITUR TAMU (OCEAN PALETTE) -->
    <div id="modal-guest-warning" style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-xs transition-opacity duration-300">
        <div class="bg-white border-2 border-[#88E2DD] rounded-3xl p-6 shadow-2xl max-w-md w-full space-y-4 animate-in fade-in zoom-in-95">
            <!-- Header Modal -->
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-2xl bg-[#DEF0F2] text-[#0B263D] flex items-center justify-center text-xl shadow-inner shrink-0 border border-[#88E2DD]">
                        🛡️
                    </div>
                    <div>
                        <h3 class="text-base font-extrabold text-[#0B263D] leading-tight">Fitur Khusus Warga</h3>
                        <p class="text-[11px] text-[#1E6A88] font-semibold">Verifikasi Pelaporan Banjir</p>
                    </div>
                </div>
                <button type="button" onclick="tutupModalGuest()" class="w-8 h-8 rounded-xl bg-[#DEF0F2] hover:bg-[#88E2DD]/30 text-[#0B263D] flex items-center justify-center text-lg font-bold transition-colors cursor-pointer">
                    &times;
                </button>
            </div>

            <!-- Pesan Peringatan Wajib Sesuai Permintaan -->
            <div class="p-4 rounded-2xl bg-[#DEF0F2]/50 border border-[#88E2DD] text-xs text-[#0B263D] space-y-2">
                <p class="font-bold leading-relaxed text-sm">
                    Fitur pelaporan banjir hanya tersedia untuk akun Warga terverifikasi. Silakan Masuk terlebih dahulu.
                </p>
                <p class="text-[11px] text-[#1E6A88] leading-normal">
                    Verifikasi akun diperlukan untuk memastikan keabsahan data laporan titik genangan banjir di wilayah Kabupaten Sambas.
                </p>
            </div>

            <!-- Tombol Aksi Langsung ke Halaman Login & Opsi Daftar -->
            <div class="space-y-2 pt-1">
                <a href="{{ route('login') }}" 
                   class="w-full py-2.5 rounded-xl text-white font-extrabold text-xs shadow-md transition-all flex items-center justify-center gap-2 hover:opacity-90"
                   style="background: linear-gradient(135deg, #0B263D 0%, #1E6A88 100%);">
                    <svg class="w-4 h-4 text-[#DEF0F2]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/>
                    </svg>
                    <span>Masuk ke Akun Warga</span>
                </a>

                <div class="flex items-center justify-between text-xs px-1 pt-1">
                    <a href="{{ route('register') }}" class="font-bold text-[#1E6A88] hover:text-[#0B263D] underline">
                        Belum punya akun? Daftar Warga
                    </a>
                    <button type="button" onclick="tutupModalGuest()" class="font-semibold text-slate-500 hover:text-[#0B263D] cursor-pointer">
                        Nanti Saja
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL PANDUAN SIAGA BANJIR KABUPATEN SAMBAS -->
    <div id="modal-panduan-banjir" style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs transition-opacity duration-300">
        <div class="bg-white border border-[#AEC3B0]/60 rounded-3xl p-6 shadow-2xl max-w-lg w-full space-y-4 max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between pb-3 border-b border-[#AEC3B0]/30">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-[#E3EED4] text-[#0F2A1D] flex items-center justify-center font-extrabold text-lg">
                        📖
                    </div>
                    <div>
                        <h3 class="text-base font-extrabold text-[#0F2A1D]">Panduan Siaga Banjir Sambas</h3>
                        <p class="text-[11px] text-[#6B9071]">Pedoman Kesiapsiagaan & Evakuasi Warga</p>
                    </div>
                </div>
                <button type="button" onclick="tutupPanduanBanjir()" class="w-8 h-8 rounded-xl bg-[#F8FAF9] hover:bg-slate-200 text-slate-500 flex items-center justify-center text-lg font-bold transition-colors">
                    &times;
                </button>
            </div>
            
            <div class="space-y-3 text-xs text-[#0F2A1D]">
                <div class="p-3 rounded-2xl bg-[#F8FAF9] border border-[#AEC3B0]/30 space-y-1">
                    <h4 class="font-extrabold text-[#375534] flex items-center gap-1.5">
                        <span>🟡</span> 1. Kesiapsiagaan (Sebelum Banjir)
                    </h4>
                    <p class="text-slate-600">Simpan dokumen penting dalam kantong kedap air, siapkan Tas Siaga Bencana (obat-obatan, senter, makanan instan, air minum), dan pantau peringatan cuaca BMKG di web JageSambas.</p>
                </div>
                <div class="p-3 rounded-2xl bg-amber-50/60 border border-amber-200/60 space-y-1">
                    <h4 class="font-extrabold text-amber-800 flex items-center gap-1.5">
                        <span>🟠</span> 2. Tanggap Darurat (Saat Banjir Terjadi)
                    </h4>
                    <p class="text-slate-700">Matikan meteran listrik dan gas utama rumah. Jangan berjalan atau berkendara menembus arus air deras. Segera lapor banjir via tombol <strong>+ Lapor Banjir</strong> dan evakuasi ke Posko Terdekat.</p>
                </div>
                <div class="p-3 rounded-2xl bg-emerald-50/60 border border-emerald-200/60 space-y-1">
                    <h4 class="font-extrabold text-emerald-800 flex items-center gap-1.5">
                        <span>🟢</span> 3. Pasca Banjir (Pemulihan)
                    </h4>
                    <p class="text-slate-700">Pastikan instalasi listrik sudah kering sebelum dinyalakan kembali. Bersihkan lumpur dengan desinfektan dan waspadai hewan berbahaya seperti ular atau kalajengking.</p>
                </div>
                <div class="p-3 rounded-2xl bg-[#E3EED4] border border-[#AEC3B0]/60 flex items-center justify-between">
                    <div>
                        <p class="font-extrabold text-[#0F2A1D]">Call Center Darurat BPBD Sambas</p>
                        <p class="text-[11px] text-[#375534]">Siaga 24 Jam Bebas Pulsa</p>
                    </div>
                    <a href="tel:112" class="px-4 py-2 rounded-xl bg-[#0F2A1D] text-[#E3EED4] font-extrabold text-xs shadow-xs hover:bg-[#375534]">
                        Hubungi 112
                    </a>
                </div>
            </div>

            <div class="pt-2 border-t border-[#AEC3B0]/30 flex justify-end">
                <button type="button" onclick="tutupPanduanBanjir()" class="px-4 py-2 rounded-xl bg-[#0F2A1D] text-[#E3EED4] text-xs font-bold hover:bg-[#375534] transition-colors">
                    Saya Mengerti
                </button>
            </div>
        </div>
    </div>

    <!-- MODAL PENGATURAN PROFIL & BEBAS GANTI PP (FOTO PROFIL / WARNA) -->
    @auth
    <div id="profile-modal" style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs transition-opacity duration-300">
        <div class="bg-white border border-[#AEC3B0]/60 rounded-3xl p-6 shadow-2xl max-w-md w-full space-y-5 animate-in fade-in zoom-in-95">
            <!-- Header Modal -->
            <div class="flex items-center justify-between pb-3 border-b border-[#AEC3B0]/30">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-xl {{ auth()->user()->isOperatorDesa() ? 'bg-[#7DE2DF]/20 text-[#35ACBE]' : (auth()->user()->isAdminBpbd() ? 'bg-[#98D5EE]/30 text-[#1786B4]' : 'bg-[#E3EED4] text-[#0F2A1D]') }} flex items-center justify-center font-bold">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                        </svg>
                    </div>
                    <h3 class="text-base font-extrabold text-[#0F2A1D]">Pengaturan Profil &amp; Foto (PP)</h3>
                </div>
                <button type="button" onclick="closeProfileModal()" class="w-8 h-8 rounded-xl bg-[#F8FAF9] hover:bg-slate-200 text-slate-500 flex items-center justify-center text-lg font-bold transition-colors cursor-pointer">
                    &times;
                </button>
            </div>

            <!-- Bagian 1: Preview Avatar & Upload PP -->
            <div class="flex flex-col items-center gap-3 py-2 bg-[#F8FAF9] rounded-2xl p-4 border border-[#AEC3B0]/30">
                <div id="modal-preview-avatar" 
                     class="w-20 h-20 rounded-3xl {{ auth()->user()->isOperatorDesa() ? 'bg-[#35ACBE] text-white' : (auth()->user()->isAdminBpbd() ? 'bg-[#1786B4] text-white' : 'bg-[#0F2A1D] text-[#E3EED4]') }} flex items-center justify-center text-2xl font-black shadow-md overflow-hidden relative group border-2 border-white ring-2 ring-[#AEC3B0]/50 transition-all duration-300">
                    <img id="modal-preview-img" class="w-full h-full object-cover hidden" src="" alt="Preview PP">
                    <span id="modal-preview-initial">{{ strtoupper(substr(auth()->user()->name, 0, 2)) }}</span>
                </div>

                <div class="flex flex-wrap items-center justify-center gap-2">
                    <!-- Tombol Unggah Foto Baru -->
                    <label class="px-3.5 py-1.5 rounded-xl {{ auth()->user()->isOperatorDesa() ? 'bg-[#35ACBE] hover:bg-[#1A1D2E] text-white' : (auth()->user()->isAdminBpbd() ? 'bg-[#1786B4] hover:bg-[#0A3C55] text-white' : 'bg-[#0F2A1D] hover:bg-[#375534] text-[#E3EED4]') }} text-xs font-bold shadow-xs cursor-pointer transition-all flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                        <span>Ganti Foto (PP)</span>
                        <input type="file" id="pp-file-input" accept="image/*" class="hidden" onchange="handlePpFileSelect(event)">
                    </label>

                    <!-- Tombol Hapus Foto / Gunakan Inisial -->
                    <button type="button" onclick="removePpPhoto()" class="px-3 py-1.5 rounded-xl border border-red-200 text-red-600 hover:bg-red-50 text-xs font-semibold transition-all cursor-pointer">
                        Hapus Foto
                    </button>
                </div>
                <p class="text-[10px] text-slate-500 text-center">Bebas unggah foto profil (PNG/JPG/WEBP). Disimpan di browser Anda.</p>
            </div>

            <!-- Bagian 2: Pilihan Warna Bebas untuk Avatar -->
            <div class="space-y-2">
                <label class="block text-xs font-bold text-[#0F2A1D]">Pilihan Warna Bebas Avatar</label>
                <div class="flex items-center gap-2 flex-wrap">
                    <button type="button" onclick="setAvatarBgColor('#1786B4')" class="w-7 h-7 rounded-full bg-[#1786B4] border-2 border-white shadow-xs hover:scale-110 transition-transform" title="Sky Blue (Admin)"></button>
                    <button type="button" onclick="setAvatarBgColor('#04202E')" class="w-7 h-7 rounded-full bg-[#04202E] border-2 border-white shadow-xs hover:scale-110 transition-transform" title="Midnight Sky"></button>
                    <button type="button" onclick="setAvatarBgColor('#35ACBE')" class="w-7 h-7 rounded-full bg-[#35ACBE] border-2 border-white shadow-xs hover:scale-110 transition-transform" title="Laguna"></button>
                    <button type="button" onclick="setAvatarBgColor('#1A1D2E')" class="w-7 h-7 rounded-full bg-[#1A1D2E] border-2 border-white shadow-xs hover:scale-110 transition-transform" title="Dark Knight"></button>
                    <button type="button" onclick="setAvatarBgColor('#7DE2DF')" class="w-7 h-7 rounded-full bg-[#7DE2DF] border-2 border-white shadow-xs hover:scale-110 transition-transform" title="Cold Blue"></button>
                    <button type="button" onclick="setAvatarBgColor('#0F2A1D')" class="w-7 h-7 rounded-full bg-[#0F2A1D] border-2 border-white shadow-xs hover:scale-110 transition-transform" title="Hijau Gelap"></button>
                    <button type="button" onclick="setAvatarBgColor('#375534')" class="w-7 h-7 rounded-full bg-[#375534] border-2 border-white shadow-xs hover:scale-110 transition-transform" title="Hijau Hutan"></button>
                    <button type="button" onclick="setAvatarBgColor('#6B9071')" class="w-7 h-7 rounded-full bg-[#6B9071] border-2 border-white shadow-xs hover:scale-110 transition-transform" title="Sage Green"></button>
                    <button type="button" onclick="setAvatarBgColor('#1E3A8A')" class="w-7 h-7 rounded-full bg-[#1E3A8A] border-2 border-white shadow-xs hover:scale-110 transition-transform" title="Navy Blue"></button>
                    <button type="button" onclick="setAvatarBgColor('#D97706')" class="w-7 h-7 rounded-full bg-[#D97706] border-2 border-white shadow-xs hover:scale-110 transition-transform" title="Amber"></button>
                    <button type="button" onclick="setAvatarBgColor('#BE123C')" class="w-7 h-7 rounded-full bg-[#BE123C] border-2 border-white shadow-xs hover:scale-110 transition-transform" title="Crimson"></button>
                    
                    <!-- Custom Color Picker Bebas -->
                    <label class="relative flex items-center justify-center w-7 h-7 rounded-full bg-gradient-to-tr from-pink-500 via-amber-400 to-blue-500 cursor-pointer shadow-xs border-2 border-white hover:scale-110 transition-transform" title="Pilih Warna Custom">
                        <input type="color" id="custom-avatar-color" class="opacity-0 absolute inset-0 w-full h-full cursor-pointer" onchange="setAvatarBgColor(this.value)">
                        <span class="text-[9px] font-black text-white drop-shadow">+</span>
                    </label>
                </div>
            </div>

            <!-- Bagian 3: Data Identitas Pengguna -->
            <div class="space-y-2 pt-2 border-t border-[#AEC3B0]/30 text-xs">
                <div class="flex justify-between items-center py-1">
                    <span class="text-slate-500">Nama Pengguna:</span>
                    <span class="font-bold text-[#0F2A1D]">{{ auth()->user()->name }}</span>
                </div>
                <div class="flex justify-between items-center py-1">
                    <span class="text-slate-500">Alamat Email:</span>
                    <span class="font-bold text-[#0F2A1D]">{{ auth()->user()->email }}</span>
                </div>
                @if(auth()->user()->phone)
                <div class="flex justify-between items-center py-1">
                    <span class="text-slate-500">No. WhatsApp / HP:</span>
                    <span class="font-bold text-[#0F2A1D]">{{ auth()->user()->phone }}</span>
                </div>
                @endif
                <div class="flex justify-between items-center py-1">
                    <span class="text-slate-500">Peran Akun:</span>
                    <span class="px-2 py-0.5 rounded-full {{ auth()->user()->isOperatorDesa() ? 'bg-[#7DE2DF]/20 text-[#35ACBE]' : 'bg-[#E3EED4] text-[#0F2A1D]' }} text-[10px] font-extrabold uppercase border border-slate-200">
                        {{ strtoupper(auth()->user()->role) }}
                    </span>
                </div>
                @if(auth()->user()->village)
                <div class="flex justify-between items-center py-1">
                    <span class="text-slate-500">Wilayah Tugas:</span>
                    <span class="font-bold text-[#0F2A1D]">Desa {{ auth()->user()->village->name }}</span>
                </div>
                @endif
            </div>

            <!-- Tombol Aksi Simpan & Batal -->
            <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-[#AEC3B0]/30">
                <button type="button" onclick="closeProfileModal()" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-bold text-slate-700 hover:bg-slate-100 transition-colors cursor-pointer">
                    Batal
                </button>
                <button type="button" onclick="saveProfileSettings()" class="px-4 py-2 rounded-xl {{ auth()->user()->isOperatorDesa() ? 'bg-[#35ACBE] text-white hover:bg-[#1A1D2E]' : 'bg-[#0F2A1D] text-[#E3EED4] hover:bg-[#375534]' }} text-xs font-bold shadow-md transition-all cursor-pointer">
                    Simpan Pengaturan
                </button>
            </div>
        </div>
    </div>
    @endauth

    <!-- SCRIPT EXPANDABLE SIDEBAR, PROFIL & GUEST MODAL -->
    <script>
        // State Avatar Foto Profil (PP) & Pilihan Warna Bebas Berdasarkan Akun User
        @auth
        const currentUserId = '{{ auth()->id() }}';
        const userPpKey = 'jagesambas_pp_' + currentUserId;
        const userColorKey = 'jagesambas_avatar_color_' + currentUserId;
        const defaultRoleColor = '{{ auth()->user()->isOperatorDesa() ? "#35ACBE" : (auth()->user()->isAdminBpbd() ? "#1786B4" : "#0F2A1D") }}';

        let currentAvatarPhoto = localStorage.getItem(userPpKey) || '';
        let currentAvatarColor = localStorage.getItem(userColorKey) || defaultRoleColor;
        let tempAvatarPhoto = currentAvatarPhoto;
        let tempAvatarColor = currentAvatarColor;
        @else
        const currentUserId = null;
        const userPpKey = null;
        const userColorKey = null;
        const defaultRoleColor = '#0F2A1D';
        let currentAvatarPhoto = '';
        let currentAvatarColor = '';
        let tempAvatarPhoto = '';
        let tempAvatarColor = '';
        @endauth

        function refreshAllAvatars() {
            @auth
            document.querySelectorAll('.header-avatar-badge').forEach(badgeEl => {
                badgeEl.style.backgroundColor = currentAvatarColor || defaultRoleColor;
                const imgEl = badgeEl.querySelector('.header-avatar-img');
                const initialEl = badgeEl.querySelector('.header-avatar-initial');
                if (currentAvatarPhoto && currentAvatarPhoto.trim() !== '') {
                    if (imgEl) { imgEl.src = currentAvatarPhoto; imgEl.classList.remove('hidden'); }
                    if (initialEl) initialEl.classList.add('hidden');
                } else {
                    if (imgEl) { imgEl.src = ''; imgEl.classList.add('hidden'); }
                    if (initialEl) initialEl.classList.remove('hidden');
                }
            });

            const modalBadge = document.getElementById('modal-preview-avatar');
            const modalImg = document.getElementById('modal-preview-img');
            const modalInitial = document.getElementById('modal-preview-initial');
            if (modalBadge) {
                modalBadge.style.backgroundColor = tempAvatarColor || defaultRoleColor;
                if (tempAvatarPhoto && tempAvatarPhoto.trim() !== '') {
                    if (modalImg) { modalImg.src = tempAvatarPhoto; modalImg.classList.remove('hidden'); }
                    if (modalInitial) modalInitial.classList.add('hidden');
                } else {
                    if (modalImg) { modalImg.src = ''; modalImg.classList.add('hidden'); }
                    if (modalInitial) modalInitial.classList.remove('hidden');
                }
            }
            @endauth
        }

        function openProfileModal() {
            // Tutup dropdown menu saat buka modal
            document.querySelectorAll('.profile-menu-dropdown').forEach(m => m.classList.add('hidden'));
            document.querySelectorAll('.profile-chevron-icon').forEach(c => c.style.transform = 'rotate(0deg)');

            tempAvatarPhoto = currentAvatarPhoto;
            tempAvatarColor = currentAvatarColor;
            refreshAllAvatars();

            const modal = document.getElementById('profile-modal');
            if (modal) {
                modal.style.display = 'flex';
            }
        }

        function closeProfileModal() {
            const modal = document.getElementById('profile-modal');
            if (modal) {
                modal.style.display = 'none';
            }
        }

        function handlePpFileSelect(e) {
            const file = e.target.files[0];
            if (!file) return;

            if (!file.type.startsWith('image/')) {
                alert('Harap pilih file gambar (JPG, PNG, atau WEBP).');
                return;
            }

            const reader = new FileReader();
            reader.onload = function(event) {
                tempAvatarPhoto = event.target.result;
                const modalImg = document.getElementById('modal-preview-img');
                const modalInitial = document.getElementById('modal-preview-initial');
                if (modalImg) { modalImg.src = tempAvatarPhoto; modalImg.classList.remove('hidden'); }
                if (modalInitial) modalInitial.classList.add('hidden');
            };
            reader.readAsDataURL(file);
        }

        function removePpPhoto() {
            tempAvatarPhoto = '';
            const modalImg = document.getElementById('modal-preview-img');
            const modalInitial = document.getElementById('modal-preview-initial');
            if (modalImg) { modalImg.src = ''; modalImg.classList.add('hidden'); }
            if (modalInitial) modalInitial.classList.remove('hidden');
        }

        function setAvatarBgColor(color) {
            tempAvatarColor = color;
            const modalBadge = document.getElementById('modal-preview-avatar');
            if (modalBadge) modalBadge.style.backgroundColor = color;
        }

        function saveProfileSettings() {
            @auth
            currentAvatarPhoto = tempAvatarPhoto;
            currentAvatarColor = tempAvatarColor;
            if (currentAvatarPhoto && currentAvatarPhoto.trim() !== '') {
                localStorage.setItem(userPpKey, currentAvatarPhoto);
            } else {
                localStorage.removeItem(userPpKey);
            }
            if (currentAvatarColor) {
                localStorage.setItem(userColorKey, currentAvatarColor);
            } else {
                localStorage.removeItem(userColorKey);
            }
            refreshAllAvatars();
            closeProfileModal();
            alert('Pengaturan profil dan foto PP berhasil disimpan!');
            @endauth
        }

        function toggleProfileDropdown(e, btn) {
            if (e) e.stopPropagation();
            const container = btn ? btn.closest('.profile-dropdown-container') : document.getElementById('profile-container');
            const menu = container ? container.querySelector('.profile-menu-dropdown') : document.getElementById('profile-menu');
            const chevron = container ? container.querySelector('.profile-chevron-icon') : document.getElementById('profile-chevron');
            
            const isCurrentlyHidden = menu ? menu.classList.contains('hidden') : true;

            document.querySelectorAll('.profile-menu-dropdown').forEach(m => m.classList.add('hidden'));
            document.querySelectorAll('.profile-chevron-icon').forEach(c => c.style.transform = 'rotate(0deg)');

            if (isCurrentlyHidden && menu) {
                menu.classList.remove('hidden');
                if (chevron) chevron.style.transform = 'rotate(180deg)';
            }
        }

        document.addEventListener('click', (e) => {
            if (!e.target.closest('.profile-dropdown-container') && !e.target.closest('#profile-container')) {
                document.querySelectorAll('.profile-menu-dropdown').forEach(m => m.classList.add('hidden'));
                document.querySelectorAll('.profile-chevron-icon').forEach(c => c.style.transform = 'rotate(0deg)');
            }
        });
        function toggleSidebar() {
            const sidebar = document.getElementById('main-sidebar');
            const icon = document.getElementById('toggle-icon');
            
            if (!sidebar) return;
            if (sidebar.classList.contains('is-collapsed')) {
                sidebar.classList.remove('is-collapsed');
                sidebar.classList.add('is-expanded');
                if (icon) icon.style.transform = 'rotate(180deg)';
                localStorage.setItem('sidebar_state', 'expanded');
            } else {
                sidebar.classList.remove('is-expanded');
                sidebar.classList.add('is-collapsed');
                if (icon) icon.style.transform = 'rotate(0deg)';
                localStorage.setItem('sidebar_state', 'collapsed');
            }
        }

        function bukaPanduanBanjir() {
            const modal = document.getElementById('modal-panduan-banjir');
            if (modal) {
                modal.style.display = 'flex';
            }
        }
        function tutupPanduanBanjir() {
            const modal = document.getElementById('modal-panduan-banjir');
            if (modal) {
                modal.style.display = 'none';
            }
        }

        function bukaModalGuest() {
            const modal = document.getElementById('modal-guest-warning');
            if (modal) {
                modal.style.display = 'flex';
            }
        }
        function tutupModalGuest() {
            const modal = document.getElementById('modal-guest-warning');
            if (modal) {
                modal.style.display = 'none';
            }
        }

        // Baca preferensi tersimpan & aktifkan pop-up saat icon diklik pada mode collapsed (khusus auth)
        document.addEventListener('DOMContentLoaded', () => {
            @auth
            refreshAllAvatars();
            @endauth
            const savedState = localStorage.getItem('sidebar_state');
            const sidebar = document.getElementById('main-sidebar');
            const icon = document.getElementById('toggle-icon');
            if (sidebar && savedState === 'expanded') {
                sidebar.classList.remove('is-collapsed');
                sidebar.classList.add('is-expanded');
                if (icon) icon.style.transform = 'rotate(180deg)';
            }

            // Aktifkan pop-up saat icon diklik khusus mode collapsed
            document.querySelectorAll('#main-sidebar nav a').forEach(link => {
                link.addEventListener('click', function(e) {
                    if (sidebar && sidebar.classList.contains('is-collapsed')) {
                        link.classList.add('popup-active');
                        setTimeout(() => {
                            link.classList.remove('popup-active');
                        }, 1200);
                    }
                });
            });
        });
    </script>
    @stack('scripts')
</body>
</html>
