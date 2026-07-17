<?php

namespace App\Filament\Teacher\Widgets;

use App\Models\Course;
use App\Models\Grade;
use App\Models\Student;
use App\Models\Subject;
use App\Support\CurrentSchool;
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
        $cacheKey = 'teacher_stats_'.$teacher->id.'_'.$schoolId;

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
            Stat::make('Mis Materias', $stats['subjects'])
                ->description('Materias asignadas')
                ->descriptionIcon('heroicon-m-book-open')
                ->color('primary'),
            Stat::make('Mis Secciones', $stats['courses'])
                ->description('Secciones donde enseño')
                ->descriptionIcon('heroicon-m-academic-cap')
                ->color('success'),
            Stat::make('Lecciones Asignadas', $stats['lessons'])
                ->description('Suma de lecciones de todos mis grupos')
                ->descriptionIcon('heroicon-m-clock')
                ->color('danger'),
            Stat::make('Mis Estudiantes', $stats['students'])
                ->description('Total de estudiantes')
                ->descriptionIcon('heroicon-m-user-group')
                ->color('warning'),
            Stat::make('Calificaciones', $stats['grades'])
                ->description('Notas registradas')
                ->descriptionIcon('heroicon-m-clipboard-document-check')
                ->color('info'),
        ];
    }
}
