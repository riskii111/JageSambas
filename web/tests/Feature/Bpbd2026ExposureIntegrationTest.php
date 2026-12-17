<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageFloodImpact;
use App\Services\Assistant\AssistantFallbackPresenter;
use App\Services\Assistant\AssistantLiveContextBuilder;
use App\Services\BpbdEventArchiveService;
use App\Support\BpbdKnowledgeBase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Bpbd2026ExposureIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_bpbd_2026_json_dataset_has_exact_cleaned_totals(): void
    {
        $path = public_path('data/bpbd_2026_exposure_and_events.json');
        $this->assertFileExists($path);

        $data = json_decode((string) file_get_contents($path), true);
        $this->assertIsArray($data);

        $this->assertSame(8, $data['events_2026_summary']['villages_count']);
        $this->assertSame(4, $data['events_2026_summary']['districts_count']);
        $this->assertSame(351, $data['events_2026_summary']['total_kk']);
        $this->assertSame(351, $data['events_2026_summary']['total_houses']);
        $this->assertCount(8, $data['events_2026']);

        $this->assertSame(45, $data['potential_summary']['villages_count']);
        $this->assertSame(46, $data['potential_summary']['raw_rows_count']);
        $this->assertSame(11, $data['potential_summary']['districts_count']);
        $this->assertSame(13811, $data['potential_summary']['total_kk']);
        $this->assertSame(48939, $data['potential_summary']['total_people']);
        $this->assertSame(59, $data['potential_summary']['total_evacuees']);
        $this->assertSame(10246, $data['potential_summary']['total_houses']);
        $this->assertSame(42, $data['potential_summary']['total_schools']);
        $this->assertSame(36, $data['potential_summary']['total_worship_places']);
        $this->assertCount(45, $data['potential_villages']);
    }

    public function test_archive_service_resolves_normalized_villages_and_merged_sei_sapak(): void
    {
        /** @var BpbdEventArchiveService $svc */
        $svc = app(BpbdEventArchiveService::class);

        $summary = $svc->summary2026();
        $this->assertTrue($summary['available']);
        $this->assertSame('2026-11-27', $summary['as_of_date']);

        // Subah Sei Sapak: merged duplicate rows (55 KK, 208 people, 55 houses)
        $seiSapak = $svc->villageExposureByAdm4('61.01.10.2002');
        $this->assertNotNull($seiSapak);
        $this->assertSame(55, $seiSapak['potential']['kk']);
        $this->assertSame(208, $seiSapak['potential']['people']);
        $this->assertSame(55, $seiSapak['potential']['houses']);

        // Tangaran Pancur (has schools & worship places)
        $pancur = $svc->villageExposureByAdm4('61.01.17.2006');
        $this->assertNotNull($pancur);
        $this->assertSame(4, $pancur['potential']['schools']);
        $this->assertSame(1, $pancur['potential']['worship_places']);

        // Tebas Bukit Segoler (present in both Nov 2026 and Potential)
        $bukitSegoler = $svc->villageExposureByAdm4('61.01.04.2018');
        $this->assertNotNull($bukitSegoler);
        $this->assertSame(57, $bukitSegoler['event_2026']['kk_affected']);
        $this->assertSame(57, $bukitSegoler['event_2026']['houses_flooded']);
        $this->assertSame(201, $bukitSegoler['potential']['houses']);

        // Jawai Selatan -> Jawai Laut
        $jawaiLaut = $svc->villageExposureByAdm4('61.01.16.2001');
        $this->assertNotNull($jawaiLaut);
        $this->assertSame(106, $jawaiLaut['potential']['houses']);
    }

    public function test_views_and_assistant_surface_bpbd_2026_and_potential_exposure(): void
    {
        $kecTebas = District::create(['code' => '61.01.04', 'name' => 'Tebas']);
        $bukitSegoler = Village::create([
            'district_id' => $kecTebas->id,
            'code_adm4' => '61.01.04.2018',
            'name' => 'Bukit Segoler',
            'latitude' => 1.137,
            'longitude' => 109.149,
            'susceptibility_level' => 'tinggi',
            'susceptibility_score' => 0.72,
            'official_alert_status' => 'normal',
            'bpbd_flood_years_count' => 2,
            'bpbd_flood_years_json' => [2024, 2025],
            'bpbd_flood_types' => 'Banjir',
        ]);

        $operator = User::create([
            'name' => 'Operator Bukit Segoler',
            'email' => 'op.segoler@example.test',
            'password' => Hash::make('Password123!'),
            'role' => User::ROLE_OPERATOR_DESA,
            'officer_id' => 'OPD-61.01.04.2018',
            'village_id' => $bukitSegoler->id,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $bpbd = User::create([
            'name' => 'Admin BPBD',
            'email' => 'admin.bpbd.2026@example.test',
            'password' => Hash::make('Password123!'),
            'role' => User::ROLE_ADMIN_BPBD,
            'officer_id' => 'PUSDALOPS-6101-999',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $this->get(route('public.map', ['village_id' => $bukitSegoler->id]))
            ->assertOk()
            ->assertSee('Rekap BPBD Nov 2026')
            ->assertSee('57 KK')
            ->assertSee('Potensi Terdampak BPBD')
            ->assertSee('357 KK')
            ->assertSee('1.094 jiwa');

        $this->actingAs($operator)
            ->get(route('desa.dashboard'))
            ->assertOk()
            ->assertSee('BPBD Nov 2026')
            ->assertSee('Potensi BPBD');

        $this->actingAs($bpbd)
            ->get(route('bpbd.dashboard'))
            ->assertOk()
            ->assertSee('Update Kejadian BPBD Nov 2026 (Per 27 Nov 2026)')
            ->assertSee('Potensi Terdampak BPBD Mendatang')
            ->assertSee('42 Sekolah')
            ->assertSee('36 Sarana Ibadah');

        /** @var AssistantLiveContextBuilder $builder */
        $builder = app(AssistantLiveContextBuilder::class);
        /** @var AssistantFallbackPresenter $presenter */
        $presenter = app(AssistantFallbackPresenter::class);

        $live = $builder->build('Berapa potensi sekolah terendam banjir di Bukit Segoler?', $bukitSegoler->id, null, 'public');
        $this->assertStringContainsString('Data Potensi Terdampak Banjir BPBD Mendatang', $live['text']);
        $this->assertStringContainsString('Rekap Kejadian BPBD Nov 2026', $live['text']);

        $reply = $presenter->buildDeterministicFallback(
            'Berapa potensi sekolah terendam banjir di Bukit Segoler?',
            $live,
            BpbdKnowledgeBase::selectRelevantSections('Berapa potensi sekolah terendam banjir di Bukit Segoler?', 'public', true),
            'public'
        );
        $this->assertStringContainsString('Potensi Terdampak BPBD', $reply);
        $this->assertStringContainsString('42 sekolah', $reply);
        $this->assertStringContainsString('36 sarana ibadah', $reply);
    }

    public function test_seeding_nov_2026_impacts_creates_eight_selesai_records_without_overwriting_active_snapshot(): void
    {
        $raw = json_decode((string) file_get_contents(public_path('data/bpbd_2026_exposure_and_events.json')), true);
        $kecMap = [];
        $villagesByAdm4 = [];

        foreach ($raw['events_2026'] as $idx => $ev) {
            $dName = $ev['district_name'];
            $kecMap[$dName] ??= District::create([
                'code' => '61.01.' . str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT),
                'name' => $dName,
            ]);
            $v = Village::create([
                'district_id' => $kecMap[$dName]->id,
                'code_adm4' => $ev['code_adm4'],
                'name' => $ev['name'],
                'latitude' => 1.2,
                'longitude' => 109.1,
            ]);
            $villagesByAdm4[$v->code_adm4] = $v;

            VillageFloodImpact::create([
                'village_id' => $v->id,
                'impact_date' => $ev['event_date'],
                'affected_houses_count' => (int) $ev['houses_flooded'],
                'affected_kk_count' => (int) $ev['kk_affected'],
                'affected_people_count' => 0,
                'evacuees_count' => 0,
                'status' => VillageFloodImpact::STATUS_SELESAI,
                'notes' => 'Rekap resmi kejadian banjir BPBD Kab. Sambas (per 27 Nov 2026)',
            ]);
        }

        $this->assertSame(8, VillageFloodImpact::count());
        $this->assertSame(351, (int) VillageFloodImpact::sum('affected_houses_count'));
        $this->assertSame(351, (int) VillageFloodImpact::sum('affected_kk_count'));
        $this->assertSame(0, (int) $villagesByAdm4['61.01.04.2018']->fresh()->affected_houses_count);
    }
}
