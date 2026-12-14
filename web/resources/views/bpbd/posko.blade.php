@extends('layouts.app')

@section('title', 'Data Posko & Wilayah — Admin BPBD Sambas')

@push('head')
<link href="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.css" rel="stylesheet" />
<script src="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.js"></script>
<script src="{{ asset('js/sambas-map-guard.js') }}"></script>
@endpush

@section('content')
@php
    $poskoJson = $posts->map(fn ($p) => [
        'id' => $p->id,
        'village_id' => $p->village_id,
        'name' => $p->name,
        'address' => $p->address ?? '',
        'phone' => $p->phone ?? '',
        'latitude' => (float) $p->latitude,
        'longitude' => (float) $p->longitude,
        'capacity' => (int) $p->capacity,
        'occupancy' => (int) $p->occupancy,
        'status' => $p->status,
        'facilities' => is_array($p->facilities_json) ? implode(', ', $p->facilities_json) : '',
    ])->keyBy('id');
@endphp
<div class="space-y-5 w-full">

    <header class="bg-white border border-[#D4E1EA] rounded-3xl p-3 md:py-2.5 md:px-4 shadow-sm flex items-center justify-between gap-2">
        <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-xl bg-[#062540] text-[#F0A315] flex items-center justify-center font-extrabold shadow-inner shrink-0 border border-[#154466]">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                </svg>
            </div>
            <div>
                <h1 class="text-sm md:text-base font-extrabold text-[#062540] tracking-tight leading-tight">Data Posko Evakuasi &amp; Wilayah Kabupaten Sambas</h1>
                <p class="text-[10px] md:text-[11px] text-[#587A91] font-medium leading-none">Pengelolaan titik kumpul aman dan daya tampung pengungsi lintas kecamatan</p>
            </div>
        </div>

        @include('components.profile-badge')
    </header>

    <!-- DAFTAR POSKO EVAKUASI SE-KABUPATEN -->
    <div class="bg-white border border-[#D4E1EA] rounded-3xl p-5 shadow-xs space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-[#EAF1F6]">
            <div>
                <h2 class="text-sm font-extrabold text-[#062540]">Daftar Titik Posko Evakuasi</h2>
                <p class="text-[11px] text-[#587A91]">
                    Total {{ $posts->count() }} posko terdaftar · <span class="font-bold text-[#154466]">{{ $posts->where('status', 'aktif')->count() }} Siaga Aktif</span>
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2 w-full lg:w-auto">
                <input type="text" id="bpbd-posko-search" oninput="filterBpbdPoskoList()"
                       placeholder="Cari posko, desa, kecamatan..."
                       class="w-full sm:w-52 rounded-xl border border-[#D4E1EA] px-3 py-1.5 text-xs text-[#062540] bg-[#F4F7FA] focus:bg-white focus:ring-2 focus:ring-[#216083] outline-none">
                <select id="bpbd-posko-district-filter" onchange="filterBpbdPoskoList()"
                        class="w-full sm:w-auto rounded-xl border border-[#D4E1EA] px-2.5 py-1.5 text-xs text-[#062540] bg-white font-semibold focus:ring-2 focus:ring-[#216083] outline-none">
                    <option value="">Semua Kecamatan</option>
                    @foreach($districts as $dist)
                        <option value="{{ $dist->id }}">Kec. {{ $dist->name }}</option>
                    @endforeach
                </select>
                <select id="bpbd-posko-status-filter" onchange="filterBpbdPoskoList()"
                        class="flex-1 sm:flex-initial rounded-xl border border-[#D4E1EA] px-2.5 py-1.5 text-xs text-[#062540] bg-white font-semibold focus:ring-2 focus:ring-[#216083] outline-none">
                    <option value="">Semua Status</option>
                    <option value="aktif">Aktif</option>
                    <option value="penuh">Penuh</option>
                    <option value="nonaktif">Nonaktif</option>
                </select>
                <button type="button" onclick="openBpbdPoskoModal('create')"
                        class="px-3.5 py-1.5 rounded-xl bg-[#DA6D09] hover:bg-[#B85A07] text-white text-xs font-extrabold shadow-xs transition-all cursor-pointer flex items-center gap-1.5 shrink-0">
                    <span>+ Tambah Posko</span>
                </button>
            </div>
        </div>

        <div id="bpbd-posko-grid" class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
            @forelse($posts as $post)
                @php
                    $percentage = $post->capacity > 0 ? min(100, round(($post->occupancy / $post->capacity) * 100)) : 0;
                    $barColor = $percentage >= 90 ? 'bg-red-500' : ($percentage >= 70 ? 'bg-amber-500' : 'bg-[#216083]');
                    $facilities = is_array($post->facilities_json) ? $post->facilities_json : [];
                    $searchText = strtolower($post->name . ' ' . ($post->village?->name ?? '') . ' ' . ($post->village?->district?->name ?? '') . ' ' . ($post->address ?? ''));
                @endphp
                <div class="bpbd-posko-card p-4 rounded-2xl border border-[#D4E1EA] bg-[#F4F7FA] hover:border-[#216083] hover:bg-white transition-all space-y-3 shadow-2xs flex flex-col justify-between"
                     data-search="{{ $searchText }}"
                     data-district-id="{{ $post->village?->district_id }}"
                     data-status="{{ $post->status }}">
                    <div class="space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <h3 class="font-extrabold text-sm text-[#062540]">{{ $post->name }}</h3>
                                <p class="text-xs text-slate-600">
                                    Desa {{ $post->village?->name }} · Kec. {{ $post->village?->district?->name }}
                                </p>
                                @if($post->address)
                                    <p class="text-[11px] text-slate-600 mt-0.5">{{ $post->address }}</p>
                                @endif
                                <p class="text-[10px] text-[#587A91] font-mono mt-0.5">
                                    GPS: {{ $post->latitude }}, {{ $post->longitude }}
                                    @if($post->phone)
                                        · Telp: {{ $post->phone }}
                                    @endif
                                </p>
                            </div>
                            <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider shrink-0 {{ $post->status === 'aktif' ? 'bg-emerald-100 text-emerald-800 border border-emerald-300' : ($post->status === 'penuh' ? 'bg-red-100 text-red-800 border border-red-300' : 'bg-[#EAF1F6] text-[#587A91] border border-[#D4E1EA]') }}">
                                {{ $post->status }}
                            </span>
                        </div>

                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-semibold text-[#587A91]">Kapasitas Pengungsi:</span>
                                <span class="font-extrabold text-[#062540]">{{ $post->occupancy }} / {{ $post->capacity }} Jiwa ({{ $percentage }}%)</span>
                            </div>
                            <div class="w-full h-2.5 bg-[#EAF1F6] rounded-full overflow-hidden">
                                <div class="h-full {{ $barColor }} rounded-full transition-all duration-300" style="width: {{ $percentage }}%"></div>
                            </div>
                        </div>

                        @if(count($facilities) > 0)
                            <div class="flex flex-wrap gap-1.5">
                                @foreach($facilities as $fac)
                                    <span class="px-2 py-0.5 rounded-lg bg-[#FEF6E7]/75 border border-[#F0A315]/35 text-[10px] font-bold text-[#062540]">✓ {{ $fac }}</span>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="pt-2.5 border-t border-[#EAF1F6] flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button" onclick="openBpbdPoskoModal('edit', {{ $post->id }})"
                                    class="px-3 py-1.5 rounded-xl bg-white border border-[#D4E1EA] hover:border-[#216083] text-xs font-bold text-[#062540] transition-all cursor-pointer">
                                Edit &amp; Peta Posko
                            </button>
                            @if($post->latitude && $post->longitude)
                                <a href="https://www.google.com/maps/search/?api=1&query={{ $post->latitude }},{{ $post->longitude }}"
                                   target="_blank" rel="noopener noreferrer"
                                   class="px-3 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 text-xs font-bold text-emerald-800 transition-all">
                                    Buka Maps ↗
                                </a>
                            @endif
                        </div>
                        <form method="POST" action="{{ route('bpbd.posko.destroy', $post) }}" onsubmit="return confirm('Hapus posko {{ addslashes($post->name) }}?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-3 py-1.5 rounded-xl bg-red-50 hover:bg-red-100 border border-red-200 text-red-700 text-xs font-bold transition-all cursor-pointer">
                                Hapus
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="md:col-span-2 p-8 text-center text-[#587A91] text-xs">
                    Belum ada posko evakuasi yang didaftarkan. Klik <strong>+ Tambah Posko</strong> untuk mendaftarkan posko baru.
                </div>
            @endforelse
        </div>
        <p id="bpbd-posko-empty-filter" class="hidden py-6 text-center text-xs text-[#587A91]">
            Tidak ada posko yang sesuai dengan filter pencarian.
        </p>
    </div>

</div>

@push('modals')
<!-- MODAL BERSAMA TAMBAH & EDIT POSKO + PETA PICKER -->
<div id="bpbd-posko-modal" style="z-index: 80;" class="hidden fixed inset-0 z-[80] bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-5">
    <div class="bg-white border border-[#D4E1EA] rounded-3xl shadow-2xl w-full max-w-5xl max-h-[92vh] overflow-y-auto p-5 md:p-6 space-y-4">
        <div class="flex items-center justify-between gap-3 pb-3 border-b border-[#EAF1F6]">
            <div>
                <h2 id="bpbd-posko-modal-title" class="text-base font-extrabold text-[#062540]">Tambah Titik Posko Evakuasi</h2>
                <p id="bpbd-posko-modal-subtitle" class="text-[11px] text-[#587A91]">Lengkapi data posko dan klik peta atau geser pin untuk menentukan titik koordinat tepat</p>
            </div>
            <button type="button" onclick="closeBpbdPoskoModal()" aria-label="Tutup modal"
                    class="w-8 h-8 rounded-xl bg-[#EAF1F6] hover:bg-[#D4E1EA] text-[#062540] font-bold flex items-center justify-center cursor-pointer">
                &times;
            </button>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            <!-- FORM POSKO -->
            <form id="bpbd-posko-form" method="POST" action="{{ route('bpbd.posko.store') }}" class="lg:col-span-6 space-y-3">
                @csrf
                <input type="hidden" name="_method" id="bpbd-posko-method" value="PATCH" disabled>
                <input type="hidden" name="_form_mode" id="bpbd-posko-mode-field" value="{{ old('_form_mode', 'create') }}">
                <input type="hidden" name="_edit_post_id" id="bpbd-posko-edit-id-field" value="{{ old('_edit_post_id', '') }}">

                <div>
                    <label for="bpbd-posko-village_search" class="block text-xs font-bold text-[#062540] mb-1">Desa / Wilayah Posko (Kab. Sambas)</label>
                    @include('components.village-search', [
                        'id' => 'bpbd-posko-village',
                        'name' => 'village_id',
                        'districts' => $districts,
                        'selected' => old('village_id'),
                        'required' => true,
                        'theme' => 'bpbd',
                        'onSelect' => 'syncBpbdPoskoCoords',
                        'placeholder' => 'Cari desa di Kabupaten Sambas...',
                    ])
                </div>

                <div>
                    <label class="block text-xs font-bold text-[#062540] mb-1">Nama Posko Evakuasi</label>
                    <input type="text" id="bpbd-posko-name" name="name" value="{{ old('name') }}" required placeholder="Contoh: Gedung Serbaguna Kantor Camat Sambas"
                           class="w-full rounded-xl border border-[#D4E1EA] px-3 py-2 text-xs text-[#062540] placeholder:text-[#587A91] focus:ring-2 focus:ring-[#216083] outline-none">
                </div>

                <div>
                    <label class="block text-xs font-bold text-[#062540] mb-1">Alamat Posko</label>
                    <input type="text" id="bpbd-posko-address" name="address" value="{{ old('address') }}" placeholder="Contoh: Jl. Pembangunan No. 12, Sambas"
                           class="w-full rounded-xl border border-[#D4E1EA] px-3 py-2 text-xs text-[#062540] placeholder:text-[#587A91] focus:ring-2 focus:ring-[#216083] outline-none">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-[#062540] mb-1">No. Kontak Posko</label>
                        <input type="text" id="bpbd-posko-phone" name="phone" value="{{ old('phone') }}" placeholder="0562-xxxxxx / 0812xxxx"
                               class="w-full rounded-xl border border-[#D4E1EA] px-3 py-2 text-xs text-[#062540] focus:ring-2 focus:ring-[#216083] outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#062540] mb-1">Status Kesiapsiagaan</label>
                        <select id="bpbd-posko-status" name="status" class="w-full rounded-xl border border-[#D4E1EA] px-3 py-2 text-xs text-[#062540] bg-white focus:ring-2 focus:ring-[#216083] outline-none">
                            <option value="aktif" @selected(old('status', 'aktif') === 'aktif')>Aktif (Siaga)</option>
                            <option value="penuh" @selected(old('status') === 'penuh')>Penuh</option>
                            <option value="nonaktif" @selected(old('status') === 'nonaktif')>Nonaktif</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-[#062540] mb-1">Latitude GPS</label>
                        <input type="text" id="bpbd-posko-lat" name="latitude" value="{{ old('latitude', '1.3620') }}" required
                               onchange="syncPoskoMarkerFromInputs()"
                               class="w-full rounded-xl border border-[#D4E1EA] px-3 py-2 text-xs font-mono text-[#062540] focus:ring-2 focus:ring-[#216083] outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#062540] mb-1">Longitude GPS</label>
                        <input type="text" id="bpbd-posko-lng" name="longitude" value="{{ old('longitude', '109.3050') }}" required
                               onchange="syncPoskoMarkerFromInputs()"
                               class="w-full rounded-xl border border-[#D4E1EA] px-3 py-2 text-xs font-mono text-[#062540] focus:ring-2 focus:ring-[#216083] outline-none">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-[#062540] mb-1">Kapasitas Maksimal</label>
                        <input type="number" id="bpbd-posko-capacity" name="capacity" value="{{ old('capacity', 200) }}" min="1" required
                               class="w-full rounded-xl border border-[#D4E1EA] px-3 py-2 text-xs text-[#062540] focus:ring-2 focus:ring-[#216083] outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#062540] mb-1">Jumlah Terisi</label>
                        <input type="number" id="bpbd-posko-occupancy" name="occupancy" value="{{ old('occupancy', 0) }}" min="0" required
                               class="w-full rounded-xl border border-[#D4E1EA] px-3 py-2 text-xs text-[#062540] focus:ring-2 focus:ring-[#216083] outline-none">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-[#062540] mb-1">Fasilitas Posko (pisahkan koma)</label>
                    <input type="text" id="bpbd-posko-facilities" name="facilities" value="{{ old('facilities', 'Dapur Umum, Pos Kesehatan, MCK') }}"
                           placeholder="Dapur Umum, Pos Kesehatan, MCK, Genset"
                           class="w-full rounded-xl border border-[#D4E1EA] px-3 py-2 text-xs text-[#062540] focus:ring-2 focus:ring-[#216083] outline-none">
                </div>

                <div class="pt-2 flex items-center gap-2">
                    <button type="submit" id="bpbd-posko-submit-btn"
                            class="flex-1 py-2.5 rounded-xl bg-[#154466] hover:bg-[#062540] text-white text-xs font-black shadow-sm transition-all cursor-pointer">
                        Simpan Posko Evakuasi
                    </button>
                    <button type="button" onclick="closeBpbdPoskoModal()"
                            class="px-4 py-2.5 rounded-xl border border-[#D4E1EA] text-xs font-bold text-[#062540] hover:bg-[#EAF1F6] cursor-pointer">
                        Batal
                    </button>
                </div>
            </form>

            <!-- PETA PICKER BERSAMA -->
            <div class="lg:col-span-6 space-y-2.5">
                <div class="flex items-center justify-between gap-2 text-xs">
                    <span class="font-bold text-[#062540]">Pilih Titik Lokasi Posko</span>
                    <div class="inline-flex rounded-xl border border-[#D4E1EA] bg-[#F4F7FA] p-0.5 font-bold text-[11px]">
                        <button type="button" data-posko-basemap="osm" onclick="setPoskoModalBasemap('osm')"
                                class="posko-basemap-btn px-2.5 py-0.5 rounded-lg bg-[#062540] text-white cursor-pointer">
                            Default
                        </button>
                        <button type="button" data-posko-basemap="satelit" onclick="setPoskoModalBasemap('satelit')"
                                class="posko-basemap-btn px-2.5 py-0.5 rounded-lg text-[#062540] hover:bg-[#EAF1F6] cursor-pointer">
                            Satelit
                        </button>
                    </div>
                </div>
                <div class="relative w-full h-[300px] lg:h-[420px] rounded-2xl overflow-hidden border border-[#D4E1EA] bg-[#F4F7FA]">
                    <div id="bpbd-posko-modal-map" class="w-full h-full"></div>
                </div>
                <p class="text-[11px] text-[#64748B]">
                    Klik di mana saja pada wilayah Kabupaten Sambas atau seret pin biru untuk memperbarui koordinat Latitude/Longitude secara otomatis.
                </p>
            </div>
        </div>
    </div>
</div>
@endpush

@push('scripts')
<script>
    const bpbdPoskoItems = @json($poskoJson);
    const bpbdPoskoStoreUrl = @json(route('bpbd.posko.store'));
    const bpbdPoskoUpdateBaseUrl = @json(url('/bpbd/posko'));

    let poskoModalMap = null;
    let poskoModalMarker = null;
    let poskoLastValidCoords = [109.3050, 1.3620];

    function filterBpbdPoskoList() {
        const q = (document.getElementById('bpbd-posko-search')?.value || '').toLowerCase().trim();
        const districtId = document.getElementById('bpbd-posko-district-filter')?.value || '';
        const status = document.getElementById('bpbd-posko-status-filter')?.value || '';
        const cards = document.querySelectorAll('#bpbd-posko-grid .bpbd-posko-card');
        let visibleCount = 0;

        cards.forEach(card => {
            const matchText = !q || (card.dataset.search || '').includes(q);
            const matchDistrict = !districtId || String(card.dataset.districtId || '') === String(districtId);
            const matchStatus = !status || card.dataset.status === status;
            const show = matchText && matchDistrict && matchStatus;
            card.classList.toggle('hidden', !show);
            if (show) visibleCount++;
        });

        const emptyEl = document.getElementById('bpbd-posko-empty-filter');
        if (emptyEl) emptyEl.classList.toggle('hidden', cards.length === 0 || visibleCount > 0);
    }

    function updatePoskoCoordInputs(lat, lng) {
        const latInput = document.getElementById('bpbd-posko-lat');
        const lngInput = document.getElementById('bpbd-posko-lng');
        if (latInput) latInput.value = Number(lat).toFixed(5);
        if (lngInput) lngInput.value = Number(lng).toFixed(5);
        poskoLastValidCoords = [Number(lng), Number(lat)];
    }

    function movePoskoMarker(lng, lat, fly = false) {
        if (!poskoModalMap || !poskoModalMarker) return;
        poskoModalMarker.setLngLat([lng, lat]);
        poskoLastValidCoords = [lng, lat];
        if (fly) {
            poskoModalMap.flyTo({ center: [lng, lat], zoom: 14, speed: 1.3 });
        }
    }

    function syncPoskoMarkerFromInputs() {
        const lat = parseFloat(document.getElementById('bpbd-posko-lat')?.value);
        const lng = parseFloat(document.getElementById('bpbd-posko-lng')?.value);
        if (!Number.isFinite(lat) || !Number.isFinite(lng)) return;
        if (typeof SambasMapGuard !== 'undefined' && !SambasMapGuard.isPointInSambas(lng, lat)) {
            SambasMapGuard.notifyOutsideSambas('Titik koordinat posko harus berada di wilayah Kabupaten Sambas.');
            return;
        }
        movePoskoMarker(lng, lat, true);
    }

    function syncBpbdPoskoCoords(village) {
        if (!village || village.lat === null || village.lat === undefined || village.lng === null || village.lng === undefined) return;
        updatePoskoCoordInputs(village.lat, village.lng);
        movePoskoMarker(Number(village.lng), Number(village.lat), true);
    }

    function setPoskoModalBasemap(mode) {
        if (!poskoModalMap) return;
        ['osm', 'satelit'].forEach(id => {
            if (poskoModalMap.getLayer(id)) {
                poskoModalMap.setLayoutProperty(id, 'visibility', id === mode ? 'visible' : 'none');
            }
        });
        document.querySelectorAll('.posko-basemap-btn').forEach(btn => {
            const active = btn.dataset.poskoBasemap === mode;
            btn.classList.toggle('bg-[#062540]', active);
            btn.classList.toggle('text-white', active);
            btn.classList.toggle('text-[#062540]', !active);
            btn.classList.toggle('hover:bg-[#EAF1F6]', !active);
        });
    }

    function ensurePoskoModalMap(lng, lat) {
        if (poskoModalMap) {
            poskoModalMap.resize();
            movePoskoMarker(lng, lat, true);
            return;
        }

        if (typeof SambasMapGuard !== 'undefined') {
            SambasMapGuard.loadBoundary();
        }

        poskoModalMap = new maplibregl.Map(SambasMapGuard.getMapOptions({
            container: 'bpbd-posko-modal-map',
            style: {
                version: 8,
                sources: {
                    osm: {
                        type: 'raster',
                        tiles: ['https://tile.openstreetmap.org/{z}/{x}/{y}.png'],
                        tileSize: 256,
                        maxzoom: 19,
                        attribution: '&copy; OpenStreetMap contributors'
                    },
                    satelit: window.jageSatelliteSourceConfig()
                },
                layers: [
                    { id: 'osm', type: 'raster', source: 'osm' },
                    { id: 'satelit', type: 'raster', source: 'satelit', layout: { visibility: 'none' } }
                ]
            },
            center: [lng, lat],
            zoom: 12.5,
            maxZoom: 20
        }));

        SambasMapGuard.applyMask(poskoModalMap);
        poskoModalMap.addControl(new maplibregl.NavigationControl(), 'top-right');

        poskoModalMarker = new maplibregl.Marker({ draggable: true, color: '#0284C7' })
            .setLngLat([lng, lat])
            .addTo(poskoModalMap);
        poskoLastValidCoords = [lng, lat];

        poskoModalMarker.on('dragend', () => {
            const pos = poskoModalMarker.getLngLat();
            if (typeof SambasMapGuard !== 'undefined' && !SambasMapGuard.isPointInSambas(pos.lng, pos.lat)) {
                SambasMapGuard.notifyOutsideSambas('Titik posko harus berada di dalam wilayah Kabupaten Sambas.');
                poskoModalMarker.setLngLat(poskoLastValidCoords);
                return;
            }
            updatePoskoCoordInputs(pos.lat, pos.lng);
        });

        poskoModalMap.on('click', (e) => {
            const clickLng = Number(e.lngLat.lng);
            const clickLat = Number(e.lngLat.lat);
            if (typeof SambasMapGuard !== 'undefined' && !SambasMapGuard.isPointInSambas(clickLng, clickLat)) {
                SambasMapGuard.notifyOutsideSambas('Titik posko harus berada di dalam wilayah Kabupaten Sambas.');
                return;
            }
            poskoModalMarker.setLngLat([clickLng, clickLat]);
            updatePoskoCoordInputs(clickLat, clickLng);
        });

        poskoModalMap.on('load', () => {
            poskoModalMap.resize();
        });
    }

    function openBpbdPoskoModal(mode, postId = null, keepOldInputs = false) {
        const modal = document.getElementById('bpbd-posko-modal');
        const form = document.getElementById('bpbd-posko-form');
        const methodInput = document.getElementById('bpbd-posko-method');
        const modeField = document.getElementById('bpbd-posko-mode-field');
        const editIdField = document.getElementById('bpbd-posko-edit-id-field');
        const titleEl = document.getElementById('bpbd-posko-modal-title');
        const submitBtn = document.getElementById('bpbd-posko-submit-btn');
        const vsRoot = document.querySelector('#bpbd-posko-form .jage-village-search');

        if (!modal || !form) return;

        let targetLat = 1.3620;
        let targetLng = 109.3050;

        if (mode === 'edit' && postId && bpbdPoskoItems[postId]) {
            const post = bpbdPoskoItems[postId];
            form.action = `${bpbdPoskoUpdateBaseUrl}/${post.id}`;
            if (methodInput) methodInput.disabled = false;
            if (modeField) modeField.value = 'edit';
            if (editIdField) editIdField.value = String(post.id);
            if (titleEl) titleEl.textContent = `Edit Posko: ${post.name}`;
            if (submitBtn) submitBtn.textContent = 'Simpan Perubahan Posko';

            if (!keepOldInputs) {
                document.getElementById('bpbd-posko-name').value = post.name || '';
                document.getElementById('bpbd-posko-address').value = post.address || '';
                document.getElementById('bpbd-posko-phone').value = post.phone || '';
                document.getElementById('bpbd-posko-status').value = post.status || 'aktif';
                document.getElementById('bpbd-posko-capacity').value = post.capacity ?? 200;
                document.getElementById('bpbd-posko-occupancy').value = post.occupancy ?? 0;
                document.getElementById('bpbd-posko-facilities').value = post.facilities || '';
                updatePoskoCoordInputs(post.latitude, post.longitude);
                if (vsRoot && typeof vsRoot._setVillageById === 'function' && post.village_id) {
                    vsRoot._setVillageById(post.village_id);
                }
                targetLat = Number(post.latitude);
                targetLng = Number(post.longitude);
            } else {
                targetLat = parseFloat(document.getElementById('bpbd-posko-lat').value) || Number(post.latitude);
                targetLng = parseFloat(document.getElementById('bpbd-posko-lng').value) || Number(post.longitude);
            }
        } else {
            form.action = bpbdPoskoStoreUrl;
            if (methodInput) methodInput.disabled = true;
            if (modeField) modeField.value = 'create';
            if (editIdField) editIdField.value = '';
            if (titleEl) titleEl.textContent = 'Tambah Titik Posko Evakuasi';
            if (submitBtn) submitBtn.textContent = 'Simpan Posko Evakuasi';

            if (!keepOldInputs) {
                document.getElementById('bpbd-posko-name').value = '';
                document.getElementById('bpbd-posko-address').value = '';
                document.getElementById('bpbd-posko-phone').value = '';
                document.getElementById('bpbd-posko-status').value = 'aktif';
                document.getElementById('bpbd-posko-capacity').value = '200';
                document.getElementById('bpbd-posko-occupancy').value = '0';
                document.getElementById('bpbd-posko-facilities').value = 'Dapur Umum, Pos Kesehatan, MCK';
                updatePoskoCoordInputs(1.3620, 109.3050);
                if (vsRoot) {
                    const vsInput = vsRoot.querySelector('.jage-vs-input');
                    const vsHidden = vsRoot.querySelector('.jage-vs-hidden');
                    const vsClear = vsRoot.querySelector('.jage-vs-clear');
                    if (vsInput) vsInput.value = '';
                    if (vsHidden) vsHidden.value = '';
                    if (vsClear) vsClear.classList.add('hidden');
                }
            } else {
                targetLat = parseFloat(document.getElementById('bpbd-posko-lat').value) || 1.3620;
                targetLng = parseFloat(document.getElementById('bpbd-posko-lng').value) || 109.3050;
            }
        }

        modal.classList.remove('hidden');
        requestAnimationFrame(() => {
            ensurePoskoModalMap(targetLng, targetLat);
            setTimeout(() => poskoModalMap && poskoModalMap.resize(), 60);
        });
    }

    function closeBpbdPoskoModal() {
        const modal = document.getElementById('bpbd-posko-modal');
        if (modal) modal.classList.add('hidden');
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeBpbdPoskoModal();
    });

    @if($errors->any())
    document.addEventListener('DOMContentLoaded', () => {
        const prevMode = @json(old('_form_mode', 'create'));
        const prevEditId = @json(old('_edit_post_id'));
        openBpbdPoskoModal(prevMode === 'edit' && prevEditId ? 'edit' : 'create', prevEditId ? Number(prevEditId) : null, true);
    });
    @endif
</script>
@endpush
@endsection
