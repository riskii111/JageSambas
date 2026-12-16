<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

class BpbdEventArchiveService
{
    private const DEFAULT_DATA_FILE = 'data/bpbd_flood_events_2024_2025.json';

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
}
