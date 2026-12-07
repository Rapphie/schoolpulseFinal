<?php

namespace App\Services\OralParticipation;

use App\Models\Classes;
use App\Models\Subject;
use Illuminate\Support\Collection;

/**
 * Builds the display data consumed by the teacher oral-participation index view.
 *
 * The view used to compute the "last max score" defaults, the per-quarter
 * session lists, the accumulated score/percentage displays and the page-data
 * JSON blob inside @php blocks. Those rules live here now so the Blade
 * template only renders the values it is given.
 */
class OralParticipationPageDataService
{
    /** Default maximum score when a quarter has no recorded session yet. */
    public const DEFAULT_MAX_SCORE = 10;

    /** Percentage at or above which a score is highlighted as passing. */
    public const PASSING_PERCENTAGE = 75.0;

    /** Percentage at or above which a score is highlighted as near-passing. */
    public const NEAR_PASSING_PERCENTAGE = 50.0;

    /** Number of quarters shown by the page. */
    public const QUARTER_COUNT = 4;

    /**
     * @param  Collection<string, Collection<int, array{student: \App\Models\Student, quarters: array<int, array{score: float|null, max_score: int, sessions_count: int}>}>>  $studentsData
     * @param  Collection<int, Collection<int, \App\Models\Assessment>>  $oralParticipationAssessments  Assessments grouped by quarter.
     * @return array<string, mixed>
     */
    public function buildViewData(
        Collection $studentsData,
        Collection $oralParticipationAssessments,
        Classes $class,
        ?Subject $selectedSubject,
        ?int $activeQuarterNumber,
    ): array {
        $lastMaxScores = [];
        $sessionsByQuarter = [];

        for ($quarter = 1; $quarter <= self::QUARTER_COUNT; $quarter++) {
            $quarterSessions = $oralParticipationAssessments->get($quarter, collect());

            $sessionsByQuarter[$quarter] = $quarterSessions;
            $lastMaxScores[$quarter] = $quarterSessions->first()?->max_score ?? self::DEFAULT_MAX_SCORE;
        }

        $studentQuarterDisplays = [];

        foreach ($studentsData as $studentGroup) {
            foreach ($studentGroup as $studentData) {
                $studentId = $studentData['student']->id;

                for ($quarter = 1; $quarter <= self::QUARTER_COUNT; $quarter++) {
                    $studentQuarterDisplays[$studentId][$quarter] = $this->buildQuarterDisplay(
                        $studentData['quarters'][$quarter] ?? []
                    );
                }
            }
        }

        return [
            'lastMaxScores' => $lastMaxScores,
            'sessionsByQuarter' => $sessionsByQuarter,
            'studentQuarterDisplays' => $studentQuarterDisplays,
            'oralParticipationPageData' => [
                'lastMaxScores' => $lastMaxScores,
                'activeQuarterNumber' => $activeQuarterNumber,
                'classId' => $class->id,
                'selectedSubjectId' => $selectedSubject?->id,
                'appendScoresUrl' => route('teacher.oral-participation.appendScores', $class),
                'saveScoresUrl' => route('teacher.oral-participation.saveScores', $class),
            ],
        ];
    }

    /**
     * Format the accumulated score of one student in one quarter.
     *
     * @param  array{score?: float|null, max_score?: int, sessions_count?: int}  $quarterData
     * @return array{sessions_count: int, score_display: mixed, max_score: int, percentage: string, percentage_class: string}
     */
    private function buildQuarterDisplay(array $quarterData): array
    {
        $score = $quarterData['score'] ?? '';
        $maxScore = $quarterData['max_score'] ?? 0;
        $sessionsCount = $quarterData['sessions_count'] ?? 0;

        $scoreDisplay = $score === null || $score === ''
            ? '--'
            : (fmod((float) $score, 1) === 0.0
                ? number_format((float) $score, 0)
                : $score);

        $percentage = '--';
        $percentageClass = '';

        if ($score !== '' && $score !== null && $maxScore > 0) {
            $percentageValue = ($score / $maxScore) * 100;
            $percentage = number_format($percentageValue, 1).'%';

            if ($percentageValue >= self::PASSING_PERCENTAGE) {
                $percentageClass = 'text-success fw-bold';
            } elseif ($percentageValue >= self::NEAR_PASSING_PERCENTAGE) {
                $percentageClass = 'text-warning fw-bold';
            } else {
                $percentageClass = 'text-danger fw-bold';
            }
        }

        return [
            'sessions_count' => $sessionsCount,
            'score_display' => $scoreDisplay,
            'max_score' => $maxScore,
            'percentage' => $percentage,
            'percentage_class' => $percentageClass,
        ];
    }
}
