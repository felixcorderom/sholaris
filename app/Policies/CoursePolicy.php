<?php

namespace App\Policies;

use App\Models\Course;
use App\Models\User;
use App\Support\CurrentSchool;

class CoursePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isSuperAdmin() || $user->isTeacher();
    }

    public function view(User $user, Course $course): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return app(CurrentSchool::class)->id() === $course->school_id
            && ($user->isAdmin() || ($user->isTeacher() && $user->courses()->whereKey($course->id)->exists()));
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isSuperAdmin();
    }

    public function update(User $user, Course $course): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->isAdmin() && app(CurrentSchool::class)->id() === $course->school_id;
    }

    public function delete(User $user, Course $course): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->isAdmin() && app(CurrentSchool::class)->id() === $course->school_id;
    }

    public function restore(User $user, Course $course): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->isAdmin() && app(CurrentSchool::class)->id() === $course->school_id;
    }

    public function forceDelete(User $user, Course $course): bool
    {
        return $user->isSuperAdmin();
    }
}
