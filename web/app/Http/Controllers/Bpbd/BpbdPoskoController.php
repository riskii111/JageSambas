<?php

namespace App\Http\Controllers\Bpbd;

use App\Http\Controllers\Concerns\ManagesEvacuationPosts;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\EvacuationPost;
use App\Models\Village;
use App\Services\MapCacheService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BpbdPoskoController extends Controller
{
    use ManagesEvacuationPosts;

    public function __construct(private readonly MapCacheService $mapCache) {}

    /**
     * Manajemen Posko & Wilayah Se-Kabupaten Sambas
     */
    public function poskoIndex(): View
    {
        $districts = $this->mapCache->getDistrictsWithVillages();
        $posts = EvacuationPost::with(['village' => fn ($q) => $q->select(Village::LIST_COLUMNS)->with('district')])
            ->latest()
            ->get();

        return view('bpbd.posko', compact('districts', 'posts'));
    }

    /**
     * Simpan Posko Evakuasi oleh Admin BPBD
     */
    public function poskoStore(Request $request): RedirectResponse
    {
        $data = $this->validatePosko($request);

        $post = EvacuationPost::create([
            'village_id' => $data['village_id'],
            'name' => $data['name'],
            'address' => $data['address'] ?? null,
            'phone' => $data['phone'] ?? null,
            'latitude' => $data['latitude'],
            'longitude' => $data['longitude'],
            'capacity' => $data['capacity'],
            'occupancy' => $data['occupancy'],
            'status' => $data['status'],
            'facilities_json' => $this->parseFacilities($request->input('facilities')),
            'updated_by' => $request->user()->id,
        ]);

        AuditLog::record(
            $request->user()->id,
            'create_evacuation_post_bpbd',
            "Admin BPBD menambahkan posko evakuasi {$post->name}",
            $post
        );

        $this->mapCache->flushPublicMapCache();

        return redirect()->route('bpbd.posko')->with('success', "Posko {$post->name} berhasil disimpan.");
    }

    public function poskoUpdate(Request $request, EvacuationPost $evacuationPost): RedirectResponse
    {
        $data = $this->validatePosko($request, requireVillage: false, isUpdate: true);

        $evacuationPost->update([
            'village_id' => $data['village_id'] ?? $evacuationPost->village_id,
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
            'update_evacuation_post_bpbd',
            "Admin BPBD memperbarui posko evakuasi {$evacuationPost->name}",
            $evacuationPost
        );

        $this->mapCache->flushPublicMapCache();

        return redirect()->route('bpbd.posko')->with('success', "Posko {$evacuationPost->name} berhasil diperbarui.");
    }

    public function poskoDestroy(Request $request, EvacuationPost $evacuationPost): RedirectResponse
    {
        $name = $evacuationPost->name;
        $postId = $evacuationPost->id;
        $evacuationPost->delete();

        AuditLog::record(
            $request->user()->id,
            'delete_evacuation_post_bpbd',
            "Admin BPBD menghapus posko evakuasi {$name} (ID: {$postId})",
            null,
            ['evacuation_post_id' => $postId]
        );

        $this->mapCache->flushPublicMapCache();

        return redirect()->route('bpbd.posko')->with('success', "Posko {$name} berhasil dihapus.");
    }
}
