@extends('layouts.app')

@section('title', 'Analisis AI & Model — Command Dashboard BPBD')

@section('content')
@php
    $metaFile = public_path('data/model_metadata_seed.json');
    $fullMeta = is_file($metaFile) ? (json_decode((string) file_get_contents($metaFile), true) ?: []) : [];
    $visVal = $fullMeta['visual_validation'] ?? null;
    $limitations = $fullMeta['known_limitations_and_artifacts'] ?? [];
    $activeModel = $publishedModel ?? $models->first();
@endphp
<!-- Analisis AI & Model — Command Dashboard sesuai Mockup #3 (03_desktop_dashboard_admin_bpbd.png) -->
<div class="p-6 max-w-7xl mx-auto space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900">Analisis AI &amp; Model — Command Dashboard</h1>
            <p class="text-xs font-medium text-slate-500">Evaluasi faktor lingkungan penyebab banjir, validasi blok spasial, dan publikasi layer kerawanan</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ asset('data/peta_kerawanan_sambas_preview.png') }}" target="_blank"
               class="px-3.5 py-2 rounded-xl border border-slate-300 bg-white text-xs font-extrabold text-slate-700 hover:bg-slate-50">
                🖼️ Lihat Peta PNG (v1.2)
            </a>
            <a href="{{ route('bpbd.rekap.csv') }}"
               class="px-3.5 py-2 rounded-xl bg-[#14492A] text-white text-xs font-extrabold hover:bg-[#0F381F]">
                Unduh Rekap
            </a>
        </div>
    </div>

    <!-- Baris 4 Kartu KPI Atas (Persis Mockup #3) -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500">Total Laporan Masuk</span>
                <span class="px-2 py-0.5 rounded-full bg-[#E4F0E7] text-[#1B6B3A] text-[10px] font-extrabold">↗ Trend</span>
            </div>
            <p class="text-3xl font-extrabold text-slate-900 mt-1.5">{{ $kpis['total_reports'] ?? 0 }}</p>
        </div>

        <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500">Banjir Terverifikasi</span>
                <span class="text-sm">💧⚠️</span>
            </div>
            <p class="text-3xl font-extrabold text-slate-900 mt-1.5">{{ $kpis['verified_reports'] ?? 0 }}</p>
        </div>

        <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500">Desa Waspada/Siaga</span>
                <span class="w-3 h-3 rounded-full bg-amber-400 inline-block"></span>
            </div>
            <p class="text-3xl font-extrabold text-slate-900 mt-1.5">{{ $kpis['alert_villages'] ?? 0 }}</p>
        </div>

        <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500">Model Aktif</span>
                <span class="text-xs text-[#1B6B3A] font-extrabold">● Published</span>
            </div>
            <p class="text-xl font-extrabold text-slate-900 mt-2 truncate">{{ $activeModel?->version ?? 'RF v1.2' }}</p>
        </div>
    </div>

    @foreach($models as $model)
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <!-- Kolom Kiri (7/12): Feature Importance & Metrik Evaluasi Model (Persis Mockup #3) -->
        <div class="lg:col-span-7 space-y-5">
            <!-- Kartu Feature Importance Horizontal Bar Hijau Tua -->
            <div class="bg-white border border-slate-200 rounded-3xl p-6 shadow-2xs space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-extrabold text-slate-900">Faktor Penyebab Kerawanan (Feature Importance)</h2>
                    <span class="text-xs font-bold text-slate-400">Gini Importance</span>
                </div>

                <div class="space-y-3">
                    @foreach($model->feature_importance_json ?? [] as $feature => $weight)
                        <div class="grid grid-cols-12 items-center gap-3 text-xs">
                            <span class="col-span-4 font-bold text-slate-700 text-right pr-2">{{ $feature }}</span>
                            <div class="col-span-6 h-6 bg-slate-100 rounded-lg overflow-hidden flex items-center">
                                <div class="h-full bg-[#14492A] rounded-lg" style="width: {{ min(100, (float)$weight * 2.2) }}%"></div>
                            </div>
                            <span class="col-span-2 font-extrabold text-slate-900">{{ $weight }}%</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Kartu Metrik Random Forest (10-Seed Spatial Block CV) & Validasi 79 Titik -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="bg-white border border-slate-200 rounded-3xl p-5 shadow-2xs space-y-3">
                    <div class="flex items-center justify-between">
                        <h3 class="text-base font-extrabold text-slate-900">Random Forest</h3>
                        <span class="px-2.5 py-0.5 rounded-full bg-[#E4F0E7] text-[#1B6B3A] text-xs font-extrabold">5-Fold Spatial CV</span>
                    </div>

                    <div class="space-y-2 text-xs">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-slate-600">AUC-ROC (10 Seed)</span>
                            <span class="px-3 py-1 rounded-full bg-[#14492A] text-white font-extrabold">{{ $model->metrics_json['auc_roc'] ?? '-' }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-slate-600">F1-Score</span>
                            <span class="px-3 py-1 rounded-full bg-[#14492A] text-white font-extrabold">{{ $model->metrics_json['f1_score'] ?? '-' }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-slate-600">Accuracy</span>
                            <span class="px-3 py-1 rounded-full bg-[#14492A] text-white font-extrabold">{{ $model->metrics_json['accuracy'] ?? '-' }}</span>
                        </div>
                        <div class="flex items-center justify-between pt-1 border-t border-slate-100">
                            <span class="font-semibold text-slate-500">Ambang Kuantil (Q33 / Q67)</span>
                            <span class="font-extrabold text-slate-800">{{ $model->metrics_json['threshold_q33'] ?? '0.392' }} / {{ $model->metrics_json['threshold_q67'] ?? '0.532' }}</span>
                        </div>
                    </div>
                </div>

                <div class="bg-white border border-slate-200 rounded-3xl p-5 shadow-2xs space-y-2.5 text-xs">
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-extrabold text-slate-900">Validasi 79 Titik Groundsource</h3>
                        <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-[#1B6B3A] text-[11px] font-extrabold">Tervalidasi</span>
                    </div>
                    <p class="text-slate-700">
                        • Di Zona <strong>Relatif Tinggi</strong>: <strong>{{ $visVal['positive_in_tinggi'] ?? 70 }}/{{ $visVal['positive_points_total'] ?? 79 }} ({{ $visVal['positive_in_tinggi_pct'] ?? 88.6 }}%)</strong>
                    </p>
                    <p class="text-slate-700">
                        • Di Zona <strong>Tinggi + Sedang</strong>: <strong>{{ ($visVal['positive_in_tinggi'] ?? 70) + ($visVal['positive_in_sedang'] ?? 8) }}/{{ $visVal['positive_points_total'] ?? 79 }} ({{ $visVal['positive_in_tinggi_or_sedang_pct'] ?? 98.7 }}%)</strong>
                    </p>
                    @if(!empty($visVal['routine_flood_districts']))
                        <div class="pt-1.5 border-t border-slate-100 space-y-0.5 text-[11px] text-slate-600">
                            @foreach($visVal['routine_flood_districts'] as $dName => $dStat)
                                <p>• <strong>{{ $dName }}</strong>: {{ $dStat['tinggi'] }} Tinggi, {{ $dStat['sedang'] }} Sedang ({{ $dStat['total_desa'] }} desa)</p>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Kolom Kanan (5/12): Publikasi Layer Kerawanan & Status Siaga Resmi (Persis Mockup #3) -->
        <div class="lg:col-span-5 space-y-5">
            <!-- Kartu Publikasi Layer Kerawanan -->
            <div class="bg-white border border-slate-200 rounded-3xl p-6 shadow-2xs space-y-3.5">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-extrabold text-slate-900">Publikasi Layer Kerawanan</h2>
                    <span class="px-3 py-1 rounded-full text-xs font-extrabold uppercase {{ $model->status === 'published' ? 'bg-[#E4F0E7] text-[#1B6B3A]' : 'bg-slate-200 text-slate-800' }}">
                        {{ $model->version }} · {{ strtoupper($model->status) }}
                    </span>
                </div>

                <p class="text-xs text-slate-600">
                    Dilatih: <strong>{{ $model->trained_at?->format('d M Y H:i') ?? '-' }}</strong> · File: <code>{{ $model->layer_file_path }}</code>
                </p>
                <p class="text-xs text-slate-500">{{ $model->dataset_info }}</p>

                <div class="flex flex-wrap gap-2 text-[11px] font-bold">
                    <a href="{{ asset('data/peta_kerawanan_sambas_preview.png') }}" target="_blank" class="px-2.5 py-1 rounded-lg bg-[#F2F8F4] text-[#1B6B3A] border border-[#C6DACB] hover:underline">
                        Pratinjau Peta PNG
                    </a>
                    <a href="{{ asset('data/kerawanan_raster_sambas.png') }}" target="_blank" class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 hover:underline">
                        Raster Overlay (~120m)
                    </a>
                    <a href="{{ asset('data/pemetaan_kode_desa_sambas.json') }}" target="_blank" class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 hover:underline">
                        Pemetaan 193 Kode Desa
                    </a>
                </div>

                <form method="POST" action="{{ route('bpbd.model-ai.publish', $model) }}">
                    @csrf
                    <button type="submit" class="w-full py-3 rounded-xl bg-[#14492A] hover:bg-[#0F381F] text-white text-xs font-extrabold shadow-xs transition">
                        Review &amp; Publikasikan Layer ke Peta Publik
                    </button>
                </form>
            </div>

            <!-- Kartu Status Siaga Resmi (Persis Mockup #3) -->
            <div class="bg-white border border-slate-200 rounded-3xl p-5 shadow-2xs space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-extrabold text-slate-900">Status Siaga Resmi</h2>
                    <a href="{{ route('bpbd.dashboard') }}" class="px-3 py-1 rounded-lg border border-slate-300 text-xs font-bold text-slate-700 hover:bg-slate-50">
                        Semua Desa
                    </a>
                </div>

                <div class="divide-y divide-slate-100 text-xs">
                    @foreach(($priorityVillages ?? collect())->take(5) as $pv)
                        <div class="py-2.5 flex items-center justify-between gap-2">
                            <span class="font-bold text-slate-800">Desa {{ $pv->name }}</span>
                            <form method="POST" action="{{ route('bpbd.status-siaga.update', $pv) }}" class="flex items-center gap-1.5">
                                @csrf
                                @method('PATCH')
                                <select name="official_alert_status" onchange="this.form.submit()"
                                        class="px-2.5 py-1 rounded-full text-xs font-extrabold capitalize border border-slate-200 {{ $pv->official_alert_status === 'normal' ? 'bg-emerald-100 text-[#1B6B3A]' : 'bg-amber-200 text-amber-900' }}">
                                    @foreach(\App\Models\Village::alertStatuses() as $k => $lbl)
                                        <option value="{{ $k }}" @selected($pv->official_alert_status === $k)>{{ ucfirst($k) }}</option>
                                    @endforeach
                                </select>
                            </form>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <!-- Catatan Metodologi & Keterbatasan Data DSM vs FABDEM -->
    @if(!empty($limitations))
    <div class="bg-amber-50/80 border border-amber-200 rounded-2xl p-4 text-xs space-y-1">
        <p class="font-extrabold text-amber-900">Catatan Metodologi &amp; Keterbatasan Data (Transparansi Ilmiah Model):</p>
        @foreach($limitations as $lim)
            <p class="text-slate-700">• {{ $lim }}</p>
        @endforeach
    </div>
    @endif
    @endforeach
</div>
@endsection
