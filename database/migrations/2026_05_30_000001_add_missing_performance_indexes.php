<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // course_user: user_id lookups and (user_id, role) compound for teacher filtering
        Schema::table('course_user', function (Blueprint $table) {
            $table->index('user_id', 'course_user_user_id_idx');
            $table->index(['user_id', 'role'], 'course_user_user_role_idx');
        });

        // subjects: course_id used in joins and whereIn queries
        Schema::table('subjects', function (Blueprint $table) {
            $table->index('course_id', 'subjects_course_id_idx');
            $table->index('teacher_id', 'subjects_teacher_id_idx');
        });

        // grades: teacher_id used in count queries from widgets
        Schema::table('grades', function (Blueprint $table) {
            $table->index('teacher_id', 'grades_teacher_id_idx');
            $table->index('student_id', 'grades_student_id_idx');
        });

        // attendances: student_id used in filters
        Schema::table('attendances', function (Blueprint $table) {
            $table->index('student_id', 'attendances_student_id_idx');
        });

        // school_user: user_id used in whereIn lookups
        Schema::table('school_user', function (Blueprint $table) {
            $table->index('user_id', 'school_user_user_id_idx');
        });
    }

    public function down(): void
    {
        Schema::table('course_user', function (Blueprint $table) {
            $table->dropIndex('course_user_user_id_idx');
            $table->dropIndex('course_user_user_role_idx');
        });
        Schema::table('subjects', function (Blueprint $table) {
            $table->dropIndex('subjects_course_id_idx');
            $table->dropIndex('subjects_teacher_id_idx');
        });
        Schema::table('grades', function (Blueprint $table) {
            $table->dropIndex('grades_teacher_id_idx');
            $table->dropIndex('grades_student_id_idx');
        });
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropIndex('attendances_student_id_idx');
        });
        Schema::table('school_user', function (Blueprint $table) {
            $table->dropIndex('school_user_user_id_idx');
        });
    }
};
