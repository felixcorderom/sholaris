<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assessments', function (Blueprint $table) {
            $table->foreignId('rubric_id')->nullable()->after('semester_id')
                ->constrained('evaluation_rubrics')->cascadeOnDelete();
        });

        // Backfill any assessments created before this column existed. Every
        // assessment so far was created under the "Pruebas" component, since
        // that was the only registro-de-* page wired up at the time.
        DB::table('assessments')->whereNull('rubric_id')->orderBy('id')->each(function ($assessment) {
            $rubricId = DB::table('evaluation_rubrics')
                ->where('course_id', $assessment->course_id)
                ->where('subject_id', $assessment->subject_id)
                ->where('semester_id', $assessment->semester_id)
                ->where('name', 'Pruebas')
                ->value('id');

            if ($rubricId) {
                DB::table('assessments')->where('id', $assessment->id)->update(['rubric_id' => $rubricId]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('assessments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('rubric_id');
        });
    }
};
