<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="{{ asset('images/logo-jagesambas.png') }}">
    <title>@yield('title', 'JageSambas — WebGIS Kewaspadaan Banjir Kab. Sambas')</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;600&display=swap');
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            font-feature-settings: "cv02", "cv03", "cv04", "cv11";
            -webkit-font-smoothing: antialiased;
        }
        .font-mono-num {
            font-family: 'JetBrains Mono', monospace;
            font-variant-numeric: tabular-nums;
        }
        .tabular-nums { font-variant-numeric: tabular-nums; }
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    </style>
    @stack('head')
</head>
@php
    $isBpbdShell = auth()->check() && auth()->user()->isAdminBpbd() && request()->routeIs('bpbd.*');
    $isDesaShell = auth()->check() && auth()->user()->isOperatorDesa() && request()->routeIs('desa.*');
@endphp
<body class="bg-[#F8FAFC] text-slate-900 min-h-screen flex flex-col">

@if($isBpbdShell)
    <!-- SHELL ADMIN BPBD -->
    <div class="min-h-screen flex flex-col lg:flex-row">
        <aside class="w-full lg:w-60 bg-[#14492A] text-white flex flex-col justify-between shrink-0 border-r border-[#0F381F]">
            <div>
                <div class="h-14 px-4 flex items-center justify-between border-b border-white/10">
                    <a href="{{ route('bpbd.dashboard') }}" class="flex items-center gap-2.5">
                        <img src="{{ asset('images/logo-jagesambas.png') }}" alt="JageSambas" class="w-7 h-7 object-contain bg-white rounded-md p-0.5">
                        <div class="leading-none">
                            <span class="block font-bold text-sm tracking-tight text-white">JageSambas</span>
                            <span class="block text-[10px] text-emerald-200/80 font-medium mt-0.5">BPBD Kab. Sambas</span>
                        </div>
                    </a>
                    <a href="{{ route('public.map') }}" class="lg:hidden px-2.5 py-1 rounded-md bg-white/10 text-[11px] font-semibold">Peta Publik</a>
                </div>

                <nav class="p-2.5 space-y-0.5 text-xs font-medium">
                    <a href="{{ route('bpbd.dashboard') }}"
                       class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition {{ request()->routeIs('bpbd.dashboard') ? 'bg-white text-[#14492A] font-semibold shadow-sm' : 'text-emerald-100/90 hover:bg-white/10' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/></svg>
                        <span>Peta Komando</span>
                    </a>
                    <a href="{{ route('bpbd.laporan') }}"
                       class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition {{ request()->routeIs('bpbd.laporan') ? 'bg-white text-[#14492A] font-semibold shadow-sm' : 'text-emerald-100/90 hover:bg-white/10' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        <span>Semua Laporan</span>
                    </a>
                    <a href="{{ route('bpbd.model-ai') }}"
                       class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition {{ request()->routeIs('bpbd.model-ai') ? 'bg-white text-[#14492A] font-semibold shadow-sm' : 'text-emerald-100/90 hover:bg-white/10' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                        <span>Analisis AI &amp; Model</span>
                    </a>
                    <a href="{{ route('bpbd.operator') }}"
                       class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition {{ request()->routeIs('bpbd.operator') ? 'bg-white text-[#14492A] font-semibold shadow-sm' : 'text-emerald-100/90 hover:bg-white/10' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        <span>Operator Desa</span>
                    </a>
                    <a href="{{ route('bpbd.audit-log') }}"
                       class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition {{ request()->routeIs('bpbd.audit-log') ? 'bg-white text-[#14492A] font-semibold shadow-sm' : 'text-emerald-100/90 hover:bg-white/10' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                        <span>Audit Log</span>
                    </a>
                    <a href="{{ route('bpbd.rekap.csv') }}"
                       class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-emerald-100/90 hover:bg-white/10 transition">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                        <span>Rekapitulasi (CSV)</span>
                    </a>
                    <div class="pt-2 mt-2 border-t border-white/10">
                        <a href="{{ route('public.map') }}"
                           class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-emerald-200/80 hover:bg-white/10">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                            <span>Lihat Peta Publik</span>
                        </a>
                    </div>
                </nav>
            </div>

            <div class="p-3.5 border-t border-white/10 bg-[#0F381F]/60">
                <div class="flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <p class="text-xs font-semibold text-white truncate">{{ auth()->user()->name }}</p>
                        <p class="text-[11px] text-emerald-200/70">Pusdalops BPBD</p>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="px-2.5 py-1 rounded-md bg-white/10 hover:bg-white/20 text-[11px] font-semibold text-white">
                            Keluar
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <div class="flex-1 flex flex-col min-w-0">
            @if(session('success'))
                <div class="px-6 pt-4">
                    <div class="rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-900 px-3.5 py-2.5 text-xs font-medium">
                        {{ session('success') }}
                    </div>
                </div>
            @endif
            @if($errors->any())
                <div class="px-6 pt-4">
                    <div class="rounded-lg bg-red-50 border border-red-200 text-red-700 px-3.5 py-2.5 text-xs">
                        <ul class="list-disc pl-4 space-y-0.5">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif
            <main class="flex-1">
                @yield('content')
            </main>
        </div>
    </div>

@elseif($isDesaShell)
    <!-- SHELL OPERATOR DESA -->
    <div class="min-h-screen flex flex-col lg:flex-row">
        <aside class="w-full lg:w-60 bg-white border-b lg:border-b-0 lg:border-r border-slate-200 flex flex-col justify-between shrink-0">
            <div>
                <div class="h-14 px-4 flex items-center justify-between border-b border-slate-100">
                    <a href="{{ route('desa.dashboard') }}" class="flex items-center gap-2">
                        <img src="{{ asset('images/logo-jagesambas.png') }}" alt="JageSambas" class="w-7 h-7 object-contain">
                        <span class="font-bold text-sm text-slate-900 tracking-tight">JageSambas</span>
                    </a>
                    <a href="{{ route('public.map') }}" class="lg:hidden px-2.5 py-1 rounded-md bg-slate-100 text-[11px] font-semibold text-slate-700">Peta Publik</a>
                </div>

                <div class="p-3">
                    <div class="px-3 py-2 rounded-lg bg-[#F2F8F4] border border-[#C6DACB] text-[#1B6B3A] flex items-center gap-2">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        <div class="leading-tight min-w-0">
                            <span class="block text-xs font-bold truncate">Desa {{ auth()->user()->village?->name ?? 'Tebas Kuala' }}</span>
                            <span class="block text-[10px] text-emerald-800/80">Wilayah Tugas Terkunci</span>
                        </div>
                    </div>
                </div>

                <nav class="px-2.5 space-y-0.5 text-xs font-medium">
                    <a href="{{ route('desa.verifikasi') }}"
                       class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition {{ request()->routeIs('desa.verifikasi') ? 'bg-[#E4F0E7] text-[#1B6B3A] font-semibold' : 'text-slate-600 hover:bg-slate-100' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                        <span>Antrean Verifikasi</span>
                    </a>
                    <a href="{{ route('desa.dashboard') }}"
                       class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition {{ request()->routeIs('desa.dashboard') ? 'bg-[#E4F0E7] text-[#1B6B3A] font-semibold' : 'text-slate-600 hover:bg-slate-100' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/></svg>
                        <span>Peta &amp; Ringkasan Desa</span>
                    </a>
                    <a href="{{ route('desa.posko') }}"
                       class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition {{ request()->routeIs('desa.posko') ? 'bg-[#E4F0E7] text-[#1B6B3A] font-semibold' : 'text-slate-600 hover:bg-slate-100' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                        <span>Posko &amp; Evakuasi</span>
                    </a>
                    <div class="pt-2 mt-2 border-t border-slate-100">
                        <a href="{{ route('public.map') }}"
                           class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-slate-500 hover:bg-slate-100 transition">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                            <span>Peta Publik Kabupaten</span>
                        </a>
                    </div>
                </nav>
            </div>

            <div class="p-3.5 border-t border-slate-200 bg-slate-50">
                <div class="flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <p class="text-xs font-semibold text-slate-800 truncate">{{ auth()->user()->name }}</p>
                        <p class="text-[11px] text-slate-500 truncate">Desa {{ auth()->user()->village?->name }}</p>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="px-2.5 py-1 rounded-md border border-slate-300 bg-white text-[11px] font-semibold text-slate-700 hover:bg-slate-100">
                            Keluar
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <div class="flex-1 flex flex-col min-w-0">
            @if(session('success'))
                <div class="px-6 pt-4">
                    <div class="rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-900 px-3.5 py-2.5 text-xs font-medium">
                        {{ session('success') }}
                    </div>
                </div>
            @endif
            @if($errors->any())
                <div class="px-6 pt-4">
                    <div class="rounded-lg bg-red-50 border border-red-200 text-red-700 px-3.5 py-2.5 text-xs">
                        <ul class="list-disc pl-4 space-y-0.5">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif
            <main class="flex-1">
                @yield('content')
            </main>
        </div>
    </div>

@else
    <!-- SHELL PUBLIK & WARGA -->
    @if(!request()->routeIs('public.map'))
    <header class="bg-white border-b border-slate-200 sticky top-0 z-30">
        <div class="max-w-7xl mx-auto px-4 h-14 flex items-center justify-between gap-3">
            <a href="{{ route('public.map') }}" class="flex items-center gap-2 font-bold text-sm text-slate-900">
                <img src="{{ asset('images/logo-jagesambas.png') }}" alt="Logo JageSambas" class="w-7 h-7 object-contain">
                <span>JageSambas</span>
                <span class="hidden sm:inline text-slate-300 font-normal">|</span>
                <span class="hidden sm:inline text-xs font-medium text-slate-500">WebGIS Kewaspadaan Banjir Kab. Sambas</span>
            </a>

            <nav class="hidden md:flex items-center gap-5 text-xs font-semibold text-slate-600">
                <a href="{{ route('public.map') }}" class="hover:text-[#1B6B3A]">Peta Publik</a>
                @auth
                    @if(auth()->user()->isWarga())
                        <a href="{{ route('warga.lapor') }}" class="{{ request()->routeIs('warga.lapor') ? 'text-[#1B6B3A]' : 'hover:text-[#1B6B3A]' }}">Lapor Banjir</a>
                        <a href="{{ route('warga.laporan-saya') }}" class="{{ request()->routeIs('warga.laporan-saya') ? 'text-[#1B6B3A]' : 'hover:text-[#1B6B3A]' }}">Lacak Laporan</a>
                    @elseif(auth()->user()->isOperatorDesa())
                        <a href="{{ route('desa.verifikasi') }}" class="hover:text-[#1B6B3A]">Panel Operator Desa</a>
                    @elseif(auth()->user()->isAdminBpbd())
                        <a href="{{ route('bpbd.dashboard') }}" class="hover:text-[#1B6B3A]">Peta Komando BPBD</a>
                    @endif
                @endauth
            </nav>

            <div class="flex items-center gap-2">
                @auth
                    <span class="hidden sm:inline-flex items-center px-2.5 py-1 rounded-md text-xs font-semibold bg-slate-100 text-slate-700">
                        {{ auth()->user()->name }}
                    </span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-100">
                            Keluar
                        </button>
                    </form>
                @else
                    <a href="{{ route('register') }}" class="hidden sm:inline-flex px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-100">
                        Daftar Warga
                    </a>
                    <a href="{{ route('login') }}" class="px-3.5 py-1.5 rounded-lg bg-[#1B6B3A] text-white text-xs font-semibold hover:bg-[#14532D]">
                        Masuk
                    </a>
                @endauth
            </div>
        </div>
    </header>
    @endif

    <main class="flex-1 flex flex-col">
        @if(session('success'))
            <div class="max-w-7xl w-full mx-auto px-4 pt-3">
                <div class="rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-900 px-3.5 py-2.5 text-xs font-medium">
                    {{ session('success') }}
                </div>
            </div>
        @endif

        @if($errors->any())
            <div class="max-w-7xl w-full mx-auto px-4 pt-3">
                <div class="rounded-lg bg-red-50 border border-red-200 text-red-700 px-3.5 py-2.5 text-xs">
                    <ul class="list-disc pl-4 space-y-0.5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="bg-white border-t border-slate-200">
        <div class="max-w-[1440px] mx-auto px-4 py-2.5 text-[11px] text-slate-500 flex flex-col sm:flex-row justify-between gap-2">
            <span><strong>JageSambas</strong> — Sistem Informasi Pendukung Kewaspadaan Banjir Kab. Sambas (bukan pengganti status siaga resmi BPBD).</span>
            <span>Sumber: BMKG · Groundsource (CC BY 4.0) · Copernicus GLO-30 · ESA WorldCover · HydroRIVERS · BPS/OCHA · OpenStreetMap (ODbL) · NASA POWER · Kemendagri.</span>
        </div>
    </footer>
@endif

@stack('scripts')
</body>
</html>
