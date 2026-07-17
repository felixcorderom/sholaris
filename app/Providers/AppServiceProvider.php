<?php

namespace App\Providers;

use App\Http\Responses\LoginResponse;
use App\Models\AttendanceRecord;
use App\Models\Course;
use App\Models\Grade;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use App\Observers\AcademicAuditObserver;
use App\Observers\CourseObserver;
use App\Observers\GradeObserver;
use App\Observers\StudentObserver;
use App\Observers\SubjectObserver;
use App\Observers\UserObserver;
use App\Support\CurrentSchool;
use Filament\Http\Responses\Auth\Contracts\LoginResponse as LoginResponseContract;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\PermissionServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->register(PermissionServiceProvider::class);
        $this->app->bind(LoginResponseContract::class, LoginResponse::class);
        $this->app->singleton(CurrentSchool::class);
    }

    public function boot(): void
    {
        Paginator::useBootstrap();

        User::observe(UserObserver::class);
        Grade::observe(GradeObserver::class);
        Grade::observe(AcademicAuditObserver::class);
        AttendanceRecord::observe(AcademicAuditObserver::class);
        Subject::observe(SubjectObserver::class);
        Student::observe(StudentObserver::class);
        Course::observe(CourseObserver::class);
    }
}
