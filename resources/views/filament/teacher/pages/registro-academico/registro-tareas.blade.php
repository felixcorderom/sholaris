<x-filament-panels::page>

{{-- ══════════════ INFO BARS ══════════════ --}}
<div class="rounded-xl border border-gray-200 bg-gray-50 p-4 mb-3 text-sm text-gray-700 dark:border-white/10 dark:bg-white/5 dark:text-gray-300">
    Seleccione la Asignatura, la Sección y el Periodo para cargar el grupo. Luego, cree las tareas con el
    puntaje correspondientes para calificar. El sistema guardará los cambios al hacer Enter o abandonar el
    campo en cada modificación.
</div>

<div class="rounded-xl border border-amber-200 bg-amber-50 p-4 mb-4 text-sm text-amber-900 dark:border-amber-400/20 dark:bg-amber-400/10 dark:text-amber-200">
    <strong>Aviso:</strong> Si el estudiante no presentó la tarea, debe registrarle un <strong>0</strong> para
    aplicar correctamente la distribución de puntos en el porcentaje, según los Lineamientos técnicos de
    Evaluación para el aprendizaje del Curso Lectivo 2026 (MEP). Si lo deja en blanco, se interpretará como
    que la tarea no aplicaba o no fue asignada al estudiante.
</div>

{{-- ══════════════ LEGEND ══════════════ --}}
<div class="flex flex-wrap gap-2 mb-4 text-xs font-semibold">
    <span class="flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border" style="background:#f1f5f9;border-color:#cbd5e1;color:#475569;">
        <span class="w-3 h-3 rounded-sm inline-block" style="background:#cbd5e1;"></span>
        Indica campos recientemente guardados en la base de datos.
    </span>
    <span class="flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border" style="background:#fee2e2;border-color:#ef4444;color:#991b1b;">
        <span class="w-3 h-3 rounded-sm inline-block" style="background:#ef4444;"></span>
        Error al guardar los campos. Debes volver a digitar el valor.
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

{{-- ══════════════ FILTERS + ACTIONS ══════════════ --}}
<div class="rt-filters-row">
    <div class="rt-field">
        <label>Curso:</label>
        <div class="rt-readonly">{{ $this->academicYearName ?: '—' }}</div>
    </div>

    <div class="rt-field">
        <label for="registro-tareas-subjectName">Asignatura:</label>
        <select id="registro-tareas-subjectName" wire:model.live="subjectName">
            <option value="">Seleccione</option>
            @foreach ($this->subjectOptions as $name)
                <option value="{{ $name }}">{{ $name }}</option>
            @endforeach
        </select>
    </div>

    <div class="rt-field">
        <label for="registro-tareas-courseId">Sección:</label>
        <select id="registro-tareas-courseId" wire:model.live="courseId">
            <option value="">Seleccione la asignatura</option>
            @foreach ($this->courseOptions as $id => $label)
                <option value="{{ $id }}">{{ $label }}</option>
            @endforeach
        </select>
    </div>

    <div class="rt-field">
        <label for="registro-tareas-semesterId">Periodo:</label>
        <select id="registro-tareas-semesterId" wire:model.live="semesterId">
            <option value="">Seleccione</option>
            @foreach ($this->semesterOptions as $id => $label)
                <option value="{{ $id }}">{{ $label }}</option>
            @endforeach
        </select>
    </div>

    @if ($rubricConfigured)
        @if ($rubricActive)
            <button wire:click="openNewAssessment" type="button" class="rp-btn rp-btn-primary rp-btn-sm">
                <x-filament::icon icon="heroicon-o-plus" />
                Agregar Tarea
            </button>
        @endif

        @if (count($students) > 0)
            <button wire:click="downloadExcel" type="button" class="rp-btn rp-btn-sm">
                <x-filament::icon icon="heroicon-o-arrow-down-tray" />
                Descargar en Excel
            </button>
        @endif
    @endif
</div>

@if ($rubricConfigured)
{{-- ══════════════ RUBRIC % ══════════════ --}}
<div class="flex items-center gap-2 text-sm font-semibold text-gray-700 mb-4 dark:text-gray-300">
    Porcentaje en Componentes de Evaluación:
    <span class="border border-gray-200 rounded-lg px-3 py-1.5 bg-gray-100 text-gray-600 dark:bg-gray-800 dark:border-white/10 dark:text-gray-300">
        {{ rtrim(rtrim(number_format((float) $rubricPercentage, 2), '0'), '.') }}
    </span>
    %.
</div>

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
                                <button type="button" wire:click="openEditAssessment({{ $assessmentId }})" aria-label="Editar {{ $definition['name'] }}" title="Editar tarea" class="sch-table-action">
                                    <x-filament::icon icon="heroicon-o-pencil-square" />
                                </button>
                                <button type="button" wire:click="mountAction('deleteAssessment', { assessmentId: {{ $assessmentId }} })" aria-label="Eliminar {{ $definition['name'] }}" title="Eliminar tarea" class="sch-table-action">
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
@endif

{{-- ══════════════ OBSERVACIONES ══════════════ --}}
<div class="mt-6">
    <div class="rt-obs-header">
        <label for="registro-tareas-observationNote" class="text-gray-700 dark:text-gray-300">Observaciones generales de sección</label>
        <button wire:click="saveObservation" type="button" class="rp-btn rp-btn-primary rp-btn-sm">
            Guardar Observaciones
        </button>
    </div>
    <textarea id="registro-tareas-observationNote" wire:model="observationNote" rows="4" placeholder="Escriba aquí las observaciones generales de la sección..."
              class="sch-standalone-filter"></textarea>
</div>

{{-- ══════════════ ASSESSMENT MODAL ══════════════ --}}
@if ($showAssessmentModal)
<div class="rp-modal-backdrop">
    <div class="rp-modal-card" role="dialog" aria-modal="true" aria-labelledby="sch-assessment-title" x-data x-trap.inert.noscroll="true" x-on:keydown.escape.stop="$wire.closeAssessmentModal()">
        <div class="rp-modal-header">
            <h3 id="sch-assessment-title">{{ $editingAssessmentId ? 'Editar Tarea' : 'Nueva Tarea' }}</h3>
            <button wire:click="closeAssessmentModal" type="button" class="rp-modal-close" aria-label="Cerrar" title="Cerrar">
                <x-filament::icon icon="heroicon-o-x-mark" class="h-5 w-5" />
            </button>
        </div>
        <div class="rp-modal-body">
            <div class="rp-field">
                <label for="registro-tareas-assessmentName">Nombre de la tarea</label>
                <input type="text" id="registro-tareas-assessmentName" wire:model="assessmentName" autofocus placeholder="Ej: Tarea 1">
            </div>
            <div class="rp-field-row">
                <div class="rp-field">
                    <label for="registro-tareas-assessmentMaxPoints">Puntaje máximo</label>
                    <input type="number" min="0.01" step="0.01" id="registro-tareas-assessmentMaxPoints" wire:model="assessmentMaxPoints" placeholder="100">
                </div>
                <div class="rp-field">
                    <label for="registro-tareas-assessmentWeight">Peso (%)</label>
                    <input type="number" min="0.01" max="100" step="0.01" id="registro-tareas-assessmentWeight" wire:model="assessmentWeight" placeholder="25">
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
