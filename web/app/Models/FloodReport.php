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

    public const MIN_PHOTOS = 1;
    public const MAX_PHOTOS = 3;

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
        'verified_depth_cm',
        'depth_reference',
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
            'verified_depth_cm' => 'integer',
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

    public static function depthReferences(): array
    {
        return [
            'jalan_poros' => 'Jalan Poros / Utama',
            'halaman_rumah' => 'Halaman Rumah',
            'lantai_rumah' => 'Dalam / Lantai Rumah',
            'tepi_sungai' => 'Tepi Sungai / Dermaga',
            'tiang_ukur' => 'Tiang Ukur / Patok',
        ];
    }

    public function depthReferenceLabel(): ?string
    {
        if (empty($this->depth_reference)) {
            return null;
        }

        return self::depthReferences()[$this->depth_reference] ?? $this->depth_reference;
    }

    public function verifiedDepthLabel(): ?string
    {
        if ($this->verified_depth_cm === null) {
            return null;
        }

        $ref = $this->depthReferenceLabel();

        return $ref ? "{$this->verified_depth_cm} cm · {$ref}" : "{$this->verified_depth_cm} cm";
    }

    public function statusLabel(): string
    {
        return self::statusLabels()[$this->status] ?? $this->status;
    }

    public function waterLevelLabel(): string
    {
        return self::waterLevelLabels()[$this->water_level] ?? $this->water_level;
    }

    /**
     * Daftar seluruh path foto bukti laporan (1 sampai 3 foto, backward-compatible dengan photo_path tunggal).
     *
     * @return list<string>
     */
    public function photoPaths(): array
    {
        $paths = [];
        $extra = is_array($this->ai_extracted_json) ? ($this->ai_extracted_json['photo_paths'] ?? null) : null;
        if (is_array($extra)) {
            foreach ($extra as $item) {
                if (is_string($item)) {
                    $trimmed = trim($item);
                    if ($trimmed !== '' && ! in_array($trimmed, $paths, true)) {
                        $paths[] = $trimmed;
                    }
                }
            }
        }

        if (is_string($this->photo_path)) {
            $primary = trim($this->photo_path);
            if ($primary !== '' && ! in_array($primary, $paths, true)) {
                array_unshift($paths, $primary);
            }
        }

        return array_slice($paths, 0, self::MAX_PHOTOS);
    }

    public function photoCount(): int
    {
        return count($this->photoPaths());
    }

    /**
     * Metadata URL tampilan & unduh untuk setiap foto laporan.
     *
     * @return list<array{index:int,url:string,download_url:string,caption:string}>
     */
    public function photoItems(?string $baseCaption = null): array
    {
        $paths = $this->photoPaths();
        $total = count($paths);
        $label = $baseCaption ?: ('Foto Laporan ' . $this->report_code);

        $items = [];
        foreach ($paths as $index => $path) {
            $params = $index === 0 ? [$this] : [$this, 'index' => $index];
            $dlParams = $index === 0 ? [$this, 'download' => 1] : [$this, 'index' => $index, 'download' => 1];
            $items[] = [
                'index' => $index,
                'url' => route('reports.photo', $params),
                'download_url' => route('reports.photo', $dlParams),
                'caption' => $total > 1 ? ($label . ' (' . ($index + 1) . '/' . $total . ')') : $label,
            ];
        }

        return $items;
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
