<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;

class AdminSearchHelper
{
    public static function term(mixed $raw): string
    {
        return trim((string) $raw);
    }

    /**
     * Extract a plain numeric ID from strings like "123", "#123", or "VPA-JOB-1025".
     */
    public static function extractJobIds(string $search): array
    {
        $ids = [];
        $clean = ltrim(trim($search), '#');

        if (ctype_digit($clean)) {
            $num = (int) $clean;
            $ids[] = $num;
            if ($num > 1000) {
                $ids[] = $num - 1000;
            }
        } elseif (preg_match('/^(?:VPA-JOB-|JOB-)(\d+)$/i', $clean, $m)) {
            $num = (int) $m[1];
            $ids[] = $num;
            if ($num > 1000) {
                $ids[] = $num - 1000;
            }
        }

        return array_values(array_unique(array_filter($ids, fn ($v) => $v > 0)));
    }

    public static function extractNumericId(string $search): ?int
    {
        $clean = ltrim(trim($search), '#');
        if ($clean !== '' && ctype_digit($clean)) {
            return (int) $clean;
        }

        return null;
    }

    /**
     * Extract digits-only phone substring when the user types 6+ phone digits.
     */
    public static function phoneDigits(string $search): ?string
    {
        $digits = preg_replace('/\D+/', '', $search) ?? '';
        if (strlen($digits) >= 6) {
            return $digits;
        }

        return null;
    }

    public static function lower(string $search): string
    {
        return mb_strtolower(trim($search), 'UTF-8');
    }

    /**
     * Case-insensitive LIKE match that works even under binary / case-sensitive MySQL collations.
     */
    public static function whereLikeCI(Builder $query, string $column, string $search, string $boolean = 'and'): void
    {
        $pattern = '%' . self::lower($search) . '%';
        $query->whereRaw("LOWER(COALESCE({$column}, '')) LIKE ?", [$pattern], $boolean);
    }

    public static function orWhereLikeCI(Builder $query, string $column, string $search): void
    {
        self::whereLikeCI($query, $column, $search, 'or');
    }

    /**
     * Portable MySQL + SQLite OR match against a phone column ignoring spaces/dashes/+.
     */
    public static function orWherePhoneLike(Builder $query, string $column, string $search): void
    {
        self::orWhereLikeCI($query, $column, $search);
        $digits = self::phoneDigits($search);
        if ($digits !== null) {
            $expr = "REPLACE(REPLACE(REPLACE(REPLACE(COALESCE({$column}, ''), ' ', ''), '-', ''), '+', ''), '(', '')";
            $query->orWhereRaw("{$expr} LIKE ?", ["%{$digits}%"]);
        }
    }
}
