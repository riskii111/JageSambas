@extends('layouts.app')

@section('title', 'Lapor Banjir Cepat — JageSambas')

@section('content')
<div class="max-w-xl mx-auto px-4 py-6">
    <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm space-y-5">
        <div>
            <h1 class="text-xl font-extrabold text-slate-900">Form Lapor Banjir Cepat</h1>
            <p class="text-xs text-slate-500 mt-1">Laporan Anda akan diperiksa Operator Desa sebelum ditampilkan di peta publik.</p>
        </div>

        <form method="POST" action="{{ route('warga.lapor.store') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Desa Lokasi Kejadian</label>
                <select name="village_id" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm bg-slate-50">
                    @foreach($districts as $district)
                        <optgroup label="Kec. {{ $district->name }}">
                            @foreach($district->villages as $village)
                                <option value="{{ $village->id }}" @selected((old('village_id') ?? $defaultVillageId) == $village->id)>
                                    Desa {{ $village->name }}
                                </option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Latitude GPS</label>
                    <input id="lat-input" type="text" name="latitude" value="{{ old('latitude', '1.219500') }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-slate-50">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Longitude GPS</label>
                    <input id="lng-input" type="text" name="longitude" value="{{ old('longitude', '109.170500') }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-slate-50">
                </div>
            </div>
            <button type="button" onclick="ambilGps()" class="px-3.5 py-2 rounded-xl border border-[#1B6B3A] text-[#1B6B3A] text-xs font-bold">
                Ambil Lokasi GPS Otomatis
            </button>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">Perkiraan Tinggi Air</label>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                    @foreach($waterLevels as $key => $label)
                        <label class="flex items-center gap-2 p-2.5 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold cursor-pointer">
                            <input type="radio" name="water_level" value="{{ $key }}" @checked(old('water_level', 'selutut') === $key)>
                            <span>{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Foto Kondisi Lapangan (Opsional)</label>
                <input type="file" name="photo" accept="image/*" class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:bg-[#E4F0E7] file:text-[#1B6B3A] file:font-bold">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Cerita Kondisi di Lapangan</label>
                <textarea name="description" rows="3" required placeholder="Contoh: Depan SDN 02 Dusun Mekar Jaya air sudah selutut sejak pukul 06.00..." class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">{{ old('description') }}</textarea>
                <p class="text-[11px] text-slate-500 mt-1">Narasi dapat dirapikan otomatis oleh layanan AI tanpa mengubah data asli.</p>
            </div>

            <button type="submit" class="w-full py-3 rounded-xl bg-[#1B6B3A] text-white font-bold text-sm hover:bg-[#14532D]">
                Kirim Laporan
            </button>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
function ambilGps() {
    if (!navigator.geolocation) return alert('Perangkat tidak mendukung GPS otomatis.');
    navigator.geolocation.getCurrentPosition(
        pos => {
            document.getElementById('lat-input').value = pos.coords.latitude.toFixed(6);
            document.getElementById('lng-input').value = pos.coords.longitude.toFixed(6);
        },
        () => alert('Gagal membaca GPS. Silakan pastikan izin lokasi aktif.')
    );
}
</script>
@endpush
