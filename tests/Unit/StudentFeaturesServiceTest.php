<?php

namespace Tests\Unit;

use App\Models\Assessment;
use App\Models\Attendance;
use App\Models\Classes;
use App\Models\GradeLevel;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentProfile;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\StudentFeaturesService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StudentFeaturesServiceTest extends TestCase
{
    private SchoolYear $schoolYear;

    private StudentProfile $profile;

    private Subject $subject;

    private Teacher $teacher;

    protected function setUp(): void
    {
        parent::setUp();

        $this->schoolYear = SchoolYear::where('is_active', true)->firstOrFail();
        Carbon::setTestNow(Carbon::parse('2026-03-15 09:00:00'));

        $gradeLevel = GradeLevel::firstOrCreate(
            ['level' => 4],
            ['name' => 'Grade 4', 'description' => 'Features test grade level'],
        );
        $section = Section::create([
            'name' => 'FEAT-'.uniqid(),
            'grade_level_id' => $gradeLevel->id,
            'description' => 'Features test section',
        ]);
        $class = Classes::create([
            'section_id' => $section->id,
            'school_year_id' => $this->schoolYear->id,
            'capacity' => 40,
        ]);

        $student = Student::create([
            'lrn' => '111222333444',
            'student_id' => 'FEAT-'.uniqid(),
            'first_name' => 'Feature',
            'last_name' => 'Student',
            'gender' => 'male',
            'birthdate' => '2014-01-01',
        ]);

        $this->profile = StudentProfile::create([
            'student_id' => $student->id,
            'school_year_id' => $this->schoolYear->id,
            'grade_level_id' => $gradeLevel->id,
            'status' => 'enrolled',
        ]);

        $teacherUser = User::factory()->create(['role_id' => 2, 'temporary_password' => null]);
        $this->teacher = Teacher::create([
            'user_id' => $teacherUser->id,
            'phone' => '09170000004',
            'gender' => 'male',
            'date_of_birth' => '1990-01-01',
            'address' => 'Features test address',
            'qualification' => 'Bachelor of Education',
            'status' => 'active',
        ]);

        $this->subject = Subject::create([
            'name' => 'Features Subject '.uniqid(),
            'code' => 'FEAT'.uniqid(),
            'grade_level_id' => $gradeLevel->id,
            'description' => 'Features test subject',
            'is_active' => true,
        ]);

        // Current month: 2 present, 1 absent, 1 late.
        foreach ([['present', '2026-03-02'], ['present', '2026-03-03'], ['absent', '2026-03-04'], ['late', '2026-03-05']] as [$status, $date]) {
            Attendance::create([
                'student_id' => $student->id,
                'student_profile_id' => $this->profile->id,
                'class_id' => $class->id,
                'subject_id' => $this->subject->id,
                'teacher_id' => $this->teacher->id,
                'school_year_id' => $this->schoolYear->id,
                'status' => $status,
                'date' => $date,
                'quarter' => '1',
            ]);
        }

        // Previous month: one absent (falls inside the rolling 3-month window).
        Attendance::create([
            'student_id' => $student->id,
            'student_profile_id' => $this->profile->id,
            'class_id' => $class->id,
            'subject_id' => $this->subject->id,
            'teacher_id' => $this->teacher->id,
            'school_year_id' => $this->schoolYear->id,
            'status' => 'absent',
            'date' => '2026-02-10',
            'quarter' => '1',
        ]);

        // One graded assessment in the current month: 80 / 100.
        $assessment = Assessment::create([
            'class_id' => $class->id,
            'subject_id' => $this->subject->id,
            'teacher_id' => $this->teacher->id,
            'school_year_id' => $this->schoolYear->id,
            'name' => 'Features quiz',
            'type' => 'written_works',
            'max_score' => 100,
            'quarter' => 1,
            'assessment_date' => '2026-03-06',
        ]);

        DB::table('assessment_scores')->insert([
            'assessment_id' => $assessment->id,
            'student_id' => $student->id,
            'student_profile_id' => $this->profile->id,
            'score' => 80,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_single_and_batch_computation_are_identical(): void
    {
        $service = new StudentFeaturesService;
        $date = Carbon::now();

        $single = $service->computeFeaturesVector($this->profile->student_id, $this->schoolYear->id, $date);
        $batch = $service->computeBatchFeaturesForStudents([$this->profile->student_id], $this->schoolYear->id, $date);

        $this->assertSame($batch[$this->profile->student_id], $single);
    }

    public function test_vector_values_match_the_underlying_data(): void
    {
        $features = (new StudentFeaturesService)
            ->computeFeaturesVector($this->profile->student_id, $this->schoolYear->id, Carbon::now());

        $named = $features['named'];

        // Current month counts + rates.
        $this->assertSame(1.0, $named['monthly_unexcused_absences']);
        $this->assertSame(1.0, $named['monthly_late_occurrences']);
        $this->assertSame(0.25, $named['monthly_unexcused_absent_rate']);
        $this->assertSame(0.25, $named['monthly_late_rate']);
        $this->assertSame(0.5, $named['monthly_present_rate']);

        // Rolling window includes February's absence.
        $this->assertSame(2.0, $named['rolling_3month_unexcused_absences']);

        // Score average: 80/100.
        $this->assertSame(0.8, $named['monthly_avg_score']);
        $this->assertSame(0.8, $named['rolling_3month_avg_score']);
    }

    public function test_ordered_vector_follows_the_model_contract(): void
    {
        $features = (new StudentFeaturesService)
            ->computeFeaturesVector($this->profile->student_id, $this->schoolYear->id, Carbon::now());

        $this->assertCount(12, $features['ordered']);
        $this->assertSame(array_values($features['named']), $features['ordered']);

        $this->assertSame([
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
        ], array_keys($features['named']));
    }

    public function test_persist_snapshots_writes_one_row_per_student(): void
    {
        $service = new StudentFeaturesService;
        $features = $service->computeBatchFeaturesForStudents([$this->profile->student_id], $this->schoolYear->id, Carbon::now());

        $service->persistSnapshots($features, $this->schoolYear->id, 'v-test');

        $this->assertDatabaseHas('student_feature_snapshots', [
            'student_id' => $this->profile->student_id,
            'school_year_id' => $this->schoolYear->id,
            'model_version' => 'v-test',
        ]);

        // Re-persisting the same version updates rather than duplicates.
        $service->persistSnapshots($features, $this->schoolYear->id, 'v-test');
        $this->assertSame(1, DB::table('student_feature_snapshots')
            ->where('student_id', $this->profile->student_id)
            ->where('model_version', 'v-test')
            ->count());
    }
}
