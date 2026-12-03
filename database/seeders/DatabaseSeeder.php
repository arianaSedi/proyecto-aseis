<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        // Roles y permisos, alternativas y cotizaciones de ASEIS, y cuenta del docente.
        $this->call([
            RbacSeeder::class,
            BloqueASeeder::class,
            AdminDocenteSeeder::class,
        ]);

        // Datos contables: los reales si el archivo privado existe; si no, datos de demostración.
        if (Storage::disk('local')->exists('bloque-b.json')) {
            Artisan::call('aseis:importar-bloque-b');
            $this->command?->info(trim(Artisan::output()));
        } else {
            $this->call(DemoContableSeeder::class);
        }
    }
}