<x-filament-panels::page>

{{-- ══════════════ FILTERS ══════════════ --}}
<div class="bg-white rounded-xl border border-gray-200 shadow-sm p-4 mb-4">
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">

        <div class="md:col-span-2">
            <label class="block text-xs font-bold text-gray-600 mb-1 uppercase tracking-wide">Materia / Sección</label>
            <select wire:model.live="subjectId"
                    class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-400 bg-gray-50">
                <option value="">Seleccione</option>
                @foreach ($subjectOptions as $id => $label)
                    <option value="{{ $id }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-xs font-bold text-gray-600 mb-1 uppercase tracking-wide">Semestre</label>
            <select wire:model.live="semesterId"
                    class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-400 bg-gray-50">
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
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-12 text-center text-gray-400">
        <p class="font-semibold text-base">Selecciona una materia y un semestre para ver el reporte.</p>
    </div>

@elseif (empty($rows))
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-12 text-center text-gray-400">
        <p class="font-semibold text-base">No hay registros de asistencia para esta materia y semestre.</p>
    </div>

@else
<div class="flex items-center justify-between mb-3">
    <p class="text-sm text-gray-500">
        Sección <span class="font-semibold text-gray-700">{{ $courseName }}</span> —
        {{ count($rows) }} estudiante(s)
    </p>

    <button wire:click="downloadPdf"
            wire:loading.attr="disabled"
            wire:target="downloadPdf"
            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl font-bold text-sm text-white"
            style="background:linear-gradient(135deg,#16a34a 0%,#22c55e 100%);box-shadow:0 4px 14px rgba(34,197,94,.35);">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3"/>
        </svg>
        Generar PDF
    </button>
</div>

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
                <th class="py-3 px-2 text-center text-xs font-bold uppercase tracking-wider"  style="color:rgba(255,255,255,.7);">Lecciones</th>
                <th class="py-3 px-2 text-center text-xs font-bold uppercase tracking-wider"  style="color:rgba(255,255,255,.7);">Presente</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @foreach ($rows as $i => $row)
            <tr style="{{ $loop->odd ? 'background:#ffffff' : 'background:#f8fafc' }}">
                <td class="py-2 px-3 text-gray-400 text-xs font-semibold">{{ $i + 1 }}</td>
                <td class="py-2 px-3 font-semibold text-gray-800 whitespace-nowrap">{{ $row['name'] }}</td>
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
