<?php

namespace App\Services;

use App\Models\Article;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Stored per-article "impact meter" (label, 0–100 value, scale ends, short reason).
 * Rendered from stored fields only — never an LLM call at request time.
 */
final class ArticleMeter
{
    public const TONES = ['good_high', 'bad_high', 'neutral'];

    /** @var list<string> */
    public const FIELDS = ['meter_label', 'meter_value', 'meter_min_label', 'meter_max_label', 'meter_reason', 'meter_tone'];

    /** @return array<string, mixed> */
    public static function rules(bool $sometimes = true): array
    {
        $base = $sometimes ? ['sometimes', 'nullable'] : ['nullable'];

        return [
            'meter_label' => [...$base, 'string', 'min:4', 'max:80'],
            'meter_value' => [...$base, 'integer', 'min:0', 'max:100'],
            'meter_min_label' => [...$base, 'string', 'min:1', 'max:24'],
            'meter_max_label' => [...$base, 'string', 'min:1', 'max:24'],
            'meter_reason' => [...$base, 'string', 'min:10', 'max:240'],
            'meter_tone' => [...$base, 'string', Rule::in(self::TONES)],
        ];
    }

    /**
     * If no meter_* key is present, returns [] (leave the article unchanged).
     * If every submitted meter field is empty, returns all fields as null (clear).
     * A complete set is returned cleaned; a partial set raises ValidationException.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function extract(array $data): array
    {
        $touched = false;

        foreach (self::FIELDS as $field) {
            if (array_key_exists($field, $data)) {
                $touched = true;
                break;
            }
        }

        if (! $touched) {
            return [];
        }

        $label = trim((string) ($data['meter_label'] ?? ''));
        $min = trim((string) ($data['meter_min_label'] ?? ''));
        $max = trim((string) ($data['meter_max_label'] ?? ''));
        $reason = trim((string) ($data['meter_reason'] ?? ''));
        $tone = trim((string) ($data['meter_tone'] ?? ''));
        $raw = $data['meter_value'] ?? null;
        $valueBlank = $raw === null || $raw === '';

        if ($label === '' && $min === '' && $max === '' && $reason === '' && $valueBlank) {
            return [
                'meter_label' => null,
                'meter_value' => null,
                'meter_min_label' => null,
                'meter_max_label' => null,
                'meter_reason' => null,
                'meter_tone' => null,
            ];
        }

        if ($label === '' || $min === '' || $max === '' || $reason === '' || $valueBlank) {
            throw ValidationException::withMessages([
                'meter_label' => 'Send meter_label, meter_value (0–100), meter_min_label, meter_max_label, and meter_reason together; send all null to clear.',
            ]);
        }

        return [
            'meter_label' => $label,
            'meter_value' => (int) $raw,
            'meter_min_label' => $min,
            'meter_max_label' => $max,
            'meter_reason' => $reason,
            'meter_tone' => in_array($tone, self::TONES, true) ? $tone : 'neutral',
        ];
    }

    /**
     * @return array{label: string, value: int, min: string, max: string, reason: string, tone: string, band: string}|null
     */
    public static function present(?Article $article): ?array
    {
        if (! $article instanceof Article) {
            return null;
        }

        $label = trim((string) $article->meter_label);
        $min = trim((string) $article->meter_min_label);
        $max = trim((string) $article->meter_max_label);
        $reason = trim((string) $article->meter_reason);

        if ($label === '' || $min === '' || $max === '' || $reason === '' || $article->meter_value === null) {
            return null;
        }

        $value = max(0, min(100, (int) $article->meter_value));
        $tone = in_array((string) $article->meter_tone, self::TONES, true) ? (string) $article->meter_tone : 'neutral';

        return [
            'label' => $label,
            'value' => $value,
            'min' => $min,
            'max' => $max,
            'reason' => $reason,
            'tone' => $tone,
            'band' => self::bandLabel($value),
        ];
    }

    public static function band(int $value): int
    {
        return match (true) {
            $value <= 19 => 0,
            $value <= 39 => 1,
            $value <= 59 => 2,
            $value <= 79 => 3,
            default => 4,
        };
    }

    /** Five short intensity words, read against the min/max labels on the gauge. */
    public static function bandLabel(int $value): string
    {
        return match (self::band($value)) {
            0 => 'Rendah',
            1 => 'Cukup rendah',
            2 => 'Sedang',
            3 => 'Cukup tinggi',
            default => 'Tinggi',
        };
    }
}
