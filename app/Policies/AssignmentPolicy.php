<?php

namespace App\Policies;

use App\Models\Assignment;
use App\Models\User;

class AssignmentPolicy
{
    public function view(User $user, Assignment $assignment): bool
    {
        if ($user->isTeacher()) {
            return (int) $assignment->classRoom->teacher_id === (int) $user->id;
        }

        if ($assignment->status === 'draft') {
            return false;
        }

        return $assignment->classRoom->members()
            ->where('student_id', $user->id)
            ->exists();
    }

    public function manage(User $user, Assignment $assignment): bool
    {
        return $user->isTeacher()
            && (int) $assignment->classRoom->teacher_id === (int) $user->id;
    }

    public function submit(User $user, Assignment $assignment): bool
    {
        if (!$user->isStudent() || $assignment->status !== 'published') {
            return false;
        }

        return $assignment->classRoom->members()
            ->where('student_id', $user->id)
            ->exists();
    }
}
