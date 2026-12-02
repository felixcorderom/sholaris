<x-filament-panels::page>
    <div class="rounded-xl border border-sky-200 bg-sky-50 p-4 text-sm text-sky-900 dark:border-sky-500/20 dark:bg-sky-500/10 dark:text-sky-200">
        <p class="mb-2 flex items-center gap-2 font-semibold">
            <x-filament::icon icon="heroicon-o-information-circle" class="h-5 w-5" />
            Nota:
        </p>
        <ul class="list-disc space-y-1 pl-6">
            <li><strong>Seleccionar una sección:</strong> los componentes de calificación guardados se cargarán automáticamente para editar.</li>
            <li><strong>Seleccionar múltiples secciones:</strong> usa los checkboxes para seleccionar varias secciones. Los componentes que ingreses se aplicarán a todas las secciones seleccionadas al guardar.</li>
            <li>Configura los componentes de calificación <strong>al inicio del curso lectivo</strong>. Modificar los porcentajes después de haber registrado evaluaciones puede causar inconsistencias en las calificaciones ya calculadas.</li>
        </ul>
    </div>

    <form wire:submit="save" class="mt-6">
        {{ $this->form }}

        <div class="mt-6">
            <x-filament::button type="submit" icon="heroicon-o-check">
                Guardar componentes
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
