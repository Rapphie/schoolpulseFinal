<?php

namespace App\Support;

/**
 * The single source of truth for quarter numbering and labeling.
 *
 * Quarters appear across the codebase as bare numbers, ordinal labels
 * ("1st Quarter"), and DepEd report-header words ("FIRST QUARTER"), and
 * imported spreadsheets use any of those spellings. This class owns all
 * of those forms so the variants can never drift apart again.
 */
final class Quarters
{
    public const MIN = 1;

    public const MAX = 4;

    /**
     * Canonical ordinal labels used across the UI, exports, and the
     * grades.quarter column values.
     *
     * @return array<int, string>
     */
    public static function labels(): array
    {
        return [
            1 => '1st Quarter',
            2 => '2nd Quarter',
            3 => '3rd Quarter',
            4 => '4th Quarter',
        ];
    }

    public static function label(int $quarter): string
    {
        return self::labels()[self::clamp($quarter)] ?? self::labels()[self::MIN];
    }

    /**
     * Uppercase word form used in DepEd report headers.
     */
    public static function wordLabel(int $quarter): string
    {
        $wordLabels = [
            1 => 'FIRST QUARTER',
            2 => 'SECOND QUARTER',
            3 => 'THIRD QUARTER',
            4 => 'FOURTH QUARTER',
        ];

        return $wordLabels[self::clamp($quarter)];
    }

    /**
     * Every textual form a quarter may appear in: number, "Q1", ordinal
     * label, and header word. Useful for tolerant spreadsheet matching.
     *
     * @return list<string>
     */
    public static function searchValues(int $quarter): array
    {
        $quarter = self::clamp($quarter);

        return array_values(array_unique([
            (string) $quarter,
            'Q'.$quarter,
            self::label($quarter),
            self::wordLabel($quarter),
        ]));
    }

    /**
     * Case-insensitively resolve any supported quarter spelling to its
     * number ("3", "Q3", "3rd Quarter", "First Quarter"). Returns null
     * when the value names no quarter.
     */
    public static function tryFromValue(?string $value): ?int
    {
        if ($value === null) {
            return null;
        }

        $normalized = strtoupper(trim($value));

        if ($normalized === '') {
            return null;
        }

        if (preg_match('/^(?:Q)?([1-4])(?:ST|ND|RD|TH)?(?:\s+QUARTER)?$/', $normalized, $matches) === 1) {
            return (int) $matches[1];
        }

        // Bare word stems: "first", "SECOND", "Fourth Quarter", ...
        $wordStems = [
            'FIRST' => 1,
            'SECOND' => 2,
            'THIRD' => 3,
            'FOURTH' => 4,
        ];

        if (preg_match('/^([A-Z]+)(?:\s+QUARTER)?$/', $normalized, $matches) === 1
            && isset($wordStems[$matches[1]])) {
            return $wordStems[$matches[1]];
        }

        return null;
    }

    /**
     * Resolve a quarter spelling, falling back to a default (historically
     * the first quarter) for unrecognized values.
     */
    public static function fromValue(?string $value, int $default = self::MIN): int
    {
        return self::tryFromValue($value) ?? $default;
    }

    public static function isValid(mixed $quarter): bool
    {
        return is_numeric($quarter)
            && (int) $quarter >= self::MIN
            && (int) $quarter <= self::MAX;
    }

    private static function clamp(int $quarter): int
    {
        return max(self::MIN, min(self::MAX, $quarter));
    }
}
