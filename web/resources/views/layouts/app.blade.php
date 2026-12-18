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
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="{{ asset('js/jagesambas-map-helpers.js') }}?v={{ @filemtime(public_path('js/jagesambas-map-helpers.js')) ?: 1 }}"></script>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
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
                                900: '#04202E',
                                800: '#0A3C55',
                                700: '#0F5E83',
                                600: '#1786B4',
                                500: '#4FB3DA',
                                300: '#98D5EE',
                                100: '#E1F2FA',
                            }
                        }
                    }
                }
            }
        </script>
    @endif
    <style>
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
            border-radius: 14px !important;
            padding: 10px 12px !important;
            font-family: 'Plus Jakarta Sans', sans-serif !important;
            background: rgba(255, 255, 255, 0.96) !important;
            backdrop-filter: blur(8px);
            border: 1px solid rgba(148, 163, 184, 0.32) !important;
            box-shadow: 0 18px 36px -12px rgba(15, 23, 42, 0.24), 0 4px 12px -2px rgba(15, 23, 42, 0.08) !important;
            min-width: 204px;
            max-width: min(252px, 78vw);
            color: #0F172A;
            animation: jagePopupIn 0.18s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .maplibregl-popup:not(.lapor-hover-popup) {
            max-width: min(256px, 80vw) !important;
        }
        .maplibregl-popup.lapor-hover-popup .maplibregl-popup-content {
            min-width: 0;
            padding: 8px 11px !important;
            border-radius: 12px !important;
            box-shadow: 0 10px 22px -8px rgba(15, 23, 42, 0.22) !important;
        }
        .maplibregl-popup-close-button {
            top: 7px !important;
            right: 7px !important;
            width: 22px !important;
            height: 22px !important;
            border-radius: 9999px !important;
            background: #F1F5F9 !important;
            color: #475569 !important;
            font-size: 15px !important;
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
        .jage-pop { font-size: 11px; line-height: 1.35; color: #0F172A; width: 100%; box-sizing: border-box; }
        .jage-pop-head { padding-right: 24px; }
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
        .jage-pop-title { font-size: 12px; font-weight: 800; color: #0F172A; line-height: 1.28; margin: 0; }
        .jage-pop-sub { font-size: 10px; color: #64748B; margin-top: 2px; font-weight: 500; }
        .jage-pop-stat {
            margin-top: 6px; padding: 6px 8px; border-radius: 10px;
            background: #F8FAFC; border: 1px solid #E2E8F0;
        }
        .jage-pop-stat-row { display: flex; align-items: center; justify-content: space-between; gap: 6px; font-size: 10px; }
        .jage-pop-bar { margin-top: 4px; height: 4px; width: 100%; border-radius: 9999px; background: #E2E8F0; overflow: hidden; }
        .jage-pop-bar > span { display: block; height: 100%; border-radius: 9999px; background: linear-gradient(90deg, #0284C7, #38BDF8); }
        .jage-pop-actions { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 5px; margin-top: 6px; width: 100%; }
        .jage-pop-btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 4px;
            min-width: 0; max-width: 100%; box-sizing: border-box;
            padding: 5px 8px; border-radius: 8px; font-size: 10.5px; font-weight: 700; line-height: 1.25;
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
<body class="{{ auth()->check() ? (auth()->user()->isOperatorDesa() ? 'operator-mode bg-[#F8F9FB] text-[#162A45] min-h-screen antialiased flex flex-col md:flex-row p-0 md:p-3 gap-0 md:gap-3' : (auth()->user()->isAdminBpbd() ? 'admin-mode bg-[#F8F9FB] text-[#162A45] min-h-screen antialiased flex flex-col md:flex-row p-0 md:p-3 gap-0 md:gap-3' : 'warga-mode bg-[#F8F9FB] text-[#162A45] min-h-screen antialiased flex flex-col md:flex-row p-0 md:p-3 gap-0 md:gap-3')) : 'guest-mode bg-[#F8F9FB] text-[#162A45] min-h-screen antialiased flex flex-col' }}">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[120] focus:px-4 focus:py-2 focus:rounded-xl focus:bg-[#162A45] focus:text-white focus:text-xs focus:font-bold focus:shadow-lg">Lewati ke konten utama</a>

    <div id="jage-offline-banner"
         role="status"
         aria-live="polite"
         class="no-print hidden fixed top-3 left-1/2 -translate-x-1/2 z-[90] w-[calc(100vw-1.5rem)] max-w-lg rounded-2xl bg-[#162A45]/95 backdrop-blur-md text-white border border-amber-400/60 shadow-2xl px-4 py-2.5">
        <div class="flex items-center justify-center gap-2.5">
            <span class="w-7 h-7 rounded-xl bg-amber-500/20 border border-amber-400/40 text-amber-300 flex items-center justify-center shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.288 15.038a5.25 5.25 0 017.424 0M5.106 11.856c3.807-3.808 9.98-3.808 13.788 0M1.924 8.674c5.565-5.565 14.587-5.565 20.152 0M12.53 18.22l-.53.53-.53-.53a.75.75 0 011.06 0z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18"/>
                </svg>
            </span>
            <span class="text-xs font-semibold text-amber-100 leading-snug">Koneksi terputus — menampilkan data terakhir yang tersimpan.</span>
        </div>
    </div>

    @guest
    <!-- ======================================================== -->
    <!-- TOP NAVIGATION BAR PENUH KHUSUS MODE GUEST (60% WHITE · NAVY #162A45 · ORANGE #F26513) -->
    <!-- ======================================================== -->
    <header class="native-safe-top w-full sticky top-0 z-50 bg-white/95 backdrop-blur-md shadow-2xs border-b border-[#E5E9F0]">
        <div class="w-full px-3 sm:px-4 lg:px-6 h-16 flex items-center justify-between gap-2 lg:gap-4 min-w-0">
            
            <!-- Sisi Kiri: Logo JageSambas + Subjudul -->
            <a href="{{ route('public.landing') }}" class="flex items-center gap-3 shrink-0 group outline-none">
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

                <!-- 3. Kesiapsiagaan Lapangan Desa -->
                <a href="{{ route('desa.kesiapsiagaan') }}"
                   class="sidebar-nav-item relative flex items-center glow-hover group {{ request()->routeIs('desa.kesiapsiagaan') ? 'bg-white text-[#162A45] font-extrabold shadow-md' : 'text-slate-300 hover:text-white hover:bg-white/10' }}"
                   title="Kesiapsiagaan Lapangan Desa">
                    <div class="sidebar-icon-box shrink-0 {{ request()->routeIs('desa.kesiapsiagaan') ? 'text-[#F26513]' : '' }}">
                        <svg class="w-5 h-5 transition-transform duration-300 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                        </svg>
                    </div>
                    <div class="sidebar-text text-xs whitespace-nowrap overflow-hidden">
                        <span>Kesiapsiagaan Desa</span>
                    </div>
                    <div class="sidebar-popup">
                        <div class="bg-[#162A45] text-white text-xs font-bold px-3 py-1.5 rounded-xl shadow-2xl border border-white/25 relative">
                            <span class="absolute -left-1.5 top-1/2 -translate-y-1/2 w-0 h-0 border-solid border-r-[#162A45] border-r-[6px] border-y-transparent border-y-[4px] border-l-0"></span>
                            <span>Kesiapsiagaan Desa</span>
                        </div>
                    </div>
                </a>

                <!-- 4. Kelola Posko Desa -->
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

                <!-- 2. Kontrol Status Siaga Desa -->
                <a href="{{ route('bpbd.kontrol-desa') }}"
                   class="sidebar-nav-item relative flex items-center glow-hover group {{ request()->routeIs('bpbd.kontrol-desa') ? 'bg-white text-[#162A45] ring-1 ring-[#FDBA74]/50 font-extrabold shadow-md' : 'text-slate-300 hover:text-white hover:bg-white/10' }}"
                   title="Kontrol Status Siaga Desa">
                    <div class="sidebar-icon-box shrink-0 {{ request()->routeIs('bpbd.kontrol-desa') ? 'text-[#F26513]' : '' }}">
                        <svg class="w-5 h-5 transition-transform duration-300 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                        </svg>
                    </div>
                    <div class="sidebar-text text-xs whitespace-nowrap overflow-hidden">
                        <span>Kontrol Siaga Desa</span>
                    </div>
                    <div class="sidebar-popup">
                        <div class="bg-[#0F1E33] text-white text-xs font-bold px-3 py-1.5 rounded-xl shadow-2xl border border-[#FDBA74]/40 relative">
                            <span class="absolute -left-1.5 top-1/2 -translate-y-1/2 w-0 h-0 border-solid border-r-[#0F1E33] border-r-[6px] border-y-transparent border-y-[4px] border-l-0"></span>
                            <span>Kontrol Siaga Desa</span>
                        </div>
                    </div>
                </a>

                <!-- 3. Peta Sebaran Kabupaten -->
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

        @unless(request()->routeIs('login', 'register', 'otp.show', 'password.request', 'password.reset'))
        <div class="mt-auto pt-2.5 border-t border-white/15 w-full">
            <button type="button"
                    id="bpbd-assistant-sidebar-toggle"
                    onclick="toggleBpbdAssistant()"
                    aria-expanded="false"
                    aria-controls="bpbd-assistant-panel"
                    aria-label="Buka Asisten Siaga BPBD"
                    title="Asisten BPBD"
                    class="sidebar-nav-item relative flex items-center w-full glow-hover group bg-[#F26513]/20 hover:bg-[#F26513] text-white border border-[#FDBA74]/35 transition-all duration-200 cursor-pointer">
                <div class="sidebar-icon-box shrink-0 relative text-[#FDBA74] group-hover:text-white">
                    <svg class="w-5 h-5 transition-transform duration-300 group-hover:scale-110" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
                    </svg>
                    <span class="absolute top-1.5 right-1.5 flex h-2 w-2">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[#F26513] opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2 w-2 bg-[#F26513] ring-1 ring-white/80"></span>
                    </span>
                </div>
                <div class="sidebar-text text-xs font-extrabold whitespace-nowrap overflow-hidden text-left">
                    <span>Asisten BPBD</span>
                </div>
                <div class="sidebar-popup">
                    <div class="bg-[#0F1E33] text-white text-xs font-bold px-3 py-1.5 rounded-xl shadow-2xl border border-[#FDBA74]/40 flex items-center gap-1.5 relative whitespace-nowrap">
                        <span class="absolute -left-1.5 top-1/2 -translate-y-1/2 w-0 h-0 border-solid border-r-[#0F1E33] border-r-[6px] border-y-transparent border-y-[4px] border-l-0"></span>
                        <span class="w-1.5 h-1.5 rounded-full bg-[#F26513]"></span>
                        <span>Asisten BPBD</span>
                    </div>
                </div>
            </button>
        </div>
        @endunless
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

    <!-- HEADER MOBILE KHUSUS PENGGUNA LOGIN (DEEP NAVY STICKY FULL-WIDTH) -->
    <header class="native-safe-top md:hidden sticky top-0 z-50 w-full text-white shadow-md border-b border-white/15 no-print"
            style="background: linear-gradient(135deg, #162A45 0%, #0F1E33 100%);">
        <div class="w-full h-14 px-2.5 sm:px-3.5 flex items-center justify-between gap-2">
            <a href="{{ route('public.map') }}" class="flex items-center gap-2 min-w-0 flex-1">
                <div class="w-8 h-8 rounded-xl bg-white p-1 flex items-center justify-center shrink-0 shadow-2xs">
                    <img src="{{ asset('images/logo.png') }}" alt="Logo JageSambas" class="w-full h-full object-contain">
                </div>
                <div class="min-w-0">
                    <span class="font-extrabold text-[13px] tracking-tight block leading-tight whitespace-nowrap">JageSambas</span>
                    <span class="text-[10.5px] text-white/75 block leading-snug mt-0.5 truncate">{{ auth()->user()->name }}</span>
                </div>
            </a>
            <div class="flex items-center gap-1.5 shrink-0">
                <button type="button"
                        data-notif-link
                        onclick="toggleNotifPopover(event, this)"
                        aria-haspopup="dialog"
                        aria-expanded="false"
                        class="relative w-9 h-9 rounded-xl bg-white/10 hover:bg-white/20 border border-white/15 flex items-center justify-center transition-colors cursor-pointer {{ request()->routeIs('notifications.*') ? 'ring-1 ring-white/70 bg-white/20' : '' }}"
                        title="Notifikasi{{ $unreadNotifCount > 0 ? " ({$unreadNotifCount})" : '' }}"
                        aria-label="Notifikasi">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                    </svg>
                    <span data-notif-badge class="{{ $unreadNotifCount > 0 ? '' : 'hidden ' }}absolute -top-1 -right-1 min-w-[16px] h-4 px-1 rounded-full bg-red-500 text-white text-[10px] font-black flex items-center justify-center leading-none shadow-sm">{{ $unreadNotifCount > 99 ? '99+' : $unreadNotifCount }}</span>
                </button>
                @include('components.profile-badge', ['mobileHeader' => true])
            </div>
        </div>
    </header>
    @endauth

    <!-- AREA KONTEN UTAMA: MELEBAR PENUH DI DESKTOP PADA MODE GUEST (TANPA SIDEBAR) -->
    <main id="main-content" tabindex="-1" class="{{ auth()->check() ? 'flex-1 flex flex-col min-w-0 px-3 pt-3 md:px-0 md:pt-0 space-y-4 pb-28 md:pb-6' : 'flex-1 flex flex-col min-w-0 px-3 md:px-5 py-4 space-y-4 pb-28 lg:pb-16 w-full' }}">
        
        @if(session('success') || session('info') || session('error'))
            <div id="jage-flash-toast-stack"
                 class="no-print fixed {{ auth()->check() ? 'top-[4.25rem] md:top-4' : 'top-[4.5rem]' }} right-3 md:right-4 z-[92] w-[calc(100vw-1.5rem)] max-w-md space-y-2.5 pointer-events-none"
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
        <nav class="native-bottom-nav md:hidden fixed bottom-0 inset-x-0 h-16 border-t border-white/15 shadow-2xl z-50 flex items-center justify-around px-1.5 select-none no-print"
             style="background: linear-gradient(180deg, #162A45 0%, #0F1E33 100%);">
            <!-- 1. Peta -->
            <a href="{{ route('public.map') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ request()->routeIs('public.map') ? 'text-[#FDBA74] font-bold' : 'text-slate-300 hover:text-white' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                </svg>
                <span class="text-[11px] leading-tight mt-0.5 whitespace-nowrap">Peta</span>
            </a>

            <!-- 2. Riwayat -->
            <a href="{{ route('warga.laporan-saya') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ request()->routeIs('warga.laporan-saya') ? 'text-[#FDBA74] font-bold' : 'text-slate-300 hover:text-white' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                </svg>
                <span class="text-[11px] leading-tight mt-0.5 whitespace-nowrap">Riwayat</span>
            </a>

            <!-- 3. + Lapor (Tombol Tengah Menonjol Oranye #F26513) -->
            <a href="{{ route('warga.lapor') }}" 
               class="-mt-4 pb-0.5 flex flex-col items-center group relative z-10 px-1.5 shrink-0">
                <div class="w-12 h-12 rounded-full bg-[#F26513] border-2 border-[#FDBA74] text-white shadow-xl flex items-center justify-center transition-all duration-200 group-hover:scale-105 group-hover:bg-[#D9530A] active:scale-95">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                    </svg>
                </div>
                <span class="text-[11px] leading-tight font-extrabold text-white mt-0.5 tracking-tight whitespace-nowrap">+ Lapor</span>
            </a>

            <!-- 4. Posko -->
            <a href="{{ route('posko.index') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ request()->routeIs('posko.index') ? 'text-[#FDBA74] font-bold' : 'text-slate-300 hover:text-white' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                </svg>
                <span class="text-[11px] leading-tight mt-0.5 whitespace-nowrap">Posko</span>
            </a>

            <!-- 5. Panduan -->
            <a href="{{ route('panduan.index') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ request()->routeIs('panduan.index') ? 'text-[#FDBA74] font-bold' : 'text-slate-300 hover:text-white' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                </svg>
                <span class="text-[11px] leading-tight mt-0.5 whitespace-nowrap">Panduan</span>
            </a>
        </nav>
        @elseif(auth()->user()->isOperatorDesa())
        <!-- MODE OPERATOR DESA (DEEP NAVY + AKTIF PUTIH + BADGE ORANYE) -->
        <nav class="native-bottom-nav md:hidden fixed bottom-0 inset-x-0 h-16 border-t border-white/15 shadow-2xl z-50 flex items-center justify-around px-1.5 select-none no-print"
             style="background: linear-gradient(180deg, #162A45 0%, #0F1E33 100%);">
            <!-- 1. Pantauan Desa -->
            <a href="{{ route('desa.dashboard') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ request()->routeIs('desa.dashboard') ? 'text-white font-extrabold' : 'text-slate-400 hover:text-white' }}">
                <svg class="w-5 h-5 {{ request()->routeIs('desa.dashboard') ? 'text-[#F26513]' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                </svg>
                <span class="text-[11px] leading-tight mt-0.5 whitespace-nowrap">Pantauan</span>
            </a>

            <!-- 2. Verifikasi Laporan -->
            <a href="{{ route('desa.verifikasi') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ request()->routeIs('desa.verifikasi') ? 'text-white font-extrabold' : 'text-slate-400 hover:text-white' }}">
                <div class="relative">
                    <svg class="w-5 h-5 {{ request()->routeIs('desa.verifikasi') ? 'text-[#F26513]' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span id="operator-pending-badge-mobile"
                          class="{{ ($operatorPendingCount ?? 0) > 0 ? '' : 'hidden' }} absolute -top-1.5 -right-2 min-w-[16px] h-4 px-1 rounded-full bg-[#F26513] text-white text-[10px] font-black flex items-center justify-center leading-none">
                        {{ ($operatorPendingCount ?? 0) > 99 ? '99+' : ($operatorPendingCount ?? 0) }}
                    </span>
                </div>
                <span class="text-[11px] leading-tight mt-0.5 whitespace-nowrap">Verifikasi</span>
            </a>

            <!-- 3. Kesiapsiagaan Desa -->
            <a href="{{ route('desa.kesiapsiagaan') }}"
               class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ request()->routeIs('desa.kesiapsiagaan') ? 'text-white font-extrabold' : 'text-slate-400 hover:text-white' }}">
                <svg class="w-5 h-5 {{ request()->routeIs('desa.kesiapsiagaan') ? 'text-[#F26513]' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                </svg>
                <span class="text-[11px] leading-tight mt-0.5 whitespace-nowrap">Siaga</span>
            </a>

            <!-- 4. Kelola Posko Desa -->
            <a href="{{ route('desa.posko') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ request()->routeIs('desa.posko') ? 'text-white font-extrabold' : 'text-slate-400 hover:text-white' }}">
                <svg class="w-5 h-5 {{ request()->routeIs('desa.posko') ? 'text-[#F26513]' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                </svg>
                <span class="text-[11px] leading-tight mt-0.5 whitespace-nowrap">Posko</span>
            </a>

            <!-- 5. Riwayat & Rekap -->
            <a href="{{ route('desa.rekap') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ request()->routeIs('desa.rekap') ? 'text-white font-extrabold' : 'text-slate-400 hover:text-white' }}">
                <svg class="w-5 h-5 {{ request()->routeIs('desa.rekap') ? 'text-[#F26513]' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span class="text-[11px] leading-tight mt-0.5 whitespace-nowrap">Rekap</span>
            </a>
        </nav>
        @elseif(auth()->user()->isAdminBpbd() || auth()->user()->role === 'admin')
        <!-- MODE ADMIN BPBD (DEEP NAVY + AKTIF PUTIH + IKON ORANYE, SERAGAM DENGAN OPERATOR DESA) -->
        <nav class="native-bottom-nav md:hidden fixed bottom-0 inset-x-0 h-16 border-t border-white/15 shadow-2xl z-50 flex items-center justify-around px-1 select-none no-print"
             style="background: linear-gradient(180deg, #162A45 0%, #0F1E33 100%);">
            <!-- 1. Dashboard -->
            <a href="{{ route('bpbd.dashboard') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ request()->routeIs('bpbd.dashboard') ? 'text-white font-extrabold' : 'text-slate-400 hover:text-white' }}">
                <svg class="w-5 h-5 {{ request()->routeIs('bpbd.dashboard') ? 'text-[#F26513]' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                </svg>
                <span class="text-[11px] leading-tight mt-0.5 whitespace-nowrap">Dashboard</span>
            </a>

            <!-- 2. Kontrol Siaga Desa -->
            <a href="{{ route('bpbd.kontrol-desa') }}"
               class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ request()->routeIs('bpbd.kontrol-desa') ? 'text-white font-extrabold' : 'text-slate-400 hover:text-white' }}">
                <svg class="w-5 h-5 {{ request()->routeIs('bpbd.kontrol-desa') ? 'text-[#F26513]' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                </svg>
                <span class="text-[11px] leading-tight mt-0.5 whitespace-nowrap">Siaga</span>
            </a>

            <!-- 3. Peta Sebaran -->
            <a href="{{ route('bpbd.peta') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ request()->routeIs('bpbd.peta') ? 'text-white font-extrabold' : 'text-slate-400 hover:text-white' }}">
                <svg class="w-5 h-5 {{ request()->routeIs('bpbd.peta') ? 'text-[#F26513]' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                </svg>
                <span class="text-[11px] leading-tight mt-0.5 whitespace-nowrap">Peta</span>
            </a>

            <!-- 4. Laporan -->
            <a href="{{ route('bpbd.laporan') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ request()->routeIs('bpbd.laporan') ? 'text-white font-extrabold' : 'text-slate-400 hover:text-white' }}">
                <div class="relative">
                    <svg class="w-5 h-5 {{ request()->routeIs('bpbd.laporan') ? 'text-[#F26513]' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                    </svg>
                    @if(($bpbdPendingReportsCount ?? 0) > 0)
                        <span class="absolute -top-1.5 -right-2 min-w-[16px] h-4 px-1 rounded-full bg-[#F26513] text-white text-[10px] font-black flex items-center justify-center leading-none">{{ $bpbdPendingReportsCount > 99 ? '99+' : $bpbdPendingReportsCount }}</span>
                    @endif
                </div>
                <span class="text-[11px] leading-tight mt-0.5 whitespace-nowrap">Laporan</span>
            </a>

            <!-- 5. Posko -->
            <a href="{{ route('bpbd.posko') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ request()->routeIs('bpbd.posko') ? 'text-white font-extrabold' : 'text-slate-400 hover:text-white' }}">
                <svg class="w-5 h-5 {{ request()->routeIs('bpbd.posko') ? 'text-[#F26513]' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                </svg>
                <span class="text-[11px] leading-tight mt-0.5 whitespace-nowrap">Posko</span>
            </a>

            <!-- 6. Operator -->
            <a href="{{ route('bpbd.operator') }}" 
               class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ request()->routeIs('bpbd.operator*') ? 'text-white font-extrabold' : 'text-slate-400 hover:text-white' }}">
                <svg class="w-5 h-5 {{ request()->routeIs('bpbd.operator*') ? 'text-[#F26513]' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                </svg>
                <span class="text-[11px] leading-tight mt-0.5 whitespace-nowrap">Operator</span>
            </a>
        </nav>
        @endif
    @else
    <!-- MODE GUEST: 60% WHITE · DEEP NAVY · WARM ORANGE (PETA, POSKO, PANDUAN, LAPOR) -->
    <nav class="native-bottom-nav lg:hidden fixed bottom-0 inset-x-0 h-16 bg-white/95 backdrop-blur-md border-t border-[#E5E9F0] shadow-[0_-4px_20px_-6px_rgba(22,42,69,0.12)] z-50 flex items-center justify-around px-2 select-none no-print">
        <!-- 1. Peta -->
        <a href="{{ route('public.map') }}" 
           class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ request()->routeIs('public.map') ? 'text-[#EA580C] font-extrabold' : 'text-[#5A6B82] hover:text-[#162A45]' }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
            </svg>
            <span class="text-[11px] leading-tight mt-0.5 whitespace-nowrap">Peta</span>
        </a>

        <!-- 2. Posko -->
        <a href="{{ route('posko.index') }}" 
           class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ request()->routeIs('posko.index') ? 'text-[#EA580C] font-extrabold' : 'text-[#5A6B82] hover:text-[#162A45]' }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
            </svg>
            <span class="text-[11px] leading-tight mt-0.5 whitespace-nowrap">Posko</span>
        </a>

        <!-- 3. Panduan -->
        <a href="{{ route('panduan.index') }}" 
           class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ request()->routeIs('panduan.index') ? 'text-[#EA580C] font-extrabold' : 'text-[#5A6B82] hover:text-[#162A45]' }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
            </svg>
            <span class="text-[11px] leading-tight mt-0.5 whitespace-nowrap">Panduan</span>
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
            <span class="text-[11px] leading-tight font-extrabold text-[#EA580C] mt-0.5 whitespace-nowrap">+ Lapor</span>
        </button>
    </nav>
    @endauth

    <!-- MODAL PERINGATAN FITUR TAMU (60% WHITE · NAVY · ORANGE) -->
    <div id="modal-guest-warning" style="display: none;" role="dialog" aria-modal="true" aria-labelledby="modal-guest-warning-title" class="native-sheet-backdrop fixed inset-0 z-[75] flex items-center justify-center p-4 bg-[#162A45]/55 backdrop-blur-xs transition-opacity duration-300" onclick="if (event.target === this) tutupModalGuest()">
        <div class="native-sheet-card bg-white border border-[#E5E9F0] rounded-3xl p-6 shadow-2xl max-w-md w-full space-y-4 animate-in fade-in zoom-in-95">
            <div class="sm:hidden w-10 h-1 rounded-full bg-slate-300 mx-auto -mt-2 mb-1"></div>
            <!-- Header Modal -->
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-2xl bg-[#FFF3E8] text-[#EA580C] flex items-center justify-center shadow-2xs shrink-0 border border-[#FDBA74]/60">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z"/>
                        </svg>
                    </div>
                    <div>
                        <h3 id="modal-guest-warning-title" class="text-base font-extrabold text-[#162A45] leading-tight">Fitur Khusus Warga</h3>
                        <p class="text-[11px] text-[#5A6B82] font-semibold">Verifikasi Pelaporan Banjir</p>
                    </div>
                </div>
                <button type="button" onclick="tutupModalGuest()" aria-label="Tutup peringatan fitur warga" class="w-8 h-8 rounded-xl bg-[#F5F7FA] hover:bg-[#E5E9F0] text-[#162A45] flex items-center justify-center text-lg font-bold transition-colors cursor-pointer">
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
    <div id="modal-panduan-banjir" style="display: none;" role="dialog" aria-modal="true" aria-labelledby="modal-panduan-title" class="native-sheet-backdrop fixed inset-0 z-[75] flex items-center justify-center p-4 bg-[#162A45]/55 backdrop-blur-xs transition-opacity duration-300" onclick="if (event.target === this) tutupPanduanBanjir()">
        <div class="native-sheet-card bg-white border border-[#E5E9F0] rounded-3xl p-6 shadow-2xl max-w-lg w-full space-y-4 max-h-[90vh] overflow-y-auto">
            <div class="sm:hidden w-10 h-1 rounded-full bg-slate-300 mx-auto -mt-2 mb-1"></div>
            <div class="flex items-center justify-between pb-3 border-b border-[#E5E9F0]">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-[#FFF3E8] text-[#EA580C] border border-[#FDBA74]/60 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                        </svg>
                    </div>
                    <div>
                        <h3 id="modal-panduan-title" class="text-base font-extrabold text-[#162A45]">Panduan Siaga Banjir Sambas</h3>
                        <p class="text-[11px] text-[#5A6B82]">Pedoman Kesiapsiagaan & Evakuasi Warga</p>
                    </div>
                </div>
                <button type="button" onclick="tutupPanduanBanjir()" aria-label="Tutup panduan banjir" class="w-8 h-8 rounded-xl bg-[#F5F7FA] hover:bg-[#E5E9F0] text-[#162A45] flex items-center justify-center text-lg font-bold transition-colors cursor-pointer">
                    &times;
                </button>
            </div>
            
            <div class="space-y-3 text-xs text-[#162A45]">
                <div class="p-3 rounded-2xl bg-[#F8F9FB] border border-[#E5E9F0] space-y-1">
                    <h4 class="font-extrabold text-[#1D3557] flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-amber-500 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z"/>
                        </svg>
                        <span>1. Kesiapsiagaan (Sebelum Banjir)</span>
                    </h4>
                    <p class="text-slate-600">Simpan dokumen penting dalam kantong kedap air, siapkan Tas Siaga Bencana (obat-obatan, senter, makanan instan, air minum), dan pantau peringatan cuaca BMKG di web JageSambas.</p>
                </div>
                <div class="p-3 rounded-2xl bg-amber-50/70 border border-amber-200/70 space-y-1">
                    <h4 class="font-extrabold text-amber-800 flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-[#F26513] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/>
                        </svg>
                        <span>2. Tanggap Darurat (Saat Banjir Terjadi)</span>
                    </h4>
                    <p class="text-slate-700">Matikan meteran listrik dan gas utama rumah. Jangan berjalan atau berkendara menembus arus air deras. Segera lapor banjir via tombol <strong>+ Lapor Banjir</strong> dan evakuasi ke Posko Terdekat.</p>
                </div>
                <div class="p-3 rounded-2xl bg-emerald-50/70 border border-emerald-200/70 space-y-1">
                    <h4 class="font-extrabold text-emerald-800 flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>3. Pasca Banjir (Pemulihan)</span>
                    </h4>
                    <p class="text-slate-700">Pastikan instalasi listrik sudah kering sebelum dinyalakan kembali. Bersihkan lumpur dengan desinfektan dan waspadai hewan berbahaya seperti ular atau kalajengking.</p>
                </div>
                <div class="p-3 rounded-2xl bg-[#FFF3E8] border border-[#FDBA74]/60 flex items-center justify-between gap-3">
                    <div>
                        <p class="font-extrabold text-[#162A45]">Call Center Darurat BPBD Sambas</p>
                        <p class="text-[11px] text-[#5A6B82]">Siaga 24 Jam Bebas Pulsa</p>
                    </div>
                    <a href="tel:112" class="px-4 py-2 rounded-xl bg-[#F26513] hover:bg-[#D9530A] text-white font-extrabold text-xs shadow-xs transition-colors shrink-0">
                        Hubungi 112
                    </a>
                </div>
            </div>

            <div class="pt-2 border-t border-[#E5E9F0] flex justify-end">
                <button type="button" onclick="tutupPanduanBanjir()" class="w-full sm:w-auto px-4 py-2 rounded-xl bg-[#162A45] hover:bg-[#1E3A5F] text-white text-xs font-bold transition-colors cursor-pointer">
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
                             alt="Pratinjau foto profil"
                             onerror="if(this.getAttribute('src')){this.classList.add('hidden'); document.getElementById('modal-preview-initial')?.classList.remove('hidden');}">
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
         style="display: none; z-index: 95;"
         onclick="if (event.target === this) closePhotoLightbox()"
         class="fixed inset-0 flex items-center justify-center p-4 bg-slate-950/85 backdrop-blur-xs">
        <div class="relative w-full max-w-3xl flex flex-col items-center gap-3">
            <div class="w-full flex items-center justify-between gap-3 text-white px-1">
                <div class="min-w-0 flex items-center gap-2">
                    <span id="jage-lightbox-counter" class="hidden px-2 py-0.5 rounded-md bg-white/15 border border-white/20 text-[11px] font-mono font-bold shrink-0">1 / 1</span>
                    <p id="jage-lightbox-caption" class="text-xs sm:text-sm font-extrabold truncate">Foto Bukti Lapangan</p>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <a id="jage-lightbox-download"
                       href="#"
                       download
                       class="h-9 inline-flex items-center gap-1.5 px-3.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold shadow-sm transition">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5m0 0l5-5m-5 5V4"/>
                        </svg>
                        <span>Unduh Foto</span>
                    </a>
                    <a id="jage-lightbox-open"
                       href="#"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="hidden sm:inline-flex h-9 items-center gap-1.5 px-3.5 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold border border-white/20 transition">
                        <span>Tab Baru</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25"/>
                        </svg>
                    </a>
                    <button type="button"
                            onclick="closePhotoLightbox()"
                            aria-label="Tutup pratinjau foto"
                            class="w-9 h-9 rounded-xl bg-white/15 hover:bg-red-500/90 text-white border border-white/20 hover:border-red-400 flex items-center justify-center transition cursor-pointer shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
            </div>
            <div class="relative w-full flex items-center justify-center">
                <button type="button"
                        id="jage-lightbox-prev"
                        onclick="stepPhotoLightbox(-1)"
                        aria-label="Foto sebelumnya"
                        class="hidden absolute left-2 top-1/2 -translate-y-1/2 z-10 w-10 h-10 rounded-full bg-slate-950/75 hover:bg-[#F26513] text-white border border-white/20 items-center justify-center shadow-lg transition cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
                    </svg>
                </button>
                <div class="inline-flex items-center justify-center max-w-full rounded-2xl overflow-hidden border border-white/20 shadow-2xl bg-slate-950/40">
                    <img id="jage-lightbox-img" src="" alt="Pratinjau Foto Laporan" class="block max-h-[74vh] max-w-full w-auto h-auto object-contain">
                </div>
                <button type="button"
                        id="jage-lightbox-next"
                        onclick="stepPhotoLightbox(1)"
                        aria-label="Foto berikutnya"
                        class="hidden absolute right-2 top-1/2 -translate-y-1/2 z-10 w-10 h-10 rounded-full bg-slate-950/75 hover:bg-[#F26513] text-white border border-white/20 items-center justify-center shadow-lg transition cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                    </svg>
                </button>
            </div>
            <div id="jage-lightbox-thumbs" class="hidden flex items-center justify-center gap-2"></div>
        </div>
    </div>

    <!-- MODAL KONFIRMASI NATIVE REUSABLE (GUEST & AUTH, TANPA BODY SCROLL LOCK) -->
    <div id="jage-confirm-modal"
         style="display: none;"
         role="dialog"
         aria-modal="true"
         aria-labelledby="jage-confirm-title"
         aria-describedby="jage-confirm-message"
         class="native-sheet-backdrop no-print fixed inset-0 z-[96] flex items-center justify-center p-4 bg-[#162A45]/55 backdrop-blur-xs">
        <div class="native-sheet-card bg-white border border-[#E5E9F0] rounded-3xl p-5 sm:p-6 shadow-2xl max-w-md w-full space-y-4">
            <div class="sm:hidden w-10 h-1 rounded-full bg-slate-300 mx-auto -mt-1 mb-1"></div>
            <div class="flex items-start gap-3">
                <div id="jage-confirm-icon-wrap" class="w-10 h-10 rounded-2xl bg-[#FFF3E8] text-[#EA580C] border border-[#FDBA74]/60 flex items-center justify-center shrink-0">
                    <svg id="jage-confirm-icon-danger" class="hidden w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/>
                    </svg>
                    <svg id="jage-confirm-icon-info" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9 5.25h.008v.008H12v-.008z"/>
                    </svg>
                </div>
                <div class="min-w-0 flex-1">
                    <h3 id="jage-confirm-title" class="text-base font-extrabold text-[#162A45] leading-snug">Konfirmasi Tindakan</h3>
                    <p id="jage-confirm-message" class="text-xs text-[#475569] font-medium leading-relaxed mt-1"></p>
                </div>
                <button type="button"
                        id="jage-confirm-close-btn"
                        aria-label="Tutup dialog konfirmasi"
                        class="w-8 h-8 rounded-xl bg-[#F5F7FA] hover:bg-[#E5E9F0] text-[#162A45] flex items-center justify-center transition-colors cursor-pointer shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
            <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2 pt-2 border-t border-[#E5E9F0]">
                <button type="button"
                        id="jage-confirm-cancel-btn"
                        class="w-full sm:w-auto px-4 py-2.5 rounded-xl border border-[#DCE3EC] bg-white hover:bg-[#F5F7FA] text-[#162A45] text-xs font-bold transition-colors cursor-pointer">
                    Batal
                </button>
                <button type="button"
                        id="jage-confirm-ok-btn"
                        class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-[#162A45] hover:bg-[#1E3A5F] text-white text-xs font-extrabold shadow-xs transition-colors cursor-pointer">
                    Ya, Lanjutkan
                </button>
            </div>
        </div>
    </div>

    <!-- TOAST STACK REUSABLE GLOBAL (GUEST & AUTH) -->
    <div id="jage-toast-container"
         class="no-print fixed {{ auth()->check() ? 'top-[4.25rem] md:top-4' : 'top-[4.5rem]' }} right-3 md:right-4 z-[98] w-[calc(100vw-1.5rem)] max-w-md space-y-2.5 pointer-events-none"
         role="status"
         aria-live="polite"></div>

    @unless(request()->routeIs('login', 'register', 'otp.show', 'password.request', 'password.reset'))
        @include('components.bpbd-assistant-widget')
    @endunless

    <!-- SCRIPT EXPANDABLE SIDEBAR, PROFIL & GUEST MODAL -->
    <script>
        // State Avatar Foto Profil (PP) Berdasarkan Akun User (tersimpan permanen di server + sinkron cache browser)
        @auth
        const currentUserId = '{{ auth()->id() }}';
        const userPpKey = 'jagesambas_pp_' + currentUserId;
        const avatarUpdateUrl = @json(route('profile.avatar.update', [], false));
        const avatarDestroyUrl = @json(route('profile.avatar.destroy', [], false));
        const serverAvatarUrlInitial = @json(\App\Http\Controllers\ProfileController::avatarUrlFor((int) auth()->id()));
        let localStoredPp = '';
        try { localStoredPp = localStorage.getItem(userPpKey) || ''; } catch (_) { localStoredPp = ''; }

        let currentAvatarPhoto = serverAvatarUrlInitial || localStoredPp || '';
        let tempAvatarPhoto = currentAvatarPhoto;

        // Jika PP sudah ada di browser (localStorage) tapi belum ada salinan di server, backup otomatis sekali agar permanen lintas browser
        if (!serverAvatarUrlInitial && localStoredPp && localStoredPp.startsWith('data:image/')) {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || @json(csrf_token());
            fetch(avatarUpdateUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                credentials: 'same-origin',
                body: JSON.stringify({ avatar_data: localStoredPp }),
            }).then(r => r.ok ? r.json() : null).then(d => {
                if (d?.ok && d.avatar_url) {
                    currentAvatarPhoto = d.avatar_url;
                    tempAvatarPhoto = d.avatar_url;
                    try { localStorage.setItem(userPpKey, d.avatar_url); } catch (_) {}
                    refreshAllAvatars();
                }
            }).catch(() => {});
        }
        @else
        const currentUserId = null;
        const userPpKey = null;
        const avatarUpdateUrl = null;
        const avatarDestroyUrl = null;
        const serverAvatarUrlInitial = '';
        let currentAvatarPhoto = '';
        let tempAvatarPhoto = '';
        @endauth

        function refreshAllAvatars() {
            @auth
            document.querySelectorAll('.header-avatar-badge').forEach(badgeEl => {
                const imgEl = badgeEl.querySelector('.header-avatar-img');
                const initialEl = badgeEl.querySelector('.header-avatar-initial');
                if (currentAvatarPhoto && currentAvatarPhoto.trim() !== '') {
                    if (imgEl) { imgEl.setAttribute('src', currentAvatarPhoto); imgEl.classList.remove('hidden'); }
                    if (initialEl) initialEl.classList.add('hidden');
                } else {
                    if (imgEl) { imgEl.removeAttribute('src'); imgEl.classList.add('hidden'); }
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
                    if (modalImg) { modalImg.setAttribute('src', tempAvatarPhoto); modalImg.classList.remove('hidden'); }
                    if (modalInitial) modalInitial.classList.add('hidden');
                } else {
                    if (modalImg) { modalImg.removeAttribute('src'); modalImg.classList.add('hidden'); }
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
                let photo = avatarEl.dataset.avatarServerUrl || '';
                if (!photo) {
                    try {
                        photo = uid ? (localStorage.getItem('jagesambas_pp_' + uid) || '') : '';
                    } catch (_) {
                        photo = '';
                    }
                }
                if (photo && photo.trim() !== '') {
                    if (imgEl) { imgEl.setAttribute('src', photo); imgEl.classList.remove('hidden'); }
                    if (initialEl) initialEl.classList.add('hidden');
                } else {
                    if (imgEl) { imgEl.removeAttribute('src'); imgEl.classList.add('hidden'); }
                    if (initialEl) initialEl.classList.remove('hidden');
                }
            });
        }
        // Sinkronisasi langsung tanpa menunggu DOMContentLoaded agar tidak sempat flash inisial
        refreshAllAvatars();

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

        async function saveProfileSettings() {
            @auth
            if (ppModalBusy) return;
            const willRemove = !(tempAvatarPhoto && tempAvatarPhoto.trim() !== '');
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || @json(csrf_token());

            ppModalBusy = true;
            setPpModalFeedback('info', willRemove ? 'Menghapus foto profil...' : 'Menyimpan foto profil...');
            syncPpModalButtons();

            let finalAvatarValue = tempAvatarPhoto;
            try {
                if (!willRemove) {
                    if (tempAvatarPhoto.startsWith('data:image/')) {
                        const res = await fetch(avatarUpdateUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                            },
                            credentials: 'same-origin',
                            body: JSON.stringify({ avatar_data: tempAvatarPhoto }),
                        });
                        const data = await res.json().catch(() => ({}));
                        if (!res.ok || !data?.ok) {
                            throw new Error(data?.message || 'Gagal menyimpan foto profil ke server.');
                        }
                        finalAvatarValue = data.avatar_url || tempAvatarPhoto;
                    }
                    try { localStorage.setItem(userPpKey, finalAvatarValue); } catch (_) {}
                } else {
                    const res = await fetch(avatarDestroyUrl, {
                        method: 'DELETE',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        credentials: 'same-origin',
                    });
                    if (!res.ok) {
                        throw new Error('Gagal menghapus foto profil di server.');
                    }
                    finalAvatarValue = '';
                    try { localStorage.removeItem(userPpKey); } catch (_) {}
                }
            } catch (err) {
                ppModalBusy = false;
                setPpModalFeedback('error', err?.message || 'Gagal menyimpan foto profil. Silakan coba lagi.');
                syncPpModalButtons();
                return;
            }

            ppModalBusy = false;
            currentAvatarPhoto = finalAvatarValue;
            tempAvatarPhoto = finalAvatarValue;
            document.querySelectorAll(`[data-avatar-user-id="${currentUserId}"]`).forEach(el => {
                if (finalAvatarValue) {
                    el.dataset.avatarServerUrl = finalAvatarValue;
                } else {
                    delete el.dataset.avatarServerUrl;
                }
            });
            refreshAllAvatars();
            closeProfileModal();
            showPpSavedFeedback(willRemove ? 'Foto profil berhasil dihapus. Avatar inisial aktif kembali.' : 'Foto profil berhasil diperbarui & tersimpan permanen.');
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

        function closeVillageAlertPopovers() {
            document.querySelectorAll('.village-alert-popover').forEach(p => p.classList.add('hidden'));
            document.querySelectorAll('.village-alert-dropdown-container > button').forEach(b => b.setAttribute('aria-expanded', 'false'));
        }

        function toggleVillageAlertPopover(e, btn) {
            if (e) e.stopPropagation();
            const container = btn ? btn.closest('.village-alert-dropdown-container') : null;
            const popover = container ? container.querySelector('.village-alert-popover') : null;
            const isCurrentlyHidden = popover ? popover.classList.contains('hidden') : true;

            closeVillageAlertPopovers();
            document.querySelectorAll('.profile-menu-dropdown').forEach(m => m.classList.add('hidden'));
            document.querySelectorAll('.profile-chevron-icon').forEach(c => c.style.transform = 'rotate(0deg)');
            if (typeof window.closeNotifPopover === 'function') window.closeNotifPopover();

            if (isCurrentlyHidden && popover) {
                popover.classList.remove('hidden');
                if (btn) btn.setAttribute('aria-expanded', 'true');
            }
        }

        function toggleProfileDropdown(e, btn) {
            if (e) e.stopPropagation();
            const container = btn ? btn.closest('.profile-dropdown-container') : document.getElementById('profile-container');
            const menu = container ? container.querySelector('.profile-menu-dropdown') : document.getElementById('profile-menu');
            const chevron = container ? container.querySelector('.profile-chevron-icon') : document.getElementById('profile-chevron');
            
            const isCurrentlyHidden = menu ? menu.classList.contains('hidden') : true;

            closeVillageAlertPopovers();
            if (typeof window.closeNotifPopover === 'function') window.closeNotifPopover();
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
            if (!e.target.closest('.village-alert-dropdown-container')) {
                closeVillageAlertPopovers();
            }
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                closeVillageAlertPopovers();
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
            if (typeof window.repositionBpbdAssistantPanel === 'function') setTimeout(window.repositionBpbdAssistantPanel, 310);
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

        function renderJageToastCard(stack, type, title, message, durationMs) {
            const styles = {
                success: { border: 'border-emerald-200/90', iconBox: 'bg-emerald-50 border-emerald-200 text-emerald-600', titleCls: 'text-[#162A45]', bar: 'bg-emerald-500', svg: '<path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>' },
                info: { border: 'border-sky-200/90', iconBox: 'bg-sky-50 border-sky-200 text-sky-600', titleCls: 'text-[#162A45]', bar: 'bg-sky-500', svg: '<path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>' },
                warning: { border: 'border-amber-200/90', iconBox: 'bg-amber-50 border-amber-200 text-amber-600', titleCls: 'text-[#162A45]', bar: 'bg-amber-500', svg: '<path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M5.07 19h13.86c1.54 0 2.5-1.67 1.73-3L13.73 4c-.77-1.33-2.69-1.33-3.46 0L3.34 16c-.77 1.33.19 3 1.73 3z"/>' },
                error: { border: 'border-red-200/90', iconBox: 'bg-red-50 border-red-200 text-red-600', titleCls: 'text-red-700', bar: 'bg-red-500', svg: '<path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M5.07 19h13.86c1.54 0 2.5-1.67 1.73-3L13.73 4c-.77-1.33-2.69-1.33-3.46 0L3.34 16c-.77 1.33.19 3 1.73 3z"/>' },
            };
            const st = styles[type] || styles.info;
            const ms = Number(durationMs || 4000);
            const toast = document.createElement('div');
            toast.setAttribute('data-jage-toast', '');
            toast.dataset.toastMs = String(ms);
            toast.className = `pointer-events-auto relative overflow-hidden rounded-2xl bg-white border ${st.border} shadow-xl shadow-slate-900/10 px-4 py-3.5 flex items-start gap-3 transition-all duration-300 opacity-0 -translate-y-2`;
            toast.innerHTML = `
                <div class="w-8 h-8 rounded-xl border ${st.iconBox} flex items-center justify-center shrink-0 mt-0.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24" aria-hidden="true">${st.svg}</svg>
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
            return toast;
        }

        window.showJageToast = function(type, title, message, durationMs) {
            let stack = document.getElementById('jage-flash-toast-stack');
            if (!stack) {
                const topPos = document.body.classList.contains('guest-mode') ? 'top-[4.5rem]' : 'top-[4.25rem] md:top-4';
                stack = document.createElement('div');
                stack.id = 'jage-flash-toast-stack';
                stack.className = `no-print fixed ${topPos} right-3 md:right-4 z-[92] w-[calc(100vw-1.5rem)] max-w-md space-y-2.5 pointer-events-none`;
                stack.setAttribute('role', 'status');
                stack.setAttribute('aria-live', 'polite');
                document.body.appendChild(stack);
            }
            const defaultMs = Number(durationMs || (type === 'error' ? 6000 : 4000));
            return renderJageToastCard(stack, type, title || 'Informasi', message, defaultMs);
        };

        window.jageToast = function(message, type) {
            const normalizedType = ['info', 'success', 'warning', 'error'].includes(type) ? type : 'info';
            const titles = {
                info: 'Informasi',
                success: 'Berhasil',
                warning: 'Peringatan',
                error: 'Perhatian',
            };
            let container = document.getElementById('jage-toast-container');
            if (!container) {
                const topPos = document.body.classList.contains('guest-mode') ? 'top-[4.5rem]' : 'top-[4.25rem] md:top-4';
                container = document.createElement('div');
                container.id = 'jage-toast-container';
                container.className = `no-print fixed ${topPos} right-3 md:right-4 z-[98] w-[calc(100vw-1.5rem)] max-w-md space-y-2.5 pointer-events-none`;
                container.setAttribute('role', 'status');
                container.setAttribute('aria-live', 'polite');
                document.body.appendChild(container);
            }
            return renderJageToastCard(container, normalizedType, titles[normalizedType], message, 4000);
        };

        (function initJageConfirmAndOffline() {
            let activeConfirmState = null;

            const syncOfflineBanner = () => {
                const banner = document.getElementById('jage-offline-banner');
                if (!banner) return;
                const isOffline = typeof navigator !== 'undefined' && !navigator.onLine;
                banner.classList.toggle('hidden', !isOffline);
            };
            window.addEventListener('offline', syncOfflineBanner);
            window.addEventListener('online', syncOfflineBanner);
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', syncOfflineBanner);
            } else {
                syncOfflineBanner();
            }

            window.closeJageConfirm = function(accepted) {
                const modal = document.getElementById('jage-confirm-modal');
                if (!modal || modal.style.display === 'none') return;
                modal.style.display = 'none';

                const state = activeConfirmState;
                activeConfirmState = null;
                if (state) {
                    if (state.lastFocus && typeof state.lastFocus.focus === 'function') {
                        state.lastFocus.focus();
                    }
                    if (accepted) {
                        if (typeof state.onConfirm === 'function') state.onConfirm();
                        state.resolve(true);
                    } else {
                        if (typeof state.onCancel === 'function') state.onCancel();
                        state.resolve(false);
                    }
                }
            };

            window.jageConfirm = function(message, onConfirm, options) {
                let cb = onConfirm;
                let opts = options;
                if (typeof cb === 'object' && cb !== null && opts === undefined) {
                    opts = cb;
                    cb = null;
                }
                opts = opts || {};

                const modal = document.getElementById('jage-confirm-modal');
                if (!modal) {
                    const fallbackOk = window.confirm(String(message || 'Apakah Anda yakin?'));
                    if (fallbackOk && typeof cb === 'function') cb();
                    return Promise.resolve(fallbackOk);
                }

                if (activeConfirmState) {
                    window.closeJageConfirm(false);
                }

                const titleEl = document.getElementById('jage-confirm-title');
                const msgEl = document.getElementById('jage-confirm-message');
                const iconWrap = document.getElementById('jage-confirm-icon-wrap');
                const dangerIcon = document.getElementById('jage-confirm-icon-danger');
                const infoIcon = document.getElementById('jage-confirm-icon-info');
                const cancelBtn = document.getElementById('jage-confirm-cancel-btn');
                const okBtn = document.getElementById('jage-confirm-ok-btn');
                const closeBtn = document.getElementById('jage-confirm-close-btn');

                const isDanger = Boolean(opts.danger);
                if (titleEl) titleEl.textContent = opts.title || 'Konfirmasi Tindakan';
                if (msgEl) msgEl.textContent = message || 'Apakah Anda yakin ingin melanjutkan tindakan ini?';
                if (cancelBtn) cancelBtn.textContent = opts.cancelText || 'Batal';
                if (okBtn) okBtn.textContent = opts.confirmText || 'Ya, Lanjutkan';

                if (iconWrap) {
                    iconWrap.className = isDanger
                        ? 'w-10 h-10 rounded-2xl bg-red-50 text-red-600 border border-red-200 flex items-center justify-center shrink-0'
                        : 'w-10 h-10 rounded-2xl bg-[#FFF3E8] text-[#EA580C] border border-[#FDBA74]/60 flex items-center justify-center shrink-0';
                }
                if (dangerIcon) dangerIcon.classList.toggle('hidden', !isDanger);
                if (infoIcon) infoIcon.classList.toggle('hidden', isDanger);
                if (okBtn) {
                    okBtn.className = isDanger
                        ? 'w-full sm:w-auto px-4 py-2.5 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-extrabold shadow-xs transition-colors cursor-pointer'
                        : 'w-full sm:w-auto px-4 py-2.5 rounded-xl bg-[#162A45] hover:bg-[#1E3A5F] text-white text-xs font-extrabold shadow-xs transition-colors cursor-pointer';
                }

                modal.onclick = (e) => {
                    if (e.target === modal) window.closeJageConfirm(false);
                };
                if (cancelBtn) cancelBtn.onclick = () => window.closeJageConfirm(false);
                if (closeBtn) closeBtn.onclick = () => window.closeJageConfirm(false);
                if (okBtn) okBtn.onclick = () => window.closeJageConfirm(true);

                return new Promise((resolve) => {
                    activeConfirmState = {
                        onConfirm: cb,
                        onCancel: typeof opts.onCancel === 'function' ? opts.onCancel : null,
                        lastFocus: document.activeElement,
                        resolve,
                    };
                    modal.style.display = 'flex';
                    (isDanger ? cancelBtn : okBtn)?.focus();
                });
            };
        })();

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
            if (typeof closeJageConfirm === 'function') closeJageConfirm(false);
            tutupModalGuest();
            tutupPanduanBanjir();
            if (typeof closeProfileModal === 'function') closeProfileModal();
            if (typeof closeBpbdAlertConfirmModal === 'function') closeBpbdAlertConfirmModal();
            if (typeof closeBpbdImpactModal === 'function') closeBpbdImpactModal();
            if (typeof closeBpbdPoskoModal === 'function') closeBpbdPoskoModal();
            if (typeof closePoskoModal === 'function') closePoskoModal();
            if (typeof closeReportDrawer === 'function') closeReportDrawer();
            if (typeof closeWargaReportModal === 'function') closeWargaReportModal();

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
        @include('layouts.partials.operator-incoming-alert')

        @include('layouts.partials.notif-popover')
    @endauth

    @include('layouts.partials.csrf-sync-script')
    @stack('scripts')
</body>
</html>
