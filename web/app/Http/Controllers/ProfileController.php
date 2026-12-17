<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\MapCacheService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public static function avatarStoragePath(int $userId): string
    {
        return "avatars/user_{$userId}.jpg";
    }

    public static function avatarUrlFor(?int $userId): ?string
    {
        if (! $userId || $userId <= 0) {
            return null;
        }

        $path = self::avatarStoragePath($userId);
        $disk = Storage::disk('local');
        if (! $disk->exists($path)) {
            return null;
        }

        $ver = $disk->lastModified($path);

        return route('profile.avatar.show', ['user' => $userId, 'v' => $ver], false);
    }

    public function showAvatar(User $user): Response
    {
        $path = self::avatarStoragePath((int) $user->id);
        $disk = Storage::disk('local');

        if (! $disk->exists($path)) {
            abort(404);
        }

        $bytes = $disk->get($path);

        return response($bytes, 200, [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function updateAvatar(Request $request): JsonResponse
    {
        $data = $request->validate([
            'avatar_data' => ['required', 'string', 'max:3500000'],
        ], [
            'avatar_data.required' => 'Data foto profil wajib dikirim.',
        ]);

        $raw = trim($data['avatar_data']);
        if (! preg_match('/^data:image\/(jpeg|jpg|png|webp);base64,([A-Za-z0-9+\/=\r\n]+)$/', $raw, $m)) {
            return response()->json([
                'ok' => false,
                'message' => 'Format foto tidak valid. Gunakan gambar JPG, PNG, atau WEBP.',
            ], 422);
        }

        $decoded = base64_decode($m[2], true);
        if ($decoded === false || strlen($decoded) < 32 || strlen($decoded) > 2 * 1024 * 1024) {
            return response()->json([
                'ok' => false,
                'message' => 'Ukuran atau berkas foto profil tidak valid (maksimal 2 MB).',
            ], 422);
        }

        $info = @getimagesizefromstring($decoded);
        if ($info === false || ! in_array($info['mime'] ?? '', ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return response()->json([
                'ok' => false,
                'message' => 'Berkas yang diunggah bukan gambar valid.',
            ], 422);
        }

        // Re-encode bersih sebagai JPEG 256x256 bila GD tersedia (strip metadata EXIF & pastikan ukuran hemat)
        $bytesToSave = $decoded;
        if (function_exists('imagecreatefromstring') && function_exists('imagejpeg')) {
            $src = @imagecreatefromstring($decoded);
            if ($src !== false) {
                $iw = imagesx($src);
                $ih = imagesy($src);
                $side = max(1, min($iw, $ih));
                $sx = (int) floor(($iw - $side) / 2);
                $sy = $ih > $iw ? (int) floor(($ih - $side) * 0.22) : (int) floor(($ih - $side) / 2);
                $dst = imagecreatetruecolor(256, 256);
                $white = imagecolorallocate($dst, 255, 255, 255);
                imagefill($dst, 0, 0, $white);
                imagecopyresampled($dst, $src, 0, 0, $sx, $sy, 256, 256, $side, $side);
                ob_start();
                imagejpeg($dst, null, 88);
                $reencoded = ob_get_clean();
                imagedestroy($src);
                imagedestroy($dst);
                if (is_string($reencoded) && strlen($reencoded) > 32) {
                    $bytesToSave = $reencoded;
                }
            }
        }

        $user = $request->user();
        $path = self::avatarStoragePath((int) $user->id);
        Storage::disk('local')->put($path, $bytesToSave);

        return response()->json([
            'ok' => true,
            'avatar_url' => self::avatarUrlFor((int) $user->id),
        ]);
    }

    public function destroyAvatar(Request $request): JsonResponse
    {
        $user = $request->user();
        $path = self::avatarStoragePath((int) $user->id);
        if (Storage::disk('local')->exists($path)) {
            Storage::disk('local')->delete($path);
        }

        return response()->json([
            'ok' => true,
            'avatar_url' => null,
        ]);
    }
    public function edit(Request $request, MapCacheService $mapCache): View
    {
        $user = $request->user()->load('village.district');

        $districts = $mapCache->getDistrictsWithVillages();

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

        $user->revokeActiveSessions();
        $request->session()->regenerate(true);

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
