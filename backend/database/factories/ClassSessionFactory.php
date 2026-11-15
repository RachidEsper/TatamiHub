<?php

namespace Database\Factories;

use App\Models\ClassSession;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClassSession>
 */
class ClassSessionFactory extends Factory
{
    /**
     * Por defecto crea una clase futura (dentro de 3 días) de una hora.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $start = now()->addDays(3)->setTime(18, 0);

        return [
            'discipline' => fake()->randomElement(['Brazilian Jiu-Jitsu', 'Boxeo', 'Muay Thai', 'MMA']),
            'instructor' => fake()->name(),
            'starts_at' => $start,
            'ends_at' => $start->copy()->addHour(),
            'capacity' => 10,
        ];
    }

    /** Clase que empieza dentro de la cantidad de minutos indicada. */
    public function startingIn(int $minutes): static
    {
        return $this->state(function () use ($minutes) {
            $start = now()->addMinutes($minutes)->startOfMinute();

            return ['starts_at' => $start, 'ends_at' => $start->copy()->addHour()];
        });
    }
}
