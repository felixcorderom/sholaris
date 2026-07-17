<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Rubrics used to be free-form (any name, scoped only to course+semester).
     * The new fixed-category-per-subject workflow requires a subject_id that
     * old rows never had, so this clears the table rather than backfilling
     * data that predates any real grading period.
     */
    public function up(): void
    {
        Schema::table('evaluation_rubrics', function (Blueprint $table) {
            $table->dropUnique('rubric_course_semester_name_unique');
        });

        DB::table('evaluation_rubrics')->delete();

        Schema::table('evaluation_rubrics', function (Blueprint $table) {
            $table->foreignId('subject_id')->after('semester_id')->constrained()->cascadeOnDelete();
            $table->decimal('passing_grade', 5, 2)->default(70)->after('percentage');
            $table->unique(['course_id', 'semester_id', 'subject_id', 'name'], 'rubric_course_semester_subject_name_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('evaluation_rubrics', function (Blueprint $table) {
            $table->dropUnique('rubric_course_semester_subject_name_unique');
            $table->dropForeign(['subject_id']);
            $table->dropColumn(['subject_id', 'passing_grade']);
            $table->unique(['course_id', 'semester_id', 'name'], 'rubric_course_semester_name_unique');
        });
    }
};
