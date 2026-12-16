@extends('layouts.app')

@section('title', 'Analisis AI & Publikasi Model — Admin BPBD')

@section('content')
<div class="space-y-5 w-full">

    <!-- 1. TOP HEADER BAR: KONSISTEN DENGAN IDENTITAS VISUAL JAGESAMBAS -->
    <header class="bg-white border border-[#E5E9F0] rounded-3xl p-3 md:py-2.5 md:px-4 shadow-sm flex items-center justify-between gap-2">
        <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-xl bg-[#162A45] text-white flex items-center justify-center font-extrabold shadow-inner shrink-0 border border-[#1D3557]/40">
                <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                </svg>
            </div>
            <div>
                <h1 class="text-sm md:text-base font-extrabold text-[#162A45] tracking-tight leading-tight">Analisis AI &amp; Publikasi Layer Kerawanan</h1>
                <p class="text-[10px] md:text-[11px] text-[#5A6B82] font-medium leading-none">Admin BPBD memeriksa metrik model hasil pipeline teknis sebelum menyetujui publikasi ke Peta Publik</p>
            </div>
        </div>

        @include('components.profile-badge')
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
        @foreach($models as $model)
            <div class="bg-white border border-[#E5E9F0] rounded-3xl p-5 space-y-4 shadow-xs">
                <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-[#F5F7FA]">
                    <div>
                        <div class="flex items-center gap-2">
                            <h2 class="text-base md:text-lg font-extrabold text-[#162A45]">{{ $model->version }} · {{ $model->algorithm }}</h2>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold uppercase {{ $model->status === 'published' ? 'bg-[#F5F7FA] text-[#1D3557] border border-[#E5E9F0]' : 'bg-amber-100 text-amber-800 border border-amber-300' }}">
                                {{ $model->status }}
                            </span>
                        </div>
                        <p class="text-xs text-[#5A6B82] mt-0.5">{{ $model->metrics_json['note'] ?? 'Metadata model evaluasi ML' }}</p>
                    </div>

                    @if($model->status !== 'published')
                        <form method="POST" action="{{ route('bpbd.model-ai.publish', $model) }}">
                            @csrf
                            <button type="submit" class="px-4 py-2 rounded-xl bg-[#162A45] hover:bg-[#1E3A5F] text-white text-xs font-bold transition-all shadow-xs cursor-pointer">
                                Review &amp; Publikasikan
                            </button>
                        </form>
                    @endif
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="p-4 rounded-2xl bg-[#F8F9FB] border border-[#E5E9F0]/80 space-y-1.5 text-xs">
                        <p class="font-bold text-[#162A45]">Ringkasan Metrik Evaluasi:</p>
                        @foreach(($model->metrics_json ?? []) as $k => $v)
                            @if($k !== 'note')
                                <div class="flex justify-between">
                                    <span class="uppercase text-[#5A6B82] font-semibold">{{ $k }}</span>
                                    <span class="font-extrabold text-[#162A45]">{{ is_scalar($v) ? $v : json_encode($v) }}</span>
                                </div>
                            @endif
                        @endforeach
                    </div>

                    <div class="p-4 rounded-2xl bg-[#F8F9FB] border border-[#E5E9F0]/80 space-y-2 text-xs">
                        <p class="font-bold text-[#162A45]">Faktor Penyebab Kerawanan (Feature Importance):</p>
                        @forelse(($model->feature_importance_json ?? []) as $feature => $weight)
                            <div>
                                <div class="flex justify-between mb-0.5">
                                    <span class="font-semibold text-[#162A45]">{{ $feature }}</span>
                                    <span class="font-bold text-[#1D3557]">{{ $weight }}%</span>
                                </div>
                                <div class="w-full h-2 rounded-full bg-[#F5F7FA] overflow-hidden">
                                    <div class="h-full bg-[#1D3557] rounded-full" style="width: {{ min(100, (int)$weight) }}%"></div>
                                </div>
                            </div>
                        @empty
                            <p class="text-[11px] text-[#5A6B82]">Belum ada rincian feature importance pada draf ini.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    @if(!empty($bpbdValidation))
        <div class="bg-white border border-[#E5E9F0]/80 rounded-3xl p-5 shadow-sm space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-extrabold text-[#162A45]">Validasi Eksternal Historis: Model ML vs Rekap Kejadian Banjir BPBD 2017–2025</h2>
                    <p class="text-xs text-[#64748B] mt-0.5">
                        Pengujian daya tangkap model ({{ $publishedModel?->version ?? 'RF-v2.0' }}) terhadap {{ $bpbdValidation['villages_flooded_total'] ?? 124 }} desa yang benar-benar pernah banjir pada catatan resmi BPBD Kab. Sambas.
                    </p>
                </div>
                <span class="px-3 py-1 rounded-full bg-[#F5F7FA] text-[#162A45] text-xs font-bold border border-[#E5E9F0]">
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

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
                <div class="lg:col-span-4 bg-[#F8F9FB] border border-[#E5E9F0]/80 rounded-2xl p-3 space-y-2">
                    <p class="text-xs font-bold text-[#162A45]">Peta Pratinjau FABDEM 30m + Curah Hujan BPBD</p>
                    <a href="{{ asset('data/peta_kerawanan_sambas_preview.png') }}" target="_blank" class="block overflow-hidden rounded-xl border border-[#E5E9F0]">
                        <img src="{{ asset('data/peta_kerawanan_sambas_preview.png') }}" alt="Peta Kerawanan FABDEM 30m" class="w-full h-auto object-cover">
                    </a>
                    <p class="text-[11px] text-[#64748B]">Klik gambar untuk memperbesar pratinjau resolusi penuh.</p>
                </div>

                <div class="lg:col-span-8 space-y-2.5">
                    <input type="text" id="krb-search" placeholder="Cari nama desa atau kecamatan..."
                           oninput="filterKrbTable(this.value)"
                           class="w-full px-3.5 py-2 rounded-xl border border-[#E5E9F0] text-xs text-[#162A45] bg-[#F8F9FB] focus:outline-none focus:ring-2 focus:ring-[#F26513]/30">

                    <div class="max-h-96 overflow-auto overscroll-contain rounded-2xl border border-[#E5E9F0]/80">
                        <table class="w-full text-left text-xs" id="krb-table">
                            <thead class="bg-[#162A45] text-white sticky top-0">
                                <tr>
                                    <th class="px-3 py-2 font-bold">Kecamatan</th>
                                    <th class="px-3 py-2 font-bold">Desa</th>
                                    <th class="px-3 py-2 font-bold">Model ML</th>
                                    <th class="px-3 py-2 font-bold">KRB Bahaya</th>
                                    <th class="px-3 py-2 font-bold">Kapasitas</th>
                                    <th class="px-3 py-2 font-bold">Risiko KRB</th>
                                    <th class="px-3 py-2 font-bold">Riwayat BPBD</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#F5F7FA]">
                                @foreach($krbVillages as $kv)
                                    @php $kvHist = (int) ($kv->bpbd_flood_years_count ?? 0); @endphp
                                    <tr class="hover:bg-[#F8F9FB] krb-row" data-search="{{ strtolower(($kv->district?->name ?? '') . ' ' . $kv->name) }}">
                                        <td class="px-3 py-2 text-[#475569]">{{ $kv->district?->name }}</td>
                                        <td class="px-3 py-2 font-semibold text-[#162A45]">{{ $kv->name }}</td>
                                        <td class="px-3 py-2 uppercase font-bold">{{ $kv->susceptibility_level ?? '-' }}</td>
                                        <td class="px-3 py-2 uppercase font-bold">{{ $kv->krb_bahaya_kelas ?? '-' }}</td>
                                        <td class="px-3 py-2 uppercase text-[#475569]">{{ $kv->krb_kapasitas_kelas ?? '-' }}</td>
                                        <td class="px-3 py-2 uppercase text-[#475569]">{{ $kv->krb_risiko_kelas ?? '-' }}</td>
                                        <td class="px-3 py-2">
                                            @if($kvHist > 0)
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $kvHist >= 5 ? 'bg-red-100 text-red-800' : 'bg-[#F5F7FA] text-[#162A45]' }}">{{ $kvHist }} thn</span>
                                            @else
                                                <span class="text-[#5A6B82]">—</span>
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
