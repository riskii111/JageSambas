<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\District;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $field = filter_var($credentials['email'], FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';

        if (! Auth::attempt([$field => $credentials['email'], 'password' => $credentials['password'], 'is_active' => true], $request->boolean('remember'))) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Email/nomor HP atau kata sandi tidak sesuai, atau akun nonaktif.']);
        }

        $request->session()->regenerate();

        return redirect()->intended(route($request->user()->homeRouteName()));
    }

    public function showRegister(): View
    {
        $districts = District::with(['villages' => fn ($q) => $q->orderBy('name')])
            ->orderBy('name')
            ->get();

        return view('auth.register', compact('districts'));
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:30'],
            'village_id' => ['required', 'exists:villages,id'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'village_id' => $data['village_id'],
            'role' => User::ROLE_WARGA,
            'password' => $data['password'],
            'is_active' => true,
        ]);

        AuditLog::record($user->id, 'register_warga', "Registrasi akun warga baru: {$user->name}", $user);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('warga.laporan-saya')->with('success', 'Akun warga berhasil dibuat.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('public.map');
    }
}
