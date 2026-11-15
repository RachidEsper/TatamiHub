<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Usuarios de demostración (datos ficticios). Usa firstOrCreate: si el correo
 * ya existe no lo modifica, así que se puede ejecutar varias veces.
 * Contraseña de todos: "password".
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            ['name' => 'Administración Academia Norte', 'email' => 'admin@tatamihub.test', 'role' => User::ROLE_ADMIN],
            ['name' => 'Lucía Fernández', 'email' => 'lucia.fernandez@example.com', 'role' => User::ROLE_ALUMNO],
            ['name' => 'Mateo Torres', 'email' => 'mateo.torres@example.com', 'role' => User::ROLE_ALUMNO],
            ['name' => 'Valentina Silva', 'email' => 'valentina.silva@example.com', 'role' => User::ROLE_ALUMNO],
            ['name' => 'Tomás Gómez', 'email' => 'tomas.gomez@example.com', 'role' => User::ROLE_ALUMNO],
        ];

        foreach ($users as $data) {
            User::firstOrCreate(
                ['email' => $data['email']],
                [...$data, 'password' => 'password', 'email_verified_at' => now()],
            );
        }
    }
}
