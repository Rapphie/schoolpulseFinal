<?php

namespace App\Policies;

use App\Models\Student;
use App\Models\User;

class StudentPolicy
{
    /**
     * A user may act on a student when the student is enrolled in one of
     * the classes they advise or teach a scheduled subject in (any school
     * year, so historical profiles stay reachable). Admins may act on
     * any student.
     */
    public function access(User $user, Student $student): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        $teacher = $user->teacher;

        if (! $teacher) {
            return false;
        }

        return $student->enrollments()
            ->whereHas('class', function ($classQuery) use ($teacher) {
                $classQuery->where('teacher_id', $teacher->id)
                    ->orWhereHas('schedules', function ($scheduleQuery) use ($teacher) {
                        $scheduleQuery->where('schedules.teacher_id', $teacher->id);
                    });
            })
            ->exists();
    }
}
