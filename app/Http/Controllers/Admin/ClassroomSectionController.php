<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AssignClassAdviserRequest;
use App\Http\Requests\Admin\EnrollStudentRequest;
use App\Http\Requests\Admin\RenameSectionRequest;
use App\Http\Requests\Admin\StoreSectionRequest;
use App\Http\Requests\Admin\StoreSectionScheduleRequest;
use App\Http\Requests\Admin\UpdateClassCapacityRequest;
use App\Http\Requests\Admin\UpdateSectionRequest;
use App\Http\Requests\Admin\UpdateStudentRequest;
use App\Mail\WelcomeEmail;
use App\Models\Attendance;
use App\Models\Classes;
use App\Models\Enrollment;
use App\Models\Grade;
use App\Models\GradeLevel;
use App\Models\Guardian;
use App\Models\Schedule;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\AdvisoryAssignmentService;
use App\Services\ScheduleConflictService;
use App\Services\StudentEnrollmentService;
use App\Services\StudentProfileService;
use App\Support\GeneratedPassword;
use App\Support\Roles;
use Illuminate\Database\QueryException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ClassroomSectionController extends Controller
{
    public function __construct(
        private AdvisoryAssignmentService $advisoryAssignments,
        private ScheduleConflictService $scheduleConflicts,
        private StudentEnrollmentService $studentEnrollment
    ) {}

    /**
     * Display a listing of the classes for the active school year.
     */
    public function index()
    {
        $activeSchoolYear = $this->getActiveSchoolYear();

        $classes = Classes::where('school_year_id', $activeSchoolYear->id)
            ->with(['section.gradeLevel', 'teacher.user'])
            ->withCount('enrollments')
            ->get()
            ->sortBy(fn ($class) => optional($class->section->gradeLevel)->level);

        $teachers = Teacher::with('user')->orderBy('id')->get();
        $gradeLevels = GradeLevel::orderBy('level')->get();

        return view('admin.sections.index', compact('classes', 'teachers', 'gradeLevels', 'activeSchoolYear'));
    }

    /**
     * Show the form for creating a new section.
     */
    public function create()
    {
        $teachers = Teacher::with('user')->orderBy('id')->get();
        $gradeLevels = GradeLevel::orderBy('level')->get();

        return view('admin.sections.create', compact('teachers', 'gradeLevels'));
    }

    /**
     * Store a newly created section and its class for the active year.
     */
    public function store(StoreSectionRequest $request)
    {
        $validated = $request->validated();

        $activeSchoolYear = $this->getActiveSchoolYear();

        // Teacher assignment rule: A teacher can only be an adviser to one section regardless of grade level
        if (! empty($validated['teacher_id'])) {
            $advisoryConflict = $this->advisoryAssignments->conflictFor(
                (int) $validated['teacher_id'],
                (int) $activeSchoolYear->id,
                (int) $validated['grade_level_id']
            );

            if ($advisoryConflict !== null) {
                return back()->withInput()->with('error', $advisoryConflict);
            }
        }

        DB::beginTransaction();
        try {
            $section = Section::firstOrCreate(
                [
                    'name' => $validated['name'],
                    'grade_level_id' => $validated['grade_level_id'],
                ],
                [
                    'description' => $validated['description'] ?? null,
                ]
            );

            Classes::create([
                'section_id' => $section->id,
                'school_year_id' => $activeSchoolYear->id,
                'teacher_id' => $validated['teacher_id'] ?? null,
                'capacity' => $validated['capacity'] ?? 40,
            ]);

            DB::commit();

            return redirect()->route('admin.sections.index')->with('success', 'Section created successfully.');
        } catch (QueryException $exception) {
            DB::rollBack();
            if (str_contains($exception->getMessage(), 'sections_name_grade_level_id_unique')) {
                return back()->withInput()->with('error', 'A section with this name already exists for the selected grade level.');
            }
            if (str_contains($exception->getMessage(), 'classes_section_id_school_year_id_unique')) {
                return back()->withInput()->with('error', 'This section already exists for the current school year.');
            }

            return back()->withInput()->with('error', 'Failed to create section. '.$exception->getMessage());
        } catch (\Throwable $throwable) {
            DB::rollBack();

            return back()->withInput()->with('error', 'Failed to create section. '.$throwable->getMessage());
        }
    }

    /**
     * Display the specified section overview page.
     */
    public function show(Section $section)
    {
        $section->load('gradeLevel');
        $class = $this->findActiveClass($section, [
            'teacher.user',
            'schoolYear',
            'enrollments.student.guardian.user',
            'schedules.subject',
            'schedules.teacher.user',
        ]);

        if (! $class) {
            return redirect()->route('admin.sections.index')
                ->with('error', 'No active class found for this section in the current school year.');
        }

        $section->setAttribute('grade_level', $section->gradeLevel?->level);

        return view('admin.sections.show', compact('section', 'class'));
    }

    /**
     * Show the edit form for a given section.
     */
    public function edit(Section $section)
    {
        $section->load('gradeLevel');
        $section->setAttribute('grade_level', $section->gradeLevel?->level);

        $teachers = Teacher::with('user')->orderBy('id')->get();
        $gradeLevels = GradeLevel::orderBy('level')->get();

        return view('admin.sections.edit', compact('section', 'teachers', 'gradeLevels'));
    }

    /**
     * Update the specified section and its active class.
     */
    public function update(UpdateSectionRequest $request, Section $section)
    {
        $validated = $request->validated();

        $section->update([
            'name' => $validated['name'],
            'grade_level_id' => $validated['grade_level_id'],
            'description' => $validated['description'] ?? null,
        ]);

        $class = $this->findActiveClass($section);
        if ($class) {
            // Teacher assignment rule: Check if teacher is being changed
            $newTeacherId = $validated['teacher_id'] ?? $class->teacher_id;

            if ($newTeacherId && $newTeacherId != $class->teacher_id) {
                $activeSchoolYear = SchoolYear::getActive();

                $advisoryConflict = $this->advisoryAssignments->conflictFor(
                    (int) $newTeacherId,
                    (int) $activeSchoolYear->id,
                    (int) $class->section->grade_level_id,
                    (int) $class->id
                );

                if ($advisoryConflict !== null) {
                    return back()->withInput()->with('error', $advisoryConflict);
                }
            }

            $class->update([
                'teacher_id' => $newTeacherId,
                'capacity' => $validated['capacity'] ?? $class->capacity,
            ]);
        }

        return redirect()->route('admin.sections.edit', $section)->with('success', 'Section updated successfully.');
    }

    /**
     * Return key data for the active class of a section (AJAX helper).
     */
    public function getSectionData(Section $section)
    {
        $section->load('gradeLevel');
        $class = $this->findActiveClass($section, [
            'teacher.user',
            'enrollments.student.guardian.user',
            'schedules.subject',
            'schedules.teacher.user',
        ]);

        if (! $class) {
            return response()->json([
                'message' => 'No active class found for this section.',
            ], Response::HTTP_NOT_FOUND);
        }

        return response()->json([
            'section' => $section,
            'class' => $class,
            'enrollments' => $class->enrollments,
            'schedules' => $class->schedules,
        ]);
    }

    /**
     * Manage page for a specific section.
     */
    public function manageClass(Section $section, Request $request)
    {
        $section->load('gradeLevel');

        $relations = [
            'teacher',
            'schoolYear',
            'enrollments.student.guardian.user',
            'enrollments.enrolledByUser',
            'schedules.subject',
            'schedules.teacher',
        ];

        $classId = $request->query('class_id');
        $schoolYearId = $request->query('school_year_id');

        if ($classId) {
            $class = Classes::where('section_id', $section->id)
                ->with($relations)
                ->findOrFail($classId);
        } elseif ($schoolYearId) {
            $class = Classes::where('section_id', $section->id)
                ->where('school_year_id', $schoolYearId)
                ->with($relations)
                ->first();
        } else {
            $class = $this->findActiveClass($section, $relations);
        }

        if (! $class) {
            $errorMessage = $schoolYearId
                ? 'No class found for this section in the selected school year.'
                : 'No active class found for this section in the current school year.';

            return redirect()->route('admin.sections.index')
                ->with('error', $errorMessage);
        }

        $subjects = Subject::query()
            ->where('is_active', true)
            ->where(function ($query) use ($section) {
                $query->whereHas('gradeLevelSubjects', function ($gradeLevelSubjectQuery) use ($section) {
                    $gradeLevelSubjectQuery
                        ->where('grade_level_id', $section->grade_level_id)
                        ->where('is_active', true);
                })->orWhere('grade_level_id', $section->grade_level_id);
            })
            ->select('subjects.*')
            ->distinct()
            ->orderBy('name')
            ->get();

        $teachers = Teacher::with('user')->orderBy('id')->get();
        $teachersById = $teachers->keyBy('id');

        // Reuse the already loaded teacher/user rows instead of letting each
        // relation path (class, schedules) load the same teacher again.
        $attachTeacherUsers = function (Classes $class) use ($teachersById): void {
            if ($class->relationLoaded('teacher') && $class->teacher) {
                $class->teacher->setRelation('user', $teachersById->get($class->teacher->id)?->user);
            }

            foreach ($class->schedules as $schedule) {
                if ($schedule->relationLoaded('teacher') && $schedule->teacher) {
                    $schedule->teacher->setRelation('user', $teachersById->get($schedule->teacher->id)?->user);
                }
            }
        };

        $attachTeacherUsers($class);

        // Section/Class History: get all classes for this section, sorted by school year (desc)
        $allClasses = Classes::where('section_id', $section->id)
            ->with(['schoolYear', 'teacher', 'schedules', 'enrollments'])
            ->orderByDesc('school_year_id')
            ->get();

        $allClasses->each($attachTeacherUsers);

        $sectionHistory = $allClasses->map(function ($c) {
            $adviser = $c->teacher && $c->teacher->user ? ($c->teacher->user->first_name.' '.$c->teacher->user->last_name) : 'N/A';
            $rooms = $c->schedules->pluck('room')->filter()->unique()->implode(', ');

            return [
                'class_id' => $c->id,
                'school_year' => $c->schoolYear ? $c->schoolYear->name : 'N/A',
                'adviser' => $adviser,
                'capacity' => $c->capacity,
                'enrolled' => $c->enrollments->count(),
                'rooms' => $rooms ?: '—',
            ];
        });

        $activeSchoolYear = SchoolYear::getRealActive();
        $isEditable = $activeSchoolYear && (int) $class->school_year_id === (int) $activeSchoolYear->id;

        return view('admin.sections.manage', compact(
            'section',
            'class',
            'subjects',
            'teachers',
            'sectionHistory',
            'isEditable'
        ));
    }

    /**
     * Assign an adviser to a class.
     */
    public function assignClassAdviser(AssignClassAdviserRequest $request, Classes $class)
    {
        try {
            $validated = $request->validated();

            // Load the section and grade level for restriction check and auto-schedule creation
            $class->load('section.gradeLevel');
            $gradeValue = optional($class->section->gradeLevel)->level;

            $activeSchoolYear = SchoolYear::getActive();
            $teacherId = $validated['teacher_id'];

            // Teacher availability and workload checks
            $advisoryConflict = $this->advisoryAssignments->conflictFor(
                (int) $teacherId,
                (int) $activeSchoolYear->id,
                (int) $class->section->grade_level_id,
                (int) $class->id
            );

            if ($advisoryConflict !== null) {
                return back()->withInput()->with('error', $advisoryConflict);
            }

            $class->update(['teacher_id' => $validated['teacher_id']]);

            // For Grade 1, 2, 3: Auto-create schedules for all subjects assigned to the adviser
            if (! is_null($gradeValue) && in_array($gradeValue, [1, 2, 3])) {
                $subjects = Subject::query()
                    ->where('is_active', true)
                    ->where(function ($query) use ($class) {
                        $query->whereHas('gradeLevelSubjects', function ($gradeLevelSubjectQuery) use ($class) {
                            $gradeLevelSubjectQuery
                                ->where('grade_level_id', $class->section->grade_level_id)
                                ->where('is_active', true);
                        })->orWhere('grade_level_id', $class->section->grade_level_id);
                    })
                    ->select('subjects.*')
                    ->distinct()
                    ->get();

                foreach ($subjects as $subject) {
                    // Check if schedule already exists for this subject in this class
                    $existingSchedule = Schedule::where('class_id', $class->id)
                        ->where('subject_id', $subject->id)
                        ->first();

                    if (! $existingSchedule) {
                        Schedule::create([
                            'class_id' => $class->id,
                            'subject_id' => $subject->id,
                            'teacher_id' => $teacherId,
                            'day_of_week' => ['monday', 'tuesday', 'wednesday', 'thursday', 'friday'],
                            'start_time' => '00:00',
                            'end_time' => '00:00',
                            'room' => null,
                        ]);
                    } else {
                        $existingSchedule->update([
                            'teacher_id' => $teacherId,
                            'start_time' => '00:00',
                            'end_time' => '00:00',
                        ]);
                    }
                }
            }

            return back()->with('success', 'Adviser assigned successfully.');
        } catch (\Throwable $throwable) {
            return back()->withInput()->with('error', 'Failed to assign adviser: '.$throwable->getMessage());
        }
    }

    /**
     * Remove the adviser from a class.
     */
    public function removeClassAdviser(Classes $class)
    {
        try {
            // For Grade 1, 2, 3: Remove all schedules when adviser is unassigned
            $class->load('section.gradeLevel');
            $gradeValue = optional($class->section->gradeLevel)->level;

            if (! is_null($gradeValue) && in_array($gradeValue, [1, 2, 3])) {
                // Delete all schedules for this class
                Schedule::where('class_id', $class->id)->delete();
            }

            $class->update(['teacher_id' => null]);

            return back()->with('success', 'Adviser removed successfully.');
        } catch (\Throwable $throwable) {
            return back()->with('error', 'Failed to remove adviser: '.$throwable->getMessage());
        }
    }

    /**
     * Update the capacity of a class.
     */
    public function updateCapacity(UpdateClassCapacityRequest $request, Classes $class)
    {
        try {
            $validated = $request->validated();

            // Ensure capacity is not less than current enrollment
            $currentEnrollment = $class->enrollments()->count();
            if ($validated['capacity'] < $currentEnrollment) {
                return back()->withInput()->with(
                    'error',
                    "Capacity cannot be less than current enrollment ({$currentEnrollment} students)."
                );
            }

            $class->update(['capacity' => $validated['capacity']]);

            return back()->with('success', 'Capacity updated successfully.');
        } catch (\Throwable $throwable) {
            return back()->withInput()->with('error', 'Failed to update capacity: '.$throwable->getMessage());
        }
    }

    /**
     * Store a schedule entry for a class.
     */
    public function storeSchedule(StoreSectionScheduleRequest $request, Classes $class)
    {
        // For Grade 1, 2, 3: Adding schedules is not allowed (auto-created when adviser is assigned)
        $class->load('section.gradeLevel');
        $gradeValue = optional($class->section->gradeLevel)->level;

        if (! is_null($gradeValue) && in_array($gradeValue, [1, 2, 3])) {
            return back()->with('error', 'For Grade 1, 2, and 3, schedules are automatically managed. You cannot manually add schedules.');
        }

        $validated = $request->validated();
        try {
            $validated['class_id'] = $class->id;
            $activeSchoolYear = $this->getActiveSchoolYear();

            // Workload check: prevent block advisers from being assigned to other subject schedules
            if (Teacher::isBlockAdviser($validated['teacher_id'], $activeSchoolYear->id)) {
                return back()->withInput()->with('error', 'This teacher is a block adviser with a full load and cannot be assigned to other subjects.');
            }

            // Conflict checks: ensure no overlapping schedule for this class or for the assigned teacher
            $days = array_values($validated['day_of_week']);
            $assignedTeacherId = $validated['teacher_id'];

            // Check for conflicts within the same class
            $classConflicts = $this->scheduleConflicts->findClassConflict(
                (int) $class->id,
                $days,
                $validated['start_time'],
                $validated['end_time']
            );

            if ($classConflicts) {
                return back()->withInput()
                    ->with('error', 'Schedule conflicts with existing class schedule: '
                        .$this->scheduleConflicts->describeConflict($classConflicts));
            }

            // Check conflicts for the assigned teacher across any class
            $teacherConflicts = $this->scheduleConflicts->findTeacherConflict(
                (int) $assignedTeacherId,
                $days,
                $validated['start_time'],
                $validated['end_time']
            );

            if ($teacherConflicts) {
                return back()->withInput()
                    ->with('error', 'Assigned teacher has a conflicting schedule: '
                        .$this->scheduleConflicts->describeConflict(
                            $teacherConflicts,
                            '(Class: '.($teacherConflicts->class->section->name ?? 'Class').')'
                        ));
            }

            Schedule::create($validated);

            return back()->with('success', 'Schedule entry saved.');
        } catch (\Throwable $throwable) {
            return back()->withInput()->with('error', 'Failed to save schedule: '.$throwable->getMessage());
        }
    }

    /**
     * Show the full-page enrollment form for a specific class.
     */
    public function createEnrollment(Classes $class)
    {
        $class->load(['section.gradeLevel', 'schoolYear', 'enrollments']);

        $section = $class->section;
        $activeSchoolYear = SchoolYear::getRealActive();
        $enrolledCount = $class->enrollments->count();

        return view('admin.enrollment.create', compact(
            'class',
            'section',
            'activeSchoolYear',
            'enrolledCount'
        ));
    }

    /**
     * Enroll a brand-new student directly from the admin class view (uses Classes model).
     */
    public function enrollStudent(EnrollStudentRequest $request, Classes $class)
    {
        $validated = $request->validated();
        try {
            // Optional: prevent over-capacity
            if ($class->enrollments()->count() >= $class->capacity) {
                return back()->with('error', 'This class has reached its full capacity.')->with('error_form', 'enroll');
            }

            // Ensure the class belongs to the active school year
            $activeSchoolYear = SchoolYear::getActive();
            if (! $activeSchoolYear) {
                return back()->with('error', 'No active school year found.')->with('error_form', 'enroll');
            }

            if ($class->school_year_id !== $activeSchoolYear->id) {
                Log::warning('Admin attempted to enroll student into class not in active school year', [
                    'class_id' => $class->id,
                    'class_school_year_id' => $class->school_year_id,
                    'active_school_year_id' => $activeSchoolYear->id,
                    'validated' => $validated,
                ]);

                return back()->with('error', 'Selected class is not in the active school year.')->with('error_form', 'enroll');
            }

            $outcome = $this->studentEnrollment->enrollNewStudent(
                $validated,
                function (Guardian $guardian, Student $student) use ($class, $validated) {
                    (new StudentProfileService)->createEnrollmentWithProfile([
                        'student_id' => $student->id,
                        'class_id' => $class->id,
                        'school_year_id' => $class->school_year_id,
                        'teacher_id' => $class->teacher_id,
                        'enrolled_by_user_id' => Auth::id(),
                        'status' => $validated['status'] ?? Enrollment::STATUS_ENROLLED,
                    ]);
                }
            );
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->validator)->withInput()->with('error_form', 'enroll');
        } catch (\Throwable $throwable) {
            return back()->withInput()->with('error', 'Failed to add student: '.$throwable->getMessage());
        }

        $successMessage = 'Student enrolled successfully.'.$outcome->guardianReuseSuffix();

        return redirect()->route('admin.sections.manage', $class->section)->with('success', $successMessage);
    }

    /**
     * Show a student's profile page for admins.
     */
    public function showStudent(Student $student)
    {
        $student->load([
            'guardian.user',
            'enrollments.schoolYear',
            'enrollments.class.section.gradeLevel',
            'enrollments.class.teacher.user',
            'profiles.schoolYear',
            'profiles.gradeLevel',
            'profiles.enrollments.class.section',
        ]);

        $activeSchoolYear = SchoolYear::getActive();
        $activeEnrollment = null;
        $activeProfile = null;
        $attendanceSummary = null;
        $gradeSummary = null;
        $gradesByQuarter = collect();
        $gradesBySubject = collect();
        $quarters = collect();

        if ($activeSchoolYear) {
            $activeEnrollment = $student->enrollments
                ->firstWhere('school_year_id', $activeSchoolYear->id);

            $activeProfile = $student->profiles
                ->firstWhere('school_year_id', $activeSchoolYear->id);

            $attendanceSummary = Attendance::query()
                ->where('student_id', $student->id)
                ->where('school_year_id', $activeSchoolYear->id)
                ->selectRaw('status, COUNT(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status');

            $gradeSummary = Grade::query()
                ->where('student_id', $student->id)
                ->where('school_year_id', $activeSchoolYear->id)
                ->selectRaw('AVG(grade) as avg_grade, COUNT(*) as grade_count')
                ->first();

            $gradesByQuarter = Grade::query()
                ->where('student_id', $student->id)
                ->where('school_year_id', $activeSchoolYear->id)
                ->select('quarter as quarter_name', DB::raw('AVG(grade) as average_grade'))
                ->groupBy('quarter')
                ->orderBy('quarter')
                ->get()
                ->keyBy('quarter_name');

            $gradesBySubject = Grade::query()
                ->where('student_id', $student->id)
                ->where('school_year_id', $activeSchoolYear->id)
                ->join('subjects', 'grades.subject_id', '=', 'subjects.id')
                ->select('subjects.name as subject_name', DB::raw('AVG(grade) as average_grade'))
                ->groupBy('subjects.name')
                ->orderBy('subjects.name')
                ->get();

            $quarters = $activeSchoolYear->quarters()->orderBy('start_date')->get();
        }

        // Grade level history from profiles (distinct by academic year)
        $gradeHistory = $student->profiles
            ->sortByDesc('school_year_id')
            ->values();

        return view('admin.students.show', compact(
            'student',
            'activeSchoolYear',
            'activeEnrollment',
            'activeProfile',
            'attendanceSummary',
            'gradeSummary',
            'gradeHistory',
            'gradesByQuarter',
            'gradesBySubject',
            'quarters'
        ));
    }

    /**
     * Show form to edit a student's details for admins.
     */
    public function editStudent(Student $student)
    {
        $student->load(['guardian.user']);

        return view('admin.students.edit', compact('student'));
    }

    /**
     * Update an existing student's details (and guardian) from the admin manage view.
     */
    public function updateStudent(UpdateStudentRequest $request, Student $student)
    {
        $guardian = $student->guardian;
        $guardianUser = $guardian?->user;

        $validated = $request->validated();

        $welcomeEmailPassword = null;
        $welcomeEmailUser = null;

        try {
            DB::transaction(function () use ($validated, $student, $guardian, $guardianUser, &$welcomeEmailPassword, &$welcomeEmailUser) {
                if ($guardianUser) {
                    $guardianUser->update([
                        'first_name' => $validated['guardian_first_name'],
                        'last_name' => $validated['guardian_last_name'],
                        'email' => array_key_exists('guardian_email', $validated) ? $validated['guardian_email'] : $guardianUser->email,
                    ]);
                } else {
                    $credentials = GeneratedPassword::make();

                    $guardianUser = User::createWithRole([
                        'first_name' => $validated['guardian_first_name'],
                        'last_name' => $validated['guardian_last_name'],
                        'email' => $validated['guardian_email'] ?? null,
                        // Never distributed: login uses the temporary password
                        // until the forced change.
                        'password' => Hash::make(Str::random(32)),
                    ], Roles::GUARDIAN);

                    $guardianUser->issueTemporaryPassword($credentials->plain, now()->addDays(7));

                    $welcomeEmailPassword = $credentials->plain;
                    $welcomeEmailUser = $guardianUser;
                }

                if ($guardian) {
                    $guardian->update([
                        'phone' => array_key_exists('guardian_phone', $validated) ? $validated['guardian_phone'] : $guardian->phone,
                        'relationship' => $validated['guardian_relationship'],
                    ]);
                } else {
                    $guardian = Guardian::create([
                        'user_id' => $guardianUser->id,
                        'phone' => $validated['guardian_phone'] ?? null,
                        'relationship' => $validated['guardian_relationship'],
                    ]);
                }

                $student->update([
                    'lrn' => $validated['lrn'] ?? $student->lrn,
                    'first_name' => $validated['first_name'],
                    'last_name' => $validated['last_name'],
                    'gender' => $validated['gender'],
                    'birthdate' => $validated['birthdate'],
                    'address' => $validated['address'] ?? $student->address,
                    'distance_km' => $validated['distance_km'] ?? $student->distance_km,
                    'transportation' => $validated['transportation'] ?? $student->transportation,
                    'family_income' => $validated['family_income'] ?? $student->family_income,
                    'guardian_id' => $guardian->id,
                ]);
            });

            // Welcome credentials are only sent when a brand new guardian
            // account is created â€” never on routine contact updates. Sent
            // synchronously after commit so the plaintext never reaches a
            // queue payload.
            if ($welcomeEmailPassword !== null && $welcomeEmailUser?->email) {
                Mail::to($welcomeEmailUser->email)->send(new WelcomeEmail($welcomeEmailUser, $welcomeEmailPassword));
            }
        } catch (\Throwable $throwable) {
            return back()->withInput()->with('edit_student_id', $student->id)->with('error', 'Failed to update student: '.$throwable->getMessage());
        }

        return back()->with('success', 'Student updated successfully.');
    }

    /**
     * Delete a class (and cascading relationships).
     */
    public function destroyClass(Classes $class)
    {
        try {
            $class->delete();

            return redirect()->route('admin.sections.index')->with('success', 'Class deleted successfully.');
        } catch (\Throwable $throwable) {
            return back()->with('error', 'Failed to delete class: '.$throwable->getMessage());
        }
    }

    /**
     * Remove a student from the active class of a section.
     */
    public function removeStudent(Section $section, Student $student)
    {
        $class = $this->findActiveClass($section);
        if (! $class) {
            return redirect()->route('admin.sections.index')
                ->with('error', 'No active class found for this section in the current school year.');
        }
        try {
            $enrollment = Enrollment::where('class_id', $class->id)
                ->where('student_id', $student->id)
                ->where('school_year_id', $class->school_year_id)
                ->first();

            if ($enrollment) {
                $enrollment->delete();

                return back()->with('success', 'Student removed from section.');
            }

            return back()->with('error', 'Student is not enrolled in this section.');
        } catch (\Throwable $throwable) {
            return back()->with('error', 'Failed to remove student: '.$throwable->getMessage());
        }
    }

    /**
     * Rename the section.
     */
    public function renameSection(RenameSectionRequest $request, Section $section)
    {
        try {
            $validated = $request->validated();

            $section->update(['name' => $validated['name']]);

            return redirect()->back()->with('success', 'Section renamed successfully.');
        } catch (\Throwable $throwable) {
            return back()->withInput()->with('error', 'Failed to rename section: '.$throwable->getMessage());
        }
    }

    /**
     * Return schedule data for a section (JSON helper used by dashboards/widgets).
     */
    public function schedule(Section $section)
    {
        $class = $this->findActiveClass($section, [
            'schedules.subject',
            'schedules.teacher.user',
        ]);

        if (! $class) {
            return response()->json([
                'message' => 'No active class found for this section.',
            ], Response::HTTP_NOT_FOUND);
        }

        return response()->json([
            'section' => $section->load('gradeLevel'),
            'schedules' => $class->schedules,
        ]);
    }

    /**
     * Retrieve the active school year or throw a friendly error.
     */
    private function getActiveSchoolYear(): SchoolYear
    {
        $active = SchoolYear::getActive();

        if (! $active) {
            $message = 'No school year found. Please create one first in the dashboard.';

            if (request()->expectsJson()) {
                abort(404, $message);
            }

            throw new HttpResponseException(
                redirect()->route('admin.dashboard')->with('error', $message)
            );
        }

        return $active;
    }

    /**
     * Find the active class for a given section.
     */
    private function findActiveClass(Section $section, array $relations = [])
    {
        $activeSchoolYear = $this->getActiveSchoolYear();

        $query = Classes::where('section_id', $section->id)
            ->where('school_year_id', $activeSchoolYear->id);

        if ($relations) {
            $query->with($relations);
        }

        return $query->first();
    }
}
