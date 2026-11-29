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
}
