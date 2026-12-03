<?php

namespace App\Policies;

use App\Models\Assessment;
use App\Models\User;

class AssessmentPolicy
{
    /**
     * A user may manage an assessment (edit scores, update it, delete it)
     * when they own it or when they advise the class it belongs to.
     * Advisers may act on subject-teacher assessments in their class,
     * mirroring the oral-participation flow.
     */
    public function manage(User $user, Assessment $assessment): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        $teacher = $user->teacher;

        if (! $teacher) {
            return false;
        }

        if ((int) $assessment->teacher_id === (int) $teacher->id) {
            return true;
        }

        return $assessment->class()->exists()
            && (int) $assessment->class->teacher_id === (int) $teacher->id;
    }
}
