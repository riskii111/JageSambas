@extends('layouts.app')

@section('title', 'Kesiapsiagaan Lapangan — Operator Desa ' . $village->name)

@section('content')
@php
    $desaRoadStatus = (string) ($village->road_access_status ?: \App\Models\Village::ROAD_ACCESS_LANCAR);
    $desaRoadBadge = match ($desaRoadStatus) {
        'wajib_perahu' => 'bg-red-50 text-red-700 border-red-200',
        'terbatas' => 'bg-amber-50 text-amber-800 border-amber-200',
        default => 'bg-emerald-50 text-emerald-700 border-emerald-200',
    };
    $desaVulnTotal = $village->totalVulnerableCount();
    $desaHouses = (int) ($village->affected_houses_count ?? 0);
    $desaKk = (int) ($village->affected_kk_count ?? 0);
    $desaPeople = (int) ($village->affected_people_count ?? 0);
    $desaEvacuees = (int) ($activeImpact?->evacuees_count ?? 0);
    $desaImpactDate = $activeImpact?->impact_date?->format('Y-m-d') ?? now('Asia/Jakarta')->toDateString();
    $desaImpactStatus = (string) ($activeImpact?->status ?? \App\Models\VillageFloodImpact::STATUS_AKTIF);
    $desaImpactNotes = (string) ($activeImpact?->notes ?? '');
@endphp

<div class="space-y-4 w-full">

    <!-- 1. HEADER HALAMAN -->
    <header class="bg-white border border-[#E5E9F0] rounded-3xl p-3 md:py-2.5 md:px-4 shadow-sm flex items-center justify-between gap-2">
        <div class="flex items-center gap-2.5 min-w-0">
            <div class="w-8 h-8 rounded-xl bg-[#FFF3E8] text-[#F26513] flex items-center justify-center shrink-0 border border-[#FDBA74]/60">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                </svg>
            </div>
            <div class="min-w-0">
                <h1 class="text-sm md:text-base font-extrabold text-[#162A45] tracking-tight leading-tight truncate">
                    Kesiapsiagaan Lapangan — Desa {{ $village->name }}
                </h1>
                <p class="text-[10px] md:text-[11px] text-[#5A6B82] font-medium leading-tight truncate">
                    Kec. {{ $village->district?->name }} · Akses jalan, kelompok rentan (Non-PII), dan rekap dampak harian desa
                </p>
            </div>
        </div>

        @include('components.profile-badge')
    </header>

    <!-- 2. RINGKASAN CEPAT 3 KARTU -->
    <section class="grid grid-cols-1 md:grid-cols-3 gap-3">
        <div class="bg-white border border-[#E5E9F0] rounded-2xl p-3.5 shadow-2xs flex items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="text-[10px] font-bold uppercase tracking-wider text-[#5A6B82]">Akses Jalan Desa</p>
                <div class="mt-1 flex items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-extrabold border {{ $desaRoadBadge }}">
                        {{ $village->roadAccessLabel() }}
                    </span>
                </div>
                @if($village->road_access_updated_at)
                    <p class="text-[10px] text-slate-500 mt-1">Update {{ $village->road_access_updated_at->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB</p>
                @endif
            </div>
            <div class="w-9 h-9 rounded-xl bg-[#F8F9FB] border border-[#E5E9F0] text-[#162A45] flex items-center justify-center shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                </svg>
            </div>
        </div>

        <div class="bg-white border border-[#E5E9F0] rounded-2xl p-3.5 shadow-2xs flex items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="text-[10px] font-bold uppercase tracking-wider text-[#5A6B82]">Kelompok Rentan (Non-PII)</p>
                <p class="text-lg font-extrabold text-[#162A45] font-mono-num leading-tight mt-0.5">
                    {{ number_format($desaVulnTotal, 0, ',', '.') }} <span class="text-xs font-bold text-[#5A6B82]">Jiwa</span>
                </p>
                <p class="text-[10px] text-slate-500 mt-0.5 truncate">
                    Lansia {{ (int) ($village->vulnerable_elderly_count ?? 0) }} · Balita {{ (int) ($village->vulnerable_toddlers_count ?? 0) }} · Bumil {{ (int) ($village->vulnerable_pregnant_count ?? 0) }} · Disabilitas {{ (int) ($village->vulnerable_disabled_count ?? 0) }}
                </p>
            </div>
            <div class="w-9 h-9 rounded-xl bg-[#F8F9FB] border border-[#E5E9F0] text-[#162A45] flex items-center justify-center shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
            </div>
        </div>

        <div class="bg-white border border-[#E5E9F0] rounded-2xl p-3.5 shadow-2xs flex items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="text-[10px] font-bold uppercase tracking-wider text-[#5A6B82]">Dampak Aktif Saat Ini</p>
                <p class="text-sm font-extrabold text-[#EA580C] font-mono-num leading-tight mt-1">
                    {{ number_format($desaHouses, 0, ',', '.') }} Rmh · {{ number_format($desaKk, 0, ',', '.') }} KK · {{ number_format($desaPeople, 0, ',', '.') }} Jiwa
                </p>
                <p class="text-[10px] text-slate-500 mt-0.5">
                    @if($activeImpact)
                        Aktif sejak {{ $activeImpact->impact_date?->translatedFormat('d M Y') }} · Pengungsi: {{ number_format($desaEvacuees, 0, ',', '.') }} Jiwa
                    @else
                        Tidak ada kejadian dampak aktif tercatat
                    @endif
                </p>
            </div>
            <div class="w-9 h-9 rounded-xl bg-[#FFF3E8] border border-[#FDBA74]/60 text-[#EA580C] flex items-center justify-center shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                </svg>
            </div>
        </div>
    </section>

    <!-- 3. FORMULIR KESIAPSIAGAAN LAPANGAN -->
    <section class="bg-white border border-[#E5E9F0] rounded-2xl shadow-2xs p-4 md:p-5 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100">
            <div>
                <h2 class="text-sm md:text-base font-extrabold text-[#162A45]">Pembaruan Kesiapsiagaan &amp; Dampak Banjir Desa</h2>
                <p class="text-[11px] text-slate-500">Pembaruan jalur darat/perahu, profil kelompok rentan, serta rekap agregat rumah/KK/jiwa terdampak (tanpa NIK)</p>
            </div>
            <div class="flex flex-wrap items-center gap-1.5 text-[10.5px]">
                <span class="px-2.5 py-1 rounded-full font-extrabold border {{ $desaRoadBadge }}">
                    {{ $village->roadAccessLabel() }}
                </span>
                <span class="px-2.5 py-1 rounded-full font-bold bg-[#F8F9FB] text-[#162A45] border border-[#E5E9F0]">
                    Total Rentan: {{ number_format($desaVulnTotal, 0, ',', '.') }} Jiwa
                </span>
            </div>
        </div>

        <form method="POST" action="{{ route('desa.kesiapsiagaan.update') }}" class="grid grid-cols-1 lg:grid-cols-2 gap-4 items-start">
            @csrf
            @method('PATCH')
            <input type="hidden" name="_redirect_to" value="kesiapsiagaan">

            <div class="rounded-xl bg-[#F8F9FB] border border-[#E5E9F0] p-3.5 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-extrabold text-[#162A45]">Status Akses Jalan Desa</span>
                    @if($village->road_access_updated_at)
                        <span class="text-[10px] text-slate-500 font-medium">Update {{ $village->road_access_updated_at->copy()->timezone('Asia/Jakarta')->translatedFormat('d M, H:i') }} WIB</span>
                    @endif
                </div>
                <div>
                    <label for="desa-road-status" class="block text-[11px] font-bold text-slate-700 mb-1">Kondisi Jalur Darat</label>
                    <select id="desa-road-status" name="road_access_status"
                            class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-white px-3 text-xs font-bold text-[#162A45] focus:border-[#F26513] focus:ring-2 focus:ring-[#F26513]/15 outline-none">
                        @foreach(\App\Models\Village::roadAccessStatuses() as $rKey => $rLbl)
                            <option value="{{ $rKey }}" @selected(old('road_access_status', $desaRoadStatus) === $rKey)>{{ $rLbl }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="desa-road-note" class="block text-[11px] font-bold text-slate-700 mb-1">Catatan Titik Putus / Arah Dermaga <span class="font-normal text-slate-400">(Opsional)</span></label>
                    <input type="text" id="desa-road-note" name="road_access_note" maxlength="300"
                           value="{{ old('road_access_note', $village->road_access_note) }}"
                           placeholder="Contoh: Jalan poros KM 3 terendam; evakuasi via Dermaga Pasar"
                           class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-white px-3 text-xs text-[#162A45] placeholder:text-slate-400 focus:border-[#F26513] focus:ring-2 focus:ring-[#F26513]/15 outline-none">
                </div>
            </div>

            <div class="rounded-xl bg-[#F8F9FB] border border-[#E5E9F0] p-3.5 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-extrabold text-[#162A45]">Profil Kelompok Rentan (Agregat Non-PII)</span>
                    @if($village->vulnerable_updated_at)
                        <span class="text-[10px] text-slate-500 font-medium">Update {{ $village->vulnerable_updated_at->copy()->timezone('Asia/Jakarta')->translatedFormat('d M, H:i') }} WIB</span>
                    @endif
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                    <div>
                        <label for="vuln-elderly" class="block text-[10.5px] font-bold text-slate-700 mb-1">Lansia</label>
                        <input type="number" id="vuln-elderly" name="vulnerable_elderly_count" min="0" max="50000" step="1" inputmode="numeric" onfocus="this.select()"
                               value="{{ old('vulnerable_elderly_count', (int) ($village->vulnerable_elderly_count ?? 0)) }}"
                               class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-white px-2.5 text-xs font-bold font-mono-num text-[#162A45] focus:border-[#F26513] outline-none">
                    </div>
                    <div>
                        <label for="vuln-toddlers" class="block text-[10.5px] font-bold text-slate-700 mb-1">Balita</label>
                        <input type="number" id="vuln-toddlers" name="vulnerable_toddlers_count" min="0" max="50000" step="1" inputmode="numeric" onfocus="this.select()"
                               value="{{ old('vulnerable_toddlers_count', (int) ($village->vulnerable_toddlers_count ?? 0)) }}"
                               class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-white px-2.5 text-xs font-bold font-mono-num text-[#162A45] focus:border-[#F26513] outline-none">
                    </div>
                    <div>
                        <label for="vuln-pregnant" class="block text-[10.5px] font-bold text-slate-700 mb-1">Ibu Hamil</label>
                        <input type="number" id="vuln-pregnant" name="vulnerable_pregnant_count" min="0" max="50000" step="1" inputmode="numeric" onfocus="this.select()"
                               value="{{ old('vulnerable_pregnant_count', (int) ($village->vulnerable_pregnant_count ?? 0)) }}"
                               class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-white px-2.5 text-xs font-bold font-mono-num text-[#162A45] focus:border-[#F26513] outline-none">
                    </div>
                    <div>
                        <label for="vuln-disabled" class="block text-[10.5px] font-bold text-slate-700 mb-1">Disabilitas</label>
                        <input type="number" id="vuln-disabled" name="vulnerable_disabled_count" min="0" max="50000" step="1" inputmode="numeric" onfocus="this.select()"
                               value="{{ old('vulnerable_disabled_count', (int) ($village->vulnerable_disabled_count ?? 0)) }}"
                               class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-white px-2.5 text-xs font-bold font-mono-num text-[#162A45] focus:border-[#F26513] outline-none">
                    </div>
                </div>
                <div>
                    <label for="vuln-notes" class="block text-[11px] font-bold text-slate-700 mb-1">Kebutuhan Evakuasi Khusus <span class="font-normal text-slate-400">(Dusun/RW saja, tanpa NIK)</span></label>
                    <input type="text" id="vuln-notes" name="vulnerable_notes" maxlength="400"
                           value="{{ old('vulnerable_notes', $village->vulnerable_notes) }}"
                           placeholder="Contoh: Dusun Hilir butuh perahu landai & kursi roda"
                           class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-white px-3 text-xs text-[#162A45] placeholder:text-slate-400 focus:border-[#F26513] outline-none">
                </div>
            </div>

            <div class="lg:col-span-2 rounded-xl bg-[#F8F9FB] border border-[#E5E9F0] p-3.5 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <span class="text-xs font-extrabold text-[#162A45]">Rekap Dampak Banjir Desa Per Tanggal (Agregat Resmi BPBD · Non-PII)</span>
                        <p class="text-[10.5px] text-slate-500">Catat per tanggal kejadian (otomatis masuk rekap harian/bulanan/tahunan &amp; tidak ganda per laporan warga)</p>
                    </div>
                    <div class="flex items-center gap-2">
                        @if($activeImpact)
                            <span class="px-2 py-0.5 rounded-full bg-red-50 text-red-700 border border-red-200 text-[10px] font-extrabold">
                                Aktif: {{ $activeImpact->impact_date?->translatedFormat('d M Y') }}
                            </span>
                        @endif
                        @if($village->impact_updated_at)
                            <span class="text-[10px] text-slate-500 font-medium">Update {{ $village->impact_updated_at->copy()->timezone('Asia/Jakarta')->translatedFormat('d M, H:i') }} WIB</span>
                        @endif
                    </div>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5 items-end">
                    <div>
                        <label for="impact-date" class="block text-[10.5px] font-bold text-slate-700 mb-1">Tanggal Kejadian</label>
                        <input type="date" id="impact-date" name="impact_date"
                               value="{{ old('impact_date', $desaImpactDate) }}"
                               class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-white px-2.5 text-xs font-semibold text-[#162A45] focus:border-[#F26513] outline-none">
                    </div>
                    <div>
                        <label for="impact-houses" class="block text-[10.5px] font-bold text-slate-700 mb-1">Rumah Terdampak</label>
                        <input type="number" id="impact-houses" name="affected_houses_count" min="0" max="500000" step="1" inputmode="numeric" onfocus="this.select()"
                               value="{{ old('affected_houses_count', $desaHouses) }}"
                               class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-white px-2.5 text-xs font-bold font-mono-num text-[#162A45] focus:border-[#F26513] outline-none">
                    </div>
                    <div>
                        <label for="impact-kk" class="block text-[10.5px] font-bold text-slate-700 mb-1">KK Terdampak</label>
                        <input type="number" id="impact-kk" name="affected_kk_count" min="0" max="500000" step="1" inputmode="numeric" onfocus="this.select()"
                               value="{{ old('affected_kk_count', $desaKk) }}"
                               class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-white px-2.5 text-xs font-bold font-mono-num text-[#162A45] focus:border-[#F26513] outline-none">
                    </div>
                    <div>
                        <label for="impact-people" class="block text-[10.5px] font-bold text-slate-700 mb-1">Jiwa Terdampak</label>
                        <input type="number" id="impact-people" name="affected_people_count" min="0" max="500000" step="1" inputmode="numeric" onfocus="this.select()"
                               value="{{ old('affected_people_count', $desaPeople) }}"
                               class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-white px-2.5 text-xs font-bold font-mono-num text-[#162A45] focus:border-[#F26513] outline-none">
                    </div>
                    <div>
                        <label for="impact-evacuees" class="block text-[10.5px] font-bold text-slate-700 mb-1">Pengungsi (Jiwa)</label>
                        <input type="number" id="impact-evacuees" name="evacuees_count" min="0" max="500000" step="1" inputmode="numeric" onfocus="this.select()"
                               value="{{ old('evacuees_count', $desaEvacuees) }}"
                               class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-white px-2.5 text-xs font-bold font-mono-num text-[#162A45] focus:border-[#F26513] outline-none">
                    </div>
                    <div>
                        <label for="impact-status" class="block text-[10.5px] font-bold text-slate-700 mb-1">Status Kejadian</label>
                        <select id="impact-status" name="impact_status"
                                class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-white px-2 text-xs font-bold text-[#162A45] focus:border-[#F26513] outline-none">
                            @foreach(\App\Models\VillageFloodImpact::statusLabels() as $stKey => $stLbl)
                                <option value="{{ $stKey }}" @selected(old('impact_status', $desaImpactStatus) === $stKey)>{{ $stLbl }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <label for="impact-notes" class="block text-[10.5px] font-bold text-slate-700 mb-1">Catatan Dampak Kejadian <span class="font-normal text-slate-400">(Opsional)</span></label>
                    <input type="text" id="impact-notes" name="impact_notes" maxlength="400"
                           value="{{ old('impact_notes', $desaImpactNotes) }}"
                           placeholder="Contoh: Genangan di Dusun Hilir &amp; Pasar Tebas, 20 warga mengungsi ke balai"
                           class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-white px-3 text-xs text-[#162A45] placeholder:text-slate-400 focus:border-[#F26513] outline-none">
                </div>
            </div>

            <div class="lg:col-span-2 flex flex-wrap items-center justify-between gap-2.5 pt-2 border-t border-slate-100">
                <p class="text-[11px] text-[#5A6B82]">
                    Menyimpan pembaruan <strong class="text-[#162A45]">Akses Jalan</strong>, <strong class="text-[#162A45]">Kelompok Rentan</strong>, dan <strong class="text-[#162A45]">Dampak Banjir Desa</strong> sekaligus (terhubung ke Admin BPBD).
                </p>
                <div class="flex flex-wrap items-center gap-2 ml-auto w-full sm:w-auto justify-end">
                    @if($activeImpact)
                        <button type="submit" form="desa-resolve-impact-form"
                                class="w-full sm:w-auto h-9 px-3.5 rounded-xl border border-emerald-300 bg-emerald-50 hover:bg-emerald-700 text-emerald-800 hover:text-white text-xs font-extrabold transition-colors cursor-pointer shrink-0">
                            Tandai Surut / Selesai
                        </button>
                    @endif
                    <button type="submit"
                            class="w-full sm:w-auto h-9 px-5 rounded-xl bg-[#162A45] hover:bg-[#F26513] text-white text-xs font-extrabold transition-colors cursor-pointer shrink-0">
                        Simpan Kesiapsiagaan Desa
                    </button>
                </div>
            </div>
        </form>
        @if($activeImpact)
            <form id="desa-resolve-impact-form" method="POST" action="{{ route('desa.dampak.resolve', $activeImpact) }}" class="hidden">
                @csrf
                @method('PATCH')
            </form>
        @endif
    </section>

    <!-- 4. RIWAYAT DAMPAK HARIAN DESA -->
    <section class="bg-white border border-[#E5E9F0] rounded-2xl shadow-2xs p-4 md:p-5 space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-sm font-extrabold text-[#162A45]">Riwayat Catatan Dampak Desa {{ $village->name }}</h2>
                <p class="text-[11px] text-[#5A6B82]">Catatan terbaru per tanggal kejadian (otomatis terhubung ke Riwayat &amp; Rekap Excel)</p>
            </div>
            <a href="{{ route('desa.rekap') }}"
               class="inline-flex items-center gap-1.5 h-8 px-3 rounded-xl border border-[#DCE3EC] bg-white hover:bg-[#F5F7FA] text-xs font-bold text-[#162A45] transition">
                <span>Buka Riwayat &amp; Ekspor →</span>
            </a>
        </div>

        @if($recentImpacts->isNotEmpty())
            <div class="overflow-x-auto rounded-xl border border-[#E5E9F0]">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="bg-[#F5F7FA] text-[#5A6B82] border-b border-[#E5E9F0] text-[10px] uppercase tracking-wider">
                            <th class="py-2.5 px-3 font-extrabold">Tanggal</th>
                            <th class="py-2.5 px-3 font-extrabold text-center whitespace-nowrap">Rumah</th>
                            <th class="py-2.5 px-3 font-extrabold text-center whitespace-nowrap">KK</th>
                            <th class="py-2.5 px-3 font-extrabold text-center whitespace-nowrap">Jiwa</th>
                            <th class="py-2.5 px-3 font-extrabold text-center whitespace-nowrap">Pengungsi</th>
                            <th class="py-2.5 px-3 font-extrabold">Catatan</th>
                            <th class="py-2.5 px-3 font-extrabold text-center">Status</th>
                            <th class="py-2.5 px-3 font-extrabold text-center whitespace-nowrap">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#F1F5F9]">
                        @foreach($recentImpacts as $imp)
                            @php
                                $impUpdatedWib = $imp->updated_at?->copy()->timezone('Asia/Jakarta')->format('H:i');
                                $impActorFull = $imp->recorder
                                    ? ($imp->recorder->role === \App\Models\User::ROLE_ADMIN_BPBD ? 'Admin BPBD' : 'Operator Desa')
                                    : null;
                                $impActorLabel = $imp->recorder
                                    ? ($imp->recorder->role === \App\Models\User::ROLE_ADMIN_BPBD ? 'BPBD' : 'Op. Desa')
                                    : null;
                            @endphp
                            <tr class="hover:bg-[#F8F9FB]">
                                <td class="py-2.5 px-3 whitespace-nowrap">
                                    <span class="block font-bold text-[#162A45]">{{ $imp->impact_date?->translatedFormat('d M Y') }}</span>
                                    @if($impUpdatedWib)
                                        <span @if($impActorFull) title="Diperbarui oleh {{ $impActorFull }}" @endif class="block text-[10px] font-medium text-[#5A6B82]">{{ $impUpdatedWib }} WIB{{ $impActorLabel ? ' · ' . $impActorLabel : '' }}</span>
                                    @endif
                                </td>
                                <td class="py-2.5 px-3 text-center whitespace-nowrap font-mono-num font-bold text-[#162A45]">{{ number_format($imp->affected_houses_count, 0, ',', '.') }}</td>
                                <td class="py-2.5 px-3 text-center whitespace-nowrap font-mono-num font-bold text-[#162A45]">{{ number_format($imp->affected_kk_count, 0, ',', '.') }}</td>
                                <td class="py-2.5 px-3 text-center whitespace-nowrap font-mono-num font-black text-[#EA580C]">{{ number_format($imp->affected_people_count, 0, ',', '.') }}</td>
                                <td class="py-2.5 px-3 text-center whitespace-nowrap font-mono-num font-bold text-[#162A45]">{{ number_format($imp->evacuees_count, 0, ',', '.') }}</td>
                                <td class="py-2.5 px-3 text-[11px] text-[#5A6B82] max-w-[240px] truncate" title="{{ $imp->notes }}">{{ $imp->notes ?: '—' }}</td>
                                <td class="py-2.5 px-3 text-center whitespace-nowrap">
                                    @if($imp->status === \App\Models\VillageFloodImpact::STATUS_SELESAI)
                                        <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold">Selesai / Surut</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full bg-red-50 text-red-700 border border-red-200 text-[10px] font-bold">Aktif</span>
                                    @endif
                                </td>
                                <td class="py-2.5 px-3 text-center whitespace-nowrap">
                                    @if($imp->status === \App\Models\VillageFloodImpact::STATUS_AKTIF)
                                        <form method="POST" action="{{ route('desa.dampak.resolve', $imp) }}" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="px-2.5 py-1 rounded-lg border border-emerald-300 bg-emerald-50 hover:bg-emerald-700 text-emerald-800 hover:text-white text-[10.5px] font-bold transition-colors cursor-pointer">
                                                Tandai Surut
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-[10.5px] text-[#5A6B82]">Arsip</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="text-xs text-[#5A6B82] bg-[#F8F9FB] border border-[#E5E9F0] rounded-xl px-3.5 py-3">
                Belum ada riwayat catatan dampak untuk Desa {{ $village->name }}. Isi formulir di atas saat terjadi genangan atau banjir.
            </p>
        @endif
    </section>

</div>
@endsection
