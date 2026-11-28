<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="{{ asset('images/logo-jagesambas.png') }}">
    <title>@yield('title', 'JageSambas — Kewaspadaan Banjir Kab. Sambas')</title>
    <script src="https://cdn.tailwindcss.com"></script>
    @stack('head')
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen flex flex-col">
    <header class="bg-white border-b border-slate-200 sticky top-0 z-30">
        <div class="max-w-7xl mx-auto px-4 h-16 flex items-center justify-between gap-3">
            <a href="{{ route('public.map') }}" class="flex items-center gap-2.5 font-extrabold text-lg text-[#042F4F]">
                <img src="{{ asset('images/logo-jagesambas.png') }}" alt="Logo JageSambas" class="w-10 h-10 object-contain rounded-lg">
                <div class="leading-tight">
                    <span class="block tracking-tight">JageSambas</span>
                    <span class="hidden sm:block text-[10px] font-semibold text-slate-500">WebGIS Kewaspadaan Banjir</span>
                </div>
            </a>

            <nav class="hidden md:flex items-center gap-5 text-sm font-semibold text-slate-600">
                <a href="{{ route('public.map') }}" class="hover:text-[#1B6B3A]">Peta Publik</a>
                @auth
                    @if(auth()->user()->isWarga())
                        <a href="{{ route('warga.lapor') }}" class="hover:text-[#1B6B3A]">Lapor Banjir</a>
                        <a href="{{ route('warga.laporan-saya') }}" class="hover:text-[#1B6B3A]">Laporan Saya</a>
                    @elseif(auth()->user()->isOperatorDesa())
                        <a href="{{ route('desa.dashboard') }}" class="hover:text-[#1B6B3A]">Ringkasan Desa</a>
                        <a href="{{ route('desa.verifikasi') }}" class="hover:text-[#1B6B3A]">Antrean Verifikasi</a>
                        <a href="{{ route('desa.posko') }}" class="hover:text-[#1B6B3A]">Posko & Evakuasi</a>
                    @elseif(auth()->user()->isAdminBpbd())
                        <a href="{{ route('bpbd.dashboard') }}" class="hover:text-[#1B6B3A]">Peta Komando</a>
                        <a href="{{ route('bpbd.laporan') }}" class="hover:text-[#1B6B3A]">Semua Laporan</a>
                        <a href="{{ route('bpbd.model-ai') }}" class="hover:text-[#1B6B3A]">Analisis AI & Model</a>
                        <a href="{{ route('bpbd.operator') }}" class="hover:text-[#1B6B3A]">Operator Desa</a>
                        <a href="{{ route('bpbd.audit-log') }}" class="hover:text-[#1B6B3A]">Audit Log</a>
                    @endif
                @endauth
            </nav>

            <div class="flex items-center gap-2">
                @auth
                    <span class="hidden sm:inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-[#E4F0E7] text-[#1B6B3A]">
                        {{ auth()->user()->name }} · {{ strtoupper(str_replace('_', ' ', auth()->user()->role)) }}
                    </span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="px-3.5 py-2 rounded-lg border border-slate-300 text-xs font-bold text-slate-700 hover:bg-slate-100">
                            Keluar
                        </button>
                    </form>
                @else
                    <a href="{{ route('register') }}" class="hidden sm:inline-flex px-3.5 py-2 rounded-lg border border-slate-300 text-xs font-bold text-slate-700 hover:bg-slate-100">
                        Daftar Warga
                    </a>
                    <a href="{{ route('login') }}" class="px-4 py-2 rounded-lg bg-[#1B6B3A] text-white text-xs font-bold hover:bg-[#14532D]">
                        Masuk
                    </a>
                @endauth
            </div>
        </div>

        @auth
        <div class="md:hidden border-t border-slate-100 px-3 py-2 flex gap-2 overflow-x-auto text-xs font-semibold">
            <a href="{{ route('public.map') }}" class="px-3 py-1.5 rounded-full bg-slate-100 text-slate-700 whitespace-nowrap">Peta Publik</a>
            @if(auth()->user()->isWarga())
                <a href="{{ route('warga.lapor') }}" class="px-3 py-1.5 rounded-full bg-[#1B6B3A] text-white whitespace-nowrap">+ Lapor Banjir</a>
                <a href="{{ route('warga.laporan-saya') }}" class="px-3 py-1.5 rounded-full bg-slate-100 text-slate-700 whitespace-nowrap">Laporan Saya</a>
            @elseif(auth()->user()->isOperatorDesa())
                <a href="{{ route('desa.dashboard') }}" class="px-3 py-1.5 rounded-full bg-slate-100 text-slate-700 whitespace-nowrap">Dashboard Desa</a>
                <a href="{{ route('desa.verifikasi') }}" class="px-3 py-1.5 rounded-full bg-slate-100 text-slate-700 whitespace-nowrap">Verifikasi</a>
                <a href="{{ route('desa.posko') }}" class="px-3 py-1.5 rounded-full bg-slate-100 text-slate-700 whitespace-nowrap">Posko</a>
            @elseif(auth()->user()->isAdminBpbd())
                <a href="{{ route('bpbd.dashboard') }}" class="px-3 py-1.5 rounded-full bg-slate-100 text-slate-700 whitespace-nowrap">Komando BPBD</a>
                <a href="{{ route('bpbd.laporan') }}" class="px-3 py-1.5 rounded-full bg-slate-100 text-slate-700 whitespace-nowrap">Laporan</a>
                <a href="{{ route('bpbd.model-ai') }}" class="px-3 py-1.5 rounded-full bg-slate-100 text-slate-700 whitespace-nowrap">Model AI</a>
                <a href="{{ route('bpbd.audit-log') }}" class="px-3 py-1.5 rounded-full bg-slate-100 text-slate-700 whitespace-nowrap">Audit Log</a>
            @endif
        </div>
        @endauth
    </header>

    <main class="flex-1">
        @if(session('success'))
            <div class="max-w-7xl mx-auto px-4 pt-4">
                <div class="rounded-xl bg-[#E4F0E7] border border-[#C6DACB] text-[#1B6B3A] px-4 py-3 text-sm font-semibold">
                    {{ session('success') }}
                </div>
            </div>
        @endif

        @if($errors->any())
            <div class="max-w-7xl mx-auto px-4 pt-4">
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

    <footer class="bg-white border-t border-slate-200 mt-8">
        <div class="max-w-7xl mx-auto px-4 py-4 text-[11px] text-slate-500 flex flex-col sm:flex-row justify-between gap-2">
            <span><strong>JageSambas</strong> · Sistem Informasi Pendukung Kewaspadaan Banjir Kab. Sambas (bukan pengganti status resmi BPBD).</span>
            <span>Sumber data: BMKG · Groundsource (CC BY 4.0) · Copernicus GLO-30 · ESA WorldCover · HydroRIVERS · BPS/OCHA · OpenStreetMap (ODbL) · NASA POWER · Kemendagri.</span>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
