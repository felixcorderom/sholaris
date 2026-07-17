<?php

namespace App\Filament\Widgets;

use App\Models\Student;
use App\Support\CurrentSchool;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class RecentStudentsTable extends BaseWidget
{
    protected static ?string $heading = 'Estudiantes Nuevos';

    protected static ?int $sort = 5;

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Student::query()
                    ->with(['course'])
                    ->when(app(CurrentSchool::class)->id(), fn ($q, $id) => $q->where('school_id', $id))
                    ->latest('created_at')
                    ->limit(10)
            )
            ->columns([
                Tables\Columns\TextColumn::make('first_name')
                    ->label('Nombre')
                    ->searchable(),
                Tables\Columns\TextColumn::make('last_name')
                    ->label('Apellido')
                    ->searchable(),
                Tables\Columns\TextColumn::make('course.name')
                    ->label('Sección')
                    ->searchable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Fecha de Registro')
                    ->date('d/m/Y')
                    ->sortable(),
            ])
            ->paginated(false);
    }
}
