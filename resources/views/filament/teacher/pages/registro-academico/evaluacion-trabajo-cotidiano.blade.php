<x-filament-panels::page>

{{-- ══════════════ INFO BAR ══════════════ --}}
<div class="rounded-xl border border-gray-200 bg-gray-50 p-4 mb-4 text-sm text-gray-700 dark:border-white/10 dark:bg-white/5 dark:text-gray-300">
    Ingrese el porcentaje final de cada estudiante. Seleccione la Asignatura, la Sección y el Periodo para cargar el grupo.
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
            <label for="evaluacion-trabajo-cotidiano-subjectName" class="block text-xs font-bold text-gray-600 mb-1 uppercase tracking-wide dark:text-gray-400">Asignatura:</label>
            <select id="evaluacion-trabajo-cotidiano-subjectName" wire:model.live="subjectName" class="sch-standalone-filter">
                <option value="">Seleccione</option>
                @foreach ($this->subjectOptions as $name)
                    <option value="{{ $name }}">{{ $name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="evaluacion-trabajo-cotidiano-courseId" class="block text-xs font-bold text-gray-600 mb-1 uppercase tracking-wide dark:text-gray-400">Sección:</label>
            <select id="evaluacion-trabajo-cotidiano-courseId" wire:model.live="courseId" class="sch-standalone-filter">
                <option value="">Seleccione la asignatura</option>
                @foreach ($this->courseOptions as $id => $label)
                    <option value="{{ $id }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="evaluacion-trabajo-cotidiano-semesterId" class="block text-xs font-bold text-gray-600 mb-1 uppercase tracking-wide dark:text-gray-400">Periodo:</label>
            <select id="evaluacion-trabajo-cotidiano-semesterId" wire:model.live="semesterId" class="sch-standalone-filter">
                <option value="">Seleccione</option>
                @foreach ($this->semesterOptions as $id => $label)
                    <option value="{{ $id }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
    </div>
</div>

{{-- ══════════════ LEGEND ══════════════ --}}
@if (count($students) > 0)
<div class="flex flex-wrap gap-2 mb-3 text-xs font-semibold">
    <span class="flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border" style="background:#f1f5f9;border-color:#cbd5e1;color:#475569;">
        <span class="w-3 h-3 rounded-sm inline-block" style="background:#cbd5e1;"></span>
        Guardado
    </span>
    <span class="flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border" style="background:#fef3c7;border-color:#f59e0b;color:#92400e;">
        <span class="w-3 h-3 rounded-sm inline-block" style="background:#f59e0b;"></span>
        Modificado — presiona <kbd class="bg-amber-100 border border-amber-300 rounded px-1 font-mono">Enter</kbd> para guardar
    </span>
    <span class="flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border" style="background:#d1fae5;border-color:#22c55e;color:#065f46;">
        <span class="w-3 h-3 rounded-sm inline-block" style="background:#22c55e;"></span>
        Guardado recientemente
    </span>
    <span class="flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border" style="background:#fee2e2;border-color:#ef4444;color:#991b1b;">
        <span class="w-3 h-3 rounded-sm inline-block" style="background:#ef4444;"></span>
        Error al guardar
    </span>
</div>
@endif

{{-- ══════════════ EMPTY STATES / TABLE ══════════════ --}}
@if (count($students) > 0 && ! $rubricActive)
    <p class="mb-3 text-sm text-gray-600">Componente desactivado. Puedes consultar las notas registradas.</p>
@endif

@if (! $subjectName || ! $courseId || ! $semesterId)
    <div class="sch-empty dark:bg-gray-900 dark:border-white/10">
        <p class="font-semibold text-base">Selecciona Asignatura, Sección y Periodo para cargar el grupo.</p>
    </div>
@elseif (count($students) === 0)
    <div class="sch-empty dark:bg-gray-900 dark:border-white/10">
        <p class="font-semibold text-base">No hay estudiantes en esta sección, o "Trabajo Cotidiano" no está configurado en Componentes de Calificación.</p>
    </div>
@else
<p class="sch-record-hint mb-2">Ingresa el porcentaje obtenido de 0 a {{ $rubricPercentage }} %. Presiona Enter o sal de la celda para guardar.</p>
<div role="status" wire:loading wire:target="saveField,saveAll" class="sch-record-hint mb-2">Guardando calificaciones…</div>
<div class="sch-sheet bg-white rounded-xl border border-gray-200 shadow-sm overflow-x-auto dark:bg-gray-900 dark:border-white/10">
    <table class="w-full text-sm" aria-label="Evaluación de trabajo cotidiano">
        <thead>
            <tr>
                <th scope="col" class="py-3 px-3 text-left text-xs font-bold uppercase tracking-widest">Identificación</th>
                <th scope="col" class="sch-row-name py-3 px-3 text-left text-xs font-bold uppercase tracking-widest">Estudiante</th>
                <th scope="col" class="py-3 px-2 text-center text-xs font-bold uppercase tracking-wider">% obtenido (máx. {{ $rubricPercentage }} %)</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @foreach ($students as $student)
                @php $sid = $student['id']; @endphp
                <tr wire:key="student-{{ $sid }}">
                    <td class="py-2 px-3 text-gray-500 dark:text-gray-400">{{ $student['id_number'] ?: '—' }}</td>
                    <th scope="row" class="sch-row-name py-2 px-3 font-semibold text-gray-800 dark:text-gray-200 whitespace-nowrap">{{ $student['name'] }}</th>
                    <td class="py-1.5 px-2 text-center">
                        <input type="number" min="0" max="{{ $rubricPercentage }}" step="0.01"
                               @disabled(! $rubricActive)
                               aria-label="Porcentaje para {{ $student['name'] }}"
                                   wire:model="percentages.{{ $sid }}"
                               wire:dirty.class="f-modified"
                               x-on:keydown.enter.prevent="$el.blur()"
                               wire:change="saveField({{ $sid }})"
                               class="etc-input {{ $this->getFieldClass($sid) }}">
                            <span class="sch-cell-state" role="status">{{ match ($fieldStatus[$sid] ?? 'new') { 'saved' => 'Guardado', 'error' => 'Error', 'modified' => 'Pendiente', default => '' } }}</span>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

<div class="flex items-center justify-between mt-4 gap-4">
    <p class="text-xs text-gray-400">
        Presiona <kbd class="bg-gray-100 border border-gray-300 rounded px-1.5 py-0.5 text-gray-600 font-mono text-xs">Enter</kbd>
        o sal de la celda para guardar el cambio.
    </p>

    <x-filament::button wire:click="saveAll" wire:target="saveAll" :disabled="! $rubricActive" icon="heroicon-o-check">
        Guardar calificaciones
    </x-filament::button>
</div>
@endif

</x-filament-panels::page>
