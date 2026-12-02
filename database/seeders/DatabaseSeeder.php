<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Roles y permisos, y luego los datos reales de ASEIS (alternativas A y B con sus cotizaciones).
        $this->call([RbacSeeder::class, BloqueASeeder::class]);
    }
}
