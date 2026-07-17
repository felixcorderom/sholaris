<?php

namespace App\Listeners;

use App\Events\StudentCreated;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

class SendStudentWelcomeNotification implements ShouldQueue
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
    public function handle(StudentCreated $event): void
    {
        $student = $event->student;

        // Log the student creation
        Log::info('Nuevo estudiante registrado', [
            'student_id' => $student->id,
            'name' => $student->first_name.' '.$student->last_name,
            'school_id' => $student->school_id,
            'course_id' => $student->course_id,
        ]);

        // Future: Send email to parent
        // Mail::to($student->parent_email)->send(new StudentWelcomeEmail($student));
    }
}
