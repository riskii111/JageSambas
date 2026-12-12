@extends('layouts.app')

@section('title', 'Semua Laporan Banjir — Admin BPBD')

@section('content')
<div class="space-y-5 w-full">

    <header class="bg-white border border-[#C2CCDF] rounded-3xl p-3 md:py-2.5 md:px-4 shadow-sm flex items-center justify-between gap-2">
        <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-xl bg-[#1F2C5D] text-white flex items-center justify-center font-extrabold shadow-inner shrink-0 border border-[#3A539F]/40">
                <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                </svg>
            </div>
            <div>
                <h1 class="text-sm md:text-base font-extrabold text-[#1F2C5D] tracking-tight leading-tight">Semua Laporan Banjir Se-Kabupaten Sambas</h1>
                <p class="text-[10px] md:text-[11px] text-[#829FB6] font-medium leading-none">Rekap, pengawasan, dan override verifikasi laporan warga lintas kecamatan</p>
            </div>
        </div>

        @include('components.profile-badge')
    </header>

    <!-- 2. KARTU FILTER & PENCARIAN -->
    <div class="bg-white border border-[#C2CCDF] rounded-3xl p-5 shadow-xs space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-[#EEF2F8]">
            <div>
                <h2 class="text-sm font-extrabold text-[#1F2C5D]">Daftar Pengawasan Laporan Masuk</h2>
                <p class="text-[11px] text-[#829FB6]">Ditemukan {{ $reports->total() }} laporan sesuai filter</p>
            </div>
            <form method="GET" class="flex flex-wrap items-center gap-2">
                <select name="district_id" onchange="this.form.submit()" class="rounded-xl border border-[#C2CCDF] px-3 py-1.5 text-xs bg-white text-[#1F2C5D] focus:ring-2 focus:ring-[#3A539F] outline-none">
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
                    'wrapperClass' => 'w-56 sm:w-64',
                    'placeholder' => 'Cari desa di Kab. Sambas...',
                ])
                <select name="status" onchange="this.form.submit()" class="rounded-xl border border-[#C2CCDF] px-3 py-1.5 text-xs bg-white text-[#1F2C5D] focus:ring-2 focus:ring-[#3A539F] outline-none">
                    <option value="">Semua Status</option>
                    @foreach($statusLabels as $k => $lbl)
                        <option value="{{ $k }}" @selected(request('status') === $k)>{{ $lbl }}</option>
                    @endforeach
                </select>
                <input type="date" name="start_date" value="{{ request('start_date') }}" onchange="this.form.submit()" class="rounded-xl border border-[#C2CCDF] px-2.5 py-1.5 text-xs bg-white text-[#1F2C5D]">
                <input type="date" name="end_date" value="{{ request('end_date') }}" onchange="this.form.submit()" class="rounded-xl border border-[#C2CCDF] px-2.5 py-1.5 text-xs bg-white text-[#1F2C5D]">
                <a href="{{ route('bpbd.rekap.csv', request()->query()) }}" class="px-3 py-1.5 rounded-xl bg-[#3A539F] hover:bg-[#1F2C5D] text-white text-xs font-bold transition-all">
                    Ekspor CSV
                </a>
                @if(request('district_id') || request('village_id') || request('status') || request('start_date') || request('end_date'))
                    <a href="{{ route('bpbd.laporan') }}" class="px-3 py-1.5 rounded-xl border border-[#C2CCDF] text-xs font-bold text-[#1F2C5D] hover:bg-[#EEF2F8] transition-all">
                        Reset
                    </a>
                @endif
            </form>
        </div>

        @php
            $quickStatuses = [
                '' => 'Semua',
                \App\Models\FloodReport::STATUS_MENUNGGU => 'Menunggu',
                \App\Models\FloodReport::STATUS_DITINJAU => 'Sedang Ditinjau',
                \App\Models\FloodReport::STATUS_TERVERIFIKASI => 'Terverifikasi',
                \App\Models\FloodReport::STATUS_SELESAI => 'Selesai',
            ];
            $baseQuery = request()->except('status', 'page');
        @endphp
        <div class="flex flex-wrap items-center gap-1.5 text-[11px] font-bold">
            @foreach($quickStatuses as $stKey => $stLabel)
                @php
                    $isActiveChip = (string) request('status', '') === (string) $stKey;
                    $chipQuery = $stKey === '' ? $baseQuery : array_merge($baseQuery, ['status' => $stKey]);
                @endphp
                <a href="{{ route('bpbd.laporan', $chipQuery) }}"
                   class="px-3 py-1 rounded-full border transition-colors {{ $isActiveChip ? 'bg-[#1F2C5D] text-white border-[#1F2C5D]' : 'bg-[#F7F9FC] text-[#1F2C5D] border-[#C2CCDF] hover:bg-[#EEF2F8]' }}">
                    {{ $stLabel }}
                </a>
            @endforeach
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="text-[#829FB6] border-b border-[#C2CCDF]">
                        <th class="py-2.5 pr-3 font-bold">Kode Laporan</th>
                        <th class="py-2.5 pr-3 font-bold">Desa &amp; Kecamatan</th>
                        <th class="py-2.5 pr-3 font-bold">Ketinggian Air</th>
                        <th class="py-2.5 pr-3 font-bold">Pelapor &amp; Ringkasan</th>
                        <th class="py-2.5 pr-3 font-bold">Waktu Masuk</th>
                        <th class="py-2.5 pr-3 font-bold">Status Verifikasi</th>
                        <th class="py-2.5 font-bold">Verifikasi / Override BPBD</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#EEF2F8]">
                    @forelse($reports as $r)
                        <tr class="hover:bg-[#F7F9FC] transition-colors align-top">
                            <td class="py-3 pr-3 font-mono font-extrabold text-[#3A539F] whitespace-nowrap">{{ $r->report_code }}</td>
                            <td class="py-3 pr-3">
                                <p class="font-bold text-[#1F2C5D]">Desa {{ $r->village?->name }}</p>
                                <p class="text-[10px] text-[#829FB6]">Kec. {{ $r->village?->district?->name }}</p>
                            </td>
                            <td class="py-3 pr-3 font-semibold text-[#1F2C5D] whitespace-nowrap">{{ $r->waterLevelLabel() }}</td>
                            <td class="py-3 pr-3 max-w-xs">
                                <p class="font-medium text-slate-700">{{ $r->reporter?->name ?? 'Anonim' }}</p>
                                <p class="text-[10px] text-[#829FB6] font-mono">{{ $r->latitude }}, {{ $r->longitude }}</p>
                                <p class="text-[11px] text-slate-600 truncate mt-0.5">{{ $r->description }}</p>
                                @if($r->photo_path)
                                    <div class="mt-1.5 flex items-center gap-2">
                                        <button type="button"
                                                onclick="openPhotoLightbox({{ json_encode(route('reports.photo', $r)) }}, {{ json_encode(route('reports.photo', [$r, 'download' => 1])) }}, {{ json_encode('Foto Laporan ' . $r->report_code . ' · Desa ' . ($r->village?->name ?? 'Sambas')) }})"
                                                class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-[#EEF2F8] hover:bg-[#3A539F] text-[#3A539F] hover:text-white text-[10px] font-bold transition cursor-pointer">
                                            <span>Lihat Foto</span>
                                        </button>
                                        <a href="{{ route('reports.photo', [$r, 'download' => 1]) }}"
                                           download
                                           class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg border border-[#C2CCDF] bg-white hover:bg-[#EEF2F8] text-[#1F2C5D] text-[10px] font-bold transition">
                                            <span>Unduh</span>
                                        </a>
                                    </div>
                                @endif
                            </td>
                            <td class="py-3 pr-3 text-[#829FB6] whitespace-nowrap">{{ $r->created_at->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB</td>
                            <td class="py-3 pr-3 whitespace-nowrap">
                                @if($r->status === 'terverifikasi')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-emerald-100 text-emerald-800 border border-emerald-300">Terverifikasi</span>
                                @elseif($r->status === 'selesai')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-slate-200 text-slate-700 border border-slate-300">Selesai</span>
                                @elseif($r->status === 'sedang_ditinjau')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-[#EEF2F8] text-[#3A539F] border border-[#C2CCDF]">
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
                            <td class="py-3">
                                <form method="POST" action="{{ route('bpbd.laporan.verify', $r) }}" class="flex flex-wrap items-center gap-1.5">
                                    @csrf
                                    @method('PATCH')
                                    <select name="status" class="rounded-xl border border-[#C2CCDF] px-2 py-1 text-[11px] bg-white text-[#1F2C5D] focus:ring-2 focus:ring-[#3A539F] outline-none">
                                        @foreach($statusLabels as $k => $lbl)
                                            <option value="{{ $k }}" @selected($r->status === $k)>{{ $lbl }}</option>
                                        @endforeach
                                    </select>
                                    <input type="text" name="verifier_note" value="{{ $r->verifier_note }}" placeholder="Catatan BPBD (opsional)"
                                           class="w-36 rounded-xl border border-[#C2CCDF] px-2 py-1 text-[11px] text-[#1F2C5D] focus:ring-2 focus:ring-[#3A539F] outline-none">
                                    <button type="submit" class="px-2.5 py-1 rounded-xl bg-[#3A539F] hover:bg-[#1F2C5D] text-white text-[11px] font-bold transition-all cursor-pointer">
                                        Simpan
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-[#829FB6] text-xs">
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
@endsection
