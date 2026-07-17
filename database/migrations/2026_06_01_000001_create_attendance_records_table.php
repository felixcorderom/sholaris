<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('teacher_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('semester_id')->nullable()->constrained()->nullOnDelete();
            $table->date('date');
            $table->unsignedTinyInteger('lessons')->default(1);
            $table->unsignedTinyInteger('ausencia_injustificada')->default(0);
            $table->unsignedTinyInteger('ausencia_justificada')->default(0);
            $table->unsignedTinyInteger('tardia_injustificada')->default(0);
            $table->unsignedTinyInteger('tardia_justificada')->default(0);
            $table->unsignedTinyInteger('escape')->default(0);
            $table->text('comments')->nullable();
            $table->timestamps();

            $table->unique(['student_id', 'subject_id', 'date'], 'att_rec_unique');
            $table->index(['subject_id', 'date'], 'att_rec_subject_date_idx');
            $table->index(['student_id', 'semester_id'], 'att_rec_student_semester_idx');
            $table->index(['course_id', 'date'], 'att_rec_course_date_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_records');
    }
};
