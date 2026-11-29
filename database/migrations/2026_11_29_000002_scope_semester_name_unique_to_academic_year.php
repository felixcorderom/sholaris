<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Semester names ("I Semestre", "II Semestre") repeat every academic year,
     * so they must be unique within a school's academic year, not across the
     * school's whole history. The old (school_id, name) index made it
     * impossible to create the second year's semesters.
     */
    public function up(): void
    {
        Schema::table('semesters', function (Blueprint $table) {
            $table->dropUnique(['school_id', 'name']);
            $table->unique(['school_id', 'academic_year_id', 'name'], 'semesters_school_year_name_unique');
        });
    }

    public function down(): void
    {
        Schema::table('semesters', function (Blueprint $table) {
            $table->dropUnique('semesters_school_year_name_unique');
            $table->unique(['school_id', 'name']);
        });
    }
};
