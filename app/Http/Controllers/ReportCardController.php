<?php

namespace App\Http\Controllers;

use App\Http\Requests\UploadReportCardRequest;
use App\Imports\ReportCardImport;
use App\Models\Grade;
use App\Models\GradeLevel;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentProfile;
use App\Models\Subject;
use App\Models\Teacher;
use App\Support\Quarters;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class ReportCardController extends Controller
{
    public function index()
    {
        return view('report-cards');
    }

    public function upload(UploadReportCardRequest $request)
    {
        $import = new ReportCardImport;
        Excel::import($import, $request->file('report_card_file'));
        $extractedData = $import->getExtractedData();

        DB::beginTransaction();

        try {
            $headers = $extractedData['headers'];

            // --- SCHOOL YEAR ---
            $schoolYearName = $headers['school_year'] ?? null;
            if (! $schoolYearName) {
                throw new \Exception('School Year not found.');
            }

            $schoolYear = SchoolYear::query()
                ->where('name', $schoolYearName)
                ->orWhere('name', 'like', '%'.$schoolYearName.'%')
                ->first();

            if (! $schoolYear) {
                throw new \Exception('School Year "'.$schoolYearName.'" does not exist.');
            }

            // --- GRADE & SECTION ---
            $gradeSection = $headers['grade_section'] ?? null;
            if (! $gradeSection) {
                throw new \Exception('Grade & Section not found.');
            }

            preg_match('/(\d+)\s*-\s*(.*)/', $gradeSection, $matches);
            if (count($matches) < 3) {
                throw new \Exception('Could not parse Grade & Section: '.$gradeSection);
            }

            $gradeLevelNumber = (int) $matches[1];
            $sectionName = trim($matches[2]);

            $gradeLevel = GradeLevel::where('level', $gradeLevelNumber)->firstOrFail();
            $section = Section::where('name', $sectionName)->where('grade_level_id', $gradeLevel->id)->firstOrFail();

            // --- SUBJECT ---
            $subjectName = $headers['subject'] ?? null;
            if (! $subjectName) {
                throw new \Exception('Subject not found.');
            }

            $subject = Subject::query()
                ->where('name', $subjectName)
                ->where(function ($query) use ($gradeLevel) {
                    $query->whereHas('gradeLevelSubjects', function ($gradeLevelSubjectQuery) use ($gradeLevel) {
                        $gradeLevelSubjectQuery
                            ->where('grade_level_id', $gradeLevel->id)
                            ->where('is_active', true);
                    })->orWhere('grade_level_id', $gradeLevel->id);
                })
                ->firstOrFail();

            // --- TEACHER ---
            $teacherName = $headers['teacher'] ?? null;
            if (! $teacherName) {
                throw new \Exception('Teacher not found.');
            }

            $nameParts = explode(' ', trim($teacherName));
            $firstName = $nameParts[0];
            $lastName = count($nameParts) > 1 ? array_pop($nameParts) : '';

            $teacherQuery = Teacher::query();
            if ($firstName) {
                $teacherQuery->whereHas('user', function ($query) use ($firstName, $lastName) {
                    $query->where('last_name', $lastName)->where('first_name', 'LIKE', $firstName.'%');
                });
            } else {
                $teacherQuery->whereHas('user', function ($query) use ($lastName) {
                    $query->where('first_name', $lastName)->orWhere('last_name', $lastName);
                });
            }
            $teacher = $teacherQuery->firstOrFail();

            // A teacher may only import grades for themselves; admins may
            // import on any teacher's behalf.
            if (! Auth::user()?->hasRole('admin')) {
                $currentTeacherId = Teacher::where('user_id', Auth::id())->value('id');

                if (! $currentTeacherId || (int) $currentTeacherId !== (int) $teacher->id) {
                    throw new \Exception('You can only import report cards for grades recorded under your own account.');
                }
            }

            // --- STUDENTS ---
            // Parse every name first, then resolve the candidates in one query
            // instead of a lookup per row.
            $parsedStudents = [];
            foreach ([
                ['names' => $extractedData['male_students'], 'grades' => $extractedData['male_grades']],
                ['names' => $extractedData['female_students'], 'grades' => $extractedData['female_grades']],
            ] as $group) {
                foreach ($group['names'] as $index => $studentName) {
                    $parsed = $this->parseStudentName((string) $studentName);

                    if ($parsed === null) {
                        continue;
                    }

                    $parsedStudents[] = [
                        'last_name' => $parsed['last_name'],
                        'first_name' => $parsed['first_name'],
                        'grades' => $group['grades'][$index] ?? [],
                    ];
                }
            }

            if ($parsedStudents === []) {
                throw new \Exception('No student rows could be read from the report card.');
            }

            $lastNames = array_values(array_unique(array_map(
                fn (array $student): string => mb_strtolower($student['last_name']),
                $parsedStudents
            )));

            $studentCandidates = Student::query()
                ->select(['id', 'first_name', 'last_name'])
                ->whereIn(DB::raw('LOWER(last_name)'), $lastNames)
                ->get();

            $studentByKey = [];
            foreach ($studentCandidates as $candidate) {
                $studentByKey[mb_strtolower($candidate->last_name).'|'.mb_strtolower((string) $candidate->first_name)] = $candidate;
            }

            $matchedStudents = [];
            foreach ($parsedStudents as $parsedStudent) {
                $lastNameKey = mb_strtolower($parsedStudent['last_name']);
                $firstNameKey = mb_strtolower($parsedStudent['first_name']);

                foreach ($studentByKey as $key => $candidate) {
                    [$candidateLastName, $candidateFirstName] = explode('|', $key, 2);

                    if ($candidateLastName === $lastNameKey && str_starts_with($candidateFirstName, $firstNameKey)) {
                        $matchedStudents[] = [
                            'student' => $candidate,
                            'grades' => $parsedStudent['grades'],
                        ];

                        break;
                    }
                }
            }

            if ($matchedStudents === []) {
                throw new \Exception('None of the students on the report card were found in the system.');
            }

            $profileIdByStudentId = StudentProfile::query()
                ->whereIn('student_id', array_map(fn (array $matched): int => (int) $matched['student']->id, $matchedStudents))
                ->where('school_year_id', $schoolYear->id)
                ->pluck('id', 'student_id')
                ->all();

            $now = now();
            $gradeRows = [];

            foreach ($matchedStudents as $matched) {
                $studentId = (int) $matched['student']->id;

                foreach ($matched['grades'] as $quarter => $gradeValue) {
                    if (! is_numeric($gradeValue)) {
                        continue;
                    }

                    $quarterString = (string) $quarter;
                    $gradeRows[] = [
                        'student_id' => $studentId,
                        'student_profile_id' => $profileIdByStudentId[$studentId] ?? null,
                        'subject_id' => $subject->id,
                        'teacher_id' => $teacher->id,
                        'school_year_id' => $schoolYear->id,
                        'quarter' => $quarterString,
                        'quarter_int' => Quarters::tryFromValue($quarterString),
                        'grade' => (float) $gradeValue,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }

            if ($gradeRows !== []) {
                DB::table('grades')->upsert(
                    $gradeRows,
                    ['student_id', 'subject_id', 'quarter', 'teacher_id', 'school_year_id'],
                    ['student_profile_id', 'quarter_int', 'grade', 'updated_at']
                );
            }

            DB::commit();

            return back()->with('success', 'Report card data imported and saved successfully!');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->with('error', 'Error saving data: '.$e->getMessage());
        }
    }

    /**
     * @return array{first_name: string, last_name: string}|null
     */
    private function parseStudentName(string $studentName): ?array
    {
        $parts = explode(',', $studentName, 2);

        if (count($parts) < 2) {
            return null;
        }

        [$lastName, $firstNameRaw] = array_map('trim', $parts);

        // Remove any middle initials (single capital letter with optional period).
        $firstNameParts = array_filter(
            explode(' ', $firstNameRaw),
            fn (string $part): bool => ! preg_match('/^[A-Z]\.?$/', $part)
        );

        $firstName = trim(implode(' ', $firstNameParts));

        if ($firstName === '' || $lastName === '') {
            return null;
        }

        return ['first_name' => $firstName, 'last_name' => $lastName];
    }
}
