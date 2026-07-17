<?php

namespace App\Filament\Resources\CourseResource\RelationManagers;

use App\Support\CurrentSchool;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class StudentsRelationManager extends RelationManager
{
    protected static string $relationship = 'students';

    protected static ?string $recordTitleAttribute = 'first_name';

    protected static ?string $modelLabel = 'Estudiante';

    protected static ?string $pluralModelLabel = 'Estudiantes';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('first_name')
                    ->label(__('Nombre(s)'))
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('last_name')
                    ->label(__('Apellidos'))
                    ->required()
                    ->maxLength(255),
                Forms\Components\DatePicker::make('date_of_birth')
                    ->label(__('Fecha de Nacimiento'))
                    ->native(false),
                Forms\Components\TextInput::make('parent_name')
                    ->label(__('Nombre del Tutor'))
                    ->maxLength(255),
                Forms\Components\TextInput::make('parent_contact')
                    ->label(__('Teléfono del Tutor'))
                    ->tel()
                    ->mask('+(999)9999-9999')
                    ->placeholder('+(506)8888-8888')
                    ->maxLength(20),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('first_name')
            ->columns([
                Tables\Columns\TextColumn::make('first_name')
                    ->label(__('Nombre'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('last_name')
                    ->label(__('Apellidos'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('parent_name')
                    ->label(__('Tutor'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('parent_contact')
                    ->label(__('Tel. Tutor'))
                    ->searchable(),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->label('Crear Estudiante')
                    ->mutateFormDataUsing(function (array $data): array {
                        $data['school_id'] = app(CurrentSchool::class)->id();

                        return $data;
                    }),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
}
