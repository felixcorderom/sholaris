<?php

namespace App\Filament\Teacher\Widgets;

use App\Models\Course;
use App\Support\CurrentSchool;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Support\Facades\Auth;

class TeacherCoursesTable extends BaseWidget
{
    protected static ?string $heading = 'Mis Secciones';

    protected static ?int $sort = 3;

    public function table(Table $table): Table
    {
        $teacherId = Auth::id();

        $courseIds = \DB::table('course_user')
            ->where('user_id', $teacherId)
            ->where('role', 'teacher')
            ->pluck('course_id');

        return $table
            ->query(fn () => Course::query()
                ->whereIn('id', $courseIds)
                ->where('school_id', app(CurrentSchool::class)->id())
                ->withCount('students')
            )
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Grupo')
                    ->searchable(),
                Tables\Columns\TextColumn::make('description')
                    ->label('Descripción')
                    ->limit(50),
                Tables\Columns\TextColumn::make('students_count')
                    ->label('Estudiantes')
                    ->icon('heroicon-m-user-group'),
            ])
            ->paginated(false);
    }
}
