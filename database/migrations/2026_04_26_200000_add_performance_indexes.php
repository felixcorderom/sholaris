<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->index('school_id', 'users_school_id_idx');
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->index('school_id', 'courses_school_id_idx');
        });

        Schema::table('students', function (Blueprint $table) {
            $table->index('school_id', 'students_school_id_idx');
        });

        Schema::table('subjects', function (Blueprint $table) {
            $table->index('school_id', 'subjects_school_id_idx');
        });

        Schema::table('attendances', function (Blueprint $table) {
            $table->index('school_id', 'attendances_school_id_idx');
            $table->index('status', 'attendances_status_idx');
        });

        Schema::table('grades', function (Blueprint $table) {
            $table->index('school_id', 'grades_school_id_idx');
            $table->index('grade', 'grades_grade_idx');
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropIndex('users_school_id_idx'));
        Schema::table('courses', fn (Blueprint $t) => $t->dropIndex('courses_school_id_idx'));
        Schema::table('students', fn (Blueprint $t) => $t->dropIndex('students_school_id_idx'));
        Schema::table('subjects', fn (Blueprint $t) => $t->dropIndex('subjects_school_id_idx'));
        Schema::table('attendances', function (Blueprint $t) {
            $t->dropIndex('attendances_school_id_idx');
            $t->dropIndex('attendances_status_idx');
        });
        Schema::table('grades', function (Blueprint $t) {
            $t->dropIndex('grades_school_id_idx');
            $t->dropIndex('grades_grade_idx');
        });
    }
};
