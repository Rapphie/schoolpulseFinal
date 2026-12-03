<?php

namespace Tests\Feature;

use App\Models\Assessment;
use App\Models\Classes;
use App\Models\Enrollment;
use App\Models\GradeLevel;
use App\Models\Schedule;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\Setting;
use App\Models\Student;
use App\Models\StudentProfile;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\StudentProfileService;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class PanelFeedbackFixesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        Setting::updateOrCreate(['key' => 'teacher_enrollment'], ['value' => '1']);
        Cache::forget('sidebar_settings');
    }

    /**
     * Self-contained base data: the active school year comes from the
     * TestCase seeding; the teacher is created fresh for the test.
     *
     * @return array{teacher: Teacher, schoolYear: SchoolYear}
     */
    private function getBaseTestData(): array
    {
        $activeSchoolYear = SchoolYear::where('is_active', true)->first();
        if (! $activeSchoolYear) {
            $this->markTestSkipped('No active school year found.');
        }

        [, $teacher] = $this->createTeacherUser();

        return [
            'teacher' => $teacher,
            'schoolYear' => $activeSchoolYear,
        ];
    }

    /**
     * @return array{0: User, 1: Teacher}
     */
    private function createTeacherUser(): array
    {
        $user = User::factory()->create([
            'role_id' => 2,
            'temporary_password' => null,
        ]);

        $teacher = Teacher::create([
            'user_id' => $user->id,
            'phone' => '09'.fake()->numerify('#########'),
            'gender' => 'male',
            'date_of_birth' => '1990-01-01',
            'address' => 'Panel feedback test address',
            'qualification' => 'Bachelor of Education',
            'status' => 'active',
        ]);

        return [$user, $teacher];
    }

    private function ensureGradeLevel(int $level): GradeLevel
    {
        return GradeLevel::firstOrCreate(
            ['level' => $level],
            ['name' => 'Grade '.$level, 'description' => 'Panel feedback test grade level'],
        );
    }

    private function makeAdvisedClass(Teacher $teacher, SchoolYear $schoolYear, GradeLevel $gradeLevel, string $prefix): Classes
    {
        $section = Section::create([
            'name' => $prefix.'-'.uniqid(),
            'grade_level_id' => $gradeLevel->id,
            'description' => $prefix.' test section',
        ]);

        return Classes::create([
            'section_id' => $section->id,
            'school_year_id' => $schoolYear->id,
            'teacher_id' => $teacher->id,
            'capacity' => 40,
        ]);
    }

    private function makeSubject(GradeLevel $gradeLevel, string $prefix): Subject
    {
        return Subject::create([
            'name' => $prefix.' Subject '.uniqid(),
            'code' => strtoupper($prefix).uniqid(),
            'grade_level_id' => $gradeLevel->id,
            'description' => $prefix.' test subject',
            'is_active' => true,
        ]);
    }

    private function enrollStudentInClass(Classes $class, SchoolYear $schoolYear, string $firstName = 'Test'): Student
    {
        $student = Student::create([
            'lrn' => fake()->unique()->numerify('############'),
            'student_id' => 'PF-'.uniqid(),
            'first_name' => $firstName,
            'last_name' => 'Student',
            'gender' => 'male',
            'birthdate' => '2014-01-01',
        ]);

        Enrollment::create([
            'student_id' => $student->id,
            'class_id' => $class->id,
            'school_year_id' => $schoolYear->id,
            'teacher_id' => $class->teacher_id,
            'enrollment_date' => now()->toDateString(),
            'status' => 'enrolled',
        ]);

        return $student;
    }

    // ========================================================================
    // 1. Student Profile: Auto-mark previous profile as "promoted"
    // ========================================================================

    public function test_previous_profile_is_marked_promoted_on_re_enrollment(): void
    {
        $data = $this->getBaseTestData();
        $activeSchoolYear = $data['schoolYear'];

        $gradeLevel1 = $this->ensureGradeLevel(1);
        $gradeLevel2 = $this->ensureGradeLevel(2);

        $student = Student::create([
            'lrn' => fake()->unique()->numerify('############'),
            'student_id' => 'PF-PROM-'.uniqid(),
            'first_name' => 'Promotion',
            'last_name' => 'Student',
            'gender' => 'male',
            'birthdate' => '2015-01-01',
        ]);

        // Create a "previous" school year and profile
        $previousSchoolYear = SchoolYear::create([
            'name' => '2024-2025-test-'.uniqid(),
            'start_date' => '2024-06-01',
            'end_date' => '2025-03-31',
            'is_active' => false,
        ]);

        $previousProfile = StudentProfile::create([
            'student_id' => $student->id,
            'school_year_id' => $previousSchoolYear->id,
            'grade_level_id' => $gradeLevel1->id,
            'status' => 'enrolled',
        ]);

        $class = $this->makeAdvisedClass($data['teacher'], $activeSchoolYear, $gradeLevel2, 'PROM');

        // Use the service to create enrollment (this should auto-promote the old profile)
        $service = new StudentProfileService;
        $service->createEnrollmentWithProfile([
            'student_id' => $student->id,
            'class_id' => $class->id,
            'school_year_id' => $activeSchoolYear->id,
            'teacher_id' => $data['teacher']->id,
            'enrollment_date' => now(),
            'status' => 'enrolled',
        ]);

        // Assert the previous profile was marked as "promoted"
        $previousProfile->refresh();
        $this->assertEquals('promoted', $previousProfile->status);
    }

    // ========================================================================
    // 2. Score validation: Reject scores when max_score is not set
    // ========================================================================

    public function test_save_grades_rejects_when_max_score_is_null(): void
    {
        $data = $this->getBaseTestData();
        $teacher = $data['teacher'];
        $activeSchoolYear = $data['schoolYear'];

        $gradeLevel = $this->ensureGradeLevel(4);
        $class = $this->makeAdvisedClass($teacher, $activeSchoolYear, $gradeLevel, 'SG1');
        $subject = $this->makeSubject($gradeLevel, 'SG1');
        Schedule::create([
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'day_of_week' => ['monday'],
            'start_time' => '08:00',
            'end_time' => '09:00',
            'room' => 'R1',
        ]);
        $student = $this->enrollStudentInClass($class, $activeSchoolYear);

        // Create assessment with null max_score
        $assessment = Assessment::create([
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'school_year_id' => $activeSchoolYear->id,
            'name' => 'Test Assessment No Max',
            'type' => 'written_works',
            'max_score' => null,
            'quarter' => 1,
            'assessment_date' => now()->toDateString(),
        ]);

        // Try to save grades via AJAX
        $response = $this->actingAs($teacher->user)->postJson(
            route('teacher.assessments.saveGrades', $class),
            [
                'grades' => [
                    [
                        'student_id' => $student->id,
                        'assessment_id' => $assessment->id,
                        'score' => 5,
                    ],
                ],
            ]
        );

        $response->assertStatus(200);
        $response->assertJsonFragment(['success' => true]);
        $response->assertJsonPath('saved_count', 0);
        $response->assertJsonPath('rejected_count', 1);
    }

    // ========================================================================
    // 3. Score validation: Reject scores exceeding max_score
    // ========================================================================

    public function test_save_grades_rejects_score_exceeding_max(): void
    {
        $data = $this->getBaseTestData();
        $teacher = $data['teacher'];
        $activeSchoolYear = $data['schoolYear'];

        $gradeLevel = $this->ensureGradeLevel(4);
        $class = $this->makeAdvisedClass($teacher, $activeSchoolYear, $gradeLevel, 'SG2');
        $subject = $this->makeSubject($gradeLevel, 'SG2');
        Schedule::create([
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'day_of_week' => ['monday'],
            'start_time' => '08:00',
            'end_time' => '09:00',
            'room' => 'R1',
        ]);
        $student = $this->enrollStudentInClass($class, $activeSchoolYear);

        $assessment = Assessment::create([
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'school_year_id' => $activeSchoolYear->id,
            'name' => 'Test Assessment Max 10',
            'type' => 'written_works',
            'max_score' => 10,
            'quarter' => 1,
            'assessment_date' => now()->toDateString(),
        ]);

        // Score exceeds max
        $response = $this->actingAs($teacher->user)->postJson(
            route('teacher.assessments.saveGrades', $class),
            [
                'grades' => [
                    [
                        'student_id' => $student->id,
                        'assessment_id' => $assessment->id,
                        'score' => 12,
                    ],
                ],
            ]
        );

        $response->assertStatus(200);
        $response->assertJsonFragment(['success' => true]);
        $response->assertJsonPath('saved_count', 0);
        $response->assertJsonPath('rejected_count', 1);
    }

    // ========================================================================
    // 4. ScheduleController: Block schedule creation for Grades 1-3
    // ========================================================================

    public function test_schedule_controller_blocks_grade_1_3_schedule_creation(): void
    {
        $data = $this->getBaseTestData();
        $activeSchoolYear = $data['schoolYear'];

        $adminUser = User::where('role_id', 1)->firstOrFail();

        $gradeLevel = $this->ensureGradeLevel(2);
        $class = $this->makeAdvisedClass($data['teacher'], $activeSchoolYear, $gradeLevel, 'G123');
        $subject = $this->makeSubject($gradeLevel, 'G123');

        $response = $this->actingAs($adminUser)->post(route('admin.schedules.store'), [
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'teacher_id' => $data['teacher']->id,
            'day_of_week' => ['monday'],
            'start_time' => '08:00',
            'end_time' => '09:00',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('error');
    }

    // ========================================================================
    // 5. ScheduleController: Block adviser gets rejected for new schedule
    // ========================================================================

    public function test_schedule_controller_blocks_block_adviser_assignment(): void
    {
        $data = $this->getBaseTestData();
        $activeSchoolYear = $data['schoolYear'];

        $adminUser = User::where('role_id', 1)->firstOrFail();

        // A block adviser (Grades 1-3) has a full load.
        [, $blockTeacher] = $this->createTeacherUser();
        $this->makeAdvisedClass($blockTeacher, $activeSchoolYear, $this->ensureGradeLevel(2), 'BA');

        // Try to assign this block adviser to a Grade 4-6 class
        $upperGradeClass = $this->makeAdvisedClass($data['teacher'], $activeSchoolYear, $this->ensureGradeLevel(5), 'UP');
        $subject = $this->makeSubject($this->ensureGradeLevel(5), 'UP');

        $response = $this->actingAs($adminUser)->post(route('admin.schedules.store'), [
            'class_id' => $upperGradeClass->id,
            'subject_id' => $subject->id,
            'teacher_id' => $blockTeacher->id,
            'day_of_week' => ['monday'],
            'start_time' => '13:00',
            'end_time' => '14:00',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('error');
    }

    // ========================================================================
    // 6. Attendance: All Day toggle only for Grades 1-3 advisers
    // ========================================================================

    public function test_attendance_page_shows_all_day_toggle_for_grade_4_6_adviser(): void
    {
        $data = $this->getBaseTestData();
        $activeSchoolYear = $data['schoolYear'];
        $teacher = $data['teacher'];

        // A Grade 4-6 adviser who is not a block adviser and has a schedule.
        $gradeLevel = $this->ensureGradeLevel(5);
        $class = $this->makeAdvisedClass($teacher, $activeSchoolYear, $gradeLevel, 'AD4');
        $subject = $this->makeSubject($gradeLevel, 'AD4');
        Schedule::create([
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'day_of_week' => ['monday'],
            'start_time' => '08:00',
            'end_time' => '09:00',
            'room' => 'R1',
        ]);

        $response = $this->actingAs($teacher->user)->get(route('teacher.attendance.take'));

        $response->assertStatus(200);
        $response->assertSee('Apply to All Subjects of the Day');
    }

    public function test_attendance_page_shows_all_day_toggle_for_grade_1_3_adviser(): void
    {
        $data = $this->getBaseTestData();
        $activeSchoolYear = $data['schoolYear'];
        $teacher = $data['teacher'];

        // A Grade 1-3 block adviser with a schedule in their class.
        $gradeLevel = $this->ensureGradeLevel(2);
        $class = $this->makeAdvisedClass($teacher, $activeSchoolYear, $gradeLevel, 'AD1');
        $subject = $this->makeSubject($gradeLevel, 'AD1');
        Schedule::create([
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'day_of_week' => ['monday'],
            'start_time' => '08:00',
            'end_time' => '09:00',
            'room' => 'R1',
        ]);

        $response = $this->actingAs($teacher->user)->get(route('teacher.attendance.take'));

        $response->assertStatus(200);
        $response->assertSee('Apply to All Subjects of the Day');
    }

    public function test_oral_participation_update_max_score_uses_subject_teacher_attribution(): void
    {
        $data = $this->getBaseTestData();
        $activeSchoolYear = $data['schoolYear'];
        $adviser = $data['teacher'];

        $subjectTeacher = Teacher::whereHas('user')
            ->where('id', '!=', $adviser->id)
            ->first();

        if (! $subjectTeacher) {
            $subjectTeacherUser = User::factory()->create([
                'role_id' => 2,
                'temporary_password' => null,
            ]);

            $subjectTeacher = Teacher::create([
                'user_id' => $subjectTeacherUser->id,
                'phone' => '09'.fake()->numerify('#########'),
                'gender' => 'male',
                'date_of_birth' => '1990-01-01',
                'address' => 'Test Address',
                'qualification' => 'Bachelor of Education',
                'status' => 'active',
            ]);
        }

        $gradeLevel = $this->ensureGradeLevel(4);

        $section = Section::create([
            'name' => 'OP-ATTR-'.uniqid(),
            'grade_level_id' => $gradeLevel->id,
            'description' => 'Oral participation attribution test section',
        ]);

        $class = Classes::create([
            'section_id' => $section->id,
            'school_year_id' => $activeSchoolYear->id,
            'teacher_id' => $adviser->id,
            'capacity' => 40,
        ]);

        $subject = Subject::create([
            'name' => 'OP Subject '.uniqid(),
            'code' => 'OP'.uniqid(),
            'grade_level_id' => $gradeLevel->id,
            'description' => 'Attribution test subject',
            'is_active' => true,
        ]);

        Schedule::create([
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'teacher_id' => $subjectTeacher->id,
            'day_of_week' => ['monday'],
            'start_time' => '08:00',
            'end_time' => '09:00',
            'room' => 'A1',
        ]);

        $response = $this->actingAs($adviser->user)->postJson(
            route('teacher.oral-participation.updateMaxScore', $class),
            [
                'subject_id' => $subject->id,
                'quarter' => 1,
                'max_score' => 10,
            ]
        );

        $response->assertStatus(200);
        $response->assertJsonFragment(['success' => true]);

        $assessment = Assessment::where('class_id', $class->id)
            ->where('subject_id', $subject->id)
            ->where('quarter', 1)
            ->where('type', 'oral_participation')
            ->first();

        $this->assertNotNull($assessment);
        $this->assertEquals($subjectTeacher->id, $assessment->teacher_id);
    }

    public function test_enrollment_index_keeps_highest_grade_students_with_enrolled_status_eligible(): void
    {
        $data = $this->getBaseTestData();
        $currentSchoolYear = $data['schoolYear'];
        $teacher = $data['teacher'];

        $highestGradeLevel = $this->ensureGradeLevel(6);

        $previousStart = $currentSchoolYear->start_date->copy()->subYear();
        $previousEnd = $currentSchoolYear->start_date->copy()->subDay();

        $previousSchoolYear = SchoolYear::create([
            'name' => $previousStart->format('Y').'-'.$previousEnd->format('Y').'-test',
            'start_date' => $previousStart->toDateString(),
            'end_date' => $previousEnd->toDateString(),
            'is_active' => false,
        ]);

        $section = Section::create([
            'name' => 'ENR-ELIG-'.uniqid(),
            'grade_level_id' => $highestGradeLevel->id,
            'description' => 'Enrollment eligibility test section',
        ]);

        $class = Classes::create([
            'section_id' => $section->id,
            'school_year_id' => $previousSchoolYear->id,
            'teacher_id' => $teacher->id,
            'capacity' => 40,
        ]);

        $student = Student::create([
            'lrn' => fake()->unique()->numerify('############'),
            'student_id' => 'ENR-'.uniqid(),
            'first_name' => 'Eligible',
            'last_name' => 'Student',
            'gender' => 'male',
            'birthdate' => '2014-01-01',
        ]);

        StudentProfile::create([
            'student_id' => $student->id,
            'school_year_id' => $previousSchoolYear->id,
            'grade_level_id' => $highestGradeLevel->id,
            'status' => 'enrolled',
        ]);

        Enrollment::create([
            'student_id' => $student->id,
            'class_id' => $class->id,
            'school_year_id' => $previousSchoolYear->id,
            'teacher_id' => $teacher->id,
            'enrollment_date' => now(),
            'status' => 'enrolled',
        ]);

        $response = $this->actingAs($teacher->user)
            ->get(route('teacher.enrollment.index', ['school_year_id' => $currentSchoolYear->id]));

        $response->assertStatus(200);
        $response->assertSee('Eligible');
        $response->assertSee('Student');
    }

    public function test_attendance_records_default_summary_range_is_last_fourteen_days(): void
    {
        $data = $this->getBaseTestData();
        $teacher = $data['teacher'];

        // The records page needs at least one schedule for the teacher.
        $gradeLevel = $this->ensureGradeLevel(5);
        $class = $this->makeAdvisedClass($teacher, $data['schoolYear'], $gradeLevel, 'ARR');
        $subject = $this->makeSubject($gradeLevel, 'ARR');
        Schedule::create([
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'day_of_week' => ['monday'],
            'start_time' => '08:00',
            'end_time' => '09:00',
            'room' => 'R1',
        ]);

        $expectedFrom = now()->subDays(13)->toDateString();
        $expectedTo = now()->toDateString();

        $response = $this->actingAs($teacher->user)->get(route('teacher.attendance.records'));

        $response->assertStatus(200);
        $response->assertViewHas('defaultSummaryDateFrom', $expectedFrom);
        $response->assertViewHas('defaultSummaryDateTo', $expectedTo);
    }

    public function test_schedule_update_accepts_class_based_payload(): void
    {
        $data = $this->getBaseTestData();
        $activeSchoolYear = $data['schoolYear'];
        $teacher = $data['teacher'];

        $adminUser = User::where('role_id', 1)->firstOrFail();

        $gradeLevel = $this->ensureGradeLevel(4);

        $section = Section::create([
            'name' => 'SCH-UPD-'.uniqid(),
            'grade_level_id' => $gradeLevel->id,
            'description' => 'Schedule update test section',
        ]);

        $class = Classes::create([
            'section_id' => $section->id,
            'school_year_id' => $activeSchoolYear->id,
            'teacher_id' => $teacher->id,
            'capacity' => 40,
        ]);

        $subject = Subject::create([
            'name' => 'Schedule Subject '.uniqid(),
            'code' => 'SS'.uniqid(),
            'grade_level_id' => $gradeLevel->id,
            'description' => 'Schedule test subject',
            'is_active' => true,
        ]);

        $schedule = Schedule::create([
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'day_of_week' => ['monday'],
            'start_time' => '08:00',
            'end_time' => '09:00',
            'room' => 'Old Room',
        ]);

        $response = $this->actingAs($adminUser)->put(route('admin.schedules.update', $schedule), [
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'day_of_week' => ['tuesday'],
            'start_time' => '09:00',
            'end_time' => '10:00',
            'room' => 'New Room',
        ]);

        $response->assertRedirect(route('admin.schedules.index'));

        $schedule->refresh();
        $this->assertEquals('New Room', $schedule->room);
        $this->assertEquals('09:00:00', $schedule->start_time->format('H:i:s'));
        $this->assertEquals(['tuesday'], $schedule->day_of_week);
    }
}
