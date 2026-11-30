<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            if (DB::table('permisos')->where('codigo', 'usuarios.crear')->exists()) {
                return;
            }
            $permiso = DB::table('permisos')->insertGetId(['codigo' => 'usuarios.crear', 'nombre' => 'Crear cuentas de usuario']);
            $rol = DB::table('roles')->where('codigo', 'administrador')->value('id');
            if ($rol !== null) {
                DB::table('permiso_role')->insert(['permiso_id' => $permiso, 'role_id' => $rol]);
            }
        });
    }

    public function down(): void
    {
        // El catálogo es administrable. Un rollback de código conserva las concesiones existentes.
    }
};
