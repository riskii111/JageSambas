<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EvacuationPost extends Model
{
    protected $fillable = [
        'village_id',
        'name',
        'latitude',
        'longitude',
        'capacity',
        'occupancy',
        'status',
        'route_geojson',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'route_geojson' => 'array',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class)->select(Village::LIST_COLUMNS);
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
