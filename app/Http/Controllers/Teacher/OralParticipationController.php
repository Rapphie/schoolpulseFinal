<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\AppendOralParticipationScoresRequest;
use App\Http\Requests\Teacher\OralParticipationScoresQueryRequest;
use App\Http\Requests\Teacher\QuickSaveOralParticipationRequest;
use App\Http\Requests\Teacher\SaveOralParticipationScoresRequest;
use App\Http\Requests\Teacher\UpdateOralParticipationMaxScoreRequest;
use App\Models\Assessment;
use App\Models\AssessmentScore;
use App\Models\Classes;
use App\Models\SchoolYear;
use App\Models\Subject;
use App\Services\OralParticipation\OralParticipationPageDataService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class OralParticipationController extends Controller
{
    public function __construct(
        private readonly OralParticipationPageDataService $pageData,
    ) {}

    /**
     * Return selector data for the sidebar oral participation modal.
     */
    public function selector(): JsonResponse
    {
        $teacher = Auth::user()?->teacher;
        if (! $teacher) {
            return response()->json([
                'mode' => 'departmental',
                'message' => 'Authenticated user is not a teacher.',
                'grade_levels' => [],
            ], 403);
        }

        $activeSchoolYear = SchoolYear::active()->first();
        if (! $activeSchoolYear) {
            return response()->json([
                'mode' => 'departmental',
                'message' => 'No active school year has been set.',
                'grade_levels' => [],
            ]);
        }

        // Elementary adviser flow (Grades 1-3): show all subjects for advisory classes.
        $isElementaryAdviser = $teacher->advisoryClasses()
            ->where('school_year_id', $activeSchoolYear->id)
            ->whereHas('section.gradeLevel', function ($query) {
                $query->whereBetween('level', [1, 3]);
            })
            ->exists();

        if ($isElementaryAdviser) {
            $advisoryClasses = $teacher->advisoryClasses()
                ->where('school_year_id', $activeSchoolYear->id)
                ->whereHas('section.gradeLevel', function ($query) {
                    $query->whereBetween('level', [1, 3]);
                })
                ->with(['section.gradeLevel', 'schedules.subject'])
                ->get();

            $subjects = $advisoryClasses
                ->flatMap(function (Classes $class) {
                    return $class->schedules
                        ->filter(fn ($schedule) => $schedule->subject !== null)
                        ->map(function ($schedule) use ($class) {
                            $gradeLevelName = $class->section?->gradeLevel?->name ?? '';
                            $sectionName = $class->section?->name ?? '';

                            return [
                                'class_id' => $class->id,
                                'class_label' => trim($gradeLevelName.' '.$sectionName),
                                'subject_id' => $schedule->subject->id,
                                'subject_name' => $schedule->subject->name,
                            ];
                        });
                })
                ->unique(fn (array $subject) => $subject['class_id'].'-'.$subject['subject_id'])
                ->values();

            return response()->json([
                'mode' => 'elementary_adviser',
                'subjects' => $subjects,
            ]);
        }

        // Departmental flow (Grades 4-6): first choose grade level from scheduled classes.
        $scheduledClasses = $teacher->schedules()
            ->whereHas('class', function ($query) use ($activeSchoolYear) {
                $query->where('school_year_id', $activeSchoolYear->id);
            })
            ->with('class.section.gradeLevel')
            ->get()
            ->pluck('class')
            ->filter()
            ->unique('id')
            ->values();

        $gradeLevels = $scheduledClasses
            ->pluck('section.gradeLevel')
            ->filter()
            ->unique('id')
            ->sortBy('level')
            ->values()
            ->map(function ($gradeLevel) {
                return [
                    'id' => $gradeLevel->id,
                    'name' => $gradeLevel->name,
                    'level' => $gradeLevel->level,
                ];
            });

        return response()->json([
            'mode' => 'departmental',
            'grade_levels' => $gradeLevels,
        ]);
    }

    /**
     * Display oral participation management for a specific class.
     */
    public function index(Classes $class, Request $request)
    {
        $class->load('section.gradeLevel');
        $activeSchoolYear = SchoolYear::active()->first();
        $activeQuarterNumber = $activeSchoolYear?->currentQuarter()?->quarter;

        // Get the selected subject or default to the first subject
        $subjects = $class->schedules()->with('subject')->get()->pluck('subject')->unique('id');

        if ($request->has('subject_id') && $request->subject_id) {
            $selectedSubject = Subject::find($request->subject_id);
        } else {
            $selectedSubject = $subjects->first();
        }

        if (! $selectedSubject) {
            return redirect()->back()->with('error', 'No subjects found for this class.');
        }

        $teacher = Auth::user()->teacher;
        if (! $teacher) {
            abort(403, 'You must be a registered teacher to manage oral participation.');
        }

        // Get all students enrolled in this class
        $students = $class->students()
            ->select(['students.id', 'students.first_name', 'students.last_name', 'students.gender'])
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();

        // Get all Oral Participation assessments for all quarters
        $allOralAssessments = Assessment::where('class_id', $class->id)
            ->where('subject_id', $selectedSubject->id)
            ->where('type', 'oral_participation')
            ->with('scores')
            ->orderBy('assessment_date', 'desc')
            ->get()
            ->groupBy('quarter');

        // Organize data by student and quarter (for the summary table)
        $studentsData = $students->map(function ($student) use ($allOralAssessments) {
            $studentData = [
                'student' => $student,
                'quarters' => [],
            ];

            // Process each quarter (1-4)
            for ($quarter = 1; $quarter <= 4; $quarter++) {
                $quarterAssessments = $allOralAssessments->get($quarter, collect());

                // Sum scores for this student across all sessions in this quarter
                $totalScore = 0;
                $totalMaxScore = 0;
                $hasParticipated = false;

                foreach ($quarterAssessments as $assessment) {
                    $scoreRecord = $assessment->scores->firstWhere('student_id', $student->id);
                    if ($scoreRecord) {
                        $totalScore += $scoreRecord->score;
                        $hasParticipated = true;
                    }
                    $totalMaxScore += $assessment->max_score;
                }

                $studentData['quarters'][$quarter] = [
                    'score' => $hasParticipated ? $totalScore : null,
                    'max_score' => $totalMaxScore,
                    'sessions_count' => $quarterAssessments->count(),
                ];
            }

            return $studentData;
        })->groupBy(fn ($item) => strtolower($item['student']->gender));

        $viewData = $this->pageData->buildViewData(
            $studentsData,
            $allOralAssessments,
            $class,
            $selectedSubject,
            $activeQuarterNumber,
        );

        return view('teacher.oral-participation.index', array_merge([
            'class' => $class,
            'subjects' => $subjects,
            'selectedSubject' => $selectedSubject,
            'studentsData' => $studentsData,
            'oralParticipationAssessments' => $allOralAssessments,
            'activeQuarterNumber' => $activeQuarterNumber,
        ], $viewData));
    }

    /**
     * Save oral participation scores.
     */
    public function saveScores(SaveOralParticipationScoresRequest $request, Classes $class)
    {
        abort_unless($request->user()->can('access', $class), 403, 'You do not advise or teach a subject in this class.');

        try {
            $validated = $request->validated();

            $teacher = Auth::user()->teacher;
            if (! $teacher) {
                return response()->json([
                    'success' => false,
                    'message' => 'Authenticated user is not a teacher.',
                ], 403);
            }

            $scoresInput = $request->scores ?? [];

            // Resolve every referenced assessment for this class in one query.
            $assessmentIds = collect($scoresInput)
                ->pluck('assessment_id')
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all();

            $assessments = Assessment::query()
                ->whereIn('id', $assessmentIds)
                ->where('class_id', $class->id)
                ->get()
                ->keyBy('id');

            $upsertRows = [];
            $deleteStudentIdsByAssessment = [];
            $now = now();

            foreach ($scoresInput as $scoreData) {
                $assessment = $assessments->get((int) $scoreData['assessment_id']);

                if (! $assessment) {
                    continue; // Skip invalid assessments
                }

                $score = $scoreData['score'];
                $studentId = (int) $scoreData['student_id'];

                // If score is null or empty, delete existing record
                if ($score === null || $score === '') {
                    $deleteStudentIdsByAssessment[$assessment->id][] = $studentId;

                    continue;
                }

                // Validate score against max score
                if ($assessment->max_score === null) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Please set the maximum score (total items) before entering scores.',
                    ], 422);
                }

                if ($score > $assessment->max_score) {
                    return response()->json([
                        'success' => false,
                        'message' => 'A score exceeds the maximum allowed score of '.$assessment->max_score.'.',
                    ], 422);
                }

                $upsertRows[] = [
                    'assessment_id' => $assessment->id,
                    'student_id' => $studentId,
                    'score' => (float) $score,
                    'remarks' => 'Oral Participation',
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            // One upsert / one delete per assessment instead of a write per row.
            if ($upsertRows !== []) {
                AssessmentScore::upsert(
                    $upsertRows,
                    ['assessment_id', 'student_id'],
                    ['score', 'remarks', 'updated_at']
                );
            }

            foreach ($deleteStudentIdsByAssessment as $assessmentId => $studentIds) {
                AssessmentScore::query()
                    ->where('assessment_id', $assessmentId)
                    ->whereIn('student_id', $studentIds)
                    ->delete();
            }

            $successCount = count($upsertRows);

            return response()->json([
                'success' => true,
                'message' => "{$successCount} oral participation scores saved successfully.",
                'saved_count' => $successCount,
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Unexpected error saving scores.',
                'error' => app()->environment('local') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Update maximum score for oral participation assessments.
     * Dynamically creates Performance Task 1 if it doesn't exist.
     */
    public function updateMaxScore(UpdateOralParticipationMaxScoreRequest $request, Classes $class)
    {
        abort_unless($request->user()->can('access', $class), 403, 'You do not advise or teach a subject in this class.');

        $validated = $request->validated();

        // Get active school year
        $activeSchoolYear = SchoolYear::active()->first();
        if (! $activeSchoolYear) {
            return response()->json([
                'success' => false,
                'message' => 'No active school year found.',
            ], 404);
        }

        // Find the first performance task for the specified quarter (which is Oral Participation)
        // Use the correct teacher ID (Subject Teacher) for attribution
        $correctTeacherId = $this->getTeacherIdForClassSubject($class->id, $request->subject_id);

        $assessment = $this->findOrMigrateOralParticipation($class->id, $request->subject_id, $request->quarter, $correctTeacherId);

        if (! $assessment) {
            // Create Oral Participation dynamically
            $assessment = Assessment::create([
                'class_id' => $class->id,
                'subject_id' => $request->subject_id,
                'teacher_id' => $correctTeacherId,
                'school_year_id' => $activeSchoolYear->id,
                'name' => 'Oral Participation',
                'type' => 'oral_participation',
                'max_score' => $request->max_score,
                'quarter' => $request->quarter,
                'assessment_date' => now()->toDateString(),
            ]);
        } else {
            $assessment->update(['max_score' => $request->max_score]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Maximum score updated successfully!',
            'max_score' => $assessment->max_score,
            'assessment_id' => $assessment->id,
        ]);
    }

    /**
     * Find the Oral Participation assessment securely using strict Type.
     * Migrates legacy records if found.
     */
    private function findOrMigrateOralParticipation($classId, $subjectId, $quarter, $teacherId = null)
    {
        $query = Assessment::where('class_id', $classId)
            ->where('subject_id', $subjectId)
            ->where('quarter', $quarter);

        if ($teacherId) {
            $query->where('teacher_id', $teacherId);
        }

        // 1. Look for explicit type 'oral_participation'
        $explicit = (clone $query)->where('type', 'oral_participation')->first();
        if ($explicit) {
            return $explicit;
        }

        // 2. Fallback: Find by "Strict Name" AND 'performance_tasks' (Previous Migration)
        $strictName = (clone $query)
            ->where('type', 'performance_tasks')
            ->where('name', 'ORAL PARTICIPATION (DO NOT RENAME)')
            ->first();

        if ($strictName) {
            // Migrate to new type
            $strictName->update(['type' => 'oral_participation', 'name' => 'Oral Participation']);

            return $strictName;
        }

        // 3. Fallback: Legacy First PT
        $legacy = (clone $query)
            ->where('type', 'performance_tasks')
            ->orderBy('assessment_date')
            ->orderBy('id')
            ->first();

        if ($legacy) {
            // Migrate to new type
            $legacy->update(['type' => 'oral_participation', 'name' => 'Oral Participation']);

            return $legacy;
        }

        return null;
    }

    /**
     * Get sections by grade level for AJAX filtering.
     */
    public function getSectionsByGradeLevel(Request $request): JsonResponse
    {
        $gradeLevelId = (int) $request->input('grade_level_id');
        if ($gradeLevelId < 1) {
            return response()->json(['sections' => []]);
        }

        $teacher = Auth::user()?->teacher;
        if (! $teacher) {
            return response()->json(['sections' => []], 403);
        }

        $activeSchoolYear = SchoolYear::active()->first();
        if (! $activeSchoolYear) {
            return response()->json(['sections' => []]);
        }

        $classes = Classes::query()
            ->where('school_year_id', $activeSchoolYear->id)
            ->whereHas('section', function ($query) use ($gradeLevelId) {
                $query->where('grade_level_id', $gradeLevelId);
            })
            ->whereHas('schedules', function ($query) use ($teacher) {
                $query->where('teacher_id', $teacher->id);
            })
            ->with('section.gradeLevel')
            ->get();

        $sections = $classes
            ->map(function (Classes $class) {
                return [
                    // Expose class id as id so the UI can route to /teacher/oral-participation/{class}
                    'id' => $class->id,
                    'class_id' => $class->id,
                    'name' => $class->section?->name,
                    'grade_level_name' => $class->section?->gradeLevel?->name,
                ];
            })
            ->filter(fn (array $section) => filled($section['name']))
            ->sortBy('name')
            ->values();

        return response()->json(['sections' => $sections]);
    }

    /**
     * Get students with their existing oral participation scores for a specific quarter.
     * Used by the quick add modal.
     */
    public function getStudentsWithScores(OralParticipationScoresQueryRequest $request, Classes $class)
    {
        $validated = $request->validated();

        $teacher = Auth::user()->teacher;
        if (! $teacher) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $subjectId = $request->subject_id;
        $quarter = (int) $request->quarter;

        // Get the oral participation assessment (first performance task) for this quarter
        $assessment = $this->findOrMigrateOralParticipation($class->id, $subjectId, $quarter);
        if ($assessment) {
            $assessment->load('scores');
        }

        // Get all students enrolled in this class
        $students = $class->students()->orderBy('last_name')->orderBy('first_name')->get();

        $studentsData = $students->map(function ($student) use ($assessment) {
            $score = null;
            if ($assessment) {
                $scoreRecord = $assessment->scores->firstWhere('student_id', $student->id);
                $score = $scoreRecord ? $scoreRecord->score : null;
            }

            return [
                'id' => $student->id,
                'first_name' => $student->first_name,
                'last_name' => $student->last_name,
                'score' => $score,
            ];
        });

        return response()->json([
            'students' => $studentsData,
            'max_score' => $assessment ? $assessment->max_score : 10,
            'assessment_id' => $assessment ? $assessment->id : null,
        ]);
    }

    /**
     * Quick save oral participation scores from the modal.
     * Updates max score and saves all student scores in one request.
     * Dynamically creates Performance Task 1 if it doesn't exist.
     */
    public function quickSave(QuickSaveOralParticipationRequest $request, Classes $class)
    {
        abort_unless($request->user()->can('access', $class), 403, 'You do not advise or teach a subject in this class.');

        try {
            $validated = $request->validated();

            $teacher = Auth::user()->teacher;
            if (! $teacher) {
                return response()->json([
                    'success' => false,
                    'message' => 'Authenticated user is not a teacher.',
                ], 403);
            }

            $subjectId = $request->subject_id;
            $quarter = (int) $request->quarter;
            $maxScore = $request->max_score;

            // Get active school year
            $activeSchoolYear = SchoolYear::active()->first();
            if (! $activeSchoolYear) {
                return response()->json([
                    'success' => false,
                    'message' => 'No active school year found.',
                ], 404);
            }

            // Validate every score before updating the assessment or writing.
            foreach ($request->scores as $scoreData) {
                if ($scoreData['score'] > $maxScore) {
                    return response()->json([
                        'success' => false,
                        'message' => "Score for a student exceeds the maximum score of {$maxScore}.",
                    ], 422);
                }
            }

            // Get or create the oral participation assessment (first performance task)
            // Use correct teacher attribution
            $correctTeacherId = $this->getTeacherIdForClassSubject($class->id, $subjectId);

            $assessment = $this->findOrMigrateOralParticipation($class->id, $subjectId, $quarter, $correctTeacherId);

            if (! $assessment) {
                // Create Oral Participation dynamically
                $assessment = Assessment::create([
                    'class_id' => $class->id,
                    'subject_id' => $subjectId,
                    'teacher_id' => $correctTeacherId,
                    'school_year_id' => $activeSchoolYear->id,
                    'name' => 'Oral Participation',
                    'type' => 'oral_participation',
                    'max_score' => $maxScore,
                    'quarter' => $quarter,
                    'assessment_date' => now()->toDateString(),
                ]);
            } else {
                // Update max score for existing assessment
                $assessment->update(['max_score' => $maxScore]);
            }

            // Save all scores in one upsert.
            $now = now();
            $scoreRows = [];

            foreach ($request->scores as $scoreData) {
                $scoreRows[] = [
                    'assessment_id' => $assessment->id,
                    'student_id' => (int) $scoreData['student_id'],
                    'score' => (float) $scoreData['score'],
                    'remarks' => 'Oral Participation',
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            if ($scoreRows !== []) {
                AssessmentScore::upsert(
                    $scoreRows,
                    ['assessment_id', 'student_id'],
                    ['score', 'remarks', 'updated_at']
                );
            }

            $successCount = count($scoreRows);

            return response()->json([
                'success' => true,
                'message' => "{$successCount} scores saved successfully.",
                'saved_count' => $successCount,
                'assessment_id' => $assessment->id,
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Unexpected error saving scores.',
                'error' => app()->environment('local') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Helper to get the correct teacher ID for a class and subject.
     * Checks the schedule first, falls back to authenticated teacher if not found or if the user is the adviser.
     */
    private function getTeacherIdForClassSubject($classId, $subjectId)
    {
        // Find the schedule for this class and subject
        $schedule = \App\Models\Schedule::where('class_id', $classId)
            ->where('subject_id', $subjectId)
            ->with('teacher') // Ensure teacher relationship is loaded
            ->first();

        if ($schedule && $schedule->teacher) {
            return $schedule->teacher->id;
        }

        // Fallback to the authenticated teacher (e.g., if they are the adviser)
        return Auth::user()->teacher->id;
    }

    /**
     * Create a new oral participation session (Assessment).
     * Creates a NEW assessment record for each session instead of accumulating.
     */
    public function appendScores(AppendOralParticipationScoresRequest $request, Classes $class)
    {
        abort_unless($request->user()->can('access', $class), 403, 'You do not advise or teach a subject in this class.');

        try {
            $validated = $request->validated();

            $teacher = Auth::user()->teacher;
            if (! $teacher) {
                return response()->json([
                    'success' => false,
                    'message' => 'Authenticated user is not a teacher.',
                ], 403);
            }

            $subjectId = $request->subject_id;
            $quarter = (int) $request->quarter;
            $sessionMaxScore = $request->session_max_score;

            // Get active school year
            $activeSchoolYear = SchoolYear::active()->first();
            if (! $activeSchoolYear) {
                return response()->json([
                    'success' => false,
                    'message' => 'No active school year found.',
                ], 404);
            }

            $activeQuarterNumber = (int) ($activeSchoolYear->currentQuarter()?->quarter ?? 0);
            if ($activeQuarterNumber < 1) {
                return response()->json([
                    'success' => false,
                    'message' => 'No active quarter found for the current school year.',
                ], 422);
            }

            if ($quarter !== $activeQuarterNumber) {
                return response()->json([
                    'success' => false,
                    'message' => 'Oral participation sessions can only be recorded for the active quarter (Quarter '.$activeQuarterNumber.').',
                ], 422);
            }

            $correctTeacherId = $this->getTeacherIdForClassSubject($class->id, $subjectId);

            // Create a NEW assessment record for this session
            $assessment = Assessment::create([
                'class_id' => $class->id,
                'subject_id' => $subjectId,
                'teacher_id' => $correctTeacherId,
                'school_year_id' => $activeSchoolYear->id,
                'name' => 'Oral Participation - '.now()->format('M d, Y'),
                'type' => 'oral_participation',
                'max_score' => $sessionMaxScore,
                'quarter' => $quarter,
                'assessment_date' => now()->toDateString(),
            ]);

            $invalidScoreEntries = [];
            $scoreRows = [];
            $now = now();

            foreach ($request->scores as $scoreData) {
                $score = $scoreData['score'];

                if ($score > $sessionMaxScore) {
                    $invalidScoreEntries[] = [
                        'student_id' => (int) $scoreData['student_id'],
                        'score' => $score,
                    ];

                    continue;
                }

                if ($score > 0) {
                    $scoreRows[] = [
                        'assessment_id' => $assessment->id,
                        'student_id' => (int) $scoreData['student_id'],
                        'score' => (float) $score,
                        'remarks' => 'Oral Participation',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }

            if ($invalidScoreEntries !== []) {
                // Resolve all offending student names in one query for the message.
                $studentsById = Student::query()
                    ->select(['id', 'first_name', 'last_name'])
                    ->whereIn('id', array_column($invalidScoreEntries, 'student_id'))
                    ->get()
                    ->keyBy('id');

                $invalidScores = array_map(function (array $entry) use ($studentsById): string {
                    $student = $studentsById->get($entry['student_id']);
                    $name = $student ? $student->first_name.' '.$student->last_name : 'Unknown';

                    return $name.' ('.$entry['score'].'/'.$sessionMaxScore.')';
                }, $invalidScoreEntries);

                return response()->json([
                    'success' => false,
                    'message' => 'The following scores exceed the maximum of '.$sessionMaxScore.': '.implode(', ', $invalidScores),
                ], 422);
            }

            if ($scoreRows !== []) {
                AssessmentScore::insert($scoreRows);
            }

            $successCount = count($scoreRows);

            return response()->json([
                'success' => true,
                'message' => "Session created with max score of {$sessionMaxScore}. {$successCount} student scores recorded.",
                'saved_count' => $successCount,
                'assessment_id' => $assessment->id,
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            $errors = $e->errors();
            $firstError = collect($errors)->flatten()->first();

            return response()->json([
                'success' => false,
                'message' => 'Validation failed: '.$firstError,
                'errors' => $errors,
            ], 422);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Unexpected error saving scores.',
                'error' => app()->environment('local') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Get scores for a specific oral participation session.
     */
    public function getSessionScores(Classes $class, Assessment $assessment)
    {
        abort_unless(request()->user()->can('access', $class), 403, 'You do not advise or teach a subject in this class.');

        // Verify this assessment belongs to this class and is oral participation
        if ($assessment->class_id !== $class->id || $assessment->type !== 'oral_participation') {
            return response()->json(['error' => 'Invalid session'], 404);
        }

        $students = $class->students()->orderBy('last_name')->orderBy('first_name')->get();
        $scores = $assessment->scores->keyBy('student_id');

        $data = $students->map(function ($student) use ($assessment, $scores) {
            $scoreRecord = $scores->get($student->id);
            $score = $scoreRecord ? $scoreRecord->score : 0;

            return [
                'student_id' => $student->id,
                'student_name' => $student->last_name.', '.$student->first_name,
                'gender' => $student->gender,
                'score' => $score,
                'max_score' => $assessment->max_score,
                'percentage' => $assessment->max_score > 0 ? ($score / $assessment->max_score) * 100 : 0,
            ];
        });

        return response()->json([
            'assessment' => [
                'id' => $assessment->id,
                'name' => $assessment->name,
                'date' => \Carbon\Carbon::parse($assessment->assessment_date)->format('M d, Y'),
                'max_score' => $assessment->max_score,
                'quarter' => $assessment->quarter,
            ],
            'scores' => $data,
        ]);
    }
}
