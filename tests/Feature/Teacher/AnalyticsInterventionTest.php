<?php

namespace Tests\Feature\Teacher;

use App\Models\Classes;
use App\Models\Enrollment;
use App\Models\GradeLevel;
use App\Models\Role;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentIntervention;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Support\Str;
use Tests\TestCase;

class AnalyticsInterventionTest extends TestCase
{
    private SchoolYear $schoolYear;

    private Teacher $teacher;

    private User $teacherUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        SchoolYear::query()->update(['is_active' => false]);
        $this->schoolYear = SchoolYear::create([
            'name' => 'SY-'.Str::lower(Str::random(8)),
            'start_date' => now()->startOfMonth()->toDateString(),
            'end_date' => now()->addMonths(10)->endOfMonth()->toDateString(),
            'is_active' => true,
            'is_promotion_open' => false,
        ]);

        $role = Role::firstOrCreate(['name' => 'teacher'], ['description' => 'Teacher']);
        $this->teacherUser = User::factory()->create(['role_id' => $role->id]);
        $this->teacher = Teacher::create([
            'user_id' => $this->teacherUser->id,
            'first_name' => 'Test',
            'last_name' => 'Teacher',
            'phone' => '09'.fake()->numerify('#########'),
            'gender' => 'male',
            'date_of_birth' => '1990-01-01',
            'address' => 'Test address',
            'qualification' => 'Bachelor of Education',
            'status' => 'active',
        ]);
    }

    private function createStudent(string $firstName, string $lastName): Student
    {
        return Student::create([
            'student_id' => 'STU-'.strtoupper(Str::random(6)),
            'lrn' => fake()->unique()->numerify('###########'),
            'first_name' => $firstName,
            'last_name' => $lastName,
            'gender' => 'male',
            'birthdate' => '2010-01-01',
            'enrollment_date' => now()->toDateString(),
        ]);
    }

    public function test_student_intervention_can_be_created(): void
    {
        $student = $this->createStudent('John', 'Doe');

        $intervention = StudentIntervention::create([
            'student_id' => $student->id,
            'teacher_id' => $this->teacher->id,
            'school_year_id' => $this->schoolYear->id,
            'status' => 'pending',
            'remarks' => 'High absence rate detected',
            'risk_context' => [
                'risk_label' => 'High Risk',
                'forecast_pct' => 72.5,
            ],
        ]);

        $this->assertDatabaseHas('student_interventions', [
            'id' => $intervention->id,
            'student_id' => $student->id,
            'teacher_id' => $this->teacher->id,
            'school_year_id' => $this->schoolYear->id,
            'status' => 'pending',
            'remarks' => 'High absence rate detected',
        ]);

        $this->assertEquals('pending', $intervention->status);
        $this->assertNull($intervention->resolved_at);
    }

    public function test_student_intervention_can_be_marked_as_mended(): void
    {
        $student = $this->createStudent('Jane', 'Smith');

        $intervention = StudentIntervention::create([
            'student_id' => $student->id,
            'teacher_id' => $this->teacher->id,
            'school_year_id' => $this->schoolYear->id,
            'status' => 'pending',
            'remarks' => null,
        ]);

        $intervention->markAsMended('Counseling session completed successfully.');

        $intervention->refresh();
        $this->assertEquals('mended', $intervention->status);
        $this->assertEquals('Counseling session completed successfully.', $intervention->remarks);
        $this->assertNotNull($intervention->resolved_at);
    }

    public function test_student_intervention_can_be_reopened(): void
    {
        $student = $this->createStudent('Bob', 'Johnson');

        $intervention = StudentIntervention::create([
            'student_id' => $student->id,
            'teacher_id' => $this->teacher->id,
            'school_year_id' => $this->schoolYear->id,
            'status' => 'mended',
            'remarks' => 'Resolved',
            'resolved_at' => now(),
        ]);

        $intervention->markAsPending();
        $intervention->refresh();

        $this->assertEquals('pending', $intervention->status);
        $this->assertNull($intervention->resolved_at);
    }

    public function test_update_or_create_prevents_duplicate_interventions(): void
    {
        $student = $this->createStudent('Charlie', 'Brown');

        $intervention1 = StudentIntervention::updateOrCreate(
            [
                'student_id' => $student->id,
                'school_year_id' => $this->schoolYear->id,
            ],
            [
                'teacher_id' => $this->teacher->id,
                'status' => 'pending',
                'remarks' => 'First flag',
            ]
        );

        $intervention2 = StudentIntervention::updateOrCreate(
            [
                'student_id' => $student->id,
                'school_year_id' => $this->schoolYear->id,
            ],
            [
                'teacher_id' => $this->teacher->id,
                'status' => 'pending',
                'remarks' => 'Updated flag',
            ]
        );

        $this->assertEquals($intervention1->id, $intervention2->id);
        $this->assertEquals('Updated flag', $intervention2->fresh()->remarks);
    }

    public function test_scope_pending_returns_only_pending(): void
    {
        $student1 = $this->createStudent('Dave', 'Wilson');
        $student2 = $this->createStudent('Eve', 'Davis');

        StudentIntervention::create([
            'student_id' => $student1->id,
            'teacher_id' => $this->teacher->id,
            'school_year_id' => $this->schoolYear->id,
            'status' => 'pending',
        ]);
        StudentIntervention::create([
            'student_id' => $student2->id,
            'teacher_id' => $this->teacher->id,
            'school_year_id' => $this->schoolYear->id,
            'status' => 'mended',
            'resolved_at' => now(),
        ]);

        $pending = StudentIntervention::where('teacher_id', $this->teacher->id)
            ->where('school_year_id', $this->schoolYear->id)
            ->pending()
            ->count();
        $mended = StudentIntervention::where('teacher_id', $this->teacher->id)
            ->where('school_year_id', $this->schoolYear->id)
            ->mended()
            ->count();

        $this->assertEquals(1, $pending);
        $this->assertEquals(1, $mended);
    }

    /**
     * Enroll a student in a class advised by the test teacher so the
     * student-access policy recognizes the relationship.
     */
    private function enrollStudentInTeacherClass(Student $student): Classes
    {
        $gradeLevel = GradeLevel::create([
            'name' => 'Grade '.random_int(1, 6),
            'level' => random_int(1, 6),
            'description' => 'Intervention test grade level',
        ]);

        $section = Section::create([
            'name' => 'INT-'.strtoupper(Str::random(4)),
            'grade_level_id' => $gradeLevel->id,
            'description' => 'Intervention test section',
        ]);

        $class = Classes::create([
            'section_id' => $section->id,
            'school_year_id' => $this->schoolYear->id,
            'teacher_id' => $this->teacher->id,
            'capacity' => 30,
        ]);

        Enrollment::create([
            'student_id' => $student->id,
            'class_id' => $class->id,
            'school_year_id' => $this->schoolYear->id,
            'teacher_id' => $this->teacher->id,
            'enrollment_date' => now()->toDateString(),
            'status' => 'enrolled',
        ]);

        return $class;
    }

    public function test_flag_ajax_endpoint_creates_intervention(): void
    {
        $student = $this->createStudent('Flag', 'Test');
        $this->enrollStudentInTeacherClass($student);

        $response = $this->actingAs($this->teacherUser)
            ->postJson(route('teacher.analytics.intervention.flag'), [
                'student_id' => $student->id,
                'risk_label' => 'High Risk',
                'forecast_pct' => 65.0,
                'remarks' => 'Test flag via AJAX',
            ]);

        $response->assertOk()
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('student_interventions', [
            'student_id' => $student->id,
            'teacher_id' => $this->teacher->id,
            'status' => 'pending',
            'remarks' => 'Test flag via AJAX',
        ]);
    }

    public function test_mend_ajax_endpoint_marks_as_mended(): void
    {
        $student = $this->createStudent('Mend', 'Test');

        $intervention = StudentIntervention::create([
            'student_id' => $student->id,
            'teacher_id' => $this->teacher->id,
            'school_year_id' => $this->schoolYear->id,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->teacherUser)
            ->postJson(route('teacher.analytics.intervention.mend', $intervention->id), [
                'remarks' => 'Resolved via AJAX',
            ]);

        $response->assertOk()
            ->assertJson(['success' => true]);

        $intervention->refresh();
        $this->assertEquals('mended', $intervention->status);
        $this->assertEquals('Resolved via AJAX', $intervention->remarks);
        $this->assertNotNull($intervention->resolved_at);
    }

    public function test_reopen_ajax_endpoint_marks_as_pending(): void
    {
        $student = $this->createStudent('Reopen', 'Test');

        $intervention = StudentIntervention::create([
            'student_id' => $student->id,
            'teacher_id' => $this->teacher->id,
            'school_year_id' => $this->schoolYear->id,
            'status' => 'mended',
            'resolved_at' => now(),
        ]);

        $response = $this->actingAs($this->teacherUser)
            ->postJson(route('teacher.analytics.intervention.reopen', $intervention->id));

        $response->assertOk()
            ->assertJson(['success' => true]);

        $intervention->refresh();
        $this->assertEquals('pending', $intervention->status);
        $this->assertNull($intervention->resolved_at);
    }

    public function test_mend_endpoint_authorization_fails_for_different_teacher(): void
    {
        $otherTeacherUser = User::factory()->create(['role_id' => Role::firstOrCreate(['name' => 'teacher'])->id]);
        $otherTeacher = Teacher::create([
            'user_id' => $otherTeacherUser->id,
            'first_name' => 'Other',
            'last_name' => 'Teacher',
            'phone' => '09'.fake()->numerify('#########'),
            'gender' => 'female',
            'date_of_birth' => '1990-01-01',
            'address' => 'Other address',
            'qualification' => 'Bachelor',
            'status' => 'active',
        ]);

        $student = $this->createStudent('Auth', 'Test');
        $intervention = StudentIntervention::create([
            'student_id' => $student->id,
            'teacher_id' => $otherTeacher->id,
            'school_year_id' => $this->schoolYear->id,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->teacherUser)
            ->postJson(route('teacher.analytics.intervention.mend', $intervention->id));

        $response->assertStatus(403)
            ->assertJson(['success' => false]);
    }

    public function test_mended_students_excluded_from_intervention_queue(): void
    {
        $student = $this->createStudent('Mended', 'Student');

        StudentIntervention::create([
            'student_id' => $student->id,
            'teacher_id' => $this->teacher->id,
            'school_year_id' => $this->schoolYear->id,
            'status' => 'mended',
            'remarks' => 'Already resolved',
            'resolved_at' => now(),
        ]);

        $response = $this->actingAs($this->teacherUser)
            ->get(route('teacher.analytics.absenteeism'));

        $response->assertOk();

        $interventionQueue = $response->viewData('interventionQueue') ?? [];

        $studentIds = collect($interventionQueue)->pluck('student_id')->toArray();

        $this->assertNotContains($student->id, $studentIds);
    }
}
