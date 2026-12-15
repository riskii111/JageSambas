@props([
    'prefix' => 'himawari',
    'theme' => 'public',
    'openFn' => 'openHimawariModal',
    'closeFn' => 'closeHimawariModal',
    'refreshFn' => 'refreshHimawariModal',
])

@php
    $isDesa = $theme === 'desa';
    $outerBorder = $isDesa ? 'border-slate-200' : 'border-[#AEC3B0]/50';
    $headerBg = $isDesa ? 'border-slate-100 bg-slate-50' : 'border-[#AEC3B0]/30 bg-[#F8FAF9]';
    $iconBox = $isDesa ? 'bg-[#1A1D2E] text-white' : 'bg-[#0F2A1D] text-[#E3EED4]';
    $headingColor = $isDesa ? 'text-[#1A1D2E]' : 'text-[#0F2A1D]';
    $mutedColor = $isDesa ? 'text-slate-500' : 'text-[#6B9071]';
    $closeBtn = $isDesa
        ? 'border-slate-200 bg-white hover:bg-slate-100 text-[#1A1D2E]'
        : 'border-[#AEC3B0]/50 bg-white hover:bg-slate-100 text-[#0F2A1D]';
    $activeTabCls = $isDesa
        ? 'bg-[#1A1D2E] text-white border-[#1A1D2E]'
        : 'bg-[#0F2A1D] text-white border-[#0F2A1D]';
    $inactiveTabCls = $isDesa
        ? 'bg-slate-50 text-[#1A1D2E] border-slate-200 hover:bg-[#35ACBE]/10'
        : 'bg-[#F8FAF9] text-[#0F2A1D] border-[#AEC3B0]/60 hover:bg-[#E3EED4]';
    $spinnerCls = $isDesa ? 'border-[#35ACBE] border-t-transparent' : 'border-emerald-400 border-t-transparent';
    $guideBox = $isDesa ? 'border-slate-200 bg-slate-50' : 'border-[#AEC3B0]/50 bg-[#F8FAF9]';
    $focusPill = $isDesa
        ? 'bg-[#1A1D2E]/5 text-[#1A1D2E] border-slate-200'
        : 'bg-[#E3EED4]/70 text-[#0F2A1D] border-[#AEC3B0]/60';
    $secBtn = $isDesa
        ? 'bg-white hover:bg-slate-100 border-slate-200 text-[#1A1D2E]'
        : 'bg-white hover:bg-[#E3EED4] border-[#AEC3B0]/50 text-[#0F2A1D]';
    $primBtn = $isDesa ? 'bg-[#1A1D2E] hover:bg-[#35ACBE] text-white' : 'bg-[#0F2A1D] hover:bg-[#375534] text-white';

    $windyUrl = \App\Services\BmkgWeatherService::WINDY_SAMBAS_EMBED_URL;
    $bmkgPortalUrl = \App\Services\BmkgWeatherService::HIMAWARI_INTERACTIVE_URL;
    $bmkgFastImgUrl = \App\Services\BmkgWeatherService::HIMAWARI_KALBAR_IMG;
@endphp

<!-- Modal Pantauan Angin, Prakiraan Hujan & Satelit · Kalbar & Sambas -->
<div id="{{ $prefix }}-modal"
     class="fixed inset-0 z-[100] hidden items-center justify-center bg-slate-950/70 backdrop-blur-xs p-3 sm:p-5"
     role="dialog"
     aria-modal="true"
     aria-labelledby="{{ $prefix }}-modal-title">
    <div class="w-full max-w-4xl bg-white rounded-3xl shadow-2xl border {{ $outerBorder }} overflow-hidden flex flex-col max-h-[92vh]">
        <div class="flex items-center justify-between gap-3 px-4 sm:px-5 py-3.5 border-b {{ $headerBg }}">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-9 h-9 rounded-xl {{ $iconBox }} flex items-center justify-center shrink-0">
                    <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <div class="min-w-0">
                    <h3 id="{{ $prefix }}-modal-title" class="text-sm font-extrabold {{ $headingColor }} truncate">
                        Pantauan Angin, Prakiraan Hujan &amp; Satelit · Kalbar &amp; Sambas
                    </h3>
                    <p class="text-[11px] {{ $mutedColor }} truncate">
                        Windy Live (ECMWF) · Citra Satelit Resmi BMKG (Himawari-9)
                    </p>
                </div>
            </div>
            <button type="button"
                    id="{{ $prefix }}-close-btn"
                    class="w-8 h-8 rounded-xl border {{ $closeBtn }} flex items-center justify-center transition-colors cursor-pointer shrink-0"
                    aria-label="Tutup pantauan cuaca dan satelit">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <div class="p-4 sm:p-5 space-y-3 overflow-y-auto">
            <div class="flex flex-wrap items-center gap-2" role="tablist" aria-label="Mode pantauan angin, prakiraan hujan, dan satelit BMKG">
                <button type="button"
                        id="{{ $prefix }}-tab-windy"
                        role="tab"
                        aria-selected="true"
                        class="px-3.5 py-1.5 rounded-xl text-xs font-extrabold border transition-colors cursor-pointer {{ $activeTabCls }}">
                    Prakiraan Angin &amp; Hujan Live
                </button>
                <button type="button"
                        id="{{ $prefix }}-tab-bmkg"
                        role="tab"
                        aria-selected="false"
                        class="px-3.5 py-1.5 rounded-xl text-xs font-bold border transition-colors cursor-pointer {{ $inactiveTabCls }}">
                    Satelit Himawari-9 BMKG
                </button>
            </div>

            <!-- Tab 1: Prakiraan Angin & Hujan Live (Windy ECMWF Cakupan Prov. Kalbar + Pin Kab. Sambas) -->
            <div id="{{ $prefix }}-pane-windy" class="space-y-2">
                <div class="flex flex-wrap items-center justify-between gap-2 text-[11px]">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border font-bold {{ $focusPill }}">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                        Cakupan: Prov. Kalimantan Barat · Pin: Kab. Sambas (1,36° LU, 109,30° BT)
                    </span>
                    <span class="{{ $mutedColor }}">
                        Geser <em>timeline</em> di bawah peta untuk melihat prakiraan hujan &amp; angin jam ke depan.
                    </span>
                </div>
                <div class="relative rounded-2xl overflow-hidden bg-slate-950 border border-slate-800 h-[48vh] min-h-[320px] max-h-[410px] w-full">
                    <iframe id="{{ $prefix }}-windy-iframe"
                            src="about:blank"
                            data-src="{{ $windyUrl }}"
                            title="Prakiraan Angin &amp; Hujan Live Prov. Kalbar &amp; Kab. Sambas (Windy ECMWF)"
                            referrerpolicy="no-referrer-when-downgrade"
                            class="w-full h-full border-0"></iframe>
                    <div id="{{ $prefix }}-windy-loading"
                         class="absolute inset-0 bg-slate-950/90 text-slate-200 p-6 flex flex-col items-center justify-center text-center gap-2 pointer-events-none">
                        <span class="w-6 h-6 rounded-full border-2 {{ $spinnerCls }} animate-spin"></span>
                        <p class="text-xs font-bold">Memuat prakiraan angin &amp; hujan Provinsi Kalimantan Barat...</p>
                        <p class="text-[11px] text-slate-400">Jika koneksi lambat, beralih ke tab <strong>Satelit Himawari-9 BMKG</strong>.</p>
                    </div>
                </div>
            </div>

            <!-- Tab 2: Satelit Himawari-9 BMKG (Gambar Persegi Penuh Atas-Bawah & Kiri-Kanan + Panduan Warna) -->
            <div id="{{ $prefix }}-pane-bmkg" class="hidden">
                <div class="grid grid-cols-1 md:grid-cols-12 gap-3.5 items-stretch">
                    <div class="md:col-span-6 relative rounded-2xl overflow-hidden bg-slate-950 border border-slate-800 aspect-square w-full max-w-[410px] mx-auto self-center">
                        <img id="{{ $prefix }}-bmkg-img"
                             src="{{ $bmkgFastImgUrl }}"
                             data-base-src="{{ $bmkgFastImgUrl }}"
                             alt="Citra Satelit Awan Himawari-9 Kalimantan Barat (BMKG)"
                             loading="lazy"
                             class="w-full h-full object-contain block transition-opacity duration-200">
                        <div id="{{ $prefix }}-bmkg-loading" class="hidden absolute inset-0 bg-slate-950/55 text-white flex flex-col items-center justify-center gap-2 pointer-events-none">
                            <span class="w-6 h-6 rounded-full border-2 {{ $spinnerCls }} animate-spin"></span>
                            <span class="text-xs font-bold">Menyegarkan citra satelit BMKG...</span>
                        </div>
                        <div id="{{ $prefix }}-bmkg-error" class="hidden absolute inset-0 bg-slate-950/90 text-slate-200 p-6 flex flex-col items-center justify-center text-center gap-2">
                            <p class="text-xs font-bold">Citra satelit BMKG sedang tidak dapat dimuat.</p>
                            <p class="text-[11px] text-slate-400">Silakan tekan Muat Ulang atau buka Portal BMKG di samping/bawah.</p>
                        </div>
                    </div>

                    <div class="md:col-span-6 rounded-2xl border {{ $guideBox }} p-3.5 flex flex-col justify-between gap-2.5">
                        <div class="space-y-2.5">
                            <div class="space-y-1">
                                <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                    RESMI BMKG · UPDATE ±10 MENIT
                                </span>
                                <h4 class="text-xs font-extrabold {{ $headingColor }}">
                                    Panduan Warna Awan (Kanal EH)
                                </h4>
                            </div>

                            <ul class="space-y-1.5 text-[11px] text-slate-700 leading-snug">
                                <li class="flex items-start gap-2">
                                    <span class="w-3 h-3 rounded-sm bg-rose-500 border border-rose-600 shrink-0 mt-0.5"></span>
                                    <span><strong>Merah / Merah Muda (&lt;-62°C):</strong> Awan Cumulonimbus sangat tebal — potensi hujan lebat, petir, &amp; angin kencang.</span>
                                </li>
                                <li class="flex items-start gap-2">
                                    <span class="w-3 h-3 rounded-sm bg-orange-400 border border-orange-500 shrink-0 mt-0.5"></span>
                                    <span><strong>Oranye / Kuning (-41°C s.d. -62°C):</strong> Awan konvektif berkembang — potensi hujan sedang–lebat.</span>
                                </li>
                                <li class="flex items-start gap-2">
                                    <span class="w-3 h-3 rounded-sm bg-emerald-400 border border-emerald-500 shrink-0 mt-0.5"></span>
                                    <span><strong>Hijau / Biru Muda (-10°C s.d. -41°C):</strong> Tutupan awan menengah — berawan hingga hujan ringan.</span>
                                </li>
                                <li class="flex items-start gap-2">
                                    <span class="w-3 h-3 rounded-sm bg-blue-900 border border-blue-950 shrink-0 mt-0.5"></span>
                                    <span><strong>Biru Tua / Gelap (&gt;-10°C):</strong> Relatif cerah atau awan tipis.</span>
                                </li>
                            </ul>

                            <div class="rounded-xl bg-white border border-slate-200/80 p-2.5 text-[11px] text-slate-700 leading-relaxed">
                                <strong class="{{ $headingColor }}">Lokasi Kab. Sambas:</strong> Posisi Kab. Sambas berada di sudut <strong>kiri-atas (barat laut)</strong> peta Kalimantan Barat, berbatasan langsung dengan Laut Natuna Utara.
                            </div>
                        </div>

                        <a href="{{ $bmkgPortalUrl }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="w-full inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl border border-sky-200 bg-white hover:bg-sky-50 text-sky-700 text-xs font-extrabold transition-colors">
                            <span>Buka Animasi Penuh BMKG ↗</span>
                        </a>
                    </div>
                </div>
            </div>

            <p id="{{ $prefix }}-caption" class="text-[11px] {{ $mutedColor }} leading-relaxed">
                <strong>Model Prakiraan Global (ECMWF):</strong> Menampilkan aliran angin &amp; prakiraan hujan di seluruh Provinsi Kalimantan Barat dengan pin penanda Kab. Sambas (1,36° LU, 109,30° BT).
            </p>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2 px-4 sm:px-5 py-3 border-t {{ $headerBg }}">
            <div class="flex flex-wrap items-center gap-2">
                <button type="button"
                        id="{{ $prefix }}-refresh-btn"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border {{ $secBtn }} text-xs font-bold transition-colors cursor-pointer disabled:opacity-60 disabled:cursor-wait">
                    <svg id="{{ $prefix }}-refresh-icon" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                    <span id="{{ $prefix }}-refresh-label">Muat Ulang</span>
                </button>
                <a id="{{ $prefix }}-bmkg-portal-link"
                   href="{{ $bmkgPortalUrl }}"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-white hover:bg-sky-50 border border-sky-200 text-sky-700 text-xs font-bold transition-colors">
                    <span>Portal BMKG ↗</span>
                </a>
                <span id="{{ $prefix }}-refresh-status" class="text-[11px] font-semibold {{ $mutedColor }}"></span>
            </div>
            <button type="button"
                    id="{{ $prefix }}-footer-close-btn"
                    class="px-4 py-1.5 rounded-xl {{ $primBtn }} text-xs font-bold transition-colors cursor-pointer">
                Tutup
            </button>
        </div>
    </div>
</div>

<script>
(function () {
    const PREFIX = @json($prefix);
    const ACTIVE_TAB_CLS = @json("px-3.5 py-1.5 rounded-xl text-xs font-extrabold border transition-colors cursor-pointer {$activeTabCls}");
    const INACTIVE_TAB_CLS = @json("px-3.5 py-1.5 rounded-xl text-xs font-bold border transition-colors cursor-pointer {$inactiveTabCls}");
    const WINDY_URL = @json($windyUrl);
    const BMKG_IMG_URL = @json($bmkgFastImgUrl);

    const modal = document.getElementById(`${PREFIX}-modal`);
    const closeBtn = document.getElementById(`${PREFIX}-close-btn`);
    const footerCloseBtn = document.getElementById(`${PREFIX}-footer-close-btn`);
    const refreshBtn = document.getElementById(`${PREFIX}-refresh-btn`);
    const refreshIcon = document.getElementById(`${PREFIX}-refresh-icon`);
    const refreshLabel = document.getElementById(`${PREFIX}-refresh-label`);
    const refreshStatus = document.getElementById(`${PREFIX}-refresh-status`);

    const tabWindy = document.getElementById(`${PREFIX}-tab-windy`);
    const tabBmkg = document.getElementById(`${PREFIX}-tab-bmkg`);

    const paneWindy = document.getElementById(`${PREFIX}-pane-windy`);
    const paneBmkg = document.getElementById(`${PREFIX}-pane-bmkg`);

    const windyIframe = document.getElementById(`${PREFIX}-windy-iframe`);
    const windyLoading = document.getElementById(`${PREFIX}-windy-loading`);
    const bmkgImg = document.getElementById(`${PREFIX}-bmkg-img`);
    const bmkgLoading = document.getElementById(`${PREFIX}-bmkg-loading`);
    const bmkgErr = document.getElementById(`${PREFIX}-bmkg-error`);
    const captionEl = document.getElementById(`${PREFIX}-caption`);

    let activeTab = 'windy';
    let windyTimer = null;
    let refreshSafetyTimer = null;
    let pendingRefreshStamp = false;

    const wibTimeFmt = new Intl.DateTimeFormat('id-ID', {
        timeZone: 'Asia/Jakarta',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hour12: false,
    });

    function setRefreshing(busy, stamp = false) {
        clearTimeout(refreshSafetyTimer);
        if (refreshBtn) refreshBtn.disabled = !!busy;
        if (refreshIcon) refreshIcon.classList.toggle('animate-spin', !!busy);
        if (refreshLabel) refreshLabel.textContent = busy ? 'Memuat...' : 'Muat Ulang';

        if (!busy) {
            pendingRefreshStamp = false;
            bmkgLoading?.classList.add('hidden');
            bmkgImg?.classList.remove('opacity-50');
            if (stamp && refreshStatus) {
                refreshStatus.textContent = `Disegarkan ${wibTimeFmt.format(new Date())} WIB`;
            }
            return;
        }

        if (activeTab === 'bmkg') {
            bmkgImg?.classList.add('opacity-50');
            bmkgLoading?.classList.remove('hidden');
        }
        refreshSafetyTimer = setTimeout(() => {
            setRefreshing(false, false);
        }, 6000);
    }

    function loadWindyIframe(forceReload = false) {
        if (!windyIframe) return;
        const baseSrc = windyIframe.dataset.src || WINDY_URL;
        if (!forceReload && windyIframe.dataset.loaded === '1') return;

        windyLoading?.classList.remove('hidden');
        clearTimeout(windyTimer);
        windyTimer = setTimeout(() => {
            windyLoading?.classList.add('hidden');
            if (pendingRefreshStamp) setRefreshing(false, false);
        }, 6000);

        if (forceReload) {
            pendingRefreshStamp = true;
            setRefreshing(true);
            windyIframe.dataset.loaded = 'reloading';
            windyIframe.src = 'about:blank';
            setTimeout(() => {
                windyIframe.dataset.loaded = '1';
                windyIframe.src = baseSrc;
            }, 30);
        } else {
            windyIframe.dataset.loaded = '1';
            windyIframe.src = baseSrc;
        }
    }

    function refreshBmkgImage(showFeedback = false) {
        bmkgErr?.classList.add('hidden');
        if (!bmkgImg) return;
        if (showFeedback) {
            pendingRefreshStamp = true;
            setRefreshing(true);
        }
        const base = bmkgImg.dataset.baseSrc || BMKG_IMG_URL;
        bmkgImg.src = `${base}?t=${Date.now()}&r=${Math.floor(Math.random() * 100000)}`;
    }

    function switchTab(tab) {
        activeTab = tab === 'bmkg' ? 'bmkg' : 'windy';
        const isWindy = activeTab === 'windy';

        setRefreshing(false, false);
        paneWindy?.classList.toggle('hidden', !isWindy);
        paneBmkg?.classList.toggle('hidden', isWindy);

        if (tabWindy && tabBmkg) {
            tabWindy.setAttribute('aria-selected', isWindy ? 'true' : 'false');
            tabBmkg.setAttribute('aria-selected', isWindy ? 'false' : 'true');
            tabWindy.className = isWindy ? ACTIVE_TAB_CLS : INACTIVE_TAB_CLS;
            tabBmkg.className = !isWindy ? ACTIVE_TAB_CLS : INACTIVE_TAB_CLS;
        }

        if (captionEl) {
            captionEl.innerHTML = isWindy
                ? '<strong>Model Prakiraan Global (ECMWF):</strong> Menampilkan aliran angin &amp; prakiraan hujan di seluruh Provinsi Kalimantan Barat dengan pin penanda Kab. Sambas (1,36° LU, 109,30° BT).'
                : '<strong>Citra Resmi BMKG (10-Menitan):</strong> Memantau suhu puncak awan konvektif Kalimantan Barat secara resmi tanpa potong logo/atribusi BMKG.';
        }

        if (isWindy) {
            loadWindyIframe(false);
        } else {
            refreshBmkgImage(true);
        }
    }

    function openModal() {
        if (!modal) return;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        document.body.style.overflow = 'hidden';
        if (activeTab === 'windy') {
            loadWindyIframe(false);
        } else {
            refreshBmkgImage(true);
        }
    }

    function closeModal() {
        if (!modal) return;
        setRefreshing(false, false);
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        document.body.style.overflow = '';
    }

    function refreshModal() {
        if (activeTab === 'windy') {
            loadWindyIframe(true);
        } else {
            refreshBmkgImage(true);
        }
    }

    windyIframe?.addEventListener('load', () => {
        if (windyIframe.dataset.loaded !== '1') return;
        const rawSrc = windyIframe.getAttribute('src') || '';
        if (rawSrc === 'about:blank' || windyIframe.src === 'about:blank') return;
        clearTimeout(windyTimer);
        windyLoading?.classList.add('hidden');
        if (pendingRefreshStamp) {
            setRefreshing(false, true);
        }
    });

    bmkgImg?.addEventListener('load', () => {
        bmkgErr?.classList.add('hidden');
        setRefreshing(false, pendingRefreshStamp);
    });
    bmkgImg?.addEventListener('error', () => {
        setRefreshing(false, false);
        bmkgErr?.classList.remove('hidden');
    });

    tabWindy?.addEventListener('click', () => switchTab('windy'));
    tabBmkg?.addEventListener('click', () => switchTab('bmkg'));

    closeBtn?.addEventListener('click', closeModal);
    footerCloseBtn?.addEventListener('click', closeModal);
    refreshBtn?.addEventListener('click', refreshModal);
    modal?.addEventListener('click', (e) => {
        if (e.target === modal) closeModal();
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && modal && !modal.classList.contains('hidden')) {
            closeModal();
        }
    });

    window[@json($openFn)] = openModal;
    window[@json($closeFn)] = closeModal;
    window[@json($refreshFn)] = refreshModal;
})();
</script>
