<?php

namespace App\Policies;

use App\Models\Material;
use App\Models\User;

class MaterialPolicy
{
    public function view(User $user, Material $material): bool
    {
        if ($user->isTeacher()) {
            return (int) $material->teacher_id === (int) $user->id
                || (int) $material->classRoom->teacher_id === (int) $user->id;
        }

        if ($material->status !== 'published') {
            return false;
        }

        return $material->classRoom->members()
            ->where('student_id', $user->id)
            ->exists();
    }

    public function manage(User $user, Material $material): bool
    {
        return $user->isTeacher()
            && (int) $material->classRoom->teacher_id === (int) $user->id;
    }
}
