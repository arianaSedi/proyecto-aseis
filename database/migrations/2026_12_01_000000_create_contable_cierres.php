<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('contable_control')) {
            Schema::create('contable_control', function (Blueprint $table) {
                $table->unsignedTinyInteger('id')->primary();
                $table->date('cerrado_hasta')->nullable();
            });
        }
        if (! Schema::hasTable('contable_cierres')) {
            Schema::create('contable_cierres', function (Blueprint $table) {
                $table->id();
                $table->date('fecha_corte');
                $table->timestamp('cerrado_en');
                $table->foreignId('cerrado_por')->constrained('users');
                $table->string('nota', 500)->nullable();
                $table->timestamp('reabierto_en')->nullable();
                $table->foreignId('reabierto_por')->nullable()->constrained('users');
                $table->string('motivo_reapertura', 500)->nullable();
                $table->index(['reabierto_en', 'fecha_corte']);
            });
        }

        DB::transaction(function () {
            DB::table('contable_control')->insertOrIgnore(['id' => 1]);
            if (DB::table('permisos')->where('codigo', 'contabilidad.cerrar')->exists()) {
                return;
            }
            $permiso = DB::table('permisos')->insertGetId([
                'codigo' => 'contabilidad.cerrar',
                'nombre' => 'Cerrar y reabrir periodos contables',
            ]);
            $rol = DB::table('roles')->where('codigo', 'administrador')->value('id');
            if ($rol !== null) {
                DB::table('permiso_role')->insert(['permiso_id' => $permiso, 'role_id' => $rol]);
            }
        });
    }

    public function down(): void
    {
        DB::table('permisos')->where('codigo', 'contabilidad.cerrar')->delete();
        Schema::dropIfExists('contable_cierres');
        Schema::dropIfExists('contable_control');
    }
};
