<?php

namespace App\Listeners;

use App\Events\StudentCreated;
use Illuminate\Support\Facades\Log;

/**
 * Records that a student was created. It only writes to the log, so it runs
 * synchronously: queueing it would add a job per student for one line.
 * Personal data (the student's name) is left out of the log on purpose.
 */
class SendStudentWelcomeNotification
{
    public function handle(StudentCreated $event): void
    {
        Log::info('Nuevo estudiante registrado', [
            'student_id' => $event->student->id,
            'school_id' => $event->student->school_id,
            'course_id' => $event->student->course_id,
        ]);
    }
}
