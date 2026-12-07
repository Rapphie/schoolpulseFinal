<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\SearchGuardiansRequest;
use App\Http\Requests\Teacher\StoreEnrollmentRequest;
use App\Http\Requests\Teacher\StorePastStudentEnrollmentRequest;
use App\Models\Classes;
use App\Models\Enrollment;
use App\Models\Grade;
use App\Models\GradeLevel;
use App\Models\Guardian;
use App\Models\ReportExport;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\User;
use App\Services\Enrollment\EnrollmentPageDataService;
use App\Services\Reports\ReportExportService;
use App\Services\StudentEnrollmentService;
use App\Services\StudentProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\ValidationException;

class EnrollmentController extends Controller
{
    public function __construct(
        private StudentEnrollmentService $studentEnrollment,
        private EnrollmentPageDataService $enrollmentPageData,
        private ReportExportService $reportExports,
    ) {}

    public function getEnrollmentsByClass(Request $request, Classes $class)
    {
        abort_unless($request->user()->can('access', $class), 403, 'You do not advise or teach a subject in this class.');

        $enrollments = Enrollment::where('class_id', $class->id)->with('student')->get();

        return view('teacher.enrollment.partials.enrollment-table', compact('enrollments', 'class'));
    }

    public function export(Request $request, Classes $class)
    {
        abort_unless($request->user()->can('access', $class), 403, 'You do not advise or teach a subject in this class.');

        $activeSchoolYear = SchoolYear::where('is_active', true)->first();
        $schoolYear = $activeSchoolYear ? $activeSchoolYear->name : 'current';

        $export = $this->reportExports->request(
            (int) Auth::id(),
            ReportExport::TYPE_ENROLLEES,
            [
                'class_id' => (int) $class->id,
                'school_year_id' => (int) $class->school_year_id,
            ],
            "enrollees_SY_{$schoolYear}.xlsx"
        );

        return response()->json(['export' => $this->reportExports->payload($export)], 202);
    }

    public function searchGuardians(SearchGuardiansRequest $request)
    {
        $validated = $request->validated();

        $searchTerm = trim((string) ($validated['q'] ?? ''));
        if (mb_strlen($searchTerm) < 2) {
            return response()->json([
                'guardians' => [],
            ]);
        }

        $guardians = Guardian::query()
            ->whereHas('user', function ($query) use ($searchTerm) {
                $query->where(function ($userQuery) use ($searchTerm) {
                    $userQuery
                        ->where('email', 'like', '%'.$searchTerm.'%')
                        ->orWhere('first_name', 'like', '%'.$searchTerm.'%')
                        ->orWhere('last_name', 'like', '%'.$searchTerm.'%')
                        ->orWhereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", ['%'.$searchTerm.'%']);
                });
            })
            ->with([
                'user:id,first_name,last_name,email',
                'students:id,guardian_id,first_name,last_name',
            ])
            ->limit(10)
            ->get()
            ->map(function (Guardian $guardian): array {
                $firstLinkedStudent = $guardian->students->first();
                $fullName = trim(($guardian->user?->first_name ?? '').' '.($guardian->user?->last_name ?? ''));

                return [
                    'id' => $guardian->id,
                    'first_name' => $guardian->user?->first_name,
                    'last_name' => $guardian->user?->last_name,
                    'full_name' => $fullName ?: $guardian->user?->email,
                    'email' => $guardian->user?->email,
                    'phone' => $guardian->phone,
                    'relationship' => $guardian->relationship,
                    'connected_student' => $firstLinkedStudent
                        ? [
                            'first_name' => $firstLinkedStudent->first_name,
                            'last_name' => $firstLinkedStudent->last_name,
                        ]
                        : null,
                ];
            })
            ->values();

        return response()->json([
            'guardians' => $guardians,
        ]);
    }

    public function index(Request $request)
    {
        $activeSchoolYear = SchoolYear::getRealActive();
        $targetSchoolYearId = $request->input('school_year_id');
        $isAdminContext = $this->isAdminEnrollmentContext();

        // Determine the "current" school year context for the view.
        // If the user selected a year, use it. Otherwise use the active year.
        $currentSchoolYear = $targetSchoolYearId
            ? SchoolYear::find($targetSchoolYearId)
            : $activeSchoolYear;

        $teacher = Auth::user()->teacher ?? null;
        $allSchoolYears = $isAdminContext
            ? SchoolYear::query()->orderBy('start_date', 'desc')->get()
            : SchoolYear::query()
                ->where('is_active', true)
                ->orWhere('is_promotion_open', true)
                ->orderBy('start_date', 'desc')
                ->get();

        if ($allSchoolYears->isEmpty()) {
            $allSchoolYears = SchoolYear::query()->orderBy('start_date', 'desc')->get();
        }

        if (! $currentSchoolYear && $allSchoolYears->isNotEmpty()) {
            $currentSchoolYear = $allSchoolYears->first();
        }

        $isEnrollmentReadOnly = $isAdminContext
            && $currentSchoolYear
            && (! $activeSchoolYear || (int) $currentSchoolYear->id !== (int) $activeSchoolYear->id);

        $teacherEnrollments = collect();
        $classes = collect();
        $studentsToEnroll = collect();
        $previousSchoolYear = null;

        if ($currentSchoolYear) {
            if ($isAdminContext) {
                $teacherEnrollments = Enrollment::where('school_year_id', $currentSchoolYear->id)
                    ->with('class.section.gradeLevel', 'student')
                    ->get()
                    ->groupBy(fn ($e) => $e->class_id);
            } else {
                $teacherEnrollments = $teacher ? Enrollment::where('teacher_id', $teacher->id)
                    ->where('school_year_id', $currentSchoolYear->id)
                    ->with('class.section.gradeLevel', 'student')
                    ->get()
                    ->groupBy(fn ($e) => $e->class_id) : collect();
            }

            $classes = Classes::where('school_year_id', $currentSchoolYear->id)
                ->with('section.gradeLevel')
                ->withCount('enrollments')
                ->get()
                ->sortBy('section.gradeLevel.level');

            // Get the school year that ended immediately before the current school year started
            // This ensures we get the chronologically previous year, not just any inactive year
            $previousSchoolYear = SchoolYear::where('id', '!=', $currentSchoolYear->id)
                ->where('end_date', '<', $currentSchoolYear->start_date)
                ->orderBy('end_date', 'desc')
                ->first();

            // Get the highest grade level (Grade 6) - students who completed this have graduated
            $highestGradeLevel = GradeLevel::orderBy('level', 'desc')->first();

            // 1. Get students from the previous school year who are not enrolled in current year
            $previousYearStudents = collect();
            if ($previousSchoolYear) {
                $previousYearStudents = Student::whereDoesntHave('enrollments', function ($query) use ($currentSchoolYear) {
                    $query->where('school_year_id', $currentSchoolYear->id);
                })->whereHas('enrollments', function ($query) use ($previousSchoolYear) {
                    $query->where('school_year_id', $previousSchoolYear->id);
                })->with(['profiles.gradeLevel', 'profiles.schoolYear', 'guardian.user', 'enrollments.class.section.gradeLevel', 'enrollments.schoolYear'])->get();
            }

            // 2. Get students with profiles in the CURRENT school year who are NOT enrolled in the current school year
            // This includes students who have a profile for the active year but were never enrolled or dropped
            $unenrolledProfileStudents = Student::whereDoesntHave('enrollments', function ($query) use ($currentSchoolYear) {
                $query->where('school_year_id', $currentSchoolYear->id);
            })->whereHas('profiles', function ($query) use ($currentSchoolYear) {
                // Has a profile for the current/active school year
                $query->where('school_year_id', $currentSchoolYear->id);
            })->with(['profiles.gradeLevel', 'profiles.schoolYear', 'guardian.user', 'enrollments.class.section.gradeLevel', 'enrollments.schoolYear'])->get();

            // 3. Also include students who exist but have NO enrollments at all (created but never enrolled)
            // Only include those who have a profile in the current school year
            $neverEnrolledStudents = Student::whereDoesntHave('enrollments')
                ->whereHas('profiles', function ($query) use ($currentSchoolYear) {
                    $query->where('school_year_id', $currentSchoolYear->id);
                })
                ->with([
                    'profiles.gradeLevel',
                    'profiles.schoolYear',
                    'guardian.user',
                    'enrollments.class.section.gradeLevel',
                    'enrollments.schoolYear',
                ])
                ->get();

            // Merge all three collections and remove duplicates
            $studentsToEnroll = $previousYearStudents
                ->merge($unenrolledProfileStudents)
                ->merge($neverEnrolledStudents)
                ->unique('id');

            // Filter out students whose last profile was at the highest grade level (graduated)
            if ($highestGradeLevel) {
                $studentsToEnroll = $studentsToEnroll->filter(function ($student) use ($highestGradeLevel) {
                    // Get the most recent profile by school year
                    $lastProfile = $student->profiles->sortByDesc('school_year_id')->first();

                    // If the student's last profile was at the highest grade level, check if they graduated
                    if ($lastProfile && $lastProfile->grade_level_id === $highestGradeLevel->id) {
                        // Students who dropped, retained, pending, or enrolled can still be re-enrolled
                        // Only exclude those who were promoted (graduated)
                        return in_array($lastProfile->status, ['dropped', 'retained', 'enrolled', 'pending']);
                    }

                    return true;
                });
            }

            // Sort students by last name, then first name
            $studentsToEnroll = $studentsToEnroll->sortBy([
                ['last_name', 'asc'],
                ['first_name', 'asc'],
            ])->values();
        }

        $wizardErrors = $request->session()->get('errors') ?? new ViewErrorBag;

        return view('teacher.enrollment.index', [
            'classes' => $classes,
            'students' => $studentsToEnroll,
            'teacherEnrollments' => $teacherEnrollments,
            'currentSchoolYear' => $currentSchoolYear,
            'previousSchoolYear' => $previousSchoolYear ?? null,
            'gradeLevels' => GradeLevel::orderBy('level')->get(),
            'error' => ! $currentSchoolYear ? 'No school year found.' : null,
            'currentTeacherId' => $teacher?->id,
            'allSchoolYears' => $allSchoolYears,
            'activeSchoolYearId' => $activeSchoolYear?->id,
            'isAdminEnrollmentContext' => $isAdminContext,
            'enrollmentIndexRoute' => $this->getEnrollmentRouteName('index'),
            'enrollmentExportAllRoute' => $this->getEnrollmentRouteName('exportAll'),
            'enrollmentExportMineRoute' => $isAdminContext ? $this->getEnrollmentRouteName('exportMine') : null,
            'enrollmentStoreRoute' => $this->getEnrollmentRouteName('store'),
            'enrollmentStorePastStudentRoute' => $this->getEnrollmentRouteName('storePastStudent'),
            'guardianSearchRoute' => $this->getEnrollmentRouteName('guardianSearch'),
            'isEnrollmentReadOnly' => $isEnrollmentReadOnly,
            'enrollmentOwnerLabel' => 'My Enrollments',
            // Wizard state restored after a failed submission.
            'oldWizardInput' => $this->enrollmentPageData->oldWizardInput($request->old()),
            'wizardErrorHints' => $this->enrollmentPageData->wizardErrorHints($wizardErrors),
            // Aggregate strip above the wizard.
            'quickStats' => $this->enrollmentPageData->quickStats(
                $studentsToEnroll,
                $classes,
                $teacherEnrollments,
            ),
            // Payload consumed by resources/js/pages/enrollment/index.js.
            'pageData' => [
                'allStudents' => $this->enrollmentPageData->studentsPayload(
                    $studentsToEnroll,
                    $activeSchoolYear?->id
                ),
                'allClasses' => $this->enrollmentPageData->classesPayload($classes),
                'isEnrollmentReadOnly' => (bool) $isEnrollmentReadOnly,
                'currentTeacherId' => $teacher?->id,
                'guardianSearchUrl' => route($this->getEnrollmentRouteName('guardianSearch')),
                'previousSchoolYearId' => $previousSchoolYear?->id,
                'storeUrl' => route($this->getEnrollmentRouteName('store')),
                'storePastStudentUrl' => route($this->getEnrollmentRouteName('storePastStudent')),
            ],
        ]);
    }

    public function store(StoreEnrollmentRequest $request, ?Classes $class = null)
    {
        // 1. Validate all the fields from the "Enroll New Student" modal
        $validated = $request->validated();
        $useExistingGuardian = (bool) ($validated['use_existing_guardian'] ?? false);

        // Resolve the class via route-model binding or fallback to validated class_id
        $resolvedClass = $class && $class->exists ? $class : Classes::findOrFail($validated['class_id']);

        // Ensure class has a valid school year
        if (! $resolvedClass->school_year_id) {
            return redirect()->back()->withInput()->with('error', 'Selected class does not represent a valid school year.');
        }

        if ($response = $this->denyAdminEnrollmentForNonActiveSchoolYear((int) $resolvedClass->school_year_id)) {
            return $response;
        }

        // Determine enrollment status (default to 'enrolled')
        $enrollmentStatus = $validated['enrollment_status'] ?? Enrollment::STATUS_ENROLLED;
        $enrollmentTeacherId = $this->resolveEnrollmentTeacherId($resolvedClass);

        if (! $enrollmentTeacherId && ! $this->isAdminEnrollmentContext()) {
            return redirect()->back()->withInput()->with('error', 'Selected class has no assigned adviser. Please assign an adviser first.');
        }

        try {
            $outcome = $this->studentEnrollment->enrollNewStudent(
                $validated,
                function (Guardian $guardian, Student $student) use ($resolvedClass, $enrollmentTeacherId, $enrollmentStatus) {
                    (new StudentProfileService)->createEnrollmentWithProfile([
                        'student_id' => $student->id,
                        'class_id' => $resolvedClass->id,
                        'school_year_id' => $resolvedClass->school_year_id,
                        'teacher_id' => $enrollmentTeacherId,
                        'enrolled_by_user_id' => Auth::id(),
                        'status' => $enrollmentStatus,
                    ]);
                }
            );

            $statusLabel = $enrollmentStatus === 'transferred' ? ' (Transferee)' : '';
            $successMessage = 'Student enrolled successfully'.$statusLabel.'.'.$outcome->guardianReuseSuffix();

            return redirect()->back()->with('success', $successMessage);
        } catch (ValidationException $exception) {
            return redirect()->back()->withErrors($exception->validator)->withInput();
        } catch (\Throwable $th) {
            return redirect()->back()->withInput()->with('error', 'Error student enrolment failed.'.$th->getMessage());
        }
    }

    public function storePastStudent(StorePastStudentEnrollmentRequest $request)
    {
        $indexRoute = $this->getEnrollmentRouteName('index');
        $indexRouteParameters = [];

        if ($request->filled('class_id')) {
            $requestedClassSchoolYearId = Classes::query()
                ->whereKey($request->input('class_id'))
                ->value('school_year_id');
            if ($requestedClassSchoolYearId) {
                $indexRouteParameters = ['school_year_id' => $requestedClassSchoolYearId];
            }
        }

        // student_id can be a single id or comma-separated list.\n        $validated = $request->validated();

        try {
            $class = Classes::findOrFail($request->class_id);
            $schoolYear = $class->schoolYear;
            $indexRouteParameters = ['school_year_id' => $class->school_year_id];

            if ($response = $this->denyAdminEnrollmentForNonActiveSchoolYear((int) $class->school_year_id)) {
                return $response;
            }

            if (! $schoolYear || (! $schoolYear->is_active && ! $schoolYear->is_promotion_open)) {
                return redirect()->route($indexRoute, $indexRouteParameters)->withInput()->with('error', 'Enrollment for this school year is not open.');
            }

            $studentType = strtolower((string) $request->input('student_type', 'returning'));
            if ($studentType === '') {
                $studentType = 'returning';
            }

            // Pending-profile enrollment branch ("enroll"): allow only in the active school year.
            $isPendingProfileEnrollment = $studentType === 'enroll';
            // Returning/past enrollment branch ("returning" or missing): promotion must be open.
            $isReturningEnrollment = $studentType === 'returning';

            $activeSchoolYearId = SchoolYear::getRealActive()?->id;
            $isTargetSchoolYearActive = $activeSchoolYearId && (int) $class->school_year_id === (int) $activeSchoolYearId;

            if ($isPendingProfileEnrollment && ! $isTargetSchoolYearActive) {
                return redirect()->route($indexRoute, $indexRouteParameters)->withInput()->with('error', 'Pending-profile enrollment is only allowed for the current active school year.');
            }

            if ($isReturningEnrollment && ! $schoolYear->is_promotion_open) {
                return redirect()->route($indexRoute, $indexRouteParameters)->withInput()->with('error', 'Promotion must be enabled to enroll past students.');
            }

            // Parse student IDs (can be single ID or comma-separated list)
            $studentIds = array_filter(array_map('intval', explode(',', $request->student_id)));

            if (empty($studentIds)) {
                return redirect()->route($indexRoute, $indexRouteParameters)->withInput()->with('error', 'No valid students selected.');
            }

            // Parse student updates if provided
            $studentUpdates = [];
            if ($request->student_updates) {
                $studentUpdates = json_decode($request->student_updates, true) ?? [];
            }

            // Get enrollment status (default to 'enrolled' for returning students)
            $enrollmentStatus = $request->enrollment_status ?? Enrollment::STATUS_ENROLLED;

            $class = Classes::findOrFail($request->class_id);

            // We determine the target school year from the class itself.
            $targetSchoolYearId = $class->school_year_id;

            // Check capacity
            $currentEnrolled = $class->enrollments()->count();
            $availableSlots = $class->capacity - $currentEnrolled;

            if (count($studentIds) > $availableSlots) {
                return redirect()->route($indexRoute, $indexRouteParameters)
                    ->withInput()
                    ->with('error', "Not enough slots available. Class has {$availableSlots} slots but trying to enroll ".count($studentIds).' students.');
            }

            $profileService = new StudentProfileService;
            $teacherId = $this->resolveEnrollmentTeacherId($class);
            if (! $teacherId && ! $this->isAdminEnrollmentContext()) {
                return redirect()->route($indexRoute, $indexRouteParameters)->withInput()->with('error', 'Selected class has no assigned adviser. Please assign an adviser first.');
            }
            $enrolledCount = 0;
            $skippedCount = 0;
            $updatedCount = 0;
            $errors = [];

            DB::transaction(function () use ($studentIds, $studentUpdates, $class, $targetSchoolYearId, $profileService, $teacherId, $enrollmentStatus, &$enrolledCount, &$skippedCount, &$updatedCount, &$errors) {
                foreach ($studentIds as $studentId) {
                    $student = Student::find($studentId);
                    if (! $student) {
                        $errors[] = "Student ID {$studentId} not found";

                        continue;
                    }

                    // Check if the student is already enrolled in the target school year
                    $isAlreadyEnrolled = $student->enrollments()->where('school_year_id', $targetSchoolYearId)->exists();
                    if ($isAlreadyEnrolled) {
                        $skippedCount++;
                        $errors[] = "{$student->first_name} {$student->last_name} is already enrolled";

                        continue;
                    }

                    // Apply student updates if provided
                    if (isset($studentUpdates[$studentId]) && ! empty($studentUpdates[$studentId])) {
                        // ...existing code...
                        $updates = $studentUpdates[$studentId];

                        // Update student fields
                        $studentFields = ['first_name', 'last_name', 'lrn', 'gender', 'birthdate', 'address'];
                        $studentData = [];
                        foreach ($studentFields as $field) {
                            if (isset($updates[$field]) && $updates[$field] !== '') {
                                $studentData[$field] = $updates[$field];
                            }
                        }
                        if (! empty($studentData)) {
                            $student->update($studentData);
                        }

                        // Update guardian fields
                        $guardianFields = ['guardian_first_name', 'guardian_last_name', 'guardian_email', 'guardian_phone', 'guardian_relationship'];
                        $hasGuardianUpdates = false;
                        foreach ($guardianFields as $field) {
                            if (isset($updates[$field]) && $updates[$field] !== '') {
                                $hasGuardianUpdates = true;
                                break;
                            }
                        }

                        if ($hasGuardianUpdates && $student->guardian) {
                            $guardian = $student->guardian;
                            $guardianUser = $guardian->user;

                            // Update guardian user
                            if ($guardianUser) {
                                $userUpdates = [];
                                if (isset($updates['guardian_first_name']) && $updates['guardian_first_name'] !== '') {
                                    $userUpdates['first_name'] = $updates['guardian_first_name'];
                                }
                                if (isset($updates['guardian_last_name']) && $updates['guardian_last_name'] !== '') {
                                    $userUpdates['last_name'] = $updates['guardian_last_name'];
                                }
                                if (isset($updates['guardian_email']) && $updates['guardian_email'] !== '') {
                                    $userUpdates['email'] = $updates['guardian_email'];
                                }
                                if (! empty($userUpdates)) {
                                    $guardianUser->update($userUpdates);
                                }
                            }

                            // Update guardian record
                            $guardianUpdates = [];
                            if (isset($updates['guardian_phone']) && $updates['guardian_phone'] !== '') {
                                $guardianUpdates['phone'] = $updates['guardian_phone'];
                            }
                            if (isset($updates['guardian_relationship']) && $updates['guardian_relationship'] !== '') {
                                $guardianUpdates['relationship'] = $updates['guardian_relationship'];
                            }
                            if (! empty($guardianUpdates)) {
                                $guardian->update($guardianUpdates);
                            }
                        }

                        $updatedCount++;
                    }

                    // Create the new enrollment record with linked student profile
                    $profileService->createEnrollmentWithProfile([
                        'student_id' => $student->id,
                        'class_id' => $class->id,
                        'school_year_id' => $targetSchoolYearId,
                        'teacher_id' => $teacherId,
                        'enrolled_by_user_id' => Auth::id(),
                        'enrollment_date' => now(),
                        'status' => $enrollmentStatus,
                    ]);

                    $enrolledCount++;
                }
            });

            // Build success message
            $message = "{$enrolledCount} student(s) enrolled successfully!";
            if ($updatedCount > 0) {
                $message .= " ({$updatedCount} student(s) updated)";
            }
            if ($skippedCount > 0) {
                $message .= " ({$skippedCount} skipped - already enrolled)";
            }

            return redirect()->route($indexRoute, $indexRouteParameters)->with('success', $message);
        } catch (\Throwable $e) {
            return redirect()->route($indexRoute, $indexRouteParameters)->withInput()->with('error', 'Failed to enroll students: '.$e->getMessage());
        }
    }

    public function exportAll()
    {
        if ($this->isAdminEnrollmentContext()) {
            $schoolYearId = request()->integer('school_year_id');
            if (! $schoolYearId) {
                $schoolYearId = SchoolYear::getRealActive()?->id;
            }

            $schoolYearName = $schoolYearId ? optional(SchoolYear::find($schoolYearId))->name : 'current';
            $fileName = 'all_enrollees_SY_'.str_replace(' ', '_', $schoolYearName).'.xlsx';

            $export = $this->reportExports->request(
                (int) Auth::id(),
                ReportExport::TYPE_ENROLLEES,
                ['school_year_id' => $schoolYearId ? (int) $schoolYearId : null],
                $fileName
            );

            return response()->json(['export' => $this->reportExports->payload($export)], 202);
        }

        $teacher = Auth::user()->teacher;
        if (! $teacher) {
            return redirect()->back()->with('error', 'Teacher profile not found.');
        }

        $activeSchoolYear = SchoolYear::where('is_active', true)->first();
        $schoolYear = $activeSchoolYear ? $activeSchoolYear->name : 'current';
        $fileName = "{$teacher->user->last_name}_All_Enrollees_SY_{$schoolYear}.xlsx";

        $export = $this->reportExports->request(
            (int) Auth::id(),
            ReportExport::TYPE_TEACHER_ENROLLEES,
            ['teacher_id' => (int) $teacher->id],
            $fileName
        );

        return response()->json(['export' => $this->reportExports->payload($export)], 202);
    }

    public function exportMine()
    {
        if (! $this->isAdminEnrollmentContext()) {
            return redirect()->back()->with('error', 'Only admins can download this report.');
        }

        $adminUserId = Auth::id();
        $activeSchoolYear = SchoolYear::getRealActive();

        if (! $activeSchoolYear) {
            return redirect()->back()->with('error', 'No active school year found.');
        }

        $fileName = 'admin_'.$adminUserId.'_enrollees_SY_'.str_replace(' ', '_', $activeSchoolYear->name).'.xlsx';

        $export = $this->reportExports->request(
            (int) $adminUserId,
            ReportExport::TYPE_ENROLLEES,
            [
                'school_year_id' => (int) $activeSchoolYear->id,
                'enrolled_by_user_id' => (int) $adminUserId,
            ],
            $fileName
        );

        return response()->json(['export' => $this->reportExports->payload($export)], 202);
    }

    private function isAdminEnrollmentContext(): bool
    {
        return (bool) (Auth::user()?->hasRole('admin'));
    }

    private function getEnrollmentRouteName(string $action): string
    {
        if ($this->isAdminEnrollmentContext()) {
            return match ($action) {
                'index' => 'admin.enrollment.index',
                'exportAll' => 'admin.enrollment.exportAll',
                'exportMine' => 'admin.enrollment.exportMine',
                'guardianSearch' => 'admin.enrollment.guardian.search',
                'store' => 'admin.enrollment.page.store',
                'storePastStudent' => 'admin.enrollment.page.storePastStudent',
                default => 'admin.enrollment.index',
            };
        }

        return match ($action) {
            'guardianSearch' => 'teacher.enrollment.guardian.search',
            default => 'teacher.enrollment.'.$action,
        };
    }

    private function resolveEnrollmentTeacherId(?Classes $class = null): ?int
    {
        $authenticatedTeacherId = Auth::user()?->teacher?->id;
        if ($authenticatedTeacherId) {
            return $authenticatedTeacherId;
        }

        return $class?->teacher_id;
    }

    private function denyAdminEnrollmentForNonActiveSchoolYear(int $schoolYearId): ?RedirectResponse
    {
        if (! $this->isAdminEnrollmentContext()) {
            return null;
        }

        $activeSchoolYearId = SchoolYear::getRealActive()?->id;

        if (! $activeSchoolYearId || (int) $schoolYearId === (int) $activeSchoolYearId) {
            return null;
        }

        return redirect()
            ->route('admin.enrollment.index', ['school_year_id' => $schoolYearId])
            ->withInput()
            ->with('error', 'Enrollment is view-only for non-active school years. Select the current active school year to enroll.');
    }
}
