@extends('layouts.app')

@section('title', 'Analisis AI & Publikasi Model — Admin BPBD')

@section('content')
@php
    $metaFile = public_path('data/model_metadata_seed.json');
    $fullMeta = is_file($metaFile) ? (json_decode((string) file_get_contents($metaFile), true) ?: []) : [];
    $visVal = $fullMeta['visual_validation'] ?? null;
    $limitations = $fullMeta['known_limitations_and_artifacts'] ?? [];
@endphp
<div class="max-w-6xl mx-auto px-4 py-6 space-y-5">
    <div>
        <h1 class="text-xl font-extrabold text-slate-900">Analisis AI &amp; Publikasi Layer Kerawanan</h1>
        <p class="text-xs text-slate-500 mt-1">Admin BPBD memeriksa tanggal latih, dataset, variabel input, dan metrik sebelum menyetujui publikasi layer ke Peta Publik.</p>
    </div>

    <div class="space-y-4">
        @foreach($models as $model)
            <div class="bg-white border border-slate-200 rounded-2xl p-5 space-y-4 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <h2 class="text-lg font-extrabold text-slate-900">{{ $model->version }} · {{ $model->algorithm }}</h2>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold uppercase {{ $model->status === 'published' ? 'bg-[#E4F0E7] text-[#1B6B3A]' : 'bg-amber-100 text-amber-800' }}">
                                {{ $model->status }}
                            </span>
                        </div>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Tanggal Latih: {{ $model->trained_at?->format('d M Y H:i') ?? '-' }} · Layer: <code>{{ $model->layer_file_path ?? '-' }}</code>
                        </p>
                        <p class="text-xs text-slate-600 mt-0.5">Dataset: {{ $model->dataset_info ?? '-' }}</p>
                        <div class="flex flex-wrap gap-2 mt-2 text-[11px] font-semibold">
                            <a href="{{ asset('data/peta_kerawanan_sambas_preview.png') }}" target="_blank" class="px-2.5 py-1 rounded-lg bg-[#F2F8F4] text-[#1B6B3A] border border-[#C6DACB] hover:underline">Lihat Pratinjau Peta PNG</a>
                            <a href="{{ asset('data/kerawanan_raster_sambas.png') }}" target="_blank" class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 hover:underline">Raster Overlay (~120m)</a>
                            <a href="{{ asset('data/pemetaan_kode_desa_sambas.json') }}" target="_blank" class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 hover:underline">Tabel Pemetaan 193 Kode Desa</a>
                        </div>
                    </div>

                    @if($model->status !== 'published')
                        <form method="POST" action="{{ route('bpbd.model-ai.publish', $model) }}">
                            @csrf
                            <button type="submit" class="px-4 py-2 rounded-xl bg-[#1B6B3A] text-white text-xs font-bold">
                                Review &amp; Publikasikan
                            </button>
                        </form>
                    @endif
                </div>

                @if($model->input_variables_json)
                    <div class="flex flex-wrap gap-1.5">
                        @foreach($model->input_variables_json as $var)
                            <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-700 text-[11px] font-semibold">{{ $var }}</span>
                        @endforeach
                    </div>
                @endif

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-1.5 text-xs">
                        <p class="font-bold text-slate-700">Ringkasan Metrik Evaluasi:</p>
                        @foreach($model->metrics_json as $k => $v)
                            @if($k !== 'note')
                                <div class="flex justify-between">
                                    <span class="uppercase text-slate-500">{{ $k }}</span>
                                    <span class="font-bold text-slate-900">{{ $v }}</span>
                                </div>
                            @endif
                        @endforeach
                        @if(isset($model->metrics_json['note']))
                            <p class="text-[11px] text-slate-500 pt-1 border-t border-slate-200">{{ $model->metrics_json['note'] }}</p>
                        @endif
                    </div>

                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2 text-xs">
                        <p class="font-bold text-slate-700">Faktor Penyebab Kerawanan (Feature Importance):</p>
                        @foreach($model->feature_importance_json as $feature => $weight)
                            <div>
                                <div class="flex justify-between mb-0.5">
                                    <span class="font-semibold text-slate-700">{{ $feature }}</span>
                                    <span class="font-bold text-[#1B6B3A]">{{ $weight }}%</span>
                                </div>
                                <div class="w-full h-2 rounded-full bg-slate-200 overflow-hidden">
                                    <div class="h-full bg-[#1B6B3A]" style="width: {{ min(100, (float)$weight) }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                @if($visVal)
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2">
                        <div class="p-3.5 rounded-xl bg-[#F2F8F4] border border-[#C6DACB] space-y-1.5 text-xs">
                            <p class="font-bold text-[#1B6B3A]">Validasi Visual &amp; Spasial (79 Titik Positif &amp; 5 Kec. Rawan):</p>
                            <p class="text-slate-700">
                                • Titik Positif di Zona <strong>Relatif Tinggi</strong>: <strong>{{ $visVal['positive_in_tinggi'] ?? 0 }}/{{ $visVal['positive_points_total'] ?? 79 }} ({{ $visVal['positive_in_tinggi_pct'] ?? 0 }}%)</strong>
                            </p>
                            <p class="text-slate-700">
                                • Titik Positif di Zona <strong>Tinggi + Sedang</strong>: <strong>{{ ($visVal['positive_in_tinggi'] ?? 0) + ($visVal['positive_in_sedang'] ?? 0) }}/{{ $visVal['positive_points_total'] ?? 79 }} ({{ $visVal['positive_in_tinggi_or_sedang_pct'] ?? 0 }}%)</strong>
                            </p>
                            @if(!empty($visVal['routine_flood_districts']))
                                <div class="pt-1 border-t border-[#C6DACB] space-y-0.5 text-[11px] text-slate-600">
                                    @foreach($visVal['routine_flood_districts'] as $dName => $dStat)
                                        <p>• <strong>Kec. {{ $dName }}</strong> ({{ $dStat['total_desa'] }} desa): Tinggi {{ $dStat['tinggi'] }}, Sedang {{ $dStat['sedang'] }}, Rendah {{ $dStat['rendah'] }}</p>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        <div class="p-3.5 rounded-xl bg-amber-50/70 border border-amber-200 space-y-1.5 text-xs">
                            <p class="font-bold text-amber-900">Catatan Metodologi &amp; Keterbatasan Data (DSM vs Bare-Earth):</p>
                            <p class="text-[11px] text-slate-700">
                                • <strong>Kerawanan Relatif:</strong> {{ $fullMeta['class_thresholds']['meaning'] ?? '' }}
                            </p>
                            @foreach($limitations as $lim)
                                <p class="text-[11px] text-slate-600">• {{ $lim }}</p>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        @endforeach
    </div>
</div>
@endsection
