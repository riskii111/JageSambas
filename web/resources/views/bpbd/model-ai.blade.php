@extends('layouts.app')

@section('title', 'Analisis AI & Publikasi Model | Admin BPBD')

@section('content')
<div class="space-y-5 w-full">

    <!-- 1. TOP HEADER BAR: KONSISTEN DENGAN IDENTITAS VISUAL JAGESAMBAS -->
    <header class="bg-white border border-[#E5E9F0] rounded-2xl px-4 py-3 shadow-2xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5">
        <div class="flex items-center gap-3 min-w-0 w-full sm:w-auto sm:flex-1">
            <div class="w-9 h-9 rounded-xl bg-[#162A45] text-[#FDBA74] flex items-center justify-center font-extrabold shadow-inner shrink-0 border border-[#162A45]">
                <svg class="w-4 h-4 text-[#FDBA74]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                </svg>
            </div>
            <div class="min-w-0">
                <h1 class="text-sm md:text-base font-extrabold text-[#162A45] tracking-tight leading-tight sm:truncate">Analisis AI &amp; Publikasi Layer Kerawanan</h1>
                <p class="text-[11px] text-[#5A6B82] font-medium leading-snug mt-0.5 sm:truncate">Admin BPBD memeriksa metrik model hasil pipeline teknis sebelum menyetujui publikasi ke Peta Publik</p>
            </div>
        </div>

        <div class="flex items-center justify-end gap-2 w-full sm:w-auto shrink-0">
            <a href="{{ route('bpbd.dashboard') }}"
               class="w-full sm:w-auto justify-center h-9 sm:h-10 px-3.5 rounded-xl border border-[#DCE3EC] bg-[#F8F9FB] hover:bg-[#162A45] text-[#162A45] hover:text-white text-xs font-bold transition-colors inline-flex items-center gap-1.5 whitespace-nowrap">
                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                <span>Kembali ke Dashboard</span>
            </a>
            @include('components.profile-badge')
        </div>
    </header>

    <!-- FORM UNGGAH / TAMBAH DRAF MODEL AI BARU -->
    <div class="bg-white border border-[#E5E9F0] rounded-3xl p-5 shadow-xs space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-[#F5F7FA]">
            <div>
                <h2 class="text-sm font-extrabold text-[#162A45]">Unggah / Tambah Draf Model Kerawanan Baru</h2>
                <p class="text-[11px] text-[#5A6B82]">Simpan metadata evaluasi &amp; layer GeoJSON sebagai draf sebelum dipublikasikan ke Peta Publik</p>
            </div>
        </div>

        <form method="POST" action="{{ route('bpbd.model-ai.store') }}" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-4 gap-3 text-xs">
            @csrf
            <div>
                <label class="block font-bold text-[#162A45] mb-1">Versi Model</label>
                <input type="text" name="version" value="{{ old('version') }}" required placeholder="Contoh: RF-v2.1"
                       class="w-full rounded-xl border border-[#E5E9F0] px-3 py-2 text-xs text-[#162A45]">
            </div>
            <div>
                <label class="block font-bold text-[#162A45] mb-1">Algoritma</label>
                <input type="text" name="algorithm" value="{{ old('algorithm', 'Random Forest') }}" required
                       class="w-full rounded-xl border border-[#E5E9F0] px-3 py-2 text-xs text-[#162A45]">
            </div>
            <div>
                <label class="block font-bold text-[#162A45] mb-1">AUC-ROC (0–1)</label>
                <input type="number" step="0.001" min="0" max="1" name="auc_roc" value="{{ old('auc_roc') }}" placeholder="0.825"
                       class="w-full rounded-xl border border-[#E5E9F0] px-3 py-2 text-xs text-[#162A45]">
            </div>
            <div>
                <label class="block font-bold text-[#162A45] mb-1">F1-Score (0–1)</label>
                <input type="number" step="0.001" min="0" max="1" name="f1_score" value="{{ old('f1_score') }}" placeholder="0.790"
                       class="w-full rounded-xl border border-[#E5E9F0] px-3 py-2 text-xs text-[#162A45]">
            </div>
            <div class="md:col-span-2">
                <label class="block font-bold text-[#162A45] mb-1">Info Dataset &amp; Catatan Evaluasi</label>
                <input type="text" name="dataset_info" value="{{ old('dataset_info') }}" placeholder="Misal: Groundsource + FABDEM 30m + Curah Hujan BMKG"
                       class="w-full rounded-xl border border-[#E5E9F0] px-3 py-2 text-xs text-[#162A45]">
            </div>
            <div>
                <label class="block font-bold text-[#162A45] mb-1">Berkas Layer (.geojson/.json)</label>
                <input type="file" name="layer_file" accept=".geojson,.json,application/json"
                       class="w-full rounded-xl border border-[#E5E9F0] px-2.5 py-1.5 text-xs text-[#162A45] bg-[#F8F9FB]">
            </div>
            <div class="flex items-end">
                <button type="submit" class="w-full py-2 px-4 rounded-xl bg-[#162A45] hover:bg-[#1E3A5F] text-white text-xs font-extrabold cursor-pointer transition-all">
                    Simpan Draf Model
                </button>
            </div>
        </form>
    </div>

    <div class="space-y-4">
        @php
            $metricLabelMap = [
                'auc_roc' => 'AUC-ROC',
                'f1_score' => 'F1-Score',
                'accuracy' => 'Akurasi',
                'seeds_evaluated' => 'Jumlah Seed Uji',
                'spatial_folds' => 'Validasi Blok Spasial',
                'block_size_deg' => 'Ukuran Blok (°)',
                'sample_ratio' => 'Rasio Sampel',
                'threshold_source' => 'Sumber Ambang Kelas',
                'threshold_q33' => 'Ambang Rendah–Sedang (Q33)',
                'threshold_q67' => 'Ambang Sedang–Tinggi (Q67)',
                'smoothing_filter' => 'Filter Penghalusan',
                'pos_points_in_tinggi' => 'Titik Banjir di Kelas Tinggi',
                'pos_points_in_tinggi_sedang' => 'Titik Banjir di Tinggi & Sedang',
            ];
            $headlineKeys = ['auc_roc', 'f1_score', 'accuracy'];
        @endphp
        @foreach($models as $model)
            @php
                $rawMetrics = is_array($model->metrics_json) ? $model->metrics_json : [];
                $headlineMetrics = [];
                $detailMetrics = [];
                foreach ($rawMetrics as $mk => $mv) {
                    if ($mk === 'note') {
                        continue;
                    }
                    if (in_array($mk, $headlineKeys, true)) {
                        $headlineMetrics[$mk] = $mv;
                    } else {
                        $detailMetrics[$mk] = $mv;
                    }
                }
                $sortedFeatures = is_array($model->feature_importance_json) ? $model->feature_importance_json : [];
                arsort($sortedFeatures, SORT_NUMERIC);
                $topFeatureName = array_key_first($sortedFeatures);
                $topFeatureVal = $topFeatureName !== null ? $sortedFeatures[$topFeatureName] : null;
                $totalFeatureWeight = array_sum(array_map('floatval', $sortedFeatures));
            @endphp
            <div class="bg-white border border-[#E5E9F0] rounded-3xl p-5 space-y-4 shadow-xs">
                <div class="flex flex-wrap items-start justify-between gap-3 pb-3 border-b border-[#EEF2F6]">
                    <div class="flex-1 min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-base md:text-lg font-extrabold text-[#162A45]">{{ $model->version }} · {{ $model->algorithm }}</h2>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold uppercase tracking-wide border {{ $model->status === 'published' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-amber-50 text-amber-800 border-amber-300' }}">
                                {{ $model->status === 'published' ? 'Published' : $model->status }}
                            </span>
                        </div>
                        <p class="text-xs text-[#5A6B82] mt-1 leading-relaxed">{{ $rawMetrics['note'] ?? 'Metadata model evaluasi ML' }}</p>
                    </div>

                    @if($model->status !== 'published')
                        <form method="POST" action="{{ route('bpbd.model-ai.publish', $model) }}" class="shrink-0">
                            @csrf
                            <button type="submit" class="h-9 px-4 rounded-xl bg-[#162A45] hover:bg-[#1E3A5F] text-white text-xs font-bold transition-all shadow-xs cursor-pointer">
                                Review &amp; Publikasikan
                            </button>
                        </form>
                    @endif
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-stretch">
                    <!-- Kiri (7 kol): Ringkasan Metrik Evaluasi Terstruktur -->
                    <div class="lg:col-span-7 p-4 rounded-2xl bg-[#F8F9FB] border border-[#E5E9F0] flex flex-col gap-3 text-xs">
                        <div class="flex items-center justify-between gap-2">
                            <p class="font-extrabold text-[#162A45]">Ringkasan Metrik Evaluasi</p>
                            <span class="text-[11px] font-semibold text-[#5A6B82]">Validasi Spasial Anti-Leakage</span>
                        </div>

                        @if(!empty($headlineMetrics))
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                                @foreach($headlineMetrics as $hk => $hv)
                                    @php
                                        $hvStr = is_scalar($hv) ? trim((string) $hv) : json_encode($hv);
                                        $hvParts = preg_split('/\s*(?:\+\/-|±)\s*/u', $hvStr, 2);
                                        $hvMain = $hvParts[0] ?? $hvStr;
                                        $hvStd = $hvParts[1] ?? null;
                                    @endphp
                                    <div class="rounded-xl bg-white border border-[#E5E9F0] px-3 py-2.5 text-center shadow-2xs">
                                        <span class="block text-[11px] font-bold uppercase tracking-wider text-[#5A6B82]">{{ $metricLabelMap[$hk] ?? strtoupper($hk) }}</span>
                                        <div class="mt-1 flex items-baseline justify-center gap-1 font-mono-num">
                                            <span class="text-base font-black text-[#162A45]">{{ $hvMain }}</span>
                                            @if($hvStd !== null && $hvStd !== '')
                                                <span class="text-[11px] font-semibold text-[#64748B]">± {{ $hvStd }}</span>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        @if(!empty($detailMetrics))
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                @foreach($detailMetrics as $dk => $dv)
                                    @php
                                        $dvStr = is_scalar($dv) ? trim((string) $dv) : json_encode($dv);
                                        $isLongVal = mb_strlen($dvStr) > 22;
                                        $isHitRate = in_array($dk, ['pos_points_in_tinggi', 'pos_points_in_tinggi_sedang'], true);
                                    @endphp
                                    <div class="{{ $isLongVal ? 'sm:col-span-2' : '' }} flex items-center justify-between gap-3 rounded-xl bg-white border border-[#E5E9F0]/90 px-3 py-2">
                                        <span class="text-[11px] font-medium text-[#5A6B82] shrink-0">
                                            {{ $metricLabelMap[$dk] ?? ucwords(str_replace('_', ' ', (string) $dk)) }}
                                        </span>
                                        <span class="text-[11px] font-extrabold text-right font-mono-num {{ $isHitRate ? 'text-emerald-700' : 'text-[#162A45]' }}">
                                            {{ $dvStr }}
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <!-- Kanan (5 kol): Faktor Penyebab Kerawanan (Urut Terbesar -> Terkecil) -->
                    <div class="lg:col-span-5 p-4 rounded-2xl bg-[#F8F9FB] border border-[#E5E9F0] flex flex-col gap-3 text-xs">
                        <div class="flex items-center justify-between gap-2">
                            <p class="font-extrabold text-[#162A45]">Faktor Penyebab Kerawanan</p>
                            <span class="text-[11px] font-semibold text-[#5A6B82]">Feature Importance</span>
                        </div>

                        @if(!empty($sortedFeatures))
                            <div class="space-y-3">
                                @foreach($sortedFeatures as $feature => $weight)
                                    @php
                                        $pct = round((float) $weight, 1);
                                        $barWidth = min(100, max(4, (float) $weight));
                                        $isDominant = $loop->first;
                                    @endphp
                                    <div class="space-y-1">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="inline-flex items-center gap-1.5 min-w-0">
                                                <span class="w-4 h-4 rounded-md text-[11px] font-extrabold flex items-center justify-center shrink-0 {{ $isDominant ? 'bg-[#FFF3E8] text-[#C2410C] border border-[#FDBA74]/70' : 'bg-white text-[#5A6B82] border border-[#E5E9F0]' }}">
                                                    {{ $loop->iteration }}
                                                </span>
                                                <span class="font-bold text-[#162A45] truncate">{{ $feature }}</span>
                                            </span>
                                            <span class="font-extrabold font-mono-num shrink-0 {{ $isDominant ? 'text-[#C2410C]' : 'text-[#162A45]' }}">
                                                {{ number_format($pct, 1) }}%
                                            </span>
                                        </div>
                                        <div class="w-full h-2.5 rounded-full bg-[#E2E8F0] overflow-hidden">
                                            <div class="h-full rounded-full {{ $isDominant ? 'bg-[#F26513]' : 'bg-[#162A45]' }}"
                                                 style="width: {{ $barWidth }}%"></div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <div class="mt-auto pt-3 border-t border-[#E5E9F0] flex flex-wrap items-center justify-between gap-2 text-[11px] text-[#5A6B82]">
                                <span>Faktor dominan: <strong class="text-[#162A45]">{{ $topFeatureName }}</strong></span>
                                <span class="font-bold font-mono-num text-[#162A45]">Total {{ number_format($totalFeatureWeight, 0) }}%</span>
                            </div>
                        @else
                            <p class="text-[11px] text-[#5A6B82]">Belum ada rincian feature importance pada draf ini.</p>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    @if(!empty($lstmModel))
        @php
            $lmInfo = $lstmModel['model_info'] ?? [];
            $lmSplit = $lmInfo['split'] ?? [];
            $lmArch = $lmInfo['architecture'] ?? [];
            $lmMetrics = $lstmModel['metrics_holdout_2024_2025']['discharge_regression'] ?? [];
            $lmAuc = $lstmModel['metrics_holdout_2024_2025']['bpbd_flood_day_roc_auc'] ?? [];
            $lmWaves = $lstmModel['metrics_holdout_2024_2025']['bpbd_wave_hindcasts'] ?? [];
            $lmStationNames = [
                'hilir_sambas_besar' => 'Hilir Sambas Besar (Tebas–Pemangkat)',
                'tengah_sambas' => 'Tengah Sambas (Sejangkung–Sambas)',
                'das_selakau' => 'DAS Selakau (Selakau–Selakau Timur)',
            ];
        @endphp
        <div class="bg-white border border-[#E5E9F0] rounded-3xl p-5 shadow-xs space-y-4">
            <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-3 pb-3 border-b border-[#EEF2F6]">
                <div class="flex-1 min-w-0 space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-base md:text-lg font-extrabold text-[#162A45]">
                            Model 2: {{ $lmInfo['version'] ?? 'LSTM-v1.0-GloFAS-BMKG' }} · Prediksi Banjir Kiriman 3 Hari
                        </h2>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold uppercase bg-sky-50 text-sky-800 border border-sky-200 whitespace-nowrap">
                            Prediksi H+1 s/d H+3
                        </span>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold uppercase bg-emerald-50 text-emerald-800 border border-emerald-200 whitespace-nowrap"
                              title="{{ $lmArch['inference_runtime'] ?? 'Pure-PHP Native' }}">
                            Native PHP
                        </span>
                    </div>
                    <p class="text-xs text-[#5A6B82]">
                        Memprediksi debit sungai &amp; potensi banjir kiriman DAS Sambas–Selakau. Berpasangan dengan Model 1 ({{ $lmInfo['paired_spatial_model'] ?? 'RF-v2.0-FABDEM120m' }}).
                    </p>
                </div>
                @if(!empty($lstmForecast))
                    @php
                        $lfCode = strtolower((string) ($lstmForecast['overall_status_code'] ?? 'normal'));
                        $lfPill = match($lfCode) {
                            'awas' => 'bg-red-100 text-red-800 border-red-300',
                            'siaga' => 'bg-orange-100 text-orange-800 border-orange-300',
                            'waspada' => 'bg-amber-50 text-amber-800 border-amber-300',
                            default => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                        };
                    @endphp
                    <span class="px-3 py-1 rounded-full text-xs font-extrabold border uppercase whitespace-nowrap shrink-0 {{ $lfPill }}">
                        Status 3 Hari: {{ strtoupper($lfCode) }} ({{ number_format((float) ($lstmForecast['overall_risk_pct'] ?? 0), 1, ',', '.') }}%)
                    </span>
                @endif
            </div>

            <div class="flex flex-wrap gap-2 text-[11px] font-bold text-[#162A45]">
                <span class="px-2.5 py-1 rounded-xl bg-[#F8F9FB] border border-[#E5E9F0]">Riwayat: {{ $lmArch['lookback_days'] ?? 14 }} Hari</span>
                <span class="px-2.5 py-1 rounded-xl bg-[#F8F9FB] border border-[#E5E9F0]">{{ $lmArch['input_dim'] ?? 15 }} Faktor Cuaca &amp; Sungai</span>
                <span class="px-2.5 py-1 rounded-xl bg-[#F8F9FB] border border-[#E5E9F0]">Data Latih: 2016–2022</span>
                <span class="px-2.5 py-1 rounded-xl bg-[#F8F9FB] border border-[#E5E9F0]">Validasi: 2023</span>
                <span class="px-2.5 py-1 rounded-xl bg-emerald-50 text-emerald-900 border border-emerald-200">Uji Murni: 2024–2025 (Zero Leakage)</span>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-stretch text-xs">
                <!-- Kiri (7 kol): Akurasi Prediksi Debit Sungai 2024-2025 -->
                <div class="lg:col-span-7 bg-[#F8F9FB] border border-[#E5E9F0] rounded-2xl p-4 flex flex-col gap-2.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="font-extrabold text-[#162A45]">Akurasi Prediksi Debit Sungai (2024–2025)</p>
                        @if(!empty($lmAuc))
                            <span class="text-[11px] font-bold text-sky-900 bg-sky-50 border border-sky-200 px-2.5 py-0.5 rounded-full whitespace-nowrap"
                                  title="Kemampuan model membedakan hari banjir dan hari normal pada data BPBD 2024–2025">
                                Deteksi Banjir (AUC): H+1 {{ number_format((float) ($lmAuc['t+1'] ?? 0), 3, ',', '.') }} · H+3 {{ number_format((float) ($lmAuc['t+3'] ?? 0), 3, ',', '.') }}
                            </span>
                        @endif
                    </div>
                    <p class="md:hidden text-[11px] text-[#5A6B82] flex items-center gap-1">Geser tabel ke samping untuk melihat semua metrik &rarr;</p>
                    <div class="native-table-scroll">
                        <table class="w-full text-left text-[11px] border-collapse">
                            <thead>
                                <tr class="border-b border-[#DCE3EC] text-[#5A6B82]">
                                    <th class="native-sticky-col bg-[#F8F9FB] py-1.5 pr-2 font-bold whitespace-nowrap">Aliran Sungai</th>
                                    <th class="py-1.5 px-2 font-bold">Hari</th>
                                    <th class="py-1.5 px-2 font-bold" title="Nash-Sutcliffe Efficiency (mendekati 1,0 = makin akurat)">Akurasi (NSE)</th>
                                    <th class="py-1.5 px-2 font-bold" title="Koefisien determinasi (mendekati 1,0 = makin cocok)">Kesesuaian (R&sup2;)</th>
                                    <th class="py-1.5 pl-2 font-bold" title="Rata-rata selisih debit prediksi vs aktual">Selisih (RMSE)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#E5E9F0]">
                                @foreach($lmMetrics as $stKey => $hRows)
                                    @foreach($hRows as $hKey => $mRow)
                                        <tr>
                                            <td class="native-sticky-col bg-[#F8F9FB] py-1.5 pr-2 font-bold text-[#162A45] whitespace-nowrap">{{ $lmStationNames[$stKey] ?? $stKey }}</td>
                                            <td class="py-1.5 px-2 font-mono font-bold text-[#C2410C]">{{ strtoupper(str_replace('t', 'H', (string) $hKey)) }}</td>
                                            <td class="py-1.5 px-2 font-mono font-extrabold text-[#162A45]">
                                                {{ number_format((float) ($mRow['nse'] ?? 0), 3, ',', '.') }}
                                                <span class="text-[#64748B] font-normal">({{ number_format((float) ($mRow['persistence_nse'] ?? 0), 3, ',', '.') }})</span>
                                            </td>
                                            <td class="py-1.5 px-2 font-mono">{{ number_format((float) ($mRow['r2'] ?? 0), 3, ',', '.') }}</td>
                                            <td class="py-1.5 pl-2 font-mono">{{ number_format((float) ($mRow['rmse_m3s'] ?? 0), 2, ',', '.') }} m&sup3;/s</td>
                                        </tr>
                                    @endforeach
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <p class="mt-auto pt-2 border-t border-[#E5E9F0]/80 text-[11px] text-[#5A6B82]">
                        NSE &amp; R&sup2; mendekati <strong>1,0</strong> = prediksi makin akurat · angka dalam kurung = pembanding pola harian.
                    </p>
                </div>

                <!-- Kanan (5 kol): Uji Hindcast Gelombang Banjir BPBD 2024-2025 -->
                <div class="lg:col-span-5 bg-[#F8F9FB] border border-[#E5E9F0] rounded-2xl p-4 flex flex-col gap-2.5">
                    <div>
                        <p class="font-extrabold text-[#162A45]">Uji Hindcast Gelombang Banjir BPBD 2024–2025</p>
                        <p class="text-[11px] text-[#5A6B82] mt-0.5">Simulasi mundur banjir nyata untuk mengecek seberapa awal peringatan muncul.</p>
                    </div>
                    <div class="space-y-2 max-h-72 overflow-y-auto pr-1">
                        @foreach($lmWaves as $wh)
                            @php
                                $leadSiaga = $wh['lead_days_siaga_before_escalation'] ?? null;
                                $pkStatus = strtoupper((string) ($wh['peak_predicted_status'] ?? 'normal'));
                            @endphp
                            <div class="bg-white border border-[#E5E9F0] rounded-xl px-3 py-2 space-y-1 text-[11px]">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-extrabold text-[#162A45]">{{ $wh['title'] ?? $wh['wave_id'] }}</span>
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-red-50 text-red-800 border border-red-200 shrink-0">
                                        {{ $pkStatus }} · {{ number_format((float) ($wh['peak_predicted_risk_pct'] ?? 0), 0) }}%
                                    </span>
                                </div>
                                <p class="text-[#475569]">
                                    Eskalasi BPBD: <strong>{{ $wh['escalation_date'] ?? '-' }}</strong> ({{ $wh['bpbd_villages_count'] ?? 0 }} desa)
                                    @if(!empty($wh['bpbd_max_depth_cm'])) · Genangan maks <strong>{{ number_format((float) $wh['bpbd_max_depth_cm'], 0) }} cm</strong> @endif
                                </p>
                                <p class="text-[11px] text-emerald-800 font-semibold">
                                    Sinyal Siaga LSTM: {{ $wh['first_siaga_date'] ?? '-' }}
                                    @if($leadSiaga !== null)
                                        ({{ $leadSiaga >= 0 ? "+{$leadSiaga} hari sebelum eskalasi" : "{$leadSiaga} hari" }})
                                    @endif
                                    · Puncak Hilir {{ number_format((float) ($wh['peak_predicted_hilir_m3s'] ?? 0), 0, ',', '.') }} m&sup3;/s
                                </p>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <p class="text-[11px] text-[#5A6B82] bg-[#FFF3E8]/70 border border-[#FDBA74]/40 rounded-2xl px-3.5 py-2 leading-relaxed">
                <strong>Transparansi Ilmiah:</strong> {{ $lmInfo['proxy_disclaimer'] ?? '' }}
                @if(!empty($bpbdEventsSummary['data_caveat']))
                    {{ $bpbdEventsSummary['data_caveat'] }}
                @endif
            </p>
        </div>
    @endif

    @if(!empty($bpbdValidation))
        <div class="bg-white border border-[#E5E9F0]/80 rounded-3xl p-5 shadow-sm space-y-4">
            <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-3">
                <div class="flex-1 min-w-0">
                    <h2 class="text-base font-extrabold text-[#162A45]">Validasi Eksternal Historis: Model ML vs Rekap Kejadian Banjir BPBD 2017–2025</h2>
                    <p class="text-xs text-[#64748B] mt-0.5">
                        Pengujian daya tangkap model ({{ $publishedModel?->version ?? 'RF-v2.0' }}) terhadap {{ $bpbdValidation['villages_flooded_total'] ?? 124 }} desa yang benar-benar pernah banjir pada catatan resmi BPBD Kab. Sambas.
                    </p>
                </div>
                <span class="px-3 py-1 rounded-full bg-[#F5F7FA] text-[#162A45] text-xs font-bold border border-[#E5E9F0] whitespace-nowrap shrink-0 self-start">
                    Ground-Truth 9 Tahun BPBD (Non-Leakage)
                </span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5 text-xs">
                <div class="p-4 rounded-2xl bg-[#F8F9FB] border border-[#E5E9F0]/80 space-y-1">
                    <p class="font-bold text-[#5A6B82]">Daya Tangkap (Recall) ML</p>
                    <p class="text-xl font-black text-[#162A45]">
                        {{ $bpbdValidation['ml_tinggi_sedang_count'] ?? 113 }} / {{ $bpbdValidation['villages_flooded_total'] ?? 124 }} Desa ({{ str_replace('.', ',', (string) ($bpbdValidation['ml_recall_pct'] ?? 91.1)) }}%)
                    </p>
                    <p class="text-[11px] text-[#475569]">
                        Terklasifikasi Tinggi ({{ $bpbdValidation['ml_tinggi_count'] ?? 87 }}) / Sedang ({{ $bpbdValidation['ml_sedang_count'] ?? 26 }}), dibanding {{ $bpbdValidation['krb_tinggi_sedang_count'] ?? 96 }}/{{ $bpbdValidation['villages_flooded_total'] ?? 124 }} ({{ str_replace('.', ',', (string) ($bpbdValidation['krb_recall_pct'] ?? 77.4)) }}%) pada KRB Bahaya.
                    </p>
                </div>

                <div class="p-4 rounded-2xl bg-[#F8F9FB] border border-[#E5E9F0]/80 space-y-1">
                    <p class="font-bold text-[#5A6B82]">Desa Paling Langganan (&ge;5 Thn)</p>
                    <p class="text-xl font-black text-emerald-700">
                        {{ $bpbdValidation['chronic_5y_ml_detected'] ?? 12 }} / {{ $bpbdValidation['chronic_5y_total'] ?? 13 }} Desa ({{ str_replace('.', ',', (string) ($bpbdValidation['chronic_5y_ml_recall_pct'] ?? 92.3)) }}%)
                    </p>
                    <p class="text-[11px] text-[#475569]">
                        10 desa kronis terpetakan langsung di kelas Tinggi &amp; 2 di Sedang; 1 pengecualian di hulu (Sabung, Subah).
                    </p>
                </div>

                <div class="p-4 rounded-2xl bg-amber-50/70 border border-amber-200 space-y-1">
                    <p class="font-bold text-amber-900">Titik Buta Hulu/Perbukitan ({{ $bpbdValidation['upstream_low_ml_count'] ?? 11 }} Desa / {{ str_replace('.', ',', (string) ($bpbdValidation['upstream_low_ml_pct'] ?? 8.9)) }}%)</p>
                    <p class="text-[11px] text-amber-900/90 leading-relaxed">
                        Seluruh {{ $bpbdValidation['upstream_low_ml_count'] ?? 11 }} desa banjir berkelas ML Rendah berada di hulu/perbukitan (<em>Sajingan Besar, Subah, Temajuk</em>) berkarakter banjir bandang/kiriman, sehingga JageSambas memadukan ML + KRB + Rekap Historis BPBD secara <em>multi-layer</em>.
                    </p>
                </div>
            </div>
        </div>
    @endif

    @if(!empty($krbVillages) && $krbVillages->isNotEmpty())
        <div class="bg-white border border-[#E5E9F0]/80 rounded-3xl p-5 shadow-sm space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-extrabold text-[#162A45]">Validasi Silang 193 Desa: Model ML vs KRB Resmi BPBD 2024–2028</h2>
                    <p class="text-xs text-[#64748B] mt-0.5">
                        Perbandingan kelas kerawanan relatif model ({{ $publishedModel?->version ?? 'RF-v2.0' }}) terhadap Indeks Bahaya, Kapasitas, &amp; Risiko Banjir KRB BPBD.
                    </p>
                </div>
                @if(!empty($krbValidation))
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <span class="px-3 py-1 rounded-full bg-[#F5F7FA] text-[#162A45] font-bold border border-[#E5E9F0]">
                            Terpetakan: {{ $krbValidation['villages_matched'] ?? $krbVillages->count() }}/193 Desa
                        </span>
                        <span class="px-3 py-1 rounded-full bg-emerald-50 text-emerald-800 font-bold border border-emerald-200">
                            Selisih &le;1 Kelas: {{ $krbValidation['within_one_class_pct'] ?? 0 }}%
                        </span>
                    </div>
                @endif
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-stretch">
                <!-- Kiri (5 kol): Peta Pratinjau dengan Header & Legenda HTML Tajam -->
                <div class="lg:col-span-5 min-w-0 rounded-2xl border border-[#E5E9F0] bg-white overflow-hidden flex flex-col shadow-2xs">
                    <div class="bg-[#162A45] text-white px-3.5 py-2.5 flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-xs font-extrabold leading-snug">Peta Pratinjau FABDEM 30m + Curah Hujan BPBD</p>
                            <p class="text-[11px] text-slate-300 mt-0.5 leading-snug">
                                {{ $publishedModel?->version ?? 'RF-v2.0-FABDEM120m' }} · AUC {{ str_replace('+/-', '±', (string) ($publishedModel->metrics_json['auc_roc'] ?? '0,814')) }} · 98,7% titik di Tinggi/Sedang
                            </p>
                        </div>
                        @php
                            $previewMapLightbox = [[
                                'url' => asset('data/peta_kerawanan_sambas_preview.png'),
                                'download_url' => asset('data/peta_kerawanan_sambas_preview.png'),
                                'caption' => 'Peta Kerawanan Banjir Kab. Sambas (FABDEM 30m + Curah Hujan BPBD)',
                            ]];
                        @endphp
                        <button type="button"
                                onclick="openPhotoLightbox({{ json_encode($previewMapLightbox) }}, 0)"
                                class="h-9 sm:h-8 px-2.5 rounded-lg bg-white/15 hover:bg-[#C2410C] text-white text-[11px] font-bold transition-colors cursor-pointer shrink-0 inline-flex items-center gap-1 whitespace-nowrap"
                                title="Buka pratinjau peta resolusi penuh">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v6m3-3H7"/>
                            </svg>
                            <span>Perbesar</span>
                        </button>
                    </div>

                    <button type="button"
                            onclick="openPhotoLightbox({{ json_encode($previewMapLightbox) }}, 0)"
                            class="block w-full bg-white overflow-hidden cursor-zoom-in group focus:outline-none"
                            title="Klik untuk memperbesar peta resolusi penuh">
                        <img src="{{ asset('data/peta_kerawanan_sambas_preview.png') }}"
                             alt="Peta Kerawanan FABDEM 30m"
                             style="margin-top: -8.1%; margin-bottom: -9.6%;"
                             class="w-full h-auto block transition-transform duration-200 group-hover:scale-[1.01]">
                    </button>

                    <div class="bg-[#F8F9FB] border-t border-[#E5E9F0] px-3.5 py-2.5 space-y-1.5 mt-auto">
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] font-semibold text-[#162A45]">
                            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-xs bg-[#34C77B] border border-black/10"></span> Rendah</span>
                            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-xs bg-[#F5C542] border border-black/10"></span> Sedang</span>
                            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-xs bg-[#E85B5B] border border-black/10"></span> Tinggi</span>
                            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-[#162A45] ring-1 ring-white"></span> 79 Titik Banjir</span>
                        </div>
                        <p class="text-[11px] text-[#64748B]">Klik peta atau tombol <strong>Perbesar</strong> untuk melihat versi resolusi penuh beserta catatan metodologi.</p>
                    </div>
                </div>

                <!-- Kanan (7 kol): Tabel Validasi 193 Desa Sejajar Penuh dengan Tinggi Peta -->
                <div class="lg:col-span-7 min-w-0 lg:relative">
                    <div class="flex flex-col gap-2.5 lg:absolute lg:inset-0">
                        <div class="relative shrink-0">
                            <svg class="w-3.5 h-3.5 text-[#5A6B82] pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                            <input type="text" id="krb-search" placeholder="Cari nama desa atau kecamatan..."
                                   oninput="filterKrbTable(this.value)"
                                   class="w-full h-9 pl-9 pr-3.5 rounded-xl border border-[#DCE3EC] text-xs text-[#162A45] bg-[#F8F9FB] focus:bg-white focus:border-[#F26513] focus:outline-none focus:ring-2 focus:ring-[#F26513]/20 transition">
                        </div>

                        <p class="md:hidden text-[11px] text-[#5A6B82] flex items-center gap-1">Geser tabel KRB ke samping untuk melihat semua kolom &rarr;</p>
                        <div class="flex-1 min-h-[360px] max-h-[460px] lg:max-h-none lg:min-h-0 overflow-auto native-table-scroll overscroll-contain rounded-2xl border border-[#E5E9F0] bg-white">
                            <table class="w-full text-left text-xs border-collapse" id="krb-table">
                                <thead class="bg-[#162A45] text-white sticky top-0 z-10">
                                    <tr>
                                        <th class="native-sticky-col bg-[#162A45] px-3 py-2.5 font-bold whitespace-nowrap">Kecamatan</th>
                                        <th class="px-3 py-2.5 font-bold whitespace-nowrap">Desa</th>
                                        <th class="px-3 py-2.5 font-bold whitespace-nowrap">Model ML</th>
                                        <th class="px-3 py-2.5 font-bold whitespace-nowrap">KRB Bahaya</th>
                                        <th class="px-3 py-2.5 font-bold whitespace-nowrap">Kapasitas</th>
                                        <th class="px-3 py-2.5 font-bold whitespace-nowrap">Risiko KRB</th>
                                        <th class="px-3 py-2.5 font-bold whitespace-nowrap">Riwayat BPBD</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#EEF2F6]">
                                    @foreach($krbVillages as $kv)
                                        @php $kvHist = (int) ($kv->bpbd_flood_years_count ?? 0); @endphp
                                        <tr class="hover:bg-[#F8F9FB] krb-row" data-search="{{ strtolower(($kv->district?->name ?? '') . ' ' . $kv->name) }}">
                                            <td class="native-sticky-col bg-white px-3 py-2 text-[#475569] whitespace-nowrap">{{ $kv->district?->name }}</td>
                                            <td class="px-3 py-2 font-semibold text-[#162A45]">{{ $kv->name }}</td>
                                            <td class="px-3 py-2 uppercase font-bold whitespace-nowrap">{{ $kv->susceptibility_level ?? '-' }}</td>
                                            <td class="px-3 py-2 uppercase font-bold whitespace-nowrap">{{ $kv->krb_bahaya_kelas ?? '-' }}</td>
                                            <td class="px-3 py-2 uppercase text-[#475569] whitespace-nowrap">{{ $kv->krb_kapasitas_kelas ?? '-' }}</td>
                                            <td class="px-3 py-2 uppercase text-[#475569] whitespace-nowrap">{{ $kv->krb_risiko_kelas ?? '-' }}</td>
                                            <td class="px-3 py-2 whitespace-nowrap">
                                                @if($kvHist > 0)
                                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ $kvHist >= 5 ? 'bg-red-100 text-red-800' : 'bg-[#F5F7FA] text-[#162A45]' }}">{{ $kvHist }} thn</span>
                                                @else
                                                    <span class="text-[#5A6B82]">-</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <script>
        function filterKrbTable(q) {
            const term = (q || '').trim().toLowerCase();
            document.querySelectorAll('#krb-table .krb-row').forEach(tr => {
                tr.style.display = !term || tr.dataset.search.includes(term) ? '' : 'none';
            });
        }
        </script>
    @endif
</div>
@endsection
