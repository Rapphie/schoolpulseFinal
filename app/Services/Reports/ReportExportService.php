<?php

namespace App\Services\Reports;

use App\Exports\AttendanceExport;
use App\Exports\CumulativeExport;
use App\Exports\EnrolleesExport;
use App\Exports\GradesExport;
use App\Jobs\GenerateReportExportJob;
use App\Models\GradeLevel;
use App\Models\ReportExport;
use App\Services\Attendance\Sf2WorkbookExportService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Creates report-export records and writes their artifacts.
 *
 * The HTTP controllers only validate/authorize the request and enqueue a
 * {@see GenerateReportExportJob}; generation (potentially thousands of
 * spreadsheet rows) never runs inside the request lifecycle.
 */
class ReportExportService
{
    /**
     * Create the export record and queue its generation.
     */
    public function request(int $userId, string $type, array $parameters, string $fileName): ReportExport
    {
        if (! in_array($type, ReportExport::TYPES, true)) {
            throw new \InvalidArgumentException("Unsupported report export type [{$type}].");
        }

        $export = ReportExport::create([
            'user_id' => $userId,
            'type' => $type,
            'parameters' => $parameters,
            'status' => ReportExport::STATUS_PENDING,
            'disk' => 'local',
            'file_name' => $fileName,
        ]);

        GenerateReportExportJob::dispatch($export->id);

        return $export->refresh();
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(ReportExport $export): array
    {
        return [
            'id' => $export->id,
            'type' => $export->type,
            'status' => $export->status,
            'file_name' => $export->file_name,
            'error' => $export->error,
            'status_url' => route('exports.status', $export),
            'download_url' => $export->isCompleted() ? route('exports.download', $export) : null,
            'is_ready' => $export->isCompleted(),
        ];
    }

    /**
     * Generate the artifact for an export record. Called from the queued job.
     */
    public function generate(ReportExport $export): void
    {
        $relativePath = $this->relativePath($export);

        $export->forceFill([
            'status' => ReportExport::STATUS_PROCESSING,
            'started_at' => now(),
            'error' => null,
        ])->save();

        try {
            $this->writeArtifact($export, $relativePath);

            $export->forceFill([
                'status' => ReportExport::STATUS_COMPLETED,
                'file_path' => $relativePath,
                'completed_at' => now(),
            ])->save();
        } catch (\Throwable $e) {
            Log::error('Report export generation failed', [
                'report_export_id' => $export->id,
                'type' => $export->type,
                'error' => $e->getMessage(),
            ]);

            $export->forceFill([
                'status' => ReportExport::STATUS_FAILED,
                'error' => Str::limit($e->getMessage(), 1000),
            ])->save();

            throw $e;
        }
    }

    /**
     * Delete finished export records/files older than the given number of hours.
     */
    public function prune(int $olderThanHours = 24): int
    {
        $cutoff = now()->subHours(max(1, $olderThanHours));

        $expired = ReportExport::query()
            ->whereIn('status', [ReportExport::STATUS_COMPLETED, ReportExport::STATUS_FAILED])
            ->where('created_at', '<', $cutoff)
            ->get();

        foreach ($expired as $export) {
            if ($export->file_path) {
                Storage::disk($export->disk)->delete($export->file_path);
            }

            $export->delete();
        }

        return $expired->count();
    }

    private function relativePath(ReportExport $export): string
    {
        $safeName = preg_replace('/[^A-Za-z0-9._-]+/', '_', $export->file_name) ?: 'export';

        return 'exports/'.$export->user_id.'/'.$export->id.'-'.$safeName;
    }

    private function writeArtifact(ReportExport $export, string $relativePath): void
    {
        $disk = Storage::disk($export->disk);
        $disk->makeDirectory(dirname($relativePath));

        $parameters = $export->parameters ?? [];
        $extension = strtolower(pathinfo($relativePath, PATHINFO_EXTENSION));
        $writerType = $extension === 'csv' ? ExcelWriter::CSV : ExcelWriter::XLSX;

        $stored = match ($export->type) {
            ReportExport::TYPE_ENROLLEES => Excel::store(
                new EnrolleesExport(
                    $this->nullableInt($parameters['class_id'] ?? null),
                    $this->nullableInt($parameters['grade'] ?? null),
                    $this->nullableInt($parameters['school_year_id'] ?? null),
                    $this->nullableInt($parameters['enrolled_by_user_id'] ?? null)
                ),
                $relativePath,
                $export->disk,
                $writerType
            ),
            ReportExport::TYPE_ATTENDANCE => Excel::store(
                new AttendanceExport(
                    $parameters['school_year_id'] ?? null,
                    $parameters['grade_level_id'] ?? null,
                    $parameters['class_id'] ?? null,
                    $parameters['status'] ?? null
                ),
                $relativePath,
                $export->disk,
                $writerType
            ),
            ReportExport::TYPE_GRADES => Excel::store(
                new GradesExport(
                    $parameters['school_year_id'] ?? null,
                    $parameters['grade_level_id'] ?? null,
                    $parameters['class_id'] ?? null,
                    $parameters['filter_type'] ?? null
                ),
                $relativePath,
                $export->disk,
                $writerType
            ),
            ReportExport::TYPE_CUMULATIVE => $extension === 'csv'
                // CSV cannot hold multiple sheets: export the enrollee sheet.
                ? Excel::store(
                    new EnrolleesExport(
                        $this->nullableInt($parameters['class_id'] ?? null),
                        $this->resolveGradeLevelNumber($parameters['grade_level_id'] ?? null),
                        $this->nullableInt($parameters['school_year_id'] ?? null)
                    ),
                    $relativePath,
                    $export->disk,
                    $writerType
                )
                : Excel::store(
                    new CumulativeExport(
                        $parameters['school_year_id'] ?? null,
                        $parameters['grade_level_id'] ?? null,
                        $parameters['class_id'] ?? null
                    ),
                    $relativePath,
                    $export->disk,
                    $writerType
                ),
            ReportExport::TYPE_SF2 => $this->writeSf2Workbook($parameters, $disk->path($relativePath)),
            ReportExport::TYPE_TEACHER_ENROLLEES => Excel::store(
                new \App\Exports\TeacherEnrolleesReport((int) ($parameters['teacher_id'] ?? 0)),
                $relativePath,
                $export->disk,
                $writerType
            ),
            default => throw new \InvalidArgumentException("Unsupported report export type [{$export->type}]."),
        };

        if ($stored === false) {
            throw new \RuntimeException('The spreadsheet writer did not report success.');
        }
    }

    private function resolveGradeLevelNumber(mixed $gradeLevelId): ?int
    {
        $resolvedId = $this->nullableInt($gradeLevelId);

        if ($resolvedId === null) {
            return null;
        }

        $level = GradeLevel::query()
            ->whereKey($resolvedId)
            ->value('level');

        return $level !== null ? (int) $level : -1;
    }

    private function nullableInt(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (int) $value;
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    private function writeSf2Workbook(array $parameters, string $absolutePath): bool
    {
        $section = \App\Models\Section::findOrFail((int) ($parameters['section_id'] ?? 0));

        $spreadsheet = (new Sf2WorkbookExportService(
            $section,
            (string) ($parameters['month'] ?? ''),
            $parameters['school_id'] ?? null,
            $parameters['school_name'] ?? null
        ))->build();

        IOFactory::createWriter($spreadsheet, 'Xlsx')->save($absolutePath);

        return true;
    }
}
