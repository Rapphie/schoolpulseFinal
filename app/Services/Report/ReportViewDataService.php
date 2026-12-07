<?php

namespace App\Services\Report;

/**
 * Builds the view data for the admin report pages:
 * resources/views/admin/reports/attendance.blade.php,
 * resources/views/admin/reports/grades.blade.php and
 * resources/views/admin/reports/cumulative.blade.php.
 *
 * The templates used to normalise the analytics payloads and assemble the
 * JSON page-data islands inside their @php blocks. That work now runs here,
 * so the views only render the values they are given.
 */
class ReportViewDataService
{
    /**
     * View data for the attendance analytics page.
     *
     * @param  array<string, mixed>  $analyticsPayload  Output of buildAttendanceAnalyticsPayload().
     * @param  array<string, array<int, array{id: int|string, label: string}>>  $classOptionsMap
     * @return array<string, mixed>
     */
    public function attendanceViewData(array $analyticsPayload, array $classOptionsMap): array
    {
        $summary = array_merge(
            [
                'total_records' => 0,
                'present' => 0,
                'absent' => 0,
                'late' => 0,
                'present_rate' => 0,
                'absence_rate' => 0,
                'late_rate' => 0,
            ],
            $analyticsPayload['attendanceSummary'] ?? [],
        );

        $todaySnapshotData = array_merge(
            [
                'date' => now()->format('M d, Y'),
                'present' => 0,
                'absent' => 0,
                'late' => 0,
                'total' => 0,
            ],
            $analyticsPayload['todaySnapshot'] ?? [],
        );

        $statusDistributionData = $analyticsPayload['statusDistribution'] ?? [];
        $monthlyTrendData = array_merge(
            [
                'labels' => [],
                'present' => [],
                'absent' => [],
                'late' => [],
            ],
            $analyticsPayload['monthlyTrend'] ?? [],
        );

        $dailySparklineData = array_merge(
            [
                'labels' => [],
                'present' => [],
                'absent' => [],
                'attendance_rate' => [],
            ],
            $analyticsPayload['dailySparkline'] ?? [],
        );

        $classLeaderboardData = $analyticsPayload['classLeaderboard'] ?? [];
        $classOptionsMapData = $classOptionsMap;

        return [
            'summary' => $summary,
            'todaySnapshotData' => $todaySnapshotData,
            'statusDistributionData' => $statusDistributionData,
            'monthlyTrendData' => $monthlyTrendData,
            'dailySparklineData' => $dailySparklineData,
            'classLeaderboardData' => $classLeaderboardData,
            'classOptionsMapData' => $classOptionsMapData,
            'pageData' => [
                'analyticsUrl' => route('admin.reports.attendance'),
                'initialState' => [
                    'summary' => $summary,
                    'statusDistribution' => $statusDistributionData,
                    'monthlyTrend' => $monthlyTrendData,
                    'dailySparkline' => $dailySparklineData,
                    'classLeaderboard' => $classLeaderboardData,
                    'todaySnapshot' => $todaySnapshotData,
                    'classOptionsMap' => $classOptionsMapData,
                ],
                'detailBaseUrl' => route('admin.reports.attendance.detail', ['type' => '__TYPE__']),
                'exportBaseUrl' => route('admin.reports.export.attendance'),
            ],
        ];
    }

    /**
     * View data for the grades analytics page.
     *
     * @param  array<string, mixed>  $analyticsPayload  Output of buildGradesAnalyticsPayload().
     * @param  array<string, array<int, array{id: int|string, label: string}>>  $classOptionsMap
     * @return array<string, mixed>
     */
    public function gradesViewData(array $analyticsPayload, array $classOptionsMap): array
    {
        $summaryData = array_merge(
            [
                'average' => 0,
                'passing_rate' => 0,
                'highest' => 0,
                'lowest' => 0,
                'records' => 0,
            ],
            $analyticsPayload['summary'] ?? [],
        );

        $gradeDistributionData = $analyticsPayload['gradeDistribution'] ?? [];
        $quarterTrendData = array_merge(
            [
                'labels' => [],
                'averages' => [],
            ],
            $analyticsPayload['quarterTrend'] ?? [],
        );

        $gradeLevelBreakdownData = $analyticsPayload['gradeLevelBreakdown'] ?? [];
        $subjectLeaderboardData = $analyticsPayload['subjectLeaderboard'] ?? [];
        $studentLeaderboardData = $analyticsPayload['studentLeaderboard'] ?? [];
        $classLeaderboardData = $analyticsPayload['classLeaderboard'] ?? [];
        $classOptionsMapData = $classOptionsMap;

        return [
            'summaryData' => $summaryData,
            'gradeDistributionData' => $gradeDistributionData,
            'quarterTrendData' => $quarterTrendData,
            'gradeLevelBreakdownData' => $gradeLevelBreakdownData,
            'subjectLeaderboardData' => $subjectLeaderboardData,
            'studentLeaderboardData' => $studentLeaderboardData,
            'classLeaderboardData' => $classLeaderboardData,
            'classOptionsMapData' => $classOptionsMapData,
            'pageData' => [
                'analyticsUrl' => route('admin.reports.grades'),
                'initialState' => [
                    'summary' => $summaryData,
                    'gradeDistribution' => $gradeDistributionData,
                    'quarterTrend' => $quarterTrendData,
                    'gradeLevelBreakdown' => $gradeLevelBreakdownData,
                    'subjectLeaderboard' => $subjectLeaderboardData,
                    'studentLeaderboard' => $studentLeaderboardData,
                    'classLeaderboard' => $classLeaderboardData,
                    'classOptionsMap' => $classOptionsMapData,
                ],
                'detailBaseUrl' => route('admin.reports.grades.detail', ['type' => '__TYPE__']),
                'exportBaseUrl' => route('admin.reports.export.grades'),
            ],
        ];
    }

    /**
     * View data for the cumulative analytics page.
     *
     * @param  array<string, mixed>  $analyticsPayload  Output of buildCumulativeAnalyticsPayload().
     * @param  array<string, array<int, array{id: int|string, label: string}>>  $classOptionsMap
     * @return array<string, mixed>
     */
    public function cumulativeViewData(array $analyticsPayload, array $classOptionsMap, ?int $selectedGradeLevelId): array
    {
        $summaryCardsData = array_merge(
            [
                'students' => ['label' => 'Enrolled Students', 'value' => 0, 'suffix' => '', 'precision' => 0],
                'classes' => ['label' => 'Active Classes', 'value' => 0, 'suffix' => '', 'precision' => 0],
                'attendance_rate' => ['label' => 'Attendance Rate', 'value' => 0, 'suffix' => '%', 'precision' => 1],
                'average_grade' => ['label' => 'Average Grade', 'value' => 0, 'suffix' => '', 'precision' => 1],
            ],
            $analyticsPayload['summaryCards'] ?? [],
        );

        $enrollmentSnapshotData = $analyticsPayload['enrollmentSnapshot'] ?? [];
        $enrollmentTotals = array_merge(
            [
                'students' => 0,
                'unique_students' => 0,
                'classes' => 0,
                'average_per_class' => 0,
            ],
            $enrollmentSnapshotData['totals'] ?? [],
        );
        $enrollmentGradeBreakdown = $enrollmentSnapshotData['gradeBreakdown'] ?? [];
        $enrollmentClassDistribution = $enrollmentSnapshotData['classDistribution'] ?? [];
        $enrollmentGenderBreakdown = $enrollmentSnapshotData['genderBreakdown'] ?? [];
        $enrollmentTrendData = array_merge(
            [
                'labels' => [],
                'totals' => [],
            ],
            $enrollmentSnapshotData['monthlyTrend'] ?? [],
        );

        $attendanceTrendData = array_merge(
            [
                'labels' => [],
                'present' => [],
                'absent' => [],
                'late' => [],
            ],
            $analyticsPayload['attendanceTrend'] ?? [],
        );

        $gradeDistributionData = $analyticsPayload['gradeDistribution'] ?? [];
        $gradeLevelBreakdownData = $analyticsPayload['gradeLevelBreakdown'] ?? [];
        $classLeaderboardData = $analyticsPayload['classLeaderboard'] ?? [];
        $attendanceSummaryData = array_merge(
            [
                'present_rate' => 0,
                'present' => 0,
                'absent' => 0,
                'late' => 0,
            ],
            $analyticsPayload['attendanceSummary'] ?? [],
        );
        $gradesSummaryData = array_merge(
            [
                'average' => 0,
                'highest' => 0,
                'lowest' => 0,
                'passing_rate' => 0,
            ],
            $analyticsPayload['gradesSummary'] ?? [],
        );
        $classOptionsMapData = $classOptionsMap;

        $summaryCardStyles = [
            'students' => 'border-left-primary',
            'classes' => 'border-left-secondary',
            'attendance_rate' => 'border-left-success',
            'average_grade' => 'border-left-warning',
        ];

        $cardLinks = [
            'students' => [
                'route' => 'admin.reports.enrollees.detail',
                'type' => 'students',
                'color' => 'primary',
                'linkText' => 'View Students →',
            ],
            'classes' => [
                'route' => 'admin.reports.enrollees.detail',
                'type' => 'sections',
                'color' => 'secondary',
                'linkText' => 'View Classes →',
            ],
            'attendance_rate' => [
                'route' => 'admin.reports.attendance.detail',
                'type' => 'present',
                'color' => 'success',
                'linkText' => 'View Attendance →',
            ],
            'average_grade' => [
                'route' => 'admin.reports.grades.detail',
                'type' => 'average',
                'color' => 'warning',
                'linkText' => 'View Grades →',
            ],
        ];

        $initialClassOptions = [];

        if ($selectedGradeLevelId) {
            $gradeKey = (string) $selectedGradeLevelId;
            $initialClassOptions = $classOptionsMapData[$gradeKey] ?? [];
        }

        return [
            'summaryCardsData' => $summaryCardsData,
            'enrollmentTotals' => $enrollmentTotals,
            'enrollmentGradeBreakdown' => $enrollmentGradeBreakdown,
            'enrollmentClassDistribution' => $enrollmentClassDistribution,
            'enrollmentGenderBreakdown' => $enrollmentGenderBreakdown,
            'enrollmentTrendData' => $enrollmentTrendData,
            'attendanceTrendData' => $attendanceTrendData,
            'gradeDistributionData' => $gradeDistributionData,
            'gradeLevelBreakdownData' => $gradeLevelBreakdownData,
            'classLeaderboardData' => $classLeaderboardData,
            'attendanceSummaryData' => $attendanceSummaryData,
            'gradesSummaryData' => $gradesSummaryData,
            'classOptionsMapData' => $classOptionsMapData,
            'summaryCardStyles' => $summaryCardStyles,
            'cardLinks' => $cardLinks,
            'initialClassOptions' => $initialClassOptions,
            'cumulativePageData' => [
                'analyticsUrl' => route('admin.reports.cumulative'),
                'initialState' => [
                    'summaryCards' => $summaryCardsData,
                    'enrollmentSnapshot' => [
                        'totals' => $enrollmentTotals,
                        'gradeBreakdown' => $enrollmentGradeBreakdown,
                        'classDistribution' => $enrollmentClassDistribution,
                        'genderBreakdown' => $enrollmentGenderBreakdown,
                        'monthlyTrend' => $enrollmentTrendData,
                    ],
                    'attendanceTrend' => $attendanceTrendData,
                    'gradeDistribution' => $gradeDistributionData,
                    'gradeLevelBreakdown' => $gradeLevelBreakdownData,
                    'classLeaderboard' => $classLeaderboardData,
                    'attendanceSummary' => $attendanceSummaryData,
                    'gradesSummary' => $gradesSummaryData,
                    'classOptionsMap' => $classOptionsMapData,
                ],
                'cardRoutes' => [
                    'students' => route('admin.reports.enrollees.detail', ['type' => 'students']),
                    'classes' => route('admin.reports.enrollees.detail', ['type' => 'sections']),
                    'attendance_rate' => route('admin.reports.attendance.detail', ['type' => 'present']),
                    'average_grade' => route('admin.reports.grades.detail', ['type' => 'average']),
                ],
                'exportBaseUrl' => route('admin.reports.export.cumulative'),
            ],
        ];
    }
}
