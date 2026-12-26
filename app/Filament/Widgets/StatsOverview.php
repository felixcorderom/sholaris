<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\CourseResource;
use App\Filament\Resources\StudentResource;
use App\Filament\Resources\SubjectResource;
use App\Filament\Resources\TeacherResource;
use App\Models\Course;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use App\Support\CurrentSchool;
use App\Support\StatsCache;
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
        $cacheKey = StatsCache::adminKey($schoolId);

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
            Stat::make('Estudiantes activos', $stats['students'])
                ->url(StudentResource::getUrl(panel: 'admin'))
                ->icon('heroicon-o-user-group'),
            Stat::make('Profesores', $stats['teachers'])
                ->url(TeacherResource::getUrl(panel: 'admin'))
                ->icon('heroicon-o-identification'),
            Stat::make('Secciones activas', $stats['courses'])
                ->url(CourseResource::getUrl(panel: 'admin'))
                ->icon('heroicon-o-rectangle-group'),
            Stat::make('Materias', $stats['subjects'])
                ->url(SubjectResource::getUrl(panel: 'admin'))
                ->icon('heroicon-o-book-open'),
        ];
    }
}
