@extends('layouts.app')

@section('title', 'Manajemen Operator Desa — Admin BPBD')

@section('content')
<div class="space-y-5 w-full">

    <!-- 1. TOP HEADER BAR: KONSISTEN DENGAN IDENTITAS VISUAL JAGESAMBAS -->
    <header class="bg-white border border-[#C2CCDF] rounded-3xl p-3 md:py-2.5 md:px-4 shadow-sm flex items-center justify-between gap-2">
        <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-xl bg-[#1F2C5D] text-white flex items-center justify-center font-extrabold shadow-inner shrink-0 border border-[#3A539F]/40">
                <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                </svg>
            </div>
            <div>
                <h1 class="text-sm md:text-base font-extrabold text-[#1F2C5D] tracking-tight leading-tight">Manajemen Akun Operator Desa</h1>
                <p class="text-[10px] md:text-[11px] text-[#829FB6] font-medium leading-none">Kelola akses, kredensial, dan penugasan operator verifikasi tingkat desa</p>
            </div>
        </div>

        @include('components.profile-badge')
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
            <div class="bg-white border border-[#C2CCDF] rounded-3xl p-5 shadow-xs space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-[#EEF2F8]">
                    <div>
                        <h2 class="text-sm font-extrabold text-[#1F2C5D]">Daftar Operator Desa Terdaftar</h2>
                        <p class="text-[11px] text-[#829FB6]">Total {{ $operators->count() }} operator aktif di Kabupaten Sambas</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full bg-[#EEF2F8] text-[#3A539F] text-xs font-bold border border-[#C2CCDF]">
                        {{ $operators->where('is_active', true)->count() }} Akun Aktif
                    </span>
                </div>

                <div class="space-y-3 max-h-[calc(100vh-250px)] overflow-y-auto pr-1">
                    @forelse($operators as $op)
                        <div class="p-4 rounded-2xl border border-[#C2CCDF]/80 bg-[#F7F9FC] hover:border-[#3A539F]/60 hover:bg-white transition-all flex items-center justify-between gap-3 shadow-2xs">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl bg-[#EEF2F8] text-[#1F2C5D] flex items-center justify-center font-extrabold text-sm border border-[#C2CCDF] shrink-0">
                                    {{ strtoupper(substr($op->name, 0, 2)) }}
                                </div>
                                <div>
                                    <h3 class="font-extrabold text-sm text-[#1F2C5D]">{{ $op->name }}</h3>
                                    <p class="text-xs text-slate-600 font-medium">{{ $op->email }} · {{ $op->phone ?? 'Tidak ada No. HP' }}</p>
                                    <p class="text-[10px] text-[#3A539F] font-bold mt-0.5 flex items-center gap-1">
                                        <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        </svg>
                                        <span>Penugasan: Desa {{ $op->village?->name }} (Kec. {{ $op->village?->district?->name }})</span>
                                    </p>
                                </div>
                            </div>
                            <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider {{ $op->is_active ? 'bg-emerald-100 text-emerald-800 border border-emerald-300' : 'bg-[#EEF2F8] text-[#829FB6] border border-[#C2CCDF]' }}">
                                {{ $op->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </div>
                    @empty
                        <div class="p-8 text-center text-[#829FB6] text-xs">
                            Belum ada akun operator desa. Silakan tambahkan pada form di sisi kanan.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- KOLOM KANAN (lg:col-span-5): FORM BUAT AKUN OPERATOR -->
        <div class="lg:col-span-5 lg:sticky lg:top-4">
            <div class="bg-white border border-[#C2CCDF] rounded-3xl p-5 md:p-6 shadow-xs space-y-4">
                <div class="pb-2 border-b border-[#EEF2F8]">
                    <h2 class="text-sm font-extrabold text-[#1F2C5D]">Tambah Akun Operator Desa</h2>
                    <p class="text-[11px] text-[#829FB6]">Berikan akses verifikasi khusus untuk perangkat desa setempat</p>
                </div>

                <form method="POST" action="{{ route('bpbd.operator.store') }}" class="space-y-3.5">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-[#1F2C5D] mb-1">Nama Petugas Operator</label>
                        <input type="text" name="name" required placeholder="Contoh: Hendra Saputra" 
                               class="w-full rounded-xl border border-[#C2CCDF] px-3 py-2 text-xs text-[#1F2C5D] placeholder:text-[#829FB6] focus:ring-2 focus:ring-[#3A539F] outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#1F2C5D] mb-1">Email Resmi / Login</label>
                        <input type="email" name="email" required placeholder="operator.tebas@jagesambas.id" 
                               class="w-full rounded-xl border border-[#C2CCDF] px-3 py-2 text-xs text-[#1F2C5D] placeholder:text-[#829FB6] focus:ring-2 focus:ring-[#3A539F] outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#1F2C5D] mb-1">No. WhatsApp / HP Petugas</label>
                        <input type="text" name="phone" placeholder="0812xxxxxxxx" 
                               class="w-full rounded-xl border border-[#C2CCDF] px-3 py-2 text-xs text-[#1F2C5D] placeholder:text-[#829FB6] focus:ring-2 focus:ring-[#3A539F] outline-none">
                    </div>

                    <div>
                        <label for="bpbd-op-village_search" class="block text-xs font-bold text-[#1F2C5D] mb-1">Desa Wilayah Tugas (Kab. Sambas)</label>
                        @include('components.village-search', [
                            'id' => 'bpbd-op-village',
                            'name' => 'village_id',
                            'villages' => $villages,
                            'selected' => old('village_id'),
                            'required' => true,
                            'theme' => 'bpbd',
                            'placeholder' => 'Cari desa tugas di Kab. Sambas...',
                        ])
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#1F2C5D] mb-1">Kata Sandi Awal</label>
                        <input type="password" name="password" required placeholder="Minimal 8 karakter" 
                               class="w-full rounded-xl border border-[#C2CCDF] px-3 py-2 text-xs text-[#1F2C5D] placeholder:text-[#829FB6] focus:ring-2 focus:ring-[#3A539F] outline-none">
                    </div>

                    <button type="submit" 
                            class="w-full py-2.5 rounded-xl bg-[#3A539F] hover:bg-[#1F2C5D] text-white text-xs font-black shadow-sm transition-all cursor-pointer">
                        Buat Akun Operator Desa
                    </button>
                </form>
            </div>
        </div>

    </div>

</div>
@endsection
