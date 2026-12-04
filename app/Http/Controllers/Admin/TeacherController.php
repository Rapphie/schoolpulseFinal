<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreTeacherRequest;
use App\Http\Requests\Admin\UpdateTeacherRequest;
use App\Mail\WelcomeEmail;
use App\Mail\WelcomeEmailForUpdatedEmail;
use App\Models\Classes;
use App\Models\GradeLevel;
use App\Models\Schedule;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Support\GeneratedPassword;
use App\Support\Roles;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class TeacherController extends Controller
{
    /**
     * Display a listing of teachers.
     */
    public function index()
    {
        // Fetch all teachers and eagerly load the relationships needed by the view.
        // This is the most efficient way to get the data.
        $teachers = Teacher::with([
            'user',
            'subjects',
            'classes.section.gradeLevel',
        ])->get();

        $sections = Section::all();
        $subjects = Subject::all();
        $gradeLevels = GradeLevel::orderBy('level')->get();

        return view('admin.teachers.index', compact('teachers', 'subjects', 'sections', 'gradeLevels'));
    }

    /**
     * Display the specified teacher (read-only profile view).
     */
    public function show(User $teacher)
    {
        $activeSchoolYear = SchoolYear::getActive();

        $advisoryClasses = collect();
        $scheduledSubjects = collect();

        $teacherModel = $teacher->teacher;
        if ($teacherModel && $activeSchoolYear) {
            $advisoryClasses = Classes::with(['section.gradeLevel'])
                ->where('teacher_id', $teacherModel->id)
                ->where('school_year_id', $activeSchoolYear->id)
                ->get();

            $scheduledSubjects = Schedule::where('teacher_id', $teacherModel->id)
                ->with('class.section', 'subject')
                ->whereHas('class', function ($query) use ($activeSchoolYear) {
                    $query->where('school_year_id', $activeSchoolYear->id);
                })
                ->get();
        }

        return view('admin.teachers.show', compact('teacher', 'advisoryClasses', 'scheduledSubjects'));
    }

    /**
     * Show the form for creating a new teacher.
     */
    public function create()
    {
        $subjects = Subject::query()->select(['id', 'name', 'code'])->orderBy('name')->get();
        $sections = Section::query()
            ->select(['id', 'name', 'grade_level_id'])
            ->with('gradeLevel:id,name,level')
            ->orderBy('name')
            ->get();

        return view('admin.teachers.create', compact('subjects', 'sections'));
    }

    /**
     * Store a newly created teacher in storage.
     */
    public function store(StoreTeacherRequest $request)
    {
        $activeSchoolYear = SchoolYear::getActive();

        if (! $activeSchoolYear) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Please set an active school year before assigning advisory classes.');
        }

        $validated = $request->validated();

        $sectionIds = collect($validated['section_ids'] ?? [])
            ->filter()
            ->unique()
            ->values();

        unset($validated['section_ids']);

        $credentials = GeneratedPassword::make();

        DB::beginTransaction();
        try {
            // Create user first (role is assigned explicitly, not mass-assignable).
            // The password column holds an unusable random value; the teacher
            // logs in with the hashed temporary password, then must change it.
            $user = User::createWithRole([
                'first_name' => $validated['first_name'],
                'last_name' => $validated['last_name'],
                'email' => $validated['email'],
                'password' => Hash::make(Str::random(32)),
                'profile_picture' => $request->hasFile('profile_picture') ? $request->file('profile_picture')->store('teachers/profile-pictures', 'public') : null,
            ], Roles::TEACHER);

            $user->issueTemporaryPassword($credentials->plain, now()->addDays(7));

            // Create teacher record associated with the user
            $teacher = $user->teacher()->create([
                'phone' => $validated['phone'],
                'gender' => $validated['gender'],
                'date_of_birth' => $validated['date_of_birth'],
                'address' => $validated['address'],
                'qualification' => $validated['qualification'],
                'status' => $validated['status'],
            ]);

            $conflicts = collect();

            if ($sectionIds->isNotEmpty()) {
                foreach ($sectionIds as $sectionId) {
                    $section = Section::with('gradeLevel')->find($sectionId);
                    if (! $section) {
                        continue;
                    }

                    $class = Classes::firstOrCreate([
                        'section_id' => $section->id,
                        'school_year_id' => $activeSchoolYear->id,
                    ]);

                    $gradeLevel = $section->gradeLevel;
                    $gradeValue = optional($gradeLevel)->level;
                    $isRestrictedGrade = ! is_null($gradeValue) && ! in_array($gradeValue, [4, 5, 6]);

                    if ($isRestrictedGrade && $class->teacher_id && $class->teacher_id !== $teacher->id) {
                        $existingTeacher = Teacher::with('user')->find($class->teacher_id);
                        $existingUser = optional($existingTeacher)->user;
                        $existingTeacherName = $existingUser
                            ? trim(($existingUser->first_name ?? '').' '.($existingUser->last_name ?? ''))
                            : 'another teacher';
                        $existingTeacherName = $existingTeacherName !== '' ? $existingTeacherName : 'another teacher';

                        $gradeLabel = optional($gradeLevel)->name ?? 'Grade '.$gradeValue;
                        $conflicts->push("{$gradeLabel} - {$section->name} is already handled by {$existingTeacherName}.");

                        continue;
                    }

                    if ($isRestrictedGrade) {
                        $existingAdvisory = Classes::where('teacher_id', $teacher->id)
                            ->where('school_year_id', $activeSchoolYear->id)
                            ->whereHas('section', function ($query) use ($gradeValue) {
                                $query->whereHas('gradeLevel', function ($q) use ($gradeValue) {
                                    $q->where('level', $gradeValue);
                                });
                            })
                            ->where('id', '!=', $class->id)
                            ->first();

                        if ($existingAdvisory) {
                            $gradeLabel = optional($gradeLevel)->name ?? 'Grade '.$gradeValue;
                            $conflicts->push("{$gradeLabel} - {$section->name}: Teacher is already assigned to ".optional($existingAdvisory->section)->name.'.');

                            continue;
                        }
                    }

                    $class->update(['teacher_id' => $teacher->id]);
                }
            }

            if ($conflicts->isNotEmpty()) {
                DB::rollBack();

                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Advisory assignment failed: '.$conflicts->implode(' '));
            }

            DB::commit();

            // Sent synchronously: queuing would persist the plaintext
            // password in the jobs table.
            Mail::to($user->email)->send(new WelcomeEmail($user, $credentials->plain));

            return redirect()->route('admin.teachers.index')
                ->with('success', 'Teacher created successfully.');
        } catch (\Throwable $th) {
            DB::rollBack();

            return redirect()->back()
                ->withInput()
                ->with('error', 'An error has occurred. Failed to save Teacher: '.$th->getMessage());
        }
    }

    /**
     * Show the form for editing the specified teacher.
     */
    public function edit(User $teacher)
    {
        $activeSchoolYear = SchoolYear::getActive();

        $advisoryClasses = collect();
        $scheduledSubjects = collect();
        $teacherId = optional($teacher->teacher)->id;

        if ($activeSchoolYear && $teacherId) {
            $advisoryClasses = Classes::where('teacher_id', $teacherId)
                ->where('school_year_id', $activeSchoolYear->id)
                ->with('section.gradeLevel')
                ->get();

            // Get the schedule entries for this teacher for the active year
            $scheduledSubjects = Schedule::where('teacher_id', $teacherId)
                ->with('class.section', 'subject')
                ->whereHas('class', function ($query) use ($activeSchoolYear) {
                    $query->where('school_year_id', $activeSchoolYear->id);
                })
                ->get();
        }

        return view('admin.teachers.edit', compact('teacher', 'advisoryClasses', 'scheduledSubjects'));
    }

    /**
     * Update the specified teacher in storage.
     */
    public function update(UpdateTeacherRequest $request, User $teacher)
    {
        $validated = $request->validated();
        $oldTeacherEmail = $teacher->email;
        DB::beginTransaction();
        try {
            // Handle file upload
            if ($request->hasFile('profile_picture')) {
                // Delete old profile picture if exists
                if ($teacher->profile_picture) {
                    Storage::disk('public')->delete($teacher->profile_picture);
                }
                $path = $request->file('profile_picture')->store('teachers/profile-pictures', 'public');
                $validated['profile_picture'] = $path;
            }

            // Update password if provided
            if (empty($validated['password'])) {
                unset($validated['password']);
            } else {
                $validated['password'] = Hash::make($validated['password']);
            }

            $validated['is_active'] = $request->has('is_active');

            // Separate user and teacher fields
            $userFields = ['first_name', 'last_name', 'email', 'password', 'profile_picture', 'is_active'];
            $teacherFields = ['phone', 'gender', 'date_of_birth', 'address', 'qualification', 'status'];

            $userData = array_intersect_key($validated, array_flip($userFields));
            $teacherData = array_intersect_key($validated, array_flip($teacherFields));

            // Update the user record
            $teacher->update($userData);

            // Update the teacher record if it exists
            if ($teacher->teacher) {
                $teacher->teacher->update($teacherData);
            }

            DB::commit();
            if ($oldTeacherEmail !== $userData['email']) {

                Mail::to($teacher->email)->queue(new WelcomeEmailForUpdatedEmail($teacher));
            }

            return redirect()->route('admin.teachers.index')
                ->with('success', 'Teacher updated successfully.');
        } catch (\Throwable $th) {
            DB::rollBack();

            return redirect()->back()
                ->withInput()
                ->with('error', 'Failed to update teacher: '.$th->getMessage());
        }
    }

    /**
     * Remove the specified teacher from storage.
     */
    public function destroy(Teacher $teacher)
    {
        DB::transaction(function () use ($teacher) {
            // Get the associated user before deleting the teacher
            $user = $teacher->user;

            // First, delete the teacher record.
            // The database schema should handle setting teacher_id to null in related tables.
            $teacher->delete();

            // Then, delete the user record.
            if ($user) {
                if ($user->profile_picture) {
                    Storage::disk('public')->delete($user->profile_picture);
                }
                $user->delete();
            }
        });

        return redirect()->route('admin.teachers.index')
            ->with('success', 'Teacher deleted successfully.');
    }
}
