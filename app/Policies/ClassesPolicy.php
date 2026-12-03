<?php

namespace App\Policies;

use App\Models\Classes;
use App\Models\User;

class ClassesPolicy
{
    /**
     * A user may act on a class when they advise it or teach a
     * scheduled subject in it. Admins may act on any class.
     */
    public function access(User $user, Classes $class): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        $teacher = $user->teacher;

        if (! $teacher) {
            return false;
        }

        if ((int) $class->teacher_id === (int) $teacher->id) {
            return true;
        }

        return $class->schedules()
            ->where('schedules.teacher_id', $teacher->id)
            ->exists();
    }

    /**
     * Only the assigned adviser (or an admin) may manage a class.
     */
    public function advise(User $user, Classes $class): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        $teacher = $user->teacher;

        return $teacher && (int) $class->teacher_id === (int) $teacher->id;
    }
}
