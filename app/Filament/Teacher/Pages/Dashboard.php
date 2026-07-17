<?php

namespace App\Filament\Teacher\Pages;

use App\Filament\Teacher\Widgets\TeacherCoursesTable;
use App\Filament\Teacher\Widgets\TeacherStatsOverview;
use App\Filament\Teacher\Widgets\TeacherSubjectsTable;
use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Contracts\Support\Htmlable;

class Dashboard extends BaseDashboard
{
    protected static string $view = 'filament.teacher.pages.dashboard';

    public function getHeading(): string
    {
        return 'Escritorio';
    }

    public static function getNavigationLabel(): string
    {
        return 'Escritorio';
    }

    public function getSubheading(): ?Htmlable
    {
        return null;
    }

    public function getWidgets(): array
    {
        return [
            TeacherStatsOverview::class,
            TeacherSubjectsTable::class,
            TeacherCoursesTable::class,
        ];
    }

    public function getColumns(): int|array
    {
        return 2;
    }
}
