@extends('layouts.app')

@section('title', 'Antrean Verifikasi — Operator Desa')

@section('content')
<div class="max-w-7xl mx-auto px-4 py-6 space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <h1 class="text-xl font-extrabold text-slate-900">Antrean Verifikasi · Desa {{ $village->name }}</h1>
            <p class="text-xs text-slate-500">Periksa laporan warga desa Anda, koreksi hasil AI bila perlu, lalu tentukan statusnya.</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-5 gap-4">
        <!-- Daftar Antrean -->
        <div class="lg:col-span-2 space-y-2.5">
            @forelse($reports as $report)
                <a href="{{ route('desa.verifikasi', ['report_id' => $report->id]) }}"
                   class="block bg-white border {{ $selectedReport && $selectedReport->id === $report->id ? 'border-[#1B6B3A] ring-2 ring-[#E4F0E7]' : 'border-slate-200' }} rounded-2xl p-4 space-y-1.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-extrabold text-slate-900">{{ $report->report_code }}</span>
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 text-slate-700">
                            {{ $statusLabels[$report->status] ?? $report->status }}
                        </span>
                    </div>
                    <p class="text-sm font-bold text-slate-800">{{ $report->waterLevelLabel() }}</p>
                    <p class="text-xs text-slate-600 line-clamp-2">{{ $report->description }}</p>
                    @if($report->is_duplicate_suspected)
                        <span class="inline-block px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800">
                            Potensi Duplikat (dekat &amp; waktu berdekatan)
                        </span>
                    @endif
                </a>
            @empty
                <div class="bg-white border border-slate-200 rounded-2xl p-6 text-sm text-slate-500">Belum ada laporan masuk.</div>
            @endforelse
        </div>

        <!-- Detail Pemeriksaan & Koreksi Gemini AI -->
        <div class="lg:col-span-3">
            @if($selectedReport)
                <form method="POST" action="{{ route('desa.verifikasi.update', $selectedReport) }}"
                      class="bg-white border border-slate-200 rounded-2xl p-5 space-y-4 shadow-sm">
                    @csrf
                    @method('PATCH')

                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                        <div>
                            <h2 class="text-lg font-extrabold text-slate-900">Detail {{ $selectedReport->report_code }}</h2>
                            <p class="text-xs text-slate-500">
                                Pelapor: {{ $selectedReport->reporter?->name ?? 'Anonim' }} · GPS: {{ $selectedReport->latitude }}, {{ $selectedReport->longitude }}
                            </p>
                        </div>
                        @if($selectedReport->is_duplicate_suspected)
                            <span class="px-3 py-1 rounded-full bg-amber-100 text-amber-800 text-xs font-bold">Rekomendasi Cek Duplikat</span>
                        @endif
                    </div>

                    @if($selectedReport->photo_path)
                        <img src="{{ asset('storage/' . $selectedReport->photo_path) }}" alt="Foto laporan" class="w-full max-h-60 object-cover rounded-xl border border-slate-200">
                    @endif

                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-sm text-slate-700">
                        <p class="text-xs font-bold text-slate-500 mb-1">Narasi Asli Laporan:</p>
                        <p>{{ $selectedReport->description }}</p>
                    </div>

                    <div class="p-4 rounded-xl bg-[#F2F8F4] border border-[#C6DACB] space-y-3">
                        <p class="text-xs font-extrabold text-[#1B6B3A]">Hasil Ekstraksi AI (Dapat Dikoreksi Petugas)</p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Dusun</label>
                                <input type="text" name="dusun" value="{{ old('dusun', $selectedReport->ai_extracted_json['dusun'] ?? 'Belum diketahui') }}"
                                       class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">RT / RW</label>
                                <input type="text" name="rt_rw" value="{{ old('rt_rw', $selectedReport->ai_extracted_json['rt_rw'] ?? 'Belum diketahui') }}"
                                       class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Tinggi Air Terverifikasi</label>
                            <select name="water_level" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                                @foreach($waterLevels as $k => $lbl)
                                    <option value="{{ $k }}" @selected($selectedReport->water_level === $k)>{{ $lbl }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Catatan Petugas untuk Pelapor</label>
                        <textarea name="verifier_note" rows="2" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">{{ old('verifier_note', $selectedReport->verifier_note) }}</textarea>
                    </div>

                    <div class="flex flex-wrap gap-2 pt-2">
                        <button type="submit" name="status" value="terverifikasi" class="px-4 py-2.5 rounded-xl bg-[#1B6B3A] text-white text-xs font-bold">
                            Verifikasi &amp; Setujui
                        </button>
                        <button type="submit" name="status" value="sedang_ditinjau" class="px-4 py-2.5 rounded-xl bg-sky-600 text-white text-xs font-bold">
                            Tandai Sedang Ditinjau
                        </button>
                        <button type="submit" name="status" value="memerlukan_perbaikan" class="px-4 py-2.5 rounded-xl bg-amber-500 text-white text-xs font-bold">
                            Minta Perbaikan
                        </button>
                        <button type="submit" name="status" value="ditolak" class="px-4 py-2.5 rounded-xl border border-red-300 text-red-700 text-xs font-bold">
                            Tolak
                        </button>
                    </div>
                </form>
            @endif
        </div>
    </div>
</div>
@endsection
