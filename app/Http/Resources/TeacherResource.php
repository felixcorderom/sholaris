<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TeacherResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'specialty' => $this->specialty,
            'school_id' => $this->school_id,
            'subjects' => $this->whenLoaded('subjects', fn () => $this->subjects->map->only(['id', 'name', 'course_id', 'school_id'])),
            'courses' => $this->whenLoaded('courses', fn () => $this->courses->map->only(['id', 'name', 'display_name', 'grade', 'number', 'school_id'])),
        ];
    }
}
