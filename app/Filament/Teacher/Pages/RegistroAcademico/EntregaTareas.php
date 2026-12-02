<?php

namespace App\Filament\Teacher\Pages\RegistroAcademico;

use Filament\Pages\Page;

class EntregaTareas extends Page
{
    protected static bool $shouldRegisterNavigation = false;

    protected static string $view = 'filament.pages.coming-soon';

    protected static ?string $navigationGroup = 'Registro Académico';

    protected static ?string $navigationIcon = 'heroicon-o-inbox-arrow-down';

    protected static ?string $navigationLabel = 'Entrega de Tareas';

    protected static ?string $title = 'Entrega de Tareas';

    protected static ?int $navigationSort = 120;
}
