<?php

namespace App\Services;

use App\Models\Classes;
use App\Models\GradeLevel;
use App\Models\Schedule;
use App\Models\Teacher;

/**
 * Validates that a teacher may become the adviser of a section's class.
 *
 * The same three-rule check previously lived as three copies in the
 * section management controller: block advisers have a full load, a
 * teacher can advise only one section per school year, and block-section
 * (Grades 1-3) advisers cannot carry other subject loads.
 */
class AdvisoryAssignmentService
{
    /**
     * Returns the human-readable reason the teacher cannot advise the
     * target grade level, or null when the assignment is allowed.
     *
     * @param  int  $targetGradeLevelId  Grade level of the section being advised.
     * @param  int|null  $ignoreClassId  The class being re-assigned, when
     *                                   updating an existing advisory.
     */
    public function conflictFor(int $teacherId, int $schoolYearId, int $targetGradeLevelId, ?int $ignoreClassId = null): ?string
    {
        if (Teacher::isBlockAdviser($teacherId, $schoolYearId, $ignoreClassId)) {
            return 'This teacher is already a block adviser and cannot be assigned additional advisory loads.';
        }

        $existingAdvisory = Classes::query()
            ->where('teacher_id', $teacherId)
            ->where('school_year_id', $schoolYearId)
            ->when($ignoreClassId, fn ($query) => $query->where('id', '!=', $ignoreClassId))
            ->with('section.gradeLevel')
            ->first();

        if ($existingAdvisory) {
            $sectionName = $existingAdvisory->section?->name ?? 'another section';
            $gradeLabel = $existingAdvisory->section?->gradeLevel?->name ?? 'Unknown Grade';

            return "This teacher is already assigned as adviser to {$gradeLabel} - {$sectionName}. "
                .'Teachers can only be an adviser to one section.';
        }

        $targetLevel = (int) GradeLevel::query()->whereKey($targetGradeLevelId)->value('level');

        if (in_array($targetLevel, Teacher::BLOCK_ADVISER_GRADE_LEVELS, true)) {
            $hasSubjectLoad = Schedule::query()
                ->where('teacher_id', $teacherId)
                ->whereHas('class', fn ($query) => $query->where('school_year_id', $schoolYearId))
                ->when($ignoreClassId, fn ($query) => $query->where('class_id', '!=', $ignoreClassId))
                ->exists();

            if ($hasSubjectLoad) {
                return 'This teacher has existing subject loads and cannot be a block adviser.';
            }
        }

        return null;
    }
}
