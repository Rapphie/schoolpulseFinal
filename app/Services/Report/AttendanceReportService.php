<?php

namespace App\Services\Report;

use App\Models\Attendance;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Attendance-family payloads for the admin report pages.
 */
class AttendanceReportService
{
    /**
     * Get attendance records for the detail view.
     */
    public function getAttendanceRecordsData(?int $schoolYearId, ?int $gradeLevelId, ?int $classId, ?string $statusFilter): array
    {
        $query = Attendance::query()
            ->select(
                'attendances.id',
                'attendances.date',
                'attendances.status',
                'attendances.time_in',
                'attendances.quarter',
                'attendances.student_id',
                'students.lrn',
                'students.first_name',
                'students.last_name',
                'sections.name as section_name',
                'grade_levels.name as grade_name',
                'grade_levels.level as grade_level',
                'subjects.name as subject_name'
            )
            ->join('students', 'attendances.student_id', '=', 'students.id')
            ->leftJoin('classes', 'attendances.class_id', '=', 'classes.id')
            ->leftJoin('sections', 'classes.section_id', '=', 'sections.id')
            ->leftJoin('grade_levels', 'sections.grade_level_id', '=', 'grade_levels.id')
            ->leftJoin('subjects', 'attendances.subject_id', '=', 'subjects.id')
            ->when($schoolYearId, function ($query) use ($schoolYearId) {
                $query->where('attendances.school_year_id', $schoolYearId);
            })
            ->when($gradeLevelId, function ($query) use ($gradeLevelId) {
                $query->where('grade_levels.id', $gradeLevelId);
            })
            ->when($classId, function ($query) use ($classId) {
                $query->where('attendances.class_id', $classId);
            })
            ->when($statusFilter, function ($query) use ($statusFilter) {
                $query->where('attendances.status', $statusFilter);
            })
            ->orderByDesc('attendances.date')
            ->orderBy('grade_levels.level')
            ->orderBy('sections.name')
            ->orderBy('students.last_name')
            ->limit(500)
            ->get();

        $statusCounts = Attendance::query()
            ->leftJoin('classes', 'attendances.class_id', '=', 'classes.id')
            ->leftJoin('sections', 'classes.section_id', '=', 'sections.id')
            ->leftJoin('grade_levels', 'sections.grade_level_id', '=', 'grade_levels.id')
            ->when($schoolYearId, fn ($q) => $q->where('attendances.school_year_id', $schoolYearId))
            ->when($gradeLevelId, fn ($q) => $q->where('grade_levels.id', $gradeLevelId))
            ->when($classId, fn ($q) => $q->where('attendances.class_id', $classId))
            ->selectRaw("
                COUNT(*) as total,
                SUM(CASE WHEN attendances.status = 'present' THEN 1 ELSE 0 END) as present,
                SUM(CASE WHEN attendances.status = 'absent' THEN 1 ELSE 0 END) as absent,
                SUM(CASE WHEN attendances.status = 'late' THEN 1 ELSE 0 END) as late
            ")
            ->first();

        return [
            'records' => $query->map(function ($row) {
                return [
                    'id' => $row->id,
                    'student_id' => $row->student_id,
                    'lrn' => $row->lrn ?? 'N/A',
                    'full_name' => $row->last_name.', '.$row->first_name,
                    'grade' => $row->grade_name ?? ('Grade '.($row->grade_level ?? 'N/A')),
                    'section' => $row->section_name ?? 'Unassigned',
                    'subject' => $row->subject_name ?? 'N/A',
                    'date' => $row->date ? Carbon::parse($row->date)->format('M d, Y') : 'N/A',
                    'status' => ucfirst($row->status ?? 'N/A'),
                    'status_raw' => $row->status,
                    'time_in' => $row->time_in ? Carbon::parse($row->time_in)->format('g:i A') : 'N/A',
                    'quarter' => $row->quarter ?? 'N/A',
                ];
            })->toArray(),
            'total' => (int) ($statusCounts->total ?? 0),
            'present' => (int) ($statusCounts->present ?? 0),
            'absent' => (int) ($statusCounts->absent ?? 0),
            'late' => (int) ($statusCounts->late ?? 0),
            'filtered_count' => $query->count(),
        ];
    }

    public function buildAttendanceAnalyticsPayload(?int $schoolYearId, ?int $gradeLevelId, ?int $classId): array
    {
        $baseQuery = Attendance::query()
            ->leftJoin('classes', 'attendances.class_id', '=', 'classes.id')
            ->leftJoin('sections', 'classes.section_id', '=', 'sections.id')
            ->leftJoin('grade_levels', 'sections.grade_level_id', '=', 'grade_levels.id');

        if ($schoolYearId) {
            $baseQuery->where('attendances.school_year_id', $schoolYearId);
        }

        if ($gradeLevelId) {
            $baseQuery->where('grade_levels.id', $gradeLevelId);
        }

        if ($classId) {
            $baseQuery->where('classes.id', $classId);
        }

        $statusCounts = (clone $baseQuery)
            ->select('attendances.status as status_label', DB::raw('COUNT(*) as total'))
            ->groupBy('attendances.status')
            ->pluck('total', 'status_label');

        $statusCounts = collect($statusCounts)->mapWithKeys(function ($total, $status) {
            $key = $status ? strtolower($status) : 'unknown';

            return [$key => (int) $total];
        });

        $totalRecords = (int) $statusCounts->sum();
        $presentCount = $statusCounts->get('present', 0);
        $absentCount = $statusCounts->get('absent', 0);
        $lateCount = $statusCounts->get('late', 0);

        $attendanceRate = $totalRecords > 0 ? round(($presentCount / $totalRecords) * 100, 1) : 0;
        $absenceRate = $totalRecords > 0 ? round(($absentCount / $totalRecords) * 100, 1) : 0;
        $lateRate = $totalRecords > 0 ? round(($lateCount / $totalRecords) * 100, 1) : 0;

        $statusDistribution = $statusCounts->map(function ($total, $status) use ($totalRecords) {
            return [
                'status' => $status,
                'label' => ucfirst(str_replace('_', ' ', $status)),
                'total' => (int) $total,
                'percentage' => $totalRecords > 0 ? round(($total / $totalRecords) * 100, 1) : 0,
            ];
        })->values()->toArray();

        $monthlyRows = (clone $baseQuery)
            ->select(
                DB::raw("DATE_FORMAT(COALESCE(attendances.date, attendances.created_at), '%Y-%m') as ym"),
                DB::raw("SUM(CASE WHEN attendances.status = 'present' THEN 1 ELSE 0 END) as present_total"),
                DB::raw("SUM(CASE WHEN attendances.status = 'absent' THEN 1 ELSE 0 END) as absent_total"),
                DB::raw("SUM(CASE WHEN attendances.status = 'late' THEN 1 ELSE 0 END) as late_total"),
                DB::raw('COUNT(*) as total_records')
            )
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
            'present' => $monthlyRows->map(fn ($row) => (int) $row->present_total)->toArray(),
            'absent' => $monthlyRows->map(fn ($row) => (int) $row->absent_total)->toArray(),
            'late' => $monthlyRows->map(fn ($row) => (int) $row->late_total)->toArray(),
        ];

        $recentStartDate = Carbon::now()->subDays(13)->toDateString();

        $recentRows = (clone $baseQuery)
            ->select(
                DB::raw('DATE(COALESCE(attendances.date, attendances.created_at)) as day'),
                DB::raw("SUM(CASE WHEN attendances.status = 'present' THEN 1 ELSE 0 END) as present_total"),
                DB::raw("SUM(CASE WHEN attendances.status = 'absent' THEN 1 ELSE 0 END) as absent_total"),
                DB::raw('COUNT(*) as total_records')
            )
            ->whereRaw('DATE(COALESCE(attendances.date, attendances.created_at)) >= ?', [$recentStartDate])
            ->groupBy('day')
            ->orderBy('day')
            ->get();

        $dailySparkline = [
            'labels' => $recentRows->map(function ($row) {
                if (! $row->day) {
                    return 'N/A';
                }

                try {
                    return Carbon::parse($row->day)->format('M d');
                } catch (\Exception $e) {
                    return $row->day;
                }
            })->toArray(),
            'present' => $recentRows->map(fn ($row) => (int) $row->present_total)->toArray(),
            'absent' => $recentRows->map(fn ($row) => (int) $row->absent_total)->toArray(),
            'attendance_rate' => $recentRows->map(function ($row) {
                return $row->total_records > 0
                    ? round(($row->present_total / $row->total_records) * 100, 1)
                    : 0;
            })->toArray(),
        ];

        $classLeaderboard = (clone $baseQuery)
            ->select(
                'classes.id as class_id',
                'sections.name as section_name',
                'grade_levels.name as grade_label',
                DB::raw("SUM(CASE WHEN attendances.status = 'present' THEN 1 ELSE 0 END) as present_total"),
                DB::raw("SUM(CASE WHEN attendances.status = 'absent' THEN 1 ELSE 0 END) as absent_total"),
                DB::raw('COUNT(*) as total_records')
            )
            ->whereNotNull('classes.id')
            ->groupBy('classes.id', 'sections.name', 'grade_levels.name')
            ->havingRaw('COUNT(*) > 0')
            ->orderByDesc(DB::raw("SUM(CASE WHEN attendances.status = 'present' THEN 1 ELSE 0 END) / NULLIF(COUNT(*), 0)"))
            ->limit(6)
            ->get()
            ->map(function ($row) {
                $rate = $row->total_records > 0 ? round(($row->present_total / $row->total_records) * 100, 1) : 0;
                $labelPieces = array_filter([
                    $row->section_name,
                    $row->grade_label,
                ]);

                return [
                    'class_id' => (int) $row->class_id,
                    'label' => implode(' • ', $labelPieces) ?: 'Class',
                    'attendance_rate' => $rate,
                    'present' => (int) $row->present_total,
                    'absent' => (int) $row->absent_total,
                    'total' => (int) $row->total_records,
                ];
            })
            ->values()
            ->toArray();

        $todayDate = Carbon::now()->toDateString();
        $todaySnapshotRow = (clone $baseQuery)
            ->select(
                DB::raw("SUM(CASE WHEN attendances.status = 'present' THEN 1 ELSE 0 END) as present_total"),
                DB::raw("SUM(CASE WHEN attendances.status = 'absent' THEN 1 ELSE 0 END) as absent_total"),
                DB::raw("SUM(CASE WHEN attendances.status = 'late' THEN 1 ELSE 0 END) as late_total"),
                DB::raw('COUNT(*) as total_records')
            )
            ->whereRaw('DATE(COALESCE(attendances.date, attendances.created_at)) = ?', [$todayDate])
            ->first();

        $todaySnapshot = [
            'date' => Carbon::now()->format('M d, Y'),
            'present' => (int) ($todaySnapshotRow->present_total ?? 0),
            'absent' => (int) ($todaySnapshotRow->absent_total ?? 0),
            'late' => (int) ($todaySnapshotRow->late_total ?? 0),
            'total' => (int) ($todaySnapshotRow->total_records ?? 0),
        ];

        return [
            'attendanceSummary' => [
                'total_records' => $totalRecords,
                'present' => $presentCount,
                'absent' => $absentCount,
                'late' => $lateCount,
                'present_rate' => $attendanceRate,
                'absence_rate' => $absenceRate,
                'late_rate' => $lateRate,
            ],
            'statusDistribution' => $statusDistribution,
            'monthlyTrend' => $monthlyTrend,
            'dailySparkline' => $dailySparkline,
            'classLeaderboard' => $classLeaderboard,
            'todaySnapshot' => $todaySnapshot,
        ];
    }
}
