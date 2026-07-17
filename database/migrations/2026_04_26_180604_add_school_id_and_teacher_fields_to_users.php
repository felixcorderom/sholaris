<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('school_id')->nullable()->constrained()->nullOnDelete();
            $table->string('phone')->nullable()->after('email');
            $table->string('id_number')->nullable()->after('phone');
            $table->string('province')->nullable()->after('id_number');
            $table->string('canton')->nullable()->after('province');
            $table->string('district')->nullable()->after('canton');
            $table->text('address')->nullable()->after('district');
            $table->string('profile_photo_path')->nullable()->after('address');
            $table->text('bio')->nullable()->after('profile_photo_path');
            $table->string('specialty')->nullable()->after('bio');
            $table->softDeletes()->after('updated_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['school_id']);
            $table->dropColumns([
                'school_id', 'phone', 'id_number', 'province', 'canton',
                'district', 'address', 'profile_photo_path', 'bio', 'specialty',
            ]);
        });
    }
};
