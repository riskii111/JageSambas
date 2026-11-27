@extends('layouts.app')

@section('title', 'Kelola Operator Desa — Admin BPBD')

@section('content')
<div class="max-w-6xl mx-auto px-4 py-6 grid grid-cols-1 lg:grid-cols-2 gap-5">
    <div class="bg-white border border-slate-200 rounded-2xl p-5 space-y-3">
        <h1 class="text-lg font-extrabold text-slate-900">Daftar Akun Operator Desa</h1>
        <div class="space-y-2.5">
            @foreach($operators as $op)
                <div class="p-3 rounded-xl border border-slate-200 bg-slate-50 flex items-center justify-between">
                    <div>
                        <p class="font-bold text-sm text-slate-900">{{ $op->name }}</p>
                        <p class="text-xs text-slate-500">{{ $op->email }} · Desa {{ $op->village?->name }} ({{ $op->village?->district?->name }})</p>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $op->is_active ? 'bg-[#E4F0E7] text-[#1B6B3A]' : 'bg-slate-200 text-slate-600' }}">
                        {{ $op->is_active ? 'Aktif' : 'Nonaktif' }}
                    </span>
                </div>
            @endforeach
        </div>
    </div>

    <div class="bg-white border border-slate-200 rounded-2xl p-5">
        <h2 class="text-lg font-extrabold text-slate-900 mb-3">Tambah Akun Operator Desa</h2>
        <form method="POST" action="{{ route('bpbd.operator.store') }}" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Nama Petugas</label>
                <input type="text" name="name" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Email</label>
                <input type="email" name="email" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">No. HP (Opsional)</label>
                <input type="text" name="phone" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Desa Wilayah Tugas</label>
                <select name="village_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-slate-50">
                    @foreach($villages as $v)
                        <option value="{{ $v->id }}">Desa {{ $v->name }} (Kec. {{ $v->district?->name }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Kata Sandi Awal</label>
                <input type="password" name="password" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <button type="submit" class="w-full py-2.5 rounded-xl bg-[#1B6B3A] text-white text-sm font-bold">Buat Akun Operator</button>
        </form>
    </div>
</div>
@endsection
