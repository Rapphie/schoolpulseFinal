<?php

namespace App\Jobs;

use App\Models\ReportExport;
use App\Services\Reports\ReportExportService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

/**
 * Generates the artifact for a {@see ReportExport} in the background.
 */
class GenerateReportExportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public int $timeout = 300;

    /** @var array<int, int> */
    public array $backoff = [10, 60];

    public function __construct(
        public int $reportExportId
    ) {}

    public function handle(ReportExportService $reportExports): void
    {
        $export = ReportExport::find($this->reportExportId);

        if (! $export || $export->isCompleted()) {
            return;
        }

        $reportExports->generate($export);
    }

    public function failed(?Throwable $exception): void
    {
        ReportExport::query()
            ->whereKey($this->reportExportId)
            ->whereNotIn('status', [ReportExport::STATUS_COMPLETED])
            ->update([
                'status' => ReportExport::STATUS_FAILED,
                'error' => $exception ? mb_substr($exception->getMessage(), 0, 1000) : 'Export generation failed.',
                'updated_at' => now(),
            ]);
    }
}
