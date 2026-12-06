@extends('layouts.app')

@section('content')
@php
    $initialRegMode = old('register_mode', $errors->has('agency_code') ? 'petugas' : 'warga');
    $initialRole = old('role', 'operator_desa');
@endphp

<div class="min-h-[calc(100vh-88px)] flex items-center justify-center px-4 py-8 lg:py-10 bg-gradient-to-br from-[#EDF5FA] via-[#F4F8FB] to-[#E1F2FA]/70">
    <div class="w-full max-w-3xl bg-white rounded-2xl border border-[#98D5EE]/50 shadow-[0_20px_50px_-16px_rgba(4,32,46,0.15)] overflow-hidden">

        {{-- Institutional Header Banner (Calm Небо Palette) --}}
        <div class="relative bg-gradient-to-r from-[#04202E] via-[#0A3C55] to-[#0F5E83] text-white px-7 py-6 lg:px-9 lg:py-7 overflow-hidden">
            <div class="pointer-events-none absolute inset-0 opacity-[0.06]" style="background-image: linear-gradient(to right, #ffffff 1px, transparent 1px), linear-gradient(to bottom, #ffffff 1px, transparent 1px); background-size: 28px 28px;"></div>
            <div class="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-start gap-3.5">
                    <div class="w-11 h-11 rounded-xl bg-white p-1.5 shadow-sm flex items-center justify-center shrink-0 mt-0.5">
                        <img src="{{ asset('images/logo.png') }}" alt="Logo JageSambas" class="w-full h-full object-contain">
                    </div>
                    <div>
                        <span id="reg-badge-label" class="inline-flex items-center gap-1.5 text-[10px] uppercase tracking-widest font-bold text-[#98D5EE]">
                            {{ $initialRegMode === 'petugas' ? 'Registrasi Petugas Resmi' : 'Registrasi Warga Pelapor' }}
                        </span>
                        <h1 id="reg-heading-title" class="text-xl lg:text-2xl font-extrabold text-[#E1F2FA] tracking-tight mt-0.5 leading-snug">
                            {{ $initialRegMode === 'petugas' ? 'Daftar Akun Petugas Desa / BPBD' : 'Daftar Akun Warga JageSambas' }}
                        </h1>
                        <p id="reg-heading-desc" class="text-xs text-[#98D5EE]/90 mt-1 leading-relaxed max-w-xl">
                            {{ $initialRegMode === 'petugas' ? 'Dapatkan ID Petugas Resmi (OPD-61.01.xx.xxxx / PUSDALOPS-6101-xxx) & kode verifikasi OTP via email.' : 'Pantau riwayat laporan banjir dan status verifikasi dari Operator Desa secara transparan.' }}
                        </p>
                    </div>
                </div>
                <a href="{{ route('login') }}" class="shrink-0 inline-flex items-center justify-center px-3.5 py-2 rounded-xl bg-white/10 hover:bg-white/20 border border-[#98D5EE]/30 text-xs font-semibold text-[#E1F2FA] transition">
                    Sudah punya akun? Masuk
                </a>
            </div>
        </div>

        {{-- Form Container --}}
        <div class="p-7 lg:p-9">
            {{-- 2-Tab Switcher: Warga vs Petugas Desa / BPBD --}}
            <div class="grid grid-cols-2 gap-1.5 p-1 bg-[#E1F2FA]/75 border border-[#98D5EE]/60 rounded-xl mb-6 text-xs font-semibold">
                <button type="button" id="reg-tab-warga" onclick="setRegisterMode('warga')" class="py-2.5 px-3 rounded-lg transition flex items-center justify-center gap-1.5 cursor-pointer">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    <span>Daftar Warga Pelapor</span>
                </button>
                <button type="button" id="reg-tab-petugas" onclick="setRegisterMode('petugas')" class="py-2.5 px-3 rounded-lg transition flex items-center justify-center gap-1.5 cursor-pointer">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 2L4 5v6.09c0 5.05 3.41 9.76 8 10.91 4.59-1.15 8-5.86 8-10.91V5l-8-3z"/></svg>
                    <span>Daftar Petugas Desa / BPBD</span>
                </button>
            </div>

            <form action="{{ route('register') }}" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="register_mode" id="register-mode-input" value="{{ $initialRegMode }}">

                {{-- Officer Role & Generated Officer ID Panel (Visible only in Petugas Mode) --}}
                <div id="petugas-config-wrap" class="{{ $initialRegMode === 'petugas' ? '' : 'hidden' }} bg-[#E1F2FA]/60 border border-[#98D5EE] rounded-xl p-4 space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label class="block text-xs font-bold text-[#04202E] mb-1.5">Jabatan / Peran Petugas <span class="text-rose-500">*</span></label>
                            <select name="role" id="reg-role-select" onchange="syncRegOfficerPreview()" class="w-full rounded-lg border-slate-300 text-xs font-semibold px-3 py-2.5 border bg-white text-[#04202E] focus:border-[#0F5E83] focus:ring-2 focus:ring-[#1786B4]/20 focus:outline-none transition">
                                <option value="operator_desa" {{ $initialRole === 'operator_desa' ? 'selected' : '' }}>Operator Desa (193 Desa)</option>
                                <option value="admin_bpbd" {{ $initialRole === 'admin_bpbd' ? 'selected' : '' }}>Admin Pusdalops BPBD Kab. Sambas</option>
                            </select>
                        </div>
                        <div>
                            <div class="flex items-center justify-between gap-2 mb-1.5">
                                <label class="block text-xs font-bold text-[#04202E]">ID Petugas Resmi (Otomatis)</label>
                                <span class="text-[10px] font-semibold text-[#0F5E83]">Dikirim ke Email OTP</span>
                            </div>
                            <input
                                type="text"
                                name="officer_id"
                                id="reg-officer-id"
                                value="{{ old('officer_id') }}"
                                placeholder="Otomatis: OPD-61.01.xx.xxxx"
                                class="w-full rounded-lg border-slate-300 text-xs font-mono-num uppercase px-3 py-2.5 border bg-white text-[#04202E] focus:border-[#0F5E83] focus:ring-2 focus:ring-[#1786B4]/20 focus:outline-none transition"
                            >
                        </div>
                    </div>

                    <div class="pt-3 border-t border-[#98D5EE]/80">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                            <label for="reg-agency-code" class="block text-xs font-bold text-[#04202E]">
                                Kode Otorisasi Instansi BPBD (Kunci Keamanan SK Petugas) <span class="text-rose-500">*</span>
                            </label>
                            <button type="button" onclick="document.getElementById('reg-agency-code').value='BPBD-SAMBAS-2026'" class="text-[10px] font-bold text-[#0F5E83] hover:text-[#04202E] hover:underline cursor-pointer">
                                Isi Kode Pengujian (BPBD-SAMBAS-2026)
                            </button>
                        </div>
                        <div class="relative">
                            <input
                                type="password"
                                name="agency_code"
                                id="reg-agency-code"
                                placeholder="Masukkan Kode Otorisasi Resmi Pusdalops BPBD"
                                class="w-full rounded-lg border-slate-300 text-xs font-mono-num uppercase pl-3 pr-10 py-2.5 border bg-white text-[#04202E] focus:border-[#0F5E83] focus:ring-2 focus:ring-[#1786B4]/20 focus:outline-none transition"
                            >
                            <button type="button" onclick="togglePassword('reg-agency-code', this)" aria-label="Lihat Kode Otorisasi" class="absolute inset-y-0 right-0 px-3 flex items-center text-slate-400 hover:text-[#0F5E83] transition cursor-pointer">
                                <svg class="w-4 h-4 eye-open" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                <svg class="w-4 h-4 eye-closed hidden" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                            </button>
                        </div>
                        <p class="text-[11px] text-[#0A3C55]/85 mt-1.5 leading-snug">
                            Mencegah masyarakat umum mendaftar sebagai petugas. Hanya pemegang Kode Otorisasi SK BPBD (<code class="font-mono-num font-bold text-[#04202E] bg-white px-1.5 py-0.5 rounded border border-[#98D5EE]">BPBD-SAMBAS-2026</code>) yang dapat membuat akun Operator Desa atau Admin BPBD.
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-[#0A3C55] mb-1.5">Nama Lengkap <span class="text-rose-500">*</span></label>
                        <input type="text" name="name" value="{{ old('name') }}" required placeholder="Contoh: Hendra Wijaya" class="w-full rounded-xl border-slate-300 text-sm px-3.5 py-2.5 border text-[#04202E] placeholder:text-slate-400 focus:border-[#0F5E83] focus:ring-2 focus:ring-[#1786B4]/20 focus:outline-none transition">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[#0A3C55] mb-1.5">Nomor HP / WhatsApp <span class="text-rose-500">*</span></label>
                        <input type="text" name="phone" value="{{ old('phone') }}" required placeholder="0812xxxxxxxx" class="w-full rounded-xl border-slate-300 text-sm px-3.5 py-2.5 border text-[#04202E] placeholder:text-slate-400 focus:border-[#0F5E83] focus:ring-2 focus:ring-[#1786B4]/20 focus:outline-none transition">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-[#0A3C55] mb-1.5">Alamat Email (Untuk Terima Kode OTP) <span class="text-rose-500">*</span></label>
                        <input type="email" name="email" value="{{ old('email') }}" required placeholder="nama@gmail.com" class="w-full rounded-xl border-slate-300 text-sm px-3.5 py-2.5 border text-[#04202E] placeholder:text-slate-400 focus:border-[#0F5E83] focus:ring-2 focus:ring-[#1786B4]/20 focus:outline-none transition">
                    </div>
                    <div id="reg-village-wrap">
                        <label id="reg-village-label" for="reg-village-select_search" class="block text-xs font-semibold text-[#0A3C55] mb-1.5">Desa Domisili di Kab. Sambas <span class="text-rose-500">*</span></label>
                        @include('components.village-search', [
                            'id' => 'reg-village-select',
                            'name' => 'village_id',
                            'districts' => $districts,
                            'selected' => old('village_id'),
                            'required' => true,
                            'showCode' => true,
                            'theme' => 'guest',
                            'onSelect' => 'syncRegOfficerPreview',
                            'placeholder' => 'Cari desa di Kab. Sambas...',
                        ])
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-[#0A3C55] mb-1.5">Kata Sandi <span class="text-rose-500">*</span></label>
                        <div class="relative">
                            <input type="password" id="reg-password" name="password" required minlength="6" placeholder="Minimal 6 karakter" class="w-full rounded-xl border-slate-300 text-sm pl-3.5 pr-10 py-2.5 border text-[#04202E] placeholder:text-slate-400 focus:border-[#0F5E83] focus:ring-2 focus:ring-[#1786B4]/20 focus:outline-none transition">
                            <button type="button" onclick="togglePassword('reg-password', this)" aria-label="Lihat Kata Sandi" class="absolute inset-y-0 right-0 px-3 flex items-center text-slate-400 hover:text-[#0F5E83] transition cursor-pointer">
                                <svg class="w-4 h-4 eye-open" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                <svg class="w-4 h-4 eye-closed hidden" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                            </button>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[#0A3C55] mb-1.5">Konfirmasi Kata Sandi <span class="text-rose-500">*</span></label>
                        <div class="relative">
                            <input type="password" id="reg-password-confirm" name="password_confirmation" required placeholder="Ulangi kata sandi" class="w-full rounded-xl border-slate-300 text-sm pl-3.5 pr-10 py-2.5 border text-[#04202E] placeholder:text-slate-400 focus:border-[#0F5E83] focus:ring-2 focus:ring-[#1786B4]/20 focus:outline-none transition">
                            <button type="button" onclick="togglePassword('reg-password-confirm', this)" aria-label="Lihat Konfirmasi Kata Sandi" class="absolute inset-y-0 right-0 px-3 flex items-center text-slate-400 hover:text-[#0F5E83] transition cursor-pointer">
                                <svg class="w-4 h-4 eye-open" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                <svg class="w-4 h-4 eye-closed hidden" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="flex items-start gap-2.5 bg-[#E1F2FA]/45 border border-[#98D5EE]/60 rounded-xl p-3.5 text-xs text-[#0A3C55]">
                    <svg class="w-4 h-4 text-[#0F5E83] shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                    <span>Sistem akan mengirimkan <strong class="text-[#04202E]">6 digit kode OTP</strong> (beserta <strong class="text-[#04202E]">ID Petugas Resmi</strong> jika mendaftar sebagai Petugas) ke alamat email yang Anda masukkan.</span>
                </div>

                <div class="pt-2 flex items-center justify-end gap-3">
                    <a href="{{ route('public.map') }}" class="px-4 py-2.5 rounded-xl border border-slate-300 text-[#0A3C55] text-xs font-semibold hover:bg-[#E1F2FA]/40 transition">Batal</a>
                    <button type="submit" id="reg-submit-btn" class="px-6 py-2.5 rounded-xl bg-[#0F5E83] hover:bg-[#0A3C55] text-white text-sm font-bold shadow-sm transition cursor-pointer">
                        Kirim Kode OTP &amp; Daftar
                    </button>
                </div>
            </form>
        </div>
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
        const submitBtn = document.getElementById('reg-submit-btn');

        const agencyInput = document.getElementById('reg-agency-code');

        if (isPetugas) {
            wrap.classList.remove('hidden');
            if (agencyInput) agencyInput.required = true;
            btnPetugas.className = 'py-2.5 px-3 rounded-lg transition flex items-center justify-center gap-1.5 bg-[#0A3C55] text-white shadow-sm cursor-pointer';
            btnWarga.className = 'py-2.5 px-3 rounded-lg transition flex items-center justify-center gap-1.5 text-[#0A3C55] hover:text-[#04202E] cursor-pointer';
            badge.textContent = 'Registrasi Petugas Resmi';
            title.textContent = 'Daftar Akun Petugas Desa / BPBD';
            desc.textContent = 'Dapatkan ID Petugas Resmi (OPD-61.01.xx.xxxx / PUSDALOPS-6101-xxx) & kode verifikasi OTP via email.';
            villageLabel.innerHTML = 'Wilayah Desa Tugas (Khusus Operator Desa) <span class="text-rose-500">*</span>';
            if (submitBtn) submitBtn.className = 'px-6 py-2.5 rounded-xl bg-[#0A3C55] hover:bg-[#04202E] text-white text-sm font-bold shadow-sm transition cursor-pointer';
            syncRegOfficerPreview();
        } else {
            wrap.classList.add('hidden');
            if (agencyInput) {
                agencyInput.required = false;
                agencyInput.value = '';
            }
            btnWarga.className = 'py-2.5 px-3 rounded-lg transition flex items-center justify-center gap-1.5 bg-white text-[#04202E] shadow-sm ring-1 ring-[#98D5EE]/60 cursor-pointer';
            btnPetugas.className = 'py-2.5 px-3 rounded-lg transition flex items-center justify-center gap-1.5 text-[#0A3C55] hover:text-[#04202E] cursor-pointer';
            badge.textContent = 'Registrasi Warga Pelapor';
            title.textContent = 'Daftar Akun Warga JageSambas';
            desc.textContent = 'Pantau riwayat laporan banjir dan status verifikasi dari Operator Desa secara transparan.';
            villageLabel.innerHTML = 'Desa Domisili di Kab. Sambas <span class="text-rose-500">*</span>';
            if (submitBtn) submitBtn.className = 'px-6 py-2.5 rounded-xl bg-[#0F5E83] hover:bg-[#0A3C55] text-white text-sm font-bold shadow-sm transition cursor-pointer';
            document.getElementById('reg-village-wrap').classList.remove('opacity-50');
            const regSearch = document.getElementById('reg-village-select_search');
            if (regSearch) regSearch.required = true;
        }
    }

    function syncRegOfficerPreview() {
        const mode = document.getElementById('register-mode-input').value;
        if (mode !== 'petugas') return;

        const role = document.getElementById('reg-role-select').value;
        const villageSel = document.getElementById('reg-village-select');
        const villageSearch = document.getElementById('reg-village-select_search');
        const villageWrap = document.getElementById('reg-village-wrap');
        const officerInput = document.getElementById('reg-officer-id');

        if (role === 'admin_bpbd') {
            if (villageSearch) villageSearch.required = false;
            villageWrap.classList.add('opacity-60');
            if (!officerInput.value || officerInput.value.startsWith('OPD-')) {
                officerInput.value = 'PUSDALOPS-6101-002';
            }
        } else {
            if (villageSearch) villageSearch.required = true;
            villageWrap.classList.remove('opacity-60');
            const adm4 = villageSel ? (villageSel.dataset.adm4 || '') : '';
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
