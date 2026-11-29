@extends('layouts.app')

@section('title', 'Data Posko & Wilayah — Admin BPBD Sambas')

@section('content')
<div class="space-y-5 w-full">

    <!-- 1. TOP HEADER BAR: KONSISTEN DENGAN IDENTITAS VISUAL JAGESAMBAS -->
    <header class="bg-white border border-[#AEC3B0]/40 rounded-3xl p-3 md:py-2.5 md:px-4 shadow-sm flex items-center justify-between gap-2">
        <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-xl bg-[#0F2A1D] text-[#E3EED4] flex items-center justify-center font-extrabold shadow-inner shrink-0">
                <svg class="w-4 h-4 text-[#E3EED4]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                </svg>
            </div>
            <div>
                <h1 class="text-sm md:text-base font-extrabold text-[#0F2A1D] tracking-tight leading-tight">Data Posko Evakuasi &amp; Wilayah Kabupaten Sambas</h1>
                <p class="text-[10px] md:text-[11px] text-[#6B9071] font-medium leading-none">Pengelolaan titik kumpul aman dan daya tampung pengungsi lintas kecamatan</p>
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

    <!-- 2. TATA LETAK 2 KOLOM (grid-cols-12, gap-6) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        
        <!-- KOLOM KIRI (lg:col-span-7): DAFTAR POSKO EVAKUASI SE-KABUPATEN -->
        <div class="lg:col-span-7 space-y-4">
            <div class="bg-white border border-[#AEC3B0]/40 rounded-3xl p-5 shadow-xs space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <div>
                        <h2 class="text-sm font-extrabold text-[#0F2A1D]">Daftar Titik Posko Evakuasi</h2>
                        <p class="text-[11px] text-slate-500">Total {{ $posts->count() }} posko terdaftar di seluruh kecamatan</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full bg-[#E3EED4] text-[#0F2A1D] text-xs font-bold border border-[#AEC3B0]/40">
                        {{ $posts->where('status', 'aktif')->count() }} Posko Siaga Aktif
                    </span>
                </div>

                <div class="space-y-3 max-h-[calc(100vh-250px)] overflow-y-auto pr-1">
                    @forelse($posts as $post)
                        @php
                            $percentage = $post->capacity > 0 ? min(100, round(($post->occupancy / $post->capacity) * 100)) : 0;
                            $barColor = $percentage >= 90 ? 'bg-red-500' : ($percentage >= 70 ? 'bg-amber-500' : 'bg-emerald-600');
                        @endphp
                        <div class="p-4 rounded-2xl border border-slate-200 bg-[#F8FAF9] hover:border-[#1B6B3A]/40 transition-all space-y-3 shadow-2xs">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <h3 class="font-extrabold text-sm text-[#0F2A1D]">{{ $post->name }}</h3>
                                    <p class="text-xs text-slate-600">
                                        Desa {{ $post->village?->name }} · Kec. {{ $post->village?->district?->name }}
                                    </p>
                                    <p class="text-[10px] text-slate-400 font-mono mt-0.5">GPS: {{ $post->latitude }}, {{ $post->longitude }}</p>
                                </div>
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider {{ $post->status === 'aktif' ? 'bg-emerald-100 text-emerald-800 border border-emerald-300' : ($post->status === 'penuh' ? 'bg-red-100 text-red-800 border border-red-300' : 'bg-slate-100 text-slate-700') }}">
                                    {{ $post->status }}
                                </span>
                            </div>

                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="font-semibold text-slate-600">Kapasitas Pengungsi:</span>
                                    <span class="font-extrabold text-[#0F2A1D]">{{ $post->occupancy }} / {{ $post->capacity }} Jiwa ({{ $percentage }}%)</span>
                                </div>
                                <div class="w-full h-2.5 bg-slate-200 rounded-full overflow-hidden">
                                    <div class="h-full {{ $barColor }} rounded-full transition-all duration-300" style="width: {{ $percentage }}%"></div>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="p-8 text-center text-slate-400 text-xs">
                            Belum ada posko evakuasi yang didaftarkan. Silakan gunakan form di sisi kanan.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- KOLOM KANAN (lg:col-span-5): FORM TAMBAH POSKO OLEH ADMIN -->
        <div class="lg:col-span-5 lg:sticky lg:top-4">
            <div class="bg-white border border-[#AEC3B0]/40 rounded-3xl p-5 md:p-6 shadow-xs space-y-4">
                <div class="pb-2 border-b border-slate-100">
                    <h2 class="text-sm font-extrabold text-[#0F2A1D]">Tambah Titik Posko Evakuasi</h2>
                    <p class="text-[11px] text-slate-500">Daftarkan gedung fasilitas umum sebagai posko evakuasi kabupaten</p>
                </div>

                <form method="POST" action="{{ route('bpbd.posko.store') }}" class="space-y-3.5">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Pilih Desa / Wilayah Penugasan</label>
                        <select name="village_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs bg-white text-slate-800 focus:ring-2 focus:ring-[#1B6B3A] outline-none">
                            <option value="">-- Pilih Desa --</option>
                            @foreach($districts as $dist)
                                <optgroup label="Kecamatan {{ $dist->name }}">
                                    @foreach($dist->villages as $vil)
                                        <option value="{{ $vil->id }}">Desa {{ $vil->name }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Posko Evakuasi</label>
                        <input type="text" name="name" required placeholder="Contoh: Gedung Serbaguna Kantor Camat Sambas" 
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs text-slate-800 placeholder:text-slate-400 focus:ring-2 focus:ring-[#1B6B3A] outline-none">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Latitude GPS</label>
                            <input type="text" name="latitude" value="1.3620" required 
                                   class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono text-slate-800 focus:ring-2 focus:ring-[#1B6B3A] outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Longitude GPS</label>
                            <input type="text" name="longitude" value="109.3050" required 
                                   class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono text-slate-800 focus:ring-2 focus:ring-[#1B6B3A] outline-none">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Kapasitas Maksimal</label>
                            <input type="number" name="capacity" value="200" min="1" required 
                                   class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs text-slate-800 focus:ring-2 focus:ring-[#1B6B3A] outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Jumlah Terisi</label>
                            <input type="number" name="occupancy" value="0" min="0" required 
                                   class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs text-slate-800 focus:ring-2 focus:ring-[#1B6B3A] outline-none">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Status Kesiapsiagaan Posko</label>
                        <select name="status" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs text-slate-800 bg-white focus:ring-2 focus:ring-[#1B6B3A] outline-none">
                            <option value="aktif">Aktif (Siaga)</option>
                            <option value="penuh">Penuh</option>
                            <option value="nonaktif">Nonaktif</option>
                        </select>
                    </div>

                    <button type="submit" 
                            class="w-full py-2.5 rounded-xl bg-[#0F2A1D] hover:bg-[#375534] text-[#E3EED4] text-xs font-black shadow-sm transition-all cursor-pointer">
                        Simpan Posko Evakuasi
                    </button>
                </form>
            </div>
        </div>

    </div>

</div>
@endsection