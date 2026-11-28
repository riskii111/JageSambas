@extends('layouts.app')

@section('title', 'Analisis AI & Publikasi Model — Admin BPBD')

@section('content')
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
            </div>
        @endforeach
    </div>
</div>
@endsection
