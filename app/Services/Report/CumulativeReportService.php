<?php

namespace App\Services\Report;

/**
 * Cumulative (school-year rollup) payload, composed from the enrollment,
 * attendance and grade report services.
 */
class CumulativeReportService
{
    public function __construct(
        private readonly GradesReportService $grades,
        private readonly AttendanceReportService $attendance,
        private readonly EnrollmentReportService $enrollment,
    ) {}

    public function buildCumulativeAnalyticsPayload(?int $schoolYearId, ?int $gradeLevelId, ?int $classId): array
    {
        $enrollmentSnapshot = $this->enrollment->buildEnrollmentSnapshot($schoolYearId, $gradeLevelId, $classId);
        $attendancePayload = $this->attendance->buildAttendanceAnalyticsPayload($schoolYearId, $gradeLevelId, $classId);
        $gradesPayload = $this->grades->buildGradesAnalyticsPayload($schoolYearId, $gradeLevelId, $classId);

        $attendanceSummary = $attendancePayload['attendanceSummary'] ?? [
            'present_rate' => 0,
            'total_records' => 0,
            'present' => 0,
            'absent' => 0,
            'late' => 0,
            'absence_rate' => 0,
            'late_rate' => 0,
        ];

        $gradesSummary = $gradesPayload['summary'] ?? [
            'average' => 0,
            'highest' => 0,
            'lowest' => 0,
            'records' => 0,
            'passing_rate' => 0,
        ];

        $summaryCards = [
            'students' => [
                'label' => 'Enrolled Students',
                'value' => $enrollmentSnapshot['totals']['students'] ?? 0,
                'suffix' => '',
                'precision' => 0,
            ],
            'classes' => [
                'label' => 'Active Classes',
                'value' => $enrollmentSnapshot['totals']['classes'] ?? 0,
                'suffix' => '',
                'precision' => 0,
            ],
            'attendance_rate' => [
                'label' => 'Attendance Rate',
                'value' => $attendanceSummary['present_rate'] ?? 0,
                'suffix' => '%',
                'precision' => 1,
            ],
            'average_grade' => [
                'label' => 'Average Grade',
                'value' => $gradesSummary['average'] ?? 0,
                'suffix' => '',
                'precision' => 1,
            ],
        ];

        return [
            'summaryCards' => $summaryCards,
            'enrollmentSnapshot' => $enrollmentSnapshot,
            'attendanceTrend' => $attendancePayload['monthlyTrend'] ?? [
                'labels' => [],
                'present' => [],
                'absent' => [],
                'late' => [],
            ],
            'attendanceSummary' => $attendanceSummary,
            'gradesSummary' => $gradesSummary,
            'gradeDistribution' => $gradesPayload['gradeDistribution'] ?? [],
            'gradeLevelBreakdown' => $gradesPayload['gradeLevelBreakdown'] ?? [],
            'classLeaderboard' => $attendancePayload['classLeaderboard'] ?? [],
        ];
    }
}
