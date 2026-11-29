@extends('layouts.app')

@section('title', 'Riwayat Laporan Saya — JageSambas')

@section('content')
<div class="space-y-4 w-full">

    <!-- 1. TOP HEADER BAR: FULL WIDTH & KONSISTEN DENGAN HALAMAN LAIN -->
    <header class="bg-white border border-[#AEC3B0]/40 rounded-3xl p-3 md:py-2.5 md:px-4 shadow-sm flex items-center justify-between gap-3">
        <!-- Sisi Kiri: Judul & Subjudul -->
        <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-xl bg-[#E3EED4] text-[#0F2A1D] flex items-center justify-center font-extrabold shadow-inner shrink-0">
                <svg class="w-4 h-4 text-[#0F2A1D]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                </svg>
            </div>
            <div>
                <h1 class="text-sm md:text-base font-extrabold text-[#0F2A1D] tracking-tight leading-tight">Laporan Saya</h1>
                <p class="text-[10px] md:text-[11px] text-[#6B9071] font-medium leading-none">Hanya menampilkan riwayat laporan milik Anda sendiri. Identitas Anda tidak ditampilkan ke publik.</p>
            </div>
        </div>

        <!-- Sisi Kanan: Tombol + Lapor Banjir & Profil -->
        <div class="flex items-center gap-2">
            <a href="{{ route('warga.lapor') }}" 
               class="px-3.5 py-1.5 rounded-xl bg-[#0F2A1D] hover:bg-[#375534] text-[#E3EED4] text-xs font-bold shadow-xs hover:shadow-[0_0_12px_rgba(227,238,212,0.6)] transition-all duration-300 transform hover:scale-[1.02] flex items-center gap-1.5 shrink-0">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                </svg>
                <span>+ Lapor Banjir</span>
            </a>
            @include('components.profile-badge')
        </div>
    </header>

    @php
        $totalReports = $reports->count();
        $terverifikasiCount = $reports->where('status', \App\Models\FloodReport::STATUS_TERVERIFIKASI)->count();
        $ditinjauCount = $reports->where('status', \App\Models\FloodReport::STATUS_DITINJAU)->count();
        $menungguCount = $reports->where('status', \App\Models\FloodReport::STATUS_MENUNGGU)->count();
    @endphp

    <!-- 2. 4 KARTU RINGKASAN STATISTIK SEJAJAR (grid-cols-2 lg:grid-cols-4, gap-4) -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- 1. Total Laporan -->
        <div class="bg-white border border-[#AEC3B0]/40 rounded-2xl p-4 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-[10px] uppercase font-bold text-[#6B9071] tracking-wider block">Total Laporan</span>
                <span class="text-2xl font-black text-[#0F2A1D] mt-0.5 block">{{ $totalReports }}</span>
                <span class="text-[10px] text-slate-500 font-medium">Seluruh Riwayat</span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-[#E3EED4] text-[#0F2A1D] flex items-center justify-center font-bold text-lg shadow-xs">
                📁
            </div>
        </div>

        <!-- 2. Terverifikasi (Aksen Hijau) -->
        <div class="bg-emerald-50/70 border border-emerald-200/80 rounded-2xl p-4 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-[10px] uppercase font-bold text-emerald-700 tracking-wider block">Terverifikasi</span>
                <span class="text-2xl font-black text-emerald-800 mt-0.5 block">{{ $terverifikasiCount }}</span>
                <span class="text-[10px] text-emerald-600 font-medium">Tayang di Peta Publik</span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-emerald-100 text-emerald-800 flex items-center justify-center font-bold text-lg shadow-xs">
                ✅
            </div>
        </div>

        <!-- 3. Sedang Ditinjau (Aksen Biru) -->
        <div class="bg-sky-50/70 border border-sky-200/80 rounded-2xl p-4 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-[10px] uppercase font-bold text-sky-700 tracking-wider block">Sedang Ditinjau</span>
                <span class="text-2xl font-black text-sky-800 mt-0.5 block">{{ $ditinjauCount }}</span>
                <span class="text-[10px] text-sky-600 font-medium">Pemeriksaan Operator</span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-sky-100 text-sky-800 flex items-center justify-center font-bold text-lg shadow-xs">
                🔍
            </div>
        </div>

        <!-- 4. Menunggu Verifikasi (Aksen Amber) -->
        <div class="bg-amber-50/70 border border-amber-200/80 rounded-2xl p-4 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-[10px] uppercase font-bold text-amber-700 tracking-wider block">Menunggu</span>
                <span class="text-2xl font-black text-amber-800 mt-0.5 block">{{ $menungguCount }}</span>
                <span class="text-[10px] text-amber-600 font-medium">Antrean Verifikasi</span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-amber-100 text-amber-800 flex items-center justify-center font-bold text-lg shadow-xs">
                ⏳
            </div>
        </div>
    </div>

    <!-- 3. LAYOUT GRID 2 KOLOM (Desktop lg:grid-cols-12, gap-6) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <!-- ======================================================== -->
        <!-- KOLOM KIRI (lg:col-span-7): DAFTAR KARTU RIWAYAT LAPORAN -->
        <!-- ======================================================== -->
        <div class="lg:col-span-7 space-y-3.5">
            
            <!-- Filter Tab Cepat Berdasarkan Status -->
            <div class="bg-white border border-[#AEC3B0]/40 rounded-2xl p-1.5 shadow-sm flex items-center gap-1.5 overflow-x-auto text-xs font-bold">
                <button type="button" 
                        onclick="filterStatus('all')" 
                        id="tab-all"
                        class="tab-btn px-3 py-1.5 rounded-xl transition-all whitespace-nowrap bg-[#0F2A1D] text-[#E3EED4] shadow-xs cursor-pointer">
                    Semua ({{ $totalReports }})
                </button>
                <button type="button" 
                        onclick="filterStatus('terverifikasi')" 
                        id="tab-terverifikasi"
                        class="tab-btn px-3 py-1.5 rounded-xl transition-all whitespace-nowrap text-[#375534] hover:bg-[#E3EED4]/50 cursor-pointer">
                    Terverifikasi ({{ $terverifikasiCount }})
                </button>
                <button type="button" 
                        onclick="filterStatus('ditinjau')" 
                        id="tab-ditinjau"
                        class="tab-btn px-3 py-1.5 rounded-xl transition-all whitespace-nowrap text-[#375534] hover:bg-[#E3EED4]/50 cursor-pointer">
                    Sedang Ditinjau ({{ $ditinjauCount }})
                </button>
                <button type="button" 
                        onclick="filterStatus('menunggu')" 
                        id="tab-menunggu"
                        class="tab-btn px-3 py-1.5 rounded-xl transition-all whitespace-nowrap text-[#375534] hover:bg-[#E3EED4]/50 cursor-pointer">
                    Menunggu ({{ $menungguCount }})
                </button>
            </div>

            <!-- Daftar Kartu Riwayat -->
            <div id="reports-list" class="space-y-3">
                @forelse($reports as $report)
                    @php
                        $statusKey = $report->status;
                        $borderClass = match($statusKey) {
                            'terverifikasi' => 'border-l-4 border-l-emerald-500',
                            'ditinjau'      => 'border-l-4 border-l-sky-500',
                            'menunggu'      => 'border-l-4 border-l-amber-500',
                            'perbaikan'     => 'border-l-4 border-l-orange-500',
                            'ditolak'       => 'border-l-4 border-l-red-500',
                            default         => 'border-l-4 border-l-[#6B9071]'
                        };
                        $badgeClass = match($statusKey) {
                            'terverifikasi' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                            'ditinjau'      => 'bg-sky-100 text-sky-800 border-sky-200',
                            'menunggu'      => 'bg-amber-100 text-amber-800 border-amber-200',
                            'perbaikan'     => 'bg-orange-100 text-orange-800 border-orange-200',
                            'ditolak'       => 'bg-red-100 text-red-800 border-red-200',
                            default         => 'bg-[#E3EED4] text-[#0F2A1D] border-[#AEC3B0]'
                        };
                    @endphp

                    <div onclick="selectReport({{ $report->id }})" 
                         id="report-card-{{ $report->id }}"
                         data-report-id="{{ $report->id }}"
                         data-status="{{ $report->status }}"
                         class="report-card bg-white border border-[#AEC3B0]/40 {{ $borderClass }} rounded-2xl p-4 shadow-sm hover:shadow-md transition-all cursor-pointer space-y-2.5 group">
                        
                        <!-- Baris Atas: Kode Laporan + Badge Status + Waktu Kirim -->
                        <div class="flex items-center justify-between gap-2 flex-wrap">
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-black text-[#0F2A1D] group-hover:text-[#375534] transition-colors font-mono">{{ $report->report_code }}</span>
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase border {{ $badgeClass }}">
                                    {{ $statusLabels[$report->status] ?? $report->status }}
                                </span>
                            </div>
                            <span class="text-[10px] text-slate-400 font-semibold">{{ $report->created_at?->format('d M Y · H:i') }}</span>
                        </div>

                        <!-- Baris Kedua: Lokasi Desa & Perkiraan Tinggi Air -->
                        <div class="flex items-center gap-3 text-xs font-bold text-[#0F2A1D] flex-wrap">
                            <span class="flex items-center gap-1 text-[#375534]">
                                <span>🏛️</span> Desa {{ $report->village?->name ?? 'Sambas' }}
                            </span>
                            <span class="text-slate-300">•</span>
                            <span class="flex items-center gap-1 text-[#0F2A1D]">
                                <span>🌊</span> {{ $report->waterLevelLabel() }}
                            </span>
                        </div>

                        <!-- Baris Ketiga: Deskripsi Kejadian -->
                        <p class="text-xs text-slate-600 leading-relaxed line-clamp-2">
                            {{ $report->description }}
                        </p>

                        <!-- Bagian Bawah: Catatan Petugas (Jika Ada) -->
                        @if($report->verifier_note)
                            <div class="bg-amber-50/80 border border-amber-200/70 rounded-xl p-2.5 text-xs text-amber-900 flex items-start gap-2">
                                <span class="text-sm shrink-0">💬</span>
                                <div>
                                    <span class="font-extrabold block text-[11px] text-amber-800">Catatan Petugas Desa:</span>
                                    <p class="text-[11px] text-amber-900/90 leading-tight mt-0.5">{{ $report->verifier_note }}</p>
                                </div>
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="bg-white border border-[#AEC3B0]/40 rounded-3xl p-8 text-center space-y-3">
                        <div class="text-4xl">📁</div>
                        <h3 class="text-sm font-extrabold text-[#0F2A1D]">Belum Ada Laporan Dikirim</h3>
                        <p class="text-xs text-[#6B9071] max-w-sm mx-auto">Anda belum pernah mengirim laporan banjir. Gunakan tombol + Lapor Banjir untuk melaporkan genangan di sekitar Anda.</p>
                        <a href="{{ route('warga.lapor') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#0F2A1D] text-[#E3EED4] text-xs font-bold hover:bg-[#375534] transition-all">
                            <span>+ Lapor Banjir Sekarang</span>
                        </a>
                    </div>
                @endforelse

                <!-- State Kosong untuk Tab Tertentu -->
                <div id="tab-empty-state" class="hidden bg-white border border-[#AEC3B0]/40 rounded-3xl p-8 text-center space-y-2">
                    <div class="text-3xl">🔍</div>
                    <h3 class="text-xs font-extrabold text-[#0F2A1D]">Tidak Ada Laporan di Kategori Ini</h3>
                    <p class="text-[11px] text-[#6B9071]">Tidak ditemukan laporan dengan status yang dipilih.</p>
                </div>
            </div>
        </div>

        <!-- ======================================================== -->
        <!-- KOLOM KANAN (lg:col-span-5): PANEL DETAIL LAPORAN TERPILIH-->
        <!-- ======================================================== -->
        <div class="lg:col-span-5 space-y-4 lg:sticky lg:top-4">
            
            <div class="bg-white border border-[#AEC3B0]/40 rounded-3xl p-5 shadow-sm space-y-4">
                
                <!-- Header Panel Detail -->
                <div class="flex items-center justify-between pb-3 border-b border-[#AEC3B0]/30">
                    <div class="flex items-center gap-2">
                        <div class="w-7 h-7 rounded-lg bg-[#E3EED4] text-[#0F2A1D] flex items-center justify-center font-bold text-xs">
                            🔍
                        </div>
                        <div>
                            <h3 class="text-xs font-extrabold text-[#0F2A1D]">Detail Laporan Terpilih</h3>
                            <p class="text-[10px] text-[#6B9071]">Rincian lengkap dan status verifikasi</p>
                        </div>
                    </div>
                    <span id="detail-code" class="text-xs font-mono font-black text-[#0F2A1D] bg-[#F8FAF9] px-2.5 py-1 rounded-lg border border-[#AEC3B0]/40">
                        -
                    </span>
                </div>

                <!-- Konten Rincian Detail -->
                <div id="detail-content" class="space-y-4">
                    
                    <!-- Foto Lapangan (Jika Ada) -->
                    <div id="detail-photo-wrapper" class="hidden rounded-2xl overflow-hidden border border-[#AEC3B0]/40 shadow-xs max-h-48 relative group">
                        <img id="detail-photo" src="" alt="Dokumentasi Lapangan" class="w-full h-48 object-cover">
                        <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center">
                            <a id="detail-photo-link" href="#" target="_blank" class="px-3 py-1.5 rounded-xl bg-white text-[#0F2A1D] text-xs font-bold shadow-md hover:bg-[#E3EED4] transition-all">
                                Buka Foto Resolusi Penuh ↗
                            </a>
                        </div>
                    </div>

                    <!-- Badge Status & Tahap Verifikasi -->
                    <div class="p-3.5 rounded-2xl bg-[#F8FAF9] border border-[#AEC3B0]/30 space-y-2.5">
                        <div class="flex items-center justify-between">
                            <span class="text-[11px] font-bold text-[#6B9071]">Status Saat Ini:</span>
                            <span id="detail-badge" class="px-3 py-1 rounded-full text-xs font-black uppercase border">
                                -
                            </span>
                        </div>
                        
                        <!-- Mini Alur Status Khusus Laporan Ini -->
                        <div class="pt-2 border-t border-[#AEC3B0]/20 space-y-1.5">
                            <div class="flex items-center justify-between text-[10px] font-bold">
                                <span id="flow-step-1" class="flex items-center gap-1 text-[#375534]">
                                    <span class="w-4 h-4 rounded-full bg-[#0F2A1D] text-white flex items-center justify-center text-[9px]">✓</span> Terkirim
                                </span>
                                <span class="text-slate-300">→</span>
                                <span id="flow-step-2" class="flex items-center gap-1 text-slate-400">
                                    <span class="w-4 h-4 rounded-full bg-slate-200 text-slate-600 flex items-center justify-center text-[9px]">2</span> Pemeriksaan
                                </span>
                                <span class="text-slate-300">→</span>
                                <span id="flow-step-3" class="flex items-center gap-1 text-slate-400">
                                    <span class="w-4 h-4 rounded-full bg-slate-200 text-slate-600 flex items-center justify-center text-[9px]">3</span> Tayang
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Rincian Data Parameter -->
                    <div class="space-y-2 text-xs">
                        <div class="flex items-center justify-between py-1.5 border-b border-[#AEC3B0]/20">
                            <span class="text-[#6B9071] font-medium">Wilayah Desa:</span>
                            <span id="detail-village" class="font-extrabold text-[#0F2A1D]">-</span>
                        </div>
                        <div class="flex items-center justify-between py-1.5 border-b border-[#AEC3B0]/20">
                            <span class="text-[#6B9071] font-medium">Kecamatan:</span>
                            <span id="detail-district" class="font-bold text-[#0F2A1D]">-</span>
                        </div>
                        <div class="flex items-center justify-between py-1.5 border-b border-[#AEC3B0]/20">
                            <span class="text-[#6B9071] font-medium">Ketinggian Air:</span>
                            <span id="detail-water" class="font-bold text-[#0F2A1D]">-</span>
                        </div>
                        <div class="flex items-center justify-between py-1.5 border-b border-[#AEC3B0]/20">
                            <span class="text-[#6B9071] font-medium">Waktu Dikirim:</span>
                            <span id="detail-date" class="font-semibold text-slate-700">-</span>
                        </div>
                        <div class="flex items-center justify-between py-1.5 border-b border-[#AEC3B0]/20">
                            <span class="text-[#6B9071] font-medium">Koordinat GPS:</span>
                            <div class="text-right">
                                <span id="detail-coords" class="font-mono text-[11px] font-bold text-[#375534] block">-</span>
                                <a id="detail-map-link" href="{{ route('public.map') }}" class="text-[10px] text-[#0F2A1D] font-bold hover:underline">
                                    Lihat di Peta Sambas ↗
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Narasi Lengkap Kejadian -->
                    <div class="space-y-1.5">
                        <span class="text-xs font-bold text-[#0F2A1D] block">Deskripsi Kondisi Lapangan:</span>
                        <div class="p-3 rounded-2xl bg-[#F8FAF9] border border-[#AEC3B0]/30 text-xs text-[#0F2A1D] leading-relaxed">
                            <p id="detail-description">-</p>
                        </div>
                    </div>

                    <!-- Blok Catatan Petugas (Jika Ada) -->
                    <div id="detail-note-wrapper" class="hidden space-y-1.5">
                        <span class="text-xs font-bold text-amber-800 block">Catatan Verifikator Desa:</span>
                        <div class="p-3 rounded-2xl bg-amber-50/80 border border-amber-200/70 text-xs text-amber-900 leading-relaxed space-y-1">
                            <p id="detail-note">-</p>
                            <p id="detail-verified-at" class="text-[10px] text-amber-700 font-semibold"></p>
                        </div>
                    </div>

                </div>

                <!-- State Kosong / Belum Ada Laporan Terpilih -->
                <div id="detail-empty" class="hidden py-12 text-center space-y-2">
                    <div class="text-3xl">📋</div>
                    <p class="text-xs font-bold text-[#0F2A1D]">Belum Ada Laporan Terpilih</p>
                    <p class="text-[10px] text-[#6B9071]">Klik salah satu kartu laporan untuk melihat detail lengkap</p>
                </div>

            </div>

        </div>

    </div>

</div>
@endsection

@push('scripts')
<script>
// Data JSON Laporan dari Server
const reportsData = {
    @foreach($reports as $r)
        {{ $r->id }}: {
            id: {{ $r->id }},
            code: "{{ $r->report_code }}",
            status: "{{ $r->status }}",
            statusLabel: "{{ $statusLabels[$r->status] ?? $r->status }}",
            village: "{{ $r->village?->name ?? 'Sambas' }}",
            district: "{{ $r->village?->district?->name ?? 'Sambas' }}",
            waterLevel: "{{ $r->waterLevelLabel() }}",
            description: {!! json_encode($r->description) !!},
            note: {!! json_encode($r->verifier_note ?? '') !!},
            date: "{{ $r->created_at?->format('d M Y · H:i') ?? '-' }}",
            verifiedAt: "{{ $r->verified_at ? $r->verified_at->format('d M Y · H:i') : '' }}",
            lat: "{{ $r->latitude }}",
            lng: "{{ $r->longitude }}",
            photoUrl: "{{ $r->photo_path ? asset('storage/' . $r->photo_path) : '' }}"
        },
    @endforeach
};

let selectedReportId = null;

// Fungsi Pilih & Tampilkan Detail Laporan
function selectReport(id) {
    const data = reportsData[id];
    if (!data) return;

    selectedReportId = id;

    // Highlight Kartu Terpilih
    document.querySelectorAll('.report-card').forEach(card => {
        card.classList.remove('ring-2', 'ring-[#0F2A1D]', 'bg-[#E3EED4]/30');
    });
    const activeCard = document.getElementById(`report-card-${id}`);
    if (activeCard) {
        activeCard.classList.add('ring-2', 'ring-[#0F2A1D]', 'bg-[#E3EED4]/30');
    }

    // Tampilkan Konten Detail
    const detailContent = document.getElementById('detail-content');
    const detailEmpty = document.getElementById('detail-empty');
    if (detailContent) detailContent.classList.remove('hidden');
    if (detailEmpty) detailEmpty.classList.add('hidden');

    // Isi Nilai Parameter
    document.getElementById('detail-code').textContent = data.code;
    document.getElementById('detail-village').textContent = `Desa ${data.village}`;
    document.getElementById('detail-district').textContent = `Kec. ${data.district}`;
    document.getElementById('detail-water').textContent = data.waterLevel;
    document.getElementById('detail-date').textContent = data.date;
    document.getElementById('detail-coords').textContent = `${data.lat}, ${data.lng}`;
    document.getElementById('detail-description').textContent = data.description;

    // Foto Lapangan
    const photoWrapper = document.getElementById('detail-photo-wrapper');
    const photoImg = document.getElementById('detail-photo');
    const photoLink = document.getElementById('detail-photo-link');
    if (data.photoUrl && data.photoUrl.trim() !== '') {
        if (photoImg) photoImg.src = data.photoUrl;
        if (photoLink) photoLink.href = data.photoUrl;
        if (photoWrapper) photoWrapper.classList.remove('hidden');
    } else {
        if (photoWrapper) photoWrapper.classList.add('hidden');
    }

    // Badge Status & Kode Warna
    const badge = document.getElementById('detail-badge');
    if (badge) {
        badge.textContent = data.statusLabel;
        badge.className = 'px-3 py-1 rounded-full text-xs font-black uppercase border ';
        if (data.status === 'terverifikasi') {
            badge.className += 'bg-emerald-100 text-emerald-800 border-emerald-200';
        } else if (data.status === 'ditinjau') {
            badge.className += 'bg-sky-100 text-sky-800 border-sky-200';
        } else if (data.status === 'menunggu') {
            badge.className += 'bg-amber-100 text-amber-800 border-amber-200';
        } else if (data.status === 'ditolak') {
            badge.className += 'bg-red-100 text-red-800 border-red-200';
        } else {
            badge.className += 'bg-[#E3EED4] text-[#0F2A1D] border-[#AEC3B0]';
        }
    }

    // Update Alur Progress Tracker (3 Tahap)
    const step1 = document.getElementById('flow-step-1');
    const step2 = document.getElementById('flow-step-2');
    const step3 = document.getElementById('flow-step-3');
    
    if (step1 && step2 && step3) {
        // Step 1 selalu selesai
        step1.innerHTML = '<span class="w-4 h-4 rounded-full bg-[#0F2A1D] text-white flex items-center justify-center text-[9px]">✓</span> Terkirim';
        step1.className = 'flex items-center gap-1 text-[#0F2A1D] font-bold';

        if (data.status === 'ditinjau') {
            step2.innerHTML = '<span class="w-4 h-4 rounded-full bg-sky-600 text-white flex items-center justify-center text-[9px]">2</span> Pemeriksaan';
            step2.className = 'flex items-center gap-1 text-sky-700 font-bold';
            step3.innerHTML = '<span class="w-4 h-4 rounded-full bg-slate-200 text-slate-500 flex items-center justify-center text-[9px]">3</span> Tayang';
            step3.className = 'flex items-center gap-1 text-slate-400 font-normal';
        } else if (data.status === 'terverifikasi') {
            step2.innerHTML = '<span class="w-4 h-4 rounded-full bg-emerald-600 text-white flex items-center justify-center text-[9px]">✓</span> Diperiksa';
            step2.className = 'flex items-center gap-1 text-emerald-700 font-bold';
            step3.innerHTML = '<span class="w-4 h-4 rounded-full bg-emerald-700 text-white flex items-center justify-center text-[9px]">✓</span> Tayang';
            step3.className = 'flex items-center gap-1 text-emerald-800 font-bold';
        } else if (data.status === 'ditolak') {
            step2.innerHTML = '<span class="w-4 h-4 rounded-full bg-red-600 text-white flex items-center justify-center text-[9px]">✕</span> Ditolak';
            step2.className = 'flex items-center gap-1 text-red-700 font-bold';
            step3.innerHTML = '<span class="w-4 h-4 rounded-full bg-slate-200 text-slate-400 flex items-center justify-center text-[9px]">3</span> Selesai';
            step3.className = 'flex items-center gap-1 text-slate-400 font-normal';
        } else {
            // Menunggu
            step2.innerHTML = '<span class="w-4 h-4 rounded-full bg-amber-500 text-white flex items-center justify-center text-[9px]">2</span> Menunggu';
            step2.className = 'flex items-center gap-1 text-amber-700 font-bold';
            step3.innerHTML = '<span class="w-4 h-4 rounded-full bg-slate-200 text-slate-500 flex items-center justify-center text-[9px]">3</span> Tayang';
            step3.className = 'flex items-center gap-1 text-slate-400 font-normal';
        }
    }

    // Catatan Verifikator
    const noteWrapper = document.getElementById('detail-note-wrapper');
    const noteEl = document.getElementById('detail-note');
    const verifiedAtEl = document.getElementById('detail-verified-at');
    if (data.note && data.note.trim() !== '') {
        if (noteEl) noteEl.textContent = data.note;
        if (verifiedAtEl) {
            verifiedAtEl.textContent = data.verifiedAt ? `Ditinjau pada: ${data.verifiedAt}` : '';
        }
        if (noteWrapper) noteWrapper.classList.remove('hidden');
    } else {
        if (noteWrapper) noteWrapper.classList.add('hidden');
    }
}

// Fungsi Filter Tab Status Cepat (Client-Side)
function filterStatus(status) {
    // Update State Tombol Tab
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.className = 'tab-btn px-3 py-1.5 rounded-xl transition-all whitespace-nowrap text-[#375534] hover:bg-[#E3EED4]/50 cursor-pointer';
    });
    const activeTab = document.getElementById(`tab-${status}`);
    if (activeTab) {
        activeTab.className = 'tab-btn px-3 py-1.5 rounded-xl transition-all whitespace-nowrap bg-[#0F2A1D] text-[#E3EED4] shadow-xs cursor-pointer';
    }

    const cards = document.querySelectorAll('.report-card');
    let visibleCount = 0;
    let firstVisibleId = null;

    cards.forEach(card => {
        const cardStatus = card.dataset.status;
        if (status === 'all' || cardStatus === status) {
            card.classList.remove('hidden');
            visibleCount++;
            if (!firstVisibleId) firstVisibleId = card.dataset.reportId;
        } else {
            card.classList.add('hidden');
        }
    });

    const emptyState = document.getElementById('tab-empty-state');
    if (emptyState) {
        if (visibleCount === 0 && cards.length > 0) {
            emptyState.classList.remove('hidden');
        } else {
            emptyState.classList.add('hidden');
        }
    }

    // Jika ada laporan yang terlihat, pilih yang pertama otomatis
    if (firstVisibleId) {
        selectReport(Number(firstVisibleId));
    }
}

// Inisialisasi Saat Halaman Selesai Dimuat
document.addEventListener('DOMContentLoaded', () => {
    // Pilih laporan pertama secara default jika ada data
    const firstReportId = Object.keys(reportsData)[0];
    if (firstReportId) {
        selectReport(Number(firstReportId));
    } else {
        const detailContent = document.getElementById('detail-content');
        const detailEmpty = document.getElementById('detail-empty');
        if (detailContent) detailContent.classList.add('hidden');
        if (detailEmpty) detailEmpty.classList.remove('hidden');
    }
});
</script>
@endpush
