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
         data-state="closed"
         onclick="toggleBpbdAssistant()"
         class="fixed inset-0 z-[60] bg-slate-900/45 backdrop-blur-[2px] hidden sm:hidden"></div>

    <!-- Tombol Mengambang Asisten Siaga BPBD (Ikon Bulat Ringkas · Aman di Atas Bottom Nav pada Mobile) -->
    <button type="button"
            id="bpbd-assistant-toggle"
            onclick="toggleBpbdAssistant()"
            aria-expanded="false"
            aria-controls="bpbd-assistant-panel"
            aria-label="Buka Asisten Siaga BPBD"
            title="Asisten BPBD"
            class="@auth md:hidden @endauth fixed bottom-20 right-3.5 md:bottom-4 md:right-4 z-50 w-12 h-12 rounded-full inline-flex items-center justify-center bg-gradient-to-r {{ $assistantTheme['grad'] }} text-white shadow-[0_12px_28px_-6px_rgba(15,23,42,0.4)] border border-white/20 transition-all duration-200 hover:scale-105 active:scale-95 cursor-pointer">
        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
        </svg>
        <span class="absolute top-2 right-2 flex h-2.5 w-2.5">
            <span class="animate-ping absolute inline-flex h-full w-full rounded-full {{ $assistantTheme['dot'] }} opacity-75"></span>
            <span class="relative inline-flex rounded-full h-2.5 w-2.5 {{ $assistantTheme['dot'] }} ring-2 ring-[#162A45]"></span>
        </span>
    </button>

    <!-- Panel Chat Asisten Siaga BPBD (Bottom Sheet di Mobile, Floating Card Rapi di Desktop) -->
    <div id="bpbd-assistant-panel"
         role="dialog"
         aria-modal="true"
         aria-hidden="true"
         data-state="closed"
         aria-label="Asisten Siaga BPBD Kabupaten Sambas"
         tabindex="-1"
         class="fixed inset-x-0 bottom-0 sm:inset-auto sm:bottom-20 sm:right-5 z-[65] w-full sm:w-[400px] h-[82dvh] sm:h-[550px] max-h-[82dvh] sm:max-h-[min(78vh,calc(100dvh-6rem))] hidden flex-col bg-white border border-slate-200/90 rounded-t-3xl sm:rounded-3xl shadow-[0_24px_56px_-12px_rgba(15,23,42,0.34)] overflow-hidden focus:outline-none">

        <!-- Header Panel -->
        <div id="bpbd-assistant-header" class="bg-gradient-to-r {{ $assistantTheme['grad'] }} text-white px-4 pt-2.5 pb-3 sm:py-3 shrink-0 touch-none select-none">
            <!-- Handle kecil khusus mobile (geser ke bawah untuk menutup) -->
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
                            id="bpbd-assistant-expand"
                            onclick="toggleBpbdAssistantExpand()"
                            aria-pressed="false"
                            title="Perlebar panel"
                            aria-label="Perlebar panel"
                            class="hidden sm:flex w-8 h-8 rounded-full bg-white/12 hover:bg-white/22 text-white/90 hover:text-white items-center justify-center transition-colors cursor-pointer">
                        <svg id="bpbd-assistant-expand-icon" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"/>
                        </svg>
                    </button>
                    <button type="button"
                            onclick="resetBpbdAssistantChat()"
                            title="Mulai ulang percakapan"
                            aria-label="Mulai ulang percakapan"
                            class="w-10 h-10 sm:w-8 sm:h-8 rounded-full bg-white/12 hover:bg-white/22 text-white/90 hover:text-white flex items-center justify-center transition-colors cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                        </svg>
                    </button>
                    <button type="button"
                            onclick="toggleBpbdAssistant()"
                            aria-label="Tutup Asisten BPBD"
                            class="w-10 h-10 sm:w-8 sm:h-8 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center text-lg font-semibold leading-none pb-0.5 transition-colors cursor-pointer">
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
                <div class="grid grid-cols-2 sm:flex sm:flex-wrap gap-1.5">
                    @foreach($assistantQuickChips as $chip)
                        <button type="button"
                                onclick="openBpbdAssistant(@js($chip['q']))"
                                class="w-full sm:w-auto text-left px-3 py-2 sm:py-1.5 rounded-xl bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 text-[11px] font-semibold leading-snug shadow-2xs transition-colors cursor-pointer">
                            {{ $chip['label'] }}
                        </button>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Form Input Pesan -->
        <div class="px-3.5 pt-2.5 pb-3 sm:pb-3 bg-white border-t border-slate-200/90 space-y-1.5 shrink-0" style="padding-bottom: max(0.75rem, env(safe-area-inset-bottom));">
            <form id="bpbd-assistant-form" class="flex items-end gap-2 rounded-2xl bg-slate-100/90 border border-slate-200/90 pl-3.5 pr-1.5 py-1.5 transition-all focus-within:bg-white focus-within:ring-2 {{ $assistantTheme['ring'] }}">
                <textarea id="bpbd-assistant-input"
                          rows="1"
                          maxlength="400"
                          required
                          autocomplete="off"
                          enterkeyhint="send"
                          placeholder="Tanya soal banjir atau posko di Sambas..."
                          class="flex-1 min-w-0 min-h-[36px] bg-transparent text-xs font-medium text-slate-800 placeholder:text-slate-400 !outline-none py-1.5 resize-none leading-snug max-h-[96px] overflow-y-auto"></textarea>
                <button type="submit"
                        id="bpbd-assistant-submit"
                        aria-label="Kirim pertanyaan"
                        class="w-9 h-9 rounded-xl {{ $assistantTheme['solid'] }} text-white flex items-center justify-center shadow-xs transition-all active:scale-95 cursor-pointer shrink-0 disabled:opacity-50">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
                    </svg>
                </button>
            </form>
            <div class="flex items-center justify-between gap-2 px-0.5">
                <p class="text-[9.5px] text-slate-400 leading-tight text-center flex-1">
                    Referensi KRB &amp; Renkon BPBD Sambas · Status resmi tetap kewenangan BPBD
                </p>
                <span id="bpbd-assistant-char-count" class="hidden text-[9.5px] font-semibold text-slate-400 tabular-nums shrink-0"></span>
            </div>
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
    let isExpanded = false;
    let closeTimer = null;
    let savedBodyOverflow = null;

    function prefersReducedMotion() {
        return !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
    }

    function formatCurrentTime() {
        const now = new Date();
        return String(now.getHours()).padStart(2, '0') + ':' + String(now.getMinutes()).padStart(2, '0');
    }

    async function copyTextToClipboard(text) {
        const str = String(text ?? '');
        if (!str) return false;
        try {
            if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
                await navigator.clipboard.writeText(str);
                return true;
            }
        } catch (e) {
            // Fallback ke execCommand
        }
        try {
            const ta = document.createElement('textarea');
            ta.value = str;
            ta.setAttribute('readonly', '');
            ta.style.position = 'fixed';
            ta.style.opacity = '0';
            ta.style.pointerEvents = 'none';
            document.body.appendChild(ta);
            ta.select();
            const ok = document.execCommand('copy');
            document.body.removeChild(ta);
            return ok;
        } catch (e) {
            return false;
        }
    }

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

    function appendUserBubble(text, shouldPersist = true, ts = null) {
        const box = document.getElementById('bpbd-assistant-messages');
        if (!box) return;
        hideQuickChips();
        clearFollowUpChips();
        const timeLabel = ts || (shouldPersist ? formatCurrentTime() : '');
        const timeHtml = timeLabel
            ? `<span class="block text-[9.5px] opacity-70 text-right mt-1 tabular-nums">${escapeHtml(timeLabel)}</span>`
            : '';
        const wrap = document.createElement('div');
        wrap.className = 'flex justify-end';
        wrap.innerHTML = `<div class="max-w-[84%] px-3.5 py-2.5 rounded-2xl rounded-tr-sm ${userBubbleCls} text-xs font-medium leading-relaxed shadow-xs break-words whitespace-pre-wrap">${escapeHtml(text)}${timeHtml}</div>`;
        box.appendChild(wrap);
        scrollMessagesToBottom();

        if (shouldPersist) {
            storedMessages.push({ kind: 'user', text: String(text), ts: timeLabel });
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
        const timeLabel = options.ts || (shouldPersist ? formatCurrentTime() : '');
        clearFollowUpChips();
        removeTypingBubble();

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
        const plainAnswer = normalizeMathFormatting(data?.answer || 'Tidak ada respons.');

        const metaRowHtml = `
            <div class="flex items-center justify-between gap-2 pt-0.5">
                <span class="text-[9.5px] text-slate-400 tabular-nums">${timeLabel ? escapeHtml(timeLabel) : ''}</span>
                <button type="button"
                        class="bpbd-copy-btn inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md text-[10px] font-semibold text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition-all opacity-100 sm:opacity-0 sm:group-hover/bubble:opacity-100 focus:opacity-100 cursor-pointer"
                        aria-label="Salin jawaban"
                        title="Salin jawaban">
                    <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                    </svg>
                    <span class="bpbd-copy-label">Salin</span>
                </button>
            </div>
        `;

        const row = document.createElement('div');
        row.className = 'flex items-start';
        row.innerHTML = `
            <div class="group/bubble max-w-[92%] bg-white border border-slate-200/90 rounded-2xl rounded-tl-sm px-3.5 py-2.5 shadow-2xs space-y-2">
                <div class="text-xs text-slate-800 leading-relaxed break-words">${formatAnswerHtml(data?.answer || 'Tidak ada respons.')}</div>
                ${actionsHtml}
                ${footerHtml}
                ${metaRowHtml}
            </div>
        `;

        const copyBtn = row.querySelector('.bpbd-copy-btn');
        if (copyBtn) {
            let copyResetTimer = null;
            copyBtn.addEventListener('click', async () => {
                const ok = await copyTextToClipboard(plainAnswer);
                if (!ok) return;
                const labelEl = copyBtn.querySelector('.bpbd-copy-label');
                const iconEl = copyBtn.querySelector('svg');
                if (labelEl) labelEl.textContent = 'Tersalin';
                if (iconEl) {
                    iconEl.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>';
                }
                copyBtn.classList.add('text-emerald-600');
                clearTimeout(copyResetTimer);
                copyResetTimer = setTimeout(() => {
                    if (labelEl) labelEl.textContent = 'Salin';
                    if (iconEl) {
                        iconEl.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/>';
                    }
                    copyBtn.classList.remove('text-emerald-600');
                }, 1500);
            });
        }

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
            storedMessages.push({ kind: 'assistant', data: data, ts: timeLabel });
            saveSessionState();
        }
    }

    function appendErrorBubble(message, shouldPersist = false) {
        const box = document.getElementById('bpbd-assistant-messages');
        if (!box) return;
        removeTypingBubble();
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

    function showTypingBubble() {
        const box = document.getElementById('bpbd-assistant-messages');
        if (!box) return;
        removeTypingBubble();
        const row = document.createElement('div');
        row.id = 'bpbd-assistant-typing-bubble';
        row.className = 'flex items-start';
        row.setAttribute('aria-label', 'Asisten BPBD sedang menyiapkan jawaban');
        row.innerHTML = `
            <div class="inline-flex items-center gap-1.5 bg-white border border-slate-200/90 rounded-2xl rounded-tl-sm px-3.5 py-2.5 shadow-2xs">
                <span class="bpbd-typing-dot w-1.5 h-1.5 rounded-full bg-slate-400" style="animation-delay:0ms;"></span>
                <span class="bpbd-typing-dot w-1.5 h-1.5 rounded-full bg-slate-400" style="animation-delay:150ms;"></span>
                <span class="bpbd-typing-dot w-1.5 h-1.5 rounded-full bg-slate-400" style="animation-delay:300ms;"></span>
            </div>
        `;
        box.appendChild(row);
        scrollMessagesToBottom();
    }

    function removeTypingBubble() {
        const existing = document.getElementById('bpbd-assistant-typing-bubble');
        if (existing) existing.remove();
    }

    function setLoading(loading) {
        isSubmitting = loading;
        const submitBtn = document.getElementById('bpbd-assistant-submit');
        const inputEl = document.getElementById('bpbd-assistant-input');
        if (loading) {
            showTypingBubble();
        } else {
            removeTypingBubble();
        }
        if (submitBtn) submitBtn.disabled = loading;
        if (inputEl) inputEl.disabled = loading;
    }

    function syncBodyScrollLock(isOpen) {
        if (isOpen && window.innerWidth < 640) {
            if (savedBodyOverflow === null) {
                savedBodyOverflow = document.body.style.overflow || '';
                document.body.style.overflow = 'hidden';
            }
        } else if (savedBodyOverflow !== null) {
            document.body.style.overflow = savedBodyOverflow;
            savedBodyOverflow = null;
        }
    }

    function syncVisualViewportHeight() {
        const panel = document.getElementById('bpbd-assistant-panel');
        if (!panel) return;
        const isOpen = panel.dataset.state === 'open';
        if (!isOpen || window.innerWidth >= 640 || !window.visualViewport) {
            panel.style.removeProperty('max-height');
            return;
        }
        const vvHeight = Math.round(window.visualViewport.height);
        if (vvHeight > 180 && vvHeight < window.innerHeight - 40) {
            const safeMax = Math.max(220, vvHeight - 12);
            panel.style.setProperty('max-height', safeMax + 'px', 'important');
        } else {
            panel.style.removeProperty('max-height');
        }
    }

    function syncTextareaLayout() {
        const inputEl = document.getElementById('bpbd-assistant-input');
        const counterEl = document.getElementById('bpbd-assistant-char-count');
        if (!inputEl) return;
        inputEl.style.height = 'auto';
        inputEl.style.height = Math.min(inputEl.scrollHeight, 96) + 'px';
        if (counterEl) {
            const len = inputEl.value.length;
            if (len >= 320) {
                counterEl.textContent = len + '/400';
                counterEl.classList.remove('hidden');
                counterEl.classList.toggle('text-amber-600', len >= 380);
                counterEl.classList.toggle('text-slate-400', len < 380);
            } else {
                counterEl.classList.add('hidden');
            }
        }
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

        const wasOpen = panel.dataset.state === 'open';
        clearTimeout(closeTimer);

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
            panel.classList.remove('hidden');
            panel.classList.add('flex');
            panel.setAttribute('aria-hidden', 'false');
            panel.style.transform = '';
            if (backdrop) {
                backdrop.classList.remove('hidden');
                backdrop.style.opacity = '';
            }
            // Force reflow agar transisi CSS berjalan mulus dari state closed -> open
            void panel.offsetWidth;
            panel.dataset.state = 'open';
            if (backdrop) backdrop.dataset.state = 'open';

            syncBodyScrollLock(true);
            syncVisualViewportHeight();
            syncContextLabel();
            scrollMessagesToBottom();

            if (window.innerWidth >= 640) {
                document.getElementById('bpbd-assistant-input')?.focus();
            } else {
                panel.focus();
            }
        } else {
            panel.dataset.state = 'closed';
            panel.setAttribute('aria-hidden', 'true');
            panel.style.transform = '';
            panel.style.removeProperty('max-height');
            if (backdrop) {
                backdrop.dataset.state = 'closed';
                backdrop.style.opacity = '';
            }

            syncBodyScrollLock(false);

            const delay = prefersReducedMotion() ? 0 : 220;
            closeTimer = setTimeout(() => {
                if (panel.dataset.state === 'closed') {
                    panel.classList.add('hidden');
                    panel.classList.remove('flex');
                    if (backdrop) backdrop.classList.add('hidden');
                }
            }, delay);

            if (wasOpen) {
                if (sidebarBtn && window.innerWidth >= 768 && sidebarBtn.offsetParent !== null) {
                    sidebarBtn.focus();
                } else if (toggleBtn && toggleBtn.offsetParent !== null) {
                    toggleBtn.focus();
                }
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
        setDrawerOpen(panel.dataset.state !== 'open');
    };

    window.toggleBpbdAssistantExpand = function () {
        const panel = document.getElementById('bpbd-assistant-panel');
        const btn = document.getElementById('bpbd-assistant-expand');
        const icon = document.getElementById('bpbd-assistant-expand-icon');
        if (!panel) return;

        isExpanded = !isExpanded;
        panel.classList.toggle('sm:w-[400px]', !isExpanded);
        panel.classList.toggle('sm:w-[520px]', isExpanded);
        panel.classList.toggle('sm:h-[550px]', !isExpanded);
        panel.classList.toggle('sm:h-[min(660px,calc(100dvh-6rem))]', isExpanded);
        panel.classList.toggle('sm:max-h-[min(78vh,calc(100dvh-6rem))]', !isExpanded);
        panel.classList.toggle('sm:max-h-[calc(100dvh-6rem)]', isExpanded);

        if (btn) {
            const label = isExpanded ? 'Perkecil panel' : 'Perlebar panel';
            btn.setAttribute('aria-pressed', isExpanded ? 'true' : 'false');
            btn.setAttribute('title', label);
            btn.setAttribute('aria-label', label);
        }
        if (icon) {
            icon.innerHTML = isExpanded
                ? '<path stroke-linecap="round" stroke-linejoin="round" d="M9 9V4.5M9 9H4.5M9 9L3.75 3.75M9 15v4.5M9 15H4.5M9 15l-5.25 5.25M15 9h4.5M15 9V4.5M15 9l5.25-5.25M15 15h4.5M15 15v4.5m0-4.5l5.25 5.25"/>'
                : '<path stroke-linecap="round" stroke-linejoin="round" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"/>';
        }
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
            if (inputEl) {
                inputEl.value = '';
                syncTextareaLayout();
            }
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
                    appendUserBubble(entry.text, false, entry.ts || null);
                } else if (entry.kind === 'assistant' && entry.data) {
                    appendAssistantBubble(entry.data, { persist: false, showFollowUps: isLast, ts: entry.ts || null });
                } else if (entry.kind === 'error' && entry.text) {
                    appendErrorBubble(entry.text, false);
                }
            });
        }

        const form = document.getElementById('bpbd-assistant-form');
        const inputEl = document.getElementById('bpbd-assistant-input');
        if (form && inputEl) {
            inputEl.addEventListener('input', syncTextareaLayout);
            inputEl.addEventListener('focus', function () {
                if (window.innerWidth < 640) {
                    setTimeout(() => {
                        syncVisualViewportHeight();
                        scrollMessagesToBottom();
                    }, 120);
                }
            });
            inputEl.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) {
                    e.preventDefault();
                    if (typeof form.requestSubmit === 'function') {
                        form.requestSubmit();
                    } else {
                        form.dispatchEvent(new Event('submit', { cancelable: true }));
                    }
                }
            });

            form.addEventListener('submit', function (e) {
                e.preventDefault();
                const val = inputEl.value.trim();
                if (val.length < 3) {
                    inputEl.focus();
                    return;
                }
                inputEl.value = '';
                syncTextareaLayout();
                submitQuestion(val);
            });
        }

        // Swipe-down untuk menutup bottom sheet pada mobile (< 640px)
        const headerEl = document.getElementById('bpbd-assistant-header');
        const panelEl = document.getElementById('bpbd-assistant-panel');
        const backdropEl = document.getElementById('bpbd-assistant-backdrop');
        if (headerEl && panelEl) {
            let dragStartY = 0;
            let dragStartTime = 0;
            let dragDeltaY = 0;
            let isDragging = false;

            headerEl.addEventListener('touchstart', function (e) {
                if (window.innerWidth >= 640 || panelEl.dataset.state !== 'open') return;
                if (e.target && e.target.closest && e.target.closest('button')) return;
                if (!e.touches || e.touches.length !== 1) return;
                dragStartY = e.touches[0].clientY;
                dragStartTime = Date.now();
                dragDeltaY = 0;
                isDragging = true;
                panelEl.style.transition = 'none';
            }, { passive: true });

            headerEl.addEventListener('touchmove', function (e) {
                if (!isDragging || !e.touches || e.touches.length !== 1) return;
                const delta = e.touches[0].clientY - dragStartY;
                if (delta > 0) {
                    e.preventDefault();
                    dragDeltaY = delta;
                    panelEl.style.transform = `translateY(${delta}px)`;
                    if (backdropEl) {
                        backdropEl.style.opacity = String(Math.max(0, 1 - delta / 320));
                    }
                }
            }, { passive: false });

            function finishSwipe() {
                if (!isDragging) return;
                isDragging = false;
                panelEl.style.transition = '';
                if (backdropEl) backdropEl.style.opacity = '';
                const elapsed = Math.max(1, Date.now() - dragStartTime);
                const velocity = dragDeltaY / elapsed;
                if (dragDeltaY > 90 || (dragDeltaY > 36 && velocity > 0.5)) {
                    setDrawerOpen(false);
                } else {
                    panelEl.style.transform = '';
                }
                dragDeltaY = 0;
            }

            headerEl.addEventListener('touchend', finishSwipe, { passive: true });
            headerEl.addEventListener('touchcancel', finishSwipe, { passive: true });
        }

        if (window.visualViewport) {
            window.visualViewport.addEventListener('resize', syncVisualViewportHeight);
        }

        window.addEventListener('resize', function () {
            const panel = document.getElementById('bpbd-assistant-panel');
            const isOpen = !!(panel && panel.dataset.state === 'open');
            syncBodyScrollLock(isOpen);
            syncVisualViewportHeight();
        });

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
                if (panel && panel.dataset.state === 'open') {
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
