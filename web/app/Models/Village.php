<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Village extends Model
{
    public const ROAD_ACCESS_LANCAR = 'lancar';
    public const ROAD_ACCESS_TERBATAS = 'terbatas';
    public const ROAD_ACCESS_WAJIB_PERAHU = 'wajib_perahu';

    public const LIST_COLUMNS = [
        'id',
        'district_id',
        'pcode_bps',
        'code_adm4',
        'name',
        'is_coastal',
        'elevasi_m',
        'slope_deg',
        'jarak_sungai_m',
        'susceptibility_score',
        'high_risk_area_pct',
        'susceptibility_level',
        'krb_bahaya_kelas',
        'krb_kapasitas_kelas',
        'krb_risiko_kelas',
        'bpbd_flood_years_count',
        'bpbd_flood_years_json',
        'bpbd_flood_types',
        'official_alert_status',
        'road_access_status',
        'road_access_note',
        'road_access_updated_at',
        'vulnerable_elderly_count',
        'vulnerable_toddlers_count',
        'vulnerable_pregnant_count',
        'vulnerable_disabled_count',
        'vulnerable_notes',
        'vulnerable_updated_at',
        'affected_houses_count',
        'affected_kk_count',
        'affected_people_count',
        'impact_updated_at',
        'latitude',
        'longitude',
    ];

    protected $fillable = [
        'district_id',
        'pcode_bps',
        'code_adm4',
        'name',
        'is_coastal',
        'elevasi_m',
        'slope_deg',
        'jarak_sungai_m',
        'susceptibility_score',
        'high_risk_area_pct',
        'susceptibility_level',
        'krb_bahaya_kelas',
        'krb_bahaya_rendah_ha',
        'krb_bahaya_sedang_ha',
        'krb_bahaya_tinggi_ha',
        'krb_total_luas_ha',
        'krb_kapasitas_kelas',
        'krb_kapasitas_skor',
        'krb_risiko_kelas',
        'bpbd_flood_years_count',
        'bpbd_flood_years_json',
        'bpbd_flood_types',
        'official_alert_status',
        'road_access_status',
        'road_access_note',
        'road_access_updated_at',
        'vulnerable_elderly_count',
        'vulnerable_toddlers_count',
        'vulnerable_pregnant_count',
        'vulnerable_disabled_count',
        'vulnerable_notes',
        'vulnerable_updated_at',
        'affected_houses_count',
        'affected_kk_count',
        'affected_people_count',
        'impact_updated_at',
        'latitude',
        'longitude',
        'boundary_geojson',
    ];

    protected function casts(): array
    {
        return [
            'is_coastal' => 'boolean',
            'elevasi_m' => 'float',
            'slope_deg' => 'float',
            'jarak_sungai_m' => 'float',
            'susceptibility_score' => 'float',
            'high_risk_area_pct' => 'float',
            'bpbd_flood_years_count' => 'integer',
            'bpbd_flood_years_json' => 'array',
            'road_access_updated_at' => 'datetime',
            'vulnerable_elderly_count' => 'integer',
            'vulnerable_toddlers_count' => 'integer',
            'vulnerable_pregnant_count' => 'integer',
            'vulnerable_disabled_count' => 'integer',
            'vulnerable_updated_at' => 'datetime',
            'affected_houses_count' => 'integer',
            'affected_kk_count' => 'integer',
            'affected_people_count' => 'integer',
            'impact_updated_at' => 'datetime',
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

    public function floodImpacts(): HasMany
    {
        return $this->hasMany(VillageFloodImpact::class);
    }

    public function evacuationPosts(): HasMany
    {
        return $this->hasMany(EvacuationPost::class);
    }

    public function weatherObservations(): HasMany
    {
        return $this->hasMany(WeatherObservation::class);
    }

    public function latestWeather(): HasOne
    {
        return $this->hasOne(WeatherObservation::class)->latestOfMany('forecast_time');
    }

    /**
     * Ambil cuaca desa ini; pilih slot prakiraan 3-jaman yang PALING DEKAT dengan waktu sekarang.
     */
    public function effectiveWeather(): ?WeatherObservation
    {
        if ($this->relationLoaded('latestWeather')) {
            return $this->latestWeather;
        }

        $now = now();
        $pickClosest = static function ($collection) use ($now): ?WeatherObservation {
            $best = null;
            $bestDiff = null;
            foreach ($collection as $obs) {
                if (! $obs->forecast_time) {
                    continue;
                }
                $diff = abs($obs->forecast_time->diffInSeconds($now, false));
                if ($best === null || $diff < $bestDiff) {
                    $best = $obs;
                    $bestDiff = $diff;
                }
            }

            return $best;
        };

        $ownRows = $this->weatherObservations()->orderByDesc('fetched_at')->limit(32)->get();
        if ($ownRows->isNotEmpty()) {
            return $pickClosest($ownRows);
        }

        if (! $this->district_id) {
            return null;
        }

        $distRows = WeatherObservation::whereHas('village', fn ($q) => $q->where('district_id', $this->district_id))
            ->orderByDesc('fetched_at')
            ->limit(64)
            ->get();

        return $pickClosest($distRows);
    }

    public function operators(): HasMany
    {
        return $this->hasMany(User::class)->where('role', User::ROLE_OPERATOR_DESA);
    }

    public static function alertStatuses(): array
    {
        return [
            'normal' => 'Normal (Resmi BPBD)',
            'waspada' => 'Waspada',
            'siaga' => 'Siaga Resmi',
            'awas' => 'Awas',
        ];
    }

    public static function roadAccessStatuses(): array
    {
        return [
            self::ROAD_ACCESS_LANCAR => 'Darat Lancar',
            self::ROAD_ACCESS_TERBATAS => 'Akses Terbatas',
            self::ROAD_ACCESS_WAJIB_PERAHU => 'Wajib Perahu (Darat Putus)',
        ];
    }

    public function roadAccessLabel(): string
    {
        $status = (string) ($this->road_access_status ?: self::ROAD_ACCESS_LANCAR);

        return self::roadAccessStatuses()[$status] ?? 'Darat Lancar';
    }

    public function totalVulnerableCount(): int
    {
        return max(0, (int) ($this->vulnerable_elderly_count ?? 0))
            + max(0, (int) ($this->vulnerable_toddlers_count ?? 0))
            + max(0, (int) ($this->vulnerable_pregnant_count ?? 0))
            + max(0, (int) ($this->vulnerable_disabled_count ?? 0));
    }

    public function hasReportedFloodImpact(): bool
    {
        return max(0, (int) ($this->affected_houses_count ?? 0)) > 0
            || max(0, (int) ($this->affected_kk_count ?? 0)) > 0
            || max(0, (int) ($this->affected_people_count ?? 0)) > 0
            || $this->impact_updated_at !== null;
    }

    public const UPSTREAM_DAS_DISTRICTS = ['subah', 'sajingan besar'];

    public const DOWNSTREAM_DAS_DISTRICTS = [
        'sejangkung',
        'sambas',
        'teluk keramat',
        'tebas',
        'sebawi',
        'sajad',
    ];

    /**
     * Matriks Kewaspadaan Sistem (Bab 3.3 + Ambang Batas Renkon BPBD 2026–2028 + Konektivitas DAS Hulu–Hilir + Pasut BIG).
     * Tidak pernah menampilkan "Normal" jika data cuaca atau analisis kerawanan belum tersedia.
     */
    public function computedSystemAlert(?int $verifiedReportsCount = null, ?string $upstreamHeavySummary = null, ?string $maxWaterLevel = null, ?array $coastalTide = null): array
    {
        $verifiedCount = $verifiedReportsCount
            ?? $this->floodReports()->activeOnMap()->count();

        $weather = $this->relationLoaded('latestWeather') && $this->latestWeather !== null
            ? $this->latestWeather
            : $this->effectiveWeather();

        return self::evaluateAlertMatrix($this, $weather, $verifiedCount, $upstreamHeavySummary, $maxWaterLevel, $coastalTide);
    }

    public static function evaluateAlertMatrix(
        self $v,
        ?object $weather,
        int $verifiedCount,
        ?string $upstreamHeavySummary = null,
        ?string $maxWaterLevel = null,
        ?array $coastalTide = null,
    ): array {
        if ($verifiedCount > 0) {
            $ampdLevel = match ($maxWaterLevel) {
                'sedada_plus', 'sedada', 'di_atas_kepala' => 'awas',
                'sepinggang', 'selutut' => 'siaga',
                default => 'waspada',
            };

            $waterGuide = match ($ampdLevel) {
                'awas' => ' Ketinggian air >60 cm (Siaga 3 / Awas): warga mulai mengungsi ke posko.',
                'siaga' => ' Ketinggian air 30–60+ cm (Siaga 2): pindahkan barang ke tempat tinggi & evakuasi kelompok rentan.',
                default => ' Pantau ketinggian air (amankan barang ke tempat tinggi jika air 10–30 cm dari lantai rumah).',
            };

            return [
                'code' => 'kejadian_terlaporkan',
                'label' => 'Kejadian Terlaporkan',
                'ampd_level' => $ampdLevel,
                'is_banjir_kiriman' => false,
                'reason' => "{$verifiedCount} laporan kejadian terverifikasi aktif di desa ini.{$waterGuide}",
            ];
        }

        if ($v->susceptibility_level === null || $weather === null) {
            return [
                'code' => 'belum_tersedia',
                'label' => 'Informasi Belum Tersedia',
                'ampd_level' => 'normal',
                'is_banjir_kiriman' => false,
                'reason' => 'Data kerawanan model atau observasi cuaca BMKG belum tersedia/diperbarui.',
            ];
        }

        $rain = (float) ($weather->rainfall_mm ?? 0.0);
        $cond = strtolower((string) ($weather->weather_condition ?? ''));
        $isHeavyRain = $rain >= 15.0 || str_contains($cond, 'lebat') || str_contains($cond, 'petir');
        $isModerateRain = $rain >= 5.0 || str_contains($cond, 'sedang');
        $districtLower = strtolower((string) ($v->district?->name ?? ''));

        $tideCode = (string) ($coastalTide['status_code'] ?? '');
        $tideCur = isset($coastalTide['current_height_m']) ? (float) $coastalTide['current_height_m'] : null;
        $tidePeakH = $coastalTide['peak_high']['height_m'] ?? null;
        $tidePeakTime = $coastalTide['peak_high']['time_wib'] ?? '-';
        $isHighTide = $v->is_coastal
            && $coastalTide !== null
            && ($tideCode === 'tinggi' || ($tideCur !== null && $tideCur >= 2.05));

        $robHighNote = ($isHighTide && $tideCur !== null && $tidePeakH !== null)
            ? " Pasang tinggi BIG PMKT Pemangkat ({$tideCur} m, puncak {$tidePeakH} m pukul {$tidePeakTime}): waspada genangan rob/pasang muara."
            : '';

        // Ambang batas resmi curah hujan Renkon BPBD Sambas 2026–2028 (Hal. 22)
        if ($rain > 150.0) {
            return [
                'code' => 'awas',
                'label' => 'Awas — Hujan Ekstrem (>150 mm)',
                'ampd_level' => 'awas',
                'is_banjir_kiriman' => false,
                'reason' => "Curah hujan ekstrem {$rain} mm melampaui ambang batas Siaga 3 Renkon (>150 mm). Risiko banjir besar/longsor; aktifkan evakuasi.{$robHighNote}",
            ];
        }

        if ($rain >= 101.0) {
            return [
                'code' => 'siaga',
                'label' => 'Siaga — Hujan Sangat Lebat (101–150 mm)',
                'ampd_level' => 'siaga',
                'is_banjir_kiriman' => false,
                'reason' => "Curah hujan sangat lebat {$rain} mm (ambang Siaga 2 Renkon). Potensi banjir meluas; siapkan posko & evakuasi kelompok rentan.{$robHighNote}",
            ];
        }

        if ($rain >= 50.0) {
            return [
                'code' => 'waspada',
                'label' => 'Waspada — Hujan Lebat (50–100 mm)',
                'ampd_level' => 'waspada',
                'is_banjir_kiriman' => false,
                'reason' => "Curah hujan lebat {$rain} mm (ambang Siaga 1 Renkon). Potensi genangan lokal; aktifkan posko siaga.{$robHighNote}",
            ];
        }

        // Aturan Konektivitas Hulu–Hilir DAS Sambas (Renkon Hal. 21)
        if (
            $upstreamHeavySummary !== null
            && in_array($districtLower, self::DOWNSTREAM_DAS_DISTRICTS, true)
            && in_array($v->susceptibility_level, ['tinggi', 'sedang'], true)
        ) {
            return [
                'code' => 'waspada',
                'label' => 'Waspada Potensi Banjir Kiriman (Hulu DAS)',
                'ampd_level' => 'waspada',
                'is_banjir_kiriman' => true,
                'reason' => "Terdeteksi hujan lebat di wilayah hulu DAS Sambas ({$upstreamHeavySummary}) yang berpotensi meluap ke wilayah tengah/hilir meski cuaca lokal sedang tidak hujan lebat.{$robHighNote}",
            ];
        }

        if (($v->susceptibility_level === 'tinggi' && ($isModerateRain || $isHeavyRain)) || ($v->susceptibility_level === 'sedang' && $isHeavyRain)) {
            $reason = $isHighTide && $tideCur !== null && $tidePeakH !== null
                ? "Kombinasi compound flood: kerawanan {$v->susceptibility_level}, prakiraan {$weather->weather_condition} ({$rain} mm), dan pasang tinggi BIG PMKT Pemangkat ({$tideCur} m, puncak {$tidePeakH} m pukul {$tidePeakTime})."
                : "Kombinasi kerawanan {$v->susceptibility_level} dengan prakiraan {$weather->weather_condition} ({$rain} mm).{$robHighNote}";

            return [
                'code' => 'waspada',
                'label' => 'Waspada (Indikator Sistem)',
                'ampd_level' => 'waspada',
                'is_banjir_kiriman' => false,
                'reason' => $reason,
            ];
        }

        if ($v->is_coastal) {
            if ($isHighTide && $tideCur !== null && $tidePeakH !== null) {
                $robNote = $robHighNote;
            } elseif ($coastalTide !== null && $tideCur !== null && $tidePeakH !== null) {
                $robNote = " Wilayah pesisir (Ina-Tide BIG PMKT: {$tideCur} m, puncak hari ini {$tidePeakH} m pukul {$tidePeakTime}).";
            } else {
                $robNote = ' Wilayah pesisir/Zona Rob: tetap pantau pasang laut (BIG Pemangkat).';
            }
        } else {
            $robNote = '';
        }

        return [
            'code' => 'normal_indikator',
            'label' => 'Normal Berdasarkan Indikator Tersedia',
            'ampd_level' => 'normal',
            'is_banjir_kiriman' => false,
            'reason' => "Belum terdeteksi peningkatan indikator kewaspadaan (bukan jaminan bebas banjir).{$robNote}",
        ];
    }

    /**
     * Rekomendasi moda evakuasi & Aksi Merespon Peringatan Dini (AMPD) sesuai Renkon BPBD 2026–2028.
     */
    public function evacuationGuidance(string $ampdLevel = 'normal'): array
    {
        $districtLower = strtolower((string) ($this->district?->name ?? ''));
        $zone = $this->district?->das_zone;

        if ($zone === 'hulu' || in_array($districtLower, self::UPSTREAM_DAS_DISTRICTS, true)) {
            $zoneLabel = 'Wilayah Hulu / Perbukitan';
            $mode = 'Jalur darat menuju dataran lebih tinggi (Truk, Pick Up, Motor Trail).';
            $threat = 'Limpasan cepat hulu DAS & arus deras.';
        } elseif ($zone === 'pesisir' || $this->is_coastal) {
            $zoneLabel = 'Wilayah Pesisir & Muara (Zona III Rob)';
            $mode = 'Evakuasi darat menjauhi kawasan pantai dan muara dengan memantau pasang surut.';
            $threat = 'Kombinasi hujan lokal & luapan pasang air laut (Rob).';
        } else {
            $zoneLabel = 'Wilayah Bantaran Sungai (Tengah–Hilir DAS)';
            $mode = 'Perahu lokal, perahu karet BPBD, atau speedboat sesuai kondisi genangan & akses jalan.';
            $threat = 'Luapan Sungai Sambas Besar / banjir kiriman dari hulu.';
        }

        $ampdActions = match ($ampdLevel) {
            'awas' => [
                'Status Tanggap Darurat: Evakuasi segera warga terdampak (prioritas lansia, balita, ibu hamil, & disabilitas).',
                'Batas lokal (>60 cm dari lantai): Tinggalkan rumah menuju posko resmi & aktifkan dapur umum/layanan medis.',
            ],
            'siaga' => [
                'Status Siaga Darurat: Aktivasi penuh AMPD & penyiapan posko pengungsian beserta perahu/armada evakuasi.',
                'Batas lokal (30–60 cm): Pindahkan barang ke tempat lebih tinggi & mulai evakuasi kelompok rentan.',
            ],
            'waspada' => [
                'Masa Kesiapsiagaan: Sampaikan peringatan dini ke RT/dusun & periksa kesiapan perahu, pompa, serta logistik awal.',
                'Batas lokal (10–30 cm): Siapkan tempat lebih tinggi untuk mengamankan barang berharga & keluarga.',
            ],
            default => [
                'Pemantauan harian curah hujan BMKG & sosialisasi kesiapsiagaan ke desa rawan.',
                'Kenali titik posko terdekat & simpan kontak Pusdalops BPBD (0821-4930-0028).',
            ],
        };

        return [
            'zone_label' => $zoneLabel,
            'evacuation_mode' => $mode,
            'threat_character' => $threat,
            'ampd_actions' => $ampdActions,
            'para_para_rule' => '10–30 cm: amankan barang di tempat tinggi · 30–60 cm: pindahkan ke tempat lebih tinggi & evakuasi rentan · >60 cm: mengungsi ke posko.',
        ];
    }

    public static function floodHistoryEndYear(?array $years = null): int
    {
        $candidates = array_merge([2025, (int) now()->year], array_map('intval', $years ?? []));

        return max($candidates);
    }

    public function combinedFloodHistory(array $liveVerifiedYears = []): array
    {
        $rawBaseline = is_array($this->bpbd_flood_years_json) ? $this->bpbd_flood_years_json : [];
        $baselineYears = array_values(array_unique(array_filter(
            array_map('intval', $rawBaseline),
            static fn (int $y): bool => $y >= 2000
        )));
        sort($baselineYears);

        $liveYears = array_values(array_unique(array_filter(
            array_map('intval', $liveVerifiedYears),
            static fn (int $y): bool => $y >= 2000
        )));
        sort($liveYears);

        $years = array_values(array_unique(array_merge($baselineYears, $liveYears)));
        sort($years);

        $liveOnlyYears = array_values(array_diff($liveYears, $baselineYears));
        $baseCount = (int) ($this->bpbd_flood_years_count ?? 0);
        $count = max(count($years), $baseCount + count($liveOnlyYears));
        $latestYear = ! empty($years) ? max($years) : null;

        if ($count >= 5) {
            $categoryKey = 'langganan';
            $categoryLabel = 'Langganan';
        } elseif ($count >= 3) {
            $categoryKey = 'sering';
            $categoryLabel = 'Sering';
        } elseif ($count >= 1) {
            $categoryKey = 'pernah';
            $categoryLabel = 'Pernah';
        } else {
            $categoryKey = 'belum_tercatat';
            $categoryLabel = 'Belum tercatat';
        }

        $hasLiveReports = count($liveOnlyYears) > 0;
        $sourceLabel = $hasLiveReports
            ? 'Arsip BPBD 2017–2025 + Kejadian Terverifikasi JageSambas'
            : 'Arsip BPBD 2017–2025';

        return [
            'years' => $years,
            'count' => $count,
            'baseline_years' => $baselineYears,
            'live_years' => $liveOnlyYears,
            'has_live_reports' => $hasLiveReports,
            'latest_year' => $latestYear,
            'end_year' => self::floodHistoryEndYear($years),
            'category_key' => $categoryKey,
            'category_label' => $categoryLabel,
            'source_label' => $sourceLabel,
        ];
    }
}
