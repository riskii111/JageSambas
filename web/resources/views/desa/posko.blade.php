@extends('layouts.app')

@section('title', 'Posko & Evakuasi — Operator Desa')

@section('content')
<div class="max-w-6xl mx-auto px-4 py-6 grid grid-cols-1 lg:grid-cols-2 gap-5">
    <div class="bg-white border border-slate-200 rounded-2xl p-5 space-y-3">
        <h1 class="text-lg font-extrabold text-slate-900">Posko Evakuasi — Desa {{ $village->name }}</h1>
        <div class="space-y-2.5">
            @forelse($posts as $post)
                <div class="p-3.5 rounded-xl border border-slate-200 bg-slate-50 flex items-center justify-between">
                    <div>
                        <p class="font-bold text-sm text-slate-900">{{ $post->name }}</p>
                        <p class="text-xs text-slate-500">Terisi {{ $post->occupancy }} / {{ $post->capacity }} jiwa · Koordinat {{ $post->latitude }}, {{ $post->longitude }}</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $post->status === 'aktif' ? 'bg-[#E4F0E7] text-[#1B6B3A]' : 'bg-amber-100 text-amber-800' }}">
                        {{ ucfirst($post->status) }}
                    </span>
                </div>
            @empty
                <p class="text-sm text-slate-500">Belum ada posko terdaftar di desa ini.</p>
            @endforelse
        </div>
    </div>

    <div class="bg-white border border-slate-200 rounded-2xl p-5">
        <h2 class="text-lg font-extrabold text-slate-900 mb-3">Tambah Posko Evakuasi Desa</h2>
        <form method="POST" action="{{ route('desa.posko.store') }}" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Nama Posko</label>
                <input type="text" name="name" required placeholder="Contoh: Balai Desa Tebas Kuala" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Latitude</label>
                    <input type="text" name="latitude" value="{{ $village->latitude }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Longitude</label>
                    <input type="text" name="longitude" value="{{ $village->longitude }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Kapasitas</label>
                    <input type="number" name="capacity" value="100" min="1" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Terisi</label>
                    <input type="number" name="occupancy" value="0" min="0" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Status</label>
                    <select name="status" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        <option value="aktif">Aktif</option>
                        <option value="penuh">Penuh</option>
                        <option value="nonaktif">Nonaktif</option>
                    </select>
                </div>
            </div>
            <button type="submit" class="w-full py-2.5 rounded-xl bg-[#1B6B3A] text-white text-sm font-bold">Simpan Posko</button>
        </form>
    </div>
</div>
@endsection
