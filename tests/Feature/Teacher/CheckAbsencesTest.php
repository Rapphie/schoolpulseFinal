<?php

namespace Tests\Feature\Teacher;

use App\Http\Controllers\Teacher\TeacherAttendanceController;
use App\Mail\AbsentAlertMail;
use App\Models\Attendance;
use App\Models\Classes;
use App\Models\Enrollment;
use App\Models\GradeLevel;
use App\Models\Guardian;
use App\Models\Schedule;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CheckAbsencesTest extends TestCase
{
    public function test_check_absences_sends_alert_after_three_consecutive_absences(): void
    {
        Mail::fake();
        Log::spy();
        config(['cache.default' => 'array']);
        Carbon::setTestNow(Carbon::parse('2025-12-10 08:00:00'));

        $schoolYear = SchoolYear::where('is_active', true)->firstOrFail();

        $teacherUser = User::factory()->create([
            'role_id' => 2,
            'temporary_password' => null,
        ]);
        $teacherEmail = $teacherUser->email;
        $teacher = Teacher::create([
            'user_id' => $teacherUser->id,
            'phone' => '09'.fake()->numerify('#########'),
            'gender' => 'male',
            'date_of_birth' => '1990-01-01',
            'address' => 'Absence alert test address',
            'qualification' => 'Bachelor of Education',
            'status' => 'active',
        ]);

        $guardianUser = User::factory()->create([
            'role_id' => 3,
            'temporary_password' => null,
        ]);
        $guardianEmail = $guardianUser->email;
        $guardian = Guardian::create([
            'user_id' => $guardianUser->id,
            'phone' => '09175551111',
            'relationship' => 'parent',
        ]);

        $student = Student::create([
            'lrn' => fake()->unique()->numerify('############'),
            'student_id' => 'ABS-'.uniqid(),
            'first_name' => 'Absent',
            'last_name' => 'Student',
            'gender' => 'male',
            'birthdate' => '2014-01-01',
            'guardian_id' => $guardian->id,
        ]);

        $gradeLevel = GradeLevel::firstOrCreate(
            ['level' => 5],
            ['name' => 'Grade 5', 'description' => 'Absence alert test grade level'],
        );
        $section = Section::create([
            'name' => 'ABS-'.uniqid(),
            'grade_level_id' => $gradeLevel->id,
            'description' => 'Absence alert test section',
        ]);
        $class = Classes::create([
            'section_id' => $section->id,
            'school_year_id' => $schoolYear->id,
            'teacher_id' => $teacher->id,
            'capacity' => 40,
        ]);

        Enrollment::create([
            'student_id' => $student->id,
            'class_id' => $class->id,
            'school_year_id' => $schoolYear->id,
            'teacher_id' => $teacher->id,
            'enrollment_date' => now()->toDateString(),
            'status' => 'enrolled',
        ]);

        $subject = Subject::create([
            'name' => 'Absence Subject '.uniqid(),
            'code' => 'ABS'.uniqid(),
            'grade_level_id' => $gradeLevel->id,
            'description' => 'Absence alert test subject',
            'is_active' => true,
        ]);

        Schedule::create([
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'day_of_week' => ['monday'],
            'start_time' => '08:00',
            'end_time' => '09:00',
            'room' => 'R1',
        ]);

        foreach ([0, 1, 2] as $offset) {
            Attendance::create([
                'student_id' => $student->id,
                'class_id' => $class->id,
                'subject_id' => $subject->id,
                'teacher_id' => $teacher->id,
                'status' => 'absent',
                'date' => Carbon::now()->subDays($offset)->toDateString(),
                'quarter' => '1',
                'school_year_id' => $schoolYear->id,
            ]);
        }

        $this->assertSame(3, Attendance::where('student_id', $student->id)
            ->where('status', 'absent')
            ->whereIn('date', [Carbon::now()->toDateString(), Carbon::now()->subDay()->toDateString(), Carbon::now()->subDays(2)->toDateString()])
            ->count());

        $cacheKey = 'absent_alert_sent_'.$student->id;
        $this->assertNull(cache($cacheKey));

        $controller = app(TeacherAttendanceController::class);
        $method = new \ReflectionMethod(TeacherAttendanceController::class, 'checkAbsences');
        $method->setAccessible(true);
        $method->invoke($controller, $student->id, $teacher->id);

        Mail::assertQueued(AbsentAlertMail::class, 2);
        Mail::assertQueued(AbsentAlertMail::class, fn (AbsentAlertMail $mail) => $mail->hasTo($teacherEmail));
        Mail::assertQueued(AbsentAlertMail::class, fn (AbsentAlertMail $mail) => $mail->hasTo($guardianEmail));

        $this->assertNotNull(cache($cacheKey));
        Log::shouldNotHaveReceived('error');

        Carbon::setTestNow();
    }
}
