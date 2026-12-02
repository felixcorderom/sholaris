<?php

namespace App\Filament\Teacher\Pages\RegistroAcademico;

use Filament\Pages\Page;

class AmpliacionConducta extends Page
{
    protected static bool $shouldRegisterNavigation = false;

    protected static string $view = 'filament.pages.coming-soon';

    protected static ?string $navigationGroup = 'Registro Académico';

    protected static ?string $navigationIcon = 'heroicon-o-shield-exclamation';

    protected static ?string $navigationLabel = 'Ampliación Conducta (Acción Correctiva) (Guías)';

    protected static ?string $title = 'Ampliación Conducta (Acción Correctiva) (Guías)';

    protected static ?int $navigationSort = 110;
}
