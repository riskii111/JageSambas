@php
    $assistantRole = match (true) {
        auth()->check() && auth()->user()->isOperatorDesa() => 'operator_desa',
        auth()->check() && (auth()->user()->isAdminBpbd() || auth()->user()->role === 'admin') => 'admin_bpbd',
        auth()->check() => 'warga',
        default => 'public',
    };

    $assistantTheme = match ($assistantRole) {
        'operator_desa' => [
            'grad' => 'from-[#162A45] via-[#1D3557] to-[#23416B]',
            'solid' => 'bg-[#162A45] hover:bg-[#1E3A5F]',
            'userBubble' => 'bg-[#162A45] text-white',
            'accentText' => 'text-[#EA580C]',
            'accentSoft' => 'bg-[#FFF3E8] text-[#162A45] border-[#FDBA74]/70',
            'ring' => 'focus-within:border-[#F26513] focus-within:ring-[#F26513]/20',
            'dot' => 'bg-[#F26513]',
        ],
        'admin_bpbd' => [
            'grad' => 'from-[#0F1E33] via-[#162A45] to-[#1D3557]',
            'solid' => 'bg-[#F26513] hover:bg-[#D9530A]',
            'userBubble' => 'bg-[#162A45] text-white',
            'accentText' => 'text-[#EA580C]',
            'accentSoft' => 'bg-[#FFF3E8] text-[#162A45] border-[#FDBA74]/70',
            'ring' => 'focus-within:border-[#F26513] focus-within:ring-[#F26513]/20',
            'dot' => 'bg-[#F26513]',
        ],
        'warga' => [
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

    $assistantUserVillage = auth()->check() && auth()->user()->village_id
        ? \App\Models\Village::with('district:id,name')->select(['id', 'name', 'district_id'])->find(auth()->user()->village_id)
        : null;

    $assistantDefaultContextLabel = $assistantUserVillage
        ? ('Desa ' . $assistantUserVillage->name . ($assistantUserVillage->district ? ', Kec. ' . $assistantUserVillage->district->name : ''))
        : 'Kab. Sambas (193 Desa · 14 Posko Resmi)';

    $assistantStorageKey = 'jagesambas_assistant_v2_' . $assistantRole . '_' . (auth()->id() ?? 'guest');

    $assistantSubtitle = match ($assistantRole) {
        'operator_desa' => 'Asisten Operasional Desa · Verifikasi & Posko',
        'admin_bpbd' => 'Asisten Pusdalops · Monitoring Kabupaten',
        'warga' => 'Tanya siaga banjir · Posko & Panduan Warga',
        default => 'Tanya siaga banjir · KRB & Renkon Sambas',
    };

    $assistantWelcomeHtml = match ($assistantRole) {
        'operator_desa' => 'Halo <strong>Operator Desa</strong>! Saya siap bantu cek kondisi desa Anda, antrean verifikasi laporan, okupansi posko, atau SOP eskalasi ke Pusdalops.',
        'admin_bpbd' => 'Halo <strong>Admin BPBD</strong>! Tanyakan ringkasan desa Siaga/Awas, kecamatan hujan lebat, antrean verifikasi kabupaten, atau data resmi BMKG/ML.',
        'warga' => 'Halo! Saya <strong>Asisten Siaga BPBD Sambas</strong>. Tanyakan kondisi banjir di desa Anda, posko terdekat, cara melapor, atau langkah penyelamatan keluarga.',
        default => 'Halo! Saya <strong>Asisten Siaga BPBD Sambas</strong>. Tanyakan seputar <strong>cuaca &amp; status desa</strong>, <strong>banjir kiriman DAS</strong>, <strong>posko evakuasi resmi</strong>, atau <strong>panduan keselamatan warga</strong>.',
    };

    $assistantQuickChips = match ($assistantRole) {
        'operator_desa' => [
            ['label' => 'Status desa & antrean?', 'q' => 'Bagaimana status desa saya dan antrean verifikasi saat ini?'],
            ['label' => 'SOP eskalasi air >60 cm', 'q' => 'Bagaimana SOP eskalasi ke Pusdalops jika tinggi air lebih dari 60 cm?'],
            ['label' => 'Cek posko desa saya', 'q' => 'Bagaimana kondisi posko evakuasi di desa saya saat ini?'],
            ['label' => 'Ambang hujan & kiriman DAS', 'q' => 'Apa ambang hujan Renkon dan potensi banjir kiriman DAS?'],
        ],
        'admin_bpbd' => [
            ['label' => 'Desa Siaga/Awas sekarang?', 'q' => 'Desa mana saja yang berstatus Siaga atau Awas saat ini?'],
            ['label' => 'Kecamatan hujan lebat?', 'q' => 'Kecamatan mana yang sedang hujan lebat sekarang?'],
            ['label' => 'Antrean laporan & BMKG', 'q' => 'Berapa antrean laporan menunggu verifikasi dan status sinkronisasi BMKG?'],
            ['label' => 'Validasi ML & data Paloh', 'q' => 'Jelaskan validasi model random forest dan data PosMet Paloh'],
        ],
        'warga' => [
            ['label' => 'Kecamatan hujan lebat?', 'q' => 'Kecamatan mana yang sedang hujan lebat sekarang?'],
            ['label' => 'Laporan banjir terbaru?', 'q' => 'Desa mana yang ada laporan banjir terverifikasi terbaru?'],
            ['label' => 'Posko Tebas & Sejangkung', 'q' => 'Posko resmi BPBD di Tebas & Sejangkung'],
            ['label' => 'Tas Siaga & aturan air naik', 'q' => 'Apa isi Tas Siaga dan aturan Para-Para saat air naik?'],
        ],
        default => [
            ['label' => 'Kecamatan hujan lebat?', 'q' => 'Kecamatan mana yang sedang hujan lebat sekarang?'],
            ['label' => 'Ambang hujan Waspada–Awas?', 'q' => 'Ambang hujan Waspada, Siaga, Awas?'],
            ['label' => 'Posko Tebas & Sejangkung', 'q' => 'Posko resmi BPBD di Tebas & Sejangkung'],
            ['label' => 'Evakuasi lansia & disabilitas', 'q' => 'Panduan evakuasi lansia, anak, dan disabilitas saat banjir'],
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
            class="@auth md:hidden @endauth fixed bottom-20 right-3.5 md:bottom-5 md:right-5 z-50 inline-flex items-center gap-2 px-3.5 py-2.5 md:px-4 md:py-3 rounded-full bg-gradient-to-r {{ $assistantTheme['grad'] }} text-white shadow-[0_12px_28px_-6px_rgba(15,23,42,0.4)] border border-white/20 transition-all duration-200 hover:scale-[1.03] active:scale-95 cursor-pointer">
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
         aria-modal="true"
         aria-label="Asisten Siaga BPBD Kabupaten Sambas"
         tabindex="-1"
         class="fixed inset-x-0 bottom-0 sm:inset-auto sm:bottom-20 sm:right-5 z-[65] w-full sm:w-[400px] h-[82dvh] sm:h-[550px] max-h-[82dvh] sm:max-h-[min(78vh,calc(100dvh-6rem))] hidden flex-col bg-white border border-slate-200/90 rounded-t-3xl sm:rounded-3xl shadow-[0_24px_56px_-12px_rgba(15,23,42,0.34)] overflow-hidden focus:outline-none">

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
                        <p class="text-[10px] text-white/75 font-medium truncate mt-0.5">{{ $assistantSubtitle }}</p>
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
                {{ $assistantDefaultContextLabel }}
            </span>
        </div>

        <!-- Area Percakapan Scrollable -->
        <div id="bpbd-assistant-messages"
             aria-live="polite"
             aria-relevant="additions"
             class="flex-1 overflow-y-auto px-3.5 py-3.5 space-y-3 bg-slate-50/75 min-h-0">
            <!-- Bubble Sambutan Awal -->
            <div class="flex items-start">
                <div class="max-w-[92%] bg-white border border-slate-200/90 rounded-2xl rounded-tl-sm px-3.5 py-2.5 shadow-2xs space-y-1.5">
                    <p class="text-xs text-slate-800 leading-relaxed">
                        {!! $assistantWelcomeHtml !!}
                    </p>
                </div>
            </div>

            <!-- Pilihan Pertanyaan Cepat Adaptif per Role -->
            <div id="bpbd-assistant-quick-chips" class="space-y-1.5">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Pertanyaan Cepat</p>
                <div class="flex flex-wrap gap-1.5">
                    @foreach($assistantQuickChips as $chip)
                        <button type="button"
                                onclick="openBpbdAssistant(@js($chip['q']))"
                                class="text-left px-3 py-1.5 rounded-xl bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 text-[11px] font-semibold shadow-2xs transition-colors cursor-pointer">
                            {{ $chip['label'] }}
                        </button>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Indikator Mengetik -->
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
    const storageKey = @json($assistantStorageKey);
    const defaultContextLabel = @json($assistantDefaultContextLabel);
    const userBubbleCls = @json($assistantTheme['userBubble']);
    const badgeSoftCls = @json($assistantTheme['accentSoft']);

    let isSubmitting = false;
    let activeRequestController = null;
    let requestSeq = 0;
    let initialMessagesHtml = '';
    let chatHistory = [];
    let storedMessages = [];
    let lastVillageId = null;
    let lastDistrictId = null;

    const ALLOWED_EXTERNAL_HOSTS = new Set([
        'www.google.com',
        'maps.google.com',
        'google.com',
        'wa.me',
        'api.whatsapp.com',
        'bmkg.go.id',
        'www.bmkg.go.id',
        window.location.hostname.toLowerCase(),
    ]);

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function isSafeActionUrl(url) {
        const trimmed = String(url ?? '').trim();
        if (!trimmed) return false;
        if (/^tel:[0-9+\-\s()]+$/i.test(trimmed)) return true;
        if (trimmed.startsWith('/')) {
            if (trimmed.startsWith('//') || trimmed.includes('\\')) return false;
            return true;
        }
        try {
            const parsed = new URL(trimmed);
            if (parsed.protocol !== 'https:') return false;
            return ALLOWED_EXTERNAL_HOSTS.has(parsed.hostname.toLowerCase());
        } catch (e) {
            return false;
        }
    }

    function normalizeMathFormatting(str) {
        return String(str ?? '')
            .replace(/\$\$([\s\S]*?)\$\$/g, '$1')
            .replace(/\\\(([\s\S]*?)\\\)/g, '$1')
            .replace(/\\\[([\s\S]*?)\\\]/g, '$1')
            .replace(/\$([^\n$]*(?:\\[a-zA-Z%]+|[<>=≥≤±×≈≠→^_{}])[^\n$]*)\$(?!\d)/g, '$1')
            .replace(/\\(?:text|mathrm|textbf|textit)\{([^{}]*)\}/g, '$1')
            .replace(/\^\s*\{\s*\\circ\s*\}|\^\s*\\circ|\\degree(?![a-zA-Z])/g, '°')
            .replace(/\\(?:geqslant|geq|ge)(?![a-zA-Z])/g, '≥')
            .replace(/\\(?:leqslant|leq|le)(?![a-zA-Z])/g, '≤')
            .replace(/\\pm(?![a-zA-Z])/g, '±')
            .replace(/\\times(?![a-zA-Z])/g, '×')
            .replace(/\\approx(?![a-zA-Z])/g, '≈')
            .replace(/\\(?:neq|ne)(?![a-zA-Z])/g, '≠')
            .replace(/\\(?:rightarrow|to)(?![a-zA-Z])/g, '→')
            .replace(/\\%/g, '%')
            .replace(/\(\s+/g, '(')
            .replace(/\s+\)/g, ')')
            .replace(/([^\n \t])[ \t]{2,}/g, '$1 ');
    }

    function formatAnswerHtml(str) {
        const escaped = escapeHtml(normalizeMathFormatting(str));
        const codeTokens = [];
        const withCodePlaceholders = escaped.replace(/`([^`\n]+?)`/g, (_, code) => {
            const idx = codeTokens.push(
                `<code class="px-1 py-0.5 rounded bg-slate-100 text-[11px] font-mono text-slate-800">${code}</code>`
            ) - 1;
            return `\u0000CODE${idx}\u0000`;
        });

        const formatted = withCodePlaceholders
            .replace(/^([ \t]*)[\*\-]\s+/gm, '$1• ')
            .replace(/\*\*([^\n*](?:[^\n]*?[^\n*])?)\*\*/g, '<strong>$1</strong>')
            .replace(/(^|[\s(>])\*([^\s*<\n][^*\n<]*?[^\s*<\n]|[^\s*<\n])\*(?=[\s.,!?:;)<]|$)/g, '$1<em>$2</em>')
            .replace(/(^|\s)_([^_\n<]+?)_(?=\s|$|[.,!?:;])/g, '$1<em>$2</em>')
            .replace(/\b0821-4930-0028\b/g, '<a href="tel:082149300028" class="underline font-semibold text-slate-900">0821-4930-0028</a>')
            .replace(/\n/g, '<br>');

        return formatted.replace(/\u0000CODE(\d+)\u0000/g, (_, i) => codeTokens[Number(i)] || '');
    }

    function saveSessionState() {
        try {
            sessionStorage.setItem(storageKey, JSON.stringify({
                messages: storedMessages.slice(-20),
                history: chatHistory.slice(-6),
                lastVillageId: lastVillageId,
                lastDistrictId: lastDistrictId,
            }));
        } catch (e) {
            // Abaikan bila sessionStorage dibatasi browser
        }
    }

    function clearSessionState() {
        try {
            sessionStorage.removeItem(storageKey);
        } catch (e) {
            // Abaikan
        }
    }

    function rollbackLastStoredUserMessage() {
        if (storedMessages.length > 0 && storedMessages[storedMessages.length - 1]?.kind === 'user') {
            storedMessages.pop();
            saveSessionState();
        }
    }

    function loadSessionState() {
        try {
            const raw = sessionStorage.getItem(storageKey);
            if (!raw) return null;
            const parsed = JSON.parse(raw);
            if (!parsed || typeof parsed !== 'object') return null;
            return {
                messages: Array.isArray(parsed.messages) ? parsed.messages.slice(-20) : [],
                history: Array.isArray(parsed.history) ? parsed.history.slice(-6) : [],
                lastVillageId: Number.isInteger(parsed.lastVillageId) ? parsed.lastVillageId : null,
                lastDistrictId: Number.isInteger(parsed.lastDistrictId) ? parsed.lastDistrictId : null,
            };
        } catch (e) {
            return null;
        }
    }

    function resolveActiveVillageContext() {
        const namedHidden = document.querySelector('input[name="village_id"].jage-vs-hidden');
        const hiddenVillage = (namedHidden && namedHidden.value)
            ? namedHidden
            : Array.from(document.querySelectorAll('input.jage-vs-hidden')).find(el => el.value);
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
            label: defaultContextLabel,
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

    function clearFollowUpChips() {
        const box = document.getElementById('bpbd-assistant-messages');
        if (!box) return;
        box.querySelectorAll('.bpbd-assistant-followups').forEach(el => el.remove());
    }

    function appendUserBubble(text, shouldPersist = true) {
        const box = document.getElementById('bpbd-assistant-messages');
        if (!box) return;
        hideQuickChips();
        clearFollowUpChips();
        const wrap = document.createElement('div');
        wrap.className = 'flex justify-end';
        wrap.innerHTML = `<div class="max-w-[84%] px-3.5 py-2.5 rounded-2xl rounded-tr-sm ${userBubbleCls} text-xs font-medium leading-relaxed shadow-xs">${escapeHtml(text)}</div>`;
        box.appendChild(wrap);
        scrollMessagesToBottom();

        if (shouldPersist) {
            storedMessages.push({ kind: 'user', text: String(text) });
            saveSessionState();
        }
    }

    function renderActionsHtml(actions) {
        if (!Array.isArray(actions) || actions.length === 0) return '';
        const safeItems = actions.filter(a => a && a.label && isSafeActionUrl(a.url)).slice(0, 4);
        if (safeItems.length === 0) return '';

        const buttons = safeItems.map(a => {
            const targetAttr = a.external ? ' target="_blank" rel="noopener noreferrer"' : '';
            const cls = a.type === 'whatsapp'
                ? 'bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border-emerald-200'
                : a.type === 'phone'
                    ? 'bg-rose-50 hover:bg-rose-100 text-rose-800 border-rose-200'
                    : a.type === 'maps'
                        ? 'bg-sky-50 hover:bg-sky-100 text-sky-800 border-sky-200'
                        : 'bg-slate-100 hover:bg-slate-200 text-slate-800 border-slate-200';

            return `<a href="${escapeHtml(String(a.url).trim())}"${targetAttr} class="inline-flex items-center gap-1 max-w-full break-words leading-snug px-2.5 py-1 rounded-xl border text-[10.5px] font-bold transition-colors ${cls}">${escapeHtml(a.label)}</a>`;
        }).join('');

        return `<div class="flex flex-wrap gap-1.5 pt-1">${buttons}</div>`;
    }

    function appendAssistantBubble(data, options = {}) {
        const box = document.getElementById('bpbd-assistant-messages');
        if (!box) return;

        const shouldPersist = options.persist !== false;
        const showFollowUps = options.showFollowUps !== false;
        clearFollowUpChips();

        const locationsText = Array.isArray(data?.matched_locations) && data.matched_locations.length > 0
            ? data.matched_locations.join(' · ')
            : '';

        const sources = Array.isArray(data?.sources) ? data.sources : [];
        const sourcesListHtml = sources.length > 0
            ? `<div class="flex flex-wrap gap-1 pt-1.5">${sources.map(s => `<span class="px-2 py-0.5 rounded-md bg-slate-100 text-[9.5px] font-semibold text-slate-600">${escapeHtml(s)}</span>`).join('')}</div>`
            : '';

        let footerHtml = '';
        if (sources.length > 0) {
            footerHtml = `
                <details class="pt-1.5 border-t border-slate-100 text-[10px] text-slate-500 group">
                    <summary class="flex items-center justify-between gap-2 cursor-pointer select-none list-none hover:text-slate-700">
                        ${locationsText ? `<span class="truncate text-slate-400 font-medium">${escapeHtml(locationsText)}</span>` : ''}
                        <span class="font-semibold text-slate-400 shrink-0 ml-auto">Sumber (${sources.length}) &#9662;</span>
                    </summary>
                    ${sourcesListHtml}
                </details>
            `;
        } else if (locationsText) {
            footerHtml = `<div class="pt-1.5 border-t border-slate-100 text-[10px] text-slate-400 font-medium truncate">${escapeHtml(locationsText)}</div>`;
        }

        const actionsHtml = renderActionsHtml(data?.actions);

        const row = document.createElement('div');
        row.className = 'flex items-start';
        row.innerHTML = `
            <div class="max-w-[92%] bg-white border border-slate-200/90 rounded-2xl rounded-tl-sm px-3.5 py-2.5 shadow-2xs space-y-2">
                <div class="text-xs text-slate-800 leading-relaxed break-words">${formatAnswerHtml(data?.answer || 'Tidak ada respons.')}</div>
                ${actionsHtml}
                ${footerHtml}
            </div>
        `;
        box.appendChild(row);

        if (showFollowUps && Array.isArray(data?.suggested_questions) && data.suggested_questions.length > 0) {
            const followWrap = document.createElement('div');
            followWrap.className = 'bpbd-assistant-followups flex flex-wrap gap-1.5';
            data.suggested_questions.slice(0, 3).forEach(sq => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = `text-left px-2.5 py-1 rounded-xl border text-[10.5px] font-semibold transition-colors cursor-pointer hover:opacity-90 ${badgeSoftCls}`;
                btn.textContent = sq;
                btn.addEventListener('click', () => submitQuestion(sq));
                followWrap.appendChild(btn);
            });
            box.appendChild(followWrap);
        }

        scrollMessagesToBottom();

        if (shouldPersist) {
            storedMessages.push({ kind: 'assistant', data: data });
            saveSessionState();
        }
    }

    function appendErrorBubble(message, shouldPersist = false) {
        const box = document.getElementById('bpbd-assistant-messages');
        if (!box) return;
        const card = document.createElement('div');
        card.className = 'max-w-[92%] bg-rose-50 border border-rose-200 rounded-2xl px-3.5 py-2.5 text-xs text-rose-800 leading-relaxed';
        card.textContent = message;
        box.appendChild(card);
        scrollMessagesToBottom();

        if (shouldPersist) {
            storedMessages.push({ kind: 'error', text: String(message) });
            saveSessionState();
        }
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

    function positionAssistantPanel() {
        const panel = document.getElementById('bpbd-assistant-panel');
        if (!panel) return;
        if (window.innerWidth >= 768) {
            const sb = document.getElementById('main-sidebar');
            const sbRect = sb ? sb.getBoundingClientRect() : null;
            if (sb && sbRect && sbRect.width > 0) {
                panel.style.left = Math.round(sbRect.right + 12) + 'px';
                panel.style.right = 'auto';
                panel.style.bottom = '16px';
                return;
            }
        }
        panel.style.left = '';
        panel.style.right = '';
        panel.style.bottom = '';
    }
    window.repositionBpbdAssistantPanel = positionAssistantPanel;

    function setDrawerOpen(willOpen) {
        const panel = document.getElementById('bpbd-assistant-panel');
        const backdrop = document.getElementById('bpbd-assistant-backdrop');
        const toggleBtn = document.getElementById('bpbd-assistant-toggle');
        const sidebarBtn = document.getElementById('bpbd-assistant-sidebar-toggle');
        if (!panel) return;

        const wasOpen = !panel.classList.contains('hidden');
        panel.classList.toggle('hidden', !willOpen);
        panel.classList.toggle('flex', willOpen);
        if (backdrop) backdrop.classList.toggle('hidden', !willOpen);
        if (toggleBtn) {
            toggleBtn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
            toggleBtn.setAttribute('aria-label', willOpen ? 'Tutup Asisten Siaga BPBD' : 'Buka Asisten Siaga BPBD');
        }
        if (sidebarBtn) {
            sidebarBtn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
            sidebarBtn.classList.toggle('bg-[#F26513]', willOpen);
            sidebarBtn.classList.toggle('bg-[#F26513]/20', !willOpen);
        }

        if (willOpen) {
            positionAssistantPanel();
            syncContextLabel();
            scrollMessagesToBottom();
            if (window.innerWidth >= 640) {
                document.getElementById('bpbd-assistant-input')?.focus();
            } else {
                panel.focus();
            }
        } else if (wasOpen) {
            if (sidebarBtn && window.innerWidth >= 768 && sidebarBtn.offsetParent !== null) {
                sidebarBtn.focus();
            } else if (toggleBtn && toggleBtn.offsetParent !== null) {
                toggleBtn.focus();
            }
        }
    }

    async function submitQuestion(rawQuestion) {
        const question = String(rawQuestion || '').trim();
        if (question.length < 3 || isSubmitting) return;

        const mySeq = ++requestSeq;
        if (activeRequestController) {
            activeRequestController.abort();
        }
        activeRequestController = typeof AbortController !== 'undefined' ? new AbortController() : null;

        const historySnapshot = chatHistory.slice(-6);
        const lastVillageSnapshot = lastVillageId;
        const lastDistrictSnapshot = lastDistrictId;

        appendUserBubble(question, true);
        setLoading(true);

        const ctx = resolveActiveVillageContext();
        syncContextLabel();
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

        try {
            const res = await fetch(endpointUrl, {
                method: 'POST',
                signal: activeRequestController ? activeRequestController.signal : undefined,
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    question: question,
                    village_id: ctx.villageId,
                    last_village_id: lastVillageSnapshot,
                    last_district_id: lastDistrictSnapshot,
                    history: historySnapshot,
                }),
            });

            if (mySeq !== requestSeq) return;

            if (res.status === 429) {
                rollbackLastStoredUserMessage();
                appendErrorBubble('Terlalu banyak permintaan dalam 1 menit. Tunggu sebentar ya sebelum bertanya lagi.');
                return;
            }

            if (res.status === 419) {
                rollbackLastStoredUserMessage();
                appendErrorBubble('Sesi halaman kedaluwarsa. Muat ulang halaman lalu coba kembali.');
                return;
            }

            const payload = await res.json().catch(() => null);
            if (mySeq !== requestSeq) return;

            if (!res.ok || !payload || typeof payload !== 'object') {
                rollbackLastStoredUserMessage();
                const msg = payload?.errors?.question?.[0] || payload?.message || 'Gagal memproses pertanyaan ke Asisten BPBD.';
                appendErrorBubble(msg);
                return;
            }

            if (Object.prototype.hasOwnProperty.call(payload, 'resolved_village_id')) {
                lastVillageId = Number.isInteger(payload.resolved_village_id) ? payload.resolved_village_id : null;
            } else if (ctx.villageId) {
                lastVillageId = ctx.villageId;
            }

            if (Object.prototype.hasOwnProperty.call(payload, 'resolved_district_id')) {
                lastDistrictId = Number.isInteger(payload.resolved_district_id) ? payload.resolved_district_id : null;
            }

            const conciseAnswer = String(payload?.answer || '').slice(0, 380);
            chatHistory.push({ role: 'user', text: question.slice(0, 380) });
            if (conciseAnswer !== '') {
                chatHistory.push({ role: 'assistant', text: conciseAnswer });
            }
            chatHistory = chatHistory.slice(-6);

            appendAssistantBubble(payload, { persist: true, showFollowUps: true });
        } catch (err) {
            if (mySeq !== requestSeq || err?.name === 'AbortError') return;
            rollbackLastStoredUserMessage();
            appendErrorBubble('Koneksi terputus saat menghubungi Asisten Siaga BPBD. Untuk darurat hubungi Pusdalops 0821-4930-0028.');
        } finally {
            if (mySeq === requestSeq) {
                activeRequestController = null;
                setLoading(false);
                if (window.innerWidth >= 640) {
                    document.getElementById('bpbd-assistant-input')?.focus();
                }
            }
        }
    }

    window.toggleBpbdAssistant = function () {
        const panel = document.getElementById('bpbd-assistant-panel');
        if (!panel) return;
        setDrawerOpen(panel.classList.contains('hidden'));
    };

    window.resetBpbdAssistantChat = function () {
        requestSeq++;
        if (activeRequestController) {
            activeRequestController.abort();
            activeRequestController = null;
        }
        setLoading(false);

        const box = document.getElementById('bpbd-assistant-messages');
        chatHistory = [];
        storedMessages = [];
        lastVillageId = null;
        lastDistrictId = null;
        clearSessionState();
        if (box && initialMessagesHtml) {
            box.innerHTML = initialMessagesHtml;
            scrollMessagesToBottom();
        }
        syncContextLabel();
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

        const restored = loadSessionState();
        if (restored && restored.messages.length > 0) {
            chatHistory = restored.history;
            storedMessages = restored.messages;
            lastVillageId = restored.lastVillageId;
            lastDistrictId = restored.lastDistrictId;
            hideQuickChips();
            restored.messages.forEach((entry, idx) => {
                const isLast = idx === restored.messages.length - 1;
                if (entry.kind === 'user' && entry.text) {
                    appendUserBubble(entry.text, false);
                } else if (entry.kind === 'assistant' && entry.data) {
                    appendAssistantBubble(entry.data, { persist: false, showFollowUps: isLast });
                } else if (entry.kind === 'error' && entry.text) {
                    appendErrorBubble(entry.text, false);
                }
            });
        }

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

        document.addEventListener('change', function (e) {
            const target = e.target;
            if (target && target.matches && target.matches('input.jage-vs-hidden, select[name="village_id"], #village-select')) {
                syncContextLabel();
            }
        });

        document.addEventListener('click', function (e) {
            if (e.target && e.target.closest && e.target.closest('.jage-vs-clear')) {
                setTimeout(syncContextLabel, 0);
            }
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                const panel = document.getElementById('bpbd-assistant-panel');
                if (panel && !panel.classList.contains('hidden')) {
                    setDrawerOpen(false);
                }
            }
        });

        window.addEventListener('resize', () => {
            const p = document.getElementById('bpbd-assistant-panel');
            if (p && !p.classList.contains('hidden')) positionAssistantPanel();
        });
    });
})();
</script>
