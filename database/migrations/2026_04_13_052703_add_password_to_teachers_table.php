<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('teachers', function (Blueprint $table) {
            $table->string('password')->nullable()->after('email');
            $table->string('profile_photo_path')->nullable()->after('phone');
            $table->text('bio')->nullable()->after('profile_photo_path');
            $table->string('specialty')->nullable()->after('bio');
            $table->timestamp('email_verified_at')->nullable()->after('password');
            $table->rememberToken()->after('email_verified_at');
        });
    }

    public function down(): void
    {
        Schema::table('teachers', function (Blueprint $table) {
            $table->dropColumn(['password', 'profile_photo_path', 'bio', 'specialty', 'email_verified_at', 'remember_token']);
        });
    }
};
