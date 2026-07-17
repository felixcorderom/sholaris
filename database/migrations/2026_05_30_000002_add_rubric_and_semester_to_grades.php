<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('grades', function (Blueprint $table) {
            $table->foreignId('rubric_id')
                ->nullable()
                ->after('school_id')
                ->constrained('evaluation_rubrics')
                ->nullOnDelete();

            $table->foreignId('semester_id')
                ->nullable()
                ->after('rubric_id')
                ->constrained('semesters')
                ->nullOnDelete();

            $table->index('rubric_id', 'grades_rubric_id_idx');
            $table->index('semester_id', 'grades_semester_id_idx');
        });
    }

    public function down(): void
    {
        Schema::table('grades', function (Blueprint $table) {
            $table->dropForeign(['rubric_id']);
            $table->dropForeign(['semester_id']);
            $table->dropIndex('grades_rubric_id_idx');
            $table->dropIndex('grades_semester_id_idx');
            $table->dropColumn(['rubric_id', 'semester_id']);
        });
    }
};
