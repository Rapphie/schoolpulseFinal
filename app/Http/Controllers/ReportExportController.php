<?php

namespace App\Http\Controllers;

use App\Models\ReportExport;
use App\Services\Reports\ReportExportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Polling and download endpoints for queued report exports.
 */
class ReportExportController extends Controller
{
    public function __construct(
        private readonly ReportExportService $reportExports,
    ) {}

    public function status(ReportExport $reportExport): JsonResponse
    {
        $this->authorizeOwner($reportExport);

        return response()->json([
            'export' => $this->reportExports->payload($reportExport->refresh()),
        ]);
    }

    public function download(ReportExport $reportExport): BinaryFileResponse
    {
        $this->authorizeOwner($reportExport);

        abort_unless($reportExport->isCompleted() && $reportExport->file_path, 404, 'This export is not ready.');
        abort_if($reportExport->isFailed(), 410, 'This export failed: '.($reportExport->error ?? 'unknown error'));

        $disk = Storage::disk($reportExport->disk);
        abort_unless($disk->exists($reportExport->file_path), 410, 'This export file has expired.');

        return response()->download($disk->path($reportExport->file_path), $reportExport->file_name);
    }

    private function authorizeOwner(ReportExport $reportExport): void
    {
        abort_unless(
            (int) $reportExport->user_id === (int) Auth::id(),
            403,
            'You are not allowed to access this export.'
        );
    }
}
