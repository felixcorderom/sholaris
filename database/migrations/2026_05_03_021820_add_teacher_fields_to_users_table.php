<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('birth_place')->nullable()->after('specialty');
            $table->date('birth_date')->nullable()->after('birth_place');
            $table->string('sex')->nullable()->after('birth_date');
            $table->string('nationality')->nullable()->after('sex');
            $table->string('position')->nullable()->after('nationality');
            $table->string('professional_group')->nullable()->after('position');
            $table->string('academic_degree')->nullable()->after('professional_group');
            $table->boolean('colypro_member')->nullable()->after('academic_degree');
            $table->text('emergency_contact')->nullable()->after('colypro_member');
            $table->text('diseases')->nullable()->after('emergency_contact');
            $table->text('treatment')->nullable()->after('diseases');
            $table->text('union_memberships')->nullable()->after('treatment');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'birth_place', 'birth_date', 'sex', 'nationality', 'position',
                'professional_group', 'academic_degree', 'colypro_member',
                'emergency_contact', 'diseases', 'treatment', 'union_memberships',
            ]);
        });
    }
};
