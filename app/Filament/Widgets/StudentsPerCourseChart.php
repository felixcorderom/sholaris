<?php

namespace App\Filament\Widgets;

use App\Models\Course;
use App\Support\CurrentSchool;
use Filament\Widgets\ChartWidget;

class StudentsPerCourseChart extends ChartWidget
{
    protected static ?string $heading = 'Estudiantes por Sección';

    protected static ?int $sort = 2;

    protected static ?string $pollingInterval = null;

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $courses = Course::where('school_id', app(CurrentSchool::class)->id())
            ->withCount('students')
            ->get();

        return [
            'datasets' => [
                [
                    'label' => 'Estudiantes',
                    'data' => $courses->pluck('students_count')->toArray(),
                    'backgroundColor' => '#38A668',
                    'borderColor' => '#2d8a56',
                    'borderWidth' => 2,
                ],
            ],
            'labels' => $courses->pluck('name')->toArray(),
        ];
    }
}
