<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SemesterResource\Pages;
use App\Models\AcademicYear;
use App\Models\Semester;
use App\Support\CurrentSchool;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Unique;

class SemesterResource extends Resource
{
    protected static ?string $model = Semester::class;

    protected static ?string $modelLabel = 'Semestre';

    protected static ?string $pluralModelLabel = 'Semestres';

    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';

    protected static ?string $navigationGroup = 'Configuración';

    protected static ?int $navigationSort = 10;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Información del Semestre')
                    ->icon('heroicon-o-calendar-days')
                    ->schema([
                        Forms\Components\Select::make('academic_year_id')
                            ->label('Curso Lectivo')
                            ->options(fn () => AcademicYear::where('school_id', app(CurrentSchool::class)->id())
                                ->orderByDesc('start_date')
                                ->pluck('name', 'id'))
                            ->required()
                            ->searchable()
                            ->columnSpanFull(),
                        Forms\Components\TextInput::make('name')
                            ->label('Nombre')
                            ->placeholder('Ej: I Semestre 2025')
                            ->required()
                            ->maxLength(100)
                            ->unique(
                                ignoreRecord: true,
                                modifyRuleUsing: fn (Unique $rule, Get $get, ?Semester $record) => $rule
                                    ->where('school_id', $record?->school_id ?? app(CurrentSchool::class)->id())
                                    ->where('academic_year_id', $get('academic_year_id')),
                            )
                            ->validationMessages(['unique' => 'Ya existe un semestre con este nombre en el curso lectivo seleccionado.']),
                        Forms\Components\DatePicker::make('start_date')
                            ->label('Fecha de Inicio')
                            ->required()
                            ->native(false)
                            ->displayFormat('d/m/Y'),
                        Forms\Components\DatePicker::make('end_date')
                            ->label('Fecha de Finalización')
                            ->required()
                            ->native(false)
                            ->displayFormat('d/m/Y')
                            ->after('start_date'),
                        Forms\Components\Toggle::make('is_active')
                            ->label('Activo')
                            ->helperText('Solo puede haber un semestre activo a la vez')
                            ->inline(false),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['school', 'academicYear']))
            ->columns([
                Tables\Columns\TextColumn::make('academicYear.name')
                    ->label('Curso Lectivo')
                    ->sortable(),
                Tables\Columns\TextColumn::make('name')
                    ->label('Nombre')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('start_date')
                    ->label('Inicio')
                    ->date('d/m/Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('end_date')
                    ->label('Finalización')
                    ->date('d/m/Y')
                    ->sortable(),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Activo')
                    ->boolean(),
                Tables\Columns\TextColumn::make('school.name')
                    ->label('Centro')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('start_date', 'desc')
            ->groups([Tables\Grouping\Group::make('academicYear.name')->label('Año lectivo')])
            ->defaultGroup('academicYear.name')
            ->filters([])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('activate')
                    ->label('Activar')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (Semester $record) => ! $record->is_active)
                    ->action(function (Semester $record) {
                        Semester::where('school_id', $record->school_id)->update(['is_active' => false]);
                        $record->update(['is_active' => true]);
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSemesters::route('/'),
            'create' => Pages\CreateSemester::route('/create'),
            'edit' => Pages\EditSemester::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        if ($schoolId = app(CurrentSchool::class)->id()) {
            $query->where('school_id', $schoolId);
        }

        return $query;
    }
}
