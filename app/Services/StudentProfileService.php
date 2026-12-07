<?php

namespace App\Services;

use App\Models\Classes;
use App\Models\Enrollment;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\StudentProfile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class StudentProfileService
{
    /**
     * Bootstrap badge class per student-profile status shown in the student
     * profile "Grades History" accordion.
     *
     * @var array<string, string>
     */
    private const PROFILE_STATUS_BADGE_CLASSES = [
        'pending' => 'bg-secondary',
        'active' => 'bg-info',
        'enrolled' => 'bg-info',
        'promoted' => 'bg-success',
        'retained' => 'bg-warning text-dark',
        'dropped' => 'bg-danger',
        'graduated' => 'bg-primary',
    ];

    private const DEFAULT_PROFILE_STATUS_BADGE_CLASS = 'bg-secondary';

    /**
     * Create or retrieve a student profile and link it to the enrollment.
     *
     * This ensures each student has exactly one profile per school year,
     * capturing their grade level for that academic year.
     */
    public function ensureProfileForEnrollment(Student $student, Classes $class, int $schoolYearId): StudentProfile
    {
        // Determine grade level from the class's section
        $gradeLevelId = $class->section?->grade_level_id;

        if (! $gradeLevelId) {
            throw new \InvalidArgumentException('Cannot determine grade level: class has no section or section has no grade level.');
        }

        // Find or create the profile for this student + school year
        $profile = StudentProfile::firstOrCreate(
            [
                'student_id' => $student->id,
                'school_year_id' => $schoolYearId,
            ],
            [
                'grade_level_id' => $gradeLevelId,
                'status' => StudentProfile::STATUS_ENROLLED,
            ]
        );

        // If the profile already existed with 'pending' status, update it to 'enrolled'
        if (! $profile->wasRecentlyCreated && $profile->status === StudentProfile::STATUS_PENDING) {
            $profile->update(['status' => StudentProfile::STATUS_ENROLLED]);
        }

        // If profile already existed but grade level differs (e.g., transfer to different grade),
        // update it if the new enrollment is more recent or specific
        if ($profile->grade_level_id !== $gradeLevelId && $profile->wasRecentlyCreated === false) {
            // Log or handle potential grade level mismatch
            // For now, we keep the first recorded grade level for the year
        }

        return $profile;
    }

    /**
     * Create an enrollment with an automatically linked student profile.
     *
     * @param  array  $enrollmentData  Must include: student_id, class_id, school_year_id
     */
    public function createEnrollmentWithProfile(array $enrollmentData): Enrollment
    {
        $student = Student::findOrFail($enrollmentData['student_id']);
        $class = Classes::with('section')->findOrFail($enrollmentData['class_id']);
        // Resolve the intended school year
        // We prioritize the class's school year or the explicitly provided school year ID.
        // This allows enrollment into future school years even if they are not yet "active".
        $providedSchoolYearId = $enrollmentData['school_year_id'] ?? null;
        $classSchoolYearId = $class->school_year_id ?? null;

        $schoolYearId = $providedSchoolYearId ?? $classSchoolYearId;

        if (! $schoolYearId) {
            // Fallback to active school year if neither class nor explicit ID provides one
            $activeSchoolYear = SchoolYear::where('is_active', true)->first();
            if ($activeSchoolYear) {
                $schoolYearId = $activeSchoolYear->id;
            } else {
                throw new \RuntimeException('Cannot determine school year for enrollment. No class school year, no provided ID, and no active school year.');
            }
        }

        $schoolYear = SchoolYear::find($schoolYearId);

        if (! $schoolYear || (! $schoolYear->is_active && ! $schoolYear->is_promotion_open)) {
            throw new \RuntimeException('Enrollment for this school year is not open.');
        }

        // Ensure profile exists for the resolved school year, carry the
        // promotion bookkeeping, and create the enrollment as one atomic
        // unit so a mid-failure can never leave partial state behind.
        return DB::transaction(function () use ($student, $class, $schoolYearId, $enrollmentData) {
            $profile = $this->ensureProfileForEnrollment($student, $class, $schoolYearId);

            // Auto-update the previous year's profile status to "promoted" if the student
            // is advancing to a higher grade level in a new school year.
            $this->markPreviousProfileAsPromoted($student, $schoolYearId, $profile->grade_level_id);

            // Add profile link to enrollment data
            $enrollmentData['student_profile_id'] = $profile->id;

            if (! array_key_exists('enrollment_date', $enrollmentData) || ! $enrollmentData['enrollment_date']) {
                $enrollmentData['enrollment_date'] = now()->toDateString();
            }

            return Enrollment::create($enrollmentData);
        });
    }

    /**
     * Update final average for a student profile (typically at end of school year).
     */
    public function updateFinalAverage(StudentProfile $profile, float $average, ?string $status = null): StudentProfile
    {
        $profile->final_average = $average;

        if ($status) {
            $profile->status = $status;
        }

        $profile->save();

        return $profile;
    }

    /**
     * Mark the most recent previous profile as "promoted" when a student
     * is enrolled into a higher grade level in a new school year.
     */
    private function markPreviousProfileAsPromoted(Student $student, int $currentSchoolYearId, int $newGradeLevelId): void
    {
        $previousProfile = StudentProfile::where('student_id', $student->id)
            ->where('school_year_id', '!=', $currentSchoolYearId)
            ->whereIn('status', [StudentProfile::STATUS_ENROLLED, StudentProfile::STATUS_PENDING])
            ->orderByDesc('school_year_id')
            ->first();

        if (! $previousProfile) {
            return;
        }

        $previousGradeLevel = $previousProfile->gradeLevel;
        $newGradeLevel = \App\Models\GradeLevel::find($newGradeLevelId);

        if ($previousGradeLevel && $newGradeLevel && $newGradeLevel->level > $previousGradeLevel->level) {
            $previousProfile->update(['status' => StudentProfile::STATUS_PROMOTED]);
            Log::info("Student #{$student->id} profile #{$previousProfile->id} auto-marked as promoted.");
        }
    }

    /**
     * Get grade level progression history for a student.
     *
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getGradeHistory(int $studentId)
    {
        return StudentProfile::where('student_id', $studentId)
            ->with(['schoolYear', 'gradeLevel'])
            ->orderBy('school_year_id', 'desc')
            ->get();
    }

    /**
     * Build the per-school-year rows rendered by the student profile
     * "Grades History" partial.
     *
     * This replaced the @php blocks that used to compute the enrollment,
     * attendance, status badge and quarter-by-quarter averages inside
     * resources/views/teacher/students/show/grades-history.blade.php.
     *
     * The student's profiles, enrollments and grades are expected to be
     * eager-loaded by the caller; no additional queries are issued here.
     *
     * @param  array<int|string, array{present: int, absent: int, late: int, total: int}>  $attendanceByYear
     * @return array<int, array{
     *     school_year_id: int,
     *     school_year_name: string,
     *     is_current: bool,
     *     grade_level_name: string,
     *     has_section: bool,
     *     section_name: string|null,
     *     final_average: mixed,
     *     status: string|null,
     *     status_color: string,
     *     attendance: array{present: int, absent: int, late: int, total: int}|null,
     *     subjects: array<int, array{name: string, quarters: array<int, float|null>, final_average: float|null}>
     * }>
     */
    public function gradesHistory(Student $student, array $attendanceByYear): array
    {
        return $student->profiles
            ->map(function (StudentProfile $profile) use ($student, $attendanceByYear): array {
                $enrollment = $student->enrollments
                    ->where('school_year_id', $profile->school_year_id)
                    ->first();
                $section = $enrollment?->class?->section;

                return [
                    'school_year_id' => $profile->school_year_id,
                    'school_year_name' => $profile->schoolYear?->name ?? 'N/A',
                    'is_current' => $profile->is_current,
                    'grade_level_name' => $profile->gradeLevel?->name ?? 'N/A',
                    'has_section' => $section !== null,
                    'section_name' => $section?->name,
                    'final_average' => $profile->final_average,
                    'status' => $profile->status,
                    'status_color' => self::PROFILE_STATUS_BADGE_CLASSES[$profile->status]
                        ?? self::DEFAULT_PROFILE_STATUS_BADGE_CLASS,
                    'attendance' => $attendanceByYear[$profile->school_year_id] ?? null,
                    'subjects' => $this->gradesHistorySubjects(
                        $student->grades->where('school_year_id', $profile->school_year_id)
                    ),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Group one school year's grade records by subject and compute the
     * quarter columns and final average rendered in the history table.
     *
     * @param  Collection<int, \App\Models\Grade>  $yearGrades
     * @return array<int, array{name: string, quarters: array<int, float|null>, final_average: float|null}>
     */
    private function gradesHistorySubjects(Collection $yearGrades): array
    {
        return $yearGrades
            ->groupBy('subject_id')
            ->map(function (Collection $subjectGrades): array {
                $quarters = [];

                foreach ([1, 2, 3, 4] as $quarter) {
                    $quarters[$quarter] = $subjectGrades->where('quarter', $quarter)->first()?->grade;
                }

                $recordedGrades = collect($quarters)
                    ->filter(fn ($grade): bool => $grade !== null);

                return [
                    'name' => $subjectGrades->first()->subject?->name ?? 'Unknown',
                    'quarters' => $quarters,
                    'final_average' => $recordedGrades->isNotEmpty()
                        ? round($recordedGrades->sum() / 4, 2)
                        : null,
                ];
            })
            ->values()
            ->all();
    }
}
