<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;
    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_posko_evakuasi_page_is_accessible(): void
    {
        $response = $this->get(route('posko.index'));

        $response->assertStatus(200);
        $response->assertSee('Info Posko & Evakuasi');
    }

    public function test_panduan_siaga_page_is_accessible(): void
    {
        $response = $this->get(route('panduan.index'));

        $response->assertStatus(200);
        $response->assertSee('Panduan Siaga & Keselamatan Banjir');
    }

    public function test_guest_mode_renders_top_navbar_and_no_sidebar(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('<body class="guest-mode', false);
        $response->assertSee('Portal Siaga Banjir Sambas');
        $response->assertDontSee('PORTAL PUBLIK');
        $response->assertSee('modal-guest-warning');
        $response->assertDontSee('id="main-sidebar"', false);
    }

    public function test_authenticated_warga_renders_sidebar_and_not_guest_mode(): void
    {
        $user = \App\Models\User::factory()->create([
            'role' => \App\Models\User::ROLE_WARGA,
        ]);

        $response = $this->actingAs($user)->get('/');

        $response->assertStatus(200);
        $response->assertSee('id="main-sidebar"', false);
        $response->assertDontSee('<body class="guest-mode', false);
    }

    public function test_guest_is_redirected_to_login_when_accessing_lapor(): void
    {
        $response = $this->get(route('warga.lapor'));

        $response->assertRedirect(route('login'));
    }
}
