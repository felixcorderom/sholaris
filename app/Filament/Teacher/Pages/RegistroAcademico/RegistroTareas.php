<?php

namespace App\Filament\Teacher\Pages\RegistroAcademico;

class RegistroTareas extends RegistroEvaluaciones
{
    protected static string $view = 'filament.teacher.pages.registro-academico.registro-tareas';

    protected static ?string $navigationGroup = 'Registro Académico';

    protected static ?string $navigationIcon = 'heroicon-o-clipboard';

    protected static ?string $navigationLabel = 'Registro Tareas';

    protected static ?string $title = 'Registro de Tareas';

    protected static ?int $navigationSort = 60;

    protected const RUBRIC_NAME = 'Tareas';

    protected const SAVED_TITLE = 'Tarea guardada correctamente';

    protected const DELETED_TITLE = 'Tarea eliminada';

    protected const EXPORT_FILENAME = 'registro-tareas.xlsx';
}
