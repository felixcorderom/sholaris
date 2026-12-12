<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The passing grade is an institutional rule set by the school's admin, not
 * something each teacher picks per subject: it now lives in the school's
 * settings (default 70, as before).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('school_settings', function (Blueprint $table) {
            $table->decimal('passing_grade', 5, 2)->default(70)->after('email');
        });
    }

    public function down(): void
    {
        Schema::table('school_settings', function (Blueprint $table) {
            $table->dropColumn('passing_grade');
        });
    }
};
