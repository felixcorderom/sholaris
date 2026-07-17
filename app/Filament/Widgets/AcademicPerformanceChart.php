<?php

namespace App\Filament\Widgets;

use App\Models\Course;
use App\Support\CurrentSchool;
use Filament\Widgets\ChartWidget;

class AcademicPerformanceChart extends ChartWidget
{
    protected static ?string $heading = 'Rendimiento Académico por Sección';

    protected static ?int $sort = 6;

    protected static ?string $pollingInterval = null;

    protected function getType(): string
    {
        return 'line';
    }

    protected function getData(): array
    {
        $schoolId = app(CurrentSchool::class)->id();

        // One optimized query: join grades → students → courses, group by course
        $courseQuery = Course::query()
            ->select('courses.id', 'courses.name')
            ->leftJoin('students', 'students.course_id', '=', 'courses.id')
            ->leftJoin('grades', 'grades.student_id', '=', 'students.id')
            ->groupBy('courses.id', 'courses.name')
            ->selectRaw('ROUND(AVG(grades.grade), 1) as avg_grade')
            ->orderBy('courses.name');

        if ($schoolId) {
            $courseQuery->where('courses.school_id', $schoolId);
        }

        $results = $courseQuery->get();

        return [
            'datasets' => [
                [
                    'label' => 'Promedio',
                    'data' => $results->pluck('avg_grade')->map(fn ($v) => $v ?? 0)->values()->toArray(),
                    'backgroundColor' => 'rgba(56, 166, 104, 0.2)',
                    'borderColor' => '#38A668',
                    'borderWidth' => 2,
                    'tension' => 0.4,
                    'fill' => true,
                ],
            ],
            'labels' => $results->pluck('name')->toArray(),
        ];
    }

    protected function getOptions(): array
    {
        return [
            'scales' => [
                'y' => [
                    'beginAtZero' => true,
                    'max' => 100,
                    'title' => [
                        'display' => true,
                        'text' => 'Nota Promedio',
                    ],
                ],
            ],
        ];
    }
}
