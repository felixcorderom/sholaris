<x-filament-panels::page>

{{-- ══════════════ FILTERS ══════════════ --}}
<div class="bg-white rounded-xl border border-gray-200 shadow-sm p-4 mb-4">
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">

        <div class="md:col-span-2">
            <label for="attendance-report-subjectId" class="sch-filter-label">Materia / Sección</label>
            <select id="attendance-report-subjectId" wire:model.live="subjectId"
                    class="sch-standalone-filter">
                <option value="">Seleccione</option>
                @foreach ($subjectOptions as $id => $label)
                    <option value="{{ $id }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="attendance-report-semesterId" class="sch-filter-label">Semestre</label>
            <select id="attendance-report-semesterId" wire:model.live="semesterId"
                    class="sch-standalone-filter">
                <option value="">Seleccione</option>
                @foreach ($semesterOptions as $id => $label)
                    <option value="{{ $id }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
    </div>
</div>

{{-- ══════════════ EMPTY STATES ══════════════ --}}
@if (! $subjectId || ! $semesterId)
    <div class="sch-empty">
        <x-filament::icon icon="heroicon-o-calendar-days" />
        <p class="font-semibold text-base">Selecciona una materia y un semestre para ver el reporte.</p>
    </div>

@elseif (empty($rows))
    <div class="sch-empty">
        <x-filament::icon icon="heroicon-o-clipboard-document-list" />
        <p class="font-semibold text-base">No hay registros de asistencia para esta materia y semestre.</p>
    </div>

@else
<div class="sch-save-bar mb-3">
    <p class="text-sm text-gray-500">
        <strong>{{ $courseName }}</strong><br>
        {{ $semesterOptions[$semesterId] ?? ''}}, {{ count($rows) }} estudiantes
    </p>

    <x-filament::button wire:click="downloadPdf" wire:target="downloadPdf" icon="heroicon-o-arrow-down-tray">
        Descargar PDF
    </x-filament::button>
</div>

<div class="sch-sheet bg-white rounded-xl border border-gray-200">
    <table class="w-full text-sm" aria-label="Resumen de asistencia">
        <thead>
            <tr>
                <th scope="col" class="py-3 px-3 text-left   text-xs font-bold uppercase tracking-widest">#</th>
                <th scope="col" class="sch-row-name py-3 px-3 text-left   text-xs font-bold uppercase tracking-widest">Estudiante</th>
                <th scope="col" class="py-3 px-2 text-center text-xs font-bold uppercase tracking-wider" >Aus.<br>Injust.</th>
                <th scope="col" class="py-3 px-2 text-center text-xs font-bold uppercase tracking-wider" >Aus.<br>Just.</th>
                <th scope="col" class="py-3 px-2 text-center text-xs font-bold uppercase tracking-wider" >Tard.<br>Injust.</th>
                <th scope="col" class="py-3 px-2 text-center text-xs font-bold uppercase tracking-wider" >Tard.<br>Just.</th>
                <th scope="col" class="py-3 px-2 text-center text-xs font-bold uppercase tracking-wider" >Escape</th>
                <th scope="col" class="py-3 px-2 text-center text-xs font-bold uppercase tracking-wider" >Lecciones</th>
                <th scope="col" class="py-3 px-2 text-center text-xs font-bold uppercase tracking-wider" >Presente</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @foreach ($rows as $i => $row)
            <tr>
                <td class="py-2 px-3 text-gray-400 text-xs font-semibold">{{ $i + 1 }}</td>
                <th scope="row" class="sch-row-name py-2 px-3 font-semibold text-gray-800">{{ $row['name'] }}</th>
                <td class="py-2 px-2 text-center">{{ $row['ausencia_injustificada'] }}</td>
                <td class="py-2 px-2 text-center">{{ $row['ausencia_justificada'] }}</td>
                <td class="py-2 px-2 text-center">
                    {{ $row['tardia_injustificada'] }}
                    @if ($row['ausencias_generadas'] > 0)
                        <span title="{{ $row['ausencias_generadas'] }} ausencia(s) generada(s) por tardías" class="ml-1 text-orange-500 text-xs font-bold">⚠ +{{ $row['ausencias_generadas'] }}</span>
                    @endif
                </td>
                <td class="py-2 px-2 text-center">{{ $row['tardia_justificada'] }}</td>
                <td class="py-2 px-2 text-center">{{ $row['escape'] }}</td>
                <td class="py-2 px-2 text-center">{{ $row['lecciones'] }}</td>
                <td class="py-2 px-2 text-center font-black">{{ $row['presente'] }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endif

</x-filament-panels::page>
