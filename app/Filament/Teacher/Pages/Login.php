<?php

namespace App\Filament\Teacher\Pages;

use App\Models\User;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Http\Responses\Auth\Contracts\LoginResponse;
use Filament\Pages\Auth\Login as BaseLogin;
use Illuminate\Support\Facades\Hash;

class Login extends BaseLogin
{
    protected static string $view = 'filament.teacher.pages.login';

    public function getTitle(): string
    {
        return 'Inicio de Sesión - Profesor';
    }

    public function getHeading(): string
    {
        return 'Portal del Profesor';
    }

    public function authenticate(): LoginResponse
    {
        $data = $this->form->getState();

        $user = User::where('id_number', $data['id_number'])
            ->whereHas('roles', fn ($q) => $q->where('name', 'teacher'))
            ->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            $this->throwFailureValidationException();
        }

        $this->login($user);

        return app(LoginResponse::class);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('id_number')
                    ->label('Cédula de Identidad')
                    ->placeholder('Ej: 102340567')
                    ->required()
                    ->autofocus()
                    ->autocomplete(),
                TextInput::make('password')
                    ->label('Contraseña')
                    ->password()
                    ->required()
                    ->revealable(),
            ])
            ->statePath('data');
    }
}
