<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->foreignId('teacher_id')->constrained()->cascadeOnDelete();
            $table->decimal('grade', 5, 2); // nota de 0 a 100
            $table->string('period')->nullable(); // I trimestre, II trimestre, etc.
            $table->date('grade_date');
            $table->text('comments')->nullable();
            $table->timestamps();

            $table->index(['student_id', 'subject_id']);
            $table->index('grade_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grades');
    }
};
