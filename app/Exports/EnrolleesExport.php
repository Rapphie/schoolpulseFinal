<?php

namespace App\Exports;

use App\Models\Enrollment;
use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Enrollees export streamed in chunks; joins replace eager-loaded models so
 * the export no longer hydrates every enrollment, class, section and user.
 */
class EnrolleesExport implements FromQuery, ShouldAutoSize, WithChunkReading, WithColumnFormatting, WithHeadings, WithMapping, WithStyles
{
    private ?int $classId;

    private $gradeLevel;

    private ?int $schoolYearId;

    private ?int $enrolledByUserId;

    public function __construct(?int $classId = null, $gradeLevel = null, ?int $schoolYearId = null, ?int $enrolledByUserId = null)
    {
        $this->classId = $classId;
        $this->gradeLevel = $gradeLevel;
        $this->schoolYearId = $schoolYearId;
        $this->enrolledByUserId = $enrolledByUserId;
    }

    public function query()
    {
        return Enrollment::query()
            ->join('students', 'enrollments.student_id', '=', 'students.id')
            ->leftJoin('classes', 'enrollments.class_id', '=', 'classes.id')
            ->leftJoin('sections', 'classes.section_id', '=', 'sections.id')
            ->leftJoin('grade_levels', 'sections.grade_level_id', '=', 'grade_levels.id')
            ->leftJoin('school_years', 'enrollments.school_year_id', '=', 'school_years.id')
            ->leftJoin('teachers as enrollment_teacher', 'enrollments.teacher_id', '=', 'enrollment_teacher.id')
            ->leftJoin('users as enrollment_teacher_user', 'enrollment_teacher.user_id', '=', 'enrollment_teacher_user.id')
            ->leftJoin('teachers as class_teacher', 'classes.teacher_id', '=', 'class_teacher.id')
            ->leftJoin('users as class_teacher_user', 'class_teacher.user_id', '=', 'class_teacher_user.id')
            ->leftJoin('users as enrolled_by_users', 'enrollments.enrolled_by_user_id', '=', 'enrolled_by_users.id')
            ->select([
                'enrollments.student_id as student_id',
                'enrollments.enrolled_by_user_id as enrolled_by_user_id',
                'school_years.name as school_year_name',
                'grade_levels.name as grade_level_name',
                'grade_levels.level as grade_level_value',
                'sections.name as section_name',
                'classes.id as class_id',
                'students.lrn',
                'students.first_name',
                'students.last_name',
                'students.gender',
                'enrollments.status',
                'enrollments.enrollment_date',
                'enrollments.created_at as enrollment_created_at',
                'enrolled_by_users.first_name as enrolled_by_first_name',
                'enrolled_by_users.last_name as enrolled_by_last_name',
                'enrollment_teacher.id as enrollment_teacher_id',
                'enrollment_teacher_user.first_name as enrollment_teacher_first_name',
                'enrollment_teacher_user.last_name as enrollment_teacher_last_name',
                'class_teacher.id as class_teacher_id',
                'class_teacher_user.first_name as class_teacher_first_name',
                'class_teacher_user.last_name as class_teacher_last_name',
            ])
            ->when($this->classId, function ($query) {
                $query->where('enrollments.class_id', $this->classId);
            })
            ->when($this->gradeLevel !== null && $this->gradeLevel !== '', function ($query) {
                $query->where('grade_levels.level', $this->gradeLevel);
            })
            ->when($this->schoolYearId, function ($query) {
                $query->where('enrollments.school_year_id', $this->schoolYearId);
            })
            ->when($this->enrolledByUserId, function ($query) {
                $query->where('enrollments.enrolled_by_user_id', $this->enrolledByUserId);
            })
            ->orderByDesc('enrollments.school_year_id')
            ->orderBy('enrollments.class_id')
            ->orderBy('enrollments.student_id')
            ->orderBy('enrollments.id');
    }

    public function chunkSize(): int
    {
        return 1000;
    }

    public function headings(): array
    {
        return [
            'School Year',
            'Grade Level',
            'Section',
            'Class ID',
            'Student LRN',
            'Student Name',
            'Gender',
            'Enrollment Status',
            'Enrollment Date',
            'Enrolled By',
        ];
    }

    public function map($enrollment): array
    {
        $gradeLabel = $enrollment->grade_level_name
            ?? ($enrollment->grade_level_value ? 'Grade '.$enrollment->grade_level_value : 'N/A');

        $enrolledByName = trim(
            (string) $enrollment->enrolled_by_first_name.' '.(string) $enrollment->enrolled_by_last_name
        );

        if ($enrolledByName === '') {
            $enrolledByName = trim(
                (string) $enrollment->enrollment_teacher_first_name.' '.(string) $enrollment->enrollment_teacher_last_name
            );
        }

        if ($enrolledByName === '') {
            $enrolledByName = trim(
                (string) $enrollment->class_teacher_first_name.' '.(string) $enrollment->class_teacher_last_name
            );
        }

        if ($enrolledByName === '') {
            $fallbackTeacherId = $enrollment->enrollment_teacher_id ?? $enrollment->class_teacher_id;
            $enrolledByName = $fallbackTeacherId ? 'Teacher #'.$fallbackTeacherId : 'N/A';
        }

        $enrollmentDate = $enrollment->enrollment_date
            ? Carbon::parse($enrollment->enrollment_date)
            : ($enrollment->enrollment_created_at ? Carbon::parse($enrollment->enrollment_created_at) : null);

        return [
            $enrollment->school_year_name ?? 'N/A',
            $gradeLabel,
            $enrollment->section_name ?? 'N/A',
            $enrollment->class_id ?? 'N/A',
            $enrollment->lrn ?? 'N/A',
            trim((string) $enrollment->first_name.' '.(string) $enrollment->last_name),
            $enrollment->gender ?? 'N/A',
            ucfirst($enrollment->status ?? 'enrolled'),
            $enrollmentDate ? $enrollmentDate->format('M d, Y') : 'N/A',
            $enrolledByName,
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $highestColumn = $sheet->getHighestColumn();
        $sheet->getStyle('A1:'.$highestColumn.'1')->getFont()->setBold(true);
    }

    /**
     * Format the Student LRN column as text to prevent scientific notation.
     */
    public function columnFormats(): array
    {
        return [
            'E' => NumberFormat::FORMAT_TEXT,
        ];
    }
}
