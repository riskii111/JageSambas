<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

class BwskHydrologyService
{
    private const DEFAULT_DATA_FILE = 'data/bwsk_pda_sambas.json';

    public function publicPayload(?string $customPath = null): array
    {
        if (! config('services.jagesambas.enable_bwsk_layer', true)) {
            return [
                'enabled' => false,
                'status' => 'disabled',
                'agency' => 'Balai Wilayah Sungai Kalimantan I (BWSK I)',
                'das' => 'DAS Sambas',
                'request_ref' => 'Surat No. 938/PL37/MIF/LL/2026',
                'stations_count' => 0,
                'stations' => [],
            ];
        }

        $path = $customPath ?? public_path(self::DEFAULT_DATA_FILE);
        if ($customPath !== null) {
            return $this->readPayloadFromPath($path);
        }

        $mtime = is_file($path) ? (string) (@filemtime($path) ?: 0) : 'missing';

        return Cache::remember(
            'bwsk_pda_payload:' . (int) config('services.jagesambas.enable_bwsk_layer', true) . ':' . $mtime,
            300,
            fn () => $this->readPayloadFromPath($path)
        );
    }

    private function readPayloadFromPath(string $path): array
    {
        if (! is_file($path)) {
            return [
                'enabled' => false,
                'status' => 'missing_file',
                'agency' => 'Balai Wilayah Sungai Kalimantan I (BWSK I)',
                'das' => 'DAS Sambas',
                'request_ref' => 'Surat No. 938/PL37/MIF/LL/2026',
                'stations_count' => 0,
                'stations' => [],
            ];
        }

        $raw = json_decode((string) file_get_contents($path), true);
        if (! is_array($raw)) {
            return [
                'enabled' => false,
                'status' => 'invalid_json',
                'agency' => 'Balai Wilayah Sungai Kalimantan I (BWSK I)',
                'das' => 'DAS Sambas',
                'request_ref' => 'Surat No. 938/PL37/MIF/LL/2026',
                'stations_count' => 0,
                'stations' => [],
            ];
        }

        $agency = (string) ($raw['agency'] ?? 'Balai Wilayah Sungai Kalimantan I (BWSK I)');
        $das = (string) ($raw['das'] ?? 'DAS Sambas');
        $requestRef = (string) ($raw['request_ref'] ?? 'Surat No. 938/PL37/MIF/LL/2026');

        // Tolak jika masih dummy atau flag enabled belum diaktifkan
        if (($raw['enabled'] ?? false) !== true || ! empty($raw['is_simulated'])) {
            return [
                'enabled' => false,
                'status' => (string) ($raw['status'] ?? 'awaiting_official_data'),
                'agency' => $agency,
                'das' => $das,
                'request_ref' => $requestRef,
                'stations_count' => 0,
                'stations' => [],
            ];
        }

        $validStations = [];
        foreach ((array) ($raw['stations'] ?? []) as $st) {
            if (! is_array($st)) {
                continue;
            }
            $lat = $st['latitude'] ?? null;
            $lng = $st['longitude'] ?? null;
            if (! is_numeric($lat) || ! is_numeric($lng)) {
                continue;
            }
            $latF = (float) $lat;
            $lngF = (float) $lng;

            // Validasi ketat koordinat dalam kotak wilayah Kab. Sambas / DAS Sambas
            if ($latF < 0.8 || $latF > 2.2 || $lngF < 108.7 || $lngF > 110.0) {
                continue;
            }

            $thresholds = is_array($st['thresholds_cm'] ?? null) ? $st['thresholds_cm'] : [];
            $validStations[] = [
                'station_code' => (string) ($st['station_code'] ?? ('PDA-' . (count($validStations) + 1))),
                'name' => (string) ($st['name'] ?? 'Pos Duga Air DAS Sambas'),
                'river' => (string) ($st['river'] ?? 'DAS Sambas'),
                'das_zone' => (string) ($st['das_zone'] ?? '-'),
                'latitude' => round($latF, 6),
                'longitude' => round($lngF, 6),
                'observation_period' => (string) ($st['observation_period'] ?? '-'),
                'latest_tma_cm' => isset($st['latest_tma_cm']) && is_numeric($st['latest_tma_cm']) ? (float) $st['latest_tma_cm'] : null,
                'max_tma_cm' => isset($st['max_tma_cm']) && is_numeric($st['max_tma_cm']) ? (float) $st['max_tma_cm'] : null,
                'min_tma_cm' => isset($st['min_tma_cm']) && is_numeric($st['min_tma_cm']) ? (float) $st['min_tma_cm'] : null,
                'thresholds_cm' => [
                    'normal_max' => isset($thresholds['normal_max']) && is_numeric($thresholds['normal_max']) ? (float) $thresholds['normal_max'] : null,
                    'waspada' => isset($thresholds['waspada']) && is_numeric($thresholds['waspada']) ? (float) $thresholds['waspada'] : null,
                    'siaga' => isset($thresholds['siaga']) && is_numeric($thresholds['siaga']) ? (float) $thresholds['siaga'] : null,
                    'awas' => isset($thresholds['awas']) && is_numeric($thresholds['awas']) ? (float) $thresholds['awas'] : null,
                ],
                'has_discharge' => (bool) ($st['has_discharge'] ?? false),
                'has_cross_section' => (bool) ($st['has_cross_section'] ?? false),
            ];
        }

        $isEnabled = count($validStations) > 0;

        return [
            'enabled' => $isEnabled,
            'status' => $isEnabled ? 'active' : 'no_valid_stations',
            'agency' => $agency,
            'das' => $das,
            'request_ref' => $requestRef,
            'stations_count' => count($validStations),
            'stations' => $validStations,
        ];
    }
}
