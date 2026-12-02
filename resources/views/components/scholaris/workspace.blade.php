@props(['heading', 'school', 'actions'])

<section class="sch-workspace" aria-label="{{ $heading }}">
    <div class="sch-workspace-summary">
        <h2>{{ $heading }}</h2>
        @if (filled($school))
            <p class="sch-workspace-school">
                <x-filament::icon icon="heroicon-o-building-office-2" />
                {{ $school }}
            </p>
        @endif
    </div>

    <nav class="sch-workspace-links" aria-label="Accesos directos">
        <ul>
            @foreach ($actions as [$label, $url, $icon])
                <li>
                    <a class="sch-workspace-link" href="{{ $url }}">
                        <x-filament::icon :icon="$icon" />
                        <span>{{ $label }}</span>
                        <x-filament::icon icon="heroicon-o-chevron-right" />
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>
</section>
