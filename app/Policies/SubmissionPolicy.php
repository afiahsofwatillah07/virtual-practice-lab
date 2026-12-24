<?php

namespace App\Policies;

use App\Models\Submission;
use App\Models\User;

class SubmissionPolicy
{
    public function view(User $user, Submission $submission): bool
    {
        if ($user->isStudent()) {
            return (int) $submission->student_id === (int) $user->id;
        }

        return $user->isTeacher()
            && (int) $submission->assignment->classRoom->teacher_id === (int) $user->id;
    }

    public function grade(User $user, Submission $submission): bool
    {
        return $user->isTeacher()
            && (int) $submission->assignment->classRoom->teacher_id === (int) $user->id;
    }
}
