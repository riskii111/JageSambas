<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\District;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\Village;
use App\Notifications\OtpVerificationNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Throwable;

class AuthController extends Controller
{
    private const MAX_OTP_ATTEMPTS = 5;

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

        $loginValue = trim($credentials['email']);
        $isEmail = filter_var($loginValue, FILTER_VALIDATE_EMAIL) !== false;

        if ($isEmail) {
            $candidate = User::whereRaw('LOWER(email) = ?', [strtolower($loginValue)])->first();
        } else {
            $normalizedPhone = User::normalizePhone($loginValue) ?? $loginValue;
            $candidate = User::where('phone', $normalizedPhone)->first();
        }

        // Verifikasi kata sandi terlebih dahulu untuk mencegah enumerasi akun maupun peran.
        if (! $candidate || ! Hash::check($credentials['password'], (string) $candidate->password)) {
            return back()
                ->withInput($request->only(['email', 'login_mode']))
                ->withErrors(['email' => 'Kredensial tidak sesuai atau akun belum aktif.']);
        }

        // Akun pendaftar baru (belum aktif, belum verifikasi email, dan belum punya officer_id) diarahkan ke OTP.
        if (! $candidate->is_active && $candidate->email_verified_at === null && $candidate->officer_id === null) {
            $request->session()->put('otp_user_id', $candidate->id);
            $this->generateAndSendOtp($candidate, $request);

            return redirect()
                ->route('otp.show')
                ->with('success', "Akun Anda belum diverifikasi. Kode OTP 6 digit baru telah dikirim ke {$candidate->email}.");
        }

        if (! $candidate->is_active) {
            return back()
                ->withInput($request->only(['email', 'login_mode']))
                ->withErrors(['email' => 'Kredensial tidak sesuai atau akun belum aktif.']);
        }

        if (in_array($candidate->role, [User::ROLE_OPERATOR_DESA, User::ROLE_ADMIN_BPBD], true)) {
            $inputOfficerId = strtoupper(trim((string) ($credentials['officer_id'] ?? '')));
            $expectedOfficerId = strtoupper(trim((string) ($candidate->officer_id ?? '')));

            if ($expectedOfficerId === '' || $inputOfficerId === '' || ! hash_equals($expectedOfficerId, $inputOfficerId)) {
                return back()
                    ->withInput($request->only(['email', 'officer_id', 'login_mode']))
                    ->withErrors(['officer_id' => 'ID Petugas Resmi (NRP Pusdalops / Kode Operator Desa) wajib diisi dan harus sesuai dengan akun petugas.']);
            }
        }

        Auth::login($candidate, $request->boolean('remember'));
        $request->session()->regenerate();

        AuditLog::record(
            $candidate->id,
            'user_login',
            "Pengguna {$candidate->email} ({$candidate->roleLabel()}) berhasil masuk.",
            $candidate
        );

        return redirect()->intended(route($candidate->homeRouteName()));
    }

    public function showRegister(Request $request): View
    {
        $requestedRole = (string) $request->query('role', User::ROLE_WARGA);
        $initialRole = in_array($requestedRole, [
            User::ROLE_WARGA,
            User::ROLE_OPERATOR_DESA,
            User::ROLE_ADMIN_BPBD,
        ], true) ? $requestedRole : User::ROLE_WARGA;

        $districts = Cache::remember('districts_with_villages_slim_v1', 3600, function () {
            return District::with(['villages' => fn ($q) => $q->select(['id', 'district_id', 'code_adm4', 'name'])->orderBy('name')])
                ->orderBy('name')
                ->get();
        });

        return view('auth.register', compact('districts', 'initialRole'));
    }

    public function register(Request $request): RedirectResponse
    {
        $role = (string) ($request->filled('role') ? $request->input('role') : User::ROLE_WARGA);
        $isOfficerRole = in_array($role, [User::ROLE_OPERATOR_DESA, User::ROLE_ADMIN_BPBD], true);

        $data = $request->validate([
            'role' => ['nullable', 'in:' . User::ROLE_WARGA . ',' . User::ROLE_OPERATOR_DESA . ',' . User::ROLE_ADMIN_BPBD],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['required', 'string', 'max:30'],
            'village_id' => $role === User::ROLE_ADMIN_BPBD ? ['nullable', 'exists:villages,id'] : ['required', 'exists:villages,id'],
            'registration_code' => $isOfficerRole ? ['required', 'string', 'max:100'] : ['nullable', 'string', 'max:100'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'village_id.required' => 'Silakan pilih desa di Kabupaten Sambas.',
            'village_id.exists' => 'Desa yang dipilih tidak valid.',
            'registration_code.required' => 'Kode undangan resmi wajib diisi untuk peran petugas.',
            'password.min' => 'Kata sandi minimal terdiri dari 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        if ($isOfficerRole) {
            $expectedCode = SystemSetting::registrationCodeForRole($role);
            $inputCode = trim((string) ($data['registration_code'] ?? ''));

            if ($expectedCode === '') {
                return back()
                    ->withInput($request->except(['password', 'password_confirmation', 'registration_code']))
                    ->withErrors(['registration_code' => 'Pendaftaran mandiri untuk peran ini sedang dinonaktifkan.']);
            }

            if (! hash_equals($expectedCode, $inputCode)) {
                return back()
                    ->withInput($request->except(['password', 'password_confirmation', 'registration_code']))
                    ->withErrors(['registration_code' => 'Kode undangan resmi tidak sesuai untuk peran yang dipilih.']);
            }
        }

        $email = strtolower(trim($data['email']));
        $normalizedPhone = User::normalizePhone($data['phone']);
        if ($normalizedPhone === null) {
            return back()
                ->withInput($request->except(['password', 'password_confirmation', 'registration_code']))
                ->withErrors(['phone' => 'Nomor WhatsApp/HP wajib diisi dengan format yang valid.']);
        }

        $existing = User::whereRaw('LOWER(email) = ?', [$email])->first();

        $phoneConflict = User::where('phone', $normalizedPhone)
            ->when($existing, fn ($q) => $q->where('id', '!=', $existing->id))
            ->exists();
        if ($phoneConflict) {
            return back()
                ->withInput($request->except(['password', 'password_confirmation', 'registration_code']))
                ->withErrors(['phone' => 'Nomor WhatsApp/HP ini sudah terdaftar pada akun lain.']);
        }

        $villageId = $role === User::ROLE_ADMIN_BPBD ? null : $data['village_id'];

        if ($existing) {
            if ($existing->is_active || $existing->email_verified_at !== null || $existing->officer_id !== null) {
                return back()
                    ->withInput($request->except(['password', 'password_confirmation', 'registration_code']))
                    ->withErrors(['email' => 'Alamat email ini sudah terdaftar. Silakan masuk melalui halaman Login atau gunakan fitur Lupa Kata Sandi.']);
            }

            $existing->update([
                'name' => $data['name'],
                'phone' => $normalizedPhone,
                'role' => $role,
                'officer_id' => null,
                'village_id' => $villageId,
                'password' => $data['password'],
                'is_active' => false,
            ]);
            $user = $existing;
        } else {
            $user = User::create([
                'name' => $data['name'],
                'email' => $email,
                'phone' => $normalizedPhone,
                'role' => $role,
                'officer_id' => null,
                'village_id' => $villageId,
                'password' => $data['password'],
                'is_active' => false,
            ]);
        }

        $this->generateAndSendOtp($user, $request);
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

        return view('auth.verify-otp', [
            'user' => $user,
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

        if (! $user->otp_code || ! $user->otp_expires_at) {
            return back()->withErrors(['otp_code' => 'Kode OTP tidak tersedia atau telah dibatalkan. Silakan klik Kirim Ulang Kode OTP.']);
        }

        if ($user->otp_expires_at->isPast()) {
            return back()->withErrors(['otp_code' => 'Kode OTP telah kedaluwarsa. Silakan klik Kirim Ulang Kode OTP.']);
        }

        if ((int) $user->otp_attempts >= self::MAX_OTP_ATTEMPTS) {
            $user->update([
                'otp_code' => null,
                'otp_expires_at' => null,
            ]);

            return back()->withErrors(['otp_code' => 'Terlalu banyak percobaan OTP gagal. Silakan klik Kirim Ulang Kode OTP.']);
        }

        if (! Hash::check($data['otp_code'], (string) $user->otp_code)) {
            $attempts = (int) $user->otp_attempts + 1;

            if ($attempts >= self::MAX_OTP_ATTEMPTS) {
                $user->update([
                    'otp_attempts' => $attempts,
                    'otp_code' => null,
                    'otp_expires_at' => null,
                ]);

                $request->session()->forget('dev_otp_preview');

                AuditLog::record($user->id, 'otp_lockout', "Kode OTP dinonaktifkan setelah 5 percobaan gagal: {$user->email}", $user);

                return back()->withErrors([
                    'otp_code' => 'Terlalu banyak percobaan OTP gagal (5 kali). Kode OTP telah dibatalkan. Silakan klik Kirim Ulang Kode OTP.',
                ]);
            }

            $user->update(['otp_attempts' => $attempts]);
            $remaining = self::MAX_OTP_ATTEMPTS - $attempts;

            return back()->withErrors([
                'otp_code' => "Kode OTP yang Anda masukkan tidak sesuai. Sisa percobaan: {$remaining} kali.",
            ]);
        }

        $isOfficer = in_array($user->role, [User::ROLE_OPERATOR_DESA, User::ROLE_ADMIN_BPBD], true);
        $officerId = $isOfficer
            ? User::generateUniqueOfficerId($user->role, $user->village_id ? Village::find($user->village_id) : null)
            : null;

        $user->update([
            'is_active' => true,
            'email_verified_at' => now(),
            'officer_id' => $officerId,
            'otp_code' => null,
            'otp_expires_at' => null,
            'otp_attempts' => 0,
        ]);

        $request->session()->forget(['otp_user_id', 'dev_otp_preview']);

        AuditLog::record(
            $user->id,
            $isOfficer ? 'verify_officer_otp' : 'verify_warga_otp',
            $isOfficer
                ? "Verifikasi OTP email berhasil untuk akun {$user->roleLabel()}: {$user->email} (ID Petugas: {$officerId})"
                : "Verifikasi OTP email berhasil untuk akun {$user->roleLabel()}: {$user->email}",
            $user
        );

        Auth::login($user);
        $request->session()->regenerate();

        $successMessage = $isOfficer
            ? "Verifikasi OTP berhasil! Akun {$user->roleLabel()} Anda telah aktif. Simpan ID Petugas Resmi Anda untuk login berikutnya: {$officerId}"
            : 'Verifikasi OTP berhasil! Akun warga Anda telah aktif.';

        return redirect()
            ->route($user->homeRouteName())
            ->with('success', $successMessage);
    }

    public function resendOtp(Request $request): RedirectResponse
    {
        $user = $this->pendingOtpUser($request);
        if (! $user) {
            return redirect()->route('register')->withErrors(['email' => 'Sesi verifikasi OTP tidak ditemukan.']);
        }

        $this->generateAndSendOtp($user, $request);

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
        if (! $userId) {
            return null;
        }

        $user = User::find($userId);
        if (! $user || $user->is_active || $user->email_verified_at !== null || $user->officer_id !== null) {
            return null;
        }

        return $user;
    }

    private function generateAndSendOtp(User $user, Request $request): void
    {
        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $user->update([
            'otp_code' => Hash::make($otp),
            'otp_expires_at' => now()->addMinutes(10),
            'otp_attempts' => 0,
        ]);

        if (app()->isLocal() && in_array(config('mail.default'), ['log', 'array'], true)) {
            $request->session()->put('dev_otp_preview', $otp);
        }

        try {
            $user->notify(new OtpVerificationNotification($otp));
        } catch (Throwable $e) {
            Log::warning("Gagal mengirim email OTP ke {$user->email}: " . $e->getMessage());
        }
    }
}
