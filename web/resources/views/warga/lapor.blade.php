@extends('layouts.app')

@section('content')
<div class="max-w-3xl mx-auto p-4 lg:p-8">
    {{-- Header Navigation --}}
    <div class="flex items-center justify-between mb-5">
        <a href="{{ route('public.map') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-600 hover:text-slate-900">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
            Kembali ke Peta Publik
        </a>
        <div class="flex items-center gap-2">
            @auth
                <span class="text-xs text-slate-600">Pelapor: <strong class="text-slate-900">{{ auth()->user()->name }}</strong></span>
                <a href="{{ route('warga.laporan-saya') }}" class="text-xs font-semibold text-[#1B5E37] hover:underline">Riwayat Laporan Saya</a>
            @endauth
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        {{-- Top Banner --}}
        <div class="bg-[#14492A] text-white px-6 py-5 flex items-center justify-between">
            <div>
                <div class="flex items-center gap-2">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-white/15 text-emerald-200">Crowdsourcing Terverifikasi</span>
                    <span class="text-[11px] text-emerald-100/80">Tahap 1 dari 2 · Menunggu Verifikasi Desa</span>
                </div>
                <h1 class="text-lg lg:text-xl font-bold tracking-tight mt-1.5">Formulir Laporan Kondisi Banjir Warga</h1>
                <p class="text-xs text-emerald-100/80 mt-0.5">Laporan tidak langsung tampil sebagai banjir resmi sebelum diverifikasi oleh Operator Desa setempat.</p>
            </div>
        </div>

        <form action="{{ route('warga.lapor.store') }}" method="POST" enctype="multipart/form-data" class="p-6 lg:p-7 space-y-6">
            @csrf

            {{-- Step 1: Bukti Foto --}}
            <div>
                <div class="flex items-center justify-between mb-2">
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700">1. Foto Kondisi Lapangan</label>
                    <span class="text-[11px] text-slate-400">JPG / PNG / WEBP · Maks 4 MB · EXIF Dihapus Otomatis</span>
                </div>
                <label for="photo-input" class="block border border-dashed border-slate-300 hover:border-[#1B5E37] rounded-xl p-5 text-center cursor-pointer bg-slate-50/70 hover:bg-emerald-50/20 transition">
                    <input type="file" id="photo-input" name="photo" accept="image/*" class="hidden" onchange="previewPhoto(this)">
                    <div id="photo-placeholder" class="space-y-1.5">
                        <div class="w-10 h-10 rounded-lg bg-white border border-slate-200 text-[#1B5E37] mx-auto flex items-center justify-center shadow-sm">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
                        </div>
                        <p class="text-xs font-semibold text-slate-700">Klik untuk Mengambil Foto Kamera atau Pilih File</p>
                        <p class="text-[11px] text-slate-500">Pastikan tinggi genangan air dan patokan jalan/bangunan terlihat jelas untuk verifikasi Operator Desa.</p>
                    </div>
                    <div id="photo-preview-wrap" class="hidden">
                        <img id="photo-preview-img" src="" alt="Preview Foto" class="max-h-52 mx-auto rounded-lg border border-slate-200 object-cover">
                        <p id="photo-filename" class="text-xs font-semibold text-[#1B5E37] mt-2"></p>
                    </div>
                </label>
            </div>

            {{-- Step 2: Lokasi GPS & Desa --}}
            <div class="bg-slate-50 rounded-xl p-4 border border-slate-200 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700">2. Titik Koordinat & Desa Lokasi Kejadian <span class="text-rose-500">*</span></label>
                        <p class="text-[11px] text-slate-500">PostGIS mendeteksi poligon desa secara otomatis dari titik GPS perangkat Anda.</p>
                    </div>
                    <button type="button" onclick="getDeviceLocation()" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#1B5E37] hover:bg-[#14492A] text-white text-xs font-semibold shadow-sm transition">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M12 2v3m0 14v3M2 12h3m14 0h3"/></svg>
                        Ambil Titik GPS & Deteksi Desa
                    </button>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Latitude</label>
                        <input type="text" id="lat-input" name="latitude" value="{{ old('latitude', '1.2245') }}" required class="w-full rounded-lg border-slate-300 text-xs font-mono-num px-3 py-2 border bg-white">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Longitude</label>
                        <input type="text" id="lng-input" name="longitude" value="{{ old('longitude', '109.1720') }}" required class="w-full rounded-lg border-slate-300 text-xs font-mono-num px-3 py-2 border bg-white">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Desa Lokasi Kejadian <span class="text-rose-500">*</span></label>
                        <select id="village-select" name="village_id" required class="w-full rounded-lg border-slate-300 text-xs px-2.5 py-2 border bg-white font-medium">
                            @foreach($districts as $d)
                                <optgroup label="Kec. {{ $d->name }}">
                                    @foreach($d->villages as $v)
                                        <option value="{{ $v->id }}" {{ old('village_id', $defaultVillageId) == $v->id ? 'selected' : '' }}>
                                            {{ $v->name }}
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </div>
                </div>
                <p id="gps-status" class="text-[11px] text-slate-500">Privasi: Koordinat asli hanya dilihat oleh Operator Desa & BPBD. Di peta publik, titik ditampilkan dengan penyamaran radius ~1 km.</p>
            </div>

            {{-- Step 3: Estimasi Tinggi Genangan Visual --}}
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">3. Estimasi Ketinggian Air <span class="text-rose-500">*</span></label>
                @php
                    $depthPresets = [
                        ['val' => 'mata_kaki', 'label' => 'Semata Kaki', 'cm' => '~15 cm', 'bar' => 'h-1.5 bg-emerald-500'],
                        ['val' => 'selutut', 'label' => 'Selutut', 'cm' => '~45 cm', 'bar' => 'h-3 bg-amber-500'],
                        ['val' => 'sepinggang', 'label' => 'Sepinggang', 'cm' => '~80 cm', 'bar' => 'h-4.5 bg-orange-500'],
                        ['val' => 'sedada_plus', 'label' => 'Sedada+', 'cm' => '>110 cm', 'bar' => 'h-6 bg-rose-600'],
                        ['val' => 'tidak_yakin', 'label' => 'Belum Yakin', 'cm' => 'Perlu Cek', 'bar' => 'h-2.5 bg-slate-400'],
                    ];
                @endphp
                <div class="grid grid-cols-2 sm:grid-cols-5 gap-2">
                    @foreach($depthPresets as $p)
                        <label class="cursor-pointer">
                            <input type="radio" name="water_level" value="{{ $p['val'] }}" class="peer hidden" {{ old('water_level', 'selutut') === $p['val'] ? 'checked' : '' }}>
                            <div class="border border-slate-200 peer-checked:border-[#1B5E37] peer-checked:bg-emerald-50/70 rounded-lg p-2.5 text-center hover:bg-slate-50 transition flex flex-col justify-between h-full">
                                <div class="h-7 flex items-end justify-center pb-1">
                                    <span class="w-6 rounded-t {{ $p['bar'] }}"></span>
                                </div>
                                <div>
                                    <p class="text-xs font-bold text-slate-800 mt-1">{{ $p['label'] }}</p>
                                    <p class="text-[11px] font-mono-num text-slate-500">{{ $p['cm'] }}</p>
                                </div>
                            </div>
                        </label>
                    @endforeach
                </div>
            </div>

            {{-- Step 4: Deskripsi Kejadian --}}
            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700">4. Keterangan Kondisi Lapangan <span class="text-rose-500">*</span></label>
                    <span class="text-[11px] text-[#1B5E37] font-medium">Diekstrak otomatis ke JSON terstruktur (temperature=0)</span>
                </div>
                <textarea id="raw-text-input" name="description" rows="3" required placeholder="Contoh: Air merendam jalan poros Dusun Mekar Sari RT 03/RW 02 setinggi lutut sejak subuh, arus cukup deras..." class="w-full rounded-lg border-slate-300 text-sm p-3 border focus:border-[#1B5E37] focus:outline-none">{{ old('description') }}</textarea>
                <p class="text-[11px] text-slate-400 mt-1">Sistem ekstraksi AI hanya mengekstrak fakta yang Anda tulis dan otomatis mengisi "Belum diketahui" untuk informasi yang tidak disebutkan.</p>
            </div>

            <div class="flex items-center justify-between pt-3 border-t border-slate-200">
                <a href="{{ route('public.map') }}" class="px-4 py-2.5 rounded-lg border border-slate-300 text-slate-700 text-xs font-semibold hover:bg-slate-50">
                    Batal
                </a>
                <button type="submit" class="px-6 py-2.5 rounded-lg bg-[#1B5E37] hover:bg-[#14492A] text-white text-sm font-semibold shadow-sm transition">
                    Kirim Laporan ke Operator Desa
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function previewPhoto(input) {
        if (input.files && input.files[0]) {
            const file = input.files[0];
            const reader = new FileReader();
            reader.onload = function(e) {
                document.getElementById('photo-placeholder').classList.add('hidden');
                document.getElementById('photo-preview-wrap').classList.remove('hidden');
                document.getElementById('photo-preview-img').src = e.target.result;
                document.getElementById('photo-filename').textContent = file.name + ' (' + Math.round(file.size / 1024) + ' KB)';
            };
            reader.readAsDataURL(file);
        }
    }

    function getDeviceLocation() {
        const statusEl = document.getElementById('gps-status');
        if (!navigator.geolocation) {
            statusEl.textContent = 'Browser tidak mendukung geolokasi otomatis. Silakan isi koordinat manual.';
            return;
        }
        statusEl.textContent = 'Mengambil titik koordinat GPS perangkat...';
        navigator.geolocation.getCurrentPosition(
            function(pos) {
                const lat = pos.coords.latitude.toFixed(5);
                const lng = pos.coords.longitude.toFixed(5);
                document.getElementById('lat-input').value = lat;
                document.getElementById('lng-input').value = lng;
                fetch(`{{ route('spatial.detect-village') }}?lat=${lat}&lng=${lng}`)
                    .then(r => r.json())
                    .then(data => {
                        if (data.found && data.village_id) {
                            document.getElementById('village-select').value = String(data.village_id);
                            statusEl.textContent = `Koordinat dikunci (${lat}, ${lng}) — Terdeteksi di Desa ${data.village_name} (Kec. ${data.district_name}).`;
                            statusEl.className = 'text-[11px] text-emerald-700 font-semibold';
                        } else {
                            statusEl.textContent = `Koordinat dikunci (${lat}, ${lng}). Silakan pastikan pilihan desa sesuai.`;
                        }
                    });
            },
            function() {
                statusEl.textContent = 'Izin GPS ditolak atau gagal. Menggunakan koordinat manual.';
            },
            { enableHighAccuracy: true, timeout: 8000 }
        );
    }
</script>
@endsection
