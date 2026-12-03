<?php

namespace App\Services\Report;

use App\Models\Classes;
use App\Models\Enrollment;
use App\Models\Section;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Enrollment-family payloads for the admin report pages.
 */
class EnrollmentReportService
{
    public function buildEnrollmentAnalyticsPayload(?int $schoolYearId, $selectedGrade): array
    {
        $enrollmentRows = Enrollment::query()
            ->select(
                'classes.id as class_id',
                'sections.id as section_id',
                'sections.name as section_name',
                'grade_levels.id as grade_id',
                'grade_levels.name as grade_name',
                'grade_levels.level as grade_level',
                DB::raw('COUNT(enrollments.id) as students_count')
            )
            ->join('classes', 'enrollments.class_id', '=', 'classes.id')
            ->join('sections', 'classes.section_id', '=', 'sections.id')
            ->leftJoin('grade_levels', 'sections.grade_level_id', '=', 'grade_levels.id')
            ->when($schoolYearId, function ($query) use ($schoolYearId) {
                $query->where('enrollments.school_year_id', $schoolYearId);
            })
            ->when($selectedGrade, function ($query) use ($selectedGrade) {
                $query->where('grade_levels.level', $selectedGrade);
            })
            ->groupBy(
                'classes.id',
                'sections.id',
                'sections.name',
                'grade_levels.id',
                'grade_levels.name',
                'grade_levels.level'
            )
            ->orderBy('grade_levels.level')
            ->orderBy('sections.name')
            ->get();

        $classBreakdown = $enrollmentRows->map(function ($row) {
            $sectionName = $row->section_name ?? 'Section';
            $gradeLabel = $row->grade_name ?: ($row->grade_level ? 'Grade '.$row->grade_level : 'Unassigned');

            return [
                'class_id' => $row->class_id,
                'section_id' => $row->section_id,
                'section_name' => $sectionName,
                'grade_id' => $row->grade_id,
                'grade_level' => $row->grade_level,
                'grade_name' => $gradeLabel,
                'label' => trim($sectionName.' ('.$gradeLabel.')'),
                'students_count' => (int) $row->students_count,
            ];
        });

        $colorPalette = [
            'rgba(13,110,253,0.7)',
            'rgba(25,135,84,0.7)',
            'rgba(255,193,7,0.7)',
            'rgba(220,53,69,0.7)',
            'rgba(111,66,193,0.7)',
            'rgba(13,202,240,0.7)',
            'rgba(32,201,151,0.7)',
            'rgba(73,80,87,0.7)',
        ];

        $colorIndex = 0;

        $sectionsByGrade = $classBreakdown
            ->groupBy(function ($section) {
                return $section['grade_id'] ?? 'unassigned';
            })
            ->map(function ($gradeSections, $gradeId) use (&$colorIndex, $colorPalette) {
                $color = $colorPalette[$colorIndex % count($colorPalette)];
                $colorIndex++;

                $totalStudents = (int) $gradeSections->sum('students_count');
                $sectionCount = $gradeSections->count();
                $firstSection = $gradeSections->first();
                $label = $firstSection['grade_name'] ?? 'Unassigned';
                $gradeLevelValue = $firstSection['grade_level'] ?? null;

                return [
                    'grade' => $gradeId ?? 'unassigned',
                    'label' => $label,
                    'grade_level' => $gradeLevelValue,
                    'total_students' => $totalStudents,
                    'section_count' => $sectionCount,
                    'average_per_section' => $sectionCount > 0 ? round($totalStudents / $sectionCount, 1) : 0,
                    'color' => $color,
                    'sections' => $gradeSections->sortBy('section_name')->values()->map(function ($section) use ($totalStudents) {
                        $students = (int) $section['students_count'];
                        $percentageOfGrade = $totalStudents > 0 ? round(($students / $totalStudents) * 100, 1) : 0;

                        return [
                            'id' => $section['section_id'],
                            'class_id' => $section['class_id'],
                            'name' => $section['section_name'],
                            'students' => $students,
                            'percentage' => $percentageOfGrade,
                        ];
                    })->toArray(),
                ];
            })
            ->sortBy(function ($gradeEntry) {
                if (isset($gradeEntry['grade_level'])) {
                    return $gradeEntry['grade_level'];
                }

                return PHP_INT_MAX;
            })
            ->values();

        $gradeColorMap = $sectionsByGrade->pluck('color', 'grade');

        $classChartData = [
            'labels' => $classBreakdown->pluck('label')->values()->toArray(),
            'totals' => $classBreakdown->pluck('students_count')->values()->toArray(),
            'colors' => $classBreakdown->map(function ($section) use ($gradeColorMap) {
                $gradeKey = $section['grade_id'] ?? 'unassigned';

                return $gradeColorMap->get($gradeKey, 'rgba(13,110,253,0.7)');
            })->values()->toArray(),
        ];

        $gradeChartData = [
            'labels' => $sectionsByGrade->pluck('label')->values()->toArray(),
            'totals' => $sectionsByGrade->pluck('total_students')->values()->toArray(),
            'colors' => $sectionsByGrade->pluck('color')->values()->toArray(),
        ];

        $monthlyTrendRows = Enrollment::query()
            ->select(
                DB::raw("DATE_FORMAT(COALESCE(enrollment_date, enrollments.created_at), '%Y-%m') as ym"),
                DB::raw('COUNT(*) as total')
            )
            ->join('classes', 'enrollments.class_id', '=', 'classes.id')
            ->join('sections', 'classes.section_id', '=', 'sections.id')
            ->leftJoin('grade_levels', 'sections.grade_level_id', '=', 'grade_levels.id')
            ->when($schoolYearId, function ($query) use ($schoolYearId) {
                $query->where('enrollments.school_year_id', $schoolYearId);
            })
            ->when($selectedGrade, function ($query) use ($selectedGrade) {
                $query->where('grade_levels.level', $selectedGrade);
            })
            ->groupBy('ym')
            ->orderBy('ym')
            ->get();

        $monthlyTrend = [
            'labels' => $monthlyTrendRows->map(function ($row) {
                try {
                    return Carbon::createFromFormat('Y-m', $row->ym)->format('M Y');
                } catch (\Exception $e) {
                    return $row->ym;
                }
            })->toArray(),
            'totals' => $monthlyTrendRows->pluck('total')->map(fn ($value) => (int) $value)->toArray(),
        ];

        $totalStudents = (int) $classBreakdown->sum('students_count');
        $totalSections = $classBreakdown->count();
        $averagePerSection = $totalSections > 0 ? round($totalStudents / $totalSections, 1) : 0;
        $largestSection = $classBreakdown->max('students_count') ?? 0;

        return [
            'sectionsByGrade' => $sectionsByGrade,
            'classChartData' => $classChartData,
            'gradeChartData' => $gradeChartData,
            'monthlyTrend' => $monthlyTrend,
            'totalStudents' => $totalStudents,
            'totalSections' => $totalSections,
            'averagePerSection' => $averagePerSection,
            'largestSection' => $largestSection,
        ];
    }

    /**
     * Get all enrolled students for the detail view.
     */
    public function getEnrolledStudentsData(?int $schoolYearId, $selectedGrade): array
    {
        $query = Enrollment::query()
            ->select(
                'enrollments.id as enrollment_id',
                'students.id as student_id',
                'students.lrn',
                'students.first_name',
                'students.last_name',
                'students.gender',
                'enrollments.enrollment_date',
                'sections.name as section_name',
                'grade_levels.name as grade_name',
                'grade_levels.level as grade_level'
            )
            ->join('students', 'enrollments.student_id', '=', 'students.id')
            ->join('classes', 'enrollments.class_id', '=', 'classes.id')
            ->join('sections', 'classes.section_id', '=', 'sections.id')
            ->leftJoin('grade_levels', 'sections.grade_level_id', '=', 'grade_levels.id')
            ->when($schoolYearId, function ($query) use ($schoolYearId) {
                $query->where('enrollments.school_year_id', $schoolYearId);
            })
            ->when($selectedGrade, function ($query) use ($selectedGrade) {
                $query->where('grade_levels.level', $selectedGrade);
            })
            ->orderBy('grade_levels.level')
            ->orderBy('sections.name')
            ->orderBy('students.last_name')
            ->orderBy('students.first_name')
            ->get();

        return [
            'students' => $query->map(function ($row) {
                return [
                    'student_id' => $row->student_id,
                    'lrn' => $row->lrn ?? 'N/A',
                    'full_name' => $row->last_name.', '.$row->first_name,
                    'gender' => ucfirst($row->gender ?? 'N/A'),
                    'section' => $row->section_name ?? 'Unassigned',
                    'grade' => $row->grade_name ?? ('Grade '.($row->grade_level ?? 'N/A')),
                    'enrollment_date' => $row->enrollment_date ? Carbon::parse($row->enrollment_date)->format('M d, Y') : 'N/A',
                ];
            })->toArray(),
            'total' => $query->count(),
        ];
    }

    /**
     * Get sections data for the detail view.
     */
    public function getSectionsData(?int $schoolYearId, $selectedGrade, string $mode = 'all'): array
    {
        $query = Enrollment::query()
            ->select(
                'classes.id as class_id',
                'sections.id as section_id',
                'sections.name as section_name',
                'grade_levels.id as grade_id',
                'grade_levels.name as grade_name',
                'grade_levels.level as grade_level',
                'teachers.id as teacher_id',
                'users.first_name as adviser_first_name',
                'users.last_name as adviser_last_name',
                'classes.capacity',
                DB::raw('COUNT(enrollments.id) as students_count')
            )
            ->join('classes', 'enrollments.class_id', '=', 'classes.id')
            ->join('sections', 'classes.section_id', '=', 'sections.id')
            ->leftJoin('grade_levels', 'sections.grade_level_id', '=', 'grade_levels.id')
            ->leftJoin('teachers', 'classes.teacher_id', '=', 'teachers.id')
            ->leftJoin('users', 'teachers.user_id', '=', 'users.id')
            ->when($schoolYearId, function ($query) use ($schoolYearId) {
                $query->where('enrollments.school_year_id', $schoolYearId);
            })
            ->when($selectedGrade, function ($query) use ($selectedGrade) {
                $query->where('grade_levels.level', $selectedGrade);
            })
            ->groupBy(
                'classes.id',
                'sections.id',
                'sections.name',
                'grade_levels.id',
                'grade_levels.name',
                'grade_levels.level',
                'teachers.id',
                'users.first_name',
                'users.last_name',
                'classes.capacity'
            )
            ->orderBy('grade_levels.level')
            ->orderBy('sections.name')
            ->get();

        $sections = $query->map(function ($row) {
            return [
                'class_id' => $row->class_id,
                'section_id' => $row->section_id,
                'section_name' => $row->section_name ?? 'Section',
                'grade' => $row->grade_name ?? ('Grade '.($row->grade_level ?? 'N/A')),
                'grade_level' => $row->grade_level,
                'adviser' => $row->adviser_first_name
                    ? $row->adviser_first_name.' '.$row->adviser_last_name
                    : 'Not Assigned',
                'students_count' => (int) $row->students_count,
                'capacity' => $row->capacity ?? 'N/A',
            ];
        });

        $totalStudents = $sections->sum('students_count');
        $totalSections = $sections->count();
        $averagePerSection = $totalSections > 0 ? round($totalStudents / $totalSections, 1) : 0;
        $maxStudents = $sections->max('students_count') ?? 0;

        if ($mode === 'largest') {
            // Filter only the section(s) with the maximum student count
            $sections = $sections->filter(fn ($s) => $s['students_count'] === $maxStudents)->values();
        } elseif ($mode === 'average') {
            // Sort by student count descending to show distribution
            $sections = $sections->sortByDesc('students_count')->values();
        }

        return [
            'sections' => $sections->toArray(),
            'total_sections' => $totalSections,
            'total_students' => $totalStudents,
            'average_per_section' => $averagePerSection,
            'largest_count' => $maxStudents,
        ];
    }

    public function buildEnrollmentSnapshot(?int $schoolYearId, ?int $gradeLevelId, ?int $classId): array
    {
        $baseQuery = Enrollment::query()
            ->leftJoin('students', 'enrollments.student_id', '=', 'students.id')
            ->leftJoin('classes', 'enrollments.class_id', '=', 'classes.id')
            ->leftJoin('sections', 'classes.section_id', '=', 'sections.id')
            ->leftJoin('grade_levels', 'sections.grade_level_id', '=', 'grade_levels.id');

        if ($schoolYearId) {
            $baseQuery->where('enrollments.school_year_id', $schoolYearId);
        }

        if ($gradeLevelId) {
            $baseQuery->where('grade_levels.id', $gradeLevelId);
        }

        if ($classId) {
            $baseQuery->where('classes.id', $classId);
        }

        $totalStudents = (clone $baseQuery)->count();
        $uniqueStudents = (clone $baseQuery)->distinct('enrollments.student_id')->count('enrollments.student_id');
        $classCount = (clone $baseQuery)
            ->whereNotNull('classes.id')
            ->distinct('classes.id')
            ->count('classes.id');

        $averagePerClass = $classCount > 0 ? round($totalStudents / $classCount, 1) : 0;

        $gradeBreakdownRows = (clone $baseQuery)
            ->selectRaw('COALESCE(grade_levels.id, 0) as grade_level_id')
            ->selectRaw('grade_levels.name as grade_name')
            ->selectRaw('grade_levels.level as grade_value')
            ->selectRaw('COUNT(enrollments.id) as total_students')
            ->groupByRaw('COALESCE(grade_levels.id, 0), grade_levels.name, grade_levels.level')
            ->orderByRaw('grade_levels.level IS NULL, grade_levels.level')
            ->get();

        $gradeBreakdown = $gradeBreakdownRows->map(function ($row) use ($totalStudents) {
            $label = $row->grade_name ?: ($row->grade_value ? 'Grade '.$row->grade_value : 'Unassigned');

            return [
                'grade_level_id' => (int) ($row->grade_level_id ?? 0),
                'label' => $label,
                'total' => (int) ($row->total_students ?? 0),
                'percentage' => $totalStudents > 0
                    ? round(($row->total_students / $totalStudents) * 100, 1)
                    : 0,
            ];
        })->values()->toArray();

        $classDistributionRows = (clone $baseQuery)
            ->select('classes.id as class_id', 'sections.name as section_name', 'grade_levels.name as grade_label')
            ->selectRaw('COUNT(enrollments.id) as total_students')
            ->whereNotNull('classes.id')
            ->groupBy('classes.id', 'sections.name', 'grade_levels.name')
            ->orderByDesc('total_students')
            ->limit(6)
            ->get();

        $classDistribution = $classDistributionRows->map(function ($row) {
            $labelPieces = array_filter([
                $row->section_name,
                $row->grade_label,
            ]);

            return [
                'class_id' => (int) $row->class_id,
                'label' => implode(' • ', $labelPieces) ?: 'Class',
                'students' => (int) ($row->total_students ?? 0),
            ];
        })->values()->toArray();

        $genderRows = (clone $baseQuery)
            ->selectRaw("LOWER(COALESCE(students.gender, 'unspecified')) as gender_key")
            ->selectRaw('COUNT(*) as total')
            ->groupBy('gender_key')
            ->get();

        $genderBreakdown = $genderRows->map(function ($row) use ($uniqueStudents) {
            $key = $row->gender_key ?? 'unspecified';
            $label = $key === 'unspecified'
                ? 'Unspecified'
                : ucfirst($key);

            return [
                'label' => $label,
                'total' => (int) ($row->total ?? 0),
                'percentage' => $uniqueStudents > 0
                    ? round(($row->total / $uniqueStudents) * 100, 1)
                    : 0,
            ];
        })->values()->toArray();

        $monthlyRows = (clone $baseQuery)
            ->select(DB::raw("DATE_FORMAT(COALESCE(enrollments.enrollment_date, enrollments.created_at), '%Y-%m') as ym"))
            ->selectRaw('COUNT(*) as total')
            ->groupBy('ym')
            ->orderBy('ym')
            ->get();

        $monthlyTrend = [
            'labels' => $monthlyRows->map(function ($row) {
                if (! $row->ym) {
                    return 'N/A';
                }

                try {
                    return Carbon::createFromFormat('Y-m', $row->ym)->format('M Y');
                } catch (\Exception $e) {
                    return $row->ym;
                }
            })->toArray(),
            'totals' => $monthlyRows->map(fn ($row) => (int) ($row->total ?? 0))->toArray(),
        ];

        return [
            'totals' => [
                'students' => $totalStudents,
                'unique_students' => $uniqueStudents,
                'classes' => $classCount,
                'average_per_class' => $averagePerClass,
            ],
            'gradeBreakdown' => $gradeBreakdown,
            'classDistribution' => $classDistribution,
            'genderBreakdown' => $genderBreakdown,
            'monthlyTrend' => $monthlyTrend,
        ];
    }

    public function fetchClassesForSchoolYear(?int $schoolYearId): Collection
    {
        if (! $schoolYearId) {
            return collect();
        }

        return Classes::query()
            ->select(
                'classes.id',
                'classes.section_id',
                'sections.name as section_name',
                'grade_levels.id as grade_level_id',
                'grade_levels.name as grade_label',
                'grade_levels.level as grade_level'
            )
            ->join('sections', 'classes.section_id', '=', 'sections.id')
            ->leftJoin('grade_levels', 'sections.grade_level_id', '=', 'grade_levels.id')
            ->where('classes.school_year_id', $schoolYearId)
            ->orderBy('grade_levels.level')
            ->orderBy('sections.name')
            ->get()
            ->map(function ($row) {
                $gradeLabel = $row->grade_label ?? ($row->grade_level ? 'Grade '.$row->grade_level : 'Unassigned');

                return [
                    'id' => (int) $row->id,
                    'section_id' => (int) $row->section_id,
                    'section_name' => $row->section_name,
                    'grade_level_id' => $row->grade_level_id ? (int) $row->grade_level_id : null,
                    'grade_label' => $gradeLabel,
                    'label' => trim(($row->section_name ?? 'Class').' ('.$gradeLabel.')'),
                ];
            });
    }
}
