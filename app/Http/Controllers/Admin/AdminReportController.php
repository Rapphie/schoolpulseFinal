<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Grade;
use App\Models\GradeLevel;
use App\Models\LLC;
use App\Models\ReportExport;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\Subject;
use App\Services\Report\ReportAnalyticsService;
use App\Services\Report\ReportViewDataService;
use App\Services\Reports\ReportExportService;
use App\Support\Quarters;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminReportController extends Controller
{
    public function __construct(
        private ReportAnalyticsService $reportAnalytics,
        private ReportExportService $reportExports,
        private ReportViewDataService $reportViewData,
    ) {}

    public function enrollees(Request $request)
    {
        $gradeLevels = GradeLevel::orderBy('level')->get();
        $selectedGrade = $request->input('grade');

        $schoolYears = SchoolYear::query()
            ->orderByDesc('start_date')
            ->get();

        $activeSchoolYear = SchoolYear::getActive() ?? $schoolYears->first();

        $selectedSchoolYearId = (int) $request->input('school_year_id', $activeSchoolYear?->id);
        $currentSchoolYear = $schoolYears->firstWhere('id', $selectedSchoolYearId)
            ?? $activeSchoolYear;

        $selectedSchoolYearId = $currentSchoolYear?->id;

        $analyticsPayload = $this->reportAnalytics->buildEnrollmentAnalyticsPayload($selectedSchoolYearId, $selectedGrade);

        if ($request->expectsJson()) {
            return response()->json(array_merge($analyticsPayload, [
                'selectedGrade' => $selectedGrade,
                'schoolYearId' => $selectedSchoolYearId,
                'schoolYearLabel' => $currentSchoolYear?->name ?? 'N/A',
            ]));
        }

        return view('admin.reports.enrollees', array_merge($analyticsPayload, [
            'gradeLevels' => $gradeLevels,
            'selectedGrade' => $selectedGrade,
            'schoolYears' => $schoolYears,
            'activeSchoolYear' => $activeSchoolYear,
            'currentSchoolYear' => $currentSchoolYear,
        ]));
    }

    /**
     * Show enrollees detail view based on card type.
     * Types: students, sections, average, largest
     */
    public function enrolleesDetail(Request $request, string $type)
    {
        $gradeLevels = GradeLevel::orderBy('level')->get();
        $selectedGrade = $request->input('grade');

        $schoolYears = SchoolYear::query()
            ->orderByDesc('start_date')
            ->get();

        $activeSchoolYear = SchoolYear::getActive() ?? $schoolYears->first();

        $selectedSchoolYearId = (int) $request->input('school_year_id', $activeSchoolYear?->id);
        $currentSchoolYear = $schoolYears->firstWhere('id', $selectedSchoolYearId)
            ?? $activeSchoolYear;

        $selectedSchoolYearId = $currentSchoolYear?->id;

        $data = [];
        $title = '';
        $description = '';

        switch ($type) {
            case 'students':
                $title = 'All Enrolled Students';
                $description = 'Complete list of all enrolled students for the selected school year.';
                $data = $this->reportAnalytics->getEnrolledStudentsData($selectedSchoolYearId, $selectedGrade);
                break;

            case 'sections':
                $title = 'All Sections';
                $description = 'List of all active sections with enrollment counts.';
                $data = $this->reportAnalytics->getSectionsData($selectedSchoolYearId, $selectedGrade);
                break;

            case 'average':
                $title = 'Section Enrollment Analysis';
                $description = 'Sections sorted by student count to analyze enrollment distribution.';
                $data = $this->reportAnalytics->getSectionsData($selectedSchoolYearId, $selectedGrade, 'average');
                break;

            case 'largest':
                $title = 'Largest Section(s)';
                $description = 'The section(s) with the highest student enrollment.';
                $data = $this->reportAnalytics->getSectionsData($selectedSchoolYearId, $selectedGrade, 'largest');
                break;

            default:
                abort(404, 'Invalid detail type.');
        }

        return view('admin.reports.enrollees-detail', [
            'type' => $type,
            'title' => $title,
            'description' => $description,
            'data' => $data,
            'gradeLevels' => $gradeLevels,
            'selectedGrade' => $selectedGrade,
            'schoolYears' => $schoolYears,
            'activeSchoolYear' => $activeSchoolYear,
            'currentSchoolYear' => $currentSchoolYear,
        ]);
    }

    public function exportEnrollees(Request $request)
    {
        $grade = $request->input('grade');
        $format = $request->input('format', 'xlsx');
        $schoolYearId = $request->input('school_year_id');

        if (! $schoolYearId) {
            $fallbackYear = SchoolYear::getActive()
                ?? SchoolYear::query()->orderByDesc('end_date')->first();
            $schoolYearId = $fallbackYear?->id;
        }

        $schoolYearLabel = $schoolYearId ? optional(SchoolYear::find($schoolYearId))->name : null;

        $filenameParts = ['enrollees_report'];
        if ($grade) {
            $filenameParts[] = 'grade_'.$grade;
        }
        if ($schoolYearLabel) {
            $filenameParts[] = str_replace(' ', '_', strtolower($schoolYearLabel));
        }
        $filenameParts[] = now()->format('Y-m-d');

        $filename = implode('_', array_filter($filenameParts));

        $extension = $format === 'csv' ? 'csv' : 'xlsx';
        $export = $this->reportExports->request(
            (int) Auth::id(),
            ReportExport::TYPE_ENROLLEES,
            [
                'grade' => $grade ? (int) $grade : null,
                'school_year_id' => $schoolYearId ? (int) $schoolYearId : null,
            ],
            $filename.'.'.$extension
        );

        return response()->json(['export' => $this->reportExports->payload($export)], 202);
    }

    public function attendanceReport(Request $request)
    {
        $gradeLevels = GradeLevel::orderBy('level')->get();
        $schoolYears = SchoolYear::orderByDesc('start_date')->get();

        $activeSchoolYear = SchoolYear::getActive() ?? $schoolYears->first();

        $selectedSchoolYearId = (int) $request->input('school_year_id', $activeSchoolYear?->id);
        $currentSchoolYear = $schoolYears->firstWhere('id', $selectedSchoolYearId)
            ?? $activeSchoolYear;

        $selectedSchoolYearId = $currentSchoolYear?->id;
        $selectedGradeLevelId = $request->filled('grade_level_id') ? (int) $request->input('grade_level_id') : null;
        $selectedClassId = $request->filled('class_id') ? (int) $request->input('class_id') : null;

        // Enforce grade selection before narrowing down to a specific class
        if ($selectedClassId && ! $selectedGradeLevelId) {
            $selectedClassId = null;
        }

        $classes = $this->reportAnalytics->fetchClassesForSchoolYear($selectedSchoolYearId);
        $classOptionsMap = $classes
            ->groupBy(fn ($class) => $class['grade_level_id'] ?? 'unassigned')
            ->map(fn ($group) => $group->map(fn ($class) => [
                'id' => $class['id'],
                'label' => $class['label'],
            ])->values())
            ->toArray();

        $analyticsPayload = $this->reportAnalytics->buildAttendanceAnalyticsPayload(
            $selectedSchoolYearId,
            $selectedGradeLevelId,
            $selectedClassId
        );

        if ($request->expectsJson()) {
            return response()->json(array_merge($analyticsPayload, [
                'schoolYearId' => $selectedSchoolYearId,
                'schoolYearLabel' => $currentSchoolYear?->name ?? 'N/A',
                'selectedGradeLevelId' => $selectedGradeLevelId,
                'selectedClassId' => $selectedClassId,
                'classOptionsMap' => $classOptionsMap,
            ]));
        }

        return view('admin.reports.attendance', array_merge(
            $analyticsPayload,
            $this->reportViewData->attendanceViewData($analyticsPayload, $classOptionsMap),
            [
                'gradeLevels' => $gradeLevels,
                'schoolYears' => $schoolYears,
                'activeSchoolYear' => $activeSchoolYear,
                'currentSchoolYear' => $currentSchoolYear,
                'selectedGradeLevelId' => $selectedGradeLevelId,
                'selectedClassId' => $selectedClassId,
                'classOptionsMap' => $classOptionsMap,
            ]
        ));
    }

    /**
     * Show attendance detail view based on card type.
     * Types: records, present, absent, late
     */
    public function attendanceDetail(Request $request, string $type)
    {
        $gradeLevels = GradeLevel::orderBy('level')->get();
        $schoolYears = SchoolYear::orderByDesc('start_date')->get();

        $activeSchoolYear = SchoolYear::getActive() ?? $schoolYears->first();

        $selectedSchoolYearId = (int) $request->input('school_year_id', $activeSchoolYear?->id);
        $currentSchoolYear = $schoolYears->firstWhere('id', $selectedSchoolYearId)
            ?? $activeSchoolYear;

        $selectedSchoolYearId = $currentSchoolYear?->id;
        $selectedGradeLevelId = $request->filled('grade_level_id') ? (int) $request->input('grade_level_id') : null;
        $selectedClassId = $request->filled('class_id') ? (int) $request->input('class_id') : null;

        if ($selectedClassId && ! $selectedGradeLevelId) {
            $selectedClassId = null;
        }

        $classes = $this->reportAnalytics->fetchClassesForSchoolYear($selectedSchoolYearId);
        $classOptionsMap = $classes
            ->groupBy(fn ($class) => $class['grade_level_id'] ?? 'unassigned')
            ->map(fn ($group) => $group->map(fn ($class) => [
                'id' => $class['id'],
                'label' => $class['label'],
            ])->values())
            ->toArray();

        $data = [];
        $title = '';
        $description = '';
        $statusFilter = null;

        switch ($type) {
            case 'records':
                $title = 'All Attendance Records';
                $description = 'Complete attendance log for the selected school year.';
                break;

            case 'present':
                $title = 'Present Records';
                $description = 'All attendance records marked as present.';
                $statusFilter = 'present';
                break;

            case 'absent':
                $title = 'Absence Records';
                $description = 'All attendance records marked as absent.';
                $statusFilter = 'absent';
                break;

            case 'late':
                $title = 'Late Arrival Records';
                $description = 'All attendance records marked as late.';
                $statusFilter = 'late';
                break;

            default:
                abort(404, 'Invalid detail type.');
        }

        $data = $this->reportAnalytics->getAttendanceRecordsData($selectedSchoolYearId, $selectedGradeLevelId, $selectedClassId, $statusFilter);

        return view('admin.reports.attendance-detail', [
            'type' => $type,
            'title' => $title,
            'description' => $description,
            'data' => $data,
            'gradeLevels' => $gradeLevels,
            'selectedGradeLevelId' => $selectedGradeLevelId,
            'selectedClassId' => $selectedClassId,
            'schoolYears' => $schoolYears,
            'activeSchoolYear' => $activeSchoolYear,
            'currentSchoolYear' => $currentSchoolYear,
            'classOptionsMap' => $classOptionsMap,
        ]);
    }

    /**
     * Export attendance records to Excel/CSV.
     */
    public function exportAttendance(Request $request)
    {
        $format = $request->input('format', 'xlsx');
        $schoolYearId = $request->input('school_year_id');
        $gradeLevelId = $request->input('grade_level_id');
        $classId = $request->input('class_id');
        $status = $request->input('status');

        if (! $schoolYearId) {
            $fallbackYear = SchoolYear::getActive()
                ?? SchoolYear::query()->orderByDesc('end_date')->first();
            $schoolYearId = $fallbackYear?->id;
        }

        $schoolYearLabel = $schoolYearId ? optional(SchoolYear::find($schoolYearId))->name : null;

        $filenameParts = ['attendance_report'];
        if ($status) {
            $filenameParts[] = strtolower($status);
        }
        if ($schoolYearLabel) {
            $filenameParts[] = str_replace(' ', '_', strtolower($schoolYearLabel));
        }
        $filenameParts[] = now()->format('Y-m-d');

        $filename = implode('_', array_filter($filenameParts));

        $extension = $format === 'csv' ? 'csv' : 'xlsx';
        $export = $this->reportExports->request(
            (int) Auth::id(),
            ReportExport::TYPE_ATTENDANCE,
            [
                'school_year_id' => $schoolYearId ? (int) $schoolYearId : null,
                'grade_level_id' => $gradeLevelId ? (int) $gradeLevelId : null,
                'class_id' => $classId ? (int) $classId : null,
                'status' => $status,
            ],
            $filename.'.'.$extension
        );

        return response()->json(['export' => $this->reportExports->payload($export)], 202);
    }

    public function grades(Request $request)
    {
        $gradeLevels = GradeLevel::orderBy('level')->get();
        $schoolYears = SchoolYear::orderByDesc('start_date')->get();

        $activeSchoolYear = SchoolYear::getActive() ?? $schoolYears->first();

        $selectedSchoolYearId = (int) $request->input('school_year_id', $activeSchoolYear?->id);
        $currentSchoolYear = $schoolYears->firstWhere('id', $selectedSchoolYearId)
            ?? $activeSchoolYear;

        $selectedSchoolYearId = $currentSchoolYear?->id;
        $selectedGradeLevelId = $request->filled('grade_level_id') ? (int) $request->input('grade_level_id') : null;
        $selectedClassId = $request->filled('class_id') ? (int) $request->input('class_id') : null;

        if ($selectedClassId && ! $selectedGradeLevelId) {
            $selectedClassId = null;
        }

        $classes = $this->reportAnalytics->fetchClassesForSchoolYear($selectedSchoolYearId);
        $classOptionsMap = $classes
            ->groupBy(fn ($class) => $class['grade_level_id'] ?? 'unassigned')
            ->map(fn ($group) => $group->map(fn ($class) => [
                'id' => $class['id'],
                'label' => $class['label'],
            ])->values())
            ->toArray();

        $analyticsPayload = $this->reportAnalytics->buildGradesAnalyticsPayload(
            $selectedSchoolYearId,
            $selectedGradeLevelId,
            $selectedClassId
        );

        if ($request->expectsJson()) {
            return response()->json(array_merge($analyticsPayload, [
                'schoolYearId' => $selectedSchoolYearId,
                'schoolYearLabel' => $currentSchoolYear?->name ?? 'N/A',
                'selectedGradeLevelId' => $selectedGradeLevelId,
                'selectedClassId' => $selectedClassId,
                'classOptionsMap' => $classOptionsMap,
            ]));
        }

        return view('admin.reports.grades', array_merge(
            $analyticsPayload,
            $this->reportViewData->gradesViewData($analyticsPayload, $classOptionsMap),
            [
                'gradeLevels' => $gradeLevels,
                'schoolYears' => $schoolYears,
                'activeSchoolYear' => $activeSchoolYear,
                'currentSchoolYear' => $currentSchoolYear,
                'selectedGradeLevelId' => $selectedGradeLevelId,
                'selectedClassId' => $selectedClassId,
                'classOptionsMap' => $classOptionsMap,
            ]
        ));
    }

    /**
     * Show grades detail view based on card type.
     * Types: records, passing, highest, average
     */
    public function gradesDetail(Request $request, string $type)
    {
        $gradeLevels = GradeLevel::orderBy('level')->get();
        $schoolYears = SchoolYear::orderByDesc('start_date')->get();

        $activeSchoolYear = SchoolYear::getActive() ?? $schoolYears->first();

        $selectedSchoolYearId = (int) $request->input('school_year_id', $activeSchoolYear?->id);
        $currentSchoolYear = $schoolYears->firstWhere('id', $selectedSchoolYearId)
            ?? $activeSchoolYear;

        $selectedSchoolYearId = $currentSchoolYear?->id;
        $selectedGradeLevelId = $request->filled('grade_level_id') ? (int) $request->input('grade_level_id') : null;
        $selectedClassId = $request->filled('class_id') ? (int) $request->input('class_id') : null;

        if ($selectedClassId && ! $selectedGradeLevelId) {
            $selectedClassId = null;
        }

        $classes = $this->reportAnalytics->fetchClassesForSchoolYear($selectedSchoolYearId);
        $classOptionsMap = $classes
            ->groupBy(fn ($class) => $class['grade_level_id'] ?? 'unassigned')
            ->map(fn ($group) => $group->map(fn ($class) => [
                'id' => $class['id'],
                'label' => $class['label'],
            ])->values())
            ->toArray();

        $data = [];
        $title = '';
        $description = '';
        $filterType = null;

        switch ($type) {
            case 'records':
                $title = 'All Grade Records';
                $description = 'Complete list of all grade entries for the selected school year.';
                break;

            case 'passing':
                $title = 'Passing Grades';
                $description = 'All grade records with scores of 75 and above.';
                $filterType = 'passing';
                break;

            case 'highest':
                $title = 'Highest Grades';
                $description = 'Records with the highest grade scores.';
                $filterType = 'highest';
                break;

            case 'average':
                $title = 'Grade Analysis by Subject';
                $description = 'Average grades breakdown by subject.';
                $filterType = 'average';
                break;

            default:
                abort(404, 'Invalid detail type.');
        }

        $data = $this->reportAnalytics->getGradeRecordsData($selectedSchoolYearId, $selectedGradeLevelId, $selectedClassId, $filterType);

        return view('admin.reports.grades-detail', [
            'type' => $type,
            'title' => $title,
            'description' => $description,
            'data' => $data,
            'gradeLevels' => $gradeLevels,
            'selectedGradeLevelId' => $selectedGradeLevelId,
            'selectedClassId' => $selectedClassId,
            'schoolYears' => $schoolYears,
            'activeSchoolYear' => $activeSchoolYear,
            'currentSchoolYear' => $currentSchoolYear,
            'classOptionsMap' => $classOptionsMap,
        ]);
    }

    /**
     * Export grade records to Excel/CSV.
     */
    public function exportGrades(Request $request)
    {
        $format = $request->input('format', 'xlsx');
        $schoolYearId = $request->input('school_year_id');
        $gradeLevelId = $request->input('grade_level_id');
        $classId = $request->input('class_id');
        $filterType = $request->input('filter');

        if (! $schoolYearId) {
            $fallbackYear = SchoolYear::getActive()
                ?? SchoolYear::query()->orderByDesc('end_date')->first();
            $schoolYearId = $fallbackYear?->id;
        }

        $schoolYearLabel = $schoolYearId ? optional(SchoolYear::find($schoolYearId))->name : null;

        $filenameParts = ['grades_report'];
        if ($filterType) {
            $filenameParts[] = strtolower($filterType);
        }
        if ($schoolYearLabel) {
            $filenameParts[] = str_replace(' ', '_', strtolower($schoolYearLabel));
        }
        $filenameParts[] = now()->format('Y-m-d');

        $filename = implode('_', array_filter($filenameParts));

        $extension = $format === 'csv' ? 'csv' : 'xlsx';
        $export = $this->reportExports->request(
            (int) Auth::id(),
            ReportExport::TYPE_GRADES,
            [
                'school_year_id' => $schoolYearId ? (int) $schoolYearId : null,
                'grade_level_id' => $gradeLevelId ? (int) $gradeLevelId : null,
                'class_id' => $classId ? (int) $classId : null,
                'filter_type' => $filterType,
            ],
            $filename.'.'.$extension
        );

        return response()->json(['export' => $this->reportExports->payload($export)], 202);
    }

    public function cumulative(Request $request)
    {
        $gradeLevels = GradeLevel::orderBy('level')->get();
        $schoolYears = SchoolYear::orderByDesc('start_date')->get();

        $activeSchoolYear = SchoolYear::getActive() ?? $schoolYears->first();

        $selectedSchoolYearId = (int) $request->input('school_year_id', $activeSchoolYear?->id);
        $currentSchoolYear = $schoolYears->firstWhere('id', $selectedSchoolYearId)
            ?? $activeSchoolYear;

        $selectedSchoolYearId = $currentSchoolYear?->id;
        $selectedGradeLevelId = $request->filled('grade_level_id') ? (int) $request->input('grade_level_id') : null;
        $selectedClassId = $request->filled('class_id') ? (int) $request->input('class_id') : null;

        if ($selectedClassId && ! $selectedGradeLevelId) {
            $selectedClassId = null;
        }

        $classes = $this->reportAnalytics->fetchClassesForSchoolYear($selectedSchoolYearId);
        $classOptionsMap = $classes
            ->groupBy(fn ($class) => $class['grade_level_id'] ?? 'unassigned')
            ->map(fn ($group) => $group->map(fn ($class) => [
                'id' => $class['id'],
                'label' => $class['label'],
            ])->values())
            ->toArray();

        $analyticsPayload = $this->reportAnalytics->buildCumulativeAnalyticsPayload(
            $selectedSchoolYearId,
            $selectedGradeLevelId,
            $selectedClassId
        );

        $responsePayload = array_merge($analyticsPayload, [
            'schoolYearId' => $selectedSchoolYearId,
            'schoolYearLabel' => $currentSchoolYear?->name ?? 'N/A',
            'selectedGradeLevelId' => $selectedGradeLevelId,
            'selectedClassId' => $selectedClassId,
            'classOptionsMap' => $classOptionsMap,
        ]);

        if ($request->expectsJson()) {
            return response()->json($responsePayload);
        }

        return view('admin.reports.cumulative', array_merge(
            $responsePayload,
            $this->reportViewData->cumulativeViewData(
                $analyticsPayload,
                $classOptionsMap,
                $selectedGradeLevelId,
            ),
            [
                'gradeLevels' => $gradeLevels,
                'schoolYears' => $schoolYears,
                'activeSchoolYear' => $activeSchoolYear,
                'currentSchoolYear' => $currentSchoolYear,
            ]
        ));
    }

    /**
     * Export cumulative report to Excel (multi-sheet).
     */
    public function exportCumulative(Request $request)
    {
        $format = $request->input('format', 'xlsx');
        $schoolYearId = $request->input('school_year_id');
        $gradeLevelId = $request->input('grade_level_id');
        $classId = $request->input('class_id');

        if (! $schoolYearId) {
            $fallbackYear = SchoolYear::getActive()
                ?? SchoolYear::query()->orderByDesc('end_date')->first();
            $schoolYearId = $fallbackYear?->id;
        }

        $schoolYearLabel = $schoolYearId ? optional(SchoolYear::find($schoolYearId))->name : null;

        $filenameParts = ['cumulative_report'];
        if ($schoolYearLabel) {
            $filenameParts[] = str_replace(' ', '_', strtolower($schoolYearLabel));
        }
        $filenameParts[] = now()->format('Y-m-d');

        $filename = implode('_', array_filter($filenameParts));

        $extension = $format === 'csv' ? 'csv' : 'xlsx';
        $export = $this->reportExports->request(
            (int) Auth::id(),
            ReportExport::TYPE_CUMULATIVE,
            [
                'school_year_id' => $schoolYearId ? (int) $schoolYearId : null,
                'grade_level_id' => $gradeLevelId ? (int) $gradeLevelId : null,
                'class_id' => $classId ? (int) $classId : null,
            ],
            $filename.'.'.$extension
        );

        return response()->json(['export' => $this->reportExports->payload($export)], 202);
    }

    public function leastLearned(Request $request)
    {
        // For admin, we'll show all LLC data across all teachers
        $sections = Section::with('gradeLevel')->get();
        $subjects = Subject::query()->select(['id', 'name'])->orderBy('name')->get();
        $quarters = Quarters::labels();

        $selectedSection = $request->input('section');
        $selectedSubject = $request->input('subject');
        $selectedQuarter = $request->input('quarter', '1st Quarter');

        $llcData = null;
        $llcItems = collect();

        if ($selectedSection && $selectedSubject) {
            // Find the LLC record for the selected filters
            $llcData = LLC::with(['subject', 'teacher.user', 'schoolYear'])
                ->where('section_id', $selectedSection)
                ->where('subject_id', $selectedSubject)
                ->where('quarter', Quarters::fromValue((string) $selectedQuarter))
                ->first();

            if ($llcData) {
                $llcItems = $llcData->llcItems()
                    ->orderByDesc('students_wrong')
                    ->get();
            }
        }

        return view('admin.reports.least_learned', compact(
            'sections',
            'subjects',
            'quarters',
            'selectedSection',
            'selectedSubject',
            'selectedQuarter',
            'llcData',
            'llcItems'
        ));
    }
}
