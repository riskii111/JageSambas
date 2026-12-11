@extends('layouts.app')

@section('title', 'Data Posko & Wilayah — Admin BPBD Sambas')

@section('content')
<div class="space-y-5 w-full">

    <header class="bg-white border border-[#C2CCDF] rounded-3xl p-3 md:py-2.5 md:px-4 shadow-sm flex items-center justify-between gap-2">
        <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-xl bg-[#1F2C5D] text-white flex items-center justify-center font-extrabold shadow-inner shrink-0 border border-[#3A539F]/40">
                <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                </svg>
            </div>
            <div>
                <h1 class="text-sm md:text-base font-extrabold text-[#1F2C5D] tracking-tight leading-tight">Data Posko Evakuasi &amp; Wilayah Kabupaten Sambas</h1>
                <p class="text-[10px] md:text-[11px] text-[#829FB6] font-medium leading-none">Pengelolaan titik kumpul aman dan daya tampung pengungsi lintas kecamatan</p>
            </div>
        </div>

        @include('components.profile-badge')
    </header>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <!-- KOLOM KIRI: DAFTAR POSKO EVAKUASI SE-KABUPATEN -->
        <div class="lg:col-span-7 space-y-4">
            <div class="bg-white border border-[#C2CCDF] rounded-3xl p-5 shadow-xs space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-[#EEF2F8]">
                    <div>
                        <h2 class="text-sm font-extrabold text-[#1F2C5D]">Daftar Titik Posko Evakuasi</h2>
                        <p class="text-[11px] text-[#829FB6]">Total {{ $posts->count() }} posko terdaftar di seluruh kecamatan</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full bg-[#EEF2F8] text-[#3A539F] text-xs font-bold border border-[#C2CCDF]">
                        {{ $posts->where('status', 'aktif')->count() }} Posko Siaga Aktif
                    </span>
                </div>

                <div class="space-y-3 max-h-[calc(100vh-230px)] overflow-y-auto pr-1">
                    @forelse($posts as $post)
                        @php
                            $percentage = $post->capacity > 0 ? min(100, round(($post->occupancy / $post->capacity) * 100)) : 0;
                            $barColor = $percentage >= 90 ? 'bg-red-500' : ($percentage >= 70 ? 'bg-amber-500' : 'bg-[#3A539F]');
                            $facilities = is_array($post->facilities_json) ? $post->facilities_json : [];
                        @endphp
                        <div class="p-4 rounded-2xl border border-[#C2CCDF]/80 bg-[#F7F9FC] hover:border-[#3A539F]/60 hover:bg-white transition-all space-y-3 shadow-2xs">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <h3 class="font-extrabold text-sm text-[#1F2C5D]">{{ $post->name }}</h3>
                                    <p class="text-xs text-slate-600">
                                        Desa {{ $post->village?->name }} · Kec. {{ $post->village?->district?->name }}
                                    </p>
                                    @if($post->address)
                                        <p class="text-[11px] text-slate-600 mt-0.5">{{ $post->address }}</p>
                                    @endif
                                    <p class="text-[10px] text-[#829FB6] font-mono mt-0.5">
                                        GPS: {{ $post->latitude }}, {{ $post->longitude }}
                                        @if($post->phone)
                                            · Telp: {{ $post->phone }}
                                        @endif
                                    </p>
                                </div>
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider {{ $post->status === 'aktif' ? 'bg-emerald-100 text-emerald-800 border border-emerald-300' : ($post->status === 'penuh' ? 'bg-red-100 text-red-800 border border-red-300' : 'bg-[#EEF2F8] text-[#829FB6] border border-[#C2CCDF]') }}">
                                    {{ $post->status }}
                                </span>
                            </div>

                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="font-semibold text-[#829FB6]">Kapasitas Pengungsi:</span>
                                    <span class="font-extrabold text-[#1F2C5D]">{{ $post->occupancy }} / {{ $post->capacity }} Jiwa ({{ $percentage }}%)</span>
                                </div>
                                <div class="w-full h-2.5 bg-[#EEF2F8] rounded-full overflow-hidden">
                                    <div class="h-full {{ $barColor }} rounded-full transition-all duration-300" style="width: {{ $percentage }}%"></div>
                                </div>
                            </div>

                            @if(count($facilities) > 0)
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach($facilities as $fac)
                                        <span class="px-2 py-0.5 rounded-lg bg-white border border-[#C2CCDF] text-[10px] font-bold text-[#1F2C5D]">✓ {{ $fac }}</span>
                                    @endforeach
                                </div>
                            @endif

                            <div class="pt-2 border-t border-[#EEF2F8] flex flex-wrap items-center justify-between gap-2">
                                <button type="button" onclick="document.getElementById('bpbd-edit-posko-{{ $post->id }}').classList.toggle('hidden')"
                                        class="px-3 py-1.5 rounded-xl bg-white border border-[#C2CCDF] hover:border-[#3A539F] text-xs font-bold text-[#1F2C5D] transition-all cursor-pointer">
                                    Edit Posko
                                </button>
                                <form method="POST" action="{{ route('bpbd.posko.destroy', $post) }}" onsubmit="return confirm('Hapus posko {{ addslashes($post->name) }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-3 py-1.5 rounded-xl bg-red-50 hover:bg-red-100 border border-red-200 text-red-700 text-xs font-bold transition-all cursor-pointer">
                                        Hapus
                                    </button>
                                </form>
                            </div>

                            <form id="bpbd-edit-posko-{{ $post->id }}" method="POST" action="{{ route('bpbd.posko.update', $post) }}" class="hidden pt-3 border-t border-[#EEF2F8] space-y-2.5 bg-white p-3 rounded-2xl">
                                @csrf
                                @method('PATCH')
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                    <div>
                                        <label class="block text-[11px] font-bold text-[#1F2C5D] mb-1">Nama Posko</label>
                                        <input type="text" name="name" value="{{ $post->name }}" required class="w-full rounded-xl border border-[#C2CCDF] px-2.5 py-1.5 text-xs">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-bold text-[#1F2C5D] mb-1">No. Kontak</label>
                                        <input type="text" name="phone" value="{{ $post->phone }}" class="w-full rounded-xl border border-[#C2CCDF] px-2.5 py-1.5 text-xs">
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold text-[#1F2C5D] mb-1">Alamat</label>
                                    <input type="text" name="address" value="{{ $post->address }}" class="w-full rounded-xl border border-[#C2CCDF] px-2.5 py-1.5 text-xs">
                                </div>
                                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                                    <div>
                                        <label class="block text-[11px] font-bold text-[#1F2C5D] mb-1">Lat</label>
                                        <input type="text" name="latitude" value="{{ $post->latitude }}" required class="w-full rounded-xl border border-[#C2CCDF] px-2.5 py-1.5 text-xs font-mono">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-bold text-[#1F2C5D] mb-1">Lng</label>
                                        <input type="text" name="longitude" value="{{ $post->longitude }}" required class="w-full rounded-xl border border-[#C2CCDF] px-2.5 py-1.5 text-xs font-mono">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-bold text-[#1F2C5D] mb-1">Kapasitas</label>
                                        <input type="number" name="capacity" value="{{ $post->capacity }}" min="1" required class="w-full rounded-xl border border-[#C2CCDF] px-2.5 py-1.5 text-xs">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-bold text-[#1F2C5D] mb-1">Terisi</label>
                                        <input type="number" name="occupancy" value="{{ $post->occupancy }}" min="0" required class="w-full rounded-xl border border-[#C2CCDF] px-2.5 py-1.5 text-xs">
                                    </div>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                    <div>
                                        <label class="block text-[11px] font-bold text-[#1F2C5D] mb-1">Status</label>
                                        <select name="status" class="w-full rounded-xl border border-[#C2CCDF] px-2.5 py-1.5 text-xs bg-white">
                                            <option value="aktif" @selected($post->status === 'aktif')>Aktif</option>
                                            <option value="penuh" @selected($post->status === 'penuh')>Penuh</option>
                                            <option value="nonaktif" @selected($post->status === 'nonaktif')>Nonaktif</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-bold text-[#1F2C5D] mb-1">Fasilitas (koma)</label>
                                        <input type="text" name="facilities" value="{{ implode(', ', $facilities) }}" class="w-full rounded-xl border border-[#C2CCDF] px-2.5 py-1.5 text-xs">
                                    </div>
                                </div>
                                <button type="submit" class="px-4 py-2 rounded-xl bg-[#3A539F] hover:bg-[#1F2C5D] text-white text-xs font-bold cursor-pointer">
                                    Simpan Perubahan
                                </button>
                            </form>
                        </div>
                    @empty
                        <div class="p-8 text-center text-[#829FB6] text-xs">
                            Belum ada posko evakuasi yang didaftarkan. Silakan gunakan form di sisi kanan.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- KOLOM KANAN: FORM TAMBAH POSKO OLEH ADMIN -->
        <div class="lg:col-span-5 lg:sticky lg:top-4">
            <div class="bg-white border border-[#C2CCDF] rounded-3xl p-5 md:p-6 shadow-xs space-y-4">
                <div class="pb-2 border-b border-[#EEF2F8]">
                    <h2 class="text-sm font-extrabold text-[#1F2C5D]">Tambah Titik Posko Evakuasi</h2>
                    <p class="text-[11px] text-[#829FB6]">Daftarkan gedung fasilitas umum sebagai posko evakuasi kabupaten</p>
                </div>

                <form method="POST" action="{{ route('bpbd.posko.store') }}" class="space-y-3.5">
                    @csrf
                    <div>
                        <label for="bpbd-posko-village_search" class="block text-xs font-bold text-[#1F2C5D] mb-1">Pilih Desa / Wilayah Penugasan (Kab. Sambas)</label>
                        @include('components.village-search', [
                            'id' => 'bpbd-posko-village',
                            'name' => 'village_id',
                            'districts' => $districts,
                            'selected' => old('village_id'),
                            'required' => true,
                            'theme' => 'bpbd',
                            'onSelect' => 'syncBpbdPoskoCoords',
                            'placeholder' => 'Cari desa di Kabupaten Sambas...',
                        ])
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#1F2C5D] mb-1">Nama Posko Evakuasi</label>
                        <input type="text" name="name" value="{{ old('name') }}" required placeholder="Contoh: Gedung Serbaguna Kantor Camat Sambas"
                               class="w-full rounded-xl border border-[#C2CCDF] px-3 py-2 text-xs text-[#1F2C5D] placeholder:text-[#829FB6] focus:ring-2 focus:ring-[#3A539F] outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#1F2C5D] mb-1">Alamat Posko</label>
                        <input type="text" name="address" value="{{ old('address') }}" placeholder="Contoh: Jl. Pembangunan No. 12, Sambas"
                               class="w-full rounded-xl border border-[#C2CCDF] px-3 py-2 text-xs text-[#1F2C5D] placeholder:text-[#829FB6] focus:ring-2 focus:ring-[#3A539F] outline-none">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-[#1F2C5D] mb-1">No. Kontak Posko</label>
                            <input type="text" name="phone" value="{{ old('phone') }}" placeholder="0562-xxxxxx / 0812xxxx"
                                   class="w-full rounded-xl border border-[#C2CCDF] px-3 py-2 text-xs text-[#1F2C5D] focus:ring-2 focus:ring-[#3A539F] outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-[#1F2C5D] mb-1">Status Kesiapsiagaan</label>
                            <select name="status" class="w-full rounded-xl border border-[#C2CCDF] px-3 py-2 text-xs text-[#1F2C5D] bg-white focus:ring-2 focus:ring-[#3A539F] outline-none">
                                <option value="aktif">Aktif (Siaga)</option>
                                <option value="penuh">Penuh</option>
                                <option value="nonaktif">Nonaktif</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-[#1F2C5D] mb-1">Latitude GPS</label>
                            <input type="text" id="bpbd-posko-lat" name="latitude" value="{{ old('latitude', '1.3620') }}" required
                                   class="w-full rounded-xl border border-[#C2CCDF] px-3 py-2 text-xs font-mono text-[#1F2C5D] focus:ring-2 focus:ring-[#3A539F] outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-[#1F2C5D] mb-1">Longitude GPS</label>
                            <input type="text" id="bpbd-posko-lng" name="longitude" value="{{ old('longitude', '109.3050') }}" required
                                   class="w-full rounded-xl border border-[#C2CCDF] px-3 py-2 text-xs font-mono text-[#1F2C5D] focus:ring-2 focus:ring-[#3A539F] outline-none">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-[#1F2C5D] mb-1">Kapasitas Maksimal</label>
                            <input type="number" name="capacity" value="{{ old('capacity', 200) }}" min="1" required
                                   class="w-full rounded-xl border border-[#C2CCDF] px-3 py-2 text-xs text-[#1F2C5D] focus:ring-2 focus:ring-[#3A539F] outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-[#1F2C5D] mb-1">Jumlah Terisi</label>
                            <input type="number" name="occupancy" value="{{ old('occupancy', 0) }}" min="0" required
                                   class="w-full rounded-xl border border-[#C2CCDF] px-3 py-2 text-xs text-[#1F2C5D] focus:ring-2 focus:ring-[#3A539F] outline-none">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#1F2C5D] mb-1">Fasilitas Posko (pisahkan koma)</label>
                        <input type="text" name="facilities" value="{{ old('facilities', 'Dapur Umum, Pos Kesehatan, MCK') }}"
                               placeholder="Dapur Umum, Pos Kesehatan, MCK, Genset"
                               class="w-full rounded-xl border border-[#C2CCDF] px-3 py-2 text-xs text-[#1F2C5D] focus:ring-2 focus:ring-[#3A539F] outline-none">
                    </div>

                    <button type="submit"
                            class="w-full py-2.5 rounded-xl bg-[#3A539F] hover:bg-[#1F2C5D] text-white text-xs font-black shadow-sm transition-all cursor-pointer">
                        Simpan Posko Evakuasi
                    </button>
                </form>
            </div>
        </div>

    </div>

</div>

@push('scripts')
<script>
    function syncBpbdPoskoCoords(village) {
        if (!village) return;
        const latInput = document.getElementById('bpbd-posko-lat');
        const lngInput = document.getElementById('bpbd-posko-lng');
        if (latInput && village.lat !== null && village.lat !== undefined) {
            latInput.value = Number(village.lat).toFixed(4);
        }
        if (lngInput && village.lng !== null && village.lng !== undefined) {
            lngInput.value = Number(village.lng).toFixed(4);
        }
    }
</script>
@endpush
@endsection
