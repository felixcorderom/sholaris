<x-filament-panels::page>
    <form wire:submit="save">
        {{ $this->form }}

        <div class="mt-6">
            <x-filament::button type="submit" icon="heroicon-o-building-office-2">
                Confirmar centro
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
