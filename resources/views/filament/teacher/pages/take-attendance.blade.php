<x-filament-panels::page>
<style>
/* ── Base input ── */
.att-input {
    width: 3.5rem; text-align: center;
    border: 2px solid #e2e8f0; border-radius: 6px;
    padding: 3px 4px; font-size: 0.875rem; font-weight: 600;
    outline: none; transition: border-color .12s, background .12s;
}
.att-input.comments-input { width:100%; text-align:left; padding:3px 8px; }
.att-input:focus { outline: none; }

/* ── Cell save-status colours ── */
.f-new      { background:#ffffff;  border-color:#e2e8f0; color:#374151; }
.f-db       { background:#f1f5f9;  border-color:#cbd5e1; color:#475569; }   /* grey  = stored in DB */
.f-modified { background:#fef3c7;  border-color:#f59e0b; color:#92400e; }   /* amber = pending save */
.f-saved    { background:#d1fae5;  border-color:#22c55e; color:#065f46; }   /* green = just saved   */
.f-error    { background:#fee2e2;  border-color:#ef4444; color:#991b1b; }   /* red   = error        */

/* ── Presente badge ── */
.presente-full   { background:#22c55e; color:#fff; }
.presente-partial{ background:#f59e0b; color:#fff; }
.presente-zero   { background:#ef4444; color:#fff; }
</style>

{{-- ══════════════ FILTERS ══════════════ --}}
<div class="bg-white rounded-xl border border-gray-200 shadow-sm p-4 mb-4">
    <div class="grid grid-cols-2 md:grid-cols-5 gap-4 items-end">

        <div class="md:col-span-2">
            <label class="block text-xs font-bold text-gray-600 mb-1 uppercase tracking-wide">Materia</label>
            <select wire:model.live="subjectId"
                    class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-400 bg-gray-50">
                <option value="">— Seleccione una materia —</option>
                @foreach ($subjectOptions as $id => $label)
                    <option value="{{ $id }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-xs font-bold text-gray-600 mb-1 uppercase tracking-wide">Sección</label>
            <div class="border border-gray-200 rounded-lg px-3 py-2 text-sm bg-gray-100 text-gray-600 min-h-[38px]">
                {{ $courseName ?: '—' }}
            </div>
        </div>

        <div>
            <label class="block text-xs font-bold text-gray-600 mb-1 uppercase tracking-wide">Fecha</label>
            <input type="date" wire:model.live="date"
                   class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-400 bg-gray-50">
        </div>

        <div>
            <label class="block text-xs font-bold text-gray-600 mb-1 uppercase tracking-wide">Período</label>
            <select wire:model.live="semesterId"
                    class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-400 bg-gray-50">
                <option value="">— Período —</option>
                @foreach ($semesterOptions as $id => $label)
                    <option value="{{ $id }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="flex items-center gap-4 mt-3 pt-3 border-t border-gray-100">
        <label class="text-xs font-bold text-gray-600 uppercase tracking-wide"># Lecciones:</label>
        <select wire:model.live="lessons"
                class="border border-gray-200 rounded-lg px-3 py-1.5 text-sm font-bold focus:outline-none focus:ring-2 focus:ring-green-400 bg-gray-50 w-32">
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
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-12 text-center text-gray-400">
        <svg xmlns="http://www.w3.org/2000/svg" class="w-12 h-12 mx-auto mb-3 opacity-30" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25zM6.75 12h.008v.008H6.75V12zm0 3h.008v.008H6.75V15zm0 3h.008v.008H6.75V18z"/>
        </svg>
        <p class="font-semibold text-base">Selecciona una materia para cargar los estudiantes</p>
    </div>

@elseif (count($students) === 0)
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-12 text-center text-gray-400">
        <p class="font-semibold text-base">No hay estudiantes en esta sección.</p>
    </div>

@elseif (! $lessons)
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-12 text-center text-gray-400">
        <svg xmlns="http://www.w3.org/2000/svg" class="w-12 h-12 mx-auto mb-3 opacity-30" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        <p class="font-semibold text-base">Selecciona la cantidad de lecciones del día para continuar.</p>
    </div>

@else
{{-- ══════════════ TABLE ══════════════ --}}
<div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-x-auto">
    <table class="w-full text-sm">
        <thead>
            <tr style="background:#0f172a;">
                <th class="py-3 px-3 text-left   text-xs font-bold uppercase tracking-widest" style="color:rgba(255,255,255,.5);width:36px;">#</th>
                <th class="py-3 px-3 text-left   text-xs font-bold uppercase tracking-widest" style="color:rgba(255,255,255,.5);">Nombre</th>
                <th class="py-3 px-2 text-center text-xs font-bold uppercase tracking-wider"  style="color:rgba(255,255,255,.7);">Aus.<br>Injust.</th>
                <th class="py-3 px-2 text-center text-xs font-bold uppercase tracking-wider"  style="color:rgba(255,255,255,.7);">Aus.<br>Just.</th>
                <th class="py-3 px-2 text-center text-xs font-bold uppercase tracking-wider"  style="color:rgba(255,255,255,.7);">Tard.<br>Injust.</th>
                <th class="py-3 px-2 text-center text-xs font-bold uppercase tracking-wider"  style="color:rgba(255,255,255,.7);">Tard.<br>Just.</th>
                <th class="py-3 px-2 text-center text-xs font-bold uppercase tracking-wider"  style="color:rgba(255,255,255,.7);">Escape</th>
                <th class="py-3 px-2 text-center text-xs font-bold uppercase tracking-wider"  style="color:rgba(255,255,255,.7);">Presente</th>
                <th class="py-3 px-3 text-left   text-xs font-bold uppercase tracking-wider"  style="color:rgba(255,255,255,.7);">Comentarios</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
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
                $rowBg = $loop->odd ? 'background:#ffffff' : 'background:#f8fafc';
            @endphp
            <tr style="{{ $rowBg }}" wire:key="student-{{ $sid }}">

                <td class="py-2 px-3 text-gray-400 text-xs font-semibold">{{ $i + 1 }}</td>

                <td class="py-2 px-3 font-semibold text-gray-800 whitespace-nowrap">
                    {{ $student['name'] }}
                    @if (isset($rowErrors[$sid]))
                        <p class="mt-1 max-w-64 whitespace-normal text-xs font-medium text-red-700">{{ $rowErrors[$sid] }}</p>
                    @endif
                    @if ($aiGeneradas > 0)
                        <span title="{{ $netTardias }} tardías netas → {{ $aiGeneradas }} aus. generada(s)"
                              class="ml-1 text-orange-500 text-xs font-bold">⚠ +{{ $aiGeneradas }} AI</span>
                    @endif
                </td>

                {{-- Ausencia Injustificada --}}
                <td class="py-1.5 px-2 text-center">
                    <input type="number" min="0" max="{{ $lessons }}"
                           wire:model.live.debounce.400ms="records.{{ $sid }}.ausencia_injustificada"
                           wire:keydown.enter="saveField({{ $sid }})"
                           class="att-input {{ $this->getFieldClass($sid, 'ausencia_injustificada') }}">
                </td>

                {{-- Ausencia Justificada --}}
                <td class="py-1.5 px-2 text-center">
                    <input type="number" min="0" max="{{ $lessons }}"
                           wire:model.live.debounce.400ms="records.{{ $sid }}.ausencia_justificada"
                           wire:keydown.enter="saveField({{ $sid }})"
                           class="att-input {{ $this->getFieldClass($sid, 'ausencia_justificada') }}">
                </td>

                {{-- Tardía Injustificada --}}
                <td class="py-1.5 px-2 text-center">
                    <input type="number" min="0"
                           wire:model.live.debounce.400ms="records.{{ $sid }}.tardia_injustificada"
                           wire:keydown.enter="saveField({{ $sid }})"
                           class="att-input {{ $this->getFieldClass($sid, 'tardia_injustificada') }}"
                           title="Acumuladas: {{ $netTardias }} netas. Cada 3 = 1 ausencia.">
                </td>

                {{-- Tardía Justificada --}}
                <td class="py-1.5 px-2 text-center">
                    <input type="number" min="0"
                           wire:model.live.debounce.400ms="records.{{ $sid }}.tardia_justificada"
                           wire:keydown.enter="saveField({{ $sid }})"
                           class="att-input {{ $this->getFieldClass($sid, 'tardia_justificada') }}"
                           title="Contrarresta tardías injustificadas (1:1)">
                </td>

                {{-- Escape --}}
                <td class="py-1.5 px-2 text-center">
                    <input type="number" min="0" max="{{ $lessons }}"
                           wire:model.live.debounce.400ms="records.{{ $sid }}.escape"
                           wire:keydown.enter="saveField({{ $sid }})"
                           class="att-input {{ $this->getFieldClass($sid, 'escape') }}">
                </td>

                {{-- Presente (calculado en tiempo real) --}}
                <td class="py-1.5 px-2 text-center">
                    <span class="inline-block w-10 h-8 leading-8 rounded-lg text-sm font-black {{ $presClass }}">
                        {{ $presente }}
                    </span>
                </td>

                {{-- Comentarios --}}
                <td class="py-1.5 px-3 min-w-[140px]">
                    <input type="text"
                           wire:model.live.debounce.400ms="records.{{ $sid }}.comments"
                           wire:keydown.enter="saveField({{ $sid }})"
                           class="att-input comments-input {{ $this->getFieldClass($sid, 'comments') }}"
                           placeholder="Observación...">
                </td>

            </tr>
            @endforeach
        </tbody>
    </table>
</div>

{{-- ══════════════ SAVE ALL BUTTON ══════════════ --}}
<div class="flex items-center justify-between mt-4 gap-4">
    <p class="text-xs text-gray-400">
        Presiona <kbd class="bg-gray-100 border border-gray-300 rounded px-1.5 py-0.5 text-gray-600 font-mono text-xs">Enter</kbd>
        en cualquier celda para guardar esa fila individualmente.
    </p>

    <button wire:click="saveAll"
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
            Guardar Todo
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
