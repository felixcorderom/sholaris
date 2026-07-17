<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Postgres (unlike SQLite) refuses to drop a table that still has live FK
     * constraints pointing at it, so those need to be dropped first. subjects'
     * constraint is recreated against `users` by the next migration; course_teacher
     * is dropped outright later on. grades.teacher_id has no later fix-up, so its
     * FK is repointed at `users` here to match Grade::teacher().
     */
    public function up(): void
    {
        Schema::table('subjects', function (Blueprint $table) {
            $table->dropForeign(['teacher_id']);
        });

        Schema::table('course_teacher', function (Blueprint $table) {
            $table->dropForeign(['teacher_id']);
        });

        Schema::table('grades', function (Blueprint $table) {
            $table->dropForeign(['teacher_id']);
        });

        Schema::dropIfExists('teachers');

        Schema::table('grades', function (Blueprint $table) {
            $table->foreign('teacher_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        //
    }
};
