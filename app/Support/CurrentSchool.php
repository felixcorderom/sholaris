<?php

namespace App\Support;

use App\Models\School;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class CurrentSchool
{
    public function id(): ?int
    {
        return $this->resolveFor(Auth::user());
    }

    public function school(): ?School
    {
        $id = $this->id();

        return $id ? School::find($id) : null;
    }

    public function requireId(): int
    {
        $school = $this->school();

        if (! $school) {
            throw new AuthorizationException('Selecciona un centro educativo activo.');
        }

        return $school->id;
    }

    public function optionsFor(User $user): Collection
    {
        return School::query()
            ->unless($user->isSuperAdmin(), fn ($query) => $query->where(fn ($schools) => $schools
                ->whereKey($user->school_id)
                ->orWhereIn('id', $user->schools()->getQuery()->select('schools.id'))))
            ->orderBy('name')
            ->pluck('name', 'id');
    }

    public function set(int $schoolId): void
    {
        $user = Auth::user();

        if (! $user || ! $this->userCanAccess($user, $schoolId) || ! School::whereKey($schoolId)->exists()) {
            throw new AuthorizationException('No tienes acceso a ese centro educativo.');
        }

        session(['active_school_id' => $schoolId]);
    }

    public function userCanAccess(User $user, int $schoolId): bool
    {
        return $user->isSuperAdmin()
            || $user->school_id === $schoolId
            || $user->schools()->whereKey($schoolId)->exists();
    }

    private function resolveFor(?User $user): ?int
    {
        if (! $user) {
            return null;
        }

        $requestedSchoolId = request()->header('X-School-ID');
        if ($requestedSchoolId) {
            if (! $this->userCanAccess($user, (int) $requestedSchoolId)) {
                throw new AuthorizationException('No tienes acceso a ese centro educativo.');
            }

            return (int) $requestedSchoolId;
        }

        $activeSchoolId = request()->hasSession() ? session('active_school_id') : null;

        if ($activeSchoolId && $this->userCanAccess($user, (int) $activeSchoolId)) {
            return (int) $activeSchoolId;
        }

        if ($user->school_id) {
            if (request()->hasSession()) {
                session(['active_school_id' => $user->school_id]);
            }

            return (int) $user->school_id;
        }

        $firstSchoolId = $user->schools()->value('schools.id');

        if ($firstSchoolId) {
            if (request()->hasSession()) {
                session(['active_school_id' => $firstSchoolId]);
            }
        }

        return $firstSchoolId ? (int) $firstSchoolId : null;
    }
}
