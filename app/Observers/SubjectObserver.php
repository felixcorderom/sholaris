<?php

namespace App\Observers;

use App\Models\Subject;
use App\Support\StatsCache;
use Illuminate\Support\Facades\DB;

class SubjectObserver
{
    /**
     * Cuando se guarda una materia, sincroniza el pivot course_user
     * para que el docente asignado pueda ver la sección en su portal.
     */
    public function saved(Subject $subject): void
    {
        // Si el teacher o el course cambiaron, limpiar la entrada anterior
        if ($subject->wasChanged('teacher_id') || $subject->wasChanged('course_id')) {
            $oldTeacherId = $subject->getOriginal('teacher_id');
            $oldCourseId = $subject->getOriginal('course_id');

            if ($oldTeacherId && $oldCourseId) {
                $this->removePivotIfNoOtherSubjects($oldTeacherId, $oldCourseId, $subject->id);
            }

            StatsCache::bustSchool($subject->school_id);
        }

        // Agregar la nueva asignación al pivot
        if ($subject->teacher_id && $subject->course_id) {
            DB::table('course_user')->updateOrInsert(
                [
                    'course_id' => $subject->course_id,
                    'user_id' => $subject->teacher_id,
                    'role' => 'teacher',
                ],
                [
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }

        StatsCache::bustSchool($subject->school_id);
    }

    /**
     * Cuando se elimina una materia, quitar al docente del pivot
     * solo si ya no tiene otras materias en esa sección.
     */
    public function deleted(Subject $subject): void
    {
        if ($subject->teacher_id && $subject->course_id) {
            $this->removePivotIfNoOtherSubjects($subject->teacher_id, $subject->course_id, $subject->id);
        }

        StatsCache::bustSchool($subject->school_id);
    }

    /**
     * Al restaurar una materia eliminada, volver a sincronizar el pivot.
     */
    public function restored(Subject $subject): void
    {
        if ($subject->teacher_id && $subject->course_id) {
            DB::table('course_user')->updateOrInsert(
                [
                    'course_id' => $subject->course_id,
                    'user_id' => $subject->teacher_id,
                    'role' => 'teacher',
                ],
                [
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }

        StatsCache::bustSchool($subject->school_id);
    }

    private function removePivotIfNoOtherSubjects(int $teacherId, int $courseId, int $excludeSubjectId): void
    {
        $hasOtherSubjects = Subject::withTrashed()
            ->where('course_id', $courseId)
            ->where('teacher_id', $teacherId)
            ->where('id', '!=', $excludeSubjectId)
            ->whereNull('deleted_at')
            ->exists();

        if (! $hasOtherSubjects) {
            DB::table('course_user')
                ->where('course_id', $courseId)
                ->where('user_id', $teacherId)
                ->where('role', 'teacher')
                ->delete();
        }
    }
}
