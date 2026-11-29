<?php

use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Models\Role;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('scholaris:create-admin', function (): int {
    $role = Role::where('name', 'super_admin')->where('guard_name', 'web')->first();

    if (! $role) {
        $this->error('Ejecuta php artisan db:seed para inicializar los roles.');

        return 1;
    }

    $data = Validator::make([
        'name' => $this->ask('Nombre'),
        'email' => $this->ask('Correo electrónico'),
        'id_number' => $this->ask('Número de identificación'),
        'school' => $this->ask('Nombre del centro educativo'),
        'password' => $this->secret('Contraseña (mínimo 12 caracteres)'),
    ], [
        'name' => ['required', 'string', 'max:255'],
        'email' => ['required', 'email', 'max:255', 'unique:users,email'],
        'id_number' => ['required', 'string', 'max:255', 'unique:users,id_number'],
        'school' => ['required', 'string', 'max:255'],
        'password' => ['required', 'string', 'min:12', 'max:72'],
    ]);

    if ($data->fails()) {
        foreach ($data->errors()->all() as $error) {
            $this->error($error);
        }

        return 1;
    }

    DB::transaction(function () use ($data, $role): void {
        $school = School::firstOrCreate(['name' => $data->validated()['school']]);
        User::create($data->safe()->only(['name', 'email', 'id_number', 'password']) + [
            'school_id' => $school->id,
        ])->assignRole($role);
    });
    $this->info('Cuenta de superadministración creada.');

    return 0;
})->purpose('Crear una cuenta de superadministración');
