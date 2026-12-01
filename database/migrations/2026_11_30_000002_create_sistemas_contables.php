<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contable_cuentas', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 20)->unique();
            $table->string('nombre', 120);
            $table->string('clase', 12);
            $table->char('naturaleza', 1);
            $table->boolean('fondo')->default(false);
        });

        Schema::create('contable_eventos', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 120);
            $table->date('fecha');
            $table->text('descripcion')->nullable();
            $table->foreignId('usuario_id')->constrained('users');
            $table->timestamps();
            $table->unique(['fecha', 'nombre']);
        });

        Schema::create('contable_asientos', function (Blueprint $table) {
            $table->id();
            $table->uuid('clave')->nullable()->unique();
            $table->date('fecha')->index();
            $table->string('tipo', 14);
            $table->string('concepto', 255);
            $table->string('referencia', 120)->nullable();
            $table->string('medio', 20)->nullable();
            $table->string('responsable', 120)->nullable();
            $table->string('archivo')->nullable();
            $table->string('nombre_archivo')->nullable();
            $table->foreignId('usuario_id')->constrained('users');
            $table->foreignId('evento_id')->nullable()->constrained('contable_eventos');
            $table->foreignId('reversion_de')->nullable()->unique()->constrained('contable_asientos');
            $table->timestamps();
        });

        Schema::create('contable_partidas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asiento_id')->constrained('contable_asientos');
            $table->foreignId('cuenta_id')->constrained('contable_cuentas');
            $table->char('lado', 1);
            $table->unsignedBigInteger('centavos');
        });

        Schema::create('contable_fuentes', function (Blueprint $table) {
            $table->string('codigo', 30)->primary();
            $table->date('corte');
            $table->json('datos');
        });

        Schema::create('contable_caja', function (Blueprint $table) {
            $table->id();
            $table->string('fuente', 30);
            $table->foreign('fuente')->references('codigo')->on('contable_fuentes');
            $table->string('referencia', 30);
            $table->date('fecha');
            $table->boolean('fecha_aproximada')->default(false);
            $table->string('concepto', 255);
            $table->bigInteger('centavos');
            $table->foreignId('asiento_id')->nullable()->unique()->constrained('contable_asientos');
            $table->unique(['fuente', 'referencia']);
        });

        $cuentas = [
            ['1101', 'Fondos disponibles sin desglose', 'activo', 'D', true],
            ['1102', 'Caja', 'activo', 'D', true],
            ['1103', 'Fondos en cuentas bancarias', 'activo', 'D', true],
            ['1104', 'Cuentas por cobrar', 'activo', 'D', false],
            ['1105', 'Inventario de prendas y materiales', 'activo', 'D', false],
            ['1106', 'Anticipos y pagos recuperables', 'activo', 'D', false],
            ['1201', 'Equipo propio', 'activo', 'D', false],
            ['1291', 'Depreciación acumulada de equipo', 'activo', 'H', false],
            ['2101', 'Obligaciones por pagar', 'pasivo', 'H', false],
            ['2102', 'Anticipos recibidos y entregas pendientes', 'pasivo', 'H', false],
            ['3101', 'Fondos acumulados', 'patrimonio', 'H', false],
            ['4101', 'Ventas brutas', 'ingreso', 'H', false],
            ['4102', 'Ingresos brutos de actividades', 'ingreso', 'H', false],
            ['4103', 'Patrocinios en efectivo', 'ingreso', 'H', false],
            ['4104', 'Aportes en especie', 'ingreso', 'H', false],
            ['4201', 'Ingresos financieros', 'ingreso', 'H', false],
            ['5101', 'Costo de ventas', 'gasto', 'D', false],
            ['5102', 'Costos directos de actividades', 'gasto', 'D', false],
            ['5103', 'Costos indirectos de actividades', 'gasto', 'D', false],
            ['5201', 'Mantenimiento y operación', 'gasto', 'D', false],
            ['5202', 'Apoyo solidario', 'gasto', 'D', false],
            ['5203', 'Gastos del proyecto SIDESI', 'gasto', 'D', false],
            ['5291', 'Depreciación del periodo', 'gasto', 'D', false],
        ];
        DB::table('contable_cuentas')->insert(array_map(
            fn (array $cuenta) => array_combine(['codigo', 'nombre', 'clase', 'naturaleza', 'fondo'], $cuenta),
            $cuentas,
        ));

        $permisos = [
            'contabilidad.ver' => 'Consultar libros, caja y estados contables',
            'contabilidad.registrar' => 'Registrar y revertir asientos y crear cuentas contables',
            'costos.ver' => 'Consultar costos y resultados por evento',
            'costos.registrar' => 'Crear eventos contables',
        ];
        DB::transaction(function () use ($permisos) {
            $rol = DB::table('roles')->where('codigo', 'administrador')->value('id');
            foreach ($permisos as $codigo => $nombre) {
                $id = DB::table('permisos')->insertGetId(['codigo' => $codigo, 'nombre' => $nombre]);
                if ($rol !== null) {
                    DB::table('permiso_role')->insert(['permiso_id' => $id, 'role_id' => $rol]);
                }
            }
        });
    }

    public function down(): void
    {
        foreach (['caja', 'fuentes', 'partidas', 'asientos', 'eventos', 'cuentas'] as $tabla) {
            Schema::dropIfExists('contable_'.$tabla);
        }
        DB::table('permisos')->whereIn('codigo', [
            'contabilidad.ver', 'contabilidad.registrar', 'costos.ver', 'costos.registrar',
        ])->delete();
    }
};
