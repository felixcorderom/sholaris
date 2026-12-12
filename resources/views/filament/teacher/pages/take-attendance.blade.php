<x-filament-panels::page>

{{-- ══════════════ FILTERS ══════════════ --}}
<div class="bg-white rounded-xl border border-gray-200 shadow-sm p-4 mb-4">
    <div class="grid grid-cols-2 md:grid-cols-5 gap-4 items-end">

        <div class="md:col-span-2">
            <label for="attendance-subjectId" class="sch-filter-label">Materia</label>
            <select id="attendance-subjectId" wire:model.live="subjectId"
                    class="sch-standalone-filter">
                <option value="">— Seleccione una materia —</option>
                @foreach ($subjectOptions as $id => $label)
                    <option value="{{ $id }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="sch-filter-label">Sección</label>
            <div class="border border-gray-200 rounded-lg px-3 py-2 text-sm bg-gray-100 text-gray-600 min-h-[38px]">
                {{ $courseName ?: '—' }}
            </div>
        </div>

        <div>
            <label for="attendance-date" class="sch-filter-label">Fecha</label>
            <input type="date" id="attendance-date" wire:model.live="date"
                   max="{{ today()->toDateString() }}"
                   class="sch-standalone-filter">
        </div>

        <div>
            <label for="attendance-semesterId" class="sch-filter-label">Período</label>
            <select id="attendance-semesterId" wire:model.live="semesterId"
                    class="sch-standalone-filter">
                <option value="">— Período —</option>
                @foreach ($semesterOptions as $id => $label)
                    <option value="{{ $id }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="flex items-center gap-4 mt-3 pt-3 border-t border-gray-100">
        <label for="attendance-lessons" class="sch-filter-label">Lecciones</label>
        <select id="attendance-lessons" wire:model.live="lessons"
                class="sch-standalone-filter sch-lessons-filter">
            <option value="">Seleccione</option>
            @foreach (range(1, 12) as $n)
                <option value="{{ $n }}">{{ $n }}</option>
            @endforeach
        </select>
        @if (count($students) > 0)
            <span class="text-xs text-gray-400">{{ count($students) }} estudiantes cargados</span>
        @endif
    </div>
</div>

{{-- ══════════════ LEGEND ══════════════ --}}
<div class="flex flex-wrap gap-2 mb-3 text-xs font-semibold">
    <span class="flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border" style="background:#f1f5f9;border-color:#cbd5e1;color:#475569;">
        <span class="w-3 h-3 rounded-sm inline-block" style="background:#cbd5e1;"></span>
        Valor almacenado en base de datos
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

{{-- ══════════════ EMPTY STATES ══════════════ --}}
@if (! $subjectId)
    <div class="sch-empty">
        <x-filament::icon icon="heroicon-o-clipboard-document-list" />
        <p class="font-semibold text-base">Selecciona una materia para cargar los estudiantes</p>
    </div>

@elseif (count($students) === 0)
    <div class="sch-empty">
        <p class="font-semibold text-base">No hay estudiantes en esta sección.</p>
    </div>

@elseif (! $lessons)
    <div class="sch-empty">
        <x-filament::icon icon="heroicon-o-clock" />
        <p class="font-semibold text-base">Selecciona la cantidad de lecciones del día para continuar.</p>
    </div>

@else
{{-- ══════════════ TABLE ══════════════ --}}
<div class="sch-save-bar sch-attendance-toolbar">
    <p>Presiona <kbd>Enter</kbd> para guardar una fila o guarda la sección completa.</p>
    <div>
        <span class="sch-row-state" wire:dirty wire:target="records">Cambios pendientes</span>
        <x-filament::button type="button" wire:click="saveAll" wire:loading.attr="disabled" wire:target="saveAll" icon="heroicon-o-check">
            <span wire:loading.remove wire:target="saveAll">Guardar todo</span>
            <span wire:loading wire:target="saveAll" role="status">Guardando asistencia…</span>
        </x-filament::button>
    </div>
</div>
<div class="sch-sheet sch-attendance-sheet bg-white rounded-xl border border-gray-200" tabindex="0" role="region" aria-label="Lista de estudiantes y asistencia">
    <table class="w-full text-sm" role="table" aria-label="Registro de asistencia">
        <thead role="rowgroup">
            <tr role="row">
                <th scope="col" role="columnheader" class="sch-row-number py-3 px-3 text-left   text-xs font-bold uppercase tracking-widest">#</th>
                <th scope="col" role="columnheader" class="sch-row-name py-3 px-3 text-left   text-xs font-bold uppercase tracking-widest">Estudiante</th>
                <th scope="col" role="columnheader" class="py-3 px-2 text-center text-xs font-bold uppercase tracking-wider" >Aus.<br>Injust.</th>
                <th scope="col" role="columnheader" class="py-3 px-2 text-center text-xs font-bold uppercase tracking-wider" >Aus.<br>Just.</th>
                <th scope="col" role="columnheader" class="py-3 px-2 text-center text-xs font-bold uppercase tracking-wider" >Tard.<br>Injust.</th>
                <th scope="col" role="columnheader" class="py-3 px-2 text-center text-xs font-bold uppercase tracking-wider" >Tard.<br>Just.</th>
                <th scope="col" role="columnheader" class="py-3 px-2 text-center text-xs font-bold uppercase tracking-wider" >Escape</th>
                <th scope="col" role="columnheader" class="py-3 px-2 text-center text-xs font-bold uppercase tracking-wider" >Presente</th>
                <th scope="col" role="columnheader" class="py-3 px-3 text-left   text-xs font-bold uppercase tracking-wider" >Comentarios</th>
            </tr>
        </thead>
        <tbody role="rowgroup" class="divide-y divide-gray-100">
            @foreach ($students as $i => $student)
            @php
                $sid      = $student['id'];
                $presente = $this->getPresente($sid);
                $presClass = match(true) {
                    $presente === $lessons => 'presente-full',
                    $presente === 0        => 'presente-zero',
                    default                => 'presente-partial',
                };
                $netTardias  = $this->getNetTardias($sid);
                $aiGeneradas = $this->getAusenciasGeneradas($sid);

            @endphp
            <tr role="row" wire:key="student-{{ $sid }}">

                <td role="cell" class="sch-row-number py-2 px-3 text-gray-400 text-xs font-semibold">{{ $i + 1 }}</td>

                <th scope="row" role="rowheader" class="sch-row-name py-2 px-3 font-semibold text-gray-800">
                    {{ $student['name'] }}
                    <span class="sch-row-state" role="status">
                        {{ match (true) {
                            isset($rowErrors[$sid]) => 'Error al guardar',
                            in_array('modified', $fieldStatus[$sid] ?? [], true) => 'Pendiente',
                            in_array('saved', $fieldStatus[$sid] ?? [], true) => 'Guardado',
                            default => '',
                        } }}
                    </span>
                    <span class="sch-row-state" wire:dirty wire:target="records.{{ $sid }}">Cambios pendientes</span>
                    @if (isset($rowErrors[$sid]))
                        <p class="mt-1 max-w-64 whitespace-normal text-xs font-medium text-red-700">{{ $rowErrors[$sid] }}</p>
                    @endif
                    @if ($aiGeneradas > 0)
                        <span title="{{ $netTardias }} tardías injustificadas en el semestre → {{ $aiGeneradas }} aus. generada(s)"
                              class="ml-1 text-orange-500 text-xs font-bold">+{{ $aiGeneradas }} aus. por tardías</span>
                    @endif
                </th>

                {{-- Ausencia Injustificada --}}
                <td role="cell" data-label="Ausencias injustificadas" class="py-1.5 px-2 text-center">
                    <input type="number" min="0" max="{{ $lessons }}"
                           aria-label="Ausencias injustificadas de {{ $student['name'] }}"
                           wire:model="records.{{ $sid }}.ausencia_injustificada"
                           wire:dirty.class="f-modified"
                           wire:keydown.enter.prevent="saveField({{ $sid }})"
                           class="att-input {{ $this->getFieldClass($sid, 'ausencia_injustificada') }}">
                </td>

                {{-- Ausencia Justificada --}}
                <td role="cell" data-label="Ausencias justificadas" class="py-1.5 px-2 text-center">
                    <input type="number" min="0" max="{{ $lessons }}"
                           aria-label="Ausencias justificadas de {{ $student['name'] }}"
                           wire:model="records.{{ $sid }}.ausencia_justificada"
                           wire:dirty.class="f-modified"
                           wire:keydown.enter.prevent="saveField({{ $sid }})"
                           class="att-input {{ $this->getFieldClass($sid, 'ausencia_justificada') }}">
                </td>

                {{-- Tardía Injustificada --}}
                <td role="cell" data-label="Tardías injustificadas" class="py-1.5 px-2 text-center">
                    <input type="number" min="0"
                           aria-label="Tardías injustificadas de {{ $student['name'] }}"
                           wire:model="records.{{ $sid }}.tardia_injustificada"
                           wire:dirty.class="f-modified"
                           wire:keydown.enter.prevent="saveField({{ $sid }})"
                           class="att-input {{ $this->getFieldClass($sid, 'tardia_injustificada') }}"
                           title="Acumuladas en el semestre: {{ $netTardias }}. Cada 3 = 1 ausencia injustificada.">
                </td>

                {{-- Tardía Justificada --}}
                <td role="cell" data-label="Tardías justificadas" class="py-1.5 px-2 text-center">
                    <input type="number" min="0"
                           aria-label="Tardías justificadas de {{ $student['name'] }}"
                           wire:model="records.{{ $sid }}.tardia_justificada"
                           wire:dirty.class="f-modified"
                           wire:keydown.enter.prevent="saveField({{ $sid }})"
                           class="att-input {{ $this->getFieldClass($sid, 'tardia_justificada') }}"
                           title="Contrarresta tardías injustificadas (1:1)">
                </td>

                {{-- Escape --}}
                <td role="cell" data-label="Escapes" class="py-1.5 px-2 text-center">
                    <input type="number" min="0" max="{{ $lessons }}"
                           aria-label="Escapes de {{ $student['name'] }}"
                           wire:model="records.{{ $sid }}.escape"
                           wire:dirty.class="f-modified"
                           wire:keydown.enter.prevent="saveField({{ $sid }})"
                           class="att-input {{ $this->getFieldClass($sid, 'escape') }}">
                </td>

                {{-- Presente (calculado en tiempo real) --}}
                <td role="cell" data-label="Presente" class="py-1.5 px-2 text-center">
                    <span class="inline-block w-10 h-8 leading-8 rounded-lg text-sm font-black {{ $presClass }}">
                        {{ $presente }}
                    </span>
                </td>

                {{-- Comentarios --}}
                <td role="cell" data-label="Comentarios" class="py-1.5 px-3 min-w-[140px]">
                    <input type="text"
                           aria-label="Comentarios de {{ $student['name'] }}"
                           wire:model="records.{{ $sid }}.comments"
                           wire:dirty.class="f-modified"
                           wire:keydown.enter.prevent="saveField({{ $sid }})"
                           class="att-input comments-input {{ $this->getFieldClass($sid, 'comments') }}"
                           placeholder="Observación...">
                </td>

            </tr>
            @endforeach
        </tbody>
    </table>
</div>

@endif

</x-filament-panels::page>
