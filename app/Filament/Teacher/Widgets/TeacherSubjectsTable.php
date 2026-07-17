<?php

namespace App\Filament\Teacher\Widgets;

use App\Models\Subject;
use App\Support\CurrentSchool;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Support\Facades\Auth;

class TeacherSubjectsTable extends BaseWidget
{
    protected static ?string $heading = 'Mis Materias';

    protected static ?int $sort = 2;

    public function table(Table $table): Table
    {
        $teacherId = Auth::id();

        return $table
            ->query(fn () => Subject::query()
                ->where('teacher_id', $teacherId)
                ->where('school_id', app(CurrentSchool::class)->id())
                ->with('course')
                ->withCount('grades')
            )
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Materia')
                    ->searchable(),
                Tables\Columns\TextColumn::make('course.name')
                    ->label('Grupo')
                    ->placeholder('Sin sección'),
                Tables\Columns\TextColumn::make('lessons')
                    ->label('Lecciones')
                    ->icon('heroicon-m-clock')
                    ->suffix(' lecc.'),
                Tables\Columns\TextColumn::make('grades_count')
                    ->label('Calificaciones')
                    ->icon('heroicon-m-clipboard-document-check'),
            ])
            ->paginated(false);
    }
}
