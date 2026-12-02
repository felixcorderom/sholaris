<x-filament-panels::page>
    <x-filament::section>
        <div class="grid gap-4 md:grid-cols-2">
            <div>
                <label for="grade-report-subject" class="mb-2 block text-sm font-medium">Materia y sección</label>
                <x-filament::input.wrapper>
                    <x-filament::input.select id="grade-report-subject" wire:model.live="subjectId">
                        <option value="">Selecciona una materia</option>
                        @foreach ($this->subjectOptions as $id => $label)
                            <option value="{{ $id }}">{{ $label }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>

            <div>
                <label for="grade-report-semester" class="mb-2 block text-sm font-medium">Semestre</label>
                <x-filament::input.wrapper>
                    <x-filament::input.select id="grade-report-semester" wire:model.live="semesterId">
                        <option value="">Selecciona un semestre</option>
                        @foreach ($this->semesterOptions as $id => $label)
                            <option value="{{ $id }}">{{ $label }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>
        </div>
    </x-filament::section>

    <p wire:loading wire:target="subjectId,semesterId" role="status" class="text-sm">Cargando calificaciones…</p>

    <div wire:loading.remove wire:target="subjectId,semesterId" class="space-y-4">
        @php($report = $this->report)

        @if (empty($this->subjectOptions))
            <x-filament::section>
                <p class="text-sm text-gray-600 dark:text-gray-300">No hay materias con sección asignadas en este centro.</p>
            </x-filament::section>
        @elseif (empty($this->semesterOptions))
            <x-filament::section>
                <p class="text-sm text-gray-600 dark:text-gray-300">No hay semestres registrados en este centro.</p>
            </x-filament::section>
        @elseif (!$report)
            <div class="sch-empty">
                <x-filament::icon icon="heroicon-o-clipboard-document-list" />
                <p>Selecciona una materia y un semestre para ver las calificaciones.</p>
            </div>
        @elseif (empty($report['rows']))
            <x-filament::section>
                <p class="text-sm text-gray-600 dark:text-gray-300">Esta sección no tiene estudiantes registrados.</p>
            </x-filament::section>
        @else
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h2 class="text-base font-semibold">{{ $report['subject'] }} · {{ $report['course'] }}</h2>
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">
                        {{ $this->semesterOptions[$semesterId] }} ·
                        {{ count($report['rows']) }} {{ count($report['rows']) === 1 ? 'estudiante' : 'estudiantes' }}
                    </p>
                </div>

                <div class="flex flex-wrap gap-2">
                    <x-filament::button wire:click="downloadPdf" wire:target="downloadPdf" icon="heroicon-o-printer" color="gray">
                        Descargar PDF
                    </x-filament::button>
                    <x-filament::button wire:click="downloadExcel" wire:target="downloadExcel" icon="heroicon-o-arrow-down-tray">
                        Descargar Excel
                    </x-filament::button>
                </div>
            </div>

            @if ($report['warnings'])
                <x-filament::section heading="Revisa la configuración de las calificaciones" icon="heroicon-o-exclamation-triangle" icon-color="warning">
                    <ul class="list-disc space-y-1 pl-5 text-sm">
                        @foreach ($report['warnings'] as $warning)
                            <li>{{ $warning }}</li>
                        @endforeach
                    </ul>
                </x-filament::section>
            @endif

            <p id="grade-report-legend" class="text-sm text-gray-600 dark:text-gray-300">
                La nota final sobre 100 es la suma de los porcentajes obtenidos en cada rubro.
            </p>

            <div class="sch-sheet rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10"
                tabindex="0" role="region" aria-label="Calificaciones por estudiante">
                <table class="w-full text-sm" aria-describedby="grade-report-legend">
                    <thead>
                        <tr>
                            <th scope="col" class="sch-row-name px-4 py-3">Estudiante</th>
                            @foreach ($report['rubrics'] as $rubric)
                                <th scope="col" class="px-3 py-3 text-center">
                                    {{ $rubric->name }}
                                    <span class="block whitespace-nowrap font-normal">Máx. {{ (float) $rubric->percentage }} %</span>
                                </th>
                            @endforeach
                            <th scope="col" class="whitespace-nowrap px-4 py-3 text-center">Nota final</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-white/10">
                        @foreach ($report['rows'] as $row)
                            <tr wire:key="grade-report-{{ $subjectId }}-{{ $semesterId }}-{{ $row['id'] }}">
                                <th scope="row" class="sch-row-name px-4 py-3 font-medium">{{ $row['name'] }}</th>
                                @foreach ($row['components'] as $rubricId => $rubricGrade)
                                    @php($isAttendance = $rubricId === $report['attendance']?->id)
                                    <td class="px-3 py-3 text-center">
                                        @if ($rubricGrade['contribution'] !== null)
                                            <span class="whitespace-nowrap tabular-nums">{{ number_format($rubricGrade['contribution'], 2, ',', '.') }} %</span>
                                            @if (!$rubricGrade['complete'])
                                                <span class="block text-xs font-medium text-warning-700 dark:text-warning-300">Parcial</span>
                                            @endif
                                        @else
                                            <span class="text-xs text-gray-600 dark:text-gray-300">Sin nota</span>
                                        @endif
                                        @if ($isAttendance)
                                            <div class="mt-2">
                                                <x-filament::link
                                                    tag="button"
                                                    color="primary"
                                                    size="sm"
                                                    wire:click="mountAction('registerAttendance', { studentId: {{ $row['id'] }}, subjectId: {{ $subjectId }}, semesterId: {{ $semesterId }} })"
                                                    aria-label="{{ $rubricGrade['contribution'] === null ? 'Registrar' : 'Editar' }} asistencia de {{ $row['name'] }}"
                                                >
                                                    {{ $rubricGrade['contribution'] === null ? 'Registrar' : 'Editar' }}
                                                </x-filament::link>
                                            </div>
                                        @endif
                                    </td>
                                @endforeach
                                <td class="sch-final-cell px-4 py-3 text-center">
                                    @if ($row['final'] === null)
                                        <span class="text-xs font-medium text-warning-700 dark:text-warning-300">{{ $row['status'] }}</span>
                                    @else
                                        <span class="font-bold tabular-nums">{{ number_format($row['final'], 2, ',', '.') }}</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</x-filament-panels::page>
