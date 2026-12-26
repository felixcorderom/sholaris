<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\StudentResource;
use App\Models\Student;
use App\Support\CurrentSchool;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StudentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Student::class);

        $schoolId = app(CurrentSchool::class)->requireId();
        $user = $request->user();
        $query = Student::where('school_id', $schoolId)
            ->with(['course' => fn ($query) => $query->where('school_id', $schoolId)]);

        if ($user->isTeacher() && ! $user->isAdmin() && ! $user->isSuperAdmin()) {
            $query->whereIn('course_id', $user->courses()->pluck('courses.id'));
        }

        if ($request->has('course_id')) {
            $query->where('course_id', $request->course_id);
        }

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                // ilike: Postgres' like is case-sensitive.
                $q->where('first_name', 'ilike', "%{$search}%")
                    ->orWhere('last_name', 'ilike', "%{$search}%");
            });
        }

        $students = $query->orderBy('id')
            ->paginate(max(1, min($request->integer('per_page', 15), 100)))
            ->through(fn (Student $student) => StudentResource::make($student)->resolve($request));

        return response()->json(['data' => $students]);
    }

    public function show(Student $student): JsonResponse
    {
        $this->authorize('view', $student);
        abort_unless($student->school_id === app(CurrentSchool::class)->requireId(), 403);

        $student->load(['course' => fn ($query) => $query->where('school_id', $student->school_id)]);

        return StudentResource::make($student)->response();
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', Student::class);
        $schoolId = app(CurrentSchool::class)->requireId();

        $validated = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'date_of_birth' => 'nullable|date|before:today',
            'parent_name' => 'nullable|string|max:255',
            'parent_contact' => 'nullable|string|max:20|regex:/^[\+]?[\d\s\-\(\)]{7,20}$/',
            'course_id' => [
                'nullable',
                Rule::exists('courses', 'id')->where('school_id', $schoolId),
            ],
        ]);

        $validated['school_id'] = $schoolId;

        $student = Student::create($validated);

        return StudentResource::make($student)->response()->setStatusCode(201);
    }

    public function update(Request $request, Student $student): JsonResponse
    {
        $this->authorize('update', $student);
        $schoolId = app(CurrentSchool::class)->requireId();
        abort_unless($student->school_id === $schoolId, 403);

        $validated = $request->validate([
            'first_name' => 'sometimes|string|max:255',
            'last_name' => 'sometimes|string|max:255',
            'date_of_birth' => 'nullable|date|before:today',
            'parent_name' => 'nullable|string|max:255',
            'parent_contact' => 'nullable|string|max:20|regex:/^[\+]?[\d\s\-\(\)]{7,20}$/',
            'course_id' => [
                'nullable',
                Rule::exists('courses', 'id')->where('school_id', $schoolId),
            ],
        ]);

        $student->update($validated);

        return StudentResource::make($student)->response();
    }

    public function destroy(Student $student): JsonResponse
    {
        $this->authorize('delete', $student);
        abort_unless($student->school_id === app(CurrentSchool::class)->requireId(), 403);

        $student->delete();

        return response()->json(['message' => 'Student deleted successfully']);
    }
}
