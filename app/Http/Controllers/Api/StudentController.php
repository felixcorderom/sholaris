<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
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

        $query = Student::with(['course']);

        $schoolId = app(CurrentSchool::class)->id();
        if ($schoolId) {
            $query->where('school_id', $schoolId);
        }

        if ($request->has('course_id')) {
            $query->where('course_id', $request->course_id);
        }

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%");
            });
        }

        $students = $query->paginate(min($request->integer('per_page', 15), 100));

        return response()->json(['data' => $students]);
    }

    public function show(Student $student): JsonResponse
    {
        $this->authorize('view', $student);

        $student->load(['course']);

        return response()->json(['data' => $student]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', Student::class);

        $validated = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'date_of_birth' => 'nullable|date|before:today',
            'parent_name' => 'nullable|string|max:255',
            'parent_contact' => 'nullable|string|max:20|regex:/^[\+]?[\d\s\-\(\)]{7,20}$/',
            'course_id' => [
                'nullable',
                Rule::exists('courses', 'id')->where('school_id', app(CurrentSchool::class)->id()),
            ],
        ]);

        $validated['school_id'] = app(CurrentSchool::class)->id();

        $student = Student::create($validated);

        return response()->json(['data' => $student], 201);
    }

    public function update(Request $request, Student $student): JsonResponse
    {
        $this->authorize('update', $student);

        $validated = $request->validate([
            'first_name' => 'sometimes|string|max:255',
            'last_name' => 'sometimes|string|max:255',
            'date_of_birth' => 'nullable|date|before:today',
            'parent_name' => 'nullable|string|max:255',
            'parent_contact' => 'nullable|string|max:20|regex:/^[\+]?[\d\s\-\(\)]{7,20}$/',
            'course_id' => [
                'nullable',
                Rule::exists('courses', 'id')->where('school_id', app(CurrentSchool::class)->id()),
            ],
        ]);

        $student->update($validated);

        return response()->json(['data' => $student]);
    }

    public function destroy(Student $student): JsonResponse
    {
        $this->authorize('delete', $student);

        $student->delete();

        return response()->json(['message' => 'Student deleted successfully']);
    }
}
