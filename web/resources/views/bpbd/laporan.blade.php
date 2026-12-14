@extends('layouts.app')

@section('title', 'Semua Laporan Banjir — Admin BPBD')

@section('content')
<div class="space-y-5 w-full">

    <header class="bg-white border border-[#D4E1EA] rounded-3xl p-3 md:py-2.5 md:px-4 shadow-sm flex items-center justify-between gap-2">
        <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-xl bg-[#062540] text-[#F0A315] flex items-center justify-center font-extrabold shadow-inner shrink-0 border border-[#154466]">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                </svg>
            </div>
            <div>
                <h1 class="text-sm md:text-base font-extrabold text-[#062540] tracking-tight leading-tight">Semua Laporan Banjir Se-Kabupaten Sambas</h1>
                <p class="text-[10px] md:text-[11px] text-[#587A91] font-medium leading-none">Rekap, pengawasan, dan override verifikasi laporan warga lintas kecamatan</p>
            </div>
        </div>

        @include('components.profile-badge')
    </header>

    <!-- 2. KARTU FILTER & PENCARIAN -->
    <div class="bg-white border border-[#D4E1EA] rounded-3xl p-5 shadow-xs space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-[#EAF1F6]">
            <div>
                <h2 class="text-sm font-extrabold text-[#062540]">Daftar Pengawasan Laporan Masuk</h2>
                <p class="text-[11px] text-[#587A91]">Ditemukan {{ $reports->total() }} laporan sesuai filter</p>
            </div>
            <form method="GET" class="flex flex-wrap items-center gap-2 w-full xl:w-auto">
                @if(request()->filled('status'))
                    <input type="hidden" name="status" value="{{ request('status') }}">
                @endif
                <div class="flex items-center gap-1.5 w-full sm:w-auto">
                    <input type="search" name="q" value="{{ request('q') }}"
                           placeholder="Cari kode, pelapor, desa, deskripsi..."
                           class="flex-1 sm:w-52 rounded-xl border border-[#D4E1EA] px-3 py-1.5 text-xs bg-white text-[#062540] placeholder:text-[#587A91] focus:ring-2 focus:ring-[#216083] outline-none">
                    <button type="submit" class="px-3 py-1.5 rounded-xl bg-[#154466] hover:bg-[#062540] text-xs font-bold text-white transition-all cursor-pointer shrink-0">
                        Cari
                    </button>
                </div>
                <select name="district_id" onchange="this.form.submit()" class="w-full sm:w-auto rounded-xl border border-[#D4E1EA] px-3 py-1.5 text-xs bg-white text-[#062540] focus:ring-2 focus:ring-[#216083] outline-none">
                    <option value="">Semua Kecamatan</option>
                    @foreach($districts as $dist)
                        <option value="{{ $dist->id }}" @selected((string) request('district_id') === (string) $dist->id)>Kec. {{ $dist->name }}</option>
                    @endforeach
                </select>
                @include('components.village-search', [
                    'id' => 'bpbd-laporan-village',
                    'name' => 'village_id',
                    'villages' => $villages,
                    'selected' => request('village_id'),
                    'compact' => true,
                    'allowEmpty' => true,
                    'autoSubmit' => true,
                    'theme' => 'bpbd',
                    'wrapperClass' => 'w-full sm:w-56',
                    'placeholder' => 'Cari desa di Kab. Sambas...',
                ])
                <div class="flex items-center gap-1.5 w-full sm:w-auto">
                    <input type="date" name="start_date" value="{{ request('start_date') }}" onchange="this.form.submit()" class="flex-1 sm:flex-initial rounded-xl border border-[#D4E1EA] px-2.5 py-1.5 text-xs bg-white text-[#062540]">
                    <input type="date" name="end_date" value="{{ request('end_date') }}" onchange="this.form.submit()" class="flex-1 sm:flex-initial rounded-xl border border-[#D4E1EA] px-2.5 py-1.5 text-xs bg-white text-[#062540]">
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('bpbd.rekap.csv', request()->query()) }}" class="px-3 py-1.5 rounded-xl bg-[#154466] hover:bg-[#062540] text-white text-xs font-bold transition-all">
                        Ekspor CSV
                    </a>
                    @if(request('q') || request('district_id') || request('village_id') || request('status') || request('start_date') || request('end_date'))
                        <a href="{{ route('bpbd.laporan') }}" class="px-3 py-1.5 rounded-xl border border-[#D4E1EA] text-xs font-bold text-[#062540] hover:bg-[#EAF1F6] transition-all">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        @php
            $quickStatuses = [
                '' => 'Semua',
                \App\Models\FloodReport::STATUS_MENUNGGU => 'Menunggu',
                \App\Models\FloodReport::STATUS_DITINJAU => 'Sedang Ditinjau',
                \App\Models\FloodReport::STATUS_PERBAIKAN => 'Perlu Perbaikan',
                \App\Models\FloodReport::STATUS_TERVERIFIKASI => 'Terverifikasi',
                \App\Models\FloodReport::STATUS_DITOLAK => 'Ditolak',
                \App\Models\FloodReport::STATUS_SELESAI => 'Selesai',
            ];
            $baseQuery = request()->except('status', 'page');
            $reportDetailsJson = $reports->getCollection()->map(fn ($r) => [
                'id' => $r->id,
                'code' => $r->report_code,
                'status' => $r->status,
                'status_label' => $statusLabels[$r->status] ?? ucfirst((string) $r->status),
                'village' => $r->village?->name ?? '-',
                'district' => $r->village?->district?->name ?? '-',
                'water_level' => $r->waterLevelLabel(),
                'reporter' => $r->reporter?->name ?? 'Anonim',
                'coords' => ($r->latitude !== null && $r->longitude !== null) ? "{$r->latitude}, {$r->longitude}" : '-',
                'maps_url' => ($r->latitude !== null && $r->longitude !== null) ? "https://www.google.com/maps/search/?api=1&query={$r->latitude},{$r->longitude}" : null,
                'time_wib' => $r->created_at?->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB',
                'description' => (string) $r->description,
                'verifier_note' => (string) ($r->verifier_note ?? ''),
                'photo_url' => $r->photo_path ? route('reports.photo', $r) : null,
                'photo_download_url' => $r->photo_path ? route('reports.photo', [$r, 'download' => 1]) : null,
            ])->keyBy('id');
        @endphp
        <div class="flex flex-wrap items-center gap-1.5 text-[11px] font-bold">
            @foreach($quickStatuses as $stKey => $stLabel)
                @php
                    $isActiveChip = (string) request('status', '') === (string) $stKey;
                    $chipQuery = $stKey === '' ? $baseQuery : array_merge($baseQuery, ['status' => $stKey]);
                @endphp
                <a href="{{ route('bpbd.laporan', $chipQuery) }}"
                   class="px-3 py-1 rounded-full border transition-colors {{ $isActiveChip ? 'bg-[#062540] text-white border-[#062540]' : 'bg-[#F4F7FA] text-[#062540] border-[#D4E1EA] hover:bg-[#EAF1F6]' }}">
                    {{ $stLabel }}
                </a>
            @endforeach
        </div>

        <!-- TAMPILAN MOBILE NATIVE: KARTU LAPORAN -->
        <div class="md:hidden space-y-3">
            @forelse($reports as $r)
                @php
                    $badgeClasses = match ($r->status) {
                        'terverifikasi' => 'bg-emerald-100 text-emerald-800 border-emerald-300',
                        'selesai' => 'bg-slate-200 text-slate-700 border-slate-300',
                        'sedang_ditinjau' => 'bg-[#EAF1F6] text-[#154466] border-[#216083]/30',
                        'memerlukan_perbaikan' => 'bg-orange-100 text-orange-800 border-orange-300',
                        'ditolak' => 'bg-red-100 text-red-800 border-red-300',
                        default => 'bg-amber-100 text-amber-800 border-amber-300',
                    };
                    $badgeLabel = $r->status === 'memerlukan_perbaikan'
                        ? 'Perlu Perbaikan'
                        : ($statusLabels[$r->status] ?? ucfirst((string) $r->status));
                @endphp
                <div class="p-3.5 rounded-2xl border border-[#D4E1EA] bg-[#F4F7FA] space-y-2.5">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="font-mono text-xs font-extrabold text-[#154466]">{{ $r->report_code }}</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase border {{ $badgeClasses }}">
                                    {{ $badgeLabel }}
                                </span>
                            </div>
                            <p class="font-bold text-xs text-[#062540] mt-1">
                                Desa {{ $r->village?->name }} · <span class="font-normal text-[#64748B]">Kec. {{ $r->village?->district?->name }}</span>
                            </p>
                        </div>
                        <button type="button" onclick="openBpbdReportDetail({{ $r->id }})"
                                class="px-2.5 py-1 rounded-xl bg-white border border-[#D4E1EA] hover:border-[#216083] text-[#062540] text-[11px] font-bold shrink-0 cursor-pointer">
                            Detail
                        </button>
                    </div>

                    <div class="text-[11px] text-slate-600 space-y-1">
                        <div class="flex flex-wrap items-center justify-between gap-1 text-[10px] text-[#64748B]">
                            <span class="font-bold text-[#062540]">{{ $r->waterLevelLabel() }}</span>
                            <span>{{ $r->created_at->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB</span>
                        </div>
                        <p class="text-xs text-slate-700 line-clamp-2">{{ $r->description }}</p>
                        <div class="flex flex-wrap items-center justify-between gap-2 text-[10px]">
                            <span class="text-slate-600">Pelapor: <strong class="text-[#062540]">{{ $r->reporter?->name ?? 'Anonim' }}</strong></span>
                            @if($r->photo_path)
                                <div class="flex items-center gap-1.5">
                                    <button type="button"
                                            onclick="openPhotoLightbox({{ json_encode(route('reports.photo', $r)) }}, {{ json_encode(route('reports.photo', [$r, 'download' => 1])) }}, {{ json_encode('Foto Laporan ' . $r->report_code . ' · Desa ' . ($r->village?->name ?? 'Sambas')) }})"
                                            class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-[#EAF1F6] hover:bg-[#154466] text-[#154466] hover:text-white text-[10px] font-bold transition cursor-pointer">
                                        <span>Lihat Foto</span>
                                    </button>
                                    <a href="{{ route('reports.photo', [$r, 'download' => 1]) }}"
                                       download
                                       class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg border border-[#D4E1EA] bg-white hover:bg-[#EAF1F6] text-[#062540] text-[10px] font-bold transition">
                                        <span>Unduh</span>
                                    </a>
                                </div>
                            @endif
                        </div>
                    </div>

                    <form method="POST" action="{{ route('bpbd.laporan.verify', $r) }}" class="pt-2 border-t border-[#D4E1EA]/70 space-y-2">
                        @csrf
                        @method('PATCH')
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-1.5">
                            <select name="status" class="w-full rounded-xl border border-[#D4E1EA] px-2.5 py-1.5 text-xs bg-white text-[#062540] focus:ring-2 focus:ring-[#216083] outline-none">
                                @foreach($statusLabels as $k => $lbl)
                                    <option value="{{ $k }}" @selected($r->status === $k)>{{ $lbl }}</option>
                                @endforeach
                            </select>
                            <input type="text" name="verifier_note" value="{{ $r->verifier_note }}" placeholder="Catatan BPBD (opsional)"
                                   class="w-full rounded-xl border border-[#D4E1EA] px-2.5 py-1.5 text-xs bg-white text-[#062540] focus:ring-2 focus:ring-[#216083] outline-none">
                        </div>
                        <button type="submit" class="w-full py-1.5 rounded-xl bg-[#154466] hover:bg-[#062540] text-white text-xs font-bold transition-all cursor-pointer">
                            Simpan Verifikasi
                        </button>
                    </form>
                </div>
            @empty
                <div class="p-6 text-center text-[#587A91] text-xs">
                    Tidak ada data laporan yang sesuai dengan filter pencarian.
                </div>
            @endforelse
        </div>

        <!-- TAMPILAN DESKTOP: TABEL -->
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left text-[11px] xl:text-xs">
                <thead>
                    <tr class="text-[#587A91] border-b border-[#D4E1EA]">
                        <th class="py-2.5 pr-2 font-bold">Kode Laporan</th>
                        <th class="py-2.5 pr-2 font-bold">Desa &amp; Kecamatan</th>
                        <th class="py-2.5 pr-2 font-bold">Ketinggian Air</th>
                        <th class="py-2.5 pr-2 font-bold">Pelapor &amp; Ringkasan</th>
                        <th class="py-2.5 pr-2 font-bold">Waktu Masuk</th>
                        <th class="py-2.5 pr-2 font-bold">Status Verifikasi</th>
                        <th class="py-2.5 font-bold">Verifikasi / Override BPBD</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#EAF1F6]">
                    @forelse($reports as $r)
                        <tr class="hover:bg-[#F4F7FA] transition-colors align-top">
                            <td class="py-2.5 pr-2 font-mono font-extrabold text-[#154466] whitespace-nowrap">{{ $r->report_code }}</td>
                            <td class="py-2.5 pr-2">
                                <p class="font-bold text-[#062540]">Desa {{ $r->village?->name }}</p>
                                <p class="text-[10px] text-[#587A91]">Kec. {{ $r->village?->district?->name }}</p>
                            </td>
                            <td class="py-2.5 pr-2 font-semibold text-[#062540]">{{ $r->waterLevelLabel() }}</td>
                            <td class="py-2.5 pr-2 max-w-[180px] xl:max-w-[230px]">
                                <p class="font-medium text-slate-700">{{ $r->reporter?->name ?? 'Anonim' }}</p>
                                <p class="text-[10px] text-[#587A91] font-mono">{{ $r->latitude }}, {{ $r->longitude }}</p>
                                <p class="text-[11px] text-slate-600 truncate mt-0.5">{{ $r->description }}</p>
                                <div class="flex flex-wrap items-center gap-1.5 mt-1.5">
                                    <button type="button" onclick="openBpbdReportDetail({{ $r->id }})"
                                            class="text-[10px] font-bold text-[#062540] bg-[#FEF6E7] hover:bg-[#EAF1F6] border border-[#F0A315]/40 px-2 py-0.5 rounded-lg cursor-pointer">
                                        Lihat Detail
                                    </button>
                                    @if($r->photo_path)
                                        <button type="button"
                                                onclick="openPhotoLightbox({{ json_encode(route('reports.photo', $r)) }}, {{ json_encode(route('reports.photo', [$r, 'download' => 1])) }}, {{ json_encode('Foto Laporan ' . $r->report_code . ' · Desa ' . ($r->village?->name ?? 'Sambas')) }})"
                                                class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-[#EAF1F6] hover:bg-[#154466] text-[#154466] hover:text-white text-[10px] font-bold transition cursor-pointer">
                                            <span>Lihat Foto</span>
                                        </button>
                                        <a href="{{ route('reports.photo', [$r, 'download' => 1]) }}"
                                           download
                                           class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg border border-[#D4E1EA] bg-white hover:bg-[#EAF1F6] text-[#062540] text-[10px] font-bold transition">
                                            <span>Unduh</span>
                                        </a>
                                    @endif
                                </div>
                            </td>
                            <td class="py-2.5 pr-2 text-[#587A91] whitespace-nowrap">
                                <span class="block">{{ $r->created_at->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y') }}</span>
                                <span class="block text-[10px]">{{ $r->created_at->copy()->timezone('Asia/Jakarta')->translatedFormat('H:i') }} WIB</span>
                            </td>
                            <td class="py-2.5 pr-2 whitespace-nowrap">
                                @if($r->status === 'terverifikasi')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-emerald-100 text-emerald-800 border border-emerald-300">Terverifikasi</span>
                                @elseif($r->status === 'selesai')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-slate-200 text-slate-700 border border-slate-300">Selesai</span>
                                @elseif($r->status === 'sedang_ditinjau')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-[#EAF1F6] text-[#154466] border border-[#216083]/30">
                                        Sedang Ditinjau
                                    </span>
                                @elseif($r->status === 'memerlukan_perbaikan')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-orange-100 text-orange-800 border border-orange-300">
                                        Perlu Perbaikan
                                    </span>
                                @elseif($r->status === 'ditolak')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-red-100 text-red-800 border border-red-300">Ditolak</span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-amber-100 text-amber-800 border border-amber-300">Menunggu</span>
                                @endif
                            </td>
                            <td class="py-2.5">
                                <form method="POST" action="{{ route('bpbd.laporan.verify', $r) }}" class="flex flex-wrap items-center gap-1">
                                    @csrf
                                    @method('PATCH')
                                    <select name="status" class="max-w-[130px] rounded-xl border border-[#D4E1EA] px-2 py-1 text-[11px] bg-white text-[#062540] focus:ring-2 focus:ring-[#216083] outline-none">
                                        @foreach($statusLabels as $k => $lbl)
                                            <option value="{{ $k }}" @selected($r->status === $k)>{{ $lbl }}</option>
                                        @endforeach
                                    </select>
                                    <input type="text" name="verifier_note" value="{{ $r->verifier_note }}" placeholder="Catatan BPBD (opsional)"
                                           class="w-24 xl:w-32 rounded-xl border border-[#D4E1EA] px-2 py-1 text-[11px] text-[#062540] focus:ring-2 focus:ring-[#216083] outline-none">
                                    <button type="submit" class="px-2.5 py-1 rounded-xl bg-[#154466] hover:bg-[#062540] text-white text-[11px] font-bold transition-all cursor-pointer shrink-0">
                                        Simpan
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-[#587A91] text-xs">
                                Tidak ada data laporan yang sesuai dengan filter pencarian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pt-2">
            {{ $reports->links() }}
        </div>
    </div>

</div>

@push('modals')
<!-- MODAL DETAIL LAPORAN BANJIR -->
<div id="bpbd-report-detail-modal" onclick="if (event.target === this) closeBpbdReportDetail()"
     style="z-index: 80;"
     class="hidden fixed inset-0 z-[80] bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-5">
    <div class="bg-white border border-[#D4E1EA] rounded-3xl shadow-2xl w-full max-w-2xl max-h-[90vh] overflow-y-auto p-5 md:p-6 space-y-4">
        <div class="flex items-start justify-between gap-3 pb-3 border-b border-[#EAF1F6]">
            <div>
                <div class="flex items-center gap-2 flex-wrap">
                    <span id="detail-report-code" class="font-mono text-sm font-black text-[#154466]"></span>
                    <span id="detail-report-status" class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase bg-[#FEF6E7] text-[#062540] border border-[#F0A315]/45"></span>
                </div>
                <p id="detail-report-location" class="text-xs font-bold text-[#062540] mt-1"></p>
            </div>
            <button type="button" onclick="closeBpbdReportDetail()" aria-label="Tutup modal detail"
                    class="w-8 h-8 rounded-xl bg-[#EAF1F6] hover:bg-[#D4E1EA] text-[#062540] font-bold flex items-center justify-center cursor-pointer shrink-0">
                ✕
            </button>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 text-xs">
            <div class="bg-[#F4F7FA] border border-[#D4E1EA] rounded-xl p-2.5">
                <p class="text-[10px] font-bold text-[#587A91]">Ketinggian Air</p>
                <p id="detail-report-water" class="font-extrabold text-[#062540] mt-0.5"></p>
            </div>
            <div class="bg-[#F4F7FA] border border-[#D4E1EA] rounded-xl p-2.5">
                <p class="text-[10px] font-bold text-[#587A91]">Pelapor</p>
                <p id="detail-report-reporter" class="font-bold text-[#062540] mt-0.5 break-words"></p>
            </div>
            <div class="bg-[#F4F7FA] border border-[#D4E1EA] rounded-xl p-2.5">
                <p class="text-[10px] font-bold text-[#587A91]">Waktu Masuk</p>
                <p id="detail-report-time" class="font-semibold text-[#062540] mt-0.5"></p>
            </div>
        </div>

        <div class="space-y-1.5">
            <p class="text-[11px] font-bold text-[#587A91]">Deskripsi Lengkap</p>
            <p id="detail-report-description" class="text-xs text-slate-700 leading-relaxed whitespace-pre-line bg-[#F4F7FA] border border-[#EAF1F6] rounded-2xl p-3"></p>
        </div>

        <div id="detail-report-note-wrap" class="hidden space-y-1">
            <p class="text-[11px] font-bold text-[#587A91]">Catatan Verifikator Saat Ini</p>
            <p id="detail-report-note" class="text-xs text-[#062540] bg-[#FEF6E7] border border-[#F0A315]/40 rounded-xl p-2.5"></p>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2 bg-[#F4F7FA] border border-[#EAF1F6] rounded-2xl p-3 text-xs">
            <div>
                <p class="text-[10px] font-bold text-[#587A91]">Koordinat Lokasi</p>
                <p id="detail-report-coords" class="font-mono text-[#062540] font-semibold"></p>
            </div>
            <a id="detail-report-maps" href="#" target="_blank" rel="noopener noreferrer"
               class="px-3 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 text-emerald-800 text-xs font-bold">
                Buka di Google Maps ↗
            </a>
        </div>

        <div id="detail-report-photo-wrap" class="hidden space-y-2">
            <div class="flex items-center justify-between gap-2 flex-wrap">
                <p class="text-[11px] font-bold text-[#587A91]">Foto Lapangan</p>
                <div class="flex items-center gap-2">
                    <a id="detail-report-photo-download" href="#" download
                       class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-[#D4E1EA] bg-white hover:bg-[#EAF1F6] text-[#062540] text-[11px] font-bold transition">
                        Unduh Foto
                    </a>
                    <a id="detail-report-photo-link" href="#" target="_blank" rel="noopener noreferrer"
                       class="text-[11px] font-bold text-[#216083] hover:underline">
                        Buka Ukuran Penuh ↗
                    </a>
                </div>
            </div>
            <img id="detail-report-photo-img" src="" alt="Foto laporan banjir"
                 class="w-full max-h-72 object-contain rounded-2xl border border-[#D4E1EA] bg-slate-50">
        </div>
    </div>
</div>
@endpush

@push('scripts')
<script>
const bpbdReportDetails = @json($reportDetailsJson);

function openBpbdReportDetail(reportId) {
    const item = bpbdReportDetails[String(reportId)] || bpbdReportDetails[reportId];
    if (!item) return;

    document.getElementById('detail-report-code').textContent = item.code || '-';
    document.getElementById('detail-report-status').textContent = item.status_label || '-';
    document.getElementById('detail-report-location').textContent = `Desa ${item.village} · Kec. ${item.district}`;
    document.getElementById('detail-report-water').textContent = item.water_level || '-';
    document.getElementById('detail-report-reporter').textContent = item.reporter || 'Anonim';
    document.getElementById('detail-report-time').textContent = item.time_wib || '-';
    document.getElementById('detail-report-description').textContent = item.description || '-';
    document.getElementById('detail-report-coords').textContent = item.coords || '-';

    const mapsLink = document.getElementById('detail-report-maps');
    if (item.maps_url) {
        mapsLink.href = item.maps_url;
        mapsLink.classList.remove('hidden');
    } else {
        mapsLink.classList.add('hidden');
    }

    const noteWrap = document.getElementById('detail-report-note-wrap');
    const noteEl = document.getElementById('detail-report-note');
    if (item.verifier_note) {
        noteEl.textContent = item.verifier_note;
        noteWrap.classList.remove('hidden');
    } else {
        noteWrap.classList.add('hidden');
    }

    const photoWrap = document.getElementById('detail-report-photo-wrap');
    const photoImg = document.getElementById('detail-report-photo-img');
    const photoLink = document.getElementById('detail-report-photo-link');
    const photoDownload = document.getElementById('detail-report-photo-download');
    if (item.photo_url) {
        photoImg.src = item.photo_url;
        photoLink.href = item.photo_url;
        if (photoDownload) {
            photoDownload.href = item.photo_download_url || item.photo_url;
        }
        photoWrap.classList.remove('hidden');
    } else {
        photoImg.removeAttribute('src');
        if (photoDownload) {
            photoDownload.href = '#';
        }
        photoWrap.classList.add('hidden');
    }

    document.getElementById('bpbd-report-detail-modal').classList.remove('hidden');
}

function closeBpbdReportDetail() {
    document.getElementById('bpbd-report-detail-modal')?.classList.add('hidden');
}

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') closeBpbdReportDetail();
});
</script>
@endpush
@endsection
