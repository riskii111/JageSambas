        <!-- POP-UP DROPDOWN NOTIFIKASI HEADER (SEMUA ROLE LOGIN) -->
        <div id="jage-notif-backdrop"
             onclick="closeNotifPopover()"
             class="hidden sm:hidden fixed inset-0 z-[87] bg-slate-950/45 backdrop-blur-[1px]"></div>
        <div id="jage-notif-popover"
             class="hidden no-print fixed z-[88] w-[360px] max-w-[calc(100vw-1.5rem)] bg-white border border-[#E2E8F0] rounded-2xl shadow-2xl shadow-slate-900/15 overflow-hidden"
             role="dialog"
             aria-label="Daftar Notifikasi">
            <div class="sm:hidden w-10 h-1 rounded-full bg-slate-300 mx-auto mt-2.5 mb-0.5"></div>
            <div class="px-4 py-3 bg-[#F8F9FB] border-b border-[#E5E9F0] flex items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="text-xs font-extrabold text-[#162A45]">Notifikasi</span>
                    <span id="jage-notif-pop-count" class="hidden px-2 py-0.5 rounded-full bg-[#FFF3E8] text-[#EA580C] border border-[#FDBA74]/70 text-[10px] font-bold">0 baru</span>
                </div>
                <button type="button"
                        id="jage-notif-mark-all-btn"
                        onclick="markAllNotificationsFromPopover()"
                        class="hidden text-[11px] font-bold text-[#162A45] hover:text-[#F26513] transition-colors cursor-pointer">
                    Tandai semua dibaca
                </button>
            </div>

            <div id="jage-notif-pop-list" class="max-h-[360px] overflow-y-auto divide-y divide-[#EEF2F6]">
                <div class="px-4 py-8 text-center text-xs text-[#64748B]">Memuat notifikasi...</div>
            </div>

            <div class="px-4 py-2.5 bg-[#F8F9FB] border-t border-[#E5E9F0] flex items-center justify-between gap-2">
                <a href="{{ route('notifications.index') }}"
                   class="w-full text-center text-[11.5px] font-bold text-[#162A45] hover:text-[#F26513] transition-colors inline-flex items-center justify-center gap-1">
                    <span>{{ (auth()->user()->isOperatorDesa() || auth()->user()->isAdminBpbd()) ? 'Kirim & Kelola Pusat Notifikasi' : 'Lihat Semua Riwayat Notifikasi' }}</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                    </svg>
                </a>
            </div>
        </div>

        <script>
        (function () {
            const SUMMARY_URL = "{{ route('notifications.summary') }}";
            const READ_ALL_URL = "{{ route('notifications.read-all') }}";
            let activeNotifTrigger = null;

            function escNotif(s) {
                return String(s ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;');
            }

            function syncNotificationBadges(count) {
                const txt = count > 99 ? '99+' : String(count);
                document.querySelectorAll('[data-notif-badge]').forEach((el) => {
                    el.textContent = txt;
                    el.classList.toggle('hidden', count <= 0);
                });
                document.querySelectorAll('[data-notif-link]').forEach((el) => {
                    el.title = count > 0 ? `Notifikasi (${count})` : 'Notifikasi';
                });
                const popCount = document.getElementById('jage-notif-pop-count');
                const markAllBtn = document.getElementById('jage-notif-mark-all-btn');
                if (popCount) {
                    popCount.textContent = `${count} baru`;
                    popCount.classList.toggle('hidden', count <= 0);
                }
                if (markAllBtn) {
                    markAllBtn.classList.toggle('hidden', count <= 0);
                }
            }

            function renderNotifPopoverItems(items) {
                const listEl = document.getElementById('jage-notif-pop-list');
                if (!listEl) return;
                if (!Array.isArray(items) || items.length === 0) {
                    listEl.innerHTML = `
                        <div class="px-5 py-8 text-center space-y-1.5">
                            <div class="w-9 h-9 rounded-xl bg-[#F5F7FA] border border-[#E5E9F0] text-[#94A3B8] mx-auto flex items-center justify-center">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                                </svg>
                            </div>
                            <p class="text-xs font-bold text-[#162A45]">Belum ada notifikasi</p>
                            <p class="text-[11px] text-[#64748B]">Peringatan dini dan pembaruan laporan akan muncul di sini.</p>
                        </div>
                    `;
                    return;
                }

                listEl.innerHTML = items.map((item) => {
                    const unreadBg = item.is_unread ? 'bg-[#FFF9F5] hover:bg-[#FFF3E8]/75' : 'bg-white hover:bg-[#F8F9FB]';
                    const dot = item.is_unread
                        ? '<span class="w-2 h-2 rounded-full bg-[#F26513] shrink-0 mt-1.5"></span>'
                        : '<span class="w-2 h-2 rounded-full bg-slate-200 shrink-0 mt-1.5"></span>';
                    const catClass = item.level === 'danger' || item.level === 'awas'
                        ? 'bg-red-50 text-red-700 border-red-200'
                        : (item.level === 'normal'
                            ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                            : (item.is_unread ? 'bg-[#FFF3E8] text-[#C2410C] border-[#FDBA74]/70' : 'bg-[#F5F7FA] text-[#5A6B82] border-[#E5E9F0]'));
                    return `
                        <a href="${escNotif(item.open_url)}"
                           class="block px-4 py-3 ${unreadBg} transition-colors group">
                            <div class="flex items-start gap-2.5">
                                ${dot}
                                <div class="min-w-0 flex-1 space-y-1">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded border text-[9.5px] font-bold uppercase tracking-wide ${catClass}">${escNotif(item.category_label)}</span>
                                        <span class="text-[10px] text-[#64748B] shrink-0">${escNotif(item.time_ago)}</span>
                                    </div>
                                    <p class="text-xs font-extrabold text-[#162A45] group-hover:text-[#F26513] leading-snug transition-colors">${escNotif(item.title)}</p>
                                    ${item.message ? `<p class="text-[11px] text-[#475569] leading-snug line-clamp-2">${escNotif(item.message)}</p>` : ''}
                                    <div class="flex items-center justify-between pt-0.5 text-[10px]">
                                        <span class="text-[#94A3B8]">${escNotif(item.time_wib)}</span>
                                        <span class="font-bold text-[#162A45] group-hover:text-[#F26513] inline-flex items-center gap-0.5 transition-colors">
                                            <span>${escNotif(item.target_label)}</span>
                                            <svg class="w-3 h-3 transition-transform group-hover:translate-x-0.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </a>
                    `;
                }).join('');
            }

            async function loadNotificationSummary(renderList = false) {
                try {
                    const res = await fetch(SUMMARY_URL, { headers: { 'Accept': 'application/json' }, cache: 'no-store' });
                    if (!res.ok) return;
                    const data = await res.json();
                    if (typeof data.unread_count === 'number') {
                        syncNotificationBadges(data.unread_count);
                    }
                    if (renderList && Array.isArray(data.items)) {
                        renderNotifPopoverItems(data.items);
                    }
                } catch (_) {
                    if (renderList) {
                        const listEl = document.getElementById('jage-notif-pop-list');
                        if (listEl) listEl.innerHTML = '<div class="px-4 py-6 text-center text-xs text-red-600">Gagal memuat notifikasi.</div>';
                    }
                }
            }

            function positionNotifPopover(triggerBtn) {
                const pop = document.getElementById('jage-notif-popover');
                if (!pop || !triggerBtn) return;
                if (window.innerWidth < 640) {
                    pop.style.left = '';
                    pop.style.top = '';
                    return;
                }
                const rect = triggerBtn.getBoundingClientRect();
                const popWidth = Math.min(360, window.innerWidth - 24);
                let left = rect.right - popWidth;
                if (left < 12) left = 12;
                if (left + popWidth > window.innerWidth - 12) left = window.innerWidth - popWidth - 12;
                const top = Math.min(rect.bottom + 8, window.innerHeight - 120);
                pop.style.left = `${Math.round(left)}px`;
                pop.style.top = `${Math.round(top)}px`;
            }

            window.closeNotifPopover = function() {
                const pop = document.getElementById('jage-notif-popover');
                const backdrop = document.getElementById('jage-notif-backdrop');
                if (pop) pop.classList.add('hidden');
                if (backdrop) backdrop.classList.add('hidden');
                if (activeNotifTrigger) {
                    activeNotifTrigger.setAttribute('aria-expanded', 'false');
                    activeNotifTrigger = null;
                }
            };

            window.toggleNotifPopover = function(e, triggerBtn) {
                if (e) e.stopPropagation();
                const pop = document.getElementById('jage-notif-popover');
                const backdrop = document.getElementById('jage-notif-backdrop');
                if (!pop) return;

                // Tutup dropdown profil & status siaga jika sedang terbuka
                document.querySelectorAll('.profile-menu-dropdown').forEach(m => m.classList.add('hidden'));
                document.querySelectorAll('.profile-chevron-icon').forEach(c => c.style.transform = 'rotate(0deg)');
                if (typeof window.closeVillageAlertPopovers === 'function') window.closeVillageAlertPopovers();

                const isOpen = !pop.classList.contains('hidden') && activeNotifTrigger === triggerBtn;
                if (isOpen) {
                    window.closeNotifPopover();
                    return;
                }

                activeNotifTrigger = triggerBtn;
                triggerBtn.setAttribute('aria-expanded', 'true');
                positionNotifPopover(triggerBtn);
                pop.classList.remove('hidden');
                if (backdrop) backdrop.classList.remove('hidden');
                loadNotificationSummary(true);
            };

            window.markAllNotificationsFromPopover = async function() {
                const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                try {
                    const res = await fetch(READ_ALL_URL, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrf,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                    });
                    if (res.ok) {
                        syncNotificationBadges(0);
                        await loadNotificationSummary(true);
                        if (typeof window.showJageToast === 'function') {
                            window.showJageToast('success', 'Notifikasi Dibaca', 'Semua notifikasi ditandai sudah dibaca.', 3200);
                        }
                    }
                } catch (_) {}
            };

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    window.closeNotifPopover();
                }
            });

            document.addEventListener('click', (e) => {
                const pop = document.getElementById('jage-notif-popover');
                if (!pop || pop.classList.contains('hidden')) return;
                if (!e.target.closest('#jage-notif-popover') && !e.target.closest('[data-notif-link]')) {
                    window.closeNotifPopover();
                }
            });

            window.addEventListener('resize', () => {
                if (activeNotifTrigger) positionNotifPopover(activeNotifTrigger);
            });

            document.addEventListener('DOMContentLoaded', () => {
                setInterval(() => {
                    if (!document.hidden) {
                        const pop = document.getElementById('jage-notif-popover');
                        const isPopOpen = pop && !pop.classList.contains('hidden');
                        loadNotificationSummary(isPopOpen);
                    }
                }, 30000);
            });
        })();
        </script>
