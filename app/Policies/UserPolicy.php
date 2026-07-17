<?php

namespace App\Policies;

use App\Models\User;
use App\Support\CurrentSchool;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isSuperAdmin();
    }

    public function view(User $user, User $model): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $model->isTeacher() && $user->isAdmin() && $this->belongsToCurrentSchool($model);
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isSuperAdmin();
    }

    public function update(User $user, User $model): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        // An admin can update teachers in their school
        return $model->isTeacher() && $user->isAdmin() && $this->belongsToCurrentSchool($model);
    }

    public function delete(User $user, User $model): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        // Prevent self-deletion if needed, or just school check
        return $model->isTeacher()
            && $user->isAdmin()
            && $this->belongsToCurrentSchool($model)
            && $user->id !== $model->id;
    }

    public function restore(User $user, User $model): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $model->isTeacher() && $user->isAdmin() && $this->belongsToCurrentSchool($model);
    }

    public function forceDelete(User $user, User $model): bool
    {
        return $user->isSuperAdmin();
    }

    private function belongsToCurrentSchool(User $model): bool
    {
        $schoolId = app(CurrentSchool::class)->id();

        return $model->school_id === $schoolId || $model->schools()->whereKey($schoolId)->exists();
    }
}
