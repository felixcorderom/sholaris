<?php

namespace App\Filament\Teacher\Resources;

use App\Filament\Teacher\Resources\SemesterResource\Pages;
use App\Models\Semester;
use App\Support\CurrentSchool;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class SemesterResource extends Resource
{
    protected static ?string $model = Semester::class;

    protected static ?string $modelLabel = 'Semestre';

    protected static ?string $pluralModelLabel = 'Semestres';

    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';

    protected static ?int $navigationSort = 20;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Información del Semestre')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Nombre')
                            ->disabled(),
                        Forms\Components\DatePicker::make('start_date')
                            ->label('Fecha de Inicio')
                            ->disabled()
                            ->displayFormat('d/m/Y'),
                        Forms\Components\DatePicker::make('end_date')
                            ->label('Fecha de Finalización')
                            ->disabled()
                            ->displayFormat('d/m/Y'),
                        Forms\Components\Toggle::make('is_active')
                            ->label('Activo')
                            ->disabled(),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Nombre')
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
            ->defaultSort('start_date', 'desc')
            ->actions([
                Tables\Actions\ViewAction::make(),
            ]);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSemesters::route('/'),
            'view' => Pages\ViewSemester::route('/{record}'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        $schoolId = app(CurrentSchool::class)->id();

        return parent::getEloquentQuery()->where('school_id', $schoolId);
    }
}
