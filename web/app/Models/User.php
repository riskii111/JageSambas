<?php

namespace App\Models;

use App\Notifications\PasswordResetNotification;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_WARGA = 'warga';
    public const ROLE_OPERATOR_DESA = 'operator_desa';
    public const ROLE_ADMIN_BPBD = 'admin_bpbd';

    protected $fillable = [
        'name',
        'email',
        'email_verified_at',
        'password',
        'role',
        'officer_id',
        'phone',
        'village_id',
        'is_active',
        'otp_code',
        'otp_expires_at',
        'otp_attempts',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'otp_code',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'otp_expires_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'otp_attempts' => 'integer',
        ];
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new PasswordResetNotification($token));
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function floodReports(): HasMany
    {
        return $this->hasMany(FloodReport::class);
    }

    public function pushSubscriptions(): HasMany
    {
        return $this->hasMany(PushSubscription::class);
    }

    public function isWarga(): bool
    {
        return $this->role === self::ROLE_WARGA;
    }

    public function isOperatorDesa(): bool
    {
        return $this->role === self::ROLE_OPERATOR_DESA;
    }

    public function isAdminBpbd(): bool
    {
        return $this->role === self::ROLE_ADMIN_BPBD;
    }

    public function roleLabel(): string
    {
        return match ($this->role) {
            self::ROLE_ADMIN_BPBD, 'admin' => 'Admin BPBD',
            self::ROLE_OPERATOR_DESA => 'Operator Desa',
            default => 'Warga Pelapor',
        };
    }

    /**
     * Route tujuan default setelah user login sesuai perannya.
     */
    public function homeRouteName(): string
    {
        return match ($this->role) {
            self::ROLE_ADMIN_BPBD => 'bpbd.dashboard',
            self::ROLE_OPERATOR_DESA => 'desa.dashboard',
            default => 'warga.laporan-saya',
        };
    }

    public static function normalizePhone(?string $phone): ?string
    {
        if ($phone === null) {
            return null;
        }

        $cleaned = preg_replace('/[\s\-\.\(\)]+/', '', trim($phone));
        if ($cleaned === null || $cleaned === '') {
            return null;
        }

        if (str_starts_with($cleaned, '+62')) {
            $cleaned = '0' . substr($cleaned, 3);
        } elseif (str_starts_with($cleaned, '62') && strlen($cleaned) >= 10) {
            $cleaned = '0' . substr($cleaned, 2);
        }

        return $cleaned !== '' ? $cleaned : null;
    }

    public static function generateUniqueOfficerId(string $role, ?Village $village = null): string
    {
        if ($role === self::ROLE_ADMIN_BPBD) {
            $seq = 1;
            do {
                $candidate = 'PUSDALOPS-6101-' . str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
                $seq++;
            } while (self::where('officer_id', $candidate)->exists());

            return $candidate;
        }

        $base = 'OPD-' . ($village?->code_adm4 ?? $village?->id ?? Str::upper(Str::random(4)));
        if (! self::where('officer_id', $base)->exists()) {
            return $base;
        }

        $suffix = 2;
        while (self::where('officer_id', "{$base}-{$suffix}")->exists()) {
            $suffix++;
        }

        return "{$base}-{$suffix}";
    }

    public function revokeActiveSessions(): void
    {
        $this->setRememberToken(Str::random(60));
        $this->saveQuietly();

        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $this->id)
                ->delete();
        }
    }
}
