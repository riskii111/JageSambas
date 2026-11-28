@extends('layouts.app')

@section('title', 'Kelola Akun Operator Desa — Admin BPBD')

@section('content')
<div class="p-6 max-w-6xl mx-auto space-y-5">
    <div>
        <h1 class="text-2xl font-extrabold text-slate-900">Kelola Akun Operator Desa</h1>
        <p class="text-xs text-slate-500">Setiap akun Operator Desa dikunci hanya pada 1 desa wilayah tugasnya</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-7 bg-white border border-slate-200 rounded-3xl p-6 shadow-2xs space-y-3.5">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-extrabold text-slate-900">Daftar Akun Operator Desa Aktif</h2>
                <span class="px-3 py-1 rounded-full bg-[#E4F0E7] text-[#1B6B3A] text-xs font-extrabold">{{ $operators->count() }} Petugas</span>
            </div>

            <div class="space-y-2.5">
                @foreach($operators as $op)
                    @php
                        $parts = preg_split('/\s+/', trim($op->name)) ?: ['O'];
                        $initials = strtoupper(substr($parts[0], 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : ''));
                    @endphp
                    <div class="p-4 rounded-2xl border border-slate-200 bg-slate-50/70 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-full bg-[#E4F0E7] text-[#1B6B3A] flex items-center justify-center text-xs font-extrabold shrink-0">
                                {{ $initials }}
                            </div>
                            <div>
                                <p class="font-extrabold text-sm text-slate-900">{{ $op->name }}</p>
                                <p class="text-xs text-slate-500">{{ $op->email }} · Desa {{ $op->village?->name }} (Kec. {{ $op->village?->district?->name }})</p>
                            </div>
                        </div>
                        <span class="px-3 py-1 rounded-full text-xs font-extrabold {{ $op->is_active ? 'bg-[#E4F0E7] text-[#1B6B3A]' : 'bg-slate-200 text-slate-600' }}">
                            {{ $op->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>
                @endforeach
            </div>

            <div class="p-3.5 rounded-2xl bg-[#F2F8F4] border border-[#C6DACB] text-xs font-bold text-[#1B6B3A]">
                🔒 Setiap akun Operator Desa terkunci hanya pada 1 desa tugasnya (tidak dapat memverifikasi laporan desa lain).
            </div>
        </div>

        <div class="lg:col-span-5 bg-white border border-slate-200 rounded-3xl p-6 shadow-2xs space-y-4">
            <h2 class="text-base font-extrabold text-slate-900">+ Tambah Akun Operator Desa</h2>
            <form method="POST" action="{{ route('bpbd.operator.store') }}" class="space-y-3.5">
                @csrf
                <div>
                    <label class="block text-xs font-extrabold text-slate-700 mb-1">Nama Petugas</label>
                    <input type="text" name="name" required placeholder="Contoh: Suryadi Pratama"
                           class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm bg-slate-50/80">
                </div>
                <div>
                    <label class="block text-xs font-extrabold text-slate-700 mb-1">Email Resmi / Login</label>
                    <input type="email" name="email" required placeholder="operator.pemangkat@jagesambas.test"
                           class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm bg-slate-50/80">
                </div>
                <div>
                    <label class="block text-xs font-extrabold text-slate-700 mb-1">Nomor HP (Opsional)</label>
                    <input type="text" name="phone" placeholder="0852-xxxx-xxxx"
                           class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm bg-slate-50/80">
                </div>
                <div>
                    <label class="block text-xs font-extrabold text-slate-700 mb-1">Desa Wilayah Tugas (193 Desa)</label>
                    <select name="village_id" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm font-semibold bg-slate-50/80">
                        @foreach($villages as $v)
                            <option value="{{ $v->id }}">Desa {{ $v->name }} (Kec. {{ $v->district?->name }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-extrabold text-slate-700 mb-1">Kata Sandi Awal</label>
                    <input type="password" name="password" required placeholder="Minimal 8 karakter"
                           class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm bg-slate-50/80">
                </div>
                <button type="submit" class="w-full py-3 rounded-xl bg-[#14492A] hover:bg-[#0F381F] text-white text-sm font-extrabold shadow-xs transition">
                    Buat Akun Operator Desa
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
