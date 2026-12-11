<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\District;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user()->load('village.district');

        $districts = Cache::remember('districts_with_villages_slim_v1', 3600, function () {
            return District::with(['villages' => fn ($q) => $q->select(['id', 'district_id', 'code_adm4', 'name'])->orderBy('name')])
                ->orderBy('name')
                ->get();
        });

        return view('profile.edit', compact('user', 'districts'));
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($request->has('phone')) {
            $request->merge([
                'phone' => User::normalizePhone($request->input('phone')),
            ]);
        }

        $rules = [
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30', Rule::unique('users', 'phone')->ignore($user->id)],
        ];

        if ($user->isWarga()) {
            $rules['village_id'] = ['sometimes', 'required', 'exists:villages,id'];
        }

        $data = $request->validate($rules, [
            'name.required' => 'Nama lengkap wajib diisi.',
            'phone.unique' => 'Nomor WhatsApp/HP ini sudah digunakan akun lain.',
            'village_id.required' => 'Silakan pilih desa domisili di Kabupaten Sambas.',
            'village_id.exists' => 'Desa yang dipilih tidak valid.',
        ]);

        $updateData = [
            'name' => $data['name'],
            'phone' => array_key_exists('phone', $data) ? $data['phone'] : $user->phone,
        ];

        if ($user->isWarga() && array_key_exists('village_id', $data)) {
            $updateData['village_id'] = $data['village_id'];
        }

        $user->update($updateData);

        AuditLog::record(
            $user->id,
            'profile_updated',
            "Pengguna {$user->email} memperbarui profil akun.",
            $user
        );

        return redirect()
            ->route('profile.edit')
            ->with('success', 'Informasi profil berhasil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru minimal terdiri dari 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $user = $request->user();
        $user->update([
            'password' => $data['password'],
        ]);

        $request->session()->regenerate();

        AuditLog::record(
            $user->id,
            'password_updated',
            "Pengguna {$user->email} memperbarui kata sandi akun.",
            $user
        );

        return redirect()
            ->route('profile.edit')
            ->with('success', 'Kata sandi akun berhasil diperbarui.');
    }
}
