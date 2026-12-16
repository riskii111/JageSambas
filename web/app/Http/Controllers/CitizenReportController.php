<?php

namespace App\Http\Controllers;

use App\Jobs\ExtractCitizenReportJob;
use App\Models\AuditLog;
use App\Models\FloodReport;
use App\Models\User;
use App\Models\Village;
use App\Notifications\FloodReportStatusChangedNotification;
use App\Notifications\FloodReportSubmittedNotification;
use App\Notifications\OperatorFieldActionNotification;
use App\Services\CitizenReportExtractorService;
use App\Services\MapCacheService;
use App\Services\SpatialVillageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class CitizenReportController extends Controller
{
    public function __construct(
        private readonly SpatialVillageService $spatial,
        private readonly CitizenReportExtractorService $extractor,
        private readonly MapCacheService $mapCache,
    ) {}

    public function create(Request $request): View
    {
        $districts = $this->mapCache->getDistrictsWithVillages();

        $defaultVillage = $request->user()->village
            ?? Village::select(['id', 'district_id', 'name', 'latitude', 'longitude'])->where('name', 'Tebas Kuala')->first()
            ?? Village::select(['id', 'district_id', 'name', 'latitude', 'longitude'])->first();

        return view('warga.lapor', [
            'districts' => $districts,
            'defaultVillageId' => $defaultVillage?->id ?? $request->user()->village_id,
            'defaultLat' => (float) ($defaultVillage?->latitude ?? 1.219500),
            'defaultLng' => (float) ($defaultVillage?->longitude ?? 109.170500),
            'waterLevels' => FloodReport::waterLevelLabels(),
            'rasterBounds' => SpatialVillageService::rasterBounds(),
            'publishedModel' => $this->mapCache->getPublishedModel(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(array_merge([
            'village_id' => ['required', 'exists:villages,id'],
            'dusun' => ['nullable', 'string', 'max:120'],
            'rt_rw' => ['nullable', 'string', 'max:40'],
            'water_level' => ['required', 'in:' . implode(',', array_keys(FloodReport::waterLevelLabels()))],
            'description' => ['required', 'string', 'min:8', 'max:1500'],
            'photo' => ['nullable', 'image', 'max:4096'],
            'photos' => ['nullable', 'array', 'max:' . FloodReport::MAX_PHOTOS],
            'photos.*' => ['image', 'max:4096'],
        ], SpatialVillageService::coordinateRules()), [
            'village_id.required' => 'Silakan pilih desa lokasi kejadian di Kabupaten Sambas.',
            'village_id.exists' => 'Desa yang dipilih tidak ditemukan di daftar Kabupaten Sambas.',
            'description.required' => 'Cerita kondisi lapangan wajib diisi.',
            'description.min' => 'Cerita kondisi lapangan minimal 8 karakter.',
            'photo.image' => 'File lampiran harus berupa gambar (JPG, PNG, atau WEBP).',
            'photo.max' => 'Ukuran foto maksimal 4MB.',
            'photo.uploaded' => 'Foto gagal diunggah (ukuran file melebihi batas server 2MB). Silakan pilih foto lagi agar dikompres otomatis.',
            'photos.array' => 'Format daftar foto tidak valid.',
            'photos.max' => 'Maksimal 3 foto bukti lapangan yang dapat diunggah.',
            'photos.*.image' => 'Semua lampiran foto harus berupa gambar (JPG, PNG, atau WEBP).',
            'photos.*.max' => 'Ukuran setiap foto maksimal 4MB.',
            'photos.*.uploaded' => 'Salah satu foto gagal diunggah (melebihi batas ukuran server). Silakan pilih ulang agar dikompres otomatis.',
            'latitude.between' => 'Koordinat lintang harus berada di wilayah Kabupaten Sambas.',
            'longitude.between' => 'Koordinat bujur harus berada di wilayah Kabupaten Sambas.',
        ]);

        $lat = (float) $data['latitude'];
        $lng = (float) $data['longitude'];
        $selectedVillage = Village::with('district')->findOrFail($data['village_id']);

        if (! empty($selectedVillage->boundary_geojson) && ! $this->spatial->isPointInsideVillage($lat, $lng, $selectedVillage)) {
            $detected = $this->spatial->detectVillage($lat, $lng);
            $hint = $detected
                ? "Titik koordinat terdeteksi berada di Desa {$detected->name} (Kec. {$detected->district?->name})."
                : "Titik koordinat tidak berada di dalam batas poligon Desa {$selectedVillage->name}.";

            return back()
                ->withInput()
                ->withErrors(['village_id' => "Lokasi GPS tidak cocok dengan desa yang dipilih. {$hint}"]);
        }

        $uploadedPhotos = $this->collectUploadedPhotos($request);
        if (count($uploadedPhotos) < FloodReport::MIN_PHOTOS) {
            return back()
                ->withInput()
                ->withErrors(['photos' => 'Minimal 1 foto kondisi lapangan wajib diunggah sebagai bukti kejadian.']);
        }
        if (count($uploadedPhotos) > FloodReport::MAX_PHOTOS) {
            return back()
                ->withInput()
                ->withErrors(['photos' => 'Maksimal 3 foto bukti lapangan yang dapat diunggah.']);
        }

        $disk = config('filesystems.reports_disk', 'local');
        $errorKey = $request->hasFile('photos') ? 'photos' : 'photo';
        $storedPhotoPaths = [];

        try {
            foreach ($uploadedPhotos as $file) {
                $storedPhotoPaths[] = $this->storeSanitizedPhoto($file, $errorKey);
            }
            $photoPath = $storedPhotoPaths[0] ?? null;

            $deterministicExtraction = $this->extractor->extractDeterministic($data['description'], $data['water_level']);
            $deterministicExtraction['photo_paths'] = $storedPhotoPaths;
            $inputDusun = trim((string) ($data['dusun'] ?? ''));
            $inputRtRw = trim((string) ($data['rt_rw'] ?? ''));
            if ($inputDusun !== '') {
                $deterministicExtraction['dusun'] = $inputDusun;
                $deterministicExtraction['dusun_source'] = 'citizen_input';
            }
            if ($inputRtRw !== '') {
                $deterministicExtraction['rt_rw'] = $inputRtRw;
                $deterministicExtraction['rt_rw_source'] = 'citizen_input';
            }

            $report = DB::transaction(function () use ($request, $selectedVillage, $lat, $lng, $data, $photoPath, $deterministicExtraction) {
                // Deteksi awal potensi duplikat (~250m & 3 jam terakhir di desa yang sama)
                $isDuplicateSuspected = FloodReport::where('village_id', $selectedVillage->id)
                    ->where('status', '!=', FloodReport::STATUS_DITOLAK)
                    ->where('created_at', '>=', now()->subHours(3))
                    ->whereRaw('ABS(latitude - ?) < 0.0025 AND ABS(longitude - ?) < 0.0025', [$lat, $lng])
                    ->exists();

                do {
                    $reportCode = 'JS-' . now()->format('Y') . '-' . strtoupper(Str::random(5));
                } while (FloodReport::where('report_code', $reportCode)->exists());

                $report = FloodReport::create([
                    'report_code' => $reportCode,
                    'user_id' => $request->user()->id,
                    'village_id' => $selectedVillage->id,
                    'latitude' => $lat,
                    'longitude' => $lng,
                    'water_level' => $data['water_level'],
                    'description' => $data['description'],
                    'photo_path' => $photoPath,
                    'ai_extracted_json' => $deterministicExtraction,
                    'is_duplicate_suspected' => $isDuplicateSuspected,
                    'status' => FloodReport::STATUS_MENUNGGU,
                ]);

                if (DB::connection()->getDriverName() === 'pgsql') {
                    DB::statement(
                        'UPDATE flood_reports SET geom = ST_SetSRID(ST_MakePoint(?, ?), 4326) WHERE id = ?',
                        [$lng, $lat, $report->id]
                    );
                }

                AuditLog::record(
                    $request->user()->id,
                    'create_report',
                    "Mengirim laporan banjir {$report->report_code}",
                    $report,
                    ['village_id' => $report->village_id, 'duplicate_suspected' => $isDuplicateSuspected]
                );

                return $report;
            });
        } catch (\Throwable $e) {
            $this->deleteStoredPhotos($disk, $storedPhotoPaths);
            throw $e;
        }

        ExtractCitizenReportJob::dispatch($report->id);
        $this->notifyVillageOperators($report);

        return redirect()
            ->route('warga.laporan-saya')
            ->with('success', "Laporan {$report->report_code} berhasil dikirim dan menunggu verifikasi Operator Desa.");
    }

    public function myReports(Request $request): View
    {
        $userId = $request->user()->id;

        $statusCounts = FloodReport::where('user_id', $userId)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $reports = FloodReport::with('village.district')
            ->where('user_id', $userId)
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('warga.laporan-saya', [
            'reports' => $reports,
            'statusLabels' => FloodReport::statusLabels(),
            'statusCounts' => $statusCounts,
            'totalReports' => (int) $statusCounts->sum(),
        ]);
    }

    public function edit(Request $request, FloodReport $floodReport): View
    {
        Gate::forUser($request->user())->authorize('revise', $floodReport);

        return view('warga.edit-laporan', [
            'report' => $floodReport->load('village.district'),
            'districts' => $this->mapCache->getDistrictsWithVillages(),
            'waterLevels' => FloodReport::waterLevelLabels(),
        ]);
    }

    public function update(Request $request, FloodReport $floodReport): RedirectResponse
    {
        Gate::forUser($request->user())->authorize('revise', $floodReport);

        $data = $request->validate(array_merge([
            'village_id' => ['required', 'exists:villages,id'],
            'dusun' => ['nullable', 'string', 'max:120'],
            'rt_rw' => ['nullable', 'string', 'max:40'],
            'water_level' => ['required', 'in:' . implode(',', array_keys(FloodReport::waterLevelLabels()))],
            'description' => ['required', 'string', 'min:8', 'max:1500'],
            'photo' => ['nullable', 'image', 'max:4096'],
            'photos' => ['nullable', 'array', 'max:' . FloodReport::MAX_PHOTOS],
            'photos.*' => ['image', 'max:4096'],
            'keep_photos' => ['nullable', 'array', 'max:' . FloodReport::MAX_PHOTOS],
            'keep_photos.*' => ['string'],
        ], SpatialVillageService::coordinateRules()), [
            'village_id.required' => 'Silakan pilih desa lokasi kejadian di Kabupaten Sambas.',
            'village_id.exists' => 'Desa yang dipilih tidak ditemukan di daftar Kabupaten Sambas.',
            'description.required' => 'Cerita kondisi lapangan wajib diisi.',
            'description.min' => 'Cerita kondisi lapangan minimal 8 karakter.',
            'photo.image' => 'File lampiran harus berupa gambar (JPG, PNG, atau WEBP).',
            'photo.max' => 'Ukuran foto maksimal 4MB.',
            'photo.uploaded' => 'Foto gagal diunggah (ukuran file melebihi batas server 2MB). Silakan pilih foto lagi agar dikompres otomatis.',
            'photos.max' => 'Maksimal 3 foto bukti lapangan yang dapat diunggah.',
            'photos.*.image' => 'Semua lampiran foto harus berupa gambar (JPG, PNG, atau WEBP).',
            'photos.*.max' => 'Ukuran setiap foto maksimal 4MB.',
            'photos.*.uploaded' => 'Salah satu foto gagal diunggah (melebihi batas ukuran server). Silakan pilih ulang agar dikompres otomatis.',
            'latitude.between' => 'Koordinat lintang harus berada di wilayah Kabupaten Sambas.',
            'longitude.between' => 'Koordinat bujur harus berada di wilayah Kabupaten Sambas.',
        ]);

        $lat = (float) $data['latitude'];
        $lng = (float) $data['longitude'];
        $selectedVillage = Village::with('district')->findOrFail($data['village_id']);

        if (! empty($selectedVillage->boundary_geojson) && ! $this->spatial->isPointInsideVillage($lat, $lng, $selectedVillage)) {
            $detected = $this->spatial->detectVillage($lat, $lng);
            $hint = $detected
                ? "Titik koordinat terdeteksi berada di Desa {$detected->name} (Kec. {$detected->district?->name})."
                : "Titik koordinat tidak berada di dalam batas poligon Desa {$selectedVillage->name}.";

            return back()
                ->withInput()
                ->withErrors(['village_id' => "Lokasi GPS tidak cocok dengan desa yang dipilih. {$hint}"]);
        }

        $disk = config('filesystems.reports_disk', 'local');
        $existingPhotos = $floodReport->photoPaths();
        $uploadedPhotos = $this->collectUploadedPhotos($request);

        if ($request->boolean('keep_photos_submitted')) {
            $requestedKeep = is_array($request->input('keep_photos')) ? $request->input('keep_photos') : [];
            $keptPhotos = array_values(array_intersect($existingPhotos, $requestedKeep));
        } else {
            $keptPhotos = $existingPhotos;
            if (! empty($uploadedPhotos) && $request->hasFile('photo') && ! $request->hasFile('photos')) {
                $keptPhotos = [];
            }
        }

        $totalAfter = count($keptPhotos) + count($uploadedPhotos);
        if ($totalAfter < FloodReport::MIN_PHOTOS) {
            return back()
                ->withInput()
                ->withErrors(['photos' => 'Minimal 1 foto kondisi lapangan wajib tersimpan sebagai bukti kejadian.']);
        }
        if ($totalAfter > FloodReport::MAX_PHOTOS) {
            return back()
                ->withInput()
                ->withErrors(['photos' => 'Maksimal 3 foto bukti lapangan yang dapat disimpan per laporan.']);
        }

        $errorKey = $request->hasFile('photos') ? 'photos' : 'photo';
        $newStoredPaths = [];

        try {
            foreach ($uploadedPhotos as $file) {
                $newStoredPaths[] = $this->storeSanitizedPhoto($file, $errorKey);
            }

            $finalPhotoPaths = array_values(array_slice(array_merge($keptPhotos, $newStoredPaths), 0, FloodReport::MAX_PHOTOS));
            $removedPhotoPaths = array_values(array_diff($existingPhotos, $finalPhotoPaths));
            $photoPath = $finalPhotoPaths[0] ?? null;

            $deterministicExtraction = $this->extractor->extractDeterministic($data['description'], $data['water_level']);
            $deterministicExtraction['photo_paths'] = $finalPhotoPaths;
            $inputDusun = trim((string) ($data['dusun'] ?? ''));
            $inputRtRw = trim((string) ($data['rt_rw'] ?? ''));
            if ($inputDusun !== '') {
                $deterministicExtraction['dusun'] = $inputDusun;
                $deterministicExtraction['dusun_source'] = 'citizen_input';
            }
            if ($inputRtRw !== '') {
                $deterministicExtraction['rt_rw'] = $inputRtRw;
                $deterministicExtraction['rt_rw_source'] = 'citizen_input';
            }
            if (! empty($floodReport->verifier_note)) {
                $deterministicExtraction['previous_verifier_note'] = $floodReport->verifier_note;
            }

            DB::transaction(function () use ($request, $floodReport, $selectedVillage, $lat, $lng, $data, $photoPath, $deterministicExtraction): void {
                $floodReport->update([
                    'village_id' => $selectedVillage->id,
                    'latitude' => $lat,
                    'longitude' => $lng,
                    'water_level' => $data['water_level'],
                    'description' => $data['description'],
                    'photo_path' => $photoPath,
                    'ai_extracted_json' => $deterministicExtraction,
                    'status' => FloodReport::STATUS_MENUNGGU,
                    'verifier_note' => null,
                    'verified_by' => null,
                    'verified_at' => null,
                    'resolved_at' => null,
                    'resolved_by' => null,
                ]);

                if (DB::connection()->getDriverName() === 'pgsql') {
                    DB::statement(
                        'UPDATE flood_reports SET geom = ST_SetSRID(ST_MakePoint(?, ?), 4326) WHERE id = ?',
                        [$lng, $lat, $floodReport->id]
                    );
                }

                AuditLog::record(
                    $request->user()->id,
                    'revise_report',
                    "Mengirim ulang revisi laporan banjir {$floodReport->report_code}",
                    $floodReport,
                    ['village_id' => $selectedVillage->id]
                );
            });
        } catch (\Throwable $e) {
            $this->deleteStoredPhotos($disk, $newStoredPaths);
            throw $e;
        }

        ExtractCitizenReportJob::dispatch($floodReport->id);
        $this->deleteStoredPhotos($disk, $removedPhotoPaths);
        $this->notifyVillageOperators($floodReport->fresh(), true);

        return redirect()
            ->route('warga.laporan-saya')
            ->with('success', "Revisi laporan {$floodReport->report_code} berhasil dikirim dan menunggu verifikasi ulang.");
    }

    /**
     * Hapus laporan milik warga sendiri (misalnya salah input lokasi atau data).
     */
    public function destroy(Request $request, FloodReport $floodReport): RedirectResponse
    {
        Gate::forUser($request->user())->authorize('delete', $floodReport);

        $reportId = (int) $floodReport->id;
        $reportCode = (string) $floodReport->report_code;
        $villageId = (int) $floodReport->village_id;
        $previousStatus = (string) $floodReport->status;
        $photoPaths = $floodReport->photoPaths();

        DB::transaction(function () use ($request, $floodReport, $reportId, $reportCode, $villageId, $previousStatus): void {
            $floodReport->delete();

            // Bersihkan notifikasi terkait laporan yang sudah dihapus agar operator tidak membuka tautan kosong
            DB::table('notifications')
                ->whereIn('type', [
                    FloodReportSubmittedNotification::class,
                    FloodReportStatusChangedNotification::class,
                    OperatorFieldActionNotification::class,
                ])
                ->where('data', 'like', '%"report_code":"' . $reportCode . '"%')
                ->delete();

            AuditLog::record(
                $request->user()->id,
                'delete_report',
                "Menghapus laporan banjir {$reportCode}",
                null,
                [
                    'report_id' => $reportId,
                    'report_code' => $reportCode,
                    'village_id' => $villageId,
                    'previous_status' => $previousStatus,
                ]
            );
        });

        $disk = config('filesystems.reports_disk', 'local');
        $this->deleteStoredPhotos($disk, $photoPaths);

        $this->mapCache->flushPublicMapCache();

        return redirect()
            ->route('warga.laporan-saya')
            ->with('success', "Laporan {$reportCode} berhasil dihapus.");
    }

    /**
     * Akses foto laporan terkontrol (disimpan di disk privat, bukan public/storage).
     */
    public function showPhoto(Request $request, FloodReport $floodReport): Response
    {
        if (! Gate::forUser($request->user())->allows('viewPhoto', $floodReport)) {
            abort(403, 'Foto laporan belum dapat diakses publik sebelum terverifikasi.');
        }

        $disk = config('filesystems.reports_disk', 'local');
        $index = max(0, (int) $request->query('index', 0));
        $paths = $floodReport->photoPaths();
        $targetPath = $paths[$index] ?? null;

        if (! $targetPath || ! Storage::disk($disk)->exists($targetPath)) {
            abort(404);
        }

        if ($request->boolean('download')) {
            $ext = strtolower(pathinfo($targetPath, PATHINFO_EXTENSION) ?: 'jpg');
            $safeCode = preg_replace('/[^A-Za-z0-9_-]+/', '-', (string) $floodReport->report_code) ?: ('laporan-' . $floodReport->id);
            $suffix = $index > 0 ? ('-' . ($index + 1)) : '';
            $downloadName = "foto-laporan-{$safeCode}{$suffix}.{$ext}";

            $response = Storage::disk($disk)->download($targetPath, $downloadName);
            $response->headers->set('Cache-Control', 'private, max-age=3600');
            $response->headers->set('X-Content-Type-Options', 'nosniff');

            return $response;
        }

        $response = Storage::disk($disk)->response($targetPath);
        $response->headers->set('Cache-Control', 'private, max-age=3600');
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }

    /**
     * Kumpulkan file foto dari input array `photos[]` maupun input tunggal `photo`.
     *
     * @return list<UploadedFile>
     */
    private function collectUploadedPhotos(Request $request): array
    {
        $files = [];
        $multi = $request->file('photos');
        if (is_array($multi)) {
            foreach ($multi as $file) {
                if ($file instanceof UploadedFile && $file->isValid()) {
                    $files[] = $file;
                }
            }
        } elseif ($multi instanceof UploadedFile && $multi->isValid()) {
            $files[] = $multi;
        }

        $single = $request->file('photo');
        if ($single instanceof UploadedFile && $single->isValid()) {
            $files[] = $single;
        }

        return $files;
    }

    private function notifyVillageOperators(FloodReport $report, bool $isRevision = false): void
    {
        $recipients = User::where('is_active', true)
            ->where(function ($query) use ($report) {
                $query->where('role', User::ROLE_ADMIN_BPBD)
                    ->orWhere(function ($sub) use ($report) {
                        $sub->where('role', User::ROLE_OPERATOR_DESA)
                            ->where('village_id', $report->village_id);
                    });
            })
            ->get();

        if ($recipients->isNotEmpty()) {
            Notification::send($recipients, new FloodReportSubmittedNotification($report, $isRevision));
        }
    }

    /**
     * Hapus daftar path foto dari disk privat bila file masih tersimpan.
     *
     * @param list<string> $paths
     */
    private function deleteStoredPhotos(string $disk, array $paths): void
    {
        foreach ($paths as $path) {
            if ($path && Storage::disk($disk)->exists($path)) {
                Storage::disk($disk)->delete($path);
            }
        }
    }

    /**
     * Render ulang foto dengan GD ke disk privat agar seluruh metadata EXIF (GPS/perangkat) terhapus,
     * dengan auto-rotate EXIF, resize maks 1600px, serta fallback aman bila ekstensi GD tidak tersedia.
     */
    private function storeSanitizedPhoto(UploadedFile $file, string $errorKey = 'photos'): string
    {
        $disk = config('filesystems.reports_disk', 'local');
        $tempPath = $file->getRealPath();
        $raw = $tempPath ? @file_get_contents($tempPath) : false;

        if ($raw === false || $raw === '') {
            throw ValidationException::withMessages([
                $errorKey => 'Berkas foto tidak dapat dibaca atau kosong. Silakan unggah ulang foto yang valid.',
            ]);
        }

        if (function_exists('imagecreatefromstring')) {
            $src = @imagecreatefromstring($raw);
            if ($src !== false) {
                if (function_exists('exif_read_data') && $tempPath) {
                    $exif = @exif_read_data($tempPath);
                    $orientation = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;
                    $angle = match ($orientation) {
                        3 => 180,
                        6 => -90,
                        8 => 90,
                        default => 0,
                    };
                    if ($angle !== 0 && function_exists('imagerotate')) {
                        $rotated = @imagerotate($src, $angle, 0);
                        if ($rotated !== false) {
                            $src = $rotated;
                        }
                    }
                }

                $w = imagesx($src);
                $h = imagesy($src);
                $maxDim = max($w, $h);
                if ($maxDim > 1600) {
                    $scale = 1600 / $maxDim;
                    $targetW = max(1, (int) round($w * $scale));
                    $targetH = max(1, (int) round($h * $scale));
                } else {
                    $targetW = $w;
                    $targetH = $h;
                }

                $clean = imagecreatetruecolor($targetW, $targetH);
                $white = imagecolorallocate($clean, 255, 255, 255);
                imagefill($clean, 0, 0, $white);
                imagecopyresampled($clean, $src, 0, 0, 0, 0, $targetW, $targetH, $w, $h);

                ob_start();
                $encoded = imagejpeg($clean, null, 82);
                $cleanBinary = ob_get_clean();
                unset($src, $clean);

                if ($encoded && $cleanBinary !== false && $cleanBinary !== '') {
                    $filename = 'reports/' . Str::uuid() . '.jpg';
                    if (! Storage::disk($disk)->put($filename, $cleanBinary)) {
                        throw ValidationException::withMessages([
                            $errorKey => 'Gagal menyimpan file foto ke penyimpanan server. Silakan coba lagi.',
                        ]);
                    }

                    return $filename;
                }
            }
        }

        $ext = strtolower((string) ($file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'jpg'));
        if ($ext === 'jpeg') {
            $ext = 'jpg';
        }
        if (! in_array($ext, ['jpg', 'png', 'webp'], true)) {
            $ext = 'jpg';
        }

        $fallbackFilename = 'reports/' . Str::uuid() . '.' . $ext;
        if (! Storage::disk($disk)->put($fallbackFilename, $raw)) {
            throw ValidationException::withMessages([
                $errorKey => 'Gagal menyimpan file foto ke penyimpanan server. Silakan coba lagi.',
            ]);
        }

        return $fallbackFilename;
    }
}
