<?php

namespace App\Events;

use App\Models\User;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TeacherCreated
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public User $teacher;

    public function __construct(User $teacher)
    {
        $this->teacher = $teacher;
    }
}
