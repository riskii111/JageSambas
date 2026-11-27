<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Village extends Model
{
    protected $fillable = [
        'district_id',
        'code_adm4',
        'name',
        'is_coastal',
        'susceptibility_level',
        'official_alert_status',
        'weather_summary',
        'tide_summary',
        'weather_fetched_at',
        'latitude',
        'longitude',
    ];

    protected function casts(): array
    {
        return [
            'is_coastal' => 'boolean',
            'weather_fetched_at' => 'datetime',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function floodReports(): HasMany
    {
        return $this->hasMany(FloodReport::class);
    }

    public function evacuationPosts(): HasMany
    {
        return $this->hasMany(EvacuationPost::class);
    }

    public function operators(): HasMany
    {
        return $this->hasMany(User::class)->where('role', User::ROLE_OPERATOR_DESA);
    }

    public static function alertStatuses(): array
    {
        return [
            'normal' => 'Normal (Berdasarkan Indikator)',
            'waspada' => 'Waspada',
            'siaga' => 'Siaga Resmi',
            'awas' => 'Awas',
        ];
    }
}
