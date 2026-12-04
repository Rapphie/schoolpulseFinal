<?php

namespace App\Exports;

use App\Models\Attendance;
use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Attendance export.
 *
 * Uses FromQuery + chunked reading so large attendance tables are never
 * hydrated in one go, and selects only the columns the sheet needs instead
 * of `attendances.*` plus eager-loaded models.
 */
class AttendanceExport implements FromQuery, ShouldAutoSize, WithChunkReading, WithHeadings, WithMapping, WithStyles
{
    private ?int $schoolYearId;

    private ?int $gradeLevelId;

    private ?int $classId;

    private ?string $status;

    public function __construct(?int $schoolYearId = null, ?int $gradeLevelId = null, ?int $classId = null, ?string $status = null)
    {
        $this->schoolYearId = $schoolYearId;
        $this->gradeLevelId = $gradeLevelId;
        $this->classId = $classId;
        $this->status = $status;
    }

    public function query()
    {
        return Attendance::query()
            ->join('students', 'attendances.student_id', '=', 'students.id')
            ->leftJoin('subjects', 'attendances.subject_id', '=', 'subjects.id')
            ->leftJoin('teachers', 'attendances.teacher_id', '=', 'teachers.id')
            ->leftJoin('users', 'teachers.user_id', '=', 'users.id')
            ->leftJoin('classes', 'attendances.class_id', '=', 'classes.id')
            ->leftJoin('sections', 'classes.section_id', '=', 'sections.id')
            ->leftJoin('grade_levels', 'sections.grade_level_id', '=', 'grade_levels.id')
            ->select([
                'attendances.date',
                'attendances.status',
                'attendances.time_in',
                'attendances.quarter',
                'students.lrn',
                'students.first_name',
                'students.last_name',
                'subjects.name as subject_name',
                'sections.name as section_name',
                'grade_levels.name as grade_name',
                'grade_levels.level as grade_level',
                'users.first_name as teacher_first_name',
                'users.last_name as teacher_last_name',
            ])
            ->when($this->schoolYearId, function ($query) {
                $query->where('attendances.school_year_id', $this->schoolYearId);
            })
            ->when($this->gradeLevelId, function ($query) {
                $query->where('grade_levels.id', $this->gradeLevelId);
            })
            ->when($this->classId, function ($query) {
                $query->where('attendances.class_id', $this->classId);
            })
            ->when($this->status, function ($query) {
                $query->where('attendances.status', $this->status);
            })
            ->orderByDesc('attendances.date')
            ->orderBy('grade_levels.level')
            ->orderBy('sections.name')
            ->orderBy('attendances.id');
    }

    public function chunkSize(): int
    {
        return 1000;
    }

    public function headings(): array
    {
        return [
            'Date',
            'Student LRN',
            'Student Name',
            'Grade Level',
            'Section',
            'Subject',
            'Status',
            'Time In',
            'Quarter',
            'Teacher',
        ];
    }

    public function map($attendance): array
    {
        $gradeLabel = $attendance->grade_name ?? ($attendance->grade_level ? 'Grade '.$attendance->grade_level : 'N/A');
        $teacherName = $attendance->teacher_first_name
            ? trim($attendance->teacher_first_name.' '.$attendance->teacher_last_name)
            : 'N/A';

        return [
            $attendance->date ? Carbon::parse($attendance->date)->format('M d, Y') : 'N/A',
            $attendance->lrn ?? 'N/A',
            trim(($attendance->last_name ?? '').', '.($attendance->first_name ?? '')),
            $gradeLabel,
            $attendance->section_name ?? 'N/A',
            $attendance->subject_name ?? 'N/A',
            ucfirst($attendance->status ?? 'N/A'),
            $attendance->time_in ? Carbon::parse($attendance->time_in)->format('g:i A') : 'N/A',
            $attendance->quarter ?? 'N/A',
            $teacherName,
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $highestColumn = $sheet->getHighestColumn();
        $sheet->getStyle('A1:'.$highestColumn.'1')->getFont()->setBold(true);
    }
}
