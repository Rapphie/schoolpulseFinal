<?php

namespace Tests\Feature\Teacher;

use App\Models\Classes;
use App\Models\Enrollment;
use App\Models\GradeLevel;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Support\Str;
use Tests\TestCase;

class EnrollmentPageDataTest extends TestCase
{
    public function test_enrollment_index_exposes_page_data_json_and_no_inline_wizard_script(): void
    {
        $schoolYear = SchoolYear::where('is_active', true)->firstOrFail();

        $teacherUser = User::factory()->create([
            'role_id' => 2,
            'temporary_password' => null,
        ]);
        $teacher = Teacher::create([
            'user_id' => $teacherUser->id,
            'phone' => '09170000000',
            'gender' => 'male',
            'date_of_birth' => '1990-01-01',
            'address' => 'Enrollment page test address',
            'qualification' => 'Bachelor of Education',
            'status' => 'active',
        ]);

        $gradeLevel = GradeLevel::firstOrCreate(
            ['level' => 4],
            ['name' => 'Grade 4', 'description' => 'Enrollment page test grade level'],
        );

        $section = Section::create([
            'name' => 'EPD-'.Str::upper(Str::random(5)),
            'grade_level_id' => $gradeLevel->id,
            'description' => 'Enrollment page test section',
        ]);

        Classes::create([
            'section_id' => $section->id,
            'school_year_id' => $schoolYear->id,
            'teacher_id' => $teacher->id,
            'capacity' => 40,
        ]);

        $student = Student::create([
            'lrn' => '123456789012',
            'student_id' => 'EPD-'.Str::upper(Str::random(6)),
            'first_name' => 'Page',
            'last_name' => 'Data',
            'gender' => 'male',
            'birthdate' => '2014-01-01',
            'enrollment_date' => now()->toDateString(),
        ]);

        Enrollment::create([
            'student_id' => $student->id,
            'class_id' => Classes::where('section_id', $section->id)->value('id'),
            'school_year_id' => $schoolYear->id,
            'teacher_id' => $teacher->id,
            'enrollment_date' => now()->toDateString(),
            'status' => 'enrolled',
        ]);

        $response = $this->actingAs($teacherUser)->get(route('teacher.enrollment.index'));

        $response->assertOk();

        // Page state is delivered as a JSON blob consumed by the Vite module.
        $response->assertSee('id="enrollment-page-data"', false);
        $response->assertSee('"allStudents"', false);
        $response->assertSee('"allClasses"', false);
        $response->assertSee('"storeUrl"', false);

        // The former inline wizard script must be gone from the markup; its
        // behaviour now lives in the external Vite module.
        $response->assertDontSee('restoreWizardFromOldInput', false);
        $response->assertDontSee('myEnrollmentDataTables', false);
    }
}
