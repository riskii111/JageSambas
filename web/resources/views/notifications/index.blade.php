@extends('layouts.app')

@section('title', 'Pusat Notifikasi — JageSambas')

@section('content')
@php
    $user = auth()->user();
    $isBpbd = $user->isAdminBpbd();
    $isOp = $user->isOperatorDesa();
    $hasComposer = $isBpbd || $isOp;
    $backUrl = match (true) {
        $isBpbd => route('bpbd.dashboard'),
        $isOp => route('desa.dashboard'),
        default => route('public.map'),
    };
    $backTitle = match (true) {
        $isBpbd => 'Kembali ke Dashboard BPBD',
        $isOp => 'Kembali ke Dashboard Desa',
        default => 'Kembali ke Peta Kerawanan',
    };

    $filterTabs = [
        'all' => ['label' => 'Semua', 'count' => $counts['all'] ?? 0],
        'unread' => ['label' => 'Belum Dibaca', 'count' => $counts['unread'] ?? 0],
        'early_warning' => ['label' => 'Peringatan Dini', 'count' => $counts['early_warning'] ?? 0],
        'report' => ['label' => 'Laporan & Tindakan', 'count' => $counts['report'] ?? 0],
    ];
@endphp
<div class="space-y-4 w-full">

    <!-- 1. HEADER PUSAT NOTIFIKASI (60% PUTIH · NAVY #162A45 · ORANYE #F26513) -->
    <header class="bg-white border border-[#E5E9F0] rounded-2xl p-3 md:py-2.5 md:px-4 shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5">
        <div class="flex items-center gap-2.5 min-w-0 w-full sm:w-auto sm:flex-1">
            <a href="{{ $backUrl }}"
               title="{{ $backTitle }}"
               class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl bg-[#F8F9FB] hover:bg-[#FFF3E8] text-[#162A45] hover:text-[#EA580C] border border-[#E5E9F0] hover:border-[#FDBA74]/70 text-xs font-bold transition-colors shrink-0">
                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
                </svg>
                <span>Kembali</span>
            </a>
            <div class="w-8 h-8 rounded-xl bg-[#162A45] text-[#FDBA74] border border-[#F26513]/40 flex items-center justify-center shadow-inner shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                </svg>
            </div>
            <div class="min-w-0">
                <h1 class="text-sm md:text-base font-extrabold text-[#162A45] tracking-tight leading-tight truncate">Pusat Notifikasi</h1>
                <p class="text-[11px] text-[#5A6B82] font-medium leading-snug mt-0.5 truncate">
                    Peringatan dini otomatis, siaran resmi BPBD, dan tindak lanjut laporan warga
                </p>
            </div>
        </div>

        <div class="flex items-center justify-end gap-2 w-full sm:w-auto shrink-0">
            @if($unreadCount > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}" class="w-full sm:w-auto">
                    @csrf
                    <button type="submit" class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-[#162A45] hover:bg-[#1E3A5F] text-white text-xs font-extrabold shadow-xs transition-all cursor-pointer whitespace-nowrap">
                        <svg class="w-3.5 h-3.5 text-[#FDBA74] shrink-0" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        <span>Tandai Semua Dibaca ({{ $unreadCount }})</span>
                    </button>
                </form>
            @endif
            @include('components.profile-badge')
        </div>
    </header>

    <div class="grid grid-cols-1 {{ $hasComposer ? 'lg:grid-cols-12' : '' }} gap-4 items-start">

        <!-- 2. KOLOM INBOX NOTIFIKASI -->
        <div class="{{ $hasComposer ? 'lg:col-span-7' : 'w-full' }} bg-white border border-[#E5E9F0] rounded-3xl p-4 sm:p-5 shadow-xs space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-[#E5E9F0]/80">
                <div>
                    <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                        <h2 class="text-sm font-extrabold text-[#162A45]">Kotak Masuk Pemberitahuan</h2>
                        @if($unreadCount > 0)
                            <span class="px-2.5 py-0.5 rounded-full bg-[#FFF3E8] text-[#EA580C] border border-[#FDBA74]/70 text-[11px] font-extrabold whitespace-nowrap shrink-0">
                                {{ $unreadCount }} Belum Dibaca
                            </span>
                        @endif
                    </div>
                    <p class="text-[11px] text-[#5A6B82] mt-0.5">Klik <strong>Buka</strong> pada notifikasi untuk langsung menuju halaman terkait &amp; menandai terbaca</p>
                </div>
                @if(!empty($webPushPublicKey))
                    <div class="grid grid-cols-2 sm:flex items-center gap-2 w-full sm:w-auto">
                        <span id="push-status-pill"
                              class="px-2.5 py-1.5 sm:py-1 rounded-full text-[11px] font-extrabold border text-center {{ !empty($hasPushSubscription) ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-[#F8F9FB] text-[#5A6B82] border-[#E5E9F0]' }}">
                            {{ !empty($hasPushSubscription) ? 'Push HP/Browser Aktif' : 'Push HP Nonaktif' }}
                        </span>
                        <button type="button"
                                id="btn-toggle-push"
                                onclick="toggleWebPushSubscription()"
                                class="w-full sm:w-auto px-3 py-1.5 rounded-xl bg-[#162A45] hover:bg-[#F26513] text-white text-[11px] font-bold transition-colors cursor-pointer text-center justify-center">
                            {{ !empty($hasPushSubscription) ? 'Nonaktifkan Push' : 'Aktifkan Notif HP' }}
                        </button>
                    </div>
                @endif
            </div>

            <!-- Filter Tabs -->
            <div class="grid grid-cols-2 xl:flex xl:flex-nowrap items-center gap-1.5 text-[11px] font-bold">
                @foreach($filterTabs as $tabKey => $tab)
                    @php
                        $isActive = ($activeFilter ?? 'all') === $tabKey;
                        $activeCls = $tabKey === 'unread'
                            ? 'bg-[#F26513] text-white border-[#F26513] shadow-2xs'
                            : 'bg-[#162A45] text-white border-[#162A45] shadow-2xs';
                    @endphp
                    <a href="{{ route('notifications.index', $tabKey === 'all' ? [] : ['filter' => $tabKey]) }}"
                       class="w-full xl:flex-1 inline-flex items-center justify-between gap-1.5 px-3 py-1.5 rounded-xl border whitespace-nowrap transition-colors {{ $isActive ? $activeCls : 'bg-[#F8F9FB] text-[#5A6B82] border-[#E5E9F0] hover:bg-white hover:text-[#162A45]' }}">
                        <span>{{ $tab['label'] }}</span>
                        <span class="px-1.5 py-0.5 rounded-md text-[11px] font-extrabold font-mono-num {{ $isActive ? 'bg-white/20 text-white' : 'bg-white text-[#5A6B82] border border-[#E5E9F0]' }}">{{ $tab['count'] }}</span>
                    </a>
                @endforeach
            </div>

            <!-- Daftar Notifikasi -->
            <div class="space-y-2.5">
                @forelse($notifications as $notification)
                    @php
                        $data = is_array($notification->data) ? $notification->data : [];
                        $isUnread = $notification->read_at === null;
                        $nType = (string) ($data['type'] ?? 'system');
                        $severity = strtolower((string) ($data['severity'] ?? ($data['new_status'] ?? 'info')));

                        [$badgeLabel, $badgeCls, $accentStripe] = match (true) {
                            $severity === 'awas' => ['AWAS', 'bg-red-50 text-red-700 border-red-200', 'border-l-red-500'],
                            $severity === 'siaga' => ['SIAGA', 'bg-[#FFF3E8] text-[#EA580C] border-[#FDBA74]', 'border-l-[#F26513]'],
                            $severity === 'waspada' => ['WASPADA', 'bg-amber-50 text-amber-800 border-amber-200', 'border-l-amber-500'],
                            $severity === 'normal' => ['NORMAL', 'bg-emerald-50 text-emerald-700 border-emerald-200', 'border-l-emerald-500'],
                            $nType === 'operator_field_action' => ['Tindakan Desa', 'bg-emerald-50 text-emerald-700 border-emerald-200', 'border-l-emerald-500'],
                            $nType === 'flood_report_submitted' => ['Laporan Masuk', 'bg-[#FFF3E8] text-[#EA580C] border-[#FDBA74]', 'border-l-[#F26513]'],
                            $nType === 'flood_report_status_changed' => ['Status Laporan', 'bg-sky-50 text-sky-700 border-sky-200', 'border-l-[#162A45]'],
                            default => ['Info BPBD', 'bg-[#F5F7FA] text-[#162A45] border-[#DCE3EC]', 'border-l-[#162A45]'],
                        };
                    @endphp
                    <div class="p-3.5 rounded-2xl border border-l-4 {{ $accentStripe }} transition-all flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3 {{ $isUnread ? 'bg-[#FFFBF7] border-[#FDBA74]/70 shadow-2xs' : 'bg-[#F8F9FB] border-[#E5E9F0] hover:bg-white' }}">
                        <div class="space-y-1.5 w-full sm:flex-1 min-w-0">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                @if($isUnread)
                                    <span class="w-2 h-2 rounded-full bg-[#F26513] shrink-0"></span>
                                    <span class="px-2 py-0.5 rounded-md bg-[#F26513] text-white text-[11px] font-black uppercase tracking-wider">Baru</span>
                                @endif
                                <span class="px-2 py-0.5 rounded-md border text-[11px] font-extrabold uppercase tracking-wide {{ $badgeCls }}">
                                    {{ $badgeLabel }}
                                </span>
                                @if(!empty($data['target_label']))
                                    <span class="px-2 py-0.5 rounded-md bg-white border border-[#E5E9F0] text-[11px] font-bold text-[#5A6B82]">
                                        Target: {{ $data['target_label'] }}
                                    </span>
                                @endif
                            </div>

                            <h3 class="text-xs sm:text-[13px] font-extrabold text-[#162A45] leading-snug">
                                {{ $data['title'] ?? 'Pemberitahuan Sistem' }}
                            </h3>
                            @if(!empty($data['message']))
                                <p class="text-xs text-[#475569] leading-relaxed">{{ $data['message'] }}</p>
                            @endif

                            <div class="flex flex-wrap items-center gap-2 text-[11px] text-[#5A6B82] font-medium pt-0.5">
                                @if(!empty($data['sender_name']))
                                    <span class="font-bold text-[#162A45]">Oleh {{ $data['sender_name'] }}</span>
                                    <span>·</span>
                                @endif
                                <span>{{ $notification->created_at?->diffForHumans() }}</span>
                                <span>·</span>
                                <span class="font-mono-num">{{ $notification->created_at?->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB</span>
                            </div>
                        </div>

                        <div class="flex flex-wrap sm:flex-col items-center sm:items-end gap-2 w-full sm:w-auto pt-2.5 border-t border-[#E5E9F0]/80 sm:pt-0 sm:border-t-0 shrink-0">
                            @if(! empty($data['url']))
                                <a href="{{ route('notifications.open', $notification->id) }}"
                                   class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-[#162A45] hover:bg-[#F26513] text-white text-[11px] font-bold transition-colors">
                                    <span>Buka</span>
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                                    </svg>
                                </a>
                            @endif
                            @if($isUnread)
                                <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="px-2.5 py-1.5 rounded-xl bg-white hover:bg-[#F5F7FA] border border-[#DCE3EC] text-[#162A45] text-[11px] font-bold transition-colors cursor-pointer">
                                        Tandai Dibaca
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="py-12 px-4 rounded-2xl border border-dashed border-[#DCE3EC] bg-[#F8F9FB] text-center space-y-2.5">
                        <div class="w-11 h-11 rounded-2xl bg-white border border-[#E5E9F0] text-[#5A6B82] flex items-center justify-center mx-auto shadow-2xs">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                            </svg>
                        </div>
                        <p class="text-sm font-extrabold text-[#162A45]">
                            {{ ($activeFilter ?? 'all') !== 'all' ? 'Tidak Ada Notifikasi pada Filter Ini' : 'Belum Ada Notifikasi' }}
                        </p>
                        <p class="text-xs text-[#5A6B82] max-w-md mx-auto">
                            @if(($activeFilter ?? 'all') !== 'all')
                                Tidak ada notifikasi yang sesuai dengan kategori filter yang dipilih.
                            @else
                                Pemberitahuan peringatan dini BMKG, siaran resmi BPBD, dan pembaruan tindakan laporan akan muncul otomatis di sini.
                            @endif
                        </p>
                        @if(($activeFilter ?? 'all') !== 'all')
                            <div class="pt-1">
                                <a href="{{ route('notifications.index') }}"
                                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#162A45] hover:bg-[#F26513] text-white text-xs font-bold transition-colors">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                    </svg>
                                    <span>Reset Filter</span>
                                </a>
                            </div>
                        @endif
                    </div>
                @endforelse
            </div>

            <div class="pt-1">
                {{ $notifications->links() }}
            </div>
        </div>

        <!-- 3A. PANEL BUAT NOTIFIKASI / PERINGATAN DINI KHUSUS ADMIN BPBD -->
        @if($isBpbd)
            <div class="lg:col-span-5 space-y-4">
                <div class="bg-white border border-[#E5E9F0] rounded-3xl p-4 sm:p-5 shadow-xs space-y-4">
                    <div class="flex items-start gap-2.5 pb-3 border-b border-[#E5E9F0]/80">
                        <span class="w-8 h-8 rounded-xl bg-[#FFF3E8] border border-[#FDBA74]/70 text-[#EA580C] flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/>
                            </svg>
                        </span>
                        <div>
                            <h2 class="text-sm font-extrabold text-[#162A45]">Buat Peringatan Dini / Siaran BPBD</h2>
                            <p class="text-[11px] text-[#5A6B82] mt-0.5">Kirim pengumuman siaga atau arahan evakuasi resmi langsung ke kotak masuk pengguna</p>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('bpbd.notifikasi.broadcast') }}" class="space-y-3">
                        @csrf
                        @php $oldSeverity = old('severity', 'waspada'); $oldScope = old('target_scope', 'all'); @endphp

                        <!-- Tingkat Urgensi -->
                        <div>
                            <label class="block text-[11px] font-bold text-[#162A45] mb-1">Tingkat Peringatan <span class="text-[#F26513]">*</span></label>
                            <div class="grid grid-cols-4 gap-1.5 p-1 rounded-xl bg-[#F8F9FB] border border-[#E5E9F0]">
                                @foreach([
                                    'info' => ['Info', 'peer-checked:bg-[#162A45] peer-checked:text-white'],
                                    'waspada' => ['Waspada', 'peer-checked:bg-amber-500 peer-checked:text-white'],
                                    'siaga' => ['Siaga', 'peer-checked:bg-[#F26513] peer-checked:text-white'],
                                    'awas' => ['Awas', 'peer-checked:bg-red-600 peer-checked:text-white'],
                                ] as $sevKey => [$sevLbl, $sevActiveCls])
                                    <label class="relative block cursor-pointer">
                                        <input type="radio" name="severity" value="{{ $sevKey }}" @checked($oldSeverity === $sevKey) class="peer sr-only">
                                        <span class="block text-center py-1.5 rounded-lg text-[11px] font-extrabold text-[#5A6B82] hover:text-[#162A45] peer-checked:hover:text-white transition-all {{ $sevActiveCls }}">
                                            {{ $sevLbl }}
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <!-- Target Penerima -->
                        <div>
                            <label for="bpbd-notif-scope" class="block text-[11px] font-bold text-[#162A45] mb-1">Target Penerima <span class="text-[#F26513]">*</span></label>
                            <select id="bpbd-notif-scope" name="target_scope" onchange="syncBroadcastTargetFields()"
                                    class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-white px-3 text-xs font-semibold text-[#162A45] focus:border-[#F26513] focus:ring-2 focus:ring-[#F26513]/15 outline-none">
                                <option value="all" @selected($oldScope === 'all')>Seluruh Pengguna Aktif (Kabupaten Sambas)</option>
                                <option value="operators" @selected($oldScope === 'operators')>Khusus Operator Desa Se-Kabupaten</option>
                                <option value="district" @selected($oldScope === 'district')>Per Kecamatan Tertentu</option>
                                <option value="village" @selected($oldScope === 'village')>Per Desa Tertentu</option>
                            </select>
                        </div>

                        <div id="bpbd-notif-district-wrap" class="{{ $oldScope === 'district' ? '' : 'hidden' }}">
                            <label for="bpbd-notif-district" class="block text-[11px] font-bold text-[#162A45] mb-1">Pilih Kecamatan</label>
                            <select id="bpbd-notif-district" name="district_id"
                                    class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-white px-3 text-xs font-semibold text-[#162A45] focus:border-[#F26513] focus:ring-2 focus:ring-[#F26513]/15 outline-none">
                                <option value="">-- Pilih Kecamatan --</option>
                                @foreach($districts as $dist)
                                    <option value="{{ $dist->id }}" @selected((string) old('district_id') === (string) $dist->id)>Kec. {{ $dist->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div id="bpbd-notif-village-wrap" class="{{ $oldScope === 'village' ? '' : 'hidden' }}">
                            <label for="bpbd-notif-village_search" class="block text-[11px] font-bold text-[#162A45] mb-1">Pilih Desa Terdampak</label>
                            @include('components.village-search', [
                                'id' => 'bpbd-notif-village',
                                'name' => 'village_id',
                                'villages' => $villages,
                                'selected' => old('village_id'),
                                'compact' => true,
                                'theme' => 'bpbd',
                                'inputClass' => 'h-9 !bg-white',
                                'placeholder' => 'Cari desa di Kab. Sambas...',
                            ])
                        </div>

                        <div>
                            <label for="bpbd-notif-title" class="block text-[11px] font-bold text-[#162A45] mb-1">Judul Peringatan / Notifikasi <span class="text-[#F26513]">*</span></label>
                            <input type="text" id="bpbd-notif-title" name="title" value="{{ old('title') }}" required maxlength="140"
                                   placeholder="Contoh: Peringatan Dini Potensi Luapan Sungai Tebas"
                                   class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-white px-3 text-xs font-medium text-[#162A45] placeholder:text-[#5A6B82]/70 focus:border-[#F26513] focus:ring-2 focus:ring-[#F26513]/15 outline-none">
                        </div>

                        <div>
                            <label for="bpbd-notif-message" class="block text-[11px] font-bold text-[#162A45] mb-1">Pesan &amp; Arahan BPBD <span class="text-[#F26513]">*</span></label>
                            <textarea id="bpbd-notif-message" name="message" rows="3" required maxlength="1000"
                                      placeholder="Tuliskan situasi terkini, imbauan keselamatan, atau posko evakuasi tujuan..."
                                      class="w-full rounded-xl border border-[#DCE3EC] bg-white px-3 py-2 text-xs text-[#162A45] placeholder:text-[#5A6B82]/70 focus:border-[#F26513] focus:ring-2 focus:ring-[#F26513]/15 outline-none">{{ old('message') }}</textarea>
                        </div>

                        <div>
                            <label for="bpbd-notif-url" class="block text-[11px] font-bold text-[#162A45] mb-1">Tautan Cepat <span class="font-normal text-[#5A6B82]">(Opsional)</span></label>
                            <select id="bpbd-notif-url" name="action_url"
                                    class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-white px-3 text-xs font-medium text-[#162A45] focus:border-[#F26513] focus:ring-2 focus:ring-[#F26513]/15 outline-none">
                                <option value="">Otomatis (Peta Desa jika target desa)</option>
                                <option value="/" @selected(old('action_url') === '/')>Peta Kerawanan Publik</option>
                                <option value="/posko-evakuasi" @selected(old('action_url') === '/posko-evakuasi')>Info Posko &amp; Evakuasi</option>
                                <option value="/panduan-siaga" @selected(old('action_url') === '/panduan-siaga')>Panduan Siaga Banjir</option>
                            </select>
                        </div>

                        <button type="submit"
                                class="w-full py-2.5 rounded-xl bg-[#F26513] hover:bg-[#D9530A] text-white text-xs font-extrabold shadow-xs transition-all cursor-pointer flex items-center justify-center gap-1.5">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                            <span>Kirim Notifikasi Sekarang</span>
                        </button>
                    </form>
                </div>

                @if($recentBroadcasts->isNotEmpty())
                    <div class="bg-white border border-[#E5E9F0] rounded-3xl p-4 shadow-xs space-y-2.5">
                        <h3 class="text-xs font-extrabold text-[#162A45]">Riwayat Siaran BPBD Terakhir</h3>
                        <div class="space-y-2">
                            @foreach($recentBroadcasts as $bLog)
                                <div class="rounded-xl bg-[#F8F9FB] border border-[#E5E9F0] px-3 py-2 text-[11px] space-y-0.5">
                                    <p class="font-bold text-[#162A45] leading-snug">{{ $bLog->metadata_json['title'] ?? $bLog->description }}</p>
                                    <p class="text-[11px] text-[#5A6B82]">
                                        {{ $bLog->metadata_json['target_label'] ?? 'Kab. Sambas' }} · {{ $bLog->metadata_json['recipients_count'] ?? '-' }} penerima · {{ $bLog->created_at?->copy()->timezone('Asia/Jakarta')->translatedFormat('d M, H:i') }} WIB
                                    </p>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        @endif

        <!-- 3B. PANEL KIRIM NOTIFIKASI TINDAKAN LAPANGAN KHUSUS OPERATOR DESA -->
        @if($isOp)
            <div class="lg:col-span-5">
                <div class="bg-white border border-[#E5E9F0] rounded-3xl p-4 sm:p-5 shadow-xs space-y-4">
                    <div class="flex items-start gap-2.5 pb-3 border-b border-[#E5E9F0]/80">
                        <span class="w-8 h-8 rounded-xl bg-[#FFF3E8] border border-[#FDBA74]/70 text-[#EA580C] flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </span>
                        <div>
                            <h2 class="text-sm font-extrabold text-[#162A45]">Kirim Notifikasi Tindakan Lapangan</h2>
                            <p class="text-[11px] text-[#5A6B82] mt-0.5">Beri kabar langsung ke warga pelapor (dan eskalasi ke BPBD bila perlu) saat tim desa menindaklanjuti laporan</p>
                        </div>
                    </div>

                    @if($operatorReports->isNotEmpty())
                        <form id="op-action-notif-form" method="POST" action="{{ route('desa.verifikasi.action-notify', $operatorReports->first()) }}" class="space-y-3">
                            @csrf
                            <div>
                                <label for="op-action-report-select" class="block text-[11px] font-bold text-[#162A45] mb-1">Pilih Laporan Warga <span class="text-[#F26513]">*</span></label>
                                <select id="op-action-report-select" onchange="updateOpActionFormUrl(this.value)"
                                        class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-white px-3 text-xs font-semibold text-[#162A45] focus:border-[#F26513] focus:ring-2 focus:ring-[#F26513]/15 outline-none">
                                    @foreach($operatorReports as $opRep)
                                        <option value="{{ route('desa.verifikasi.action-notify', $opRep) }}">
                                            {{ $opRep->report_code }} · {{ $opRep->reporter?->name ?? 'Warga' }} ({{ $opRep->waterLevelLabel() }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- Template Cepat Tindakan -->
                            <div class="space-y-1">
                                <span class="block text-[11px] font-bold text-[#5A6B82]">Pilih Template Cepat:</span>
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach([
                                        ['Tim Menuju Lokasi', 'Tim relawan desa sedang menuju titik genangan untuk pengecekan dan bantuan awal.'],
                                        ['Evakuasi ke Posko', 'Proses evakuasi warga terdampak menuju posko aman desa sedang berlangsung.'],
                                        ['Perahu & Logistik Dikirim', 'Bantuan perahu lokal dan paket logistik darurat sedang dikerahkan ke lokasi.'],
                                        ['Genangan Mulai Surut', 'Hasil pemantauan lapangan menunjukkan debit air mulai menurun dan akses mulai pulih.'],
                                    ] as [$tplTitle, $tplNote])
                                        <button type="button" onclick="applyOpActionTemplate({{ json_encode($tplTitle) }}, {{ json_encode($tplNote) }})"
                                                class="px-2.5 py-1 rounded-lg bg-[#FFF7F2] hover:bg-[#F26513] text-[#EA580C] hover:text-white border border-[#FED7AA] text-[11px] font-bold transition-colors cursor-pointer">
                                            {{ $tplTitle }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>

                            <div>
                                <label for="op-action-title" class="block text-[11px] font-bold text-[#162A45] mb-1">Judul Tindakan <span class="text-[#F26513]">*</span></label>
                                <input type="text" id="op-action-title" name="action_title" value="{{ old('action_title') }}" required maxlength="120"
                                       placeholder="Contoh: Tim Desa Sedang Menuju Lokasi"
                                       class="w-full h-9 rounded-xl border border-[#DCE3EC] bg-white px-3 text-xs font-medium text-[#162A45] focus:border-[#F26513] focus:ring-2 focus:ring-[#F26513]/15 outline-none">
                            </div>

                            <div>
                                <label for="op-action-note" class="block text-[11px] font-bold text-[#162A45] mb-1">Detail Tindakan Lapangan <span class="text-[#F26513]">*</span></label>
                                <textarea id="op-action-note" name="action_note" rows="3" required maxlength="600"
                                          placeholder="Jelaskan tindakan yang sedang dilakukan tim desa..."
                                          class="w-full rounded-xl border border-[#DCE3EC] bg-white px-3 py-2 text-xs text-[#162A45] focus:border-[#F26513] focus:ring-2 focus:ring-[#F26513]/15 outline-none">{{ old('action_note') }}</textarea>
                            </div>

                            <label class="flex items-start gap-2.5 p-2.5 rounded-xl bg-[#F8F9FB] border border-[#E5E9F0] cursor-pointer">
                                <input type="checkbox" name="escalate_bpbd" value="1" class="mt-0.5 rounded border-[#DCE3EC] text-[#F26513] focus:ring-[#F26513]">
                                <span class="text-[11px] text-[#162A45] leading-snug">
                                    <strong>Teruskan / eskalasi juga ke Admin BPBD</strong>
                                    <span class="block text-[11px] text-[#5A6B82]">Centang bila lokasi memerlukan dukungan perahu, logistik, atau evakuasi tingkat kabupaten.</span>
                                </span>
                            </label>

                            <button type="submit"
                                    class="w-full py-2.5 rounded-xl bg-[#F26513] hover:bg-[#D9530A] text-white text-xs font-extrabold shadow-xs transition-all cursor-pointer flex items-center justify-center gap-1.5">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                                <span>Kirim Notifikasi Tindakan</span>
                            </button>
                        </form>
                    @else
                        <div class="py-8 px-4 rounded-2xl border border-dashed border-[#DCE3EC] bg-[#F8F9FB] text-center space-y-2">
                            <div class="w-10 h-10 rounded-2xl bg-white border border-[#E5E9F0] text-[#5A6B82] flex items-center justify-center mx-auto shadow-2xs">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/>
                                </svg>
                            </div>
                            <p class="text-xs font-bold text-[#162A45]">Belum ada laporan warga aktif di desa Anda</p>
                            <p class="text-[11px] text-[#5A6B82]">Saat laporan warga masuk, Anda dapat langsung mengirim kabar tindakan lapangan dari sini atau dari halaman Verifikasi.</p>
                        </div>
                    @endif
                </div>
            </div>
        @endif

    </div>

</div>

@push('scripts')
<script>
function syncBroadcastTargetFields() {
    const scope = document.getElementById('bpbd-notif-scope')?.value || 'all';
    const distWrap = document.getElementById('bpbd-notif-district-wrap');
    const vilWrap = document.getElementById('bpbd-notif-village-wrap');
    if (distWrap) distWrap.classList.toggle('hidden', scope !== 'district');
    if (vilWrap) vilWrap.classList.toggle('hidden', scope !== 'village');
}

function updateOpActionFormUrl(url) {
    const form = document.getElementById('op-action-notif-form');
    if (form && url) form.action = url;
}

function applyOpActionTemplate(title, note) {
    const t = document.getElementById('op-action-title');
    const n = document.getElementById('op-action-note');
    if (t) t.value = title;
    if (n) n.value = note;
}

document.addEventListener('DOMContentLoaded', syncBroadcastTargetFields);

const WEB_PUSH_VAPID_PUBLIC_KEY = @json($webPushPublicKey ?? '');

function urlBase64ToUint8Array(base64String) {
    const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
    const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
    const rawData = window.atob(base64);
    const outputArray = new Uint8Array(rawData.length);
    for (let i = 0; i < rawData.length; ++i) {
        outputArray[i] = rawData.charCodeAt(i);
    }
    return outputArray;
}

function updatePushUiState(active, busy = false, customMsg = null) {
    const pill = document.getElementById('push-status-pill');
    const btn = document.getElementById('btn-toggle-push');
    if (pill) {
        pill.textContent = customMsg || (active ? 'Push HP/Browser Aktif' : 'Push HP Nonaktif');
        pill.className = 'px-2.5 py-1 rounded-full text-[11px] font-extrabold border ' + (active
            ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
            : 'bg-[#F8F9FB] text-[#5A6B82] border-[#E5E9F0]');
    }
    if (btn) {
        btn.disabled = busy;
        btn.textContent = busy ? 'Memproses...' : (active ? 'Nonaktifkan Push' : 'Aktifkan Notif HP');
    }
}

function notifyPushWarning(msg) {
    if (typeof window.jageToast === 'function') {
        window.jageToast(msg, 'warning');
    } else {
        alert(msg);
    }
}

async function toggleWebPushSubscription() {
    if (!('serviceWorker' in navigator) || !('PushManager' in window)) {
        notifyPushWarning('Peramban ini belum mendukung Web Push Notification.');
        return;
    }
    if (!WEB_PUSH_VAPID_PUBLIC_KEY) {
        notifyPushWarning('Kunci VAPID Web Push belum dikonfigurasi pada server.');
        return;
    }

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    updatePushUiState(false, true);

    try {
        const reg = await navigator.serviceWorker.ready;
        const existing = await reg.pushManager.getSubscription();

        if (existing) {
            const ep = existing.endpoint;
            await existing.unsubscribe();
            await fetch(@json(route('notifications.push.unsubscribe', [], false)), {
                method: 'DELETE',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({ endpoint: ep }),
            });
            updatePushUiState(false, false);
            return;
        }

        const permission = await Notification.requestPermission();
        if (permission !== 'granted') {
            updatePushUiState(false, false, 'Izin Notifikasi Ditolak');
            return;
        }

        const sub = await reg.pushManager.subscribe({
            userVisibleOnly: true,
            applicationServerKey: urlBase64ToUint8Array(WEB_PUSH_VAPID_PUBLIC_KEY),
        });
        const subJson = sub.toJSON();
        const resp = await fetch(@json(route('notifications.push.subscribe', [], false)), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify({
                endpoint: subJson.endpoint,
                keys: subJson.keys,
                content_encoding: (PushManager.supportedContentEncodings && PushManager.supportedContentEncodings[0]) || 'aes128gcm',
            }),
        });
        if (!resp.ok) {
            throw new Error('Gagal menyimpan langganan push');
        }
        updatePushUiState(true, false);
    } catch (err) {
        console.error(err);
        updatePushUiState(false, false, 'Gagal Mengaktifkan Push');
    }
}
</script>
@endpush
@endsection
