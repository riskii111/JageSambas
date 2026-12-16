<?php

namespace App\Http\Controllers\Bpbd;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\SusceptibilityModel;
use App\Models\Village;
use App\Services\BpbdEventArchiveService;
use App\Services\LstmFloodForecastService;
use App\Services\MapCacheService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class BpbdModelAiController extends Controller
{
    public function __construct(private readonly MapCacheService $mapCache) {}

    public function modelAi(
        LstmFloodForecastService $lstm,
        BpbdEventArchiveService $bpbdArchive,
    ): View {
        $models = SusceptibilityModel::with('publisher')->latest()->get();
        $publishedModel = $models->firstWhere('status', 'published') ?? $models->first();

        $metaPath = public_path('data/model_metadata_seed.json');
        $metaJson = is_file($metaPath) ? (json_decode((string) file_get_contents($metaPath), true) ?: []) : [];
        $krbValidation = $metaJson['krb_cross_validation'] ?? null;
        $bpbdValidation = $metaJson['bpbd_historical_validation_2017_2025'] ?? null;
        if (! $bpbdValidation) {
            $historyPath = public_path('data/bpbd_flood_history_2017_2025.json');
            $historyJson = is_file($historyPath) ? (json_decode((string) file_get_contents($historyPath), true) ?: []) : [];
            $bpbdValidation = $historyJson['ml_external_validation'] ?? null;
        }

        $krbVillages = Village::select(Village::LIST_COLUMNS)
            ->with('district')
            ->whereNotNull('krb_bahaya_kelas')
            ->orderBy('district_id')
            ->orderBy('name')
            ->get();

        $lstmModel = $lstm->modelEvaluationPayload();
        $lstmForecast = $lstm->getForecastBundle();
        $bpbdEventsSummary = $bpbdArchive->summary();

        return view('bpbd.model-ai', compact(
            'models',
            'publishedModel',
            'krbValidation',
            'bpbdValidation',
            'krbVillages',
            'lstmModel',
            'lstmForecast',
            'bpbdEventsSummary'
        ));
    }

    public function storeModel(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'version' => ['required', 'string', 'max:60', 'unique:susceptibility_models,version'],
            'algorithm' => ['required', 'string', 'max:120'],
            'trained_at' => ['nullable', 'date'],
            'dataset_info' => ['nullable', 'string', 'max:2000'],
            'auc_roc' => ['nullable', 'numeric', 'between:0,1'],
            'f1_score' => ['nullable', 'numeric', 'between:0,1'],
            'accuracy' => ['nullable', 'numeric', 'between:0,1'],
            'note' => ['nullable', 'string', 'max:500'],
            'metrics_json' => ['nullable', 'string'],
            'feature_importance_json' => ['nullable', 'string'],
            'layer_file' => ['nullable', 'file', 'max:20480'],
        ]);

        $metrics = [];
        if (! empty($data['metrics_json'])) {
            $decodedMetrics = json_decode($data['metrics_json'], true);
            if (! is_array($decodedMetrics)) {
                return back()->withInput()->withErrors(['metrics_json' => 'Format JSON metrik tidak valid.']);
            }
            $metrics = $decodedMetrics;
        }
        foreach (['auc_roc', 'f1_score', 'accuracy'] as $metricKey) {
            if (isset($data[$metricKey]) && $data[$metricKey] !== '') {
                $metrics[$metricKey] = (float) $data[$metricKey];
            }
        }
        if (! empty($data['note'])) {
            $metrics['note'] = $data['note'];
        }

        $featureImportance = [];
        if (! empty($data['feature_importance_json'])) {
            $decodedFeatures = json_decode($data['feature_importance_json'], true);
            if (! is_array($decodedFeatures)) {
                return back()->withInput()->withErrors(['feature_importance_json' => 'Format JSON feature importance tidak valid.']);
            }
            $featureImportance = $decodedFeatures;
        }

        $layerFilePath = null;
        if ($request->hasFile('layer_file')) {
            $file = $request->file('layer_file');
            $ext = strtolower((string) $file->getClientOriginalExtension());
            if (! in_array($ext, ['geojson', 'json'], true)) {
                return back()->withInput()->withErrors(['layer_file' => 'Berkas layer harus berekstensi .geojson atau .json.']);
            }

            $raw = (string) @file_get_contents($file->getRealPath());
            $decodedGeo = json_decode($raw, true);
            if (! is_array($decodedGeo) || json_last_error() !== JSON_ERROR_NONE) {
                return back()->withInput()->withErrors(['layer_file' => 'Isi berkas GeoJSON tidak valid.']);
            }

            $safeName = Str::slug($data['version']) . '-' . Str::random(6) . '.geojson';
            Storage::disk('local')->put("models/{$safeName}", $raw);
            $layerFilePath = "models/{$safeName}";
        }

        $model = SusceptibilityModel::create([
            'version' => $data['version'],
            'algorithm' => $data['algorithm'],
            'trained_at' => $data['trained_at'] ?? now(),
            'dataset_info' => $data['dataset_info'] ?? null,
            'metrics_json' => $metrics,
            'feature_importance_json' => $featureImportance,
            'layer_file_path' => $layerFilePath,
            'status' => 'draft',
        ]);

        AuditLog::record(
            $request->user()->id,
            'create_susceptibility_model',
            "Menambahkan draf model kerawanan {$model->version} ({$model->algorithm})",
            $model
        );

        return redirect()->route('bpbd.model-ai')->with('success', "Draf model {$model->version} berhasil disimpan.");
    }

    public function publishModel(Request $request, SusceptibilityModel $model): RedirectResponse
    {
        DB::transaction(function () use ($request, $model): void {
            SusceptibilityModel::where('status', 'published')->update(['status' => 'archived']);

            $model->update([
                'status' => 'published',
                'published_by' => $request->user()->id,
                'published_at' => now(),
            ]);

            AuditLog::record(
                $request->user()->id,
                'publish_susceptibility_model',
                "Mempublikasikan layer kerawanan {$model->version} ({$model->algorithm})",
                $model
            );
        });

        $this->mapCache->flushPublicMapCache();

        return redirect()->route('bpbd.model-ai')->with('success', "Model {$model->version} berhasil dipublikasikan ke Peta Publik.");
    }
}
