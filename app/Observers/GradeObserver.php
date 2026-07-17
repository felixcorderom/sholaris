<?php

namespace App\Observers;

use App\Models\Grade;
use App\Models\User;
use App\Support\StatsCache;
use Filament\Notifications\Notification;

class GradeObserver
{
    public function saved(Grade $grade): void
    {
        StatsCache::bustSchool($grade->school_id);
    }

    public function deleted(Grade $grade): void
    {
        StatsCache::bustSchool($grade->school_id);
    }

    public function created(Grade $grade): void
    {
        if ($grade->grade >= 70) {
            return;
        }

        // Eager load to avoid N+1 queries per notification
        $grade->loadMissing(['student', 'subject']);

        $student = $grade->student;
        $subject = $grade->subject;

        if (! $student || ! $subject) {
            return;
        }

        $studentName = $student->first_name.' '.$student->last_name;

        // Plain whereHas (rather than Spatie's role() scope) so this never
        // throws if the 'admin' role hasn't been created yet — a grade save
        // must not be able to fail because of a notification side-effect.
        $admins = User::whereHas('roles', fn ($q) => $q->where('name', 'admin'))
            ->where('school_id', $grade->school_id)
            ->get();

        Notification::make()
            ->title('Alerta: Nota Baja')
            ->warning()
            ->body("El estudiante {$studentName} obtuvo una nota de {$grade->grade} en {$subject->name}.")
            ->sendToDatabase($admins);
    }
}
