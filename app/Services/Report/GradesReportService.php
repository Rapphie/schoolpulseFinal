<?php

namespace App\Services\Report;

use App\Models\Grade;
use App\Models\Subject;
use App\Support\GradeEvaluation;
use App\Support\Quarters;
use Illuminate\Support\Facades\DB;

/**
 * Grade-family payloads for the admin report pages.
 */
class GradesReportService
{
    /**
     * Get grade records for the detail view.
     */
    public function getGradeRecordsData(?int $schoolYearId, ?int $gradeLevelId, ?int $classId, ?string $filterType): array
    {
        $baseQuery = Grade::query()
            ->select(
                'grades.id',
                'grades.grade',
                'grades.quarter',
                'students.id as student_id',
                'students.lrn',
                'students.first_name',
                'students.last_name',
                'subjects.name as subject_name',
                'sections.name as section_name',
                'grade_levels.name as grade_level_name',
                'grade_levels.level as grade_level'
            )
            ->join('students', 'grades.student_id', '=', 'students.id')
            ->join('subjects', 'grades.subject_id', '=', 'subjects.id')
            ->leftJoin('enrollments', function ($join) {
                $join->on('enrollments.school_year_id', '=', 'grades.school_year_id')
                    ->whereRaw('(enrollments.student_profile_id = grades.student_profile_id OR enrollments.student_id = grades.student_id)');
            })
            ->leftJoin('classes', 'enrollments.class_id', '=', 'classes.id')
            ->leftJoin('sections', 'classes.section_id', '=', 'sections.id')
            ->leftJoin('grade_levels', 'sections.grade_level_id', '=', 'grade_levels.id')
            ->when($schoolYearId, fn ($q) => $q->where('grades.school_year_id', $schoolYearId))
            ->when($gradeLevelId, fn ($q) => $q->where('grade_levels.id', $gradeLevelId))
            ->when($classId, fn ($q) => $q->where('classes.id', $classId));

        // Get summary stats
        $summaryQuery = Grade::query()
            ->leftJoin('enrollments', function ($join) {
                $join->on('enrollments.school_year_id', '=', 'grades.school_year_id')
                    ->whereRaw('(enrollments.student_profile_id = grades.student_profile_id OR enrollments.student_id = grades.student_id)');
            })
            ->leftJoin('classes', 'enrollments.class_id', '=', 'classes.id')
            ->leftJoin('sections', 'classes.section_id', '=', 'sections.id')
            ->leftJoin('grade_levels', 'sections.grade_level_id', '=', 'grade_levels.id')
            ->when($schoolYearId, fn ($q) => $q->where('grades.school_year_id', $schoolYearId))
            ->when($gradeLevelId, fn ($q) => $q->where('grade_levels.id', $gradeLevelId))
            ->when($classId, fn ($q) => $q->where('classes.id', $classId))
            ->selectRaw('
                COUNT(*) as total,
                AVG(grades.grade) as average,
                MAX(grades.grade) as highest,
                MIN(grades.grade) as lowest,
                SUM(CASE WHEN grades.grade >= 75 THEN 1 ELSE 0 END) as passing,
                SUM(CASE WHEN grades.grade < 75 THEN 1 ELSE 0 END) as failing
            ')
            ->first();

        $total = (int) ($summaryQuery->total ?? 0);
        $passingCount = (int) ($summaryQuery->passing ?? 0);
        $passingRate = $total > 0 ? round(($passingCount / $total) * 100, 1) : 0;

        // Apply filter based on type
        if ($filterType === 'passing') {
            $baseQuery->where('grades.grade', '>=', 75);
        } elseif ($filterType === 'highest') {
            $maxGrade = $summaryQuery->highest;
            if ($maxGrade) {
                $baseQuery->where('grades.grade', '=', $maxGrade);
            }
        }

        // For average type, get subject-level aggregation
        if ($filterType === 'average') {
            $subjectStats = Grade::query()
                ->select(
                    'subjects.id as subject_id',
                    'subjects.name as subject_name',
                    DB::raw('COUNT(*) as records'),
                    DB::raw('AVG(grades.grade) as average'),
                    DB::raw('MAX(grades.grade) as highest'),
                    DB::raw('MIN(grades.grade) as lowest'),
                    DB::raw('SUM(CASE WHEN grades.grade >= 75 THEN 1 ELSE 0 END) as passing')
                )
                ->join('subjects', 'grades.subject_id', '=', 'subjects.id')
                ->leftJoin('enrollments', function ($join) {
                    $join->on('enrollments.school_year_id', '=', 'grades.school_year_id')
                        ->whereRaw('(enrollments.student_profile_id = grades.student_profile_id OR enrollments.student_id = grades.student_id)');
                })
                ->leftJoin('classes', 'enrollments.class_id', '=', 'classes.id')
                ->leftJoin('sections', 'classes.section_id', '=', 'sections.id')
                ->leftJoin('grade_levels', 'sections.grade_level_id', '=', 'grade_levels.id')
                ->when($schoolYearId, fn ($q) => $q->where('grades.school_year_id', $schoolYearId))
                ->when($gradeLevelId, fn ($q) => $q->where('grade_levels.id', $gradeLevelId))
                ->when($classId, fn ($q) => $q->where('classes.id', $classId))
                ->groupBy('subjects.id', 'subjects.name')
                ->orderByDesc('average')
                ->get();

            return [
                'subjects' => $subjectStats->map(function ($row) {
                    $passingRate = $row->records > 0 ? round(($row->passing / $row->records) * 100, 1) : 0;

                    return [
                        'subject_id' => $row->subject_id,
                        'subject_name' => $row->subject_name,
                        'records' => (int) $row->records,
                        'average' => round($row->average, 1),
                        'highest' => round($row->highest, 1),
                        'lowest' => round($row->lowest, 1),
                        'passing_rate' => $passingRate,
                    ];
                })->toArray(),
                'total' => $total,
                'average' => round($summaryQuery->average ?? 0, 1),
                'highest' => round($summaryQuery->highest ?? 0, 1),
                'lowest' => round($summaryQuery->lowest ?? 0, 1),
                'passing' => $passingCount,
                'passing_rate' => $passingRate,
                'is_subject_view' => true,
            ];
        }

        $records = $baseQuery
            ->orderBy('grade_levels.level')
            ->orderBy('sections.name')
            ->orderBy('students.last_name')
            ->orderByDesc('grades.grade')
            ->limit(500)
            ->get();

        return [
            'records' => $records->map(function ($row) {
                $status = GradeEvaluation::status($row->grade !== null ? (float) $row->grade : null);
                $statusClass = GradeEvaluation::isPassing($row->grade !== null ? (float) $row->grade : null) ? 'success' : 'danger';

                return [
                    'id' => $row->id,
                    'student_id' => $row->student_id,
                    'lrn' => $row->lrn ?? 'N/A',
                    'full_name' => $row->last_name.', '.$row->first_name,
                    'grade_level' => $row->grade_level_name ?? ('Grade '.($row->grade_level ?? 'N/A')),
                    'section' => $row->section_name ?? 'Unassigned',
                    'subject' => $row->subject_name ?? 'N/A',
                    'quarter' => $row->quarter ?? 'N/A',
                    'grade' => round($row->grade, 1),
                    'status' => $status,
                    'status_class' => $statusClass,
                ];
            })->toArray(),
            'total' => $total,
            'average' => round($summaryQuery->average ?? 0, 1),
            'highest' => round($summaryQuery->highest ?? 0, 1),
            'lowest' => round($summaryQuery->lowest ?? 0, 1),
            'passing' => $passingCount,
            'passing_rate' => $passingRate,
            'filtered_count' => $records->count(),
            'is_subject_view' => false,
        ];
    }

    public function buildGradesAnalyticsPayload(?int $schoolYearId, ?int $gradeLevelId, ?int $classId): array
    {
        $baseQuery = Grade::query()
            ->leftJoin('students', 'grades.student_id', '=', 'students.id')
            ->leftJoin('enrollments', function ($join) use ($schoolYearId) {
                $join->on('enrollments.school_year_id', '=', 'grades.school_year_id')
                    ->whereRaw('(enrollments.student_profile_id = grades.student_profile_id OR enrollments.student_id = grades.student_id)');

                if ($schoolYearId) {
                    $join->where('enrollments.school_year_id', $schoolYearId);
                }
            })
            ->leftJoin('classes', 'enrollments.class_id', '=', 'classes.id')
            ->leftJoin('sections', 'classes.section_id', '=', 'sections.id')
            ->leftJoin('grade_levels', 'sections.grade_level_id', '=', 'grade_levels.id')
            ->leftJoin('subjects', 'grades.subject_id', '=', 'subjects.id')
            ->whereNotNull('grades.grade');

        if ($schoolYearId) {
            $baseQuery->where('grades.school_year_id', $schoolYearId);
        }

        if ($gradeLevelId) {
            $baseQuery->where('grade_levels.id', $gradeLevelId);
        }

        if ($classId) {
            $baseQuery->where('classes.id', $classId);
        }

        $aggregates = (clone $baseQuery)
            ->selectRaw('COUNT(*) as total_records')
            ->selectRaw('AVG(grades.grade) as avg_grade')
            ->selectRaw('MAX(grades.grade) as max_grade')
            ->selectRaw('MIN(grades.grade) as min_grade')
            ->first();

        $passingCount = (clone $baseQuery)
            ->where('grades.grade', '>=', 75)
            ->count();

        $totalRecords = (int) ($aggregates->total_records ?? 0);

        $summary = [
            'average' => $totalRecords > 0 ? round((float) ($aggregates->avg_grade ?? 0), 1) : 0,
            'highest' => $totalRecords > 0 ? round((float) ($aggregates->max_grade ?? 0), 1) : 0,
            'lowest' => $totalRecords > 0 ? round((float) ($aggregates->min_grade ?? 0), 1) : 0,
            'records' => $totalRecords,
            'passing_rate' => $totalRecords > 0 ? round(($passingCount / $totalRecords) * 100, 1) : 0,
        ];

        $distributionRow = (clone $baseQuery)
            ->selectRaw('SUM(CASE WHEN grades.grade >= 90 THEN 1 ELSE 0 END) as g90')
            ->selectRaw('SUM(CASE WHEN grades.grade >= 85 AND grades.grade < 90 THEN 1 ELSE 0 END) as g85')
            ->selectRaw('SUM(CASE WHEN grades.grade >= 75 AND grades.grade < 85 THEN 1 ELSE 0 END) as g75')
            ->selectRaw('SUM(CASE WHEN grades.grade >= 70 AND grades.grade < 75 THEN 1 ELSE 0 END) as g70')
            ->selectRaw('SUM(CASE WHEN grades.grade < 70 THEN 1 ELSE 0 END) as gBelow70')
            ->first();

        $gradeDistribution = collect([
            ['label' => '90-100', 'key' => 'g90'],
            ['label' => '85-89', 'key' => 'g85'],
            ['label' => '75-84', 'key' => 'g75'],
            ['label' => '70-74', 'key' => 'g70'],
            ['label' => 'Below 70', 'key' => 'gBelow70'],
        ])->map(function ($bucket) use ($distributionRow, $totalRecords) {
            $total = (int) ($distributionRow->{$bucket['key']} ?? 0);

            return [
                'label' => $bucket['label'],
                'total' => $total,
                'percentage' => $totalRecords > 0 ? round(($total / $totalRecords) * 100, 1) : 0,
            ];
        })->toArray();

        $quarterOrder = Quarters::labels();
        $quarterOrderSql = collect($quarterOrder)
            ->map(fn (string $label) => "'".$label."'")
            ->implode(',');
        $quarterTrendRows = (clone $baseQuery)
            ->select('grades.quarter')
            ->selectRaw('AVG(grades.grade) as avg_grade')
            ->groupBy('grades.quarter')
            ->orderByRaw("FIELD(grades.quarter, {$quarterOrderSql})")
            ->get();

        $quarterTrend = [
            'labels' => $quarterTrendRows->map(fn ($row) => $row->quarter ?? 'N/A')->toArray(),
            'averages' => $quarterTrendRows->map(fn ($row) => round((float) ($row->avg_grade ?? 0), 1))->toArray(),
        ];

        $subjectLeaderboard = (clone $baseQuery)
            ->select('subjects.id as subject_id', 'subjects.name as subject_name')
            ->selectRaw('AVG(grades.grade) as avg_grade')
            ->whereNotNull('subjects.id')
            ->groupBy('subjects.id', 'subjects.name')
            ->orderByDesc('avg_grade')
            ->limit(6)
            ->get()
            ->map(function ($row) {
                return [
                    'subject_id' => (int) $row->subject_id,
                    'label' => $row->subject_name ?? 'Subject',
                    'average' => round((float) ($row->avg_grade ?? 0), 1),
                ];
            })->toArray();

        $studentLeaderboard = (clone $baseQuery)
            ->select('students.id as student_id', 'students.first_name', 'students.last_name')
            ->selectRaw('AVG(grades.grade) as avg_grade')
            ->whereNotNull('students.id')
            ->groupBy('students.id', 'students.first_name', 'students.last_name')
            ->orderByDesc('avg_grade')
            ->limit(6)
            ->get()
            ->map(function ($row) {
                $name = trim(($row->first_name ?? '').' '.($row->last_name ?? ''));

                return [
                    'student_id' => (int) $row->student_id,
                    'label' => $name !== '' ? $name : 'Student',
                    'average' => round((float) ($row->avg_grade ?? 0), 1),
                ];
            })->toArray();

        $classLeaderboard = (clone $baseQuery)
            ->select('classes.id as class_id', 'sections.name as section_name', 'grade_levels.name as grade_label')
            ->selectRaw('AVG(grades.grade) as avg_grade')
            ->whereNotNull('classes.id')
            ->groupBy('classes.id', 'sections.name', 'grade_levels.name')
            ->orderByDesc('avg_grade')
            ->limit(6)
            ->get()
            ->map(function ($row) {
                $labelPieces = array_filter([
                    $row->section_name,
                    $row->grade_label,
                ]);

                return [
                    'class_id' => (int) $row->class_id,
                    'label' => implode(' • ', $labelPieces) ?: 'Class',
                    'average' => round((float) ($row->avg_grade ?? 0), 1),
                ];
            })->toArray();

        $gradeLevelBreakdown = (clone $baseQuery)
            ->select('grade_levels.id as grade_level_id', 'grade_levels.name as grade_name', 'grade_levels.level as grade_value')
            ->selectRaw('AVG(grades.grade) as avg_grade')
            ->selectRaw('COUNT(*) as total_records')
            ->whereNotNull('grade_levels.id')
            ->groupBy('grade_levels.id', 'grade_levels.name', 'grade_levels.level')
            ->orderBy('grade_levels.level')
            ->get()
            ->map(function ($row) {
                $label = $row->grade_name ?: ($row->grade_value ? 'Grade '.$row->grade_value : 'Grade Level');

                return [
                    'grade_level_id' => (int) $row->grade_level_id,
                    'label' => $label,
                    'average' => round((float) ($row->avg_grade ?? 0), 1),
                    'records' => (int) ($row->total_records ?? 0),
                ];
            })->values()->toArray();

        return [
            'summary' => $summary,
            'gradeDistribution' => $gradeDistribution,
            'quarterTrend' => $quarterTrend,
            'subjectLeaderboard' => $subjectLeaderboard,
            'studentLeaderboard' => $studentLeaderboard,
            'classLeaderboard' => $classLeaderboard,
            'gradeLevelBreakdown' => $gradeLevelBreakdown,
        ];
    }
}
