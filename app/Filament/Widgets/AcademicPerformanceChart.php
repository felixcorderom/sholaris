<?php

namespace App\Filament\Widgets;

use App\Models\Course;
use App\Models\Semester;
use App\Support\CurrentSchool;
use Filament\Widgets\ChartWidget;

class AcademicPerformanceChart extends ChartWidget
{
    protected static string $view = 'filament.widgets.academic-performance-chart';

    protected static ?string $heading = 'Rendimiento Académico por Sección';

    protected static ?string $description = 'Las secciones sin calificaciones aparecen sin barra.';

    protected static ?int $sort = 6;

    protected static ?string $pollingInterval = null;

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getFilters(): ?array
    {
        return ['all' => 'Todos los períodos'] + Semester::where('school_id', app(CurrentSchool::class)->id())
            ->orderByDesc('start_date')
            ->pluck('name', 'id')
            ->all();
    }

    protected function getData(): array
    {
        $schoolId = app(CurrentSchool::class)->id();

        // One optimized query: join grades → students → courses, group by course
        $courseQuery = Course::query()
            ->select('courses.id', 'courses.name')
            ->leftJoin('students', 'students.course_id', '=', 'courses.id')
            ->leftJoin('grades', fn ($join) => $join->on('grades.student_id', '=', 'students.id')
                ->when($schoolId, fn ($grades) => $grades->where('grades.school_id', $schoolId))
                ->when(ctype_digit($this->filter ?? ''), fn ($grades) => $grades->where('grades.semester_id', (int) $this->filter)))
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
                    'data' => $results->pluck('avg_grade')->map(fn ($average) => $average === null ? null : (float) $average)->values()->toArray(),
                    'backgroundColor' => 'rgba(56, 166, 104, 0.2)',
                    'borderColor' => '#38A668',
                    'borderWidth' => 2,
                    'borderRadius' => 4,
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
