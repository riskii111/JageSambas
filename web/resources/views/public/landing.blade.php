<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#FFFFFF">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="JageSambas">
    <meta name="description" content="Portal informasi kerawanan banjir, pelaporan genangan warga, direktori posko evakuasi, dan panduan siaga Kabupaten Sambas.">
    <title>JageSambas | Portal Siaga Banjir Kabupaten Sambas</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/logo.png') }}">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="stylesheet" href="{{ asset('css/native-polish.css') }}?v={{ @filemtime(public_path('css/native-polish.css')) ?: 1 }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
    <style>
        body {
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: #FFFFFF;
            color: #162A45;
            overflow-x: hidden;
        }
        body #konten-utama {
            padding-bottom: 0 !important;
        }
        a[href],
        button:not(:disabled) {
            cursor: pointer;
        }
        @media (prefers-reduced-motion: reduce) {
            html {
                scroll-behavior: auto !important;
            }
            *,
            *::before,
            *::after {
                transition-duration: 0.01ms !important;
                animation-duration: 0.01ms !important;
            }
            .landing-live-dot::after {
                animation: none !important;
                opacity: 0 !important;
            }
        }
        .landing-dot-grid {
            background-image: radial-gradient(rgba(22, 42, 69, 0.065) 1px, transparent 1px);
            background-size: 24px 24px;
        }
        .landing-live-dot {
            position: relative;
        }
        .landing-live-dot::after {
            content: '';
            position: absolute;
            inset: -3px;
            border-radius: 9999px;
            border: 2px solid currentColor;
            opacity: 0;
            animation: landingPulseRing 2.4s cubic-bezier(0.24, 0, 0.38, 1) infinite;
        }
        @keyframes landingPulseRing {
            0% {
                transform: scale(0.75);
                opacity: 0.6;
            }
            75%, 100% {
                transform: scale(1.75);
                opacity: 0;
            }
        }
        @media (hover: hover) {
            .landing-card {
                transition: transform 180ms ease, box-shadow 180ms ease, border-color 180ms ease;
            }
            .landing-card:hover {
                transform: translateY(-2px);
                box-shadow: 0 10px 24px -12px rgba(22, 42, 69, 0.16);
            }
        }
    </style>
</head>
<body class="antialiased text-[#162A45] bg-white selection:bg-[#FFF3E8] selection:text-[#9A3412]">
    <a href="#konten-utama" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[60] focus:px-4 focus:py-2.5 focus:rounded-xl focus:bg-[#162A45] focus:text-white focus:text-sm focus:font-bold">
        Langsung ke konten utama
    </a>

    <!-- HEADER PUBLIK MANDIRI (60% Putih, 30% Deep Navy #162A45, 10% Warm Orange #C2410C) -->
    <header class="native-safe-top sticky top-0 z-50 bg-white/95 backdrop-blur-md border-b border-[#E5E9F0]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-3">
            <!-- Identitas Resmi JageSambas -->
            <a href="{{ route('public.landing') }}" class="flex items-center gap-3 shrink-0 min-w-0 group">
                <div class="w-10 h-10 rounded-xl bg-[#FFF3E8] p-1.5 flex items-center justify-center border border-[#FDBA74]/70 shrink-0 transition-transform duration-150 group-hover:scale-105">
                    <img src="{{ asset('images/logo.png') }}" alt="Logo JageSambas" width="40" height="40" class="w-full h-full object-contain">
                </div>
                <div class="min-w-0">
                    <span class="block text-sm sm:text-base font-extrabold text-[#162A45] leading-tight tracking-tight truncate">JageSambas</span>
                    <span class="block text-[11px] font-semibold text-[#475569] leading-tight truncate">Portal Siaga Banjir Sambas</span>
                </div>
            </a>

            <!-- Navigasi Desktop -->
            <nav aria-label="Navigasi utama" class="hidden lg:flex items-center gap-1 text-xs font-bold whitespace-nowrap">
                <a href="{{ route('public.map') }}" class="px-3.5 py-2.5 rounded-xl text-[#334155] hover:bg-[#F5F7FA] hover:text-[#162A45] transition-colors">
                    Peta Kerawanan
                </a>
                <a href="{{ route('posko.index') }}" class="px-3.5 py-2.5 rounded-xl text-[#334155] hover:bg-[#F5F7FA] hover:text-[#162A45] transition-colors">
                    Posko &amp; Evakuasi
                </a>
                <a href="{{ route('panduan.index') }}" class="px-3.5 py-2.5 rounded-xl text-[#334155] hover:bg-[#F5F7FA] hover:text-[#162A45] transition-colors">
                    Panduan Siaga
                </a>
                <a href="#kontak-darurat" class="px-3.5 py-2.5 rounded-xl text-[#334155] hover:bg-[#F5F7FA] hover:text-[#162A45] transition-colors">
                    Kontak Darurat
                </a>
            </nav>

            <!-- Aksi Akun Desktop -->
            <div class="hidden lg:flex items-center gap-2 shrink-0">
                @auth
                    <a href="{{ route('dashboard') }}" class="inline-flex items-center justify-center min-h-[44px] px-4 py-2 rounded-xl bg-[#162A45] hover:bg-[#0F1E33] text-white text-xs font-extrabold transition-colors">
                        Buka Dashboard
                    </a>
                @else
                    <a href="{{ route('login') }}" class="inline-flex items-center justify-center min-h-[44px] px-4 py-2 rounded-xl border border-[#DCE3EC] bg-white hover:bg-[#F5F7FA] text-[#162A45] text-xs font-extrabold transition-colors">
                        Masuk
                    </a>
                    <a href="{{ route('register') }}" class="inline-flex items-center justify-center min-h-[44px] px-4 py-2 rounded-xl bg-[#C2410C] hover:bg-[#9A3412] text-white text-xs font-extrabold transition-colors">
                        Daftar Warga
                    </a>
                @endauth
            </div>

            <!-- Kontrol Header Mobile -->
            <div class="flex lg:hidden items-center gap-2 shrink-0">
                @auth
                    <a href="{{ route('dashboard') }}" class="inline-flex items-center justify-center min-h-[44px] px-3.5 py-2 rounded-xl bg-[#162A45] hover:bg-[#0F1E33] text-white text-xs font-extrabold transition-colors whitespace-nowrap">
                        Dashboard
                    </a>
                @else
                    <a href="{{ route('login') }}" class="inline-flex items-center justify-center min-h-[44px] px-3.5 py-2 rounded-xl border border-[#DCE3EC] bg-white hover:bg-[#F5F7FA] text-[#162A45] text-xs font-extrabold transition-colors whitespace-nowrap">
                        Masuk
                    </a>
                @endauth

                <button type="button"
                        id="landing-menu-toggle"
                        aria-expanded="false"
                        aria-controls="landing-mobile-menu"
                        aria-label="Buka menu navigasi"
                        class="inline-flex items-center justify-center min-h-[44px] min-w-[44px] rounded-xl border border-[#DCE3EC] bg-white hover:bg-[#F5F7FA] text-[#162A45] transition-colors">
                    <svg id="landing-menu-icon-open" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                    <svg id="landing-menu-icon-close" class="w-5 h-5 hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
        </div>

        <!-- Drawer Navigasi Mobile -->
        <nav id="landing-mobile-menu"
             aria-label="Navigasi seluler"
             class="hidden lg:hidden max-h-[calc(100dvh-64px)] overflow-y-auto border-t border-[#E5E9F0] bg-white px-4 py-4 shadow-md">
            <div class="flex flex-col gap-1.5">
                <a href="{{ route('public.map') }}" class="mobile-drawer-link min-h-[44px] px-3.5 py-2.5 rounded-xl text-sm font-bold text-[#162A45] hover:bg-[#F5F7FA] flex items-center justify-between">
                    <span>Peta Kerawanan Banjir</span>
                    <span class="text-xs font-bold text-[#C2410C]">Buka</span>
                </a>
                <a href="{{ route('posko.index') }}" class="mobile-drawer-link min-h-[44px] px-3.5 py-2.5 rounded-xl text-sm font-bold text-[#162A45] hover:bg-[#F5F7FA] flex items-center">
                    Info Posko &amp; Evakuasi
                </a>
                <a href="{{ route('panduan.index') }}" class="mobile-drawer-link min-h-[44px] px-3.5 py-2.5 rounded-xl text-sm font-bold text-[#162A45] hover:bg-[#F5F7FA] flex items-center">
                    Panduan Siaga Banjir
                </a>
                <a href="#kontak-darurat" class="mobile-drawer-link min-h-[44px] px-3.5 py-2.5 rounded-xl text-sm font-bold text-[#162A45] hover:bg-[#F5F7FA] flex items-center">
                    Kontak Darurat Sambas
                </a>
            </div>

            <div class="mt-4 pt-3 border-t border-[#E5E9F0] flex flex-col gap-2">
                @auth
                    <a href="{{ route('dashboard') }}" class="mobile-drawer-link min-h-[44px] px-4 py-2.5 rounded-xl bg-[#162A45] hover:bg-[#0F1E33] text-white text-sm font-extrabold flex items-center justify-center">
                        Buka Dashboard
                    </a>
                @else
                    <a href="{{ route('register') }}" class="mobile-drawer-link min-h-[44px] px-4 py-2.5 rounded-xl bg-[#C2410C] hover:bg-[#9A3412] text-white text-sm font-extrabold flex items-center justify-center">
                        Daftar Akun Warga
                    </a>
                    <a href="{{ route('login') }}" class="mobile-drawer-link min-h-[44px] px-4 py-2.5 rounded-xl border border-[#DCE3EC] bg-white hover:bg-[#F5F7FA] text-[#162A45] text-sm font-extrabold flex items-center justify-center">
                        Masuk ke Akun
                    </a>
                @endauth
            </div>
        </nav>
    </header>

    <main id="konten-utama">
        <!-- BAGIAN 1: HERO EDITORIAL ASIMETRIS + STRIP DATA LIVE -->
        <section class="relative overflow-hidden bg-white">
            <!-- Latar Dot-Grid Peta & Kontur Topografi Halus -->
            <div aria-hidden="true" class="hidden sm:block pointer-events-none select-none absolute inset-0 landing-dot-grid opacity-80"></div>
            <svg aria-hidden="true" class="pointer-events-none select-none absolute inset-0 w-full h-full" viewBox="0 0 1440 760" fill="none" preserveAspectRatio="xMidYMid slice">
                <path d="M-120 130C180 50 370 215 670 145C970 75 1170 25 1560 125" stroke="#162A45" stroke-opacity="0.05" stroke-width="1.5"/>
                <path d="M-120 205C210 115 400 280 700 210C1000 140 1200 85 1560 190" stroke="#162A45" stroke-opacity="0.045" stroke-width="1.5"/>
                <path d="M-120 285C240 190 430 350 730 280C1030 210 1230 150 1560 260" stroke="#162A45" stroke-opacity="0.04" stroke-width="1.5"/>
                <path d="M-120 620C220 545 480 685 790 610C1100 535 1290 480 1560 575" stroke="#C2410C" stroke-opacity="0.08" stroke-width="1.5" stroke-dasharray="8 8"/>
                <circle cx="1220" cy="140" r="180" stroke="#162A45" stroke-opacity="0.04" stroke-width="1"/>
                <circle cx="1220" cy="140" r="255" stroke="#162A45" stroke-opacity="0.035" stroke-width="1" stroke-dasharray="4 6"/>
            </svg>

            <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-9 sm:pt-12 lg:pt-14 pb-8 sm:pb-10">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-center">
                    <!-- Narasi & CTA Utama -->
                    <div class="lg:col-span-6 space-y-5 sm:space-y-6">
                        <div class="flex items-center gap-3">
                            <img src="{{ asset('images/logo.png') }}" alt="Lambang Portal JageSambas" width="36" height="36" class="w-9 h-9 object-contain shrink-0">
                            <div>
                                <p class="text-xs font-extrabold text-[#9A3412] leading-tight">Kabupaten Sambas, Kalimantan Barat</p>
                                <p class="text-xs font-semibold text-[#475569] leading-tight mt-0.5">Kesiapsiagaan Wilayah &amp; Koordinasi Banjir</p>
                            </div>
                        </div>

                        <h1 class="text-3xl sm:text-4xl lg:text-[42px] font-extrabold text-[#162A45] leading-[1.16] tracking-tight">
                            Portal Kewaspadaan Banjir Terpadu untuk Masyarakat Sambas
                        </h1>

                        <p class="text-sm sm:text-base text-[#334155] leading-relaxed max-w-xl">
                            JageSambas menyatukan pemantauan kerawanan banjir tingkat desa, direktori posko evakuasi, panduan keselamatan resmi, dan pelaporan kejadian lapangan antara warga, operator desa, dan Pusdalops BPBD.
                        </p>

                        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 pt-1">
                            <a href="{{ route('public.map') }}"
                               class="inline-flex items-center justify-center min-h-[44px] px-6 py-3 rounded-xl bg-[#C2410C] hover:bg-[#9A3412] text-white text-sm font-extrabold transition-colors">
                                Buka Peta Kerawanan
                            </a>

                            @auth
                                <a href="{{ route('dashboard') }}"
                                   class="inline-flex items-center justify-center min-h-[44px] px-6 py-3 rounded-xl border border-[#162A45] bg-white hover:bg-[#F5F7FA] text-[#162A45] text-sm font-extrabold transition-colors">
                                    Buka Dashboard
                                </a>
                            @else
                                <a href="{{ route('register') }}"
                                   class="inline-flex items-center justify-center min-h-[44px] px-6 py-3 rounded-xl border border-[#162A45] bg-white hover:bg-[#F5F7FA] text-[#162A45] text-sm font-extrabold transition-colors">
                                    Daftar Akun Warga
                                </a>
                            @endauth
                        </div>

                        <div class="pt-4 border-t border-[#E5E9F0] flex flex-wrap items-center gap-x-6 gap-y-2 text-xs font-bold">
                            <a href="{{ route('posko.index') }}" class="inline-flex items-center min-h-[44px] sm:min-h-[36px] text-[#162A45] hover:text-[#9A3412] underline underline-offset-4 decoration-[#DCE3EC] hover:decoration-[#C2410C]">
                                Info Posko &amp; Evakuasi
                            </a>
                            <a href="{{ route('panduan.index') }}" class="inline-flex items-center min-h-[44px] sm:min-h-[36px] text-[#162A45] hover:text-[#9A3412] underline underline-offset-4 decoration-[#DCE3EC] hover:decoration-[#C2410C]">
                                Panduan Siaga Banjir
                            </a>
                            <a href="#kontak-darurat" class="inline-flex items-center min-h-[44px] sm:min-h-[36px] text-[#9A3412] hover:text-[#162A45] underline underline-offset-4 decoration-[#FDBA74] hover:decoration-[#162A45]">
                                Nomor Darurat Resmi
                            </a>
                        </div>
                    </div>

                    <!-- Visual Hero Berbasis Wilayah Sambas -->
                    <div class="lg:col-span-6">
                        <div class="relative">
                            <span aria-hidden="true" class="hidden sm:block pointer-events-none select-none absolute -top-1.5 -left-1.5 w-5 h-5 border-t-2 border-l-2 border-[#C2410C]/70 rounded-tl-lg"></span>
                            <span aria-hidden="true" class="hidden sm:block pointer-events-none select-none absolute -top-1.5 -right-1.5 w-5 h-5 border-t-2 border-r-2 border-[#162A45]/45 rounded-tr-lg"></span>
                            <span aria-hidden="true" class="hidden sm:block pointer-events-none select-none absolute -bottom-1.5 -left-1.5 w-5 h-5 border-b-2 border-l-2 border-[#162A45]/45 rounded-bl-lg"></span>
                            <span aria-hidden="true" class="hidden sm:block pointer-events-none select-none absolute -bottom-1.5 -right-1.5 w-5 h-5 border-b-2 border-r-2 border-[#C2410C]/70 rounded-br-lg"></span>

                            <figure class="bg-[#F5F7FA] border border-[#DCE3EC] rounded-2xl p-2.5 sm:p-3">
                                <div class="px-2 pb-2.5 flex items-center justify-between gap-2 flex-wrap">
                                    <span class="inline-flex items-center gap-2 text-xs font-bold text-[#162A45]">
                                        <span class="landing-live-dot w-2 h-2 rounded-full {{ $landingStats['elevated_villages_count'] > 0 ? 'bg-[#C2410C] text-[#C2410C]' : 'bg-[#15803D] text-[#15803D]' }} shrink-0" aria-hidden="true"></span>
                                        Data Langsung Kabupaten Sambas
                                    </span>
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold {{ $landingStats['elevated_villages_count'] > 0 ? 'bg-[#FFF3E8] border border-[#FDBA74] text-[#9A3412]' : 'bg-[#F0FDF4] border border-[#BBF7D0] text-[#166534]' }}">
                                    @if ($landingStats['elevated_villages_count'] > 0)
                                        {{ number_format($landingStats['elevated_villages_count'], 0, ',', '.') }} Desa Pantauan Meningkat
                                    @else
                                        {{ number_format($landingStats['alert_counts']['normal'], 0, ',', '.') }} Desa Status Normal
                                    @endif
                                </span>
                            </div>
                            <img src="{{ asset('images/landing-hero-sambas.jpg') }}?v=2"
                                 alt="Ilustrasi tim evakuasi BPBD menggunakan perahu karet untuk mengevakuasi warga terdampak banjir dari rumah panggung khas Kabupaten Sambas."
                                 width="1344"
                                 height="756"
                                 fetchpriority="high"
                                 decoding="sync"
                                 class="w-full h-auto aspect-[16/9] rounded-xl object-cover bg-[#E5E9F0]">
                            <figcaption class="px-2 pt-3 pb-1 flex items-center justify-between gap-3 flex-wrap text-xs text-[#475569] font-medium">
                                <span>Ilustrasi evakuasi warga terdampak banjir oleh tim siaga BPBD Kabupaten Sambas.</span>
                                <span class="font-bold text-[#162A45]">Akses Terbuka Publik</span>
                            </figcaption>
                            </figure>
                        </div>
                    </div>
                </div>

                <!-- Strip 4 Angka Live Cakupan Sistem -->
                <div class="mt-8 sm:mt-10 grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                    <div class="landing-card bg-[#F8FAFC] hover:bg-white border border-[#DCE3EC] border-t-2 border-t-[#162A45] rounded-2xl p-3.5 sm:p-5 flex flex-col sm:flex-row items-start gap-2.5 sm:gap-3.5 transition-colors">
                        <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-[#162A45] text-[#FDBA74] flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 7l6-3 6 3 6-3v13l-6 3-6-3-6 3V7z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 4v13M15 7v13"/>
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <p class="text-2xl sm:text-[26px] font-extrabold text-[#162A45] tabular-nums leading-none">{{ number_format($landingStats['districts_count'], 0, ',', '.') }}</p>
                            <p class="text-xs font-extrabold text-[#162A45] mt-1.5 leading-snug">Kecamatan Tercakup</p>
                            <p class="text-[11px] font-medium text-[#475569] mt-0.5 leading-snug">Wilayah Kab. Sambas</p>
                        </div>
                    </div>

                    <div class="landing-card bg-[#F8FAFC] hover:bg-white border border-[#DCE3EC] border-t-2 border-t-[#C2410C] rounded-2xl p-3.5 sm:p-5 flex flex-col sm:flex-row items-start gap-2.5 sm:gap-3.5 transition-colors">
                        <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-[#FFF3E8] border border-[#FDBA74] text-[#9A3412] flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a2 2 0 01-2.828 0l-4.243-4.243a8 8 0 1111.314 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <p class="text-2xl sm:text-[26px] font-extrabold text-[#162A45] tabular-nums leading-none">{{ number_format($landingStats['villages_count'], 0, ',', '.') }}</p>
                            <p class="text-xs font-extrabold text-[#162A45] mt-1.5 leading-snug">Desa Terpantau</p>
                            <p class="text-[11px] font-medium text-[#475569] mt-0.5 leading-snug">Batas desa &amp; siaga</p>
                        </div>
                    </div>

                    <div class="landing-card bg-[#F8FAFC] hover:bg-white border border-[#DCE3EC] border-t-2 border-t-[#162A45] rounded-2xl p-3.5 sm:p-5 flex flex-col sm:flex-row items-start gap-2.5 sm:gap-3.5 transition-colors">
                        <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-white border border-[#DCE3EC] text-[#162A45] flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <p class="text-2xl sm:text-[26px] font-extrabold text-[#162A45] tabular-nums leading-none">{{ number_format($landingStats['active_posts_count'], 0, ',', '.') }}</p>
                            <p class="text-xs font-extrabold text-[#162A45] mt-1.5 leading-snug">Posko Evakuasi Aktif</p>
                            <p class="text-[11px] font-medium text-[#475569] mt-0.5 leading-snug">Tampung {{ number_format($landingStats['active_posts_capacity'], 0, ',', '.') }} jiwa</p>
                        </div>
                    </div>

                    <div class="landing-card bg-[#F8FAFC] hover:bg-white border border-[#DCE3EC] border-t-2 border-t-[#C2410C] rounded-2xl p-3.5 sm:p-5 flex flex-col sm:flex-row items-start gap-2.5 sm:gap-3.5 transition-colors">
                        <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-[#FFF3E8] border border-[#FDBA74] text-[#9A3412] flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <p class="text-2xl sm:text-[26px] font-extrabold text-[#162A45] tabular-nums leading-none">{{ number_format($landingStats['verified_reports_count'], 0, ',', '.') }}</p>
                            <p class="text-xs font-extrabold text-[#162A45] mt-1.5 leading-snug">Laporan Terverifikasi</p>
                            <p class="text-[11px] font-medium text-[#475569] mt-0.5 leading-snug">Validasi operator desa</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Pembatas Gelombang Sungai Halus ke Seksi Layanan -->
            <div class="relative leading-none pointer-events-none select-none" aria-hidden="true">
                <svg class="w-full h-5 sm:h-7 block" viewBox="0 0 1440 28" preserveAspectRatio="none" fill="none">
                    <path d="M0 14C320 0 640 26 960 14C1180 6 1340 4 1440 14V28H0V14Z" fill="#F5F7FA"/>
                    <path d="M0 14C320 0 640 26 960 14C1180 6 1340 4 1440 14" stroke="#E5E9F0" stroke-width="1"/>
                </svg>
            </div>
        </section>

        <!-- BAGIAN 2: LAYANAN PUBLIK LANGSUNG (3 KARTU SEJAJAR) -->
        <section class="relative overflow-hidden bg-[#F5F7FA] border-b border-[#E5E9F0] py-12 sm:py-16">
            <div aria-hidden="true" class="hidden sm:block pointer-events-none select-none absolute inset-0 landing-dot-grid opacity-60"></div>
            <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-4">
                    <div class="max-w-2xl space-y-2">
                        <h2 class="text-2xl sm:text-3xl font-extrabold text-[#162A45] tracking-tight">
                            Layanan Informasi yang Dapat Diakses Langsung
                        </h2>
                        <p class="text-sm sm:text-base text-[#334155] leading-relaxed">
                            Pantau kerawanan wilayah, temukan lokasi posko evakuasi, dan pelajari prosedur keselamatan banjir tanpa perlu login.
                        </p>
                    </div>
                    <span class="inline-flex items-center gap-2 self-start md:self-auto px-3 py-1.5 rounded-xl bg-white border border-[#DCE3EC] text-xs font-bold text-[#162A45] shrink-0">
                        <span class="landing-live-dot w-2 h-2 rounded-full bg-[#C2410C] text-[#C2410C]" aria-hidden="true"></span>
                        Terhubung ke Data Peta &amp; Posko
                    </span>
                </div>

                <div class="mt-8 grid grid-cols-1 md:grid-cols-3 gap-5 items-stretch">
                    <!-- Kartu 1: Peta Kerawanan Banjir -->
                    <article class="landing-card bg-white border border-[#DCE3EC] border-t-2 border-t-[#162A45] rounded-2xl p-6 flex flex-col justify-between gap-5">
                        <div class="space-y-4">
                            <div class="flex items-center justify-between gap-3">
                                <div class="w-10 h-10 rounded-xl bg-[#162A45] text-[#FDBA74] flex items-center justify-center shrink-0">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                                    </svg>
                                </div>
                                <span class="px-2.5 py-1 rounded-md bg-[#FFF3E8] border border-[#FDBA74] text-[#9A3412] text-[11px] font-bold">
                                    Tanpa Perlu Login
                                </span>
                            </div>

                            <div class="space-y-2">
                                <h3 class="text-lg font-extrabold text-[#162A45]">
                                    Peta Kerawanan Banjir
                                </h3>
                                <p class="text-sm text-[#334155] leading-relaxed">
                                    Jelajahi batas desa, prakiraan cuaca, pasang surut pesisir, dan simulasi rute posko evakuasi terdekat.
                                </p>
                            </div>
                        </div>

                        <div class="pt-4 border-t border-[#E5E9F0] space-y-3">
                            <p class="text-xs font-bold text-[#475569] tabular-nums">
                                {{ number_format($landingStats['villages_count'], 0, ',', '.') }} desa &middot; {{ number_format($landingStats['districts_count'], 0, ',', '.') }} kecamatan
                            </p>
                            <a href="{{ route('public.map') }}"
                               class="inline-flex items-center justify-center min-h-[44px] w-full px-4 py-2.5 rounded-xl bg-[#162A45] hover:bg-[#0F1E33] text-white text-xs sm:text-sm font-extrabold transition-colors">
                                Buka Peta Kerawanan
                            </a>
                        </div>
                    </article>

                    <!-- Kartu 2: Info Posko & Evakuasi -->
                    <article class="landing-card bg-white border border-[#DCE3EC] border-t-2 border-t-[#C2410C] rounded-2xl p-6 flex flex-col justify-between gap-5">
                        <div class="space-y-4">
                            <div class="flex items-center justify-between gap-3">
                                <div class="w-10 h-10 rounded-xl bg-[#FFF3E8] border border-[#FDBA74] text-[#9A3412] flex items-center justify-center shrink-0">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                                    </svg>
                                </div>
                                <span class="px-2.5 py-1 rounded-md bg-[#F8FAFC] border border-[#DCE3EC] text-[#162A45] text-[11px] font-bold">
                                    Direktori Aktif
                                </span>
                            </div>

                            <div class="space-y-2">
                                <h3 class="text-lg font-extrabold text-[#162A45]">
                                    Info Posko &amp; Evakuasi
                                </h3>
                                <p class="text-sm text-[#334155] leading-relaxed">
                                    Cari lokasi posko evakuasi menurut kecamatan, periksa kapasitas tampung, fasilitas, serta koordinat titik aman.
                                </p>
                            </div>
                        </div>

                        <div class="pt-4 border-t border-[#E5E9F0] space-y-3">
                            <p class="text-xs font-bold text-[#475569] tabular-nums">
                                {{ number_format($landingStats['active_posts_count'], 0, ',', '.') }} posko aktif &middot; {{ number_format($landingStats['active_posts_capacity'], 0, ',', '.') }} jiwa
                            </p>
                            <a href="{{ route('posko.index') }}"
                               class="inline-flex items-center justify-center min-h-[44px] w-full px-4 py-2.5 rounded-xl border border-[#DCE3EC] bg-white hover:bg-[#F5F7FA] text-[#162A45] text-xs sm:text-sm font-extrabold transition-colors">
                                Lihat Direktori Posko
                            </a>
                        </div>
                    </article>

                    <!-- Kartu 3: Panduan Siaga Banjir -->
                    <article class="landing-card bg-white border border-[#DCE3EC] border-t-2 border-t-[#475569] rounded-2xl p-6 flex flex-col justify-between gap-5">
                        <div class="space-y-4">
                            <div class="flex items-center justify-between gap-3">
                                <div class="w-10 h-10 rounded-xl bg-[#F5F7FA] border border-[#DCE3EC] text-[#162A45] flex items-center justify-center shrink-0">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                                    </svg>
                                </div>
                                <span class="px-2.5 py-1 rounded-md bg-[#F8FAFC] border border-[#DCE3EC] text-[#162A45] text-[11px] font-bold">
                                    Prosedur Resmi
                                </span>
                            </div>

                            <div class="space-y-2">
                                <h3 class="text-lg font-extrabold text-[#162A45]">
                                    Panduan Siaga Banjir
                                </h3>
                                <p class="text-sm text-[#334155] leading-relaxed">
                                    Pelajari langkah penyelamatan sebelum, saat, dan sesudah banjir beserta informasi kesiapsiagaan resmi BPBD.
                                </p>
                            </div>
                        </div>

                        <div class="pt-4 border-t border-[#E5E9F0] space-y-3">
                            <p class="text-xs font-bold text-[#475569]">
                                Sebelum, saat, dan sesudah banjir
                            </p>
                            <a href="{{ route('panduan.index') }}"
                               class="inline-flex items-center justify-center min-h-[44px] w-full px-4 py-2.5 rounded-xl border border-[#DCE3EC] bg-white hover:bg-[#F5F7FA] text-[#162A45] text-xs sm:text-sm font-extrabold transition-colors">
                                Baca Panduan Siaga
                            </a>
                        </div>
                    </article>
                </div>
            </div>
        </section>

        <!-- BAGIAN 3: ALUR KOORDINASI LAPANGAN (HIGH-CONTRAST NAVY BAND) -->
        <section class="relative overflow-hidden bg-[#162A45] text-white">
            <svg aria-hidden="true" class="hidden sm:block pointer-events-none select-none w-full h-3 opacity-20" viewBox="0 0 1440 12" preserveAspectRatio="none" fill="none">
                <defs>
                    <pattern id="sambas-diamond-band" width="24" height="12" patternUnits="userSpaceOnUse">
                        <path d="M12 0 L24 6 L12 12 L0 6 Z" stroke="#FDBA74" stroke-width="1"/>
                    </pattern>
                </defs>
                <rect width="1440" height="12" fill="url(#sambas-diamond-band)"/>
            </svg>
            <svg aria-hidden="true" class="pointer-events-none select-none absolute inset-0 w-full h-full" viewBox="0 0 1440 520" fill="none" preserveAspectRatio="xMidYMid slice">
                <path d="M-80 95C240 25 490 175 810 110C1130 45 1310 20 1520 120" stroke="#FFFFFF" stroke-opacity="0.07" stroke-width="1.5"/>
                <path d="M-80 175C250 105 510 250 830 185C1150 120 1320 95 1520 195" stroke="#FDBA74" stroke-opacity="0.11" stroke-width="1.5" stroke-dasharray="6 8"/>
                <path d="M-80 410C260 350 540 475 860 405C1180 335 1340 315 1520 400" stroke="#FFFFFF" stroke-opacity="0.06" stroke-width="1.5"/>
            </svg>

            <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-12 sm:pt-14 pb-10 sm:pb-12">
                <div class="max-w-2xl space-y-2">
                    <h2 class="text-2xl sm:text-3xl font-extrabold text-white tracking-tight">
                        Alur Koordinasi Penanganan Banjir
                    </h2>
                    <p class="text-sm sm:text-base text-slate-200 leading-relaxed">
                        Informasi lapangan bergerak secara bertahap dari masyarakat menuju validasi tingkat desa hingga pengambilan keputusan di tingkat kabupaten.
                    </p>
                </div>

                <div class="mt-8 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5 lg:gap-6">
                    <article class="relative bg-white/[0.06] hover:bg-white/[0.09] border border-white/15 hover:border-[#FDBA74]/50 rounded-2xl p-5 flex flex-col gap-3 transition-colors">
                        <div class="flex items-center justify-between gap-2">
                            <div class="w-10 h-10 rounded-xl bg-[#FDBA74]/15 border border-[#FDBA74]/40 text-[#FDBA74] flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                </svg>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-md bg-white/10 text-[11px] font-extrabold text-[#FDBA74] tracking-wide">TAHAP 01</span>
                        </div>
                        <h3 class="text-base font-extrabold text-white">Pantau Kondisi Wilayah</h3>
                        <p class="text-xs sm:text-sm text-slate-200 leading-relaxed">
                            Warga memeriksa peta kerawanan desa, informasi cuaca, dan daftar posko sebelum atau saat hujan deras berlangsung.
                        </p>
                        <div class="hidden lg:flex items-center justify-center absolute top-1/2 -right-6 -translate-y-1/2 w-6 h-6 pointer-events-none z-10" aria-hidden="true">
                            <span class="w-6 h-6 rounded-full bg-[#162A45] border border-[#FDBA74]/50 text-[#FDBA74] flex items-center justify-center">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                                </svg>
                            </span>
                        </div>
                    </article>

                    <article class="relative bg-white/[0.06] hover:bg-white/[0.09] border border-white/15 hover:border-[#FDBA74]/50 rounded-2xl p-5 flex flex-col gap-3 transition-colors">
                        <div class="flex items-center justify-between gap-2">
                            <div class="w-10 h-10 rounded-xl bg-[#FDBA74]/15 border border-[#FDBA74]/40 text-[#FDBA74] flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                                </svg>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-md bg-white/10 text-[11px] font-extrabold text-[#FDBA74] tracking-wide">TAHAP 02</span>
                        </div>
                        <h3 class="text-base font-extrabold text-white">Kirim Laporan Genangan</h3>
                        <p class="text-xs sm:text-sm text-slate-200 leading-relaxed">
                            Pelapor mengisi lokasi kejadian, tinggi air, dan foto bukti lapangan melalui akun warga terverifikasi.
                        </p>
                        <div class="hidden lg:flex items-center justify-center absolute top-1/2 -right-6 -translate-y-1/2 w-6 h-6 pointer-events-none z-10" aria-hidden="true">
                            <span class="w-6 h-6 rounded-full bg-[#162A45] border border-[#FDBA74]/50 text-[#FDBA74] flex items-center justify-center">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                                </svg>
                            </span>
                        </div>
                    </article>

                    <article class="relative bg-white/[0.06] hover:bg-white/[0.09] border border-white/15 hover:border-[#FDBA74]/50 rounded-2xl p-5 flex flex-col gap-3 transition-colors">
                        <div class="flex items-center justify-between gap-2">
                            <div class="w-10 h-10 rounded-xl bg-[#FDBA74]/15 border border-[#FDBA74]/40 text-[#FDBA74] flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                                </svg>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-md bg-white/10 text-[11px] font-extrabold text-[#FDBA74] tracking-wide">TAHAP 03</span>
                        </div>
                        <h3 class="text-base font-extrabold text-white">Verifikasi Desa &amp; BPBD</h3>
                        <p class="text-xs sm:text-sm text-slate-200 leading-relaxed">
                            Operator desa memeriksa laporan masuk, lalu Pusdalops BPBD memantau kondisi lintas kecamatan di Sambas.
                        </p>
                        <div class="hidden lg:flex items-center justify-center absolute top-1/2 -right-6 -translate-y-1/2 w-6 h-6 pointer-events-none z-10" aria-hidden="true">
                            <span class="w-6 h-6 rounded-full bg-[#162A45] border border-[#FDBA74]/50 text-[#FDBA74] flex items-center justify-center">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                                </svg>
                            </span>
                        </div>
                    </article>

                    <article class="relative bg-white/[0.06] hover:bg-white/[0.09] border border-white/15 hover:border-[#FDBA74]/50 rounded-2xl p-5 flex flex-col gap-3 transition-colors">
                        <div class="flex items-center justify-between gap-2">
                            <div class="w-10 h-10 rounded-xl bg-[#FDBA74]/15 border border-[#FDBA74]/40 text-[#FDBA74] flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-md bg-white/10 text-[11px] font-extrabold text-[#FDBA74] tracking-wide">TAHAP 04</span>
                        </div>
                        <h3 class="text-base font-extrabold text-white">Evakuasi &amp; Pembaruan Posko</h3>
                        <p class="text-xs sm:text-sm text-slate-200 leading-relaxed">
                            Kapasitas posko, akses jalan, dan status siaga diperbarui agar masyarakat memperoleh arahan evakuasi yang jelas.
                        </p>
                    </article>
                </div>
            </div>

            <!-- Pembatas Gelombang ke Footer Kontak Darurat -->
            <div class="relative leading-none pointer-events-none select-none" aria-hidden="true">
                <svg class="w-full h-5 sm:h-7 block" viewBox="0 0 1440 28" preserveAspectRatio="none" fill="none">
                    <path d="M0 14C360 28 1080 0 1440 16V28H0V14Z" fill="#0F1E33"/>
                </svg>
            </div>
        </section>
    </main>

    <!-- FOOTER & KONTAK DARURAT RESMI KABUPATEN SAMBAS -->
    <footer id="kontak-darurat" class="bg-[#0F1E33] text-slate-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10">
                <!-- Identitas & Tautan Portal -->
                <div class="lg:col-span-5 space-y-5">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-white p-1.5 flex items-center justify-center shrink-0">
                            <img src="{{ asset('images/logo.png') }}" alt="Logo JageSambas" width="40" height="40" class="w-full h-full object-contain">
                        </div>
                        <div>
                            <p class="text-base font-extrabold text-white">JageSambas</p>
                            <p class="text-xs text-slate-300 font-medium">Portal Siaga Banjir Kabupaten Sambas</p>
                        </div>
                    </div>

                    <p class="text-xs sm:text-sm text-slate-300 leading-relaxed max-w-md">
                        Media informasi publik dan koordinasi pelaporan bencana banjir antara warga, operator desa, serta Pusdalops BPBD di Kabupaten Sambas, Kalimantan Barat.
                    </p>

                    <nav aria-label="Tautan portal" class="flex flex-wrap gap-x-5 gap-y-2 text-xs font-bold">
                        <a href="{{ route('public.map') }}" class="text-slate-200 hover:text-[#FDBA74] py-1">Peta Kerawanan</a>
                        <a href="{{ route('posko.index') }}" class="text-slate-200 hover:text-[#FDBA74] py-1">Posko &amp; Evakuasi</a>
                        <a href="{{ route('panduan.index') }}" class="text-slate-200 hover:text-[#FDBA74] py-1">Panduan Siaga</a>
                        @auth
                            <a href="{{ route('dashboard') }}" class="text-[#FDBA74] hover:text-white py-1">Dashboard Akun</a>
                        @else
                            <a href="{{ route('login') }}" class="text-slate-200 hover:text-[#FDBA74] py-1">Masuk</a>
                            <a href="{{ route('register') }}" class="text-[#FDBA74] hover:text-white py-1">Daftar Warga</a>
                        @endauth
                    </nav>
                </div>

                <!-- Kontak Darurat Resmi Kab. Sambas -->
                <div class="lg:col-span-7 space-y-4">
                    <div>
                        <h2 class="text-base sm:text-lg font-extrabold text-white">Kontak Darurat Resmi Kabupaten Sambas</h2>
                        <p class="text-xs text-slate-300 mt-0.5">Hubungi langsung saluran resmi berikut saat terjadi kondisi darurat banjir.</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="bg-white/5 border border-white/10 rounded-xl px-4 py-3 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-xs sm:text-sm font-extrabold text-white truncate">Panggilan Darurat Nasional</p>
                                <p class="text-xs text-[#FDBA74] font-bold">112 (Bebas Pulsa 24 Jam)</p>
                            </div>
                            <a href="tel:112" class="inline-flex items-center justify-center min-h-[44px] px-3.5 py-2 rounded-lg bg-[#C2410C] hover:bg-[#9A3412] text-white text-xs font-extrabold shrink-0 transition-colors">
                                Panggil 112
                            </a>
                        </div>

                        <div class="bg-white/5 border border-white/10 rounded-xl px-4 py-3 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-xs sm:text-sm font-extrabold text-white truncate">Pusdalops BPBD Kab. Sambas</p>
                                <p class="text-xs text-[#FDBA74] font-bold">0821-4930-0028</p>
                            </div>
                            <a href="tel:082149300028" class="inline-flex items-center justify-center min-h-[44px] px-3.5 py-2 rounded-lg bg-white/10 hover:bg-white/20 text-white text-xs font-extrabold shrink-0 transition-colors">
                                Panggil
                            </a>
                        </div>

                        <div class="bg-white/5 border border-white/10 rounded-xl px-4 py-3 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-xs sm:text-sm font-extrabold text-white truncate">IGD RSUD Sambas</p>
                                <p class="text-xs text-[#FDBA74] font-bold">(0562) 391020</p>
                            </div>
                            <a href="tel:0562391020" class="inline-flex items-center justify-center min-h-[44px] px-3.5 py-2 rounded-lg bg-white/10 hover:bg-white/20 text-white text-xs font-extrabold shrink-0 transition-colors">
                                Panggil
                            </a>
                        </div>

                        <div class="bg-white/5 border border-white/10 rounded-xl px-4 py-3 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-xs sm:text-sm font-extrabold text-white truncate">Pemadam Kebakaran (BPKS)</p>
                                <p class="text-xs text-[#FDBA74] font-bold">(0562) 391113 · 113</p>
                            </div>
                            <a href="tel:0562391113" class="inline-flex items-center justify-center min-h-[44px] px-3.5 py-2 rounded-lg bg-white/10 hover:bg-white/20 text-white text-xs font-extrabold shrink-0 transition-colors">
                                Panggil
                            </a>
                        </div>

                        <div class="sm:col-span-2 bg-white/5 border border-white/10 rounded-xl px-4 py-3 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-xs sm:text-sm font-extrabold text-white truncate">Basarnas Pos SAR Sintete</p>
                                <p class="text-xs text-[#FDBA74] font-bold">(0562) 4245906 · SAR 115</p>
                            </div>
                            <a href="tel:05624245906" class="inline-flex items-center justify-center min-h-[44px] px-4 py-2 rounded-lg bg-white/10 hover:bg-white/20 text-white text-xs font-extrabold shrink-0 transition-colors">
                                Panggil
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-10 pt-6 border-t border-white/10 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2 text-xs text-slate-300">
                <p>&copy; {{ date('Y') }} JageSambas. Kabupaten Sambas, Kalimantan Barat.</p>
                <p>Layanan Publik Informasi &amp; Kesiapsiagaan Banjir.</p>
            </div>
        </div>
    </footer>

    <script>
        (function () {
            const menuToggle = document.getElementById('landing-menu-toggle');
            const mobileMenu = document.getElementById('landing-mobile-menu');
            const iconOpen = document.getElementById('landing-menu-icon-open');
            const iconClose = document.getElementById('landing-menu-icon-close');

            function setMenuOpen(isOpen) {
                if (!menuToggle || !mobileMenu) return;
                menuToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
                menuToggle.setAttribute('aria-label', isOpen ? 'Tutup menu navigasi' : 'Buka menu navigasi');
                mobileMenu.classList.toggle('hidden', !isOpen);
                if (iconOpen && iconClose) {
                    iconOpen.classList.toggle('hidden', isOpen);
                    iconClose.classList.toggle('hidden', !isOpen);
                }
            }

            if (menuToggle && mobileMenu) {
                menuToggle.addEventListener('click', function () {
                    const currentlyOpen = menuToggle.getAttribute('aria-expanded') === 'true';
                    setMenuOpen(!currentlyOpen);
                });

                mobileMenu.querySelectorAll('.mobile-drawer-link').forEach(function (link) {
                    link.addEventListener('click', function () {
                        setMenuOpen(false);
                    });
                });

                document.addEventListener('keydown', function (event) {
                    if (event.key === 'Escape' && menuToggle.getAttribute('aria-expanded') === 'true') {
                        setMenuOpen(false);
                        menuToggle.focus();
                    }
                });
            }
        })();
    </script>
</body>
</html>
