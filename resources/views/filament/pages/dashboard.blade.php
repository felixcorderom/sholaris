<x-filament-panels::page>
    @php
        $school = app(\App\Support\CurrentSchool::class)->school();
        $settings = $school?->settings;
    @endphp

    <x-scholaris.workspace
        heading="Administración académica"
        :school="$settings?->name ?: $school?->name"
        :actions="[
            ['Ver estudiantes', \App\Filament\Resources\StudentResource::getUrl(panel: 'admin'), 'heroicon-o-user-group'],
            ['Gestionar secciones', \App\Filament\Resources\CourseResource::getUrl(panel: 'admin'), 'heroicon-o-rectangle-group'],
            ['Consultar años lectivos', \App\Filament\Resources\AcademicYearResource::getUrl(panel: 'admin'), 'heroicon-o-calendar-days'],
        ]"
    />

    <x-filament-widgets::widgets
        :columns="$this->getColumns()"
        :data="array_merge($this->getWidgetData(), ['pageFilters' => $this->filters ?? null])"
        :widgets="$this->getVisibleWidgets()"
    />
</x-filament-panels::page>
