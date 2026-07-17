<?php

namespace App\Filament\Resources\StudentResource\Pages;

use App\Events\StudentCreated;
use App\Filament\Resources\StudentResource;
use App\Support\CurrentSchool;
use Filament\Resources\Pages\CreateRecord;

class CreateStudent extends CreateRecord
{
    protected static string $resource = StudentResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['school_id'] = app(CurrentSchool::class)->id();

        return $data;
    }

    protected function afterCreate(): void
    {
        StudentCreated::dispatch($this->record);
    }
}
