<?php

namespace App\Policies;

use App\Models\Grade;
use App\Models\User;
use App\Support\CurrentSchool;

class GradePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isSuperAdmin() || $user->isTeacher();
    }

    public function view(User $user, Grade $grade): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return app(CurrentSchool::class)->id() === $grade->school_id
            && ($user->isAdmin() || ($user->isTeacher() && $user->id === $grade->teacher_id));
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isSuperAdmin() || $user->isTeacher();
    }

    public function update(User $user, Grade $grade): bool
    {
        if ($grade->rubric?->is_active === false) {
            return false;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($user->isAdmin() && app(CurrentSchool::class)->id() === $grade->school_id) {
            return true;
        }

        // Teachers can update grades they assigned
        return $user->isTeacher()
            && app(CurrentSchool::class)->id() === $grade->school_id
            && $user->id === $grade->teacher_id;
    }

    public function delete(User $user, Grade $grade): bool
    {
        if ($grade->rubric?->is_active === false) {
            return false;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($user->isAdmin() && app(CurrentSchool::class)->id() === $grade->school_id) {
            return true;
        }

        return $user->isTeacher()
            && app(CurrentSchool::class)->id() === $grade->school_id
            && $user->id === $grade->teacher_id;
    }
}
