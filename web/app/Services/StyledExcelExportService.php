<?php

namespace App\Services;

use App\Models\FloodReport;
use App\Models\Village;
use App\Models\VillageFloodImpact;
use Illuminate\Support\Collection;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

/**
 * Menghasilkan file Excel (.xlsx / Office Open XML) multi-sheet berformat resmi
 * menggunakan PHP ZipArchive bawaan tanpa dependensi Composer tambahan.
 */
class StyledExcelExportService
{
    private const STYLE_TITLE = 1;
    private const STYLE_SUBTITLE = 2;
    private const STYLE_HEADER_LEFT = 3;
    private const STYLE_HEADER_CENTER = 4;
    private const STYLE_HEADER_RIGHT = 5;
    private const STYLE_BODY_ODD_LEFT = 6;
    private const STYLE_BODY_ODD_CENTER = 7;
    private const STYLE_BODY_ODD_INT = 8;
    private const STYLE_BODY_EVEN_LEFT = 9;
    private const STYLE_BODY_EVEN_CENTER = 10;
    private const STYLE_BODY_EVEN_INT = 11;
    private const STYLE_TOTAL_LEFT = 12;
    private const STYLE_TOTAL_CENTER = 13;
    private const STYLE_TOTAL_INT = 14;
    private const STYLE_BADGE_DANGER = 15;
    private const STYLE_BADGE_WARNING = 16;
    private const STYLE_BADGE_SAFE = 17;

    /**
     * Bersihkan sel teks dari karakter ilegal XML serta cegah CSV/Excel formula injection.
     */
    public function sanitizeCell(?string $value): string
    {
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', ' ', (string) ($value ?? '')) ?? '';
        $clean = trim(preg_replace('/\s*\R\s*/u', ' ', $clean) ?? '');
        if ($clean !== '' && in_array($clean[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $clean;
        }

        return $clean;
    }

    /**
     * Unduh workbook Excel (.xlsx) sebagai HTTP StreamedResponse.
     *
     * @param  array<int, array<string, mixed>>  $sheets
     */
    public function downloadResponse(array $sheets, string $filename): StreamedResponse
    {
        $binary = $this->buildWorkbookBinary($sheets);

        return response()->streamDownload(static function () use ($binary): void {
            echo $binary;
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0, no-cache, must-revalidate',
        ]);
    }

    /**
     * Susun Sheet 1 ("Rekap Dampak Wilayah") untuk lingkup Kabupaten (BPBD) atau Desa (Operator).
     *
     * @param  Collection<int, Village>  $villages
     * @param  array<int, array{total: int, active: int, max_depth_cm: ?int}>  $reportStatsByVillage
     */
    public function buildRegionalImpactSheet(
        Collection $villages,
        array $reportStatsByVillage,
        string $title,
        string $subtitle,
    ): array {
        $rows = [];
        $sumHouses = 0;
        $sumKk = 0;
        $sumPeople = 0;
        $sumElderly = 0;
        $sumToddlers = 0;
        $sumPregnant = 0;
        $sumDisabled = 0;
        $sumVulnerable = 0;
        $sumReports = 0;
        $sumActive = 0;
        $overallMaxDepth = null;

        foreach ($villages->values() as $idx => $village) {
            $stats = $reportStatsByVillage[$village->id] ?? ['total' => 0, 'active' => 0, 'max_depth_cm' => null];
            $houses = max(0, (int) ($village->affected_houses_count ?? 0));
            $kk = max(0, (int) ($village->affected_kk_count ?? 0));
            $people = max(0, (int) ($village->affected_people_count ?? 0));
            $elderly = max(0, (int) ($village->vulnerable_elderly_count ?? 0));
            $toddlers = max(0, (int) ($village->vulnerable_toddlers_count ?? 0));
            $pregnant = max(0, (int) ($village->vulnerable_pregnant_count ?? 0));
            $disabled = max(0, (int) ($village->vulnerable_disabled_count ?? 0));
            $vulnerable = $elderly + $toddlers + $pregnant + $disabled;
            $totalReports = (int) ($stats['total'] ?? 0);
            $activeReports = (int) ($stats['active'] ?? 0);
            $maxDepth = $stats['max_depth_cm'] ?? null;

            $sumHouses += $houses;
            $sumKk += $kk;
            $sumPeople += $people;
            $sumElderly += $elderly;
            $sumToddlers += $toddlers;
            $sumPregnant += $pregnant;
            $sumDisabled += $disabled;
            $sumVulnerable += $vulnerable;
            $sumReports += $totalReports;
            $sumActive += $activeReports;
            if ($maxDepth !== null && ($overallMaxDepth === null || $maxDepth > $overallMaxDepth)) {
                $overallMaxDepth = $maxDepth;
            }

            $alertStatus = strtolower((string) ($village->official_alert_status ?: 'normal'));
            $alertBadge = match ($alertStatus) {
                'awas', 'siaga' => 'danger',
                'waspada' => 'warning',
                default => 'safe',
            };
            $roadStatus = strtolower((string) ($village->road_access_status ?: Village::ROAD_ACCESS_LANCAR));
            $roadBadge = match ($roadStatus) {
                Village::ROAD_ACCESS_WAJIB_PERAHU => 'danger',
                Village::ROAD_ACCESS_TERBATAS => 'warning',
                default => 'safe',
            };

            $rows[] = [
                $idx + 1,
                $village->district?->name ?? '-',
                $village->name,
                ['value' => strtoupper($alertStatus), 'badge' => $alertBadge],
                ['value' => $village->roadAccessLabel(), 'badge' => $roadBadge],
                $maxDepth !== null ? ['value' => (int) $maxDepth, 'type' => 'int'] : '-',
                ['value' => $houses, 'type' => 'int'],
                ['value' => $kk, 'type' => 'int'],
                ['value' => $people, 'type' => 'int'],
                ['value' => $elderly, 'type' => 'int'],
                ['value' => $toddlers, 'type' => 'int'],
                ['value' => $pregnant, 'type' => 'int'],
                ['value' => $disabled, 'type' => 'int'],
                ['value' => $vulnerable, 'type' => 'int'],
                ['value' => $totalReports, 'type' => 'int'],
                ['value' => $activeReports, 'type' => 'int'],
            ];
        }

        if ($rows === []) {
            $rows[] = [
                1,
                '-',
                'Belum ada wilayah terdampak / laporan pada filter terpilih',
                '-',
                '-',
                '-',
                ['value' => 0, 'type' => 'int'],
                ['value' => 0, 'type' => 'int'],
                ['value' => 0, 'type' => 'int'],
                ['value' => 0, 'type' => 'int'],
                ['value' => 0, 'type' => 'int'],
                ['value' => 0, 'type' => 'int'],
                ['value' => 0, 'type' => 'int'],
                ['value' => 0, 'type' => 'int'],
                ['value' => 0, 'type' => 'int'],
                ['value' => 0, 'type' => 'int'],
            ];
        }

        return [
            'name' => 'Rekap Dampak Wilayah',
            'title' => $title,
            'subtitle' => $subtitle,
            'columns' => [
                ['label' => 'No', 'width' => 6, 'align' => 'center', 'type' => 'int'],
                ['label' => 'Kecamatan', 'width' => 18, 'align' => 'left', 'type' => 'string'],
                ['label' => 'Desa', 'width' => 24, 'align' => 'left', 'type' => 'string'],
                ['label' => 'Status BPBD', 'width' => 14, 'align' => 'center', 'type' => 'string'],
                ['label' => 'Akses Jalan', 'width' => 24, 'align' => 'center', 'type' => 'string'],
                ['label' => 'Kedalaman Maks (cm)', 'width' => 18, 'align' => 'right', 'type' => 'int'],
                ['label' => 'Rumah Terdampak', 'width' => 17, 'align' => 'right', 'type' => 'int'],
                ['label' => 'KK Terdampak', 'width' => 15, 'align' => 'right', 'type' => 'int'],
                ['label' => 'Jiwa Terdampak', 'width' => 16, 'align' => 'right', 'type' => 'int'],
                ['label' => 'Lansia', 'width' => 11, 'align' => 'right', 'type' => 'int'],
                ['label' => 'Balita', 'width' => 11, 'align' => 'right', 'type' => 'int'],
                ['label' => 'Ibu Hamil', 'width' => 12, 'align' => 'right', 'type' => 'int'],
                ['label' => 'Disabilitas', 'width' => 13, 'align' => 'right', 'type' => 'int'],
                ['label' => 'Total Rentan', 'width' => 14, 'align' => 'right', 'type' => 'int'],
                ['label' => 'Total Laporan', 'width' => 14, 'align' => 'right', 'type' => 'int'],
                ['label' => 'Laporan Terverifikasi / Selesai', 'width' => 24, 'align' => 'right', 'type' => 'int'],
            ],
            'rows' => $rows,
            'totals' => [
                '',
                'TOTAL',
                $villages->count() . ' Desa',
                '-',
                '-',
                $overallMaxDepth !== null ? ['value' => $overallMaxDepth, 'type' => 'int'] : '-',
                ['value' => $sumHouses, 'type' => 'int'],
                ['value' => $sumKk, 'type' => 'int'],
                ['value' => $sumPeople, 'type' => 'int'],
                ['value' => $sumElderly, 'type' => 'int'],
                ['value' => $sumToddlers, 'type' => 'int'],
                ['value' => $sumPregnant, 'type' => 'int'],
                ['value' => $sumDisabled, 'type' => 'int'],
                ['value' => $sumVulnerable, 'type' => 'int'],
                ['value' => $sumReports, 'type' => 'int'],
                ['value' => $sumActive, 'type' => 'int'],
            ],
        ];
    }

    /**
     * Susun Sheet 1 ("Rekap Dampak Wilayah") berbasis riwayat tanggal kejadian (`village_flood_impacts`).
     *
     * @param  Collection<int, VillageFloodImpact>  $impactRecords
     * @param  array<int, array{total: int, active: int, max_depth_cm: ?int}>  $reportStatsByVillage
     */
    public function buildDatedImpactSheet(
        Collection $impactRecords,
        array $reportStatsByVillage,
        string $title,
        string $subtitle,
    ): array {
        $rows = [];
        $sumHouses = 0;
        $sumKk = 0;
        $sumPeople = 0;
        $sumEvacuees = 0;
        $overallMaxDepth = null;
        $uniqueVillages = [];
        $uniqueVillageModels = [];

        foreach ($impactRecords->values() as $idx => $rec) {
            $village = $rec->village;
            $vId = (int) ($village?->id ?? $rec->village_id);
            $uniqueVillages[$vId] = true;
            if ($village && ! isset($uniqueVillageModels[$vId])) {
                $uniqueVillageModels[$vId] = $village;
            }

            $stats = $reportStatsByVillage[$vId] ?? ['total' => 0, 'active' => 0, 'max_depth_cm' => null];
            $houses = max(0, (int) $rec->affected_houses_count);
            $kk = max(0, (int) $rec->affected_kk_count);
            $people = max(0, (int) $rec->affected_people_count);
            $evacuees = max(0, (int) $rec->evacuees_count);
            $elderly = $village ? max(0, (int) ($village->vulnerable_elderly_count ?? 0)) : 0;
            $toddlers = $village ? max(0, (int) ($village->vulnerable_toddlers_count ?? 0)) : 0;
            $pregnant = $village ? max(0, (int) ($village->vulnerable_pregnant_count ?? 0)) : 0;
            $disabled = $village ? max(0, (int) ($village->vulnerable_disabled_count ?? 0)) : 0;
            $vulnerable = $elderly + $toddlers + $pregnant + $disabled;
            $totalReports = (int) ($stats['total'] ?? 0);
            $maxDepth = $stats['max_depth_cm'] ?? null;

            $sumHouses += $houses;
            $sumKk += $kk;
            $sumPeople += $people;
            $sumEvacuees += $evacuees;
            if ($maxDepth !== null && ($overallMaxDepth === null || $maxDepth > $overallMaxDepth)) {
                $overallMaxDepth = $maxDepth;
            }

            $isResolved = $rec->status === VillageFloodImpact::STATUS_SELESAI;
            $eventBadge = $isResolved ? 'safe' : 'danger';
            $eventLabel = $isResolved ? 'SELESAI / SURUT' : 'AKTIF';

            $alertStatus = strtolower((string) ($village?->official_alert_status ?: 'normal'));
            $alertBadge = match ($alertStatus) {
                'awas', 'siaga' => 'danger',
                'waspada' => 'warning',
                default => 'safe',
            };
            $roadStatus = strtolower((string) ($village?->road_access_status ?: Village::ROAD_ACCESS_LANCAR));
            $roadBadge = match ($roadStatus) {
                Village::ROAD_ACCESS_WAJIB_PERAHU => 'danger',
                Village::ROAD_ACCESS_TERBATAS => 'warning',
                default => 'safe',
            };

            $dateText = $rec->impact_date
                ? $rec->impact_date->format('Y-m-d')
                : '-';

            $rows[] = [
                $idx + 1,
                $dateText,
                $village?->district?->name ?? '-',
                $village?->name ?? '-',
                ['value' => $eventLabel, 'badge' => $eventBadge],
                ['value' => strtoupper($alertStatus), 'badge' => $alertBadge],
                ['value' => $village ? $village->roadAccessLabel() : 'Darat Lancar', 'badge' => $roadBadge],
                $maxDepth !== null ? ['value' => (int) $maxDepth, 'type' => 'int'] : '-',
                ['value' => $houses, 'type' => 'int'],
                ['value' => $kk, 'type' => 'int'],
                ['value' => $people, 'type' => 'int'],
                ['value' => $evacuees, 'type' => 'int'],
                ['value' => $elderly, 'type' => 'int'],
                ['value' => $toddlers, 'type' => 'int'],
                ['value' => $pregnant, 'type' => 'int'],
                ['value' => $disabled, 'type' => 'int'],
                ['value' => $vulnerable, 'type' => 'int'],
                ['value' => $totalReports, 'type' => 'int'],
            ];
        }

        $sumUniqueElderly = 0;
        $sumUniqueToddlers = 0;
        $sumUniquePregnant = 0;
        $sumUniqueDisabled = 0;
        foreach ($uniqueVillageModels as $uv) {
            $sumUniqueElderly += max(0, (int) ($uv->vulnerable_elderly_count ?? 0));
            $sumUniqueToddlers += max(0, (int) ($uv->vulnerable_toddlers_count ?? 0));
            $sumUniquePregnant += max(0, (int) ($uv->vulnerable_pregnant_count ?? 0));
            $sumUniqueDisabled += max(0, (int) ($uv->vulnerable_disabled_count ?? 0));
        }
        $sumUniqueVulnerable = $sumUniqueElderly + $sumUniqueToddlers + $sumUniquePregnant + $sumUniqueDisabled;

        if ($rows === []) {
            $rows[] = [
                1,
                '-',
                '-',
                'Belum ada catatan dampak banjir pada periode terpilih',
                '-',
                '-',
                '-',
                '-',
                ['value' => 0, 'type' => 'int'],
                ['value' => 0, 'type' => 'int'],
                ['value' => 0, 'type' => 'int'],
                ['value' => 0, 'type' => 'int'],
                ['value' => 0, 'type' => 'int'],
                ['value' => 0, 'type' => 'int'],
                ['value' => 0, 'type' => 'int'],
                ['value' => 0, 'type' => 'int'],
                ['value' => 0, 'type' => 'int'],
                ['value' => 0, 'type' => 'int'],
            ];
        }

        return [
            'name' => 'Rekap Dampak Wilayah',
            'title' => $title,
            'subtitle' => $subtitle,
            'columns' => [
                ['label' => 'No', 'width' => 6, 'align' => 'center', 'type' => 'int'],
                ['label' => 'Tanggal Kejadian', 'width' => 16, 'align' => 'center', 'type' => 'string'],
                ['label' => 'Kecamatan', 'width' => 18, 'align' => 'left', 'type' => 'string'],
                ['label' => 'Desa', 'width' => 22, 'align' => 'left', 'type' => 'string'],
                ['label' => 'Status Kejadian', 'width' => 18, 'align' => 'center', 'type' => 'string'],
                ['label' => 'Status BPBD', 'width' => 14, 'align' => 'center', 'type' => 'string'],
                ['label' => 'Akses Jalan', 'width' => 22, 'align' => 'center', 'type' => 'string'],
                ['label' => 'Kedalaman Maks (cm)', 'width' => 18, 'align' => 'right', 'type' => 'int'],
                ['label' => 'Rumah Terdampak', 'width' => 16, 'align' => 'right', 'type' => 'int'],
                ['label' => 'KK Terdampak', 'width' => 15, 'align' => 'right', 'type' => 'int'],
                ['label' => 'Jiwa Terdampak', 'width' => 16, 'align' => 'right', 'type' => 'int'],
                ['label' => 'Pengungsi (Jiwa)', 'width' => 16, 'align' => 'right', 'type' => 'int'],
                ['label' => 'Lansia', 'width' => 11, 'align' => 'right', 'type' => 'int'],
                ['label' => 'Balita', 'width' => 11, 'align' => 'right', 'type' => 'int'],
                ['label' => 'Ibu Hamil', 'width' => 12, 'align' => 'right', 'type' => 'int'],
                ['label' => 'Disabilitas', 'width' => 13, 'align' => 'right', 'type' => 'int'],
                ['label' => 'Total Rentan', 'width' => 14, 'align' => 'right', 'type' => 'int'],
                ['label' => 'Total Laporan', 'width' => 14, 'align' => 'right', 'type' => 'int'],
            ],
            'rows' => $rows,
            'totals' => [
                '',
                'TOTAL',
                count($uniqueVillages) . ' Desa',
                $impactRecords->count() . ' Catatan',
                '-',
                '-',
                '-',
                $overallMaxDepth !== null ? ['value' => $overallMaxDepth, 'type' => 'int'] : '-',
                ['value' => $sumHouses, 'type' => 'int'],
                ['value' => $sumKk, 'type' => 'int'],
                ['value' => $sumPeople, 'type' => 'int'],
                ['value' => $sumEvacuees, 'type' => 'int'],
                ['value' => $sumUniqueElderly, 'type' => 'int'],
                ['value' => $sumUniqueToddlers, 'type' => 'int'],
                ['value' => $sumUniquePregnant, 'type' => 'int'],
                ['value' => $sumUniqueDisabled, 'type' => 'int'],
                ['value' => $sumUniqueVulnerable, 'type' => 'int'],
                '-',
            ],
        ];
    }

    /**
     * Susun Sheet 2 ("Rincian Laporan Warga") dengan kolom konsisten antara Operator Desa dan Admin BPBD.
     *
     * @param  Collection<int, FloodReport>  $reports
     */
    public function buildReportsDetailSheet(
        Collection $reports,
        string $title,
        string $subtitle,
        bool $includeRegionColumns = true,
    ): array {
        if ($includeRegionColumns) {
            $columns = [
                ['label' => 'Kode Laporan', 'width' => 17, 'align' => 'center', 'type' => 'string'],
                ['label' => 'Kecamatan', 'width' => 18, 'align' => 'left', 'type' => 'string'],
                ['label' => 'Desa', 'width' => 22, 'align' => 'left', 'type' => 'string'],
                ['label' => 'Pelapor', 'width' => 20, 'align' => 'left', 'type' => 'string'],
                ['label' => 'Status', 'width' => 16, 'align' => 'center', 'type' => 'string'],
                ['label' => 'Tinggi Air', 'width' => 22, 'align' => 'left', 'type' => 'string'],
                ['label' => 'Estimasi Kedalaman (cm)', 'width' => 20, 'align' => 'right', 'type' => 'int'],
                ['label' => 'Patokan Ukur', 'width' => 22, 'align' => 'left', 'type' => 'string'],
                ['label' => 'Latitude', 'width' => 13, 'align' => 'center', 'type' => 'string'],
                ['label' => 'Longitude', 'width' => 13, 'align' => 'center', 'type' => 'string'],
                ['label' => 'Deskripsi', 'width' => 38, 'align' => 'left', 'type' => 'string'],
                ['label' => 'Catatan Verifikasi', 'width' => 30, 'align' => 'left', 'type' => 'string'],
                ['label' => 'Waktu Lapor (WIB)', 'width' => 22, 'align' => 'center', 'type' => 'string'],
                ['label' => 'Waktu Verifikasi (WIB)', 'width' => 22, 'align' => 'center', 'type' => 'string'],
            ];
        } else {
            $columns = [
                ['label' => 'Kode Laporan', 'width' => 17, 'align' => 'center', 'type' => 'string'],
                ['label' => 'Waktu Lapor (WIB)', 'width' => 22, 'align' => 'center', 'type' => 'string'],
                ['label' => 'Pelapor', 'width' => 20, 'align' => 'left', 'type' => 'string'],
                ['label' => 'Dusun', 'width' => 18, 'align' => 'left', 'type' => 'string'],
                ['label' => 'RT/RW', 'width' => 14, 'align' => 'center', 'type' => 'string'],
                ['label' => 'Tinggi Air', 'width' => 22, 'align' => 'left', 'type' => 'string'],
                ['label' => 'Estimasi Kedalaman (cm)', 'width' => 20, 'align' => 'right', 'type' => 'int'],
                ['label' => 'Patokan Ukur', 'width' => 22, 'align' => 'left', 'type' => 'string'],
                ['label' => 'Status', 'width' => 16, 'align' => 'center', 'type' => 'string'],
                ['label' => 'Latitude', 'width' => 13, 'align' => 'center', 'type' => 'string'],
                ['label' => 'Longitude', 'width' => 13, 'align' => 'center', 'type' => 'string'],
                ['label' => 'Deskripsi', 'width' => 38, 'align' => 'left', 'type' => 'string'],
                ['label' => 'Catatan Petugas', 'width' => 30, 'align' => 'left', 'type' => 'string'],
            ];
        }

        $rows = [];
        foreach ($reports as $r) {
            $reportedWib = $r->created_at
                ? $r->created_at->copy()->timezone('Asia/Jakarta')->format('Y-m-d H:i:s') . ' WIB'
                : '-';
            $verifiedWib = $r->verified_at
                ? $r->verified_at->copy()->timezone('Asia/Jakarta')->format('Y-m-d H:i:s') . ' WIB'
                : 'Belum Diverifikasi';
            $depthCell = $r->verified_depth_cm !== null
                ? ['value' => (int) $r->verified_depth_cm, 'type' => 'int']
                : '-';
            $statusBadge = match ((string) $r->status) {
                FloodReport::STATUS_TERVERIFIKASI => 'danger',
                FloodReport::STATUS_MENUNGGU, FloodReport::STATUS_DITINJAU => 'warning',
                FloodReport::STATUS_SELESAI => 'safe',
                default => null,
            };

            if ($includeRegionColumns) {
                $rows[] = [
                    $r->report_code,
                    $r->village?->district?->name ?? '-',
                    $r->village?->name ?? '-',
                    $r->reporter?->name ?? 'Warga Sambas',
                    ['value' => $r->statusLabel(), 'badge' => $statusBadge],
                    $r->waterLevelLabel(),
                    $depthCell,
                    $r->depthReferenceLabel() ?: '-',
                    number_format((float) $r->latitude, 6, '.', ''),
                    number_format((float) $r->longitude, 6, '.', ''),
                    $r->description,
                    $r->verifier_note ?: 'Tidak ada',
                    $reportedWib,
                    $verifiedWib,
                ];
            } else {
                $rows[] = [
                    $r->report_code,
                    $reportedWib,
                    $r->reporter?->name ?? 'Warga Sambas',
                    $r->ai_extracted_json['dusun'] ?? 'Tidak dicantumkan',
                    $r->ai_extracted_json['rt_rw'] ?? 'Tidak dicantumkan',
                    $r->waterLevelLabel(),
                    $depthCell,
                    $r->depthReferenceLabel() ?: '-',
                    ['value' => $r->statusLabel(), 'badge' => $statusBadge],
                    number_format((float) $r->latitude, 6, '.', ''),
                    number_format((float) $r->longitude, 6, '.', ''),
                    $r->description,
                    $r->verifier_note ?: 'Tidak ada',
                ];
            }
        }

        if ($rows === []) {
            $emptyRow = array_fill(0, count($columns), '-');
            $emptyRow[0] = 'Tidak ada data laporan pada filter terpilih';
            $rows[] = $emptyRow;
        }

        return [
            'name' => 'Rincian Laporan Warga',
            'title' => $title,
            'subtitle' => $subtitle,
            'columns' => $columns,
            'rows' => $rows,
        ];
    }

    /**
     * Render arsip ZIP OOXML (.xlsx) utuh ke string biner.
     *
     * @param  array<int, array<string, mixed>>  $sheets
     */
    public function buildWorkbookBinary(array $sheets, string $creator = 'JageSambas — BPBD Kabupaten Sambas'): string
    {
        if ($sheets === []) {
            throw new RuntimeException('Minimal satu sheet diperlukan untuk membuat file Excel.');
        }

        $tmpPath = tempnam(sys_get_temp_dir(), 'jagesambas_xlsx_');
        if ($tmpPath === false) {
            throw new RuntimeException('Gagal membuat berkas sementara ekspor Excel.');
        }

        $zip = new ZipArchive();
        if ($zip->open($tmpPath, ZipArchive::OVERWRITE | ZipArchive::CREATE) !== true) {
            @unlink($tmpPath);
            throw new RuntimeException('Gagal menginisialisasi arsip ZIP untuk berkas Excel.');
        }

        $normalizedSheets = [];
        $usedNames = [];
        foreach ($sheets as $idx => $sheet) {
            $rawName = (string) ($sheet['name'] ?? ('Sheet' . ($idx + 1)));
            $name = $this->normalizeSheetName($rawName, $usedNames);
            $usedNames[] = mb_strtolower($name);
            $sheet['name'] = $name;
            $normalizedSheets[] = $sheet;
        }

        $zip->addFromString('[Content_Types].xml', $this->buildContentTypesXml(count($normalizedSheets)));
        $zip->addFromString('_rels/.rels', $this->buildRootRelsXml());
        $zip->addFromString('docProps/core.xml', $this->buildCorePropsXml($creator));
        $zip->addFromString('docProps/app.xml', $this->buildAppPropsXml($normalizedSheets));
        $zip->addFromString('xl/styles.xml', $this->buildStylesXml());
        $zip->addFromString('xl/workbook.xml', $this->buildWorkbookXml($normalizedSheets));
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->buildWorkbookRelsXml(count($normalizedSheets)));

        foreach ($normalizedSheets as $idx => $sheet) {
            $sheetNumber = $idx + 1;
            $zip->addFromString("xl/worksheets/sheet{$sheetNumber}.xml", $this->buildWorksheetXml($sheet));
        }

        $zip->close();
        $binary = (string) file_get_contents($tmpPath);
        @unlink($tmpPath);

        return $binary;
    }

    public function columnLetter(int $zeroBasedIndex): string
    {
        $n = $zeroBasedIndex + 1;
        $letters = '';
        while ($n > 0) {
            $remainder = ($n - 1) % 26;
            $letters = chr(65 + $remainder) . $letters;
            $n = intdiv($n - 1, 26);
        }

        return $letters;
    }

    /**
     * @param  array<int, string>  $usedNamesLower
     */
    private function normalizeSheetName(string $raw, array $usedNamesLower): string
    {
        $clean = str_replace(['\\', '/', '?', '*', '[', ']', ':'], ' ', $raw);
        $clean = trim(preg_replace('/\s+/', ' ', $clean) ?? '');
        if ($clean === '') {
            $clean = 'Rekap';
        }
        $base = mb_substr($clean, 0, 31);
        $candidate = $base;
        $counter = 2;
        while (in_array(mb_strtolower($candidate), $usedNamesLower, true)) {
            $suffix = " ({$counter})";
            $candidate = mb_substr($base, 0, 31 - mb_strlen($suffix)) . $suffix;
            $counter++;
        }

        return $candidate;
    }

    private function escapeXml(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_COMPAT, 'UTF-8');
    }

    private function buildContentTypesXml(int $sheetCount): string
    {
        $overrides = [
            '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>',
            '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>',
            '<Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/>',
            '<Override PartName="/docProps/app.xml" ContentType="application/vnd.openxmlformats-officedocument.extended-properties+xml"/>',
        ];
        for ($i = 1; $i <= $sheetCount; $i++) {
            $overrides[] = '<Override PartName="/xl/worksheets/sheet' . $i . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . implode('', $overrides)
            . '</Types>';
    }

    private function buildRootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties" Target="docProps/core.xml"/>'
            . '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/extended-properties" Target="docProps/app.xml"/>'
            . '</Relationships>';
    }

    private function buildCorePropsXml(string $creator): string
    {
        $nowIso = gmdate('Y-m-d\TH:i:s\Z');
        $safeCreator = $this->escapeXml($creator);

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties" '
            . 'xmlns:dc="http://purl.org/dc/elements/1.1/" '
            . 'xmlns:dcterms="http://purl.org/dc/terms/" '
            . 'xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">'
            . '<dc:title>Rekapitulasi Laporan &amp; Dampak Banjir JageSambas</dc:title>'
            . '<dc:creator>' . $safeCreator . '</dc:creator>'
            . '<cp:lastModifiedBy>' . $safeCreator . '</cp:lastModifiedBy>'
            . '<dcterms:created xsi:type="dcterms:W3CDTF">' . $nowIso . '</dcterms:created>'
            . '<dcterms:modified xsi:type="dcterms:W3CDTF">' . $nowIso . '</dcterms:modified>'
            . '</cp:coreProperties>';
    }

    /**
     * @param  array<int, array<string, mixed>>  $sheets
     */
    private function buildAppPropsXml(array $sheets): string
    {
        $titlesXml = '';
        foreach ($sheets as $sheet) {
            $titlesXml .= '<vt:lpstr>' . $this->escapeXml((string) $sheet['name']) . '</vt:lpstr>';
        }
        $count = count($sheets);

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Properties xmlns="http://schemas.openxmlformats.org/officeDocument/2006/extended-properties" '
            . 'xmlns:vt="http://schemas.openxmlformats.org/officeDocument/2006/docPropsVTypes">'
            . '<Application>JageSambas Portal</Application>'
            . '<HeadingPairs><vt:vector size="2" baseType="variant"><vt:variant><vt:lpstr>Worksheets</vt:lpstr></vt:variant><vt:variant><vt:i4>' . $count . '</vt:i4></vt:variant></vt:vector></HeadingPairs>'
            . '<TitlesOfParts><vt:vector size="' . $count . '" baseType="lpstr">' . $titlesXml . '</vt:vector></TitlesOfParts>'
            . '</Properties>';
    }

    /**
     * @param  array<int, array<string, mixed>>  $sheets
     */
    private function buildWorkbookXml(array $sheets): string
    {
        $sheetsXml = '';
        foreach ($sheets as $idx => $sheet) {
            $sheetId = $idx + 1;
            $rId = 'rId' . $sheetId;
            $sheetsXml .= '<sheet name="' . $this->escapeXml((string) $sheet['name']) . '" sheetId="' . $sheetId . '" r:id="' . $rId . '"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>' . $sheetsXml . '</sheets>'
            . '</workbook>';
    }

    private function buildWorkbookRelsXml(int $sheetCount): string
    {
        $rels = '';
        for ($i = 1; $i <= $sheetCount; $i++) {
            $rels .= '<Relationship Id="rId' . $i . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $i . '.xml"/>';
        }
        $styleRId = 'rId' . ($sheetCount + 1);
        $rels .= '<Relationship Id="' . $styleRId . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . $rels
            . '</Relationships>';
    }

    private function buildStylesXml(): string
    {
        $fonts = implode('', [
            '<font><sz val="10"/><color rgb="FF0F172A"/><name val="Calibri"/></font>', // 0
            '<font><b/><sz val="13"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>', // 1
            '<font><i/><sz val="9.5"/><color rgb="FF334155"/><name val="Calibri"/></font>', // 2
            '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>', // 3
            '<font><b/><sz val="10"/><color rgb="FF162A45"/><name val="Calibri"/></font>', // 4
            '<font><b/><sz val="10"/><color rgb="FF991B1B"/><name val="Calibri"/></font>', // 5
            '<font><b/><sz val="10"/><color rgb="FF92400E"/><name val="Calibri"/></font>', // 6
            '<font><b/><sz val="10"/><color rgb="FF166534"/><name val="Calibri"/></font>', // 7
        ]);

        // Indeks 0 (none) dan 1 (gray125) wajib ada sesuai spesifikasi OOXML Excel
        $fills = implode('', [
            '<fill><patternFill patternType="none"/></fill>', // 0
            '<fill><patternFill patternType="gray125"/></fill>', // 1
            '<fill><patternFill patternType="solid"><fgColor rgb="FF162A45"/></patternFill></fill>', // 2 Navy
            '<fill><patternFill patternType="solid"><fgColor rgb="FFF1F5F9"/></patternFill></fill>', // 3 Slate-100
            '<fill><patternFill patternType="solid"><fgColor rgb="FFF8FAFC"/></patternFill></fill>', // 4 Zebra
            '<fill><patternFill patternType="solid"><fgColor rgb="FFFFF3E8"/></patternFill></fill>', // 5 Total warm
            '<fill><patternFill patternType="solid"><fgColor rgb="FFFEE2E2"/></patternFill></fill>', // 6 Danger
            '<fill><patternFill patternType="solid"><fgColor rgb="FFFEF3C7"/></patternFill></fill>', // 7 Warning
            '<fill><patternFill patternType="solid"><fgColor rgb="FFDCFCE7"/></patternFill></fill>', // 8 Safe
        ]);

        $borders = implode('', [
            '<border><left/><right/><top/><bottom/><diagonal/></border>', // 0
            '<border>'
                . '<left style="thin"><color rgb="FFCBD5E1"/></left>'
                . '<right style="thin"><color rgb="FFCBD5E1"/></right>'
                . '<top style="thin"><color rgb="FFCBD5E1"/></top>'
                . '<bottom style="thin"><color rgb="FFCBD5E1"/></bottom>'
                . '<diagonal/>'
            . '</border>', // 1
            '<border>'
                . '<left style="thin"><color rgb="FF0F1E33"/></left>'
                . '<right style="thin"><color rgb="FF0F1E33"/></right>'
                . '<top style="thin"><color rgb="FF0F1E33"/></top>'
                . '<bottom style="thin"><color rgb="FF0F1E33"/></bottom>'
                . '<diagonal/>'
            . '</border>', // 2
            '<border>'
                . '<left style="thin"><color rgb="FFCBD5E1"/></left>'
                . '<right style="thin"><color rgb="FFCBD5E1"/></right>'
                . '<top style="medium"><color rgb="FF162A45"/></top>'
                . '<bottom style="medium"><color rgb="FF162A45"/></bottom>'
                . '<diagonal/>'
            . '</border>', // 3
        ]);

        $xfs = implode('', [
            '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>', // 0 default
            '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>', // 1 STYLE_TITLE
            '<xf numFmtId="0" fontId="2" fillId="3" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>', // 2 STYLE_SUBTITLE
            '<xf numFmtId="0" fontId="3" fillId="2" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>', // 3 STYLE_HEADER_LEFT
            '<xf numFmtId="0" fontId="3" fillId="2" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>', // 4 STYLE_HEADER_CENTER
            '<xf numFmtId="0" fontId="3" fillId="2" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center" wrapText="1"/></xf>', // 5 STYLE_HEADER_RIGHT
            '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>', // 6 STYLE_BODY_ODD_LEFT
            '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>', // 7 STYLE_BODY_ODD_CENTER
            '<xf numFmtId="3" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>', // 8 STYLE_BODY_ODD_INT
            '<xf numFmtId="0" fontId="0" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>', // 9 STYLE_BODY_EVEN_LEFT
            '<xf numFmtId="0" fontId="0" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>', // 10 STYLE_BODY_EVEN_CENTER
            '<xf numFmtId="3" fontId="0" fillId="4" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>', // 11 STYLE_BODY_EVEN_INT
            '<xf numFmtId="0" fontId="4" fillId="5" borderId="3" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>', // 12 STYLE_TOTAL_LEFT
            '<xf numFmtId="0" fontId="4" fillId="5" borderId="3" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>', // 13 STYLE_TOTAL_CENTER
            '<xf numFmtId="3" fontId="4" fillId="5" borderId="3" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>', // 14 STYLE_TOTAL_INT
            '<xf numFmtId="0" fontId="5" fillId="6" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>', // 15 STYLE_BADGE_DANGER
            '<xf numFmtId="0" fontId="6" fillId="7" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>', // 16 STYLE_BADGE_WARNING
            '<xf numFmtId="0" fontId="7" fillId="8" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>', // 17 STYLE_BADGE_SAFE
        ]);

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="8">' . $fonts . '</fonts>'
            . '<fills count="9">' . $fills . '</fills>'
            . '<borders count="4">' . $borders . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="18">' . $xfs . '</cellXfs>'
            . '</styleSheet>';
    }

    /**
     * @param  array<string, mixed>  $sheet
     */
    private function buildWorksheetXml(array $sheet): string
    {
        $columns = $sheet['columns'] ?? [];
        $colCount = max(1, count($columns));
        $lastCol = $this->columnLetter($colCount - 1);
        $rows = $sheet['rows'] ?? [];
        $totals = $sheet['totals'] ?? null;

        // Definisi lebar kolom
        $colsXml = '<cols>';
        foreach ($columns as $idx => $col) {
            $colNum = $idx + 1;
            $width = (float) ($col['width'] ?? 16);
            $colsXml .= '<col min="' . $colNum . '" max="' . $colNum . '" width="' . $width . '" customWidth="1"/>';
        }
        $colsXml .= '</cols>';

        $rowsXml = '';

        // Baris 1: Judul Utama (Merged A1..lastCol1)
        $titleText = $this->sanitizeCell((string) ($sheet['title'] ?? 'REKAPITULASI JAGESAMBAS'));
        $rowsXml .= '<row r="1" ht="28" customHeight="1">' . $this->buildRowFillCells(1, $colCount, self::STYLE_TITLE, $titleText) . '</row>';

        // Baris 2: Subjudul / Metadata filter & waktu unduh (Merged A2..lastCol2)
        $subtitleText = $this->sanitizeCell((string) ($sheet['subtitle'] ?? ''));
        $rowsXml .= '<row r="2" ht="20" customHeight="1">' . $this->buildRowFillCells(2, $colCount, self::STYLE_SUBTITLE, $subtitleText) . '</row>';

        // Baris 3: Spacer ringan
        $rowsXml .= '<row r="3" ht="8" customHeight="1"/>';

        // Baris 4: Header Tabel
        $headerRowXml = '';
        foreach ($columns as $cIdx => $col) {
            $align = (string) ($col['align'] ?? 'left');
            $headerStyle = match ($align) {
                'center' => self::STYLE_HEADER_CENTER,
                'right' => self::STYLE_HEADER_RIGHT,
                default => self::STYLE_HEADER_LEFT,
            };
            $ref = $this->columnLetter($cIdx) . '4';
            $headerRowXml .= $this->buildStringCellXml($ref, $headerStyle, (string) ($col['label'] ?? ''));
        }
        $rowsXml .= '<row r="4" ht="24" customHeight="1">' . $headerRowXml . '</row>';

        // Baris 5+: Data
        $currentRow = 5;
        foreach ($rows as $rowIdx => $rowCells) {
            $isEven = ($rowIdx % 2) === 1;
            $rowXml = '';
            foreach ($columns as $cIdx => $col) {
                $ref = $this->columnLetter($cIdx) . $currentRow;
                $rawCell = $rowCells[$cIdx] ?? '';
                $cellVal = is_array($rawCell) ? ($rawCell['value'] ?? '') : $rawCell;
                $cellType = is_array($rawCell) ? ($rawCell['type'] ?? null) : null;
                $badge = is_array($rawCell) ? ($rawCell['badge'] ?? null) : null;
                $align = (string) ($col['align'] ?? 'left');

                if ($cellType === 'int' && is_numeric($cellVal)) {
                    $style = $isEven ? self::STYLE_BODY_EVEN_INT : self::STYLE_BODY_ODD_INT;
                    $rowXml .= $this->buildNumberCellXml($ref, $style, (int) $cellVal);
                    continue;
                }

                if ($badge !== null) {
                    $style = match ($badge) {
                        'danger' => self::STYLE_BADGE_DANGER,
                        'warning' => self::STYLE_BADGE_WARNING,
                        'safe' => self::STYLE_BADGE_SAFE,
                        default => $isEven ? self::STYLE_BODY_EVEN_CENTER : self::STYLE_BODY_ODD_CENTER,
                    };
                    $rowXml .= $this->buildStringCellXml($ref, $style, (string) $cellVal);
                    continue;
                }

                $style = $align === 'center'
                    ? ($isEven ? self::STYLE_BODY_EVEN_CENTER : self::STYLE_BODY_ODD_CENTER)
                    : ($isEven ? self::STYLE_BODY_EVEN_LEFT : self::STYLE_BODY_ODD_LEFT);
                $rowXml .= $this->buildStringCellXml($ref, $style, (string) $cellVal);
            }
            $rowsXml .= '<row r="' . $currentRow . '" ht="20" customHeight="1">' . $rowXml . '</row>';
            $currentRow++;
        }

        $lastDataRow = max(4, $currentRow - 1);

        // Baris Total (Opsional)
        if (is_array($totals) && $totals !== []) {
            $totalRowXml = '';
            foreach ($columns as $cIdx => $col) {
                $ref = $this->columnLetter($cIdx) . $currentRow;
                $rawCell = $totals[$cIdx] ?? '';
                $cellVal = is_array($rawCell) ? ($rawCell['value'] ?? '') : $rawCell;
                $cellType = is_array($rawCell) ? ($rawCell['type'] ?? null) : null;
                $align = (string) ($col['align'] ?? 'left');

                if ($cellType === 'int' && is_numeric($cellVal)) {
                    $totalRowXml .= $this->buildNumberCellXml($ref, self::STYLE_TOTAL_INT, (int) $cellVal);
                } else {
                    $style = $align === 'center' ? self::STYLE_TOTAL_CENTER : self::STYLE_TOTAL_LEFT;
                    $totalRowXml .= $this->buildStringCellXml($ref, $style, (string) $cellVal);
                }
            }
            $rowsXml .= '<row r="' . $currentRow . '" ht="22" customHeight="1">' . $totalRowXml . '</row>';
        }

        $autoFilterXml = '<autoFilter ref="A4:' . $lastCol . $lastDataRow . '"/>';
        $mergeCellsXml = '<mergeCells count="2">'
            . '<mergeCell ref="A1:' . $lastCol . '1"/>'
            . '<mergeCell ref="A2:' . $lastCol . '2"/>'
            . '</mergeCells>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="4" topLeftCell="A5" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            . '<sheetFormatPr defaultRowHeight="18"/>'
            . $colsXml
            . '<sheetData>' . $rowsXml . '</sheetData>'
            . $autoFilterXml
            . $mergeCellsXml
            . '<pageMargins left="0.4" right="0.4" top="0.5" bottom="0.5" header="0.2" footer="0.2"/>'
            . '<pageSetup paperSize="9" orientation="landscape" fitToWidth="1" fitToHeight="0"/>'
            . '</worksheet>';
    }

    private function buildRowFillCells(int $rowNumber, int $colCount, int $styleId, string $firstCellText): string
    {
        $xml = '';
        for ($i = 0; $i < $colCount; $i++) {
            $ref = $this->columnLetter($i) . $rowNumber;
            if ($i === 0) {
                $xml .= $this->buildStringCellXml($ref, $styleId, $firstCellText);
            } else {
                $xml .= '<c r="' . $ref . '" s="' . $styleId . '"/>';
            }
        }

        return $xml;
    }

    private function buildStringCellXml(string $ref, int $styleId, string $value): string
    {
        $safe = $this->escapeXml($this->sanitizeCell($value));

        return '<c r="' . $ref . '" t="inlineStr" s="' . $styleId . '"><is><t xml:space="preserve">' . $safe . '</t></is></c>';
    }

    private function buildNumberCellXml(string $ref, int $styleId, int $value): string
    {
        return '<c r="' . $ref . '" t="n" s="' . $styleId . '"><v>' . $value . '</v></c>';
    }
}
