<?php

namespace App\Filament\Teacher\Pages\RegistroAcademico;

class RegistroProyectos extends RegistroEvaluaciones
{
    protected static string $view = 'filament.teacher.pages.registro-academico.registro-proyectos';

    protected static ?string $navigationGroup = 'Registro Académico';

    protected static ?string $navigationIcon = 'heroicon-o-folder';

    protected static ?string $navigationLabel = 'Registro Proyectos';

    protected static ?string $title = 'Registro de Etapas de Proyectos';

    protected static ?int $navigationSort = 70;

    protected const RUBRIC_NAME = 'Proyectos';

    protected const SAVED_TITLE = 'Etapa guardada correctamente';

    protected const DELETED_TITLE = 'Etapa eliminada';

    protected const EXPORT_FILENAME = 'registro-proyectos.xlsx';
}
