<?php

namespace Tests\Feature;

use App\Exports\AttendanceExport;
use App\Exports\EnrolleesExport;
use App\Exports\GradesExport;
use App\Exports\TeacherEnrolleesReport;
use App\Models\Assessment;
use App\Models\Classes;
use App\Models\Enrollment;
use App\Models\GradeLevel;
use App\Models\Schedule;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentProfile;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\StudentFeaturesService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Tests\TestCase;

/**
 * Row-count regression guards.
 *
 * Query-budget tests alone cannot distinguish "three queries for forty
 * students" from "three queries per student" when the fixture is small.
 * These tests grow the data set between two identical requests and require
 * the query count to stay flat, which is the observable symptom of N+1s.
 */
class PerformanceRegressionTest extends TestCase
{
    private SchoolYear $schoolYear;

    private GradeLevel $gradeLevel;

    private Section $section;

    private Classes $class;

    private Teacher $teacher;

    private User $teacherUser;

    private Subject $subject;

    private Assessment $assessment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->schoolYear = SchoolYear::where('is_active', true)->firstOrFail();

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
            'address' => 'Test address',
            'qualification' => 'Bachelor of Education',
            'status' => 'active',
        ]);

        $this->gradeLevel = GradeLevel::create(['name' => 'Perf Grade 7', 'level' => 7]);
        $this->section = Section::create(['name' => 'Perf Section', 'grade_level_id' => $this->gradeLevel->id]);
        $this->class = Classes::create([
            'section_id' => $this->section->id,
            'school_year_id' => $this->schoolYear->id,
            'teacher_id' => $this->teacher->id,
            'capacity' => 50,
        ]);

        $this->subject = Subject::create([
            'grade_level_id' => $this->gradeLevel->id,
            'name' => 'Perf Mathematics',
            'code' => 'PERFMATH',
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

        $this->addStudents(10);
        $this->assessment = Assessment::create([
            'class_id' => $this->class->id,
            'subject_id' => $this->subject->id,
            'teacher_id' => $this->teacher->id,
            'school_year_id' => $this->schoolYear->id,
            'name' => 'Perf Quiz 1',
            'type' => Assessment::TYPE_WRITTEN_WORKS,
            'max_score' => 20,
            'quarter' => 1,
            'assessment_date' => now()->subMonth()->toDateString(),
        ]);
    }

    private function addStudents(int $count): void
    {
        $offset = Student::where('student_id', 'LIKE', 'PERF-%')->count();
        $now = now();

        for ($i = 0; $i < $count; $i++) {
            $number = $offset + $i;
            $student = Student::create([
                'student_id' => 'PERF-'.str_pad((string) $number, 4, '0', STR_PAD_LEFT),
                'lrn' => '900000000'.str_pad((string) $number, 3, '0', STR_PAD_LEFT),
                'first_name' => 'Perf'.$number,
                'last_name' => 'Learner',
                'gender' => $number % 2 === 0 ? 'male' : 'female',
                'birthdate' => '2012-01-01',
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
                'enrollment_date' => $now->copy()->subMonths(3)->toDateString(),
                'status' => 'enrolled',
            ]);
        }
    }

    private function countQueries(callable $action): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();

        $response = $action();

        if (method_exists($response, 'assertOk')) {
            $response->assertOk();
        }

        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    }

    public function test_assessment_page_query_count_does_not_grow_with_enrolled_students(): void
    {
        $request = fn () => $this->actingAs($this->teacherUser)
            ->get(route('teacher.assessments.index', $this->class));

        // Warm the route (default assessments are created on first view) and
        // the per-request caches before measuring.
        $request();

        $small = $this->countQueries($request);

        $this->addStudents(15);

        $large = $this->countQueries($request);

        $this->assertSame(
            $small,
            $large,
            "Assessment page query count grew from {$small} to {$large} when 15 students were added (N+1 regression)."
        );
    }

    public function test_attendance_pattern_query_count_does_not_grow_with_attendance_rows(): void
    {
        $request = fn () => $this->actingAs($this->teacherUser)
            ->get(route('teacher.attendance.pattern', [
                'section_id' => $this->section->id,
                'month' => now()->format('Y-m'),
            ]));

        $request();
        $this->seedAttendanceDays(5);
        $small = $this->countQueries($request);

        $this->seedAttendanceDays(10);
        $large = $this->countQueries($request);

        $this->assertSame(
            $small,
            $large,
            "Attendance pattern query count grew from {$small} to {$large} when attendance rows were added."
        );
    }

    private function seedAttendanceDays(int $days): void
    {
        $now = now();
        $studentIds = Student::where('student_id', 'LIKE', 'PERF-%')
            ->pluck('id')
            ->all();
        $profiles = StudentProfile::whereIn('student_id', $studentIds)
            ->where('school_year_id', $this->schoolYear->id)
            ->pluck('id', 'student_id');

        $rows = [];
        $existingDates = DB::table('attendances')
            ->whereIn('student_id', $studentIds)
            ->pluck('date')
            ->unique()
            ->count();

        for ($day = 0; $day < $days; $day++) {
            $date = $now->copy()->subDays($existingDates + $day)->toDateString();

            foreach ($studentIds as $studentId) {
                $rows[] = [
                    'student_id' => $studentId,
                    'student_profile_id' => $profiles[$studentId] ?? null,
                    'subject_id' => $this->subject->id,
                    'teacher_id' => $this->teacher->id,
                    'class_id' => $this->class->id,
                    'time_in' => '08:00:00',
                    'status' => 'present',
                    'date' => $date,
                    'quarter' => '1',
                    'quarter_int' => 1,
                    'school_year_id' => $this->schoolYear->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }

        DB::table('attendances')->insert($rows);
    }

    public function test_admin_dashboard_stays_within_query_budget(): void
    {
        $admin = User::where('role_id', 1)->firstOrFail();

        $count = $this->countQueries(fn () => $this->actingAs($admin)->get(route('admin.dashboard')));

        $this->assertLessThanOrEqual(45, $count, "admin dashboard issued {$count} queries");
    }

    public function test_assessment_page_stays_within_query_budget(): void
    {
        $this->actingAs($this->teacherUser)->get(route('teacher.assessments.index', $this->class));

        $count = $this->countQueries(fn () => $this->actingAs($this->teacherUser)
            ->get(route('teacher.assessments.index', $this->class)));

        $this->assertLessThanOrEqual(30, $count, "assessment page issued {$count} queries");
    }

    public function test_student_profile_page_query_count_does_not_grow_with_attendance_rows(): void
    {
        $student = Student::where('student_id', 'LIKE', 'PERF-%')->orderBy('id')->firstOrFail();

        $request = fn () => $this->actingAs($this->teacherUser)
            ->get(route('teacher.students.show', $student));

        $request();

        $this->seedAttendanceDays(5);
        $small = $this->countQueries($request);

        $this->seedAttendanceDays(10);
        $large = $this->countQueries($request);

        $this->assertSame(
            $small,
            $large,
            "Student profile page query count grew from {$small} to {$large} when attendance rows were added."
        );
    }

    public function test_attendance_save_uses_a_bulk_write_instead_of_one_write_per_student(): void
    {
        $studentIds = Student::where('student_id', 'LIKE', 'PERF-%')
            ->orderBy('id')
            ->limit(10)
            ->pluck('id')
            ->all();

        $payload = [
            'section_id' => $this->section->id,
            'subject_id' => $this->subject->id,
            'date' => now()->toDateString(),
            'quarter' => '1st Quarter',
            'status' => array_fill_keys($studentIds, 'present'),
        ];

        DB::flushQueryLog();
        DB::enableQueryLog();

        $response = $this->actingAs($this->teacherUser)->post(
            route('teacher.attendance.save'),
            $payload,
            ['Accept' => 'application/json']
        );

        $log = DB::getQueryLog();
        DB::disableQueryLog();

        $response->assertOk();

        $writeQueries = array_filter(
            $log,
            fn (array $entry): bool => (bool) preg_match('/^(insert|update|delete)\b/i', $entry['query'])
                && str_contains(strtolower($entry['query']), 'attendances')
        );

        $this->assertLessThanOrEqual(2, count($writeQueries), 'Attendance save issued '.count($writeQueries).' attendance write statements for 10 students.');
        $this->assertSame(10, \App\Models\Attendance::query()->count());
        $this->assertSame(10, \App\Models\Attendance::query()->where('quarter_int', 1)->count());
    }

    public function test_oral_participation_save_uses_a_bulk_write_instead_of_one_write_per_row(): void
    {
        $studentIds = Student::where('student_id', 'LIKE', 'PERF-%')
            ->orderBy('id')
            ->limit(10)
            ->pluck('id')
            ->all();

        $payload = [
            'scores' => array_map(fn (int $studentId): array => [
                'assessment_id' => $this->assessment->id,
                'student_id' => $studentId,
                'score' => 5,
            ], $studentIds),
        ];

        DB::flushQueryLog();
        DB::enableQueryLog();

        $response = $this->actingAs($this->teacherUser)->post(
            route('teacher.oral-participation.saveScores', $this->class),
            $payload,
            ['Accept' => 'application/json']
        );

        $log = DB::getQueryLog();
        DB::disableQueryLog();

        $response->assertOk();

        $writeQueries = array_filter(
            $log,
            fn (array $entry): bool => (bool) preg_match('/^(insert|update|delete)\b/i', $entry['query'])
                && str_contains(strtolower($entry['query']), 'assessment_scores')
        );

        $this->assertLessThanOrEqual(
            2,
            count($writeQueries),
            'Oral participation save issued '.count($writeQueries).' assessment_scores write statements for 10 rows.'
        );
        $this->assertSame(10, \App\Models\AssessmentScore::query()->count());
    }

    public function test_feature_snapshot_persistence_is_a_single_upsert(): void
    {
        $studentIds = Student::where('student_id', 'LIKE', 'PERF-%')->pluck('id')->all();
        $featureMap = [];
        foreach ($studentIds as $studentId) {
            $featureMap[$studentId] = [
                'ordered' => array_fill(0, 12, 0.5),
                'named' => array_fill_keys([
                    'monthly_unexcused_absences',
                    'monthly_excused_absences',
                    'monthly_late_occurrences',
                    'monthly_unexcused_absent_rate',
                    'monthly_excused_absent_rate',
                    'monthly_late_rate',
                    'monthly_present_rate',
                    'rolling_3month_unexcused_absences',
                    'rolling_3month_excused_absences',
                    'rolling_3month_late_occurrences',
                    'monthly_avg_score',
                    'rolling_3month_avg_score',
                ], 0.5),
            ];
        }

        DB::flushQueryLog();
        DB::enableQueryLog();

        app(StudentFeaturesService::class)->persistSnapshots($featureMap, $this->schoolYear->id, 'perf-test');

        $queries = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertLessThanOrEqual(2, $queries, "persistSnapshots issued {$queries} queries for ".count($featureMap).' students');
    }

    public function test_exports_stream_in_chunks_instead_of_hydrating_every_row(): void
    {
        foreach ([AttendanceExport::class, GradesExport::class, EnrolleesExport::class, TeacherEnrolleesReport::class] as $exportClass) {
            $export = $exportClass === TeacherEnrolleesReport::class
                ? new $exportClass((int) $this->teacher->id)
                : new $exportClass;

            $this->assertInstanceOf(FromQuery::class, $export, $exportClass.' must implement FromQuery');
            $this->assertInstanceOf(WithChunkReading::class, $export, $exportClass.' must implement WithChunkReading');
        }
    }
}
