<?php

namespace App\Services\Enrollment;

use App\Models\Attendance;
use App\Models\GradeLevel;
use Illuminate\Support\Collection;
use Illuminate\Support\ViewErrorBag;

/**
 * Builds the data rendered by the teacher enrollment page.
 *
 * The page-script JSON payloads and the wizard/quick-stats view variables
 * used to be computed in @php blocks inside the Blade views. They are now
 * built here in the controller request path, so the views only render the
 * data they are given.
 *
 * This logic also used to issue three attendance COUNT queries per
 * enrollment (N+1). Attendance totals are now fetched in a single grouped
 * query.
 */
class EnrollmentPageDataService
{
    /**
     * Fields of the "new student" wizard step that can fail validation.
     *
     * @var array<int, string>
     */
    public const PROFILE_WIZARD_FIELDS = [
        'lrn',
        'first_name',
        'last_name',
        'gender',
        'birthdate',
        'address',
        'distance_km',
        'transportation',
        'family_income',
        'guardian_first_name',
        'guardian_last_name',
        'guardian_email',
        'guardian_phone',
        'guardian_relationship',
    ];

    /**
     * @param  Collection<int, \App\Models\Student>  $students
     * @return Collection<int, array<string, mixed>>
     */
    public function studentsPayload(Collection $students, ?int $activeSchoolYearId): Collection
    {
        if ($students->isEmpty()) {
            return collect();
        }

        $gradeLevels = GradeLevel::orderBy('level')->get();

        $attendanceTotals = $this->attendanceTotalsByStudentAndYear(
            $students->pluck('id')->all()
        );

        return $students->map(function ($student) use ($gradeLevels, $activeSchoolYearId, $attendanceTotals) {
            $lastProfile = $student->profiles->sortByDesc('school_year_id')->first();
            $activeYearProfile = $activeSchoolYearId
                ? $student->profiles->firstWhere('school_year_id', $activeSchoolYearId)
                : null;

            $lastGradeLevel = $lastProfile?->gradeLevel;
            $nextGradeLevel = $lastGradeLevel
                ? $gradeLevels->first(fn ($gradeLevel) => $gradeLevel->level > $lastGradeLevel->level)
                : null;

            $guardian = $student->guardian;
            $guardianUser = $guardian?->user;

            return [
                'id' => $student->id,
                'first_name' => $student->first_name,
                'last_name' => $student->last_name,
                'lrn' => $student->lrn,
                'gender' => $student->gender,
                'birthdate' => $student->birthdate?->format('Y-m-d'),
                'birthdate_display' => $student->birthdate?->format('M d, Y') ?? 'N/A',
                'address' => $student->address,
                'distance_km' => $student->distance_km,
                'transportation' => $student->transportation,
                'family_income' => $student->family_income,
                'last_grade' => $lastGradeLevel?->name ?? 'N/A',
                'last_grade_level_id' => $lastGradeLevel?->id,
                'next_grade_level_id' => $nextGradeLevel?->id,
                'next_grade_level_name' => $nextGradeLevel?->name,
                'status' => $activeYearProfile?->status ?? $lastProfile?->status,
                'active_year_profile_status' => $activeYearProfile?->status,
                'created_by_teacher_id' => $activeYearProfile?->created_by_teacher_id
                    ?? $lastProfile?->created_by_teacher_id,
                'guardian' => [
                    'id' => $guardian?->id,
                    'first_name' => $guardianUser?->first_name,
                    'last_name' => $guardianUser?->last_name,
                    'email' => $guardianUser?->email,
                    'phone' => $guardian?->phone,
                    'relationship' => $guardian?->relationship,
                ],
                'enrollment_history' => $this->enrollmentHistory($student, $attendanceTotals),
            ];
        })->values();
    }

    /**
     * @param  Collection<int, \App\Models\Classes>  $classes
     * @return Collection<int, array<string, mixed>>
     */
    public function classesPayload(Collection $classes): Collection
    {
        return $classes->map(fn ($class) => [
            'id' => $class->id,
            'grade_level' => $class->section->gradeLevel->name,
            'grade_level_id' => $class->section->gradeLevel->id,
            'section_name' => $class->section->name,
            'enrolled' => (int) ($class->enrollments_count ?? 0),
            'capacity' => $class->capacity,
        ])->values();
    }

    /**
     * Old input restored into the enrollment wizard after a failed submission.
     *
     * @param  array<string, mixed>  $oldInput  Flashed old input from the request.
     * @return array<string, mixed>
     */
    public function oldWizardInput(array $oldInput): array
    {
        return [
            'student_type' => data_get($oldInput, 'student_type', ''),
            'student_id' => data_get($oldInput, 'student_id', ''),
            'class_id' => data_get($oldInput, 'class_id', ''),
            'use_existing_guardian' => data_get($oldInput, 'use_existing_guardian', ''),
            'guardian_id' => data_get($oldInput, 'guardian_id', ''),
            'enrollment_status' => data_get($oldInput, 'enrollment_status', 'enrolled'),
        ];
    }

    /**
     * Validation-error hints that tell the wizard which step to reopen.
     *
     * @return array{
     *     hasAnyErrors: bool,
     *     hasProfileErrors: bool,
     *     hasClassError: bool,
     *     hasStudentSelectionError: bool,
     *     profileFieldsWithErrors: array<int, string>
     * }
     */
    public function wizardErrorHints(ViewErrorBag $errors): array
    {
        $profileFieldsWithErrors = array_values(array_filter(
            self::PROFILE_WIZARD_FIELDS,
            fn (string $field): bool => $errors->has($field),
        ));

        return [
            'hasAnyErrors' => $errors->any(),
            'hasProfileErrors' => ! empty($profileFieldsWithErrors),
            'hasClassError' => $errors->has('class_id'),
            'hasStudentSelectionError' => $errors->has('student_id'),
            'profileFieldsWithErrors' => $profileFieldsWithErrors,
        ];
    }

    /**
     * Aggregate figures rendered by the quick-stats strip of the enrollment page.
     *
     * @param  Collection<int, \App\Models\Student>  $students
     * @param  Collection<int, \App\Models\Classes>  $classes
     * @param  Collection<int|string, Collection<int, \App\Models\Enrollment>>  $teacherEnrollments
     * @return array{
     *     notYetEnrolledCount: int,
     *     studentsByGrade: array<int, array{name: string, count: int, level: int}>,
     *     classesWithSlotsCount: int,
     *     classesByGrade: array<int, array{name: string, count: int, level: int}>,
     *     myEnrollmentsCount: int,
     *     myEnrollmentsByGrade: array<int, array{name: string, count: int, level: int}>,
     *     availableSlots: int,
     *     slotsByGrade: array<int, array{name: string, slots: int, level: int}>
     * }
     */
    public function quickStats(Collection $students, Collection $classes, Collection $teacherEnrollments): array
    {
        $studentsByGrade = $students
            ->groupBy(fn ($student) => $this->latestProfile($student)?->grade_level_id ?? 0)
            ->map(function (Collection $gradeStudents): array {
                $profile = $this->latestProfile($gradeStudents->first());

                return [
                    'name' => $profile?->gradeLevel?->name ?? 'N/A',
                    'count' => $gradeStudents->count(),
                    'level' => $profile?->gradeLevel?->level ?? 0,
                ];
            })
            ->sortBy('level')
            ->values()
            ->all();

        $classesByGrade = $classes
            ->groupBy(fn ($class) => $class->section->gradeLevel->id)
            ->map(fn (Collection $gradeClasses): array => [
                'name' => $gradeClasses->first()->section->gradeLevel->name,
                'count' => $gradeClasses
                    ->filter(fn ($class) => $class->enrollments_count < $class->capacity)
                    ->count(),
                'level' => $gradeClasses->first()->section->gradeLevel->level,
            ])
            ->filter(fn (array $grade): bool => $grade['count'] > 0)
            ->sortBy('level')
            ->values()
            ->all();

        $myEnrollmentRows = $teacherEnrollments->flatten();

        $myEnrollmentsByGrade = $myEnrollmentRows
            ->groupBy(fn ($enrollment) => $enrollment->class->section->gradeLevel->id)
            ->map(fn (Collection $gradeEnrollments): array => [
                'name' => $gradeEnrollments->first()->class->section->gradeLevel->name,
                'count' => $gradeEnrollments->count(),
                'level' => $gradeEnrollments->first()->class->section->gradeLevel->level,
            ])
            ->sortBy('level')
            ->values()
            ->all();

        $slotsByGrade = $classes
            ->groupBy(fn ($class) => $class->section->gradeLevel->id)
            ->map(fn (Collection $gradeClasses): array => [
                'name' => $gradeClasses->first()->section->gradeLevel->name,
                'slots' => $gradeClasses->sum(fn ($class) => max(0, $class->capacity - $class->enrollments_count)),
                'level' => $gradeClasses->first()->section->gradeLevel->level,
            ])
            ->filter(fn (array $grade): bool => $grade['slots'] > 0)
            ->sortBy('level')
            ->values()
            ->all();

        return [
            'notYetEnrolledCount' => $students->count(),
            'studentsByGrade' => $studentsByGrade,
            'classesWithSlotsCount' => $classes
                ->filter(fn ($class) => $class->enrollments_count < $class->capacity)
                ->count(),
            'classesByGrade' => $classesByGrade,
            'myEnrollmentsCount' => $myEnrollmentRows->count(),
            'myEnrollmentsByGrade' => $myEnrollmentsByGrade,
            'availableSlots' => $classes->sum(fn ($class) => max(0, $class->capacity - $class->enrollments_count)),
            'slotsByGrade' => $slotsByGrade,
        ];
    }

    /**
     * Newest school-year profile of a student, used to place them by grade level.
     */
    private function latestProfile($student): ?\App\Models\StudentProfile
    {
        return $student->profiles->sortByDesc('school_year_id')->first();
    }

    /**
     * @return array<string, array{present: int, absent: int, late: int}>
     */
    private function attendanceTotalsByStudentAndYear(array $studentIds): array
    {
        $rows = Attendance::query()
            ->selectRaw('student_id, school_year_id, status, COUNT(*) as total')
            ->whereIn('student_id', $studentIds)
            ->groupBy('student_id', 'school_year_id', 'status')
            ->get();

        $totals = [];

        foreach ($rows as $row) {
            $key = $row->student_id.'|'.$row->school_year_id;
            $totals[$key][$row->status] = (int) $row->total;
        }

        return $totals;
    }

    /**
     * @param  array<string, array<string, int>>  $attendanceTotals
     * @return Collection<int, array<string, mixed>>
     */
    private function enrollmentHistory($student, array $attendanceTotals): Collection
    {
        return $student->enrollments
            ->sortByDesc('school_year_id')
            ->map(function ($enrollment) use ($student, $attendanceTotals) {
                $totals = $attendanceTotals[$student->id.'|'.$enrollment->school_year_id] ?? [];

                $present = $totals['present'] ?? 0;
                $absent = $totals['absent'] ?? 0;
                $late = $totals['late'] ?? 0;

                return [
                    'school_year' => $enrollment->schoolYear?->name ?? 'N/A',
                    'school_year_id' => $enrollment->school_year_id,
                    'grade_level' => $enrollment->class?->section?->gradeLevel?->name ?? 'N/A',
                    'section' => $enrollment->class?->section?->name ?? 'N/A',
                    'status' => $enrollment->status,
                    'attendance' => [
                        'present' => $present,
                        'absent' => $absent,
                        'late' => $late,
                        'total' => $present + $absent + $late,
                        'total_late_absent' => $late + $absent,
                    ],
                ];
            })
            ->values();
    }
}
