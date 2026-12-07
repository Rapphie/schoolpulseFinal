<?php

namespace App\Services\Admin;

use App\Models\SchoolYear;
use App\Models\SchoolYearQuarter;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Builds the advisory banners shown at the top of the admin dashboard.
 *
 * This logic used to live in a 211-line @php block inside
 * resources/views/admin/dashboard/warnings.blade.php, where it ran database
 * queries and date arithmetic during rendering. It now runs in the controller
 * request path, so the view is pure markup and the rules are unit-testable.
 */
class DashboardWarningService
{
    /** Days before the school year ends that trigger a "ending soon" banner. */
    public const SCHOOL_YEAR_ENDING_SOON_DAYS = 30;

    /** Days before a quarter ends that trigger a "ending soon" banner. */
    public const QUARTER_ENDING_SOON_DAYS = 14;

    /** Days before the grade submission deadline that trigger a warning. */
    public const GRADE_DEADLINE_WARNING_DAYS = 7;

    /** A complete DepEd school year has four quarters. */
    public const EXPECTED_QUARTER_COUNT = 4;

    /**
     * @param  Collection<int, SchoolYear>  $schoolYears  All configured school years.
     * @param  SchoolYear|null  $activeSchoolYear  Effective year for this session (may be an admin preview).
     * @param  SchoolYear|null  $realActiveSchoolYear  Globally active year for all users.
     * @param  int|null  $viewSchoolYearId  Non-null when an admin is previewing another year.
     * @return array<int, array{type: string, icon: string, title: string, message: string, action: string|null, actionText: string|null}>
     */
    public function warnings(
        Collection $schoolYears,
        ?SchoolYear $activeSchoolYear,
        ?SchoolYear $realActiveSchoolYear,
        ?int $viewSchoolYearId = null,
        ?Carbon $today = null,
    ): array {
        $today ??= Carbon::today();

        if ($schoolYears->isEmpty()) {
            return [$this->warning(
                'danger',
                'alert-circle',
                'No School Year Setup',
                'There are no school years configured in the system. Please add a school year to begin.',
                'addSchoolYearModal',
                'Add School Year',
            )];
        }

        if (! $realActiveSchoolYear || ! $realActiveSchoolYear->is_active) {
            return [$this->warning(
                'warning',
                'alert-triangle',
                'No Active School Year',
                'No school year is currently set as active. Please activate a school year to enable full system functionality.',
            )];
        }

        if ($viewSchoolYearId !== null
            && $activeSchoolYear
            && $activeSchoolYear->id !== $realActiveSchoolYear->id) {
            return [$this->warning(
                'info',
                'eye',
                'Admin View Mode Enabled',
                "You are viewing \"{$activeSchoolYear->name}\" for this session only. The real active school year for all users remains \"{$realActiveSchoolYear->name}\".",
            )];
        }

        if (! $activeSchoolYear) {
            return [];
        }

        return array_merge(
            $this->schoolYearWarnings($activeSchoolYear, $today),
            $this->quarterWarnings($activeSchoolYear, $today),
        );
    }

    /**
     * @return array<int, array<string, string|null>>
     */
    private function schoolYearWarnings(SchoolYear $schoolYear, Carbon $today): array
    {
        $warnings = [];

        if ($today->lt($schoolYear->start_date)) {
            $daysUntilStart = (int) $today->diffInDays($schoolYear->start_date);

            $warnings[] = $this->warning(
                'info',
                'clock',
                'School Year Not Yet Started',
                "The active school year \"{$schoolYear->name}\" hasn't started yet. It begins on "
                    .$schoolYear->start_date->format('F j, Y')
                    ." ({$daysUntilStart} days from now).",
            );
        } elseif ($today->gt($schoolYear->end_date)) {
            $daysPastEnd = (int) $today->diffInDays($schoolYear->end_date);

            $warnings[] = $this->warning(
                'danger',
                'alert-octagon',
                'School Year Has Ended',
                "The active school year \"{$schoolYear->name}\" ended on "
                    .$schoolYear->end_date->format('F j, Y')
                    ." ({$daysPastEnd} days ago). Please set up a new school year or update the current one.",
                'addSchoolYearModal',
                'Add New School Year',
            );
        } else {
            $daysUntilEnd = (int) $today->diffInDays($schoolYear->end_date, false);

            if ($daysUntilEnd >= 0 && $daysUntilEnd <= self::SCHOOL_YEAR_ENDING_SOON_DAYS) {
                $warnings[] = $this->warning(
                    'warning',
                    'calendar',
                    'School Year Ending Soon',
                    "The current school year \"{$schoolYear->name}\" will end on "
                        .$schoolYear->end_date->format('F j, Y')
                        .". Only {$daysUntilEnd} days remaining. Consider preparing for the next school year.",
                    'addSchoolYearModal',
                    'Prepare Next School Year',
                );
            }
        }

        return $warnings;
    }

    /**
     * @return array<int, array<string, string|null>>
     */
    private function quarterWarnings(SchoolYear $schoolYear, Carbon $today): array
    {
        $quartersCount = $schoolYear->quarters()->count();

        if ($quartersCount === 0) {
            return [$this->warning(
                'warning',
                'layers',
                'No Quarters Configured',
                "The active school year \"{$schoolYear->name}\" has no quarters set up. Quarter configuration is required for grade management.",
                'quartersModal'.$schoolYear->id,
                'Set Up Quarters',
            )];
        }

        $currentQuarter = $schoolYear->quarters()
            ->where('start_date', '<=', $today)
            ->where('end_date', '>=', $today)
            ->first();

        $warnings = $currentQuarter
            ? $this->currentQuarterWarnings($currentQuarter)
            : $this->betweenQuartersWarnings($schoolYear, $today);

        if ($quartersCount < self::EXPECTED_QUARTER_COUNT) {
            $warnings[] = $this->warning(
                'info',
                'info',
                'Incomplete Quarter Setup',
                "Only {$quartersCount} out of 4 quarters are configured for the current school year. Consider adding the remaining quarters.",
                'quartersModal'.$schoolYear->id,
                'Manage Quarters',
            );
        }

        return $warnings;
    }

    /**
     * @return array<int, array<string, string|null>>
     */
    private function currentQuarterWarnings(SchoolYearQuarter $quarter): array
    {
        $warnings = [];

        $daysRemaining = $quarter->daysRemaining();

        if ($daysRemaining >= 0 && $daysRemaining <= self::QUARTER_ENDING_SOON_DAYS) {
            $warnings[] = $this->warning(
                'warning',
                'clock',
                'Quarter Ending Soon',
                "{$quarter->name} will end on "
                    .$quarter->end_date->format('F j, Y')
                    .". Only {$daysRemaining} days remaining. Ensure all grades are submitted before the deadline.",
            );
        }

        if ($quarter->grade_submission_deadline) {
            $daysUntilDeadline = $quarter->daysUntilDeadline();

            if ($daysUntilDeadline !== null && $daysUntilDeadline >= 0 && $daysUntilDeadline <= self::GRADE_DEADLINE_WARNING_DAYS) {
                $warnings[] = $this->warning(
                    'warning',
                    'edit-3',
                    'Grade Submission Deadline Approaching',
                    "The grade submission deadline for {$quarter->name} is on "
                        .$quarter->grade_submission_deadline->format('F j, Y')
                        .". Only {$daysUntilDeadline} days remaining.",
                );
            } elseif ($daysUntilDeadline !== null && $daysUntilDeadline < 0) {
                $daysPassed = abs($daysUntilDeadline);

                $warnings[] = $this->warning(
                    'danger',
                    'alert-circle',
                    'Grade Submission Deadline Passed',
                    "The grade submission deadline for {$quarter->name} was "
                        .$quarter->grade_submission_deadline->format('F j, Y')
                        ." ({$daysPassed} days ago).",
                );
            }
        }

        return $warnings;
    }

    /**
     * @return array<int, array<string, string|null>>
     */
    private function betweenQuartersWarnings(SchoolYear $schoolYear, Carbon $today): array
    {
        $nextQuarter = $schoolYear->quarters()
            ->where('start_date', '>', $today)
            ->orderBy('start_date')
            ->first();

        $lastQuarter = $schoolYear->quarters()
            ->where('end_date', '<', $today)
            ->orderByDesc('end_date')
            ->first();

        if ($nextQuarter && $lastQuarter) {
            $daysUntilNextQuarter = (int) $today->diffInDays($nextQuarter->start_date);

            return [$this->warning(
                'info',
                'pause-circle',
                'Between Quarters',
                "{$lastQuarter->name} has ended. {$nextQuarter->name} will begin on "
                    .$nextQuarter->start_date->format('F j, Y')
                    ." ({$daysUntilNextQuarter} days from now).",
            )];
        }

        if ($lastQuarter && ! $nextQuarter) {
            return [$this->warning(
                'warning',
                'check-square',
                'All Quarters Completed',
                'All quarters for the current school year have ended. The last quarter ('
                    .$lastQuarter->name.') ended on '.$lastQuarter->end_date->format('F j, Y').'.',
            )];
        }

        return [];
    }

    /**
     * @return array{type: string, icon: string, title: string, message: string, action: string|null, actionText: string|null}
     */
    private function warning(
        string $type,
        string $icon,
        string $title,
        string $message,
        ?string $action = null,
        ?string $actionText = null,
    ): array {
        return compact('type', 'icon', 'title', 'message', 'action', 'actionText');
    }
}
