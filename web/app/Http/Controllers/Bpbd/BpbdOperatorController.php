<?php

namespace App\Http\Controllers\Bpbd;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\Village;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BpbdOperatorController extends Controller
{
    public function operators(): View
    {
        $operators = User::with(['village' => fn ($q) => $q->select(['id', 'district_id', 'code_adm4', 'name'])->with('district')])
            ->whereIn('role', [User::ROLE_OPERATOR_DESA, User::ROLE_ADMIN_BPBD])
            ->orderBy('role')
            ->orderBy('name')
            ->get();

        $villages = Village::select(['id', 'district_id', 'code_adm4', 'name'])->with('district')->orderBy('name')->get();

        return view('bpbd.operator', compact('operators', 'villages'));
    }

    public function createOperator(): View
    {
        $villages = Village::select(['id', 'district_id', 'code_adm4', 'name'])->with('district')->orderBy('name')->get();

        $registrationCodes = [
            User::ROLE_OPERATOR_DESA => SystemSetting::registrationCodeForRole(User::ROLE_OPERATOR_DESA),
            User::ROLE_ADMIN_BPBD => SystemSetting::registrationCodeForRole(User::ROLE_ADMIN_BPBD),
        ];

        return view('bpbd.operator-create', compact('villages', 'registrationCodes'));
    }

    public function storeOperator(Request $request): RedirectResponse
    {
        $role = (string) $request->input('role', User::ROLE_OPERATOR_DESA);

        $request->merge([
            'email' => strtolower(trim((string) $request->input('email', ''))),
            'phone' => User::normalizePhone($request->input('phone')),
        ]);

        $data = $request->validate([
            'role' => ['nullable', 'in:' . User::ROLE_OPERATOR_DESA . ',' . User::ROLE_ADMIN_BPBD],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30', 'unique:users,phone'],
            'village_id' => $role === User::ROLE_OPERATOR_DESA ? ['required', 'exists:villages,id'] : ['nullable', 'exists:villages,id'],
            'officer_id' => ['nullable', 'string', 'max:60', 'unique:users,officer_id'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $targetRole = $data['role'] ?? User::ROLE_OPERATOR_DESA;
        $village = $targetRole === User::ROLE_OPERATOR_DESA
            ? Village::findOrFail($data['village_id'])
            : null;

        $officerId = ! empty($data['officer_id'])
            ? strtoupper(trim($data['officer_id']))
            : User::generateUniqueOfficerId($targetRole, $village);

        $operator = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'email_verified_at' => now(),
            'phone' => $data['phone'] ?? null,
            'village_id' => $targetRole === User::ROLE_OPERATOR_DESA ? $village?->id : null,
            'role' => $targetRole,
            'officer_id' => $officerId,
            'password' => $data['password'],
            'is_active' => true,
        ]);

        AuditLog::record(
            $request->user()->id,
            $targetRole === User::ROLE_ADMIN_BPBD ? 'create_admin_bpbd' : 'create_operator_desa',
            "Menambahkan akun {$operator->roleLabel()} {$operator->name} (ID: {$officerId})",
            $operator
        );

        return redirect()->route('bpbd.operator.create')->with('success', "Akun {$operator->roleLabel()} {$operator->name} berhasil dibuat dengan ID Petugas: {$officerId}.");
    }

    public function updateOperator(Request $request, User $user): RedirectResponse
    {
        $this->ensureOfficerUser($user);

        $targetRole = (string) $request->input('role', $user->role);

        $request->merge([
            'email' => strtolower(trim((string) $request->input('email', ''))),
            'phone' => User::normalizePhone($request->input('phone')),
        ]);

        $data = $request->validate([
            'role' => ['nullable', 'in:' . User::ROLE_OPERATOR_DESA . ',' . User::ROLE_ADMIN_BPBD],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30', Rule::unique('users', 'phone')->ignore($user->id)],
            'village_id' => $targetRole === User::ROLE_OPERATOR_DESA ? ['required', 'exists:villages,id'] : ['nullable', 'exists:villages,id'],
            'officer_id' => ['nullable', 'string', 'max:60', Rule::unique('users', 'officer_id')->ignore($user->id)],
        ]);

        $previousRole = $user->role;
        $previousVillageId = $user->village_id;
        $finalRole = $data['role'] ?? $user->role;
        if ((int) $user->id === (int) $request->user()->id && $finalRole !== User::ROLE_ADMIN_BPBD) {
            return back()->with('error', 'Anda tidak dapat menurunkan peran akun Anda sendiri.');
        }

        $villageId = $finalRole === User::ROLE_OPERATOR_DESA ? $data['village_id'] : null;
        $officerId = ! empty($data['officer_id'])
            ? strtoupper(trim($data['officer_id']))
            : $user->officer_id;

        $user->update([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'role' => $finalRole,
            'village_id' => $villageId,
            'officer_id' => $officerId,
        ]);

        $roleChanged = $previousRole !== $finalRole;
        $villageChanged = ($previousVillageId !== null ? (int) $previousVillageId : null) !== ($villageId !== null ? (int) $villageId : null);
        if ($roleChanged || $villageChanged) {
            $user->revokeActiveSessions();
        }

        AuditLog::record(
            $request->user()->id,
            'update_operator',
            "Memperbarui data petugas {$user->name} ({$user->roleLabel()})",
            $user
        );

        return redirect()->route('bpbd.operator')->with('success', "Data petugas {$user->name} berhasil diperbarui.");
    }

    public function toggleOperatorActive(Request $request, User $user): RedirectResponse
    {
        $this->ensureOfficerUser($user);

        if ((int) $user->id === (int) $request->user()->id) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $user->update(['is_active' => ! $user->is_active]);
        if (! $user->is_active) {
            $user->revokeActiveSessions();
        }
        $stateText = $user->is_active ? 'mengaktifkan' : 'menonaktifkan';

        AuditLog::record(
            $request->user()->id,
            'toggle_operator_active',
            "Admin BPBD {$stateText} akun petugas {$user->name}",
            $user,
            ['is_active' => $user->is_active]
        );

        return redirect()->route('bpbd.operator')->with('success', "Status akun {$user->name} berhasil diubah menjadi " . ($user->is_active ? 'Aktif' : 'Nonaktif') . '.');
    }

    public function resetOperatorPassword(Request $request, User $user): RedirectResponse
    {
        $this->ensureOfficerUser($user);

        $rules = ['required', 'string', 'min:8'];
        if ($request->has('password_confirmation')) {
            $rules[] = 'confirmed';
        }

        $data = $request->validate([
            'password' => $rules,
        ]);

        $user->update(['password' => $data['password']]);
        $user->revokeActiveSessions();

        AuditLog::record(
            $request->user()->id,
            'reset_operator_password',
            "Mereset kata sandi akun petugas {$user->name}",
            $user
        );

        return redirect()->route('bpbd.operator')->with('success', "Kata sandi untuk {$user->name} berhasil direset.");
    }

    public function updateRegistrationCode(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'role' => ['required', 'in:' . User::ROLE_OPERATOR_DESA . ',' . User::ROLE_ADMIN_BPBD],
            'action' => ['required', 'in:save,rotate,disable'],
            'code' => ['required_if:action,save', 'nullable', 'string', 'min:6', 'max:60'],
        ], [
            'code.required_if' => 'Kode undangan wajib diisi jika memilih Simpan.',
            'code.min' => 'Kode undangan minimal terdiri dari 6 karakter.',
        ]);

        $role = $data['role'];
        $action = $data['action'];
        $roleLabel = $role === User::ROLE_ADMIN_BPBD ? 'Admin BPBD' : 'Operator Desa';
        $actorId = $request->user()->id;

        if ($action === 'save') {
            SystemSetting::setRegistrationCodeForRole($role, (string) $data['code'], $actorId);
            AuditLog::record($actorId, 'update_registration_code', "Admin BPBD memperbarui kode undangan registrasi {$roleLabel}.");

            return redirect()->route('bpbd.operator.create')->with('success', "Kode undangan {$roleLabel} berhasil diperbarui.");
        }

        if ($action === 'rotate') {
            $newCode = SystemSetting::generateRandomRegistrationCode($role);
            SystemSetting::setRegistrationCodeForRole($role, $newCode, $actorId);
            AuditLog::record($actorId, 'rotate_registration_code', "Admin BPBD mengacak ulang kode undangan registrasi {$roleLabel}.");

            return redirect()->route('bpbd.operator.create')->with('success', "Kode undangan {$roleLabel} berhasil diacak ulang: {$newCode}");
        }

        SystemSetting::setRegistrationCodeForRole($role, '', $actorId);
        AuditLog::record($actorId, 'disable_registration_code', "Admin BPBD menonaktifkan sementara pendaftaran mandiri {$roleLabel}.");

        return redirect()->route('bpbd.operator.create')->with('success', "Pendaftaran mandiri {$roleLabel} telah dinonaktifkan sementara.");
    }

    private function ensureOfficerUser(User $user): void
    {
        if (! in_array($user->role, [User::ROLE_OPERATOR_DESA, User::ROLE_ADMIN_BPBD], true)) {
            abort(404);
        }
    }
}
