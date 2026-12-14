<?php

namespace App\Services;

use App\Models\District;
use App\Models\EvacuationPost;
use App\Models\FloodReport;
use App\Models\SusceptibilityModel;
use App\Models\Village;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class BpbdKnowledgeAssistantService
{
    private const PUSDALOPS_PHONE = '0821-4930-0028';
    private const PUSDALOPS_VHF = '145,100 MHz';

    public function __construct(
        private readonly BmkgWeatherService $bmkg,
        private readonly BigTideService $bigTide,
        private readonly BwskHydrologyService $bwsk,
        private readonly MapCacheService $mapCache,
    ) {}

    /**
     * Jawab pertanyaan kebencanaan warga/petugas secara terarah (grounded) pada dokumen resmi BPBD
     * (KRB 2024–2028, Renkon Banjir 2026–2028, Panduan Siaga BNPB) dan data non-PII terkini di database.
     */
    public function ask(string $question, ?int $villageId = null): array
    {
        $normalizedQuestion = mb_strtolower((string) preg_replace('/\s+/', ' ', trim($question)));
        $cacheKey = 'assistant_ask_v' . $this->mapCache->cacheVersion() . ':' . md5($normalizedQuestion . '|' . ($villageId ?? 0));
        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        $live = $this->buildLiveContext($question, $villageId);
        $sources = $live['sources'];

        $apiKey = trim((string) config('services.gemini.key', ''));
        $model = trim((string) config('services.gemini.model', 'gemini-3.5-flash-lite'));

        if ($apiKey !== '') {
            try {
                $response = Http::timeout(15)
                    ->withHeaders([
                        'x-goog-api-key' => $apiKey,
                    ])
                    ->post(
                        "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent",
                        [
                            'systemInstruction' => [
                                'parts' => [[
                                    'text' => $this->systemInstruction(),
                                ]],
                            ],
                            'contents' => [[
                                'parts' => [[
                                    'text' => $this->buildUserPrompt($question, $live['text']),
                                ]],
                            ]],
                            'generationConfig' => [
                                'temperature' => 0.0,
                                'maxOutputTokens' => 512,
                            ],
                        ]
                    );

                if ($response->successful()) {
                    $answerText = $this->extractResponseText($response->json());
                    if ($answerText !== '') {
                        $result = [
                            'answer' => $answerText,
                            'mode' => 'gemini_grounded',
                            'model' => $model,
                            'sources' => $sources,
                            'matched_locations' => $live['matched_locations'],
                        ];
                        Cache::put($cacheKey, $result, 300);

                        return $result;
                    }
                }
            } catch (\Throwable) {
                // Fallback ke basis pengetahuan lokal jika jaringan atau API Gemini sedang terkendala
            }
        }

        return [
            'answer' => $this->buildDeterministicFallback($question, $live),
            'mode' => 'fallback_grounded',
            'model' => 'knowledge-base-lokal',
            'sources' => $sources,
            'matched_locations' => $live['matched_locations'],
        ];
    }

    private function extractResponseText(?array $payload): string
    {
        if (! is_array($payload)) {
            return '';
        }

        $parts = data_get($payload, 'candidates.0.content.parts', []);
        $rawText = '';
        foreach ((array) $parts as $part) {
            if (is_array($part) && empty($part['thought']) && isset($part['text'])) {
                $rawText .= (string) $part['text'];
            }
        }

        if ($rawText === '') {
            $rawText = (string) data_get($payload, 'candidates.0.content.parts.0.text', '');
        }

        return trim($rawText);
    }

    private function systemInstruction(): string
    {
        return implode("\n", [
            'Anda adalah Asisten Siaga BPBD Kabupaten Sambas pada platform WebGIS JageSambas.',
            'ATURAN MUTLAK (ZERO-HALLUCINATION & GROUNDING):',
            '1. Jawab HANYA berdasarkan Dokumen Resmi BPBD & Basis Pengetahuan serta Data Live Sistem Non-PII yang diberikan di prompt ini.',
            '2. DILARANG mengarang angka, nama posko, koordinat, ambang batas, status darurat, atau data pribadi (PII) pelapor.',
            '3. Jika suatu informasi spesifik tidak ada di konteks yang diberikan, nyatakan dengan jujur bahwa data tersebut belum tersedia dan arahkan warga/petugas menghubungi Pusdalops PB BPBD Kab. Sambas (0821-4930-0028 / Radio VHF 145,100 MHz).',
            '4. Tegaskan jika relevan bahwa JageSambas adalah sistem pendukung kewaspadaan; penetapan status tanggap darurat resmi tetap menjadi kewenangan BPBD dan Bupati Sambas.',
            '5. Gunakan bahasa Indonesia yang ringkas, jelas, empatik, dan mudah dipahami warga (maksimal ~180 kata, pakai poin bila perlu).',
        ]);
    }

    private function buildUserPrompt(string $question, string $liveContextText): string
    {
        return "=== BASIS PENGETAHUAN RESMI BPBD & PANDUAN SIAGA JAGESAMBAS ===\n"
            . $this->officialKnowledgeBase()
            . "\n\n=== DATA LIVE SISTEM JAGESAMBAS (NON-PII) ===\n"
            . $liveContextText
            . "\n\n=== PERTANYAAN PENGGUNA ===\n"
            . $question;
    }

    /**
     * Kumpulkan konteks basis data non-PII secara efisien untuk lokasi relevan & ringkasan kabupaten.
     */
    public function buildLiveContext(string $question, ?int $villageId = null): array
    {
        $districts = Cache::remember('assistant_ref_districts_v1', 120, function () {
            return District::select(['id', 'name', 'population_total', 'disability_total', 'das_zone'])
                ->orderBy('name')
                ->get();
        });

        $villages = Cache::remember('assistant_ref_villages_v2', 120, function () {
            return Village::select(Village::LIST_COLUMNS)
                ->with('district:id,name,population_total,disability_total,das_zone')
                ->get();
        });

        $districtWeatherMap = $this->bmkg->resolveCurrentDistrictWeatherMap();
        $kalbarNowcast = $this->bmkg->fetchKalbarNowcast();
        $coastalTide = $this->bigTide->getCurrentSummary();
        $bwskHydrology = $this->bwsk->publicPayload();

        $upstreamHeavySummary = $this->resolveUpstreamHeavySummary($districts, $districtWeatherMap);

        // 1. Cocokkan desa (prioritaskan $villageId lalu nama desa terpanjang agar tidak tertukar)
        $matchedVillageCollection = collect();
        if ($villageId !== null) {
            $selected = $villages->firstWhere('id', $villageId)
                ?? Village::select(Village::LIST_COLUMNS)
                    ->with('district:id,name,population_total,disability_total,das_zone')
                    ->find($villageId);
            if ($selected) {
                $matchedVillageCollection->put($selected->id, $selected);
            }
        }

        $sortedVillagesByLen = $villages
            ->filter(fn (Village $v) => mb_strlen((string) $v->name) >= 4)
            ->sortByDesc(fn (Village $v) => mb_strlen((string) $v->name));

        foreach ($sortedVillagesByLen as $v) {
            if ($matchedVillageCollection->count() >= 3) {
                break;
            }
            if ($matchedVillageCollection->has($v->id)) {
                continue;
            }
            if ($this->mentionsName($question, (string) $v->name)) {
                $matchedVillageCollection->put($v->id, $v);
            }
        }

        // 2. Cocokkan kecamatan (prioritaskan nama terpanjang seperti Jawai Selatan / Sajingan Besar)
        $matchedDistrictCollection = collect();
        $sortedDistrictsByLen = $districts->sortByDesc(fn (District $d) => mb_strlen((string) $d->name));

        foreach ($sortedDistrictsByLen as $d) {
            if ($matchedDistrictCollection->count() >= 3) {
                break;
            }
            if ($this->mentionsName($question, (string) $d->name)) {
                $matchedDistrictCollection->put($d->id, $d);
            }
        }

        $matchedLocations = [];
        $matchedVillagesData = [];
        $matchedDistrictsData = [];

        foreach ($matchedVillageCollection as $v) {
            $matchedLocations[] = "Desa {$v->name} (Kec. " . ($v->district?->name ?? '-') . ')';

            $verifiedQuery = FloodReport::where('village_id', $v->id)
                ->where('status', FloodReport::STATUS_TERVERIFIKASI);
            $verifiedCount = (clone $verifiedQuery)->count();
            $maxWaterLevel = $verifiedCount > 0
                ? (clone $verifiedQuery)->latest('verified_at')->value('water_level')
                : null;

            $wArr = $districtWeatherMap[$v->district_id] ?? null;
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

            $posts = EvacuationPost::where('village_id', $v->id)
                ->where('status', '!=', 'nonaktif')
                ->get(['id', 'name', 'post_category', 'capacity', 'occupancy', 'status', 'access_mode', 'latitude', 'longitude']);

            if ($posts->isEmpty() && $v->district_id) {
                $posts = EvacuationPost::whereHas('village', fn ($q) => $q->where('district_id', $v->district_id))
                    ->where('status', '!=', 'nonaktif')
                    ->with('village:id,name')
                    ->limit(5)
                    ->get(['id', 'village_id', 'name', 'post_category', 'capacity', 'occupancy', 'status', 'access_mode', 'latitude', 'longitude']);
            }

            $matchedVillagesData[] = [
                'id' => $v->id,
                'name' => $v->name,
                'district' => $v->district?->name,
                'susceptibility_level' => $v->susceptibility_level,
                'susceptibility_score' => $v->susceptibility_score,
                'krb_bahaya_kelas' => $v->krb_bahaya_kelas,
                'krb_risiko_kelas' => $v->krb_risiko_kelas,
                'krb_kapasitas_kelas' => $v->krb_kapasitas_kelas,
                'bpbd_flood_years_count' => (int) ($v->bpbd_flood_years_count ?? 0),
                'bpbd_flood_years' => is_array($v->bpbd_flood_years_json) ? $v->bpbd_flood_years_json : [],
                'bpbd_flood_types' => $v->bpbd_flood_types,
                'elevasi_m' => $v->elevasi_m,
                'jarak_sungai_m' => $v->jarak_sungai_m,
                'is_coastal' => $v->is_coastal,
                'official_alert_status' => $v->official_alert_status,
                'weather' => $wArr,
                'verified_reports_count' => $verifiedCount,
                'system_alert' => $sysAlert,
                'guidance' => $guidance,
                'posts' => $posts->map(fn (EvacuationPost $p) => [
                    'name' => $p->name,
                    'category' => $p->post_category,
                    'village_name' => $p->relationLoaded('village') ? $p->village?->name : $v->name,
                    'capacity' => $p->capacity,
                    'access_mode' => $p->access_mode,
                    'status' => $p->status,
                    'latitude' => $p->latitude,
                    'longitude' => $p->longitude,
                ])->all(),
            ];
        }

        foreach ($matchedDistrictCollection as $d) {
            $matchedLocations[] = "Kec. {$d->name}";

            $districtVillages = $villages->where('district_id', $d->id);
            $highRiskCount = $districtVillages->where('susceptibility_level', 'tinggi')->count();
            $floodHistoryVillages = $districtVillages->where('bpbd_flood_years_count', '>', 0);
            $topHistoryVillages = $floodHistoryVillages
                ->sortByDesc('bpbd_flood_years_count')
                ->take(4)
                ->map(fn (Village $hv) => "{$hv->name} ({$hv->bpbd_flood_years_count} thn)")
                ->values()
                ->all();
            $wArr = $districtWeatherMap[$d->id] ?? null;

            $posts = EvacuationPost::whereHas('village', fn ($q) => $q->where('district_id', $d->id))
                ->where('status', '!=', 'nonaktif')
                ->with('village:id,name')
                ->get(['id', 'village_id', 'name', 'post_category', 'capacity', 'occupancy', 'status', 'access_mode', 'latitude', 'longitude']);

            $matchedDistrictsData[] = [
                'id' => $d->id,
                'name' => $d->name,
                'population_total' => $d->population_total,
                'disability_total' => $d->disability_total,
                'das_zone' => $d->das_zone,
                'village_count' => $districtVillages->count(),
                'high_risk_village_count' => $highRiskCount,
                'flood_history_village_count' => $floodHistoryVillages->count(),
                'top_history_villages' => $topHistoryVillages,
                'weather' => $wArr,
                'posts' => $posts->map(fn (EvacuationPost $p) => [
                    'name' => $p->name,
                    'category' => $p->post_category,
                    'village_name' => $p->village?->name ?? '-',
                    'capacity' => $p->capacity,
                    'access_mode' => $p->access_mode,
                    'status' => $p->status,
                    'latitude' => $p->latitude,
                    'longitude' => $p->longitude,
                ])->all(),
            ];
        }

        $matchedLocations = array_values(array_unique($matchedLocations));

        $publishedModel = Cache::remember('published_susceptibility_model_v1', 300, function () {
            return SusceptibilityModel::where('status', 'published')->latest('published_at')->first();
        });

        $totalVillages = $villages->count();
        $highRiskTotal = $villages->where('susceptibility_level', 'tinggi')->count();
        $totalActivePosts = EvacuationPost::where('status', '!=', 'nonaktif')->count();
        $totalVerifiedReports = FloodReport::where('status', FloodReport::STATUS_TERVERIFIKASI)->count();

        $latestSyncWib = collect($districtWeatherMap)->sortByDesc('fetched_at')->first()['fetched_at_wib'] ?? null;
        $staleDistrictsCount = collect($districtWeatherMap)->where('is_stale', true)->count();

        $lines = [];
        $lines[] = 'Ringkasan Kondisi Operasional Kabupaten Sambas Saat Ini (Non-PII):';
        $lines[] = "- Total desa terdata: {$totalVillages} desa ({$highRiskTotal} desa kelas kerawanan ML Tinggi).";
        $lines[] = "- Posko evakuasi aktif di sistem: {$totalActivePosts} titik (termasuk posko resmi Renkon BPBD & posko desa).";
        $lines[] = "- Laporan kejadian banjir warga terverifikasi aktif (real-time DB): {$totalVerifiedReports} laporan.";
        $lines[] = '- Sinkronisasi cuaca BMKG 3-jaman (Stamet Singkawang / api.bmkg.go.id): '
            . ($latestSyncWib ? "Terakhir disinkronkan {$latestSyncWib}" : 'Belum pernah disinkronkan')
            . ($staleDistrictsCount > 0 ? " ({$staleDistrictsCount} kec. >3 jam)." : ' (19/19 kec. baru).');
        $lines[] = '- Peringatan Dini Nowcast Kalbar (Stamet Singkawang BMKG): ' . ($kalbarNowcast['headline'] ?? 'Kondusif');
        if ($publishedModel) {
            $auc = data_get($publishedModel->metrics_json, 'auc_roc', '-');
            $f1 = data_get($publishedModel->metrics_json, 'f1_score', '-');
            $lines[] = "- Model ML terpublikasi: {$publishedModel->version} ({$publishedModel->algorithm}, ROC-AUC={$auc}, F1={$f1}).";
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
                $lines[] = "  Zona & Moda Evakuasi: {$mv['guidance']['zone_label']} — {$mv['guidance']['evacuation_mode']}";

                if (! empty($mv['posts'])) {
                    $postItems = array_map(
                        fn (array $p) => "{$p['name']} [{$p['category']}, Des. {$p['village_name']}, Kapasitas {$p['capacity']}, Akses: {$p['access_mode']}, GPS {$p['latitude']},{$p['longitude']}]",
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
                        fn (array $p) => "{$p['name']} [{$p['category']}, Desa {$p['village_name']}, Kapasitas {$p['capacity']}, Akses: {$p['access_mode']}, GPS {$p['latitude']},{$p['longitude']}]",
                        array_slice($md['posts'], 0, 6)
                    );
                    $lines[] = '  Posko di Kecamatan ini: ' . implode('; ', $postItems);
                } else {
                    $lines[] = '  Posko di Kecamatan ini: Belum ada titik posko khusus di database; hubungi Pusdalops BPBD (0821-4930-0028) atau posko terdekat.';
                }
            }
        }

        $hasCoastalMatch = collect($matchedVillagesData)->contains(fn (array $mv): bool => ! empty($mv['is_coastal']));
        $sources = $this->resolveSources($question, ! empty($matchedVillagesData) || ! empty($matchedDistrictsData), $hasCoastalMatch);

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
            'total_villages' => $totalVillages,
            'total_active_posts' => $totalActivePosts,
            'total_verified_reports' => $totalVerifiedReports,
            'sources' => $sources,
        ];
    }

    private function mentionsName(string $text, string $name): bool
    {
        $clean = rtrim(trim($name), "'");
        if ($clean === '') {
            return false;
        }
        $pattern = '/(?<![\p{L}\p{N}])' . preg_quote($clean, '/') . '\'?(?![\p{L}\p{N}])/iu';

        return (bool) preg_match($pattern, $text);
    }

    private function resolveUpstreamHeavySummary(iterable $districts, array $districtWeatherMap): ?string
    {
        $heavyUpstream = [];
        foreach ($districts as $d) {
            if (! in_array(strtolower((string) $d->name), Village::UPSTREAM_DAS_DISTRICTS, true)) {
                continue;
            }
            $w = $districtWeatherMap[$d->id] ?? null;
            if (! $w) {
                continue;
            }
            $rain = (float) ($w['rainfall_mm'] ?? 0.0);
            $cond = strtolower((string) ($w['weather_condition'] ?? ''));
            if ($rain >= 50.0 || str_contains($cond, 'lebat') || str_contains($cond, 'petir')) {
                $heavyUpstream[] = "Kec. {$d->name} ({$rain} mm)";
            }
        }

        return empty($heavyUpstream) ? null : implode(', ', $heavyUpstream);
    }

    private function resolveSources(string $question, bool $hasLocationMatch, bool $hasCoastalMatch = false): array
    {
        $q = strtolower($question);
        $sources = [
            'Renkon Banjir BPBD 2026–2028',
            'KRB Kab. Sambas 2024–2028',
        ];

        if ($hasLocationMatch || str_contains($q, 'cuaca') || str_contains($q, 'posko') || str_contains($q, 'desa') || str_contains($q, 'kecamatan')) {
            $sources[] = 'Data Live BMKG & Posko BPBD';
        }
        if ($hasCoastalMatch || preg_match('/\b(pasang|surut|rob|pesisir|ina-tide|pmkt|big)\b/i', $q)) {
            $sources[] = 'BIG SRGI Ina-Tide (Stasiun PMKT Pemangkat)';
        }
        if (str_contains($q, 'model') || str_contains($q, 'random forest') || str_contains($q, 'auc') || str_contains($q, 'fabdem') || str_contains($q, 'ml')) {
            $sources[] = 'Model ML RF-v2.0-FABDEM120m';
        }
        if (str_contains($q, 'tas siaga') || str_contains($q, 'sop') || str_contains($q, 'listrik') || str_contains($q, 'setelah') || str_contains($q, 'sebelum')) {
            $sources[] = 'Panduan Siaga BNPB';
        }
        if ($hasLocationMatch || preg_match('/\b(riwayat|historis|rekap|langganan|sering|parah|tren|2017|2018|2019|2020|2021|2022|2023|2024|2025)\b/i', $q)) {
            $sources[] = 'Rekap Kejadian Bencana BPBD 2017–2025';
        }
        if (preg_match('/\b(staklim|sifat hujan|blending|curah hujan|atas normal|bawah normal|subah|tebas|selakau|2021|2022|2023|2024|2025)\b/i', $q)) {
            $sources[] = 'BMKG Stasiun Klimatologi Kelas I Kalbar (2021–2025)';
        }
        if (preg_match('/\b(paloh|stamet|singkawang|rx1day|rx3day|3.?jam|kalibrasi|ekstrem|curah hujan|wioh|96535|2016|2019|2023|2024|2025)\b/i', $q)) {
            $sources[] = 'BMKG Stamet Kelas III Singkawang — PosMet Paloh (2016–2025)';
        }

        return array_values(array_unique($sources));
    }

    private function officialKnowledgeBase(): string
    {
        return implode("\n\n", [
            "1. KEWENANGAN, SIFAT NEAR REAL-TIME & KONTAK DARURAT:\n"
            . "- JageSambas adalah sistem pendukung informasi & kewaspadaan; penetapan status darurat resmi adalah kewenangan BPBD dan Pemerintah Kabupaten Sambas.\n"
            . "- Cakupan real-time sistem bersifat HYBRID (Near Real-Time Operational + Grounded Dokumen Resmi): laporan warga terverifikasi, status siaga resmi BPBD, & okupansi posko diperbarui seketika dari database, sedangkan cuaca BMKG (Stamet Singkawang / api.bmkg.go.id) berupa prakiraan interval 3-jaman dan sensor IoT Tinggi Muka Air (TMA) sungai per menit belum terpasang.\n"
            . '- Pusdalops PB BPBD Kabupaten Sambas: Telp/WA ' . self::PUSDALOPS_PHONE . ', Radio Komunikasi VHF ' . self::PUSDALOPS_VHF . ', alamat Jl. Pembangunan No. 82, Desa Dalam Kaum, Kec. Sambas.',

            "2. KRB KAB. SAMBAS 2024–2028 & MODEL MACHINE LEARNING (RF-v2.0-FABDEM120m):\n"
            . "- Cakupan: 19 Kecamatan dan 193 Desa resmi di Kabupaten Sambas.\n"
            . "- Model spasial Random Forest Classifier (RF-v2.0-FABDEM120m) memakai 5 prediktor: Elevasi Bare-Earth FABDEM 30m (26,3%), Curah Hujan Spasial BPBD (24,9%), Tutupan Lahan ESA WorldCover (19,3%), Kemiringan Lereng/Slope FABDEM 30m (16,8%), dan Jarak dari Sungai HydroRIVERS (12,7%).\n"
            . '- Validasi Spatial Block CV: ROC-AUC = 0,814 ± 0,034; F1 = 0,742 ± 0,030; Akurasi = 0,745 ± 0,028; 93,6% (73/78 titik Groundsource daratan) berada di zona kerawanan Tinggi; cross-check KRB 2024–2028 cocok 193/193 desa (82,4% selaras ±1 kelas).',

            "3. AMBANG BATAS CURAH HUJAN RENKON BANJIR BPBD 2026–2028 (HAL. 22):\n"
            . "- Siaga 1 / Waspada (50–100 mm): Hujan lebat, potensi genangan lokal — sampaikan peringatan ke RT/dusun, siagakan posko, periksa perahu/pompa.\n"
            . "- Siaga 2 / Siaga (101–150 mm): Hujan sangat lebat, potensi banjir meluas — aktifkan AMPD penuh, siapkan posko pengungsian, mulai evakuasi kelompok rentan.\n"
            . '- Siaga 3 / Awas (>150 mm): Hujan ekstrem, risiko banjir besar/longsor — tanggap darurat, evakuasi segera warga terdampak, aktifkan dapur umum & layanan medis.',

            "4. BANJIR KIRIMAN HULU–HILIR DAS SAMBAS (RENKON HAL. 21):\n"
            . '- Jika terjadi hujan lebat di kecamatan hulu DAS (Subah atau Sajingan Besar), sistem otomatis memicu status Waspada Potensi Banjir Kiriman untuk desa rawan sedang/tinggi di wilayah tengah–hilir (Sejangkung, Sambas, Teluk Keramat, Tebas, Sebawi, dan Sajad) meski cuaca lokal tidak sedang hujan lebat.',

            "5. KEARIFAN LOKAL PARA-PARA & AKSI MERESPON PERINGATAN DINI / AMPD (RENKON 2026–2028):\n"
            . "- Tinggi air 10–30 cm dari lantai rumah: siapkan para-para/panggung darurat dan amankan barang berharga.\n"
            . "- Tinggi air 30–60 cm (Siaga 2): tinggikan para-para/panggung darurat dan evakuasi kelompok rentan.\n"
            . '- Tinggi air >60 cm (Siaga 3 / Awas): segera tinggalkan rumah dan mengungsi ke posko evakuasi resmi.',

            "6. DATA KELOMPOK RENTAN & DISABILITAS (DISDUKCAPIL 2025 / RENKON HAL. 74):\n"
            . "- Total penduduk Kabupaten Sambas: 653.502 jiwa; total penyandang disabilitas: 772 jiwa.\n"
            . "- Sebaran tertinggi penyandang disabilitas: Kec. Sambas (136 jiwa), Kec. Tebas (94 jiwa), Kec. Galing (64 jiwa), Kec. Teluk Keramat (58 jiwa), dan Kec. Pemangkat (56 jiwa).\n"
            . '- Prioritas evakuasi AMPD: lansia, balita/anak-anak, ibu hamil/menyusui, penyandang disabilitas, serta penderita sakit kronis.',

            "7. MODA EVAKUASI BERDASARKAN KARAKTERISTIK WILAYAH (RENKON 2026–2028):\n"
            . "- Wilayah Hulu/Perbukitan (Subah, Sajingan Besar): evakuasi jalur darat ke dataran lebih tinggi memakai Truk, Pick Up, atau Motor Trail (waspada limpasan cepat & arus deras).\n"
            . "- Wilayah Bantaran Sungai Tengah–Hilir (Sambas, Tebas, Sejangkung, Teluk Keramat, Sebawi, Sajad, Galing, Tekarang, Semparuk, Salatiga): perahu lokal, perahu karet BPBD, bandong, atau speedboat sesuai kondisi jalan.\n"
            . '- Wilayah Pesisir/Muara Zona III Rob (Pemangkat, Selakau, Selakau Timur, Jawai, Jawai Selatan, Tangaran, Paloh): evakuasi darat menjauhi kawasan pantai/muara sambil memantau pasang surut air laut.',

            "8. 7 DESA FOKUS STUDI & 14 POSKO RESMI RENKON BPBD (HAL. 68–69):\n"
            . "- 7 Desa Fokus (historis terdampak 14.673 jiwa / 4.487 KK, 234 jiwa mengungsi, 2.005 rumah terendam): Tebuah Elok (Subah), Gayung Bersambut (Selakau), Sepantai & Semanga' (Sejangkung), Bukit Segoler, Batu Makjage, dan Sungai Kelambu (Tebas).\n"
            . "- 14 Titik Posko Resmi BPBD:\n"
            . "  * Pos Komando PDB: Kantor BPBD Kab. Sambas (Dalam Kaum, Kec. Sambas).\n"
            . "  * Pos Pendamping: Aula Kantor Bupati Sambas (Dalam Kaum, Kec. Sambas).\n"
            . "  * 2 Pos Pendukung (Dermaga Air): Dermaga Sejangkung (Parit Raja, Sejangkung) & Dermaga Wisata Sambas (Dalam Kaum, Sambas).\n"
            . "  * 10 Pos Lapangan: Gereja Katolik Stasi Santo Benediktus Tebuah Seraub (Tebuah Elok, Subah); GOR Sungai Kelambu & SDN 9 Sungai Kelambu (Tebas); GOR Batu Makjage & MIN 3 Sebebal (Batu Makjage, Tebas); SDN 14 Pelanjau & Rumah Adat Dayak Pelanjau (Bukit Segoler, Tebas); Kantor Desa Sepantai (Sejangkung); SDN 12 Semakuan (Semanga', Sejangkung); IP2TP Selakau (Gayung Bersambut, Selakau).",

            "9. SOP KESELAMATAN BNPB & TAS SIAGA BENCANA (72 JAM):\n"
            . "- 9 Barang Wajib Tas Siaga: dokumen penting dalam plastik kedap air (KK, KTP, akta, ijazah), uang tunai & nomor darurat, senter tahan air + peluit, powerbank + kabel + radio portabel, makanan siap saji & air minum 3 hari, pakaian ganti + jas hujan + selimut, alat kebersihan/sanitasi, kotak P3K, dan obat dasar keluarga (+ 3 kelompok khusus opsional: perlengkapan bayi/balita, obat lansia/alat bantu disabilitas, kebutuhan ibu hamil/menyusui).\n"
            . "- Saat banjir: matikan saklar MCB listrik & lepas regulator gas HANYA saat tangan dan kaki kering; jauhi kabel listrik menjuntai; air mengalir >=15 cm berisiko menyeret orang/motor.\n"
            . '- Setelah banjir: tunggu pernyataan aman aparat sebelum pulang, periksa retakan bangunan & keringkan instalasi listrik sebelum dinyalakan, waspada hewan berbisa, pakai disinfektan cegah leptospirosis, dan masak air minum hingga mendidih.',

            "10. REKAP HISTORIS BANJIR BPBD KAB. SAMBAS 2017–2025 & VALIDASI EKSTERNAL ML:\n"
            . "- Total 9 tahun tercatat 785 bencana (580 Karhutla; 69 kejadian banjir = 62 Banjir + 7 Banjir Bandang) yang merendam 62.392 rumah dan mengungsikan 965 jiwa di seluruh 19/19 kecamatan (100%) dan 124/193 desa (64,2%). (Dokumen berupa rekap tahunan, tidak memuat TMA harian).\n"
            . "- Sorotan tahunan: 2018 nihil banjir; 2021 (12.790 rumah terendam; penyebab curah hujan tinggi, air pasang laut, & banjir kiriman Bengkayang); 2023 puncak rumah terendam (26.163 rumah di 16 kec./84 desa); 2024 lonjakan frekuensi (17 banjir + 1 banjir bandang Sajingan Besar = 18 kejadian; 12.697 KK / 45.256 jiwa); 2025 (14 banjir; 18.577 KK / 64.846 jiwa, 12.400 rumah, 234 mengungsi di 11 kec./46 desa akibat hujan tinggi, banjir limpasan, & pasang surut air laut).\n"
            . "- Kecamatan paling sering terdampak: Tebas & Subah (8 tahun), Galing/Paloh/Sajad/Selakau Timur (6 tahun), Sajingan Besar/Sambas/Sejangkung/Tangaran (5 tahun).\n"
            . "- Desa paling langganan banjir: 6 tahun = Tempapan Hulu (Galing), Beringin (Sajad), Bukit Segoler (Tebas); 5 tahun = Selakau Tua (Selakau Timur), Sabung (Subah), Serindang & Tebas Sungai (Tebas), serta 6 desa di Kec. Tangaran (Merabuan, Merpati, Pancur, Semata, Simpang Empat, Tangaran).\n"
            . "- Validasi Eksternal ML: 113/124 desa (91,1%) yang pernah banjir terdeteksi di kelas ML Tinggi/Sedang (termasuk 12/13 atau 92,3% desa langganan >=5 tahun); 11 desa hulu/perbukitan (Sajingan Besar, Subah, & Temajuk Paloh) yang bernilai ML Rendah diperkuat lapisan historis BPBD ini.",

            "11. DATA RESMI CURAH HUJAN & SIFAT HUJAN BMKG STAKLIM KALBAR (2021–2025):\n"
            . "- Sumber resmi: Surat BMKG Stasiun Klimatologi Kelas I Kalbar No. e.T/KL.00.01/024/KKBR/XII/2026 tanggal 14 Desember 2026 (bertanda tangan elektronik BSrE BSSN), mencakup 3 pos hujan (2021–2025): Pos Hujan Subah (Hulu DAS, 01°12'25.1\" LU 109°33'47.8\" BT), Pos Hujan Tebas (Tengah–Hilir DAS, 01°12'04.9\" LU 109°09'59.1\" BT), dan Pos Hujan Selakau (Pesisir Selatan, 01°04'37.7\" LU 108°58'09.8\" BT).\n"
            . '- Fakta klimatologi utama: Sifat Hujan Atas Normal (AN = >115% normal BMKG) di hulu Subah selaras dengan puncak banjir Sambas — Jan 2025 ketiga zona serentak AN (Subah 714 mm, Selakau 581 mm, Tebas 463 mm); Nov–Des 2024 hulu Subah 668 mm & 510 mm AN + Selakau Des 2024 590 mm AN; serta Nov 2022–Mar 2023 Subah 5 bulan beruntun AN (635, 583, 603, 492, 528 mm) dan Tebas Mar 2023 406 mm AN.',

            "12. DATA RESMI CURAH HUJAN HARIAN & 3-JAMAN BMKG STAMET SINGKAWANG — POS METEOROLOGI PALOH (WIOH / WMO 96535, 2016–2025):\n"
            . "- Sumber resmi: Surat BMKG Stasiun Meteorologi Kelas III Singkawang No. e.B/ME.02.04/027/KSKJ/XII/2026 tanggal 14 Desember 2026 (BSrE BSSN) untuk Pos Meteorologi Paloh (kode WIOH / WMO 96535; koordinat 1,737531° LU, 109,322032° BT / 1° 44' LU, 109° 19' BT), mencakup 3.653 hari lengkap & 29.224 slot 3-jaman tanpa data kosong (rata-rata 3.086,7 mm/tahun; tahun terbasah 2025 sebesar 3.548,2 mm).\n"
            . "- Rekor ekstrem 10 tahun: Rx1day tertinggi 327,5 mm/hari (7 Des 2019; puncak 3-jam 142,0 mm), Rx3day 616,8 mm (6–8 Des 2019), serta kejadian banjir besar 26 Jan 2023 (247,2 mm), 19–21 Des 2024 (373,4 mm/3 hari), dan 19 Jan 2025 (183,8 mm).\n"
            . '- Frekuensi Renkon & kalibrasi empiris 3-jaman Village.php: tercatat 143 hari >=50 mm (109 Waspada 50–100 mm, 24 Siaga 101–150 mm, 10 Awas >150 mm); dari 5.507 slot hujan 3-jaman basah diperoleh P75 = 5,1 mm (selaras >=5,0 mm sedang) & P90 = 15,5 mm (selaras >=15,0 mm lebat yang menangkap 143/143 atau 100% hari >=50 mm).',
        ]);
    }

    /**
     * Fallback deterministik berbasis aturan & basis data saat API Gemini tidak aktif atau offline.
     */
    private function buildDeterministicFallback(string $question, array $live): string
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
                    ? implode(', ', array_map(fn ($p) => $p['name'], array_slice($mv['posts'], 0, 3)))
                    : 'belum ada posko lokal (rujuk Pos Komando BPBD Sambas)';
                $histLine = ($mv['bpbd_flood_years_count'] ?? 0) > 0
                    ? "{$mv['bpbd_flood_years_count']} tahun (" . implode(', ', $mv['bpbd_flood_years'] ?? []) . ')'
                    : 'belum tercatat pada rekap kabupaten 2017–2025';
                $parts[] = "**Desa {$mv['name']} (Kec. {$mv['district']}):** Kerawanan ML "
                    . ($mv['susceptibility_level'] ?? 'belum dianalisis')
                    . ', KRB Risiko ' . ($mv['krb_risiko_kelas'] ?? '-')
                    . ", Cuaca BMKG {$weatherStr}, Laporan Terverifikasi {$mv['verified_reports_count']}.\n"
                    . "• Status Sistem: {$mv['system_alert']['label']} — {$mv['system_alert']['reason']}\n"
                    . "• Riwayat Banjir BPBD (2017–2025): {$histLine}\n"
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

        $topicMatched = false;

        if (preg_match('/(ambang|curah hujan|hujan|waspada|siaga|awas|renkon)/i', $q)) {
            $topicMatched = true;
            $parts[] = "**Ambang Curah Hujan Resmi Renkon BPBD 2026–2028:**\n"
                . "• **50–100 mm (Siaga 1 / Waspada):** Hujan lebat, potensi genangan lokal; sampaikan peringatan & periksa kesiapan posko.\n"
                . "• **101–150 mm (Siaga 2 / Siaga):** Hujan sangat lebat, potensi banjir meluas; aktifkan posko & evakuasi kelompok rentan.\n"
                . '• **>150 mm (Siaga 3 / Awas):** Hujan ekstrem, risiko banjir besar; lakukan evakuasi segera & aktifkan layanan darurat.';
        }

        if (preg_match('/(kiriman|hulu|hilir|das|subah|sajingan|sejangkung|sambas|tebas|sebawi|sajad|teluk keramat)/i', $q)) {
            $topicMatched = true;
            $upstreamStatus = $live['upstream_heavy_summary'] !== null
                ? "Saat ini terpantau hujan lebat di **{$live['upstream_heavy_summary']}**."
                : 'Saat ini belum terdeteksi hujan lebat (>=50 mm) di hulu Subah & Sajingan Besar.';
            $parts[] = "**Banjir Kiriman Hulu–Hilir DAS Sambas:**\n"
                . "Hujan lebat di wilayah hulu (**Subah**, **Sajingan Besar**) otomatis memicu status *Waspada Potensi Banjir Kiriman* bagi desa rawan sedang/tinggi di wilayah tengah–hilir (**Sejangkung, Sambas, Teluk Keramat, Tebas, Sebawi, Sajad**). {$upstreamStatus}";
        }

        if (preg_match('/(para-para|parapara|tinggi air|cm|lutut|pinggang|dada|semata kaki|ampd)/i', $q)) {
            $topicMatched = true;
            $parts[] = "**Aturan Para-Para & AMPD Lokal (Renkon BPBD):**\n"
                . "• **10–30 cm dari lantai:** Siapkan para-para/panggung darurat.\n"
                . "• **30–60 cm (Siaga 2):** Tinggikan para-para & mulai evakuasi kelompok rentan.\n"
                . '• **>60 cm (Siaga 3 / Awas):** Tinggalkan rumah dan mengungsi ke posko evakuasi resmi.';
        }

        if (preg_match('/(disabilitas|rentan|lansia|balita|hamil|penduduk|disdukcapil)/i', $q)) {
            $topicMatched = true;
            $parts[] = "**Kelompok Rentan & Disabilitas (Disdukcapil 2025 / Renkon):**\n"
                . "Dari total **653.502 jiwa** penduduk Kab. Sambas, tercatat **772 penyandang disabilitas** (terbanyak di Kec. Sambas 136, Tebas 94, Galing 64, Teluk Keramat 58, Pemangkat 56). Lansia, balita, ibu hamil/menyusui, & disabilitas diprioritaskan evakuasi lebih awal sejak status Siaga.";
        }

        if (preg_match('/(posko|evakuasi|dermaga|moda|perahu|truk|tenda)/i', $q)) {
            $topicMatched = true;
            $parts[] = "**Posko Resmi & Moda Evakuasi Renkon BPBD (14 Titik GPS):**\n"
                . "• **Pos Komando & Pendamping:** Kantor BPBD Kab. Sambas & Aula Kantor Bupati Sambas.\n"
                . "• **2 Dermaga Air:** Dermaga Sejangkung & Dermaga Wisata Sambas.\n"
                . "• **10 Pos Lapangan:** tersebar di 7 desa fokus (Tebuah Elok, Sungai Kelambu, Batu Makjage, Bukit Segoler, Sepantai, Semanga', Gayung Bersambut).\n"
                . '• **Moda:** Truk/Pick Up/Trail (Hulu), Perahu Lokal/Karet/Speedboat (Bantaran Sungai), Evakuasi Darat menjauhi pantai/muara (Pesisir/Rob).';
        }

        if (preg_match('/(tas siaga|sop|listrik|gas|setelah|sebelum|pulang|sanitasi|leptospirosis|bnpb)/i', $q)) {
            $topicMatched = true;
            $parts[] = "**Panduan Keselamatan & Tas Siaga BNPB:**\n"
                . "• Siapkan **9 barang wajib** Tas Siaga (dokumen kedap air, uang tunai, senter/peluit, powerbank/radio, makanan & air 3 hari, pakaian/jas hujan, sanitasi, P3K, obat dasar).\n"
                . '• Saat air naik: matikan MCB & gas hanya dengan tangan/kaki kering, jauhi arus ≥15 cm & kabel listrik. Pasca banjir: tunggu status aman, keringkan instalasi listrik, pakai disinfektan, dan masak air minum.';
        }

        if (preg_match('/(model|random forest|auc|f1|fabdem|krb|akurasi|fitur|predictor)/i', $q)) {
            $topicMatched = true;
            $parts[] = "**Model Machine Learning JageSambas (RF-v2.0-FABDEM120m):**\n"
                . "• **Evaluasi 5-Fold Spatial Block CV:** ROC-AUC **0,814**, F1 **0,742**, Akurasi **0,745**, serta **93,6%** (73/78) titik banjir Groundsource berada di zona Tinggi.\n"
                . "• **Validasi Eksternal BPBD (2017–2025):** **91,1%** (**113/124** desa pernah banjir) terdeteksi ML Tinggi/Sedang (**92,3%** pada desa langganan >=5 tahun); **11** desa hulu/perbukitan bertipe banjir bandang/kiriman diperkuat rekap historis BPBD.\n"
                . '• **5 Prediktor Utama:** Elevasi Bare-Earth FABDEM 30m (26,3%), Curah Hujan BPBD (24,9%), Tutupan Lahan WorldCover (19,3%), Slope (16,8%), Jarak Sungai HydroRIVERS (12,7%).';
        }

        if (preg_match('/\b(riwayat|historis|rekap|langganan|sering|parah|tren|2017|2018|2019|2020|2021|2022|2023|2024|2025)\b/i', $q)) {
            $topicMatched = true;
            $parts[] = "**Rekap Historis Banjir BPBD Kab. Sambas (2017–2025):**\n"
                . "• **Skala 9 Tahun:** **69 kejadian** (**62** Banjir + **7** Banjir Bandang) di **19/19 kecamatan** & **124/193 desa** (`64,2%`), merendam **62.392 rumah** (puncak 2023: **26.163 rumah**) dan mengungsikan **965 jiwa**. Tahun **2025** mencatat **64.846 jiwa / 18.577 KK** terdampak di 46 desa akibat curah hujan tinggi, banjir limpasan, & pasang surut air laut.\n"
                . "• **Kecamatan & Desa Langganan:** **Tebas** & **Subah** (8 tahun), **Galing/Paloh/Sajad/Selakau Timur** (6 tahun); desa tersering **Tempapan Hulu**, **Beringin**, & **Bukit Segoler** (6 tahun), serta **Selakau Tua**, **Sabung**, **Serindang**, **Tebas Sungai**, & 6 desa **Tangaran** (5 tahun).\n"
                . '• **Validasi Model ML:** **113/124 desa (`91,1%`)** terdeteksi ML Tinggi/Sedang; rekap ini melengkapi **11 desa hulu** (*Sajingan Besar, Subah, Temajuk*) dan tidak memuat log TMA harian.';
        }

        if (preg_match('/\b(staklim|sifat hujan|blending|atas normal|bawah normal)\b/i', $q)) {
            $topicMatched = true;
            $parts[] = "**Data Resmi Curah Hujan & Sifat Hujan BMKG Staklim Kalbar (2021–2025):**\n"
                . "• **Sumber Resmi:** Surat Staklim Kelas I Kalbar No. `e.T/KL.00.01/024/KKBR/XII/2026` (14 Des 2026) untuk **Subah (Hulu)**, **Tebas (Tengah–Hilir)**, & **Selakau (Pesisir Selatan)**.\n"
                . "• **Temuan Kunci Puncak Banjir:** Pada **Jan 2025**, ketiganya serentak berstatus **Atas Normal (AN)** — **Subah 714 mm**, **Selakau 581 mm**, dan **Tebas 463 mm**; periode puncak **2023** juga didahului hulu Subah **5 bulan berturut-turut AN** (**Nov 2022–Mar 2023: 635, 583, 603, 492, 528 mm**).";
        }

        if (preg_match('/\b(paloh|rx1day|rx3day|3.?jam|kalibrasi|ekstrem|wioh|96535)\b/i', $q)) {
            $topicMatched = true;
            $parts[] = "**Data Resmi BMKG Stamet Singkawang — PosMet Paloh (WIOH / WMO 96535, 2016–2025):**\n"
                . "• **Sumber & Stasiun Resmi:** Surat `e.B/ME.02.04/027/KSKJ/XII/2026` (14 Des 2026) dari Pos Meteorologi Paloh (**WIOH / WMO 96535**, koordinat **1,737531° LU, 109,322032° BT** / **1° 44' LU, 109° 19' BT**), mencakup **3.653 hari** & **29.224 slot 3-jaman** (0 data kosong; rata-rata **3.086,7 mm/thn**; tahun terbasah **2025: 3.548,2 mm**).\n"
                . "• **Rekor Ekstrem 10 Tahun:** **Rx1day 327,5 mm/hari** (**7 Des 2019**), **Rx3day 616,8 mm** (**6–8 Des 2019**), serta **143 hari >=50 mm** (**109** Waspada, **24** Siaga, **10** Awas >150 mm).\n"
                . '• **Kalibrasi Empiris 3-Jaman (`Village.php`):** Persentil **P75 = 5,1 mm** (selaras sedang >=5,0 mm) dan **P90 = 15,5 mm** (selaras lebat >=15,0 mm; menangkap **143/143 = 100%** hari hujan >=50 mm).';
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

        if (! $topicMatched && empty($parts)) {
            $syncTxt = $live['latest_bmkg_sync_wib'] ?: 'belum disinkronkan';
            $parts[] = "**Ringkasan Informasi Resmi JageSambas:**\n"
                . "• Sistem memantau **{$live['total_villages']} desa**, **{$live['total_active_posts']} posko evakuasi aktif**, dan **{$live['total_verified_reports']} laporan terverifikasi** (update cuaca BMKG: {$syncTxt}).\n"
                . "• Ambang hujan Renkon BPBD: **50–100 mm** (Waspada), **101–150 mm** (Siaga), **>150 mm** (Awas); aturan Para-Para: >60 cm segera mengungsi.\n"
                . '• Sebutkan nama desa/kecamatan di Sambas atau topik spesifik (ambang hujan, banjir kiriman, posko, disabilitas, SOP/Tas Siaga) untuk detail lebih tepat.';
        }

        $parts[] = '_Catatan: Status darurat resmi ditetapkan BPBD Kab. Sambas · Pusdalops: '
            . self::PUSDALOPS_PHONE . ' (Radio VHF ' . self::PUSDALOPS_VHF . ')._';

        return implode("\n\n", $parts);
    }
}
