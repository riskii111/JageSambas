<?php

namespace App\Services;

use App\Models\Village;
use Illuminate\Support\Facades\Cache;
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
    public static function rasterBounds(?string $metaPath = null): array
    {
        $defaultBounds = [
            [108.90309, 2.08087],
            [109.75031, 2.08087],
            [109.75031, 0.96402],
            [108.90309, 0.96402],
        ];

        $resolvedPath = $metaPath ?? public_path('data/model_metadata_seed.json');
        clearstatcache(true, $resolvedPath);

        if (! is_file($resolvedPath)) {
            return $defaultBounds;
        }

        $mtime = (int) (filemtime($resolvedPath) ?: 0);
        $size = (int) (filesize($resolvedPath) ?: 0);
        $cacheKey = 'spatial_raster_bounds_v1_' . md5($resolvedPath . '|' . $mtime . '|' . $size);

        static $memo = [];
        if (isset($memo[$cacheKey])) {
            return $memo[$cacheKey];
        }

        $bounds = Cache::remember($cacheKey, 3600, static function () use ($resolvedPath, $defaultBounds): array {
            $raw = @file_get_contents($resolvedPath);
            if ($raw === false) {
                return $defaultBounds;
            }

            $metaJson = json_decode($raw, true);
            if (! is_array($metaJson) || empty($metaJson['raster_bounds']) || ! is_array($metaJson['raster_bounds'])) {
                return $defaultBounds;
            }

            return $metaJson['raster_bounds'];
        });

        return $memo[$cacheKey] = $bounds;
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

        $driver = DB::connection()->getDriverName();
        if ($driver === 'pgsql') {
            $pgVillage = Village::select(Village::LIST_COLUMNS)
                ->whereRaw(
                    'geom IS NOT NULL AND ST_Contains(geom, ST_SetSRID(ST_MakePoint(?, ?), 4326))',
                    [$lng, $lat]
                )->with('district')->first();

            if ($pgVillage !== null) {
                return $pgVillage;
            }
        }

        $candidateIds = $this->filterCandidateIdsByBbox(
            $this->getVillageBoundingBoxes($driver === 'pgsql'),
            $lng,
            $lat,
            1e-9,
            1e-9
        );

        if ($candidateIds === []) {
            return null;
        }

        $candidates = Village::with('district')->whereIn('id', $candidateIds)->get();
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
        $limit = max(1, $limit);

        $nearby = [];
        $driver = DB::connection()->getDriverName();

        if ($driver === 'pgsql') {
            $degTol = max($latTol, $lngTol);
            $sql = 'SELECT v.id, v.name, d.name AS district_name, v.code_adm4,
                    ROUND(ST_Distance(v.geom::geography, ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography)) AS distance_m
                FROM villages v
                LEFT JOIN districts d ON d.id = v.district_id
                WHERE v.geom IS NOT NULL';
            $bindings = [$lng, $lat];

            if ($excludeVillageId !== null) {
                $sql .= ' AND v.id <> ?';
                $bindings[] = $excludeVillageId;
            }

            $sql .= ' AND v.geom && ST_Expand(ST_SetSRID(ST_MakePoint(?, ?), 4326), ?)
                AND ST_DWithin(v.geom::geography, ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography, ?)
                ORDER BY distance_m ASC, v.name ASC
                LIMIT ?';
            $bindings[] = $lng;
            $bindings[] = $lat;
            $bindings[] = $degTol;
            $bindings[] = $lng;
            $bindings[] = $lat;
            $bindings[] = $maxMeters;
            $bindings[] = $limit;

            foreach (DB::select($sql, $bindings) as $row) {
                $nearby[] = [
                    'id' => (int) $row->id,
                    'name' => (string) $row->name,
                    'district_name' => $row->district_name !== null ? (string) $row->district_name : null,
                    'code_adm4' => (string) $row->code_adm4,
                    'distance_m' => (int) round((float) $row->distance_m),
                ];
            }

            $hasMissingGeom = Village::query()
                ->whereNull('geom')
                ->whereNotNull('boundary_geojson')
                ->when($excludeVillageId !== null, fn ($q) => $q->where('id', '!=', $excludeVillageId))
                ->exists();

            if (! $hasMissingGeom) {
                return $nearby;
            }
        }

        $candidateIds = $this->filterCandidateIdsByBbox(
            $this->getVillageBoundingBoxes($driver === 'pgsql'),
            $lng,
            $lat,
            $lngTol,
            $latTol,
            $excludeVillageId
        );

        if ($candidateIds !== []) {
            $candidates = Village::with('district')->whereIn('id', $candidateIds)->get();

            foreach ($candidates as $village) {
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
        }

        usort($nearby, function (array $a, array $b): int {
            $cmp = $a['distance_m'] <=> $b['distance_m'];

            return $cmp !== 0 ? $cmp : strcmp($a['name'], $b['name']);
        });

        return array_slice($nearby, 0, $limit);
    }

    /**
     * Muat bounding box ringkas per desa (cache-backed) agar pencarian SQLite/non-PostGIS tidak mendekode 10 MB GeoJSON berulang kali.
     *
     * @return array<int, array{0: float, 1: float, 2: float, 3: float}>
     */
    private function getVillageBoundingBoxes(bool $onlyNullGeom = false): array
    {
        $statsQuery = DB::table('villages')->whereNotNull('boundary_geojson');
        if ($onlyNullGeom) {
            $statsQuery->whereNull('geom');
        }

        $stats = $statsQuery->selectRaw(
            'COUNT(*) AS cnt, MAX(id) AS max_id, MAX(updated_at) AS max_upd, COALESCE(SUM(LENGTH(boundary_geojson)), 0) AS sum_len'
        )->first();

        $count = (int) ($stats->cnt ?? 0);
        if ($count === 0) {
            return [];
        }

        $cacheKey = 'spatial_village_bboxes_v1_' . md5(implode('|', [
            DB::connection()->getDriverName(),
            $onlyNullGeom ? 'nullgeom' : 'all',
            $count,
            (int) ($stats->max_id ?? 0),
            (string) ($stats->max_upd ?? ''),
            (int) ($stats->sum_len ?? 0),
        ]));

        return Cache::remember($cacheKey, 3600, function () use ($onlyNullGeom): array {
            $bboxes = [];

            Village::query()
                ->select(['id', 'boundary_geojson'])
                ->whereNotNull('boundary_geojson')
                ->when($onlyNullGeom, fn ($q) => $q->whereNull('geom'))
                ->orderBy('id')
                ->chunkById(25, function ($rows) use (&$bboxes): void {
                    foreach ($rows as $row) {
                        $geom = json_decode((string) $row->boundary_geojson, true);
                        if (! is_array($geom)) {
                            continue;
                        }
                        $box = $this->extractGeoJsonBounds($geom);
                        if ($box !== null) {
                            $bboxes[(int) $row->id] = $box;
                        }
                    }
                });

            return $bboxes;
        });
    }

    /**
     * @param  array<int, array{0: float, 1: float, 2: float, 3: float}>  $bboxes
     * @return array<int, int>
     */
    private function filterCandidateIdsByBbox(
        array $bboxes,
        float $lng,
        float $lat,
        float $lngTol,
        float $latTol,
        ?int $excludeVillageId = null
    ): array {
        $ids = [];
        foreach ($bboxes as $vid => $box) {
            if ($excludeVillageId !== null && $vid === $excludeVillageId) {
                continue;
            }
            if (
                $lng >= $box[0] - $lngTol
                && $lng <= $box[2] + $lngTol
                && $lat >= $box[1] - $latTol
                && $lat <= $box[3] + $latTol
            ) {
                $ids[] = $vid;
            }
        }

        return $ids;
    }

    /**
     * @return array{0: float, 1: float, 2: float, 3: float}|null
     */
    private function extractGeoJsonBounds(array $geom): ?array
    {
        $type = $geom['type'] ?? null;
        $coords = $geom['coordinates'] ?? null;
        if (! is_array($coords)) {
            return null;
        }

        $rings = [];
        if ($type === 'Polygon' && ! empty($coords[0]) && is_array($coords[0])) {
            $rings[] = $coords[0];
        } elseif ($type === 'MultiPolygon') {
            foreach ($coords as $polygon) {
                if (! empty($polygon[0]) && is_array($polygon[0])) {
                    $rings[] = $polygon[0];
                }
            }
        }

        if ($rings === []) {
            return null;
        }

        $minX = INF;
        $minY = INF;
        $maxX = -INF;
        $maxY = -INF;

        foreach ($rings as $ring) {
            foreach ($ring as $pt) {
                if (! is_array($pt) || ! isset($pt[0], $pt[1])) {
                    continue;
                }
                $x = (float) $pt[0];
                $y = (float) $pt[1];
                if ($x < $minX) {
                    $minX = $x;
                }
                if ($x > $maxX) {
                    $maxX = $x;
                }
                if ($y < $minY) {
                    $minY = $y;
                }
                if ($y > $maxY) {
                    $maxY = $y;
                }
            }
        }

        if (! is_finite($minX) || ! is_finite($minY) || ! is_finite($maxX) || ! is_finite($maxY)) {
            return null;
        }

        return [$minX, $minY, $maxX, $maxY];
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
