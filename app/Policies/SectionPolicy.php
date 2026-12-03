<?php

namespace App\Policies;

use App\Models\Classes;
use App\Models\Section;
use App\Models\User;

class SectionPolicy
{
    /**
     * A user may act on a section when they advise or teach a subject in
     * one of its classes. Admins may act on any section.
     */
    public function access(User $user, Section $section): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        $teacher = $user->teacher;

        if (! $teacher) {
            return false;
        }

        return Classes::query()
            ->where('section_id', $section->id)
            ->where(function ($query) use ($teacher) {
                $query->where('teacher_id', $teacher->id)
                    ->orWhereHas('schedules', function ($scheduleQuery) use ($teacher) {
                        $scheduleQuery->where('schedules.teacher_id', $teacher->id);
                    });
            })
            ->exists();
    }
}
