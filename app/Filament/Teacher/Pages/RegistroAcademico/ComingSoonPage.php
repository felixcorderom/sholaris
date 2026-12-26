<?php

namespace App\Filament\Teacher\Pages\RegistroAcademico;

use Filament\Pages\Page;

/**
 * A planned Registro Académico screen that isn't built yet. It stays out of
 * the menu and can't be opened by URL (403) until it is implemented: to
 * release one, extend Filament's Page directly instead of this class.
 */
abstract class ComingSoonPage extends Page
{
    protected static bool $shouldRegisterNavigation = false;

    protected static string $view = 'filament.pages.coming-soon';

    protected static ?string $navigationGroup = 'Registro Académico';

    public static function canAccess(): bool
    {
        return false;
    }
}
