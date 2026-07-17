<?php

namespace App\Filament\Widgets;

use App\Models\AttendanceRecord;
use App\Support\CurrentSchool;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class RecentAttendanceTable extends BaseWidget
{
    protected static ?string $heading = 'Asistencia Reciente';

    protected static ?int $sort = 3;

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => AttendanceRecord::query()
                ->with(['student', 'course'])
                ->when(
                    app(CurrentSchool::class)->id(),
                    fn ($q, $schoolId) => $q->where('school_id', $schoolId)
                )
                ->latest('date')
                ->take(10)
            )
            ->columns([
                Tables\Columns\TextColumn::make('date')
                    ->label('Fecha')
                    ->date('d/m/Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('student.first_name')
                    ->label('Nombre')
                    ->searchable(),
                Tables\Columns\TextColumn::make('student.last_name')
                    ->label('Apellido')
                    ->searchable(),
                Tables\Columns\TextColumn::make('course.name')
                    ->label('Sección')
                    ->searchable(),
                Tables\Columns\TextColumn::make('lessons')->label('Lecciones'),
                Tables\Columns\TextColumn::make('ausencia_injustificada')->label('Aus. injust.'),
                Tables\Columns\TextColumn::make('ausencia_justificada')->label('Aus. just.'),
            ])
            ->paginated(false);
    }
}
