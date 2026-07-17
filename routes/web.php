<?php

use App\Livewire\Auth\Login;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect('/admin'));

// The one true login page for both admin and teacher users. Filament's
// panel-specific login routes (/admin/login, /teacher/login) redirect here
// (see App\Filament\Pages\Auth\CustomLogin::mount()).
Route::get('/login', Login::class)->name('login')->middleware('web');
