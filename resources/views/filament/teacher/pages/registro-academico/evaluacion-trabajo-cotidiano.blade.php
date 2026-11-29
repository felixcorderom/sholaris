<x-filament-panels::page>
<style>
.etc-input {
    width: 5rem; text-align: center;
    border: 2px solid #e2e8f0; border-radius: 6px;
    padding: 4px 6px; font-size: 0.875rem; font-weight: 600;
    outline: none; transition: border-color .12s, background .12s;
}
.etc-input:focus { outline: none; }

.f-new      { background:#ffffff;  border-color:#e2e8f0; color:#374151; }
.f-db       { background:#f1f5f9;  border-color:#cbd5e1; color:#475569; }
.f-modified { background:#fef3c7;  border-color:#f59e0b; color:#92400e; }
.f-saved    { background:#d1fae5;  border-color:#22c55e; color:#065f46; }
.f-error    { background:#fee2e2;  border-color:#ef4444; color:#991b1b; }
</style>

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
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-12 text-center text-gray-400 dark:bg-gray-900 dark:border-white/10">
        <p class="font-semibold text-base">Selecciona Asignatura, Sección y Periodo para cargar el grupo.</p>
    </div>
@elseif (count($students) === 0)
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-12 text-center text-gray-400 dark:bg-gray-900 dark:border-white/10">
        <p class="font-semibold text-base">No hay estudiantes en esta sección, o "Trabajo Cotidiano" no está configurado en Componentes de Calificación.</p>
    </div>
@else
<div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-x-auto dark:bg-gray-900 dark:border-white/10">
    <table class="w-full text-sm">
        <thead>
            <tr style="background:#0f172a;">
                <th class="py-3 px-3 text-left text-xs font-bold uppercase tracking-widest" style="color:rgba(255,255,255,.5);">Identificación</th>
                <th class="py-3 px-3 text-left text-xs font-bold uppercase tracking-widest" style="color:rgba(255,255,255,.5);">Nombre</th>
                <th class="py-3 px-2 text-center text-xs font-bold uppercase tracking-wider" style="color:rgba(255,255,255,.7);">%Periodo</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @foreach ($students as $student)
                @php $sid = $student['id']; @endphp
                <tr wire:key="student-{{ $sid }}" style="{{ $loop->odd ? 'background:#ffffff' : 'background:#f8fafc' }}">
                    <td class="py-2 px-3 text-gray-500 dark:text-gray-400">{{ $student['id_number'] ?: '—' }}</td>
                    <td class="py-2 px-3 font-semibold text-gray-800 dark:text-gray-200 whitespace-nowrap">{{ $student['name'] }}</td>
                    <td class="py-1.5 px-2 text-center">
                        <input type="number" min="0" max="100"
                               @disabled(! $rubricActive)
                               wire:model.live.debounce.400ms="percentages.{{ $sid }}"
                               wire:keydown.enter="saveField({{ $sid }})"
                               wire:blur="saveField({{ $sid }})"
                               class="etc-input {{ $this->getFieldClass($sid) }}">
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

<div class="flex items-center justify-between mt-4 gap-4">
    <p class="text-xs text-gray-400">
        Presiona <kbd class="bg-gray-100 border border-gray-300 rounded px-1.5 py-0.5 text-gray-600 font-mono text-xs">Enter</kbd>
        en cualquier celda para guardar esa fila individualmente.
    </p>

    <button wire:click="saveAll"
            @disabled(! $rubricActive)
            wire:loading.attr="disabled"
            wire:target="saveAll"
            class="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl font-bold text-sm text-white"
            style="background:linear-gradient(135deg,#16a34a 0%,#22c55e 100%);box-shadow:0 4px 14px rgba(34,197,94,.35);transition:all .18s;"
            onmouseover="this.style.boxShadow='0 6px 20px rgba(34,197,94,.55)';this.style.transform='translateY(-1px)'"
            onmouseout="this.style.boxShadow='0 4px 14px rgba(34,197,94,.35)';this.style.transform='translateY(0)'">
        <span wire:loading.remove wire:target="saveAll" class="flex items-center gap-2">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="w-4 h-4">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0z"/>
            </svg>
            Guardar
        </span>
        <span wire:loading wire:target="saveAll" class="flex items-center gap-2">
            <svg class="animate-spin w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
            </svg>
            Guardando...
        </span>
    </button>
</div>
@endif

</x-filament-panels::page>
