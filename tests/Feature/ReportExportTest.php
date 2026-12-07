<?php

namespace Tests\Feature;

use App\Jobs\GenerateReportExportJob;
use App\Models\Classes;
use App\Models\Enrollment;
use App\Models\GradeLevel;
use App\Models\ReportExport;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentProfile;
use App\Models\Teacher;
use App\Models\User;
use App\Services\Reports\ReportExportService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * The queued export pipeline: request -> job -> artifact -> download.
 */
class ReportExportTest extends TestCase
{
    private User $admin;

    private User $otherAdmin;

    private SchoolYear $schoolYear;

    private GradeLevel $gradeLevel;

    private Classes $class;

    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::where('role_id', 1)->firstOrFail();
        $this->otherAdmin = User::factory()->create(['role_id' => 1]);

        $this->schoolYear = SchoolYear::create([
            'name' => '2098-2099-'.Str::random(4),
            'start_date' => '2098-06-01',
            'end_date' => '2099-03-31',
            'is_active' => false,
        ]);

        $this->gradeLevel = GradeLevel::create(['name' => 'Export Grade '.Str::random(4), 'level' => 4]);
        $section = Section::create(['name' => 'Export Section '.Str::random(4), 'grade_level_id' => $this->gradeLevel->id]);

        $teacherUser = User::factory()->create(['role_id' => 2]);
        $teacher = Teacher::create([
            'user_id' => $teacherUser->id,
            'phone' => '09170000009',
            'gender' => 'female',
            'date_of_birth' => '1990-01-01',
            'qualification' => 'Bachelor of Education',
            'status' => 'active',
        ]);

        $this->class = Classes::create([
            'section_id' => $section->id,
            'school_year_id' => $this->schoolYear->id,
            'teacher_id' => $teacher->id,
            'capacity' => 40,
        ]);

        $this->student = Student::create([
            'student_id' => 'EXP-'.Str::random(6),
            'first_name' => 'Export',
            'last_name' => 'Learner',
            'gender' => 'female',
            'birthdate' => '2014-01-01',
        ]);

        $profile = StudentProfile::create([
            'student_id' => $this->student->id,
            'school_year_id' => $this->schoolYear->id,
            'grade_level_id' => $this->gradeLevel->id,
            'status' => StudentProfile::STATUS_ENROLLED,
        ]);

        Enrollment::create([
            'student_id' => $this->student->id,
            'class_id' => $this->class->id,
            'school_year_id' => $this->schoolYear->id,
            'student_profile_id' => $profile->id,
            'enrollment_date' => '2098-06-01',
            'status' => 'enrolled',
        ]);
    }

    public function test_export_request_queues_a_job_and_downloads_the_artifact(): void
    {
        $response = $this->actingAs($this->admin)->post(
            route('admin.reports.export.enrollees', ['school_year_id' => $this->schoolYear->id]),
            [],
            ['Accept' => 'application/json']
        );

        $response->assertStatus(202);

        $exportId = $response->json('export.id');
        $this->assertNotNull($exportId);

        $status = $this->actingAs($this->admin)->get(route('exports.status', $exportId));
        $status->assertOk();
        $status->assertJsonPath('export.status', 'completed');
        $status->assertJsonPath('export.is_ready', true);

        $download = $this->actingAs($this->admin)->get(route('exports.download', $exportId));
        $download->assertOk();
        $this->assertStringContainsString('.xlsx', (string) $download->headers->get('content-disposition'));

        $this->assertDatabaseHas('report_exports', [
            'id' => $exportId,
            'user_id' => $this->admin->id,
            'type' => ReportExport::TYPE_ENROLLEES,
            'status' => ReportExport::STATUS_COMPLETED,
        ]);
    }

    public function test_export_artifact_contains_the_requested_rows(): void
    {
        $export = app(ReportExportService::class)->request(
            (int) $this->admin->id,
            ReportExport::TYPE_ENROLLEES,
            ['school_year_id' => (int) $this->schoolYear->id],
            'enrollees_test.xlsx'
        );

        $this->assertTrue($export->isCompleted(), (string) $export->error);

        $absolutePath = Storage::disk($export->disk)->path($export->file_path);
        $this->assertFileExists($absolutePath);

        $reader = \PhpOffice\PhpSpreadsheet\IOFactory::load($absolutePath);
        $sheet = $reader->getSheet(0);

        $values = [];
        foreach ($sheet->toArray() as $row) {
            $values[] = implode('|', array_map(fn ($cell) => (string) $cell, $row));
        }

        $contents = implode("\n", $values);
        $this->assertStringContainsString('Export Learner', $contents);
    }

    public function test_cumulative_csv_export_filters_by_school_year_grade_level_and_class(): void
    {
        $siblingSection = Section::create([
            'name' => 'Sibling Section '.Str::random(4),
            'grade_level_id' => $this->gradeLevel->id,
        ]);
        $siblingClass = Classes::create([
            'section_id' => $siblingSection->id,
            'school_year_id' => $this->schoolYear->id,
            'teacher_id' => $this->class->teacher_id,
            'capacity' => 40,
        ]);
        $siblingStudent = Student::create([
            'student_id' => 'EXP-'.Str::random(6),
            'first_name' => 'Sibling',
            'last_name' => 'Classmate',
            'gender' => 'male',
            'birthdate' => '2014-02-01',
        ]);
        $siblingProfile = StudentProfile::create([
            'student_id' => $siblingStudent->id,
            'school_year_id' => $this->schoolYear->id,
            'grade_level_id' => $this->gradeLevel->id,
            'status' => StudentProfile::STATUS_ENROLLED,
        ]);
        Enrollment::create([
            'student_id' => $siblingStudent->id,
            'class_id' => $siblingClass->id,
            'school_year_id' => $this->schoolYear->id,
            'student_profile_id' => $siblingProfile->id,
            'enrollment_date' => '2098-06-01',
            'status' => 'enrolled',
        ]);

        $otherSchoolYear = SchoolYear::create([
            'name' => '2099-2100-'.Str::random(4),
            'start_date' => '2099-06-01',
            'end_date' => '2100-03-31',
            'is_active' => false,
        ]);
        $otherGradeLevel = GradeLevel::create(['name' => 'Other Grade '.Str::random(4), 'level' => 5]);
        $otherSection = Section::create([
            'name' => 'Other Section '.Str::random(4),
            'grade_level_id' => $otherGradeLevel->id,
        ]);
        $otherClass = Classes::create([
            'section_id' => $otherSection->id,
            'school_year_id' => $otherSchoolYear->id,
            'teacher_id' => $this->class->teacher_id,
            'capacity' => 40,
        ]);
        $otherStudent = Student::create([
            'student_id' => 'EXP-'.Str::random(6),
            'first_name' => 'OtherYear',
            'last_name' => 'Learner',
            'gender' => 'male',
            'birthdate' => '2013-03-01',
        ]);
        $otherProfile = StudentProfile::create([
            'student_id' => $otherStudent->id,
            'school_year_id' => $otherSchoolYear->id,
            'grade_level_id' => $otherGradeLevel->id,
            'status' => StudentProfile::STATUS_ENROLLED,
        ]);
        Enrollment::create([
            'student_id' => $otherStudent->id,
            'class_id' => $otherClass->id,
            'school_year_id' => $otherSchoolYear->id,
            'student_profile_id' => $otherProfile->id,
            'enrollment_date' => '2099-06-01',
            'status' => 'enrolled',
        ]);

        $response = $this->actingAs($this->admin)->post(
            route('admin.reports.export.cumulative', [
                'format' => 'csv',
                'school_year_id' => $this->schoolYear->id,
                'grade_level_id' => $this->gradeLevel->id,
                'class_id' => $this->class->id,
            ]),
            [],
            ['Accept' => 'application/json']
        );

        $response->assertStatus(202);
        $queuedExport = $response->json('export');
        $this->assertSame(
            ReportExport::STATUS_COMPLETED,
            $queuedExport['status'] ?? null,
            (string) ($queuedExport['error'] ?? '')
        );

        $export = ReportExport::findOrFail($queuedExport['id']);
        $csv = (string) Storage::disk($export->disk)->get($export->file_path);

        $this->assertStringContainsString('Export Learner', $csv);
        $this->assertStringNotContainsString('Sibling Classmate', $csv);
        $this->assertStringNotContainsString('OtherYear Learner', $csv);
    }

    public function test_cumulative_csv_export_filters_by_school_year_and_grade_level_without_class_id(): void
    {
        // Use distinct numeric levels so grade_level_id !== level.
        $targetGradeLevel = GradeLevel::create(['name' => 'Target Grade '.Str::random(4), 'level' => 77]);
        $otherGradeLevel = GradeLevel::create(['name' => 'Different Grade '.Str::random(4), 'level' => 78]);

        $targetClassA = Classes::create([
            'section_id' => Section::create(['name' => 'Target A '.Str::random(4), 'grade_level_id' => $targetGradeLevel->id])->id,
            'school_year_id' => $this->schoolYear->id,
            'teacher_id' => $this->class->teacher_id,
            'capacity' => 40,
        ]);
        $targetClassB = Classes::create([
            'section_id' => Section::create(['name' => 'Target B '.Str::random(4), 'grade_level_id' => $targetGradeLevel->id])->id,
            'school_year_id' => $this->schoolYear->id,
            'teacher_id' => $this->class->teacher_id,
            'capacity' => 40,
        ]);
        $otherGradeClass = Classes::create([
            'section_id' => Section::create(['name' => 'Other Grade Sec '.Str::random(4), 'grade_level_id' => $otherGradeLevel->id])->id,
            'school_year_id' => $this->schoolYear->id,
            'teacher_id' => $this->class->teacher_id,
            'capacity' => 40,
        ]);

        $otherSchoolYear = SchoolYear::create([
            'name' => '2100-2101-'.Str::random(4),
            'start_date' => '2100-06-01',
            'end_date' => '2101-03-31',
            'is_active' => false,
        ]);
        $otherYearSameGradeClass = Classes::create([
            'section_id' => Section::create(['name' => 'Other Year Sec '.Str::random(4), 'grade_level_id' => $targetGradeLevel->id])->id,
            'school_year_id' => $otherSchoolYear->id,
            'teacher_id' => $this->class->teacher_id,
            'capacity' => 40,
        ]);

        $enrollStudent = function (string $first, string $last, Classes $class, SchoolYear $year, GradeLevel $gradeLevel): void {
            $student = Student::create([
                'student_id' => 'EXP-'.Str::random(6),
                'first_name' => $first,
                'last_name' => $last,
                'gender' => 'female',
                'birthdate' => '2014-05-01',
            ]);
            $profile = StudentProfile::create([
                'student_id' => $student->id,
                'school_year_id' => $year->id,
                'grade_level_id' => $gradeLevel->id,
                'status' => StudentProfile::STATUS_ENROLLED,
            ]);
            Enrollment::create([
                'student_id' => $student->id,
                'class_id' => $class->id,
                'school_year_id' => $year->id,
                'student_profile_id' => $profile->id,
                'enrollment_date' => $year->start_date,
                'status' => 'enrolled',
            ]);
        };

        $enrollStudent('MatchedA', 'Student', $targetClassA, $this->schoolYear, $targetGradeLevel);
        $enrollStudent('MatchedB', 'Student', $targetClassB, $this->schoolYear, $targetGradeLevel);
        $enrollStudent('WrongGrade', 'Student', $otherGradeClass, $this->schoolYear, $otherGradeLevel);
        $enrollStudent('WrongYear', 'Student', $otherYearSameGradeClass, $otherSchoolYear, $targetGradeLevel);

        $response = $this->actingAs($this->admin)->post(
            route('admin.reports.export.cumulative', [
                'format' => 'csv',
                'school_year_id' => $this->schoolYear->id,
                'grade_level_id' => $targetGradeLevel->id,
            ]),
            [],
            ['Accept' => 'application/json']
        );

        $response->assertStatus(202);
        $queuedExport = $response->json('export');
        $this->assertSame(
            ReportExport::STATUS_COMPLETED,
            $queuedExport['status'] ?? null,
            (string) ($queuedExport['error'] ?? '')
        );

        $export = ReportExport::findOrFail($queuedExport['id']);
        $csv = (string) Storage::disk($export->disk)->get($export->file_path);

        $this->assertStringContainsString('MatchedA Student', $csv);
        $this->assertStringContainsString('MatchedB Student', $csv);
        $this->assertStringNotContainsString('WrongGrade Student', $csv);
        $this->assertStringNotContainsString('WrongYear Student', $csv);
        $this->assertStringNotContainsString('Export Learner', $csv);
    }

    public function test_cumulative_csv_export_handles_zero_grade_level_and_fails_closed_for_unknown_grade_level(): void
    {
        $kinderGrade = GradeLevel::create(['name' => 'Kindergarten '.Str::random(4), 'level' => 0]);
        $kinderSection = Section::create(['name' => 'Kinder Section '.Str::random(4), 'grade_level_id' => $kinderGrade->id]);
        $kinderClass = Classes::create([
            'section_id' => $kinderSection->id,
            'school_year_id' => $this->schoolYear->id,
            'teacher_id' => $this->class->teacher_id,
            'capacity' => 40,
        ]);
        $kinderStudent = Student::create([
            'student_id' => 'EXP-'.Str::random(6),
            'first_name' => 'Kinder',
            'last_name' => 'Pupil',
            'gender' => 'female',
            'birthdate' => '2020-01-01',
        ]);
        $kinderProfile = StudentProfile::create([
            'student_id' => $kinderStudent->id,
            'school_year_id' => $this->schoolYear->id,
            'grade_level_id' => $kinderGrade->id,
            'status' => StudentProfile::STATUS_ENROLLED,
        ]);
        Enrollment::create([
            'student_id' => $kinderStudent->id,
            'class_id' => $kinderClass->id,
            'school_year_id' => $this->schoolYear->id,
            'student_profile_id' => $kinderProfile->id,
            'enrollment_date' => '2098-06-01',
            'status' => 'enrolled',
        ]);

        // Level 0 (Kindergarten) must filter instead of being treated as falsy.
        $kinderResponse = $this->actingAs($this->admin)->post(
            route('admin.reports.export.cumulative', [
                'format' => 'csv',
                'school_year_id' => $this->schoolYear->id,
                'grade_level_id' => $kinderGrade->id,
            ]),
            [],
            ['Accept' => 'application/json']
        );

        $kinderResponse->assertStatus(202);
        $kinderExport = ReportExport::findOrFail($kinderResponse->json('export.id'));
        $kinderCsv = (string) Storage::disk($kinderExport->disk)->get($kinderExport->file_path);

        $this->assertStringContainsString('Kinder Pupil', $kinderCsv);
        $this->assertStringNotContainsString('Export Learner', $kinderCsv);

        // An unknown grade_level_id must fail closed and return no student rows.
        $unknownResponse = $this->actingAs($this->admin)->post(
            route('admin.reports.export.cumulative', [
                'format' => 'csv',
                'school_year_id' => $this->schoolYear->id,
                'grade_level_id' => 999999,
            ]),
            [],
            ['Accept' => 'application/json']
        );

        $unknownResponse->assertStatus(202);
        $unknownExport = ReportExport::findOrFail($unknownResponse->json('export.id'));
        $unknownCsv = (string) Storage::disk($unknownExport->disk)->get($unknownExport->file_path);

        $this->assertStringNotContainsString('Export Learner', $unknownCsv);
        $this->assertStringNotContainsString('Kinder Pupil', $unknownCsv);
    }

    public function test_users_cannot_poll_or_download_another_users_export(): void
    {
        $export = app(ReportExportService::class)->request(
            (int) $this->admin->id,
            ReportExport::TYPE_ENROLLEES,
            ['school_year_id' => (int) $this->schoolYear->id],
            'enrollees_private.xlsx'
        );

        $this->actingAs($this->otherAdmin)
            ->get(route('exports.status', $export->id))
            ->assertForbidden();

        $this->actingAs($this->otherAdmin)
            ->get(route('exports.download', $export->id))
            ->assertForbidden();
    }

    public function test_a_failed_generation_is_recorded_and_reported(): void
    {
        $export = ReportExport::create([
            'user_id' => $this->admin->id,
            'type' => ReportExport::TYPE_SF2,
            'parameters' => ['section_id' => 999999, 'month' => '2026-01'],
            'status' => ReportExport::STATUS_PENDING,
            'file_name' => 'sf2_missing.xlsx',
        ]);

        $service = app(ReportExportService::class);

        try {
            $service->generate($export);
            $this->fail('Generating an export for a missing section should fail.');
        } catch (\Throwable) {
            // Expected: the job records the failure and re-throws for retries.
        }

        $export->refresh();
        $this->assertSame(ReportExport::STATUS_FAILED, $export->status);
        $this->assertNotEmpty($export->error);

        $this->actingAs($this->admin)
            ->getJson(route('exports.status', $export->id))
            ->assertOk()
            ->assertJsonPath('export.status', 'failed')
            ->assertJsonPath('export.is_ready', false);
    }

    public function test_export_request_dispatches_a_job_instead_of_generating_in_the_request(): void
    {
        \Illuminate\Support\Facades\Queue::fake();

        $response = $this->actingAs($this->admin)->post(
            route('admin.reports.export.enrollees', ['school_year_id' => $this->schoolYear->id]),
            [],
            ['Accept' => 'application/json']
        );

        $response->assertStatus(202);
        $response->assertJsonPath('export.status', ReportExport::STATUS_PENDING);
        $response->assertJsonPath('export.is_ready', false);

        \Illuminate\Support\Facades\Queue::assertPushed(GenerateReportExportJob::class);

        $export = ReportExport::query()->latest('id')->firstOrFail();
        $this->assertSame(ReportExport::STATUS_PENDING, $export->status);
        $this->assertNull($export->file_path);
    }

    public function test_prune_deletes_expired_exports_and_files(): void
    {
        $export = app(ReportExportService::class)->request(
            (int) $this->admin->id,
            ReportExport::TYPE_ENROLLEES,
            ['school_year_id' => (int) $this->schoolYear->id],
            'enrollees_expiring.xlsx'
        );

        $absolutePath = Storage::disk($export->disk)->path($export->file_path);
        $this->assertFileExists($absolutePath);

        $this->travelTo(now()->addDays(2));

        $this->artisan('exports:prune')->assertSuccessful();

        $this->assertDatabaseMissing('report_exports', ['id' => $export->id]);
        $this->assertFileDoesNotExist($absolutePath);
    }

    public function test_export_creation_routes_are_post_only_and_status_routes_are_get(): void
    {
        $creationRoutes = [
            'admin.reports.export.enrollees',
            'admin.reports.export.attendance',
            'admin.reports.export.grades',
            'admin.reports.export.cumulative',
            'admin.enrollment.exportAll',
            'admin.enrollment.exportMine',
            'teacher.enrollment.exportAll',
            'teacher.enrollment.export',
            'teacher.attendance.pattern.export',
        ];

        $routes = app('router')->getRoutes();

        foreach ($creationRoutes as $name) {
            $route = $routes->getByName($name);
            $this->assertNotNull($route, "Route {$name} is missing.");
            $this->assertContains('POST', $route->methods(), "Route {$name} must be POST.");
            $this->assertNotContains('GET', $route->methods(), "Route {$name} must not be GET.");
        }

        foreach (['exports.status', 'exports.download'] as $name) {
            $route = $routes->getByName($name);
            $this->assertNotNull($route, "Route {$name} is missing.");
            $this->assertContains('GET', $route->methods(), "Route {$name} must be GET.");
        }
    }
}
