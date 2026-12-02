<main class="sch-login">
    <div class="sch-login-photo">
        <div class="sch-login-photo-text">
            <p>Gestión académica</p>
            <span>Asistencia, evaluaciones y seguimiento escolar.</span>
        </div>
    </div>

    <section class="sch-login-content" aria-labelledby="sch-login-heading">
        <div class="sch-login-form">
            <img class="sch-login-logo" src="{{ \App\Support\BrandAssets::logoUrl() }}" alt="Scholaris" width="2172" height="724">

            <h1 id="sch-login-heading">Inicia sesión</h1>
            <p class="sch-login-intro">Usa la identificación registrada en tu centro educativo.</p>

            <form wire:submit="authenticate">
                @if ($errors->any())
                    <p role="alert" class="sr-only">{{ $errors->first() }}</p>
                @endif
                {{ $this->form }}

                <button type="submit" class="sch-login-submit" wire:loading.attr="disabled" wire:target="authenticate">
                    <span wire:loading.remove wire:target="authenticate">
                        <x-filament::icon icon="heroicon-o-arrow-right-on-rectangle" />
                        Iniciar sesión
                    </span>
                    <span wire:loading wire:target="authenticate" role="status">
                        Verificando…
                    </span>
                </button>
            </form>

            <details class="sch-login-help">
                <summary>¿Problemas para ingresar?</summary>
                <p>Si olvidaste tu contraseña, contacta a la administración de tu centro educativo.</p>
            </details>
        </div>

        <footer class="sch-login-footer">
            Todos los derechos reservados {{ now()->year }} | Power by ConsultingIT
        </footer>
    </section>
</main>
