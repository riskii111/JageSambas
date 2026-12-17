<?php

namespace App\Services\Assistant;

use App\Models\District;
use App\Models\EvacuationPost;
use App\Models\FloodReport;
use App\Models\SusceptibilityModel;
use App\Models\User;
use App\Models\Village;
use App\Services\BigTideService;
use App\Services\BmkgWeatherService;
use App\Services\BpbdEventArchiveService;
use App\Services\BwskHydrologyService;
use App\Services\LstmFloodForecastService;
use App\Services\MapCacheService;
use App\Support\BpbdKnowledgeBase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class AssistantLiveContextBuilder
{
    public function __construct(
        private readonly BmkgWeatherService $bmkg,
        private readonly BigTideService $bigTide,
        private readonly BwskHydrologyService $bwsk,
        private readonly MapCacheService $mapCache,
        private readonly AssistantLocationResolver $locationResolver,
        private ?LstmFloodForecastService $lstm = null,
        private ?BpbdEventArchiveService $bpbdArchive = null,
    ) {
        $this->lstm ??= app(LstmFloodForecastService::class);
        $this->bpbdArchive ??= app(BpbdEventArchiveService::class);
    }

    /**
     * @return array{0: Collection<int, District>, 1: Collection<int, Village>}
     */
    public function loadReferenceLocations(): array
    {
        $districts = Cache::remember('assistant_ref_districts_v1', 120, function () {
            return District::select(['id', 'name', 'population_total', 'disability_total', 'das_zone'])
                ->orderBy('name')
                ->get();
        });

        $villages = Cache::remember('assistant_ref_villages_m' . $this->mapCache->cacheVersion(), 120, function () {
            return Village::select(Village::LIST_COLUMNS)
                ->with('district:id,name,population_total,disability_total,das_zone')
                ->get();
        });

        return [$districts, $villages];
    }

    public function roleOperationalCacheFingerprint(string $role, ?User $user): string
    {
        if ($role === User::ROLE_OPERATOR_DESA && $user?->village_id) {
            $counts = FloodReport::where('village_id', $user->village_id)
                ->whereIn('status', [FloodReport::STATUS_MENUNGGU, FloodReport::STATUS_DITINJAU, FloodReport::STATUS_PERBAIKAN])
                ->selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status')
                ->all();
            $counts['active_verified'] = FloodReport::activeOnMap()->where('village_id', $user->village_id)->count();

            return md5(json_encode($counts) ?: '');
        }

        if ($role === User::ROLE_ADMIN_BPBD) {
            $counts = FloodReport::whereIn('status', [FloodReport::STATUS_MENUNGGU, FloodReport::STATUS_DITINJAU])
                ->selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status')
                ->all();
            $counts['active_verified'] = FloodReport::activeOnMap()->count();

            return md5(json_encode($counts) ?: '');
        }

        return '';
    }

    /**
     * Kumpulkan konteks basis data non-PII untuk lokasi relevan, query live kabupaten, & ringkasan role.
     */
    public function build(
        string $question,
        ?int $villageId,
        ?User $user,
        string $role,
        ?Collection $prefetchedDistricts = null,
        ?Collection $prefetchedVillages = null,
        ?int $districtId = null,
    ): array {
        if ($prefetchedDistricts === null || $prefetchedVillages === null) {
            [$districts, $villages] = $this->loadReferenceLocations();
        } else {
            $districts = $prefetchedDistricts;
            $villages = $prefetchedVillages;
        }

        $districtWeatherMap = $this->bmkg->resolveCurrentDistrictWeatherMap();
        $villageWeatherMap = $this->mapCache->getLatestWeatherByVillage();
        $liveYearsByVillage = $this->mapCache->getVerifiedFloodYearsByVillage();
        $kalbarNowcast = $this->bmkg->fetchKalbarNowcast(allowNetwork: false);
        $coastalTide = $this->bigTide->getCurrentSummary();
        $bwskHydrology = $this->bwsk->publicPayload();
        $lstmForecast = $this->lstm->publicSummary();
        $upstreamHeavySummary = $this->mapCache->resolveUpstreamHeavySummary($districts, $districtWeatherMap);

        // Batch fetch non-PII selaras peta publik (terverifikasi, belum surut, <=72 jam)
        $verifiedReportsByVillage = FloodReport::activeOnMap()
            ->select(['village_id', 'water_level', 'verified_at'])
            ->latest('verified_at')
            ->get()
            ->groupBy('village_id');

        $activePosts = EvacuationPost::where('status', '!=', 'nonaktif')
            ->with('village:id,name,district_id')
            ->get(['id', 'village_id', 'name', 'post_category', 'capacity', 'occupancy', 'status', 'access_mode', 'latitude', 'longitude']);

        $activePostsByVillage = $activePosts->groupBy('village_id');
        $activePostsByDistrict = $activePosts->groupBy(fn (EvacuationPost $p) => $p->village?->district_id);

        $matchedVillageCollection = $this->locationResolver->matchVillages($question, $villageId, $villages);
        $matchedDistrictCollection = $this->locationResolver->matchDistricts($question, $districtId, $districts);

        $matchedLocations = [];
        $matchedVillagesData = [];
        $matchedDistrictsData = [];

        foreach ($matchedVillageCollection as $v) {
            $matchedLocations[] = "Desa {$v->name} (Kec. " . ($v->district?->name ?? '-') . ')';

            $villageVerified = $verifiedReportsByVillage->get($v->id, collect());
            $verifiedCount = $villageVerified->count();
            $maxWaterLevel = $verifiedCount > 0 ? FloodReport::maxWaterLevel($villageVerified->pluck('water_level')) : null;

            $wArr = $villageWeatherMap[$v->id] ?? ($districtWeatherMap[$v->district_id] ?? null);
            $weatherObj = $wArr ? (object) $wArr : null;
            $sysAlert = Village::evaluateAlertMatrix(
                $v,
                $weatherObj,
                $verifiedCount,
                $upstreamHeavySummary,
                $maxWaterLevel,
                $v->is_coastal ? $coastalTide : null
            );
            $guidance = $v->evacuationGuidance($sysAlert['ampd_level'] ?? 'normal');

            $posts = $activePostsByVillage->get($v->id, collect());
            if ($posts->isEmpty() && $v->district_id) {
                $posts = $activePostsByDistrict->get($v->district_id, collect())->take(5);
            }

            $combinedHist = $v->combinedFloodHistory($liveYearsByVillage[$v->id] ?? []);

            $matchedVillagesData[] = [
                'id' => $v->id,
                'name' => $v->name,
                'district' => $v->district?->name,
                'susceptibility_level' => $v->susceptibility_level,
                'susceptibility_score' => $v->susceptibility_score,
                'krb_bahaya_kelas' => $v->krb_bahaya_kelas,
                'krb_risiko_kelas' => $v->krb_risiko_kelas,
                'krb_kapasitas_kelas' => $v->krb_kapasitas_kelas,
                'bpbd_flood_years_count' => $combinedHist['count'],
                'bpbd_flood_years' => $combinedHist['years'],
                'bpbd_flood_types' => $v->bpbd_flood_types,
                'bpbd_depth_2024_2025' => $this->bpbdArchive->villageProfileByAdm4($v->code_adm4),
                'bpbd_exposure_2026' => $this->bpbdArchive->villageExposureByAdm4($v->code_adm4),
                'elevasi_m' => $v->elevasi_m,
                'jarak_sungai_m' => $v->jarak_sungai_m,
                'is_coastal' => $v->is_coastal,
                'official_alert_status' => $v->official_alert_status,
                'road_access_status' => $v->road_access_status ?: Village::ROAD_ACCESS_LANCAR,
                'road_access_label' => $v->roadAccessLabel(),
                'road_access_note' => $v->road_access_note,
                'weather' => $wArr,
                'verified_reports_count' => $verifiedCount,
                'system_alert' => $sysAlert,
                'guidance' => $guidance,
                'posts' => $posts->map(fn (EvacuationPost $p) => $this->formatPostData($p, $p->village?->name ?? $v->name))->values()->all(),
            ];
        }

        foreach ($matchedDistrictCollection as $d) {
            $matchedLocations[] = "Kec. {$d->name}";

            $districtVillages = $villages->where('district_id', $d->id);
            $highRiskCount = $districtVillages->where('susceptibility_level', 'tinggi')->count();
            $districtHistEntries = $districtVillages
                ->map(static function (Village $dv) use ($liveYearsByVillage): array {
                    $h = $dv->combinedFloodHistory($liveYearsByVillage[$dv->id] ?? []);

                    return ['name' => $dv->name, 'count' => (int) ($h['count'] ?? 0)];
                })
                ->filter(static fn (array $e): bool => $e['count'] > 0);
            $topHistoryVillages = $districtHistEntries
                ->sortByDesc('count')
                ->take(4)
                ->map(static fn (array $e): string => "{$e['name']} ({$e['count']} thn)")
                ->values()
                ->all();
            $wArr = $districtWeatherMap[$d->id] ?? null;
            $posts = $activePostsByDistrict->get($d->id, collect());

            $matchedDistrictsData[] = [
                'id' => $d->id,
                'name' => $d->name,
                'population_total' => $d->population_total,
                'disability_total' => $d->disability_total,
                'das_zone' => $d->das_zone,
                'village_count' => $districtVillages->count(),
                'high_risk_village_count' => $highRiskCount,
                'flood_history_village_count' => $districtHistEntries->count(),
                'top_history_villages' => $topHistoryVillages,
                'weather' => $wArr,
                'posts' => $posts->map(fn (EvacuationPost $p) => $this->formatPostData($p, $p->village?->name ?? '-'))->values()->all(),
            ];
        }

        $matchedLocations = array_values(array_unique($matchedLocations));

        $publishedModel = Cache::remember('published_susceptibility_model_v1', 300, function () {
            return SusceptibilityModel::where('status', 'published')->latest('published_at')->first();
        });

        $totalVillages = $villages->count();
        $highRiskTotal = $villages->where('susceptibility_level', 'tinggi')->count();
        $totalActivePosts = $activePosts->count();
        $totalVerifiedReports = $verifiedReportsByVillage->flatten(1)->count();

        $latestSyncWib = collect($districtWeatherMap)->sortByDesc('fetched_at')->first()['fetched_at_wib'] ?? null;
        $staleDistrictNames = [];
        foreach ($districts as $d) {
            if (! empty($districtWeatherMap[$d->id]['is_stale'])) {
                $staleDistrictNames[] = $d->name;
            }
        }
        $staleDistrictsCount = count($staleDistrictNames);

        // Query live tingkat kabupaten (selektif sesuai intent atau role admin_bpbd)
        $wantsRainLive = (bool) preg_match('/\b(hujan|lebat|cuaca|mana\s+saja|kecamatan\s+mana|sekarang|hari\s+ini|pantau|deras|ekstrem)\b/iu', $question);
        $wantsAlertLive = (bool) preg_match('/\b(siaga|awas|waspada|darurat|status|desa\s+mana|mana\s+saja|banjir|kiriman|pantau|terdampak|rawan)\b/iu', $question);
        $wantsReportsLive = (bool) preg_match('/\b(laporan|terverifikasi|terbaru|kejadian|genangan|banjir\s+sekarang|masuk|melapor)\b/iu', $question);
        $wantsPostsLive = (bool) preg_match('/\b(posko|evakuasi|pengungsian|kapasitas|tersedia|kosong|tampung|daya\s+tampung|terdekat)\b/iu', $question);

        $heavyRainDistricts = ($wantsRainLive || $role === User::ROLE_ADMIN_BPBD)
            ? $this->buildHeavyRainDistricts($districts, $districtWeatherMap)
            : [];
        $activeAlertVillages = ($wantsAlertLive || $role === User::ROLE_ADMIN_BPBD)
            ? $this->buildActiveAlertVillages($villages, $villageWeatherMap, $districtWeatherMap, $verifiedReportsByVillage, $upstreamHeavySummary, $coastalTide)
            : [];
        $latestVerifiedVillages = ($wantsReportsLive || $role === User::ROLE_ADMIN_BPBD)
            ? $this->buildLatestVerifiedVillages($villages, $verifiedReportsByVillage)
            : [];
        $availablePostsSummary = ($wantsPostsLive && empty($matchedVillagesData) && empty($matchedDistrictsData))
            ? $this->buildAvailablePostsSummary($activePosts)
            : [];

        $bpbd2026Summary = $this->bpbdArchive->summary2026();
        $roleOperational = $this->buildRoleOperationalSummary($role, $user, $villages, $activePostsByVillage, $staleDistrictNames, $verifiedReportsByVillage, $totalVerifiedReports);

        $lines = [];
        $lines[] = 'Ringkasan Kondisi Operasional Kabupaten Sambas Saat Ini (Non-PII):';
        $lines[] = "- Total desa terdata: {$totalVillages} desa ({$highRiskTotal} desa kelas kerawanan ML Tinggi).";
        $lines[] = "- Posko evakuasi aktif di sistem: {$totalActivePosts} titik (termasuk posko resmi Renkon BPBD & posko desa).";
        $lines[] = "- Laporan kejadian banjir warga terverifikasi aktif (real-time DB): {$totalVerifiedReports} laporan.";
        $lines[] = '- Sinkronisasi cuaca BMKG 3-jaman (Stamet Singkawang / api.bmkg.go.id): '
            . ($latestSyncWib ? "Terakhir disinkronkan {$latestSyncWib}" : 'Belum pernah disinkronkan')
            . ($staleDistrictsCount > 0 ? " ({$staleDistrictsCount} kec. >3 jam)." : ' (19/19 kec. baru).');
        $lines[] = '- Peringatan Dini Nowcast Kalbar (Stamet Singkawang BMKG): ' . ($kalbarNowcast['headline'] ?? 'Kondusif');
        if ($publishedModel && preg_match('/\b(model|ml|random\s+forest|auc|f1|akurasi|fabdem)\b/iu', $question)) {
            $auc = data_get($publishedModel->metrics_json, 'auc_roc', '-');
            $f1 = data_get($publishedModel->metrics_json, 'f1_score', '-');
            $lines[] = "- Model ML terpublikasi: {$publishedModel->version} ({$publishedModel->algorithm}, ROC-AUC={$auc}, F1={$f1}).";
        }
        if (! empty($bpbd2026Summary['available'])) {
            $ev26 = $bpbd2026Summary['events_2026_summary'] ?? [];
            $pot = $bpbd2026Summary['potential_summary'] ?? [];
            $topDistTxt = implode(', ', array_map(
                static fn (array $d): string => "{$d['district_name']} ({$d['houses']} rumah)",
                array_slice((array) ($bpbd2026Summary['top_potential_districts'] ?? []), 0, 3)
            ));
            $lines[] = '- Data Kejadian BPBD Nov 2026 (per 27 Nov 2026): '
                . ($ev26['villages_count'] ?? 0) . ' desa di ' . ($ev26['districts_count'] ?? 0) . ' kecamatan — '
                . number_format((int) ($ev26['total_kk'] ?? 0), 0, ',', '.') . ' KK & '
                . number_format((int) ($ev26['total_houses'] ?? 0), 0, ',', '.') . ' rumah terendam.';
            $lines[] = '- Data Potensi Terdampak Banjir BPBD Mendatang ('
                . ($pot['villages_count'] ?? 0) . ' desa di ' . ($pot['districts_count'] ?? 0) . ' kecamatan): '
                . number_format((int) ($pot['total_kk'] ?? 0), 0, ',', '.') . ' KK, '
                . number_format((int) ($pot['total_people'] ?? 0), 0, ',', '.') . ' jiwa, '
                . number_format((int) ($pot['total_evacuees'] ?? 0), 0, ',', '.') . ' pengungsi, '
                . number_format((int) ($pot['total_houses'] ?? 0), 0, ',', '.') . ' rumah, '
                . number_format((int) ($pot['total_schools'] ?? 0), 0, ',', '.') . ' sekolah, & '
                . number_format((int) ($pot['total_worship_places'] ?? 0), 0, ',', '.') . ' sarana ibadah berpotensi terendam'
                . ($topDistTxt !== '' ? " (tertinggi: {$topDistTxt})." : '.');
        }
        $lines[] = '- Pantauan hulu DAS (Kec. Subah & Kec. Sajingan Besar): '
            . ($upstreamHeavySummary !== null ? "TERDETEKSI HUJAN LEBAT di {$upstreamHeavySummary}" : 'Belum terdeteksi hujan lebat (>=50 mm) di hulu DAS.');
        if ($coastalTide) {
            $lines[] = "- Pasang Surut Pesisir BIG Ina-Tide (Stasiun {$coastalTide['station_code']} {$coastalTide['station_name']}): "
                . "tinggi saat ini {$coastalTide['current_height_m']} m ({$coastalTide['current_trend']}, {$coastalTide['status_label']}), "
                . "puncak pasang hari ini {$coastalTide['peak_high']['height_m']} m ({$coastalTide['peak_high']['time_wib']}).";
        }
        $lines[] = '- Pos Duga Air (PDA) BWS Kalimantan I DAS Sambas: '
            . (! empty($bwskHydrology['enabled'])
                ? "{$bwskHydrology['stations_count']} stasiun resmi aktif."
                : 'Belum aktif (menunggu rilis data resmi BWSK I).');
        if ($lstmForecast && ! empty($lstmForecast['horizons'])) {
            $hSummaryParts = array_map(static function (array $hz): string {
                $hilirM3 = $hz['stations']['hilir_sambas_besar']['predicted_m3s'] ?? '-';
                $selakauM3 = $hz['stations']['das_selakau']['predicted_m3s'] ?? '-';

                return "{$hz['horizon_label']} ({$hz['target_date']}): " . strtoupper((string) $hz['status_code']) . " {$hz['risk_score_pct']}% [Hilir {$hilirM3} m3/s, Selakau {$selakauM3} m3/s]";
            }, $lstmForecast['horizons']);
            $lines[] = "- Prediksi Banjir Kiriman Temporal ({$lstmForecast['model_version']}, Origin {$lstmForecast['origin_date']}, Mode {$lstmForecast['forecast_mode']}): "
                . implode(' | ', $hSummaryParts) . '.';
        }

        if (! empty($heavyRainDistricts)) {
            $items = array_map(
                static fn (array $r): string => "Kec. {$r['name']} ({$r['weather_condition']}, {$r['rainfall_mm']} mm)",
                $heavyRainDistricts
            );
            $lines[] = '- Kecamatan dengan hujan signifikan/lebat saat ini: ' . implode('; ', $items) . '.';
        } elseif ($wantsRainLive) {
            $lines[] = '- Kecamatan dengan hujan sedang/lebat saat ini: Belum terdeteksi hujan >=5 mm pada slot BMKG terkini.';
        }

        if (! empty($activeAlertVillages)) {
            $items = array_map(
                static fn (array $av): string => "Desa {$av['name']} (Kec. {$av['district']}: {$av['status_label']})",
                $activeAlertVillages
            );
            $lines[] = '- Desa dengan status kewaspadaan aktif/Siaga/Awas saat ini: ' . implode('; ', $items) . '.';
        } elseif ($wantsAlertLive) {
            $lines[] = '- Desa berstatus Siaga/Awas saat ini: Belum ada desa yang berstatus Siaga/Awas aktif.';
        }

        if (! empty($latestVerifiedVillages)) {
            $items = array_map(
                static fn (array $lv): string => "Desa {$lv['name']} (Kec. {$lv['district']}: {$lv['count']} laporan, {$lv['water_level_label']}, verif. {$lv['verified_at_wib']})",
                $latestVerifiedVillages
            );
            $lines[] = '- Laporan banjir terverifikasi terbaru (Non-PII): ' . implode('; ', $items) . '.';
        }

        if (! empty($availablePostsSummary)) {
            $items = array_map(
                static fn (array $p): string => "{$p['name']} [Desa {$p['village_name']}, sisa {$p['remaining']}/{$p['capacity']}, {$p['access_mode']}, GPS {$p['latitude']},{$p['longitude']}]",
                $availablePostsSummary
            );
            $lines[] = '- Posko evakuasi aktif dengan kapasitas tersedia: ' . implode('; ', $items) . '.';
        }

        if (! empty($roleOperational['lines'])) {
            $lines[] = "\nRingkasan Operasional Khusus Role ({$role}, Non-PII):";
            foreach ($roleOperational['lines'] as $rl) {
                $lines[] = $rl;
            }
        }

        if (! empty($matchedVillagesData)) {
            $lines[] = "\nDetail Desa Terpilih / Disebut Pengguna:";
            foreach ($matchedVillagesData as $mv) {
                $weatherTimeNote = ! empty($mv['weather']['forecast_time_wib']) ? " [slot {$mv['weather']['forecast_time_wib']}]" : '';
                $weatherStr = $mv['weather']
                    ? "{$mv['weather']['weather_condition']} ({$mv['weather']['rainfall_mm']} mm){$weatherTimeNote}"
                    : 'Belum tersedia';
                $lines[] = "- Desa {$mv['name']} (Kec. {$mv['district']}): "
                    . 'Kerawanan ML=' . ($mv['susceptibility_level'] ?? 'Belum dianalisis')
                    . ' (skor=' . ($mv['susceptibility_score'] ?? '-') . '), '
                    . 'KRB Bahaya=' . ($mv['krb_bahaya_kelas'] ?? '-') . ', '
                    . 'KRB Risiko=' . ($mv['krb_risiko_kelas'] ?? '-') . ', '
                    . 'KRB Kapasitas=' . ($mv['krb_kapasitas_kelas'] ?? '-') . ', '
                    . 'Elevasi=' . ($mv['elevasi_m'] ?? '-') . ' m, '
                    . 'Jarak Sungai=' . ($mv['jarak_sungai_m'] ?? '-') . ' m, '
                    . 'Pesisir/Rob=' . ($mv['is_coastal'] ? 'Ya' : 'Tidak') . ', '
                    . "Status Resmi BPBD={$mv['official_alert_status']}.";
                $lines[] = "  Cuaca BMKG Kec.: {$weatherStr} | Laporan terverifikasi: {$mv['verified_reports_count']} | Status Sistem: {$mv['system_alert']['label']} — {$mv['system_alert']['reason']}";
                if (($mv['bpbd_flood_years_count'] ?? 0) > 0) {
                    $yrsList = implode(', ', $mv['bpbd_flood_years'] ?? []);
                    $typeTxt = $mv['bpbd_flood_types'] ?? 'Banjir';
                    $lines[] = "  Riwayat Banjir BPBD (2017–2025): Terdampak {$mv['bpbd_flood_years_count']} tahun ({$yrsList}) [{$typeTxt}].";
                } else {
                    $lines[] = '  Riwayat Banjir BPBD (2017–2025): Belum tercatat di rekap kabupaten 2017–2025.';
                }
                if (! empty($mv['bpbd_depth_2024_2025']['max_depth_cm'])) {
                    $dProf = $mv['bpbd_depth_2024_2025'];
                    $lines[] = "  Catatan Genangan Lapangan BPBD 2024–2025: tinggi air {$dProf['depth_label']} ({$dProf['waves_count']} gelombang, maks {$dProf['peak_houses_flooded']} rumah terdampak).";
                }
                if (! empty($mv['bpbd_exposure_2026']['event_2026'])) {
                    $ev = $mv['bpbd_exposure_2026']['event_2026'];
                    $lines[] = "  Rekap Kejadian BPBD Nov 2026 ({$ev['event_date_label']}): {$ev['kk_affected']} KK & {$ev['houses_flooded']} rumah terendam.";
                }
                if (! empty($mv['bpbd_exposure_2026']['potential'])) {
                    $potV = $mv['bpbd_exposure_2026']['potential'];
                    $facTxt = (($potV['schools'] ?? 0) > 0 || ($potV['worship_places'] ?? 0) > 0)
                        ? " · fasilitas: {$potV['schools']} sekolah, {$potV['worship_places']} sarana ibadah"
                        : '';
                    $lines[] = '  Potensi Terdampak Banjir Mendatang (BPBD): '
                        . number_format((int) ($potV['kk'] ?? 0), 0, ',', '.') . ' KK, '
                        . number_format((int) ($potV['people'] ?? 0), 0, ',', '.') . ' jiwa, '
                        . number_format((int) ($potV['houses'] ?? 0), 0, ',', '.') . " rumah{$facTxt}.";
                }
                $lines[] = "  Zona & Moda Evakuasi: {$mv['guidance']['zone_label']} — {$mv['guidance']['evacuation_mode']}";
                if (($mv['road_access_status'] ?? 'lancar') !== Village::ROAD_ACCESS_LANCAR) {
                    $noteStr = ! empty($mv['road_access_note']) ? " ({$mv['road_access_note']})" : '';
                    $lines[] = "  Peringatan Akses Jalan Desa: {$mv['road_access_label']}{$noteStr}. Rute kendaraan darat Google Maps berisiko tergenang; prioritaskan akses perahu/dermaga bila wajib perahu.";
                }

                if (! empty($mv['posts'])) {
                    $postItems = array_map(
                        fn (array $p) => "{$p['name']} [{$p['category']}, Des. {$p['village_name']}, Kapasitas {$p['capacity']} (terisi {$p['occupancy']}), Akses: {$p['access_mode']}, GPS {$p['latitude']},{$p['longitude']}]",
                        array_slice($mv['posts'], 0, 5)
                    );
                    $lines[] = '  Posko Evakuasi Terkait: ' . implode('; ', $postItems);
                } else {
                    $lines[] = '  Posko Evakuasi Terkait: Belum ada posko terdata langsung di desa/kecamatan ini; rujuk Pos Komando BPBD Sambas.';
                }
            }
        }

        if (! empty($matchedDistrictsData)) {
            $lines[] = "\nDetail Kecamatan Disebut Pengguna:";
            foreach ($matchedDistrictsData as $md) {
                $weatherStr = $md['weather']
                    ? "{$md['weather']['weather_condition']} ({$md['weather']['rainfall_mm']} mm)"
                    : 'Belum tersedia';
                $lines[] = "- Kec. {$md['name']}: Zona DAS=" . ($md['das_zone'] ?? '-')
                    . ', Penduduk (Disdukcapil 2025)=' . ($md['population_total'] ?? '-')
                    . ', Penyandang Disabilitas=' . ($md['disability_total'] ?? '-')
                    . ", Jumlah Desa={$md['village_count']} (Kerawanan ML Tinggi: {$md['high_risk_village_count']}; Pernah Banjir BPBD 2017–2025: {$md['flood_history_village_count']} desa), Cuaca BMKG={$weatherStr}.";
                if (! empty($md['top_history_villages'])) {
                    $lines[] = '  Desa paling sering terdampak di kec. ini (2017–2025): ' . implode(', ', $md['top_history_villages']);
                }
                if (! empty($md['posts'])) {
                    $postItems = array_map(
                        fn (array $p) => "{$p['name']} [{$p['category']}, Desa {$p['village_name']}, Kapasitas {$p['capacity']} (terisi {$p['occupancy']}), Akses: {$p['access_mode']}, GPS {$p['latitude']},{$p['longitude']}]",
                        array_slice($md['posts'], 0, 6)
                    );
                    $lines[] = '  Posko di Kecamatan ini: ' . implode('; ', $postItems);
                } else {
                    $lines[] = '  Posko di Kecamatan ini: Belum ada titik posko khusus di database; hubungi Pusdalops BPBD (' . BpbdKnowledgeBase::PUSDALOPS_PHONE . ') atau posko terdekat.';
                }
            }
        }

        return [
            'text' => implode("\n", $lines),
            'matched_locations' => $matchedLocations,
            'matched_villages' => $matchedVillagesData,
            'matched_districts' => $matchedDistrictsData,
            'upstream_heavy_summary' => $upstreamHeavySummary,
            'latest_bmkg_sync_wib' => $latestSyncWib,
            'kalbar_nowcast' => $kalbarNowcast,
            'coastal_tide' => $coastalTide,
            'bwsk_pda' => $bwskHydrology,
            'lstm_forecast' => $lstmForecast,
            'total_villages' => $totalVillages,
            'total_active_posts' => $totalActivePosts,
            'total_verified_reports' => $totalVerifiedReports,
            'heavy_rain_districts' => $heavyRainDistricts,
            'active_alert_villages' => $activeAlertVillages,
            'latest_verified_villages' => $latestVerifiedVillages,
            'available_posts_summary' => $availablePostsSummary,
            'bpbd_2026_summary' => $bpbd2026Summary,
            'role_operational' => $roleOperational,
        ];
    }

    private function formatPostData(EvacuationPost $post, string $villageName): array
    {
        $capacity = max(0, (int) ($post->capacity ?? 0));
        $occupancy = max(0, (int) ($post->occupancy ?? 0));

        return [
            'name' => $post->name,
            'category' => $post->post_category,
            'village_name' => $villageName,
            'capacity' => $capacity,
            'occupancy' => $occupancy,
            'remaining' => max(0, $capacity - $occupancy),
            'access_mode' => $post->access_mode,
            'status' => $post->status,
            'latitude' => $post->latitude,
            'longitude' => $post->longitude,
        ];
    }

    private function buildHeavyRainDistricts(Collection $districts, array $districtWeatherMap): array
    {
        $items = [];
        foreach ($districts as $d) {
            $w = $districtWeatherMap[$d->id] ?? null;
            if (! $w) {
                continue;
            }
            $rain = (float) ($w['rainfall_mm'] ?? 0.0);
            $cond = mb_strtolower((string) ($w['weather_condition'] ?? ''));
            if ($rain >= 5.0 || str_contains($cond, 'lebat') || str_contains($cond, 'sedang') || str_contains($cond, 'petir')) {
                $items[] = [
                    'id' => $d->id,
                    'name' => $d->name,
                    'rainfall_mm' => $rain,
                    'weather_condition' => $w['weather_condition'] ?? '-',
                ];
            }
        }

        usort($items, static fn (array $a, array $b): int => $b['rainfall_mm'] <=> $a['rainfall_mm']);

        return array_slice($items, 0, 8);
    }

    private function buildActiveAlertVillages(
        Collection $villages,
        array $villageWeatherMap,
        array $districtWeatherMap,
        Collection $verifiedReportsByVillage,
        ?string $upstreamHeavySummary,
        ?array $coastalTide,
    ): array {
        $priorityMap = [
            'kejadian_terlaporkan' => 4,
            'awas' => 3,
            'siaga' => 2,
            'waspada' => 1,
        ];

        $alerts = [];
        foreach ($villages as $v) {
            $villageVerified = $verifiedReportsByVillage->get($v->id, collect());
            $verifiedCount = $villageVerified->count();
            $maxWaterLevel = $verifiedCount > 0 ? FloodReport::maxWaterLevel($villageVerified->pluck('water_level')) : null;
            $wArr = $villageWeatherMap[$v->id] ?? ($districtWeatherMap[$v->district_id] ?? null);
            $weatherObj = $wArr ? (object) $wArr : null;

            $sysAlert = Village::evaluateAlertMatrix(
                $v,
                $weatherObj,
                $verifiedCount,
                $upstreamHeavySummary,
                $maxWaterLevel,
                $v->is_coastal ? $coastalTide : null
            );

            $officialStatus = strtolower((string) ($v->official_alert_status ?? 'normal'));
            $sysCode = $sysAlert['code'] ?? 'normal_indikator';
            $prio = $priorityMap[$sysCode] ?? 0;

            if ($officialStatus !== 'normal' && $prio === 0) {
                $prio = $priorityMap[$officialStatus] ?? 1;
            }

            if ($prio > 0) {
                $statusLabel = $officialStatus !== 'normal' && $sysCode === 'normal_indikator'
                    ? 'Resmi BPBD: ' . ucfirst($officialStatus)
                    : $sysAlert['label'];
                $alerts[] = [
                    'id' => $v->id,
                    'name' => $v->name,
                    'district' => $v->district?->name ?? '-',
                    'priority' => $prio,
                    'status_label' => $statusLabel,
                ];
            }
        }

        usort($alerts, static fn (array $a, array $b): int => $b['priority'] <=> $a['priority']);

        return array_slice($alerts, 0, 10);
    }

    private function buildLatestVerifiedVillages(Collection $villages, Collection $verifiedReportsByVillage): array
    {
        if ($verifiedReportsByVillage->isEmpty()) {
            return [];
        }

        $villageMap = $villages->keyBy('id');
        $waterLabels = FloodReport::waterLevelLabels();
        $rows = [];

        foreach ($verifiedReportsByVillage as $vid => $reports) {
            $v = $villageMap->get($vid);
            if (! $v) {
                continue;
            }
            $latest = $reports->first();
            $verifiedAt = $latest?->verified_at;
            $maxLevel = FloodReport::maxWaterLevel($reports->pluck('water_level'));
            $levelKey = $maxLevel ?? ($latest?->water_level ?? '');
            $levelLabel = $waterLabels[$levelKey] ?? match ($levelKey) {
                'sedada' => 'Sedada (~110 cm)',
                'di_atas_kepala' => 'Di Atas Kepala (>150 cm)',
                default => 'Belum ditentukan',
            };
            $rows[] = [
                'id' => $v->id,
                'name' => $v->name,
                'district' => $v->district?->name ?? '-',
                'count' => $reports->count(),
                'water_level_label' => $levelLabel,
                'verified_at_ts' => $verifiedAt?->timestamp ?? 0,
                'verified_at_wib' => $verifiedAt ? $verifiedAt->timezone('Asia/Jakarta')->format('d/m H:i') . ' WIB' : '-',
            ];
        }

        usort($rows, static fn (array $a, array $b): int => $b['verified_at_ts'] <=> $a['verified_at_ts']);

        return array_slice($rows, 0, 6);
    }

    private function buildAvailablePostsSummary(Collection $activePosts): array
    {
        return $activePosts
            ->map(fn (EvacuationPost $p) => $this->formatPostData($p, $p->village?->name ?? '-'))
            ->sortByDesc('remaining')
            ->take(6)
            ->values()
            ->all();
    }

    private function buildRoleOperationalSummary(
        string $role,
        ?User $user,
        Collection $villages,
        Collection $activePostsByVillage,
        array $staleDistrictNames,
        Collection $verifiedReportsByVillage,
        int $totalVerifiedReports,
    ): array {
        if ($role === User::ROLE_OPERATOR_DESA && $user?->village_id) {
            $vid = (int) $user->village_id;
            $village = $villages->firstWhere('id', $vid);
            $villageLabel = $village ? "Desa {$village->name} (Kec. " . ($village->district?->name ?? '-') . ')' : "Desa ID {$vid}";

            $counts = FloodReport::where('village_id', $vid)
                ->whereIn('status', [FloodReport::STATUS_MENUNGGU, FloodReport::STATUS_DITINJAU, FloodReport::STATUS_PERBAIKAN])
                ->selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status')
                ->all();

            $menunggu = (int) ($counts[FloodReport::STATUS_MENUNGGU] ?? 0);
            $ditinjau = (int) ($counts[FloodReport::STATUS_DITINJAU] ?? 0);
            $perbaikan = (int) ($counts[FloodReport::STATUS_PERBAIKAN] ?? 0);
            $terverifikasi = $verifiedReportsByVillage->get($vid, collect())->count();

            $posts = $activePostsByVillage->get($vid, collect());
            $postTxt = $posts->isEmpty()
                ? 'Belum ada posko tercatat di desa Anda.'
                : $posts->map(fn (EvacuationPost $p) => "{$p['name']} ({$p['occupancy']}/{$p['capacity']}, status: {$p['status']})")->implode('; ');

            return [
                'village_label' => $villageLabel,
                'pending_count' => $menunggu + $ditinjau,
                'lines' => [
                    "- Konteks Operator Desa ({$villageLabel}): antrean laporan warga Menunggu Verifikasi = {$menunggu}, Sedang Ditinjau = {$ditinjau}, Perlu Perbaikan = {$perbaikan}, Terverifikasi Aktif = {$terverifikasi}.",
                    "- Posko di desa Anda: {$postTxt}",
                ],
            ];
        }

        if ($role === User::ROLE_ADMIN_BPBD) {
            $counts = FloodReport::whereIn('status', [FloodReport::STATUS_MENUNGGU, FloodReport::STATUS_DITINJAU])
                ->selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status')
                ->all();

            $menunggu = (int) ($counts[FloodReport::STATUS_MENUNGGU] ?? 0);
            $ditinjau = (int) ($counts[FloodReport::STATUS_DITINJAU] ?? 0);
            $terverifikasi = $totalVerifiedReports;

            $officialActiveVillages = $villages
                ->filter(fn (Village $v) => strtolower((string) ($v->official_alert_status ?? 'normal')) !== 'normal')
                ->map(fn (Village $v) => "{$v->name} (" . ucfirst((string) $v->official_alert_status) . ')')
                ->values()
                ->all();

            $staleTxt = empty($staleDistrictNames)
                ? 'Semua 19 kecamatan terbarui <=3 jam.'
                : count($staleDistrictNames) . ' kecamatan >3 jam (' . implode(', ', array_slice($staleDistrictNames, 0, 6)) . ').';

            $officialTxt = empty($officialActiveVillages)
                ? '0 desa berstatus resmi di atas Normal.'
                : count($officialActiveVillages) . ' desa (' . implode(', ', array_slice($officialActiveVillages, 0, 8)) . ').';

            return [
                'pending_count' => $menunggu + $ditinjau,
                'lines' => [
                    "- Antrean Laporan Warga Kabupaten: Menunggu Verifikasi = {$menunggu}, Sedang Ditinjau = {$ditinjau}, Terverifikasi Aktif = {$terverifikasi}.",
                    "- Status Sinkronisasi BMKG per Kecamatan: {$staleTxt}",
                    "- Status Siaga Resmi BPBD Desa (>Normal): {$officialTxt}",
                ],
            ];
        }

        return ['lines' => []];
    }
}
