<?php

namespace App\Filament\Teacher\Pages\RegistroAcademico;

class RegistroPruebas extends RegistroEvaluaciones
{
    protected static string $view = 'filament.teacher.pages.registro-academico.registro-pruebas';

    protected static ?string $navigationGroup = 'Registro Académico';

    protected static ?string $navigationIcon = 'heroicon-o-pencil-square';

    protected static ?string $navigationLabel = 'Registro Pruebas';

    protected static ?string $title = 'Registro de Pruebas (Exámenes)';

    protected static ?int $navigationSort = 50;

    protected const RUBRIC_NAME = 'Pruebas';

    protected const SAVED_TITLE = 'Prueba guardada correctamente';

    protected const DELETED_TITLE = 'Prueba eliminada';

    protected const EXPORT_FILENAME = 'registro-pruebas.xlsx';
}
