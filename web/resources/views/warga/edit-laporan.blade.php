@extends('layouts.app')

@section('title', 'Perbaiki Laporan Banjir — JageSambas')

@push('head')
<link href="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.css" rel="stylesheet" />
<script src="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.js"></script>
<script src="{{ asset('js/sambas-map-guard.js') }}"></script>
<style>
    .maplibregl-popup-content {
        border-radius: 14px !important;
        padding: 10px 14px !important;
        font-family: 'Plus Jakarta Sans', sans-serif !important;
    }
    #mini-map .maplibregl-canvas {
        cursor: crosshair;
    }
    @keyframes coordFlash {
        0% { box-shadow: 0 0 0 3px rgba(242, 101, 19, 0.35); border-color: #162A45; background-color: #FFF7F2; }
        100% { box-shadow: 0 0 0 0 rgba(242, 101, 19, 0); }
    }
    .coord-updated-flash {
        animation: coordFlash 0.65s ease-out;
    }
</style>
@endpush

@section('content')
<div class="space-y-4 w-full">

    <header class="bg-white border border-[#5A6B82]/25 rounded-2xl px-4 py-3 shadow-2xs flex items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
            <div class="w-9 h-9 rounded-xl bg-[#FFF3E8] text-[#EA580C] border border-[#FDBA74]/60 flex items-center justify-center shadow-xs shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                </svg>
            </div>
            <div class="min-w-0">
                <h1 class="text-sm md:text-base font-extrabold text-[#162A45] tracking-tight leading-tight truncate">Perbaiki Laporan · {{ $report->report_code }}</h1>
                <p class="text-[11px] text-[#5A6B82] font-medium leading-snug mt-0.5 truncate">Perbarui data laporan Anda lalu kirim ulang untuk verifikasi Operator Desa</p>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('warga.laporan-saya') }}" class="px-3 py-1.5 rounded-xl border border-[#5A6B82]/30 text-xs font-bold text-[#162A45] hover:bg-[#F5F7FA] transition-all">
                &larr; Kembali
            </a>
            @include('components.profile-badge')
        </div>
    </header>

    @if($report->verifier_note)
        <div class="p-4 rounded-2xl bg-[#FFF3E8] border border-[#FDBA74]/70 text-[#162A45] text-xs space-y-1 shadow-xs">
            <p class="font-extrabold uppercase tracking-wider text-[11px] text-[#EA580C]">Catatan Perbaikan dari Petugas Verifikator:</p>
            <p class="font-medium leading-relaxed">{{ $report->verifier_note }}</p>
        </div>
    @endif

    <form method="POST" action="{{ route('warga.laporan.update', $report) }}" enctype="multipart/form-data" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        @csrf
        @method('PATCH')

        <div class="lg:col-span-7 bg-white border border-[#E5E9F0] rounded-3xl p-5 md:p-6 shadow-2xs space-y-4">
            <div>
                <label for="village-edit-select_search" class="block text-xs font-bold text-[#162A45] mb-1.5 flex items-center justify-between">
                    <span>Desa Lokasi Kejadian (Kab. Sambas)</span>
                    <span class="text-[11px] text-red-600 font-bold">* Wajib</span>
                </label>
                @include('components.village-search', [
                    'id' => 'village-edit-select',
                    'name' => 'village_id',
                    'districts' => $districts,
                    'selected' => old('village_id', $report->village_id),
                    'required' => true,
                    'theme' => 'warga',
                    'placeholder' => 'Cari nama desa di Kabupaten Sambas...',
                ])
            </div>

            @php
                $curDusun = $report->ai_extracted_json['dusun'] ?? '';
                $curRtRw = $report->ai_extracted_json['rt_rw'] ?? '';
                if (strtolower(trim((string) $curDusun)) === 'belum diketahui') {
                    $curDusun = '';
                }
                if (strtolower(trim((string) $curRtRw)) === 'belum diketahui') {
                    $curRtRw = '';
                }
            @endphp
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="dusun-edit-input" class="block text-xs font-bold text-[#162A45] mb-1.5">Dusun <span class="text-[11px] font-medium text-[#5A6B82]">(Opsional)</span></label>
                    <input id="dusun-edit-input" type="text" name="dusun" maxlength="120" value="{{ old('dusun', $curDusun) }}"
                           placeholder="Contoh: Dusun Mekar Jaya"
                           class="w-full rounded-xl border border-[#DCE3EC] px-3 py-2 text-xs text-[#162A45] bg-[#F8F9FB] focus:bg-white hover:border-[#F26513] focus:border-[#162A45] focus:ring-2 focus:ring-[#F26513]/30 outline-none transition-all">
                </div>
                <div>
                    <label for="rtrw-edit-input" class="block text-xs font-bold text-[#162A45] mb-1.5">RT / RW <span class="text-[11px] font-medium text-[#5A6B82]">(Opsional)</span></label>
                    <input id="rtrw-edit-input" type="text" name="rt_rw" maxlength="40" value="{{ old('rt_rw', $curRtRw) }}"
                           placeholder="Contoh: RT 02 / RW 01"
                           class="w-full rounded-xl border border-[#DCE3EC] px-3 py-2 text-xs text-[#162A45] bg-[#F8F9FB] focus:bg-white hover:border-[#F26513] focus:border-[#162A45] focus:ring-2 focus:ring-[#F26513]/30 outline-none transition-all">
                </div>
            </div>

            <div class="bg-[#F8F9FB] border border-[#E5E9F0] rounded-2xl p-4 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-bold text-[#162A45]">Koordinat Titik Kejadian (GPS)</span>
                    <span class="text-[11px] text-[#5A6B82] font-semibold">Presisi Desimal 6 Angka</span>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="lat-input" class="block text-[11px] font-bold text-[#5A6B82] mb-1">Latitude GPS</label>
                        <input id="lat-input" type="text" inputmode="decimal" name="latitude" value="{{ old('latitude', number_format((float) $report->latitude, 6, '.', '')) }}" required
                               class="w-full rounded-xl border border-[#DCE3EC] px-3 py-2 text-xs font-mono font-semibold bg-white text-[#162A45] hover:border-[#F26513] focus:border-[#162A45] focus:ring-2 focus:ring-[#F26513]/30 outline-none transition-all">
                    </div>
                    <div>
                        <label for="lng-input" class="block text-[11px] font-bold text-[#5A6B82] mb-1">Longitude GPS</label>
                        <input id="lng-input" type="text" inputmode="decimal" name="longitude" value="{{ old('longitude', number_format((float) $report->longitude, 6, '.', '')) }}" required
                               class="w-full rounded-xl border border-[#DCE3EC] px-3 py-2 text-xs font-mono font-semibold bg-white text-[#162A45] hover:border-[#F26513] focus:border-[#162A45] focus:ring-2 focus:ring-[#F26513]/30 outline-none transition-all">
                    </div>
                </div>

                <p class="text-[11px] text-[#5A6B82] leading-relaxed">
                    Klik titik pada peta, geser pin merah, gunakan GPS otomatis, atau ketik/tempel koordinat manual.
                </p>

                <button type="button" onclick="ambilGps()" id="btn-gps"
                        class="px-3.5 py-2 rounded-xl bg-[#162A45] hover:bg-[#1E3A5F] text-white text-xs font-bold transition-all shadow-xs inline-flex items-center gap-1.5 cursor-pointer">
                    <svg class="w-3.5 h-3.5 text-[#FDBA74]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-2.21 0-4 1.79-4 4s1.79 4 4 4 4-1.79 4-4-1.79-4-4-4zm8.94 3A8.994 8.994 0 0013 3.06V1h-2v2.06A8.994 8.994 0 003.06 11H1v2h2.06A8.994 8.994 0 0011 20.94V23h2v-2.06A8.994 8.994 0 0020.94 13H23v-2h-2.06zM12 19c-3.87 0-7-3.13-7-7s3.13-7 7-7 7 3.13 7 7-3.13 7-7 7z"/>
                    </svg>
                    <span>Perbarui dari GPS Perangkat</span>
                </button>
                <p id="gps-detect-status" class="hidden text-[11px] font-bold rounded-xl px-3 py-2 border"></p>
            </div>

            <div>
                <label class="block text-xs font-bold text-[#162A45] mb-1.5">Perkiraan Tinggi Air</label>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
                    @foreach($waterLevels as $key => $label)
                        <label class="relative flex items-center gap-2 p-2.5 rounded-xl border border-[#DCE3EC] bg-[#F8F9FB] hover:bg-[#FFF7F2] cursor-pointer transition-all has-[:checked]:bg-[#FFF3E8] has-[:checked]:border-[#F26513] has-[:checked]:ring-2 has-[:checked]:ring-[#F26513]/25">
                            <input type="radio" name="water_level" value="{{ $key }}" @checked(old('water_level', $report->water_level) === $key) class="sr-only">
                            <span class="text-[11px] font-extrabold text-[#162A45] leading-tight">{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            @php
                $existingPhotoPaths = $report->photoPaths();
                $existingPhotoItems = $report->photoItems('Foto Laporan ' . $report->report_code);
                $editInitialPhotos = [];
                foreach ($existingPhotoPaths as $idx => $p) {
                    $editInitialPhotos[] = [
                        'path' => $p,
                        'url' => $existingPhotoItems[$idx]['url'] ?? '',
                    ];
                }
            @endphp
            <div>
                <label class="block text-xs font-bold text-[#162A45] mb-1.5 flex items-center justify-between gap-2">
                    <span>Foto Kondisi Lapangan</span>
                    <span class="flex items-center gap-2">
                        <span class="text-[11px] text-[#5A6B82] font-medium">1–3 foto · Maks. 4MB/foto</span>
                        <span class="text-[11px] text-red-600 font-bold">* Wajib</span>
                    </span>
                </label>

                <input type="hidden" name="keep_photos_submitted" value="1">
                <div id="edit-keep-photos-inputs"></div>
                <input type="file"
                       id="edit-photos-input"
                       name="photos[]"
                       accept="image/jpeg,image/png,image/webp,image/*"
                       multiple
                       onchange="handleEditPhotosSelect(event)"
                       class="sr-only">

                <div class="rounded-2xl border border-[#DCE3EC] bg-[#F8F9FB] p-3 space-y-2.5">
                    <div id="edit-photos-grid" class="grid grid-cols-3 gap-2.5"></div>
                    <p id="edit-photos-status" class="text-[11px] font-semibold text-[#5A6B82]"></p>
                </div>
                <p id="edit-photos-error" class="hidden mt-1.5 text-[11px] font-semibold text-red-600"></p>
                @error('photos')
                    <p class="mt-1.5 text-[11px] font-semibold text-red-600">{{ $message }}</p>
                @enderror
                @error('photos.*')
                    <p class="mt-1.5 text-[11px] font-semibold text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="description-input" class="block text-xs font-bold text-[#162A45] mb-1.5">Cerita Kondisi di Lapangan</label>
                <textarea id="description-input" name="description" rows="4" required
                          class="w-full rounded-xl border border-[#DCE3EC] px-3.5 py-2.5 text-xs text-[#162A45] bg-[#F8F9FB] focus:bg-white hover:border-[#F26513] focus:border-[#162A45] focus:ring-2 focus:ring-[#F26513]/30 outline-none leading-relaxed transition-all">{{ old('description', $report->description) }}</textarea>
            </div>

            <button type="submit"
                    id="edit-submit-btn"
                    class="w-full py-3.5 rounded-xl bg-[#F26513] hover:bg-[#D9530A] text-white font-extrabold text-sm shadow-md transition-all flex items-center justify-center gap-2 cursor-pointer disabled:opacity-75 disabled:cursor-not-allowed">
                <svg id="edit-submit-icon" class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                </svg>
                <svg id="edit-submit-spinner" class="hidden w-4 h-4 text-white animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <span id="edit-submit-label">Kirim Ulang Revisi Laporan</span>
            </button>
        </div>

        <div class="lg:col-span-5 space-y-4 lg:sticky lg:top-4">
            <div class="bg-white border border-[#E5E9F0] rounded-3xl p-4 shadow-2xs space-y-3">
                <div>
                    <h3 class="text-xs font-extrabold text-[#162A45]">Pratinjau Titik Koordinat</h3>
                    <p class="text-[11px] text-[#5A6B82]">Geser pin merah atau klik peta untuk memperbaiki koordinat</p>
                </div>
                <div class="rounded-2xl overflow-hidden border border-[#E5E9F0] shadow-inner relative h-[42dvh] min-h-[260px] md:h-[360px]">
                    <div id="mini-map" class="w-full h-full"></div>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
let miniMap = null;
let reportMarker = null;
let lastValidLat = 1.2195;
let lastValidLng = 109.1705;
let editDetectSeq = 0;
let lastMapPickAt = 0;

function parseCoordValue(raw) {
    if (raw === null || raw === undefined) return NaN;
    const cleaned = String(raw).trim().replace(',', '.');
    if (cleaned === '' || !/^-?\d+(\.\d+)?$/.test(cleaned)) return NaN;
    const num = Number(cleaned);
    return Number.isFinite(num) ? num : NaN;
}

function flashCoordInputs() {
    ['lat-input', 'lng-input'].forEach(id => {
        const el = document.getElementById(id);
        if (!el) return;
        el.classList.remove('coord-updated-flash');
        void el.offsetWidth;
        el.classList.add('coord-updated-flash');
    });
}

function setGpsDetectStatus(msg, isOk) {
    const statusEl = document.getElementById('gps-detect-status');
    if (!statusEl) return;
    statusEl.textContent = msg;
    statusEl.className = 'text-[11px] font-bold rounded-xl px-3 py-2 border ' + (
        isOk
            ? 'bg-emerald-50 border-emerald-200 text-emerald-800'
            : 'bg-amber-50 border-amber-200 text-amber-900'
    );
    statusEl.classList.remove('hidden');
}

async function detectAndSyncVillage(lat, lng) {
    const seq = ++editDetectSeq;
    try {
        const res = await fetch(`/api/spatial/detect-village?lat=${encodeURIComponent(lat)}&lng=${encodeURIComponent(lng)}`);
        const data = await res.json();
        if (seq !== editDetectSeq) return;
        if (res.ok && data.found && data.village_id) {
            const vsRoot = document.querySelector('.jage-village-search[data-vs-id="village-edit-select"]');
            if (vsRoot && typeof vsRoot._setVillageById === 'function') {
                vsRoot._setVillageById(data.village_id);
            }
            setGpsDetectStatus(`✓ Koordinat diperbarui (${Number(lat).toFixed(6)}, ${Number(lng).toFixed(6)}) · Desa ${data.village_name}, Kec. ${data.district_name}`, true);
        } else {
            setGpsDetectStatus(data.message || 'Koordinat berada di luar poligon desa Kabupaten Sambas.', false);
        }
    } catch (_) {}
}

function updateCoords(lat, lng, fly = false, opts = {}) {
    const numLat = Number(lat);
    const numLng = Number(lng);
    const preserveInput = Boolean(opts.preserveInput);
    const silentOutside = Boolean(opts.silentOutside);
    const shouldFlash = Boolean(opts.flash);
    const latInput = document.getElementById('lat-input');
    const lngInput = document.getElementById('lng-input');

    if (!Number.isFinite(numLat) || !Number.isFinite(numLng) || !SambasMapGuard.isPointInSambas(numLng, numLat)) {
        if (!preserveInput) {
            if (latInput) latInput.value = Number(lastValidLat).toFixed(6);
            if (lngInput) lngInput.value = Number(lastValidLng).toFixed(6);
            if (reportMarker) reportMarker.setLngLat([lastValidLng, lastValidLat]);
        }
        if (!silentOutside) {
            SambasMapGuard.notifyOutsideSambas('Titik lokasi harus berada di dalam wilayah Kabupaten Sambas.');
            setGpsDetectStatus('Titik koordinat berada di luar wilayah Kabupaten Sambas.', false);
        }
        return false;
    }

    lastValidLat = numLat;
    lastValidLng = numLng;
    if (!preserveInput) {
        if (latInput) latInput.value = numLat.toFixed(6);
        if (lngInput) lngInput.value = numLng.toFixed(6);
    }
    if (reportMarker) reportMarker.setLngLat([numLng, numLat]);
    if (miniMap && fly) miniMap.flyTo({ center: [numLng, numLat], zoom: Math.max(miniMap.getZoom(), 14), speed: 1.25 });
    if (shouldFlash) flashCoordInputs();
    return true;
}

let editGpsInFlight = false;

async function ambilGps() {
    if (editGpsInFlight) return;
    const btn = document.getElementById('btn-gps');
    if (!window.isSecureContext && !['localhost', '127.0.0.1'].includes(location.hostname)) {
        const msg = 'Akses GPS di HP membutuhkan HTTPS atau localhost. Silakan pilih titik lokasi langsung di peta.';
        setGpsDetectStatus(msg, false);
        if (typeof window.showJageToast === 'function') {
            window.showJageToast('warning', 'GPS Butuh HTTPS', msg, 4500);
        }
        return;
    }
    if (!navigator.geolocation) {
        const msg = 'Perangkat tidak mendukung geolokasi GPS otomatis. Silakan klik titik lokasi di peta.';
        setGpsDetectStatus(msg, false);
        if (typeof window.showJageToast === 'function') {
            window.showJageToast('warning', 'GPS Tidak Didukung', msg, 4500);
        }
        return;
    }

    editGpsInFlight = true;
    if (btn) btn.classList.add('animate-pulse');
    setGpsDetectStatus('Mendeteksi lokasi GPS Anda...', true);

    try {
        const pos = typeof window.jageRequestAccurateGeo === 'function'
            ? await window.jageRequestAccurateGeo()
            : await new Promise((resolve, reject) => {
                navigator.geolocation.getCurrentPosition(resolve, reject, { enableHighAccuracy: true, timeout: 10000, maximumAge: 3000 });
            });
        const lat = pos.coords.latitude;
        const lng = pos.coords.longitude;
        const insideSambas = await SambasMapGuard.isPointInSambasAsync(lng, lat);
        if (!insideSambas) {
            SambasMapGuard.notifyOutsideSambas('Lokasi GPS Anda berada di luar wilayah Kabupaten Sambas. Silakan pilih titik di dalam peta Kabupaten Sambas.');
            setGpsDetectStatus('Lokasi perangkat di luar Kabupaten Sambas. Pilih titik manual di peta.', false);
            return;
        }
        if (updateCoords(lat, lng, true, { flash: true })) {
            await detectAndSyncVillage(lat, lng);
        }
    } catch (err) {
        const msg = typeof window.jageFormatGeoError === 'function'
            ? window.jageFormatGeoError(err)
            : 'Gagal mendeteksi lokasi GPS. Pastikan izin lokasi aktif pada peramban Anda.';
        setGpsDetectStatus(msg, false);
        if (typeof window.showJageToast === 'function') {
            window.showJageToast('warning', 'Lokasi GPS Tidak Aktif', msg, 4500);
        }
    } finally {
        editGpsInFlight = false;
        if (btn) btn.classList.remove('animate-pulse');
    }
}

document.addEventListener('DOMContentLoaded', () => {
    SambasMapGuard.loadBoundary();
    const latInput = document.getElementById('lat-input');
    const lngInput = document.getElementById('lng-input');
    const initLat = parseFloat(latInput?.value) || 1.2195;
    const initLng = parseFloat(lngInput?.value) || 109.1705;
    lastValidLat = initLat;
    lastValidLng = initLng;

    if (typeof maplibregl !== 'undefined') {
        miniMap = new maplibregl.Map(SambasMapGuard.getMapOptions({
            container: 'mini-map',
            style: {
                version: 8,
                sources: { osm: { type: 'raster', tiles: ['https://tile.openstreetmap.org/{z}/{x}/{y}.png'], tileSize: 256 } },
                layers: [{ id: 'osm', type: 'raster', source: 'osm' }]
            },
            center: [initLng, initLat],
            zoom: 13
        }));
        SambasMapGuard.applyMask(miniMap);

        reportMarker = new maplibregl.Marker({ color: '#DC2626', draggable: true })
            .setLngLat([initLng, initLat])
            .addTo(miniMap);

        reportMarker.on('dragend', () => {
            lastMapPickAt = Date.now();
            const p = reportMarker.getLngLat();
            if (updateCoords(p.lat, p.lng, false, { flash: true })) {
                detectAndSyncVillage(p.lat, p.lng);
            }
        });
        miniMap.on('click', (e) => {
            lastMapPickAt = Date.now();
            if (updateCoords(e.lngLat.lat, e.lngLat.lng, false, { flash: true })) {
                detectAndSyncVillage(e.lngLat.lat, e.lngLat.lng);
            }
        });
    }

    let manualDebounce = null;
    const applyManualCoords = async (commitFormat) => {
        const lat = parseCoordValue(latInput?.value);
        const lng = parseCoordValue(lngInput?.value);
        if (isNaN(lat) || isNaN(lng)) return;
        await SambasMapGuard.loadBoundary();
        const ok = updateCoords(lat, lng, false, {
            preserveInput: !commitFormat,
            silentOutside: !commitFormat,
            flash: false,
        });
        if (ok) {
            if (miniMap) miniMap.flyTo({ center: [lng, lat], zoom: Math.max(miniMap.getZoom(), 14), speed: 1.25 });
            await detectAndSyncVillage(lat, lng);
        }
    };

    const handleManualPaste = (e) => {
        const text = (e.clipboardData || window.clipboardData)?.getData('text') || '';
        const match = text.trim().match(/^(-?\d+(?:[.,]\d+)?)\s*[,;\s]+\s*(-?\d+(?:[.,]\d+)?)$/);
        if (match && latInput && lngInput) {
            e.preventDefault();
            latInput.value = match[1].replace(',', '.');
            lngInput.value = match[2].replace(',', '.');
            applyManualCoords(true);
        }
    };

    [latInput, lngInput].forEach(el => {
        if (!el) return;
        el.addEventListener('paste', handleManualPaste);
        el.addEventListener('input', () => {
            clearTimeout(manualDebounce);
            manualDebounce = setTimeout(() => applyManualCoords(false), 420);
        });
        el.addEventListener('change', () => {
            clearTimeout(manualDebounce);
            applyManualCoords(true);
        });
        el.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                clearTimeout(manualDebounce);
                applyManualCoords(true);
            }
        });
    });

    const villageSelect = document.getElementById('village-edit-select');
    if (villageSelect) {
        villageSelect.addEventListener('change', function() {
            if (Date.now() - lastMapPickAt < 450) return;
            ++editDetectSeq;
            const vLat = parseCoordValue(this.dataset.lat);
            const vLng = parseCoordValue(this.dataset.lng);
            if (!isNaN(vLat) && !isNaN(vLng)) {
                updateCoords(vLat, vLng, true, { flash: true });
            }
        });
    }

    renderEditPhotosGrid();

    let editSubmitting = false;
    const resetEditSubmitState = () => {
        editSubmitting = false;
        const submitBtn = document.getElementById('edit-submit-btn');
        const submitIcon = document.getElementById('edit-submit-icon');
        const submitSpinner = document.getElementById('edit-submit-spinner');
        const submitLabel = document.getElementById('edit-submit-label');
        if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.removeAttribute('aria-busy');
        }
        if (submitIcon) submitIcon.classList.remove('hidden');
        if (submitSpinner) submitSpinner.classList.add('hidden');
        if (submitLabel) submitLabel.textContent = 'Kirim Ulang Revisi Laporan';
    };
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) resetEditSubmitState();
    });

    const editForm = document.querySelector('form[action*="laporan"]');
    if (editForm) {
        editForm.addEventListener('submit', (e) => {
            if (e.defaultPrevented) return;
            if (editSubmitting) {
                e.preventDefault();
                return;
            }
            if (!editForm.checkValidity()) {
                e.preventDefault();
                editForm.reportValidity();
                return;
            }
            if (editKeptPhotos.length + editNewPhotos.length < 1) {
                e.preventDefault();
                setEditPhotosError('Minimal 1 foto kondisi lapangan wajib tersimpan sebagai bukti kejadian.');
                document.getElementById('edit-photos-grid')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                return;
            }
            syncEditPhotosInputs();
            editSubmitting = true;
            const submitBtn = document.getElementById('edit-submit-btn');
            const submitIcon = document.getElementById('edit-submit-icon');
            const submitSpinner = document.getElementById('edit-submit-spinner');
            const submitLabel = document.getElementById('edit-submit-label');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.setAttribute('aria-busy', 'true');
            }
            if (submitIcon) submitIcon.classList.add('hidden');
            if (submitSpinner) submitSpinner.classList.remove('hidden');
            if (submitLabel) submitLabel.textContent = 'Menyimpan perubahan...';
        });
    }
});

const EDIT_MAX_PHOTOS = 3;
let editKeptPhotos = @json($editInitialPhotos);
let editNewPhotos = []; // [{ file, dataUrl }]

function setEditPhotosError(msg) {
    const el = document.getElementById('edit-photos-error');
    if (!el) return;
    el.textContent = msg || '';
    el.classList.toggle('hidden', !msg);
}

function triggerEditPhotoPicker() {
    const inp = document.getElementById('edit-photos-input');
    if (!inp) return;
    inp.value = '';
    inp.click();
}

function syncEditPhotosInputs() {
    const keepWrap = document.getElementById('edit-keep-photos-inputs');
    if (keepWrap) {
        keepWrap.innerHTML = '';
        editKeptPhotos.forEach((item) => {
            const hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = 'keep_photos[]';
            hidden.value = item.path;
            keepWrap.appendChild(hidden);
        });
    }
    const fileInp = document.getElementById('edit-photos-input');
    if (fileInp && typeof DataTransfer !== 'undefined') {
        const dt = new DataTransfer();
        editNewPhotos.forEach((item) => dt.items.add(item.file));
        fileInp.files = dt.files;
    }
}

function renderEditPhotosGrid() {
    const grid = document.getElementById('edit-photos-grid');
    const status = document.getElementById('edit-photos-status');
    if (!grid) return;

    syncEditPhotosInputs();
    grid.innerHTML = '';
    const total = editKeptPhotos.length + editNewPhotos.length;

    editKeptPhotos.forEach((item, idx) => {
        const card = document.createElement('div');
        card.className = 'relative rounded-xl overflow-hidden border border-[#DCE3EC] bg-white shadow-2xs';
        card.innerHTML = `
            <div class="aspect-[4/3] w-full bg-slate-100 overflow-hidden">
                <img src="${item.url}" alt="Foto tersimpan ${idx + 1}" class="w-full h-full object-cover">
            </div>
            <span class="absolute top-1.5 left-1.5 px-1.5 py-0.5 rounded-md text-[11px] font-bold bg-[#162A45]/85 text-white">Tersimpan</span>
            <button type="button"
                    onclick="removeKeptEditPhoto(${idx})"
                    title="Hapus foto ini"
                    aria-label="Hapus foto ini"
                    class="absolute top-1.5 right-1.5 w-6 h-6 rounded-full bg-slate-950/70 hover:bg-red-600 text-white flex items-center justify-center transition cursor-pointer">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        `;
        grid.appendChild(card);
    });

    editNewPhotos.forEach((item, idx) => {
        const card = document.createElement('div');
        card.className = 'relative rounded-xl overflow-hidden border border-[#FDBA74] bg-white shadow-2xs';
        card.innerHTML = `
            <div class="aspect-[4/3] w-full bg-slate-100 overflow-hidden">
                <img src="${item.dataUrl}" alt="Foto baru ${idx + 1}" class="w-full h-full object-cover">
            </div>
            <span class="absolute top-1.5 left-1.5 px-1.5 py-0.5 rounded-md text-[11px] font-bold bg-[#F26513] text-white">Baru</span>
            <button type="button"
                    onclick="removeNewEditPhoto(${idx})"
                    title="Hapus foto baru"
                    aria-label="Hapus foto baru"
                    class="absolute top-1.5 right-1.5 w-6 h-6 rounded-full bg-slate-950/70 hover:bg-red-600 text-white flex items-center justify-center transition cursor-pointer">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        `;
        grid.appendChild(card);
    });

    if (total < EDIT_MAX_PHOTOS) {
        const addBtn = document.createElement('button');
        addBtn.type = 'button';
        addBtn.onclick = triggerEditPhotoPicker;
        addBtn.className = 'aspect-[4/3] w-full h-full min-h-[84px] rounded-xl border-2 border-dashed border-[#CBD5E1] hover:border-[#F26513] bg-white hover:bg-[#FFF7F2] text-[#5A6B82] hover:text-[#EA580C] flex flex-col items-center justify-center gap-1 transition cursor-pointer p-2';
        addBtn.innerHTML = `
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
            </svg>
            <span class="text-[11px] font-bold">Tambah Foto</span>
            <span class="text-[11px] opacity-80">(${total}/${EDIT_MAX_PHOTOS})</span>
        `;
        grid.appendChild(addBtn);
    }

    if (status) {
        status.textContent = total > 0
            ? `✓ ${total} dari ${EDIT_MAX_PHOTOS} foto akan tersimpan pada laporan ini.`
            : 'Belum ada foto terpilih. Unggah minimal 1 foto bukti lapangan.';
    }
}

function handleEditPhotosSelect(e) {
    const incoming = Array.from((e.target && e.target.files) || []).filter((f) => f && f.type && f.type.startsWith('image/'));
    if (!incoming.length) return;
    const remaining = EDIT_MAX_PHOTOS - (editKeptPhotos.length + editNewPhotos.length);
    if (remaining <= 0) {
        setEditPhotosError('Maksimal 3 foto per laporan sudah terpenuhi.');
        return;
    }
    const batch = incoming.slice(0, remaining);
    setEditPhotosError(incoming.length > remaining ? `Maksimal ${EDIT_MAX_PHOTOS} foto per laporan. Hanya ${remaining} foto tambahan yang dimasukkan.` : '');

    let pending = batch.length;
    batch.forEach((file) => {
        const reader = new FileReader();
        reader.onload = (ev) => {
            editNewPhotos.push({ file, dataUrl: ev.target.result });
            if (--pending === 0) renderEditPhotosGrid();
        };
        reader.onerror = () => {
            if (--pending === 0) renderEditPhotosGrid();
        };
        reader.readAsDataURL(file);
    });
}

function removeKeptEditPhoto(idx) {
    editKeptPhotos.splice(idx, 1);
    renderEditPhotosGrid();
    setEditPhotosError(editKeptPhotos.length + editNewPhotos.length < 1 ? 'Minimal 1 foto kondisi lapangan wajib tersimpan.' : '');
}

function removeNewEditPhoto(idx) {
    editNewPhotos.splice(idx, 1);
    renderEditPhotosGrid();
    setEditPhotosError(editKeptPhotos.length + editNewPhotos.length < 1 ? 'Minimal 1 foto kondisi lapangan wajib tersimpan.' : '');
}
</script>
@endpush
