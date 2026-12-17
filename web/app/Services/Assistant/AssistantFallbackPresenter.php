<?php

namespace App\Services\Assistant;

use App\Models\User;
use App\Models\Village;
use App\Support\BpbdKnowledgeBase;

class AssistantFallbackPresenter
{
    /**
     * @param array<int, array<string, mixed>> $selectedSections
     * @return array<int, string>
     */
    public function resolveSources(string $question, array $selectedSections, array $live): array
    {
        $q = strtolower($question);
        $sources = [
            'Renkon Banjir BPBD 2026–2028',
            'KRB Kab. Sambas 2024–2028',
        ];

        foreach ($selectedSections as $section) {
            if (! empty($section['source_label'])) {
                $sources[] = (string) $section['source_label'];
            }
        }

        $hasLocationMatch = ! empty($live['matched_villages']) || ! empty($live['matched_districts']);
        $hasCoastalMatch = collect($live['matched_villages'] ?? [])->contains(fn (array $mv): bool => ! empty($mv['is_coastal']));

        if (
            $hasLocationMatch
            || ! empty($live['heavy_rain_districts'])
            || ! empty($live['active_alert_villages'])
            || ! empty($live['latest_verified_villages'])
            || ! empty($live['available_posts_summary'])
            || str_contains($q, 'cuaca')
            || str_contains($q, 'posko')
            || str_contains($q, 'desa')
            || str_contains($q, 'kecamatan')
        ) {
            $sources[] = 'Data Live BMKG & Posko BPBD';
        }
        if ($hasCoastalMatch || preg_match('/\b(pasang|surut|rob|pesisir|ina-tide|pmkt|big)\b/i', $q)) {
            $sources[] = 'BIG SRGI Ina-Tide (Stasiun PMKT Pemangkat)';
        }
        if ($hasLocationMatch) {
            $sources[] = 'Rekap Kejadian Bencana BPBD 2017–2025';
        }
        if (preg_match('/\b(lstm|glofas|debit|banjir\s+kiriman|3\s*hari|t\+1|prediksi|genangan|tma|sepantai|gayung\s+bersambut|sijang)\b/iu', $q)) {
            $sources[] = 'Model LSTM Temporal & Copernicus GloFAS v4';
        }

        return array_values(array_unique($sources));
    }

    /**
     * Fallback deterministik berbasis aturan, modul single-source-of-truth & data live Non-PII.
     *
     * @param array<int, array<string, mixed>> $selectedSections
     */
    public function buildDeterministicFallback(string $question, array $live, array $selectedSections, string $role): string
    {
        $q = strtolower($question);
        $parts = [];

        if (! empty($live['matched_villages'])) {
            foreach (array_slice($live['matched_villages'], 0, 2) as $mv) {
                $slotStr = ! empty($mv['weather']['forecast_time_wib']) ? " [slot {$mv['weather']['forecast_time_wib']}]" : '';
                $weatherStr = $mv['weather']
                    ? "{$mv['weather']['weather_condition']} ({$mv['weather']['rainfall_mm']} mm){$slotStr}"
                    : 'belum tersedia';
                $postNames = ! empty($mv['posts'])
                    ? implode(', ', array_map(fn ($p) => "{$p['name']} (sisa {$p['remaining']}/{$p['capacity']})", array_slice($mv['posts'], 0, 3)))
                    : 'belum ada posko lokal (rujuk Pos Komando BPBD Sambas)';
                $histLine = ($mv['bpbd_flood_years_count'] ?? 0) > 0
                    ? "{$mv['bpbd_flood_years_count']} tahun (" . implode(', ', $mv['bpbd_flood_years'] ?? []) . ')'
                    : 'belum tercatat pada rekap kabupaten 2017–2025';
                $depthLine = ! empty($mv['bpbd_depth_2024_2025']['max_depth_cm'])
                    ? "\n• Catatan Genangan BPBD 2024–2025: {$mv['bpbd_depth_2024_2025']['depth_label']} (maks {$mv['bpbd_depth_2024_2025']['peak_houses_flooded']} rumah)"
                    : '';
                $ev26Line = ! empty($mv['bpbd_exposure_2026']['event_2026'])
                    ? "\n• Rekap BPBD Nov 2026 ({$mv['bpbd_exposure_2026']['event_2026']['event_date_label']}): "
                        . "{$mv['bpbd_exposure_2026']['event_2026']['kk_affected']} KK · {$mv['bpbd_exposure_2026']['event_2026']['houses_flooded']} rumah terendam"
                    : '';
                $potV = $mv['bpbd_exposure_2026']['potential'] ?? null;
                $potLine = ($potV && (($potV['kk'] ?? 0) > 0 || ($potV['houses'] ?? 0) > 0 || ($potV['schools'] ?? 0) > 0 || ($potV['worship_places'] ?? 0) > 0))
                    ? "\n• Potensi Terdampak BPBD: "
                        . number_format((int) ($potV['kk'] ?? 0), 0, ',', '.') . ' KK · '
                        . number_format((int) ($potV['people'] ?? 0), 0, ',', '.') . ' jiwa · '
                        . number_format((int) ($potV['houses'] ?? 0), 0, ',', '.') . ' rumah'
                        . ((($potV['schools'] ?? 0) > 0 || ($potV['worship_places'] ?? 0) > 0)
                            ? " ({$potV['schools']} sekolah, {$potV['worship_places']} sarana ibadah)"
                            : '')
                    : '';
                $accessWarnLine = ($mv['road_access_status'] ?? 'lancar') !== Village::ROAD_ACCESS_LANCAR
                    ? "\n• Peringatan Akses Jalan: **{$mv['road_access_label']}**"
                        . (! empty($mv['road_access_note']) ? " ({$mv['road_access_note']})" : '')
                        . (($mv['road_access_status'] ?? '') === Village::ROAD_ACCESS_WAJIB_PERAHU
                            ? ' — Jalur darat berisiko terputus; arahkan evakuasi menuju Dermaga / Pos Perahu terdekat.'
                            : '.')
                    : '';
                $parts[] = "**Desa {$mv['name']} (Kec. {$mv['district']}):** Kerawanan ML "
                    . ($mv['susceptibility_level'] ?? 'belum dianalisis')
                    . ', KRB Risiko ' . ($mv['krb_risiko_kelas'] ?? '-')
                    . ", Cuaca BMKG {$weatherStr}, Laporan Terverifikasi {$mv['verified_reports_count']}.\n"
                    . "• Status Sistem: {$mv['system_alert']['label']} — {$mv['system_alert']['reason']}\n"
                    . "• Riwayat Banjir BPBD (2017–2025): {$histLine}{$depthLine}{$ev26Line}{$potLine}{$accessWarnLine}\n"
                    . "• Moda Evakuasi: {$mv['guidance']['evacuation_mode']}\n"
                    . "• Posko terkait: {$postNames}";
            }
        } elseif (! empty($live['matched_districts'])) {
            foreach (array_slice($live['matched_districts'], 0, 2) as $md) {
                $weatherStr = $md['weather']
                    ? "{$md['weather']['weather_condition']} ({$md['weather']['rainfall_mm']} mm)"
                    : 'belum tersedia';
                $postNames = ! empty($md['posts'])
                    ? implode(', ', array_map(fn ($p) => "{$p['name']} ({$p['village_name']})", array_slice($md['posts'], 0, 4)))
                    : 'belum terdata di kecamatan ini (hubungi Pusdalops BPBD)';
                $topHistStr = ! empty($md['top_history_villages'])
                    ? implode(', ', $md['top_history_villages'])
                    : 'belum tercatat';
                $parts[] = "**Kec. {$md['name']}:** Zona DAS " . ($md['das_zone'] ?? '-')
                    . ', Penduduk ' . number_format((int) ($md['population_total'] ?? 0), 0, ',', '.')
                    . ', Disabilitas ' . ($md['disability_total'] ?? '-')
                    . " jiwa, Cuaca BMKG {$weatherStr}.\n"
                    . "• Riwayat Banjir BPBD (2017–2025): {$md['flood_history_village_count']} desa terdampak (tersering: {$topHistStr}).\n"
                    . "• Posko aktif: {$postNames}";
            }
        }

        // Ringkasan query live tingkat kabupaten jika relevan
        if (! empty($live['heavy_rain_districts'])) {
            $rainItems = array_map(
                static fn (array $r): string => "• **Kec. {$r['name']}:** {$r['weather_condition']} ({$r['rainfall_mm']} mm)",
                array_slice($live['heavy_rain_districts'], 0, 5)
            );
            $parts[] = "**Pantauan Hujan Kecamatan Saat Ini (BMKG 3-Jaman):**\n" . implode("\n", $rainItems);
        }

        if (! empty($live['active_alert_villages'])) {
            $alertItems = array_map(
                static fn (array $av): string => "• **Desa {$av['name']}** (Kec. {$av['district']}): {$av['status_label']}",
                array_slice($live['active_alert_villages'], 0, 6)
            );
            $parts[] = "**Desa dengan Status Kewaspadaan Aktif:**\n" . implode("\n", $alertItems);
        }

        if (! empty($live['latest_verified_villages'])) {
            $repItems = array_map(
                static fn (array $lv): string => "• **Desa {$lv['name']}** (Kec. {$lv['district']}): {$lv['count']} laporan ({$lv['water_level_label']}, verif. {$lv['verified_at_wib']})",
                array_slice($live['latest_verified_villages'], 0, 5)
            );
            $parts[] = "**Laporan Banjir Terverifikasi Aktif (Non-PII):**\n" . implode("\n", $repItems);
        }

        if (! empty($live['available_posts_summary'])) {
            $postItems = array_map(
                static fn (array $p): string => "• **{$p['name']}** (Desa {$p['village_name']}): sisa kapasitas {$p['remaining']}/{$p['capacity']} ({$p['access_mode']})",
                array_slice($live['available_posts_summary'], 0, 5)
            );
            $parts[] = "**Posko Evakuasi Aktif:**\n" . implode("\n", $postItems);
        }

        if (! empty($live['role_operational']['lines']) && in_array($role, [User::ROLE_OPERATOR_DESA, User::ROLE_ADMIN_BPBD], true)) {
            $parts[] = '**Ringkasan Operasional (' . ($role === User::ROLE_ADMIN_BPBD ? 'Admin BPBD' : 'Operator Desa') . "):**\n"
                . implode("\n", array_map(static fn (string $l): string => '• ' . ltrim($l, '- '), $live['role_operational']['lines']));
        }

        $topicMatched = false;
        foreach ($selectedSections as $section) {
            if ($section['id'] === 'core_darurat' || $section['fallback_text'] === '') {
                continue;
            }
            if (! preg_match($section['keywords'], $question) && empty($live['matched_villages']) && ! in_array($role, [User::ROLE_OPERATOR_DESA, User::ROLE_ADMIN_BPBD], true)) {
                continue;
            }

            $topicMatched = true;
            $text = $section['fallback_text'];
            if ($section['id'] === 'banjir_kiriman') {
                $upstreamStatus = $live['upstream_heavy_summary'] !== null
                    ? "Saat ini terpantau hujan lebat di **{$live['upstream_heavy_summary']}**."
                    : 'Saat ini belum terdeteksi hujan lebat (>=50 mm) di hulu Subah & Sajingan Besar.';
                $text .= ' ' . $upstreamStatus;
            }
            if ($section['id'] === 'lstm_glofas_tma' && ! empty($live['lstm_forecast']['horizons'])) {
                $lf = $live['lstm_forecast'];
                $hBits = array_map(
                    static fn (array $hz): string => "{$hz['horizon_label']} ({$hz['target_date_label']}): **" . strtoupper((string) $hz['status_code']) . "** ({$hz['risk_score_pct']}%)",
                    $lf['horizons']
                );
                $text .= "\n• **Prakiraan LSTM Terkini (Origin {$lf['origin_date']}):** " . implode(' · ', $hBits) . '.';
            }
            $parts[] = $text;
        }

        if (preg_match('/\b(realtime|real-time|cuaca|stamet|singkawang|nowcast|update|sinkron|jam sekarang)\b/i', $q)) {
            $topicMatched = true;
            $syncTxt = $live['latest_bmkg_sync_wib'] ?: 'belum disinkronkan';
            $nowcastTxt = $live['kalbar_nowcast']['headline'] ?? 'Kondusif';
            $parts[] = "**Pemantauan Cuaca Near Real-Time (BMKG & Stamet Singkawang):**\n"
                . "• **Data Operasional Live DB:** Laporan warga terverifikasi (**{$live['total_verified_reports']}**), status siaga desa, & okupansi posko diperbarui seketika.\n"
                . "• **Cuaca BMKG (3-Jaman):** Sinkronisasi terakhir **{$syncTxt}** (memilih slot paling dekat waktu sekarang; belum ada sensor IoT TMA sungai per menit).\n"
                . "• **Nowcast Kalbar (Stamet Singkawang):** {$nowcastTxt}";
        }

        $hasCoastalMatch = collect($live['matched_villages'] ?? [])->contains(fn (array $mv): bool => ! empty($mv['is_coastal']));
        if (($hasCoastalMatch || preg_match('/\b(pasang|surut|rob|pesisir|ina-tide|pmkt|big)\b/i', $q)) && ! empty($live['coastal_tide'])) {
            $topicMatched = true;
            $ct = $live['coastal_tide'];
            $peakH = $ct['peak_high']['height_m'] ?? '-';
            $peakTime = $ct['peak_high']['time_wib'] ?? '-';
            $parts[] = "**Pantauan Pasang Surut Pesisir (BIG SRGI Ina-Tide — {$ct['station_code']} {$ct['station_name']}):**\n"
                . "• **Tinggi Air Laut Saat Ini:** **{$ct['current_height_m']} m** ({$ct['current_trend']}, status: **{$ct['status_label']}**).\n"
                . "• **Puncak Pasang Hari Ini:** **{$peakH} m** pukul **{$peakTime}**.";
        }

        if (preg_match('/\b(potensi|sekolah|sarana\s+ibadah|ibadah|terdampak|november\s+2026|2026)\b/i', $q) && ! empty($live['bpbd_2026_summary']['available'])) {
            $topicMatched = true;
            $s26 = $live['bpbd_2026_summary'];
            $ev26 = $s26['events_2026_summary'] ?? [];
            $pot = $s26['potential_summary'] ?? [];
            $topDistLines = implode(', ', array_map(
                static fn (array $d): string => "**Kec. {$d['district_name']}** (" . number_format((int) $d['houses'], 0, ',', '.') . ' rumah, ' . $d['schools'] . ' sekolah)',
                array_slice((array) ($s26['top_potential_districts'] ?? []), 0, 3)
            ));
            $parts[] = "**Data Resmi BPBD 2026 & Potensi Terdampak Mendatang:**\n"
                . "• **Kejadian Nov 2026 (per 27 Nov 2026):** {$ev26['villages_count']} desa di {$ev26['districts_count']} kecamatan — **"
                . number_format((int) ($ev26['total_kk'] ?? 0), 0, ',', '.') . ' KK** & **'
                . number_format((int) ($ev26['total_houses'] ?? 0), 0, ',', '.') . " rumah terendam**.\n"
                . "• **Potensi Banjir Mendatang ({$pot['villages_count']} desa / {$pot['districts_count']} kec.):** **"
                . number_format((int) ($pot['total_kk'] ?? 0), 0, ',', '.') . ' KK** (~'
                . number_format((int) ($pot['total_people'] ?? 0), 0, ',', '.') . ' jiwa), **'
                . number_format((int) ($pot['total_houses'] ?? 0), 0, ',', '.') . ' rumah**, **'
                . number_format((int) ($pot['total_schools'] ?? 0), 0, ',', '.') . ' sekolah**, & **'
                . number_format((int) ($pot['total_worship_places'] ?? 0), 0, ',', '.') . " sarana ibadah** berpotensi terdampak.\n"
                . ($topDistLines !== '' ? "• **Kecamatan Potensi Terbesar:** {$topDistLines}." : '');
        }

        if (! $topicMatched && empty($parts)) {
            $syncTxt = $live['latest_bmkg_sync_wib'] ?: 'belum disinkronkan';
            $parts[] = "**Ringkasan Informasi Resmi JageSambas:**\n"
                . "• Sistem memantau **{$live['total_villages']} desa**, **{$live['total_active_posts']} posko evakuasi aktif**, dan **{$live['total_verified_reports']} laporan terverifikasi** (update cuaca BMKG: {$syncTxt}).\n"
                . "• Ambang hujan Renkon BPBD: **50–100 mm** (Waspada), **101–150 mm** (Siaga), **>150 mm** (Awas); aturan Para-Para: >60 cm segera mengungsi.\n"
                . '• Sebutkan nama desa/kecamatan di Sambas atau topik spesifik (ambang hujan, banjir kiriman, posko, disabilitas, SOP/Tas Siaga) untuk detail lebih tepat.';
        }

        $parts[] = '_Catatan: Status darurat resmi ditetapkan BPBD Kab. Sambas · Pusdalops: '
            . BpbdKnowledgeBase::PUSDALOPS_PHONE . ' (Radio VHF ' . BpbdKnowledgeBase::PUSDALOPS_VHF . ')._';

        return implode("\n\n", $parts);
    }

    /**
     * Hasilkan tombol aksi kontekstual yang aman dari koordinat posko DB dan route internal.
     *
     * @return array<int, array{type: string, label: string, url: string, external: bool}>
     */
    public function buildActions(string $question, array $live, string $role, bool $isFallbackOrGuard): array
    {
        $actions = [];
        $q = mb_strtolower($question);

        // 1. Rute Google Maps untuk posko terkait
        $candidatePosts = [];
        foreach ($live['matched_villages'] ?? [] as $mv) {
            foreach ($mv['posts'] ?? [] as $p) {
                $candidatePosts[] = $p;
            }
        }
        if (empty($candidatePosts)) {
            foreach ($live['matched_districts'] ?? [] as $md) {
                foreach ($md['posts'] ?? [] as $p) {
                    $candidatePosts[] = $p;
                }
            }
        }
        if (empty($candidatePosts) && ! empty($live['available_posts_summary'])) {
            $candidatePosts = $live['available_posts_summary'];
        }

        $seenPosts = [];
        foreach ($candidatePosts as $p) {
            if (count($actions) >= 2) {
                break;
            }
            $lat = $p['latitude'] ?? null;
            $lng = $p['longitude'] ?? null;
            $name = trim((string) ($p['name'] ?? ''));
            if (! is_numeric($lat) || ! is_numeric($lng) || $name === '' || isset($seenPosts[$name])) {
                continue;
            }
            $seenPosts[$name] = true;
            $shortName = trim((string) preg_replace('/^.*?\s+[—-]\s+/u', '', $name));
            $shortName = str_replace('Kabupaten ', 'Kab. ', $shortName !== '' ? $shortName : $name);
            if (mb_strlen($shortName) > 30) {
                $cut = mb_substr($shortName, 0, 30);
                $lastSpace = mb_strrpos($cut, ' ');
                $shortName = ($lastSpace !== false && $lastSpace > 12 ? mb_substr($cut, 0, $lastSpace) : rtrim($cut)) . '…';
            }
            $actions[] = [
                'type' => 'maps',
                'label' => 'Rute: ' . $shortName,
                'url' => 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode($lat . ',' . $lng),
                'external' => true,
            ];
        }

        // 2. Aksi sesuai role
        $wantsReportAction = (bool) preg_match('/\b(lapor|melapor|banjir|genangan|tinggi\s+air|siaga|awas|darurat|verifikasi|antrean|pending|posko|bmkg|sinkron|dashboard)\b/iu', $q);
        if ($role === User::ROLE_WARGA && $wantsReportAction) {
            $actions[] = [
                'type' => 'route',
                'label' => 'Buat Laporan Banjir',
                'url' => route('warga.lapor', [], false),
                'external' => false,
            ];
        } elseif ($role === 'public' && preg_match('/\b(lapor|melapor|kirim\s+laporan)\b/iu', $q)) {
            $actions[] = [
                'type' => 'route',
                'label' => 'Masuk untuk Lapor',
                'url' => route('login', [], false),
                'external' => false,
            ];
        } elseif ($role === User::ROLE_OPERATOR_DESA) {
            if (preg_match('/\b(posko|kapasitas|okupansi|tampung)\b/iu', $q)) {
                $actions[] = [
                    'type' => 'route',
                    'label' => 'Kelola Posko Desa',
                    'url' => route('desa.posko', [], false),
                    'external' => false,
                ];
            } else {
                $actions[] = [
                    'type' => 'route',
                    'label' => 'Antrean Verifikasi',
                    'url' => route('desa.verifikasi', [], false),
                    'external' => false,
                ];
            }
        } elseif ($role === User::ROLE_ADMIN_BPBD) {
            if (preg_match('/\b(laporan|antrean|pending|verifikasi|override)\b/iu', $q)) {
                $actions[] = [
                    'type' => 'route',
                    'label' => 'Pantau Laporan Masuk',
                    'url' => route('bpbd.laporan', [], false),
                    'external' => false,
                ];
            } else {
                $actions[] = [
                    'type' => 'route',
                    'label' => 'Dashboard BPBD',
                    'url' => route('bpbd.dashboard', [], false),
                    'external' => false,
                ];
            }
        }

        // 3. Kontak Pusdalops saat darurat/butuh bantuan/fallback
        $hasHighAlert = collect($live['matched_villages'] ?? [])->contains(
            static fn (array $mv): bool => in_array($mv['system_alert']['code'] ?? '', ['kejadian_terlaporkan', 'awas', 'siaga'], true)
        );
        $wantsContact = (bool) preg_match('/\b(darurat|tolong|pusdalops|kontak|telepon|hubungi|wa|whatsapp|evakuasi|mengungsi|siaga|awas)\b/iu', $q);

        if ($isFallbackOrGuard || $hasHighAlert || $wantsContact) {
            if (count($actions) < 4) {
                $actions[] = [
                    'type' => 'whatsapp',
                    'label' => 'WA Pusdalops BPBD',
                    'url' => 'https://wa.me/' . BpbdKnowledgeBase::PUSDALOPS_WA_INTL,
                    'external' => true,
                ];
            }
            if (count($actions) < 4) {
                $actions[] = [
                    'type' => 'phone',
                    'label' => 'Telp ' . BpbdKnowledgeBase::PUSDALOPS_PHONE,
                    'url' => 'tel:' . str_replace('-', '', BpbdKnowledgeBase::PUSDALOPS_PHONE),
                    'external' => false,
                ];
            }
        }

        return array_slice($actions, 0, 4);
    }

    /**
     * Hasilkan 2–3 saran pertanyaan lanjutan yang relevan dengan konteks saat ini.
     *
     * @return array<int, string>
     */
    public function buildSuggestedQuestions(string $question, array $live, string $role): array
    {
        $suggestions = [];
        $normalizedCurrent = mb_strtolower(trim($question));

        if (! empty($live['matched_villages'][0])) {
            $vName = $live['matched_villages'][0]['name'];
            $suggestions = [
                "Posko terdekat di Desa {$vName} di mana?",
                "Bagaimana riwayat banjir Desa {$vName}?",
                'Apa yang harus disiapkan jika air mulai naik?',
            ];
        } elseif (! empty($live['matched_districts'][0])) {
            $dName = $live['matched_districts'][0]['name'];
            $suggestions = [
                "Daftar posko evakuasi di Kec. {$dName}",
                "Desa mana paling sering banjir di Kec. {$dName}?",
                'Bagaimana mekanisme banjir kiriman DAS Sambas?',
            ];
        } elseif ($role === User::ROLE_OPERATOR_DESA) {
            $suggestions = [
                'Bagaimana status desa saya dan antrean verifikasi?',
                'SOP eskalasi jika tinggi air lebih dari 60 cm?',
                'Cek kondisi posko dan kapasitas tersisa',
            ];
        } elseif ($role === User::ROLE_ADMIN_BPBD) {
            $suggestions = [
                'Desa mana saja yang berstatus Siaga atau Awas sekarang?',
                'Kecamatan mana yang sedang hujan lebat sekarang?',
                'Berapa antrean laporan menunggu verifikasi kabupaten?',
            ];
        } else {
            $suggestions = [
                'Kecamatan mana yang sedang hujan lebat sekarang?',
                'Desa mana yang ada laporan banjir terverifikasi terbaru?',
                'Apa isi Tas Siaga Bencana 72 jam?',
            ];
        }

        $filtered = array_values(array_filter(
            $suggestions,
            static fn (string $s): bool => mb_strtolower(trim($s)) !== $normalizedCurrent
        ));

        return array_slice($filtered, 0, 3);
    }
}
