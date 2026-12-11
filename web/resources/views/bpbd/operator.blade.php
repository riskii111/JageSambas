@extends('layouts.app')

@section('title', 'Manajemen Akun Petugas — Admin BPBD')

@section('content')
<div class="space-y-5 w-full">

    <header class="bg-white border border-[#C2CCDF] rounded-3xl p-3 md:py-2.5 md:px-4 shadow-sm flex items-center justify-between gap-2">
        <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-xl bg-[#1F2C5D] text-white flex items-center justify-center font-extrabold shadow-inner shrink-0 border border-[#3A539F]/40">
                <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                </svg>
            </div>
            <div>
                <h1 class="text-sm md:text-base font-extrabold text-[#1F2C5D] tracking-tight leading-tight">Manajemen Akun Operator Desa &amp; Admin BPBD</h1>
                <p class="text-[10px] md:text-[11px] text-[#829FB6] font-medium leading-none">Kelola akses, kredensial, status aktif, dan penugasan petugas resmi JageSambas</p>
            </div>
        </div>

        @include('components.profile-badge')
    </header>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <!-- KOLOM KIRI: DAFTAR PETUGAS -->
        <div class="lg:col-span-7 space-y-4">
            <div class="bg-white border border-[#C2CCDF] rounded-3xl p-5 shadow-xs space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-[#EEF2F8]">
                    <div>
                        <h2 class="text-sm font-extrabold text-[#1F2C5D]">Daftar Akun Petugas Terdaftar</h2>
                        <p class="text-[11px] text-[#829FB6]">Total {{ $operators->count() }} akun petugas di Kabupaten Sambas</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full bg-[#EEF2F8] text-[#3A539F] text-xs font-bold border border-[#C2CCDF]">
                        {{ $operators->where('is_active', true)->count() }} Akun Aktif
                    </span>
                </div>

                <div class="space-y-3 max-h-[calc(100vh-230px)] overflow-y-auto pr-1">
                    @forelse($operators as $op)
                        <div class="p-4 rounded-2xl border border-[#C2CCDF]/80 bg-[#F7F9FC] hover:border-[#3A539F]/60 hover:bg-white transition-all space-y-3 shadow-2xs">
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-xl bg-[#EEF2F8] text-[#1F2C5D] flex items-center justify-center font-extrabold text-sm border border-[#C2CCDF] shrink-0">
                                        {{ strtoupper(substr($op->name, 0, 2)) }}
                                    </div>
                                    <div>
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <h3 class="font-extrabold text-sm text-[#1F2C5D]">{{ $op->name }}</h3>
                                            <span class="px-2 py-0.5 rounded-full text-[9px] font-black uppercase {{ $op->isAdminBpbd() ? 'bg-[#1F2C5D] text-white' : 'bg-[#EEF2F8] text-[#3A539F] border border-[#C2CCDF]' }}">
                                                {{ $op->roleLabel() }}
                                            </span>
                                        </div>
                                        <p class="text-xs text-slate-600 font-medium">{{ $op->email }} · {{ $op->phone ?? 'Tidak ada No. HP' }}</p>
                                        <p class="text-[10px] text-[#3A539F] font-bold mt-0.5">
                                            ID Petugas: <span class="font-mono">{{ $op->officer_id ?? '-' }}</span>
                                            @if($op->village)
                                                · Desa {{ $op->village->name }} (Kec. {{ $op->village->district?->name }})
                                            @endif
                                        </p>
                                    </div>
                                </div>
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider {{ $op->is_active ? 'bg-emerald-100 text-emerald-800 border border-emerald-300' : 'bg-red-50 text-red-700 border border-red-200' }}">
                                    {{ $op->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </div>

                            <div class="pt-2 border-t border-[#EEF2F8] flex flex-wrap items-center gap-2">
                                <button type="button" onclick="document.getElementById('op-edit-{{ $op->id }}').classList.toggle('hidden')"
                                        class="px-3 py-1 rounded-xl bg-white border border-[#C2CCDF] hover:border-[#3A539F] text-[#1F2C5D] text-[11px] font-bold cursor-pointer">
                                    Edit Data
                                </button>
                                <button type="button" onclick="document.getElementById('op-reset-{{ $op->id }}').classList.toggle('hidden')"
                                        class="px-3 py-1 rounded-xl bg-white border border-[#C2CCDF] hover:border-amber-500 text-amber-700 text-[11px] font-bold cursor-pointer">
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
                                    <span class="text-[10px] text-[#829FB6] font-semibold italic">Akun Anda saat ini</span>
                                @endif
                            </div>

                            <!-- Inline Edit -->
                            <form id="op-edit-{{ $op->id }}" method="POST" action="{{ route('bpbd.operator.update', $op) }}" class="hidden bg-white p-3 rounded-2xl border border-[#C2CCDF] space-y-2.5">
                                @csrf
                                @method('PATCH')
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                    <div>
                                        <label class="block text-[10px] font-bold text-[#1F2C5D] mb-0.5">Nama</label>
                                        <input type="text" name="name" value="{{ $op->name }}" required class="w-full rounded-xl border border-[#C2CCDF] px-2.5 py-1.5 text-xs">
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-[#1F2C5D] mb-0.5">Email</label>
                                        <input type="email" name="email" value="{{ $op->email }}" required class="w-full rounded-xl border border-[#C2CCDF] px-2.5 py-1.5 text-xs">
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-[#1F2C5D] mb-0.5">No. HP</label>
                                        <input type="text" name="phone" value="{{ $op->phone }}" class="w-full rounded-xl border border-[#C2CCDF] px-2.5 py-1.5 text-xs">
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-[#1F2C5D] mb-0.5">ID Petugas</label>
                                        <input type="text" name="officer_id" value="{{ $op->officer_id }}" class="w-full rounded-xl border border-[#C2CCDF] px-2.5 py-1.5 text-xs font-mono">
                                    </div>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                    <div>
                                        <label class="block text-[10px] font-bold text-[#1F2C5D] mb-0.5">Peran</label>
                                        <select name="role" class="w-full rounded-xl border border-[#C2CCDF] px-2.5 py-1.5 text-xs bg-white">
                                            <option value="operator_desa" @selected($op->role === 'operator_desa')>Operator Desa</option>
                                            <option value="admin_bpbd" @selected($op->role === 'admin_bpbd')>Admin BPBD</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-[#1F2C5D] mb-0.5">Desa Tugas (untuk Operator Desa)</label>
                                        <select name="village_id" class="w-full rounded-xl border border-[#C2CCDF] px-2.5 py-1.5 text-xs bg-white">
                                            <option value="">-- Tidak terkait desa --</option>
                                            @foreach($villages as $v)
                                                <option value="{{ $v->id }}" @selected($op->village_id === $v->id)>{{ $v->name }} (Kec. {{ $v->district?->name }})</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-[#3A539F] hover:bg-[#1F2C5D] text-white text-xs font-bold cursor-pointer">
                                    Simpan Perubahan
                                </button>
                            </form>

                            <!-- Inline Reset Password -->
                            <form id="op-reset-{{ $op->id }}" method="POST" action="{{ route('bpbd.operator.reset-password', $op) }}" class="hidden bg-white p-3 rounded-2xl border border-amber-200 space-y-2">
                                @csrf
                                @method('PATCH')
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                    <div>
                                        <label class="block text-[10px] font-bold text-[#1F2C5D] mb-0.5">Kata Sandi Baru (min. 8 karakter)</label>
                                        <input type="password" name="password" required minlength="8" class="w-full rounded-xl border border-[#C2CCDF] px-2.5 py-1.5 text-xs">
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-[#1F2C5D] mb-0.5">Konfirmasi Kata Sandi</label>
                                        <input type="password" name="password_confirmation" required minlength="8" class="w-full rounded-xl border border-[#C2CCDF] px-2.5 py-1.5 text-xs">
                                    </div>
                                </div>
                                <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold cursor-pointer">
                                    Reset Kata Sandi
                                </button>
                            </form>
                        </div>
                    @empty
                        <div class="p-8 text-center text-[#829FB6] text-xs">
                            Belum ada akun petugas. Silakan tambahkan pada form di sisi kanan.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- KOLOM KANAN: FORM BUAT AKUN PETUGAS -->
        <div class="lg:col-span-5 lg:sticky lg:top-4">
            <div class="bg-white border border-[#C2CCDF] rounded-3xl p-5 md:p-6 shadow-xs space-y-4">
                <div class="pb-2 border-b border-[#EEF2F8]">
                    <h2 class="text-sm font-extrabold text-[#1F2C5D]">Tambah Akun Petugas Resmi</h2>
                    <p class="text-[11px] text-[#829FB6]">Buat akun Operator Desa atau Admin BPBD baru (otomatis terverifikasi)</p>
                </div>

                <form method="POST" action="{{ route('bpbd.operator.store') }}" class="space-y-3.5">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-[#1F2C5D] mb-1">Peran Akun Petugas</label>
                        <select id="create-op-role" name="role" onchange="toggleOperatorVillageField()" class="w-full rounded-xl border border-[#C2CCDF] px-3 py-2 text-xs text-[#1F2C5D] bg-white focus:ring-2 focus:ring-[#3A539F] outline-none">
                            <option value="operator_desa" @selected(old('role', 'operator_desa') === 'operator_desa')>Operator Desa</option>
                            <option value="admin_bpbd" @selected(old('role') === 'admin_bpbd')>Admin BPBD Kabupaten</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#1F2C5D] mb-1">Nama Lengkap Petugas</label>
                        <input type="text" name="name" value="{{ old('name') }}" required placeholder="Contoh: Hendra Saputra"
                               class="w-full rounded-xl border border-[#C2CCDF] px-3 py-2 text-xs text-[#1F2C5D] placeholder:text-[#829FB6] focus:ring-2 focus:ring-[#3A539F] outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#1F2C5D] mb-1">Email Resmi / Login</label>
                        <input type="email" name="email" value="{{ old('email') }}" required placeholder="operator.tebas@jagesambas.id"
                               class="w-full rounded-xl border border-[#C2CCDF] px-3 py-2 text-xs text-[#1F2C5D] placeholder:text-[#829FB6] focus:ring-2 focus:ring-[#3A539F] outline-none">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-[#1F2C5D] mb-1">No. WhatsApp / HP</label>
                            <input type="text" name="phone" value="{{ old('phone') }}" placeholder="0812xxxxxxxx"
                                   class="w-full rounded-xl border border-[#C2CCDF] px-3 py-2 text-xs text-[#1F2C5D] focus:ring-2 focus:ring-[#3A539F] outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-[#1F2C5D] mb-1">ID Petugas (Opsional)</label>
                            <input type="text" name="officer_id" value="{{ old('officer_id') }}" placeholder="Otomatis jika kosong"
                                   class="w-full rounded-xl border border-[#C2CCDF] px-3 py-2 text-xs font-mono text-[#1F2C5D] focus:ring-2 focus:ring-[#3A539F] outline-none">
                        </div>
                    </div>

                    <div id="create-op-village-wrapper">
                        <label for="bpbd-op-village_search" class="block text-xs font-bold text-[#1F2C5D] mb-1">Desa Wilayah Tugas (Kab. Sambas)</label>
                        @include('components.village-search', [
                            'id' => 'bpbd-op-village',
                            'name' => 'village_id',
                            'villages' => $villages,
                            'selected' => old('village_id'),
                            'required' => false,
                            'theme' => 'bpbd',
                            'placeholder' => 'Cari desa tugas di Kab. Sambas...',
                        ])
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#1F2C5D] mb-1">Kata Sandi Awal</label>
                        <input type="password" name="password" required minlength="8" placeholder="Minimal 8 karakter"
                               class="w-full rounded-xl border border-[#C2CCDF] px-3 py-2 text-xs text-[#1F2C5D] placeholder:text-[#829FB6] focus:ring-2 focus:ring-[#3A539F] outline-none">
                    </div>

                    <button type="submit"
                            class="w-full py-2.5 rounded-xl bg-[#3A539F] hover:bg-[#1F2C5D] text-white text-xs font-black shadow-sm transition-all cursor-pointer">
                        Buat Akun Petugas
                    </button>
                </form>
            </div>
        </div>

    </div>

</div>

@push('scripts')
<script>
function toggleOperatorVillageField() {
    const roleSelect = document.getElementById('create-op-role');
    const wrapper = document.getElementById('create-op-village-wrapper');
    if (!roleSelect || !wrapper) return;
    wrapper.classList.toggle('hidden', roleSelect.value === 'admin_bpbd');
}
document.addEventListener('DOMContentLoaded', toggleOperatorVillageField);
</script>
@endpush
@endsection
