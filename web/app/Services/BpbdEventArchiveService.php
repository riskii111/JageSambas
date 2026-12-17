<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

class BpbdEventArchiveService
{
    private const DEFAULT_DATA_FILE = 'data/bpbd_flood_events_2024_2025.json';
    private const EXPOSURE_2026_DATA_FILE = 'data/bpbd_2026_exposure_and_events.json';

    public function load(?string $customPath = null): ?array
    {
        $path = $customPath ?? public_path(self::DEFAULT_DATA_FILE);
        if (! is_file($path)) {
            return null;
        }

        if ($customPath !== null) {
            $decoded = json_decode((string) file_get_contents($path), true);

            return is_array($decoded) ? $decoded : null;
        }

        $mtime = (int) (@filemtime($path) ?: 0);

        return Cache::remember("bpbd_flood_events_2024_2025:{$mtime}", 900, static function () use ($path): ?array {
            $decoded = json_decode((string) file_get_contents($path), true);

            return is_array($decoded) ? $decoded : null;
        });
    }

    public function summary(?string $customPath = null): array
    {
        $raw = $this->load($customPath);
        if (! $raw) {
            return [
                'available' => false,
                'summary' => [],
                'flood_waves' => [],
                'data_caveat' => null,
                'top_deepest_villages' => [],
            ];
        }

        return [
            'available' => true,
            'summary' => is_array($raw['summary'] ?? null) ? $raw['summary'] : [],
            'flood_waves' => array_values((array) ($raw['flood_waves'] ?? [])),
            'data_caveat' => $raw['metadata']['data_caveat'] ?? null,
            'top_deepest_villages' => $this->topDeepestVillages(6, $customPath),
        ];
    }

    public function villageProfileByAdm4(?string $codeAdm4, ?string $customPath = null): ?array
    {
        $adm4 = trim((string) $codeAdm4);
        if ($adm4 === '') {
            return null;
        }

        $map = $this->indexedProfiles($customPath);

        return $map[$adm4] ?? null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function topDeepestVillages(int $limit = 6, ?string $customPath = null): array
    {
        $profiles = array_values(array_filter(
            $this->indexedProfiles($customPath),
            static fn (array $p): bool => ($p['max_depth_cm'] ?? null) !== null
        ));

        usort($profiles, static fn (array $a, array $b): int => ($b['max_depth_cm'] ?? 0) <=> ($a['max_depth_cm'] ?? 0));

        return array_slice($profiles, 0, max(1, $limit));
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function indexedProfiles(?string $customPath = null): array
    {
        $path = $customPath ?? public_path(self::DEFAULT_DATA_FILE);
        if (! is_file($path)) {
            return [];
        }

        $buildIndex = function (?array $raw): array {
            if (! $raw || empty($raw['village_profiles']) || ! is_array($raw['village_profiles'])) {
                return [];
            }

            $map = [];
            foreach ($raw['village_profiles'] as $vp) {
                if (! is_array($vp) || empty($vp['code_adm4'])) {
                    continue;
                }
                $adm4 = (string) $vp['code_adm4'];
                $minCm = isset($vp['min_depth_cm']) && is_numeric($vp['min_depth_cm']) ? (float) $vp['min_depth_cm'] : null;
                $maxCm = isset($vp['max_depth_cm']) && is_numeric($vp['max_depth_cm']) ? (float) $vp['max_depth_cm'] : null;

                $depthLabel = null;
                if ($maxCm !== null) {
                    $minFmt = $minCm !== null ? rtrim(rtrim(number_format($minCm, 1, ',', '.'), '0'), ',') : null;
                    $maxFmt = rtrim(rtrim(number_format($maxCm, 1, ',', '.'), '0'), ',');
                    $depthLabel = ($minFmt !== null && abs($maxCm - $minCm) >= 1.0)
                        ? "{$minFmt}–{$maxFmt} cm"
                        : "{$maxFmt} cm";
                }

                $map[$adm4] = [
                    'code_adm4' => $adm4,
                    'name' => (string) ($vp['name'] ?? ''),
                    'district_name' => (string) ($vp['district_name'] ?? ''),
                    'waves' => array_values((array) ($vp['waves'] ?? [])),
                    'waves_count' => (int) ($vp['waves_count'] ?? 0),
                    'min_depth_cm' => $minCm,
                    'max_depth_cm' => $maxCm,
                    'depth_label' => $depthLabel,
                    'peak_kk' => (int) ($vp['peak_kk'] ?? 0),
                    'peak_people' => (int) ($vp['peak_people'] ?? 0),
                    'peak_houses_flooded' => (int) ($vp['peak_houses_flooded'] ?? 0),
                    'peak_evacuees' => (int) ($vp['peak_evacuees'] ?? 0),
                    'peak_land_ha' => isset($vp['peak_land_ha']) ? (float) $vp['peak_land_ha'] : 0.0,
                    'observations_count' => (int) ($vp['observations_count'] ?? 0),
                ];
            }

            return $map;
        };

        if ($customPath !== null) {
            return $buildIndex($this->load($customPath));
        }

        $mtime = (int) (@filemtime($path) ?: 0);

        return Cache::remember("bpbd_flood_events_idx_2024_2025:{$mtime}", 900, function () use ($path, $buildIndex): array {
            return $buildIndex($this->load($path));
        });
    }

    public function load2026(?string $customPath = null): ?array
    {
        $path = $customPath ?? public_path(self::EXPOSURE_2026_DATA_FILE);
        if (! is_file($path)) {
            return null;
        }

        if ($customPath !== null) {
            $decoded = json_decode((string) file_get_contents($path), true);

            return is_array($decoded) ? $decoded : null;
        }

        $mtime = (int) (@filemtime($path) ?: 0);

        return Cache::remember("bpbd_2026_exposure:{$mtime}", 900, static function () use ($path): ?array {
            $decoded = json_decode((string) file_get_contents($path), true);

            return is_array($decoded) ? $decoded : null;
        });
    }

    public function summary2026(?string $customPath = null): array
    {
        $raw = $this->load2026($customPath);
        if (! $raw) {
            return [
                'available' => false,
                'as_of_date' => null,
                'events_2026_summary' => [],
                'events_2026' => [],
                'potential_summary' => [],
                'top_potential_villages' => [],
                'top_potential_districts' => [],
            ];
        }

        $potentialSummary = is_array($raw['potential_summary'] ?? null) ? $raw['potential_summary'] : [];

        return [
            'available' => true,
            'as_of_date' => $raw['metadata']['as_of_date'] ?? ($raw['events_2026_summary']['as_of_date'] ?? null),
            'events_2026_summary' => is_array($raw['events_2026_summary'] ?? null) ? $raw['events_2026_summary'] : [],
            'events_2026' => array_values((array) ($raw['events_2026'] ?? [])),
            'potential_summary' => $potentialSummary,
            'top_potential_villages' => array_values((array) ($potentialSummary['top_villages'] ?? [])),
            'top_potential_districts' => array_values((array) ($potentialSummary['top_districts'] ?? [])),
        ];
    }

    /**
     * @return array{code_adm4: string, event_2026: ?array<string, mixed>, potential: ?array<string, mixed>}|null
     */
    public function villageExposureByAdm4(?string $codeAdm4, ?string $customPath = null): ?array
    {
        $adm4 = trim((string) $codeAdm4);
        if ($adm4 === '') {
            return null;
        }

        $map = $this->indexedExposure2026($customPath);

        return $map[$adm4] ?? null;
    }

    /**
     * @return array<string, array{code_adm4: string, event_2026: ?array<string, mixed>, potential: ?array<string, mixed>}>
     */
    private function indexedExposure2026(?string $customPath = null): array
    {
        $path = $customPath ?? public_path(self::EXPOSURE_2026_DATA_FILE);
        if (! is_file($path)) {
            return [];
        }

        $buildIndex = static function (?array $raw): array {
            if (! $raw) {
                return [];
            }

            $map = [];

            foreach ((array) ($raw['events_2026'] ?? []) as $ev) {
                if (! is_array($ev) || empty($ev['code_adm4'])) {
                    continue;
                }
                $adm4 = (string) $ev['code_adm4'];
                $map[$adm4] ??= [
                    'code_adm4' => $adm4,
                    'event_2026' => null,
                    'potential' => null,
                ];
                $map[$adm4]['event_2026'] = [
                    'event_date' => (string) ($ev['event_date'] ?? ''),
                    'event_date_label' => (string) ($ev['event_date_label'] ?? ''),
                    'kk_affected' => (int) ($ev['kk_affected'] ?? 0),
                    'houses_flooded' => (int) ($ev['houses_flooded'] ?? 0),
                ];
            }

            foreach ((array) ($raw['potential_villages'] ?? []) as $pv) {
                if (! is_array($pv) || empty($pv['code_adm4'])) {
                    continue;
                }
                $adm4 = (string) $pv['code_adm4'];
                $map[$adm4] ??= [
                    'code_adm4' => $adm4,
                    'event_2026' => null,
                    'potential' => null,
                ];
                $map[$adm4]['potential'] = [
                    'kk' => (int) ($pv['kk'] ?? 0),
                    'people' => (int) ($pv['people'] ?? 0),
                    'evacuees' => (int) ($pv['evacuees'] ?? 0),
                    'houses' => (int) ($pv['houses'] ?? 0),
                    'schools' => (int) ($pv['schools'] ?? 0),
                    'worship_places' => (int) ($pv['worship_places'] ?? 0),
                ];
            }

            return $map;
        };

        if ($customPath !== null) {
            return $buildIndex($this->load2026($customPath));
        }

        $mtime = (int) (@filemtime($path) ?: 0);

        return Cache::remember("bpbd_2026_exposure_idx:{$mtime}", 900, function () use ($path, $buildIndex): array {
            return $buildIndex($this->load2026($path));
        });
    }
}
