<?php

namespace App\Support;

use App\Models\School;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

/**
 * Resolves the active school. Results are remembered for the rest of the
 * request (policies and scopes ask many times): keyed by user, X-School-ID
 * header and session value, so a different user or school is never served
 * from another's answer. The binding is scoped, so Octane and queue workers
 * start every request/job empty.
 */
class CurrentSchool
{
    /** @var array<string, ?int> */
    private array $resolved = [];

    /** @var array<string, bool> */
    private array $access = [];

    /** @var array<int, ?School> */
    private array $schools = [];

    public function id(): ?int
    {
        $user = Auth::user();

        if (! $user) {
            return null;
        }

        $key = implode('|', [
            $user->getKey(),
            request()->header('X-School-ID'),
            request()->hasSession() ? session('active_school_id') : '',
        ]);

        if (! array_key_exists($key, $this->resolved)) {
            $this->resolved[$key] = $this->resolveFor($user);
        }

        return $this->resolved[$key];
    }

    public function school(): ?School
    {
        $id = $this->id();

        if (! $id) {
            return null;
        }

        if (! array_key_exists($id, $this->schools)) {
            $this->schools[$id] = School::find($id);
        }

        return $this->schools[$id];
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
        $this->flush();
    }

    /** Forgets everything remembered (e.g. after a user's schools change). */
    public function flush(): void
    {
        $this->resolved = [];
        $this->access = [];
        $this->schools = [];
    }

    public function userCanAccess(User $user, int $schoolId): bool
    {
        if ($user->isSuperAdmin() || $user->school_id === $schoolId) {
            return true;
        }

        return $this->access[$user->getKey().':'.$schoolId] ??= $user->schools()->whereKey($schoolId)->exists();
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
