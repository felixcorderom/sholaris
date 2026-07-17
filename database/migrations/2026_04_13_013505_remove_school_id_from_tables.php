<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * No-op: the create-table migrations for teachers/students/courses/subjects
     * used to add a `school_id` FK here that referenced a `schools` table which
     * didn't exist yet (it's created 14 days later). This migration dropped that
     * dead column again a day after. Both sides were removed once the `schools`
     * table gained a proper, correctly-ordered `school_id` column later on.
     */
    public function up(): void
    {
        //
    }

    public function down(): void
    {
        //
    }
};
