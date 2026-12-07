<?php

namespace Tests\Feature;

use App\Models\Classes;
use App\Models\Subject;
use App\Services\Assessment\AssessmentIndexViewData;
use Tests\TestCase;

/**
 * Covers the view data that was pulled out of the 18 @php blocks in
 * teacher/assessments/index.blade.php.
 */
class AssessmentIndexViewDataTest extends TestCase
{
    private AssessmentIndexViewData $viewData;

    protected function setUp(): void
    {
        parent::setUp();

        $this->viewData = new AssessmentIndexViewData;
    }

    private function student(int $id, string $gender): array
    {
        return [
            'student' => (object) ['id' => $id, 'gender' => $gender],
            'quarters' => [],
        ];
    }

    public function test_groups_students_by_gender_case_insensitively(): void
    {
        $groups = $this->viewData->studentsGroupedByGender(collect([
            $this->student(1, 'Male'),
            $this->student(2, 'female'),
            $this->student(3, 'male'),
        ]));

        $this->assertSame(['male', 'female'], $groups->keys()->all());
        $this->assertSame([1, 3], $groups['male']->pluck('student.id')->all());
        $this->assertSame([2], $groups['female']->pluck('student.id')->all());
    }

    public function test_omits_the_unspecified_band_when_every_student_has_a_gender(): void
    {
        $groups = $this->viewData->studentsGroupedByGender(collect([
            $this->student(1, 'male'),
            $this->student(2, 'female'),
        ]));

        $this->assertArrayNotHasKey('unspecified', $groups->all());
    }

    public function test_adds_the_unspecified_band_when_a_student_has_no_gender(): void
    {
        $groups = $this->viewData->studentsGroupedByGender(collect([
            $this->student(1, 'male'),
            $this->student(2, ''),
            $this->student(3, 'prefer not to say'),
        ]));

        $this->assertSame(['male', 'female', 'unspecified'], $groups->keys()->all());
        $this->assertSame([2, 3], $groups['unspecified']->pluck('student.id')->all());
    }

    public function test_all_quarters_locked_flag(): void
    {
        $this->assertTrue($this->viewData->areAllQuartersLocked([
            1 => ['is_locked' => true],
            2 => ['is_locked' => true],
        ]));

        $this->assertFalse($this->viewData->areAllQuartersLocked([
            1 => ['is_locked' => true],
            2 => ['is_locked' => false],
        ]));
    }

    public function test_page_data_exposes_the_json_island_contract(): void
    {
        $class = new Classes;
        $class->id = 42;

        $subject = new Subject;
        $subject->id = 7;

        $data = $this->viewData->pageData(
            $class,
            $subject,
            [1 => ['is_locked' => false]],
            ['written_works' => 0.3, 'performance_tasks' => 0.7],
            99,
        );

        $this->assertSame(99, $data['highlightStudentId']);
        $this->assertSame(42, $data['classId']);
        $this->assertSame(7, $data['selectedSubjectId']);

        // Type keys are dashed for CSS class names on the client.
        $this->assertSame(['written-works', 'performance-tasks'], $data['typeKeys']->all());
        $this->assertSame(
            ['written-works' => 0.3, 'performance-tasks' => 0.7],
            $data['typeWeights']->all(),
        );

        foreach ([
            'saveGradesEndpoint',
            'oralParticipationUrl',
            'updateMaxScoreUrl',
            'appendScoresUrl',
            'updateWeightsUrl',
        ] as $routeKey) {
            $this->assertArrayHasKey($routeKey, $data);
            $this->assertIsString($data[$routeKey]);
        }
    }

    public function test_page_data_tolerates_a_missing_subject(): void
    {
        $class = new Classes;
        $class->id = 42;

        $data = $this->viewData->pageData($class, null, [], [], null);

        $this->assertNull($data['selectedSubjectId']);
        $this->assertNull($data['highlightStudentId']);
        $this->assertSame([], $data['typeKeys']->all());
    }
}
