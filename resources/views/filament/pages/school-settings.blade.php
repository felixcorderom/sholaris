<x-filament-panels::page>
    <form wire:submit="save">
        {{ $this->form }}

        <x-filament::section class="mt-6" heading="Vista previa del membrete" icon="heroicon-o-document-text">
            <div class="border-l-4 border-primary-700 pl-4">
                <p class="text-lg font-semibold">{{ $data['name'] ?? app(\App\Support\CurrentSchool::class)->school()?->name ?? 'Centro educativo' }}</p>
                @if (! empty($data['regional_direction']))
                    <p class="text-sm text-gray-700">{{ $data['regional_direction'] }}</p>
                @endif
                @if (! empty($data['phone']) || ! empty($data['email']))
                    <p class="mt-2 text-sm text-gray-700">{{ implode(' · ', array_filter([$data['phone'] ?? null, $data['email'] ?? null])) }}</p>
                @endif
            </div>
            <p class="mt-3 text-sm text-gray-700">Guarda los cambios para actualizar el membrete de los reportes.</p>
        </x-filament::section>

        <div class="mt-6">
            <x-filament::button type="submit" icon="heroicon-o-check">
                Guardar cambios
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
