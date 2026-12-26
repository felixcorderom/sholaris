<?php

namespace App\Filament\Resources;

use App\Filament\Filters\CreatedAtFilter;
use App\Filament\Imports\StudentImporter;
use App\Filament\Resources\StudentResource\Pages;
use App\Models\Student;
use App\Support\CurrentSchool;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Actions\ImportAction;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Collection;

class StudentResource extends Resource
{
    protected static ?string $model = Student::class;

    protected static ?string $modelLabel = 'Estudiante';

    protected static ?string $pluralModelLabel = 'Estudiantes';

    protected static ?string $navigationIcon = 'heroicon-o-user-group';

    protected static ?string $navigationGroup = 'Gestión académica';

    protected static ?int $navigationSort = 10;

    public static function form(Form $form): Form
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
                Forms\Components\Radio::make('is_foreign')
                    ->label('Nacionalidad')
                    ->boolean('Extranjero', 'Costarricense')
                    ->default(false)
                    ->inline()
                    ->live()
                    ->afterStateUpdated(fn (callable $set) => $set('country_of_origin', null)),
                Forms\Components\TextInput::make('country_of_origin')
                    ->label('País de Procedencia')
                    ->placeholder('Ej: Nicaragua')
                    ->visible(fn (Get $get) => (bool) $get('is_foreign'))
                    ->required(fn (Get $get) => (bool) $get('is_foreign'))
                    ->maxLength(100),
                Forms\Components\TextInput::make('id_number')
                    ->label(fn (Get $get) => $get('is_foreign') ? 'DIMEX / Identificación del País de Procedencia' : 'Cédula')
                    ->placeholder(fn (Get $get) => $get('is_foreign') ? 'Ej: 155812345678' : 'Ej: 402860804')
                    ->helperText(fn (Get $get) => $get('is_foreign')
                        ? 'Número de DIMEX o identificación del país de procedencia'
                        : 'Debe tener exactamente 9 dígitos')
                    ->rule(fn (Get $get) => $get('is_foreign') ? 'max:30' : 'digits:9')
                    ->maxLength(30),
                Forms\Components\DatePicker::make('date_of_birth')
                    ->label(__('Fecha de Nacimiento'))
                    ->native(false)
                    ->required()
                    ->before(now()->subYears(3)) // Students must be at least 3 years old
                    ->maxDate(now()),
                Forms\Components\TextInput::make('parent_name')
                    ->label(__('Nombre del Tutor'))
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('parent_contact')
                    ->label(__('Teléfono del Tutor'))
                    ->tel()
                    ->mask('+(999)9999-9999')
                    ->placeholder('+(506)8888-8888')
                    ->required()
                    ->maxLength(20),
                Forms\Components\Select::make('course_id')
                    ->label(__('Sección'))
                    ->relationship('course', 'name', modifyQueryUsing: fn ($query) => $query->where('school_id', app(CurrentSchool::class)->id()))
                    ->required()
                    ->preload()
                    ->searchable(),
                Forms\Components\Select::make('group')
                    ->label('Grupo')
                    ->options([
                        'A' => 'Grupo A',
                        'B' => 'Grupo B',
                    ])
                    ->required(),
                Forms\Components\TextInput::make('specialty')
                    ->label('Especialidad')
                    ->placeholder('Ej: Informática')
                    ->maxLength(255),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['course']))
            ->columns([
                Tables\Columns\TextColumn::make('id_number')
                    ->label('Identificación')
                    ->searchable()
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('first_name')
                    ->label(__('Nombre'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('last_name')
                    ->label(__('Apellidos'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('parent_name')
                    ->label(__('Tutor'))
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('parent_contact')
                    ->label(__('Tel. Tutor'))
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('course.name')
                    ->label(__('Sección'))
                    ->sortable(),
                Tables\Columns\TextColumn::make('group')
                    ->label('Grupo')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'A' => 'success',
                        'B' => 'info',
                        default => 'gray',
                    })
                    ->sortable(),
                Tables\Columns\TextColumn::make('specialty')
                    ->label('Especialidad')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('date_of_birth')
                    ->label(__('F. Nacimiento'))
                    ->date()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\IconColumn::make('is_foreign')
                    ->label('Extranjero')
                    ->boolean()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('country_of_origin')
                    ->label('País de Procedencia')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('Creado el'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('updated_at')
                    ->label(__('Actualizado el'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('course_id')
                    ->label(__('Sección'))
                    ->relationship('course', 'name')
                    ->preload()
                    ->searchable(),
                CreatedAtFilter::make(),
                TrashedFilter::make(),
            ])
            ->headerActions([
                ImportAction::make()
                    ->label('Importar desde Excel')
                    ->importer(StudentImporter::class)
                    ->options(fn () => ['school_id' => app(CurrentSchool::class)->requireId()]),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('export')
                        ->label('Exportar a CSV')
                        ->icon('heroicon-o-document-arrow-down')
                        ->action(function (Collection $records) {
                            $csv = [];
                            $csv[] = ['Nombre', 'Apellidos', 'Sección', 'Tutor', 'Contacto'];

                            foreach ($records as $record) {
                                $csv[] = [
                                    $record->first_name,
                                    $record->last_name,
                                    $record->course?->name,
                                    $record->parent_name,
                                    $record->parent_contact,
                                ];
                            }

                            $filename = 'estudiantes-'.now()->format('Y-m-d').'.csv';
                            $handle = fopen('php://temp', 'r+');
                            foreach ($csv as $row) {
                                fputcsv($handle, $row);
                            }
                            rewind($handle);
                            $content = stream_get_contents($handle);
                            fclose($handle);

                            return response()->streamDownload(fn () => print ($content), $filename);
                        }),
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListStudents::route('/'),
            'create' => Pages\CreateStudent::route('/create'),
            'edit' => Pages\EditStudent::route('/{record}/edit'),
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
