<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\GetAttendanceStudentsRequest;
use App\Http\Requests\Teacher\SaveAttendanceRequest;
use App\Http\Requests\Teacher\UpdateAttendanceStatusRequest;
use App\Mail\AbsentAlertMail;
use App\Models\Attendance;
use App\Models\Classes;
use App\Models\Enrollment;
use App\Models\Schedule;
use App\Models\SchoolYear;
use App\Models\SchoolYearQuarter;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Services\QuarterLockService;
use App\Support\Quarters;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class TeacherAttendanceController extends Controller
{
    public function __construct(
        private QuarterLockService $quarterLockService
    ) {}

    /**
     * Display the take attendance page.
     */
    public function takeAttendance()
    {
        try {
            $userId = Auth::user()->id;
            $teacher = Teacher::where('user_id', $userId)->firstOrFail();
            $teacherId = $teacher->id;

            $activeSchoolYear = SchoolYear::active()->first();

            if (! $activeSchoolYear) {
                return redirect()->back()->with('error', 'Unable to load attendance page because no active school year is set.');
            }

            $activeQuarter = SchoolYearQuarter::where('school_year_id', $activeSchoolYear->id)
                ->current()
                ->first();

            $quarterLockContext = $this->quarterLockService->contextForSchoolYear((int) $activeSchoolYear->id);
            $activeQuarterLockInfo = null;
            if ($activeQuarter) {
                $activeQuarterLockInfo = $quarterLockContext['quarterLocks'][(int) $activeQuarter->quarter] ?? null;
            }
            $isActiveQuarterLocked = (bool) ($activeQuarterLockInfo['is_locked'] ?? false);
            $activeQuarterLockReason = $activeQuarterLockInfo['lock_reason_label'] ?? null;

            // A teacher can take attendance for any class they advise or any
            // class where they handle a scheduled subject.
            $sections = Classes::query()
                ->where('school_year_id', $activeSchoolYear->id)
                ->where(function (Builder $query) use ($teacherId) {
                    $query->where('teacher_id', $teacherId)
                        ->orWhereHas('schedules', function (Builder $scheduleQuery) use ($teacherId) {
                            $scheduleQuery->where('schedules.teacher_id', $teacherId);
                        });
                })
                ->with(['section.gradeLevel'])
                ->get();

            return view('teacher.attendance.take', compact('sections', 'teacherId', 'activeQuarter', 'isActiveQuarterLocked', 'activeQuarterLockReason'));
        } catch (Throwable $e) {
            Log::error('TeacherAttendanceController@takeAttendance error: '.$e->getMessage(), ['exception' => $e]);

            return redirect()->back()->with('error', 'Unable to load attendance page right now. Please try again.');
        }
    }

    /**
     * Display attendance records.
     */
    public function attendanceRecords()
    {
        try {
            $userId = Auth::id();
            $teacher = Teacher::where('user_id', $userId)->firstOrFail();
            $teacherId = $teacher->id;
            $activeSchoolYear = SchoolYear::active()->first();

            if (! $activeSchoolYear) {
                return redirect()->back()->with('error', 'No active school year found.');
            }

            $attendanceRecords = Attendance::where('attendances.teacher_id', $teacherId)
                ->where('attendances.school_year_id', $activeSchoolYear->id)
                ->leftJoin('student_profiles', 'attendances.student_profile_id', '=', 'student_profiles.id')
                ->join('students', DB::raw('COALESCE(attendances.student_id, student_profiles.student_id)'), '=', 'students.id')
                ->join('classes', 'attendances.class_id', '=', 'classes.id')
                ->join('sections', 'classes.section_id', '=', 'sections.id')
                ->join('grade_levels', 'sections.grade_level_id', '=', 'grade_levels.id')
                ->join('subjects', 'attendances.subject_id', '=', 'subjects.id')
                ->select(
                    'attendances.id',
                    'attendances.date',
                    'attendances.status',
                    'students.first_name',
                    'students.last_name',
                    'sections.name as section_name',
                    'grade_levels.name as grade_level_name',
                    'subjects.name as subject_name',
                    'attendances.class_id'
                )
                ->orderBy('attendances.date', 'desc')
                ->orderBy('students.last_name', 'asc')
                ->limit(500)
                ->get();

            $teacherSchedules = Schedule::where('teacher_id', $teacherId)
                ->whereHas('class', function ($q) use ($activeSchoolYear) {
                    $q->where('school_year_id', $activeSchoolYear->id);
                })
                ->with(['class.section.gradeLevel', 'subject'])
                ->get();

            $gradeLevels = $teacherSchedules->pluck('class.section.gradeLevel')->filter()->unique('id')->values();
            $sections = $teacherSchedules->pluck('class.section')->filter()->unique('id')->values();
            $subjects = $teacherSchedules->pluck('subject')->filter()->unique('id')->values();

            $teacherClasses = Classes::where('teacher_id', $teacherId)
                ->with('section')
                ->get();

            $defaultSummaryDateTo = Carbon::today()->toDateString();
            $defaultSummaryDateFrom = Carbon::today()->subDays(13)->toDateString();

            return view('teacher.attendance.records', compact(
                'gradeLevels',
                'subjects',
                'sections',
                'attendanceRecords',
                'teacherClasses',
                'defaultSummaryDateFrom',
                'defaultSummaryDateTo'
            ));
        } catch (Throwable $e) {
            Log::error('TeacherAttendanceController@attendanceRecords error: '.$e->getMessage(), ['exception' => $e]);

            return redirect()->back()->with('error', 'Unable to load attendance records: '.$e->getMessage());
        }
    }

    /**
     * Get students for a section.
     */
    public function getStudents(GetAttendanceStudentsRequest $request)
    {
        try {
            $validated = $request->validated();

            $activeSchoolYear = SchoolYear::active()->first();
            if (! $activeSchoolYear) {
                return response()->json(['message' => 'No active school year found.'], 400);
            }

            $teacher = Teacher::where('user_id', Auth::id())->firstOrFail();
            $class = $this->resolveClassForSection((int) $request->input('section_id'), (int) $activeSchoolYear->id);

            if (! $class) {
                return $this->validationErrorResponse(
                    'The selected section is not available for the active school year.',
                    'section_id'
                );
            }

            $isAllDay = $request->input('subject_id') === 'all';
            $subject = null;
            $schedule = null;

            if ($isAllDay) {
                if (! $this->isAdviserForClass($teacher, $class)) {
                    return $this->validationErrorResponse(
                        'All-subject attendance is only allowed for your advisory class.',
                        'subject_id'
                    );
                }
            } else {
                $subjectId = (int) $request->input('subject_id');
                $subject = Subject::find($subjectId);

                if (! $subject) {
                    return $this->validationErrorResponse('The selected subject is invalid.', 'subject_id');
                }

                $schedule = Schedule::where([
                    'class_id' => $class->id,
                    'subject_id' => $subjectId,
                    'teacher_id' => $teacher->id,
                ])->first();

                if (! $schedule) {
                    return $this->validationErrorResponse(
                        'You are not scheduled to handle this subject for the selected section.',
                        'subject_id'
                    );
                }
            }

            $date = $request->input('date');

            $students = Student::query()
                ->select(['id', 'student_id', 'lrn', 'first_name', 'last_name', 'gender'])
                ->whereIn('id', function ($query) use ($class, $activeSchoolYear) {
                    $query->select('student_id')
                        ->from('enrollments')
                        ->where('class_id', $class->id)
                        ->where('school_year_id', $activeSchoolYear->id);
                })->orderBy('last_name')->orderBy('first_name')->get();

            $studentIds = $students->pluck('id')->toArray();
            $profileMap = \App\Models\StudentProfile::whereIn('student_id', $studentIds)
                ->where('school_year_id', $activeSchoolYear->id)
                ->pluck('id', 'student_id')
                ->toArray();
            $studentIdByProfileId = array_flip($profileMap);

            $profileIds = array_values($profileMap);

            $existingAttendanceQuery = Attendance::where([
                'date' => $date,
                'class_id' => $class->id,
                'school_year_id' => $activeSchoolYear->id,
            ]);

            if (! $isAllDay && $subject) {
                $existingAttendanceQuery->where('subject_id', $subject->id);
            }

            $existingAttendanceQuery->where(function ($q) use ($studentIds, $profileIds) {
                $q->whereIn('student_id', $studentIds);
                if (! empty($profileIds)) {
                    $q->orWhereIn('student_profile_id', $profileIds);
                }
            });

            $existingAttendanceRows = $existingAttendanceQuery->get();

            $attendance = [];
            foreach ($existingAttendanceRows as $att) {
                $resolvedStudentId = $att->student_id;
                if (! $resolvedStudentId && $att->student_profile_id) {
                    $resolvedStudentId = $studentIdByProfileId[$att->student_profile_id] ?? null;
                }
                if ($resolvedStudentId) {
                    if (! isset($attendance[$resolvedStudentId])) {
                        $attendance[$resolvedStudentId] = [
                            'status' => $att->status,
                            // attendances has no remarks column; kept for the
                            // JSON contract consumed by attendance/take.js.
                            'remarks' => null,
                        ];
                    }
                }
            }

            $formattedStudents = [];
            foreach ($students as $student) {
                $formattedStudents[] = [
                    'id' => $student->id,
                    'student_id' => $student->student_id ?? $student->lrn ?? 'N/A',
                    'name' => $student->full_name ?? $student->name,
                    'gender' => $student->gender,
                    'attendance' => $attendance[$student->id] ?? null,
                ];
            }

            $warning = null;
            if ($isAllDay && $this->isGradeFourToSixClass($class)) {
                $warning = 'All-subject attendance marks all scheduled class subjects, including those not handled by you.';
            }

            return response()->json([
                'section' => $class->section,
                'class_id' => $class->id,
                'subject' => $isAllDay ? ['name' => 'All Scheduled Subjects', 'code' => 'MULTIPLE'] : $subject,
                'schedule' => $schedule,
                'students' => $formattedStudents,
                'warning' => $warning,
            ]);
        } catch (Throwable $e) {
            Log::error('TeacherAttendanceController@getStudents error: '.$e->getMessage(), ['exception' => $e]);

            return response()->json(['success' => false, 'message' => 'Unable to retrieve students right now. Please try again.'], 500);
        }
    }

    /**
     * Save attendance for multiple students.
     */
    public function saveAttendance(SaveAttendanceRequest $request)
    {
        try {
            $validated = $request->validated();

            $userId = Auth::id();
            $teacher = Teacher::where('user_id', $userId)->firstOrFail();
            $teacherId = $teacher->id;
            $activeSchoolYear = SchoolYear::active()->first();

            if (! $activeSchoolYear) {
                return response()->json(['message' => 'No active school year found.'], 400);
            }

            $class = $this->resolveClassForSection((int) $validated['section_id'], (int) $activeSchoolYear->id);
            if (! $class) {
                return $this->validationErrorResponse(
                    'The selected section is not available for the active school year.',
                    'section_id'
                );
            }

            $isAllDay = $validated['subject_id'] === 'all';
            $isAdviser = $this->isAdviserForClass($teacher, $class);

            if ($isAllDay && ! $isAdviser) {
                return $this->validationErrorResponse(
                    'All-subject attendance is only allowed for your advisory class.',
                    'subject_id'
                );
            }

            $quarterInt = Quarters::tryFromValue((string) $validated['quarter']);
            $quarterNumber = $quarterInt ?? (int) filter_var($request->input('quarter'), FILTER_SANITIZE_NUMBER_INT);

            if ($this->quarterLockService->isLocked((int) $activeSchoolYear->id, $quarterNumber)) {
                return response()->json([
                    'success' => false,
                    'message' => 'This quarter is locked. Attendance changes are disabled.',
                ], 423);
            }

            $subjectIds = [];
            if ($isAllDay) {
                $subjectIds = $this->resolveAllDaySubjectIdsForClass($class, $validated['date']);
            } else {
                $subjectId = (int) $validated['subject_id'];
                $subjectExists = Subject::where('id', $subjectId)->exists();

                if (! $subjectExists) {
                    return $this->validationErrorResponse('The selected subject is invalid.', 'subject_id');
                }

                $isTeacherScheduledForSubject = Schedule::where('class_id', $class->id)
                    ->where('subject_id', $subjectId)
                    ->where('teacher_id', $teacherId)
                    ->exists();

                if (! $isTeacherScheduledForSubject) {
                    return $this->validationErrorResponse(
                        'You are not scheduled to handle this subject for the selected section.',
                        'subject_id'
                    );
                }

                $subjectIds = [$subjectId];
            }

            if (empty($subjectIds)) {
                return response()->json(['message' => 'No scheduled subjects found for the selected class.'], 400);
            }

            $statusArray = $request->input('status', []);
            $enrolledStudentIds = Enrollment::query()
                ->where('class_id', $class->id)
                ->where('school_year_id', $activeSchoolYear->id)
                ->pluck('student_id')
                ->map(fn ($studentId) => (int) $studentId)
                ->all();

            $validStudentLookup = array_fill_keys($enrolledStudentIds, true);
            $studentProfileIdByStudentId = \App\Models\StudentProfile::query()
                ->whereIn('student_id', $enrolledStudentIds)
                ->where('school_year_id', $activeSchoolYear->id)
                ->pluck('id', 'student_id')
                ->map(fn ($profileId) => (int) $profileId)
                ->all();

            $now = now();
            $attendanceRows = [];
            $absentStudentIds = [];

            foreach ($statusArray as $studentId => $status) {
                if (! is_numeric($studentId)) {
                    continue;
                }

                $studentId = (int) $studentId;
                if (! isset($validStudentLookup[$studentId])) {
                    continue;
                }

                $studentProfileId = $studentProfileIdByStudentId[$studentId] ?? null;

                foreach ($subjectIds as $subjectId) {
                    $attendanceRows[] = [
                        'student_id' => $studentId,
                        'subject_id' => $subjectId,
                        'class_id' => $class->id,
                        'date' => $validated['date'],
                        'quarter' => $validated['quarter'],
                        'quarter_int' => $quarterInt,
                        'school_year_id' => $activeSchoolYear->id,
                        'status' => $status,
                        'teacher_id' => $teacherId,
                        'student_profile_id' => $studentProfileId,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                if ($status === Attendance::STATUS_ABSENT) {
                    $absentStudentIds[] = $studentId;
                }
            }

            // One upsert for the whole roster/subject matrix instead of an
            // updateOrCreate round-trip per student per subject.
            if ($attendanceRows !== []) {
                Attendance::upsert(
                    $attendanceRows,
                    ['student_id', 'subject_id', 'date', 'school_year_id'],
                    ['class_id', 'quarter', 'quarter_int', 'status', 'teacher_id', 'student_profile_id', 'updated_at']
                );
            }

            // Only an "absent" mark can create a new consecutive-absence
            // alert, so the two-per-student checks are skipped otherwise.
            foreach ($absentStudentIds as $absentStudentId) {
                $this->checkAbsences($absentStudentId, $teacherId);
            }

            $responsePayload = [
                'success' => true,
                'message' => 'Attendance saved successfully for '.(count($subjectIds)).' subjects.',
            ];

            if ($isAllDay && $isAdviser && $this->isGradeFourToSixClass($class)) {
                $responsePayload['warning'] = 'All-subject attendance marks all scheduled class subjects, including those not handled by you.';
            }

            return response()->json($responsePayload);
        } catch (Throwable $e) {
            Log::error('TeacherAttendanceController@saveAttendance error: '.$e->getMessage(), ['exception' => $e]);

            return response()->json(['success' => false, 'message' => 'Unable to save attendance right now. Please try again.'], 500);
        }
    }

    /**
     * Update a single attendance record.
     */
    public function updateAttendance(UpdateAttendanceStatusRequest $request, $id)
    {
        $validated = $request->validated();

        $attendance = Attendance::findOrFail($id);
        abort_unless($request->user()->can('manage', $attendance), 403, 'You can only modify attendance records you created.');

        try {
            if ($this->quarterLockService->isLocked((int) $attendance->school_year_id, (int) $attendance->quarter)) {
                return redirect()->route('teacher.attendance.records')->with('error', 'This quarter is locked. Attendance changes are disabled.');
            }

            $attendance->status = $request->input('status');
            $attendance->save();

            return redirect()->route('teacher.attendance.records')->with('success', 'Attendance record updated successfully.');
        } catch (Throwable $e) {
            Log::error('TeacherAttendanceController@updateAttendance error: '.$e->getMessage(), ['exception' => $e]);

            return redirect()->route('teacher.attendance.records')->with('error', 'Unable to update attendance: '.$e->getMessage());
        }
    }

    /**
     * Delete a single attendance record.
     */
    public function destroyAttendance(Request $request, $id)
    {
        $attendance = Attendance::findOrFail($id);
        abort_unless($request->user()->can('manage', $attendance), 403, 'You can only modify attendance records you created.');

        try {
            if ($this->quarterLockService->isLocked((int) $attendance->school_year_id, (int) $attendance->quarter)) {
                return redirect()->route('teacher.attendance.records')->with('error', 'This quarter is locked. Attendance changes are disabled.');
            }

            $attendance->delete();

            return redirect()->route('teacher.attendance.records')->with('success', 'Attendance record deleted successfully.');
        } catch (Throwable $e) {
            Log::error('TeacherAttendanceController@destroyAttendance error: '.$e->getMessage(), ['exception' => $e]);

            return redirect()->route('teacher.attendance.records')->with('error', 'Unable to delete attendance: '.$e->getMessage());
        }
    }

    /**
     * Get attendance summary data.
     */
    public function getAttendanceSummary(Request $request)
    {
        try {
            $activeSchoolYear = SchoolYear::active()->first();
            if (! $activeSchoolYear) {
                return response()->json(['success' => false, 'message' => 'No active school year found.'], 400);
            }

            $classId = $request->input('class_id');
            $summaryClass = Classes::find($classId);
            abort_unless($summaryClass && $request->user()->can('access', $summaryClass), 403, 'You do not advise or teach a subject in this class.');
            $subjectId = $request->input('subject_id');
            $dateToInput = $request->input('date_to');
            $dateFromInput = $request->input('date_from');

            $dateTo = $dateToInput ? Carbon::parse($dateToInput)->toDateString() : Carbon::today()->toDateString();
            $dateFrom = $dateFromInput ? Carbon::parse($dateFromInput)->toDateString() : Carbon::parse($dateTo)->subDays(13)->toDateString();

            if ($dateFrom > $dateTo) {
                $dateFrom = Carbon::parse($dateTo)->subDays(13)->toDateString();
            }

            $attendanceQuery = Attendance::where('class_id', $classId)
                ->where('school_year_id', $activeSchoolYear->id)
                ->whereBetween('date', [$dateFrom, $dateTo]);

            if ($subjectId !== 'all') {
                $attendanceQuery->where('subject_id', $subjectId);
            }

            // One aggregate round-trip instead of four COUNT queries.
            $statusTotals = (clone $attendanceQuery)
                ->selectRaw("SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_count")
                ->selectRaw("SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late_count")
                ->selectRaw("SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_count")
                ->selectRaw("SUM(CASE WHEN status = 'excused' THEN 1 ELSE 0 END) as excused_count")
                ->first();

            $stats = [
                'present_count' => (int) ($statusTotals->present_count ?? 0),
                'late_count' => (int) ($statusTotals->late_count ?? 0),
                'absent_count' => (int) ($statusTotals->absent_count ?? 0),
                'excused_count' => (int) ($statusTotals->excused_count ?? 0),
            ];

            $studentAttendanceQuery = Attendance::where('attendances.class_id', $classId)
                ->where('attendances.school_year_id', $activeSchoolYear->id)
                ->whereBetween('attendances.date', [$dateFrom, $dateTo]);

            if ($subjectId !== 'all') {
                $studentAttendanceQuery->where('attendances.subject_id', $subjectId);
            }

            $studentDetails = $studentAttendanceQuery
                ->join('students', 'attendances.student_id', '=', 'students.id')
                ->select(
                    'students.first_name',
                    'students.last_name',
                    DB::raw("SUM(CASE WHEN attendances.status = 'present' THEN 1 ELSE 0 END) as present_count"),
                    DB::raw("SUM(CASE WHEN attendances.status = 'late' THEN 1 ELSE 0 END) as late_count"),
                    DB::raw("SUM(CASE WHEN attendances.status = 'absent' THEN 1 ELSE 0 END) as absent_count")
                )
                ->groupBy('attendances.student_id', 'students.first_name', 'students.last_name')
                ->get()
                ->map(fn ($row) => [
                    'first_name' => $row->first_name,
                    'last_name' => $row->last_name,
                    'present_count' => (int) $row->present_count,
                    'late_count' => (int) $row->late_count,
                    'absent_count' => (int) $row->absent_count,
                    'is_at_risk' => (int) $row->absent_count >= 3,
                ])
                ->values()
                ->toArray();

            $trendDataQuery = Attendance::where('class_id', $classId)
                ->where('school_year_id', $activeSchoolYear->id)
                ->whereBetween('date', [$dateFrom, $dateTo]);

            if ($subjectId !== 'all') {
                $trendDataQuery->where('subject_id', $subjectId);
            }

            $trendData = $trendDataQuery->select(
                'date',
                DB::raw('count(*) as total'),
                DB::raw("SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present"),
                DB::raw("SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent")
            )
                ->groupBy('date')
                ->orderBy('date')
                ->get();

            $lastAttendanceQuery = Attendance::where('class_id', $classId)
                ->where('school_year_id', $activeSchoolYear->id);
            if ($subjectId !== 'all') {
                $lastAttendanceQuery->where('subject_id', $subjectId);
            }
            $lastAttendanceDate = $lastAttendanceQuery->max('date');

            $totalRecordsInRange = $stats['present_count'] + $stats['late_count'] + $stats['absent_count'] + $stats['excused_count'];

            return response()->json([
                'stats' => $stats,
                'student_details' => $studentDetails,
                'trend_data' => $trendData,
                'last_attendance_date' => $lastAttendanceDate,
                'total_records_in_range' => $totalRecordsInRange,
            ]);
        } catch (Throwable $e) {
            if ($e instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface) {
                throw $e;
            }

            Log::error('TeacherAttendanceController@getAttendanceSummary error: '.$e->getMessage(), ['exception' => $e]);

            return response()->json(['success' => false, 'message' => 'Unable to retrieve summary: '.$e->getMessage()], 500);
        }
    }

    // Private helper methods

    private function resolveClassForSection(int $sectionId, int $schoolYearId): ?Classes
    {
        if ($sectionId <= 0 || $schoolYearId <= 0) {
            return null;
        }

        return Classes::query()
            ->with('section.gradeLevel')
            ->where('section_id', $sectionId)
            ->where('school_year_id', $schoolYearId)
            ->first();
    }

    private function isAdviserForClass(Teacher $teacher, Classes $class): bool
    {
        return (int) $class->teacher_id === (int) $teacher->id;
    }

    private function isGradeFourToSixClass(Classes $class): bool
    {
        $gradeLevel = (int) ($class->section?->gradeLevel?->level ?? 0);

        return $gradeLevel >= 4 && $gradeLevel <= 6;
    }

    private function resolveAllDaySubjectIdsForClass(Classes $class, string $date): array
    {
        return Schedule::query()
            ->where('class_id', $class->id)
            ->pluck('subject_id')
            ->map(fn ($subjectId) => (int) $subjectId)
            ->unique()
            ->values()
            ->all();
    }

    private function validationErrorResponse(string $message, string $field): \Illuminate\Http\JsonResponse
    {
        return response()->json([
            'message' => $message,
            'errors' => [
                $field => [$message],
            ],
        ], 422);
    }

    private function checkAbsences($studentId, $teacherId)
    {
        $recentDates = Attendance::where('student_id', $studentId)
            ->where('date', '<=', now()->toDateString())
            ->orderBy('date', 'desc')
            ->distinct()
            ->limit(3)
            ->pluck('date');

        if ($recentDates->count() < 3) {
            return;
        }

        $consecutiveAbsences = Attendance::where('student_id', $studentId)
            ->whereIn('date', $recentDates)
            ->where('status', 'absent')
            ->distinct('date')
            ->count('date');

        if ($consecutiveAbsences < 3) {
            return;
        }

        $cacheKey = 'absent_alert_sent_'.$studentId;
        $lastSent = cache($cacheKey);
        if ($lastSent && now()->diffInHours($lastSent) < 24) {
            return;
        }

        $lock = null;

        try {
            $lock = Cache::lock('absent_alert_lock_'.$studentId, 10);
        } catch (Throwable) {
            // Cache driver doesn't support locks (e.g., array/file in testing)
        }

        if ($lock !== null && ! $lock->get()) {
            return;
        }

        try {
            $lastSent = cache($cacheKey);
            if ($lastSent && now()->diffInHours($lastSent) < 24) {
                return;
            }

            $student = Student::find($studentId);
            if (! $student) {
                return;
            }

            $teacher = Teacher::with('user')->find($teacherId);
            $mailSent = false;

            if ($teacher?->user && ! empty($teacher->user->email)) {
                Mail::to($teacher->user->email)->queue(new AbsentAlertMail($student, $consecutiveAbsences, $teacher->user->first_name));
                $mailSent = true;
            }

            $guardian = $student->guardian ?? null;
            $guardianUser = $guardian?->user;
            if ($guardianUser && ! empty($guardianUser->email)) {
                $guardianEmail = $guardianUser->email;
                $teacherEmail = $teacher->user->email ?? null;
                if ($guardianEmail !== $teacherEmail) {
                    Mail::to($guardianEmail)->queue(new AbsentAlertMail($student, $consecutiveAbsences, $guardianUser->first_name));
                    $mailSent = true;
                }
            }

            if ($mailSent) {
                cache([$cacheKey => now()], now()->addHours(24));
            }
        } catch (Throwable $e) {
            Log::error('Error sending absent alert: '.$e->getMessage(), ['student_id' => $studentId, 'exception' => $e]);
        } finally {
            if ($lock !== null) {
                $lock->release();
            }
        }
    }
}
