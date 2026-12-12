<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover, interactive-widget=resizes-content">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php
        $nativeThemeColor = auth()->check()
            ? (auth()->user()->isOperatorDesa() ? '#1A1D2E' : (auth()->user()->isAdminBpbd() ? '#1F2C5D' : '#151C4B'))
            : '#04202E';
    @endphp
    <meta name="theme-color" content="{{ $nativeThemeColor }}">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="JageSambas">
    <title>@yield('title', 'JageSambas — Kewaspadaan Banjir Kab. Sambas')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/logo.png') }}">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="stylesheet" href="{{ asset('css/native-polish.css') }}?v={{ @filemtime(public_path('css/native-polish.css')) ?: 1 }}">
    <script src="{{ asset('js/jagesambas-map-helpers.js') }}?v={{ @filemtime(public_path('js/jagesambas-map-helpers.js')) ?: 1 }}"></script>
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
                            900: '#04202E', // Deepest Navy (Небо)
                            800: '#0A3C55', // Dark Slate Navy
                            700: '#0F5E83', // Institutional Blue
                            600: '#1786B4', // Cerulean Blue
                            500: '#4FB3DA', // Soft Sky
                            300: '#98D5EE', // Mist Sky
                            100: '#E1F2FA', // Ice Mist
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
            overflow-x: hidden;
        }
        .no-scrollbar::-webkit-scrollbar {
            display: none;
        }
        .no-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }
        .maplibregl-popup {
            z-index: 35 !important;
        }
        .maplibregl-ctrl-top-right,
        .maplibregl-ctrl-bottom-right {
            z-index: 15;
        }
        .maplibregl-ctrl-top-right {
            top: 12px;
            right: 12px;
        }
        .maplibregl-ctrl-top-right .maplibregl-ctrl {
            margin: 0 !important;
        }
        .maplibregl-ctrl-top-right .maplibregl-ctrl-group {
            box-sizing: border-box;
            width: 40px !important;
            border-radius: 12px !important;
            overflow: hidden;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1) !important;
        }
        .maplibregl-ctrl-top-right .maplibregl-ctrl-group button {
            width: 100% !important;
            height: 36px !important;
            outline: none !important;
        }
        .maplibregl-ctrl-top-right .maplibregl-ctrl-group button:focus-visible {
            box-shadow: inset 0 0 0 2px #0284C7 !important;
        }
        /* Transisi halus sidebar & Dimensi Presisi Sesuai Permintaan Kak Dea */
        #main-sidebar {
            transition: width 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            height: calc(100vh - 24px) !important;
            border-radius: 16px !important;
        }
        #main-sidebar.sidebar-no-transition,
        #main-sidebar.sidebar-no-transition * {
            transition: none !important;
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
        #main-sidebar.is-expanded .sidebar-text.flex {
            display: flex;
        }
        #main-sidebar.is-expanded .sidebar-icon-badge {
            display: none !important;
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

        /* Animasi Glow (hanya di perangkat pointer halus agar tidak sticky di layar sentuh) */
        .glow-hover {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        @media (hover: hover) and (pointer: fine) {
            .glow-hover:hover {
                box-shadow: 0 0 16px rgba(227, 238, 212, 0.35);
                transform: scale(1.02);
            }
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
        /* DESAIN POPUP MAPLIBRE MODERN (BERLAKU DI SEMUA PETA)     */
        /* ======================================================== */
        .maplibregl-popup {
            z-index: 35 !important;
        }
        .maplibregl-popup-content {
            border-radius: 18px !important;
            padding: 14px 16px !important;
            font-family: 'Plus Jakarta Sans', sans-serif !important;
            background: rgba(255, 255, 255, 0.98) !important;
            backdrop-filter: blur(8px);
            border: 1px solid rgba(148, 163, 184, 0.32) !important;
            box-shadow: 0 18px 36px -12px rgba(15, 23, 42, 0.24), 0 4px 12px -2px rgba(15, 23, 42, 0.08) !important;
            min-width: 224px;
            max-width: min(296px, 84vw);
            color: #0F172A;
            animation: jagePopupIn 0.18s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .maplibregl-popup.lapor-hover-popup .maplibregl-popup-content {
            min-width: 0;
            padding: 8px 11px !important;
            border-radius: 12px !important;
            box-shadow: 0 10px 22px -8px rgba(15, 23, 42, 0.22) !important;
        }
        .maplibregl-popup-close-button {
            top: 10px !important;
            right: 10px !important;
            width: 26px !important;
            height: 26px !important;
            border-radius: 9999px !important;
            background: #F1F5F9 !important;
            color: #475569 !important;
            font-size: 17px !important;
            font-weight: 600 !important;
            line-height: 1 !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            padding: 0 0 1px 0 !important;
            border: 1px solid rgba(148, 163, 184, 0.3) !important;
            transition: background-color 0.15s ease, color 0.15s ease, transform 0.15s ease !important;
            outline: none !important;
            cursor: pointer !important;
        }
        .maplibregl-popup-close-button:hover {
            background: #E2E8F0 !important;
            color: #0F172A !important;
            transform: scale(1.06);
        }
        .maplibregl-popup-close-button:active {
            transform: scale(0.95);
        }
        .maplibregl-popup-anchor-bottom .maplibregl-popup-tip {
            border-top-color: #FFFFFF !important;
        }
        .maplibregl-popup-anchor-top .maplibregl-popup-tip {
            border-bottom-color: #FFFFFF !important;
        }
        .maplibregl-popup-anchor-left .maplibregl-popup-tip {
            border-right-color: #FFFFFF !important;
        }
        .maplibregl-popup-anchor-right .maplibregl-popup-tip {
            border-left-color: #FFFFFF !important;
        }
        @keyframes jagePopupIn {
            from { opacity: 0; transform: translateY(4px) scale(0.97); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        .jage-pop { font-size: 11.5px; line-height: 1.4; color: #0F172A; }
        .jage-pop-head { padding-right: 28px; }
        .jage-pop-badge {
            display: inline-flex; align-items: center; gap: 4px;
            padding: 2px 8px; border-radius: 9999px;
            font-size: 9.5px; font-weight: 800; letter-spacing: 0.02em;
            margin-bottom: 4px;
        }
        .jage-pop-badge--official { background: #ECFDF5; color: #065F46; border: 1px solid #A7F3D0; }
        .jage-pop-badge--flood { background: #F5F3FF; color: #6D28D9; border: 1px solid #DDD6FE; }
        .jage-pop-badge--district { background: #EEF2FF; color: #1F2C5D; border: 1px solid #C7D2FE; }
        .jage-pop-badge--pda { background: #F0FDFA; color: #0F766E; border: 1px solid #99F6E4; }
        .jage-pop-title { font-size: 13px; font-weight: 800; color: #0F172A; line-height: 1.28; margin: 0; }
        .jage-pop-sub { font-size: 10.5px; color: #64748B; margin-top: 2px; font-weight: 500; }
        .jage-pop-stat {
            margin-top: 7px; padding: 7px 9px; border-radius: 11px;
            background: #F8FAFC; border: 1px solid #E2E8F0;
        }
        .jage-pop-stat-row { display: flex; align-items: center; justify-content: space-between; gap: 8px; font-size: 10.5px; }
        .jage-pop-bar { margin-top: 5px; height: 4px; width: 100%; border-radius: 9999px; background: #E2E8F0; overflow: hidden; }
        .jage-pop-bar > span { display: block; height: 100%; border-radius: 9999px; background: linear-gradient(90deg, #0284C7, #38BDF8); }
        .jage-pop-actions { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 5px; margin-top: 8px; }
        .jage-pop-btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 5px;
            padding: 6px 9px; border-radius: 9px; font-size: 10.5px; font-weight: 700;
            text-decoration: none; border: 1px solid transparent; cursor: pointer;
            transition: background-color 0.15s ease, border-color 0.15s ease, transform 0.12s ease;
            white-space: nowrap;
        }
        .jage-pop-btn:active { transform: scale(0.97); }
        .jage-pop-btn--primary { grid-column: 1 / -1; background: #0F5E83; color: #FFFFFF; }
        .jage-pop-btn--primary:hover { background: #0A3C55; }
        .jage-pop-btn--gmaps { background: #ECFDF5; color: #047857; border-color: #A7F3D0; }
        .jage-pop-btn--gmaps:hover { background: #D1FAE5; }
        .jage-pop-btn--sv { background: #F1F5F9; color: #1E293B; border-color: #CBD5E1; }
        .jage-pop-btn--sv:hover { background: #E2E8F0; }

        /* ======================================================== */
        /* PALET WARNA KHUSUS PENGGUNA GUEST (SKY BLUE / НЕБО: #04202E, #0A3C55, #0F5E83, #1786B4, #4FB3DA, #98D5EE, #E1F2FA) */
        /* ======================================================== */
        body.guest-mode {
            background-color: #F2F7FA !important;
            color: #04202E !important;
        }

        /* Card Backgrounds & Borders */
        body.guest-mode .bg-white {
            background-color: #FFFFFF !important;
            border-color: #D7EAF4 !important;
        }
        body.guest-mode .border-\[\#AEC3B0\]\/40,
        body.guest-mode .border-\[\#AEC3B0\]\/60,
        body.guest-mode .border-\[\#AEC3B0\]\/30,
        body.guest-mode .border-\[\#AEC3B0\]\/20,
        body.guest-mode .border-\[\#AEC3B0\],
        body.guest-mode .border-\[\#C6B7A2\] {
            border-color: #D7EAF4 !important;
        }

        /* Text Accents Khusus Guest */
        body.guest-mode .text-\[\#0F2A1D\],
        body.guest-mode .text-\[\#531B24\] {
            color: #04202E !important;
        }
        body.guest-mode .text-\[\#375534\],
        body.guest-mode .text-\[\#6A2931\] {
            color: #0F5E83 !important;
        }
        body.guest-mode .text-\[\#6B9071\],
        body.guest-mode .text-\[\#8C535B\] {
            color: #1786B4 !important;
        }

        /* Surface Backgrounds Khusus Guest */
        body.guest-mode .bg-\[\#E3EED4\],
        body.guest-mode .bg-\[\#E7D8C3\] {
            background: linear-gradient(135deg, #E1F2FA 0%, #CBE7F6 100%) !important;
            color: #04202E !important;
        }
        body.guest-mode .bg-\[\#F8FAF9\],
        body.guest-mode .bg-\[\#FAF6F0\] {
            background-color: #F2F7FA !important;
        }
        body.guest-mode .bg-\[\#0F2A1D\],
        body.guest-mode .bg-\[\#531B24\] {
            background: #0A3C55 !important;
            color: #E1F2FA !important;
        }
        body.guest-mode .hover\:bg-\[\#375534\]:hover,
        body.guest-mode .hover\:bg-\[\#6A2931\]:hover {
            background: #04202E !important;
        }

        /* Gradient Grids & Popups Khusus Guest */
        body.guest-mode .from-\[\#0F2A1D\] {
            --tw-gradient-from: #04202E var(--tw-gradient-from-position) !important;
        }
        body.guest-mode .to-\[\#375534\] {
            --tw-gradient-to: #0F5E83 var(--tw-gradient-to-position) !important;
        }
        body.guest-mode .maplibregl-popup-content {
            border: 1px solid #98D5EE !important;
            box-shadow: 0 10px 25px -5px rgba(4, 32, 46, 0.16) !important;
        }
        body.guest-mode .maplibregl-ctrl-group {
            border: 1px solid rgba(152, 213, 238, 0.85) !important;
        }
        /* ======================================================== */
        /* PALET WARNA KHUSUS PENGGUNA WARGA (NOGUCHI BLUE: #EFF0F0, #151C4B, #69BFEF, #5A7A9A) */
        /* ======================================================== */
        body.warga-mode {
            background-color: #EFF0F0 !important;
            color: #151C4B !important;
        }
        body.warga-mode .bg-white {
            background-color: #FFFFFF !important;
            border-color: rgba(90, 122, 154, 0.22) !important;
        }
        body.warga-mode .border-\[\#AEC3B0\]\/40,
        body.warga-mode .border-\[\#AEC3B0\]\/60,
        body.warga-mode .border-\[\#AEC3B0\]\/30,
        body.warga-mode .border-\[\#AEC3B0\]\/20,
        body.warga-mode .border-\[\#AEC3B0\] {
            border-color: rgba(90, 122, 154, 0.25) !important;
        }
        body.warga-mode .text-\[\#0F2A1D\] {
            color: #151C4B !important;
        }
        body.warga-mode .text-\[\#375534\],
        body.warga-mode .text-\[\#6B9071\] {
            color: #5A7A9A !important;
        }
        body.warga-mode .bg-\[\#E3EED4\] {
            background-color: #E6F3FB !important;
            color: #151C4B !important;
        }
        body.warga-mode .bg-\[\#F8FAF9\] {
            background-color: #EFF0F0 !important;
        }
        body.warga-mode .bg-\[\#0F2A1D\] {
            background-color: #151C4B !important;
            color: #FFFFFF !important;
        }
        body.warga-mode .hover\:bg-\[\#375534\]:hover {
            background-color: #24306E !important;
        }
        body.warga-mode .from-\[\#0F2A1D\] {
            --tw-gradient-from: #151C4B var(--tw-gradient-from-position) !important;
        }
        body.warga-mode .to-\[\#375534\] {
            --tw-gradient-to: #5A7A9A var(--tw-gradient-to-position) !important;
        }
        body.warga-mode .maplibregl-popup-content {
            border: 1px solid #69BFEF !important;
            box-shadow: 0 10px 25px -5px rgba(21, 28, 75, 0.14) !important;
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
        /* PALET WARNA KHUSUS PENGGUNA ADMIN BPBD (EXECUTIVE COBALT & PUTIH: #FFFFFF, #1F2C5D, #3A539F, #C2CCDF, #829FB6) */
        /* ======================================================== */
        body.admin-mode {
            background-color: #F7F9FC !important;
            background-image: linear-gradient(180deg, #FFFFFF 0%, #F4F7FB 100%) !important;
            background-attachment: fixed !important;
            color: #1F2C5D !important;
        }
        body.admin-mode .bg-white {
            background-color: #FFFFFF !important;
            border-color: #C2CCDF !important;
        }
        body.admin-mode .border-\[\#AEC3B0\]\/40,
        body.admin-mode .border-\[\#AEC3B0\]\/60,
        body.admin-mode .border-\[\#AEC3B0\]\/30,
        body.admin-mode .border-\[\#AEC3B0\]\/20,
        body.admin-mode .border-\[\#AEC3B0\],
        body.admin-mode .border-\[\#C6B7A2\] {
            border-color: #C2CCDF !important;
        }
        body.admin-mode .text-\[\#0F2A1D\] {
            color: #1F2C5D !important;
        }
        body.admin-mode .text-\[\#375534\] {
            color: #3A539F !important;
        }
        body.admin-mode .text-\[\#6B9071\] {
            color: #829FB6 !important;
        }
        body.admin-mode .bg-\[\#E3EED4\] {
            background: #EEF2F8 !important;
            color: #1F2C5D !important;
        }
        body.admin-mode .bg-\[\#F8FAF9\] {
            background-color: #F7F9FC !important;
        }
        body.admin-mode .bg-\[\#0F2A1D\] {
            background: #3A539F !important;
            color: #FFFFFF !important;
        }
        body.admin-mode .hover\:bg-\[\#375534\]:hover {
            background: #1F2C5D !important;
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
<body class="{{ auth()->check() ? (auth()->user()->isOperatorDesa() ? 'operator-mode bg-[#F9FAFB] text-[#1A1D2E] min-h-screen antialiased flex flex-col md:flex-row p-3 gap-3' : (auth()->user()->isAdminBpbd() ? 'admin-mode bg-[#F7F9FC] text-[#1F2C5D] min-h-screen antialiased flex flex-col md:flex-row p-3 gap-3' : 'warga-mode bg-[#EFF0F0] text-[#151C4B] min-h-screen antialiased flex flex-col md:flex-row p-3 gap-3')) : 'guest-mode bg-[#F2F7FA] text-[#04202E] min-h-screen antialiased flex flex-col' }}">

    @guest
    <!-- ======================================================== -->
    <!-- TOP NAVIGATION BAR PENUH KHUSUS MODE GUEST (НЕБО PALETTE) -->
    <!-- ======================================================== -->
    <header class="native-safe-top w-full sticky top-0 z-50 shadow-md border-b border-[#98D5EE]/25" style="background: linear-gradient(135deg, #04202E 0%, #0A3C55 58%, #0F5E83 100%);">
        <div class="w-full px-3 sm:px-4 lg:px-6 h-16 flex items-center justify-between gap-2 lg:gap-4 min-w-0">
            
            <!-- Sisi Kiri: Logo JageSambas + Subjudul -->
            <a href="{{ route('public.map') }}" class="flex items-center gap-3 shrink-0 group outline-none">
                <div class="w-10 h-10 rounded-xl bg-white p-1.5 flex items-center justify-center border border-white/60 shadow-sm transition-transform duration-200 group-hover:scale-105">
                    <img src="{{ asset('images/logo.png') }}" alt="Logo JageSambas" class="w-full h-full object-contain">
                </div>
                <div>
                    <h1 class="text-sm md:text-base font-extrabold text-[#E1F2FA] leading-tight tracking-tight">JageSambas</h1>
                    <p class="text-[10px] md:text-[11px] text-[#98D5EE] font-semibold leading-none mt-0.5">Portal Siaga Banjir Sambas</p>
                </div>
            </a>

            <!-- Sisi Tengah (Desktop - Menu Publik Terbatas) -->
            <nav class="hidden lg:flex items-center gap-1.5 font-bold text-xs whitespace-nowrap">
                <!-- 1. Peta Kerawanan (Aktif) -->
                <a href="{{ route('public.map') }}" 
                   class="px-3.5 py-2 rounded-xl transition-all flex items-center gap-2 {{ request()->routeIs('public.map') ? 'bg-[#0F5E83] text-white shadow-xs font-black ring-1 ring-[#98D5EE]/45' : 'text-[#E1F2FA]/90 hover:bg-white/10 hover:text-white' }}">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                    </svg>
                    <span>Peta Kerawanan</span>
                </a>

                <!-- 2. Info Posko & Evakuasi -->
                <a href="{{ route('posko.index') }}" 
                   class="px-3.5 py-2 rounded-xl transition-all flex items-center gap-2 {{ request()->routeIs('posko.index') ? 'bg-[#0F5E83] text-white shadow-xs font-black ring-1 ring-[#98D5EE]/45' : 'text-[#E1F2FA]/90 hover:bg-white/10 hover:text-white' }}">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                    </svg>
                    <span>Info Posko & Evakuasi</span>
                </a>

                <!-- 3. Panduan Siaga Banjir -->
                <a href="{{ route('panduan.index') }}" 
                   class="px-3.5 py-2 rounded-xl transition-all flex items-center gap-2 {{ request()->routeIs('panduan.index') ? 'bg-[#0F5E83] text-white shadow-xs font-black ring-1 ring-[#98D5EE]/45' : 'text-[#E1F2FA]/90 hover:bg-white/10 hover:text-white' }}">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                    </svg>
                    <span>Panduan Siaga Banjir</span>
                </a>
            </nav>

            <!-- Sisi Kanan: Tombol CTA "Lapor Banjir" & "Masuk" / "Daftar" -->
            <div class="flex items-center gap-1.5 sm:gap-2 shrink-0 whitespace-nowrap">
                <!-- CTA "Lapor Banjir" -->
                <button type="button" 
                        onclick="bukaModalGuest()" 
                        class="hidden lg:inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-[#0F5E83] hover:bg-[#1786B4] text-[#E1F2FA] hover:text-white font-black text-xs shadow-sm transition-all duration-200 cursor-pointer border border-[#98D5EE]/35 hover:border-[#98D5EE]/75 whitespace-nowrap">
                    <svg class="w-4 h-4 text-[#E1F2FA] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>Lapor Banjir</span>
                </button>

                <!-- Tombol Masuk -->
                <a href="{{ route('login') }}" 
                   class="inline-flex items-center justify-center px-2.5 sm:px-3.5 py-1.5 sm:py-2 rounded-xl border text-[11px] sm:text-xs font-extrabold transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-[#98D5EE]/60 whitespace-nowrap {{ request()->routeIs('login') ? 'bg-[#E1F2FA] text-[#04202E] border-[#E1F2FA] shadow-sm' : 'bg-[#0A3C55]/90 text-[#E1F2FA] border-[#98D5EE]/45 hover:bg-[#1786B4] hover:text-white hover:border-[#98D5EE] hover:shadow-sm' }}">
                    Masuk
                </a>

                <!-- Tombol Daftar -->
                <a href="{{ route('register') }}" 
                   class="inline-flex items-center justify-center px-2.5 sm:px-3.5 py-1.5 sm:py-2 rounded-xl border text-[11px] sm:text-xs transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-[#98D5EE]/60 whitespace-nowrap {{ request()->routeIs('register') ? 'bg-[#E1F2FA] text-[#04202E] border-[#E1F2FA] font-extrabold shadow-sm' : 'bg-white/15 text-[#E1F2FA] border-[#98D5EE]/40 font-bold hover:bg-[#E1F2FA] hover:text-[#04202E] hover:border-[#E1F2FA] hover:shadow-sm' }}">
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
               style="background: linear-gradient(180deg, #1F2C5D 0%, #162047 100%); border: 1px solid rgba(194, 204, 223, 0.25);"
           @else
               style="background: linear-gradient(180deg, #151C4B 0%, #0E1438 100%); border: 1px solid rgba(105, 191, 239, 0.22);"
           @endif>
        
        <!-- Tombol Toggle Collapse (< / >) Menempel Tepat di Garis Tepi Kanan Sidebar (-right-3.5 top-6, Ukuran 28px x 28px) -->
        <button type="button" 
                onclick="toggleSidebar()"
                class="absolute -right-3.5 top-6 w-7 h-7 rounded-full {{ auth()->user()->isOperatorDesa() ? 'bg-[#1A1D2E] hover:bg-[#35ACBE] border border-[#7DE2DF]/40 text-[#F9FAFB]' : (auth()->user()->isAdminBpbd() ? 'bg-[#1F2C5D] hover:bg-[#3A539F] border border-[#C2CCDF]/50 text-white' : 'bg-[#151C4B] hover:bg-[#5A7A9A] border border-[#69BFEF]/50 text-white') }} flex items-center justify-center transition-all duration-200 hover:scale-110 shadow-md z-50 cursor-pointer outline-none no-print"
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
                    <div class="w-10 h-10 rounded-xl {{ auth()->user()->isOperatorDesa() ? 'bg-white border border-[#7DE2DF]/50 shadow-md' : (auth()->user()->isAdminBpbd() ? 'bg-white border border-[#C2CCDF]/70 shadow-md' : 'bg-white border border-[#69BFEF]/50 shadow-md') }} p-1.5 flex items-center justify-center transition-all duration-300 group-hover:scale-105 group-hover:shadow-[0_0_18px_rgba(194,204,223,0.5)] shadow-sm shrink-0">
                        <img src="{{ asset('images/logo.png') }}" alt="Logo JageSambas" class="w-full h-full object-contain">
                    </div>
                    <!-- Teks Judul (Muncul Saat Melebar) -->
                    <div class="sidebar-text whitespace-nowrap overflow-hidden">
                        <h2 class="font-extrabold text-sm {{ auth()->user()->isOperatorDesa() ? 'text-[#F9FAFB]' : (auth()->user()->isAdminBpbd() ? 'text-white' : 'text-[#EFF0F0]') }} leading-tight tracking-tight">JageSambas</h2>
                        <p class="text-[10px] {{ auth()->user()->isOperatorDesa() ? 'text-[#7DE2DF]' : (auth()->user()->isAdminBpbd() ? 'text-[#C2CCDF]' : 'text-[#69BFEF]') }} font-medium">Siaga Banjir Sambas</p>
                    </div>
                </a>
            </div>

            <div class="w-full h-px {{ auth()->user()->isOperatorDesa() ? 'bg-[#7DE2DF]/20' : (auth()->user()->isAdminBpbd() ? 'bg-[#C2CCDF]/25' : 'bg-[#69BFEF]/20') }} my-1"></div>
        </div>

        <!-- BAGIAN FITUR/NAVIGASI BERDASARKAN ROLE PENGGUNA -->
        <nav class="flex flex-col gap-2 w-full mt-2 overflow-visible relative">
            
            @if(auth()->user()->isWarga())
                <!-- ======================================================== -->
                <!-- 1. SUSUNAN MENU KHUSUS WARGA (NOGUCHI BLUE PALETTE)      -->
                <!-- ======================================================== -->
                <!-- 1. Peta Kerawanan -->
                <a href="{{ route('public.map') }}" 
                   class="sidebar-nav-item relative flex items-center glow-hover group {{ request()->routeIs('public.map') ? 'bg-[#5A7A9A]/40 text-white ring-1 ring-[#69BFEF]/60 font-bold' : 'text-[#EFF0F0]/75 hover:text-white hover:bg-white/10' }}"
                   title="Peta Kerawanan">
                    <div class="sidebar-icon-box shrink-0 {{ request()->routeIs('public.map') ? 'text-[#69BFEF]' : '' }}">
                        <svg class="w-5 h-5 transition-transform duration-300 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                        </svg>
                    </div>
                    <div class="sidebar-text text-xs whitespace-nowrap overflow-hidden">
                        <span>Peta Kerawanan</span>
                    </div>
                    <div class="sidebar-popup">
                        <div class="bg-[#151C4B] text-[#EFF0F0] text-xs font-bold px-3 py-1.5 rounded-xl shadow-2xl border border-[#69BFEF]/45 flex items-center gap-1.5 backdrop-blur-md relative">
                            <span class="absolute -left-1.5 top-1/2 -translate-y-1/2 w-0 h-0 border-solid border-r-[#151C4B] border-r-[6px] border-y-transparent border-y-[4px] border-l-0"></span>
                            <span>Peta Kerawanan</span>
                        </div>
                    </div>
                </a>

                <!-- 2. + Lapor Banjir (Fitur Buat Laporan) -->
                <a href="{{ route('warga.lapor') }}" 
                   class="sidebar-nav-item relative flex items-center glow-hover group {{ request()->routeIs('warga.lapor') ? 'bg-[#5A7A9A]/40 text-white ring-1 ring-[#69BFEF]/60 font-bold' : 'text-[#EFF0F0]/75 hover:text-white hover:bg-white/10' }}"
                   title="Lapor Banjir">
                    <div class="sidebar-icon-box shrink-0 text-[#69BFEF]">
                        <svg class="w-5 h-5 transition-transform duration-300 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                    </div>
                    <div class="sidebar-text text-xs whitespace-nowrap overflow-hidden">
                        <span>+ Lapor Banjir</span>
                    </div>
                    <div class="sidebar-popup">
                        <div class="bg-[#151C4B] text-[#EFF0F0] text-xs font-bold px-3 py-1.5 rounded-xl shadow-2xl border border-[#69BFEF]/45 flex items-center gap-1.5 backdrop-blur-md relative">
                            <span class="absolute -left-1.5 top-1/2 -translate-y-1/2 w-0 h-0 border-solid border-r-[#151C4B] border-r-[6px] border-y-transparent border-y-[4px] border-l-0"></span>
                            <span>+ Lapor Banjir</span>
                        </div>
                    </div>
                </a>

                <!-- 3. Riwayat Laporan -->
                <a href="{{ route('warga.laporan-saya') }}" 
                   class="sidebar-nav-item relative flex items-center glow-hover group {{ request()->routeIs('warga.laporan-saya') ? 'bg-[#5A7A9A]/40 text-white ring-1 ring-[#69BFEF]/60 font-bold' : 'text-[#EFF0F0]/75 hover:text-white hover:bg-white/10' }}"
                   title="Riwayat Laporan">
                    <div class="sidebar-icon-box shrink-0 {{ request()->routeIs('warga.laporan-saya') ? 'text-[#69BFEF]' : '' }}">
                        <svg class="w-5 h-5 transition-transform duration-300 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                        </svg>
                    </div>
                    <div class="sidebar-text text-xs whitespace-nowrap overflow-hidden">
                        <span>Riwayat Laporan</span>
                    </div>
                    <div class="sidebar-popup">
                        <div class="bg-[#151C4B] text-[#EFF0F0] text-xs font-bold px-3 py-1.5 rounded-xl shadow-2xl border border-[#69BFEF]/45 flex items-center gap-1.5 backdrop-blur-md relative">
                            <span class="absolute -left-1.5 top-1/2 -translate-y-1/2 w-0 h-0 border-solid border-r-[#151C4B] border-r-[6px] border-y-transparent border-y-[4px] border-l-0"></span>
                            <span>Riwayat Laporan</span>
                        </div>
                    </div>
                </a>

                <!-- 4. Info Posko & Evakuasi -->
                <a href="{{ route('posko.index') }}" 
                   class="sidebar-nav-item relative flex items-center glow-hover group {{ request()->routeIs('posko.index') ? 'bg-[#5A7A9A]/40 text-white ring-1 ring-[#69BFEF]/60 font-bold' : 'text-[#EFF0F0]/75 hover:text-white hover:bg-white/10' }}"
                   title="Info Posko & Evakuasi">
                    <div class="sidebar-icon-box shrink-0 {{ request()->routeIs('posko.index') ? 'text-[#69BFEF]' : '' }}">
                        <svg class="w-5 h-5 transition-transform duration-300 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                        </svg>
                    </div>
                    <div class="sidebar-text text-xs whitespace-nowrap overflow-hidden">
                        <span>Info Posko & Evakuasi</span>
                    </div>
                    <div class="sidebar-popup">
                        <div class="bg-[#151C4B] text-[#EFF0F0] text-xs font-bold px-3 py-1.5 rounded-xl shadow-2xl border border-[#69BFEF]/45 flex items-center gap-1.5 backdrop-blur-md relative">
                            <span class="absolute -left-1.5 top-1/2 -translate-y-1/2 w-0 h-0 border-solid border-r-[#151C4B] border-r-[6px] border-y-transparent border-y-[4px] border-l-0"></span>
                            <span>Info Posko & Evakuasi</span>
                        </div>
                    </div>
                </a>

                <!-- 5. Panduan Siaga Banjir -->
                <a href="{{ route('panduan.index') }}" 
                   class="sidebar-nav-item relative flex items-center glow-hover group {{ request()->routeIs('panduan.index') ? 'bg-[#5A7A9A]/40 text-white ring-1 ring-[#69BFEF]/60 font-bold' : 'text-[#EFF0F0]/75 hover:text-white hover:bg-white/10' }}"
                   title="Panduan Siaga Banjir">
                    <div class="sidebar-icon-box shrink-0 {{ request()->routeIs('panduan.index') ? 'text-[#69BFEF]' : '' }}">
                        <svg class="w-5 h-5 transition-transform duration-300 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                        </svg>
                    </div>
                    <div class="sidebar-text text-xs whitespace-nowrap overflow-hidden">
                        <span>Panduan Siaga Banjir</span>
                    </div>
                    <div class="sidebar-popup">
                        <div class="bg-[#151C4B] text-[#EFF0F0] text-xs font-bold px-3 py-1.5 rounded-xl shadow-2xl border border-[#69BFEF]/45 flex items-center gap-1.5 backdrop-blur-md relative">
                            <span class="absolute -left-1.5 top-1/2 -translate-y-1/2 w-0 h-0 border-solid border-r-[#151C4B] border-r-[6px] border-y-transparent border-y-[4px] border-l-0"></span>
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
                @php
                    $bpbdPendingReportsCount = \App\Models\FloodReport::where('status', \App\Models\FloodReport::STATUS_MENUNGGU)->count();
                @endphp
                <!-- ======================================================== -->
                <!-- 3. SUSUNAN MENU KHUSUS ADMIN KABUPATEN (EXECUTIVE COBALT)-->
                <!-- ======================================================== -->
                <!-- 1. Dashboard Kabupaten -->
                <a href="{{ route('bpbd.dashboard') }}" 
                   class="sidebar-nav-item relative flex items-center glow-hover group {{ request()->routeIs('bpbd.dashboard') ? 'bg-[#3A539F] text-white ring-1 ring-[#C2CCDF]/60 font-bold shadow-md' : 'text-[#C2CCDF] hover:text-white hover:bg-white/10' }}"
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
                        <div class="bg-[#1F2C5D] text-white text-xs font-bold px-3 py-1.5 rounded-xl shadow-2xl border border-[#C2CCDF]/50 relative">
                            <span class="absolute -left-1.5 top-1/2 -translate-y-1/2 w-0 h-0 border-solid border-r-[#1F2C5D] border-r-[6px] border-y-transparent border-y-[4px] border-l-0"></span>
                            <span>Dashboard Kabupaten</span>
                        </div>
                    </div>
                </a>

                <!-- 2. Peta Sebaran Kabupaten -->
                <a href="{{ route('bpbd.peta') }}" 
                   class="sidebar-nav-item relative flex items-center glow-hover group {{ request()->routeIs('bpbd.peta') ? 'bg-[#3A539F] text-white ring-1 ring-[#C2CCDF]/60 font-bold shadow-md' : 'text-[#C2CCDF] hover:text-white hover:bg-white/10' }}"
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
                        <div class="bg-[#1F2C5D] text-white text-xs font-bold px-3 py-1.5 rounded-xl shadow-2xl border border-[#C2CCDF]/50 relative">
                            <span class="absolute -left-1.5 top-1/2 -translate-y-1/2 w-0 h-0 border-solid border-r-[#1F2C5D] border-r-[6px] border-y-transparent border-y-[4px] border-l-0"></span>
                            <span>Peta Sebaran</span>
                        </div>
                    </div>
                </a>

                <!-- 3. Semua Laporan Banjir -->
                <a href="{{ route('bpbd.laporan') }}" 
                   class="sidebar-nav-item relative flex items-center glow-hover group {{ request()->routeIs('bpbd.laporan') ? 'bg-[#3A539F] text-white ring-1 ring-[#C2CCDF]/60 font-bold shadow-md' : 'text-[#C2CCDF] hover:text-white hover:bg-white/10' }}"
                   title="Semua Laporan Banjir">
                    <div class="sidebar-icon-box relative shrink-0">
                        <svg class="w-5 h-5 transition-transform duration-300 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                        </svg>
                        @if($bpbdPendingReportsCount > 0)
                            <span class="sidebar-icon-badge absolute top-1 right-1 min-w-[16px] h-4 px-1 rounded-full bg-red-500 text-white text-[9px] font-black flex items-center justify-center leading-none shadow-sm">{{ $bpbdPendingReportsCount > 99 ? '99+' : $bpbdPendingReportsCount }}</span>
                        @endif
                    </div>
                    <div class="sidebar-text text-xs whitespace-nowrap overflow-hidden flex items-center gap-1.5">
                        <span>Semua Laporan</span>
                        @if($bpbdPendingReportsCount > 0)
                            <span class="px-1.5 py-0.5 rounded-full bg-red-500 text-white text-[10px] font-black leading-none">{{ $bpbdPendingReportsCount > 99 ? '99+' : $bpbdPendingReportsCount }}</span>
                        @endif
                    </div>
                    <div class="sidebar-popup">
                        <div class="bg-[#1F2C5D] text-white text-xs font-bold px-3 py-1.5 rounded-xl shadow-2xl border border-[#C2CCDF]/50 relative">
                            <span class="absolute -left-1.5 top-1/2 -translate-y-1/2 w-0 h-0 border-solid border-r-[#1F2C5D] border-r-[6px] border-y-transparent border-y-[4px] border-l-0"></span>
                            <span>Semua Laporan{{ $bpbdPendingReportsCount > 0 ? " ({$bpbdPendingReportsCount} Menunggu)" : '' }}</span>
                        </div>
                    </div>
                </a>

                <!-- 4. Data Posko & Wilayah -->
                <a href="{{ route('bpbd.posko') }}" 
                   class="sidebar-nav-item relative flex items-center glow-hover group {{ request()->routeIs('bpbd.posko') ? 'bg-[#3A539F] text-white ring-1 ring-[#C2CCDF]/60 font-bold shadow-md' : 'text-[#C2CCDF] hover:text-white hover:bg-white/10' }}"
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
                        <div class="bg-[#1F2C5D] text-white text-xs font-bold px-3 py-1.5 rounded-xl shadow-2xl border border-[#C2CCDF]/50 relative">
                            <span class="absolute -left-1.5 top-1/2 -translate-y-1/2 w-0 h-0 border-solid border-r-[#1F2C5D] border-r-[6px] border-y-transparent border-y-[4px] border-l-0"></span>
                            <span>Data Posko</span>
                        </div>
                    </div>
                </a>

                <!-- 5. Manajemen Akun & Operator -->
                <a href="{{ route('bpbd.operator') }}" 
                   class="sidebar-nav-item relative flex items-center glow-hover group {{ request()->routeIs('bpbd.operator*') ? 'bg-[#3A539F] text-white ring-1 ring-[#C2CCDF]/60 font-bold shadow-md' : 'text-[#C2CCDF] hover:text-white hover:bg-white/10' }}"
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
                        <div class="bg-[#1F2C5D] text-white text-xs font-bold px-3 py-1.5 rounded-xl shadow-2xl border border-[#C2CCDF]/50 relative">
                            <span class="absolute -left-1.5 top-1/2 -translate-y-1/2 w-0 h-0 border-solid border-r-[#1F2C5D] border-r-[6px] border-y-transparent border-y-[4px] border-l-0"></span>
                            <span>Manajemen Operator</span>
                        </div>
                    </div>
                </a>
            @endif

            @php
                $unreadNotifCount = auth()->user()->unreadNotifications()->count();
                $navActiveClass = auth()->user()->isOperatorDesa()
                    ? 'bg-gradient-to-r from-[#35ACBE] to-[#258B9B] text-white ring-1 ring-[#7DE2DF]/50 active-glow font-bold shadow-md'
                    : (auth()->user()->isAdminBpbd() || auth()->user()->role === 'admin'
                        ? 'bg-[#3A539F] text-white ring-1 ring-[#C2CCDF]/60 font-bold shadow-md'
                        : 'bg-[#5A7A9A]/40 text-white ring-1 ring-[#69BFEF]/60 font-bold');
                $navIdleClass = auth()->user()->isOperatorDesa()
                    ? 'text-slate-300 hover:text-white hover:bg-white/10'
                    : (auth()->user()->isAdminBpbd() || auth()->user()->role === 'admin'
                        ? 'text-[#C2CCDF] hover:text-white hover:bg-white/10'
                        : 'text-[#EFF0F0]/75 hover:text-white hover:bg-white/10');
                $popupBoxClass = auth()->user()->isOperatorDesa()
                    ? 'bg-[#1A1D2E] text-[#F9FAFB] border-[#7DE2DF]/40'
                    : (auth()->user()->isAdminBpbd() || auth()->user()->role === 'admin'
                        ? 'bg-[#1F2C5D] text-white border-[#C2CCDF]/50'
                        : 'bg-[#151C4B] text-[#EFF0F0] border-[#69BFEF]/45');
                $popupArrowClass = auth()->user()->isOperatorDesa()
                    ? 'border-r-[#1A1D2E]'
                    : (auth()->user()->isAdminBpbd() || auth()->user()->role === 'admin'
                        ? 'border-r-[#1F2C5D]'
                        : 'border-r-[#151C4B]');
                $dividerClass = auth()->user()->isOperatorDesa()
                    ? 'bg-[#7DE2DF]/20'
                    : (auth()->user()->isAdminBpbd() || auth()->user()->role === 'admin'
                        ? 'bg-[#C2CCDF]/25'
                        : 'bg-[#69BFEF]/20');
            @endphp

            <div class="w-full h-px {{ $dividerClass }} my-1"></div>

            <!-- Notifikasi -->
            <a href="{{ route('notifications.index') }}"
               class="sidebar-nav-item relative flex items-center glow-hover group {{ request()->routeIs('notifications.*') ? $navActiveClass : $navIdleClass }}"
               title="Notifikasi">
                <div class="sidebar-icon-box relative shrink-0">
                    <svg class="w-5 h-5 transition-transform duration-300 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                    </svg>
                    @if($unreadNotifCount > 0)
                        <span class="sidebar-icon-badge absolute top-1 right-1 min-w-[16px] h-4 px-1 rounded-full bg-red-500 text-white text-[9px] font-black flex items-center justify-center leading-none shadow-sm">{{ $unreadNotifCount > 99 ? '99+' : $unreadNotifCount }}</span>
                    @endif
                </div>
                <div class="sidebar-text text-xs whitespace-nowrap overflow-hidden flex items-center gap-1.5">
                    <span>Notifikasi</span>
                    @if($unreadNotifCount > 0)
                        <span class="px-1.5 py-0.5 rounded-full bg-red-500 text-white text-[10px] font-black leading-none">{{ $unreadNotifCount > 99 ? '99+' : $unreadNotifCount }}</span>
                    @endif
                </div>
                <div class="sidebar-popup">
                    <div class="{{ $popupBoxClass }} text-xs font-bold px-3 py-1.5 rounded-xl shadow-2xl border relative">
                        <span class="absolute -left-1.5 top-1/2 -translate-y-1/2 w-0 h-0 border-solid {{ $popupArrowClass }} border-r-[6px] border-y-transparent border-y-[4px] border-l-0"></span>
                        <span>Notifikasi{{ $unreadNotifCount > 0 ? " ({$unreadNotifCount})" : '' }}</span>
                    </div>
                </div>
            </a>

            <!-- Profil & Kata Sandi -->
            <a href="{{ route('profile.edit') }}"
               class="sidebar-nav-item relative flex items-center glow-hover group {{ request()->routeIs('profile.*') ? $navActiveClass : $navIdleClass }}"
               title="Profil & Sandi">
                <div class="sidebar-icon-box shrink-0">
                    <svg class="w-5 h-5 transition-transform duration-300 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                    </svg>
                </div>
                <div class="sidebar-text text-xs whitespace-nowrap overflow-hidden">
                    <span>Profil &amp; Sandi</span>
                </div>
                <div class="sidebar-popup">
                    <div class="{{ $popupBoxClass }} text-xs font-bold px-3 py-1.5 rounded-xl shadow-2xl border relative">
                        <span class="absolute -left-1.5 top-1/2 -translate-y-1/2 w-0 h-0 border-solid {{ $popupArrowClass }} border-r-[6px] border-y-transparent border-y-[4px] border-l-0"></span>
                        <span>Profil &amp; Sandi</span>
                    </div>
                </div>
            </a>
        </nav>
    </aside>
    <script>
        try {
            if (localStorage.getItem('sidebar_state') === 'expanded') {
                const sb = document.getElementById('main-sidebar');
                const ic = document.getElementById('toggle-icon');
                if (sb) {
                    sb.classList.add('sidebar-no-transition');
                    sb.classList.remove('is-collapsed');
                    sb.classList.add('is-expanded');
                    if (ic) ic.style.transform = 'rotate(180deg)';
                    requestAnimationFrame(() => requestAnimationFrame(() => sb.classList.remove('sidebar-no-transition')));
                }
            }
        } catch (e) {}
    </script>

    <!-- HEADER MOBILE KHUSUS PENGGUNA LOGIN (NOTIFIKASI & PROFIL) -->
    <header class="native-safe-top md:hidden w-full rounded-2xl px-3.5 py-2.5 text-white shadow-md flex items-center justify-between gap-3 no-print"
            @if(auth()->user()->isOperatorDesa())
                style="background: linear-gradient(135deg, #1A1D2E 0%, #111320 100%); border: 1px solid rgba(125, 226, 223, 0.25);"
            @elseif(auth()->user()->isAdminBpbd())
                style="background: linear-gradient(135deg, #1F2C5D 0%, #162047 100%); border: 1px solid rgba(194, 204, 223, 0.25);"
            @else
                style="background: linear-gradient(135deg, #151C4B 0%, #0E1438 100%); border: 1px solid rgba(105, 191, 239, 0.25);"
            @endif>
        <a href="{{ route('public.map') }}" class="flex items-center gap-2 min-w-0">
            <div class="w-8 h-8 rounded-lg bg-white p-1 flex items-center justify-center shrink-0">
                <img src="{{ asset('images/logo.png') }}" alt="Logo JageSambas" class="w-full h-full object-contain">
            </div>
            <div class="truncate">
                <span class="font-extrabold text-xs tracking-tight block leading-tight">JageSambas</span>
                <span class="text-[10px] opacity-80 block leading-none truncate">{{ auth()->user()->name }}</span>
            </div>
        </a>
        <div class="flex items-center gap-2 shrink-0">
            <a href="{{ route('notifications.index') }}"
               class="relative w-9 h-9 rounded-xl bg-white/10 hover:bg-white/20 flex items-center justify-center transition-colors {{ request()->routeIs('notifications.*') ? 'ring-1 ring-white/70 bg-white/20' : '' }}"
               title="Notifikasi">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                </svg>
                @if($unreadNotifCount > 0)
                    <span class="absolute -top-1 -right-1 min-w-[16px] h-4 px-1 rounded-full bg-red-500 text-white text-[9px] font-black flex items-center justify-center leading-none shadow-sm">{{ $unreadNotifCount > 99 ? '99+' : $unreadNotifCount }}</span>
                @endif
            </a>
            @include('components.profile-badge')
        </div>
    </header>
    @endauth

    <!-- AREA KONTEN UTAMA: MELEBAR PENUH DI DESKTOP PADA MODE GUEST (TANPA SIDEBAR) -->
    <main class="{{ auth()->check() ? 'flex-1 flex flex-col min-w-0 space-y-4 pb-28 md:pb-6' : 'flex-1 flex flex-col min-w-0 px-3 md:px-5 py-4 space-y-4 pb-28 lg:pb-6 w-full' }}">
        
        @if(session('success'))
            <div class="rounded-2xl bg-[#E3EED4] border border-[#AEC3B0] text-[#0F2A1D] px-4 py-3 text-sm font-semibold shadow-sm flex items-center justify-between">
                <span>{{ session('success') }}</span>
                <button onclick="this.parentElement.remove()" class="text-[#375534] hover:text-black font-bold">&times;</button>
            </div>
        @endif

        @if(session('info'))
            <div class="rounded-2xl bg-sky-50 border border-sky-200 text-sky-900 px-4 py-3 text-sm font-semibold shadow-sm flex items-center justify-between">
                <span>{{ session('info') }}</span>
                <button onclick="this.parentElement.remove()" class="text-sky-700 hover:text-sky-950 font-bold">&times;</button>
            </div>
        @endif

        @if(session('error'))
            <div class="rounded-2xl bg-red-50 border border-red-200 text-red-800 px-4 py-3 text-sm font-semibold shadow-sm flex items-center justify-between">
                <span>{{ session('error') }}</span>
                <button onclick="this.parentElement.remove()" class="text-red-600 hover:text-red-900 font-bold">&times;</button>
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
        <!-- MODE WARGA: PALET NOGUCHI BLUE (#151C4B, #5A7A9A, #69BFEF, #EFF0F0) -->
        <nav class="native-bottom-nav md:hidden fixed bottom-0 inset-x-0 h-16 border-t border-[#69BFEF]/25 shadow-2xl z-50 flex items-center justify-around px-1.5 select-none"
             style="background: linear-gradient(180deg, #151C4B 0%, #0E1438 100%);">
            <!-- 1. Peta -->
            <a href="{{ route('public.map') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ request()->routeIs('public.map') ? 'text-[#69BFEF] font-bold' : 'text-[#EFF0F0]/75 hover:text-white' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                </svg>
                <span class="text-[10px] mt-0.5">Peta</span>
            </a>

            <!-- 2. Riwayat -->
            <a href="{{ route('warga.laporan-saya') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ request()->routeIs('warga.laporan-saya') ? 'text-[#69BFEF] font-bold' : 'text-[#EFF0F0]/75 hover:text-white' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                </svg>
                <span class="text-[10px] mt-0.5">Riwayat</span>
            </a>

            <!-- 3. + Lapor (Tombol Tengah Menonjol & Terapung) -->
            <a href="{{ route('warga.lapor') }}" 
               class="-mt-5 flex flex-col items-center group relative z-10 px-1.5 shrink-0">
                <div class="w-12 h-12 rounded-full bg-[#5A7A9A] border-2 border-[#69BFEF] text-white shadow-xl flex items-center justify-center transition-all duration-200 group-hover:scale-105 group-hover:bg-[#69BFEF] group-hover:text-[#151C4B] active:scale-95">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                    </svg>
                </div>
                <span class="text-[10px] font-extrabold text-[#EFF0F0] mt-0.5 tracking-tight">+ Lapor</span>
            </a>

            <!-- 4. Posko -->
            <a href="{{ route('posko.index') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ request()->routeIs('posko.index') ? 'text-[#69BFEF] font-bold' : 'text-[#EFF0F0]/75 hover:text-white' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                </svg>
                <span class="text-[10px] mt-0.5">Posko</span>
            </a>

            <!-- 5. Panduan -->
            <a href="{{ route('panduan.index') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ request()->routeIs('panduan.index') ? 'text-[#69BFEF] font-bold' : 'text-[#EFF0F0]/75 hover:text-white' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                </svg>
                <span class="text-[10px] mt-0.5">Panduan</span>
            </a>
        </nav>
        @elseif(auth()->user()->isOperatorDesa())
        <!-- MODE OPERATOR DESA -->
        <nav class="native-bottom-nav md:hidden fixed bottom-0 inset-x-0 h-16 border-t border-[#7DE2DF]/30 shadow-2xl z-50 flex items-center justify-around px-2 select-none no-print"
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
        <!-- MODE ADMIN BPBD (EXECUTIVE COBALT & NAVY) -->
        <nav class="native-bottom-nav md:hidden fixed bottom-0 inset-x-0 h-16 border-t border-[#C2CCDF]/25 shadow-2xl z-50 flex items-center justify-around px-2 select-none"
             style="background: linear-gradient(180deg, #1F2C5D 0%, #162047 100%);">
            <!-- 1. Komando -->
            <a href="{{ route('bpbd.dashboard') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ request()->routeIs('bpbd.dashboard') ? 'text-white font-bold' : 'text-[#C2CCDF] hover:text-white' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                </svg>
                <span class="text-[10px] mt-0.5">Dashboard</span>
            </a>

            <!-- 2. Peta Sebaran -->
            <a href="{{ route('bpbd.peta') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ request()->routeIs('bpbd.peta') ? 'text-white font-bold' : 'text-[#C2CCDF] hover:text-white' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                </svg>
                <span class="text-[10px] mt-0.5">Peta</span>
            </a>

            <!-- 3. Laporan -->
            <a href="{{ route('bpbd.laporan') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ request()->routeIs('bpbd.laporan') ? 'text-white font-bold' : 'text-[#C2CCDF] hover:text-white' }}">
                <div class="relative">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                    </svg>
                    @if(($bpbdPendingReportsCount ?? 0) > 0)
                        <span class="absolute -top-1 -right-2 min-w-[15px] h-3.5 px-1 rounded-full bg-red-500 text-white text-[8px] font-black flex items-center justify-center leading-none">{{ $bpbdPendingReportsCount > 99 ? '99+' : $bpbdPendingReportsCount }}</span>
                    @endif
                </div>
                <span class="text-[10px] mt-0.5">Laporan</span>
            </a>

            <!-- 4. Posko -->
            <a href="{{ route('bpbd.posko') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ request()->routeIs('bpbd.posko') ? 'text-white font-bold' : 'text-[#C2CCDF] hover:text-white' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                </svg>
                <span class="text-[10px] mt-0.5">Posko</span>
            </a>

            <!-- 5. Operator -->
            <a href="{{ route('bpbd.operator') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ request()->routeIs('bpbd.operator*') ? 'text-white font-bold' : 'text-[#C2CCDF] hover:text-white' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                </svg>
                <span class="text-[10px] mt-0.5">Operator</span>
            </a>
        </nav>
        @endif
    @else
    <!-- MODE GUEST: PALET НЕБО (PETA, POSKO, PANDUAN, LAPOR) -->
    <nav class="native-bottom-nav lg:hidden fixed bottom-0 inset-x-0 h-16 border-t border-[#98D5EE]/25 shadow-2xl z-50 flex items-center justify-around px-2 select-none"
         style="background: linear-gradient(135deg, #04202E 0%, #0A3C55 60%, #0F5E83 100%);">
        <!-- 1. Peta -->
        <a href="{{ route('public.map') }}" 
           class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ request()->routeIs('public.map') ? 'text-[#4FB3DA] font-bold' : 'text-[#98D5EE] hover:text-[#E1F2FA]' }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
            </svg>
            <span class="text-[10px] mt-0.5">Peta</span>
        </a>

        <!-- 2. Posko -->
        <a href="{{ route('posko.index') }}" 
           class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ request()->routeIs('posko.index') ? 'text-[#4FB3DA] font-bold' : 'text-[#98D5EE] hover:text-[#E1F2FA]' }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
            </svg>
            <span class="text-[10px] mt-0.5">Posko</span>
        </a>

        <!-- 3. Panduan -->
        <a href="{{ route('panduan.index') }}" 
           class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ request()->routeIs('panduan.index') ? 'text-[#4FB3DA] font-bold' : 'text-[#98D5EE] hover:text-[#E1F2FA]' }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
            </svg>
            <span class="text-[10px] mt-0.5">Panduan</span>
        </a>

        <!-- 4. + Lapor (Memicu Modal Peringatan Tamu) -->
        <button type="button" 
                onclick="bukaModalGuest()" 
                class="flex flex-col items-center justify-center flex-1 py-1 transition-colors text-[#E1F2FA] hover:text-white cursor-pointer">
            <div class="w-8 h-8 rounded-full bg-[#0F5E83] text-[#E1F2FA] flex items-center justify-center shadow-md border border-[#98D5EE]/35">
                <svg class="w-4 h-4 font-bold" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                </svg>
            </div>
            <span class="text-[10px] font-bold text-[#E1F2FA] mt-0.5">+ Lapor</span>
        </button>
    </nav>
    @endauth

    <!-- MODAL PERINGATAN FITUR TAMU (НЕБО PALETTE) -->
    <div id="modal-guest-warning" style="display: none;" class="native-sheet-backdrop fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-xs transition-opacity duration-300" onclick="if (event.target === this) tutupModalGuest()">
        <div class="native-sheet-card bg-white border-2 border-[#98D5EE] rounded-3xl p-6 shadow-2xl max-w-md w-full space-y-4 animate-in fade-in zoom-in-95">
            <div class="sm:hidden w-10 h-1 rounded-full bg-slate-300 mx-auto -mt-2 mb-1"></div>
            <!-- Header Modal -->
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-2xl bg-[#E1F2FA] text-[#04202E] flex items-center justify-center text-xl shadow-inner shrink-0 border border-[#98D5EE]">
                        🛡️
                    </div>
                    <div>
                        <h3 class="text-base font-extrabold text-[#04202E] leading-tight">Fitur Khusus Warga</h3>
                        <p class="text-[11px] text-[#0F5E83] font-semibold">Verifikasi Pelaporan Banjir</p>
                    </div>
                </div>
                <button type="button" onclick="tutupModalGuest()" class="w-8 h-8 rounded-xl bg-[#E1F2FA] hover:bg-[#98D5EE]/40 text-[#04202E] flex items-center justify-center text-lg font-bold transition-colors cursor-pointer">
                    &times;
                </button>
            </div>

            <!-- Pesan Peringatan Wajib Sesuai Permintaan -->
            <div class="p-4 rounded-2xl bg-[#E1F2FA]/60 border border-[#98D5EE] text-xs text-[#04202E] space-y-2">
                <p class="font-bold leading-relaxed text-sm">
                    Fitur pelaporan banjir hanya tersedia untuk akun Warga terverifikasi. Silakan Masuk terlebih dahulu.
                </p>
                <p class="text-[11px] text-[#0F5E83] leading-normal">
                    Verifikasi akun diperlukan untuk memastikan keabsahan data laporan titik genangan banjir di wilayah Kabupaten Sambas.
                </p>
            </div>

            <!-- Tombol Aksi Langsung ke Halaman Login & Opsi Daftar -->
            <div class="space-y-2 pt-1">
                <a href="{{ route('login') }}" 
                   class="w-full py-2.5 rounded-xl text-white font-extrabold text-xs shadow-md transition-all flex items-center justify-center gap-2 hover:opacity-95"
                   style="background: linear-gradient(135deg, #04202E 0%, #0A3C55 55%, #0F5E83 100%);">
                    <svg class="w-4 h-4 text-[#E1F2FA]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/>
                    </svg>
                    <span>Masuk ke Akun Warga</span>
                </a>

                <div class="flex items-center justify-between text-xs px-1 pt-1">
                    <a href="{{ route('register') }}" class="font-bold text-[#0F5E83] hover:text-[#04202E] underline">
                        Belum punya akun? Daftar Warga
                    </a>
                    <button type="button" onclick="tutupModalGuest()" class="font-semibold text-slate-500 hover:text-[#04202E] cursor-pointer">
                        Nanti Saja
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL PANDUAN SIAGA BANJIR KABUPATEN SAMBAS -->
    <div id="modal-panduan-banjir" style="display: none;" class="native-sheet-backdrop fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs transition-opacity duration-300" onclick="if (event.target === this) tutupPanduanBanjir()">
        <div class="native-sheet-card bg-white border border-[#AEC3B0]/60 rounded-3xl p-6 shadow-2xl max-w-lg w-full space-y-4 max-h-[90vh] overflow-y-auto">
            <div class="sm:hidden w-10 h-1 rounded-full bg-slate-300 mx-auto -mt-2 mb-1"></div>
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
    <div id="profile-modal" style="display: none;" class="native-sheet-backdrop fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs transition-opacity duration-300" onclick="if (event.target === this) closeProfileModal()">
        <div class="native-sheet-card bg-white border border-[#AEC3B0]/60 rounded-3xl p-6 shadow-2xl max-w-md w-full space-y-5 animate-in fade-in zoom-in-95">
            <div class="sm:hidden w-10 h-1 rounded-full bg-slate-300 mx-auto -mt-2 mb-1"></div>
            <!-- Header Modal -->
            <div class="flex items-center justify-between pb-3 border-b border-[#AEC3B0]/30">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-xl {{ auth()->user()->isOperatorDesa() ? 'bg-[#7DE2DF]/20 text-[#35ACBE]' : (auth()->user()->isAdminBpbd() ? 'bg-[#C2CCDF]/45 text-[#3A539F]' : 'bg-[#69BFEF]/20 text-[#151C4B]') }} flex items-center justify-center font-bold">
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
                     class="w-20 h-20 rounded-3xl {{ auth()->user()->isOperatorDesa() ? 'bg-[#35ACBE] text-white' : (auth()->user()->isAdminBpbd() ? 'bg-[#3A539F] text-white' : 'bg-[#151C4B] text-white') }} flex items-center justify-center text-2xl font-black shadow-md overflow-hidden relative group border-2 border-white ring-2 ring-[#AEC3B0]/50 transition-all duration-300">
                    <img id="modal-preview-img" class="w-full h-full object-cover hidden" src="" alt="Preview PP">
                    <span id="modal-preview-initial">{{ strtoupper(substr(auth()->user()->name, 0, 2)) }}</span>
                </div>

                <div class="flex flex-wrap items-center justify-center gap-2">
                    <!-- Tombol Unggah Foto Baru -->
                    <label class="px-3.5 py-1.5 rounded-xl {{ auth()->user()->isOperatorDesa() ? 'bg-[#35ACBE] hover:bg-[#1A1D2E] text-white' : (auth()->user()->isAdminBpbd() ? 'bg-[#3A539F] hover:bg-[#1F2C5D] text-white' : 'bg-[#151C4B] hover:bg-[#5A7A9A] text-white') }} text-xs font-bold shadow-xs cursor-pointer transition-all flex items-center gap-1.5">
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
                    <button type="button" onclick="setAvatarBgColor('#3A539F')" class="w-7 h-7 rounded-full bg-[#3A539F] border-2 border-white shadow-xs hover:scale-110 transition-transform" title="Royal Cobalt (Admin)"></button>
                    <button type="button" onclick="setAvatarBgColor('#1F2C5D')" class="w-7 h-7 rounded-full bg-[#1F2C5D] border-2 border-white shadow-xs hover:scale-110 transition-transform" title="Deep Navy (Admin)"></button>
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

    @unless(request()->routeIs('login', 'register', 'otp.show', 'password.request', 'password.reset'))
        @include('components.bpbd-assistant-widget')
    @endunless

    <!-- SCRIPT EXPANDABLE SIDEBAR, PROFIL & GUEST MODAL -->
    <script>
        // State Avatar Foto Profil (PP) & Pilihan Warna Bebas Berdasarkan Akun User
        @auth
        const currentUserId = '{{ auth()->id() }}';
        const userPpKey = 'jagesambas_pp_' + currentUserId;
        const userColorKey = 'jagesambas_avatar_color_' + currentUserId;
        const defaultRoleColor = '{{ auth()->user()->isOperatorDesa() ? "#35ACBE" : (auth()->user()->isAdminBpbd() ? "#3A539F" : "#151C4B") }}';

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
            const sidebar = document.getElementById('main-sidebar');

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

            // Registrasi Service Worker PWA (Network-First + Offline Darurat)
            if ('serviceWorker' in navigator) {
                window.addEventListener('load', () => {
                    navigator.serviceWorker.register('{{ asset('sw.js') }}').catch(() => {});
                });
            }
        });

        // Tutup semua modal, dropdown, & laci asisten dengan tombol Escape (Windows Fluent UX)
        document.addEventListener('keydown', (e) => {
            if (e.key !== 'Escape') return;
            tutupModalGuest();
            tutupPanduanBanjir();
            if (typeof closeProfileModal === 'function') closeProfileModal();

            document.querySelectorAll('.profile-menu-dropdown').forEach(m => m.classList.add('hidden'));
            document.querySelectorAll('.profile-chevron-icon').forEach(c => c.style.transform = 'rotate(0deg)');

            const assistantPanel = document.getElementById('bpbd-assistant-panel');
            if (assistantPanel && !assistantPanel.classList.contains('hidden') && typeof toggleBpbdAssistant === 'function') {
                toggleBpbdAssistant();
            }
        });
    </script>
    @stack('scripts')
</body>
</html>
