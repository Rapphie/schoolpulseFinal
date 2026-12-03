<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreGradeLevelRequest;
use App\Http\Requests\Admin\UpdateGradeLevelRequest;
use App\Models\Classes;
use App\Models\GradeLevel;
use App\Models\GradeLevelSubject;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\Subject;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GradeLevelController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $gradeLevels = GradeLevel::orderBy('level')->get();

        return view('admin.grade-levels.index', compact('gradeLevels'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreGradeLevelRequest $request)
    {
        $activeSchoolYear = SchoolYear::getActive();
        if (! $activeSchoolYear) {
            return back()->with('error', 'Cannot create grade level because no school year is active.');
        }

        $validated = $request->validated();
        $validatedGrade = ['name' => $validated['name'], 'level' => $validated['level']];
        $validatedSections = ['sections' => $validated['sections'] ?? []];

        try {
            $sectionNames = collect($validatedSections['sections'] ?? [])
                ->filter(fn (?string $sectionName) => filled($sectionName))
                ->unique()
                ->values();

            $gradeLevel = DB::transaction(function () use ($validatedGrade, $activeSchoolYear, $sectionNames): GradeLevel {
                $gradeLevel = GradeLevel::create($validatedGrade);

                $this->assignDefaultSubjects($gradeLevel);

                foreach ($sectionNames as $sectionName) {
                    $section = Section::firstOrCreate(
                        [
                            'name' => $sectionName,
                            'grade_level_id' => $gradeLevel->id,
                        ]
                    );

                    Classes::firstOrCreate(
                        [
                            'section_id' => $section->id,
                            'school_year_id' => $activeSchoolYear->id,
                        ],
                        [
                            'capacity' => 40,
                        ]
                    );
                }

                return $gradeLevel;
            });
        } catch (\Throwable $th) {
            return redirect()->route('admin.grade-levels.index')->with('error', 'Incorrect input or duplicate grade level');
        }

        return redirect()->route('admin.subjects.index', ['grade_level' => $gradeLevel->id, 'openModal' => 'true'])
            ->with('success', 'Grade Level and its sections have been created successfully.');
    }

    private function assignDefaultSubjects(GradeLevel $gradeLevel): void
    {
        $defaultSubjects = $this->defaultSubjectsByLevel((int) $gradeLevel->level);

        foreach ($defaultSubjects as $subjectName) {
            $subject = Subject::where('name', $subjectName)
                ->first();

            if (! $subject) {
                $subject = Subject::create([
                    'grade_level_id' => $gradeLevel->id,
                    'name' => $subjectName,
                    'code' => $this->generateUniqueSubjectCode($subjectName),
                    'description' => null,
                    'is_active' => true,
                ]);
            }

            $gradeLevelSubject = GradeLevelSubject::firstOrNew([
                'grade_level_id' => $gradeLevel->id,
                'subject_id' => $subject->id,
            ]);

            if (! $gradeLevelSubject->exists) {
                $gradeLevelSubject->fill([
                    'is_active' => true,
                    ...GradeLevelSubject::defaultAssessmentWeights(),
                ]);
            } elseif (! $gradeLevelSubject->is_active) {
                $gradeLevelSubject->is_active = true;
            }

            $gradeLevelSubject->save();
        }
    }

    /**
     * @return array<int, string>
     */
    private function defaultSubjectsByLevel(int $level): array
    {
        return match ($level) {
            1 => ['Language', 'Reading and Literacy', 'Mathematics', 'Makabansa', 'GMRC'],
            2 => ['Filipino', 'English', 'Mathematics', 'Makabansa', 'GMRC'],
            3 => ['Filipino', 'English', 'Science', 'Mathematics', 'Makabansa', 'GMRC'],
            4, 5 => ['Filipino', 'English', 'Science', 'Mathematics', 'AP', 'Music', 'Arts', 'Physical Education', 'Health', 'EPP', 'GMRC'],
            6 => ['Filipino', 'English', 'Science', 'Mathematics', 'AP', 'Music', 'Arts', 'Physical Education', 'Health', 'TLE', 'ESP'],
            default => [],
        };
    }

    private function generateUniqueSubjectCode(string $subjectName): string
    {
        $tokens = collect(preg_split('/[^A-Za-z0-9]+/', $subjectName) ?: [])
            ->filter(fn (string $token): bool => $token !== '')
            ->values();

        $baseCode = $tokens->count() > 1
            ? $tokens->map(fn (string $token): string => Str::upper(Str::substr($token, 0, 1)))->implode('')
            : Str::upper(Str::substr((string) ($tokens->first() ?? $subjectName), 0, 8));

        $candidateCode = $baseCode;
        $suffix = 2;

        while (Subject::where('code', $candidateCode)->exists()) {
            $candidateCode = $baseCode.$suffix;
            $suffix++;
        }

        return $candidateCode;
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateGradeLevelRequest $request, GradeLevel $gradeLevel)
    {
        $validated = $request->validated();

        $gradeLevel->update($validated);

        return redirect()->route('admin.grade-levels.index')
            ->with('success', 'Grade Level updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(GradeLevel $gradeLevel)
    {
        $activeSchoolYear = SchoolYear::getActive();

        if ($activeSchoolYear) {
            $hasActiveSections = $gradeLevel->sections()
                ->whereHas('classes', function ($query) use ($activeSchoolYear) {
                    $query->where('school_year_id', $activeSchoolYear->id);
                })->exists();

            if ($hasActiveSections) {
                return redirect()->route('admin.grade-levels.index')
                    ->with('error', 'Grade Level with active sections cannot be deleted.');
            }
        }

        try {
            $gradeLevel->delete();

            return redirect()->route('admin.grade-levels.index')
                ->with('success', 'Grade Level deleted successfully.');
        } catch (\Throwable $th) {
            return redirect()->route('admin.grade-levels.index')
                ->with('error', 'Grade Level cannot be deleted. It may be linked to other active records.');
        }
    }
}
