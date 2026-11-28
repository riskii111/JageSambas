<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WeatherObservation extends Model
{
    protected $fillable = [
        'village_id',
        'forecast_time',
        'weather_condition',
        'rainfall_mm',
        'temperature_c',
        'humidity_pct',
        'tide_level_cm',
        'tide_note',
        'source',
        'fetched_at',
    ];

    protected function casts(): array
    {
        return [
            'forecast_time' => 'datetime',
            'fetched_at' => 'datetime',
            'rainfall_mm' => 'float',
            'temperature_c' => 'float',
            'tide_level_cm' => 'float',
        ];
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }
}
