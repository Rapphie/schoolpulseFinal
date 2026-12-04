<?php

namespace App\Services\Enrollment;

use App\Models\Attendance;
use App\Models\GradeLevel;
use Illuminate\Support\Collection;

/**
 * Builds the JSON payloads consumed by the teacher enrollment page script.
 *
 * This logic used to live in a large @php block inside the Blade view and
 * issued three attendance COUNT queries per enrollment (N+1). Attendance
 * totals are now fetched in a single grouped query.
 */
class EnrollmentPageDataService
{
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
