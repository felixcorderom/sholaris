<?php

namespace App\Filament\Resources;

use App\Filament\Filters\CreatedAtFilter;
use App\Filament\Resources\SubjectResource\Pages;
use App\Models\Course;
use App\Models\Subject;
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

class SubjectResource extends Resource
{
    protected static ?string $model = Subject::class;

    protected static ?string $modelLabel = 'Materia';

    protected static ?string $pluralModelLabel = 'Materias';

    protected static ?string $navigationIcon = 'heroicon-o-book-open';

    protected static ?string $navigationGroup = 'Gestión académica';

    protected static ?int $navigationSort = 40;

    protected static ?string $navigationLabel = 'Materias';

    public static function form(Form $form): Form
    {
        $schoolId = app(CurrentSchool::class)->id();

        return $form
            ->schema([
                Forms\Components\Section::make('Asignación de Materia')
                    ->description('Vincula una materia a una sección y asigna al docente responsable.')
                    ->icon('heroicon-o-book-open')
                    ->columns(2)
                    ->schema([

                        Forms\Components\TextInput::make('name')
                            ->label('Nombre de la Materia')
                            ->placeholder('Ej: Matemáticas, Español, Ciencias')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),

                        Forms\Components\TextInput::make('lessons')
                            ->label('Lecciones Semanales')
                            ->helperText('Cantidad de lecciones que el currículo asigna a esta materia por semana')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(60)
                            ->default(0)
                            ->required()
                            ->columnSpanFull(),

                        Forms\Components\Select::make('course_id')
                            ->label('Sección')
                            ->options(fn () => Course::when(
                                app(CurrentSchool::class)->id(),
                                fn ($q, $id) => $q->where('school_id', $id)
                            )
                                ->orderBy('grade')->orderBy('number')
                                ->get()
                                ->mapWithKeys(fn ($c) => [$c->id => $c->name]))
                            ->required()
                            ->live()
                            ->afterStateUpdated(fn (callable $set) => $set('teacher_id', null))
                            ->helperText('La sección a la que pertenece esta materia'),

                        Forms\Components\Select::make('teacher_id')
                            ->label('Docente Asignado')
                            ->options(function () {
                                $schoolId = app(CurrentSchool::class)->id();

                                return User::role('teacher')
                                    ->when($schoolId, function ($q) use ($schoolId) {
                                        $pivotIds = \DB::table('school_user')
                                            ->where('school_id', $schoolId)
                                            ->pluck('user_id');
                                        $q->where('school_id', $schoolId)->orWhereIn('id', $pivotIds);
                                    })
                                    ->orderBy('name')
                                    ->get()
                                    ->mapWithKeys(fn ($u) => [
                                        $u->id => $u->name.($u->specialty ? ' — '.$u->specialty : ''),
                                    ]);
                            })
                            ->nullable()
                            ->placeholder('Sin docente asignado aún')
                            ->helperText('Al asignar un docente, podrá ver esta sección en su portal automáticamente'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['course', 'teacher']))
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Materia')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('course.name')
                    ->label('Sección')
                    ->badge()
                    ->color('primary')
                    ->placeholder('Sin sección')
                    ->sortable(),

                Tables\Columns\TextColumn::make('lessons')
                    ->label('Lecciones')
                    ->suffix(' lecc.')
                    ->sortable(),

                Tables\Columns\TextColumn::make('teacher.name')
                    ->label('Docente')
                    ->sortable()
                    ->searchable()
                    ->placeholder('Sin asignar')
                    ->description(fn ($record) => $record->teacher?->specialty),

                Tables\Columns\IconColumn::make('teacher_id')
                    ->label('Asignado')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('danger'),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Creado el')
                    ->dateTime('d/m/Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('course.name')
            ->filters([
                SelectFilter::make('course_id')
                    ->label('Sección')
                    ->options(fn () => Course::when(
                        app(CurrentSchool::class)->id(),
                        fn ($q, $id) => $q->where('school_id', $id)
                    )
                        ->orderBy('grade')->orderBy('number')
                        ->get()->mapWithKeys(fn ($c) => [$c->id => $c->name]))
                    ->searchable()
                    ->preload(),
                SelectFilter::make('teacher_id')
                    ->label('Docente')
                    ->options(fn () => User::role('teacher')->orderBy('name')->pluck('name', 'id'))
                    ->searchable(),
                Tables\Filters\Filter::make('sin_docente')
                    ->label('Sin docente asignado')
                    ->query(fn ($query) => $query->whereNull('teacher_id')),
                CreatedAtFilter::make(),
                TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make()->label('Editar'),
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
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSubjects::route('/'),
            'create' => Pages\CreateSubject::route('/create'),
            'edit' => Pages\EditSubject::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);

        if ($schoolId = app(CurrentSchool::class)->id()) {
            $query->where('school_id', $schoolId);
        }

        return $query;
    }
}
