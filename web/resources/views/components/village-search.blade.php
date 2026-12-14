@php
    $inputId = $id ?? 'village-select-' . uniqid();
    $inputName = $name ?? 'village_id';
    $selectedId = $selected ?? null;
    $isRequired = $required ?? false;
    $isCompact = $compact ?? false;
    $autoSubmit = $autoSubmit ?? false;
    $allowEmpty = $allowEmpty ?? false;
    $showCode = $showCode ?? false;
    $placeholder = $placeholder ?? 'Cari desa di Kab. Sambas...';
    $theme = $theme ?? 'guest'; // guest | warga | bpbd
    $onSelectJs = $onSelect ?? null;
    $clearOnLoad = $clearOnLoad ?? ($selectedId === null || $selectedId === '');

    // Normalisasi koleksi desa dari $villages atau $districts (khusus wilayah Kab. Sambas)
    $normalizedVillages = collect();
    if (!empty($villages)) {
        foreach ($villages as $v) {
            $normalizedVillages->push([
                'id' => (int) $v->id,
                'name' => (string) $v->name,
                'district' => (string) ($v->district?->name ?? ''),
                'code_adm4' => (string) ($v->code_adm4 ?? ''),
                'lat' => $v->latitude !== null ? (float) $v->latitude : null,
                'lng' => $v->longitude !== null ? (float) $v->longitude : null,
            ]);
        }
    } elseif (!empty($districts)) {
        foreach ($districts as $d) {
            foreach ($d->villages as $v) {
                $normalizedVillages->push([
                    'id' => (int) $v->id,
                    'name' => (string) $v->name,
                    'district' => (string) $d->name,
                    'code_adm4' => (string) ($v->code_adm4 ?? ''),
                    'lat' => $v->latitude !== null ? (float) $v->latitude : null,
                    'lng' => $v->longitude !== null ? (float) $v->longitude : null,
                ]);
            }
        }
    }

    $normalizedVillages = $normalizedVillages->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values();
    $selectedObj = $selectedId !== null && $selectedId !== ''
        ? $normalizedVillages->firstWhere('id', (int) $selectedId)
        : null;

    $initialText = $selectedObj
        ? ('Desa ' . $selectedObj['name'] . ($selectedObj['district'] ? ', Kec. ' . $selectedObj['district'] : ''))
        : '';

    $themeStyles = [
        'warga' => [
            'input' => 'border-[#DCE3EC] bg-[#F8F9FB] text-[#162A45] placeholder:text-[#5A6B82]/75 hover:bg-white hover:border-[#FDBA74] focus:bg-white focus:border-[#F26513] focus:ring-[#F26513]/15',
            'icon' => 'text-[#EA580C]',
            'panel' => 'border-[#E5E9F0]',
            'header' => 'bg-[#FFF7F2] text-[#EA580C] border-[#FED7AA]/60',
            'itemHover' => 'hover:bg-[#FFF3E8]',
            'itemActive' => 'bg-[#FFF3E8]',
            'itemTitle' => 'text-[#162A45]',
            'itemSub' => 'text-[#5A6B82]',
        ],
        'bpbd' => [
            'input' => 'border-[#DCE3EC] bg-[#F8F9FB] text-[#162A45] placeholder:text-[#5A6B82]/75 hover:bg-white hover:border-[#162A45]/40 focus:bg-white focus:border-[#F26513] focus:ring-[#F26513]/15',
            'icon' => 'text-[#162A45]',
            'panel' => 'border-[#E5E9F0]',
            'header' => 'bg-[#F5F7FA] text-[#162A45] border-[#E5E9F0]',
            'itemHover' => 'hover:bg-[#FFF7F2]',
            'itemActive' => 'bg-[#FFF3E8]',
            'itemTitle' => 'text-[#162A45]',
            'itemSub' => 'text-[#5A6B82]',
        ],
        'guest' => [
            'input' => 'border-[#DCE3EC] bg-[#F8F9FB] focus:bg-white text-[#162A45] placeholder:text-[#5A6B82]/75 hover:bg-white hover:border-[#FDBA74] focus:border-[#F26513] focus:ring-[#F26513]/15',
            'icon' => 'text-[#EA580C]',
            'panel' => 'border-[#E5E9F0]',
            'header' => 'bg-[#FFF7F2] text-[#EA580C] border-[#FED7AA]/60',
            'itemHover' => 'hover:bg-[#FFF3E8]',
            'itemActive' => 'bg-[#FFF3E8]',
            'itemTitle' => 'text-[#162A45]',
            'itemSub' => 'text-[#5A6B82]',
        ],
    ][$theme] ?? [
        'input' => 'border-slate-300 bg-white text-slate-900 placeholder:text-slate-400 focus:border-sky-600 focus:ring-sky-500/25',
        'icon' => 'text-slate-400',
        'panel' => 'border-slate-200',
        'header' => 'bg-slate-50 text-slate-500 border-slate-100',
        'itemHover' => 'hover:bg-slate-100',
        'itemActive' => 'bg-sky-50',
        'itemTitle' => 'text-slate-900',
        'itemSub' => 'text-slate-500',
    ];

    $sizeClass = $isCompact
        ? 'pl-8 pr-7 py-1.5 text-xs rounded-xl'
        : ($isLarge ?? false
            ? 'pl-10 pr-9 py-2.5 text-sm rounded-2xl'
            : 'pl-9 pr-8 py-2.5 text-xs rounded-xl');
@endphp

<div class="relative jage-village-search {{ $wrapperClass ?? 'w-full' }}"
     data-vs-id="{{ $inputId }}"
     data-vs-required="{{ $isRequired ? '1' : '0' }}"
     data-vs-autosubmit="{{ $autoSubmit ? '1' : '0' }}"
     data-vs-allowempty="{{ $allowEmpty ? '1' : '0' }}"
     data-vs-showcode="{{ $showCode ? '1' : '0' }}"
     data-vs-clearonload="{{ $clearOnLoad ? '1' : '0' }}"
     data-vs-onselect="{{ $onSelectJs ?? '' }}"
     data-vs-item-hover="{{ $themeStyles['itemHover'] }}"
     data-vs-item-active="{{ $themeStyles['itemActive'] }}"
     data-vs-item-title="{{ $themeStyles['itemTitle'] }}"
     data-vs-item-sub="{{ $themeStyles['itemSub'] }}">

    @if($inputName)
        <input type="hidden"
               name="{{ $inputName }}"
               id="{{ $inputId }}"
               value="{{ $selectedObj ? $selectedObj['id'] : '' }}"
               data-lat="{{ $selectedObj['lat'] ?? '' }}"
               data-lng="{{ $selectedObj['lng'] ?? '' }}"
               data-adm4="{{ $selectedObj['code_adm4'] ?? '' }}"
               data-name="{{ $selectedObj['name'] ?? '' }}"
               data-district="{{ $selectedObj['district'] ?? '' }}"
               class="jage-vs-hidden">
    @else
        <input type="hidden"
               id="{{ $inputId }}"
               value="{{ $selectedObj ? $selectedObj['id'] : '' }}"
               data-lat="{{ $selectedObj['lat'] ?? '' }}"
               data-lng="{{ $selectedObj['lng'] ?? '' }}"
               data-adm4="{{ $selectedObj['code_adm4'] ?? '' }}"
               data-name="{{ $selectedObj['name'] ?? '' }}"
               data-district="{{ $selectedObj['district'] ?? '' }}"
               class="jage-vs-hidden">
    @endif

    <div class="relative flex items-center">
        <span class="pointer-events-none absolute {{ ($isLarge ?? false) ? 'left-3.5' : 'left-2.5' }} flex items-center {{ $themeStyles['icon'] }}">
            <svg class="{{ $isCompact ? 'w-3.5 h-3.5' : 'w-4 h-4' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
        </span>

        <input type="text"
               id="{{ $inputId }}_search"
               value="{{ $initialText }}"
               placeholder="{{ $placeholder }}"
               autocomplete="off"
               @if($isRequired) required @endif
               class="jage-vs-input w-full border font-semibold focus:ring-2 outline-none transition-all {{ $sizeClass }} {{ $themeStyles['input'] }} {{ $inputClass ?? '' }}">

        <button type="button"
                aria-label="Hapus pencarian desa"
                class="jage-vs-clear absolute {{ ($isLarge ?? false) ? 'right-2.5 p-1' : 'right-2 p-0.5' }} rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition-colors cursor-pointer {{ $initialText ? '' : 'hidden' }}">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>
    </div>

    <div class="jage-vs-dropdown hidden absolute left-0 right-0 mt-1.5 z-50 bg-white border rounded-2xl shadow-xl overflow-hidden {{ $themeStyles['panel'] }}" style="min-width: 240px;">
        <div class="px-3 py-1.5 border-b text-[10px] font-bold flex items-center justify-between {{ $themeStyles['header'] }}">
            <span>Desa di Kabupaten Sambas</span>
            <span class="jage-vs-count">{{ $normalizedVillages->count() }} desa</span>
        </div>
        <div class="jage-vs-list max-h-56 overflow-y-auto divide-y divide-slate-100/80"></div>
    </div>

    <script type="application/json" class="jage-vs-data">{!! json_encode($normalizedVillages, JSON_UNESCAPED_UNICODE) !!}</script>
</div>

@once
@push('scripts')
<script>
(function () {
    function initVillageSearch(root) {
        if (!root || root.dataset.vsInit === '1') return;
        root.dataset.vsInit = '1';

        const hidden = root.querySelector('.jage-vs-hidden');
        const input = root.querySelector('.jage-vs-input');
        const clearBtn = root.querySelector('.jage-vs-clear');
        const dropdown = root.querySelector('.jage-vs-dropdown');
        const listEl = root.querySelector('.jage-vs-list');
        const countEl = root.querySelector('.jage-vs-count');
        const dataScript = root.querySelector('.jage-vs-data');

        let villages = [];
        try {
            villages = JSON.parse(dataScript ? dataScript.textContent : '[]') || [];
        } catch (e) {
            villages = [];
        }

        const isRequired = root.dataset.vsRequired === '1';
        const autoSubmit = root.dataset.vsAutosubmit === '1';
        const allowEmpty = root.dataset.vsAllowempty === '1';
        const showCode = root.dataset.vsShowcode === '1';
        const onSelectName = root.dataset.vsOnselect || '';
        const hoverCls = root.dataset.vsItemHover || 'hover:bg-slate-100';
        const activeCls = root.dataset.vsItemActive || 'bg-sky-50';
        const titleCls = root.dataset.vsItemTitle || 'text-slate-900';
        const subCls = root.dataset.vsItemSub || 'text-slate-500';

        // 7 desa sampel utama Kab. Sambas yang ditampilkan saat kotak pencarian awal dibuka (tanpa badge/pemisah)
        const sampleAdm4Order = [
            '61.01.06.2012', // Sepantai (Sejangkung)
            '61.01.06.2011', // Semanga (Sejangkung)
            '61.01.04.2018', // Bukit Segoler (Tebas)
            '61.01.04.2016', // Batu Makjage (Tebas)
            '61.01.04.2012', // Sungai Kelambu (Tebas)
            '61.01.07.2015', // Gayung Bersambut (Selakau)
            '61.01.10.2005', // Tebuah Elok (Subah)
        ];
        const sampleNameOrder = [
            'sepantai',
            'semanga',
            'bukit segoler',
            'batu makjage',
            'sungai kelambu',
            'gayung bersambut',
            'tebuah elok',
        ];

        function sampleRank(v) {
            if (v.code_adm4) {
                const idxCode = sampleAdm4Order.indexOf(String(v.code_adm4).trim());
                if (idxCode !== -1) return idxCode;
            }
            const normName = String(v.name || '').toLowerCase().replace(/['’`]/g, '').trim();
            return sampleNameOrder.indexOf(normName);
        }

        const initialSampleVillages = villages
            .filter(v => sampleRank(v) !== -1)
            .sort((a, b) => sampleRank(a) - sampleRank(b));

        let filtered = villages.slice();
        let activeIdx = -1;

        function formatLabel(v) {
            return 'Desa ' + v.name + (v.district ? ', Kec. ' + v.district : '');
        }

        function setSelection(v, triggerChange) {
            if (v) {
                hidden.value = v.id;
                hidden.dataset.lat = v.lat !== null && v.lat !== undefined ? v.lat : '';
                hidden.dataset.lng = v.lng !== null && v.lng !== undefined ? v.lng : '';
                hidden.dataset.adm4 = v.code_adm4 || '';
                hidden.dataset.name = v.name || '';
                hidden.dataset.district = v.district || '';
                input.value = formatLabel(v);
                input.setCustomValidity('');
                if (clearBtn) clearBtn.classList.remove('hidden');
            } else {
                hidden.value = '';
                hidden.dataset.lat = '';
                hidden.dataset.lng = '';
                hidden.dataset.adm4 = '';
                hidden.dataset.name = '';
                hidden.dataset.district = '';
                input.value = '';
                if (clearBtn) clearBtn.classList.add('hidden');
            }

            if (triggerChange) {
                hidden.dispatchEvent(new Event('change', { bubbles: true }));
                if (onSelectName && typeof window[onSelectName] === 'function') {
                    window[onSelectName](v, hidden, root);
                }
                if (autoSubmit && hidden.form) {
                    hidden.form.submit();
                }
            }
        }

        function renderList(query) {
            const q = (query || '').toLowerCase().trim();
            if (!q) {
                filtered = initialSampleVillages.length > 0 ? initialSampleVillages : villages;
            } else {
                filtered = villages.filter(v => {
                    const hay = ('desa ' + v.name + ' kec ' + v.district + ' ' + v.code_adm4).toLowerCase();
                    return hay.includes(q);
                });
            }

            if (countEl) {
                countEl.textContent = (!q && initialSampleVillages.length > 0 && villages.length > initialSampleVillages.length)
                    ? (villages.length + ' desa · ketik untuk cari')
                    : (filtered.length + ' desa');
            }

            listEl.innerHTML = '';
            activeIdx = -1;

            if (allowEmpty && !q) {
                const allBtn = document.createElement('button');
                allBtn.type = 'button';
                allBtn.className = 'w-full text-left px-3 py-2 text-xs transition-colors flex items-center justify-between gap-2 cursor-pointer ' + hoverCls;
                allBtn.innerHTML = '<span class="font-bold ' + titleCls + '">Semua Desa di Kab. Sambas</span><span class="text-[10px] ' + subCls + '">Reset</span>';
                allBtn.addEventListener('mousedown', function (e) {
                    e.preventDefault();
                    dropdown.classList.add('hidden');
                    if (autoSubmit && hidden.form) {
                        setSelection(null, false);
                        window.location.href = (hidden.form.getAttribute('action') || window.location.pathname) + '?reset=1';
                        return;
                    }
                    setSelection(null, true);
                });
                listEl.appendChild(allBtn);
            }

            if (filtered.length === 0) {
                const empty = document.createElement('div');
                empty.className = 'px-3 py-4 text-center text-[11px] text-slate-400 font-medium';
                empty.textContent = 'Tidak ditemukan di daftar desa Kabupaten Sambas.';
                listEl.appendChild(empty);
                return;
            }

            const currentId = hidden.value ? parseInt(hidden.value, 10) : null;
            filtered.slice(0, 80).forEach((v, idx) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.dataset.idx = String(idx);
                const isSelected = currentId === v.id;
                btn.className = 'jage-vs-opt w-full text-left px-3 py-2 text-xs transition-colors flex items-center justify-between gap-2 cursor-pointer ' + (isSelected ? activeCls : hoverCls);

                const left = document.createElement('div');
                left.className = 'min-w-0';
                const title = document.createElement('div');
                title.className = 'font-bold truncate ' + titleCls;
                title.textContent = 'Desa ' + v.name;
                left.appendChild(title);

                if (v.district) {
                    const sub = document.createElement('div');
                    sub.className = 'text-[10px] truncate ' + subCls;
                    sub.textContent = 'Kec. ' + v.district + ', Kab. Sambas' + (showCode && v.code_adm4 ? ' · ' + v.code_adm4 : '');
                    left.appendChild(sub);
                }

                btn.appendChild(left);

                if (isSelected) {
                    const check = document.createElement('span');
                    check.className = 'text-[10px] font-black shrink-0 ' + titleCls;
                    check.textContent = '✓';
                    btn.appendChild(check);
                }

                btn.addEventListener('mousedown', function (e) {
                    e.preventDefault();
                    dropdown.classList.add('hidden');
                    setSelection(v, true);
                });

                listEl.appendChild(btn);
            });
        }

        function openDropdown() {
            renderList(hidden.value && input.value === formatLabel(villages.find(x => x.id === parseInt(hidden.value, 10)) || { name: '', district: '' }) ? '' : input.value);
            dropdown.classList.remove('hidden');
        }

        input.addEventListener('focus', function () {
            if (input.value.trim() !== '') {
                input.select();
            }
            openDropdown();
        });

        input.addEventListener('input', function () {
            const val = input.value.trim();
            if (clearBtn) clearBtn.classList.toggle('hidden', val === '');

            // Jika pengguna mengubah teks setelah memilih, kosongkan hidden value sampai memilih lagi dari daftar Sambas
            const current = villages.find(x => x.id === parseInt(hidden.value, 10));
            if (!current || formatLabel(current) !== input.value) {
                hidden.value = '';
                hidden.dataset.adm4 = '';
                if (onSelectName && typeof window[onSelectName] === 'function' && !autoSubmit) {
                    window[onSelectName](null, hidden, root, val);
                }
            }

            renderList(val);
            dropdown.classList.remove('hidden');
        });

        input.addEventListener('keydown', function (e) {
            const opts = listEl.querySelectorAll('.jage-vs-opt');
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                if (dropdown.classList.contains('hidden')) openDropdown();
                activeIdx = Math.min(opts.length - 1, activeIdx + 1);
                highlightOpt(opts);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                activeIdx = Math.max(0, activeIdx - 1);
                highlightOpt(opts);
            } else if (e.key === 'Enter') {
                if (input.value.trim() === '' && activeIdx < 0) {
                    e.preventDefault();
                    dropdown.classList.add('hidden');
                    setSelection(null, false);
                    if (allowEmpty && autoSubmit && hidden.form) {
                        window.location.href = (hidden.form.getAttribute('action') || window.location.pathname) + '?reset=1';
                    }
                    return;
                }
                if (!dropdown.classList.contains('hidden') && opts.length > 0) {
                    e.preventDefault();
                    const pick = activeIdx >= 0 ? filtered[activeIdx] : filtered[0];
                    if (pick) {
                        dropdown.classList.add('hidden');
                        setSelection(pick, true);
                    }
                }
            } else if (e.key === 'Escape') {
                dropdown.classList.add('hidden');
            }
        });

        function highlightOpt(opts) {
            opts.forEach((o, i) => {
                o.classList.toggle('ring-1', i === activeIdx);
                o.classList.toggle('ring-inset', i === activeIdx);
                o.classList.toggle('ring-sky-400', i === activeIdx);
                if (i === activeIdx) o.scrollIntoView({ block: 'nearest' });
            });
        }

        input.addEventListener('blur', function () {
            setTimeout(() => {
                dropdown.classList.add('hidden');
                // Validasi khusus untuk field wajib: harus dari daftar desa Kab. Sambas
                if (isRequired && !hidden.value) {
                    const exact = villages.find(v =>
                        v.name.toLowerCase() === input.value.trim().toLowerCase() ||
                        formatLabel(v).toLowerCase() === input.value.trim().toLowerCase()
                    );
                    if (exact) {
                        setSelection(exact, true);
                    } else if (input.value.trim() !== '') {
                        input.setCustomValidity('Pilih desa yang tersedia di Kabupaten Sambas.');
                    }
                } else {
                    input.setCustomValidity('');
                }
            }, 140);
        });

        if (clearBtn) {
            clearBtn.addEventListener('mousedown', function (e) {
                e.preventDefault();
            });
            clearBtn.addEventListener('click', function () {
                // Kosongkan input agar pengguna bisa langsung mengetik atau tekan Enter untuk reset ke seluruh Sambas
                setSelection(null, false);
                if (!autoSubmit && onSelectName && typeof window[onSelectName] === 'function') {
                    window[onSelectName](null, hidden, root, '');
                }
                input.focus();
                if (allowEmpty && autoSubmit) {
                    dropdown.classList.add('hidden');
                } else {
                    renderList('');
                    dropdown.classList.remove('hidden');
                }
            });
        }

        // Validasi saat form disubmit bila required tapi belum pilih dari daftar Kab. Sambas
        if (hidden.form) {
            hidden.form.addEventListener('submit', function (e) {
                const currentlyRequired = input.hasAttribute('required');
                if (currentlyRequired && !hidden.value) {
                    input.setCustomValidity('Pilih desa dari daftar Kabupaten Sambas.');
                    input.reportValidity();
                    e.preventDefault();
                } else {
                    input.setCustomValidity('');
                }
            });
        }

        // Pastikan kotak pencarian selalu kosong saat masuk/kembali ke halaman (termasuk bfcache browser)
        if (root.dataset.vsClearonload === '1') {
            setSelection(null, false);
        }

        // Helper eksternal bila JS halaman lain ingin set village secara terprogram
        root._setVillageById = function (id) {
            const found = villages.find(v => v.id === parseInt(id, 10));
            if (found) setSelection(found, false);
        };
    }

    function clearMarkedSearches() {
        document.querySelectorAll('.jage-village-search[data-vs-clearonload="1"]').forEach(root => {
            const input = root.querySelector('.jage-vs-input');
            const hidden = root.querySelector('.jage-vs-hidden');
            const clearBtn = root.querySelector('.jage-vs-clear');
            const dropdown = root.querySelector('.jage-vs-dropdown');
            if (input) input.value = '';
            if (hidden) hidden.value = '';
            if (clearBtn) clearBtn.classList.add('hidden');
            if (dropdown) dropdown.classList.add('hidden');
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.jage-village-search').forEach(initVillageSearch);
    });

    window.addEventListener('pageshow', function () {
        clearMarkedSearches();
    });
})();
</script>
@endpush
@endonce
