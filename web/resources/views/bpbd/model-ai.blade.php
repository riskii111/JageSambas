@extends('layouts.app')

@section('title', 'Analisis AI & Publikasi Model — Admin BPBD')

@section('content')
<div class="space-y-5 w-full">

    <!-- 1. TOP HEADER BAR: KONSISTEN DENGAN IDENTITAS VISUAL JAGESAMBAS -->
    <header class="bg-white border border-[#C2CCDF] rounded-3xl p-3 md:py-2.5 md:px-4 shadow-sm flex items-center justify-between gap-2">
        <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-xl bg-[#1F2C5D] text-white flex items-center justify-center font-extrabold shadow-inner shrink-0 border border-[#3A539F]/40">
                <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                </svg>
            </div>
            <div>
                <h1 class="text-sm md:text-base font-extrabold text-[#1F2C5D] tracking-tight leading-tight">Analisis AI &amp; Publikasi Layer Kerawanan</h1>
                <p class="text-[10px] md:text-[11px] text-[#829FB6] font-medium leading-none">Admin BPBD memeriksa metrik model hasil pipeline teknis sebelum menyetujui publikasi ke Peta Publik</p>
            </div>
        </div>

        @include('components.profile-badge')
    </header>

    <div class="space-y-4">
        @foreach($models as $model)
            <div class="bg-white border border-[#C2CCDF] rounded-3xl p-5 space-y-4 shadow-xs">
                <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-[#EEF2F8]">
                    <div>
                        <div class="flex items-center gap-2">
                            <h2 class="text-base md:text-lg font-extrabold text-[#1F2C5D]">{{ $model->version }} · {{ $model->algorithm }}</h2>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold uppercase {{ $model->status === 'published' ? 'bg-[#EEF2F8] text-[#3A539F] border border-[#C2CCDF]' : 'bg-amber-100 text-amber-800 border border-amber-300' }}">
                                {{ $model->status }}
                            </span>
                        </div>
                        <p class="text-xs text-[#829FB6] mt-0.5">{{ $model->metrics_json['note'] ?? 'Metadata model evaluasi ML' }}</p>
                    </div>

                    @if($model->status !== 'published')
                        <form method="POST" action="{{ route('bpbd.model-ai.publish', $model) }}">
                            @csrf
                            <button type="submit" class="px-4 py-2 rounded-xl bg-[#3A539F] hover:bg-[#1F2C5D] text-white text-xs font-bold transition-all shadow-xs cursor-pointer">
                                Review &amp; Publikasikan
                            </button>
                        </form>
                    @endif
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="p-4 rounded-2xl bg-[#F7F9FC] border border-[#C2CCDF]/80 space-y-1.5 text-xs">
                        <p class="font-bold text-[#1F2C5D]">Ringkasan Metrik Evaluasi:</p>
                        @foreach($model->metrics_json as $k => $v)
                            @if($k !== 'note')
                                <div class="flex justify-between">
                                    <span class="uppercase text-[#829FB6] font-semibold">{{ $k }}</span>
                                    <span class="font-extrabold text-[#1F2C5D]">{{ $v }}</span>
                                </div>
                            @endif
                        @endforeach
                    </div>

                    <div class="p-4 rounded-2xl bg-[#F7F9FC] border border-[#C2CCDF]/80 space-y-2 text-xs">
                        <p class="font-bold text-[#1F2C5D]">Faktor Penyebab Kerawanan (Feature Importance):</p>
                        @foreach($model->feature_importance_json as $feature => $weight)
                            <div>
                                <div class="flex justify-between mb-0.5">
                                    <span class="font-semibold text-[#1F2C5D]">{{ $feature }}</span>
                                    <span class="font-bold text-[#3A539F]">{{ $weight }}%</span>
                                </div>
                                <div class="w-full h-2 rounded-full bg-[#EEF2F8] overflow-hidden">
                                    <div class="h-full bg-[#3A539F] rounded-full" style="width: {{ min(100, (int)$weight) }}%"></div>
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
