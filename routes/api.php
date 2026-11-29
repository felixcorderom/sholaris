<?php

use App\Http\Controllers\Api\AuthTokenController;
use App\Http\Controllers\Api\StudentController;
use App\Http\Controllers\Api\TeacherController;
use App\Models\Course;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use App\Support\CurrentSchool;
use Illuminate\Support\Facades\Route;

Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'timestamp' => now()->toIso8601String(),
        'version' => config('app.version', '1.0.0'),
    ]);
});

Route::post('/token', [AuthTokenController::class, 'store'])->middleware('throttle:5,1');

Route::middleware(['auth:sanctum', 'throttle:60,1'])->group(function () {
    Route::delete('/token', [AuthTokenController::class, 'destroy']);
    Route::apiResource('students', StudentController::class)
        ->only(['index', 'show', 'store', 'update', 'destroy']);

    Route::apiResource('teachers', TeacherController::class)
        ->only(['index', 'show', 'store', 'update', 'destroy']);

    Route::get('/stats', function (CurrentSchool $currentSchool) {
        $schoolId = $currentSchool->requireId();

        return response()->json([
            'data' => [
                'students' => Student::where('school_id', $schoolId)->count(),
                'teachers' => User::role('teacher')
                    ->where(fn ($query) => $query
                        ->where('school_id', $schoolId)
                        ->orWhereHas('schools', fn ($schools) => $schools->whereKey($schoolId)))
                    ->count(),
                'courses' => Course::where('school_id', $schoolId)->count(),
                'subjects' => Subject::where('school_id', $schoolId)->count(),
            ],
        ]);
    });
});
