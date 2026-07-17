<?php

namespace App\Policies;

use App\Models\Student;
use App\Models\User;
use App\Support\CurrentSchool;

class StudentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isSuperAdmin() || $user->isTeacher();
    }

    public function view(User $user, Student $student): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if (app(CurrentSchool::class)->id() !== $student->school_id) {
            return false;
        }

        return $user->isAdmin()
            || ($user->isTeacher() && $user->courses()->whereKey($student->course_id)->exists());
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isSuperAdmin();
    }

    public function update(User $user, Student $student): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->isAdmin() && app(CurrentSchool::class)->id() === $student->school_id;
    }

    public function delete(User $user, Student $student): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->isAdmin() && app(CurrentSchool::class)->id() === $student->school_id;
    }

    public function restore(User $user, Student $student): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->isAdmin() && app(CurrentSchool::class)->id() === $student->school_id;
    }

    public function forceDelete(User $user, Student $student): bool
    {
        return $user->isSuperAdmin();
    }
}
