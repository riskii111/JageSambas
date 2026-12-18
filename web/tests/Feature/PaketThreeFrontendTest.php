<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\User;
use App\Models\Village;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaketThreeFrontendTest extends TestCase
{
    use RefreshDatabase;

    public function test_vite_manifest_and_compiled_theme_css_exist_with_custom_tokens(): void
    {
        $manifestPath = public_path('build/manifest.json');
        $this->assertFileExists($manifestPath);

        $manifest = json_decode((string) file_get_contents($manifestPath), true);
        $this->assertIsArray($manifest);
        $this->assertArrayHasKey('resources/css/app.css', $manifest);
        $this->assertArrayHasKey('resources/js/app.js', $manifest);

        $cssRel = (string) ($manifest['resources/css/app.css']['file'] ?? '');
        $cssPath = public_path('build/' . ltrim($cssRel, '/'));
        $this->assertFileExists($cssPath);
        $this->assertGreaterThan(10_000, filesize($cssPath));

        $cssContent = strtolower((string) file_get_contents($cssPath));
        $this->assertStringContainsString('#0f2a1d', $cssContent);
        $this->assertStringContainsString('#04202e', $cssContent);
    }

    public function test_public_operator_and_bpbd_views_serve_vite_assets_without_tailwind_cdn(): void
    {
        $district = District::create(['code' => '61.01.01', 'name' => 'Sambas', 'das_zone' => 'Tengah DAS Sambas']);
        $village = Village::create([
            'district_id' => $district->id,
            'code_adm4' => '61.01.01.2001',
            'name' => 'Dalam Kaum',
            'susceptibility_level' => 'tinggi',
            'susceptibility_score' => 0.78,
            'latitude' => 1.362,
            'longitude' => 109.317,
        ]);

        $operator = User::factory()->create([
            'role' => User::ROLE_OPERATOR_DESA,
            'village_id' => $village->id,
            'is_active' => true,
        ]);
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN_BPBD,
            'is_active' => true,
        ]);

        $this->get(route('public.map'))
            ->assertOk()
            ->assertSee('/build/assets/', false)
            ->assertDontSee('cdn.tailwindcss.com', false);

        $this->actingAs($operator)
            ->get(route('desa.dashboard'))
            ->assertOk()
            ->assertSee('/build/assets/', false)
            ->assertSee('jage-notif-popover', false)
            ->assertSee('operator-new-report-toast', false)
            ->assertSee('csrf-refresh', false)
            ->assertDontSee('cdn.tailwindcss.com', false);

        $this->actingAs($admin)
            ->get(route('bpbd.dashboard'))
            ->assertOk()
            ->assertSee('/build/assets/', false)
            ->assertSee('jage-notif-popover', false)
            ->assertDontSee('cdn.tailwindcss.com', false);
    }

    public function test_extracted_layout_partials_and_mobile_360px_polish_rules_exist(): void
    {
        $this->assertFileExists(resource_path('views/layouts/partials/notif-popover.blade.php'));
        $this->assertFileExists(resource_path('views/layouts/partials/csrf-sync-script.blade.php'));
        $this->assertFileExists(resource_path('views/layouts/partials/operator-incoming-alert.blade.php'));

        $cssPolish = (string) file_get_contents(public_path('css/native-polish.css'));
        $this->assertStringContainsString('@media (max-width: 420px)', $cssPolish);
        $this->assertStringContainsString('.maplibregl-popup-content', $cssPolish);

        $mapView = (string) file_get_contents(resource_path('views/public/map.blade.php'));
        $this->assertStringContainsString('toggleNearestPostRoute()', $mapView);
        $this->assertStringContainsString('fetchJsonWithTimeout(', $mapView);
        $this->assertStringContainsString("'#F26513'", $mapView);
    }

    public function test_landing_page_renders_and_links_to_public_map_and_auth_routes(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertViewHas('landingStats', function (array $stats): bool {
                return array_key_exists('districts_count', $stats)
                    && array_key_exists('villages_count', $stats)
                    && array_key_exists('active_posts_count', $stats)
                    && array_key_exists('active_posts_capacity', $stats)
                    && array_key_exists('verified_reports_count', $stats)
                    && array_key_exists('alert_counts', $stats)
                    && array_key_exists('elevated_villages_count', $stats);
            })
            ->assertSee('JageSambas')
            ->assertSee('Kecamatan Tercakup')
            ->assertSee('Desa Terpantau')
            ->assertSee('Posko Evakuasi Aktif')
            ->assertSee('Laporan Terverifikasi')
            ->assertSee('Peta Kerawanan Banjir')
            ->assertSee('Info Posko & Evakuasi')
            ->assertSee('Panduan Siaga Banjir')
            ->assertSee('Alur Koordinasi Penanganan Banjir')
            ->assertSee(route('public.map'), false)
            ->assertSee(route('posko.index'), false)
            ->assertSee(route('panduan.index'), false)
            ->assertSee(route('login'), false)
            ->assertSee(route('register'), false)
            ->assertSee('0821-4930-0028')
            ->assertDontSee('sambas-motif-strip', false)
            ->assertDontSee('Pantauan Wilayah')
            ->assertDontSee('Peran Pengguna')
            ->assertDontSee('Butuh Bantuan Darurat Banjir Sekarang?')
            ->assertDontSee('cdn.tailwindcss.com', false);

        $user = User::factory()->create([
            'role' => User::ROLE_WARGA,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get('/')
            ->assertOk()
            ->assertSee('Buka Dashboard')
            ->assertSee(route('dashboard'), false);
    }
}
