@extends('layouts.app')

@section('content')
@php
    $initialRegMode = old('register_mode', $errors->has('agency_code') ? 'petugas' : 'warga');
    $initialRole = old('role', 'operator_desa');
@endphp

<div class="min-h-[calc(100vh-120px)] flex items-center justify-center p-4 lg:p-8">
    <div class="w-full max-w-2xl bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden p-7 lg:p-9">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-5 mb-5">
            <div>
                <span id="reg-badge-label" class="text-[11px] uppercase tracking-wider font-bold text-[#1B5E37] bg-emerald-50 border border-emerald-200 px-2.5 py-1 rounded">
                    {{ $initialRegMode === 'petugas' ? 'Registrasi Petugas Resmi' : 'Registrasi Warga Pelapor' }}
                </span>
                <h1 id="reg-heading-title" class="text-xl lg:text-2xl font-bold text-slate-900 mt-2">
                    {{ $initialRegMode === 'petugas' ? 'Daftar Akun Petugas Desa / BPBD' : 'Daftar Akun Warga JageSambas' }}
                </h1>
                <p id="reg-heading-desc" class="text-xs text-slate-500 mt-0.5">
                    {{ $initialRegMode === 'petugas' ? 'Dapatkan ID Petugas Resmi (OPD-61.01.xx.xxxx / PUSDALOPS-6101-xxx) & kode verifikasi OTP via email.' : 'Pantau riwayat laporan banjir dan status verifikasi dari Operator Desa secara transparan.' }}
                </p>
            </div>
            <a href="{{ route('login') }}" class="text-xs font-semibold text-[#1B5E37] hover:underline">Sudah punya akun? Masuk</a>
        </div>

        {{-- 2-Tab Switcher: Warga vs Petugas Desa / BPBD --}}
        <div class="grid grid-cols-2 gap-1.5 p-1 bg-slate-100 border border-slate-200 rounded-lg mb-5 text-xs font-semibold">
            <button type="button" id="reg-tab-warga" onclick="setRegisterMode('warga')" class="py-2 px-3 rounded-md transition flex items-center justify-center gap-1.5">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                <span>Daftar Warga Pelapor</span>
            </button>
            <button type="button" id="reg-tab-petugas" onclick="setRegisterMode('petugas')" class="py-2 px-3 rounded-md transition flex items-center justify-center gap-1.5">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 2L4 5v6.09c0 5.05 3.41 9.76 8 10.91 4.59-1.15 8-5.86 8-10.91V5l-8-3z"/></svg>
                <span>Daftar Petugas Desa / BPBD</span>
            </button>
        </div>

        <form action="{{ route('register') }}" method="POST" class="space-y-4">
            @csrf
            <input type="hidden" name="register_mode" id="register-mode-input" value="{{ $initialRegMode }}">

            {{-- Officer Role & Generated Officer ID Panel (Visible only in Petugas Mode) --}}
            <div id="petugas-config-wrap" class="{{ $initialRegMode === 'petugas' ? '' : 'hidden' }} bg-emerald-50/60 border border-emerald-200 rounded-xl p-4 space-y-3.5">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-[#14492A] mb-1">Jabatan / Peran Petugas <span class="text-rose-500">*</span></label>
                        <select name="role" id="reg-role-select" onchange="syncRegOfficerPreview()" class="w-full rounded-lg border-slate-300 text-xs font-semibold px-3 py-2.5 border bg-white focus:border-[#1B5E37] focus:outline-none">
                            <option value="operator_desa" {{ $initialRole === 'operator_desa' ? 'selected' : '' }}>Operator Desa (193 Desa)</option>
                            <option value="admin_bpbd" {{ $initialRole === 'admin_bpbd' ? 'selected' : '' }}>Admin Pusdalops BPBD Kab. Sambas</option>
                        </select>
                    </div>
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="block text-xs font-bold text-[#14492A]">ID Petugas Resmi (Otomatis)</label>
                            <span class="text-[10px] font-semibold text-emerald-700">Dikirim juga ke Email OTP</span>
                        </div>
                        <input
                            type="text"
                            name="officer_id"
                            id="reg-officer-id"
                            value="{{ old('officer_id') }}"
                            placeholder="Otomatis: OPD-61.01.xx.xxxx"
                            class="w-full rounded-lg border-slate-300 text-xs font-mono-num uppercase px-3 py-2.5 border bg-white focus:border-[#1B5E37] focus:outline-none"
                        >
                    </div>
                </div>

                <div class="pt-2 border-t border-emerald-200/80">
                    <div class="flex items-center justify-between mb-1">
                        <label for="reg-agency-code" class="block text-xs font-bold text-[#14492A]">
                            Kode Otorisasi Instansi BPBD (Kunci Keamanan SK Petugas) <span class="text-rose-500">*</span>
                        </label>
                        <button type="button" onclick="document.getElementById('reg-agency-code').value='BPBD-SAMBAS-2026'" class="text-[10px] font-bold text-[#1B5E37] hover:underline">
                            Isi Kode Pengujian (BPBD-SAMBAS-2026)
                        </button>
                    </div>
                    <div class="relative">
                        <input
                            type="password"
                            name="agency_code"
                            id="reg-agency-code"
                            placeholder="Masukkan Kode Otorisasi Resmi Pusdalops BPBD"
                            class="w-full rounded-lg border-slate-300 text-xs font-mono-num uppercase pl-3 pr-10 py-2.5 border bg-white focus:border-[#1B5E37] focus:outline-none"
                        >
                        <button type="button" onclick="togglePassword('reg-agency-code', this)" aria-label="Lihat Kode Otorisasi" class="absolute inset-y-0 right-0 px-3 flex items-center text-slate-400 hover:text-slate-700 transition">
                            <svg class="w-4 h-4 eye-open" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg class="w-4 h-4 eye-closed hidden" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                        </button>
                    </div>
                    <p class="text-[11px] text-slate-600 mt-1 leading-snug">
                        Mencegah masyarakat umum mendaftar sebagai petugas. Hanya pemegang Kode Otorisasi SK BPBD (<code class="font-mono-num font-bold text-[#14492A]">BPBD-SAMBAS-2026</code>) yang dapat membuat akun Operator Desa atau Admin BPBD.
                    </p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Lengkap <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" value="{{ old('name') }}" required placeholder="Contoh: Hendra Wijaya" class="w-full rounded-lg border-slate-300 text-sm px-3.5 py-2.5 border focus:border-[#1B5E37] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nomor HP / WhatsApp <span class="text-rose-500">*</span></label>
                    <input type="text" name="phone" value="{{ old('phone') }}" required placeholder="0812xxxxxxxx" class="w-full rounded-lg border-slate-300 text-sm px-3.5 py-2.5 border focus:border-[#1B5E37] focus:outline-none">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Alamat Email (Untuk Terima Kode OTP) <span class="text-rose-500">*</span></label>
                    <input type="email" name="email" value="{{ old('email') }}" required placeholder="nama@gmail.com" class="w-full rounded-lg border-slate-300 text-sm px-3.5 py-2.5 border focus:border-[#1B5E37] focus:outline-none">
                </div>
                <div id="reg-village-wrap">
                    <label id="reg-village-label" class="block text-xs font-semibold text-slate-700 mb-1.5">Desa Domisili di Kab. Sambas <span class="text-rose-500">*</span></label>
                    <select name="village_id" id="reg-village-select" onchange="syncRegOfficerPreview()" class="w-full rounded-lg border-slate-300 text-sm px-3 py-2.5 border bg-white focus:border-[#1B5E37] focus:outline-none">
                        <option value="" data-adm4="">— Pilih Desa di Kab. Sambas —</option>
                        @foreach($districts as $d)
                            <optgroup label="Kecamatan {{ $d->name }}">
                                @foreach($d->villages as $v)
                                    <option value="{{ $v->id }}" data-adm4="{{ $v->code_adm4 }}" {{ old('village_id') == $v->id ? 'selected' : '' }}>
                                        [{{ $v->code_adm4 }}] Desa {{ $v->name }}
                                    </option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Kata Sandi <span class="text-rose-500">*</span></label>
                    <div class="relative">
                        <input type="password" id="reg-password" name="password" required minlength="6" placeholder="Minimal 6 karakter" class="w-full rounded-lg border-slate-300 text-sm pl-3.5 pr-10 py-2.5 border focus:border-[#1B5E37] focus:outline-none">
                        <button type="button" onclick="togglePassword('reg-password', this)" aria-label="Lihat Kata Sandi" class="absolute inset-y-0 right-0 px-3 flex items-center text-slate-400 hover:text-slate-700 transition">
                            <svg class="w-4 h-4 eye-open" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg class="w-4 h-4 eye-closed hidden" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                        </button>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Konfirmasi Kata Sandi <span class="text-rose-500">*</span></label>
                    <div class="relative">
                        <input type="password" id="reg-password-confirm" name="password_confirmation" required placeholder="Ulangi kata sandi" class="w-full rounded-lg border-slate-300 text-sm pl-3.5 pr-10 py-2.5 border focus:border-[#1B5E37] focus:outline-none">
                        <button type="button" onclick="togglePassword('reg-password-confirm', this)" aria-label="Lihat Konfirmasi Kata Sandi" class="absolute inset-y-0 right-0 px-3 flex items-center text-slate-400 hover:text-slate-700 transition">
                            <svg class="w-4 h-4 eye-open" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg class="w-4 h-4 eye-closed hidden" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                        </button>
                    </div>
                </div>
            </div>

            <div class="bg-slate-50 border border-slate-200 rounded-lg p-3 text-xs text-slate-600">
                Sistem akan mengirimkan <strong>6 digit kode OTP</strong> (beserta <strong>ID Petugas Resmi</strong> jika mendaftar sebagai Petugas) ke alamat email yang Anda masukkan.
            </div>

            <div class="pt-2 flex items-center justify-end gap-3">
                <a href="{{ route('public.map') }}" class="px-4 py-2.5 rounded-lg border border-slate-300 text-slate-700 text-xs font-semibold hover:bg-slate-50">Batal</a>
                <button type="submit" id="reg-submit-btn" class="px-6 py-2.5 rounded-lg bg-[#1B5E37] hover:bg-[#14492A] text-white text-sm font-semibold shadow-sm transition">
                    Kirim Kode OTP & Daftar
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function setRegisterMode(mode) {
        const isPetugas = mode === 'petugas';
        document.getElementById('register-mode-input').value = mode;
        const wrap = document.getElementById('petugas-config-wrap');
        const btnWarga = document.getElementById('reg-tab-warga');
        const btnPetugas = document.getElementById('reg-tab-petugas');
        const badge = document.getElementById('reg-badge-label');
        const title = document.getElementById('reg-heading-title');
        const desc = document.getElementById('reg-heading-desc');
        const villageLabel = document.getElementById('reg-village-label');

        const agencyInput = document.getElementById('reg-agency-code');

        if (isPetugas) {
            wrap.classList.remove('hidden');
            if (agencyInput) agencyInput.required = true;
            btnPetugas.className = 'py-2 px-3 rounded-md transition flex items-center justify-center gap-1.5 bg-[#1B5E37] text-white shadow-sm';
            btnWarga.className = 'py-2 px-3 rounded-md transition flex items-center justify-center gap-1.5 text-slate-600 hover:text-slate-900';
            badge.textContent = 'Registrasi Petugas Resmi';
            title.textContent = 'Daftar Akun Petugas Desa / BPBD';
            desc.textContent = 'Dapatkan ID Petugas Resmi (OPD-61.01.xx.xxxx / PUSDALOPS-6101-xxx) & kode verifikasi OTP via email.';
            villageLabel.innerHTML = 'Wilayah Desa Tugas (Khusus Operator Desa) <span class="text-rose-500">*</span>';
            syncRegOfficerPreview();
        } else {
            wrap.classList.add('hidden');
            if (agencyInput) {
                agencyInput.required = false;
                agencyInput.value = '';
            }
            btnWarga.className = 'py-2 px-3 rounded-md transition flex items-center justify-center gap-1.5 bg-white text-slate-900 shadow-sm';
            btnPetugas.className = 'py-2 px-3 rounded-md transition flex items-center justify-center gap-1.5 text-slate-600 hover:text-slate-900';
            badge.textContent = 'Registrasi Warga Pelapor';
            title.textContent = 'Daftar Akun Warga JageSambas';
            desc.textContent = 'Pantau riwayat laporan banjir dan status verifikasi dari Operator Desa secara transparan.';
            villageLabel.innerHTML = 'Desa Domisili di Kab. Sambas <span class="text-rose-500">*</span>';
            document.getElementById('reg-village-wrap').classList.remove('opacity-50');
            document.getElementById('reg-village-select').required = true;
        }
    }

    function syncRegOfficerPreview() {
        const mode = document.getElementById('register-mode-input').value;
        if (mode !== 'petugas') return;

        const role = document.getElementById('reg-role-select').value;
        const villageSel = document.getElementById('reg-village-select');
        const villageWrap = document.getElementById('reg-village-wrap');
        const officerInput = document.getElementById('reg-officer-id');

        if (role === 'admin_bpbd') {
            villageSel.required = false;
            villageWrap.classList.add('opacity-60');
            if (!officerInput.value || officerInput.value.startsWith('OPD-')) {
                officerInput.value = 'PUSDALOPS-6101-002';
            }
        } else {
            villageSel.required = true;
            villageWrap.classList.remove('opacity-60');
            const opt = villageSel.options[villageSel.selectedIndex];
            const adm4 = opt ? opt.getAttribute('data-adm4') : '';
            if (adm4) {
                officerInput.value = 'OPD-' + adm4;
            } else if (officerInput.value.startsWith('PUSDALOPS-')) {
                officerInput.value = '';
            }
        }
    }

    function togglePassword(inputId, btn) {
        const input = document.getElementById(inputId);
        const isHidden = input.type === 'password';
        input.type = isHidden ? 'text' : 'password';
        btn.querySelector('.eye-open').classList.toggle('hidden', isHidden);
        btn.querySelector('.eye-closed').classList.toggle('hidden', !isHidden);
    }

    document.addEventListener('DOMContentLoaded', function () {
        setRegisterMode('{{ $initialRegMode }}');
    });
</script>
@endsection
