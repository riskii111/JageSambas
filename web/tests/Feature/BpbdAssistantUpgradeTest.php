<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\EvacuationPost;
use App\Models\FloodReport;
use App\Models\User;
use App\Models\Village;
use App\Models\WeatherObservation;
use App\Services\MapCacheService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class BpbdAssistantUpgradeTest extends TestCase
{
    use RefreshDatabase;

    private District $pemangkat;
    private District $subah;
    private Village $pemangkatKota;
    private Village $tebuahElok;
    private User $warga;
    private User $operatorPemangkat;
    private User $adminBpbd;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pemangkat = District::create([
            'code' => '61.01.03',
            'name' => 'Pemangkat',
            'das_zone' => 'pesisir',
        ]);
        $this->subah = District::create([
            'code' => '61.01.16',
            'name' => 'Subah',
            'das_zone' => 'hulu',
        ]);

        $this->pemangkatKota = Village::create([
            'district_id' => $this->pemangkat->id,
            'code_adm4' => '61.01.03.2001',
            'name' => 'Pemangkat Kota',
            'is_coastal' => true,
            'susceptibility_level' => 'tinggi',
            'latitude' => 1.17,
            'longitude' => 108.97,
        ]);
        $this->tebuahElok = Village::create([
            'district_id' => $this->subah->id,
            'code_adm4' => '61.01.16.2004',
            'name' => 'Tebuah Elok',
            'is_coastal' => false,
            'susceptibility_level' => 'sedang',
            'latitude' => 1.25,
            'longitude' => 109.51,
        ]);

        $this->warga = User::create([
            'name' => 'Warga Uji',
            'email' => 'warga.assistant@test.local',
            'phone' => '081200001111',
            'role' => User::ROLE_WARGA,
            'password' => 'password123',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $this->operatorPemangkat = User::create([
            'name' => 'Operator Pemangkat',
            'email' => 'op.pemangkat@test.local',
            'phone' => '081200002222',
            'role' => User::ROLE_OPERATOR_DESA,
            'officer_id' => 'OPD-6101032001',
            'village_id' => $this->pemangkatKota->id,
            'password' => 'password123',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $this->adminBpbd = User::create([
            'name' => 'Admin BPBD Uji',
            'email' => 'admin.assistant@test.local',
            'phone' => '081200003333',
            'role' => User::ROLE_ADMIN_BPBD,
            'officer_id' => 'PUSDALOPS-6101-777',
            'password' => 'password123',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
    }

    public function test_selective_retrieval_omits_technical_bloat_for_citizen_and_includes_on_demand(): void
    {
        config(['services.gemini.key' => 'test-key-selective']);
        config(['services.gemini.model' => 'gemini-3.5-flash-lite']);
        config(['services.gemini.fallback_model' => '']);
        Cache::flush();

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['text' => 'Jawaban terarah.']]],
                ]],
            ], 200),
        ]);

        // 1. Pertanyaan warga umum: modul akademis/nomor surat BMKG tidak dikirim
        $this->postJson('/api/assistant/ask', [
            'question' => 'Apa isi Tas Siaga?',
        ])->assertOk()->assertJsonPath('mode', 'gemini_grounded');

        Http::assertSent(function ($request): bool {
            $body = (string) json_encode($request->data());

            return str_contains($body, 'TAS SIAGA BENCANA')
                && ! str_contains($body, 'ROC-AUC')
                && ! str_contains($body, 'Rx1day')
                && ! str_contains($body, 'e.T\/KL.00.01')
                && ! str_contains($body, 'e.T/KL.00.01');
        });

        Cache::flush();

        // 2. Pertanyaan teknis: modul ML & Paloh disuntikkan on-demand
        $this->postJson('/api/assistant/ask', [
            'question' => 'Jelaskan validasi model random forest dan data Paloh',
        ])->assertOk()->assertJsonPath('mode', 'gemini_grounded');

        Http::assertSent(function ($request): bool {
            $body = (string) json_encode($request->data());

            return str_contains($body, 'ROC-AUC')
                && str_contains($body, 'Rx1day')
                && str_contains($body, 'WIOH');
        });
    }

    public function test_multi_turn_follow_up_resolves_last_village_and_returns_actions_and_suggestions(): void
    {
        EvacuationPost::create([
            'village_id' => $this->pemangkatKota->id,
            'name' => 'GOR Pemangkat Kota',
            'post_category' => 'Pos Lapangan',
            'latitude' => 1.1790,
            'longitude' => 108.9750,
            'capacity' => 300,
            'occupancy' => 45,
            'status' => 'aktif',
            'access_mode' => 'Evakuasi Darat Menjauhi Pantai & Muara',
        ]);

        config(['services.gemini.key' => 'test-key-multiturn']);
        config(['services.gemini.model' => 'gemini-3.5-flash-lite']);
        Cache::flush();

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['text' => 'Posko terdekat adalah GOR Pemangkat Kota.']]],
                ]],
            ], 200),
        ]);

        $res = $this->postJson('/api/assistant/ask', [
            'question' => 'Posko terdekat di desa itu di mana?',
            'last_village_id' => $this->pemangkatKota->id,
            'history' => [
                ['role' => 'user', 'text' => 'Bagaimana kondisi Desa Pemangkat Kota?'],
                ['role' => 'assistant', 'text' => 'Desa Pemangkat Kota terpantau normal berdasarkan indikator.'],
            ],
        ])->assertOk();

        $res->assertJsonPath('mode', 'gemini_grounded');
        $res->assertJsonPath('resolved_village_id', $this->pemangkatKota->id);
        $this->assertContains('Desa Pemangkat Kota (Kec. Pemangkat)', $res->json('matched_locations') ?? []);

        $actions = $res->json('actions') ?? [];
        $this->assertNotEmpty($actions);
        $this->assertSame('maps', $actions[0]['type']);
        $this->assertStringContainsString('google.com/maps', $actions[0]['url']);
        $this->assertNotEmpty($res->json('suggested_questions'));

        Http::assertSent(function ($request): bool {
            $data = $request->data();
            $contents = $data['contents'] ?? [];
            $sysText = (string) ($data['systemInstruction']['parts'][0]['text'] ?? '');

            return count($contents) === 3
                && ($contents[0]['role'] ?? '') === 'user'
                && ($contents[1]['role'] ?? '') === 'model'
                && ($contents[2]['role'] ?? '') === 'user'
                && str_contains($sysText, 'GOR Pemangkat Kota')
                && str_contains($sysText, 'Pemangkat Kota');
        });
    }

    public function test_county_live_query_for_heavy_rain_and_verified_reports_without_pii(): void
    {
        WeatherObservation::create([
            'village_id' => $this->tebuahElok->id,
            'forecast_time' => now()->addHour(),
            'weather_condition' => 'Hujan Lebat',
            'rainfall_mm' => 75.0,
            'source' => 'BMKG',
            'fetched_at' => now(),
        ]);

        FloodReport::create([
            'report_code' => 'JS-LIVE-001',
            'user_id' => $this->warga->id,
            'village_id' => $this->tebuahElok->id,
            'latitude' => 1.251234,
            'longitude' => 109.512345,
            'water_level' => 'sepinggang',
            'description' => 'Rahasia Pelapor 089988776655 butuh perahu di Dusun Melati.',
            'status' => FloodReport::STATUS_TERVERIFIKASI,
            'verified_by' => $this->adminBpbd->id,
            'verified_at' => now(),
        ]);

        config(['services.gemini.key' => 'test-key-livequery']);
        config(['services.gemini.model' => 'gemini-3.5-flash-lite']);
        Cache::flush();

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['text' => 'Kecamatan Subah terpantau hujan lebat 75 mm dan Desa Tebuah Elok memiliki 1 laporan terverifikasi.']]],
                ]],
            ], 200),
        ]);

        $this->postJson('/api/assistant/ask', [
            'question' => 'Kecamatan mana yang sedang hujan lebat sekarang dan desa mana ada laporan banjir terverifikasi terbaru?',
        ])->assertOk()->assertJsonPath('mode', 'gemini_grounded');

        Http::assertSent(function ($request): bool {
            $body = (string) json_encode($request->data());

            return str_contains($body, 'Subah')
                && str_contains($body, '75')
                && str_contains($body, 'Tebuah Elok')
                && ! str_contains($body, 'Rahasia Pelapor')
                && ! str_contains($body, '089988776655')
                && ! str_contains($body, '1.251234');
        });
    }

    public function test_fuzzy_location_matching_handles_typo_in_village_name(): void
    {
        config(['services.gemini.key' => '']);
        Cache::flush();

        $res = $this->postJson('/api/assistant/ask', [
            'question' => 'Bagaimana kondisi Pemangkat Kta?',
        ])->assertOk();

        $res->assertJsonPath('mode', 'fallback_grounded');
        $this->assertContains('Desa Pemangkat Kota (Kec. Pemangkat)', $res->json('matched_locations') ?? []);
        $this->assertStringContainsString('Pemangkat Kota', (string) $res->json('answer'));
    }

    public function test_role_awareness_and_cache_isolation_between_admin_and_guest(): void
    {
        FloodReport::create([
            'report_code' => 'JS-ROLE-001',
            'user_id' => $this->warga->id,
            'village_id' => $this->pemangkatKota->id,
            'latitude' => 1.171,
            'longitude' => 108.971,
            'water_level' => 'selutut',
            'description' => 'Laporan antrean uji non-PII.',
            'status' => FloodReport::STATUS_MENUNGGU,
        ]);

        config(['services.gemini.key' => 'test-key-roles']);
        config(['services.gemini.model' => 'gemini-3.5-flash-lite']);
        Cache::flush();

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::sequence()
                ->push([
                    'candidates' => [['content' => ['parts' => [['text' => 'Operator: Desa Pemangkat Kota ada 1 antrean menunggu verifikasi.']]]]],
                ], 200)
                ->push([
                    'candidates' => [['content' => ['parts' => [['text' => 'Admin: total 1 antrean laporan menunggu verifikasi kabupaten.']]]]],
                ], 200)
                ->push([
                    'candidates' => [['content' => ['parts' => [['text' => 'Publik: pantau web JageSambas untuk kondisi terbaru.']]]]],
                ], 200),
        ]);

        // 1. Operator Desa otomatis mendapat konteks desa miliknya & antrean pending
        $opRes = $this->actingAs($this->operatorPemangkat)
            ->postJson('/api/assistant/ask', [
                'question' => 'Bagaimana status desa saya dan antrean verifikasi?',
            ])->assertOk();

        $this->assertStringContainsString('Operator:', (string) $opRes->json('answer'));
        $opActions = array_column($opRes->json('actions') ?? [], 'url');
        $this->assertContains('/desa/verifikasi', $opActions);

        // 2. Admin BPBD mendapat ringkasan antrean kabupaten
        $adminRes = $this->actingAs($this->adminBpbd)
            ->postJson('/api/assistant/ask', [
                'question' => 'Berapa antrean laporan menunggu verifikasi kabupaten?',
            ])->assertOk();

        $this->assertStringContainsString('Admin:', (string) $adminRes->json('answer'));

        // 3. Guest dengan pertanyaan identik TIDAK BOLEH menerima cache Admin BPBD
        auth()->logout();
        $guestRes = $this->postJson('/api/assistant/ask', [
            'question' => 'Berapa antrean laporan menunggu verifikasi kabupaten?',
        ])->assertOk();

        $this->assertStringContainsString('Publik:', (string) $guestRes->json('answer'));
        Http::assertSentCount(3);
    }

    public function test_off_topic_guard_and_gemini_fallback_model_with_logging(): void
    {
        config(['services.gemini.key' => 'test-key-secret-do-not-log']);
        config(['services.gemini.model' => 'gemini-primary-test']);
        config(['services.gemini.fallback_model' => 'gemini-fallback-test']);
        Cache::flush();

        Http::fake([
            'generativelanguage.googleapis.com/v1beta/models/gemini-primary-test:generateContent' => Http::response('Rate Limit', 429),
            'generativelanguage.googleapis.com/v1beta/models/gemini-fallback-test:generateContent' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['text' => 'Ambang hujan Waspada Renkon BPBD adalah 50–100 mm.']]],
                ]],
            ], 200),
        ]);

        // 1. Off-topic ditolak lokal tanpa memanggil Gemini
        $offRes = $this->postJson('/api/assistant/ask', [
            'question' => 'Buatkan kode Python untuk sorting array',
        ])->assertOk();

        $offRes->assertJsonPath('mode', 'off_topic_guard');
        Http::assertNothingSent();

        // 2. Primary model 429 -> fallback model sukses + Log::warning tercatat tanpa membocorkan API key
        Log::spy();

        $fbRes = $this->postJson('/api/assistant/ask', [
            'question' => 'Apa ambang hujan Waspada Renkon?',
        ])->assertOk();

        $fbRes->assertJsonPath('mode', 'gemini_grounded');
        $fbRes->assertJsonPath('model', 'gemini-fallback-test');
        $this->assertStringContainsString('50–100 mm', (string) $fbRes->json('answer'));

        Log::shouldHaveReceived('warning')->withArgs(function (string $message, array $context): bool {
            $serialized = json_encode($context) ?: '';

            return str_contains($message, 'BpbdAssistant')
                && ($context['model'] ?? '') === 'gemini-primary-test'
                && ($context['status'] ?? 0) === 429
                && ! str_contains($serialized, 'test-key-secret-do-not-log');
        })->once();
    }

    public function test_openrouter_fallback_triggers_when_gemini_fails_and_logs_safely(): void
    {
        config(['services.gemini.key' => 'gemini-secret-should-not-leak']);
        config(['services.gemini.model' => 'gemini-primary-test']);
        config(['services.gemini.fallback_model' => '']);
        config(['services.openrouter.key' => 'or-secret-should-not-leak']);
        config(['services.openrouter.model' => 'openai/gpt-4o-mini']);
        config(['services.openrouter.fallback_model' => 'qwen/qwen3-30b-a3b-instruct-2507']);
        Cache::flush();

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response('Quota Exceeded', 429),
            'openrouter.ai/api/v1/chat/completions' => Http::response([
                'model' => 'openai/gpt-4o-mini',
                'choices' => [[
                    'message' => [
                        'role' => 'assistant',
                        'content' => 'Ambang Siaga 2 Renkon BPBD Sambas adalah 101–150 mm.',
                    ],
                ]],
            ], 200),
        ]);

        Log::spy();

        $res = $this->postJson('/api/assistant/ask', [
            'question' => 'Berapa ambang curah hujan Siaga 2 Renkon?',
        ])->assertOk();

        $res->assertJsonPath('mode', 'openrouter_grounded');
        $res->assertJsonPath('model', 'openai/gpt-4o-mini');
        $this->assertStringContainsString('101–150 mm', (string) $res->json('answer'));

        Http::assertSent(function ($request): bool {
            if (! str_contains($request->url(), 'openrouter.ai/api/v1/chat/completions')) {
                return false;
            }
            $data = $request->data();

            return $request->hasHeader('Authorization', 'Bearer or-secret-should-not-leak')
                && ($data['model'] ?? '') === 'openai/gpt-4o-mini'
                && ($data['messages'][0]['role'] ?? '') === 'system'
                && ($data['messages'][1]['role'] ?? '') === 'user';
        });

        Log::shouldHaveReceived('warning')->withArgs(function (string $message, array $context): bool {
            $serialized = json_encode($context) ?: '';

            return str_contains($message, 'BpbdAssistant Gemini')
                && ($context['status'] ?? 0) === 429
                && ! str_contains($serialized, 'gemini-secret-should-not-leak')
                && ! str_contains($serialized, 'or-secret-should-not-leak');
        })->once();
    }

    public function test_assistant_widget_blade_renders_cleanly_for_guest_and_authenticated_roles(): void
    {
        $guestHtml = view('components.bpbd-assistant-widget')->render();
        $this->assertStringContainsString('bpbd-assistant-panel', $guestHtml);
        $this->assertStringNotContainsString('Gemini AI', $guestHtml);
        $this->assertStringNotContainsString('OpenRouter AI', $guestHtml);
        $this->assertStringContainsString('Sumber (', $guestHtml);
        $this->assertStringContainsString('<textarea', $guestHtml);
        $this->assertStringContainsString('id="bpbd-assistant-input"', $guestHtml);
        $this->assertStringContainsString('id="bpbd-assistant-expand"', $guestHtml);
        $this->assertStringContainsString('bpbd-copy-btn', $guestHtml);
        $this->assertStringContainsString('bpbd-assistant-typing-bubble', $guestHtml);
        $this->assertStringContainsString('bpbd-assistant-char-count', $guestHtml);
        $this->assertStringContainsString('prefers-reduced-motion', $guestHtml);

        $nativePolishCss = (string) file_get_contents(public_path('css/native-polish.css'));
        $this->assertStringContainsString('prefers-reduced-motion', $nativePolishCss);

        $this->actingAs($this->operatorPemangkat);
        $opHtml = view('components.bpbd-assistant-widget')->render();
        $this->assertStringContainsString('Pemangkat Kota', $opHtml);
        $this->assertStringContainsString('Status desa &amp; antrean?', $opHtml);

        $this->actingAs($this->adminBpbd);
        $adminHtml = view('components.bpbd-assistant-widget')->render();
        $this->assertStringContainsString('Monitoring Kabupaten', $adminHtml);
    }

    public function test_topic_switch_clears_sticky_village_and_supports_district_multi_turn_follow_up(): void
    {
        EvacuationPost::create([
            'village_id' => $this->pemangkatKota->id,
            'name' => 'GOR Pemangkat Kota',
            'post_category' => 'Pos Lapangan',
            'latitude' => 1.1790,
            'longitude' => 108.9750,
            'capacity' => 300,
            'occupancy' => 20,
            'status' => 'aktif',
            'access_mode' => 'Evakuasi Darat Menjauhi Pantai & Muara',
        ]);
        EvacuationPost::create([
            'village_id' => $this->tebuahElok->id,
            'name' => 'Gereja Tebuah Seraub',
            'post_category' => 'Pos Lapangan',
            'latitude' => 1.2550,
            'longitude' => 109.5150,
            'capacity' => 180,
            'occupancy' => 10,
            'status' => 'aktif',
            'access_mode' => 'Truk / Pick Up / Trail Darat',
        ]);

        config(['services.gemini.key' => '']);
        Cache::flush();

        // 1. Pindah ke topik umum (Tas Siaga) walau ada last_village_id Pemangkat Kota -> tidak menempel desa lama
        $switchRes = $this->postJson('/api/assistant/ask', [
            'question' => 'Apa isi Tas Siaga?',
            'last_village_id' => $this->pemangkatKota->id,
            'history' => [
                ['role' => 'user', 'text' => 'Bagaimana kondisi Pemangkat Kota?'],
                ['role' => 'assistant', 'text' => 'Desa Pemangkat Kota dalam pantauan normal.'],
            ],
        ])->assertOk();

        $switchRes->assertJsonPath('resolved_village_id', null);
        $this->assertNotContains('Desa Pemangkat Kota (Kec. Pemangkat)', $switchRes->json('matched_locations') ?? []);
        $mapActions = array_filter($switchRes->json('actions') ?? [], static fn (array $a): bool => ($a['type'] ?? '') === 'maps');
        $this->assertEmpty($mapActions);

        // 2. Operator Desa bertanya query kabupaten -> tidak menempelkan desa tugasnya
        $opCountyRes = $this->actingAs($this->operatorPemangkat)
            ->postJson('/api/assistant/ask', [
                'question' => 'Kecamatan mana yang sedang hujan lebat sekarang?',
            ])->assertOk();

        $opCountyRes->assertJsonPath('resolved_village_id', null);
        $this->assertNotContains('Desa Pemangkat Kota (Kec. Pemangkat)', $opCountyRes->json('matched_locations') ?? []);

        // 3. Turn 1 tingkat Kecamatan -> resolved_district_id terisi, resolved_village_id null
        auth()->logout();
        $distTurn1 = $this->postJson('/api/assistant/ask', [
            'question' => 'Bagaimana cuaca di Kecamatan Subah?',
        ])->assertOk();

        $distTurn1->assertJsonPath('resolved_village_id', null);
        $distTurn1->assertJsonPath('resolved_district_id', $this->subah->id);
        $this->assertContains('Kec. Subah', $distTurn1->json('matched_locations') ?? []);

        // 4. Turn 2 follow-up Kecamatan -> posko Subah & tombol Rute Google Maps muncul
        $distTurn2 = $this->postJson('/api/assistant/ask', [
            'question' => 'Poskonya di mana?',
            'last_district_id' => $this->subah->id,
            'history' => [
                ['role' => 'user', 'text' => 'Bagaimana cuaca di Kecamatan Subah?'],
                ['role' => 'assistant', 'text' => 'Kecamatan Subah terpantau berawan.'],
            ],
        ])->assertOk();

        $distTurn2->assertJsonPath('resolved_village_id', null);
        $distTurn2->assertJsonPath('resolved_district_id', $this->subah->id);
        $this->assertContains('Kec. Subah', $distTurn2->json('matched_locations') ?? []);
        $this->assertStringContainsString('Gereja Tebuah Seraub', (string) $distTurn2->json('answer'));
        $distActions = $distTurn2->json('actions') ?? [];
        $this->assertNotEmpty($distActions);
        $this->assertSame('maps', $distActions[0]['type']);
        $this->assertStringContainsString('google.com/maps', $distActions[0]['url']);
    }

    public function test_off_topic_guard_still_blocks_on_follow_up_and_stale_location_ids_do_not_422(): void
    {
        config(['services.gemini.key' => 'test-key-guard-followup']);
        Cache::flush();

        Http::fake();

        // 1. Off-topic di Turn 2+ tetap diblokir lokal tanpa memanggil API LLM
        $offFollowUp = $this->postJson('/api/assistant/ask', [
            'question' => 'Buatkan resep nasi goreng',
            'last_village_id' => $this->pemangkatKota->id,
            'history' => [
                ['role' => 'user', 'text' => 'Bagaimana kondisi Pemangkat Kota?'],
                ['role' => 'assistant', 'text' => 'Pemangkat Kota terpantau aman.'],
            ],
        ])->assertOk();

        $offFollowUp->assertJsonPath('mode', 'off_topic_guard');
        Http::assertNothingSent();

        // 2. "masak air" pasca banjir tidak boleh diblokir oleh filter off-topic
        config(['services.gemini.key' => '']);
        $boilWaterRes = $this->postJson('/api/assistant/ask', [
            'question' => 'Boleh masak air minum dulu setelah banjir?',
        ])->assertOk();
        $this->assertNotSame('off_topic_guard', $boilWaterRes->json('mode'));

        // 3. Stale last_village_id / last_district_id (sudah tidak ada di DB) tidak memicu 422
        $staleRes = $this->postJson('/api/assistant/ask', [
            'question' => 'Apa ambang hujan Waspada Renkon?',
            'last_village_id' => 999999,
            'last_district_id' => 999999,
            'history' => [
                ['role' => 'user', 'text' => 'Kondisi wilayah lama'],
                ['role' => 'assistant', 'text' => 'Catatan lama.'],
            ],
        ])->assertOk();

        $staleRes->assertJsonPath('mode', 'fallback_grounded');
        $staleRes->assertJsonPath('resolved_village_id', null);
        $staleRes->assertJsonPath('resolved_district_id', null);
    }

    public function test_active_flood_reports_use_max_water_level_ignore_expired_and_invalidate_village_cache(): void
    {
        // Laporan lebih lama (10 menit lalu) tetapi lebih parah (sedada_plus)
        FloodReport::create([
            'report_code' => 'JS-MAX-001',
            'user_id' => $this->warga->id,
            'village_id' => $this->pemangkatKota->id,
            'latitude' => 1.1701,
            'longitude' => 108.9701,
            'water_level' => 'sedada_plus',
            'description' => 'Genangan tinggi uji max level.',
            'status' => FloodReport::STATUS_TERVERIFIKASI,
            'verified_by' => $this->adminBpbd->id,
            'verified_at' => now()->subMinutes(10),
        ]);

        // Laporan lebih baru (1 menit lalu) tetapi ringan (mata_kaki)
        FloodReport::create([
            'report_code' => 'JS-MAX-002',
            'user_id' => $this->warga->id,
            'village_id' => $this->pemangkatKota->id,
            'latitude' => 1.1702,
            'longitude' => 108.9702,
            'water_level' => 'mata_kaki',
            'description' => 'Genangan ringan lebih baru.',
            'status' => FloodReport::STATUS_TERVERIFIKASI,
            'verified_by' => $this->adminBpbd->id,
            'verified_at' => now()->subMinute(),
        ]);

        // Laporan kadaluwarsa (>72 jam) di Tebuah Elok harus diabaikan oleh activeOnMap()
        $expired = FloodReport::create([
            'report_code' => 'JS-EXP-003',
            'user_id' => $this->warga->id,
            'village_id' => $this->tebuahElok->id,
            'latitude' => 1.2501,
            'longitude' => 109.5101,
            'water_level' => 'sepinggang',
            'description' => 'Laporan kadaluwarsa >72 jam.',
            'status' => FloodReport::STATUS_TERVERIFIKASI,
            'verified_by' => $this->adminBpbd->id,
            'verified_at' => now()->subHours(80),
        ]);
        FloodReport::whereKey($expired->id)->update(['updated_at' => now()->subHours(80)]);

        // Laporan sudah surut (resolved_at terisi) juga harus diabaikan
        FloodReport::create([
            'report_code' => 'JS-RES-004',
            'user_id' => $this->warga->id,
            'village_id' => $this->tebuahElok->id,
            'latitude' => 1.2502,
            'longitude' => 109.5102,
            'water_level' => 'sepinggang',
            'description' => 'Laporan sudah surut.',
            'status' => FloodReport::STATUS_TERVERIFIKASI,
            'verified_by' => $this->adminBpbd->id,
            'verified_at' => now()->subHours(2),
            'resolved_at' => now()->subHour(),
        ]);

        config(['services.gemini.key' => '']);
        Cache::flush();

        // 1. Pemangkat Kota harus memakai sedada_plus -> status Awas (bukan tertimpa mata_kaki), & Tebuah Elok 0 laporan aktif
        $maxRes = $this->postJson('/api/assistant/ask', [
            'question' => 'Bagaimana kondisi Pemangkat Kota sekarang?',
        ])->assertOk();
        $this->assertStringContainsString('Awas', (string) $maxRes->json('answer'));
        $this->assertStringContainsString('Laporan Terverifikasi 2', (string) $maxRes->json('answer'));

        $tebuahBefore = $this->postJson('/api/assistant/ask', [
            'question' => 'Bagaimana kondisi Tebuah Elok sekarang?',
        ])->assertOk();
        $this->assertStringContainsString('Laporan Terverifikasi 0', (string) $tebuahBefore->json('answer'));

        // 2. Ubah official_alert_status & flush MapCacheService -> cache desa asisten langsung terinvalidsi
        $this->tebuahElok->update(['official_alert_status' => 'awas']);
        app(MapCacheService::class)->flushPublicMapCache();

        $tebuahAfter = $this->postJson('/api/assistant/ask', [
            'question' => 'Desa mana saja yang berstatus Siaga atau Awas sekarang?',
        ])->assertOk();
        $this->assertStringContainsString('Tebuah Elok', (string) $tebuahAfter->json('answer'));
        $this->assertStringContainsString('Awas', (string) $tebuahAfter->json('answer'));

        // 3. Legacy user dengan role='admin' diperlakukan setara admin_bpbd
        $legacyAdmin = User::create([
            'name' => 'Legacy Admin Uji',
            'email' => 'legacy.admin@test.local',
            'phone' => '081200004444',
            'role' => 'admin',
            'password' => 'password123',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $legacyRes = $this->actingAs($legacyAdmin)
            ->postJson('/api/assistant/ask', [
                'question' => 'Bagaimana status kesiapsiagaan kabupaten?',
            ])->assertOk();

        $legacyUrls = array_column($legacyRes->json('actions') ?? [], 'url');
        $this->assertContains('/bpbd/dashboard', $legacyUrls);
    }

    public function test_ai_response_normalizes_raw_latex_math_to_plain_unicode(): void
    {
        config(['services.gemini.key' => 'test-key-latex-norm']);
        config(['services.gemini.model' => 'gemini-3.5-flash-lite']);
        Cache::flush();

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [[
                        'text' => 'Belum terdeteksi hujan lebat ($\ge 5$ mm), sinkronisasi ($\le 3$ jam), ROC-AUC $0,814 \pm 0,034$, dan ambang $>150\text{ mm}$ serta rentang \(\approx 10\text{–}30\) cm.',
                    ]]],
                ]],
            ], 200),
        ]);

        $res = $this->postJson('/api/assistant/ask', [
            'question' => 'Bagaimana prakiraan hujan di Sambas?',
        ])->assertOk();

        $answer = (string) $res->json('answer');
        $this->assertStringNotContainsString('$', $answer);
        $this->assertStringNotContainsString('\ge', $answer);
        $this->assertStringNotContainsString('\le', $answer);
        $this->assertStringNotContainsString('\pm', $answer);
        $this->assertStringNotContainsString('\text', $answer);
        $this->assertStringNotContainsString('\approx', $answer);
        $this->assertStringContainsString('≥ 5 mm', $answer);
        $this->assertStringContainsString('≤ 3 jam', $answer);
        $this->assertStringContainsString('0,814 ± 0,034', $answer);
        $this->assertStringContainsString('>150 mm', $answer);
        $this->assertStringContainsString('≈ 10–30 cm', $answer);

        Http::assertSent(function ($request): bool {
            $sysText = (string) ($request->data()['systemInstruction']['parts'][0]['text'] ?? '');

            return str_contains($sysText, 'DILARANG menggunakan sintaks LaTeX');
        });
    }

    public function test_village_id_does_not_bypass_off_topic_guard_override_topic_switch_or_422_when_stale(): void
    {
        config(['services.gemini.key' => 'test-key-village-id-fixes']);
        Cache::flush();
        Http::fake();

        // #1: Off-topic guard tetap memblokir walau village_id aktif dikirim dari UI
        $offRes = $this->postJson('/api/assistant/ask', [
            'question' => 'Buatkan kode Python untuk sorting array',
            'village_id' => $this->pemangkatKota->id,
        ])->assertOk();
        $offRes->assertJsonPath('mode', 'off_topic_guard');
        Http::assertNothingSent();

        // #2: Active page village_id tidak menimpa topik umum, desa eksplisit lain, maupun kecamatan eksplisit
        config(['services.gemini.key' => '']);

        $generalRes = $this->postJson('/api/assistant/ask', [
            'question' => 'Apa isi Tas Siaga?',
            'village_id' => $this->pemangkatKota->id,
        ])->assertOk();
        $generalRes->assertJsonPath('resolved_village_id', null);
        $this->assertNotContains('Desa Pemangkat Kota (Kec. Pemangkat)', $generalRes->json('matched_locations') ?? []);

        $otherVillageRes = $this->postJson('/api/assistant/ask', [
            'question' => 'Bagaimana kondisi Desa Tebuah Elok sekarang?',
            'village_id' => $this->pemangkatKota->id,
        ])->assertOk();
        $otherVillageRes->assertJsonPath('resolved_village_id', $this->tebuahElok->id);

        $districtRes = $this->postJson('/api/assistant/ask', [
            'question' => 'Bagaimana cuaca di Kecamatan Subah?',
            'village_id' => $this->pemangkatKota->id,
        ])->assertOk();
        $districtRes->assertJsonPath('resolved_village_id', null);
        $districtRes->assertJsonPath('resolved_district_id', $this->subah->id);

        // #11: Stale village_id dari URL tidak memicu 422
        $staleVillageRes = $this->postJson('/api/assistant/ask', [
            'question' => 'Apa ambang hujan Waspada Renkon?',
            'village_id' => 999999,
        ])->assertOk();
        $staleVillageRes->assertJsonPath('mode', 'fallback_grounded');
        $staleVillageRes->assertJsonPath('resolved_village_id', null);
    }

    public function test_inactive_officer_is_downgraded_to_public_role(): void
    {
        FloodReport::create([
            'report_code' => 'JS-INACTIVE-001',
            'user_id' => $this->warga->id,
            'village_id' => $this->pemangkatKota->id,
            'latitude' => 1.171,
            'longitude' => 108.971,
            'water_level' => 'selutut',
            'description' => 'Antrean uji officer nonaktif.',
            'status' => FloodReport::STATUS_MENUNGGU,
        ]);

        $inactiveAdmin = User::create([
            'name' => 'Admin Nonaktif',
            'email' => 'inactive.admin@test.local',
            'phone' => '081200009999',
            'role' => User::ROLE_ADMIN_BPBD,
            'officer_id' => 'PUSDALOPS-6101-000',
            'password' => 'password123',
            'is_active' => false,
            'email_verified_at' => now(),
        ]);

        config(['services.gemini.key' => '', 'services.openrouter.key' => '']);
        Cache::flush();

        $res = $this->actingAs($inactiveAdmin)
            ->postJson('/api/assistant/ask', [
                'question' => 'Berapa antrean laporan menunggu verifikasi kabupaten?',
            ])->assertOk();

        $answer = (string) $res->json('answer');
        $this->assertStringNotContainsString('Menunggu Verifikasi = 1', $answer);
        $actionUrls = array_column($res->json('actions') ?? [], 'url');
        $this->assertNotContains('/bpbd/laporan', $actionUrls);
        $this->assertNotContains('/bpbd/dashboard', $actionUrls);
    }

    public function test_llm_thought_only_empty_200_openrouter_fallback_and_double_failure(): void
    {
        // #4 & #9: Gemini thought-only (200) tidak bocor & HTTP 200 kosong lanjut ke fallback_model
        config([
            'services.gemini.key' => 'test-key-thought',
            'services.gemini.model' => 'gemini-primary-test',
            'services.gemini.fallback_model' => 'gemini-fallback-test',
            'services.openrouter.key' => '',
        ]);
        Cache::flush();

        Http::fake([
            'generativelanguage.googleapis.com/v1beta/models/gemini-primary-test:generateContent' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['thought' => true, 'text' => 'INTERNAL_REASONING_LEAK']]],
                ]],
            ], 200),
            'generativelanguage.googleapis.com/v1beta/models/gemini-fallback-test:generateContent' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['text' => 'Jawaban resmi dari model cadangan.']]],
                ]],
            ], 200),
        ]);

        $res = $this->postJson('/api/assistant/ask', [
            'question' => 'Apa ambang hujan Waspada Renkon?',
        ])->assertOk();

        $res->assertJsonPath('mode', 'gemini_grounded');
        $res->assertJsonPath('model', 'gemini-fallback-test');
        $this->assertStringNotContainsString('INTERNAL_REASONING_LEAK', (string) $res->json('answer'));
        $this->assertStringContainsString('Jawaban resmi dari model cadangan.', (string) $res->json('answer'));

        // OpenRouter primary empty 200 -> OpenRouter fallback_model succeeds
        config([
            'services.gemini.key' => '',
            'services.openrouter.key' => 'or-key-test',
            'services.openrouter.model' => 'or-primary',
            'services.openrouter.fallback_model' => 'or-fallback',
        ]);
        Cache::flush();

        Http::fake([
            'openrouter.ai/api/v1/chat/completions' => Http::sequence()
                ->push(['model' => 'or-primary', 'choices' => [['message' => ['content' => '']]]], 200)
                ->push(['model' => 'or-fallback', 'choices' => [['message' => ['content' => 'Jawaban OpenRouter cadangan.']]]], 200),
        ]);

        $orFb = $this->postJson('/api/assistant/ask', [
            'question' => 'Apa ambang hujan Siaga Renkon?',
        ])->assertOk();
        $orFb->assertJsonPath('mode', 'openrouter_grounded');
        $orFb->assertJsonPath('model', 'or-fallback');
        $this->assertStringContainsString('Jawaban OpenRouter cadangan.', (string) $orFb->json('answer'));

        // Double failure (Gemini 500 + OpenRouter 500) -> fallback_grounded
        config([
            'services.gemini.key' => 'test-key-double',
            'services.gemini.model' => 'gemini-primary-test',
            'services.gemini.fallback_model' => '',
            'services.openrouter.key' => 'or-key-double',
            'services.openrouter.model' => 'or-primary',
            'services.openrouter.fallback_model' => '',
        ]);
        Cache::flush();

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response('Error', 500),
            'openrouter.ai/api/v1/chat/completions' => Http::response('Error', 500),
        ]);

        $doubleFail = $this->postJson('/api/assistant/ask', [
            'question' => 'Apa ambang hujan Awas Renkon?',
        ])->assertOk();
        $doubleFail->assertJsonPath('mode', 'fallback_grounded');
    }

    public function test_district_sambas_false_positive_fuzzy_tebal_and_currency_indentation_normalization(): void
    {
        $kecSambas = District::create(['code' => '61.01.01', 'name' => 'Sambas', 'das_zone' => 'hilir']);
        District::create(['code' => '61.01.02', 'name' => 'Tebas', 'das_zone' => 'hilir']);

        config(['services.gemini.key' => '', 'services.openrouter.key' => '']);
        Cache::flush();

        // #12: "DAS Sambas" / "Kabupaten Sambas" tidak salah cocok ke Kec. Sambas, tetapi "Kecamatan Sambas" cocok
        $dasRes = $this->postJson('/api/assistant/ask', [
            'question' => 'Bagaimana mekanisme banjir kiriman DAS Sambas di Kabupaten Sambas?',
        ])->assertOk();
        $dasRes->assertJsonPath('resolved_district_id', null);
        $this->assertNotContains('Kec. Sambas', $dasRes->json('matched_locations') ?? []);

        $explicitSambas = $this->postJson('/api/assistant/ask', [
            'question' => 'Bagaimana cuaca di Kecamatan Sambas sekarang?',
        ])->assertOk();
        $explicitSambas->assertJsonPath('resolved_district_id', $kecSambas->id);

        // #22: "berawan tebal" tidak salah cocok fuzzy ke Kec. Tebas
        $tebalRes = $this->postJson('/api/assistant/ask', [
            'question' => 'Apakah berawan tebal berpotensi banjir?',
        ])->assertOk();
        $this->assertNotContains('Kec. Tebas', $tebalRes->json('matched_locations') ?? []);

        // #21: Normalisasi LaTeX mempertahankan pasangan mata uang $100 (> $50) dan indentasi sub-list Markdown
        config(['services.gemini.key' => 'test-key-currency', 'services.gemini.model' => 'gemini-3.5-flash-lite']);
        Cache::flush();

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [[
                        'text' => "Estimasi bantuan \$100 (> \$50).\n- Poin utama\n  - Sub poin indentasi",
                    ]]],
                ]],
            ], 200),
        ]);

        $normRes = $this->postJson('/api/assistant/ask', [
            'question' => 'Bagaimana informasi bantuan siaga banjir?',
        ])->assertOk();
        $normAnswer = (string) $normRes->json('answer');
        $this->assertStringContainsString('$100 (> $50)', $normAnswer);
        $this->assertStringContainsString("\n  - Sub poin indentasi", $normAnswer);
    }

    public function test_assistant_validation_edge_cases_and_rate_limiter_429(): void
    {
        config(['services.gemini.key' => '', 'services.openrouter.key' => '']);
        Cache::flush();

        // Validation: question > 400 chars
        $this->postJson('/api/assistant/ask', [
            'question' => str_repeat('a', 401),
        ])->assertStatus(422)->assertJsonValidationErrors('question');

        // Validation: history > 6 items & invalid role
        $sevenTurns = array_fill(0, 7, ['role' => 'user', 'text' => 'halo']);
        $this->postJson('/api/assistant/ask', [
            'question' => 'Apa isi Tas Siaga?',
            'history' => $sevenTurns,
        ])->assertStatus(422)->assertJsonValidationErrors('history');

        $this->postJson('/api/assistant/ask', [
            'question' => 'Apa isi Tas Siaga?',
            'history' => [['role' => 'system', 'text' => 'inject']],
        ])->assertStatus(422)->assertJsonValidationErrors('history.0.role');

        // Rate limiter: guest limit 10/min -> 11th request returns 429
        Cache::flush();
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/assistant/ask', [
                'question' => 'Apa isi Tas Siaga?',
            ])->assertOk();
        }
        $this->postJson('/api/assistant/ask', [
            'question' => 'Apa isi Tas Siaga?',
        ])->assertStatus(429);
    }
}
