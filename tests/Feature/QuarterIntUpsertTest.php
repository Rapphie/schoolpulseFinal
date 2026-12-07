<?php

namespace Tests\Feature;

use App\Jobs\RecalculateQuarterGradesJob;
use App\Models\Assessment;
use App\Models\AssessmentScore;
use App\Models\Attendance;
use App\Models\Classes;
use App\Models\Enrollment;
use App\Models\Grade;
use App\Models\GradeLevel;
use App\Models\Schedule;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentProfile;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\AssessmentWeightService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Bulk upsert write paths bypass Eloquent model events, so each path must
 * explicitly populate and update `quarter_int` to prevent NULL drift.
 */
class QuarterIntUpsertTest extends TestCase
{
    private SchoolYear $schoolYear;

    private Section $section;

    private Classes $class;

    private Subject $subject;

    private User $teacherUser;

    private Teacher $teacher;

    private Student $student;

    private StudentProfile $profile;

    protected function setUp(): void
    {
        parent::setUp();

        $this->schoolYear = SchoolYear::where('is_active', true)->firstOrFail();

        $gradeLevel = GradeLevel::create([
            'name' => 'QuarterInt Grade '.Str::random(4),
            'level' => 6,
        ]);
        $this->section = Section::create([
            'name' => 'QuarterInt Section '.Str::random(4),
            'grade_level_id' => $gradeLevel->id,
        ]);

        $this->teacherUser = User::factory()->create([
            'role_id' => 2,
            'password' => Hash::make('password'),
            'temporary_password' => null,
        ]);
        $this->teacher = Teacher::create([
            'user_id' => $this->teacherUser->id,
            'phone' => '09170000010',
            'gender' => 'female',
            'date_of_birth' => '1990-01-01',
            'qualification' => 'Bachelor of Education',
            'status' => 'active',
        ]);

        $this->class = Classes::create([
            'section_id' => $this->section->id,
            'school_year_id' => $this->schoolYear->id,
            'teacher_id' => $this->teacher->id,
            'capacity' => 40,
        ]);

        $this->subject = Subject::create([
            'grade_level_id' => $gradeLevel->id,
            'name' => 'Science '.Str::random(4),
            'code' => 'SCI'.Str::random(4),
            'is_active' => true,
        ]);

        Schedule::create([
            'class_id' => $this->class->id,
            'subject_id' => $this->subject->id,
            'teacher_id' => $this->teacher->id,
            'day_of_week' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'],
            'start_time' => '08:00:00',
            'end_time' => '09:00:00',
        ]);

        $this->student = Student::create([
            'student_id' => 'QINT-'.Str::random(6),
            'first_name' => 'Quarter',
            'last_name' => 'Learner',
            'gender' => 'male',
            'birthdate' => '2014-01-01',
        ]);

        $this->profile = StudentProfile::create([
            'student_id' => $this->student->id,
            'school_year_id' => $this->schoolYear->id,
            'grade_level_id' => $gradeLevel->id,
            'status' => StudentProfile::STATUS_ENROLLED,
        ]);

        Enrollment::create([
            'student_id' => $this->student->id,
            'class_id' => $this->class->id,
            'school_year_id' => $this->schoolYear->id,
            'teacher_id' => $this->teacher->id,
            'student_profile_id' => $this->profile->id,
            'enrollment_date' => now()->toDateString(),
            'status' => 'enrolled',
        ]);
    }

    public function test_recalculate_quarter_grades_populates_and_updates_quarter_int(): void
    {
        $weightService = app(AssessmentWeightService::class);

        // Empty-assessments path (writes 0.0 grade rows).
        (new RecalculateQuarterGradesJob(
            $this->class->id,
            $this->subject->id,
            2,
            $this->teacher->id,
            $this->schoolYear->id,
            [$this->student->id]
        ))->handle($weightService);

        $this->assertDatabaseHas('grades', [
            'student_id' => $this->student->id,
            'subject_id' => $this->subject->id,
            'teacher_id' => $this->teacher->id,
            'school_year_id' => $this->schoolYear->id,
            'quarter' => '2',
            'quarter_int' => 2,
        ]);

        // Scored-assessments path must also backfill an existing NULL quarter_int.
        Grade::query()
            ->where('student_id', $this->student->id)
            ->where('quarter', '2')
            ->update(['quarter_int' => null]);

        $assessment = Assessment::create([
            'class_id' => $this->class->id,
            'subject_id' => $this->subject->id,
            'teacher_id' => $this->teacher->id,
            'school_year_id' => $this->schoolYear->id,
            'name' => 'Written Work 1',
            'type' => Assessment::TYPE_WRITTEN_WORKS,
            'max_score' => 20,
            'quarter' => 2,
            'assessment_date' => now()->toDateString(),
        ]);

        AssessmentScore::create([
            'assessment_id' => $assessment->id,
            'student_id' => $this->student->id,
            'student_profile_id' => $this->profile->id,
            'score' => 18,
        ]);

        (new RecalculateQuarterGradesJob(
            $this->class->id,
            $this->subject->id,
            2,
            $this->teacher->id,
            $this->schoolYear->id,
            [$this->student->id]
        ))->handle($weightService);

        $this->assertDatabaseHas('grades', [
            'student_id' => $this->student->id,
            'subject_id' => $this->subject->id,
            'teacher_id' => $this->teacher->id,
            'school_year_id' => $this->schoolYear->id,
            'quarter' => '2',
            'quarter_int' => 2,
        ]);
    }

    public function test_save_attendance_populates_and_updates_quarter_int(): void
    {
        $date = now()->toDateString();

        $response = $this->actingAs($this->teacherUser)->post(
            route('teacher.attendance.save'),
            [
                'section_id' => $this->section->id,
                'subject_id' => $this->subject->id,
                'date' => $date,
                'quarter' => '2nd Quarter',
                'status' => [$this->student->id => Attendance::STATUS_PRESENT],
            ],
            ['Accept' => 'application/json']
        );

        $response->assertOk();

        $this->assertDatabaseHas('attendances', [
            'student_id' => $this->student->id,
            'subject_id' => $this->subject->id,
            'school_year_id' => $this->schoolYear->id,
            'quarter' => '2nd Quarter',
            'quarter_int' => 2,
        ]);

        // Re-saving must also backfill an existing row whose quarter_int was NULL.
        Attendance::query()
            ->where('student_id', $this->student->id)
            ->update(['quarter_int' => null]);

        $this->actingAs($this->teacherUser)->post(
            route('teacher.attendance.save'),
            [
                'section_id' => $this->section->id,
                'subject_id' => $this->subject->id,
                'date' => $date,
                'quarter' => '2nd Quarter',
                'status' => [$this->student->id => Attendance::STATUS_LATE],
            ],
            ['Accept' => 'application/json']
        )->assertOk();

        $this->assertDatabaseHas('attendances', [
            'student_id' => $this->student->id,
            'subject_id' => $this->subject->id,
            'school_year_id' => $this->schoolYear->id,
            'status' => Attendance::STATUS_LATE,
            'quarter_int' => 2,
        ]);
    }
}
