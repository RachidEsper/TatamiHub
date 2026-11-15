<?php

namespace Database\Seeders;

use App\Models\ClassSession;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Horarios precargados, tomados de los datos del frontend de demostración
 * (src/services/mockData.js). Las fechas son relativas al día en que se ejecuta.
 * Si ya hay clases cargadas, no hace nada.
 */
class ClassSessionSeeder extends Seeder
{
    public function run(): void
    {
        if (ClassSession::query()->exists()) {
            $this->command?->info('Ya hay clases cargadas: no se agregan horarios.');

            return;
        }

        // [días desde hoy, inicio, fin, disciplina, instructor, cupo]
        $schedule = [
            [1, '19:00', '20:30', 'Brazilian Jiu-Jitsu', 'Martín Ríos', 8],
            [2, '18:00', '19:30', 'Brazilian Jiu-Jitsu', 'Martín Ríos', 8],
            [3, '19:00', '20:00', 'Boxeo', 'Paula Méndez', 3],
            [3, '17:00', '18:15', 'MMA', 'Martín Ríos', 6],
            [4, '18:00', '19:30', 'Muay Thai', 'Diego Salas', 10],
            [4, '18:30', '19:45', 'MMA', 'Diego Salas', 7],
            [5, '19:00', '20:30', 'Brazilian Jiu-Jitsu', 'Martín Ríos', 10],
            [6, '17:00', '18:00', 'Boxeo', 'Paula Méndez', 8],
            [7, '18:00', '19:30', 'Muay Thai', 'Diego Salas', 9],
            [8, '20:00', '21:15', 'MMA', 'Diego Salas', 9],
        ];

        foreach ($schedule as [$days, $start, $end, $discipline, $instructor, $capacity]) {
            $date = today()->addDays($days);

            ClassSession::create([
                'discipline' => $discipline,
                'instructor' => $instructor,
                'starts_at' => $date->copy()->setTimeFromTimeString($start),
                'ends_at' => $date->copy()->setTimeFromTimeString($end),
                'capacity' => $capacity,
            ]);
        }

        // Ejemplo de clase completa: Boxeo (cupo 3) con tres alumnos que no son Lucía.
        $fullClass = ClassSession::query()->where('discipline', 'Boxeo')->where('capacity', 3)->first();
        $students = User::query()
            ->whereIn('email', ['mateo.torres@example.com', 'valentina.silva@example.com', 'tomas.gomez@example.com'])
            ->get();

        foreach ($students as $student) {
            $fullClass->bookings()->firstOrCreate(['user_id' => $student->id]);
        }
    }
}
