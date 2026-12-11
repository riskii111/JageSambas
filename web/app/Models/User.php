<?php

namespace App\Models;

use App\Notifications\PasswordResetNotification;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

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
            self::ROLE_ADMIN_BPBD => 'Admin BPBD',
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
}
