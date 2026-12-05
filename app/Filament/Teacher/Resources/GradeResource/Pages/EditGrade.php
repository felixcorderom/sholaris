<?php

namespace App\Filament\Teacher\Resources\GradeResource\Pages;

use App\Filament\Teacher\Resources\GradeResource;
use App\Models\Grade;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditGrade extends EditRecord
{
    protected static string $resource = GradeResource::class;

    protected function authorizeAccess(): void
    {
        parent::authorizeAccess();

        // The table hides Edit for these, but the URL can still be typed.
        abort_unless(GradeResource::canChangeByHand($this->getRecord()), 403);
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()
                ->visible(fn (Grade $record): bool => GradeResource::canChangeByHand($record)),
        ];
    }
}
