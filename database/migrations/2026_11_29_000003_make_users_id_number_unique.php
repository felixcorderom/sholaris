<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * id_number is the login username (App\Livewire\Auth\Login and the API
     * token endpoint look users up by it), so two accounts must never share
     * one. The index covers soft-deleted users too: a deleted teacher who
     * comes back should be restored, not re-created under the same number.
     */
    public function up(): void
    {
        // Blank strings would collide with each other under the unique index.
        DB::table('users')
            ->whereNotNull('id_number')
            ->whereRaw("trim(id_number) = ''")
            ->update(['id_number' => null]);

        DB::table('users')
            ->whereNotNull('id_number')
            ->update(['id_number' => DB::raw('trim(id_number)')]);

        $duplicates = DB::table('users')
            ->select('id_number', DB::raw('count(*) as total'))
            ->whereNotNull('id_number')
            ->groupBy('id_number')
            ->havingRaw('count(*) > 1')
            ->pluck('total', 'id_number');

        if ($duplicates->isNotEmpty()) {
            throw new RuntimeException(
                'No se puede hacer único users.id_number: hay identificaciones repetidas ('
                .$duplicates->keys()->implode(', ')
                .'). Corrígelas manualmente y vuelve a ejecutar la migración.'
            );
        }

        Schema::table('users', function (Blueprint $table) {
            $table->unique('id_number', 'users_id_number_unique');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique('users_id_number_unique');
        });
    }
};
