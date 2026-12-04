<?php

namespace App\Console\Commands;

use App\Services\Reports\ReportExportService;
use Illuminate\Console\Command;

class PruneReportExports extends Command
{
    protected $signature = 'exports:prune {--hours=24 : Keep finished exports created more recently than this}';

    protected $description = 'Delete generated report-export files and records older than the retention window';

    public function handle(ReportExportService $reportExports): int
    {
        $hours = max(1, (int) $this->option('hours'));
        $deleted = $reportExports->prune($hours);

        $this->info("Pruned {$deleted} report export(s) older than {$hours} hour(s).");

        return self::SUCCESS;
    }
}
