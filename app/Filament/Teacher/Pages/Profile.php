<?php

namespace App\Filament\Teacher\Pages;

use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class Profile extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-user-circle';

    protected static ?string $navigationLabel = 'Mi Perfil';

    protected static ?string $title = 'Mi Perfil';

    protected static string $view = 'filament.teacher.pages.profile';

    public ?array $data = [];

    public function mount(): void
    {
        $teacher = Auth::user();
        $this->form->fill($teacher->toArray());
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Información Personal')
                    ->icon('heroicon-o-user')
                    ->columns(2)
                    ->schema([
                        Forms\Components\FileUpload::make('profile_photo_path')
                            ->label('Foto de Perfil')
                            ->image()
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                            ->directory('teacher-photos')
                            ->maxSize(2048)
                            ->helperText('Formatos: PNG, JPG, WEBP. Máximo 2MB.')
                            ->columnSpanFull(),
                        Forms\Components\TextInput::make('name')
                            ->label('Nombre Completo')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('email')
                            ->label('Correo Electrónico (@mep.go.cr)')
                            ->email()
                            ->disabled()
                            ->helperText('El correo es asignado por el administrador.'),
                        Forms\Components\TextInput::make('id_number')
                            ->label('Número de Identificación')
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
                            ->placeholder('Cuéntanos sobre tu experiencia profesional...')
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

                Forms\Components\Section::make('Información de salud y gremial')
                    ->collapsible()
                    ->collapsed()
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
                    ->collapsible()
                    ->collapsed()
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

                Forms\Components\Section::make('Cambiar contraseña')
                    ->collapsible()
                    ->collapsed()
                    ->icon('heroicon-o-lock-closed')
                    ->description('Deja en blanco si no deseas cambiarla')
                    ->columns(1)
                    ->schema([
                        Forms\Components\TextInput::make('current_password')
                            ->label('Contraseña Actual')
                            ->password()
                            ->requiredWith('new_password')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('new_password')
                            ->label('Nueva Contraseña')
                            ->password()
                            ->minLength(8)
                            ->maxLength(255)
                            ->confirmed(),
                        Forms\Components\TextInput::make('new_password_confirmation')
                            ->label('Confirmar Nueva Contraseña')
                            ->password()
                            ->minLength(8)
                            ->maxLength(255),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $data = $this->form->getState();
        $teacher = Auth::user();

        // Verificar contraseña actual si se está cambiando
        if (! empty($data['new_password'])) {
            if (! Hash::check($data['current_password'], $teacher->password)) {
                Notification::make()
                    ->danger()
                    ->title('Error')
                    ->body('La contraseña actual es incorrecta.')
                    ->send();

                return;
            }
            $data['password'] = $data['new_password'];
        }

        // Eliminar foto anterior si se subió una nueva
        if ($teacher->profile_photo_path && isset($data['profile_photo_path']) && $data['profile_photo_path'] !== $teacher->profile_photo_path) {
            Storage::disk('public')->delete($teacher->profile_photo_path);
        }

        // Remover campos que no existen en la tabla
        unset($data['current_password'], $data['new_password'], $data['new_password_confirmation']);

        $teacher->update($data);

        Notification::make()
            ->success()
            ->title('Perfil actualizado')
            ->body('Tu información se guardó correctamente.')
            ->send();

        $this->form->fill($teacher->fresh()->toArray());
    }
}
