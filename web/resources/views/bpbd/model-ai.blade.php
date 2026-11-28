@extends('layouts.app')

@section('content')
@php
    $activeModel = $publishedModel ?? $models->first();
    $m = $activeModel?->metrics_json ?? [];
    $cv = $m['cv_5fold'] ?? [];
    $val79 = $m['groundsource_79_validation'] ?? [];
    $valDist = $m['routine_flood_districts_check'] ?? [];
    $featImp = $activeModel?->feature_importance_json ?? [];
@endphp

<div class="p-4 lg:p-6 max-w-7xl mx-auto space-y-5">
    {{-- Header --}}
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm flex flex-wrap items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-emerald-50 text-[#1B5E37] border border-emerald-200">
                    Transparansi & Validasi Ilmiah Model ML
                </span>
                <span class="font-mono-num text-xs font-semibold text-slate-600">{{ $activeModel?->version ?? 'RF-v1.2-Relatif120m' }}</span>
            </div>
            <h1 class="text-xl font-bold text-slate-900 mt-1">Evaluasi Model Random Forest & Validasi Spasial Kabupaten Sambas</h1>
            <p class="text-xs text-slate-500 mt-0.5">
                Metrik 10-Seed 5-Fold Spatial Block Cross-Validation, penapisan Majority Filter 5×5 (~120 m), dan uji tumpangsusun 79 titik historis Groundsource.
            </p>
        </div>

        <div class="flex items-center gap-2">
            @if($activeModel)
                <form action="{{ route('bpbd.model-ai.publish', $activeModel) }}" method="POST">
                    @csrf
                    <button type="submit" class="px-3.5 py-2 rounded-lg bg-[#1B5E37] hover:bg-[#14492A] text-white text-xs font-semibold shadow-sm transition">
                        Publikasikan Model ke Peta Publik
                    </button>
                </form>
            @endif
            <a href="{{ route('bpbd.dashboard') }}" class="px-3.5 py-2 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                ← Command Center
            </a>
        </div>
    </div>

    {{-- Top Metrics Row (10-Seed Spatial Block CV) --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">ROC-AUC (10-Seed Spatial CV)</span>
            <p class="text-2xl font-bold font-mono-num text-[#1B5E37] mt-1.5">
                {{ number_format((float)($m['auc_roc'] ?? 0.727), 3) }}
                <span class="text-sm font-normal text-slate-500">± {{ number_format((float)($cv['roc_auc_std'] ?? 0.055), 3) }}</span>
            </p>
            <p class="text-[11px] text-slate-500 mt-1">Rentang 10 seed: <span class="font-mono-num">{{ $cv['roc_auc_min'] ?? '0.640' }} – {{ $cv['roc_auc_max'] ?? '0.807' }}</span></p>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">F1-Score & Akurasi CV</span>
            <p class="text-2xl font-bold font-mono-num text-slate-900 mt-1.5">
                {{ number_format((float)($m['f1_score'] ?? 0.678), 3) }}
                <span class="text-sm font-normal text-slate-500">± {{ number_format((float)($cv['f1_std'] ?? 0.023), 3) }}</span>
            </p>
            <p class="text-[11px] text-slate-500 mt-1">Akurasi rata-rata: <span class="font-mono-num">{{ number_format((float)($m['accuracy'] ?? 0.662), 3) }} ± {{ number_format((float)($cv['accuracy_std'] ?? 0.030), 3) }}</span></p>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Validasi 79 Titik Historis</span>
            <p class="text-2xl font-bold font-mono-num text-rose-700 mt-1.5">
                {{ $val79['pct_in_tinggi'] ?? '88.6' }}%
                <span class="text-xs font-normal text-slate-500">({{ $val79['in_tinggi'] ?? 70 }}/79 Titik)</span>
            </p>
            <p class="text-[11px] text-slate-500 mt-1">Tinggi + Sedang: <strong class="font-mono-num text-slate-800">{{ $val79['pct_in_tinggi_or_sedang'] ?? '98.7' }}% (78/79)</strong></p>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Ambang Kuantil Piksel Peta</span>
            <p class="text-lg font-bold font-mono-num text-slate-900 mt-2">
                Q33 = {{ number_format((float)($m['quantile_thresholds']['q33_rendah_sedang'] ?? 0.3918), 3) }} · Q67 = {{ number_format((float)($m['quantile_thresholds']['q67_sedang_tinggi'] ?? 0.5318), 3) }}
            </p>
            <p class="text-[11px] text-slate-500 mt-1">Dihitung dari <span class="font-mono-num">{{ number_format((int)($m['valid_land_pixels'] ?? 375907)) }}</span> piksel daratan</p>
        </div>
    </div>

    {{-- Split View: Preview Map Image + Feature Importance & Methodological Notes --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        {{-- Left: High-Res Scientific Validation Map Preview --}}
        <div class="lg:col-span-7 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                <div>
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-700">Peta Kerawanan Banjir Relatif & Tumpangsusun 79 Titik Groundsource</h2>
                    <p class="text-[11px] text-slate-500">Resolusi ~120 m · Majority Filter 5×5 · HydroRIVERS Clipped · Water Body Masked</p>
                </div>
                <a href="{{ asset('data/peta_kerawanan_sambas_preview.png') }}" target="_blank" class="text-xs font-semibold text-[#1B5E37] hover:underline">Buka Ukuran Penuh ↗</a>
            </div>
            <div class="p-4 bg-slate-50 flex items-center justify-center">
                <img src="{{ asset('data/peta_kerawanan_sambas_preview.png') }}?v={{ time() }}" alt="Peta Validasi Kerawanan Banjir Kabupaten Sambas" class="w-full rounded-lg border border-slate-200 shadow-sm">
            </div>
        </div>

        {{-- Right: Feature Importance & Validation Details --}}
        <div class="lg:col-span-5 space-y-5">
            {{-- Feature Importance --}}
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Kontribusi Fitur Geospasial (Feature Importance)</h2>
                <p class="text-[11px] text-slate-500 mb-4">Bobot kontribusi 5 prediktor fisik pada Random Forest (300 pohon, max_depth=8).</p>

                <div class="space-y-3 text-xs">
                    @foreach($featImp as $key => $val)
                        @php
                            $numVal = (float) $val;
                            $pct = $numVal <= 1.0 ? round($numVal * 100, 1) : round($numVal, 1);
                        @endphp
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <span class="font-semibold text-slate-700">{{ $key }}</span>
                                <span class="font-mono-num font-bold text-slate-900">{{ $pct }}%</span>
                            </div>
                            <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
                                <div class="h-full bg-[#1B5E37]" style="width: {{ min(100, $pct) }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Routine Flood Districts Validation --}}
            @if(!empty($valDist))
                <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Validasi 5 Kecamatan Rawan Banjir Rutin</h2>
                    <p class="text-[11px] text-slate-500 mb-3">Kesesuaian klasifikasi desa dengan riwayat banjir tahunan BPBD Kab. Sambas.</p>

                    <div class="divide-y divide-slate-200 text-xs">
                        @foreach($valDist as $dName => $dStat)
                            <div class="py-2 flex items-center justify-between">
                                <span class="font-bold text-slate-800">Kec. {{ $dName }} ({{ $dStat['total_desa'] ?? 0 }} Desa)</span>
                                <div class="flex items-center gap-1.5 font-mono-num text-[11px]">
                                    <span class="px-2 py-0.5 rounded bg-rose-50 text-rose-700 border border-rose-200 font-semibold">Tinggi: {{ $dStat['tinggi'] ?? 0 }}</span>
                                    <span class="px-2 py-0.5 rounded bg-amber-50 text-amber-700 border border-amber-200">Sedang: {{ $dStat['sedang'] ?? 0 }}</span>
                                    <span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200">Rendah: {{ $dStat['rendah'] ?? 0 }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Honest Methodological Disclaimers --}}
            <div class="bg-amber-50/70 rounded-xl border border-amber-200 p-4 text-xs text-slate-700 space-y-2">
                <p class="font-bold text-amber-900 uppercase tracking-wider text-[11px]">Catatan Metodologi & Keterbatasan Data</p>
                <p class="leading-relaxed">
                    <strong>1. Arti Kelas Kuantil Relatif:</strong> Kelas <em>Tinggi</em> adalah sepertiga teratas (33% piksel tertinggi) secara relatif di Kabupaten Sambas berdasarkan kuantil piksel peta daratan, bukan probabilitas banjir absolut (mengingat rasio sampel latih positif:negatif 1:1).
                </p>
                <p class="leading-relaxed">
                    <strong>2. Catatan Artefak DSM Timur:</strong> Copernicus GLO-30 adalah <em>Digital Surface Model</em> (DSM) yang mengukur tinggi tajuk vegetasi. Pada area bukaan lahan/perkebunan sawit di perbatasan timur (Sejangkung–Sajingan Besar), permukaan tanah terbuka terbaca lebih rendah dibanding hutan kanopi rapat di sekitarnya sehingga dapat menaikkan skor lokal. Evaluasi lanjutan disarankan menggunakan <strong>FABDEM</strong> (<em>Forest And Buildings removed DEM</em>).
                </p>
            </div>
        </div>
    </div>
</div>
@endsection
