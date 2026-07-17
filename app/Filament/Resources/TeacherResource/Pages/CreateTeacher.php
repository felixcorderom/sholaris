<?php

namespace App\Filament\Resources\TeacherResource\Pages;

use App\Events\TeacherCreated;
use App\Filament\Resources\TeacherResource;
use App\Support\CurrentSchool;
use Filament\Resources\Pages\CreateRecord;

class CreateTeacher extends CreateRecord
{
    protected static string $resource = TeacherResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['school_id'] = app(CurrentSchool::class)->id();

        return $data;
    }

    protected function afterCreate(): void
    {
        $this->record->assignRole('teacher');

        // Enroll teacher in their school's pivot table
        if ($schoolId = $this->record->school_id) {
            $this->record->schools()->syncWithoutDetaching([$schoolId]);
        }

        TeacherCreated::dispatch($this->record);
    }
}
