@extends('layouts.app')

@section('content')
<div class="p-4 lg:p-6 max-w-7xl mx-auto space-y-5">
    {{-- Header --}}
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm flex flex-wrap items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-emerald-50 text-[#1B5E37] border border-emerald-200">
                    Manajemen Otoritas Wilayah Desa
                </span>
                <span class="text-xs text-slate-500">193 Desa · 19 Kecamatan Kab. Sambas</span>
            </div>
            <h1 class="text-xl font-bold text-slate-900 mt-1">Kelola Akun & ID Resmi Operator Desa</h1>
            <p class="text-xs text-slate-500 mt-0.5">
                Setiap akun Operator Desa yang dibuat otomatis mendapatkan Kode Otorisasi Desa (<code class="font-mono-num">OPD-61.01.xx.xxxx</code>) yang wajib digunakan saat login.
            </p>
        </div>

        <div class="px-3.5 py-2 rounded-lg bg-slate-50 border border-slate-200 text-xs">
            <span class="text-[10px] uppercase font-bold text-slate-400 block">Operator Terdaftar</span>
            <span class="text-base font-bold font-mono-num text-slate-900">{{ $operators->count() }} Akun</span>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        {{-- Left: Create Operator Form --}}
        <div class="lg:col-span-5 bg-white rounded-xl border border-slate-200 shadow-sm p-5">
            <h2 class="text-sm font-bold text-slate-900 mb-1">Daftarkan Operator Desa Baru</h2>
            <p class="text-xs text-slate-500 mb-4">Pilih desa tugas untuk membangkitkan Kode Otorisasi Operator Desa secara otomatis.</p>

            <form action="{{ route('bpbd.operator.store') }}" method="POST" class="space-y-3.5 text-xs">
                @csrf
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Wilayah Desa Tugas <span class="text-rose-500">*</span></label>
                    <select name="village_id" id="op-village-select" required onchange="syncOfficerIdPreview(this)" class="w-full rounded-lg border-slate-300 px-3 py-2.5 border bg-white">
                        <option value="" data-adm4="">— Pilih Desa di Kab. Sambas —</option>
                        @foreach($villages as $v)
                            <option value="{{ $v->id }}" data-adm4="{{ $v->code_adm4 }}" {{ old('village_id') == $v->id ? 'selected' : '' }}>
                                [{{ $v->code_adm4 }}] Desa {{ $v->name }} (Kec. {{ $v->district?->name }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="block font-semibold text-slate-700">ID Petugas / Kode Otorisasi Desa</label>
                        <span class="text-[10px] text-emerald-700 font-semibold">Otomatis dari Kode Kemendagri</span>
                    </div>
                    <input type="text" id="op-officer-id" name="officer_id" value="{{ old('officer_id') }}" placeholder="Otomatis: OPD-61.01.xx.xxxx" class="w-full rounded-lg border-slate-300 font-mono-num uppercase px-3 py-2.5 border bg-slate-50">
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Nama Lengkap Petugas / Perangkat Desa <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" value="{{ old('name') }}" required placeholder="Contoh: Operator Desa Sejangkung" class="w-full rounded-lg border-slate-300 px-3 py-2.5 border">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Email Dinas / Login <span class="text-rose-500">*</span></label>
                        <input type="email" name="email" value="{{ old('email') }}" required placeholder="operator.desa@sambas.go.id" class="w-full rounded-lg border-slate-300 px-3 py-2.5 border">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Nomor Telepon / WA</label>
                        <input type="text" name="phone" value="{{ old('phone') }}" placeholder="0812xxxxxxxx" class="w-full rounded-lg border-slate-300 px-3 py-2.5 border">
                    </div>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Kata Sandi Awal <span class="text-rose-500">*</span></label>
                    <div class="relative">
                        <input type="password" id="op-password" name="password" required minlength="6" placeholder="Minimal 6 karakter" class="w-full rounded-lg border-slate-300 pl-3 pr-10 py-2.5 border">
                        <button type="button" onclick="togglePassword('op-password', this)" aria-label="Lihat Kata Sandi" class="absolute inset-y-0 right-0 px-3 flex items-center text-slate-400 hover:text-slate-700 transition">
                            <svg class="w-4 h-4 eye-open" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg class="w-4 h-4 eye-closed hidden" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                        </button>
                    </div>
                </div>

                <button type="submit" class="w-full py-2.5 px-4 rounded-lg bg-[#1B5E37] hover:bg-[#14492A] text-white font-semibold shadow-sm transition">
                    Simpan & Aktifkan Akun Operator Desa
                </button>
            </form>
        </div>

        {{-- Right: Operators Table --}}
        <div class="lg:col-span-7 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-700">Daftar Akun Operator Desa Aktif</h2>
                <span class="text-[11px] text-slate-500">Wajib Login dengan ID Petugas</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead class="bg-slate-100 text-slate-600 uppercase text-[10px] font-bold tracking-wider">
                        <tr>
                            <th class="py-3 px-4 border-b border-slate-200">ID Petugas Resmi</th>
                            <th class="py-3 px-4 border-b border-slate-200">Nama Petugas</th>
                            <th class="py-3 px-4 border-b border-slate-200">Email Login</th>
                            <th class="py-3 px-4 border-b border-slate-200">Wilayah Desa & Kecamatan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse($operators as $op)
                            <tr class="hover:bg-slate-50/80">
                                <td class="py-3 px-4">
                                    <span class="font-mono-num font-bold text-[#14492A] bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded">
                                        {{ $op->officer_id ?: ('OPD-' . ($op->village?->code_adm4 ?? '-')) }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 font-bold text-slate-900">
                                    {{ $op->name }}
                                    @if($op->phone)
                                        <span class="block text-[11px] font-normal font-mono-num text-slate-500">{{ $op->phone }}</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 font-mono-num text-slate-700">{{ $op->email }}</td>
                                <td class="py-3 px-4">
                                    <span class="font-semibold text-slate-800">Desa {{ $op->village?->name ?? '-' }}</span>
                                    <span class="block text-[11px] text-slate-500">Kec. {{ $op->village?->district?->name ?? '-' }} ({{ $op->village?->code_adm4 }})</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-8 text-center text-slate-500">Belum ada akun Operator Desa terdaftar.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
    function syncOfficerIdPreview(selectEl) {
        const opt = selectEl.options[selectEl.selectedIndex];
        const adm4 = opt ? opt.getAttribute('data-adm4') : '';
        if (adm4) {
            document.getElementById('op-officer-id').value = 'OPD-' + adm4;
        }
    }

    function togglePassword(inputId, btn) {
        const input = document.getElementById(inputId);
        const isHidden = input.type === 'password';
        input.type = isHidden ? 'text' : 'password';
        btn.querySelector('.eye-open').classList.toggle('hidden', isHidden);
        btn.querySelector('.eye-closed').classList.toggle('hidden', !isHidden);
    }
</script>
@endsection
