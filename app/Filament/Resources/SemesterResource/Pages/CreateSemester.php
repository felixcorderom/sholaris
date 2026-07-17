<?php

namespace App\Filament\Resources\SemesterResource\Pages;

use App\Filament\Resources\SemesterResource;
use App\Models\Semester;
use App\Support\CurrentSchool;
use Filament\Resources\Pages\CreateRecord;

class CreateSemester extends CreateRecord
{
    protected static string $resource = SemesterResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['school_id'] = app(CurrentSchool::class)->id();

        // If marking as active, deactivate others first
        if (! empty($data['is_active'])) {
            Semester::where('school_id', $data['school_id'])
                ->update(['is_active' => false]);
        }

        return $data;
    }
}
