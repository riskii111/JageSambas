@php
    $assistantTheme = match (true) {
        auth()->check() && auth()->user()->isOperatorDesa() => [
            'grad' => 'from-[#162A45] via-[#1D3557] to-[#23416B]',
            'solid' => 'bg-[#162A45] hover:bg-[#1E3A5F]',
            'userBubble' => 'bg-[#162A45] text-white',
            'accentText' => 'text-[#EA580C]',
            'accentSoft' => 'bg-[#FFF3E8] text-[#162A45] border-[#FDBA74]/70',
            'ring' => 'focus-within:border-[#F26513] focus-within:ring-[#F26513]/20',
            'dot' => 'bg-[#F26513]',
        ],
        auth()->check() && (auth()->user()->isAdminBpbd() || auth()->user()->role === 'admin') => [
            'grad' => 'from-[#0F1E33] via-[#162A45] to-[#1D3557]',
            'solid' => 'bg-[#162A45] hover:bg-[#1E3A5F]',
            'userBubble' => 'bg-[#162A45] text-white',
            'accentText' => 'text-[#EA580C]',
            'accentSoft' => 'bg-[#FFF3E8] text-[#162A45] border-[#FDBA74]/70',
            'ring' => 'focus-within:border-[#F26513] focus-within:ring-[#F26513]/20',
            'dot' => 'bg-[#F26513]',
        ],
        auth()->check() => [
            'grad' => 'from-[#162A45] via-[#1D3557] to-[#23416B]',
            'solid' => 'bg-[#F26513] hover:bg-[#D9530A]',
            'userBubble' => 'bg-[#162A45] text-white',
            'accentText' => 'text-[#EA580C]',
            'accentSoft' => 'bg-[#FFF3E8] text-[#162A45] border-[#FDBA74]/70',
            'ring' => 'focus-within:border-[#F26513] focus-within:ring-[#F26513]/20',
            'dot' => 'bg-[#F26513]',
        ],
        default => [
            'grad' => 'from-[#162A45] via-[#1D3557] to-[#23416B]',
            'solid' => 'bg-[#F26513] hover:bg-[#D9530A]',
            'userBubble' => 'bg-[#162A45] text-white',
            'accentText' => 'text-[#EA580C]',
            'accentSoft' => 'bg-[#FFF3E8] text-[#162A45] border-[#FDBA74]/70',
            'ring' => 'focus-within:border-[#F26513] focus-within:ring-[#F26513]/20',
            'dot' => 'bg-[#F26513]',
        ],
    };
@endphp

<div class="no-print">
    <!-- Backdrop Gelap Khusus Mobile saat Drawer Chat Terbuka -->
    <div id="bpbd-assistant-backdrop"
         onclick="toggleBpbdAssistant()"
         class="fixed inset-0 z-[60] bg-slate-900/45 backdrop-blur-[2px] hidden sm:hidden transition-opacity"></div>

    <!-- Tombol Mengambang Asisten Siaga BPBD (Aman di Atas Bottom Nav pada Mobile) -->
    <button type="button"
            id="bpbd-assistant-toggle"
            onclick="toggleBpbdAssistant()"
            aria-expanded="false"
            aria-controls="bpbd-assistant-panel"
            aria-label="Buka Asisten Siaga BPBD"
            class="fixed bottom-20 right-3.5 md:bottom-5 md:right-5 z-50 inline-flex items-center gap-2 px-3.5 py-2.5 md:px-4 md:py-3 rounded-full bg-gradient-to-r {{ $assistantTheme['grad'] }} text-white shadow-[0_12px_28px_-6px_rgba(15,23,42,0.4)] border border-white/20 transition-all duration-200 hover:scale-[1.03] active:scale-95 cursor-pointer">
        <span class="relative flex h-2.5 w-2.5 shrink-0">
            <span class="animate-ping absolute inline-flex h-full w-full rounded-full {{ $assistantTheme['dot'] }} opacity-75"></span>
            <span class="relative inline-flex rounded-full h-2.5 w-2.5 {{ $assistantTheme['dot'] }}"></span>
        </span>
        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
        </svg>
        <span class="hidden sm:inline text-xs font-extrabold tracking-tight whitespace-nowrap">Asisten BPBD</span>
    </button>

    <!-- Panel Chat Asisten Siaga BPBD (Bottom Sheet di Mobile, Floating Card Rapi di Desktop) -->
    <div id="bpbd-assistant-panel"
         role="dialog"
         aria-label="Asisten Siaga BPBD Kabupaten Sambas"
         class="fixed inset-x-0 bottom-0 sm:inset-auto sm:bottom-20 sm:right-5 z-[65] w-full sm:w-[392px] h-[82dvh] sm:h-[530px] max-h-[82dvh] sm:max-h-[76vh] hidden flex-col bg-white border border-slate-200/90 rounded-t-3xl sm:rounded-3xl shadow-[0_24px_56px_-12px_rgba(15,23,42,0.34)] overflow-hidden">

        <!-- Header Panel -->
        <div class="bg-gradient-to-r {{ $assistantTheme['grad'] }} text-white px-4 pt-2.5 pb-3 sm:py-3 shrink-0">
            <!-- Handle kecil khusus mobile -->
            <div class="w-10 h-1 rounded-full bg-white/30 mx-auto mb-2.5 sm:hidden"></div>
            <div class="flex items-center justify-between gap-2.5">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="relative w-9 h-9 rounded-2xl bg-white/15 border border-white/20 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
                        </svg>
                        <span class="absolute -bottom-0.5 -right-0.5 w-2.5 h-2.5 rounded-full bg-emerald-400 border-2 border-[#0A3C55]"></span>
                    </div>
                    <div class="min-w-0">
                        <h3 class="text-xs sm:text-[13px] font-extrabold tracking-tight truncate leading-tight">Asisten Siaga BPBD</h3>
                        <p class="text-[10px] text-white/75 font-medium truncate mt-0.5">Tanya siaga banjir · KRB &amp; Renkon Sambas</p>
                    </div>
                </div>
                <div class="flex items-center gap-1.5 shrink-0">
                    <button type="button"
                            onclick="resetBpbdAssistantChat()"
                            title="Mulai ulang percakapan"
                            aria-label="Mulai ulang percakapan"
                            class="w-8 h-8 rounded-full bg-white/12 hover:bg-white/22 text-white/90 hover:text-white flex items-center justify-center transition-colors cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                        </svg>
                    </button>
                    <button type="button"
                            onclick="toggleBpbdAssistant()"
                            aria-label="Tutup Asisten BPBD"
                            class="w-8 h-8 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center text-lg font-semibold leading-none pb-0.5 transition-colors cursor-pointer">
                        &times;
                    </button>
                </div>
            </div>
        </div>

        <!-- Bar Konteks Wilayah Ringkas -->
        <div class="px-4 py-2 bg-slate-50 border-b border-slate-200/80 flex items-center gap-2 text-[11px] shrink-0">
            <svg class="w-3.5 h-3.5 {{ $assistantTheme['accentText'] }} shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
            </svg>
            <span class="text-slate-500 font-semibold shrink-0">Wilayah:</span>
            <span id="bpbd-assistant-context-label" class="font-bold text-slate-800 truncate">
                Kab. Sambas (193 Desa · 14 Posko Resmi)
            </span>
        </div>

        <!-- Area Percakapan Scrollable -->
        <div id="bpbd-assistant-messages" class="flex-1 overflow-y-auto px-3.5 py-3.5 space-y-3 bg-slate-50/75 min-h-[200px]">
            <!-- Bubble Sambutan Awal -->
            <div class="flex items-start gap-2">
                <div class="w-7 h-7 rounded-xl bg-gradient-to-br {{ $assistantTheme['grad'] }} text-white flex items-center justify-center shrink-0 mt-0.5 shadow-xs">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                    </svg>
                </div>
                <div class="max-w-[85%] bg-white border border-slate-200/90 rounded-2xl rounded-tl-sm px-3.5 py-2.5 shadow-2xs space-y-1.5">
                    <p class="text-xs text-slate-800 leading-relaxed">
                        Halo! Saya <strong>Asisten Siaga BPBD Sambas</strong>. Tanyakan seputar <strong>ambang hujan</strong>, <strong>banjir kiriman DAS</strong>, <strong>posko evakuasi resmi</strong>, atau <strong>panduan keselamatan warga</strong>.
                    </p>
                </div>
            </div>

            <!-- Pilihan Pertanyaan Cepat (Di Luar Bubble agar Rapi) -->
            <div id="bpbd-assistant-quick-chips" class="pl-9 space-y-1.5">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Pertanyaan Cepat</p>
                <div class="flex flex-wrap gap-1.5">
                    <button type="button" onclick="openBpbdAssistant('Ambang hujan Waspada, Siaga, Awas?')"
                            class="text-left px-3 py-1.5 rounded-xl bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 text-[11px] font-semibold shadow-2xs transition-colors cursor-pointer">
                        Ambang hujan Waspada–Awas?
                    </button>
                    <button type="button" onclick="openBpbdAssistant('Apa itu Banjir Kiriman DAS Sambas?')"
                            class="text-left px-3 py-1.5 rounded-xl bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 text-[11px] font-semibold shadow-2xs transition-colors cursor-pointer">
                        Apa itu Banjir Kiriman DAS?
                    </button>
                    <button type="button" onclick="openBpbdAssistant('Posko resmi BPBD di Tebas & Sejangkung')"
                            class="text-left px-3 py-1.5 rounded-xl bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 text-[11px] font-semibold shadow-2xs transition-colors cursor-pointer">
                        Posko resmi Tebas &amp; Sejangkung
                    </button>
                    <button type="button" onclick="openBpbdAssistant('Panduan evakuasi lansia, anak, dan disabilitas saat banjir')"
                            class="text-left px-3 py-1.5 rounded-xl bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 text-[11px] font-semibold shadow-2xs transition-colors cursor-pointer">
                        Evakuasi lansia &amp; disabilitas
                    </button>
                </div>
            </div>
        </div>

        <!-- Indikator Mengetik (Typing Indicator Halus) -->
        <div id="bpbd-assistant-loading" class="hidden px-4 py-2 bg-slate-50 border-t border-slate-200/70 items-center gap-2 text-[11px] font-semibold text-slate-600 shrink-0">
            <span class="inline-flex items-center gap-1">
                <span class="w-1.5 h-1.5 rounded-full bg-slate-400 animate-pulse" style="animation-delay:0ms;"></span>
                <span class="w-1.5 h-1.5 rounded-full bg-slate-400 animate-pulse" style="animation-delay:120ms;"></span>
                <span class="w-1.5 h-1.5 rounded-full bg-slate-400 animate-pulse" style="animation-delay:240ms;"></span>
            </span>
            <span>Asisten BPBD sedang menyiapkan jawaban...</span>
        </div>

        <!-- Form Input Pesan -->
        <div class="px-3.5 pt-2.5 pb-3 sm:pb-3 bg-white border-t border-slate-200/90 space-y-1.5 shrink-0" style="padding-bottom: max(0.75rem, env(safe-area-inset-bottom));">
            <form id="bpbd-assistant-form" class="flex items-center gap-2 rounded-2xl bg-slate-100/90 border border-slate-200/90 pl-3.5 pr-1.5 py-1.5 transition-all focus-within:bg-white focus-within:ring-2 {{ $assistantTheme['ring'] }}">
                <input type="text"
                       id="bpbd-assistant-input"
                       maxlength="400"
                       required
                       autocomplete="off"
                       enterkeyhint="send"
                       placeholder="Tanya soal banjir atau posko di Sambas..."
                       class="flex-1 min-w-0 bg-transparent text-base sm:text-xs font-medium text-slate-800 placeholder:text-slate-400 focus:outline-none py-1">
                <button type="submit"
                        id="bpbd-assistant-submit"
                        aria-label="Kirim pertanyaan"
                        class="w-9 h-9 rounded-xl {{ $assistantTheme['solid'] }} text-white flex items-center justify-center shadow-xs transition-all active:scale-95 cursor-pointer shrink-0 disabled:opacity-50">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
                    </svg>
                </button>
            </form>
            <p class="text-[9.5px] text-slate-400 leading-tight text-center">
                Referensi KRB &amp; Renkon BPBD Sambas · Status resmi tetap kewenangan BPBD
            </p>
        </div>
    </div>
</div>

<script>
(function () {
    const endpointUrl = @json(route('public.assistant.ask'));
    const userBubbleCls = @json($assistantTheme['userBubble']);
    const avatarGradCls = @json($assistantTheme['grad']);
    const badgeSoftCls = @json($assistantTheme['accentSoft']);
    let isSubmitting = false;
    let initialMessagesHtml = '';

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function formatAnswerHtml(str) {
        const escaped = escapeHtml(str);
        return escaped
            .replace(/^\s*[\*\-]\s+/gm, '• ')
            .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
            .replace(/(^|[^*])\*([^\s*][^*]*?)\*(?!\*)/g, '$1<em>$2</em>')
            .replace(/(^|\s)_([^_\n]+?)_(?=\s|$|[.,!?:;])/g, '$1<em>$2</em>')
            .replace(/\n/g, '<br>');
    }

    function resolveActiveVillageContext() {
        const hiddenVillage = document.querySelector('input[name="village_id"].jage-vs-hidden');
        if (hiddenVillage && hiddenVillage.value) {
            const name = hiddenVillage.dataset.name || '';
            const district = hiddenVillage.dataset.district || '';
            return {
                villageId: parseInt(hiddenVillage.value, 10) || null,
                label: name
                    ? ('Desa ' + name + (district ? ', Kec. ' + district : ''))
                    : 'Desa Terpilih · Kab. Sambas',
            };
        }

        const selectEl = document.getElementById('village-select') || document.querySelector('select[name="village_id"]');
        if (selectEl && selectEl.value) {
            const optText = selectEl.options?.[selectEl.selectedIndex]?.text || '';
            return {
                villageId: parseInt(selectEl.value, 10) || null,
                label: optText || 'Desa Terpilih · Kab. Sambas',
            };
        }

        const paramId = new URLSearchParams(window.location.search).get('village_id');
        if (paramId && /^\d+$/.test(paramId)) {
            return {
                villageId: parseInt(paramId, 10),
                label: 'Desa Terpilih · Kab. Sambas',
            };
        }

        return {
            villageId: null,
            label: 'Kab. Sambas (193 Desa · 14 Posko Resmi)',
        };
    }

    function syncContextLabel() {
        const labelEl = document.getElementById('bpbd-assistant-context-label');
        if (!labelEl) return;
        labelEl.textContent = resolveActiveVillageContext().label;
    }

    function scrollMessagesToBottom() {
        const box = document.getElementById('bpbd-assistant-messages');
        if (box) {
            box.scrollTop = box.scrollHeight;
        }
    }

    function hideQuickChips() {
        const chips = document.getElementById('bpbd-assistant-quick-chips');
        if (chips) chips.classList.add('hidden');
    }

    function appendUserBubble(text) {
        const box = document.getElementById('bpbd-assistant-messages');
        if (!box) return;
        hideQuickChips();
        const wrap = document.createElement('div');
        wrap.className = 'flex justify-end';
        wrap.innerHTML = `<div class="max-w-[84%] px-3.5 py-2.5 rounded-2xl rounded-tr-sm ${userBubbleCls} text-xs font-medium leading-relaxed shadow-xs">${escapeHtml(text)}</div>`;
        box.appendChild(wrap);
        scrollMessagesToBottom();
    }

    function appendAssistantBubble(data) {
        const box = document.getElementById('bpbd-assistant-messages');
        if (!box) return;

        const isGemini = data && data.mode === 'gemini_grounded';
        const modeBadge = isGemini
            ? `<span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[9.5px] font-bold">Gemini AI</span>`
            : `<span class="px-2 py-0.5 rounded-full border text-[9.5px] font-bold ${badgeSoftCls}">Panduan Lokal BPBD</span>`;

        const locationsHtml = Array.isArray(data?.matched_locations) && data.matched_locations.length > 0
            ? `<span class="text-[9.5px] font-semibold text-slate-400 truncate">${escapeHtml(data.matched_locations.join(' · '))}</span>`
            : '';

        const sourcesHtml = Array.isArray(data?.sources) && data.sources.length > 0
            ? `<div class="flex flex-wrap gap-1 pt-2 border-t border-slate-100">${data.sources.map(s => `<span class="px-2 py-0.5 rounded-md bg-slate-100 text-[9.5px] font-semibold text-slate-600">${escapeHtml(s)}</span>`).join('')}</div>`
            : '';

        const row = document.createElement('div');
        row.className = 'flex items-start gap-2';
        row.innerHTML = `
            <div class="w-7 h-7 rounded-xl bg-gradient-to-br ${avatarGradCls} text-white flex items-center justify-center shrink-0 mt-0.5 shadow-xs">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                </svg>
            </div>
            <div class="max-w-[85%] bg-white border border-slate-200/90 rounded-2xl rounded-tl-sm px-3.5 py-2.5 shadow-2xs space-y-2">
                <div class="flex items-center justify-between gap-2 flex-wrap">
                    ${modeBadge}
                    ${locationsHtml}
                </div>
                <div class="text-xs text-slate-800 leading-relaxed">${formatAnswerHtml(data?.answer || 'Tidak ada respons.')}</div>
                ${sourcesHtml}
            </div>
        `;
        box.appendChild(row);
        scrollMessagesToBottom();
    }

    function appendErrorBubble(message) {
        const box = document.getElementById('bpbd-assistant-messages');
        if (!box) return;
        const card = document.createElement('div');
        card.className = 'ml-9 bg-rose-50 border border-rose-200 rounded-2xl px-3.5 py-2.5 text-xs text-rose-800 leading-relaxed';
        card.textContent = message;
        box.appendChild(card);
        scrollMessagesToBottom();
    }

    function setLoading(loading) {
        isSubmitting = loading;
        const loadingEl = document.getElementById('bpbd-assistant-loading');
        const submitBtn = document.getElementById('bpbd-assistant-submit');
        const inputEl = document.getElementById('bpbd-assistant-input');
        if (loadingEl) {
            loadingEl.classList.toggle('hidden', !loading);
            loadingEl.classList.toggle('flex', loading);
        }
        if (submitBtn) submitBtn.disabled = loading;
        if (inputEl) inputEl.disabled = loading;
    }

    function setDrawerOpen(willOpen) {
        const panel = document.getElementById('bpbd-assistant-panel');
        const backdrop = document.getElementById('bpbd-assistant-backdrop');
        const toggleBtn = document.getElementById('bpbd-assistant-toggle');
        if (!panel) return;

        panel.classList.toggle('hidden', !willOpen);
        panel.classList.toggle('flex', willOpen);
        if (backdrop) backdrop.classList.toggle('hidden', !willOpen);
        if (toggleBtn) toggleBtn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');

        if (willOpen) {
            syncContextLabel();
            scrollMessagesToBottom();
            if (window.innerWidth >= 640) {
                document.getElementById('bpbd-assistant-input')?.focus();
            }
        }
    }

    async function submitQuestion(rawQuestion) {
        const question = String(rawQuestion || '').trim();
        if (question.length < 3 || isSubmitting) return;

        appendUserBubble(question);
        setLoading(true);

        const ctx = resolveActiveVillageContext();
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

        try {
            const res = await fetch(endpointUrl, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    question: question,
                    village_id: ctx.villageId,
                }),
            });

            if (res.status === 429) {
                appendErrorBubble('Terlalu banyak permintaan dalam 1 menit. Tunggu sebentar ya sebelum bertanya lagi.');
                return;
            }

            if (res.status === 419) {
                appendErrorBubble('Sesi halaman kedaluwarsa. Muat ulang halaman lalu coba kembali.');
                return;
            }

            const payload = await res.json().catch(() => null);
            if (!res.ok) {
                const msg = payload?.errors?.question?.[0] || payload?.message || 'Gagal memproses pertanyaan ke Asisten BPBD.';
                appendErrorBubble(msg);
                return;
            }

            appendAssistantBubble(payload);
        } catch (err) {
            appendErrorBubble('Koneksi terputus saat menghubungi Asisten Siaga BPBD. Untuk darurat hubungi Pusdalops 0821-4930-0028.');
        } finally {
            setLoading(false);
            if (window.innerWidth >= 640) {
                document.getElementById('bpbd-assistant-input')?.focus();
            }
        }
    }

    window.toggleBpbdAssistant = function () {
        const panel = document.getElementById('bpbd-assistant-panel');
        if (!panel) return;
        setDrawerOpen(panel.classList.contains('hidden'));
    };

    window.resetBpbdAssistantChat = function () {
        const box = document.getElementById('bpbd-assistant-messages');
        if (box && initialMessagesHtml) {
            box.innerHTML = initialMessagesHtml;
            scrollMessagesToBottom();
        }
    };

    window.openBpbdAssistant = function (prefillQuestion = '') {
        setDrawerOpen(true);
        const q = String(prefillQuestion || '').trim();
        const inputEl = document.getElementById('bpbd-assistant-input');
        if (q !== '') {
            if (inputEl) inputEl.value = '';
            submitQuestion(q);
        } else if (inputEl && window.innerWidth >= 640) {
            inputEl.focus();
        }
    };

    document.addEventListener('DOMContentLoaded', function () {
        const box = document.getElementById('bpbd-assistant-messages');
        if (box) initialMessagesHtml = box.innerHTML;
        syncContextLabel();

        const form = document.getElementById('bpbd-assistant-form');
        const inputEl = document.getElementById('bpbd-assistant-input');
        if (form && inputEl) {
            form.addEventListener('submit', function (e) {
                e.preventDefault();
                const val = inputEl.value.trim();
                if (val.length < 3) {
                    inputEl.focus();
                    return;
                }
                inputEl.value = '';
                submitQuestion(val);
            });
        }

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                const panel = document.getElementById('bpbd-assistant-panel');
                if (panel && !panel.classList.contains('hidden')) {
                    setDrawerOpen(false);
                }
            }
        });
    });
})();
</script>
