<?php

namespace App\Filament\Pages\Auth;

use Filament\Pages\Auth\Login as BaseLogin;

class CustomLogin extends BaseLogin
{
    /**
     * Filament ties each panel's login route to that panel's own path prefix
     * (e.g. /admin/login, /teacher/login), so it can't be renamed to a bare
     * /login without moving the whole panel to the root path. Instead, both
     * panels register this page (so Filament still has a valid internal
     * login route to redirect unauthenticated users to), but it immediately
     * bounces to the one real login page at /login (App\Livewire\Auth\Login).
     */
    public function mount(): void
    {
        $this->redirect(route('login'), navigate: false);
    }
}
