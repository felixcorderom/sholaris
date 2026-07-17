<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * No-op on Postgres: this fixed a time component that a bare
     * `'date' => 'date'` cast could write into SQLite's loose text storage,
     * breaking updateOrCreate() lookups. Postgres' native `date` column
     * can't have that problem, and the project no longer supports SQLite.
     */
    public function up(): void
    {
        //
    }

    public function down(): void
    {
        // Irreversible: the original time component (always midnight) is not recoverable, nor needed.
    }
};
