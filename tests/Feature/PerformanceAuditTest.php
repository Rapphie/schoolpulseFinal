<?php

namespace Tests\Feature;

use App\Models\Assessment;
use App\Models\Classes;
use App\Models\Enrollment;
use App\Models\Grade;
use App\Models\GradeLevel;
use App\Models\GradeLevelSubject;
use App\Models\Guardian;
use App\Models\LLC;
use App\Models\Schedule;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentIntervention;
use App\Models\StudentProfile;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Application-wide N+1 regression audit.
 *
 * Visits every page that a role can open with a realistic data set and
 * asserts two things:
 *
 *  1. lazy loading is never triggered (Laravel arms its N+1 detector only
 *     for models hydrated as collections, which is exactly the loop case);
 *  2. no page issues the same SQL statement more than a handful of times,
 *     which catches direct-#query-in-a-loop code the lazy detector misses.
 *
 * This is intentionally a whole-application sweep: adding a new loop with a
 * lazy relation fails this test even if no other test touches the page.
 */
class PerformanceAuditTest extends TestCase
{
    private SchoolYear $schoolYear;

    private GradeLevel $gradeLevel;

    private Section $section;

    private Classes $class;

    private Teacher $teacher;

    private User $teacherUser;

    private User $guardianUser;

    /** @var array<int, Subject> */
    private array $subjects = [];

    /** @var array<int, Student> */
    private array $students = [];

    /** @var array<int, StudentProfile> */
    private array $profiles = [];

    /** @var array<int, Schedule> */
    private array $schedules = [];

    private LLC $llc;

    private Assessment $assessment;

    private Assessment $oralAssessment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedPerformanceDataset();
    }

    private function seedPerformanceDataset(): void
    {
        $this->schoolYear = SchoolYear::where('is_active', true)->firstOrFail();
        $now = Carbon::now();
        $start = $now->copy()->subMonths(6)->firstOfMonth();

        $this->teacherUser = User::factory()->create([
            'role_id' => 2,
            'password' => Hash::make('password'),
            'temporary_password' => null,
        ]);

        $this->teacher = Teacher::create([
            'user_id' => $this->teacherUser->id,
            'phone' => '09171234567',
            'gender' => 'female',
            'date_of_birth' => '1990-01-01',
            'address' => 'School address',
            'qualification' => 'Bachelor of Education',
            'status' => 'active',
        ]);

        $this->gradeLevel = GradeLevel::create(['name' => 'Audit Grade 7', 'level' => 7]);
        $this->section = Section::create(['name' => 'Audit Sampaguita', 'grade_level_id' => $this->gradeLevel->id]);
        $this->class = Classes::create([
            'section_id' => $this->section->id,
            'school_year_id' => $this->schoolYear->id,
            'teacher_id' => $this->teacher->id,
            'capacity' => 45,
        ]);

        foreach (['Audit Mathematics' => 'AUDMATH7', 'Audit English' => 'AUDENG7', 'Audit Science' => 'AUDSCI7'] as $name => $code) {
            $subject = Subject::create([
                'grade_level_id' => $this->gradeLevel->id,
                'name' => $name,
                'code' => $code,
                'is_active' => true,
            ]);
            $this->subjects[] = $subject;
            GradeLevelSubject::create([
                'grade_level_id' => $this->gradeLevel->id,
                'subject_id' => $subject->id,
                'is_active' => true,
            ]);
        }

        $this->guardianUser = User::factory()->create([
            'role_id' => 3,
            'password' => Hash::make('password'),
            'temporary_password' => null,
        ]);
        $guardian = Guardian::create([
            'user_id' => $this->guardianUser->id,
            'phone' => '09179876543',
            'relationship' => 'parent',
        ]);

        $studentRows = [];
        for ($i = 0; $i < 30; $i++) {
            $student = Student::create([
                'student_id' => 'AUD-'.str_pad((string) $i, 5, '0', STR_PAD_LEFT),
                'lrn' => '1234567890'.str_pad((string) $i, 3, '0', STR_PAD_LEFT),
                'first_name' => 'Learner'.$i,
                'last_name' => 'Surname'.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'gender' => $i % 2 === 0 ? 'male' : 'female',
                'birthdate' => '2012-01-01',
                'guardian_id' => $i < 2 ? $guardian->id : null,
            ]);
            $profile = StudentProfile::create([
                'student_id' => $student->id,
                'school_year_id' => $this->schoolYear->id,
                'grade_level_id' => $this->gradeLevel->id,
                'status' => StudentProfile::STATUS_ENROLLED,
            ]);
            Enrollment::create([
                'student_id' => $student->id,
                'class_id' => $this->class->id,
                'school_year_id' => $this->schoolYear->id,
                'teacher_id' => $this->teacher->id,
                'student_profile_id' => $profile->id,
                'enrollment_date' => $now->copy()->subMonths(6)->toDateString(),
                'status' => 'enrolled',
            ]);
            $this->students[] = $student;
            $this->profiles[$student->id] = $profile;
        }

        foreach ($this->subjects as $subjectIndex => $subject) {
            $this->schedules[] = Schedule::create([
                'class_id' => $this->class->id,
                'subject_id' => $subject->id,
                'teacher_id' => $this->teacher->id,
                'day_of_week' => ['Monday', 'Wednesday', 'Friday'],
                'start_time' => '08:0'.($subjectIndex + 1).':00',
                'end_time' => '09:0'.($subjectIndex + 1).':00',
                'room' => 'Room 101',
            ]);
        }

        $assessmentRows = [];
        $gradeRows = [];
        $attendanceRows = [];

        foreach ($this->subjects as $subjectIndex => $subject) {
            for ($quarter = 1; $quarter <= 4; $quarter++) {
                foreach (['written_works' => 2, 'performance_tasks' => 1, 'quarterly_assessments' => 1] as $type => $count) {
                    for ($n = 1; $n <= $count; $n++) {
                        $assessmentRows[] = [
                            'class_id' => $this->class->id,
                            'subject_id' => $subject->id,
                            'teacher_id' => $this->teacher->id,
                            'school_year_id' => $this->schoolYear->id,
                            'name' => Str::title(str_replace('_', ' ', $type)).' '.$quarter.'-'.$n,
                            'type' => $type,
                            'max_score' => 100,
                            'quarter' => $quarter,
                            'assessment_date' => $start->copy()->addMonths($quarter - 1)->addDays($n)->toDateString(),
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }
                }

                foreach ($this->students as $studentIndex => $student) {
                    $gradeRows[] = [
                        'student_id' => $student->id,
                        'student_profile_id' => $this->profiles[$student->id]->id,
                        'subject_id' => $subject->id,
                        'teacher_id' => $this->teacher->id,
                        'school_year_id' => $this->schoolYear->id,
                        'grade' => 70 + (($studentIndex + $quarter + $subjectIndex) % 30),
                        'quarter' => (string) $quarter,
                        'quarter_int' => $quarter,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }
        }

        // Attendance: 20 school days per student/subject.
        foreach ($this->subjects as $subjectIndex => $subject) {
            $date = $start->copy();
            $schoolDays = [];
            while (count($schoolDays) < 20) {
                if (! $date->isWeekend()) {
                    $schoolDays[] = $date->copy();
                }
                $date->addDay();
            }

            foreach ($this->students as $studentIndex => $student) {
                foreach ($schoolDays as $dayIndex => $schoolDay) {
                    $status = match (($studentIndex + $dayIndex + $subjectIndex) % 20) {
                        0, 1 => 'absent',
                        2 => 'late',
                        3 => 'excused',
                        default => 'present',
                    };
                    $quarter = min(4, intdiv($dayIndex, 5) + 1);
                    $attendanceRows[] = [
                        'student_id' => $student->id,
                        'student_profile_id' => $this->profiles[$student->id]->id,
                        'subject_id' => $subject->id,
                        'teacher_id' => $this->teacher->id,
                        'class_id' => $this->class->id,
                        'time_in' => '08:00:00',
                        'status' => $status,
                        'date' => $schoolDay->toDateString(),
                        'quarter' => (string) $quarter,
                        'quarter_int' => $quarter,
                        'school_year_id' => $this->schoolYear->id,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }
        }

        foreach (array_chunk($gradeRows, 400) as $chunk) {
            DB::table('grades')->insert($chunk);
        }
        foreach (array_chunk($attendanceRows, 400) as $chunk) {
            DB::table('attendances')->insert($chunk);
        }

        $scoreRows = [];
        foreach ($assessmentRows as $row) {
            $assessment = Assessment::create($row);
            $this->assessment ??= $assessment;
            foreach ($this->students as $studentIndex => $student) {
                $scoreRows[] = [
                    'assessment_id' => $assessment->id,
                    'student_id' => $student->id,
                    'student_profile_id' => $this->profiles[$student->id]->id,
                    'score' => 60 + (($studentIndex + $assessment->id) % 40),
                    'remarks' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }
        foreach (array_chunk($scoreRows, 400) as $chunk) {
            DB::table('assessment_scores')->insert($chunk);
        }

        $this->oralAssessment = Assessment::create([
            'class_id' => $this->class->id,
            'subject_id' => $this->subjects[0]->id,
            'teacher_id' => $this->teacher->id,
            'school_year_id' => $this->schoolYear->id,
            'name' => 'Oral Participation',
            'type' => Assessment::TYPE_ORAL_PARTICIPATION,
            'max_score' => 10,
            'quarter' => 1,
            'assessment_date' => $now->copy()->subDays(3)->toDateString(),
        ]);

        $this->llc = LLC::create([
            'subject_id' => $this->subjects[0]->id,
            'section_id' => $this->section->id,
            'teacher_id' => $this->teacher->id,
            'school_year_id' => $this->schoolYear->id,
            'quarter' => 1,
            'exam_title' => 'Quarter 1 Math Test',
            'total_students' => 30,
            'total_items' => 20,
        ]);
        foreach (range(1, 5) as $item) {
            DB::table('llc_items')->insert([
                'llc_id' => $this->llc->id,
                'item_number' => $item,
                'students_wrong' => 10,
                'category_name' => 'Item '.$item,
                'item_start' => $item,
                'item_end' => $item,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        StudentIntervention::create([
            'student_id' => $this->students[0]->id,
            'teacher_id' => $this->teacher->id,
            'school_year_id' => $this->schoolYear->id,
            'status' => StudentIntervention::STATUS_PENDING,
        ]);

        // A second grade level, section, class and teacher so admin pages
        // loop over more than one row (the detector only arms for collections).
        $secondaryTeacherUser = User::factory()->create([
            'role_id' => 2,
            'password' => Hash::make('password'),
            'temporary_password' => null,
        ]);
        $secondaryTeacher = Teacher::create([
            'user_id' => $secondaryTeacherUser->id,
            'phone' => '09170000002',
            'gender' => 'male',
            'date_of_birth' => '1988-05-05',
            'address' => 'School address',
            'qualification' => 'Master of Education',
            'status' => 'active',
        ]);
        $secondaryGradeLevel = GradeLevel::create(['name' => 'Audit Grade 8', 'level' => 8]);
        $secondarySection = Section::create(['name' => 'Audit Sampaguita', 'grade_level_id' => $secondaryGradeLevel->id]);
        $secondaryClass = Classes::create([
            'section_id' => $secondarySection->id,
            'school_year_id' => $this->schoolYear->id,
            'teacher_id' => $secondaryTeacher->id,
            'capacity' => 45,
        ]);
        $secondarySubject = Subject::create([
            'grade_level_id' => $secondaryGradeLevel->id,
            'name' => 'Audit Mathematics 8',
            'code' => 'AUDMATH8',
            'is_active' => true,
        ]);
        GradeLevelSubject::create([
            'grade_level_id' => $secondaryGradeLevel->id,
            'subject_id' => $secondarySubject->id,
            'is_active' => true,
        ]);
        Schedule::create([
            'class_id' => $secondaryClass->id,
            'subject_id' => $secondarySubject->id,
            'teacher_id' => $this->teacher->id,
            'day_of_week' => ['Tuesday', 'Thursday'],
            'start_time' => '10:00:00',
            'end_time' => '11:00:00',
            'room' => 'Room 202',
        ]);

        for ($i = 0; $i < 8; $i++) {
            $student = Student::create([
                'student_id' => 'AUD8-'.str_pad((string) $i, 5, '0', STR_PAD_LEFT),
                'lrn' => '2234567890'.str_pad((string) $i, 3, '0', STR_PAD_LEFT),
                'first_name' => 'Second'.$i,
                'last_name' => 'Learner'.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'gender' => $i % 2 === 0 ? 'male' : 'female',
                'birthdate' => '2011-01-01',
            ]);
            $profile = StudentProfile::create([
                'student_id' => $student->id,
                'school_year_id' => $this->schoolYear->id,
                'grade_level_id' => $secondaryGradeLevel->id,
                'status' => StudentProfile::STATUS_ENROLLED,
            ]);
            Enrollment::create([
                'student_id' => $student->id,
                'class_id' => $secondaryClass->id,
                'school_year_id' => $this->schoolYear->id,
                'teacher_id' => $secondaryTeacher->id,
                'student_profile_id' => $profile->id,
                'enrollment_date' => $now->copy()->subMonths(6)->toDateString(),
                'status' => 'enrolled',
            ]);
        }

        $this->travelTo(Carbon::today());
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function routes(): array
    {
        $class = $this->class;
        $section = $this->section;
        $student = $this->students[0];
        $gradeLevel = $this->gradeLevel;
        $subject = $this->subjects[0];
        $teacher = $this->teacher;
        $schedule = $this->schedules[0];
        $schoolYear = $this->schoolYear;
        $llc = $this->llc;

        return [
            'admin.dashboard' => [],
            'admin.analytics.show' => [],
            'admin.enrollment.index' => [],
            'admin.grade-levels.index' => [],
            'admin.reports.attendance' => [],
            'admin.reports.attendance.detail' => ['type' => 'records'],
            'admin.reports.cumulative' => [],
            'admin.reports.enrollees' => [],
            'admin.reports.enrollees.detail' => ['type' => 'students'],
            'admin.reports.grades' => [],
            'admin.reports.grades.detail' => ['type' => 'records'],
            'admin.reports.least-learned' => [],
            'admin.schedules.index' => [],
            'admin.schedules.create' => [],
            'admin.schedules.show' => ['schedule' => $schedule],
            'admin.schedules.edit' => ['schedule' => $schedule],
            'admin.school-year.quarters.index' => ['schoolYear' => $schoolYear],
            'admin.sections.index' => [],
            'admin.sections.create' => [],
            'admin.sections.show' => ['section' => $section],
            'admin.sections.edit' => ['section' => $section],
            'admin.sections.manage' => ['section' => $section],
            'admin.sections.schedule' => ['section' => $section],
            'admin.sections.data' => ['section' => $section],
            'admin.settings.index' => [],
            'admin.students.show' => ['student' => $student],
            'admin.students.edit' => ['student' => $student],
            'admin.subjects.index' => [],
            'admin.subjects.create' => [],
            'admin.subjects.show' => ['subject' => $subject],
            'admin.subjects.edit' => ['subject' => $subject],
            'admin.subjects.by_grade_level' => ['gradeLevel' => $gradeLevel],
            'admin.chart-data' => [],
            'admin.enrollment.create' => ['class' => $class],
            'admin.enrollment.guardian.search' => ['q' => 'Learner'],
            'admin.teachers.index' => [],
            'admin.teachers.create' => [],
            // The teacher routes bind User models (not Teacher models).
            'admin.teachers.show' => ['teacher' => $this->teacherUser],
            'admin.teachers.edit' => ['teacher' => $this->teacherUser],
            'teacher.dashboard' => [],
            'teacher.classes' => [],
            'teacher.classes.view' => ['class' => $class],
            'teacher.assessments.index' => ['class' => $class],
            'teacher.assessments.list' => [],
            'teacher.grades' => [],
            'teacher.grades.show' => ['class' => $class],
            'teacher.grades.student' => ['class' => $class, 'student' => $student],
            'teacher.attendance.records' => [],
            'teacher.attendance.take' => [],
            'teacher.attendance.pattern' => [],
            'teacher.attendance.summary' => ['class_id' => $class->id],
            'teacher.attendance.get-students' => [
                'section_id' => $section->id,
                'subject_id' => 'all',
                'date' => now()->toDateString(),
            ],
            'teacher.assessments.scores.edit' => ['class' => $class, 'assessment' => $this->assessment],
            'teacher.students.grades' => ['student' => $student, 'sy' => $schoolYear->id],
            'teacher.students.index' => [],
            'teacher.students-overview' => [],
            'teacher.students.show' => ['student' => $student],
            'teacher.students.edit' => ['student' => $student],
            'teacher.students.create' => [],
            'teacher.report-cards' => [],
            'teacher.least-learned.index' => [],
            'teacher.least-learned.show' => ['llc' => $llc],
            'teacher.oral-participation.sections' => [],
            'teacher.oral-participation.selector' => [],
            'teacher.oral-participation.index' => ['class' => $class],
            'teacher.oral-participation.students' => ['class' => $class, 'subject_id' => $subject->id, 'quarter' => 1],
            'teacher.oral-participation.session-scores' => ['class' => $class, 'assessment' => $this->oralAssessment],
            'teacher.schedules.index' => [],
            'teacher.enrollment.index' => [],
            'teacher.enrollment.class' => ['class' => $class],
            'teacher.enrollment.guardian.search' => ['q' => 'Learner'],
            'teacher.sections.by-grade-level' => ['grade_level' => $gradeLevel->id],
            'teacher.classes.subjects' => ['class' => $class],
            'teacher.subjects.by-section' => ['section' => $section],
            'analytics.absenteeism' => [],
            'analytics.classes-by-grade' => ['grade_level_id' => $gradeLevel->id],
            'guardian.dashboard' => [],
            'guardian.attendance' => [],
            'guardian.grades' => [],
            'profile' => [],
        ];
    }

    private function userForRoute(string $routeName): ?User
    {
        if (str_starts_with($routeName, 'admin.')) {
            return User::where('role_id', 1)->first();
        }
        if (str_starts_with($routeName, 'teacher.') || str_starts_with($routeName, 'analytics.')) {
            return $this->teacherUser;
        }
        if (str_starts_with($routeName, 'guardian.')) {
            return $this->guardianUser;
        }

        return null;
    }

    public function test_application_pages_are_n_plus_one_free(): void
    {
        $routes = $this->routes();

        // 1) No lazy loading inside any page/endpoint.
        Model::preventLazyLoading(true);

        try {
            $lazyViolations = [];
            foreach ($routes as $name => $params) {
                $user = $this->userForRoute($name);

                try {
                    $request = $user ? $this->actingAs($user) : $this;
                    $request->withoutExceptionHandling()->get(route($name, $params));
                } catch (\Throwable $e) {
                    if (str_contains(get_class($e), 'LazyLoadingViolation')) {
                        $lazyViolations[] = $name.': '.$e->getMessage();
                    }
                    // Non-lazy exceptions (403/404 fixtures) are out of scope here.
                }
            }
        } finally {
            Model::preventLazyLoading(false);
        }

        $this->assertSame([], $lazyViolations, "Lazy loading violations:\n".implode("\n", $lazyViolations));

        // 2) No SQL statement repeated more than four times per request.
        $repeatedQueries = [];
        foreach ($routes as $name => $params) {
            $user = $this->userForRoute($name);
            DB::flushQueryLog();
            DB::enableQueryLog();

            try {
                $request = $user ? $this->actingAs($user) : $this;
                $request->get(route($name, $params));
            } catch (\Throwable) {
                // Status codes are covered by the page tests; only query shapes matter here.
            }

            $log = DB::getQueryLog();
            DB::disableQueryLog();

            $counts = [];
            foreach ($log as $entry) {
                $counts[$entry['query']] = ($counts[$entry['query']] ?? 0) + 1;
            }

            foreach ($counts as $sql => $count) {
                if ($count > 4) {
                    $repeatedQueries[] = "{$name} ({$count}x): {$sql}";
                }
            }
        }

        $this->assertSame([], $repeatedQueries, "Repeated queries:\n".implode("\n", $repeatedQueries));
    }
}
