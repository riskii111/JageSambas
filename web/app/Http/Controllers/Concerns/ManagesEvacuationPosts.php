<?php

namespace App\Http\Controllers\Concerns;

use App\Services\SpatialVillageService;
use Illuminate\Http\Request;

trait ManagesEvacuationPosts
{
    /**
     * Validate evacuation post payload; pass null for $requireVillage to omit village_id.
     */
    private function validatePosko(Request $request, ?bool $requireVillage = true, bool $isUpdate = false): array
    {
        $this->normalizeNumericInputs($request, ['capacity', 'occupancy']);

        $coordRules = SpatialVillageService::coordinateRules();
        $nameRule = ['required', 'string', 'max:150'];

        if ($isUpdate) {
            array_unshift($nameRule, 'sometimes');
            if (isset($coordRules['latitude']) && is_array($coordRules['latitude'])) {
                array_unshift($coordRules['latitude'], 'sometimes');
            }
            if (isset($coordRules['longitude']) && is_array($coordRules['longitude'])) {
                array_unshift($coordRules['longitude'], 'sometimes');
            }
        }

        $rules = [
            'name' => $nameRule,
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'capacity' => ['required', 'integer', 'min:1'],
            'occupancy' => ['required', 'integer', 'min:0', 'lte:capacity'],
            'status' => ['required', 'in:aktif,penuh,nonaktif'],
            'facilities' => ['nullable'],
        ];

        if ($requireVillage !== null) {
            $rules['village_id'] = [$requireVillage ? 'required' : 'nullable', 'exists:villages,id'];
        }

        return $request->validate(array_merge($rules, $coordRules), [
            'latitude.between' => 'Koordinat lintang posko harus berada di wilayah Kabupaten Sambas.',
            'longitude.between' => 'Koordinat bujur posko harus berada di wilayah Kabupaten Sambas.',
            'occupancy.lte' => 'Jumlah pengungsi terisi tidak boleh melebihi kapasitas posko.',
        ]);
    }

    private function parseFacilities(mixed $raw): array
    {
        if (is_array($raw)) {
            return array_values(array_filter(array_map(fn ($v) => trim((string) $v), $raw), fn ($v) => $v !== ''));
        }

        if (is_string($raw)) {
            return array_values(array_filter(array_map('trim', explode(',', $raw)), fn ($v) => $v !== ''));
        }

        return [];
    }

    private function sanitizeCsvCell(?string $value): string
    {
        $str = trim(preg_replace('/\s*\R\s*/u', ' ', (string) ($value ?? '')) ?? '');
        $str = str_replace(['–', '—', '“', '”', '’', '‘'], ['-', '-', '"', '"', "'", "'"], $str);
        if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $str;
        }

        return $str;
    }

    /**
     * Hilangkan angka nol di depan (mis. "05" -> "5", "00" -> "0") agar input dari field number
     * tidak ditolak aturan validasi integer Laravel.
     *
     * @param  array<int, string>  $fields
     */
    private function normalizeNumericInputs(Request $request, array $fields): void
    {
        $merged = [];
        foreach ($fields as $field) {
            if (! $request->exists($field)) {
                continue;
            }
            $raw = $request->input($field);
            if (! is_string($raw)) {
                continue;
            }
            $trimmed = trim($raw);
            if ($trimmed === '') {
                $merged[$field] = null;
                continue;
            }
            if (preg_match('/^\d+$/', $trimmed) === 1) {
                $stripped = ltrim($trimmed, '0');
                $merged[$field] = $stripped === '' ? '0' : $stripped;
            }
        }

        if ($merged !== []) {
            $request->merge($merged);
        }
    }
}
