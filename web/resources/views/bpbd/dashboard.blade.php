@extends('layouts.app')

@section('title', 'Dashboard Kabupaten — Admin BPBD')

@section('content')
<div class="space-y-5 w-full">

    <!-- 1. TOP HEADER BAR: KONSISTEN DENGAN IDENTITAS VISUAL JAGESAMBAS -->
    <header class="bg-white border border-[#C2CCDF] rounded-3xl p-3 md:py-2.5 md:px-4 shadow-sm flex items-center justify-between gap-2">
        <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-xl bg-[#1F2C5D] text-white flex items-center justify-center font-extrabold shadow-inner shrink-0 border border-[#3A539F]/40">
                <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                </svg>
            </div>
            <div>
                <h1 class="text-sm md:text-base font-extrabold text-[#1F2C5D] tracking-tight leading-tight">Dashboard Komando Kabupaten Sambas</h1>
                <p class="text-[10px] md:text-[11px] text-[#829FB6] font-medium leading-none">Pusdalops BPBD · Ringkasan statistik kecamatan, status siaga, dan pemantauan bencana</p>
            </div>
        </div>

        @include('components.profile-badge')
    </header>

    @if(session('success'))
        <div class="p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold flex items-center gap-2 shadow-xs">
            <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
            </svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <!-- 2. STATISTIK KPI KABUPATEN (4 KARTU) -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
        <div class="bg-white border-l-4 border-l-[#1F2C5D] border border-[#C2CCDF] rounded-2xl p-4 shadow-xs">
            <p class="text-xs font-bold text-[#829FB6]">Total Laporan Warga</p>
            <p class="text-2xl font-black text-[#1F2C5D] mt-1">{{ $kpis['total_reports'] }}</p>
            <p class="text-[10px] text-[#829FB6] mt-0.5">Seluruh kecamatan &amp; desa</p>
        </div>
        <div class="bg-white border-l-4 border-l-[#3A539F] border border-[#C2CCDF] rounded-2xl p-4 shadow-xs">
            <p class="text-xs font-bold text-[#829FB6]">Laporan Terverifikasi</p>
            <p class="text-2xl font-black text-[#3A539F] mt-1">{{ $kpis['verified_reports'] }}</p>
            <p class="text-[10px] text-[#829FB6] mt-0.5">Tayang di peta publik</p>
        </div>
        <div class="bg-white border-l-4 border-l-amber-500 border border-[#C2CCDF] rounded-2xl p-4 shadow-xs">
            <p class="text-xs font-bold text-[#829FB6]">Desa Siaga / Waspada</p>
            <p class="text-2xl font-black text-amber-600 mt-1">{{ $kpis['alert_villages'] }} Desa</p>
            <p class="text-[10px] text-[#829FB6] mt-0.5">Perlu perhatian Pusdalops</p>
        </div>
        <div class="bg-white border-l-4 border-l-[#829FB6] border border-[#C2CCDF] rounded-2xl p-4 shadow-xs">
            <p class="text-xs font-bold text-[#829FB6]">Operator Desa Aktif</p>
            <p class="text-2xl font-black text-[#1F2C5D] mt-1">{{ $kpis['active_operators'] }} Operator</p>
            <p class="text-[10px] text-[#829FB6] mt-0.5">Siaga melakukan verifikasi</p>
        </div>
    </div>

    <!-- 3. KONTROL STATUS SIAGA RESMI DESA -->
    <div class="bg-white border border-[#C2CCDF] rounded-3xl p-5 shadow-xs space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-[#EEF2F8]">
            <div>
                <h2 class="text-sm font-extrabold text-[#1F2C5D]">Kontrol Status Siaga Resmi Desa</h2>
                <p class="text-[11px] text-[#829FB6]">Kewenangan manual Administrator BPBD (kebijakan resmi mitigasi bencana)</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @include('components.village-search', [
                    'id' => 'bpbd-dashboard-village-search',
                    'name' => null,
                    'villages' => $villages,
                    'compact' => true,
                    'allowEmpty' => true,
                    'theme' => 'bpbd',
                    'wrapperClass' => 'w-56 sm:w-64',
                    'onSelect' => 'filterBpbdDashboardVillages',
                    'placeholder' => 'Cari desa di Kab. Sambas...',
                ])
                <a href="{{ route('bpbd.rekap.csv') }}" 
                   class="px-3.5 py-2 rounded-xl bg-[#3A539F] hover:bg-[#1F2C5D] text-white text-xs font-bold transition-all shadow-xs flex items-center gap-1.5 cursor-pointer">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                    </svg>
                    <span>Unduh Rekap Laporan (CSV)</span>
                </a>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="text-[#829FB6] border-b border-[#C2CCDF]">
                        <th class="py-2.5 pr-4 font-bold">Nama Desa</th>
                        <th class="py-2.5 pr-4 font-bold">Kecamatan</th>
                        <th class="py-2.5 pr-4 font-bold">Model ML Spasial</th>
                        <th class="py-2.5 pr-4 font-bold">Status Resmi BPBD</th>
                        <th class="py-2.5 font-bold">Tindakan Penetapan</th>
                    </tr>
                </thead>
                <tbody id="bpbd-village-tbody" class="divide-y divide-[#EEF2F8]">
                    @foreach($villages as $village)
                        <tr class="bpbd-village-row hover:bg-[#F7F9FC] transition-colors"
                            data-village-id="{{ $village->id }}"
                            data-village-search="{{ strtolower('desa ' . $village->name . ' kec ' . ($village->district?->name ?? '')) }}">
                            <td class="py-3 pr-4 font-extrabold text-[#1F2C5D]">{{ $village->name }}</td>
                            <td class="py-3 pr-4 text-slate-600 font-medium">Kec. {{ $village->district?->name }}</td>
                            <td class="py-3 pr-4">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $village->susceptibility_level === 'tinggi' ? 'bg-red-100 text-red-800' : ($village->susceptibility_level === 'sedang' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800') }}">
                                    {{ ucfirst($village->susceptibility_level) }}
                                </span>
                            </td>
                            <td class="py-3 pr-4">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider {{ $village->official_alert_status === 'awas' ? 'bg-red-100 text-red-800 border border-red-300' : ($village->official_alert_status === 'siaga' ? 'bg-amber-100 text-amber-800 border border-amber-300' : ($village->official_alert_status === 'waspada' ? 'bg-yellow-100 text-yellow-800' : 'bg-[#EEF2F8] text-[#1F2C5D] border border-[#C2CCDF]')) }}">
                                    {{ $village->official_alert_status }}
                                </span>
                            </td>
                            <td class="py-3">
                                <form method="POST" action="{{ route('bpbd.status-siaga.update', $village) }}" class="flex items-center gap-2">
                                    @csrf
                                    @method('PATCH')
                                    <select name="official_alert_status" class="rounded-xl border border-[#C2CCDF] px-2.5 py-1 text-xs bg-white text-[#1F2C5D] focus:ring-2 focus:ring-[#3A539F] outline-none">
                                        @foreach(\App\Models\Village::alertStatuses() as $k => $lbl)
                                            <option value="{{ $k }}" @selected($village->official_alert_status === $k)>{{ $lbl }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="px-3 py-1 rounded-xl bg-[#3A539F] hover:bg-[#1F2C5D] text-white text-xs font-bold transition-all cursor-pointer">
                                        Simpan
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

</div>

@push('scripts')
<script>
    function filterBpbdDashboardVillages(village, hidden, root, typedText) {
        const rows = document.querySelectorAll('#bpbd-village-tbody .bpbd-village-row');
        const q = (typedText || '').toLowerCase().trim();
        rows.forEach(row => {
            if (village) {
                row.classList.toggle('hidden', parseInt(row.dataset.villageId, 10) !== village.id);
            } else if (q) {
                row.classList.toggle('hidden', !(row.dataset.villageSearch || '').includes(q));
            } else {
                row.classList.remove('hidden');
            }
        });
    }
</script>
@endpush
@endsection
