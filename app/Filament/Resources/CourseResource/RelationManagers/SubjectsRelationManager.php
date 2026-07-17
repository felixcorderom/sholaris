<?php

namespace App\Filament\Resources\CourseResource\RelationManagers;

use App\Models\User;
use App\Support\CurrentSchool;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class SubjectsRelationManager extends RelationManager
{
    protected static string $relationship = 'subjects';

    protected static ?string $title = 'Materias y Profesores';

    protected static ?string $modelLabel = 'Materia';

    protected static ?string $pluralModelLabel = 'Materias';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->label('Nombre de la Materia')
                    ->placeholder('Ej: Matemáticas, Español, Estudios Sociales')
                    ->required()
                    ->maxLength(255),
                Forms\Components\Select::make('teacher_id')
                    ->label('Profesor Asignado')
                    ->options(
                        User::role('teacher')
                            ->where(fn ($query) => $query
                                ->where('school_id', app(CurrentSchool::class)->id())
                                ->orWhereHas('schools', fn ($schools) => $schools->whereKey(app(CurrentSchool::class)->id())))
                            ->orderBy('name')
                            ->pluck('name', 'id')
                    )
                    ->searchable()
                    ->preload()
                    ->nullable()
                    ->placeholder('Sin asignar'),
            ]);
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['school_id'] = app(CurrentSchool::class)->id();

        return $data;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->modifyQueryUsing(fn ($query) => $query->with('teacher'))
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Materia')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('teacher.name')
                    ->label('Profesor')
                    ->placeholder('Sin asignar')
                    ->searchable(),
                Tables\Columns\TextColumn::make('teacher.specialty')
                    ->label('Especialidad')
                    ->placeholder('—'),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->label('Agregar Materia'),
            ])
            ->actions([
                Tables\Actions\EditAction::make()->label('Editar'),
                Tables\Actions\DeleteAction::make()->label('Eliminar'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()->label('Eliminar seleccionadas'),
                ]),
            ]);
    }
}
