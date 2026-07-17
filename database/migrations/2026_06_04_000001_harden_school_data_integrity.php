<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('course_teacher');

        Schema::table('school_settings', function (Blueprint $table) {
            $table->unsignedBigInteger('school_id')->nullable()->after('id');
        });

        $defaultSchoolId = DB::table('schools')->value('id');
        if ($defaultSchoolId) {
            DB::table('school_settings')->whereNull('school_id')->update(['school_id' => $defaultSchoolId]);
        }

        Schema::table('school_settings', fn (Blueprint $table) => $table->unique('school_id'));
        Schema::table('semesters', fn (Blueprint $table) => $table->unique(['school_id', 'name']));
        Schema::table('evaluation_rubrics', fn (Blueprint $table) => $table->unique(['course_id', 'semester_id', 'name'], 'rubric_course_semester_name_unique'));
        Schema::table('grades', fn (Blueprint $table) => $table->unique(
            ['student_id', 'subject_id', 'rubric_id', 'semester_id'],
            'grade_student_subject_rubric_semester_unique'
        ));
    }

    public function down(): void
    {
        Schema::table('grades', fn (Blueprint $table) => $table->dropUnique('grade_student_subject_rubric_semester_unique'));
        Schema::table('evaluation_rubrics', fn (Blueprint $table) => $table->dropUnique('rubric_course_semester_name_unique'));
        Schema::table('semesters', fn (Blueprint $table) => $table->dropUnique(['school_id', 'name']));
        Schema::table('school_settings', function (Blueprint $table) {
            $table->dropUnique(['school_id']);
            $table->dropColumn('school_id');
        });
    }
};
