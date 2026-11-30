<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // MySQL confirma el DDL antes de iniciar la transacción del catálogo.
        if (! Schema::hasTable('historial')) {
            Schema::create('historial', function (Blueprint $table) {
                $table->id();
                $table->timestamp('fecha');
                $table->unsignedBigInteger('actor_id');
                $table->string('actor_nombre');
                $table->string('entidad', 40);
                $table->unsignedBigInteger('registro_id');
                $table->string('referencia');
                $table->string('campo', 100);
                $table->string('anterior');
                $table->string('nuevo');
            });
        }

        DB::transaction(function () {
            $permisos = DB::table('permisos');
            if ($permisos->where('codigo', 'historial.ver')->exists()) {
                return;
            }
            $id = DB::table('permisos')->insertGetId(['codigo' => 'historial.ver', 'nombre' => 'Consultar el historial de cambios']);
            $rol = DB::table('roles')->where('codigo', 'administrador')->value('id');
            if ($rol !== null) {
                DB::table('permiso_role')->insert(['permiso_id' => $id, 'role_id' => $rol]);
            }
        });
    }

    public function down(): void
    {
        // Conservar la trazabilidad y las concesiones existentes al retroceder el código.
    }
};
