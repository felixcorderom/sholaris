<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('teachers', function (Blueprint $table) {
            $table->string('id_number')->nullable()->after('phone');
            $table->string('province')->nullable()->after('id_number');
            $table->string('canton')->nullable()->after('province');
            $table->string('district')->nullable()->after('canton');
            $table->text('address')->nullable()->after('district');
        });
    }

    public function down(): void
    {
        Schema::table('teachers', function (Blueprint $table) {
            $table->dropColumn(['id_number', 'province', 'canton', 'district', 'address']);
        });
    }
};
