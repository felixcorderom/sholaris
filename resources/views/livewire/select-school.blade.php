<div class="sch-school-context">
    <x-filament::icon icon="heroicon-o-building-office-2" />
    <div>
        @if ($schools->count() > 1 || ($schools->isNotEmpty() && ! $schools->has($activeId)))
            <label for="sch-school-{{ $panel }}">Centro activo</label>
            <select id="sch-school-{{ $panel }}" wire:change="switchSchool($event.target.value)" wire:loading.attr="disabled">
                @unless ($schools->has($activeId))
                    <option value="" disabled selected>Seleccionar centro</option>
                @endunless
                @foreach ($schools as $id => $name)
                    <option value="{{ $id }}" @selected($id === $activeId)>{{ $name }}</option>
                @endforeach
            </select>
        @else
            <span class="sch-school-caption">Centro activo</span>
            <span class="sch-school-name" title="{{ $schools->get($activeId) }}">{{ $schools->get($activeId) ?? 'Sin centro asignado' }}</span>
        @endif
    </div>
</div>
