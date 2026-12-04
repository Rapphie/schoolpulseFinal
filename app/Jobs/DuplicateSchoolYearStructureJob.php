<?php

namespace App\Jobs;

use App\Models\Classes;
use App\Models\Schedule;
use App\Models\Subject;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

/**
 * Copies the previous school year's class structure (and the auto-generated
 * Grade 1-3 adviser schedules) into a newly created school year.
 *
 * Creating a school year used to duplicate every class and schedule inside
 * the HTTP request; the controller now commits the school year and queues
 * this copy step.
 */
class DuplicateSchoolYearStructureJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 120;

    /** @var array<int, int> */
    public array $backoff = [5, 30, 60];

    public function __construct(
        public int $newSchoolYearId,
        public int $previousSchoolYearId,
    ) {}

    public function handle(): void
    {
        $previousClasses = Classes::query()
            ->where('school_year_id', $this->previousSchoolYearId)
            ->with('section.gradeLevel')
            ->get();

        if ($previousClasses->isEmpty()) {
            return;
        }

        DB::transaction(function () use ($previousClasses): void {
            foreach ($previousClasses as $previousClass) {
                $newClass = Classes::create([
                    'section_id' => $previousClass->section_id,
                    'school_year_id' => $this->newSchoolYearId,
                    'teacher_id' => $previousClass->teacher_id,
                    'capacity' => $previousClass->capacity,
                ]);

                // For Grade 1, 2, 3: auto-create schedules with the adviser as
                // teacher for every subject.
                $gradeValue = optional(optional($previousClass->section)->gradeLevel)->level;

                if (! is_null($gradeValue) && in_array($gradeValue, [1, 2, 3], true) && $previousClass->teacher_id) {
                    $subjects = Subject::query()
                        ->select(['id'])
                        ->where('grade_level_id', $previousClass->section->grade_level_id)
                        ->get();

                    $scheduleRows = $subjects->map(fn (Subject $subject): array => [
                        'class_id' => $newClass->id,
                        'subject_id' => $subject->id,
                        'teacher_id' => $previousClass->teacher_id,
                        'day_of_week' => json_encode(['monday', 'tuesday', 'wednesday', 'thursday', 'friday']),
                        'start_time' => '00:00',
                        'end_time' => '00:00',
                        'room' => null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ])->all();

                    if ($scheduleRows !== []) {
                        Schedule::insert($scheduleRows);
                    }
                }
            }
        });
    }
}
