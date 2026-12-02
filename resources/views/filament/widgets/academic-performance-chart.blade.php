@php($data = $this->getCachedData())

<x-filament-widgets::widget class="fi-wi-chart">
    <x-filament::section :heading="$this->getHeading()" :description="$this->getDescription()">
        <x-slot name="headerEnd">
            <x-filament::input.wrapper>
                <x-filament::input.select wire:model.live="filter" aria-label="Período del gráfico">
                    @foreach ($this->getFilters() as $id => $label)
                        <option value="{{ $id }}">{{ $label }}</option>
                    @endforeach
                </x-filament::input.select>
            </x-filament::input.wrapper>
        </x-slot>

        <div wire:ignore aria-hidden="true"
            x-load
            x-load-src="{{ \Filament\Support\Facades\FilamentAsset::getAlpineComponentSrc('chart', 'filament/widgets') }}"
            x-data="chart({ cachedData: @js($data), options: @js($this->getOptions()), type: @js($this->getType()) })">
            <canvas x-ref="canvas"></canvas>
            <span x-ref="backgroundColorElement" class="text-green-100"></span>
            <span x-ref="borderColorElement" class="text-green-700"></span>
            <span x-ref="gridColorElement" class="text-gray-200"></span>
            <span x-ref="textColorElement" class="text-gray-600"></span>
        </div>

        <details class="mt-3 text-sm">
            <summary class="cursor-pointer font-semibold text-green-800">Ver promedios por sección</summary>
            <table class="mt-2 w-full" aria-label="Promedios por sección">
                <thead>
                    <tr><th scope="col" class="text-left">Sección</th><th scope="col" class="text-right">Promedio</th></tr>
                </thead>
                <tbody>
                    @forelse ($data['labels'] as $index => $section)
                        @php($average = $data['datasets'][0]['data'][$index])
                        <tr class="border-t border-gray-100">
                            <th scope="row" class="py-1 text-left font-normal">{{ $section }}</th>
                            <td class="py-1 text-right">{{ $average === null ? 'Sin datos' : number_format($average, 1, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="2" class="py-2">Todavía no hay secciones.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </details>
    </x-filament::section>
</x-filament-widgets::widget>
