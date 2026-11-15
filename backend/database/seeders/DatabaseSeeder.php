<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     * Primero los usuarios: ClassSessionSeeder los usa para el ejemplo de clase completa.
     */
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            ClassSessionSeeder::class,
        ]);
    }
}
