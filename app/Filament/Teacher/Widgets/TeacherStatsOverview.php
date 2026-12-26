<?php

namespace App\Filament\Teacher\Widgets;

use App\Models\Course;
use App\Models\Grade;
use App\Models\Student;
use App\Models\Subject;
use App\Support\CurrentSchool;
use App\Support\StatsCache;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class TeacherStatsOverview extends BaseWidget
{
    protected static ?int $sort = 1;

    protected static ?string $pollingInterval = null;

    protected function getStats(): array
    {
        $teacher = Auth::user();
        $schoolId = app(CurrentSchool::class)->id();
        $cacheKey = StatsCache::teacherKey($teacher->id, $schoolId);

        $stats = Cache::remember($cacheKey, now()->addMinutes(5), function () use ($teacher, $schoolId) {
            $courseIds = \DB::table('course_user')
                ->where('user_id', $teacher->id)
                ->where('role', 'teacher')
                ->pluck('course_id');

            return [
                'subjects' => Subject::where('teacher_id', $teacher->id)->where('school_id', $schoolId)->count(),
                'courses' => Course::whereIn('id', $courseIds)->where('school_id', $schoolId)->count(),
                'students' => Student::whereIn('course_id', $courseIds)->where('school_id', $schoolId)->count(),
                'grades' => Grade::where('teacher_id', $teacher->id)->where('school_id', $schoolId)->count(),
                'lessons' => (int) Subject::where('teacher_id', $teacher->id)->where('school_id', $schoolId)->sum('lessons'),
            ];
        });

        return [
            Stat::make('Mis materias', $stats['subjects'])
                ->icon('heroicon-o-book-open'),
            Stat::make('Mis secciones', $stats['courses'])
                ->icon('heroicon-o-rectangle-group'),
            Stat::make('Lecciones asignadas', $stats['lessons'])
                ->icon('heroicon-o-clock'),
            Stat::make('Mis estudiantes', $stats['students'])
                ->icon('heroicon-o-user-group'),
            Stat::make('Calificaciones registradas', $stats['grades'])
                ->icon('heroicon-o-clipboard-document-check'),
        ];
    }
}
