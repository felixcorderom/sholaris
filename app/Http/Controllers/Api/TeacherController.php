<?php

namespace App\Http\Controllers\Api;

use App\Events\TeacherCreated;
use App\Http\Controllers\Controller;
use App\Http\Resources\TeacherResource;
use App\Models\Course;
use App\Models\Subject;
use App\Models\User;
use App\Support\CurrentSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class TeacherController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', User::class);

        $schoolId = app(CurrentSchool::class)->requireId();
        $query = $this->teachersInSchool($schoolId)->with($this->schoolRelations($schoolId));

        if ($request->has('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                // ilike: Postgres' like is case-sensitive.
                $q->where('name', 'ilike', "%{$search}%")
                    ->orWhere('email', 'ilike', "%{$search}%");
            });
        }

        $teachers = $query->orderBy('id')
            ->paginate(max(1, min($request->integer('per_page', 15), 100)))
            ->through(fn (User $teacher) => TeacherResource::make($teacher)->resolve($request));

        return response()->json(['data' => $teachers]);
    }

    public function show(User $teacher): JsonResponse
    {
        abort_unless($teacher->isTeacher(), 404);
        $this->authorize('view', $teacher);
        $schoolId = app(CurrentSchool::class)->requireId();
        abort_unless($this->teachersInSchool($schoolId)->whereKey($teacher->id)->exists(), 403);

        return TeacherResource::make($teacher->load($this->schoolRelations($schoolId)))->response();
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', User::class);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', Rule::unique('users', 'email')],
            // id_number is the login username, so a teacher created without it could never sign in.
            'id_number' => ['required', 'string', 'max:50', Rule::unique('users', 'id_number')],
            'phone' => 'nullable|string|max:20|regex:/^[\+]?[\d\s\-\(\)]{7,20}$/',
            // Same policy as `php artisan create-admin`.
            'password' => 'required|string|min:12|max:72',
        ]);

        $validated['school_id'] = app(CurrentSchool::class)->requireId();

        $teacher = DB::transaction(function () use ($validated): User {
            $teacher = User::create($validated);
            $teacher->assignRole('teacher');

            // Same as the admin panel (CreateTeacher::afterCreate): the school_user
            // pivot is what multi-school screens such as SchoolSelector read.
            $teacher->schools()->syncWithoutDetaching([$validated['school_id']]);

            return $teacher;
        });

        // After the commit, like the admin panel (CreateTeacher::afterCreate),
        // so queued listeners never see an uncommitted or rolled-back teacher.
        TeacherCreated::dispatch($teacher);

        return TeacherResource::make($teacher)->response()->setStatusCode(201);
    }

    public function update(Request $request, User $teacher): JsonResponse
    {
        abort_unless($teacher->isTeacher(), 404);
        $this->authorize('update', $teacher);
        $schoolId = app(CurrentSchool::class)->requireId();
        abort_unless($this->teachersInSchool($schoolId)->whereKey($teacher->id)->exists(), 403);

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'email' => ['sometimes', 'email', Rule::unique('users', 'email')->ignore($teacher)],
            'id_number' => ['sometimes', 'string', 'max:50', Rule::unique('users', 'id_number')->ignore($teacher)],
            'phone' => 'nullable|string|max:20|regex:/^[\+]?[\d\s\-\(\)]{7,20}$/',
        ]);

        $teacher->update($validated);

        return TeacherResource::make($teacher)->response();
    }

    public function destroy(User $teacher): JsonResponse
    {
        abort_unless($teacher->isTeacher(), 404);
        $this->authorize('delete', $teacher);
        $schoolId = app(CurrentSchool::class)->requireId();
        abort_unless($this->teachersInSchool($schoolId)->whereKey($teacher->id)->exists(), 403);

        // A teacher who also works at another school is only unlinked from
        // this one; the account is deleted only when this is its last school.
        $otherSchoolIds = $teacher->schools()->whereKeyNot($schoolId)->pluck('schools.id')
            ->when($teacher->school_id && $teacher->school_id !== $schoolId, fn ($ids) => $ids->push($teacher->school_id))
            ->unique()
            ->values();

        if ($otherSchoolIds->isEmpty()) {
            $teacher->delete();

            return response()->json(['message' => 'Teacher deleted successfully']);
        }

        DB::transaction(function () use ($teacher, $schoolId, $otherSchoolIds) {
            $teacher->schools()->detach($schoolId);

            // Leave this school's subjects unassigned; SubjectObserver drops
            // the matching course_user rows.
            Subject::where('school_id', $schoolId)->where('teacher_id', $teacher->id)
                ->get()
                ->each(fn (Subject $subject) => $subject->update(['teacher_id' => null]));

            DB::table('course_user')
                ->where('user_id', $teacher->id)
                ->whereIn('course_id', Course::where('school_id', $schoolId)->select('id'))
                ->delete();

            if ($teacher->school_id === $schoolId) {
                $teacher->update(['school_id' => $otherSchoolIds->first()]);
            }
        });

        return response()->json(['message' => 'Teacher removed from this school']);
    }

    private function teachersInSchool(int $schoolId): Builder
    {
        return User::role('teacher')->where(fn (Builder $query) => $query
            ->where('school_id', $schoolId)
            ->orWhereHas('schools', fn (Builder $schools) => $schools->whereKey($schoolId)));
    }

    private function schoolRelations(int $schoolId): array
    {
        return [
            'subjects' => fn ($query) => $query->where('subjects.school_id', $schoolId),
            'courses' => fn ($query) => $query->where('courses.school_id', $schoolId),
        ];
    }
}
