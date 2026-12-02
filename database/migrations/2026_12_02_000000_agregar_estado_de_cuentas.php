<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // MySQL confirma cada DDL por separado. Permite retomar una migración interrumpida.
        if (! Schema::hasColumn('users', 'activa')) {
            Schema::table('users', fn (Blueprint $table) => $table->boolean('activa')->default(true));
        }
        if (! Schema::hasColumn('users', 'version_acceso')) {
            Schema::table('users', fn (Blueprint $table) => $table->unsignedBigInteger('version_acceso')->default(0));
        }
        if (! Schema::hasColumn('historial', 'motivo')) {
            Schema::table('historial', fn (Blueprint $table) => $table->text('motivo')->nullable());
        }

        DB::transaction(function () {
            $codigo = 'usuarios.gestionar_estado';
            if (DB::table('permisos')->where('codigo', $codigo)->exists()) {
                return;
            }
            $permiso = DB::table('permisos')->insertGetId(['codigo' => $codigo, 'nombre' => 'Desactivar y reactivar cuentas']);
            $rol = DB::table('roles')->where('codigo', 'administrador')->value('id');
            if ($rol !== null) {
                DB::table('permiso_role')->insert(['permiso_id' => $permiso, 'role_id' => $rol]);
            }
        });
    }

    public function down(): void
    {
        // Conservar las bajas, la revocación de sesiones, las concesiones y sus motivos.
    }
};
