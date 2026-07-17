<?php

namespace App\Livewire\Auth;

use App\Models\User;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class Login extends Component implements HasForms
{
    use InteractsWithForms;

    public string $id_number = '';

    public string $password = '';

    public function mount(): void
    {
        if (auth()->check()) {
            $this->redirectByRole(auth()->user());
        }
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('id_number')
                    ->label('Número de Identificación')
                    ->placeholder('Ej: 701670662')
                    ->required()
                    ->autofocus()
                    ->autocomplete('username'),

                TextInput::make('password')
                    ->label('Contraseña')
                    ->password()
                    ->required()
                    ->revealable(),
            ])
            ->statePath('');
    }

    public function authenticate(): void
    {
        $data = $this->form->getState();
        $rateLimitKey = 'login:'.$data['id_number'].'|'.request()->ip();

        if (RateLimiter::tooManyAttempts($rateLimitKey, 5)) {
            throw ValidationException::withMessages([
                'id_number' => 'Demasiados intentos. Intenta nuevamente en '.RateLimiter::availableIn($rateLimitKey).' segundos.',
            ]);
        }

        $user = User::where('id_number', $data['id_number'])
            ->whereHas('roles', fn ($q) => $q->whereIn('name', ['admin', 'super_admin', 'teacher']))
            ->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            RateLimiter::hit($rateLimitKey, 60);
            $this->addError('id_number', 'Las credenciales no coinciden con nuestros registros.');

            return;
        }

        RateLimiter::clear($rateLimitKey);
        auth()->login($user);
        session()->regenerate();

        $this->redirectByRole($user);
    }

    private function redirectByRole(User $user): void
    {
        if ($user->hasAnyRole(['admin', 'super_admin'])) {
            $this->redirect(route('filament.admin.pages.dashboard'), navigate: false);
        } else {
            $this->redirect(route('filament.teacher.pages.dashboard'), navigate: false);
        }
    }

    public function render()
    {
        return view('filament.pages.auth.custom-login')
            ->layout('layouts.login');
    }
}
