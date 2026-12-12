<?php

namespace App\Filament\Pages;

use App\Models\SchoolSettings;
use App\Support\CurrentSchool;
use App\Support\PassingGrade;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Storage;

class SchoolSettingsPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-building-office-2';

    protected static ?string $navigationLabel = 'Configuración del Centro';

    protected static ?string $title = 'Configuración del Centro Educativo';

    protected static ?string $navigationGroup = 'Configuración';

    protected static ?int $navigationSort = 100;

    protected static string $view = 'filament.pages.school-settings';

    public ?array $data = [];

    public function mount(): void
    {
        $settings = SchoolSettings::where('school_id', app(CurrentSchool::class)->id())->first();
        $this->form->fill(($settings?->toArray() ?? []) + ['passing_grade' => PassingGrade::DEFAULT]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Información General')
                    ->icon('heroicon-o-information-circle')
                    ->description('Datos básicos del centro educativo')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Nombre del Centro Educativo')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\FileUpload::make('logo_path')
                            ->label('Escudo del Centro')
                            ->image()
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/svg+xml'])
                            ->directory('school-logos')
                            ->maxSize(2048)
                            ->helperText('Formatos permitidos: PNG, JPG, WEBP, SVG. Máximo 2MB.'),
                    ])->columns(2),

                Forms\Components\Section::make('Ubicación')
                    ->icon('heroicon-o-map-pin')
                    ->description('Ubicación geográfica del centro')
                    ->schema([
                        Forms\Components\TextInput::make('regional_direction')
                            ->label('Dirección Regional')
                            ->placeholder('Ej: Dirección Regional de Heredia')
                            ->maxLength(255),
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
                            ->label('Dirección Exacta')
                            ->placeholder('Ej: 200 metros al norte del Parque Central, Heredia')
                            ->rows(3)
                            ->columnSpanFull(),
                    ])->columns(3),

                Forms\Components\Section::make('Personal Directivo')
                    ->icon('heroicon-o-user-group')
                    ->description('Encargados de la dirección del centro')
                    ->schema([
                        Forms\Components\TextInput::make('director_name')
                            ->label('Director(a)')
                            ->placeholder('Nombre completo del Director(a)')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('assistant_director_name')
                            ->label('Asistente de Dirección')
                            ->placeholder('Nombre completo del Asistente')
                            ->maxLength(255),
                    ])->columns(2),

                Forms\Components\Section::make('Evaluación')
                    ->icon('heroicon-o-academic-cap')
                    ->description('Reglas de calificación de todo el centro')
                    ->schema([
                        Forms\Components\TextInput::make('passing_grade')
                            ->label('Nota de aprobación')
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(100)
                            ->step(0.01)
                            ->required()
                            ->suffix('/ 100')
                            ->helperText('Se usa en todas las materias y secciones del centro: estado Aprobado/Reprobado, colores de las notas y alertas de nota baja. Los docentes no la pueden cambiar.'),
                    ]),

                Forms\Components\Section::make('Contacto Institucional')
                    ->icon('heroicon-o-phone')
                    ->description('Datos de contacto del centro')
                    ->schema([
                        Forms\Components\TextInput::make('phone')
                            ->label('Teléfono')
                            ->tel()
                            ->mask('+(999)9999-9999')
                            ->placeholder('+(506)8888-8888')
                            ->maxLength(20),
                        Forms\Components\TextInput::make('email')
                            ->label('Correo Electrónico Institucional')
                            ->email()
                            ->placeholder('institucional@ctpheredia.edu.cr')
                            ->maxLength(255),
                    ])->columns(2),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $data = $this->form->getState();

        $schoolId = app(CurrentSchool::class)->id();
        $settings = SchoolSettings::where('school_id', $schoolId)->first();

        if ($settings) {
            if ($settings->logo_path && isset($data['logo_path']) && $data['logo_path'] !== $settings->logo_path) {
                Storage::disk('public')->delete($settings->logo_path);
            }
            $settings->update($data);
        } else {
            SchoolSettings::create($data + ['school_id' => $schoolId]);
        }

        Notification::make()
            ->success()
            ->title('Configuración guardada')
            ->body('Los datos del centro educativo se actualizaron correctamente.')
            ->send();

        $this->form->fill($data);
    }
}
