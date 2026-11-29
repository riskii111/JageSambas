@extends('layouts.app')

@section('title', 'Manajemen Operator Desa — Admin BPBD')

@section('content')
<div class="space-y-5 w-full">

    <!-- 1. TOP HEADER BAR: KONSISTEN DENGAN IDENTITAS VISUAL JAGESAMBAS -->
    <header class="bg-white border border-[#AEC3B0]/40 rounded-3xl p-3 md:py-2.5 md:px-4 shadow-sm flex items-center justify-between gap-2">
        <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-xl bg-[#0F2A1D] text-[#E3EED4] flex items-center justify-center font-extrabold shadow-inner shrink-0">
                <svg class="w-4 h-4 text-[#E3EED4]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                </svg>
            </div>
            <div>
                <h1 class="text-sm md:text-base font-extrabold text-[#0F2A1D] tracking-tight leading-tight">Manajemen Akun Operator Desa</h1>
                <p class="text-[10px] md:text-[11px] text-[#6B9071] font-medium leading-none">Kelola akses, kredensial, dan penugasan operator verifikasi tingkat desa</p>
            </div>
        </div>

        <div class="flex items-center gap-2 pl-2 pr-3 py-1 rounded-xl bg-[#F8FAF9] border border-[#AEC3B0]/60 shrink-0">
            <div class="w-7 h-7 rounded-lg bg-[#0F2A1D] text-[#E3EED4] flex items-center justify-center text-xs font-bold shadow-xs shrink-0">
                <span>{{ strtoupper(substr(auth()->user()->name ?? 'AD', 0, 2)) }}</span>
            </div>
            <div class="text-left hidden sm:block">
                <p class="text-xs font-extrabold text-[#0F2A1D] leading-tight">{{ auth()->user()->name }}</p>
                <span class="text-[8px] uppercase font-bold text-red-700 tracking-wider">ADMINISTRATOR · BPBD KAB. SAMBAS</span>
            </div>
        </div>
    </header>

    @if(session('success'))
        <div class="p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold flex items-center gap-2 shadow-xs">
            <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
            </svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div class="p-3.5 rounded-2xl bg-red-50 border border-red-200 text-red-800 text-xs font-bold space-y-1 shadow-xs">
            @foreach($errors->all() as $err)
                <p>• {{ $err }}</p>
            @endforeach
        </div>
    @endif

    <!-- 2. TATA LETAK 2 KOLOM (grid-cols-12, gap-6) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        
        <!-- KOLOM KIRI (lg:col-span-7): DAFTAR OPERATOR DESA -->
        <div class="lg:col-span-7 space-y-4">
            <div class="bg-white border border-[#AEC3B0]/40 rounded-3xl p-5 shadow-xs space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <div>
                        <h2 class="text-sm font-extrabold text-[#0F2A1D]">Daftar Operator Desa Terdaftar</h2>
                        <p class="text-[11px] text-slate-500">Total {{ $operators->count() }} operator aktif di Kabupaten Sambas</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full bg-[#E3EED4] text-[#0F2A1D] text-xs font-bold border border-[#AEC3B0]/40">
                        {{ $operators->where('is_active', true)->count() }} Akun Aktif
                    </span>
                </div>

                <div class="space-y-3 max-h-[calc(100vh-250px)] overflow-y-auto pr-1">
                    @forelse($operators as $op)
                        <div class="p-4 rounded-2xl border border-slate-200 bg-[#F8FAF9] hover:border-[#1B6B3A]/40 transition-all flex items-center justify-between gap-3 shadow-2xs">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl bg-[#E3EED4] text-[#0F2A1D] flex items-center justify-center font-extrabold text-sm border border-[#AEC3B0]/60 shrink-0">
                                    {{ strtoupper(substr($op->name, 0, 2)) }}
                                </div>
                                <div>
                                    <h3 class="font-extrabold text-sm text-[#0F2A1D]">{{ $op->name }}</h3>
                                    <p class="text-xs text-slate-600 font-medium">{{ $op->email }} · {{ $op->phone ?? 'Tidak ada No. HP' }}</p>
                                    <p class="text-[10px] text-[#1B6B3A] font-bold mt-0.5">
                                        📍 Penugasan: Desa {{ $op->village?->name }} (Kec. {{ $op->village?->district?->name }})
                                    </p>
                                </div>
                            </div>
                            <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider {{ $op->is_active ? 'bg-emerald-100 text-emerald-800 border border-emerald-300' : 'bg-slate-200 text-slate-600' }}">
                                {{ $op->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </div>
                    @empty
                        <div class="p-8 text-center text-slate-400 text-xs">
                            Belum ada akun operator desa. Silakan tambahkan pada form di sisi kanan.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- KOLOM KANAN (lg:col-span-5): FORM BUAT AKUN OPERATOR -->
        <div class="lg:col-span-5 lg:sticky lg:top-4">
            <div class="bg-white border border-[#AEC3B0]/40 rounded-3xl p-5 md:p-6 shadow-xs space-y-4">
                <div class="pb-2 border-b border-slate-100">
                    <h2 class="text-sm font-extrabold text-[#0F2A1D]">Tambah Akun Operator Desa</h2>
                    <p class="text-[11px] text-slate-500">Berikan akses verifikasi khusus untuk perangkat desa setempat</p>
                </div>

                <form method="POST" action="{{ route('bpbd.operator.store') }}" class="space-y-3.5">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Petugas Operator</label>
                        <input type="text" name="name" required placeholder="Contoh: Hendra Saputra" 
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs text-slate-800 placeholder:text-slate-400 focus:ring-2 focus:ring-[#1B6B3A] outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Email Resmi / Login</label>
                        <input type="email" name="email" required placeholder="operator.tebas@jagesambas.id" 
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs text-slate-800 placeholder:text-slate-400 focus:ring-2 focus:ring-[#1B6B3A] outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">No. WhatsApp / HP Petugas</label>
                        <input type="text" name="phone" placeholder="0812xxxxxxxx" 
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs text-slate-800 placeholder:text-slate-400 focus:ring-2 focus:ring-[#1B6B3A] outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Desa Wilayah Tugas</label>
                        <select name="village_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs text-slate-800 bg-white focus:ring-2 focus:ring-[#1B6B3A] outline-none">
                            @foreach($villages as $v)
                                <option value="{{ $v->id }}">Desa {{ $v->name }} (Kec. {{ $v->district?->name }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Kata Sandi Awal</label>
                        <input type="password" name="password" required placeholder="Minimal 8 karakter" 
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs text-slate-800 focus:ring-2 focus:ring-[#1B6B3A] outline-none">
                    </div>

                    <button type="submit" 
                            class="w-full py-2.5 rounded-xl bg-[#0F2A1D] hover:bg-[#375534] text-[#E3EED4] text-xs font-black shadow-sm transition-all cursor-pointer">
                        Buat Akun Operator Desa
                    </button>
                </form>
            </div>
        </div>

    </div>

</div>
@endsection
