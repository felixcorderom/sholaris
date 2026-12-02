<?php

namespace App\Support;

use App\Models\School;
use App\Models\SchoolSettings;

/**
 * Merges School with its optional SchoolSettings override so PDF reports
 * always have letterhead data, even before an admin fills in Configuración
 * del Centro.
 */
class SchoolLetterhead
{
    public static function forSchool(?int $schoolId): array
    {
        $school = $schoolId ? School::find($schoolId) : null;
        $settings = $schoolId ? SchoolSettings::where('school_id', $schoolId)->first() : null;

        $pick = fn (string $field) => $settings?->{$field} ?: $school?->{$field};

        $logoPath = $pick('logo_path');

        return [
            'name' => $pick('name') ?: 'Centro Educativo',
            'regional_direction' => $pick('regional_direction'),
            'province' => $pick('province'),
            'canton' => $pick('canton'),
            'district' => $pick('district'),
            'address' => $pick('address'),
            'director_name' => $pick('director_name'),
            'assistant_director_name' => $pick('assistant_director_name'),
            'phone' => $pick('phone'),
            'email' => $pick('email'),
            'logo_absolute_path' => $logoPath
                ? storage_path('app/public/'.$logoPath)
                : public_path(BrandAssets::LOGO_PATH),
        ];
    }
}
