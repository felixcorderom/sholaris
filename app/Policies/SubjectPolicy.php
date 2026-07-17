<?php

namespace App\Policies;

use App\Models\Subject;
use App\Models\User;
use App\Support\CurrentSchool;

class SubjectPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isSuperAdmin() || $user->isTeacher();
    }

    public function view(User $user, Subject $subject): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return app(CurrentSchool::class)->id() === $subject->school_id
            && ($user->isAdmin() || ($user->isTeacher() && $subject->teacher_id === $user->id));
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isSuperAdmin();
    }

    public function update(User $user, Subject $subject): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->isAdmin() && app(CurrentSchool::class)->id() === $subject->school_id;
    }

    public function delete(User $user, Subject $subject): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->isAdmin() && app(CurrentSchool::class)->id() === $subject->school_id;
    }

    public function restore(User $user, Subject $subject): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->isAdmin() && app(CurrentSchool::class)->id() === $subject->school_id;
    }

    public function forceDelete(User $user, Subject $subject): bool
    {
        return $user->isSuperAdmin();
    }
}
