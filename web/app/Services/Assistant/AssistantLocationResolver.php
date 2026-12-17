<?php

namespace App\Services\Assistant;

use App\Models\District;
use App\Models\User;
use App\Models\Village;
use Illuminate\Support\Collection;

class AssistantLocationResolver
{
    private const FUZZY_STOPWORDS = [
        'bagaimana', 'sekarang', 'kecamatan', 'kabupaten', 'evakuasi', 'informasi',
        'peringatan', 'keselamatan', 'terdekat', 'terverifikasi', 'perkiraan',
        'prakiraan', 'banjir', 'hujan', 'cuaca', 'posko', 'waspada', 'siaga',
        'kondisi', 'status', 'laporan', 'warga', 'sambas', 'desa', 'mana',
        'berapa', 'kapasitas', 'okupansi', 'selamat', 'kiriman', 'hilir',
        'hulu', 'lebat', 'ekstrem', 'pasang', 'surut', 'pesisir', 'panduan',
        'tolong', 'bantu', 'beritahu', 'terbaru', 'tinggi', 'rendah', 'sedang',
        'tentang', 'apakah', 'dimana', 'adakah', 'daftar', 'sebutkan', 'jelaskan',
        'wilayah', 'daerah', 'ambang', 'batas', 'renkon', 'resmi', 'paling',
        'tebal', 'berawan', 'cerah', 'kabut', 'berkabut', 'asap', 'berasap',
        'petir', 'angin', 'gerimis', 'mendung', 'ringan',
    ];

    public function questionMentionsAnyLocation(string $question, Collection $villages, Collection $districts): bool
    {
        foreach ($villages as $v) {
            if (mb_strlen((string) $v->name) >= 3 && $this->mentionsName($question, (string) $v->name)) {
                return true;
            }
        }
        $districtQuestion = $this->stripCountySambasPhrases($question);
        foreach ($districts as $d) {
            if ($this->mentionsName($districtQuestion, (string) $d->name)) {
                return true;
            }
        }

        $dummyVillages = collect();
        $this->appendFuzzyMatches($question, $villages->filter(fn (Village $v) => mb_strlen((string) $v->name) >= 5), $dummyVillages, 1);
        if ($dummyVillages->isNotEmpty()) {
            return true;
        }

        $dummyDistricts = collect();
        $this->appendFuzzyMatches($districtQuestion, $districts, $dummyDistricts, 1);

        return $dummyDistricts->isNotEmpty();
    }

    /**
     * @param array<int, array{role: string, text: string}> $history
     */
    public function resolveEffectiveVillageId(
        string $question,
        ?int $villageId,
        ?User $user,
        array $history,
        ?int $lastVillageId,
        ?int $lastDistrictId,
        bool $explicitLocationInQuestion,
        Collection $villages,
    ): ?int {
        $hasAnaphora = $this->hasAnaphoraFollowUp($question);
        $asksOwnVillage = $this->asksOwnVillage($question);
        $isCountyOrGeneral = $this->isCountyWideOrGeneralTopic($question, $hasAnaphora, $asksOwnVillage);
        $validPageVillageId = ($villageId !== null && $villages->contains('id', $villageId)) ? $villageId : null;

        if ($explicitLocationInQuestion) {
            return null;
        }

        if ($asksOwnVillage && $user?->village_id !== null) {
            return (int) $user->village_id;
        }

        if ($isCountyOrGeneral && ! $hasAnaphora) {
            return null;
        }

        if ($hasAnaphora || (! empty($history) && ! $isCountyOrGeneral)) {
            if ($lastVillageId !== null && $villages->contains('id', $lastVillageId)) {
                return $lastVillageId;
            }

            if ($lastDistrictId !== null) {
                return null;
            }

            $sortedVillages = $villages
                ->filter(fn (Village $v) => mb_strlen((string) $v->name) >= 3)
                ->sortByDesc(fn (Village $v) => mb_strlen((string) $v->name));

            foreach (array_reverse($history) as $turn) {
                if ($turn['role'] !== 'user') {
                    continue;
                }
                foreach ($sortedVillages as $v) {
                    if ($this->mentionsName($turn['text'], (string) $v->name)) {
                        return $v->id;
                    }
                }
            }
        }

        if ($validPageVillageId !== null && ! $isCountyOrGeneral && $lastDistrictId === null) {
            return $validPageVillageId;
        }

        if ($user?->village_id !== null && ! $isCountyOrGeneral && $lastDistrictId === null && ! $hasAnaphora) {
            return (int) $user->village_id;
        }

        return null;
    }

    /**
     * @param array<int, array{role: string, text: string}> $history
     */
    public function resolveEffectiveDistrictId(
        string $question,
        ?int $effectiveVillageId,
        array $history,
        ?int $lastDistrictId,
        bool $explicitLocationInQuestion,
        Collection $districts,
    ): ?int {
        if ($effectiveVillageId !== null || $explicitLocationInQuestion) {
            return null;
        }

        $hasAnaphora = $this->hasAnaphoraFollowUp($question);
        $asksOwnVillage = $this->asksOwnVillage($question);
        $isCountyOrGeneral = $this->isCountyWideOrGeneralTopic($question, $hasAnaphora, $asksOwnVillage);

        if ($isCountyOrGeneral && ! $hasAnaphora) {
            return null;
        }

        if ($hasAnaphora || (! empty($history) && ! $isCountyOrGeneral)) {
            if ($lastDistrictId !== null && $districts->contains('id', $lastDistrictId)) {
                return $lastDistrictId;
            }

            $sortedDistricts = $districts->sortByDesc(fn (District $d) => mb_strlen((string) $d->name));
            foreach (array_reverse($history) as $turn) {
                if ($turn['role'] !== 'user') {
                    continue;
                }
                $districtTurnText = $this->stripCountySambasPhrases($turn['text']);
                foreach ($sortedDistricts as $d) {
                    if ($this->mentionsName($districtTurnText, (string) $d->name)) {
                        return $d->id;
                    }
                }
            }
        }

        return null;
    }

    public function matchVillages(string $question, ?int $villageId, Collection $villages): Collection
    {
        $matchedVillageCollection = collect();
        if ($villageId !== null) {
            $selected = $villages->firstWhere('id', $villageId)
                ?? Village::select(Village::LIST_COLUMNS)
                    ->with('district:id,name,population_total,disability_total,das_zone')
                    ->find($villageId);
            if ($selected) {
                $matchedVillageCollection->put($selected->id, $selected);
            }
        }

        $sortedVillagesByLen = $villages
            ->filter(fn (Village $v) => mb_strlen((string) $v->name) >= 3)
            ->sortByDesc(fn (Village $v) => mb_strlen((string) $v->name));

        foreach ($sortedVillagesByLen as $v) {
            if ($matchedVillageCollection->count() >= 3) {
                break;
            }
            if ($matchedVillageCollection->has($v->id)) {
                continue;
            }
            if ($this->mentionsName($question, (string) $v->name)) {
                $matchedVillageCollection->put($v->id, $v);
            }
        }

        if ($matchedVillageCollection->count() < 3) {
            $this->appendFuzzyMatches($question, $sortedVillagesByLen, $matchedVillageCollection, 3);
        }

        return $matchedVillageCollection;
    }

    public function matchDistricts(string $question, ?int $districtId, Collection $districts): Collection
    {
        $matchedDistrictCollection = collect();
        if ($districtId !== null) {
            $selectedDistrict = $districts->firstWhere('id', $districtId)
                ?? District::select(['id', 'name', 'population_total', 'disability_total', 'das_zone'])->find($districtId);
            if ($selectedDistrict) {
                $matchedDistrictCollection->put($selectedDistrict->id, $selectedDistrict);
            }
        }

        $districtQuestion = $this->stripCountySambasPhrases($question);
        $sortedDistrictsByLen = $districts->sortByDesc(fn (District $d) => mb_strlen((string) $d->name));

        foreach ($sortedDistrictsByLen as $d) {
            if ($matchedDistrictCollection->count() >= 3) {
                break;
            }
            if ($matchedDistrictCollection->has($d->id)) {
                continue;
            }
            if ($this->mentionsName($districtQuestion, (string) $d->name)) {
                $matchedDistrictCollection->put($d->id, $d);
            }
        }

        if ($matchedDistrictCollection->count() < 3) {
            $this->appendFuzzyMatches($districtQuestion, $sortedDistrictsByLen, $matchedDistrictCollection, 3);
        }

        return $matchedDistrictCollection;
    }

    public function mentionsName(string $text, string $name): bool
    {
        $clean = rtrim(trim($name), "'");
        if ($clean === '') {
            return false;
        }
        $pattern = '/(?<![\p{L}\p{N}])' . preg_quote($clean, '/') . '\'?(?![\p{L}\p{N}])/iu';

        return (bool) preg_match($pattern, $text);
    }

    private function hasAnaphoraFollowUp(string $question): bool
    {
        return (bool) preg_match('/\b(di\s+sana|di\s+situ|desa\s+itu|desa\s+tersebut|desa\s+tadi|kecamatan\s+itu|kecamatan\s+tersebut|kecamatan\s+tadi|wilayah\s+itu|wilayah\s+tersebut|poskonya|kapasitasnya|okupansinya|cuacanya|hujannya|aksesnya|koordinatnya|rutenya|statusnya|riwayatnya|sejarahnya|evakuasinya|ketinggiannya|terdekat)\b/iu', $question);
    }

    private function asksOwnVillage(string $question): bool
    {
        return (bool) preg_match('/\b(desa\s+saya|desa\s+kami|di\s+sini|wilayah\s+saya|tempat\s+saya|antrean\s+verifikasi|status\s+desa|posko\s+desa)\b/iu', $question);
    }

    private function isCountyWideOrGeneralTopic(string $question, bool $hasAnaphora, bool $asksOwnVillage): bool
    {
        if (preg_match('/\b(kecamatan\s+mana|desa\s+mana|wilayah\s+mana|daerah\s+mana|mana\s+saja|se[\-\s]?kabupaten|kabupaten\s+sambas|seluruh\s+(desa|kecamatan)|semua\s+(desa|kecamatan|posko)|19\s+kecamatan|193\s+desa|paling\s+sering|langganan|terparah|daftar\s+posko\s+resmi)\b/iu', $question)) {
            return ! $hasAnaphora;
        }

        if (! $hasAnaphora && ! $asksOwnVillage && preg_match('/\b(tas\s*siaga|ambang\s*(batas|curah|hujan)|para[\-\s]?para|banjir\s+kiriman|disabilitas|lansia|kelompok\s+rentan|rekap\s+historis|2017|2025|random\s+forest|roc[\-\s]?auc|fabdem|staklim|posmet|paloh|sop\s+eskalasi|alur\s+verifikasi|cara\s+melapor|pasang\s+surut\s+pesisir|listrik|mcb|leptospirosis|kontak\s+pusdalops)\b/iu', $question)) {
            return true;
        }

        return false;
    }

    private function appendFuzzyMatches(string $question, Collection $candidates, Collection $target, int $limit): void
    {
        $phrases = $this->extractQueryCandidatePhrases($question);
        if (empty($phrases)) {
            return;
        }

        foreach ($candidates as $item) {
            if ($target->count() >= $limit) {
                break;
            }
            if ($target->has($item->id)) {
                continue;
            }

            $normName = $this->normalizeLocationToken((string) $item->name);
            $nameLen = strlen($normName);
            if ($nameLen < 5) {
                continue;
            }

            foreach ($phrases as $phrase) {
                $phraseLen = strlen($phrase);
                if ($phraseLen < 5 || $phrase[0] !== $normName[0]) {
                    continue;
                }

                $maxDist = $nameLen >= 8 ? 2 : 1;
                if (abs($phraseLen - $nameLen) > $maxDist) {
                    continue;
                }

                if (levenshtein($phrase, $normName) <= $maxDist) {
                    $target->put($item->id, $item);
                    break;
                }
            }
        }
    }

    /**
     * @return array<int, string>
     */
    private function extractQueryCandidatePhrases(string $question): array
    {
        $clean = mb_strtolower((string) preg_replace("/[^\p{L}\p{N}\s']/u", ' ', $question));
        $rawTokens = preg_split('/\s+/u', trim($clean)) ?: [];

        $tokens = [];
        foreach ($rawTokens as $tok) {
            $norm = $this->normalizeLocationToken($tok);
            if ($norm === '' || strlen($norm) < 3 || in_array($norm, self::FUZZY_STOPWORDS, true)) {
                continue;
            }
            $tokens[] = $norm;
        }

        $phrases = [];
        $count = count($tokens);
        for ($i = 0; $i < $count; $i++) {
            if (strlen($tokens[$i]) >= 5) {
                $phrases[] = $tokens[$i];
            }
            if ($i + 1 < $count) {
                $phrases[] = $tokens[$i] . ' ' . $tokens[$i + 1];
            }
            if ($i + 2 < $count) {
                $phrases[] = $tokens[$i] . ' ' . $tokens[$i + 1] . ' ' . $tokens[$i + 2];
            }
        }

        return array_values(array_unique($phrases));
    }

    private function stripCountySambasPhrases(string $text): string
    {
        return (string) preg_replace(
            '/\b(?:kabupaten|kab\.?|bpbd|das|pemkab|bupati|sungai|jage)\s+sambas(?:\s+besar)?\b/iu',
            ' ',
            $text
        );
    }

    private function normalizeLocationToken(string $text): string
    {
        $lower = mb_strtolower(trim($text));
        $ascii = str_replace(["'", '`', '’'], '', $lower);

        return trim((string) preg_replace('/\s+/', ' ', $ascii));
    }
}
