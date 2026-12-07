<?php

namespace Tests\Feature\Teacher;

use App\Models\Grade;
use App\Models\GradeLevel;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

/**
 * The report-card import used to look up one student per row and write one
 * grade row per student/quarter with a non-existent `school_year` column.
 * These tests pin the fixed, batched import.
 */
class ReportCardImportTest extends TestCase
{
    private User $teacherUser;

    private Teacher $teacher;

    private SchoolYear $schoolYear;

    private GradeLevel $gradeLevel;

    private Section $section;

    private Subject $subject;

    private Student $maleStudent;

    private Student $femaleStudent;

    protected function setUp(): void
    {
        parent::setUp();

        $this->schoolYear = SchoolYear::create([
            'name' => '2025-2026',
            'start_date' => '2025-06-01',
            'end_date' => '2026-03-31',
            'is_active' => true,
        ]);

        $this->gradeLevel = GradeLevel::create(['name' => 'Grade 7', 'level' => 7]);
        $this->section = Section::create(['name' => 'Sampaguita', 'grade_level_id' => $this->gradeLevel->id]);
        $this->subject = Subject::create([
            'name' => 'English 7',
            'code' => 'ENG7',
            'grade_level_id' => $this->gradeLevel->id,
            'is_active' => true,
        ]);

        $this->teacherUser = User::factory()->create([
            'role_id' => 2,
            'first_name' => 'Jane',
            'last_name' => 'Doe',
            'password' => Hash::make('password'),
            'temporary_password' => null,
        ]);
        $this->teacher = Teacher::create([
            'user_id' => $this->teacherUser->id,
            'phone' => '09170000001',
            'gender' => 'female',
            'date_of_birth' => '1990-01-01',
            'qualification' => 'Bachelor of Education',
            'status' => 'active',
        ]);

        $this->maleStudent = Student::create([
            'student_id' => 'RCI-001',
            'first_name' => 'John',
            'last_name' => 'Doe',
            'gender' => 'male',
            'birthdate' => '2013-01-01',
        ]);

        $this->femaleStudent = Student::create([
            'student_id' => 'RCI-002',
            'first_name' => 'Jane',
            'last_name' => 'Smith',
            'gender' => 'female',
            'birthdate' => '2013-02-02',
        ]);
    }

    public function test_report_card_import_writes_all_quarter_grades_in_one_pass(): void
    {
        $file = $this->makeReportCardWorkbook();

        $response = $this->actingAs($this->teacherUser)
            ->post(route('teacher.report-card.upload'), ['report_card_file' => $file]);

        $response->assertSessionHas('success');

        $expected = [
            [$this->maleStudent->id, '1', 88.0],
            [$this->maleStudent->id, '2', 90.0],
            [$this->maleStudent->id, '3', 85.0],
            [$this->maleStudent->id, '4', 92.0],
            [$this->femaleStudent->id, '1', 91.0],
            [$this->femaleStudent->id, '2', 89.0],
            [$this->femaleStudent->id, '3', 93.0],
            [$this->femaleStudent->id, '4', 90.0],
        ];

        foreach ($expected as [$studentId, $quarter, $grade]) {
            $this->assertDatabaseHas('grades', [
                'student_id' => $studentId,
                'subject_id' => $this->subject->id,
                'teacher_id' => $this->teacher->id,
                'school_year_id' => $this->schoolYear->id,
                'quarter' => $quarter,
                'quarter_int' => (int) $quarter,
                'grade' => $grade,
            ]);
        }

        $this->assertSame(8, Grade::query()->count());
    }

    public function test_importing_the_same_report_card_twice_updates_instead_of_duplicating(): void
    {
        $this->actingAs($this->teacherUser)->post(route('teacher.report-card.upload'), [
            'report_card_file' => $this->makeReportCardWorkbook(),
        ]);

        // Simulate a legacy row whose quarter_int was NULL before re-import.
        Grade::query()->update(['quarter_int' => null]);

        $this->actingAs($this->teacherUser)->post(route('teacher.report-card.upload'), [
            'report_card_file' => $this->makeReportCardWorkbook(),
        ]);

        $this->assertSame(8, Grade::query()->count());
        $this->assertSame(0, Grade::query()->whereNull('quarter_int')->count());
    }

    private function makeReportCardWorkbook(): UploadedFile
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();

        $sheet->fromArray([
            ['REGION', 'Region IV-A'],
            ['DIVISION', 'Division X'],
            ['SCHOOL NAME:', 'School Pulse High'],
            ['SCHOOL ID', '123456'],
            ['SCHOOL YEAR:', '2025-2026'],
            ['GRADE & SECTION:', '7 - Sampaguita'],
            ['TEACHER:', 'Jane Doe'],
            ['SUBJECT:', 'English 7'],
            [],
            ['', '', '1st Quarter', '2nd Quarter', '3rd Quarter', '4th Quarter'],
            ['', 'MALE'],
            [1, 'Doe, John', 88, 90, 85, 92],
            ['', 'FEMALE'],
            [2, 'Smith, Jane', 91, 89, 93, 90],
        ]);

        $path = tempnam(sys_get_temp_dir(), 'report_card_').'.xlsx';
        (new Xlsx($spreadsheet))->save($path);

        return new UploadedFile(
            $path,
            'report_card.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );
    }
}
