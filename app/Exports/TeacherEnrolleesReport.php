<?php

namespace App\Exports;

use App\Models\Enrollment;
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
 * Enrollments recorded by one teacher, streamed in chunks.
 */
class TeacherEnrolleesReport implements FromQuery, ShouldAutoSize, WithChunkReading, WithColumnFormatting, WithHeadings, WithMapping, WithStyles
{
    public function __construct(protected int $teacherId) {}

    public function query()
    {
        return Enrollment::query()
            ->join('students', 'enrollments.student_id', '=', 'students.id')
            ->leftJoin('classes', 'enrollments.class_id', '=', 'classes.id')
            ->leftJoin('sections', 'classes.section_id', '=', 'sections.id')
            ->leftJoin('grade_levels', 'sections.grade_level_id', '=', 'grade_levels.id')
            ->select([
                'students.lrn',
                'students.first_name',
                'students.last_name',
                'sections.name as section_name',
                'grade_levels.name as grade_level_name',
                'enrollments.created_at',
            ])
            ->where('enrollments.teacher_id', $this->teacherId)
            ->orderBy('enrollments.id');
    }

    public function chunkSize(): int
    {
        return 1000;
    }

    /**
     * Define the headings for the export.
     */
    public function headings(): array
    {
        return [
            'LRN',
            'Student Name',
            'Class',
            'Grade Level',
            'Enrollment Date',
        ];
    }

    /**
     * Map the data for each row.
     *
     * @param  mixed  $enrollment
     */
    public function map($enrollment): array
    {
        return [
            $enrollment->lrn ?? 'N/A',
            trim((string) $enrollment->first_name.' '.(string) $enrollment->last_name),
            $enrollment->section_name ?? 'N/A',
            $enrollment->grade_level_name ?? 'N/A',
            $enrollment->created_at ? \Carbon\Carbon::parse($enrollment->created_at)->format('M d, Y') : 'N/A',
        ];
    }

    /**
     * Apply styles to the heading row.
     */
    public function styles(Worksheet $sheet)
    {
        return [
            // Style the first row as bold text.
            1 => ['font' => ['bold' => true]],
        ];
    }

    /**
     * Format the LRN column as text to prevent scientific notation.
     */
    public function columnFormats(): array
    {
        return [
            'A' => NumberFormat::FORMAT_TEXT,
        ];
    }
}
