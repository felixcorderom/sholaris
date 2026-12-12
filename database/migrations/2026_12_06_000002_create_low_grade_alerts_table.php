<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row per student, subject and semester whose complete final grade was
 * reported as below the passing grade, so the admins are alerted only once.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('low_grade_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->foreignId('semester_id')->constrained()->cascadeOnDelete();
            $table->decimal('final_grade', 5, 2);
            $table->timestamps();

            $table->unique(['student_id', 'subject_id', 'semester_id'], 'low_grade_alerts_student_subject_semester_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('low_grade_alerts');
    }
};
