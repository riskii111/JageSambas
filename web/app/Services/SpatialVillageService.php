<?php

namespace App\Services;

use App\Models\Village;
use Illuminate\Support\Facades\DB;

class SpatialVillageService
{
    // Batas resmi Kabupaten Sambas berdasarkan paket data batas_kabupaten_sambas.geojson (+ margin aman tipis)
    public const MIN_LAT = 0.95;
    public const MAX_LAT = 2.12;
    public const MIN_LNG = 108.85;
    public const MAX_LNG = 109.76;

    /**
     * Kembalikan koordinat bounding raster kerawanan ML Sambas dari metadata model.
     */
    public static function rasterBounds(): array
    {
        $metaPath = public_path('data/model_metadata_seed.json');
        $metaJson = is_file($metaPath) ? (json_decode((string) file_get_contents($metaPath), true) ?: []) : [];

        return $metaJson['raster_bounds'] ?? [
            [108.90309, 2.08087],
            [109.75031, 2.08087],
            [109.75031, 0.96402],
            [108.90309, 0.96402],
        ];
    }

    public function isWithinSambasBounds(float $lat, float $lng): bool
    {
        return $lat >= self::MIN_LAT
            && $lat <= self::MAX_LAT
            && $lng >= self::MIN_LNG
            && $lng <= self::MAX_LNG;
    }

    public static function coordinateRules(): array
    {
        return [
            'latitude' => ['required', 'numeric', 'between:' . self::MIN_LAT . ',' . self::MAX_LAT],
            'longitude' => ['required', 'numeric', 'between:' . self::MIN_LNG . ',' . self::MAX_LNG],
        ];
    }

    /**
     * Pembulatan koordinat untuk endpoint publik (~1.1 km) agar lokasi rumah pelapor terlindungi.
     */
    public function roundForPublic(float $coordinate): float
    {
        return round($coordinate, 2);
    }

    public function detectVillage(float $lat, float $lng): ?Village
    {
        if (! $this->isWithinSambasBounds($lat, $lng)) {
            return null;
        }

        if (DB::connection()->getDriverName() === 'pgsql') {
            return Village::select(Village::LIST_COLUMNS)
                ->whereRaw(
                    'geom IS NOT NULL AND ST_Contains(geom, ST_SetSRID(ST_MakePoint(?, ?), 4326))',
                    [$lng, $lat]
                )->with('district')->first();
        }

        $candidates = Village::with('district')->whereNotNull('boundary_geojson')->get();
        foreach ($candidates as $village) {
            if ($this->isPointInsideVillage($lat, $lng, $village)) {
                return $village;
            }
        }

        return null;
    }

    public function isPointInsideVillage(float $lat, float $lng, Village $village): bool
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            return Village::where('id', $village->id)
                ->whereRaw('geom IS NOT NULL AND ST_Contains(geom, ST_SetSRID(ST_MakePoint(?, ?), 4326))', [$lng, $lat])
                ->exists();
        }

        if (empty($village->boundary_geojson)) {
            return false;
        }

        $geom = json_decode($village->boundary_geojson, true);
        if (! is_array($geom) || ! isset($geom['type'], $geom['coordinates'])) {
            return false;
        }

        return $this->pointInGeoJson($lng, $lat, $geom);
    }

    /**
     * Cari desa tetangga terdekat yang batas poligonnya berjarak <= maxMeters dari koordinat GPS.
     *
     * @return array<int, array{id: int, name: string, district_name: ?string, code_adm4: string, distance_m: int}>
     */
    public function nearbyBorderVillages(
        float $lat,
        float $lng,
        ?int $excludeVillageId = null,
        float $maxMeters = 200.0,
        int $limit = 3
    ): array {
        if (! $this->isWithinSambasBounds($lat, $lng)) {
            return [];
        }

        $mPerDegLat = 110540.0;
        $mPerDegLng = max(1.0, 111320.0 * cos(deg2rad($lat)));
        $latTol = ($maxMeters / $mPerDegLat) + 0.0005;
        $lngTol = ($maxMeters / $mPerDegLng) + 0.0005;

        $candidates = Village::with('district')->whereNotNull('boundary_geojson')->get();
        $nearby = [];

        foreach ($candidates as $village) {
            if ($excludeVillageId !== null && $village->id === $excludeVillageId) {
                continue;
            }

            $geom = json_decode((string) $village->boundary_geojson, true);
            if (! is_array($geom) || ! isset($geom['type'], $geom['coordinates'])) {
                continue;
            }

            $minDist = $this->minDistanceToGeoJsonMeters(
                $lng,
                $lat,
                $geom,
                $lngTol,
                $latTol,
                $mPerDegLng,
                $mPerDegLat
            );

            if ($minDist <= $maxMeters) {
                $nearby[] = [
                    'id' => (int) $village->id,
                    'name' => (string) $village->name,
                    'district_name' => $village->district?->name,
                    'code_adm4' => (string) $village->code_adm4,
                    'distance_m' => (int) round($minDist),
                ];
            }
        }

        usort($nearby, function (array $a, array $b): int {
            $cmp = $a['distance_m'] <=> $b['distance_m'];

            return $cmp !== 0 ? $cmp : strcmp($a['name'], $b['name']);
        });

        return array_slice($nearby, 0, max(1, $limit));
    }

    private function minDistanceToGeoJsonMeters(
        float $x,
        float $y,
        array $geom,
        float $lngTol,
        float $latTol,
        float $mPerDegLng,
        float $mPerDegLat
    ): float {
        $type = $geom['type'];
        $coords = $geom['coordinates'];
        $minDist = INF;

        if ($type === 'Polygon') {
            if (! empty($coords[0])) {
                $minDist = $this->minDistanceToRingMeters($x, $y, $coords[0], $lngTol, $latTol, $mPerDegLng, $mPerDegLat);
            }
        } elseif ($type === 'MultiPolygon') {
            foreach ($coords as $polygon) {
                if (empty($polygon[0])) {
                    continue;
                }
                $d = $this->minDistanceToRingMeters($x, $y, $polygon[0], $lngTol, $latTol, $mPerDegLng, $mPerDegLat);
                if ($d < $minDist) {
                    $minDist = $d;
                }
            }
        }

        return $minDist;
    }

    private function minDistanceToRingMeters(
        float $x,
        float $y,
        array $ring,
        float $lngTol,
        float $latTol,
        float $mPerDegLng,
        float $mPerDegLat
    ): float {
        $n = count($ring);
        if ($n < 2) {
            return INF;
        }

        $minX = INF;
        $maxX = -INF;
        $minY = INF;
        $maxY = -INF;
        foreach ($ring as $pt) {
            $rx = (float) $pt[0];
            $ry = (float) $pt[1];
            if ($rx < $minX) {
                $minX = $rx;
            }
            if ($rx > $maxX) {
                $maxX = $rx;
            }
            if ($ry < $minY) {
                $minY = $ry;
            }
            if ($ry > $maxY) {
                $maxY = $ry;
            }
        }

        if ($x < $minX - $lngTol || $x > $maxX + $lngTol || $y < $minY - $latTol || $y > $maxY + $latTol) {
            return INF;
        }

        $minDist = INF;
        $j = $n - 1;
        for ($i = 0; $i < $n; $i++) {
            $d = $this->pointToSegmentMeters(
                $x,
                $y,
                (float) $ring[$j][0],
                (float) $ring[$j][1],
                (float) $ring[$i][0],
                (float) $ring[$i][1],
                $mPerDegLng,
                $mPerDegLat
            );
            if ($d < $minDist) {
                $minDist = $d;
            }
            $j = $i;
        }

        return $minDist;
    }

    private function pointToSegmentMeters(
        float $px,
        float $py,
        float $ax,
        float $ay,
        float $bx,
        float $by,
        float $mPerDegLng,
        float $mPerDegLat
    ): float {
        $axm = ($ax - $px) * $mPerDegLng;
        $aym = ($ay - $py) * $mPerDegLat;
        $bxm = ($bx - $px) * $mPerDegLng;
        $bym = ($by - $py) * $mPerDegLat;

        $dx = $bxm - $axm;
        $dy = $bym - $aym;
        $lenSq = ($dx * $dx) + ($dy * $dy);
        $t = $lenSq > 0.0
            ? max(0.0, min(1.0, (-$axm * $dx - $aym * $dy) / $lenSq))
            : 0.0;

        $projX = $axm + $t * $dx;
        $projY = $aym + $t * $dy;

        return sqrt(($projX * $projX) + ($projY * $projY));
    }

    private function pointInGeoJson(float $x, float $y, array $geom): bool
    {
        $type = $geom['type'];
        $coords = $geom['coordinates'];

        if ($type === 'Polygon') {
            return $this->pointInPolygon($x, $y, $coords);
        }

        if ($type === 'MultiPolygon') {
            foreach ($coords as $polygon) {
                if ($this->pointInPolygon($x, $y, $polygon)) {
                    return true;
                }
            }
        }

        return false;
    }

    private function pointInPolygon(float $x, float $y, array $polygonCoords): bool
    {
        if (empty($polygonCoords) || ! $this->pointInRing($x, $y, $polygonCoords[0])) {
            return false;
        }

        $count = count($polygonCoords);
        for ($i = 1; $i < $count; $i++) {
            if ($this->pointInRing($x, $y, $polygonCoords[$i])) {
                return false;
            }
        }

        return true;
    }

    private function pointInRing(float $x, float $y, array $ring): bool
    {
        $n = count($ring);
        if ($n < 3) {
            return false;
        }

        $inside = false;
        $j = $n - 1;
        for ($i = 0; $i < $n; $i++) {
            $xi = (float) $ring[$i][0];
            $yi = (float) $ring[$i][1];
            $xj = (float) $ring[$j][0];
            $yj = (float) $ring[$j][1];

            $dy = ($yj - $yi) ?: 1e-12;
            if ((($yi > $y) !== ($yj > $y)) && ($x < ($xj - $xi) * ($y - $yi) / $dy + $xi)) {
                $inside = ! $inside;
            }
            $j = $i;
        }

        return $inside;
    }
}
