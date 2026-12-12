<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SystemSetting extends Model
{
    public const KEY_OPERATOR_REG_CODE = 'registration_code_operator_desa';
    public const KEY_ADMIN_BPBD_REG_CODE = 'registration_code_admin_bpbd';

    protected $fillable = [
        'key',
        'value',
        'updated_by',
    ];

    public static function registrationCodeKeyForRole(string $role): ?string
    {
        return match ($role) {
            User::ROLE_OPERATOR_DESA => self::KEY_OPERATOR_REG_CODE,
            User::ROLE_ADMIN_BPBD => self::KEY_ADMIN_BPBD_REG_CODE,
            default => null,
        };
    }

    public static function registrationCodeForRole(string $role): string
    {
        $key = self::registrationCodeKeyForRole($role);
        if ($key === null) {
            return '';
        }

        $row = self::where('key', $key)->first();
        if ($row !== null) {
            return trim((string) ($row->value ?? ''));
        }

        return trim((string) config("auth.registration_codes.{$role}", ''));
    }

    public static function setRegistrationCodeForRole(string $role, ?string $value, ?int $updatedBy = null): void
    {
        $key = self::registrationCodeKeyForRole($role);
        if ($key === null) {
            return;
        }

        self::updateOrCreate(
            ['key' => $key],
            [
                'value' => trim((string) ($value ?? '')),
                'updated_by' => $updatedBy,
            ]
        );
    }

    public static function generateRandomRegistrationCode(string $role): string
    {
        $prefix = $role === User::ROLE_ADMIN_BPBD ? 'BPBD' : 'OPD';
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $maxIndex = strlen($alphabet) - 1;

        $block = static function (int $length) use ($alphabet, $maxIndex): string {
            $out = '';
            for ($i = 0; $i < $length; $i++) {
                $out .= $alphabet[random_int(0, $maxIndex)];
            }

            return $out;
        };

        return "{$prefix}-{$block(4)}-{$block(4)}";
    }
}
