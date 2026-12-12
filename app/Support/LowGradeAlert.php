<?php

namespace App\Support;

use App\Models\Grade;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\User;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Alerts the school's admins when a student's final grade for a subject and
 * semester is complete and below the school's passing grade. A component
 * grade alone never triggers it, and each student/subject/semester is
 * reported only once (low_grade_alerts).
 */
class LowGradeAlert
{
    public function __construct(
        private readonly FinalGradeReport $report,
        private readonly PassingGrade $passingGrade,
    ) {}

    public function checkAfter(Grade $grade): void
    {
        $subject = Subject::with('course')->find($grade->subject_id);
        $semester = Semester::find($grade->semester_id);

        if (! $subject || ! $semester || ! $grade->student_id) {
            return;
        }

        $row = $this->report->build($subject, $semester, $grade->student_id)['rows'][0] ?? null;
        $final = $row['final'] ?? null;
        $passing = $this->passingGrade->forSchool($subject->school_id);

        // null = not complete yet (missing components or a configuration warning).
        if ($final === null || $final >= $passing) {
            return;
        }

        $isFirstAlert = DB::table('low_grade_alerts')->insertOrIgnore([
            'school_id' => $subject->school_id,
            'student_id' => $grade->student_id,
            'subject_id' => $subject->id,
            'semester_id' => $semester->id,
            'final_grade' => $final,
            'created_at' => now(),
            'updated_at' => now(),
        ]) === 1;

        if (! $isFirstAlert) {
            return;
        }

        $admins = $this->adminsOf($subject->school_id);

        if ($admins->isEmpty()) {
            return;
        }

        $format = fn (float $value): string => rtrim(rtrim(number_format($value, 2), '0'), '.');

        Notification::make()
            ->title('Alerta: Nota final baja')
            ->warning()
            ->body("{$row['name']} terminó {$subject->name} ({$subject->course?->name}, {$semester->name}) con nota final {$format($final)}; la nota de aprobación es {$format($passing)}.")
            ->sendToDatabase($admins);
    }

    /** Admins whose main school is this one or who are linked to it through school_user. */
    private function adminsOf(int $schoolId)
    {
        // Plain whereHas (rather than Spatie's role() scope) so this never
        // throws if the 'admin' role hasn't been created yet.
        return User::whereHas('roles', fn (Builder $query) => $query->where('name', 'admin'))
            ->where(fn (Builder $query) => $query
                ->where('school_id', $schoolId)
                ->orWhereHas('schools', fn (Builder $schools) => $schools->whereKey($schoolId)))
            ->get();
    }
}
