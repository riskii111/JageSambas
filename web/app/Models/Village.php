<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Village extends Model
{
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
        'official_alert_status',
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
        'official_alert_status',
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

    public function weatherObservations(): HasMany
    {
        return $this->hasMany(WeatherObservation::class);
    }

    public function latestWeather(): HasOne
    {
        return $this->hasOne(WeatherObservation::class)->latestOfMany('forecast_time');
    }

    /**
     * Ambil cuaca desa ini; bila sampel BMKG disimpan per kecamatan (19 kecamatan),
     * gunakan observasi BMKG terbaru dari kecamatan yang sama.
     */
    public function effectiveWeather(): ?WeatherObservation
    {
        if ($this->relationLoaded('latestWeather')) {
            return $this->latestWeather;
        }

        $own = $this->latestWeather()->first();
        if ($own !== null) {
            return $own;
        }

        if (! $this->district_id) {
            return null;
        }

        return WeatherObservation::whereHas('village', fn ($q) => $q->where('district_id', $this->district_id))
            ->orderByDesc('forecast_time')
            ->first();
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

    /**
     * Matriks Kewaspadaan Sistem (Bab 3.3) — dihitung terpisah dari status resmi BPBD.
     * Tidak pernah menampilkan "Normal" jika data cuaca atau analisis kerawanan belum tersedia.
     */
    public function computedSystemAlert(?int $verifiedReportsCount = null): array
    {
        $verifiedCount = $verifiedReportsCount
            ?? $this->floodReports()->where('status', FloodReport::STATUS_TERVERIFIKASI)->count();

        if ($verifiedCount > 0) {
            return [
                'code' => 'kejadian_terlaporkan',
                'label' => 'Kejadian Terlaporkan',
                'reason' => "{$verifiedCount} laporan kejadian terverifikasi aktif di desa ini.",
            ];
        }

        $weather = $this->relationLoaded('latestWeather') && $this->latestWeather !== null
            ? $this->latestWeather
            : $this->effectiveWeather();

        if ($this->susceptibility_level === null || $weather === null) {
            return [
                'code' => 'belum_tersedia',
                'label' => 'Informasi Belum Tersedia',
                'reason' => 'Data kerawanan model atau observasi cuaca BMKG belum tersedia/diperbarui.',
            ];
        }

        $rain = (float) $weather->rainfall_mm;
        $cond = strtolower($weather->weather_condition);
        $isHeavyRain = $rain >= 15.0 || str_contains($cond, 'lebat') || str_contains($cond, 'petir');
        $isModerateRain = $rain >= 5.0 || str_contains($cond, 'sedang');

        if (($this->susceptibility_level === 'tinggi' && $isModerateRain) || ($this->susceptibility_level === 'sedang' && $isHeavyRain)) {
            return [
                'code' => 'waspada',
                'label' => 'Waspada (Indikator Sistem)',
                'reason' => "Kombinasi kerawanan {$this->susceptibility_level} dengan prakiraan {$weather->weather_condition} ({$rain} mm).",
            ];
        }

        return [
            'code' => 'normal_indikator',
            'label' => 'Normal Berdasarkan Indikator Tersedia',
            'reason' => 'Belum terdeteksi peningkatan indikator kewaspadaan (bukan jaminan bebas banjir).',
        ];
    }
}
