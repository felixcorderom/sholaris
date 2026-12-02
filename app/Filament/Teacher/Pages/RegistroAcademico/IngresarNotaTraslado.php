<?php

namespace App\Filament\Teacher\Pages\RegistroAcademico;

use Filament\Pages\Page;

class IngresarNotaTraslado extends Page
{
    protected static bool $shouldRegisterNavigation = false;

    protected static string $view = 'filament.pages.coming-soon';

    protected static ?string $navigationGroup = 'Registro Académico';

    protected static ?string $navigationIcon = 'heroicon-o-arrows-right-left';

    protected static ?string $navigationLabel = 'Ingresar Nota por Traslado o Ajustar Nota Final';

    protected static ?string $title = 'Ingresar Nota por Traslado o Ajustar Nota Final';

    protected static ?int $navigationSort = 90;
}
