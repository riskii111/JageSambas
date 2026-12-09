@extends('layouts.app')

@section('title', 'Kelola Posko Desa — Operator Desa')

@section('content')
<div class="space-y-6 w-full max-w-full">

    <!-- TOP HEADER BAR: PALET OPERATOR DESA (DR. WHITE, COLD BLUE, LAGUNA & DARK KNIGHT) -->
    <header class="bg-white border border-[#E2E8F0] rounded-3xl p-3 md:py-3 md:px-5 shadow-xs flex items-center justify-between gap-3">
        <!-- Sisi Kiri: Judul & Subjudul -->
        <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-2xl bg-[#7DE2DF]/20 text-[#35ACBE] flex items-center justify-center font-black shadow-inner shrink-0 border border-[#7DE2DF]/40">
                <svg class="w-5 h-5 text-[#35ACBE]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                </svg>
            </div>
            <div>
                <h1 class="text-sm md:text-base font-extrabold text-[#1A1D2E] tracking-tight leading-tight">Kelola Posko Evakuasi · Desa {{ $village->name }}</h1>
                <p class="text-[11px] text-slate-500 font-medium leading-none mt-0.5">Kec. {{ $village->district?->name ?? 'Sambas' }} · Pembaruan daya tampung pengungsi dan kesiapsiagaan posko desa</p>
            </div>
        </div>

        <!-- Sisi Kanan: Badge Identitas Operator Desa & Profil Dropdown -->
        @include('components.profile-badge')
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
            <div class="bg-white border border-[#E2E8F0] rounded-3xl p-5 shadow-xs space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-[#E2E8F0]">
                    <div>
                        <h2 class="text-sm font-extrabold text-[#1A1D2E]">Daftar Titik Posko Evakuasi Desa</h2>
                        <p class="text-[11px] text-slate-500">Tercatat {{ $posts->count() }} posko evakuasi di Desa {{ $village->name }}</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full bg-[#7DE2DF]/20 text-[#35ACBE] border border-[#7DE2DF]/40 text-xs font-bold">
                        {{ $posts->where('status', 'aktif')->count() }} Posko Siaga
                    </span>
                </div>

                <div class="space-y-3">
                    @forelse($posts as $post)
                        @php
                            $percentage = $post->capacity > 0 ? min(100, round(($post->occupancy / $post->capacity) * 100)) : 0;
                            $barColor = $percentage >= 90 ? 'bg-red-500' : ($percentage >= 70 ? 'bg-amber-500' : 'bg-emerald-600');
                        @endphp
                        <div class="p-4 rounded-2xl border border-[#E2E8F0] bg-[#F9FAFB] hover:border-[#35ACBE]/50 transition-all space-y-3 shadow-2xs">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <h3 class="font-extrabold text-sm text-[#1A1D2E]">{{ $post->name }}</h3>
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
                                    <span class="font-extrabold text-[#1A1D2E]">{{ $post->occupancy }} / {{ $post->capacity }} Jiwa ({{ $percentage }}%)</span>
                                </div>
                                <div class="w-full h-2.5 bg-[#E2E8F0] rounded-full overflow-hidden">
                                    <div class="h-full {{ $barColor }} rounded-full transition-all duration-300" style="width: {{ $percentage }}%"></div>
                                </div>
                            </div>

                            <!-- Form Pembaruan Cepat Kapasitas & Status -->
                            <form method="POST" action="{{ route('desa.posko.update', $post) }}" class="pt-2.5 border-t border-[#E2E8F0] grid grid-cols-2 sm:grid-cols-4 gap-2 items-end text-[11px]">
                                @csrf
                                @method('PATCH')
                                <div>
                                    <label class="block font-bold text-slate-600 mb-0.5">Terisi</label>
                                    <input type="number" name="occupancy" value="{{ $post->occupancy }}" min="0" required
                                           class="w-full rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-800 focus:ring-2 focus:ring-[#35ACBE] outline-none">
                                </div>
                                <div>
                                    <label class="block font-bold text-slate-600 mb-0.5">Kapasitas</label>
                                    <input type="number" name="capacity" value="{{ $post->capacity }}" min="1" required
                                           class="w-full rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-800 focus:ring-2 focus:ring-[#35ACBE] outline-none">
                                </div>
                                <div>
                                    <label class="block font-bold text-slate-600 mb-0.5">Status</label>
                                    <select name="status" class="w-full rounded-xl border border-slate-300 bg-white px-2 py-1.5 text-xs text-slate-800 focus:ring-2 focus:ring-[#35ACBE] outline-none">
                                        <option value="aktif" @selected($post->status === 'aktif')>Aktif</option>
                                        <option value="penuh" @selected($post->status === 'penuh')>Penuh</option>
                                        <option value="nonaktif" @selected($post->status === 'nonaktif')>Nonaktif</option>
                                    </select>
                                </div>
                                <button type="submit" class="px-3 py-1.5 rounded-xl bg-[#35ACBE] hover:bg-[#1A1D2E] text-white text-xs font-extrabold transition-colors cursor-pointer">
                                    Perbarui
                                </button>
                            </form>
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
            <div class="bg-white border border-[#E2E8F0] rounded-3xl p-5 md:p-6 shadow-xs space-y-4">
                <div class="pb-2 border-b border-[#E2E8F0]">
                    <h2 class="text-sm font-extrabold text-[#1A1D2E]">Tambah / Perbarui Posko Desa</h2>
                    <p class="text-[11px] text-slate-500">Daftarkan gedung fasilitas umum desa sebagai titik evakuasi siaga banjir</p>
                </div>

                <form method="POST" action="{{ route('desa.posko.store') }}" class="space-y-3.5">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Posko / Gedung Evakuasi</label>
                        <input type="text" name="name" required placeholder="Contoh: Gedung Serbaguna Desa {{ $village->name }}" 
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs text-slate-800 placeholder:text-slate-400 focus:ring-2 focus:ring-[#35ACBE] focus:border-[#35ACBE] outline-none">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Latitude GPS</label>
                            <input type="text" name="latitude" value="{{ $village->latitude }}" required 
                                   class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono text-slate-800 focus:ring-2 focus:ring-[#35ACBE] focus:border-[#35ACBE] outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Longitude GPS</label>
                            <input type="text" name="longitude" value="{{ $village->longitude }}" required 
                                   class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono text-slate-800 focus:ring-2 focus:ring-[#35ACBE] focus:border-[#35ACBE] outline-none">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Kapasitas Maksimal (Jiwa)</label>
                            <input type="number" name="capacity" value="150" min="1" required 
                                   class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs text-slate-800 focus:ring-2 focus:ring-[#35ACBE] focus:border-[#35ACBE] outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Jumlah Terisi (Jiwa)</label>
                            <input type="number" name="occupancy" value="0" min="0" required 
                                   class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs text-slate-800 focus:ring-2 focus:ring-[#35ACBE] focus:border-[#35ACBE] outline-none">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Status Kesiapsiagaan Posko</label>
                        <select name="status" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs text-slate-800 bg-white focus:ring-2 focus:ring-[#35ACBE] focus:border-[#35ACBE] outline-none">
                            <option value="aktif">Aktif (Siaga Menampung Warga)</option>
                            <option value="penuh">Penuh (Kapasitas Maksimal Terisi)</option>
                            <option value="nonaktif">Nonaktif (Belum Dibuka)</option>
                        </select>
                    </div>

                    <button type="submit" 
                            class="w-full py-2.5 rounded-xl bg-[#35ACBE] hover:bg-[#1A1D2E] text-white text-xs font-black shadow-sm transition-all cursor-pointer">
                        Simpan Data Posko Desa
                    </button>
                </form>
            </div>
        </div>

    </div>

</div>
@endsection