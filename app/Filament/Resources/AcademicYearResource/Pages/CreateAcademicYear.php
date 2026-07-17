<?php

namespace App\Filament\Resources\AcademicYearResource\Pages;

use App\Filament\Resources\AcademicYearResource;
use App\Models\AcademicYear;
use App\Support\CurrentSchool;
use Filament\Resources\Pages\CreateRecord;

class CreateAcademicYear extends CreateRecord
{
    protected static string $resource = AcademicYearResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['school_id'] = app(CurrentSchool::class)->id();

        // If marking as active, deactivate others first
        if (! empty($data['is_active'])) {
            AcademicYear::where('school_id', $data['school_id'])
                ->update(['is_active' => false]);
        }

        return $data;
    }
}
