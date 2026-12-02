<?php

namespace App\Filament\Resources;

use App\Filament\Filters\CreatedAtFilter;
use App\Filament\Resources\TeacherResource\Pages;
use App\Filament\Resources\TeacherResource\RelationManagers\SubjectsRelationManager;
use App\Models\User;
use App\Support\CurrentSchool;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class TeacherResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $modelLabel = 'Profesor';

    protected static ?string $pluralModelLabel = 'Profesores';

    protected static ?string $navigationIcon = 'heroicon-o-identification';

    protected static ?string $navigationGroup = 'Gestión académica';

    protected static ?int $navigationSort = 20;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Información Personal')
                    ->icon('heroicon-o-user')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Nombre Completo')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Set $set, ?string $state) {
                                if (! $state) {
                                    return;
                                }
                                $parts = preg_split('/\s+/', trim($state));
                                $slug = implode('.', array_map(
                                    fn ($p) => Str::ascii(strtolower($p)),
                                    $parts
                                ));
                                $set('email', $slug.'@mep.go.cr');
                            })
                            ->helperText('Ingrese nombre y ambos apellidos para generar el correo automáticamente'),
                        Forms\Components\TextInput::make('email')
                            ->label('Correo Electrónico (@mep.go.cr)')
                            ->email()
                            ->required()
                            ->maxLength(255)
                            // Checks soft-deleted users too, like the DB unique index does.
                            ->unique(table: 'users', column: 'email', ignoreRecord: true)
                            ->validationMessages([
                                'unique' => 'Este correo ya está registrado (puede ser un docente eliminado: búsquelo con el filtro "Registros eliminados" y restáurelo).',
                            ])
                            ->helperText('Se genera automáticamente. Puede editarlo si hay duplicado.'),
                        Forms\Components\TextInput::make('id_number')
                            ->label('Número de Identificación')
                            ->helperText('Es el usuario con el que el docente inicia sesión.')
                            ->required()
                            ->dehydrateStateUsing(fn (?string $state) => $state !== null ? trim($state) : null)
                            ->unique(table: 'users', column: 'id_number', ignoreRecord: true)
                            ->validationMessages([
                                'unique' => 'Esta identificación ya está registrada (puede ser un docente eliminado: búsquelo con el filtro "Registros eliminados" y restáurelo).',
                            ])
                            ->placeholder('Ej: 102340567')
                            ->maxLength(50),
                        Forms\Components\TextInput::make('phone')
                            ->label('Teléfono')
                            ->tel()
                            ->mask('+(999)9999-9999')
                            ->placeholder('+(506)8888-8888')
                            ->maxLength(20),
                        Forms\Components\Select::make('sex')
                            ->label('Sexo')
                            ->options([
                                'Masculino' => 'Masculino',
                                'Femenino' => 'Femenino',
                            ]),
                        Forms\Components\TextInput::make('nationality')
                            ->label('Nacionalidad')
                            ->placeholder('Ej: Costarricense')
                            ->maxLength(100),
                        Forms\Components\TextInput::make('birth_place')
                            ->label('Lugar de Nacimiento')
                            ->placeholder('Ej: San José, Costa Rica')
                            ->maxLength(255),
                        Forms\Components\DatePicker::make('birth_date')
                            ->label('Fecha de Nacimiento')
                            ->native(false)
                            ->maxDate(now()),
                        Forms\Components\Textarea::make('bio')
                            ->label('Biografía')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),

                Forms\Components\Section::make('Información Profesional')
                    ->icon('heroicon-o-academic-cap')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('position')
                            ->label('Puesto')
                            ->options([
                                'Docente' => 'Docente',
                                'Administrativo Docente' => 'Administrativo Docente',
                                'Técnico Docente' => 'Técnico Docente',
                                'Administrativo' => 'Administrativo',
                            ]),
                        Forms\Components\TextInput::make('specialty')
                            ->label('Especialidad')
                            ->placeholder('Ej: Matemáticas y Física')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('professional_group')
                            ->label('Grupo Profesional')
                            ->placeholder('Ej: Grupo 1')
                            ->maxLength(100),
                        Forms\Components\TextInput::make('academic_degree')
                            ->label('Grado Académico')
                            ->placeholder('Ej: Licenciatura en Educación')
                            ->maxLength(255),
                        Forms\Components\Select::make('colypro_member')
                            ->label('Colegiado a COLYPRO')
                            ->options([
                                1 => 'Sí',
                                0 => 'No',
                            ]),
                        Forms\Components\TextInput::make('emergency_contact')
                            ->label('En caso de emergencia contactar')
                            ->placeholder('Nombre y teléfono')
                            ->maxLength(255),
                    ]),

                Forms\Components\Section::make('Datos Adicionales de Salud y Gremiales')
                    ->icon('heroicon-o-heart')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Textarea::make('diseases')
                            ->label('Enfermedades que padece')
                            ->placeholder('Detalle las enfermedades que padece')
                            ->rows(3),
                        Forms\Components\Textarea::make('treatment')
                            ->label('Tratamiento médico')
                            ->placeholder('Detalle los medicamentos o tratamientos que toma')
                            ->rows(3),
                        Forms\Components\Textarea::make('union_memberships')
                            ->label('Gremios sindicales')
                            ->placeholder('Indique los gremios sindicales a los que pertenece')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),

                Forms\Components\Section::make('Dirección')
                    ->icon('heroicon-o-map-pin')
                    ->columns(3)
                    ->schema([
                        Forms\Components\TextInput::make('province')
                            ->label('Provincia')
                            ->placeholder('Ej: Heredia')
                            ->maxLength(100),
                        Forms\Components\TextInput::make('canton')
                            ->label('Cantón')
                            ->placeholder('Ej: Heredia Centro')
                            ->maxLength(100),
                        Forms\Components\TextInput::make('district')
                            ->label('Distrito')
                            ->placeholder('Ej: Barreal')
                            ->maxLength(100),
                        Forms\Components\Textarea::make('address')
                            ->label('Otras Señas')
                            ->placeholder('Ej: 200m norte del parque, casa azul con portón negro')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),

                Forms\Components\Section::make('Seguridad')
                    ->icon('heroicon-o-lock-closed')
                    ->schema([
                        Forms\Components\TextInput::make('password')
                            ->label('Contraseña')
                            ->password()
                            ->revealable()
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->minLength(8)
                            ->maxLength(255)
                            ->helperText(fn (string $operation): string => $operation === 'create'
                                ? 'Contraseña inicial del docente.'
                                : 'Dejar en blanco para mantener la contraseña actual')
                            ->dehydrateStateUsing(fn ($state) => ! empty($state) ? bcrypt($state) : null)
                            ->dehydrated(fn ($state) => ! empty($state)),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label(__('Nombre'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('email')
                    ->label(__('Correo Electrónico'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('specialty')
                    ->label('Especialidad')
                    ->searchable()
                    ->sortable()
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('phone')
                    ->label(__('Teléfono'))
                    ->searchable(),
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
                CreatedAtFilter::make(),
                TrashedFilter::make(),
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
                            $csv[] = ['Nombre', 'Email', 'Teléfono', 'Especialidad'];

                            foreach ($records as $record) {
                                $csv[] = [
                                    $record->name,
                                    $record->email,
                                    $record->phone,
                                    $record->specialty,
                                ];
                            }

                            $filename = 'profesores-'.now()->format('Y-m-d').'.csv';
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
            SubjectsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTeachers::route('/'),
            'create' => Pages\CreateTeacher::route('/create'),
            'edit' => Pages\EditTeacher::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ])
            ->role('teacher');

        if ($schoolId = app(CurrentSchool::class)->id()) {
            $pivotIds = \DB::table('school_user')
                ->where('school_id', $schoolId)
                ->pluck('user_id');

            $query->where(function (Builder $q) use ($schoolId, $pivotIds) {
                $q->where('school_id', $schoolId)
                    ->orWhereIn('id', $pivotIds);
            });
        }

        return $query;
    }
}
