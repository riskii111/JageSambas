<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SusceptibilityModel extends Model
{
    protected $fillable = [
        'version',
        'algorithm',
        'trained_at',
        'dataset_info',
        'input_variables_json',
        'metrics_json',
        'feature_importance_json',
        'layer_file_path',
        'status',
        'published_by',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'trained_at' => 'datetime',
            'input_variables_json' => 'array',
            'metrics_json' => 'array',
            'feature_importance_json' => 'array',
            'published_at' => 'datetime',
        ];
    }

    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }
}
