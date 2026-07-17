<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->string('grade')->nullable()->after('name'); // Primero, Segundo, etc.
            $table->integer('number')->nullable()->after('grade'); // 1, 2, 3...
            $table->foreignId('advisor_id')->nullable()->after('number')->constrained('users')->nullOnDelete();
            // Mantenemos 'name' por compatibilidad pero será generado automáticamente
        });
    }

    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->dropForeign(['advisor_id']);
            $table->dropColumn(['grade', 'number', 'advisor_id']);
        });
    }
};
