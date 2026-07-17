<?php

namespace Database\Seeders;

use App\Models\Event;
use Illuminate\Database\Seeder;

class DashboardDataSeeder extends Seeder
{
    public function run(): void
    {
        $events = [
            ['title' => 'Inicio de Clases', 'description' => 'Bienvenida a estudiantes y profesores', 'event_date' => now()->addDays(7), 'event_time' => '07:00:00', 'type' => 'general'],
            ['title' => 'Reunion de Padres', 'description' => 'Primera reunion del trimestre', 'event_date' => now()->addDays(14), 'event_time' => '14:00:00', 'type' => 'academico'],
            ['title' => 'Torneo Deportivo', 'description' => 'Competencias intercolegiales', 'event_date' => now()->addDays(21), 'event_time' => '08:00:00', 'type' => 'deportivo'],
            ['title' => 'Festival Cultural', 'description' => 'Presentaciones artisticas', 'event_date' => now()->addDays(30), 'event_time' => '09:00:00', 'type' => 'cultural'],
            ['title' => 'Examenes Trimestrales', 'description' => 'Periodo de evaluaciones', 'event_date' => now()->addDays(45), 'event_time' => '07:30:00', 'type' => 'academico'],
        ];

        foreach ($events as $event) {
            Event::create($event);
        }
    }
}
