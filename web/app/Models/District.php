<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class District extends Model
{
    protected $fillable = [
        'code',
        'name',
        'capital_name',
        'population_total',
        'disability_total',
        'das_zone',
        'latitude',
        'longitude',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    public function villages(): HasMany
    {
        return $this->hasMany(Village::class);
    }
}
