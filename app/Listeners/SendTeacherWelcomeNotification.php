<?php

namespace App\Listeners;

use App\Events\TeacherCreated;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

class SendTeacherWelcomeNotification implements ShouldQueue
{
    use InteractsWithQueue;

    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(TeacherCreated $event): void
    {
        $teacher = $event->teacher;

        // Log the teacher creation
        Log::info('Nuevo profesor registrado', [
            'teacher_id' => $teacher->id,
            'name' => $teacher->name,
            'email' => $teacher->email,
            'school_id' => $teacher->school_id,
        ]);

        // Future: Send welcome email to teacher
        // Mail::to($teacher->email)->send(new TeacherWelcomeEmail($teacher));
    }
}
