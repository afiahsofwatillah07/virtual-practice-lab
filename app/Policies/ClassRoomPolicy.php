<?php

namespace App\Policies;

use App\Models\ClassRoom;
use App\Models\User;

class ClassRoomPolicy
{
    public function view(User $user, ClassRoom $classRoom): bool
    {
        if ($user->isTeacher()) {
            return (int) $classRoom->teacher_id === (int) $user->id;
        }

        return $classRoom->members()
            ->where('student_id', $user->id)
            ->exists();
    }

    public function manage(User $user, ClassRoom $classRoom): bool
    {
        return $user->isTeacher() && (int) $classRoom->teacher_id === (int) $user->id;
    }
}
