<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveClassRecordRequest;
use App\Http\Requests\UploadClassRecordRequest;
use App\Imports\ClassRecordImport;
use App\Models\Classes;
use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Facades\Excel;

class ClassRecordController extends Controller
{
    public function upload(UploadClassRecordRequest $request)
    {
        // Create a new instance of our import class
        $import = new ClassRecordImport;

        // Import the file and pass our import object to it
        Excel::import($import, $request->file('class_record_file'));

        // The import object now holds our extracted data
        $headerData = $import->getExtractedHeaderData();
        $maleStudents = $import->getMaleStudents();
        $femaleStudents = $import->getFemaleStudents();

        // Return the consolidated data as a JSON response
        return response()->json([
            'headerData' => $headerData,
            'maleStudents' => $maleStudents,
            'femaleStudents' => $femaleStudents,
        ]);
    }

    public function saveClassRecord(SaveClassRecordRequest $request)
    {
        $data = $request->validated();

        $userId = Auth::id();
        $teacherId = Teacher::where('user_id', $userId)->value('id');

        $maleStudents = array_map(
            fn (array $student): array => array_merge($student, ['gender' => 'male']),
            $data['maleStudents'],
        );
        $femaleStudents = array_map(
            fn (array $student): array => array_merge($student, ['gender' => 'female']),
            $data['femaleStudents'],
        );

        // A section may only be populated by an admin, or by a teacher who
        // actually advises/teaches a class in it for the active school year.
        $sectionId = $data['section_id'] ?? null;
        if ($sectionId !== null) {
            $authorizationError = $this->assertCanImportIntoSection((int) $sectionId, $teacherId);

            if ($authorizationError !== null) {
                return response()->json(['error' => true, 'message' => $authorizationError], 403);
            }
        }

        $allStudents = array_merge($maleStudents, $femaleStudents);

        try {
            // Detect duplicates before writing anything, so a conflict never
            // leaves a partially-imported class behind.
            $existingFullNames = $this->existingStudentNames($allStudents);

            if (! empty($existingFullNames)) {
                $count = count($existingFullNames);
                $plural = $count === 1 ? 'student' : 'students';
                $studentList = '';

                foreach ($existingFullNames as $index => $name) {
                    $studentList .= ($index + 1).'. '.$name."\n";
                }

                return response()->json([
                    'error' => true,
                    'message' => "Found {$count} duplicate {$plural}. The following students already exist and were not re-added:\n\n".trim($studentList),
                ], 409);
            }

            DB::transaction(function () use ($allStudents, $sectionId): void {
                $now = now();
                $rows = [];

                foreach ($allStudents as $studentData) {
                    $rows[] = [
                        'student_id' => Student::generateStudentId(),
                        'lrn' => $studentData['lrn'] ?? null,
                        'first_name' => $studentData['first_name'],
                        'last_name' => $studentData['last_name'],
                        'gender' => $studentData['gender'],
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                if ($rows !== []) {
                    Student::insert($rows);
                }

                Log::info('ClassRecord import created students', [
                    'count' => count($rows),
                    'section_id' => $sectionId,
                ]);
            });

            return response()->json(['success' => true, 'message' => 'Class record saved successfully!']);
        } catch (\Throwable $th) {
            Log::error('ClassRecordController@saveClassRecord error: '.$th->getMessage(), ['exception' => $th]);

            return response()->json(['error' => true, 'message' => 'Failed to save class record: '.$th->getMessage()]);
        }
    }

    /**
     * Return an error message when the current user may not import into the
     * section, or null when allowed.
     */
    private function assertCanImportIntoSection(int $sectionId, ?int $teacherId): ?string
    {
        if (Auth::user()?->hasRole('admin')) {
            return null;
        }

        if (! $teacherId) {
            return 'Only teachers can import class records.';
        }

        $hasClassAccess = Classes::query()
            ->where('section_id', $sectionId)
            ->where(function ($query) use ($teacherId): void {
                $query->where('teacher_id', $teacherId)
                    ->orWhereHas('schedules', fn ($scheduleQuery) => $scheduleQuery->where('teacher_id', $teacherId));
            })
            ->exists();

        return $hasClassAccess
            ? null
            : 'You can only import class records for your own advisory or scheduled classes.';
    }

    /**
     * @param  array<int, array{first_name: string, last_name: string}>  $students
     * @return array<int, string> "Last, First" names that already exist
     */
    private function existingStudentNames(array $students): array
    {
        if ($students === []) {
            return [];
        }

        // Match candidates by last name in one query, then compare full names
        // in PHP; the previous OR chain grew one predicate per student.
        $lastNames = array_values(array_unique(array_map(
            fn (array $student): string => mb_strtolower(trim((string) $student['last_name'])),
            $students
        )));

        $existing = Student::query()
            ->whereIn(DB::raw('LOWER(last_name)'), $lastNames)
            ->get(['first_name', 'last_name'])
            ->map(fn (Student $student): string => mb_strtolower($student->last_name.'|'.$student->first_name))
            ->all();

        $existingLookup = array_fill_keys($existing, true);
        $names = [];

        // Preserve the input order in the message.
        foreach ($students as $student) {
            $fullName = $student['last_name'].', '.$student['first_name'];
            $key = mb_strtolower($student['last_name'].'|'.$student['first_name']);

            if (isset($existingLookup[$key]) && ! in_array($fullName, $names, true)) {
                $names[] = $fullName;
            }
        }

        return $names;
    }
}
