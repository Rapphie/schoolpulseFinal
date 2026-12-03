<?php

namespace Tests\Feature\Teacher;

use App\Models\Classes;
use App\Models\Enrollment;
use App\Models\GradeLevel;
use App\Models\Schedule;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Support\Str;
use Tests\TestCase;

class AssessmentsPageDataTest extends TestCase
{
    public function test_assessments_index_exposes_page_data_json_and_no_inline_grade_script(): void
    {
        $schoolYear = SchoolYear::where('is_active', true)->firstOrFail();

        $teacherUser = User::factory()->create([
            'role_id' => 2,
            'temporary_password' => null,
        ]);
        $teacher = Teacher::create([
            'user_id' => $teacherUser->id,
            'phone' => '09170000001',
            'gender' => 'male',
            'date_of_birth' => '1990-01-01',
            'address' => 'Assessments page test address',
            'qualification' => 'Bachelor of Education',
            'status' => 'active',
        ]);

        $gradeLevel = GradeLevel::firstOrCreate(
            ['level' => 5],
            ['name' => 'Grade 5', 'description' => 'Assessments page test grade level'],
        );
        $section = Section::create([
            'name' => 'APD-'.Str::upper(Str::random(5)),
            'grade_level_id' => $gradeLevel->id,
            'description' => 'Assessments page test section',
        ]);
        $class = Classes::create([
            'section_id' => $section->id,
            'school_year_id' => $schoolYear->id,
            'teacher_id' => $teacher->id,
            'capacity' => 40,
        ]);

        $subject = Subject::create([
            'name' => 'APD Subject '.Str::random(4),
            'code' => 'APD'.Str::random(4),
            'grade_level_id' => $gradeLevel->id,
            'description' => 'Assessments page test subject',
            'is_active' => true,
        ]);

        Schedule::create([
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'day_of_week' => ['monday'],
            'start_time' => '08:00',
            'end_time' => '09:00',
            'room' => 'R1',
        ]);

        $student = Student::create([
            'lrn' => '987654321012',
            'student_id' => 'APD-'.Str::upper(Str::random(6)),
            'first_name' => 'Assess',
            'last_name' => 'Page',
            'gender' => 'female',
            'birthdate' => '2013-01-01',
        ]);

        Enrollment::create([
            'student_id' => $student->id,
            'class_id' => $class->id,
            'school_year_id' => $schoolYear->id,
            'teacher_id' => $teacher->id,
            'enrollment_date' => now()->toDateString(),
            'status' => 'enrolled',
        ]);

        $response = $this->actingAs($teacherUser)->get(route('teacher.assessments.index', $class));

        $response->assertOk();
        $response->assertSee('id="assessments-page-data"', false);
        $response->assertSee('"saveGradesEndpoint"', false);
        $response->assertSee('"typeWeights"', false);

        // Behaviour moved to the Vite module; its internals must not be inline.
        $response->assertDontSee('autoSaveDelayMs', false);
    }
}
