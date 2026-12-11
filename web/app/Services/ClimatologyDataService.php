<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

class ClimatologyDataService
{
    public const PALOH_OFFICIAL_REL = 'data/bmkg_paloh_official.json';
    public const PALOH_SIMULATED_REL = 'data/simulated/bmkg_paloh_simulated.json';
    public const STAKLIM_OFFICIAL_REL = 'data/bmkg_staklim_official.json';
    public const STAKLIM_SIMULATED_REL = 'data/simulated/bmkg_staklim_simulated.json';

    public function loadPalohDataset(?string $officialPath = null, ?string $simulatedPath = null): ?array
    {
        return $this->resolveDataset(
            $officialPath ?? public_path(self::PALOH_OFFICIAL_REL),
            $simulatedPath ?? public_path(self::PALOH_SIMULATED_REL)
        );
    }

    public function loadStaklimDataset(?string $officialPath = null, ?string $simulatedPath = null): ?array
    {
        return $this->resolveDataset(
            $officialPath ?? public_path(self::STAKLIM_OFFICIAL_REL),
            $simulatedPath ?? public_path(self::STAKLIM_SIMULATED_REL)
        );
    }

    public function getDashboardBundle(?string $baseDir = null): array
    {
        $palohOfficial = $baseDir !== null ? rtrim($baseDir, '/\\') . DIRECTORY_SEPARATOR . 'bmkg_paloh_official.json' : null;
        $palohSimulated = $baseDir !== null ? rtrim($baseDir, '/\\') . DIRECTORY_SEPARATOR . 'simulated' . DIRECTORY_SEPARATOR . 'bmkg_paloh_simulated.json' : null;
        $staklimOfficial = $baseDir !== null ? rtrim($baseDir, '/\\') . DIRECTORY_SEPARATOR . 'bmkg_staklim_official.json' : null;
        $staklimSimulated = $baseDir !== null ? rtrim($baseDir, '/\\') . DIRECTORY_SEPARATOR . 'simulated' . DIRECTORY_SEPARATOR . 'bmkg_staklim_simulated.json' : null;

        $paloh = $this->loadPalohDataset($palohOfficial, $palohSimulated);
        $staklim = $this->loadStaklimDataset($staklimOfficial, $staklimSimulated);

        $hasAny = $paloh !== null || $staklim !== null;
        $anySimulated = (bool) (($paloh['is_simulated'] ?? false) || ($staklim['is_simulated'] ?? false));

        return [
            'paloh' => $paloh,
            'staklim' => $staklim,
            'has_any' => $hasAny,
            'any_simulated' => $anySimulated,
        ];
    }

    private function resolveDataset(string $officialPath, string $simulatedPath): ?array
    {
        $allowSimulated = (bool) config('services.jagesambas.allow_simulated_climatology', true);
        $officialMtime = is_file($officialPath) ? (string) (@filemtime($officialPath) ?: 0) : '0';
        $simulatedMtime = is_file($simulatedPath) ? (string) (@filemtime($simulatedPath) ?: 0) : '0';
        $cacheKey = 'climatology_ds:' . (int) $allowSimulated . ':' . md5("{$officialPath}:{$officialMtime}|{$simulatedPath}:{$simulatedMtime}");

        return Cache::remember($cacheKey, 300, static function () use ($officialPath, $simulatedPath, $allowSimulated): ?array {
            if (is_file($officialPath)) {
                $decoded = json_decode((string) file_get_contents($officialPath), true);
                if (is_array($decoded) && empty($decoded['is_simulated'])) {
                    $decoded['resolved_mode'] = 'official';
                    $decoded['is_simulated'] = false;

                    return $decoded;
                }
            }

            if (! $allowSimulated) {
                return null;
            }

            if (is_file($simulatedPath)) {
                $decoded = json_decode((string) file_get_contents($simulatedPath), true);
                if (is_array($decoded)) {
                    $decoded['resolved_mode'] = 'simulated';
                    $decoded['is_simulated'] = true;

                    return $decoded;
                }
            }

            return null;
        });
    }
}
