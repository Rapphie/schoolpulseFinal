<?php

namespace App\Services\Attendance;

use App\Models\SchoolYear;
use App\Models\SchoolYearMonthDay;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReportCardAttendanceService
{
    /**
     * Aggregate one student's attendance into per-month present/absent day
     * counts on the database side.
     *
     * Report-card pages previously hydrated every attendance row for the
     * student-year and counted the statuses in PHP; this returns the same
     * shape from two SUM() aggregates per month instead.
     *
     * @return Collection<int, object{present_days: int, absent_days: int}>
     */
    public static function monthlyAttendanceCounts(int $studentId, int $schoolYearId): Collection
    {
        return DB::table('attendances')
            ->selectRaw('MONTH(date) as month_number')
            ->selectRaw("SUM(CASE WHEN status IN ('present', 'late', 'excused') THEN 1 ELSE 0 END) as present_days")
            ->selectRaw("SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_days")
            ->where('student_id', $studentId)
            ->where('school_year_id', $schoolYearId)
            ->whereNotNull('date')
            ->groupBy('month_number')
            ->get()
            ->mapWithKeys(function (object $row): array {
                return [
                    (int) $row->month_number => (object) [
                        'present_days' => (int) $row->present_days,
                        'absent_days' => (int) $row->absent_days,
                    ],
                ];
            });
    }

    /**
     * @return array<int, string>
     */
    public static function reportCardMonthMapping(): array
    {
        return [
            6 => 'jun',
            7 => 'jul',
            8 => 'aug',
            9 => 'sep',
            10 => 'oct',
            11 => 'nov',
            12 => 'dec',
            1 => 'jan',
            2 => 'feb',
            3 => 'mar',
            4 => 'apr',
        ];
    }

    /**
     * @param  Collection<int, object>  $attendanceByMonth
     * @return array<string, array<string, array<string, int>>|int>
     */
    public static function summarizeAttendanceByReportCardMonth(Collection $attendanceByMonth, SchoolYear $schoolYear): array
    {
        $monthMapping = self::reportCardMonthMapping();
        $monthNumbers = array_keys($monthMapping);

        $configuredMonthDays = $schoolYear->monthDays()
            ->whereIn('month', $monthNumbers)
            ->get()
            ->keyBy('month');

        $attendanceData = [];
        $totalSchoolDays = 0;
        $totalDaysPresent = 0;
        $totalDaysAbsent = 0;

        foreach ($monthMapping as $monthNumber => $monthAbbr) {
            $schoolDays = $configuredMonthDays->has($monthNumber)
                ? (int) $configuredMonthDays->get($monthNumber)->school_days
                : (SchoolYearMonthDay::defaultSchoolDaysForMonth($monthNumber) ?? 0);

            $monthlyData = $attendanceByMonth->get($monthNumber);
            $presentDays = $monthlyData ? min((int) $monthlyData->present_days, $schoolDays) : 0;
            $absentDays = $monthlyData ? min((int) $monthlyData->absent_days, max(0, $schoolDays - $presentDays)) : 0;

            $attendanceData[$monthAbbr] = [
                'school_days' => $schoolDays,
                'present' => $presentDays,
                'absent' => $absentDays,
            ];

            $totalSchoolDays += $schoolDays;
            $totalDaysPresent += $presentDays;
            $totalDaysAbsent += $absentDays;
        }

        return [
            'attendanceData' => $attendanceData,
            'totalSchoolDays' => $totalSchoolDays,
            'totalDaysPresent' => $totalDaysPresent,
            'totalDaysAbsent' => $totalDaysAbsent,
        ];
    }
}
