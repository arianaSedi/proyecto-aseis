<?php

namespace Database\Seeders;

use App\Models\Permiso;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RbacSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $ids = [];
            foreach (Permiso::CATALOGO as $codigo => $nombre) {
                $ids[$codigo] = Permiso::firstOrCreate(['codigo' => $codigo], ['nombre' => $nombre])->id;
            }

            $roles = [
                Role::ADMINISTRADOR => ['Administrador', array_keys($ids)],
                'encargado_registro' => ['Encargado de registro', [
                    'alternativas.ver', 'alternativas.crear', 'alternativas.editar',
                    'cotizaciones.ver', 'cotizaciones.crear', 'cotizaciones.editar',
                ]],
                'evaluador_economico' => ['Evaluador económico', [
                    'alternativas.ver', 'cotizaciones.ver',
                    'matematica.ver', 'matematica.calcular', 'evaluacion.ver', 'evaluacion.calcular',
                    'depreciacion.ver', 'depreciacion.calcular', 'impuestos.ver', 'impuestos.calcular',
                    'reemplazo.ver', 'reemplazo.calcular',
                ]],
            ];

            foreach ($roles as $codigo => [$nombre, $permisos]) {
                $rol = Role::firstOrCreate(['codigo' => $codigo], ['nombre' => $nombre]);
                // La matriz inicial solo se aplica al crear el rol, incluso si después queda vacío.
                if ($rol->wasRecentlyCreated) {
                    $rol->permisos()->attach(array_map(fn ($permiso) => $ids[$permiso], $permisos));
                }
            }
        }, attempts: 3);
    }
}
