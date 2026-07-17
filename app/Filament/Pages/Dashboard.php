<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\AcademicPerformanceChart;
use App\Filament\Widgets\RecentAttendanceTable;
use App\Filament\Widgets\RecentStudentsTable;
use App\Filament\Widgets\StatsOverview;
use App\Filament\Widgets\StudentsPerCourseChart;
use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    protected static string $view = 'filament.pages.dashboard';

    public function getHeading(): string
    {
        return 'Escritorio';
    }

    public static function getNavigationLabel(): string
    {
        return 'Escritorio';
    }

    public function getWidgets(): array
    {
        return [
            StatsOverview::class,
            StudentsPerCourseChart::class,
            AcademicPerformanceChart::class,
            RecentAttendanceTable::class,
            RecentStudentsTable::class,
        ];
    }

    public function getColumns(): int|array
    {
        return 2;
    }
}
