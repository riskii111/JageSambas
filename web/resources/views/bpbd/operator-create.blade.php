@extends('layouts.app')

@section('title', 'Tambah Petugas & Kode Undangan — Admin BPBD')

@section('content')
<div class="space-y-5 w-full">

    <header class="bg-white border border-[#D4E1EA] rounded-3xl p-3 md:py-2.5 md:px-4 shadow-sm flex flex-wrap items-center justify-between gap-2">
        <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-xl bg-[#062540] text-[#F0A315] flex items-center justify-center font-extrabold shadow-inner shrink-0 border border-[#154466]">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
                </svg>
            </div>
            <div>
                <h1 class="text-sm md:text-base font-extrabold text-[#062540] tracking-tight leading-tight">Tambah Petugas &amp; Kode Undangan</h1>
                <p class="text-[10px] md:text-[11px] text-[#587A91] font-medium leading-none">Buat akun petugas resmi atau kelola kode undangan registrasi mandiri</p>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('bpbd.operator') }}"
               class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-[#EAF1F6] hover:bg-[#D4E1EA]/70 border border-[#D4E1EA] text-[#062540] text-xs font-bold transition-colors">
                ← Kembali ke Daftar Petugas
            </a>
            @include('components.profile-badge')
        </div>
    </header>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <!-- KOLOM KIRI: FORM BUAT AKUN PETUGAS RESMI -->
        <div class="lg:col-span-7">
            <div class="bg-white border border-[#D4E1EA] rounded-3xl p-5 md:p-6 shadow-xs space-y-4">
                <div class="pb-2 border-b border-[#EAF1F6]">
                    <h2 class="text-sm font-extrabold text-[#062540]">Tambah Akun Petugas Resmi</h2>
                    <p class="text-[11px] text-[#587A91]">Buat akun Operator Desa atau Admin BPBD baru (otomatis terverifikasi)</p>
                </div>

                <form method="POST" action="{{ route('bpbd.operator.store') }}" class="space-y-3.5">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-[#062540] mb-1">Peran Akun Petugas</label>
                        <select id="create-op-role" name="role" onchange="toggleOperatorVillageField()" class="w-full rounded-xl border border-[#D4E1EA] px-3 py-2 text-xs text-[#062540] bg-white focus:ring-2 focus:ring-[#216083] outline-none">
                            <option value="operator_desa" @selected(old('role', 'operator_desa') === 'operator_desa')>Operator Desa</option>
                            <option value="admin_bpbd" @selected(old('role') === 'admin_bpbd')>Admin BPBD Kabupaten</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#062540] mb-1">Nama Lengkap Petugas</label>
                        <input type="text" name="name" value="{{ old('name') }}" required placeholder="Contoh: Hendra Saputra"
                               class="w-full rounded-xl border border-[#D4E1EA] px-3 py-2 text-xs text-[#062540] placeholder:text-[#587A91] focus:ring-2 focus:ring-[#216083] outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#062540] mb-1">Email Resmi / Login</label>
                        <input type="email" name="email" value="{{ old('email') }}" required placeholder="operator.tebas@jagesambas.id"
                               class="w-full rounded-xl border border-[#D4E1EA] px-3 py-2 text-xs text-[#062540] placeholder:text-[#587A91] focus:ring-2 focus:ring-[#216083] outline-none">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-[#062540] mb-1">No. WhatsApp / HP</label>
                            <input type="text" name="phone" value="{{ old('phone') }}" placeholder="0812xxxxxxxx"
                                   class="w-full rounded-xl border border-[#D4E1EA] px-3 py-2 text-xs text-[#062540] focus:ring-2 focus:ring-[#216083] outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-[#062540] mb-1">ID Petugas (Opsional)</label>
                            <input type="text" name="officer_id" value="{{ old('officer_id') }}" placeholder="Otomatis jika kosong"
                                   class="w-full rounded-xl border border-[#D4E1EA] px-3 py-2 text-xs font-mono text-[#062540] focus:ring-2 focus:ring-[#216083] outline-none">
                        </div>
                    </div>

                    <div id="create-op-village-wrapper">
                        <label for="bpbd-op-village_search" class="block text-xs font-bold text-[#062540] mb-1">Desa Wilayah Tugas (Kab. Sambas)</label>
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
                        <label class="block text-xs font-bold text-[#062540] mb-1">Kata Sandi Awal</label>
                        <input type="password" name="password" required minlength="8" placeholder="Minimal 8 karakter"
                               class="w-full rounded-xl border border-[#D4E1EA] px-3 py-2 text-xs text-[#062540] placeholder:text-[#587A91] focus:ring-2 focus:ring-[#216083] outline-none">
                    </div>

                    <button type="submit"
                            class="w-full py-2.5 rounded-xl bg-[#DA6D09] hover:bg-[#B85A07] text-white text-xs font-black shadow-sm transition-all cursor-pointer">
                        Buat Akun Petugas
                    </button>
                </form>
            </div>
        </div>

        <!-- KOLOM KANAN: KARTU KONTROL KODE UNDANGAN -->
        <div class="lg:col-span-5">
            <div class="bg-white border border-[#D4E1EA] rounded-3xl p-5 md:p-6 shadow-xs space-y-4">
                <div class="pb-2 border-b border-[#EAF1F6]">
                    <h2 class="text-sm font-extrabold text-[#062540]">Kode Undangan Registrasi Mandiri</h2>
                    <p class="text-[11px] text-[#587A91]">Atur, acak ulang, atau nonaktifkan kode khusus untuk pendaftaran mandiri di halaman login/register.</p>
                </div>

                @php
                    $codeBlocks = [
                        [
                            'role' => \App\Models\User::ROLE_OPERATOR_DESA,
                            'title' => 'Operator Desa',
                            'inputId' => 'reg-code-operator',
                            'value' => $registrationCodes[\App\Models\User::ROLE_OPERATOR_DESA] ?? '',
                        ],
                        [
                            'role' => \App\Models\User::ROLE_ADMIN_BPBD,
                            'title' => 'Admin BPBD',
                            'inputId' => 'reg-code-bpbd',
                            'value' => $registrationCodes[\App\Models\User::ROLE_ADMIN_BPBD] ?? '',
                        ],
                    ];
                @endphp

                <div class="space-y-3">
                    @foreach($codeBlocks as $block)
                        @php $isCodeActive = $block['value'] !== ''; @endphp
                        <form method="POST" action="{{ route('bpbd.operator.registration-code') }}" class="p-3.5 rounded-2xl border border-[#D4E1EA] bg-[#F4F7FA] space-y-2.5">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="role" value="{{ $block['role'] }}">

                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-extrabold text-[#062540]">{{ $block['title'] }}</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider {{ $isCodeActive ? 'bg-emerald-100 text-emerald-800 border border-emerald-300' : 'bg-red-50 text-red-700 border border-red-200' }}">
                                    {{ $isCodeActive ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </div>

                            <div class="flex items-center gap-1.5">
                                <div class="relative flex-1">
                                    <input
                                        type="password"
                                        id="{{ $block['inputId'] }}"
                                        name="code"
                                        value="{{ $block['value'] }}"
                                        minlength="6"
                                        maxlength="60"
                                        autocomplete="off"
                                        placeholder="Minimal 6 karakter (kosong = nonaktif)"
                                        class="w-full rounded-xl border border-[#D4E1EA] bg-white pl-3 pr-9 py-1.5 text-xs font-mono text-[#062540] placeholder:text-[#587A91] focus:ring-2 focus:ring-[#216083] outline-none"
                                    >
                                    <button type="button" onclick="toggleRegCodeVisibility('{{ $block['inputId'] }}', this)" aria-label="Lihat atau sembunyikan kode" class="absolute inset-y-0 right-0 px-2.5 flex items-center text-slate-400 hover:text-[#062540] cursor-pointer">
                                        <svg class="w-4 h-4 eye-open" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                        <svg class="w-4 h-4 eye-closed hidden" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                                    </button>
                                </div>
                                @if($isCodeActive)
                                    <button type="button" onclick="copyRegCode('{{ $block['inputId'] }}', this)" class="px-2.5 py-1.5 rounded-xl bg-white border border-[#D4E1EA] hover:border-[#216083] text-[#062540] text-[11px] font-bold cursor-pointer shrink-0">
                                        Salin
                                    </button>
                                @endif
                            </div>

                            <div class="flex flex-wrap items-center gap-1.5">
                                <button type="submit" name="action" value="save" class="px-3 py-1 rounded-xl bg-[#154466] hover:bg-[#062540] text-white text-[11px] font-bold cursor-pointer">
                                    Simpan
                                </button>
                                <button type="submit" name="action" value="rotate" formnovalidate class="px-3 py-1 rounded-xl bg-white border border-[#D4E1EA] hover:border-[#216083] text-[#062540] text-[11px] font-bold cursor-pointer">
                                    Acak Otomatis
                                </button>
                                @if($isCodeActive)
                                    <button type="submit" name="action" value="disable" formnovalidate class="px-3 py-1 rounded-xl bg-red-50 border border-red-200 hover:bg-red-100 text-red-700 text-[11px] font-bold cursor-pointer">
                                        Nonaktifkan
                                    </button>
                                @endif
                            </div>
                        </form>
                    @endforeach
                </div>

                <p class="p-2.5 rounded-xl bg-[#FEF6E7] border border-[#F0A315]/35 text-[10px] text-[#062540] leading-relaxed">
                    Perubahan langsung berlaku seketika dan menimpa kode di <code class="font-mono font-bold text-[#154466]">.env</code>. Jika kode diganti atau dinonaktifkan, kode lama otomatis tidak bisa dipakai lagi.
                </p>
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
function toggleRegCodeVisibility(inputId, btn) {
    const input = document.getElementById(inputId);
    if (!input) return;
    const isHidden = input.type === 'password';
    input.type = isHidden ? 'text' : 'password';
    btn.querySelector('.eye-open').classList.toggle('hidden', isHidden);
    btn.querySelector('.eye-closed').classList.toggle('hidden', !isHidden);
}
function copyRegCode(inputId, btn) {
    const input = document.getElementById(inputId);
    if (!input || !input.value) return;
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(input.value).then(() => {
            const prev = btn.textContent;
            btn.textContent = 'Tersalin';
            setTimeout(() => { btn.textContent = prev; }, 1500);
        });
    }
}
document.addEventListener('DOMContentLoaded', toggleOperatorVillageField);
</script>
@endpush
@endsection
