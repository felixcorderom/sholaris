<?php

namespace App\Providers;

use App\Exceptions\BusinessRuleException;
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
use App\Support\PassingGrade;
use Filament\Http\Responses\Auth\Contracts\LoginResponse as LoginResponseContract;
use Filament\Notifications\Notification;
use Filament\Support\Facades\FilamentIcon;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\PermissionServiceProvider;
use Throwable;

use function Livewire\on;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->register(PermissionServiceProvider::class);
        $this->app->bind(LoginResponseContract::class, LoginResponse::class);
        $this->app->singleton(CurrentSchool::class);
        $this->app->scoped(PassingGrade::class);
    }

    public function boot(): void
    {
        Paginator::useBootstrap();

        FilamentIcon::register([
            'panels::sidebar.expand-button' => view('filament.sidebar-expand-icon'),
        ]);

        // Business-rule violations thrown from model hooks inside any Livewire /
        // Filament action (create, edit, table and modal actions) are shown as a
        // notification instead of a 500 page. Filament has already rolled back
        // its transaction by the time the exception reaches this hook, and
        // modals stay open with the user's input.
        on('exception', function ($component, Throwable $e, callable $stopPropagation): void {
            if (! $e instanceof BusinessRuleException) {
                return;
            }

            Notification::make()
                ->danger()
                ->title('No se pudo guardar')
                ->body($e->getMessage())
                ->send();

            $stopPropagation();
        });

        User::observe(UserObserver::class);
        Grade::observe(GradeObserver::class);
        Grade::observe(AcademicAuditObserver::class);
        AttendanceRecord::observe(AcademicAuditObserver::class);
        Subject::observe(SubjectObserver::class);
        Student::observe(StudentObserver::class);
        Course::observe(CourseObserver::class);
    }
}
