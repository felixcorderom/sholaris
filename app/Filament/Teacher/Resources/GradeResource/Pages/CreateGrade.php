<?php

namespace App\Filament\Teacher\Resources\GradeResource\Pages;

use App\Filament\Teacher\Resources\GradeResource;
use App\Models\EvaluationRubric;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Support\CurrentSchool;
use Filament\Resources\Pages\CreateRecord;

class CreateGrade extends CreateRecord
{
    protected static string $resource = GradeResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $user = auth()->user();
        $data['teacher_id'] = $user->id;
        $schoolId = app(CurrentSchool::class)->id();
        $subject = Subject::whereKey($data['subject_id'])
            ->where('teacher_id', $user->id)
            ->where('school_id', $schoolId)
            ->firstOrFail();

        abort_unless(
            Student::whereKey($data['student_id'])->where('course_id', $subject->course_id)->where('school_id', $schoolId)->exists()
            && Semester::whereKey($data['semester_id'])->where('school_id', $schoolId)->exists()
            && EvaluationRubric::whereKey($data['rubric_id'])->where('course_id', $subject->course_id)->where('semester_id', $data['semester_id'])->where('subject_id', $subject->id)->where('is_active', true)->whereNotIn('name', EvaluationRubric::CALCULATED_NAMES)->exists(),
            403
        );

        $data['school_id'] = $schoolId;
        $data['grade_date'] = now()->toDateString();

        return $data;
    }
}
