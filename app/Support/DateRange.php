<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

/**
 * Shared date-range helpers. Two date ranges overlap when either range's
 * boundary falls inside the other (inclusive bounds).
 */
final class DateRange
{
    /**
     * Apply the overlap conditions for a stored [startColumn, endColumn]
     * date range against the proposed range — the same predicate that
     * school years and quarters both use to reject overlapping dates.
     */
    public static function whereOverlaps(Builder $query, string $startColumn, string $endColumn, Carbon $start, Carbon $end): void
    {
        $query->where(function ($query) use ($startColumn, $endColumn, $start, $end) {
            $query->where(function ($q) use ($startColumn, $endColumn, $start) {
                // Existing range starts before and ends after the new start.
                $q->where($startColumn, '<=', $start)
                    ->where($endColumn, '>=', $start);
            })->orWhere(function ($q) use ($startColumn, $endColumn, $end) {
                // Existing range starts before and ends after the new end.
                $q->where($startColumn, '<=', $end)
                    ->where($endColumn, '>=', $end);
            })->orWhere(function ($q) use ($startColumn, $endColumn, $start, $end) {
                // Existing range lies fully inside the new range.
                $q->where($startColumn, '>=', $start)
                    ->where($endColumn, '<=', $end);
            });
        });
    }
}
