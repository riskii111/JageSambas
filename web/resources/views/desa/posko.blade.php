@extends('layouts.app')

@section('title', 'Kelola Posko Desa — Operator Desa')

@section('content')
<div class="space-y-6 w-full max-w-full">

    <!-- TOP HEADER BAR: PALET OPERATOR DESA (MIST, PLUM & WINE) -->
    <header class="bg-white border border-[#E4E4EC] rounded-3xl p-3 md:py-3 md:px-5 shadow-xs flex items-center justify-between gap-3">
        <!-- Sisi Kiri: Judul & Subjudul -->
        <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-2xl bg-[#E4E4EC] text-[#642444] flex items-center justify-center font-black shadow-inner shrink-0 border border-[#E4E4EC]">
                <svg class="w-5 h-5 text-[#642444]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                </svg>
            </div>
            <div>
                <h1 class="text-sm md:text-base font-extrabold text-[#0C0C14] tracking-tight leading-tight">Kelola Posko Evakuasi · Desa {{ $village->name }}</h1>
                <p class="text-[11px] text-slate-500 font-medium leading-none mt-0.5">Kec. {{ $village->district?->name ?? 'Sambas' }} · Pembaruan daya tampung pengungsi dan kesiapsiagaan posko desa</p>
            </div>
        </div>

        <!-- Sisi Kanan: Badge Identitas Operator Desa -->
        <div class="flex items-center gap-2.5 pl-2.5 pr-3.5 py-1.5 rounded-2xl bg-[#F4F4F8] border border-[#E4E4EC] shrink-0">
            <div class="w-7 h-7 rounded-xl bg-[#642444] text-white flex items-center justify-center text-xs font-black shadow-xs shrink-0">
                <span>{{ strtoupper(substr(auth()->user()->name ?? 'OP', 0, 2)) }}</span>
            </div>
            <div class="text-left hidden sm:block">
                <p class="text-xs font-black text-[#0C0C14] leading-tight">{{ auth()->user()->name }}</p>
                <span class="text-[9px] uppercase font-extrabold text-[#642444] tracking-wider">OPERATOR DESA · {{ $village->name }}</span>
            </div>
        </div>
    </header>

    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs font-bold flex items-center gap-2.5 shadow-xs">
            <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
            </svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <!-- TATA LETAK 2 KOLOM (grid-cols-12, gap-6) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        
        <!-- KOLOM KIRI (lg:col-span-7): DAFTAR POSKO DESA SAAT INI -->
        <div class="lg:col-span-7 space-y-4">
            <div class="bg-white border border-[#E4E4EC] rounded-3xl p-5 shadow-xs space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-[#E4E4EC]">
                    <div>
                        <h2 class="text-sm font-extrabold text-[#0C0C14]">Daftar Titik Posko Evakuasi Desa</h2>
                        <p class="text-[11px] text-slate-500">Tercatat {{ $posts->count() }} posko evakuasi di Desa {{ $village->name }}</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full bg-[#E4E4EC] text-[#0C0C14] text-xs font-bold">
                        {{ $posts->where('status', 'aktif')->count() }} Posko Siaga
                    </span>
                </div>

                <div class="space-y-3">
                    @forelse($posts as $post)
                        @php
                            $percentage = $post->capacity > 0 ? min(100, round(($post->occupancy / $post->capacity) * 100)) : 0;
                            $barColor = $percentage >= 90 ? 'bg-red-500' : ($percentage >= 70 ? 'bg-amber-500' : 'bg-emerald-600');
                        @endphp
                        <div class="p-4 rounded-2xl border border-[#E4E4EC] bg-[#F4F4F8]/60 hover:border-[#642444]/40 transition-all space-y-3 shadow-2xs">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <h3 class="font-extrabold text-sm text-[#0C0C14]">{{ $post->name }}</h3>
                                    <p class="text-[11px] text-slate-500 font-mono mt-0.5">GPS: {{ $post->latitude }}, {{ $post->longitude }}</p>
                                </div>
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider {{ $post->status === 'aktif' ? 'bg-emerald-100 text-emerald-800 border border-emerald-300' : ($post->status === 'penuh' ? 'bg-red-100 text-red-800 border border-red-300' : 'bg-slate-100 text-slate-700') }}">
                                    {{ $post->status }}
                                </span>
                            </div>

                            <!-- Kapasitas & Progress Bar Pengungsi -->
                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="font-semibold text-slate-600">Daya Tampung Pengungsi:</span>
                                    <span class="font-extrabold text-[#0C0C14]">{{ $post->occupancy }} / {{ $post->capacity }} Jiwa ({{ $percentage }}%)</span>
                                </div>
                                <div class="w-full h-2.5 bg-[#E4E4EC] rounded-full overflow-hidden">
                                    <div class="h-full {{ $barColor }} rounded-full transition-all duration-300" style="width: {{ $percentage }}%"></div>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="p-8 text-center text-slate-400 text-xs">
                            Belum ada posko evakuasi yang didaftarkan untuk Desa {{ $village->name }}. Silakan tambahkan pada form di sisi kanan.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- KOLOM KANAN (lg:col-span-5): FORM TAMBAH / UPDATE POSKO DESA -->
        <div class="lg:col-span-5 lg:sticky lg:top-4">
            <div class="bg-white border border-[#E4E4EC] rounded-3xl p-5 md:p-6 shadow-xs space-y-4">
                <div class="pb-2 border-b border-[#E4E4EC]">
                    <h2 class="text-sm font-extrabold text-[#0C0C14]">Tambah / Perbarui Posko Desa</h2>
                    <p class="text-[11px] text-slate-500">Daftarkan gedung fasilitas umum desa sebagai titik evakuasi siaga banjir</p>
                </div>

                <form method="POST" action="{{ route('desa.posko.store') }}" class="space-y-3.5">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Posko / Gedung Evakuasi</label>
                        <input type="text" name="name" required placeholder="Contoh: Gedung Serbaguna Desa {{ $village->name }}" 
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs text-slate-800 placeholder:text-slate-400 focus:ring-2 focus:ring-[#642444] focus:border-[#642444] outline-none">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Latitude GPS</label>
                            <input type="text" name="latitude" value="{{ $village->latitude }}" required 
                                   class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono text-slate-800 focus:ring-2 focus:ring-[#642444] focus:border-[#642444] outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Longitude GPS</label>
                            <input type="text" name="longitude" value="{{ $village->longitude }}" required 
                                   class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono text-slate-800 focus:ring-2 focus:ring-[#642444] focus:border-[#642444] outline-none">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Kapasitas Maksimal (Jiwa)</label>
                            <input type="number" name="capacity" value="150" min="1" required 
                                   class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs text-slate-800 focus:ring-2 focus:ring-[#642444] focus:border-[#642444] outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Jumlah Terisi (Jiwa)</label>
                            <input type="number" name="occupancy" value="0" min="0" required 
                                   class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs text-slate-800 focus:ring-2 focus:ring-[#642444] focus:border-[#642444] outline-none">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Status Kesiapsiagaan Posko</label>
                        <select name="status" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs text-slate-800 bg-white focus:ring-2 focus:ring-[#642444] focus:border-[#642444] outline-none">
                            <option value="aktif">Aktif (Siaga Menampung Warga)</option>
                            <option value="penuh">Penuh (Kapasitas Maksimal Terisi)</option>
                            <option value="nonaktif">Nonaktif (Belum Dibuka)</option>
                        </select>
                    </div>

                    <button type="submit" 
                            class="w-full py-2.5 rounded-xl bg-[#642444] hover:bg-[#44142C] text-white text-xs font-black shadow-sm transition-all cursor-pointer">
                        Simpan Data Posko Desa
                    </button>
                </form>
            </div>
        </div>

    </div>

</div>
@endsection