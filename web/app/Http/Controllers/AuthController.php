<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\District;
use App\Models\User;
use App\Models\Village;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Throwable;

class AuthController extends Controller
{
    public const AGENCY_ACCESS_CODE = 'BPBD-SAMBAS-2026';

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string'],
            'password' => ['required', 'string'],
            'officer_id' => ['nullable', 'string', 'max:60'],
            'login_mode' => ['nullable', 'in:warga,petugas'],
        ]);

        $field = filter_var($credentials['email'], FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';

        // Cek apakah user masih menunggu verifikasi OTP
        $candidate = User::where($field, $credentials['email'])->first();
        if ($candidate && ! $candidate->is_active && $candidate->otp_code) {
            $request->session()->put('otp_user_id', $candidate->id);
            $this->generateAndSendOtp($candidate);

            return redirect()
                ->route('otp.show')
                ->with('success', "Akun Anda belum diverifikasi. Kode OTP 6 digit baru telah dikirim ke {$candidate->email}.");
        }

        // Validasi ID Resmi Petugas (NRP Pusdalops / Kode Operator Desa) untuk akun Petugas
        if ($candidate && in_array($candidate->role, [User::ROLE_OPERATOR_DESA, User::ROLE_ADMIN_BPBD], true)) {
            $inputOfficerId = strtoupper(trim((string) ($credentials['officer_id'] ?? '')));
            $expectedOfficerId = strtoupper(trim((string) $candidate->officer_id));

            if ($inputOfficerId === '') {
                return back()
                    ->withInput($request->only(['email', 'officer_id', 'login_mode']))
                    ->withErrors(['officer_id' => 'Akun Petugas (Operator Desa / Admin BPBD) wajib mengisi ID Petugas Resmi (contoh: PUSDALOPS-6101-001 atau OPD-61.01.02.2001).']);
            }

            if ($expectedOfficerId !== '' && $inputOfficerId !== $expectedOfficerId) {
                return back()
                    ->withInput($request->only(['email', 'officer_id', 'login_mode']))
                    ->withErrors(['officer_id' => 'ID Petugas Resmi (NRP Pusdalops / Kode Operator Desa) tidak cocok dengan akun petugas ini.']);
            }
        }

        if (! Auth::attempt([$field => $credentials['email'], 'password' => $credentials['password'], 'is_active' => true], $request->boolean('remember'))) {
            return back()
                ->withInput($request->only(['email', 'officer_id', 'login_mode']))
                ->withErrors(['email' => 'Email/nomor HP atau kata sandi tidak sesuai, atau akun nonaktif.']);
        }

        $request->session()->regenerate();

        return redirect()->intended(route($request->user()->homeRouteName()));
    }

    public function showRegister(): View
    {
        $districts = Cache::remember('districts_with_villages_slim_v1', 3600, function () {
            return District::with(['villages' => fn ($q) => $q->select(['id', 'district_id', 'code_adm4', 'name'])->orderBy('name')])
                ->orderBy('name')
                ->get();
        });

        return view('auth.register', compact('districts'));
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'register_mode' => ['nullable', 'in:warga,petugas'],
            'role' => ['nullable', 'in:warga,operator_desa,admin_bpbd'],
            'officer_id' => ['nullable', 'string', 'max:60'],
            'agency_code' => ['nullable', 'string', 'max:60'],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['required', 'string', 'max:30'],
            'village_id' => ['nullable', 'exists:villages,id'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'password.min' => 'Kata sandi minimal terdiri dari 6 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $mode = $data['register_mode'] ?? 'warga';
        $role = $mode === 'petugas'
            ? ($data['role'] ?? User::ROLE_OPERATOR_DESA)
            : User::ROLE_WARGA;

        // Kunci keamanan Opsi A: Pendaftaran Petugas Desa / Admin BPBD wajib menyertakan Kode Otorisasi Instansi BPBD
        if ($mode === 'petugas' || in_array($role, [User::ROLE_OPERATOR_DESA, User::ROLE_ADMIN_BPBD], true)) {
            $expectedAgencyCode = strtoupper((string) env('OFFICER_REGISTRATION_CODE', self::AGENCY_ACCESS_CODE));
            $inputAgencyCode = strtoupper(trim((string) ($data['agency_code'] ?? '')));

            if ($inputAgencyCode === '' || $inputAgencyCode !== $expectedAgencyCode) {
                return back()
                    ->withInput($request->except(['password', 'password_confirmation', 'agency_code']))
                    ->withErrors([
                        'agency_code' => 'Kode Otorisasi Instansi BPBD tidak valid. Pendaftaran akun Petugas hanya diizinkan bagi pemegang SK resmi Pusdalops BPBD Kab. Sambas.',
                    ]);
            }
        }

        if (in_array($role, [User::ROLE_WARGA, User::ROLE_OPERATOR_DESA], true) && empty($data['village_id'])) {
            return back()
                ->withInput($request->except(['password', 'password_confirmation']))
                ->withErrors(['village_id' => 'Silakan pilih desa domisili / wilayah desa tugas di Kabupaten Sambas.']);
        }

        // Bangkitkan atau validasi ID Petugas Resmi (NRP Pusdalops / Kode Operator Desa)
        $officerId = null;
        if ($role === User::ROLE_OPERATOR_DESA) {
            $village = Village::find($data['village_id']);
            $officerId = ! empty($data['officer_id'])
                ? strtoupper(trim($data['officer_id']))
                : 'OPD-' . ($village?->code_adm4 ?? $data['village_id']);
        } elseif ($role === User::ROLE_ADMIN_BPBD) {
            if (! empty($data['officer_id'])) {
                $officerId = strtoupper(trim($data['officer_id']));
            } else {
                $nextNum = User::where('role', User::ROLE_ADMIN_BPBD)->count() + 1;
                $officerId = 'PUSDALOPS-6101-' . str_pad((string) $nextNum, 3, '0', STR_PAD_LEFT);
            }
        }

        $existing = User::where('email', $data['email'])->first();

        if ($existing) {
            if ($existing->is_active && $existing->email_verified_at !== null) {
                return back()
                    ->withInput($request->except(['password', 'password_confirmation']))
                    ->withErrors(['email' => 'Alamat email ini sudah terdaftar dan aktif. Silakan masuk melalui halaman Login.']);
            }

            // Akun sudah dibuat sebelumnya namun belum selesai verifikasi OTP -> perbarui data & kirim OTP baru
            $existing->update([
                'name' => $data['name'],
                'phone' => $data['phone'],
                'role' => $role,
                'officer_id' => $officerId,
                'village_id' => $role === User::ROLE_ADMIN_BPBD ? null : ($data['village_id'] ?? null),
                'password' => $data['password'],
                'is_active' => false,
            ]);
            $user = $existing;
        } else {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'role' => $role,
                'officer_id' => $officerId,
                'village_id' => $role === User::ROLE_ADMIN_BPBD ? null : ($data['village_id'] ?? null),
                'password' => $data['password'],
                'is_active' => false,
            ]);
        }

        $this->generateAndSendOtp($user);
        $request->session()->put('otp_user_id', $user->id);

        AuditLog::record($user->id, 'register_otp_sent', "Registrasi akun {$user->roleLabel()} (menunggu OTP email): {$user->email}", $user);

        return redirect()
            ->route('otp.show')
            ->with('success', "Kode OTP 6 digit telah dikirim ke alamat email {$user->email}.");
    }

    public function showVerifyOtp(Request $request): View|RedirectResponse
    {
        $user = $this->pendingOtpUser($request);
        if (! $user) {
            return redirect()->route('register')->withErrors(['email' => 'Sesi verifikasi OTP tidak ditemukan. Silakan daftar atau masuk kembali.']);
        }

        $mailer = (string) config('mail.default');
        $smtpUsername = (string) config('mail.mailers.smtp.username');
        $smtpPassword = (string) config('mail.mailers.smtp.password');
        $isDevMailer = in_array($mailer, ['log', 'array'], true)
            || ($mailer === 'smtp' && ($smtpUsername === '' || $smtpPassword === ''));

        return view('auth.verify-otp', [
            'user' => $user,
            'isDevMailer' => $isDevMailer,
            'mailer' => $mailer,
        ]);
    }

    public function verifyOtp(Request $request): RedirectResponse
    {
        $user = $this->pendingOtpUser($request);
        if (! $user) {
            return redirect()->route('register')->withErrors(['email' => 'Sesi verifikasi OTP telah berakhir.']);
        }

        $data = $request->validate([
            'otp_code' => ['required', 'digits:6'],
        ], [
            'otp_code.required' => 'Masukkan 6 digit kode OTP yang dikirim ke email Anda.',
            'otp_code.digits' => 'Kode OTP harus terdiri dari tepat 6 angka.',
        ]);

        if (! $user->otp_code || $user->otp_code !== $data['otp_code']) {
            return back()->withErrors(['otp_code' => 'Kode OTP yang Anda masukkan tidak sesuai.']);
        }

        if ($user->otp_expires_at && $user->otp_expires_at->isPast()) {
            return back()->withErrors(['otp_code' => 'Kode OTP telah kedaluwarsa. Silakan klik Kirim Ulang Kode OTP.']);
        }

        $user->update([
            'is_active' => true,
            'email_verified_at' => now(),
            'otp_code' => null,
            'otp_expires_at' => null,
        ]);

        $request->session()->forget('otp_user_id');

        AuditLog::record($user->id, 'verify_warga_otp', "Verifikasi OTP email berhasil untuk akun {$user->roleLabel()}: {$user->email}", $user);

        Auth::login($user);
        $request->session()->regenerate();

        $msg = $user->officer_id
            ? "Verifikasi OTP berhasil! Akun {$user->roleLabel()} Anda aktif dengan ID Petugas Resmi: {$user->officer_id}."
            : 'Verifikasi OTP berhasil! Akun warga Anda telah aktif.';

        return redirect()
            ->route($user->homeRouteName())
            ->with('success', $msg);
    }

    public function resendOtp(Request $request): RedirectResponse
    {
        $user = $this->pendingOtpUser($request);
        if (! $user) {
            return redirect()->route('register');
        }

        $this->generateAndSendOtp($user);

        return back()->with('success', "Kode OTP 6 digit baru telah dikirim ulang ke {$user->email}.");
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('public.map');
    }

    private function pendingOtpUser(Request $request): ?User
    {
        $userId = $request->session()->get('otp_user_id');
        if ($userId) {
            $found = User::find($userId);
            if ($found) {
                return $found;
            }
        }

        if ($request->filled('email')) {
            return User::where('email', $request->string('email'))->where('is_active', false)->first();
        }

        return User::where('is_active', false)->whereNotNull('otp_code')->latest('updated_at')->first();
    }

    private function generateAndSendOtp(User $user): void
    {
        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $user->update([
            'otp_code' => $otp,
            'otp_expires_at' => now()->addMinutes(10),
        ]);

        try {
            Mail::send('emails.otp', ['user' => $user, 'otp' => $otp], function ($message) use ($user): void {
                $message->to($user->email, $user->name)
                    ->subject("[JageSambas] Kode Verifikasi OTP Akun Warga: {$user->otp_code}");
            });
        } catch (Throwable $e) {
            Log::warning("Gagal mengirim email OTP via SMTP ke {$user->email}: " . $e->getMessage());
        }
    }
}
