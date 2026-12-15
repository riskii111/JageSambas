<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover, interactive-widget=resizes-content">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php
        $nativeThemeColor = auth()->check()
            ? (auth()->user()->isAdminBpbd() ? '#0F1E33' : '#162A45')
            : '#FFFFFF';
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
        .maplibregl-popup:not(.lapor-hover-popup) {
            max-width: min(300px, 86vw) !important;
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
        .jage-pop { font-size: 11.5px; line-height: 1.4; color: #0F172A; width: 100%; box-sizing: border-box; }
        .jage-pop-head { padding-right: 28px; }
        .jage-pop-badge {
            display: inline-flex; align-items: center; gap: 4px;
            padding: 2px 8px; border-radius: 9999px;
            font-size: 9.5px; font-weight: 800; letter-spacing: 0.02em;
            margin-bottom: 4px;
        }
        .jage-pop-badge--official { background: #ECFDF5; color: #065F46; border: 1px solid #A7F3D0; }
        .jage-pop-badge--flood { background: #F5F3FF; color: #6D28D9; border: 1px solid #DDD6FE; }
        .jage-pop-badge--district { background: #F5F7FA; color: #162A45; border: 1px solid #DCE3EC; }
        .jage-pop-badge--pda { background: #FFF3E8; color: #EA580C; border: 1px solid #FDBA74; }
        .jage-pop-title { font-size: 13px; font-weight: 800; color: #0F172A; line-height: 1.28; margin: 0; }
        .jage-pop-sub { font-size: 10.5px; color: #64748B; margin-top: 2px; font-weight: 500; }
        .jage-pop-stat {
            margin-top: 7px; padding: 7px 9px; border-radius: 11px;
            background: #F8FAFC; border: 1px solid #E2E8F0;
        }
        .jage-pop-stat-row { display: flex; align-items: center; justify-content: space-between; gap: 8px; font-size: 10.5px; }
        .jage-pop-bar { margin-top: 5px; height: 4px; width: 100%; border-radius: 9999px; background: #E2E8F0; overflow: hidden; }
        .jage-pop-bar > span { display: block; height: 100%; border-radius: 9999px; background: linear-gradient(90deg, #0284C7, #38BDF8); }
        .jage-pop-actions { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 6px; margin-top: 8px; width: 100%; }
        .jage-pop-btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 4px;
            min-width: 0; max-width: 100%; box-sizing: border-box;
            padding: 6px 8px; border-radius: 9px; font-size: 10.5px; font-weight: 700; line-height: 1.25;
            text-decoration: none; text-align: center; border: 1px solid transparent; cursor: pointer;
            transition: background-color 0.15s ease, border-color 0.15s ease, transform 0.12s ease;
            white-space: normal; overflow-wrap: anywhere;
        }
        .jage-pop-btn:active { transform: scale(0.97); }
        .jage-pop-btn--primary { grid-column: 1 / -1; background: #162A45; color: #FFFFFF; }
        .jage-pop-btn--primary:hover { background: #1E3A5F; }
        .jage-pop-btn--gmaps { background: #ECFDF5; color: #047857; border-color: #A7F3D0; }
        .jage-pop-btn--gmaps:hover { background: #D1FAE5; }
        .jage-pop-btn--sv { background: #F1F5F9; color: #1E293B; border-color: #CBD5E1; }
        .jage-pop-btn--sv:hover { background: #E2E8F0; }

        /* ======================================================== */
        /* PALET WARNA KHUSUS PENGGUNA GUEST (60% WHITE, 30% DEEP NAVY #162A45, 10% WARM ORANGE #F26513) */
        /* ======================================================== */
        body.guest-mode {
            background-color: #F8F9FB !important;
            color: #162A45 !important;
        }

        /* Card Backgrounds & Borders */
        body.guest-mode .bg-white {
            background-color: #FFFFFF !important;
            border-color: #E5E9F0 !important;
        }
        body.guest-mode .border-\[\#AEC3B0\]\/40,
        body.guest-mode .border-\[\#AEC3B0\]\/45,
        body.guest-mode .border-\[\#AEC3B0\]\/50,
        body.guest-mode .border-\[\#AEC3B0\]\/60,
        body.guest-mode .border-\[\#AEC3B0\]\/70,
        body.guest-mode .border-\[\#AEC3B0\]\/35,
        body.guest-mode .border-\[\#AEC3B0\]\/30,
        body.guest-mode .border-\[\#AEC3B0\]\/25,
        body.guest-mode .border-\[\#AEC3B0\]\/20,
        body.guest-mode .border-\[\#AEC3B0\],
        body.guest-mode .border-\[\#C6B7A2\] {
            border-color: #E5E9F0 !important;
        }

        /* Text Accents Khusus Guest */
        body.guest-mode .text-\[\#0F2A1D\],
        body.guest-mode .text-\[\#531B24\] {
            color: #162A45 !important;
        }
        body.guest-mode .text-\[\#375534\],
        body.guest-mode .text-\[\#6A2931\] {
            color: #1D3557 !important;
        }
        body.guest-mode .text-\[\#6B9071\],
        body.guest-mode .text-\[\#8C535B\] {
            color: #5A6B82 !important;
        }

        /* Surface Backgrounds Khusus Guest */
        body.guest-mode .bg-\[\#E3EED4\],
        body.guest-mode .bg-\[\#E7D8C3\] {
            background: #FFF3E8 !important;
            color: #C2410C !important;
        }
        body.guest-mode .hover\:bg-\[\#E3EED4\]:hover {
            background-color: #FFF3E8 !important;
            color: #C2410C !important;
        }
        body.guest-mode .bg-\[\#F8FAF9\],
        body.guest-mode .bg-\[\#FAF6F0\] {
            background-color: #F5F7FA !important;
        }
        body.guest-mode .bg-\[\#0F2A1D\],
        body.guest-mode .bg-\[\#531B24\] {
            background: #162A45 !important;
            color: #FFFFFF !important;
        }
        body.guest-mode .bg-\[\#375534\] {
            background: #1D3557 !important;
            color: #FFFFFF !important;
        }
        body.guest-mode .hover\:bg-\[\#375534\]:hover,
        body.guest-mode .hover\:bg-\[\#6A2931\]:hover {
            background: #1E3A5F !important;
        }
        body.guest-mode .text-\[\#E3EED4\] {
            color: #FFFFFF !important;
        }

        /* Gradient Grids & Popups Khusus Guest */
        body.guest-mode .from-\[\#0F2A1D\] {
            --tw-gradient-from: #162A45 var(--tw-gradient-from-position) !important;
        }
        body.guest-mode .to-\[\#375534\] {
            --tw-gradient-to: #1D3557 var(--tw-gradient-to-position) !important;
        }
        body.guest-mode .maplibregl-popup-content {
            border: 1px solid #E5E9F0 !important;
            box-shadow: 0 12px 28px -6px rgba(22, 42, 69, 0.14) !important;
        }
        body.guest-mode .maplibregl-ctrl-group {
            border: 1px solid rgba(203, 213, 225, 0.9) !important;
        }
        /* ======================================================== */
        /* PALET TERPADU 60% PUTIH · 30% DEEP NAVY #162A45 · 10% WARM ORANGE #F26513 */
        /* WARGA · OPERATOR DESA · ADMIN BPBD (SATU IDENTITAS, BEDA KARAKTER PER ROLE) */
        /* ======================================================== */
        body.warga-mode,
        body.operator-mode,
        body.admin-mode {
            background-color: #F8F9FB !important;
            color: #162A45 !important;
        }
        body.warga-mode .bg-white,
        body.operator-mode .bg-white,
        body.admin-mode .bg-white {
            background-color: #FFFFFF !important;
            border-color: #E5E9F0 !important;
        }
        body.warga-mode .border-\[\#AEC3B0\]\/40,
        body.warga-mode .border-\[\#AEC3B0\]\/45,
        body.warga-mode .border-\[\#AEC3B0\]\/50,
        body.warga-mode .border-\[\#AEC3B0\]\/60,
        body.warga-mode .border-\[\#AEC3B0\]\/70,
        body.warga-mode .border-\[\#AEC3B0\]\/35,
        body.warga-mode .border-\[\#AEC3B0\]\/30,
        body.warga-mode .border-\[\#AEC3B0\]\/25,
        body.warga-mode .border-\[\#AEC3B0\]\/20,
        body.warga-mode .border-\[\#AEC3B0\],
        body.operator-mode .border-\[\#AEC3B0\]\/40,
        body.operator-mode .border-\[\#AEC3B0\]\/60,
        body.operator-mode .border-\[\#AEC3B0\]\/30,
        body.operator-mode .border-\[\#AEC3B0\]\/20,
        body.operator-mode .border-\[\#AEC3B0\],
        body.admin-mode .border-\[\#AEC3B0\]\/40,
        body.admin-mode .border-\[\#AEC3B0\]\/50,
        body.admin-mode .border-\[\#AEC3B0\]\/60,
        body.admin-mode .border-\[\#AEC3B0\]\/30,
        body.admin-mode .border-\[\#AEC3B0\]\/20,
        body.admin-mode .border-\[\#AEC3B0\],
        body.admin-mode .border-\[\#C6B7A2\] {
            border-color: #E5E9F0 !important;
        }
        body.warga-mode .text-\[\#0F2A1D\],
        body.operator-mode .text-\[\#0F2A1D\],
        body.admin-mode .text-\[\#0F2A1D\] {
            color: #162A45 !important;
        }
        body.warga-mode .text-\[\#375534\],
        body.operator-mode .text-\[\#375534\],
        body.admin-mode .text-\[\#375534\] {
            color: #1D3557 !important;
        }
        body.warga-mode .text-\[\#6B9071\],
        body.operator-mode .text-\[\#6B9071\],
        body.admin-mode .text-\[\#6B9071\] {
            color: #5A6B82 !important;
        }
        body.warga-mode .bg-\[\#E3EED4\],
        body.operator-mode .bg-\[\#E3EED4\],
        body.admin-mode .bg-\[\#E3EED4\] {
            background-color: #FFF3E8 !important;
            color: #C2410C !important;
        }
        body.warga-mode .hover\:bg-\[\#E3EED4\]:hover,
        body.operator-mode .hover\:bg-\[\#E3EED4\]:hover,
        body.admin-mode .hover\:bg-\[\#E3EED4\]:hover {
            background-color: #FFF3E8 !important;
            color: #C2410C !important;
        }
        body.warga-mode .bg-\[\#F8FAF9\],
        body.operator-mode .bg-\[\#F8FAF9\],
        body.admin-mode .bg-\[\#F8FAF9\] {
            background-color: #F5F7FA !important;
        }
        body.warga-mode .bg-\[\#0F2A1D\],
        body.operator-mode .bg-\[\#0F2A1D\],
        body.admin-mode .bg-\[\#0F2A1D\] {
            background-color: #162A45 !important;
            color: #FFFFFF !important;
        }
        body.warga-mode .bg-\[\#375534\],
        body.operator-mode .bg-\[\#375534\],
        body.admin-mode .bg-\[\#375534\] {
            background-color: #1D3557 !important;
            color: #FFFFFF !important;
        }
        body.warga-mode .hover\:bg-\[\#375534\]:hover,
        body.operator-mode .hover\:bg-\[\#375534\]:hover,
        body.admin-mode .hover\:bg-\[\#375534\]:hover {
            background-color: #1E3A5F !important;
        }
        body.warga-mode .text-\[\#E3EED4\],
        body.operator-mode .text-\[\#E3EED4\],
        body.admin-mode .text-\[\#E3EED4\] {
            color: #FFFFFF !important;
        }
        body.warga-mode .from-\[\#0F2A1D\],
        body.operator-mode .from-\[\#0F2A1D\],
        body.admin-mode .from-\[\#0F2A1D\] {
            --tw-gradient-from: #162A45 var(--tw-gradient-from-position) !important;
        }
        body.warga-mode .to-\[\#375534\],
        body.operator-mode .to-\[\#375534\],
        body.admin-mode .to-\[\#375534\] {
            --tw-gradient-to: #1D3557 var(--tw-gradient-to-position) !important;
        }
        body.warga-mode .maplibregl-popup-content,
        body.operator-mode .maplibregl-popup-content,
        body.admin-mode .maplibregl-popup-content {
            border: 1px solid #E5E9F0 !important;
            box-shadow: 0 12px 28px -6px rgba(22, 42, 69, 0.14) !important;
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
<body class="{{ auth()->check() ? (auth()->user()->isOperatorDesa() ? 'operator-mode bg-[#F8F9FB] text-[#162A45] min-h-screen antialiased flex flex-col md:flex-row p-3 gap-3' : (auth()->user()->isAdminBpbd() ? 'admin-mode bg-[#F8F9FB] text-[#162A45] min-h-screen antialiased flex flex-col md:flex-row p-3 gap-3' : 'warga-mode bg-[#F8F9FB] text-[#162A45] min-h-screen antialiased flex flex-col md:flex-row p-3 gap-3')) : 'guest-mode bg-[#F8F9FB] text-[#162A45] min-h-screen antialiased flex flex-col' }}">

    @guest
    <!-- ======================================================== -->
    <!-- TOP NAVIGATION BAR PENUH KHUSUS MODE GUEST (60% WHITE · NAVY #162A45 · ORANGE #F26513) -->
    <!-- ======================================================== -->
    <header class="native-safe-top w-full sticky top-0 z-50 bg-white/95 backdrop-blur-md shadow-2xs border-b border-[#E5E9F0]">
        <div class="w-full px-3 sm:px-4 lg:px-6 h-16 flex items-center justify-between gap-2 lg:gap-4 min-w-0">
            
            <!-- Sisi Kiri: Logo JageSambas + Subjudul -->
            <a href="{{ route('public.map') }}" class="flex items-center gap-3 shrink-0 group outline-none">
                <div class="w-10 h-10 rounded-xl bg-[#FFF3E8] p-1.5 flex items-center justify-center border border-[#FDBA74]/60 shadow-2xs transition-transform duration-200 group-hover:scale-105">
                    <img src="{{ asset('images/logo.png') }}" alt="Logo JageSambas" class="w-full h-full object-contain">
                </div>
                <div>
                    <h1 class="text-sm md:text-base font-extrabold text-[#162A45] leading-tight tracking-tight">JageSambas</h1>
                    <p class="text-[10px] md:text-[11px] text-[#5A6B82] font-semibold leading-none mt-0.5">Portal Siaga Banjir Sambas</p>
                </div>
            </a>

            <!-- Sisi Tengah (Desktop - Menu Publik Bersih di Atas Putih) -->
            <nav class="hidden lg:flex items-center gap-1.5 font-bold text-xs whitespace-nowrap">
                <!-- 1. Peta Kerawanan -->
                <a href="{{ route('public.map') }}" 
                   class="px-3.5 py-2 rounded-xl transition-all flex items-center gap-2 {{ request()->routeIs('public.map') ? 'bg-[#FFF3E8] text-[#EA580C] font-extrabold ring-1 ring-[#FDBA74]/60' : 'text-[#475569] hover:bg-[#F5F7FA] hover:text-[#162A45]' }}">
                    <svg class="w-4 h-4 {{ request()->routeIs('public.map') ? 'text-[#F26513]' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                    </svg>
                    <span>Peta Kerawanan</span>
                </a>

                <!-- 2. Info Posko & Evakuasi -->
                <a href="{{ route('posko.index') }}" 
                   class="px-3.5 py-2 rounded-xl transition-all flex items-center gap-2 {{ request()->routeIs('posko.index') ? 'bg-[#FFF3E8] text-[#EA580C] font-extrabold ring-1 ring-[#FDBA74]/60' : 'text-[#475569] hover:bg-[#F5F7FA] hover:text-[#162A45]' }}">
                    <svg class="w-4 h-4 {{ request()->routeIs('posko.index') ? 'text-[#F26513]' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                    </svg>
                    <span>Info Posko & Evakuasi</span>
                </a>

                <!-- 3. Panduan Siaga Banjir -->
                <a href="{{ route('panduan.index') }}" 
                   class="px-3.5 py-2 rounded-xl transition-all flex items-center gap-2 {{ request()->routeIs('panduan.index') ? 'bg-[#FFF3E8] text-[#EA580C] font-extrabold ring-1 ring-[#FDBA74]/60' : 'text-[#475569] hover:bg-[#F5F7FA] hover:text-[#162A45]' }}">
                    <svg class="w-4 h-4 {{ request()->routeIs('panduan.index') ? 'text-[#F26513]' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                    </svg>
                    <span>Panduan Siaga Banjir</span>
                </a>
            </nav>

            <!-- Sisi Kanan: CTA Oranye "Lapor Banjir" + Pasangan Seiras "Masuk" & "Daftar" -->
            <div class="flex items-center gap-1.5 sm:gap-2 shrink-0 whitespace-nowrap">
                <!-- CTA Utama Oranye "Lapor Banjir" (Satu-satunya Aksen Solid 10%) -->
                <button type="button" 
                        onclick="bukaModalGuest()" 
                        class="hidden lg:inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#F26513] hover:bg-[#D9530A] text-white font-extrabold text-xs shadow-xs hover:shadow-md transition-all duration-200 cursor-pointer whitespace-nowrap">
                    <svg class="w-4 h-4 text-white shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>Lapor Banjir</span>
                </button>

                <span class="hidden lg:block w-px h-5 bg-[#E5E9F0] mx-0.5" aria-hidden="true"></span>

                <!-- Pasangan Seiras Masuk & Daftar (Mirror Putih Outline ↔ Deep Navy #162A45) -->
                <a href="{{ route('login') }}" 
                   class="inline-flex items-center justify-center px-3 sm:px-3.5 py-1.5 sm:py-2 rounded-xl border text-[11px] sm:text-xs font-extrabold transition-all duration-200 whitespace-nowrap {{ request()->routeIs('login') ? 'bg-[#162A45] text-white border-[#162A45] shadow-xs' : 'bg-white text-[#162A45] border-[#DCE3EC] hover:bg-[#F5F7FA] hover:border-[#162A45]/40' }}">
                    Masuk
                </a>

                <a href="{{ route('register') }}" 
                   class="inline-flex items-center justify-center px-3 sm:px-3.5 py-1.5 sm:py-2 rounded-xl border text-[11px] sm:text-xs font-extrabold transition-all duration-200 whitespace-nowrap {{ request()->routeIs('login') ? 'bg-white text-[#162A45] border-[#DCE3EC] hover:bg-[#F5F7FA] hover:border-[#162A45]/40' : 'bg-[#162A45] text-white border-[#162A45] hover:bg-[#1E3A5F] shadow-xs' }}">
                    Daftar
                </a>
            </div>

        </div>
    </header>
    @endguest

    @auth
    <!-- SIDEBAR MENGAMBANG PRESISI DESKTOP (DEEP NAVY #162A45 TERPADU · BEDA AKSEN AKTIF TIAP ROLE) -->
    <aside id="main-sidebar" 
           class="relative is-collapsed hidden md:flex flex-col text-white py-4 px-2.5 shadow-xl shrink-0 sticky top-3 z-40 select-none overflow-visible no-print"
           @if(auth()->user()->isAdminBpbd() || auth()->user()->role === 'admin')
               style="background: linear-gradient(180deg, #0F1E33 0%, #162A45 100%); border: 1px solid rgba(253, 186, 116, 0.22);"
           @else
               style="background: linear-gradient(180deg, #162A45 0%, #0F1E33 100%); border: 1px solid rgba(255, 255, 255, 0.12);"
           @endif>
        
        <!-- Tombol Toggle Collapse (< / >) Menempel Tepat di Garis Tepi Kanan Sidebar (-right-3.5 top-6, Ukuran 28px x 28px) -->
        <button type="button" 
                onclick="toggleSidebar()"
                class="absolute -right-3.5 top-6 w-7 h-7 rounded-full bg-[#162A45] hover:bg-[#F26513] border border-white/25 text-white flex items-center justify-center transition-all duration-200 hover:scale-110 shadow-md z-50 cursor-pointer outline-none no-print"
                title="Buka / Tutup Sidebar">
            <svg id="toggle-icon" class="w-3.5 h-3.5 transition-transform duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/>
            </svg>
        </button>

        <!-- BAGIAN ATAS: LOGO -->
        <div class="flex flex-col gap-2">
            <div class="flex items-center gap-2.5 px-1 overflow-hidden">
                <a href="{{ route('public.map') }}" class="flex items-center gap-2.5 overflow-hidden shrink-0 group outline-none">
                    <!-- Logo dengan Background Putih Bersih -->
                    <div class="w-10 h-10 rounded-xl bg-white border {{ auth()->user()->isAdminBpbd() ? 'border-[#F26513]/70' : (auth()->user()->isOperatorDesa() ? 'border-white/70' : 'border-[#FDBA74]/70') }} shadow-md p-1.5 flex items-center justify-center transition-all duration-300 group-hover:scale-105 shrink-0">
                        <img src="{{ asset('images/logo.png') }}" alt="Logo JageSambas" class="w-full h-full object-contain">
                    </div>
                    <!-- Teks Judul (Muncul Saat Melebar) -->
                    <div class="sidebar-text whitespace-nowrap overflow-hidden">
                        <h2 class="font-extrabold text-sm text-white leading-tight tracking-tight">JageSambas</h2>
                        <p class="text-[10px] {{ auth()->user()->isAdminBpbd() ? 'text-[#FDBA74] font-bold' : 'text-slate-300 font-medium' }}">
                            {{ auth()->user()->isAdminBpbd() ? 'Pusdalops BPBD' : (auth()->user()->isOperatorDesa() ? 'Operator Desa' : 'Siaga Banjir Sambas') }}
                        </p>
                    </div>
                </a>
            </div>

            <div class="w-full h-px bg-white/15 my-1"></div>
        </div>

        <!-- BAGIAN FITUR/NAVIGASI BERDASARKAN ROLE PENGGUNA -->
        <nav class="flex flex-col gap-2 w-full mt-2 overflow-visible relative">
            
            @if(auth()->user()->isWarga())
                <!-- ======================================================== -->
                <!-- 1. MENU WARGA (SIDEBAR DEEP NAVY · AKTIF ORANYE HANGAT)  -->
                <!-- ======================================================== -->
                <!-- 1. Peta Kerawanan -->
                <a href="{{ route('public.map') }}" 
                   class="sidebar-nav-item relative flex items-center glow-hover group {{ request()->routeIs('public.map') ? 'bg-[#F26513]/20 text-white ring-1 ring-[#F26513]/55 font-bold shadow-xs' : 'text-slate-300 hover:text-white hover:bg-white/10' }}"
                   title="Peta Kerawanan">
                    <div class="sidebar-icon-box shrink-0 {{ request()->routeIs('public.map') ? 'text-[#FDBA74]' : '' }}">
                        <svg class="w-5 h-5 transition-transform duration-300 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                        </svg>
                    </div>
                    <div class="sidebar-text text-xs whitespace-nowrap overflow-hidden">
                        <span>Peta Kerawanan</span>
                    </div>
                    <div class="sidebar-popup">
                        <div class="bg-[#162A45] text-white text-xs font-bold px-3 py-1.5 rounded-xl shadow-2xl border border-[#FDBA74]/40 flex items-center gap-1.5 backdrop-blur-md relative">
                            <span class="absolute -left-1.5 top-1/2 -translate-y-1/2 w-0 h-0 border-solid border-r-[#162A45] border-r-[6px] border-y-transparent border-y-[4px] border-l-0"></span>
                            <span>Peta Kerawanan</span>
                        </div>
                    </div>
                </a>

                <!-- 2. + Lapor Banjir (Fitur Buat Laporan) -->
                <a href="{{ route('warga.lapor') }}" 
                   class="sidebar-nav-item relative flex items-center glow-hover group {{ request()->routeIs('warga.lapor') ? 'bg-[#F26513] text-white font-extrabold shadow-md' : 'text-slate-200 hover:text-white hover:bg-[#F26513]/20' }}"
                   title="Lapor Banjir">
                    <div class="sidebar-icon-box shrink-0 {{ request()->routeIs('warga.lapor') ? 'text-white' : 'text-[#F26513]' }}">
                        <svg class="w-5 h-5 transition-transform duration-300 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                    </div>
                    <div class="sidebar-text text-xs whitespace-nowrap overflow-hidden">
                        <span>+ Lapor Banjir</span>
                    </div>
                    <div class="sidebar-popup">
                        <div class="bg-[#162A45] text-white text-xs font-bold px-3 py-1.5 rounded-xl shadow-2xl border border-[#F26513]/60 flex items-center gap-1.5 backdrop-blur-md relative">
                            <span class="absolute -left-1.5 top-1/2 -translate-y-1/2 w-0 h-0 border-solid border-r-[#162A45] border-r-[6px] border-y-transparent border-y-[4px] border-l-0"></span>
                            <span>+ Lapor Banjir</span>
                        </div>
                    </div>
                </a>

                <!-- 3. Riwayat Laporan -->
                <a href="{{ route('warga.laporan-saya') }}" 
                   class="sidebar-nav-item relative flex items-center glow-hover group {{ request()->routeIs('warga.laporan-saya') ? 'bg-[#F26513]/20 text-white ring-1 ring-[#F26513]/55 font-bold shadow-xs' : 'text-slate-300 hover:text-white hover:bg-white/10' }}"
                   title="Riwayat Laporan">
                    <div class="sidebar-icon-box shrink-0 {{ request()->routeIs('warga.laporan-saya') ? 'text-[#FDBA74]' : '' }}">
                        <svg class="w-5 h-5 transition-transform duration-300 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                        </svg>
                    </div>
                    <div class="sidebar-text text-xs whitespace-nowrap overflow-hidden">
                        <span>Riwayat Laporan</span>
                    </div>
                    <div class="sidebar-popup">
                        <div class="bg-[#162A45] text-white text-xs font-bold px-3 py-1.5 rounded-xl shadow-2xl border border-[#FDBA74]/40 flex items-center gap-1.5 backdrop-blur-md relative">
                            <span class="absolute -left-1.5 top-1/2 -translate-y-1/2 w-0 h-0 border-solid border-r-[#162A45] border-r-[6px] border-y-transparent border-y-[4px] border-l-0"></span>
                            <span>Riwayat Laporan</span>
                        </div>
                    </div>
                </a>

                <!-- 4. Info Posko & Evakuasi -->
                <a href="{{ route('posko.index') }}" 
                   class="sidebar-nav-item relative flex items-center glow-hover group {{ request()->routeIs('posko.index') ? 'bg-[#F26513]/20 text-white ring-1 ring-[#F26513]/55 font-bold shadow-xs' : 'text-slate-300 hover:text-white hover:bg-white/10' }}"
                   title="Info Posko & Evakuasi">
                    <div class="sidebar-icon-box shrink-0 {{ request()->routeIs('posko.index') ? 'text-[#FDBA74]' : '' }}">
                        <svg class="w-5 h-5 transition-transform duration-300 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                        </svg>
                    </div>
                    <div class="sidebar-text text-xs whitespace-nowrap overflow-hidden">
                        <span>Info Posko & Evakuasi</span>
                    </div>
                    <div class="sidebar-popup">
                        <div class="bg-[#162A45] text-white text-xs font-bold px-3 py-1.5 rounded-xl shadow-2xl border border-[#FDBA74]/40 flex items-center gap-1.5 backdrop-blur-md relative">
                            <span class="absolute -left-1.5 top-1/2 -translate-y-1/2 w-0 h-0 border-solid border-r-[#162A45] border-r-[6px] border-y-transparent border-y-[4px] border-l-0"></span>
                            <span>Info Posko & Evakuasi</span>
                        </div>
                    </div>
                </a>

                <!-- 5. Panduan Siaga Banjir -->
                <a href="{{ route('panduan.index') }}" 
                   class="sidebar-nav-item relative flex items-center glow-hover group {{ request()->routeIs('panduan.index') ? 'bg-[#F26513]/20 text-white ring-1 ring-[#F26513]/55 font-bold shadow-xs' : 'text-slate-300 hover:text-white hover:bg-white/10' }}"
                   title="Panduan Siaga Banjir">
                    <div class="sidebar-icon-box shrink-0 {{ request()->routeIs('panduan.index') ? 'text-[#FDBA74]' : '' }}">
                        <svg class="w-5 h-5 transition-transform duration-300 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                        </svg>
                    </div>
                    <div class="sidebar-text text-xs whitespace-nowrap overflow-hidden">
                        <span>Panduan Siaga Banjir</span>
                    </div>
                    <div class="sidebar-popup">
                        <div class="bg-[#162A45] text-white text-xs font-bold px-3 py-1.5 rounded-xl shadow-2xl border border-[#FDBA74]/40 flex items-center gap-1.5 backdrop-blur-md relative">
                            <span class="absolute -left-1.5 top-1/2 -translate-y-1/2 w-0 h-0 border-solid border-r-[#162A45] border-r-[6px] border-y-transparent border-y-[4px] border-l-0"></span>
                            <span>Panduan Siaga Banjir</span>
                        </div>
                    </div>
                </a>

            @elseif(auth()->user()->isOperatorDesa())
                <!-- ======================================================== -->
                <!-- 2. MENU OPERATOR DESA (SIDEBAR DEEP NAVY · AKTIF PUTIH + BADGE ORANYE) -->
                <!-- ======================================================== -->
                <!-- 1. Peta & Pantauan Desa -->
                <a href="{{ route('desa.dashboard') }}" 
                   class="sidebar-nav-item relative flex items-center glow-hover group {{ request()->routeIs('desa.dashboard') ? 'bg-white text-[#162A45] font-extrabold shadow-md' : 'text-slate-300 hover:text-white hover:bg-white/10' }}"
                   title="Peta & Pantauan Desa">
                    <div class="sidebar-icon-box shrink-0 {{ request()->routeIs('desa.dashboard') ? 'text-[#F26513]' : '' }}">
                        <svg class="w-5 h-5 transition-transform duration-300 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                        </svg>
                    </div>
                    <div class="sidebar-text text-xs whitespace-nowrap overflow-hidden">
                        <span>Peta &amp; Pantauan Desa</span>
                    </div>
                    <div class="sidebar-popup">
                        <div class="bg-[#162A45] text-white text-xs font-bold px-3 py-1.5 rounded-xl shadow-2xl border border-white/25 relative">
                            <span class="absolute -left-1.5 top-1/2 -translate-y-1/2 w-0 h-0 border-solid border-r-[#162A45] border-r-[6px] border-y-transparent border-y-[4px] border-l-0"></span>
                            <span>Peta &amp; Pantauan Desa</span>
                        </div>
                    </div>
                </a>

                @php
                    $operatorPendingCount = auth()->user()->village_id
                        ? \App\Models\FloodReport::where('village_id', auth()->user()->village_id)
                            ->where('status', \App\Models\FloodReport::STATUS_MENUNGGU)
                            ->count()
                        : 0;
                @endphp

                <!-- 2. Verifikasi Laporan Masuk -->
                <a href="{{ route('desa.verifikasi') }}" 
                   class="sidebar-nav-item relative flex items-center glow-hover group {{ request()->routeIs('desa.verifikasi') ? 'bg-white text-[#162A45] font-extrabold shadow-md' : 'text-slate-300 hover:text-white hover:bg-white/10' }}"
                   title="Verifikasi Laporan Masuk">
                    <div class="sidebar-icon-box relative shrink-0 {{ request()->routeIs('desa.verifikasi') ? 'text-[#F26513]' : 'text-[#FDBA74]' }}">
                        <svg class="w-5 h-5 transition-transform duration-300 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span id="operator-pending-badge-icon"
                              class="{{ $operatorPendingCount > 0 ? '' : 'hidden' }} absolute -top-1 -right-1 min-w-[16px] h-4 px-1 rounded-full bg-[#F26513] text-white text-[9px] font-black flex items-center justify-center ring-2 ring-[#162A45]">
                            {{ $operatorPendingCount > 99 ? '99+' : $operatorPendingCount }}
                        </span>
                    </div>
                    <div class="sidebar-text text-xs whitespace-nowrap overflow-hidden flex items-center justify-between gap-2 flex-1">
                        <span>Verifikasi Laporan</span>
                        <span id="operator-pending-badge-text"
                              class="{{ $operatorPendingCount > 0 ? '' : 'hidden' }} px-1.5 py-0.5 rounded-full bg-[#F26513] text-white text-[9px] font-black shrink-0">
                            {{ $operatorPendingCount > 99 ? '99+' : $operatorPendingCount }}
                        </span>
                    </div>
                    <div class="sidebar-popup">
                        <div class="bg-[#162A45] text-white text-xs font-bold px-3 py-1.5 rounded-xl shadow-2xl border border-white/25 relative">
                            <span class="absolute -left-1.5 top-1/2 -translate-y-1/2 w-0 h-0 border-solid border-r-[#162A45] border-r-[6px] border-y-transparent border-y-[4px] border-l-0"></span>
                            <span>Verifikasi Laporan @if($operatorPendingCount > 0) ({{ $operatorPendingCount }} baru) @endif</span>
                        </div>
                    </div>
                </a>

                <!-- 3. Kelola Posko Desa -->
                <a href="{{ route('desa.posko') }}" 
                   class="sidebar-nav-item relative flex items-center glow-hover group {{ request()->routeIs('desa.posko') ? 'bg-white text-[#162A45] font-extrabold shadow-md' : 'text-slate-300 hover:text-white hover:bg-white/10' }}"
                   title="Kelola Posko Desa">
                    <div class="sidebar-icon-box shrink-0 {{ request()->routeIs('desa.posko') ? 'text-[#F26513]' : '' }}">
                        <svg class="w-5 h-5 transition-transform duration-300 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                        </svg>
                    </div>
                    <div class="sidebar-text text-xs whitespace-nowrap overflow-hidden">
                        <span>Kelola Posko</span>
                    </div>
                    <div class="sidebar-popup">
                        <div class="bg-[#162A45] text-white text-xs font-bold px-3 py-1.5 rounded-xl shadow-2xl border border-white/25 relative">
                            <span class="absolute -left-1.5 top-1/2 -translate-y-1/2 w-0 h-0 border-solid border-r-[#162A45] border-r-[6px] border-y-transparent border-y-[4px] border-l-0"></span>
                            <span>Kelola Posko</span>
                        </div>
                    </div>
                </a>

                <!-- 4. Riwayat & Rekap Laporan -->
                <a href="{{ route('desa.rekap') }}" 
                   class="sidebar-nav-item relative flex items-center glow-hover group {{ request()->routeIs('desa.rekap') ? 'bg-white text-[#162A45] font-extrabold shadow-md' : 'text-slate-300 hover:text-white hover:bg-white/10' }}"
                   title="Riwayat & Rekap Laporan">
                    <div class="sidebar-icon-box shrink-0 {{ request()->routeIs('desa.rekap') ? 'text-[#F26513]' : '' }}">
                        <svg class="w-5 h-5 transition-transform duration-300 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                    </div>
                    <div class="sidebar-text text-xs whitespace-nowrap overflow-hidden">
                        <span>Riwayat &amp; Rekap</span>
                    </div>
                    <div class="sidebar-popup">
                        <div class="bg-[#162A45] text-white text-xs font-bold px-3 py-1.5 rounded-xl shadow-2xl border border-white/25 relative">
                            <span class="absolute -left-1.5 top-1/2 -translate-y-1/2 w-0 h-0 border-solid border-r-[#162A45] border-r-[6px] border-y-transparent border-y-[4px] border-l-0"></span>
                            <span>Riwayat &amp; Rekap</span>
                        </div>
                    </div>
                </a>

            @elseif(auth()->user()->isAdminBpbd() || auth()->user()->role === 'admin')
                @php
                    $bpbdPendingReportsCount = \App\Models\FloodReport::where('status', \App\Models\FloodReport::STATUS_MENUNGGU)->count();
                @endphp
                <!-- ======================================================== -->
                <!-- 3. MENU ADMIN BPBD (DEEP NAVY COMMAND · AKTIF PUTIH + RING ORANYE) -->
                <!-- ======================================================== -->
                <!-- 1. Dashboard Kabupaten -->
                <a href="{{ route('bpbd.dashboard') }}" 
                   class="sidebar-nav-item relative flex items-center glow-hover group {{ request()->routeIs('bpbd.dashboard') ? 'bg-white text-[#162A45] ring-1 ring-[#FDBA74]/50 font-extrabold shadow-md' : 'text-slate-300 hover:text-white hover:bg-white/10' }}"
                   title="Dashboard Kabupaten">
                    <div class="sidebar-icon-box shrink-0 {{ request()->routeIs('bpbd.dashboard') ? 'text-[#F26513]' : '' }}">
                        <svg class="w-5 h-5 transition-transform duration-300 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                        </svg>
                    </div>
                    <div class="sidebar-text text-xs whitespace-nowrap overflow-hidden">
                        <span>Dashboard Kabupaten</span>
                    </div>
                    <div class="sidebar-popup">
                        <div class="bg-[#0F1E33] text-white text-xs font-bold px-3 py-1.5 rounded-xl shadow-2xl border border-[#FDBA74]/40 relative">
                            <span class="absolute -left-1.5 top-1/2 -translate-y-1/2 w-0 h-0 border-solid border-r-[#0F1E33] border-r-[6px] border-y-transparent border-y-[4px] border-l-0"></span>
                            <span>Dashboard Kabupaten</span>
                        </div>
                    </div>
                </a>

                <!-- 2. Peta Sebaran Kabupaten -->
                <a href="{{ route('bpbd.peta') }}" 
                   class="sidebar-nav-item relative flex items-center glow-hover group {{ request()->routeIs('bpbd.peta') ? 'bg-white text-[#162A45] ring-1 ring-[#FDBA74]/50 font-extrabold shadow-md' : 'text-slate-300 hover:text-white hover:bg-white/10' }}"
                   title="Peta Sebaran Kabupaten">
                    <div class="sidebar-icon-box shrink-0 {{ request()->routeIs('bpbd.peta') ? 'text-[#F26513]' : '' }}">
                        <svg class="w-5 h-5 transition-transform duration-300 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                        </svg>
                    </div>
                    <div class="sidebar-text text-xs whitespace-nowrap overflow-hidden">
                        <span>Peta Sebaran</span>
                    </div>
                    <div class="sidebar-popup">
                        <div class="bg-[#0F1E33] text-white text-xs font-bold px-3 py-1.5 rounded-xl shadow-2xl border border-[#FDBA74]/40 relative">
                            <span class="absolute -left-1.5 top-1/2 -translate-y-1/2 w-0 h-0 border-solid border-r-[#0F1E33] border-r-[6px] border-y-transparent border-y-[4px] border-l-0"></span>
                            <span>Peta Sebaran</span>
                        </div>
                    </div>
                </a>

                <!-- 3. Semua Laporan Banjir -->
                <a href="{{ route('bpbd.laporan') }}" 
                   class="sidebar-nav-item relative flex items-center glow-hover group {{ request()->routeIs('bpbd.laporan') ? 'bg-white text-[#162A45] ring-1 ring-[#FDBA74]/50 font-extrabold shadow-md' : 'text-slate-300 hover:text-white hover:bg-white/10' }}"
                   title="Semua Laporan Banjir">
                    <div class="sidebar-icon-box relative shrink-0 {{ request()->routeIs('bpbd.laporan') ? 'text-[#F26513]' : '' }}">
                        <svg class="w-5 h-5 transition-transform duration-300 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                        </svg>
                        @if($bpbdPendingReportsCount > 0)
                            <span class="sidebar-icon-badge absolute top-1 right-1 min-w-[16px] h-4 px-1 rounded-full bg-[#F26513] text-white text-[9px] font-black flex items-center justify-center leading-none shadow-sm">{{ $bpbdPendingReportsCount > 99 ? '99+' : $bpbdPendingReportsCount }}</span>
                        @endif
                    </div>
                    <div class="sidebar-text text-xs whitespace-nowrap overflow-hidden flex items-center gap-1.5">
                        <span>Semua Laporan</span>
                        @if($bpbdPendingReportsCount > 0)
                            <span class="px-1.5 py-0.5 rounded-full bg-[#F26513] text-white text-[10px] font-black leading-none">{{ $bpbdPendingReportsCount > 99 ? '99+' : $bpbdPendingReportsCount }}</span>
                        @endif
                    </div>
                    <div class="sidebar-popup">
                        <div class="bg-[#0F1E33] text-white text-xs font-bold px-3 py-1.5 rounded-xl shadow-2xl border border-[#FDBA74]/40 relative">
                            <span class="absolute -left-1.5 top-1/2 -translate-y-1/2 w-0 h-0 border-solid border-r-[#0F1E33] border-r-[6px] border-y-transparent border-y-[4px] border-l-0"></span>
                            <span>Semua Laporan{{ $bpbdPendingReportsCount > 0 ? " ({$bpbdPendingReportsCount} Menunggu)" : '' }}</span>
                        </div>
                    </div>
                </a>

                <!-- 4. Data Posko & Wilayah -->
                <a href="{{ route('bpbd.posko') }}" 
                   class="sidebar-nav-item relative flex items-center glow-hover group {{ request()->routeIs('bpbd.posko') ? 'bg-white text-[#162A45] ring-1 ring-[#FDBA74]/50 font-extrabold shadow-md' : 'text-slate-300 hover:text-white hover:bg-white/10' }}"
                   title="Data Posko & Wilayah">
                    <div class="sidebar-icon-box shrink-0 {{ request()->routeIs('bpbd.posko') ? 'text-[#F26513]' : '' }}">
                        <svg class="w-5 h-5 transition-transform duration-300 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                        </svg>
                    </div>
                    <div class="sidebar-text text-xs whitespace-nowrap overflow-hidden">
                        <span>Data Posko</span>
                    </div>
                    <div class="sidebar-popup">
                        <div class="bg-[#0F1E33] text-white text-xs font-bold px-3 py-1.5 rounded-xl shadow-2xl border border-[#FDBA74]/40 relative">
                            <span class="absolute -left-1.5 top-1/2 -translate-y-1/2 w-0 h-0 border-solid border-r-[#0F1E33] border-r-[6px] border-y-transparent border-y-[4px] border-l-0"></span>
                            <span>Data Posko</span>
                        </div>
                    </div>
                </a>

                <!-- 5. Manajemen Akun & Operator -->
                <a href="{{ route('bpbd.operator') }}" 
                   class="sidebar-nav-item relative flex items-center glow-hover group {{ request()->routeIs('bpbd.operator*') ? 'bg-white text-[#162A45] ring-1 ring-[#FDBA74]/50 font-extrabold shadow-md' : 'text-slate-300 hover:text-white hover:bg-white/10' }}"
                   title="Manajemen Akun & Operator">
                    <div class="sidebar-icon-box shrink-0 {{ request()->routeIs('bpbd.operator*') ? 'text-[#F26513]' : '' }}">
                        <svg class="w-5 h-5 transition-transform duration-300 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                        </svg>
                    </div>
                    <div class="sidebar-text text-xs whitespace-nowrap overflow-hidden">
                        <span>Manajemen Operator</span>
                    </div>
                    <div class="sidebar-popup">
                        <div class="bg-[#0F1E33] text-white text-xs font-bold px-3 py-1.5 rounded-xl shadow-2xl border border-[#FDBA74]/40 relative">
                            <span class="absolute -left-1.5 top-1/2 -translate-y-1/2 w-0 h-0 border-solid border-r-[#0F1E33] border-r-[6px] border-y-transparent border-y-[4px] border-l-0"></span>
                            <span>Manajemen Operator</span>
                        </div>
                    </div>
                </a>
            @endif

            @php
                $unreadNotifCount = auth()->user()->unreadNotifications()->count();
            @endphp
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

    <!-- HEADER MOBILE KHUSUS PENGGUNA LOGIN (DEEP NAVY TERPADU) -->
    <header class="native-safe-top md:hidden w-full rounded-2xl px-3.5 py-2.5 text-white shadow-md flex items-center justify-between gap-3 no-print"
            style="background: linear-gradient(135deg, #162A45 0%, #0F1E33 100%); border: 1px solid rgba(255, 255, 255, 0.14);">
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
            <button type="button"
                    data-notif-link
                    onclick="toggleNotifPopover(event, this)"
                    aria-haspopup="dialog"
                    aria-expanded="false"
                    class="relative w-9 h-9 rounded-xl bg-white/10 hover:bg-white/20 flex items-center justify-center transition-colors cursor-pointer {{ request()->routeIs('notifications.*') ? 'ring-1 ring-white/70 bg-white/20' : '' }}"
                    title="Notifikasi{{ $unreadNotifCount > 0 ? " ({$unreadNotifCount})" : '' }}"
                    aria-label="Notifikasi">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                </svg>
                <span data-notif-badge class="{{ $unreadNotifCount > 0 ? '' : 'hidden ' }}absolute -top-1 -right-1 min-w-[16px] h-4 px-1 rounded-full bg-red-500 text-white text-[9px] font-black flex items-center justify-center leading-none shadow-sm">{{ $unreadNotifCount > 99 ? '99+' : $unreadNotifCount }}</span>
            </button>
            @include('components.profile-badge', ['mobileHeader' => true])
        </div>
    </header>
    @endauth

    <!-- AREA KONTEN UTAMA: MELEBAR PENUH DI DESKTOP PADA MODE GUEST (TANPA SIDEBAR) -->
    <main class="{{ auth()->check() ? 'flex-1 flex flex-col min-w-0 space-y-4 pb-28 md:pb-6' : 'flex-1 flex flex-col min-w-0 px-3 md:px-5 py-4 space-y-4 pb-28 lg:pb-6 w-full' }}">
        
        @if(session('success') || session('info') || session('error'))
            <div id="jage-flash-toast-stack"
                 class="no-print fixed top-4 right-4 z-[92] w-[calc(100vw-2rem)] max-w-md space-y-2.5 pointer-events-none"
                 role="status"
                 aria-live="polite">
                @if(session('success'))
                    <div data-jage-toast data-toast-ms="4000"
                         class="pointer-events-auto relative overflow-hidden rounded-2xl bg-white border border-emerald-200/90 shadow-xl shadow-slate-900/10 px-4 py-3.5 flex items-start gap-3 transition-all duration-300">
                        <div class="w-8 h-8 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-600 flex items-center justify-center shrink-0 mt-0.5">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                            </svg>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-extrabold text-[#162A45]">Berhasil</p>
                            <p class="text-xs text-[#475569] font-medium leading-snug mt-0.5">{{ session('success') }}</p>
                        </div>
                        <button type="button" onclick="dismissJageToast(this.closest('[data-jage-toast]'))" aria-label="Tutup notifikasi"
                                class="w-6 h-6 rounded-lg text-slate-400 hover:text-[#162A45] hover:bg-slate-100 flex items-center justify-center text-base font-bold transition shrink-0 cursor-pointer">&times;</button>
                        <span data-toast-bar class="absolute bottom-0 left-0 h-0.5 w-full bg-emerald-500 origin-left"></span>
                    </div>
                @endif

                @if(session('info'))
                    <div data-jage-toast data-toast-ms="4500"
                         class="pointer-events-auto relative overflow-hidden rounded-2xl bg-white border border-sky-200/90 shadow-xl shadow-slate-900/10 px-4 py-3.5 flex items-start gap-3 transition-all duration-300">
                        <div class="w-8 h-8 rounded-xl bg-sky-50 border border-sky-200 text-sky-600 flex items-center justify-center shrink-0 mt-0.5">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-extrabold text-[#162A45]">Informasi</p>
                            <p class="text-xs text-[#475569] font-medium leading-snug mt-0.5">{{ session('info') }}</p>
                        </div>
                        <button type="button" onclick="dismissJageToast(this.closest('[data-jage-toast]'))" aria-label="Tutup notifikasi"
                                class="w-6 h-6 rounded-lg text-slate-400 hover:text-[#162A45] hover:bg-slate-100 flex items-center justify-center text-base font-bold transition shrink-0 cursor-pointer">&times;</button>
                        <span data-toast-bar class="absolute bottom-0 left-0 h-0.5 w-full bg-sky-500 origin-left"></span>
                    </div>
                @endif

                @if(session('error'))
                    <div data-jage-toast data-toast-ms="6000"
                         class="pointer-events-auto relative overflow-hidden rounded-2xl bg-white border border-red-200/90 shadow-xl shadow-slate-900/10 px-4 py-3.5 flex items-start gap-3 transition-all duration-300">
                        <div class="w-8 h-8 rounded-xl bg-red-50 border border-red-200 text-red-600 flex items-center justify-center shrink-0 mt-0.5">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M5.07 19h13.86c1.54 0 2.5-1.67 1.73-3L13.73 4c-.77-1.33-2.69-1.33-3.46 0L3.34 16c-.77 1.33.19 3 1.73 3z"/>
                            </svg>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-extrabold text-red-700">Perhatian</p>
                            <p class="text-xs text-[#475569] font-medium leading-snug mt-0.5">{{ session('error') }}</p>
                        </div>
                        <button type="button" onclick="dismissJageToast(this.closest('[data-jage-toast]'))" aria-label="Tutup notifikasi"
                                class="w-6 h-6 rounded-lg text-slate-400 hover:text-[#162A45] hover:bg-slate-100 flex items-center justify-center text-base font-bold transition shrink-0 cursor-pointer">&times;</button>
                        <span data-toast-bar class="absolute bottom-0 left-0 h-0.5 w-full bg-red-500 origin-left"></span>
                    </div>
                @endif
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
        <!-- MODE WARGA: DEEP NAVY + WARM ORANGE CTA -->
        <nav class="native-bottom-nav md:hidden fixed bottom-0 inset-x-0 h-16 border-t border-white/15 shadow-2xl z-50 flex items-center justify-around px-1.5 select-none"
             style="background: linear-gradient(180deg, #162A45 0%, #0F1E33 100%);">
            <!-- 1. Peta -->
            <a href="{{ route('public.map') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ request()->routeIs('public.map') ? 'text-[#FDBA74] font-bold' : 'text-slate-300 hover:text-white' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                </svg>
                <span class="text-[10px] mt-0.5">Peta</span>
            </a>

            <!-- 2. Riwayat -->
            <a href="{{ route('warga.laporan-saya') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ request()->routeIs('warga.laporan-saya') ? 'text-[#FDBA74] font-bold' : 'text-slate-300 hover:text-white' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                </svg>
                <span class="text-[10px] mt-0.5">Riwayat</span>
            </a>

            <!-- 3. + Lapor (Tombol Tengah Menonjol Oranye #F26513) -->
            <a href="{{ route('warga.lapor') }}" 
               class="-mt-5 flex flex-col items-center group relative z-10 px-1.5 shrink-0">
                <div class="w-12 h-12 rounded-full bg-[#F26513] border-2 border-[#FDBA74] text-white shadow-xl flex items-center justify-center transition-all duration-200 group-hover:scale-105 group-hover:bg-[#D9530A] active:scale-95">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                    </svg>
                </div>
                <span class="text-[10px] font-extrabold text-white mt-0.5 tracking-tight">+ Lapor</span>
            </a>

            <!-- 4. Posko -->
            <a href="{{ route('posko.index') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ request()->routeIs('posko.index') ? 'text-[#FDBA74] font-bold' : 'text-slate-300 hover:text-white' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                </svg>
                <span class="text-[10px] mt-0.5">Posko</span>
            </a>

            <!-- 5. Panduan -->
            <a href="{{ route('panduan.index') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ request()->routeIs('panduan.index') ? 'text-[#FDBA74] font-bold' : 'text-slate-300 hover:text-white' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                </svg>
                <span class="text-[10px] mt-0.5">Panduan</span>
            </a>
        </nav>
        @elseif(auth()->user()->isOperatorDesa())
        <!-- MODE OPERATOR DESA (DEEP NAVY + AKTIF PUTIH + BADGE ORANYE) -->
        <nav class="native-bottom-nav md:hidden fixed bottom-0 inset-x-0 h-16 border-t border-white/15 shadow-2xl z-50 flex items-center justify-around px-2 select-none no-print"
             style="background: linear-gradient(180deg, #162A45 0%, #0F1E33 100%);">
            <!-- 1. Pantauan Desa -->
            <a href="{{ route('desa.dashboard') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ request()->routeIs('desa.dashboard') ? 'text-white font-extrabold' : 'text-slate-400 hover:text-white' }}">
                <svg class="w-5 h-5 {{ request()->routeIs('desa.dashboard') ? 'text-[#F26513]' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                </svg>
                <span class="text-[10px] mt-0.5">Pantauan</span>
            </a>

            <!-- 2. Verifikasi Laporan -->
            <a href="{{ route('desa.verifikasi') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ request()->routeIs('desa.verifikasi') ? 'text-white font-extrabold' : 'text-slate-400 hover:text-white' }}">
                <div class="relative">
                    <svg class="w-5 h-5 {{ request()->routeIs('desa.verifikasi') ? 'text-[#F26513]' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span id="operator-pending-badge-mobile"
                          class="{{ ($operatorPendingCount ?? 0) > 0 ? '' : 'hidden' }} absolute -top-1.5 -right-2 min-w-[16px] h-4 px-1 rounded-full bg-[#F26513] text-white text-[9px] font-black flex items-center justify-center">
                        {{ ($operatorPendingCount ?? 0) > 99 ? '99+' : ($operatorPendingCount ?? 0) }}
                    </span>
                </div>
                <span class="text-[10px] mt-0.5">Verifikasi</span>
            </a>

            <!-- 3. Kelola Posko Desa -->
            <a href="{{ route('desa.posko') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ request()->routeIs('desa.posko') ? 'text-white font-extrabold' : 'text-slate-400 hover:text-white' }}">
                <svg class="w-5 h-5 {{ request()->routeIs('desa.posko') ? 'text-[#F26513]' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                </svg>
                <span class="text-[10px] mt-0.5">Posko</span>
            </a>

            <!-- 4. Riwayat & Rekap -->
            <a href="{{ route('desa.rekap') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ request()->routeIs('desa.rekap') ? 'text-white font-extrabold' : 'text-slate-400 hover:text-white' }}">
                <svg class="w-5 h-5 {{ request()->routeIs('desa.rekap') ? 'text-[#F26513]' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span class="text-[10px] mt-0.5">Rekap</span>
            </a>
        </nav>
        @elseif(auth()->user()->isAdminBpbd() || auth()->user()->role === 'admin')
        <!-- MODE ADMIN BPBD (DEEP NAVY COMMAND + AKSEN ORANYE) -->
        <nav class="native-bottom-nav md:hidden fixed bottom-0 inset-x-0 h-16 border-t border-[#FDBA74]/25 shadow-2xl z-50 flex items-center justify-around px-2 select-none"
             style="background: linear-gradient(180deg, #0F1E33 0%, #162A45 100%);">
            <!-- 1. Komando -->
            <a href="{{ route('bpbd.dashboard') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ request()->routeIs('bpbd.dashboard') ? 'text-[#FDBA74] font-extrabold' : 'text-slate-300 hover:text-white' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                </svg>
                <span class="text-[10px] mt-0.5">Dashboard</span>
            </a>

            <!-- 2. Peta Sebaran -->
            <a href="{{ route('bpbd.peta') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ request()->routeIs('bpbd.peta') ? 'text-[#FDBA74] font-extrabold' : 'text-slate-300 hover:text-white' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                </svg>
                <span class="text-[10px] mt-0.5">Peta</span>
            </a>

            <!-- 3. Laporan -->
            <a href="{{ route('bpbd.laporan') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ request()->routeIs('bpbd.laporan') ? 'text-[#FDBA74] font-extrabold' : 'text-slate-300 hover:text-white' }}">
                <div class="relative">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                    </svg>
                    @if(($bpbdPendingReportsCount ?? 0) > 0)
                        <span class="absolute -top-1 -right-2 min-w-[15px] h-3.5 px-1 rounded-full bg-[#F26513] text-white text-[8px] font-black flex items-center justify-center leading-none">{{ $bpbdPendingReportsCount > 99 ? '99+' : $bpbdPendingReportsCount }}</span>
                    @endif
                </div>
                <span class="text-[10px] mt-0.5">Laporan</span>
            </a>

            <!-- 4. Posko -->
            <a href="{{ route('bpbd.posko') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ request()->routeIs('bpbd.posko') ? 'text-[#FDBA74] font-extrabold' : 'text-slate-300 hover:text-white' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                </svg>
                <span class="text-[10px] mt-0.5">Posko</span>
            </a>

            <!-- 5. Operator -->
            <a href="{{ route('bpbd.operator') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ request()->routeIs('bpbd.operator*') ? 'text-[#FDBA74] font-extrabold' : 'text-slate-300 hover:text-white' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                </svg>
                <span class="text-[10px] mt-0.5">Operator</span>
            </a>
        </nav>
        @endif
    @else
    <!-- MODE GUEST: 60% WHITE · DEEP NAVY · WARM ORANGE (PETA, POSKO, PANDUAN, LAPOR) -->
    <nav class="native-bottom-nav lg:hidden fixed bottom-0 inset-x-0 h-16 bg-white/95 backdrop-blur-md border-t border-[#E5E9F0] shadow-[0_-4px_20px_-6px_rgba(22,42,69,0.12)] z-50 flex items-center justify-around px-2 select-none">
        <!-- 1. Peta -->
        <a href="{{ route('public.map') }}" 
           class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ request()->routeIs('public.map') ? 'text-[#EA580C] font-extrabold' : 'text-[#5A6B82] hover:text-[#162A45]' }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
            </svg>
            <span class="text-[10px] mt-0.5">Peta</span>
        </a>

        <!-- 2. Posko -->
        <a href="{{ route('posko.index') }}" 
           class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ request()->routeIs('posko.index') ? 'text-[#EA580C] font-extrabold' : 'text-[#5A6B82] hover:text-[#162A45]' }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
            </svg>
            <span class="text-[10px] mt-0.5">Posko</span>
        </a>

        <!-- 3. Panduan -->
        <a href="{{ route('panduan.index') }}" 
           class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ request()->routeIs('panduan.index') ? 'text-[#EA580C] font-extrabold' : 'text-[#5A6B82] hover:text-[#162A45]' }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
            </svg>
            <span class="text-[10px] mt-0.5">Panduan</span>
        </a>

        <!-- 4. + Lapor (Memicu Modal Peringatan Tamu) -->
        <button type="button" 
                onclick="bukaModalGuest()" 
                class="flex flex-col items-center justify-center flex-1 py-1 transition-colors text-[#EA580C] hover:text-[#C2410C] cursor-pointer">
            <div class="w-8 h-8 rounded-full bg-[#F26513] text-white flex items-center justify-center shadow-sm">
                <svg class="w-4 h-4 font-bold" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                </svg>
            </div>
            <span class="text-[10px] font-extrabold text-[#EA580C] mt-0.5">+ Lapor</span>
        </button>
    </nav>
    @endauth

    <!-- MODAL PERINGATAN FITUR TAMU (60% WHITE · NAVY · ORANGE) -->
    <div id="modal-guest-warning" style="display: none;" class="native-sheet-backdrop fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#162A45]/55 backdrop-blur-xs transition-opacity duration-300" onclick="if (event.target === this) tutupModalGuest()">
        <div class="native-sheet-card bg-white border border-[#E5E9F0] rounded-3xl p-6 shadow-2xl max-w-md w-full space-y-4 animate-in fade-in zoom-in-95">
            <div class="sm:hidden w-10 h-1 rounded-full bg-slate-300 mx-auto -mt-2 mb-1"></div>
            <!-- Header Modal -->
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-2xl bg-[#FFF3E8] text-[#EA580C] flex items-center justify-center text-xl shadow-2xs shrink-0 border border-[#FDBA74]/60">
                        🛡️
                    </div>
                    <div>
                        <h3 class="text-base font-extrabold text-[#162A45] leading-tight">Fitur Khusus Warga</h3>
                        <p class="text-[11px] text-[#5A6B82] font-semibold">Verifikasi Pelaporan Banjir</p>
                    </div>
                </div>
                <button type="button" onclick="tutupModalGuest()" class="w-8 h-8 rounded-xl bg-[#F5F7FA] hover:bg-[#E5E9F0] text-[#162A45] flex items-center justify-center text-lg font-bold transition-colors cursor-pointer">
                    &times;
                </button>
            </div>

            <!-- Pesan Peringatan Wajib Sesuai Permintaan -->
            <div class="p-4 rounded-2xl bg-[#FFF3E8] border border-[#FDBA74]/60 text-xs text-[#162A45] space-y-2">
                <p class="font-bold leading-relaxed text-sm">
                    Fitur pelaporan banjir hanya tersedia untuk akun Warga terverifikasi. Silakan Masuk terlebih dahulu.
                </p>
                <p class="text-[11px] text-[#5A6B82] leading-normal">
                    Verifikasi akun diperlukan untuk memastikan keabsahan data laporan titik genangan banjir di wilayah Kabupaten Sambas.
                </p>
            </div>

            <!-- Tombol Aksi Langsung ke Halaman Login & Opsi Daftar -->
            <div class="space-y-2 pt-1">
                <a href="{{ route('login') }}" 
                   class="w-full py-2.5 rounded-xl bg-[#F26513] hover:bg-[#D9530A] text-white font-extrabold text-xs shadow-sm transition-all flex items-center justify-center gap-2">
                    <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/>
                    </svg>
                    <span>Masuk ke Akun Warga</span>
                </a>

                <div class="flex items-center justify-between text-xs px-1 pt-1">
                    <a href="{{ route('register') }}" class="font-bold text-[#EA580C] hover:text-[#162A45] underline">
                        Belum punya akun? Daftar Warga
                    </a>
                    <button type="button" onclick="tutupModalGuest()" class="font-semibold text-[#5A6B82] hover:text-[#162A45] cursor-pointer">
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

    <!-- MODAL GANTI FOTO PROFIL (COMPACT, ACCESSIBLE, MODERN GOVERNMENT STYLE) -->
    @auth
    <div id="profile-modal"
         style="display: none;"
         role="dialog"
         aria-modal="true"
         aria-labelledby="pp-modal-title"
         aria-describedby="pp-modal-desc"
         class="native-sheet-backdrop fixed inset-0 z-[80] flex items-center justify-center p-4 bg-[#0F172A]/50"
         onclick="if (event.target === this) closeProfileModal()">
        <div class="native-sheet-card bg-white border border-[#E2E8F0] rounded-xl shadow-lg max-w-[420px] w-full overflow-hidden">
            <!-- Header Modal -->
            <div class="px-5 py-4 border-b border-[#E2E8F0] flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <h3 id="pp-modal-title" class="text-base font-bold text-[#162A45] leading-snug">Foto Profil</h3>
                    <p id="pp-modal-desc" class="text-xs text-[#64748B] mt-0.5">Pilih foto untuk ditampilkan pada profil akun Anda.</p>
                </div>
                <button type="button"
                        id="pp-modal-close-btn"
                        onclick="closeProfileModal()"
                        aria-label="Tutup modal foto profil"
                        class="w-8 h-8 rounded-md text-[#64748B] hover:bg-[#F5F7FA] hover:text-[#162A45] flex items-center justify-center transition-colors cursor-pointer shrink-0 focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#162A45]">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <!-- Body: Preview Avatar Bulat & Area Pemilihan Minimalis -->
            <div class="p-5 space-y-4">
                <div class="flex flex-col items-center gap-4">
                    <div id="modal-preview-avatar"
                         class="w-24 h-24 rounded-full bg-[#162A45] text-white border border-[#E2E8F0] flex items-center justify-center text-2xl font-bold overflow-hidden relative select-none">
                        <img id="modal-preview-img"
                             class="w-full h-full object-cover object-center bg-[#F5F7FA] hidden"
                             src=""
                             alt="Pratinjau foto profil"
                             onerror="this.classList.add('hidden'); document.getElementById('modal-preview-initial')?.classList.remove('hidden');">
                        <span id="modal-preview-initial" class="leading-none">{{ strtoupper(substr(auth()->user()->name, 0, 2)) }}</span>
                    </div>

                    <div class="w-full rounded-lg border border-dashed border-[#CBD5E1] bg-[#F5F7FA] px-4 py-3.5 text-center space-y-2">
                        <div class="flex items-center justify-center">
                            <label for="pp-file-input"
                                   tabindex="0"
                                   onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();document.getElementById('pp-file-input')?.click();}"
                                   class="h-9 px-4 rounded-lg border border-[#CBD5E1] bg-white hover:bg-[#F8FAFC] text-[#162A45] text-xs font-semibold inline-flex items-center gap-2 transition-colors cursor-pointer focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#162A45]">
                                <svg class="w-4 h-4 text-[#475569]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                                </svg>
                                <span id="pp-choose-label">Pilih Foto</span>
                            </label>
                            <input type="file" id="pp-file-input" accept="image/jpeg,image/png,image/webp,image/*" class="sr-only" onchange="handlePpFileSelect(event)">
                        </div>
                        <p class="text-xs text-[#475569] leading-relaxed">
                            Format JPG, PNG, atau WEBP. Disimpan pada browser perangkat ini; jika kosong, avatar inisial tampil otomatis.
                        </p>
                    </div>

                    <button type="button"
                            id="btn-remove-pp"
                            onclick="removePpPhoto()"
                            class="hidden text-xs font-semibold text-[#DC2626] hover:text-[#B91C1C] hover:underline px-2 py-1 rounded-md transition-colors cursor-pointer focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#DC2626]">
                        Hapus Foto
                    </button>
                </div>

                <!-- Inline Feedback (Loading / Error) -->
                <div id="pp-modal-feedback"
                     role="alert"
                     aria-live="polite"
                     class="hidden rounded-lg border px-3 py-2 text-xs font-medium leading-snug"></div>
            </div>

            <!-- Footer Modal -->
            <div class="px-5 py-3.5 border-t border-[#E2E8F0] bg-[#F5F7FA] flex items-center justify-end gap-2">
                <button type="button"
                        id="btn-cancel-pp"
                        onclick="closeProfileModal()"
                        class="h-9 px-4 rounded-lg border border-[#CBD5E1] bg-white hover:bg-[#F8FAFC] text-[#162A45] text-xs font-semibold transition-colors cursor-pointer focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#162A45]">
                    Batal
                </button>
                <button type="button"
                        id="btn-save-pp"
                        onclick="saveProfileSettings()"
                        disabled
                        class="h-9 px-4 rounded-lg bg-[#162A45] hover:bg-[#1E3A5F] disabled:opacity-50 disabled:cursor-not-allowed text-white text-xs font-semibold transition-colors cursor-pointer focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#162A45]">
                    Simpan Foto
                </button>
            </div>
        </div>
    </div>
    @endauth

    <!-- LIGHTBOX PREVIEW & UNDUH FOTO LAPORAN (REUSABLE SEMUA ROLE · MENDUKUNG GALERI 1-3 FOTO) -->
    <div id="jage-photo-lightbox"
         style="display: none;"
         onclick="if (event.target === this) closePhotoLightbox()"
         class="fixed inset-0 z-[95] flex items-center justify-center p-4 bg-slate-950/85 backdrop-blur-xs">
        <div class="relative w-full max-w-4xl flex flex-col items-center gap-3">
            <div class="w-full flex items-center justify-between gap-3 text-white px-1">
                <div class="min-w-0 flex items-center gap-2">
                    <span id="jage-lightbox-counter" class="hidden px-2 py-0.5 rounded-md bg-white/15 border border-white/20 text-[11px] font-mono font-bold shrink-0">1 / 1</span>
                    <p id="jage-lightbox-caption" class="text-xs sm:text-sm font-extrabold truncate">Foto Bukti Lapangan</p>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <a id="jage-lightbox-download"
                       href="#"
                       download
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold shadow-sm transition">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5m0 0l5-5m-5 5V4"/>
                        </svg>
                        <span>Unduh Foto</span>
                    </a>
                    <a id="jage-lightbox-open"
                       href="#"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold border border-white/20 transition">
                        <span>Tab Baru ↗</span>
                    </a>
                    <button type="button"
                            onclick="closePhotoLightbox()"
                            aria-label="Tutup pratinjau foto"
                            class="w-8 h-8 rounded-xl bg-white/15 hover:bg-white/25 text-white flex items-center justify-center text-lg font-bold transition cursor-pointer">
                        &times;
                    </button>
                </div>
            </div>
            <div class="relative w-full rounded-2xl overflow-hidden bg-slate-900/90 border border-white/15 shadow-2xl flex items-center justify-center p-2">
                <button type="button"
                        id="jage-lightbox-prev"
                        onclick="stepPhotoLightbox(-1)"
                        aria-label="Foto sebelumnya"
                        class="hidden absolute left-3 top-1/2 -translate-y-1/2 z-10 w-10 h-10 rounded-full bg-slate-950/70 hover:bg-[#F26513] text-white border border-white/20 items-center justify-center transition cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
                    </svg>
                </button>
                <img id="jage-lightbox-img" src="" alt="Pratinjau Foto Laporan" class="max-h-[72vh] max-w-full object-contain rounded-xl">
                <button type="button"
                        id="jage-lightbox-next"
                        onclick="stepPhotoLightbox(1)"
                        aria-label="Foto berikutnya"
                        class="hidden absolute right-3 top-1/2 -translate-y-1/2 z-10 w-10 h-10 rounded-full bg-slate-950/70 hover:bg-[#F26513] text-white border border-white/20 items-center justify-center transition cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                    </svg>
                </button>
            </div>
            <div id="jage-lightbox-thumbs" class="hidden flex items-center justify-center gap-2"></div>
        </div>
    </div>

    @unless(request()->routeIs('login', 'register', 'otp.show', 'password.request', 'password.reset'))
        @include('components.bpbd-assistant-widget')
    @endunless

    <!-- SCRIPT EXPANDABLE SIDEBAR, PROFIL & GUEST MODAL -->
    <script>
        // State Avatar Foto Profil (PP) Berdasarkan Akun User (otomatis memakai PP default jika kosong)
        @auth
        const currentUserId = '{{ auth()->id() }}';
        const userPpKey = 'jagesambas_pp_' + currentUserId;

        let currentAvatarPhoto = localStorage.getItem(userPpKey) || '';
        let tempAvatarPhoto = currentAvatarPhoto;
        @else
        const currentUserId = null;
        const userPpKey = null;
        let currentAvatarPhoto = '';
        let tempAvatarPhoto = '';
        @endauth

        function refreshAllAvatars() {
            @auth
            document.querySelectorAll('.header-avatar-badge').forEach(badgeEl => {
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
            const removeBtn = document.getElementById('btn-remove-pp');
            if (modalBadge) {
                const hasTempPhoto = Boolean(tempAvatarPhoto && tempAvatarPhoto.trim() !== '');
                if (hasTempPhoto) {
                    if (modalImg) { modalImg.src = tempAvatarPhoto; modalImg.classList.remove('hidden'); }
                    if (modalInitial) modalInitial.classList.add('hidden');
                } else {
                    if (modalImg) { modalImg.src = ''; modalImg.classList.add('hidden'); }
                    if (modalInitial) modalInitial.classList.remove('hidden');
                }
                if (removeBtn) removeBtn.classList.toggle('hidden', !hasTempPhoto);
            }
            @endauth

            // Sinkronkan seluruh avatar per-user (kartu petugas, daftar laporan, verifikasi, rekap, audit log)
            document.querySelectorAll('[data-avatar-user-id]').forEach(avatarEl => {
                const uid = avatarEl.dataset.avatarUserId;
                const imgEl = avatarEl.querySelector('.user-avatar-img');
                const initialEl = avatarEl.querySelector('.user-avatar-initial');
                let photo = '';
                try {
                    photo = uid ? (localStorage.getItem('jagesambas_pp_' + uid) || '') : '';
                } catch (_) {
                    photo = '';
                }
                if (photo && photo.trim() !== '') {
                    if (imgEl) { imgEl.src = photo; imgEl.classList.remove('hidden'); }
                    if (initialEl) initialEl.classList.add('hidden');
                } else {
                    if (imgEl) { imgEl.src = ''; imgEl.classList.add('hidden'); }
                    if (initialEl) initialEl.classList.remove('hidden');
                }
            });
        }

        window.addEventListener('storage', (e) => {
            if (e.key && e.key.startsWith('jagesambas_pp_')) {
                @auth
                if (e.key === userPpKey) {
                    currentAvatarPhoto = e.newValue || '';
                }
                @endauth
                refreshAllAvatars();
            }
        });

        let ppModalBusy = false;
        let ppModalLastTrigger = null;

        function setPpModalFeedback(type, message) {
            const box = document.getElementById('pp-modal-feedback');
            if (!box) return;
            if (!message) {
                box.textContent = '';
                box.className = 'hidden rounded-lg border px-3 py-2 text-xs font-medium leading-snug';
                return;
            }
            const tone = type === 'error'
                ? 'border-red-200 bg-red-50 text-[#DC2626]'
                : (type === 'info'
                    ? 'border-[#CBD5E1] bg-[#F5F7FA] text-[#162A45]'
                    : 'border-emerald-200 bg-emerald-50 text-[#047857]');
            box.textContent = message;
            box.className = 'rounded-lg border px-3 py-2 text-xs font-medium leading-snug ' + tone;
        }

        function syncPpModalButtons() {
            const saveBtn = document.getElementById('btn-save-pp');
            const chooseLabel = document.getElementById('pp-choose-label');
            const hasChanges = (tempAvatarPhoto || '') !== (currentAvatarPhoto || '');
            if (saveBtn) {
                saveBtn.disabled = ppModalBusy || !hasChanges;
                saveBtn.textContent = ppModalBusy ? 'Memproses...' : 'Simpan Foto';
            }
            if (chooseLabel) {
                chooseLabel.textContent = (tempAvatarPhoto && tempAvatarPhoto.trim() !== '') ? 'Ganti Pilihan Foto' : 'Pilih Foto';
            }
        }

        function showPpSavedFeedback(message) {
            const pageBox = document.getElementById('pp-page-feedback');
            const pageTxt = document.getElementById('pp-page-feedback-text');
            if (pageBox && pageTxt) {
                pageTxt.textContent = message;
                pageBox.classList.remove('hidden');
                return;
            }
            let toast = document.getElementById('jage-pp-toast');
            if (!toast) {
                toast = document.createElement('div');
                toast.id = 'jage-pp-toast';
                toast.setAttribute('role', 'status');
                toast.setAttribute('aria-live', 'polite');
                toast.className = 'fixed bottom-5 left-1/2 -translate-x-1/2 z-[90] px-4 py-2.5 rounded-lg bg-[#162A45] text-white text-xs font-semibold shadow-lg transition-opacity duration-200';
                document.body.appendChild(toast);
            }
            toast.textContent = message;
            toast.style.opacity = '1';
            clearTimeout(toast._hideTimer);
            toast._hideTimer = setTimeout(() => {
                toast.style.opacity = '0';
                setTimeout(() => toast.remove(), 220);
            }, 3000);
        }

        function openProfileModal() {
            ppModalLastTrigger = document.activeElement;
            // Tutup dropdown menu saat buka modal
            document.querySelectorAll('.profile-menu-dropdown').forEach(m => m.classList.add('hidden'));
            document.querySelectorAll('.profile-chevron-icon').forEach(c => c.style.transform = 'rotate(0deg)');

            const fileInput = document.getElementById('pp-file-input');
            if (fileInput) fileInput.value = '';
            ppModalBusy = false;
            tempAvatarPhoto = currentAvatarPhoto;
            setPpModalFeedback(null, '');
            refreshAllAvatars();
            syncPpModalButtons();

            const modal = document.getElementById('profile-modal');
            if (modal) {
                modal.style.display = 'flex';
                document.body.classList.add('overflow-hidden');
                document.getElementById('pp-modal-close-btn')?.focus();
            }
        }

        function closeProfileModal() {
            const modal = document.getElementById('profile-modal');
            if (!modal || modal.style.display === 'none') return;
            const fileInput = document.getElementById('pp-file-input');
            if (fileInput) fileInput.value = '';
            ppModalBusy = false;
            tempAvatarPhoto = currentAvatarPhoto;
            setPpModalFeedback(null, '');
            refreshAllAvatars();
            syncPpModalButtons();
            modal.style.display = 'none';
            document.body.classList.remove('overflow-hidden');
            if (ppModalLastTrigger && typeof ppModalLastTrigger.focus === 'function') {
                ppModalLastTrigger.focus();
            }
        }

        function handlePpFileSelect(e) {
            const file = e.target.files[0];
            if (!file) return;

            if (!file.type.startsWith('image/')) {
                setPpModalFeedback('error', 'Harap pilih file gambar berformat JPG, PNG, atau WEBP.');
                e.target.value = '';
                syncPpModalButtons();
                return;
            }

            ppModalBusy = true;
            setPpModalFeedback('info', 'Memuat pratinjau foto...');
            syncPpModalButtons();

            const reader = new FileReader();
            reader.onload = function(event) {
                const rawDataUrl = event.target.result;
                const applyPreview = (dataUrl) => {
                    ppModalBusy = false;
                    tempAvatarPhoto = dataUrl;
                    setPpModalFeedback(null, '');
                    refreshAllAvatars();
                    syncPpModalButtons();
                };

                const img = new Image();
                img.onload = function() {
                    try {
                        const iw = img.naturalWidth || img.width || 1;
                        const ih = img.naturalHeight || img.height || 1;

                        // Deteksi margin kosong/putih/transparan berlebih di tepi foto agar subjek langsung fit ke lingkaran avatar
                        let cropX = 0;
                        let cropY = 0;
                        let cropW = iw;
                        let cropH = ih;

                        const probeScale = Math.min(1, 160 / Math.max(iw, ih));
                        const pw = Math.max(1, Math.round(iw * probeScale));
                        const ph = Math.max(1, Math.round(ih * probeScale));
                        const probeCanvas = document.createElement('canvas');
                        probeCanvas.width = pw;
                        probeCanvas.height = ph;
                        const pctx = probeCanvas.getContext('2d', { willReadFrequently: true });
                        pctx.drawImage(img, 0, 0, pw, ph);
                        const pixels = pctx.getImageData(0, 0, pw, ph).data;

                        const readPx = (x, y) => {
                            const idx = (y * pw + x) * 4;
                            return [pixels[idx], pixels[idx + 1], pixels[idx + 2], pixels[idx + 3]];
                        };
                        const corners = [
                            readPx(0, 0),
                            readPx(pw - 1, 0),
                            readPx(0, ph - 1),
                            readPx(pw - 1, ph - 1),
                        ];
                        const isTransparentBg = corners.filter(c => c[3] < 24).length >= 3;
                        const ref = corners[0];
                        const colorDist = (a, b) => Math.abs(a[0] - b[0]) + Math.abs(a[1] - b[1]) + Math.abs(a[2] - b[2]);
                        const isUniformBorder = !isTransparentBg
                            && ref[3] >= 240
                            && corners.filter(c => c[3] >= 240 && colorDist(c, ref) <= 36).length >= 3;

                        if (isTransparentBg || isUniformBorder) {
                            let minX = pw, minY = ph, maxX = -1, maxY = -1;
                            for (let y = 0; y < ph; y++) {
                                for (let x = 0; x < pw; x++) {
                                    const px = readPx(x, y);
                                    const isBg = isTransparentBg
                                        ? px[3] < 24
                                        : (px[3] >= 230 && colorDist(px, ref) <= 42);
                                    if (!isBg) {
                                        if (x < minX) minX = x;
                                        if (x > maxX) maxX = x;
                                        if (y < minY) minY = y;
                                        if (y > maxY) maxY = y;
                                    }
                                }
                            }
                            if (maxX > minX && maxY > minY) {
                                const bw = maxX - minX + 1;
                                const bh = maxY - minY + 1;
                                // Hanya trim jika subjek valid (>= 12% ukuran) dan benar-benar ada margin kosong signifikan (< 92%)
                                if (bw >= pw * 0.12 && bh >= ph * 0.12 && (bw < pw * 0.92 || bh < ph * 0.92)) {
                                    const padX = Math.round(bw * 0.04);
                                    const padY = Math.round(bh * 0.04);
                                    const tx0 = Math.max(0, minX - padX);
                                    const ty0 = Math.max(0, minY - padY);
                                    const tx1 = Math.min(pw - 1, maxX + padX);
                                    const ty1 = Math.min(ph - 1, maxY + padY);
                                    cropX = Math.round(tx0 / probeScale);
                                    cropY = Math.round(ty0 / probeScale);
                                    cropW = Math.max(1, Math.min(iw - cropX, Math.round((tx1 - tx0 + 1) / probeScale)));
                                    cropH = Math.max(1, Math.min(ih - cropY, Math.round((ty1 - ty0 + 1) / probeScale)));
                                }
                            }
                        }

                        // Potong kotak 1:1 proporsional (fokus wajah/bagian atas-tengah untuk foto potret)
                        const side = Math.min(cropW, cropH);
                        const sx = Math.max(0, Math.min(iw - side, Math.round(cropX + (cropW - side) / 2)));
                        const verticalBias = cropH > cropW ? 0.22 : 0.5;
                        const sy = Math.max(0, Math.min(ih - side, Math.round(cropY + (cropH - side) * verticalBias)));

                        const size = 256;
                        const canvas = document.createElement('canvas');
                        canvas.width = size;
                        canvas.height = size;
                        const ctx = canvas.getContext('2d');
                        ctx.imageSmoothingEnabled = true;
                        ctx.imageSmoothingQuality = 'high';
                        ctx.fillStyle = '#FFFFFF';
                        ctx.fillRect(0, 0, size, size);
                        ctx.drawImage(img, sx, sy, side, side, 0, 0, size, size);
                        applyPreview(canvas.toDataURL('image/jpeg', 0.9));
                    } catch (_) {
                        applyPreview(rawDataUrl);
                    }
                };
                img.onerror = function() {
                    ppModalBusy = false;
                    setPpModalFeedback('error', 'Berkas gambar tidak dapat dibaca. Silakan pilih file foto lain.');
                    syncPpModalButtons();
                };
                img.src = rawDataUrl;
            };
            reader.onerror = function() {
                ppModalBusy = false;
                setPpModalFeedback('error', 'Gagal membaca berkas gambar. Silakan coba lagi.');
                syncPpModalButtons();
            };
            reader.readAsDataURL(file);
        }

        function removePpPhoto() {
            if (ppModalBusy) return;
            tempAvatarPhoto = '';
            const fileInput = document.getElementById('pp-file-input');
            if (fileInput) fileInput.value = '';
            setPpModalFeedback(null, '');
            refreshAllAvatars();
            syncPpModalButtons();
        }

        function saveProfileSettings() {
            @auth
            if (ppModalBusy) return;
            const willRemove = !(tempAvatarPhoto && tempAvatarPhoto.trim() !== '');
            try {
                if (!willRemove) {
                    localStorage.setItem(userPpKey, tempAvatarPhoto);
                } else {
                    localStorage.removeItem(userPpKey);
                }
            } catch (err) {
                setPpModalFeedback('error', 'Gagal menyimpan foto ke penyimpanan browser (kapasitas penuh). Silakan pilih gambar lain.');
                return;
            }
            currentAvatarPhoto = tempAvatarPhoto;
            refreshAllAvatars();
            closeProfileModal();
            showPpSavedFeedback(willRemove ? 'Foto profil berhasil dihapus. Avatar inisial aktif kembali.' : 'Foto profil berhasil diperbarui.');
            @endauth
        }

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                const ppModal = document.getElementById('profile-modal');
                if (ppModal && ppModal.style.display !== 'none') {
                    closeProfileModal();
                }
            }
        });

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
            refreshAllAvatars();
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

        window.dismissJageToast = function(el) {
            if (!el || el.dataset.dismissed === '1') return;
            el.dataset.dismissed = '1';
            el.style.opacity = '0';
            el.style.transform = 'translateY(-8px) scale(0.98)';
            setTimeout(() => {
                const parent = el.parentElement;
                el.remove();
                if (parent && parent.id === 'jage-flash-toast-stack' && parent.children.length === 0) {
                    parent.remove();
                }
            }, 260);
        };

        window.bindJageToastTimer = function(el, durationMs) {
            if (!el) return;
            const ms = Number(durationMs || el.dataset.toastMs || 4000);
            const bar = el.querySelector('[data-toast-bar]');
            let remaining = ms;
            let startedAt = Date.now();
            let timer = null;

            const startCountdown = () => {
                startedAt = Date.now();
                if (bar) {
                    bar.style.transition = `transform ${remaining}ms linear`;
                    requestAnimationFrame(() => { bar.style.transform = 'scaleX(0)'; });
                }
                timer = setTimeout(() => window.dismissJageToast(el), remaining);
            };

            el.addEventListener('mouseenter', () => {
                if (timer) clearTimeout(timer);
                const elapsed = Date.now() - startedAt;
                remaining = Math.max(400, remaining - elapsed);
                if (bar) {
                    const ratio = Math.max(0, Math.min(1, remaining / ms));
                    bar.style.transition = 'none';
                    bar.style.transform = `scaleX(${ratio})`;
                }
            });

            el.addEventListener('mouseleave', () => {
                if (el.dataset.dismissed === '1') return;
                startCountdown();
            });

            startCountdown();
        };

        window.showJageToast = function(type, title, message, durationMs) {
            let stack = document.getElementById('jage-flash-toast-stack');
            if (!stack) {
                stack = document.createElement('div');
                stack.id = 'jage-flash-toast-stack';
                stack.className = 'no-print fixed top-4 right-4 z-[92] w-[calc(100vw-2rem)] max-w-md space-y-2.5 pointer-events-none';
                stack.setAttribute('role', 'status');
                stack.setAttribute('aria-live', 'polite');
                document.body.appendChild(stack);
            }
            const styles = {
                success: { border: 'border-emerald-200/90', iconBox: 'bg-emerald-50 border-emerald-200 text-emerald-600', titleCls: 'text-[#162A45]', bar: 'bg-emerald-500', svg: '<path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>' },
                info: { border: 'border-sky-200/90', iconBox: 'bg-sky-50 border-sky-200 text-sky-600', titleCls: 'text-[#162A45]', bar: 'bg-sky-500', svg: '<path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>' },
                warning: { border: 'border-amber-200/90', iconBox: 'bg-amber-50 border-amber-200 text-amber-600', titleCls: 'text-[#162A45]', bar: 'bg-amber-500', svg: '<path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M5.07 19h13.86c1.54 0 2.5-1.67 1.73-3L13.73 4c-.77-1.33-2.69-1.33-3.46 0L3.34 16c-.77 1.33.19 3 1.73 3z"/>' },
                error: { border: 'border-red-200/90', iconBox: 'bg-red-50 border-red-200 text-red-600', titleCls: 'text-red-700', bar: 'bg-red-500', svg: '<path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M5.07 19h13.86c1.54 0 2.5-1.67 1.73-3L13.73 4c-.77-1.33-2.69-1.33-3.46 0L3.34 16c-.77 1.33.19 3 1.73 3z"/>' },
            };
            const st = styles[type] || styles.info;
            const ms = Number(durationMs || (type === 'error' ? 6000 : 4000));
            const toast = document.createElement('div');
            toast.setAttribute('data-jage-toast', '');
            toast.dataset.toastMs = String(ms);
            toast.className = `pointer-events-auto relative overflow-hidden rounded-2xl bg-white border ${st.border} shadow-xl shadow-slate-900/10 px-4 py-3.5 flex items-start gap-3 transition-all duration-300 opacity-0 -translate-y-2`;
            toast.innerHTML = `
                <div class="w-8 h-8 rounded-xl border ${st.iconBox} flex items-center justify-center shrink-0 mt-0.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24">${st.svg}</svg>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-xs font-extrabold ${st.titleCls}"></p>
                    <p class="text-xs text-[#475569] font-medium leading-snug mt-0.5"></p>
                </div>
                <button type="button" aria-label="Tutup notifikasi" class="w-6 h-6 rounded-lg text-slate-400 hover:text-[#162A45] hover:bg-slate-100 flex items-center justify-center text-base font-bold transition shrink-0 cursor-pointer">&times;</button>
                <span data-toast-bar class="absolute bottom-0 left-0 h-0.5 w-full ${st.bar} origin-left"></span>
            `;
            toast.querySelectorAll('p')[0].textContent = title || 'Informasi';
            toast.querySelectorAll('p')[1].textContent = message || '';
            toast.querySelector('button').onclick = () => window.dismissJageToast(toast);
            stack.appendChild(toast);
            requestAnimationFrame(() => {
                toast.classList.remove('opacity-0', '-translate-y-2');
            });
            window.bindJageToastTimer(toast, ms);
        };

        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('[data-jage-toast]').forEach((el) => {
                window.bindJageToastTimer(el, Number(el.dataset.toastMs || 4000));
            });
        });

        let jageLightboxItems = [];
        let jageLightboxIndex = 0;

        function renderPhotoLightboxFrame() {
            const box = document.getElementById('jage-photo-lightbox');
            const img = document.getElementById('jage-lightbox-img');
            const dl = document.getElementById('jage-lightbox-download');
            const openBtn = document.getElementById('jage-lightbox-open');
            const cap = document.getElementById('jage-lightbox-caption');
            const counter = document.getElementById('jage-lightbox-counter');
            const prevBtn = document.getElementById('jage-lightbox-prev');
            const nextBtn = document.getElementById('jage-lightbox-next');
            const thumbsWrap = document.getElementById('jage-lightbox-thumbs');
            const item = jageLightboxItems[jageLightboxIndex];
            if (!box || !img || !item || !item.url) return;

            img.src = item.url;
            if (dl) dl.href = item.download_url || (item.url + (item.url.includes('?') ? '&' : '?') + 'download=1');
            if (openBtn) openBtn.href = item.url;
            if (cap) cap.textContent = item.caption || 'Foto Bukti Lapangan';

            const multi = jageLightboxItems.length > 1;
            if (counter) {
                counter.textContent = `${jageLightboxIndex + 1} / ${jageLightboxItems.length}`;
                counter.classList.toggle('hidden', !multi);
            }
            if (prevBtn) {
                prevBtn.classList.toggle('hidden', !multi);
                prevBtn.classList.toggle('flex', multi);
            }
            if (nextBtn) {
                nextBtn.classList.toggle('hidden', !multi);
                nextBtn.classList.toggle('flex', multi);
            }
            if (thumbsWrap) {
                thumbsWrap.innerHTML = '';
                thumbsWrap.classList.toggle('hidden', !multi);
                if (multi) {
                    jageLightboxItems.forEach((it, idx) => {
                        const btn = document.createElement('button');
                        btn.type = 'button';
                        btn.onclick = () => {
                            jageLightboxIndex = idx;
                            renderPhotoLightboxFrame();
                        };
                        btn.className = 'w-14 h-11 rounded-lg overflow-hidden border-2 transition cursor-pointer ' + (idx === jageLightboxIndex ? 'border-[#F26513] ring-2 ring-[#F26513]/40 opacity-100' : 'border-white/25 opacity-65 hover:opacity-100');
                        const tImg = document.createElement('img');
                        tImg.src = it.url;
                        tImg.alt = `Foto ${idx + 1}`;
                        tImg.className = 'w-full h-full object-cover';
                        btn.appendChild(tImg);
                        thumbsWrap.appendChild(btn);
                    });
                }
            }
            box.style.display = 'flex';
        }

        window.stepPhotoLightbox = function(delta) {
            if (jageLightboxItems.length <= 1) return;
            jageLightboxIndex = (jageLightboxIndex + delta + jageLightboxItems.length) % jageLightboxItems.length;
            renderPhotoLightboxFrame();
        };

        window.openPhotoLightbox = function(photoUrlOrItems, downloadUrlOrIndex, caption) {
            if (Array.isArray(photoUrlOrItems)) {
                const valid = photoUrlOrItems.filter(it => it && it.url);
                if (!valid.length) return;
                jageLightboxItems = valid.map((it, idx) => ({
                    url: it.url,
                    download_url: it.download_url || (it.url + (it.url.includes('?') ? '&' : '?') + 'download=1'),
                    caption: it.caption || (caption ? (valid.length > 1 ? `${caption} (${idx + 1}/${valid.length})` : caption) : 'Foto Bukti Lapangan'),
                }));
                const startIdx = Number.isInteger(downloadUrlOrIndex) ? downloadUrlOrIndex : 0;
                jageLightboxIndex = Math.max(0, Math.min(startIdx, jageLightboxItems.length - 1));
                renderPhotoLightboxFrame();
                return;
            }
            if (!photoUrlOrItems) return;
            jageLightboxItems = [{
                url: photoUrlOrItems,
                download_url: downloadUrlOrIndex || (photoUrlOrItems + (photoUrlOrItems.includes('?') ? '&' : '?') + 'download=1'),
                caption: caption || 'Foto Bukti Lapangan',
            }];
            jageLightboxIndex = 0;
            renderPhotoLightboxFrame();
        };

        window.closePhotoLightbox = function() {
            const box = document.getElementById('jage-photo-lightbox');
            const img = document.getElementById('jage-lightbox-img');
            if (box) box.style.display = 'none';
            if (img) img.src = '';
            jageLightboxItems = [];
            jageLightboxIndex = 0;
        };

        // Tutup semua modal, dropdown, & laci asisten dengan tombol Escape + navigasi panah galeri Lightbox
        document.addEventListener('keydown', (e) => {
            const lightbox = document.getElementById('jage-photo-lightbox');
            if (lightbox && lightbox.style.display === 'flex') {
                if (e.key === 'ArrowLeft') {
                    e.preventDefault();
                    stepPhotoLightbox(-1);
                    return;
                }
                if (e.key === 'ArrowRight') {
                    e.preventDefault();
                    stepPhotoLightbox(1);
                    return;
                }
            }
            if (e.key !== 'Escape') return;
            if (typeof closePhotoLightbox === 'function') closePhotoLightbox();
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
    @stack('modals')
    @auth
        @if(auth()->user()->isOperatorDesa())
            <!-- Toast Pop-Up Notifikasi Laporan Baru Khusus Operator Desa -->
            <div id="operator-new-report-toast"
                 class="hidden fixed top-4 right-4 z-[95] w-[calc(100vw-2rem)] max-w-sm bg-white border border-[#FDBA74]/80 rounded-2xl shadow-2xl p-4 space-y-2.5 animate-fade-in"
                 role="alert">
                <div class="flex items-start justify-between gap-2">
                    <div class="flex items-start gap-2.5 min-w-0">
                        <div class="w-9 h-9 rounded-xl bg-[#FFF3E8] text-[#EA580C] border border-[#FDBA74]/60 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-extrabold text-[#162A45]">Laporan Banjir Baru Masuk!</p>
                            <p id="operator-toast-meta" class="text-[11px] text-[#5A6B82] mt-0.5 leading-snug">-</p>
                        </div>
                    </div>
                    <button type="button"
                            onclick="document.getElementById('operator-new-report-toast')?.classList.add('hidden')"
                            class="text-slate-400 hover:text-slate-700 font-bold text-xs cursor-pointer shrink-0"
                            aria-label="Tutup notifikasi">✕</button>
                </div>
                <div class="flex items-center justify-end gap-2">
                    <button type="button"
                            onclick="document.getElementById('operator-new-report-toast')?.classList.add('hidden')"
                            class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-bold transition cursor-pointer">
                        Nanti
                    </button>
                    <a id="operator-toast-link"
                       href="{{ route('desa.verifikasi') }}"
                       class="px-3.5 py-1.5 rounded-xl bg-[#F26513] hover:bg-[#D9530A] text-white text-[11px] font-extrabold transition shadow-xs">
                        Periksa Sekarang →
                    </a>
                </div>
            </div>

            <script>
            (function () {
                const PREF_KEY = 'jagesambas_operator_alerts_enabled';
                const SEEN_KEY = 'jagesambas_operator_last_pending_id_{{ (int) (auth()->user()->village_id ?? 0) }}';
                const POLL_URL = "{{ route('desa.pending-alerts') }}";

                function isAlertEnabled() {
                    const v = localStorage.getItem(PREF_KEY);
                    return v === null ? true : v === '1';
                }

                function renderToggleUi() {
                    const enabled = isAlertEnabled();
                    const btn = document.getElementById('btn-operator-alert-toggle');
                    const lbl = document.getElementById('operator-alert-toggle-label');
                    if (lbl) lbl.textContent = enabled ? 'Notifikasi Masuk: Aktif' : 'Notifikasi Masuk: Nonaktif';
                    if (btn) {
                        btn.classList.toggle('bg-[#FFF3E8]', enabled);
                        btn.classList.toggle('border-[#FDBA74]', enabled);
                        btn.classList.toggle('text-[#EA580C]', enabled);
                        btn.classList.toggle('bg-slate-50', !enabled);
                        btn.classList.toggle('border-slate-200', !enabled);
                        btn.classList.toggle('text-slate-500', !enabled);
                    }
                }

                function playGentleBeep() {
                    try {
                        const AudioCtx = window.AudioContext || window.webkitAudioContext;
                        if (!AudioCtx) return;
                        const ctx = new AudioCtx();
                        const osc = ctx.createOscillator();
                        const gain = ctx.createGain();
                        osc.type = 'sine';
                        osc.frequency.setValueAtTime(784, ctx.currentTime);
                        gain.gain.setValueAtTime(0.08, ctx.currentTime);
                        gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.35);
                        osc.connect(gain);
                        gain.connect(ctx.destination);
                        osc.start();
                        osc.stop(ctx.currentTime + 0.36);
                    } catch (_) {}
                }

                function updatePendingBadges(count) {
                    const txt = count > 99 ? '99+' : String(count);
                    ['operator-pending-badge-icon', 'operator-pending-badge-text', 'operator-pending-badge-mobile'].forEach((id) => {
                        const el = document.getElementById(id);
                        if (!el) return;
                        el.textContent = txt;
                        el.classList.toggle('hidden', count <= 0);
                    });
                }

                function showIncomingToast(latest) {
                    const toast = document.getElementById('operator-new-report-toast');
                    const meta = document.getElementById('operator-toast-meta');
                    const link = document.getElementById('operator-toast-link');
                    if (!toast || !latest) return;
                    if (meta) {
                        meta.textContent = `${latest.report_code} · ${latest.water_level_label} dari ${latest.reporter_name} (${latest.created_at_wib})`;
                    }
                    if (link && latest.verify_url) link.href = latest.verify_url;
                    toast.classList.remove('hidden');
                    playGentleBeep();

                    if ('Notification' in window && Notification.permission === 'granted') {
                        try {
                            new Notification('Laporan Banjir Baru Masuk — JageSambas', {
                                body: `${latest.report_code} (${latest.water_level_label}) oleh ${latest.reporter_name}`,
                            });
                        } catch (_) {}
                    }
                }

                window.toggleOperatorAlertPreference = function () {
                    const next = !isAlertEnabled();
                    localStorage.setItem(PREF_KEY, next ? '1' : '0');
                    if (next && 'Notification' in window && Notification.permission === 'default') {
                        Notification.requestPermission().catch(() => {});
                    }
                    renderToggleUi();
                };

                let initialized = false;
                async function pollPendingAlerts() {
                    if (document.hidden) return;
                    try {
                        const res = await fetch(POLL_URL, { headers: { 'Accept': 'application/json' } });
                        if (!res.ok) return;
                        const data = await res.json();
                        updatePendingBadges(Number(data.pending_count || 0));

                        const latest = data.latest_pending;
                        if (latest && latest.id) {
                            const lastSeen = Number(sessionStorage.getItem(SEEN_KEY) || 0);
                            if (!initialized && lastSeen === 0) {
                                sessionStorage.setItem(SEEN_KEY, String(latest.id));
                            } else if (Number(latest.id) > lastSeen) {
                                sessionStorage.setItem(SEEN_KEY, String(latest.id));
                                if (isAlertEnabled()) {
                                    showIncomingToast(latest);
                                }
                            }
                        }
                        initialized = true;
                    } catch (_) {}
                }

                document.addEventListener('DOMContentLoaded', () => {
                    renderToggleUi();
                    pollPendingAlerts();
                    setInterval(pollPendingAlerts, 15000);
                });
            })();
            </script>
        @endif

        <!-- POP-UP DROPDOWN NOTIFIKASI HEADER (SEMUA ROLE LOGIN) -->
        <div id="jage-notif-popover"
             class="hidden no-print fixed z-[88] w-[360px] max-w-[calc(100vw-1.5rem)] bg-white border border-[#E2E8F0] rounded-2xl shadow-2xl shadow-slate-900/15 overflow-hidden"
             role="dialog"
             aria-label="Daftar Notifikasi">
            <div class="px-4 py-3 bg-[#F8F9FB] border-b border-[#E5E9F0] flex items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="text-xs font-extrabold text-[#162A45]">Notifikasi</span>
                    <span id="jage-notif-pop-count" class="hidden px-2 py-0.5 rounded-full bg-[#FFF3E8] text-[#EA580C] border border-[#FDBA74]/70 text-[10px] font-bold">0 baru</span>
                </div>
                <button type="button"
                        id="jage-notif-mark-all-btn"
                        onclick="markAllNotificationsFromPopover()"
                        class="hidden text-[11px] font-bold text-[#162A45] hover:text-[#F26513] transition-colors cursor-pointer">
                    Tandai semua dibaca
                </button>
            </div>

            <div id="jage-notif-pop-list" class="max-h-[360px] overflow-y-auto divide-y divide-[#EEF2F6]">
                <div class="px-4 py-8 text-center text-xs text-[#64748B]">Memuat notifikasi...</div>
            </div>

            <div class="px-4 py-2.5 bg-[#F8F9FB] border-t border-[#E5E9F0] flex items-center justify-between gap-2">
                <a href="{{ route('notifications.index') }}"
                   class="w-full text-center text-[11.5px] font-bold text-[#162A45] hover:text-[#F26513] transition-colors inline-flex items-center justify-center gap-1">
                    <span>{{ (auth()->user()->isOperatorDesa() || auth()->user()->isAdminBpbd()) ? 'Kirim & Kelola Pusat Notifikasi' : 'Lihat Semua Riwayat Notifikasi' }}</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                    </svg>
                </a>
            </div>
        </div>

        <script>
        (function () {
            const SUMMARY_URL = "{{ route('notifications.summary') }}";
            const READ_ALL_URL = "{{ route('notifications.read-all') }}";
            let activeNotifTrigger = null;

            function escNotif(s) {
                return String(s ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;');
            }

            function syncNotificationBadges(count) {
                const txt = count > 99 ? '99+' : String(count);
                document.querySelectorAll('[data-notif-badge]').forEach((el) => {
                    el.textContent = txt;
                    el.classList.toggle('hidden', count <= 0);
                });
                document.querySelectorAll('[data-notif-link]').forEach((el) => {
                    el.title = count > 0 ? `Notifikasi (${count})` : 'Notifikasi';
                });
                const popCount = document.getElementById('jage-notif-pop-count');
                const markAllBtn = document.getElementById('jage-notif-mark-all-btn');
                if (popCount) {
                    popCount.textContent = `${count} baru`;
                    popCount.classList.toggle('hidden', count <= 0);
                }
                if (markAllBtn) {
                    markAllBtn.classList.toggle('hidden', count <= 0);
                }
            }

            function renderNotifPopoverItems(items) {
                const listEl = document.getElementById('jage-notif-pop-list');
                if (!listEl) return;
                if (!Array.isArray(items) || items.length === 0) {
                    listEl.innerHTML = `
                        <div class="px-5 py-8 text-center space-y-1.5">
                            <div class="w-9 h-9 rounded-xl bg-[#F5F7FA] border border-[#E5E9F0] text-[#94A3B8] mx-auto flex items-center justify-center">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                                </svg>
                            </div>
                            <p class="text-xs font-bold text-[#162A45]">Belum ada notifikasi</p>
                            <p class="text-[11px] text-[#64748B]">Peringatan dini dan pembaruan laporan akan muncul di sini.</p>
                        </div>
                    `;
                    return;
                }

                listEl.innerHTML = items.map((item) => {
                    const unreadBg = item.is_unread ? 'bg-[#FFF9F5] hover:bg-[#FFF3E8]/75' : 'bg-white hover:bg-[#F8F9FB]';
                    const dot = item.is_unread
                        ? '<span class="w-2 h-2 rounded-full bg-[#F26513] shrink-0 mt-1.5"></span>'
                        : '<span class="w-2 h-2 rounded-full bg-slate-200 shrink-0 mt-1.5"></span>';
                    const catClass = item.level === 'danger' || item.level === 'awas'
                        ? 'bg-red-50 text-red-700 border-red-200'
                        : (item.is_unread ? 'bg-[#FFF3E8] text-[#C2410C] border-[#FDBA74]/70' : 'bg-[#F5F7FA] text-[#5A6B82] border-[#E5E9F0]');
                    return `
                        <a href="${escNotif(item.open_url)}"
                           class="block px-4 py-3 ${unreadBg} transition-colors group">
                            <div class="flex items-start gap-2.5">
                                ${dot}
                                <div class="min-w-0 flex-1 space-y-1">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded border text-[9.5px] font-bold uppercase tracking-wide ${catClass}">${escNotif(item.category_label)}</span>
                                        <span class="text-[10px] text-[#64748B] shrink-0">${escNotif(item.time_ago)}</span>
                                    </div>
                                    <p class="text-xs font-extrabold text-[#162A45] group-hover:text-[#F26513] leading-snug transition-colors">${escNotif(item.title)}</p>
                                    ${item.message ? `<p class="text-[11px] text-[#475569] leading-snug line-clamp-2">${escNotif(item.message)}</p>` : ''}
                                    <div class="flex items-center justify-between pt-0.5 text-[10px]">
                                        <span class="text-[#94A3B8]">${escNotif(item.time_wib)}</span>
                                        <span class="font-bold text-[#162A45] group-hover:text-[#F26513] inline-flex items-center gap-0.5 transition-colors">
                                            <span>${escNotif(item.target_label)}</span>
                                            <svg class="w-3 h-3 transition-transform group-hover:translate-x-0.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </a>
                    `;
                }).join('');
            }

            async function loadNotificationSummary(renderList = false) {
                try {
                    const res = await fetch(SUMMARY_URL, { headers: { 'Accept': 'application/json' }, cache: 'no-store' });
                    if (!res.ok) return;
                    const data = await res.json();
                    if (typeof data.unread_count === 'number') {
                        syncNotificationBadges(data.unread_count);
                    }
                    if (renderList && Array.isArray(data.items)) {
                        renderNotifPopoverItems(data.items);
                    }
                } catch (_) {
                    if (renderList) {
                        const listEl = document.getElementById('jage-notif-pop-list');
                        if (listEl) listEl.innerHTML = '<div class="px-4 py-6 text-center text-xs text-red-600">Gagal memuat notifikasi.</div>';
                    }
                }
            }

            function positionNotifPopover(triggerBtn) {
                const pop = document.getElementById('jage-notif-popover');
                if (!pop || !triggerBtn) return;
                const rect = triggerBtn.getBoundingClientRect();
                const popWidth = Math.min(360, window.innerWidth - 24);
                let left = rect.right - popWidth;
                if (left < 12) left = 12;
                if (left + popWidth > window.innerWidth - 12) left = window.innerWidth - popWidth - 12;
                const top = Math.min(rect.bottom + 8, window.innerHeight - 120);
                pop.style.left = `${Math.round(left)}px`;
                pop.style.top = `${Math.round(top)}px`;
            }

            window.closeNotifPopover = function() {
                const pop = document.getElementById('jage-notif-popover');
                if (pop) pop.classList.add('hidden');
                if (activeNotifTrigger) {
                    activeNotifTrigger.setAttribute('aria-expanded', 'false');
                    activeNotifTrigger = null;
                }
            };

            window.toggleNotifPopover = function(e, triggerBtn) {
                if (e) e.stopPropagation();
                const pop = document.getElementById('jage-notif-popover');
                if (!pop) return;

                // Tutup dropdown profil jika sedang terbuka
                document.querySelectorAll('.profile-menu-dropdown').forEach(m => m.classList.add('hidden'));
                document.querySelectorAll('.profile-chevron-icon').forEach(c => c.style.transform = 'rotate(0deg)');

                const isOpen = !pop.classList.contains('hidden') && activeNotifTrigger === triggerBtn;
                if (isOpen) {
                    window.closeNotifPopover();
                    return;
                }

                activeNotifTrigger = triggerBtn;
                triggerBtn.setAttribute('aria-expanded', 'true');
                positionNotifPopover(triggerBtn);
                pop.classList.remove('hidden');
                loadNotificationSummary(true);
            };

            window.markAllNotificationsFromPopover = async function() {
                const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                try {
                    const res = await fetch(READ_ALL_URL, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrf,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                    });
                    if (res.ok) {
                        syncNotificationBadges(0);
                        await loadNotificationSummary(true);
                        if (typeof window.showJageToast === 'function') {
                            window.showJageToast('success', 'Notifikasi Dibaca', 'Semua notifikasi ditandai sudah dibaca.', 3200);
                        }
                    }
                } catch (_) {}
            };

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    window.closeNotifPopover();
                }
            });

            document.addEventListener('click', (e) => {
                const pop = document.getElementById('jage-notif-popover');
                if (!pop || pop.classList.contains('hidden')) return;
                if (!e.target.closest('#jage-notif-popover') && !e.target.closest('[data-notif-link]')) {
                    window.closeNotifPopover();
                }
            });

            window.addEventListener('resize', () => {
                if (activeNotifTrigger) positionNotifPopover(activeNotifTrigger);
            });

            document.addEventListener('DOMContentLoaded', () => {
                setInterval(() => {
                    if (!document.hidden) {
                        const pop = document.getElementById('jage-notif-popover');
                        const isPopOpen = pop && !pop.classList.contains('hidden');
                        loadNotificationSummary(isPopOpen);
                    }
                }, 30000);
            });
        })();
        </script>
    @endauth

    <!-- Sinkronisasi Otomatis Token CSRF agar Sesi Tab Lama Tidak Memunculkan 419 -->
    <script>
    (function () {
        const REFRESH_URL = @json(route('csrf.refresh'));
        let lastRefreshedAt = Date.now();
        let inFlight = false;

        async function syncCsrfToken(force) {
            if (inFlight) return;
            if (!force && (Date.now() - lastRefreshedAt) < 5 * 60 * 1000) return;
            inFlight = true;
            try {
                const res = await fetch(REFRESH_URL, {
                    method: 'GET',
                    credentials: 'same-origin',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    cache: 'no-store'
                });
                if (!res.ok) return;
                const data = await res.json();
                if (!data || !data.token) return;
                const meta = document.querySelector('meta[name="csrf-token"]');
                if (meta) meta.setAttribute('content', data.token);
                document.querySelectorAll('input[name="_token"]').forEach(function (input) {
                    input.value = data.token;
                });
                lastRefreshedAt = Date.now();
            } catch (_) {}
            finally {
                inFlight = false;
            }
        }

        document.addEventListener('visibilitychange', function () {
            if (!document.hidden) syncCsrfToken(false);
        });
        window.addEventListener('pageshow', function (event) {
            if (event.persisted) syncCsrfToken(true);
        });
        setInterval(function () {
            if (!document.hidden) syncCsrfToken(false);
        }, 20 * 60 * 1000);
    })();
    </script>
    @stack('scripts')
</body>
</html>
