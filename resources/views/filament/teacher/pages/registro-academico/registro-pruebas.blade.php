<x-filament-panels::page>

{{-- ══════════════ INFO BAR ══════════════ --}}
<div class="rounded-xl border border-gray-200 bg-gray-50 p-4 mb-4 text-sm text-gray-700 dark:border-white/10 dark:bg-white/5 dark:text-gray-300">
    Seleccione la Asignatura, la Sección y el Periodo para cargar el grupo. Luego, cree las pruebas con el
    puntaje y porcentaje correspondientes para calificar. El sistema guardará los cambios al hacer Enter o
    abandonar el campo en cada modificación.
</div>

{{-- ══════════════ FILTERS ══════════════ --}}
<div class="bg-white rounded-xl border border-gray-200 shadow-sm p-4 mb-4 dark:bg-gray-900 dark:border-white/10">
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 items-end">

        <div>
            <label class="block text-xs font-bold text-gray-600 mb-1 uppercase tracking-wide dark:text-gray-400">Curso:</label>
            <div class="border border-gray-200 rounded-lg px-3 py-2 text-sm bg-gray-100 text-gray-600 min-h-[38px] dark:bg-gray-800 dark:border-white/10 dark:text-gray-300">
                {{ $this->academicYearName ?: '—' }}
            </div>
        </div>

        <div>
            <label for="registro-pruebas-subjectName" class="block text-xs font-bold text-gray-600 mb-1 uppercase tracking-wide dark:text-gray-400">Asignatura:</label>
            <select id="registro-pruebas-subjectName" wire:model.live="subjectName" class="sch-standalone-filter">
                <option value="">Seleccione</option>
                @foreach ($this->subjectOptions as $name)
                    <option value="{{ $name }}">{{ $name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="registro-pruebas-courseId" class="block text-xs font-bold text-gray-600 mb-1 uppercase tracking-wide dark:text-gray-400">Sección:</label>
            <select id="registro-pruebas-courseId" wire:model.live="courseId" class="sch-standalone-filter">
                <option value="">Seleccione la asignatura</option>
                @foreach ($this->courseOptions as $id => $label)
                    <option value="{{ $id }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="registro-pruebas-semesterId" class="block text-xs font-bold text-gray-600 mb-1 uppercase tracking-wide dark:text-gray-400">Periodo:</label>
            <select id="registro-pruebas-semesterId" wire:model.live="semesterId" class="sch-standalone-filter">
                <option value="">Seleccione</option>
                @foreach ($this->semesterOptions as $id => $label)
                    <option value="{{ $id }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
    </div>
</div>

@if ($rubricConfigured)
{{-- ══════════════ RUBRIC % + AGREGAR PRUEBA ══════════════ --}}
<div class="flex flex-wrap items-center justify-between gap-3 mb-4">
    <div class="flex items-center gap-2 text-sm font-semibold text-gray-700 dark:text-gray-300">
        Porcentaje en Componentes de Evaluación:
        <span class="border border-gray-200 rounded-lg px-3 py-1.5 bg-gray-100 text-gray-600 dark:bg-gray-800 dark:border-white/10 dark:text-gray-300">
            {{ rtrim(rtrim(number_format((float) $rubricPercentage, 2), '0'), '.') }}
        </span>
        %.
    </div>

    @if ($rubricActive)
        <button wire:click="openNewAssessment" type="button" class="rp-btn rp-btn-primary">
            <x-filament::icon icon="heroicon-o-plus" />
            Agregar prueba
        </button>
    @endif
</div>

{{-- ══════════════ LEGEND ══════════════ --}}
@if (count($students) > 0)
<div class="flex flex-wrap gap-2 mb-3 text-xs font-semibold">
    <span class="flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border" style="background:#f1f5f9;border-color:#cbd5e1;color:#475569;">
        <span class="w-3 h-3 rounded-sm inline-block" style="background:#cbd5e1;"></span>
        Indica campos recientemente guardados en la base de datos.
    </span>
    <span class="flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border" style="background:#fee2e2;border-color:#ef4444;color:#991b1b;">
        <span class="w-3 h-3 rounded-sm inline-block" style="background:#ef4444;"></span>
        Error al guardar campos. Debes volver a digitar el valor.
    </span>
    <span class="flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border" style="background:#ffffff;border-color:#e2e8f0;color:#374151;">
        <span class="w-3 h-3 rounded-sm inline-block border border-gray-300" style="background:#ffffff;"></span>
        Valor actual almacenado en la base de datos.
    </span>
    <span class="flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border" style="background:#fef3c7;border-color:#f59e0b;color:#92400e;">
        <span class="w-3 h-3 rounded-sm inline-block" style="background:#f59e0b;"></span>
        Modificado en pantalla, pendiente de guardar en la base de datos (presiona Enter sobre el campo para guardar).
    </span>
</div>
@endif

@include('filament.teacher.pages.registro-academico.partials.weight-total')

{{-- ══════════════ EMPTY STATES / TABLE ══════════════ --}}
@if ($rubricConfigured && ! $rubricActive)
    <p class="mb-3 text-sm text-gray-600">Componente desactivado. Puedes consultar y exportar las notas registradas.</p>
@endif

@if (! $subjectName || ! $courseId || ! $semesterId)
    <div class="sch-empty dark:bg-gray-900 dark:border-white/10">
        <p class="font-semibold text-base">Selecciona Asignatura, Sección y Periodo para cargar el grupo.</p>
    </div>
@elseif (count($students) === 0)
    <div class="sch-empty dark:bg-gray-900 dark:border-white/10">
        <p class="font-semibold text-base">No hay estudiantes en esta sección.</p>
    </div>
@else
<p class="sch-record-hint mb-2">Presiona Enter o sal de la celda para guardar.</p>
<div role="status" wire:loading wire:target="saveScore" class="sch-record-hint mb-2">Guardando calificaciones…</div>
<div class="sch-sheet bg-white rounded-xl border border-gray-200 shadow-sm overflow-x-auto dark:bg-gray-900 dark:border-white/10">
    <table class="w-full text-sm" aria-label="Registro de calificaciones">
        <thead>
            <tr>
                <th scope="col" class="py-3 px-3 text-left text-xs font-bold uppercase tracking-widest">#Cédula</th>
                <th scope="col" class="sch-row-name py-3 px-3 text-left text-xs font-bold uppercase tracking-widest">Estudiante</th>
                @foreach ($assessments as $assessmentId => $definition)
                    <th scope="col" class="py-2 px-2 text-center text-xs font-bold uppercase tracking-wider">
                        Pts {{ $definition['name'] }}:
                        <div class="flex items-center justify-center gap-1.5 mt-1 normal-case font-semibold text-white/90">
                            <span>{{ rtrim(rtrim(number_format($definition['max_points'], 2), '0'), '.') }}</span>
                            @if ($rubricActive)
                                <button type="button" wire:click="openEditAssessment({{ $assessmentId }})" aria-label="Editar {{ $definition['name'] }}" title="Editar prueba" class="sch-table-action">
                                    <x-filament::icon icon="heroicon-o-pencil-square" />
                                </button>
                                <button type="button" wire:click="mountAction('deleteAssessment', { assessmentId: {{ $assessmentId }} })" aria-label="Eliminar {{ $definition['name'] }}" title="Eliminar prueba" class="sch-table-action">
                                    <x-filament::icon icon="heroicon-o-trash" />
                                </button>
                            @endif
                        </div>
                    </th>
                    <th scope="col" class="py-2 px-2 text-center text-xs font-bold uppercase tracking-wider">
                        Nota {{ $definition['name'] }}:
                    </th>
                    <th scope="col" class="py-2 px-2 text-center text-xs font-bold uppercase tracking-wider">
                        % {{ $definition['name'] }}: {{ rtrim(rtrim(number_format($definition['weight_percentage'], 2), '0'), '.') }}
                    </th>
                @endforeach
                <th scope="col" class="py-3 px-2 text-center text-xs font-bold uppercase tracking-wider">%Porcentaje Final:</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @foreach ($students as $student)
                @php $sid = $student['id']; @endphp
                <tr wire:key="student-{{ $sid }}">
                    <td class="py-2 px-3 text-gray-500 dark:text-gray-400">{{ $student['id_number'] ?: '—' }}</td>
                    <th scope="row" class="sch-row-name py-2 px-3 font-semibold text-gray-800 dark:text-gray-200 whitespace-nowrap">{{ $student['name'] }}</th>

                    @foreach ($assessments as $assessmentId => $definition)
                        @php $key = "{$assessmentId}_{$sid}"; @endphp
                        <td class="py-1.5 px-2 text-center">
                            <input type="number" min="0" max="{{ $definition['max_points'] }}" step="0.01"
                                   @disabled(! $rubricActive)
                                   aria-label="Puntaje de {{ $definition['name'] }} para {{ $student['name'] }}"
                                   wire:model="scores.{{ $key }}"
                                   wire:dirty.class="f-modified"
                                   x-on:keydown.enter.prevent="$el.blur()"
                                   wire:change="saveScore({{ $assessmentId }}, {{ $sid }})"
                                   class="rp-input {{ $this->getFieldClass($key) }}">
                            <span class="sch-cell-state" role="status">{{ match ($fieldStatus[$key] ?? 'new') { 'saved' => 'Guardado', 'error' => 'Error', 'modified' => 'Pendiente', default => '' } }}</span>
                        </td>
                        <td class="py-1.5 px-2 text-center text-gray-500 dark:text-gray-400">
                            {{ $this->computeNota($assessmentId, $sid) ?? '—' }}
                        </td>
                        <td class="py-1.5 px-2 text-center text-gray-500 dark:text-gray-400">
                            {{ $this->computeContribution($assessmentId, $sid) ?? '—' }}
                        </td>
                    @endforeach

                    <td class="py-1.5 px-2 text-center font-bold text-gray-700 dark:text-gray-200">
                        {{ $this->computeFinalPercentage($sid) ?? '—' }}
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

@endif

{{-- ══════════════ OBSERVACIONES ══════════════ --}}
<div class="mt-6">
    <label for="registro-pruebas-observationNote" class="block text-sm font-semibold text-gray-700 mb-1 dark:text-gray-300">Observaciones generales:</label>
    <textarea id="registro-pruebas-observationNote" wire:model="observationNote" rows="4" placeholder="Escriba aquí las observaciones generales de la sección..."
              class="sch-standalone-filter"></textarea>
</div>

<div class="rp-action-row">
    <button wire:click="saveObservation" type="button" class="rp-btn rp-btn-primary">
        <x-filament::icon icon="heroicon-o-check-circle" />
        Guardar observaciones
    </button>

    @if (count($students) > 0)
        <button wire:click="downloadExcel" type="button" class="rp-btn">
            <x-filament::icon icon="heroicon-o-arrow-down-tray" />
            Descargar en Excel
        </button>
    @endif
</div>
@endif

{{-- ══════════════ ASSESSMENT MODAL ══════════════ --}}
@if ($showAssessmentModal)
<div class="rp-modal-backdrop">
    <div class="rp-modal-card" role="dialog" aria-modal="true" aria-labelledby="sch-assessment-title" x-data x-trap.inert.noscroll="true" x-on:keydown.escape.stop="$wire.closeAssessmentModal()">
        <div class="rp-modal-header">
            <h3 id="sch-assessment-title">{{ $editingAssessmentId ? 'Editar Prueba' : 'Nueva Prueba' }}</h3>
            <button wire:click="closeAssessmentModal" type="button" class="rp-modal-close" aria-label="Cerrar" title="Cerrar">
                <x-filament::icon icon="heroicon-o-x-mark" class="h-5 w-5" />
            </button>
        </div>
        <div class="rp-modal-body">
            <div class="rp-field">
                <label for="registro-pruebas-assessmentName">Nombre de la prueba</label>
                <input type="text" id="registro-pruebas-assessmentName" wire:model="assessmentName" autofocus placeholder="Ej: I Examen">
            </div>
            <div class="rp-field-row">
                <div class="rp-field">
                    <label for="registro-pruebas-assessmentMaxPoints">Puntaje máximo</label>
                    <input type="number" min="0.01" step="0.01" id="registro-pruebas-assessmentMaxPoints" wire:model="assessmentMaxPoints" placeholder="100">
                </div>
                <div class="rp-field">
                    <label for="registro-pruebas-assessmentWeight">Peso (%)</label>
                    <input type="number" min="0.01" max="100" step="0.01" id="registro-pruebas-assessmentWeight" wire:model="assessmentWeight" placeholder="25">
                </div>
            </div>
        </div>
        <div class="rp-modal-footer">
            <button wire:click="closeAssessmentModal" type="button" class="rp-btn-cancel">Cancelar</button>
            <button wire:click="saveAssessment" type="button" class="rp-btn-save">Guardar</button>
        </div>
    </div>
</div>
@endif

</x-filament-panels::page>
