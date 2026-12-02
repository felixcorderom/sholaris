<x-filament-panels::page>
    @php($school = app(\App\Support\CurrentSchool::class)->school())

    <x-scholaris.workspace
        heading="Registro docente"
        :school="$school?->settings?->name ?: $school?->name"
        :actions="[
            ['Registrar asistencia', \App\Filament\Teacher\Pages\TakeAttendance::getUrl(panel: 'teacher'), 'heroicon-o-calendar-days'],
            ['Calificar tareas', \App\Filament\Teacher\Pages\RegistroAcademico\RegistroTareas::getUrl(panel: 'teacher'), 'heroicon-o-pencil-square'],
            ['Ver reporte de calificaciones', \App\Filament\Teacher\Pages\GradeReport::getUrl(panel: 'teacher'), 'heroicon-o-document-chart-bar'],
        ]"
    />

    <x-filament-widgets::widgets
        :columns="$this->getColumns()"
        :data="array_merge($this->getWidgetData(), ['pageFilters' => $this->filters ?? null])"
        :widgets="$this->getVisibleWidgets()"
    />
</x-filament-panels::page>
