<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\CurrentSchool;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TeacherController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', User::class);

        $query = User::role('teacher')->with(['subjects', 'courses']);

        $schoolId = app(CurrentSchool::class)->id();
        if ($schoolId) {
            $query->where(function ($query) use ($schoolId) {
                $query->where('school_id', $schoolId)
                    ->orWhereHas('schools', fn ($schools) => $schools->whereKey($schoolId));
            });
        }

        if ($request->has('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $teachers = $query->paginate(min($request->integer('per_page', 15), 100));

        return response()->json(['data' => $teachers]);
    }

    public function show(User $teacher): JsonResponse
    {
        abort_unless($teacher->isTeacher(), 404);
        $this->authorize('view', $teacher);

        $teacher->load(['subjects', 'courses']);

        return response()->json(['data' => $teacher]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', User::class);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', Rule::unique('users', 'email')],
            'phone' => 'nullable|string|max:20|regex:/^[\+]?[\d\s\-\(\)]{7,20}$/',
            'password' => 'required|string|min:8',
        ]);

        $validated['school_id'] = app(CurrentSchool::class)->id();

        $teacher = User::create($validated);
        $teacher->assignRole('teacher');

        return response()->json(['data' => $teacher], 201);
    }

    public function update(Request $request, User $teacher): JsonResponse
    {
        abort_unless($teacher->isTeacher(), 404);
        $this->authorize('update', $teacher);

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'email' => ['sometimes', 'email', Rule::unique('users', 'email')->ignore($teacher)],
            'phone' => 'nullable|string|max:20|regex:/^[\+]?[\d\s\-\(\)]{7,20}$/',
        ]);

        $teacher->update($validated);

        return response()->json(['data' => $teacher]);
    }

    public function destroy(User $teacher): JsonResponse
    {
        abort_unless($teacher->isTeacher(), 404);
        $this->authorize('delete', $teacher);

        $teacher->delete();

        return response()->json(['message' => 'Teacher deleted successfully']);
    }
}
