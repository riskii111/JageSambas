<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VillageFloodImpact extends Model
{
    public const STATUS_AKTIF = 'aktif';
    public const STATUS_SELESAI = 'selesai';

    protected $fillable = [
        'village_id',
        'impact_date',
        'affected_houses_count',
        'affected_kk_count',
        'affected_people_count',
        'evacuees_count',
        'status',
        'notes',
        'recorded_by',
        'resolved_at',
        'resolved_by',
    ];

    protected function casts(): array
    {
        return [
            'impact_date' => 'date:Y-m-d',
            'affected_houses_count' => 'integer',
            'affected_kk_count' => 'integer',
            'affected_people_count' => 'integer',
            'evacuees_count' => 'integer',
            'resolved_at' => 'datetime',
        ];
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function statusLabel(): string
    {
        return $this->status === self::STATUS_SELESAI
            ? 'Selesai / Surut'
            : 'Aktif (Terdampak)';
    }

    public static function statusLabels(): array
    {
        return [
            self::STATUS_AKTIF => 'Aktif (Terdampak)',
            self::STATUS_SELESAI => 'Selesai / Surut',
        ];
    }

    /**
     * Sinkronkan ringkasan dampak aktif terkini pada tabel villages agar kartu dashboard tetap cepat.
     * Jika tidak ada kejadian berstatus aktif, ringkasan aktif di-reset ke 0 (riwayat per tanggal tetap utuh).
     */
    public static function syncVillageActiveSnapshot(Village $village): void
    {
        $latestActive = self::query()
            ->where('village_id', $village->id)
            ->where('status', self::STATUS_AKTIF)
            ->orderByDesc('impact_date')
            ->orderByDesc('id')
            ->first();

        if ($latestActive) {
            $village->update([
                'affected_houses_count' => (int) $latestActive->affected_houses_count,
                'affected_kk_count' => (int) $latestActive->affected_kk_count,
                'affected_people_count' => (int) $latestActive->affected_people_count,
                'impact_updated_at' => $latestActive->updated_at ?? now(),
            ]);

            return;
        }

        $village->update([
            'affected_houses_count' => 0,
            'affected_kk_count' => 0,
            'affected_people_count' => 0,
            'impact_updated_at' => null,
        ]);
    }

    /**
     * Simpan atau perbarui catatan dampak banjir desa pada tanggal tertentu (1 baris per desa per tanggal).
     *
     * @param  array{houses?: int, kk?: int, people?: int, evacuees?: int}  $counts
     */
    public static function upsertForVillageDate(
        Village $village,
        string $impactDate,
        array $counts,
        ?int $actorId,
        string $status = self::STATUS_AKTIF,
        ?string $notes = null,
    ): self {
        $dateKey = Carbon::parse($impactDate)->toDateString();
        $cleanStatus = $status === self::STATUS_SELESAI ? self::STATUS_SELESAI : self::STATUS_AKTIF;

        $record = self::query()
            ->where('village_id', $village->id)
            ->whereDate('impact_date', $dateKey)
            ->first();

        if (! $record) {
            $record = new self([
                'village_id' => $village->id,
                'impact_date' => $dateKey,
            ]);
        }

        $record->affected_houses_count = max(0, (int) ($counts['houses'] ?? 0));
        $record->affected_kk_count = max(0, (int) ($counts['kk'] ?? 0));
        $record->affected_people_count = max(0, (int) ($counts['people'] ?? 0));
        $record->evacuees_count = max(0, (int) ($counts['evacuees'] ?? 0));
        $record->status = $cleanStatus;
        $record->notes = ($notes !== null && trim($notes) !== '') ? trim($notes) : $record->notes;
        $record->recorded_by = $actorId;

        if ($cleanStatus === self::STATUS_SELESAI) {
            $record->resolved_at = $record->resolved_at ?? now();
            $record->resolved_by = $record->resolved_by ?? $actorId;
        } else {
            $record->resolved_at = null;
            $record->resolved_by = null;
        }

        $record->save();
        self::syncVillageActiveSnapshot($village);

        return $record;
    }

    /**
     * Terjemahkan preset periode (today, week, month, year, all) atau rentang tanggal bebas.
     *
     * @return array{period: string, start_date: ?string, end_date: ?string, label: string}
     */
    public static function resolvePeriodRange(?string $period, ?string $startDate, ?string $endDate): array
    {
        $nowWib = Carbon::now('Asia/Jakarta');
        $cleanPeriod = trim((string) ($period ?? ''));
        $cleanStart = ($startDate !== null && trim($startDate) !== '') ? trim($startDate) : null;
        $cleanEnd = ($endDate !== null && trim($endDate) !== '') ? trim($endDate) : null;

        return match ($cleanPeriod) {
            'today' => [
                'period' => 'today',
                'start_date' => $nowWib->toDateString(),
                'end_date' => $nowWib->toDateString(),
                'label' => 'Hari Ini (' . $nowWib->translatedFormat('d M Y') . ')',
            ],
            'week' => [
                'period' => 'week',
                'start_date' => $nowWib->copy()->subDays(6)->toDateString(),
                'end_date' => $nowWib->toDateString(),
                'label' => '7 Hari Terakhir (' . $nowWib->copy()->subDays(6)->translatedFormat('d M') . ' – ' . $nowWib->translatedFormat('d M Y') . ')',
            ],
            'month' => [
                'period' => 'month',
                'start_date' => $nowWib->copy()->startOfMonth()->toDateString(),
                'end_date' => $nowWib->copy()->endOfMonth()->toDateString(),
                'label' => 'Bulan ' . $nowWib->translatedFormat('F Y'),
            ],
            'year' => [
                'period' => 'year',
                'start_date' => $nowWib->copy()->startOfYear()->toDateString(),
                'end_date' => $nowWib->copy()->endOfYear()->toDateString(),
                'label' => 'Tahun ' . $nowWib->format('Y'),
            ],
            'all' => [
                'period' => 'all',
                'start_date' => null,
                'end_date' => null,
                'label' => 'Seluruh Periode',
            ],
            default => [
                'period' => ($cleanStart || $cleanEnd) ? 'custom' : 'all',
                'start_date' => $cleanStart,
                'end_date' => $cleanEnd,
                'label' => ($cleanStart || $cleanEnd)
                    ? (($cleanStart ?: 'Awal') . ' s/d ' . ($cleanEnd ?: 'Sekarang'))
                    : 'Seluruh Periode',
            ],
        };
    }
}
