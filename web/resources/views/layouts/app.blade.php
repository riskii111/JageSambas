<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="{{ asset('images/logo-jagesambas.png') }}">
    <title>@yield('title', 'JageSambas — Kewaspadaan Banjir Kab. Sambas')</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        body { font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif; }
    </style>
    @stack('head')
</head>
@php
    $isBpbdShell = auth()->check() && auth()->user()->isAdminBpbd() && request()->routeIs('bpbd.*');
    $isDesaShell = auth()->check() && auth()->user()->isOperatorDesa() && request()->routeIs('desa.*');
@endphp
<body class="bg-[#F4F7F5] text-slate-800 min-h-screen flex flex-col">

@if($isBpbdShell)
    <!-- SHELL ADMIN BPBD: Sidebar Hijau Tua (Sesuai Mockup #3, #9, #10) -->
    <div class="min-h-screen flex flex-col lg:flex-row">
        <aside class="w-full lg:w-64 bg-[#14492A] text-white flex flex-col justify-between shrink-0 shadow-lg">
            <div>
                <div class="p-5 flex items-center justify-between lg:justify-start gap-3 border-b border-white/10">
                    <a href="{{ route('bpbd.dashboard') }}" class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-white/15 border border-white/20 flex items-center justify-center overflow-hidden p-1">
                            <img src="{{ asset('images/logo-jagesambas.png') }}" alt="JageSambas" class="w-full h-full object-contain">
                        </div>
                        <div class="leading-tight">
                            <span class="block font-extrabold text-base tracking-tight text-white">JageSambas</span>
                            <span class="block text-[11px] text-emerald-200/90 font-medium">BPBD Kab. Sambas</span>
                        </div>
                    </a>
                    <a href="{{ route('public.map') }}" class="lg:hidden px-2.5 py-1 rounded-lg bg-white/10 text-xs font-bold">Peta Publik</a>
                </div>

                <nav class="p-3.5 space-y-1.5 text-sm font-semibold">
                    <a href="{{ route('bpbd.dashboard') }}"
                       class="flex items-center gap-3 px-4 py-2.5 rounded-xl transition {{ request()->routeIs('bpbd.dashboard') ? 'bg-white text-[#14492A] font-extrabold shadow-sm' : 'text-emerald-100 hover:bg-white/10' }}">
                        <span>🗺️</span> <span>Peta Komando</span>
                    </a>
                    <a href="{{ route('bpbd.laporan') }}"
                       class="flex items-center gap-3 px-4 py-2.5 rounded-xl transition {{ request()->routeIs('bpbd.laporan') ? 'bg-white text-[#14492A] font-extrabold shadow-sm' : 'text-emerald-100 hover:bg-white/10' }}">
                        <span>📋</span> <span>Semua Laporan</span>
                    </a>
                    <a href="{{ route('bpbd.model-ai') }}"
                       class="flex items-center gap-3 px-4 py-2.5 rounded-xl transition {{ request()->routeIs('bpbd.model-ai') ? 'bg-white text-[#14492A] font-extrabold shadow-sm' : 'text-emerald-100 hover:bg-white/10' }}">
                        <span>📊</span> <span>Analisis AI &amp; Model</span>
                    </a>
                    <a href="{{ route('bpbd.operator') }}"
                       class="flex items-center gap-3 px-4 py-2.5 rounded-xl transition {{ request()->routeIs('bpbd.operator') ? 'bg-white text-[#14492A] font-extrabold shadow-sm' : 'text-emerald-100 hover:bg-white/10' }}">
                        <span>👥</span> <span>Operator Desa</span>
                    </a>
                    <a href="{{ route('bpbd.audit-log') }}"
                       class="flex items-center gap-3 px-4 py-2.5 rounded-xl transition {{ request()->routeIs('bpbd.audit-log') ? 'bg-white text-[#14492A] font-extrabold shadow-sm' : 'text-emerald-100 hover:bg-white/10' }}">
                        <span>🛡️</span> <span>Audit Log</span>
                    </a>
                    <a href="{{ route('bpbd.rekap.csv') }}"
                       class="flex items-center gap-3 px-4 py-2.5 rounded-xl text-emerald-100 hover:bg-white/10 transition">
                        <span>📥</span> <span>Rekapitulasi (CSV)</span>
                    </a>
                    <div class="pt-2 mt-2 border-t border-white/10">
                        <a href="{{ route('public.map') }}"
                           class="flex items-center gap-3 px-4 py-2 rounded-xl text-xs text-emerald-200 hover:bg-white/10">
                            <span>🌐</span> <span>Buka Peta Publik</span>
                        </a>
                    </div>
                </nav>
            </div>

            <div class="p-4 border-t border-white/10 bg-[#0F381F]/60">
                <div class="flex items-center justify-between gap-2">
                    <div class="text-xs">
                        <p class="font-bold text-white truncate">{{ auth()->user()->name }}</p>
                        <p class="text-[11px] text-emerald-200/80">Pusdalops BPBD</p>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-white/10 hover:bg-white/20 text-xs font-bold text-white">
                            Keluar
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <div class="flex-1 flex flex-col min-w-0">
            @if(session('success'))
                <div class="px-6 pt-4">
                    <div class="rounded-xl bg-[#E4F0E7] border border-[#C6DACB] text-[#1B6B3A] px-4 py-3 text-sm font-semibold">
                        {{ session('success') }}
                    </div>
                </div>
            @endif
            @if($errors->any())
                <div class="px-6 pt-4">
                    <div class="rounded-xl bg-red-50 border border-red-200 text-red-700 px-4 py-3 text-sm">
                        <ul class="list-disc pl-5 space-y-1">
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
    <!-- SHELL OPERATOR DESA: Sidebar Putih Bersih Terkunci 1 Desa (Sesuai Mockup #2 & #8) -->
    <div class="min-h-screen flex flex-col lg:flex-row">
        <aside class="w-full lg:w-64 bg-white border-b lg:border-b-0 lg:border-r border-slate-200 flex flex-col justify-between shrink-0">
            <div>
                <div class="p-5 flex items-center justify-between">
                    <a href="{{ route('desa.dashboard') }}" class="flex items-center gap-2.5">
                        <img src="{{ asset('images/logo-jagesambas.png') }}" alt="JageSambas" class="w-9 h-9 object-contain">
                        <span class="font-extrabold text-lg text-[#042F4F] tracking-tight">JageSambas</span>
                    </a>
                    <a href="{{ route('public.map') }}" class="lg:hidden px-2.5 py-1 rounded-lg bg-slate-100 text-xs font-bold text-slate-700">Peta Publik</a>
                </div>

                <div class="px-4 pb-3">
                    <div class="px-3.5 py-2.5 rounded-2xl bg-[#E4F0E7] text-[#1B6B3A] flex items-center gap-2">
                        <span class="text-sm">📍</span>
                        <div class="leading-tight">
                            <span class="block text-xs font-extrabold">Desa {{ auth()->user()->village?->name ?? 'Tebas Kuala' }}</span>
                            <span class="block text-[10px] font-semibold opacity-80">Wilayah Tugas Terkunci</span>
                        </div>
                    </div>
                </div>

                <nav class="px-3.5 space-y-1 text-sm font-semibold">
                    <a href="{{ route('desa.verifikasi') }}"
                       class="flex items-center gap-3 px-4 py-2.5 rounded-xl transition {{ request()->routeIs('desa.verifikasi') ? 'bg-[#E4F0E7] text-[#1B6B3A] font-extrabold border-l-4 border-[#1B6B3A]' : 'text-slate-600 hover:bg-slate-100' }}">
                        <span>📋</span> <span>Antrean Verifikasi</span>
                    </a>
                    <a href="{{ route('desa.dashboard') }}"
                       class="flex items-center gap-3 px-4 py-2.5 rounded-xl transition {{ request()->routeIs('desa.dashboard') ? 'bg-[#E4F0E7] text-[#1B6B3A] font-extrabold border-l-4 border-[#1B6B3A]' : 'text-slate-600 hover:bg-slate-100' }}">
                        <span>🗺️</span> <span>Peta &amp; Ringkasan Desa</span>
                    </a>
                    <a href="{{ route('desa.posko') }}"
                       class="flex items-center gap-3 px-4 py-2.5 rounded-xl transition {{ request()->routeIs('desa.posko') ? 'bg-[#E4F0E7] text-[#1B6B3A] font-extrabold border-l-4 border-[#1B6B3A]' : 'text-slate-600 hover:bg-slate-100' }}">
                        <span>⛺</span> <span>Posko &amp; Evakuasi</span>
                    </a>
                    <a href="{{ route('public.map') }}"
                       class="flex items-center gap-3 px-4 py-2.5 rounded-xl text-slate-500 hover:bg-slate-100 transition">
                        <span>🌐</span> <span>Peta Publik Kabupaten</span>
                    </a>
                </nav>
            </div>

            <div class="p-4 border-t border-slate-200 bg-slate-50/70">
                <div class="flex items-center justify-between gap-2">
                    <div class="text-xs">
                        <p class="font-extrabold text-slate-800 truncate">Petugas: {{ auth()->user()->name }}</p>
                        <p class="text-[11px] text-slate-500">Terkunci: Desa {{ auth()->user()->village?->name }}</p>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-bold text-slate-700 hover:bg-slate-100">
                            Keluar
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <div class="flex-1 flex flex-col min-w-0">
            @if(session('success'))
                <div class="px-6 pt-4">
                    <div class="rounded-xl bg-[#E4F0E7] border border-[#C6DACB] text-[#1B6B3A] px-4 py-3 text-sm font-semibold">
                        {{ session('success') }}
                    </div>
                </div>
            @endif
            @if($errors->any())
                <div class="px-6 pt-4">
                    <div class="rounded-xl bg-red-50 border border-red-200 text-red-700 px-4 py-3 text-sm">
                        <ul class="list-disc pl-5 space-y-1">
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
    <!-- SHELL PUBLIK & WARGA (Sesuai Mockup #1, #4, #5, #7) -->
    @if(!request()->routeIs('public.map'))
    <header class="bg-white border-b border-slate-200 sticky top-0 z-30 shadow-xs">
        <div class="max-w-7xl mx-auto px-4 h-16 flex items-center justify-between gap-3">
            <a href="{{ route('public.map') }}" class="flex items-center gap-2.5 font-extrabold text-lg text-[#042F4F]">
                <img src="{{ asset('images/logo-jagesambas.png') }}" alt="Logo JageSambas" class="w-9 h-9 object-contain rounded-lg">
                <div class="leading-tight">
                    <span class="block tracking-tight">JageSambas</span>
                    <span class="hidden sm:block text-[10px] font-semibold text-slate-500">Portal Mitigasi &amp; Pelaporan Banjir Kab. Sambas</span>
                </div>
            </a>

            <nav class="hidden md:flex items-center gap-5 text-sm font-semibold text-slate-600">
                <a href="{{ route('public.map') }}" class="hover:text-[#1B6B3A]">Peta Publik</a>
                @auth
                    @if(auth()->user()->isWarga())
                        <a href="{{ route('warga.lapor') }}" class="{{ request()->routeIs('warga.lapor') ? 'text-[#1B6B3A] font-extrabold' : 'hover:text-[#1B6B3A]' }}">Lapor Banjir</a>
                        <a href="{{ route('warga.laporan-saya') }}" class="{{ request()->routeIs('warga.laporan-saya') ? 'text-[#1B6B3A] font-extrabold' : 'hover:text-[#1B6B3A]' }}">Lacak Laporan Saya</a>
                    @elseif(auth()->user()->isOperatorDesa())
                        <a href="{{ route('desa.verifikasi') }}" class="hover:text-[#1B6B3A]">Dashboard Operator Desa</a>
                    @elseif(auth()->user()->isAdminBpbd())
                        <a href="{{ route('bpbd.dashboard') }}" class="hover:text-[#1B6B3A]">Peta Komando BPBD</a>
                    @endif
                @endauth
            </nav>

            <div class="flex items-center gap-2">
                @auth
                    <span class="hidden sm:inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-[#E4F0E7] text-[#1B6B3A]">
                        {{ auth()->user()->name }}
                    </span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="px-3.5 py-2 rounded-xl border border-slate-300 text-xs font-bold text-slate-700 hover:bg-slate-100">
                            Keluar
                        </button>
                    </form>
                @else
                    <a href="{{ route('register') }}" class="hidden sm:inline-flex px-3.5 py-2 rounded-xl border border-slate-300 text-xs font-bold text-slate-700 hover:bg-slate-100">
                        Daftar Warga
                    </a>
                    <a href="{{ route('login') }}" class="px-4 py-2 rounded-xl bg-[#1B6B3A] text-white text-xs font-bold hover:bg-[#14532D]">
                        Masuk
                    </a>
                @endauth
            </div>
        </div>
    </header>
    @endif

    <main class="flex-1 flex flex-col">
        @if(session('success'))
            <div class="max-w-7xl w-full mx-auto px-4 pt-4">
                <div class="rounded-xl bg-[#E4F0E7] border border-[#C6DACB] text-[#1B6B3A] px-4 py-3 text-sm font-semibold">
                    {{ session('success') }}
                </div>
            </div>
        @endif

        @if($errors->any())
            <div class="max-w-7xl w-full mx-auto px-4 pt-4">
                <div class="rounded-xl bg-red-50 border border-red-200 text-red-700 px-4 py-3 text-sm">
                    <ul class="list-disc pl-5 space-y-1">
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
        <div class="max-w-7xl mx-auto px-4 py-3 text-[11px] text-slate-500 flex flex-col sm:flex-row justify-between gap-2">
            <span><strong>JageSambas</strong> · Sistem Informasi Pendukung Kewaspadaan Banjir Kab. Sambas (bukan pengganti status resmi BPBD).</span>
            <span>Sumber data: BMKG · Groundsource (CC BY 4.0) · Copernicus GLO-30 · ESA WorldCover · HydroRIVERS · BPS/OCHA · OpenStreetMap (ODbL) · NASA POWER · Kemendagri.</span>
        </div>
    </footer>
@endif

@stack('scripts')
</body>
</html>
