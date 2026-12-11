<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class PasswordResetController extends Controller
{
    public function showForgotForm(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:150'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
        ]);

        $email = strtolower(trim($data['email']));
        $user = User::where('email', $email)->first();

        $status = Password::INVALID_USER;
        try {
            $status = Password::sendResetLink(['email' => $email]);
        } catch (Throwable $e) {
            Log::warning("Gagal mengirim email reset kata sandi ke {$email}: " . $e->getMessage());
        }

        if ($status === Password::RESET_THROTTLED) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Permintaan reset kata sandi terlalu sering. Silakan tunggu beberapa saat sebelum mencoba lagi.']);
        }

        if ($status === Password::RESET_LINK_SENT && $user) {
            AuditLog::record(
                $user->id,
                'password_reset_requested',
                "Permintaan tautan reset kata sandi dikirim ke {$user->email}.",
                $user
            );
        }

        return back()->with(
            'success',
            'Jika alamat email tersebut terdaftar, tautan untuk mengatur ulang kata sandi telah dikirim ke email Anda.'
        );
    }

    public function showResetForm(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email', 'max:150'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru minimal terdiri dari 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $credentials = [
            'email' => strtolower(trim((string) $request->input('email'))),
            'password' => (string) $request->input('password'),
            'password_confirmation' => (string) $request->input('password_confirmation'),
            'token' => (string) $request->input('token'),
        ];

        $status = Password::reset($credentials, function (User $user, string $password): void {
            $user->forceFill([
                'password' => $password,
                'remember_token' => Str::random(60),
            ])->save();

            AuditLog::record(
                $user->id,
                'password_reset_completed',
                "Kata sandi akun {$user->email} berhasil diatur ulang.",
                $user
            );
        });

        if ($status === Password::PASSWORD_RESET) {
            return redirect()
                ->route('login')
                ->with('success', 'Kata sandi Anda berhasil diperbarui. Silakan masuk menggunakan kata sandi baru.');
        }

        $errorMessage = match ($status) {
            Password::INVALID_TOKEN => 'Token reset kata sandi tidak valid atau telah kedaluwarsa. Silakan minta tautan baru.',
            Password::INVALID_USER => 'Data pengguna untuk tautan reset ini tidak ditemukan.',
            default => __($status),
        };

        return back()
            ->withInput($request->only('email'))
            ->withErrors(['email' => $errorMessage]);
    }
}
