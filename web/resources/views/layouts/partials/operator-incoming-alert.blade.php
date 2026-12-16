        @if(auth()->user()->isOperatorDesa())
            <!-- Toast Pop-Up Notifikasi Laporan Baru Khusus Operator Desa -->
            <div id="operator-new-report-toast"
                 class="hidden fixed top-4 right-4 z-[95] w-[calc(100vw-2rem)] max-w-sm bg-white border border-[#FDBA74]/80 rounded-2xl shadow-2xl p-4 space-y-2.5 animate-fade-in"
                 role="alert">
                <div class="flex items-start justify-between gap-2">
                    <div class="flex items-start gap-2.5 min-w-0">
                        <div class="w-9 h-9 rounded-xl bg-[#FFF3E8] text-[#EA580C] border border-[#FDBA74]/60 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-extrabold text-[#162A45]">Laporan Banjir Baru Masuk!</p>
                            <p id="operator-toast-meta" class="text-[11px] text-[#5A6B82] mt-0.5 leading-snug">-</p>
                        </div>
                    </div>
                    <button type="button"
                            onclick="document.getElementById('operator-new-report-toast')?.classList.add('hidden')"
                            class="text-slate-400 hover:text-slate-700 font-bold text-xs cursor-pointer shrink-0"
                            aria-label="Tutup notifikasi">✕</button>
                </div>
                <div class="flex items-center justify-end gap-2">
                    <button type="button"
                            onclick="document.getElementById('operator-new-report-toast')?.classList.add('hidden')"
                            class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-bold transition cursor-pointer">
                        Nanti
                    </button>
                    <a id="operator-toast-link"
                       href="{{ route('desa.verifikasi') }}"
                       class="px-3.5 py-1.5 rounded-xl bg-[#F26513] hover:bg-[#D9530A] text-white text-[11px] font-extrabold transition shadow-xs">
                        Periksa Sekarang →
                    </a>
                </div>
            </div>

            <script>
            (function () {
                const PREF_KEY = 'jagesambas_operator_alerts_enabled';
                const SEEN_KEY = 'jagesambas_operator_last_pending_id_{{ (int) (auth()->user()->village_id ?? 0) }}';
                const POLL_URL = "{{ route('desa.pending-alerts') }}";

                function isAlertEnabled() {
                    const v = localStorage.getItem(PREF_KEY);
                    return v === null ? true : v === '1';
                }

                function renderToggleUi() {
                    const enabled = isAlertEnabled();
                    const btn = document.getElementById('btn-operator-alert-toggle');
                    const lbl = document.getElementById('operator-alert-toggle-label');
                    if (lbl) lbl.textContent = enabled ? 'Notifikasi Masuk: Aktif' : 'Notifikasi Masuk: Nonaktif';
                    if (btn) {
                        btn.classList.toggle('bg-[#FFF3E8]', enabled);
                        btn.classList.toggle('border-[#FDBA74]', enabled);
                        btn.classList.toggle('text-[#EA580C]', enabled);
                        btn.classList.toggle('bg-slate-50', !enabled);
                        btn.classList.toggle('border-slate-200', !enabled);
                        btn.classList.toggle('text-slate-500', !enabled);
                    }
                }

                function playGentleBeep() {
                    try {
                        const AudioCtx = window.AudioContext || window.webkitAudioContext;
                        if (!AudioCtx) return;
                        const ctx = new AudioCtx();
                        const osc = ctx.createOscillator();
                        const gain = ctx.createGain();
                        osc.type = 'sine';
                        osc.frequency.setValueAtTime(784, ctx.currentTime);
                        gain.gain.setValueAtTime(0.08, ctx.currentTime);
                        gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.35);
                        osc.connect(gain);
                        gain.connect(ctx.destination);
                        osc.start();
                        osc.stop(ctx.currentTime + 0.36);
                    } catch (_) {}
                }

                function updatePendingBadges(count) {
                    const txt = count > 99 ? '99+' : String(count);
                    ['operator-pending-badge-icon', 'operator-pending-badge-text', 'operator-pending-badge-mobile'].forEach((id) => {
                        const el = document.getElementById(id);
                        if (!el) return;
                        el.textContent = txt;
                        el.classList.toggle('hidden', count <= 0);
                    });
                }

                function showIncomingToast(latest) {
                    const toast = document.getElementById('operator-new-report-toast');
                    const meta = document.getElementById('operator-toast-meta');
                    const link = document.getElementById('operator-toast-link');
                    if (!toast || !latest) return;
                    if (meta) {
                        meta.textContent = `${latest.report_code} · ${latest.water_level_label} dari ${latest.reporter_name} (${latest.created_at_wib})`;
                    }
                    if (link && latest.verify_url) link.href = latest.verify_url;
                    toast.classList.remove('hidden');
                    playGentleBeep();

                    if ('Notification' in window && Notification.permission === 'granted') {
                        try {
                            new Notification('Laporan Banjir Baru Masuk — JageSambas', {
                                body: `${latest.report_code} (${latest.water_level_label}) oleh ${latest.reporter_name}`,
                            });
                        } catch (_) {}
                    }
                }

                window.toggleOperatorAlertPreference = function () {
                    const next = !isAlertEnabled();
                    localStorage.setItem(PREF_KEY, next ? '1' : '0');
                    if (next && 'Notification' in window && Notification.permission === 'default') {
                        Notification.requestPermission().catch(() => {});
                    }
                    renderToggleUi();
                };

                let initialized = false;
                async function pollPendingAlerts() {
                    if (document.hidden) return;
                    try {
                        const res = await fetch(POLL_URL, { headers: { 'Accept': 'application/json' } });
                        if (!res.ok) return;
                        const data = await res.json();
                        updatePendingBadges(Number(data.pending_count || 0));

                        const latest = data.latest_pending;
                        if (latest && latest.id) {
                            const lastSeen = Number(sessionStorage.getItem(SEEN_KEY) || 0);
                            if (!initialized && lastSeen === 0) {
                                sessionStorage.setItem(SEEN_KEY, String(latest.id));
                            } else if (Number(latest.id) > lastSeen) {
                                sessionStorage.setItem(SEEN_KEY, String(latest.id));
                                if (isAlertEnabled()) {
                                    showIncomingToast(latest);
                                }
                            }
                        }
                        initialized = true;
                    } catch (_) {}
                }

                document.addEventListener('DOMContentLoaded', () => {
                    renderToggleUi();
                    pollPendingAlerts();
                    setInterval(pollPendingAlerts, 15000);
                });
            })();
            </script>
        @endif
