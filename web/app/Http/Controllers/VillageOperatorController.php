<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ManagesEvacuationPosts;
use App\Models\AuditLog;
use App\Models\EvacuationPost;
use App\Models\FloodReport;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageFloodImpact;
use App\Models\WeatherObservation;
use App\Notifications\FloodReportStatusChangedNotification;
use App\Notifications\OperatorFieldActionNotification;
use App\Services\BigTideService;
use App\Services\BmkgWeatherService;
use App\Services\BpbdEventArchiveService;
use App\Services\LstmFloodForecastService;
use App\Services\MapCacheService;
use App\Services\SpatialVillageService;
use App\Services\StyledExcelExportService;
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
    use ManagesEvacuationPosts;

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
            'posko_occupancy' => (int) EvacuationPost::where('village_id', $village->id)->where('status', '!=', 'nonaktif')->sum('occupancy'),
            'posko_capacity' => (int) EvacuationPost::where('village_id', $village->id)->where('status', '!=', 'nonaktif')->sum('capacity'),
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

        $rasterBounds = SpatialVillageService::rasterBounds();
        $publishedModel = $this->mapCache->getPublishedModel();

        // Ramalan cuaca real-time BMKG khusus desa tugas operator
        $districtWeatherMap = $this->bmkg->resolveCurrentDistrictWeatherMap();
        $villageWeatherMap = $this->mapCache->getLatestWeatherByVillage();
        $weatherMeta = $districtWeatherMap[$village->district_id] ?? ($villageWeatherMap[$village->id] ?? null);
        $realtimeForecast = $this->bmkg->getRealtimeVillageForecast($village, allowNetwork: false);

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

        $kalbarNowcast = $this->bmkg->fetchKalbarNowcast(allowNetwork: false);
        $coastalTide = $village->is_coastal ? $this->bigTide->getCurrentSummary() : null;
        $lstmForecast = $this->lstm->publicSummary();
        $villageDepthProfile = $this->bpbdArchive->villageProfileByAdm4($village->code_adm4);
        $villageExposureProfile = $this->bpbdArchive->villageExposureByAdm4($village->code_adm4);
        $activeImpact = VillageFloodImpact::where('village_id', $village->id)
            ->where('status', VillageFloodImpact::STATUS_AKTIF)
            ->orderByDesc('impact_date')
            ->orderByDesc('id')
            ->first();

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
            'villageDepthProfile',
            'villageExposureProfile',
            'activeImpact'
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

        $requestedReportId = $request->filled('report_id')
            ? $request->integer('report_id')
            : (session()->has('open_action_report_id') ? (int) session('open_action_report_id') : null);

        $selectedReport = $requestedReportId
            ? ($reports->getCollection()->firstWhere('id', $requestedReportId)
                ?? FloodReport::with('reporter')->where('village_id', $village->id)->find($requestedReportId))
            : $reports->first();

        $activeImpact = VillageFloodImpact::where('village_id', $village->id)
            ->where('status', VillageFloodImpact::STATUS_AKTIF)
            ->orderByDesc('impact_date')
            ->orderByDesc('id')
            ->first();

        return view('desa.verifikasi', [
            'village' => $village,
            'reports' => $reports,
            'selectedReport' => $selectedReport,
            'statusLabels' => FloodReport::statusLabels(),
            'waterLevels' => FloodReport::waterLevelLabels(),
            'depthReferences' => FloodReport::depthReferences(),
            'totalAllReports' => (int) $statusCounts->sum(),
            'statusCounts' => $statusCounts,
            'activeImpact' => $activeImpact,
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

        $redirect = redirect()->route('desa.verifikasi');

        if ($newStatus === FloodReport::STATUS_TERVERIFIKASI) {
            return $redirect
                ->with('open_action_report_id', $floodReport->id)
                ->with('success', "Status laporan {$floodReport->report_code} berhasil diperbarui menjadi Terverifikasi. Lanjutkan kirim notifikasi tindakan lapangan di bawah jika diperlukan.");
        }

        return $redirect->with('success', "Status laporan {$floodReport->report_code} berhasil diperbarui.");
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

        if ($floodReport->status !== FloodReport::STATUS_TERVERIFIKASI) {
            return back()
                ->withInput()
                ->withErrors([
                    'action_notify' => 'Notifikasi tindakan lapangan hanya dapat dikirim untuk laporan yang berstatus Terverifikasi.',
                ]);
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

        $data = $this->validatePosko($request, requireVillage: null, isUpdate: true);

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

        $periodRange = VillageFloodImpact::resolvePeriodRange(
            $request->input('period'),
            $request->input('start_date'),
            $request->input('end_date')
        );
        $activePeriod = $periodRange['period'];
        $startDate = $periodRange['start_date'];
        $endDate = $periodRange['end_date'];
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

        $impactRecords = VillageFloodImpact::with('recorder:id,name,role')
            ->where('village_id', $village->id)
            ->when($startDate, fn ($q) => $q->whereDate('impact_date', '>=', $startDate))
            ->when($endDate, fn ($q) => $q->whereDate('impact_date', '<=', $endDate))
            ->orderByDesc('impact_date')
            ->orderByDesc('id')
            ->get();

        $impactTotals = [
            'count' => $impactRecords->count(),
            'active_count' => $impactRecords->where('status', VillageFloodImpact::STATUS_AKTIF)->count(),
            'houses' => (int) $impactRecords->sum('affected_houses_count'),
            'kk' => (int) $impactRecords->sum('affected_kk_count'),
            'people' => (int) $impactRecords->sum('affected_people_count'),
            'evacuees' => (int) $impactRecords->sum('evacuees_count'),
        ];

        return view('desa.rekap', [
            'village' => $village,
            'reports' => $reports,
            'activePeriod' => $activePeriod,
            'periodLabel' => $periodRange['label'],
            'startDate' => $startDate,
            'endDate' => $endDate,
            'selectedStatus' => $status,
            'totalReports' => $totalReports,
            'verifiedReports' => $verifiedReports,
            'mostFrequentWaterLevel' => $mostFrequentWaterLevel,
            'statusLabels' => FloodReport::statusLabels(),
            'waterLevels' => FloodReport::waterLevelLabels(),
            'impactRecords' => $impactRecords,
            'impactTotals' => $impactTotals,
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $village = $this->operatorVillage($request);
        $periodRange = VillageFloodImpact::resolvePeriodRange(
            $request->input('period'),
            $request->input('start_date'),
            $request->input('end_date')
        );
        $startDate = $periodRange['start_date'];
        $endDate = $periodRange['end_date'];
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

    public function exportExcel(Request $request, StyledExcelExportService $excel): StreamedResponse
    {
        $village = $this->operatorVillage($request);
        $periodRange = VillageFloodImpact::resolvePeriodRange(
            $request->input('period'),
            $request->input('start_date'),
            $request->input('end_date')
        );
        $startDate = $periodRange['start_date'];
        $endDate = $periodRange['end_date'];
        $status = $request->input('status');

        $reports = FloodReport::with(['reporter', 'verifier'])
            ->where('village_id', $village->id)
            ->when($startDate, fn ($q) => $q->whereDate('created_at', '>=', $startDate))
            ->when($endDate, fn ($q) => $q->whereDate('created_at', '<=', $endDate))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->orderBy('id')
            ->get();

        $maxDepth = $reports->whereNotNull('verified_depth_cm')->max('verified_depth_cm');
        $reportStats = [
            $village->id => [
                'total' => $reports->count(),
                'active' => $reports->whereIn('status', [FloodReport::STATUS_TERVERIFIKASI, FloodReport::STATUS_SELESAI])->count(),
                'max_depth_cm' => $maxDepth !== null ? (int) $maxDepth : null,
            ],
        ];

        $impactRecords = VillageFloodImpact::with(['village.district'])
            ->where('village_id', $village->id)
            ->when($startDate, fn ($q) => $q->whereDate('impact_date', '>=', $startDate))
            ->when($endDate, fn ($q) => $q->whereDate('impact_date', '<=', $endDate))
            ->orderByDesc('impact_date')
            ->orderByDesc('id')
            ->get();

        $statusFilterText = ($status && isset(FloodReport::statusLabels()[$status]))
            ? ' · Status Laporan: ' . FloodReport::statusLabels()[$status]
            : '';
        $subtitle = "Periode: {$periodRange['label']}{$statusFilterText} · Diunduh: "
            . now()->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB';

        $districtName = $village->district?->name ?? 'Sambas';
        $safeVillage = preg_replace('/[^a-z0-9\-_]+/i', '_', strtolower($village->name));

        $sheet1 = ($impactRecords->isNotEmpty() || $startDate !== null || $endDate !== null)
            ? $excel->buildDatedImpactSheet(
                $impactRecords,
                $reportStats,
                "REKAPITULASI DAMPAK BANJIR — DESA {$village->name} (KEC. {$districtName})",
                $subtitle,
            )
            : $excel->buildRegionalImpactSheet(
                collect([$village]),
                $reportStats,
                "REKAPITULASI DAMPAK BANJIR — DESA {$village->name} (KEC. {$districtName})",
                $subtitle,
            );

        return $excel->downloadResponse([
            $sheet1,
            $excel->buildReportsDetailSheet(
                $reports,
                "RINCIAN LAPORAN WARGA — DESA {$village->name} (KEC. {$districtName})",
                $subtitle,
                false,
            ),
        ], "rekap_desa_{$safeVillage}.xlsx");
    }

    public function preparednessIndex(Request $request): View
    {
        $village = $this->operatorVillage($request);

        $activeImpact = VillageFloodImpact::where('village_id', $village->id)
            ->where('status', VillageFloodImpact::STATUS_AKTIF)
            ->orderByDesc('impact_date')
            ->orderByDesc('id')
            ->first();

        $recentImpacts = VillageFloodImpact::with('recorder:id,name,role')
            ->where('village_id', $village->id)
            ->orderByDesc('impact_date')
            ->orderByDesc('id')
            ->limit(15)
            ->get();

        return view('desa.kesiapsiagaan', [
            'village' => $village,
            'activeImpact' => $activeImpact,
            'recentImpacts' => $recentImpacts,
        ]);
    }

    public function updatePreparedness(Request $request): RedirectResponse
    {
        $village = $this->operatorVillage($request);

        $this->normalizeNumericInputs($request, [
            'vulnerable_elderly_count',
            'vulnerable_toddlers_count',
            'vulnerable_pregnant_count',
            'vulnerable_disabled_count',
            'affected_houses_count',
            'affected_kk_count',
            'affected_people_count',
            'evacuees_count',
        ]);

        $validated = $request->validate([
            'road_access_status' => ['required', 'in:' . implode(',', array_keys(Village::roadAccessStatuses()))],
            'road_access_note' => ['nullable', 'string', 'max:300'],
            'vulnerable_elderly_count' => ['nullable', 'integer', 'min:0', 'max:50000'],
            'vulnerable_toddlers_count' => ['nullable', 'integer', 'min:0', 'max:50000'],
            'vulnerable_pregnant_count' => ['nullable', 'integer', 'min:0', 'max:50000'],
            'vulnerable_disabled_count' => ['nullable', 'integer', 'min:0', 'max:50000'],
            'vulnerable_notes' => ['nullable', 'string', 'max:400'],
            'affected_houses_count' => ['nullable', 'integer', 'min:0', 'max:500000'],
            'affected_kk_count' => ['nullable', 'integer', 'min:0', 'max:500000'],
            'affected_people_count' => ['nullable', 'integer', 'min:0', 'max:500000'],
            'evacuees_count' => ['nullable', 'integer', 'min:0', 'max:500000'],
            'impact_date' => ['nullable', 'date'],
            'impact_status' => ['nullable', 'in:' . VillageFloodImpact::STATUS_AKTIF . ',' . VillageFloodImpact::STATUS_SELESAI],
            'impact_notes' => ['nullable', 'string', 'max:400'],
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

        $hasImpactInput = $request->hasAny(['affected_houses_count', 'affected_kk_count', 'affected_people_count', 'evacuees_count']);
        if ($hasImpactInput) {
            $impactDate = filled($validated['impact_date'] ?? null)
                ? (string) $validated['impact_date']
                : now('Asia/Jakarta')->toDateString();
            $impactStatus = (string) ($validated['impact_status'] ?? VillageFloodImpact::STATUS_AKTIF);
            $houses = (int) ($validated['affected_houses_count'] ?? 0);
            $kk = (int) ($validated['affected_kk_count'] ?? 0);
            $people = (int) ($validated['affected_people_count'] ?? 0);
            $evacuees = (int) ($validated['evacuees_count'] ?? 0);
            $impactNotes = filled($validated['impact_notes'] ?? null) ? trim((string) $validated['impact_notes']) : null;

            $existingOnDate = VillageFloodImpact::where('village_id', $village->id)
                ->whereDate('impact_date', $impactDate)
                ->first();

            // Hindari menciptakan baris dampak kosong (0/0/0/0) ketika operator hanya memperbarui akses jalan atau kelompok rentan
            if ($existingOnDate !== null || ($houses + $kk + $people + $evacuees) > 0 || $impactNotes !== null) {
                VillageFloodImpact::upsertForVillageDate(
                    $village,
                    $impactDate,
                    [
                        'houses' => $houses,
                        'kk' => $kk,
                        'people' => $people,
                        'evacuees' => $evacuees,
                    ],
                    $request->user()->id,
                    $impactStatus,
                    $impactNotes,
                );
                $village->refresh();
            }
        }

        AuditLog::record(
            $request->user()->id,
            'update_village_preparedness',
            "Operator Desa memperbarui akses jalan ({$village->roadAccessLabel()}), kelompok rentan & dampak banjir Desa {$village->name}",
            $village,
            [
                'road_access_status' => $village->road_access_status,
                'vulnerable_total' => $village->totalVulnerableCount(),
                'affected_houses_count' => (int) ($village->affected_houses_count ?? 0),
                'affected_kk_count' => (int) ($village->affected_kk_count ?? 0),
                'affected_people_count' => (int) ($village->affected_people_count ?? 0),
            ]
        );

        $this->mapCache->flushPublicMapCache();
        FloodReport::flushPublicCaches($village->id);

        $targetRoute = $request->input('_redirect_to') === 'kesiapsiagaan'
            ? 'desa.kesiapsiagaan'
            : 'desa.dashboard';

        return redirect()
            ->route($targetRoute)
            ->with('success', "Data kesiapsiagaan & dampak banjir Desa {$village->name} berhasil diperbarui.");
    }

    public function storeImpact(Request $request): RedirectResponse
    {
        $village = $this->operatorVillage($request);

        $this->normalizeNumericInputs($request, [
            'affected_houses_count',
            'affected_kk_count',
            'affected_people_count',
            'evacuees_count',
        ]);

        $validated = $request->validate([
            'impact_date' => ['nullable', 'date'],
            'affected_houses_count' => ['required', 'integer', 'min:0', 'max:500000'],
            'affected_kk_count' => ['required', 'integer', 'min:0', 'max:500000'],
            'affected_people_count' => ['required', 'integer', 'min:0', 'max:500000'],
            'evacuees_count' => ['nullable', 'integer', 'min:0', 'max:500000'],
            'status' => ['nullable', 'in:' . VillageFloodImpact::STATUS_AKTIF . ',' . VillageFloodImpact::STATUS_SELESAI],
            'notes' => ['nullable', 'string', 'max:400'],
        ]);

        $impactDate = filled($validated['impact_date'] ?? null)
            ? (string) $validated['impact_date']
            : now('Asia/Jakarta')->toDateString();

        $record = VillageFloodImpact::upsertForVillageDate(
            $village,
            $impactDate,
            [
                'houses' => (int) $validated['affected_houses_count'],
                'kk' => (int) $validated['affected_kk_count'],
                'people' => (int) $validated['affected_people_count'],
                'evacuees' => (int) ($validated['evacuees_count'] ?? 0),
            ],
            $request->user()->id,
            (string) ($validated['status'] ?? VillageFloodImpact::STATUS_AKTIF),
            $validated['notes'] ?? null,
        );

        AuditLog::record(
            $request->user()->id,
            'operator_upsert_flood_impact',
            "Operator Desa mencatat dampak banjir {$village->name} tanggal {$record->impact_date->format('Y-m-d')} ({$record->affected_houses_count} Rumah, {$record->affected_kk_count} KK, {$record->affected_people_count} Jiwa)",
            $village,
            [
                'impact_id' => $record->id,
                'impact_date' => $record->impact_date->format('Y-m-d'),
                'status' => $record->status,
            ]
        );

        $this->mapCache->flushPublicMapCache();
        FloodReport::flushPublicCaches($village->id);

        return back()->with('success', "Dampak banjir Desa {$village->name} tanggal {$record->impact_date->translatedFormat('d M Y')} berhasil disimpan.");
    }

    public function resolveImpact(Request $request, VillageFloodImpact $impact): RedirectResponse
    {
        $village = $this->operatorVillage($request);
        if ((int) $impact->village_id !== (int) $village->id) {
            abort(403, 'Anda tidak berwenang mengubah catatan dampak desa lain.');
        }

        $impact->update([
            'status' => VillageFloodImpact::STATUS_SELESAI,
            'resolved_at' => now(),
            'resolved_by' => $request->user()->id,
        ]);

        VillageFloodImpact::syncVillageActiveSnapshot($village);

        AuditLog::record(
            $request->user()->id,
            'operator_resolve_flood_impact',
            "Operator Desa menandai kejadian banjir Desa {$village->name} tanggal {$impact->impact_date->format('Y-m-d')} telah surut / selesai (arsip riwayat tetap tersimpan)",
            $village,
            ['impact_id' => $impact->id, 'impact_date' => $impact->impact_date->format('Y-m-d')]
        );

        $this->mapCache->flushPublicMapCache();
        FloodReport::flushPublicCaches($village->id);

        return back()->with('success', "Kejadian banjir tanggal {$impact->impact_date->translatedFormat('d M Y')} ditandai Selesai / Surut. Arsip dampak tetap tersimpan di riwayat & Excel.");
    }

    private function operatorVillage(Request $request): Village
    {
        $village = $request->user()->village;
        if (! $village) {
            abort(403, 'Akun Operator Desa belum dikaitkan dengan desa tugas.');
        }

        return $village->load('district');
    }
}
