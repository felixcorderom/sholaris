<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CourseResource\Pages;
use App\Filament\Resources\CourseResource\RelationManagers\StudentsRelationManager;
use App\Filament\Resources\CourseResource\RelationManagers\SubjectsRelationManager;
use App\Models\Course;
use App\Models\User;
use App\Support\CurrentSchool;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class CourseResource extends Resource
{
    protected static ?string $model = Course::class;

    protected static ?string $modelLabel = 'Sección';

    protected static ?string $pluralModelLabel = 'Secciones';

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-group';

    protected static ?string $navigationGroup = 'Gestión académica';

    protected static ?int $navigationSort = 30;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Información de la Sección')
                    ->icon('heroicon-o-academic-cap')
                    ->schema([
                        Forms\Components\Select::make('grade')
                            ->label('Nivel')
                            ->options([
                                'Primero' => 'Primero',
                                'Segundo' => 'Segundo',
                                'Tercero' => 'Tercero',
                                'Cuarto' => 'Cuarto',
                                'Quinto' => 'Quinto',
                                'Sexto' => 'Sexto',
                                'Sétimo' => 'Sétimo',
                                'Octavo' => 'Octavo',
                                'Noveno' => 'Noveno',
                                'Décimo' => 'Décimo',
                                'Undécimo' => 'Undécimo',
                                'Duodécimo' => 'Duodécimo',
                            ])
                            ->required()
                            ->searchable(),
                        Forms\Components\Select::make('number')
                            ->label('Número')
                            ->options([
                                1 => '1',
                                2 => '2',
                                3 => '3',
                                4 => '4',
                                5 => '5',
                                6 => '6',
                                7 => '7',
                                8 => '8',
                                9 => '9',
                                10 => '10',
                            ])
                            ->required()
                            ->searchable(),
                        Forms\Components\Select::make('advisor_id')
                            ->label('Profesor Guía')
                            ->options(fn () => User::role('teacher')
                                ->where(fn ($query) => $query
                                    ->where('school_id', app(CurrentSchool::class)->id())
                                    ->orWhereHas('schools', fn ($schools) => $schools->whereKey(app(CurrentSchool::class)->id())))
                                ->orderBy('name')
                                ->pluck('name', 'id'))
                            ->searchable()
                            ->preload()
                            ->nullable()
                            ->helperText('Profesor principal de esta sección'),
                        Forms\Components\Textarea::make('description')
                            ->label('Descripción')
                            ->placeholder('Ej: Sección matutina, Sección vespertina...')
                            ->rows(3)
                            ->columnSpanFull(),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['advisor']))
            ->columns([
                Tables\Columns\TextColumn::make('grade')
                    ->label('Nivel')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('number')
                    ->label('Número')
                    ->sortable(),
                Tables\Columns\TextColumn::make('name')
                    ->label('Sección')
                    ->searchable()
                    ->sortable()
                    ->badge()
                    ->color('primary'),
                Tables\Columns\TextColumn::make('advisor.name')
                    ->label('Profesor Guía')
                    ->searchable()
                    ->placeholder('Sin asignar'),
                Tables\Columns\TextColumn::make('students_count')
                    ->label('Estudiantes')
                    ->counts('students')
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Creado el')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('grade')
                    ->label('Nivel')
                    ->options([
                        'Primero' => 'Primero',
                        'Segundo' => 'Segundo',
                        'Tercero' => 'Tercero',
                        'Cuarto' => 'Cuarto',
                        'Quinto' => 'Quinto',
                        'Sexto' => 'Sexto',
                        'Sétimo' => 'Sétimo',
                        'Octavo' => 'Octavo',
                        'Noveno' => 'Noveno',
                        'Décimo' => 'Décimo',
                        'Undécimo' => 'Undécimo',
                        'Duodécimo' => 'Duodécimo',
                    ]),
                SelectFilter::make('advisor_id')
                    ->label('Profesor Guía')
                    ->relationship('advisor', 'name')
                    ->searchable(),
                TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            SubjectsRelationManager::class,
            StudentsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCourses::route('/'),
            'create' => Pages\CreateCourse::route('/create'),
            'edit' => Pages\EditCourse::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);

        if ($schoolId = app(CurrentSchool::class)->id()) {
            $query->where('school_id', $schoolId);
        }

        return $query;
    }
}
