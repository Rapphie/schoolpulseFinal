<?php

namespace App\Support;

/**
 * Single source of truth for DepEd pass/fail evaluation: grades of 75 and
 * above pass; anything below fails; ungraded values are the caller's
 * choice (empty, "No Grade", or a Passing/Failing status).
 */
final class GradeEvaluation
{
    /** DepEd passing threshold: 75 and above passes. */
    public const PASSING_THRESHOLD = 75.0;

    public static function isPassing(?float $grade): bool
    {
        return $grade !== null && $grade >= self::PASSING_THRESHOLD;
    }

    /**
     * DepEd remark: "Passed" / "Failed", or the given label for a
     * missing grade.
     */
    public static function remark(?float $grade, string $ungraded = ''): string
    {
        if ($grade === null) {
            return $ungraded;
        }

        return $grade >= self::PASSING_THRESHOLD ? 'Passed' : 'Failed';
    }

    /**
     * Export-style status: "Passing" / "Failing".
     */
    public static function status(?float $grade): string
    {
        return self::isPassing($grade) ? 'Passing' : 'Failing';
    }
}
