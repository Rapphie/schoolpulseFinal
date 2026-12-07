<?php

namespace App\Services\Assessment;

use App\Models\Classes;
use App\Models\Subject;
use Illuminate\Support\Collection;

/**
 * Builds the view data for the grade-management page
 * (teacher/assessments/index.blade.php).
 *
 * The page previously computed all of this in 18 @php blocks inside the Blade
 * template: gender banding for the roster, the "are all quarters locked" flag,
 * and the JSON payload handed to resources/js/pages/assessments/index.js.
 * None of it belongs in a template.
 */
class AssessmentIndexViewData
{
    /** Roster band labels, in render order. */
    public const GENDER_GROUP_LABELS = [
        'male' => 'MALE',
        'female' => 'FEMALE',
        'unspecified' => 'UNSPECIFIED',
    ];

    /**
     * Split the rostered students into MALE / FEMALE / UNSPECIFIED bands.
     *
     * The `unspecified` band is only present when it has members, which keeps
     * the rendered table free of empty group headers.
     *
     * @param  Collection<int, array{student: object, quarters: array}>  $studentsData
     * @return Collection<string, Collection>
     */
    public function studentsGroupedByGender(Collection $studentsData): Collection
    {
        $groups = collect([
            'male' => $studentsData->filter(fn ($row) => $this->gender($row) === 'male'),
            'female' => $studentsData->filter(fn ($row) => $this->gender($row) === 'female'),
        ]);

        $unspecified = $studentsData->reject(
            fn ($row) => in_array($this->gender($row), ['male', 'female'], true),
        );

        if ($unspecified->isNotEmpty()) {
            $groups->put('unspecified', $unspecified);
        }

        return $groups;
    }

    /**
     * True when every quarter is locked, which disables the save button.
     *
     * @param  array<int, array{is_locked: bool}>  $quarterLocks
     */
    public function areAllQuartersLocked(array $quarterLocks): bool
    {
        return collect($quarterLocks)->every(
            fn ($lock) => (bool) ($lock['is_locked'] ?? false),
        );
    }

    /**
     * Payload for the `<script type="application/json" id="assessments-page-data">`
     * island consumed by the grade-management module.
     *
     * @param  array<int, array<string, mixed>>  $quarterLocks
     * @param  array<string, float>  $assessmentTypeWeights
     * @return array<string, mixed>
     */
    public function pageData(
        Classes $class,
        ?Subject $selectedSubject,
        array $quarterLocks,
        array $assessmentTypeWeights,
        ?int $highlightStudentId,
    ): array {
        return [
            'highlightStudentId' => $highlightStudentId,
            'classId' => $class->id,
            'selectedSubjectId' => $selectedSubject?->id,
            'saveGradesEndpoint' => route('teacher.assessments.saveGrades', $class),
            'quarterLocks' => $quarterLocks,
            'typeWeights' => collect($assessmentTypeWeights)
                ->mapWithKeys(fn ($weight, $type) => [str_replace('_', '-', $type) => $weight]),
            'typeKeys' => collect(array_keys($assessmentTypeWeights))
                ->map(fn ($type) => str_replace('_', '-', $type))
                ->values(),
            'oralParticipationUrl' => route('teacher.oral-participation.index', $class),
            'updateMaxScoreUrl' => route('teacher.assessments.updateMaxScore', $class),
            'appendScoresUrl' => route('teacher.oral-participation.appendScores', $class),
            'updateWeightsUrl' => route('teacher.assessments.updateWeights', $class),
        ];
    }

    private function gender($studentData): string
    {
        return strtolower((string) ($studentData['student']->gender ?? ''));
    }
}
