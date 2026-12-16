<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\EvacuationPost;
use App\Models\FloodReport;
use App\Models\User;
use App\Models\Village;
use App\Models\WeatherObservation;
use App\Notifications\FloodReportStatusChangedNotification;
use App\Notifications\OperatorFieldActionNotification;
use App\Services\BigTideService;
use App\Services\BmkgWeatherService;
use App\Services\BpbdEventArchiveService;
use App\Services\LstmFloodForecastService;
use App\Services\MapCacheService;
use App\Services\SpatialVillageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VillageOperatorController extends Controller
{
    public function __construct(
        private readonly MapCacheService $mapCache,
        private readonly BmkgWeatherService $bmkg,
        private readonly BigTideService $bigTide,
        private ?LstmFloodForecastService $lstm = null,
        private ?BpbdEventArchiveService $bpbdArchive = null,
    ) {
        $this->lstm ??= app(LstmFloodForecastService::class);
        $this->bpbdArchive ??= app(BpbdEventArchiveService::class);
    }

    public function dashboard(Request $request): View
    {
        $village = $this->operatorVillage($request);

        // Query 1: Ringkasan status laporan (GROUP BY status)
        $statusCounts = FloodReport::where('village_id', $village->id)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $counts = [
            'menunggu' => (int) ($statusCounts[FloodReport::STATUS_MENUNGGU] ?? 0),
            'ditinjau' => (int) ($statusCounts[FloodReport::STATUS_DITINJAU] ?? 0),
            'terverifikasi' => (int) ($statusCounts[FloodReport::STATUS_TERVERIFIKASI] ?? 0),
            'posko_aktif' => EvacuationPost::where('village_id', $village->id)->where('status', 'aktif')->count(),
            'posko_kecamatan' => EvacuationPost::where('status', 'aktif')
                ->whereHas('village', fn ($q) => $q->where('district_id', $village->district_id))
                ->count(),
        ];

        $recentReports = FloodReport::where('village_id', $village->id)
            ->with('reporter')
            ->latest()
            ->limit(10)
            ->get();

        // Query 2: Tren harian 7 hari terakhir (GROUP BY DATE(created_at), kompatibel SQLite & PostgreSQL)
        $startDay = now()->subDays(6)->startOfDay();
        $dailyRaw = FloodReport::where('village_id', $village->id)
            ->where('created_at', '>=', $startDay)
            ->selectRaw('DATE(created_at) as report_date, COUNT(*) as aggregate')
            ->groupByRaw('DATE(created_at)')
            ->pluck('aggregate', 'report_date');

        $dailyCounts = [];
        foreach ($dailyRaw as $dateKey => $agg) {
            $dailyCounts[substr((string) $dateKey, 0, 10)] = (int) $agg;
        }

        $trendLabels = [];
        $trendCounts = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i);
            $trendLabels[] = $date->translatedFormat('d M');
            $trendCounts[] = $dailyCounts[$date->toDateString()] ?? 0;
        }

        // Query 3: Distribusi ketinggian air (GROUP BY water_level)
        $waterRaw = FloodReport::where('village_id', $village->id)
            ->selectRaw('water_level, COUNT(*) as aggregate')
            ->groupBy('water_level')
            ->pluck('aggregate', 'water_level');

        $waterLabels = [];
        $waterCounts = [];
        foreach (FloodReport::waterLevelLabels() as $key => $lbl) {
            $waterLabels[] = explode(' (', $lbl)[0];
            $waterCounts[] = (int) ($waterRaw[$key] ?? 0);
        }

        $rasterBounds = \App\Services\SpatialVillageService::rasterBounds();
        $publishedModel = $this->mapCache->getPublishedModel();

        // Ramalan cuaca real-time BMKG khusus desa tugas operator
        $districtWeatherMap = $this->bmkg->resolveCurrentDistrictWeatherMap();
        $villageWeatherMap = $this->mapCache->getLatestWeatherByVillage();
        $weatherMeta = $districtWeatherMap[$village->district_id] ?? ($villageWeatherMap[$village->id] ?? null);
        $realtimeForecast = $this->bmkg->getRealtimeVillageForecast($village);

        if (! empty($realtimeForecast['is_live']) && ! empty($realtimeForecast['current'])) {
            $cur = $realtimeForecast['current'];
            $village->setRelation('latestWeather', new WeatherObservation([
                'weather_condition' => $cur['weather_condition'],
                'rainfall_mm' => $cur['rainfall_mm'],
                'temperature_c' => $cur['temperature_c'],
                'humidity_pct' => $cur['humidity_pct'],
                'source' => $realtimeForecast['source'],
            ]));
            $weatherMeta = [
                'weather_condition' => $cur['weather_condition'],
                'rainfall_mm' => $cur['rainfall_mm'],
                'temperature_c' => $cur['temperature_c'],
                'humidity_pct' => $cur['humidity_pct'],
                'forecast_time_wib' => $cur['forecast_time_wib'],
                'fetched_at_wib' => $realtimeForecast['fetched_at_wib'],
                'source' => $realtimeForecast['source'],
                'is_stale' => false,
            ];
        } else {
            $wArr = $villageWeatherMap[$village->id] ?? ($districtWeatherMap[$village->district_id] ?? null);
            $village->setRelation('latestWeather', $wArr ? new WeatherObservation($wArr) : null);
        }

        $kalbarNowcast = $this->bmkg->fetchKalbarNowcast();
        $coastalTide = $village->is_coastal ? $this->bigTide->getCurrentSummary() : null;
        $lstmForecast = $this->lstm->publicSummary();
        $villageDepthProfile = $this->bpbdArchive->villageProfileByAdm4($village->code_adm4);

        return view('desa.dashboard', compact(
            'village',
            'counts',
            'recentReports',
            'trendLabels',
            'trendCounts',
            'waterLabels',
            'waterCounts',
            'rasterBounds',
            'publishedModel',
            'realtimeForecast',
            'weatherMeta',
            'kalbarNowcast',
            'coastalTide',
            'lstmForecast',
            'villageDepthProfile'
        ));
    }

    /**
     * Endpoint polling ringan untuk notifikasi laporan baru masuk khusus desa tugas operator.
     */
    public function pendingAlerts(Request $request): JsonResponse
    {
        $village = $this->operatorVillage($request);

        $pendingQuery = FloodReport::where('village_id', $village->id)
            ->where('status', FloodReport::STATUS_MENUNGGU);

        $pendingCount = (clone $pendingQuery)->count();
        $latestPending = (clone $pendingQuery)
            ->with('reporter:id,name')
            ->latest('id')
            ->first();

        $unreadNotifications = $request->user()->unreadNotifications()->count();

        return response()->json([
            'village_id' => $village->id,
            'village_name' => $village->name,
            'pending_count' => $pendingCount,
            'unread_notifications' => $unreadNotifications,
            'latest_pending' => $latestPending ? [
                'id' => $latestPending->id,
                'report_code' => $latestPending->report_code,
                'water_level_label' => $latestPending->waterLevelLabel(),
                'reporter_name' => $latestPending->reporter?->name ?? 'Warga Sambas',
                'created_at_wib' => $latestPending->created_at?->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB',
                'verify_url' => route('desa.verifikasi', ['report_id' => $latestPending->id]),
            ] : null,
        ]);
    }

    public function verifikasiIndex(Request $request): View
    {
        $village = $this->operatorVillage($request);

        $statusCounts = FloodReport::where('village_id', $village->id)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $reports = FloodReport::with('reporter')
            ->where('village_id', $village->id)
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $selectedReport = $request->filled('report_id')
            ? ($reports->getCollection()->firstWhere('id', $request->integer('report_id'))
                ?? FloodReport::with('reporter')->where('village_id', $village->id)->find($request->integer('report_id')))
            : $reports->first();

        return view('desa.verifikasi', [
            'village' => $village,
            'reports' => $reports,
            'selectedReport' => $selectedReport,
            'statusLabels' => FloodReport::statusLabels(),
            'waterLevels' => FloodReport::waterLevelLabels(),
            'depthReferences' => FloodReport::depthReferences(),
            'totalAllReports' => (int) $statusCounts->sum(),
            'statusCounts' => $statusCounts,
        ]);
    }

    public function verifikasiUpdate(Request $request, FloodReport $floodReport): RedirectResponse
    {
        $village = $this->operatorVillage($request);

        if (! Gate::forUser($request->user())->allows('verify', $floodReport)) {
            abort(403, 'Operator Desa tidak diizinkan mengubah laporan desa lain.');
        }

        $data = $request->validate([
            'status' => ['required', 'in:' . implode(',', array_keys(FloodReport::statusLabels()))],
            'verifier_note' => ['nullable', 'string', 'max:1000'],
            'verified_depth_cm' => ['nullable', 'integer', 'min:0', 'max:500'],
            'depth_reference' => ['nullable', 'in:' . implode(',', array_keys(FloodReport::depthReferences()))],
        ]);

        $previousStatus = $floodReport->status;
        $newStatus = $data['status'];
        $depthCm = isset($data['verified_depth_cm']) && $data['verified_depth_cm'] !== ''
            ? (int) $data['verified_depth_cm']
            : null;
        $depthRef = ! empty($data['depth_reference']) ? (string) $data['depth_reference'] : null;

        DB::transaction(function () use ($request, $floodReport, $village, $data, $newStatus, $depthCm, $depthRef): void {
            $payload = [
                'status' => $newStatus,
                'verifier_note' => $data['verifier_note'] ?? null,
                'verified_by' => $request->user()->id,
            ];

            if ($request->has('verified_depth_cm')) {
                $payload['verified_depth_cm'] = $depthCm;
            }
            if ($request->has('depth_reference')) {
                $payload['depth_reference'] = $depthRef;
            }

            if ($newStatus === FloodReport::STATUS_TERVERIFIKASI) {
                $payload['verified_at'] = $floodReport->verified_at ?? now();
                $payload['resolved_at'] = null;
                $payload['resolved_by'] = null;
            } elseif ($newStatus === FloodReport::STATUS_DITOLAK) {
                $payload['verified_at'] = now();
            } elseif ($newStatus === FloodReport::STATUS_SELESAI) {
                $payload['verified_at'] = $floodReport->verified_at ?? now();
                $payload['resolved_at'] = now();
                $payload['resolved_by'] = $request->user()->id;
            }

            $floodReport->update($payload);

            AuditLog::record(
                $request->user()->id,
                'verify_report',
                "Mengubah status laporan {$floodReport->report_code} menjadi {$newStatus}",
                $floodReport,
                [
                    'village_id' => $village->id,
                    'status' => $newStatus,
                    'verified_depth_cm' => $floodReport->verified_depth_cm,
                    'depth_reference' => $floodReport->depth_reference,
                ]
            );
        });

        $this->mapCache->flushPublicMapCache();

        $floodReport->load('reporter');
        if ($floodReport->reporter && $previousStatus !== $newStatus) {
            $floodReport->reporter->notify(new FloodReportStatusChangedNotification($floodReport, $previousStatus, $newStatus));
        }

        if ($previousStatus !== $newStatus && $newStatus === FloodReport::STATUS_TERVERIFIKASI) {
            $bpbdAdmins = User::where('role', User::ROLE_ADMIN_BPBD)
                ->where('is_active', true)
                ->get();

            if ($bpbdAdmins->isNotEmpty()) {
                Notification::send($bpbdAdmins, new FloodReportStatusChangedNotification($floodReport, $previousStatus, $newStatus));
            }
        }

        FloodReport::flushPublicCaches($village->id);

        return redirect()
            ->route('desa.verifikasi')
            ->with('success', "Status laporan {$floodReport->report_code} berhasil diperbarui.");
    }

    /**
     * Kirim notifikasi tindakan lapangan oleh Operator Desa terkait laporan warga.
     */
    public function sendActionNotification(Request $request, FloodReport $floodReport): RedirectResponse
    {
        $village = $this->operatorVillage($request);

        if (! Gate::forUser($request->user())->allows('verify', $floodReport)) {
            abort(403, 'Operator Desa hanya boleh mengirim notifikasi tindakan untuk laporan di wilayah tugasnya.');
        }

        $validated = $request->validate([
            'action_title' => ['required', 'string', 'min:4', 'max:120'],
            'action_note' => ['required', 'string', 'min:5', 'max:600'],
            'escalate_bpbd' => ['nullable', 'boolean'],
        ]);

        $escalate = (bool) ($validated['escalate_bpbd'] ?? false);
        $actionTitle = trim($validated['action_title']);
        $actionNote = trim($validated['action_note']);

        $floodReport->loadMissing(['reporter', 'village.district']);
        $notification = new OperatorFieldActionNotification(
            report: $floodReport,
            actionTitle: $actionTitle,
            actionNote: $actionNote,
            operatorName: $request->user()->name,
            escalatedToBpbd: $escalate,
        );

        $notifiedCount = 0;
        if ($floodReport->reporter && $floodReport->reporter->is_active) {
            $floodReport->reporter->notify($notification);
            $notifiedCount++;
        }

        if ($escalate) {
            $bpbdAdmins = User::where('role', User::ROLE_ADMIN_BPBD)
                ->where('is_active', true)
                ->get();
            if ($bpbdAdmins->isNotEmpty()) {
                Notification::send($bpbdAdmins, $notification);
                $notifiedCount += $bpbdAdmins->count();
            }
        }

        AuditLog::record(
            $request->user()->id,
            'operator_action_notification',
            "Operator Desa {$village->name} mengirim notifikasi tindakan [{$actionTitle}] untuk {$floodReport->report_code}" . ($escalate ? ' (+ eskalasi BPBD)' : ''),
            $floodReport,
            [
                'action_title' => $actionTitle,
                'escalated_to_bpbd' => $escalate,
                'notified_count' => $notifiedCount,
            ]
        );

        return back()->with(
            'success',
            "Notifikasi tindakan \"{$actionTitle}\" untuk {$floodReport->report_code} terkirim ke pelapor" . ($escalate ? ' & Admin BPBD.' : '.')
        );
    }

    public function poskoIndex(Request $request): View
    {
        $village = $this->operatorVillage($request);
        $posts = EvacuationPost::where('village_id', $village->id)->latest()->get();

        $districtPosts = EvacuationPost::with('village.district')
            ->where('status', '!=', 'nonaktif')
            ->where('village_id', '!=', $village->id)
            ->whereHas('village', fn ($q) => $q->where('district_id', $village->district_id))
            ->orderByRaw('CASE WHEN source_note IS NOT NULL THEN 0 ELSE 1 END')
            ->orderBy('name')
            ->get();

        $kabupatenPostsCount = EvacuationPost::where('status', '!=', 'nonaktif')->count();

        return view('desa.posko', compact('village', 'posts', 'districtPosts', 'kabupatenPostsCount'));
    }

    public function poskoStore(Request $request): RedirectResponse
    {
        abort(403, 'Penambahan titik posko evakuasi hanya dapat dilakukan oleh Admin BPBD Kabupaten Sambas.');
    }

    public function poskoUpdate(Request $request, EvacuationPost $evacuationPost): RedirectResponse
    {
        $village = $this->operatorVillage($request);

        if (! Gate::forUser($request->user())->allows('manage', $evacuationPost)) {
            abort(403, 'Operator Desa tidak diizinkan mengubah posko desa lain.');
        }

        $data = $this->validatePosko($request, isUpdate: true);

        $evacuationPost->update([
            'name' => $data['name'] ?? $evacuationPost->name,
            'address' => array_key_exists('address', $data) ? $data['address'] : $evacuationPost->address,
            'phone' => array_key_exists('phone', $data) ? $data['phone'] : $evacuationPost->phone,
            'latitude' => $data['latitude'] ?? $evacuationPost->latitude,
            'longitude' => $data['longitude'] ?? $evacuationPost->longitude,
            'capacity' => $data['capacity'],
            'occupancy' => $data['occupancy'],
            'status' => $data['status'],
            'facilities_json' => $request->has('facilities')
                ? $this->parseFacilities($request->input('facilities'))
                : $evacuationPost->facilities_json,
            'updated_by' => $request->user()->id,
        ]);

        AuditLog::record(
            $request->user()->id,
            'update_evacuation_post',
            "Memperbarui posko evakuasi {$evacuationPost->name} di {$village->name}",
            $evacuationPost
        );

        $this->mapCache->flushPublicMapCache();
        FloodReport::flushPublicCaches($village->id);

        return redirect()->route('desa.posko')->with('success', "Posko {$evacuationPost->name} berhasil diperbarui.");
    }

    public function poskoDestroy(Request $request, EvacuationPost $evacuationPost): RedirectResponse
    {
        $village = $this->operatorVillage($request);

        if (! Gate::forUser($request->user())->allows('manage', $evacuationPost)) {
            abort(403, 'Operator Desa tidak diizinkan menghapus posko desa lain.');
        }

        $name = $evacuationPost->name;
        $postId = $evacuationPost->id;
        $evacuationPost->delete();

        AuditLog::record(
            $request->user()->id,
            'delete_evacuation_post',
            "Menghapus posko evakuasi {$name} (ID: {$postId}) di {$village->name}",
            null,
            ['evacuation_post_id' => $postId, 'village_id' => $village->id]
        );

        $this->mapCache->flushPublicMapCache();

        return redirect()->route('desa.posko')->with('success', "Posko {$name} berhasil dihapus.");
    }

    /**
     * Halaman Rekapitulasi & Cetak Kop Desa untuk Operator Desa
     */
    public function rekapIndex(Request $request): View
    {
        $village = $this->operatorVillage($request);

        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $status = $request->input('status');

        $baseQuery = FloodReport::where('village_id', $village->id)
            ->when($startDate, fn ($q) => $q->whereDate('created_at', '>=', $startDate))
            ->when($endDate, fn ($q) => $q->whereDate('created_at', '<=', $endDate))
            ->when($status, fn ($q) => $q->where('status', $status));

        // Hitung agregat sebelum paginasi agar kartu ringkasan tetap akurat untuk seluruh periode
        $totalReports = (clone $baseQuery)->count();
        $verifiedReports = (clone $baseQuery)->where('status', FloodReport::STATUS_TERVERIFIKASI)->count();

        $topWaterKey = (clone $baseQuery)
            ->selectRaw('water_level, COUNT(*) as aggregate')
            ->groupBy('water_level')
            ->orderByDesc('aggregate')
            ->value('water_level');

        $mostFrequentWaterLevel = $topWaterKey
            ? (FloodReport::waterLevelLabels()[$topWaterKey] ?? $topWaterKey)
            : 'Belum Ada';

        $reports = (clone $baseQuery)
            ->with(['reporter', 'village.district'])
            ->latest('created_at')
            ->paginate(25)
            ->withQueryString();

        return view('desa.rekap', [
            'village' => $village,
            'reports' => $reports,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'selectedStatus' => $status,
            'totalReports' => $totalReports,
            'verifiedReports' => $verifiedReports,
            'mostFrequentWaterLevel' => $mostFrequentWaterLevel,
            'statusLabels' => FloodReport::statusLabels(),
            'waterLevels' => FloodReport::waterLevelLabels(),
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $village = $this->operatorVillage($request);
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $status = $request->input('status');

        $query = FloodReport::with(['reporter', 'verifier'])
            ->where('village_id', $village->id)
            ->when($startDate, fn ($q) => $q->whereDate('created_at', '>=', $startDate))
            ->when($endDate, fn ($q) => $q->whereDate('created_at', '<=', $endDate))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->orderBy('id');

        $safeVillage = preg_replace('/[^a-z0-9\-_]+/i', '_', strtolower($village->name));
        $filename = "rekap_desa_{$safeVillage}.csv";

        return response()->streamDownload(function () use ($query): void {
            $handle = fopen('php://output', 'w');
            // Instruksi pemisah kolom untuk Microsoft Excel (kompatibel regional Indonesia & Inggris)
            fwrite($handle, "sep=;\r\n");

            fputcsv($handle, [
                'Kode Laporan',
                'Waktu Lapor (WIB)',
                'Pelapor',
                'Dusun',
                'RT/RW',
                'Tinggi Air',
                'Estimasi Kedalaman (cm)',
                'Patokan Ukur',
                'Status',
                'Latitude',
                'Longitude',
                'Deskripsi',
                'Catatan Petugas',
            ], ';', '"', '\\', "\r\n");

            $query->chunk(200, function ($rows) use ($handle): void {
                foreach ($rows as $r) {
                    $reportedWib = $r->created_at
                        ? $r->created_at->copy()->timezone('Asia/Jakarta')->format('Y-m-d H:i:s') . ' WIB'
                        : '';

                    fputcsv($handle, [
                        $this->sanitizeCsvCell($r->report_code),
                        $this->sanitizeCsvCell($reportedWib),
                        $this->sanitizeCsvCell($r->reporter?->name ?? 'Warga Sambas'),
                        $this->sanitizeCsvCell($r->ai_extracted_json['dusun'] ?? 'Tidak dicantumkan'),
                        $this->sanitizeCsvCell($r->ai_extracted_json['rt_rw'] ?? 'Tidak dicantumkan'),
                        $this->sanitizeCsvCell($r->waterLevelLabel()),
                        $this->sanitizeCsvCell($r->verified_depth_cm !== null ? (string) $r->verified_depth_cm : '-'),
                        $this->sanitizeCsvCell($r->depthReferenceLabel() ?: '-'),
                        $this->sanitizeCsvCell($r->statusLabel()),
                        $this->sanitizeCsvCell(number_format((float) $r->latitude, 6, '.', '')),
                        $this->sanitizeCsvCell(number_format((float) $r->longitude, 6, '.', '')),
                        $this->sanitizeCsvCell($r->description),
                        $this->sanitizeCsvCell($r->verifier_note ?: 'Tidak ada'),
                    ], ';', '"', '\\', "\r\n");
                }
            });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function updatePreparedness(Request $request): RedirectResponse
    {
        $village = $this->operatorVillage($request);

        $validated = $request->validate([
            'road_access_status' => ['required', 'in:' . implode(',', array_keys(Village::roadAccessStatuses()))],
            'road_access_note' => ['nullable', 'string', 'max:300'],
            'vulnerable_elderly_count' => ['nullable', 'integer', 'min:0', 'max:50000'],
            'vulnerable_toddlers_count' => ['nullable', 'integer', 'min:0', 'max:50000'],
            'vulnerable_pregnant_count' => ['nullable', 'integer', 'min:0', 'max:50000'],
            'vulnerable_disabled_count' => ['nullable', 'integer', 'min:0', 'max:50000'],
            'vulnerable_notes' => ['nullable', 'string', 'max:400'],
        ]);

        $now = now();
        $village->update([
            'road_access_status' => $validated['road_access_status'],
            'road_access_note' => filled($validated['road_access_note'] ?? null) ? trim((string) $validated['road_access_note']) : null,
            'road_access_updated_at' => $now,
            'vulnerable_elderly_count' => (int) ($validated['vulnerable_elderly_count'] ?? 0),
            'vulnerable_toddlers_count' => (int) ($validated['vulnerable_toddlers_count'] ?? 0),
            'vulnerable_pregnant_count' => (int) ($validated['vulnerable_pregnant_count'] ?? 0),
            'vulnerable_disabled_count' => (int) ($validated['vulnerable_disabled_count'] ?? 0),
            'vulnerable_notes' => filled($validated['vulnerable_notes'] ?? null) ? trim((string) $validated['vulnerable_notes']) : null,
            'vulnerable_updated_at' => $now,
        ]);

        AuditLog::record(
            $request->user()->id,
            'update_village_preparedness',
            "Operator Desa memperbarui akses jalan ({$village->roadAccessLabel()}) & profil kelompok rentan Desa {$village->name}",
            $village,
            [
                'road_access_status' => $village->road_access_status,
                'vulnerable_total' => $village->totalVulnerableCount(),
            ]
        );

        $this->mapCache->flushPublicMapCache();
        FloodReport::flushPublicCaches($village->id);

        return redirect()
            ->route('desa.dashboard')
            ->with('success', "Data kesiapsiagaan & akses jalan Desa {$village->name} berhasil diperbarui.");
    }

    private function operatorVillage(Request $request): Village
    {
        $village = $request->user()->village;
        if (! $village) {
            abort(403, 'Akun Operator Desa belum dikaitkan dengan desa tugas.');
        }

        return $village->load('district');
    }

    private function validatePosko(Request $request, bool $isUpdate = false): array
    {
        $coordRules = SpatialVillageService::coordinateRules();
        $nameRule = ['required', 'string', 'max:150'];

        if ($isUpdate) {
            array_unshift($nameRule, 'sometimes');
            if (isset($coordRules['latitude']) && is_array($coordRules['latitude'])) {
                array_unshift($coordRules['latitude'], 'sometimes');
            }
            if (isset($coordRules['longitude']) && is_array($coordRules['longitude'])) {
                array_unshift($coordRules['longitude'], 'sometimes');
            }
        }

        return $request->validate(array_merge([
            'name' => $nameRule,
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'capacity' => ['required', 'integer', 'min:1'],
            'occupancy' => ['required', 'integer', 'min:0', 'lte:capacity'],
            'status' => ['required', 'in:aktif,penuh,nonaktif'],
            'facilities' => ['nullable'],
        ], $coordRules), [
            'latitude.between' => 'Koordinat lintang posko harus berada di wilayah Kabupaten Sambas.',
            'longitude.between' => 'Koordinat bujur posko harus berada di wilayah Kabupaten Sambas.',
            'occupancy.lte' => 'Jumlah pengungsi terisi tidak boleh melebihi kapasitas posko.',
        ]);
    }

    private function parseFacilities(mixed $raw): array
    {
        if (is_array($raw)) {
            return array_values(array_filter(array_map(fn ($v) => trim((string) $v), $raw), fn ($v) => $v !== ''));
        }

        if (is_string($raw)) {
            return array_values(array_filter(array_map('trim', explode(',', $raw)), fn ($v) => $v !== ''));
        }

        return [];
    }

    private function sanitizeCsvCell(?string $value): string
    {
        $str = trim(preg_replace('/\s*\R\s*/u', ' ', (string) ($value ?? '')) ?? '');
        $str = str_replace(['–', '—', '“', '”', '’', '‘'], ['-', '-', '"', '"', "'", "'"], $str);
        if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $str;
        }

        return $str;
    }
}
