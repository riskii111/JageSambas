@extends('layouts.app')

@section('title', 'Lapor Banjir Cepat — JageSambas')

@section('content')
<!-- Form Lapor Banjir Cepat sesuai Mockup #4 (04_android_peta_dan_lapor.png) -->
<div class="max-w-xl w-full mx-auto px-4 py-6">
    <div class="bg-white border border-slate-200 rounded-3xl p-6 shadow-md space-y-5">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <div class="flex items-center gap-3">
                <a href="{{ route('public.map') }}" class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 flex items-center justify-center text-slate-700 font-bold text-sm">
                    ←
                </a>
                <div>
                    <h1 class="text-lg font-extrabold text-slate-900">Lapor Banjir Cepat</h1>
                    <p class="text-[11px] text-slate-500">EXIF foto otomatis dihapus &amp; koordinat divalidasi PostGIS</p>
                </div>
            </div>
            <span class="px-2.5 py-1 rounded-full bg-[#E4F0E7] text-[#1B6B3A] text-[11px] font-extrabold">Warga Pelapor</span>
        </div>

        <form method="POST" action="{{ route('warga.lapor.store') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf

            <!-- 1. Unggah / Ambil Foto Kondisi Lapangan -->
            <div>
                <label class="block text-xs font-extrabold text-slate-700 mb-1.5">Foto Kondisi Banjir (Opsional · Metadata GPS/HP Dihapus Otomatis)</label>
                <label class="flex flex-col items-center justify-center w-full h-36 rounded-2xl border-2 border-dashed border-[#C6DACB] bg-[#F2F8F4]/60 hover:bg-[#F2F8F4] cursor-pointer transition p-4 text-center">
                    <span class="text-2xl mb-1">📷</span>
                    <span id="photo-label" class="text-xs font-extrabold text-[#1B6B3A]">Klik untuk Ambil / Pilih Foto Genangan</span>
                    <span class="text-[11px] text-slate-500 mt-0.5">JPG/PNG maks. 4 MB · Disimpan di disk privat terproteksi</span>
                    <input type="file" name="photo" accept="image/*" class="sr-only"
                           onchange="document.getElementById('photo-label').textContent = this.files[0] ? ('Foto dipilih: ' + this.files[0].name) : 'Klik untuk Ambil / Pilih Foto Genangan'">
                </label>
            </div>

            <!-- 2. Lokasi GPS Otomatis & Deteksi Poligon Desa -->
            <div class="p-3.5 rounded-2xl border border-slate-200 bg-slate-50/80 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="text-base">📍</span>
                        <div>
                            <p class="text-xs font-extrabold text-slate-800">Titik GPS &amp; Poligon Desa (Kab. Sambas)</p>
                            <p id="gps-detect-status" class="text-[11px] font-semibold text-[#1B6B3A]">Siap mendeteksi desa dari koordinat GPS</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <button type="button" onclick="ambilGps()" class="px-3 py-1.5 rounded-xl bg-[#1B6B3A] text-white text-xs font-extrabold shadow-2xs hover:bg-[#14532D]">
                            Ambil GPS
                        </button>
                        <button type="button" onclick="deteksiDesa()" class="px-3 py-1.5 rounded-xl border border-slate-300 bg-white text-slate-700 text-xs font-bold hover:bg-slate-100">
                            Cek Poligon
                        </button>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="block text-[11px] font-bold text-slate-500 mb-1">Latitude (0.95 – 2.12)</label>
                        <input id="lat-input" type="text" name="latitude" value="{{ old('latitude', '1.219500') }}" required
                               class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs font-mono font-bold bg-white">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-500 mb-1">Longitude (108.85 – 109.76)</label>
                        <input id="lng-input" type="text" name="longitude" value="{{ old('longitude', '109.170500') }}" required
                               class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs font-mono font-bold bg-white">
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Desa Lokasi Kejadian (Terisi otomatis dari GPS)</label>
                    <select id="village-select" name="village_id" required
                            class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs font-bold text-slate-800 bg-white">
                        @foreach($districts as $district)
                            <optgroup label="Kec. {{ $district->name }}">
                                @foreach($district->villages as $village)
                                    <option value="{{ $village->id }}" @selected((old('village_id') ?? $defaultVillageId) == $village->id)>
                                        Desa {{ $village->name }} (Kec. {{ $district->name }})
                                    </option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- 3. Kartu Visual Perkiraan Tinggi Air (Persis Mockup #4) -->
            <div>
                <label class="block text-xs font-extrabold text-slate-700 mb-2">Perkiraan Tinggi Air</label>
                @php
                    $icons = [
                        'semata_kaki' => ['🦶', 'Semata Kaki', '~15 cm'],
                        'selutut' => ['🦵', 'Selutut', '~45 cm'],
                        'sepinggang' => ['🧍', 'Sepinggang', '~80 cm'],
                        'sedada' => ['🌊', 'Sedada', '~120 cm'],
                        'lebih_1m' => ['🏠', 'Atap / >1,2m', '>120 cm'],
                    ];
                @endphp
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
                    @foreach($waterLevels as $key => $label)
                        @php($meta = $icons[$key] ?? ['💧', $label, ''])
                        <label class="relative flex items-center gap-2.5 p-3 rounded-2xl border border-slate-200 bg-slate-50/70 hover:bg-white cursor-pointer transition has-[:checked]:border-[#1B6B3A] has-[:checked]:bg-[#F2F8F4] has-[:checked]:ring-2 has-[:checked]:ring-[#E4F0E7]">
                            <input type="radio" name="water_level" value="{{ $key }}" class="sr-only" @checked(old('water_level', 'selutut') === $key)>
                            <span class="text-lg">{{ $meta[0] }}</span>
                            <div class="leading-tight">
                                <span class="block text-xs font-extrabold text-slate-900">{{ $meta[1] }}</span>
                                <span class="block text-[11px] font-semibold text-slate-500">{{ $meta[2] ?: $label }}</span>
                            </div>
                        </label>
                    @endforeach
                </div>
            </div>

            <!-- 4. Cerita Singkat Kondisi + Badge Gemini AI -->
            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label class="text-xs font-extrabold text-slate-700">Cerita Singkat Kondisi</label>
                    <span class="px-2.5 py-0.5 rounded-full bg-[#F2F8F4] border border-[#C6DACB] text-[10px] font-extrabold text-[#1B6B3A]">
                        ✨ Dirapikan Gemini AI (Tanpa Mengarang Data)
                    </span>
                </div>
                <textarea name="description" rows="3" required
                          placeholder="Contoh: Air masuk ke jalan utama Dusun Mekar Jaya RT 03/RW 01 sejak jam 5 pagi, arus cukup deras..."
                          class="w-full rounded-2xl border border-slate-200 px-3.5 py-2.5 text-sm bg-slate-50/70 focus:bg-white focus:outline-none focus:border-[#1B6B3A]">{{ old('description') }}</textarea>
                <p class="text-[11px] text-slate-500 mt-1">Atribut yang tidak Anda sebutkan otomatis ditandai <code>"Belum diketahui"</code>.</p>
            </div>

            <button type="submit" class="w-full py-3.5 rounded-2xl bg-[#1B6B3A] text-white font-extrabold text-sm shadow-md hover:bg-[#14532D] transition">
                Kirim Laporan Sekarang
            </button>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
async function deteksiDesa() {
    const lat = document.getElementById('lat-input').value;
    const lng = document.getElementById('lng-input').value;
    const statusEl = document.getElementById('gps-detect-status');
    statusEl.textContent = 'Mendeteksi poligon desa...';

    try {
        const res = await fetch(`{{ route('spatial.detect-village') }}?lat=${encodeURIComponent(lat)}&lng=${encodeURIComponent(lng)}`);
        const data = await res.json();
        if (data.found) {
            document.getElementById('village-select').value = String(data.village_id);
            statusEl.textContent = `✓ Akurat · Desa ${data.village_name} (Kec. ${data.district_name})`;
            statusEl.className = 'text-[11px] font-extrabold text-[#1B6B3A]';
        } else {
            statusEl.textContent = data.message || 'Lokasi di luar poligon desa Sambas.';
            statusEl.className = 'text-[11px] font-bold text-red-600';
        }
    } catch {
        statusEl.textContent = 'Gagal menghubungi layanan deteksi wilayah.';
        statusEl.className = 'text-[11px] text-red-600';
    }
}

function ambilGps() {
    if (!navigator.geolocation) return alert('Perangkat tidak mendukung GPS otomatis.');
    navigator.geolocation.getCurrentPosition(
        pos => {
            document.getElementById('lat-input').value = pos.coords.latitude.toFixed(6);
            document.getElementById('lng-input').value = pos.coords.longitude.toFixed(6);
            deteksiDesa();
        },
        () => alert('Gagal membaca GPS. Silakan pastikan izin lokasi aktif.')
    );
}
</script>
@endpush
