<?php

namespace App\Models;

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
    public const ROLE_ADMIN = 'admin';

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'phone',
        'village_id',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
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
        return $this->role === self::ROLE_ADMIN_BPBD || $this->role === self::ROLE_ADMIN;
    }

    /**
     * Route tujuan default setelah user login sesuai perannya.
     */
    public function homeRouteName(): string
    {
        return match ($this->role) {
            self::ROLE_ADMIN_BPBD, self::ROLE_ADMIN => 'bpbd.dashboard',
            self::ROLE_OPERATOR_DESA => 'desa.dashboard',
            default => 'public.map',
        };
    }
}
