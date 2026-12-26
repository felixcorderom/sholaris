<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * What the API exposes about a student. Personal data (identification, birth
 * date, guardian and contact) is only sent to the school's administration;
 * teachers get what they need to work with their sections.
 */
class StudentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $user = $request->user();
        $canSeePersonalData = $user && ($user->isAdmin() || $user->isSuperAdmin());

        return [
            'id' => $this->id,
            'school_id' => $this->school_id,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'course_id' => $this->course_id,
            'group' => $this->group,
            'specialty' => $this->specialty,
            'course' => $this->whenLoaded('course', fn () => $this->course?->only(['id', 'name', 'display_name', 'grade', 'number'])),
            $this->mergeWhen($canSeePersonalData, fn () => [
                'id_number' => $this->id_number,
                'is_foreign' => $this->is_foreign,
                'country_of_origin' => $this->country_of_origin,
                'date_of_birth' => $this->date_of_birth,
                'parent_name' => $this->parent_name,
                'parent_contact' => $this->parent_contact,
            ]),
        ];
    }
}
