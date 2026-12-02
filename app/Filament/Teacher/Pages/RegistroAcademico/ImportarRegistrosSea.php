<?php

namespace App\Filament\Teacher\Pages\RegistroAcademico;

use Filament\Pages\Page;

class ImportarRegistrosSea extends Page
{
    protected static bool $shouldRegisterNavigation = false;

    protected static string $view = 'filament.pages.coming-soon';

    protected static ?string $navigationGroup = 'Registro Académico';

    protected static ?string $navigationIcon = 'heroicon-o-arrow-up-tray';

    protected static ?string $navigationLabel = 'Importar Registros Desde Plantilla SEA';

    protected static ?string $title = 'Importar Registros Desde Plantilla SEA';

    protected static ?int $navigationSort = 80;
}
