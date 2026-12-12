<?php

namespace App\Filament\Teacher\Resources;

use App\Filament\Teacher\Resources\GradeResource\Pages;
use App\Models\EvaluationRubric;
use App\Models\Grade;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Support\CurrentSchool;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class GradeResource extends Resource
{
    protected static ?string $model = Grade::class;

    protected static ?string $modelLabel = 'Calificación';

    protected static ?string $pluralModelLabel = 'Calificaciones';

    protected static ?string $navigationIcon = 'heroicon-o-list-bullet';

    protected static ?string $navigationLabel = 'Mis calificaciones';

    protected static ?string $navigationGroup = 'Calificaciones';

    protected static ?int $navigationSort = 10;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Información de la Calificación')
                    ->icon('heroicon-o-clipboard-document-check')
                    ->columns(2)
                    ->schema([

                        // 1. Materia — determina sección, estudiantes y rubros disponibles
                        Forms\Components\Select::make('subject_id')
                            // Checked on create (CreateGrade); they define which grade this is.
                            ->disabledOn('edit')
                            ->label('Materia')
                            ->options(function () {
                                return Subject::where('teacher_id', Auth::id())
                                    ->where('school_id', app(CurrentSchool::class)->id())
                                    ->with('course')
                                    ->get()
                                    ->mapWithKeys(fn ($s) => [
                                        $s->id => $s->name.($s->course ? ' — '.$s->course->name : ''),
                                    ]);
                            })
                            ->live()
                            ->afterStateUpdated(function (callable $set) {
                                $set('student_id', null);
                                $set('rubric_id', null);
                            })
                            ->searchable()
                            ->preload()
                            ->required(),

                        // 2. Semestre — filtra los rubros disponibles
                        Forms\Components\Select::make('semester_id')
                            ->disabledOn('edit')
                            ->label('Semestre')
                            ->options(fn () => Semester::where('school_id', app(CurrentSchool::class)->id())
                                ->orderByDesc('start_date')
                                ->pluck('name', 'id'))
                            ->default(fn () => Semester::where('school_id', app(CurrentSchool::class)->id())
                                ->where('is_active', true)
                                ->value('id'))
                            ->live()
                            ->afterStateUpdated(fn (callable $set) => $set('rubric_id', null))
                            ->required(),

                        // 3. Estudiante — solo los de la sección de la materia seleccionada
                        Forms\Components\Select::make('student_id')
                            ->disabledOn('edit')
                            ->label('Estudiante')
                            ->options(function (Get $get) {
                                $subjectId = $get('subject_id');
                                if (! $subjectId) {
                                    return [];
                                }

                                $courseId = Subject::find($subjectId)?->course_id;
                                if (! $courseId) {
                                    return [];
                                }

                                return Student::where('course_id', $courseId)
                                    ->where('school_id', app(CurrentSchool::class)->id())
                                    ->orderBy('last_name')
                                    ->get()
                                    ->mapWithKeys(fn ($s) => [$s->id => $s->last_name.', '.$s->first_name]);
                            })
                            ->searchable()
                            ->required()
                            ->helperText(fn (Get $get) => $get('subject_id')
                                ? null
                                : 'Selecciona una materia primero'),

                        // 4. Rubro — filtrado por sección y semestre
                        Forms\Components\Select::make('rubric_id')
                            ->disabledOn('edit')
                            ->label('Rubro de Evaluación')
                            ->options(function (Get $get) {
                                $subjectId = $get('subject_id');
                                $semesterId = $get('semester_id');
                                if (! $subjectId || ! $semesterId) {
                                    return [];
                                }

                                $courseId = Subject::find($subjectId)?->course_id;
                                if (! $courseId) {
                                    return [];
                                }

                                return EvaluationRubric::where('course_id', $courseId)
                                    ->where('semester_id', $semesterId)
                                    ->where('subject_id', $subjectId)
                                    ->where('is_active', true)
                                    ->whereNotIn('name', EvaluationRubric::CALCULATED_NAMES)
                                    ->orderBy('sort_order')
                                    ->get()
                                    ->mapWithKeys(fn ($r) => [
                                        $r->id => $r->name.' ('.number_format($r->percentage, 0).'%)',
                                    ]);
                            })
                            ->required()
                            ->in(fn (Forms\Components\Select $component): array => array_keys($component->getOptions()))
                            ->validationMessages(['in' => 'Elige un componente de la lista. Tareas, Pruebas y Proyectos se califican desde su registro.'])
                            ->helperText(fn (Get $get) => (! $get('subject_id') || ! $get('semester_id'))
                                ? 'Selecciona materia y semestre primero'
                                : 'Tareas, Pruebas y Proyectos se calculan desde su registro y no se ingresan aquí.'),

                        // 5. Nota
                        Forms\Components\TextInput::make('grade')
                            ->label('Nota')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100)
                            ->required()
                            ->helperText('Rango: 0 a 100'),

                        // 6. Observaciones
                        Forms\Components\Textarea::make('comments')
                            ->label('Observaciones')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['student', 'subject', 'rubric', 'semester']))
            ->checkIfRecordIsSelectableUsing(fn (Grade $record): bool => static::canChangeByHand($record))
            ->columns([
                Tables\Columns\TextColumn::make('subject.name')
                    ->label('Materia')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('student.last_name')
                    ->label('Estudiante')
                    ->formatStateUsing(fn ($record) => $record->student->last_name.', '.$record->student->first_name)
                    ->searchable(),
                Tables\Columns\TextColumn::make('rubric.name')
                    ->label('Rubro')
                    ->badge()
                    ->color('info')
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('semester.name')
                    ->label('Semestre')
                    ->badge()
                    ->color('primary')
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('grade')
                    ->label('Nota')
                    ->badge()
                    ->color(fn (Grade $record): string => $record->isPassing() ? 'success' : 'danger')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('subject_id')
                    ->label('Materia')
                    ->options(fn () => Subject::where('teacher_id', Auth::id())->pluck('name', 'id')),
                Tables\Filters\SelectFilter::make('semester_id')
                    ->label('Semestre')
                    ->options(fn () => Semester::where('school_id', app(CurrentSchool::class)->id())
                        ->orderByDesc('start_date')
                        ->pluck('name', 'id')),
                Tables\Filters\SelectFilter::make('rubric_id')
                    ->label('Rubro')
                    ->options(fn () => EvaluationRubric::whereIn(
                        'course_id',
                        Subject::where('teacher_id', Auth::id())->pluck('course_id')
                    )->pluck('name', 'id')),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->visible(fn (Grade $record): bool => static::canChangeByHand($record)),
                Tables\Actions\DeleteAction::make()
                    ->visible(fn (Grade $record): bool => static::canChangeByHand($record)),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->using(fn ($records) => $records->filter(fn (Grade $record): bool => static::canChangeByHand($record))->each->delete()),
                ]),
            ]);
    }

    /**
     * A grade can be edited here unless its component is archived or is
     * calculated from the Registro de Tareas / Pruebas / Proyectos: editing
     * those by hand would be overwritten (or deleted) at the next recalculation.
     */
    public static function canChangeByHand(Grade $record): bool
    {
        $rubric = $record->rubric;

        return ! $rubric || ($rubric->is_active && ! $rubric->isCalculated());
    }

    public static function getEloquentQuery(): Builder
    {
        $teacher = Auth::user();

        return parent::getEloquentQuery()
            ->where('teacher_id', $teacher->id)
            ->where('school_id', app(CurrentSchool::class)->id());
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListGrades::route('/'),
            'create' => Pages\CreateGrade::route('/create'),
            'edit' => Pages\EditGrade::route('/{record}/edit'),
        ];
    }
}
