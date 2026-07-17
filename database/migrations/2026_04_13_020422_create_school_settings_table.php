<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_settings', function (Blueprint $table) {
            $table->id();
            // Información básica
            $table->string('name');
            $table->string('logo_path')->nullable();

            // Ubicación
            $table->string('regional_direction')->nullable();
            $table->string('province')->nullable();
            $table->string('canton')->nullable();
            $table->string('district')->nullable();
            $table->text('address')->nullable();

            // Personal directivo
            $table->string('director_name')->nullable();
            $table->string('assistant_director_name')->nullable();

            // Contacto
            $table->string('phone')->nullable();
            $table->string('email')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_settings');
    }
};
