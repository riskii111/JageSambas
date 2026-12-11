<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;

class FloodReport extends Model
{
    public const STATUS_MENUNGGU = 'menunggu_verifikasi';
    public const STATUS_DITINJAU = 'sedang_ditinjau';
    public const STATUS_PERBAIKAN = 'memerlukan_perbaikan';
    public const STATUS_TERVERIFIKASI = 'terverifikasi';
    public const STATUS_DITOLAK = 'ditolak';
    public const STATUS_SELESAI = 'selesai';

    public const WATER_LEVEL_RANK = [
        'tidak_yakin' => 0,
        'mata_kaki' => 1,
        'selutut' => 2,
        'sepinggang' => 3,
        'sedada_plus' => 4,
    ];

    protected $fillable = [
        'report_code',
        'user_id',
        'village_id',
        'latitude',
        'longitude',
        'water_level',
        'description',
        'photo_path',
        'ai_extracted_json',
        'is_duplicate_suspected',
        'status',
        'verifier_note',
        'verified_by',
        'verified_at',
        'resolved_at',
        'resolved_by',
    ];

    protected function casts(): array
    {
        return [
            'ai_extracted_json' => 'array',
            'is_duplicate_suspected' => 'boolean',
            'verified_at' => 'datetime',
            'resolved_at' => 'datetime',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function scopeActiveOnMap($query)
    {
        return $query->where('status', self::STATUS_TERVERIFIKASI)
            ->whereNull('resolved_at')
            ->where('updated_at', '>=', now()->subHours(72));
    }

    public static function maxWaterLevel(iterable $levels): ?string
    {
        $bestLevel = null;
        $bestRank = -1;

        foreach ($levels as $level) {
            if (! is_string($level) || $level === '') {
                continue;
            }

            $rank = self::WATER_LEVEL_RANK[$level] ?? match ($level) {
                'sedada' => 4,
                'di_atas_kepala' => 5,
                default => -1,
            };

            if ($rank > $bestRank) {
                $bestRank = $rank;
                $bestLevel = $level;
            }
        }

        return $bestLevel;
    }

    public static function statusLabels(): array
    {
        return [
            self::STATUS_MENUNGGU => 'Menunggu Verifikasi',
            self::STATUS_DITINJAU => 'Sedang Ditinjau',
            self::STATUS_PERBAIKAN => 'Memerlukan Perbaikan',
            self::STATUS_TERVERIFIKASI => 'Terverifikasi',
            self::STATUS_DITOLAK => 'Ditolak',
            self::STATUS_SELESAI => 'Selesai (Surut)',
        ];
    }

    public static function waterLevelLabels(): array
    {
        return [
            'mata_kaki' => 'Semata Kaki (~15 cm)',
            'selutut' => 'Selutut (~45 cm)',
            'sepinggang' => 'Sepinggang (~80 cm)',
            'sedada_plus' => 'Sedada+ (>110 cm)',
            'tidak_yakin' => 'Belum Yakin',
        ];
    }

    public function statusLabel(): string
    {
        return self::statusLabels()[$this->status] ?? $this->status;
    }

    public function waterLevelLabel(): string
    {
        return self::waterLevelLabels()[$this->water_level] ?? $this->water_level;
    }

    public static function flushPublicCaches(?int $villageId = null): void
    {
        Cache::forget('public_map_villages_v3_0');
        Cache::forget('public_map_villages_v4_0');
        Cache::forget('public_map_districts_v2');
        Cache::forget('public_map_districts_v3');
        Cache::forget('public_map_district_centroids_v1');
        Cache::forget('public_map_district_centroids_v2');
        if ($villageId) {
            Cache::forget("public_map_villages_v3_{$villageId}");
            Cache::forget("public_map_villages_v4_{$villageId}");
        }
        Cache::forget('assistant_ref_villages_v1');
        Cache::forget('assistant_ref_villages_v2');
        Cache::forget('assistant_ref_districts_v1');
    }
}
