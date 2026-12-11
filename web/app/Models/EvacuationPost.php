<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EvacuationPost extends Model
{
    protected $fillable = [
        'village_id',
        'name',
        'post_category',
        'latitude',
        'longitude',
        'capacity',
        'occupancy',
        'status',
        'access_mode',
        'source_note',
        'address',
        'phone',
        'facilities_json',
        'route_geojson',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'route_geojson' => 'array',
            'facilities_json' => 'array',
            'latitude' => 'float',
            'longitude' => 'float',
            'capacity' => 'integer',
            'occupancy' => 'integer',
        ];
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
