@extends('layouts.app')

@section('title', 'Kelola Posko Desa — Operator Desa')

@section('content')
<div class="space-y-6 w-full max-w-full">

    <header class="bg-white border border-[#E2E8F0] rounded-3xl p-3 md:py-3 md:px-5 shadow-xs flex items-center justify-between gap-3">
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

        @include('components.profile-badge')
    </header>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">

        <!-- KOLOM KIRI: DAFTAR POSKO DESA -->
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
                            $facilities = is_array($post->facilities_json) ? $post->facilities_json : [];
                        @endphp
                        <div class="p-4 rounded-2xl border border-[#E2E8F0] bg-[#F9FAFB] hover:border-[#35ACBE]/50 transition-all space-y-3 shadow-2xs">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <h3 class="font-extrabold text-sm text-[#1A1D2E]">{{ $post->name }}</h3>
                                    @if($post->address)
                                        <p class="text-xs text-slate-600 mt-0.5">{{ $post->address }}</p>
                                    @endif
                                    <p class="text-[11px] text-slate-500 font-mono mt-0.5">
                                        GPS: {{ $post->latitude }}, {{ $post->longitude }}
                                        @if($post->phone)
                                            · Telp: {{ $post->phone }}
                                        @endif
                                    </p>
                                </div>
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider {{ $post->status === 'aktif' ? 'bg-emerald-100 text-emerald-800 border border-emerald-300' : ($post->status === 'penuh' ? 'bg-red-100 text-red-800 border border-red-300' : 'bg-slate-100 text-slate-700') }}">
                                    {{ $post->status }}
                                </span>
                            </div>

                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="font-semibold text-slate-600">Daya Tampung Pengungsi:</span>
                                    <span class="font-extrabold text-[#1A1D2E]">{{ $post->occupancy }} / {{ $post->capacity }} Jiwa ({{ $percentage }}%)</span>
                                </div>
                                <div class="w-full h-2.5 bg-[#E2E8F0] rounded-full overflow-hidden">
                                    <div class="h-full {{ $barColor }} rounded-full transition-all duration-300" style="width: {{ $percentage }}%"></div>
                                </div>
                            </div>

                            @if(count($facilities) > 0)
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach($facilities as $fac)
                                        <span class="px-2 py-0.5 rounded-lg bg-white border border-[#E2E8F0] text-[10px] font-bold text-[#1A1D2E]">✓ {{ $fac }}</span>
                                    @endforeach
                                </div>
                            @endif

                            <div class="pt-2 border-t border-[#E2E8F0] flex flex-wrap items-center justify-between gap-2">
                                <button type="button" onclick="document.getElementById('edit-posko-{{ $post->id }}').classList.toggle('hidden')"
                                        class="px-3 py-1.5 rounded-xl bg-white border border-slate-300 hover:border-[#35ACBE] text-xs font-bold text-[#1A1D2E] transition-all cursor-pointer">
                                    Edit Posko
                                </button>
                                <form method="POST" action="{{ route('desa.posko.destroy', $post) }}" onsubmit="return confirm('Hapus posko {{ addslashes($post->name) }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-3 py-1.5 rounded-xl bg-red-50 hover:bg-red-100 border border-red-200 text-red-700 text-xs font-bold transition-all cursor-pointer">
                                        Hapus
                                    </button>
                                </form>
                            </div>

                            <form id="edit-posko-{{ $post->id }}" method="POST" action="{{ route('desa.posko.update', $post) }}" class="hidden pt-3 border-t border-[#E2E8F0] space-y-3 bg-white p-3 rounded-2xl">
                                @csrf
                                @method('PATCH')
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                    <div>
                                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Nama Posko</label>
                                        <input type="text" name="name" value="{{ $post->name }}" required class="w-full rounded-xl border border-slate-300 px-2.5 py-1.5 text-xs">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-bold text-slate-700 mb-1">No. Kontak Posko</label>
                                        <input type="text" name="phone" value="{{ $post->phone }}" class="w-full rounded-xl border border-slate-300 px-2.5 py-1.5 text-xs">
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Alamat Posko</label>
                                    <input type="text" name="address" value="{{ $post->address }}" class="w-full rounded-xl border border-slate-300 px-2.5 py-1.5 text-xs">
                                </div>
                                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                                    <div>
                                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Lat</label>
                                        <input type="text" name="latitude" value="{{ $post->latitude }}" required class="w-full rounded-xl border border-slate-300 px-2.5 py-1.5 text-xs font-mono">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Lng</label>
                                        <input type="text" name="longitude" value="{{ $post->longitude }}" required class="w-full rounded-xl border border-slate-300 px-2.5 py-1.5 text-xs font-mono">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Kapasitas</label>
                                        <input type="number" name="capacity" value="{{ $post->capacity }}" min="1" required class="w-full rounded-xl border border-slate-300 px-2.5 py-1.5 text-xs">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Terisi</label>
                                        <input type="number" name="occupancy" value="{{ $post->occupancy }}" min="0" required class="w-full rounded-xl border border-slate-300 px-2.5 py-1.5 text-xs">
                                    </div>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                    <div>
                                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Status</label>
                                        <select name="status" class="w-full rounded-xl border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                                            <option value="aktif" @selected($post->status === 'aktif')>Aktif</option>
                                            <option value="penuh" @selected($post->status === 'penuh')>Penuh</option>
                                            <option value="nonaktif" @selected($post->status === 'nonaktif')>Nonaktif</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Fasilitas (pisahkan koma)</label>
                                        <input type="text" name="facilities" value="{{ implode(', ', $facilities) }}" class="w-full rounded-xl border border-slate-300 px-2.5 py-1.5 text-xs">
                                    </div>
                                </div>
                                <button type="submit" class="px-4 py-2 rounded-xl bg-[#35ACBE] hover:bg-[#1A1D2E] text-white text-xs font-bold cursor-pointer">
                                    Simpan Perubahan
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

        <!-- KOLOM KANAN: FORM TAMBAH POSKO DESA -->
        <div class="lg:col-span-5 lg:sticky lg:top-4">
            <div class="bg-white border border-[#E2E8F0] rounded-3xl p-5 md:p-6 shadow-xs space-y-4">
                <div class="pb-2 border-b border-[#E2E8F0]">
                    <h2 class="text-sm font-extrabold text-[#1A1D2E]">Tambah Posko Desa</h2>
                    <p class="text-[11px] text-slate-500">Daftarkan gedung fasilitas umum desa sebagai titik evakuasi siaga banjir</p>
                </div>

                <form method="POST" action="{{ route('desa.posko.store') }}" class="space-y-3.5">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Posko / Gedung Evakuasi</label>
                        <input type="text" name="name" value="{{ old('name') }}" required placeholder="Contoh: Gedung Serbaguna Desa {{ $village->name }}"
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs text-slate-800 placeholder:text-slate-400 focus:ring-2 focus:ring-[#35ACBE] focus:border-[#35ACBE] outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Alamat Lengkap Posko</label>
                        <input type="text" name="address" value="{{ old('address') }}" placeholder="Contoh: Jl. Raya Desa {{ $village->name }} No. 10"
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs text-slate-800 placeholder:text-slate-400 focus:ring-2 focus:ring-[#35ACBE] focus:border-[#35ACBE] outline-none">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">No. Kontak Posko</label>
                            <input type="text" name="phone" value="{{ old('phone') }}" placeholder="0812xxxxxxxx"
                                   class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs text-slate-800 focus:ring-2 focus:ring-[#35ACBE] outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Status Kesiapsiagaan</label>
                            <select name="status" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs text-slate-800 bg-white focus:ring-2 focus:ring-[#35ACBE] outline-none">
                                <option value="aktif">Aktif (Siaga)</option>
                                <option value="penuh">Penuh</option>
                                <option value="nonaktif">Nonaktif</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Latitude GPS</label>
                            <input type="text" name="latitude" value="{{ old('latitude', $village->latitude) }}" required
                                   class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono text-slate-800 focus:ring-2 focus:ring-[#35ACBE] outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Longitude GPS</label>
                            <input type="text" name="longitude" value="{{ old('longitude', $village->longitude) }}" required
                                   class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono text-slate-800 focus:ring-2 focus:ring-[#35ACBE] outline-none">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Kapasitas Maksimal (Jiwa)</label>
                            <input type="number" name="capacity" value="{{ old('capacity', 150) }}" min="1" required
                                   class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs text-slate-800 focus:ring-2 focus:ring-[#35ACBE] outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Jumlah Terisi (Jiwa)</label>
                            <input type="number" name="occupancy" value="{{ old('occupancy', 0) }}" min="0" required
                                   class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs text-slate-800 focus:ring-2 focus:ring-[#35ACBE] outline-none">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Fasilitas Posko (pisahkan dengan koma)</label>
                        <input type="text" name="facilities" value="{{ old('facilities', 'Dapur Umum, MCK, Pos Kesehatan') }}"
                               placeholder="Dapur Umum, Pos Kesehatan, MCK, Listrik Genset"
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs text-slate-800 focus:ring-2 focus:ring-[#35ACBE] outline-none">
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
