<?php

namespace App\Filament\Teacher\Pages;

use App\Models\School;
use App\Support\CurrentSchool;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;

class SchoolSelector extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-building-office';

    protected static ?string $navigationLabel = 'Cambiar Centro';

    protected static ?string $title = 'Seleccionar Centro Educativo';

    protected static ?int $navigationSort = 90;

    protected static string $view = 'filament.teacher.pages.school-selector';

    public ?array $data = [];

    public static function shouldRegisterNavigation(): bool
    {
        // Only show if teacher belongs to more than one school
        return Auth::check() && Auth::user()->schools()->count() > 1;
    }

    public function mount(): void
    {
        $activeSchoolId = app(CurrentSchool::class)->id();
        $this->form->fill(['school_id' => $activeSchoolId]);
    }

    public function form(Form $form): Form
    {
        $schools = Auth::user()
            ->schools()
            ->pluck('name', 'schools.id');

        return $form
            ->schema([
                Forms\Components\Section::make('Centro Educativo Activo')
                    ->icon('heroicon-o-building-office')
                    ->description('Selecciona el centro educativo en el que deseas trabajar')
                    ->schema([
                        Forms\Components\Select::make('school_id')
                            ->label('Centro Educativo')
                            ->options($schools)
                            ->required()
                            ->searchable(),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $data = $this->form->getState();

        $school = School::find($data['school_id']);

        if (! $school || ! Auth::user()->schools()->where('schools.id', $data['school_id'])->exists()) {
            Notification::make()
                ->danger()
                ->title('Acceso denegado')
                ->body('No tienes acceso a ese centro educativo.')
                ->send();

            return;
        }

        app(CurrentSchool::class)->set((int) $data['school_id']);

        Notification::make()
            ->success()
            ->title('Centro cambiado')
            ->body('Ahora estás trabajando en: '.$school->name)
            ->send();

        $this->redirect(route('filament.teacher.pages.dashboard'));
    }
}
