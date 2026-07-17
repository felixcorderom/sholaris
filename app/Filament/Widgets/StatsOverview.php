<?php

namespace App\Filament\Widgets;

use App\Models\Course;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use App\Support\CurrentSchool;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Cache;

class StatsOverview extends BaseWidget
{
    protected static ?int $sort = 1;

    protected static ?string $pollingInterval = null;

    protected function getStats(): array
    {
        $schoolId = app(CurrentSchool::class)->id();
        $cacheKey = 'stats_overview_'.($schoolId ?? 'global');

        $stats = Cache::remember($cacheKey, now()->addMinutes(5), function () use ($schoolId) {
            $base = fn ($model) => $schoolId
                ? $model::where('school_id', $schoolId)
                : $model::query();

            return [
                'students' => $base(Student::class)->count(),
                'teachers' => $schoolId
                    ? User::role('teacher')->where(function ($q) use ($schoolId) {
                        $pivotIds = \DB::table('school_user')
                            ->where('school_id', $schoolId)
                            ->pluck('user_id');
                        $q->where('school_id', $schoolId)
                            ->orWhereIn('id', $pivotIds);
                    })->count()
                    : User::role('teacher')->count(),
                'courses' => $base(Course::class)->count(),
                'subjects' => $base(Subject::class)->count(),
            ];
        });

        return [
            Stat::make('Total de Estudiantes', $stats['students'])
                ->description('Estudiantes activos')
                ->descriptionIcon('heroicon-m-user-group')
                ->color('success'),
            Stat::make('Total de Profesores', $stats['teachers'])
                ->description('Profesores registrados')
                ->descriptionIcon('heroicon-m-users')
                ->color('primary'),
            Stat::make('Total de Secciones', $stats['courses'])
                ->description('Secciones activas')
                ->descriptionIcon('heroicon-m-academic-cap')
                ->color('warning'),
            Stat::make('Total de Materias', $stats['subjects'])
                ->description('Materias registradas')
                ->descriptionIcon('heroicon-m-book-open')
                ->color('info'),
        ];
    }
}
