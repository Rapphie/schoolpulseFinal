<?php

namespace App\Policies;

use App\Models\Attendance;
use App\Models\User;

class AttendancePolicy
{
    /**
     * A user may modify an attendance record when they created it.
     * The teacher-facing attendance list is already scoped to the
     * authenticated teacher, so this keeps editing consistent with it.
     */
    public function manage(User $user, Attendance $attendance): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        $teacher = $user->teacher;

        return $teacher && (int) $attendance->teacher_id === (int) $teacher->id;
    }
}
