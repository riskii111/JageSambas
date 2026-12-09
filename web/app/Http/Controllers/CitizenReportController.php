<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\District;
use App\Models\FloodReport;
use App\Models\Village;
use App\Services\CitizenReportExtractorService;
use App\Services\SpatialVillageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class CitizenReportController extends Controller
{
    public function __construct(
        private readonly SpatialVillageService $spatial,
        private readonly CitizenReportExtractorService $extractor,
    ) {}

    public function create(Request $request): View
    {
        $districts = Cache::remember('districts_with_villages_slim_v2', 3600, function () {
            return District::with(['villages' => fn ($q) => $q->select(['id', 'district_id', 'code_adm4', 'name', 'latitude', 'longitude'])->orderBy('name')])
                ->orderBy('name')
                ->get();
        });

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
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $minLat = SpatialVillageService::MIN_LAT;
        $maxLat = SpatialVillageService::MAX_LAT;
        $minLng = SpatialVillageService::MIN_LNG;
        $maxLng = SpatialVillageService::MAX_LNG;

        $data = $request->validate([
            'village_id' => ['required', 'exists:villages,id'],
            'latitude' => ['required', 'numeric', "between:{$minLat},{$maxLat}"],
            'longitude' => ['required', 'numeric', "between:{$minLng},{$maxLng}"],
            'water_level' => ['required', 'in:' . implode(',', array_keys(FloodReport::waterLevelLabels()))],
            'description' => ['required', 'string', 'min:8', 'max:1500'],
            'photo' => ['nullable', 'image', 'max:4096'],
        ], [
            'latitude.between' => 'Koordinat lintang harus berada di wilayah Kabupaten Sambas.',
            'longitude.between' => 'Koordinat bujur harus berada di wilayah Kabupaten Sambas.',
        ]);

        $lat = (float) $data['latitude'];
        $lng = (float) $data['longitude'];
        $selectedVillage = Village::with('district')->findOrFail($data['village_id']);

        // Validasi spasial: bila poligon desa tersedia, cek apakah titik berada dalam poligon desa terpilih
        if (! empty($selectedVillage->boundary_geojson) && ! $this->spatial->isPointInsideVillage($lat, $lng, $selectedVillage)) {
            $detected = $this->spatial->detectVillage($lat, $lng);
            $hint = $detected
                ? "Titik koordinat terdeteksi berada di Desa {$detected->name} (Kec. {$detected->district?->name})."
                : "Titik koordinat tidak berada di dalam batas poligon Desa {$selectedVillage->name}.";

            return back()
                ->withInput()
                ->withErrors(['village_id' => "Lokasi GPS tidak cocok dengan desa yang dipilih. {$hint}"]);
        }

        $photoPath = $request->hasFile('photo')
            ? $this->storeSanitizedPhoto($request->file('photo')->getRealPath())
            : null;

        // Deteksi awal potensi duplikat (~250m & 3 jam terakhir di desa yang sama)
        $isDuplicateSuspected = FloodReport::where('village_id', $data['village_id'])
            ->where('status', '!=', FloodReport::STATUS_DITOLAK)
            ->where('created_at', '>=', now()->subHours(3))
            ->whereRaw('ABS(latitude - ?) < 0.0025 AND ABS(longitude - ?) < 0.0025', [$lat, $lng])
            ->exists();

        $reportCode = 'JS-' . now()->format('Y') . '-' . strtoupper(Str::random(5));

        $report = FloodReport::create([
            'report_code' => $reportCode,
            'user_id' => $request->user()->id,
            'village_id' => $selectedVillage->id,
            'latitude' => $lat,
            'longitude' => $lng,
            'water_level' => $data['water_level'],
            'description' => $data['description'],
            'photo_path' => $photoPath,
            'ai_extracted_json' => $this->extractor->extract($data['description'], $data['water_level']),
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

        return redirect()
            ->route('warga.laporan-saya')
            ->with('success', "Laporan {$report->report_code} berhasil dikirim dan menunggu verifikasi Operator Desa.");
    }

    public function myReports(Request $request): View
    {
        $reports = FloodReport::with('village.district')
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get();

        return view('warga.laporan-saya', [
            'reports' => $reports,
            'statusLabels' => FloodReport::statusLabels(),
        ]);
    }

    /**
     * Akses foto laporan terkontrol (disimpan di disk privat, bukan public/storage).
     */
    public function showPhoto(Request $request, FloodReport $floodReport): Response
    {
        if (! $floodReport->photo_path || ! Storage::disk('local')->exists($floodReport->photo_path)) {
            abort(404);
        }

        $user = $request->user();
        $canView = $floodReport->status === FloodReport::STATUS_TERVERIFIKASI
            || ($user && (
                $user->isAdminBpbd()
                || ($user->isOperatorDesa() && $user->village_id === $floodReport->village_id)
                || $user->id === $floodReport->user_id
            ));

        if (! $canView) {
            abort(403, 'Foto laporan belum dapat diakses publik sebelum terverifikasi.');
        }

        return Storage::disk('local')->response($floodReport->photo_path);
    }

    /**
     * Render ulang foto dengan GD ke disk privat agar seluruh metadata EXIF (GPS/perangkat) terhapus.
     */
    private function storeSanitizedPhoto(string $tempPath): string
    {
        $raw = file_get_contents($tempPath);
        $filename = 'reports/' . Str::uuid() . '.jpg';

        if ($raw !== false && function_exists('imagecreatefromstring')) {
            $src = @imagecreatefromstring($raw);
            if ($src !== false) {
                $w = imagesx($src);
                $h = imagesy($src);
                $clean = imagecreatetruecolor($w, $h);
                imagecopy($clean, $src, 0, 0, 0, 0, $w, $h);
                ob_start();
                imagejpeg($clean, null, 85);
                $cleanBinary = ob_get_clean();
                imagedestroy($src);
                imagedestroy($clean);

                if ($cleanBinary !== false) {
                    Storage::disk('local')->put($filename, $cleanBinary);

                    return $filename;
                }
            }
        }

        Storage::disk('local')->put($filename, $raw ?: '');

        return $filename;
    }
}
