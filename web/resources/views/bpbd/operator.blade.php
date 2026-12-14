@extends('layouts.app')

@section('title', 'Manajemen Akun Petugas — Admin BPBD')

@section('content')
<div class="space-y-5 w-full">

    <header class="bg-white border border-[#D4E1EA] rounded-3xl p-3 md:py-2.5 md:px-4 shadow-sm flex items-center justify-between gap-2">
        <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-xl bg-[#062540] text-[#F0A315] flex items-center justify-center font-extrabold shadow-inner shrink-0 border border-[#154466]">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                </svg>
            </div>
            <div>
                <h1 class="text-sm md:text-base font-extrabold text-[#062540] tracking-tight leading-tight">Manajemen Akun Operator Desa &amp; Admin BPBD</h1>
                <p class="text-[10px] md:text-[11px] text-[#587A91] font-medium leading-none">Kelola akses, kredensial, status aktif, dan penugasan petugas resmi JageSambas</p>
            </div>
        </div>

        @include('components.profile-badge')
    </header>

    <div class="bg-white border border-[#D4E1EA] rounded-3xl p-5 shadow-xs space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-[#EAF1F6]">
            <div>
                <h2 class="text-sm font-extrabold text-[#062540]">Daftar Akun Petugas Terdaftar</h2>
                <p class="text-[11px] text-[#587A91]">Total {{ $operators->count() }} akun petugas di Kabupaten Sambas</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="px-2.5 py-1 rounded-full bg-[#FEF6E7] text-[#062540] text-xs font-bold border border-[#F0A315]/45">
                    {{ $operators->where('is_active', true)->count() }} Akun Aktif
                </span>
                <a href="{{ route('bpbd.operator.create') }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-[#DA6D09] hover:bg-[#B85A07] text-white text-xs font-bold shadow-xs transition-colors">
                    + Tambah Petugas &amp; Kode Undangan
                </a>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <input type="text" id="bpbd-op-search" oninput="filterBpbdOperators()"
                   placeholder="Cari nama, email, ID petugas, desa..."
                   class="flex-1 min-w-[180px] rounded-xl border border-[#D4E1EA] px-3 py-1.5 text-xs text-[#062540] bg-[#F4F7FA] placeholder:text-[#587A91] focus:bg-white focus:ring-2 focus:ring-[#216083] outline-none">
            <select id="bpbd-op-role-filter" onchange="filterBpbdOperators()"
                    class="rounded-xl border border-[#D4E1EA] px-2.5 py-1.5 text-xs text-[#062540] bg-white font-semibold focus:ring-2 focus:ring-[#216083] outline-none">
                <option value="">Semua Peran</option>
                <option value="{{ \App\Models\User::ROLE_OPERATOR_DESA }}">Operator Desa</option>
                <option value="{{ \App\Models\User::ROLE_ADMIN_BPBD }}">Admin BPBD</option>
            </select>
            <select id="bpbd-op-status-filter" onchange="filterBpbdOperators()"
                    class="rounded-xl border border-[#D4E1EA] px-2.5 py-1.5 text-xs text-[#062540] bg-white font-semibold focus:ring-2 focus:ring-[#216083] outline-none">
                <option value="">Semua Status</option>
                <option value="1">Aktif</option>
                <option value="0">Nonaktif</option>
            </select>
        </div>

        <div id="bpbd-op-list" class="grid grid-cols-1 lg:grid-cols-2 gap-4 items-stretch">
            @forelse($operators as $op)
                        @php
                            $opSearchText = strtolower(trim($op->name . ' ' . $op->email . ' ' . ($op->officer_id ?? '') . ' ' . ($op->village?->name ?? '') . ' ' . ($op->village?->district?->name ?? '')));
                        @endphp
                        <div class="bpbd-op-card h-full flex flex-col justify-between p-4 rounded-2xl border border-[#D4E1EA] bg-[#F4F7FA] hover:border-[#216083] hover:bg-white transition-all gap-3 shadow-2xs"
                             data-search="{{ $opSearchText }}"
                             data-role="{{ $op->role }}"
                             data-active="{{ $op->is_active ? '1' : '0' }}">
                            <div class="flex items-start justify-between gap-2.5">
                                <div class="flex items-start gap-3 min-w-0 flex-1">
                                    <div class="w-10 h-10 rounded-xl bg-[#EAF1F6] text-[#062540] flex items-center justify-center font-extrabold text-sm border border-[#D4E1EA] shrink-0">
                                        {{ strtoupper(substr($op->name, 0, 2)) }}
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <h3 class="font-extrabold text-sm text-[#062540]">{{ $op->name }}</h3>
                                            <span class="px-2 py-0.5 rounded-full text-[9px] font-black uppercase whitespace-nowrap shrink-0 {{ $op->isAdminBpbd() ? 'bg-[#062540] text-[#FEF6E7]' : 'bg-[#FEF6E7] text-[#062540] border border-[#F0A315]/40' }}">
                                                {{ $op->roleLabel() }}
                                            </span>
                                        </div>
                                        <p class="text-xs text-slate-600 font-medium break-words mt-0.5">{{ $op->email }} · {{ $op->phone ?? 'Tidak ada No. HP' }}</p>
                                        <p class="text-[10px] text-[#154466] font-bold mt-0.5 break-words">
                                            ID Petugas: <span class="font-mono">{{ $op->officer_id ?? '-' }}</span>
                                            @if($op->village)
                                                · Desa {{ $op->village->name }} (Kec. {{ $op->village->district?->name }})
                                            @endif
                                        </p>
                                    </div>
                                </div>
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider shrink-0 {{ $op->is_active ? 'bg-emerald-100 text-emerald-800 border border-emerald-300' : 'bg-red-50 text-red-700 border border-red-200' }}">
                                    {{ $op->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </div>

                            <div class="pt-2 border-t border-[#EAF1F6] flex flex-wrap items-center gap-2">
                                <button type="button" onclick="document.getElementById('op-edit-{{ $op->id }}').classList.toggle('hidden')"
                                        class="px-3 py-1 rounded-xl bg-white border border-[#D4E1EA] hover:border-[#216083] text-[#062540] text-[11px] font-bold cursor-pointer">
                                    Edit Data
                                </button>
                                <button type="button" onclick="document.getElementById('op-reset-{{ $op->id }}').classList.toggle('hidden')"
                                        class="px-3 py-1 rounded-xl bg-white border border-[#D4E1EA] hover:border-[#DA6D09] text-[#DA6D09] text-[11px] font-bold cursor-pointer">
                                    Reset Sandi
                                </button>
                                @if(auth()->id() !== $op->id)
                                    <form method="POST" action="{{ route('bpbd.operator.toggle', $op) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                                class="px-3 py-1 rounded-xl text-[11px] font-bold border cursor-pointer {{ $op->is_active ? 'bg-red-50 border-red-200 text-red-700 hover:bg-red-100' : 'bg-emerald-50 border-emerald-200 text-emerald-700 hover:bg-emerald-100' }}">
                                            {{ $op->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                @else
                                    <span class="text-[10px] text-[#587A91] font-semibold italic">Akun Anda saat ini</span>
                                @endif
                            </div>

                            <!-- Inline Edit -->
                            <form id="op-edit-{{ $op->id }}" method="POST" action="{{ route('bpbd.operator.update', $op) }}" class="hidden bg-white p-3 rounded-2xl border border-[#D4E1EA] space-y-2.5">
                                @csrf
                                @method('PATCH')
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                    <div>
                                        <label class="block text-[10px] font-bold text-[#062540] mb-0.5">Nama</label>
                                        <input type="text" name="name" value="{{ $op->name }}" required class="w-full rounded-xl border border-[#D4E1EA] px-2.5 py-1.5 text-xs">
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-[#062540] mb-0.5">Email</label>
                                        <input type="email" name="email" value="{{ $op->email }}" required class="w-full rounded-xl border border-[#D4E1EA] px-2.5 py-1.5 text-xs">
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-[#062540] mb-0.5">No. HP</label>
                                        <input type="text" name="phone" value="{{ $op->phone }}" class="w-full rounded-xl border border-[#D4E1EA] px-2.5 py-1.5 text-xs">
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-[#062540] mb-0.5">ID Petugas</label>
                                        <input type="text" name="officer_id" value="{{ $op->officer_id }}" class="w-full rounded-xl border border-[#D4E1EA] px-2.5 py-1.5 text-xs font-mono">
                                    </div>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                    <div>
                                        <label class="block text-[10px] font-bold text-[#062540] mb-0.5">Peran</label>
                                        <select name="role" class="w-full rounded-xl border border-[#D4E1EA] px-2.5 py-1.5 text-xs bg-white">
                                            <option value="operator_desa" @selected($op->role === 'operator_desa')>Operator Desa</option>
                                            <option value="admin_bpbd" @selected($op->role === 'admin_bpbd')>Admin BPBD</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-[#062540] mb-0.5">Desa Tugas (untuk Operator Desa)</label>
                                        <select name="village_id" class="w-full rounded-xl border border-[#D4E1EA] px-2.5 py-1.5 text-xs bg-white">
                                            <option value="">-- Tidak terkait desa --</option>
                                            @foreach($villages as $v)
                                                <option value="{{ $v->id }}" @selected($op->village_id === $v->id)>{{ $v->name }} (Kec. {{ $v->district?->name }})</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-[#154466] hover:bg-[#062540] text-white text-xs font-bold cursor-pointer">
                                    Simpan Perubahan
                                </button>
                            </form>

                            <!-- Inline Reset Password -->
                            <form id="op-reset-{{ $op->id }}" method="POST" action="{{ route('bpbd.operator.reset-password', $op) }}" class="hidden bg-white p-3 rounded-2xl border border-amber-200 space-y-2">
                                @csrf
                                @method('PATCH')
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                    <div>
                                        <label class="block text-[10px] font-bold text-[#062540] mb-0.5">Kata Sandi Baru (min. 8 karakter)</label>
                                        <input type="password" name="password" required minlength="8" class="w-full rounded-xl border border-[#D4E1EA] px-2.5 py-1.5 text-xs">
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-[#062540] mb-0.5">Konfirmasi Kata Sandi</label>
                                        <input type="password" name="password_confirmation" required minlength="8" class="w-full rounded-xl border border-[#D4E1EA] px-2.5 py-1.5 text-xs">
                                    </div>
                                </div>
                                <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-[#DA6D09] hover:bg-[#B85A07] text-white text-xs font-bold cursor-pointer">
                                    Reset Kata Sandi
                                </button>
                            </form>
                        </div>
            @empty
                <div class="lg:col-span-2 p-8 text-center text-[#587A91] text-xs">
                    Belum ada akun petugas. Klik "+ Tambah Petugas &amp; Kode Undangan" di atas untuk menambahkan.
                </div>
            @endforelse
        </div>
        <p id="bpbd-op-empty-filter" class="hidden py-6 text-center text-xs text-[#587A91]">
            Tidak ada akun petugas yang sesuai dengan filter pencarian.
        </p>
    </div>

</div>

@push('scripts')
<script>
function filterBpbdOperators() {
    const q = (document.getElementById('bpbd-op-search')?.value || '').toLowerCase().trim();
    const role = document.getElementById('bpbd-op-role-filter')?.value || '';
    const active = document.getElementById('bpbd-op-status-filter')?.value || '';
    const cards = document.querySelectorAll('#bpbd-op-list .bpbd-op-card');
    let visibleCount = 0;

    cards.forEach(card => {
        const matchText = !q || (card.dataset.search || '').includes(q);
        const matchRole = !role || card.dataset.role === role;
        const matchActive = active === '' || card.dataset.active === active;
        const show = matchText && matchRole && matchActive;
        card.classList.toggle('hidden', !show);
        if (show) visibleCount++;
    });

    const emptyEl = document.getElementById('bpbd-op-empty-filter');
    if (emptyEl) emptyEl.classList.toggle('hidden', cards.length === 0 || visibleCount > 0);
}
</script>
@endpush
@endsection
