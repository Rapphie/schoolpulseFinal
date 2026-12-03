<?php

namespace Tests\Feature;

use App\Models\Classes;
use App\Models\GradeLevel;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ClassRecordImportScopingTest extends TestCase
{
    private User $teacherUser;

    private Teacher $teacher;

    private Section $ownSection;

    private Section $foreignSection;

    protected function setUp(): void
    {
        parent::setUp();

        $schoolYear = SchoolYear::where('is_active', true)->firstOrFail();

        $gradeLevel = GradeLevel::create([
            'name' => 'Scoping Grade '.uniqid(),
            'level' => 9,
        ]);

        $this->teacherUser = User::factory()->create([
            'role_id' => 2,
            'password' => Hash::make('password'),
            'temporary_password' => null,
        ]);

        $this->teacher = Teacher::create([
            'user_id' => $this->teacherUser->id,
            'phone' => '09170000001',
            'gender' => 'male',
            'date_of_birth' => '1990-01-01',
            'address' => 'Scoping test address',
            'qualification' => 'Bachelor of Education',
            'status' => 'active',
        ]);

        $this->ownSection = Section::create([
            'name' => 'Own-'.uniqid(),
            'grade_level_id' => $gradeLevel->id,
        ]);

        $this->foreignSection = Section::create([
            'name' => 'Foreign-'.uniqid(),
            'grade_level_id' => $gradeLevel->id,
        ]);

        Classes::create([
            'section_id' => $this->ownSection->id,
            'school_year_id' => $schoolYear->id,
            'teacher_id' => $this->teacher->id,
            'capacity' => 40,
        ]);

        Classes::create([
            'section_id' => $this->foreignSection->id,
            'school_year_id' => $schoolYear->id,
            'teacher_id' => null,
            'capacity' => 40,
        ]);
    }

    public function test_teacher_can_import_into_their_own_advisory_section(): void
    {
        $response = $this->actingAs($this->teacherUser)
            ->postJson(route('teacher.class-record.save'), [
                'section_id' => $this->ownSection->id,
                'headerData' => ['grade_level' => 'Grade 9'],
                'maleStudents' => [
                    ['first_name' => 'Scoped', 'last_name' => 'Learner', 'lrn' => '900000000001'],
                ],
                'femaleStudents' => [],
            ]);

        $response->assertOk()->assertJson(['success' => true]);

        $this->assertDatabaseHas('students', [
            'first_name' => 'Scoped',
            'last_name' => 'Learner',
            'lrn' => '900000000001',
        ]);
    }

    public function test_teacher_cannot_import_into_a_foreign_section(): void
    {
        $response = $this->actingAs($this->teacherUser)
            ->postJson(route('teacher.class-record.save'), [
                'section_id' => $this->foreignSection->id,
                'headerData' => [],
                'maleStudents' => [
                    ['first_name' => 'Blocked', 'last_name' => 'Learner'],
                ],
                'femaleStudents' => [],
            ]);

        $response->assertForbidden();

        $this->assertDatabaseMissing('students', [
            'first_name' => 'Blocked',
            'last_name' => 'Learner',
        ]);
    }

    public function test_duplicate_detection_runs_before_any_insert(): void
    {
        Student::create([
            'student_id' => 'EXIST-'.uniqid(),
            'first_name' => 'Already',
            'last_name' => 'Present',
            'gender' => 'male',
            'birthdate' => '2012-01-01',
        ]);

        $response = $this->actingAs($this->teacherUser)
            ->postJson(route('teacher.class-record.save'), [
                'section_id' => $this->ownSection->id,
                'headerData' => [],
                'maleStudents' => [
                    ['first_name' => 'Already', 'last_name' => 'Present'],
                ],
                'femaleStudents' => [
                    ['first_name' => 'Brand', 'last_name' => 'New'],
                ],
            ]);

        $response->assertStatus(409)->assertJson(['error' => true]);

        // The whole import was rejected — the new student must not exist.
        $this->assertDatabaseMissing('students', [
            'first_name' => 'Brand',
            'last_name' => 'New',
        ]);
    }

    public function test_malformed_payload_is_rejected_by_validation(): void
    {
        $this->actingAs($this->teacherUser)
            ->postJson(route('teacher.class-record.save'), [
                'section_id' => $this->ownSection->id,
                'headerData' => [],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['maleStudents', 'femaleStudents']);
    }
}
