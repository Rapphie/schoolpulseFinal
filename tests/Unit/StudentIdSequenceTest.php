<?php

namespace Tests\Unit;

use App\Models\Student;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StudentIdSequenceTest extends TestCase
{
    public function test_generated_ids_are_sequential(): void
    {
        $first = Student::generateStudentId();
        $second = Student::generateStudentId();
        $third = Student::generateStudentId();

        [$firstPrefix, $firstNumber] = explode('_', $first);
        [$secondPrefix, $secondNumber] = explode('_', $second);
        [, $thirdNumber] = explode('_', $third);

        $this->assertSame($firstPrefix, $secondPrefix);
        $this->assertSame((int) $firstNumber + 1, (int) $secondNumber);
        $this->assertSame((int) $secondNumber + 1, (int) $thirdNumber);
    }

    public function test_bulk_generation_uses_a_single_sequence_query(): void
    {
        Student::resetStudentIdSequence();

        // Warm the memoized active-year resolver so only sequence queries
        // remain measurable.
        \App\Models\SchoolYear::getRealActive();

        DB::flushQueryLog();
        DB::enableQueryLog();

        for ($i = 0; $i < 5; $i++) {
            Student::generateStudentId();
        }

        $this->assertCount(1, DB::getQueryLog(), 'the id sequence must be resolved once, not per student');
    }

    public function test_sequence_continues_after_existing_students(): void
    {
        $schoolYear = \App\Models\SchoolYear::where('is_active', true)->firstOrFail();
        $existingId = Student::generateStudentId($schoolYear);
        Student::create([
            'student_id' => $existingId,
            'first_name' => 'Sequence',
            'last_name' => 'Anchor',
            'gender' => 'male',
            'birthdate' => '2012-01-01',
        ]);

        Student::resetStudentIdSequence();
        $next = Student::generateStudentId($schoolYear);

        $this->assertSame(
            (int) explode('_', $existingId)[1] + 1,
            (int) explode('_', $next)[1],
        );
    }
}
