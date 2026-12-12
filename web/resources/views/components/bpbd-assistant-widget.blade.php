<div class="no-print">
    <!-- Tombol Mengambang Asisten Siaga BPBD -->
    <button type="button"
            id="bpbd-assistant-toggle"
            onclick="toggleBpbdAssistant()"
            aria-expanded="false"
            aria-controls="bpbd-assistant-panel"
            aria-label="Buka Asisten Siaga BPBD"
            class="fixed bottom-5 right-5 z-50 inline-flex items-center gap-2.5 px-4 py-3 rounded-2xl bg-[#0F2A1D] hover:bg-[#375534] text-white shadow-xl border border-[#AEC3B0]/40 transition-all duration-200 hover:scale-[1.03] active:scale-95 cursor-pointer">
        <span class="relative flex h-2.5 w-2.5 shrink-0">
            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
            <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-400"></span>
        </span>
        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
        </svg>
        <span class="hidden sm:inline text-xs font-extrabold tracking-tight whitespace-nowrap">Asisten BPBD</span>
    </button>

    <!-- Panel Laci Asisten Siaga BPBD -->
    <div id="bpbd-assistant-panel"
         role="dialog"
         aria-label="Asisten Siaga BPBD Kabupaten Sambas"
         class="fixed bottom-20 right-4 sm:right-5 z-50 w-[calc(100vw-2rem)] sm:w-[400px] max-h-[75dvh] hidden flex-col bg-white border border-[#AEC3B0]/40 rounded-3xl shadow-2xl overflow-hidden">

        <!-- Header Panel -->
        <div class="bg-gradient-to-r from-[#0F2A1D] to-[#375534] text-white px-4 py-3 flex flex-col gap-1.5 shrink-0">
            <div class="sm:hidden w-10 h-1 rounded-full bg-white/35 mx-auto"></div>
            <div class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-8 h-8 rounded-xl bg-white/15 border border-white/20 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4 text-emerald-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/>
                    </svg>
                </div>
                <div class="min-w-0">
                    <h3 class="text-xs font-extrabold tracking-tight truncate">Asisten Siaga BPBD</h3>
                    <p class="text-[10px] text-white/80 font-medium truncate">Gemini AI · Grounded KRB &amp; Renkon BPBD</p>
                </div>
            </div>
            <button type="button"
                    onclick="toggleBpbdAssistant()"
                    aria-label="Tutup Asisten BPBD"
                    class="w-7 h-7 rounded-xl bg-white/15 hover:bg-white/25 text-white flex items-center justify-center text-base font-bold transition-colors cursor-pointer shrink-0">
                &times;
            </button>
            </div>
        </div>

        <!-- Bar Konteks Wilayah Aktif -->
        <div class="px-3.5 py-2 bg-[#F8FAF9] border-b border-[#AEC3B0]/40 flex items-center justify-between gap-2 text-[10.5px] shrink-0">
            <span class="text-slate-500 font-semibold shrink-0">Konteks:</span>
            <span id="bpbd-assistant-context-label" class="font-bold text-[#0F2A1D] truncate">
                Kab. Sambas (193 Desa · 14 Posko Resmi)
            </span>
        </div>

        <!-- Area Pesan Scrollable -->
        <div id="bpbd-assistant-messages" class="flex-1 overflow-y-auto p-3.5 space-y-3 bg-[#F8FAF9]/60 min-h-[220px]">
            <div class="bg-white border border-[#AEC3B0]/40 rounded-2xl p-3 shadow-2xs space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <span class="px-2 py-0.5 rounded-full bg-[#E3EED4] text-[#0F2A1D] text-[9.5px] font-extrabold">
                        Panduan Resmi BPBD
                    </span>
                </div>
                <p class="text-xs text-[#0F2A1D] leading-relaxed">
                    Halo! Tanya apa saja soal <strong>ambang hujan Renkon</strong>, <strong>Banjir Kiriman DAS</strong>, <strong>lokasi posko resmi</strong>, <strong>Para-Para &amp; evakuasi disabilitas</strong>, atau status desa di Kab. Sambas.
                </p>
                <div class="flex flex-wrap gap-1.5 pt-1">
                    <button type="button" onclick="openBpbdAssistant('Ambang hujan Waspada, Siaga, Awas?')"
                            class="text-left px-2.5 py-1 rounded-xl bg-[#E3EED4] hover:opacity-85 text-[#0F2A1D] text-[10.5px] font-bold transition-opacity cursor-pointer">
                        Ambang hujan Waspada, Siaga, Awas?
                    </button>
                    <button type="button" onclick="openBpbdAssistant('Apa itu Banjir Kiriman DAS Sambas?')"
                            class="text-left px-2.5 py-1 rounded-xl bg-[#E3EED4] hover:opacity-85 text-[#0F2A1D] text-[10.5px] font-bold transition-opacity cursor-pointer">
                        Apa itu Banjir Kiriman DAS Sambas?
                    </button>
                    <button type="button" onclick="openBpbdAssistant('Posko resmi BPBD di Tebas & Sejangkung')"
                            class="text-left px-2.5 py-1 rounded-xl bg-[#E3EED4] hover:opacity-85 text-[#0F2A1D] text-[10.5px] font-bold transition-opacity cursor-pointer">
                        Posko resmi BPBD di Tebas &amp; Sejangkung
                    </button>
                    <button type="button" onclick="openBpbdAssistant('Aturan Para-Para & evakuasi disabilitas')"
                            class="text-left px-2.5 py-1 rounded-xl bg-[#E3EED4] hover:opacity-85 text-[#0F2A1D] text-[10.5px] font-bold transition-opacity cursor-pointer">
                        Aturan Para-Para &amp; evakuasi disabilitas
                    </button>
                </div>
            </div>
        </div>

        <!-- Indikator Memuat -->
        <div id="bpbd-assistant-loading" class="hidden px-3.5 py-2 bg-[#E3EED4]/50 border-t border-[#AEC3B0]/40 items-center gap-2 text-[11px] font-bold text-[#0F2A1D] shrink-0">
            <svg class="w-3.5 h-3.5 animate-spin shrink-0" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
            </svg>
            <span>Menyusun jawaban dari dokumen BPBD...</span>
        </div>

        <!-- Form Input & Disclaimer -->
        <div class="p-3 bg-white border-t border-[#AEC3B0]/40 space-y-2 shrink-0">
            <form id="bpbd-assistant-form" class="flex items-center gap-2">
                <input type="text"
                       id="bpbd-assistant-input"
                       maxlength="400"
                       required
                       enterkeyhint="send"
                       placeholder="Tulis pertanyaan siaga banjir Sambas..."
                       class="flex-1 min-w-0 px-3 py-2 rounded-xl border border-[#AEC3B0]/60 bg-[#F8FAF9] text-xs font-medium text-[#0F2A1D] placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/30">
                <button type="submit"
                        id="bpbd-assistant-submit"
                        class="px-3.5 py-2 rounded-xl bg-[#0F2A1D] hover:bg-[#375534] text-white text-xs font-extrabold shadow-xs transition-colors cursor-pointer shrink-0">
                    Kirim
                </button>
            </form>
            <p class="text-[9.5px] text-slate-500 leading-snug text-center">
                Berbasis KRB 2024–2028 &amp; Renkon 2026–2028 · Status resmi tetap kewenangan BPBD Kab. Sambas
            </p>
        </div>
    </div>
</div>

<script>
(function () {
    const endpointUrl = @json(route('public.assistant.ask'));
    let isSubmitting = false;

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

    function appendUserBubble(text) {
        const box = document.getElementById('bpbd-assistant-messages');
        if (!box) return;
        const wrap = document.createElement('div');
        wrap.className = 'flex justify-end';
        wrap.innerHTML = `<div class="max-w-[85%] px-3 py-2 rounded-2xl bg-[#0F2A1D] text-white text-xs font-medium leading-relaxed shadow-xs">${escapeHtml(text)}</div>`;
        box.appendChild(wrap);
        scrollMessagesToBottom();
    }

    function appendAssistantBubble(data) {
        const box = document.getElementById('bpbd-assistant-messages');
        if (!box) return;

        const isGemini = data && data.mode === 'gemini_grounded';
        const modeBadge = isGemini
            ? `<span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-200 text-[9.5px] font-extrabold">Gemini AI Grounded</span>`
            : `<span class="px-2 py-0.5 rounded-full bg-[#E3EED4] text-[#0F2A1D] border border-[#AEC3B0]/50 text-[9.5px] font-extrabold">Basis Pengetahuan Lokal</span>`;

        const locationsHtml = Array.isArray(data?.matched_locations) && data.matched_locations.length > 0
            ? `<span class="text-[9.5px] font-bold text-[#6B9071] truncate">${escapeHtml(data.matched_locations.join(' · '))}</span>`
            : '';

        const sourcesHtml = Array.isArray(data?.sources) && data.sources.length > 0
            ? `<div class="flex flex-wrap gap-1 pt-1.5 border-t border-[#AEC3B0]/30">${data.sources.map(s => `<span class="px-2 py-0.5 rounded-lg bg-[#F8FAF9] border border-[#AEC3B0]/40 text-[9.5px] font-bold text-[#375534]">${escapeHtml(s)}</span>`).join('')}</div>`
            : '';

        const card = document.createElement('div');
        card.className = 'bg-white border border-[#AEC3B0]/40 rounded-2xl p-3 shadow-2xs space-y-2';
        card.innerHTML = `
            <div class="flex items-center justify-between gap-2 flex-wrap">
                ${modeBadge}
                ${locationsHtml}
            </div>
            <div class="text-xs text-[#0F2A1D] leading-relaxed">${formatAnswerHtml(data?.answer || 'Tidak ada respons.')}</div>
            ${sourcesHtml}
        `;
        box.appendChild(card);
        scrollMessagesToBottom();
    }

    function appendErrorBubble(message) {
        const box = document.getElementById('bpbd-assistant-messages');
        if (!box) return;
        const card = document.createElement('div');
        card.className = 'bg-rose-50 border border-rose-200 rounded-2xl p-3 text-xs text-rose-900 leading-relaxed';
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
            const inputEl = document.getElementById('bpbd-assistant-input');
            if (inputEl) inputEl.focus();
        }
    }

    window.toggleBpbdAssistant = function () {
        const panel = document.getElementById('bpbd-assistant-panel');
        const toggleBtn = document.getElementById('bpbd-assistant-toggle');
        if (!panel) return;
        const willOpen = panel.classList.contains('hidden');
        panel.classList.toggle('hidden', !willOpen);
        panel.classList.toggle('flex', willOpen);
        if (toggleBtn) toggleBtn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
        if (willOpen) {
            syncContextLabel();
            const inputEl = document.getElementById('bpbd-assistant-input');
            if (inputEl) inputEl.focus();
        }
    };

    window.openBpbdAssistant = function (prefillQuestion = '') {
        const panel = document.getElementById('bpbd-assistant-panel');
        const toggleBtn = document.getElementById('bpbd-assistant-toggle');
        if (panel && panel.classList.contains('hidden')) {
            panel.classList.remove('hidden');
            panel.classList.add('flex');
            if (toggleBtn) toggleBtn.setAttribute('aria-expanded', 'true');
        }
        syncContextLabel();

        const q = String(prefillQuestion || '').trim();
        const inputEl = document.getElementById('bpbd-assistant-input');
        if (q !== '') {
            if (inputEl) inputEl.value = '';
            submitQuestion(q);
        } else if (inputEl) {
            inputEl.focus();
        }
    };

    document.addEventListener('DOMContentLoaded', function () {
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
    });
})();
</script>
