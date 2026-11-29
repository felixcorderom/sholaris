<?php

namespace App\Filament\Resources\AcademicYearResource\RelationManagers;

use App\Models\AcademicYear;
use App\Models\Semester;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Unique;

class SemestersRelationManager extends RelationManager
{
    protected static string $relationship = 'semesters';

    protected static ?string $title = 'Semestres';

    protected static ?string $modelLabel = 'Semestre';

    protected static ?string $pluralModelLabel = 'Semestres';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->label('Nombre')
                    ->placeholder('Ej: I Semestre 2026')
                    ->required()
                    ->maxLength(100)
                    ->unique(
                        ignoreRecord: true,
                        modifyRuleUsing: fn (Unique $rule) => $rule
                            ->where('school_id', $this->getOwnerRecord()->school_id)
                            ->where('academic_year_id', $this->getOwnerRecord()->getKey()),
                    )
                    ->validationMessages(['unique' => 'Ya existe un semestre con este nombre en este curso lectivo.']),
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
            ])->columns(2);
    }

    protected function configureCreateAction(Tables\Actions\CreateAction $action): void
    {
        parent::configureCreateAction($action);

        $action->mutateFormDataUsing(function (array $data): array {
            $data['school_id'] = $this->getOwnerRecord()->school_id;

            if (! empty($data['is_active'])) {
                Semester::where('school_id', $data['school_id'])->update(['is_active' => false]);
            }

            return $data;
        });
    }

    protected function configureEditAction(Tables\Actions\EditAction $action): void
    {
        parent::configureEditAction($action);

        $action->mutateFormDataUsing(function (array $data, Semester $record): array {
            if (! empty($data['is_active']) && ! $record->is_active) {
                Semester::where('school_id', $this->getOwnerRecord()->school_id)
                    ->whereKeyNot($record->getKey())
                    ->update(['is_active' => false]);
            }

            return $data;
        });
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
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
            ])
            ->defaultSort('start_date')
            ->headerActions([
                Tables\Actions\Action::make('generateTwoSemesters')
                    ->label('Generar I y II Semestre')
                    ->icon('heroicon-o-sparkles')
                    ->color('gray')
                    ->visible(fn () => $this->getOwnerRecord()->semesters()->count() === 0)
                    ->action(function () {
                        /** @var AcademicYear $academicYear */
                        $academicYear = $this->getOwnerRecord();

                        $start = $academicYear->start_date->copy();
                        $end = $academicYear->end_date->copy();
                        $midpoint = $start->copy()->addDays((int) $start->diffInDays($end) / 2);

                        $academicYear->semesters()->create([
                            'school_id' => $academicYear->school_id,
                            'name' => 'I Semestre '.$academicYear->name,
                            'start_date' => $start,
                            'end_date' => $midpoint,
                            'is_active' => false,
                        ]);

                        $academicYear->semesters()->create([
                            'school_id' => $academicYear->school_id,
                            'name' => 'II Semestre '.$academicYear->name,
                            'start_date' => $midpoint->copy()->addDay(),
                            'end_date' => $end,
                            'is_active' => false,
                        ]);
                    }),
                Tables\Actions\CreateAction::make()
                    ->label('Agregar Semestre'),
            ])
            ->actions([
                Tables\Actions\EditAction::make()->label('Editar'),
                Tables\Actions\DeleteAction::make()->label('Eliminar'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()->label('Eliminar seleccionados'),
                ]),
            ]);
    }
}
