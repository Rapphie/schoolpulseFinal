<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\FlagStudentRequest;
use App\Http\Requests\Teacher\MendInterventionRequest;
use App\Jobs\WarmAbsenteeismAnalyticsJob;
use App\Models\Classes;
use App\Models\Grade;
use App\Models\GradeLevel;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\StudentIntervention;
use App\Models\Teacher;
use App\Services\Analytics\AbsenteeismAnalyticsService;
use App\Services\PredictionClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class AnalyticsController extends Controller
{
    public function __construct(
        private readonly AbsenteeismAnalyticsService $analytics,
    ) {}

    /**
     * Display absenteeism analytics for the teacher.
     *
     * @return \Illuminate\View\View
     */
    public function absenteeismAnalytics(Request $request)
    {
        $requestStartedAt = microtime(true);
        $activeSchoolYear = SchoolYear::where('is_active', true)->firstOrFail();
        $syId = $activeSchoolYear->id;

        // Determine role/scope: teacher uses advisory-first fallback-to-scheduled scope.
        $authUser = Auth::user();
        $isTeacherRole = (bool) ($authUser && $authUser->hasRole('teacher'));
        $teacher = Teacher::where('user_id', Auth::id())->first();
        $scopeContext = $this->resolveAccessibleClassScope($activeSchoolYear, $isTeacherRole, $teacher);
        $availableClassIds = $scopeContext['class_ids'];
        $analyticsScopeMode = $scopeContext['mode'];
        $canViewHonors = $scopeContext['can_view_honors'];
        $analyticsAccessNotice = $scopeContext['access_notice'];

        $selectedGradeLevelId = $request->query('grade_level_id');
        if ($selectedGradeLevelId !== null && $selectedGradeLevelId !== '') {
            $selectedGradeLevelId = (int) $selectedGradeLevelId;
        } else {
            $selectedGradeLevelId = null;
        }

        $gradeLevels = Classes::whereIn('id', $availableClassIds)
            ->with(['section.gradeLevel'])
            ->get()
            ->map(function ($class) {
                $grade = optional($class->section)->gradeLevel;
                if (! $grade) {
                    return null;
                }

                return [
                    'id' => $grade->id,
                    'label' => $this->formatGradeLabel($grade),
                    'level' => $grade->level ?? null,
                ];
            })
            ->filter()
            ->unique('id')
            ->sortBy(fn ($item) => $item['level'] ?? $item['label'])
            ->values()
            ->map(function ($item) {
                return [
                    'id' => $item['id'],
                    'label' => $item['label'],
                ];
            })
            ->toArray();

        $gradeFilteredClassIds = $selectedGradeLevelId
            ? Classes::whereIn('id', $availableClassIds)
                ->whereHas('section', function ($query) use ($selectedGradeLevelId) {
                    $query->where('grade_level_id', $selectedGradeLevelId);
                })
                ->pluck('id')
                ->unique()
                ->values()
            : $availableClassIds->values();

        $classesForSelect = [];
        if ($selectedGradeLevelId && $gradeFilteredClassIds->isNotEmpty()) {
            $classesForSelect = Classes::whereIn('id', $gradeFilteredClassIds)
                ->with(['section.gradeLevel'])
                ->orderBy('id')
                ->get()
                ->map(function ($class) {
                    return [
                        'id' => $class->id,
                        'label' => $this->formatClassLabel($class),
                    ];
                })
                ->values()
                ->toArray();
        }

        // Optional filter by class_id
        $selectedClassId = $request->query('class_id');
        if ($selectedClassId && $gradeFilteredClassIds->contains((int) $selectedClassId)) {
            $classIds = collect([(int) $selectedClassId]);
        } else {
            $classIds = $gradeFilteredClassIds;
            $selectedClassId = null; // ignore invalid
        }

        $cacheHit = false;
        $analyticsPending = false;
        $analyticsServiceRunning = true;
        $analyticsServiceWarning = null;
        $analyticsPayload = $this->analytics->buildEmptyAbsenteeismPayload();

        if ($classIds->isNotEmpty()) {
            $cacheKey = $this->analytics->buildAnalyticsCacheKey(
                (int) Auth::id(),
                $syId,
                $selectedGradeLevelId,
                $selectedClassId
            );

            $cacheHit = Cache::has($cacheKey);

            if (! $cacheHit) {
                // The payload calls the Python analytics service and expands it
                // across every tracked student; build it on the queue instead of
                // in the page request. With a sync queue (tests/CLI) the job
                // completes inline and the cache is warm below.
                WarmAbsenteeismAnalyticsJob::dispatch(
                    $cacheKey,
                    $classIds->values()->all(),
                    (int) $syId
                );
            }

            $cachedPayload = Cache::get($cacheKey);
            if (is_array($cachedPayload)) {
                $analyticsPayload = $cachedPayload;
            } else {
                $analyticsPending = true;
            }

            $analyticsServiceRunning = (bool) ($analyticsPayload['analyticsServiceRunning'] ?? true);
            if ($cacheHit) {
                $healthCheckStartedAt = microtime(true);
                $analyticsServiceRunning = (new PredictionClient)->isAnalyticsServiceRunning();
                Log::debug('Teacher absenteeism analytics health check completed', [
                    'user_id' => Auth::id(),
                    'school_year_id' => $syId,
                    'is_running' => $analyticsServiceRunning,
                    'duration_ms' => round((microtime(true) - $healthCheckStartedAt) * 1000, 1),
                ]);
            }

            $analyticsServiceWarning = $this->analytics->buildAnalyticsServiceWarning(
                $analyticsServiceRunning,
                $cacheHit,
                $analyticsPayload
            );
        }

        Log::debug('Teacher absenteeism analytics request completed', [
            'user_id' => Auth::id(),
            'school_year_id' => $syId,
            'analytics_scope_mode' => $analyticsScopeMode,
            'selected_grade_level_id' => $selectedGradeLevelId,
            'selected_class_id' => $selectedClassId,
            'cache_hit' => $cacheHit,
            'analytics_service_running' => $analyticsServiceRunning,
            'duration_ms' => round((microtime(true) - $requestStartedAt) * 1000, 1),
        ]);

        $teacher = Teacher::where('user_id', Auth::id())->first();
        $interventionStatusMap = collect();
        $mendedInterventions = collect();

        if ($teacher) {
            $allInterventions = StudentIntervention::where('teacher_id', $teacher->id)
                ->where('school_year_id', $syId)
                ->with('student')
                ->get();

            $interventionStatusMap = $allInterventions->mapWithKeys(function ($intervention) {
                return [$intervention->student_id => [
                    'status' => $intervention->status,
                    'id' => $intervention->id,
                    'remarks' => $intervention->remarks,
                    'risk_context' => $intervention->risk_context,
                    'created_at' => $intervention->created_at?->format('M d, Y'),
                    'resolved_at' => $intervention->resolved_at?->format('M d, Y'),
                ]];
            });

            $mendedInterventions = $allInterventions->where('status', 'mended')
                ->map(function ($intervention) {
                    $riskContext = $intervention->risk_context ?? [];

                    return [
                        'intervention_id' => $intervention->id,
                        'student_id' => $intervention->student_id,
                        'student_name' => $intervention->student?->full_name ?? '—',
                        'risk_label' => $riskContext['risk_label'] ?? '—',
                        'forecast_pct' => $riskContext['forecast_pct'] ?? 0,
                        'remarks' => $intervention->remarks,
                        'created_at' => $intervention->created_at?->format('M d, Y'),
                        'resolved_at' => $intervention->resolved_at?->format('M d, Y'),
                    ];
                })->values();

            // Merge manually flagged (pending) students into the intervention queue
            // so they appear even if they don't meet the model-based drop/label criteria
            if (isset($analyticsPayload['interventionQueue'])) {
                $existingQueueIds = collect($analyticsPayload['interventionQueue'])
                    ->pluck('student_id')
                    ->filter()
                    ->toArray();

                $pendingFlags = $allInterventions->where('status', 'pending');
                foreach ($pendingFlags as $flag) {
                    if (in_array($flag->student_id, $existingQueueIds)) {
                        continue;
                    }

                    $analyticsPayload['interventionQueue'][] = [
                        'student_id' => $flag->student_id,
                        'name' => $flag->student?->full_name ?? 'Flagged Student',
                        'class_id' => null,
                        'class_label' => 'N/A',
                        'severity' => 'warning',
                        'reason_tags' => ['Manually flagged by teacher'],
                        'attendance_drop' => null,
                        'risk_display_pct' => null,
                        'recommended_action' => 'Review teacher remarks and follow up.',
                    ];
                }
            }
        }

        // Remove mended students from the queue — they belong to the Mended tab
        if (isset($analyticsPayload['interventionQueue']) && $interventionStatusMap->isNotEmpty()) {
            $analyticsPayload['interventionQueue'] = array_values(array_filter(
                $analyticsPayload['interventionQueue'],
                function (array $row) use ($interventionStatusMap): bool {
                    $studentId = $row['student_id'] ?? null;
                    $intv = $studentId ? ($interventionStatusMap[$studentId] ?? null) : null;

                    return ! ($intv && ($intv['status'] ?? '') === 'mended');
                }
            ));
        }

        $viewData = $this->analytics->buildViewData(
            $analyticsPayload,
            $interventionStatusMap,
            (bool) $canViewHonors,
        );

        $unavailableState = $this->analytics->buildUnavailableState(
            $analyticsPending,
            $analyticsScopeMode,
            $analyticsAccessNotice,
            $analyticsServiceWarning,
        );

        $absenteeismPageData = [
            'classesEndpoint' => route('analytics.classes-by-grade'),
            'flagUrl' => route('teacher.analytics.intervention.flag'),
            'mendUrl' => route('teacher.analytics.intervention.mend', ':id'),
            'reopenUrl' => route('teacher.analytics.intervention.reopen', ':id'),
            'analyticsPending' => (bool) $analyticsPending,
        ];

        return view('teacher.analytics.absenteeism', array_merge(
            [
                'classesForSelect' => $classesForSelect,
                'selectedClassId' => $selectedClassId,
                'gradeLevels' => $gradeLevels,
                'selectedGradeLevelId' => $selectedGradeLevelId,
                'analyticsScopeMode' => $analyticsScopeMode,
                'canViewHonors' => $canViewHonors,
                'analyticsAccessNotice' => $analyticsAccessNotice,
                'interventionStatusMap' => $interventionStatusMap,
                'mendedInterventions' => $mendedInterventions,
            ],
            $analyticsPayload,
            $viewData,
            $unavailableState,
            [
                'analyticsServiceRunning' => $analyticsServiceRunning,
                'analyticsServiceWarning' => $analyticsServiceWarning,
                'analyticsPending' => $analyticsPending,
                'absenteeismPageData' => $absenteeismPageData,
            ]
        ));
    }

    public function classesByGrade(Request $request)
    {
        $gradeLevelId = (int) $request->query('grade_level_id');

        if (! $gradeLevelId) {
            return response()->json(['classes' => []]);
        }

        $activeSchoolYear = SchoolYear::where('is_active', true)->firstOrFail();
        $authUser = Auth::user();
        $isTeacherRole = (bool) ($authUser && $authUser->hasRole('teacher'));
        $teacher = Teacher::where('user_id', Auth::id())->first();

        $scopeContext = $this->resolveAccessibleClassScope($activeSchoolYear, $isTeacherRole, $teacher);
        $availableClassIds = $scopeContext['class_ids'];

        if ($availableClassIds->isEmpty()) {
            return response()->json(['classes' => []]);
        }

        $classes = Classes::whereIn('id', $availableClassIds)
            ->whereHas('section', function ($query) use ($gradeLevelId) {
                $query->where('grade_level_id', $gradeLevelId);
            })
            ->with(['section.gradeLevel'])
            ->orderBy('id')
            ->get();

        $classOptions = $classes->map(function ($class) {
            return [
                'id' => $class->id,
                'label' => $this->formatClassLabel($class),
            ];
        })->values();

        return response()->json(['classes' => $classOptions]);
    }

    public function flagStudent(FlagStudentRequest $request): \Illuminate\Http\JsonResponse
    {
        $validated = $request->validated();

        $teacher = Teacher::where('user_id', Auth::id())->first();
        if (! $teacher) {
            return response()->json(['success' => false, 'message' => 'Only teachers can flag students.'], 403);
        }

        $student = Student::findOrFail((int) $request->student_id);
        abort_unless($request->user()->can('access', $student), 403, 'This student is not enrolled in any of your classes.');

        $activeSchoolYear = SchoolYear::where('is_active', true)->first();

        StudentIntervention::updateOrCreate(
            [
                'student_id' => (int) $request->student_id,
                'school_year_id' => $activeSchoolYear?->id,
            ],
            [
                'teacher_id' => $teacher->id,
                'status' => StudentIntervention::STATUS_PENDING,
                'remarks' => $request->remarks ?: null,
                'risk_context' => [
                    'risk_label' => $request->risk_label,
                    'forecast_pct' => (float) $request->forecast_pct,
                ],
            ]
        );

        return response()->json(['success' => true, 'message' => 'Student flagged for intervention.']);
    }

    public function mendIntervention(MendInterventionRequest $request, StudentIntervention $intervention): \Illuminate\Http\JsonResponse
    {
        $teacher = Teacher::where('user_id', Auth::id())->first();
        if (! $teacher || (int) $intervention->teacher_id !== (int) $teacher->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
        }

        $validated = $request->validated();

        $intervention->markAsMended($request->remarks ?: null);

        return response()->json(['success' => true, 'message' => 'Intervention marked as mended.']);
    }

    public function reopenIntervention(Request $request, StudentIntervention $intervention): \Illuminate\Http\JsonResponse
    {
        $teacher = Teacher::where('user_id', Auth::id())->first();
        if (! $teacher || (int) $intervention->teacher_id !== (int) $teacher->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
        }

        $intervention->markAsPending();

        return response()->json(['success' => true, 'message' => 'Intervention reopened.']);
    }

    private function resolveAccessibleClassScope(SchoolYear $activeSchoolYear, bool $isTeacherRole, ?Teacher $teacher): array
    {
        if ($isTeacherRole) {
            if (! $teacher) {
                return [
                    'class_ids' => collect(),
                    'mode' => 'none',
                    'can_view_honors' => false,
                    'access_notice' => 'No advisory class handled and no scheduled subjects handled for the current school year.',
                ];
            }

            $advisoryClassIds = Classes::where('teacher_id', $teacher->id)
                ->where('school_year_id', $activeSchoolYear->id)
                ->pluck('id')
                ->unique()
                ->values();

            if ($advisoryClassIds->isNotEmpty()) {
                return [
                    'class_ids' => $advisoryClassIds,
                    'mode' => 'advisory',
                    'can_view_honors' => true,
                    'access_notice' => null,
                ];
            }

            $scheduledClassIds = $teacher->schedules()
                ->whereHas('class', function ($query) use ($activeSchoolYear) {
                    $query->where('school_year_id', $activeSchoolYear->id);
                })
                ->pluck('class_id')
                ->unique()
                ->values();

            if ($scheduledClassIds->isNotEmpty()) {
                return [
                    'class_ids' => $scheduledClassIds,
                    'mode' => 'scheduled',
                    'can_view_honors' => false,
                    'access_notice' => 'No advisory class handled for the current school year. Showing predictions, risk, and top-performing students for scheduled subjects only.',
                ];
            }

            return [
                'class_ids' => collect(),
                'mode' => 'none',
                'can_view_honors' => false,
                'access_notice' => 'No advisory class handled and no scheduled subjects handled for the current school year.',
            ];
        }

        return [
            'class_ids' => Classes::where('school_year_id', $activeSchoolYear->id)
                ->pluck('id')
                ->unique()
                ->values(),
            'mode' => 'all',
            'can_view_honors' => true,
            'access_notice' => null,
        ];
    }

    private function formatClassLabel(Classes $class): string
    {
        if ($class->section && $class->section->name) {
            return $class->section->name;
        }

        return 'Class #'.$class->id;
    }

    private function formatGradeLabel(?GradeLevel $grade): string
    {
        if (! $grade) {
            return 'Unassigned Grade';
        }

        $levelPart = $grade->level ? 'Grade '.$grade->level : null;
        $name = trim((string) $grade->name);

        if ($name && $levelPart) {
            // Avoid repeating "Grade" when the name already includes it
            return stripos($name, 'grade') !== false ? $name : $levelPart.' • '.$name;
        }

        return $name ?: ($levelPart ?? 'Grade '.$grade->id);
    }
}
