<?php

namespace Tests\Feature;

use App\Models\Classes;
use App\Models\GradeLevel;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentProfile;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class QueryBudgetTest extends TestCase
{
    private User $admin;

    private User $teacherUser;

    private Teacher $teacher;

    private SchoolYear $schoolYear;

    private Classes $class;

    protected function setUp(): void
    {
        parent::setUp();

        $this->schoolYear = SchoolYear::where('is_active', true)->firstOrFail();

        $this->admin = User::where('role_id', 1)->firstOrFail();

        $gradeLevel = GradeLevel::create([
            'name' => 'Budget Grade '.uniqid(),
            'level' => 8,
        ]);

        $section = Section::create([
            'name' => 'Budget-'.uniqid(),
            'grade_level_id' => $gradeLevel->id,
        ]);

        $this->teacherUser = User::factory()->create([
            'role_id' => 2,
            'password' => Hash::make('password'),
            'temporary_password' => null,
        ]);

        $this->teacher = Teacher::create([
            'user_id' => $this->teacherUser->id,
            'phone' => '09170000002',
            'gender' => 'female',
            'date_of_birth' => '1991-01-01',
            'address' => 'Budget test address',
            'qualification' => 'Bachelor of Education',
            'status' => 'active',
        ]);

        $this->class = Classes::create([
            'section_id' => $section->id,
            'school_year_id' => $this->schoolYear->id,
            'teacher_id' => $this->teacher->id,
            'capacity' => 45,
        ]);

        // 20 enrolled students with profiles ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â‚¬Å¾Ã‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â¦ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Â¦Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â the page must not query per row.
        for ($i = 0; $i < 20; $i++) {
            $student = Student::create([
                'student_id' => 'BUD'.str_pad((string) $i, 5, '0', STR_PAD_LEFT).'-'.uniqid(),
                'first_name' => 'Budget'.$i,
                'last_name' => 'Learner',
                'gender' => $i % 2 === 0 ? 'male' : 'female',
                'birthdate' => '2012-01-01',
            ]);

            StudentProfile::create([
                'student_id' => $student->id,
                'school_year_id' => $this->schoolYear->id,
                'grade_level_id' => $gradeLevel->id,
                'status' => StudentProfile::STATUS_ENROLLED,
            ]);

            DB::table('enrollments')->insert([
                'student_id' => $student->id,
                'class_id' => $this->class->id,
                'school_year_id' => $this->schoolYear->id,
                'teacher_id' => $this->teacher->id,
                'enrollment_date' => now()->toDateString(),
                'status' => 'enrolled',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function test_admin_section_show_stays_within_query_budget(): void
    {
        $count = $this->countQueries(fn () => $this->actingAs($this->admin)
            ->get(route('admin.sections.show', $this->class->section)));

        $this->assertLessThanOrEqual(20, $count, "admin section show issued {$count} queries for 20 students");
    }

    public function test_teacher_class_view_stays_within_query_budget(): void
    {
        $count = $this->countQueries(fn () => $this->actingAs($this->teacherUser)
            ->get(route('teacher.classes.view', $this->class)));

        $this->assertLessThanOrEqual(30, $count, "teacher class view issued {$count} queries for 20 students");
    }

    public function test_admin_dashboard_stays_within_query_budget(): void
    {
        $count = $this->countQueries(fn () => $this->actingAs($this->admin)
            ->get(route('admin.dashboard')));

        $this->assertLessThanOrEqual(60, $count, "admin dashboard issued {$count} queries");
    }

    public function test_teacher_attendance_records_stays_within_query_budget(): void
    {
        $count = $this->countQueries(fn () => $this->actingAs($this->teacherUser)
            ->get(route('teacher.attendance.records')));

        $this->assertLessThanOrEqual(25, $count, "attendance records issued {$count} queries");
    }

    public function test_admin_report_pages_stay_within_query_budget(): void
    {
        $budgets = [
            'admin.reports.cumulative' => 35,
            'admin.reports.attendance' => 15,
            'admin.reports.grades' => 18,
            'admin.reports.enrollees' => 12,
            'admin.reports.least-learned' => 10,
            'admin.teachers.index' => 15,
        ];

        $counts = [];
        foreach ($budgets as $routeName => $budget) {
            $counts[$routeName] = $this->countQueries(fn () => $this->actingAs($this->admin)->get(route($routeName)));
        }

        $over = array_filter($counts, fn (int $count, string $name): bool => $count > $budgets[$name], ARRAY_FILTER_USE_BOTH);

        $this->assertSame([], $over, 'query budget exceeded: '.json_encode($counts));
    }

    public function test_teacher_report_pages_stay_within_query_budget(): void
    {
        $budgets = [
            'teacher.dashboard' => 30,
            'teacher.analytics.absenteeism' => 15,
            'teacher.students.index' => 25,
        ];

        $counts = [];
        foreach ($budgets as $routeName => $budget) {
            $counts[$routeName] = $this->countQueries(fn () => $this->actingAs($this->teacherUser)->get(route($routeName)));
        }

        $over = array_filter($counts, fn (int $count, string $name): bool => $count > $budgets[$name], ARRAY_FILTER_USE_BOTH);

        $this->assertSame([], $over, 'query budget exceeded: '.json_encode($counts));
    }

    public function test_grade_sheet_pages_stay_within_query_budget(): void
    {
        $student = \App\Models\Enrollment::where('class_id', $this->class->id)->firstOrFail()->student;

        $budgets = [
            'teacher.grades' => 18,
            'teacher.grades.show' => 14,
            'teacher.grades.student' => 28,
            'teacher.attendance.take' => 18,
        ];

        $counts = [];
        foreach ($budgets as $routeName => $budget) {
            $parameters = match ($routeName) {
                'teacher.grades.show' => ['class' => $this->class],
                'teacher.grades.student' => ['class' => $this->class, 'student' => $student],
                default => [],
            };

            $counts[$routeName] = $this->countQueries(
                fn () => $this->actingAs($this->teacherUser)->get(route($routeName, $parameters))
            );
        }

        $over = array_filter($counts, fn (int $count, string $name): bool => $count > $budgets[$name], ARRAY_FILTER_USE_BOTH);

        $this->assertSame([], $over, 'query budget exceeded: '.json_encode($counts));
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
}
