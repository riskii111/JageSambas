<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\District;
use App\Models\User;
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

        // Akun warga yang belum aktif dan belum pernah memverifikasi email diarahkan ke OTP.
        if (! $candidate->is_active && $candidate->role === User::ROLE_WARGA && $candidate->email_verified_at === null) {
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
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['required', 'string', 'max:30'],
            'village_id' => ['required', 'exists:villages,id'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'village_id.required' => 'Silakan pilih desa domisili di Kabupaten Sambas.',
            'village_id.exists' => 'Desa yang dipilih tidak valid.',
            'password.min' => 'Kata sandi minimal terdiri dari 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $email = strtolower(trim($data['email']));
        $normalizedPhone = User::normalizePhone($data['phone']);
        if ($normalizedPhone === null) {
            return back()
                ->withInput($request->except(['password', 'password_confirmation']))
                ->withErrors(['phone' => 'Nomor WhatsApp/HP wajib diisi dengan format yang valid.']);
        }

        $existing = User::whereRaw('LOWER(email) = ?', [$email])->first();

        $phoneConflict = User::where('phone', $normalizedPhone)
            ->when($existing, fn ($q) => $q->where('id', '!=', $existing->id))
            ->exists();
        if ($phoneConflict) {
            return back()
                ->withInput($request->except(['password', 'password_confirmation']))
                ->withErrors(['phone' => 'Nomor WhatsApp/HP ini sudah terdaftar pada akun lain.']);
        }

        if ($existing) {
            if ($existing->is_active || $existing->email_verified_at !== null || $existing->role !== User::ROLE_WARGA) {
                return back()
                    ->withInput($request->except(['password', 'password_confirmation']))
                    ->withErrors(['email' => 'Alamat email ini sudah terdaftar. Silakan masuk melalui halaman Login atau gunakan fitur Lupa Kata Sandi.']);
            }

            $existing->update([
                'name' => $data['name'],
                'phone' => $normalizedPhone,
                'role' => User::ROLE_WARGA,
                'officer_id' => null,
                'village_id' => $data['village_id'],
                'password' => $data['password'],
                'is_active' => false,
            ]);
            $user = $existing;
        } else {
            $user = User::create([
                'name' => $data['name'],
                'email' => $email,
                'phone' => $normalizedPhone,
                'role' => User::ROLE_WARGA,
                'officer_id' => null,
                'village_id' => $data['village_id'],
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

        $user->update([
            'is_active' => true,
            'email_verified_at' => now(),
            'otp_code' => null,
            'otp_expires_at' => null,
            'otp_attempts' => 0,
        ]);

        $request->session()->forget(['otp_user_id', 'dev_otp_preview']);

        AuditLog::record($user->id, 'verify_warga_otp', "Verifikasi OTP email berhasil untuk akun {$user->roleLabel()}: {$user->email}", $user);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()
            ->route($user->homeRouteName())
            ->with('success', 'Verifikasi OTP berhasil! Akun warga Anda telah aktif.');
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
        if (! $user || $user->is_active || $user->role !== User::ROLE_WARGA) {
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
