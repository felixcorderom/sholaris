<?php

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * Encrypts the teachers' health data (diseases, treatment) already stored in
 * plain text, now that the User model casts both fields as 'encrypted'.
 * Values that already decrypt are left alone, so it is safe to re-run.
 */
return new class extends Migration
{
    private const COLUMNS = ['diseases', 'treatment'];

    public function up(): void
    {
        $this->rewrite(fn (string $value): string => $this->isEncrypted($value) ? $value : Crypt::encryptString($value));
    }

    public function down(): void
    {
        $this->rewrite(fn (string $value): string => $this->isEncrypted($value) ? Crypt::decryptString($value) : $value);
    }

    private function rewrite(callable $transform): void
    {
        DB::table('users')
            ->where(fn ($query) => $query->whereNotNull('diseases')->orWhereNotNull('treatment'))
            ->orderBy('id')
            ->select(['id', ...self::COLUMNS])
            ->chunkById(200, function ($users) use ($transform) {
                foreach ($users as $user) {
                    $changes = [];

                    foreach (self::COLUMNS as $column) {
                        if ($user->{$column} !== null && $user->{$column} !== '') {
                            $changes[$column] = $transform($user->{$column});
                        }
                    }

                    if ($changes) {
                        DB::table('users')->where('id', $user->id)->update($changes);
                    }
                }
            });
    }

    private function isEncrypted(string $value): bool
    {
        try {
            Crypt::decryptString($value);

            return true;
        } catch (DecryptException) {
            return false;
        }
    }
};
