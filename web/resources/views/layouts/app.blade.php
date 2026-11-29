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
        /* Transisi halus sidebar */
        #main-sidebar {
            transition: width 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        #main-sidebar.is-expanded {
            width: 16rem !important; /* w-64 */
        }
        #main-sidebar.is-collapsed {
            width: 4.25rem !important; /* w-17 ~ 68px */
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
    </style>
    @stack('head')
</head>
<body class="bg-[#F8FAF9] text-[#0F2A1D] min-h-screen antialiased flex flex-col md:flex-row p-3 md:p-4 gap-3 md:gap-4">

    <!-- SIDEBAR MENGAMBANG DENGAN EFEK GLOW & ANIMASI (COMPACT DOCK SESUAI JUMLAH FITUR) -->
    <aside id="main-sidebar" 
           class="is-collapsed hidden md:flex flex-col bg-[#0F2A1D] text-white rounded-[28px] py-3.5 px-2.5 shadow-xl shrink-0 sticky top-3 h-fit max-h-[calc(100vh-1.5rem)] z-40 select-none overflow-visible">
        
        <!-- BAGIAN ATAS: LOGO DENGAN GLOW HOVER & TOMBOL EXPAND -->
        <div class="flex flex-col gap-2">
            <div class="flex items-center justify-between gap-2 px-1">
                <a href="{{ route('public.map') }}" class="flex items-center gap-2.5 overflow-hidden shrink-0 group outline-none">
                    <!-- Logo dengan Background Cream (#E3EED4) & Animasi Glow -->
                    <div class="w-10 h-10 rounded-2xl bg-[#E3EED4] border border-[#AEC3B0]/60 p-1 flex items-center justify-center transition-all duration-300 group-hover:scale-105 group-hover:shadow-[0_0_18px_rgba(227,238,212,0.7)] shadow-sm shrink-0">
                        <img src="{{ asset('images/logo.png') }}" alt="Logo JageSambas" class="w-full h-full object-contain">
                    </div>
                    <!-- Teks Judul (Muncul Saat Melebar) -->
                    <div class="sidebar-text whitespace-nowrap overflow-hidden">
                        <h2 class="font-extrabold text-sm text-[#E3EED4] leading-tight tracking-tight">JageSambas</h2>
                        <p class="text-[10px] text-[#AEC3B0] font-medium">Siaga Banjir Sambas</p>
                    </div>
                </a>

                <!-- Tombol Toggle Panah Melebar/Mengecil -->
                <button type="button" 
                        onclick="toggleSidebar()"
                        class="w-8 h-8 rounded-xl bg-white/10 hover:bg-white/20 text-[#AEC3B0] hover:text-white flex items-center justify-center transition-all duration-300 hover:scale-105 hover:shadow-[0_0_10px_rgba(227,238,212,0.3)] shrink-0 outline-none"
                        title="Klik untuk membuka/menutup menu">
                    <svg id="toggle-icon" class="w-4 h-4 transition-transform duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/>
                    </svg>
                </button>
            </div>

            <div class="w-full h-px bg-[#AEC3B0]/20 my-1"></div>
        </div>

        <!-- BAGIAN FITUR/NAVIGASI: DI-NAIKKAN KE ATAS DENGAN JARAK RAPAT & COMPACT -->
        <nav class="flex flex-col gap-1.5 w-full my-1 overflow-visible relative">
            
            <!-- 1. Peta Publik -->
            <a href="{{ route('public.map') }}" 
               class="relative flex items-center gap-3.5 px-2.5 py-2.5 rounded-2xl glow-hover group {{ request()->routeIs('public.map') ? 'bg-[#375534] text-[#E3EED4] ring-1 ring-[#AEC3B0]/60 active-glow font-bold' : 'text-[#AEC3B0] hover:text-white hover:bg-white/10' }}"
               title="Peta Kerawanan">
                <div class="w-6 h-6 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5 transition-transform duration-300 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                    </svg>
                </div>
                <div class="sidebar-text text-xs whitespace-nowrap overflow-hidden">
                    <span>Peta Kerawanan</span>
                </div>
                <!-- Pop-up Kecil Khusus Mode Icon / Collapsed -->
                <div class="sidebar-popup">
                    <div class="bg-[#0F2A1D] text-[#E3EED4] text-xs font-bold px-3 py-1.5 rounded-xl shadow-2xl border border-[#AEC3B0]/50 flex items-center gap-1.5 backdrop-blur-md relative">
                        <span class="absolute -left-1.5 top-1/2 -translate-y-1/2 w-0 h-0 border-solid border-r-[#0F2A1D] border-r-[6px] border-y-transparent border-y-[4px] border-l-0"></span>
                        <span>Peta Kerawanan</span>
                    </div>
                </div>
            </a>

            @auth
                @if(auth()->user()->isWarga())
                    <!-- Warga: Lapor Banjir -->
                    <a href="{{ route('warga.lapor') }}" 
                       class="relative flex items-center gap-3.5 px-2.5 py-2.5 rounded-2xl glow-hover group {{ request()->routeIs('warga.lapor') ? 'bg-[#375534] text-[#E3EED4] ring-1 ring-[#AEC3B0]/60 active-glow font-bold' : 'text-[#AEC3B0] hover:text-white hover:bg-white/10' }}"
                       title="Lapor Banjir">
                        <div class="w-6 h-6 flex items-center justify-center shrink-0 text-amber-300">
                            <svg class="w-5 h-5 transition-transform duration-300 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                            </svg>
                        </div>
                        <div class="sidebar-text text-xs whitespace-nowrap overflow-hidden">
                            <span>+ Lapor Banjir</span>
                        </div>
                        <!-- Pop-up Kecil Khusus Mode Icon / Collapsed -->
                        <div class="sidebar-popup">
                            <div class="bg-[#0F2A1D] text-[#E3EED4] text-xs font-bold px-3 py-1.5 rounded-xl shadow-2xl border border-[#AEC3B0]/50 flex items-center gap-1.5 backdrop-blur-md relative">
                                <span class="absolute -left-1.5 top-1/2 -translate-y-1/2 w-0 h-0 border-solid border-r-[#0F2A1D] border-r-[6px] border-y-transparent border-y-[4px] border-l-0"></span>
                                <span>+ Lapor Banjir</span>
                            </div>
                        </div>
                    </a>

                    <!-- Warga: Laporan Saya -->
                    <a href="{{ route('warga.laporan-saya') }}" 
                       class="relative flex items-center gap-3.5 px-2.5 py-2.5 rounded-2xl glow-hover group {{ request()->routeIs('warga.laporan-saya') ? 'bg-[#375534] text-[#E3EED4] ring-1 ring-[#AEC3B0]/60 active-glow font-bold' : 'text-[#AEC3B0] hover:text-white hover:bg-white/10' }}"
                       title="Laporan Saya">
                        <div class="w-6 h-6 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5 transition-transform duration-300 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                            </svg>
                        </div>
                        <div class="sidebar-text text-xs whitespace-nowrap overflow-hidden">
                            <span>Riwayat Laporan</span>
                        </div>
                        <!-- Pop-up Kecil Khusus Mode Icon / Collapsed -->
                        <div class="sidebar-popup">
                            <div class="bg-[#0F2A1D] text-[#E3EED4] text-xs font-bold px-3 py-1.5 rounded-xl shadow-2xl border border-[#AEC3B0]/50 flex items-center gap-1.5 backdrop-blur-md relative">
                                <span class="absolute -left-1.5 top-1/2 -translate-y-1/2 w-0 h-0 border-solid border-r-[#0F2A1D] border-r-[6px] border-y-transparent border-y-[4px] border-l-0"></span>
                                <span>Riwayat Laporan</span>
                            </div>
                        </div>
                    </a>

                @elseif(auth()->user()->isOperatorDesa())
                    <!-- Desa: Dashboard -->
                    <a href="{{ route('desa.dashboard') }}" 
                       class="relative flex items-center gap-3.5 px-2.5 py-2.5 rounded-2xl glow-hover group {{ request()->routeIs('desa.dashboard') ? 'bg-[#375534] text-[#E3EED4] ring-1 ring-[#AEC3B0]/60 active-glow font-bold' : 'text-[#AEC3B0] hover:text-white hover:bg-white/10' }}"
                       title="Ringkasan Desa">
                        <div class="w-6 h-6 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5 transition-transform duration-300 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>
                            </svg>
                        </div>
                        <div class="sidebar-text text-xs whitespace-nowrap overflow-hidden">
                            <span>Ringkasan Desa</span>
                        </div>
                        <!-- Pop-up Kecil Khusus Mode Icon / Collapsed -->
                        <div class="sidebar-popup">
                            <div class="bg-[#0F2A1D] text-[#E3EED4] text-xs font-bold px-3 py-1.5 rounded-xl shadow-2xl border border-[#AEC3B0]/50 flex items-center gap-1.5 backdrop-blur-md relative">
                                <span class="absolute -left-1.5 top-1/2 -translate-y-1/2 w-0 h-0 border-solid border-r-[#0F2A1D] border-r-[6px] border-y-transparent border-y-[4px] border-l-0"></span>
                                <span>Ringkasan Desa</span>
                            </div>
                        </div>
                    </a>

                    <!-- Desa: Verifikasi -->
                    <a href="{{ route('desa.verifikasi') }}" 
                       class="relative flex items-center gap-3.5 px-2.5 py-2.5 rounded-2xl glow-hover group {{ request()->routeIs('desa.verifikasi') ? 'bg-[#375534] text-[#E3EED4] ring-1 ring-[#AEC3B0]/60 active-glow font-bold' : 'text-[#AEC3B0] hover:text-white hover:bg-white/10' }}"
                       title="Verifikasi Laporan">
                        <div class="w-6 h-6 flex items-center justify-center shrink-0 text-emerald-300">
                            <svg class="w-5 h-5 transition-transform duration-300 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                        <div class="sidebar-text text-xs whitespace-nowrap overflow-hidden">
                            <span>Verifikasi Warga</span>
                        </div>
                        <!-- Pop-up Kecil Khusus Mode Icon / Collapsed -->
                        <div class="sidebar-popup">
                            <div class="bg-[#0F2A1D] text-[#E3EED4] text-xs font-bold px-3 py-1.5 rounded-xl shadow-2xl border border-[#AEC3B0]/50 flex items-center gap-1.5 backdrop-blur-md relative">
                                <span class="absolute -left-1.5 top-1/2 -translate-y-1/2 w-0 h-0 border-solid border-r-[#0F2A1D] border-r-[6px] border-y-transparent border-y-[4px] border-l-0"></span>
                                <span>Verifikasi Warga</span>
                            </div>
                        </div>
                    </a>

                    <!-- Desa: Posko -->
                    <a href="{{ route('desa.posko') }}" 
                       class="relative flex items-center gap-3.5 px-2.5 py-2.5 rounded-2xl glow-hover group {{ request()->routeIs('desa.posko') ? 'bg-[#375534] text-[#E3EED4] ring-1 ring-[#AEC3B0]/60 active-glow font-bold' : 'text-[#AEC3B0] hover:text-white hover:bg-white/10' }}"
                       title="Posko & Evakuasi">
                        <div class="w-6 h-6 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5 transition-transform duration-300 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                            </svg>
                        </div>
                        <div class="sidebar-text text-xs whitespace-nowrap overflow-hidden">
                            <span>Posko Evakuasi</span>
                        </div>
                        <!-- Pop-up Kecil Khusus Mode Icon / Collapsed -->
                        <div class="sidebar-popup">
                            <div class="bg-[#0F2A1D] text-[#E3EED4] text-xs font-bold px-3 py-1.5 rounded-xl shadow-2xl border border-[#AEC3B0]/50 flex items-center gap-1.5 backdrop-blur-md relative">
                                <span class="absolute -left-1.5 top-1/2 -translate-y-1/2 w-0 h-0 border-solid border-r-[#0F2A1D] border-r-[6px] border-y-transparent border-y-[4px] border-l-0"></span>
                                <span>Posko Evakuasi</span>
                            </div>
                        </div>
                    </a>

                @elseif(auth()->user()->isAdminBpbd())
                    <!-- BPBD: Komando -->
                    <a href="{{ route('bpbd.dashboard') }}" 
                       class="relative flex items-center gap-3.5 px-2.5 py-2.5 rounded-2xl glow-hover group {{ request()->routeIs('bpbd.dashboard') ? 'bg-[#375534] text-[#E3EED4] ring-1 ring-[#AEC3B0]/60 active-glow font-bold' : 'text-[#AEC3B0] hover:text-white hover:bg-white/10' }}"
                       title="Peta Komando BPBD">
                        <div class="w-6 h-6 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5 transition-transform duration-300 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                            </svg>
                        </div>
                        <div class="sidebar-text text-xs whitespace-nowrap overflow-hidden">
                            <span>Komando BPBD</span>
                        </div>
                        <!-- Pop-up Kecil Khusus Mode Icon / Collapsed -->
                        <div class="sidebar-popup">
                            <div class="bg-[#0F2A1D] text-[#E3EED4] text-xs font-bold px-3 py-1.5 rounded-xl shadow-2xl border border-[#AEC3B0]/50 flex items-center gap-1.5 backdrop-blur-md relative">
                                <span class="absolute -left-1.5 top-1/2 -translate-y-1/2 w-0 h-0 border-solid border-r-[#0F2A1D] border-r-[6px] border-y-transparent border-y-[4px] border-l-0"></span>
                                <span>Komando BPBD</span>
                            </div>
                        </div>
                    </a>

                    <!-- BPBD: Semua Laporan -->
                    <a href="{{ route('bpbd.laporan') }}" 
                       class="relative flex items-center gap-3.5 px-2.5 py-2.5 rounded-2xl glow-hover group {{ request()->routeIs('bpbd.laporan') ? 'bg-[#375534] text-[#E3EED4] ring-1 ring-[#AEC3B0]/60 active-glow font-bold' : 'text-[#AEC3B0] hover:text-white hover:bg-white/10' }}"
                       title="Semua Laporan">
                        <div class="w-6 h-6 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5 transition-transform duration-300 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                            </svg>
                        </div>
                        <div class="sidebar-text text-xs whitespace-nowrap overflow-hidden">
                            <span>Rekap Laporan</span>
                        </div>
                        <!-- Pop-up Kecil Khusus Mode Icon / Collapsed -->
                        <div class="sidebar-popup">
                            <div class="bg-[#0F2A1D] text-[#E3EED4] text-xs font-bold px-3 py-1.5 rounded-xl shadow-2xl border border-[#AEC3B0]/50 flex items-center gap-1.5 backdrop-blur-md relative">
                                <span class="absolute -left-1.5 top-1/2 -translate-y-1/2 w-0 h-0 border-solid border-r-[#0F2A1D] border-r-[6px] border-y-transparent border-y-[4px] border-l-0"></span>
                                <span>Rekap Laporan</span>
                            </div>
                        </div>
                    </a>

                    <!-- BPBD: Model AI -->
                    <a href="{{ route('bpbd.model-ai') }}" 
                       class="relative flex items-center gap-3.5 px-2.5 py-2.5 rounded-2xl glow-hover group {{ request()->routeIs('bpbd.model-ai') ? 'bg-[#375534] text-[#E3EED4] ring-1 ring-[#AEC3B0]/60 active-glow font-bold' : 'text-[#AEC3B0] hover:text-white hover:bg-white/10' }}"
                       title="Analisis AI & Model">
                        <div class="w-6 h-6 flex items-center justify-center shrink-0 text-sky-300">
                            <svg class="w-5 h-5 transition-transform duration-300 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                            </svg>
                        </div>
                        <div class="sidebar-text text-xs whitespace-nowrap overflow-hidden">
                            <span>Analisis AI & ML</span>
                        </div>
                        <!-- Pop-up Kecil Khusus Mode Icon / Collapsed -->
                        <div class="sidebar-popup">
                            <div class="bg-[#0F2A1D] text-[#E3EED4] text-xs font-bold px-3 py-1.5 rounded-xl shadow-2xl border border-[#AEC3B0]/50 flex items-center gap-1.5 backdrop-blur-md relative">
                                <span class="absolute -left-1.5 top-1/2 -translate-y-1/2 w-0 h-0 border-solid border-r-[#0F2A1D] border-r-[6px] border-y-transparent border-y-[4px] border-l-0"></span>
                                <span>Analisis AI & ML</span>
                            </div>
                        </div>
                    </a>

                    <!-- BPBD: Operator Desa -->
                    <a href="{{ route('bpbd.operator') }}" 
                       class="relative flex items-center gap-3.5 px-2.5 py-2.5 rounded-2xl glow-hover group {{ request()->routeIs('bpbd.operator') ? 'bg-[#375534] text-[#E3EED4] ring-1 ring-[#AEC3B0]/60 active-glow font-bold' : 'text-[#AEC3B0] hover:text-white hover:bg-white/10' }}"
                       title="Kelola Akun Desa">
                        <div class="w-6 h-6 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5 transition-transform duration-300 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                            </svg>
                        </div>
                        <div class="sidebar-text text-xs whitespace-nowrap overflow-hidden">
                            <span>Akun Pemdes</span>
                        </div>
                        <!-- Pop-up Kecil Khusus Mode Icon / Collapsed -->
                        <div class="sidebar-popup">
                            <div class="bg-[#0F2A1D] text-[#E3EED4] text-xs font-bold px-3 py-1.5 rounded-xl shadow-2xl border border-[#AEC3B0]/50 flex items-center gap-1.5 backdrop-blur-md relative">
                                <span class="absolute -left-1.5 top-1/2 -translate-y-1/2 w-0 h-0 border-solid border-r-[#0F2A1D] border-r-[6px] border-y-transparent border-y-[4px] border-l-0"></span>
                                <span>Akun Pemdes</span>
                            </div>
                        </div>
                    </a>

                    <!-- BPBD: Audit Log -->
                    <a href="{{ route('bpbd.audit-log') }}" 
                       class="relative flex items-center gap-3.5 px-2.5 py-2.5 rounded-2xl glow-hover group {{ request()->routeIs('bpbd.audit-log') ? 'bg-[#375534] text-[#E3EED4] ring-1 ring-[#AEC3B0]/60 active-glow font-bold' : 'text-[#AEC3B0] hover:text-white hover:bg-white/10' }}"
                       title="Audit Log">
                        <div class="w-6 h-6 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5 transition-transform duration-300 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                        <div class="sidebar-text text-xs whitespace-nowrap overflow-hidden">
                            <span>Audit Log</span>
                        </div>
                        <!-- Pop-up Kecil Khusus Mode Icon / Collapsed -->
                        <div class="sidebar-popup">
                            <div class="bg-[#0F2A1D] text-[#E3EED4] text-xs font-bold px-3 py-1.5 rounded-xl shadow-2xl border border-[#AEC3B0]/50 flex items-center gap-1.5 backdrop-blur-md relative">
                                <span class="absolute -left-1.5 top-1/2 -translate-y-1/2 w-0 h-0 border-solid border-r-[#0F2A1D] border-r-[6px] border-y-transparent border-y-[4px] border-l-0"></span>
                                <span>Audit Log</span>
                            </div>
                        </div>
                    </a>
                @endif
            @endauth
        </nav>

        <!-- BAGIAN BAWAH: STATUS BERSIH & RAPI (MERAPAT TEPAT DI BAWAH MENU TERAKHIR) -->
        <div class="pt-2 border-t border-[#AEC3B0]/20 flex flex-col items-center">
            <div class="w-full flex items-center justify-center gap-2 py-1.5 px-2 rounded-2xl bg-white/5 border border-white/5 text-[10px] text-[#AEC3B0]">
                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                <span class="sidebar-text font-semibold">Sistem Siaga Aktif</span>
            </div>
        </div>
    </aside>

    <!-- HEADER MOBILE (KHUSUS TAMPILAN HP) -->
    <header class="md:hidden bg-white border border-[#AEC3B0]/40 rounded-2xl p-3 flex items-center justify-between shadow-sm">
        <a href="{{ route('public.map') }}" class="flex items-center gap-2 font-extrabold text-sm text-[#0F2A1D]">
            <div class="w-8 h-8 rounded-xl bg-[#E3EED4] border border-[#AEC3B0]/60 p-1 flex items-center justify-center shrink-0">
                <img src="{{ asset('images/logo.png') }}" alt="Logo JageSambas" class="w-full h-full object-contain">
            </div>
            <span>JageSambas</span>
        </a>
        <div class="flex items-center gap-2">
            @auth
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="px-2.5 py-1 rounded-xl border border-slate-200 text-xs font-bold text-slate-700">Keluar</button>
                </form>
            @else
                <a href="{{ route('login') }}" class="px-3 py-1 rounded-xl bg-[#0F2A1D] text-[#E3EED4] text-xs font-bold">Masuk</a>
            @endauth
        </div>
    </header>

    <!-- AREA KONTEN UTAMA (60% PUTIH BERSIH & ELEGAN) -->
    <div class="flex-1 flex flex-col min-w-0 space-y-4">
        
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

    <!-- SCRIPT EXPANDABLE SIDEBAR -->
    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('main-sidebar');
            const icon = document.getElementById('toggle-icon');
            
            if (sidebar.classList.contains('is-collapsed')) {
                sidebar.classList.remove('is-collapsed');
                sidebar.classList.add('is-expanded');
                icon.style.transform = 'rotate(180deg)';
                localStorage.setItem('sidebar_state', 'expanded');
            } else {
                sidebar.classList.remove('is-expanded');
                sidebar.classList.add('is-collapsed');
                icon.style.transform = 'rotate(0deg)';
                localStorage.setItem('sidebar_state', 'collapsed');
            }
        }

        // Baca preferensi tersimpan & aktifkan pop-up saat icon diklik pada mode collapsed
        document.addEventListener('DOMContentLoaded', () => {
            const savedState = localStorage.getItem('sidebar_state');
            const sidebar = document.getElementById('main-sidebar');
            const icon = document.getElementById('toggle-icon');
            if (savedState === 'expanded' && sidebar) {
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
