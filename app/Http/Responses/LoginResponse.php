<?php

namespace App\Http\Responses;

use Filament\Http\Responses\Auth\Contracts\LoginResponse as LoginResponseContract;
use Illuminate\Http\RedirectResponse;
use Livewire\Features\SupportRedirects\Redirector;

class LoginResponse implements LoginResponseContract
{
    public function toResponse($request): RedirectResponse|Redirector
    {
        $user = auth()->user();

        if (! $user) {
            return redirect()->route('filament.admin.auth.login');
        }

        if ($user->hasAnyRole(['admin', 'super_admin'])) {
            return redirect()->route('filament.admin.pages.dashboard');
        }

        if ($user->hasRole('teacher')) {
            return redirect()->route('filament.teacher.pages.dashboard');
        }

        auth()->logout();

        return redirect()->route('filament.admin.auth.login');
    }
}
