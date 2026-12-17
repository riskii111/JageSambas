<?php

namespace App\Services;

use App\Models\User;
use App\Services\Assistant\AssistantFallbackPresenter;
use App\Services\Assistant\AssistantLiveContextBuilder;
use App\Services\Assistant\AssistantLlmClient;
use App\Services\Assistant\AssistantLocationResolver;
use App\Support\BpbdKnowledgeBase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class BpbdKnowledgeAssistantService
{
    public function __construct(
        private readonly MapCacheService $mapCache,
        private readonly AssistantLocationResolver $locationResolver,
        private readonly AssistantLiveContextBuilder $contextBuilder,
        private readonly AssistantLlmClient $llmClient,
        private readonly AssistantFallbackPresenter $presenter,
    ) {}

    /**
     * Jawab pertanyaan kebencanaan warga/petugas secara terarah (grounded) pada modul resmi BPBD
     * dan data non-PII terkini di database dengan dukungan multi-turn & role-awareness.
     *
     * @param array<int, array<string, mixed>> $history
     */
    public function ask(
        string $question,
        ?int $villageId = null,
        ?User $user = null,
        array $history = [],
        ?int $lastVillageId = null,
        ?int $lastDistrictId = null,
    ): array {
        $activeUser = ($user && $user->is_active) ? $user : null;
        $role = $this->resolveUserRole($activeUser);
        $sanitizedHistory = $this->sanitizeHistory($history);
        $hasFollowUpContext = ! empty($sanitizedHistory) || $lastVillageId !== null || $lastDistrictId !== null;
        $normalizedQuestion = mb_strtolower((string) preg_replace('/\s+/', ' ', trim($question)));

        [$districts, $villages] = $this->contextBuilder->loadReferenceLocations();
        $explicitLocationInQuestion = $this->locationResolver->questionMentionsAnyLocation($question, $villages, $districts);

        // Pre-filter konservatif untuk pertanyaan yang jelas di luar domain kebencanaan Sambas
        $sectionsForOffTopicCheck = BpbdKnowledgeBase::selectRelevantSections(
            $question,
            $role,
            $explicitLocationInQuestion
        );
        $sectionIdsForCheck = array_map(static fn (array $s): string => $s['id'], $sectionsForOffTopicCheck);
        if (BpbdKnowledgeBase::isClearlyOffTopic($question, $explicitLocationInQuestion, $sectionIdsForCheck, $hasFollowUpContext)) {
            return [
                'answer' => 'Maaf, saya adalah **Asisten Siaga BPBD Kabupaten Sambas** yang khusus membantu informasi kesiapsiagaan banjir, prakiraan cuaca BMKG, pasang surut pesisir, posko evakuasi, serta alur pelaporan di WebGIS JageSambas. Silakan ajukan pertanyaan terkait kebencanaan atau kondisi wilayah di Kabupaten Sambas.',
                'mode' => 'off_topic_guard',
                'model' => 'guardrail-lokal',
                'sources' => ['Renkon Banjir BPBD 2026–2028'],
                'matched_locations' => [],
                'resolved_village_id' => $lastVillageId,
                'resolved_district_id' => $lastDistrictId,
                'actions' => $this->presenter->buildActions($question, ['matched_villages' => [], 'matched_districts' => [], 'available_posts_summary' => []], $role, true),
                'suggested_questions' => [
                    'Kecamatan mana yang sedang hujan lebat sekarang?',
                    'Apa ambang hujan Waspada, Siaga, dan Awas?',
                    'Bagaimana panduan Tas Siaga dan evakuasi banjir?',
                ],
            ];
        }

        // Resolusi konteks desa/kecamatan efektif tanpa membuat lokasi lama menempel pada topik umum
        $effectiveVillageId = $this->locationResolver->resolveEffectiveVillageId(
            $question,
            $villageId,
            $activeUser,
            $sanitizedHistory,
            $lastVillageId,
            $lastDistrictId,
            $explicitLocationInQuestion,
            $villages
        );
        $effectiveDistrictId = $this->locationResolver->resolveEffectiveDistrictId(
            $question,
            $effectiveVillageId,
            $sanitizedHistory,
            $lastDistrictId,
            $explicitLocationInQuestion,
            $districts
        );

        $canUseCache = empty($sanitizedHistory);
        $cacheKey = null;
        if ($canUseCache) {
            $roleOpsSuffix = in_array($role, ['operator_desa', 'admin_bpbd'], true)
                ? ':' . $this->contextBuilder->roleOperationalCacheFingerprint($role, $activeUser)
                : '';
            $cacheKey = 'assistant_ask_v' . $this->mapCache->cacheVersion()
                . ':' . $role
                . ':' . ($activeUser?->village_id ?? 0)
                . ':' . ($effectiveVillageId ?? 0)
                . ':' . ($effectiveDistrictId ?? 0)
                . $roleOpsSuffix
                . ':' . md5($normalizedQuestion);

            $cached = Cache::get($cacheKey);
            if (is_array($cached)) {
                return $cached;
            }
        }

        $live = $this->buildLiveContext($question, $effectiveVillageId, $activeUser, $role, $districts, $villages, $effectiveDistrictId);
        $hasLocationMatch = ! empty($live['matched_villages']) || ! empty($live['matched_districts']);
        $selectedSections = BpbdKnowledgeBase::selectRelevantSections($question, $role, $hasLocationMatch);
        $sources = $this->presenter->resolveSources($question, $selectedSections, $live);
        $resolvedVillageId = $live['matched_villages'][0]['id'] ?? null;
        $resolvedDistrictId = empty($live['matched_villages'])
            ? ($live['matched_districts'][0]['id'] ?? null)
            : null;

        $llmResult = $this->llmClient->generateAnswer(
            $question,
            $role,
            $selectedSections,
            $live['text'],
            $sanitizedHistory
        );
        if ($llmResult !== null) {
            return $this->finalizeAiResult(
                $llmResult['answer'],
                $llmResult['mode'],
                $llmResult['model'],
                $sources,
                $live,
                $resolvedVillageId,
                $resolvedDistrictId,
                $question,
                $role,
                $canUseCache,
                $cacheKey
            );
        }

        return [
            'answer' => $this->presenter->buildDeterministicFallback($question, $live, $selectedSections, $role),
            'mode' => 'fallback_grounded',
            'model' => 'knowledge-base-lokal',
            'sources' => $sources,
            'matched_locations' => $live['matched_locations'],
            'resolved_village_id' => $resolvedVillageId,
            'resolved_district_id' => $resolvedDistrictId,
            'actions' => $this->presenter->buildActions($question, $live, $role, true),
            'suggested_questions' => $this->presenter->buildSuggestedQuestions($question, $live, $role),
        ];
    }

    /**
     * Kumpulkan konteks basis data non-PII secara efisien untuk lokasi relevan, query live kabupaten, & ringkasan role.
     */
    public function buildLiveContext(
        string $question,
        ?int $villageId = null,
        ?User $user = null,
        ?string $role = null,
        ?Collection $prefetchedDistricts = null,
        ?Collection $prefetchedVillages = null,
        ?int $districtId = null,
    ): array {
        $activeUser = ($user && $user->is_active) ? $user : null;
        $resolvedRole = $role ?? $this->resolveUserRole($activeUser);

        return $this->contextBuilder->build(
            $question,
            $villageId,
            $activeUser,
            $resolvedRole,
            $prefetchedDistricts,
            $prefetchedVillages,
            $districtId
        );
    }

    private function resolveUserRole(?User $user): string
    {
        if (! $user || ! $user->is_active) {
            return 'public';
        }

        return match ($user->role) {
            User::ROLE_OPERATOR_DESA => User::ROLE_OPERATOR_DESA,
            User::ROLE_ADMIN_BPBD, 'admin' => User::ROLE_ADMIN_BPBD,
            default => User::ROLE_WARGA,
        };
    }

    /**
     * @param array<int, array<string, mixed>> $history
     * @return array<int, array{role: string, text: string}>
     */
    private function sanitizeHistory(array $history): array
    {
        $sanitized = [];
        foreach (array_slice($history, -6) as $item) {
            if (! is_array($item)) {
                continue;
            }
            $role = (string) ($item['role'] ?? '');
            $text = trim((string) ($item['text'] ?? ''));
            if (! in_array($role, ['user', 'assistant'], true) || $text === '') {
                continue;
            }
            $sanitized[] = [
                'role' => $role,
                'text' => mb_substr($text, 0, 400),
            ];
        }

        return $sanitized;
    }

    /**
     * @param array<int, string> $sources
     */
    private function finalizeAiResult(
        string $answerText,
        string $mode,
        string $model,
        array $sources,
        array $live,
        ?int $resolvedVillageId,
        ?int $resolvedDistrictId,
        string $question,
        string $role,
        bool $canUseCache,
        ?string $cacheKey,
    ): array {
        $result = [
            'answer' => $answerText,
            'mode' => $mode,
            'model' => $model,
            'sources' => $sources,
            'matched_locations' => $live['matched_locations'],
            'resolved_village_id' => $resolvedVillageId,
            'resolved_district_id' => $resolvedDistrictId,
            'actions' => $this->presenter->buildActions($question, $live, $role, false),
            'suggested_questions' => $this->presenter->buildSuggestedQuestions($question, $live, $role),
        ];

        if ($canUseCache && $cacheKey !== null) {
            $ttl = in_array($role, ['operator_desa', 'admin_bpbd'], true) ? 60 : 300;
            Cache::put($cacheKey, $result, $ttl);
        }

        return $result;
    }
}
