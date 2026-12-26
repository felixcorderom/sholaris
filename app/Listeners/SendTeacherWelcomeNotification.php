<?php

namespace App\Listeners;

use App\Events\TeacherCreated;
use Illuminate\Support\Facades\Log;

/**
 * Records that a teacher account was created. It only writes to the log, so it
 * runs synchronously: queueing it would add a job per teacher for one line.
 * Personal data (name, email) is left out of the log on purpose.
 */
class SendTeacherWelcomeNotification
{
    public function handle(TeacherCreated $event): void
    {
        Log::info('Nuevo docente registrado', [
            'teacher_id' => $event->teacher->id,
            'school_id' => $event->teacher->school_id,
        ]);
    }
}
