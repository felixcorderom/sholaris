<x-filament-panels::page>
<style>
.rp-input {
    width: 4.5rem; text-align: center;
    border: 2px solid #e2e8f0; border-radius: 6px;
    padding: 4px 6px; font-size: 0.875rem; font-weight: 600;
    outline: none; transition: border-color .12s, background .12s;
}
.rp-input:focus { outline: none; }

.f-new      { background:#ffffff;  border-color:#e2e8f0; color:#374151; }
.f-db       { background:#f1f5f9;  border-color:#cbd5e1; color:#475569; }
.f-modified { background:#fef3c7;  border-color:#f59e0b; color:#92400e; }
.f-saved    { background:#d1fae5;  border-color:#22c55e; color:#065f46; }
.f-error    { background:#fee2e2;  border-color:#ef4444; color:#991b1b; }

/* Modal Nueva/Editar Prueba */
.rp-modal-backdrop {
    position: fixed; inset: 0; z-index: 50;
    display: flex; align-items: center; justify-content: center;
    padding: 1rem; background: rgba(15,23,42,.6);
}
.rp-modal-card {
    background: #ffffff; border-radius: 16px; overflow: hidden;
    width: 100%; max-width: 26rem;
    box-shadow: 0 20px 60px rgba(0,0,0,.35);
}
.rp-modal-header {
    display: flex; align-items: center; justify-content: space-between;
    padding: 1rem 1.25rem;
    background: linear-gradient(135deg,#1e6440 0%,#38A668 100%);
}
.rp-modal-header h3 { color: #fff; font-weight: 700; font-size: 1rem; margin: 0; }
.rp-modal-close { color: rgba(255,255,255,.8); background: none; border: none; cursor: pointer; line-height: 0; padding: 4px; }
.rp-modal-close:hover { color: #fff; }
.rp-modal-body { padding: 1.25rem; display: flex; flex-direction: column; gap: 0.9rem; }
.rp-field-row { display: flex; gap: 0.75rem; }
.rp-field-row > div { flex: 1 1 0; min-width: 0; }
.rp-field label {
    display: block; font-size: 0.72rem; font-weight: 700; color: #6b7280;
    text-transform: uppercase; letter-spacing: .04em; margin-bottom: 6px;
}
.rp-field input {
    width: 100%; box-sizing: border-box;
    border: 2px solid #e5e7eb; border-radius: 8px;
    padding: 0.6rem 0.85rem; font-size: 0.875rem; font-weight: 600; color: #1f2937;
    outline: none; transition: border-color .12s, box-shadow .12s;
}
.rp-field input::placeholder { color: #9ca3af; font-weight: 400; }
.rp-field input:focus { border-color: #22c55e; box-shadow: 0 0 0 4px rgba(34,197,94,.15); }
.rp-modal-footer {
    display: flex; align-items: center; justify-content: flex-end; gap: 0.6rem;
    padding: 1rem 1.25rem; background: #f9fafb; border-top: 1px solid #f1f5f9;
}
.rp-btn-cancel {
    padding: 0.55rem 1rem; border-radius: 8px; font-size: 0.875rem; font-weight: 600;
    color: #4b5563; background: transparent; border: none; cursor: pointer; transition: background .12s;
}
.rp-btn-cancel:hover { background: #e5e7eb; }
.rp-btn-save {
    padding: 0.55rem 1.25rem; border-radius: 8px; font-size: 0.875rem; font-weight: 700;
    color: #fff; border: none; cursor: pointer;
    background: linear-gradient(135deg,#16a34a 0%,#22c55e 100%);
    box-shadow: 0 4px 14px rgba(34,197,94,.35);
}

/* Botones Guardar observaciones / Descargar en Excel */
.rp-action-row { display: flex; flex-wrap: wrap; align-items: center; gap: 0.75rem; margin-top: 0.75rem; }
.rp-btn {
    display: inline-flex; align-items: center; gap: 0.5rem;
    height: 2.75rem; padding: 0 1.25rem; border-radius: 8px;
    font-size: 0.875rem; font-weight: 700; cursor: pointer; white-space: nowrap;
}
.rp-btn svg { width: 1rem; height: 1rem; flex-shrink: 0; }
.rp-btn-primary { color: #fff; border: none; background: linear-gradient(135deg,#16a34a 0%,#22c55e 100%); box-shadow: 0 4px 14px rgba(34,197,94,.35); }
.rp-btn-outline { color: #374151; background: #fff; border: 2px solid #e5e7eb; }
.rp-btn-outline:hover { background: #f9fafb; border-color: #d1d5db; }

@media (prefers-color-scheme: dark) {
    .rp-modal-card { background: #111827; }
    .rp-modal-footer { background: rgba(255,255,255,.04); border-top-color: rgba(255,255,255,.08); }
    .rp-field label { color: #9ca3af; }
    .rp-field input { background: #1f2937; border-color: rgba(255,255,255,.1); color: #f3f4f6; }
    .rp-btn-cancel { color: #d1d5db; }
    .rp-btn-cancel:hover { background: rgba(255,255,255,.08); }
    .rp-btn-outline { color: #e5e7eb; background: #1f2937; border-color: rgba(255,255,255,.1); }
}
</style>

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
            <label class="block text-xs font-bold text-gray-600 mb-1 uppercase tracking-wide dark:text-gray-400">Asignatura:</label>
            <select wire:model.live="subjectName" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-400 bg-gray-50 dark:bg-gray-800 dark:border-white/10 dark:text-gray-200">
                <option value="">Seleccione</option>
                @foreach ($this->subjectOptions as $name)
                    <option value="{{ $name }}">{{ $name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-xs font-bold text-gray-600 mb-1 uppercase tracking-wide dark:text-gray-400">Sección:</label>
            <select wire:model.live="courseId" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-400 bg-gray-50 dark:bg-gray-800 dark:border-white/10 dark:text-gray-200">
                <option value="">Seleccione la asignatura</option>
                @foreach ($this->courseOptions as $id => $label)
                    <option value="{{ $id }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-xs font-bold text-gray-600 mb-1 uppercase tracking-wide dark:text-gray-400">Periodo:</label>
            <select wire:model.live="semesterId" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-400 bg-gray-50 dark:bg-gray-800 dark:border-white/10 dark:text-gray-200">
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
        <button wire:click="openNewAssessment" type="button"
                class="inline-flex items-center gap-2 px-4 py-2 rounded-xl font-bold text-sm text-white"
                style="background:linear-gradient(135deg,#16a34a 0%,#22c55e 100%);box-shadow:0 4px 14px rgba(34,197,94,.35);">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="w-4 h-4">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
            </svg>
            Agregar Prueba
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

{{-- ══════════════ EMPTY STATES / TABLE ══════════════ --}}
@if ($rubricConfigured && ! $rubricActive)
    <p class="mb-3 text-sm text-gray-600">Componente desactivado. Puedes consultar y exportar las notas registradas.</p>
@endif

@if (! $subjectName || ! $courseId || ! $semesterId)
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-12 text-center text-gray-400 dark:bg-gray-900 dark:border-white/10">
        <p class="font-semibold text-base">Selecciona Asignatura, Sección y Periodo para cargar el grupo.</p>
    </div>
@elseif (count($students) === 0)
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-12 text-center text-gray-400 dark:bg-gray-900 dark:border-white/10">
        <p class="font-semibold text-base">No hay estudiantes en esta sección.</p>
    </div>
@else
<div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-x-auto dark:bg-gray-900 dark:border-white/10">
    <table class="w-full text-sm">
        <thead>
            <tr style="background:#0f172a;">
                <th class="py-3 px-3 text-left text-xs font-bold uppercase tracking-widest" style="color:rgba(255,255,255,.5);">#Cédula</th>
                <th class="py-3 px-3 text-left text-xs font-bold uppercase tracking-widest" style="color:rgba(255,255,255,.5);">Nombre</th>
                @foreach ($assessments as $assessmentId => $definition)
                    <th class="py-2 px-2 text-center text-xs font-bold uppercase tracking-wider" style="color:rgba(255,255,255,.7);">
                        Pts {{ $definition['name'] }}:
                        <div class="flex items-center justify-center gap-1.5 mt-1 normal-case font-semibold text-white/90">
                            <span>{{ rtrim(rtrim(number_format($definition['max_points'], 2), '0'), '.') }}</span>
                            @if ($rubricActive)
                                <button type="button" wire:click="openEditAssessment({{ $assessmentId }})" title="Editar prueba" class="hover:text-green-400">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-3.5 h-3.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125"/>
                                    </svg>
                                </button>
                                <button type="button" wire:click="deleteAssessment({{ $assessmentId }})" onclick="return confirm('¿Eliminar esta prueba? Se perderán los puntajes registrados.')" title="Eliminar prueba" class="hover:text-red-400">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-3.5 h-3.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0"/>
                                    </svg>
                                </button>
                            @endif
                        </div>
                    </th>
                    <th class="py-2 px-2 text-center text-xs font-bold uppercase tracking-wider" style="color:rgba(255,255,255,.7);">
                        Nota {{ $definition['name'] }}:
                    </th>
                    <th class="py-2 px-2 text-center text-xs font-bold uppercase tracking-wider" style="color:rgba(255,255,255,.7);">
                        % {{ $definition['name'] }}: {{ rtrim(rtrim(number_format($definition['weight_percentage'], 2), '0'), '.') }}
                    </th>
                @endforeach
                <th class="py-3 px-2 text-center text-xs font-bold uppercase tracking-wider" style="color:rgba(255,255,255,.7);">%Porcentaje Final:</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @foreach ($students as $student)
                @php $sid = $student['id']; @endphp
                <tr wire:key="student-{{ $sid }}" style="{{ $loop->odd ? 'background:#ffffff' : 'background:#f8fafc' }}">
                    <td class="py-2 px-3 text-gray-500 dark:text-gray-400">{{ $student['id_number'] ?: '—' }}</td>
                    <td class="py-2 px-3 font-semibold text-gray-800 dark:text-gray-200 whitespace-nowrap">{{ $student['name'] }}</td>

                    @foreach ($assessments as $assessmentId => $definition)
                        @php $key = "{$assessmentId}_{$sid}"; @endphp
                        <td class="py-1.5 px-2 text-center">
                            <input type="number" min="0" max="{{ $definition['max_points'] }}" step="0.01"
                                   @disabled(! $rubricActive)
                                   wire:model.live.debounce.400ms="scores.{{ $key }}"
                                   wire:keydown.enter="saveScore({{ $assessmentId }}, {{ $sid }})"
                                   wire:blur="saveScore({{ $assessmentId }}, {{ $sid }})"
                                   class="rp-input {{ $this->getFieldClass($key) }}">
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

<p class="text-xs text-gray-400 mt-3">
    Presiona <kbd class="bg-gray-100 border border-gray-300 rounded px-1.5 py-0.5 text-gray-600 font-mono text-xs">Enter</kbd>
    en cualquier celda para guardar ese puntaje individualmente.
</p>
@endif

{{-- ══════════════ OBSERVACIONES ══════════════ --}}
<div class="mt-6">
    <label class="block text-sm font-semibold text-gray-700 mb-1 dark:text-gray-300">Observaciones generales:</label>
    <textarea wire:model="observationNote" rows="4" placeholder="Escriba aquí las observaciones generales de la sección..."
              class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-400 bg-gray-50 dark:bg-gray-800 dark:border-white/10 dark:text-gray-200"></textarea>
</div>

<div class="rp-action-row">
    <button wire:click="saveObservation" type="button" class="rp-btn rp-btn-primary">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0z"/>
        </svg>
        Guardar observaciones
    </button>

    @if (count($students) > 0)
        <button wire:click="downloadExcel" type="button" class="rp-btn rp-btn-outline">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3"/>
            </svg>
            Descargar en Excel
        </button>
    @endif
</div>
@endif

{{-- ══════════════ ASSESSMENT MODAL ══════════════ --}}
@if ($showAssessmentModal)
<div class="rp-modal-backdrop">
    <div class="rp-modal-card">
        <div class="rp-modal-header">
            <h3>{{ $editingAssessmentId ? 'Editar Prueba' : 'Nueva Prueba' }}</h3>
            <button wire:click="closeAssessmentModal" type="button" class="rp-modal-close" title="Cerrar">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" width="20" height="20">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
        <div class="rp-modal-body">
            <div class="rp-field">
                <label>Nombre de la prueba</label>
                <input type="text" wire:model="assessmentName" placeholder="Ej: I Examen">
            </div>
            <div class="rp-field-row">
                <div class="rp-field">
                    <label>Puntaje máximo</label>
                    <input type="number" min="0.01" step="0.01" wire:model="assessmentMaxPoints" placeholder="100">
                </div>
                <div class="rp-field">
                    <label>Peso (%)</label>
                    <input type="number" min="0.01" max="100" step="0.01" wire:model="assessmentWeight" placeholder="25">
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
